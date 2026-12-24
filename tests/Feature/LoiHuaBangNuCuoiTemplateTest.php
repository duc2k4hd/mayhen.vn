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

test('loi hua bang nu cuoi passes integrity inspection and preflight release audit at 100 percent', function () {
    $integrity = InvitationTemplateService::inspectTemplateIntegrity('loi-hua-bang-nu-cuoi');
    expect($integrity['score'])->toBe(100)
        ->and($integrity['is_canonical_valid'])->toBeTrue()
        ->and($integrity['has_essential_sync'])->toBeTrue()
        ->and($integrity['extends_invitation'])->toBeTrue()
        ->and($integrity['uses_bem_prefix'])->toBeTrue()
        ->and($integrity['is_local_assets_only'])->toBeTrue()
        ->and($integrity['external_violations'])->toBeEmpty();

    $audit = InvitationTemplateService::runPreflightAudit('loi-hua-bang-nu-cuoi');
    expect($audit['is_ready_for_release'])->toBeTrue()
        ->and($audit['blockers'])->toBeEmpty()
        ->and($audit['readiness_score'])->toBe(100);
});

test('loi hua bang nu cuoi preview page renders cleanly with 10 canonical sections and zero external asset cdn', function () {
    $response = $this->get('/xem-thu/loi-hua-bang-nu-cuoi');
    $response->assertStatus(200);

    $html = $response->getContent();

    expect($html)->toContain('Lời Hứa Bằng Nụ Cười')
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

test('loi hua bang nu cuoi local static assets serve with http 200', function () {
    $assets = [
        '/mau-thiep/loi-hua-bang-nu-cuoi/assets/styles.css',
        '/mau-thiep/loi-hua-bang-nu-cuoi/assets/script.js',
        '/mau-thiep/loi-hua-bang-nu-cuoi/assets/thumbnail.webp',
        '/mau-thiep/loi-hua-bang-nu-cuoi/assets/wedding-song.mp3',
        '/mau-thiep/loi-hua-bang-nu-cuoi/assets/images/hero-couple.webp',
        '/mau-thiep/loi-hua-bang-nu-cuoi/assets/images/frame-red-1.webp',
        '/mau-thiep/loi-hua-bang-nu-cuoi/assets/images/chibi-bride.webp',
        '/mau-thiep/loi-hua-bang-nu-cuoi/assets/images/gift-box-main.webp',
        '/mau-thiep/loi-hua-bang-nu-cuoi/assets/images/gallery-01.webp',
        '/mau-thiep/loi-hua-bang-nu-cuoi/assets/images/gallery-10.webp',
    ];

    foreach ($assets as $url) {
        $this->get($url)->assertStatus(200);
    }
});

test('loi hua bang nu cuoi embed editor mode auto opens curtain and injects bridge', function () {
    $response = $this->get('/xem-thu/loi-hua-bang-nu-cuoi?embed=1&mode=editor');
    $response->assertStatus(200);

    $html = $response->getContent();
    expect($html)->toContain('mayhen_invitation_root--embed')
        ->and($html)->toContain('mayhen_invitation_opening is-opened')
        ->and($html)->toContain('window.__MAYHEN_IS_EMBED = true;')
        ->and($html)->toContain('MAYHEN_BRIDGE_READY');
});

test('loi hua bang nu cuoi public invitation supports dynamic vietqr, rsvp, wishes, and signature endpoints', function () {
    $user = User::factory()->create();
    $template = InvitationTemplate::where('slug', 'loi-hua-bang-nu-cuoi')->firstOrFail();

    $wedding = Wedding::create([
        'user_id' => $user->id,
        'groom_name' => 'Trọng Nghĩa',
        'bride_name' => 'Yến Nhi',
        'wedding_date' => now()->addMonths(3)->format('Y-m-d'),
        'extra_data' => [
            'groom_bank_name' => 'MBBank',
            'groom_bank_account' => '6655443322',
            'groom_account_name' => 'TRAN TRONG NGHIA',
            'bride_bank_name' => 'Vietcombank',
            'bride_bank_account' => '7788990011',
            'bride_account_name' => 'CAO YEN NHI',
        ],
    ]);

    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $template->id,
        'slug' => 'trong-nghia-yen-nhi-loi-hua-bang-nu-cuoi',
        'is_published' => true,
        'published_at' => now(),
        'custom_config' => [],
    ]);

    $publicRes = $this->get('/thiep/'.$invitation->slug);
    $publicRes->assertStatus(200);
    $publicHtml = $publicRes->getContent();

    expect($publicHtml)->toContain('Trọng Nghĩa')
        ->and($publicHtml)->toContain('Yến Nhi')
        ->and($publicHtml)->toContain('6655443322')
        ->and($publicHtml)->toContain('data:image/svg+xml;base64,');

    $this->postJson(route('rsvp.submit', ['slug' => $invitation->slug]), [
        'guest_name' => 'Nguyễn Minh Khang',
        'attending_status' => 'attending',
        'adults_count' => 2,
        'children_count' => 0,
        'wishes' => 'Chúc hai bạn mãi giữ nụ cười hạnh phúc!',
    ])->assertStatus(200);

    $this->postJson(route('invitation.wish.store', ['slug' => $invitation->slug]), [
        'name' => 'Đỗ Thanh Vân',
        'message' => 'Chúc mừng ngày chung đôi thật ngọt ngào!',
    ])->assertStatus(201);

    $tinyPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
    $this->postJson(route('invitation.signature.save', ['id' => $invitation->id]), [
        'guest_name' => 'Hoàng Hải Đăng',
        'signature_data' => $tinyPng,
    ])->assertSuccessful();
});
