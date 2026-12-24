<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\User;

/**
 * Nơi duy nhất quyết định một tính năng mở cho gói nào.
 * Gói cao luôn gồm mọi quyền của gói thấp: mỗi tính năng chỉ lưu "gói tối thiểu".
 */
class FeatureAccess
{
    private const SETTING_KEY = 'plan_feature_tiers';

    public function __construct(private readonly PlanAccessService $planAccess) {}

    /**
     * @return array<string, string> feature => gói tối thiểu đang áp dụng
     */
    public function tiers(): array
    {
        $saved = json_decode((string) PlatformSetting::getValue(PlatformSetting::GROUP_FEATURES, self::SETTING_KEY, ''), true);
        $saved = is_array($saved) ? $saved : [];

        $tiers = [];
        foreach (config('plan_features.features') as $key => $feature) {
            $tier = $saved[$key] ?? null;
            $tiers[$key] = is_string($tier) && isset(PlanAccessService::TIER_RANK[$tier]) ? $tier : $feature['tier'];
        }

        return $tiers;
    }

    public function minTier(string $key): string
    {
        // Khóa lạ coi như cao nhất để không vô tình mở miễn phí.
        return $this->tiers()[$key] ?? 'pro';
    }

    public function tierAllows(string $key, string $tier): bool
    {
        return PlanAccessService::TIER_RANK[$this->planAccess->normalizeTier($tier)] >= PlanAccessService::TIER_RANK[$this->minTier($key)];
    }

    /**
     * Thứ tự ưu tiên: admin → quyền admin cấp/thu hồi riêng cho thiệp → gói đang hiệu lực.
     */
    public function allows(?User $user, string $key, ?Invitation $invitation = null): bool
    {
        if ($user?->isAdmin()) {
            return true;
        }

        $overrideKey = config("plan_features.features.{$key}.override");
        if ($invitation && $overrideKey) {
            $override = $invitation->custom_config['entitlement_overrides'][$overrideKey] ?? null;
            if ($override !== null) {
                return (bool) $override;
            }
        }

        return $this->planAccess->hasPlanAtLeast($user, $this->minTier($key), $invitation);
    }

    public function featureForAction(string $controller, string $method): ?string
    {
        foreach (config('plan_features.features') as $key => $feature) {
            $rule = $feature['controllers'][$controller] ?? null;
            if ($rule === null
                || (isset($rule['only']) && ! in_array($method, $rule['only'], true))
                || in_array($method, $rule['except'] ?? [], true)) {
                continue;
            }

            return $key;
        }

        return null;
    }

    /**
     * @param  array<string, string>  $tiers  feature => gói tối thiểu; khóa vắng mặt giữ nguyên
     */
    public function save(array $tiers, ?int $userId = null): void
    {
        $next = $this->tiers();
        foreach ($tiers as $key => $tier) {
            if (isset($next[$key], PlanAccessService::TIER_RANK[$tier])) {
                $next[$key] = $tier;
            }
        }

        PlatformSetting::setValue(PlatformSetting::GROUP_FEATURES, self::SETTING_KEY, json_encode($next), $userId);

        // Làm mới cache và mốc "Last-Modified" của /bang-gia để khách không thấy bảng cũ.
        Plan::query()->get()->each->touch();
    }

    /**
     * Tính năng admin đã hạ xuống đúng gói này so với mặc định (để ghi thêm vào thẻ giá).
     *
     * @return list<string>
     */
    public function extraLabelsFor(string $planSlug): array
    {
        $labels = [];
        foreach ($this->tiers() as $key => $tier) {
            $default = config("plan_features.features.{$key}.tier");
            if ($tier === $planSlug && PlanAccessService::TIER_RANK[$tier] < PlanAccessService::TIER_RANK[$default]) {
                $labels[] = config("plan_features.features.{$key}.label");
            }
        }

        return $labels;
    }
}
