<?php

namespace App\Models;

use App\Http\Controllers\Client\BlogController;
use App\Http\Controllers\Client\HomeController;
use App\Http\Controllers\Client\PageController;
use App\Services\DocumentationService;
use App\Services\InvitationTemplateCatalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class PlatformSetting extends Model
{
    use HasFactory;

    public const MASKED_SECRET = '••••••••';

    public const GROUP_BRAND_SEO = 'brand_seo';

    public const GROUP_PAYMENT = 'payment';

    public const GROUP_MAIL = 'mail';

    public const GROUP_STORAGE = 'storage';

    public const GROUP_SECURITY = 'security';

    public const GROUP_FEATURES = 'features';

    public const GROUP_NOTIFICATIONS = 'notifications';

    /**
     * Lưu tên ứng dụng gốc trước khi đồng bộ từ CSDL Admin để làm fallback an toàn.
     */
    protected static ?string $initialAppName = null;

    /**
     * @var array<string, mixed>
     */
    protected static array $runtimeCache = [];

    protected static function booted(): void
    {
        static::saved(function (self $setting) {
            $groupCacheKey = "platform_setting_group_{$setting->group}";
            $cacheKey = "platform_setting_{$setting->group}_{$setting->key}";
            Cache::forget($groupCacheKey);
            Cache::forget($cacheKey);
            unset(static::$runtimeCache[$groupCacheKey], static::$runtimeCache[$cacheKey]);

            if ($setting->group === static::GROUP_BRAND_SEO) {
                HomeController::clearMemoization();
                PageController::clearMemoization();
            }

            if ($setting->group === static::GROUP_BRAND_SEO && $setting->key === 'brand_name') {
                static::invalidateBrandCaches();
            }

            if ($setting->group === static::GROUP_MAIL) {
                static::applyMailRuntimeConfiguration();
                PageController::clearMemoization();
            }
        });

        static::deleted(function (self $setting) {
            $groupCacheKey = "platform_setting_group_{$setting->group}";
            $cacheKey = "platform_setting_{$setting->group}_{$setting->key}";
            Cache::forget($groupCacheKey);
            Cache::forget($cacheKey);
            unset(static::$runtimeCache[$groupCacheKey], static::$runtimeCache[$cacheKey]);

            if ($setting->group === static::GROUP_BRAND_SEO) {
                HomeController::clearMemoization();
                PageController::clearMemoization();
            }

            if ($setting->group === static::GROUP_BRAND_SEO && $setting->key === 'brand_name') {
                static::invalidateBrandCaches();
            }

            if ($setting->group === static::GROUP_MAIL) {
                static::applyMailRuntimeConfiguration();
                PageController::clearMemoization();
            }
        });
    }

    protected $fillable = [
        'group',
        'key',
        'value',
        'is_secret',
        'label',
        'description',
        'version',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_secret' => 'boolean',
            'version' => 'integer',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(PlatformSettingHistory::class, 'key', 'key')
            ->where('group', $this->group)
            ->latest('id');
    }

    public function scopeForGroup(Builder $query, string $group): Builder
    {
        return $query->where('group', $group);
    }

    /**
     * Nạp trọn bộ cấu hình của một nhóm trong duy nhất 1 truy vấn (khi cache lạnh),
     * sau đó phục vụ O(1) từ RAM / Cache với 0 truy vấn DB cho cả các khóa chưa lưu.
     *
     * @return array<string, mixed>
     */
    protected static function getGroupMap(string $group): array
    {
        $groupCacheKey = "platform_setting_group_{$group}";
        $useStaticCache = ! app()->runningUnitTests();

        if ($useStaticCache && isset(static::$runtimeCache[$groupCacheKey]) && is_array(static::$runtimeCache[$groupCacheKey])) {
            return static::$runtimeCache[$groupCacheKey];
        }

        $cached = Cache::get($groupCacheKey, '__MAYHEN_CACHE_MISS__');
        if (is_array($cached)) {
            if ($useStaticCache) {
                static::$runtimeCache[$groupCacheKey] = $cached;
            }

            return $cached;
        }

        try {
            $map = static::where('group', $group)->pluck('value', 'key')->all();
            Cache::put($groupCacheKey, $map, 86400);
        } catch (\Throwable) {
            return [];
        }

        if ($useStaticCache) {
            static::$runtimeCache[$groupCacheKey] = $map;
        }

        return $map;
    }

    public static function getValue(string $group, string $key, mixed $default = null): mixed
    {
        $map = static::getGroupMap($group);
        $value = $map[$key] ?? null;

        return $value !== null ? $value : $default;
    }

    public static function clearRuntimeCache(): void
    {
        static::$runtimeCache = [];
    }

    /**
     * Ghi nhận tên ứng dụng gốc từ config trước khi đồng bộ runtime với Admin.
     */
    public static function captureInitialAppName(?string $appName = null): void
    {
        if (static::$initialAppName === null) {
            $raw = trim((string) ($appName ?? config('app.name', 'Mây Hẹn')));
            static::$initialAppName = $raw !== '' ? $raw : 'Mây Hẹn';
        }
    }

    /**
     * Lấy tên thương hiệu chính thức đã cài đặt trong Admin (Nhóm Thương Hiệu & SEO).
     * Tối ưu 0 DB query khi cache ấm nhờ Runtime RAM Memoization + Cache 24h.
     */
    public static function getBrandName(): string
    {
        static::captureInitialAppName();
        $fallback = static::$initialAppName ?: 'Mây Hẹn';

        $value = trim((string) static::getValue(static::GROUP_BRAND_SEO, 'brand_name', $fallback));

        return $value !== '' ? $value : $fallback;
    }

    /**
     * Tên thương hiệu dùng trong câu văn: bỏ tiền tố "Thiệp cưới (online)" để không lặp thành
     * "thiệp cưới online Thiệp cưới Mây Hẹn".
     */
    public static function getBrandShortName(): string
    {
        $brand = static::getBrandName();
        $short = trim((string) preg_replace('/^thiệp\s+cưới(\s+online)?\s+/iu', '', $brand));

        return $short !== '' ? $short : $brand;
    }

    /**
     * Lấy tên thương hiệu dạng chữ in hoa UTF-8 đã memoize trong RAM.
     */
    public static function getBrandNameUpper(): string
    {
        $brandName = static::getBrandName();
        $useStaticCache = ! app()->runningUnitTests();

        if (
            $useStaticCache
            && isset(static::$runtimeCache['__brand_name_upper_src'])
            && static::$runtimeCache['__brand_name_upper_src'] === $brandName
        ) {
            return (string) static::$runtimeCache['__brand_name_upper'];
        }

        $upper = mb_strtoupper($brandName, 'UTF-8');

        if ($useStaticCache) {
            static::$runtimeCache['__brand_name_upper_src'] = $brandName;
            static::$runtimeCache['__brand_name_upper'] = $upper;
        }

        return $upper;
    }

    /**
     * Chuẩn hóa văn bản (Docs Markdown, Email Template lưu sẵn...) để đồng bộ tên thương hiệu hiện tại.
     * Bảo toàn tuyệt đối URL, domain (mayhen.vn), email (@mayhen.vn) và định danh kỹ thuật không dấu.
     */
    public static function replaceBrandName(string $text): string
    {
        if ($text === '' || ! preg_match('/mây\s*hẹn/iu', $text)) {
            return $text;
        }

        $brand = static::getBrandName();
        $brandUpper = static::getBrandNameUpper();

        // Thay các cụm đầy đủ trước để tránh lặp từ "Atelier" khi brand_name đã chứa "Atelier"
        $replacements = [
            'MÂY HẸN ATELIER' => $brandUpper,
            'Mây Hẹn Atelier' => $brand,
            'MÂY HẸN' => $brandUpper,
            'Mây Hẹn' => $brand,
            'mây hẹn' => mb_strtolower($brand, 'UTF-8'),
        ];

        return strtr($text, $replacements);
    }

    /**
     * Xóa sạch cache & đồng bộ lại config('app.name') ngay khi đổi tên thương hiệu.
     */
    public static function invalidateBrandCaches(): void
    {
        Cache::forget('platform_setting_group_'.static::GROUP_BRAND_SEO);
        Cache::forget('platform_setting_brand_seo_brand_name');
        static::clearRuntimeCache();

        $brandName = static::getBrandName();
        config(['app.name' => $brandName]);

        HomeController::clearMemoization();
        PageController::clearMemoization();
        BlogController::clearMemoization();
        InvitationTemplateCatalog::invalidate();
        DocumentationService::clearStaticMemoization();
    }

    /**
     * Lấy mã Google Tag Manager Container ID (mặc định GTM-PQF4ZWBG).
     */
    public static function getGtmContainerId(): ?string
    {
        $raw = (string) static::getValue(static::GROUP_BRAND_SEO, 'gtm_container_id', 'GTM-PQF4ZWBG');
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }

        if (preg_match('/GTM-[A-Z0-9]+/i', $raw, $matches)) {
            return strtoupper($matches[0]);
        }

        return $raw;
    }

    /**
     * Lấy mã xác minh tên miền Pinterest (p:domain_verify).
     */
    public static function getPinterestSiteVerify(): ?string
    {
        $raw = (string) static::getValue(static::GROUP_BRAND_SEO, 'pinterest_site', '380af8911bbf4abd5c495767a6d9f8a2');
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }

        if (preg_match('/content\s*=\s*["\']([^"\']+)["\']/i', $raw, $matches)) {
            $extracted = trim($matches[1]);

            return $extracted !== '' ? $extracted : null;
        }

        return $raw;
    }

    /**
     * Danh sách các kênh mạng xã hội chính thức được hỗ trợ trong GROUP_BRAND_SEO.
     *
     * @var array<string, array{key: string, label: string}>
     */
    public const SOCIAL_CHANNELS = [
        'facebook' => ['key' => 'facebook_url', 'label' => 'Facebook'],
        'instagram' => ['key' => 'instagram_url', 'label' => 'Instagram'],
        'tiktok' => ['key' => 'tiktok_url', 'label' => 'TikTok'],
        'youtube' => ['key' => 'youtube_url', 'label' => 'YouTube'],
        'x' => ['key' => 'x_url', 'label' => 'X (Twitter)'],
        'linkedin' => ['key' => 'linkedin_url', 'label' => 'LinkedIn'],
        'threads' => ['key' => 'threads_url', 'label' => 'Threads'],
        'pinterest' => ['key' => 'pinterest_url', 'label' => 'Pinterest'],
        'behance' => ['key' => 'behance_url', 'label' => 'Behance'],
        'dribbble' => ['key' => 'dribbble_url', 'label' => 'Dribbble'],
        'tumblr' => ['key' => 'tumblr_url', 'label' => 'Tumblr'],
        'zalo' => ['key' => 'zalo_url', 'label' => 'Zalo'],
    ];

    /**
     * Lấy danh sách liên kết mạng xã hội chính thức đã cấu hình hợp lệ.
     *
     * @return array<string, array{label: string, url: string}>
     */
    public static function getSocialLinks(): array
    {
        $links = [];

        foreach (self::SOCIAL_CHANNELS as $slug => $meta) {
            $url = trim((string) static::getValue(static::GROUP_BRAND_SEO, $meta['key'], ''));
            if ($url === '' || $url === '#') {
                continue;
            }

            $links[$slug] = [
                'label' => $meta['label'],
                'url' => $url,
            ];
        }

        return $links;
    }

    /**
     * Lấy trọn bộ hồ sơ liên hệ công khai từ cấu hình Admin (nhóm brand_seo),
     * dùng thống nhất cho trang /lien-he, footer, Schema JSON-LD và ETag cache (0 DB query khi cache ấm).
     *
     * @return array{
     *     brand_name: string,
     *     tagline: string,
     *     company_name: string,
     *     business_license: string,
     *     business_address: string,
     *     google_maps_url: string,
     *     working_hours: string,
     *     opens_at: string,
     *     closes_at: string,
     *     hotline: string,
     *     hotline_digits: string,
     *     has_callable_hotline: bool,
     *     telephone_e164: ?string,
     *     support_email: string,
     *     zalo_url: string,
     *     social_links: array<string, array{label: string, url: string}>,
     *     signature: string
     * }
     */
    public static function getPublicContactProfile(): array
    {
        $brandName = static::getBrandName();
        $tagline = trim((string) static::getValue(
            static::GROUP_BRAND_SEO,
            'tagline',
            'Nền tảng thiệp cưới trực tuyến cao cấp'
        ));

        $hotline = trim((string) static::getValue(static::GROUP_BRAND_SEO, 'hotline', ''));
        $hotlineDigits = preg_replace('/[^0-9+]/', '', $hotline) ?: '';
        $hasCallableHotline = $hotline !== ''
            && ! str_contains(strtolower($hotline), 'x')
            && strlen(preg_replace('/\D/', '', $hotlineDigits) ?: '') >= 8;

        $telephoneE164 = null;
        if ($hasCallableHotline) {
            if (str_starts_with($hotlineDigits, '+')) {
                $telephoneE164 = $hotlineDigits;
            } elseif (str_starts_with($hotlineDigits, '0')) {
                $telephoneE164 = '+84'.substr($hotlineDigits, 1);
            } elseif (str_starts_with($hotlineDigits, '84') && strlen($hotlineDigits) >= 10) {
                $telephoneE164 = '+'.$hotlineDigits;
            } else {
                $telephoneE164 = $hotlineDigits;
            }
        }

        $supportEmail = trim((string) static::getValue(static::GROUP_BRAND_SEO, 'support_email', ''));
        if ($supportEmail === '') {
            $supportEmail = trim(static::getSupportEmail()) ?: 'support@mayhen.vn';
        }

        $companyName = trim((string) static::getValue(
            static::GROUP_BRAND_SEO,
            'company_name',
            $brandName.' (mayhen.vn)'
        )) ?: ($brandName.' (mayhen.vn)');

        $businessLicense = trim((string) static::getValue(static::GROUP_BRAND_SEO, 'business_license', ''));

        $businessAddress = trim((string) static::getValue(
            static::GROUP_BRAND_SEO,
            'business_address',
            'Hà Nội, Việt Nam'
        )) ?: 'Hà Nội, Việt Nam';

        $workingHours = trim((string) static::getValue(
            static::GROUP_BRAND_SEO,
            'working_hours',
            '08:00 - 22:00 (Thứ 2 - Chủ Nhật)'
        )) ?: '08:00 - 22:00 (Thứ 2 - Chủ Nhật)';

        $opensAt = '08:00';
        $closesAt = '22:00';
        if (preg_match('/(\d{1,2})\s*[:hH]\s*(\d{2})\s*[-–—]\s*(\d{1,2})\s*[:hH]\s*(\d{2})/u', $workingHours, $matches)) {
            $openHour = (int) $matches[1];
            $openMinute = (int) $matches[2];
            $closeHour = (int) $matches[3];
            $closeMinute = (int) $matches[4];

            if ($openHour >= 0 && $openHour <= 23 && $openMinute >= 0 && $openMinute <= 59) {
                $opensAt = sprintf('%02d:%02d', $openHour, $openMinute);
            }
            if ($closeHour >= 0 && $closeHour <= 23 && $closeMinute >= 0 && $closeMinute <= 59) {
                $closesAt = sprintf('%02d:%02d', $closeHour, $closeMinute);
            }
        }

        $rawZaloUrl = trim((string) static::getValue(static::GROUP_BRAND_SEO, 'zalo_url', ''));
        $zaloUrl = '';
        if ($rawZaloUrl !== '' && $rawZaloUrl !== '#') {
            $zaloUrl = str_starts_with($rawZaloUrl, 'http://') || str_starts_with($rawZaloUrl, 'https://')
                ? $rawZaloUrl
                : 'https://'.ltrim($rawZaloUrl, '/');
        }

        $socialLinks = static::getSocialLinks();
        $googleMapsUrl = 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($businessAddress);

        $signature = md5(json_encode([
            $brandName,
            $tagline,
            $companyName,
            $businessLicense,
            $businessAddress,
            $workingHours,
            $hotline,
            $supportEmail,
            $zaloUrl,
            $socialLinks,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '');

        return [
            'brand_name' => $brandName,
            'tagline' => $tagline,
            'company_name' => $companyName,
            'business_license' => $businessLicense,
            'business_address' => $businessAddress,
            'google_maps_url' => $googleMapsUrl,
            'working_hours' => $workingHours,
            'opens_at' => $opensAt,
            'closes_at' => $closesAt,
            'hotline' => $hotline,
            'hotline_digits' => $hotlineDigits,
            'has_callable_hotline' => $hasCallableHotline,
            'telephone_e164' => $telephoneE164,
            'support_email' => $supportEmail,
            'zalo_url' => $zaloUrl,
            'social_links' => $socialLinks,
            'signature' => $signature,
        ];
    }

    /**
     * Lấy đường dẫn URL tuyệt đối của Favicon thương hiệu đã cấu hình trong Admin.
     */
    public static function getFaviconUrl(): string
    {
        $val = (string) static::getValue(static::GROUP_BRAND_SEO, 'brand_favicon', '/storage/images/client/business/mayhen-favicon.png');
        $val = trim($val);
        if ($val === '') {
            $val = '/storage/images/client/business/mayhen-favicon.png';
        }

        // Tự động chuẩn hóa hai chiều giữa /storage/images/client/business/ và /storage/client/images/business/
        if (str_starts_with($val, '/storage/images/client/business/') && ! file_exists(public_path(ltrim($val, '/')))) {
            $corrected = str_replace('/storage/images/client/business/', '/storage/client/images/business/', $val);
            if (file_exists(public_path(ltrim($corrected, '/')))) {
                $val = $corrected;
            }
        } elseif (str_starts_with($val, '/storage/client/images/business/') && ! file_exists(public_path(ltrim($val, '/')))) {
            $corrected = str_replace('/storage/client/images/business/', '/storage/images/client/business/', $val);
            if (file_exists(public_path(ltrim($corrected, '/')))) {
                $val = $corrected;
            }
        }

        if (str_starts_with($val, 'http://') || str_starts_with($val, 'https://')) {
            return $val;
        }

        return url($val);
    }

    /**
     * Lấy URL Favicon hợp lệ đã cấu hình trong Admin Settings cho UI (logo AI Mây, badge thương hiệu).
     * Trả về null khi chưa cấu hình hoặc tệp cục bộ không tồn tại để giao diện fallback mượt sang SVG.
     */
    public static function getValidFaviconUrl(): ?string
    {
        $map = static::getGroupMap(static::GROUP_BRAND_SEO);

        if (array_key_exists('brand_favicon', $map)) {
            $raw = trim((string) ($map['brand_favicon'] ?? ''));
            if ($raw === '') {
                return null;
            }
        } else {
            $raw = '/storage/images/client/business/mayhen-favicon.png';
        }

        if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
            return filter_var($raw, FILTER_VALIDATE_URL) !== false ? $raw : null;
        }

        $parsedPath = (string) (parse_url($raw, PHP_URL_PATH) ?? $raw);
        $normalized = '/'.ltrim($parsedPath, '/');

        if (! is_file(public_path(ltrim($normalized, '/')))) {
            if (str_starts_with($normalized, '/storage/images/client/business/')) {
                $alt = str_replace('/storage/images/client/business/', '/storage/client/images/business/', $normalized);
                if (is_file(public_path(ltrim($alt, '/')))) {
                    $normalized = $alt;
                }
            } elseif (str_starts_with($normalized, '/storage/client/images/business/')) {
                $alt = str_replace('/storage/client/images/business/', '/storage/images/client/business/', $normalized);
                if (is_file(public_path(ltrim($alt, '/')))) {
                    $normalized = $alt;
                }
            }
        }

        $relativePath = ltrim($normalized, '/');
        if (! is_file(public_path($relativePath))) {
            return null;
        }

        $resolvedUrl = resolve_webp_asset('/'.$relativePath);
        $query = parse_url($raw, PHP_URL_QUERY);
        if (is_string($query) && $query !== '') {
            return $resolvedUrl.(str_contains($resolvedUrl, '?') ? '&' : '?').$query;
        }

        return $resolvedUrl;
    }

    /**
     * Lấy địa chỉ email hệ thống nội bộ (admin@mayhen.vn).
     */
    public static function getAdminEmail(): string
    {
        return (string) static::getValue(static::GROUP_MAIL, 'mail_from_admin', 'admin@mayhen.vn');
    }

    /**
     * Lấy địa chỉ email hỗ trợ khách hàng (support@mayhen.vn).
     */
    public static function getSupportEmail(): string
    {
        return (string) static::getValue(static::GROUP_MAIL, 'mail_from_support', 'support@mayhen.vn');
    }

    /**
     * Lấy địa chỉ email chỉ gửi thông báo tự động (no-reply@mayhen.vn).
     */
    public static function getNoreplyEmail(): string
    {
        return (string) static::getValue(static::GROUP_MAIL, 'mail_from_noreply', 'no-reply@mayhen.vn');
    }

    /**
     * Tự động áp dụng cấu hình máy chủ thư điện tử (SMTP) từ Admin vào Laravel Mail Runtime.
     */
    public static function applyMailRuntimeConfiguration(): void
    {
        try {
            $settings = static::getGroupMap(static::GROUP_MAIL);
            if (empty($settings['mail_host'])) {
                return;
            }

            $mailer = $settings['mail_mailer'] ?? 'smtp';
            $host = $settings['mail_host'];
            $port = (int) ($settings['mail_port'] ?? 587);
            $encryption = $settings['mail_encryption'] ?? 'tls';
            if ($encryption === 'none') {
                $encryption = null;
            }

            $username = $settings['mail_username'] ?? null;
            $password = $settings['mail_password'] ?? null;
            $fromAddress = $settings['mail_from_address'] ?? ($settings['mail_from_noreply'] ?? 'no-reply@mayhen.vn');
            $fromName = $settings['mail_from_name'] ?? static::getBrandName();

            config([
                'mail.default' => $mailer,
                'mail.mailers.smtp.transport' => 'smtp',
                'mail.mailers.smtp.host' => $host,
                'mail.mailers.smtp.port' => $port,
                'mail.mailers.smtp.encryption' => $encryption,
                'mail.mailers.smtp.username' => $username,
                'mail.mailers.smtp.password' => $password,
                'mail.from.address' => $fromAddress,
                'mail.from.name' => $fromName,
            ]);
        } catch (\Throwable $e) {
            // Phòng vệ an toàn khi khởi tạo ban đầu hoặc migrate
        }
    }

    public static function setValue(string $group, string $key, mixed $value, ?int $userId = null): static
    {
        $setting = static::firstOrNew(['group' => $group, 'key' => $key]);
        $setting->value = (string) $value;
        $setting->updated_by = $userId;
        $setting->save();

        return $setting;
    }
}
