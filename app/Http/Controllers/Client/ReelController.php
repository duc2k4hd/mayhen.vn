<?php

declare(strict_types=1);

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reels\StoreCommunityReelRequest;
use App\Models\CommunityReel;
use App\Models\CommunityReelComment;
use App\Models\CommunityReelSave;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Rules\NoProfanity;
use App\Services\Community\CommunityLinkSecurityService;
use App\Services\Community\CommunityViewerIdentityService;
use App\Services\Reels\ReelFeedService;
use App\Services\Reels\ReelMediaService;
use App\Services\Reels\ReelQuotaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReelController extends Controller
{
    private const TRACKING_QUERY_KEYS = [
        'fbclid', 'gclid', 'dclid', 'msclkid', 'ttclid', 'yclid',
        'zarsource', 'ref', 'mc_cid', 'mc_eid', '_ga', '_gl', 'perf',
    ];

    public function __construct(
        protected CommunityViewerIdentityService $identity,
        protected ReelFeedService $feedService,
        protected ReelQuotaService $quotaService,
        protected ReelMediaService $mediaService,
        protected CommunityLinkSecurityService $linkSecurity
    ) {}

    /**
     * Trang chính Khoảnh Khắc Cưới /reels:
     * - CHỈ URL gốc sạch `/reels` được lập chỉ mục (`index, follow` + JSON-LD `@graph` + sitemap).
     * - Mọi URL lọc `/reels?...` đều `noindex, follow` + canonical về `/reels`.
     */
    public function index(Request $request): Response
    {
        $viewerInfo = $this->identity->resolveViewer($request);
        $viewer = $request->user();

        $mediaType = trim((string) $request->query('media_type', ''));
        $category = trim((string) $request->query('category', ''));
        $rawProv = trim((string) $request->query('province', ''));
        $province = $rawProv !== '' ? ($this->identity->normalizeProvinceCode($rawProv) ?? '') : '';
        $search = trim((string) $request->query('q', ''));

        $feed = $this->feedService->buildFeed($viewerInfo['viewer_hash'], $viewer, [
            'media_type' => in_array($mediaType, ['video', 'photo'], true) ? $mediaType : null,
            'category' => $category !== '' ? $category : null,
            'province' => $province !== '' ? $province : null,
            'q' => $search !== '' ? $search : null,
            'limit' => (int) config('reels.feed_per_page', 10),
        ]);

        $hasFunctionalQuery = $this->hasFunctionalQueryParams($request);
        $robotsDirective = $hasFunctionalQuery
            ? 'noindex, follow'
            : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';

        $schemaGraph = $hasFunctionalQuery ? null : $this->buildRootSeoSchemaGraph($feed['reels']);

        return response()
            ->view('client.pages.reels', [
                'reels' => $feed['reels'],
                'hasMore' => $feed['has_more'],
                'categories' => config('reels.categories', []),
                'provinces' => config('community.provinces', []),
                'reelQuota' => $this->quotaService->publicSummaryForUser($viewer),
                'viewer' => $viewer,
                'focusedReel' => null,
                'filters' => [
                    'media_type' => in_array($mediaType, ['video', 'photo'], true) ? $mediaType : '',
                    'category' => $category,
                    'province' => $province,
                    'q' => $search,
                ],
                'robotsDirective' => $robotsDirective,
                'canonicalUrl' => route('reels.index'),
                'schemaGraph' => $schemaGraph,
            ])
            ->header('X-Robots-Tag', $robotsDirective);
    }

    /**
     * Xem trực tiếp 1 Reel cụ thể (/reels/xem/{slug} — noindex, follow).
     */
    public function show(Request $request, string $slug): Response
    {
        $viewerInfo = $this->identity->resolveViewer($request);
        $viewer = $request->user();

        $reel = CommunityReel::query()
            ->published()
            ->with(['partner:id,business_name,slug,tier,logo_url,status', 'user:id,name,role,avatar'])
            ->where('slug', $slug)
            ->firstOrFail();

        $feed = $this->feedService->buildFeed($viewerInfo['viewer_hash'], $viewer, [
            'start_slug' => $reel->slug,
            'limit' => (int) config('reels.feed_per_page', 10),
        ]);

        $focused = $feed['reels'][0] ?? $this->feedService->presentReelCard($reel, $viewer);

        return response()
            ->view('client.pages.reels', [
                'reels' => $feed['reels'],
                'hasMore' => $feed['has_more'],
                'categories' => config('reels.categories', []),
                'provinces' => config('community.provinces', []),
                'reelQuota' => $this->quotaService->publicSummaryForUser($viewer),
                'viewer' => $viewer,
                'focusedReel' => $focused,
                'filters' => ['media_type' => '', 'category' => '', 'province' => '', 'q' => ''],
                'robotsDirective' => 'noindex, follow',
                'canonicalUrl' => route('reels.index'),
                'schemaGraph' => null,
            ])
            ->header('X-Robots-Tag', 'noindex, follow');
    }

    /**
     * Nạp thêm Reels cuộn vô hạn (JSON nội bộ — noindex, nofollow).
     */
    public function feed(Request $request): JsonResponse
    {
        $viewerInfo = $this->identity->resolveViewer($request);
        $viewer = $request->user();

        $mediaType = trim((string) $request->query('media_type', ''));
        $category = trim((string) $request->query('category', ''));
        $rawProv = trim((string) $request->query('province', ''));
        $province = $rawProv !== '' ? ($this->identity->normalizeProvinceCode($rawProv) ?? '') : '';
        $search = trim((string) $request->query('q', ''));
        $excludeRaw = (string) $request->query('exclude', '');
        $excludeIds = $excludeRaw !== ''
            ? array_values(array_filter(array_map('intval', explode(',', $excludeRaw)), static fn (int $id): bool => $id > 0))
            : [];

        $feed = $this->feedService->buildFeed($viewerInfo['viewer_hash'], $viewer, [
            'media_type' => in_array($mediaType, ['video', 'photo'], true) ? $mediaType : null,
            'category' => $category !== '' ? $category : null,
            'province' => $province !== '' ? $province : null,
            'q' => $search !== '' ? $search : null,
            'exclude_ids' => array_slice($excludeIds, 0, 150),
            'limit' => (int) config('reels.feed_per_page', 10),
        ]);

        return response()
            ->json([
                'success' => true,
                'reels' => $feed['reels'],
                'has_more' => $feed['has_more'],
                'total_matching' => $feed['total_matching'],
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * Khoảnh khắc đã đăng của tôi (/reels/cua-toi — auth, noindex, nofollow).
     */
    public function myReels(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $items = CommunityReel::query()
            ->with(['partner:id,business_name,slug,tier,logo_url,status', 'user:id,name,role,avatar'])
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(60)
            ->get()
            ->map(fn (CommunityReel $r): array => $this->feedService->presentReelCard($r, $user))
            ->all();

        return response()
            ->view('client.pages.reels-manage', [
                'mode' => 'my_reels',
                'reels' => $items,
                'reelQuota' => $this->quotaService->publicSummaryForUser($user),
                'viewer' => $user,
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store, private');
    }

    /**
     * Khoảnh khắc đã lưu (/reels/da-luu — auth, noindex, nofollow).
     */
    public function savedReels(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $savedIds = CommunityReelSave::query()
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(60)
            ->pluck('reel_id')
            ->all();

        $items = $savedIds !== []
            ? CommunityReel::query()
                ->published()
                ->with(['partner:id,business_name,slug,tier,logo_url,status', 'user:id,name,role,avatar'])
                ->whereIn('id', $savedIds)
                ->get()
                ->sortBy(static fn (CommunityReel $r): int => (int) array_search($r->id, $savedIds, true))
                ->values()
                ->map(fn (CommunityReel $r): array => $this->feedService->presentReelCard($r, $user, false, true))
                ->all()
            : [];

        return response()
            ->view('client.pages.reels-manage', [
                'mode' => 'saved_reels',
                'reels' => $items,
                'reelQuota' => $this->quotaService->publicSummaryForUser($user),
                'viewer' => $user,
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store, private');
    }

    /**
     * Đăng Reel mới (Video cưới ≤ 60 giây hoặc Album Ảnh cưới 1–6 ảnh).
     */
    public function store(StoreCommunityReelRequest $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && ! $user->isLocked(), 403);

        $validated = $request->validated();
        $mediaType = (string) $validated['media_type'];
        $rawTitle = trim((string) $validated['title']);
        $rawCaption = isset($validated['caption']) ? trim((string) $validated['caption']) : '';

        // 1. Kiểm tra an toàn XSS / link độc hại trong tiêu đề & mô tả
        $secCheck = $this->linkSecurity->validateForPost($rawTitle, $rawCaption, null, false);
        if (! $secCheck['ok']) {
            return response()->json([
                'success' => false,
                'message' => 'Tiêu đề hoặc mô tả không được chứa liên kết ngoài hoặc cú pháp không an toàn.',
            ], 422)->header('X-Robots-Tag', 'noindex, nofollow');
        }

        // 2. Kiểm tra hạn mức tháng theo đúng gói tài khoản (Plus 10/tháng, Pro 30/tháng, Đối tác áp dụng trần ngầm)
        $quotaCheck = $mediaType === CommunityReel::TYPE_VIDEO
            ? $this->quotaService->canUploadVideo($user)
            : $this->quotaService->canUploadPhoto($user);

        if (! $quotaCheck['allowed']) {
            return response()->json([
                'success' => false,
                'message' => $quotaCheck['message'],
            ], 403)->header('X-Robots-Tag', 'noindex, nofollow');
        }

        $videoUrl = null;
        $posterUrl = null;
        $durationSeconds = null;
        $photos = [];

        if ($mediaType === CommunityReel::TYPE_VIDEO) {
            $videoFile = $request->file('video');
            if ($videoFile === null) {
                return response()->json(['success' => false, 'message' => 'Vui lòng chọn tệp video cưới hợp lệ.'], 422)
                    ->header('X-Robots-Tag', 'noindex, nofollow');
            }

            $stored = $this->mediaService->storeVideo(
                videoFile: $videoFile,
                posterFile: $request->file('poster'),
                clientDurationSeconds: isset($validated['duration_seconds']) ? (int) $validated['duration_seconds'] : null
            );

            if (! $stored['ok']) {
                return response()->json([
                    'success' => false,
                    'message' => $stored['error'],
                ], 422)->header('X-Robots-Tag', 'noindex, nofollow');
            }

            $videoUrl = $stored['video_url'];
            $posterUrl = $stored['poster_url'];
            $durationSeconds = $stored['duration_seconds'];
        } else {
            $uploadedPhotos = $request->file('photos', []);
            $photos = is_array($uploadedPhotos) ? $this->mediaService->storePhotos($uploadedPhotos) : [];
            if ($photos === []) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể xử lý hình ảnh tải lên. Vui lòng thử ảnh JPG, PNG hoặc WebP.',
                ], 422)->header('X-Robots-Tag', 'noindex, nofollow');
            }
            $posterUrl = $photos[0];
        }

        $cleanTitle = trim(strip_tags($rawTitle));
        $cleanCaption = $rawCaption !== '' ? trim(strip_tags($rawCaption)) : null;
        $provCode = $validated['province_code'] ?? $user->community_province_code;
        $provMeta = $this->identity->findProvince(is_string($provCode) ? $provCode : null);
        $partner = $user->partner;

        $baseSlug = Str::slug(mb_substr($cleanTitle, 0, 72, 'UTF-8')) ?: 'khoanh-khac-cuoi';
        $slug = $baseSlug.'-'.strtolower(Str::random(6));

        $reel = CommunityReel::create([
            'uuid' => (string) Str::uuid(),
            'slug' => $slug,
            'user_id' => $user->id,
            'partner_id' => ($partner && $partner->isActive()) ? $partner->id : null,
            'media_type' => $mediaType,
            'category' => $validated['category'],
            'title' => $cleanTitle,
            'caption' => $cleanCaption,
            'video_url' => $videoUrl,
            'poster_url' => $posterUrl,
            'duration_seconds' => $durationSeconds,
            'photos_json' => $photos,
            'province_code' => $provMeta['code'] ?? null,
            'province_name' => $provMeta['name'] ?? null,
            'tags_json' => [config('reels.categories.'.$validated['category'].'.short', 'Khoảnh khắc')],
            'status' => CommunityReel::STATUS_PUBLISHED,
            'is_featured' => false,
            'published_at' => now(),
        ]);

        $reel->load(['partner:id,business_name,slug,tier,logo_url,status', 'user:id,name,role,avatar']);

        return response()
            ->json([
                'success' => true,
                'message' => $mediaType === CommunityReel::TYPE_VIDEO
                    ? 'Đã đăng video cưới thành công lên Reels!'
                    : 'Đã chia sẻ bộ ảnh cưới thành công lên Reels!',
                'reel' => $this->feedService->presentReelCard($reel, $user),
                'reel_quota' => $this->quotaService->publicSummaryForUser($user),
            ], 201)
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * Xóa Reel (chính chủ hoặc Admin) và dọn sạch tệp video/ảnh liên quan.
     */
    public function destroy(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $reel = CommunityReel::query()->where('uuid', $uuid)->firstOrFail();
        abort_unless($user->id === $reel->user_id || $user->isAdmin(), 403);

        $this->mediaService->deleteReelAssets($reel);
        $reel->delete();

        return response()
            ->json([
                'success' => true,
                'message' => 'Đã xóa khoảnh khắc khỏi Reels.',
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function toggleLike(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && ! $user->isLocked(), 401);

        $reel = CommunityReel::query()->published()->where('uuid', $uuid)->firstOrFail();
        $desired = $request->exists('desired_liked')
            ? filter_var($request->input('desired_liked'), FILTER_VALIDATE_BOOL)
            : null;

        $res = $this->feedService->syncLike($reel, $user, $desired);

        return response()
            ->json([
                'success' => $res['ok'],
                'liked' => $res['liked'],
                'likes_count' => $res['likes_count'],
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function toggleSave(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && ! $user->isLocked(), 401);

        $reel = CommunityReel::query()->published()->where('uuid', $uuid)->firstOrFail();
        $desired = $request->exists('desired_saved')
            ? filter_var($request->input('desired_saved'), FILTER_VALIDATE_BOOL)
            : null;

        $res = $this->feedService->syncSave($reel, $user, $desired);

        return response()
            ->json([
                'success' => $res['ok'],
                'saved' => $res['saved'],
                'saves_count' => $res['saves_count'],
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function recordView(Request $request, string $uuid): JsonResponse
    {
        $reel = CommunityReel::query()->published()->where('uuid', $uuid)->firstOrFail();
        $viewerInfo = $this->identity->resolveViewer($request);
        $views = $this->feedService->recordView($reel, $viewerInfo['viewer_hash'], $viewerInfo['user_id']);

        return response()
            ->json(['success' => true, 'views_count' => $views])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function recordShare(Request $request, string $uuid): JsonResponse
    {
        $reel = CommunityReel::query()->published()->where('uuid', $uuid)->firstOrFail();
        $viewerInfo = $this->identity->resolveViewer($request);
        $shares = $this->feedService->recordShare($reel, $viewerInfo['viewer_hash']);

        return response()
            ->json([
                'success' => true,
                'shares_count' => $shares,
                'share_url' => route('reels.show', $reel->slug),
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function listComments(Request $request, string $uuid): JsonResponse
    {
        $reel = CommunityReel::query()->published()->where('uuid', $uuid)->firstOrFail();
        $viewer = $request->user();

        $topLevel = CommunityReelComment::query()
            ->where('reel_id', $reel->id)
            ->whereNull('parent_id')
            ->where('status', CommunityReelComment::STATUS_VISIBLE)
            ->with([
                'user:id,name,role,avatar',
                'user.partner:id,user_id,business_name,status',
                'replies' => static function ($q): void {
                    $q->with(['user:id,name,role,avatar', 'user.partner:id,user_id,business_name,status']);
                },
            ])
            ->orderByDesc('created_at')
            ->limit(60)
            ->get();

        $items = $topLevel->map(function (CommunityReelComment $c) use ($reel, $viewer): array {
            $dto = $this->presentComment($c, $reel, $viewer);
            $dto['replies'] = $c->replies->map(fn (CommunityReelComment $r): array => $this->presentComment($r, $reel, $viewer))->values()->all();

            return $dto;
        })->values()->all();

        return response()
            ->json([
                'success' => true,
                'comments' => $items,
                'comments_count' => (int) $reel->comments_count,
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function storeComment(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && ! $user->isLocked(), 401);

        $reel = CommunityReel::query()->published()->where('uuid', $uuid)->firstOrFail();
        $validated = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:600', new NoProfanity],
            'parent_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $cleanBody = trim(strip_tags((string) $validated['body']));
        if (mb_strlen($cleanBody, 'UTF-8') < 2) {
            return response()->json(['success' => false, 'message' => 'Nội dung bình luận quá ngắn.'], 422)
                ->header('X-Robots-Tag', 'noindex, nofollow');
        }

        $floodErr = $this->feedService->checkCommentFlood($user->id, $reel->id, $cleanBody);
        if ($floodErr !== null) {
            return response()->json(['success' => false, 'message' => $floodErr], 429)
                ->header('X-Robots-Tag', 'noindex, nofollow');
        }

        $parentId = $validated['parent_id'] ?? null;
        if ($parentId !== null) {
            $parent = CommunityReelComment::query()
                ->where('id', (int) $parentId)
                ->where('reel_id', $reel->id)
                ->where('status', CommunityReelComment::STATUS_VISIBLE)
                ->first();
            if ($parent === null) {
                return response()->json(['success' => false, 'message' => 'Bình luận gốc không tồn tại.'], 422)
                    ->header('X-Robots-Tag', 'noindex, nofollow');
            }
            $parentId = $parent->parent_id ?? $parent->id;
        }

        [$comment, $total] = DB::transaction(function () use ($reel, $user, $parentId, $cleanBody): array {
            $created = CommunityReelComment::create([
                'reel_id' => $reel->id,
                'user_id' => $user->id,
                'parent_id' => $parentId,
                'body' => $cleanBody,
                'status' => CommunityReelComment::STATUS_VISIBLE,
            ]);
            $cnt = CommunityReelComment::query()
                ->where('reel_id', $reel->id)
                ->where('status', CommunityReelComment::STATUS_VISIBLE)
                ->count();
            CommunityReel::query()->whereKey($reel->id)->update(['comments_count' => $cnt]);

            return [$created->load('user:id,name,role,avatar', 'user.partner:id,user_id,business_name,status'), $cnt];
        });

        return response()
            ->json([
                'success' => true,
                'comment' => $this->presentComment($comment, $reel, $user),
                'comments_count' => $total,
            ], 201)
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function destroyComment(Request $request, int $commentId): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $comment = CommunityReelComment::query()->with('reel')->findOrFail($commentId);
        $isAllowed = $user->id === $comment->user_id
            || ($comment->reel && $user->id === $comment->reel->user_id)
            || $user->isAdmin();
        abort_unless($isAllowed, 403);

        $reelId = $comment->reel_id;
        $total = DB::transaction(function () use ($comment, $reelId): int {
            $comment->replies()->delete();
            $comment->delete();
            $cnt = CommunityReelComment::query()
                ->where('reel_id', $reelId)
                ->where('status', CommunityReelComment::STATUS_VISIBLE)
                ->count();
            CommunityReel::query()->whereKey($reelId)->update(['comments_count' => $cnt]);

            return $cnt;
        });

        return response()
            ->json(['success' => true, 'comments_count' => $total])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * @return array<string, mixed>
     */
    protected function presentComment(CommunityReelComment $comment, CommunityReel $reel, ?User $viewer): array
    {
        $author = $comment->user;
        $partner = $author?->partner;
        $name = ($partner && $partner->isActive()) ? $partner->business_name : ($author?->name ?: 'Thành viên');
        $initial = mb_strtoupper(mb_substr(trim($name), 0, 1, 'UTF-8'), 'UTF-8') ?: 'M';

        return [
            'id' => $comment->id,
            'parent_id' => $comment->parent_id,
            'body' => $comment->body,
            'author_name' => $name,
            'author_initial' => $initial,
            'author_avatar' => $author?->avatar_url,
            'is_author' => $comment->user_id === $reel->user_id,
            'is_partner' => $partner !== null && $partner->isActive(),
            'created_human' => $comment->created_at?->diffForHumans() ?? 'Vừa xong',
            'can_delete' => $viewer instanceof User && ($viewer->id === $comment->user_id || $viewer->id === $reel->user_id || $viewer->isAdmin()),
            'replies' => [],
        ];
    }

    protected function hasFunctionalQueryParams(Request $request): bool
    {
        foreach (array_keys($request->query()) as $key) {
            $lower = strtolower((string) $key);
            if (in_array($lower, self::TRACKING_QUERY_KEYS, true) || str_starts_with($lower, 'utm_')) {
                continue;
            }

            return true;
        }

        return false;
    }

    /**
     * @param  list<array<string, mixed>>  $reels
     * @return array<string, mixed>
     */
    protected function buildRootSeoSchemaGraph(array $reels): array
    {
        $brandName = PlatformSetting::getBrandName();
        $siteUrl = rtrim((string) config('app.url', url('/')), '/');
        $reelsUrl = route('reels.index');

        $items = [];
        foreach (array_slice($reels, 0, 10) as $idx => $r) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => $idx + 1,
                'name' => $r['title'],
                'url' => $r['url'],
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'CollectionPage',
                    '@id' => $reelsUrl.'#webpage',
                    'url' => $reelsUrl,
                    'name' => 'Reels Khoảnh Khắc Cưới — Video Cưới Ngắn & Ảnh Cưới Đẹp | '.$brandName,
                    'description' => 'Khám phá bộ sưu tập video cưới ngắn dưới 1 phút, ảnh cưới pre-wedding, phóng sự cưới, trang trí gia tiên và khoảnh khắc hạnh phúc của các cặp đôi cùng đối tác trên Mây Hẹn.',
                    'inLanguage' => 'vi-VN',
                    'isPartOf' => [
                        '@type' => 'WebSite',
                        '@id' => $siteUrl.'/#website',
                        'name' => $brandName,
                        'url' => $siteUrl,
                    ],
                    'breadcrumb' => ['@id' => $reelsUrl.'#breadcrumb'],
                    'mainEntity' => ['@id' => $reelsUrl.'#itemlist'],
                ],
                [
                    '@type' => 'BreadcrumbList',
                    '@id' => $reelsUrl.'#breadcrumb',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Trang chủ', 'item' => route('home')],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Reels Khoảnh Khắc Cưới', 'item' => $reelsUrl],
                    ],
                ],
                [
                    '@type' => 'ItemList',
                    '@id' => $reelsUrl.'#itemlist',
                    'name' => 'Khoảnh Khắc Ảnh & Video Cưới Nổi Bật',
                    'numberOfItems' => count($items),
                    'itemListElement' => $items,
                ],
            ],
        ];
    }
}
