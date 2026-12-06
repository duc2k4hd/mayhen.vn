<?php

declare(strict_types=1);

namespace App\Services\Reels;

use App\Models\CommunityReel;
use App\Models\CommunityReelLike;
use App\Models\CommunityReelSave;
use App\Models\CommunityReelView;
use App\Models\User;
use App\Services\Community\CommunityViewerIdentityService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Thuật toán xếp hạng bảng tin /reels & lá chắn chống spam tương tác (Cache-first, bảo vệ DB).
 */
class ReelFeedService
{
    public function __construct(
        protected CommunityViewerIdentityService $identity
    ) {}

    /**
     * @param  array{
     *     media_type?: ?string,
     *     category?: ?string,
     *     province?: ?string,
     *     q?: ?string,
     *     exclude_ids?: list<int>,
     *     start_slug?: ?string,
     *     limit?: int
     * }  $options
     * @return array{reels: list<array<string, mixed>>, has_more: bool, total_matching: int}
     */
    public function buildFeed(string $viewerHash, ?User $viewer, array $options = []): array
    {
        $limit = max(1, min(20, (int) ($options['limit'] ?? config('reels.feed_per_page', 10))));
        $mediaType = isset($options['media_type']) && in_array($options['media_type'], ['video', 'photo'], true) ? $options['media_type'] : null;
        $category = isset($options['category']) && array_key_exists($options['category'], config('reels.categories', [])) ? $options['category'] : null;
        $rawProv = isset($options['province']) && is_string($options['province']) ? trim($options['province']) : '';
        $province = $rawProv !== '' ? ($this->identity->normalizeProvinceCode($rawProv) ?? null) : null;
        $search = isset($options['q']) && is_string($options['q']) ? trim($options['q']) : '';
        $excludeIds = array_values(array_unique(array_filter(array_map('intval', $options['exclude_ids'] ?? []), static fn (int $id): bool => $id > 0)));
        $startSlug = isset($options['start_slug']) && is_string($options['start_slug']) ? trim($options['start_slug']) : '';

        $preferredProvince = $province
            ?: ($viewer instanceof User && ! empty($viewer->community_province_code) ? $this->identity->normalizeProvinceCode($viewer->community_province_code) : null);

        $pinnedReel = null;
        if ($startSlug !== '') {
            $pinnedReel = CommunityReel::query()
                ->published()
                ->with(['partner:id,business_name,slug,tier,logo_url,status', 'user:id,name,role,avatar'])
                ->where('slug', $startSlug)
                ->first();
            if ($pinnedReel !== null) {
                $excludeIds[] = (int) $pinnedReel->id;
            }
        }

        $query = CommunityReel::query()
            ->published()
            ->with(['partner:id,business_name,slug,tier,logo_url,status', 'user:id,name,role,avatar']);

        if ($mediaType !== null) {
            $query->where('media_type', $mediaType);
        }
        if ($category !== null) {
            $query->where('category', $category);
        }
        if ($province !== null) {
            $query->where('province_code', $province);
        }
        if ($search !== '') {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $search).'%';
            $query->where(function ($sub) use ($like): void {
                $sub->where('title', 'like', $like)
                    ->orWhere('caption', 'like', $like)
                    ->orWhere('province_name', 'like', $like);
            });
        }
        if ($excludeIds !== []) {
            $query->whereNotIn('id', $excludeIds);
        }

        $totalMatching = (clone $query)->count() + ($pinnedReel !== null ? 1 : 0);
        $candidates = $query->orderByDesc('published_at')->limit(120)->get();

        $viewedIds = $candidates->isNotEmpty()
            ? CommunityReelView::query()
                ->where('viewer_hash', $viewerHash)
                ->whereIn('reel_id', $candidates->pluck('id')->all())
                ->pluck('reel_id')
                ->all()
            : [];
        $viewedMap = array_flip($viewedIds);

