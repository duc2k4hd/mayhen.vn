<?php

use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;

beforeEach(function () {
    $this->template = InvitationTemplate::create([
        'name' => 'Mẫu Thiệp Tinh Hoa Cài Đặt',
        'slug' => 'mau-tinh-hoa-settings-test',
        'thumbnail_url' => '/assets/client/images/hero-default.webp',
        'is_active' => true,
        'current_version' => 'v1',
        'default_config' => ['tier' => 'free'],
    ]);

    $this->owner = User::factory()->create([
        'name' => 'Võ Minh Trí',
        'email' => 'tri@example.com',
    ]);

    $this->wedding = Wedding::create([
        'user_id' => $this->owner->id,
        'groom_name' => 'Minh Trí',
        'bride_name' => 'Thanh Thảo',
        'wedding_date' => '2026-11-20',
    ]);

    $this->invitation = Invitation::create([
        'wedding_id' => $this->wedding->id,
        'template_id' => $this->template->id,
        'slug' => 'tri-thao-wedding-test',
        'title' => 'Thiệp Cưới Minh Trí & Thanh Thảo',
        'is_published' => true,
        'custom_config' => [
            'allow_wishes' => true,
            'allow_rsvp' => true,
        ],
    ]);
});

test('owner can view invitation settings page with current data', function () {
    $response = $this->actingAs($this->owner)->get(route('account.invitations.settings', $this->invitation->id));

    $response->assertOk();
    $response->assertSee('Minh Trí');
    $response->assertSee('Thanh Thảo');
    $response->assertSee('Đường dẫn thiệp cưới trực tuyến (Slug)');
    $response->assertSee('value="tri-thao-wedding-test"', false);
    $response->assertSee('Bảo Mật Riêng Tư Bằng Mật Mã');
    $response->assertSee('Âm Nhạc Nền Thiệp Cưới');
    $response->assertSee('Nhân Bản Mẫu Thiệp Này');
});

test('stranger cannot access invitation settings of another user', function () {
    $stranger = User::factory()->create();

    $this->get(route('account.invitations.settings', $this->invitation->id))->assertRedirect(route('login'));
    $this->actingAs($stranger)->get(route('account.invitations.settings', $this->invitation->id))->assertNotFound();
});

test('owner can update invitation slug, password and interactive controls', function () {
    $response = $this->actingAs($this->owner)->post(route('account.invitations.settings.update', $this->invitation->id), [
        'slug' => 'tri-thao-2026-vip',
        'title' => 'Thiệp Cưới Báo Hỷ',
        'is_published' => '1',
        'password' => '2026',
        'allow_wishes' => '1',
        'allow_rsvp' => '1',
        'rsvp_deadline' => '2026-11-15',
        'music_url' => 'https://mayhen.vn/storage/musics/until-i-found-you.mp3',
        'music_autoplay' => '1',
        'og_title' => 'Mời bạn tới dự đám cưới Trí & Thảo',
        'og_description' => 'Trân trọng kính mời bạn đến chung vui!',
    ]);

    $response->assertRedirect(route('account.invitations.settings', $this->invitation->id));
    $response->assertSessionHas('success');

    $this->invitation->refresh();
    expect($this->invitation->slug)->toBe('tri-thao-2026-vip');
    expect($this->invitation->title)->toBe('Thiệp Cưới Báo Hỷ');
    expect($this->invitation->is_published)->toBeTrue();

    $config = $this->invitation->custom_config;
    expect($config['password'])->toBe('2026');
    expect($config['rsvp_deadline'])->toBe('2026-11-15');
    expect($config['music_url'])->toBe('https://mayhen.vn/storage/musics/until-i-found-you.mp3');
    expect($config['og_title'])->toBe('Mời bạn tới dự đám cưới Trí & Thảo');
});

