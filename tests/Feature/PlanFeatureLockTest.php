<?php

declare(strict_types=1);

use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\MetaverseEvent;
use App\Models\Plan;
use App\Models\User;
use App\Models\Wedding;
use App\Services\EntitlementStateMachineService;
use App\Services\FeatureAccess;
use App\Services\Palmistry\PalmistryAccessService;
use App\Services\PlanAccessService;
use App\Services\SlideshowVideoExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config()->set('plan_features.enforce', true);
    $this->withoutMiddleware(ThrottleRequests::class);
});

const TIERS = ['free', 'premium', 'plus', 'pro'];

function planUser(string $plan, array $extra = []): User
{
    return User::factory()->create($extra + [
        'role' => 'customer',
        'current_plan_slug' => $plan,
        'plan_expires_at' => in_array($plan, ['plus', 'pro'], true) ? now()->addMonths(3) : null,
    ]);
}

function lockedInvitation(string $plan, ?User $user = null, array $extra = []): Invitation
{
    $user ??= planUser($plan);
    $template = InvitationTemplate::firstOrCreate(
        ['slug' => 'mau-kiem-tra-khoa'],
        ['name' => 'Mẫu kiểm tra', 'thumbnail_url' => '/assets/x.webp', 'category' => 'luxury', 'is_active' => true],
    );
    $wedding = Wedding::create(['user_id' => $user->id, 'groom_name' => 'Minh', 'bride_name' => 'Thảo', 'wedding_date' => now()->addMonth()]);

    return Invitation::create($extra + [
        'user_id' => $user->id,
        'wedding_id' => $wedding->id,
        'template_id' => $template->id,
        'slug' => 'khoa-goi-'.$wedding->id,
        'plan_slug' => $plan,
        'is_published' => true,
        'expires_at' => now()->addMonths(3),
    ]);
}

/** Mọi route bị khóa theo bản đồ, kèm khóa tính năng. */
function lockedRoutes(): array
{
    $routes = [];
    foreach (Route::getRoutes() as $route) {
        /** @var LaravelRoute $route */
        if (! preg_match('/Controllers\\\\Client\\\\(\w+)Controller@(\w+)$/', $route->getActionName(), $m)) {
            continue;
        }
        if ($key = app(FeatureAccess::class)->featureForAction($m[1], $m[2])) {
            $routes[] = ['key' => $key, 'method' => $route->methods()[0], 'uri' => $route->uri()];
        }
    }

    return $routes;
}

function routeUrl(string $uri, Invitation $invitation): string
{
    return '/'.preg_replace_callback('/\{(\w+)\??\}/', fn (array $m): string => match ($m[1]) {
        'id', 'invitationId' => (string) $invitation->id,
        'slug' => $invitation->slug,
        'side' => 'groom',
        'locale' => 'en',
        default => '999999',
    }, $uri);
}

function blockedByPlan($response): bool
{
    if ($response->baseResponse->isRedirection()) {
        return session()->has('plan_lock');
    }
    // getStatusCode: tải file trả StreamedResponse, không có status().
    if ($response->baseResponse->getStatusCode() !== 403) {
        return false;
    }
    $body = html_entity_decode((string) $response->getContent());
    $json = json_decode($body, true);
    $message = (string) ($json['message'] ?? ($response->exception?->getMessage() ?? $body));

    return str_contains($message, 'thuộc gói') || str_contains($message, 'chưa được kích hoạt cho thiệp này');
}

// ── 1. Danh mục ────────────────────────────────────────────────────────────

test('default split between plus and pro is exactly what was agreed', function (): void {
    $byTier = collect(config('plan_features.features'))->groupBy('tier', true)->map(fn ($group) => $group->keys()->sort()->values()->all());

    $pro = ['anniversary', 'checkin', 'custom_domain', 'kiosk', 'last_minute_log', 'live_coordination', 'live_wall', 'metaverse', 'multilingual', 'offline_pack', 'photo_drop', 'signature_mosaic', 'time_capsule', 'usher_tablet', 'video_4k'];
    $plus = ['ai_studio', 'analytics', 'bazi_advanced', 'broadcast', 'ceremony_fork', 'duplicate_guest', 'family_portal', 'gentle_reminder', 'memory_vault', 'multi_event', 'music_upload', 'palm_export', 'paper_scan', 'publish_diff', 'remove_branding', 'rsvp_survey', 'seating', 'slideshow', 'smart_groups', 'stationery', 'table_finder', 'tarot_manual', 'video_1080p', 'wax_seal'];

    expect($byTier['pro'])->toBe($pro)->and($byTier['plus'])->toBe($plus)->and($byTier->keys()->sort()->values()->all())->toBe(['plus', 'pro']);
});

