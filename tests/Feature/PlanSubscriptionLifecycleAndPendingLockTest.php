<?php

use App\Http\Controllers\Client\PageController;
use App\Models\Order;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    PageController::clearMemoization();

    config([
        'services.sepay.bank_code' => 'MB',
        'services.sepay.bank_name' => 'MBBank',
        'services.sepay.bank_account' => '0988776655',
        'services.sepay.bank_account_name' => 'MAY HEN ATELIER',
        'services.sepay.qr_template' => 'compact2',
        'services.sepay.webhook_secret' => 'SEPAY_SECRET_LIFECYCLE_2026',
    ]);

    $this->plusPlan = Plan::updateOrCreate(['slug' => 'plus'], [
        'name' => 'Gói Plus (6 Tháng)',
        'price' => 99000,
        'duration_days' => 180,
        'max_invitations' => 10,
        'features' => ['Tối đa 10 thiệp cưới', 'Lưu trữ 6 tháng'],
        'is_active' => true,
    ]);

    $this->proPlan = Plan::updateOrCreate(['slug' => 'pro'], [
        'name' => 'Gói Pro VIP (1 Năm)',
        'price' => 199000,
        'duration_days' => 365,
        'max_invitations' => 30,
        'features' => ['Tối đa 30 thiệp cưới', 'Lưu trữ 1 năm'],
        'is_active' => true,
    ]);
});

test('admin is always permanent Pro, cannot create checkout orders, and is never downgraded by cron', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
        'current_plan_slug' => 'pro',
        'plan_expires_at' => now()->subDays(10),
    ]);

    $this->actingAs($admin)
        ->get(route('checkout.show', 'pro'))
        ->assertOk()
        ->assertSee('Tài Khoản Quản Trị Luôn Ở Gói Pro Vĩnh Viễn')
        ->assertDontSee('id="checkout-form"', false);

    $this->actingAs($admin)
        ->postJson(route('checkout.process'), [
            'plan_id' => $this->proPlan->id,
            'customer_phone' => '0911223344',
            'payment_method' => 'vietqr',
        ])
        ->assertStatus(409)
        ->assertJsonPath('code', 'ADMIN_ALWAYS_PRO');

    $this->actingAs($admin)
        ->postJson(route('checkout.process'), [
            'plan_id' => $this->plusPlan->id,
            'customer_phone' => '0911223344',
            'payment_method' => 'vietqr',
        ])
        ->assertStatus(409)
        ->assertJsonPath('code', 'ADMIN_ALWAYS_PRO');

    $this->assertDatabaseCount('orders', 0);

    // Cron tuyệt đối không hạ gói Admin
    $this->artisan('mayhen:sync-plan-expirations')->assertSuccessful();
    expect($admin->fresh()->current_plan_slug)->toBe('pro');
});

test('active Pro user cannot subscribe to any plan until Pro expires, then cron downgrades and re-opens checkout', function () {
    $proUser = User::factory()->create([
        'role' => 'customer',
        'current_plan_slug' => 'pro',
        'plan_started_at' => now()->subMonth(),
        'plan_expires_at' => now()->addMonths(11),
    ]);

    // Đang còn Pro -> chặn cả Pro lẫn Plus (409 ALREADY_PRO_ACTIVE)
    $this->actingAs($proUser)
        ->postJson(route('checkout.process'), [
            'plan_id' => $this->proPlan->id,
            'customer_phone' => '0911223344',
            'payment_method' => 'vietqr',
        ])
        ->assertStatus(409)
        ->assertJsonPath('code', 'ALREADY_PRO_ACTIVE');

    $this->actingAs($proUser)
        ->postJson(route('checkout.process'), [
            'plan_id' => $this->plusPlan->id,
            'customer_phone' => '0911223344',
            'payment_method' => 'vietqr',
        ])
        ->assertStatus(409)
        ->assertJsonPath('code', 'ALREADY_PRO_ACTIVE');

    $this->actingAs($proUser)
        ->get(route('checkout.show', 'pro'))
        ->assertOk()
        ->assertSee('Tài Khoản Đang Sử Dụng Gói Pro VIP')
        ->assertDontSee('id="checkout-form"', false);

    // Mô phỏng gói Pro hết hạn -> chạy Cron gỡ gói Pro về Premium
    $proUser->forceFill(['plan_expires_at' => now()->subMinute()])->save();

    $this->artisan('mayhen:sync-plan-expirations')->assertSuccessful();

    $proUser->refresh();
    expect($proUser->current_plan_slug)->toBe('premium')
        ->and($proUser->plan_expires_at)->toBeNull()
        ->and($proUser->active_plan_order_id)->toBeNull();

    // Sau khi hết hạn Pro -> được phép đăng ký lại Pro bình thường
    $this->actingAs($proUser)
        ->postJson(route('checkout.process'), [
            'plan_id' => $this->proPlan->id,
            'customer_phone' => '0911223344',
            'payment_method' => 'vietqr',
        ])
        ->assertOk()
        ->assertJsonPath('success', true);
});

