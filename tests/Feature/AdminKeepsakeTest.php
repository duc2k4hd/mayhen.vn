<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingGift;
use App\Models\WeddingKeepsake;
use App\Models\WeddingTimeCapsule;
use App\Models\WeddingWish;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminKeepsakeTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $regularUser;

    protected Wedding $wedding;

    protected Invitation $invitation;

    protected InvitationTemplate $template;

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
            'name' => 'Celestial Luxury',
            'slug' => 'celestial-luxury',
            'description' => 'Mẫu thiệp cưới hoàng gia phong cách Quiet Luxury',
            'thumbnail_url' => '/assets/demo/celestial.jpg',
            'status' => 'published',
            'default_config' => ['tier' => 'vip'],
            'version' => '1.0.0',
        ]);

        $this->wedding = Wedding::create([
            'user_id' => $this->admin->id,
            'title' => 'Lễ Cưới Vàng Minh & Lan',
            'groom_name' => 'Hoàng Minh',
            'bride_name' => 'Ngọc Lan',
            'wedding_date' => now()->subDays(15),
            'status' => 'active',
        ]);

        $this->invitation = Invitation::create([
            'wedding_id' => $this->wedding->id,
            'template_id' => $this->template->id,
            'user_id' => $this->admin->id,
            'title' => 'Thiệp Cưới Hoàng Minh & Ngọc Lan',
            'slug' => 'hoang-minh-ngoc-lan',
            'status' => 'published',
            'is_published' => true,
        ]);
    }

    public function test_admin_can_view_keepsakes_index_page(): void
    {
        WeddingKeepsake::create([
            'wedding_id' => $this->wedding->id,
            'invitation_id' => $this->invitation->id,
            'is_enabled' => true,
            'thank_you_title' => 'Cảm ơn mọi người thật nhiều',
            'thank_you_message' => 'Hôn lễ đã trọn vẹn hạnh phúc!',
            'anniversary_date' => $this->wedding->wedding_date,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.keepsakes.index'));

        $response->assertOk();
        $response->assertSee('Lưu Trữ Kỷ Niệm & Hậu Sự Kiện');
        $response->assertSee('Hoàng Minh');
        $response->assertSee('Ngọc Lan');
    }

    public function test_unauthorized_user_cannot_access_keepsakes(): void
    {
        $response = $this->actingAs($this->regularUser)->get(route('admin.keepsakes.index'));
        $response->assertRedirect();

        $guestResponse = $this->get(route('admin.keepsakes.index'));
        $guestResponse->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_filter_keepsakes_by_keyword_and_status(): void
    {
        WeddingKeepsake::create([
            'wedding_id' => $this->wedding->id,
            'invitation_id' => $this->invitation->id,
            'is_enabled' => true,
            'thank_you_title' => 'Lời cảm ơn',
        ]);

        // Tạo thêm tiệc cưới khác không kích hoạt keepsake
        Wedding::create([
            'user_id' => $this->admin->id,
            'title' => 'Hôn Lễ Tuấn & Mai',
            'groom_name' => 'Quốc Tuấn',
            'bride_name' => 'Thanh Mai',
            'wedding_date' => now()->subDays(60),
            'status' => 'active',
        ]);

        $filterResponse = $this->actingAs($this->admin)->get(route('admin.keepsakes.index', [
            'q' => 'Hoàng Minh',
            'status' => 'enabled',
        ]));

        $filterResponse->assertOk();
        $filterResponse->assertSee('Hoàng Minh');
        $filterResponse->assertDontSee('Quốc Tuấn');
    }

    public function test_admin_can_view_wedding_keepsake_detail_page(): void
    {
        Guest::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Nguyễn Văn Khách',
            'attendance_status' => 'attending',
        ]);

        WeddingTimeCapsule::create([
            'wedding_id' => $this->wedding->id,
            'invitation_id' => $this->invitation->id,
            'sender_name' => 'Bạn Thân Tuổi Thơ',
            'recipient_name' => 'Hai Bạn',
            'title' => 'Gửi năm thứ 10 ngày cưới',
            'content' => 'Lúc này chắc hai bạn đã có hai nhóc tì rồi nhỉ!',
            'milestone_years' => 10,
            'unlock_date' => now()->addYears(10),
            'is_sealed' => true,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.keepsakes.show', $this->wedding->id));

        $response->assertOk();
        $response->assertSee('Hoàng Minh');
        $response->assertSee('Ngọc Lan');
        $response->assertSee('Gửi năm thứ 10 ngày cưới');
        $response->assertSee('Hộp Thư Kỷ Niệm Thời Gian');
    }

    public function test_admin_can_update_keepsake_settings(): void
    {
        $updateData = [
            'is_enabled' => '1',
            'thank_you_title' => 'Lời Tri Ân Sâu Sắc Từ Minh & Lan',
            'thank_you_message' => 'Cảm ơn toàn thể gia đình, bạn bè đã đến chung vui trong ngày trọng đại.',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'anniversary_date' => now()->subDays(15)->format('Y-m-d'),
            'show_wishes' => '1',
            'show_photos' => '1',
            'show_video' => '1',
            'hide_rsvp' => '1',
            'hide_gifts' => '1',
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.keepsakes.update_settings', $this->wedding->id), $updateData);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('wedding_keepsakes', [
            'wedding_id' => $this->wedding->id,
            'is_enabled' => true,
            'thank_you_title' => 'Lời Tri Ân Sâu Sắc Từ Minh & Lan',
            'hide_rsvp' => true,
            'hide_gifts' => true,
        ]);
    }

    public function test_admin_can_toggle_keepsake_mode(): void
    {
        $response = $this->actingAs($this->admin)->postJson(route('admin.keepsakes.toggle', $this->wedding->id));

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'is_enabled' => true,
        ]);

        $this->assertDatabaseHas('wedding_keepsakes', [
            'wedding_id' => $this->wedding->id,
            'is_enabled' => true,
        ]);

        // Toggle lại để tắt
        $toggleOffResponse = $this->actingAs($this->admin)->postJson(route('admin.keepsakes.toggle', $this->wedding->id));
        $toggleOffResponse->assertOk();
        $toggleOffResponse->assertJson([
            'success' => true,
            'is_enabled' => false,
        ]);
    }

    public function test_admin_can_unlock_time_capsule_early(): void
    {
        $capsule = WeddingTimeCapsule::create([
            'wedding_id' => $this->wedding->id,
            'invitation_id' => $this->invitation->id,
            'sender_name' => 'Bác Hai',
            'recipient_name' => 'Cháu Lan',
            'title' => 'Lời dặn dò tương lai',
            'content' => 'Luôn nhường nhịn và thấu hiểu nhau con nhé.',
            'milestone_years' => 5,
            'unlock_date' => now()->addYears(5),
            'is_sealed' => true,
        ]);

        $response = $this->actingAs($this->admin)->postJson(route('admin.keepsakes.unlock_capsule', $capsule->id));

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        $capsule->refresh();
        $this->assertFalse($capsule->is_sealed);
        $this->assertNotNull($capsule->unlocked_at);
    }

    public function test_admin_can_delete_time_capsule(): void
    {
        $capsule = WeddingTimeCapsule::create([
            'wedding_id' => $this->wedding->id,
            'invitation_id' => $this->invitation->id,
            'sender_name' => 'Spam',
            'recipient_name' => 'Ai đó',
            'title' => 'Thư rác',
            'content' => 'Quảng cáo.',
            'milestone_years' => 1,
            'unlock_date' => now()->addYear(),
            'is_sealed' => true,
        ]);

        $response = $this->actingAs($this->admin)->deleteJson(route('admin.keepsakes.destroy_capsule', $capsule->id));

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        $this->assertDatabaseMissing('wedding_time_capsules', [
            'id' => $capsule->id,
        ]);
    }

    public function test_admin_can_export_wrapup_archive_json(): void
    {
        Guest::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Lê Thanh Bình',
            'phone' => '0912345678',
            'attendance_status' => 'attending',
        ]);

        WeddingGift::create([
            'wedding_id' => $this->wedding->id,
            'sender_name' => 'Gia Đình Bác Cả',
            'amount' => 5000000,
            'gift_type' => 'cash',
        ]);

        WeddingWish::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Thu Thảo',
            'message' => 'Mãi hạnh phúc nhé!',
            'is_approved' => true,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.keepsakes.export_archive', $this->wedding->id));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/json; charset=UTF-8');

        $content = $response->getContent();
        $this->assertJson($content);
        $this->assertStringContainsString('Wedding Event Wrap-up Keepsake Archive', $content);
        $this->assertStringContainsString('Hoàng Minh', $content);
        $this->assertStringContainsString('Ngọc Lan', $content);
        $this->assertStringContainsString('Lê Thanh Bình', $content);
        $this->assertStringContainsString('Gia Đình Bác Cả', $content);
    }

    public function test_export_archive_updates_last_exported_at_timestamp(): void
    {
        $keepsake = WeddingKeepsake::create([
            'wedding_id' => $this->wedding->id,
            'invitation_id' => $this->invitation->id,
            'is_enabled' => true,
            'thank_you_title' => 'Lời Cảm Ơn',
            'last_exported_at' => null,
        ]);

        $this->actingAs($this->admin)->get(route('admin.keepsakes.export_archive', $this->wedding->id));

        $keepsake->refresh();
        $this->assertNotNull($keepsake->last_exported_at);
    }
}
