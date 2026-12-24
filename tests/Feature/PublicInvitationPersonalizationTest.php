<?php

use App\Models\Guest;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingWish;

beforeEach(function () {
    $this->template = InvitationTemplate::where('slug', 'giua-muon-ngan-vi-sao')->first();
    if (! $this->template) {
        $this->template = InvitationTemplate::create([
            'name' => 'Giữa Muôn Ngàn Vì Sao',
            'slug' => 'giua-muon-ngan-vi-sao',
            'thumbnail_url' => '/assets/client/images/hero-default.webp',
            'is_active' => true,
            'current_version' => 'v1',
            'default_config' => ['tier' => 'free'],
        ]);
    }

    $this->owner = User::factory()->create();

    $this->wedding = Wedding::create([
        'user_id' => $this->owner->id,
        'groom_name' => 'Tuấn Kiệt',
        'bride_name' => 'Mỹ Duyên',
        'wedding_date' => now()->addDays(30)->toDateString(),
    ]);

    $this->invitation = Invitation::create([
        'wedding_id' => $this->wedding->id,
        'template_id' => $this->template->id,
        'slug' => 'tuan-kiet-my-duyen-personalize',
        'is_published' => true,
    ]);
});

test('visitor with token sees personalized guest name and salutation on invitation', function () {
    $guest = Guest::create([
        'wedding_id' => $this->wedding->id,
        'name' => 'Anh Long & Chị Mai',
        'salutation' => 'Thương mời',
        'expected_attendees' => 2,
        'guest_token' => 'token-long-mai-vip',
    ]);

    $response = $this->get(route('invitation.show', [
        'slug' => $this->invitation->slug,
        'token' => $guest->guest_token,
    ]));

    $response->assertOk();
    $response->assertSee('Anh Long & Chị Mai');
    $response->assertSee('Thương mời');
});

test('guest without token sees default respectful greeting', function () {
    $response = $this->get(route('invitation.show', [
        'slug' => $this->invitation->slug,
    ]));

    $response->assertOk();
    $response->assertSee('Quý Khách');
});

test('visitor sees bride and groom reply to approved wish in guestbook section', function () {
    $approvedWish = WeddingWish::create([
        'wedding_id' => $this->wedding->id,
        'name' => 'Người Bạn Thân Thiết',
        'message' => 'Chúc hai bạn trăm năm viên mãn!',
        'reply' => 'Tụi mình cảm ơn bạn rất nhiều nhé!',
        'replied_at' => now(),
        'is_approved' => true,
    ]);

    $hiddenWish = WeddingWish::create([
        'wedding_id' => $this->wedding->id,
        'name' => 'Người Lạ Khiếm Nhã',
        'message' => 'Lời chúc này đã bị tạm ẩn',
        'is_approved' => false,
    ]);

    $response = $this->get(route('invitation.show', [
        'slug' => $this->invitation->slug,
    ]));

    $response->assertOk();
    $response->assertSee('Người Bạn Thân Thiết');
    $response->assertSee('Chúc hai bạn trăm năm viên mãn!');
    $response->assertSee('Phản hồi từ Cô Dâu');
    $response->assertSee('Tụi mình cảm ơn bạn rất nhiều nhé!');

    // Lời chúc bị ẩn không được xuất hiện
    $response->assertDontSee('Lời chúc này đã bị tạm ẩn');
});
