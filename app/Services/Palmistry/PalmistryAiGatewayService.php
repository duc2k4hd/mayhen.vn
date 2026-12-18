<?php

declare(strict_types=1);

namespace App\Services\Palmistry;

use App\Models\PalmistryAiLog;
use App\Models\PalmistryImage;
use App\Models\PalmistryRequest;
use App\Services\Intelligence\AiGovernanceService;
use App\Services\Intelligence\UpstreamAiErrorDetector;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

class PalmistryAiGatewayService
{
    protected const CIRCUIT_FAILURES_KEY = 'mayhen_palmistry_ai_circuit_failures';

    protected const CIRCUIT_OPEN_UNTIL_KEY = 'mayhen_palmistry_ai_circuit_open_until';

    protected const CIRCUIT_THRESHOLD = 5;

    protected const CIRCUIT_COOLDOWN_SECONDS = 60;

    public function __construct(
        protected AiGovernanceService $governance,
        protected PalmistrySettingsService $settings
    ) {}

    public function resolveBaseUrl(): string
    {
        $policyUrl = trim((string) ($this->governance->getPolicy()['ninerouter_base_url'] ?? ''));
        $raw = $policyUrl !== '' ? $policyUrl : trim((string) config('services.ninerouter.base_url', ''));
        $raw = rtrim($raw, '/');

        if ($raw === '') {
            return '';
        }

        return str_ends_with($raw, '/v1') ? $raw : $raw.'/v1';
    }

    protected function resolveApiKey(): string
    {
        $policyKey = trim((string) ($this->governance->getPolicy()['ninerouter_api_key'] ?? ''));

        return $policyKey !== '' ? $policyKey : trim((string) config('services.ninerouter.api_key', ''));
    }

    public function isCircuitOpen(): bool
    {
        $openUntil = Cache::get(self::CIRCUIT_OPEN_UNTIL_KEY);

        return is_int($openUntil) && $openUntil > time();
    }

    /**
     * AI 1 — Palm Vision Analyst (strict model alias, multimodal image_url, zero unauthorized fallback).
     *
     * @param  array<string, mixed>  $visionSnapshot
     * @return array{ok: bool, raw_text: string, decoded: ?array<string, mixed>, error_code: ?string, provider_request_id: ?string, resolved_model: string, ai_log: ?PalmistryAiLog}
     */
    public function callVisionAnalyst(
        PalmistryRequest $request,
        PalmistryImage $image,
        string $systemPrompt,
        string $userPrompt,
        array $visionSnapshot
    ): array {
        $modelAlias = trim((string) ($visionSnapshot['model_alias'] ?? ''));
        $promptVersion = (string) ($visionSnapshot['system_prompt_version'] ?? 'PALM_VISION_SYSTEM_V1@v1');
        $cfg = is_array($visionSnapshot['config'] ?? null) ? $visionSnapshot['config'] : [];

        if ($modelAlias === '') {
            return $this->logAndFail($request, 'VISION', 'unconfigured', $promptVersion, 'MODEL_NOT_CONFIGURED');
        }

        $disk = Storage::disk($image->storage_disk);
        $path = $image->sanitized_path ?: $image->storage_path;
        if (! is_string($path) || ! $disk->exists($path)) {
            return $this->logAndFail($request, 'VISION', $modelAlias, $promptVersion, 'STORAGE_FAILED');
        }

        $imageBytes = $disk->get($path);
        if (! is_string($imageBytes) || $imageBytes === '') {
            return $this->logAndFail($request, 'VISION', $modelAlias, $promptVersion, 'STORAGE_FAILED');
        }

        $dataUri = 'data:image/jpeg;base64,'.base64_encode($imageBytes);

        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
            [
                'role' => 'user',
                'content' => [
                    ['type' => 'text', 'text' => $userPrompt],
                    ['type' => 'image_url', 'image_url' => ['url' => $dataUri, 'detail' => 'high']],
                ],
            ],
        ];

