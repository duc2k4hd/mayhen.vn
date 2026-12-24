<?php

use App\Models\CommunityPartnerSubscription;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\MetaverseEvent;
use App\Models\MetaverseGiftOrder;
use App\Models\MetaverseParticipant;
use App\Models\MetaverseVenue;
use App\Models\Order;
use App\Models\Plan;
use App\Models\User;
use App\Models\Wedding;
use App\Services\Community\CommunityPaymentService;
use App\Services\Metaverse\MetaverseCommerceService;
use App\Services\Metaverse\MetaverseTokenService;
use App\Services\Payments\TinoPayGatewayService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

beforeEach(function () {
    Cache::flush();

    config([
        'services.payment.active_gateway' => 'tinopay',
        'services.payment.preflight_check' => false,
        'services.payment.maintenance_mode' => false,
        'services.payment.maintenance_message' => '',

        'services.sepay.bank_code' => 'MB',
        'services.sepay.bank_name' => 'MB Bank',
        'services.sepay.bank_account' => '0000000552004',
        'services.sepay.bank_account_name' => 'NGUYEN MINH DUC',
        'services.sepay.webhook_secret' => 'sepay_webhook_secret_test_token',
        'services.sepay.api_token' => 'sepay_api_token_test',
        'services.sepay.api_base_url' => 'https://userapi.sepay.vn/v2',
        'services.sepay.qr_template' => 'compact2',
        'services.sepay.monthly_quota' => 0,
        'services.sepay.maintenance_mode' => false,
        'services.sepay.maintenance_message' => '',

        'services.tinopay.bank_code' => 'BIDV',
        'services.tinopay.bank_name' => 'BIDV',
        'services.tinopay.bank_account' => '8803470055',
        'services.tinopay.virtual_account' => '963988U7YR76',
        'services.tinopay.bank_account_name' => 'NGUYEN MINH DUC',
        'services.tinopay.shop_name' => 'Hộ kinh doanh Thiệp cưới online Mây Hẹn',
        'services.tinopay.webhook_secret' => 'tinopay_webhook_secret_test_token',
        'services.tinopay.api_token' => 'tinopay_bearer_api_token_test',
        'services.tinopay.api_base_url' => 'https://api.tino.vn/service/TESTSVC/tinopay',
        'services.tinopay.qr_template' => 'standee',
        'services.tinopay.monthly_quota' => 0,
        'services.tinopay.maintenance_mode' => false,
        'services.tinopay.maintenance_message' => '',
    ]);
});

function createPaidTestPlan(string $slug = 'plus', int $price = 199000): Plan
{
    return Plan::create([
        'name' => $slug === 'pro' ? 'Gói Pro VIP' : 'Gói Plus',
        'slug' => $slug,
        'price' => $price,
        'duration_days' => $slug === 'pro' ? 365 : 180,
        'max_invitations' => $slug === 'pro' ? 30 : 10,
        'is_active' => true,
    ]);
}

test('checkout generates vietqr targeting configured tinopay virtual account without sepay domain', function () {
    $user = User::factory()->create();
    $plan = createPaidTestPlan('plus', 199000);

    $res = $this->actingAs($user)->postJson(route('checkout.process'), [
        'plan_id' => $plan->id,
        'customer_name' => 'Trần Minh Khôi',
        'customer_phone' => '0912345678',
        'payment_method' => 'tinopay',
    ]);

    $res->assertStatus(200)
        ->assertJson([
            'success' => true,
            'amount' => 199000,
            'bank_info' => [
                'bank_code' => 'BIDV',
                'bank_name' => 'BIDV',
                'account_number' => '963988U7YR76',
                'root_account_number' => '8803470055',
                'virtual_account' => '963988U7YR76',
                'is_virtual_account' => true,
                'account_name' => 'NGUYEN MINH DUC',
                'shop_name' => 'Hộ kinh doanh Thiệp cưới online Mây Hẹn',
            ],
        ]);

    $qrUrl = (string) $res->json('vietqr_url');
    $parts = parse_url($qrUrl);
    parse_str((string) ($parts['query'] ?? ''), $query);

    $upstreamUrl = (string) $res->json('tinopay_qr_url');
    $upstreamParts = parse_url($upstreamUrl);

    expect($parts['path'] ?? '')->toBe('/thanh-toan/qr-tinopay')
        ->and(($upstreamParts['scheme'] ?? '').'://'.($upstreamParts['host'] ?? '').($upstreamParts['path'] ?? ''))
        ->toBe('https://api.tino.vn/vietqr/img')
        ->and($query['bank'] ?? null)->toBe('BIDV')
        ->and($query['acc'] ?? null)->toBe('963988U7YR76')
        ->and($query['template'] ?? null)->toBe('standee')
        ->and($query['amount'] ?? null)->toBe('199000')
        ->and($query['des'] ?? null)->toBe($res->json('order_code'))
        ->and($query['holder'] ?? null)->toBe('NGUYEN MINH DUC')
        ->and($query['shop'] ?? null)->toBe('Hộ kinh doanh Thiệp cưới online Mây Hẹn')
        ->and($res->json('qr_fallback_url'))->toContain('img.vietqr.io/image/BIDV-963988U7YR76-print.png')
        ->and($res->json('sepay_qr_url'))->not->toContain('qr.sepay.vn');
});

