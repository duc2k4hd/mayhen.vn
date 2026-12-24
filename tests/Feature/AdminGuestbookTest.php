<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingWish;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminGuestbookTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $regularUser;

    protected Wedding $wedding;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->regularUser = User::factory()->create([
            'role' => 'user',
        ]);

        $this->wedding = Wedding::create([
            'user_id' => $this->admin->id,
            'title' => 'Lễ Cưới Mẫu Anh & Em',
            'groom_name' => 'Nguyễn Văn Anh',
            'bride_name' => 'Trần Thị Em',
            'wedding_date' => now()->addDays(30),
            'status' => 'active',
        ]);
    }

    public function test_admin_can_view_guestbook_album_page(): void
    {
        WeddingWish::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Trần Hoàng Long',
            'message' => 'Chúc hai bạn trăm năm hạnh phúc, bền chặt yêu thương!',
            'is_approved' => true,
            'is_pinned' => false,
            'is_private' => false,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.wishes.guestbook.index', [
            'wedding_id' => $this->wedding->id,
        ]));

        $response->assertOk();
        $response->assertSee('Sổ Lưu Bút Kỷ Niệm');
        $response->assertSee('Trần Hoàng Long');
        $response->assertSee('Chúc hai bạn trăm năm hạnh phúc');
    }

    public function test_unauthorized_user_cannot_access_guestbook(): void
    {
        $response = $this->actingAs($this->regularUser)->get(route('admin.wishes.guestbook.index'));
        $response->assertRedirect();

        $guestResponse = $this->get(route('admin.wishes.guestbook.index'));
        $guestResponse->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_toggle_wish_pin(): void
    {
        $wish = WeddingWish::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Lê Bích Ngọc',
            'message' => 'Hạnh phúc ngập tràn nhé!',
            'is_approved' => true,
            'is_pinned' => false,
        ]);

        $response = $this->actingAs($this->admin)->postJson(route('admin.wishes.guestbook.toggle_pin', $wish->id));

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'is_pinned' => true,
        ]);

        $this->assertDatabaseHas('wedding_wishes', [
            'id' => $wish->id,
            'is_pinned' => true,
        ]);

        // Toggle lại để bỏ ghim
        $unpinResponse = $this->actingAs($this->admin)->postJson(route('admin.wishes.guestbook.toggle_pin', $wish->id));
        $unpinResponse->assertOk();
        $unpinResponse->assertJson([
            'success' => true,
            'is_pinned' => false,
        ]);
    }

    public function test_admin_can_toggle_wish_approval(): void
    {
        $wish = WeddingWish::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Phạm Minh',
            'message' => 'Mãi mãi bên nhau!',
            'is_approved' => false,
        ]);

        $response = $this->actingAs($this->admin)->postJson(route('admin.wishes.guestbook.toggle_approval', $wish->id));

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'is_approved' => true,
        ]);

        $this->assertDatabaseHas('wedding_wishes', [
            'id' => $wish->id,
            'is_approved' => true,
        ]);
    }

    public function test_admin_can_toggle_wish_privacy(): void
    {
        $wish = WeddingWish::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Người giấu tên',
            'message' => 'Lời chúc bí mật.',
            'is_approved' => true,
            'is_private' => false,
        ]);

        $response = $this->actingAs($this->admin)->postJson(route('admin.wishes.guestbook.toggle_privacy', $wish->id));

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'is_private' => true,
        ]);

        $this->assertDatabaseHas('wedding_wishes', [
            'id' => $wish->id,
            'is_private' => true,
        ]);
    }

    public function test_admin_can_reply_to_wish(): void
    {
        $wish = WeddingWish::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Hoàng Yến',
            'message' => 'Cưới vui vẻ nha bạn thân!',
            'is_approved' => true,
        ]);

        $replyMessage = 'Cảm ơn Yến thật nhiều vì đã đến chung vui!';

        $response = $this->actingAs($this->admin)->postJson(route('admin.wishes.guestbook.reply', $wish->id), [
            'reply' => $replyMessage,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        $this->assertDatabaseHas('wedding_wishes', [
            'id' => $wish->id,
            'reply' => $replyMessage,
        ]);
    }

    public function test_admin_can_delete_reply(): void
    {
        $wish = WeddingWish::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Hoàng Yến',
            'message' => 'Cưới vui vẻ nha bạn thân!',
            'reply' => 'Lời cảm ơn tạm thời.',
            'replied_at' => now(),
            'is_approved' => true,
        ]);

        $response = $this->actingAs($this->admin)->deleteJson(route('admin.wishes.guestbook.delete_reply', $wish->id));

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        $wish->refresh();
        $this->assertNull($wish->reply);
        $this->assertNull($wish->replied_at);
    }

    public function test_admin_can_delete_wish(): void
    {
        $wish = WeddingWish::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Spam Bot',
            'message' => 'Quảng cáo bậy bạ.',
            'is_approved' => false,
        ]);

        $response = $this->actingAs($this->admin)->deleteJson(route('admin.wishes.guestbook.destroy', $wish->id));

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        $this->assertDatabaseMissing('wedding_wishes', [
            'id' => $wish->id,
        ]);
    }

    public function test_admin_can_view_keepsake_printable_html(): void
    {
        WeddingWish::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Nguyễn Thanh Tùng',
            'message' => 'Chúc mừng hạnh phúc hai em!',
            'is_approved' => true,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.wishes.guestbook.keepsake_print', [
            'weddingId' => $this->wedding->id,
        ]));

        $response->assertOk();
        $response->assertSee('Sổ Lưu Bút Kỷ Niệm');
        $response->assertSee('Nguyễn Văn Anh');
        $response->assertSee('Trần Thị Em');
        $response->assertSee('Nguyễn Thanh Tùng');
    }

    public function test_admin_can_export_guestbook_csv_with_utf8_bom(): void
    {
        WeddingWish::create([
            'wedding_id' => $this->wedding->id,
            'name' => 'Đỗ Hải Đăng',
            'message' => 'Trăm năm cầm sắt, vạn sự cát tường!',
            'is_approved' => true,
            'is_pinned' => true,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.wishes.guestbook.export', [
            'weddingId' => $this->wedding->id,
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = $response->getContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Đỗ Hải Đăng', $content);
        $this->assertStringContainsString('Trăm năm cầm sắt', $content);
    }
}
