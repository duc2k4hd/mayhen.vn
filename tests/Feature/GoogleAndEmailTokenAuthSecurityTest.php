<?php

use App\Http\Controllers\Client\GoogleAuthController;
use App\Mail\EmailRegistrationVerificationMail;
use App\Models\EmailRegistrationToken;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\GoogleOAuthService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

test('email registration does not create user immediately, blocks disposable email, hashes token, uses admin no-reply mail and enforces single-use 24h link', function () {
    Mail::fake();

    PlatformSetting::setValue(PlatformSetting::GROUP_MAIL, 'mail_from_noreply', 'no-reply-custom@mayhen.vn');

    // 1. Chặn email rác dùng 1 lần
    $disposableRes = $this->from(route('register'))->post(route('register.submit'), [
        'email' => 'bot123@mailinator.com',
    ]);
    $disposableRes->assertRedirect(route('register'));
    $disposableRes->assertSessionHasErrors('email');
    Mail::assertNothingQueued();

    // 2. Đăng ký email hợp lệ: KHÔNG tạo User ngay, chỉ lưu token SHA-256 hạn 24h và đẩy mail No-Reply vào queue
    $email = 'codau.chure@gmail.com';
    $registerRes = $this->from(route('register'))->post(route('register.submit'), [
        'email' => $email,
    ]);
    $registerRes->assertRedirect(route('register'));
    $registerRes->assertSessionHas('registration_link_sent', true);

    expect(User::where('email', $email)->exists())->toBeFalse();

    $rawToken = null;
    Mail::assertQueued(EmailRegistrationVerificationMail::class, function (EmailRegistrationVerificationMail $mail) use ($email, &$rawToken) {
        $envelope = $mail->envelope();
        expect($envelope->from?->address)->toBe('no-reply-custom@mayhen.vn');
        expect($mail->expireHours)->toBe(24);
        expect($mail->verificationUrl)->toContain('/dang-ky/xac-thuc/');
        expect($mail->verificationUrl)->not->toContain($email);

        if (preg_match('/\/dang-ky\/xac-thuc\/([a-f0-9]{64})$/', $mail->verificationUrl, $m)) {
            $rawToken = $m[1];
        }

        return $mail->hasTo($email);
    });

    expect($rawToken)->not->toBeNull();

    $tokenRow = EmailRegistrationToken::where('email', $email)->firstOrFail();
    expect($tokenRow->token_hash)->toBe(hash('sha256', $rawToken))
        ->and($tokenRow->token_hash)->not->toBe($rawToken)
        ->and($tokenRow->used_at)->toBeNull()
        ->and((int) round(now()->diffInHours($tokenRow->expires_at, false)))->toBeGreaterThanOrEqual(23);

    // 3. Mở link xác thực trả 200 kèm header chống lộ Referer & chống cache
    $verifyGet = $this->get(route('register.verify', ['token' => $rawToken]));
    $verifyGet->assertOk();
    $verifyGet->assertSee($email);
    expect($verifyGet->headers->get('Referrer-Policy'))->toBe('no-referrer')
        ->and($verifyGet->headers->get('Cache-Control'))->toContain('no-store');

    // 4. Hoàn tất nhập thông tin cơ bản & mật khẩu -> tạo User, đăng nhập & vô hiệu hóa token
    $completeRes = $this->post(route('register.verify.submit', ['token' => $rawToken]), [
        'name' => 'Nguyễn Minh Khôi',
        'phone' => '0912345678',
        'password' => 'MatKhauAnToan123',
        'password_confirmation' => 'MatKhauAnToan123',
    ]);
    $completeRes->assertRedirect(route('onboarding.index'));

    $createdUser = User::where('email', $email)->firstOrFail();
    expect($createdUser->name)->toBe('Nguyễn Minh Khôi')
        ->and($createdUser->role)->toBe('customer')
        ->and($createdUser->email_verified_at)->not->toBeNull()
        ->and(Hash::check('MatKhauAnToan123', $createdUser->password))->toBeTrue();

    expect($tokenRow->fresh()->used_at)->not->toBeNull();

    // 5. Link chỉ dùng được ĐÚNG 1 LẦN (đăng xuất rồi mở lại link cũ bị từ chối)
    $this->post(route('logout'));
    $this->get(route('register.verify', ['token' => $rawToken]))
        ->assertRedirect(route('register'))
        ->assertSessionHasErrors('email');

    // 6. Lần sau đăng nhập bằng Email & Mật khẩu thành công -> mặc định về /tai-khoan
    $this->post(route('login.submit'), [
        'email' => $email,
        'password' => 'MatKhauAnToan123',
    ])->assertRedirect(route('account.dashboard'));
    $this->assertAuthenticatedAs($createdUser);
});