test('tinopay qr proxy inlines external tino.vn logo images as base64 data uris to prevent broken icons in img tags', function () {
    $fakeSvg = '<svg xmlns="http://www.w3.org/2000/svg"><image href="https://tino.vn/assets/vietqr/vietqr-v.jpg"/><image href="https://tino.vn/assets/vietqr/napas247.png"/><image href="https://tino.vn/assets/banks/trim/BIDV.png"/></svg>';

    Http::fake([
        'https://api.tino.vn/vietqr/img*' => Http::response($fakeSvg, 200, ['Content-Type' => 'image/svg+xml; charset=utf-8']),
        'https://tino.vn/assets/vietqr/vietqr-v.jpg' => Http::response('FAKEJPG', 200, ['Content-Type' => 'image/jpeg']),
        'https://tino.vn/assets/vietqr/napas247.png' => Http::response('FAKEPNG1', 200, ['Content-Type' => 'image/png']),
        'https://tino.vn/assets/banks/trim/BIDV.png' => Http::response('FAKEPNG2', 200, ['Content-Type' => 'image/png']),
    ]);

    $resp = $this->get(route('checkout.tinopay_qr', [
        'bank' => 'BIDV',
        'acc' => '963988U7YR76',
        'template' => 'standee',
        'amount' => 99000,
        'des' => 'MHDEMO12345',
    ]));

    $resp->assertOk();
    expect((string) $resp->headers->get('Content-Type'))->toContain('image/svg+xml');
    $body = (string) $resp->getContent();
    expect($body)
        ->not->toContain('https://tino.vn/assets/')
        ->toContain('data:image/jpeg;base64,'.base64_encode('FAKEJPG'))
        ->toContain('data:image/png;base64,'.base64_encode('FAKEPNG1'))
        ->toContain('data:image/png;base64,'.base64_encode('FAKEPNG2'));
});

test('tinopay webhook authenticates via ALLPAY-TOKEN and Authorization Apikey, verifies virtualAccount, and settles idempotently', function () {
    $user = User::factory()->create();
    $plan = createPaidTestPlan('plus', 199000);

    $order = Order::create([
        'order_code' => 'MHTINO000001',
        'checkout_token' => bin2hex(random_bytes(32)),
        'user_id' => $user->id,
        'plan_id' => $plan->id,
        'amount' => 199000,
        'status' => 'pending',
        'payment_method' => 'tinopay',
        'checkout_expires_at' => now()->addMinutes(30),
    ]);

    // 1. Sai VA -> từ chối 422 dù đúng token
    $wrongVaRes = $this->withHeaders([
        'ALLPAY-TOKEN' => 'tinopay_webhook_secret_test_token',
    ])->postJson(route('webhook.tinopay'), [
        'transaction_id' => '20261208000001',
        'gateway' => 'BIDV',
        'accountNumber' => '8803470055',
        'virtualAccount' => '963988WRONG99',
        'code' => 'MHTINO000001',
        'content' => 'MHTINO000001 chuyen tien',
        'transferType' => 'in',
        'transferAmount' => 199000,
    ]);
    $wrongVaRes->assertStatus(422);
    expect($order->fresh()->status)->toBe('pending');

    // 2. Đúng ALLPAY-TOKEN + đúng VA 963988U7YR76 -> chốt paid thành công
    $okRes = $this->withHeaders([
        'ALLPAY-TOKEN' => 'tinopay_webhook_secret_test_token',
    ])->postJson(route('webhook.tinopay'), [
        'transaction_id' => '20261208000002',
        'gateway' => 'BIDV',
        'transactionDate' => '2026-12-08 13:15:00',
        'accountNumber' => '8803470055',
        'virtualAccount' => '963988U7YR76',
        'code' => 'MHTINO000001',
        'content' => 'MHTINO000001 thanh toan goi plus',
        'transferType' => 'in',
        'transferAmount' => 199000,
        'referenceCode' => 'FT261208TINO02',
    ]);
    $okRes->assertStatus(200)->assertJson(['success' => true]);

    $order->refresh();
    expect($order->status)->toBe('paid')
        ->and($order->provider_transaction_id)->toBe('20261208000002');

    // 3. Gửi lại cùng giao dịch qua Authorization: Apikey (retry từ TinoPay) -> idempotent 200
    $retryRes = $this->withHeaders([
        'Authorization' => 'Apikey tinopay_webhook_secret_test_token',
    ])->postJson(route('webhook.tinopay'), [
        'transaction_id' => '20261208000002',
        'gateway' => 'BIDV',
        'accountNumber' => '8803470055',
        'virtualAccount' => '963988U7YR76',
        'code' => 'MHTINO000001',
        'content' => 'MHTINO000001 thanh toan goi plus',
        'transferType' => 'in',
        'transferAmount' => 199000,
    ]);
    $retryRes->assertStatus(200)->assertJson(['success' => true]);
});

test('tinopay GET /api/transactions reconciles pending order using Bearer token and virtualAccount', function () {
    $user = User::factory()->create();
    $plan = createPaidTestPlan('pro', 399000);

    $order = Order::create([
        'order_code' => 'MHTINOAPI001',
        'checkout_token' => bin2hex(random_bytes(32)),
        'user_id' => $user->id,
        'plan_id' => $plan->id,
        'amount' => 399000,
        'status' => 'pending',
        'payment_method' => 'tinopay',
        'checkout_expires_at' => now()->addMinutes(30),
    ]);

    Http::fake([
        'https://api.tino.vn/service/TESTSVC/tinopay/transactions*' => Http::response([
            'data' => [
                'transactions' => [
                    [
                        'transaction_id' => 'TINO-TX-998877',
                        'gateway' => 'BIDV',
                        'accountNumber' => '8803470055',
                        'virtualAccount' => '963988U7YR76',
                        'transferType' => 'in',
                        'transferAmount' => 399000,
                        'code' => 'MHTINOAPI001',
                        'content' => 'MHTINOAPI001 nang cap pro',
                        'transactionDate' => '2026-12-08 13:20:00',
                    ],
                ],
            ],
        ], 200),
    ]);

    $res = $this->actingAs($user)
        ->withHeaders(['X-Checkout-Token' => $order->checkout_token])
        ->postJson(route('checkout.verify', $order->order_code));

    $res->assertStatus(200)->assertJson([
        'success' => true,
        'is_paid' => true,
    ]);

    Http::assertSent(function ($request) {
        return str_starts_with($request->url(), 'https://api.tino.vn/service/TESTSVC/tinopay/transactions')
            && $request->hasHeader('Authorization', 'Bearer tinopay_bearer_api_token_test');
    });

    expect($order->fresh()->status)->toBe('paid')
        ->and($order->fresh()->provider_transaction_id)->toBe('TINO-TX-998877');
});

