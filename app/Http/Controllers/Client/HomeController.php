<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\InvitationTemplate;
use App\Models\PlatformSetting;
use App\Models\Review;
use App\Services\InvitationTemplateCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    public const GUEST_HTML_CACHE_KEY = 'mayhen_home_guest_html_v2';

    public const GUEST_HTML_CACHE_KEYS_REGISTRY = 'mayhen_home_guest_html_keys_v2';

    /**
     * Runtime In-Memory Static Memoization cho các worker PHP (FPM / Octane).
     */
    protected static ?Collection $memoizedReviews = null;

    protected static ?string $memoizedHeroBanner = null;

    protected static ?string $memoizedHeroBannerMobile = null;

    /**
     * Sinh khóa cache HTML riêng theo scheme + host (tránh dính lẫn http/https hoặc port khác nhau).
     */
    public static function guestCacheKeyForRequest(Request $request): string
    {
        return self::GUEST_HTML_CACHE_KEY.'_'.md5($request->getSchemeAndHttpHost());
    }

    /**
     * Xóa sạch RAM memoization & cache HTML khách vãng lai khi có cập nhật dữ liệu trang chủ.
     */
    public static function clearMemoization(): void
    {
        self::$memoizedReviews = null;
        self::$memoizedHeroBanner = null;
        self::$memoizedHeroBannerMobile = null;
        Cache::forget('mayhen_home_guest_html_v1');
        Cache::forget(self::GUEST_HTML_CACHE_KEY);

        $registeredKeys = Cache::get(self::GUEST_HTML_CACHE_KEYS_REGISTRY, []);
        if (is_array($registeredKeys)) {
            foreach ($registeredKeys as $cacheKey) {
                if (is_string($cacheKey) && $cacheKey !== '') {
                    Cache::forget($cacheKey);
                }
            }
        }
        Cache::forget(self::GUEST_HTML_CACHE_KEYS_REGISTRY);
    }

    /**
     * Hiển thị Trang chủ Mây Hẹn (Landing Page).
     */
    public function index(Request $request): Response|View
    {
        // Fast-path siêu tốc cho khách vãng lai ở môi trường production/staging (tắt ở local/testing để tránh lệch port 8000/8003):
        // Bỏ qua các query tracking (fbclid, gclid, utm_*, zarsource...) để khách từ QC/Zalo vẫn trúng Full-Page Cache (< 10ms, 0 DB query).
        $isCacheableGuest = ! app()->environment(['local', 'testing'])
            && ! auth()->check()
            && ! $request->session()->has('errors')
            && ! $request->session()->has('status')
            && ! $request->session()->has('success')
            && ! $request->session()->has('error')
            && ! $request->session()->has('impersonator_id')
            && ! $this->hasNonTrackingQueryParams($request);

        $guestCacheKey = self::guestCacheKeyForRequest($request);
        $edgeCacheControl = app()->environment(['local', 'testing'])
            ? 'no-cache, private'
            : 'public, max-age=300, s-maxage=86400, stale-while-revalidate=604800';

        if ($isCacheableGuest) {
            $cached = Cache::get($guestCacheKey);
            if (is_array($cached) && isset($cached['etag'], $cached['html'])) {
                if ($request->header('If-None-Match') === $cached['etag']) {
                    return response('', 304)
                        ->header('ETag', $cached['etag'])
                        ->header('Cache-Control', $edgeCacheControl);
                }

                $html = str_replace('__MAYHEN_CSRF_TOKEN__', (string) csrf_token(), (string) $cached['html']);

                return response($html, 200)
                    ->header('Content-Type', 'text/html; charset=UTF-8')
                    ->header('Cache-Control', $edgeCacheControl)
                    ->header('ETag', $cached['etag']);
            }
        }

        // 1 & 2. Lấy 8 Mẫu thiệp nổi bật, 8 Mẫu cho lưới Mục 2 và 20 Mẫu cho Bộ Sưu Tập Hình Ảnh (#bo-suu-tap)
        $featuredTemplates = InvitationTemplateCatalog::featured(8);
        $gridTemplates = InvitationTemplateCatalog::gallery(8);
        $galleryTemplates = InvitationTemplateCatalog::gallery(20);

        // 3. Lấy đánh giá nổi bật (Featured Reviews) - Cache mảng thuần + Static RAM Memoization (0 DB Query trên cache ấm)
        if (self::$memoizedReviews === null) {
            $rawReviews = Cache::remember('mayhen_home_featured_reviews_v2', 3600, function (): array {
                return Review::with(['template:id,name,slug'])
                    ->featured()
                    ->take(6)
                    ->get()
                    ->map(fn (Review $r): array => [
                        'attributes' => $r->getAttributes(),
                        'template' => $r->template ? $r->template->getAttributes() : null,
                    ])
                    ->all();
            });

            $hydratedReviews = new Collection;
            if (is_array($rawReviews)) {
                foreach ($rawReviews as $row) {
                    if (! is_array($row) || ! isset($row['attributes']) || ! is_array($row['attributes'])) {
                        continue;
                    }
                    $review = (new Review)->newFromBuilder($row['attributes']);
                    if (! empty($row['template']) && is_array($row['template'])) {
                        $review->setRelation('template', (new InvitationTemplate)->newFromBuilder($row['template']));
                    }
                    $hydratedReviews->push($review);
                }
            }
            self::$memoizedReviews = $hydratedReviews;
        }
        $featuredReviews = self::$memoizedReviews;

        // 4. Lấy cấu hình ảnh nền Hero Trang Chủ (Desktop 16:9 & Mobile 9:16 TikTok — đã có sẵn cache nhóm brand_seo)
        if (self::$memoizedHeroBanner === null) {
            self::$memoizedHeroBanner = PlatformSetting::getValue(PlatformSetting::GROUP_BRAND_SEO, 'home_hero_banner', '/storage/images/client/banners/banner-home.webp') ?: '/storage/images/client/banners/banner-home.webp';
        }
        $heroBannerUrl = self::$memoizedHeroBanner;

        if (self::$memoizedHeroBannerMobile === null) {
            self::$memoizedHeroBannerMobile = PlatformSetting::getValue(PlatformSetting::GROUP_BRAND_SEO, 'home_hero_banner_mobile', '/storage/images/client/banners/banner-home-mobile.webp') ?: '/storage/images/client/banners/banner-home-mobile.webp';
        }
        $heroBannerMobileUrl = self::$memoizedHeroBannerMobile;

        $viewData = [
            'featuredTemplates' => $featuredTemplates,
            'gridTemplates' => $gridTemplates,
            'galleryTemplates' => $galleryTemplates,
            'featuredReviews' => $featuredReviews,
            'heroBannerUrl' => $heroBannerUrl,
            'heroBannerMobileUrl' => $heroBannerMobileUrl,
        ];

        // 5. Nếu người dùng đã đăng nhập, trả về view cá nhân hóa (không cache qua CDN)
        if (auth()->check()) {
            return view('client.pages.home', $viewData);
        }

        // 6. Tối ưu cho khách vãng lai: ETag & HTTP 304 Not Modified + Full-Page HTML Cache (chỉ áp dụng ngoài local/testing)
        $isLocalOrTesting = app()->environment(['local', 'testing']);

        $etag = '"mayhen_home_v4_'.md5(
            $request->getSchemeAndHttpHost().'_'.
            $featuredTemplates->pluck('id')->join(',').'_'.
            $galleryTemplates->count().'_'.
            $featuredReviews->pluck('id')->join(',').'_'.
            $heroBannerUrl.'_'.
            $heroBannerMobileUrl.'_'.
            PlatformSetting::getBrandName().'_'.
            client_chrome_etag_salt()
        ).'"';

        if (! $isLocalOrTesting && $request->header('If-None-Match') === $etag) {
            return response('', 304)
                ->header('ETag', $etag)
                ->header('Cache-Control', $edgeCacheControl);
        }

        $renderedHtml = view('client.pages.home', $viewData)->render();
        $minifiedHtml = $this->minifyHtmlSafely($renderedHtml);

        if ($isCacheableGuest && ! str_contains(strtolower($minifiedHtml), 'noindex')) {
            $token = (string) csrf_token();
            $cacheableHtml = $token !== ''
                ? str_replace($token, '__MAYHEN_CSRF_TOKEN__', $minifiedHtml)
                : $minifiedHtml;

            Cache::put($guestCacheKey, [
                'etag' => $etag,
                'html' => $cacheableHtml,
            ], 86400);

            $registeredKeys = Cache::get(self::GUEST_HTML_CACHE_KEYS_REGISTRY, []);
            if (! is_array($registeredKeys)) {
                $registeredKeys = [];
            }
            if (! in_array($guestCacheKey, $registeredKeys, true)) {
                $registeredKeys[] = $guestCacheKey;
                Cache::put(self::GUEST_HTML_CACHE_KEYS_REGISTRY, $registeredKeys, 86400);
            }
        }

        $response = response($minifiedHtml, 200)
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Cache-Control', $edgeCacheControl);

        if (! $isLocalOrTesting) {
            $response->header('ETag', $etag);
        }

        return $response;
    }

    /**
     * Chỉ coi là query thực sự nếu có tham số ngoài nhóm tracking quảng cáo/mạng xã hội.
     */
    protected function hasNonTrackingQueryParams(Request $request): bool
    {
        $query = $request->query();
        if ($query === []) {
            return false;
        }

        $trackingExact = [
            'fbclid', 'gclid', 'dclid', 'msclkid', 'ttclid', 'yclid',
            'zarsource', 'ref', 'mc_cid', 'mc_eid', '_ga', '_gl', 'perf',
            'fb_action_ids', 'fb_action_types', 'fb_source', 's',
        ];
        foreach (array_keys($query) as $key) {
            $lower = strtolower((string) $key);
            if (in_array($lower, $trackingExact, true) || str_starts_with($lower, 'utm_')) {
                continue;
            }

            return true;
        }

        return false;
    }

    /**
     * Nén khoảng trắng thừa giữa các thẻ HTML an toàn (giữ nguyên tuyệt đối nội dung script/style/pre/textarea).
     */
    protected function minifyHtmlSafely(string $html): string
    {
        $preserved = [];
        $protected = preg_replace_callback(
            '#<(script|style|pre|textarea)\b[^>]*>.*?</\1>#is',
            function (array $matches) use (&$preserved): string {
                $key = '___MAYHEN_PRESERVE_'.count($preserved).'___';
                $preserved[$key] = $matches[0];

                return $key;
            },
            $html
        );

        if (! is_string($protected)) {
            return $html;
        }

        // Bỏ comment HTML thuần (giữ nguyên conditional comments nếu có)
        $protected = preg_replace('/<!--(?!\[if).*?-->/s', '', $protected) ?? $protected;
        // Gộp khoảng trắng/xuống dòng giữa các thẻ
        $protected = preg_replace('/>\s+</', '><', $protected) ?? $protected;

        return $preserved !== [] ? strtr($protected, $preserved) : $protected;
    }
}
