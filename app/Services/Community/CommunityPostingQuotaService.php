<?php

declare(strict_types=1);

namespace App\Services\Community;

use App\Models\CommunityPartnerSubscription;
use App\Models\CommunityPost;
use App\Models\User;
use App\Services\PlanAccessService;
use Carbon\Carbon;

/**
 * Single Source of Truth cho quyền & hạn mức đăng bài trên Cộng Đồng Mây Hẹn:
 * 1. Admin: Không giới hạn bài, kèm 1 link, xuất bản ngay.
 * 2. Gói Đối tác 299.000đ/tháng (còn hạn): ĐĂNG KHÔNG GIỚI HẠN BÀI + kèm 1 link + xuất bản ngay + huy hiệu Đối tác.
 * 3. Tài khoản Gói Pro: 20 bài/tháng miễn phí thêm + kèm 1 link + xuất bản ngay.
 * 4. Tài khoản Gói Plus: 5 bài/tháng miễn phí thêm + kèm 1 link + xuất bản ngay.
 * 5. Tài khoản Miễn phí (hoặc Plus/Pro đã hết lượt tháng): Trả lẻ trực tiếp qua SePay VietQR:
 *    - 10.000đ/bài: KHÔNG kèm link web khác.
 *    - 20.000đ/bài: Kèm tối đa 1 link web an toàn.
 */
class CommunityPostingQuotaService
{
    public function __construct(
        protected PlanAccessService $planAccess
    ) {}

