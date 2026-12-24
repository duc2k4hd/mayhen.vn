<?php

use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;
use App\Services\InvitationTemplateService;
use Database\Seeders\InvitationTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(InvitationTemplateSeeder::class);
});

test('xuan sang tinh vua chom passes integrity inspection and preflight release audit at 100 percent', function () {
    $integrity = InvitationTemplateService::inspectTemplateIntegrity('xuan-sang-tinh-vua-chom');
    expect($integrity['score'])->toBe(100)
        ->and($integrity['is_canonical_valid'])->toBeTrue()
        ->and($integrity['has_essential_sync'])->toBeTrue()
        ->and($integrity['extends_invitation'])->toBeTrue()
        ->and($integrity['uses_bem_prefix'])->toBeTrue()
        ->and($integrity['is_local_assets_only'])->toBeTrue()
        ->and($integrity['external_violations'])->toBeEmpty();

    $audit = InvitationTemplateService::runPreflightAudit('xuan-sang-tinh-vua-chom');
    expect($audit['is_ready_for_release'])->toBeTrue()
        ->and($audit['blockers'])->toBeEmpty()
        ->and($audit['readiness_score'])->toBe(100);
});

test('xuan sang tinh vua chom preview page renders cleanly with 10 canonical sections and zero external asset cdn', function () {
    $response = $this->get('/xem-thu/xuan-sang-tinh-vua-chom');
    $response->assertStatus(200);

    $html = $response->getContent();

    expect($html)->toContain('Xuân Sang Tình Vừa Chớm')
        ->and($html)->toContain('data-mayhen-section="hero"')
        ->and($html)->toContain('data-mayhen-section="story"')
        ->and($html)->toContain('data-mayhen-section="parents"')
        ->and($html)->toContain('data-mayhen-section="countdown_calendar"')
        ->and($html)->toContain('data-mayhen-section="events"')
        ->and($html)->toContain('data-mayhen-section="timeline"')
        ->and($html)->toContain('data-mayhen-section="dresscode"')
        ->and($html)->toContain('data-mayhen-section="album"')
        ->and($html)->toContain('data-mayhen-section="gift"')
        ->and($html)->toContain('data-mayhen-section="ending"')
        ->and($html)->toContain('data-mayhen-audio')
        ->and($html)->toContain('data-sync-target="groom_name"')
        ->and($html)->toContain('data-sync-target="bride_name"')
        ->and($html)->toContain('data-sync-target="groom_bank_account"')
        ->and($html)->toContain('data-sync-target="bride_bank_account"')
        ->and($html)->toContain('data-sync-target="gallery.9"')
        ->and($html)->not->toContain('taothiep.net')
        ->and($html)->not->toContain('fonts.googleapis.com')
        ->and($html)->not->toContain('ladicdn.com')
        ->and($html)->not->toContain('unsplash.com');
});

test('xuan sang tinh vua chom local static assets serve with http 200', function () {
    $assets = [
        '/mau-thiep/xuan-sang-tinh-vua-chom/assets/styles.css',
        '/mau-thiep/xuan-sang-tinh-vua-chom/assets/script.js',
        '/mau-thiep/xuan-sang-tinh-vua-chom/assets/thumbnail.webp',
        '/mau-thiep/xuan-sang-tinh-vua-chom/assets/wedding-song.mp3',
        '/mau-thiep/xuan-sang-tinh-vua-chom/assets/images/paper-bg.webp',
        '/mau-thiep/xuan-sang-tinh-vua-chom/assets/images/hero-double-happiness.webp',
        '/mau-thiep/xuan-sang-tinh-vua-chom/assets/images/gallery-01.webp',
        '/mau-thiep/xuan-sang-tinh-vua-chom/assets/images/gallery-10.webp',
    ];

    foreach ($assets as $url) {
        $this->get($url)->assertStatus(200);
    }
});

test('xuan sang tinh vua chom embed editor mode auto opens curtain and injects bridge', function () {
    $response = $this->get('/xem-thu/xuan-sang-tinh-vua-chom?embed=1&mode=editor');
    $response->assertStatus(200);

    $html = $response->getContent();
    expect($html)->toContain('mayhen_invitation_root--embed')
        ->and($html)->toContain('mayhen_invitation_opening is-opened')
        ->and($html)->toContain('window.__MAYHEN_IS_EMBED = true;')
        ->and($html)->toContain('MAYHEN_BRIDGE_READY');
});

test('xuan sang tinh vua chom public invitation supports dynamic vietqr, rsvp, wishes, and signature endpoints', function () {
    $user = User::factory()->create();
    $template = InvitationTemplate::where('slug', 'xuan-sang-tinh-vua-chom')->firstOrFail();

    $wedding = Wedding::create([
        'user_id' => $user->id,
        'groom_name' => 'Minh Nhật',
        'bride_name' => 'Thanh Trúc',
        'wedding_date' => now()->addMonths(3)->format('Y-m-d'),
        'extra_data' => [
            'groom_bank_name' => 'MBBank',
            'groom_bank_account' => '9988776655',
            'groom_account_name' => 'TRAN MINH NHAT',
            'bride_bank_name' => 'Vietcombank',
            'bride_bank_account' => '1122334455',
            'bride_account_name' => 'LE THANH TRUC',
        ],
    ]);

    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $template->id,
        'slug' => 'minh-nhat-thanh-truc-xuan-sang',
        'is_published' => true,
        'published_at' => now(),
        'custom_config' => [],
    ]);

    $publicRes = $this->get('/thiep/'.$invitation->slug);
    $publicRes->assertStatus(200);
    $publicHtml = $publicRes->getContent();

    expect($publicHtml)->toContain('Minh Nhật')
        ->and($publicHtml)->toContain('Thanh Trúc')
        ->and($publicHtml)->toContain('9988776655')
        ->and($publicHtml)->toContain('data:image/svg+xml;base64,');

    // Test RSVP submission
    $this->postJson(route('rsvp.submit', ['slug' => $invitation->slug]), [
        'guest_name' => 'Nguyễn Hoàng Nam',
        'attending_status' => 'attending',
        'adults_count' => 2,
        'children_count' => 1,
        'wishes' => 'Chúc hai bạn trăm năm hạnh phúc!',
    ])->assertStatus(200);

    // Test Wish submission
    $this->postJson(route('invitation.wish.store', ['slug' => $invitation->slug]), [
        'name' => 'Lê Minh Anh',
        'message' => 'Chúc mừng ngày chung đôi thật rạng rỡ!',
    ])->assertStatus(201);

    // Test Signature submission
    $tinyPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
    $this->postJson(route('invitation.signature.save', ['id' => $invitation->id]), [
        'guest_name' => 'Trần Khánh Linh',
        'signature_data' => $tinyPng,
    ])->assertSuccessful();
});