        return $this->executeStrictJsonCall($request, 'VISION', $modelAlias, $promptVersion, $messages, $cfg);
    }

    /**
     * AI 2 — Palm Interpretation Writer (strict model alias, text-only JSON, never receives image).
     *
     * @param  array<string, mixed>  $interpSnapshot
     * @return array{ok: bool, raw_text: string, decoded: ?array<string, mixed>, error_code: ?string, provider_request_id: ?string, resolved_model: string, ai_log: ?PalmistryAiLog}
     */
    public function callInterpretationWriter(
        PalmistryRequest $request,
        string $systemPrompt,
        string $userPrompt,
        array $interpSnapshot
    ): array {
        $modelAlias = trim((string) ($interpSnapshot['model_alias'] ?? ''));
        $promptVersion = (string) ($interpSnapshot['system_prompt_version'] ?? 'PALM_INTERPRETATION_SYSTEM_V1@v1');
        $cfg = is_array($interpSnapshot['config'] ?? null) ? $interpSnapshot['config'] : [];

        if ($modelAlias === '') {
            return $this->logAndFail($request, 'INTERPRETATION', 'unconfigured', $promptVersion, 'MODEL_NOT_CONFIGURED');
        }

        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userPrompt],
        ];

        return $this->executeStrictJsonCall($request, 'INTERPRETATION', $modelAlias, $promptVersion, $messages, $cfg);
    }

    /**
     * Admin capability diagnostic verifying 9router reachability and exact model alias availability.
     *
     * @return array{ok: bool, base_url: string, circuit_open: bool, vision_model: string, vision_available: bool, interpretation_model: string, interpretation_available: bool, available_models_count: int, error: ?string}
     */
    public function testProviderConnection(): array
    {
        $baseUrl = $this->resolveBaseUrl();
        $apiKey = $this->resolveApiKey();
        $visionAlias = $this->settings->activeModelConfig('vision')?->model_alias ?? 'ag/gemini-4-hydrogen-medium';
        $interpAlias = $this->settings->activeModelConfig('interpretation')?->model_alias ?? 'cx/gpt-6-luna';

        if (! (bool) config('services.ninerouter.enabled', false) || $baseUrl === '') {
            return [
                'ok' => false,
                'base_url' => $baseUrl,
                'circuit_open' => $this->isCircuitOpen(),
                'vision_model' => $visionAlias,
                'vision_available' => false,
                'interpretation_model' => $interpAlias,
                'interpretation_available' => false,
                'available_models_count' => 0,
                'error' => '9router chưa được kích hoạt hoặc thiếu Base URL.',
            ];
        }

        try {
            $http = Http::connectTimeout(8)->timeout(12)->acceptJson();
            if ($apiKey !== '') {
                $http = $http->withToken($apiKey);
            }
            $res = $http->get($baseUrl.'/models');

            if (! $res->successful()) {
                return [
                    'ok' => false,
                    'base_url' => $baseUrl,
                    'circuit_open' => $this->isCircuitOpen(),
                    'vision_model' => $visionAlias,
                    'vision_available' => false,
                    'interpretation_model' => $interpAlias,
                    'interpretation_available' => false,
                    'available_models_count' => 0,
                    'error' => 'HTTP '.$res->status().' khi gọi /models.',
                ];
            }

            $data = $res->json('data');
            $ids = is_array($data)
                ? array_values(array_filter(array_map(static fn ($row): string => is_array($row) ? (string) ($row['id'] ?? '') : '', $data)))
                : [];

            $visionOk = in_array($visionAlias, $ids, true);
            $interpOk = in_array($interpAlias, $ids, true);

            $visionProbe = $visionOk ? $this->probeChatCompletion($baseUrl, $apiKey, $visionAlias) : ['ok' => false, 'status' => 404, 'error' => 'Model không có trong /models'];
            $interpProbe = $interpOk ? $this->probeChatCompletion($baseUrl, $apiKey, $interpAlias) : ['ok' => false, 'status' => 404, 'error' => 'Model không có trong /models'];

            $allOk = $visionOk && $interpOk && $visionProbe['ok'] && $interpProbe['ok'];
            $errorMsg = null;
            if (! $visionOk || ! $interpOk) {
                $errorMsg = 'Một hoặc cả hai model cấu hình chưa tồn tại trên 9router.';
            } elseif (! $visionProbe['ok'] || ! $interpProbe['ok']) {
                $errorMsg = 'Tìm thấy model trong /models nhưng gọi thử /chat/completions thất bại. Xem chi tiết vision_probe / interpretation_probe.';
            }

            return [
                'ok' => $allOk,
                'base_url' => $baseUrl,
                'circuit_open' => $this->isCircuitOpen(),
                'vision_model' => $visionAlias,
                'vision_available' => $visionOk,
                'vision_probe' => $visionProbe,
                'interpretation_model' => $interpAlias,
                'interpretation_available' => $interpOk,
                'interpretation_probe' => $interpProbe,
                'available_models_count' => count($ids),
                'error' => $errorMsg,
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'base_url' => $baseUrl,
                'circuit_open' => $this->isCircuitOpen(),
                'vision_model' => $visionAlias,
                'vision_available' => false,
                'interpretation_model' => $interpAlias,
                'interpretation_available' => false,
                'available_models_count' => 0,
                'error' => 'Không kết nối được 9router: '.mb_substr($e->getMessage(), 0, 120),
            ];
        }
    }

    /**
     * Gọi thử nhẹ POST /chat/completions để kiểm tra model trên 9router có thực sự phản hồi hay không.
     *
     * @return array{ok: bool, status: int, latency_ms: int, error: ?string}
     */
    protected function probeChatCompletion(string $baseUrl, string $apiKey, string $modelAlias): array
    {
        $startedAt = microtime(true);
        try {
            $http = Http::connectTimeout(8)->timeout(20)->acceptJson();
            if ($apiKey !== '') {
                $http = $http->withToken($apiKey);
            }

            $res = $http->post($baseUrl.'/chat/completions', [
                'model' => $modelAlias,
                'messages' => [
                    ['role' => 'user', 'content' => 'Reply with OK'],
                ],
                'max_tokens' => 12,
                'temperature' => 0,
                'stream' => false,
            ]);

            $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);
            if ($res->successful()) {
                $jsonArr = is_array($res->json()) ? $res->json() : [];
                $payloadError = UpstreamAiErrorDetector::detectInPayload($jsonArr, $res->body());
                $replyText = $this->extractText($jsonArr);
                $textError = UpstreamAiErrorDetector::detectInText($replyText);

                if ($payloadError !== null || $textError !== null) {
                    return [
                        'ok' => false,
                        'status' => $res->status(),
                        'latency_ms' => $latencyMs,
                        'error' => 'Model trả thông báo lỗi/ngừng hỗ trợ từ nhà cung cấp: '.mb_substr($replyText !== '' ? $replyText : (string) $payloadError, 0, 160),
                    ];
                }

                return [
                    'ok' => true,
                    'status' => $res->status(),
                    'latency_ms' => $latencyMs,
                    'error' => null,
                ];
            }

            $bodySnippet = mb_substr(trim((string) $res->body()), 0, 220);

            return [
                'ok' => false,
                'status' => $res->status(),
                'latency_ms' => $latencyMs,
                'error' => 'HTTP '.$res->status().($bodySnippet !== '' ? ': '.$bodySnippet : ''),
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'status' => 0,
                'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                'error' => mb_substr($e->getMessage(), 0, 180),
            ];
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $messages
     * @param  array<string, mixed>  $cfg
     * @return array{ok: bool, raw_text: string, decoded: ?array<string, mixed>, error_code: ?string, provider_request_id: ?string, resolved_model: string, ai_log: ?PalmistryAiLog}
     */
    protected function executeStrictJsonCall(
        PalmistryRequest $request,
        string $stage,
        string $modelAlias,
        string $promptVersion,
        array $messages,
        array $cfg
    ): array {
        $baseUrl = $this->resolveBaseUrl();
        $apiKey = $this->resolveApiKey();

        if (! (bool) config('services.ninerouter.enabled', false) || $baseUrl === '') {
            return $this->logAndFail($request, $stage, $modelAlias, $promptVersion, 'PROVIDER_DISABLED');
        }

        if ($this->isCircuitOpen()) {
            return $this->logAndFail($request, $stage, $modelAlias, $promptVersion, 'CIRCUIT_OPEN');
        }

        $connectTimeout = max(5, min(30, (int) ($cfg['connect_timeout'] ?? 15)));
        $globalAiTimeout = app(AiGovernanceService::class)->getToolRequestTimeout();
        $timeout = max(30, min(600, (int) ($cfg['timeout'] ?? $globalAiTimeout)));
        if (function_exists('set_time_limit')) {
            @set_time_limit(max(330, $timeout + 30));
        }
        $maxTokens = max(400, min(20000, (int) ($cfg['max_tokens'] ?? 2000)));
        $temperature = max(0.0, min(1.0, (float) ($cfg['temperature'] ?? 0.15)));
        $retryMax = max(0, min(1, (int) ($cfg['retry_count'] ?? 1)));
        $retryDelayMs = max(200, min(3000, (int) ($cfg['retry_delay_ms'] ?? 1000)));
        $inCost = (float) ($cfg['cost_per_1k_input_usd'] ?? 0.002);
        $outCost = (float) ($cfg['cost_per_1k_output_usd'] ?? 0.008);

        $payload = [
            'model' => $modelAlias,
            'messages' => $messages,
            'temperature' => $temperature,
            'max_tokens' => $maxTokens,
            'stream' => false,
        ];

        if (isset($cfg['seed']) && is_numeric($cfg['seed'])) {
            $payload['seed'] = (int) $cfg['seed'];
        }

        if (($cfg['structured_output_mode'] ?? 'json_object') === 'json_object') {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        $attempt = 0;
        while ($attempt <= $retryMax) {
            $attempt++;
            $startedAt = microtime(true);

            try {
                $http = Http::connectTimeout($connectTimeout)->timeout($timeout)->acceptJson();
                if ($apiKey !== '') {
                    $http = $http->withToken($apiKey);
                }

                $response = $http->post($baseUrl.'/chat/completions', $payload);
                $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);

                // If provider rejects optional response_format/seed with 400, retry once without optional params (same exact model!)
                if ($response->status() === 400 && (isset($payload['response_format']) || isset($payload['seed']))) {
                    unset($payload['response_format'], $payload['seed']);
                    if ($attempt <= $retryMax) {
                        continue;
                    }
                }

                if (! $response->successful()) {
                    $status = $response->status();
                    $errCode = match (true) {
                        $status === 401 || $status === 403 => 'PROVIDER_AUTH_ERROR',
                        $status === 404 => 'MODEL_NOT_FOUND',
                        $status === 429 => 'PROVIDER_RATE_LIMIT',
                        $status >= 500 => 'PROVIDER_SERVER_ERROR',
                        default => 'PROVIDER_HTTP_'.$status,
                    };

                    if ($status >= 500) {
                        $this->recordCircuitFailure();
                    }

                    $log = $this->writeAiLog($request->id, $stage, $modelAlias, null, $promptVersion, null, 'FAILED', null, 0, 0, $latencyMs, 0.0, $errCode);

                    // Cho phép retry khi gặp 403 (ví dụ 9Router Round Robin trúng 1 tài khoản OAuth bị 403), 408, 429 hoặc 5xx
                    if (in_array($status, [403, 408, 429, 500, 502, 503, 504], true) && $attempt <= $retryMax) {
                        usleep($retryDelayMs * 1000);

                        continue;
                    }

                    return [
                        'ok' => false,
                        'raw_text' => '',
                        'decoded' => null,
                        'error_code' => $errCode,
                        'provider_request_id' => null,
                        'resolved_model' => $modelAlias,
                        'ai_log' => $log,
                    ];
                }

                $json = $response->json();
                $jsonArr = is_array($json) ? $json : [];
                $payloadError = UpstreamAiErrorDetector::detectInPayload($jsonArr, $response->body());
                $rawText = $this->extractText($jsonArr);
                $textError = UpstreamAiErrorDetector::detectInText($rawText);

                if ($payloadError !== null || $textError !== null) {
                    $softErrCode = 'UPSTREAM_SOFT_ERROR';
                    $log = $this->writeAiLog($request->id, $stage, $modelAlias, null, $promptVersion, null, 'FAILED', null, 0, 0, $latencyMs, 0.0, $softErrCode);
                    if ($attempt <= $retryMax) {
                        usleep($retryDelayMs * 1000);

                        continue;
                    }

                    return [
                        'ok' => false,
                        'raw_text' => '',
                        'decoded' => null,
                        'error_code' => $softErrCode,
                        'provider_request_id' => null,
                        'resolved_model' => $modelAlias,
                        'ai_log' => $log,
                    ];
                }

                $this->resetCircuit();
                $finishReason = strtolower(trim((string) ($jsonArr['choices'][0]['finish_reason'] ?? '')));
                $resolvedModel = (string) ($jsonArr['model'] ?? $modelAlias);
                $providerReqId = isset($jsonArr['id']) ? mb_substr((string) $jsonArr['id'], 0, 128) : null;
                $inTokens = (int) ($jsonArr['usage']['prompt_tokens'] ?? $jsonArr['usage']['input_tokens'] ?? 0);
                $outTokens = (int) ($jsonArr['usage']['completion_tokens'] ?? $jsonArr['usage']['output_tokens'] ?? 0);
                $cost = round((($inTokens / 1000) * $inCost) + (($outTokens / 1000) * $outCost), 6);

                $this->governance->recordDailyTokens($inTokens + $outTokens);

                if (trim($rawText) === '') {
                    $log = $this->writeAiLog($request->id, $stage, $modelAlias, $resolvedModel, $promptVersion, $providerReqId, 'FAILED', $finishReason, $inTokens, $outTokens, $latencyMs, $cost, 'EMPTY_RESPONSE');

                    return ['ok' => false, 'raw_text' => '', 'decoded' => null, 'error_code' => 'EMPTY_RESPONSE', 'provider_request_id' => $providerReqId, 'resolved_model' => $resolvedModel, 'ai_log' => $log];
                }

                if ($finishReason === 'length') {
                    $log = $this->writeAiLog($request->id, $stage, $modelAlias, $resolvedModel, $promptVersion, $providerReqId, 'FAILED', $finishReason, $inTokens, $outTokens, $latencyMs, $cost, 'TRUNCATED_RESPONSE');

                    return ['ok' => false, 'raw_text' => $rawText, 'decoded' => null, 'error_code' => 'TRUNCATED_RESPONSE', 'provider_request_id' => $providerReqId, 'resolved_model' => $resolvedModel, 'ai_log' => $log];
                }

                if (strlen($rawText) > 120000) {
                    $log = $this->writeAiLog($request->id, $stage, $modelAlias, $resolvedModel, $promptVersion, $providerReqId, 'FAILED', $finishReason, $inTokens, $outTokens, $latencyMs, $cost, 'RESPONSE_TOO_LARGE');

                    return ['ok' => false, 'raw_text' => '', 'decoded' => null, 'error_code' => 'RESPONSE_TOO_LARGE', 'provider_request_id' => $providerReqId, 'resolved_model' => $resolvedModel, 'ai_log' => $log];
                }

                $parsed = $this->parseStrictJson($rawText);
                if (! $parsed['ok']) {
                    $log = $this->writeAiLog($request->id, $stage, $modelAlias, $resolvedModel, $promptVersion, $providerReqId, 'FAILED', $finishReason, $inTokens, $outTokens, $latencyMs, $cost, $parsed['error']);

                    if ($attempt <= $retryMax) {
                        usleep($retryDelayMs * 1000);

                        continue;
                    }

                    return ['ok' => false, 'raw_text' => $rawText, 'decoded' => null, 'error_code' => $parsed['error'], 'provider_request_id' => $providerReqId, 'resolved_model' => $resolvedModel, 'ai_log' => $log];
                }

                $log = $this->writeAiLog($request->id, $stage, $modelAlias, $resolvedModel, $promptVersion, $providerReqId, 'SUCCESS', $finishReason, $inTokens, $outTokens, $latencyMs, $cost, null);

                return [
                    'ok' => true,
                    'raw_text' => $rawText,
                    'decoded' => $parsed['data'],
                    'error_code' => null,
                    'provider_request_id' => $providerReqId,
                    'resolved_model' => $resolvedModel,
                    'ai_log' => $log,
                ];
            } catch (Throwable $e) {
                $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);
                $isTimeout = str_contains(strtolower($e->getMessage()), 'timed out') || str_contains(strtolower($e->getMessage()), 'timeout');
                $errCode = $isTimeout ? 'PROVIDER_TIMEOUT' : 'PROVIDER_CONNECTION_ERROR';

                if (! $isTimeout) {
                    $this->recordCircuitFailure();
                }

                $log = $this->writeAiLog($request->id, $stage, $modelAlias, null, $promptVersion, null, 'FAILED', null, 0, 0, $latencyMs, 0.0, $errCode);

                if ($attempt <= $retryMax) {
                    usleep($retryDelayMs * 1000);

                    continue;
                }

                return [
                    'ok' => false,
                    'raw_text' => '',
                    'decoded' => null,
                    'error_code' => $errCode,
                    'provider_request_id' => null,
                    'resolved_model' => $modelAlias,
                    'ai_log' => $log,
                ];
            }
        }

        return $this->logAndFail($request, $stage, $modelAlias, $promptVersion, 'UNKNOWN_PROVIDER_ERROR');
    }

    /**
     * Strict JSON parser with duplicate-key detection and zero arbitrary markdown prose acceptance.
     *
     * @return array{ok: bool, data: ?array<string, mixed>, error: ?string}
     */
    public function parseStrictJson(string $raw): array
    {
        $trimmed = trim($raw);
        // Strip single fenced json wrapper if provider returned ```json ... ```
        if (preg_match('/```(?:json)?\s*(\{.*\})\s*```/s', $trimmed, $m) === 1) {
            $trimmed = trim($m[1]);
        } elseif (! str_starts_with($trimmed, '{') || ! str_ends_with($trimmed, '}')) {
            // Trích xuất JSON object ngoài cùng nếu AI có thêm câu dẫn ngắn trước/sau dấu ngoặc nhọn
            $firstBrace = strpos($trimmed, '{');
            $lastBrace = strrpos($trimmed, '}');
            if ($firstBrace !== false && $lastBrace !== false && $lastBrace > $firstBrace) {
                $trimmed = substr($trimmed, $firstBrace, $lastBrace - $firstBrace + 1);
            }
        }

        if (! str_starts_with($trimmed, '{') || ! str_ends_with($trimmed, '}')) {
            return ['ok' => false, 'data' => null, 'error' => 'INVALID_JSON_ENVELOPE'];
        }

        if ($this->hasDuplicateJsonKeys($trimmed)) {
            return ['ok' => false, 'data' => null, 'error' => 'DUPLICATE_JSON_KEYS'];
        }

        try {
            $decoded = json_decode($trimmed, true, 32, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return ['ok' => false, 'data' => null, 'error' => 'MALFORMED_JSON'];
        }

        if (! is_array($decoded) || array_is_list($decoded)) {
            return ['ok' => false, 'data' => null, 'error' => 'NON_OBJECT_JSON'];
        }

        return ['ok' => true, 'data' => $decoded, 'error' => null];
    }

    /**
     * Detect duplicate keys within the same JSON object level safely using a lightweight state-machine scanner.
     */
    public function hasDuplicateJsonKeys(string $json): bool
    {
        $len = strlen($json);
        $stack = []; // each entry: ['type' => 'obj'|'arr', 'keys' => [], 'expectKey' => bool]
        $inString = false;
        $escaped = false;
        $buf = '';

        for ($i = 0; $i < $len; $i++) {
            $ch = $json[$i];

            if ($inString) {
                if ($escaped) {
                    $buf .= $ch;
                    $escaped = false;
                } elseif ($ch === '\\') {
                    $buf .= $ch;
                    $escaped = true;
                } elseif ($ch === '"') {
                    $inString = false;
                    $topIdx = count($stack) - 1;
                    if ($topIdx >= 0 && $stack[$topIdx]['type'] === 'obj' && $stack[$topIdx]['expectKey']) {
                        // Look ahead to verify colon follows
                        $j = $i + 1;
                        while ($j < $len && ctype_space($json[$j])) {
                            $j++;
                        }
                        if ($j < $len && $json[$j] === ':') {
                            if (isset($stack[$topIdx]['keys'][$buf])) {
                                return true;
                            }
                            $stack[$topIdx]['keys'][$buf] = true;
                            $stack[$topIdx]['expectKey'] = false;
                        }
                    }
                    $buf = '';
                } else {
                    $buf .= $ch;
                }

                continue;
            }

            if ($ch === '"') {
                $inString = true;
                $buf = '';
            } elseif ($ch === '{') {
                $stack[] = ['type' => 'obj', 'keys' => [], 'expectKey' => true];
            } elseif ($ch === '[') {
                $stack[] = ['type' => 'arr', 'keys' => [], 'expectKey' => false];
            } elseif ($ch === '}' || $ch === ']') {
                array_pop($stack);
            } elseif ($ch === ',') {
                $topIdx = count($stack) - 1;
                if ($topIdx >= 0 && $stack[$topIdx]['type'] === 'obj') {
                    $stack[$topIdx]['expectKey'] = true;
                }
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $json
     */
    protected function extractText(array $json): string
    {
        $content = $json['choices'][0]['message']['content'] ?? $json['output_text'] ?? '';
        if (is_string($content)) {
            return trim($content);
        }
        if (is_array($content)) {
            $parts = [];
            foreach ($content as $part) {
                if (is_array($part) && isset($part['text']) && is_string($part['text'])) {
                    $parts[] = $part['text'];
                }
            }

            return trim(implode("\n", $parts));
        }

        return '';
    }

    protected function recordCircuitFailure(): void
    {
        $failures = (int) Cache::get(self::CIRCUIT_FAILURES_KEY, 0) + 1;
        Cache::put(self::CIRCUIT_FAILURES_KEY, $failures, 300);
        if ($failures >= self::CIRCUIT_THRESHOLD) {
            Cache::put(self::CIRCUIT_OPEN_UNTIL_KEY, time() + self::CIRCUIT_COOLDOWN_SECONDS, self::CIRCUIT_COOLDOWN_SECONDS + 10);
        }
    }

    protected function resetCircuit(): void
    {
        Cache::forget(self::CIRCUIT_FAILURES_KEY);
        Cache::forget(self::CIRCUIT_OPEN_UNTIL_KEY);
    }

    /**
     * @return array{ok: bool, raw_text: string, decoded: ?array<string, mixed>, error_code: ?string, provider_request_id: ?string, resolved_model: string, ai_log: ?PalmistryAiLog}
     */
    protected function logAndFail(
        PalmistryRequest $request,
        string $stage,
        string $modelAlias,
        string $promptVersion,
        string $errorCode
    ): array {
        $log = $this->writeAiLog($request->id, $stage, $modelAlias, null, $promptVersion, null, 'FAILED', null, 0, 0, 0, 0.0, $errorCode);

        return [
            'ok' => false,
            'raw_text' => '',
            'decoded' => null,
            'error_code' => $errorCode,
            'provider_request_id' => null,
            'resolved_model' => $modelAlias,
            'ai_log' => $log,
        ];
    }

    protected function writeAiLog(
        ?int $requestId,
        string $stage,
        string $modelAlias,
        ?string $resolvedModel,
        string $promptVersion,
        ?string $providerReqId,
        string $status,
        ?string $finishReason,
        int $inTokens,
        int $outTokens,
        int $latencyMs,
        float $cost,
        ?string $errorCode
    ): PalmistryAiLog {
        return PalmistryAiLog::query()->create([
            'request_id' => $requestId,
            'stage' => $stage,
            'model_alias' => $modelAlias,
            'resolved_model_version' => $resolvedModel,
            'prompt_version' => $promptVersion,
            'provider_request_id' => $providerReqId,
            'status' => $status,
            'finish_reason' => $finishReason,
            'input_tokens' => $inTokens,
            'output_tokens' => $outTokens,
            'latency_ms' => $latencyMs,
            'estimated_cost' => $cost,
            'error_code' => $errorCode,
        ]);
    }
}
