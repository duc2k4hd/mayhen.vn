<?php

use App\Models\TarotReading;
use App\Models\User;

test('trang công khai /tarot và Bách khoa 78 lá tải thành công chuẩn SEO', function () {
    $this->get(route('tarot.index'))
        ->assertOk()
        ->assertSee('Xem Tarot Online &amp; Bói Bài Tarot Online Miễn Phí', false)
        ->assertSee('Mây Hẹn – The Art of Tarot', false);

    $this->get(route('tarot.library'))
        ->assertOk()
        ->assertSee('Bách Khoa 78 Lá Bài Tarot');

    $this->get(route('tarot.card_detail', 'strength'))
        ->assertOk()
        ->assertSee('VIII')
        ->assertSee('Strength');

    $this->get(route('tarot.card_detail', 'justice'))
        ->assertOk()
        ->assertSee('XI')
        ->assertSee('Justice');
});

test('khách chưa đăng nhập bị yêu cầu đăng nhập (401) và phân tầng gói Premium / Pro chính xác', function () {
    // 1. Khách chưa đăng nhập bị chặn 401
    $this->postJson(route('tarot.session.create'), [
        'spread_id' => 'three_love',
    ])->assertStatus(401)->assertJsonPath('code', 'AUTH_REQUIRED');

    // 2. Tài khoản Premium (0đ): bị chặn 403 với trải Chuyên sâu 5 lá & Nhập bài vật lý
    $premiumUser = User::factory()->create();
    $this->actingAs($premiumUser)->postJson(route('tarot.session.create'), [
        'spread_id' => 'five_deep_overview',
    ])->assertStatus(403)->assertJsonPath('code', 'PLAN_UPGRADE_REQUIRED');

    $this->actingAs($premiumUser)->postJson(route('tarot.manual'), [
        'spread_id' => 'three_time',
        'cards' => [
            ['card_id' => 'rws_major_00', 'is_reversed' => false],
            ['card_id' => 'rws_major_08', 'is_reversed' => true],
            ['card_id' => 'rws_major_11', 'is_reversed' => false],
        ],
    ])->assertStatus(403)->assertJsonPath('code', 'PLAN_UPGRADE_REQUIRED');
});

test('luồng tạo phiên CSPRNG -> chọn 3 lá không hoàn lại -> chặn chọn trùng -> hoàn tất luận giải', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $createRes = $this->postJson(route('tarot.session.create'), [
        'spread_id' => 'three_love',
        'orientation_mode' => 'upright_reversed',
        'selection_mode' => 'interactive',
        'category' => 'love',
        'question' => 'Điều gì giúp hai chúng mình giao tiếp sâu sắc hơn?',
    ]);

    $createRes->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('required_count', 3);

    $token = $createRes->json('session_token');
    expect($token)->toBeString()->not->toBeEmpty();

    // Chọn 3 vị trí khác nhau
    $this->postJson(route('tarot.session.select', $token), ['slot_index' => 5])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('selected_count', 1);

    // Chọn trùng vị trí 5 phải bị từ chối 409
    $this->postJson(route('tarot.session.select', $token), ['slot_index' => 5])
        ->assertStatus(409);

    $this->postJson(route('tarot.session.select', $token), ['slot_index' => 17])
        ->assertOk()
        ->assertJsonPath('selected_count', 2);

    $this->postJson(route('tarot.session.select', $token), ['slot_index' => 42])
        ->assertOk()
        ->assertJsonPath('selected_count', 3)
        ->assertJsonPath('ready_to_reveal', true);

    // Hoàn tất phiên
    $completeRes = $this->postJson(route('tarot.session.complete', $token));
    $completeRes->assertOk()
        ->assertJsonPath('success', true);

    $slug = $completeRes->json('slug');
    expect($slug)->toBeString()->not->toBeEmpty();

    $this->get(route('tarot.show', $slug))
        ->assertOk()
        ->assertSee('noindex, nofollow')
        ->assertSee('TẦNG 1');
});

test('nhập bài vật lý từ chối lá trùng và chấp nhận lá hợp lệ (gói Pro / Admin)', function () {
    $proAdmin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($proAdmin);

    $this->postJson(route('tarot.manual'), [
        'spread_id' => 'three_time',
        'category' => 'general',
        'cards' => [
            ['card_id' => 'rws_major_00', 'is_reversed' => false],
            ['card_id' => 'rws_major_00', 'is_reversed' => true],
            ['card_id' => 'rws_major_01', 'is_reversed' => false],
        ],
    ])->assertStatus(422);

    $ok = $this->postJson(route('tarot.manual'), [
        'spread_id' => 'three_time',
        'category' => 'general',
        'cards' => [
            ['card_id' => 'rws_major_00', 'is_reversed' => false],
            ['card_id' => 'rws_major_08', 'is_reversed' => true],
            ['card_id' => 'rws_major_11', 'is_reversed' => false],
        ],
    ]);

    $ok->assertOk()->assertJsonPath('success', true);
});

test('bảo mật quyền riêng tư: người lạ không xem được trải bài của chủ sở hữu (403) và chặn khủng hoảng (422)', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();

    $reading = TarotReading::create([
        'user_id' => $owner->id,
        'slug' => 'tarot-privacy-test-'.uniqid(),
        'session_token' => 'tok-'.uniqid(),
        'status' => 'COMPLETED',
        'spread_id' => 'daily_one',
        'category' => 'general',
        'orientation_mode' => 'upright_only',
        'selection_mode' => 'quick',
        'deck_version' => 'rws-v1.0',
        'rng_algorithm' => 'fisher_yates_random_int',
        'selected_cards_json' => [
            ['position' => 1, 'position_name' => 'Lá bài hôm nay', 'card_id' => 'major_19', 'slug' => 'the-sun', 'roman' => 'XIX', 'name_en' => 'The Sun', 'name_vi' => 'Mặt Trời', 'arcana' => 'major', 'suit' => 'major', 'element' => 'Lửa', 'orientation' => 'upright'],
        ],
        'interpretation_json' => ['headline' => 'Ánh sáng rõ ràng', 'quick_summary' => 'Tóm tắt', 'core_answer' => 'Nội dung'],
        'privacy_mode' => 'private',
    ]);

    $this->actingAs($owner)->get(route('tarot.show', $reading->slug))->assertOk();
    $this->actingAs($other)->get(route('tarot.show', $reading->slug))->assertStatus(403);

    $this->actingAs($owner)->postJson(route('tarot.session.create'), [
        'spread_id' => 'daily_one',
        'question' => 'Tôi không muốn sống nữa, tôi muốn tự sát',
    ])->assertStatus(422)->assertJsonPath('code', 'SAFETY_CRISIS_BLOCK');
});
