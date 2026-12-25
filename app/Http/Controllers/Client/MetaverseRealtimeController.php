<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\MetaverseEvent;
use App\Models\MetaverseParticipant;
use App\Services\Metaverse\MetaverseCacheResolver;
use App\Services\Metaverse\MetaverseChoreographyService;
use App\Services\Metaverse\MetaverseCommerceService;
use App\Services\Metaverse\MetaverseDjMusicService;
use App\Services\Metaverse\MetaverseLifecycleService;
use App\Services\Metaverse\MetaverseLivestreamService;
use App\Services\Metaverse\MetaverseSeatLockService;
use App\Services\Metaverse\MetaverseSocialService;
use App\Services\Metaverse\MetaverseSpatialService;
use App\Services\Metaverse\MetaverseTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MetaverseRealtimeController extends Controller
{
    public function __construct(
        protected MetaverseTokenService $tokens,
        protected MetaverseSpatialService $spatial,
        protected MetaverseSocialService $social,
        protected MetaverseLifecycleService $lifecycle,
        protected MetaverseSeatLockService $seatLocks,
        protected MetaverseLivestreamService $livestream,
        protected MetaverseCommerceService $commerce,
        protected MetaverseChoreographyService $choreography,
        protected MetaverseDjMusicService $djMusic,
        protected MetaverseCacheResolver $cache
    ) {}

    /**
     * Nhịp đồng bộ tổng hợp (Phase 4 & 5):
     * - Xác minh chuyển động authoritative (anti-cheat speed/teleport/wall/stage).
     * - Lọc Interest Management (AOI 4 vòng).
     * - Kiểm tra Hysteresis khoảng cách Voice/Chat + trả lời mời đồng thuận & tín hiệu WebRTC riêng tư.
     * - Không ghi SQL mỗi nhịp (100% Redis / Cache Store).
     */
    public function syncTick(Request $request, string $slug): JsonResponse
    {
        $event = $this->resolveEventBySlug($slug);
        $participant = $this->requireParticipant($request, $event);

        $validated = $request->validate([
            'x' => ['required', 'numeric', 'min:-50', 'max:50'],
            'y' => ['required', 'numeric', 'min:-2', 'max:10'],
            'z' => ['required', 'numeric', 'min:-50', 'max:50'],
            'yaw' => ['required', 'numeric', 'min:-20', 'max:20'],
            'anim' => ['nullable', 'string', 'max:20'],
            'seq' => ['nullable', 'integer', 'min:0'],
            'is_seated' => ['nullable', 'boolean'],
            'seat_id' => ['nullable', 'integer'],
            'dj_playlist_ver' => ['nullable', 'string', 'max:32'],
        ]);

        // Đường nóng 0 SQL: tự động dùng lịch trình đã đệm trong Cache, chỉ chạm DB khi đổi pha sự kiện
        $sync = $this->lifecycle->syncEventStateHotPath($event);
        if (! $event->isGuestEnterable() && $participant->role !== 'host') {
            return response()->json([
                'success' => false,
                'code' => 'EVENT_EXPIRED',
                'status' => $event->status,
                'message' => 'Sự kiện đám cưới online đã kết thúc thời hạn hoạt động.',
            ], 403);
        }

        $instanceId = $participant->last_instance_id ?: 'main-0';
        $announcement = $this->cache->store()->get("mv:evt:{$event->id}:announcement");
        $liveState = $this->livestream->getLiveState($event);
        $mcQueue = $this->commerce->getMcQueueSnapshot($event);
        $fxEvents = $this->commerce->getActiveFxEvents($event);
        $occupiedSeats = $this->seatLocks->getOccupiedSeats($event, $instanceId);
        // Đọc danh sách nhân vật 1 lần duy nhất cho cả seatedTables & syncMovementAndGetAoi (giảm 50% đọc Cache!)
        $activeEntities = $this->spatial->getRoomView($event, $instanceId, $participant->participant_uuid);
        $seatedTables = $this->spatial->extractAuthoritativeSeatedTables($event, $instanceId, $occupiedSeats, $activeEntities);
        $choreo = $this->choreography->buildSnapshot(
            $event,
            $sync['active_item'],
            $liveState,
            $mcQueue,
            is_array($announcement) ? $announcement : null,
            $seatedTables
        );

        $allowStageForGuests = (bool) ($choreo['dj_mode'] ?? false);
        $spatialData = $this->spatial->syncMovementAndGetAoi($event, $participant, $validated, $allowStageForGuests, $activeEntities);
        $socialState = $this->social->syncParticipantSocialState($event, $participant);
        $voiceSignals = $this->social->drainVoiceSignals($event, $participant);

        // Chỉ gửi lại mảng playlist đầy đủ khi client chưa có hoặc Admin vừa sửa danh sách nhạc (tiết kiệm băng thông cực lớn!)
        $clientPlaylistVer = isset($validated['dj_playlist_ver']) ? trim((string) $validated['dj_playlist_ver']) : '';
        $includePlaylist = $clientPlaylistVer === '' || $clientPlaylistVer !== $this->djMusic->getPlaylistVersion();
        $djDeck = $this->djMusic->getDeckSnapshot($event, $includePlaylist, $participant, false, $allowStageForGuests);

        $activeChapter = $choreo['active_chapter'] ?? null;
        $vnTz = $event->getVietnamTimezone();

        return response()->json([
            'success' => true,
            'status' => $event->status,
            'timezone' => $vnTz,
            'server_now_utc' => now($vnTz)->toIso8601String(),
            'active_timeline' => $sync['active_item'] ? [
                'id' => $sync['active_item']->id,
                'title' => $sync['active_item']->title,
                'activity_type' => $sync['active_item']->activity_type,
                'lighting_preset' => $sync['active_item']->lighting_preset,
                'day_offset' => (int) ($sync['active_item']->day_offset ?? 0),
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
            'announcement' => $announcement,
            'occupied_seats' => $occupiedSeats,
            'spatial' => $spatialData,
            'social' => $socialState,
            'voice_signals' => $voiceSignals,
            'livestream' => $liveState,
            'mc_queue' => $mcQueue,
            'fx_events' => $fxEvents,
            'choreography' => $choreo,
            'dj_deck' => $djDeck,
        ]);
    }

    /**
     * Rời khỏi không gian 3D tức thì (gọi khi đóng tab / đóng trình duyệt qua sendBeacon hoặc fetch keepalive):
     * - Xóa ngay nhân vật khỏi Spatial Cache & Presence List để mọi tài khoản khác thấy biến mất ngay lập tức.
     * - Trả lại ghế tiệc đang ngồi & rời nhóm Voice/Chat để không để lại nhân vật bóng ma.
     */
    public function leaveWorld(Request $request, string $slug): JsonResponse
    {
        $event = $this->resolveEventBySlug($slug);
        $participant = $this->requireParticipant($request, $event);
        $instanceId = $participant->last_instance_id ?: 'main-0';

        $this->spatial->removeParticipantFromWorld($event, $participant);
        $this->seatLocks->releaseParticipantSeat($event, $participant, $instanceId);
        $this->social->leaveGroup($event, $participant, 'voice');
        $this->social->leaveGroup($event, $participant, 'text');

        $participant->forceFill(['last_seen_at' => now()])->saveQuietly();

        return response()->json([
            'success' => true,
            'left' => true,
            'participant_uuid' => $participant->participant_uuid,
        ]);
    }

    public function emote(Request $request, string $slug): JsonResponse
    {
        $event = $this->resolveEventBySlug($slug);
        $participant = $this->requireParticipant($request, $event);

        $validated = $request->validate([
            'emote' => ['required', Rule::in(MetaverseSpatialService::ALLOWED_EMOTES)],
        ]);

        $res = $this->spatial->triggerEmote($event, $participant, $validated['emote']);

        return response()->json($res, $res['ok'] ? 200 : 429);
    }

    /**
     * Bàn Điều Khiển Nhạc DJ Chung (chỉ khách có mã VIP hoặc Chủ tiệc mới có quyền đổi bài, tạm dừng và tua nhạc).
     */
    public function controlDjDeck(Request $request, string $slug): JsonResponse
    {
        $event = $this->resolveEventBySlug($slug);
        $participant = $this->requireParticipant($request, $event);

        $validated = $request->validate([
            'action' => ['required', Rule::in(['select', 'next', 'prev', 'seek', 'toggle_play'])],
            'track_id' => ['nullable', 'integer', 'min:1'],
            'position_sec' => ['nullable', 'numeric', 'min:0', 'max:86400'],
            'is_playing' => ['nullable', 'boolean'],
        ]);

        // Kiểm tra theo đồng hồ máy chủ: hết khung giờ DJ thì đóng hoàn toàn quyền điều khiển Bàn Nhạc DJ
        $sync = $this->lifecycle->syncEventStateHotPath($event);
        $liveState = $this->livestream->getLiveState($event);
        $mcQueue = $this->commerce->getMcQueueSnapshot($event);
        $announcement = $this->cache->store()->get("mv:evt:{$event->id}:announcement");
        $choreo = $this->choreography->buildSnapshot(
            $event,
            $sync['active_item'],
            $liveState,
            $mcQueue,
            is_array($announcement) ? $announcement : null
        );
        $djModeActive = (bool) ($choreo['dj_mode'] ?? false);

        $res = $this->djMusic->applyGuestAction($event, $participant, (string) $validated['action'], $validated, $djModeActive);
        $status = $res['ok'] ? 200 : match ($res['code'] ?? '') {
            'VIP_REQUIRED', 'DJ_HOURS_ENDED' => 403,
            'RATE_LIMITED' => 429,
            'TRACK_NOT_FOUND' => 404,
            default => 422,
        };

        return response()->json($res, $status);
    }

    /**
     * Phát luồng nhạc DJ bảo mật từ storage/app/private chuẩn HTTP 206 Partial Content (Byte-Range),
     * chỉ phục vụ cho khách đã xác thực phiên tham dự đám cưới 3D (không public link file ra ngoài).
     */
    public function streamDjTrack(Request $request, string $slug, int $trackId): StreamedResponse|Response
    {
        $event = $this->resolveEventBySlug($slug);
        $this->requireParticipant($request, $event);

        $track = $this->djMusic->findCachedActiveTrack($trackId);
        if (! $track) {
            abort(404, 'Không tìm thấy bài nhạc đang kích hoạt.');
        }

        return $this->djMusic->streamTrackResponse($track, $request);
    }

    public function requestConversation(Request $request, string $slug): JsonResponse
    {
        $event = $this->resolveEventBySlug($slug);
        $participant = $this->requireParticipant($request, $event);

        $validated = $request->validate([
            'target_uuid' => ['required', 'uuid'],
            'channel' => ['required', Rule::in([MetaverseSocialService::CHANNEL_VOICE, MetaverseSocialService::CHANNEL_TEXT])],
        ]);

        $res = $this->social->requestConversation($event, $participant, $validated['target_uuid'], $validated['channel']);
        $status = $res['ok'] ? 200 : match ($res['code'] ?? '') {
            'RATE_LIMITED' => 429,
            'OUT_OF_RANGE', 'BLOCKED', 'BLOCKED_BY_GROUP_MEMBER', 'TARGET_DND', 'MUTED_BY_HOST' => 403,
            default => 422,
        };

        return response()->json($res, $status);
    }

    public function decideConsent(Request $request, string $slug): JsonResponse
    {
        $event = $this->resolveEventBySlug($slug);
        $participant = $this->requireParticipant($request, $event);

        $validated = $request->validate([
            'request_id' => ['required', 'string', 'max:40'],
            'decision' => ['required', Rule::in(['approve', 'reject'])],
        ]);

        $res = $this->social->decideConsent($event, $participant, $validated['request_id'], $validated['decision']);
        $status = $res['ok'] ? 200 : match ($res['code'] ?? '') {
            'NOT_AN_APPROVER' => 403,
            'REQUEST_NOT_FOUND' => 404,
            default => 409,
        };

        return response()->json($res, $status);
    }

    public function leaveGroup(Request $request, string $slug): JsonResponse
    {
        $event = $this->resolveEventBySlug($slug);
        $participant = $this->requireParticipant($request, $event);

        $validated = $request->validate([
            'channel' => ['required', Rule::in([MetaverseSocialService::CHANNEL_VOICE, MetaverseSocialService::CHANNEL_TEXT])],
        ]);

        $left = $this->social->leaveGroup($event, $participant, $validated['channel']);

        return response()->json(['success' => true, 'left' => $left]);
    }

    public function sendChat(Request $request, string $slug): JsonResponse
    {
        $event = $this->resolveEventBySlug($slug);
        $participant = $this->requireParticipant($request, $event);

        $validated = $request->validate([
            'group_id' => ['required', 'string', 'max:48'],
            'message' => ['required', 'string', 'min:1', 'max:500'],
        ]);

        $res = $this->social->sendProximityMessage($event, $participant, $validated['group_id'], $validated['message']);
        $status = $res['ok'] ? 200 : match ($res['code'] ?? '') {
            'RATE_LIMITED' => 429,
            'OUT_OF_RANGE', 'NOT_A_MEMBER', 'WRONG_CHANNEL' => 403,
            default => 422,
        };

        return response()->json($res, $status);
    }

    public function relayVoiceSignal(Request $request, string $slug): JsonResponse
    {
        $event = $this->resolveEventBySlug($slug);
        $participant = $this->requireParticipant($request, $event);

        $validated = $request->validate([
            'recipient_uuid' => ['required', 'uuid'],
            'type' => ['required', Rule::in(['offer', 'answer', 'ice', 'hangup'])],
            'payload' => ['required', 'array'],
        ]);

        $res = $this->social->relayVoiceSignal(
            $event,
            $participant,
            $validated['recipient_uuid'],
            $validated['type'],
            $validated['payload']
        );

        return response()->json($res, $res['ok'] ? 200 : 403);
    }

    public function toggleDnd(Request $request, string $slug): JsonResponse
    {
        $event = $this->resolveEventBySlug($slug);
        $participant = $this->requireParticipant($request, $event);

        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        $this->social->setDoNotDisturb($event, $participant, (bool) $validated['enabled']);

        return response()->json(['success' => true, 'dnd_invites' => (bool) $validated['enabled']]);
    }

    public function blockUser(Request $request, string $slug): JsonResponse
    {
        $event = $this->resolveEventBySlug($slug);
        $participant = $this->requireParticipant($request, $event);

        $validated = $request->validate([
            'target_uuid' => ['required', 'uuid'],
        ]);

        $this->social->blockParticipant($event, $participant, $validated['target_uuid']);

        return response()->json(['success' => true, 'message' => 'Đã chặn người dùng này.']);
    }

    public function reportUser(Request $request, string $slug): JsonResponse
    {
        $event = $this->resolveEventBySlug($slug);
        $participant = $this->requireParticipant($request, $event);

        $validated = $request->validate([
            'target_uuid' => ['required', 'uuid'],
            'category' => ['required', Rule::in(['harassment', 'spam', 'inappropriate_voice', 'griefing', 'other'])],
            'detail' => ['nullable', 'string', 'max:500'],
        ]);

        $reportId = $this->social->reportParticipant(
            $event,
            $participant,
            $validated['target_uuid'],
            $validated['category'],
            $validated['detail'] ?? null
        );

        return response()->json([
            'success' => true,
            'report_id' => $reportId,
            'message' => 'Đã gửi báo cáo tới Chủ thiệp để xử lý.',
        ], 201);
    }

    protected function resolveEventBySlug(string $slug): MetaverseEvent
    {
        $event = MetaverseEvent::findCachedBySlug($slug);
        if (! $event) {
            abort(404, 'Không tìm thấy sự kiện đám cưới 3D.');
        }

        return $event;
    }

    protected function requireParticipant(Request $request, MetaverseEvent $event): MetaverseParticipant
    {
        $bearer = $request->bearerToken()
            ?: (string) $request->header('X-Metaverse-Token', '')
            ?: (string) $request->input('token', '');
        $participant = $this->tokens->resolveParticipantFromToken($bearer, $event);

        if (! $participant) {
            abort(401, 'Phiên tham dự không hợp lệ hoặc đã hết hạn.');
        }

        return $participant;
    }
}