test('monthly quota exhaustion switches checkout, session QR, community and metaverse commerce to payment maintenance while still accepting webhooks', function () {
    config(['services.tinopay.monthly_quota' => 1]);

    $plan = createPaidTestPlan('plus', 199000);
    $existingBuyer = User::factory()->create();
    $newBuyer = User::factory()->create();

    // Đã có 1 giao dịch thành công trong tháng -> chạm trần hạn mức 1/1
    Order::create([
        'order_code' => 'MHQUOTAPAID1',
        'user_id' => $existingBuyer->id,
        'plan_id' => $plan->id,
        'amount' => 199000,
        'status' => 'paid',
        'payment_method' => 'tinopay',
        'paid_at' => now(),
    ]);

    // 1. Trang checkout hiển thị banner Thanh Toán Tạm Thời Bảo Trì và ẩn form tạo QR
    $showRes = $this->actingAs($newBuyer)->get(route('checkout.show', 'plus'));
    $showRes->assertStatus(200)
        ->assertSee('Thanh Toán Tạm Thời Bảo Trì')
        ->assertDontSee('id="checkout-form"', false);

    // 2. API tạo đơn mới bị chặn 503 maintenance & không tạo bản ghi Order rác
    $processRes = $this->actingAs($newBuyer)->postJson(route('checkout.process'), [
        'plan_id' => $plan->id,
        'customer_name' => 'Khách Mới',
        'customer_phone' => '0909888777',
        'payment_method' => 'tinopay',
    ]);
    $processRes->assertStatus(503)
        ->assertJson([
            'success' => false,
            'maintenance' => true,
            'code' => 'QUOTA_EXCEEDED',
        ]);
    expect(Order::where('user_id', $newBuyer->id)->count())->toBe(0);

    // 3. Đơn pending cũ mở lại link phiên cũng ẩn QR & báo bảo trì
    $pendingOld = Order::create([
        'order_code' => 'MHPENDOLD001',
        'checkout_token' => bin2hex(random_bytes(32)),
        'user_id' => $newBuyer->id,
        'plan_id' => $plan->id,
        'amount' => 199000,
        'status' => 'pending',
        'payment_method' => 'tinopay',
        'checkout_expires_at' => now()->addMinutes(20),
    ]);
    $sessionRes = $this->actingAs($newBuyer)->get(route('checkout.session', [
        'orderCode' => $pendingOld->order_code,
        'token' => $pendingOld->checkout_token,
    ]));
    $sessionRes->assertStatus(200)
        ->assertSee('Thanh Toán Tạm Thời Bảo Trì')
        ->assertDontSee('api.tino.vn')
        ->assertDontSee('img.vietqr.io');

    // 4. Đăng ký gói Đối tác Cộng đồng 299k cũng trả 503 bảo trì
    $communityRes = $this->actingAs($newBuyer)->postJson(route('community.partner_subscribe'));
    $communityRes->assertStatus(503)
        ->assertJson([
            'success' => false,
            'maintenance' => true,
            'code' => 'QUOTA_EXCEEDED',
        ]);

    // 5. Nhưng nếu khách đã lỡ chuyển tiền từ trước, Webhook TinoPay vẫn chốt đơn bình thường
    $webhookRes = $this->withHeaders([
        'ALLPAY-TOKEN' => 'tinopay_webhook_secret_test_token',
    ])->postJson(route('webhook.tinopay'), [
        'transaction_id' => 'TINO-LATE-WEBHOOK-01',
        'gateway' => 'BIDV',
        'accountNumber' => '8803470055',
        'virtualAccount' => '963988U7YR76',
        'code' => 'MHPENDOLD001',
        'content' => 'MHPENDOLD001 chuyen tien truoc khi bao tri',
        'transferType' => 'in',
        'transferAmount' => 199000,
    ]);
    $webhookRes->assertStatus(200)->assertJson(['success' => true]);
    expect($pendingOld->fresh()->status)->toBe('paid');
});

