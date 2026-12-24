<?php

use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\Order;
use App\Models\Plan;
use App\Models\User;
use App\Models\Wedding;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;

beforeEach(function () {
    Cache::forget('mayhen_pricing_plans');

    $this->template = InvitationTemplate::create([
        'name' => 'Mẫu Nâng Cấp Gói',
        'slug' => 'mau-nang-cap-test',
        'thumbnail_url' => '/assets/client/images/hero-default.webp',
        'is_active' => true,
        'current_version' => 'v1',
        'default_config' => ['tier' => 'free'],
    ]);

    $this->user = User::factory()->create([
        'name' => 'Nguyễn Thành Đạt',
        'email' => 'dat@example.com',
        'phone' => '0912345678',
    ]);

    $this->wedding = Wedding::create([
        'user_id' => $this->user->id,
        'groom_name' => 'Thành Đạt',
        'bride_name' => 'Bích Ngọc',
        'wedding_date' => now()->addDays(40)->toDateString(),
    ]);

    $this->invitation = Invitation::create([
        'wedding_id' => $this->wedding->id,
        'template_id' => $this->template->id,
        'slug' => 'dat-ngoc-upgrade-test',
        'is_published' => false,
        'expires_at' => null,
    ]);

    $this->plan = Plan::create([
        'name' => 'Gói Plus Lãng Mạn',
        'slug' => 'plus',
        'price' => 299000,
        'duration_days' => 180,
        'is_active' => true,
        'features' => ['Không giới hạn khách mời', 'Nhạc nền độc quyền'],
    ]);
});

test('checkout page displays invitation target when invitation_id query is passed', function () {
    $response = $this->actingAs($this->user)->get(route('checkout.show', [
        'planSlug' => $this->plan->slug,
        'invitation_id' => $this->invitation->id,
    ]));

    $response->assertOk();
    $response->assertSee('Thành Đạt');
    $response->assertSee('Bích Ngọc');
    $response->assertSee('Áp Dụng Kích Hoạt Cho Thiệp Cưới:');
    $response->assertSee('value="'.$this->invitation->id.'"', false);
});

test('pricing page retains invitation parameter in checkout links', function () {
    $response = $this->actingAs($this->user)->get(route('pricing', [
        'invitation_id' => $this->invitation->id,
    ]));

    $response->assertOk();
    $response->assertSee('Nâng Cấp Gói Thiệp Cưới');
    $response->assertSee('invitation_id='.$this->invitation->id);
});

test('checkout process associates order with specified invitation', function () {
    Config::set('services.sepay.bank_code', 'MB');
    Config::set('services.sepay.bank_name', 'MBBank');
    Config::set('services.sepay.bank_account', '123456789');
    Config::set('services.sepay.bank_account_name', 'CTY MAY HEN');

    $response = $this->actingAs($this->user)->postJson(route('checkout.process'), [
        'plan_id' => $this->plan->id,
        'invitation_id' => $this->invitation->id,
        'customer_name' => $this->user->name,
        'customer_email' => $this->user->email,
        'customer_phone' => $this->user->phone,
        'payment_method' => 'vietqr',
    ]);

    $response->assertOk();
    $response->assertJson(['success' => true]);

    $this->assertDatabaseHas('orders', [
        'user_id' => $this->user->id,
        'plan_id' => $this->plan->id,
        'invitation_id' => $this->invitation->id,
        'status' => 'pending',
        'amount' => 299000,
    ]);
});

test('sepay webhook confirms payment and automatically activates the invitation with expires_at extension', function () {
    $order = Order::create([
        'order_code' => 'MHTESTWEB1',
        'user_id' => $this->user->id,
        'plan_id' => $this->plan->id,
        'invitation_id' => $this->invitation->id,
        'amount' => 299000,
        'status' => 'pending',
        'payment_method' => 'vietqr',
    ]);

    $secret = 'test-secret-webhook-key-123';
    Config::set('services.sepay.webhook_secret', $secret);
    Config::set('services.sepay.bank_account', '123456789');

    $timestamp = (string) time();
    $content = 'MHTESTWEB1 chuyen tien thanh toan goi thiep';
    $payload = [
        'transferType' => 'in',
        'accountNumber' => '123456789',
        'code' => $order->order_code,
        'transferAmount' => 299000,
        'content' => $content,
        'referenceCode' => 'REF12345678',
    ];
    $rawBody = json_encode($payload);
    $signature = 'sha256='.hash_hmac('sha256', $timestamp.'.'.$rawBody, $secret);

    $response = $this->postJson(route('webhook.payment'), $payload, [
        'X-SePay-Timestamp' => $timestamp,
        'X-SePay-Signature' => $signature,
    ]);

    $response->assertOk();
    $response->assertJson(['success' => true]);

    // Đơn hàng đổi thành paid
    expect($order->fresh()->isPaid())->toBeTrue();

    // Thiệp cưới được kích hoạt xuất bản và gia hạn 180 ngày
    $this->invitation->refresh();
    expect($this->invitation->is_published)->toBeTrue();
    expect($this->invitation->expires_at)->not->toBeNull();
    expect($this->invitation->expires_at->gt(now()->addDays(170)))->toBeTrue();
});
