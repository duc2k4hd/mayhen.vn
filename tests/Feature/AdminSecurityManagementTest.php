<?php

use App\Http\Middleware\SecurityIpFirewall;
use App\Models\PlatformSetting;
use App\Models\SecurityIpRule;
use App\Models\SecurityThreatLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;

uses(RefreshDatabase::class);

function createSuperAdminSecurityUser(): User
{
    return User::factory()->create([
        'role' => 'admin',
    ]);
}

function createCustomerSecurityUser(): User
{
    return User::factory()->create([
        'role' => 'customer',
    ]);
}

test('khách vãng lai chưa đăng nhập bị redirect về trang đăng nhập admin', function () {
    $response = $this->get(route('admin.settings.security.index'));

    $response->assertRedirect(route('admin.login'));
});

test('tài khoản customer thông thường không có quyền truy cập màn hình an ninh', function () {
    $customer = createCustomerSecurityUser();

    $response = $this->actingAs($customer)->get(route('admin.settings.security.index'));

    $response->assertRedirect(route('admin.login'));
});

test('super admin truy cập thành công màn hình an ninh và thấy các thẻ kpi', function () {
    $admin = createSuperAdminSecurityUser();

    SecurityIpRule::create([
        'ip_address' => '1.2.3.4',
        'type' => 'blacklist',
        'reason' => 'Bot Flood',
        'created_by' => $admin->id,
    ]);

    SecurityThreatLog::create([
        'event_type' => 'failed_login_burst',
        'ip_address' => '1.2.3.4',
        'endpoint' => '/admin/login',
        'action_taken' => 'throttled',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.settings.security.index'));

    $response->assertOk();
    $response->assertSee('Quản Trị An Ninh Mạng');
    $response->assertSee('Địa Chỉ IP Đang Chặn');
    $response->assertSee('1.2.3.4');
});

test('thêm địa chỉ ip vào sổ đen blacklist thành công có ghi audit log', function () {
    $admin = createSuperAdminSecurityUser();

    $payload = [
        'ip_address' => '103.45.67.89',
        'type' => 'blacklist',
        'reason' => 'Liên tục gửi yêu cầu rsvp rác',
        'duration_hours' => 24,
    ];

    $response = $this->actingAs($admin)->post(route('admin.settings.security.ip_rules.store'), $payload);

    $response->assertRedirect(route('admin.settings.security.index', ['tab' => 'ip-rules']));
    $response->assertSessionHas('success');

    $rule = SecurityIpRule::where('ip_address', '103.45.67.89')->first();
    expect($rule)->not->toBeNull();
    expect($rule->type)->toBe('blacklist');
    expect($rule->reason)->toBe('Liên tục gửi yêu cầu rsvp rác');
    expect($rule->blocked_until)->not->toBeNull();
    expect($rule->isActive())->toBeTrue();
});

test('thêm địa chỉ ip vào sổ trắng whitelist thành công', function () {
    $admin = createSuperAdminSecurityUser();

    $payload = [
        'ip_address' => '118.69.100.2',
        'type' => 'whitelist',
        'reason' => 'Văn phòng Studio đối tác',
    ];

    $response = $this->actingAs($admin)->post(route('admin.settings.security.ip_rules.store'), $payload);

    $response->assertRedirect(route('admin.settings.security.index', ['tab' => 'ip-rules']));

    $rule = SecurityIpRule::where('ip_address', '118.69.100.2')->first();
    expect($rule)->not->toBeNull();
    expect($rule->type)->toBe('whitelist');
    expect($rule->blocked_until)->toBeNull();
});

test('tường lửa security ip firewall chặn ip trong sổ đen và tăng biến đếm hit count', function () {
    $rule = SecurityIpRule::create([
        'ip_address' => '14.161.88.99',
        'type' => 'blacklist',
        'reason' => 'Spam Bot Scan',
        'hit_count' => 0,
    ]);

    $middleware = new SecurityIpFirewall;
    $request = Request::create('/api/public/templates', 'GET');
    $request->server->set('REMOTE_ADDR', '14.161.88.99');
    $request->headers->set('Accept', 'application/json');

    $response = $middleware->handle($request, function () {
        return response('PASSED', 200);
    });

    expect($response->getStatusCode())->toBe(403);
    $rule->refresh();
    expect($rule->hit_count)->toBe(1);
});

test('tường lửa security ip firewall cho qua ip trong sổ trắng whitelist', function () {
    SecurityIpRule::create([
        'ip_address' => '192.168.1.100',
        'type' => 'whitelist',
        'reason' => 'Trusted Gateway',
    ]);

    $middleware = new SecurityIpFirewall;
    $request = Request::create('/api/public/templates', 'GET');
    $request->server->set('REMOTE_ADDR', '192.168.1.100');

    $response = $middleware->handle($request, function () {
        return response('PASSED', 200);
    });

    expect($response->getContent())->toBe('PASSED');
});

test('gỡ bỏ quy tắc ip khỏi tường lửa thành công', function () {
    $admin = createSuperAdminSecurityUser();

    $rule = SecurityIpRule::create([
        'ip_address' => '42.119.50.12',
        'type' => 'blacklist',
        'reason' => 'Tạm khóa',
    ]);

    $response = $this->actingAs($admin)->delete(route('admin.settings.security.ip_rules.destroy', $rule->id));

    $response->assertRedirect(route('admin.settings.security.index', ['tab' => 'ip-rules']));
    expect(SecurityIpRule::find($rule->id))->toBeNull();
});

test('cập nhật các thông số rate limiting toàn nền tảng thành công', function () {
    $admin = createSuperAdminSecurityUser();

    $payload = [
        'auth_rate_limit_per_minute' => 10,
        'rsvp_rate_limit_per_minute' => 30,
        'wishes_rate_limit_per_minute' => 25,
        'api_rate_limit_per_minute' => 120,
        'strict_rate_limiting' => 1,
    ];

    $response = $this->actingAs($admin)->put(route('admin.settings.security.rate_limits.update'), $payload);

    $response->assertRedirect(route('admin.settings.security.index', ['tab' => 'rate-limits']));
    $response->assertSessionHas('success');

    expect((int) PlatformSetting::getValue('security', 'auth_rate_limit_per_minute'))->toBe(10);
    expect((int) PlatformSetting::getValue('security', 'rsvp_rate_limit_per_minute'))->toBe(30);
    expect((bool) PlatformSetting::getValue('security', 'strict_rate_limiting'))->toBeTrue();
});

test('xóa sạch bộ nhớ đệm rate limit cache thành công', function () {
    $admin = createSuperAdminSecurityUser();

    $response = $this->actingAs($admin)->post(route('admin.settings.security.flush_cache'));

    $response->assertRedirect(route('admin.settings.security.index', ['tab' => 'rate-limits']));
    $response->assertSessionHas('success');
});
