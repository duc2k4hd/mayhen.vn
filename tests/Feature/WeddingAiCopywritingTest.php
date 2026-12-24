<?php

use App\Models\AiUsageLog;
use App\Models\User;
use App\Models\Wedding;
use App\Services\WeddingAiCopywritingService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// Các API viết lời bắt buộc đăng nhập (tốn chi phí AI).
beforeEach(fn () => $this->actingAs(User::factory()->create()));

test('guest or user can request wedding invitation wording suggestions with diverse host types and tones', function () {
    $response = $this->postJson(route('api.ai.invitations'), [
        'groom_name' => 'Minh Nhật',
        'bride_name' => 'Hải Đăng',
        'host_type' => 'parents_both',
        'tone' => 'formal',
        'additional_note' => 'Tiệc thân mật tại tư gia',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'couple' => 'Minh Nhật & Hải Đăng',
        ])
        ->assertJsonStructure([
            'success',
            'couple',
            'options' => [
                '*' => ['id', 'tag', 'title', 'subtitle', 'content'],
            ],
            'tokens',
            'cost_vnd',
        ]);

    $data = $response->json();
    expect($data['options'])->toHaveCount(3);
    expect($data['options'][0]['content'])->toContain('Minh Nhật & Hải Đăng');
    expect($data['options'][0]['content'])->toContain('Hai bên gia đình');
});

test('it generates modern tone wedding invitation for couple hosting', function () {
    $response = $this->postJson(route('api.ai.invitations'), [
        'groom_name' => 'Tuấn Kiệt',
        'bride_name' => 'Thảo My',
        'host_type' => 'couple',
        'tone' => 'modern',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'couple' => 'Tuấn Kiệt & Thảo My',
        ]);

    $data = $response->json();
    expect($data['options'][0]['content'])->toContain('Tuấn Kiệt & Thảo My');
    expect($data['options'][0]['tag'])->toContain('Hiện Đại & Tinh Tế');
});

