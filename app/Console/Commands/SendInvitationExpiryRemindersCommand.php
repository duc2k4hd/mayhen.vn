<?php

namespace App\Console\Commands;

use App\Mail\InvitationExpiryReminderMail;
use App\Models\Invitation;
use App\Services\InvitationLifecycleService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class SendInvitationExpiryRemindersCommand extends Command
{
    protected $signature = 'mayhen:send-expiry-reminders {--limit=200 : Số email tối đa mỗi lần chạy}';

    protected $description = 'Nhắc chủ thiệp trước khi hết hạn 14 ngày, 3 ngày và khi vừa hết hạn (còn trong thời gian ân hạn)';

    public function handle(): int
    {
        $now = now();
        $sent = 0;

        $invitations = Invitation::query()
            ->with('wedding.user')
            ->whereNull('purged_at')
            ->whereNull('deleted_by_user_at')
            ->whereBetween('expires_at', [$now->copy()->subDays(InvitationLifecycleService::GRACE_PERIOD_DAYS), $now->copy()->addDays(14)])
            ->orderBy('expires_at')
            ->lazy(100);

        foreach ($invitations as $invitation) {
            if ($sent >= (int) $this->option('limit')) {
                break;
            }

            $owner = $invitation->wedding?->user;
            if (! $owner?->email || $owner->email === 'guest@mayhen.vn') {
                continue;
            }

            // Chỉ gửi mốc gấp nhất hiện tại, không dồn các mốc đã lỡ.
            $stage = match (true) {
                $invitation->expires_at->lessThanOrEqualTo($now) => 'expired',
                $invitation->expires_at->lessThanOrEqualTo($now->copy()->addDays(3)) => '3_days',
                default => '14_days',
            };

            // Khóa duy nhất trong database bảo đảm hai tiến trình không gửi trùng.
            $claimed = DB::table('invitation_expiry_notices')->insertOrIgnore([
                'invitation_id' => $invitation->id,
                'stage' => $stage,
                'expires_on' => $invitation->expires_at->toDateString(),
                'sent_at' => $now,
            ]);
            if ($claimed === 0) {
                continue;
            }

            Mail::to($owner->email)->queue(new InvitationExpiryReminderMail($invitation, $stage));
            $sent++;
        }

        $this->info("Đã đưa {$sent} email nhắc hết hạn vào hàng đợi.");

        return self::SUCCESS;
    }
}
