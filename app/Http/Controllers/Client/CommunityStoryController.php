<?php

declare(strict_types=1);

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Community\StoreCommunityStoryRequest;
use App\Models\CommunityStory;
use App\Models\User;
use App\Services\Community\CommunityLinkSecurityService;
use App\Services\Community\CommunityStoryService;
use App\Services\Community\CommunityViewerIdentityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CommunityStoryController extends Controller
{
    public function __construct(
        protected CommunityStoryService $stories,
        protected CommunityViewerIdentityService $identity,
        protected CommunityLinkSecurityService $linkSecurity
    ) {}

    /**
     * Đăng Tin 24 Giờ mới (ảnh hoặc tin chữ nền màu, tự động ẩn sau đúng 24 giờ).
     */
    public function store(StoreCommunityStoryRequest $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && ! $user->isLocked(), 403);

        $maxActive = $this->stories->maxActiveStoriesForUser($user);
        $currentActive = $this->stories->countActiveStoriesForUser($user);
        if ($currentActive >= $maxActive) {
            return response()->json([
                'success' => false,
                'message' => "Bạn đang có tối đa {$maxActive} tin hoạt động trong 24 giờ qua. Hãy xóa bớt tin cũ hoặc chờ tin hết hạn.",
            ], 429)->header('X-Robots-Tag', 'noindex, nofollow');
        }

        $validated = $request->validated();
        $storyType = (string) $validated['story_type'];
        $rawCaption = isset($validated['caption']) ? trim((string) $validated['caption']) : '';
        $cleanCaption = $rawCaption !== '' ? trim(strip_tags($rawCaption)) : null;

        // Chống chèn mã độc XSS hoặc link lừa đảo trong nội dung Tin 24h
        if ($rawCaption !== '') {
            $sec = $this->linkSecurity->validateForPost('', $rawCaption, null, false);
            if (! $sec['ok']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nội dung tin 24h không được chứa liên kết ngoài hoặc cú pháp không an toàn.',
                ], 422)->header('X-Robots-Tag', 'noindex, nofollow');
            }
        }

        $mediaUrl = null;
        if ($storyType === CommunityStory::TYPE_PHOTO) {
            $file = $request->file('image');
            if ($file === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Vui lòng chọn hình ảnh hợp lệ.',
                ], 422)->header('X-Robots-Tag', 'noindex, nofollow');
            }

            $mediaUrl = $this->stories->storeUploadedStoryImage($file);
            if ($mediaUrl === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể xử lý tệp hình ảnh. Vui lòng thử ảnh JPG, PNG hoặc WebP khác.',
                ], 422)->header('X-Robots-Tag', 'noindex, nofollow');
            }
        }

        $provCode = $validated['province_code'] ?? $user->community_province_code;
        $provMeta = $this->identity->findProvince(is_string($provCode) ? $provCode : null);
        $partner = $user->partner;
        $showContact = (bool) ($validated['show_contact'] ?? false);
        $contactPhone = $showContact ? ($partner?->phone ?: $user->phone) : null;

        $story = CommunityStory::create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $user->id,
            'partner_id' => ($partner && $partner->isActive()) ? $partner->id : null,
            'story_type' => $storyType,
            'media_url' => $mediaUrl,
            'caption' => $cleanCaption,
            'bg_theme' => (string) ($validated['bg_theme'] ?? 'burgundy'),
            'province_code' => $provMeta['code'] ?? null,
            'province_name' => $provMeta['name'] ?? null,
            'contact_phone' => $contactPhone,
            'status' => CommunityStory::STATUS_ACTIVE,
            'expires_at' => now()->addHours(CommunityStoryService::DURATION_HOURS),
        ]);

        $viewerInfo = $this->identity->resolveViewer($request);
        $groups = $this->stories->getActiveStoryGroups(
            $viewerInfo['viewer_hash'],
            $user,
            $provMeta['code'] ?? $user->community_province_code
        );

        return response()
            ->json([
                'success' => true,
                'message' => 'Đã đăng tin thành công! Tin sẽ tự động hiển thị trong 24 giờ.',
                'story_uuid' => $story->uuid,
                'expires_at' => $story->expires_at?->toIso8601String(),
                'story_groups' => $groups,
            ], 201)
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * Đánh dấu đã xem 1 Tin 24h (đệm Cache chống spam ghi DB).
     */
    public function markViewed(Request $request, string $uuid): JsonResponse
    {
        $story = CommunityStory::query()->active()->where('uuid', $uuid)->firstOrFail();
        $viewerInfo = $this->identity->resolveViewer($request);
        $viewsCount = $this->stories->recordView($story, $viewerInfo['viewer_hash'], $viewerInfo['user_id']);

        return response()
            ->json([
                'success' => true,
                'views_count' => $viewsCount,
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * Thả cảm xúc nhanh trên Tin 24h.
     */
    public function react(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && ! $user->isLocked(), 401);

        $story = CommunityStory::query()->active()->where('uuid', $uuid)->firstOrFail();
        $allowed = array_keys(config('community.reactions', ['like' => 'Thích', 'love' => 'Yêu thích']));
        $type = trim((string) $request->input('reaction_type', 'love'));
        if (! in_array($type, $allowed, true)) {
            return response()->json(['success' => false, 'message' => 'Loại cảm xúc không hợp lệ.'], 422)
                ->header('X-Robots-Tag', 'noindex, nofollow');
        }

        $res = $this->stories->reactToStory($story, $user, $type);

        return response()
            ->json([
                'success' => true,
                'reaction' => $res['reaction'],
                'reactions_count' => $res['reactions_count'],
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * Xóa Tin 24h (chính chủ hoặc Admin).
     */
    public function destroy(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $story = CommunityStory::query()->where('uuid', $uuid)->firstOrFail();
        abort_unless($user->id === $story->user_id || $user->isAdmin(), 403);

        $this->stories->deleteStory($story);

        return response()
            ->json([
                'success' => true,
                'message' => 'Đã xóa tin 24h.',
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
