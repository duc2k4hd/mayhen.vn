<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AuditLogger;
use App\Services\TwoFactorService;
use Illuminate\Console\Command;

class ResetTwoFactorCommand extends Command
{
    protected $signature = 'mayhen:reset-2fa {email}';

    protected $description = 'Gỡ xác thực 2 lớp cho nhân sự mất điện thoại và hết mã khôi phục';

    public function handle(TwoFactorService $twoFactor): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if (! $user || ! $twoFactor->enabled($user)) {
            $this->error('Không tìm thấy tài khoản đang bật xác thực 2 lớp với email này.');

            return self::FAILURE;
        }

        $twoFactor->disable($user);
        AuditLogger::log('two_factor_reset', 'User', $user->id, "Gỡ xác thực 2 lớp qua dòng lệnh: {$user->email}");
        $this->info("Đã gỡ xác thực 2 lớp cho {$user->email}.");

        return self::SUCCESS;
    }
}
