<?php

declare(strict_types=1);

namespace App\Services\Palmistry;

use App\Enums\PalmistryErrorCode;
use App\Enums\PalmistryRequestStatus;
use App\Models\PalmistryAbuseFlag;
use App\Models\PalmistryAiLog;
use App\Models\PalmistryAttemptLog;
use App\Models\PalmistryQuotaReservation;
use App\Models\PalmistryRequest;
use App\Models\PalmistryUsageLedger;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PalmistryQuotaService
{
    public function __construct(
        protected PalmistryAccessService $access,
        protected PalmistrySettingsService $settings,
        protected PalmistryRejectionPenaltyService $penalty
    ) {}

    /**
     * Atomically validate entitlement, anti-abuse limits, concurrency, cooldown, idempotency,
     * and reserve quota inside a row-locked DB transaction.
     *
     * @return array{ok: bool, request?: PalmistryRequest, existing?: bool, error_code?: PalmistryErrorCode, entitlement?: array<string, mixed>}
     */
    /**
     * @param  array<string, mixed>|null  $userProfile
     * @return array{ok: bool, request?: PalmistryRequest, existing?: bool, error_code?: PalmistryErrorCode, entitlement?: array<string, mixed>}
     */
    public function reserveAndCreateRequest(
        User $user,
        ?string $idempotencyKey = null,
        ?string $ipAddress = null,
        ?array $userProfile = null
    ): array {
        $ipHash = $ipAddress ? hash('sha256', $ipAddress.'|'.config('app.key')) : null;
        $cleanIdempotency = $idempotencyKey ? mb_substr(trim($idempotencyKey), 0, 120) : null;

        return DB::transaction(function () use ($user, $cleanIdempotency, $ipHash, $userProfile): array {
            /** @var User $lockedUser */
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($this->settings->bool('global_kill_switch', false)) {
                return ['ok' => false, 'error_code' => PalmistryErrorCode::ServiceUnavailable];
            }

            // 0. Silent anti-abuse lock & progressive cooldown enforcement (0 AI tokens spent)
            $tz = $this->settings->string('quota_timezone', 'Asia/Ho_Chi_Minh');
            $penaltyState = $this->penalty->evaluate($lockedUser, $tz);
            if ($penaltyState['permanently_banned']) {
                return [
                    'ok' => false,
                    'error_code' => PalmistryErrorCode::AccountSuspended,
                    'account_banned' => true,
                ];
            }
            if ($penaltyState['wait_seconds'] > 0) {
                return [
                    'ok' => false,
                    'error_code' => PalmistryErrorCode::CooldownActive,
                    'entitlement' => $this->access->getEntitlement($lockedUser),
                ];
            }

            // 1. Idempotency check
            if ($cleanIdempotency !== null && $cleanIdempotency !== '') {
                $existing = PalmistryRequest::query()
                    ->where('user_id', $lockedUser->id)
                    ->where('idempotency_key', $cleanIdempotency)
                    ->first();

                if ($existing !== null) {
                    return ['ok' => true, 'request' => $existing, 'existing' => true];
                }
            }

            // 2. Daily global cost ceiling check
            $dailyCostLimit = $this->settings->float('daily_cost_limit_usd', 25.0);
            if ($dailyCostLimit > 0) {
                $todayCost = (float) PalmistryAiLog::query()
                    ->where('created_at', '>=', now('Asia/Ho_Chi_Minh')->startOfDay())
                    ->sum('estimated_cost');

                if ($todayCost >= $dailyCostLimit) {
                    return ['ok' => false, 'error_code' => PalmistryErrorCode::ServiceUnavailable];
                }
            }

            // 3. Anti-abuse attempt velocity check (loại trừ lỗi kỹ thuật hệ thống FAILED và tôn trọng mốc ADMIN_RESET)
            $maxAttemptsHour = max(3, $this->settings->int('max_attempts_per_hour', 12));
            $lastResetAt = PalmistryAttemptLog::query()
                ->where('user_id', $lockedUser->id)
                ->where('attempt_type', 'ADMIN_RESET')
                ->where('occurred_at', '>=', now()->subHour())
                ->max('occurred_at');

            $attemptsQuery = PalmistryAttemptLog::query()
                ->where('user_id', $lockedUser->id)
                ->where('attempt_type', '!=', 'ADMIN_RESET')
                ->where('result', '!=', 'FAILED');

            if ($lastResetAt !== null) {
                $attemptsQuery->where('occurred_at', '>', $lastResetAt);
            } else {
                $attemptsQuery->where('occurred_at', '>=', now()->subHour());
            }

            $attemptsLastHour = $attemptsQuery->count();

            if ($attemptsLastHour >= $maxAttemptsHour) {
                PalmistryAbuseFlag::query()->create([
                    'user_id' => $lockedUser->id,
                    'category' => 'EXCESSIVE_ATTEMPTS',
                    'severity' => 'MEDIUM',
                    'details_json' => ['attempts_last_hour' => $attemptsLastHour, 'limit' => $maxAttemptsHour],
                    'review_status' => 'OPEN',
                ]);

                return ['ok' => false, 'error_code' => PalmistryErrorCode::AttemptLimitExceeded];
            }

            // 4. Plan, active job, cooldown, remaining quota check under lock
            $entitlement = $this->access->getEntitlement($lockedUser);

            if ($entitlement['limit'] <= 0) {
                return ['ok' => false, 'error_code' => PalmistryErrorCode::PlanRequired, 'entitlement' => $entitlement];
            }

            if ($entitlement['active_request_uuid'] !== null) {
                return ['ok' => false, 'error_code' => PalmistryErrorCode::RequestInProgress, 'entitlement' => $entitlement];
            }

            if ($entitlement['cooldown_remaining_seconds'] > 0) {
                return ['ok' => false, 'error_code' => PalmistryErrorCode::CooldownActive, 'entitlement' => $entitlement];
            }

            if ($entitlement['remaining'] <= 0) {
                return ['ok' => false, 'error_code' => PalmistryErrorCode::QuotaExceeded, 'entitlement' => $entitlement];
            }

            // 5. Create request + RESERVED quota atomically
            $request = PalmistryRequest::query()->create([
                'uuid' => (string) Str::uuid(),
                'user_id' => $lockedUser->id,
                'subscription_id' => $entitlement['subscription_id'],
                'plan_snapshot' => $entitlement['plan_slug'],
                'status' => PalmistryRequestStatus::QuotaReserved->value,
                'current_stage' => 'UPLOAD',
                'message_key' => 'PALMISTRY_CHECKING_IMAGE',
                'config_snapshot_json' => array_merge(
                    $this->settings->buildConfigSnapshot(),
                    $userProfile !== null ? ['user_profile' => $userProfile] : []
                ),
                'idempotency_key' => $cleanIdempotency ?: null,
                'trace_id' => 'palm_'.Str::lower(Str::random(16)),
                'ip_hash' => $ipHash,
                'started_at' => now(),
            ]);

            PalmistryQuotaReservation::query()->create([
                'request_id' => $request->id,
                'user_id' => $lockedUser->id,
                'subscription_id' => $entitlement['subscription_id'],
                'period_key' => $entitlement['period_key'],
                'reservation_status' => 'RESERVED',
                'reserved_at' => now(),
            ]);

            PalmistryUsageLedger::query()->create([
                'user_id' => $lockedUser->id,
                'subscription_id' => $entitlement['subscription_id'],
                'request_id' => $request->id,
                'event_type' => 'RESERVED',
                'quantity' => 1,
                'occurred_at' => now(),
            ]);

            $this->logAttempt($lockedUser->id, $request->id, 'UPLOAD', 'PASS', null, $ipHash);

            return ['ok' => true, 'request' => $request, 'existing' => false, 'entitlement' => $entitlement];
        });
    }

    public function consumeReservation(PalmistryRequest $request): void
    {
        DB::transaction(function () use ($request): void {
            $reservation = PalmistryQuotaReservation::query()
                ->where('request_id', $request->id)
                ->lockForUpdate()
                ->first();

            if (! $reservation || $reservation->reservation_status === 'CONSUMED') {
                return;
            }

            $reservation->update([
                'reservation_status' => 'CONSUMED',
                'consumed_at' => now(),
            ]);

            PalmistryUsageLedger::query()->create([
                'user_id' => $request->user_id,
                'subscription_id' => $request->subscription_id,
                'request_id' => $request->id,
                'event_type' => 'CONSUMED',
                'quantity' => 1,
                'occurred_at' => now(),
            ]);
        });
    }

    public function releaseReservation(PalmistryRequest $request, string $ledgerEvent = 'RELEASED'): void
    {
        DB::transaction(function () use ($request, $ledgerEvent): void {
            $reservation = PalmistryQuotaReservation::query()
                ->where('request_id', $request->id)
                ->lockForUpdate()
                ->first();

            if (! $reservation || $reservation->reservation_status !== 'RESERVED') {
                return;
            }

            $reservation->update([
                'reservation_status' => 'RELEASED',
                'released_at' => now(),
            ]);

            PalmistryUsageLedger::query()->create([
                'user_id' => $request->user_id,
                'subscription_id' => $request->subscription_id,
                'request_id' => $request->id,
                'event_type' => $ledgerEvent,
                'quantity' => 0,
                'occurred_at' => now(),
            ]);
        });
    }

    public function logAttempt(
        ?int $userId,
        ?int $requestId,
        string $attemptType,
        string $result,
        ?string $reasonCode = null,
        ?string $ipHash = null
    ): void {
        PalmistryAttemptLog::query()->create([
            'user_id' => $userId,
            'request_id' => $requestId,
            'attempt_type' => $attemptType,
            'result' => $result,
            'reason_code' => $reasonCode,
            'ip_hash' => $ipHash,
            'occurred_at' => now(),
        ]);
    }
}
