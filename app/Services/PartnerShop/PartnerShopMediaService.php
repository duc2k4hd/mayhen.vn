<?php

declare(strict_types=1);

namespace App\Services\PartnerShop;

use App\Models\PartnerShop;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Xử lý tải lên tệp ảnh thật an toàn cho gian hàng đối tác (Logo, Ảnh bìa, Sản phẩm, Danh mục).
 * Kiểm tra magic bytes qua getimagesize(), cô lập thư mục theo partner_shop_id, chống path traversal.
 */
class PartnerShopMediaService
{
    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function storeImage(PartnerShop $shop, UploadedFile $file, string $prefix = 'img', string $field = 'image'): string
    {
        $realPath = $file->getRealPath();
        $info = $realPath ? @getimagesize($realPath) : false;
        $mime = is_array($info) ? (string) ($info['mime'] ?? '') : '';

        if (! isset(self::ALLOWED_MIMES[$mime])) {
            throw ValidationException::withMessages([
                $field => 'Tệp tải lên không phải ảnh hợp lệ. Chỉ chấp nhận JPG, PNG hoặc WebP.',
            ]);
        }

        $dir = public_path("uploads/partner-shops/{$shop->id}");
        File::ensureDirectoryExists($dir);

        $safePrefix = preg_replace('/[^a-z0-9_-]/', '', strtolower($prefix)) ?: 'img';
        $ext = self::ALLOWED_MIMES[$mime];
        $filename = $safePrefix.'-'.now()->format('YmdHis').'-'.Str::lower(Str::random(8)).'.'.$ext;

        $file->move($dir, $filename);

        return "/uploads/partner-shops/{$shop->id}/{$filename}";
    }
}
