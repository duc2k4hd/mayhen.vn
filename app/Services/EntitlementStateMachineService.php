<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\Order;
use App\Models\Plan;
use App\Models\PlatformSetting;
use Illuminate\Support\Facades\Cache;

class EntitlementStateMachineService
{
    /**
     * Danh mục các trạng thái vòng đời gói cước bất biến.
     */
    public const STATE_TRIAL = 'trial';

    public const STATE_ACTIVE = 'active';

    public const STATE_GRACE_PERIOD = 'grace_period';

    public const STATE_EXPIRED = 'expired';

    public const STATE_REFUNDED = 'refunded';

    /**
     * Ma trận quyền lợi theo gói dịch vụ (Entitlement Matrix).
     */
    public const ENTITLEMENT_CATALOG = [
        'remove_branding' => [
            'label' => 'Bỏ Nhãn Hiệu Mây Hẹn (Zero Branding)',
            'description' => 'Ẩn hoàn toàn logo và chân trang bản quyền mayhen.vn.',
            'plans' => ['pro'],
        ],
        'custom_domain' => [
            'label' => 'Tên Miền Riêng Độc Bản (Custom Domain)',
            'description' => 'Gắn kết tên miền website cưới riêng (ví dụ: minhtuanthuhawedding.vn).',
            'plans' => ['pro'],
        ],
        'multi_family_invitations' => [
            'label' => 'Nhân Bản Thiệp Nhà Trai / Nhà Gái',
            'description' => 'Tách riêng thiệp mời Lễ Vu Quy và Lễ Thành Hôn độc lập.',
            'plans' => ['pro'],
        ],
        'live_guest_photo_drop' => [
            'label' => 'Khách Tải Ảnh Bàn Tiệc (Live Photo Drop)',
            'description' => 'Quan khách quét QR tại bàn tiệc tải ảnh tự nhiên lên album trực tiếp.',
            'plans' => ['plus', 'premium', 'pro'],
        ],
        'background_music' => [
            'label' => 'Nhạc Nền MP3 Du Dương',
            'description' => 'Tùy chọn tải nhạc nền tự động phát sau khi khách chạm mở thiệp.',
            'plans' => ['plus', 'premium', 'pro'],
        ],
        'unlimited_rsvps' => [
            'label' => 'Xác Nhận Tham Dự RSVP Không Giới Hạn',
            'description' => 'Thu thập phản hồi quan khách không giới hạn số lượng.',
            'plans' => ['plus', 'premium', 'pro'],
        ],
        'export_excel_crm' => [
            'label' => 'Xuất Danh Bạ & Sổ Kế Toán Ra Excel',
            'description' => 'Tải file CSV/Excel UTF-8 BOM danh bạ và tiền mừng cưới.',
            'plans' => ['plus', 'premium', 'pro'],
        ],
        'extended_storage' => [
            'label' => 'Lưu Trữ Kỷ Niệm Dài Hạn (6 tháng - 2 năm)',
            'description' => 'Bảo toàn vĩnh viễn hình ảnh và lời chúc của đôi uyên ương.',
            'plans' => ['plus', 'premium', 'pro'],
        ],
    ];

    /**
     * Xác định trạng thái vòng đời đăng ký hiện tại của thiệp cưới (State Machine).
     */
    public static function getSubscriptionState(Invitation $invitation): string
    {
        // 1. Kiểm tra đơn hàng hoàn tiền gần nhất
        $latestOrder = $invitation->orders()->latest('id')->first();
        if ($latestOrder && $latestOrder->status === 'refunded') {
            return self::STATE_REFUNDED;
        }

        // 2. Nếu chưa từng thanh toán đơn hàng nào (hoặc chỉ có đơn pending)
        $paidOrderExists = $invitation->orders()->where('status', 'paid')->exists();
        if (! $paidOrderExists) {
            // Nếu thiệp có ngày hết hạn và đã qua ngày hết hạn dùng thử
            if ($invitation->expires_at && $invitation->expires_at->isPast()) {
                return self::STATE_EXPIRED;
            }

            return self::STATE_TRIAL;
        }

        // 3. Đã có đơn hàng trả phí: kiểm tra ngày hết hạn
        if ($invitation->expires_at === null || $invitation->expires_at->isFuture()) {
            return self::STATE_ACTIVE;
        }

        // 4. Nếu đã quá hạn expires_at: kiểm tra thời gian ân hạn (Grace Period 7 ngày)
        $daysPastExpiry = $invitation->expires_at->diffInDays(now(), false);
        if ($daysPastExpiry <= 7) {
            return self::STATE_GRACE_PERIOD;
        }

        return self::STATE_EXPIRED;
    }

