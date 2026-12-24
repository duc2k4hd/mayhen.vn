<?php

use App\Models\Plan;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->admin = User::factory()->create([
        'name' => 'Admin Mây Hẹn',
        'email' => 'admin_test@mayhen.vn',
        'role' => 'admin',
    ]);

    $this->customer = User::factory()->create([
        'name' => 'Nguyễn Thu Thủy',
        'email' => 'thuthuy@example.com',
        'role' => 'customer',
    ]);

    $this->planFree = Plan::create([
        'slug' => 'free',
        'name' => 'Gói Trải Nghiệm (Free)',
        'price' => 0,
        'duration_days' => 30,
        'max_invitations' => 1,
        'features' => ['Bản đồ chỉ đường Google Maps & Apple Maps'],
        'is_active' => true,
    ]);

    $this->planPlus = Plan::create([
        'slug' => 'plus',
        'name' => 'Gói Hạnh Phúc (Plus)',
        'price' => 149000,
        'duration_days' => 365,
        'max_invitations' => 1,
        'features' => ['Nhạc nền đám cưới độc quyền', 'Sổ lưu bút & Lời chúc mừng'],
        'is_active' => true,
    ]);
});

test('guest cannot access any settings route', function () {
    $this->get(route('admin.settings.plans'))->assertRedirect(route('admin.login'));
    $this->get(route('admin.plans.edit', $this->planPlus))->assertRedirect(route('admin.login'));
    $this->get(route('admin.settings.banking'))->assertRedirect(route('admin.login'));
    $this->get(route('admin.settings.storage'))->assertRedirect(route('admin.login'));
});

test('regular customer cannot access any settings route', function () {
    $this->actingAs($this->customer)->get(route('admin.settings.plans'))->assertRedirect(route('admin.login'));
    $this->actingAs($this->customer)->get(route('admin.settings.banking'))->assertRedirect(route('admin.login'));
    $this->actingAs($this->customer)->get(route('admin.settings.storage'))->assertRedirect(route('admin.login'));
});

test('old plan page redirects to the single plan management page', function () {
    $this->actingAs($this->admin)->get(route('admin.settings.plans'))->assertRedirect(route('admin.plans.index'));
});

test('benefits edited in admin are exactly what the public pricing page shows', function () {
    $this->planPlus->update(['duration_days' => 180]);

    $this->actingAs($this->admin)->put(route('admin.plans.update', $this->planPlus), [
        'name' => 'Gói Hạnh Phúc (Plus)',
        'price' => 99000,
        'duration_days' => 180,
        'max_invitations' => 10,
        'features' => ['Tạo tối đa {so_thiep} thiệp, lưu {thoi_han}', 'Quyền lợi do Admin vừa nhập'],
        'is_active' => '1',
    ])->assertRedirect(route('admin.plans.index'));

    $this->actingAs($this->admin)->get(route('admin.plans.index'))
        ->assertSee('Tạo tối đa 10 thiệp, lưu 6 tháng')
        ->assertSee('Quyền lợi do Admin vừa nhập');

    $this->actingAs($this->customer)->get(route('pricing'))
        ->assertSee('Tạo tối đa 10 thiệp, lưu 6 tháng')
        ->assertSee('Quyền lợi do Admin vừa nhập')
        ->assertSee('10 thiệp · Lưu 6 tháng');
});

test('admin can view banking settings and update banking config', function () {
    $response = $this->actingAs($this->admin)->get(route('admin.settings.banking'));
    $response->assertStatus(200);
    $response->assertSee('Tài Khoản Thu Tiền');
    $response->assertSee('Webhook SePay');

    // Submit update banking
    $updateResponse = $this->actingAs($this->admin)->post(route('admin.settings.banking.update'), [
        'bank_code' => 'VCB',
        'bank_name' => 'Vietcombank',
        'bank_account' => '998877665544',
        'bank_account_name' => 'MAY HEN WEDDING ATELIER',
        'webhook_secret' => 'test_sepay_secret_token_123',
        'qr_template' => 'compact2',
    ]);

    $updateResponse->assertSessionHas('success');

    $configPath = storage_path('app/settings/banking.json');
    expect(File::exists($configPath))->toBeTrue();

    $savedData = json_decode(File::get($configPath), true);
    expect($savedData['bank_code'])->toBe('VCB');
    expect($savedData['bank_account'])->toBe('998877665544');
    expect($savedData['bank_account_name'])->toBe('MAY HEN WEDDING ATELIER');
});

test('admin can inspect storage usage and recent files', function () {
    Storage::fake('public');
    Storage::disk('public')->put('weddings/photos/test_photo.jpg', 'fake image content');
    Storage::disk('public')->put('client/musics/singer/test_song.mp3', 'fake audio content');

    $response = $this->actingAs($this->admin)->get(route('admin.settings.storage'));

    $response->assertStatus(200);
    $response->assertSee('Thanh Tra Bộ Nhớ & Tối Ưu Tệp Lưu Trữ');
    $response->assertSee('weddings/photos/test_photo.jpg');
});

test('admin can view system audit logs with filters', function () {
    AuditLogger::log('approve_order', 'Order', 'MH999888', 'Duyệt thủ công đơn hàng #MH999888 số tiền 149.000đ');

    $response = $this->actingAs($this->admin)->get(route('admin.settings.audit_logs'));

    $response->assertStatus(200);
    $response->assertSee('Nhật Ký Quản Trị Hệ Thống');
    $response->assertSee('MH999888');
    $response->assertSee('Duyệt Đơn Hàng');
});

test('admin can export audit logs as utf-8 bom csv', function () {
    AuditLogger::log('update_banking', 'Banking', 'gateway', 'Cập nhật tài khoản thụ hưởng VietQR');

    $response = $this->actingAs($this->admin)->get(route('admin.settings.audit_logs.export', [
        'action' => 'update_banking',
    ]));

    $response->assertStatus(200);
    $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
    expect($response->headers->get('content-disposition'))->toContain('nhat-ky-quan-tri-mayhen-');

    $content = $response->streamedContent();
    expect(str_starts_with($content, "\xEF\xBB\xBF"))->toBeTrue();
    expect($content)->toContain('Cập nhật tài khoản thụ hưởng VietQR');
    expect($content)->toContain('Cập Nhật Ngân Hàng');
});

test('customer or staff cannot export admin audit logs csv', function () {
    $this->actingAs($this->customer)
        ->get(route('admin.settings.audit_logs.export'))
        ->assertRedirect(route('admin.login'));
});
