<?php

use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\Order;
use App\Models\Plan;
use App\Models\User;
use App\Models\Wedding;

beforeEach(function () {
    // Đảm bảo 4 mẫu gốc tồn tại trong DB
    $templates = [
        'hanh-phuc-mang-ten-chung-minh' => 'Hạnh Phúc Mang Tên Chúng Mình',
        'giua-muon-ngan-vi-sao' => 'Giữa Muôn Ngàn Vì Sao',
        'ngay-tinh-yeu-dom-hoa' => 'Ngày Tình Yêu Đơm Hoa',
        'tron-kiep-nay-ben-nhau' => 'Trọn Kiếp Này Bên Nhau',
    ];

    foreach ($templates as $slug => $name) {
        InvitationTemplate::firstOrCreate(
            ['slug' => $slug],
            [
                'name' => $name,
                'category' => 'luxury',
                'thumbnail_url' => "/mau-thiep/{$slug}/assets/thumbnail.webp",
                'demo_url' => "/xem-thu/{$slug}",
                'is_active' => true,
                'is_featured' => true,
            ]
        );
    }
});

function curatedProUser(): User
{
    $user = User::factory()->create();
    $plan = Plan::firstOrCreate(['slug' => 'pro'], ['name' => 'Gói Pro', 'price' => 299000, 'duration_days' => 730, 'max_invitations' => 10, 'features' => [], 'is_active' => true]);
    Order::create(['order_code' => 'MH'.uniqid(), 'user_id' => $user->id, 'plan_id' => $plan->id, 'amount' => $plan->price, 'status' => 'paid', 'payment_method' => 'vietqr', 'paid_at' => now()]);

    return $user;
}

test('curated preview renders real native template in embed mode without blank screen', function () {
    $user = curatedProUser();
    $template = InvitationTemplate::where('slug', 'hanh-phuc-mang-ten-chung-minh')->firstOrFail();

    $wedding = Wedding::create([
        'user_id' => $user->id,
        'groom_name' => 'Minh Tuấn',
        'bride_name' => 'Thu Hà',
        'wedding_date' => now()->addMonths(2)->format('Y-m-d'),
        'venue_name' => 'Trung Tâm Hội Nghị Trống Đồng Palace',
        'venue_address' => 'Số 72 Quán Sứ, Hoàn Kiếm, Hà Nội',
        'extra_data' => [
            'groom_father' => 'Ông Nguyễn Văn Hùng',
            'groom_mother' => 'Bà Lê Thị Thu',
            'bride_father' => 'Ông Trần Quốc Bảo',
            'bride_mother' => 'Bà Phạm Thị Mai',
        ],
    ]);

    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $template->id,
        'slug' => 'minh-tuan-va-thu-ha-live-test',
        'title' => 'Thiệp Cưới Minh Tuấn & Thu Hà',
        'custom_config' => [
            'is_curated' => true,
            'is_curated_seven' => true,
            'source_template_slug' => $template->slug,
            'color_theme' => 'ruby',
            'curated_layout' => [
                'style' => 'romantic',
                'palette' => 'ruby',
                'sections' => [
                    'hero' => 'variant_a',
                    'story' => 'variant_b',
                    'parents' => 'variant_c',
                    'countdown' => 'variant_b',
                    'events' => 'variant_a',
                    'timeline' => 'variant_b',
                    'album' => 'variant_a',
                ],
            ],
        ],
        'is_published' => true,
    ]);

    // 1. Kiểm tra màn hình preview chính (curated.preview)
    $previewResponse = $this->actingAs($user)->get(route('curated.preview', ['slug' => $invitation->slug]));
    $previewResponse->assertStatus(200);
    $previewResponse->assertSee('curatedPreviewIframe');
    $previewResponse->assertSee('embed=1');
    $previewResponse->assertSee('Hạnh Phúc Mang Tên Chúng Mình');
    $previewResponse->assertDontSee('mayhen-curated/sections');

    // 2. Kiểm tra trang thiệp khi nhúng trong iframe (embed=1) render đúng template nguồn thật
    $embedResponse = $this->get(route('invitation.show', ['slug' => $invitation->slug, 'embed' => 1]));
    $embedResponse->assertStatus(200);
    $embedResponse->assertSee('mayhen_embed_mode');
    $embedResponse->assertSee('Minh Tuấn');
    $embedResponse->assertSee('Thu Hà');
    // Phải render asset của template nguồn thật hanh-phuc-mang-ten-chung-minh
    $embedResponse->assertSee('/mau-thiep/hanh-phuc-mang-ten-chung-minh/');
    $embedResponse->assertDontSee('/mau-thiep/mayhen-curated/');

    // 3. Kiểm tra đúng 7 section (Hero, Story, Parents, Countdown, Events, Timeline, Album)
    // Ẩn Dresscode, Gift, RSVP/Signature khi ở chế độ 7 section
    $embedResponse->assertSee('data-mayhen-section="hero,couple"', false);
    $embedResponse->assertSee('data-mayhen-section="story"', false);
    $embedResponse->assertSee('data-mayhen-section="parents,groom_family,bride_family"', false);
    $embedResponse->assertSee('data-mayhen-section="countdown_calendar"', false);
    $embedResponse->assertSee('data-mayhen-section="events,wedding_event"', false);
    $embedResponse->assertSee('data-mayhen-section="timeline"', false);
    $embedResponse->assertSee('data-mayhen-section="album,gallery"', false);

    // Không render 3 section không được phép: Dresscode, Gift, Signature/RSVP
    $embedResponse->assertDontSee('mayhen_invitation_dresscode_card');
    $embedResponse->assertDontSee('Gợi Ý Trang Phục');
    $embedResponse->assertDontSee('mayhen_invitation_gift_grid');
    $embedResponse->assertDontSee('Hộp Mừng Cưới');
    $embedResponse->assertDontSee('mayhen_invitation_signature_pad_box');
    $embedResponse->assertDontSee('Dấu Ấn Kỷ Niệm');

    // 4. Kiểm tra trang thiệp ở chế độ dệt (crafting=1&embed=1)
    $craftingResponse = $this->get(route('invitation.show', ['slug' => $invitation->slug, 'crafting' => 1, 'embed' => 1]));
    $craftingResponse->assertStatus(200);
    $craftingResponse->assertSee('mayhen_is_crafting');
    $craftingResponse->assertSee('mayhenCraftingCurtain');
    $craftingResponse->assertSee('native-crafting-presenter.js');
    $craftingResponse->assertSee('mayhen_palette_ruby');
});