test('email registration link expires strictly after 24 hours and prevents account enumeration', function () {
    Mail::fake();

    $existingUser = User::factory()->create(['email' => 'daco@gmail.com']);

    // Email đã tồn tại trên hệ thống: Thông báo thẳng lỗi đã tồn tại, tuyệt đối không gửi mail
    $enumRes = $this->from(route('register'))->post(route('register.submit'), [
        'email' => $existingUser->email,
    ]);
    $enumRes->assertRedirect(route('register'));
    $enumRes->assertSessionHasErrors('email');
    Mail::assertNothingQueued();

    // Token quá hạn 24 tiếng bị từ chối hoàn toàn
    [$rawToken, $tokenHash] = EmailRegistrationToken::generateTokenPair();
    EmailRegistrationToken::create([
        'email' => 'hethan@gmail.com',
        'token_hash' => $tokenHash,
        'expires_at' => now()->addHours(24),
    ]);

    $this->travel(25)->hours();

    $this->get(route('register.verify', ['token' => $rawToken]))
        ->assertRedirect(route('register'))
        ->assertSessionHasErrors('email');

    $this->post(route('register.verify.submit', ['token' => $rawToken]), [
        'name' => 'Quá Hạn',
        'password' => 'MatKhauAnToan123',
        'password_confirmation' => 'MatKhauAnToan123',
    ])->assertRedirect(route('register'))
        ->assertSessionHasErrors('email');

    expect(User::where('email', 'hethan@gmail.com')->exists())->toBeFalse();
});

test('google oauth enforces pkce and state, routes new users to profile and password setup, then supports both google and password login', function () {
    config([
        'services.google.client_id' => 'test-google-client-id',
        'services.google.client_secret' => 'test-google-client-secret',
    ]);

    // 1. Redirect tới Google phải có state 64-hex và PKCE S256
    $redirectRes = $this->get(route('auth.google.redirect'));
    $location = (string) $redirectRes->headers->get('Location');
    expect($location)->toStartWith(GoogleOAuthService::AUTH_ENDPOINT)
        ->toContain('code_challenge_method=S256')
        ->toContain('code_challenge=')
        ->toContain('state=');

    $state = session(GoogleAuthController::SESSION_STATE_KEY);
    expect($state)->toMatch('/^[a-f0-9]{64}$/');

    // 2. State sai (CSRF) bị chặn ngay
    $this->get(route('auth.google.callback', ['state' => 'invalid_state', 'code' => 'abc']))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    // 3. Callback thành công cho người dùng Google mới -> chưa tạo User, chuyển đến form nhập thông tin cơ bản + mật khẩu
    $this->get(route('auth.google.redirect'));
    $validState = session(GoogleAuthController::SESSION_STATE_KEY);

    Http::fake([
        GoogleOAuthService::TOKEN_ENDPOINT => Http::response([
            'access_token' => 'fake-google-access-token',
            'token_type' => 'Bearer',
        ], 200),
        GoogleOAuthService::USERINFO_ENDPOINT => Http::response([
            'sub' => 'google-sub-999888',
            'email' => 'ngoclan.wedding@gmail.com',
            'email_verified' => true,
            'name' => 'Ngọc Lan',
            'picture' => 'https://lh3.googleusercontent.com/a/avatar.jpg',
        ], 200),
    ]);

    $callbackRes = $this->get(route('auth.google.callback', [
        'state' => $validState,
        'code' => 'valid-auth-code',
    ]));
    $callbackRes->assertRedirect(route('auth.google.complete'));
    expect(User::where('email', 'ngoclan.wedding@gmail.com')->exists())->toBeFalse();

    $completeGet = $this->get(route('auth.google.complete'));
    $completeGet->assertOk();
    $completeGet->assertSee('ngoclan.wedding@gmail.com');
    expect($completeGet->headers->get('Referrer-Policy'))->toBe('no-referrer')
        ->and($completeGet->headers->get('Cache-Control'))->toContain('no-store');

    // 4. Hoàn tất nhập thông tin cơ bản & mật khẩu
    $this->post(route('auth.google.complete.submit'), [
        'name' => 'Trần Ngọc Lan',
        'phone' => '0988112233',
        'password' => 'NgocLan2026',
        'password_confirmation' => 'NgocLan2026',
    ])->assertRedirect(route('onboarding.index'));

    $googleUser = User::where('email', 'ngoclan.wedding@gmail.com')->firstOrFail();
    expect($googleUser->google_id)->toBe('google-sub-999888')
        ->and($googleUser->email_verified_at)->not->toBeNull()
        ->and(Hash::check('NgocLan2026', $googleUser->password))->toBeTrue();

    // 5. Lần sau đăng nhập bằng Email & Mật khẩu thành công -> mặc định về /tai-khoan
    $this->post(route('logout'));
    $this->post(route('login.submit'), [
        'email' => 'ngoclan.wedding@gmail.com',
        'password' => 'NgocLan2026',
    ])->assertRedirect(route('account.dashboard'));
    $this->assertAuthenticatedAs($googleUser);

    // 6. Lần sau đăng nhập lại bằng Google vào thẳng /tai-khoan mà không cần nhập lại thông tin
    $this->post(route('logout'));
    $this->get(route('auth.google.redirect'));
    $secondState = session(GoogleAuthController::SESSION_STATE_KEY);

    $this->get(route('auth.google.callback', [
        'state' => $secondState,
        'code' => 'valid-auth-code-2',
    ]))->assertRedirect(route('account.dashboard'));
    $this->assertAuthenticatedAs($googleUser);
});

