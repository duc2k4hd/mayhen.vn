<?php

use App\Http\Middleware\VerifyTurnstile;
use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'services.turnstile.enabled' => true,
        'services.turnstile.site_key' => '0x4AAAAAA_TEST_SITE_KEY',
        'services.turnstile.secret_key' => '0x4AAAAAA_TEST_SECRET_KEY',
        'services.turnstile.preflight_enabled' => false,
    ]);
    VerifyTurnstile::clearHealthState();
});

test('turnstile script and widget render strictly on /dang-nhap, /dang-ky, /admin/login, /staff/login and never on other pages', function () {
    // 1. 4 trang xác thực bắt buộc hiển thị script + widget light tiếng Việt
    foreach ([
        route('login'),
        route('register'),
        route('admin.login'),
        route('staff.login'),
    ] as $authUrl) {
        $this->get($authUrl)
            ->assertOk()
            ->assertSee('https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit', false)
            ->assertSee('assets/client/js/components/turnstile-guard.js', false)
            ->assertSee('class="cf-turnstile"', false)
            ->assertSee('data-sitekey="0x4AAAAAA_TEST_SITE_KEY"', false)
            ->assertSee('data-theme="light"', false)
            ->assertSee('data-language="vi"', false)
            ->assertDontSee('Đang kết nối bảo mật Cloudflare Turnstile');
    }

    // /admin và /staff tự chuyển về trang login tương ứng
    $this->get('/admin')->assertRedirect(route('admin.login'));
    $this->get('/staff')->assertRedirect(route('staff.login'));

    // 2. Các trang khác (Trang chủ, Bảng giá, Liên hệ) TUYỆT ĐỐI không nạp file JS Turnstile
    foreach ([
        route('home'),
        route('pricing'),
        route('contact'),
    ] as $publicUrl) {
        $this->get($publicUrl)
            ->assertOk()
            ->assertDontSee('challenges.cloudflare.com/turnstile', false)
            ->assertDontSee('cf-turnstile', false);
    }
});

