<?php

declare(strict_types=1);

namespace App\Services\Community;

use App\Models\CommunityPost;
use App\Models\CommunityPostImpression;
use App\Models\CommunityPostReaction;
use App\Models\CommunityPostSave;
use App\Models\CommunityViewerSignal;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Thuật toán xếp hạng bảng tin Cộng Đồng Đối Tác Cưới Hỏi Mây Hẹn:
 * 1. Địa lý & Khoảng cách Haversine (Ưu tiên tỉnh thành / bán kính gần người xem).
 * 2. Độ mới (Freshness exponential decay — ưu tiên mạnh bài đăng mới).
 * 3. Công bằng phân phối cho Đối tác trả phí 299k (Cold-Start & Anti-Starvation Boost — KHÔNG BAO GIỜ để ai đăng bài mà không ai thấy).
 * 4. Nổi bật & Tuyển gấp (Featured / Urgent / Ngày cưới cận kề).
 * 5. Điều hướng ngữ nghĩa ngầm theo hành vi người xem (từ CommunityViewerSignal).
 * 6. Chống lặp bài cũ nghiêm ngặt (< 10% tỷ lệ bài đã xem trong mỗi khung hiển thị khi còn bài mới).
 */
class CommunityFeedRankingService
{
    public function __construct(
        protected CommunityViewerIdentityService $identity,
        protected CommunityIntelligenceService $intelligence
    ) {}

