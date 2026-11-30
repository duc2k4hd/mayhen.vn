<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\SlideshowVideoRender;
use App\Services\SlideshowVideoRenderException;
use App\Services\SlideshowVideoRenderService;
use App\Services\WeddingSlideshowService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Xuất Slide Trình Chiếu 16:9 thành video MP4 qua hàng đợi + Video Render Worker.
 */
class SlideshowVideoController extends Controller
{
    public function __construct(
        protected SlideshowVideoRenderService $renders,
        protected WeddingSlideshowService $slideshowService,
    ) {}

    /**
     * Quyền chọn chất lượng theo gói + các lần xuất gần đây của thiệp.
     */
    public function options(Request $request, int $invitationId): JsonResponse
    {
        $invitation = $this->ownedInvitation($invitationId);
        $allowed = $this->renders->allowedOptions($request->user(), $invitation);

        $recent = SlideshowVideoRender::query()
            ->where('invitation_id', $invitation->id)
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (SlideshowVideoRender $r): array => $this->renders->toPayload($r))
            ->all();

        return response()->json([
            'enabled' => $this->renders->isEnabled(),
            'tier' => $allowed['tier'],
            'qualities' => collect($allowed['qualities'])->map(fn (string $q): array => [
                'value' => $q,
                'label' => SlideshowVideoRenderService::QUALITY_SPECS[$q]['label'],
            ])->values()->all(),
            'fps' => $allowed['fps'],
            'recent' => $recent,
            'upgrade_url' => $allowed['qualities'] === [] ? route('checkout.show', 'plus') : (in_array('4k', $allowed['qualities'], true) ? null : route('checkout.show', 'pro')),
        ]);
    }

    public function store(Request $request, int $invitationId): JsonResponse
    {
        $invitation = $this->ownedInvitation($invitationId);

        $validated = $request->validate([
            'quality' => 'required|string|in:1080p,4k',
            'fps' => 'required|integer|in:30,60',
        ]);

        $slideshow = $invitation->slideshow;
        if (! $slideshow) {
            return response()->json(['success' => false, 'message' => 'Hãy mở và lưu Slide Trình Chiếu trước khi xuất video.'], 409);
        }

        try {
            ['render' => $render, 'cached' => $cached] = $this->renders->request(
                $request->user(),
                $invitation,
                $slideshow,
                $validated['quality'],
                (int) $validated['fps'],
            );
        } catch (SlideshowVideoRenderException $e) {
            return $this->errorResponse($e);
        }

        return response()->json([
            'success' => true,
            'cached' => $cached,
            'render' => $this->renders->toPayload($render),
        ], $cached ? 200 : 202);
    }

    public function status(int $invitationId, int $renderId): JsonResponse
    {
        $render = $this->ownedRender($invitationId, $renderId);

        return response()->json(['render' => $this->renders->toPayload($render)]);
    }

    public function cancel(int $invitationId, int $renderId): JsonResponse
    {
        $render = $this->ownedRender($invitationId, $renderId);

        return response()->json(['render' => $this->renders->toPayload($this->renders->cancel($render))]);
    }

    public function retry(Request $request, int $invitationId, int $renderId): JsonResponse
    {
        $invitation = $this->ownedInvitation($invitationId);
        $render = $this->ownedRender($invitationId, $renderId);

        try {
            $render = $this->renders->retry($request->user(), $invitation, $render);
        } catch (SlideshowVideoRenderException $e) {
            return $this->errorResponse($e);
        }

        return response()->json(['success' => true, 'render' => $this->renders->toPayload($render)], 202);
    }

    /**
     * Tải video: Laravel chỉ chuyển tiếp luồng từ worker, không lưu file trên hosting.
     */
    public function download(int $invitationId, int $renderId): StreamedResponse|JsonResponse
    {
        $invitation = $this->ownedInvitation($invitationId);
        $render = $this->ownedRender($invitationId, $renderId);

        if (! $render->isDownloadable()) {
            return response()->json(['success' => false, 'message' => 'Video chưa sẵn sàng hoặc đã hết hạn lưu trữ. Vui lòng tạo lại video.'], 410);
        }

        try {
            $upstream = $this->renders->openDownloadStream($render);
        } catch (SlideshowVideoRenderException $e) {
            return $this->errorResponse($e);
        }

        $title = Str::slug((string) ($invitation->slideshow?->title ?: 'slide-trinh-chieu')) ?: 'slide-trinh-chieu';
        $fileName = "{$title}-{$render->quality}-{$render->fps}fps.mp4";
        $body = $upstream->getBody();

        return response()->streamDownload(function () use ($body): void {
            while (! $body->eof()) {
                echo $body->read(1024 * 256);
                if (ob_get_level() > 0) {
                    ob_flush();
                }
                flush();
            }
        }, $fileName, [
            'Content-Type' => 'video/mp4',
            'Content-Length' => (string) ($render->file_size ?: ''),
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * Trang Render Mode cho worker (không phải người dùng): chỉ truy cập được qua URL ký tạm thời.
     */
    public function frame(int $renderId): View
    {
        $render = SlideshowVideoRender::query()->with(['slideshow', 'invitation.wedding'])->findOrFail($renderId);
        $slideshow = $render->slideshow;
        $invitation = $render->invitation;
        abort_unless($slideshow && $invitation, 404);

        $templates = $this->slideshowService->getTemplates();
        $templateMeta = $templates[$slideshow->template_key] ?? $templates['dinh-menh-co-em'];
        $slides = is_array($slideshow->slides_json) ? $slideshow->slides_json : [];
        if (empty($slides) || ! isset($slides[0]['scene_type'])) {
            $slides = $this->slideshowService->buildDefaultSlidesForInvitation($invitation, 'dinh-menh-co-em');
        }
        $activeSlides = array_values(array_filter($slides, fn (array $s): bool => (bool) ($s['enabled'] ?? true)));
        if (empty($activeSlides)) {
            $activeSlides = $this->slideshowService->buildDefaultSlidesForInvitation($invitation, 'dinh-menh-co-em');
        }

        $wedding = $invitation->wedding;
        $couple = trim((string) ($wedding?->groom_name ?: 'Chú Rể')).' & '.trim((string) ($wedding?->bride_name ?: 'Cô Dâu'));

        return view('client.pages.slideshow-player', [
            'invitation' => $invitation,
            'wedding' => $wedding,
            'slideshow' => $slideshow,
            'templateMeta' => $templateMeta,
            'slides' => $activeSlides,
            'coupleTitle' => $couple,
            'isOwner' => false,
            'isRenderFrame' => true,
        ]);
    }

    /**
     * Callback có chữ ký HMAC từ worker.
     */
    public function callback(Request $request): JsonResponse
    {
        $timestamp = (string) $request->header('X-Worker-Timestamp', '');
        $signature = (string) $request->header('X-Worker-Signature', '');
        $body = $request->getContent();

        $expected = $this->renders->sign($timestamp.'.POST.callback.'.$body);
        $fresh = ctype_digit($timestamp) && abs(time() - (int) $timestamp) <= 300;

        if (! $fresh || $signature === '' || ! hash_equals($expected, $signature) || config('services.video_worker.secret') === '') {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $data = json_decode($body, true);
        if (! is_array($data)) {
            return response()->json(['message' => 'Bad request'], 400);
        }

        $this->renders->handleCallback($data);

        return response()->json(['ok' => true]);
    }

    protected function ownedInvitation(int $invitationId): Invitation
    {
        $invitation = Invitation::with(['wedding', 'template', 'slideshow'])->findOrFail($invitationId);
        $user = auth()->user();
        abort_unless($user, 403);

        $isOwner = $user->isAdmin()
            || (int) $invitation->owner_user_id === (int) $user->id
            || ($invitation->wedding && (int) $invitation->wedding->user_id === (int) $user->id);
        abort_unless($isOwner, 403, 'Bạn không có quyền xuất video của thiệp cưới này.');

        return $invitation;
    }

    protected function ownedRender(int $invitationId, int $renderId): SlideshowVideoRender
    {
        $this->ownedInvitation($invitationId); // luôn kiểm tra quyền sở hữu thiệp trước (chống IDOR)

        return SlideshowVideoRender::query()
            ->where('invitation_id', $invitationId)
            ->findOrFail($renderId);
    }

    protected function errorResponse(SlideshowVideoRenderException $e): JsonResponse
    {
        return response()->json([
            'success' => false,
            'code' => $e->errorCode,
            'message' => $e->getMessage(),
        ], $e->httpStatus);
    }
}