        // Chấm điểm: chưa xem (+25) + mới đăng (0-35) + gần khu vực (+18) + nổi bật (+10) + tương tác (0-12)
        $scored = [];
        foreach ($candidates as $reel) {
            $ageHours = max(0.0, (float) ($reel->published_at?->diffInMinutes(now()) ?? 0) / 60.0);
            $freshness = 35.0 * exp(-$ageHours / 48.0);
            $unseenBoost = isset($viewedMap[$reel->id]) ? 0.0 : 25.0;
            $geoBoost = ($preferredProvince !== null && $reel->province_code === $preferredProvince) ? 18.0 : 0.0;
            $featuredBoost = $reel->is_featured ? 10.0 : 0.0;
            $eng = min(12.0, log(1.0 + $reel->likes_count + ($reel->comments_count * 2) + ($reel->saves_count * 2.5)) * 3.8);

            $scored[] = [
                'reel' => $reel,
                'score' => $freshness + $unseenBoost + $geoBoost + $featuredBoost + $eng,
            ];
        }

        usort($scored, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        $needed = $pinnedReel !== null ? max(0, $limit - 1) : $limit;
        $picked = array_map(static fn (array $e): CommunityReel => $e['reel'], array_slice($scored, 0, $needed));
        if ($pinnedReel !== null) {
            array_unshift($picked, $pinnedReel);
        }

        $pickedIds = array_map(static fn (CommunityReel $r): int => (int) $r->id, $picked);
        $likedIds = ($viewer instanceof User && $pickedIds !== [])
            ? CommunityReelLike::query()->where('user_id', $viewer->id)->whereIn('reel_id', $pickedIds)->pluck('reel_id')->all()
            : [];
        $savedIds = ($viewer instanceof User && $pickedIds !== [])
            ? CommunityReelSave::query()->where('user_id', $viewer->id)->whereIn('reel_id', $pickedIds)->pluck('reel_id')->all()
            : [];

        $cards = array_map(
            fn (CommunityReel $r): array => $this->presentReelCard(
                $r,
                $viewer,
                in_array($r->id, $likedIds, true),
                in_array($r->id, $savedIds, true)
            ),
            $picked
        );

        return [
            'reels' => $cards,
            'has_more' => count($scored) > $needed,
            'total_matching' => $totalMatching,
        ];
    }

    /**
     * Allowlist serializer cho 1 Reel — an toàn tuyệt đối, không lộ thông tin nội bộ.
     *
     * @return array<string, mixed>
     */
    public function presentReelCard(
        CommunityReel $reel,
        ?User $viewer = null,
        bool $isLiked = false,
        bool $isSaved = false
    ): array {
        $partner = $reel->partner;
        $authorName = ($partner && $partner->isActive()) ? $partner->business_name : ($reel->user?->name ?: 'Thành viên Mây Hẹn');
        $authorInitial = mb_strtoupper(mb_substr(trim($authorName), 0, 1, 'UTF-8'), 'UTF-8') ?: 'M';
        $rawAvatar = ($partner && $partner->isActive() && $partner->logo_url) ? $partner->logo_url : $reel->user?->avatar_url;
        $authorAvatar = is_string($rawAvatar) && trim($rawAvatar) !== ''
            ? ((str_starts_with($rawAvatar, 'https://') || str_starts_with($rawAvatar, 'http://')) ? $rawAvatar : asset(ltrim($rawAvatar, '/')))
            : null;

        $photos = is_array($reel->photos_json)
            ? array_values(array_map(
                static fn (string $u): string => (str_starts_with($u, 'https://') || str_starts_with($u, 'http://')) ? $u : asset(ltrim($u, '/')),
                array_filter($reel->photos_json, static fn ($p): bool => is_string($p) && $p !== '')
            ))
            : [];

        $videoUrl = is_string($reel->video_url) && $reel->video_url !== ''
            ? ((str_starts_with($reel->video_url, 'https://') || str_starts_with($reel->video_url, 'http://')) ? $reel->video_url : asset(ltrim($reel->video_url, '/')))
            : null;
        $posterUrl = is_string($reel->poster_url) && $reel->poster_url !== ''
            ? ((str_starts_with($reel->poster_url, 'https://') || str_starts_with($reel->poster_url, 'http://')) ? $reel->poster_url : asset(ltrim($reel->poster_url, '/')))
            : ($photos[0] ?? null);

        return [
            'id' => $reel->id,
            'uuid' => $reel->uuid,
            'slug' => $reel->slug,
            'url' => route('reels.show', $reel->slug),
            'media_type' => $reel->media_type,
            'category' => $reel->category,
            'category_label' => $reel->category_label,
            'category_short' => $reel->category_short_label,
            'title' => $reel->title,
            'caption' => $reel->caption,
            'video_url' => $videoUrl,
            'poster_url' => $posterUrl,
            'duration_seconds' => $reel->duration_seconds,
            'duration_label' => $reel->formatted_duration,
            'photos' => $photos,
            'province_code' => $reel->province_code,
            'province_name' => $reel->province_name,
            'published_human' => $reel->published_at?->diffForHumans() ?? 'Vừa đăng',
            'author' => [
                'name' => $authorName,
                'initial' => $authorInitial,
                'avatar' => $authorAvatar,
                'verified' => $partner !== null && $partner->isActive(),
                'profile_url' => ($partner && $partner->isActive() && $partner->slug) ? route('community.partner', $partner->slug) : null,
            ],
            'stats' => [
                'views' => (int) $reel->views_count,
                'likes' => (int) $reel->likes_count,
                'comments' => (int) $reel->comments_count,
                'saves' => (int) $reel->saves_count,
                'shares' => (int) $reel->shares_count,
            ],
            'viewer' => [
                'liked' => $isLiked,
                'saved' => $isSaved,
                'can_delete' => $viewer instanceof User && ($viewer->id === $reel->user_id || $viewer->isAdmin()),
            ],
        ];
    }

