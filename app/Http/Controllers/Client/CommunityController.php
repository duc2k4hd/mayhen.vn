<?php

declare(strict_types=1);

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Community\StoreCommunityCommentRequest;
use App\Http\Requests\Community\StoreCommunityPostRequest;
use App\Http\Requests\Community\StoreCommunityReportRequest;
use App\Http\Requests\Community\UpdateCommunityPostRequest;
use App\Models\CommunityPartnerSubscription;
use App\Models\CommunityPost;
use App\Models\CommunityPostComment;
use App\Models\CommunityPostReaction;
use App\Models\CommunityPostReport;
use App\Models\CommunityPostSave;
use App\Models\CommunityStory;
use App\Models\Partner;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\Community\CommunityFeedRankingService;
use App\Services\Community\CommunityIntelligenceService;
use App\Services\Community\CommunityInteractionShieldService;
use App\Services\Community\CommunityLinkSecurityService;
use App\Services\Community\CommunityMediaService;
use App\Services\Community\CommunityPaymentService;
use App\Services\Community\CommunityPostingQuotaService;
use App\Services\Community\CommunityStoryService;
use App\Services\Community\CommunityViewerIdentityService;
use App\Services\UserAvatarService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class CommunityController extends Controller
{
    private const VERIFY_COOLDOWN_SECONDS = 8;

    /**
     * Danh sách query tracking quảng cáo/MXH không bị coi là bộ lọc nội bộ.
     *
     * @var list<string>
     */
    private const TRACKING_QUERY_KEYS = [
        'fbclid', 'gclid', 'dclid', 'msclkid', 'ttclid', 'yclid',
        'zarsource', 'ref', 'mc_cid', 'mc_eid', '_ga', '_gl', 'perf',
        'fb_action_ids', 'fb_action_types', 'fb_source',
    ];

    public function __construct(
        protected CommunityViewerIdentityService $identity,
        protected CommunityIntelligenceService $intelligence,
        protected CommunityFeedRankingService $ranking,
        protected CommunityPaymentService $payments,
        protected CommunityMediaService $media,
        protected CommunityPostingQuotaService $quotaService,
        protected CommunityLinkSecurityService $linkSecurity,
        protected CommunityInteractionShieldService $shield,
        protected UserAvatarService $avatarService,
        protected CommunityStoryService $storyService
    ) {}

    /**
     * Trang chính Cộng Đồng Đối Tác Cưới Hỏi Mây Hẹn (/community).
     * - CHỈ lập chỉ mục (index, follow) khi URL gốc sạch không có query lọc chức năng.
     * - Khi có bất kỳ tham số lọc/tìm kiếm -> noindex, follow + canonical về /community.
     */
    public function index(Request $request): Response
    {
        $viewerInfo = $this->identity->resolveViewer($request);
        $viewer = $request->user();
        $signal = $this->identity->getOrCreateSignal($viewerInfo['viewer_hash'], $viewerInfo['user_id']);
        $locationState = $this->identity->resolveLocationState($request, $viewer, $signal);

        $category = trim((string) $request->query('category', ''));
        $rawProvince = trim((string) $request->query('province', ''));
        $province = $rawProvince !== '' ? ($this->identity->normalizeProvinceCode($rawProvince) ?? $rawProvince) : '';
        $postType = trim((string) $request->query('post_type', ''));
        $sort = trim((string) $request->query('sort', 'smart'));
        $search = trim((string) $request->query('q', ''));
        $radius = $request->query('radius');

        if ($search !== '' || $category !== '' || $province !== '') {
            $this->intelligence->recordStealthBehavior(
                $viewerInfo['viewer_hash'],
                $viewerInfo['user_id'],
                $search !== '' ? 'search' : 'filter',
                [
                    'category' => $category !== '' ? $category : null,
                    'province_code' => $province !== '' ? $province : null,
                    'intent_tag' => $search !== '' ? $search : null,
                ]
            );
        }

        $feed = $this->ranking->buildFeed($viewerInfo['viewer_hash'], $viewer, [
            'category' => $category !== '' ? $category : null,
            'province' => $province !== '' ? $province : null,
            'post_type' => $postType !== '' ? $postType : null,
            'sort' => $sort,
            'q' => $search !== '' ? $search : null,
            'radius_km' => is_numeric($radius) ? (int) $radius : null,
            'limit' => (int) config('community.ranking.default_per_page', 12),
            'record_impressions' => true,
        ]);

        $categories = config('community.categories', []);
        $postTypes = config('community.post_types', []);
        $provinces = config('community.provinces', []);
        $categoryCounts = CommunityPost::query()
            ->visiblePublicly()
            ->select('category', DB::raw('COUNT(*) as total'))
            ->groupBy('category')
            ->pluck('total', 'category')
            ->all();

        $activeProvince = $feed['active_location']['province_code'] ?? null;
        $featuredHighlights = $this->ranking->getFeaturedHighlights($activeProvince, $viewer, 5);
        $storyGroups = $this->storyService->getActiveStoryGroups(
            $viewerInfo['viewer_hash'],
            $viewer,
            $activeProvince
        );

        $quota = $this->quotaService->summarizeForUser($viewer);
        $canCreatePost = $viewer !== null && $viewer->can('create', CommunityPost::class);
        $hasFunctionalQuery = $this->hasFunctionalQueryParams($request);
        $robotsDirective = $hasFunctionalQuery
            ? 'noindex, follow'
            : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';

        $faqItems = $this->buildFaqItems();
        $schemaGraph = $hasFunctionalQuery
            ? null
            : $this->buildRootSeoSchemaGraph($feed['posts'], $faqItems);

        $stats = [
            'published_posts' => CommunityPost::query()->visiblePublicly()->count(),
            'active_partners' => Partner::query()->where('status', 'active')->count(),
            'partner_monthly_vnd' => (int) config('community.partner_monthly_vnd', 299000),
            'single_10k_vnd' => (int) config('community.single_no_link_vnd', 10000),
            'single_20k_vnd' => (int) config('community.single_with_link_vnd', 20000),
            'plus_quota' => (int) config('community.quotas.plus_monthly_posts', 5),
            'pro_quota' => (int) config('community.quotas.pro_monthly_posts', 20),
            'duration_days' => (int) config('community.post_duration_days', 30),
        ];

        return response()
            ->view('client.pages.community', [
                'feed' => $feed,
                'categories' => $categories,
                'categoryCounts' => $categoryCounts,
                'postTypes' => $postTypes,
                'provinces' => $provinces,
                'featuredHighlights' => $featuredHighlights,
                'storyGroups' => $storyGroups,
                'storyThemes' => CommunityStory::THEMES,
                'canCreatePost' => $canCreatePost,
                'quota' => $quota,
                'viewer' => $viewer,
                'locationState' => $locationState,
                'filters' => [
                    'category' => $category,
                    'province' => $province,
                    'post_type' => $postType,
                    'sort' => in_array($sort, ['smart', 'newest', 'nearby', 'featured', 'urgent'], true) ? $sort : 'smart',
                    'q' => $search,
                    'radius' => is_numeric($radius) ? (int) $radius : (int) ($feed['active_location']['radius_km'] ?? 50),
                ],
                'stats' => $stats,
                'faqItems' => $faqItems,
                'schemaGraph' => $schemaGraph,
                'robotsDirective' => $robotsDirective,
                'canonicalUrl' => route('community.index'),
                'reportReasons' => config('community.report_reasons', []),
            ])
            ->header('X-Robots-Tag', $robotsDirective);
    }

    /**
     * Tải thêm bài viết & lọc mượt mà (JSON nội bộ — noindex, nofollow).
     */
    public function feed(Request $request): JsonResponse
    {
        $viewerInfo = $this->identity->resolveViewer($request);
        $viewer = $request->user();
        $signal = $this->identity->getOrCreateSignal($viewerInfo['viewer_hash'], $viewerInfo['user_id']);
        $locationState = $this->identity->resolveLocationState($request, $viewer, $signal);

        $category = trim((string) $request->query('category', ''));
        $rawProvince = trim((string) $request->query('province', ''));
        $province = $rawProvince !== '' ? ($this->identity->normalizeProvinceCode($rawProvince) ?? $rawProvince) : '';
        $postType = trim((string) $request->query('post_type', ''));
        $sort = trim((string) $request->query('sort', 'smart'));
        $search = trim((string) $request->query('q', ''));
        $lat = $request->query('lat');
        $lng = $request->query('lng');
        $radius = $request->query('radius');
        $limit = $request->query('limit');

        $excludeRaw = (string) $request->query('exclude', '');
        $excludeIds = $excludeRaw !== ''
            ? array_values(array_filter(array_map('intval', explode(',', $excludeRaw)), static fn (int $id): bool => $id > 0))
            : [];

        if ($search !== '' || $category !== '' || $province !== '') {
            $this->intelligence->recordStealthBehavior(
                $viewerInfo['viewer_hash'],
                $viewerInfo['user_id'],
                $search !== '' ? 'search' : 'filter',
                [
                    'category' => $category !== '' ? $category : null,
                    'province_code' => $province !== '' ? $province : null,
                    'intent_tag' => $search !== '' ? $search : null,
                ]
            );
        }

        $feed = $this->ranking->buildFeed($viewerInfo['viewer_hash'], $viewer, [
            'category' => $category !== '' ? $category : null,
            'province' => $province !== '' ? $province : null,
            'post_type' => $postType !== '' ? $postType : null,
            'sort' => $sort,
            'q' => $search !== '' ? $search : null,
            'lat' => is_numeric($lat) ? (float) $lat : null,
            'lng' => is_numeric($lng) ? (float) $lng : null,
            'radius_km' => is_numeric($radius) ? (int) $radius : null,
            'limit' => is_numeric($limit) ? (int) $limit : (int) config('community.ranking.default_per_page', 12),
            'exclude_ids' => array_slice($excludeIds, 0, 200),
            'record_impressions' => true,
        ]);

        return response()
            ->json([
                'success' => true,
                'posts' => $feed['posts'],
                'has_more' => $feed['has_more'],
                'exhausted_fresh' => $feed['exhausted_fresh'],
                'total_matching' => $feed['total_matching'],
                'active_location' => $feed['active_location'],
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * Trang chi tiết bài đăng (/community/bai-viet/{slug} — noindex, follow).
     */
    public function show(Request $request, string $slug): Response
    {
        $viewerInfo = $this->identity->resolveViewer($request);
        $viewer = $request->user();
        $signal = $this->identity->getOrCreateSignal($viewerInfo['viewer_hash'], $viewerInfo['user_id']);
        $locationState = $this->identity->resolveLocationState($request, $viewer, $signal);

        $post = CommunityPost::query()
            ->with(['partner', 'user:id,name,role,avatar'])
            ->where('slug', $slug)
            ->firstOrFail();

        $isOwnerOrAdmin = $viewer !== null && ($viewer->id === $post->user_id || $viewer->isAdmin());
        abort_unless($post->isPublished() || $isOwnerOrAdmin, 404);

        if ($post->isPublished()) {
            $this->ranking->recordImpressions([$post->id], $viewerInfo['viewer_hash'], $viewerInfo['user_id']);
            $this->intelligence->recordStealthBehavior(
                $viewerInfo['viewer_hash'],
                $viewerInfo['user_id'],
                'detail_view',
                [
                    'category' => $post->category,
                    'province_code' => $post->province_code,
                ]
            );
        }

        $viewerReaction = $viewer !== null
            ? CommunityPostReaction::query()->where('post_id', $post->id)->where('user_id', $viewer->id)->value('reaction_type')
            : null;
        $isSaved = $viewer !== null
            && CommunityPostSave::query()->where('post_id', $post->id)->where('user_id', $viewer->id)->exists();

        $postCard = $this->ranking->presentPostCard(
            post: $post,
            viewer: $viewer,
            distanceKm: null,
            viewerReaction: is_string($viewerReaction) ? $viewerReaction : null,
            isSaved: $isSaved
        );

        $comments = $this->loadCommentsTree($post, $viewer);

        $related = CommunityPost::query()
            ->visiblePublicly()
            ->with(['partner:id,business_name,slug,tier,logo_url,status', 'user:id,name,role,avatar'])
            ->where('id', '!=', $post->id)
            ->where(function ($q) use ($post): void {
                $q->where('province_code', $post->province_code)
                    ->orWhere('category', $post->category);
            })
            ->orderByDesc('published_at')
            ->limit(4)
            ->get()
            ->map(fn (CommunityPost $p): array => $this->ranking->presentPostCard($p, $viewer))
            ->all();

        return response()
            ->view('client.pages.community-detail', [
                'post' => $post,
                'postCard' => $postCard,
                'comments' => $comments,
                'relatedPosts' => $related,
                'viewer' => $viewer,
                'quota' => $this->quotaService->summarizeForUser($viewer),
                'reportReasons' => config('community.report_reasons', []),
            ])
            ->header('X-Robots-Tag', 'noindex, follow');
    }

    /**
     * Hồ sơ Cộng đồng của 1 Đối tác (/community/doi-tac/{slug} — noindex, follow).
     */
    public function partnerProfile(Request $request, string $slug): Response
    {
        $viewer = $request->user();
        $partner = Partner::query()
            ->where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();

        $posts = CommunityPost::query()
            ->visiblePublicly()
            ->with(['partner:id,business_name,slug,tier,logo_url,status', 'user:id,name,role,avatar'])
            ->where('partner_id', $partner->id)
            ->orderByDesc('published_at')
            ->limit(24)
            ->get();

        $viewerReactions = [];
        $viewerSavedIds = [];
        if ($viewer !== null && $posts->isNotEmpty()) {
            $ids = $posts->pluck('id')->all();
            $viewerReactions = CommunityPostReaction::query()->where('user_id', $viewer->id)->whereIn('post_id', $ids)->pluck('reaction_type', 'post_id')->all();
            $viewerSavedIds = CommunityPostSave::query()->where('user_id', $viewer->id)->whereIn('post_id', $ids)->pluck('post_id')->all();
        }

        $cards = $posts->map(fn (CommunityPost $p): array => $this->ranking->presentPostCard(
            post: $p,
            viewer: $viewer,
            viewerReaction: $viewerReactions[$p->id] ?? null,
            isSaved: in_array($p->id, $viewerSavedIds, true)
        ))->all();

        return response()
            ->view('client.pages.community-manage', [
                'mode' => 'partner_profile',
                'partner' => $partner,
                'posts' => $posts,
                'postCards' => $cards,
                'viewer' => $viewer,
                'quota' => $this->quotaService->summarizeForUser($viewer),
                'robotsDirective' => 'noindex, follow',
            ])
            ->header('X-Robots-Tag', 'noindex, follow');
    }

    /**
     * Quản lý tin đăng & trạng thái Gói Đối tác / Hạn mức tháng (/community/cua-toi — auth, noindex, nofollow).
     */
    public function myPosts(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $posts = CommunityPost::query()
            ->with(['partner'])
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        return response()
            ->view('client.pages.community-manage', [
                'mode' => 'my_posts',
                'partner' => $user->partner,
                'posts' => $posts,
                'postCards' => [],
                'viewer' => $user,
                'quota' => $this->quotaService->summarizeForUser($user),
                'canCreatePost' => $user->can('create', CommunityPost::class),
                'robotsDirective' => 'noindex, nofollow',
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store, private');
    }

    /**
     * Danh sách bài viết đã lưu (/community/da-luu — auth, noindex, nofollow).
     */
    public function savedPosts(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $savedPostIds = CommunityPostSave::query()
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(50)
            ->pluck('post_id')
            ->all();

        $posts = $savedPostIds !== []
            ? CommunityPost::query()
                ->visiblePublicly()
                ->with(['partner:id,business_name,slug,tier,logo_url,status', 'user:id,name,role,avatar'])
                ->whereIn('id', $savedPostIds)
                ->get()
                ->sortBy(static fn (CommunityPost $p): int => (int) array_search($p->id, $savedPostIds, true))
                ->values()
            : collect();

        $viewerReactions = $posts->isNotEmpty()
            ? CommunityPostReaction::query()->where('user_id', $user->id)->whereIn('post_id', $posts->pluck('id')->all())->pluck('reaction_type', 'post_id')->all()
            : [];

        $cards = $posts->map(fn (CommunityPost $p): array => $this->ranking->presentPostCard(
            post: $p,
            viewer: $user,
            viewerReaction: $viewerReactions[$p->id] ?? null,
            isSaved: true
        ))->all();

        return response()
            ->view('client.pages.community-manage', [
                'mode' => 'saved_posts',
                'partner' => $user->partner,
                'posts' => $posts,
                'postCards' => $cards,
                'viewer' => $user,
                'quota' => $this->quotaService->summarizeForUser($user),
                'canCreatePost' => $user->can('create', CommunityPost::class),
                'robotsDirective' => 'noindex, nofollow',
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store, private');
    }

    /**
     * Trang riêng Gói Đối Tác, Bảng Giá Đăng Tin & Gia Hạn (/community/goi-doi-tac — noindex, nofollow).
     */
    public function partnerPlans(Request $request): Response
    {
        $user = $request->user();
        $quota = $this->quotaService->summarizeForUser($user);

        $subscriptions = $user instanceof User
            ? CommunityPartnerSubscription::query()
                ->where('user_id', $user->id)
                ->orderByDesc('created_at')
                ->limit(15)
                ->get()
            : collect();

        $paidPosts = $user instanceof User
            ? CommunityPost::query()
                ->where('user_id', $user->id)
                ->where('fee_amount', '>', 0)
                ->orderByDesc('created_at')
                ->limit(15)
                ->get()
            : collect();

        return response()
            ->view('client.pages.community-plans', [
                'viewer' => $user,
                'quota' => $quota,
                'subscriptions' => $subscriptions,
                'paidPosts' => $paidPosts,
                'pricing' => [
                    'partner_monthly_vnd' => (int) config('community.partner_monthly_vnd', 299000),
                    'partner_monthly_days' => (int) config('community.partner_monthly_days', 30),
                    'single_10k_vnd' => (int) config('community.single_no_link_vnd', 10000),
                    'single_20k_vnd' => (int) config('community.single_with_link_vnd', 20000),
                    'plus_quota' => (int) config('community.quotas.plus_monthly_posts', 5),
                    'pro_quota' => (int) config('community.quotas.pro_monthly_posts', 20),
                ],
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store, private');
    }

    /**
     * Trang Cài Đặt Vị Trí Mặc Định & Ảnh Đại Diện (/community/cai-dat — auth, noindex, nofollow).
     */
    public function settings(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $viewerInfo = $this->identity->resolveViewer($request);
        $signal = $this->identity->getOrCreateSignal($viewerInfo['viewer_hash'], $user->id);
        $locationState = $this->identity->resolveLocationState($request, $user, $signal);

        return response()
            ->view('client.pages.community-settings', [
                'viewer' => $user,
                'quota' => $this->quotaService->summarizeForUser($user),
                'provinces' => config('community.provinces', []),
                'locationState' => $locationState,
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store, private');
    }

    /**
     * Lưu Cài Đặt Vị Trí Mặc Định & Ảnh Đại Diện của tài khoản.
     */
    public function updateSettings(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $provinceCodes = array_merge(
            array_keys(config('community.provinces', [])),
            array_keys(config('community.legacy_province_map', []))
        );

        $validated = $request->validate([
            'province_code' => ['nullable', 'string', function (string $attr, mixed $value, \Closure $fail) use ($provinceCodes): void {
                if ($value !== null && $value !== '' && ! in_array(strtolower((string) $value), $provinceCodes, true)) {
                    $fail('Tỉnh/Thành phố không hợp lệ.');
                }
            }],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'radius_km' => ['required', 'integer', 'in:15,30,50,100,200'],
            'lock_in_settings' => ['nullable', 'boolean'],
            'avatar' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], [
            'avatar.image' => 'Ảnh đại diện phải là định dạng JPG, PNG hoặc WebP.',
            'avatar.max' => 'Ảnh đại diện tối đa 3MB.',
        ]);

        $viewerInfo = $this->identity->resolveViewer($request);
        $provCode = isset($validated['province_code']) ? trim((string) $validated['province_code']) : '';
        $lockInSettings = $request->boolean('lock_in_settings', true);

        if ($provCode === '') {
            $user->forceFill([
                'community_province_code' => null,
                'community_latitude' => null,
                'community_longitude' => null,
                'community_radius_km' => (int) $validated['radius_km'],
                'community_location_source' => null,
                'community_location_device_hash' => $viewerInfo['device_hash'],
                'community_location_updated_at' => now(),
            ])->save();

            $this->identity->updateViewerLocation(
                viewerHash: $viewerInfo['viewer_hash'],
                userId: $user->id,
                provinceCode: '',
                latitude: null,
                longitude: null,
                radiusKm: (int) $validated['radius_km'],
                source: 'manual',
                deviceHash: $viewerInfo['device_hash'],
                persistToAccount: false
            );
        } else {
            $this->identity->updateViewerLocation(
                viewerHash: $viewerInfo['viewer_hash'],
                userId: $user->id,
                provinceCode: $provCode,
                latitude: isset($validated['latitude']) && $validated['latitude'] !== '' ? (float) $validated['latitude'] : null,
                longitude: isset($validated['longitude']) && $validated['longitude'] !== '' ? (float) $validated['longitude'] : null,
                radiusKm: (int) $validated['radius_km'],
                source: $lockInSettings ? 'settings' : 'manual',
                deviceHash: $viewerInfo['device_hash'],
                persistToAccount: true
            );
        }

        if ($request->hasFile('avatar')) {
            $this->avatarService->storeUploadedAvatar($user, $request->file('avatar'));
        }

        return redirect()
            ->route('community.settings')
            ->with('success', 'Đã lưu cài đặt vị trí và hồ sơ Cộng đồng thành công.');
    }

    /**
     * Khởi tạo phiên đăng ký / gia hạn Gói Đối Tác 299.000đ / 30 ngày (đăng không giới hạn bài + 1 link).
     */
    public function subscribePartnerMonthly(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && ! $user->isLocked(), 403);

        $availability = $this->payments->getPaymentAvailability();
        if (! $availability['available']) {
            if ($request->expectsJson()) {
                return response()
                    ->json([
                        'success' => false,
                        'maintenance' => true,
                        'code' => $availability['code'],
                        'message' => $availability['user_message'],
                    ], 503)
                    ->header('X-Robots-Tag', 'noindex, nofollow');
            }

            return back()->with('error', $availability['user_message']);
        }

        $sub = $this->payments->createOrResumePartnerSubscription($user);
        $checkoutUrl = route('community.checkout', [
            'orderCode' => $sub->order_code,
            'token' => $sub->checkout_token,
        ]);

        if ($request->expectsJson()) {
            return response()
                ->json([
                    'success' => true,
                    'order_code' => $sub->order_code,
                    'amount_vnd' => $sub->amount_vnd,
                    'checkout_url' => $checkoutUrl,
                    'message' => 'Đã tạo mã thanh toán VietQR 299.000đ / 30 ngày cho Gói Đối tác đăng không giới hạn.',
                ], 201)
                ->header('X-Robots-Tag', 'noindex, nofollow');
        }

        return redirect()->to($checkoutUrl);
    }

    /**
     * Màn hình thanh toán SePay VietQR cho cả Gói Đối tác 299k/tháng (CMSB*) và Bài lẻ 10k/20k (CMPT*).
     */
    public function checkout(Request $request, string $orderCode, string $token): Response|RedirectResponse
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return redirect()->route('login', ['redirect' => $request->fullUrl()]);
        }

        $code = strtoupper(trim($orderCode));
        $subPrefix = strtoupper((string) config('community.subscription_order_prefix', 'CMSB'));

        if (str_starts_with($code, $subPrefix)) {
            $sub = CommunityPartnerSubscription::query()->where('order_code', $code)->firstOrFail();
            abort_unless(($user->id === $sub->user_id || $user->isAdmin()) && $sub->hasValidCheckoutToken($token), 403);
            $payload = $this->payments->buildSubscriptionCheckoutPayload($sub);
        } else {
            $post = CommunityPost::query()->with(['partner', 'user'])->where('payment_order_code', $code)->firstOrFail();
            abort_unless($user->can('viewCheckout', $post) && $post->hasValidCheckoutToken($token), 403);
            $payload = $this->payments->buildCheckoutPayload($post);
        }

        return response()
            ->view('client.pages.community-checkout', [
                'checkout' => $payload,
                'viewer' => $user,
                'quota' => $this->quotaService->summarizeForUser($user),
                'supportPhone' => PlatformSetting::getValue(PlatformSetting::GROUP_BRAND_SEO, 'hotline', '0969.888.999'),
                'supportZaloUrl' => PlatformSetting::getValue(PlatformSetting::GROUP_BRAND_SEO, 'contact_zalo', ''),
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store, private');
    }

    /**
     * Tạo bài đăng mới:
     * - Đối tác 299k/tháng (không giới hạn), Pro (20/tháng), Plus (5/tháng), Admin: xuất bản NGAY + kèm tối đa 1 link web an toàn.
     * - Miễn phí / hết lượt tháng: trả lẻ 10k (cấm link) hoặc 20k (kèm tối đa 1 link web an toàn) qua SePay VietQR.
     */
    public function storePost(StoreCommunityPostRequest $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $validated = $request->validated();
        $province = $this->identity->findProvince($validated['province_code']);
        abort_if($province === null, 422, 'Tỉnh/Thành phố không hợp lệ.');

        $rawTitle = trim((string) $validated['title']);
        $rawContent = trim((string) $validated['content']);
        $cleanTitle = trim(strip_tags($rawTitle));
        $cleanContent = trim(strip_tags($rawContent));
        $cleanDistrict = isset($validated['district_name']) ? trim(strip_tags((string) $validated['district_name'])) : null;
        $cleanAddress = isset($validated['address_detail']) ? trim(strip_tags((string) $validated['address_detail'])) : null;
        $rawExternalUrl = isset($validated['external_url']) ? trim((string) $validated['external_url']) : '';
        $requestedPackage = (string) ($validated['single_package'] ?? CommunityPost::TIER_SINGLE_10K);

        // 1. Xác định chính xác gói & quyền đăng (không tin tưởng client!)
        $billing = $this->quotaService->resolvePostingBilling(
            user: $user,
            requestedSinglePackage: $requestedPackage,
            hasExternalLinkInput: $rawExternalUrl !== ''
        );

        // Chặn tạo bài trả phí ngay nếu cổng TinoPay đang bảo trì hoặc hết hạn mức (tránh khách chuyển tiền nhầm)
        if ($billing['requires_payment']) {
            $availability = $this->payments->getPaymentAvailability();
            if (! $availability['available']) {
                return response()->json([
                    'success' => false,
                    'maintenance' => true,
                    'code' => $availability['code'],
                    'message' => $availability['user_message'],
                ], 503)->header('X-Robots-Tag', 'noindex, nofollow');
            }
        }

        // 2. Kiểm tra bảo mật liên kết & chống chèn mã độc / XSS / link lách luật trên dữ liệu thô trước khi lưu
        $linkCheck = $this->linkSecurity->validateForPost(
            title: $rawTitle,
            content: $rawContent,
            rawExternalUrl: $rawExternalUrl !== '' ? $rawExternalUrl : null,
            allowsExternalLink: $billing['allows_external_link']
        );

        if (! $linkCheck['ok']) {
            return response()->json([
                'success' => false,
                'message' => $linkCheck['error'],
                'errors' => ['external_url' => [$linkCheck['error']]],
            ], 422)->header('X-Robots-Tag', 'noindex, nofollow');
        }

        $uploadedFiles = $request->file('images', []);
        $mediaUrls = is_array($uploadedFiles) && $uploadedFiles !== []
            ? $this->media->storeUploadedImages($uploadedFiles)
            : [];

        // 3. Phân tích ngữ nghĩa & an toàn hoàn toàn ngầm phía server
        $analysis = $this->intelligence->analyzePost([
            'title' => $cleanTitle,
            'content' => $cleanContent,
            'category' => $validated['category'],
            'post_type' => $validated['post_type'],
            'province_name' => $province['name'],
            'district_name' => $cleanDistrict,
            'budget_min' => $validated['budget_min'] ?? null,
            'budget_max' => $validated['budget_max'] ?? null,
            'event_date' => $validated['event_date'] ?? null,
            'is_urgent' => (bool) ($validated['is_urgent'] ?? false),
            'media_count' => count($mediaUrls),
        ]);

        if ($analysis['has_profanity']) {
            $this->media->deleteMediaUrls($mediaUrls);

            return response()->json([
                'success' => false,
                'message' => 'Nội dung bài viết chứa từ ngữ không phù hợp với tiêu chuẩn cộng đồng cưới hỏi.',
            ], 422)->header('X-Robots-Tag', 'noindex, nofollow');
        }

        $lat = isset($validated['latitude']) && is_numeric($validated['latitude'])
            ? (float) $validated['latitude']
            : (float) $province['lat'];
        $lng = isset($validated['longitude']) && is_numeric($validated['longitude'])
            ? (float) $validated['longitude']
            : (float) $province['lng'];

        $partner = $user->partner;
        $contactPhone = isset($validated['contact_phone']) && trim((string) $validated['contact_phone']) !== ''
            ? trim((string) $validated['contact_phone'])
            : ($partner?->phone ?: $user->phone);
        $contactZalo = isset($validated['contact_zalo']) && trim((string) $validated['contact_zalo']) !== ''
            ? trim(strip_tags((string) $validated['contact_zalo']))
            : $contactPhone;

        $baseSlug = Str::slug(mb_substr($cleanTitle, 0, 80, 'UTF-8')) ?: 'tin-cong-dong';
        $slug = $baseSlug.'-'.strtolower(Str::random(6));
        $orderCode = $this->payments->generateUniqueOrderCode();
        $checkoutToken = bin2hex(random_bytes(32));
        $durationDays = max(7, (int) config('community.post_duration_days', 30));
        $ttlMin = max(10, (int) config('community.checkout_ttl_minutes', 30));

        $publishNow = ! $billing['requires_payment'];
        $riskScore = min(100.0, (float) $analysis['risk_score'] + (float) $linkCheck['risk_delta']);

        $post = CommunityPost::create([
            'uuid' => (string) Str::uuid(),
            'slug' => $slug,
            'user_id' => $user->id,
            'partner_id' => ($partner && $partner->isActive()) ? $partner->id : null,
            'category' => $analysis['suggested_category'],
            'post_type' => $validated['post_type'],
            'title' => $cleanTitle,
            'content' => $cleanContent,
            'province_code' => $province['code'],
            'province_name' => $province['name'],
            'district_name' => $cleanDistrict !== '' ? $cleanDistrict : null,
            'address_detail' => $cleanAddress !== '' ? $cleanAddress : null,
            'latitude' => $lat,
            'longitude' => $lng,
            'budget_min' => $validated['budget_min'] ?? null,
            'budget_max' => $validated['budget_max'] ?? null,
            'budget_unit' => isset($validated['budget_unit']) ? trim(strip_tags((string) $validated['budget_unit'])) : null,
            'event_date' => $validated['event_date'] ?? null,
            'contact_phone' => $contactPhone,
            'contact_zalo' => $contactZalo,
            'contact_visible' => (bool) ($validated['contact_visible'] ?? true),
            'external_url' => $linkCheck['external_url'],
            'external_url_domain' => $linkCheck['external_url_domain'],
            'media_json' => $mediaUrls,
            'tags_json' => $analysis['tags'],
            'status' => $publishNow
                ? ($riskScore >= 80.0 ? CommunityPost::STATUS_HIDDEN : CommunityPost::STATUS_PUBLISHED)
                : CommunityPost::STATUS_PENDING_PAYMENT,
            'is_featured' => false,
            'is_urgent' => $analysis['is_urgent'],
            'featured_until' => $publishNow && $billing['is_partner_featured']
                ? now()->addDays((int) config('community.initial_featured_days', 3))
                : null,
            'published_at' => $publishNow ? now() : null,
            'expires_at' => $publishNow ? now()->addDays($durationDays) : null,
            'fee_amount' => $billing['fee_amount'],
            'billing_tier' => $billing['billing_tier'],
            'allows_external_link' => $billing['allows_external_link'],
            'payment_status' => $publishNow ? CommunityPost::PAY_PAID : CommunityPost::PAY_UNPAID,
            'payment_order_code' => $orderCode,
            'payment_checkout_token' => $checkoutToken,
            'payment_expires_at' => $publishNow ? null : now()->addMinutes($ttlMin),
            'paid_at' => $publishNow ? now() : null,
            'quality_score' => $analysis['quality_score'],
            'risk_score' => $riskScore,
            'ai_signals_json' => $analysis['internal_signals'],
        ]);

        if ($publishNow) {
            return response()
                ->json([
                    'success' => true,
                    'published_immediately' => true,
                    'billing_tier' => $post->billing_tier,
                    'post_uuid' => $post->uuid,
                    'post_url' => route('community.show', $post->slug),
                    'message' => 'Đã xuất bản bài viết thành công và đang phân phối tới khu vực của bạn!',
                ], 201)
                ->header('X-Robots-Tag', 'noindex, nofollow');
        }

        $checkoutUrl = route('community.checkout', [
            'orderCode' => $post->payment_order_code,
            'token' => $post->payment_checkout_token,
        ]);
        $feeFmt = number_format((int) $post->fee_amount, 0, ',', '.').'đ';

        return response()
            ->json([
                'success' => true,
                'published_immediately' => false,
                'billing_tier' => $post->billing_tier,
                'post_uuid' => $post->uuid,
                'order_code' => $post->payment_order_code,
                'fee_amount' => $post->fee_amount,
                'checkout_url' => $checkoutUrl,
                'message' => "Đã tạo tin! Quét mã VietQR {$feeFmt} để xuất bản ngay lập tức.",
            ], 201)
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * Chủ bài đăng hoặc Admin cập nhật nội dung tin (kiểm tra lại link theo đúng quyền gói gốc).
     */
    public function updatePost(UpdateCommunityPostRequest $request, string $uuid): JsonResponse
    {
        $post = CommunityPost::query()->where('uuid', $uuid)->firstOrFail();
        Gate::authorize('update', $post);

        $validated = $request->validated();
        $updates = [];

        if (array_key_exists('title', $validated)) {
            $updates['title'] = trim(strip_tags((string) $validated['title']));
        }
        if (array_key_exists('content', $validated)) {
            $updates['content'] = trim(strip_tags((string) $validated['content']));
        }
        if (array_key_exists('category', $validated)) {
            $updates['category'] = $validated['category'];
        }
        if (array_key_exists('post_type', $validated)) {
            $updates['post_type'] = $validated['post_type'];
        }
        if (array_key_exists('province_code', $validated)) {
            $prov = $this->identity->findProvince($validated['province_code']);
            if ($prov !== null) {
                $updates['province_code'] = $prov['code'];
                $updates['province_name'] = $prov['name'];
                $updates['latitude'] = $prov['lat'];
                $updates['longitude'] = $prov['lng'];
            }
        }
        foreach (['district_name', 'address_detail', 'budget_unit', 'contact_phone', 'contact_zalo'] as $field) {
            if (array_key_exists($field, $validated)) {
                $val = trim(strip_tags((string) ($validated[$field] ?? '')));
                $updates[$field] = $val !== '' ? $val : null;
            }
        }
        foreach (['budget_min', 'budget_max', 'event_date', 'contact_visible', 'is_urgent'] as $field) {
            if (array_key_exists($field, $validated)) {
                $updates[$field] = $validated[$field];
            }
        }

        $rawNextTitle = array_key_exists('title', $validated) ? trim((string) $validated['title']) : $post->title;
        $rawNextContent = array_key_exists('content', $validated) ? trim((string) $validated['content']) : $post->content;
        $nextTitle = $updates['title'] ?? $post->title;
        $nextContent = $updates['content'] ?? $post->content;
        $nextExtUrl = array_key_exists('external_url', $validated)
            ? trim((string) ($validated['external_url'] ?? ''))
            : ($post->external_url ?? '');

        $linkCheck = $this->linkSecurity->validateForPost(
            title: $rawNextTitle,
            content: $rawNextContent,
            rawExternalUrl: $nextExtUrl !== '' ? $nextExtUrl : null,
            allowsExternalLink: (bool) $post->allows_external_link
        );

        if (! $linkCheck['ok']) {
            return response()->json([
                'success' => false,
                'message' => $linkCheck['error'],
            ], 422)->header('X-Robots-Tag', 'noindex, nofollow');
        }

        $analysis = $this->intelligence->analyzePost([
            'title' => $nextTitle,
            'content' => $nextContent,
            'category' => $updates['category'] ?? $post->category,
            'post_type' => $updates['post_type'] ?? $post->post_type,
            'province_name' => $updates['province_name'] ?? $post->province_name,
            'district_name' => $updates['district_name'] ?? $post->district_name,
            'budget_min' => $updates['budget_min'] ?? $post->budget_min,
            'budget_max' => $updates['budget_max'] ?? $post->budget_max,
            'event_date' => $updates['event_date'] ?? $post->event_date?->format('Y-m-d'),
            'is_urgent' => $updates['is_urgent'] ?? $post->is_urgent,
            'media_count' => is_array($post->media_json) ? count($post->media_json) : 0,
        ]);

        if ($analysis['has_profanity']) {
            return response()->json([
                'success' => false,
                'message' => 'Nội dung cập nhật chứa từ ngữ không phù hợp.',
            ], 422)->header('X-Robots-Tag', 'noindex, nofollow');
        }

        $updates['external_url'] = $linkCheck['external_url'];
        $updates['external_url_domain'] = $linkCheck['external_url_domain'];
        $updates['tags_json'] = $analysis['tags'];
        $updates['quality_score'] = $analysis['quality_score'];
        $updates['risk_score'] = min(100.0, (float) $analysis['risk_score'] + (float) $linkCheck['risk_delta']);
        $updates['ai_signals_json'] = $analysis['internal_signals'];

        $post->update($updates);
        $post->refresh()->load(['partner', 'user']);

        return response()
            ->json([
                'success' => true,
                'message' => 'Đã cập nhật bài viết thành công.',
                'post' => $this->ranking->presentPostCard($post, $request->user()),
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * Chủ bài đăng hoặc Admin xóa bài viết.
     */
    public function destroyPost(Request $request, string $uuid): JsonResponse
    {
        $post = CommunityPost::query()->where('uuid', $uuid)->firstOrFail();
        Gate::authorize('delete', $post);

        $mediaToDelete = is_array($post->media_json) ? $post->media_json : [];
        $post->delete();
        $this->media->deleteMediaUrls($mediaToDelete);

        return response()
            ->json([
                'success' => true,
                'message' => 'Đã xóa bài viết khỏi cộng đồng.',
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * Đồng bộ cảm xúc an toàn (chống spam ghi DB nhờ debounce 2s ở client + lá chắn Cache ở server).
     */
    public function toggleReaction(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $post = CommunityPost::query()->where('uuid', $uuid)->firstOrFail();
        Gate::authorize('interact', $post);

        $allowed = array_keys(config('community.reactions', ['like' => 'Thích']));
        $hasDesiredKey = $request->exists('desired_reaction');

        if ($hasDesiredKey) {
            $rawDesired = $request->input('desired_reaction');
            $desired = is_string($rawDesired) && trim($rawDesired) !== '' ? trim($rawDesired) : null;
            if ($desired !== null && ! in_array($desired, $allowed, true)) {
                return response()->json(['success' => false, 'message' => 'Loại cảm xúc không hợp lệ.'], 422)
                    ->header('X-Robots-Tag', 'noindex, nofollow');
            }
            $res = $this->shield->syncReaction($post, $user, $desired, true, null);
        } else {
            $type = trim((string) $request->input('reaction_type', 'like'));
            if (! in_array($type, $allowed, true)) {
                return response()->json(['success' => false, 'message' => 'Loại cảm xúc không hợp lệ.'], 422)
                    ->header('X-Robots-Tag', 'noindex, nofollow');
            }
            $res = $this->shield->syncReaction($post, $user, null, false, $type);
        }

        if ($res['db_written'] && $res['reaction'] !== null) {
            $viewerInfo = $this->identity->resolveViewer($request);
            $this->intelligence->recordStealthBehavior($viewerInfo['viewer_hash'], $user->id, 'react', [
                'category' => $post->category,
                'province_code' => $post->province_code,
            ]);
        }

        return response()
            ->json([
                'success' => $res['ok'],
                'reaction' => $res['reaction'],
                'reactions_count' => $res['reactions_count'],
                'throttled' => $res['throttled'],
                'message' => $res['message'] ?? null,
            ], $res['ok'] ? 200 : 429)
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * Lấy danh sách bình luận + phản hồi của 1 bài đăng.
     */
    public function listComments(Request $request, string $uuid): JsonResponse
    {
        $post = CommunityPost::query()->visiblePublicly()->where('uuid', $uuid)->firstOrFail();

        return response()
            ->json([
                'success' => true,
                'comments' => $this->loadCommentsTree($post, $request->user()),
                'comments_count' => (int) $post->comments_count,
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * Gửi bình luận hoặc trả lời (1 cấp) — chống spam ở tầng Cache trước khi chạm DB.
     */
    public function storeComment(StoreCommunityCommentRequest $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $post = CommunityPost::query()->where('uuid', $uuid)->firstOrFail();
        Gate::authorize('interact', $post);

        $cleanBody = trim(strip_tags((string) $request->validated('body')));
        if (mb_strlen($cleanBody, 'UTF-8') < 2) {
            return response()->json([
                'success' => false,
                'message' => 'Nội dung bình luận không được để trống.',
            ], 422)->header('X-Robots-Tag', 'noindex, nofollow');
        }

        // Chặn spam lặp & burst hoàn toàn trong Cache trước khi mở truy vấn DB
        $floodError = $this->shield->checkCommentFlood($user->id, $post->id, $cleanBody);
        if ($floodError !== null) {
            return response()->json([
                'success' => false,
                'message' => $floodError,
            ], 429)->header('X-Robots-Tag', 'noindex, nofollow');
        }

        $parentId = $request->validated('parent_id');
        if ($parentId !== null) {
            $parentComment = CommunityPostComment::query()
                ->where('id', (int) $parentId)
                ->where('post_id', $post->id)
                ->where('status', CommunityPostComment::STATUS_VISIBLE)
                ->first();
            if ($parentComment === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bình luận gốc không tồn tại.',
                ], 422)->header('X-Robots-Tag', 'noindex, nofollow');
            }
            $parentId = $parentComment->parent_id ?? $parentComment->id;
        }

        [$comment, $totalComments] = DB::transaction(function () use ($post, $user, $parentId, $cleanBody): array {
            $created = CommunityPostComment::create([
                'post_id' => $post->id,
                'user_id' => $user->id,
                'parent_id' => $parentId,
                'body' => $cleanBody,
                'status' => CommunityPostComment::STATUS_VISIBLE,
            ]);

            $count = CommunityPostComment::query()
                ->where('post_id', $post->id)
                ->where('status', CommunityPostComment::STATUS_VISIBLE)
                ->count();
            CommunityPost::query()->whereKey($post->id)->update(['comments_count' => $count]);

            return [$created->load('user:id,name,role,avatar', 'user.partner:id,user_id,business_name,status'), $count];
        });

        $viewerInfo = $this->identity->resolveViewer($request);
        $this->intelligence->recordStealthBehavior($viewerInfo['viewer_hash'], $user->id, 'comment', [
            'category' => $post->category,
            'province_code' => $post->province_code,
        ]);

        return response()
            ->json([
                'success' => true,
                'message' => 'Đã đăng bình luận.',
                'comment' => $this->presentComment($comment, $post, $user),
                'comments_count' => $totalComments,
            ], 201)
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * Xóa bình luận (chính chủ bình luận, chủ bài viết hoặc Admin).
     */
    public function destroyComment(Request $request, int $commentId): JsonResponse
    {
        $comment = CommunityPostComment::query()->with('post')->findOrFail($commentId);
        Gate::authorize('delete', $comment);

        $postId = $comment->post_id;
        $totalComments = DB::transaction(function () use ($comment, $postId): int {
            $comment->replies()->delete();
            $comment->delete();

            $count = CommunityPostComment::query()
                ->where('post_id', $postId)
                ->where('status', CommunityPostComment::STATUS_VISIBLE)
                ->count();
            CommunityPost::query()->whereKey($postId)->update(['comments_count' => $count]);

            return $count;
        });

        return response()
            ->json([
                'success' => true,
                'message' => 'Đã xóa bình luận.',
                'comments_count' => $totalComments,
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * Lưu / Bỏ lưu bài viết (idempotent + chống spam DB).
     */
    public function toggleSave(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $post = CommunityPost::query()->where('uuid', $uuid)->firstOrFail();
        Gate::authorize('interact', $post);

        $desiredSaved = $request->exists('desired_saved')
            ? filter_var($request->input('desired_saved'), FILTER_VALIDATE_BOOL)
            : null;

        $res = $this->shield->syncSave($post, $user, $desiredSaved);

        if ($res['db_written'] && $res['saved']) {
            $viewerInfo = $this->identity->resolveViewer($request);
            $this->intelligence->recordStealthBehavior($viewerInfo['viewer_hash'], $user->id, 'save', [
                'category' => $post->category,
                'province_code' => $post->province_code,
            ]);
        }

        return response()
            ->json([
                'success' => $res['ok'],
                'saved' => $res['saved'],
                'saves_count' => $res['saves_count'],
                'throttled' => $res['throttled'],
                'message' => $res['message'] ?? ($res['saved'] ? 'Đã lưu bài viết.' : 'Đã bỏ lưu bài viết.'),
            ], $res['ok'] ? 200 : 429)
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * Ghi nhận lượt chia sẻ (đệm Cache 15 phút — spam liên tục không bao giờ ghi chạm DB!).
     */
    public function recordShare(Request $request, string $uuid): JsonResponse
    {
        $post = CommunityPost::query()->visiblePublicly()->where('uuid', $uuid)->firstOrFail();
        $viewerInfo = $this->identity->resolveViewer($request);

        $channel = trim((string) $request->input('channel', 'copy_link'));
        if (! in_array($channel, ['copy_link', 'facebook', 'zalo', 'native'], true)) {
            $channel = 'copy_link';
        }

        $res = $this->shield->recordShareShielded($post, $viewerInfo['viewer_hash'], $viewerInfo['user_id'], $channel);

        if ($res['db_written']) {
            $this->intelligence->recordStealthBehavior($viewerInfo['viewer_hash'], $viewerInfo['user_id'], 'share', [
                'category' => $post->category,
                'province_code' => $post->province_code,
            ]);
        }

        return response()
            ->json([
                'success' => true,
                'shares_count' => $res['shares_count'],
                'share_url' => route('community.show', $post->slug),
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * Báo cáo vi phạm bài viết hoặc bình luận.
     */
    public function storeReport(StoreCommunityReportRequest $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $post = CommunityPost::query()->where('uuid', $uuid)->firstOrFail();
        Gate::authorize('interact', $post);

        $alreadyPending = CommunityPostReport::query()
            ->where('post_id', $post->id)
            ->where('reporter_user_id', $user->id)
            ->where('status', CommunityPostReport::STATUS_PENDING)
            ->exists();

        if ($alreadyPending) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn đã gửi báo cáo cho bài viết này. Ban quản trị đang rà soát.',
            ], 409)->header('X-Robots-Tag', 'noindex, nofollow');
        }

        $commentId = $request->validated('comment_id');
        if ($commentId !== null) {
            $validComment = CommunityPostComment::query()
                ->where('id', (int) $commentId)
                ->where('post_id', $post->id)
                ->exists();
            if (! $validComment) {
                $commentId = null;
            }
        }

        CommunityPostReport::create([
            'post_id' => $post->id,
            'comment_id' => $commentId,
            'reporter_user_id' => $user->id,
            'reason' => $request->validated('reason'),
            'details' => $request->validated('details') ? trim(strip_tags((string) $request->validated('details'))) : null,
            'status' => CommunityPostReport::STATUS_PENDING,
        ]);

        $distinctReporters = CommunityPostReport::query()
            ->where('post_id', $post->id)
            ->where('status', CommunityPostReport::STATUS_PENDING)
            ->distinct('reporter_user_id')
            ->count('reporter_user_id');

        if ($distinctReporters >= 5 && $post->status === CommunityPost::STATUS_PUBLISHED) {
            $post->forceFill([
                'status' => CommunityPost::STATUS_HIDDEN,
                'moderation_note' => 'Tự động tạm ẩn do có nhiều báo cáo từ cộng đồng (chờ Admin kiểm tra).',
            ])->save();
        }

        return response()
            ->json([
                'success' => true,
                'message' => 'Cảm ơn bạn đã phản ánh. Đội ngũ Mây Hẹn sẽ kiểm tra và xử lý sớm nhất.',
            ], 201)
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * Lưu lựa chọn khu vực / GPS của người xem (đồng bộ thiết bị & tài khoản).
     */
    public function updateLocation(Request $request): JsonResponse
    {
        $provinceCodes = array_merge(
            array_keys(config('community.provinces', [])),
            array_keys(config('community.legacy_province_map', []))
        );
        $validated = $request->validate([
            'province_code' => ['nullable', 'string', function (string $attr, mixed $value, \Closure $fail) use ($provinceCodes): void {
                if ($value !== null && $value !== '' && ! in_array(strtolower((string) $value), $provinceCodes, true)) {
                    $fail('Tỉnh/Thành phố không hợp lệ.');
                }
            }],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'radius_km' => ['nullable', 'integer', 'min:5', 'max:500'],
            'source' => ['nullable', 'string', 'in:gps,manual,settings,keep_current'],
            'persist' => ['nullable', 'boolean'],
            'clear' => ['nullable', 'boolean'],
        ]);

        $viewerInfo = $this->identity->resolveViewer($request);
        $source = (string) ($validated['source'] ?? 'manual');
        $persist = array_key_exists('persist', $validated) ? (bool) $validated['persist'] : true;

        // Trường hợp đổi sang máy mới nhưng người dùng chọn giữ nguyên vị trí đã lưu -> gắn mã thiết bị mới để không hỏi lại
        if ($source === 'keep_current' && $request->user() instanceof User) {
            $u = $request->user();
            $u->forceFill([
                'community_location_device_hash' => $viewerInfo['device_hash'],
                'community_location_updated_at' => now(),
            ])->save();
            $prov = $this->identity->findProvince($u->community_province_code);

            return response()->json([
                'success' => true,
                'location' => [
                    'province_code' => $u->community_province_code,
                    'province_name' => $prov['name'] ?? 'Toàn quốc',
                    'radius_km' => (int) ($u->community_radius_km ?: 50),
                    'has_coords' => $u->community_latitude !== null && $u->community_longitude !== null,
                    'source' => $u->community_location_source,
                ],
            ])->header('X-Robots-Tag', 'noindex, nofollow');
        }

        if (! empty($validated['clear'])) {
            $signal = $this->identity->updateViewerLocation(
                viewerHash: $viewerInfo['viewer_hash'],
                userId: $viewerInfo['user_id'],
                provinceCode: '',
                latitude: null,
                longitude: null,
                radiusKm: 50,
                source: 'manual',
                deviceHash: $viewerInfo['device_hash'],
                persistToAccount: false
            );

            return response()->json([
                'success' => true,
                'location' => [
                    'province_code' => null,
                    'province_name' => 'Toàn quốc',
                    'radius_km' => $signal->radius_km,
                    'has_coords' => false,
                ],
            ])->header('X-Robots-Tag', 'noindex, nofollow');
        }

        $signal = $this->identity->updateViewerLocation(
            viewerHash: $viewerInfo['viewer_hash'],
            userId: $viewerInfo['user_id'],
            provinceCode: isset($validated['province_code']) ? (string) $validated['province_code'] : null,
            latitude: isset($validated['latitude']) ? (float) $validated['latitude'] : null,
            longitude: isset($validated['longitude']) ? (float) $validated['longitude'] : null,
            radiusKm: isset($validated['radius_km']) ? (int) $validated['radius_km'] : null,
            source: $source,
            deviceHash: $viewerInfo['device_hash'],
            persistToAccount: $persist
        );

        $prov = $this->identity->findProvince($signal->province_code);

        return response()
            ->json([
                'success' => true,
                'location' => [
                    'province_code' => $signal->province_code,
                    'province_name' => $prov['name'] ?? 'Toàn quốc',
                    'radius_km' => (int) $signal->radius_km,
                    'has_coords' => $signal->latitude !== null && $signal->longitude !== null,
                    'source' => $source,
                ],
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * Polling trạng thái thanh toán (hỗ trợ cả CMSB* 299k/tháng và CMPT* 10k/20k).
     */
    public function paymentStatus(Request $request, string $orderCode): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $code = strtoupper(trim($orderCode));
        $token = (string) ($request->header('X-Checkout-Token') ?: $request->query('token', ''));
        $subPrefix = strtoupper((string) config('community.subscription_order_prefix', 'CMSB'));

        if (str_starts_with($code, $subPrefix)) {
            $sub = CommunityPartnerSubscription::query()->where('order_code', $code)->firstOrFail();
            abort_unless(($user->id === $sub->user_id || $user->isAdmin()) && ($user->isAdmin() || $sub->hasValidCheckoutToken($token)), 403);

            return response()->json([
                'success' => true,
                'order_code' => $sub->order_code,
                'payment_status' => $sub->payment_status,
                'is_paid' => $sub->isPaid(),
                'success_url' => route('community.index'),
                'last_check_message' => $sub->last_sepay_check_message,
            ])->header('X-Robots-Tag', 'noindex, nofollow')->header('Cache-Control', 'no-store, private');
        }

        $post = CommunityPost::query()->where('payment_order_code', $code)->firstOrFail();
        abort_unless($user->can('viewCheckout', $post) && ($user->isAdmin() || $post->hasValidCheckoutToken($token)), 403);

        return response()
            ->json([
                'success' => true,
                'order_code' => $post->payment_order_code,
                'payment_status' => $post->payment_status,
                'post_status' => $post->status,
                'is_paid' => $post->isPaid(),
                'success_url' => route('community.show', $post->slug),
                'last_check_message' => $post->last_sepay_check_message,
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store, private');
    }

    /**
     * Đối soát trực tiếp với SePay API (cả CMSB* và CMPT*, cooldown 8 giây).
     */
    public function verifyPayment(Request $request, string $orderCode): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $code = strtoupper(trim($orderCode));
        $token = (string) ($request->header('X-Checkout-Token') ?: $request->input('checkout_token', ''));
        $subPrefix = strtoupper((string) config('community.subscription_order_prefix', 'CMSB'));

        if (str_starts_with($code, $subPrefix)) {
            $sub = CommunityPartnerSubscription::query()->where('order_code', $code)->firstOrFail();
            abort_unless(($user->id === $sub->user_id || $user->isAdmin()) && ($user->isAdmin() || $sub->hasValidCheckoutToken($token)), 403);

            if ($sub->isPaid()) {
                return response()->json(['success' => true, 'is_paid' => true, 'message' => 'Gói Đối tác đã kích hoạt!', 'success_url' => route('community.index')])
                    ->header('X-Robots-Tag', 'noindex, nofollow');
            }
            if ($sub->last_sepay_check_at !== null && $sub->last_sepay_check_at->diffInSeconds(now()) < self::VERIFY_COOLDOWN_SECONDS) {
                return response()->json(['success' => false, 'is_paid' => false, 'message' => 'Vui lòng chờ vài giây trước khi kiểm tra lại.'], 429)
                    ->header('X-Robots-Tag', 'noindex, nofollow');
            }

            $res = $this->payments->reconcileOrderCodeWithSepay(
                $sub->order_code,
                (int) $sub->amount_vnd,
                $sub->created_at ? $sub->created_at->copy()->subDay() : now()->subDays(2),
                $user,
                'partner_sub'
            );
            $sub->forceFill(['last_sepay_check_at' => now(), 'last_sepay_check_message' => mb_substr($res['message'], 0, 185, 'UTF-8')])->save();

            return response()->json([
                'success' => $res['ok'],
                'is_paid' => $res['is_paid'],
                'status' => $res['status'],
                'message' => $res['message'],
                'success_url' => route('community.index'),
            ], $res['http_status'])->header('X-Robots-Tag', 'noindex, nofollow')->header('Cache-Control', 'no-store, private');
        }

        $post = CommunityPost::query()->where('payment_order_code', $code)->firstOrFail();
        abort_unless($user->can('viewCheckout', $post) && ($user->isAdmin() || $post->hasValidCheckoutToken($token)), 403);

        if ($post->isPaid()) {
            return response()->json(['success' => true, 'is_paid' => true, 'message' => 'Tin đã được xuất bản!', 'success_url' => route('community.show', $post->slug)])
                ->header('X-Robots-Tag', 'noindex, nofollow');
        }
        if ($post->last_sepay_check_at !== null && $post->last_sepay_check_at->diffInSeconds(now()) < self::VERIFY_COOLDOWN_SECONDS) {
            return response()->json(['success' => false, 'is_paid' => false, 'message' => 'Vui lòng chờ vài giây trước khi kiểm tra lại.'], 429)
                ->header('X-Robots-Tag', 'noindex, nofollow');
        }

        $res = $this->payments->reconcileOrderCodeWithSepay(
            $post->payment_order_code,
            (int) $post->fee_amount,
            $post->created_at ? $post->created_at->copy()->subDay() : now()->subDays(2),
            $user,
            'single_post'
        );
        $post->forceFill(['last_sepay_check_at' => now(), 'last_sepay_check_message' => mb_substr($res['message'], 0, 185, 'UTF-8')])->save();

        return response()
            ->json([
                'success' => $res['ok'],
                'is_paid' => $res['is_paid'],
                'status' => $res['status'],
                'message' => $res['message'],
                'success_url' => route('community.show', $post->slug),
            ], $res['http_status'])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store, private');
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function loadCommentsTree(CommunityPost $post, ?User $viewer): array
    {
        $topLevel = CommunityPostComment::query()
            ->where('post_id', $post->id)
            ->whereNull('parent_id')
            ->where('status', CommunityPostComment::STATUS_VISIBLE)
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

        return $topLevel->map(function (CommunityPostComment $comment) use ($post, $viewer): array {
            $dto = $this->presentComment($comment, $post, $viewer);
            $dto['replies'] = $comment->replies
                ->map(fn (CommunityPostComment $reply): array => $this->presentComment($reply, $post, $viewer))
                ->values()
                ->all();

            return $dto;
        })->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    protected function presentComment(CommunityPostComment $comment, CommunityPost $post, ?User $viewer): array
    {
        $author = $comment->user;
        $partner = $author?->partner;
        $displayName = ($partner && $partner->isActive()) ? $partner->business_name : ($author?->name ?: 'Thành viên');
        $initial = mb_strtoupper(mb_substr(trim($displayName), 0, 1, 'UTF-8'), 'UTF-8') ?: 'T';

        return [
            'id' => $comment->id,
            'parent_id' => $comment->parent_id,
            'body' => $comment->body,
            'author_name' => $displayName,
            'author_initial' => $initial,
            'author_avatar' => $author?->avatar_url,
            'is_partner' => $partner !== null && $partner->isActive(),
            'is_post_author' => $comment->user_id === $post->user_id,
            'created_human' => $comment->created_at?->diffForHumans() ?? 'Vừa xong',
            'can_delete' => $viewer !== null && $viewer->can('delete', $comment),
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
     * @return list<array{question: string, answer: string}>
     */
    protected function buildFaqItems(): array
    {
        return [
            [
                'question' => 'Cộng đồng Cưới Hỏi Mây Hẹn hỗ trợ kết nối những dịch vụ nào?',
                'answer' => 'Cộng đồng quy tụ các đội hình bê tráp, nhà rạp cưới, cho thuê bàn ghế bát đũa, trang trí gia tiên, chụp ảnh quay phim, MC – âm thanh và xe hoa trên toàn quốc, giúp cặp đôi và đối tác kết nối trực tiếp nhanh chóng.',
            ],
            [
                'question' => 'Làm sao để xem đúng tin tuyển dụng và dịch vụ gần khu vực của tôi?',
                'answer' => 'Bạn có thể bật định vị tự động hoặc thiết lập Tỉnh/Thành phố mặc định trong phần Cài đặt vị trí. Bảng tin sẽ ưu tiên hiển thị các bài đăng mới nhất gần khu vực bạn chọn và hạn chế tối đa tin lặp lại.',
            ],
            [
                'question' => 'Thành viên thông thường có thể tương tác trên bảng tin không?',
                'answer' => 'Hoàn toàn miễn phí. Bạn có thể tìm kiếm dịch vụ cưới gần khu vực, bày tỏ cảm xúc, bình luận hỏi lịch hoặc báo giá, lưu lại các đối tác ưng ý và chia sẻ tin cho người thân.',
            ],
            [
                'question' => 'Làm thế nào để trở thành Đối tác và đăng tin thường xuyên trên Mây Hẹn?',
                'answer' => 'Các đơn vị cung cấp dịch vụ cưới có thể đăng tin trực tiếp hoặc nâng cấp Gói Đối tác tại trang Gói Đối tác & Gia hạn để đăng tin không giới hạn, gắn liên kết website và nhận huy hiệu Đối tác xác thực.',
            ],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $posts
     * @param  list<array{question: string, answer: string}>  $faqItems
     * @return array<string, mixed>
     */
    protected function buildRootSeoSchemaGraph(array $posts, array $faqItems): array
    {
        $brandName = PlatformSetting::getBrandName();
        $siteUrl = rtrim((string) config('app.url', url('/')), '/');
        $communityUrl = route('community.index');

        $itemListElements = [];
        foreach (array_slice($posts, 0, 10) as $idx => $post) {
            $itemListElements[] = [
                '@type' => 'ListItem',
                'position' => $idx + 1,
                'name' => $post['title'],
                'url' => $post['url'],
            ];
        }

        $faqEntities = [];
        foreach ($faqItems as $item) {
            $faqEntities[] = [
                '@type' => 'Question',
                'name' => $item['question'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $item['answer'],
                ],
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'CollectionPage',
                    '@id' => $communityUrl.'#webpage',
                    'url' => $communityUrl,
                    'name' => 'Cộng Đồng Cưới Hỏi, Tìm Người Bê Tráp, Thuê Rạp & Bát Đũa | '.$brandName,
                    'description' => 'Cộng đồng kết nối đối tác cưới hỏi 34 tỉnh thành Việt Nam: tìm người bê tráp, thuê rạp cưới, bát đũa, trang trí gia tiên, chụp ảnh, MC và dịch vụ tiệc cưới gần bạn.',
                    'inLanguage' => 'vi-VN',
                    'isPartOf' => [
                        '@type' => 'WebSite',
                        '@id' => $siteUrl.'/#website',
                        'name' => $brandName,
                        'url' => $siteUrl,
                    ],
                    'breadcrumb' => ['@id' => $communityUrl.'#breadcrumb'],
                    'mainEntity' => ['@id' => $communityUrl.'#itemlist'],
                ],
                [
                    '@type' => 'BreadcrumbList',
                    '@id' => $communityUrl.'#breadcrumb',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Trang chủ', 'item' => route('home')],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Cộng Đồng Đối Tác Cưới Hỏi', 'item' => $communityUrl],
                    ],
                ],
                [
                    '@type' => 'ItemList',
                    '@id' => $communityUrl.'#itemlist',
                    'name' => 'Tin Đối Tác Cưới Hỏi Mới Nhất Theo Khu Vực',
                    'numberOfItems' => count($itemListElements),
                    'itemListElement' => $itemListElements,
                ],
                [
                    '@type' => 'FAQPage',
                    '@id' => $communityUrl.'#faq',
                    'mainEntity' => $faqEntities,
                ],
            ],
        ];
    }
}
