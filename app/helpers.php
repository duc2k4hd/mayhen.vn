<?php

use App\Services\Intelligence\SafeAiMarkdownFormatter;
use Illuminate\Support\Facades\Cache;

if (! function_exists('asset_v')) {
    /**
     * Generate an asset path for the application with filemtime query parameter for cache busting.
     */
    function asset_v(string $path): string
    {
        // Don't modify external URLs or data URIs
        if (preg_match('#^(https?:)?//#i', $path) || str_starts_with($path, 'data:')) {
            return $path;
        }

        static $versionCache = [];

        $parsedUrl = parse_url($path);
        $cleanPath = ltrim($parsedUrl['path'] ?? $path, '/');

        // Tự động ưu tiên bản rút gọn (.min.css / .min.js) nếu tồn tại và mới hơn hoặc bằng bản gốc
        if (preg_match('/^(.*)(?<!\.min)\.(css|js)$/i', $cleanPath, $m)) {
            $minCandidate = $m[1].'.min.'.$m[2];
            $srcFull = public_path($cleanPath);
            $minFull = public_path($minCandidate);
            if (file_exists($minFull) && (! file_exists($srcFull) || filemtime($minFull) >= filemtime($srcFull))) {
                $cleanPath = $minCandidate;
            }
        }

        if (! isset($versionCache[$cleanPath])) {
            $fullPath = public_path($cleanPath);

            if (file_exists($fullPath)) {
                $versionCache[$cleanPath] = (string) filemtime($fullPath);
            } else {
                $resPath = resource_path($cleanPath);
                if (file_exists($resPath)) {
                    $versionCache[$cleanPath] = (string) filemtime($resPath);
                } else {
                    $versionCache[$cleanPath] = '1.0';
                }
            }
        }

        $version = $versionCache[$cleanPath];

        $baseAsset = asset($cleanPath);
        if (isset($parsedUrl['query']) && $parsedUrl['query'] !== '') {
            if (preg_match('/(?:^|&)v=[^&]*/', $parsedUrl['query'])) {
                $newQuery = preg_replace('/(?:^|&)v=[^&]*/', '&v='.$version, $parsedUrl['query']);
                $newQuery = ltrim($newQuery, '&');

                return $baseAsset.'?'.$newQuery;
            }

            return $baseAsset.'?'.$parsedUrl['query'].'&v='.$version;
        }

        return $baseAsset.'?v='.$version;
    }
}

if (! function_exists('asset_versioned')) {
    /**
     * Alias for asset_v().
     */
    function asset_versioned(string $path): string
    {
        return asset_v($path);
    }
}

if (! function_exists('preview_poster_url')) {
    /**
     * Bản cắt phần đầu (nhẹ) của ảnh xem trước toàn trang, do `mayhen:optimize-assets` sinh ra
     * cạnh ảnh gốc với hậu tố `-poster`. Chưa có thì trả về đúng URL đã truyền vào.
     */
    function preview_poster_url(?string $url): string
    {
        static $cache = [];

        $url = (string) $url;
        if (isset($cache[$url])) {
            return $cache[$url];
        }

        $path = (string) parse_url($url, PHP_URL_PATH);
        $host = parse_url($url, PHP_URL_HOST);
        $isLocal = $host === null || $host === parse_url((string) config('app.url'), PHP_URL_HOST) || $host === request()->getHost();

        if (! $isLocal || ! preg_match('#^/storage/templates/.+(?<!-poster)\.webp$#', $path)) {
            return $cache[$url] = $url;
        }

        $posterPath = substr($path, 0, -5).'-poster.webp';
        $posterFile = storage_path('app/public/'.substr($posterPath, strlen('/storage/')));

        return $cache[$url] = is_file($posterFile) ? str_replace($path, $posterPath, $url) : $url;
    }
}

if (! function_exists('inline_core_css')) {
    /**
     * Đọc, nối và rút gọn các tệp CSS cốt lõi (tokens, base, layout, buttons, header)
     * để nhúng trực tiếp vào <head>, triệt tiêu hoàn toàn các request chặn hiển thị (render-blocking).
     *
     * @param  array<int, string>  $paths
     */
    function inline_core_css(array $paths): string
    {
        static $ramCache = [];

        $sigParts = [];
        $fullPaths = [];
        foreach ($paths as $rel) {
            $clean = ltrim($rel, '/');
            $full = public_path($clean);
            if (is_file($full)) {
                $fullPaths[] = $full;
                $sigParts[] = $clean.':'.filemtime($full);
            }
        }

        if ($fullPaths === []) {
            return '';
        }

        $cacheKey = 'mayhen_inline_core_css_v2_'.md5(implode('|', $sigParts));
        if (isset($ramCache[$cacheKey])) {
            return $ramCache[$cacheKey];
        }

        return $ramCache[$cacheKey] = Cache::remember($cacheKey, 86400, function () use ($fullPaths): string {
            $combined = '';
            foreach ($fullPaths as $file) {
                $combined .= "\n".(string) file_get_contents($file);
            }

            // Rút gọn CSS an toàn: bỏ comment /* ... */, gộp khoảng trắng thừa
            // TUYỆT ĐỐI giữ nguyên khoảng trắng quanh toán tử + và - để không làm hỏng biểu thức calc(100% + 10px)
            $css = preg_replace('!/\*[^*]*\*+([^/][^*]*\*+)*/!', '', $combined) ?? $combined;
            $css = preg_replace('/\s+/', ' ', $css) ?? $css;
            $css = preg_replace('/\s*([{}:;,>~])\s*/', '$1', $css) ?? $css;
            $css = str_replace(';}', '}', $css);

            return trim($css);
        });
    }
}

