<?php

declare(strict_types=1);

namespace App\Services\Intelligence;

use App\Services\Chatbot\ChatbotProviderClient;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Lớp Kiểm Soát Gọi AI Học Nền & Xác Thực Phản Hồi (In-Flight AI Lease + Response Integrity Guard):
 * - Ngăn tuyệt đối việc gọi con AI mới khi con AI trước đó chưa trả về xong (kể cả khi Cron chạy mỗi phút hay Admin bấm step trùng).
 * - Kéo dài thời gian thực thi PHP an toàn theo `learning_request_timeout` (tối đa 600s) cho các model suy luận chậm.
 * - Kiểm định phản hồi trả về (không rỗng, không bị cắt cụt `finish_reason=length`, đúng JSON và đủ khóa bắt buộc).
 * - Ghi nhận nhật ký 20 cuộc gọi gần nhất để Admin theo dõi độ trễ & độ ổn định của từng model AI.
 */
class AiLearningCallGuardService
{
    public const INFLIGHT_CACHE_KEY = 'mayhen_ai_learning_inflight_call_v1';

    public const INFLIGHT_MUTEX_KEY = 'mayhen_ai_learning_inflight_mutex_v1';

    public const RECENT_CALLS_CACHE_KEY = 'mayhen_ai_learning_recent_calls_v1';

    public const MAX_RECENT_CALLS = 20;

    /**
     * Xin quyền gọi 1 yêu cầu AI học nền (chỉ cấp nếu không có yêu cầu AI học nền nào khác đang chờ phản hồi).
     *
     * @param  array<string, mixed>  $context
     * @return array{
     *     acquired: bool,
     *     request_id: string,
     *     reason: string,
     *     active_call: ?array<string, mixed>,
     *     elapsed_seconds: int,
     *     remaining_seconds: int
     * }
     */
    public function acquireInFlightLease(
        string $callerId,
        string $purpose,
        string $model,
        int $timeoutSeconds,
        array $context = []
    ): array {
        $safeTimeout = max(15, min(600, $timeoutSeconds));
        $now = time();
        $mutex = Cache::lock(self::INFLIGHT_MUTEX_KEY, 5);

        if (! $mutex->get()) {
            $existing = $this->getActiveInFlightCall();

            return [
                'acquired' => false,
                'request_id' => '',
                'reason' => 'Đang có tiến trình khác đồng bộ khóa AI — tạm hoãn để tránh gọi đè.',
                'active_call' => $existing,
                'elapsed_seconds' => (int) ($existing['elapsed_seconds'] ?? 0),
                'remaining_seconds' => (int) ($existing['remaining_seconds'] ?? 5),
            ];
        }

        try {
            $existing = Cache::get(self::INFLIGHT_CACHE_KEY);
            if (is_array($existing) && (int) ($existing['expires_at'] ?? 0) > $now) {
                $startedAt = (int) ($existing['started_at'] ?? $now);
                $elapsed = max(0, $now - $startedAt);
                $remaining = max(1, (int) $existing['expires_at'] - $now);
                $activeModel = (string) ($existing['model'] ?? 'unknown');
                $activePurpose = (string) ($existing['purpose'] ?? 'ai_learning');
                $activeTimeout = (int) ($existing['timeout_seconds'] ?? $safeTimeout);

                return [
                    'acquired' => false,
                    'request_id' => '',
                    'reason' => "Đang chờ AI [{$activeModel}] phản hồi xong cho [{$activePurpose}] (đã chờ {$elapsed}s / giới hạn {$activeTimeout}s) — chưa gọi lượt mới.",
                    'active_call' => array_merge($existing, [
                        'elapsed_seconds' => $elapsed,
                        'remaining_seconds' => $remaining,
                    ]),
                    'elapsed_seconds' => $elapsed,
                    'remaining_seconds' => $remaining,
                ];
            }

            $requestId = 'ail_'.$now.'_'.substr(bin2hex(random_bytes(4)), 0, 8);
            $leaseTtl = max(90, $safeTimeout + 60);
            $lease = [
                'request_id' => $requestId,
                'caller_id' => $callerId,
                'purpose' => $purpose,
                'model' => $model !== '' ? $model : 'default',
                'timeout_seconds' => $safeTimeout,
                'started_at' => $now,
                'started_iso' => now()->toIso8601String(),
                'expires_at' => $now + $leaseTtl,
                'context' => $context,
            ];

            Cache::put(self::INFLIGHT_CACHE_KEY, $lease, $leaseTtl);

            return [
                'acquired' => true,
                'request_id' => $requestId,
                'reason' => 'Đã cấp khóa gọi AI độc quyền.',
                'active_call' => array_merge($lease, [
                    'elapsed_seconds' => 0,
                    'remaining_seconds' => $leaseTtl,
                ]),
                'elapsed_seconds' => 0,
                'remaining_seconds' => $leaseTtl,
            ];
        } finally {
            $mutex->release();
        }
    }