test('VerifyTurnstile blocks empty token immediately without outbound HTTP calls across all 4 auth endpoints', function () {
    Http::fake();

    $user = User::factory()->create([
        'email' => 'turnstile-client@mayhen.test',
        'password' => 'SecretPass123!',
    ]);
    $admin = User::factory()->create([
        'email' => 'turnstile-admin@mayhen.test',
        'password' => 'AdminPass123!',
        'role' => 'admin',
    ]);
    $staff = User::factory()->create([
        'email' => 'turnstile-staff@mayhen.test',
        'password' => 'StaffPass123!',
        'role' => 'support',
    ]);

    // 1. Client login (/dang-nhap)
    $this->from(route('login'))
        ->post(route('login.submit'), [
            'email' => $user->email,
            'password' => 'SecretPass123!',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('cf-turnstile-response');
    $this->assertGuest();

    // 2. Client register (/dang-ky)
    $this->from(route('register'))
        ->post(route('register.submit'), [
            'email' => 'new-turnstile-user@mayhen.test',
        ])
        ->assertRedirect(route('register'))
        ->assertSessionHasErrors('cf-turnstile-response');

    // 3. Admin login AJAX JSON (/admin/login)
    $this->postJson(route('admin.login.submit'), [
        'email' => $admin->email,
        'password' => 'AdminPass123!',
    ])
        ->assertStatus(422)
        ->assertJsonStructure(['success', 'message', 'errors' => ['cf-turnstile-response']]);
    $this->assertGuest();

    // 4. Staff login (/staff/login)
    $this->from(route('staff.login'))
        ->post(route('staff.login.submit'), [
            'email' => $staff->email,
            'password' => 'StaffPass123!',
        ])
        ->assertRedirect(route('staff.login'))
        ->assertSessionHasErrors('cf-turnstile-response');
    $this->assertGuest();

    // 5. Google OAuth redirect (/auth/google/redirect) cũng bị chặn khi chưa có token Turnstile
    $this->from(route('login'))
        ->get(route('auth.google.redirect'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('cf-turnstile-response');

    Http::assertNothingSent();
});

test('VerifyTurnstile rejects invalid or expired user token when Cloudflare is healthy', function () {
    $admin = User::factory()->create([
        'email' => 'turnstile-admin-fail@mayhen.test',
        'password' => 'AdminPass123!',
        'role' => 'admin',
    ]);

    // Case 1: Cloudflare khỏe mạnh và từ chối token giả mạo / sai (invalid-input-response) -> CHẶN
    Http::fake([
        VerifyTurnstile::VERIFY_ENDPOINT => Http::response([
            'success' => false,
            'error-codes' => ['invalid-input-response'],
        ], 200),
    ]);

    $this->postJson(route('admin.login.submit'), [
        'email' => $admin->email,
        'password' => 'AdminPass123!',
        'cf-turnstile-response' => 'fake-bot-token',
    ])
        ->assertStatus(422)
        ->assertJsonPath('success', false)
        ->assertJsonStructure(['errors' => ['cf-turnstile-response']]);
    $this->assertGuest();

    // Case 2: Token hết hạn / gửi trùng (timeout-or-duplicate) -> CHẶN
    Http::swap(new Factory);
    Http::fake([
        VerifyTurnstile::VERIFY_ENDPOINT => Http::response([
            'success' => false,
            'error-codes' => ['timeout-or-duplicate'],
        ], 200),
    ]);

    $this->postJson(route('admin.login.submit'), [
        'email' => $admin->email,
        'password' => 'AdminPass123!',
        'cf-turnstile-response' => 'expired-token',
    ])
        ->assertStatus(422)
        ->assertJsonPath('success', false);
    $this->assertGuest();
    expect(VerifyTurnstile::isAutoBypassed())->toBeFalse();
});

test('VerifyTurnstile automatically disables itself on missing/malformed keys, invalid secret key, HTTP 5xx or connection outage so customer login never breaks', function () {
    $client = User::factory()->create([
        'email' => 'auto-bypass-client@mayhen.test',
        'password' => 'ClientPass123!',
    ]);
    $admin = User::factory()->create([
        'email' => 'auto-bypass-admin@mayhen.test',
        'password' => 'AdminPass123!',
        'role' => 'admin',
    ]);

    // Case 1: Bật Turnstile nhưng thiếu hoặc sai định dạng khóa -> tự động bỏ chức năng, đăng nhập bình thường
    PlatformSetting::setValue(PlatformSetting::GROUP_SECURITY, 'turnstile_enabled', '1');
    config([
        'services.turnstile.site_key' => 'invalid-key',
        'services.turnstile.secret_key' => '',
    ]);

    expect(VerifyTurnstile::shouldEnforce())->toBeFalse();
    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee('challenges.cloudflare.com/turnstile', false)
        ->assertDontSee('turnstile-guard.js', false);

    $this->post(route('login.submit'), [
        'email' => $client->email,
        'password' => 'ClientPass123!',
    ])->assertRedirect();
    $this->assertAuthenticatedAs($client);
    $this->post(route('logout'));

    // Khôi phục định dạng khóa hợp lệ cho các kịch bản lỗi Cloudflare
    config([
        'services.turnstile.site_key' => '0x4AAAAAA_TEST_SITE_KEY',
        'services.turnstile.secret_key' => '0x4AAAAAA_TEST_SECRET_KEY',
    ]);
    VerifyTurnstile::clearHealthState();

    // Case 2: Cloudflare trả invalid-input-secret (Secret Key sai/thu hồi) -> tự động mở mạch bỏ qua & cho khách đăng nhập bình thường
    Http::fake([
        VerifyTurnstile::VERIFY_ENDPOINT => Http::response([
            'success' => false,
            'error-codes' => ['invalid-input-secret'],
        ], 200),
    ]);

    $this->post(route('login.submit'), [
        'email' => $client->email,
        'password' => 'ClientPass123!',
        'cf-turnstile-response' => 'any-token',
    ])->assertRedirect();
    $this->assertAuthenticatedAs($client);
    expect(VerifyTurnstile::isAutoBypassed())->toBeTrue();
    expect(VerifyTurnstile::shouldEnforce())->toBeFalse();
    $this->post(route('logout'));

    // Trang đăng nhập kế tiếp tự động ẩn widget/JS Cloudflare hoàn toàn
    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee('challenges.cloudflare.com/turnstile', false);

    // Case 3: Cloudflare gặp HTTP 500 -> tự động mở mạch bỏ qua & cho đăng nhập thành công
    VerifyTurnstile::clearHealthState();
    Http::swap(new Factory);
    Http::fake([
        VerifyTurnstile::VERIFY_ENDPOINT => Http::response(['message' => 'Service Unavailable'], 500),
    ]);

    $this->postJson(route('admin.login.submit'), [
        'email' => $admin->email,
        'password' => 'AdminPass123!',
        'cf-turnstile-response' => 'some-token',
    ])->assertOk()->assertJsonPath('status', 'success');
    $this->assertAuthenticatedAs($admin);
    expect(VerifyTurnstile::isAutoBypassed())->toBeTrue();

    // Admin bấm "Kiểm tra kết nối & Kích hoạt lại" sau khi Cloudflare hồi phục -> tự khôi phục bảo vệ
    Http::swap(new Factory);
    Http::fake([
        VerifyTurnstile::VERIFY_ENDPOINT => Http::response([
            'success' => false,
            'error-codes' => ['invalid-input-response'],
        ], 200),
    ]);

    $this->actingAs($admin)
        ->post(route('admin.settings.security.turnstile.reset'))
        ->assertRedirect(route('admin.settings.security.index', ['tab' => 'rate-limits']))
        ->assertSessionHas('success');
    expect(VerifyTurnstile::isAutoBypassed())->toBeFalse();
    $this->post(route('admin.logout'));

    // Case 4: Preflight trước khi render phát hiện mất kết nối Cloudflare -> tự ẩn Turnstile ngay từ lần mở trang đầu tiên
    VerifyTurnstile::clearHealthState();
    config(['services.turnstile.preflight_enabled' => true]);
    Http::swap(new Factory);
    Http::fake(function () {
        throw new ConnectionException('Could not resolve host: challenges.cloudflare.com');
    });

    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee('challenges.cloudflare.com/turnstile', false)
        ->assertDontSee('turnstile-guard.js', false);
    expect(VerifyTurnstile::isAutoBypassed())->toBeTrue();

    $this->post(route('login.submit'), [
        'email' => $client->email,
        'password' => 'ClientPass123!',
    ])->assertRedirect();
    $this->assertAuthenticatedAs($client);
});

test('VerifyTurnstile auto-bypasses signed client Site Key or domain errors (110100/110200/script_load_failed) while rejecting forged or bot-600010 fallback', function () {
    $client = User::factory()->create([
        'email' => 'client-domain-err@mayhen.test',
        'password' => 'ClientPass123!',
    ]);

    // Mở trang đăng nhập để khởi tạo session giống trình duyệt thật và trích xuất chữ ký fallback hợp lệ của phiên
    $getResponse = $this->get(route('login'))->assertOk();
    $html = $getResponse->getContent();
    $sessionCookieName = (string) config('session.cookie');
    $sessionCookieValue = (string) ($getResponse->getCookie($sessionCookieName, false)?->getValue() ?? '');

    preg_match('/data-fallback-ts="(\d+)"/', $html, $tsMatch);
    preg_match('/data-fallback-sig="([a-f0-9]+)"/', $html, $sigMatch);
    expect($tsMatch[1] ?? '')->not->toBeEmpty();
    expect($sigMatch[1] ?? '')->not->toBeEmpty();
    expect($sessionCookieValue)->not->toBeEmpty();

    // Case 1: Giả mạo mã bot 600010 -> VẪN CHẶN
    $this->withUnencryptedCookie($sessionCookieName, $sessionCookieValue)
        ->from(route('login'))
        ->post(route('login.submit'), [
            'email' => $client->email,
            'password' => 'ClientPass123!',
            VerifyTurnstile::FALLBACK_CODE_FIELD => '600010',
            VerifyTurnstile::FALLBACK_TS_FIELD => $tsMatch[1],
            VerifyTurnstile::FALLBACK_SIG_FIELD => $sigMatch[1],
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('cf-turnstile-response');
    $this->assertGuest();

    // Case 2: Chữ ký fallback giả mạo -> VẪN CHẶN
    $this->withUnencryptedCookie($sessionCookieName, $sessionCookieValue)
        ->from(route('login'))
        ->post(route('login.submit'), [
            'email' => $client->email,
            'password' => 'ClientPass123!',
            VerifyTurnstile::FALLBACK_CODE_FIELD => '110200',
            VerifyTurnstile::FALLBACK_TS_FIELD => $tsMatch[1],
            VerifyTurnstile::FALLBACK_SIG_FIELD => 'tampered-signature',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('cf-turnstile-response');
    $this->assertGuest();

    // Case 3: Widget Cloudflare thực sự báo lỗi tên miền/Site Key (110200) trên đúng phiên trình duyệt -> TỰ BỎ QUA, đăng nhập bình thường
    $this->withUnencryptedCookie($sessionCookieName, $sessionCookieValue)
        ->post(route('login.submit'), [
            'email' => $client->email,
            'password' => 'ClientPass123!',
            VerifyTurnstile::FALLBACK_CODE_FIELD => '110200',
            VerifyTurnstile::FALLBACK_TS_FIELD => $tsMatch[1],
            VerifyTurnstile::FALLBACK_SIG_FIELD => $sigMatch[1],
        ])
        ->assertRedirect();
    $this->assertAuthenticatedAs($client);
    expect(VerifyTurnstile::getLastClientErrorState()['code'] ?? null)->toBe('110200');
    $this->post(route('logout'));

    // Case 4: Phát lại chữ ký fallback cũ ở một phiên mới hoàn toàn (sau khi đổi token phiên) -> VẪN CHẶN
    session()->regenerateToken();
    $this->from(route('login'))
        ->post(route('login.submit'), [
            'email' => $client->email,
            'password' => 'ClientPass123!',
            VerifyTurnstile::FALLBACK_CODE_FIELD => '110200',
            VerifyTurnstile::FALLBACK_TS_FIELD => $tsMatch[1],
            VerifyTurnstile::FALLBACK_SIG_FIELD => $sigMatch[1],
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('cf-turnstile-response');
    $this->assertGuest();
});

test('VerifyTurnstile allows login when Cloudflare siteverify returns success=true on client, admin and staff portals', function () {
    Http::fake([
        VerifyTurnstile::VERIFY_ENDPOINT => Http::response(['success' => true], 200),
    ]);

    $client = User::factory()->create([
        'email' => 'turnstile-ok-client@mayhen.test',
        'password' => 'ClientPass123!',
    ]);
    $admin = User::factory()->create([
        'email' => 'turnstile-ok-admin@mayhen.test',
        'password' => 'AdminPass123!',
        'role' => 'admin',
    ]);
    $staff = User::factory()->create([
        'email' => 'turnstile-ok-staff@mayhen.test',
        'password' => 'StaffPass123!',
        'role' => 'support',
    ]);

    // 1. Client login
    $this->post(route('login.submit'), [
        'email' => $client->email,
        'password' => 'ClientPass123!',
        'cf-turnstile-response' => 'valid-client-token',
    ])->assertRedirect();
    $this->assertAuthenticatedAs($client);
    $this->post(route('logout'));

    // 2. Admin login AJAX JSON
    $this->postJson(route('admin.login.submit'), [
        'email' => $admin->email,
        'password' => 'AdminPass123!',
        'cf-turnstile-response' => 'valid-admin-token',
    ])->assertOk()->assertJsonPath('status', 'success');
    $this->assertAuthenticatedAs($admin);
    $this->post(route('admin.logout'));

    // 3. Staff login
    $this->post(route('staff.login.submit'), [
        'email' => $staff->email,
        'password' => 'StaffPass123!',
        'cf-turnstile-response' => 'valid-staff-token',
    ])->assertRedirect(route('staff.dashboard'));
    $this->assertAuthenticatedAs($staff);
    $this->post(route('staff.logout'));

    // 4. Google OAuth redirect với token Turnstile hợp lệ -> qua middleware & chuyển hướng sang Google
    PlatformSetting::setValue(PlatformSetting::GROUP_SECURITY, 'google_client_id', 'test-google-client-id');
    PlatformSetting::setValue(PlatformSetting::GROUP_SECURITY, 'google_client_secret', 'test-google-client-secret');

    $googleRedirect = $this->get(route('auth.google.redirect', [
        'cf-turnstile-response' => 'valid-google-token',
    ]));
    $googleRedirect->assertRedirect();
    expect((string) $googleRedirect->headers->get('Location'))->toContain('accounts.google.com');

    Http::assertSentCount(4);
    Http::assertSent(function ($request) {
        return $request->url() === VerifyTurnstile::VERIFY_ENDPOINT
            && $request['secret'] === '0x4AAAAAA_TEST_SECRET_KEY';
    });
});

test('turnstile widget and middleware stay cleanly bypassed when disabled in config or admin settings', function () {
    config([
        'services.turnstile.enabled' => false,
        'services.turnstile.site_key' => '',
        'services.turnstile.secret_key' => '',
    ]);

    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee('challenges.cloudflare.com/turnstile', false)
        ->assertDontSee('turnstile-guard.js', false)
        ->assertDontSee('cf-turnstile', false);

    $user = User::factory()->create([
        'email' => 'no-turnstile@mayhen.test',
        'password' => 'Pass123456!',
    ]);

    $this->post(route('login.submit'), [
        'email' => $user->email,
        'password' => 'Pass123456!',
    ])->assertRedirect();
    $this->assertAuthenticatedAs($user);
});

test('admin can toggle Cloudflare Turnstile off and on from Admin Security and Platform Settings', function () {
    $superAdmin = User::factory()->create([
        'email' => 'super-turnstile@mayhen.test',
        'password' => 'SuperPass123!',
        'role' => 'admin',
    ]);
    $client = User::factory()->create([
        'email' => 'toggle-client@mayhen.test',
        'password' => 'ClientPass123!',
    ]);

    // 1. Admin TẮT Turnstile tại /admin/settings/security -> dù .env có khóa, đăng nhập vẫn hoạt động bình thường không cần Cloudflare
    $this->actingAs($superAdmin)
        ->put(route('admin.settings.security.rate_limits.update'), [
            'auth_rate_limit_per_minute' => 5,
            'rsvp_rate_limit_per_minute' => 20,
            'wishes_rate_limit_per_minute' => 15,
            'api_rate_limit_per_minute' => 60,
        ])
        ->assertRedirect();

    expect(VerifyTurnstile::isEnabled())->toBeFalse();
    $this->post(route('admin.logout'));

    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee('challenges.cloudflare.com/turnstile', false)
        ->assertDontSee('turnstile-guard.js', false);

    $this->post(route('login.submit'), [
        'email' => $client->email,
        'password' => 'ClientPass123!',
    ])->assertRedirect();
    $this->assertAuthenticatedAs($client);
    $this->post(route('logout'));

    // 2. Admin BẬT lại Turnstile tại /admin/settings/security -> lập tức khóa bắt buộc xác minh
    $this->actingAs($superAdmin)
        ->put(route('admin.settings.security.rate_limits.update'), [
            'auth_rate_limit_per_minute' => 5,
            'rsvp_rate_limit_per_minute' => 20,
            'wishes_rate_limit_per_minute' => 15,
            'api_rate_limit_per_minute' => 60,
            'turnstile_enabled' => '1',
        ])
        ->assertRedirect();

    expect(VerifyTurnstile::isEnabled())->toBeTrue();
    $this->post(route('admin.logout'));

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('challenges.cloudflare.com/turnstile/v0/api.js', false)
        ->assertSee('turnstile-guard.js', false);

    $this->from(route('login'))
        ->post(route('login.submit'), [
            'email' => $client->email,
            'password' => 'ClientPass123!',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('cf-turnstile-response');
    $this->assertGuest();

    // 3. Admin TẮT Turnstile tại /admin/settings/platform?group=security (đồng bộ 2 màn hình Admin)
    $this->actingAs($superAdmin)
        ->put(route('admin.settings.platform.update', PlatformSetting::GROUP_SECURITY), [
            'auth_rate_limit_per_minute' => '5',
        ])
        ->assertRedirect();

    expect(VerifyTurnstile::isEnabled())->toBeFalse();
    $this->post(route('admin.logout'));

    $this->post(route('login.submit'), [
        'email' => $client->email,
        'password' => 'ClientPass123!',
    ])->assertRedirect();
    $this->assertAuthenticatedAs($client);
});

test('VerifyTurnstile rejects hostname mismatch replay and non-empty user error-codes when Cloudflare is healthy', function () {
    $admin = User::factory()->create([
        'email' => 'strict-admin@mayhen.test',
        'password' => 'StrictPass123!',
        'role' => 'admin',
    ]);

    // Case 1: Cloudflare trả về success=true nhưng hostname KHÔNG khớp website hiện tại (tái sử dụng token từ web khác) -> CHẶN
    Http::fake([
        VerifyTurnstile::VERIFY_ENDPOINT => Http::response([
            'success' => true,
            'hostname' => 'evil-other-site.example',
            'error-codes' => [],
        ], 200),
    ]);

    $this->postJson(route('admin.login.submit'), [
        'email' => $admin->email,
        'password' => 'StrictPass123!',
        'cf-turnstile-response' => 'wrong-host-token',
    ])
        ->assertStatus(422)
        ->assertJsonPath('success', false);
    $this->assertGuest();

    // Case 2: Cloudflare trả về success=true nhưng vẫn có error-codes của người dùng -> CHẶN
    Http::swap(new Factory);
    Http::fake([
        VerifyTurnstile::VERIFY_ENDPOINT => Http::response([
            'success' => true,
            'hostname' => 'localhost',
            'error-codes' => ['timeout-or-duplicate'],
        ], 200),
    ]);

    $this->postJson(route('admin.login.submit'), [
        'email' => $admin->email,
        'password' => 'StrictPass123!',
        'cf-turnstile-response' => 'duplicate-token',
    ])
        ->assertStatus(422)
        ->assertJsonPath('success', false);
    $this->assertGuest();
});
