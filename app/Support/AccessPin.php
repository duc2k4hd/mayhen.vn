<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Mã PIN bảo vệ các cổng công khai theo thiệp. Không bao giờ dùng mã mặc định chung:
 * ai có đường dẫn thiệp đều sẽ đoán được.
 */
final class AccessPin
{
    /** Mã từng là mặc định hoặc quá dễ đoán. */
    public const WEAK = ['0000', '1111', '1234', '1357', '2468', '123456', '000000', '111111'];

    public static function isUsable(mixed $pin): bool
    {
        return is_scalar($pin) && trim((string) $pin) !== '' && ! in_array(trim((string) $pin), self::WEAK, true);
    }

    public static function generate(): string
    {
        do {
            $pin = (string) random_int(100000, 999999);
        } while (! self::isUsable($pin));

        return $pin;
    }
}
