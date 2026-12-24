<?php

namespace App\Services\Payments\Concerns;

use App\Models\Order;

/** Sinh và nhận diện mã đơn, đọc số tiền. Tách từ TinoPayGatewayService. */
trait HandlesOrderCodes
{
    /**
     * Sinh chuỗi chữ in hoa & số ngẫu nhiên [A-Z0-9] chuẩn mật mã cho hậu tố mã thanh toán.
     */
    public static function randomAlphanumericUpper(int $length): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maxIndex = strlen($alphabet) - 1;
        $out = '';

        for ($i = 0; $i < $length; $i++) {
            $out .= $alphabet[random_int(0, $maxIndex)];
        }

        return $out;
    }

    /**
     * Sinh mã thanh toán Gói dịch vụ (Plus/Pro): `MH` + 10 ký tự [A-Z0-9] (khớp chuẩn TinoPay MH + 6..10),
     * đảm bảo 2 ký tự đầu sau `MH` không trùng phân hệ Cộng đồng/Metaverse (`PT`, `SB`, `GF`, `MC`).
     */
    public static function generatePlanOrderCode(): string
    {
        for ($i = 0; $i < 25; $i++) {
            $suffix = self::randomAlphanumericUpper(self::PAYMENT_CODE_MAX_SUFFIX_LENGTH);
            if (in_array(substr($suffix, 0, 2), self::RESERVED_SUB_PREFIXES, true)) {
                continue;
            }

            $candidate = self::PAYMENT_CODE_PREFIX.$suffix;
            if (! Order::where('order_code', $candidate)->exists()) {
                return $candidate;
            }
        }

        $fallbackSuffix = 'PL'.self::randomAlphanumericUpper(self::PAYMENT_CODE_MAX_SUFFIX_LENGTH - 2);

        return self::PAYMENT_CODE_PREFIX.$fallbackSuffix;
    }

    /**
     * Sinh mã thanh toán có tiền tố phân hệ (MHPT, MHSB, MHGF, MHMC + 6 ký tự [A-Z0-9]).
     * Hậu tố sau `MH` = 8 ký tự chữ và số (nằm gọn trong cấu hình TinoPay: MH + 6..10).
     */
    public static function generateScopedOrderCode(string $prefix, int $randomLength = 6): string
    {
        $cleanPrefix = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $prefix) ?: self::PAYMENT_CODE_PREFIX);
        if (! str_starts_with($cleanPrefix, self::PAYMENT_CODE_PREFIX)) {
            $cleanPrefix = self::PAYMENT_CODE_PREFIX.$cleanPrefix;
        }

        $subLen = strlen($cleanPrefix) - strlen(self::PAYMENT_CODE_PREFIX);
        $maxRandom = max(1, self::PAYMENT_CODE_MAX_SUFFIX_LENGTH - $subLen);
        $minRandom = max(1, self::PAYMENT_CODE_MIN_SUFFIX_LENGTH - $subLen);
        $targetLen = max($minRandom, min($maxRandom, $randomLength));

        return $cleanPrefix.self::randomAlphanumericUpper($targetLen);
    }

    /**
     * Bóc tách chính xác mã đơn Gói dịch vụ Mây Hẹn (Tiền tố `MH` + 6..10 ký tự [A-Z0-9], loại trừ 4 mã phân hệ con PT/SB/GF/MC).
     */
    public function extractOrderCode(?string $paymentCode, string $content): ?string
    {
        if (is_string($paymentCode)) {
            $trimmedCode = trim($paymentCode);
            if (preg_match('/\AMH(?!PT|SB|GF|MC)[A-Z0-9]{6,10}\z/i', $trimmedCode) === 1) {
                return strtoupper($trimmedCode);
            }
        }

        if (preg_match('/(?<![A-Z0-9])MH(?!PT|SB|GF|MC)[A-Z0-9]{6,10}(?![A-Z0-9])/i', $content, $matches) === 1) {
            return strtoupper($matches[0]);
        }

        return null;
    }

    /**
     * Trích xuất mã đơn dịch vụ bên trong Wedding Metaverse:
     * - Chuẩn thống nhất TinoPay (`MH` + 6..10): `MHMC*` (Paid MC), `MHGF*` (Quà hiệu ứng 3D).
     * - Tương thích ngược mã cũ: `MVMC*`, `MVGF*`.
     */
    public function extractMetaverseOrderCode(?string $paymentCode, string $content): ?string
    {
        if (is_string($paymentCode)) {
            $trimmedCode = trim($paymentCode);
            if (preg_match('/\A(?:MH(?:MC|GF)[A-Z0-9]{4,8}|MV(?:MC|GF)[A-Z0-9]{6,8})\z/i', $trimmedCode) === 1) {
                return strtoupper($trimmedCode);
            }
        }

        if (preg_match('/(?<![A-Z0-9])(?:MH(?:MC|GF)[A-Z0-9]{4,8}|MV(?:MC|GF)[A-Z0-9]{6,8})(?![A-Z0-9])/i', $content, $matches) === 1) {
            return strtoupper($matches[0]);
        }

        return null;
    }

    /**
     * Trích xuất mã đơn Cộng đồng Cưới hỏi:
     * - Chuẩn thống nhất TinoPay (`MH` + 6..10): `MHPT*` (bài lẻ 10k/20k), `MHSB*` (gói đối tác 299k/30 ngày).
     * - Tương thích ngược mã cũ: `CMPT*`, `CMSB*`.
     */
    public function extractCommunityOrderCode(?string $paymentCode, string $content): ?string
    {
        if (is_string($paymentCode)) {
            $trimmedCode = trim($paymentCode);
            if (preg_match('/\A(?:MH(?:PT|SB)[A-Z0-9]{4,8}|CM(?:PT|SB)[A-Z0-9]{6,8})\z/i', $trimmedCode) === 1) {
                return strtoupper($trimmedCode);
            }
        }

        if (preg_match('/(?<![A-Z0-9])(?:MH(?:PT|SB)[A-Z0-9]{4,8}|CM(?:PT|SB)[A-Z0-9]{6,8})(?![A-Z0-9])/i', $content, $matches) === 1) {
            return strtoupper($matches[0]);
        }

        return null;
    }

    /**
     * Parse số tiền dương VNĐ từ giao dịch API (chấp nhận "199000.00" hoặc 199000, từ chối số lẻ ".50").
     */
    public function parseApiAmountVnd(mixed $rawAmount): ?int
    {
        if (is_bool($rawAmount) || $rawAmount === null) {
            return null;
        }

        if (is_int($rawAmount)) {
            return $rawAmount > 0 ? $rawAmount : null;
        }

        if (is_float($rawAmount)) {
            if ($rawAmount <= 0 || floor($rawAmount) !== $rawAmount) {
                return null;
            }

            return (int) $rawAmount;
        }

        if (is_string($rawAmount)) {
            $trimmed = trim($rawAmount);
            if (preg_match('/\A([0-9]+)(?:\.0+)?\z/', $trimmed, $m) === 1) {
                $val = (int) $m[1];

                return $val > 0 ? $val : null;
            }
        }

        return null;
    }
}
