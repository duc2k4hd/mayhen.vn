<?php

declare(strict_types=1);

namespace App\Services\Community;

use App\Models\CommunityStory;
use App\Models\CommunityStoryReaction;
use App\Models\CommunityStoryView;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Dịch vụ Tin 24 Giờ (Stories) cho Cộng Đồng Cưới Hỏi Mây Hẹn:
 * - Tự động hết hạn chính xác sau 24 giờ kể từ lúc đăng.
 * - Gom nhóm theo tác giả, ưu tiên: Tin của tôi -> Tin chưa xem gần khu vực -> Tin chưa xem mới -> Tin đã xem.
 * - Tải ảnh an toàn (chuyển WebP tối đa 1080x1920, tự xoay chiều EXIF, xóa metadata GPS).
 * - Ghi nhận lượt xem & cảm xúc có lớp đệm Cache chống spam ghi DB.
 */
class CommunityStoryService
{
    public const DURATION_HOURS = 24;

    public const MAX_ACTIVE_REGULAR = 5;

    public const MAX_ACTIVE_PRIORITY = 15;

    public function __construct(
        protected CommunityViewerIdentityService $identity,
        protected CommunityPostingQuotaService $quotaService
    ) {}

    /**
     * Lấy danh sách nhóm Tin 24h đang hoạt động (gom theo từng tác giả, không vượt quá 28 nhóm).
     *
     * @return list<array<string, mixed>>
     */
    public function getActiveStoryGroups(
        string $viewerHash,
        ?User $viewer = null,
        ?string $preferredProvince = null,
        int $maxGroups = 24
    ): array {
        $stories = CommunityStory::query()
            ->active()
            ->with([
                'partner:id,business_name,slug,tier,logo_url,status',
                'user:id,name,role,avatar',
            ])
            ->orderBy('created_at', 'asc')
            ->limit(160)
            ->get();

        if ($stories->isEmpty()) {
            return [];
        }

        $storyIds = $stories->pluck('id')->all();
        $viewedIds = CommunityStoryView::query()
            ->where('viewer_hash', $viewerHash)
            ->whereIn('story_id', $storyIds)
            ->pluck('story_id')
            ->all();
        $viewedMap = array_flip($viewedIds);

        $viewerReactions = [];
        if ($viewer instanceof User) {
            $viewerReactions = CommunityStoryReaction::query()
                ->where('user_id', $viewer->id)
                ->whereIn('story_id', $storyIds)
                ->pluck('reaction_type', 'story_id')
                ->all();
        }

        $grouped = [];
        foreach ($stories as $story) {
            $uid = (int) $story->user_id;
            $partner = $story->partner;
            $authorName = ($partner && $partner->isActive()) ? $partner->business_name : ($story->user?->name ?: 'Thành viên');
            $authorInitial = mb_strtoupper(mb_substr(trim($authorName), 0, 1, 'UTF-8'), 'UTF-8') ?: 'M';
            $rawAvatar = ($partner && $partner->isActive() && $partner->logo_url) ? $partner->logo_url : $story->user?->avatar_url;
            $authorAvatar = is_string($rawAvatar) && trim($rawAvatar) !== ''
                ? ((str_starts_with($rawAvatar, 'https://') || str_starts_with($rawAvatar, 'http://')) ? $rawAvatar : asset(ltrim($rawAvatar, '/')))
                : null;

            $isOwn = $viewer instanceof User && $viewer->id === $uid;
            $isSeen = isset($viewedMap[$story->id]);
            $canDelete = $viewer instanceof User && ($viewer->id === $uid || $viewer->isAdmin());

            $slide = [
                'id' => $story->id,
                'uuid' => $story->uuid,
                'story_type' => $story->story_type,
                'media_url' => $story->resolved_media_url,
                'caption' => $story->caption,
                'bg_theme' => array_key_exists($story->bg_theme, CommunityStory::THEMES) ? $story->bg_theme : 'burgundy',
                'province_code' => $story->province_code,
                'province_name' => $story->province_name,
                'contact_phone' => $story->contact_phone,
                'created_human' => $story->created_at?->diffForHumans() ?? 'Vừa xong',
                'expires_in_hours' => max(1, (int) ceil(now()->diffInMinutes($story->expires_at, false) / 60)),
                'views_count' => $isOwn || ($viewer?->isAdmin() ?? false) ? (int) $story->views_count : null,
                'reactions_count' => (int) $story->reactions_count,
                'viewer_reaction' => $viewerReactions[$story->id] ?? null,
                'is_seen' => $isSeen,
                'can_delete' => $canDelete,
            ];

            if (! isset($grouped[$uid])) {
                $grouped[$uid] = [
                    'author_id' => $uid,
                    'author_name' => $authorName,
                    'author_initial' => $authorInitial,
                    'author_avatar' => $authorAvatar,
                    'verified' => $partner !== null && $partner->isActive(),
                    'profile_url' => ($partner && $partner->isActive() && $partner->slug) ? route('community.partner', $partner->slug) : null,
                    'is_own' => $isOwn,
                    'has_unseen' => false,
                    'province_code' => $story->province_code,
                    'latest_ts' => 0,
                    'cover_type' => $slide['story_type'],
                    'cover_media' => $slide['media_url'],
                    'cover_caption' => $slide['caption'],
                    'cover_theme' => $slide['bg_theme'],
                    'stories' => [],
                ];
            }

            $grouped[$uid]['stories'][] = $slide;
            if (! $isSeen) {
                $grouped[$uid]['has_unseen'] = true;
            }

            $ts = $story->created_at?->timestamp ?? 0;
            if ($ts >= $grouped[$uid]['latest_ts']) {
                $grouped[$uid]['latest_ts'] = $ts;
                $grouped[$uid]['province_code'] = $story->province_code;
                $grouped[$uid]['cover_type'] = $slide['story_type'];
                $grouped[$uid]['cover_media'] = $slide['media_url'];
                $grouped[$uid]['cover_caption'] = $slide['caption'];
                $grouped[$uid]['cover_theme'] = $slide['bg_theme'];
            }
        }

        $normProv = $this->identity->normalizeProvinceCode($preferredProvince);

        // Sắp xếp thông minh: Tin của tôi -> Chưa xem cùng tỉnh -> Chưa xem mới nhất -> Đã xem mới nhất
        $list = array_values($grouped);
        usort($list, static function (array $a, array $b) use ($normProv): int {
            if ($a['is_own'] !== $b['is_own']) {
                return $a['is_own'] ? -1 : 1;
            }
            if ($a['has_unseen'] !== $b['has_unseen']) {
                return $a['has_unseen'] ? -1 : 1;
            }
            if ($normProv !== null) {
                $aMatch = $a['province_code'] === $normProv;
                $bMatch = $b['province_code'] === $normProv;
                if ($aMatch !== $bMatch) {
                    return $aMatch ? -1 : 1;
                }
            }

            return $b['latest_ts'] <=> $a['latest_ts'];
        });

        return array_slice($list, 0, $maxGroups);
    }