    /**
     * Giải phóng khóa gọi AI theo đúng request_id (chống xóa nhầm lease của tiến trình khác).
     */
    public function releaseInFlightLease(string $requestId): void
    {
        if ($requestId === '') {
            return;
        }

        $mutex = Cache::lock(self::INFLIGHT_MUTEX_KEY, 5);
        $locked = $mutex->get();

        try {
            $current = Cache::get(self::INFLIGHT_CACHE_KEY);
            if (is_array($current) && (string) ($current['request_id'] ?? '') === $requestId) {
                Cache::forget(self::INFLIGHT_CACHE_KEY);
            }
        } finally {
            if ($locked) {
                $mutex->release();
            }
        }
    }

    /**
     * Kiểm tra hiện có cuộc gọi AI học nền nào đang chờ trả về hay không.
     *
     * @return ?array<string, mixed>
     */
    public function getActiveInFlightCall(): ?array
    {
        $raw = Cache::get(self::INFLIGHT_CACHE_KEY);
        if (! is_array($raw)) {
            return null;
        }

        $now = time();
        $expiresAt = (int) ($raw['expires_at'] ?? 0);
        if ($expiresAt <= $now) {
            return null;
        }

        $startedAt = (int) ($raw['started_at'] ?? $now);

        return array_merge($raw, [
            'elapsed_seconds' => max(0, $now - $startedAt),
            'remaining_seconds' => max(1, $expiresAt - $now),
        ]);
    }

    /**
     * Wrapper an toàn hợp nhất cho mọi lời gọi JSON của AI học nền / nghiên cứu:
     * 1. Chặn gọi chồng chéo bằng In-Flight Lease.
     * 2. Nới giới hạn thời gian PHP (`set_time_limit`) đủ chờ model chậm.
     * 3. Kiểm định kết quả trả về (rỗng, bị cắt cụt `length`, sai JSON, thiếu khóa bắt buộc).
     * 4. Ghi telemetry lịch sử độ trễ & tự động giải phóng lease.
     *
     * @param  list<string>  $requiredJsonKeys
     * @param  array<string, mixed>  $context
     * @return array{
     *     ok: bool,
     *     in_flight?: bool,
     *     data: array<string, mixed>,
     *     raw: string,
     *     model: string,
     *     status: string,
     *     finish_reason?: string,
     *     latency_ms?: int,
     *     prompt_tokens: int,
     *     completion_tokens: int,
     *     guard?: array<string, mixed>
     * }
     */
    public function executeGuardedJsonCall(
        ChatbotProviderClient $providerClient,
        string $callerId,
        string $purpose,
        string $systemPrompt,
        string $userPrompt,
        ?string $model,
        float $temperature,
        int $maxTokens,
        int $timeoutSeconds,
        array $requiredJsonKeys = [],
        array $context = []
    ): array {
        $safeTimeout = max(15, min(600, $timeoutSeconds));
        $lease = $this->acquireInFlightLease(
            callerId: $callerId,
            purpose: $purpose,
            model: (string) ($model ?: 'default'),
            timeoutSeconds: $safeTimeout,
            context: $context
        );

        if (! $lease['acquired']) {
            return [
                'ok' => false,
                'in_flight' => true,
                'data' => [],
                'raw' => '',
                'model' => (string) ($lease['active_call']['model'] ?? ($model ?: 'default')),
                'status' => 'ai_call_in_flight',
                'prompt_tokens' => 0,
                'completion_tokens' => 0,
                'guard' => [
                    'ok' => false,
                    'verified' => false,
                    'status' => 'ai_call_in_flight',
                    'reason' => $lease['reason'],
                    'active_call' => $lease['active_call'],
                ],
            ];
        }

        if (function_exists('set_time_limit')) {
            @set_time_limit(max(120, $safeTimeout + 90));
        }

        $startedAt = microtime(true);

        try {
            $res = $providerClient->callJson(
                systemPrompt: $systemPrompt,
                userPrompt: $userPrompt,
                model: $model,
                temperature: $temperature,
                maxTokens: $maxTokens,
                timeoutSeconds: $safeTimeout
            );
        } catch (Throwable $e) {
            $res = [
                'ok' => false,
                'data' => [],
                'raw' => '',
                'model' => (string) ($model ?: 'default'),
                'status' => 'exception: '.$e->getMessage(),
                'prompt_tokens' => 0,
                'completion_tokens' => 0,
            ];
        } finally {
            $this->releaseInFlightLease($lease['request_id']);
        }

        $verification = $this->verifyAndRecordAiResponse(
            purpose: $purpose,
            response: $res,
            startedAt: $startedAt,
            timeoutSeconds: $safeTimeout,
            requiredJsonKeys: $requiredJsonKeys
        );

        if (! $verification['ok']) {
            $res['ok'] = false;
            $res['status'] = $verification['status'];
        }

        $res['guard'] = $verification;
        $res['latency_ms'] = $verification['latency_ms'];

        return $res;
    }

