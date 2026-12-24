<?php

use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\Order;
use App\Models\Plan;
use App\Models\User;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makePlusCuratedUser(): User
{
    $plan = Plan::firstOrCreate(
        ['slug' => 'plus'],
        [
            'name' => 'Gói Plus',
            'price' => 99000,
            'duration_days' => 365,
            'max_invitations' => 5,
            'features' => ['AI Curated'],
            'is_active' => true,
        ]
    );

    $user = User::factory()->create(['role' => 'customer']);
    Order::create([
        'order_code' => 'MH'.strtoupper(substr(md5(uniqid('', true)), 0, 10)),
        'user_id' => $user->id,
        'plan_id' => $plan->id,
        'amount' => $plan->price,
        'status' => 'paid',
        'payment_method' => 'vietqr',
        'paid_at' => now(),
    ]);

    return $user;
}

function makeCuratedInvitationForTemplate(User $user, string $slug, bool $isSeven): Invitation
{
    $template = InvitationTemplate::firstOrCreate(
        ['slug' => $slug],
        [
            'name' => 'Mẫu '.$slug,
            'category' => 'editorial',
            'tier' => 'plus',
            'thumbnail_url' => "/mau-thiep/{$slug}/assets/thumbnail.webp",
            'demo_url' => "/xem-thu/{$slug}",
            'is_active' => true,
            'is_featured' => true,
        ]
    );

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

    return Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $template->id,
        'slug' => 'ai-exp-'.$slug.'-'.strtolower(substr(md5(uniqid('', true)), 0, 6)),
        'title' => 'Thiệp Cưới Minh Tuấn & Thu Hà',
        'custom_config' => [
            'is_curated' => true,
            'is_curated_seven' => $isSeven,
            'source_template_slug' => $slug,
            'style' => 'editorial',
            'color_theme' => 'sage-green',
            'curated_layout' => [
                'style' => 'editorial',
                'palette' => 'sage-green',
            ],
        ],
        'is_published' => true,
    ]);
}

test('switching 7 to 10 sections renders dresscode gift and ending on tinh-yeu-qua-tung-dong-thu', function () {
    $user = makePlusCuratedUser();
    $invitation = makeCuratedInvitationForTemplate($user, 'tinh-yeu-qua-tung-dong-thu', true);

    // Chế độ 7 mục: giữ nguyên story & timeline, ẩn 3 mục mở rộng dresscode, gift, ending
    $sevenRes = $this->actingAs($user)->get(route('invitation.show', ['slug' => $invitation->slug, 'embed' => 1]));
    $sevenRes->assertStatus(200);
    $sevenRes->assertSee('data-mayhen-section="hero"', false);
    $sevenRes->assertSee('data-mayhen-section="story"', false);
    $sevenRes->assertSee('data-mayhen-section="timeline"', false);
    $sevenRes->assertSee('data-mayhen-section="album"', false);
    $sevenRes->assertDontSee('id="SECTION_DRESSCODE"', false);
    $sevenRes->assertDontSee('id="SECTION_QR"', false);
    $sevenRes->assertDontSee('id="mayhen_section_ending"', false);
    // Luôn nạp presenter trong chế độ embed để lắng nghe lệnh AI trực tiếp
    $sevenRes->assertSee('native-crafting-presenter.js');

    // Chuyển sang 10 mục đầy đủ qua API customize
    $apiRes = $this->actingAs($user)->postJson("/api/curated/customize/{$invitation->id}", [
        'is_curated_seven' => false,
    ]);
    $apiRes->assertStatus(200)->assertJson([
        'success' => true,
        'is_curated_seven' => false,
    ]);

    // Tải chế độ expand_10: hiển thị đủ 3 mục mới mà KHÔNG bật rèm che toàn trang
    $tenRes = $this->actingAs($user)->get(route('invitation.show', [
        'slug' => $invitation->slug,
        'embed' => 1,
        'crafting_mode' => 'expand_10',
    ]));
    $tenRes->assertStatus(200);
    $tenRes->assertSee('mayhen_crafting_expand_preparing');
    $tenRes->assertDontSee('id="mayhenCraftingCurtain"', false);
    $tenRes->assertSee('id="SECTION_DRESSCODE"', false);
    $tenRes->assertSee('id="SECTION_QR"', false);
    $tenRes->assertSee('id="mayhen_section_ending"', false);
});

test('switching 7 to 10 sections works accurately on hanh-phuc-mang-ten-chung-minh and full crafting unlocks scroll', function () {
    $user = makePlusCuratedUser();
    $invitation = makeCuratedInvitationForTemplate($user, 'hanh-phuc-mang-ten-chung-minh', true);

    // Kiểm tra chế độ full crafting từ trang trắng có mở khóa cuộn và màn khởi động AI
    $craftRes = $this->actingAs($user)->get(route('invitation.show', [
        'slug' => $invitation->slug,
        'embed' => 1,
        'crafting' => 1,
    ]));
    $craftRes->assertStatus(200);
    $craftRes->assertSee('mayhen_is_crafting');
    $craftRes->assertSee('mayhen_crafting_preparing');
    $craftRes->assertSee('mayhenCraftingCurtain');
    $craftRes->assertSee('mayhen_curtain_orb');
    $craftRes->assertSee('overflow-y: auto !important;', false);
    $craftRes->assertSee('native-crafting-presenter.js');
    $craftRes->assertDontSee('mayhen_invitation_dresscode_card');

    // Mở rộng lên 10 mục -> xuất hiện đủ Dresscode, Gift, Signature/RSVP
    $this->actingAs($user)->postJson("/api/curated/customize/{$invitation->id}", [
        'is_curated_seven' => false,
    ])->assertStatus(200)->assertJson(['is_curated_seven' => false]);

    $expandedRes = $this->actingAs($user)->get(route('invitation.show', [
        'slug' => $invitation->slug,
        'embed' => 1,
    ]));
    $expandedRes->assertStatus(200);
    $expandedRes->assertSee('mayhen_invitation_dresscode_card');
    $expandedRes->assertSee('mayhen_invitation_gift_grid');
});
