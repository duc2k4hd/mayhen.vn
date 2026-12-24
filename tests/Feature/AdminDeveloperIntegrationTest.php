<?php

use App\Models\DeveloperApiKey;
use App\Models\Guest;
use App\Models\GuestResponse;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\OutboundWebhook;
use App\Models\OutboundWebhookDelivery;
use App\Models\User;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function createSuperAdminUser(): User
{
    return User::factory()->create([
        'role' => 'admin',
    ]);
}

function createNormalCustomerUser(): User
{
    return User::factory()->create([
        'role' => 'customer',
    ]);
}

test('khách vãng lai chưa đăng nhập bị redirect về trang đăng nhập admin', function () {
    $response = $this->get(route('admin.settings.developer.index'));

    $response->assertRedirect(route('admin.login'));
});

test('tài khoản customer thông thường không có quyền truy cập cổng tích hợp', function () {
    $customer = createNormalCustomerUser();

    $response = $this->actingAs($customer)->get(route('admin.settings.developer.index'));

    $response->assertRedirect(route('admin.login'));
});

test('super admin truy cập thành công màn hình quản trị tích hợp và thấy các thẻ kpi', function () {
    $admin = createSuperAdminUser();

    DeveloperApiKey::create([
        'name' => 'Test Partner App',
        'environment' => 'live',
        'key_prefix' => 'mh_live_12345678',
        'key_hash' => hash('sha256', 'mh_live_1234567890abcdef1234567890abcdef'),
        'scopes' => ['templates:read'],
        'rate_limit_per_minute' => 60,
        'status' => 'active',
        'created_by' => $admin->id,
    ]);

    $response = $this->actingAs($admin)->get(route('admin.settings.developer.index'));

    $response->assertOk();
    $response->assertSee('Quản Trị Khóa API');
    $response->assertSee('Khóa API Phát Hành');
    $response->assertSee('Test Partner App');
});

test('super admin tạo mới khóa api bảo mật thành công và lưu hash sha-256', function () {
    $admin = createSuperAdminUser();

    $payload = [
        'name' => 'Studio Wedding SDK',
        'environment' => 'live',
        'scopes' => ['templates:read', 'orders:read'],
        'rate_limit_per_minute' => 120,
    ];

    $response = $this->actingAs($admin)->post(route('admin.settings.developer.api_keys.store'), $payload);

    $response->assertRedirect(route('admin.settings.developer.index', ['tab' => 'api-keys']));
    $response->assertSessionHas('new_plain_key');
    $response->assertSessionHas('success');

    $plainKey = session('new_plain_key');
    expect($plainKey)->toStartWith('mh_live_');

    $apiKey = DeveloperApiKey::where('name', 'Studio Wedding SDK')->first();
    expect($apiKey)->not->toBeNull();
    expect($apiKey->environment)->toBe('live');
    expect($apiKey->rate_limit_per_minute)->toBe(120);
    expect($apiKey->key_hash)->toBe(hash('sha256', $plainKey));
    expect($apiKey->scopes)->toContain('templates:read', 'orders:read');
});

test('thu hồi khóa api cập nhật trạng thái revoked và vô hiệu hóa quyền truy cập', function () {
    $admin = createSuperAdminUser();

    $apiKey = DeveloperApiKey::create([
        'name' => 'Deprecate Partner API',
        'environment' => 'live',
        'key_prefix' => 'mh_live_revokeme',
        'key_hash' => hash('sha256', 'mh_live_revokeme_token_content'),
        'scopes' => ['templates:read'],
        'rate_limit_per_minute' => 60,
        'status' => 'active',
        'created_by' => $admin->id,
    ]);

    $response = $this->actingAs($admin)->post(route('admin.settings.developer.api_keys.revoke', $apiKey->id));

    $response->assertRedirect(route('admin.settings.developer.index', ['tab' => 'api-keys']));
    $response->assertSessionHas('success');

    $apiKey->refresh();
    expect($apiKey->status)->toBe('revoked');
    expect($apiKey->isActive())->toBeFalse();
});

