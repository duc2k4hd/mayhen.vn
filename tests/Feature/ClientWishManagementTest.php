<?php

use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingWish;

beforeEach(function () {
    $this->template = InvitationTemplate::create([
        'name' => 'Mẫu Thử Nghiệm Sổ Lưu Bút',
        'slug' => 'mau-so-luu-but-test',
        'thumbnail_url' => '/assets/client/images/hero-default.webp',
        'is_active' => true,
        'current_version' => 'v1',
        'default_config' => ['tier' => 'free'],
    ]);

    $this->owner = User::factory()->create([
        'name' => 'Chủ Hôn Lễ Lưu Bút',
        'email' => 'chuluubut@example.com',
    ]);

    $this->wedding = Wedding::create([
        'user_id' => $this->owner->id,
        'groom_name' => 'Đức Trí',
        'bride_name' => 'Bảo Trâm',
        'wedding_date' => now()->addDays(25)->toDateString(),
    ]);

    $this->invitation = Invitation::create([
        'wedding_id' => $this->wedding->id,
        'template_id' => $this->template->id,
        'slug' => 'duc-tri-bao-tram-wishes',
        'is_published' => true,
    ]);
});

test('owner can view wishes management page with counts and wishes list', function () {
    WeddingWish::create([
        'wedding_id' => $this->wedding->id,
        'name' => 'Bạn Thân Cấp 3',
        'message' => 'Chúc hai bạn mãi mãi hạnh phúc như ngày đầu!',
        'is_approved' => true,
    ]);

    $response = $this->actingAs($this->owner)->get(route('account.wishes.index', $this->invitation->id));

    $response->assertOk();
    $response->assertSee('Đức Trí');
    $response->assertSee('Bảo Trâm');
    $response->assertSee('Bạn Thân Cấp 3');
    $response->assertSee('Chúc hai bạn mãi mãi hạnh phúc như ngày đầu!');
    $response->assertSee('Sổ Lưu Bút Kỷ Niệm');
});

test('owner can filter wishes by search query and reply status', function () {
    $wish1 = WeddingWish::create([
        'wedding_id' => $this->wedding->id,
        'name' => 'Nguyễn Minh Quân',
        'message' => 'Chúc sớm sinh quý tử nhé hai bạn!',
        'reply' => null,
        'is_approved' => true,
    ]);

    $wish2 = WeddingWish::create([
        'wedding_id' => $this->wedding->id,
        'name' => 'Trần Thu Hà',
        'message' => 'Trăm năm đầu bạc răng long!',
        'reply' => 'Cảm ơn Hà nhiều nhé!',
        'replied_at' => now(),
        'is_approved' => true,
    ]);

    // Tìm kiếm từ khóa 'quý tử'
    $resSearch = $this->actingAs($this->owner)->get(route('account.wishes.index', [$this->invitation->id, 'q' => 'quý tử']));
    $resSearch->assertOk();
    $resSearch->assertSee('Nguyễn Minh Quân');
    $resSearch->assertDontSee('Trần Thu Hà');

    // Lọc trạng thái 'replied' (đã cảm ơn)
    $resReplied = $this->actingAs($this->owner)->get(route('account.wishes.index', [$this->invitation->id, 'status' => 'replied']));
    $resReplied->assertOk();
    $resReplied->assertSee('Trần Thu Hà');
    $resReplied->assertDontSee('Nguyễn Minh Quân');

    // Lọc trạng thái 'pending' (chờ cảm ơn)
    $resPending = $this->actingAs($this->owner)->get(route('account.wishes.index', [$this->invitation->id, 'status' => 'pending']));
    $resPending->assertOk();
    $resPending->assertSee('Nguyễn Minh Quân');
    $resPending->assertDontSee('Trần Thu Hà');
});

