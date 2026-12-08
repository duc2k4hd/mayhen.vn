<?php

declare(strict_types=1);

namespace App\Services\Shop;

use App\Models\ShopProduct;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Dịch vụ quản lý ảnh sản phẩm & danh mục Shop Cưới cục bộ trên mayhen.vn:
 * - Khi tải ảnh từ máy tính (Upload đơn / tải hàng loạt): GIỮ NGUYÊN 100% TÊN TỆP & ĐUÔI GỐC
 *   tại thư mục phẳng /assets/client/images/shop/products/{ten-goc.ext} — KHÔNG thêm bất kỳ tiền tố/hậu tố nào.
 *   Nếu trùng tên tệp -> tự động GHI ĐÈ (replace) ảnh cũ an toàn (atomic rename).
 * - Hỗ trợ thêm dán ảnh Ctrl+V (Base64) và tải ảnh từ URL ngoài (có chống SSRF).
 */
class ShopImageService
{
    public const COVER_SIZE = 800;

    public const THUMB_SIZE = 400;

    public const MAX_BYTES = 12_582_912; // 12 MB

    public const PRODUCTS_REL_DIR = 'assets/client/images/shop/products';

    public const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif'];

    public const ALLOWED_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
        'image/avif',
    ];

    /**
     * Tải lên tệp ảnh từ máy tính:
     * - Giữ nguyên chính xác tên tệp + phần mở rộng như dưới local (không tiền tố, không hậu tố, không thư mục ngày tháng).
     * - Kiểm tra nhị phân ảnh thật (chống giả mạo đuôi file) và ghi đè nguyên tử nếu trùng tên.
     *
     * @return array{cover: string, thumb: string, filename: string, replaced: bool, size_bytes: int}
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

        if (strlen($bytes) > self::MAX_BYTES) {
            throw new InvalidArgumentException('Dung lượng ảnh vượt quá giới hạn 12MB.');
        }

        $originalName = $this->sanitizeExactOriginalFilename((string) $file->getClientOriginalName());

        // Trường hợp trình duyệt dán ảnh từ bộ nhớ tạm qua FormData với tên mặc định generic ("pasted-product.png" / "image.png")
        if ($originalName === 'pasted-product.png') {
            $base = Str::limit(Str::slug($slugHint) ?: 'anh-dan', 48, '');
            $originalName = $base.'-'.now()->format('Ymd-His').'-'.strtolower(Str::random(4)).'.webp';

            return $this->storeConvertedWebp($bytes, $originalName);
        }

        $this->assertValidImageBinary($bytes);

        $absDir = public_path(self::PRODUCTS_REL_DIR);
        if (! File::exists($absDir)) {
            File::makeDirectory($absDir, 0755, true);
        }

        $destAbs = $absDir.DIRECTORY_SEPARATOR.$originalName;
        $replaced = File::exists($destAbs);

        $this->atomicWriteBytes($destAbs, $bytes);

        $relUrl = '/'.self::PRODUCTS_REL_DIR.'/'.$originalName;

        return [
            'cover' => $relUrl,
            'thumb' => $relUrl,
            'filename' => $originalName,
            'replaced' => $replaced,
            'size_bytes' => strlen($bytes),
        ];
    }

    /**
     * Lưu ảnh dán trực tiếp từ Clipboard (Ctrl+V data:image/...;base64,...).
     *
     * @return array{cover: string, thumb: string, filename: string, replaced: bool, size_bytes: int}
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
            throw new InvalidArgumentException('Dung lượng ảnh dán vượt quá giới hạn 12MB.');
        }

        $base = Str::limit(Str::slug($slugHint) ?: 'phu-kien-cuoi', 48, '');
        $ext = function_exists('imagewebp') ? 'webp' : strtolower($matches[1]);
        $filename = $base.'-'.now()->format('Ymd-His').'-'.strtolower(Str::random(4)).'.'.$ext;

        return $this->storeConvertedWebp($decoded, $filename);
    }

    /**
     * Tải ảnh từ URL ngoài (có kiểm tra chống SSRF chặt chẽ) và lưu cục bộ vào thư mục phẳng sản phẩm.
     *
     * @return array{cover: string, thumb: string, filename: string, replaced: bool, size_bytes: int}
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
            throw new InvalidArgumentException('Không tải được ảnh từ đường dẫn cung cấp (HTTP '.$response->status().').');
        }

        $body = $response->body();
        if ($body === '' || strlen($body) > self::MAX_BYTES) {
            throw new InvalidArgumentException('Ảnh tải về rỗng hoặc vượt quá giới hạn 12MB.');
        }

        $urlPath = (string) (parse_url($url, PHP_URL_PATH) ?? '');
        $candidateBase = basename($urlPath);
        try {
            $exactFilename = $this->sanitizeExactOriginalFilename($candidateBase);
            $this->assertValidImageBinary($body);

            $absDir = public_path(self::PRODUCTS_REL_DIR);
            if (! File::exists($absDir)) {
                File::makeDirectory($absDir, 0755, true);
            }
            $destAbs = $absDir.DIRECTORY_SEPARATOR.$exactFilename;
            $replaced = File::exists($destAbs);
            $this->atomicWriteBytes($destAbs, $body);
            $relUrl = '/'.self::PRODUCTS_REL_DIR.'/'.$exactFilename;

            return [
                'cover' => $relUrl,
                'thumb' => $relUrl,
                'filename' => $exactFilename,
                'replaced' => $replaced,
                'size_bytes' => strlen($body),
            ];
        } catch (InvalidArgumentException) {
            $base = Str::limit(Str::slug($slugHint) ?: 'phu-kien-cuoi', 48, '');
            $ext = function_exists('imagewebp') ? 'webp' : 'jpg';

            return $this->storeConvertedWebp($body, $base.'-'.now()->format('Ymd-His').'-'.strtolower(Str::random(4)).'.'.$ext);
        }
    }

    /**
     * Chuẩn hóa 1 tên tệp ảnh trong cột CSV (`anh-chinh.jpg`) sang đường dẫn cục bộ trên máy chủ.
     * - Hỗ trợ nhập tên file kèm đuôi thuần (VD: `hop-nhan-01.webp`, `SP 01.jpg`) -> trỏ thẳng vào `/assets/client/images/shop/products/{ten-file}`.
     * - Tự nhận diện an toàn nếu tên file đó đang nằm trong thư mục `starter/` hoặc đã là đường dẫn `/assets/...`.
     */
    public function resolveCsvImageTokenToUrl(string $token): ?string
    {
        $clean = trim($token);
        if ($clean === '') {
            return null;
        }

        // Nếu đã là đường dẫn nội bộ hợp lệ (/assets/... hoặc /storage/...)
        if (str_starts_with($clean, '/assets/') || str_starts_with($clean, '/storage/')) {
            if (str_contains($clean, '..')) {
                return null;
            }

            return $clean;
        }

        // Bỏ đường dẫn thư mục nếu người dùng lỡ dán cả path local (C:\anh\sp1.jpg -> sp1.jpg)
        $clean = str_replace('\\', '/', $clean);
        $base = basename($clean);
        try {
            $safeName = $this->sanitizeExactOriginalFilename($base);
        } catch (InvalidArgumentException) {
            return null;
        }

        $productRel = '/'.self::PRODUCTS_REL_DIR.'/'.$safeName;
        if (File::exists(public_path(ltrim($productRel, '/')))) {
            return $productRel;
        }

        $starterRel = '/assets/client/images/shop/starter/'.$safeName;
        if (File::exists(public_path(ltrim($starterRel, '/')))) {
            return $starterRel;
        }

        // Vẫn trả về đường dẫn chuẩn /assets/client/images/shop/products/{safeName} để Admin có thể nhập CSV trước, tải ảnh lên sau!
        return $productRel;
    }

    /**
     * Trích xuất tên tệp ảnh kèm đuôi gọn gàng cho cột `images` khi xuất CSV.
     * VD: `/assets/client/images/shop/products/hop-nhan-01.webp` -> `hop-nhan-01.webp`.
     */
    public function extractCsvImageFilename(?string $urlOrPath): string
    {
        $raw = trim((string) $urlOrPath);
        if ($raw === '') {
            return '';
        }

        $pathOnly = (string) (parse_url($raw, PHP_URL_PATH) ?? $raw);
        $normalized = '/'.ltrim(str_replace('\\', '/', $pathOnly), '/');

        if (str_starts_with($normalized, '/'.self::PRODUCTS_REL_DIR.'/')) {
            $sub = substr($normalized, strlen('/'.self::PRODUCTS_REL_DIR.'/'));
            // Nếu nằm ở thư mục phẳng mới -> xuất tên file gốc thuần; nếu nằm thư mục cũ YYYY/MM/ -> giữ basename/subpath
            if (! str_contains($sub, '/')) {
                return $sub;
            }

            return $normalized;
        }

        if (str_starts_with($normalized, '/assets/client/images/shop/starter/')) {
            return basename($normalized);
        }

        return $raw;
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
            $this->renderEditorialPlaceholderWebp($coverPath, self::COVER_SIZE, 'MAY HEN ATELIER', [245, 242, 236], [140, 106, 62]);
        }

        if (! File::exists($thumbPath)) {
            $this->renderEditorialPlaceholderWebp($thumbPath, self::THUMB_SIZE, 'MAY HEN SHOP', [245, 242, 236], [140, 106, 62]);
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
     * Xóa an toàn tệp ảnh cục bộ thuộc thư mục /assets/client/images/shop/products/
     * (chỉ xóa khi KHÔNG còn sản phẩm nào khác đang tham chiếu tới cùng tên tệp).
     */
    public function deleteOwnedProductImage(?string $relativePath, ?int $ignoreProductId = null): void
    {
        $path = trim((string) $relativePath);
        if ($path === '' || ! str_starts_with($path, '/'.self::PRODUCTS_REL_DIR.'/')) {
            return;
        }

        try {
            $escapedLike = '%'.addcslashes($path, '%_\\').'%';
            $stillUsed = ShopProduct::query()
                ->when($ignoreProductId !== null, static fn ($q) => $q->where('id', '!=', $ignoreProductId))
                ->where(static function ($q) use ($path, $escapedLike): void {
                    $q->where('cover_image_url', $path)
                        ->orWhere('thumbnail_url', $path)
                        ->orWhere('gallery_json', 'like', $escapedLike);
                })
                ->exists();

            if ($stillUsed) {
                return;
            }
        } catch (\Throwable) {
            // Bỏ qua nếu đang chạy trong ngữ cảnh không cần tra DB
        }

        $abs = public_path(ltrim($path, '/'));
        if (File::exists($abs)) {
            @File::delete($abs);
        }
    }

    /**
     * Kiểm tra và làm sạch tên tệp gốc: GIỮ NGUYÊN tên + đuôi y như local, chỉ loại bỏ ký tự đường dẫn nguy hiểm.
     */
    public function sanitizeExactOriginalFilename(string $rawName): string
    {
        $normalized = str_replace('\\', '/', trim($rawName));
        $base = basename($normalized);
        // Loại bỏ ký tự điều khiển & ký tự cấm của hệ điều hành, giữ nguyên chữ/số/khoảng trắng/gạch/chấm/tiếng Việt
        $base = preg_replace('/[\x00-\x1F\x7F\/\\\\:*?"<>|]/u', '', $base) ?? '';
        $base = trim($base, ". \t\n\r\0\x0B");

        if ($base === '' || strlen($base) > 190 || str_contains($base, '..')) {
            throw new InvalidArgumentException('Tên tệp ảnh không hợp lệ.');
        }

        $ext = strtolower((string) pathinfo($base, PATHINFO_EXTENSION));
        $nameOnly = trim((string) pathinfo($base, PATHINFO_FILENAME));

        if ($nameOnly === '' || ! in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            throw new InvalidArgumentException('Đuôi tệp ảnh không được hỗ trợ (chỉ chấp nhận: '.implode(', ', self::ALLOWED_EXTENSIONS).').');
        }

        return $base;
    }

    /**
     * Xác thực dữ liệu nhị phân đúng là tệp hình ảnh hợp lệ (chống upload mã độc đổi đuôi .jpg/.png).
     */
    protected function assertValidImageBinary(string $bytes): void
    {
        $info = @getimagesizefromstring($bytes);
        if (! is_array($info) || empty($info[0]) || empty($info[1])) {
            // Phòng trường hợp PHP build chưa hỗ trợ getimagesizefromstring với AVIF
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = strtolower((string) $finfo->buffer($bytes));
            if ($mime === 'image/avif') {
                return;
            }

            throw new InvalidArgumentException('Tệp tải lên không phải hình ảnh hợp lệ.');
        }

        $width = (int) $info[0];
        $height = (int) $info[1];
        $mime = strtolower((string) ($info['mime'] ?? ''));

        if ($width < 16 || $height < 16 || $width > 12000 || $height > 12000) {
            throw new InvalidArgumentException('Kích thước ảnh không hợp lệ (từ 16px đến 12000px).');
        }

        if ($mime !== '' && ! in_array($mime, self::ALLOWED_MIME_TYPES, true)) {
            throw new InvalidArgumentException('Định dạng MIME hình ảnh không được phép ('.$mime.').');
        }
    }

    /**
     * @return array{cover: string, thumb: string, filename: string, replaced: bool, size_bytes: int}
     */
    protected function storeConvertedWebp(string $bytes, string $filename): array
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
        if ($srcW < 16 || $srcH < 16 || $srcW > 12000 || $srcH > 12000) {
            imagedestroy($src);
            throw new InvalidArgumentException('Kích thước ảnh không hợp lệ (từ 16px đến 12000px).');
        }

        $absDir = public_path(self::PRODUCTS_REL_DIR);
        if (! File::exists($absDir)) {
            File::makeDirectory($absDir, 0755, true);
        }

        $destAbs = $absDir.DIRECTORY_SEPARATOR.$filename;
        $replaced = File::exists($destAbs);

        $this->writeSquareVariant($src, $srcW, $srcH, self::COVER_SIZE, $destAbs, 86);
        imagedestroy($src);

        $relUrl = '/'.self::PRODUCTS_REL_DIR.'/'.$filename;

        return [
            'cover' => $relUrl,
            'thumb' => $relUrl,
            'filename' => $filename,
            'replaced' => $replaced,
            'size_bytes' => File::exists($destAbs) ? (int) File::size($destAbs) : 0,
        ];
    }

    protected function atomicWriteBytes(string $destAbs, string $bytes): void
    {
        $tmpPath = $destAbs.'.tmp.'.uniqid('', true);
        File::put($tmpPath, $bytes);
        if (! @rename($tmpPath, $destAbs)) {
            File::put($destAbs, $bytes);
            if (File::exists($tmpPath)) {
                @unlink($tmpPath);
            }
        }
    }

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

        if (function_exists('imagewebp') && str_ends_with(strtolower($destPath), '.webp')) {
            imagewebp($dst, $destPath, $quality);
        } else {
            imagejpeg($dst, $destPath, $quality);
        }

        imagedestroy($dst);
    }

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