test('every locked controller has routes that carry an invitation parameter', function (): void {
    $seen = [];
    foreach (lockedRoutes() as $route) {
        expect($route['uri'])->toMatch('/\{(id|invitationId|slug)\??\}/');
        $seen[$route['key']] = true;
    }

    foreach (config('plan_features.features') as $key => $feature) {
        foreach (array_keys($feature['controllers']) as $controller) {
            expect(class_exists("App\\Http\\Controllers\\Client\\{$controller}Controller"))->toBeTrue($controller);
        }
        if ($feature['controllers'] !== []) {
            expect($seen)->toHaveKey($key);
        }
    }

    $controllers = collect(config('plan_features.features'))->flatMap(fn (array $f) => array_keys($f['controllers']));
    expect($controllers->duplicates()->all())->toBe([]);
});

// ── 2. Logic quyền: mọi tính năng × mọi mức tối thiểu × mọi loại tài khoản ──

test('higher plans always include lower ones for every feature and every setting', function (): void {
    $access = app(FeatureAccess::class);
    $users = ['free' => null, 'premium' => planUser('premium'), 'plus' => planUser('plus'), 'pro' => planUser('pro')];
    $admin = User::factory()->create(['role' => 'admin']);
    $wrong = [];

    foreach (TIERS as $min) {
        $access->save(array_fill_keys(array_keys(config('plan_features.features')), $min));

        foreach (array_keys(config('plan_features.features')) as $key) {
            foreach ($users as $tier => $user) {
                $expected = PlanAccessService::TIER_RANK[$tier] >= PlanAccessService::TIER_RANK[$min];
                if ($access->allows($user, $key) !== $expected) {
                    $wrong[] = "{$key}: tối thiểu {$min}, tài khoản {$tier}";
                }
            }
            if (! $access->allows($admin, $key)) {
                $wrong[] = "{$key}: admin bị chặn";
            }
        }
    }

    expect($wrong)->toBe([]);
});

test('unknown feature keys and unknown tiers never open anything', function (): void {
    $access = app(FeatureAccess::class);

    expect($access->allows(planUser('plus'), 'khong_ton_tai'))->toBeFalse();

    $access->save(['seating' => 'vip', 'khong_ton_tai' => 'free']);
    expect($access->minTier('seating'))->toBe('plus')->and($access->tiers())->not->toHaveKey('khong_ton_tai');
});

test('expired paid plan loses access but an invitation bought with it keeps it', function (): void {
    $user = planUser('premium', ['current_plan_slug' => 'pro', 'plan_expires_at' => now()->subDay()]);
    $access = app(FeatureAccess::class);

    expect($access->allows($user, 'checkin', lockedInvitation('premium', $user)))->toBeFalse()
        ->and($access->allows($user, 'checkin', lockedInvitation('pro', $user)))->toBeTrue()
        ->and($access->allows($user, 'checkin', lockedInvitation('pro', $user, ['expires_at' => now()->subDay()])))->toBeFalse();
});

test('per invitation grant and revoke from admin win over the plan', function (): void {
    $access = app(FeatureAccess::class);
    $granted = lockedInvitation('premium');
    $revoked = lockedInvitation('pro');
    EntitlementStateMachineService::setOverride($granted, 'custom_domain', true, 'tặng', 1);
    EntitlementStateMachineService::setOverride($revoked, 'custom_domain', false, 'thu hồi', 1);

    expect($access->allows($granted->wedding->user, 'custom_domain', $granted->fresh()))->toBeTrue()
        ->and($access->allows($revoked->wedding->user, 'custom_domain', $revoked->fresh()))->toBeFalse()
        ->and(EntitlementStateMachineService::canAccessFeature($revoked->fresh(), 'custom_domain'))->toBeFalse();

    $this->actingAs($granted->wedding->user)->get("/tai-khoan/thiep/{$granted->id}/ten-mien")->assertOk();
    $this->actingAs($revoked->wedding->user)->get("/tai-khoan/thiep/{$revoked->id}/ten-mien")->assertRedirect(route('pricing'));
});