test('tier upgrade ladder: free/premium can buy Plus or Pro, active Plus can only upgrade to Pro', function () {
    // 1. Tài khoản Premium (miễn phí khi đăng nhập) nâng lên Plus
    $member = User::factory()->create(['current_plan_slug' => 'premium']);
    $this->actingAs($member)
        ->postJson(route('checkout.process'), [
            'plan_id' => $this->plusPlan->id,
            'customer_phone' => '0912345678',
            'payment_method' => 'vietqr',
        ])
        ->assertOk()
        ->assertJsonPath('success', true);

    // 2. Tài khoản đang dùng Plus còn hạn: chặn mua trùng Plus, cho phép nâng cấp lên Pro
    $plusUser = User::factory()->create([
        'current_plan_slug' => 'plus',
        'plan_started_at' => now()->subMonth(),
        'plan_expires_at' => now()->addMonths(5),
    ]);

    $this->actingAs($plusUser)
        ->postJson(route('checkout.process'), [
            'plan_id' => $this->plusPlan->id,
            'customer_phone' => '0912345678',
            'payment_method' => 'vietqr',
        ])
        ->assertStatus(409)
        ->assertJsonPath('code', 'ALREADY_PLUS_ACTIVE');

    $this->actingAs($plusUser)
        ->postJson(route('checkout.process'), [
            'plan_id' => $this->proPlan->id,
            'customer_phone' => '0912345678',
            'payment_method' => 'vietqr',
        ])
        ->assertOk()
        ->assertJsonPath('success', true);
});

test('user with an active pending order cannot create another order until cancelling or expiry', function () {
    $user = User::factory()->create(['current_plan_slug' => 'premium']);
    $otherUser = User::factory()->create(['current_plan_slug' => 'premium']);

    // 1. Tạo đơn Plus đầu tiên (pending)
    $firstRes = $this->actingAs($user)
        ->postJson(route('checkout.process'), [
            'plan_id' => $this->plusPlan->id,
            'customer_phone' => '0912345678',
            'payment_method' => 'vietqr',
        ])
        ->assertOk();

    $firstCode = $firstRes->json('order_code');

    // 2. Cố gắng tạo đơn thứ 2 (Pro hoặc Plus) khi đơn 1 chưa xong -> 409 PENDING_ORDER_EXISTS
    $this->actingAs($user)
        ->postJson(route('checkout.process'), [
            'plan_id' => $this->proPlan->id,
            'customer_phone' => '0912345678',
            'payment_method' => 'vietqr',
        ])
        ->assertStatus(409)
        ->assertJsonPath('code', 'PENDING_ORDER_EXISTS')
        ->assertJsonPath('pending_order_code', $firstCode);

    expect(Order::where('user_id', $user->id)->where('status', 'pending')->count())->toBe(1);

    // Trang /thanh-toan/pro hiện thông báo khóa phiên đang chờ
    $this->actingAs($user)
        ->get(route('checkout.show', 'pro'))
        ->assertOk()
        ->assertSee('Bạn Đang Có Phiên Thanh Toán Chưa Hoàn Tất')
        ->assertSee($firstCode);

    // 3. Người dùng khác không được phép hủy đơn pending của user này -> 403
    $this->actingAs($otherUser)
        ->postJson(route('checkout.cancel', $firstCode))
        ->assertForbidden();

    // 4. Chính chủ hủy phiên pending -> chuyển cancelled và mở khóa tạo đơn Pro mới
    $this->actingAs($user)
        ->postJson(route('checkout.cancel', $firstCode))
        ->assertOk()
        ->assertJsonPath('success', true);

    expect(Order::where('order_code', $firstCode)->value('status'))->toBe('cancelled');

    $this->actingAs($user)
        ->postJson(route('checkout.process'), [
            'plan_id' => $this->proPlan->id,
            'customer_phone' => '0912345678',
            'payment_method' => 'vietqr',
        ])
        ->assertOk()
        ->assertJsonPath('success', true);
});

