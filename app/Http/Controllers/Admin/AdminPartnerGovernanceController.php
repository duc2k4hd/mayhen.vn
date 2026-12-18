<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PartnerShop;
use App\Models\PartnerShopAuditLog;
use App\Models\PartnerShopOrder;
use App\Models\PartnerShopPayment;
use App\Models\PartnerShopPeriod;
use App\Models\PartnerShopProduct;
use App\Models\PartnerShopSupportTicket;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\PartnerShop\PartnerCenterAccessService;
use App\Services\PartnerShop\PartnerShopAnalyticsService;
use App\Services\PartnerShop\PartnerShopBillingService;
use App\Services\PartnerShop\PartnerShopCsvService;
use App\Services\PartnerShop\PartnerShopEntitlementService;
use App\Services\PartnerShop\PartnerShopNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Hệ thống Quản trị Đối tác toàn diện tại `/admin/partners/*` (Mục 13 & Mục 14).
 */
class AdminPartnerGovernanceController extends Controller
{
    public function __construct(
        protected PartnerShopEntitlementService $entitlement,
        protected PartnerShopBillingService $billing,
        protected PartnerShopAnalyticsService $analytics,
        protected PartnerCenterAccessService $access,
        protected PartnerShopNotificationService $notifier,
        protected PartnerShopCsvService $csv
    ) {}