// ── 3. Từng route bị khóa ──────────────────────────────────────────────────

test('every locked route blocks lower plans and lets higher plans through', function (string $plan): void {
    $invitation = lockedInvitation($plan);
    $owner = $invitation->wedding->user;
    $access = app(FeatureAccess::class);
    $wrong = [];

    foreach (lockedRoutes() as $route) {
        session()->forget(['plan_lock', '_flash']);
        $response = $this->actingAs($owner)->call($route['method'], routeUrl($route['uri'], $invitation));
        $expected = ! $access->tierAllows($route['key'], $plan);

        $status = $response->baseResponse->getStatusCode();
        if (blockedByPlan($response) !== $expected || $status >= 500) {
            $wrong[] = "{$route['method']} {$route['uri']} ({$route['key']}) → {$status}, mong đợi ".($expected ? 'bị khóa' : 'được vào');
        }
    }

    expect(count(lockedRoutes()))->toBeGreaterThan(150)->and($wrong)->toBe([]);
})->with(['premium', 'plus', 'pro']);

test('anonymous guests are held to the owner plan on every locked public route', function (string $plan): void {
    $invitation = lockedInvitation($plan);
    $access = app(FeatureAccess::class);
    $public = array_values(array_filter(lockedRoutes(), fn (array $r) => ! str_starts_with($r['uri'], 'tai-khoan')));
    $wrong = [];

    foreach ($public as $route) {
        session()->forget(['plan_lock', '_flash']);
        $response = $this->call($route['method'], routeUrl($route['uri'], $invitation));
        $expected = ! $access->tierAllows($route['key'], $plan);

        if (blockedByPlan($response) !== $expected) {
            $wrong[] = "{$route['method']} {$route['uri']} ({$route['key']}) → {$response->baseResponse->getStatusCode()}";
        }
    }

    expect(count($public))->toBeGreaterThan(30)->and($wrong)->toBe([]);
})->with(['premium', 'plus', 'pro']);

test('guests of a wedding follow the owner plan on public pages', function (): void {
    $unpaid = lockedInvitation('premium');
    $paid = lockedInvitation('pro');

    $this->get("/photo-drop/{$unpaid->slug}")->assertForbidden();
    $this->getJson("/api/trinh-chieu/{$unpaid->slug}/feed")->assertForbidden();
    expect($this->get("/photo-drop/{$paid->slug}")->status())->not->toBe(403);
    expect($this->get('/khach-moi/khong-ton-tai')->status())->not->toBe(403);
});

// ── 4. Admin tích ô ────────────────────────────────────────────────────────

function featurePayload(array $changes): array
{
    $grants = [];
    foreach (config('plan_features.features') as $key => $feature) {
        $min = $changes[$key] ?? app(FeatureAccess::class)->minTier($key);
        $grants[$key] = array_values(array_filter(TIERS, fn (string $t) => PlanAccessService::TIER_RANK[$t] >= PlanAccessService::TIER_RANK[$min]));
    }

    return ['grants' => $grants];
}

test('admin ticking a pro feature for free opens it for free accounts and above, unticking closes it', function (): void {
    $admin = User::factory()->create(['role' => 'admin']);
    $invitation = lockedInvitation('premium');
    $owner = $invitation->wedding->user;
    $url = "/tai-khoan/thiep/{$invitation->id}/ten-mien";

    $this->actingAs($owner)->get($url)->assertRedirect(route('pricing'));

    $this->actingAs($admin)->put(route('admin.plans.features'), featurePayload(['custom_domain' => 'free']))
        ->assertRedirect(route('admin.plans.index'));

    expect(app(FeatureAccess::class)->minTier('custom_domain'))->toBe('free')
        ->and(app(FeatureAccess::class)->minTier('checkin'))->toBe('pro')
        ->and(app(FeatureAccess::class)->allows(null, 'custom_domain'))->toBeTrue();
    $this->actingAs($owner->fresh())->get($url)->assertOk();

    $this->actingAs($admin)->put(route('admin.plans.features'), featurePayload(['custom_domain' => 'pro']));
    $this->actingAs($owner->fresh())->get($url)->assertRedirect(route('pricing'));
});

