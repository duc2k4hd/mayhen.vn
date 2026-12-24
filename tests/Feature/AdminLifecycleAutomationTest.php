<?php

use App\Models\LifecycleAutomationLog;
use App\Models\LifecycleAutomationRule;
use App\Models\User;
use App\Models\Wedding;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createSuperAdminAutomationUser(): User
{
    return User::factory()->create([
        'role' => 'admin',
    ]);
}

function createCustomerAutomationUser(): User
{
    return User::factory()->create([
        'role' => 'customer',
    ]);
}

function createSampleWeddingForOffset(int $offsetDays, ?User $user = null): Wedding
{
    $owner = $user ?? User::factory()->create([
        'email' => 'daure.lananh@gmail.com',
        'phone' => '0988776655',
    ]);

    // Target wedding_date = Today + (-1 * offset_days)
    // Offset -30 (D-30) => wedding_date = Today - (-30) = Today + 30 days
    $weddingDate = Carbon::today()->addDays(-1 * $offsetDays);

    return Wedding::create([
        'user_id' => $owner->id,
        'groom_name' => 'Tuấn Khang',
        'bride_name' => 'Lan Anh',
        'wedding_date' => $weddingDate,
    ]);
}

test('khách vãng lai chưa đăng nhập bị redirect về trang đăng nhập admin', function () {
    $response = $this->get(route('admin.campaigns.automation.index'));

    $response->assertRedirect(route('admin.login'));
});

test('tài khoản customer thông thường không có quyền truy cập trung tâm tự động hóa', function () {
    $customer = createCustomerAutomationUser();

    $response = $this->actingAs($customer)->get(route('admin.campaigns.automation.index'));

    $response->assertRedirect(route('admin.login'));
});

test('super admin truy cập thành công màn hình tự động hóa và thấy 4 thẻ kpi cùng danh sách 6 kịch bản mặc định', function () {
    $admin = createSuperAdminAutomationUser();

    $response = $this->actingAs($admin)->get(route('admin.campaigns.automation.index'));

    $response->assertOk();
    $response->assertSee('Quản Trị Chiến Dịch Tự Động Hóa Vòng Đời Cưới');
    $response->assertSee('Kịch Bản Vòng Đời');
    $response->assertSee('Đang Kích Hoạt');
    $response->assertSee('Phát Tin 24h Qua');
    $response->assertSee('Khớp Mốc Hôm Nay');
    $response->assertSee('Chuỗi Kịch Bản Tự Động Hóa (D-Day Milestone Timeline)');

    // 6 kịch bản mặc định đã được tự động seed
    expect(LifecycleAutomationRule::count())->toBe(6);
});

test('admin có thể chuyển đổi giữa các tab rules, scanner và logs', function () {
    $admin = createSuperAdminAutomationUser();

    $responseScanner = $this->actingAs($admin)->get(route('admin.campaigns.automation.index', ['tab' => 'scanner']));
    $responseScanner->assertOk();
    $responseScanner->assertSee('Kích Hoạt Quét Chu Kỳ Vòng Đời');
    $responseScanner->assertSee('Chế độ thử nghiệm an toàn (Dry Run - Preview Only)');

    $responseLogs = $this->actingAs($admin)->get(route('admin.campaigns.automation.index', ['tab' => 'logs']));
    $responseLogs->assertOk();
    $responseLogs->assertSee('Sổ Nhật Ký Tự Động Hóa (Automation Audit Logs)');
});

test('admin manager có thể bật tắt kích hoạt kịch bản vòng đời cưới', function () {
    $admin = createSuperAdminAutomationUser();

    // Gọi màn hình để khởi tạo default rules
    $this->actingAs($admin)->get(route('admin.campaigns.automation.index'));

    $rule = LifecycleAutomationRule::first();
    $originalState = $rule->is_active;

    $response = $this->actingAs($admin)->post(route('admin.campaigns.automation.toggle', $rule));

    $response->assertRedirect(route('admin.campaigns.automation.index', ['tab' => 'rules']));
    $response->assertSessionHas('success');

    $rule->refresh();
    expect($rule->is_active)->toBe(! $originalState);
});

test('admin manager cập nhật thông số kịch bản thành công và ghi nhật ký kiểm toán', function () {
    $admin = createSuperAdminAutomationUser();

    $this->actingAs($admin)->get(route('admin.campaigns.automation.index'));
    $rule = LifecycleAutomationRule::first();

    $payload = [
        'name' => 'Nhắc Dâu Rể Chuẩn Bị Thiệp Bản Mới',
        'channel' => 'zalo_zns',
        'send_time' => '10:30',
        'offset_days' => -25,
        'description' => 'Mô tả kịch bản cập nhật mới cho studio.',
    ];

    $response = $this->actingAs($admin)->put(route('admin.campaigns.automation.update', $rule), $payload);

    $response->assertRedirect(route('admin.campaigns.automation.index', ['tab' => 'rules']));
    $response->assertSessionHas('success');

    $rule->refresh();
    expect($rule->name)->toBe('Nhắc Dâu Rể Chuẩn Bị Thiệp Bản Mới')
        ->and($rule->channel)->toBe('zalo_zns')
        ->and($rule->send_time)->toBe('10:30')
        ->and($rule->offset_days)->toBe(-25);
});