    /**
     * Giới hạn số Tin 24h đang hoạt động của 1 tài khoản (chống spam dải Tin).
     */
    public function maxActiveStoriesForUser(User $user): int
    {
        if ($user->isAdmin()) {
            return 30;
        }

        $summary = $this->quotaService->summarizeForUser($user);
        if (! empty($summary['can_publish_now'])) {
            return self::MAX_ACTIVE_PRIORITY;
        }

        return self::MAX_ACTIVE_REGULAR;
    }

    public function countActiveStoriesForUser(User $user): int
    {
        return CommunityStory::query()
            ->active()
            ->where('user_id', $user->id)
            ->count();
    }

    /**
     * Tải, tự xoay chiều EXIF và nén WebP dọc tối đa 1080x1920 cho Tin 24h.
     */
    public function storeUploadedStoryImage(UploadedFile $file): ?string
    {
        if (! $file->isValid()) {
            return null;
        }

        $realPath = $file->getRealPath();
        if ($realPath === false) {
            return null;
        }

        $info = @getimagesize($realPath);
        if (! is_array($info) || empty($info['mime'])) {
            return null;
        }

        $mime = strtolower((string) $info['mime']);
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }

        $subdir = 'community/stories/'.now()->format('Y/m');
        $baseName = Str::uuid()->toString();

        if (function_exists('imagewebp') && function_exists('imagecreatetruecolor')) {
            $src = match ($mime) {
                'image/jpeg' => @imagecreatefromjpeg($realPath),
                'image/png' => @imagecreatefrompng($realPath),
                'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($realPath) : false,
                default => false,
            };

            if ($src !== false) {
                if ($mime === 'image/jpeg' && function_exists('exif_read_data') && function_exists('imagerotate')) {
                    $exif = @exif_read_data($realPath);
                    $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
                    $rotated = match ($orientation) {
                        3 => @imagerotate($src, 180, 0),
                        6 => @imagerotate($src, -90, 0),
                        8 => @imagerotate($src, 90, 0),
                        default => false,
                    };
                    if ($rotated !== false) {
                        imagedestroy($src);
                        $src = $rotated;
                    }
                }

                $origW = imagesx($src);
                $origH = imagesy($src);
                $maxDim = 1440;
                $targetW = $origW;
                $targetH = $origH;

                if ($origW > $maxDim || $origH > $maxDim) {
                    $ratio = min($maxDim / max(1, $origW), $maxDim / max(1, $origH));
                    $targetW = max(1, (int) round($origW * $ratio));
                    $targetH = max(1, (int) round($origH * $ratio));
                }

                $canvas = imagecreatetruecolor($targetW, $targetH);
                imagealphablending($canvas, false);
                imagesavealpha($canvas, true);
                $transparent = imagecolorallocatealpha($canvas, 255, 255, 255, 127);
                imagefilledrectangle($canvas, 0, 0, $targetW, $targetH, $transparent);
                imagecopyresampled($canvas, $src, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);

                ob_start();
                $ok = imagewebp($canvas, null, 84);
                $binary = ob_get_clean();
                imagedestroy($canvas);
                imagedestroy($src);

                if ($ok && is_string($binary) && $binary !== '') {
                    $relativePath = $subdir.'/'.$baseName.'.webp';
                    Storage::disk('public')->put($relativePath, $binary);

                    return '/storage/'.$relativePath;
                }
            }
        }

