<?php

namespace Tests\Feature;

use App\Models\PlatformSetting;
use App\Models\PlatformSettingHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPlatformConfigurationTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $regularManager;

    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        // Trong hệ thống Mây Hẹn: role 'admin' là Super Admin có đầy đủ quyền canAccessAdminPanel & isSuperAdmin
        $this->superAdmin = User::factory()->create([
            'role' => 'admin',
        ]);

        // role 'manager' là Admin thông thường có canAccessAdminPanel nhưng không có quyền admin.super
        $this->regularManager = User::factory()->create([
            'role' => 'manager',
        ]);

        $this->customer = User::factory()->create([
            'role' => 'customer',
        ]);
    }

    public function test_guest_cannot_access_platform_settings(): void
    {
        $response = $this->get(route('admin.settings.platform'));
        $response->assertRedirect(route('admin.login'));
    }

    public function test_customer_cannot_access_platform_settings(): void
    {
        $response = $this->actingAs($this->customer)->get(route('admin.settings.platform'));
        $response->assertRedirect(route('admin.login'));
    }

    public function test_regular_manager_is_forbidden_by_super_admin_middleware(): void
    {
        $response = $this->actingAs($this->regularManager)->get(route('admin.settings.platform'));
        $response->assertRedirect(route('admin.dashboard'));
        $response->assertSessionHas('error');

        $jsonResponse = $this->actingAs($this->regularManager)->getJson(route('admin.settings.platform'));
        $jsonResponse->assertStatus(403);
    }

    public function test_super_admin_can_access_platform_settings_and_see_groups(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.settings.platform'));

        $response->assertStatus(200);
        $response->assertSee('Safe Cockpit');
        $response->assertSee('Danh Mục Cấu Hình');
        $response->assertSee('Thương Hiệu &amp; SEO', false);
    }

    public function test_secret_values_are_masked_in_settings_view(): void
    {
        PlatformSetting::create([
            'group' => PlatformSetting::GROUP_PAYMENT,
            'key' => 'sepay_api_token',
            'value' => 'my-super-secret-api-key-12345',
            'is_secret' => true,
            'label' => 'Mã API Token SePay',
            'version' => 1,
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.settings.platform', [
            'group' => PlatformSetting::GROUP_PAYMENT,
        ]));

        $response->assertStatus(200);
        $response->assertDontSee('my-super-secret-api-key-12345');
        $response->assertSee(PlatformSetting::MASKED_SECRET);
    }

    public function test_updating_settings_creates_history_record_and_updates_database(): void
    {
        $response = $this->actingAs($this->superAdmin)->put(
            route('admin.settings.platform.update', ['group' => PlatformSetting::GROUP_BRAND_SEO]),
            [
                'brand_name' => 'Mây Hẹn Atelier Cưới VIP',
                'tagline' => 'Thiệp Cưới Sang Trọng & Minimal',
            ]
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('platform_settings', [
            'group' => PlatformSetting::GROUP_BRAND_SEO,
            'key' => 'brand_name',
            'value' => 'Mây Hẹn Atelier Cưới VIP',
        ]);

        $this->assertDatabaseHas('platform_setting_histories', [
            'group' => PlatformSetting::GROUP_BRAND_SEO,
            'key' => 'brand_name',
            'new_value' => 'Mây Hẹn Atelier Cưới VIP',
            'changed_by' => $this->superAdmin->id,
        ]);
    }

    public function test_safe_protection_does_not_clear_secret_when_empty_or_masked_submitted(): void
    {
        // 1. Khởi tạo secret ban đầu
        PlatformSetting::create([
            'group' => PlatformSetting::GROUP_PAYMENT,
            'key' => 'sepay_api_token',
            'value' => 'original-sepay-secret-token',
            'is_secret' => true,
            'label' => 'Mã API Token SePay',
            'version' => 1,
        ]);

        // 2. Gửi form với chuỗi masked hoặc rỗng
        $response = $this->actingAs($this->superAdmin)->put(
            route('admin.settings.platform.update', ['group' => PlatformSetting::GROUP_PAYMENT]),
            [
                'sepay_api_token' => PlatformSetting::MASKED_SECRET,
                'bank_code' => 'VCB',
            ]
        );

        $response->assertRedirect();

        // 3. Khóa bí mật ban đầu vẫn được bảo toàn nguyên vẹn
        $setting = PlatformSetting::where('group', PlatformSetting::GROUP_PAYMENT)
            ->where('key', 'sepay_api_token')
            ->first();

        $this->assertNotNull($setting);
        $this->assertEquals('original-sepay-secret-token', $setting->value);
    }

    public function test_connection_diagnostics_returns_json_response_with_latency(): void
    {
        $response = $this->actingAs($this->superAdmin)->postJson(
            route('admin.settings.platform.test', ['service' => 'database'])
        );

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'service',
            'latency_ms',
            'message',
        ]);
        $response->assertJson([
            'success' => true,
            'service' => 'database',
        ]);
    }

    public function test_storage_connection_diagnostics_works(): void
    {
        $response = $this->actingAs($this->superAdmin)->postJson(
            route('admin.settings.platform.test', ['service' => 'storage'])
        );

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'service' => 'storage',
        ]);
    }

    public function test_rollback_restores_previous_setting_value(): void
    {
        // 1. Tạo setting ở phiên bản 2
        $setting = PlatformSetting::create([
            'group' => PlatformSetting::GROUP_BRAND_SEO,
            'key' => 'brand_name',
            'value' => 'Mây Hẹn Mới v2',
            'is_secret' => false,
            'label' => 'Tên Thương Hiệu',
            'version' => 2,
        ]);

        // 2. Tạo bản ghi lịch sử với giá trị cũ là 'Mây Hẹn Cũ v1'
        $history = PlatformSettingHistory::create([
            'group' => PlatformSetting::GROUP_BRAND_SEO,
            'key' => 'brand_name',
            'old_value' => 'Mây Hẹn Cũ v1',
            'new_value' => 'Mây Hẹn Mới v2',
            'diff_summary' => 'Nâng cấp tên website',
            'version' => 2,
            'changed_by' => $this->superAdmin->id,
        ]);

        // 3. Thực hiện hoàn tác (Rollback)
        $response = $this->actingAs($this->superAdmin)->post(
            route('admin.settings.platform.rollback', ['historyId' => $history->id])
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // 4. Giá trị trong cơ sở dữ liệu đã được phục hồi về 'Mây Hẹn Cũ v1'
        $this->assertEquals('Mây Hẹn Cũ v1', $setting->fresh()->value);
        $this->assertEquals(3, $setting->fresh()->version);
    }
}
