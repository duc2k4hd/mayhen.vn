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

test('mai lan no ben them passes integrity inspection and preflight release audit at 100 percent', function () {
    $integrity = InvitationTemplateService::inspectTemplateIntegrity('mai-lan-no-ben-them');
    expect($integrity['score'])->toBe(100)
        ->and($integrity['is_canonical_valid'])->toBeTrue()
        ->and($integrity['has_essential_sync'])->toBeTrue()
        ->and($integrity['extends_invitation'])->toBeTrue()
        ->and($integrity['uses_bem_prefix'])->toBeTrue()
        ->and($integrity['is_local_assets_only'])->toBeTrue()
        ->and($integrity['external_violations'])->toBeEmpty();

    $audit = InvitationTemplateService::runPreflightAudit('mai-lan-no-ben-them');
    expect($audit['is_ready_for_release'])->toBeTrue()
        ->and($audit['blockers'])->toBeEmpty()
        ->and($audit['readiness_score'])->toBe(100);
});

test('mai lan no ben them preview page renders cleanly with 10 canonical sections and zero external asset cdn', function () {
    $response = $this->get('/xem-thu/mai-lan-no-ben-them');
    $response->assertStatus(200);

    $html = $response->getContent();

    expect($html)->toContain('Mai Lan Nở Bên Thềm')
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

test('mai lan no ben them local static assets serve with http 200', function () {
    $assets = [
        '/mau-thiep/mai-lan-no-ben-them/assets/styles.css',
        '/mau-thiep/mai-lan-no-ben-them/assets/script.js',
        '/mau-thiep/mai-lan-no-ben-them/assets/thumbnail.webp',
        '/mau-thiep/mai-lan-no-ben-them/assets/wedding-song.mp3',
        '/mau-thiep/mai-lan-no-ben-them/assets/images/paper.webp',
        '/mau-thiep/mai-lan-no-ben-them/assets/images/flower2.webp',
        '/mau-thiep/mai-lan-no-ben-them/assets/images/calendar-heart.webp',
        '/mau-thiep/mai-lan-no-ben-them/assets/images/gift-box-main.webp',
        '/mau-thiep/mai-lan-no-ben-them/assets/images/gallery-01.webp',
        '/mau-thiep/mai-lan-no-ben-them/assets/images/gallery-10.webp',
    ];

    foreach ($assets as $url) {
        $this->get($url)->assertStatus(200);
    }
});

test('mai lan no ben them embed editor mode auto opens curtain and injects bridge', function () {
    $response = $this->get('/xem-thu/mai-lan-no-ben-them?embed=1&mode=editor');
    $response->assertStatus(200);

    $html = $response->getContent();
    expect($html)->toContain('mayhen_invitation_root--embed')
        ->and($html)->toContain('mayhen_invitation_opening is-opened')
        ->and($html)->toContain('window.__MAYHEN_IS_EMBED = true;')
        ->and($html)->toContain('MAYHEN_BRIDGE_READY');
});

test('mai lan no ben them public invitation supports dynamic vietqr, rsvp, wishes, and signature endpoints', function () {
    $user = User::factory()->create();
    $template = InvitationTemplate::where('slug', 'mai-lan-no-ben-them')->firstOrFail();

    $wedding = Wedding::create([
        'user_id' => $user->id,
        'groom_name' => 'Quốc Bảo',
        'bride_name' => 'Tuệ Anh',
        'wedding_date' => now()->addMonths(3)->format('Y-m-d'),
        'extra_data' => [
            'groom_bank_name' => 'Vietcombank',
            'groom_bank_account' => '0041000889900',
            'groom_account_name' => 'NGO QUOC BAO',
            'bride_bank_name' => 'MBBank',
            'bride_bank_account' => '9988776655',
            'bride_account_name' => 'DUONG TUE ANH',
        ],
    ]);

    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $template->id,
        'slug' => 'quoc-bao-tue-anh-mai-lan-no-ben-them',
        'is_published' => true,
        'published_at' => now(),
        'custom_config' => [],
    ]);

    $publicRes = $this->get('/thiep/'.$invitation->slug);
    $publicRes->assertStatus(200);
    $publicHtml = $publicRes->getContent();

    expect($publicHtml)->toContain('Quốc Bảo')
        ->and($publicHtml)->toContain('Tuệ Anh')
        ->and($publicHtml)->toContain('0041000889900')
        ->and($publicHtml)->toContain('data:image/svg+xml;base64,');

    $this->postJson(route('rsvp.submit', ['slug' => $invitation->slug]), [
        'guest_name' => 'Trần Nhã Uyên',
        'attending_status' => 'attending',
        'adults_count' => 2,
        'children_count' => 0,
        'wishes' => 'Chúc hai bạn hạnh phúc ngọt ngào như hương mai lan!',
    ])->assertStatus(200);

    $this->postJson(route('invitation.wish.store', ['slug' => $invitation->slug]), [
        'name' => 'Phạm Đức Anh',
        'message' => 'Trăm năm hạnh phúc nha hai bạn!',
    ])->assertStatus(201);

    $tinyPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
    $this->postJson(route('invitation.signature.save', ['id' => $invitation->id]), [
        'guest_name' => 'Nguyễn Thanh Trúc',
        'signature_data' => $tinyPng,
    ])->assertSuccessful();
});
