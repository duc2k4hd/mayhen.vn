<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Guest;
use App\Models\MetaverseEvent;
use App\Models\MetaverseParticipant;
use App\Models\MetaverseSeat;
use App\Services\Metaverse\MetaverseAccessCodeService;
use App\Services\Metaverse\MetaverseCacheResolver;
use App\Services\Metaverse\MetaverseChoreographyService;
use App\Services\Metaverse\MetaverseDjMusicService;
use App\Services\Metaverse\MetaverseHydrationService;
use App\Services\Metaverse\MetaverseLifecycleService;
use App\Services\Metaverse\MetaverseLivestreamService;
use App\Services\Metaverse\MetaverseSeatLockService;
use App\Services\Metaverse\MetaverseSpatialService;
use App\Services\Metaverse\MetaverseTokenService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class MetaversePublicController extends Controller
{
    public function __construct(
        protected MetaverseHydrationService $hydration,
        protected MetaverseLifecycleService $lifecycle,
        protected MetaverseAccessCodeService $accessCodes,
        protected MetaverseTokenService $tokens,
        protected MetaverseSeatLockService $seatLocks,
        protected MetaverseSpatialService $spatial,
        protected MetaverseCacheResolver $cache,
        protected MetaverseChoreographyService $choreography,
        protected MetaverseDjMusicService $djMusic,
        protected MetaverseLivestreamService $livestream
    ) {}

    /**
     * Trang sảnh chào mừng, đếm ngược (SCHEDULED), xem trước của Chủ thiệp & thế giới 3D trực tuyến.
     */
    public function show(Request $request, string $slug): View
    {
        $event = MetaverseEvent::with(['venue', 'invitation', 'wedding', 'tableMappings.seats'])
            ->where('slug', $slug)
            ->firstOrFail();

        $this->hydration->syncSnapshotFromSourceInvitationIfNeeded($event);
        $sync = $this->lifecycle->syncEventState($event);
        $event->load('timelineItems');
        $user = $request->user();
        $isHostPreview = $user !== null && Gate::forUser($user)->allows('preview', $event);

        $guestToken = trim((string) $request->query('token', ''));
        $prefilledGuest = null;
        if ($guestToken !== '') {
            $prefilledGuest = Guest::where('wedding_id', $event->wedding_id)
                ->where('guest_token', $guestToken)
                ->first();
        }

        $profile = $event->getEffectiveProfile();
        $venue = $event->venue;

        $tablesPayload = $event->tableMappings->map(static function ($mapping): array {
            return [
                'id' => $mapping->id,
                'venue_slot_key' => $mapping->venue_slot_key,
                'display_name' => $mapping->display_name,
                'table_type' => $mapping->table_type,
                'access_rule' => $mapping->access_rule,
                'capacity' => $mapping->capacity,
                'x' => $mapping->pos_x,
                'y' => $mapping->pos_y,
                'z' => $mapping->pos_z,
                'seats' => $mapping->seats->map(static fn ($s): array => [
                    'id' => $s->id,
                    'seat_index' => $s->seat_index,
                    'x' => $s->world_x,
                    'y' => $s->world_y,
                    'z' => $s->world_z,
                    'yaw' => round(atan2(-((float) $mapping->pos_x - (float) $s->world_x), -((float) $mapping->pos_z - (float) $s->world_z)), 3),
                    'is_vip_seat' => (bool) $s->is_vip_seat,
                    'assigned_guest_id' => $s->assigned_guest_id,
                ])->values()->all(),
            ];
        })->values()->all();

        $occupiedInitial = $this->seatLocks->getOccupiedSeats($event, 'main-0');
        $initialChoreo = $this->choreography->buildSnapshot(
            $event,
            $sync['active_item'],
            [],
            [],
            null,
            $this->spatial->extractAuthoritativeSeatedTables($event, 'main-0', $occupiedInitial)
        );
        $activeChapter = $initialChoreo['active_chapter'] ?? null;

        $vnTz = $event->getVietnamTimezone();
        $nowVn = now($vnTz);
        $canonicalDate = $event->getCanonicalWeddingDate();

        $bootstrap = [
            'event' => [
                'id' => $event->id,
                'uuid' => $event->uuid,
                'slug' => $event->slug,
                'status' => $event->status,
                'status_label' => $event->status_label,
                'timezone' => $vnTz,
                'wedding_date' => $canonicalDate->format('Y-m-d'),
                'wedding_date_display' => $canonicalDate->format('d/m/Y'),
                'opens_at_utc' => $event->opens_at->copy()->setTimezone($vnTz)->toIso8601String(),
                'ending_starts_at_utc' => $event->ending_starts_at->copy()->setTimezone($vnTz)->toIso8601String(),
                'closes_at_utc' => $event->closes_at->copy()->setTimezone($vnTz)->toIso8601String(),
                'server_now_utc' => $nowVn->toIso8601String(),
                'server_now_vn_label' => $nowVn->format('H:i • d/m/Y'),
                'can_enter_world' => $event->isGuestEnterable() || ($isHostPreview && $event->isHostPreviewable()),
                'is_host_preview' => $isHostPreview,
                'allow_public_access' => (bool) ($event->settings_json['allow_public_access'] ?? false),
            ],
            'profile' => $profile,
            'active_timeline' => $sync['active_item'] ? [
                'id' => $sync['active_item']->id,
                'title' => $sync['active_item']->title,
                'activity_type' => $sync['active_item']->activity_type,
                'lighting_preset' => $sync['active_item']->lighting_preset,
                'day_offset' => (int) ($sync['active_item']->day_offset ?? 0),
                'starts_at_utc' => $sync['active_item']->starts_at->copy()->setTimezone($vnTz)->toIso8601String(),
                'ends_at_utc' => $sync['active_item']->ends_at->copy()->setTimezone($vnTz)->toIso8601String(),
                'day_label' => $activeChapter['day_label'] ?? null,
                'date_label' => $activeChapter['date_label'] ?? null,
                'time_range' => $activeChapter['time_range'] ?? null,
            ] : ($activeChapter ? [
                'id' => $activeChapter['id'],
                'title' => $activeChapter['title'],
                'activity_type' => $activeChapter['activity_type'],
                'lighting_preset' => $activeChapter['lighting_preset'],
                'day_offset' => $activeChapter['day_offset'] ?? 0,
                'day_label' => $activeChapter['day_label'],
                'date_label' => $activeChapter['date_label'] ?? null,
                'time_range' => $activeChapter['time_range'],
            ] : null),
            'initial_choreography' => $initialChoreo,
            'initial_dj_deck' => $this->djMusic->getDeckSnapshot(
                $event,
                true,
                null,
                $isHostPreview,
                (bool) ($initialChoreo['dj_mode'] ?? false)
            ),
            'initial_livestream' => $this->livestream->getLiveState($event),
            'timeline_program' => $this->choreography->buildFullProgramPayload($event),
            'venue' => [
                'slug' => $venue?->slug,
                'name' => $venue?->name,
                'glb_url' => $venue?->resolvePrimaryGlbUrl(),
                'colliders_url' => $venue?->resolveCollidersUrl(),
                'bgm_url' => $profile['music_url'] ?? ($venue?->asset_manifest_json['bgm_url'] ?? '/assets/virtual-venues/royal-crimson-marquee/v1/media/wedding-bgm.mp3'),
                'spawn_points' => $venue?->asset_manifest_json['spawn_points'] ?? [],
                'led_screens' => $venue?->asset_manifest_json['led_screens'] ?? [],
            ],
            'tables' => $tablesPayload,
            'avatars' => config('metaverse.avatar_catalog', []),
            'gift_catalog' => config('metaverse.gift_catalog', []),
            'paid_mc' => [
                'enabled' => (bool) ($event->settings_json['enable_paid_mc'] ?? false),
                'price_vnd' => (int) ($event->settings_json['paid_mc_price_vnd'] ?? config('metaverse.mc_defaults.price_vnd', 199000)),
                'duration_seconds' => (int) ($event->settings_json['paid_mc_duration_sec'] ?? config('metaverse.mc_defaults.duration_seconds', 180)),
            ],
            'prefill' => [
                'guest_token' => $guestToken !== '' ? $guestToken : null,
                'guest_name' => $prefilledGuest?->name ?? ($isHostPreview ? $user->name : ''),
            ],
            'endpoints' => [
                'join' => route('metaverse.api.join', $event->slug),
                'refresh' => route('metaverse.api.refresh', $event->slug),
                'avatar' => route('metaverse.api.avatar', $event->slug),
                'my_seat' => route('metaverse.api.my_seat', $event->slug),
                'occupy_seat_base' => url('/api/metaverse/'.$event->slug.'/seats'),
                'release_seat' => route('metaverse.api.seats.release', $event->slug),
                'state' => route('metaverse.api.state', $event->slug),
                'presence' => route('metaverse.api.presence', $event->slug),
                'sync' => route('metaverse.api.sync', $event->slug),
                'leave' => route('metaverse.api.leave', $event->slug),
                'emote' => route('metaverse.api.emote', $event->slug),
                'dj_deck_control' => route('metaverse.api.dj_deck.control', $event->slug),
                'dj_deck_stream_base' => url('/api/metaverse/'.$event->slug.'/dj-deck/stream'),
                'social_request' => route('metaverse.api.social.request', $event->slug),
                'social_decide' => route('metaverse.api.social.decide', $event->slug),
                'social_leave' => route('metaverse.api.social.leave', $event->slug),
                'social_chat' => route('metaverse.api.social.chat', $event->slug),
                'voice_signal' => route('metaverse.api.voice.signal', $event->slug),
                'social_dnd' => route('metaverse.api.social.dnd', $event->slug),
                'social_block' => route('metaverse.api.social.block', $event->slug),
                'social_report' => route('metaverse.api.social.report', $event->slug),
                'livestream_frame' => route('metaverse.api.livestream.frame', $event->slug),
                'livestream_audio' => route('metaverse.api.livestream.audio', $event->slug),
                'gift_checkout' => route('metaverse.api.gifts.checkout', $event->slug),
                'mc_checkout' => route('metaverse.api.mc.checkout', $event->slug),
                'mc_start' => route('metaverse.api.mc.start', $event->slug),
                'memory_wish' => route('metaverse.api.memory.wish', $event->slug),
                'memory_archive_url' => route('metaverse.memory.show', $event->slug),
                'invitation_url' => $event->invitation ? route('invitation.show', $event->invitation->slug) : url('/'),
            ],
        ];

        return view('client.pages.metaverse-world', [
            'event' => $event,
            'profile' => $profile,
            'bootstrap' => $bootstrap,
            'isHostPreview' => $isHostPreview,
        ]);
    }

    /**
     * API lấy trạng thái sảnh chờ & đồng hồ máy chủ (không tin đồng hồ máy khách).
     */
    public function lobby(Request $request, string $slug): JsonResponse
    {
        $event = MetaverseEvent::with(['venue', 'invitation', 'wedding'])->where('slug', $slug)->firstOrFail();
        $this->hydration->syncSnapshotFromSourceInvitationIfNeeded($event);
        $sync = $this->lifecycle->syncEventState($event);
        $profile = $event->getEffectiveProfile();

        $vnTz = $event->getVietnamTimezone();

        return response()->json([
            'success' => true,
            'event' => [
                'uuid' => $event->uuid,
                'slug' => $event->slug,
                'status' => $event->status,
                'status_label' => $event->status_label,
                'timezone' => $vnTz,
                'wedding_date' => $event->getCanonicalWeddingDate()->format('Y-m-d'),
                'opens_at_utc' => $event->opens_at->copy()->setTimezone($vnTz)->toIso8601String(),
                'ending_starts_at_utc' => $event->ending_starts_at->copy()->setTimezone($vnTz)->toIso8601String(),
                'closes_at_utc' => $event->closes_at->copy()->setTimezone($vnTz)->toIso8601String(),
                'server_now_utc' => now($vnTz)->toIso8601String(),
                'allow_public_access' => (bool) ($event->settings_json['allow_public_access'] ?? false),
            ],
            'couple' => [
                'title' => $profile['event_title'] ?? '',
                'groom_name' => $profile['groom_name'] ?? '',
                'bride_name' => $profile['bride_name'] ?? '',
                'cover_photo_url' => $profile['cover_photo_url'] ?? '',
                'venue_name' => $profile['venue_name'] ?? '',
            ],
            'active_timeline' => $sync['active_item']?->only(['id', 'title', 'activity_type', 'lighting_preset']),
            'avatars' => config('metaverse.avatar_catalog', []),
        ]);
    }

    /**
     * Khách mời xác thực mã tham gia / link cá nhân, chọn nhân vật và nhận JWT phiên làm việc.
     */
    public function join(Request $request, string $slug): JsonResponse
    {
        $event = MetaverseEvent::with('venue')->where('slug', $slug)->firstOrFail();
        $this->lifecycle->syncEventState($event);

        $user = $request->user();
        $isHostPreview = $user !== null && Gate::forUser($user)->allows('preview', $event);

        if (! $event->isGuestEnterable() && ! ($isHostPreview && $event->isHostPreviewable())) {
            $message = match ($event->status) {
                MetaverseEvent::STATUS_SCHEDULED => 'Đám cưới 3D Online chưa tới giờ mở cửa. Vui lòng quay lại khi đồng hồ đếm ngược kết thúc.',
                MetaverseEvent::STATUS_EXPIRED, MetaverseEvent::STATUS_ARCHIVED => 'Đám cưới 3D Online đã kết thúc thời hạn 72 giờ hoạt động.',
                MetaverseEvent::STATUS_CANCELLED => 'Sự kiện Đám cưới 3D Online này đã bị hủy bởi chủ thiệp.',
                default => 'Sự kiện hiện không khả dụng.',
            };

            return response()->json([
                'success' => false,
                'code' => 'EVENT_NOT_OPEN',
                'status' => $event->status,
                'server_now_utc' => now()->utc()->toIso8601String(),
                'opens_at_utc' => $event->opens_at->toIso8601String(),
                'message' => $message,
            ], 403);
        }

        $allowedAvatarIds = $this->getAllowedAvatarIds();

        $validated = $request->validate([
            'display_name' => ['required', 'string', 'min:2', 'max:60'],
            'access_code' => ['nullable', 'string', 'max:32'],
            'guest_token' => ['nullable', 'string', 'max:80'],
            'avatar_id' => ['required', Rule::in($allowedAvatarIds)],
            'avatar_config' => ['nullable', 'array'],
            'preferred_quality' => ['nullable', Rule::in(['auto', 'ultra', 'high', 'medium', 'low', 'viewer'])],
            'client_participant_uuid' => ['nullable', 'uuid'],
            'terms_accepted' => ['required', 'accepted'],
        ]);

        $resolvedAvatarId = $this->normalizeAvatarId($validated['avatar_id']);

        // Chủ thiệp vào chế độ Preview hoặc sự kiện chính được cấp quyền 'host' trực tiếp tại backend
        if ($isHostPreview) {
            $role = 'host';
            $isVip = true;
            $guest = null;
            $accessCode = null;
        } else {
            $auth = $this->accessCodes->verifyEntryCredential(
                $event,
                $validated['access_code'] ?? null,
                $validated['guest_token'] ?? null
            );

            if (! $auth['ok']) {
                return response()->json([
                    'success' => false,
                    'code' => 'INVALID_CREDENTIAL',
                    'message' => $auth['error'],
                ], 403);
            }

            $role = (string) $auth['role'];
            $isVip = (bool) $auth['is_vip'];
            $guest = $auth['guest'];
            $accessCode = $auth['access_code'];
        }

        // Chặn chọn avatar cô dâu/chú rể nếu không phải host/cohost
        $selectedAvatarMeta = collect(config('metaverse.avatar_catalog', []))->firstWhere('id', $resolvedAvatarId);
        $restrictedRoles = $selectedAvatarMeta['restricted_roles'] ?? [];
        if (! empty($restrictedRoles) && ! in_array($role, $restrictedRoles, true)) {
            return response()->json([
                'success' => false,
                'code' => 'AVATAR_RESTRICTED',
                'message' => 'Trang phục Cô Dâu / Chú Rể chỉ dành cho Chủ thiệp.',
            ], 403);
        }

        // Tái sử dụng hồ sơ participant cho CÙNG 1 tab/thiết bị khi F5 (theo client_participant_uuid),
        // nhưng nếu thiết bị/tab khác cùng mở link (kể cả Chủ thiệp mở 2 máy hoặc 2 người dùng chung link mời)
        // trong khi phiên cũ ĐANG ONLINE thì cấp hồ sơ nhân vật mới riêng biệt để 2 người gặp nhau được ngay
        // mà KHÔNG đá văng phiên của người đang ở trong lễ đường!
        $clientParticipantUuid = isset($validated['client_participant_uuid']) ? trim((string) $validated['client_participant_uuid']) : '';
        $participant = null;

        if ($clientParticipantUuid !== '') {
            $candidate = MetaverseParticipant::where('metaverse_event_id', $event->id)
                ->where('participant_uuid', $clientParticipantUuid)
                ->first();

            if ($candidate) {
                $ownsCandidate = match (true) {
                    $isHostPreview && $user !== null => (int) $candidate->user_id === (int) $user->id,
                    $guest !== null => (int) $candidate->guest_id === (int) $guest->id,
                    default => $candidate->user_id === null
                        && $candidate->guest_id === null
                        && $candidate->role === $role
                        && $candidate->ip_address === $request->ip()
                        && ! $this->spatial->isParticipantCurrentlyOnline($event, $candidate),
                };

                if ($ownsCandidate) {
                    $participant = $candidate;
                }
            }
        }

        if (! $participant && $guest) {
            $candidate = MetaverseParticipant::where('metaverse_event_id', $event->id)
                ->where('guest_id', $guest->id)
                ->latest('id')
                ->first();
            if ($candidate && ($candidate->isBanned() || ! $this->spatial->isParticipantCurrentlyOnline($event, $candidate))) {
                $participant = $candidate;
            }
        } elseif (! $participant && $isHostPreview && $user) {
            $candidate = MetaverseParticipant::where('metaverse_event_id', $event->id)
                ->where('user_id', $user->id)
                ->latest('id')
                ->first();
            if ($candidate && ($candidate->isBanned() || ! $this->spatial->isParticipantCurrentlyOnline($event, $candidate))) {
                $participant = $candidate;
            }
        }

        if ($participant && $participant->isBanned()) {
            return response()->json([
                'success' => false,
                'code' => 'PARTICIPANT_BANNED',
                'message' => 'Tài khoản tham dự của bạn đã bị tạm khóa trong sự kiện này.',
            ], 403);
        }

        $displayName = trim(strip_tags($validated['display_name']));
        $avatarConfig = is_array($validated['avatar_config'] ?? null) ? $validated['avatar_config'] : ($selectedAvatarMeta['default_colors'] ?? []);

        if ($participant) {
            $participant->update([
                'display_name' => $displayName,
                'role' => $role,
                'is_vip' => $isVip,
                'avatar_id' => $resolvedAvatarId,
                'avatar_config_json' => $avatarConfig,
                'preferred_quality' => $validated['preferred_quality'] ?? 'auto',
                'last_seen_at' => now(),
            ]);
        } else {
            $allocatedInstance = $this->spatial->allocateInstance($event, new MetaverseParticipant([
                'role' => $role,
                'is_vip' => $isVip,
                'guest_id' => $guest?->id,
            ]));

            $participant = MetaverseParticipant::create([
                'metaverse_event_id' => $event->id,
                'guest_id' => $guest?->id,
                'user_id' => $user?->id,
                'access_code_id' => $accessCode?->id,
                'display_name' => $displayName,
                'role' => $role,
                'is_vip' => $isVip,
                'avatar_id' => $resolvedAvatarId,
                'avatar_config_json' => $avatarConfig,
                'preferred_quality' => $validated['preferred_quality'] ?? 'auto',
                'last_instance_id' => $allocatedInstance,
                'last_zone_id' => 'plaza_gate',
                'last_seen_at' => now(),
            ]);

            if ($accessCode) {
                $accessCode->increment('used_count');
            }
        }

        $issued = $this->tokens->issueTokens($event, $participant);
        $assignedSeat = $this->seatLocks->findMyAssignedSeat($event, $participant);
        $spawnPosition = $this->spatial->registerInitialSpawn($event, $participant);

        return response()->json([
            'success' => true,
            'session' => [
                'access_token' => $issued['access_token'],
                'refresh_token' => $issued['refresh_token'],
                'expires_in' => $issued['expires_in'],
                'participant_uuid' => $participant->participant_uuid,
                'session_id' => $participant->session_id,
                'guest_id' => $participant->guest_id,
                'display_name' => $participant->display_name,
                'role' => $participant->role,
                'is_vip' => (bool) $participant->is_vip,
                'can_control_dj_deck' => $participant->canControlDjDeck(),
                'avatar_id' => $participant->avatar_id,
                'avatar_config' => $participant->avatar_config_json,
                'preferred_quality' => $participant->preferred_quality,
                'instance_id' => $participant->last_instance_id,
                'last_position' => $participant->last_position_json,
                'spawn_position' => $spawnPosition,
            ],
            'assigned_seat' => $assignedSeat,
            'server_now_utc' => now()->utc()->toIso8601String(),
        ]);
    }

    /**
     * Khôi phục phiên, nhân vật, quyền VIP và vị trí gần nhất khi F5 hoặc rớt mạng.
     */
    public function refreshSession(Request $request, string $slug): JsonResponse
    {
        $event = MetaverseEvent::where('slug', $slug)->firstOrFail();
        $this->lifecycle->syncEventState($event);

        $validated = $request->validate([
            'refresh_token' => ['required', 'string', 'min:32', 'max:128'],
        ]);

        $hash = hash('sha256', trim($validated['refresh_token']));
        $participant = MetaverseParticipant::where('metaverse_event_id', $event->id)
            ->where('refresh_token_hash', $hash)
            ->first();

        if (! $participant || $participant->isBanned()) {
            return response()->json([
                'success' => false,
                'code' => 'SESSION_INVALID',
                'message' => 'Phiên tham dự không còn hiệu lực. Vui lòng tham gia lại.',
            ], 401);
        }

        if (! $event->isGuestEnterable() && $participant->role !== 'host') {
            return response()->json([
                'success' => false,
                'code' => 'EVENT_EXPIRED',
                'message' => 'Sự kiện đám cưới online đã kết thúc.',
            ], 403);
        }

        $issued = $this->tokens->issueTokens($event, $participant);
        $assignedSeat = $this->seatLocks->findMyAssignedSeat($event, $participant);

        return response()->json([
            'success' => true,
            'session' => [
                'access_token' => $issued['access_token'],
                'refresh_token' => $issued['refresh_token'],
                'expires_in' => $issued['expires_in'],
                'participant_uuid' => $participant->participant_uuid,
                'session_id' => $participant->session_id,
                'guest_id' => $participant->guest_id,
                'display_name' => $participant->display_name,
                'role' => $participant->role,
                'is_vip' => (bool) $participant->is_vip,
                'can_control_dj_deck' => $participant->canControlDjDeck(),
                'avatar_id' => $participant->avatar_id,
                'avatar_config' => $participant->avatar_config_json,
                'preferred_quality' => $participant->preferred_quality,
                'instance_id' => $participant->last_instance_id,
                'last_position' => $participant->last_position_json,
            ],
            'assigned_seat' => $assignedSeat,
        ]);
    }

    public function updateAvatar(Request $request, string $slug): JsonResponse
    {
        $event = MetaverseEvent::where('slug', $slug)->firstOrFail();
        $participant = $this->requireAuthenticatedParticipant($request, $event);

        $allowedAvatarIds = $this->getAllowedAvatarIds();
        $validated = $request->validate([
            'avatar_id' => ['required', Rule::in($allowedAvatarIds)],
            'avatar_config' => ['nullable', 'array'],
            'preferred_quality' => ['nullable', Rule::in(['auto', 'ultra', 'high', 'medium', 'low', 'viewer'])],
        ]);

        $resolvedAvatarId = $this->normalizeAvatarId($validated['avatar_id']);
        $meta = collect(config('metaverse.avatar_catalog', []))->firstWhere('id', $resolvedAvatarId);
        $restrictedRoles = $meta['restricted_roles'] ?? [];
        if (! empty($restrictedRoles) && ! in_array($participant->role, $restrictedRoles, true)) {
            return response()->json(['success' => false, 'message' => 'Không được phép chọn trang phục Cô Dâu / Chú Rể.'], 403);
        }

        $participant->update([
            'avatar_id' => $resolvedAvatarId,
            'avatar_config_json' => $validated['avatar_config'] ?? $participant->avatar_config_json,
            'preferred_quality' => $validated['preferred_quality'] ?? $participant->preferred_quality,
        ]);

        return response()->json(['success' => true, 'avatar_id' => $participant->avatar_id, 'avatar_config' => $participant->avatar_config_json]);
    }

    /**
     * @return array<int, string>
     */
    protected function getAllowedAvatarIds(): array
    {
        $catalogIds = array_column(config('metaverse.avatar_catalog', []), 'id');
        $aliasIds = array_keys(config('metaverse.avatar_aliases', []));

        return array_values(array_unique(array_merge($catalogIds, $aliasIds)));
    }

    protected function normalizeAvatarId(string $avatarId): string
    {
        $aliases = config('metaverse.avatar_aliases', []);

        return $aliases[$avatarId] ?? $avatarId;
    }

    public function mySeat(Request $request, string $slug): JsonResponse
    {
        $event = MetaverseEvent::where('slug', $slug)->firstOrFail();
        $participant = $this->requireAuthenticatedParticipant($request, $event);

        $assigned = $this->seatLocks->findMyAssignedSeat($event, $participant);

        return response()->json([
            'success' => true,
            'assigned_seat' => $assigned,
            'occupied_seats' => $this->seatLocks->getOccupiedSeats($event, $participant->last_instance_id ?: 'main-0'),
        ]);
    }

    public function occupySeat(Request $request, string $slug, int $seatId): JsonResponse
    {
        $event = MetaverseEvent::where('slug', $slug)->firstOrFail();
        $participant = $this->requireAuthenticatedParticipant($request, $event);
        $seat = MetaverseSeat::with('tableMapping')->where('metaverse_event_id', $event->id)->findOrFail($seatId);

        $res = $this->seatLocks->occupySeat($event, $participant, $seat, $participant->last_instance_id ?: 'main-0');

        return response()->json($res, $res['ok'] ? 200 : ($res['code'] === 'SEAT_FORBIDDEN' ? 403 : 409));
    }

    public function releaseSeat(Request $request, string $slug): JsonResponse
    {
        $event = MetaverseEvent::where('slug', $slug)->firstOrFail();
        $participant = $this->requireAuthenticatedParticipant($request, $event);

        $released = $this->seatLocks->releaseParticipantSeat($event, $participant, $participant->last_instance_id ?: 'main-0');

        return response()->json(['success' => true, 'released' => $released]);
    }

    /**
     * Đồng bộ trạng thái tức thời tương thích Hosting (Redis / Cache) — không ghi DB mỗi nhịp.
     */
    public function liveState(Request $request, string $slug): JsonResponse
    {
        $event = MetaverseEvent::where('slug', $slug)->firstOrFail();
        if (! $event->allow_public_access) {
            $user = $request->user();
            $isOwnerOrAdmin = $user && ($user->isAdmin() || ($event->wedding && (int) $event->wedding->user_id === (int) $user->id));
            if (! $isOwnerOrAdmin) {
                $this->requireAuthenticatedParticipant($request, $event);
            }
        }
        $sync = $this->lifecycle->syncEventState($event);
        $store = $this->cache->store();

        $presenceMap = $store->get("mv:evt:{$event->id}:presence_list", []);
        $nowTs = time();
        $ttl = max(6, (int) config('metaverse.presence_ttl_seconds', 8));
        $activePeers = [];

        if (is_array($presenceMap)) {
            foreach ($presenceMap as $uuid => $peer) {
                if (is_array($peer) && ($nowTs - (int) ($peer['ts'] ?? 0)) <= $ttl) {
                    $activePeers[] = [
                        'participant_uuid' => $uuid,
                        'display_name' => $peer['display_name'] ?? 'Khách mời',
                        'role' => $peer['role'] ?? 'guest',
                        'is_vip' => (bool) ($peer['is_vip'] ?? false),
                        'avatar_id' => $peer['avatar_id'] ?? 'gentleman_vest_navy',
                        'x' => (float) ($peer['x'] ?? 0),
                        'y' => (float) ($peer['y'] ?? 0),
                        'z' => (float) ($peer['z'] ?? 0),
                        'yaw' => (float) ($peer['yaw'] ?? 0),
                        'zone' => $peer['zone'] ?? 'plaza_gate',
                        'anim' => $peer['anim'] ?? 'idle',
                    ];
                }
            }
        }

        return response()->json([
            'success' => true,
            'server_now_utc' => now()->utc()->toIso8601String(),
            'status' => $event->status,
            'status_label' => $event->status_label,
            'closes_at_utc' => $event->closes_at->toIso8601String(),
            'active_timeline' => $sync['active_item'] ? [
                'id' => $sync['active_item']->id,
                'title' => $sync['active_item']->title,
                'activity_type' => $sync['active_item']->activity_type,
                'lighting_preset' => $sync['active_item']->lighting_preset,
            ] : null,
            'announcement' => $store->get("mv:evt:{$event->id}:announcement"),
            'occupied_seats' => $this->seatLocks->getOccupiedSeats($event, 'main-0'),
            'online_count' => count($activePeers),
            'peers' => array_slice($activePeers, 0, 60),
        ]);
    }

    /**
     * Nhận vị trí & trạng thái online ngắn hạn vào Redis/Cache (tuyệt đối không ghi MySQL mỗi frame).
     */
    public function heartbeatPresence(Request $request, string $slug): JsonResponse
    {
        $event = MetaverseEvent::where('slug', $slug)->firstOrFail();
        $participant = $this->requireAuthenticatedParticipant($request, $event);

        $validated = $request->validate([
            'x' => ['required', 'numeric', 'min:-20', 'max:20'],
            'y' => ['required', 'numeric', 'min:-1', 'max:6'],
            'z' => ['required', 'numeric', 'min:-16', 'max:35'],
            'yaw' => ['required', 'numeric', 'min:-10', 'max:10'],
            'zone' => ['nullable', 'string', 'max:40'],
            'anim' => ['nullable', 'string', 'max:24'],
        ]);

        // Kẹp phạm vi hợp lệ trên server chống giả mạo tọa độ ra ngoài hàng rào
        $x = max(-13.3, min(13.3, (float) $validated['x']));
        $y = max(0.0, min(2.5, (float) $validated['y']));
        $z = max(-11.35, min(28.15, (float) $validated['z']));

        $key = "mv:evt:{$event->id}:presence_list";
        $store = $this->cache->store();
        $list = $store->get($key, []);
        if (! is_array($list)) {
            $list = [];
        }

        $nowTs = time();
        $ttl = max(6, (int) config('metaverse.presence_ttl_seconds', 8));
        $list[$participant->participant_uuid] = [
            'display_name' => $participant->display_name,
            'role' => $participant->role,
            'is_vip' => (bool) $participant->is_vip,
            'avatar_id' => $participant->avatar_id,
            'x' => round($x, 2),
            'y' => round($y, 2),
            'z' => round($z, 2),
            'yaw' => round((float) $validated['yaw'], 3),
            'zone' => (string) ($validated['zone'] ?? 'plaza_gate'),
            'anim' => (string) ($validated['anim'] ?? 'idle'),
            'ts' => $nowTs,
        ];

        // Dọn peer đã thoát quá TTL
        foreach ($list as $uuid => $entry) {
            if (($nowTs - (int) ($entry['ts'] ?? 0)) > $ttl) {
                unset($list[$uuid]);
            }
        }

        $store->put($key, $list, 120);

        return response()->json([
            'success' => true,
            'online_count' => count($list),
            'is_muted_by_host' => (bool) $participant->is_muted_by_host,
        ]);
    }

    protected function requireAuthenticatedParticipant(Request $request, MetaverseEvent $event): MetaverseParticipant
    {
        $bearer = $request->bearerToken() ?: (string) $request->header('X-Metaverse-Token', '');
        $participant = $this->tokens->resolveParticipantFromToken($bearer, $event);

        if (! $participant) {
            abort(401, 'Phiên tham dự không hợp lệ hoặc đã hết hạn.');
        }

        return $participant;
    }
}
