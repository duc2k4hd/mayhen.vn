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

test('hen cuoi vao mua xuan passes integrity inspection and preflight release audit at 100 percent', function () {
    $integrity = InvitationTemplateService::inspectTemplateIntegrity('hen-cuoi-vao-mua-xuan');
    expect($integrity['score'])->toBe(100)
        ->and($integrity['is_canonical_valid'])->toBeTrue()
        ->and($integrity['has_essential_sync'])->toBeTrue()
        ->and($integrity['extends_invitation'])->toBeTrue()
        ->and($integrity['uses_bem_prefix'])->toBeTrue()
        ->and($integrity['is_local_assets_only'])->toBeTrue()
        ->and($integrity['external_violations'])->toBeEmpty();

    $audit = InvitationTemplateService::runPreflightAudit('hen-cuoi-vao-mua-xuan');
    expect($audit['is_ready_for_release'])->toBeTrue()
        ->and($audit['blockers'])->toBeEmpty()
        ->and($audit['readiness_score'])->toBe(100);
});

test('hen cuoi vao mua xuan preview page renders cleanly with 10 canonical sections and zero external asset cdn', function () {
    $response = $this->get('/xem-thu/hen-cuoi-vao-mua-xuan');
    $response->assertStatus(200);

    $html = $response->getContent();

    expect($html)->toContain('Hẹn Cưới Vào Mùa Xuân')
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

test('hen cuoi vao mua xuan local static assets serve with http 200', function () {
    $assets = [
        '/mau-thiep/hen-cuoi-vao-mua-xuan/assets/styles.css',
        '/mau-thiep/hen-cuoi-vao-mua-xuan/assets/script.js',
        '/mau-thiep/hen-cuoi-vao-mua-xuan/assets/thumbnail.webp',
        '/mau-thiep/hen-cuoi-vao-mua-xuan/assets/wedding-song.mp3',
        '/mau-thiep/hen-cuoi-vao-mua-xuan/assets/images/floral-bg.webp',
        '/mau-thiep/hen-cuoi-vao-mua-xuan/assets/images/flower-3.webp',
        '/mau-thiep/hen-cuoi-vao-mua-xuan/assets/images/calendar-heart.webp',
        '/mau-thiep/hen-cuoi-vao-mua-xuan/assets/images/gift-box-main.webp',
        '/mau-thiep/hen-cuoi-vao-mua-xuan/assets/images/gallery-01.webp',
        '/mau-thiep/hen-cuoi-vao-mua-xuan/assets/images/gallery-10.webp',
    ];

    foreach ($assets as $url) {
        $this->get($url)->assertStatus(200);
    }
});

test('hen cuoi vao mua xuan embed editor mode auto opens curtain and injects bridge', function () {
    $response = $this->get('/xem-thu/hen-cuoi-vao-mua-xuan?embed=1&mode=editor');
    $response->assertStatus(200);

    $html = $response->getContent();
    expect($html)->toContain('mayhen_invitation_root--embed')
        ->and($html)->toContain('mayhen_invitation_opening is-opened')
        ->and($html)->toContain('window.__MAYHEN_IS_EMBED = true;')
        ->and($html)->toContain('MAYHEN_BRIDGE_READY');
});

test('hen cuoi vao mua xuan public invitation supports dynamic vietqr, rsvp, wishes, and signature endpoints', function () {
    $user = User::factory()->create();
    $template = InvitationTemplate::where('slug', 'hen-cuoi-vao-mua-xuan')->firstOrFail();

    $wedding = Wedding::create([
        'user_id' => $user->id,
        'groom_name' => 'Quang Huy',
        'bride_name' => 'Thảo Vy',
        'wedding_date' => now()->addMonths(3)->format('Y-m-d'),
        'extra_data' => [
            'groom_bank_name' => 'MBBank',
            'groom_bank_account' => '4455667788',
            'groom_account_name' => 'TRAN QUANG HUY',
            'bride_bank_name' => 'Vietcombank',
            'bride_bank_account' => '9900112233',
            'bride_account_name' => 'LE THAO VY',
        ],
    ]);

    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $template->id,
        'slug' => 'quang-huy-thao-vy-hen-cuoi-vao-mua-xuan',
        'is_published' => true,
        'published_at' => now(),
        'custom_config' => [],
    ]);

    $publicRes = $this->get('/thiep/'.$invitation->slug);
    $publicRes->assertStatus(200);
    $publicHtml = $publicRes->getContent();

    expect($publicHtml)->toContain('Quang Huy')
        ->and($publicHtml)->toContain('Thảo Vy')
        ->and($publicHtml)->toContain('4455667788')
        ->and($publicHtml)->toContain('data:image/svg+xml;base64,');

    $this->postJson(route('rsvp.submit', ['slug' => $invitation->slug]), [
        'guest_name' => 'Trần Minh Thư',
        'attending_status' => 'attending',
        'adults_count' => 2,
        'children_count' => 0,
        'wishes' => 'Chúc hai bạn mùa xuân hạnh phúc trọn đời!',
    ])->assertStatus(200);

    $this->postJson(route('invitation.wish.store', ['slug' => $invitation->slug]), [
        'name' => 'Phạm Gia Bảo',
        'message' => 'Chúc mừng ngày hạnh phúc của hai bạn!',
    ])->assertStatus(201);

    $tinyPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
    $this->postJson(route('invitation.signature.save', ['id' => $invitation->id]), [
        'guest_name' => 'Nguyễn Thu Trang',
        'signature_data' => $tinyPng,
    ])->assertSuccessful();
});