    /**
     * Lấy gói cước có hiệu lực hiện tại của thiệp cưới.
     */
    public static function getActivePlan(Invitation $invitation): Plan
    {
        $paidOrder = $invitation->orders()
            ->where('status', 'paid')
            ->with('plan')
            ->latest('paid_at')
            ->first();

        if ($paidOrder && $paidOrder->plan) {
            return $paidOrder->plan;
        }

        // Fallback về gói Free mặc định
        return Plan::where('slug', 'free')->first() ?? new Plan([
            'slug' => 'free',
            'name' => 'Trải Nghiệm (Free)',
            'price' => 0,
            'duration_days' => 90,
            'max_invitations' => 1,
            'features' => ['Tạo tối đa 1 thiệp cưới cơ bản (lưu trữ 3 tháng)'],
            'is_active' => true,
        ]);
    }

    /**
     * Kiểm tra một quyền lợi tính năng cụ thể có được cấp hay không.
     */
    public static function canAccessFeature(Invitation $invitation, string $featureKey): bool
    {
        // 1. Kiểm tra quyền ngoại lệ (Admin Entitlement Override) nếu có
        $customConfig = is_array($invitation->custom_config)
            ? $invitation->custom_config
            : (json_decode((string) $invitation->custom_config, true) ?? []);

        $overrides = $customConfig['entitlement_overrides'] ?? [];
        if (array_key_exists($featureKey, $overrides) && $overrides[$featureKey] !== null) {
            return (bool) $overrides[$featureKey];
        }

        $state = self::getSubscriptionState($invitation);

        // Khi thiệp đã hoàn tiền hoặc hết hạn quá 7 ngày -> Khóa toàn bộ quyền lợi cao cấp
        if ($state === self::STATE_REFUNDED || $state === self::STATE_EXPIRED) {
            return false;
        }

        // Quyền nào có trong bảng tính năng thì theo đúng bảng đó, không theo danh sách gói cứng bên dưới.
        foreach (config('plan_features.features') as $key => $feature) {
            if (($feature['override'] ?? null) === $featureKey) {
                return app(FeatureAccess::class)->allows($invitation->wedding?->user, $key, $invitation);
            }
        }

        // Gói Plus/Pro mua ở cấp tài khoản hoặc nâng cấp cũng tính, không chỉ đơn gắn thẳng vào thiệp.
        $effective = app(PlanAccessService::class)->getEffectivePlanSlug($invitation->wedding?->user, $invitation);
        $planSlug = in_array($effective, ['plus', 'pro'], true) ? $effective : self::getActivePlan($invitation)->slug;

        // Chuẩn hóa alias gói plus/premium
        if ($planSlug === 'premium') {
            $planSlug = 'plus';
        }

        $entitlement = self::ENTITLEMENT_CATALOG[$featureKey] ?? null;
        if (! $entitlement) {
            return false;
        }

        return in_array($planSlug, $entitlement['plans'], true);
    }

    /**
     * Lấy danh mục toàn bộ quyền lợi kèm cờ trạng thái cấp phát thực tế và thông tin can thiệp.
     *
     * @return array<string, array{label: string, description: string, plans: array<string>, is_granted: bool, is_overridden: bool, override_reason: ?string, override_at: ?string}>
     */
    public static function getGrantedEntitlements(Invitation $invitation): array
    {
        $customConfig = is_array($invitation->custom_config)
            ? $invitation->custom_config
            : (json_decode((string) $invitation->custom_config, true) ?? []);

        $overrides = $customConfig['entitlement_overrides'] ?? [];
        $overrideMeta = $customConfig['entitlement_override_meta'] ?? [];

        $result = [];
        foreach (self::ENTITLEMENT_CATALOG as $key => $meta) {
            $isOverridden = array_key_exists($key, $overrides) && $overrides[$key] !== null;
            $metaData = $overrideMeta[$key] ?? [];

            $result[$key] = [
                'label' => PlatformSetting::replaceBrandName($meta['label']),
                'description' => $meta['description'],
                'plans' => self::plansForEntitlement($key),
                'is_granted' => self::canAccessFeature($invitation, $key),
                'is_overridden' => $isOverridden,
                'override_reason' => $metaData['reason'] ?? null,
                'override_at' => $metaData['updated_at'] ?? null,
            ];
        }

        return $result;
    }

