<?php

namespace App\Console\Commands;

use App\Http\Controllers\Client\HomeController;
use App\Models\InvitationTemplate;
use App\Services\CloudflareR2StorageService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

class OptimizeClientAssetsCommand extends Command
{
    protected $signature = 'mayhen:optimize-assets';

    protected $description = 'Rút gọn CSS/JS client (.min.css / .min.js) và nén tối ưu ảnh Hero Banner / ảnh mockup trang chủ bằng PHP GD';

    /**
     * @var array<int, string>
     */
    private const CSS_TARGETS = [
        'assets/client/css/pages/home.css',
        'assets/client/css/pages/templates.css',
        'assets/client/css/components/footer.css',
        'assets/client/css/components/bottom-nav.css',
        'assets/client/css/components/chatbot.css',
        'assets/client/css/components/atelier-loader.css',
        'assets/client/css/components/forms.css',
        'assets/client/css/components/seasonal-fall.css',
        'assets/client/css/components/cookie-consent.css',
    ];

    /**
     * @var array<int, string>
     */
    private const JS_TARGETS = [
        'assets/client/js/pages/home.js',
        'assets/client/js/components/chatbot.js',
        'assets/client/js/components/seasonal-fall.js',
        'assets/client/js/components/header.js',
        'assets/client/js/components/atelier-loader.js',
        'assets/client/js/components/cookie-consent.js',
        'assets/client/js/common/dom.js',
    ];

    public function handle(): int
    {
        $cssCount = 0;
        foreach (self::CSS_TARGETS as $rel) {
            $src = public_path($rel);
            if (! is_file($src)) {
                continue;
            }
            $dst = preg_replace('/\.css$/i', '.min.css', $src);
            $raw = (string) file_get_contents($src);
            $min = $this->minifyCss($raw);
            file_put_contents($dst, $min);
            $cssCount++;
        }

        $jsCount = 0;
        foreach (self::JS_TARGETS as $rel) {
            $src = public_path($rel);
            if (! is_file($src)) {
                continue;
            }
            $dst = preg_replace('/\.js$/i', '.min.js', $src);
            $raw = (string) file_get_contents($src);
            $min = $this->minifyJsSafely($raw);
            file_put_contents($dst, $min);
            $jsCount++;
        }

        $imgOptimized = $this->optimizeHeroAndMockupImages();
        $logoOptimized = $this->optimizeBrandLogoImages();
        $previewOptimized = $this->optimizeTemplateFullPagePreviews();
        $r2PreviewOptimized = $this->optimizeRemoteR2PngPreviews();

        HomeController::clearMemoization();

        $this->info("Đã rút gọn {$cssCount} tệp CSS, {$jsCount} tệp JS, tối ưu {$imgOptimized} ảnh Hero/mockup, {$logoOptimized} logo WebP, {$previewOptimized} ảnh preview cục bộ và {$r2PreviewOptimized} ảnh PNG trên R2.");

        return self::SUCCESS;
    }

    private function minifyCss(string $css): string
    {
        $css = preg_replace('!/\*[^*]*\*+([^/][^*]*\*+)*/!', '', $css) ?? $css;
        $css = preg_replace('/\s+/', ' ', $css) ?? $css;
        $css = preg_replace('/\s*([{}:;,>~])\s*/', '$1', $css) ?? $css;
        $css = str_replace(';}', '}', $css);

        return trim($css);
    }

