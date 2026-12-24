<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingTable;
use App\Services\SeatingCapacityGuardianService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSeatingPlanTest extends TestCase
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
            'groom_name' => 'Nguyễn Minh Quân',
            'bride_name' => 'Lê Phương Thảo',
            'wedding_date' => now()->addDays(30),
        ]);
    }

    public function test_admin_can_view_seating_plan_cockpit(): void
    {
        WeddingTable::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Bàn 01 Sảnh VIP',
            'shape' => 'round',
            'capacity' => 10,
            'zone' => 'Sảnh VIP',
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.guests.seating.index', ['wedding_id' => $this->wedding->id]));

        $response->assertStatus(200);
        $response->assertSee('Trung Tâm Điều Phối Sơ Đồ Bàn Tiệc &amp; Chỗ Ngồi', false);
        $response->assertSee('Bàn 01 Sảnh VIP');
        $response->assertSee('Sảnh VIP');
    }

    public function test_unauthorized_user_cannot_access_seating_plan(): void
    {
        $guestResponse = $this->get(route('admin.guests.seating.index'));
        $guestResponse->assertRedirect(route('admin.login'));

        $customerResponse = $this->actingAs($this->customer)->get(route('admin.guests.seating.index'));
        $customerResponse->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_create_new_wedding_table(): void
    {
        $payload = [
            'name' => 'Bàn VIP 02',
            'shape' => 'round',
            'capacity' => 12,
            'zone' => 'Sảnh Hoàng Gia',
            'notes' => 'Gần sân khấu chính',
        ];

        $response = $this->actingAs($this->admin)
            ->post(route('admin.guests.seating.tables.store', $this->wedding->id), $payload);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('wedding_tables', [
            'wedding_id' => $this->wedding->id,
            'name' => 'Bàn VIP 02',
            'capacity' => 12,
            'zone' => 'Sảnh Hoàng Gia',
        ]);
    }

    public function test_admin_can_update_wedding_table(): void
    {
        $table = WeddingTable::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Bàn Cũ',
            'capacity' => 10,
        ]);

        $response = $this->actingAs($this->admin)
            ->put(route('admin.guests.seating.tables.update', [$this->wedding->id, $table->id]), [
                'name' => 'Bàn Đã Đổi Tên',
                'capacity' => 15,
                'shape' => 'long',
                'zone' => 'Khu Vực Mới',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $table->refresh();
        $this->assertEquals('Bàn Đã Đổi Tên', $table->name);
        $this->assertEquals(15, $table->capacity);
        $this->assertEquals('long', $table->shape);
    }

    public function test_admin_can_delete_wedding_table_and_unassigns_guests(): void
    {
        $table = WeddingTable::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Bàn Sắp Xóa',
            'capacity' => 10,
        ]);

        $guest = Guest::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Khách Trong Bàn',
            'table_id' => $table->id,
            'table_name' => $table->name,
            'guest_token' => 'token_delete_test',
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.guests.seating.tables.destroy', [$this->wedding->id, $table->id]));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('wedding_tables', ['id' => $table->id]);

        $guest->refresh();
        $this->assertNull($guest->table_id);
        $this->assertNull($guest->table_name);
    }

    public function test_admin_can_assign_guests_to_table(): void
    {
        $table = WeddingTable::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Bàn Bạn Bè',
            'capacity' => 10,
        ]);

        $guest1 = Guest::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Phạm Gia Huy',
            'guest_token' => 'token_huy',
        ]);

        $guest2 = Guest::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Hoàng Yến Nhi',
            'guest_token' => 'token_nhi',
        ]);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.guests.seating.assign', [$this->wedding->id, $table->id]), [
                'guest_ids' => [$guest1->id, $guest2->id],
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertEquals($table->id, $guest1->fresh()->table_id);
        $this->assertEquals($table->id, $guest2->fresh()->table_id);
        $this->assertEquals('Bàn Bạn Bè', $guest1->fresh()->table_name);
    }

    public function test_admin_can_unassign_guest_from_table(): void
    {
        $table = WeddingTable::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Bàn 05',
            'capacity' => 10,
        ]);

        $guest = Guest::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Trần Văn An',
            'table_id' => $table->id,
            'table_name' => $table->name,
            'guest_token' => 'token_an',
        ]);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.guests.seating.unassign', [$this->wedding->id, $guest->id]));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $guest->refresh();
        $this->assertNull($guest->table_id);
        $this->assertNull($guest->table_name);
    }

    public function test_service_analyzes_overfilled_tables_correctly(): void
    {
        $guardian = app(SeatingCapacityGuardianService::class);

        $table = WeddingTable::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Bàn Nhỏ',
            'capacity' => 2, // Sức chứa 2 ghế
        ]);

        // Gán 3 khách (quá tải)
        for ($i = 1; $i <= 3; $i++) {
            Guest::create([
                'wedding_id' => $this->wedding->id,
                'name' => "Khách {$i}",
                'table_id' => $table->id,
                'table_name' => $table->name,
                'expected_attendees' => 1,
                'guest_token' => "token_over_{$i}",
            ]);
        }

        $analysis = $guardian->analyzeSeatingHealth($this->wedding);

        $this->assertEquals(1, $analysis['metrics']['overfilled_tables_count']);
        $this->assertGreaterThanOrEqual(1, count($analysis['issues']));
        $this->assertEquals('critical', $analysis['issues'][0]['severity']);
    }

    public function test_service_detects_mixed_generations_issue(): void
    {
        $guardian = app(SeatingCapacityGuardianService::class);

        $table = WeddingTable::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Bàn Ghép Lệch',
            'capacity' => 10,
        ]);

        // Người lớn tuổi / Họ hàng
        Guest::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Bác Bảy',
            'group_name' => 'Họ Hàng Nhà Trai',
            'table_id' => $table->id,
            'guest_token' => 'token_bac_bay',
        ]);

        // Nhóm bạn trẻ
        Guest::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Huy Quẩy',
            'group_name' => 'Bạn Đại Học Quẩy Hết Mình',
            'table_id' => $table->id,
            'guest_token' => 'token_huy_quay',
        ]);

        $analysis = $guardian->analyzeSeatingHealth($this->wedding);

        $mixedIssue = collect($analysis['issues'])->firstWhere('severity', 'info');
        $this->assertNotNull($mixedIssue);
        $this->assertStringContainsString('ghép chung nhóm Người Lớn Tuổi / Họ Hàng với nhóm Bạn Bè Trẻ', $mixedIssue['message']);
    }

    public function test_admin_can_export_seating_plan_csv_with_utf8_bom(): void
    {
        $table = WeddingTable::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Bàn Export VIP',
            'shape' => 'round',
            'capacity' => 10,
            'zone' => 'Sảnh Hoàng Gia',
        ]);

        Guest::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Khách Export Chuẩn',
            'table_id' => $table->id,
            'table_name' => $table->name,
            'phone' => '0912345678',
            'group_name' => 'Khách VIP',
            'expected_attendees' => 2,
            'guest_token' => 'token_export_seating',
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.guests.seating.export', $this->wedding->id));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $content = $response->getContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Bàn Export VIP', $content);
        $this->assertStringContainsString('Khách Export Chuẩn', $content);
        $this->assertStringContainsString('Sảnh Hoàng Gia', $content);
    }
}