test('tinopay API HTTP 402 quota error automatically trips circuit breaker into payment maintenance and resets on healthy test', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $buyer = User::factory()->create();
    $plan = createPaidTestPlan('plus', 199000);

    // 1. TinoPay trả về HTTP 402 hết hạn mức -> tự động kích hoạt mạch bảo vệ Bảo Trì
    Http::fake([
        'https://api.tino.vn/service/TESTSVC/tinopay/transactions*' => Http::response([
            'error' => 'quota_exceeded',
            'message' => 'Tài khoản TinoPay đã vượt hạn mức giao dịch tháng',
        ], 402),
    ]);

    $gateway = app(TinoPayGatewayService::class);
    $probe = $gateway->testApiConnection();
    expect($probe['ok'])->toBeFalse();

    $availAfterTrip = $gateway->getPaymentAvailability();
    expect($availAfterTrip['available'])->toBeFalse()
        ->and($availAfterTrip['maintenance'])->toBeTrue()
        ->and($availAfterTrip['code'])->toBe('QUOTA_CIRCUIT_TRIPPED');

    // Khách thử tạo đơn -> nhận 503 Đang bảo trì thanh toán
    $blockedRes = $this->actingAs($buyer)->postJson(route('checkout.process'), [
        'plan_id' => $plan->id,
        'customer_name' => 'Lê Minh Anh',
        'customer_phone' => '0987654321',
        'payment_method' => 'tinopay',
    ]);
    $blockedRes->assertStatus(503)
        ->assertJson([
            'success' => false,
            'maintenance' => true,
            'code' => 'QUOTA_CIRCUIT_TRIPPED',
        ]);

    // 2. Admin nâng hạn mức xong và bấm gỡ bảo trì -> thanh toán mở lại bình thường
    $this->actingAs($admin)
        ->post(route('admin.settings.banking.reset_maintenance'))
        ->assertRedirect();

    expect($gateway->getPaymentAvailability()['available'])->toBeTrue();

    $okRes = $this->actingAs($buyer)->postJson(route('checkout.process'), [
        'plan_id' => $plan->id,
        'customer_name' => 'Lê Minh Anh',
        'customer_phone' => '0987654321',
        'payment_method' => 'tinopay',
    ]);
    $okRes->assertStatus(200)->assertJson(['success' => true]);
});

test('metaverse 3d gift checkout returns 503 payment maintenance when manual maintenance mode is enabled', function () {
    config([
        'services.tinopay.maintenance_mode' => true,
        'services.tinopay.maintenance_message' => 'Đang bảo trì thanh toán TinoPay để nâng hạn mức.',
    ]);

    $owner = User::factory()->create();
    $wedding = Wedding::create([
        'user_id' => $owner->id,
        'groom_name' => 'Minh Quân',
        'bride_name' => 'Ngọc Lan',
        'wedding_date' => now()->addDays(10)->toDateString(),
    ]);

    $template = InvitationTemplate::create([
        'slug' => 'tpl-mv-'.uniqid(),
        'name' => 'Mẫu Test Metaverse',
        'category' => 'luxury',
        'thumbnail_url' => '/assets/client/images/placeholder.webp',
        'is_active' => true,
    ]);

    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $template->id,
        'slug' => 'inv-mv-'.uniqid(),
        'title' => 'Thiệp Cưới Test',
        'is_published' => true,
    ]);

    $venue = MetaverseVenue::create([
        'slug' => 'venue-test-'.uniqid(),
        'name' => 'Sảnh Hoàng Gia',
        'version' => 'v1',
        'asset_manifest_json' => ['glb_url' => '/assets/test.glb'],
        'slot_blueprint_json' => ['tables' => []],
        'default_schedule_json' => [],
        'max_official_tables' => 20,
        'max_instance_capacity' => 200,
        'is_active' => true,
    ]);

    $event = MetaverseEvent::create([
        'uuid' => (string) Str::uuid(),
        'wedding_id' => $wedding->id,
        'invitation_id' => $invitation->id,
        'owner_user_id' => $owner->id,
        'venue_id' => $venue->id,
        'slug' => 'mv-maint-'.uniqid(),
        'status' => MetaverseEvent::STATUS_ACTIVE,
        'timezone' => 'Asia/Ho_Chi_Minh',
        'wedding_date' => $wedding->wedding_date,
        'opens_at' => now()->subHour(),
        'ending_starts_at' => now()->addHours(2),
        'closes_at' => now()->addHours(3),
        'hydrated_snapshot_json' => [],
        'custom_overrides_json' => [],
        'customized_fields_json' => [],
        'settings_json' => [],
    ]);

    $participant = MetaverseParticipant::create([
        'metaverse_event_id' => $event->id,
        'participant_uuid' => (string) Str::uuid(),
        'display_name' => 'Khách Mời 3D',
        'role' => 'guest',
        'avatar_style' => 'classic',
        'last_instance_id' => 'main-0',
    ]);

    $tokens = app(MetaverseTokenService::class)->issueTokens($event, $participant);
    $giftCatalog = config('metaverse.gift_catalog', []);
    $giftType = $giftCatalog[0]['type'] ?? 'sky_lantern_wish';

    $res = $this->withHeaders([
        'X-Metaverse-Token' => $tokens['access_token'],
    ])->postJson(route('metaverse.api.gifts.checkout', ['slug' => $event->slug]), [
        'gift_type' => $giftType,
        'wish_message' => 'Chúc trăm năm hạnh phúc',
    ]);

    $res->assertStatus(503)
        ->assertJson([
            'ok' => false,
            'maintenance' => true,
            'code' => 'PAYMENT_MAINTENANCE',
            'message' => 'Đang bảo trì thanh toán TinoPay để nâng hạn mức.',
        ]);
});

