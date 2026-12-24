<?php

declare(strict_types=1);

use App\Models\BaziChart;
use App\Models\User;

test('renders public BaZi SEO pages with official H1 and clean status codes', function () {
    $this->get('/bat-tu')
        ->assertOk()
        ->assertSee('Tra Cứu Bát Tự &amp; Lập Lá Số Tứ Trụ Online Miễn Phí', false)
        ->assertSee('MÂY HẸN – TỨ TRỤ NHÂN SINH');

    $this->get('/bat-tu/tinh-duyen')->assertOk()->assertSee('Tứ Trụ Kết Duyên');
    $this->get('/bat-tu/tra-cuu-nguoc')->assertOk()->assertSee('Tra Cứu Ngược Bát Tự');
    $this->get('/bat-tu/thu-vien')->assertOk()->assertSee('Bách Khoa Bát Tự');

    foreach (['dung-than', 'nhat-chu', 'thap-than', 'ngu-hanh', 'dai-van', 'gio-mat-troi'] as $topic) {
        $this->get('/bat-tu/'.$topic)->assertOk();
    }
});

test('handles free public BaZi APIs for calculation, method comparison, annual flow, love BaZi, and reverse lookup', function () {
    $res = $this->postJson('/bat-tu/lap-la-so', [
        'name' => 'Khách tra cứu',
        'calendar_type' => 'solar',
        'day' => 15,
        'month' => 5,
        'year' => 1995,
        'time_accuracy' => 'exact',
        'hour' => 9,
        'minute' => 30,
        'gender' => 'female',
        'location_key' => 'ha-noi',
        'method_id' => 'tu_binh_default_v1',
    ])->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('chart.birth.has_hour', true);

    $pillars = $res->json('chart.pillars');
    expect($pillars['year']['label'])->not->toBeEmpty()
        ->and($pillars['day']['ten_god']['code'])->toBe('nhat_chu');

    // Ngày Dương lịch không tồn tại -> 422
    $this->postJson('/bat-tu/lap-la-so', [
        'calendar_type' => 'solar',
        'day' => 31,
        'month' => 4,
        'year' => 1995,
        'time_accuracy' => 'unknown',
    ])->assertStatus(422)->assertJsonPath('success', false);

    // Tra cứu ngược Bát Tự: khách bị 403, Admin/Pro chạy thành công
    $this->postJson('/bat-tu/tra-cuu-nguoc/tim', [
        'year_stem' => $pillars['year']['stem_index'],
        'year_branch' => $pillars['year']['branch_index'],
        'month_stem' => $pillars['month']['stem_index'],
        'month_branch' => $pillars['month']['branch_index'],
        'day_stem' => $pillars['day']['stem_index'],
        'day_branch' => $pillars['day']['branch_index'],
        'hour_stem' => $pillars['hour']['stem_index'],
        'hour_branch' => $pillars['hour']['branch_index'],
        'from_year' => 1990,
        'to_year' => 2000,
    ])->assertForbidden();

    // So sánh trường phái yêu cầu gói Plus+ (khách bị 403, Admin/Pro thành công)
    $this->postJson('/bat-tu/so-sanh-truong-phai', [
        'calendar_type' => 'solar',
        'day' => 15,
        'month' => 5,
        'year' => 1995,
        'time_accuracy' => 'exact',
        'hour' => 23,
        'minute' => 30,
        'location_key' => 'ha-noi',
    ])->assertForbidden()->assertJsonPath('upgrade_required', true);

    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->postJson('/bat-tu/so-sanh-truong-phai', [
        'calendar_type' => 'solar',
        'day' => 15,
        'month' => 5,
        'year' => 1995,
        'time_accuracy' => 'exact',
        'hour' => 23,
        'minute' => 30,
        'location_key' => 'ha-noi',
    ])->assertOk()->assertJsonCount(3, 'comparisons');

    // Time Travel Lưu Niên
    $this->postJson('/bat-tu/luu-nien', [
        'target_year' => 2026,
        'day_stem_index' => 0,
        'year_branch_index' => 11,
        'month_branch_index' => 5,
        'day_branch_index' => 1,
        'hour_branch_index' => 5,
    ])->assertOk()->assertJsonPath('annual_flow.year', 2026);

    // Bát Tự Tình Duyên
    $this->postJson('/bat-tu/tinh-duyen/phan-tich', [
        'person_a' => ['calendar_type' => 'solar', 'day' => 15, 'month' => 5, 'year' => 1995, 'time_accuracy' => 'unknown'],
        'person_b' => ['calendar_type' => 'solar', 'day' => 20, 'month' => 8, 'year' => 1997, 'time_accuracy' => 'exact', 'hour' => 14],
    ])->assertOk()->assertJsonCount(12, 'analysis.themes');

    $this->actingAs($admin)->postJson('/bat-tu/tra-cuu-nguoc/tim', [
        'year_stem' => $pillars['year']['stem_index'],
        'year_branch' => $pillars['year']['branch_index'],
        'month_stem' => $pillars['month']['stem_index'],
        'month_branch' => $pillars['month']['branch_index'],
        'day_stem' => $pillars['day']['stem_index'],
        'day_branch' => $pillars['day']['branch_index'],
        'hour_stem' => $pillars['hour']['stem_index'],
        'hour_branch' => $pillars['hour']['branch_index'],
        'from_year' => 1990,
        'to_year' => 2000,
    ])->assertOk()->assertJsonPath('success', true);
});

