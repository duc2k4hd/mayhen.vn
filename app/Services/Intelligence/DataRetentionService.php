<?php

declare(strict_types=1);

namespace App\Services\Intelligence;

use App\Models\AiKnowledgeEntry;
use App\Models\AiLearningTask;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Data Retention & Anti-Bloat Engine:
 * - Dọn dẹp candidate quá hạn, trùng lặp theo content_hash, task hoàn tất cũ và memory/log quá hạn.
 * - TUYỆT ĐỐI KHÔNG xóa tri thức đã duyệt, lịch sử audit hoặc dữ liệu nghiệp vụ production.
 */
class DataRetentionService
{
    public function __construct(
        protected CustomerMemoryService $memoryService
    ) {}

    /**
     * @return array{
     *     memories_deleted: int,
     *     logs_deleted: int,
     *     expired_candidates_deleted: int,
     *     duplicate_candidates_deleted: int,
     *     old_tasks_deleted: int
     * }
     */
    public function runCleanup(?int $triggeredByUserId = null): array
    {
        $base = $this->memoryService->purgeExpired();
        $candidateExpiryDays = max(7, (int) config('ai_brain.storage_quotas.candidate_expiry_days', 30));
        $taskRetentionDays = max(3, (int) config('ai_brain.storage_quotas.completed_task_retention_days', 14));

        $expiredCandidatesDeleted = 0;
        $duplicateCandidatesDeleted = 0;
        $oldTasksDeleted = 0;

        if (Schema::hasTable('ai_knowledge_entries')) {
            $hasExpiresAt = Schema::hasColumn('ai_knowledge_entries', 'expires_at');
            $candidateCutoff = now()->subDays($candidateExpiryDays);

            $expiredCandidatesDeleted = AiKnowledgeEntry::query()
                ->whereIn('status', [AiKnowledgeEntry::STATUS_PENDING, AiKnowledgeEntry::STATUS_REJECTED])
                ->where(function ($q) use ($hasExpiresAt, $candidateCutoff) {
                    $q->where('created_at', '<=', $candidateCutoff);
                    if ($hasExpiresAt) {
                        $q->orWhere(function ($q2) {
                            $q2->whereNotNull('expires_at')->where('expires_at', '<=', now());
                        });
                    }
                })
                ->delete();

            // Dọn các candidate pending trùng hoàn toàn content_hash (giữ bản mới nhất)
            if (Schema::hasColumn('ai_knowledge_entries', 'content_hash')) {
                $dupHashes = AiKnowledgeEntry::query()
                    ->where('status', AiKnowledgeEntry::STATUS_PENDING)
                    ->whereNotNull('content_hash')
                    ->select('content_hash', DB::raw('MAX(id) as keep_id'), DB::raw('COUNT(*) as cnt'))
                    ->groupBy('content_hash')
                    ->having('cnt', '>', 1)
                    ->get();

                foreach ($dupHashes as $dup) {
                    $duplicateCandidatesDeleted += AiKnowledgeEntry::query()
                        ->where('status', AiKnowledgeEntry::STATUS_PENDING)
                        ->where('content_hash', $dup->content_hash)
                        ->where('id', '!=', (int) $dup->keep_id)
                        ->delete();
                }
            }
        }

        if (Schema::hasTable('ai_learning_tasks')) {
            $oldTasksDeleted = AiLearningTask::query()
                ->whereIn('status', [AiLearningTask::STATUS_COMPLETED, AiLearningTask::STATUS_SKIPPED])
                ->where('updated_at', '<=', now()->subDays($taskRetentionDays))
                ->delete();
        }

        $activityLogsDeleted = $this->pruneUserActivityLogs(days: 14, maxRows: 10000);
        $auditFileTrimmed = AuditLogger::pruneFile(maxLines: 2000);

        $result = [
            'memories_deleted' => (int) $base['memories_deleted'],
            'logs_deleted' => (int) $base['logs_deleted'],
            'expired_candidates_deleted' => (int) $expiredCandidatesDeleted,
            'duplicate_candidates_deleted' => (int) $duplicateCandidatesDeleted,
            'old_tasks_deleted' => (int) $oldTasksDeleted,
            'activity_logs_deleted' => (int) $activityLogsDeleted,
            'audit_file_trimmed' => (int) $auditFileTrimmed,
        ];

        AuditLogger::log(
            'AI_DATA_RETENTION_CLEANUP',
            'AiGovernance',
            $triggeredByUserId ?? 0,
            'Dọn dẹp định kỳ dữ liệu AI chống phình database',
            $result
        );

        return $result;
    }

    /**
     * Dọn dẹp bảng user_activity_logs theo batch 2.000 dòng (không khóa bảng MySQL):
     * - Khi $days > 0: xóa bản ghi quá $days ngày.
     * - Khi $maxRows > 0: chỉ giữ lại tối đa $maxRows bản ghi mới nhất (theo id giảm dần).
     */
    public function pruneUserActivityLogs(int $days = 14, int $maxRows = 10000): int
    {
        if (! Schema::hasTable('user_activity_logs')) {
            return 0;
        }

        $deleted = 0;

        // 1. Xóa theo batch các bản ghi quá hạn ngày lưu trữ (chỉ áp dụng khi $days > 0)
        if ($days > 0) {
            $cutoff = now()->subDays($days);

            do {
                $ids = DB::table('user_activity_logs')
                    ->where('created_at', '<', $cutoff)
                    ->orderBy('id')
                    ->limit(2000)
                    ->pluck('id')
                    ->all();

                if ($ids === []) {
                    break;
                }

                $deleted += DB::table('user_activity_logs')->whereIn('id', $ids)->delete();
            } while (count($ids) === 2000);
        }

        // 2. Giữ trần tối đa $maxRows bản ghi gần nhất để DB không bao giờ phình to
        if ($maxRows > 0) {
            $cutoffId = DB::table('user_activity_logs')
                ->orderByDesc('id')
                ->offset($maxRows)
                ->limit(1)
                ->value('id');

            if ($cutoffId !== null) {
                do {
                    $ids = DB::table('user_activity_logs')
                        ->where('id', '<=', (int) $cutoffId)
                        ->orderBy('id')
                        ->limit(2000)
                        ->pluck('id')
                        ->all();

                    if ($ids === []) {
                        break;
                    }

                    $deleted += DB::table('user_activity_logs')->whereIn('id', $ids)->delete();
                } while (count($ids) === 2000);
            }
        }

        return $deleted;
    }
}