test('dual gateway switcher toggles cleanly between SePay and TinoPay while keeping independent profiles', function () {
    $plan = createPaidTestPlan('plus', 199000);
    $sepayUser = User::factory()->create();
    $tinopayUser = User::factory()->create();

    // 1. Khi bật SePay -> sinh QR MB Bank + fallback qr.sepay.vn
    config(['services.payment.active_gateway' => 'sepay']);
    $sepayRes = $this->actingAs($sepayUser)->postJson(route('checkout.process'), [
        'plan_id' => $plan->id,
        'customer_name' => 'Khách SePay',
        'customer_phone' => '0911223344',
        'payment_method' => 'vietqr',
    ]);
    $sepayRes->assertStatus(200)->assertJson([
        'success' => true,
        'gateway' => 'sepay',
        'gateway_label' => 'SePay',
        'bank_info' => [
            'bank_code' => 'MB',
            'account_number' => '0000000552004',
            'is_virtual_account' => false,
        ],
    ]);
    expect($sepayRes->json('vietqr_url'))->toContain('img.vietqr.io/image/MB-0000000552004-compact2.png')
        ->and($sepayRes->json('sepay_qr_url'))->toContain('qr.sepay.vn');

    // 2. Khi chuyển sang TinoPay -> sinh QR chính thức api.tino.vn/vietqr/img kèm VA 963988U7YR76, holder & shop
    config(['services.payment.active_gateway' => 'tinopay']);
    $tinoRes = $this->actingAs($tinopayUser)->postJson(route('checkout.process'), [
        'plan_id' => $plan->id,
        'customer_name' => 'Khách TinoPay',
        'customer_phone' => '0922334455',
        'payment_method' => 'vietqr',
    ]);
    $tinoRes->assertStatus(200)->assertJson([
        'success' => true,
        'gateway' => 'tinopay',
        'gateway_label' => 'TinoPay',
        'bank_info' => [
            'bank_code' => 'BIDV',
            'account_number' => '963988U7YR76',
            'root_account_number' => '8803470055',
            'is_virtual_account' => true,
            'shop_name' => 'Hộ kinh doanh Thiệp cưới online Mây Hẹn',
        ],
    ]);
    $tinoQrParts = parse_url((string) $tinoRes->json('vietqr_url'));
    parse_str((string) ($tinoQrParts['query'] ?? ''), $tinoQrQuery);
    $tinoUpstreamParts = parse_url((string) $tinoRes->json('tinopay_qr_url'));
    expect($tinoQrParts['path'] ?? '')->toBe('/thanh-toan/qr-tinopay')
        ->and(($tinoUpstreamParts['host'] ?? '').($tinoUpstreamParts['path'] ?? ''))->toBe('api.tino.vn/vietqr/img')
        ->and($tinoQrQuery['acc'] ?? null)->toBe('963988U7YR76')
        ->and($tinoQrQuery['shop'] ?? null)->toBe('Hộ kinh doanh Thiệp cưới online Mây Hẹn')
        ->and($tinoRes->json('sepay_qr_url'))->not->toContain('qr.sepay.vn');

    // 3. Admin lưu song song cả 2 cổng trong /admin/settings/banking
    $configPath = storage_path('app/settings/banking.json');
    $backupJson = File::exists($configPath) ? File::get($configPath) : null;

    try {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('admin.settings.banking'))
            ->assertOk()
            ->assertSee('Sử dụng SePay')
            ->assertSee('Sử dụng TinoPay')
            ->assertSee('Tự động kiểm tra sức khỏe');

        $this->actingAs($admin)
            ->post(route('admin.settings.banking.update'), [
                'active_gateway' => 'sepay',
                'preflight_check' => '1',
                'maintenance_mode' => '0',
                'maintenance_message' => '',
                'sepay' => [
                    'bank_code' => 'MB',
                    'bank_name' => 'MB Bank',
                    'bank_account' => '0000000552004',
                    'bank_account_name' => 'NGUYEN MINH DUC',
                    'qr_template' => 'compact2',
                    'api_base_url' => 'https://userapi.sepay.vn/v2',
                    'monthly_quota' => 50,
                ],
                'tinopay' => [
                    'bank_code' => 'BIDV',
                    'bank_name' => 'BIDV',
                    'bank_account' => '8803470055',
                    'virtual_account' => '963988U7YR76',
                    'bank_account_name' => 'NGUYEN MINH DUC',
                    'shop_name' => 'Hộ kinh doanh Thiệp cưới online Mây Hẹn',
                    'qr_template' => 'standee',
                    'api_base_url' => 'https://api.tino.vn/service/TESTSVC/tinopay',
                    'monthly_quota' => 100,
                ],
            ])
            ->assertSessionHas('success');

        $saved = json_decode((string) File::get($configPath), true);
        expect($saved['active_gateway'])->toBe('sepay')
            ->and($saved['preflight_check'])->toBeTrue()
            ->and($saved['sepay']['bank_account'])->toBe('0000000552004')
            ->and($saved['sepay']['monthly_quota'])->toBe(50)
            ->and($saved['tinopay']['virtual_account'])->toBe('963988U7YR76')
            ->and($saved['tinopay']['shop_name'])->toBe('Hộ kinh doanh Thiệp cưới online Mây Hẹn')
            ->and($saved['tinopay']['qr_template'])->toBe('standee')
            ->and($saved['tinopay']['monthly_quota'])->toBe(100);
    } finally {
        if ($backupJson !== null) {
            File::put($configPath, $backupJson);
        }
    }
});

