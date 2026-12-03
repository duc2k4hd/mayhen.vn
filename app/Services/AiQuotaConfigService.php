<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\PalmistryQuotaReservation;
use App\Models\PalmistrySetting;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\Palmistry\PalmistrySettingsService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Single Source of Truth for AI Reading Quotas & Cooldowns across all 8 Mây Hẹn AI Tools.
 *
 * - Supports Global Defaults (applied automatically to every module using "global" mode)
 *   AND optional Per-Module Overrides (custom limits/cooldowns per individual tool).
 * - Persisted in `platform_settings` (group = 'ai_quotas'), cached in-memory + Laravel Cache
 *   for 0 DB query overhead on client requests, and synced automatically with `palmistry_settings`.
 */
class AiQuotaConfigService
{
    public const SETTING_GROUP = 'ai_quotas';

    public const SETTING_KEY_CONFIG = 'matrix_v1';

    public const SETTING_KEY_GLOBAL_RESETS = 'global_usage_resets_v1';

    protected const CACHE_KEY = 'mayhen_ai_quota_matrix_v1';

    protected const CACHE_KEY_GLOBAL_RESETS = 'mayhen_ai_quota_global_resets_v1';

    /** @var array<string, mixed>|null */
    protected static ?array $memoized = null;

    /** @var array<string, string>|null */
    protected static ?array $memoizedGlobalResets = null;

    /** @var array<int, array<string, string>> */
    protected static array $memoizedUserResets = [];

    /**
     * Canonical tier order & labels.
     *
     * @var array<string, string>
     */
    public const TIERS = [
        'free' => 'Free',
        'premium' => 'Premium (0đ)',
        'plus' => 'Plus',
        'pro' => 'Pro',
    ];

    /**
     * All 8 AI tools controlled by this central quota engine.
     *
     * @var array<string, array{name: string, short_name: string, route: string, unit_label: string}>
     */
    public const MODULES = [
        'tuvi' => [
            'name' => 'Tử Vi Đẩu Số',
            'short_name' => 'Tử Vi',
            'route' => '/tu-vi',
            'unit_label' => 'lượt lập lá số & luận AI',
        ],
        'numerology' => [
            'name' => 'Thần Số Học',
            'short_name' => 'Thần Số Học',
            'route' => '/than-so-hoc',
            'unit_label' => 'lượt luận AI',
        ],
        'bazi' => [
            'name' => 'Bát Tự (Tứ Trụ)',
            'short_name' => 'Bát Tự',
            'route' => '/bat-tu',
            'unit_label' => 'lượt luận AI',
        ],
        'iching' => [
            'name' => 'Gieo Quẻ Kinh Dịch',
            'short_name' => 'Kinh Dịch',
            'route' => '/gieo-que',
            'unit_label' => 'lượt gieo quẻ & luận AI',
        ],
        'tarot' => [
            'name' => 'Bói Bài Tarot',
            'short_name' => 'Tarot',
            'route' => '/tarot',
            'unit_label' => 'lượt trải bài AI',
        ],
        'marriage' => [
            'name' => 'Xem Tuổi Vợ Chồng & Cao Ly',
            'short_name' => 'Xem Tuổi Cưới',
            'route' => '/xem-tuoi-vo-chong',
            'unit_label' => 'lượt luận AI',
        ],
        'personality' => [
            'name' => 'Trắc Nghiệm Tính Cách (MBTI & Big Five)',
            'short_name' => 'Tính Cách',
            'route' => '/trac-nghiem-tinh-cach',
            'unit_label' => 'lượt phân tích AI',
        ],
        'palmistry' => [
            'name' => 'Xem Chỉ Tay Online AI',
            'short_name' => 'Xem Chỉ Tay',
            'route' => '/xem-chi-tay',
            'unit_label' => 'lượt phân tích ảnh bàn tay',
        ],
    ];

    /**
     * Built-in baseline defaults (Free: 0, Premium: 1, Plus: 3/ngày 5p, Pro: 10/ngày 5p).
     *
     * @return array<string, array{daily_limit: int, cooldown_seconds: int}>
     */
    public static function defaultGlobalMatrix(): array
    {
        return [
            'free' => ['daily_limit' => 0, 'cooldown_seconds' => 0],
            'premium' => ['daily_limit' => 1, 'cooldown_seconds' => 300],
            'plus' => ['daily_limit' => 3, 'cooldown_seconds' => 300],
            'pro' => ['daily_limit' => 10, 'cooldown_seconds' => 300],
        ];
    }

