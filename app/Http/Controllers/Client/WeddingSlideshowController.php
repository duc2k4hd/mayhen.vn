<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\User;
use App\Services\PlanAccessService;
use App\Services\WeddingSlideshowService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WeddingSlideshowController extends Controller
{
    public function __construct(
        protected WeddingSlideshowService $slideshowService,
        protected PlanAccessService $planAccess
    ) {}

    /**
     * Studio biên tập Slide Trình Chiếu 16:9 cho một thiệp cưới đã tạo.
     * Yêu cầu: Đã đăng nhập + sở hữu thiệp + gói tài khoản (hoặc thiệp) từ Plus trở lên.
     */
    public function studio(Request $request, int $invitationId): View
    {
        $invitation = Invitation::with(['wedding', 'template', 'slideshow'])->findOrFail($invitationId);
        $this->authorizeOwner($invitation);

        $user = $request->user();
        $effectivePlan = $this->planAccess->getEffectivePlanSlug($user, $invitation);
        $hasPlusAccess = $this->hasPlusAccess($user, $invitation);
        $templates = $this->slideshowService->getTemplates();
        $isInvitationExpired = $invitation->isExpired() || $invitation->isPurged();

        if (! $hasPlusAccess) {
            return view('client.pages.account.slideshow-studio', [
                'invitation' => $invitation,
                'wedding' => $invitation->wedding,
                'slideshow' => null,
                'templates' => $templates,
                'musicTracks' => [],
                'invitationPhotos' => [],
                'hasPlusAccess' => false,
                'effectivePlan' => $effectivePlan,
                'effectivePlanLabel' => $this->planAccess->getTierLabel($effectivePlan),
                'isInvitationExpired' => $isInvitationExpired,
                'publicUrl' => route('invitation.slideshow.play', $invitation->slug),
            ]);
        }

        $slideshow = $this->slideshowService->getOrCreateForInvitation($invitation, $user?->id);
        $musicTracks = $this->slideshowService->getBuiltInMusicTracks($invitation);
        $invitationPhotos = $this->slideshowService->extractInvitationPhotos($invitation);

        return view('client.pages.account.slideshow-studio', [
            'invitation' => $invitation,
            'wedding' => $invitation->wedding,
            'slideshow' => $slideshow,
            'templates' => $templates,
            'musicTracks' => $musicTracks,
            'invitationPhotos' => $invitationPhotos,
            'hasPlusAccess' => true,
            'effectivePlan' => $effectivePlan,
            'effectivePlanLabel' => $this->planAccess->getTierLabel($effectivePlan),
            'isInvitationExpired' => $isInvitationExpired,
            'publicUrl' => route('invitation.slideshow.play', $invitation->slug),
        ]);
    }

    /**
     * Lưu toàn bộ cấu hình & danh sách slide đã chỉnh sửa (text, ảnh, căn chỉnh, nhạc, hiệu ứng).
     */
    public function save(Request $request, int $invitationId): JsonResponse
    {
        $invitation = Invitation::with(['wedding', 'template', 'slideshow'])->findOrFail($invitationId);
        $this->authorizeOwner($invitation);

        if (! $this->hasPlusAccess($request->user(), $invitation)) {
            return response()->json([
                'success' => false,
                'message' => 'Tính năng Slide Trình Chiếu 16:9 chỉ dành cho tài khoản gói Plus trở lên.',
                'upgrade_url' => route('checkout.show', 'plus'),
            ], 403);
        }

        if ($invitation->isExpired() || $invitation->isPurged()) {
            return response()->json([
                'success' => false,
                'message' => 'Link thiệp cưới đã hết hạn nên không thể cập nhật Slide Trình Chiếu. Vui lòng gia hạn thiệp trước.',
            ], 410);
        }

        $templates = $this->slideshowService->getTemplates();
        $allowedTemplateKeys = implode(',', array_keys($templates));

        $validated = $request->validate([
            'template_key' => "required|string|in:{$allowedTemplateKeys}",
            'title' => 'nullable|string|max:180',
            'is_published' => 'sometimes|boolean',
            'music_url' => 'nullable|string|max:500',
            'music_volume' => 'nullable|integer|min:0|max:100',
            'loop_mode' => 'sometimes|boolean',
            'slide_duration_ms' => 'nullable|integer|min:3000|max:20000',
            'transition_style' => 'nullable|string|in:cinematic,fade_zoom,slide_soft,spotlight,curtain',
            'theme_config' => 'nullable|array',
            'slides' => 'required|array|min:1|max:20',
        ]);

        $slideshow = $this->slideshowService->getOrCreateForInvitation($invitation, $request->user()?->id);

        $tpl = $templates[$validated['template_key']];
        $themeInput = is_array($validated['theme_config'] ?? null) ? $validated['theme_config'] : [];
        $allowedParticles = ['gold_dust', 'bokeh', 'petals', 'starlight', 'gold_leaf', 'none'];
        $particleStyle = in_array($themeInput['particle_style'] ?? '', $allowedParticles, true)
            ? $themeInput['particle_style']
            : $tpl['particle_style'];

        $accentColor = (string) ($themeInput['accent_color'] ?? $tpl['accent_color']);
        if (! preg_match('/^#[0-9A-Fa-f]{6}$/', $accentColor)) {
            $accentColor = $tpl['accent_color'];
        }

        $themeConfig = [
            'accent_color' => $accentColor,
            'particle_style' => $particleStyle,
            'show_letterbox' => (bool) ($themeInput['show_letterbox'] ?? ($tpl['theme_config']['show_letterbox'] ?? false)),
            'film_grain' => (bool) ($themeInput['film_grain'] ?? ($tpl['theme_config']['film_grain'] ?? false)),
            'ken_burns' => in_array($themeInput['ken_burns'] ?? '', ['gentle', 'slow_cinematic', 'dramatic', 'none'], true)
                ? $themeInput['ken_burns']
                : ($tpl['theme_config']['ken_burns'] ?? 'gentle'),
            'font_style' => in_array($themeInput['font_style'] ?? '', ['editorial', 'cinema', 'minimal', 'royal', 'heritage'], true)
                ? $themeInput['font_style']
                : ($tpl['theme_config']['font_style'] ?? 'editorial'),
        ];

        $sanitizedSlides = $this->slideshowService->sanitizeSlides($validated['slides']);
        if (empty($sanitizedSlides)) {
            return response()->json([
                'success' => false,
                'message' => 'Cần ít nhất 1 slide hợp lệ để lưu.',
            ], 422);
        }

        $slideshow->update([
            'template_key' => $validated['template_key'],
            'title' => trim(strip_tags((string) ($validated['title'] ?? $slideshow->title))) ?: $slideshow->title,
            'is_published' => array_key_exists('is_published', $validated) ? (bool) $validated['is_published'] : $slideshow->is_published,
            'music_url' => $this->slideshowService->sanitizeMediaUrl((string) ($validated['music_url'] ?? '')),
            'music_volume' => (int) ($validated['music_volume'] ?? $slideshow->music_volume ?? 70),
            'loop_mode' => array_key_exists('loop_mode', $validated) ? (bool) $validated['loop_mode'] : true,
            'slide_duration_ms' => (int) ($validated['slide_duration_ms'] ?? $slideshow->slide_duration_ms ?? 6500),
            'transition_style' => (string) ($validated['transition_style'] ?? $tpl['transition_style']),
            'theme_config' => $themeConfig,
            'slides_json' => $sanitizedSlides,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Đã lưu Slide Trình Chiếu 16:9 thành công.',
            'public_url' => route('invitation.slideshow.play', $invitation->slug),
            'slideshow' => $slideshow->fresh(),
        ]);
    }

    /**
     * Khôi phục / tái tạo lại bộ slide mặc định từ dữ liệu thiệp cưới theo mẫu mới chọn.
     */
    public function resetFromInvitation(Request $request, int $invitationId): JsonResponse
    {
        $invitation = Invitation::with(['wedding', 'template', 'slideshow'])->findOrFail($invitationId);
        $this->authorizeOwner($invitation);

        if (! $this->hasPlusAccess($request->user(), $invitation)) {
            return response()->json([
                'success' => false,
                'message' => 'Tính năng Slide Trình Chiếu 16:9 chỉ dành cho tài khoản gói Plus trở lên.',
            ], 403);
        }

        $templates = $this->slideshowService->getTemplates();
        $templateKey = (string) $request->input('template_key', 'dinh-menh-co-em');
        if (! array_key_exists($templateKey, $templates)) {
            $templateKey = 'dinh-menh-co-em';
        }

        $tpl = $templates[$templateKey];
        $slides = $this->slideshowService->buildDefaultSlidesForInvitation($invitation, $templateKey);

        return response()->json([
            'success' => true,
            'template_key' => $templateKey,
            'theme_config' => $tpl['theme_config'],
            'transition_style' => $tpl['transition_style'],
            'slide_duration_ms' => $tpl['default_duration_ms'],
            'music_url' => $invitation->wedding?->music_url ?: $tpl['default_music'],
            'slides' => $slides,
        ]);
    }

    /**
     * Link phát công khai Slide Trình Chiếu 16:9 chạy vòng lặp như video màn hình LED.
     * Tồn tại 100% theo vòng đời link thiệp cưới: thiệp hết hạn / khóa / xóa -> KHÔNG ai xem được.
     */
    public function play(Request $request, string $slug): View|Response
    {
        $invitation = Invitation::withTrashed()
            ->with(['wedding', 'template', 'slideshow'])
            ->where('slug', $slug)
            ->firstOrFail();

        // 1. Thiệp đã bị người dùng xóa -> 404
        if ($invitation->deleted_by_user_at !== null || $invitation->trashed()) {
            abort(404);
        }

        // 2. Thiệp đã hết hạn lưu trữ hoặc đã bị dọn media -> 410 (tất cả đều không xem được)
        if ($invitation->purged_at !== null || $invitation->isExpired()) {
            return response()->view('client.pages.invitation-expired', [
                'invitation' => $invitation,
            ], 410);
        }

        // 3. Thiệp đang bị quản trị viên khóa
        if ($invitation->isLocked()) {
            $config = is_array($invitation->custom_config) ? $invitation->custom_config : [];

            return response()->view('client.pages.invitation-locked', [
                'invitation' => $invitation,
                'lockReason' => $config['lock_reason'] ?? 'Thiệp cưới và Slide trình chiếu tạm thời bị khóa.',
            ], 423);
        }

        $isOwner = $invitation->isOwner($request->user(), $request)
            || ($request->user() && $request->user()->isAdmin());

        // 4. Thiệp chưa xuất bản (chỉ chủ sở hữu được xem trước)
        if (! $invitation->is_published && ! $isOwner) {
            return response()->view('client.pages.invitation-unpublished', [
                'invitation' => $invitation,
            ], 403);
        }

        $slideshow = $invitation->slideshow;
        if (! $slideshow || (! $slideshow->is_published && ! $isOwner)) {
            abort(404, 'Thiệp cưới này chưa kích hoạt Slide Trình Chiếu.');
        }

        if (! $isOwner) {
            $slideshow->increment('view_count');
        }

        $templates = $this->slideshowService->getTemplates();
        $templateMeta = $templates[$slideshow->template_key] ?? $templates['dinh-menh-co-em'];
        $slides = is_array($slideshow->slides_json) ? $slideshow->slides_json : [];
        $activeSlides = array_values(array_filter($slides, fn (array $s): bool => (bool) ($s['enabled'] ?? true)));
        if (empty($activeSlides)) {
            $activeSlides = $this->slideshowService->buildDefaultSlidesForInvitation($invitation, $slideshow->template_key);
        }

        $wedding = $invitation->wedding;
        $groomName = trim((string) ($wedding?->groom_name ?: 'Chú Rể'));
        $brideName = trim((string) ($wedding?->bride_name ?: 'Cô Dâu'));

        return view('client.pages.slideshow-player', [
            'invitation' => $invitation,
            'wedding' => $wedding,
            'slideshow' => $slideshow,
            'templateMeta' => $templateMeta,
            'slides' => $activeSlides,
            'coupleTitle' => "{$groomName} & {$brideName}",
            'isOwner' => $isOwner,
        ]);
    }

    protected function authorizeOwner(Invitation $invitation): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(403);
        }
        if ($user->isAdmin()) {
            return;
        }
        $isOwner = ((int) $invitation->owner_user_id === (int) $user->id)
            || ($invitation->wedding && (int) $invitation->wedding->user_id === (int) $user->id);

        if (! $isOwner) {
            abort(403, 'Bạn không có quyền chỉnh sửa Slide Trình Chiếu của thiệp cưới này.');
        }
    }

    protected function hasPlusAccess(?User $user, Invitation $invitation): bool
    {
        if (! $user) {
            return false;
        }
        if ($user->isAdmin()) {
            return true;
        }

        $effectiveSlug = $this->planAccess->getEffectivePlanSlug($user, $invitation);
        $rank = PlanAccessService::TIER_RANK[$effectiveSlug] ?? 0;

        return $rank >= PlanAccessService::TIER_RANK['plus'];
    }
}
