<?php

declare(strict_types=1);

use App\Models\EventInvitation;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\Partner;
use App\Models\User;
use App\Models\Wedding;
use App\Services\FeatureAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

const BRAND_CREDIT = '<aside class="mayhen_invitation_brand_credit"';

beforeEach(fn () => $this->withoutMiddleware(ThrottleRequests::class));

function brandedUser(string $plan): User
{
    if ($plan === 'guest') { // tài khoản dùng chung cho khách chưa đăng nhập
        return User::firstWhere('email', 'guest@mayhen.vn') ?? User::factory()->create(['email' => 'guest@mayhen.vn']);
    }

    return User::factory()->create([
        'role' => 'customer',
        'current_plan_slug' => $plan,
        'plan_expires_at' => in_array($plan, ['plus', 'pro'], true) ? now()->addMonths(3) : null,
    ]);
}

function brandedInvitation(User $user, string $plan = 'free', string $template = 'mam-trau-do-chu-duyen', array $wedding = []): Invitation
{
    $template = InvitationTemplate::firstOrCreate(
        ['slug' => $template],
        ['name' => 'Mẫu '.$template, 'thumbnail_url' => '/assets/x.webp', 'category' => 'luxury', 'is_active' => true],
    );
    $wedding = Wedding::create($wedding + ['user_id' => $user->id, 'groom_name' => 'Minh', 'bride_name' => 'Thảo', 'wedding_date' => now()->addMonth()]);

    return Invitation::create([
        'user_id' => $user->id,
        'wedding_id' => $wedding->id,
        'template_id' => $template->id,
        'slug' => 'gioi-thieu-'.$wedding->id,
        'plan_slug' => $plan,
        'is_published' => true,
        'expires_at' => now()->addMonths(3),
    ]);
}

function publicCard(Invitation $invitation, array $query = []): string
{
    return test()->get(route('invitation.show', ['slug' => $invitation->slug] + $query))->assertOk()->getContent();
}

test('thiệp miễn phí có logo và dẫn khách về trang chính kèm nguồn giới thiệu', function (string $plan): void {
    $invitation = brandedInvitation(brandedUser($plan), $plan === 'guest' ? 'free' : $plan);
    $html = html_entity_decode(publicCard($invitation));

    expect(substr_count($html, BRAND_CREDIT))->toBe(1)
        ->and($html)->toContain('utm_source=thiep_cuoi&utm_medium=logo')
        ->and($html)->toContain('/tao-thiep?template=mam-trau-do-chu-duyen&utm_source=thiep_cuoi&utm_medium=nut_tao_thiep')
        ->and($html)->not->toContain('Chỉ bạn thấy dòng này');
})->with(['guest', 'premium']);

test('gói trả phí không có logo, hết hạn gói thì logo trở lại', function (string $plan): void {
    $user = brandedUser($plan);
    $invitation = brandedInvitation($user, 'premium');
    expect(publicCard($invitation))->not->toContain(BRAND_CREDIT);

    $user->update(['plan_expires_at' => now()->subDay()]);
    expect(publicCard($invitation))->toContain(BRAND_CREDIT);
})->with(['plus', 'pro']);

test('admin đổi được gói tối thiểu và bỏ logo riêng cho một thiệp', function (): void {
    $plus = brandedInvitation(brandedUser('plus'), 'plus');
    app(FeatureAccess::class)->save(['remove_branding' => 'pro']);
    expect(publicCard($plus))->toContain(BRAND_CREDIT);

    $free = brandedInvitation(brandedUser('premium'), 'premium');
    $free->update(['custom_config' => ['entitlement_overrides' => ['remove_branding' => true]]]);
    expect(publicCard($free))->not->toContain(BRAND_CREDIT);
});

test('chủ thiệp thấy lời nhắc nâng cấp, khung nhúng thì không có logo', function (): void {
    $user = brandedUser('premium');
    $invitation = brandedInvitation($user, 'premium');

    $this->actingAs($user);
    expect(publicCard($invitation))->toContain('Chỉ bạn thấy dòng này')
        ->and(publicCard($invitation, ['embed' => 1]))->not->toContain(BRAND_CREDIT);
});

test('thiệp do studio đối tác làm chỉ mang tên studio', function (): void {
    $partner = Partner::create(['user_id' => brandedUser('premium')->id, 'business_name' => 'Studio An Nhiên', 'slug' => 'studio-an-nhien', 'partner_code' => 'ANNHIEN', 'phone' => '0900000000', 'email' => 'studio@example.com', 'status' => 'active']);
    $html = publicCard(brandedInvitation(brandedUser('premium'), 'premium', wedding: ['partner_id' => $partner->id]));

    expect($html)->toContain('Studio An Nhiên')->not->toContain(BRAND_CREDIT);
});

test('mọi mẫu thiệp cưới miễn phí đều có đúng một logo', function (): void {
    $slugs = collect(File::directories(resource_path('views/client/invitations')))->map(fn (string $dir) => basename($dir))
        ->filter(fn (string $slug) => view()->exists("client.invitations.{$slug}.template"));
    expect($slugs)->not->toBeEmpty();

    foreach ($slugs as $slug) {
        $html = publicCard(brandedInvitation(brandedUser('guest'), 'free', $slug));
        if ($dump = getenv('BRAND_CREDIT_DUMP')) {
            file_put_contents("{$dump}/{$slug}.html", $html);
        }
        expect(substr_count($html, BRAND_CREDIT))->toBe(1, $slug);
    }
});

test('thiệp sự kiện miễn phí có logo, gói trả phí thì không', function (string $plan, bool $hasCredit): void {
    $event = EventInvitation::create([
        'user_id' => brandedUser($plan)->id,
        'template_slug' => 'day-thang-hoang-gia-nhi',
        'category_slug' => 'day-thang-thoi-noi',
        'slug' => 'su-kien-'.$plan,
        'title' => 'Tiệc thôi nôi',
        'host_name' => 'Gia đình bé Bống',
        'status' => 'published',
        'published_at' => now(),
    ]);
    $html = $this->get(route('event_invitations.public_show', $event->slug))->assertOk()->getContent();
    if ($hasCredit && ($dump = getenv('BRAND_CREDIT_DUMP'))) {
        file_put_contents("{$dump}/su-kien.html", $html);
    }

    expect(str_contains($html, BRAND_CREDIT))->toBe($hasCredit)
        ->and(str_contains($html, 'utm_source=thiep_su_kien'))->toBe($hasCredit);
})->with([['premium', true], ['plus', false]]);