test('xóa vĩnh viễn khóa api khỏi cơ sở dữ liệu', function () {
    $admin = createSuperAdminUser();

    $apiKey = DeveloperApiKey::create([
        'name' => 'Old Legacy API Key',
        'environment' => 'test',
        'key_prefix' => 'mh_test_oldkey12',
        'key_hash' => hash('sha256', 'mh_test_oldkey12_token_content'),
        'scopes' => ['templates:read'],
        'rate_limit_per_minute' => 60,
        'status' => 'revoked',
        'created_by' => $admin->id,
    ]);

    $response = $this->actingAs($admin)->delete(route('admin.settings.developer.api_keys.destroy', $apiKey->id));

    $response->assertRedirect(route('admin.settings.developer.index', ['tab' => 'api-keys']));
    expect(DeveloperApiKey::find($apiKey->id))->toBeNull();
});

test('lọc danh sách khóa api theo môi trường và từ khóa chính xác', function () {
    $admin = createSuperAdminUser();

    DeveloperApiKey::create([
        'name' => 'Alpha Live API',
        'environment' => 'live',
        'key_prefix' => 'mh_live_alpha123',
        'key_hash' => hash('sha256', 'token1'),
        'scopes' => ['templates:read'],
        'rate_limit_per_minute' => 60,
        'status' => 'active',
    ]);

    DeveloperApiKey::create([
        'name' => 'Beta Test API',
        'environment' => 'test',
        'key_prefix' => 'mh_test_beta1234',
        'key_hash' => hash('sha256', 'token2'),
        'scopes' => ['templates:read'],
        'rate_limit_per_minute' => 60,
        'status' => 'active',
    ]);

    $responseLive = $this->actingAs($admin)->get(route('admin.settings.developer.index', [
        'tab' => 'api-keys',
        'environment' => 'live',
    ]));

    $responseLive->assertSee('Alpha Live API');
    $responseLive->assertDontSee('Beta Test API');
});

test('đăng ký webhook nền tảng cấp hệ thống thành công với secret tự sinh', function () {
    $admin = createSuperAdminUser();

    $payload = [
        'name' => 'ERP Platform Connector',
        'payload_url' => 'https://erp.mayhen.vn/api/webhooks',
        'events' => ['order.paid', 'invitation.published'],
    ];

    $response = $this->actingAs($admin)->post(route('admin.settings.developer.webhooks.store'), $payload);

    $response->assertRedirect(route('admin.settings.developer.index', ['tab' => 'webhooks']));
    $response->assertSessionHas('success');

    $webhook = OutboundWebhook::where('name', 'ERP Platform Connector')->first();
    expect($webhook)->not->toBeNull();
    expect($webhook->wedding_id)->toBeNull();
    expect($webhook->isPlatformLevel())->toBeTrue();
    expect($webhook->secret)->toStartWith('whsec_');
    expect($webhook->events)->toContain('order.paid', 'invitation.published');
    expect($webhook->is_active)->toBeTrue();
});

test('bật tắt webhook và reset circuit breaker khi kích hoạt lại', function () {
    $admin = createSuperAdminUser();

    $webhook = OutboundWebhook::create([
        'name' => 'Broken Webhook',
        'payload_url' => 'https://broken.partner.com/webhook',
        'secret' => OutboundWebhook::generateSecret(),
        'events' => ['order.paid'],
        'is_active' => true,
        'failure_count' => 12, // Đang ngắt mạch
    ]);

    expect($webhook->isCircuitBroken())->toBeTrue();

    // Tắt webhook
    $this->actingAs($admin)->post(route('admin.settings.developer.webhooks.toggle', $webhook->id));
    $webhook->refresh();
    expect($webhook->is_active)->toBeFalse();

    // Bật lại webhook -> failure_count reset về 0
    $this->actingAs($admin)->post(route('admin.settings.developer.webhooks.toggle', $webhook->id));
    $webhook->refresh();
    expect($webhook->is_active)->toBeTrue();
    expect($webhook->failure_count)->toBe(0);
    expect($webhook->isCircuitBroken())->toBeFalse();
});