    /**
     * Lấy trạng thái quyền & hạn mức đăng bài hiện tại của tài khoản.
     *
     * @return array{
     *     is_logged_in: bool,
     *     can_publish_now: bool,
     *     active_mode: string,
     *     active_mode_label: string,
     *     has_partner_monthly: bool,
     *     partner_expires_at: ?Carbon,
     *     partner_days_left: int,
     *     account_plan_slug: string,
     *     monthly_limit: ?int,
     *     monthly_used: int,
     *     monthly_remaining: ?int,
     *     allows_external_link_in_included_quota: bool,
     *     pricing: array{partner_monthly_vnd: int, single_no_link_vnd: int, single_with_link_vnd: int}
     * }
     */
    public function summarizeForUser(?User $user): array
    {
        $pricing = [
            'partner_monthly_vnd' => (int) config('community.partner_monthly_vnd', 299000),
            'single_no_link_vnd' => (int) config('community.single_no_link_vnd', 10000),
            'single_with_link_vnd' => (int) config('community.single_with_link_vnd', 20000),
        ];

        if (! $user instanceof User || $user->isLocked()) {
            return [
                'is_logged_in' => false,
                'can_publish_now' => false,
                'active_mode' => 'guest',
                'active_mode_label' => 'Đăng nhập để đăng bài',
                'has_partner_monthly' => false,
                'partner_expires_at' => null,
                'partner_days_left' => 0,
                'account_plan_slug' => 'free',
                'monthly_limit' => 0,
                'monthly_used' => 0,
                'monthly_remaining' => 0,
                'allows_external_link_in_included_quota' => false,
                'pricing' => $pricing,
            ];
        }

        if ($user->isAdmin()) {
            return [
                'is_logged_in' => true,
                'can_publish_now' => true,
                'active_mode' => CommunityPost::TIER_ADMIN,
                'active_mode_label' => 'Quản trị viên (Không giới hạn • 1 link)',
                'has_partner_monthly' => true,
                'partner_expires_at' => null,
                'partner_days_left' => 999,
                'account_plan_slug' => 'pro',
                'monthly_limit' => null,
                'monthly_used' => 0,
                'monthly_remaining' => null,
                'allows_external_link_in_included_quota' => true,
                'pricing' => $pricing,
            ];
        }

        // 1. Kiểm tra Gói Đối tác 299k/tháng còn hiệu lực
        $activeSub = $this->getActivePartnerSubscription($user);
        if ($activeSub !== null) {
            $daysLeft = max(1, (int) now()->diffInDays($activeSub->expires_at, false) + 1);

            return [
                'is_logged_in' => true,
                'can_publish_now' => true,
                'active_mode' => CommunityPost::TIER_PARTNER_MONTHLY,
                'active_mode_label' => "Gói Đối tác 299k/tháng (Không giới hạn • Còn {$daysLeft} ngày)",
                'has_partner_monthly' => true,
                'partner_expires_at' => $activeSub->expires_at,
                'partner_days_left' => $daysLeft,
                'account_plan_slug' => $this->resolveUserPlanSlug($user),
                'monthly_limit' => null,
                'monthly_used' => $this->countUsedThisMonth($user, CommunityPost::TIER_PARTNER_MONTHLY),
                'monthly_remaining' => null,
                'allows_external_link_in_included_quota' => true,
                'pricing' => $pricing,
            ];
        }

        // 2. Kiểm tra gói tài khoản Pro (20 bài/tháng) hoặc Plus (5 bài/tháng)
        $planSlug = $this->resolveUserPlanSlug($user);
        if ($planSlug === 'pro') {
            $limit = (int) config('community.quotas.pro_monthly_posts', 20);
            $used = $this->countUsedThisMonth($user, CommunityPost::TIER_PLAN_PRO);
            $remaining = max(0, $limit - $used);

            return [
                'is_logged_in' => true,
                'can_publish_now' => $remaining > 0,
                'active_mode' => $remaining > 0 ? CommunityPost::TIER_PLAN_PRO : 'pay_per_post',
                'active_mode_label' => $remaining > 0
                    ? "Gói Pro — Còn {$remaining}/{$limit} bài tháng này (kèm 1 link)"
                    : "Gói Pro đã dùng hết {$limit}/{$limit} bài tháng này — Có thể trả lẻ 10k/20k hoặc nâng cấp Đối tác 299k",
                'has_partner_monthly' => false,
                'partner_expires_at' => null,
                'partner_days_left' => 0,
                'account_plan_slug' => 'pro',
                'monthly_limit' => $limit,
                'monthly_used' => $used,
                'monthly_remaining' => $remaining,
                'allows_external_link_in_included_quota' => $remaining > 0,
                'pricing' => $pricing,
            ];
        }

        if ($planSlug === 'plus') {
            $limit = (int) config('community.quotas.plus_monthly_posts', 5);
            $used = $this->countUsedThisMonth($user, CommunityPost::TIER_PLAN_PLUS);
            $remaining = max(0, $limit - $used);

            return [
                'is_logged_in' => true,
                'can_publish_now' => $remaining > 0,
                'active_mode' => $remaining > 0 ? CommunityPost::TIER_PLAN_PLUS : 'pay_per_post',
                'active_mode_label' => $remaining > 0
                    ? "Gói Plus — Còn {$remaining}/{$limit} bài tháng này (kèm 1 link)"
                    : "Gói Plus đã dùng hết {$limit}/{$limit} bài tháng này — Có thể trả lẻ 10k/20k hoặc nâng cấp Đối tác 299k",
                'has_partner_monthly' => false,
                'partner_expires_at' => null,
                'partner_days_left' => 0,
                'account_plan_slug' => 'plus',
                'monthly_limit' => $limit,
                'monthly_used' => $used,
                'monthly_remaining' => $remaining,
                'allows_external_link_in_included_quota' => $remaining > 0,
                'pricing' => $pricing,
            ];
        }

        // 3. Tài khoản miễn phí (Free / Premium) -> Trả lẻ 10k (không link) / 20k (1 link) hoặc mua Gói Đối tác 299k/tháng
        return [
            'is_logged_in' => true,
            'can_publish_now' => false,
            'active_mode' => 'pay_per_post',
            'active_mode_label' => 'Đăng lẻ 10k (không link) / 20k (1 link) hoặc Đối tác 299k/tháng',
            'has_partner_monthly' => false,
            'partner_expires_at' => null,
            'partner_days_left' => 0,
            'account_plan_slug' => $planSlug,
            'monthly_limit' => 0,
            'monthly_used' => 0,
            'monthly_remaining' => 0,
            'allows_external_link_in_included_quota' => false,
            'pricing' => $pricing,
        ];
    }

