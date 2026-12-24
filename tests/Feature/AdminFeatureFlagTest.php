<?php

namespace Tests\Feature;

use App\Models\SystemFeatureFlag;
use App\Models\User;
use App\Services\FeatureFlagService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminFeatureFlagTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $regularManager;

    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->regularManager = User::factory()->create([
            'role' => 'manager',
        ]);

        $this->customer = User::factory()->create([
            'role' => 'customer',
        ]);
    }

    public function test_super_admin_can_view_feature_flags_cockpit_and_metrics(): void
    {
        SystemFeatureFlag::create([
            'key' => 'test_feature_one',
            'name' => 'Tính năng thử nghiệm 1',
            'category' => 'ai',
            'is_enabled' => true,
            'rollout_percentage' => 100,
        ]);

        SystemFeatureFlag::create([
            'key' => 'test_feature_beta',
            'name' => 'Tính năng thử nghiệm Beta',
            'category' => 'commerce',
            'is_enabled' => true,
            'rollout_percentage' => 30,
        ]);

        SystemFeatureFlag::create([
            'key' => 'test_feature_kill',
            'name' => 'Tính năng bị ngắt khẩn cấp',
            'category' => 'safety',
            'is_enabled' => true,
            'rollout_percentage' => 100,
            'kill_switch_active' => true,
            'kill_switch_reason' => 'Phát sinh lỗi tràn bộ nhớ',
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.settings.flags.index'));

        $response->assertStatus(200);
        $response->assertSee('Trung Tâm Kiểm Soát Phát Hành Tính Năng');
        $response->assertSee('test_feature_one');
        $response->assertSee('test_feature_beta');
        $response->assertSee('test_feature_kill');
        $response->assertSee('Phát sinh lỗi tràn bộ nhớ');
    }

    public function test_unauthorized_user_cannot_access_feature_flags_cockpit(): void
    {
        // Khách vãng lai bị chuyển hướng về login
        $guestResponse = $this->get(route('admin.settings.flags.index'));
        $guestResponse->assertRedirect(route('admin.login'));

        // Manager thông thường không có quyền admin.super bị chặn
        $managerResponse = $this->actingAs($this->regularManager)->get(route('admin.settings.flags.index'));
        $managerResponse->assertRedirect(route('admin.dashboard'));
        $managerResponse->assertSessionHas('error');
    }

    public function test_super_admin_can_create_new_feature_flag(): void
    {
        $payload = [
            'key' => 'smart_music_recommendation',
            'name' => 'Gợi ý nhạc nền AI cho album cưới',
            'description' => 'Tự động phân tích tâm trạng ảnh cưới để đề xuất bài nhạc hòa tấu phù hợp',
            'category' => 'ai',
            'is_enabled' => '1',
            'rollout_percentage' => 50,
            'target_roles' => ['admin', 'partner_studio'],
        ];

        $response = $this->actingAs($this->superAdmin)
            ->post(route('admin.settings.flags.store'), $payload);

        $response->assertRedirect(route('admin.settings.flags.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('system_feature_flags', [
            'key' => 'smart_music_recommendation',
            'name' => 'Gợi ý nhạc nền AI cho album cưới',
            'category' => 'ai',
            'is_enabled' => true,
            'rollout_percentage' => 50,
            'last_toggled_by' => $this->superAdmin->id,
        ]);
    }

    public function test_cannot_create_feature_flag_with_duplicate_key(): void
    {
        SystemFeatureFlag::create([
            'key' => 'existing_key',
            'name' => 'Cờ đã có sẵn',
            'category' => 'core',
            'is_enabled' => true,
            'rollout_percentage' => 100,
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->post(route('admin.settings.flags.store'), [
                'key' => 'existing_key',
                'name' => 'Tạo trùng mã cờ',
                'category' => 'core',
                'rollout_percentage' => 100,
            ]);

        $response->assertSessionHasErrors('key');
    }

    public function test_super_admin_can_toggle_feature_flag_state(): void
    {
        $flag = SystemFeatureFlag::create([
            'key' => 'toggle_test_flag',
            'name' => 'Cờ test toggle',
            'category' => 'collaboration',
            'is_enabled' => true,
            'rollout_percentage' => 100,
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->post(route('admin.settings.flags.toggle', 'toggle_test_flag'));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $flag->refresh();
        $this->assertFalse($flag->is_enabled);
        $this->assertEquals($this->superAdmin->id, $flag->last_toggled_by);

        // Toggle lại lần nữa sang bật
        $this->actingAs($this->superAdmin)
            ->post(route('admin.settings.flags.toggle', 'toggle_test_flag'));

        $flag->refresh();
        $this->assertTrue($flag->is_enabled);
    }

    public function test_super_admin_can_update_rollout_percentage_and_target_roles(): void
    {
        $flag = SystemFeatureFlag::create([
            'key' => 'rollout_test_flag',
            'name' => 'Cờ test rollout',
            'category' => 'commerce',
            'is_enabled' => true,
            'rollout_percentage' => 20,
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->put(route('admin.settings.flags.rollout', 'rollout_test_flag'), [
                'rollout_percentage' => 75,
                'target_roles' => ['partner_studio', 'couple'],
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $flag->refresh();
        $this->assertEquals(75, $flag->rollout_percentage);
        $this->assertEquals(['partner_studio', 'couple'], $flag->target_roles);
        $this->assertEquals($this->superAdmin->id, $flag->last_toggled_by);
    }

    public function test_super_admin_can_activate_kill_switch_with_reason(): void
    {
        $flag = SystemFeatureFlag::create([
            'key' => 'sepay_qr_gateway',
            'name' => 'Cổng thanh toán SePay QR',
            'category' => 'commerce',
            'is_enabled' => true,
            'rollout_percentage' => 100,
            'kill_switch_active' => false,
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->post(route('admin.settings.flags.kill_switch', 'sepay_qr_gateway'), [
                'kill_switch_reason' => 'Đối tác ngân hàng bảo trì hệ thống cổng VietQR đột xuất',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('warning');

        $flag->refresh();
        $this->assertTrue($flag->kill_switch_active);
        $this->assertEquals('Đối tác ngân hàng bảo trì hệ thống cổng VietQR đột xuất', $flag->kill_switch_reason);
        $this->assertEquals($this->superAdmin->id, $flag->last_toggled_by);
    }

    public function test_super_admin_can_deactivate_kill_switch(): void
    {
        $flag = SystemFeatureFlag::create([
            'key' => 'active_kill_flag',
            'name' => 'Cờ đang bị khóa',
            'category' => 'safety',
            'is_enabled' => true,
            'rollout_percentage' => 100,
            'kill_switch_active' => true,
            'kill_switch_reason' => 'Đang xử lý sự cố',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->post(route('admin.settings.flags.kill_switch', 'active_kill_flag'));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $flag->refresh();
        $this->assertFalse($flag->kill_switch_active);
        $this->assertNull($flag->kill_switch_reason);
    }

    public function test_feature_flag_service_is_enabled_respects_kill_switch_and_rollout(): void
    {
        $service = app(FeatureFlagService::class);

        // Trường hợp 1: Cờ bật 100%
        SystemFeatureFlag::create([
            'key' => 'always_on',
            'name' => 'Always On Feature',
            'category' => 'core',
            'is_enabled' => true,
            'rollout_percentage' => 100,
            'kill_switch_active' => false,
        ]);
        $this->assertTrue($service->isEnabled('always_on', $this->customer));

        // Trường hợp 2: Cờ bật 100% nhưng BỊ DÍNH KILL SWITCH -> Bắt buộc trả về FALSE
        SystemFeatureFlag::create([
            'key' => 'killed_feature',
            'name' => 'Killed Feature',
            'category' => 'core',
            'is_enabled' => true,
            'rollout_percentage' => 100,
            'kill_switch_active' => true,
            'kill_switch_reason' => 'Khẩn cấp',
        ]);
        $this->assertFalse($service->isEnabled('killed_feature', $this->customer));

        // Trường hợp 3: Cờ bị tắt toàn cục
        SystemFeatureFlag::create([
            'key' => 'disabled_feature',
            'name' => 'Disabled Feature',
            'category' => 'core',
            'is_enabled' => false,
            'rollout_percentage' => 100,
            'kill_switch_active' => false,
        ]);
        $this->assertFalse($service->isEnabled('disabled_feature', $this->customer));

        // Trường hợp 4: Cờ không tồn tại -> Trả về FALSE
        $this->assertFalse($service->isEnabled('non_existent_key', $this->customer));
    }

    public function test_feature_flag_consistent_hashing_provides_deterministic_result(): void
    {
        $service = app(FeatureFlagService::class);

        SystemFeatureFlag::create([
            'key' => 'ab_test_editor',
            'name' => 'A/B Test Editor Studio V3',
            'category' => 'collaboration',
            'is_enabled' => true,
            'rollout_percentage' => 50,
            'kill_switch_active' => false,
        ]);

        // Cùng 1 user gọi 10 lần liên tiếp phải cho ra cùng 1 kết quả nhất quán
        $firstResult = $service->isEnabled('ab_test_editor', $this->customer);

        for ($i = 0; $i < 9; $i++) {
            $this->assertSame($firstResult, $service->isEnabled('ab_test_editor', $this->customer));
        }
    }

    public function test_cannot_delete_core_category_feature_flag(): void
    {
        SystemFeatureFlag::create([
            'key' => 'core_essential_flag',
            'name' => 'Tính năng cốt lõi không thể xóa',
            'category' => 'core',
            'is_enabled' => true,
            'rollout_percentage' => 100,
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->delete(route('admin.settings.flags.destroy', 'core_essential_flag'));

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('system_feature_flags', [
            'key' => 'core_essential_flag',
        ]);
    }

    public function test_super_admin_can_delete_non_core_feature_flag(): void
    {
        SystemFeatureFlag::create([
            'key' => 'temporary_beta_test',
            'name' => 'Tính năng thử nghiệm ngắn hạn',
            'category' => 'ai',
            'is_enabled' => false,
            'rollout_percentage' => 0,
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->delete(route('admin.settings.flags.destroy', 'temporary_beta_test'));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('system_feature_flags', [
            'key' => 'temporary_beta_test',
        ]);
    }
}