    /**
     * Load the full normalized configuration matrix (global + per-module overrides).
     *
     * @return array{
     *   global: array<string, array{daily_limit: int, cooldown_seconds: int}>,
     *   modules: array<string, array{use_global: bool, tiers: array<string, array{daily_limit: int, cooldown_seconds: int}>}>
     * }
     */
    public function getMatrix(): array
    {
        if (self::$memoized !== null) {
            return self::$memoized;
        }

        $loaded = Cache::remember(self::CACHE_KEY, 300, function (): array {
            $raw = null;
            try {
                if (Schema::hasTable('platform_settings')) {
                    $setting = PlatformSetting::query()
                        ->where('group', self::SETTING_GROUP)
                        ->where('key', self::SETTING_KEY_CONFIG)
                        ->first();
                    if ($setting && is_string($setting->value) && $setting->value !== '') {
                        $decoded = json_decode($setting->value, true);
                        if (is_array($decoded)) {
                            $raw = $decoded;
                        }
                    }
                }
            } catch (Throwable) {
                $raw = null;
            }

            return $this->normalizeMatrix(is_array($raw) ? $raw : []);
        });

        self::$memoized = $loaded;

        return $loaded;
    }

    /**
     * Resolve effective quota policy for a specific module + tier.
     *
     * @return array{
     *   daily_limit: int,
     *   cooldown_seconds: int,
     *   cooldown_label: string,
     *   is_custom: bool
     * }
     */
    public function getPolicy(string $module, string $planSlug): array
    {
        $tier = array_key_exists($planSlug, self::TIERS) ? $planSlug : 'free';
        $matrix = $this->getMatrix();

        $modCfg = $matrix['modules'][$module] ?? ['use_global' => true, 'tiers' => $matrix['global']];
        $isCustom = ! (bool) ($modCfg['use_global'] ?? true);
        $source = $isCustom
            ? ($modCfg['tiers'][$tier] ?? $matrix['global'][$tier])
            : ($matrix['global'][$tier] ?? self::defaultGlobalMatrix()[$tier]);

        $limit = max(0, (int) ($source['daily_limit'] ?? 0));
        $cooldown = max(0, (int) ($source['cooldown_seconds'] ?? 0));

        return [
            'daily_limit' => $limit,
            'cooldown_seconds' => $cooldown,
            'cooldown_label' => self::formatCooldownLabel($limit, $cooldown),
            'is_custom' => $isCustom,
        ];
    }

    /**
     * Return effective policies for all 4 tiers of a given module (or global defaults if $module === null).
     *
     * @return array<string, array{daily_limit: int, cooldown_seconds: int, cooldown_label: string, is_custom: bool}>
     */
    public function getModulePolicies(?string $module = null): array
    {
        $matrix = $this->getMatrix();
        $out = [];

        foreach (array_keys(self::TIERS) as $tier) {
            if ($module === null) {
                $row = $matrix['global'][$tier] ?? self::defaultGlobalMatrix()[$tier];
                $limit = max(0, (int) ($row['daily_limit'] ?? 0));
                $cooldown = max(0, (int) ($row['cooldown_seconds'] ?? 0));
                $out[$tier] = [
                    'daily_limit' => $limit,
                    'cooldown_seconds' => $cooldown,
                    'cooldown_label' => self::formatCooldownLabel($limit, $cooldown),
                    'is_custom' => false,
                ];
            } else {
                $out[$tier] = $this->getPolicy($module, $tier);
            }
        }

        return $out;
    }

    /**
     * Human-readable Vietnamese badge text for Pricing table & tool landing pages.
     * Guarantees 100% synchronization between Admin configuration and all public views.
     */
    public function formatTierSummary(string $planSlug, ?string $module = null): string
    {
        $policy = $module === null
            ? ($this->getModulePolicies(null)[$planSlug] ?? ['daily_limit' => 0, 'cooldown_seconds' => 0])
            : $this->getPolicy($module, $planSlug);

        $limit = (int) $policy['daily_limit'];
        $cooldown = (int) $policy['cooldown_seconds'];

        if ($limit <= 0) {
            return 'Chỉ xem cơ bản';
        }

        if ($planSlug === 'premium' && $limit === 1) {
            return '1 lượt luận AI';
        }

        $base = "{$limit} lượt AI/ngày";
        if ($cooldown > 0) {
            $mins = (int) ceil($cooldown / 60);
            $base .= " ({$mins} phút/lần)";
        }

        return $base;
    }

