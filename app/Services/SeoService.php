<?php

namespace App\Services;

use App\Models\PlatformSetting;
use App\Models\SeoRedirect;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class SeoService
{
    /**
     * Bộ nhớ đệm Static RAM trong tiến trình PHP worker (FPM / Octane).
     *
     * @var Collection<string, SeoRedirect>|null
     */
    protected static ?Collection $memoizedRedirectMap = null;

    /**
     * Xóa memoization tĩnh khi danh sách redirect thay đổi.
     */
    public static function clearMemoization(): void
    {
        self::$memoizedRedirectMap = null;
        Cache::forget('seo_active_redirects_raw_map');
        Cache::forget('seo_active_redirects_map');
    }

    /**
     * Phát hiện vòng lặp chuyển hướng vô tận (Infinite Redirect Loop Detection).
     * Duyệt qua chuỗi chuyển hướng từ targetPath. Nếu gặp lại sourcePath trong tối đa 15 bước nhảy thì có vòng lặp.
     */
    public static function detectLoop(string $sourcePath, string $targetPath, ?int $ignoreId = null): bool
    {
        $normalizedSource = SeoRedirect::normalizePath($sourcePath);
        $normalizedTarget = SeoRedirect::normalizePath($targetPath);

        // Trường hợp tự trỏ vào chính nó (A -> A)
        if ($normalizedSource === $normalizedTarget) {
            return true;
        }

        // Lấy toàn bộ danh sách redirect đang hoạt động
        $redirects = SeoRedirect::active()
            ->when($ignoreId, function ($q) use ($ignoreId) {
                $q->where('id', '!=', $ignoreId);
            })
            ->pluck('target_url', 'source_path')
            ->toArray();

        $current = $normalizedTarget;
        $visited = [$normalizedSource => true];
        $steps = 0;
        $maxSteps = 15;

        while (isset($redirects[$current]) && $steps < $maxSteps) {
            $nextTarget = SeoRedirect::normalizePath($redirects[$current]);

            if (isset($visited[$nextTarget])) {
                return true; // Phát hiện chu trình vòng lặp!
            }

            $visited[$current] = true;
            $current = $nextTarget;
            $steps++;
        }

        return false;
    }

    /**
     * Khớp đường dẫn yêu cầu với danh sách redirect.
     */
    public static function matchRedirect(string $requestUri): ?SeoRedirect
    {
        $normalized = SeoRedirect::normalizePath($requestUri);

        if (self::$memoizedRedirectMap === null) {
            $raw = Cache::remember('seo_active_redirects_raw_map', 3600, function () {
                return SeoRedirect::active()
                    ->get(['id', 'source_path', 'target_url', 'status_code'])
                    ->map->getAttributes()
                    ->all();
            });

            if (! is_array($raw)) {
                Cache::forget('seo_active_redirects_raw_map');
                $raw = SeoRedirect::active()
                    ->get(['id', 'source_path', 'target_url', 'status_code'])
                    ->map->getAttributes()
                    ->all();
            }

            self::$memoizedRedirectMap = SeoRedirect::hydrate($raw)->keyBy('source_path');
        }

        return self::$memoizedRedirectMap->get($normalized);
    }

    /**
     * Ghi nhận lượt chuyển hướng (hits).
     */
    public static function recordHit(SeoRedirect $redirect): void
    {
        $redirect->increment('hits');
        $redirect->updateQuietly(['last_hit_at' => now()]);
    }

    /**
     * Thanh tra sức khỏe SEO (SEO Health & Audit Scanner) cho các trang trọng yếu.
     *
     * @return array{score: int, checks: array<int, array<string, mixed>>, warnings_count: int, passed_count: int}
     */
    public static function runHealthAudit(): array
    {
        $brandName = PlatformSetting::getBrandShortName();

        $pagesToAudit = [
            [
                'name' => 'Trang Chủ',
                'url' => route('home'),
                'title' => "Thiệp Cưới Online Đẹp, Tạo Thiệp Cưới Online Miễn Phí | {$brandName}",
                'description' => "{$brandName} — Nền tảng tạo thiệp cưới online cao cấp, phong cách Quiet Luxury, hiệu ứng mở phong bì hoàng gia, tối ưu điện thoại và quản lý khách mời chu đáo.",
                'canonical' => route('home'),
                'og_image' => asset('storage/images/client/banners/banner-home.webp'),
                'robots' => 'index, follow',
            ],
            [
                'name' => 'Kho Mẫu Thiệp',
                'url' => route('templates.index'),
                'title' => 'Mẫu Thiệp Cưới Đẹp, Mẫu Thiệp Cưới Online Xu Hướng '.date('Y')." | {$brandName}",
                'description' => 'Bộ sưu tập mẫu thiệp cưới online phong cách Quiet Luxury, thiệp cưới hoa cỏ Flora, thiệp tạp chí Editorial và phong bì tem sáp hoàng gia.',
                'canonical' => route('templates.index'),
                'og_image' => asset('assets/client/images/home/hero-wedding-card.webp'),
                'robots' => 'index, follow',
            ],
            [
                'name' => 'Bảng Giá & Gói Cưới',
                'url' => route('pricing'),
                'title' => 'Bảng Giá Thiệp Cưới Online Chi Tiết '.date('Y')." | {$brandName}",
                'description' => "Bảng giá tạo thiệp cưới online tại {$brandName}: gói Free, Premium 0đ và gói trả phí Plus, Pro VIP thanh toán 1 lần, thời hạn từ 3 tháng đến 1 năm.",
                'canonical' => route('pricing'),
                'og_image' => asset('assets/client/images/home/hero-wedding-card.webp'),
                'robots' => 'index, follow',
            ],
            [
                'name' => 'Dịch Vụ & Tiện Ích Cưới',
                'url' => route('services'),
                'title' => 'Dịch Vụ In Thiệp Cưới Cao Cấp '.date('Y').", Tinh Tế | {$brandName}",
                'description' => 'Khám phá các dịch vụ in ấn thiệp cưới cao cấp, phong bì tem sáp 3D, thiệp cưới số và giải pháp quản lý khách mời thông minh.',
                'canonical' => route('services'),
                'og_image' => asset('assets/client/images/home/hero-wedding-card.webp'),
                'robots' => 'index, follow',
            ],
            [
                'name' => 'Cẩm Nang Cưới & Chuyên Đề',
                'url' => route('blog.index'),
                'title' => "Cẩm Nang Cưới, Kinh Nghiệm & Ý Tưởng Cưới Tinh Tế | {$brandName}",
                'description' => "Khám phá cẩm nang cưới phong cách Quiet Luxury từ {$brandName}: ý tưởng thiết kế thiệp, nghi thức lễ cưới, quản lý bàn tiệc.",
                'canonical' => route('blog.index'),
                'og_image' => asset('assets/client/images/home/hero-wedding-card.webp'),
                'robots' => 'index, follow',
            ],
            [
                'name' => 'Cộng Đồng Cưới Hỏi',
                'url' => route('community.index'),
                'title' => "Cộng Đồng Cưới Hỏi, Tìm Người Bê Tráp, Thuê Rạp & Bát Đũa | {$brandName}",
                'description' => "Cộng đồng cưới hỏi {$brandName}: tìm người bê tráp, thuê rạp cưới, bát đũa bàn ghế, nhiếp ảnh, trang điểm, MC và dịch vụ cưới uy tín gần bạn.",
                'canonical' => route('community.index'),
                'og_image' => asset('storage/images/client/banners/banner-home.webp'),
                'robots' => 'index, follow',
            ],
            [
                'name' => 'Shop Phụ Kiện & Sính Lễ Cưới (/shop)',
                'url' => route('shop.index'),
                'title' => "Shop Phụ Kiện Cưới, Sính Lễ Ăn Hỏi & Trang Trí Phòng Tân Hôn Tuyển Chọn | {$brandName}",
                'description' => 'Mua sắm nhanh phụ kiện đám cưới, sính lễ ăn hỏi, hộp đựng nhẫn, chữ Hỷ phòng tân hôn, khung ảnh bàn Gallery và quà cảm ơn khách mời đẹp tinh tế với giá ưu đãi tốt nhất.',
                'canonical' => route('shop.index'),
                'og_image' => asset('storage/images/client/banners/banner-home.webp'),
                'robots' => 'index, follow',
            ],
            [
                'name' => 'Reels Khoảnh Khắc Cưới',
                'url' => route('reels.index'),
                'title' => "Reels Cưới, Video Cưới Ngắn & Khoảnh Khắc Ảnh Cưới Đẹp | {$brandName}",
                'description' => "Khám phá video cưới ngắn dưới 1 phút, phóng sự cưới, hậu trường trang điểm và bộ ảnh cưới đẹp thực tế từ cộng đồng {$brandName}.",
                'canonical' => route('reels.index'),
                'og_image' => asset('storage/images/client/banners/banner-home.webp'),
                'robots' => 'index, follow',
            ],
            [
                'name' => 'Hệ Sinh Thái 13 Công Cụ',
                'url' => route('tools.hub'),
                'title' => "Hệ Sinh Thái 13 Công Cụ Cưới Hỏi, Văn Hóa & Bản Mệnh Miễn Phí | {$brandName}",
                'description' => "Tổng hợp 13 công cụ miễn phí trên {$brandName}: Gieo Quẻ Kinh Dịch, Tử Vi, Thần Số Học, Tarot 78 lá, Xem Chỉ Tay AI, Lịch Âm, Xem Ngày Cưới và Dựng Gia Phả.",
                'canonical' => route('tools.hub'),
                'og_image' => asset('storage/images/client/banners/banner-home.webp'),
                'robots' => 'index, follow',
            ],
            [
                'name' => 'Đám Cưới Online 3D (Metaverse)',
                'url' => route('metaverse.landing'),
                'title' => "Đám Cưới Online 3D, Sảnh Tiệc Cưới Trực Tuyến & Livestream LED | {$brandName}",
                'description' => "Tổ chức Đám Cưới Online 3D trên {$brandName}: 3 sảnh tiệc Hoàng Gia, Biển, Vườn, Livestream từ điện thoại lên màn LED và lưu giữ sổ kỷ niệm cho khách ở xa.",
                'canonical' => route('metaverse.landing'),
                'og_image' => asset('assets/virtual-venues/royal-crimson-marquee/v1/media/hero-couple.webp'),
                'robots' => 'index, follow',
            ],
            [
                'name' => 'Slide Trình Chiếu Đám Cưới 16:9 LED',
                'url' => route('slideshow.landing'),
                'title' => "Slide Trình Chiếu Đám Cưới 16:9 Màn LED & Xuất Video MP4 | {$brandName}",
                'description' => 'Tự thiết kế Slide trình chiếu đám cưới tỉ lệ 16:9 chuẩn màn hình LED nhà hàng, đồng bộ ảnh từ thiệp cưới và xuất file video MP4 miễn phí cài đặt.',
                'canonical' => route('slideshow.landing'),
                'og_image' => asset('assets/client/images/home/hero-wedding-card.webp'),
                'robots' => 'index, follow',
            ],
            [
                'name' => 'Quản Lý Khách Mời, RSVP & Sơ Đồ Bàn',
                'url' => route('rsvp_seating.landing'),
                'title' => "Quản Lý Khách Mời Đám Cưới, RSVP, Sơ Đồ Bàn Tiệc & Check-in QR | {$brandName}",
                'description' => 'Giải pháp quản lý khách mời đám cưới toàn diện: nhập Excel 500+ khách, gửi thiệp cá nhân hóa Zalo, RSVP hộ gia đình, xếp bàn 2D và điểm danh QR 1 giây.',
                'canonical' => route('rsvp_seating.landing'),
                'og_image' => asset('storage/images/client/banners/banner-home.webp'),
                'robots' => 'index, follow',
            ],
            [
                'name' => 'Thư Viện 64 Quẻ Kinh Dịch',
                'url' => route('iching.library'),
                'title' => "Thư Viện 64 Quẻ Kinh Dịch, Ý Nghĩa Quái Từ & Ứng Dụng Đời Sống | {$brandName}",
                'description' => 'Tra cứu trọn bộ 64 Quẻ Kinh Dịch (Chu Dịch) chi tiết bằng Tiếng Việt: hình 6 hào, Quái từ, Tượng truyện, Tình duyên, Sự nghiệp, Tài lộc và Gia đạo.',
                'canonical' => route('iching.library'),
                'og_image' => asset('storage/images/client/banners/banner-home.webp'),
                'robots' => 'index, follow',
            ],
            [
                'name' => 'Xem Chỉ Tay AI',
                'url' => route('palmistry.index'),
                'title' => "Xem Chỉ Tay Online & Bói Chỉ Tay Qua Ảnh Bằng AI Miễn Phí | {$brandName}",
                'description' => 'Phân tích đường Sinh Đạo, Trí Đạo, Tâm Đạo, Vận Mệnh và Chỉ Tay Chữ M trên bản đồ bàn tay 2D/3D với báo cáo có căn cứ và bảo mật ảnh riêng tư.',
                'canonical' => route('palmistry.index'),
                'og_image' => asset('storage/images/client/banners/banner-home.webp'),
                'robots' => 'index, follow',
            ],
            [
                'name' => 'Trung Tâm Hướng Dẫn (Client Docs)',
                'url' => route('docs.index'),
                'title' => "Trung Tâm Hướng Dẫn Sử Dụng Thiệp Cưới & Công Cụ | {$brandName}",
                'description' => "Hướng dẫn chi tiết từng bước tạo thiệp cưới online, quản lý khách mời RSVP, xếp bàn tiệc, Cộng đồng cưới, Reels và 13 công cụ miễn phí trên {$brandName}.",
                'canonical' => route('docs.index'),
                'og_image' => asset('storage/images/client/banners/banner-home.webp'),
                'robots' => 'index, follow',
            ],
            [
                'name' => 'Điều Khoản Dịch Vụ',
                'url' => route('terms'),
                'title' => "Điều Khoản Dịch Vụ & Quy Định Sử Dụng Nền Tảng | {$brandName}",
                'description' => "Quy định và điều khoản sử dụng nền tảng thiệp cưới online, công cụ cưới hỏi và cộng đồng dịch vụ cưới {$brandName} minh bạch, rõ ràng.",
                'canonical' => route('terms'),
                'og_image' => asset('storage/images/client/business/mayhen-favicon.png'),
                'robots' => 'index, follow',
            ],
            [
                'name' => 'Chính Sách Bảo Mật (Luật 91/2025/QH15)',
                'url' => route('privacy'),
                'title' => "Chính Sách Bảo Mật Dữ Liệu Cá Nhân (Luật 91/2025) | {$brandName}",
                'description' => "Chính sách bảo vệ dữ liệu cá nhân theo Luật 91/2025/QH15 tại {$brandName} (mayhen.vn), đảm bảo quyền riêng tư tuyệt đối cho cặp đôi và khách mời.",
                'canonical' => route('privacy'),
                'og_image' => asset('storage/images/client/business/mayhen-favicon.png'),
                'robots' => 'index, follow',
            ],
        ];

        $checks = [];
        $totalChecks = 0;
        $passedChecks = 0;

        foreach ($pagesToAudit as $page) {
            $issues = [];

            // 1. Kiểm tra Title
            $titleLen = mb_strlen($page['title']);
            if (empty($page['title'])) {
                $issues[] = 'Thiếu thẻ Meta Title';
            } elseif ($titleLen < 30) {
                $issues[] = "Tiêu đề hơi ngắn ({$titleLen} ký tự, khuyến nghị 40-70)";
            } elseif ($titleLen > 80) {
                $issues[] = "Tiêu đề hơi dài ({$titleLen} ký tự, Google có thể cắt bớt)";
            }

            // 2. Kiểm tra Meta Description
            $descLen = mb_strlen($page['description']);
            if (empty($page['description'])) {
                $issues[] = 'Thiếu thẻ Meta Description';
            } elseif ($descLen < 80) {
                $issues[] = "Mô tả hơi ngắn ({$descLen} ký tự, khuyến nghị 120-160)";
            } elseif ($descLen > 200) {
                $issues[] = "Mô tả vượt quá 200 ký tự ({$descLen} ký tự)";
            }

            // 3. Kiểm tra Canonical & OpenGraph
            if (empty($page['canonical'])) {
                $issues[] = 'Thiếu đường dẫn Canonical';
            }
            if (empty($page['og_image'])) {
                $issues[] = 'Thiếu ảnh chia sẻ mạng xã hội (og:image)';
            }

            $isHealthy = empty($issues);
            $totalChecks += 4;
            $passedChecks += (4 - count($issues));

            $checks[] = [
                'name' => $page['name'],
                'url' => $page['url'],
                'title' => $page['title'],
                'title_length' => $titleLen,
                'description' => $page['description'],
                'description_length' => $descLen,
                'has_canonical' => ! empty($page['canonical']),
                'has_og_image' => ! empty($page['og_image']),
                'robots' => $page['robots'],
                'is_healthy' => $isHealthy,
                'issues' => $issues,
            ];
        }

        $score = $totalChecks > 0 ? (int) round(($passedChecks / $totalChecks) * 100) : 100;
        $warningsCount = count(array_filter($checks, fn ($c) => ! $c['is_healthy']));
        $passedCount = count($checks) - $warningsCount;

        return [
            'score' => $score,
            'checks' => $checks,
            'warnings_count' => $warningsCount,
            'passed_count' => $passedCount,
        ];
    }
}