    /**
     * Rút gọn JS an toàn (chỉ bỏ comment block/line ngoài chuỗi/regex và khoảng trắng đầu/cuối dòng),
     * giữ nguyên xuống dòng để không bao giờ phá vỡ ASI (Automatic Semicolon Insertion).
     */
    private function minifyJsSafely(string $js): string
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", $js);
        $lines = explode("\n", $normalized);
        $out = [];
        $inBlockComment = false;

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                continue;
            }

            if ($inBlockComment) {
                $endPos = strpos($trimmed, '*/');
                if ($endPos !== false) {
                    $inBlockComment = false;
                    $rest = trim(substr($trimmed, $endPos + 2));
                    if ($rest !== '' && ! str_starts_with($rest, '//')) {
                        $out[] = $rest;
                    }
                }

                continue;
            }

            if (str_starts_with($trimmed, '/*')) {
                $endPos = strpos($trimmed, '*/', 2);
                if ($endPos === false) {
                    $inBlockComment = true;
                } else {
                    $rest = trim(substr($trimmed, $endPos + 2));
                    if ($rest !== '' && ! str_starts_with($rest, '//')) {
                        $out[] = $rest;
                    }
                }

                continue;
            }

            if (str_starts_with($trimmed, '//')) {
                continue;
            }

            $out[] = $trimmed;
        }

        return implode("\n", $out)."\n";
    }

    private function optimizeHeroAndMockupImages(): int
    {
        if (! extension_loaded('gd') || ! function_exists('imagewebp')) {
            return 0;
        }

        $count = 0;

        // 1. Nén các ảnh Hero Banner quá nặng trong storage/app/public/images/client/banners/
        $bannerDirs = array_unique(array_filter([
            storage_path('app/public/images/client/banners'),
            public_path('storage/images/client/banners'),
        ], fn (string $d): bool => File::isDirectory($d)));

        foreach ($bannerDirs as $dir) {
            foreach (File::glob($dir.'/banner-home*.webp') as $file) {
                $isMobile = str_contains(basename($file), 'mobile');
                $sizeLimit = $isMobile ? 70 * 1024 : 120 * 1024;
                if (filesize($file) <= $sizeLimit) {
                    continue;
                }
                $maxWidth = $isMobile ? 640 : 1360;
                $quality = $isMobile ? 72 : 75;
                if ($this->resizeAndCompressWebp($file, $file, $maxWidth, $quality)) {
                    $count++;
                }
            }
        }

        // 2. Tạo bản kích thước vừa khít (360px) cho 2 ảnh mockup điện thoại trong Hero
        $mockupTargets = [
            [
                'src' => resource_path('views/client/invitations/giua-muon-ngan-vi-sao/assets/hero-placeholder.webp'),
                'dst' => public_path('assets/client/images/hero-mockup-center.webp'),
                'maxW' => 360,
                'q' => 78,
            ],
            [
                'src' => resource_path('views/client/invitations/hanh-phuc-mang-ten-chung-minh/assets/hero-couple.webp'),
                'dst' => public_path('assets/client/images/hero-mockup-right.webp'),
                'maxW' => 320,
                'q' => 76,
            ],
            [
                'src' => resource_path('views/client/invitations/ngay-tinh-yeu-dom-hoa/assets/images/hero-couple.webp'),
                'dst' => public_path('assets/client/images/vignette-left.webp'),
                'maxW' => 260,
                'q' => 74,
            ],
            [
                'src' => resource_path('views/client/invitations/tron-kiep-nay-ben-nhau/assets/images/hero-couple.webp'),
                'dst' => public_path('assets/client/images/vignette-right.webp'),
                'maxW' => 260,
                'q' => 74,
            ],
        ];

        File::ensureDirectoryExists(public_path('assets/client/images'));
        foreach ($mockupTargets as $t) {
            if (is_file($t['src']) && $this->resizeAndCompressWebp($t['src'], $t['dst'], $t['maxW'], $t['q'])) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Tạo bản WebP nhẹ (~4-6 KB) song song cho các logo PNG thương hiệu (mayhen-logo.png, brand-logo-*.png)
     * để resolve_webp_asset() tự phục vụ siêu nhẹ trên header mà giữ nguyên fallback PNG.
     */
    private function optimizeBrandLogoImages(): int
    {
        if (! extension_loaded('gd') || ! function_exists('imagewebp')) {
            return 0;
        }

        $dirs = array_unique(array_filter([
            storage_path('app/public/images/client/business'),
            public_path('storage/images/client/business'),
        ], fn (string $d): bool => File::isDirectory($d)));

        $count = 0;
        foreach ($dirs as $dir) {
            foreach (File::glob($dir.'/*logo*.png') as $pngFile) {
                $webpFile = preg_replace('/\.png$/i', '.webp', $pngFile);
                if (! is_string($webpFile)) {
                    continue;
                }
                if (is_file($webpFile) && filemtime($webpFile) >= filemtime($pngFile)) {
                    continue;
                }
                if ($this->convertImageToWebp($pngFile, $webpFile, 272, 82)) {
                    $count++;
                }
            }
        }

        return $count;
    }

    /**
     * Tự động nén các ảnh full_page_preview dạng PNG nặng (nhiều MB) đang nằm trên Cloudflare R2 (media.mayhen.vn)
     * sang WebP 360px có Cache-Control 1 năm và cập nhật lại URL trong DB mẫu thiệp.
     */
    private function optimizeRemoteR2PngPreviews(): int
    {
        if (! extension_loaded('gd') || ! function_exists('imagewebp')) {
            return 0;
        }

        /** @var CloudflareR2StorageService $r2 */
        $r2 = app(CloudflareR2StorageService::class);
        if (! $r2->isConfigured()) {
            return 0;
        }

        $publicBase = rtrim((string) $r2->getPublicUrl(), '/');
        if ($publicBase === '') {
            return 0;
        }

        $count = 0;
        $templates = InvitationTemplate::query()->where('is_active', true)->get();

        foreach ($templates as $tpl) {
            $cfg = is_array($tpl->default_config) ? $tpl->default_config : [];
            $previewUrl = (string) ($cfg['full_page_preview'] ?? '');
            if ($previewUrl === '' || ! str_starts_with($previewUrl, $publicBase.'/') || ! preg_match('/\.png$/i', $previewUrl)) {
                continue;
            }

            try {
                $response = Http::timeout(25)->get($previewUrl);
                if (! $response->successful() || strlen($response->body()) < 400 * 1024) {
                    continue;
                }

                $tmpPng = tempnam(sys_get_temp_dir(), 'mh_r2_png_');
                $tmpWebp = tempnam(sys_get_temp_dir(), 'mh_r2_webp_');
                if ($tmpPng === false || $tmpWebp === false) {
                    continue;
                }

                file_put_contents($tmpPng, $response->body());
                $converted = $this->convertImageToWebp($tmpPng, $tmpWebp, 360, 76);

                if ($converted && is_file($tmpWebp) && filesize($tmpWebp) > 0) {
                    $oldStoragePath = $r2->extractStoragePath($previewUrl);
                    $newStoragePath = preg_replace('/\.png$/i', '.webp', $oldStoragePath);

                    if (is_string($newStoragePath) && $newStoragePath !== '' && $r2->putObject($newStoragePath, (string) file_get_contents($tmpWebp), 'image/webp')) {
                        $cfg['full_page_preview'] = $r2->url($newStoragePath);
                        $tpl->default_config = $cfg;
                        $tpl->save();
                        $count++;
                    }
                }

                @unlink($tmpPng);
                @unlink($tmpWebp);
            } catch (\Throwable) {
                continue;
            }
        }

        return $count;
    }

    /**
     * Nén tối ưu các ảnh full-page preview quá nặng trong storage/app/public/templates/{slug}/preview/
     * (chuyển PNG > 400KB sang WebP 360px và nén WebP > 220KB) để hiển thị full-page sắc nét mà vẫn siêu nhẹ.
     */
    private function optimizeTemplateFullPagePreviews(): int
    {
        if (! extension_loaded('gd') || ! function_exists('imagewebp')) {
            return 0;
        }

        $previewRoot = storage_path('app/public/templates');
        if (! File::isDirectory($previewRoot)) {
            return 0;
        }

        $count = 0;

        foreach (File::directories($previewRoot) as $slugDir) {
            $previewDir = $slugDir.DIRECTORY_SEPARATOR.'preview';
            if (! File::isDirectory($previewDir)) {
                continue;
            }

            $slug = basename($slugDir);

            // 1. Chuyển các file PNG full-page quá nặng (> 400KB) sang WebP 360px và cập nhật DB nếu mẫu đang trỏ vào file đó
            foreach (File::glob($previewDir.'/*.png') as $pngFile) {
                if (filesize($pngFile) <= 400 * 1024) {
                    continue;
                }

                $webpFile = preg_replace('/\.png$/i', '.webp', $pngFile);
                if ($this->convertImageToWebp($pngFile, $webpFile, 360, 76)) {
                    $oldRel = '/storage/templates/'.$slug.'/preview/'.basename($pngFile);
                    $newRel = '/storage/templates/'.$slug.'/preview/'.basename($webpFile);

                    $tpl = InvitationTemplate::where('slug', $slug)->first();
                    if ($tpl) {
                        $cfg = is_array($tpl->default_config) ? $tpl->default_config : [];
                        $current = (string) ($cfg['full_page_preview'] ?? '');
                        if ($current !== '' && str_ends_with($current, basename($pngFile))) {
                            $cfg['full_page_preview'] = str_replace($oldRel, $newRel, $current);
                            $tpl->default_config = $cfg;
                            $tpl->save();
                        }
                    }

                    $count++;
                }
            }

            // 2. Nén lại các file WebP full-page quá rộng (> 360px) hoặc quá nặng (> 150KB)
            foreach (File::glob($previewDir.'/*.webp') as $webpFile) {
                if (str_ends_with($webpFile, '-poster.webp')) {
                    continue;
                }

                $size = @getimagesize($webpFile);
                $width = (int) ($size[0] ?? 0);
                if (filesize($webpFile) > 150 * 1024 || $width > 360) {
                    if ($this->resizeAndCompressWebp($webpFile, $webpFile, 340, 72)) {
                        $count++;
                    }
                }

                if ($this->createPreviewPoster($webpFile)) {
                    $count++;
                }
            }
        }

        return $count;
    }

    /**
     * Cắt phần đầu (cao gấp 3 lần rộng) của ảnh xem trước toàn trang để trang chủ hiển thị ngay;
     * ảnh đầy đủ chỉ tải khi khung mẫu vào màn hình.
     */
    private function createPreviewPoster(string $previewFile): bool
    {
        $posterFile = substr($previewFile, 0, -5).'-poster.webp';
        if (is_file($posterFile) && filemtime($posterFile) >= filemtime($previewFile)) {
            return false;
        }

        $size = @getimagesize($previewFile);
        $width = (int) ($size[0] ?? 0);
        $height = (int) ($size[1] ?? 0);
        // Ảnh vốn đã ngắn thì không cần bản cắt.
        if ($width <= 0 || $height <= $width * 4) {
            return false;
        }

        $image = @imagecreatefromwebp($previewFile);
        if (! $image) {
            return false;
        }

        $poster = imagecrop($image, ['x' => 0, 'y' => 0, 'width' => $width, 'height' => $width * 3]);
        imagedestroy($image);
        if (! $poster) {
            return false;
        }

        $saved = imagewebp($poster, $posterFile, 72);
        imagedestroy($poster);

        return $saved;
    }

    private function convertImageToWebp(string $srcPath, string $dstPath, int $maxWidth, int $quality): bool
    {
        return $this->resizeAndCompressWebp($srcPath, $dstPath, $maxWidth, $quality);
    }

    private function resizeAndCompressWebp(string $srcPath, string $dstPath, int $maxWidth, int $quality): bool
    {
        $raw = @file_get_contents($srcPath);
        if (! is_string($raw) || $raw === '') {
            return false;
        }

        $img = @imagecreatefromstring($raw);
        if (! $img) {
            return false;
        }

        $origW = imagesx($img);
        $origH = imagesy($img);
        if ($origW <= 0 || $origH <= 0) {
            imagedestroy($img);

            return false;
        }

        $targetW = min($origW, $maxWidth);
        $targetH = (int) round($origH * ($targetW / $origW));

        $canvas = imagecreatetruecolor($targetW, $targetH);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $targetW, $targetH, $transparent);
        imagecopyresampled($canvas, $img, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);

        $ok = @imagewebp($canvas, $dstPath, $quality);
        imagedestroy($canvas);
        imagedestroy($img);

        return (bool) $ok;
    }
}