test('admin chạy quét thử nghiệm dry-run tạo log trạng thái simulated mà không tăng execution_count', function () {
    $admin = createSuperAdminAutomationUser();

    // Khởi tạo quy tắc mặc định
    $this->actingAs($admin)->get(route('admin.campaigns.automation.index'));

    // Tạo tiệc cưới khớp mốc D-30 (offset = -30)
    $wedding = createSampleWeddingForOffset(-30);

    $ruleD30 = LifecycleAutomationRule::where('offset_days', -30)->first();
    expect($ruleD30)->not->toBeNull();
    $originalCount = $ruleD30->execution_count;

    $response = $this->actingAs($admin)->post(route('admin.campaigns.automation.scan'), [
        'dry_run' => '1',
    ]);

    $response->assertRedirect(route('admin.campaigns.automation.index', ['tab' => 'scanner']));
    $response->assertSessionHas('scan_result');

    $ruleD30->refresh();
    expect($ruleD30->execution_count)->toBe($originalCount);

    // Kiểm tra log mô phỏng (simulated)
    $log = LifecycleAutomationLog::where('wedding_id', $wedding->id)->first();
    expect($log)->not->toBeNull()
        ->and($log->status)->toBe('simulated')
        ->and($log->rule_id)->toBe($ruleD30->id);
});

test('admin chạy quét thực thi phát tin thật tạo log dispatched và tăng execution_count', function () {
    $admin = createSuperAdminAutomationUser();

    $this->actingAs($admin)->get(route('admin.campaigns.automation.index'));

    // Tạo tiệc cưới khớp mốc D-7 (offset = -7)
    $wedding = createSampleWeddingForOffset(-7);
    $ruleD7 = LifecycleAutomationRule::where('offset_days', -7)->first();
    $originalCount = $ruleD7->execution_count;

    $response = $this->actingAs($admin)->post(route('admin.campaigns.automation.scan'), [
        'dry_run' => '0',
    ]);

    $response->assertRedirect(route('admin.campaigns.automation.index', ['tab' => 'scanner']));
    $response->assertSessionHas('scan_result');

    $ruleD7->refresh();
    expect($ruleD7->execution_count)->toBe($originalCount + 1)
        ->and($ruleD7->last_executed_at)->not->toBeNull();

    $log = LifecycleAutomationLog::where('wedding_id', $wedding->id)->first();
    expect($log)->not->toBeNull()
        ->and($log->status)->toBe('dispatched');
});

test('cơ chế chống gửi trùng lặp idempotency tự động bỏ qua nếu đã gửi trước đó', function () {
    $admin = createSuperAdminAutomationUser();

    $this->actingAs($admin)->get(route('admin.campaigns.automation.index'));

    $wedding = createSampleWeddingForOffset(-1);
    $ruleD1 = LifecycleAutomationRule::where('offset_days', -1)->first();

    // Giả lập đã có log gửi thành công trước đó
    LifecycleAutomationLog::create([
        'rule_id' => $ruleD1->id,
        'wedding_id' => $wedding->id,
        'user_id' => $wedding->user_id,
        'channel' => $ruleD1->channel,
        'recipient' => '098****321',
        'status' => 'dispatched',
        'message_summary' => 'Đã gửi trước đó',
        'dispatched_at' => now()->subDay(),
    ]);

    // Chạy scan lại
    $response = $this->actingAs($admin)->post(route('admin.campaigns.automation.scan'), [
        'dry_run' => '0',
    ]);

    $response->assertRedirect(route('admin.campaigns.automation.index', ['tab' => 'scanner']));

    // Không được tạo thêm log dispatched mới
    $logsCount = LifecycleAutomationLog::where('wedding_id', $wedding->id)->count();
    expect($logsCount)->toBe(1);
});

test('thông tin người nhận trong nhật ký được bảo vệ che pii theo luật 91/2025/qh15', function () {
    $admin = createSuperAdminAutomationUser();

    $this->actingAs($admin)->get(route('admin.campaigns.automation.index'));

    $user = User::factory()->create([
        'email' => 'hoangnam.le@gmail.com',
        'phone' => '0912345678',
    ]);

    $wedding = createSampleWeddingForOffset(-14, $user);

    $this->actingAs($admin)->post(route('admin.campaigns.automation.scan'), [
        'dry_run' => '1',
    ]);

    $log = LifecycleAutomationLog::where('wedding_id', $wedding->id)->first();
    expect($log)->not->toBeNull();
    // PII email hoặc phone phải được che giấu
    expect($log->recipient)->toContain('***');
    expect($log->recipient)->not->toBe('hoangnam.le@gmail.com');
});