test('SePay pre-QR preflight immediately returns Thanh toan tam thoi bao tri on server error, auth error, or quota error before showing QR', function () {
    config([
        'services.payment.active_gateway' => 'sepay',
        'services.payment.preflight_check' => true,
    ]);

    $plan = createPaidTestPlan('plus', 199000);
    $buyer = User::factory()->create();

    // Case A: SePay API lỗi 500 -> chặn ngay trước khi hiển thị QR
    Http::fake([
        'https://userapi.sepay.vn/v2/transactions*' => Http::response(['message' => 'Internal Server Error'], 500),
    ]);

    $this->actingAs($buyer)
        ->get(route('checkout.show', 'plus'))
        ->assertOk()
        ->assertSee('Thanh Toán Tạm Thời Bảo Trì')
        ->assertDontSee('id="checkout-form"', false);

    $res500 = $this->actingAs($buyer)->postJson(route('checkout.process'), [
        'plan_id' => $plan->id,
        'customer_name' => 'Khách Hàng SePay',
        'customer_phone' => '0988111222',
        'payment_method' => 'vietqr',
    ]);
    $res500->assertStatus(503)->assertJson([
        'success' => false,
        'maintenance' => true,
        'code' => 'GATEWAY_ERROR_MAINTENANCE',
    ]);
    expect($res500->json('message'))->toContain('Thanh toán tạm thời bảo trì')
        ->and(Order::where('user_id', $buyer->id)->count())->toBe(0);

    // Mạch bảo vệ SePay không làm ảnh hưởng TinoPay nếu Admin chuyển sang TinoPay!
    config([
        'services.payment.active_gateway' => 'tinopay',
        'services.payment.preflight_check' => false,
    ]);
    expect(app(TinoPayGatewayService::class)->getPaymentAvailability()['available'])->toBeTrue();

    // Case B: SePay API báo 402 hết hạn mức -> chặn ngay với code QUOTA_CIRCUIT_TRIPPED
    Cache::flush();
    Http::swap(new Factory);
    config([
        'services.payment.active_gateway' => 'sepay',
        'services.payment.preflight_check' => true,
    ]);
    Http::fake([
        'https://userapi.sepay.vn/v2/transactions*' => Http::response([
            'error' => 'quota_exceeded',
            'message' => 'Tài khoản SePay đã hết hạn mức tháng',
        ], 402),
    ]);

    $res402 = $this->actingAs($buyer)->postJson(route('checkout.process'), [
        'plan_id' => $plan->id,
        'customer_name' => 'Khách Hàng SePay',
        'customer_phone' => '0988111222',
        'payment_method' => 'vietqr',
    ]);
    $res402->assertStatus(503)->assertJson([
        'success' => false,
        'maintenance' => true,
        'code' => 'QUOTA_CIRCUIT_TRIPPED',
    ]);
    expect($res402->json('message'))->toContain('Thanh toán tạm thời bảo trì');

    // Case C: SePay API báo 401 lỗi xác thực token -> cũng chặn ngay trước khi hiển thị QR
    Cache::flush();
    Http::swap(new Factory);
    Http::fake([
        'https://userapi.sepay.vn/v2/transactions*' => Http::response(['message' => 'Unauthorized'], 401),
    ]);

    $res401 = $this->actingAs($buyer)->postJson(route('checkout.process'), [
        'plan_id' => $plan->id,
        'customer_name' => 'Khách Hàng SePay',
        'customer_phone' => '0988111222',
        'payment_method' => 'vietqr',
    ]);
    $res401->assertStatus(503)->assertJson([
        'success' => false,
        'maintenance' => true,
        'code' => 'GATEWAY_ERROR_MAINTENANCE',
    ]);

    // Case D: SePay API khỏe 200 OK -> lưu đệm 90 giây (chỉ gửi 1 HTTP probe cho nhiều request liên tiếp) và trả QR bình thường
    Cache::flush();
    Http::swap(new Factory);
    Http::fake([
        'https://userapi.sepay.vn/v2/transactions*' => Http::response([
            'status' => 'success',
            'data' => [],
        ], 200),
    ]);

    $this->actingAs($buyer)->get(route('checkout.show', 'plus'))->assertOk()->assertSee('id="checkout-form"', false);
    $resOk = $this->actingAs($buyer)->postJson(route('checkout.process'), [
        'plan_id' => $plan->id,
        'customer_name' => 'Khách Hàng SePay',
        'customer_phone' => '0988111222',
        'payment_method' => 'vietqr',
    ]);
    $resOk->assertStatus(200)->assertJson(['success' => true, 'gateway' => 'sepay']);
    Http::assertSentCount(1);
});

test('SePay and TinoPay webhooks settle orders independently even while the other gateway is active', function () {
    config(['services.payment.active_gateway' => 'tinopay']);

    $plan = createPaidTestPlan('plus', 199000);
    $userSepay = User::factory()->create();
    $userTino = User::factory()->create();

    $sepayOrder = Order::create([
        'order_code' => 'MHDUALSEP001',
        'checkout_token' => bin2hex(random_bytes(32)),
        'user_id' => $userSepay->id,
        'plan_id' => $plan->id,
        'amount' => 199000,
        'status' => 'pending',
        'payment_method' => 'sepay',
        'checkout_expires_at' => now()->addMinutes(30),
    ]);

    $tinoOrder = Order::create([
        'order_code' => 'MHDUALTIN001',
        'checkout_token' => bin2hex(random_bytes(32)),
        'user_id' => $userTino->id,
        'plan_id' => $plan->id,
        'amount' => 199000,
        'status' => 'pending',
        'payment_method' => 'tinopay',
        'checkout_expires_at' => now()->addMinutes(30),
    ]);

    // Webhook SePay gọi /api/payments/sepay/webhook dùng secret & STK SePay (MB Bank) dù active_gateway là tinopay
    $this->withHeaders([
        'Authorization' => 'Apikey sepay_webhook_secret_test_token',
    ])->postJson(route('webhook.payment'), [
        'id' => 99001122,
        'gateway' => 'MBBank',
        'accountNumber' => '0000000552004',
        'code' => 'MHDUALSEP001',
        'content' => 'MHDUALSEP001 thanh toan sepay',
        'transferType' => 'in',
        'transferAmount' => 199000,
    ])->assertStatus(200)->assertJson(['success' => true]);

    // Webhook TinoPay gọi /api/payments/tinopay/webhook dùng ALLPAY-TOKEN & VA TinoPay (BIDV)
    $this->withHeaders([
        'ALLPAY-TOKEN' => 'tinopay_webhook_secret_test_token',
    ])->postJson(route('webhook.tinopay'), [
        'transaction_id' => 'TINO-DUAL-990022',
        'gateway' => 'BIDV',
        'accountNumber' => '8803470055',
        'virtualAccount' => '963988U7YR76',
        'code' => 'MHDUALTIN001',
        'content' => 'MHDUALTIN001 thanh toan tinopay',
        'transferType' => 'in',
        'transferAmount' => 199000,
    ])->assertStatus(200)->assertJson(['success' => true]);

    expect($sepayOrder->fresh()->status)->toBe('paid')
        ->and($tinoOrder->fresh()->status)->toBe('paid');
});

