<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\Order;
use App\Models\Plan;
use App\Models\User;
use Carbon\Carbon;

/**
 * Nâng cấp Plus → Pro bằng cách bù chênh lệch.
 * Nguyên tắc chống lợi dụng: sau khi nâng, khách nhận đúng bằng người mua Pro ngay từ đầu —
 * cùng tổng tiền, hạn tính từ ngày mua Plus, và 30 thiệp đã gồm thiệp tạo lúc còn Plus.
 */
class PlanUpgradeService
{
    public function __construct(private readonly PlanAccessService $planAccess) {}

    /**
     * @return array{source: Order, credit: int, amount: int, expires_at: Carbon}|null null nếu không đủ điều kiện
     */
    public function quote(User $user): ?array
    {
        if ($user->isAdmin() || $this->planAccess->getAccountActivePlanSlug($user) !== 'plus') {
            return null;
        }

        $pro = Plan::where('slug', 'pro')->where('is_active', true)->first();

        // Chỉ đơn Plus đã trả tiền thật, đang chạy, chưa xin hoàn và chưa từng được dùng để bù.
        $source = $this->planAccess->getActivePaidOrders($user, 'plus')
            ->filter(fn (Order $o): bool => $o->amount > 0
                && ($o->starts_at === null || $o->starts_at->lessThanOrEqualTo(now()))
                && ! $o->isRefundPending()
                && ! $this->alreadyCredited($o))
            ->sortByDesc(fn (Order $o) => $this->planAccess->getOrderEffectiveExpiry($o)?->getTimestamp())
            ->first();

        if (! $pro || ! $source || (int) $pro->price <= (int) $source->amount) {
            return null;
        }

        return [
            'source' => $source,
            'credit' => (int) $source->amount,
            'amount' => (int) $pro->price - (int) $source->amount,
            'expires_at' => $this->proExpiry($source),
        ];
    }

    /**
     * Kích hoạt đơn nâng cấp đã nhận tiền. Trả false nếu đơn Plus không còn hợp lệ:
     * đơn được ghi nhận là đã hết hạn (không cấp quyền nào) và chờ admin hoàn tiền / xử lý.
     */
    public function activate(Order $order): bool
    {
        $user = User::whereKey($order->user_id)->lockForUpdate()->first();
        $source = Order::whereKey($order->upgrade_from_order_id)->first();

        if (! $user || ! $source || (int) $source->user_id !== (int) $user->id || $source->status !== 'paid'
            || $source->isRefundPending() || $this->alreadyCredited($source, $order->id)
            // Đã có Pro khác đang chạy (vd: hủy đơn nâng cấp, mua Pro mới, rồi mới chuyển tiền đơn cũ).
            || $this->planAccess->getActivePaidOrders($user, 'pro')->contains(fn (Order $o): bool => $o->id !== $order->id)) {
            $this->hold($order);

            return false;
        }

        $startsAt = ($source->starts_at ?? $source->paid_at ?? $source->created_at)->copy();
        $expiresAt = $this->proExpiry($source);
        $plusOrderIds = $this->planAccess->getActivePaidOrders($user, 'plus')->pluck('id')->push($source->id)->unique()->all();

        // Thiệp khách bấm "gia hạn" rồi chọn nâng cấp: đưa vào gói Pro sau khi nâng, không cộng hạn kiểu mua mới.
        $renewing = $order->invitation;
        $order->forceFill(['period_months' => 12, 'starts_at' => $startsAt, 'expires_at' => $expiresAt, 'is_renewal' => false, 'invitation_id' => null, 'reconciliation_status' => 'approved'])->save();
        $order->unsetRelation('invitation');
        $user->forceFill([
            'current_plan_slug' => 'pro',
            'plan_started_at' => $startsAt,
            'plan_expires_at' => $expiresAt,
            'active_plan_order_id' => $order->id,
        ])->save();

        // Thiệp tạo nhờ Plus được lên Pro và chiếm chỗ trong 30 thiệp của Pro (kể cả thiệp đã xóa).
        Invitation::withTrashed()
            ->where(fn ($q) => $q->whereIn('plan_cycle_order_id', $plusOrderIds)
                ->orWhere(fn ($legacy) => $legacy
                    ->where(fn ($own) => $own->where('owner_user_id', $user->id)->orWhereHas('wedding', fn ($w) => $w->where('user_id', $user->id)))
                    ->whereNull('plan_cycle_order_id')->where('plan_slug', 'plus')->where('created_at', '>=', $startsAt)))
            ->get()
            ->each(function (Invitation $invitation) use ($order): void {
                $invitation->forceFill([
                    'plan_slug' => 'pro',
                    'plan_cycle_order_id' => $order->id,
                    'expires_at' => $invitation->expires_at?->copy()->addMonths(self::extraMonths()),
                ])->save();
            });

        if ($renewing) {
            $this->planAccess->attachInvitationToActivePlan($user, $renewing->fresh(['wedding']));
        }

        return true;
    }

    /** Hoàn tiền đơn nâng cấp: thiệp có từ trước khi nâng trở về Plus (thiệp tạo sau đó xử lý như hoàn gói Pro). */
    public function revert(Order $order): void
    {
        if (! $order->upgrade_from_order_id) {
            return;
        }

        Invitation::withTrashed()
            ->where('plan_cycle_order_id', $order->id)
            ->where('created_at', '<=', $order->paid_at ?? $order->created_at)
            ->get()
            ->each(function (Invitation $invitation) use ($order): void {
                $invitation->forceFill([
                    'plan_slug' => 'plus',
                    'plan_cycle_order_id' => $order->upgrade_from_order_id,
                    'expires_at' => $invitation->expires_at?->copy()->subMonths(self::extraMonths()),
                ])->save();
            });
    }

    /** Phần thời hạn Pro dài hơn Plus. Cộng khi nâng, trừ đúng bấy nhiêu khi hoàn để hai chiều luôn khớp. */
    private static function extraMonths(): int
    {
        return PlanAccessService::PLAN_RULES['pro']['duration_months'] - PlanAccessService::PLAN_RULES['plus']['duration_months'];
    }

    private function proExpiry(Order $source): Carbon
    {
        return ($source->starts_at ?? $source->paid_at ?? $source->created_at)->copy()
            ->addMonths(PlanAccessService::PLAN_RULES['pro']['duration_months']);
    }

    private function alreadyCredited(Order $source, ?int $exceptOrderId = null): bool
    {
        return Order::where('upgrade_from_order_id', $source->id)
            ->grantedUpgrade()
            ->when($exceptOrderId, fn ($q) => $q->where('id', '!=', $exceptOrderId))
            ->exists();
    }

    private function hold(Order $order): void
    {
        $at = $order->paid_at ?? now();
        // starts_at = expires_at = lúc trả tiền nên mọi nơi xét quyền đều coi đơn này đã hết hạn.
        $order->forceFill([
            'reconciliation_status' => Order::RECONCILIATION_UPGRADE_HOLD,
            'starts_at' => $at,
            'expires_at' => $at,
            'invitation_id' => null,
        ])->save();
        $order->unsetRelation('invitation');

        AuditLogger::log(
            'order.upgrade_held',
            'order',
            $order->id,
            "Đơn nâng cấp #{$order->order_code} đã nhận tiền nhưng đơn Plus gốc không còn hợp lệ — chưa cấp quyền, cần admin hoàn tiền hoặc xử lý.",
            ['source_order_id' => $order->upgrade_from_order_id, 'amount' => $order->amount]
        );
    }
}