    /**
     * Human-readable cooldown label for API/UI responses.
     */
    public static function formatCooldownLabel(int $dailyLimit, int $cooldownSeconds): string
    {
        if ($dailyLimit <= 0) {
            return 'chỉ xem cơ bản';
        }

        if ($cooldownSeconds <= 0) {
            return 'luận liên tục';
        }

        if ($cooldownSeconds % 60 === 0) {
            $mins = (int) ($cooldownSeconds / 60);

            return "{$mins} phút/lần";
        }

        return "{$cooldownSeconds} giây/lần";
    }

    /**
     * Persist updated Global + Per-Module AI Quota configuration, sync Palmistry settings,
     * clear all caches, and write an audit log entry.
     *
     * @param  array<string, mixed>  $globalInput
     * @param  array<string, mixed>  $modulesInput
     */
    public function saveMatrix(array $globalInput, array $modulesInput, ?int $actorId = null): array
    {
        $normalized = $this->normalizeMatrix([
            'global' => $globalInput,
            'modules' => $modulesInput,
        ]);

        PlatformSetting::query()->updateOrCreate(
            [
                'group' => self::SETTING_GROUP,
                'key' => self::SETTING_KEY_CONFIG,
            ],
            [
                'value' => json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}',
                'is_secret' => false,
                'label' => 'Ma trận Hạn mức & Giãn cách Luận giải AI (Chung & Từng công cụ)',
                'description' => 'Cấu hình nguồn chân lý duy nhất cho hạn mức lượt luận AI của 4 gói Free/Premium/Plus/Pro.',
                'updated_by' => $actorId,
            ]
        );

        self::forgetCache();

        // Sync Palmistry settings table so /admin/palmistry stays 100% consistent
        $this->syncPalmistrySettings($actorId);

        try {
            if (class_exists(AuditLogger::class)) {
                AuditLogger::log(
                    'ai_quotas.updated',
                    'PlatformSetting',
                    null,
                    'Cập nhật cấu hình hạn mức luận giải AI toàn hệ thống',
                    ['global' => $normalized['global']]
                );
            }
        } catch (Throwable) {
            // Non-blocking audit
        }

