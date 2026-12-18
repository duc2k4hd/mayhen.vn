<?php

declare(strict_types=1);

namespace App\Http\Controllers\PartnerCenter;

use App\Http\Controllers\Controller;
use App\Models\PartnerShop;
use App\Models\PartnerShopCustomerNote;
use App\Models\PartnerShopOrder;
use App\Models\PartnerShopPromotion;
use App\Models\PartnerShopReview;
use App\Models\PartnerShopStaff;
use App\Models\PartnerShopSupportTicket;
use App\Models\User;
use App\Services\PartnerShop\PartnerCenterAccessService;
use App\Services\PartnerShop\PartnerShopCsvService;
use App\Services\PartnerShop\PartnerShopEntitlementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Quản lý Đơn hàng, Khách hàng, Đánh giá, Khuyến mãi và Nhân viên trong Partner Center.
 */
class PartnerOperationsController extends Controller
{
    /**
     * Luồng chuyển trạng thái đơn hàng hợp lệ ở backend (Mục 8).
     *
     * @var array<string, list<string>>
     */
    private const ALLOWED_TRANSITIONS = [
        PartnerShopOrder::STATUS_PENDING => [PartnerShopOrder::STATUS_CONFIRMED, PartnerShopOrder::STATUS_SHIPPING, PartnerShopOrder::STATUS_CANCELLED],
        PartnerShopOrder::STATUS_CONFIRMED => [PartnerShopOrder::STATUS_SHIPPING, PartnerShopOrder::STATUS_COMPLETED, PartnerShopOrder::STATUS_CANCELLED],
        PartnerShopOrder::STATUS_SHIPPING => [PartnerShopOrder::STATUS_COMPLETED, PartnerShopOrder::STATUS_CANCELLED],
        PartnerShopOrder::STATUS_COMPLETED => [],
        PartnerShopOrder::STATUS_CANCELLED => [],
        PartnerShopOrder::STATUS_REFUNDED => [],
    ];

    public function __construct(
        protected PartnerShopEntitlementService $entitlement,
        protected PartnerCenterAccessService $access,
        protected PartnerShopCsvService $csv
    ) {}

    /**
     * @return array{shop: PartnerShop, actor_role: string, is_owner: bool, staff: mixed, permissions: list<string>}
     */
    protected function ctx(Request $request): array
    {
        return $request->attributes->get('partner_context');
    }

    // ==================== ĐƠN HÀNG ====================

    public function orders(Request $request): View
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        $query = PartnerShopOrder::query()
            ->with('items')
            ->where('partner_shop_id', $shop->id);

        if ($code = trim((string) $request->query('q', ''))) {
            $query->where(fn ($q) => $q->where('order_code', 'like', "%{$code}%")->orWhere('buyer_name', 'like', "%{$code}%")->orWhere('buyer_phone', 'like', "%{$code}%"));
        }

        if ($st = trim((string) $request->query('status', ''))) {
            $query->where('status', $st);
        }

        if ($from = $request->query('from')) {
            $query->whereDate('created_at', '>=', (string) $from);
        }
        if ($to = $request->query('to')) {
            $query->whereDate('created_at', '<=', (string) $to);
        }

        return view('client.pages.partner-center.orders.index', [
            'ctx' => $ctx,
            'shop' => $shop,
            'status' => $this->entitlement->resolveStatus($shop),
            'orders' => $query->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function showOrder(Request $request, int $id): View
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        $order = PartnerShopOrder::query()
            ->with('items')
            ->where('partner_shop_id', $shop->id)
            ->where('id', $id)
            ->firstOrFail();

        return view('client.pages.partner-center.orders.show', [
            'ctx' => $ctx,
            'shop' => $shop,
            'status' => $this->entitlement->resolveStatus($shop),
            'order' => $order,
            'allowedTransitions' => self::ALLOWED_TRANSITIONS[$order->status] ?? [],
        ]);
    }

    public function printOrder(Request $request, int $id): View
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        $order = PartnerShopOrder::query()
            ->with('items')
            ->where('partner_shop_id', $shop->id)
            ->where('id', $id)
            ->firstOrFail();

        return view('client.pages.partner-center.orders.print', [
            'shop' => $shop,
            'order' => $order,
        ]);
    }

