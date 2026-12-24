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

test('mam trau do chu duyen passes integrity inspection and preflight release audit at 100 percent', function () {
    $integrity = InvitationTemplateService::inspectTemplateIntegrity('mam-trau-do-chu-duyen');
    expect($integrity['score'])->toBe(100)
        ->and($integrity['is_canonical_valid'])->toBeTrue()
        ->and($integrity['has_essential_sync'])->toBeTrue()
        ->and($integrity['extends_invitation'])->toBeTrue()
        ->and($integrity['uses_bem_prefix'])->toBeTrue()
        ->and($integrity['is_local_assets_only'])->toBeTrue()
        ->and($integrity['external_violations'])->toBeEmpty();

    $audit = InvitationTemplateService::runPreflightAudit('mam-trau-do-chu-duyen');
    expect($audit['is_ready_for_release'])->toBeTrue()
        ->and($audit['blockers'])->toBeEmpty()
        ->and($audit['readiness_score'])->toBe(100);
});

test('mam trau do chu duyen preview page renders cleanly with 10 canonical sections and zero external asset cdn', function () {
    $response = $this->get('/xem-thu/mam-trau-do-chu-duyen');
    $response->assertStatus(200);

    $html = $response->getContent();

    expect($html)->toContain('Mâm Trầu Đỏ Chữ Duyên')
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

test('mam trau do chu duyen local static assets serve with http 200', function () {
    $assets = [
        '/mau-thiep/mam-trau-do-chu-duyen/assets/styles.css',
        '/mau-thiep/mam-trau-do-chu-duyen/assets/script.js',
        '/mau-thiep/mam-trau-do-chu-duyen/assets/thumbnail.webp',
        '/mau-thiep/mam-trau-do-chu-duyen/assets/wedding-song.mp3',
        '/mau-thiep/mam-trau-do-chu-duyen/assets/images/phoenix.webp',
        '/mau-thiep/mam-trau-do-chu-duyen/assets/images/dragon.webp',
        '/mau-thiep/mam-trau-do-chu-duyen/assets/images/frame-avatar.webp',
        '/mau-thiep/mam-trau-do-chu-duyen/assets/images/envelope-red.webp',
        '/mau-thiep/mam-trau-do-chu-duyen/assets/images/gallery-01.webp',
        '/mau-thiep/mam-trau-do-chu-duyen/assets/images/gallery-10.webp',
    ];

    foreach ($assets as $url) {
        $this->get($url)->assertStatus(200);
    }
});

test('mam trau do chu duyen embed editor mode auto opens curtain and injects bridge', function () {
    $response = $this->get('/xem-thu/mam-trau-do-chu-duyen?embed=1&mode=editor');
    $response->assertStatus(200);

    $html = $response->getContent();
    expect($html)->toContain('mayhen_invitation_root--embed')
        ->and($html)->toContain('mayhen_invitation_opening is-opened')
        ->and($html)->toContain('window.__MAYHEN_IS_EMBED = true;')
        ->and($html)->toContain('MAYHEN_BRIDGE_READY');
});

test('mam trau do chu duyen public invitation supports dynamic vietqr, rsvp, wishes, and signature endpoints', function () {
    $user = User::factory()->create();
    $template = InvitationTemplate::where('slug', 'mam-trau-do-chu-duyen')->firstOrFail();

    $wedding = Wedding::create([
        'user_id' => $user->id,
        'groom_name' => 'Quốc Bảo',
        'bride_name' => 'Khánh Vy',
        'wedding_date' => now()->addMonths(3)->format('Y-m-d'),
        'extra_data' => [
            'groom_bank_name' => 'Vietcombank',
            'groom_bank_account' => '0071000812345',
            'groom_account_name' => 'DANG QUOC BAO',
            'bride_bank_name' => 'Techcombank',
            'bride_bank_account' => '19035678912345',
            'bride_account_name' => 'LUU KHANH VY',
        ],
    ]);

    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $template->id,
        'slug' => 'quoc-bao-khanh-vy-mam-trau-do-chu-duyen',
        'is_published' => true,
        'published_at' => now(),
        'custom_config' => [],
    ]);

    $publicRes = $this->get('/thiep/'.$invitation->slug);
    $publicRes->assertStatus(200);
    $publicHtml = $publicRes->getContent();

    expect($publicHtml)->toContain('Quốc Bảo')
        ->and($publicHtml)->toContain('Khánh Vy')
        ->and($publicHtml)->toContain('0071000812345')
        ->and($publicHtml)->toContain('data:image/svg+xml;base64,');

    $this->postJson(route('rsvp.submit', ['slug' => $invitation->slug]), [
        'guest_name' => 'Phan Mỹ Duyên',
        'attending_status' => 'attending',
        'adults_count' => 2,
        'children_count' => 0,
        'wishes' => 'Chúc hai bạn duyên thắm trăm năm!',
    ])->assertStatus(200);

    $this->postJson(route('invitation.wish.store', ['slug' => $invitation->slug]), [
        'name' => 'Ngô Gia Huy',
        'message' => 'Trăm năm tình viên mãn!',
    ])->assertStatus(201);

    $tinyPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
    $this->postJson(route('invitation.signature.save', ['id' => $invitation->id]), [
        'guest_name' => 'Lê Bảo Châu',
        'signature_data' => $tinyPng,
    ])->assertSuccessful();
});
