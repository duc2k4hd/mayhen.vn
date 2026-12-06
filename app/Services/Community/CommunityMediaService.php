<?php

declare(strict_types=1);

namespace App\Services\Community;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Xử lý tải ảnh an toàn cho tin Cộng đồng Đối tác:
 * - Xác thực MIME & cấu trúc ảnh thực (getimagesize), từ chối file giả mạo.
 * - Nén/chuyển chuẩn WebP tối đa 1440px, tự động loại bỏ EXIF nhạy cảm (tọa độ GPS camera, thiết bị).
 */
class CommunityMediaService
{
    /**
     * @param  array<int, UploadedFile>  $files
     * @return list<string> Danh sách URL đường dẫn công khai `/storage/community/posts/...`
     */
    public function storeUploadedImages(array $files): array
    {
        $maxImages = max(1, (int) config('community.max_images_per_post', 12));
        $storedUrls = [];
        $subdir = 'community/posts/'.now()->format('Y/m');

        foreach (array_slice($files, 0, $maxImages) as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }

            $realPath = $file->getRealPath();
            if ($realPath === false) {
                continue;
            }

            $info = @getimagesize($realPath);
            if ($info === false || empty($info['mime'])) {
                continue;
            }

            $mime = strtolower((string) $info['mime']);
            if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                continue;
            }

            $url = $this->reencodeAndStore($realPath, $mime, $subdir, $file);
            if ($url !== null) {
                $storedUrls[] = $url;
            }
        }

        return $storedUrls;
    }

    /**
     * Xóa các tệp ảnh cũ thuộc tin đã xóa khỏi đĩa public.
     *
     * @param  array<int, string>|null  $mediaUrls
     */
    public function deleteMediaUrls(?array $mediaUrls): void
    {
        if (! is_array($mediaUrls) || $mediaUrls === []) {
            return;
        }

        foreach ($mediaUrls as $url) {
            if (! is_string($url) || ! str_starts_with($url, '/storage/community/posts/')) {
                continue;
            }

            $relative = ltrim(substr($url, strlen('/storage/')), '/');
            if ($relative !== '' && ! str_contains($relative, '..')) {
                Storage::disk('public')->delete($relative);
            }
        }
    }

    protected function reencodeAndStore(string $realPath, string $mime, string $subdir, UploadedFile $file): ?string
    {
        $baseName = Str::uuid()->toString();

        if (function_exists('imagewebp') && function_exists('imagecreatetruecolor')) {
            $source = match ($mime) {
                'image/jpeg' => @imagecreatefromjpeg($realPath),
                'image/png' => @imagecreatefrompng($realPath),
                'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($realPath) : false,
                default => false,
            };

            if ($source !== false) {
                // Tự xoay đúng chiều ảnh chụp dọc từ điện thoại trước khi loại bỏ toàn bộ EXIF
                if ($mime === 'image/jpeg' && function_exists('exif_read_data') && function_exists('imagerotate')) {
                    $exif = @exif_read_data($realPath);
                    $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
                    $rotated = match ($orientation) {
                        3 => @imagerotate($source, 180, 0),
                        6 => @imagerotate($source, -90, 0),
                        8 => @imagerotate($source, 90, 0),
                        default => false,
                    };
                    if ($rotated !== false) {
                        imagedestroy($source);
                        $source = $rotated;
                    }
                }

                $origW = imagesx($source);
                $origH = imagesy($source);
                $maxDim = 1440;
                $targetW = $origW;
                $targetH = $origH;

                if ($origW > $maxDim || $origH > $maxDim) {
                    $ratio = min($maxDim / max(1, $origW), $maxDim / max(1, $origH));
                    $targetW = max(1, (int) round($origW * $ratio));
                    $targetH = max(1, (int) round($origH * $ratio));
                }

                $canvas = imagecreatetruecolor($targetW, $targetH);
                imagealphablending($canvas, false);
                imagesavealpha($canvas, true);
                $transparent = imagecolorallocatealpha($canvas, 255, 255, 255, 127);
                imagefilledrectangle($canvas, 0, 0, $targetW, $targetH, $transparent);
                imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);

                ob_start();
                $ok = imagewebp($canvas, null, 84);
                $binary = ob_get_clean();
                imagedestroy($canvas);
                imagedestroy($source);

                if ($ok && is_string($binary) && $binary !== '') {
                    $relativePath = $subdir.'/'.$baseName.'.webp';
                    Storage::disk('public')->put($relativePath, $binary);

                    return '/storage/'.$relativePath;
                }
            }
        }

        // Fallback an toàn với đuôi mở rộng chuẩn theo MIME thực
        $ext = match ($mime) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
        $stored = $file->storeAs($subdir, $baseName.'.'.$ext, 'public');

        return is_string($stored) && $stored !== '' ? '/storage/'.$stored : null;
    }
}