test('cron expires stale pending orders after 30 minutes and late SePay webhook still revives cancelled order safely', function () {
    $user = User::factory()->create(['current_plan_slug' => 'premium']);

    $staleOrder = Order::create([
        'order_code' => 'MHSTALE00001',
        'user_id' => $user->id,
        'plan_id' => $this->proPlan->id,
        'amount' => 199000,
        'status' => 'pending',
        'payment_method' => 'vietqr',
        'checkout_expires_at' => now()->subMinutes(5),
    ]);

    // Cron đóng đơn pending quá hạn
    $this->artisan('mayhen:sync-plan-expirations')->assertSuccessful();
    expect($staleOrder->fresh()->status)->toBe('cancelled');

    // User có thể tạo đơn mới nếu muốn, đồng thời nếu tiền của đơn cũ vẫn về muộn qua SePay Webhook -> vẫn phục hồi sang paid & nâng Pro
    $this->postJson(route('webhook.payment'), [
        'id' => 661122,
        'accountNumber' => '0988776655',
        'transferType' => 'in',
        'transferAmount' => 199000,
        'code' => 'MHSTALE00001',
        'content' => 'Chuyen muon MHSTALE00001',
    ], [
        'Authorization' => 'Apikey SEPAY_SECRET_LIFECYCLE_2026',
    ])->assertOk()->assertJsonPath('success', true);

    expect($staleOrder->fresh()->status)->toBe('paid')
        ->and($user->fresh()->current_plan_slug)->toBe('pro');
});

test('pricing page displays accurate dynamic buttons for logged-in Pro, Plus, and Admin users', function () {
    $proUser = User::factory()->create([
        'current_plan_slug' => 'pro',
        'plan_expires_at' => now()->addMonths(6),
    ]);
    $plusUser = User::factory()->create([
        'current_plan_slug' => 'plus',
        'plan_expires_at' => now()->addMonths(4),
    ]);
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($proUser)
        ->get(route('pricing'))
        ->assertOk()
        ->assertSee('Tài khoản của bạn đang ở Gói Pro VIP')
        ->assertSee('Tài Khoản Đang Ở Gói Pro');

    $this->actingAs($plusUser)
        ->get(route('pricing'))
        ->assertOk()
        ->assertSee('Nâng Cấp Lên Pro VIP →');

    $this->actingAs($admin)
        ->get(route('pricing'))
        ->assertOk()
        ->assertSee('Đặc Quyền Admin (Pro Vĩnh Viễn)');
});

