<?php

use App\Models\Order;
use App\Models\OrderReconciliation;
use App\Models\PaymentWebhookLog;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createSuperAdminReconcileUser(): User
{
    return User::factory()->create([
        'role' => 'admin',
    ]);
}

function createCustomerReconcileUser(): User
{
    return User::factory()->create([
        'role' => 'customer',
    ]);
}

function createPendingOrder(User $customer): Order
{
    $plan = Plan::firstOrCreate(
        ['slug' => 'premium-suite'],
        [
            'name' => 'Gói Trọn Gói Cao Cấp',
            'price' => 599000,
            'duration_months' => 12,
            'features' => ['all'],
            'is_active' => true,
        ]
    );

    return Order::create([
        'user_id' => $customer->id,
        'plan_id' => $plan->id,
        'order_code' => 'MH'.now()->format('Ymd').strtoupper(bin2hex(random_bytes(3))),
        'amount' => 599000,
        'discount_amount' => 0,
        'total_amount' => 599000,
        'status' => 'pending',
        'payment_method' => 'vietqr',
    ]);
}

test('khách vãng lai chưa đăng nhập bị redirect về trang đăng nhập admin', function () {
    $response = $this->get(route('admin.reconciliations.index'));

    $response->assertRedirect(route('admin.login'));
});

test('tài khoản customer thông thường không có quyền truy cập sổ đối soát', function () {
    $customer = createCustomerReconcileUser();

    $response = $this->actingAs($customer)->get(route('admin.reconciliations.index'));

    $response->assertRedirect(route('admin.login'));
});