test('google oauth links existing customer email-registered account and protects admin accounts from auto-linking', function () {
    config([
        'services.google.client_id' => 'test-google-client-id',
        'services.google.client_secret' => 'test-google-client-secret',
    ]);

    // 1. Tài khoản khách hàng đã đăng ký bằng email trước đó -> đăng nhập Google tự liên kết cùng 1 tài khoản
    $customer = User::factory()->create([
        'email' => 'khachhang.email@gmail.com',
        'role' => 'customer',
        'google_id' => null,
    ]);

    $this->get(route('auth.google.redirect'));
    $state1 = session(GoogleAuthController::SESSION_STATE_KEY);

    Http::fake([
        GoogleOAuthService::TOKEN_ENDPOINT => Http::sequence()
            ->push(['access_token' => 'tok-1'], 200)
            ->push(['access_token' => 'tok-2'], 200),
        GoogleOAuthService::USERINFO_ENDPOINT => Http::sequence()
            ->push([
                'sub' => 'google-sub-customer-1',
                'email' => 'khachhang.email@gmail.com',
                'email_verified' => true,
                'name' => 'Khách Hàng',
            ], 200)
            ->push([
                'sub' => 'google-sub-admin-attempt',
                'email' => 'superadmin@gmail.com',
                'email_verified' => true,
                'name' => 'Admin',
            ], 200),
    ]);

    $this->get(route('auth.google.callback', ['state' => $state1, 'code' => 'code-1']))
        ->assertRedirect(route('account.dashboard'));

    $this->assertAuthenticatedAs($customer);
    expect($customer->fresh()->google_id)->toBe('google-sub-customer-1');

    // 2. Tài khoản Admin chưa liên kết google_id bị CHẶN tự động liên kết qua Google (chống chiếm quyền quản trị)
    $this->post(route('logout'));
    $admin = User::factory()->create([
        'email' => 'superadmin@gmail.com',
        'role' => 'admin',
        'google_id' => null,
    ]);

    $this->get(route('auth.google.redirect'));
    $state2 = session(GoogleAuthController::SESSION_STATE_KEY);

    $this->get(route('auth.google.callback', ['state' => $state2, 'code' => 'code-2']))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
    expect($admin->fresh()->google_id)->toBeNull();
});
