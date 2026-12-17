<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Client\CheckInController;
use App\Http\Controllers\Client\InvitationEditorController;
use App\Http\Controllers\Client\LiveWallController;
use App\Http\Controllers\Client\MemoryVaultController;
use App\Http\Controllers\Client\PhotoDropController;
use App\Http\Controllers\Client\TimeCapsuleController;
use App\Models\WeddingDomain;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DetectCustomDomain
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower($request->getHost());

        // 1. Kiểm tra host chính của hệ thống Mây Hẹn (không can thiệp)
        $mainDomain = parse_url(config('app.url'), PHP_URL_HOST) ?: 'mayhen.vn';
        $systemHosts = array_unique([
            $mainDomain,
            'www.'.$mainDomain,
            'mayhen.vn',
            'www.mayhen.vn',
            'localhost',
            '127.0.0.1',
        ]);

        if (in_array($host, $systemHosts, true)) {
            return $next($request);
        }

        // 2. Tra cứu theo Subdomain (ví dụ: tuanlan.mayhen.vn)
        $subdomain = null;
        $systemBaseDomains = array_unique(array_filter([
            'mayhen.vn',
            ! in_array($mainDomain, ['localhost', '127.0.0.1'], true) ? $mainDomain : null,
        ]));

        foreach ($systemBaseDomains as $sysBase) {
            $suffix = '.'.$sysBase;
            if (str_ends_with($host, $suffix)) {
                $subdomain = substr($host, 0, -strlen($suffix));
                break;
            }
        }

        $matchedDomain = null;

        if ($subdomain !== null) {
            // Bỏ qua nếu là subdomain nội bộ hệ thống
            if (in_array($subdomain, WeddingDomain::BLACKLISTED_SUBDOMAINS, true)) {
                return $next($request);
            }

            // Subdomain thuộc hạ tầng nội bộ Mây Hẹn luôn hoạt động kể cả khi custom_domain đi kèm đang chờ xác minh DNS
            $matchedDomain = WeddingDomain::with(['invitation', 'wedding'])
                ->where('subdomain', $subdomain)
                ->where(function ($query) {
                    $query->where('status', 'active')
                        ->orWhere(function ($sub) {
                            $sub->whereNotNull('custom_domain')
                                ->where('custom_domain', '!=', '');
                        });
                })
                ->first();
        } else {
            // 3. Tra cứu theo Tên Miền Riêng (hỗ trợ cả apex domain lẫn tiền tố www.)
            $candidateHosts = [$host];
            if (str_starts_with($host, 'www.')) {
                $candidateHosts[] = substr($host, 4);
            } else {
                $candidateHosts[] = 'www.'.$host;
            }

            $matchedDomain = WeddingDomain::with(['invitation', 'wedding'])
                ->whereIn('custom_domain', array_unique($candidateHosts))
                ->where('status', 'active')
                ->first();
        }

        // Nếu là subdomain hoặc tên miền riêng không khớp thiệp nào -> trả 404 (tuyệt đối không fallback về trang chủ mayhen.vn)
        if (! $matchedDomain || ! $matchedDomain->invitation) {
            return $this->applyNoIndexHeaders(
                response()->view('client.pages.domain-pending', [
                    'host' => $host,
                ], 404)
            );
        }

        // Gắn thông tin tên miền đã xác thực vào request
        $request->attributes->set('custom_wedding_domain', $matchedDomain);

        // 4. Phục vụ trực tiếp các trang chức năng trên Subdomain / Tên Miền Riêng
        $path = trim($request->path(), '/');

        // Chặn tuyệt đối công cụ tìm kiếm thu thập dữ liệu trên subdomain / tên miền riêng thiệp cưới
        if ($path === 'robots.txt') {
            return $this->applyNoIndexHeaders(
                response("User-agent: *\nDisallow: /\n", 200, [
                    'Content-Type' => 'text/plain; charset=UTF-8',
                ])
            );
        }

        $slug = (string) $matchedDomain->invitation->slug;
        $invitationId = (int) $matchedDomain->invitation->id;

        // Trang chủ '/' -> Phục vụ thiệp cưới công khai
        if ($path === '' || $path === '/') {
            $result = app(InvitationEditorController::class)->show($slug);

            return $this->applyNoIndexHeaders($result instanceof Response ? $result : response($result));
        }

        // '/ky-niem' -> Két lưu trữ kỷ niệm số
        if ($path === 'ky-niem') {
            $result = app(MemoryVaultController::class)->show($request, $slug);

            return $this->applyNoIndexHeaders($result instanceof Response ? $result : response($result));
        }

        // '/photo-drop' -> Thu thập ảnh khách chụp
        if ($path === 'photo-drop') {
            $result = app(PhotoDropController::class)->show($request, $slug);

            return $this->applyNoIndexHeaders($result instanceof Response ? $result : response($result));
        }

        // '/diem-danh-tiec' -> Cổng tiếp tân quét mã
        if ($path === 'diem-danh-tiec') {
            $result = app(CheckInController::class)->showPortal($request, $slug);

            return $this->applyNoIndexHeaders($result instanceof Response ? $result : response($result));
        }

        // '/trinh-chieu' -> Bức Tường Trình Chiếu Lễ Cưới Trực Tiếp
        if ($path === 'trinh-chieu') {
            $result = app(LiveWallController::class)->show($request, $slug);

            return $this->applyNoIndexHeaders($result instanceof Response ? $result : response($result));
        }

        // '/hop-thoi-gian' -> Hộp Thời Gian Kỷ Niệm Tương Lai (Wedding Time Capsule)
        if ($path === 'hop-thoi-gian') {
            $result = app(TimeCapsuleController::class)->showPublic($request, $slug);

            return $this->applyNoIndexHeaders($result instanceof Response ? $result : response($result));
        }

        // 5. Chỉ cho phép các đường dẫn/API tương tác & tài nguyên tĩnh thuộc CHÍNH thiệp cưới này
        if ($this->isAllowedInvitationPath($path, $slug, $invitationId)) {
            return $this->applyNoIndexHeaders($next($request));
        }

        // 6. Chặn hoàn toàn mọi đường dẫn khác của website chính (ví dụ: /tu-vi, /tarot, /bang-gia, /dang-nhap, /admin, /mau-thiep...)
        return $this->applyNoIndexHeaders(
            response()->view('client.pages.domain-pending', [
                'host' => $host,
            ], 404)
        );
    }

    /**
     * Chỉ cho phép các tuyến đường API / tương tác / tài nguyên gắn trực tiếp với thiệp cưới của subdomain này.
     */
    protected function isAllowedInvitationPath(string $path, string $slug, int $invitationId): bool
    {
        $exactOrPrefixAllowed = [
            "thiep/{$slug}",
            "api/thiep/{$slug}",
            "api/thiep/{$invitationId}",
            "thiep/{$invitationId}/tranh-ky-ten",
            "ky-niem/{$slug}",
            "photo-drop/{$slug}",
            "diem-danh-tiec/{$slug}",
            "trinh-chieu/{$slug}",
            "hop-thoi-gian/{$slug}",
            "api/diem-danh-tiec/{$slug}",
            "api/dieu-phoi-ban-tiec/{$slug}",
            "api/man-hinh-sanh-cuoi/{$slug}",
            "api/live-wall/{$slug}",
            "api/photo-drop/{$slug}",
            'api/cookie-consent',
        ];

        foreach ($exactOrPrefixAllowed as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return true;
            }
        }

        // Báo cáo nội dung vi phạm ngay trên thiệp (lời chúc / ảnh khách mời)
        if (preg_match('#^api/thiep/(wishes|photos)/\d+/report$#', $path) === 1) {
            return true;
        }

        // Tài nguyên tĩnh của mẫu thiệp (CSS/JS/ảnh/font/nhạc) — không cho phép mở trang HTML /mau-thiep hoặc /mau-thiep/{slug}
        if (preg_match('#^mau-thiep/[^/]+/assets/.+$#', $path) === 1) {
            return true;
        }

        if (preg_match('#^mau-thiep/[^/]+/.+\.(css|js|mjs|png|jpe?g|webp|gif|svg|ico|woff2?|ttf|otf|mp3|ogg|wav|mp4|webm|json)$#i', $path) === 1) {
            return true;
        }

        return false;
    }

    /**
     * Gắn header X-Robots-Tag để chặn 100% bộ máy tìm kiếm index subdomain / tên miền riêng thiệp cưới.
     */
    protected function applyNoIndexHeaders(Response $response): Response
    {
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');

        return $response;
    }
}