    public function index(Request $request): View
    {
        $query = PartnerShop::withTrashed()
            ->with('owner:id,name,email,is_locked')
            ->withCount(['products', 'orders'])
            ->withSum(['orders as gmv_vnd' => static fn ($q) => $q->where('status', PartnerShopOrder::STATUS_COMPLETED)], 'total_vnd')
            ->withSum(['payments as fee_paid_vnd' => static fn ($q) => $q->where('status', PartnerShopPayment::STATUS_PAID)], 'amount_vnd');

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhereHas('owner', static fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            });
        }

        $filter = (string) $request->query('filter', 'all');
        $now = $this->entitlement->nowUtc();
        if ($filter === 'locked') {
            $query->where('is_locked', true);
        } elseif ($filter === 'active') {
            $query->publiclyVisible($now);
        } elseif ($filter === 'expired') {
            $query->where('is_locked', false)->whereNull('deleted_at')
                ->where(function ($q) use ($now): void {
                    $q->where(fn ($p) => $p->whereNotNull('current_period_ends_at')->where('current_period_ends_at', '<=', $now))
                        ->orWhere(fn ($t) => $t->whereNull('current_period_ends_at')->where(fn ($t2) => $t2->whereNull('trial_ends_at')->orWhere('trial_ends_at', '<=', $now)));
                });
        } elseif ($filter === 'pending_moderation') {
            $query->where('moderation_status', 'pending');
        }

        $shops = $query->latest('id')->paginate(20)->withQueryString();
        $global = $this->analytics->getAdminGlobalAnalytics();

        return view('admin.pages.partners.governance.index', [
            'shops' => $shops,
            'global' => $global,
            'entitlement' => $this->entitlement,
            'filter' => $filter,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $shops = PartnerShop::withTrashed()
            ->with('owner:id,name,email')
            ->withCount(['products', 'orders'])
            ->withSum(['orders as gmv_vnd' => static fn ($q) => $q->where('status', PartnerShopOrder::STATUS_COMPLETED)], 'total_vnd')
            ->withSum(['payments as fee_paid_vnd' => static fn ($q) => $q->where('status', PartnerShopPayment::STATUS_PAID)], 'amount_vnd')
            ->latest('id')
            ->get();

        $rows = [];
        foreach ($shops as $s) {
            $st = $this->entitlement->resolveStatus($s);
            $rows[] = [
                $s->id,
                $s->name,
                $s->slug,
                $s->owner?->name ?? '',
                $s->owner?->email ?? '',
                $s->first_registered_at?->format('d/m/Y H:i') ?? '',
                $st['expires_at_vn'] ?? '',
                $st['label'],
                $s->moderation_status ?? 'approved',
                $s->is_locked ? 'Đang khóa' : 'Bình thường',
                $s->products_count,
                $s->orders_count,
                (int) ($s->gmv_vnd ?? 0),
                (int) ($s->fee_paid_vnd ?? 0),
            ];
        }

        return $this->csv->streamCsv(
            'danh-sach-doi-tac-'.now()->format('Ymd').'.csv',
            ['ID', 'Gian hàng', 'Slug', 'Chủ sở hữu', 'Email', 'Ngày ĐK', 'Hết hạn', 'Trạng thái kỳ', 'Kiểm duyệt', 'Khóa Admin', 'Sản phẩm', 'Đơn hàng', 'Doanh thu bán hàng (GMV)', 'Phí dịch vụ đã đóng'],
            $rows
        );
    }

    public function create(): View
    {
        $eligibleUsers = User::query()
            ->where('is_locked', false)
            ->orderByDesc('id')
            ->limit(100)
            ->get(['id', 'name', 'email']);

        return view('admin.pages.partners.governance.create', [
            'users' => $eligibleUsers,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'slug' => ['nullable', 'string', 'max:120'],
            'public_phone' => ['nullable', 'string', 'max:30'],
            'public_email' => ['nullable', 'email', 'max:160'],
            'public_address' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $owner = User::findOrFail((int) $validated['user_id']);
        $shop = $this->entitlement->registerShop($owner, $validated);

        $this->access->recordAudit($shop, $request->user(), 'admin:'.$request->user()->role, 'admin_partner_created', 'partner_shop', $shop->id, 'Admin khởi tạo gian hàng đối tác', null, ['name' => $shop->name, 'user_id' => $owner->id], 'success', $request);
        AuditLogger::log('ADMIN_PARTNER_CREATED', 'partner_shop', $shop->id, "Tạo gian hàng đối tác {$shop->name} cho {$owner->email}");

        return redirect()->route('admin.partners.show', $shop->id)->with('success', "Đã khởi tạo gian hàng {$shop->name}.");
    }

    public function show(int $id): View
    {
        $shop = PartnerShop::withTrashed()->with(['owner', 'lockedByAdmin'])->findOrFail($id);
        $status = $this->entitlement->resolveStatus($shop);
        $metrics = $this->analytics->getPartnerMetrics($shop, '30d');

        return view('admin.pages.partners.governance.show', [
            'shop' => $shop,
            'status' => $status,
            'metrics' => $metrics,
            'periods' => $shop->periods()->limit(10)->get(),
            'payments' => $shop->payments()->limit(10)->get(),
        ]);
    }

    public function products(int $id): View
    {
        $shop = PartnerShop::withTrashed()->with('owner')->findOrFail($id);
        $products = PartnerShopProduct::query()->with('category:id,name')->where('partner_shop_id', $shop->id)->latest('id')->paginate(25);

        return view('admin.pages.partners.governance.subpage', [
            'shop' => $shop,
            'status' => $this->entitlement->resolveStatus($shop),
            'tab' => 'products',
            'items' => $products,
        ]);
    }

    public function categories(int $id): View
    {
        $shop = PartnerShop::withTrashed()->with('owner')->findOrFail($id);
        $categories = $shop->categories()->with('parent:id,name')->withCount('products')->get();

        return view('admin.pages.partners.governance.subpage', [
            'shop' => $shop,
            'status' => $this->entitlement->resolveStatus($shop),
            'tab' => 'categories',
            'items' => $categories,
        ]);
    }

    public function orders(int $id): View
    {
        $shop = PartnerShop::withTrashed()->with('owner')->findOrFail($id);
        $orders = PartnerShopOrder::query()->with('items')->where('partner_shop_id', $shop->id)->latest('id')->paginate(25);

        return view('admin.pages.partners.governance.subpage', [
            'shop' => $shop,
            'status' => $this->entitlement->resolveStatus($shop),
            'tab' => 'orders',
            'items' => $orders,
        ]);
    }

    public function staff(int $id): View
    {
        $shop = PartnerShop::withTrashed()->with('owner')->findOrFail($id);
        $staff = $shop->staffMembers()->with('user:id,name,email')->get();

        return view('admin.pages.partners.governance.subpage', [
            'shop' => $shop,
            'status' => $this->entitlement->resolveStatus($shop),
            'tab' => 'staff',
            'items' => $staff,
        ]);
    }

    public function billing(int $id): View
    {
        $shop = PartnerShop::withTrashed()->with('owner')->findOrFail($id);

        return view('admin.pages.partners.governance.subpage', [
            'shop' => $shop,
            'status' => $this->entitlement->resolveStatus($shop),
            'tab' => 'billing',
            'items' => $shop->payments()->paginate(20),
            'periods' => $shop->periods()->get(),
        ]);
    }

    public function activity(int $id): View
    {
        $shop = PartnerShop::withTrashed()->with('owner')->findOrFail($id);
        $logs = PartnerShopAuditLog::query()->with('actor:id,name,email')->where('partner_shop_id', $shop->id)->latest('id')->paginate(30);

        return view('admin.pages.partners.governance.subpage', [
            'shop' => $shop,
            'status' => $this->entitlement->resolveStatus($shop),
            'tab' => 'activity',
            'items' => $logs,
        ]);
    }

    // ==================== CÁC TRANG QUẢN TRỊ TỔNG HỢP ====================

    public function subscriptions(): View
    {
        $periods = PartnerShopPeriod::query()
            ->with(['shop:id,name,slug,is_locked', 'payment:id,request_code,amount_vnd,status'])
            ->latest('id')
            ->paginate(30);

        return view('admin.pages.partners.governance.subscriptions', [
            'periods' => $periods,
            'entitlement' => $this->entitlement,
        ]);
    }

    public function payments(Request $request): View
    {
        $query = PartnerShopPayment::query()->with(['shop:id,name,slug', 'user:id,name,email']);
        if ($st = trim((string) $request->query('status', ''))) {
            $query->where('status', $st);
        }

        return view('admin.pages.partners.governance.payments', [
            'payments' => $query->latest('id')->paginate(30)->withQueryString(),
        ]);
    }

    public function reports(): View
    {
        $tickets = PartnerShopSupportTicket::query()
            ->with(['shop:id,name,slug', 'user:id,name,email'])
            ->latest('id')
            ->paginate(30);

        return view('admin.pages.partners.governance.reports', [
            'tickets' => $tickets,
        ]);
    }

    public function resolveReport(Request $request, int $ticketId): RedirectResponse
    {
        $ticket = PartnerShopSupportTicket::findOrFail($ticketId);
        $validated = $request->validate([
            'status' => ['required', 'in:open,in_progress,resolved,closed'],
            'admin_reply' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        $ticket->update([
            'status' => $validated['status'],
            'admin_reply' => trim($validated['admin_reply']),
            'resolved_by' => $request->user()->id,
            'resolved_at' => in_array($validated['status'], ['resolved', 'closed'], true) ? now() : null,
        ]);

        $this->notifier->pushInAppNotification(
            $ticket->partner_shop_id,
            'admin',
            "Phản hồi yêu cầu #{$ticket->id}: {$ticket->subject}",
            trim($validated['admin_reply']),
            route('partner_center.support')
        );

        return back()->with('success', "Đã cập nhật xử lý yêu cầu #{$ticket->id}.");
    }

    public function analytics(): View
    {
        return view('admin.pages.partners.governance.analytics', [
            'global' => $this->analytics->getAdminGlobalAnalytics(),
        ]);
    }

    public function settings(): View
    {
        return view('admin.pages.partners.governance.settings', [
            'bankConfig' => $this->billing->getBankTransferConfig(),
            'monthlyFeeVnd' => PartnerShop::MONTHLY_FEE_VND,
            'trialHours' => PartnerShop::TRIAL_HOURS,
            'autoApprove' => (bool) PlatformSetting::getValue('partner_shop', 'auto_approve', true),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'auto_approve' => ['nullable', 'boolean'],
            'broadcast_title' => ['nullable', 'string', 'max:200'],
            'broadcast_body' => ['nullable', 'string', 'max:2000'],
        ]);

        PlatformSetting::setValue('partner_shop', 'auto_approve', $request->boolean('auto_approve'));

        if (! empty($validated['broadcast_title']) && ! empty($validated['broadcast_body'])) {
            $shopIds = PartnerShop::query()->whereNull('deleted_at')->pluck('id');
            foreach ($shopIds as $sid) {
                $this->notifier->pushInAppNotification(
                    (int) $sid,
                    'admin',
                    trim($validated['broadcast_title']),
                    trim($validated['broadcast_body']),
                    route('partner_center.notifications')
                );
            }
        }

        AuditLogger::log('ADMIN_PARTNER_SETTINGS_UPDATED', 'platform_setting', null, 'Cập nhật cấu hình dịch vụ Gian hàng Đối tác');

        return back()->with('success', 'Đã lưu cấu hình dịch vụ đối tác.');
    }

    // ==================== THAO TÁC QUẢN TRỊ NHẠY CẢM (CÓ AUDIT & LÝ DO) ====================

    public function lock(Request $request, int $id): RedirectResponse
    {
        $shop = PartnerShop::withTrashed()->findOrFail($id);
        $validated = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);

        $shop->update([
            'is_locked' => true,
            'locked_reason' => trim($validated['reason']),
            'locked_at' => now(),
            'locked_by' => $request->user()->id,
        ]);
        $this->entitlement->clearShopCache($shop);

        $this->access->recordAudit($shop, $request->user(), 'admin:'.$request->user()->role, 'admin_locked_shop', 'partner_shop', $shop->id, $validated['reason'], ['is_locked' => false], ['is_locked' => true], 'success', $request);
        AuditLogger::log('PARTNER_SHOP_LOCKED', 'partner_shop', $shop->id, "Khóa gian hàng {$shop->name}: {$validated['reason']}");

        return back()->with('success', "Đã khóa gian hàng {$shop->name}.");
    }

    public function unlock(Request $request, int $id): RedirectResponse
    {
        $shop = PartnerShop::withTrashed()->findOrFail($id);
        $validated = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:500']]);

        $shop->update([
            'is_locked' => false,
            'locked_reason' => null,
            'locked_at' => null,
            'locked_by' => null,
        ]);
        $this->entitlement->clearShopCache($shop);

        $this->access->recordAudit($shop, $request->user(), 'admin:'.$request->user()->role, 'admin_unlocked_shop', 'partner_shop', $shop->id, $validated['reason'], ['is_locked' => true], ['is_locked' => false], 'success', $request);
        AuditLogger::log('PARTNER_SHOP_UNLOCKED', 'partner_shop', $shop->id, "Mở khóa gian hàng {$shop->name}: {$validated['reason']}");

        return back()->with('success', "Đã mở khóa gian hàng {$shop->name}.");
    }

    public function moderate(Request $request, int $id): RedirectResponse
    {
        $shop = PartnerShop::withTrashed()->findOrFail($id);
        $validated = $request->validate([
            'moderation_status' => ['required', 'in:pending,approved,rejected,needs_review'],
            'moderation_note' => ['nullable', 'string', 'max:500'],
        ]);

        $before = ['moderation_status' => $shop->moderation_status];
        $shop->update([
            'moderation_status' => $validated['moderation_status'],
            'moderation_note' => $validated['moderation_note'] ?? null,
        ]);

        $this->access->recordAudit($shop, $request->user(), 'admin:'.$request->user()->role, 'admin_moderated_shop', 'partner_shop', $shop->id, $validated['moderation_note'] ?? null, $before, ['moderation_status' => $shop->moderation_status], 'success', $request);

        return back()->with('success', 'Đã cập nhật trạng thái kiểm duyệt gian hàng.');
    }

    /**
     * Điều chỉnh kỳ dịch vụ trong trường hợp đặc biệt (Mục 13):
     * Lưu nguồn `manual_admin`, KHÔNG tạo giao dịch thanh toán giả!
     */
    public function adjustPeriod(Request $request, int $id): RedirectResponse
    {
        $shop = PartnerShop::withTrashed()->findOrFail($id);
        $validated = $request->validate([
            'ends_at' => ['required', 'date', 'after:now'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $appTz = (string) config('app.timezone', PartnerShop::TIMEZONE);
        $startsAt = now()->setTimezone($appTz);
        $endsAt = Carbon::parse($validated['ends_at'], PartnerShop::TIMEZONE)->setTimezone($appTz);

        DB::transaction(function () use ($shop, $startsAt, $endsAt, $validated, $request): void {
            $before = ['current_period_ends_at' => $shop->current_period_ends_at?->toIso8601String()];

            PartnerShopPeriod::create([
                'partner_shop_id' => $shop->id,
                'source' => PartnerShopPeriod::SOURCE_MANUAL_ADMIN,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'payment_id' => null, // Không tạo giao dịch thanh toán giả
                'meta_json' => [
                    'granted_by_admin_id' => $request->user()->id,
                    'reason' => trim($validated['reason']),
                    'complimentary' => true,
                ],
            ]);

            $shop->update([
                'current_period_starts_at' => $startsAt,
                'current_period_ends_at' => $endsAt,
            ]);

            $this->access->recordAudit($shop, $request->user(), 'admin:'.$request->user()->role, 'admin_period_adjusted', 'partner_shop', $shop->id, $validated['reason'], $before, ['current_period_ends_at' => $endsAt->toIso8601String()], 'success', $request);
            AuditLogger::log('PARTNER_SHOP_PERIOD_ADJUSTED', 'partner_shop', $shop->id, "Điều chỉnh kỳ dịch vụ gian hàng {$shop->name} tới {$endsAt->format('d/m/Y H:i')}: {$validated['reason']}");
        });

        $this->entitlement->clearShopCache($shop);

        return back()->with('success', 'Đã điều chỉnh kỳ dịch vụ thành công (nguồn cấp quyền: manual_admin).');
    }

    public function confirmPayment(Request $request, int $paymentId): RedirectResponse
    {
        $payment = PartnerShopPayment::findOrFail($paymentId);
        $validated = $request->validate([
            'provider_transaction_id' => ['nullable', 'string', 'max:120'],
            'admin_note' => ['required', 'string', 'min:4', 'max:500'],
        ]);

        $res = $this->billing->settlePayment(
            requestCode: $payment->request_code,
            receivedAmountVnd: (int) $payment->amount_vnd,
            providerTransactionId: $validated['provider_transaction_id'] ?: ('MANUAL-'.$payment->request_code),
            verifiedPaidAtUtc: now()->utc(),
            source: 'manual_admin',
            confirmedByAdmin: $request->user(),
            adminNote: trim($validated['admin_note'])
        );

        return back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }
}
