<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\MetaverseEvent;
use App\Models\MetaverseGiftOrder;
use App\Models\MetaverseLivestream;
use App\Models\MetaverseMcBooking;
use App\Models\MetaverseParticipant;
use App\Models\WeddingWish;
use App\Rules\NoProfanity;
use App\Services\Metaverse\MetaverseAuditService;
use App\Services\Metaverse\MetaverseCommerceService;
use App\Services\Metaverse\MetaverseLifecycleService;
use App\Services\Metaverse\MetaverseLivestreamService;
use App\Services\Metaverse\MetaverseTokenService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class MetaverseCommerceController extends Controller
{
    public function __construct(
        protected MetaverseLivestreamService $livestream,
        protected MetaverseCommerceService $commerce,
        protected MetaverseLifecycleService $lifecycle,
        protected MetaverseTokenService $tokens,
        protected MetaverseAuditService $audit
    ) {}

    /**
     * Host: Bắt đầu phát Livestream từ điện thoại (hoặc link HLS/MP4 ngoài) lên 2 màn hình LED 16:9 3D.
     */
    public function startLivestream(Request $request, int $eventId): JsonResponse
    {
        $event = MetaverseEvent::with('wedding')->findOrFail($eventId);
        if (! Gate::forUser($request->user())->allows('manage', $event)) {
            abort(403, 'Bạn không có quyền điều khiển Livestream sự kiện này.');
        }

        $validated = $request->validate([
            'mode' => ['nullable', Rule::in([MetaverseLivestream::MODE_MOBILE_CAMERA, MetaverseLivestream::MODE_EXTERNAL_URL, MetaverseLivestream::MODE_LIVEKIT])],
            'title' => ['nullable', 'string', 'max:160'],
            'stream_url' => ['nullable', 'url', 'max:500'],
        ]);

        $stream = $this->livestream->startLivestream($event, $request->user(), $validated);

        return response()->json([
            'success' => true,
            'message' => 'Đã bật phát trực tiếp lên 2 màn hình LED sân khấu 3D!',
            'livestream' => $this->livestream->getLiveState($event),
            'stream_id' => $stream->id,
        ]);
    }

    /**
     * Host: Đẩy khung hình WebP/JPEG trực tiếp từ camera điện thoại lên bộ đệm Cache cho màn LED 3D.
     */
    public function pushLivestreamFrame(Request $request, int $eventId): JsonResponse
    {
        $event = MetaverseEvent::with('wedding')->findOrFail($eventId);
        if (! Gate::forUser($request->user())->allows('manage', $event)) {
            abort(403, 'Bạn không có quyền đẩy hình Livestream sự kiện này.');
        }

        $validated = $request->validate([
            'frame_data_uri' => ['required', 'string', 'max:320000'],
        ]);

        $res = $this->livestream->pushMobileCameraFrame($event, $request->user(), $validated['frame_data_uri']);

        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    /**
     * Host: Đẩy đoạn âm thanh trực tiếp từ micro điện thoại/máy tính Chủ thiệp lên bộ đệm Cache cho thế giới 3D.
     */
    public function pushLivestreamAudio(Request $request, int $eventId): JsonResponse
    {
        $event = MetaverseEvent::with('wedding')->findOrFail($eventId);
        if (! Gate::forUser($request->user())->allows('manage', $event)) {
            abort(403, 'Bạn không có quyền đẩy âm thanh Livestream sự kiện này.');
        }

        $validated = $request->validate([
            'audio_data_uri' => ['required', 'string', 'max:290000'],
        ]);

        $res = $this->livestream->pushMobileAudioChunk($event, $request->user(), $validated['audio_data_uri']);

        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    /**
     * Host: Kết thúc Livestream & khôi phục lịch trình / hàng đợi MC.
     */
    public function stopLivestream(Request $request, int $eventId): JsonResponse
    {
        $event = MetaverseEvent::with('wedding')->findOrFail($eventId);
        if (! Gate::forUser($request->user())->allows('manage', $event)) {
            abort(403, 'Bạn không có quyền dừng Livestream sự kiện này.');
        }

        $this->livestream->stopLivestream($event, $request->user());
        $mcQueue = $this->commerce->advanceMcQueue($event);

        return response()->json([
            'success' => true,
            'message' => 'Đã kết thúc Livestream và khôi phục lịch trình sân khấu 3D.',
            'livestream' => $this->livestream->getLiveState($event),
            'mc_queue' => $mcQueue,
        ]);
    }

    /**
     * Host: Nút Ngắt Mic Khẩn Cấp đối với MC trả phí (< 200ms).
     */
    public function terminateMc(Request $request, int $eventId, int $bookingId): JsonResponse
    {
        $event = MetaverseEvent::with('wedding')->findOrFail($eventId);
        if (! Gate::forUser($request->user())->allows('manage', $event)) {
            abort(403, 'Bạn không có quyền ngắt mic MC sự kiện này.');
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:240'],
        ]);

        $res = $this->commerce->terminateMcByHost($event, $request->user(), $bookingId, $validated['reason'] ?? null);

        return response()->json($res);
    }

    /**
     * Public 3D Client: Tải khung hình Livestream mới nhất cho 2 màn LED 16:9 (Zero SQL).
     */
    public function latestLivestreamFrame(Request $request, string $slug): Response
    {
        $event = MetaverseEvent::findCachedBySlug($slug) ?? abort(404);
        if (! $event->allow_public_access) {
            $this->requireParticipant($request, $event);
        }
        $frame = $this->livestream->getLatestFrame($event);

        if (! $frame) {
            return response('', 204);
        }

        return response($frame['binary'], 200, [
            'Content-Type' => $frame['mime'],
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'X-Metaverse-Frame-Seq' => (string) $frame['seq'],
        ]);
    }

    /**
     * Public 3D Client: Tải đoạn âm thanh Livestream trực tiếp mới nhất (Zero SQL).
     */
    public function latestLivestreamAudio(Request $request, string $slug): Response
    {
        $event = MetaverseEvent::findCachedBySlug($slug) ?? abort(404);
        if (! $event->allow_public_access) {
            $this->requireParticipant($request, $event);
        }
        $seq = $request->query('seq');
        $requestedSeq = is_numeric($seq) && (int) $seq > 0 ? (int) $seq : null;
        $chunk = $this->livestream->getLatestAudioChunk($event, $requestedSeq);

        if (! $chunk) {
            return response('', 204);
        }

        return response($chunk['binary'], 200, [
            'Content-Type' => $chunk['mime'],
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'X-Metaverse-Audio-Seq' => (string) $chunk['seq'],
        ]);
    }

    /**
     * Guest: Tạo đơn Quà tặng / Hiệu ứng 3D (VietQR SePay).
     */
    public function checkoutGift(Request $request, string $slug): JsonResponse
    {
        $event = MetaverseEvent::where('slug', $slug)->firstOrFail();
        $participant = $this->requireParticipant($request, $event);

        $validated = $request->validate([
            'gift_type' => ['required', 'string', 'max:48'],
            'wish_message' => ['nullable', 'string', 'max:260'],
            'idempotency_key' => ['nullable', 'string', 'max:80'],
        ]);

        $idem = $validated['idempotency_key'] ?? $request->header('Idempotency-Key');
        $res = $this->commerce->checkoutGiftOrder(
            $event,
            $participant,
            $validated['gift_type'],
            $validated['wish_message'] ?? null,
            is_string($idem) ? trim($idem) : null
        );

        $status = $res['ok'] ? 201 : match ($res['code'] ?? '') {
            'PAYMENT_MAINTENANCE' => 503,
            default => 422,
        };

        return response()->json($res, $status);
    }

    /**
     * Guest: Đăng ký hàng đợi MC trực tiếp trả phí (VietQR SePay, bắt buộc kiểm tra mic & quy tắc).
     */
    public function checkoutMc(Request $request, string $slug): JsonResponse
    {
        $event = MetaverseEvent::where('slug', $slug)->firstOrFail();
        $participant = $this->requireParticipant($request, $event);

        $validated = $request->validate([
            'mic_verified' => ['required', 'boolean'],
            'rules_accepted' => ['required', 'boolean'],
            'idempotency_key' => ['nullable', 'string', 'max:80'],
        ]);

        $idem = $validated['idempotency_key'] ?? $request->header('Idempotency-Key');
        $res = $this->commerce->checkoutMcBooking(
            $event,
            $participant,
            (bool) $validated['mic_verified'],
            (bool) $validated['rules_accepted'],
            is_string($idem) ? trim($idem) : null
        );

        $status = $res['ok'] ? 201 : match ($res['code'] ?? '') {
            'PAYMENT_MAINTENANCE' => 503,
            'PAID_MC_DISABLED', 'MC_RESTRICTED', 'EVENT_NOT_ACTIVE' => 403,
            default => 422,
        };

        return response()->json($res, $status);
    }

    /**
     * Guest: Xác nhận bắt đầu lên sân khấu MC khi đang ở trạng thái CALLING.
     */
    public function startMcTurn(Request $request, string $slug): JsonResponse
    {
        $event = MetaverseEvent::where('slug', $slug)->firstOrFail();
        $participant = $this->requireParticipant($request, $event);

        $validated = $request->validate([
            'booking_id' => ['required', 'integer', 'min:1'],
        ]);

        $res = $this->commerce->startMcTurn($event, $participant, (int) $validated['booking_id']);

        return response()->json($res, $res['ok'] ? 200 : 409);
    }

    /**
     * Guest: Gửi lời chúc kỷ niệm cuối sự kiện (hoạt động xuyên suốt ACTIVE & ENDING, lưu vào WeddingWish gốc).
     */
    public function postMemoryWish(Request $request, string $slug): JsonResponse
    {
        $event = MetaverseEvent::with('wedding')->where('slug', $slug)->firstOrFail();
        $participant = $this->requireParticipant($request, $event);

        if (! $event->isGuestEnterable()) {
            return response()->json(['ok' => false, 'message' => 'Sự kiện đã đóng sổ lưu bút trực tuyến.'], 403);
        }

        if ($participant->isBanned() || $participant->is_muted_by_host) {
            return response()->json(['ok' => false, 'message' => 'Bạn hiện đang bị tạm khóa quyền gửi lời chúc trong sảnh cưới.'], 403);
        }

        $validated = $request->validate([
            'message' => ['required', 'string', 'min:2', 'max:500', new NoProfanity],
        ]);

        $clean = trim(strip_tags($validated['message']));
        $wish = WeddingWish::create([
            'wedding_id' => $event->wedding_id,
            'guest_id' => $participant->guest_id,
            'name' => $participant->display_name,
            'message' => $clean,
            'is_approved' => true,
            'is_private' => false,
            'ip_address' => $request->ip(),
        ]);

        $nowMs = (int) round(microtime(true) * 1000);
        $this->commerce->pushFxEvent($event, [
            'id' => 'wish_'.$wish->id,
            'gift_type' => 'memory_wish_toast',
            'label' => 'Lời Chúc Kỷ Niệm',
            'icon' => '💌',
            'sender_name' => $participant->display_name,
            'wish_message' => $clean,
            'duration_seconds' => 14,
            'created_at_ms' => $nowMs,
            'expires_at_ms' => $nowMs + 14000,
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Đã gửi lời chúc kỷ niệm vào Sổ Lưu Bút Đám Cưới 3D!',
            'wish' => [
                'id' => $wish->id,
                'guest_name' => $wish->guest_name,
                'message' => $wish->message,
            ],
        ], 201);
    }

    /**
     * Public: Trang Lưu Trữ Kỷ Niệm Đám Cưới 3D Sau Sự Kiện (luôn xem được cả khi sự kiện đã EXPIRED/ARCHIVED).
     */
    public function memoryArchive(string $slug): View
    {
        $event = MetaverseEvent::with(['venue', 'invitation', 'wedding.wishes', 'timelineItems'])
            ->where('slug', $slug)
            ->firstOrFail();

        $this->lifecycle->syncEventState($event);
        $profile = $event->getEffectiveProfile();

        $paidGifts = MetaverseGiftOrder::where('metaverse_event_id', $event->id)
            ->where('payment_status', MetaverseGiftOrder::PAY_PAID)
            ->latest('paid_at')
            ->limit(60)
            ->get();

        $completedMcs = MetaverseMcBooking::where('metaverse_event_id', $event->id)
            ->where('payment_status', MetaverseMcBooking::PAY_PAID)
            ->orderBy('paid_at')
            ->limit(40)
            ->get();

        $totalParticipants = MetaverseParticipant::where('metaverse_event_id', $event->id)->count();
        $wishes = $event->wedding
            ? $event->wedding->wishes()->where('is_approved', true)->where('is_private', false)->latest('id')->limit(80)->get()
            : collect();

        return view('client.pages.metaverse-memory', [
            'event' => $event,
            'profile' => $profile,
            'paidGifts' => $paidGifts,
            'completedMcs' => $completedMcs,
            'totalParticipants' => $totalParticipants,
            'wishes' => $wishes,
            'invitationUrl' => $event->invitation ? route('invitation.show', $event->invitation->slug) : url('/'),
            'worldUrl' => route('metaverse.world.show', $event->slug),
        ]);
    }

    protected function requireParticipant(Request $request, MetaverseEvent $event): MetaverseParticipant
    {
        $bearer = $request->bearerToken() ?: (string) $request->header('X-Metaverse-Token', '');
        $participant = $this->tokens->resolveParticipantFromToken($bearer, $event);

        if (! $participant) {
            abort(401, 'Phiên tham dự không hợp lệ hoặc đã hết hạn.');
        }

        return $participant;
    }
}