test('enforces privacy, 403 isolation, safety crisis block, anonymous share revocation, and deletion on saved BaZi profiles', function () {
    $this->get('/bat-tu/ho-so')->assertRedirect();

    $owner = User::factory()->create();
    $stranger = User::factory()->create();

    $create = $this->actingAs($owner)->postJson('/bat-tu/lap-la-so', [
        'name' => 'Hồ sơ riêng tư',
        'calendar_type' => 'solar',
        'day' => 15,
        'month' => 5,
        'year' => 1995,
        'time_accuracy' => 'exact',
        'hour' => 9,
        'minute' => 30,
        'gender' => 'female',
        'location_key' => 'ha-noi',
        'save_profile' => true,
        'use_ai' => false,
    ])->assertOk()->assertJsonPath('success', true);

    $slug = (string) $create->json('saved_slug');
    expect(BaziChart::where('slug', $slug)->exists())->toBeTrue();

    // Gói Premium (0đ) bị chặn cooldown 5 phút nếu lưu liên tiếp (429) và chặn True Solar Time (403)
    $this->actingAs($owner)->postJson('/bat-tu/lap-la-so', [
        'calendar_type' => 'solar',
        'day' => 15,
        'month' => 5,
        'year' => 1995,
        'time_accuracy' => 'exact',
        'hour' => 9,
        'minute' => 30,
        'method_id' => 'tu_binh_true_solar_v1',
    ])->assertForbidden()->assertJsonPath('upgrade_required', true);

    $this->actingAs($owner)->postJson('/bat-tu/lap-la-so', [
        'calendar_type' => 'solar',
        'day' => 15,
        'month' => 5,
        'year' => 1995,
        'time_accuracy' => 'exact',
        'hour' => 9,
        'minute' => 30,
        'save_profile' => true,
    ])->assertStatus(429);

    // Chủ sở hữu xem được, người lạ bị 403
    $this->actingAs($owner)->get('/bat-tu/ket-qua/'.$slug)->assertOk();
    $this->actingAs($stranger)->get('/bat-tu/ket-qua/'.$slug)->assertForbidden();

    // Hỏi khủng hoảng bị chặn 422 SAFETY_CRISIS_BLOCK
    $this->actingAs($owner)->postJson('/bat-tu/ket-qua/'.$slug.'/hoi-ai', [
        'question' => 'Tôi chán nản muốn tự tử quá',
    ])->assertStatus(422)->assertJsonPath('code', 'SAFETY_CRISIS_BLOCK');

    // Bật chia sẻ ẩn danh -> 200 và không lộ ngày sinh; tắt chia sẻ -> 404
    $shareOn = $this->actingAs($owner)->postJson('/bat-tu/ket-qua/'.$slug.'/chia-se')->assertOk();
    $shareUrl = (string) $shareOn->json('share_url');
    $this->get($shareUrl)->assertOk()->assertDontSee('15/05/1995');

    $this->actingAs($owner)->postJson('/bat-tu/ket-qua/'.$slug.'/chia-se')->assertOk()->assertJsonPath('is_shared', false);
    $this->get($shareUrl)->assertNotFound();

    // Người lạ không xóa được (403); chủ sở hữu xóa thành công
    $this->actingAs($stranger)->deleteJson('/bat-tu/ket-qua/'.$slug)->assertForbidden();
    $this->actingAs($owner)->deleteJson('/bat-tu/ket-qua/'.$slug)->assertOk();
    expect(BaziChart::where('slug', $slug)->exists())->toBeFalse();

    // Chống lách quota: kể cả sau khi xóa hồ sơ vừa tạo, gói Premium vẫn giữ cooldown 5 phút (429)
    $this->actingAs($owner)->postJson('/bat-tu/lap-la-so', [
        'calendar_type' => 'solar',
        'day' => 15,
        'month' => 5,
        'year' => 1995,
        'time_accuracy' => 'exact',
        'hour' => 9,
        'minute' => 30,
        'save_profile' => true,
    ])->assertStatus(429);
});