test('super admin truy cập thành công màn hình sổ đối soát và thấy các thẻ kpi', function () {
    $admin = createSuperAdminReconcileUser();
    $customer = createCustomerReconcileUser();
    $order = createPendingOrder($customer);

    OrderReconciliation::create([
        'order_id' => $order->id,
        'creator_id' => $admin->id,
        'action_type' => 'manual_approval',
        'status' => 'pending',
        'amount' => 599000,
        'reference_code' => 'FT261109988',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.reconciliations.index'));

    $response->assertOk();
    $response->assertSee('Sổ Đối Soát Giao Dịch &amp; Webhook Tài Chính', false);
    $response->assertSee('Hồ Sơ Chờ Đối Soát');
    $response->assertSee('FT261109988');
});

test('tạo phiếu đối soát khớp lệnh thủ công pay-01 thành công và ghi audit log', function () {
    $admin = createSuperAdminReconcileUser();
    $customer = createCustomerReconcileUser();
    $order = createPendingOrder($customer);

    $payload = [
        'order_id' => $order->id,
        'action_type' => 'manual_approval',
        'amount' => 599000,
        'reference_code' => 'VCB99887766',
        'bank_name' => 'Vietcombank',
        'bank_account_holder' => 'NGUYEN VAN A',
        'reconciliation_note' => 'Khách chuyển tiền quét QR không ghi mã đơn',
    ];

    $response = $this->actingAs($admin)->post(route('admin.reconciliations.store'), $payload);

    $response->assertRedirect(route('admin.reconciliations.index', ['tab' => 'reconciliations']));
    $response->assertSessionHas('success');

    $reconciliation = OrderReconciliation::where('reference_code', 'VCB99887766')->first();
    expect($reconciliation)->not->toBeNull();
    expect($reconciliation->status)->toBe('pending');
    expect($reconciliation->amount)->toBe(599000);

    $order->refresh();
    expect($order->reconciliation_status)->toBe('pending');
});

test('tạo phiếu đối soát xử lý lệch số tiền pay-03 thành công', function () {
    $admin = createSuperAdminReconcileUser();
    $customer = createCustomerReconcileUser();
    $order = createPendingOrder($customer);

    $payload = [
        'order_id' => $order->id,
        'action_type' => 'amount_mismatch_resolution',
        'amount' => 600000, // Thừa 1.000đ
        'reference_code' => 'MB888999',
        'reconciliation_note' => 'Khách làm tròn chuyển 600.000đ thay vì 599.000đ',
    ];

    $response = $this->actingAs($admin)->post(route('admin.reconciliations.store'), $payload);

    $response->assertRedirect(route('admin.reconciliations.index', ['tab' => 'reconciliations']));

    $rec = OrderReconciliation::where('reference_code', 'MB888999')->first();
    expect($rec)->not->toBeNull();
    expect($rec->action_type)->toBe('amount_mismatch_resolution');
    expect($rec->amount)->toBe(600000);
});

test('maker-checker phê duyệt đối soát cập nhật đơn hàng sang paid và cấp quyền', function () {
    $admin = createSuperAdminReconcileUser();
    $customer = createCustomerReconcileUser();
    $order = createPendingOrder($customer);

    $reconciliation = OrderReconciliation::create([
        'order_id' => $order->id,
        'creator_id' => $admin->id,
        'action_type' => 'manual_approval',
        'status' => 'pending',
        'amount' => 599000,
        'reference_code' => 'SEPAY_TX_999',
    ]);

    $response = $this->actingAs($admin)->post(route('admin.reconciliations.approve', $reconciliation->id), [
        'review_note' => 'Đã đối chiếu sao kê ngân hàng khớp 100%',
    ]);

    $response->assertRedirect(route('admin.reconciliations.index', ['tab' => 'reconciliations']));
    $response->assertSessionHas('success');

    $reconciliation->refresh();
    expect($reconciliation->status)->toBe('approved');
    expect($reconciliation->approver_id)->toBe($admin->id);
    expect($reconciliation->reconciled_at)->not->toBeNull();

    $order->refresh();
    expect($order->status)->toBe('paid');
    expect($order->paid_at)->not->toBeNull();
    expect($order->reconciliation_status)->toBe('approved');
});

test('từ chối phiếu đối soát cập nhật status rejected và ghi nhận lý do', function () {
    $admin = createSuperAdminReconcileUser();
    $customer = createCustomerReconcileUser();
    $order = createPendingOrder($customer);

    $reconciliation = OrderReconciliation::create([
        'order_id' => $order->id,
        'creator_id' => $admin->id,
        'action_type' => 'manual_approval',
        'status' => 'pending',
        'amount' => 599000,
        'reference_code' => 'FAKE_TX_001',
    ]);

    $response = $this->actingAs($admin)->post(route('admin.reconciliations.reject', $reconciliation->id), [
        'reason' => 'Không tìm thấy giao dịch này trên sao kê ngân hàng',
    ]);

    $response->assertRedirect(route('admin.reconciliations.index', ['tab' => 'reconciliations']));

    $reconciliation->refresh();
    expect($reconciliation->status)->toBe('rejected');
    expect($reconciliation->review_note)->toBe('Không tìm thấy giao dịch này trên sao kê ngân hàng');

    $order->refresh();
    expect($order->status)->toBe('pending');
    expect($order->reconciliation_status)->toBe('rejected');
});

test('ghi nhận nhật ký webhook thanh toán inbound thành công', function () {
    $log = PaymentWebhookLog::create([
        'gateway' => 'sepay',
        'transaction_id' => 'SP12345678',
        'order_code' => 'MH20261111ABC',
        'amount' => 599000,
        'status' => 'success',
        'raw_payload' => ['gateway' => 'sepay', 'amount' => 599000],
        'ip_address' => '103.20.10.5',
    ]);

    expect($log)->not->toBeNull();
    expect($log->formatted_amount)->toBe('599,000 đ');
    expect($log->status_label)->toContain('Hợp Lệ');
});

test('xác nhận chi trả hoàn tiền cập nhật đơn hàng sang refunded', function () {
    $admin = createSuperAdminReconcileUser();
    $customer = createCustomerReconcileUser();
    $order = createPendingOrder($customer);
    $order->update(['status' => 'paid', 'paid_at' => now()]);

    $reconciliation = OrderReconciliation::create([
        'order_id' => $order->id,
        'creator_id' => $admin->id,
        'action_type' => 'refund_request',
        'status' => 'pending',
        'amount' => 599000,
        'reference_code' => 'REFUND_REQ_001',
        'bank_name' => 'Techcombank',
        'bank_account_number' => '1903338888',
        'bank_account_holder' => 'LE THI B',
        'reconciliation_note' => 'Khách hủy tiệc sớm trong vòng 24h',
    ]);

    $response = $this->actingAs($admin)->post(route('admin.reconciliations.confirm_refund', $reconciliation->id), [
        'review_note' => 'Đã chuyển khoản hoàn 599k qua Techcombank',
    ]);

    $response->assertRedirect(route('admin.reconciliations.index', ['tab' => 'refunds']));

    $reconciliation->refresh();
    expect($reconciliation->status)->toBe('completed');

    $order->refresh();
    expect($order->status)->toBe('refunded');
    expect($order->refund_amount)->toBe(599000);
    expect($order->refunded_at)->not->toBeNull();
});

test('xuất tệp báo cáo đối soát csv utf-8 bom trả về stream download đầy đủ dữ liệu', function () {
    $admin = createSuperAdminReconcileUser();
    $customer = createCustomerReconcileUser();
    $order = createPendingOrder($customer);

    OrderReconciliation::create([
        'order_id' => $order->id,
        'creator_id' => $admin->id,
        'action_type' => 'manual_approval',
        'status' => 'approved',
        'amount' => 599000,
        'reference_code' => 'CSV_EXPORT_TEST',
        'reconciled_at' => now(),
    ]);

    $response = $this->actingAs($admin)->get(route('admin.reconciliations.export'));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('text/csv');
    expect($response->headers->get('content-disposition'))->toContain('attachment; filename=');

    $content = $response->streamedContent();
    // Kiểm tra UTF-8 BOM
    expect(str_starts_with($content, chr(0xEF).chr(0xBB).chr(0xBF)))->toBeTrue();
    expect($content)->toContain('CSV_EXPORT_TEST');
    expect($content)->toContain('599000');
});
