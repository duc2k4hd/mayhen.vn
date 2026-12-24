<?php

declare(strict_types=1);

use App\Http\Controllers\Client\TarotController;
use App\Http\Middleware\EnforceStorageQuota;
use App\Http\Middleware\SerializeQuotaRequests;
use App\Models\IchingReading;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\Order;
use App\Models\Plan;
use App\Models\TarotReading;
use App\Models\User;
use App\Models\Wedding;
use App\Services\AiUsageLedger;
use App\Services\InvitationPersistenceService;
use App\Services\OrderRefundService;
use App\Services\PlanAccessService;
use App\Services\Tarot\TarotDeckRegistry;
use App\Services\UploadLedger;
use App\Services\WeddingStorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->withoutMiddleware(ThrottleRequests::class));

function member(string $plan = 'premium'): User
{
    return User::factory()->create([
        'role' => 'customer',
        'current_plan_slug' => $plan,
        'plan_expires_at' => in_array($plan, ['plus', 'pro'], true) ? now()->addMonths(3) : null,
    ]);
}

function invitationOf(?User $user, array $extra = []): Invitation
{
    $template = InvitationTemplate::firstOrCreate(
        ['slug' => 'mau-gia-co'],
        ['name' => 'Mẫu gia cố', 'thumbnail_url' => '/assets/x.webp', 'category' => 'luxury', 'is_active' => true, 'tier' => 'free'],
    );
    $wedding = Wedding::create(['user_id' => $user?->id, 'groom_name' => 'Minh', 'bride_name' => 'Thảo', 'wedding_date' => now()->addMonth()]);

    return Invitation::forceCreate($extra + [
        'wedding_id' => $wedding->id,
        'template_id' => $template->id,
        'slug' => 'gia-co-'.$wedding->id,
        'plan_slug' => 'free',
        'is_published' => false,
        'expires_at' => now()->addMonths(3),
    ]);
}

/** Tạo một kết quả AI, tự điền các cột bắt buộc. */
function reading(string $model, array $values): object
{
    foreach (Schema::getColumns((new $model)->getTable()) as $column) {
        if ($column['nullable'] || $column['default'] !== null || $column['auto_increment'] || array_key_exists($column['name'], $values)) {
            continue;
        }
        $type = strtolower($column['type_name']);
        $values[$column['name']] = match (true) {
            str_contains($type, 'int') || str_contains($type, 'bool') || str_contains($type, 'numeric') || str_contains($type, 'float') => 0,
            str_contains($type, 'date') || str_contains($type, 'time') => now(),
            default => Str::random(12),
        };
    }

    return $model::forceCreate($values);
}

function tarotQuota(User $user): array
{
    $method = new ReflectionMethod(TarotController::class, 'getUserQuota');

    return $method->invoke(app(TarotController::class), $user);
}

test('client payloads cannot smuggle entitlements or paid feature data', function (): void {
    $clean = app(PlanAccessService::class)->sanitizeClientCustomConfig([
        'theme_color' => '#fff',
        '_previous_published_snapshot' => ['custom_config' => ['entitlement_overrides' => ['custom_domain' => true]]],
        'wax_seal' => ['enabled' => true],
        'i18n' => ['en' => []],
        'tier' => 'pro',
    ]);

    expect($clean)->toBe(['theme_color' => '#fff']);
});

test('emergency rollback never restores entitlements hidden in an old snapshot', function (): void {
    $invitation = invitationOf(member(), ['custom_config' => [
        'theme_color' => '#000',
        '_previous_published_snapshot' => [
            'saved_at' => now()->toIso8601String(),
            'wedding' => ['groom_name' => 'An'],
            'custom_config' => ['theme_color' => '#111', 'entitlement_overrides' => ['custom_domain' => true], 'wax_seal' => ['enabled' => true]],
        ],
    ]]);

    app(InvitationPersistenceService::class)->rollbackToPreviousSnapshot($invitation);
    $config = $invitation->fresh()->custom_config;

    expect($config['theme_color'])->toBe('#111')
        ->and($config)->not->toHaveKey('entitlement_overrides')
        ->and($config)->not->toHaveKey('wax_seal');
});

test('deleting a result does not give the daily turn back', function (): void {
    $user = member();
    $limit = tarotQuota($user)['daily_limit'];
    $tarot = reading(TarotReading::class, ['user_id' => $user->id, 'status' => 'COMPLETED', 'completed_at' => now(), 'spread_id' => 'x']);

    expect(tarotQuota($user)['daily_remaining'])->toBe($limit - 1);
    $tarot->delete();
    expect(tarotQuota($user)['daily_remaining'])->toBe($limit - 1);

    $iching = reading(IchingReading::class, ['user_id' => $user->id]);
    $iching->delete();
    expect(AiUsageLedger::countSince($user->id, 'iching', now()->subDay()))->toBe(1);
});

