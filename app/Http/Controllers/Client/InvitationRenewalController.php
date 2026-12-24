<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\Plan;
use App\Services\InvitationLifecycleService;
use App\Services\PlanAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvitationRenewalController extends Controller
{
    public function __construct(
        protected InvitationLifecycleService $lifecycleService,
        protected PlanAccessService $planAccess
    ) {}

    private function rank(string $slug): int
    {
        return PlanAccessService::TIER_RANK[$this->planAccess->normalizeTier($slug)];
    }

    private function activePlanRank(): int
    {
        return $this->rank($this->planAccess->getAccountActivePlanSlug(auth()->user()));
    }

    /**
     * Lấy thông tin trạng thái vòng đời hạn dùng và danh sách gói gia hạn của thiệp cưới.
     */
    public function lifecycle(int $id): JsonResponse
    {
        $invitation = Invitation::with('wedding')->findOrFail($id);
        abort_unless($invitation->isOwner(), 403, 'Bạn không có quyền quản lý thiệp cưới này.');

        $statusData = $this->lifecycleService->getLifecycleStatus($invitation);

        // Đang có gói Plus/Pro: gói đó (hoặc thấp hơn) không phải mua lại, chỉ dùng 1 lượt tạo thiệp.
        $active = $this->activePlanRank();
        $statusData['renewal_options'] = collect($statusData['renewal_options'])
            ->filter(fn (array $o): bool => $this->rank($o['slug']) >= $active || $active < 2)
            ->map(fn (array $o): array => $active >= 2 && $this->rank($o['slug']) === $active
                ? ['formatted_price' => '0đ · dùng 1 lượt', 'type_label' => 'Gói Đang Dùng', 'is_upgrade' => false] + $o
                : $o)
            ->values()->all();

        return response()->json([
            'success' => true,
            'invitation_id' => $invitation->id,
            'slug' => $invitation->slug,
            'title' => $invitation->title,
            'lifecycle' => $statusData,
        ]);
    }

    /**
     * Khởi tạo yêu cầu gia hạn hoặc chuyển hướng đến cổng thanh toán VietQR.
     */
    public function initiateRenewal(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
        ], [
            'plan_id.required' => 'Vui lòng chọn gói gia hạn mong muốn.',
            'plan_id.exists' => 'Gói dịch vụ không tồn tại trên hệ thống.',
        ]);

        $invitation = Invitation::with('wedding')->findOrFail($id);
        abort_unless($invitation->isOwner(), 403, 'Bạn không có quyền gia hạn thiệp cưới này.');

        $plan = Plan::where('is_active', true)->findOrFail($validated['plan_id']);
        $slug = strtolower(trim((string) $plan->slug));
        if (! in_array($slug, ['plus', 'pro'], true) || (int) $plan->price <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Chỉ hỗ trợ gia hạn theo chu kỳ cố định: Gói Plus (6 tháng) hoặc Gói Pro (1 năm).',
            ], 422);
        }

        // Gói đang dùng đã đủ: gia hạn thẳng bằng 1 lượt (trang thanh toán sẽ chặn vì tài khoản đã có gói).
        if ($this->activePlanRank() >= max(2, $this->rank($slug))) {
            $error = $this->planAccess->attachInvitationToActivePlan($request->user(), $invitation);
            if ($error !== null) {
                return response()->json(['success' => false, 'message' => $error], 422);
            }
            session()->flash('success', 'Đã gia hạn thiệp đến '.$invitation->expires_at->format('d/m/Y').' bằng 1 lượt trong gói đang dùng.');

            return response()->json(['success' => true, 'message' => 'Đã gia hạn thiệp.', 'plan_name' => $plan->name, 'checkout_url' => route('account.invitations')]);
        }

        // Tạo URL thanh toán kèm liên kết invitation_id
        $checkoutUrl = route('checkout.show', [
            'planSlug' => $plan->slug,
            'invitation_id' => $invitation->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Khởi tạo yêu cầu gia hạn gói {$plan->name} thành công.",
            'plan_name' => $plan->name,
            'checkout_url' => $checkoutUrl,
        ]);
    }
}