test('all payment order codes follow unified TinoPay MH + 6..10 alphanumeric rule without cross-module collisions and settle via webhook', function () {
    $gateway = app(TinoPayGatewayService::class);
    $communityPayments = app(CommunityPaymentService::class);
    $mvCommerce = app(MetaverseCommerceService::class);

    // 1. Mọi mã sinh ra đều khớp 100% cấu hình TinoPay: Tiền tố MH + 6..10 ký tự chữ & số
    $tinoPayRuleRegex = '/\AMH[A-Z0-9]{6,10}\z/';

    for ($i = 0; $i < 20; $i++) {
        $planCode = TinoPayGatewayService::generatePlanOrderCode();
        expect($planCode)->toMatch('/\AMH[A-Z0-9]{10}\z/')
            ->and($planCode)->toMatch($tinoPayRuleRegex)
            ->and($gateway->extractOrderCode($planCode, ''))->toBe($planCode)
            ->and($gateway->extractCommunityOrderCode($planCode, ''))->toBeNull()
            ->and($gateway->extractMetaverseOrderCode($planCode, ''))->toBeNull();
    }

    $singlePostCode = $communityPayments->generateUniqueOrderCode();
    $partnerSubCode = $communityPayments->generateUniqueSubscriptionOrderCode();
    $mvGiftCode = TinoPayGatewayService::generateScopedOrderCode('MHGF', 6);
    $mvMcCode = TinoPayGatewayService::generateScopedOrderCode('MHMC', 6);

    foreach ([$singlePostCode, $partnerSubCode, $mvGiftCode, $mvMcCode] as $scopedCode) {
        expect($scopedCode)->toMatch($tinoPayRuleRegex)
            ->and($gateway->extractOrderCode($scopedCode, $scopedCode))->toBeNull();
    }

    expect($singlePostCode)->toStartWith('MHPT')
        ->and($gateway->extractCommunityOrderCode($singlePostCode, ''))->toBe($singlePostCode)
        ->and($partnerSubCode)->toStartWith('MHSB')
        ->and($gateway->extractCommunityOrderCode($partnerSubCode, ''))->toBe($partnerSubCode)
        ->and($mvGiftCode)->toStartWith('MHGF')
        ->and($gateway->extractMetaverseOrderCode($mvGiftCode, ''))->toBe($mvGiftCode)
        ->and($mvMcCode)->toStartWith('MHMC')
        ->and($gateway->extractMetaverseOrderCode($mvMcCode, ''))->toBe($mvMcCode);

    // 2. Xác minh ví dụ đúng từ TinoPay (hậu tố 6 ký tự: MHA1B2C3) & tương thích ngược mã cũ (CMPT/CMSB/MVGF/MVMC)
    expect($gateway->extractOrderCode('MHA1B2C3', 'MHA1B2C3 thanh toan'))->toBe('MHA1B2C3')
        ->and($gateway->extractOrderCode(null, 'MHA1B2C3 thanh toan'))->toBe('MHA1B2C3')
        ->and($gateway->extractCommunityOrderCode(null, 'Chuyen khoan CMPT12345678'))->toBe('CMPT12345678')
        ->and($gateway->extractCommunityOrderCode(null, 'Chuyen khoan CMSB12345678'))->toBe('CMSB12345678')
        ->and($gateway->extractMetaverseOrderCode(null, 'Chuyen khoan MVGF12345678'))->toBe('MVGF12345678')
        ->and($gateway->extractMetaverseOrderCode(null, 'Chuyen khoan MVMC12345678'))->toBe('MVMC12345678');

    // 3. End-to-end Webhook TinoPay chốt đơn MHSB* (Cộng đồng 299k) & MHGF* (Metaverse Quà 3D) chính xác tuyệt đối
    $buyer = User::factory()->create();
    $sub = $communityPayments->createOrResumePartnerSubscription($buyer);
    expect($sub->order_code)->toMatch('/\AMHSB[A-Z0-9]{6}\z/');

    $this->withHeaders([
        'ALLPAY-TOKEN' => 'tinopay_webhook_secret_test_token',
    ])->postJson(route('webhook.tinopay'), [
        'transaction_id' => 'TINO-MHSB-001',
        'gateway' => 'BIDV',
        'accountNumber' => '8803470055',
        'virtualAccount' => '963988U7YR76',
        'code' => $sub->order_code,
        'content' => $sub->order_code.' thanh toan goi doi tac',
        'transferType' => 'in',
        'transferAmount' => (int) $sub->amount_vnd,
    ])->assertStatus(200)->assertJson(['success' => true]);

    expect($sub->fresh()->payment_status)->toBe(CommunityPartnerSubscription::PAY_PAID);

    // Tạo đơn Quà 3D Metaverse -> sinh mã MHGF + 6 ký tự và chốt qua webhook TinoPay
    $wedding = Wedding::create([
        'user_id' => $buyer->id,
        'groom_name' => 'Đức Anh',
        'bride_name' => 'Minh Thư',
        'wedding_date' => now()->addDays(14)->toDateString(),
    ]);
    $template = InvitationTemplate::create([
        'slug' => 'tpl-code-'.uniqid(),
        'name' => 'Mẫu Code Standard',
        'category' => 'luxury',
        'thumbnail_url' => '/assets/client/images/placeholder.webp',
        'is_active' => true,
    ]);
    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $template->id,
        'slug' => 'inv-code-'.uniqid(),
        'title' => 'Thiệp Cưới Code',
        'is_published' => true,
    ]);
    $venue = MetaverseVenue::create([
        'slug' => 'venue-code-'.uniqid(),
        'name' => 'Sảnh Code',
        'version' => 'v1',
        'asset_manifest_json' => ['glb_url' => '/assets/test.glb'],
        'slot_blueprint_json' => ['tables' => []],
        'default_schedule_json' => [],
        'max_official_tables' => 10,
        'max_instance_capacity' => 100,
        'is_active' => true,
    ]);
    $event = MetaverseEvent::create([
        'uuid' => (string) Str::uuid(),
        'wedding_id' => $wedding->id,
        'invitation_id' => $invitation->id,
        'owner_user_id' => $buyer->id,
        'venue_id' => $venue->id,
        'slug' => 'mv-code-'.uniqid(),
        'status' => MetaverseEvent::STATUS_ACTIVE,
        'timezone' => 'Asia/Ho_Chi_Minh',
        'wedding_date' => $wedding->wedding_date,
        'opens_at' => now()->subHour(),
        'ending_starts_at' => now()->addHours(2),
        'closes_at' => now()->addHours(3),
        'hydrated_snapshot_json' => [],
        'custom_overrides_json' => [],
        'customized_fields_json' => [],
        'settings_json' => [],
    ]);
    $participant = MetaverseParticipant::create([
        'metaverse_event_id' => $event->id,
        'participant_uuid' => (string) Str::uuid(),
        'display_name' => 'Khách Tặng Quà',
        'role' => 'guest',
        'avatar_style' => 'classic',
        'last_instance_id' => 'main-0',
    ]);
    $giftType = config('metaverse.gift_catalog.0.type', 'sky_lantern_wish');
    $giftCheckout = $mvCommerce->checkoutGiftOrder($event, $participant, $giftType, 'Chúc mừng hạnh phúc');
    expect($giftCheckout['ok'])->toBeTrue();
    /** @var MetaverseGiftOrder $giftOrder */
    $giftOrder = $giftCheckout['order'];
    expect($giftOrder->order_code)->toMatch('/\AMHGF[A-Z0-9]{6}\z/');

    $this->withHeaders([
        'ALLPAY-TOKEN' => 'tinopay_webhook_secret_test_token',
    ])->postJson(route('webhook.tinopay'), [
        'transaction_id' => 'TINO-MHGF-001',
        'gateway' => 'BIDV',
        'accountNumber' => '8803470055',
        'virtualAccount' => '963988U7YR76',
        'code' => $giftOrder->order_code,
        'content' => $giftOrder->order_code.' tang qua 3d',
        'transferType' => 'in',
        'transferAmount' => (int) $giftOrder->amount_vnd,
    ])->assertStatus(200)->assertJson(['success' => true]);

    expect($giftOrder->fresh()->payment_status)->toBe(MetaverseGiftOrder::PAY_PAID);
});

