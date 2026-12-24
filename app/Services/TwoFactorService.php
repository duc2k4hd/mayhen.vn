<?php

namespace App\Services;

use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Mã xác thực 2 lớp theo thời gian (TOTP, RFC 6238) — dùng được với Google Authenticator, Authy, 1Password...
 */
class TwoFactorService
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public const SESSION_KEY = 'two_factor_verified_user';

    public function generateSecret(): string
    {
        $secret = '';
        for ($i = 0; $i < 32; $i++) {
            $secret .= self::ALPHABET[random_int(0, 31)];
        }

        return $secret;
    }

    public function uri(User $user, string $secret): string
    {
        $issuer = PlatformSetting::getBrandName();

        return 'otpauth://totp/'.rawurlencode($issuer).':'.rawurlencode($user->email)
            .'?secret='.$secret.'&issuer='.rawurlencode($issuer).'&digits=6&period=30';
    }

    public function codeAt(string $secret, int $counter): string
    {
        $bits = '';
        foreach (str_split($secret) as $char) {
            $bits .= str_pad(decbin((int) strpos(self::ALPHABET, $char)), 5, '0', STR_PAD_LEFT);
        }
        $key = implode('', array_map(fn (string $b): string => chr((int) bindec($b)), array_filter(str_split($bits, 8), fn ($b) => strlen($b) === 8)));

        $hash = hash_hmac('sha1', pack('J', $counter), $key, true);
        $offset = ord($hash[19]) & 0xF;
        $number = (unpack('N', substr($hash, $offset, 4))[1] & 0x7FFFFFFF) % 1_000_000;

        return str_pad((string) $number, 6, '0', STR_PAD_LEFT);
    }

    /** Chấp nhận lệch đồng hồ ±30 giây; mỗi mã chỉ dùng được một lần. */
    public function verifyCode(User $user, string $secret, string $code): bool
    {
        $code = preg_replace('/\D/', '', $code);
        $now = intdiv(now()->getTimestamp(), 30);

        foreach ([$now, $now - 1, $now + 1] as $counter) {
            if (hash_equals($this->codeAt($secret, $counter), (string) $code)) {
                return Cache::add("two-factor-used:{$user->id}:{$counter}", 1, 120);
            }
        }

        return false;
    }

    public function enabled(User $user): bool
    {
        return $user->two_factor_confirmed_at !== null && filled($user->two_factor_secret);
    }

    /** @return list<string> mã khôi phục dạng rõ, chỉ hiện một lần */
    public function enable(User $user, string $secret): array
    {
        $codes = array_map(fn (): string => Str::upper(Str::random(5).'-'.Str::random(5)), range(1, 8));
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => array_map(fn (string $c): string => Hash::make($c), $codes),
            'two_factor_confirmed_at' => now(),
        ])->save();

        return $codes;
    }

    public function disable(User $user): void
    {
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
    }

    /** Mã trong ứng dụng, hoặc một mã khôi phục (dùng xong bị hủy). */
    public function verifyLogin(User $user, string $input): bool
    {
        if (preg_match('/^\s*\d{3}\s?\d{3}\s*$/', $input)) {
            return $this->verifyCode($user, (string) $user->two_factor_secret, $input);
        }

        $codes = $user->two_factor_recovery_codes ?? [];
        foreach ($codes as $i => $hash) {
            if (Hash::check(Str::upper(trim($input)), $hash)) {
                unset($codes[$i]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

                return true;
            }
        }

        return false;
    }
}
