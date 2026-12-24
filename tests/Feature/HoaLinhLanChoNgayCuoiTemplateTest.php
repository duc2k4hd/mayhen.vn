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

test('hoa linh lan cho ngay cuoi passes integrity inspection and preflight release audit at 100 percent', function () {
    $integrity = InvitationTemplateService::inspectTemplateIntegrity('hoa-linh-lan-cho-ngay-cuoi');
    expect($integrity['score'])->toBe(100)
        ->and($integrity['is_canonical_valid'])->toBeTrue()
        ->and($integrity['has_essential_sync'])->toBeTrue()
        ->and($integrity['extends_invitation'])->toBeTrue()
        ->and($integrity['uses_bem_prefix'])->toBeTrue()
        ->and($integrity['is_local_assets_only'])->toBeTrue()
        ->and($integrity['external_violations'])->toBeEmpty();

    $audit = InvitationTemplateService::runPreflightAudit('hoa-linh-lan-cho-ngay-cuoi');
    expect($audit['is_ready_for_release'])->toBeTrue()
        ->and($audit['blockers'])->toBeEmpty()
        ->and($audit['warnings'])->toBeEmpty()
        ->and($audit['readiness_score'])->toBe(100);
});

test('hoa linh lan cho ngay cuoi preview page renders cleanly with 10 canonical sections and zero external asset cdn', function () {
    $response = $this->get('/xem-thu/hoa-linh-lan-cho-ngay-cuoi');
    $response->assertStatus(200);

    $html = $response->getContent();

    expect($html)->toContain('Hoa Linh Lan Chờ Ngày Cưới')
        ->and($html)->toContain('data-mayhen-section="hero"')
        ->and($html)->toContain('data-mayhen-section="story"')
        ->and($html)->toContain('data-mayhen-section="parents"')
        ->and($html)->toContain('data-mayhen-section="countdown_calendar"')
        ->and($html)->toContain('data-mayhen-section="events"')
        ->and($html)->toContain('data-mayhen-section="timeline"')
        ->and($html)->toContain('data-mayhen-section="dresscode"')
        ->and($html)->toContain('data-mayhen-section="album"')
        ->and($html)->toContain('data-mayhen-section="gift"')
        ->and($html)->toContain('data-mayhen-section="ending,rsvp,wishes"')
        ->and($html)->toContain('data-mayhen-audio')
        ->and($html)->toContain('data-sync-target="groom_name"')
        ->and($html)->toContain('data-sync-target="bride_name"')
        ->and($html)->toContain('data-sync-target="groom_bank_account"')
        ->and($html)->toContain('data-sync-target="bride_bank_account"')
        ->and($html)->toContain('data-sync-target="gallery.9"')
        ->and($html)->not->toContain('mewedding.vn')
        ->and($html)->not->toContain('fonts.googleapis.com')
        ->and($html)->not->toContain('ladicdn.com')
        ->and($html)->not->toContain('unsplash.com');
});

test('hoa linh lan cho ngay cuoi local static assets serve with http 200', function () {
    $assets = [
        '/mau-thiep/hoa-linh-lan-cho-ngay-cuoi/assets/styles.css',
        '/mau-thiep/hoa-linh-lan-cho-ngay-cuoi/assets/script.js',
        '/mau-thiep/hoa-linh-lan-cho-ngay-cuoi/assets/thumbnail.webp',
        '/mau-thiep/hoa-linh-lan-cho-ngay-cuoi/assets/wedding-song.mp3',
        '/mau-thiep/hoa-linh-lan-cho-ngay-cuoi/assets/images/hero-couple.webp',
        '/mau-thiep/hoa-linh-lan-cho-ngay-cuoi/assets/images/flower-calendar.webp',
        '/mau-thiep/hoa-linh-lan-cho-ngay-cuoi/assets/images/paper-texture.webp',
        '/mau-thiep/hoa-linh-lan-cho-ngay-cuoi/assets/images/rsvp-paper.webp',
        '/mau-thiep/hoa-linh-lan-cho-ngay-cuoi/assets/images/gift-floral-bg.webp',
        '/mau-thiep/hoa-linh-lan-cho-ngay-cuoi/assets/images/ending-flower.webp',
        '/mau-thiep/hoa-linh-lan-cho-ngay-cuoi/assets/images/gallery-01.webp',
        '/mau-thiep/hoa-linh-lan-cho-ngay-cuoi/assets/images/gallery-10.webp',
        '/mau-thiep/hoa-linh-lan-cho-ngay-cuoi/assets/fonts/vni-24-love.ttf',
        '/mau-thiep/hoa-linh-lan-cho-ngay-cuoi/assets/fonts/uvn-vivi.ttf',
    ];

    foreach ($assets as $url) {
        $this->get($url)->assertStatus(200);
    }
});

