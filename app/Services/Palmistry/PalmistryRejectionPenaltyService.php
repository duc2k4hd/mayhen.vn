<?php

declare(strict_types=1);

namespace App\Services\Palmistry;

use App\Models\PalmistryAbuseFlag;
use App\Models\PalmistryAttemptLog;
use App\Models\User;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Throwable;

/**
 * Silent Progressive Anti-Abuse & Account Ban Enforcement for Palmistry Uploads.
 *
 * Escalation ladder (strictly server-side, NEVER exposed to end-users):
 * - 1st+ invalid/non-palm upload  -> 60s (1 minute) wait
 * - 3rd+ invalid/non-palm upload  -> 300s (5 minutes) wait
 * - 10th+ invalid/non-palm upload -> 7200s (2 hours) wait
 * - 20th+ invalid/non-palm upload -> 86400s (1 day) wait
 * - 50th+ invalid/non-palm upload -> permanent account lock + immediate logout (admin or support@mayhen.vn to unlock)
 */
class PalmistryRejectionPenaltyService
{
    public const PERMANENT_BAN_THRESHOLD = 50;

    public const LOCK_REASON_PUBLIC = 'Tài khoản của bạn hiện đang tạm ngừng truy cập để đảm bảo chất lượng dịch vụ. Để được hỗ trợ mở lại tài khoản, vui lòng liên hệ quản trị viên hoặc gửi email tới support@mayhen.vn.';

    /**
     * Evaluate current silent penalty state for a user without exposing internal counters/rules.
     *
     * @return array{blocked: bool, permanently_banned: bool, wait_seconds: int, unlock_at: ?string}
     */
    public function evaluate(User $user, string $timezone = 'Asia/Ho_Chi_Minh'): array
    {
        if ($user->isLocked()) {
            return [
                'blocked' => true,
                'permanently_banned' => true,
                'wait_seconds' => 0,
                'unlock_at' => null,
            ];
        }

        [$rejectCount, $lastRejectedAt] = $this->countRejectionsSinceLastReset($user->id);

        if ($rejectCount <= 0 || $lastRejectedAt === null) {
            return [
                'blocked' => false,
                'permanently_banned' => false,
                'wait_seconds' => 0,
                'unlock_at' => null,
            ];
        }

        if ($rejectCount >= self::PERMANENT_BAN_THRESHOLD && ! $user->isAdmin()) {
            $this->applyPermanentBan($user, $rejectCount);

            return [
                'blocked' => true,
                'permanently_banned' => true,
                'wait_seconds' => 0,
                'unlock_at' => null,
            ];
        }

        $penaltySeconds = $this->resolveCooldownSeconds($rejectCount);
        if ($penaltySeconds <= 0) {
            return [
                'blocked' => false,
                'permanently_banned' => false,
                'wait_seconds' => 0,
                'unlock_at' => null,
            ];
        }

        $now = Carbon::now($timezone);
        $unlockAt = $lastRejectedAt->copy()->timezone($timezone)->addSeconds($penaltySeconds);

        if ($unlockAt->isFuture()) {
            $remaining = max(1, (int) ceil($now->diffInSeconds($unlockAt, false)));

            return [
                'blocked' => true,
                'permanently_banned' => false,
                'wait_seconds' => $remaining,
                'unlock_at' => $unlockAt->toIso8601String(),
            ];
        }

        return [
            'blocked' => false,
            'permanently_banned' => false,
            'wait_seconds' => 0,
            'unlock_at' => null,
        ];
    }

    /**
     * Re-evaluate immediately after a rejection has been logged to apply permanent ban if threshold reached.
     *
     * @return array{blocked: bool, permanently_banned: bool, wait_seconds: int, unlock_at: ?string}
     */
    public function enforceAfterRejection(User $user, ?int $requestId = null, string $timezone = 'Asia/Ho_Chi_Minh'): array
    {
        [$rejectCount] = $this->countRejectionsSinceLastReset($user->id);

        if ($rejectCount >= self::PERMANENT_BAN_THRESHOLD && ! $user->isAdmin() && ! $user->isLocked()) {
            $this->applyPermanentBan($user, $rejectCount, $requestId);
        }

        return $this->evaluate($user->fresh() ?? $user, $timezone);
    }

    /**
     * Record an Admin unlock reset marker so previously counted invalid uploads no longer penalize the user.
     */
    public function resetForUser(User $user, ?int $actorId = null): void
    {
        PalmistryAttemptLog::query()->create([
            'user_id' => $user->id,
            'request_id' => null,
            'attempt_type' => 'ADMIN_RESET',
            'result' => 'PASS',
            'reason_code' => $actorId ? 'ADMIN_UNLOCK_'.$actorId : 'ADMIN_UNLOCK',
            'ip_hash' => null,
            'occurred_at' => now(),
        ]);
    }

    /**
     * Resolve progressive cooldown seconds for a given rejection count.
     */
    public function resolveCooldownSeconds(int $rejectCount): int
    {
        return match (true) {
            $rejectCount >= 20 => 86400, // 1 day
            $rejectCount >= 10 => 7200,  // 2 hours
            $rejectCount >= 3 => 300,    // 5 minutes
            $rejectCount >= 1 => 60,     // 1 minute
            default => 0,
        };
    }

    /**
     * Count invalid/rejected image attempts since the latest ADMIN_RESET marker.
     *
     * @return array{0: int, 1: ?Carbon}
     */
    protected function countRejectionsSinceLastReset(int $userId): array
    {
        $lastResetAt = PalmistryAttemptLog::query()
            ->where('user_id', $userId)
            ->where('attempt_type', 'ADMIN_RESET')
            ->max('occurred_at');

        $query = PalmistryAttemptLog::query()
            ->where('user_id', $userId)
            ->whereIn('attempt_type', ['UPLOAD', 'QUALITY', 'VISION'])
            ->where('result', 'REJECT');

        if ($lastResetAt !== null) {
            $query->where('occurred_at', '>', $lastResetAt);
        }

        $count = (int) (clone $query)->count();
        if ($count === 0) {
            return [0, null];
        }

        $latest = (clone $query)->orderByDesc('occurred_at')->orderByDesc('id')->value('occurred_at');
        $latestCarbon = $latest ? Carbon::parse($latest) : null;

        return [$count, $latestCarbon];
    }

    protected function applyPermanentBan(User $user, int $rejectCount, ?int $requestId = null): void
    {
        $user->update([
            'is_locked' => true,
            'lock_reason' => self::LOCK_REASON_PUBLIC,
            'locked_at' => now(),
        ]);

        PalmistryAbuseFlag::query()->create([
            'request_id' => $requestId,
            'user_id' => $user->id,
            'category' => 'REPEATED_INVALID_UPLOADS',
            'severity' => 'HIGH',
            'details_json' => [
                'reject_count' => $rejectCount,
                'action' => 'PERMANENT_ACCOUNT_LOCK',
            ],
            'review_status' => 'OPEN',
        ]);

        try {
            if (class_exists(AuditLogger::class)) {
                AuditLogger::log(
                    'palmistry_auto_ban_user',
                    'User',
                    $user->id,
                    "Tự động khóa vĩnh viễn tài khoản {$user->email} do gửi ảnh không hợp lệ vượt ngưỡng hệ thống",
                    ['user_id' => $user->id, 'reject_count' => $rejectCount]
                );
            }
        } catch (Throwable) {
            // Never break ban enforcement if audit logger fails
        }
    }
}