test('gửi gói tin ping test đến webhook và ghi nhận lịch sử giao vận', function () {
    Http::fake([
        'https://partner.com/webhook' => Http::response(['message' => 'OK'], 200),
    ]);

    $admin = createSuperAdminUser();

    $webhook = OutboundWebhook::create([
        'name' => 'Ping Target Webhook',
        'payload_url' => 'https://partner.com/webhook',
        'secret' => OutboundWebhook::generateSecret(),
        'events' => ['order.paid'],
        'is_active' => true,
        'failure_count' => 0,
    ]);

    $response = $this->actingAs($admin)->post(route('admin.settings.developer.webhooks.ping', $webhook->id));

    $response->assertRedirect(route('admin.settings.developer.index', ['tab' => 'webhooks']));
    $response->assertSessionHas('success');

    // Kiểm tra Delivery log đã được tạo
    $delivery = OutboundWebhookDelivery::where('outbound_webhook_id', $webhook->id)->first();
    expect($delivery)->not->toBeNull();
    expect($delivery->event_type)->toBe('ping');
    expect($delivery->response_status)->toBe(200);
    expect($delivery->is_success)->toBeTrue();
});

test('tab Tài Liệu API hiển thị đầy đủ và khóa API v1 xác thực, cấp lại (rotate) hoạt động chính xác', function () {
    $admin = createSuperAdminUser();

    // 1. Tab docs hiển thị đủ hướng dẫn & ví dụ code
    $this->actingAs($admin)
        ->get(route('admin.settings.developer.index', ['tab' => 'docs']))
        ->assertOk()
        ->assertSee('/api/v1/templates', false)
        ->assertSee('X-MayHen-Signature', false);

    // 2. Tạo khóa API chỉ có quyền templates:read
    $storeRes = $this->actingAs($admin)->post(route('admin.settings.developer.api_keys.store'), [
        'name' => 'Studio Hà Nội API',
        'environment' => 'live',
        'scopes' => ['templates:read'],
        'rate_limit_per_minute' => 60,
    ]);
    $storeRes->assertRedirect();
    $oldPlainKey = session('new_plain_key');
    expect($oldPlainKey)->toStartWith('mh_live_');

    // 3. Gọi /api/v1/ping và /api/v1/templates bằng Bearer token thành công
    $this->withHeaders(['Authorization' => 'Bearer '.$oldPlainKey])
        ->getJson('/api/v1/ping')
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('key.name', 'Studio Hà Nội API');

    $this->withHeaders(['X-API-Key' => $oldPlainKey])
        ->getJson('/api/v1/templates')
        ->assertOk()
        ->assertJsonPath('ok', true);

    // 4. Thiếu scope orders:read -> 403 INSUFFICIENT_SCOPE
    $this->withHeaders(['Authorization' => 'Bearer '.$oldPlainKey])
        ->getJson('/api/v1/orders')
        ->assertStatus(403)
        ->assertJsonPath('error', 'INSUFFICIENT_SCOPE');

    // 5. Bấm Cấp lại (Rotate) -> khóa cũ vô hiệu hóa (401), khóa mới chạy 200 OK
    $apiKey = DeveloperApiKey::where('name', 'Studio Hà Nội API')->firstOrFail();
    $rotateRes = $this->actingAs($admin)->post(route('admin.settings.developer.api_keys.rotate', $apiKey->id));
    $rotateRes->assertRedirect(route('admin.settings.developer.index', ['tab' => 'api-keys']));
    $newPlainKey = session('new_plain_key');
    expect($newPlainKey)->toStartWith('mh_live_')->not->toBe($oldPlainKey);

    $this->withHeaders(['Authorization' => 'Bearer '.$oldPlainKey])
        ->getJson('/api/v1/ping')
        ->assertStatus(401)
        ->assertJsonPath('error', 'INVALID_API_KEY');

    $this->withHeaders(['Authorization' => 'Bearer '.$newPlainKey])
        ->getJson('/api/v1/ping')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
        ->assertJsonPath('ok', true);
});

