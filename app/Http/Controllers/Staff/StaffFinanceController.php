<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderReconciliation;
use App\Models\PartnerCommission;
use App\Models\User;
use App\Services\AdminRbacService;
use App\Services\AuditLogger;
use App\Services\Payments\TinoPayGatewayService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class StaffFinanceController extends Controller
{
    public function __construct(
        protected AdminRbacService $rbac
    ) {}

    /**
     * Danh sách Đơn hàng VietQR & Đối chiếu cổng thanh toán trực tiếp.
     */
    public function orders(Request $request, TinoPayGatewayService $gateway): View
    {
        /** @var User $user */
        $user = $request->user();
        $status = (string) $request->input('status', 'all');
        $q = trim((string) $request->input('q', ''));

        $query = Order::with(['user:id,name,email', 'plan:id,name'])->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q): void {
                $sub->where('order_code', 'like', "%{$q}%")
                    ->orWhere('provider_transaction_id', 'like', "%{$q}%")
                    ->orWhereHas('user', function ($u) use ($q): void {
                        $u->where('name', 'like', "%{$q}%")
                            ->orWhere('email', 'like', "%{$q}%");
                    });
            });
        }

        $orders = $query->paginate(20)->withQueryString();
        $counts = [
            'all' => Order::count(),
            'pending' => Order::where('status', 'pending')->count(),
            'paid' => Order::where('status', 'paid')->count(),
            'refunded' => Order::where('status', 'refunded')->count(),
        ];

        $activeGateway = $gateway->getActiveGateway();

        return view('staff.pages.finance.orders', [
            'orders' => $orders,
            'counts' => $counts,
            'status' => $status,
            'q' => $q,
            'canReconcile' => $this->rbac->hasPermission($user, 'finance.reconcile'),
            'canRefund' => $this->rbac->hasPermission($user, 'finance.refund'),
            'canQueryGateway' => $gateway->canQueryApi(),
            'activeGatewayLabel' => $gateway->getGatewayLabel($activeGateway),
        ]);
    }

    /**
     * Đối soát trực tiếp giao dịch đơn hàng qua API cổng thanh toán đang bật (SePay / TinoPay).
     */
    public function verifyGateway(Request $request, int $id, TinoPayGatewayService $gateway): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $order = Order::with(['plan', 'user', 'invitation'])->findOrFail($id);

        $result = $gateway->reconcileOrderWithGateway($order, $user, 'staff');

        AuditLogger::log(
            'staff_order_gateway_verify',
            'Order',
            $order->id,
            "Kiểm tra GD API cho đơn {$order->order_code}: ".($result['message'] ?? 'Hoàn tất'),
            ['portal' => 'staff', 'matched' => (bool) ($result['matched'] ?? false), 'is_paid' => (bool) ($result['is_paid'] ?? false)]
        );

        $flashType = ($result['flash_type'] ?? 'info') === 'success' ? 'success' : 'error';

        return back()->with($flashType, (string) ($result['message'] ?? 'Đã hoàn tất kiểm tra giao dịch cổng thanh toán.'));
    }

    /**
     * Đối soát 4-Eyes: Xem phiếu đề xuất & tạo đề xuất mới (luôn ở trạng thái Chờ Super Admin duyệt).
     */
    public function reconciliations(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $status = (string) $request->input('status', 'all');

        $query = OrderReconciliation::with([
            'order:id,order_code,amount,status',
            'creator:id,name',
            'approver:id,name',
        ])->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $reconciliations = $query->paginate(20)->withQueryString();
        $counts = [
            'all' => OrderReconciliation::count(),
            'pending' => OrderReconciliation::where('status', 'pending')->count(),
            'approved' => OrderReconciliation::whereIn('status', ['approved', 'completed'])->count(),
            'rejected' => OrderReconciliation::where('status', 'rejected')->count(),
        ];

        return view('staff.pages.finance.reconciliations', [
            'reconciliations' => $reconciliations,
            'counts' => $counts,
            'status' => $status,
            'prefillOrderCode' => trim((string) $request->input('order_code', '')),
            'canReconcile' => $this->rbac->hasPermission($user, 'finance.reconcile'),
            'canRefund' => $this->rbac->hasPermission($user, 'finance.refund'),
        ]);
    }

    /**
     * Lập đề xuất Đối soát / Hoàn tiền chuẩn 4-Eyes (Bắt buộc status = pending để Admin duyệt).
     */
    public function storeReconciliation(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'order_code' => ['required', 'string', 'max:64'],
            'action_type' => ['required', 'in:manual_approval,amount_mismatch_resolution,refund_request'],
            'reference_code' => ['required', 'string', 'min:4', 'max:100'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'reconciliation_note' => ['required', 'string', 'min:6', 'max:500'],
        ], [
            'order_code.required' => 'Vui lòng nhập mã đơn hàng cần đối soát.',
            'reference_code.required' => 'Vui lòng nhập mã giao dịch / mã tham chiếu ngân hàng.',
            'reconciliation_note.required' => 'Vui lòng ghi rõ lý do và bằng chứng đối soát.',
        ]);

        $actionType = (string) $validated['action_type'];
        if ($actionType === 'refund_request' && ! $this->rbac->hasPermission($user, 'finance.refund')) {
            abort(403, 'Tài khoản của bạn chưa được cấp quyền lập yêu cầu hoàn tiền (finance.refund).');
        }
        if ($actionType !== 'refund_request' && ! $this->rbac->hasPermission($user, 'finance.reconcile')) {
            abort(403, 'Tài khoản của bạn chưa được cấp quyền lập phiếu đối soát (finance.reconcile).');
        }

        $order = Order::where('order_code', trim((string) $validated['order_code']))->first();
        if (! $order) {
            return back()->withInput()->withErrors([
                'order_code' => 'Không tìm thấy đơn hàng với mã đã nhập.',
            ]);
        }

        $reconciliation = OrderReconciliation::create([
            'order_id' => $order->id,
            'creator_id' => $user->id,
            'approver_id' => null,
            'action_type' => $actionType,
            'status' => 'pending',
            'amount' => (int) $order->amount,
            'reference_code' => trim((string) $validated['reference_code']),
            'bank_name' => ! empty($validated['bank_name']) ? trim((string) $validated['bank_name']) : null,
            'reconciliation_note' => trim((string) $validated['reconciliation_note']),
            'metadata' => [
                'submitted_from' => 'staff_portal',
                'submitted_by_role' => $user->role,
            ],
        ]);

        $order->forceFill(['reconciliation_status' => 'pending'])->save();

        AuditLogger::log(
            'staff_reconciliation_proposed',
            'OrderReconciliation',
            $reconciliation->id,
            "Lập đề xuất 4-Eyes ({$actionType}) cho đơn {$order->order_code} chờ Admin phê duyệt.",
            [
                'portal' => 'staff',
                'order_code' => $order->order_code,
                'reference_code' => $reconciliation->reference_code,
                'action_type' => $actionType,
            ]
        );

        return back()->with('success', "Đã lập phiếu đề xuất đối soát #{$reconciliation->id} cho đơn {$order->order_code} (Chờ Super Admin duyệt).");
    }

    /**
     * Danh sách Hóa đơn VAT & Lập phiếu yêu cầu xuất hóa đơn.
     */
    public function invoices(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $status = (string) $request->input('status', 'all');

        $query = Invoice::with(['order:id,order_code,amount,status', 'issuer:id,name'])->latest();
        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $invoices = $query->paginate(20)->withQueryString();
        $counts = [
            'all' => Invoice::count(),
            'pending' => Invoice::where('status', Invoice::STATUS_PENDING)->count(),
            'issued' => Invoice::where('status', Invoice::STATUS_ISSUED)->count(),
        ];

        return view('staff.pages.finance.invoices', [
            'invoices' => $invoices,
            'counts' => $counts,
            'status' => $status,
            'canReconcile' => $this->rbac->hasPermission($user, 'finance.reconcile'),
        ]);
    }

    /**
     * Lập hóa đơn nháp/chờ xuất cho đơn hàng đã thanh toán.
     */
    public function storeInvoice(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'order_code' => ['required', 'string', 'max:64'],
            'customer_name' => ['required', 'string', 'max:150'],
            'customer_email' => ['nullable', 'email', 'max:150'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'company_name' => ['nullable', 'string', 'max:200'],
            'tax_id' => ['nullable', 'string', 'max:50'],
            'company_address' => ['nullable', 'string', 'max:255'],
            'vat_rate' => ['nullable', 'integer', 'in:0,8,10'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'order_code.required' => 'Vui lòng nhập mã đơn hàng cần xuất hóa đơn.',
            'customer_name.required' => 'Vui lòng nhập tên người mua / đơn vị.',
        ]);

        $order = Order::with('user:id,email,phone')->where('order_code', trim((string) $validated['order_code']))->first();
        if (! $order) {
            return back()->withInput()->withErrors([
                'order_code' => 'Không tìm thấy mã đơn hàng này.',
            ]);
        }

        $vatRate = (int) ($validated['vat_rate'] ?? 0);
        $totalAmount = (int) $order->amount;
        $subtotal = $vatRate > 0 ? (int) round($totalAmount / (1 + $vatRate / 100)) : $totalAmount;
        $vatAmount = max(0, $totalAmount - $subtotal);

        $invoiceNumber = 'INV-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
        $customerEmail = ! empty($validated['customer_email'])
            ? trim((string) $validated['customer_email'])
            : (string) ($order->user?->email ?? '');

        $invoice = Invoice::create([
            'order_id' => $order->id,
            'invoice_number' => $invoiceNumber,
            'customer_name' => trim((string) $validated['customer_name']),
            'customer_email' => $customerEmail,
            'customer_phone' => ! empty($validated['customer_phone']) ? trim((string) $validated['customer_phone']) : $order->user?->phone,
            'company_name' => ! empty($validated['company_name']) ? trim((string) $validated['company_name']) : null,
            'tax_id' => ! empty($validated['tax_id']) ? trim((string) $validated['tax_id']) : null,
            'company_address' => ! empty($validated['company_address']) ? trim((string) $validated['company_address']) : null,
            'subtotal_amount' => $subtotal,
            'vat_rate' => $vatRate,
            'vat_amount' => $vatAmount,
            'total_amount' => $totalAmount,
            'status' => Invoice::STATUS_PENDING,
            'payment_method' => $order->payment_method ?? 'vietqr',
            'notes' => ! empty($validated['notes']) ? trim((string) $validated['notes']) : null,
            'issued_by' => $user->id,
        ]);

        AuditLogger::log(
            'staff_invoice_created',
            'Invoice',
            $invoice->id,
            "Lập hồ sơ hóa đơn {$invoice->invoice_number} cho đơn {$order->order_code}.",
            ['portal' => 'staff', 'order_code' => $order->order_code]
        );

        return back()->with('success', "Đã tạo hồ sơ hóa đơn {$invoice->invoice_number} (Chờ phát hành).");
    }

    /**
     * Sổ đối soát Hoa hồng Cộng tác viên / Studio (Chỉ đọc, không chi trả trực tiếp).
     */
    public function commissions(Request $request): View
    {
        $status = (string) $request->input('status', 'all');

        $query = PartnerCommission::with([
            'partner:id,user_id,business_name',
            'partner.user:id,name,email',
            'order:id,order_code,amount',
        ])->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $commissions = $query->paginate(20)->withQueryString();
        $totals = [
            'pending_count' => PartnerCommission::where('status', 'pending')->count(),
            'pending_sum' => (float) PartnerCommission::where('status', 'pending')->sum('amount'),
            'paid_count' => PartnerCommission::where('status', 'paid')->count(),
            'paid_sum' => (float) PartnerCommission::where('status', 'paid')->sum('amount'),
        ];

        return view('staff.pages.finance.commissions', [
            'commissions' => $commissions,
            'totals' => $totals,
            'status' => $status,
        ]);
    }
}
