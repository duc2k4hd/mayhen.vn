<?php

use App\Models\User;
use App\Services\AuditLogger;
use App\Services\SupportImpersonationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create([
        'name' => 'Quản Trị Viên VIP',
        'email' => 'admin@mayhen.vn',
        'role' => 'admin',
    ]);

    $this->customer = User::factory()->create([
        'name' => 'Khách Hàng Hoàng Nam',
        'email' => 'hoangnam@gmail.com',
        'role' => 'customer',
    ]);
});

test('it allows admin to start safe support impersonation with reason and ticket', function () {
    $response = $this->actingAs($this->admin)
        ->post(route('admin.users.impersonate', $this->customer->id), [
            'reason' => 'Khách hàng gửi ticket yêu cầu hỗ trợ kiểm tra hiển thị thiệp cưới.',
            'ticket_code' => 'TK-20261111-009',
        ]);

    $response->assertRedirect(route('account.dashboard'));

    // Kiểm tra danh tính hiện tại đã chuyển sang khách hàng
    expect(Auth::id())->toBe($this->customer->id);

    // Kiểm tra session lưu trữ thông tin kiểm toán an toàn
    expect(session(SupportImpersonationService::SESSION_ORIGINAL_ADMIN_ID))->toBe($this->admin->id);
    expect(session(SupportImpersonationService::SESSION_TARGET_USER_ID))->toBe($this->customer->id);
    expect(session(SupportImpersonationService::SESSION_TICKET))->toBe('TK-20261111-009');

    // Kiểm tra ghi vết kiểm toán
    $logs = AuditLogger::getRecentLogs(10, 'SUPPORT_IMPERSONATION_STARTED');
    expect($logs)->not->toBeEmpty();
    expect((int) $logs[0]['target_id'])->toBe($this->customer->id);
});

test('it displays impersonation safety banner on client pages', function () {
    $service = app(SupportImpersonationService::class);
    $service->startImpersonation($this->admin, $this->customer, 'Hỗ trợ kỹ thuật test banner', 'TK-TEST-001');

    $response = $this->get(route('account.dashboard'));

    $response->assertSuccessful();
    $response->assertSee('mayhen_impersonation_banner', false);
    $response->assertSee('admin@mayhen.vn');
    $response->assertSee('hoangnam@gmail.com');
    $response->assertSee('TK-TEST-001');
    $response->assertSee('Thoát Chế Độ Hỗ Trợ');
});

test('it guards and blocks sensitive actions like password update during impersonation', function () {
    $service = app(SupportImpersonationService::class);
    $service->startImpersonation($this->admin, $this->customer, 'Kiểm tra bảo vệ mật khẩu');

    // Cố gắng đổi mật khẩu trong phiên impersonation
    $response = $this->post(route('account.password.update'), [
        'current_password' => 'secret123',
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ]);

    // Bị chặn HTTP 403 Forbidden theo quy chuẩn Mục 17.2 PRD V3
    $response->assertForbidden();
});

test('it safely leaves impersonation and restores original admin session', function () {
    $service = app(SupportImpersonationService::class);
    $service->startImpersonation($this->admin, $this->customer, 'Test kết thúc phiên');

    expect(Auth::id())->toBe($this->customer->id);

    // Gọi lệnh thoát chế độ hỗ trợ
    $response = $this->post(route('client.impersonation.leave'));

    $response->assertRedirect(route('admin.users.index'));

    // Kiểm tra danh tính đã được khôi phục về Admin
    expect(Auth::id())->toBe($this->admin->id);

    // Kiểm tra session impersonation đã được dọn sạch
    expect(session()->has(SupportImpersonationService::SESSION_ORIGINAL_ADMIN_ID))->toBeFalse();

    // Kiểm tra log kiểm toán kết thúc phiên
    $logs = AuditLogger::getRecentLogs(10, 'SUPPORT_IMPERSONATION_ENDED');
    expect($logs)->not->toBeEmpty();
});

test('it automatically ends expired impersonation session and redirects to admin dashboard', function () {
    // Giả lập phiên hỗ trợ đã hết hạn 30 phút trước
    $response = $this->actingAs($this->customer)
        ->withSession([
            SupportImpersonationService::SESSION_ORIGINAL_ADMIN_ID => $this->admin->id,
            SupportImpersonationService::SESSION_ORIGINAL_ADMIN_NAME => $this->admin->name,
            SupportImpersonationService::SESSION_ORIGINAL_ADMIN_EMAIL => $this->admin->email,
            SupportImpersonationService::SESSION_TARGET_USER_ID => $this->customer->id,
            SupportImpersonationService::SESSION_EXPIRES_AT => now()->subMinutes(1)->timestamp,
            SupportImpersonationService::SESSION_REASON => 'Test hết hạn session',
        ])
        ->get(route('account.dashboard'));

    // Bị middleware phát hiện hết hạn và điều hướng về admin dashboard
    $response->assertRedirect(route('admin.dashboard'));
    $response->assertSessionHas('warning');
});

test('it blocks regular customer from initiating impersonation', function () {
    $otherCustomer = User::factory()->create([
        'role' => 'customer',
    ]);

    $response = $this->actingAs($this->customer)
        ->post(route('admin.users.impersonate', $otherCustomer->id), [
            'reason' => 'Hack thử vào tài khoản người khác',
        ]);

    // Bị chặn bởi middleware admin
    $response->assertRedirect(route('admin.login'));
    expect(session()->has(SupportImpersonationService::SESSION_ORIGINAL_ADMIN_ID))->toBeFalse();
});

test('it forbids admin from impersonating themselves', function () {
    $response = $this->actingAs($this->admin)
        ->post(route('admin.users.impersonate', $this->admin->id), [
            'reason' => 'Tự impersonate chính mình',
        ]);

    $response->assertSessionHas('error');
    expect(session()->has(SupportImpersonationService::SESSION_ORIGINAL_ADMIN_ID))->toBeFalse();
});