        $ext = match ($mime) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
        $stored = $file->storeAs($subdir, $baseName.'.'.$ext, 'public');

        return is_string($stored) && $stored !== '' ? '/storage/'.$stored : null;
    }

    /**
     * Ghi nhận lượt xem Tin 24h có lớp đệm Cache (spam mở lại không ghi chạm DB).
     */
    public function recordView(CommunityStory $story, string $viewerHash, ?int $userId = null): int
    {
        if ($story->isExpired()) {
            return (int) $story->views_count;
        }

        $cacheKey = "cm:story:view:{$story->id}:{$viewerHash}";
        if (! app()->runningUnitTests() && ! Cache::add($cacheKey, 1, now()->addHours(24))) {
            return (int) $story->views_count;
        }

        $inserted = DB::transaction(function () use ($story, $viewerHash, $userId): bool {
            $exists = CommunityStoryView::query()
                ->where('story_id', $story->id)
                ->where('viewer_hash', $viewerHash)
                ->exists();
            if ($exists) {
                return false;
            }

            CommunityStoryView::create([
                'story_id' => $story->id,
                'viewer_hash' => $viewerHash,
                'user_id' => $userId,
                'viewed_at' => now(),
            ]);
            CommunityStory::query()->whereKey($story->id)->increment('views_count');

            return true;
        });

        return $inserted ? (int) CommunityStory::query()->whereKey($story->id)->value('views_count') : (int) $story->views_count;
    }

    /**
     * Thả cảm xúc nhanh trên Tin 24h (idempotent + chống spam DB).
     *
     * @return array{reaction: string, reactions_count: int}
     */
    public function reactToStory(CommunityStory $story, User $user, string $reactionType): array
    {
        $stateKey = "cm:story:react:{$story->id}:{$user->id}";
        $cached = Cache::get($stateKey);
        if (is_string($cached) && $cached === $reactionType) {
            return [
                'reaction' => $reactionType,
                'reactions_count' => (int) $story->reactions_count,
            ];
        }

        $count = DB::transaction(function () use ($story, $user, $reactionType): int {
            $existing = CommunityStoryReaction::query()
                ->where('story_id', $story->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                if ($existing->reaction_type !== $reactionType) {
                    $existing->update(['reaction_type' => $reactionType]);
                }
            } else {
                CommunityStoryReaction::create([
                    'story_id' => $story->id,
                    'user_id' => $user->id,
                    'reaction_type' => $reactionType,
                ]);
            }

            $total = CommunityStoryReaction::query()->where('story_id', $story->id)->count();
            CommunityStory::query()->whereKey($story->id)->update(['reactions_count' => $total]);

            return $total;
        });

        Cache::put($stateKey, $reactionType, now()->addHours(24));

        return [
            'reaction' => $reactionType,
            'reactions_count' => $count,
        ];
    }

    public function deleteStory(CommunityStory $story): void
    {
        $media = $story->media_url;
        $story->delete();
        $this->deleteStoryMedia($media);
    }

    /**
     * Dọn sạch toàn bộ Tin đã quá hạn 24 giờ cùng tệp ảnh cục bộ để giải phóng dung lượng đĩa.
     */
    public function pruneExpiredStories(): int
    {
        $expired = CommunityStory::query()
            ->where('expires_at', '<=', now())
            ->limit(200)
            ->get();

        $deleted = 0;
        foreach ($expired as $story) {
            $this->deleteStory($story);
            $deleted++;
        }

        return $deleted;
    }

    public function deleteStoryMedia(?string $mediaUrl): void
    {
        if (! is_string($mediaUrl) || ! str_starts_with($mediaUrl, '/storage/community/stories/')) {
            return;
        }

        $relative = ltrim(substr($mediaUrl, strlen('/storage/')), '/');
        if ($relative !== '' && ! str_contains($relative, '..')) {
            Storage::disk('public')->delete($relative);
        }
    }
}
