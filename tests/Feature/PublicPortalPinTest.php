<?php

declare(strict_types=1);

use App\Models\Guest;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;
use App\Services\FamilyCoHostPortalService;
use App\Services\VenueWelcomeKioskService;
use App\Support\AccessPin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->withoutMiddleware(ThrottleRequests::class));

function portalInvitation(array $config = []): Invitation
{
    $owner = User::factory()->create();
    TestCase::grantProPlan($owner->id);
    $template = InvitationTemplate::create(['slug' => 'mau-cong', 'name' => 'Mẫu', 'thumbnail_url' => '/x.webp', 'default_config' => ['tier' => 'free']]);
    $wedding = Wedding::create(['user_id' => $owner->id, 'groom_name' => 'Nam', 'bride_name' => 'Vy', 'wedding_date' => now()->addMonths(2)]);
    Guest::create(['wedding_id' => $wedding->id, 'name' => 'Khách Kín Đáo', 'phone' => '0912345678', 'group_name' => 'Nhà Trai']);

    return Invitation::create(['wedding_id' => $wedding->id, 'template_id' => $template->id, 'slug' => 'cong-gia-dinh-test', 'is_published' => true, 'custom_config' => $config]);
}

test('the old default family pins no longer open the portal, even when already stored', function (): void {
    $invitation = portalInvitation(['family_portal' => [
        'groom' => ['pin' => '2468', 'token' => str_repeat('a', 32)],
        'bride' => ['pin' => '1357', 'token' => str_repeat('b', 32)],
    ]]);

    foreach (['nha-trai' => '2468', 'nha-gai' => '1357'] as $side => $pin) {
        $this->post(route('family_portal.verify_pin', [$invitation->slug, $side]), ['pin' => $pin])->assertSessionHas('error');
        $this->get(route('family_portal.show', [$invitation->slug, $side]))->assertDontSee('Khách Kín Đáo')->assertDontSee('0912345678');
    }

    $pins = $invitation->fresh()->custom_config['family_portal'];
    expect(AccessPin::isUsable($pins['groom']['pin']))->toBeTrue()
        ->and($pins['groom']['pin'])->not->toBe($pins['bride']['pin'])
        ->and($pins['groom']['token'])->toBe(str_repeat('a', 32))
        ->and(app(FamilyCoHostPortalService::class)->getConfig($invitation->fresh())['groom']['pin'])->toBe($pins['groom']['pin']);

    // PIN mới vẫn dùng được.
    $this->post(route('family_portal.verify_pin', [$invitation->slug, 'nha-trai']), ['pin' => $pins['groom']['pin']])->assertSessionHasNoErrors();
    $this->get(route('family_portal.show', [$invitation->slug, 'nha-trai']))->assertSee('Khách Kín Đáo');
});

test('guessing the family pin is locked per invitation', function (): void {
    $invitation = portalInvitation(['family_portal' => ['groom' => ['pin' => '845213']]]);
    $url = route('family_portal.verify_pin', [$invitation->slug, 'nha-trai']);

    foreach (range(1, 10) as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$i}"])->post($url, ['pin' => '999999']);
    }

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])->post($url, ['pin' => '845213'])->assertSessionHas('error');
    $this->get(route('family_portal.show', [$invitation->slug, 'nha-trai']))->assertDontSee('Khách Kín Đáo');
});

test('couples cannot choose a guessable pin and the kiosk gets its own', function (): void {
    $invitation = portalInvitation(['welcome_kiosk' => ['access_pin' => '1234', 'enabled' => true]]);

    $this->actingAs($invitation->wedding->user)
        ->post(route('account.family_portal.update', $invitation->id), ['enabled' => '1', 'groom' => ['pin' => '1234']])
        ->assertSessionHasErrors('groom.pin');

    $config = app(VenueWelcomeKioskService::class)->getConfig($invitation->fresh());
    expect($config['access_pin'])->not->toBe('1234')->toHaveLength(6)
        ->and($config['enabled'])->toBeTrue()
        ->and($invitation->fresh()->custom_config['welcome_kiosk']['access_pin'])->toBe($config['access_pin']);
});