test('cancelling a pending session immediately invalidates the shared payer link and realtime polling status', function () {
    $owner = User::factory()->create([
        'name' => 'Nguyễn Minh Anh',
        'email' => 'minhanh@mayhen.vn',
        'current_plan_slug' => 'premium',
    ]);

    // 1. Chính chủ tạo phiên thanh toán
    $createRes = $this->actingAs($owner)
        ->postJson(route('checkout.process'), [
            'plan_id' => $this->proPlan->id,
            'customer_phone' => '0912345678',
            'payment_method' => 'vietqr',
        ])
        ->assertOk();

    $orderCode = $createRes->json('order_code');
    $token = $createRes->json('checkout_token');
    $sessionUrl = route('checkout.session', ['orderCode' => $orderCode, 'token' => $token]);

    // 2. Người thanh toán hộ (chưa đăng nhập) mở link phiên trước khi hủy -> thấy mã QR & trạng thái chưa kết thúc
    auth()->logout();
    $this->get($sessionUrl)
        ->assertOk()
        ->assertSee('mayhen-checkout-resume-data', false)
        ->assertSee('0988776655')
        ->assertDontSee('Nhờ người thân thanh toán hộ?');

    $this->withHeaders(['X-Checkout-Token' => $token])
        ->getJson(route('checkout.status', $orderCode))
        ->assertOk()
        ->assertJsonPath('status', 'pending')
        ->assertJsonPath('is_terminated', false)
        ->assertJsonPath('is_cancelled', false);

    // 3. Chính chủ bấm hủy phiên thanh toán
    $this->actingAs($owner)
        ->postJson(route('checkout.cancel', $orderCode))
        ->assertOk()
        ->assertJsonPath('success', true);

    $cancelledOrder = Order::where('order_code', $orderCode)->firstOrFail();
    expect($cancelledOrder->status)->toBe('cancelled')
        ->and($cancelledOrder->checkout_expires_at->isPast() || $cancelledOrder->checkout_expires_at->equalTo(now()))->toBeTrue();

    // 4. Bên người thanh toán hộ đang mở tab sẵn -> polling status nhận ngay is_terminated = true & is_cancelled = true
    auth()->logout();
    $this->withHeaders(['X-Checkout-Token' => $token])
        ->getJson(route('checkout.status', $orderCode))
        ->assertOk()
        ->assertJsonPath('status', 'cancelled')
        ->assertJsonPath('is_cancelled', true)
        ->assertJsonPath('is_terminated', true)
        ->assertJsonPath('terminated_title', 'Phiên Thanh Toán Đã Bị Hủy');

    // 5. Người thanh toán hộ mở lại / F5 link chia sẻ -> TUYỆT ĐỐI KHÔNG còn QR, KHÔNG còn payload STK, báo đỏ Phiên Đã Bị Hủy
    $this->get($sessionUrl)
        ->assertOk()
        ->assertSee('Phiên Thanh Toán Đã Bị Hủy')
        ->assertSee('Vui lòng KHÔNG chuyển khoản cho mã đơn này')
        ->assertDontSee('mayhen-checkout-resume-data', false)
        ->assertDontSee('0988776655');
});

test('expired pending session automatically invalidates shared payer link without waiting for cron', function () {
    $owner = User::factory()->create(['current_plan_slug' => 'premium']);

    $expiredOrder = Order::create([
        'order_code' => 'MHEXPIRED999',
        'user_id' => $owner->id,
        'plan_id' => $this->proPlan->id,
        'amount' => 199000,
        'status' => 'pending',
        'payment_method' => 'vietqr',
        'checkout_expires_at' => now()->subMinutes(2),
    ]);

    $sessionUrl = route('checkout.session', [
        'orderCode' => $expiredOrder->order_code,
        'token' => $expiredOrder->checkout_token,
    ]);

    // Mở trực tiếp link chia sẻ khi đã quá 30 phút -> tự chuyển cancelled và ẩn hoàn toàn QR/STK
    $this->get($sessionUrl)
        ->assertOk()
        ->assertSee('Phiên Thanh Toán Đã Bị Hủy')
        ->assertDontSee('mayhen-checkout-resume-data', false)
        ->assertDontSee('0988776655');

    expect($expiredOrder->fresh()->status)->toBe('cancelled');
});