if (! function_exists('safe_ai_markdown_html')) {
    /**
     * Chuyển đổi Markdown nhẹ từ AI / Knowledge Engine sang HTML sạch an toàn XSS.
     */
    function safe_ai_markdown_html(?string $text): string
    {
        return SafeAiMarkdownFormatter::toHtml($text);
    }
}

if (! function_exists('safe_ai_markdown_inline')) {
    /**
     * Chuyển đổi chỉ các định dạng inline (**đậm**, *nghiêng*, `mã`) từ văn bản sang HTML an toàn XSS.
     */
    function safe_ai_markdown_inline(?string $text): string
    {
        return SafeAiMarkdownFormatter::toInlineHtml($text);
    }
}

if (! function_exists('resolve_webp_asset')) {
    /**
     * Ưu tiên phục vụ bản nén WebP song song (nếu đã tồn tại trên đĩa) cho các ảnh PNG/JPG tĩnh như brand-logo,
     * giữ nguyên URL gốc an toàn khi chưa có bản WebP hoặc là URL ngoài.
     */
    function resolve_webp_asset(string $path): string
    {
        if ($path === '' || preg_match('#^(https?:)?//#i', $path) || str_starts_with($path, 'data:')) {
            return $path;
        }

        static $webpCache = [];

        $cleanPath = ltrim((string) (parse_url($path, PHP_URL_PATH) ?? $path), '/');
        if (isset($webpCache[$cleanPath])) {
            return asset($webpCache[$cleanPath]);
        }

        if (preg_match('/^(.+)\.(png|jpe?g)$/i', $cleanPath, $m)) {
            $webpCandidate = $m[1].'.webp';
            if (is_file(public_path($webpCandidate))) {
                $webpCache[$cleanPath] = $webpCandidate;

                return asset($webpCandidate);
            }
        }

        $webpCache[$cleanPath] = $cleanPath;

        return asset($cleanPath);
    }
}

if (! function_exists('client_chrome_etag_salt')) {
    /**
     * Trả về mtime mới nhất của các layout/component dùng chung (head, header, footer, bottom-nav)
     * để ETag của mọi trang client tự động làm mới mỗi khi cập nhật thanh điều hướng hoặc giao diện chung.
     */
    function client_chrome_etag_salt(): int
    {
        static $cachedMtime = null;
        if ($cachedMtime !== null) {
            return $cachedMtime;
        }

        $files = [
            resource_path('views/client/layouts/master.blade.php'),
            resource_path('views/client/components/head.blade.php'),
            resource_path('views/client/components/header.blade.php'),
            resource_path('views/client/components/footer.blade.php'),
            resource_path('views/client/components/bottom-nav.blade.php'),
            resource_path('views/client/components/chatbot.blade.php'),
            resource_path('views/client/components/chatbot-logo.blade.php'),
            resource_path('views/client/components/cookie-consent-banner.blade.php'),
        ];

        $max = 0;
        foreach ($files as $file) {
            if (is_file($file)) {
                $t = (int) @filemtime($file);
                if ($t > $max) {
                    $max = $t;
                }
            }
        }

        return $cachedMtime = $max;
    }
}

if (! function_exists('safe_data_image')) {
    /**
     * Chỉ nhận ảnh nhúng `data:` thật sự là ảnh (đúng định dạng), hoặc SVG không chứa script/liên kết.
     * Mọi thứ khác (data:text/html, ảnh giả...) trả về null để mẫu lùi về ảnh mặc định.
     */
    function safe_data_image(string $value): ?string
    {
        if (preg_match('#^data:image/(png|jpeg|webp|gif);base64,([A-Za-z0-9+/=]+)$#D', $value, $matches)) {
            $decoded = base64_decode($matches[2], true);
            $image = $decoded === false ? false : @getimagesizefromstring($decoded);

            return $image !== false && ($image['mime'] ?? '') === 'image/'.$matches[1] ? $value : null;
        }

        if (! preg_match('#^data:image/svg\+xml;(base64|utf8),(.+)$#Ds', $value, $matches)) {
            return null;
        }

        $svg = $matches[1] === 'base64' ? base64_decode($matches[2], true) : rawurldecode($matches[2]);
        $document = new DOMDocument;
        if (! is_string($svg) || str_contains(strtoupper($svg), '<!DOCTYPE') || ! @$document->loadXML($svg, LIBXML_NONET)) {
            return null;
        }

        $unsafe = (new DOMXPath($document))->query('//*[not(local-name()="svg" or local-name()="g" or local-name()="rect" or local-name()="path" or local-name()="circle" or local-name()="text" or local-name()="tspan" or local-name()="defs" or local-name()="clipPath" or local-name()="polygon" or local-name()="polyline" or local-name()="line" or local-name()="ellipse")] | //@*[starts-with(translate(local-name(), "ABCDEFGHIJKLMNOPQRSTUVWXYZ", "abcdefghijklmnopqrstuvwxyz"), "on") or local-name()="href" or local-name()="style"]');

        return $document->documentElement?->localName === 'svg' && $unsafe->length === 0 ? $value : null;
    }
}
