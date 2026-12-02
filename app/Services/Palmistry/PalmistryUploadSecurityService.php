<?php

declare(strict_types=1);

namespace App\Services\Palmistry;

use App\Enums\PalmistryErrorCode;
use App\Models\PalmistryImage;
use App\Models\PalmistryRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class PalmistryUploadSecurityService
{
    /**
     * @var array<int, string>
     */
    protected const ALLOWED_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    public function __construct(
        protected PalmistrySettingsService $settings
    ) {}

    /**
     * Strict server-side upload validation, quarantine, GD re-encode sanitization (stripping all EXIF/GPS/comments),
     * thumbnail generation, SHA-256, canonical pixel hash, and 64-bit perceptual dHash.
     *
     * @return array{ok: bool, image?: PalmistryImage, error_code?: PalmistryErrorCode, reason?: string}
     */
    public function validateAndSanitize(PalmistryRequest $request, UploadedFile $file): array
    {
        $maxBytes = $this->settings->int('max_upload_bytes', 10485760);
        $minEdge = $this->settings->int('min_edge_px', 720);
        $maxMegapixels = $this->settings->int('max_megapixels', 25);
        $maxSanitizedEdge = $this->settings->int('sanitized_max_edge_px', 1600);

        if (! $file->isValid()) {
            return ['ok' => false, 'error_code' => PalmistryErrorCode::InvalidFile, 'reason' => 'UPLOAD_INVALID'];
        }

        $fileSize = (int) $file->getSize();
        if ($fileSize <= 0 || $fileSize > $maxBytes) {
            return ['ok' => false, 'error_code' => PalmistryErrorCode::ImageTooLarge, 'reason' => 'SIZE_LIMIT'];
        }

        $realPath = $file->getRealPath();
        if (! is_string($realPath) || ! is_readable($realPath)) {
            return ['ok' => false, 'error_code' => PalmistryErrorCode::InvalidFile, 'reason' => 'UNREADABLE'];
        }

        $rawBytes = file_get_contents($realPath);
        if (! is_string($rawBytes) || strlen($rawBytes) === 0) {
            return ['ok' => false, 'error_code' => PalmistryErrorCode::InvalidFile, 'reason' => 'EMPTY_BODY'];
        }

        // Reject polyglot / script / SVG / HTML / PDF / ZIP signatures immediately
        if ($this->hasMaliciousHeaderOrSignature($rawBytes)) {
            return ['ok' => false, 'error_code' => PalmistryErrorCode::InvalidFile, 'reason' => 'MALICIOUS_SIGNATURE'];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->buffer($rawBytes);

        if (! in_array($detectedMime, self::ALLOWED_MIMES, true)) {
            return ['ok' => false, 'error_code' => PalmistryErrorCode::InvalidFile, 'reason' => 'DISALLOWED_MIME:'.$detectedMime];
        }

        if (! $this->matchesMagicBytes($rawBytes, $detectedMime)) {
            return ['ok' => false, 'error_code' => PalmistryErrorCode::InvalidFile, 'reason' => 'MAGIC_MISMATCH'];
        }

        // Reject animated WebP (ANIM chunk)
        if ($detectedMime === 'image/webp' && str_contains(substr($rawBytes, 0, 256), 'ANIM')) {
            return ['ok' => false, 'error_code' => PalmistryErrorCode::InvalidFile, 'reason' => 'ANIMATED_WEBP'];
        }

        $imageInfo = @getimagesizefromstring($rawBytes);
        if (! is_array($imageInfo) || empty($imageInfo[0]) || empty($imageInfo[1])) {
            return ['ok' => false, 'error_code' => PalmistryErrorCode::InvalidFile, 'reason' => 'UNDECODABLE_DIMENSIONS'];
        }

        $origWidth = (int) $imageInfo[0];
        $origHeight = (int) $imageInfo[1];
        $totalPixels = $origWidth * $origHeight;

        if ($totalPixels > ($maxMegapixels * 1_000_000)) {
            return ['ok' => false, 'error_code' => PalmistryErrorCode::ImageTooLarge, 'reason' => 'PIXEL_BOMB_LIMIT'];
        }

        if (min($origWidth, $origHeight) < $minEdge) {
            return ['ok' => false, 'error_code' => PalmistryErrorCode::ImageTooSmall, 'reason' => 'BELOW_MIN_EDGE'];
        }

        $disk = Storage::disk('palmistry_private');
        $datePrefix = now()->format('Y/m');
        $uuid = $request->uuid;
        $ext = match ($detectedMime) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };

        $quarantinePath = "quarantine/{$datePrefix}/{$uuid}.{$ext}";
        $disk->put($quarantinePath, $rawBytes);

        $src = @imagecreatefromstring($rawBytes);
        if (! $src) {
            $disk->delete($quarantinePath);

            return ['ok' => false, 'error_code' => PalmistryErrorCode::InvalidFile, 'reason' => 'GD_DECODE_FAILED'];
        }

        // Apply JPEG EXIF orientation before stripping metadata
        if ($detectedMime === 'image/jpeg' && function_exists('exif_read_data')) {
            $src = $this->applyExifOrientation($src, $realPath);
        }

        $width = imagesx($src);
        $height = imagesy($src);

        // Downscale if long edge exceeds maxSanitizedEdge (preserving aspect ratio, never upscaling small photos)
        $longEdge = max($width, $height);
        if ($longEdge > $maxSanitizedEdge) {
            $scale = $maxSanitizedEdge / $longEdge;
            $targetW = max(1, (int) round($width * $scale));
            $targetH = max(1, (int) round($height * $scale));
        } else {
            $targetW = $width;
            $targetH = $height;
        }

        $cleanCanvas = imagecreatetruecolor($targetW, $targetH);
        $white = imagecolorallocate($cleanCanvas, 255, 255, 255);
        imagefill($cleanCanvas, 0, 0, $white);
        imagecopyresampled($cleanCanvas, $src, 0, 0, 0, 0, $targetW, $targetH, $width, $height);
        imagedestroy($src);

        // Re-encode clean JPEG (quality 90 preserves fine palm creases while removing 100% metadata/EXIF/GPS)
        ob_start();
        imagejpeg($cleanCanvas, null, 90);
        $sanitizedBytes = (string) ob_get_clean();

        if ($sanitizedBytes === '') {
            imagedestroy($cleanCanvas);

            return ['ok' => false, 'error_code' => PalmistryErrorCode::StorageFailed, 'reason' => 'REENCODE_FAILED'];
        }

        // Compute canonical pixel hash (64x64 quantized RGB buffer) & 64-bit dHash perceptual hash
        $canonicalPixelHash = $this->computeCanonicalPixelHash($cleanCanvas);
        $perceptualHash = $this->computePerceptualDHash($cleanCanvas);

        // Create private thumbnail (320px max edge)
        $thumbScale = min(1.0, 320 / max($targetW, $targetH));
        $thumbW = max(1, (int) round($targetW * $thumbScale));
        $thumbH = max(1, (int) round($targetH * $thumbScale));
        $thumbCanvas = imagecreatetruecolor($thumbW, $thumbH);
        imagecopyresampled($thumbCanvas, $cleanCanvas, 0, 0, 0, 0, $thumbW, $thumbH, $targetW, $targetH);
        ob_start();
        imagewebp($thumbCanvas, null, 82);
        $thumbBytes = (string) ob_get_clean();
        imagedestroy($thumbCanvas);
        imagedestroy($cleanCanvas);

        $sanitizedPath = "sanitized/{$datePrefix}/{$uuid}.jpg";
        $thumbnailPath = "thumbnails/{$datePrefix}/{$uuid}.webp";

        $disk->put($sanitizedPath, $sanitizedBytes);
        if ($thumbBytes !== '') {
            $disk->put($thumbnailPath, $thumbBytes);
        }

        // Immediately remove raw quarantine file once safely re-encoded
        $disk->delete($quarantinePath);

        $sha256 = hash('sha256', $rawBytes);

        $image = PalmistryImage::query()->create([
            'request_id' => $request->id,
            'storage_disk' => 'palmistry_private',
            'quarantine_path' => null,
            'sanitized_path' => $sanitizedPath,
            'storage_path' => $sanitizedPath,
            'thumbnail_path' => $thumbBytes !== '' ? $thumbnailPath : null,
            'mime_type' => 'image/jpeg',
            'file_size' => strlen($sanitizedBytes),
            'width' => $targetW,
            'height' => $targetH,
            'sha256' => $sha256,
            'canonical_pixel_hash' => $canonicalPixelHash,
            'perceptual_hash' => $perceptualHash,
            'normalization_version' => 'NORM_V1',
            'retention_until' => now()->addHours($this->settings->int('retention_quarantine_hours', 24)),
            'moderation_status' => 'SANITIZED',
        ]);

        return ['ok' => true, 'image' => $image];
    }

    public function promoteToAccepted(PalmistryImage $image): void
    {
        $disk = Storage::disk($image->storage_disk);
        $datePrefix = now()->format('Y/m');
        $uuid = $image->request?->uuid ?? (string) $image->id;
        $acceptedPath = "accepted/{$datePrefix}/{$uuid}.jpg";

        if ($image->sanitized_path && $disk->exists($image->sanitized_path)) {
            $disk->copy($image->sanitized_path, $acceptedPath);
            $disk->delete($image->sanitized_path);
        }

        $image->update([
            'storage_path' => $acceptedPath,
            'sanitized_path' => null,
            'moderation_status' => 'ACCEPTED',
            'retention_until' => now()->addDays($this->settings->int('retention_accepted_days', 365)),
        ]);
    }

    public function moveToRejectedSafe(PalmistryImage $image): void
    {
        $disk = Storage::disk($image->storage_disk);
        $datePrefix = now()->format('Y/m');
        $uuid = $image->request?->uuid ?? (string) $image->id;
        $rejectedPath = "rejected-safe/{$datePrefix}/{$uuid}.jpg";

        if ($image->sanitized_path && $disk->exists($image->sanitized_path)) {
            $disk->copy($image->sanitized_path, $rejectedPath);
            $disk->delete($image->sanitized_path);
        }

        $image->update([
            'storage_path' => $rejectedPath,
            'sanitized_path' => null,
            'moderation_status' => 'REJECTED_SAFE',
            'retention_until' => now()->addDays($this->settings->int('retention_rejected_days', 14)),
        ]);
    }

    public function purgeAllFiles(PalmistryImage $image): void
    {
        $disk = Storage::disk($image->storage_disk);
        foreach ([$image->quarantine_path, $image->sanitized_path, $image->storage_path, $image->thumbnail_path] as $path) {
            if (is_string($path) && $path !== '' && $disk->exists($path)) {
                $disk->delete($path);
            }
        }
    }

    protected function hasMaliciousHeaderOrSignature(string $bytes): bool
    {
        $head = ltrim(substr($bytes, 0, 512));
        $lowerHead = strtolower($head);

        foreach (['<?php', '<svg', '<!doctype', '<html', '<script', '%pdf-', "pk\x03\x04", 'gif87a', 'gif89a'] as $bad) {
            if (str_starts_with($lowerHead, $bad)) {
                return true;
            }
        }

        return false;
    }

    protected function matchesMagicBytes(string $bytes, string $mime): bool
    {
        return match ($mime) {
            'image/jpeg' => str_starts_with($bytes, "\xFF\xD8\xFF"),
            'image/png' => str_starts_with($bytes, "\x89PNG\r\n\x1A\n"),
            'image/webp' => substr($bytes, 0, 4) === 'RIFF' && substr($bytes, 8, 4) === 'WEBP',
            default => false,
        };
    }

    protected function applyExifOrientation(\GdImage $img, string $path): \GdImage
    {
        $exif = @exif_read_data($path);
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        return match ($orientation) {
            3 => imagerotate($img, 180, 0) ?: $img,
            6 => imagerotate($img, -90, 0) ?: $img,
            8 => imagerotate($img, 90, 0) ?: $img,
            default => $img,
        };
    }

    protected function computeCanonicalPixelHash(\GdImage $img): string
    {
        $w = 64;
        $h = 64;
        $sample = imagecreatetruecolor($w, $h);
        imagecopyresampled($sample, $img, 0, 0, 0, 0, $w, $h, imagesx($img), imagesy($img));

        $buf = '';
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $rgb = imagecolorat($sample, $x, $y);
                // Quantize slightly (>> 2) so trivial JPEG re-encoding noise stays identical
                $r = (($rgb >> 16) & 0xFF) >> 2;
                $g = (($rgb >> 8) & 0xFF) >> 2;
                $b = ($rgb & 0xFF) >> 2;
                $buf .= chr($r).chr($g).chr($b);
            }
        }
        imagedestroy($sample);

        return hash('sha256', $buf);
    }

    protected function computePerceptualDHash(\GdImage $img): string
    {
        $w = 9;
        $h = 8;
        $sample = imagecreatetruecolor($w, $h);
        imagecopyresampled($sample, $img, 0, 0, 0, 0, $w, $h, imagesx($img), imagesy($img));

        $bits = '';
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w - 1; $x++) {
                $l1 = $this->pixelLuma(imagecolorat($sample, $x, $y));
                $l2 = $this->pixelLuma(imagecolorat($sample, $x + 1, $y));
                $bits .= ($l1 > $l2) ? '1' : '0';
            }
        }
        imagedestroy($sample);

        $hex = '';
        for ($i = 0; $i < 64; $i += 4) {
            $hex .= dechex((int) bindec(substr($bits, $i, 4)));
        }

        return $hex;
    }

    protected function pixelLuma(int $rgb): float
    {
        $r = ($rgb >> 16) & 0xFF;
        $g = ($rgb >> 8) & 0xFF;
        $b = $rgb & 0xFF;

        return (0.299 * $r) + (0.587 * $g) + (0.114 * $b);
    }
}
