<?php

use App\Mail\CustomerResetPasswordMail;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\PlatformSetting;
use App\Models\PlatformSettingHistory;
use App\Models\User;
use App\Models\Wedding;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->admin = User::factory()->create([
        'email' => 'admin_brand_test@mayhen.vn',
        'role' => 'admin',
    ]);
});

test('brand name falls back cleanly to initial app name when admin setting is not stored yet', function () {
    PlatformSetting::where('group', PlatformSetting::GROUP_BRAND_SEO)
        ->where('key', 'brand_name')
        ->delete();
    PlatformSetting::invalidateBrandCaches();

    expect(PlatformSetting::getBrandName())->toBe('Mây Hẹn')
        ->and(PlatformSetting::getBrandNameUpper())->toBe('MÂY HẸN');
});

test('updating brand name in admin propagates immediately across public pages, docs, mail, opengraph svg and admin login', function () {
    $initialHome = $this->get(route('home'));
    $initialHome->assertOk();
    $initialEtag = $initialHome->headers->get('ETag');

    $customBrand = 'Ngọc Lan Atelier';
    $customBrandUpper = 'NGỌC LAN ATELIER';

    $updateResponse = $this->actingAs($this->admin)->put(
        route('admin.settings.platform.update', ['group' => PlatformSetting::GROUP_BRAND_SEO]),
        [
            'brand_name' => $customBrand,
            'tagline' => 'Nghệ thuật thiệp cưới độc bản',
        ]
    );

    $updateResponse->assertRedirect();
    $updateResponse->assertSessionHas('success');

    expect(PlatformSetting::getBrandName())->toBe($customBrand)
        ->and(config('app.name'))->toBe($customBrand);

    // 1. Trang chủ: title, meta, application-name, ETag mới và không lặp "Atelier Atelier"
    $homeResponse = $this->get(route('home'));
    $homeResponse->assertOk();
    $homeResponse->assertSee('<meta name="application-name" content="'.$customBrand.'">', false);
    $homeResponse->assertSee('<meta property="og:site_name" content="'.$customBrand.'">', false);
    $homeResponse->assertSee($customBrand);
    $homeResponse->assertDontSee($customBrand.' Atelier');
    expect($homeResponse->headers->get('ETag'))->not->toBe($initialEtag);

    // 2. Các trang công khai & xác thực khách hàng
    foreach ([
        route('templates.index'),
        route('pricing'),
        route('about'),
        route('contact'),
        route('docs.index'),
    ] as $url) {
        $res = $this->get($url);
        $res->assertOk();
        $res->assertSee('<meta name="application-name" content="'.$customBrand.'">', false);
        $res->assertSee($customBrand);
    }

    // 3. Trang đăng nhập & quên mật khẩu (guest)
    auth()->logout();
    $loginRes = $this->get(route('login'));
    $loginRes->assertOk();
    $loginRes->assertSee($customBrand);

    $forgotRes = $this->get(route('password.request'));
    $forgotRes->assertOk();
    $forgotRes->assertSee('<meta name="application-name" content="'.$customBrand.'">', false);
    $forgotRes->assertSee($customBrand);

    $adminLoginRes = $this->get(route('admin.login'));
    $adminLoginRes->assertOk();
    $adminLoginRes->assertSee('<meta name="application-name" content="'.$customBrand.'">', false);
    $adminLoginRes->assertSee($customBrand);

    // 4. OpenGraph SVG card
    $template = InvitationTemplate::first() ?? InvitationTemplate::create([
        'name' => 'Mẫu Kiểm Thử Brand',
        'slug' => 'mau-kiem-thu-brand-'.uniqid(),
        'thumbnail_url' => '/assets/client/images/template-placeholder.webp',
        'is_active' => true,
    ]);

    $coupleUser = User::factory()->create();
    $wedding = Wedding::create([
        'user_id' => $coupleUser->id,
        'groom_name' => 'Minh Khoa',
        'bride_name' => 'Thảo Vy',
        'wedding_date' => now()->addMonth()->toDateString(),
        'venue_name' => 'Grand Ballroom',
        'venue_address' => 'Hà Nội',
    ]);
    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $template->id,
        'slug' => 'khoa-vy-brand-'.uniqid(),
        'status' => 'published',
        'is_published' => true,
    ]);

    $svgRes = $this->get(route('invitation.share_card', $invitation->slug));
    $svgRes->assertOk();
    expect($svgRes->getContent())->toContain($customBrandUpper);

    // 5. Email đặt lại mật khẩu
    $mail = new CustomerResetPasswordMail($coupleUser, 'https://mayhen.vn/dat-lai-mat-khau/test-token');
    expect($mail->envelope()->subject)->toContain($customBrand);
    $renderedMail = $mail->render();
    expect($renderedMail)->toContain($customBrand)
        ->not->toContain('Mây Hẹn');
});

test('cached home page achieves zero database queries with custom admin brand name', function () {
    PlatformSetting::setValue(PlatformSetting::GROUP_BRAND_SEO, 'brand_name', 'Hoàng Kim Atelier');
    PlatformSetting::invalidateBrandCaches();

    // Làm ấm toàn bộ cache (bao gồm platform_setting_brand_seo_brand_name)
    $warmRes = $this->get(route('home'));
    $warmRes->assertOk();
    $warmRes->assertSee('Hoàng Kim Atelier');

    DB::flushQueryLog();
    DB::enableQueryLog();

    $cachedRes = $this->get(route('home'));
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    $cachedRes->assertOk();
    $cachedRes->assertSee('Hoàng Kim Atelier');
    expect($queries)->toHaveCount(0);
});

test('rolling back brand name in admin immediately restores previous brand and refreshes caches', function () {
    $this->actingAs($this->admin)->put(
        route('admin.settings.platform.update', ['group' => PlatformSetting::GROUP_BRAND_SEO]),
        ['brand_name' => 'Thương Hiệu Cũ']
    )->assertRedirect();

    $this->actingAs($this->admin)->put(
        route('admin.settings.platform.update', ['group' => PlatformSetting::GROUP_BRAND_SEO]),
        ['brand_name' => 'Thương Hiệu Mới']
    )->assertRedirect();

    expect(PlatformSetting::getBrandName())->toBe('Thương Hiệu Mới');

    $latestHistory = PlatformSettingHistory::where('group', PlatformSetting::GROUP_BRAND_SEO)
        ->where('key', 'brand_name')
        ->latest('id')
        ->firstOrFail();

    $this->actingAs($this->admin)->post(
        route('admin.settings.platform.rollback', ['historyId' => $latestHistory->id])
    )->assertRedirect();

    expect(PlatformSetting::getBrandName())->toBe('Thương Hiệu Cũ');

    $homeRes = $this->get(route('home'));
    $homeRes->assertOk();
    $homeRes->assertSee('Thương Hiệu Cũ');
    $homeRes->assertDontSee('Thương Hiệu Mới');
});
