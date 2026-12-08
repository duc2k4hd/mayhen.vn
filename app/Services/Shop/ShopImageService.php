<?php

declare(strict_types=1);

namespace App\Services\Shop;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Dịch vụ chuẩn hóa 100% ảnh sản phẩm & danh mục Shop Cưới về WebP cục bộ trên mayhen.vn:
 * - Hỗ trợ Upload file, Dán ảnh trực tiếp từ Clipboard (Ctrl+V Base64) và Tải ảnh từ URL ngoài (có chống SSRF).
 * - Cắt & đóng khung chuẩn 1:1 (800×800 cover + 400×400 thumbnail), xóa sạch EXIF & tuyệt đối không hotlink CDN ngoài.
 */
class ShopImageService
{
    public const COVER_SIZE = 800;

    public const THUMB_SIZE = 400;

    public const MAX_BYTES = 10_485_760; // 10 MB

    /**
     * Lưu ảnh từ UploadedFile thành cặp ảnh WebP 800×800 & 400×400 cục bộ.
     *
     * @return array{cover: string, thumb: string}
     */
    public function storeUploadedProductImage(UploadedFile $file, string $slugHint = 'san-pham-cuoi'): array
    {
        $realPath = $file->getRealPath();
        if ($realPath === false || ! is_readable($realPath)) {
            throw new InvalidArgumentException('Không thể đọc tệp ảnh tải lên.');
        }

        $bytes = @file_get_contents($realPath);
        if ($bytes === false || $bytes === '') {
            throw new InvalidArgumentException('Tệp ảnh tải lên rỗng hoặc bị lỗi.');
        }

        return $this->processRawImageBytes($bytes, $slugHint);
    }

    /**
     * Lưu ảnh dán trực tiếp từ Clipboard (Ctrl+V data:image/...;base64,...).
     *
     * @return array{cover: string, thumb: string}
     */
    public function storeBase64ProductImage(string $dataUri, string $slugHint = 'san-pham-cuoi'): array
    {
        $trimmed = trim($dataUri);
        if (! preg_match('#^data:image/(png|jpe?g|webp|gif);base64,([A-Za-z0-9+/=\r\n]+)$#i', $trimmed, $matches)) {
            throw new InvalidArgumentException('Định dạng ảnh dán từ bộ nhớ tạm không hợp lệ (chỉ hỗ trợ PNG, JPG, WebP).');
        }

        $decoded = base64_decode($matches[2], true);
        if ($decoded === false || $decoded === '') {
            throw new InvalidArgumentException('Không thể giải mã dữ liệu ảnh Base64.');
        }

        if (strlen($decoded) > self::MAX_BYTES) {
            throw new InvalidArgumentException('Dung lượng ảnh dán vượt quá giới hạn 10MB.');
        }

        return $this->processRawImageBytes($decoded, $slugHint);
    }

    /**
     * Tải ảnh từ URL ngoài (có kiểm tra chống SSRF chặt chẽ) và chuyển thành WebP cục bộ 100%,
     * giúp cắt đứt hoàn toàn mọi dấu vết CDN sàn thương mại điện tử khỏi mã nguồn HTML.
     *
     * @return array{cover: string, thumb: string}
     */
    public function storeRemoteProductImage(string $remoteUrl, string $slugHint = 'san-pham-cuoi'): array
    {
        $url = trim($remoteUrl);
        $this->assertSafeRemoteImageUrl($url);

        $response = Http::timeout(8)
            ->connectTimeout(4)
            ->withoutRedirecting()
            ->withHeaders([
                'Accept' => 'image/webp,image/apng,image/jpeg,image/png,*/*;q=0.8',
                'User-Agent' => 'MayHenMediaFetcher/1.0',
            ])
            ->get($url);

        if ($response->status() >= 300 && $response->status() < 400) {
            $redirectLocation = trim((string) $response->header('Location'));
            if ($redirectLocation !== '') {
                $this->assertSafeRemoteImageUrl($redirectLocation);
                $response = Http::timeout(8)
                    ->connectTimeout(4)
                    ->withoutRedirecting()
                    ->withHeaders([
                        'Accept' => 'image/webp,image/apng,image/jpeg,image/png,*/*;q=0.8',
                        'User-Agent' => 'MayHenMediaFetcher/1.0',
                    ])
                    ->get($redirectLocation);
            }
        }

        if (! $response->successful()) {
            throw new InvalidArgumentException('Không tải được ảnh từ đường dẫn cung cấp (HTTP '.$response->status().'). Bạn có thể chụp màn hình rồi bấm Ctrl+V dán trực tiếp.');
        }

        $body = $response->body();
        if ($body === '' || strlen($body) > self::MAX_BYTES) {
            throw new InvalidArgumentException('Ảnh tải về rỗng hoặc vượt quá giới hạn 10MB.');
        }

        return $this->processRawImageBytes($body, $slugHint);
    }

