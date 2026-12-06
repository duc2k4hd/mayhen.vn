<?php

declare(strict_types=1);

namespace App\Services\Community;

use App\Models\CommunityPost;
use App\Models\CommunityPostReaction;
use App\Models\CommunityPostSave;
use App\Models\CommunityPostShare;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Lá chắn chống spam tương tác & bảo vệ Database khỏi DDoS tầng ứng dụng:
 * - Nhận trạng thái đích tường minh (`desired_reaction`, `desired_saved`) từ client sau debounce 2 giây.
 * - Kể cả khi bot/hacker bỏ qua JS gọi thẳng API hàng trăm lần/giây:
 *   + Khớp trạng thái đã lưu trong Cache -> trả kết quả ngay từ RAM (0 DB write).
 *   + Vượt ngưỡng cooldown ghi/bài (1.5s) hoặc vượt trần ghi DB/phút -> chặn ngay tại tầng Cache (0 DB lock/transaction).
 *   + Chống spam Share, Impression và Comment lặp hoàn toàn bằng Cache trước khi chạm DB.
 */
class CommunityInteractionShieldService
{
    private const CACHE_NONE = '__NONE__';

    /**
     * Đồng bộ cảm xúc idempotent (chỉ ghi DB khi trạng thái thực sự đổi và vượt qua lớp chặn spam).
     *
     * @return array{ok: bool, throttled: bool, db_written: bool, reaction: ?string, reactions_count: int, message?: string}
     */
    public function syncReaction(
        CommunityPost $post,
        User $user,
        ?string $desiredReaction,
        bool $hasExplicitDesired = true,
        ?string $legacyToggleType = null
    ): array {
        $stateKey = "cm:react:state:{$post->id}:{$user->id}";
        $countKey = "cm:react:cnt:{$post->id}";
        $cdKey = "cm:react:cd:{$post->id}:{$user->id}";

        $cachedState = Cache::get($stateKey);
        if (! $hasExplicitDesired) {
            // Tương thích ngược nếu caller gửi kiểu toggle cũ
            $current = $cachedState !== null
                ? ($cachedState === self::CACHE_NONE ? null : (string) $cachedState)
                : CommunityPostReaction::query()->where('post_id', $post->id)->where('user_id', $user->id)->value('reaction_type');
            $desiredReaction = ($current === $legacyToggleType) ? null : $legacyToggleType;
        }

        // 1. Short-circuit 0 DB write nếu trạng thái cuối trùng khớp với trạng thái đã đồng bộ
        if ($cachedState !== null) {
            $known = $cachedState === self::CACHE_NONE ? null : (string) $cachedState;
            if ($known === $desiredReaction) {
                $cnt = Cache::get($countKey);

                return [
                    'ok' => true,
                    'throttled' => false,
                    'db_written' => false,
                    'reaction' => $known,
                    'reactions_count' => is_int($cnt) ? $cnt : (int) $post->reactions_count,
                ];
            }
        }

        // 2. Bảo vệ DB trước bot spam gọi thẳng endpoint bỏ qua debounce 2s của trình duyệt
        if (! app()->runningUnitTests() && Cache::has($cdKey)) {
            $known = $cachedState === self::CACHE_NONE ? null : (is_string($cachedState) ? $cachedState : null);
            $cnt = Cache::get($countKey);

            return [
                'ok' => true,
                'throttled' => true,
                'db_written' => false,
                'reaction' => $known,
                'reactions_count' => is_int($cnt) ? $cnt : (int) $post->reactions_count,
                'message' => 'Thao tác quá nhanh, hệ thống sẽ đồng bộ khi bạn dừng lại.',
            ];
        }

        if (! $this->consumeUserWriteBudget($user->id)) {
            $cnt = Cache::get($countKey);

            return [
                'ok' => false,
                'throttled' => true,
                'db_written' => false,
                'reaction' => $cachedState === self::CACHE_NONE ? null : (is_string($cachedState) ? $cachedState : null),
                'reactions_count' => is_int($cnt) ? $cnt : (int) $post->reactions_count,
                'message' => 'Bạn đang thao tác quá nhanh. Vui lòng chậm lại vài giây.',
            ];
        }

        // 3. Ghi DB nguyên tử 1 lần duy nhất
        $result = DB::transaction(function () use ($post, $user, $desiredReaction): array {
            $existing = CommunityPostReaction::query()
                ->where('post_id', $post->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            $changed = false;
            if ($desiredReaction === null) {
                if ($existing !== null) {
                    $existing->delete();
                    $changed = true;
                }
            } elseif ($existing !== null) {
                if ($existing->reaction_type !== $desiredReaction) {
                    $existing->update(['reaction_type' => $desiredReaction]);
                    $changed = true;
                }
            } else {
                CommunityPostReaction::create([
                    'post_id' => $post->id,
                    'user_id' => $user->id,
                    'reaction_type' => $desiredReaction,
                ]);
                $changed = true;
            }

            $count = $changed
                ? CommunityPostReaction::query()->where('post_id', $post->id)->count()
                : (int) $post->reactions_count;

            if ($changed) {
                CommunityPost::query()->whereKey($post->id)->update(['reactions_count' => $count]);
            }

            return [
                'changed' => $changed,
                'reaction' => $desiredReaction,
                'reactions_count' => $count,
            ];
        });

        Cache::put($stateKey, $result['reaction'] ?? self::CACHE_NONE, now()->addMinutes(10));
        Cache::put($countKey, $result['reactions_count'], now()->addMinutes(10));
        $cooldownSec = (float) config('community.interaction_shield.server_write_cooldown_sec', 1.5);
        if ($cooldownSec > 0 && ! app()->runningUnitTests()) {
            Cache::put($cdKey, 1, now()->addMilliseconds((int) round($cooldownSec * 1000)));
        }

        return [
            'ok' => true,
            'throttled' => false,
            'db_written' => $result['changed'],
            'reaction' => $result['reaction'],
            'reactions_count' => $result['reactions_count'],
        ];
    }

    /**
     * Đồng bộ Lưu / Bỏ lưu idempotent với lớp đệm Cache 0-DB-write khi spam.
     *
     * @return array{ok: bool, throttled: bool, db_written: bool, saved: bool, saves_count: int, message?: string}
     */
    public function syncSave(
        CommunityPost $post,
        User $user,
        ?bool $desiredSaved = null
    ): array {
        $stateKey = "cm:save:state:{$post->id}:{$user->id}";
        $countKey = "cm:save:cnt:{$post->id}";
        $cdKey = "cm:save:cd:{$post->id}:{$user->id}";

        $cachedState = Cache::get($stateKey);
        if ($desiredSaved === null) {
            $current = $cachedState !== null
                ? (bool) $cachedState
                : CommunityPostSave::query()->where('post_id', $post->id)->where('user_id', $user->id)->exists();
            $desiredSaved = ! $current;
        }

        if ($cachedState !== null && (bool) $cachedState === $desiredSaved) {
            $cnt = Cache::get($countKey);

            return [
                'ok' => true,
                'throttled' => false,
                'db_written' => false,
                'saved' => $desiredSaved,
                'saves_count' => is_int($cnt) ? $cnt : (int) $post->saves_count,
            ];
        }

        if (! app()->runningUnitTests() && Cache::has($cdKey)) {
            $cnt = Cache::get($countKey);

            return [
                'ok' => true,
                'throttled' => true,
                'db_written' => false,
                'saved' => (bool) ($cachedState ?? false),
                'saves_count' => is_int($cnt) ? $cnt : (int) $post->saves_count,
            ];
        }

        if (! $this->consumeUserWriteBudget($user->id)) {
            $cnt = Cache::get($countKey);

            return [
                'ok' => false,
                'throttled' => true,
                'db_written' => false,
                'saved' => (bool) ($cachedState ?? false),
                'saves_count' => is_int($cnt) ? $cnt : (int) $post->saves_count,
                'message' => 'Bạn đang thao tác quá nhanh. Vui lòng thử lại sau vài giây.',
            ];
        }

        $result = DB::transaction(function () use ($post, $user, $desiredSaved): array {
            $existing = CommunityPostSave::query()
                ->where('post_id', $post->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            $changed = false;
            if ($desiredSaved && $existing === null) {
                CommunityPostSave::create(['post_id' => $post->id, 'user_id' => $user->id]);
                $changed = true;
            } elseif (! $desiredSaved && $existing !== null) {
                $existing->delete();
                $changed = true;
            }

            $count = $changed
                ? CommunityPostSave::query()->where('post_id', $post->id)->count()
                : (int) $post->saves_count;

            if ($changed) {
                CommunityPost::query()->whereKey($post->id)->update(['saves_count' => $count]);
            }

            return [
                'changed' => $changed,
                'saved' => $desiredSaved,
                'saves_count' => $count,
            ];
        });

        Cache::put($stateKey, $result['saved'] ? 1 : 0, now()->addMinutes(10));
        Cache::put($countKey, $result['saves_count'], now()->addMinutes(10));
        $cooldownSec = (float) config('community.interaction_shield.server_write_cooldown_sec', 1.5);
        if ($cooldownSec > 0 && ! app()->runningUnitTests()) {
            Cache::put($cdKey, 1, now()->addMilliseconds((int) round($cooldownSec * 1000)));
        }

        return [
            'ok' => true,
            'throttled' => false,
            'db_written' => $result['changed'],
            'saved' => $result['saved'],
            'saves_count' => $result['saves_count'],
        ];
    }

    /**
     * Chống spam Share hoàn toàn bằng Cache trước khi chạm DB (15 phút / người / bài / kênh -> 0 DB query khi bấm lặp).
     *
     * @return array{db_written: bool, shares_count: int}
     */
    public function recordShareShielded(CommunityPost $post, string $viewerHash, ?int $userId, string $channel): array
    {
        $ttl = max(60, (int) config('community.interaction_shield.share_dedupe_ttl_sec', 900));
        $dedupeKey = "cm:share:{$post->id}:{$viewerHash}:{$channel}";
        $countKey = "cm:share:cnt:{$post->id}";

        if (! Cache::add($dedupeKey, 1, now()->addSeconds($ttl))) {
            $cachedCount = Cache::get($countKey);

            return [
                'db_written' => false,
                'shares_count' => is_int($cachedCount) ? $cachedCount : (int) $post->shares_count,
            ];
        }

        CommunityPostShare::create([
            'post_id' => $post->id,
            'user_id' => $userId,
            'viewer_hash' => $viewerHash,
            'channel' => $channel,
        ]);
        CommunityPost::query()->whereKey($post->id)->increment('shares_count');
        $freshCount = (int) CommunityPost::query()->whereKey($post->id)->value('shares_count');
        Cache::put($countKey, $freshCount, now()->addMinutes(15));

        return [
            'db_written' => true,
            'shares_count' => $freshCount,
        ];
    }

    /**
     * Chặn spam bình luận liên thanh và bình luận lặp nội dung tại tầng Cache (0 DB query khi bị spam).
     */
    public function checkCommentFlood(int $userId, int $postId, string $cleanBody): ?string
    {
        $dupTtl = max(10, (int) config('community.interaction_shield.comment_duplicate_ttl_sec', 60));
        $bodyHash = sha1(mb_strtolower(trim($cleanBody), 'UTF-8'));
        $dupKey = "cm:cmt:dup:{$postId}:{$userId}:{$bodyHash}";

        if (Cache::has($dupKey)) {
            return 'Bạn vừa gửi bình luận giống hệt trước đó. Vui lòng chờ một lúc trước khi gửi tiếp.';
        }

        $burstSec = max(1, (int) config('community.interaction_shield.comment_burst_cooldown_sec', 3));
        $burstKey = "cm:cmt:burst:{$userId}";
        if (! app()->runningUnitTests() && Cache::has($burstKey)) {
            return 'Bạn đang bình luận hơi nhanh. Vui lòng chờ vài giây rồi thử lại.';
        }

        Cache::put($dupKey, 1, now()->addSeconds($dupTtl));
        if (! app()->runningUnitTests()) {
            Cache::put($burstKey, 1, now()->addSeconds($burstSec));
        }

        return null;
    }

    /**
     * Giới hạn ngân sách ghi DB tối đa cho mỗi người dùng mỗi phút (bảo vệ IOPS DB chống script spam đa bài).
     */
    protected function consumeUserWriteBudget(int $userId): bool
    {
        $maxPerMinute = max(10, (int) config('community.interaction_shield.max_db_writes_per_minute', 25));
        $minuteBucket = now()->format('YmdHi');
        $budgetKey = "cm:dbw:{$userId}:{$minuteBucket}";

        $current = (int) Cache::get($budgetKey, 0);
        if ($current >= $maxPerMinute) {
            return false;
        }

        Cache::put($budgetKey, $current + 1, now()->addSeconds(70));

        return true;
    }
}
