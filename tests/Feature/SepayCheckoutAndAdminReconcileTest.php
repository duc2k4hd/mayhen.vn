<?php

use App\Models\Order;
use App\Models\OrderReconciliation;
use App\Models\PaymentWebhookLog;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'services.sepay.bank_code' => 'MB',
        'services.sepay.bank_name' => 'MBBank',
        'services.sepay.bank_account' => '0988776655',
        'services.sepay.bank_account_name' => 'MAY HEN ATELIER',
        'services.sepay.qr_template' => 'compact2',
        'services.sepay.webhook_secret' => 'SEPAY_LIVE_WEBHOOK_KEY_2026',
        'services.sepay.api_token' => 'SEPAY_USER_API_BEARER_TOKEN_2026',
        'services.sepay.api_base_url' => 'https://my.sepay.vn/userapi',
    ]);

    $this->plusPlan = Plan::updateOrCreate(['slug' => 'plus'], [
        'name' => 'Gói Plus (6 Tháng)',
        'price' => 99000,
        'duration_days' => 180,
        'max_invitations' => 10,
        'is_active' => true,
    ]);

    $this->proPlan = Plan::updateOrCreate(['slug' => 'pro'], [
        'name' => 'Gói Pro VIP (1 Năm)',
        'price' => 199000,
        'duration_days' => 365,
        'max_invitations' => 30,
        'is_active' => true,
    ]);
});

test('guests are redirected to login on checkout page and blocked on order creation or tokenless verify', function () {
    $this->get(route('checkout.show', 'pro'))
        ->assertRedirect(route('login', ['redirect' => route('checkout.show', 'pro')]));

    $this->postJson(route('checkout.process'), [
        'plan_id' => $this->proPlan->id,
        'customer_phone' => '0912345678',
        'payment_method' => 'vietqr',
    ])->assertUnauthorized();

    $owner = User::factory()->create();
    $order = Order::create([
        'order_code' => 'MHTEST000001',
        'user_id' => $owner->id,
        'plan_id' => $this->proPlan->id,
        'amount' => 199000,
        'status' => 'pending',
        'payment_method' => 'vietqr',
    ]);

    // Không có checkout_token hợp lệ -> chặn 403 tuyệt đối
    $this->postJson(route('checkout.verify', $order->order_code))
        ->assertForbidden();
    $this->getJson(route('checkout.status', $order->order_code))
        ->assertForbidden();
});

test('logged-in user gets persistent shareable session link and invalid tokens are blocked with 403', function () {
    $owner = User::factory()->create(['name' => 'Cô Dâu Lan', 'email' => 'owner@mayhen.test', 'phone' => '0911223344']);
    $otherUser = User::factory()->create(['email' => 'other@mayhen.test']);

    $res = $this->actingAs($owner)->postJson(route('checkout.process'), [
        'plan_id' => $this->proPlan->id,
        'customer_name' => 'Cô Dâu Lan',
        'customer_email' => 'other@mayhen.test', // Không thể gán đơn cho email người khác
        'customer_phone' => '0911223344',
        'payment_method' => 'vietqr',
    ])->assertOk();

    $orderCode = $res->json('order_code');
    $token = $res->json('checkout_token');
    $sessionUrl = $res->json('session_url');

    expect($token)->toMatch('/\A[a-f0-9]{64}\z/')
        ->and($sessionUrl)->toContain("/thanh-toan/phien/{$orderCode}/{$token}");

    $order = Order::where('order_code', $orderCode)->firstOrFail();
    expect($order->user_id)->toBe($owner->id)
        ->and($order->checkout_token)->toBe($token)
        ->and($order->checkout_expires_at)->not->toBeNull();

    // 1. Sai token hoặc thiếu token bị chặn 403 tuyệt đối trên mọi endpoint phiên
    $wrongToken = str_repeat('a', 64);
    $this->get(route('checkout.session', [$orderCode, $wrongToken]))->assertForbidden();
    $this->actingAs($owner)->getJson(route('checkout.status', $orderCode))->assertForbidden();
    $this->actingAs($owner)->postJson(route('checkout.verify', $orderCode), [], ['X-Checkout-Token' => $wrongToken])->assertForbidden();
    $this->actingAs($otherUser)->get(route('checkout.first_success', $orderCode))->assertForbidden();

    // 2. Chủ đơn tải lại (F5) trên URL phiên bền vững vẫn giữ nguyên màn hình QR & email đầy đủ
    $this->actingAs($owner)
        ->get($sessionUrl)
        ->assertOk()
        ->assertSee($orderCode)
        ->assertSee('owner@mayhen.test')
        ->assertSee('mayhen-checkout-resume-data', false);

    // 3. Chuyển link phiên cho người khác (chưa đăng nhập) thanh toán hộ -> mở QR bình thường & che bớt email chủ đơn
    auth()->logout();
    $this->get($sessionUrl)
        ->assertOk()
        ->assertSee($orderCode)
        ->assertSee('Đang thanh toán hộ cho tài khoản')
        ->assertSee('ow***@mayhen.test')
        ->assertDontSee('owner@mayhen.test');

    // 4. Người được gửi link (có đúng token) poll trạng thái & kiểm tra SePay -> cộng gói Pro cho CHỦ ĐƠN ban đầu
    Http::fake([
        'https://my.sepay.vn/userapi/transactions/list*' => Http::response([
            'status' => 200,
            'transactions' => [
                [
                    'id' => '994411',
                    'bank_brand_name' => 'MBBank',
                    'account_number' => '0988776655',
                    'amount_out' => '0.00',
                    'amount_in' => '199000.00',
                    'transaction_content' => 'Tra ho don '.$orderCode,
                ],
            ],
        ], 200),
    ]);

    $this->postJson(route('checkout.verify', $orderCode), [], ['X-Checkout-Token' => $token])
        ->assertOk()
        ->assertJson([
            'success' => true,
            'is_paid' => true,
            'status' => 'settled',
            'success_url' => null,
        ]);

    expect($order->fresh()->status)->toBe('paid')
        ->and($owner->fresh()->current_plan_slug)->toBe('pro');
});

