<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\Order;
use App\Models\Partner;
use App\Models\PartnerCommission;
use App\Models\User;

/**
 * Hoa hồng giới thiệu: khách nhập mã đối tác khi thanh toán → đơn có tiền về thì tạo một khoản "chờ duyệt".
 * Admin quyết toán ở trang hoa hồng; hoàn tiền thì OrderRefundService thu hồi.
 */
class PartnerReferralService
{
    /** Tìm đối tác theo mã; null nếu mã sai, chưa được duyệt, bị khóa hoặc là mã của chính người mua. */
    public function resolve(string $code, User $buyer): ?Partner
    {
        $partner = Partner::where('partner_code', strtoupper(trim($code)))->first();

        return $partner && $this->eligible($partner, $buyer) ? $partner : null;
    }

    /** Mã điền sẵn ở trang thanh toán: từ link giới thiệu của studio, hoặc studio đã làm thiệp này. */
    public function suggestedCode(User $buyer, ?Invitation $invitation = null): string
    {
        $code = (string) (session('partner_referral_code') ?: $invitation?->wedding?->partner?->partner_code);

        return $code !== '' ? (string) $this->resolve($code, $buyer)?->partner_code : '';
    }

    /** Gọi sau khi đơn đã được cấp quyền. Mỗi đơn tối đa một khoản hoa hồng. */
    public function recordForPaidOrder(Order $order): void
    {
        $partner = $order->referral_partner_id ? Partner::find($order->referral_partner_id) : null;
        $buyer = $order->user;
        if (! $partner || ! $buyer || ! $this->eligible($partner, $buyer)
            || PartnerCommission::where('order_id', $order->id)->exists()) {
            return;
        }

        // Tính trên tiền khách thực trả (đã trừ mã giảm giá), làm tròn xuống đồng.
        $amount = (int) floor((int) $order->amount * (float) $partner->commission_rate / 100);
        if ($amount <= 0) {
            return;
        }

        PartnerCommission::create([
            'partner_id' => $partner->id,
            'order_id' => $order->id,
            'wedding_id' => $order->invitation?->wedding_id,
            'amount' => $amount,
            'type' => 'commission',
            'status' => 'pending',
            'description' => "Hoa hồng {$partner->commission_rate}% đơn #{$order->order_code}",
        ]);
    }

    /**
     * Gợi ý hạng theo doanh số giới thiệu gần đây. Không tự đổi hạng hay tỷ lệ hoa hồng.
     *
     * @return array{tier: string, revenue: int, days: int}
     */
    public function suggestTier(Partner $partner): array
    {
        $rules = config('partner.tier_suggestion');
        $revenue = (int) Order::where('referral_partner_id', $partner->id)
            ->where('status', 'paid')
            ->where('paid_at', '>=', now()->subDays($rules['window_days']))
            ->sum('amount');

        $tier = match (true) {
            $revenue >= $rules['platinum'] => 'platinum',
            $revenue >= $rules['gold'] => 'gold',
            default => 'silver',
        };

        return ['tier' => $tier, 'revenue' => $revenue, 'days' => $rules['window_days']];
    }

    private function eligible(Partner $partner, User $buyer): bool
    {
        $sameEmail = $partner->email !== '' && strcasecmp((string) $partner->email, (string) $buyer->email) === 0;
        $partnerPhone = preg_replace('/\D/', '', (string) $partner->phone);
        $samePhone = $partnerPhone !== '' && $partnerPhone === preg_replace('/\D/', '', (string) $buyer->phone);

        return $partner->hasStudioAccess()
            && (int) $partner->user_id !== (int) $buyer->id
            && ! $sameEmail
            && ! $samePhone;
    }
}