    /**
     * Đảm bảo bộ ảnh mặc định cục bộ luôn tồn tại để không bao giờ xảy ra lỗi 404 ảnh trên giao diện.
     */
    public function ensureDefaultPlaceholders(): void
    {
        $baseDir = public_path('assets/client/images/shop');
        if (! File::exists($baseDir)) {
            File::makeDirectory($baseDir, 0755, true);
        }

        $coverPath = $baseDir.DIRECTORY_SEPARATOR.'default-product-800.webp';
        $thumbPath = $baseDir.DIRECTORY_SEPARATOR.'default-product-400.webp';

        if (! File::exists($coverPath)) {
            $this->renderEditorialPlaceholderWebp($coverPath, self::COVER_SIZE, 'MAY HEN ATELIER', [248, 243, 235], [181, 149, 105]);
        }

        if (! File::exists($thumbPath)) {
            $this->renderEditorialPlaceholderWebp($thumbPath, self::THUMB_SIZE, 'MAY HEN SHOP', [248, 243, 235], [181, 149, 105]);
        }
    }

    /**
     * Tạo ảnh minh họa Editorial cục bộ nhẹ, sắc nét cho dữ liệu khởi tạo mẫu khi chưa upload ảnh chụp thật.
     *
     * @param  array{0: int, 1: int, 2: int}  $bgRgb
     * @param  array{0: int, 1: int, 2: int}  $accentRgb
     * @return array{cover: string, thumb: string}
     */
    public function ensureStarterProductArtwork(string $slug, array $bgRgb, array $accentRgb): array
    {
        $this->ensureDefaultPlaceholders();

        $starterDir = public_path('assets/client/images/shop/starter');
        if (! File::exists($starterDir)) {
            File::makeDirectory($starterDir, 0755, true);
        }

        $cleanSlug = Str::slug($slug) ?: 'san-pham';
        $coverRel = '/assets/client/images/shop/starter/'.$cleanSlug.'-800.webp';
        $thumbRel = '/assets/client/images/shop/starter/'.$cleanSlug.'-400.webp';

        $coverAbs = public_path(ltrim($coverRel, '/'));
        $thumbAbs = public_path(ltrim($thumbRel, '/'));

        if (! File::exists($coverAbs)) {
            $this->renderEditorialPlaceholderWebp($coverAbs, self::COVER_SIZE, strtoupper($cleanSlug), $bgRgb, $accentRgb);
        }

        if (! File::exists($thumbAbs)) {
            $this->renderEditorialPlaceholderWebp($thumbAbs, self::THUMB_SIZE, strtoupper($cleanSlug), $bgRgb, $accentRgb);
        }

        return [
            'cover' => $coverRel,
            'thumb' => $thumbRel,
        ];
    }

    /**
     * Xóa an toàn tệp ảnh cục bộ thuộc thư mục /assets/client/images/shop/products/ khi thay thế hoặc xóa sản phẩm.
     */
    public function deleteOwnedProductImage(?string $relativePath): void
    {
        $path = trim((string) $relativePath);
        if ($path === '' || ! str_starts_with($path, '/assets/client/images/shop/products/')) {
            return;
        }

        $abs = public_path(ltrim($path, '/'));
        if (File::exists($abs)) {
            @File::delete($abs);
        }
    }