test('curated generation always binds to a native source template and never mayhen-curated', function () {
    $response = $this->actingAs(curatedProUser())->post(route('curated.generate'), [
        'groom_name' => 'Hoàng Nam',
        'bride_name' => 'Thanh Thảo',
        'style' => 'minimal',
        'palette' => 'sage-green',
        'wedding_date' => '2026-12-25',
    ]);

    $response->assertStatus(302);

    $invitation = Invitation::latest()->firstOrFail();
    expect($invitation->template->slug)->not->toBe('mayhen-curated');
    expect(['hanh-phuc-mang-ten-chung-minh', 'giua-muon-ngan-vi-sao', 'ngay-tinh-yeu-dom-hoa', 'tron-kiep-nay-ben-nhau'])->toContain($invitation->template->slug);

    // Mở trang xem thiệp thực tế
    $showResponse = $this->get(route('invitation.show', ['slug' => $invitation->slug]));
    $showResponse->assertStatus(200);
    $showResponse->assertSee('Hoàng Nam');
    $showResponse->assertSee('Thanh Thảo');
    $showResponse->assertDontSee('/mau-thiep/mayhen-curated/');
});

test('curated remix switches to alternative native source template while preserving palette and data', function () {
    $user = curatedProUser();
    $template = InvitationTemplate::where('slug', 'giua-muon-ngan-vi-sao')->firstOrFail();

    $wedding = Wedding::create([
        'user_id' => $user->id,
        'groom_name' => 'Gia Huy',
        'bride_name' => 'Bảo Trâm',
        'wedding_date' => '2026-11-20',
    ]);

    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $template->id,
        'slug' => 'gia-huy-va-bao-tram-remix-test',
        'title' => 'Thiệp Cưới Gia Huy & Bảo Trâm',
        'custom_config' => [
            'is_curated' => true,
            'is_curated_seven' => true,
            'source_template_slug' => 'giua-muon-ngan-vi-sao',
            'style' => 'romantic',
            'color_theme' => 'dusty-rose',
        ],
        'is_published' => true,
        'revision_id' => 1,
    ]);

    $response = $this->actingAs($user)->postJson("/api/curated/remix/{$invitation->id}");
    $response->assertStatus(200);
    $response->assertJson(['success' => true]);

    $invitation->refresh();
    expect($invitation->custom_config['color_theme'])->toBe('dusty-rose');
    expect($invitation->template->slug)->not->toBe('mayhen-curated');
});
