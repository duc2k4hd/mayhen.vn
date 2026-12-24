<?php

declare(strict_types=1);

use App\Models\CoupleCompatibilityReport;
use App\Models\User;

test('renders public Cao Ly and Marriage Compatibility SEO pages with official H1 headings', function () {
    $this->get('/cao-ly-dau-hinh')
        ->assertOk()
        ->assertSee('Xem Cao Ly Đầu Hình &amp; Xem Tuổi Vợ Chồng Online Miễn Phí', false);

    $this->get('/cao-ly-dau-hinh/bang-tra')->assertOk();
    $this->get('/cao-ly-dau-hinh/luc-canh')->assertOk();
    $this->get('/cao-ly-dau-hinh/canh-mui')->assertOk()->assertSee('Canh – Mùi');
    $this->get('/cao-ly-dau-hinh/khong-ton-tai')->assertNotFound();

    $this->get('/xem-tuoi-vo-chong')
        ->assertOk()
        ->assertSee('Xem Tuổi Vợ Chồng &amp; Tra Cứu Tuổi Kết Hôn Online Miễn Phí', false);
});

test('handles free guest compatibility lookup and protects private Sổ Nhân Duyên with fair plan quotas', function () {
    // Khách tra cứu miễn phí không cần đăng nhập
    $this->postJson('/xem-tuoi-vo-chong/phan-tich', [
        'husband_year' => 1990,
        'wife_year' => 1991,
        'wedding_year' => 2027,
    ])->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('analysis.cao_ly.id', 'CLDH-CANH-MUI')
        ->assertJsonPath('analysis.du_nien.code', 'luc_sat');

    // Khách cố lưu Sổ Nhân Duyên hoặc gọi AI -> 401
    $this->postJson('/xem-tuoi-vo-chong/phan-tich', [
        'husband_year' => 1990,
        'wife_year' => 1991,
        'save_report' => true,
    ])->assertStatus(401);

    $owner = User::factory()->create();
    $stranger = User::factory()->create();

    // Thành viên đăng nhập (Premium 0đ) lưu Sổ Nhân Duyên thành công
    $saved = $this->actingAs($owner)->postJson('/xem-tuoi-vo-chong/phan-tich', [
        'husband_name' => 'Minh Khang',
        'husband_year' => 1990,
        'wife_name' => 'Ngọc Lan',
        'wife_year' => 1991,
        'wedding_year' => 2027,
        'save_report' => true,
        'use_ai' => false,
    ])->assertOk()->assertJsonPath('success', true);

    $slug = (string) $saved->json('saved_slug');
    expect(CoupleCompatibilityReport::where('slug', $slug)->exists())->toBeTrue();

    // Chủ sở hữu xem được, người lạ bị 403
    $this->actingAs($owner)->get('/xem-tuoi-vo-chong/so-nhan-duyen/'.$slug)->assertOk();
    $this->actingAs($stranger)->get('/xem-tuoi-vo-chong/so-nhan-duyen/'.$slug)->assertForbidden();

    // Bật chia sẻ ẩn danh -> 200; tắt chia sẻ -> 404
    $shareOn = $this->actingAs($owner)->postJson('/xem-tuoi-vo-chong/so-nhan-duyen/'.$slug.'/chia-se')->assertOk();
    $shareUrl = (string) $shareOn->json('share_url');
    $this->get($shareUrl)->assertOk();

    $this->actingAs($owner)->postJson('/xem-tuoi-vo-chong/so-nhan-duyen/'.$slug.'/chia-se')->assertOk()->assertJsonPath('is_shared', false);
    $this->get($shareUrl)->assertNotFound();

    // Chặn câu hỏi khủng hoảng 422
    $this->actingAs($owner)->postJson('/xem-tuoi-vo-chong/so-nhan-duyen/'.$slug.'/hoi-ai', [
        'question' => 'Tôi tuyệt vọng muốn tự tử quá',
    ])->assertStatus(422)->assertJsonPath('code', 'SAFETY_CRISIS_BLOCK');

    // Xóa sổ và kiểm chứng chống lách cooldown 5 phút của gói Premium (429)
    $this->actingAs($stranger)->deleteJson('/xem-tuoi-vo-chong/so-nhan-duyen/'.$slug)->assertForbidden();
    $this->actingAs($owner)->deleteJson('/xem-tuoi-vo-chong/so-nhan-duyen/'.$slug)->assertOk();

    $this->actingAs($owner)->postJson('/xem-tuoi-vo-chong/phan-tich', [
        'husband_year' => 1990,
        'wife_year' => 1991,
        'save_report' => true,
    ])->assertStatus(429);
});