    /**
     * @return array{cover: string, thumb: string}
     */
    protected function processRawImageBytes(string $bytes, string $slugHint): array
    {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagecreatetruecolor')) {
            throw new InvalidArgumentException('Máy chủ chưa bật thư viện xử lý ảnh GD.');
        }

        $src = @imagecreatefromstring($bytes);
        if ($src === false) {
            throw new InvalidArgumentException('Dữ liệu không phải tệp hình ảnh hợp lệ.');
        }

        $srcW = imagesx($src);
        $srcH = imagesy($src);
        if ($srcW < 20 || $srcH < 20 || $srcW > 9000 || $srcH > 9000) {
            imagedestroy($src);
            throw new InvalidArgumentException('Kích thước ảnh không hợp lệ (yêu cầu từ 20px đến 9000px).');
        }

        $subFolder = now()->format('Y/m');
        $relDir = 'assets/client/images/shop/products/'.$subFolder;
        $absDir = public_path($relDir);
        if (! File::exists($absDir)) {
            File::makeDirectory($absDir, 0755, true);
        }

        $cleanSlug = Str::limit(Str::slug($slugHint) ?: 'phu-kien-cuoi', 48, '');
        $token = strtolower(Str::random(6));
        $baseName = $cleanSlug.'-'.now()->format('His').'-'.$token;

        $ext = function_exists('imagewebp') ? 'webp' : 'jpg';
        $coverFilename = $baseName.'-800.'.$ext;
        $thumbFilename = $baseName.'-400.'.$ext;

        $this->writeSquareVariant($src, $srcW, $srcH, self::COVER_SIZE, $absDir.DIRECTORY_SEPARATOR.$coverFilename, 86);
        $this->writeSquareVariant($src, $srcW, $srcH, self::THUMB_SIZE, $absDir.DIRECTORY_SEPARATOR.$thumbFilename, 84);

        imagedestroy($src);