test('slug update validates format and uniqueness', function () {
    $otherWedding = Wedding::create([
        'user_id' => $this->owner->id,
        'groom_name' => 'Chú Rể Khác',
        'bride_name' => 'Cô Dâu Khác',
        'wedding_date' => '2026-12-01',
    ]);
    Invitation::create([
        'wedding_id' => $otherWedding->id,
        'template_id' => $this->template->id,
        'slug' => 'slug-da-ton-tai',
    ]);

    // Trùng slug
    $resDup = $this->actingAs($this->owner)->post(route('account.invitations.settings.update', $this->invitation->id), [
        'slug' => 'slug-da-ton-tai',
    ]);
    $resDup->assertSessionHasErrors('slug');

    // Slug có ký tự cấm (khoảng trắng, ký tự đặc biệt)
    $resInvalid = $this->actingAs($this->owner)->post(route('account.invitations.settings.update', $this->invitation->id), [
        'slug' => 'slug có dấu cách!',
    ]);
    $resInvalid->assertSessionHasErrors('slug');
});

test('password protected invitation requires pin code for visitors but allows owner', function () {
    // Đặt mật mã bảo vệ '8888' cho thiệp
    $this->invitation->update([
        'custom_config' => [
            'password' => '8888',
        ],
    ]);

    // 1. Khách vãng lai chưa nhập mật mã -> hiển thị trang nhập mật mã
    $resVisitor = $this->get(route('invitation.show', $this->invitation->slug));
    $resVisitor->assertOk();
    $resVisitor->assertSee('THIỆP CƯỚI RIÊNG TƯ');
    $resVisitor->assertSee('Mở Thiệp Cưới');

    // 2. Khách nhập sai mật mã
    $resWrong = $this->post(route('invitation.unlock', $this->invitation->slug), [
        'password' => '1234',
    ]);
    $resWrong->assertRedirect();
    $resWrong->assertSessionHas('password_error');

    // 3. Khách nhập đúng mật mã -> lưu session mở khóa
    $resCorrect = $this->post(route('invitation.unlock', $this->invitation->slug), [
        'password' => '8888',
    ]);
    $resCorrect->assertRedirect(route('invitation.show', $this->invitation->slug));

    // Truy cập lại với session mở khóa -> xem được thiệp
    $resUnlocked = $this->get(route('invitation.show', $this->invitation->slug));
    $resUnlocked->assertOk();
    $resUnlocked->assertDontSee('THIỆP CƯỚI RIÊNG TƯ');

    // 4. Chủ sở hữu thiệp truy cập trực tiếp không cần nhập mật mã
    session()->forget("unlocked_invitation_{$this->invitation->id}");
    $resOwner = $this->actingAs($this->owner)->get(route('invitation.show', $this->invitation->slug));
    $resOwner->assertOk();
    $resOwner->assertDontSee('THIỆP CƯỚI RIÊNG TƯ');
});

test('owner can duplicate an invitation to create a backup or variant', function () {
    $response = $this->actingAs($this->owner)->post(route('account.invitations.duplicate', $this->invitation->id));

    $response->assertRedirect(route('account.invitations'));
    $response->assertSessionHas('success');

    // Thiệp mới được tạo trong database
    $cloned = Invitation::where('wedding_id', $this->wedding->id)
        ->where('id', '!=', $this->invitation->id)
        ->first();

    expect($cloned)->not->toBeNull();
    expect($cloned->slug)->toContain('tri-thao-wedding-test-sao-chep-');
    expect($cloned->is_published)->toBeFalse();
    expect($cloned->template_id)->toBe($this->template->id);
});

test('owner can delete an invitation', function () {
    $invitationToDelete = Invitation::create([
        'wedding_id' => $this->wedding->id,
        'template_id' => $this->template->id,
        'slug' => 'thiep-xoa-ngay',
    ]);

    $response = $this->actingAs($this->owner)->delete(route('account.invitations.destroy', $invitationToDelete->id));

    $response->assertRedirect(route('account.invitations'));
    $response->assertSessionHas('success');

    // Xóa mềm: khách không còn thấy, admin vẫn giữ hồ sơ.
    $this->assertSoftDeleted('invitations', ['id' => $invitationToDelete->id]);
});