    /**
     * Đồng bộ Thích idempotent (Cache-first 0-DB-write khi spam).
     *
     * @return array{ok: bool, liked: bool, likes_count: int, message?: string}
     */
    public function syncLike(CommunityReel $reel, User $user, ?bool $desiredLiked = null): array
    {
        $stateKey = "cm:reel:like:{$reel->id}:{$user->id}";
        $countKey = "cm:reel:like:cnt:{$reel->id}";
        $cdKey = "cm:reel:like:cd:{$reel->id}:{$user->id}";

        $cached = Cache::get($stateKey);
        if ($desiredLiked === null) {
            $cur = $cached !== null
                ? (bool) $cached
                : CommunityReelLike::query()->where('reel_id', $reel->id)->where('user_id', $user->id)->exists();
            $desiredLiked = ! $cur;
        }

        if ($cached !== null && (bool) $cached === $desiredLiked) {
            $cnt = Cache::get($countKey);

            return [
                'ok' => true,
                'liked' => $desiredLiked,
                'likes_count' => is_int($cnt) ? $cnt : (int) $reel->likes_count,
            ];
        }

        if (! app()->runningUnitTests() && Cache::has($cdKey)) {
            $cnt = Cache::get($countKey);

            return [
                'ok' => true,
                'liked' => (bool) ($cached ?? false),
                'likes_count' => is_int($cnt) ? $cnt : (int) $reel->likes_count,
            ];
        }

        $count = DB::transaction(function () use ($reel, $user, $desiredLiked): int {
            $existing = CommunityReelLike::query()
                ->where('reel_id', $reel->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($desiredLiked && $existing === null) {
                CommunityReelLike::create(['reel_id' => $reel->id, 'user_id' => $user->id]);
            } elseif (! $desiredLiked && $existing !== null) {
                $existing->delete();
            }

            $total = CommunityReelLike::query()->where('reel_id', $reel->id)->count();
            CommunityReel::query()->whereKey($reel->id)->update(['likes_count' => $total]);

            return $total;
        });

        Cache::put($stateKey, $desiredLiked ? 1 : 0, now()->addMinutes(15));
        Cache::put($countKey, $count, now()->addMinutes(15));
        if (! app()->runningUnitTests()) {
            Cache::put($cdKey, 1, now()->addMilliseconds(1500));
        }

        return [
            'ok' => true,
            'liked' => $desiredLiked,
            'likes_count' => $count,
        ];
    }

    /**
     * Đồng bộ Lưu idempotent (Cache-first 0-DB-write khi spam).
     *
     * @return array{ok: bool, saved: bool, saves_count: int}
     */
    public function syncSave(CommunityReel $reel, User $user, ?bool $desiredSaved = null): array
    {
        $stateKey = "cm:reel:save:{$reel->id}:{$user->id}";
        $countKey = "cm:reel:save:cnt:{$reel->id}";

        $cached = Cache::get($stateKey);
        if ($desiredSaved === null) {
            $cur = $cached !== null
                ? (bool) $cached
                : CommunityReelSave::query()->where('reel_id', $reel->id)->where('user_id', $user->id)->exists();
            $desiredSaved = ! $cur;
        }

        if ($cached !== null && (bool) $cached === $desiredSaved) {
            $cnt = Cache::get($countKey);

            return [
                'ok' => true,
                'saved' => $desiredSaved,
                'saves_count' => is_int($cnt) ? $cnt : (int) $reel->saves_count,
            ];
        }

        $count = DB::transaction(function () use ($reel, $user, $desiredSaved): int {
            $existing = CommunityReelSave::query()
                ->where('reel_id', $reel->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($desiredSaved && $existing === null) {
                CommunityReelSave::create(['reel_id' => $reel->id, 'user_id' => $user->id]);
            } elseif (! $desiredSaved && $existing !== null) {
                $existing->delete();
            }

            $total = CommunityReelSave::query()->where('reel_id', $reel->id)->count();
            CommunityReel::query()->whereKey($reel->id)->update(['saves_count' => $total]);

            return $total;
        });

        Cache::put($stateKey, $desiredSaved ? 1 : 0, now()->addMinutes(15));
        Cache::put($countKey, $count, now()->addMinutes(15));

        return [
            'ok' => true,
            'saved' => $desiredSaved,
            'saves_count' => $count,
        ];
    }

    public function recordView(CommunityReel $reel, string $viewerHash, ?int $userId = null): int
    {
        $cacheKey = "cm:reel:view:{$reel->id}:{$viewerHash}";
        if (! app()->runningUnitTests() && ! Cache::add($cacheKey, 1, now()->addMinutes(30))) {
            return (int) $reel->views_count;
        }

        $inserted = DB::transaction(function () use ($reel, $viewerHash, $userId): bool {
            $exists = CommunityReelView::query()
                ->where('reel_id', $reel->id)
                ->where('viewer_hash', $viewerHash)
                ->exists();
            if ($exists) {
                return false;
            }

            CommunityReelView::create([
                'reel_id' => $reel->id,
                'viewer_hash' => $viewerHash,
                'user_id' => $userId,
                'viewed_at' => now(),
            ]);
            CommunityReel::query()->whereKey($reel->id)->increment('views_count');

            return true;
        });

        return $inserted ? (int) CommunityReel::query()->whereKey($reel->id)->value('views_count') : (int) $reel->views_count;
    }

    public function recordShare(CommunityReel $reel, string $viewerHash): int
    {
        $key = "cm:reel:share:{$reel->id}:{$viewerHash}";
        if (! Cache::add($key, 1, now()->addMinutes(15))) {
            return (int) $reel->shares_count;
        }

        CommunityReel::query()->whereKey($reel->id)->increment('shares_count');

        return (int) CommunityReel::query()->whereKey($reel->id)->value('shares_count');
    }

    public function checkCommentFlood(int $userId, int $reelId, string $body): ?string
    {
        $hash = sha1(mb_strtolower(trim($body), 'UTF-8'));
        $dupKey = "cm:reel:cmt:dup:{$reelId}:{$userId}:{$hash}";
        if (Cache::has($dupKey)) {
            return 'Bạn vừa gửi bình luận giống hệt trước đó. Vui lòng chờ một lát.';
        }

        $burstKey = "cm:reel:cmt:burst:{$userId}";
        if (! app()->runningUnitTests() && Cache::has($burstKey)) {
            return 'Bạn đang bình luận hơi nhanh. Vui lòng chậm lại vài giây.';
        }

        Cache::put($dupKey, 1, now()->addSeconds(60));
        if (! app()->runningUnitTests()) {
            Cache::put($burstKey, 1, now()->addSeconds(3));
        }

        return null;
    }
}