test('admin can raise a feature, a single low tick is enough, and reset restores defaults', function (): void {
    $admin = User::factory()->create(['role' => 'admin']);
    $access = app(FeatureAccess::class);

    $this->actingAs($admin)->put(route('admin.plans.features'), ['grants' => ['seating' => ['pro'], 'checkin' => ['premium', 'pro']]]);
    expect($access->minTier('seating'))->toBe('pro')->and($access->minTier('checkin'))->toBe('premium')->and($access->minTier('wax_seal'))->toBe('plus');

    $this->actingAs($admin)->put(route('admin.plans.features'), ['reset' => 1]);
    expect($access->minTier('seating'))->toBe('plus')->and($access->minTier('checkin'))->toBe('pro');
});

test('only super admin can change the feature table', function (?string $role): void {
    if ($role) {
        $this->actingAs(User::factory()->create(['role' => $role]));
    }
    $response = $this->put(route('admin.plans.features'), ['grants' => ['checkin' => ['free']]]);

    expect($response->status())->toBeIn([302, 403])
        ->and(app(FeatureAccess::class)->minTier('checkin'))->toBe('pro');
})->with(['chưa đăng nhập' => null, 'khách hàng' => 'customer', 'quản lý' => 'manager']);

test('admin plans page shows the current ticks', function (): void {
    app(FeatureAccess::class)->save(['checkin' => 'premium']);
    $html = $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('admin.plans.index'))->assertOk()->getContent();

    preg_match_all('/name="grants\[checkin\]\[\]" value="(\w+)"\s+aria-label="[^"]*"\s+(checked)?/u', $html, $m);
    expect($m[1])->toBe(TIERS)->and($m[2])->toBe(['', 'checked', 'checked', 'checked']);
});

// ── 5. Các khóa nằm ngoài middleware ───────────────────────────────────────

test('gates inside services follow the same table', function (): void {
    $plus = planUser('plus');
    $premium = planUser('premium');
    $invitation = lockedInvitation('premium', $premium);
    $access = app(FeatureAccess::class);
    $plans = app(PlanAccessService::class);
    $video = app(SlideshowVideoExportService::class);
    $palm = app(PalmistryAccessService::class);

    expect($plans->canAccessCuratedStudio($premium))->toBeFalse()
        ->and($plans->canAccessCuratedStudio($plus))->toBeTrue()
        ->and($video->allowedQualities($premium, $invitation))->toBe([])
        ->and($video->allowedQualities($plus, lockedInvitation('plus', $plus)))->toBe(['1080p'])
        ->and($palm->getEntitlement($premium)['can_export'])->toBeFalse()
        ->and($premium->can('createForInvitation', [MetaverseEvent::class, $invitation]))->toBeFalse();

    $access->save(['ai_studio' => 'premium', 'slideshow' => 'premium', 'video_4k' => 'premium', 'palm_export' => 'premium', 'metaverse' => 'premium']);

    expect($plans->canAccessCuratedStudio($premium))->toBeTrue()
        ->and($video->allowedQualities($premium, $invitation))->toBe(['4k'])
        ->and($palm->getEntitlement($premium)['can_export'])->toBeTrue()
        ->and($premium->can('createForInvitation', [MetaverseEvent::class, $invitation]))->toBeTrue();
});

test('slideshow studio and 3D wedding pages open and close with the table', function (): void {
    $invitation = lockedInvitation('premium');
    $owner = $invitation->wedding->user;
    $slideshow = fn () => $this->actingAs($owner)->get(route('account.slideshow.studio', $invitation->id))->assertOk()->viewData('hasPlusAccess');
    $metaverse = fn () => $this->actingAs($owner)->get(route('account.metaverse.studio', $invitation->id))->assertOk()->viewData('hasProAccess');

    expect($slideshow())->toBeFalse()->and($metaverse())->toBeFalse();
    app(FeatureAccess::class)->save(['slideshow' => 'premium', 'metaverse' => 'premium']);
    expect($slideshow())->toBeTrue()->and($metaverse())->toBeTrue();
});

// ── 6. Bảng giá đi theo bảng tích ──────────────────────────────────────────

function pricingCells(string $html, string $name): array
{
    preg_match('/'.preg_quote($name, '/').'.*?<\/tr>/su', $html, $row);
    preg_match_all('/mayhen_pricing_matrix_(yes|no)"/', $row[0] ?? '', $cells);

    return $cells[1];
}

