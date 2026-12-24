<?php

declare(strict_types=1);

namespace App\Services\Palmistry;

use App\Enums\PalmistryErrorCode;
use App\Enums\PalmistryRequestStatus;
use App\Models\PalmistryQuotaReservation;
use App\Models\PalmistryRequest;
use App\Models\User;
use App\Services\AiQuotaConfigService;
use App\Services\FeatureAccess;
use App\Services\PlanAccessService;
use Carbon\Carbon;

class PalmistryAccessService
{
    public function __construct(
        protected PlanAccessService $planAccess,
        protected PalmistrySettingsService $settings,
        protected PalmistryRejectionPenaltyService $penalty
    ) {}

    /**
     * @return array{
     *   authenticated: bool,
     *   plan_slug: string,
     *   plan_label: string,
     *   can_analyze: bool,
     *   kill_switch: bool,
     *   subscription_id: ?int,
     *   period_key: string,
     *   period_type: string,
     *   limit: int,
     *   used: int,
     *   reserved: int,
     *   remaining: int,
     *   cooldown_seconds: int,
     *   cooldown_remaining_seconds: int,
     *   next_available_at: ?string,
     *   plan_expires_at: ?string,
     *   active_request_uuid: ?string,
     *   active_request_status: ?string,
     *   timezone: string,
     *   can_export: bool
     * }
     */
    public function getEntitlement(?User $user): array
    {
        $tz = $this->settings->string('quota_timezone', 'Asia/Ho_Chi_Minh');
        $now = Carbon::now($tz);
        $killSwitch = $this->settings->bool('global_kill_switch', false);

        if (! $user || $this->planAccess->isGuestUser($user)) {
            return [
                'authenticated' => false,
                'plan_slug' => 'free',
                'plan_label' => 'Free',
                'can_analyze' => false,
                'kill_switch' => $killSwitch,
                'subscription_id' => null,
                'period_key' => 'free',
                'period_type' => 'none',
                'limit' => 0,
                'used' => 0,
                'reserved' => 0,
                'remaining' => 0,
                'cooldown_seconds' => 0,
                'cooldown_remaining_seconds' => 0,
                'next_available_at' => null,
                'plan_expires_at' => null,
                'active_request_uuid' => null,
                'active_request_status' => null,
                'timezone' => $tz,
                'can_export' => false,
            ];
        }

        $planSlug = $this->resolveEffectivePlan($user);
        $expiresAt = $this->planAccess->getAccountPlanExpiresAt($user);
        $subscriptionId = $user->active_plan_order_id ? (int) $user->active_plan_order_id : null;

        [$limit, $cooldownSeconds, $periodType, $periodKey] = $this->resolvePlanQuotaRule($user, $planSlug, $subscriptionId, $now);

        $resetCutoff = app(AiQuotaConfigService::class)->getUsageResetCutoff('palmistry', $user->id);

        $usedCount = 0;
        $reservedCount = 0;
        if ($limit > 0) {
            $countQuery = PalmistryQuotaReservation::query()
                ->where('user_id', $user->id)
                ->where('period_key', $periodKey)
                ->whereIn('reservation_status', ['CONSUMED', 'RESERVED']);

            if ($resetCutoff !== null) {
                $countQuery->where('reserved_at', '>', $resetCutoff);
            }

            $counts = $countQuery
                ->selectRaw('reservation_status, COUNT(*) as aggregate')
                ->groupBy('reservation_status')
                ->pluck('aggregate', 'reservation_status');

            $usedCount = (int) ($counts['CONSUMED'] ?? 0);
            $reservedCount = (int) ($counts['RESERVED'] ?? 0);
        }

        $remaining = max(0, $limit - $usedCount - $reservedCount);

        // Cooldown is strictly based on last completed/consumed reservation timestamp across day boundaries (day reset never bypasses remaining cooldown)
        $cooldownRemaining = 0;
        $nextAvailableAt = null;
        if ($cooldownSeconds > 0) {
            $lastQuery = PalmistryQuotaReservation::query()
                ->where('user_id', $user->id)
                ->whereIn('reservation_status', ['CONSUMED', 'RESERVED']);

            if ($resetCutoff !== null) {
                $lastQuery->where('reserved_at', '>', $resetCutoff);
            }

            $lastConsumed = $lastQuery
                ->orderByDesc('reserved_at')
                ->first();

            if ($lastConsumed && $lastConsumed->reserved_at) {
                $unlockAt = $lastConsumed->reserved_at->copy()->timezone($tz)->addSeconds($cooldownSeconds);
                if ($unlockAt->isFuture()) {
                    $cooldownRemaining = (int) ceil($now->diffInSeconds($unlockAt, false));
                    $cooldownRemaining = max(0, $cooldownRemaining);
                    $nextAvailableAt = $unlockAt->toIso8601String();
                }
            }
        }

        $activeRequest = PalmistryRequest::query()
            ->where('user_id', $user->id)
            ->whereIn('status', PalmistryRequestStatus::activeStatuses())
            ->latest('id')
            ->first();

        // Recover stale in-flight requests killed by PHP/web-server timeout so quota & account aren't stuck forever.
        if ($activeRequest && $activeRequest->updated_at && $activeRequest->updated_at->lt(now()->subMinutes(20))) {
            $activeRequest->forceFill([
                'status' => PalmistryRequestStatus::Failed->value,
                'error_code' => PalmistryErrorCode::ServiceUnavailable->value,
                'completed_at' => now(),
            ])->save();

            PalmistryQuotaReservation::query()
                ->where('request_id', $activeRequest->id)
                ->where('reservation_status', 'RESERVED')
                ->update([
                    'reservation_status' => 'RELEASED',
                    'released_at' => now(),
                ]);

            $activeRequest = null;
        }

        // Silently merge progressive anti-abuse cooldown (never expose strike counts or rules to client)
        $penaltyState = $this->penalty->evaluate($user, $tz);
        $accountSuspended = (bool) $penaltyState['permanently_banned'];
        if (! $accountSuspended && $penaltyState['wait_seconds'] > $cooldownRemaining) {
            $cooldownRemaining = $penaltyState['wait_seconds'];
            $nextAvailableAt = $penaltyState['unlock_at'];
        }

        $canAnalyze = ! $killSwitch
            && ! $accountSuspended
            && $limit > 0
            && $remaining > 0
            && $cooldownRemaining === 0
            && $activeRequest === null;

        return [
            'authenticated' => true,
            'plan_slug' => $planSlug,
            'plan_label' => match ($planSlug) {
                'pro' => 'Pro',
                'plus' => 'Plus',
                'premium' => 'Premium',
                default => 'Free',
            },
            'can_analyze' => $canAnalyze,
            'kill_switch' => $killSwitch,
            'subscription_id' => $subscriptionId,
            'period_key' => $periodKey,
            'period_type' => $periodType,
            'limit' => $limit,
            'used' => $usedCount,
            'reserved' => $reservedCount,
            'remaining' => $remaining,
            'cooldown_seconds' => $cooldownSeconds,
            'cooldown_remaining_seconds' => $cooldownRemaining,
            'next_available_at' => $nextAvailableAt,
            'plan_expires_at' => $expiresAt?->copy()->timezone($tz)->toIso8601String(),
            'active_request_uuid' => $activeRequest?->uuid,
            'active_request_status' => $activeRequest?->status,
            'timezone' => $tz,
            'can_export' => app(FeatureAccess::class)->allows($user, 'palm_export'),
        ];
    }