test('a session prepared earlier cannot be completed once the daily limit is spent', function (): void {
    $user = member();
    for ($i = 0; $i < tarotQuota($user)['daily_limit']; $i++) {
        reading(TarotReading::class, ['user_id' => $user->id, 'status' => 'COMPLETED', 'completed_at' => now(), 'spread_id' => 'x']);
    }
    $spreads = collect(app(TarotDeckRegistry::class)->getAllSpreads());
    $spreadId = $spreads->search(fn (array $s): bool => (int) $s['card_count'] === 1);
    $token = Str::random(40);
    reading(TarotReading::class, [
        'user_id' => $user->id, 'status' => 'SELECTED', 'session_token' => $token,
        'spread_id' => $spreadId, 'selected_cards_json' => [['id' => 1]],
    ]);

    $this->actingAs($user)->postJson(route('tarot.session.complete', $token))->assertStatus(429);
});

test('a second request of the same tool waits instead of slipping past the limit', function (): void {
    $user = member();
    $lock = Cache::lock("quota-request:Tarot:{$user->id}", 60);
    expect($lock->get())->toBeTrue();

    $this->actingAs($user)->postJson(route('tarot.session.create'), [])->assertStatus(429)->assertJsonFragment(['code' => 'REQUEST_IN_PROGRESS']);
    $lock->release();
    expect($this->actingAs($user)->postJson(route('tarot.session.create'), [])->status())->not->toBe(429);
});

test('every guarded action name really exists on a route', function (): void {
    $actions = collect(Route::getRoutes())->map(fn ($r) => $r->getActionName())->flip();
    $missing = [];
    foreach ([SerializeQuotaRequests::ACTIONS, EnforceStorageQuota::ACTIONS] as $map) {
        foreach ($map as $controller => $methods) {
            foreach ($methods as $method) {
                if (! $actions->has("App\\Http\\Controllers\\Client\\{$controller}Controller@{$method}")) {
                    $missing[] = "{$controller}@{$method}";
                }
            }
        }
    }

    expect($missing)->toBe([]);
});

test('logging in cannot collect guest invitations beyond the plan limit', function (): void {
    $user = member();
    invitationOf($user);
    invitationOf($user);
    $guest = User::factory()->create(['email' => 'guest@mayhen.vn']);
    $guestMade = [invitationOf($guest), invitationOf($guest), invitationOf($guest)];
    $other = invitationOf(member());

    app(PlanAccessService::class)->adoptGuestInvitations($user, [...array_map(fn ($i) => $i->slug, $guestMade), $other->slug]);

    expect(Wedding::where('user_id', $user->id)->count())->toBe(3)
        ->and($other->wedding->fresh()->user_id)->not->toBe($user->id);
});

test('refunding a plan takes back the pro lifetime of invitations made with it', function (): void {
    $user = member('pro');
    $plan = Plan::updateOrCreate(['slug' => 'pro'], ['name' => 'Pro', 'price' => 199000, 'duration_days' => 365, 'max_invitations' => 30, 'is_active' => true]);
    $order = Order::create(['user_id' => $user->id, 'plan_id' => $plan->id, 'order_code' => 'HOAN-1', 'amount' => 199000, 'status' => 'refunded', 'paid_at' => now()]);
    $invitation = invitationOf($user, ['plan_slug' => 'pro', 'plan_cycle_order_id' => $order->id, 'expires_at' => now()->addYear()]);

    (new ReflectionMethod(OrderRefundService::class, 'downgradeOrderServices'))->invoke(app(OrderRefundService::class), $order);

    $invitation->refresh();
    expect($invitation->plan_slug)->toBe('premium')
        ->and($invitation->expires_at->lessThan(now()->addMonths(4)))->toBeTrue()
        ->and($user->fresh()->current_plan_slug)->toBe('premium');
});

test('storage limit follows the real plan and ignores what the client claims', function (string $plan, int $mb): void {
    $invitation = invitationOf(member($plan), ['custom_config' => ['tier' => 'pro']]);

    expect(app(WeddingStorageService::class)->getQuotaLimitBytes($invitation))->toBe($mb * 1024 * 1024);
})->with([['premium', 250], ['plus', 250], ['pro', 1024]]);

test('uploads are counted, blocked when full, and freed when deleted', function (): void {
    Storage::fake('public');
    $user = member();
    $invitation = invitationOf($user);
    $url = route('account.gallery.upload_photo', $invitation->id);
    $storage = app(WeddingStorageService::class);
    $photo = fn () => UploadedFile::fake()->image('anh.jpg', 40, 40);

    $this->actingAs($user)->post($url, ['photo' => $photo()], ['Accept' => 'application/json'])->assertSuccessful();
    $recorded = UploadLedger::forInvitation($invitation->id);
    expect($recorded)->toHaveCount(1)
        ->and($storage->getStorageUsage($invitation->wedding, $invitation->fresh())['used_bytes'])->toBeGreaterThan(0);

    UploadLedger::record($invitation->id, 'weddings/photos/lon.jpg', '/storage/weddings/photos/lon.jpg', 250 * 1024 * 1024);
    $this->actingAs($user)->post($url, ['photo' => $photo()], ['Accept' => 'application/json'])
        ->assertStatus(422)->assertJsonFragment(['quota_exceeded' => true]);

    expect($storage->deleteMediaFile($invitation->wedding, $invitation, 'weddings/photos/lon.jpg'))->toBeTrue();
    $this->actingAs($user)->post($url, ['photo' => $photo()], ['Accept' => 'application/json'])->assertSuccessful();
});
