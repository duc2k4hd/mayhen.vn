<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PartnerShop;
use App\Models\PartnerShopPayment;
use App\Services\PartnerShop\PartnerShopBillingService;
use App\Services\PartnerShop\PartnerShopEntitlementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AdminPartnerShopController extends Controller
{
    public function __construct(
        protected PartnerShopEntitlementService $entitlement,
        protected PartnerShopBillingService $billing
    ) {}

    /**
     * GET /admin/partner-shops — Quản trị gian hàng đối tác, bộ lọc & đối soát phí.
     */
    public function index(Request $request): View
    {
        $filter = (string) $request->query('filter', 'all');
        $search = trim((string) $request->query('q', ''));
        $nowUtc = now()->utc();
        $expiringSoonCutoff = $nowUtc->copy()->addDays(3);

        $query = PartnerShop::with(['owner:id,name,email', 'payments' => static fn ($q) => $q->latest('id')->limit(3)])
            ->withCount(['products', 'orders']);

        if ($search !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
            $query->where(static function ($q) use ($like): void {
                $q->where('name', 'like', $like)
                    ->orWhere('slug', 'like', $like)
                    ->orWhereHas('owner', static fn ($oq) => $oq->where('name', 'like', $like)->orWhere('email', 'like', $like))
                    ->orWhereHas('payments', static fn ($pq) => $pq->where('request_code', 'like', $like)->orWhere('provider_transaction_id', 'like', $like));
            });
        }

        if ($filter === 'active') {
            $query->publiclyVisible($nowUtc);
        } elseif ($filter === 'locked') {
            $query->where('is_locked', true);
        } elseif ($filter === 'expired') {
            $query->where('is_locked', false)->where(static function ($q) use ($nowUtc): void {
                $q->where(static fn ($p) => $p->whereNotNull('current_period_ends_at')->where('current_period_ends_at', '<=', $nowUtc))
                    ->orWhere(static fn ($t) => $t->whereNull('current_period_ends_at')->where(static fn ($t2) => $t2->whereNull('trial_ends_at')->orWhere('trial_ends_at', '<=', $nowUtc)));
            });
        } elseif ($filter === 'expiring_soon') {
            $query->publiclyVisible($nowUtc)->where(static function ($q) use ($expiringSoonCutoff): void {
                $q->where(static fn ($p) => $p->whereNotNull('current_period_ends_at')->where('current_period_ends_at', '<=', $expiringSoonCutoff))
                    ->orWhere(static fn ($t) => $t->whereNull('current_period_ends_at')->whereNotNull('trial_ends_at')->where('trial_ends_at', '<=', $expiringSoonCutoff));
            });
        } elseif ($filter === 'pending_reconcile') {
            $query->whereHas('payments', static fn ($pq) => $pq->whereIn('status', [PartnerShopPayment::STATUS_PENDING, PartnerShopPayment::STATUS_AMOUNT_MISMATCH]));
        }

        $shops = $query->latest('id')->paginate(20)->withQueryString();
        $pendingPayments = PartnerShopPayment::with(['shop:id,name,slug', 'user:id,name,email'])
            ->whereIn('status', [PartnerShopPayment::STATUS_PENDING, PartnerShopPayment::STATUS_AMOUNT_MISMATCH])
            ->latest('id')
            ->limit(25)
            ->get();

        return view('admin.pages.partner-shops.index', [
            'shops' => $shops,
            'pendingPayments' => $pendingPayments,
            'entitlement' => $this->entitlement,
            'bankConfig' => $this->billing->getBankTransferConfig(),
            'filter' => $filter,
            'search' => $search,
        ]);
    }

    /**
     * GET /admin/partner-shops/{id} — Chi tiết gian hàng, lịch sử phí & lịch sử thao tác.
     */
    public function show(int $id): View
    {
        $shop = PartnerShop::withTrashed()
            ->with(['owner:id,name,email', 'periods.payment', 'payments.confirmedBy:id,name', 'auditLogs.actor:id,name,email'])
            ->findOrFail($id);

        return view('admin.pages.partner-shops.show', [
            'shop' => $shop,
            'status' => $this->entitlement->describeStatus($shop),
            'entitlement' => $this->entitlement,
        ]);
    }

    /**
     * POST /admin/partner-shops/{id}/lock — Khóa gian hàng (ưu tiên cao hơn thời hạn).
     */
    public function lock(Request $request, int $id): RedirectResponse
    {
        $shop = PartnerShop::findOrFail($id);
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ], ['reason.required' => 'Vui lòng nhập lý do khóa gian hàng.']);

        $this->entitlement->lockShop($shop, $request->user(), $validated['reason']);

        return back()->with('success', "Đã khóa gian hàng '{$shop->name}'.");
    }

    /**
     * POST /admin/partner-shops/{id}/unlock — Mở khóa gian hàng (kiểm tra lại hạn thực tế).
     */
    public function unlock(Request $request, int $id): RedirectResponse
    {
        $shop = PartnerShop::findOrFail($id);
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ], ['reason.required' => 'Vui lòng nhập lý do mở khóa gian hàng.']);

        $this->entitlement->unlockShop($shop, $request->user(), $validated['reason']);

        return back()->with('success', "Đã mở khóa gian hàng '{$shop->name}'.");
    }

    /**
     * POST /admin/partner-shops/payments/{paymentId}/confirm — Xác nhận đối soát tiền thủ công.
     */
    public function confirmPayment(Request $request, int $paymentId): RedirectResponse
    {
        $payment = PartnerShopPayment::findOrFail($paymentId);
        $validated = $request->validate([
            'received_amount_vnd' => ['required', 'integer', 'min:1'],
            'provider_transaction_id' => ['nullable', 'string', 'max:120'],
            'paid_at' => ['nullable', 'date'],
            'admin_note' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'received_amount_vnd.required' => 'Vui lòng nhập số tiền thực nhận (VND).',
            'admin_note.required' => 'Vui lòng ghi chú đối soát trước khi xác nhận.',
        ]);

        // Nếu chưa có thời điểm giao dịch đáng tin cậy thì dùng thời điểm quản trị viên xác nhận
        $verifiedPaidAt = ! empty($validated['paid_at'])
            ? Carbon::parse($validated['paid_at'], PartnerShop::TIMEZONE)->utc()
            : now()->utc();

        $res = $this->billing->settlePayment(
            requestCode: $payment->request_code,
            receivedAmountVnd: (int) $validated['received_amount_vnd'],
            providerTransactionId: $validated['provider_transaction_id'] ?? null,
            verifiedPaidAtUtc: $verifiedPaidAt,
            source: 'manual_admin',
            confirmedByAdmin: $request->user(),
            adminNote: $validated['admin_note']
        );

        return back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }
}