    /**
     * Các gói có quyền lợi này: quyền nằm trong bảng tính năng thì theo bảng, còn lại theo danh mục cứng.
     *
     * @return list<string>
     */
    private static function plansForEntitlement(string $featureKey): array
    {
        foreach (config('plan_features.features') as $key => $feature) {
            if (($feature['override'] ?? null) === $featureKey) {
                $access = app(FeatureAccess::class);

                return array_values(array_filter(
                    array_keys(PlanAccessService::TIER_RANK),
                    fn (string $tier): bool => $access->tierAllows($key, $tier),
                ));
            }
        }

        return self::ENTITLEMENT_CATALOG[$featureKey]['plans'];
    }

    /**
     * Admin can thiệp cấp quyền hoặc thu hồi quyền lợi ngoại lệ (Admin Override).
     */
    public static function setOverride(Invitation $invitation, string $featureKey, ?bool $grant, string $reason, int $adminUserId): void
    {
        $customConfig = is_array($invitation->custom_config)
            ? $invitation->custom_config
            : (json_decode((string) $invitation->custom_config, true) ?? []);

        if (! isset($customConfig['entitlement_overrides'])) {
            $customConfig['entitlement_overrides'] = [];
        }
        if (! isset($customConfig['entitlement_override_meta'])) {
            $customConfig['entitlement_override_meta'] = [];
        }

        if ($grant === null) {
            unset($customConfig['entitlement_overrides'][$featureKey]);
            unset($customConfig['entitlement_override_meta'][$featureKey]);
        } else {
            $customConfig['entitlement_overrides'][$featureKey] = $grant;
            $customConfig['entitlement_override_meta'][$featureKey] = [
                'granted' => $grant,
                'reason' => $reason,
                'admin_id' => $adminUserId,
                'updated_at' => now()->toIso8601String(),
            ];
        }

        $invitation->update(['custom_config' => $customConfig]);
        Cache::forget("invitation_{$invitation->slug}");
    }

    /**
     * Áp dụng chuyển trạng thái khi đơn hàng thanh toán thành công (State Transition: -> Active).
     * Gói Plus gia hạn đúng 6 tháng, Gói Pro gia hạn đúng 1 năm (nối tiếp nếu đang còn hạn).
     */
    public static function applyPaidOrder(Invitation $invitation, Order $order): void
    {
        $plan = $order->plan;
        $planSlug = $plan ? strtolower(trim((string) $plan->slug)) : '';

        $baseDate = ($invitation->expires_at && $invitation->expires_at->isFuture())
            ? $invitation->expires_at->copy()
            : now();

        if ($planSlug === 'plus') {
            $newExpiry = $baseDate->addMonths(6);
        } elseif ($planSlug === 'pro') {
            $newExpiry = $baseDate->addYear();
        } else {
            $durationDays = $plan ? (int) $plan->duration_days : 180;
            $newExpiry = $baseDate->addDays($durationDays);
        }

        $invitation->update([
            'expires_at' => $newExpiry,
            'purge_queued_at' => null,
        ]);

        Cache::forget("invitation_{$invitation->slug}");
    }

    /**
     * Áp dụng chuyển trạng thái khi đơn hàng bị hoàn tiền (State Transition: -> Refunded).
     */
    public static function applyRefundedOrder(Invitation $invitation, Order $order): void
    {
        $invitation->update([
            'expires_at' => now(),
        ]);

        Cache::forget("invitation_{$invitation->slug}");
    }

    /**
     * Nhãn hiển thị trạng thái tiếng Việt chuẩn Quiet Luxury.
     */
    public static function getStateLabel(string $state): string
    {
        return match ($state) {
            self::STATE_ACTIVE => '● Đang Hoạt Động (Active)',
            self::STATE_TRIAL => '⚙ Dùng Thử Trải Nghiệm (Trial)',
            self::STATE_GRACE_PERIOD => '⚠ Ân Hạn Gia Hạn (Grace Period)',
            self::STATE_EXPIRED => '✕ Đã Hết Hạn (Expired)',
            self::STATE_REFUNDED => '↺ Đã Hoàn Tiền (Refunded)',
            default => 'Không Xác Định',
        };
    }
}
