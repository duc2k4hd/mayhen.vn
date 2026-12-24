<?php

namespace App\Services;

use App\Models\EventInvitation;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Plan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlanAccessService
{
    /**
     * Bậc phân quyền gói cước chuẩn hóa của Mây Hẹn.
     *
     * @var array<string, int>
     */
    public const TIER_RANK = [
        'free' => 0,
        'premium' => 1,
        'plus' => 2,
        'pro' => 3,
    ];

    /**
     * Quy chuẩn bất biến cho 4 gói dịch vụ (Single Source of Truth):
     * - Free (khách vãng lai): tối đa 1 thiệp, link tồn tại 3 tháng (90 ngày)
     * - Premium (mặc định khi đăng ký/đăng nhập): tối đa 3 thiệp, link tồn tại 3 tháng (90 ngày)
     * - Plus (trả phí): đăng ký & gia hạn 6 tháng/lần, tối đa 10 thiệp, mỗi thiệp tồn tại đủ 6 tháng từ lúc tạo
     * - Pro (trả phí): đăng ký & gia hạn 1 năm/lần, tối đa 30 thiệp, mỗi thiệp tồn tại đủ 1 năm từ lúc tạo
     *
     * @var array<string, array{max_invitations: int, duration_months: int, duration_days: int, is_paid: bool}>
     */
    public const PLAN_RULES = [
        'free' => [
            'max_invitations' => 1,
            'duration_months' => 3,
            'duration_days' => 90,
            'is_paid' => false,
        ],
        'premium' => [
            'max_invitations' => 3,
            'duration_months' => 3,
            'duration_days' => 90,
            'is_paid' => false,
        ],
        'plus' => [
            'max_invitations' => 10,
            'duration_months' => 6,
            'duration_days' => 180,
            'is_paid' => true,
        ],
        'pro' => [
            'max_invitations' => 30,
            'duration_months' => 12,
            'duration_days' => 365,
            'is_paid' => true,
        ],
    ];

    /**
     * Quy chuẩn hạn mức xuất bản Thiệp Sự Kiện (/thiep-su-kien -> /loi-moi/{slug}),
     * tách biệt hoàn toàn với hạn mức Thiệp Cưới (PLAN_RULES):
     * - Free / chưa đăng nhập: chỉ tạo thử trong Studio, KHÔNG xuất được link (max_total = 0).
     * - Premium (tài khoản thường): tối đa 1 thiệp sự kiện đã xuất bản.
     * - Plus (gói 6 tháng còn hạn): tối đa 10 thiệp sự kiện đã xuất bản.
     * - Pro (gói 1 năm còn hạn): không giới hạn tổng số thiệp cho đến khi hết hạn, tối đa 5 thiệp mới/ngày.
     *
     * @var array<string, array{can_publish: bool, max_total: ?int, max_per_day: ?int}>
     */
    public const EVENT_INVITATION_RULES = [
        'free' => [
            'can_publish' => false,
            'max_total' => 0,
            'max_per_day' => 0,
        ],
        'premium' => [
            'can_publish' => true,
            'max_total' => 1,
            'max_per_day' => null,
        ],
        'plus' => [
            'can_publish' => true,
            'max_total' => 10,
            'max_per_day' => null,
        ],
        'pro' => [
            'can_publish' => true,
            'max_total' => null,
            'max_per_day' => 5,
        ],
    ];

    /**
     * Các khóa hệ thống nhạy cảm trong custom_config tuyệt đối không cho client tự ghi đè.
     *
     * @var array<int, string>
     */
    public const PROTECTED_CUSTOM_CONFIG_KEYS = [
        'is_locked',
        'lock_reason',
        'locked_at',
        'entitlement_overrides',
        'entitlement_override_meta',
        'admin_notes',
        'presentation_token',
        'first_presented_at',
        'created_mail_sent_at',
        '_archived_for_admin',
        'archive_reason',
        'purged_at',
        // Ảnh chụp/khôi phục do server tạo: client chèn vào là chiếm được quyền lợi qua nút khôi phục.
        '_previous_published_snapshot',
        '_published_snapshot',
        'publish_history',
        'tier',
        // Dữ liệu của tính năng theo gói: chỉ trang riêng của tính năng (đã khóa theo gói) được ghi.
        'anniversary',
        'broadcast',
        'companion_card',
        'family_portal',
        'i18n',
        'memory_vault',
        'persona_messages',
        'projection_wall',
        'rsvp_closed_notice',
        'rsvp_deadline',
        'rsvp_enforcement',
        'rsvp_lock_after_deadline',
        'signature_archive',
        'smart_groups',
        'table_finder',
        'wax_seal',
        'welcome_kiosk',
    ];

    /**
     * Chuẩn hóa mã tier về một trong 4 mức chuẩn (free, premium, plus, pro).
     */
    public function normalizeTier(?string $tier): string
    {
        $normalized = strtolower(trim((string) $tier));

        return array_key_exists($normalized, self::TIER_RANK) ? $normalized : 'free';
    }

    /**
     * Lấy cấu hình quy chuẩn của một gói dịch vụ.
     *
     * @return array{max_invitations: int, duration_months: int, duration_days: int, is_paid: bool}
     */
    public function getPlanRule(string $tier): array
    {
        $normalized = $this->normalizeTier($tier);

        return self::PLAN_RULES[$normalized];
    }

    /**
     * Kiểm tra tài khoản có phải khách vãng lai (chưa đăng nhập hoặc guest@mayhen.vn) hay không.
     */
    public function isGuestUser(?User $user): bool
    {
        return $user === null || strtolower((string) $user->email) === 'guest@mayhen.vn';
    }

    /**
     * Tính mốc hết hạn của 1 link thiệp khi tạo mới theo đúng thời hạn trọn vẹn của gói:
     * - Free / Premium: +3 tháng
     * - Plus: +6 tháng (kể cả khi gói Plus của tài khoản sắp hết hạn, thiệp vẫn tồn tại đủ 6 tháng)
     * - Pro: +1 năm (kể cả khi gói Pro của tài khoản sắp hết hạn, thiệp vẫn tồn tại đủ 1 năm)
     */
    public function calculateInvitationExpiresAt(string $planSlug, ?Carbon $from = null): Carbon
    {
        $rule = $this->getPlanRule($planSlug);
        $base = $from ? $from->copy() : now();

        return $base->addMonths($rule['duration_months']);
    }

    /**
     * Lấy nhãn hiển thị tiếng Việt của gói cước / hạng mẫu.
     */
    public function getTierLabel(string $tier): string
    {
        return match ($this->normalizeTier($tier)) {
            'free' => 'Gói Miễn Phí (Free)',
            'premium' => 'Gói Thành Viên (Premium)',
            'plus' => 'Gói Plus (6 Tháng)',
            'pro' => 'Gói Pro VIP (1 Năm)',
            default => 'Gói Miễn Phí (Free)',
        };
    }

    /**
     * Xác định thời điểm hết hạn hiệu lực của một đơn hàng đã thanh toán.
     */
    public function getOrderEffectiveExpiry(Order $order): ?Carbon
    {
        if ($order->expires_at !== null) {
            return $order->expires_at->copy();
        }

        $planSlug = $this->normalizeTier($order->plan?->slug ?? 'free');
        $rule = $this->getPlanRule($planSlug);
        $months = $order->period_months ?: $rule['duration_months'];
        $anchor = $order->starts_at ?? $order->paid_at ?? $order->created_at;

        if (! $anchor) {
            return null;
        }

        return $anchor->copy()->addMonths($months);
    }

    /**
     * Lấy danh sách các đơn hàng trả phí (Plus/Pro) đang còn hiệu lực của người dùng.
     *
     * @return Collection<int, Order>
     */
    public function getActivePaidOrders(User $user, ?string $planSlug = null): Collection
    {
        if ($this->isGuestUser($user)) {
            return new Collection;
        }

        $orders = Order::query()
            ->where('user_id', $user->id)
            ->where('status', 'paid')
            ->with('plan')
            ->orderBy('id')
            ->get();

        return $orders->filter(function (Order $order) use ($planSlug): bool {
            $slug = $this->normalizeTier($order->plan?->slug ?? 'free');
            if (! in_array($slug, ['plus', 'pro'], true)) {
                return false;
            }
            if ($planSlug !== null && $slug !== $this->normalizeTier($planSlug)) {
                return false;
            }

            $expiry = $this->getOrderEffectiveExpiry($order);

            return $expiry !== null && $expiry->isFuture();
        })->values();
    }

    /**
     * Đồng bộ ngay lập tức tài khoản có gói Pro/Plus đã hết hạn về lại Gói Thành Viên (Premium).
     * - Tài khoản Admin luôn giữ đặc quyền Pro vĩnh viễn và được bỏ qua tuyệt đối.
     * - Trước khi gỡ gói, luôn đối chiếu lại toàn bộ đơn hàng paid còn hiệu lực để tránh hạ nhầm.
     * - Các thiệp cưới đã tạo trong thời gian còn Plus/Pro vẫn giữ nguyên hạn lưu trữ riêng của thiệp.
     *
     * @return array{changed: bool, previous_plan: string, current_plan: string}
     */
    public function syncExpiredUserPlanIfNeeded(User $user, bool $recordAudit = false): array
    {
        $previousSlug = $this->normalizeTier($user->current_plan_slug ?? 'premium');

        if ($user->isAdmin() || $this->isGuestUser($user)) {
            return [
                'changed' => false,
                'previous_plan' => $user->isAdmin() ? 'pro' : 'free',
                'current_plan' => $user->isAdmin() ? 'pro' : 'free',
            ];
        }

        if (! in_array($previousSlug, ['plus', 'pro'], true)) {
            return [
                'changed' => false,
                'previous_plan' => $previousSlug,
                'current_plan' => $previousSlug,
            ];
        }

        // Nếu cột plan_expires_at trên user vẫn còn hạn tương lai -> giữ nguyên
        if ($user->plan_expires_at !== null && $user->plan_expires_at->isFuture()) {
            return [
                'changed' => false,
                'previous_plan' => $previousSlug,
                'current_plan' => $previousSlug,
            ];
        }

        // Đối chiếu toàn bộ đơn hàng đã thanh toán còn hiệu lực (phòng trường hợp hết Pro nhưng vẫn còn đơn Plus còn hạn)
        $activeOrders = $this->getActivePaidOrders($user);
        $bestOrder = null;
        $bestSlug = 'premium';
        $bestRank = self::TIER_RANK[$bestSlug];
        $bestExpiry = null;

        foreach ($activeOrders as $order) {
            $slug = $this->normalizeTier($order->plan?->slug ?? 'free');
            $expiry = $this->getOrderEffectiveExpiry($order);
            if ($expiry === null || ! $expiry->isFuture()) {
                continue;
            }

            $rank = self::TIER_RANK[$slug] ?? 0;
            if ($rank > $bestRank || ($rank === $bestRank && ($bestExpiry === null || $expiry->gt($bestExpiry)))) {
                $bestSlug = $slug;
                $bestRank = $rank;
                $bestOrder = $order;
                $bestExpiry = $expiry;
            }
        }

        if ($bestOrder !== null && in_array($bestSlug, ['plus', 'pro'], true)) {
            $user->forceFill([
                'current_plan_slug' => $bestSlug,
                'plan_started_at' => $bestOrder->starts_at ?? $bestOrder->paid_at ?? $user->plan_started_at,
                'plan_expires_at' => $bestExpiry,
                'active_plan_order_id' => $bestOrder->id,
            ])->save();

            $changed = $bestSlug !== $previousSlug;
            if ($changed && $recordAudit) {
                AuditLogger::log(
                    'plan_expired_downgrade',
                    'User',
                    $user->id,
                    "Tự động đồng bộ gói tài khoản #{$user->id} ({$user->email}) từ {$previousSlug} xuống {$bestSlug} do gói cũ đã hết hạn.",
                    ['previous_plan' => $previousSlug, 'new_plan' => $bestSlug, 'active_order_id' => $bestOrder->id]
                );
            }

            return [
                'changed' => $changed,
                'previous_plan' => $previousSlug,
                'current_plan' => $bestSlug,
            ];
        }

        // Không còn gói trả phí nào còn hạn -> xóa gói Pro/Plus, đưa tài khoản về Premium mặc định
        $expiredAtIso = $user->plan_expires_at?->toIso8601String();
        $user->forceFill([
            'current_plan_slug' => 'premium',
            'plan_started_at' => null,
            'plan_expires_at' => null,
            'active_plan_order_id' => null,
        ])->save();

        if ($recordAudit) {
            AuditLogger::log(
                'plan_expired_downgrade',
                'User',
                $user->id,
                "Tự động gỡ gói {$previousSlug} đã hết hạn của tài khoản #{$user->id} ({$user->email}), chuyển về Gói Thành Viên (Premium).",
                ['previous_plan' => $previousSlug, 'new_plan' => 'premium', 'expired_at' => $expiredAtIso]
            );
        }

        return [
            'changed' => true,
            'previous_plan' => $previousSlug,
            'current_plan' => 'premium',
        ];
    }

    /**
     * Đồng bộ lại quyền gói cấp tài khoản ngay lập tức khi một đơn hàng Plus/Pro bị hoàn tiền,
     * tránh tình trạng khách đã hoàn tiền nhưng vẫn giữ quyền Pro/Plus tới khi plan_expires_at hết hạn.
     *
     * @return array{changed: bool, previous_plan: string, current_plan: string}
     */
    public function reconcileUserPlanAfterRefund(User $user, Order $refundedOrder): array
    {
        $previousSlug = $this->normalizeTier($user->current_plan_slug ?? 'premium');

        if ($user->isAdmin() || $this->isGuestUser($user)) {
            return [
                'changed' => false,
                'previous_plan' => $user->isAdmin() ? 'pro' : 'free',
                'current_plan' => $user->isAdmin() ? 'pro' : 'free',
            ];
        }

        $activeOrders = $this->getActivePaidOrders($user)
            ->reject(fn (Order $order): bool => (int) $order->id === (int) $refundedOrder->id);

        $bestOrder = null;
        $bestSlug = 'premium';
        $bestRank = self::TIER_RANK[$bestSlug];
        $bestExpiry = null;

        foreach ($activeOrders as $order) {
            $slug = $this->normalizeTier($order->plan?->slug ?? 'free');
            $expiry = $this->getOrderEffectiveExpiry($order);
            if ($expiry === null || ! $expiry->isFuture()) {
                continue;
            }

            $rank = self::TIER_RANK[$slug] ?? 0;
            if ($rank > $bestRank || ($rank === $bestRank && ($bestExpiry === null || $expiry->gt($bestExpiry)))) {
                $bestSlug = $slug;
                $bestRank = $rank;
                $bestOrder = $order;
                $bestExpiry = $expiry;
            }
        }

        if ($bestOrder !== null && in_array($bestSlug, ['plus', 'pro'], true)) {
            $user->forceFill([
                'current_plan_slug' => $bestSlug,
                'plan_started_at' => $bestOrder->starts_at ?? $bestOrder->paid_at ?? $user->plan_started_at,
                'plan_expires_at' => $bestExpiry,
                'active_plan_order_id' => $bestOrder->id,
            ])->save();

            return [
                'changed' => $bestSlug !== $previousSlug,
                'previous_plan' => $previousSlug,
                'current_plan' => $bestSlug,
            ];
        }

        $user->forceFill([
            'current_plan_slug' => 'premium',
            'plan_started_at' => null,
            'plan_expires_at' => null,
            'active_plan_order_id' => null,
        ])->save();

        AuditLogger::log(
            'plan_refund_downgrade',
            'User',
            $user->id,
            "Thu hồi gói {$previousSlug} của tài khoản #{$user->id} sau khi hoàn tiền đơn #{$refundedOrder->order_code}.",
            ['refunded_order_id' => $refundedOrder->id, 'previous_plan' => $previousSlug, 'new_plan' => 'premium']
        );

        return [
            'changed' => $previousSlug !== 'premium',
            'previous_plan' => $previousSlug,
            'current_plan' => 'premium',
        ];
    }

    /**
     * Đóng các đơn hàng pending đã quá hạn phiên thanh toán của một tài khoản (hoặc toàn hệ thống nếu $user = null)
     * để giải phóng khóa tạo đơn mới mà vẫn cho phép Webhook/Admin Check SePay phục hồi nếu tiền vào muộn.
     */
    public function expireStalePendingOrders(?User $user = null, int $fallbackMinutes = 30): int
    {
        $now = now();
        $fallbackCutoff = $now->copy()->subMinutes(max(5, $fallbackMinutes));

        $query = Order::query()
            ->where('status', 'pending')
            ->where(function ($q) use ($now, $fallbackCutoff) {
                $q->where(function ($expQ) use ($now) {
                    $expQ->whereNotNull('checkout_expires_at')
                        ->where('checkout_expires_at', '<=', $now);
                })->orWhere(function ($legacyQ) use ($fallbackCutoff) {
                    $legacyQ->whereNull('checkout_expires_at')
                        ->where('created_at', '<=', $fallbackCutoff);
                });
            });

        if ($user !== null) {
            $query->where('user_id', $user->id);
        }

        $staleIds = $query->pluck('id');
        if ($staleIds->isEmpty()) {
            return 0;
        }

        $expiredCount = 0;
        foreach ($staleIds as $orderId) {
            $updated = DB::transaction(function () use ($orderId, $now): bool {
                $order = Order::whereKey($orderId)->lockForUpdate()->first();
                if (! $order || $order->status !== 'pending') {
                    return false;
                }

                $order->forceFill([
                    'status' => 'cancelled',
                    'last_sepay_check_at' => $order->last_sepay_check_at ?? $now,
                    'last_sepay_check_message' => $order->last_sepay_check_message ?: 'Phiên thanh toán đã tự động hết hạn sau 30 phút chưa nhận được chuyển khoản.',
                ])->save();

                $order->releaseCouponUsageIfNeeded();

                return true;
            });

            if ($updated) {
                $expiredCount++;
            }
        }

        return $expiredCount;
    }

    /**
     * Tìm đơn hàng pending đang còn hiệu lực của người dùng (sau khi tự dọn các đơn pending quá hạn 30 phút).
     */
    public function findActivePendingOrder(User $user): ?Order
    {
        $this->expireStalePendingOrders($user);

        return Order::query()
            ->with('plan')
            ->where('user_id', $user->id)
            ->where('status', 'pending')
            ->latest('id')
            ->first();
    }

    /**
     * Đánh giá điều kiện mua / nâng cấp gói dịch vụ (Single Source of Truth cho Checkout, Pricing & Account):
     * 1. Admin luôn ở gói Pro vĩnh viễn -> KHÔNG cần và KHÔNG được tạo đơn thanh toán.
     * 2. Gói miễn phí (free / premium, price <= 0) -> KHÔNG cần thanh toán.
     * 3. Tài khoản đang có Pro còn hạn -> CHẶN đăng ký mọi gói cho tới khi Pro hết hạn.
     * 4. Tài khoản đang có Plus còn hạn -> CHẶN đăng ký chồng Plus, CHO PHÉP nâng cấp lên Pro.
     * 5. Tài khoản miễn phí / Premium / gói cũ đã hết hạn -> CHO PHÉP nâng cấp lên Plus hoặc Pro.
     * 6. Đang có 1 đơn hàng pending chưa hoàn tất -> CHẶN tạo đơn thanh toán mới (trả kèm thông tin đơn chờ).
     *
     * @return array{
     *     allowed: bool,
     *     code: string,
     *     http_status: int,
     *     message: ?string,
     *     current_plan: string,
     *     current_plan_expires_at: ?Carbon,
     *     target_plan: string,
     *     is_upgrade: bool,
     *     pending_order: ?Order
     * }
     */
    public function evaluatePurchaseEligibility(User $user, Plan $targetPlan, bool $checkPendingOrder = true): array
    {
        // Luôn tự đồng bộ hạ gói nếu gói cũ vừa hết hạn (tránh trễ giữa các chu kỳ Cron)
        $this->syncExpiredUserPlanIfNeeded($user);

        $targetSlug = strtolower(trim((string) $targetPlan->slug));
        $currentPlan = $this->getAccountActivePlanSlug($user);
        $currentExpiry = $this->getAccountPlanExpiresAt($user);

        // 1. Admin luôn là Pro vĩnh viễn
        if ($user->isAdmin()) {
            return [
                'allowed' => false,
                'code' => 'ADMIN_ALWAYS_PRO',
                'http_status' => 409,
                'message' => 'Tài khoản Quản trị viên luôn được cấp đặc quyền Gói Pro VIP vĩnh viễn và không giới hạn — bạn không cần đăng ký hay thanh toán thêm gói cước.',
                'current_plan' => 'pro',
                'current_plan_expires_at' => null,
                'target_plan' => $targetSlug,
                'is_upgrade' => false,
                'pending_order' => null,
            ];
        }

        // 2. Khách vãng lai
        if ($this->isGuestUser($user)) {
            return [
                'allowed' => false,
                'code' => 'AUTH_REQUIRED',
                'http_status' => 401,
                'message' => 'Vui lòng đăng nhập bằng tài khoản Mây Hẹn chính chủ để đăng ký gói dịch vụ.',
                'current_plan' => 'free',
                'current_plan_expires_at' => null,
                'target_plan' => $targetSlug,
                'is_upgrade' => false,
                'pending_order' => null,
            ];
        }

        // 3. Không cho thanh toán gói miễn phí (free / premium không có phí)
        if (! in_array($targetSlug, ['plus', 'pro'], true) && (int) $targetPlan->price <= 0) {
            return [
                'allowed' => false,
                'code' => 'FREE_PLAN_NO_PAYMENT',
                'http_status' => 422,
                'message' => 'Gói miễn phí không cần thanh toán. Vui lòng chọn Gói Plus hoặc Gói Pro để nâng cấp.',
                'current_plan' => $currentPlan,
                'current_plan_expires_at' => $currentExpiry,
                'target_plan' => $targetSlug,
                'is_upgrade' => false,
                'pending_order' => null,
            ];
        }

        // 4. Tài khoản đang có Pro còn hạn -> KHÔNG cần đăng ký gói nào cho tới khi hết hạn
        if ($currentPlan === 'pro') {
            $expiryText = $currentExpiry ? ' đến hết ngày '.$currentExpiry->format('d/m/Y') : '';

            return [
                'allowed' => false,
                'code' => 'ALREADY_PRO_ACTIVE',
                'http_status' => 409,
                'message' => "Tài khoản của bạn hiện đang sử dụng Gói Pro VIP còn hiệu lực{$expiryText}. Bạn không cần đăng ký thêm gói nào trong thời gian này; hệ thống sẽ tự động mở lại đăng ký khi gói Pro hết hạn.",
                'current_plan' => 'pro',
                'current_plan_expires_at' => $currentExpiry,
                'target_plan' => $targetSlug,
                'is_upgrade' => false,
                'pending_order' => null,
            ];
        }

        // 5. Tài khoản đang có Plus còn hạn -> CHỈ cho phép nâng cấp lên Pro, không đăng ký trùng Plus
        if ($currentPlan === 'plus' && $targetSlug === 'plus') {
            $expiryText = $currentExpiry ? ' đến hết ngày '.$currentExpiry->format('d/m/Y') : '';

            return [
                'allowed' => false,
                'code' => 'ALREADY_PLUS_ACTIVE',
                'http_status' => 409,
                'message' => "Tài khoản của bạn đang sử dụng Gói Plus còn hiệu lực{$expiryText}. Bạn có thể nâng cấp lên Gói Pro VIP (1 năm / 30 thiệp) hoặc chờ gói Plus hết hạn để đăng ký lại.",
                'current_plan' => 'plus',
                'current_plan_expires_at' => $currentExpiry,
                'target_plan' => $targetSlug,
                'is_upgrade' => false,
                'pending_order' => null,
            ];
        }

        // 6. Kiểm tra đơn hàng pending chưa hoàn tất (tối đa 1 phiên thanh toán đang chờ tại một thời điểm)
        if ($checkPendingOrder) {
            $pendingOrder = $this->findActivePendingOrder($user);
            if ($pendingOrder !== null) {
                $pendingPlanName = $pendingOrder->plan?->name ?? 'Gói dịch vụ';

                return [
                    'allowed' => false,
                    'code' => 'PENDING_ORDER_EXISTS',
                    'http_status' => 409,
                    'message' => "Bạn đang có phiên thanh toán #{$pendingOrder->order_code} ({$pendingPlanName} — ".number_format($pendingOrder->amount, 0, ',', '.').'đ) chưa hoàn tất. Vui lòng hoàn tất thanh toán hoặc hủy phiên cũ trước khi tạo đơn mới.',
                    'current_plan' => $currentPlan,
                    'current_plan_expires_at' => $currentExpiry,
                    'target_plan' => $targetSlug,
                    'is_upgrade' => $currentPlan === 'plus' && $targetSlug === 'pro',
                    'pending_order' => $pendingOrder,
                ];
            }
        }

        return [
            'allowed' => true,
            'code' => 'ELIGIBLE',
            'http_status' => 200,
            'message' => null,
            'current_plan' => $currentPlan,
            'current_plan_expires_at' => $currentExpiry,
            'target_plan' => $targetSlug,
            'is_upgrade' => $currentPlan === 'plus' && $targetSlug === 'pro',
            'pending_order' => null,
        ];
    }

    /**
     * Xác định gói đang còn hiệu lực ở CẤP TÀI KHOẢN (dùng để xét quyền tạo thiệp mới & gia hạn).
     * - Chưa đăng nhập / guest@mayhen.vn -> free
     * - Đã đăng nhập mặc định -> premium
     * - Có gói Plus (6 tháng) hoặc Pro (1 năm) đang còn hạn -> plus / pro
     * - Khi Plus / Pro hết hạn -> tự động quay về premium (không ảnh hưởng các thiệp cũ còn hạn).
     */
    public function getAccountActivePlanSlug(?User $user): string
    {
        if ($user && $user->isAdmin()) {
            return 'pro';
        }

        if ($this->isGuestUser($user)) {
            return 'free';
        }

        $bestSlug = 'premium';
        $bestRank = self::TIER_RANK[$bestSlug];

        // 1. Kiểm tra trạng thái gói lưu trực tiếp trên tài khoản User
        $userPlanSlug = $this->normalizeTier($user->current_plan_slug ?? 'premium');
        if (in_array($userPlanSlug, ['plus', 'pro'], true)) {
            if ($user->plan_expires_at !== null && $user->plan_expires_at->isFuture()) {
                $bestSlug = $userPlanSlug;
                $bestRank = self::TIER_RANK[$userPlanSlug];
            }
        }

        // 2. Đối chiếu với các đơn hàng đã thanh toán còn hiệu lực (tự động hỗ trợ cả đơn hàng đối soát / test)
        foreach ($this->getActivePaidOrders($user) as $order) {
            $slug = $this->normalizeTier($order->plan?->slug ?? 'free');
            if (self::TIER_RANK[$slug] > $bestRank) {
                $bestSlug = $slug;
                $bestRank = self::TIER_RANK[$slug];
            }
        }

        return $bestSlug;
    }

    /**
     * Lấy mốc hết hạn của gói trả phí đang hoạt động trên tài khoản (null nếu đang ở Free/Premium).
     */
    public function getAccountPlanExpiresAt(?User $user): ?Carbon
    {
        if (! $user || $user->isAdmin() || $this->isGuestUser($user)) {
            return null;
        }

        $accountPlan = $this->getAccountActivePlanSlug($user);
        if (! in_array($accountPlan, ['plus', 'pro'], true)) {
            return null;
        }

        $candidates = [];
        if ($user->current_plan_slug === $accountPlan && $user->plan_expires_at?->isFuture()) {
            $candidates[] = $user->plan_expires_at->copy();
        }

        foreach ($this->getActivePaidOrders($user, $accountPlan) as $order) {
            $expiry = $this->getOrderEffectiveExpiry($order);
            if ($expiry && $expiry->isFuture()) {
                $candidates[] = $expiry;
            }
        }

        if ($candidates === []) {
            return null;
        }

        usort($candidates, fn (Carbon $a, Carbon $b) => $b->getTimestamp() <=> $a->getTimestamp());

        return $candidates[0];
    }

    /**
     * Xác định bậc gói cao nhất đang có hiệu lực của người dùng (và/hoặc trên một thiệp cụ thể).
     * Lưu ý quan trọng: Nếu một thiệp được tạo trong lúc tài khoản còn gói Plus/Pro, thiệp đó
     * vẫn giữ quyền lợi và tồn tại đúng đủ 6 tháng / 1 năm của gói ngay cả khi gói tài khoản đã hết hạn.
     */
    public function getEffectivePlanSlug(?User $user, ?Invitation $invitation = null): string
    {
        if ($user && $user->isAdmin()) {
            return 'pro';
        }

        $bestSlug = $this->getAccountActivePlanSlug($user);
        // Thiệp studio làm cho khách không ăn theo gói cá nhân của studio, chỉ tính gói gắn trên chính thiệp.
        if (self::TIER_RANK[$bestSlug] > self::TIER_RANK['premium'] && $invitation?->wedding?->isUnclaimedStudioClient()) {
            $bestSlug = 'premium';
        }
        $bestRank = self::TIER_RANK[$bestSlug];

        // Kiểm tra quyền lợi gắn trực tiếp trên bản thân thiệp cưới (bảo toàn đủ 6 tháng / 1 năm của thiệp đã tạo)
        if ($invitation && $invitation->purged_at === null) {
            $state = EntitlementStateMachineService::getSubscriptionState($invitation);
            $isInvitationStillValid = $state !== EntitlementStateMachineService::STATE_REFUNDED
                && $state !== EntitlementStateMachineService::STATE_EXPIRED
                && ! $invitation->isExpired();

            if ($isInvitationStillValid) {
                $stampedSlug = $this->normalizeTier($invitation->plan_slug ?? 'free');
                if (in_array($stampedSlug, ['plus', 'pro'], true) && self::TIER_RANK[$stampedSlug] > $bestRank) {
                    $bestSlug = $stampedSlug;
                    $bestRank = self::TIER_RANK[$stampedSlug];
                }

                $invitationPaidPlans = $invitation->orders()
                    ->where('status', 'paid')
                    ->with('plan')
                    ->get()
                    ->pluck('plan.slug')
                    ->filter();

                foreach ($invitationPaidPlans as $planSlug) {
                    $normalized = $this->normalizeTier((string) $planSlug);
                    if (self::TIER_RANK[$normalized] > $bestRank) {
                        $bestSlug = $normalized;
                        $bestRank = self::TIER_RANK[$normalized];
                    }
                }
            }
        }

        return $bestSlug;
    }

    /**
     * Kích hoạt hoặc gia hạn gói Plus (6 tháng) / Pro (1 năm) cho tài khoản người dùng từ đơn hàng đã thanh toán.
     * Bắt buộc chạy trong DB Transaction:
     * - Gói Plus: luôn đăng ký / gia hạn đúng 6 tháng (180 ngày) mỗi lần.
     * - Gói Pro: luôn đăng ký / gia hạn đúng 1 năm (12 tháng / 365 ngày) mỗi lần.
     * - Nếu gia hạn khi cùng gói vẫn đang còn hạn: cộng dồn nối tiếp vào plan_expires_at.
     */
    public function activateUserPlanFromOrder(Order $order): bool
    {
        $order->loadMissing(['plan']);
        $plan = $order->plan;
        if (! $plan) {
            return true;
        }

        $planSlug = $this->normalizeTier($plan->slug);
        if (! in_array($planSlug, ['plus', 'pro'], true)) {
            return true;
        }

        if ($order->upgrade_from_order_id) {
            return app(PlanUpgradeService::class)->activate($order);
        }

        $rule = self::PLAN_RULES[$planSlug];
        $periodMonths = $rule['duration_months']; // Plus = 6, Pro = 12

        $user = User::whereKey($order->user_id)->lockForUpdate()->first();
        if (! $user || $this->isGuestUser($user)) {
            return true;
        }

        $now = now();
        $isSameActivePlan = $user->current_plan_slug === $planSlug
            && $user->plan_expires_at !== null
            && $user->plan_expires_at->isFuture();

        $hasPreviousSamePaidOrder = Order::query()
            ->where('user_id', $user->id)
            ->where('status', 'paid')
            ->where('id', '!=', $order->id)
            ->whereHas('plan', fn ($q) => $q->where('slug', $planSlug))
            ->exists();

        $startsAt = $isSameActivePlan ? $user->plan_expires_at->copy() : $now->copy();
        $expiresAt = $startsAt->copy()->addMonths($periodMonths);
        $isRenewal = $isSameActivePlan || $hasPreviousSamePaidOrder;

        $order->forceFill([
            'period_months' => $periodMonths,
            'starts_at' => $startsAt,
            'expires_at' => $expiresAt,
            'is_renewal' => $isRenewal,
        ])->save();

        // Chỉ cập nhật current_plan_slug trên user nếu gói mới cao hơn hoặc bằng gói đang hiệu lực hiện tại
        $currentActiveSlug = $this->getAccountActivePlanSlug($user);
        $shouldUpdateUserPlan = self::TIER_RANK[$planSlug] >= self::TIER_RANK[$currentActiveSlug]
            || $user->plan_expires_at === null
            || $user->plan_expires_at->isPast();

        if ($shouldUpdateUserPlan) {
            $user->forceFill([
                'current_plan_slug' => $planSlug,
                'plan_started_at' => ($isSameActivePlan && $user->plan_started_at) ? $user->plan_started_at : $startsAt,
                'plan_expires_at' => $expiresAt,
                'active_plan_order_id' => $order->id,
            ])->save();
        }

        return true;
    }

    /**
     * Tính toán chính xác hạn mức tạo thiệp còn lại (CHỐNG LÁCH XÓA ĐI TẠO LẠI).
     * Mọi thiệp đã tạo (bao gồm cả thiệp người dùng đã xóa `SoftDeletes` hoặc đã auto-purge) đều được tính vào hạn mức!
     *
     * @param  array<int, string>  $sessionSlugs
     * @return array{
     *     plan_slug: string,
     *     plan_label: string,
     *     limit: int,
     *     used: int,
     *     remaining: int,
     *     can_create: bool,
     *     duration_months: int,
     *     plan_expires_at: ?Carbon,
     *     active_cycle_order_id: ?int,
     *     is_unlimited: bool,
     *     blocked_message: ?string
     * }
     */
    public function getCreationQuotaSummary(?User $user, ?string $guestDeviceId = null, array $sessionSlugs = []): array
    {
        if ($user && $user->isAdmin()) {
            return [
                'plan_slug' => 'pro',
                'plan_label' => 'Quản Trị Viên (Không Giới Hạn)',
                'limit' => PHP_INT_MAX,
                'used' => 0,
                'remaining' => PHP_INT_MAX,
                'can_create' => true,
                'duration_months' => 12,
                'plan_expires_at' => null,
                'active_cycle_order_id' => null,
                'is_unlimited' => true,
                'blocked_message' => null,
            ];
        }

        // 1. Khách vãng lai (Gói Free — tối đa 1 thiệp / thiết bị & phiên, lưu trữ 3 tháng)
        if ($this->isGuestUser($user)) {
            $cleanDeviceId = trim((string) $guestDeviceId);
            $cleanSlugs = array_values(array_filter($sessionSlugs, fn ($s) => is_string($s) && trim($s) !== ''));

            $used = 0;
            if ($cleanDeviceId !== '' || $cleanSlugs !== []) {
                $used = Invitation::withTrashed()
                    ->where('plan_slug', 'free')
                    ->where(function ($q) use ($cleanDeviceId, $cleanSlugs) {
                        if ($cleanDeviceId !== '') {
                            $q->where('guest_device_id', $cleanDeviceId);
                        }
                        if ($cleanSlugs !== []) {
                            if ($cleanDeviceId !== '') {
                                $q->orWhereIn('slug', $cleanSlugs);
                            } else {
                                $q->whereIn('slug', $cleanSlugs);
                            }
                        }
                    })
                    ->count();
            }

            $limit = self::PLAN_RULES['free']['max_invitations']; // 1
            $remaining = max(0, $limit - $used);
            $canCreate = $used < $limit;

            return [
                'plan_slug' => 'free',
                'plan_label' => $this->getTierLabel('free'),
                'limit' => $limit,
                'used' => $used,
                'remaining' => $remaining,
                'can_create' => $canCreate,
                'duration_months' => self::PLAN_RULES['free']['duration_months'],
                'plan_expires_at' => null,
                'active_cycle_order_id' => null,
                'is_unlimited' => false,
                'blocked_message' => $canCreate ? null : 'Gói Miễn Phí (không đăng nhập) chỉ cho phép tạo tối đa 1 thiệp (tính cả thiệp đã xóa). Vui lòng đăng ký/đăng nhập tài khoản để tự động nhận Gói Thành Viên (Premium — tối đa 3 thiệp) hoặc nâng cấp gói Plus/Pro.',
            ];
        }

        $accountPlan = $this->getAccountActivePlanSlug($user);
        $rule = self::PLAN_RULES[$accountPlan];
        $planExpiresAt = $this->getAccountPlanExpiresAt($user);

        // 2. Tài khoản Premium mặc định (tối đa 3 thiệp, tính cả thiệp Free đã đồng bộ & thiệp đã xóa)
        if ($accountPlan === 'premium') {
            $used = Invitation::withTrashed()
                ->where(function ($q) use ($user) {
                    $q->where('owner_user_id', $user->id)
                        ->orWhereHas('wedding', fn ($wq) => $wq->where('user_id', $user->id));
                })
                ->whereIn('plan_slug', ['free', 'premium'])
                ->whereNull('plan_cycle_order_id')
                ->count();

            $limit = $rule['max_invitations']; // 3
            $remaining = max(0, $limit - $used);
            $canCreate = $used < $limit;

            return [
                'plan_slug' => 'premium',
                'plan_label' => $this->getTierLabel('premium'),
                'limit' => $limit,
                'used' => $used,
                'remaining' => $remaining,
                'can_create' => $canCreate,
                'duration_months' => $rule['duration_months'],
                'plan_expires_at' => null,
                'active_cycle_order_id' => null,
                'is_unlimited' => false,
                'blocked_message' => $canCreate ? null : "Tài khoản Gói Thành Viên (Premium) đã dùng hết {$used}/{$limit} lượt tạo thiệp (đã bao gồm cả thiệp bạn đã xóa). Vui lòng nâng cấp lên Gói Plus (10 thiệp / 6 tháng) hoặc Gói Pro (30 thiệp / 1 năm) để tạo thêm.",
            ];
        }

        // 3. Tài khoản Plus (10 thiệp / chu kỳ 6 tháng) hoặc Pro (30 thiệp / chu kỳ 1 năm)
        $activeOrders = $this->getActivePaidOrders($user, $accountPlan);
        $perOrderLimit = $rule['max_invitations'];

        if ($activeOrders->isNotEmpty()) {
            $activeOrderIds = $activeOrders->pluck('id')->map(fn ($id) => (int) $id)->all();
            $limit = count($activeOrderIds) * $perOrderLimit;
            $activeCycleOrderId = end($activeOrderIds) ?: null;

            $earliestAnchor = $activeOrders
                ->map(fn (Order $o) => $o->paid_at ?? $o->created_at ?? now())
                ->sortBy(fn (Carbon $c) => $c->getTimestamp())
                ->first();

            // Lượt gắn với đơn hàng thì tính dù thiệp đã bàn giao cho người khác,
            // nếu không studio bàn giao xong lại có thêm lượt mới.
            $used = Invitation::withTrashed()
                ->where(function ($q) use ($user, $activeOrderIds, $accountPlan, $earliestAnchor) {
                    $q->whereIn('plan_cycle_order_id', $activeOrderIds)
                        ->orWhere(function ($legacyQ) use ($user, $accountPlan, $earliestAnchor) {
                            $legacyQ->where(fn ($own) => $own->where('owner_user_id', $user->id)
                                ->orWhereHas('wedding', fn ($wq) => $wq->where('user_id', $user->id)))
                                ->whereNull('plan_cycle_order_id')
                                ->where('plan_slug', $accountPlan);
                            if ($earliestAnchor) {
                                $legacyQ->where('created_at', '>=', $earliestAnchor);
                            }
                        });
                })
                ->count();
        } else {
            // Trường hợp Admin cấp gói trực tiếp trên User (plan_expires_at còn hạn nhưng không qua Order)
            $limit = $perOrderLimit;
            $activeCycleOrderId = $user->active_plan_order_id;
            $cycleStart = $user->plan_started_at ?? now()->subMonths($rule['duration_months']);

            $used = Invitation::withTrashed()
                ->where(function ($q) use ($user) {
                    $q->where('owner_user_id', $user->id)
                        ->orWhereHas('wedding', fn ($wq) => $wq->where('user_id', $user->id));
                })
                ->where('plan_slug', $accountPlan)
                ->where('created_at', '>=', $cycleStart)
                ->count();
        }

        $remaining = max(0, $limit - $used);
        $canCreate = $used < $limit;

        $upgradeHint = $accountPlan === 'plus'
            ? 'Vui lòng gia hạn thêm chu kỳ Gói Plus (6 tháng / +10 thiệp) hoặc nâng cấp lên Gói Pro (1 năm / 30 thiệp).'
            : 'Vui lòng gia hạn thêm chu kỳ Gói Pro (1 năm / +30 thiệp) để mở rộng hạn mức.';

        return [
            'plan_slug' => $accountPlan,
            'plan_label' => $this->getTierLabel($accountPlan),
            'limit' => $limit,
            'used' => $used,
            'remaining' => $remaining,
            'can_create' => $canCreate,
            'duration_months' => $rule['duration_months'],
            'plan_expires_at' => $planExpiresAt,
            'active_cycle_order_id' => $activeCycleOrderId,
            'is_unlimited' => false,
            'blocked_message' => $canCreate ? null : "Bạn đã sử dụng hết {$used}/{$limit} lượt tạo thiệp của {$this->getTierLabel($accountPlan)} (tính cả các thiệp đã xóa). {$upgradeHint}",
        ];
    }

    /**
     * Đưa một thiệp có sẵn (tạo lúc Free/Premium, nhận từ studio, hoặc của chu kỳ cũ) vào gói Plus/Pro đang dùng:
     * tốn 1 lượt tạo thiệp, đổi lại được thời hạn trọn vẹn của gói — đúng bằng việc tạo thiệp mới, nhưng giữ link cũ.
     *
     * @return string|null null nếu thành công, ngược lại là lý do
     */
    public function attachInvitationToActivePlan(User $user, Invitation $invitation): ?string
    {
        return DB::transaction(function () use ($user, $invitation): ?string {
            User::whereKey($user->id)->lockForUpdate()->first();
            $plan = $this->getAccountActivePlanSlug($user);
            $orderIds = $this->getActivePaidOrders($user, $plan)->pluck('id')->map(fn ($id) => (int) $id)->all();

            if ($user->isAdmin() || ! in_array($plan, ['plus', 'pro'], true) || $orderIds === []) {
                return 'Tài khoản chưa có gói Plus/Pro đã thanh toán còn hiệu lực. Vui lòng liên hệ hỗ trợ nếu gói của bạn được tặng.';
            }
            if ((int) $invitation->wedding?->user_id !== (int) $user->id || $invitation->purged_at !== null || $invitation->trashed()) {
                return 'Không thể gia hạn thiệp này.';
            }
            if (in_array((int) $invitation->plan_cycle_order_id, $orderIds, true) || $invitation->expires_at === null) {
                return 'Thiệp này đã được hưởng trọn thời hạn của gói đang dùng.';
            }
            if (! $invitation->isExpired() && self::TIER_RANK[$this->normalizeTier($invitation->plan_slug)] > self::TIER_RANK[$plan]) {
                return 'Thiệp đang có quyền lợi cao hơn gói hiện tại nên chưa cần gia hạn.';
            }

            $quota = $this->getCreationQuotaSummary($user);
            if (! $quota['can_create']) {
                return $quota['blocked_message'];
            }

            $expiresAt = $this->calculateInvitationExpiresAt($plan);
            $invitation->forceFill([
                'plan_slug' => $plan,
                'plan_cycle_order_id' => $quota['active_cycle_order_id'],
                'expires_at' => $invitation->expires_at->greaterThan($expiresAt) ? $invitation->expires_at : $expiresAt,
                'purge_queued_at' => null,
            ])->save();

            AuditLogger::log('INVITATION_ATTACHED_TO_PLAN', 'Invitation', $invitation->id,
                "Đưa thiệp [{$invitation->slug}] vào gói {$plan} đang dùng (tốn 1 lượt), hạn mới {$invitation->expires_at->format('d/m/Y')}.",
                ['user_id' => $user->id, 'order_id' => $quota['active_cycle_order_id']]);

            return null;
        });
    }

    /**
     * Chuyển thiệp tạo lúc chưa đăng nhập vào tài khoản, chỉ trong số lượt còn lại của gói
     * (tránh lặp "đăng xuất → tạo thiệp khách → đăng nhập" để gom quá hạn mức).
     *
     * @param  array<int, string>  $slugs
     */
    public function adoptGuestInvitations(User $user, array $slugs): void
    {
        if ($slugs === []) {
            return;
        }

        $guestUserId = (int) (User::where('email', 'guest@mayhen.vn')->value('id') ?? 0);
        $remaining = $this->getCreationQuotaSummary($user)['remaining'];

        foreach (Invitation::withTrashed()->with('wedding')->whereIn('slug', $slugs)->orderBy('id')->get() as $invitation) {
            // Chỉ nhận thiệp chưa có chủ; tuyệt đối không chiếm thiệp của tài khoản khác.
            $ownerId = (int) ($invitation->wedding?->user_id ?? -1);
            if ($ownerId !== 0 && ($guestUserId === 0 || $ownerId !== $guestUserId)) {
                continue;
            }
            if ($remaining <= 0) {
                break;
            }

            $invitation->wedding->update(['user_id' => $user->id]);
            $invitation->forceFill(['owner_user_id' => $user->id])->saveQuietly();
            $remaining--;
        }
    }

    /**
     * Xác nhận người dùng/khách còn hạn mức tạo thiệp mới; nếu hết sẽ ném ValidationException ngay lập tức.
     *
     * @param  array<int, string>  $sessionSlugs
     * @return array<string, mixed>
     */
    public function assertCanCreateInvitation(?User $user, ?string $guestDeviceId = null, array $sessionSlugs = []): array
    {
        $summary = $this->getCreationQuotaSummary($user, $guestDeviceId, $sessionSlugs);

        if (! $summary['can_create']) {
            throw ValidationException::withMessages([
                'quota' => $summary['blocked_message'] ?? 'Bạn đã đạt giới hạn tạo thiệp tối đa của gói hiện tại.',
            ]);
        }

        return $summary;
    }

    /**
     * Kiểm tra người dùng có đạt tối thiểu bậc gói yêu cầu hay không.
     */
    public function hasPlanAtLeast(?User $user, string $requiredTier, ?Invitation $invitation = null): bool
    {
        $required = $this->normalizeTier($requiredTier);
        $effective = $this->getEffectivePlanSlug($user, $invitation);

        return self::TIER_RANK[$effective] >= self::TIER_RANK[$required];
    }

    /**
     * Chức năng Tạo Thiệp Tự Động AI Curated yêu cầu đăng nhập và gói Plus trở lên (Admin miễn trừ).
     */
    public function canAccessCuratedStudio(?User $user): bool
    {
        if (! $user || $this->isGuestUser($user)) {
            return false;
        }

        return app(FeatureAccess::class)->allows($user, 'ai_studio');
    }

    /**
     * Kiểm tra tài khoản có quyền xuất bản Thiệp Sự Kiện (/thiep-su-kien -> /loi-moi/{slug}) hay không.
     * - Free / chưa đăng nhập: KHÔNG được xuất bản link.
     * - Premium (1 thiệp), Plus (10 thiệp), Pro (không giới hạn tổng, tối đa 5 thiệp/ngày khi còn hạn) & Admin: ĐƯỢC phép.
     */
    public function canPublishEventInvitation(?User $user): bool
    {
        if (! $user || $this->isGuestUser($user)) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        $tier = $this->getEffectivePlanSlug($user);

        return (bool) (self::EVENT_INVITATION_RULES[$tier]['can_publish'] ?? false);
    }

    /**
     * Tổng hợp đầy đủ hạn mức Thiệp Sự Kiện của người dùng (Single Source of Truth cho UI & API).
     *
     * @return array{
     *   plan_slug: string,
     *   plan_label: string,
     *   is_admin: bool,
     *   can_publish: bool,
     *   is_unlimited_total: bool,
     *   max_total: ?int,
     *   used_total: int,
     *   remaining_total: ?int,
     *   max_per_day: ?int,
     *   used_today: int,
     *   remaining_today: ?int,
     *   can_publish_new: bool,
     *   limit_code: ?string,
     *   limit_message: ?string,
     *   upgrade_plan: ?string,
     *   chip_label: string
     * }
     */
    public function getEventInvitationQuotaSummary(?User $user): array
    {
        if (! $user) {
            return [
                'plan_slug' => 'free',
                'plan_label' => $this->getTierLabel('free'),
                'is_admin' => false,
                'can_publish' => false,
                'is_unlimited_total' => false,
                'max_total' => 0,
                'used_total' => 0,
                'remaining_total' => 0,
                'max_per_day' => 0,
                'used_today' => 0,
                'remaining_today' => 0,
                'can_publish_new' => false,
                'limit_code' => 'UNAUTHENTICATED',
                'limit_message' => 'Bản thiết kế đã được lưu tạm an toàn! Vui lòng đăng nhập để xuất bản và lấy đường dẫn gửi khách mời.',
                'upgrade_plan' => null,
                'chip_label' => '✦ DÙNG THỬ (Chưa xuất link)',
            ];
        }

        if ($user->isAdmin()) {
            $usedTotal = EventInvitation::query()
                ->where('user_id', $user->id)
                ->published()
                ->count();

            return [
                'plan_slug' => 'pro',
                'plan_label' => 'Quản Trị Viên (Không giới hạn)',
                'is_admin' => true,
                'can_publish' => true,
                'is_unlimited_total' => true,
                'max_total' => null,
                'used_total' => $usedTotal,
                'remaining_total' => null,
                'max_per_day' => null,
                'used_today' => 0,
                'remaining_today' => null,
                'can_publish_new' => true,
                'limit_code' => null,
                'limit_message' => null,
                'upgrade_plan' => null,
                'chip_label' => '✦ ADMIN · Không giới hạn',
            ];
        }

        if ($this->isGuestUser($user)) {
            return [
                'plan_slug' => 'free',
                'plan_label' => $this->getTierLabel('free'),
                'is_admin' => false,
                'can_publish' => false,
                'is_unlimited_total' => false,
                'max_total' => 0,
                'used_total' => 0,
                'remaining_total' => 0,
                'max_per_day' => 0,
                'used_today' => 0,
                'remaining_today' => 0,
                'can_publish_new' => false,
                'limit_code' => 'FREE_PLAN_RESTRICTED',
                'limit_message' => 'Tài khoản dùng thử miễn phí chỉ được thiết kế thử trong Studio và chưa thể xuất đường dẫn công khai. Vui lòng đăng nhập tài khoản cá nhân để xuất bản thiệp.',
                'upgrade_plan' => 'plus',
                'chip_label' => '✦ GÓI FREE (Chưa xuất link)',
            ];
        }

        // getEffectivePlanSlug() đã tự đồng bộ hạ cấp nếu Plus/Pro hết hạn
        $tier = $this->getEffectivePlanSlug($user);
        $rule = self::EVENT_INVITATION_RULES[$tier] ?? self::EVENT_INVITATION_RULES['free'];
        $planLabel = $this->getTierLabel($tier);

        $usedTotal = EventInvitation::query()
            ->where('user_id', $user->id)
            ->published()
            ->count();

        $usedToday = EventInvitation::query()
            ->where('user_id', $user->id)
            ->published()
            ->whereBetween('published_at', [now()->startOfDay(), now()->endOfDay()])
            ->count();

        if (! $rule['can_publish']) {
            return [
                'plan_slug' => $tier,
                'plan_label' => $planLabel,
                'is_admin' => false,
                'can_publish' => false,
                'is_unlimited_total' => false,
                'max_total' => 0,
                'used_total' => $usedTotal,
                'remaining_total' => 0,
                'max_per_day' => 0,
                'used_today' => $usedToday,
                'remaining_today' => 0,
                'can_publish_new' => false,
                'limit_code' => 'FREE_PLAN_RESTRICTED',
                'limit_message' => 'Gói Miễn Phí (Free) chỉ hỗ trợ tạo thử trong Studio và chưa thể xuất đường dẫn công khai. Vui lòng đăng ký tài khoản Thành Viên hoặc nâng cấp gói để xuất bản thiệp.',
                'upgrade_plan' => 'plus',
                'chip_label' => '✦ GÓI FREE (Chưa xuất link)',
            ];
        }

        $maxTotal = $rule['max_total'];
        $maxPerDay = $rule['max_per_day'];
        $remainingTotal = $maxTotal !== null ? max(0, $maxTotal - $usedTotal) : null;
        $remainingToday = $maxPerDay !== null ? max(0, $maxPerDay - $usedToday) : null;

        $limitCode = null;
        $limitMessage = null;
        $upgradePlan = null;

        if ($maxTotal !== null && $usedTotal >= $maxTotal) {
            $limitCode = 'EVENT_QUOTA_TOTAL_EXCEEDED';
            if ($tier === 'premium') {
                $upgradePlan = 'plus';
                $limitMessage = "Bản thiết kế đã được lưu nháp an toàn! Tài khoản {$planLabel} đã sử dụng hết {$usedTotal}/{$maxTotal} thiệp sự kiện. Hãy nâng cấp Gói Plus (tối đa 10 thiệp) hoặc Gói Pro VIP (không giới hạn tổng, tối đa 5 thiệp/ngày) để xuất bản thêm.";
            } else {
                $upgradePlan = 'pro';
                $limitMessage = "Bản thiết kế đã được lưu nháp an toàn! Tài khoản {$planLabel} đã sử dụng hết {$usedTotal}/{$maxTotal} thiệp sự kiện. Hãy nâng cấp Gói Pro VIP để xuất bản không giới hạn số thiệp trong suốt thời hạn gói (tối đa 5 thiệp/ngày).";
            }
        } elseif ($maxPerDay !== null && $usedToday >= $maxPerDay) {
            $limitCode = 'EVENT_QUOTA_DAILY_EXCEEDED';
            $limitMessage = "Bản thiết kế đã được lưu nháp an toàn! Tài khoản {$planLabel} đã xuất bản đủ {$usedToday}/{$maxPerDay} thiệp sự kiện mới trong hôm nay. Bạn có thể tiếp tục xuất bản thiệp mới vào ngày mai (các thiệp đã xuất bản vẫn chỉnh sửa bình thường).";
        }

        $chipLabel = match ($tier) {
            'pro' => "✦ PRO VIP · {$usedToday}/{$maxPerDay} hôm nay",
            'plus' => "✦ PLUS · {$usedTotal}/{$maxTotal} thiệp",
            'premium' => "✦ PREMIUM · {$usedTotal}/{$maxTotal} thiệp",
            default => '✦ GÓI FREE (Chưa xuất link)',
        };

        return [
            'plan_slug' => $tier,
            'plan_label' => $planLabel,
            'is_admin' => false,
            'can_publish' => true,
            'is_unlimited_total' => $maxTotal === null,
            'max_total' => $maxTotal,
            'used_total' => $usedTotal,
            'remaining_total' => $remainingTotal,
            'max_per_day' => $maxPerDay,
            'used_today' => $usedToday,
            'remaining_today' => $remainingToday,
            'can_publish_new' => $limitCode === null,
            'limit_code' => $limitCode,
            'limit_message' => $limitMessage,
            'upgrade_plan' => $upgradePlan,
            'chip_label' => $chipLabel,
        ];
    }

    /**
     * Đánh giá chi tiết quyền xuất bản cho một bản nháp Thiệp Sự Kiện cụ thể.
     * - Cập nhật lại thiệp ĐÃ xuất bản trước đó của chính chủ: KHÔNG tính thêm quota mới.
     * - Xuất bản mới (draft -> published): áp dụng đúng hạn mức Free / Premium (1) / Plus (10) / Pro (5/ngày).
     *
     * @return array{
     *   allowed: bool,
     *   is_update_existing: bool,
     *   status_code: int,
     *   code: ?string,
     *   message: ?string,
     *   upgrade_plan: ?string,
     *   quota: array<string, mixed>
     * }
     */
    public function evaluateEventInvitationPublish(?User $user, ?EventInvitation $invitation = null): array
    {
        $quota = $this->getEventInvitationQuotaSummary($user);

        if (! $user) {
            return [
                'allowed' => false,
                'is_update_existing' => false,
                'status_code' => 401,
                'code' => 'UNAUTHENTICATED',
                'message' => $quota['limit_message'],
                'upgrade_plan' => null,
                'quota' => $quota,
            ];
        }

        if (! $quota['can_publish']) {
            return [
                'allowed' => false,
                'is_update_existing' => false,
                'status_code' => 403,
                'code' => $quota['limit_code'] ?? 'FREE_PLAN_RESTRICTED',
                'message' => $quota['limit_message'],
                'upgrade_plan' => $quota['upgrade_plan'],
                'quota' => $quota,
            ];
        }

        // Chỉnh sửa lại thiệp ĐÃ xuất bản của chính mình (hoặc Admin) -> luôn cho phép, không tốn thêm lượt
        if (
            $invitation !== null
            && $invitation->isPublished()
            && ($user->isAdmin() || (int) $invitation->user_id === (int) $user->id)
        ) {
            return [
                'allowed' => true,
                'is_update_existing' => true,
                'status_code' => 200,
                'code' => null,
                'message' => null,
                'upgrade_plan' => null,
                'quota' => $quota,
            ];
        }

        if (! $quota['can_publish_new']) {
            return [
                'allowed' => false,
                'is_update_existing' => false,
                'status_code' => 403,
                'code' => $quota['limit_code'],
                'message' => $quota['limit_message'],
                'upgrade_plan' => $quota['upgrade_plan'],
                'quota' => $quota,
            ];
        }

        return [
            'allowed' => true,
            'is_update_existing' => false,
            'status_code' => 200,
            'code' => null,
            'message' => null,
            'upgrade_plan' => null,
            'quota' => $quota,
        ];
    }

    /**
     * Kiểm tra người dùng có đủ quyền sử dụng chính thức một hạng mẫu thiệp (free/premium/plus/pro) hay không.
     */
    public function canUseTemplateTier(?User $user, ?string $templateTier, ?Invitation $invitation = null): bool
    {
        $required = $this->normalizeTier($templateTier);

        if ($required === 'free') {
            return true;
        }

        if (! $user || $this->isGuestUser($user)) {
            return false;
        }

        return $this->hasPlanAtLeast($user, $required, $invitation);
    }

    /**
     * Danh sách các hạng mẫu được phép sử dụng theo gói hiện tại của người dùng.
     *
     * @return array<int, string>
     */
    public function getAllowedTemplateTiers(?User $user, ?Invitation $invitation = null): array
    {
        $effectiveRank = self::TIER_RANK[$this->getEffectivePlanSlug($user, $invitation)];

        $allowed = [];
        foreach (self::TIER_RANK as $tier => $rank) {
            if ($rank <= $effectiveRank) {
                $allowed[] = $tier;
            }
        }

        return $allowed;
    }

    /**
     * Kiểm tra thiệp cưới có đủ điều kiện xuất bản công khai (/thiep/{slug}) cho khách ngoài xem hay không.
     * - Mẫu free & premium: luôn được phép xuất bản.
     * - Mẫu plus & pro: yêu cầu chủ sở hữu hoặc bản thân thiệp đã có gói thanh toán tương ứng còn hạn (hoặc Admin).
     */
    public function canPublishInvitation(Invitation $invitation, ?User $actingUser = null): bool
    {
        if ($invitation->purged_at !== null || $invitation->deleted_by_user_at !== null) {
            return false;
        }

        $templateTier = $this->normalizeTier($invitation->template?->tier ?? 'free');

        if (in_array($templateTier, ['free', 'premium'], true)) {
            return true;
        }

        if ($actingUser && $actingUser->isAdmin()) {
            return true;
        }

        $owner = $actingUser ?? $invitation->owner ?? $invitation->wedding?->user;

        return $this->hasPlanAtLeast($owner, $templateTier, $invitation);
    }

    /**
     * Loại bỏ toàn bộ khóa quản trị/hệ thống nhạy cảm khỏi payload custom_config gửi từ client
     * và bảo toàn giá trị gốc phía server (chống Mass-Assignment Privilege Escalation).
     *
     * @param  array<string, mixed>  $incoming
     * @param  array<string, mixed>  $existing
     * @return array<string, mixed>
     */
    public function sanitizeClientCustomConfig(array $incoming, array $existing = []): array
    {
        foreach (self::PROTECTED_CUSTOM_CONFIG_KEYS as $protectedKey) {
            unset($incoming[$protectedKey]);
        }

        foreach (self::PROTECTED_CUSTOM_CONFIG_KEYS as $protectedKey) {
            if (array_key_exists($protectedKey, $existing)) {
                $incoming[$protectedKey] = $existing[$protectedKey];
            }
        }

        return $incoming;
    }
}
