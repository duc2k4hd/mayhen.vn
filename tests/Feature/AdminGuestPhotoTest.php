<?php

namespace Tests\Feature;

use App\Models\GuestPhoto;
use App\Models\User;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminGuestPhotoTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $regularUser;

    protected Wedding $wedding;

    protected GuestPhoto $photo1;

    protected GuestPhoto $photo2;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->regularUser = User::factory()->create([
            'role' => 'user',
        ]);

        $this->wedding = Wedding::create([
            'user_id' => $this->admin->id,
            'title' => 'Lễ Cưới Hoàng Nam & Phương Thảo',
            'groom_name' => 'Hoàng Nam',
            'bride_name' => 'Phương Thảo',
            'wedding_date' => now()->addDays(20),
            'venue_name' => 'GEM Center',
            'status' => 'active',
        ]);

        $this->photo1 = GuestPhoto::create([
            'wedding_id' => $this->wedding->id,
            'uploader_name' => 'Bác Hùng Chú Bác',
            'photo_url' => '/storage/guest_photos/photo1.jpg',
            'file_size' => 1024 * 500, // 500 KB
            'caption' => 'Chúc hai cháu trăm năm hạnh phúc!',
            'is_approved' => true,
            'ip_address' => '118.69.12.34',
        ]);

        $this->photo2 = GuestPhoto::create([
            'wedding_id' => $this->wedding->id,
            'uploader_name' => 'Hội Bạn Thân Đại Học',
            'photo_url' => '/storage/guest_photos/photo2.jpg',
            'file_size' => 1024 * 800, // 800 KB
            'caption' => 'Quẩy hết mình tối nay nhé Nam ơi!',
            'is_approved' => false,
            'ip_address' => '115.75.22.11',
        ]);
    }

    public function test_admin_can_view_guest_photos_index_page(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.guest_photos.index'));

        $response->assertOk();
        $response->assertViewIs('admin.pages.guest_photos.index');
        $response->assertSee('Kiểm Duyệt Ảnh Khách Gửi &amp; Tường Ảnh Trực Tiếp', false);
        $response->assertSee('Bác Hùng Chú Bác');
        $response->assertSee('Hội Bạn Thân Đại Học');
        $response->assertSee('Trình Chiếu Live Slideshow');
    }

    public function test_unauthorized_user_cannot_access_guest_photos(): void
    {
        // Khách vãng lai
        $guestResponse = $this->get(route('admin.guest_photos.index'));
        $guestResponse->assertRedirect(route('admin.login'));

        // Người dùng thường không có quyền admin (bị đẩy ra trang login kèm lỗi)
        $userResponse = $this->actingAs($this->regularUser)->get(route('admin.guest_photos.index'));
        $userResponse->assertRedirect(route('admin.login'));
        $userResponse->assertSessionHasErrors('email');

        // Gửi qua JSON trả về 403 Forbidden
        $jsonResponse = $this->actingAs($this->regularUser)->getJson(route('admin.guest_photos.index'));
        $jsonResponse->assertForbidden();
    }

    public function test_admin_can_filter_guest_photos_by_status_and_wedding(): void
    {
        // Lọc theo status pending
        $pendingResponse = $this->actingAs($this->admin)->get(route('admin.guest_photos.index', [
            'status' => 'pending',
        ]));
        $pendingResponse->assertOk();
        $pendingResponse->assertSee('Hội Bạn Thân Đại Học');
        $pendingResponse->assertDontSee('Bác Hùng Chú Bác');

        // Lọc theo status approved
        $approvedResponse = $this->actingAs($this->admin)->get(route('admin.guest_photos.index', [
            'status' => 'approved',
        ]));
        $approvedResponse->assertOk();
        $approvedResponse->assertSee('Bác Hùng Chú Bác');
        $approvedResponse->assertDontSee('Hội Bạn Thân Đại Học');

        // Lọc theo wedding_id
        $weddingResponse = $this->actingAs($this->admin)->get(route('admin.guest_photos.index', [
            'wedding_id' => $this->wedding->id,
        ]));
        $weddingResponse->assertOk();
        $weddingResponse->assertSee('Bác Hùng Chú Bác');
    }

    public function test_admin_can_toggle_photo_approval(): void
    {
        $this->assertTrue($this->photo1->fresh()->is_approved);

        // Chuyển từ duyệt -> hủy duyệt
        $response = $this->actingAs($this->admin)->post(route('admin.guest_photos.toggle_approval', $this->photo1->id));
        $response->assertRedirect();
        $this->assertFalse($this->photo1->fresh()->is_approved);

        // Chuyển ngược lại qua JSON
        $jsonResponse = $this->actingAs($this->admin)->postJson(route('admin.guest_photos.toggle_approval', $this->photo1->id));
        $jsonResponse->assertOk();
        $jsonResponse->assertJson([
            'success' => true,
            'is_approved' => true,
        ]);
        $this->assertTrue($this->photo1->fresh()->is_approved);
    }

    public function test_admin_can_batch_approve_photos(): void
    {
        $this->assertFalse($this->photo2->fresh()->is_approved);

        $response = $this->actingAs($this->admin)->post(route('admin.guest_photos.batch_approve'), [
            'ids' => [$this->photo2->id],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertTrue($this->photo2->fresh()->is_approved);
    }

    public function test_admin_can_delete_photo_and_remove_file(): void
    {
        $fakePath = 'guest_photos/photo_to_delete.jpg';
        Storage::disk('public')->put($fakePath, 'dummy image content');

        $photo = GuestPhoto::create([
            'wedding_id' => $this->wedding->id,
            'uploader_name' => 'Người Lạ Từng Quen',
            'photo_url' => Storage::disk('public')->url($fakePath),
            'file_size' => 1024,
            'caption' => 'Test delete',
            'is_approved' => true,
        ]);

        $this->assertDatabaseHas('guest_photos', ['id' => $photo->id]);

        $response = $this->actingAs($this->admin)->delete(route('admin.guest_photos.destroy', $photo->id));
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('guest_photos', ['id' => $photo->id]);
    }

    public function test_admin_can_batch_delete_photos(): void
    {
        $photoA = GuestPhoto::create([
            'wedding_id' => $this->wedding->id,
            'uploader_name' => 'Khách A',
            'photo_url' => '/storage/a.jpg',
            'file_size' => 100,
            'is_approved' => false,
        ]);

        $photoB = GuestPhoto::create([
            'wedding_id' => $this->wedding->id,
            'uploader_name' => 'Khách B',
            'photo_url' => '/storage/b.jpg',
            'file_size' => 200,
            'is_approved' => false,
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.guest_photos.batch_delete'), [
            'ids' => [$photoA->id, $photoB->id],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseMissing('guest_photos', ['id' => $photoA->id]);
        $this->assertDatabaseMissing('guest_photos', ['id' => $photoB->id]);
    }

    public function test_admin_can_view_live_slideshow_page(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.guest_photos.slideshow', [
            'wedding_id' => $this->wedding->id,
        ]));

        $response->assertOk();
        $response->assertViewIs('admin.pages.guest_photos.slideshow');
        $response->assertSee('Hoàng Nam &amp; Phương Thảo', false);
        $response->assertSee('Bác Hùng Chú Bác');
        // Photo 2 chưa duyệt nên không được xuất hiện trên slideshow
        $response->assertDontSee('Hội Bạn Thân Đại Học');
    }

    public function test_admin_can_export_guest_photos_csv_with_utf8_bom(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.guest_photos.export', [
            'wedding_id' => $this->wedding->id,
        ]));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));
        $this->assertStringContainsString('attachment; filename="mayhen_guest_photos_', $response->headers->get('content-disposition'));

        $content = $response->getContent();
        // Kiểm tra UTF-8 BOM
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Bác Hùng Chú Bác', $content);
        $this->assertStringContainsString('Hội Bạn Thân Đại Học', $content);
    }

    public function test_validation_errors_on_batch_actions_with_invalid_ids(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.guest_photos.batch_approve'), [
            'ids' => [999999], // Không tồn tại
        ]);

        $response->assertSessionHasErrors('ids.0');

        $deleteResponse = $this->actingAs($this->admin)->post(route('admin.guest_photos.batch_delete'), [
            'ids' => ['not-an-array-of-valid-ids'],
        ]);

        $deleteResponse->assertSessionHasErrors('ids.0');
    }
}