test('host TinoPay cũ pay.tino.vn tự quy đổi sang api.tino.vn và lỗi timeout kết nối không bật bảo trì thanh toán', function () {
    config([
        'services.tinopay.api_base_url' => 'https://pay.tino.vn',
        'services.tinopay.service_id' => 'TESTSVC',
        'services.payment.active_gateway' => 'tinopay',
        'services.payment.preflight_check' => true,
    ]);

    $gateway = app(TinoPayGatewayService::class);
    $cfg = $gateway->getConfig('tinopay');
    expect($cfg['api_base_url'])->toBe('https://api.tino.vn/service/TESTSVC/tinopay');
    expect($gateway->resolveTransactionsEndpoint($cfg['api_base_url'], 'tinopay'))
        ->toBe('https://api.tino.vn/service/TESTSVC/tinopay/transactions');

    // Timeout/DNS: không trip mạch, thanh toán vẫn khả dụng
    Http::fake(fn () => throw new ConnectionException('cURL error 28: Connection timed out'));
    $availability = $gateway->getPaymentAvailability();
    expect($availability['available'])->toBeTrue();

    // Thiếu service id trên api.tino.vn: bỏ qua truy vấn chủ động, không báo bảo trì oan
    Cache::flush();
    config(['services.tinopay.service_id' => '']);
    Http::fake(fn () => throw new RuntimeException('Không được gọi API khi thiếu service id'));
    expect($gateway->getPaymentAvailability()['available'])->toBeTrue();

    // Bấm kiểm tra kết nối ở Admin khi chưa có service_id cũng không gọi URL 404 và không bật bảo trì
    $probe = $gateway->testApiConnection('tinopay');
    expect($probe['ok'])->toBeTrue()
        ->and($probe['api_version'])->toBe('TinoPay Webhook')
        ->and($gateway->getPaymentAvailability()['available'])->toBeTrue();
});