test('public pricing table and plan cards follow the admin ticks', function (): void {
    foreach (['free' => 0, 'premium' => 0, 'plus' => 99000, 'pro' => 199000] as $slug => $price) {
        Plan::updateOrCreate(['slug' => $slug], ['name' => ucfirst($slug), 'price' => $price, 'duration_days' => 90, 'max_invitations' => 1, 'is_active' => true, 'features' => ["Dòng {$slug}"]]);
    }

    $before = $this->get(route('pricing'));
    expect(pricingCells($before->getContent(), 'Cổng lễ tân quét QR Check-in'))->toBe(['no', 'no', 'no', 'yes']);
    expect(Plan::where('slug', 'premium')->first()->display_features)->toBe(['Dòng premium']);

    app(FeatureAccess::class)->save(['checkin' => 'premium']);
    $after = $this->get(route('pricing'), ['If-None-Match' => $before->headers->get('ETag')]);

    $after->assertOk();
    expect(pricingCells($after->getContent(), 'Cổng lễ tân quét QR Check-in'))->toBe(['no', 'yes', 'yes', 'yes']);
    expect(Plan::where('slug', 'premium')->first()->display_features)->toBe(['Dòng premium', 'Vận hành ngày cưới: Check-in QR lễ tân']);
});

test('plan cards list every feature exactly once and move it when the admin moves it', function (): void {
    $access = app(FeatureAccess::class);
    $cards = fn (): array => collect(TIERS)->mapWithKeys(fn (string $t) => [$t => implode("\n", $access->cardLinesFor($t))])->all();
    $count = fn (array $c, string $label): array => array_keys(array_filter($c, fn (string $text) => preg_match('/(: |, )'.preg_quote($label, '/').'(,|$)/mu', $text) === 1));

    foreach (config('plan_features.features') as $feature) {
        expect($count($cards(), $feature['label']))->toBe([$feature['tier']], $feature['label']);
    }

    $access->save(['seating' => 'pro']);
    expect($count($cards(), 'Sơ đồ bàn tiệc'))->toBe(['pro']);
});

test('video export never opens before the slideshow it needs', function (): void {
    $access = app(FeatureAccess::class);

    $access->save(['video_1080p' => 'free', 'video_4k' => 'premium']);
    expect($access->minTier('video_1080p'))->toBe('plus')->and($access->minTier('video_4k'))->toBe('plus');

    // Hạ Slide không tự mở video: admin phải tích video.
    $access->save(['slideshow' => 'free']);
    expect($access->minTier('video_1080p'))->toBe('plus');

    $access->save(['video_1080p' => 'free', 'video_4k' => 'premium']);
    expect($access->minTier('video_1080p'))->toBe('free')->and($access->minTier('video_4k'))->toBe('premium');

    $access->save(['slideshow' => 'pro']);
    expect($access->minTier('video_1080p'))->toBe('pro');
});

test('upgrade messages name the plan the admin actually configured', function (): void {
    $invitation = lockedInvitation('premium');
    $owner = $invitation->wedding->user;
    $url = "/tai-khoan/api/thiep/{$invitation->id}/dieu-phoi/stats";

    $this->actingAs($owner)->getJson($url)->assertForbidden()->assertJsonFragment(['message' => 'Bảng điều phối ngày cưới thuộc gói Pro. Vui lòng nâng cấp để sử dụng.']);

    app(FeatureAccess::class)->save(['live_coordination' => 'plus', 'metaverse' => 'plus']);
    $this->actingAs($owner)->getJson($url)->assertForbidden()->assertJsonFragment(['message' => 'Bảng điều phối ngày cưới thuộc gói Plus. Vui lòng nâng cấp để sử dụng.']);
    $this->actingAs($owner)->get(route('account.metaverse.studio', $invitation->id))->assertOk()->assertSee('CHỈ DÀNH CHO GÓI PLUS');
});

test('every feature has exactly one row in the pricing table', function (): void {
    preg_match_all("/\['feature' => '(\w+)'/", file_get_contents(resource_path('views/client/pages/pricing.blade.php')), $m);

    expect(collect($m[1])->sort()->values()->all())->toBe(collect(config('plan_features.features'))->keys()->sort()->values()->all());
});
