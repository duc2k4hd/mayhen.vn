<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\GuestResponse;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingRescheduleLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRescheduleTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $regularUser;

    protected Wedding $wedding;

    protected InvitationTemplate $template;

    protected Invitation $invitation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->regularUser = User::factory()->create([
            'role' => 'user',
        ]);

        $this->template = InvitationTemplate::create([
            'name' => 'Rose Gold Classic',
            'slug' => 'rose-gold-classic',
            'description' => 'Mẫu thiệp cưới trang nhã',
            'thumbnail_url' => '/assets/demo/rosegold.jpg',
            'status' => 'published',
            'default_config' => [],
            'version' => '1.0.0',
        ]);

        $this->wedding = Wedding::create([
            'user_id' => $this->admin->id,
            'title' => 'Lễ Cưới Đăng Khôi & Thùy Dương',
            'groom_name' => 'Đăng Khôi',
            'bride_name' => 'Thùy Dương',
            'wedding_date' => now()->addDays(20),
            'venue_name' => 'Trung Tâm Hội Nghị White Palace',
            'status' => 'active',
        ]);

        $this->invitation = Invitation::create([
            'wedding_id' => $this->wedding->id,
            'template_id' => $this->template->id,
            'user_id' => $this->admin->id,
            'title' => 'Thiệp Cưới Đăng Khôi & Thùy Dương',
            'slug' => 'dang-khoi-thuy-duong',
            'status' => 'published',
            'is_published' => true,
        ]);
    }

    public function test_admin_can_view_reschedule_index_page(): void
    {
        WeddingRescheduleLog::create([
            'wedding_id' => $this->wedding->id,
            'invitation_id' => $this->invitation->id,
            'old_date' => now()->addDays(20),
            'new_date' => now()->addDays(50),
            'old_venue' => 'White Palace',
            'new_venue' => 'Gem Center',
            'reason' => 'Đổi sang sảnh tiệc lớn hơn',
            'rsvp_action' => 'keep_existing',
            'affected_guests_count' => 120,
            'notified_guests_count' => 100,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.reschedule.index'));

        $response->assertOk();
        $response->assertSee('Nhật Ký Dời Lịch Cưới &amp; Tái Xác Nhận RSVP', false);
        $response->assertSee('Đăng Khôi');
        $response->assertSee('Thùy Dương');
        $response->assertSee('Gem Center');
    }

    public function test_unauthorized_user_cannot_access_reschedule(): void
    {
        $response = $this->actingAs($this->regularUser)->get(route('admin.reschedule.index'));
        $response->assertRedirect();

        $guestResponse = $this->get(route('admin.reschedule.index'));
        $guestResponse->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_filter_reschedule_logs(): void
    {
        WeddingRescheduleLog::create([
            'wedding_id' => $this->wedding->id,
            'old_date' => now()->addDays(20),
            'new_date' => now()->addDays(40),
            'reason' => 'Chuyển lịch đặc biệt do dịch bệnh',
            'rsvp_action' => 'request_reconfirm',
            'affected_guests_count' => 50,
        ]);

        WeddingRescheduleLog::create([
            'wedding_id' => $this->wedding->id,
            'old_date' => now()->addDays(20),
            'new_date' => now()->addDays(60),
            'reason' => 'Lý do cá nhân',
            'rsvp_action' => 'keep_existing',
            'affected_guests_count' => 30,
        ]);

        $filterResponse = $this->actingAs($this->admin)->get(route('admin.reschedule.index', [
            'q' => 'dịch bệnh',
            'rsvp_action' => 'request_reconfirm',
        ]));

        $filterResponse->assertOk();
        $filterResponse->assertSee('Chuyển lịch đặc biệt do dịch bệnh');
        $filterResponse->assertDontSee('Lý do cá nhân');
    }

    public function test_admin_can_reschedule_wedding_with_keep_existing_rsvp(): void
    {
        Guest::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Khách Mời A',
        ]);
        Guest::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Khách Mời B',
        ]);

        $newWeddingDate = now()->addDays(90)->format('Y-m-d');

        $response = $this->actingAs($this->admin)->post(route('admin.reschedule.store'), [
            'wedding_id' => $this->wedding->id,
            'new_date' => $newWeddingDate,
            'new_venue' => 'Asiana Plaza Bình Thạnh',
            'reason' => 'Gia đình chọn ngày đẹp hơn theo phong thủy',
            'rsvp_action' => 'keep_existing',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->wedding->refresh();
        $this->assertEquals($newWeddingDate, $this->wedding->wedding_date->format('Y-m-d'));
        $this->assertEquals('Asiana Plaza Bình Thạnh', $this->wedding->venue_name);

        $this->assertDatabaseHas('wedding_reschedule_logs', [
            'wedding_id' => $this->wedding->id,
            'new_venue' => 'Asiana Plaza Bình Thạnh',
            'rsvp_action' => 'keep_existing',
            'affected_guests_count' => 2,
        ]);
    }

    public function test_admin_can_reschedule_wedding_with_request_reconfirm_rsvp(): void
    {
        $guest = Guest::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Khách VIP Cần Xác Nhận',
        ]);

        $rsvpResponse = GuestResponse::create([
            'wedding_id' => $this->wedding->id,
            'guest_id' => $guest->id,
            'guest_name' => $guest->name,
            'attending_status' => 'attending',
            'needs_reconfirmation' => false,
        ]);

        $newDate = now()->addDays(120)->format('Y-m-d');

        $this->actingAs($this->admin)->post(route('admin.reschedule.store'), [
            'wedding_id' => $this->wedding->id,
            'new_date' => $newDate,
            'reason' => 'Dời sang năm sau',
            'rsvp_action' => 'request_reconfirm',
        ]);

        $rsvpResponse->refresh();
        $this->assertTrue($rsvpResponse->needs_reconfirmation);
    }

    public function test_reschedule_calculates_affected_guests_accurately(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            Guest::create([
                'wedding_id' => $this->wedding->id,
                'name' => "Khách {$i}",
            ]);
        }

        $this->actingAs($this->admin)->post(route('admin.reschedule.store'), [
            'wedding_id' => $this->wedding->id,
            'new_date' => now()->addDays(45)->format('Y-m-d'),
            'reason' => 'Dời lịch',
            'rsvp_action' => 'keep_existing',
        ]);

        $log = WeddingRescheduleLog::where('wedding_id', $this->wedding->id)->latest()->first();
        $this->assertEquals(5, $log->affected_guests_count);
    }

    public function test_admin_can_broadcast_notification_to_guests(): void
    {
        $log = WeddingRescheduleLog::create([
            'wedding_id' => $this->wedding->id,
            'new_date' => now()->addDays(40),
            'reason' => 'Dời ngày',
            'affected_guests_count' => 50,
            'notified_guests_count' => 0,
        ]);

        $response = $this->actingAs($this->admin)->postJson(route('admin.reschedule.notify', $log->id), [
            'notified_count' => 50,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'notified_guests_count' => 50,
        ]);

        $log->refresh();
        $this->assertEquals(50, $log->notified_guests_count);
    }

    public function test_admin_can_broadcast_partial_notification(): void
    {
        $log = WeddingRescheduleLog::create([
            'wedding_id' => $this->wedding->id,
            'new_date' => now()->addDays(40),
            'reason' => 'Dời ngày',
            'affected_guests_count' => 100,
            'notified_guests_count' => 0,
        ]);

        $response = $this->actingAs($this->admin)->postJson(route('admin.reschedule.notify', $log->id), [
            'notified_count' => 45,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'notified_guests_count' => 45,
        ]);

        $log->refresh();
        $this->assertEquals(45, $log->notified_guests_count);
    }

    public function test_admin_can_export_reschedule_logs_csv_with_utf8_bom(): void
    {
        WeddingRescheduleLog::create([
            'wedding_id' => $this->wedding->id,
            'new_date' => now()->addDays(40),
            'old_venue' => 'Nhà Hàng A',
            'new_venue' => 'Khách Sạn Caravelle',
            'reason' => 'Nâng cấp sảnh 5 sao',
            'rsvp_action' => 'keep_existing',
            'affected_guests_count' => 80,
            'notified_guests_count' => 80,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.reschedule.export'));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = $response->getContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Khách Sạn Caravelle', $content);
        $this->assertStringContainsString('Nâng cấp sảnh 5 sao', $content);
    }

    public function test_validation_errors_when_reschedule_with_invalid_data(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.reschedule.store'), [
            'wedding_id' => 99999, // Không tồn tại
            'new_date' => 'invalid-date',
            'reason' => '', // Thiếu lý do
            'rsvp_action' => 'invalid_action',
        ]);

        $response->assertSessionHasErrors(['wedding_id', 'new_date', 'reason', 'rsvp_action']);
    }
}
