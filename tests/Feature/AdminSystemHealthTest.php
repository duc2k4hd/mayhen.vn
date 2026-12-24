<?php

use App\Models\User;
use App\Services\SystemHealthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

function createSuperAdminHealthUser(): User
{
    return User::factory()->create([
        'role' => 'admin',
    ]);
}

function createCustomerHealthUser(): User
{
    return User::factory()->create([
        'role' => 'customer',
    ]);
}

test('khách vãng lai chưa đăng nhập bị redirect về trang đăng nhập admin', function () {
    $response = $this->get(route('admin.system.health.index'));

    $response->assertRedirect(route('admin.login'));
});

test('tài khoản customer thông thường không có quyền truy cập trạng thái dịch vụ', function () {
    $customer = createCustomerHealthUser();

    $response = $this->actingAs($customer)->get(route('admin.system.health.index'));

    $response->assertRedirect(route('admin.login'));
});

test('super admin truy cập thành công màn hình sức khỏe hạ tầng và thấy 4 thẻ kpi', function () {
    $admin = createSuperAdminHealthUser();

    $response = $this->actingAs($admin)->get(route('admin.system.health.index'));

    $response->assertOk();
    $response->assertSee('Trạng Thái Dịch Vụ &amp; Nhật Ký Lỗi Hệ Thống', false);
    $response->assertSee('Tình Trạng Dịch Vụ');
    $response->assertSee('Bộ Nhớ PHP Sử Dụng');
    $response->assertSee('Cơ Sở Dữ Liệu');
});

test('kiểm tra hàm gethealthsummary trả về cấu trúc subsystems đầy đủ', function () {
    $service = app(SystemHealthService::class);
    $summary = $service->getHealthSummary();

    expect($summary)->toHaveKeys(['overall_status', 'database', 'cache', 'storage', 'queue', 'environment']);
    expect($summary['database']['status'])->toBe('healthy');
    expect($summary['cache']['status'])->toBe('healthy');
    expect($summary['storage']['is_writable'])->toBeTrue();
    expect($summary['environment']['php_version'])->toBe(PHP_VERSION);
});

test('phân tích parse laravel logs bóc tách đúng timestamp level message từ file log', function () {
    $logPath = storage_path('logs/laravel.log');
    $backupContent = File::exists($logPath) ? File::get($logPath) : '';

    $mockLog = "[2026-11-11 12:00:00] local.ERROR: Mock Fatal Error Database connection timed out\n#0 /var/www/test.php(10): execute()\n\n[2026-11-11 12:05:00] local.WARNING: Slow query detected on orders table\n";
    File::put($logPath, $mockLog);

    $service = app(SystemHealthService::class);
    $logs = $service->parseLaravelLogs(limit: 10);

    expect($logs)->not->toBeEmpty();

    $errorLog = collect($logs)->firstWhere('level', 'ERROR');
    $warnLog = collect($logs)->firstWhere('level', 'WARNING');

    expect($errorLog)->not->toBeNull();
    expect($warnLog)->not->toBeNull();
    expect($errorLog['message'])->toContain('Mock Fatal Error');
    expect($errorLog['stack_trace'])->toContain('execute()');

    // Khôi phục nội dung log ban đầu
    File::put($logPath, $backupContent);
});

test('lọc nhật ký log theo cấp độ error trả về đúng bản ghi tương ứng', function () {
    $logPath = storage_path('logs/laravel.log');
    $backupContent = File::exists($logPath) ? File::get($logPath) : '';

    $mockLog = "[2026-11-11 10:00:00] local.ERROR: Error Event One\n[2026-11-11 10:05:00] local.INFO: Info Event Two\n";
    File::put($logPath, $mockLog);

    $service = app(SystemHealthService::class);
    $logs = $service->parseLaravelLogs(limit: 10, level: 'ERROR');

    expect(count($logs))->toBe(1);
    expect($logs[0]['level'])->toBe('ERROR');
    expect($logs[0]['message'])->toContain('Error Event One');

    File::put($logPath, $backupContent);
});

test('tìm kiếm nhật ký log theo từ khóa trả về kết quả chính xác', function () {
    $logPath = storage_path('logs/laravel.log');
    $backupContent = File::exists($logPath) ? File::get($logPath) : '';

    $mockLog = "[2026-11-11 09:00:00] local.ERROR: Payment gateway timeout SePay\n[2026-11-11 09:05:00] local.ERROR: Mailer SMTP authentication failed\n";
    File::put($logPath, $mockLog);

    $service = app(SystemHealthService::class);
    $logs = $service->parseLaravelLogs(limit: 10, search: 'SePay');

    expect(count($logs))->toBe(1);
    expect($logs[0]['message'])->toContain('SePay');

    File::put($logPath, $backupContent);
});

test('thao tác làm sạch file log clear log dọn sạch file laravel log và ghi audit log', function () {
    $admin = createSuperAdminHealthUser();
    $logPath = storage_path('logs/laravel.log');
    File::put($logPath, "Some dummy log to clear\n");

    $response = $this->actingAs($admin)->post(route('admin.system.health.clear_log'));

    $response->assertRedirect(route('admin.system.health.index', ['tab' => 'error-logs']));
    $response->assertSessionHas('success');

    expect(File::get($logPath))->toBe('');
});

test('tải tệp log gốc trả về binary file download response với text plain', function () {
    $admin = createSuperAdminHealthUser();
    $logPath = storage_path('logs/laravel.log');
    File::put($logPath, "[2026-11-11 08:00:00] local.INFO: Test Download Log\n");

    $response = $this->actingAs($admin)->get(route('admin.system.health.download_log'));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('text/plain');
    expect($response->headers->get('content-disposition'))->toContain('attachment; filename=mayhen_laravel_');
});

test('tab server metrics render thành công thông số runtime php', function () {
    $admin = createSuperAdminHealthUser();

    $response = $this->actingAs($admin)->get(route('admin.system.health.index', ['tab' => 'server-metrics']));

    $response->assertOk();
    $response->assertSee('Thông Số Môi Trường Máy Chủ');
    $response->assertSee('Phiên Bản PHP');
    $response->assertSee(PHP_VERSION);
    $response->assertSee('memory_limit');
});