test('hoa linh lan cho ngay cuoi embed editor mode auto hides opening veil and injects bridge', function () {
    $response = $this->get('/xem-thu/hoa-linh-lan-cho-ngay-cuoi?embed=1&mode=editor');
    $response->assertStatus(200);

    $html = $response->getContent();
    expect($html)->toContain('mayhen_invitation_root--embed')
        ->and($html)->not->toContain('data-mayhen-section="opening"')
        ->and($html)->toContain('window.__MAYHEN_IS_EMBED = true;')
        ->and($html)->toContain('MAYHEN_BRIDGE_READY');
});

test('hoa linh lan cho ngay cuoi public invitation supports dynamic vietqr, rsvp, wishes, and signature endpoints', function () {
    $user = User::factory()->create();
    $template = InvitationTemplate::where('slug', 'hoa-linh-lan-cho-ngay-cuoi')->firstOrFail();

    $wedding = Wedding::create([
        'user_id' => $user->id,
        'groom_name' => 'Minh Tuấn',
        'bride_name' => 'Thu Hà',
        'wedding_date' => now()->addMonths(3)->format('Y-m-d'),
        'extra_data' => [
            'groom_bank_name' => 'Vietcombank',
            'groom_bank_account' => '0071000889900',
            'groom_account_name' => 'NGUYEN MINH TUAN',
            'bride_bank_name' => 'Techcombank',
            'bride_bank_account' => '19037788990011',
            'bride_account_name' => 'TRAN THU HA',
        ],
    ]);

    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $template->id,
        'slug' => 'minh-tuan-thu-ha-hoa-linh-lan-cho-ngay-cuoi',
        'is_published' => true,
        'published_at' => now(),
        'custom_config' => [],
    ]);

    $publicRes = $this->get('/thiep/'.$invitation->slug);
    $publicRes->assertStatus(200);
    $publicHtml = $publicRes->getContent();

    expect($publicHtml)->toContain('Minh Tuấn')
        ->and($publicHtml)->toContain('Thu Hà')
        ->and($publicHtml)->toContain('0071000889900')
        ->and($publicHtml)->toContain('data:image/svg+xml;base64,');

    $this->postJson(route('rsvp.submit', ['slug' => $invitation->slug]), [
        'guest_name' => 'Phạm Khánh Linh',
        'attending_status' => 'attending',
        'adults_count' => 2,
        'children_count' => 1,
        'wishes' => 'Khách mời: Cô Dâu · Chúc hai bạn trăm năm hạnh phúc!',
    ])->assertStatus(200);

    $this->postJson(route('invitation.wish.store', ['slug' => $invitation->slug]), [
        'name' => 'Nguyễn Hoàng Nam (Bạn Chú Rể)',
        'message' => 'Chúc đôi bạn trẻ trăm năm viên mãn!',
    ])->assertStatus(201);

    $tinyPng = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
    $this->postJson(route('invitation.signature.save', ['id' => $invitation->id]), [
        'guest_name' => 'Trần Gia Bảo',
        'signature_data' => $tinyPng,
    ])->assertSuccessful();
});
