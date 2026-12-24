<?php

namespace Tests\Feature;

use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\AdminRbacService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRbacTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $staffUser;

    protected User $regularUser;

    protected AdminRbacService $rbacService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rbacService = app(AdminRbacService::class);

        $this->superAdmin = User::factory()->create([
            'name' => 'Nguyễn Đình Trọng',
            'email' => 'admin@mayhen.vn',
            'role' => 'admin',
            'is_locked' => false,
        ]);

        $this->staffUser = User::factory()->create([
            'name' => 'Trần Thị Mai',
            'email' => 'mai.tran@mayhen.vn',
            'phone' => '0912345678',
            'role' => 'staff',
            'is_locked' => false,
        ]);

        $this->regularUser = User::factory()->create([
            'name' => 'Khách Hàng Thường',
            'email' => 'user@example.com',
            'role' => 'user',
            'is_locked' => false,
        ]);
    }

    public function test_admin_can_view_rbac_index_page(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.rbac.index'));

        $response->assertOk();
        $response->assertViewIs('admin.pages.rbac.index');
        $response->assertSee('Ma Trận Phân Quyền &amp; Bàn Giao Vai Trò Vận Hành', false);
        $response->assertSee('Trần Thị Mai');
        $response->assertSee('Thêm Nhân Sự Mới');
        $response->assertSee('Ma Trận Phân Quyền RBAC');
    }

    public function test_unauthorized_user_cannot_access_rbac_center(): void
    {
        // Khách vãng lai
        $guestResponse = $this->get(route('admin.rbac.index'));
        $guestResponse->assertRedirect(route('admin.login'));

        // Người dùng thường không có quyền admin
        $userResponse = $this->actingAs($this->regularUser)->get(route('admin.rbac.index'));
        $userResponse->assertRedirect(route('admin.login'));
        $userResponse->assertSessionHasErrors('email');

        // Gửi qua JSON trả về 403 Forbidden
        $jsonResponse = $this->actingAs($this->regularUser)->getJson(route('admin.rbac.index'));
        $jsonResponse->assertForbidden();
    }

    public function test_admin_can_filter_staff_members_by_role_and_keyword(): void
    {
        $designer = User::factory()->create([
            'name' => 'Phạm Thiết Kế',
            'email' => 'designer@mayhen.vn',
            'role' => 'designer',
        ]);

        // Lọc theo vai trò 'designer'
        $response = $this->actingAs($this->superAdmin)->get(route('admin.rbac.index', [
            'role' => 'designer',
        ]));
        $response->assertOk();
        $response->assertSee('Phạm Thiết Kế');
        $response->assertDontSee('Trần Thị Mai');

        // Lọc theo từ khóa
        $searchResponse = $this->actingAs($this->superAdmin)->get(route('admin.rbac.index', [
            'q' => '0912345678',
        ]));
        $searchResponse->assertOk();
        $searchResponse->assertSee('Trần Thị Mai');
        $searchResponse->assertDontSee('Phạm Thiết Kế');
    }

    public function test_super_admin_can_create_new_staff_member(): void
    {
        $payload = [
            'name' => 'Lê Văn Tài Chính',
            'email' => 'finance@mayhen.vn',
            'phone' => '0988776655',
            'password' => 'SecurePass123!@#',
            'role' => 'finance',
        ];

        $response = $this->actingAs($this->superAdmin)->post(route('admin.rbac.store_staff'), $payload);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'email' => 'finance@mayhen.vn',
            'role' => 'finance',
            'is_locked' => false,
        ]);
    }

    public function test_super_admin_can_handover_staff_role(): void
    {
        $this->assertEquals('staff', $this->staffUser->role);

        $response = $this->actingAs($this->superAdmin)->post(route('admin.rbac.update_role', $this->staffUser->id), [
            'role' => 'manager',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertEquals('manager', $this->staffUser->fresh()->role);

        // Kiểm tra qua JSON API
        $jsonResponse = $this->actingAs($this->superAdmin)->postJson(route('admin.rbac.update_role', $this->staffUser->id), [
            'role' => 'support',
        ]);

        $jsonResponse->assertOk();
        $jsonResponse->assertJson([
            'success' => true,
            'new_role' => 'support',
        ]);
        $this->assertEquals('support', $this->staffUser->fresh()->role);
    }

    public function test_cannot_demote_the_only_active_super_admin(): void
    {
        // SuperAdmin là admin duy nhất
        $this->assertEquals(1, User::where('role', 'admin')->where('is_locked', false)->count());

        $response = $this->actingAs($this->superAdmin)->post(route('admin.rbac.update_role', $this->superAdmin->id), [
            'role' => 'staff',
        ]);

        $response->assertSessionHasErrors('role');
        $this->assertEquals('admin', $this->superAdmin->fresh()->role);
    }

    public function test_admin_can_toggle_staff_lock_status(): void
    {
        $this->assertFalse($this->staffUser->isLocked());

        // Khóa nhân sự
        $lockResponse = $this->actingAs($this->superAdmin)->post(route('admin.rbac.toggle_lock', $this->staffUser->id), [
            'reason' => 'Nghi ngờ vi phạm bảo mật',
        ]);
        $lockResponse->assertRedirect();
        $this->assertTrue($this->staffUser->fresh()->isLocked());
        $this->assertEquals('Nghi ngờ vi phạm bảo mật', $this->staffUser->fresh()->lock_reason);

        // Mở khóa qua JSON
        $unlockResponse = $this->actingAs($this->superAdmin)->postJson(route('admin.rbac.toggle_lock', $this->staffUser->id));
        $unlockResponse->assertOk();
        $unlockResponse->assertJson([
            'success' => true,
            'status' => 'unlocked',
        ]);
        $this->assertFalse($this->staffUser->fresh()->isLocked());
    }

    public function test_super_admin_can_update_and_persist_rbac_matrix(): void
    {
        $matrix = [
            'designer' => ['templates.view', 'templates.create'],
            'finance' => ['finance.view', 'finance.refund'],
            'support' => ['support.view', 'rsvp.view'],
            'staff' => ['guests.view'],
        ];

        $response = $this->actingAs($this->superAdmin)->post(route('admin.rbac.update_matrix'), [
            'matrix' => $matrix,
        ]);

        $response->assertRedirect(route('admin.rbac.index', ['tab' => 'matrix']));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('platform_settings', [
            'group' => PlatformSetting::GROUP_SECURITY,
            'key' => 'rbac_role_permissions_matrix',
        ]);

        $savedMatrix = $this->rbacService->getRoleMatrix();
        $this->assertEquals(['templates.view', 'templates.create'], $savedMatrix['designer']);
        $this->assertEquals(['guests.view'], $savedMatrix['staff']);
    }

    public function test_has_permission_evaluates_correctly_based_on_matrix_and_lock_status(): void
    {
        // 1. Super Admin luôn có mọi quyền
        $this->assertTrue($this->rbacService->hasPermission($this->superAdmin, 'templates.archive'));
        $this->assertTrue($this->rbacService->hasPermission($this->superAdmin, 'security.backup'));

        // 2. Staff chỉ có quyền được gán
        $this->assertTrue($this->rbacService->hasPermission($this->staffUser, 'guests.view'));
        $this->assertFalse($this->rbacService->hasPermission($this->staffUser, 'security.backup'));

        // 3. Khi tài khoản bị khóa -> Bị tước toàn bộ quyền
        $this->staffUser->update(['is_locked' => true]);
        $this->assertFalse($this->rbacService->hasPermission($this->staffUser->fresh(), 'guests.view'));
    }

    public function test_admin_can_export_staff_csv_with_utf8_bom(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.rbac.export'));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));
        $this->assertStringContainsString('attachment; filename="mayhen_staff_rbac_', $response->headers->get('content-disposition'));

        $content = $response->getContent();
        // Kiểm tra UTF-8 BOM
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Nguyễn Đình Trọng', $content);
        $this->assertStringContainsString('Trần Thị Mai', $content);
        $this->assertStringContainsString('admin@mayhen.vn', $content);
    }
}