    public function updateOrder(Request $request, int $id): RedirectResponse
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        $order = PartnerShopOrder::query()
            ->where('partner_shop_id', $shop->id)
            ->where('id', $id)
            ->firstOrFail();

        // Tuyệt đối không cho Partner tự đặt payment_status = paid hoặc sửa total_vnd/subtotal_vnd
        $validated = $request->validate([
            'status' => ['nullable', 'in:pending,confirmed,shipping,completed,cancelled'],
            'shipping_carrier' => ['nullable', 'string', 'max:100'],
            'tracking_code' => ['nullable', 'string', 'max:100'],
            'seller_note' => ['nullable', 'string', 'max:500'],
            'internal_note' => ['nullable', 'string', 'max:1000'],
            'cancel_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $newStatus = $validated['status'] ?? $order->status;
        if ($newStatus !== $order->status) {
            $allowed = self::ALLOWED_TRANSITIONS[$order->status] ?? [];
            if (! in_array($newStatus, $allowed, true)) {
                return back()->withErrors(['status' => "Không thể chuyển đơn từ trạng thái '{$order->statusLabel()}' sang '{$newStatus}'."]);
            }
        }

        $history = is_array($order->status_history_json) ? $order->status_history_json : [];
        if ($newStatus !== $order->status) {
            $history[] = [
                'from' => $order->status,
                'to' => $newStatus,
                'actor' => $request->user()->name,
                'note' => $validated['cancel_reason'] ?? $validated['seller_note'] ?? null,
                'at' => now()->toIso8601String(),
            ];
        }

        $before = ['status' => $order->status, 'tracking_code' => $order->tracking_code];
        $order->update([
            'status' => $newStatus,
            'shipping_carrier' => $validated['shipping_carrier'] ?? $order->shipping_carrier,
            'tracking_code' => $validated['tracking_code'] ?? $order->tracking_code,
            'seller_note' => $validated['seller_note'] ?? $order->seller_note,
            'internal_note' => $validated['internal_note'] ?? $order->internal_note,
            'cancel_reason' => $newStatus === PartnerShopOrder::STATUS_CANCELLED ? ($validated['cancel_reason'] ?? $order->cancel_reason) : $order->cancel_reason,
            'status_history_json' => $history,
        ]);

        $this->access->recordAudit($shop, $request->user(), $ctx['actor_role'], 'order_updated', 'partner_shop_order', $order->id, null, $before, ['status' => $order->status, 'tracking_code' => $order->tracking_code], 'success', $request);

        return back()->with('success', "Đã cập nhật đơn hàng {$order->order_code}.");
    }

    public function exportOrders(Request $request): StreamedResponse
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        $orders = PartnerShopOrder::query()
            ->where('partner_shop_id', $shop->id)
            ->latest('id')
            ->limit(2000)
            ->get();

        $rows = [];
        foreach ($orders as $o) {
            $rows[] = [
                $o->order_code,
                $o->created_at?->format('d/m/Y H:i') ?? '',
                $o->buyer_name,
                $o->buyer_phone,
                $o->shipping_address,
                $o->total_vnd,
                $o->statusLabel(),
                $o->shipping_carrier ?? '',
                $o->tracking_code ?? '',
            ];
        }

        return $this->csv->streamCsv(
            "don-hang-{$shop->slug}-".now()->format('Ymd').'.csv',
            ['Mã đơn', 'Ngày đặt', 'Khách hàng', 'Số điện thoại', 'Địa chỉ giao hàng', 'Tổng tiền (VND)', 'Trạng thái', 'Đơn vị vận chuyển', 'Mã vận đơn'],
            $rows
        );
    }

    // ==================== KHÁCH HÀNG ĐÃ GIAO DỊCH ====================

    public function customers(Request $request): View
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        $query = PartnerShopOrder::query()
            ->where('partner_shop_id', $shop->id)
            ->selectRaw('buyer_phone, MAX(buyer_name) as buyer_name, MAX(buyer_user_id) as buyer_user_id, COUNT(*) as order_count, SUM(total_vnd) as total_spent_vnd, MAX(created_at) as last_order_at')
            ->groupBy('buyer_phone');

