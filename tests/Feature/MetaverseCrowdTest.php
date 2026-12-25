<?php

declare(strict_types=1);

use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\MetaverseEvent;
use App\Models\MetaverseParticipant;
use App\Models\MetaverseVenue;
use App\Models\User;
use App\Models\Wedding;
use App\Services\Metaverse\MetaverseSpatialService;
use App\Services\Metaverse\MetaverseTokenService;
use Database\Seeders\MetaverseVenueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function crowdEvent(): MetaverseEvent
{
    $u = User::factory()->create();
    $t = InvitationTemplate::create(['slug' => 't', 'name' => 'x', 'thumbnail_url' => '/x', 'default_config' => ['tier' => 'free']]);
    $w = Wedding::create(['user_id' => $u->id, 'groom_name' => 'M', 'bride_name' => 'A', 'wedding_date' => now()]);
    $i = Invitation::create(['wedding_id' => $w->id, 'template_id' => $t->id, 'slug' => 'p', 'is_published' => true]);
    (new MetaverseVenueSeeder)->run();
    $venue = MetaverseVenue::first();

    return MetaverseEvent::create(['uuid' => (string) Str::uuid(), 'invitation_id' => $i->id, 'wedding_id' => $w->id, 'owner_user_id' => $u->id, 'venue_id' => $venue->id, 'slug' => 'ev', 'status' => 'live', 'timezone' => 'Asia/Ho_Chi_Minh', 'wedding_date' => now(), 'opens_at' => now()->subHour(), 'ending_starts_at' => now()->addDay(), 'closes_at' => now()->addDays(2), 'hydrated_snapshot_json' => [], 'settings_json' => []]);
}

function crowdGuest(MetaverseEvent $event, array $extra = []): MetaverseParticipant
{
    return MetaverseParticipant::create($extra + ['participant_uuid' => (string) Str::uuid(), 'metaverse_event_id' => $event->id, 'session_id' => (string) Str::uuid(), 'display_name' => 'Khách', 'role' => 'guest', 'is_vip' => false, 'avatar_id' => 'gentleman_vest_navy', 'preferred_quality' => 'medium', 'last_instance_id' => 'main-0']);
}

function fillRoom(MetaverseEvent $event, string $room, int $people): void
{
    $key = (new ReflectionMethod(MetaverseSpatialService::class, 'uuidIndexKey'))->invoke(app(MetaverseSpatialService::class), $event->id, $room);
    Cache::put($key, array_map(fn (int $i): string => "{$room}-{$i}", range(1, $people)), 300);
}

test('a crowded room is read once and shared, while everyone still sees their own latest position', function (): void {
    $event = crowdEvent();
    $spatial = app(MetaverseSpatialService::class);
    $move = fn (MetaverseParticipant $guest, float $x) => $spatial->syncMovementAndGetAoi($event, $guest, ['x' => $x, 'y' => 0, 'z' => 20, 'yaw' => 0], false, []);
    $guests = collect(range(1, 30))->map(fn () => crowdGuest($event))->each(fn ($guest) => $move($guest, 1.0));
    [$me, $friend] = $guests;

    expect($spatial->getRoomView($event, 'main-0', $me->participant_uuid))->toHaveCount(30);
    $move($me, 2.0);
    $move($friend, 3.0);

    $view = $spatial->getRoomView($event, 'main-0', $me->participant_uuid);
    expect($view[$me->participant_uuid]['x'])->toEqual(2.0)
        ->and($view[$friend->participant_uuid]['x'])->toEqual(1.0);

    usleep(850_000);
    expect($spatial->getRoomView($event, 'main-0', $me->participant_uuid)[$friend->participant_uuid]['x'])->toEqual(3.0)
        ->and($spatial->measureDistanceMeters($event, $me->participant_uuid, $friend->participant_uuid))->toEqual(1.0);
});

test('guests spread over as many rooms as needed and only the hosts are never moved', function (): void {
    $event = crowdEvent();
    $cap = max(50, (int) ($event->venue->max_instance_capacity ?: config('metaverse.max_instance_capacity')));
    $spatial = app(MetaverseSpatialService::class);
    $room = fn (array $extra = []): string => $spatial->allocateInstance($event, new MetaverseParticipant($extra + ['role' => 'guest']));

    expect($room())->toBe('main-0');
    fillRoom($event, 'main-0', $cap);
    expect($room())->toBe('overflow-1')->and($room(['is_vip' => true]))->toBe('main-0');

    fillRoom($event, 'main-0', $cap * 2);
    foreach (range(1, 60) as $i) {
        fillRoom($event, "overflow-{$i}", $cap);
    }
    expect($room())->toBe('overflow-61')
        ->and($room(['is_vip' => true]))->toBe('overflow-61')
        ->and($room(['role' => 'host']))->toBe('main-0');
});

test('sync answers without touching the database once the session is warm', function (): void {
    $event = crowdEvent();
    $guest = crowdGuest($event);
    $headers = ['Authorization' => 'Bearer '.app(MetaverseTokenService::class)->issueTokens($event, $guest)['access_token']];
    $tick = fn (int $seq) => $this->postJson(route('metaverse.api.sync', $event->slug), ['x' => 0, 'y' => 0, 'z' => 20, 'yaw' => 0, 'anim' => 'idle', 'seq' => $seq], $headers);

    foreach (range(1, 3) as $i) {
        $tick($i)->assertOk();
    }
    DB::enableQueryLog();
    $tick(4)->assertOk()->assertJsonPath('spatial.online_count', 1);
    expect(DB::getQueryLog())->toBe([]);
});
