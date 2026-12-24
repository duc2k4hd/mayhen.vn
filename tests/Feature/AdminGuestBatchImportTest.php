<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\ImportBatch;
use App\Models\User;
use App\Models\Wedding;
use App\Services\GuestBatchImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminGuestBatchImportTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $customer;

    protected Wedding $wedding;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $this->wedding = Wedding::create([
            'user_id' => $this->customer->id,
            'groom_name' => 'Nguyễn Văn Nam',
            'bride_name' => 'Trần Thị Mai',
            'wedding_date' => now()->addDays(45),
        ]);
    }

    public function test_admin_can_view_import_wizard_step_one(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.guests.import.index', ['wedding_id' => $this->wedding->id]));

        $response->assertStatus(200);
        $response->assertSee('Quy Trình Nhập Khách Mời 4 Bước');
        $response->assertSee('Nguyễn Văn Nam &amp; Trần Thị Mai', false);
    }

    public function test_unauthorized_user_cannot_access_import_wizard(): void
    {
        $guestResponse = $this->get(route('admin.guests.import.index'));
        $guestResponse->assertRedirect(route('admin.login'));

        $customerResponse = $this->actingAs($this->customer)->get(route('admin.guests.import.index'));
        $customerResponse->assertRedirect(route('admin.login'));
    }

    public function test_upload_csv_creates_import_batch_and_auto_suggests_mapping(): void
    {
        $csvContent = "Họ và Tên,Số Điện Thoại,Danh Xưng,Nhóm,Số Lượng\n"
            ."Nguyễn Hoàng Long,0912345678,Anh,Bạn Chú Rể,2\n"
            ."Lê Thị Bích,0987654321,Chị,Đồng Nghiệp,1\n";

        $file = UploadedFile::fake()->createWithContent('danh_sach_khach.csv', $csvContent);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.guests.import.upload'), [
                'wedding_id' => $this->wedding->id,
                'file' => $file,
            ]);

        $batch = ImportBatch::first();
        $this->assertNotNull($batch);
        $this->assertEquals(2, $batch->total_rows);
        $this->assertEquals('uploaded', $batch->status);

        $response->assertRedirect(route('admin.guests.import.mapping', $batch->batch_id));

        // Kiểm tra auto-suggest mapping
        $mapping = $batch->column_mapping;
        $this->assertEquals('name', $mapping['Họ và Tên']);
        $this->assertEquals('phone', $mapping['Số Điện Thoại']);
        $this->assertEquals('salutation', $mapping['Danh Xưng']);
        $this->assertEquals('group_name', $mapping['Nhóm']);
        $this->assertEquals('expected_attendees', $mapping['Số Lượng']);
    }

    public function test_gue_01_format_vietnamese_phone_preserves_and_restores_leading_zero(): void
    {
        $service = app(GuestBatchImportService::class);

        // Trường hợp 1: Số mất số 0 đầu từ Excel chỉ còn 9 chữ số
        $this->assertEquals('0912345678', $service->formatVietnamesePhoneNumber('912345678'));

        // Trường hợp 2: Số bắt đầu bằng +84
        $this->assertEquals('0987654321', $service->formatVietnamesePhoneNumber('+84987654321'));

        // Trường hợp 3: Số bắt đầu bằng 84 không có dấu +
        $this->assertEquals('0987654321', $service->formatVietnamesePhoneNumber('84987654321'));

        // Trường hợp 4: Số có khoảng trắng hoặc dấu gạch ngang
        $this->assertEquals('0912345678', $service->formatVietnamesePhoneNumber('0912-345-678'));
        $this->assertEquals('0912345678', $service->formatVietnamesePhoneNumber('0912 345 678'));

        // Trường hợp 5: Rỗng
        $this->assertNull($service->formatVietnamesePhoneNumber(''));
        $this->assertNull($service->formatVietnamesePhoneNumber(null));
    }

    public function test_dry_run_validation_identifies_valid_duplicate_and_invalid_rows(): void
    {
        // Tạo sẵn 1 khách trong DB để kiểm tra duplicate
        Guest::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Khách Đã Có Sẵn',
            'phone' => '0901234567',
            'guest_token' => 'token_existing_test',
        ]);

        $batch = ImportBatch::create([
            'batch_id' => 'batch-test-dry-run',
            'wedding_id' => $this->wedding->id,
            'file_name' => 'test.csv',
            'status' => 'uploaded',
            'raw_preview_data' => [
                ['Ten' => 'Nguyễn Văn Hợp Lệ', 'SDT' => '912345678'], // Hợp lệ (GUE-01 tự thêm 0)
                ['Ten' => 'Khách Đã Có Sẵn', 'SDT' => '0901234567'], // Trùng với DB
                ['Ten' => '', 'SDT' => '0933333333'], // Lỗi thiếu tên
            ],
        ]);

        $service = app(GuestBatchImportService::class);
        $result = $service->previewAndValidate($batch, [
            'Ten' => 'name',
            'SDT' => 'phone',
        ], 'skip');

        $this->assertEquals(3, $result['summary']['total']);
        $this->assertEquals(1, $result['summary']['valid']);
        $this->assertEquals(1, $result['summary']['duplicate']);
        $this->assertEquals(1, $result['summary']['invalid']);

        // Xác nhận số điện thoại hợp lệ đã được thêm số 0
        $this->assertEquals('0912345678', $result['preview_rows'][0]['data']['phone']);
    }

    public function test_execute_import_creates_guests_with_secure_random_tokens(): void
    {
        $batch = ImportBatch::create([
            'batch_id' => 'batch-test-execute',
            'wedding_id' => $this->wedding->id,
            'file_name' => 'guests_list.csv',
            'status' => 'mapped',
            'column_mapping' => ['Ten' => 'name', 'Phone' => 'phone', 'Nhom' => 'group_name'],
            'duplicate_mode' => 'skip',
            'raw_preview_data' => [
                ['Ten' => 'Đặng Thu Thảo', 'Phone' => '0944556677', 'Nhom' => 'Bạn Cô Dâu'],
                ['Ten' => 'Trần Quang Vinh', 'Phone' => '0911223344', 'Nhom' => 'Đồng Nghiệp'],
            ],
        ]);

        $service = app(GuestBatchImportService::class);
        $result = $service->executeImport($batch);

        $this->assertEquals(2, $result['imported']);
        $this->assertEquals(0, $result['failed']);
        $this->assertEquals('completed', $batch->fresh()->status);

        $this->assertDatabaseHas('guests', [
            'wedding_id' => $this->wedding->id,
            'name' => 'Đặng Thu Thảo',
            'phone' => '0944556677',
            'group_name' => 'Bạn Cô Dâu',
        ]);

        $guest = Guest::where('name', 'Đặng Thu Thảo')->first();
        $this->assertNotNull($guest->guest_token);
        $this->assertEquals(32, strlen($guest->guest_token));
    }

    public function test_gue_02_idempotent_retry_does_not_create_duplicates(): void
    {
        $batch = ImportBatch::create([
            'batch_id' => 'batch-test-retry',
            'wedding_id' => $this->wedding->id,
            'file_name' => 'retry_test.csv',
            'status' => 'mapped',
            'column_mapping' => ['Name' => 'name', 'Tel' => 'phone'],
            'duplicate_mode' => 'skip',
            'raw_preview_data' => [
                ['Name' => 'Hoàng Gia Bảo', 'Tel' => '0988776655'],
            ],
        ]);

        $service = app(GuestBatchImportService::class);

        // Lần chạy 1
        $res1 = $service->executeImport($batch);
        $this->assertEquals(1, $res1['imported']);
        $this->assertEquals(1, Guest::where('name', 'Hoàng Gia Bảo')->count());

        // Lần chạy 2 (Bấm Retry trên cùng batch) -> Phải BỎ QUA, không tạo thêm
        $res2 = $service->executeImport($batch);
        $this->assertEquals(0, $res2['imported']);
        $this->assertEquals(1, $res2['skipped']);
        $this->assertEquals(1, Guest::where('name', 'Hoàng Gia Bảo')->count());
    }

    public function test_duplicate_mode_update_modifies_existing_guest(): void
    {
        Guest::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Vũ Đình Trọng',
            'phone' => '0933221100',
            'group_name' => 'Khách Chung',
            'guest_token' => 'token_vu_dinh_trong',
        ]);

        $batch = ImportBatch::create([
            'batch_id' => 'batch-test-update-mode',
            'wedding_id' => $this->wedding->id,
            'file_name' => 'update.csv',
            'status' => 'mapped',
            'column_mapping' => ['Name' => 'name', 'Phone' => 'phone', 'Group' => 'group_name', 'Ban' => 'table_name'],
            'duplicate_mode' => 'update',
            'raw_preview_data' => [
                ['Name' => 'Vũ Đình Trọng', 'Phone' => '0933221100', 'Group' => 'Họ Hàng Nhà Trai', 'Ban' => 'Bàn VIP 01'],
            ],
        ]);

        $service = app(GuestBatchImportService::class);
        $result = $service->executeImport($batch);

        $this->assertEquals(0, $result['imported']);
        $this->assertEquals(1, $result['updated']);

        $guest = Guest::where('name', 'Vũ Đình Trọng')->first();
        $this->assertEquals('Họ Hàng Nhà Trai', $guest->group_name);
        $this->assertEquals('Bàn VIP 01', $guest->table_name);
    }

    public function test_admin_can_export_failed_rows_csv_with_utf8_bom(): void
    {
        $batch = ImportBatch::create([
            'batch_id' => 'batch-test-export-failed',
            'wedding_id' => $this->wedding->id,
            'file_name' => 'errors.csv',
            'status' => 'partial_failed',
            'error_summary' => [
                ['row' => 2, 'name' => '', 'phone' => '0912345678', 'reason' => 'Thiếu họ tên khách mời.'],
                ['row' => 5, 'name' => 'Lê Lỗi', 'phone' => '0988', 'reason' => 'Trùng lặp với dòng khác.'],
            ],
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.guests.import.export_failed', $batch->batch_id));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $content = $response->getContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Thiếu họ tên khách mời.', $content);
        $this->assertStringContainsString('Lê Lỗi', $content);
    }

    public function test_cannot_upload_invalid_file_extension(): void
    {
        $file = UploadedFile::fake()->create('hacker.exe', 100);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.guests.import.upload'), [
                'wedding_id' => $this->wedding->id,
                'file' => $file,
            ]);

        $response->assertSessionHasErrors('file');
    }
}