test('Partner API v1 ẩn tuyệt đối PII, chống deep pagination và cả Docs Client + Docs Admin đều mở 200 OK', function () {
    $admin = createSuperAdminUser();

    $storeRes = $this->actingAs($admin)->post(route('admin.settings.developer.api_keys.store'), [
        'name' => 'Full Read Partner',
        'environment' => 'live',
        'scopes' => ['templates:read', 'invitations:read', 'orders:read', 'guests:read', 'rsvps:read'],
        'rate_limit_per_minute' => 60,
    ]);
    $plainKey = session('new_plain_key');

    $wedding = Wedding::create([
        'user_id' => $admin->id,
        'groom_name' => 'Minh Quân',
        'bride_name' => 'Ngọc Anh',
        'wedding_date' => now()->addMonth()->format('Y-m-d'),
    ]);
    $template = InvitationTemplate::first() ?: InvitationTemplate::create([
        'slug' => 'mau-api-test',
        'name' => 'Mẫu API Test',
        'category' => 'modern',
        'thumbnail_url' => '/assets/invitations/mau-api-test/thumb.webp',
        'is_active' => true,
        'is_featured' => true,
    ]);
    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $template->id,
        'slug' => 'thiep-api-test-'.uniqid(),
        'is_published' => true,
    ]);
    $guest = Guest::create([
        'wedding_id' => $wedding->id,
        'name' => 'Nguyễn Văn Khách',
        'phone' => '0988777666',
        'guest_token' => 'secret-guest-token-123',
        'group_name' => 'Bạn đại học',
        'expected_attendees' => 2,
    ]);
    GuestResponse::create([
        'wedding_id' => $wedding->id,
        'guest_id' => $guest->id,
        'guest_name' => 'Nguyễn Văn Khách',
        'phone' => '0988777666',
        'attending_status' => 'attending',
        'adults_count' => 2,
        'wishes' => 'Lời chúc riêng tư không công khai',
        'is_wishes_public' => false,
        'ip_address' => '10.0.0.99',
    ]);

    // 1. Chi tiết thiệp kèm thống kê stats
    $this->withHeaders(['Authorization' => 'Bearer '.$plainKey])
        ->getJson('/api/v1/invitations/'.$invitation->slug)
        ->assertOk()
        ->assertJsonPath('data.stats.total_guests', 1)
        ->assertJsonPath('data.stats.rsvp_attending', 1);

    // 2. /api/v1/guests ẩn tuyệt đối phone & guest_token
    $guestsRes = $this->withHeaders(['Authorization' => 'Bearer '.$plainKey])
        ->getJson('/api/v1/guests?wedding_id='.$wedding->id.'&page=999&per_page=500')
        ->assertOk()
        ->assertJsonPath('meta.per_page', 50)
        ->assertJsonPath('meta.max_page_limit', 100);
    expect($guestsRes->getContent())
        ->not->toContain('0988777666')
        ->not->toContain('secret-guest-token-123');

    // 3. /api/v1/rsvps dùng đúng GuestResponse, ẩn phone, ip_address và lời chúc không công khai
    $rsvpRes = $this->withHeaders(['Authorization' => 'Bearer '.$plainKey])
        ->getJson('/api/v1/rsvps?wedding_id='.$wedding->id)
        ->assertOk()
        ->assertJsonPath('data.0.attending_status', 'attending')
        ->assertJsonPath('data.0.wishes', null);
    expect($rsvpRes->getContent())
        ->not->toContain('0988777666')
        ->not->toContain('10.0.0.99')
        ->not->toContain('Lời chúc riêng tư');

    // 4. Docs Public Client & Docs Admin đều truy cập 200 OK
    $this->get(route('docs.show', ['category' => 'partner-privacy', 'slug' => 'CLI-PART-007']))
        ->assertOk()
        ->assertSee('Partner API v1', false);

    $this->actingAs($admin)
        ->get(route('admin.docs.show', ['category' => 'system-health', 'slug' => 'ADM-SYS-007']))
        ->assertOk()
        ->assertSee('SOP Quản trị Khóa API', false);
});