test('owner can reply to guest wish and send thank you note', function () {
    $wish = WeddingWish::create([
        'wedding_id' => $this->wedding->id,
        'name' => 'Anh Hai',
        'message' => 'Chúc mừng hai em!',
        'is_approved' => true,
    ]);

    $response = $this->actingAs($this->owner)->post(route('account.wishes.reply', [$this->invitation->id, $wish->id]), [
        'reply' => 'Tụi em cảm ơn anh Hai rất nhiều!',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $wish->refresh();
    expect($wish->reply)->toBe('Tụi em cảm ơn anh Hai rất nhiều!');
    expect($wish->replied_at)->not->toBeNull();
});

test('owner can toggle visibility of a wish', function () {
    $wish = WeddingWish::create([
        'wedding_id' => $this->wedding->id,
        'name' => 'Khách Vô Danh',
        'message' => 'Tin nhắn thử nghiệm',
        'is_approved' => true,
    ]);

    // Ẩn lời chúc
    $response = $this->actingAs($this->owner)->post(route('account.wishes.toggle_visibility', [$this->invitation->id, $wish->id]));
    $response->assertRedirect();
    $response->assertSessionHas('success');

    expect($wish->fresh()->is_approved)->toBeFalse();

    // Hiện lại lời chúc
    $response2 = $this->actingAs($this->owner)->post(route('account.wishes.toggle_visibility', [$this->invitation->id, $wish->id]));
    $response2->assertRedirect();
    $response2->assertSessionHas('success');

    expect($wish->fresh()->is_approved)->toBeTrue();
});

test('owner can delete a wish from the wedding guestbook', function () {
    $wish = WeddingWish::create([
        'wedding_id' => $this->wedding->id,
        'name' => 'Lời Chúc Cần Xóa',
        'message' => 'Nội dung xóa',
        'is_approved' => true,
    ]);

    $response = $this->actingAs($this->owner)->delete(route('account.wishes.destroy', [$this->invitation->id, $wish->id]));
    $response->assertRedirect();
    $response->assertSessionHas('success');

    $this->assertDatabaseMissing('wedding_wishes', ['id' => $wish->id]);
});

test('non owner cannot view, reply, toggle, or delete wishes of another wedding', function () {
    $wish = WeddingWish::create([
        'wedding_id' => $this->wedding->id,
        'name' => 'Lời Chúc Bảo Vệ',
        'message' => 'Lời chúc riêng tư',
        'is_approved' => true,
    ]);

    $stranger = User::factory()->create();

    // Thử xem sổ lưu bút
    $this->actingAs($stranger)->get(route('account.wishes.index', $this->invitation->id))->assertForbidden();

    // Thử gửi phản hồi
    $this->actingAs($stranger)->post(route('account.wishes.reply', [$this->invitation->id, $wish->id]), [
        'reply' => 'Can thiệp trái phép',
    ])->assertForbidden();

    // Thử ẩn lời chúc
    $this->actingAs($stranger)->post(route('account.wishes.toggle_visibility', [$this->invitation->id, $wish->id]))->assertForbidden();

    // Thử xóa lời chúc
    $this->actingAs($stranger)->delete(route('account.wishes.destroy', [$this->invitation->id, $wish->id]))->assertForbidden();

    $this->assertDatabaseHas('wedding_wishes', ['id' => $wish->id]);
});

test('owner can export wishes to utf-8 bom csv file', function () {
    WeddingWish::create([
        'wedding_id' => $this->wedding->id,
        'name' => 'Nguyễn Văn Minh',
        'message' => 'Chúc hai bạn trăm năm viên mãn!',
        'reply' => 'Cảm ơn anh Minh rất nhiều ạ!',
        'is_approved' => true,
    ]);

    $response = $this->actingAs($this->owner)->get(route('account.wishes.export', $this->invitation->id));

    $response->assertOk();
    $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    expect($response->headers->get('Content-Disposition'))->toContain('so-luu-but-duc-tri-bao-tram-');

    $content = $response->streamedContent();
    expect(str_starts_with($content, "\xEF\xBB\xBF"))->toBeTrue();
    expect($content)->toContain('Nguyễn Văn Minh');
    expect($content)->toContain('Chúc hai bạn trăm năm viên mãn!');
    expect($content)->toContain('Cảm ơn anh Minh rất nhiều ạ!');
});

test('owner can view keepsake guestbook print page', function () {
    WeddingWish::create([
        'wedding_id' => $this->wedding->id,
        'name' => 'Gia Đình Bác Tư',
        'message' => 'Mừng ngày hai cháu thành gia lập thất!',
        'reply' => 'Dạ chúng cháu cảm ơn gia đình bác Tư ạ!',
        'is_approved' => true,
    ]);

    $response = $this->actingAs($this->owner)->get(route('account.wishes.print', $this->invitation->id));

    $response->assertOk();
    $response->assertSee('Sổ Lưu Bút Kỷ Niệm');
    $response->assertSee('Đức Trí');
    $response->assertSee('Bảo Trâm');
    $response->assertSee('Gia Đình Bác Tư');
    $response->assertSee('Mừng ngày hai cháu thành gia lập thất!');
    $response->assertSee('Dạ chúng cháu cảm ơn gia đình bác Tư ạ!');
    $response->assertSee('In Sổ Kỷ Yếu / Lưu PDF', false);
});

test('non owner cannot export or print wishes of another wedding', function () {
    $stranger = User::factory()->create();

    $this->actingAs($stranger)->get(route('account.wishes.export', $this->invitation->id))->assertForbidden();
    $this->actingAs($stranger)->get(route('account.wishes.print', $this->invitation->id))->assertForbidden();
});