        return $normalized;
    }

    /**
     * Reset all settings or a single module back to defaults.
     */
    public function resetModuleToGlobal(string $module, ?int $actorId = null): array
    {
        $matrix = $this->getMatrix();
        if (isset($matrix['modules'][$module])) {
            $matrix['modules'][$module]['use_global'] = true;
            $matrix['modules'][$module]['tiers'] = $matrix['global'];
        }

        return $this->saveMatrix($matrix['global'], $matrix['modules'], $actorId);
    }

    public static function forgetCache(?int $userId = null): void
    {
        self::$memoized = null;
        self::$memoizedGlobalResets = null;
        Cache::forget(self::CACHE_KEY);
        Cache::forget(self::CACHE_KEY_GLOBAL_RESETS);

        if ($userId !== null) {
            unset(self::$memoizedUserResets[$userId]);
            Cache::forget("mayhen_ai_quota_user_resets_v1_{$userId}");
        } else {
            self::$memoizedUserResets = [];
        }
    }

    /**
     * Return the latest applicable reset cutoff timestamp (UTC Carbon) for a given module & user,
     * combining global-all, global-module, user-all, and user-module reset markers.
     * Note: Quota reset NEVER unlocks a locked account and NEVER deletes user history.
     */
    public function getUsageResetCutoff(string $module, int $userId): ?Carbon
    {
        $globalResets = $this->getGlobalUsageResets();
        $userResets = $this->getUserUsageResets($userId);

        $candidates = array_filter([
            $globalResets['all'] ?? null,
            $globalResets[$module] ?? null,
            $userResets['all'] ?? null,
            $userResets[$module] ?? null,
        ], static fn ($v): bool => is_string($v) && $v !== '');

        if ($candidates === []) {
            return null;
        }

        $appTz = (string) config('app.timezone', 'UTC');
        $latest = null;
        foreach ($candidates as $iso) {
            try {
                $dt = Carbon::parse($iso)->setTimezone($appTz);
                if ($latest === null || $dt->greaterThan($latest)) {
                    $latest = $dt;
                }
            } catch (Throwable) {
                continue;
            }
        }

        return $latest;
    }

    /**
     * Reset AI usage quota & cooldown for ALL accounts (without unlocking any locked accounts or deleting history).
     *
     * @return array<string, string>
     */
    public function resetUsageForAll(string $scope = 'all', ?int $actorId = null): array
    {
        $normalizedScope = ($scope === 'all' || array_key_exists($scope, self::MODULES)) ? $scope : 'all';
        $resets = $this->getGlobalUsageResets();
        $resets[$normalizedScope] = now()->toIso8601String();

        PlatformSetting::query()->updateOrCreate(
            [
                'group' => self::SETTING_GROUP,
                'key' => self::SETTING_KEY_GLOBAL_RESETS,
            ],
            [
                'value' => json_encode($resets, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}',
                'is_secret' => false,
                'label' => 'Mốc Reset Lượt Dùng AI Toàn Hệ Thống',
                'description' => 'Chỉ đặt lại lượt sử dụng AI & cooldown cho tất cả tài khoản; không mở khóa tài khoản bị khóa.',
                'updated_by' => $actorId,
            ]
        );

        self::forgetCache();

        try {
            if (class_exists(AuditLogger::class)) {
                AuditLogger::log(
                    'ai_quotas.reset_all_usage',
                    'PlatformSetting',
                    null,
                    "Reset lượt luận AI toàn hệ thống (phạm vi: {$normalizedScope})",
                    ['scope' => $normalizedScope]
                );
            }
        } catch (Throwable) {
            // Non-blocking audit
        }

        return $resets;
    }

    /**
     * Reset AI usage quota & cooldown for ONE specific user (strictly separate from account lock/unlock).
     *
     * @return array<string, string>
     */
    public function resetUsageForUser(User $user, string $scope = 'all', ?int $actorId = null): array
    {
        $normalizedScope = ($scope === 'all' || array_key_exists($scope, self::MODULES)) ? $scope : 'all';
        $resets = $this->getUserUsageResets($user->id);
        $resets[$normalizedScope] = now()->toIso8601String();

        PlatformSetting::query()->updateOrCreate(
            [
                'group' => self::SETTING_GROUP,
                'key' => "user_usage_reset_{$user->id}",
            ],
            [
                'value' => json_encode($resets, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}',
                'is_secret' => false,
                'label' => "Mốc Reset Lượt Dùng AI — User #{$user->id}",
                'description' => 'Đặt lại lượt luận AI & cooldown riêng cho tài khoản này; không thay đổi trạng thái khóa tài khoản.',
                'updated_by' => $actorId,
            ]
        );

        // Clear daily/cooldown caches used by Bazi & Marriage modules for this specific user
        $todayKey = now('Asia/Ho_Chi_Minh')->format('Y-m-d');
        if ($normalizedScope === 'all' || $normalizedScope === 'bazi') {
            Cache::forget("bazi_daily_used_{$user->id}_{$todayKey}");
            Cache::forget("bazi_last_cast_{$user->id}");
        }
        if ($normalizedScope === 'all' || $normalizedScope === 'marriage') {
            Cache::forget("marriage_daily_used_{$user->id}_{$todayKey}");
            Cache::forget("marriage_last_cast_{$user->id}");
        }
        if (($normalizedScope === 'all' || $normalizedScope === 'palmistry') && Schema::hasTable('palmistry_quota_reservations')) {
            PalmistryQuotaReservation::query()
                ->where('user_id', $user->id)
                ->where('reservation_status', 'RESERVED')
                ->where('reserved_at', '<=', now()->subMinutes(2))
                ->update([
                    'reservation_status' => 'RELEASED',
                    'released_at' => now(),
                ]);
        }

        self::forgetCache($user->id);

        try {
            if (class_exists(AuditLogger::class)) {
                AuditLogger::log(
                    'ai_quotas.reset_user_usage',
                    'User',
                    $user->id,
                    "Reset lượt luận AI cho tài khoản {$user->email} (phạm vi: {$normalizedScope})",
                    ['user_id' => $user->id, 'scope' => $normalizedScope]
                );
            }
        } catch (Throwable) {
            // Non-blocking audit
        }

        return $resets;
    }

    /**
     * @return array<string, string>
     */
    public function getGlobalUsageResets(): array
    {
        if (self::$memoizedGlobalResets !== null) {
            return self::$memoizedGlobalResets;
        }

        $loaded = Cache::remember(self::CACHE_KEY_GLOBAL_RESETS, 300, function (): array {
            try {
                if (! Schema::hasTable('platform_settings')) {
                    return [];
                }
                $row = PlatformSetting::query()
                    ->where('group', self::SETTING_GROUP)
                    ->where('key', self::SETTING_KEY_GLOBAL_RESETS)
                    ->first();
                if ($row && is_string($row->value) && $row->value !== '') {
                    $decoded = json_decode($row->value, true);
                    if (is_array($decoded)) {
                        return array_filter($decoded, static fn ($v): bool => is_string($v));
                    }
                }
            } catch (Throwable) {
                return [];
            }

            return [];
        });

        self::$memoizedGlobalResets = $loaded;

        return $loaded;
    }

    /**
     * @return array<string, string>
     */
    public function getUserUsageResets(int $userId): array
    {
        if (isset(self::$memoizedUserResets[$userId])) {
            return self::$memoizedUserResets[$userId];
        }

        $loaded = Cache::remember("mayhen_ai_quota_user_resets_v1_{$userId}", 300, function () use ($userId): array {
            try {
                if (! Schema::hasTable('platform_settings')) {
                    return [];
                }
                $row = PlatformSetting::query()
                    ->where('group', self::SETTING_GROUP)
                    ->where('key', "user_usage_reset_{$userId}")
                    ->first();
                if ($row && is_string($row->value) && $row->value !== '') {
                    $decoded = json_decode($row->value, true);
                    if (is_array($decoded)) {
                        return array_filter($decoded, static fn ($v): bool => is_string($v));
                    }
                }
            } catch (Throwable) {
                return [];
            }

            return [];
        });

        self::$memoizedUserResets[$userId] = $loaded;

        return $loaded;
    }

    protected function syncPalmistrySettings(?int $actorId = null): void
    {
        try {
            if (! Schema::hasTable('palmistry_settings')) {
                return;
            }
            $policies = $this->getModulePolicies('palmistry');
            $pairs = [
                ['free_access_enabled', $policies['free']['daily_limit'] > 0 ? '1' : '0', 'boolean'],
                ['premium_period_limit', (string) $policies['premium']['daily_limit'], 'integer'],
                ['plus_daily_limit', (string) $policies['plus']['daily_limit'], 'integer'],
                ['plus_cooldown_seconds', (string) $policies['plus']['cooldown_seconds'], 'integer'],
                ['pro_daily_limit', (string) $policies['pro']['daily_limit'], 'integer'],
                ['pro_cooldown_seconds', (string) $policies['pro']['cooldown_seconds'], 'integer'],
            ];

            foreach ($pairs as [$key, $val, $type]) {
                PalmistrySetting::query()->updateOrCreate(
                    ['setting_key' => $key],
                    [
                        'setting_value' => $val,
                        'value_type' => $type,
                        'updated_by' => $actorId,
                    ]
                );
            }

            app(PalmistrySettingsService::class)->forgetCache();
        } catch (Throwable) {
            // Non-blocking if palmistry_settings table not migrated in isolated tests
        }
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array{
     *   global: array<string, array{daily_limit: int, cooldown_seconds: int}>,
     *   modules: array<string, array{use_global: bool, tiers: array<string, array{daily_limit: int, cooldown_seconds: int}>}>
     * }
     */
    protected function normalizeMatrix(array $raw): array
    {
        $defaults = self::defaultGlobalMatrix();
        $rawGlobal = is_array($raw['global'] ?? null) ? $raw['global'] : [];
        $global = [];

        foreach (array_keys(self::TIERS) as $tier) {
            $row = is_array($rawGlobal[$tier] ?? null) ? $rawGlobal[$tier] : [];
            $global[$tier] = [
                'daily_limit' => $this->clampInt($row['daily_limit'] ?? $defaults[$tier]['daily_limit'], 0, 500),
                'cooldown_seconds' => $this->clampInt($row['cooldown_seconds'] ?? $defaults[$tier]['cooldown_seconds'], 0, 86400),
            ];
        }

        $rawModules = is_array($raw['modules'] ?? null) ? $raw['modules'] : [];
        $modules = [];

        foreach (array_keys(self::MODULES) as $modKey) {
            $mRow = is_array($rawModules[$modKey] ?? null) ? $rawModules[$modKey] : [];
            $useGlobal = array_key_exists('use_global', $mRow) ? (bool) $mRow['use_global'] : true;
            $rawTiers = is_array($mRow['tiers'] ?? null) ? $mRow['tiers'] : [];
            $tiers = [];

            foreach (array_keys(self::TIERS) as $tier) {
                $tRow = is_array($rawTiers[$tier] ?? null) ? $rawTiers[$tier] : [];
                $tiers[$tier] = [
                    'daily_limit' => $this->clampInt($tRow['daily_limit'] ?? $global[$tier]['daily_limit'], 0, 500),
                    'cooldown_seconds' => $this->clampInt($tRow['cooldown_seconds'] ?? $global[$tier]['cooldown_seconds'], 0, 86400),
                ];
            }

            $modules[$modKey] = [
                'use_global' => $useGlobal,
                'tiers' => $tiers,
            ];
        }

        return [
            'global' => $global,
            'modules' => $modules,
        ];
    }

    protected function clampInt(mixed $value, int $min, int $max): int
    {
        $int = is_numeric($value) ? (int) $value : $min;

        return max($min, min($max, $int));
    }
}
