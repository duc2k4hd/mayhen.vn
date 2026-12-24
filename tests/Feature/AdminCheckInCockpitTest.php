<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingTable;
use App\Services\AdminCheckInCockpitService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCheckInCockpitTest extends TestCase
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
            'groom_name' => 'Hoàng Nam',
            'bride_name' => 'Thanh Thảo',
            'wedding_date' => Carbon::today(),
            'venue_name' => 'Trung Tâm Hội Nghị Asiana Plaza',
        ]);
    }

    public function test_admin_can_view_checkin_cockpit(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.guests.checkin.index', [
            'wedding_id' => $this->wedding->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Trung Tâm Giám Sát Đón Tiếp &amp; Điểm Danh Ngày Cưới', false);
        $response->assertSee('Hoàng Nam');
        $response->assertSee('Thanh Thảo');
        $response->assertSee('Asiana Plaza');
    }

    public function test_unauthorized_user_cannot_access_checkin_cockpit(): void
    {
        $normalUser = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($normalUser)->get(route('admin.guests.checkin.index'));

        $response->assertRedirect(route('admin.login'));
    }

    public function test_cockpit_displays_accurate_kpis_and_turnout_rate(): void
    {
        // 1. Khách đã đến đủ
        Guest::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Nguyễn Văn A',
            'expected_attendees' => 2,
            'checked_in_attendees' => 2,
            'checked_in_at' => Carbon::now()->setTime(17, 30),
        ]);

        // 2. Khách đến một phần (mời 3, đến 1)
        Guest::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Trần Thị B',
            'expected_attendees' => 3,
            'checked_in_attendees' => 1,
            'checked_in_at' => Carbon::now()->setTime(18, 0),
        ]);

        // 3. Khách chưa đến
        Guest::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Lê Văn C',
            'expected_attendees' => 1,
            'checked_in_at' => null,
            'checked_in_attendees' => null,
        ]);

        $service = app(AdminCheckInCockpitService::class);
        $data = $service->getCockpitData($this->wedding);

        $stats = $data['stats'];
        $this->assertEquals(3, $stats['total_guests']);
        $this->assertEquals(6, $stats['total_expected_attendees']); // 2 + 3 + 1 = 6
        $this->assertEquals(2, $stats['checked_in_guests']);
        $this->assertEquals(3, $stats['checked_in_attendees']); // 2 + 1 = 3
        $this->assertEquals(1, $stats['not_checked_in_guests']);
        $this->assertEquals(1, $stats['not_checked_in_attendees']);
        $this->assertEquals(1, $stats['partially_checked_in_guests']);
        $this->assertEquals(50.0, $stats['turnout_rate']); // 3 / 6 = 50.0%
    }

    public function test_cockpit_live_stats_api_returns_json_metrics_and_timeline(): void
    {
        Guest::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Khách Mời 1',
            'checked_in_at' => Carbon::now()->setTime(17, 45),
            'checked_in_attendees' => 2,
            'expected_attendees' => 2,
        ]);

        $response = $this->actingAs($this->admin)->getJson(
            route('admin.guests.checkin.live_stats', $this->wedding->id)
        );

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'stats' => [
                'total_guests',
                'total_expected_attendees',
                'checked_in_guests',
                'checked_in_attendees',
                'turnout_rate',
            ],
            'timeline',
            'recentCheckIns',
        ]);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('stats.checked_in_guests', 1);
    }

    public function test_instant_search_finds_guest_by_name_phone_and_token(): void
    {
        Guest::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Phạm Hoàng Long',
            'phone' => '0912345678',
            'guest_token' => 'token_secret_123456789012345678',
            'table_name' => 'Bàn VIP 01',
            'expected_attendees' => 2,
        ]);

        // Tìm theo tên
        $resName = $this->actingAs($this->admin)->getJson(
            route('admin.guests.checkin.search', ['weddingId' => $this->wedding->id, 'q' => 'Hoàng Long'])
        );
        $resName->assertStatus(200);
        $this->assertCount(1, $resName->json('guests'));
        $this->assertEquals('Phạm Hoàng Long', $resName->json('guests.0.name'));

        // Tìm theo token
        $resToken = $this->actingAs($this->admin)->getJson(
            route('admin.guests.checkin.search', ['weddingId' => $this->wedding->id, 'q' => 'token_secret_123456789012345678'])
        );
        $resToken->assertStatus(200);
        $this->assertCount(1, $resToken->json('guests'));
    }

    public function test_one_click_checkin_updates_guest_and_logs_audit(): void
    {
        $guest = Guest::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Nguyễn Minh Tuấn',
            'expected_attendees' => 2,
            'checked_in_at' => null,
            'checked_in_attendees' => null,
        ]);

        $response = $this->actingAs($this->admin)->postJson(
            route('admin.guests.checkin.checkin_guest', $guest->id),
            [
                'attendees' => 3,
                'note' => 'Kê thêm 1 ghế cho cháu nhỏ',
            ]
        );

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);

        $guest->refresh();
        $this->assertNotNull($guest->checked_in_at);
        $this->assertEquals(3, $guest->checked_in_attendees);
        $this->assertStringContainsString('Kê thêm 1 ghế', $guest->check_in_note);
    }

    public function test_cancel_checkin_resets_guest_to_not_checked_in(): void
    {
        $guest = Guest::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Đỗ Văn Dũng',
            'expected_attendees' => 2,
            'checked_in_at' => now(),
            'checked_in_attendees' => 2,
        ]);

        $response = $this->actingAs($this->admin)->postJson(
            route('admin.guests.checkin.cancel_guest', $guest->id)
        );

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);

        $guest->refresh();
        $this->assertNull($guest->checked_in_at);
        $this->assertNull($guest->checked_in_attendees);
    }

    public function test_update_guest_table_at_checkin_station(): void
    {
        $table = WeddingTable::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Bàn Hoàng Gia A1',
            'capacity' => 10,
        ]);

        $guest = Guest::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Khách Đổi Bàn',
            'expected_attendees' => 2,
            'table_id' => null,
            'table_name' => null,
        ]);

        $response = $this->actingAs($this->admin)->postJson(
            route('admin.guests.checkin.update_table', $guest->id),
            ['table_id' => $table->id]
        );

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('table_name', 'Bàn Hoàng Gia A1');

        $guest->refresh();
        $this->assertEquals($table->id, $guest->table_id);
        $this->assertEquals('Bàn Hoàng Gia A1', $guest->table_name);
    }

    public function test_create_walk_in_guest_creates_and_immediately_checks_in(): void
    {
        $table = WeddingTable::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Bàn Dự Phòng 01',
            'capacity' => 10,
        ]);

        $response = $this->actingAs($this->admin)->postJson(
            route('admin.guests.checkin.walk_in', $this->wedding->id),
            [
                'name' => 'Võ Quốc Anh',
                'salutation' => 'Anh',
                'phone' => '0988776655',
                'group_name' => 'Khách phát sinh',
                'table_id' => $table->id,
                'attendees' => 2,
                'note' => 'Khách đến cùng gia đình chú rể',
            ]
        );

        $response->assertStatus(201);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('guest.name', 'Võ Quốc Anh');

        $this->assertDatabaseHas('guests', [
            'wedding_id' => $this->wedding->id,
            'name' => 'Võ Quốc Anh',
            'checked_in_attendees' => 2,
            'table_id' => $table->id,
            'table_name' => 'Bàn Dự Phòng 01',
        ]);

        $created = Guest::where('name', 'Võ Quốc Anh')->first();
        $this->assertNotNull($created->checked_in_at);
        $this->assertStringContainsString('[Khách phát sinh]', $created->check_in_note);
    }

    public function test_export_attendance_csv_returns_utf8_bom_stream(): void
    {
        Guest::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Quan Khách Xuất Báo Cáo',
            'expected_attendees' => 2,
            'checked_in_at' => now(),
            'checked_in_attendees' => 2,
        ]);

        $response = $this->actingAs($this->admin)->get(
            route('admin.guests.checkin.export', $this->wedding->id)
        );

        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));

        $content = $response->getContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Quan Khách Xuất Báo Cáo', $content);
        $this->assertStringContainsString('Đã đón tiếp', $content);
    }
}