    /**
     * Kiểm tra tính toàn vẹn của phản hồi AI trước khi chấp nhận đưa vào bước tiếp theo và lưu lịch sử giám sát.
     *
     * @param  array<string, mixed>  $response
     * @param  list<string>  $requiredJsonKeys
     * @return array{ok: bool, verified: bool, status: string, reason: string, latency_ms: int, model: string, finish_reason: string}
     */
    public function verifyAndRecordAiResponse(
        string $purpose,
        array $response,
        float $startedAt,
        int $timeoutSeconds,
        array $requiredJsonKeys = []
    ): array {
        $latencyMs = isset($response['latency_ms']) && is_numeric($response['latency_ms'])
            ? max(0, (int) $response['latency_ms'])
            : max(0, (int) round((microtime(true) - $startedAt) * 1000));
        $model = (string) ($response['model'] ?? 'unknown');
        $rawStatus = (string) ($response['status'] ?? 'unknown');
        $finishReason = (string) ($response['finish_reason'] ?? '');
        $data = $response['data'] ?? null;

        $ok = (bool) ($response['ok'] ?? false);
        $finalStatus = $rawStatus;
        $reason = 'Phản hồi hợp lệ.';

        if (! $ok) {
            if ($finishReason === 'length' && $rawStatus === 'invalid_json') {
                $finalStatus = 'truncated_response';
                $reason = 'Phản hồi AI bị cắt giữa chừng (finish_reason=length) khiến JSON không trọn vẹn.';
            } elseif ($rawStatus === 'request_timeout') {
                $reason = "Quá thời gian chờ AI ({$timeoutSeconds}s). Hãy tăng Timeout hoặc chuyển model nhanh hơn.";
            } else {
                $reason = "AI trả về trạng thái lỗi ({$rawStatus}).";
            }
        } elseif (! is_array($data)) {
            $ok = false;
            $finalStatus = 'invalid_json';
            $reason = 'Phản hồi AI không giải mã được thành mảng JSON hợp lệ.';
        } elseif ($finishReason === 'length') {
            $ok = false;
            $finalStatus = 'truncated_response';
            $reason = 'AI dừng do chạm trần token đầu ra (finish_reason=length) — dữ liệu có nguy cơ bị thiếu.';
        } elseif ($requiredJsonKeys !== []) {
            $missingKeys = [];
            foreach ($requiredJsonKeys as $reqKey) {
                if (! array_key_exists($reqKey, $data)) {
                    $missingKeys[] = $reqKey;
                }
            }
            if ($missingKeys !== []) {
                $ok = false;
                $finalStatus = 'incomplete_schema';
                $reason = 'Phản hồi JSON từ AI thiếu trường bắt buộc: '.implode(', ', $missingKeys).'.';
            }
        }

        $record = [
            'at' => now()->format('H:i:s d/m'),
            'timestamp' => time(),
            'purpose' => $purpose,
            'model' => $model !== '' ? $model : 'default',
            'ok' => $ok,
            'status' => $finalStatus,
            'finish_reason' => $finishReason,
            'latency_ms' => $latencyMs,
            'timeout_seconds' => $timeoutSeconds,
            'reason' => $reason,
        ];

        $recent = Cache::get(self::RECENT_CALLS_CACHE_KEY);
        $list = is_array($recent) ? $recent : [];
        array_unshift($list, $record);
        $list = array_slice($list, 0, self::MAX_RECENT_CALLS);
        Cache::put(self::RECENT_CALLS_CACHE_KEY, $list, 86400);

        return [
            'ok' => $ok,
            'verified' => $ok,
            'status' => $finalStatus,
            'reason' => $reason,
            'latency_ms' => $latencyMs,
            'model' => $record['model'],
            'finish_reason' => $finishReason,
        ];
    }

    /**
     * Lấy danh sách lịch sử gọi AI gần nhất + thống kê phục vụ Admin Monitor.
     *
     * @return array{in_flight: ?array<string, mixed>, recent_calls: list<array<string, mixed>>, slow_count: int, timeout_count: int, avg_latency_ms: int}
     */
    public function getMonitoringSnapshot(): array
    {
        $rawRecent = Cache::get(self::RECENT_CALLS_CACHE_KEY);
        $calls = is_array($rawRecent) ? array_values(array_filter($rawRecent, 'is_array')) : [];

        $latencies = [];
        $slowCount = 0;
        $timeoutCount = 0;

        foreach ($calls as $c) {
            $lat = (int) ($c['latency_ms'] ?? 0);
            if ($lat > 0) {
                $latencies[] = $lat;
            }
            if ($lat >= 30000) {
                $slowCount++;
            }
            if (in_array((string) ($c['status'] ?? ''), ['request_timeout', 'truncated_response'], true)) {
                $timeoutCount++;
            }
        }

        return [
            'in_flight' => $this->getActiveInFlightCall(),
            'recent_calls' => $calls,
            'slow_count' => $slowCount,
            'timeout_count' => $timeoutCount,
            'avg_latency_ms' => $latencies !== [] ? (int) round(array_sum($latencies) / count($latencies)) : 0,
        ];
    }
}
