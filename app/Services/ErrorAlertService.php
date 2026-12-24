<?php

namespace App\Services;

use App\Mail\SystemErrorAlertMail;
use App\Models\PlatformSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Gửi email cho admin khi có lỗi 500. Không kèm nội dung form, token hay query string.
 */
class ErrorAlertService
{
    private const MAX_PER_HOUR = 10;

    private static bool $sending = false;

    public static function notify(\Throwable $e): void
    {
        // Chặn lặp vô hạn khi chính việc gửi cảnh báo gây lỗi.
        if (self::$sending || ! config('app.error_alerts')) {
            return;
        }
        self::$sending = true;

        try {
            $where = Str::after(str_replace('\\', '/', $e->getFile()), str_replace('\\', '/', base_path()).'/').':'.$e->getLine();
            $fingerprint = md5($e::class.$where);
            $hourKey = 'error-alert-count:'.now()->format('YmdH');
            Cache::add($hourKey, 0, 7200);

            if (! Cache::add("error-alert:{$fingerprint}", 1, 3600) || Cache::increment($hourKey) > self::MAX_PER_HOUR) {
                return;
            }

            $request = app()->runningInConsole() ? null : request();
            Mail::to(PlatformSetting::getAdminEmail())->queue(new SystemErrorAlertMail(class_basename($e), array_filter([
                'Loại lỗi' => $e::class,
                'Nội dung' => Str::limit(self::redact($e->getMessage()), 300),
                'Vị trí' => $where,
                'Trang' => $request ? $request->method().' /'.ltrim($request->path(), '/') : 'Tác vụ nền',
                'Tài khoản' => $request?->user() ? '#'.$request->user()->id : '',
                'Thời gian' => now('Asia/Ho_Chi_Minh')->format('H:i:s d/m/Y'),
            ])));
        } catch (\Throwable) {
            // Cảnh báo là phần phụ: lỗi gốc đã nằm trong log.
        } finally {
            self::$sending = false;
        }
    }

    /** Thông báo lỗi SQL chứa giá trị khách nhập và thông tin kết nối: chỉ giữ phần mã lỗi. */
    private static function redact(string $message): string
    {
        return trim((string) preg_replace('/\(Connection: .*/s', '', $message));
    }
}
