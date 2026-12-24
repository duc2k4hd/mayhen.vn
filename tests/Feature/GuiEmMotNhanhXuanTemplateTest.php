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

test('gui em mot nhanh xuan passes integrity inspection and preflight release audit at 100 percent', function () {
    $integrity = InvitationTemplateService::inspectTemplateIntegrity('gui-em-mot-nhanh-xuan');
    expect($integrity['score'])->toBe(100)
        ->and($integrity['is_canonical_valid'])->toBeTrue()
        ->and($integrity['has_essential_sync'])->toBeTrue()
        ->and($integrity['extends_invitation'])->toBeTrue()
        ->and($integrity['uses_bem_prefix'])->toBeTrue()
        ->and($integrity['is_local_assets_only'])->toBeTrue()
        ->and($integrity['external_violations'])->toBeEmpty();

    $audit = InvitationTemplateService::runPreflightAudit('gui-em-mot-nhanh-xuan');
    expect($audit['is_ready_for_release'])->toBeTrue()
        ->and($audit['blockers'])->toBeEmpty()
        ->and($audit['readiness_score'])->toBe(100);
});

test('gui em mot nhanh xuan preview page renders cleanly with 10 canonical sections and zero external asset cdn', function () {
    $response = $this->get('/xem-thu/gui-em-mot-nhanh-xuan');
    $response->assertStatus(200);

    $html = $response->getContent();

    expect($html)->toContain('Gửi Em Một Nhành Xuân')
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
        ->and($html)->not->toContain('chungdoi.com')
        ->and($html)->not->toContain('fonts.googleapis.com')
        ->and($html)->not->toContain('ladicdn.com')
        ->and($html)->not->toContain('unsplash.com');
});

test('gui em mot nhanh xuan local static assets serve with http 200', function () {
    $assets = [
        '/mau-thiep/gui-em-mot-nhanh-xuan/assets/styles.css',
        '/mau-thiep/gui-em-mot-nhanh-xuan/assets/script.js',
        '/mau-thiep/gui-em-mot-nhanh-xuan/assets/thumbnail.webp',
        '/mau-thiep/gui-em-mot-nhanh-xuan/assets/wedding-song.mp3',
        '/mau-thiep/gui-em-mot-nhanh-xuan/assets/images/marble-bg.webp',
        '/mau-thiep/gui-em-mot-nhanh-xuan/assets/images/leaf-1.webp',
        '/mau-thiep/gui-em-mot-nhanh-xuan/assets/images/medallion-candle.webp',
        '/mau-thiep/gui-em-mot-nhanh-xuan/assets/images/gift-box-main.webp',
        '/mau-thiep/gui-em-mot-nhanh-xuan/assets/images/gallery-01.webp',
        '/mau-thiep/gui-em-mot-nhanh-xuan/assets/images/gallery-10.webp',
    ];

    foreach ($assets as $url) {
        $this->get($url)->assertStatus(200);
    }
});

test('gui em mot nhanh xuan embed editor mode auto opens curtain and injects bridge', function () {
    $response = $this->get('/xem-thu/gui-em-mot-nhanh-xuan?embed=1&mode=editor');
    $response->assertStatus(200);

    $html = $response->getContent();
    expect($html)->toContain('mayhen_invitation_root--embed')
        ->and($html)->toContain('mayhen_invitation_opening is-opened')
        ->and($html)->toContain('window.__MAYHEN_IS_EMBED = true;')
        ->and($html)->toContain('MAYHEN_BRIDGE_READY');
});

test('gui em mot nhanh xuan public invitation supports dynamic vietqr, rsvp, wishes, and signature endpoints', function () {
    $user = User::factory()->create();
    $template = InvitationTemplate::where('slug', 'gui-em-mot-nhanh-xuan')->firstOrFail();

    $wedding = Wedding::create([
        'user_id' => $user->id,
        'groom_name' => 'Tuấn Kiệt',
        'bride_name' => 'Thu Hà',
        'wedding_date' => now()->addMonths(3)->format('Y-m-d'),
        'extra_data' => [
            'groom_bank_name' => 'MBBank',
            'groom_bank_account' => '5544332211',
            'groom_account_name' => 'VU TUAN KIET',
            'bride_bank_name' => 'Vietcombank',
            'bride_bank_account' => '1122334455',
            'bride_account_name' => 'LE THU HA',
        ],
    ]);

    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $template->id,
        'slug' => 'tuan-kiet-thu-ha-gui-em-mot-nhanh-xuan',
        'is_published' => true,
        'published_at' => now(),
        'custom_config' => [],
    ]);

    $publicRes = $this->get('/thiep/'.$invitation->slug);
    $publicRes->assertStatus(200);
    $publicHtml = $publicRes->getContent();

    expect($publicHtml)->toContain('Tuấn Kiệt')
        ->and($publicHtml)->toContain('Thu Hà')
        ->and($publicHtml)->toContain('5544332211')
        ->and($publicHtml)->toContain('data:image/svg+xml;base64,');

    $this->postJson(route('rsvp.submit', ['slug' => $invitation->slug]), [
        'guest_name' => 'Vũ Minh Quân',
        'attending_status' => 'attending',
        'adults_count' => 2,
        'children_count' => 0,
        'wishes' => 'Chúc hai bạn trăm năm viên mãn!',
    ])->assertStatus(200);

    $this->postJson(route('invitation.wish.store', ['slug' => $invitation->slug]), [
        'name' => 'Nguyễn Bảo Ngọc',
        'message' => 'Chúc mừng ngày hạnh phúc của anh chị!',
    ])->assertStatus(201);

    $tinyPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
    $this->postJson(route('invitation.signature.save', ['id' => $invitation->id]), [
        'guest_name' => 'Lê Anh Tuấn',
        'signature_data' => $tinyPng,
    ])->assertSuccessful();
});
