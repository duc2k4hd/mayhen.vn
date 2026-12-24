<?php

namespace Tests\Feature;

use App\Models\SystemBackup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AdminBackupManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $regularManager;

    protected User $customer;

    /** @var list<string> */
    private array $existingBackupFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->existingBackupFiles = File::glob(storage_path('app/backups/mayhen_db_*'));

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

    protected function tearDown(): void
    {
        // Chỉ xoá tệp do test này tạo ra, không đụng tới bản sao lưu thật đã có sẵn.
        File::delete(array_diff(File::glob(storage_path('app/backups/mayhen_db_*')), $this->existingBackupFiles));

        parent::tearDown();
    }

    public function test_guest_cannot_access_backups(): void
    {
        $response = $this->get(route('admin.settings.backups.index'));
        $response->assertRedirect(route('admin.login'));
    }

    public function test_customer_cannot_access_backups(): void
    {
        $response = $this->actingAs($this->customer)->get(route('admin.settings.backups.index'));
        $response->assertRedirect(route('admin.login'));
    }

    public function test_regular_manager_is_forbidden_by_super_admin(): void
    {
        $response = $this->actingAs($this->regularManager)->get(route('admin.settings.backups.index'));
        $response->assertRedirect(route('admin.dashboard'));
        $response->assertSessionHas('error');

        $jsonResponse = $this->actingAs($this->regularManager)->getJson(route('admin.settings.backups.index'));
        $jsonResponse->assertStatus(403);
    }

    public function test_super_admin_can_access_backups_dashboard(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.settings.backups.index'));

        $response->assertStatus(200);
        $response->assertSee('Disaster Recovery Vault');
        $response->assertSee('Tổng Số Bản Sao Lưu');
        $response->assertSee('Tỷ Lệ Xác Minh Phục Hồi (OPS-01)');
    }

    public function test_create_instant_backup_generates_file_and_database_record(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(
            route('admin.settings.backups.create'),
            ['note' => 'Bản sao lưu kiểm thử tự động']
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('system_backups', [
            'note' => 'Bản sao lưu kiểm thử tự động',
            'type' => 'database',
            'status' => 'completed',
            'created_by' => $this->superAdmin->id,
        ]);

        $backup = SystemBackup::latest('id')->first();
        $this->assertNotNull($backup);
        $this->assertNotNull($backup->sha256_checksum);

        $filePath = storage_path('app/'.$backup->file_path);
        $this->assertTrue(File::exists($filePath));
        $this->assertGreaterThan(0, File::size($filePath));
    }

    public function test_restore_verification_ops_01_success(): void
    {
        // 1. Tạo backup thật
        $this->actingAs($this->superAdmin)->post(route('admin.settings.backups.create'));
        $backup = SystemBackup::latest('id')->first();

        // 2. Chạy kiểm thử phục hồi độc lập (OPS-01)
        $response = $this->actingAs($this->superAdmin)->post(
            route('admin.settings.backups.verify', ['id' => $backup->id])
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $backup->refresh();
        $this->assertTrue($backup->isVerified());
        $this->assertNotNull($backup->verified_at);
        $this->assertStringContainsString('OPS-01 Verification', $backup->verification_log);
        $this->assertStringContainsString('KIỂM THỬ KHÔI PHỤC THÀNH CÔNG 100%', $backup->verification_log);
    }

    public function test_restore_verification_fails_if_checksum_mismatched(): void
    {
        // 1. Tạo backup
        $this->actingAs($this->superAdmin)->post(route('admin.settings.backups.create'));
        $backup = SystemBackup::latest('id')->first();

        // 2. Sửa file thật để làm sai lệch checksum
        $filePath = storage_path('app/'.$backup->file_path);
        File::append($filePath, 'corrupted_payload');

        // 3. Chạy test restore verification
        $response = $this->actingAs($this->superAdmin)->post(
            route('admin.settings.backups.verify', ['id' => $backup->id])
        );

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    public function test_download_backup_returns_binary_stream(): void
    {
        // 1. Tạo backup
        $this->actingAs($this->superAdmin)->post(route('admin.settings.backups.create'));
        $backup = SystemBackup::latest('id')->first();

        // 2. Tải về file
        $response = $this->actingAs($this->superAdmin)->get(
            route('admin.settings.backups.download', ['id' => $backup->id])
        );

        $response->assertStatus(200);
        $response->assertHeader('content-disposition', 'attachment; filename='.$backup->filename);
    }

    public function test_destroy_backup_removes_file_and_record(): void
    {
        // 1. Tạo backup
        $this->actingAs($this->superAdmin)->post(route('admin.settings.backups.create'));
        $backup = SystemBackup::latest('id')->first();
        $filePath = storage_path('app/'.$backup->file_path);

        $this->assertTrue(File::exists($filePath));

        // 2. Xóa backup
        $response = $this->actingAs($this->superAdmin)->delete(
            route('admin.settings.backups.destroy', ['id' => $backup->id])
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('system_backups', ['id' => $backup->id]);
        $this->assertFalse(File::exists($filePath));
    }

    public function test_clean_old_backups_keeps_specified_number(): void
    {
        // Tạo 5 bản backup
        for ($i = 1; $i <= 5; $i++) {
            $this->actingAs($this->superAdmin)->post(
                route('admin.settings.backups.create'),
                ['note' => "Backup #{$i}"]
            );
        }

        $this->assertEquals(5, SystemBackup::count());

        // Dọn dẹp chỉ giữ 2 bản gần nhất
        $response = $this->actingAs($this->superAdmin)->post(
            route('admin.settings.backups.clean_old'),
            ['keep_count' => 2]
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertEquals(2, SystemBackup::count());
    }
}