    /**
     * Quyết định phương thức thanh toán / xuất bản cho 1 bài đăng mới của người dùng.
     *
     * @return array{
     *     billing_tier: string,
     *     requires_payment: bool,
     *     fee_amount: int,
     *     allows_external_link: bool,
     *     is_partner_featured: bool
     * }
     */
    public function resolvePostingBilling(User $user, string $requestedSinglePackage = 'single_10k', bool $hasExternalLinkInput = false): array
    {
        $summary = $this->summarizeForUser($user);

        if ($summary['active_mode'] === CommunityPost::TIER_ADMIN) {
            return [
                'billing_tier' => CommunityPost::TIER_ADMIN,
                'requires_payment' => false,
                'fee_amount' => 0,
                'allows_external_link' => true,
                'is_partner_featured' => true,
            ];
        }

        if ($summary['active_mode'] === CommunityPost::TIER_PARTNER_MONTHLY) {
            return [
                'billing_tier' => CommunityPost::TIER_PARTNER_MONTHLY,
                'requires_payment' => false,
                'fee_amount' => 0,
                'allows_external_link' => true,
                'is_partner_featured' => true,
            ];
        }

        if ($summary['active_mode'] === CommunityPost::TIER_PLAN_PRO && ($summary['monthly_remaining'] ?? 0) > 0) {
            return [
                'billing_tier' => CommunityPost::TIER_PLAN_PRO,
                'requires_payment' => false,
                'fee_amount' => 0,
                'allows_external_link' => true,
                'is_partner_featured' => false,
            ];
        }

        if ($summary['active_mode'] === CommunityPost::TIER_PLAN_PLUS && ($summary['monthly_remaining'] ?? 0) > 0) {
            return [
                'billing_tier' => CommunityPost::TIER_PLAN_PLUS,
                'requires_payment' => false,
                'fee_amount' => 0,
                'allows_external_link' => true,
                'is_partner_featured' => false,
            ];
        }

        // Trả lẻ theo bài: 10.000đ (không link) hoặc 20.000đ (kèm 1 link web)
        $is20k = $requestedSinglePackage === CommunityPost::TIER_SINGLE_20K || $hasExternalLinkInput;

        return [
            'billing_tier' => $is20k ? CommunityPost::TIER_SINGLE_20K : CommunityPost::TIER_SINGLE_10K,
            'requires_payment' => true,
            'fee_amount' => $is20k
                ? (int) config('community.single_with_link_vnd', 20000)
                : (int) config('community.single_no_link_vnd', 10000),
            'allows_external_link' => $is20k,
            'is_partner_featured' => false,
        ];
    }

    public function getActivePartnerSubscription(User $user): ?CommunityPartnerSubscription
    {
        return CommunityPartnerSubscription::query()
            ->where('user_id', $user->id)
            ->currentlyActive()
            ->orderByDesc('expires_at')
            ->first();
    }

    protected function countUsedThisMonth(User $user, string $billingTier): int
    {
        $startOfMonth = now()->startOfMonth();

        return CommunityPost::withTrashed()
            ->where('user_id', $user->id)
            ->where('billing_tier', $billingTier)
            ->where('created_at', '>=', $startOfMonth)
            ->where('status', '!=', CommunityPost::STATUS_REJECTED)
            ->count();
    }

    protected function resolveUserPlanSlug(User $user): string
    {
        // Đồng bộ hết hạn trước khi kiểm tra để không cấp nhầm quota gói đã hết hạn
        $this->planAccess->syncExpiredUserPlanIfNeeded($user);
        $slug = $this->planAccess->normalizeTier($user->current_plan_slug ?? 'premium');

        if (in_array($slug, ['plus', 'pro'], true)) {
            if ($user->plan_expires_at === null || $user->plan_expires_at->isFuture()) {
                return $slug;
            }
        }

        return 'free';
    }
}