        if ($search = trim((string) $request->query('q', ''))) {
            $query->havingRaw('MAX(buyer_name) LIKE ? OR buyer_phone LIKE ?', ["%{$search}%", "%{$search}%"]);
        }

        $customers = $query->orderByDesc('last_order_at')->paginate(25)->withQueryString();
        $notes = PartnerShopCustomerNote::query()
            ->where('partner_shop_id', $shop->id)
            ->pluck('note', 'customer_key')
            ->all();

        return view('client.pages.partner-center.customers', [
            'ctx' => $ctx,
            'shop' => $shop,
            'status' => $this->entitlement->resolveStatus($shop),
            'customers' => $customers,
            'notes' => $notes,
        ]);
    }

    public function saveCustomerNote(Request $request): RedirectResponse
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        $validated = $request->validate([
            'customer_phone' => ['required', 'string', 'max:30'],
            'customer_name' => ['nullable', 'string', 'max:160'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        // Chỉ cho phép ghi chú khách hàng ĐÃ TỪNG GIAO DỊCH tại chính gian hàng này
        $hasOrder = PartnerShopOrder::query()
            ->where('partner_shop_id', $shop->id)
            ->where('buyer_phone', $validated['customer_phone'])
            ->exists();
        if (! $hasOrder) {
            abort(404, 'Khách hàng không tồn tại trong lịch sử giao dịch của gian hàng.');
        }

        PartnerShopCustomerNote::updateOrCreate(
            ['partner_shop_id' => $shop->id, 'customer_key' => $validated['customer_phone']],
            [
                'customer_name' => $validated['customer_name'] ?? null,
                'customer_phone' => $validated['customer_phone'],
                'note' => $validated['note'] ?? null,
                'updated_by' => $request->user()->id,
            ]
        );

        return back()->with('success', 'Đã lưu ghi chú chăm sóc khách hàng.');
    }

    // ==================== ĐÁNH GIÁ ====================

    public function reviews(Request $request): View
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        $query = PartnerShopReview::query()
            ->with('product:id,name,slug')
            ->where('partner_shop_id', $shop->id);

        if ($rating = (int) $request->query('rating', 0)) {
            $query->where('rating', $rating);
        }

        return view('client.pages.partner-center.reviews', [
            'ctx' => $ctx,
            'shop' => $shop,
            'status' => $this->entitlement->resolveStatus($shop),
            'reviews' => $query->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function replyReview(Request $request, int $id): RedirectResponse
    {
        $ctx = $this->ctx($request);
        $review = PartnerShopReview::query()
            ->where('partner_shop_id', $ctx['shop']->id)
            ->where('id', $id)
            ->firstOrFail();

        $validated = $request->validate([
            'seller_reply' => ['required', 'string', 'min:2', 'max:2000'],
        ]);

        $review->update([
            'seller_reply' => trim($validated['seller_reply']),
            'replied_at' => now(),
            'replied_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Đã gửi phản hồi đánh giá.');
    }

    public function reportReview(Request $request, int $id): RedirectResponse
    {
        $ctx = $this->ctx($request);
        $review = PartnerShopReview::query()
            ->where('partner_shop_id', $ctx['shop']->id)
            ->where('id', $id)
            ->firstOrFail();

        $validated = $request->validate([
            'report_reason' => ['required', 'string', 'min:5', 'max:400'],
        ]);

        $review->update([
            'is_reported' => true,
            'report_reason' => trim($validated['report_reason']),
            'reported_at' => now(),
        ]);

        PartnerShopSupportTicket::create([
            'partner_shop_id' => $ctx['shop']->id,
            'user_id' => $request->user()->id,
            'type' => PartnerShopSupportTicket::TYPE_VIOLATION,
            'subject' => "Báo cáo đánh giá vi phạm #{$review->id}",
            'message' => trim($validated['report_reason']),
            'status' => PartnerShopSupportTicket::STATUS_OPEN,
        ]);

        return back()->with('success', 'Đã gửi báo cáo đánh giá vi phạm tới ban quản trị.');
    }

    // ==================== KHUYẾN MÃI ====================

    public function promotions(Request $request): View
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        return view('client.pages.partner-center.promotions', [
            'ctx' => $ctx,
            'shop' => $shop,
            'status' => $this->entitlement->resolveStatus($shop),
            'promotions' => PartnerShopPromotion::query()->where('partner_shop_id', $shop->id)->latest('id')->paginate(20),
        ]);
    }

    public function storePromotion(Request $request): RedirectResponse
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:160'],
            'code' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/'],
            'type' => ['required', 'in:percent,fixed'],
            'discount_value' => ['required', 'integer', 'min:1'],
            'max_discount_vnd' => ['nullable', 'integer', 'min:0'],
            'min_order_vnd' => ['nullable', 'integer', 'min:0'],
            'budget_vnd' => ['nullable', 'integer', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        $code = strtoupper(trim($validated['code']));
        if (PartnerShopPromotion::query()->where('partner_shop_id', $shop->id)->where('code', $code)->exists()) {
            return back()->withInput()->withErrors(['code' => "Mã khuyến mãi {$code} đã tồn tại trong gian hàng."]);
        }

        if ($validated['type'] === 'percent' && (int) $validated['discount_value'] > 90) {
            return back()->withInput()->withErrors(['discount_value' => 'Mức giảm theo phần trăm tối đa là 90%.']);
        }

        PartnerShopPromotion::create([
            'partner_shop_id' => $shop->id,
            'name' => trim($validated['name']),
            'code' => $code,
            'type' => $validated['type'],
            'discount_value' => (int) $validated['discount_value'],
            'max_discount_vnd' => $validated['max_discount_vnd'] ?? null,
            'min_order_vnd' => (int) ($validated['min_order_vnd'] ?? 0),
            'budget_vnd' => $validated['budget_vnd'] ?? null,
            'usage_limit' => $validated['usage_limit'] ?? null,
            'starts_at' => $validated['starts_at'] ?? null,
            'ends_at' => $validated['ends_at'] ?? null,
            'is_active' => true,
        ]);

        return redirect()->route('partner_center.promotions')->with('success', "Đã tạo chương trình khuyến mãi {$code}.");
    }

    public function togglePromotion(Request $request, int $id): RedirectResponse
    {
        $ctx = $this->ctx($request);
        $promo = PartnerShopPromotion::query()
            ->where('partner_shop_id', $ctx['shop']->id)
            ->where('id', $id)
            ->firstOrFail();

        $promo->update(['is_active' => ! $promo->is_active]);

        return back()->with('success', $promo->is_active ? 'Đã bật khuyến mãi.' : 'Đã tạm dừng khuyến mãi.');
    }

    public function destroyPromotion(Request $request, int $id): RedirectResponse
    {
        $ctx = $this->ctx($request);
        $promo = PartnerShopPromotion::query()
            ->where('partner_shop_id', $ctx['shop']->id)
            ->where('id', $id)
            ->firstOrFail();

        $promo->delete();

        return back()->with('success', 'Đã xóa chương trình khuyến mãi.');
    }

    // ==================== NHÂN VIÊN GIAN HÀNG (OWNER ONLY) ====================

    public function staff(Request $request): View
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        return view('client.pages.partner-center.staff', [
            'ctx' => $ctx,
            'shop' => $shop,
            'status' => $this->entitlement->resolveStatus($shop),
            'staffMembers' => PartnerShopStaff::query()->with('user:id,name,email')->where('partner_shop_id', $shop->id)->latest('id')->get(),
            'rolePresets' => PartnerShopStaff::ROLE_PRESETS,
            'allPermissions' => PartnerShopStaff::ALL_PERMISSIONS,
        ]);
    }

    public function inviteStaff(Request $request): RedirectResponse
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        $validated = $request->validate([
            'email' => ['required', 'email'],
            'role_key' => ['required', 'in:'.implode(',', array_keys(PartnerShopStaff::ROLE_PRESETS))],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string'],
        ]);

        $targetUser = User::query()->where('email', strtolower(trim($validated['email'])))->first();
        if (! $targetUser) {
            return back()->withInput()->withErrors(['email' => 'Email này chưa đăng ký tài khoản trên hệ thống.']);
        }
        if ($targetUser->id === $shop->user_id) {
            return back()->withInput()->withErrors(['email' => 'Đây là tài khoản chủ sở hữu gian hàng.']);
        }

        // Chỉ whitelist quyền thuộc phạm vi Partner Center — tuyệt đối cấm quyền admin/system
        $allowedKeys = array_keys(PartnerShopStaff::ALL_PERMISSIONS);
        $perms = ! empty($validated['permissions'])
            ? array_values(array_intersect($validated['permissions'], $allowedKeys))
            : PartnerShopStaff::ROLE_PRESETS[$validated['role_key']]['permissions'];

        $staff = PartnerShopStaff::updateOrCreate(
            ['partner_shop_id' => $shop->id, 'user_id' => $targetUser->id],
            [
                'role_key' => $validated['role_key'],
                'permissions_json' => $perms,
                'status' => PartnerShopStaff::STATUS_ACTIVE,
                'invited_by' => $request->user()->id,
                'revoked_at' => null,
            ]
        );

        $this->access->recordAudit($shop, $request->user(), $ctx['actor_role'], 'staff_invited', 'partner_shop_staff', $staff->id, "Cấp quyền nhân viên cho {$targetUser->email}", null, ['role_key' => $staff->role_key, 'permissions' => $perms], 'success', $request);

        return redirect()->route('partner_center.staff')->with('success', "Đã cấp quyền nhân viên cho {$targetUser->email}.");
    }

    public function updateStaff(Request $request, int $id): RedirectResponse
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        $staff = PartnerShopStaff::query()
            ->where('partner_shop_id', $shop->id)
            ->where('id', $id)
            ->firstOrFail();

        $validated = $request->validate([
            'role_key' => ['required', 'in:'.implode(',', array_keys(PartnerShopStaff::ROLE_PRESETS))],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string'],
            'status' => ['required', 'in:active,disabled,revoked'],
        ]);

        $allowedKeys = array_keys(PartnerShopStaff::ALL_PERMISSIONS);
        $perms = ! empty($validated['permissions'])
            ? array_values(array_intersect($validated['permissions'], $allowedKeys))
            : PartnerShopStaff::ROLE_PRESETS[$validated['role_key']]['permissions'];

        $before = ['role_key' => $staff->role_key, 'status' => $staff->status, 'permissions' => $staff->permissions_json];
        $staff->update([
            'role_key' => $validated['role_key'],
            'permissions_json' => $perms,
            'status' => $validated['status'],
            'revoked_at' => $validated['status'] === PartnerShopStaff::STATUS_REVOKED ? now() : null,
        ]);

        $this->access->recordAudit($shop, $request->user(), $ctx['actor_role'], 'staff_updated', 'partner_shop_staff', $staff->id, 'Cập nhật quyền nhân viên', $before, ['role_key' => $staff->role_key, 'status' => $staff->status], 'success', $request);

        return redirect()->route('partner_center.staff')->with('success', 'Đã cập nhật quyền nhân viên.');
    }

    public function revokeStaff(Request $request, int $id): RedirectResponse
    {
        $ctx = $this->ctx($request);
        $shop = $ctx['shop'];

        $staff = PartnerShopStaff::query()
            ->where('partner_shop_id', $shop->id)
            ->where('id', $id)
            ->firstOrFail();

        $staff->update([
            'status' => PartnerShopStaff::STATUS_REVOKED,
            'revoked_at' => now(),
        ]);

        $this->access->recordAudit($shop, $request->user(), $ctx['actor_role'], 'staff_revoked', 'partner_shop_staff', $staff->id, 'Thu hồi quyền nhân viên tức thì', null, ['status' => 'revoked'], 'success', $request);

        return redirect()->route('partner_center.staff')->with('success', 'Đã thu hồi quyền truy cập của nhân viên (có hiệu lực ngay lập tức).');
    }
}