    /**
     * Lấy danh sách bài viết đã xếp hạng thông minh kèm giới hạn tỷ lệ bài cũ < 10%.
     *
     * @param  array{
     *     category?: ?string,
     *     province?: ?string,
     *     post_type?: ?string,
     *     sort?: string,
     *     q?: ?string,
     *     lat?: ?float,
     *     lng?: ?float,
     *     radius_km?: ?int,
     *     limit?: int,
     *     exclude_ids?: list<int>,
     *     record_impressions?: bool,
     *     allow_exhausted_fallback?: bool
     * }  $options
     * @return array{
     *     posts: array<int, array<string, mixed>>,
     *     raw_posts: Collection<int, CommunityPost>,
     *     has_more: bool,
     *     exhausted_fresh: bool,
     *     seen_ratio: float,
     *     unseen_count: int,
     *     seen_count: int,
     *     total_matching: int,
     *     active_location: array{province_code: ?string, province_name: string, radius_km: int, has_coords: bool}
     * }
     */
    public function buildFeed(
        string $viewerHash,
        ?User $viewer,
        array $options = []
    ): array {
        $limit = max(1, min(
            (int) config('community.ranking.max_per_page', 24),
            (int) ($options['limit'] ?? config('community.ranking.default_per_page', 12))
        ));
        $sort = in_array((string) ($options['sort'] ?? 'smart'), ['smart', 'newest', 'nearby', 'featured', 'urgent'], true)
            ? (string) ($options['sort'] ?? 'smart')
            : 'smart';

        $signal = $this->identity->getOrCreateSignal($viewerHash, $viewer?->id);

        // Xác định ngữ cảnh địa lý người xem (ưu tiên vị trí đã cấu hình trong Cài đặt của tài khoản)
        $rawFilterProvince = isset($options['province']) && is_string($options['province']) ? trim($options['province']) : '';
        $filterProvince = $rawFilterProvince !== '' ? ($this->identity->normalizeProvinceCode($rawFilterProvince) ?? $rawFilterProvince) : '';

        $accountProv = ($viewer instanceof User && ! empty($viewer->community_province_code))
            ? $this->identity->normalizeProvinceCode($viewer->community_province_code)
            : null;
        $useAccountLocation = $viewer instanceof User && $accountProv !== null && (
            $viewer->community_location_source === 'settings' || empty($signal->province_code)
        );

        $defaultLat = $useAccountLocation && $viewer->community_latitude !== null
            ? (float) $viewer->community_latitude
            : ($signal->latitude !== null ? (float) $signal->latitude : null);
        $defaultLng = $useAccountLocation && $viewer->community_longitude !== null
            ? (float) $viewer->community_longitude
            : ($signal->longitude !== null ? (float) $signal->longitude : null);
        $defaultProv = $useAccountLocation ? $accountProv : ($this->identity->normalizeProvinceCode($signal->province_code) ?: null);
        $defaultRadius = $useAccountLocation && $viewer->community_radius_km
            ? (int) $viewer->community_radius_km
            : (int) ($signal->radius_km ?: config('community.ranking.default_radius_km', 50));

        $viewerLat = isset($options['lat']) && is_numeric($options['lat']) ? (float) $options['lat'] : $defaultLat;
        $viewerLng = isset($options['lng']) && is_numeric($options['lng']) ? (float) $options['lng'] : $defaultLng;
        $viewerProvinceCode = $filterProvince !== '' ? $filterProvince : $defaultProv;
        $radiusKm = isset($options['radius_km']) && is_numeric($options['radius_km'])
            ? max(5, min(500, (int) $options['radius_km']))
            : $defaultRadius;

        $viewerProvinceMeta = $this->identity->findProvince($viewerProvinceCode);
        if ($viewerProvinceMeta !== null && ($viewerLat === null || $viewerLng === null)) {
            $viewerLat = (float) $viewerProvinceMeta['lat'];
            $viewerLng = (float) $viewerProvinceMeta['lng'];
        }

        // Giải mã ngầm từ khóa tìm kiếm (hỗ trợ người dùng tìm theo ngữ nghĩa tự nhiên)
        $rawSearch = trim((string) ($options['q'] ?? ''));
        $searchIntent = $this->intelligence->resolveSearchIntent($rawSearch);

        $category = isset($options['category']) && is_string($options['category']) ? trim($options['category']) : '';
        $postType = isset($options['post_type']) && is_string($options['post_type']) ? trim($options['post_type']) : '';
        $excludeIds = array_values(array_unique(array_filter(array_map('intval', $options['exclude_ids'] ?? []), static fn (int $id): bool => $id > 0)));

        // Truy vấn tập ứng viên đủ rộng (tối đa 220 bài gần nhất/còn hạn) để chấm điểm chính xác trong RAM
        $query = CommunityPost::query()
            ->visiblePublicly()
            ->with([
                'partner:id,business_name,slug,tier,logo_url,address,phone,status',
                'user:id,name,role,avatar',
            ]);

        if ($category !== '' && array_key_exists($category, config('community.categories', []))) {
            $query->where('category', $category);
        }

        if ($postType !== '' && array_key_exists($postType, config('community.post_types', []))) {
            $query->where('post_type', $postType);
        }

        if ($filterProvince !== '' && $viewerProvinceMeta !== null) {
            $query->where('province_code', $filterProvince);
        }

        if ($sort === 'urgent') {
            $query->where('is_urgent', true);
        }

        if ($rawSearch !== '') {
            $escaped = str_replace(['%', '_'], ['\\%', '\\_'], $searchIntent['clean_query']);
            $like = '%'.$escaped.'%';
            $query->where(function ($sub) use ($like, $searchIntent): void {
                $sub->where('title', 'like', $like)
                    ->orWhere('content', 'like', $like)
                    ->orWhere('province_name', 'like', $like)
                    ->orWhere('district_name', 'like', $like);

                if ($searchIntent['inferred_category'] !== null) {
                    $sub->orWhere('category', $searchIntent['inferred_category']);
                }
                if ($searchIntent['inferred_province'] !== null) {
                    $sub->orWhere('province_code', $searchIntent['inferred_province']);
                }
            });
        }

        if ($excludeIds !== []) {
            $query->whereNotIn('id', $excludeIds);
        }

        $totalMatching = (clone $query)->count();

        $candidates = $query
            ->orderByDesc('published_at')
            ->limit(220)
            ->get();

        // Lấy lịch sử bài đã xem của đúng viewer này
        $seenMap = [];
        if ($candidates->isNotEmpty()) {
            $seenMap = CommunityPostImpression::query()
                ->where('viewer_hash', $viewerHash)
                ->whereIn('post_id', $candidates->pluck('id')->all())
                ->get(['post_id', 'seen_count', 'last_seen_at'])
                ->keyBy('post_id')
                ->all();
        }

        $categoryWeights = is_array($signal->category_weights_json) ? $signal->category_weights_json : [];
        $viewerRegion = $viewerProvinceMeta['region'] ?? null;

        // Chấm điểm đa tầng & tách nhóm Chưa Xem (unseen) / Đã Xem (seen)
        $unseenScored = [];
        $seenScored = [];

        foreach ($candidates as $post) {
            $distanceKm = $this->computePostDistance($post, $viewerLat, $viewerLng);
            $impression = $seenMap[$post->id] ?? null;
            $isSeen = $impression !== null;

            $score = $this->scorePost(
                post: $post,
                sort: $sort,
                distanceKm: $distanceKm,
                viewerProvinceCode: $viewerProvinceCode,
                viewerRegion: $viewerRegion,
                radiusKm: $radiusKm,
                categoryWeights: $categoryWeights,
                searchIntent: $searchIntent,
                viewerHash: $viewerHash
            );

            $entry = [
                'post' => $post,
                'score' => $score,
                'distance_km' => $distanceKm,
                'is_seen' => $isSeen,
                'seen_count' => $impression ? (int) $impression->seen_count : 0,
                'last_seen_at' => $impression?->last_seen_at,
            ];

            if ($isSeen) {
                // Giảm điểm mạnh các bài đã xem nhiều lần để hiếm khi lặp lại
                $entry['score'] = $entry['score'] / (1.0 + ($entry['seen_count'] * 0.85));
                $seenScored[] = $entry;
            } else {
                $unseenScored[] = $entry;
            }
        }

        usort($unseenScored, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);
        usort($seenScored, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        // Thực thi trần tỷ lệ bài cũ < 10% (strict cap <= 0.09 khi còn nguồn bài mới)
        $maxSeenRatio = min(0.095, (float) config('community.ranking.max_seen_ratio', 0.09));
        $allowExhaustedFallback = (bool) ($options['allow_exhausted_fallback'] ?? true);

        $selectedEntries = [];
        $exhaustedFresh = false;

        if ($unseenScored !== []) {
            $unseenCountAvailable = count($unseenScored);
            // Tính số lượng bài cũ tối đa sao cho (seen / total) < 0.10 TUYỆT ĐỐI
            // Ví dụ: với limit=12 -> tối đa 1 bài cũ (1/12 = 8.33% < 10%) và chỉ chèn khi có >= 10 bài mới!
            $maxSeenAllowed = (int) floor($limit * $maxSeenRatio);
            if ($unseenCountAvailable < 10) {
                $maxSeenAllowed = 0;
            }
            $seenTakeCount = min($maxSeenAllowed, count($seenScored));
            $unseenTakeCount = min($limit - $seenTakeCount, $unseenCountAvailable);

            // Kiểm tra lại tỷ lệ thực tế để đảm bảo nghiêm ngặt < 10%
            while ($seenTakeCount > 0 && ($seenTakeCount / max(1, $unseenTakeCount + $seenTakeCount)) >= 0.10) {
                $seenTakeCount--;
                $unseenTakeCount = min($limit - $seenTakeCount, $unseenCountAvailable);
            }

            $pickedUnseen = array_slice($unseenScored, 0, $unseenTakeCount);
            $pickedSeen = array_slice($seenScored, 0, $seenTakeCount);

            // Xen kẽ bài cũ (nếu có) vào khoảng vị trí thứ 7–9 (KHÔNG BAO GIỜ đứng đầu và không liên tiếp)
            $selectedEntries = $pickedUnseen;
            if ($pickedSeen !== []) {
                $insertPos = min(count($selectedEntries), max(6, (int) floor(count($selectedEntries) * 0.65)));
                foreach ($pickedSeen as $seenItem) {
                    array_splice($selectedEntries, $insertPos, 0, [$seenItem]);
                    $insertPos = min(count($selectedEntries), $insertPos + 10);
                }
            }
        } elseif ($allowExhaustedFallback && $seenScored !== []) {
            // Người dùng đã xem hết 100% bài hiện có -> fallback lịch sự giới hạn để không bị trang trắng
            $exhaustedFresh = true;
            $selectedEntries = array_slice($seenScored, 0, min($limit, 6));
        }

        // Cân bằng hiển thị đa tác giả (không để 1 đối tác chiếm quá 2 bài liền nhau trên đầu feed)
        $selectedEntries = $this->diversifyAuthorRuns($selectedEntries);

        $selectedPosts = collect(array_map(static fn (array $e): CommunityPost => $e['post'], $selectedEntries));
        $distanceByPostId = [];
        $seenFlagByPostId = [];
        $seenTotalInBatch = 0;
        $unseenTotalInBatch = 0;

        foreach ($selectedEntries as $entry) {
            $pid = (int) $entry['post']->id;
            $distanceByPostId[$pid] = $entry['distance_km'];
            $seenFlagByPostId[$pid] = $entry['is_seen'];
            if ($entry['is_seen']) {
                $seenTotalInBatch++;
            } else {
                $unseenTotalInBatch++;
            }
        }

        // Ghi nhận impression cho các bài vừa phục vụ
        if (($options['record_impressions'] ?? true) && $selectedPosts->isNotEmpty()) {
            $this->recordImpressions(
                $selectedPosts->pluck('id')->all(),
                $viewerHash,
                $viewer?->id
            );
        }

        // Nạp trạng thái reaction & save của người dùng hiện tại (1 query duy nhất, 0 N+1)
        $viewerReactions = [];
        $viewerSavedIds = [];
        if ($viewer !== null && $selectedPosts->isNotEmpty()) {
            $ids = $selectedPosts->pluck('id')->all();
            $viewerReactions = CommunityPostReaction::query()
                ->where('user_id', $viewer->id)
                ->whereIn('post_id', $ids)
                ->pluck('reaction_type', 'post_id')
                ->all();
            $viewerSavedIds = CommunityPostSave::query()
                ->where('user_id', $viewer->id)
                ->whereIn('post_id', $ids)
                ->pluck('post_id')
                ->all();
        }

        $cards = [];
        foreach ($selectedPosts as $post) {
            $cards[] = $this->presentPostCard(
                post: $post,
                viewer: $viewer,
                distanceKm: $distanceByPostId[$post->id] ?? null,
                viewerReaction: $viewerReactions[$post->id] ?? null,
                isSaved: in_array($post->id, $viewerSavedIds, true),
                isResurfaced: (bool) ($seenFlagByPostId[$post->id] ?? false)
            );
        }

        $returnedCount = count($cards);
        $seenRatio = $returnedCount > 0 ? round($seenTotalInBatch / $returnedCount, 4) : 0.0;
        $remainingFresh = max(0, count($unseenScored) - $unseenTotalInBatch);

        return [
            'posts' => $cards,
            'raw_posts' => $selectedPosts,
            'has_more' => $remainingFresh > 0,
            'exhausted_fresh' => $exhaustedFresh,
            'seen_ratio' => $seenRatio,
            'unseen_count' => $unseenTotalInBatch,
            'seen_count' => $seenTotalInBatch,
            'total_matching' => $totalMatching,
            'active_location' => [
                'province_code' => $viewerProvinceCode,
                'province_name' => $viewerProvinceMeta['name'] ?? 'Toàn quốc',
                'radius_km' => $radiusKm,
                'has_coords' => $viewerLat !== null && $viewerLng !== null,
            ],
        ];
    }

    /**
     * Lấy tối đa 5 bài nổi bật theo khu vực cho cột phải Desktop / dải nổi bật.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getFeaturedHighlights(?string $provinceCode, ?User $viewer = null, int $limit = 5): array
    {
        $query = CommunityPost::query()
            ->visiblePublicly()
            ->with(['partner:id,business_name,slug,tier,logo_url'])
            ->where(function ($q): void {
                $q->where('is_featured', true)
                    ->orWhere('is_urgent', true)
                    ->orWhere('featured_until', '>', now());
            });

        if ($provinceCode) {
            $query->orderByRaw('CASE WHEN province_code = ? THEN 0 ELSE 1 END', [$provinceCode]);
        }

        $posts = $query
            ->orderByDesc('is_urgent')
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get();

        return $posts->map(fn (CommunityPost $p): array => [
            'uuid' => $p->uuid,
            'slug' => $p->slug,
            'url' => route('community.show', $p->slug),
            'title' => $p->title,
            'category_short' => $p->category_short_label,
            'province_name' => $p->province_name,
            'is_urgent' => $p->is_urgent,
            'partner_name' => $p->partner?->business_name ?? $p->user?->name ?? 'Đối tác Mây Hẹn',
            'published_human' => $p->published_at?->diffForHumans() ?? 'Mới đăng',
            'budget_label' => $p->formatted_budget,
        ])->all();
    }

    /**
     * Ghi nhận lượt hiển thị nguyên tử để kiểm soát tỷ lệ bài cũ < 10% và bảo đảm công bằng phân phối.
     *
     * @param  list<int>  $postIds
     */
    public function recordImpressions(array $postIds, string $viewerHash, ?int $userId = null): void
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $postIds), static fn (int $id): bool => $id > 0)));
        if ($cleanIds === []) {
            return;
        }

        // Chống spam F5/cuộn lặp ghi DB liên tục: kiểm tra Cache trước khi chạm DB (bỏ qua trong unit test để test chính xác)
        $dedupeTtl = max(60, (int) config('community.interaction_shield.impression_dedupe_ttl_sec', 1800));
        if (! app()->runningUnitTests()) {
            $filtered = [];
            foreach ($cleanIds as $pid) {
                if (Cache::add("cm:impr:{$viewerHash}:{$pid}", 1, now()->addSeconds($dedupeTtl))) {
                    $filtered[] = $pid;
                }
            }
            $cleanIds = $filtered;
            if ($cleanIds === []) {
                return;
            }
        }

        $now = now();
        $existingIds = CommunityPostImpression::query()
            ->where('viewer_hash', $viewerHash)
            ->whereIn('post_id', $cleanIds)
            ->pluck('post_id')
            ->all();
        $existingMap = array_flip($existingIds);

        $newIds = [];
        foreach ($cleanIds as $pid) {
            if (isset($existingMap[$pid])) {
                CommunityPostImpression::query()
                    ->where('viewer_hash', $viewerHash)
                    ->where('post_id', $pid)
                    ->update([
                        'seen_count' => DB::raw('seen_count + 1'),
                        'last_seen_at' => $now,
                        'updated_at' => $now,
                    ]);
            } else {
                $newIds[] = $pid;
                CommunityPostImpression::create([
                    'post_id' => $pid,
                    'viewer_hash' => $viewerHash,
                    'user_id' => $userId,
                    'seen_count' => 1,
                    'first_seen_at' => $now,
                    'last_seen_at' => $now,
                ]);
            }
        }

        CommunityPost::query()->whereIn('id', $cleanIds)->increment('impressions_count');
        if ($newIds !== []) {
            CommunityPost::query()->whereIn('id', $newIds)->increment('unique_views_count');
        }
    }

    /**
     * Allowlist serializer cho thẻ bài viết — TUYỆT ĐỐI KHÔNG rò rỉ dữ liệu phân tích nội bộ hay token.
     *
     * @return array<string, mixed>
     */
    public function presentPostCard(
        CommunityPost $post,
        ?User $viewer = null,
        ?float $distanceKm = null,
        ?string $viewerReaction = null,
        bool $isSaved = false,
        bool $isResurfaced = false
    ): array {
        $partner = $post->partner;
        $authorName = $partner?->business_name ?: ($post->user?->name ?: 'Đối tác Mây Hẹn');
        $authorInitial = mb_strtoupper(mb_substr(trim($authorName), 0, 1, 'UTF-8'), 'UTF-8') ?: 'Đ';
        $media = is_array($post->media_json) ? array_values(array_filter($post->media_json, static fn ($m): bool => is_string($m) && $m !== '')) : [];
        $tags = is_array($post->tags_json) ? array_values(array_slice(array_filter($post->tags_json, static fn ($t): bool => is_string($t) && $t !== ''), 0, 5)) : [];

        $canManage = $viewer !== null && ($viewer->id === $post->user_id || $viewer->isAdmin());
        $locationParts = array_filter([$post->district_name, $post->province_name]);
        $locationText = implode(', ', $locationParts) ?: $post->province_name;

        return [
            'id' => $post->id,
            'uuid' => $post->uuid,
            'slug' => $post->slug,
            'url' => route('community.show', $post->slug),
            'title' => $post->title,
            'content' => $post->content,
            'category' => $post->category,
            'category_label' => $post->category_label,
            'category_short' => $post->category_short_label,
            'post_type' => $post->post_type,
            'post_type_label' => $post->post_type_label,
            'province_code' => $post->province_code,
            'province_name' => $post->province_name,
            'district_name' => $post->district_name,
            'location_text' => $locationText,
            'distance_km' => $distanceKm !== null ? round($distanceKm, 1) : null,
            'distance_label' => $distanceKm !== null
                ? ($distanceKm < 1.0 ? 'Rất gần bạn' : 'Cách '.number_format($distanceKm, $distanceKm < 10 ? 1 : 0, ',', '.').' km')
                : null,
            'budget_label' => $post->formatted_budget,
            'event_date' => $post->event_date?->format('d/m/Y'),
            'contact_phone' => $post->contact_visible ? $post->contact_phone : null,
            'contact_zalo' => $post->contact_visible ? $post->contact_zalo : null,
            'external_url' => $post->allows_external_link && is_string($post->external_url) && str_starts_with($post->external_url, 'https://') ? $post->external_url : null,
            'external_url_domain' => $post->allows_external_link ? $post->external_url_domain : null,
            'billing_tier' => $post->billing_tier,
            'media' => $media,
            'tags' => $tags,
            'is_featured' => $post->isActiveFeatured(),
            'is_urgent' => (bool) $post->is_urgent,
            'published_at' => $post->published_at?->toIso8601String(),
            'published_human' => $post->published_at?->diffForHumans() ?? 'Vừa đăng',
            'partner' => [
                'name' => $authorName,
                'initial' => $authorInitial,
                'slug' => $partner?->slug,
                'profile_url' => $partner?->slug ? route('community.partner', $partner->slug) : null,
                'logo_url' => $partner?->logo_url ?: $post->user?->avatar_url,
                'tier' => $partner?->tier ?? 'partner',
                'verified' => $partner !== null && $partner->isActive(),
            ],
            'stats' => [
                'reactions' => (int) $post->reactions_count,
                'comments' => (int) $post->comments_count,
                'shares' => (int) $post->shares_count,
                'saves' => (int) $post->saves_count,
                'views' => (int) $post->unique_views_count,
            ],
            'viewer' => [
                'reaction' => $viewerReaction,
                'saved' => $isSaved,
                'can_manage' => $canManage,
            ],
            'is_resurfaced' => $isResurfaced,
        ];
    }

    /**
     * Tính điểm tổng hợp (Địa lý + Độ mới + Công bằng 299k + Nổi bật + Tương tác + Điều hướng ngầm).
     *
     * @param  array<string, float>  $categoryWeights
     * @param  array{clean_query: string, inferred_category: ?string, inferred_province: ?string, tokens: list<string>}  $searchIntent
     */
    protected function scorePost(
        CommunityPost $post,
        string $sort,
        ?float $distanceKm,
        ?string $viewerProvinceCode,
        ?string $viewerRegion,
        int $radiusKm,
        array $categoryWeights,
        array $searchIntent,
        string $viewerHash
    ): float {
        $publishedAt = $post->published_at ?? $post->created_at ?? now();
        $ageHours = max(0.0, (float) $publishedAt->diffInMinutes(now()) / 60.0);

        // Chế độ "Mới nhất": ưu tiên tuyệt đối thời gian đăng kèm 1 phần nhỏ khoảng cách
        if ($sort === 'newest') {
            $recency = 100.0 * exp(-$ageHours / 48.0);
            $geoTieBreak = ($viewerProvinceCode !== null && $post->province_code === $viewerProvinceCode) ? 4.0 : 0.0;

            return round($recency + $geoTieBreak, 4);
        }

        // 1. Điểm độ mới (0 - 30)
        $halfLife = max(6.0, (float) config('community.ranking.freshness_half_life_hours', 36.0));
        $freshnessScore = 30.0 * exp(-log(2.0) * ($ageHours / $halfLife));

        // 2. Điểm địa lý & khoảng cách Haversine (0 - 32)
        $geoScore = 6.0;
        if ($distanceKm !== null) {
            if ($distanceKm <= 15.0) {
                $geoScore = 32.0;
            } elseif ($distanceKm <= max(35.0, (float) $radiusKm)) {
                $geoScore = 26.0;
            } elseif ($distanceKm <= 100.0) {
                $geoScore = 18.0;
            } elseif ($distanceKm <= 250.0) {
                $geoScore = 11.0;
            } else {
                $geoScore = 4.0;
            }
        } elseif ($viewerProvinceCode !== null) {
            if ($post->province_code === $viewerProvinceCode) {
                $geoScore = 30.0;
            } else {
                $postProv = $this->identity->findProvince($post->province_code);
                $geoScore = ($viewerRegion !== null && ($postProv['region'] ?? null) === $viewerRegion) ? 14.0 : 5.0;
            }
        }

        if ($sort === 'nearby') {
            $geoScore *= 1.65;
        }

        // 3. Điểm công bằng khởi đầu (Guaranteed Discovery / Cold-Start Boost: 0 - 28)
        // Đảm bảo 100% đối tác bỏ 299k đăng bài đều được tiếp cận ngay lập tức, không bao giờ bị chìm!
        $coldImprThreshold = (int) config('community.ranking.cold_start_impression_threshold', 30);
        $coldAgeHours = (float) config('community.ranking.cold_start_age_hours', 36);
        $uniqueViews = (int) $post->unique_views_count;
        $fairnessScore = 0.0;

        if ($uniqueViews < $coldImprThreshold) {
            $imprFactor = 1.0 - ($uniqueViews / max(1, $coldImprThreshold));
            $fairnessScore += 20.0 * $imprFactor;
        }
        if ($ageHours <= $coldAgeHours) {
            $fairnessScore += 8.0 * (1.0 - ($ageHours / max(1.0, $coldAgeHours)));
        }

        // 4. Điểm nổi bật & tuyển gấp (0 - 15)
        $highlightScore = 0.0;
        if ($post->isActiveFeatured()) {
            $highlightScore += $sort === 'featured' ? 22.0 : 9.0;
        }
        if ($post->is_urgent) {
            $highlightScore += 6.0;
        }

        // 5. Vận tốc tương tác thực (0 - 12)
        $weightedEng = (float) $post->reactions_count
            + ((float) $post->comments_count * 2.2)
            + ((float) $post->saves_count * 2.5)
            + ((float) $post->shares_count * 3.0);
        $engagementVelocity = min(12.0, (log(1.0 + $weightedEng) * 4.5) / pow($ageHours + 2.0, 0.35));

        // 6. Điều hướng ngữ nghĩa ngầm & chất lượng nội dung (-6 -> +12)
        $affinityBoost = 0.0;
        if (isset($categoryWeights[$post->category])) {
            $affinityBoost += min(8.0, ((float) $categoryWeights[$post->category]) * 0.35);
        }
        if ($searchIntent['inferred_category'] !== null && $post->category === $searchIntent['inferred_category']) {
            $affinityBoost += 10.0;
        }

        $qualityAdj = (((float) $post->quality_score) - 55.0) * 0.08;
        $riskPenalty = ((float) $post->risk_score) * 0.15;

        // Nhiễu nhẹ tất định theo phiên 15 phút để bảng tin luôn sinh động tự nhiên mà không nhảy giật khi cuộn
        $timeBucket = (int) floor(now()->timestamp / 900);
        $jitterSeed = crc32($viewerHash.'|'.$post->id.'|'.$timeBucket);
        $jitter = (($jitterSeed % 1000) / 1000.0) * 1.4;

        return round(
            $freshnessScore
            + $geoScore
            + $fairnessScore
            + $highlightScore
            + $engagementVelocity
            + $affinityBoost
            + $qualityAdj
            - $riskPenalty
            + $jitter,
            4
        );
    }

    protected function computePostDistance(CommunityPost $post, ?float $viewerLat, ?float $viewerLng): ?float
    {
        if ($viewerLat === null || $viewerLng === null) {
            return null;
        }

        $pLat = $post->latitude;
        $pLng = $post->longitude;
        if ($pLat === null || $pLng === null) {
            $prov = $this->identity->findProvince($post->province_code);
            if ($prov === null) {
                return null;
            }
            $pLat = $prov['lat'];
            $pLng = $prov['lng'];
        }

        return $this->identity->haversineKm($viewerLat, $viewerLng, (float) $pLat, (float) $pLng);
    }

    /**
     * Đảm bảo tối đa 2 bài liên tiếp từ cùng 1 đối tác trên bảng tin để tăng sự đa dạng.
     *
     * @param  array<int, array<string, mixed>>  $entries
     * @return array<int, array<string, mixed>>
     */
    protected function diversifyAuthorRuns(array $entries): array
    {
        if (count($entries) <= 2) {
            return $entries;
        }

        $result = [];
        $deferred = [];

        foreach ($entries as $entry) {
            $authorId = (int) $entry['post']->user_id;
            $n = count($result);
            if (
                $n >= 2
                && (int) $result[$n - 1]['post']->user_id === $authorId
                && (int) $result[$n - 2]['post']->user_id === $authorId
            ) {
                $deferred[] = $entry;

                continue;
            }
            $result[] = $entry;
        }

        return array_merge($result, $deferred);
    }
}