test('real SePay webhook with Authorization Apikey activates Pro plan and records DB audit log', function () {
    $customer = User::factory()->create(['current_plan_slug' => 'premium']);
    $order = Order::create([
        'order_code' => 'MHSEPAYPRO10',
        'user_id' => $customer->id,
        'plan_id' => $this->proPlan->id,
        'amount' => 199000,
        'status' => 'pending',
        'payment_method' => 'vietqr',
    ]);

    $payload = [
        'id' => 927041,
        'gateway' => 'MBBank',
        'transactionDate' => now()->format('Y-m-d H:i:s'),
        'accountNumber' => '0988776655',
        'code' => 'MHSEPAYPRO10',
        'content' => 'NGUYEN VAN A chuyen khoan MHSEPAYPRO10',
        'transferType' => 'in',
        'transferAmount' => 199000,
        'referenceCode' => 'FT2601234567',
    ];

    // Sai API Key -> 401 và ghi log unverified vào DB
    $this->postJson(route('webhook.payment'), $payload, [
        'Authorization' => 'Apikey WRONG_API_KEY',
    ])->assertUnauthorized();

    expect(PaymentWebhookLog::where('status', 'unverified')->exists())->toBeTrue()
        ->and($order->fresh()->isPaid())->toBeFalse();

    // Đúng chuẩn SePay Authorization: Apikey <secret> -> 200 & nâng cấp tài khoản lên Pro
    $this->postJson(route('webhook.payment'), $payload, [
        'Authorization' => 'Apikey SEPAY_LIVE_WEBHOOK_KEY_2026',
    ])->assertOk()->assertJson(['success' => true]);

    $order->refresh();
    $customer->refresh();

    expect($order->status)->toBe('paid')
        ->and($order->provider_transaction_id)->toBe('927041')
        ->and($customer->current_plan_slug)->toBe('pro')
        ->and($customer->plan_expires_at)->not->toBeNull()
        ->and($customer->plan_expires_at->isFuture())->toBeTrue()
        ->and(PaymentWebhookLog::where('order_code', 'MHSEPAYPRO10')->where('status', 'success')->exists())->toBeTrue();
});

