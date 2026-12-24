<?php

use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createSuperAdminNotificationUser(): User
{
    return User::factory()->create([
        'role' => 'admin',
    ]);
}

function createCustomerNotificationUser(): User
{
    return User::factory()->create([
        'role' => 'customer',
    ]);
}

test('khách vãng lai chưa đăng nhập bị redirect về trang đăng nhập admin', function () {
    $response = $this->get(route('admin.settings.notifications.index'));

    $response->assertRedirect(route('admin.login'));
});

test('tài khoản customer thông thường không có quyền truy cập cấu hình cổng tin nhắn', function () {
    $customer = createCustomerNotificationUser();

    $response = $this->actingAs($customer)->get(route('admin.settings.notifications.index'));

    $response->assertRedirect(route('admin.login'));
});

test('super admin truy cập thành công màn hình cấu hình cổng tin nhắn và thấy các thẻ kpi', function () {
    $admin = createSuperAdminNotificationUser();

    $response = $this->actingAs($admin)->get(route('admin.settings.notifications.index'));

    $response->assertOk();
    $response->assertSee('Trung Tâm Cấu Hình Cổng Tin Nhắn Zalo ZNS và SMS');
    $response->assertSee('Zalo Notification Service (ZNS)');
    $response->assertSee('SMS Brandname Viễn Thông');
    $response->assertSee('Phòng Thử Nghiệm');
});

test('super admin cập nhật cấu hình cổng zalo zns thành công', function () {
    $admin = createSuperAdminNotificationUser();

    $payload = [
        'zalo_enabled' => '1',
        'zalo_env' => 'production',
        'zalo_app_id' => '998877665544',
        'zalo_secret_key' => 'new_secret_live_key_zalo_2026',
        'zalo_oa_id' => '112233445566',
        'zalo_access_token' => 'access_token_super_valid',
        'zalo_refresh_token' => 'refresh_token_super_valid',
        'zalo_default_template_id' => '555666',
        'zalo_otp_template_id' => '777888',
    ];

    $response = $this->actingAs($admin)
        ->put(route('admin.settings.notifications.update', ['gateway' => 'zalo']), $payload);

    $response->assertRedirect(route('admin.settings.notifications.index', ['tab' => 'zalo']));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('platform_settings', [
        'group' => PlatformSetting::GROUP_NOTIFICATIONS,
        'key' => 'zalo_app_id',
        'value' => '998877665544',
    ]);

    $this->assertDatabaseHas('platform_settings', [
        'group' => PlatformSetting::GROUP_NOTIFICATIONS,
        'key' => 'zalo_env',
        'value' => 'production',
    ]);
});

test('khi cập nhật với chuỗi masked secret thì giữ nguyên giá trị bí mật cũ trong database', function () {
    $admin = createSuperAdminNotificationUser();

    // Tạo sẵn một key secret cũ
    PlatformSetting::create([
        'group' => PlatformSetting::GROUP_NOTIFICATIONS,
        'key' => 'zalo_secret_key',
        'value' => 'ORIGINAL_VERY_SECRET_KEY_123',
        'is_secret' => true,
        'label' => 'Secret Key',
        'version' => 1,
    ]);

    $payload = [
        'zalo_enabled' => '1',
        'zalo_env' => 'sandbox',
        'zalo_app_id' => '1234567890',
        'zalo_secret_key' => PlatformSetting::MASKED_SECRET, // Giữ nguyên chuỗi chấm tròn
        'zalo_oa_id' => '123456',
        'zalo_access_token' => PlatformSetting::MASKED_SECRET,
        'zalo_refresh_token' => PlatformSetting::MASKED_SECRET,
        'zalo_default_template_id' => '111',
        'zalo_otp_template_id' => '222',
    ];

    $this->actingAs($admin)
        ->put(route('admin.settings.notifications.update', ['gateway' => 'zalo']), $payload);

    $this->assertDatabaseHas('platform_settings', [
        'group' => PlatformSetting::GROUP_NOTIFICATIONS,
        'key' => 'zalo_secret_key',
        'value' => 'ORIGINAL_VERY_SECRET_KEY_123', // Không bị đè thành MASKED_SECRET
    ]);
});

test('super admin cập nhật cấu hình cổng sms brandname thành công', function () {
    $admin = createSuperAdminNotificationUser();

    $payload = [
        'sms_enabled' => '1',
        'sms_provider' => 'esms',
        'sms_brandname' => 'MAYHEN_VIP',
        'sms_api_key' => 'ESMS_API_KEY_VIP',
        'sms_secret_key' => 'ESMS_SEC_KEY_VIP',
        'sms_type' => 'cskh_brandname',
        'sms_cost_per_message' => '700',
    ];

    $response = $this->actingAs($admin)
        ->put(route('admin.settings.notifications.update', ['gateway' => 'sms']), $payload);

    $response->assertRedirect(route('admin.settings.notifications.index', ['tab' => 'sms']));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('platform_settings', [
        'group' => PlatformSetting::GROUP_NOTIFICATIONS,
        'key' => 'sms_brandname',
        'value' => 'MAYHEN_VIP',
    ]);
});

test('super admin có thể ping kiểm tra kết nối cổng zalo zns', function () {
    $admin = createSuperAdminNotificationUser();

    $response = $this->actingAs($admin)
        ->postJson(route('admin.settings.notifications.ping', ['gateway' => 'zalo_zns']));

    $response->assertOk();
    $response->assertJson([
        'success' => true,
    ]);
    $this->assertArrayHasKey('latency_ms', $response->json());
});

test('super admin có thể ping kiểm tra kết nối cổng sms brandname', function () {
    $admin = createSuperAdminNotificationUser();

    $response = $this->actingAs($admin)
        ->postJson(route('admin.settings.notifications.ping', ['gateway' => 'sms_brandname']));

    $response->assertOk();
    $response->assertJson([
        'success' => true,
    ]);
    $this->assertArrayHasKey('latency_ms', $response->json());
});

test('super admin gửi tin thử nghiệm thành công và số điện thoại được che pii an toàn', function () {
    $admin = createSuperAdminNotificationUser();

    $payload = [
        'channel' => 'zalo_zns',
        'recipient' => '0988776655',
        'template_type' => 'wedding_invite',
    ];

    $response = $this->actingAs($admin)
        ->post(route('admin.settings.notifications.send_test'), $payload);

    $response->assertRedirect(route('admin.settings.notifications.index', ['tab' => 'sandbox']));
    $response->assertSessionHas('success');

    // Kiểm tra bản ghi log đã được lưu và PII đã được che
    $this->assertDatabaseHas('notification_gateway_test_logs', [
        'channel' => 'zalo_zns',
        'recipient' => '098***6655', // Đã che PII
        'template_code' => 'wedding_invite',
    ]);
});

test('gửi tin thử nghiệm thất bại và báo lỗi khi số điện thoại không hợp lệ', function () {
    $admin = createSuperAdminNotificationUser();

    $payload = [
        'channel' => 'sms_brandname',
        'recipient' => '123', // Quá ngắn
        'template_type' => 'wedding_invite',
    ];

    $response = $this->actingAs($admin)
        ->post(route('admin.settings.notifications.send_test'), $payload);

    $response->assertSessionHasErrors(['recipient']);
});
