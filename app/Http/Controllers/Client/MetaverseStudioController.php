<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\MetaverseAccessCode;
use App\Models\MetaverseEvent;
use App\Models\MetaverseGiftOrder;
use App\Models\MetaverseMcBooking;
use App\Models\MetaverseParticipant;
use App\Models\MetaverseSeat;
use App\Models\MetaverseTableMapping;
use App\Models\MetaverseTimelineItem;
use App\Models\MetaverseVenue;
use App\Models\User;
use App\Models\WeddingTable;
use App\Services\FeatureAccess;
use App\Services\Metaverse\MetaverseAccessCodeService;
use App\Services\Metaverse\MetaverseAuditService;
use App\Services\Metaverse\MetaverseCacheResolver;
use App\Services\Metaverse\MetaverseCommerceService;
use App\Services\Metaverse\MetaverseHydrationService;
use App\Services\Metaverse\MetaverseLifecycleService;
use App\Services\Metaverse\MetaverseLivestreamService;
use App\Services\Metaverse\MetaverseSeatLockService;
use App\Services\Metaverse\MetaverseTokenService;
use App\Services\PlanAccessService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class MetaverseStudioController extends Controller
{
    public function __construct(
        protected PlanAccessService $planAccess,
        protected MetaverseHydrationService $hydration,
        protected MetaverseLifecycleService $lifecycle,
        protected MetaverseAccessCodeService $accessCodes,
        protected MetaverseSeatLockService $seatLocks,
        protected MetaverseTokenService $tokens,
        protected MetaverseAuditService $audit,
        protected MetaverseLivestreamService $livestream,
        protected MetaverseCommerceService $commerce,
        protected MetaverseCacheResolver $cache
    ) {}

    /**
     * Wedding Control Center — Trang quản trị đám cưới 3D online cho từng thiệp cưới.
     */
    public function studio(Request $request, int $invitationId): View
    {
        $invitation = Invitation::with(['wedding.tables', 'wedding.guests', 'template', 'metaverseEvent.venue'])
            ->findOrFail($invitationId);

        $this->authorizeInvitationOwner($request->user(), $invitation);

        $user = $request->user();
        $effectivePlan = $this->planAccess->getEffectivePlanSlug($user, $invitation);
        $hasProAccess = app(FeatureAccess::class)->allows($user, 'metaverse', $invitation);
        $event = $invitation->metaverseEvent;

        if ($event) {
            $event->setRelation('invitation', $invitation);
            if ($invitation->wedding) {
                $event->setRelation('wedding', $invitation->wedding);
            }
            $this->hydration->syncSnapshotFromSourceInvitationIfNeeded($event);
            $this->lifecycle->syncEventState($event);
            $event->load([
                'venue',
                'accessCodes' => fn ($q) => $q->latest(),
                'tableMappings.weddingTable',
                'tableMappings.seats.assignedGuest',
                'timelineItems',
                'participants' => fn ($q) => $q->latest('last_seen_at')->limit(50),
                'auditLogs' => fn ($q) => $q->limit(30),
            ]);
        }

        $venues = MetaverseVenue::where('is_active', true)->get();
        $weddingTables = $invitation->wedding
            ? $invitation->wedding->tables()->orderBy('display_order')->orderBy('id')->get()
            : collect();
        $guests = $invitation->wedding
            ? $invitation->wedding->guests()->orderBy('name')->get()
            : collect();

        $occupiedSeats = $event ? $this->seatLocks->getOccupiedSeats($event) : [];
        $activePresence = $event ? $this->cache->store()->get("mv:evt:{$event->id}:presence_list", []) : [];
        $liveState = $event ? $this->livestream->getLiveState($event) : ['status' => 'idle'];
        $mcBookings = $event
            ? MetaverseMcBooking::where('metaverse_event_id', $event->id)->latest('id')->limit(30)->get()
            : collect();
        $giftOrders = $event
            ? MetaverseGiftOrder::where('metaverse_event_id', $event->id)->latest('id')->limit(30)->get()
            : collect();
        $commerceRevenueVnd = $event
            ? (int) MetaverseGiftOrder::where('metaverse_event_id', $event->id)->where('payment_status', MetaverseGiftOrder::PAY_PAID)->sum('amount_vnd')
                + (int) MetaverseMcBooking::where('metaverse_event_id', $event->id)->where('payment_status', MetaverseMcBooking::PAY_PAID)->sum('amount_vnd')
            : 0;

        return view('client.pages.account.metaverse-studio', [
            'invitation' => $invitation,
            'wedding' => $invitation->wedding,
            'event' => $event,
            'effectiveProfile' => $event ? $event->getEffectiveProfile() : [],
            'venues' => $venues,
            'weddingTables' => $weddingTables,
            'guests' => $guests,
            'hasProAccess' => $hasProAccess,
            'effectivePlan' => $effectivePlan,
            'effectivePlanLabel' => $this->planAccess->getTierLabel($effectivePlan),
            'isInvitationExpired' => $invitation->isExpired() || $invitation->isPurged(),
            'occupiedSeats' => $occupiedSeats,
            'onlineCount' => is_array($activePresence) ? count($activePresence) : 0,
            'cacheDriver' => $this->cache->storeName(),
            'codeTypes' => MetaverseAccessCode::TYPES,
            'issuedCodesFlash' => session('metaverse_issued_codes', []),
            'liveState' => $liveState,
            'mcBookings' => $mcBookings,
            'giftOrders' => $giftOrders,
            'commerceRevenueVnd' => $commerceRevenueVnd,
        ]);
    }

    /**
     * Khởi tạo đám cưới online 3D từ thiệp cưới (PRO only, chống tạo trùng, tự động hút dữ liệu).
     */
    public function create(Request $request, int $invitationId): JsonResponse|RedirectResponse
    {
        $invitation = Invitation::with(['wedding', 'template'])->findOrFail($invitationId);
        $user = $request->user();

        if (! $this->ownsInvitation($user, $invitation)) {
            abort(403, 'Bạn không có quyền thao tác với thiệp cưới này.');
        }

        if (! app(FeatureAccess::class)->allows($user, 'metaverse', $invitation)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'code' => 'PRO_REQUIRED',
                    'message' => 'Chỉ tài khoản sở hữu gói '.app(FeatureAccess::class)->planName('metaverse').' hợp lệ mới được tạo Đám cưới 3D Online.',
                    'upgrade_url' => route('checkout.show', app(FeatureAccess::class)->checkoutSlug('metaverse')),
                ], 403);
            }

            return redirect()
                ->route('account.metaverse.studio', $invitation->id)
                ->with('error', 'Chỉ tài khoản gói '.app(FeatureAccess::class)->planName('metaverse').' mới được phép tạo Đám cưới 3D Online.');
        }

        $validated = $request->validate([
            'venue_slug' => ['nullable', 'string', 'max:100'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ]);

        $idempotencyKey = $validated['idempotency_key']
            ?? $request->header('Idempotency-Key')
            ?? null;

        $result = $this->hydration->createOrReturnForInvitation(
            $user,
            $invitation,
            $validated['venue_slug'] ?? null,
            is_string($idempotencyKey) ? trim($idempotencyKey) : null
        );

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'created' => $result['created'],
                'event' => [
                    'id' => $result['event']->id,
                    'uuid' => $result['event']->uuid,
                    'slug' => $result['event']->slug,
                    'status' => $result['event']->status,
                    'opens_at' => $result['event']->opens_at->toIso8601String(),
                    'closes_at' => $result['event']->closes_at->toIso8601String(),
                    'world_url' => route('metaverse.world.show', $result['event']->slug),
                    'studio_url' => route('account.metaverse.studio', $invitation->id),
                ],
                'issued_codes' => $result['issued_codes'],
            ], $result['created'] ? 201 : 200);
        }

        return redirect()
            ->route('account.metaverse.studio', $invitation->id)
            ->with('success', $result['created']
                ? 'Đã khởi tạo Đám cưới 3D Online thành công và tự động đồng bộ dữ liệu từ thiệp cưới!'
                : 'Đám cưới 3D Online đã được khởi tạo trước đó.')
            ->with('metaverse_issued_codes', $result['issued_codes']);
    }

    /**
     * Cập nhật tùy chỉnh riêng cho đám cưới online mà KHÔNG sửa thiệp gốc.
     */
    public function updateSettings(Request $request, int $eventId): JsonResponse
    {
        $event = MetaverseEvent::with('wedding')->findOrFail($eventId);
        $this->authorizeEventManage($request->user(), $event);

        $validated = $request->validate([
            'event_title' => ['sometimes', 'string', 'max:160'],
            'groom_name' => ['sometimes', 'string', 'max:120'],
            'bride_name' => ['sometimes', 'string', 'max:120'],
            'wedding_date' => ['sometimes', 'date_format:Y-m-d'],
            'venue_name' => ['sometimes', 'string', 'max:200'],
            'venue_address' => ['sometimes', 'nullable', 'string', 'max:300'],
            'story' => ['sometimes', 'nullable', 'string', 'max:3000'],
            'music_url' => ['sometimes', 'nullable', 'string', 'max:500'],
            'wedding_video_url' => ['sometimes', 'nullable', 'url', 'max:500'],
            'allow_public_access' => ['sometimes', 'boolean'],
            'enable_paid_mc' => ['sometimes', 'boolean'],
            'paid_mc_price_vnd' => ['sometimes', 'integer', 'min:10000', 'max:50000000'],
            'paid_mc_duration_sec' => ['sometimes', 'integer', 'min:30', 'max:1800'],
            'voice_radius_m' => ['sometimes', 'integer', 'min:3', 'max:25'],
            'show_weather_fx' => ['sometimes', 'boolean'],
            'enable_fireworks' => ['sometimes', 'boolean'],
            'status_action' => ['sometimes', Rule::in(['activate_preview', 'cancel'])],
        ]);

        $profileKeys = ['event_title', 'groom_name', 'bride_name', 'wedding_date', 'venue_name', 'venue_address', 'story', 'music_url', 'wedding_video_url'];
        $settingsKeys = ['allow_public_access', 'enable_paid_mc', 'paid_mc_price_vnd', 'paid_mc_duration_sec', 'voice_radius_m', 'show_weather_fx', 'enable_fireworks'];

        $profilePatch = array_intersect_key($validated, array_flip($profileKeys));
        $settingsPatch = array_intersect_key($validated, array_flip($settingsKeys));

        $updated = $this->hydration->updateIndependentOverrides($event, $profilePatch, $settingsPatch, $request->user());

        if (($validated['status_action'] ?? null) === 'cancel') {
            $updated->update(['status' => MetaverseEvent::STATUS_CANCELLED]);
            $this->audit->record($updated, 'event.cancelled', 'Chủ thiệp đã hủy sự kiện Đám cưới 3D Online.', 'host', $request->user()->id);
        }

        $tz = $updated->getVietnamTimezone();

        return response()->json([
            'success' => true,
            'message' => 'Đã lưu tùy chỉnh Đám cưới 3D Online (không làm thay đổi thiệp gốc).',
            'customized_fields' => $updated->customized_fields_json ?? [],
            'effective_profile' => $updated->getEffectiveProfile(),
            'settings' => $updated->settings_json,
            'wedding_date' => $updated->getCanonicalWeddingDate()->format('Y-m-d'),
            'opens_at_vn' => $updated->opens_at?->copy()->setTimezone($tz)->toIso8601String(),
            'closes_at_vn' => $updated->closes_at?->copy()->setTimezone($tz)->toIso8601String(),
        ]);
    }

    /**
     * Đồng bộ lại dữ liệu từ thiệp gốc (safe_merge không ghi đè trường đã tùy chỉnh, hoặc force_overwrite).
     */
    public function syncFromInvitation(Request $request, int $eventId): JsonResponse
    {
        $event = MetaverseEvent::with('wedding')->findOrFail($eventId);
        $this->authorizeEventManage($request->user(), $event);

        $validated = $request->validate([
            'mode' => ['nullable', Rule::in(['safe_merge', 'force_overwrite'])],
        ]);

        $mode = $validated['mode'] ?? 'safe_merge';
        $report = $this->hydration->resyncFromInvitation($event, $mode, $request->user());

        return response()->json([
            'success' => true,
            'message' => $mode === 'force_overwrite'
                ? 'Đã đồng bộ và ghi đè toàn bộ dữ liệu từ thiệp gốc.'
                : 'Đã đồng bộ an toàn từ thiệp gốc (giữ nguyên các trường bạn đã tùy chỉnh riêng).',
            'report' => $report,
            'effective_profile' => $event->fresh()->getEffectiveProfile(),
        ]);
    }

    /**
     * Tạo mới mã tham gia (hỗ trợ đầy đủ 9 loại mã, trả plain_code 1 lần duy nhất).
     */
    public function storeAccessCode(Request $request, int $eventId): JsonResponse
    {
        $event = MetaverseEvent::with('wedding')->findOrFail($eventId);
        $this->authorizeEventManage($request->user(), $event);

        $validated = $request->validate([
            'code_type' => ['required', Rule::in(MetaverseAccessCode::TYPES)],
            'label' => ['nullable', 'string', 'max:120'],
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'guest_id' => ['nullable', 'integer'],
            'custom_code' => ['nullable', 'string', 'min:4', 'max:24', 'regex:/^[A-Za-z0-9\-_]+$/'],
        ]);

        $guest = null;
        if (! empty($validated['guest_id'])) {
            $guest = Guest::where('wedding_id', $event->wedding_id)
                ->where('id', (int) $validated['guest_id'])
                ->firstOrFail();
        }

        $created = $this->accessCodes->createCode(
            $event,
            $validated['code_type'],
            $validated['label'] ?? null,
            $validated['max_uses'] ?? null,
            $guest,
            $request->user()->id,
            $validated['custom_code'] ?? null
        );

        $this->audit->record(
            $event,
            'access_code.created',
            "Tạo mã tham gia loại {$created['code']->code_type} ({$created['code']->label}).",
            'host',
            $request->user()->id,
            'MetaverseAccessCode',
            (string) $created['code']->id,
            ['code_type' => $created['code']->code_type, 'max_uses' => $created['code']->max_uses]
        );

        return response()->json([
            'success' => true,
            'code' => [
                'id' => $created['code']->id,
                'code_type' => $created['code']->code_type,
                'type_label' => MetaverseAccessCode::typeLabel($created['code']->code_type),
                'label' => $created['code']->label,
                'preview' => $created['code']->code_preview,
                'role_granted' => $created['code']->role_granted,
                'grants_vip' => $created['code']->grants_vip,
                'max_uses' => $created['code']->max_uses,
                'plain_code' => $created['plain_code'],
            ],
        ], 201);
    }

    public function revokeAccessCode(Request $request, int $eventId, int $codeId): JsonResponse
    {
        $event = MetaverseEvent::with('wedding')->findOrFail($eventId);
        $this->authorizeEventManage($request->user(), $event);

        $code = MetaverseAccessCode::where('metaverse_event_id', $event->id)->findOrFail($codeId);
        $code->update(['revoked_at' => now()]);

        $this->audit->record(
            $event,
            'access_code.revoked',
            "Thu hồi mã tham gia #{$code->id} ({$code->code_preview}).",
            'host',
            $request->user()->id,
            'MetaverseAccessCode',
            (string) $code->id
        );

        return response()->json(['success' => true, 'message' => 'Đã thu hồi mã tham gia.']);
    }

    /**
     * Thêm hoạt động vào lịch trình tự động Wedding Timeline Engine.
     */
    public function storeTimelineItem(Request $request, int $eventId): JsonResponse
    {
        $event = MetaverseEvent::with('wedding')->findOrFail($eventId);
        $this->authorizeEventManage($request->user(), $event);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'activity_type' => ['required', 'string', 'max:40'],
            'day_offset' => ['required', 'integer', 'min:-1', 'max:2'],
            'start_time' => ['required', 'regex:/^\d{2}:\d{2}$/'],
            'end_time' => ['required', 'regex:/^\d{2}:\d{2}$/'],
            'priority' => ['nullable', 'integer', 'min:1', 'max:100'],
            'lighting_preset' => ['nullable', Rule::in(['dawn', 'morning', 'noon', 'sunset', 'night'])],
            'interrupt_policy' => ['nullable', Rule::in(['pause_and_resume', 'yield_to_livestream', 'never_interrupt', 'skip_if_missed'])],
        ]);

        $tz = $event->getVietnamTimezone();
        $appTz = (string) config('app.timezone', 'Asia/Ho_Chi_Minh');
        $baseDate = $event->getCanonicalWeddingDate()->addDays((int) $validated['day_offset']);
        [$sh, $sm] = explode(':', $validated['start_time']);
        [$eh, $em] = explode(':', $validated['end_time']);

        $startsAt = $baseDate->copy()->setTime((int) $sh, (int) $sm, 0)->setTimezone($appTz);
        $endsAt = ((int) $eh >= 24)
            ? $baseDate->copy()->addDay()->setTime(0, 0, 0)->setTimezone($appTz)
            : $baseDate->copy()->setTime((int) $eh, (int) $em, 0)->setTimezone($appTz);
        if ($endsAt->lte($startsAt)) {
            $endsAt = $startsAt->copy()->addMinutes(30);
        }

        $item = MetaverseTimelineItem::create([
            'metaverse_event_id' => $event->id,
            'title' => $validated['title'],
            'activity_type' => $validated['activity_type'],
            'day_offset' => (int) $validated['day_offset'],
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'priority' => (int) ($validated['priority'] ?? 60),
            'npc_script_json' => ['mode' => $validated['activity_type'], 'custom' => true],
            'lighting_preset' => $validated['lighting_preset'] ?? 'noon',
            'interrupt_policy' => $validated['interrupt_policy'] ?? 'yield_to_livestream',
            'display_order' => (int) $event->timelineItems()->max('display_order') + 1,
            'execution_state' => MetaverseTimelineItem::STATE_PENDING,
        ]);

        $this->lifecycle->syncTimelineItems($event);

        $this->audit->record($event, 'timeline.created', "Thêm hoạt động lịch trình: {$item->title}.", 'host', $request->user()->id, 'MetaverseTimelineItem', (string) $item->id);

        return response()->json(['success' => true, 'item' => $item->fresh()], 201);
    }

    public function updateTimelineItem(Request $request, int $eventId, int $itemId): JsonResponse
    {
        $event = MetaverseEvent::with('wedding')->findOrFail($eventId);
        $this->authorizeEventManage($request->user(), $event);

        $item = MetaverseTimelineItem::where('metaverse_event_id', $event->id)->findOrFail($itemId);

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:160'],
            'activity_type' => ['sometimes', 'string', 'max:40'],
            'day_offset' => ['sometimes', 'integer', 'min:-1', 'max:2'],
            'start_time' => ['sometimes', 'regex:/^\d{2}:\d{2}$/'],
            'end_time' => ['sometimes', 'regex:/^\d{2}:\d{2}$/'],
            'priority' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'lighting_preset' => ['sometimes', Rule::in(['dawn', 'morning', 'noon', 'sunset', 'night'])],
        ]);

        $patch = array_intersect_key($validated, array_flip(['title', 'activity_type', 'day_offset', 'priority', 'lighting_preset']));
        if (isset($validated['start_time']) || isset($validated['end_time']) || isset($validated['day_offset'])) {
            $tz = $event->getVietnamTimezone();
            $appTz = (string) config('app.timezone', 'Asia/Ho_Chi_Minh');
            $dayOffset = (int) ($validated['day_offset'] ?? $item->day_offset);
            $baseDate = $event->getCanonicalWeddingDate()->addDays($dayOffset);
            $startStr = $validated['start_time'] ?? $item->starts_at->copy()->setTimezone($tz)->format('H:i');
            $endStr = $validated['end_time'] ?? $item->ends_at->copy()->setTimezone($tz)->format('H:i');
            [$sh, $sm] = explode(':', $startStr);
            [$eh, $em] = explode(':', $endStr);
            $startsAt = $baseDate->copy()->setTime((int) $sh, (int) $sm, 0)->setTimezone($appTz);
            $endsAt = ((int) $eh >= 24)
                ? $baseDate->copy()->addDay()->setTime(0, 0, 0)->setTimezone($appTz)
                : $baseDate->copy()->setTime((int) $eh, (int) $em, 0)->setTimezone($appTz);
            if ($endsAt->lte($startsAt)) {
                $endsAt = $startsAt->copy()->addMinutes(30);
            }
            $patch['starts_at'] = $startsAt;
            $patch['ends_at'] = $endsAt;
        }
        $script = is_array($item->npc_script_json) ? $item->npc_script_json : [];
        $script['custom'] = true;
        $patch['npc_script_json'] = $script;

        $item->update($patch);
        $this->lifecycle->syncTimelineItems($event);
        $this->audit->record($event, 'timeline.updated', "Cập nhật lịch trình #{$item->id}: {$item->title}.", 'host', $request->user()->id, 'MetaverseTimelineItem', (string) $item->id);

        return response()->json(['success' => true, 'item' => $item->fresh()]);
    }

    public function deleteTimelineItem(Request $request, int $eventId, int $itemId): JsonResponse
    {
        $event = MetaverseEvent::with('wedding')->findOrFail($eventId);
        $this->authorizeEventManage($request->user(), $event);

        $item = MetaverseTimelineItem::where('metaverse_event_id', $event->id)->findOrFail($itemId);
        $title = $item->title;
        $item->delete();

        $this->audit->record($event, 'timeline.deleted', "Xóa hoạt động lịch trình: {$title}.", 'host', $request->user()->id, 'MetaverseTimelineItem', (string) $itemId);

        return response()->json(['success' => true]);
    }

    /**
     * Cập nhật liên kết bàn tiệc 3D (wedding_tables <-> venue_slot_key) và quyền bàn VIP.
     */
    public function updateTableMapping(Request $request, int $eventId): JsonResponse
    {
        $event = MetaverseEvent::with('wedding')->findOrFail($eventId);
        $this->authorizeEventManage($request->user(), $event);

        $validated = $request->validate([
            'mapping_id' => ['required', 'integer'],
            'wedding_table_id' => ['nullable', 'integer'],
            'display_name' => ['required', 'string', 'max:100'],
            'table_type' => ['required', Rule::in(['vip', 'family', 'bride', 'groom', 'standard', 'standing_zone', 'free_zone'])],
            'access_rule' => ['required', Rule::in(['assigned_only', 'vip_only', 'family_only', 'open'])],
        ]);

        $mapping = MetaverseTableMapping::where('metaverse_event_id', $event->id)
            ->findOrFail((int) $validated['mapping_id']);

        $weddingTableId = null;
        if (! empty($validated['wedding_table_id'])) {
            $wt = WeddingTable::where('wedding_id', $event->wedding_id)
                ->findOrFail((int) $validated['wedding_table_id']);
            $weddingTableId = $wt->id;
        }

        $mapping->update([
            'wedding_table_id' => $weddingTableId,
            'display_name' => $validated['display_name'],
            'table_type' => $validated['table_type'],
            'access_rule' => $validated['access_rule'],
        ]);

        MetaverseSeat::where('table_mapping_id', $mapping->id)->update([
            'is_vip_seat' => $validated['table_type'] === MetaverseTableMapping::TYPE_VIP,
        ]);

        $this->audit->record($event, 'table.mapped', "Cập nhật bàn 3D {$mapping->venue_slot_key} -> {$mapping->display_name} ({$mapping->table_type}).", 'host', $request->user()->id, 'MetaverseTableMapping', (string) $mapping->id);

        return response()->json(['success' => true, 'mapping' => $mapping->fresh('weddingTable')]);
    }

    /**
     * Điều phối / Quản trị khách mời (tắt mic / cấm tham gia + thu hồi token tức thì).
     */
    public function moderateParticipant(Request $request, int $eventId): JsonResponse
    {
        $event = MetaverseEvent::with('wedding')->findOrFail($eventId);
        $this->authorizeEventManage($request->user(), $event);

        $validated = $request->validate([
            'participant_uuid' => ['required', 'uuid'],
            'action' => ['required', Rule::in(['mute', 'unmute', 'ban', 'unban'])],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $participant = MetaverseParticipant::where('metaverse_event_id', $event->id)
            ->where('participant_uuid', $validated['participant_uuid'])
            ->firstOrFail();

        if ($validated['action'] === 'mute') {
            $participant->update(['is_muted_by_host' => true]);
        } elseif ($validated['action'] === 'unmute') {
            $participant->update(['is_muted_by_host' => false]);
        } elseif ($validated['action'] === 'ban') {
            $participant->update([
                'banned_at' => now(),
                'ban_reason' => $validated['reason'] ?? 'Vi phạm quy tắc ứng xử trong lễ cưới.',
            ]);
            $this->tokens->markParticipantBanned($participant->participant_uuid);
            if ($participant->session_id) {
                $this->tokens->revokeSession($participant->session_id);
            }
            $this->seatLocks->releaseParticipantSeat($event, $participant);
        } elseif ($validated['action'] === 'unban') {
            $participant->update(['banned_at' => null, 'ban_reason' => null]);
            $this->cache->store()->forget('mv:ban:'.$participant->participant_uuid);
        }

        $this->audit->record(
            $event,
            'moderation.'.$validated['action'],
            "Chủ thiệp thực hiện {$validated['action']} với khách {$participant->display_name}.",
            'host',
            $request->user()->id,
            'MetaverseParticipant',
            $participant->participant_uuid,
            ['reason' => $validated['reason'] ?? null]
        );

        return response()->json(['success' => true, 'participant' => $participant->fresh()]);
    }

    /**
     * Gửi thông báo toàn sảnh tới tất cả khách đang trực tuyến (lưu Redis/Cache 5 phút).
     */
    public function broadcastAnnouncement(Request $request, int $eventId): JsonResponse
    {
        $event = MetaverseEvent::with('wedding')->findOrFail($eventId);
        $this->authorizeEventManage($request->user(), $event);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:240'],
            'lighting_override' => ['nullable', Rule::in(['auto', 'dawn', 'morning', 'noon', 'sunset', 'night'])],
            'trigger_fireworks' => ['nullable', 'boolean'],
        ]);

        $payload = [
            'id' => bin2hex(random_bytes(8)),
            'message' => trim($validated['message']),
            'lighting_override' => $validated['lighting_override'] ?? 'auto',
            'trigger_fireworks' => (bool) ($validated['trigger_fireworks'] ?? false),
            'sent_at' => now()->toIso8601String(),
        ];

        $this->cache->store()->put("mv:evt:{$event->id}:announcement", $payload, 300);

        $this->audit->record(
            $event,
            'stage.announcement',
            "Phát thông báo toàn sảnh: {$payload['message']}",
            'host',
            $request->user()->id,
            'MetaverseEvent',
            (string) $event->id,
            $payload
        );

        return response()->json(['success' => true, 'announcement' => $payload]);
    }

    protected function authorizeInvitationOwner(User $user, Invitation $invitation): void
    {
        if (! $this->ownsInvitation($user, $invitation)) {
            abort(403, 'Bạn không có quyền truy cập thiệp cưới này.');
        }
    }

    protected function authorizeEventManage(User $user, MetaverseEvent $event): void
    {
        if (! Gate::forUser($user)->allows('manage', $event)) {
            abort(403, 'Bạn không có quyền quản trị Đám cưới 3D Online này.');
        }
    }

    protected function ownsInvitation(User $user, Invitation $invitation): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ((int) ($invitation->owner_user_id ?? 0) === (int) $user->id) {
            return true;
        }

        return $invitation->wedding && (int) $invitation->wedding->user_id === (int) $user->id;
    }
}