test('it blocks inappropriate or offensive keywords in wedding invitation prompt', function () {
    // 1. Kiểm tra lớp phòng vệ NoProfanity của Form Request
    $response = $this->postJson(route('api.ai.invitations'), [
        'groom_name' => 'Minh Nhật',
        'bride_name' => 'Hải Đăng',
        'additional_note' => 'Sắp ly hôn nhưng vẫn tổ chức đám cưới',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['additional_note']);

    // 2. Kiểm tra lớp phòng vệ Brand Safety Guardrails nội tại của Service
    $service = app(WeddingAiCopywritingService::class);
    $result = $service->suggestInvitations([
        'groom_name' => 'Minh Nhật',
        'bride_name' => 'Hải Đăng',
        'additional_note' => 'chửi bới ly hôn',
    ]);

    expect($result['success'])->toBeFalse();
    expect($result['message'])->toContain('từ khóa nhạy cảm');
});

test('it generates thank you notes for guests and close friends', function () {
    $response = $this->postJson(route('api.ai.thank_you'), [
        'groom_name' => 'Gia Huy',
        'bride_name' => 'Bảo Trâm',
        'audience' => 'close_friends',
        'tone' => 'heartfelt',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'couple' => 'Gia Huy & Bảo Trâm',
        ]);

    $data = $response->json();
    expect($data['options'])->toHaveCount(3);
    expect($data['options'][0]['content'])->toContain('Gia Huy & Bảo Trâm');
    expect($data['options'][0]['tag'])->toContain('Bạn Bè');
});

test('it generates wedding intro speech and romantic milestones', function () {
    $response = $this->postJson(route('api.ai.introduction'), [
        'groom_name' => 'Việt Anh',
        'bride_name' => 'Phương Linh',
        'milestones' => 'Gặp nhau tại Thư viện Quốc Gia năm 2020',
        'style' => 'editorial',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'couple' => 'Việt Anh & Phương Linh',
        ]);

    $data = $response->json();
    expect($data['options'])->toHaveCount(3);
    expect($data['options'][0]['content'])->toContain('Gặp nhau tại Thư viện Quốc Gia năm 2020');
});

test('it polishes text, normalizes punctuation and fixes vietnamese spelling errors to quiet luxury standard', function () {
    $rawText = 'chào ,bạn chúng tôi suy nghỉ chân trọng mời đến ăn cơm tại đám cưới .nhớ đi đúng giờ';

    $response = $this->postJson(route('api.ai.polish'), [
        'text' => $rawText,
        'style' => 'quiet_luxury',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
        ]);

    $data = $response->json();
    expect($data['improvements_count'])->toBeGreaterThan(0);
    // Sửa chính tả
    expect($data['polished'])->toContain('suy nghĩ');
    expect($data['polished'])->toContain('trân trọng');
    // Nâng cấp Quiet Luxury
    expect($data['polished'])->toContain('kính mời Quý khách đến chung vui bữa tiệc thân mật');
    expect($data['polished'])->toContain('sự hiện diện đúng giờ của Quý khách');
    // Chuẩn hóa dấu câu
    expect($data['polished'])->not->toContain(' ,');
});

test('it translates wedding content to english while preserving personal entities 100%', function () {
    $text = 'Trân trọng kính mời đến tham dự lễ thành hôn của Hoàng Nam & Khánh Linh tại Grand Palace.';

    $response = $this->postJson(route('api.ai.translate'), [
        'text' => $text,
        'target_lang' => 'en',
        'preserve_entities' => ['Hoàng Nam', 'Khánh Linh', 'Grand Palace'],
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'target_lang' => 'en',
            'target_lang_name' => 'Tiếng Anh',
        ]);

    $data = $response->json();
    // Bắt buộc bảo toàn 100% tên người và địa danh
    expect($data['translated_text'])->toContain('Hoàng Nam');
    expect($data['translated_text'])->toContain('Khánh Linh');
    expect($data['translated_text'])->toContain('Grand Palace');
    expect($data['preserved_items'])->toEqual(['Hoàng Nam', 'Khánh Linh', 'Grand Palace']);
});

test('it translates wedding content to chinese and korean correctly', function () {
    $text = 'Kính mời Quý khách đến tham dự lễ thành hôn.';

    $responseZh = $this->postJson(route('api.ai.translate'), [
        'text' => $text,
        'target_lang' => 'zh',
    ]);
    $responseZh->assertOk();
    expect($responseZh->json('translated_text'))->toContain('婚礼');

    $responseKo = $this->postJson(route('api.ai.translate'), [
        'text' => $text,
        'target_lang' => 'ko',
    ]);
    $responseKo->assertOk();
    expect($responseKo->json('translated_text'))->toContain('결혼');
});

test('it logs ai usage into ai_usage_logs table with user and token cost', function () {
    $user = User::factory()->create();
    $wedding = Wedding::create([
        'user_id' => $user->id,
        'groom_name' => 'Văn Đức',
        'bride_name' => 'Nhật Linh',
        'wedding_date' => now()->addMonths(2),
        'status' => 'draft',
    ]);

    $this->actingAs($user)->postJson(route('api.ai.invitations'), [
        'groom_name' => 'Văn Đức',
        'bride_name' => 'Nhật Linh',
        'wedding_id' => $wedding->id,
    ])->assertOk();

    $this->assertDatabaseHas('ai_usage_logs', [
        'user_id' => $user->id,
        'wedding_id' => $wedding->id,
        'feature_name' => 'wedding_copywriting',
        'provider' => 'gemini-1.5-flash',
        'status' => 'success',
        'user_action' => 'generated_invitation',
    ]);

    $log = AiUsageLog::where('user_id', $user->id)->latest('id')->first();
    expect($log)->not->toBeNull();
    expect($log->total_tokens)->toBeGreaterThan(0);
    expect((float) $log->cost_vnd)->toBeGreaterThan(0);
});
