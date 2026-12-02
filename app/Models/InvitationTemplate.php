<?php

namespace App\Models;

use App\Http\Controllers\Client\HomeController;
use App\Http\Controllers\Client\SitemapController;
use App\Services\InvitationTemplateCatalog;
use App\Services\InvitationTemplateService;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class InvitationTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'name',
        'category',
        'thumbnail_url',
        'demo_url',
        'default_config',
        'current_version',
        'previous_version',
        'staged_version',
        'rollout_percentage',
        'release_status',
        'release_notes',
        'published_at',
        'staged_at',
        'rolled_back_at',
        'is_active',
        'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'default_config' => 'array',
            'rollout_percentage' => 'integer',
            'published_at' => 'datetime',
            'staged_at' => 'datetime',
            'rolled_back_at' => 'datetime',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (InvitationTemplate $template) {
            static::clearTemplateCaches($template);
        });

        static::deleted(function (InvitationTemplate $template) {
            static::clearTemplateCaches($template);
        });
    }

    /**
     * In-memory cache cho đường dẫn ảnh full_page_preview theo slug để tránh gọi file_exists() lặp lại trong vòng lặp.
     *
     * @var array<string, string|null>
     */
    protected static array $fullPagePreviewCache = [];

    public static function clearTemplateCaches(?InvitationTemplate $template = null): void
    {
        if ($template !== null) {
            unset(static::$fullPagePreviewCache[$template->slug]);
        } else {
            static::$fullPagePreviewCache = [];
        }

        InvitationTemplateCatalog::invalidate($template?->slug);
        HomeController::clearMemoization();
        HomeController::clearMemoization();
        SitemapController::clearCache();
        InvitationTemplateService::clearSchemaCache($template?->slug);
        Cache::forget('mayhen_ai_bm25_templates_index_v1');
        Cache::forget('mayhen_ai_bm25_templates_index_v2');
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class, 'template_id');
    }

    public function releases(): HasMany
    {
        return $this->hasMany(InvitationTemplateRelease::class, 'template_id')->latest('id');
    }

    public function isDraft(): bool
    {
        return $this->release_status === 'draft';
    }

    public function isStaged(): bool
    {
        return $this->release_status === 'staged';
    }

    public function isPublished(): bool
    {
        return $this->release_status === 'published';
    }

    public function canRollback(): bool
    {
        return ! empty($this->previous_version);
    }

    /**
     * Lấy danh sách ảnh album mặc định của mẫu thiệp (ưu tiên DB config -> schema.json).
     * Đảm bảo đồng bộ 100% giữa Admin, Studio Tạo Thiệp và Trang xem thiệp.
     *
     * @return array<int, string>
     */
    public function getDefaultGallery(): array
    {
        // 1. Ưu tiên gallery cấu hình trong DB (được Admin cập nhật qua trang quản lý)
        if (! empty($this->default_config['gallery']) && is_array($this->default_config['gallery'])) {
            return array_values($this->default_config['gallery']);
        }

        // 2. Kế thừa từ schema.json của mẫu thiệp
        $schemaPath = resource_path("views/client/invitations/{$this->slug}/schema.json");
        if (file_exists($schemaPath)) {
            $rawSchema = json_decode(file_get_contents($schemaPath), true) ?? [];
            foreach ($rawSchema['sections'] ?? [] as $sec) {
                foreach ($sec['fields'] ?? [] as $f) {
                    if (($f['key'] ?? '') === 'wedding.extra_data.gallery' && ! empty($f['default']) && is_array($f['default'])) {
                        return array_values($f['default']);
                    }
                }
            }
        }

        return [];
    }

    protected function defaultGallery(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->getDefaultGallery(),
        );
    }

    protected function image(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->thumbnail_url,
        );
    }

    protected function thumbnailUrl(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => self::normalizePublicAssetUrl($value),
        );
    }

    protected function fullPagePreview(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (! empty($this->default_config['full_page_preview'])) {
                    return self::normalizePublicAssetUrl((string) $this->default_config['full_page_preview']);
                }

                $slug = (string) $this->slug;
                if ($slug !== '' && array_key_exists($slug, static::$fullPagePreviewCache)) {
                    return static::$fullPagePreviewCache[$slug] ?? $this->thumbnail_url;
                }

                $resolved = null;
                $localImageWebp = "views/client/invitations/{$slug}/assets/images/{$slug}.webp";
                if (file_exists(resource_path($localImageWebp))) {
                    $resolved = "/mau-thiep/{$slug}/assets/images/{$slug}.webp";
                } else {
                    $localAssetWebp = "views/client/invitations/{$slug}/assets/{$slug}.webp";
                    if (file_exists(resource_path($localAssetWebp))) {
                        $resolved = "/mau-thiep/{$slug}/assets/{$slug}.webp";
                    }
                }

                if ($slug !== '') {
                    static::$fullPagePreviewCache[$slug] = $resolved;
                }

                return $resolved ?? $this->thumbnail_url;
            },
        );
    }

    /**
     * Chuẩn hóa URL tài nguyên nội bộ sang HTTPS (tránh cảnh báo Mixed Content khi dữ liệu DB cũ lưu http://mayhen.vn/...).
     */
    public static function normalizePublicAssetUrl(?string $url): ?string
    {
        if ($url === null || $url === '') {
            return $url;
        }

        if (str_starts_with($url, 'http://mayhen.vn/') || str_starts_with($url, 'http://www.mayhen.vn/')) {
            return preg_replace('#^http://#i', 'https://', $url) ?? $url;
        }

        return $url;
    }

    protected function badge(): Attribute
    {
        return Attribute::make(
            get: function () {
                if ($this->is_featured) {
                    return 'Nổi Bật Nhất';
                }
                $tier = $this->tier;
                if ($tier === 'free') {
                    return 'Miễn Phí 100%';
                }
                if ($tier === 'premium') {
                    return 'Miễn Phí Thành Viên';
                }
                if ($tier === 'pro') {
                    return 'Bản VIP Pro';
                }

                return 'Được Chuộng Nhất';
            },
        );
    }

    protected function tier(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->default_config['tier'] ?? 'plus',
        );
    }

    protected function tierLabel(): Attribute
    {
        return Attribute::make(
            get: fn () => match ($this->tier) {
                'free' => 'Gói Miễn Phí',
                'premium' => 'Gói Premium',
                'pro' => 'Gói Pro VIP',
                default => 'Gói Plus',
            },
        );
    }

    protected function tierBadgeClass(): Attribute
    {
        return Attribute::make(
            get: fn () => match ($this->tier) {
                'free' => 'mayhen_tier_free',
                'premium' => 'mayhen_tier_premium',
                'pro' => 'mayhen_tier_pro',
                default => 'mayhen_tier_plus',
            },
        );
    }

    protected function complexity(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->default_config['complexity'] ?? 'standard',
        );
    }

    protected function setupTime(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->default_config['setup_time'] ?? match ($this->complexity) {
                'quick' => '2 phút',
                'deluxe' => '10 phút',
                default => '5 phút',
            },
        );
    }

    protected function complexityLabel(): Attribute
    {
        return Attribute::make(
            get: fn () => match ($this->complexity) {
                'quick' => 'Setup 2 phút (Ít thông tin)',
                'deluxe' => 'Setup đầy đủ (Nhiều ảnh & timeline)',
                default => 'Setup chuẩn 5 phút',
            },
        );
    }

    protected function requiredInputs(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->default_config['required_inputs'] ?? ['basic_info', 'wedding_event'],
        );
    }

    protected function styleLayout(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->default_config['style_layout'] ?? 'standard',
        );
    }

    protected function usageCount(): Attribute
    {
        return Attribute::make(
            get: fn () => (int) ($this->default_config['stats']['pairs_used'] ?? 100),
        );
    }

    protected function tags(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->default_config['tags'] ?? [],
        );
    }

    protected function categoryLabel(): Attribute
    {
        return Attribute::make(
            get: fn () => match ($this->category) {
                'minimal' => 'Tối Giản Tinh Tế',
                'floral' => 'Hoa Lá & Thiên Nhiên',
                'traditional' => 'Truyền Thống Á Đông',
                'luxury' => 'Hoàng Gia Tem Sáp',
                'modern' => 'Hiện Đại Sắc Nét',
                'editorial' => 'Tạp Chí Editorial',
                'creative' => 'Độc Đáo (Passport / Lá Thư)',
                'cute' => 'Dễ Thương & Chibi',
                'romantic' => 'Lãng Mạn Pastel',
                default => 'Thiệp Cưới Cao Cấp',
            },
        );
    }

    protected function accentColor(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->default_config['accent_color'] ?? '#C5A880',
        );
    }

    protected function fontSerif(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->default_config['font_serif'] ?? 'Playfair Display',
        );
    }

    protected function animationType(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->default_config['animation'] ?? 'envelope-reveal',
        );
    }

    protected function features(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->default_config['features'] ?? match ($this->category) {
                'luxury' => [
                    'Hiệu ứng mở phong thư hoàng gia',
                    'Tem sáp niêm phong 3D nổi',
                    'Nhạc nền lãng mạn tự động',
                    'RSVP xác nhận tham dự theo gia đình',
                ],
                'editorial' => [
                    'Bố cục bìa tạp chí thời trang Vogue',
                    'Cuộn thị giác Parallax nghệ thuật',
                    'Sổ lời chúc online cho bạn bè',
                    'Mã QR mừng cưới tiện lợi',
                ],
                'floral' => [
                    'Hiệu ứng cánh hoa bay lướt nhẹ',
                    'Gam màu Sage Green thơ mộng',
                    'Đếm ngược ngày cưới thanh lịch',
                    'Tích hợp chỉ đường Google Maps',
                ],
                'traditional' => [
                    'Chữ Song Hỷ đỏ truyền thống',
                    'Lời kính báo hai họ trang nghiêm',
                    'Sơ đồ đường đi chi tiết',
                    'Hộp mừng cưới riêng biệt 2 nhà',
                ],
                'romantic' => [
                    'Tông màu hồng khói dịu dàng',
                    'Dải ruy băng lụa tháo nơ mượt mà',
                    'Album ảnh kỷ niệm cảm xúc',
                    'Thiệp mời cá nhân hóa từng khách',
                ],
                'modern' => [
                    'Khung hình Cinema thước phim kỷ niệm',
                    'Typography hiện đại sắc nét',
                    'Chế độ xem tối ưu cho iPhone/Android',
                    'Chia sẻ tức thì qua Zalo & Facebook',
                ],
                'minimal' => [
                    'Nhập thông tin siêu tốc trong 2 phút',
                    'Typography chuẩn phong cách Quiet Luxury',
                    'Tải nhanh tức thì trên mọi thiết bị',
                    'Dễ đọc, phù hợp cả người lớn tuổi',
                ],
                default => [
                    'Khoảng trắng thở thanh lịch',
                    'Typography chuẩn phong cách Quiet Luxury',
                    'Tải siêu tốc trên mọi dòng điện thoại',
                    'Giao diện thân thiện với gia đình',
                ],
            },
        );
    }

    protected function description(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->default_config['description'] ?? match ($this->category) {
                'luxury' => 'Phong cách hoàng gia quý phái với nắp phong thư gập mở, tem sáp niêm phong dập nổi và nhạc cưới du dương.',
                'editorial' => 'Đậm chất bìa tạp chí thời trang Vogue, tôn vinh bộ ảnh cưới với bố cục typography sắc sảo và cuốn hút.',
                'floral' => 'Mang hơi thở khu vườn mùa hạ thanh bình với sắc xanh Olive, nhành hoa lá nước vẽ tay và cánh hoa phiêu lãng.',
                'traditional' => 'Trang trọng, chuẩn mực truyền thống với sắc đỏ thắm hoàng hỷ, gắn kết hai họ bền chặt trăm năm.',
                'romantic' => 'Gam màu hồng khói ấm áp, thơ mộng như một bức thư tình tinh tế gửi trọn sự trân quý đến từng khách mời.',
                'modern' => 'Phong cách thước phim điện ảnh hiện đại, kể lại hành trình tình yêu sống động qua từng khung hình kỷ niệm.',
                'minimal' => 'Khoảng trắng phóng khoáng, phong cách kem cát ấm áp, tập trung vào sự tinh gọn và tốc độ setup.',
                default => 'Khoảng trắng phóng khoáng, phong cách kem cát ấm áp, tập trung vào typography và chiều sâu cảm xúc.',
            },
        );
    }
}
