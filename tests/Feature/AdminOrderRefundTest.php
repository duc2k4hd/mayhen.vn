<?php

use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\Order;
use App\Models\OrderReconciliation;
use App\Models\Plan;
use App\Models\User;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createSuperAdminRefundUser(): User
{
    return User::factory()->create([
        'role' => 'admin',
    ]);
}

function createManagerRefundUser(): User
{
    return User::factory()->create([
        'role' => 'manager',
    ]);
}

function createCustomerRefundUser(): User
{
    return User::factory()->create([
        'role' => 'customer',
    ]);
}

function createSamplePaidOrder(?User $customer = null, int $amount = 299000): Order
{
    $user = $customer ?? User::factory()->create();
    $plan = Plan::firstOrCreate(
        ['slug' => 'sample-plan-refund'],
        [
            'name' => 'Gói Trăng Mật',
            'price' => $amount,
            'duration_days' => 90,
            'is_active' => true,
        ]
    );

    $wedding = Wedding::create([
        'user_id' => $user->id,
        'groom_name' => 'Hoàng Nam',
        'bride_name' => 'Mai Phương',
        'wedding_date' => now()->addDays(45),
    ]);

    $template = InvitationTemplate::firstOrCreate(
        ['slug' => 'sample-theme-refund'],
        [
            'name' => 'Romantic Rose',
            'category' => 'classic',
            'thumbnail_url' => '/images/sample.jpg',
            'is_active' => true,
        ]
    );

    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $template->id,
        'slug' => 'nam-phuong-'.uniqid(),
        'is_published' => true,
    ]);

    return Order::create([
        'user_id' => $user->id,
        'plan_id' => $plan->id,
        'invitation_id' => $invitation->id,
        'order_code' => 'MH'.strtoupper(bin2hex(random_bytes(5))),
        'amount' => $amount,
        'status' => 'paid',
        'paid_at' => now()->subHours(2),
    ]);
}

test('khách vãng lai chưa đăng nhập bị redirect về trang đăng nhập admin', function () {
    $response = $this->get(route('admin.refunds.index'));

    $response->assertRedirect(route('admin.login'));
});

test('tài khoản customer thông thường không có quyền truy cập sổ hoàn tiền', function () {
    $customer = createCustomerRefundUser();

    $response = $this->actingAs($customer)->get(route('admin.refunds.index'));

    $response->assertRedirect(route('admin.login'));
});

test('super admin truy cập thành công màn hình sổ hoàn tiền và thấy 4 thẻ kpi cùng các tab', function () {
    $admin = createSuperAdminRefundUser();

    $response = $this->actingAs($admin)->get(route('admin.refunds.index'));

    $response->assertOk();
    $response->assertSee('Quản Trị Sổ Hoàn Tiền');
    $response->assertSee('Tổng Tiền Đã Hoàn');
    $response->assertSee('Đơn Hoàn Tất');
    $response->assertSee('Chờ Thẩm Định');
    $response->assertSee('Tỷ Lệ Hoàn Tiền');
    $response->assertSee('Sổ Yêu Cầu Hoàn Tiền');
    $response->assertSee('Quy Chuẩn Chính Sách Hoàn Tiền');
});