test('customer active verify with private checkout token checks SePay API and activates order', function () {
    $customer = User::factory()->create(['current_plan_slug' => 'premium']);
    $order = Order::create([
        'order_code' => 'MHCLICHECK01',
        'user_id' => $customer->id,
        'plan_id' => $this->proPlan->id,
        'amount' => 199000,
        'status' => 'pending',
        'payment_method' => 'vietqr',
    ]);

    Http::fake([
        'https://my.sepay.vn/userapi/transactions/list*' => Http::response([
            'status' => 200,
            'error' => null,
            'transactions' => [
                [
                    'id' => '881234',
                    'bank_brand_name' => 'MBBank',
                    'account_number' => '0988776655',
                    'transaction_date' => now()->format('Y-m-d H:i:s'),
                    'amount_out' => '0.00',
                    'amount_in' => '199000.00',
                    'transaction_content' => 'Chuyen tien MHCLICHECK01',
                    'reference_number' => 'FT26881234',
                ],
            ],
        ], 200),
    ]);

    $res = $this->actingAs($customer)
        ->postJson(route('checkout.verify', $order->order_code), [], [
            'X-Checkout-Token' => $order->checkout_token,
        ])
        ->assertOk()
        ->assertJson([
            'success' => true,
            'is_paid' => true,
            'status' => 'settled',
        ]);

    expect($order->fresh()->status)->toBe('paid')
        ->and($order->fresh()->provider_transaction_id)->toBe('881234')
        ->and($customer->fresh()->current_plan_slug)->toBe('pro')
        ->and(OrderReconciliation::where('order_id', $order->id)->where('action_type', 'sepay_auto_reconcile')->exists())->toBeTrue();
});

test('admin can recheck a failed Pro order against SePay API to mark paid and upgrade customer to Pro', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $customer = User::factory()->create(['current_plan_slug' => 'premium']);

    $failedOrder = Order::create([
        'order_code' => 'MHFAILPRO001',
        'user_id' => $customer->id,
        'plan_id' => $this->proPlan->id,
        'amount' => 199000,
        'status' => 'failed',
        'payment_method' => 'vietqr',
    ]);

    Http::fake([
        'https://my.sepay.vn/userapi/transactions/list*' => Http::response([
            'status' => 200,
            'error' => null,
            'transactions' => [
                [
                    'id' => '770011',
                    'bank_brand_name' => 'MBBank',
                    'account_number' => '0988776655',
                    'transaction_date' => now()->format('Y-m-d H:i:s'),
                    'amount_out' => '0.00',
                    'amount_in' => '199000.00',
                    'transaction_content' => 'KHACH CHUYEN KHOAN MHFAILPRO001',
                    'reference_number' => 'FT26770011',
                ],
            ],
        ], 200),
    ]);

    $this->actingAs($admin)
        ->post(route('admin.orders.check_sepay', $failedOrder->id))
        ->assertRedirect()
        ->assertSessionHas('success');

    $failedOrder->refresh();
    $customer->refresh();

    expect($failedOrder->status)->toBe('paid')
        ->and($failedOrder->provider_transaction_id)->toBe('770011')
        ->and($failedOrder->reconciliation_status)->toBe('approved')
        ->and($customer->current_plan_slug)->toBe('pro')
        ->and($customer->plan_expires_at)->not->toBeNull();
});

test('admin SePay recheck activates exact Plus plan for Plus order and never over-upgrades to Pro', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $customer = User::factory()->create(['current_plan_slug' => 'premium']);

    $plusOrder = Order::create([
        'order_code' => 'MHFAILPLUS01',
        'user_id' => $customer->id,
        'plan_id' => $this->plusPlan->id,
        'amount' => 99000,
        'status' => 'failed',
        'payment_method' => 'vietqr',
    ]);

    Http::fake([
        'https://my.sepay.vn/userapi/transactions/list*' => Http::response([
            'status' => 200,
            'error' => null,
            'transactions' => [
                [
                    'id' => '770022',
                    'bank_brand_name' => 'MBBank',
                    'account_number' => '0988776655',
                    'transaction_date' => now()->format('Y-m-d H:i:s'),
                    'amount_out' => '0.00',
                    'amount_in' => '99000.00',
                    'transaction_content' => 'Thanh toan MHFAILPLUS01',
                    'reference_number' => 'FT26770022',
                ],
            ],
        ], 200),
    ]);

    $this->actingAs($admin)
        ->post(route('admin.orders.check_sepay', $plusOrder->id))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($plusOrder->fresh()->status)->toBe('paid')
        ->and($customer->fresh()->current_plan_slug)->toBe('plus');
});