    public function resolveEffectivePlan(User $user): string
    {
        if ($user->isAdmin()) {
            return 'pro';
        }

        $explicit = strtolower(trim((string) ($user->current_plan_slug ?? '')));
        if ($explicit === 'free') {
            return 'free';
        }

        return $this->planAccess->getAccountActivePlanSlug($user);
    }

    /**
     * @return array{0: int, 1: int, 2: string, 3: string}
     */
    protected function resolvePlanQuotaRule(User $user, string $planSlug, ?int $subscriptionId, Carbon $now): array
    {
        $central = app(AiQuotaConfigService::class)->getPolicy('palmistry', $planSlug);

        if ($planSlug === 'free') {
            $freeEnabled = $this->settings->bool('free_access_enabled', $central['daily_limit'] > 0);

            return [$freeEnabled ? max(1, $central['daily_limit']) : 0, 0, 'none', 'free'];
        }

        if ($planSlug === 'premium') {
            $limit = max(0, $this->settings->int('premium_period_limit', $central['daily_limit']));
            $periodAnchor = $subscriptionId
                ? 'order_'.$subscriptionId
                : ($user->plan_started_at ? 'start_'.$user->plan_started_at->format('YmdHis') : 'account_initial');

            return [$limit, 0, 'plan_period', 'premium_'.$periodAnchor];
        }

        if ($planSlug === 'plus') {
            $limit = max(0, $this->settings->int('plus_daily_limit', $central['daily_limit']));
            $cooldown = max(0, $this->settings->int('plus_cooldown_seconds', $central['cooldown_seconds']));

            return [$limit, $cooldown, 'daily', 'plus_day_'.$now->format('Y-m-d')];
        }

        // Pro
        $limit = max(0, $this->settings->int('pro_daily_limit', $central['daily_limit']));
        $cooldown = max(0, $this->settings->int('pro_cooldown_seconds', $central['cooldown_seconds']));

        return [$limit, $cooldown, 'daily', 'pro_day_'.$now->format('Y-m-d')];
    }
}
