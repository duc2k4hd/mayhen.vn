<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Tải, xác thực, nén WebP và lưu ảnh đại diện người dùng cục bộ (/storage/avatars/users/):
 * - Tự động tải ảnh từ tài khoản Google (chống hotlink hỏng & đảm bảo tải nhanh 100% nội bộ).
 * - Whitelist tên miền nguồn Google để chống SSRF tuyệt đối.
 * - Hỗ trợ người dùng tải lên ảnh đại diện mới trong trang Cài đặt.
 */
class UserAvatarService
{
    private const MAX_DOWNLOAD_BYTES = 3145728; // 3MB

    private const ALLOWED_REMOTE_HOST_SUFFIXES = [
        'googleusercontent.com',
        'ggpht.com',
    ];

    /**
     * Tải ảnh đại diện từ Google về lưu cục bộ cho người dùng (chỉ chạy khi chưa có ảnh cục bộ).
     */
    public function syncGoogleAvatar(User $user, ?string $remoteUrl, bool $force = false): ?string
    {
        $cleanUrl = is_string($remoteUrl) ? trim($remoteUrl) : '';
        if ($cleanUrl === '' || ! $this->isTrustedGoogleAvatarUrl($cleanUrl)) {
            return null;
        }

        // Nếu người dùng đã có ảnh đại diện cục bộ trên máy chủ và không ép ghi đè -> giữ nguyên
        if (! $force && $this->isLocalStoredAvatar($user->avatar)) {
            return $user->avatar;
        }

        // Nâng cấp ảnh thumbnail mặc định =s96-c của Google lên =s256-c để hiển thị sắc nét hơn
        $downloadUrl = preg_replace('/=s\d+-c\b/i', '=s256-c', $cleanUrl) ?: $cleanUrl;

        try {
            $response = Http::timeout(5)
                ->connectTimeout(3)
                ->withHeaders(['Accept' => 'image/webp,image/jpeg,image/png,*/*;q=0.8'])
                ->get($downloadUrl);

            if (! $response->successful()) {
                return null;
            }

            $body = $response->body();
            if ($body === '' || strlen($body) > self::MAX_DOWNLOAD_BYTES) {
                return null;
            }

            $storedPath = $this->processAndStoreBinary($user, $body);
            if ($storedPath !== null) {
                $old = $user->avatar;
                $user->forceFill(['avatar' => $storedPath])->saveQuietly();
                if ($old && $old !== $storedPath) {
                    $this->deleteLocalAvatar($old);
                }

                return $storedPath;
            }
        } catch (\Throwable $e) {
            Log::info('Bỏ qua đồng bộ ảnh Google tạm thời: '.$e->getMessage(), [
                'user_id' => $user->id,
            ]);
        }

        return null;
    }

    /**
     * Lưu ảnh đại diện người dùng tải lên trực tiếp từ thiết bị (chuyển WebP 256x256, xóa EXIF).
     */
    public function storeUploadedAvatar(User $user, UploadedFile $file): ?string
    {
        if (! $file->isValid()) {
            return null;
        }

        $realPath = $file->getRealPath();
        if ($realPath === false) {
            return null;
        }

        $binary = @file_get_contents($realPath);
        if (! is_string($binary) || $binary === '') {
            return null;
        }

        $storedPath = $this->processAndStoreBinary($user, $binary);
        if ($storedPath === null) {
            return null;
        }

        $old = $user->avatar;
        $user->forceFill(['avatar' => $storedPath])->save();
        if ($old && $old !== $storedPath) {
            $this->deleteLocalAvatar($old);
        }

        return $storedPath;
    }

    public function isLocalStoredAvatar(?string $path): bool
    {
        if (! is_string($path) || trim($path) === '') {
            return false;
        }

        $clean = ltrim(trim($path), '/');
        if (! str_starts_with($clean, 'storage/avatars/users/')) {
            return false;
        }

        $relative = substr($clean, strlen('storage/'));

        return ! str_contains($relative, '..') && Storage::disk('public')->exists($relative);
    }

    public function deleteLocalAvatar(?string $path): void
    {
        if (! is_string($path) || ! str_starts_with($path, '/storage/avatars/users/')) {
            return;
        }

        $relative = ltrim(substr($path, strlen('/storage/')), '/');
        if ($relative !== '' && ! str_contains($relative, '..')) {
            Storage::disk('public')->delete($relative);
        }
    }

    protected function isTrustedGoogleAvatarUrl(string $url): bool
    {
        if (! preg_match('/\Ahttps:\/\//i', $url)) {
            return false;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if ($host === '' || filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return false;
        }

        foreach (self::ALLOWED_REMOTE_HOST_SUFFIXES as $suffix) {
            if ($host === $suffix || str_ends_with($host, '.'.$suffix)) {
                return true;
            }
        }

        return false;
    }

    protected function processAndStoreBinary(User $user, string $binary): ?string
    {
        $info = @getimagesizefromstring($binary);
        if (! is_array($info) || empty($info['mime'])) {
            return null;
        }

        $mime = strtolower((string) $info['mime']);
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }

        $fileStem = 'avatars/users/u'.$user->id.'-'.Str::lower(Str::random(10));

        if (function_exists('imagecreatefromstring') && function_exists('imagewebp') && function_exists('imagecreatetruecolor')) {
            $src = @imagecreatefromstring($binary);
            if ($src !== false) {
                $w = imagesx($src);
                $h = imagesy($src);
                $side = min($w, $h);
                $srcX = (int) floor(($w - $side) / 2);
                $srcY = (int) floor(($h - $side) / 2);
                $targetSize = min(256, max(64, $side));

                $canvas = imagecreatetruecolor($targetSize, $targetSize);
                imagealphablending($canvas, false);
                imagesavealpha($canvas, true);
                $transparent = imagecolorallocatealpha($canvas, 255, 255, 255, 127);
                imagefilledrectangle($canvas, 0, 0, $targetSize, $targetSize, $transparent);
                imagecopyresampled($canvas, $src, 0, 0, $srcX, $srcY, $targetSize, $targetSize, $side, $side);

                ob_start();
                $ok = imagewebp($canvas, null, 86);
                $webpBytes = ob_get_clean();
                imagedestroy($canvas);
                imagedestroy($src);

                if ($ok && is_string($webpBytes) && $webpBytes !== '') {
                    $relativePath = $fileStem.'.webp';
                    Storage::disk('public')->put($relativePath, $webpBytes);

                    return '/storage/'.$relativePath;
                }
            }
        }

        $ext = match ($mime) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
        $relativePath = $fileStem.'.'.$ext;
        Storage::disk('public')->put($relativePath, $binary);

        return '/storage/'.$relativePath;
    }
}