test('admin SePay recheck refuses underpaid, outgoing, and wrong-account transactions', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $customer = User::factory()->create(['current_plan_slug' => 'premium']);

    $underpaidOrder = Order::create([
        'order_code' => 'MHUNDERPAY01',
        'user_id' => $customer->id,
        'plan_id' => $this->proPlan->id,
        'amount' => 199000,
        'status' => 'pending',
        'payment_method' => 'vietqr',
    ]);

    Http::fake([
        'https://my.sepay.vn/userapi/transactions/list*' => Http::response([
            'status' => 200,
            'transactions' => [
                [
                    'id' => '550000',
                    'account_number' => '0988776655',
                    'amount_out' => '199000.00',
                    'amount_in' => '0.00',
                    'transaction_content' => 'Tien ra MHUNDERPAY01',
                ],
                [
                    'id' => '550002',
                    'account_number' => '9999999999',
                    'amount_out' => '0.00',
                    'amount_in' => '199000.00',
                    'transaction_content' => 'Sai STK MHUNDERPAY01',
                ],
                [
                    'id' => '550001',
                    'account_number' => '0988776655',
                    'amount_out' => '0.00',
                    'amount_in' => '150000.00',
                    'transaction_content' => 'Chuyen thieu MHUNDERPAY01',
                ],
            ],
        ], 200),
    ]);

    $this->actingAs($admin)
        ->post(route('admin.orders.check_sepay', $underpaidOrder->id))
        ->assertRedirect()
        ->assertSessionHas('error');

    expect($underpaidOrder->fresh()->status)->toBe('pending')
        ->and($customer->fresh()->current_plan_slug)->toBe('premium')
        ->and($underpaidOrder->fresh()->last_sepay_check_message)->toContain('thiếu')
        ->and(PaymentWebhookLog::where('order_code', 'MHUNDERPAY01')->where('status', 'mismatch')->exists())->toBeTrue();
});

test('admin SePay recheck prevents anti-replay reuse of an already used provider transaction ID', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $customer = User::factory()->create(['current_plan_slug' => 'premium']);

    Order::create([
        'order_code' => 'MHPAIDEXIST1',
        'user_id' => $customer->id,
        'plan_id' => $this->proPlan->id,
        'amount' => 199000,
        'status' => 'paid',
        'provider_transaction_id' => 'DUP_TX_999',
        'paid_at' => now(),
        'payment_method' => 'vietqr',
    ]);

    $replayOrder = Order::create([
        'order_code' => 'MHREPLAYTX01',
        'user_id' => $customer->id,
        'plan_id' => $this->proPlan->id,
        'amount' => 199000,
        'status' => 'pending',
        'payment_method' => 'vietqr',
    ]);

    Http::fake([
        'https://my.sepay.vn/userapi/transactions/list*' => Http::response([
            'status' => 200,
            'transactions' => [
                [
                    'id' => 'DUP_TX_999',
                    'account_number' => '0988776655',
                    'amount_out' => '0.00',
                    'amount_in' => '199000.00',
                    'transaction_content' => 'MHREPLAYTX01',
                ],
            ],
        ], 200),
    ]);

    $this->actingAs($admin)
        ->post(route('admin.orders.check_sepay', $replayOrder->id))
        ->assertRedirect()
        ->assertSessionHas('error');

    expect($replayOrder->fresh()->status)->toBe('pending');
});

