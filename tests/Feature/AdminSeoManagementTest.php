<?php

use App\Models\SeoRedirect;
use App\Models\User;
use App\Services\SeoService;
use App\Services\SocialBannerService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create([
        'role' => 'admin',
    ]);
});

test('quan tri vien co the xem trung tam dieu hanh seo va bang kiem tra suc khoe', function () {
    $response = $this->actingAs($this->admin)->get(route('admin.seo.index'));

    $response->assertStatus(200);
    $response->assertSee('Trung Tâm Điều Hành SEO');
    $response->assertSee('Điểm Sức Khỏe SEO');
    $response->assertSee('Quản Lý Chuyển Hướng URL');
});

test('quan tri vien co the tao tuyen chuyen huong 301 moi', function () {
    $response = $this->actingAs($this->admin)->post(route('admin.seo.redirects.store'), [
        'source_path' => '/mau-thiep-cu',
        'target_url' => '/mau-thiep',
        'status_code' => 301,
        'note' => 'Chuyển URL cũ sang kho mẫu mới',
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('seo_redirects', [
        'source_path' => '/mau-thiep-cu',
        'target_url' => '/mau-thiep',
        'status_code' => 301,
        'is_active' => 1,
    ]);
});

test('thuat toan loop detection chan dung vong lap chuyen huong 2 diem A -> B -> A', function () {
    // Đã có tuyến A -> B
    SeoRedirect::create([
        'source_path' => '/trang-a',
        'target_url' => '/trang-b',
        'status_code' => 301,
        'is_active' => true,
    ]);

    // Thử tạo B -> A
    $hasLoop = SeoService::detectLoop('/trang-b', '/trang-a');
    expect($hasLoop)->toBeTrue();

    $response = $this->actingAs($this->admin)->post(route('admin.seo.redirects.store'), [
        'source_path' => '/trang-b',
        'target_url' => '/trang-a',
        'status_code' => 301,
    ]);

    $response->assertSessionHas('error');
    $this->assertDatabaseMissing('seo_redirects', [
        'source_path' => '/trang-b',
    ]);
});

test('thuat toan loop detection chan dung vong lap da diem A -> B -> C -> A', function () {
    SeoRedirect::create([
        'source_path' => '/trang-1',
        'target_url' => '/trang-2',
        'status_code' => 301,
        'is_active' => true,
    ]);

    SeoRedirect::create([
        'source_path' => '/trang-2',
        'target_url' => '/trang-3',
        'status_code' => 301,
        'is_active' => true,
    ]);

    // Thử tạo 3 -> 1
    $hasLoop = SeoService::detectLoop('/trang-3', '/trang-1');
    expect($hasLoop)->toBeTrue();
});

test('middleware tu dong chuyen huong 301 va tang luot hits khi khach truy cap url cu', function () {
    $redirect = SeoRedirect::create([
        'source_path' => '/link-thiep-cu',
        'target_url' => '/mau-thiep',
        'status_code' => 301,
        'hits' => 0,
        'is_active' => true,
    ]);

    $response = $this->get('/link-thiep-cu');

    $response->assertRedirect('/mau-thiep');
    $response->assertStatus(301);

    expect($redirect->fresh()->hits)->toBe(1);
    expect($redirect->fresh()->last_hit_at)->not->toBeNull();
});

test('quan tri vien co the xoa tuyen chuyen huong', function () {
    $redirect = SeoRedirect::create([
        'source_path' => '/link-xoa',
        'target_url' => '/trang-chu',
        'status_code' => 302,
    ]);

    $response = $this->actingAs($this->admin)->delete(route('admin.seo.redirects.destroy', $redirect->id));

    $response->assertRedirect();
    $this->assertDatabaseMissing('seo_redirects', [
        'id' => $redirect->id,
    ]);
});

test('quan tri vien co the xoa bo nho dem sitemap xml', function () {
    $response = $this->actingAs($this->admin)->post(route('admin.seo.clear_sitemap'));

    $response->assertRedirect();
    $response->assertSessionHas('success');
});

test('nguoi dung thuong khong the truy cap trung tam chi huy seo', function () {
    $user = User::factory()->create(['role' => 'client']);

    $response = $this->actingAs($user)->get(route('admin.seo.index'));

    $response->assertRedirect();
});

test('banner social 1200x600 dong bo 2 chieu giua admin module cong cu va trung tam seo', function () {
    $toolBannerUrl = '/storage/images/client/banners/tools/marriage-compatibility-social-1200x600-test.webp';

    // 1. Lưu ở trang công cụ /admin/marriage-compatibility
    $this->actingAs($this->admin)
        ->post(route('admin.tool_module.social_banner', ['moduleSlug' => 'marriage-compatibility']), [
            'banner_url' => $toolBannerUrl,
        ])
        ->assertRedirect();

    expect(SocialBannerService::getBanner('caoly'))->toBe($toolBannerUrl)
        ->and(SocialBannerService::getBanner('marriage_compatibility'))->toBe($toolBannerUrl);

    // 2. Trang SEO tổng hợp /admin/settings/seo hiển thị ngay banner đồng bộ ở cả 2 mục
    $seoResp = $this->actingAs($this->admin)->get(route('admin.seo.index'));
    $seoResp->assertOk();
    $seoResp->assertSee($toolBannerUrl, false);

    // 3. Trang khách /cao-ly-dau-hinh và /xem-tuoi-vo-chong xuất đúng thẻ og:image và twitter:image 1200x600
    foreach (['/cao-ly-dau-hinh', '/xem-tuoi-vo-chong'] as $publicPath) {
        $resp = $this->get($publicPath);
        $resp->assertOk();
        $resp->assertSee('<meta property="og:image" content="'.url($toolBannerUrl).'">', false);
        $resp->assertSee('<meta property="og:image:width" content="1200">', false);
        $resp->assertSee('<meta property="og:image:height" content="600">', false);
        $resp->assertSee('<meta name="twitter:image" content="'.url($toolBannerUrl).'">', false);
    }

    // 4. Sửa riêng banner cho Cao Ly ở /admin/settings/seo chỉ cập nhật caoly, không mất banner Xem Tuổi
    $customCaolyBanner = '/storage/images/client/banners/seo/caoly-custom-1200x600.webp';
    $this->actingAs($this->admin)
        ->post(route('admin.seo.social_banner', ['slotKey' => 'caoly']), [
            'banner_url' => $customCaolyBanner,
        ])
        ->assertRedirect();

    expect(SocialBannerService::getBanner('caoly'))->toBe($customCaolyBanner)
        ->and(SocialBannerService::getBanner('marriage_compatibility'))->toBe($toolBannerUrl);
});

test('cac trang seo blog, ve-may-hen, faq, dieu-khoan, bao-mat xuat dung banner og:image 1200x600 khong bi ghi de', function () {
    $bannerService = app(SocialBannerService::class);
    $slots = [
        'blog' => ['/cam-nang-cuoi', '/storage/images/client/banners/seo/blog-test-1200x600.webp'],
        'about' => ['/ve-may-hen', '/storage/images/client/banners/seo/about-test-1200x600.webp'],
        'faq' => ['/cau-hoi-thuong-gap', '/storage/images/client/banners/seo/faq-test-1200x600.webp'],
        'policies' => ['/dieu-khoan-dich-vu', '/storage/images/client/banners/seo/policy-test-1200x600.webp'],
    ];

    foreach ($slots as $slotKey => [$path, $bannerPath]) {
        $bannerService->saveBanner($slotKey, $bannerPath);
    }

    foreach ($slots as [$path, $bannerPath]) {
        $resp = $this->get($path);
        $resp->assertOk();
        $resp->assertSee('<meta property="og:image" content="'.url($bannerPath).'">', false);
        $resp->assertSee('<meta name="twitter:image" content="'.url($bannerPath).'">', false);
    }

    $privacyResp = $this->get('/chinh-sach-bao-mat');
    $privacyResp->assertOk();
    $privacyResp->assertSee('<meta property="og:image" content="'.url($slots['policies'][1]).'">', false);
});
