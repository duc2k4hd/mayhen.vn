<?php

namespace App\Services;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Sổ ghi lượt AI của các kết quả đã bị xóa. Lượt đã dùng = dòng còn lại + dòng trong sổ.
 */
class AiUsageLedger
{
    private const TABLE = 'ai_usage_tombstones';

    public static function record(int $userId, string $tool, CarbonInterface $usedAt): void
    {
        DB::table(self::TABLE)->insert(['user_id' => $userId, 'tool' => $tool, 'used_at' => $usedAt]);
    }

    public static function countSince(int $userId, string $tool, CarbonInterface $since): int
    {
        return DB::table(self::TABLE)->where('user_id', $userId)->where('tool', $tool)->where('used_at', '>', $since)->count();
    }

    /** Mốc dùng gần nhất, tính cả kết quả còn lại lẫn đã xóa (cho thời gian chờ). */
    public static function latest(int $userId, string $tool, ?CarbonInterface $live): ?Carbon
    {
        $deleted = DB::table(self::TABLE)->where('user_id', $userId)->where('tool', $tool)->max('used_at');
        $deleted = $deleted ? Carbon::parse($deleted) : null;
        $live = $live ? Carbon::instance($live) : null;

        if ($deleted === null || ($live !== null && $live->greaterThan($deleted))) {
            return $live;
        }

        return $deleted;
    }
}