test('admin SePay recheck blocks refunded orders from being reactivated', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $customer = User::factory()->create(['current_plan_slug' => 'premium']);

    $refundedOrder = Order::create([
        'order_code' => 'MHREFUNDED01',
        'user_id' => $customer->id,
        'plan_id' => $this->proPlan->id,
        'amount' => 199000,
        'status' => 'refunded',
        'refunded_at' => now(),
        'payment_method' => 'vietqr',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.orders.check_sepay', $refundedOrder->id))
        ->assertRedirect()
        ->assertSessionHas('error');

    expect($refundedOrder->fresh()->status)->toBe('refunded');
});

test('logged-in customer can render checkout page and admin can test SePay API connection', function () {
    $customer = User::factory()->create(['name' => 'Minh Anh', 'email' => 'minhanh@mayhen.test']);
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($customer)
        ->get(route('checkout.show', 'pro'))
        ->assertOk()
        ->assertSee('minhanh@mayhen.test')
        ->assertSee('Gói Pro VIP (1 Năm)')
        ->assertSee('Mã ưu đãi');

    Http::fake([
        'https://my.sepay.vn/userapi/transactions/list*' => Http::response([
            'status' => 200,
            'transactions' => [],
        ], 200),
    ]);

    $this->actingAs($admin)
        ->post(route('admin.settings.banking.test_sepay'))
        ->assertRedirect()
        ->assertSessionHas('success');
});

test('SePay API v2 reconciles order using q filter, UUID transaction id, and integer amount_in', function () {
    config(['services.sepay.api_base_url' => 'https://userapi.sepay.vn/v2']);

    $admin = User::factory()->create(['role' => 'admin']);
    $customer = User::factory()->create(['current_plan_slug' => 'premium']);

    $order = Order::create([
        'order_code' => 'MHAPIV200001',
        'user_id' => $customer->id,
        'plan_id' => $this->proPlan->id,
        'amount' => 199000,
        'status' => 'pending',
        'payment_method' => 'vietqr',
    ]);

    Http::fake([
        'https://userapi.sepay.vn/v2/transactions*' => Http::response([
            'status' => 'success',
            'data' => [
                [
                    'id' => 'a1b2c3d4-e5f6-7890-abcd-ef1234567890',
                    'transaction_date' => now()->format('Y-m-d H:i:s'),
                    'account_number' => '0988776655',
                    'va' => null,
                    'transfer_type' => 'in',
                    'amount_in' => 199000,
                    'amount_out' => 0,
                    'transaction_content' => 'Thanh toan MHAPIV200001 goi pro',
                    'reference_number' => 'FT2611259999',
                    'code' => 'MHAPIV200001',
                    'bank_brand_name' => 'MBBank',
                    'webhook_success' => 0,
                ],
            ],
            'meta' => [
                'pagination' => [
                    'total' => 1,
                    'per_page' => 50,
                    'current_page' => 1,
                    'last_page' => 1,
                    'has_more' => false,
                ],
            ],
        ], 200),
    ]);

    $this->actingAs($admin)
        ->post(route('admin.orders.check_sepay', $order->id))
        ->assertRedirect()
        ->assertSessionHas('success');

    Http::assertSent(function (Request $request) {
        return str_starts_with($request->url(), 'https://userapi.sepay.vn/v2/transactions')
            && $request['q'] === 'MHAPIV200001'
            && $request['transfer_type'] === 'in';
    });

    expect($order->fresh()->status)->toBe('paid')
        ->and($order->fresh()->provider_transaction_id)->toBe('a1b2c3d4-e5f6-7890-abcd-ef1234567890')
        ->and($customer->fresh()->current_plan_slug)->toBe('pro');
});

test('SePay API handles HTTP 429 rate limit cleanly without spamming retries', function () {
    config(['services.sepay.api_base_url' => 'https://userapi.sepay.vn/v2']);

    $customer = User::factory()->create(['current_plan_slug' => 'premium']);
    $order = Order::create([
        'order_code' => 'MHRATELIM001',
        'user_id' => $customer->id,
        'plan_id' => $this->proPlan->id,
        'amount' => 199000,
        'status' => 'pending',
        'payment_method' => 'vietqr',
        'checkout_expires_at' => now()->addMinutes(20),
    ]);

    Http::fake([
        'https://userapi.sepay.vn/v2/transactions*' => Http::response([
            'message' => 'Too Many Attempts',
        ], 429, ['Retry-After' => '7']),
    ]);

    $this->actingAs($customer)
        ->withHeaders(['X-Checkout-Token' => $order->checkout_token])
        ->postJson(route('checkout.verify', $order->order_code))
        ->assertStatus(429)
        ->assertJsonPath('status', 'rate_limited');

    Http::assertSentCount(1);
    expect($order->fresh()->status)->toBe('pending');
});

test('cron rescues missed-webhook pending orders in a single batched SePay API v2 call before expiring unpaid ones', function () {
    config(['services.sepay.api_base_url' => 'https://userapi.sepay.vn/v2']);

    $paidUser = User::factory()->create(['current_plan_slug' => 'premium']);
    $unpaidUser = User::factory()->create(['current_plan_slug' => 'premium']);
    $underpaidUser = User::factory()->create(['current_plan_slug' => 'premium']);

    // Đơn 1: Đã quá hạn 35 phút (sắp bị đóng) NHƯNG thực tế đã có tiền vào bị lỡ webhook -> Cron PHẢI cứu sang paid & lên Pro!
    $missedWebhookOrder = Order::create([
        'order_code' => 'MHCRONRESC01',
        'user_id' => $paidUser->id,
        'plan_id' => $this->proPlan->id,
        'amount' => 199000,
        'status' => 'pending',
        'payment_method' => 'vietqr',
        'checkout_expires_at' => now()->subMinutes(5),
    ]);
    Order::whereKey($missedWebhookOrder->id)->update(['created_at' => now()->subMinutes(35)]);

    // Đơn 2: Quá hạn 35 phút và KHÔNG có tiền vào -> Cron đóng sang cancelled
    $unpaidOrder = Order::create([
        'order_code' => 'MHCRONEXPI02',
        'user_id' => $unpaidUser->id,
        'plan_id' => $this->plusPlan->id,
        'amount' => 99000,
        'status' => 'pending',
        'payment_method' => 'vietqr',
        'checkout_expires_at' => now()->subMinutes(5),
    ]);
    Order::whereKey($unpaidOrder->id)->update(['created_at' => now()->subMinutes(35)]);

    // Đơn 3: Còn hạn nhưng khách chuyển thiếu tiền -> Cron TUYỆT ĐỐI không kích hoạt, ghi cảnh báo mismatch
    $underpaidOrder = Order::create([
        'order_code' => 'MHCRONMISS03',
        'user_id' => $underpaidUser->id,
        'plan_id' => $this->proPlan->id,
        'amount' => 199000,
        'status' => 'pending',
        'payment_method' => 'vietqr',
        'checkout_expires_at' => now()->addMinutes(15),
    ]);
    Order::whereKey($underpaidOrder->id)->update(['created_at' => now()->subMinutes(10)]);

    Http::fake([
        'https://userapi.sepay.vn/v2/transactions*' => Http::response([
            'status' => 'success',
            'data' => [
                [
                    'id' => 'uuid-cron-rescue-001',
                    'account_number' => '0988776655',
                    'transfer_type' => 'in',
                    'amount_in' => 199000,
                    'amount_out' => 0,
                    'transaction_content' => 'Chuyen tien goi pro MHCRONRESC01',
                    'reference_number' => 'FTCRON001',
                    'code' => 'MHCRONRESC01',
                    'bank_brand_name' => 'MBBank',
                ],
                [
                    'id' => 'uuid-cron-underpaid-003',
                    'account_number' => '0988776655',
                    'transfer_type' => 'in',
                    'amount_in' => 100000,
                    'amount_out' => 0,
                    'transaction_content' => 'Chuyen thieu MHCRONMISS03',
                    'reference_number' => 'FTCRON003',
                    'code' => 'MHCRONMISS03',
                    'bank_brand_name' => 'MBBank',
                ],
            ],
            'meta' => [
                'pagination' => ['has_more' => false],
            ],
        ], 200),
    ]);

    // Chạy --dry-run trước -> tuyệt đối không gọi API và không sửa dữ liệu DB
    $this->artisan('mayhen:sync-plan-expirations --dry-run')->assertSuccessful();
    Http::assertNothingSent();
    expect($missedWebhookOrder->fresh()->status)->toBe('pending')
        ->and($unpaidOrder->fresh()->status)->toBe('pending');

    // Chạy thật -> chỉ tốn ĐÚNG 1 HTTP request cho cả 3 đơn
    $this->artisan('mayhen:sync-plan-expirations')->assertSuccessful();
    Http::assertSentCount(1);

    expect($missedWebhookOrder->fresh()->status)->toBe('paid')
        ->and($paidUser->fresh()->current_plan_slug)->toBe('pro')
        ->and(OrderReconciliation::where('order_id', $missedWebhookOrder->id)->where('action_type', 'sepay_auto_reconcile')->exists())->toBeTrue()
        ->and($unpaidOrder->fresh()->status)->toBe('cancelled')
        ->and($underpaidOrder->fresh()->status)->toBe('pending')
        ->and($underpaidUser->fresh()->current_plan_slug)->toBe('premium')
        ->and(PaymentWebhookLog::where('order_code', 'MHCRONMISS03')->where('status', 'mismatch')->exists())->toBeTrue();
});