test('lọc danh sách yêu cầu hoàn tiền theo trạng thái pending', function () {
    $admin = createSuperAdminRefundUser();
    $order = createSamplePaidOrder();

    // Tạo 1 pending và 1 completed
    OrderReconciliation::create([
        'order_id' => $order->id,
        'creator_id' => $admin->id,
        'action_type' => 'refund_request',
        'status' => 'pending',
        'amount' => 299000,
        'reference_code' => 'REF-PENDING-001',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.refunds.index', ['status' => 'pending']));

    $response->assertOk();
    $response->assertSee('REF-PENDING-001');
});

test('tìm kiếm yêu cầu hoàn tiền theo từ khóa mã đơn hàng', function () {
    $admin = createSuperAdminRefundUser();
    $order = createSamplePaidOrder();

    OrderReconciliation::create([
        'order_id' => $order->id,
        'creator_id' => $admin->id,
        'action_type' => 'refund_request',
        'status' => 'pending',
        'amount' => 299000,
        'reference_code' => 'REF-SEARCH-999',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.refunds.index', ['search' => $order->order_code]));

    $response->assertOk();
    $response->assertSee('REF-SEARCH-999');
});

test('nhân viên cskh tạo yêu cầu hoàn tiền mới thành công cho đơn hàng đã thanh toán', function () {
    $creator = createManagerRefundUser();
    $order = createSamplePaidOrder();

    $payload = [
        'order_code' => $order->order_code,
        'amount' => $order->amount,
        'reason' => 'Khách hàng đổi ngày cưới sang năm sau và chưa xuất bản thiệp.',
        'bank_name' => 'Vietcombank',
        'bank_account_number' => '0071001234567',
        'bank_account_holder' => 'HOANG NAM',
        'policy_clause' => '24h_pre_publish',
    ];

    $response = $this->actingAs($creator)->post(route('admin.refunds.store'), $payload);

    $response->assertRedirect(route('admin.refunds.index', ['tab' => 'requests']));
    $response->assertSessionHas('success');

    $order->refresh();
    expect($order->reconciliation_status)->toBe('refund_pending');

    $reconciliation = OrderReconciliation::where('order_id', $order->id)->first();
    expect($reconciliation)->not->toBeNull()
        ->and($reconciliation->status)->toBe('pending')
        ->and($reconciliation->amount)->toBe($order->amount)
        ->and($reconciliation->creator_id)->toBe($creator->id);
});

test('không cho phép tạo yêu cầu hoàn tiền lặp lại khi đơn hàng đang có yêu cầu chờ thẩm định', function () {
    $creator = createManagerRefundUser();
    $order = createSamplePaidOrder();

    // Đã có 1 yêu cầu pending
    OrderReconciliation::create([
        'order_id' => $order->id,
        'creator_id' => $creator->id,
        'action_type' => 'refund_request',
        'status' => 'pending',
        'amount' => $order->amount,
        'reference_code' => 'REF-EXISTING',
    ]);

    $payload = [
        'order_code' => $order->order_code,
        'reason' => 'Yêu cầu trùng lặp',
        'policy_clause' => '24h_pre_publish',
    ];

    $response = $this->actingAs($creator)->post(route('admin.refunds.store'), $payload);

    $response->assertSessionHas('error');
    expect(OrderReconciliation::where('order_id', $order->id)->count())->toBe(1);
});

test('nguyên tắc two-man rule: nhân viên lập phiếu không được tự mình duyệt hoàn tiền nếu không phải super admin', function () {
    $creator = createManagerRefundUser(); // manager thông thường
    $order = createSamplePaidOrder();

    $reconciliation = OrderReconciliation::create([
        'order_id' => $order->id,
        'creator_id' => $creator->id,
        'action_type' => 'refund_request',
        'status' => 'pending',
        'amount' => $order->amount,
        'reference_code' => 'REF-TEST-TWOMAN',
    ]);

    // Chính người tạo tự gọi approve
    $response = $this->actingAs($creator)->post(route('admin.refunds.approve', $reconciliation->id), [
        'payout_reference' => 'FT202611119999',
        'review_note' => 'Tự duyệt',
    ]);

    $response->assertSessionHas('error');
    $reconciliation->refresh();
    expect($reconciliation->status)->toBe('pending');
});

test('quản lý cấp cao duyệt hoàn tiền thành công, cập nhật đơn hàng và hạ cấp thiệp cưới', function () {
    $creator = createManagerRefundUser();
    $superAdmin = createSuperAdminRefundUser();
    $order = createSamplePaidOrder();

    $reconciliation = OrderReconciliation::create([
        'order_id' => $order->id,
        'creator_id' => $creator->id,
        'action_type' => 'refund_request',
        'status' => 'pending',
        'amount' => $order->amount,
        'reference_code' => 'REF-READY-APPROVE',
    ]);

    $response = $this->actingAs($superAdmin)->post(route('admin.refunds.approve', $reconciliation->id), [
        'payout_reference' => 'FT-SEPAY-REFUND-7788',
        'review_note' => 'Đã xác nhận chuyển tiền qua app ngân hàng MB',
    ]);

    $response->assertRedirect(route('admin.refunds.index', ['tab' => 'requests']));
    $response->assertSessionHas('success');

    $reconciliation->refresh();
    expect($reconciliation->status)->toBe('completed')
        ->and($reconciliation->approver_id)->toBe($superAdmin->id)
        ->and($reconciliation->reference_code)->toBe('FT-SEPAY-REFUND-7788')
        ->and($reconciliation->reconciled_at)->not->toBeNull();

    $order->refresh();
    expect($order->status)->toBe('refunded')
        ->and($order->refund_amount)->toBe($reconciliation->amount)
        ->and($order->refunded_at)->not->toBeNull();

    // Thiệp cưới đã được gỡ xuất bản để bảo vệ nền tảng
    $invitation = $order->invitation;
    $invitation->refresh();
    expect($invitation->is_published)->toBeFalse();
});

test('quản lý cấp cao từ chối yêu cầu hoàn tiền thành công và ghi nhận lý do minh bạch', function () {
    $creator = createManagerRefundUser();
    $superAdmin = createSuperAdminRefundUser();
    $order = createSamplePaidOrder();

    $reconciliation = OrderReconciliation::create([
        'order_id' => $order->id,
        'creator_id' => $creator->id,
        'action_type' => 'refund_request',
        'status' => 'pending',
        'amount' => $order->amount,
        'reference_code' => 'REF-TO-REJECT',
    ]);

    $response = $this->actingAs($superAdmin)->post(route('admin.refunds.reject', $reconciliation->id), [
        'reject_reason' => 'Đơn hàng đã thanh toán quá 7 ngày và thiệp đã gửi tới 200 khách mời.',
    ]);

    $response->assertRedirect(route('admin.refunds.index', ['tab' => 'requests']));
    $response->assertSessionHas('success');

    $reconciliation->refresh();
    expect($reconciliation->status)->toBe('rejected')
        ->and($reconciliation->approver_id)->toBe($superAdmin->id)
        ->and($reconciliation->review_note)->toContain('quá 7 ngày');

    $order->refresh();
    expect($order->reconciliation_status)->toBe('refund_rejected')
        ->and($order->status)->toBe('paid'); // Vẫn giữ nguyên trạng thái paid
});