        return [
            'cover' => '/'.$relDir.'/'.$coverFilename,
            'thumb' => '/'.$relDir.'/'.$thumbFilename,
        ];
    }

    /**
     * Chuẩn hóa ảnh về khung vuông 1:1 sắc nét:
     * - Nếu ảnh gần vuông (tỷ lệ 0.80 -> 1.25): center-crop kín khung đẹp mắt.
     * - Nếu ảnh quá dọc/ngang (ví dụ ảnh chụp màn hình điện thoại): giữ trọn sản phẩm trên nền kem ấm #FAF7F2, không làm mất chi tiết.
     */
    protected function writeSquareVariant(\GdImage $src, int $srcW, int $srcH, int $targetSize, string $destPath, int $quality): void
    {
        $dst = imagecreatetruecolor($targetSize, $targetSize);
        $ivory = imagecolorallocate($dst, 250, 247, 242);
        imagefilledrectangle($dst, 0, 0, $targetSize, $targetSize, $ivory);

        $ratio = $srcW / $srcH;
        if ($ratio >= 0.80 && $ratio <= 1.25) {
            $cropSide = min($srcW, $srcH);
            $cropX = (int) round(($srcW - $cropSide) / 2);
            $cropY = (int) round(($srcH - $cropSide) / 2);
            imagecopyresampled($dst, $src, 0, 0, $cropX, $cropY, $targetSize, $targetSize, $cropSide, $cropSide);
        } else {
            $scale = min($targetSize / $srcW, $targetSize / $srcH);
            $drawW = max(1, (int) round($srcW * $scale));
            $drawH = max(1, (int) round($srcH * $scale));
            $dstX = (int) round(($targetSize - $drawW) / 2);
            $dstY = (int) round(($targetSize - $drawH) / 2);
            imagecopyresampled($dst, $src, $dstX, $dstY, 0, 0, $drawW, $drawH, $srcW, $srcH);
        }

        if (function_exists('imagewebp') && str_ends_with($destPath, '.webp')) {
            imagewebp($dst, $destPath, $quality);
        } else {
            imagejpeg($dst, $destPath, $quality);
        }

        imagedestroy($dst);
    }

    /**
     * Kiểm tra chống SSRF: chỉ cho phép HTTP/HTTPS ra IP công cộng hợp lệ.
     */
    protected function assertSafeRemoteImageUrl(string $url): void
    {
        if ($url === '' || strlen($url) > 1500) {
            throw new InvalidArgumentException('Đường dẫn ảnh không hợp lệ.');
        }

        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $port = isset($parts['port']) ? (int) $parts['port'] : null;

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new InvalidArgumentException('Chỉ hỗ trợ tải ảnh qua giao thức HTTP/HTTPS hợp lệ.');
        }

        if ($port !== null && ! in_array($port, [80, 443], true)) {
            throw new InvalidArgumentException('Cổng kết nối URL ảnh không được phép.');
        }

        if (in_array($host, ['localhost', '127.0.0.1', '0.0.0.0', '::1'], true) || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            throw new InvalidArgumentException('Đường dẫn nội bộ không được phép truy cập.');
        }

        $resolvedIps = @gethostbynamel($host);
        if (! is_array($resolvedIps) || $resolvedIps === []) {
            throw new InvalidArgumentException('Không phân giải được tên miền máy chủ chứa ảnh.');
        }

        foreach ($resolvedIps as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                throw new InvalidArgumentException('Từ chối kết nối tới dải địa chỉ IP nội bộ.');
            }
        }
    }

    /**
     * @param  array{0: int, 1: int, 2: int}  $bgRgb
     * @param  array{0: int, 1: int, 2: int}  $accentRgb
     */
    protected function renderEditorialPlaceholderWebp(
        string $destPath,
        int $size,
        string $codeLabel,
        array $bgRgb,
        array $accentRgb
    ): void {
        if (! function_exists('imagecreatetruecolor')) {
            return;
        }

        $img = imagecreatetruecolor($size, $size);
        $bg = imagecolorallocate($img, $bgRgb[0], $bgRgb[1], $bgRgb[2]);
        $surface = imagecolorallocate($img, 255, 253, 250);
        $accent = imagecolorallocate($img, $accentRgb[0], $accentRgb[1], $accentRgb[2]);
        $accentSoft = imagecolorallocate(
            $img,
            (int) round(($bgRgb[0] * 2 + $accentRgb[0]) / 3),
            (int) round(($bgRgb[1] * 2 + $accentRgb[1]) / 3),
            (int) round(($bgRgb[2] * 2 + $accentRgb[2]) / 3)
        );

        imagefilledrectangle($img, 0, 0, $size, $size, $bg);

        $pad = (int) round($size * 0.085);
        imagefilledrectangle($img, $pad, $pad, $size - $pad, $size - $pad, $surface);
        imagerectangle($img, $pad, $pad, $size - $pad, $size - $pad, $accentSoft);
        imagerectangle($img, $pad + 8, $pad + 8, $size - $pad - 8, $size - $pad - 8, $accent);

        $cx = (int) round($size / 2);
        $cy = (int) round($size * 0.46);
        $rOuter = (int) round($size * 0.19);
        $rInner = (int) round($size * 0.12);

        imageellipse($img, $cx, $cy, $rOuter * 2, $rOuter * 2, $accentSoft);
        imageellipse($img, $cx, $cy, $rInner * 2, $rInner * 2, $accent);

        // Hình thoi trang sức tinh tế ở tâm
        $diamond = [
            $cx, $cy - (int) round($size * 0.065),
            $cx + (int) round($size * 0.05), $cy,
            $cx, $cy + (int) round($size * 0.065),
            $cx - (int) round($size * 0.05), $cy,
        ];
        imagefilledpolygon($img, $diamond, $accent);

        $shortLabel = substr(preg_replace('/[^A-Z0-9 -]/', '', $codeLabel) ?: 'MAY HEN', 0, 18);
        $font = $size >= 600 ? 4 : 2;
        $textW = imagefontwidth($font) * strlen($shortLabel);
        imagestring($img, $font, max(12, (int) round(($size - $textW) / 2)), (int) round($size * 0.75), $shortLabel, $accent);

        if (function_exists('imagewebp')) {
            imagewebp($img, $destPath, 86);
        } else {
            imagejpeg($img, $destPath, 88);
        }

        imagedestroy($img);
    }
}
