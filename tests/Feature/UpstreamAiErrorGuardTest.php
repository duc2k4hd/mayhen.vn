<?php

use App\Models\AiChatbotLog;
use App\Services\Chatbot\AiChatbotAbuseGuardService;
use App\Services\Chatbot\ChatbotProviderClient;
use App\Services\Chatbot\ProjectChatbotService;
use App\Services\Intelligence\AiGovernanceService;
use App\Services\Intelligence\Contracts\LlmProviderInterface;
use App\Services\Intelligence\NineRouterProviderAdapter;
use App\Services\Intelligence\ScopedToolAiGuardService;
use App\Services\Intelligence\SecurityPolicyGate;
use App\Services\Intelligence\UpstreamAiErrorDetector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('upstream error detector catches disguised HTTP 200 provider errors without false positives', function () {
    $shouldBlock = [
        'Claude Sonnet 4.6 is no longer available. Please switch to Claude Sonnet 5.5.',
        'The model `claude-3-5-sonnet-20241022` has been deprecated and is no longer supported.',
        'Please switch to GPT-5 or another model.',
        'Error: Rate limit exceeded for requests per minute. Please try again later.',
        '[Error]: Insufficient quota. Your credit balance is too low to access the Anthropic API.',
        'API Error: Invalid API key provided.',
        'Model not found: claude-sonnet-4.6',
        'No available providers for model my-combo',
        'All providers failed after 3 retries.',
        'HTTP 503 Service Unavailable - upstream connect error',
        'Gateway timeout while calling OpenAI API',
        'Maximum context length exceeded (128000 tokens).',
        'You do not have access to this model.',
        'Request failed with status code 429: Too Many Requests',
        'Account suspended due to billing limit.',
        '9Router error: failed to route upstream backend (ECONNREFUSED)',
    ];

    foreach ($shouldBlock as $sample) {
        expect(UpstreamAiErrorDetector::detectInText($sample))
            ->not->toBeNull("Expected upstream error to be detected: {$sample}");
    }

    // Payload HTTP 200 chứa error envelope hoặc trang HTML lỗi
    expect(UpstreamAiErrorDetector::detectInPayload(['error' => ['message' => 'Model deprecated']]))->not->toBeNull();
    expect(UpstreamAiErrorDetector::detectInPayload(['status' => 'error']))->not->toBeNull();
    expect(UpstreamAiErrorDetector::detectInPayload(['success' => false]))->not->toBeNull();
    expect(UpstreamAiErrorDetector::detectInPayload([], '<!DOCTYPE html><html><head><title>502 Bad Gateway</title></head></html>'))->not->toBeNull();

    // Không bắt nhầm bất kỳ câu trả lời tiếng Việt hợp lệ nào của Mây Hẹn
    $shouldAllow = [
        'Xin chào bạn! Mình là Trợ lý AI của Mây Hẹn, rất vui được hỗ trợ bạn chọn mẫu thiệp cưới online phù hợp.',
        'Bạn có thể trải nghiệm miễn phí trọn đời với Gói Free, hoặc nâng cấp Gói Plus (99.000đ) và Gói Pro (199.000đ) tại [Bảng Giá](/bang-gia).',
        'Gợi ý phong cách Quiet Luxury sang trọng với mẫu [Hạnh Phúc Mang Tên Chúng Mình](/xem-thu/hanh-phuc-mang-ten-chung-minh) cực kỳ tôn ảnh cưới.',
        'Khi chụp ảnh pre-wedding, hai bạn có thể chọn concept tối giản để giữ bố cục trang bìa thiệp thật tinh tế.',
        'Dạ bạn chỉ cần bấm vào mục Khách mời để theo dõi trạng thái RSVP và tải mã VietQR mừng cưới trực tiếp ạ.',
    ];

    foreach ($shouldAllow as $safeText) {
        expect(UpstreamAiErrorDetector::detectInText($safeText))
            ->toBeNull("Unexpected false positive for safe text: {$safeText}");
    }
});

test('chatbot never leaks Claude Sonnet deprecation notice to customers and falls back cleanly in Vietnamese', function () {
    config()->set('ai_brain.chat_small_talk', false);
    config()->set('services.ninerouter.enabled', true);
    config()->set('services.ninerouter.base_url', 'http://fake-ninerouter.local/v1');
    config()->set('services.ninerouter.model', 'my-combo');
    config()->set('services.ninerouter.reviewer_model', 'my-combo');
    Cache::flush();

    // Mô phỏng đúng sự cố thực tế: 9Router trả HTTP 200 OK nhưng content là câu báo model hết hạn
    Http::fake([
        'http://fake-ninerouter.local/v1/chat/completions' => Http::response([
            'id' => 'chatcmpl-soft-err',
            'choices' => [[
                'message' => [
                    'role' => 'assistant',
                    'content' => 'Claude Sonnet 4.6 is no longer available. Please switch to Claude Sonnet 5.5.',
                ],
                'finish_reason' => 'stop',
            ]],
            'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 14],
        ], 200),
    ]);

    /** @var ProjectChatbotService $chatbot */
    $chatbot = app(ProjectChatbotService::class);
    $result = $chatbot->ask('Xin chào', null, 'sess-claude-err-1', '127.0.0.1');

    expect($result['reply'])
        ->not->toContain('Claude')
        ->not->toContain('Sonnet')
        ->not->toContain('no longer available')
        ->toContain('Xin chào');

    expect($result['mode'])->not->toBe(AiChatbotLog::MODE_LLM_GROUNDED);

    $log = AiChatbotLog::query()->findOrFail($result['log_id']);
    expect($log->bot_reply)->not->toContain('Claude Sonnet');
    expect($log->provider_status)->toContain('upstream_soft_error');
    // Khách hàng vô tội tuyệt đối không bị đánh dấu vi phạm Abuse Guard khi lỗi thuộc về nhà cung cấp AI
    expect(app(AiChatbotAbuseGuardService::class)->isStepFailure($result))->toBeFalse();
});

test('ninerouter automatically retries combo or fails over to healthy fallback model on HTTP 200 soft error', function () {
    config()->set('ai_brain.chat_small_talk', false);
    config()->set('services.ninerouter.enabled', true);
    config()->set('services.ninerouter.base_url', 'http://fake-ninerouter.local/v1');
    config()->set('services.ninerouter.model', 'my-combo');
    config()->set('services.ninerouter.reviewer_model', 'my-combo');
    Cache::flush();

    // Lần 1 combo dính nhánh Claude Sonnet 4.6 hết hạn (HTTP 200) -> Lần 2 xoay vòng sang nhánh khỏe và trả JSON chuẩn!
    Http::fake([
        'http://fake-ninerouter.local/v1/chat/completions' => Http::sequence()
            ->push([
                'choices' => [[
                    'message' => [
                        'role' => 'assistant',
                        'content' => 'Claude Sonnet 4.6 is no longer available. Please switch to Claude Sonnet 5.5.',
                    ],
                    'finish_reason' => 'stop',
                ]],
            ], 200)
            ->push([
                'choices' => [[
                    'message' => [
                        'role' => 'assistant',
                        'content' => '{"out_of_scope":false,"reply":"Chào bạn! Mình là Trợ lý AI Mây Hẹn, bạn đang muốn xem mẫu thiệp cưới phong cách nào ạ?","show_template_slugs":[],"show_doc_urls":[]}',
                    ],
                    'finish_reason' => 'stop',
                ]],
            ], 200),
    ]);

    /** @var ProjectChatbotService $chatbot */
    $chatbot = app(ProjectChatbotService::class);
    $result = $chatbot->ask('Xin chào', null, 'sess-combo-retry', '127.0.0.1');

    expect($result['reply'])->toContain('Mây đến từ Mây Hẹn');
    expect($result['reply'])->not->toContain('Claude Sonnet');
    expect($result['mode'])->toBe(AiChatbotLog::MODE_LLM_GROUNDED);
});

test('admin model diagnostic flags deprecated HTTP 200 model as failed instead of ok', function () {
    config()->set('services.ninerouter.enabled', true);
    config()->set('services.ninerouter.base_url', 'http://fake-ninerouter.local/v1');
    Cache::flush();

    Http::fake([
        'http://fake-ninerouter.local/v1/models' => Http::response(['data' => [['id' => 'claude-sonnet-4.6']]], 200),
        'http://fake-ninerouter.local/v1/chat/completions' => Http::response([
            'choices' => [[
                'message' => [
                    'content' => 'Claude Sonnet 4.6 is no longer available. Please switch to Claude Sonnet 5.5.',
                ],
            ]],
        ], 200),
    ]);

    /** @var NineRouterProviderAdapter $adapter */
    $adapter = app(NineRouterProviderAdapter::class);
    $diag = $adapter->diagnoseConnection('http://fake-ninerouter.local/v1', 'test-key', 'claude-sonnet-4.6', 'claude-sonnet-4.6');

    expect($diag['ok'])->toBeFalse();
    expect($diag['draft_check']['ok'])->toBeFalse();
    expect($diag['draft_check']['message'])->toContain('ngừng hỗ trợ');
});

test('policy gate, chatbot provider client and scoped tool guard all reject leaked upstream errors and strip poisoned history', function () {
    $leaked = 'Claude Sonnet 4.6 is no longer available. Please switch to Claude Sonnet 5.5.';

    // 1. SecurityPolicyGate (chốt chặn cuối toàn hệ thống)
    /** @var SecurityPolicyGate $gate */
    $gate = app(SecurityPolicyGate::class);
    $gateRes = $gate->inspectFinalOutput($leaked, 'Mây Hẹn thiệp cưới online');
    expect($gateRes['safe'])->toBeFalse();
    expect($gateRes['flags'])->toContain('upstream:provider_error_leak');

    // 2. ScopedToolAiGuardService (chốt chặn 7 công cụ Hỏi Sâu AI)
    /** @var ScopedToolAiGuardService $scopedGuard */
    $scopedGuard = app(ScopedToolAiGuardService::class);
    $scopedRes = $scopedGuard->verifyScopedOutput($leaked, 'Cung Mệnh Tử Vi', 'tuvi', ['Cung Mệnh']);
    expect($scopedRes['safe'])->toBeFalse();
    expect($scopedRes['clean_answer'])->toBe('');

    // 3. ChatbotProviderClient chặn kể cả khi một mock/adapter khác trả ok=true kèm text lỗi
    $fakeProvider = new class implements LlmProviderInterface
    {
        public function providerName(): string
        {
            return 'mock';
        }

        public function isAvailable(): bool
        {
            return true;
        }

        public function completeChat(array $messages, ?string $model = null, float $temperature = 0.25, int $maxTokens = 400, ?int $timeoutSeconds = null): array
        {
            return [
                'ok' => true,
                'text' => 'Claude Sonnet 4.6 is no longer available. Please switch to Claude Sonnet 5.5.',
                'model' => 'claude-sonnet-4.6',
                'status' => 'ok',
                'prompt_tokens' => 10,
                'completion_tokens' => 14,
            ];
        }

        public function completeJson(string $systemPrompt, string $userPrompt, ?string $model = null, float $temperature = 0.2, int $maxTokens = 1600, ?int $timeoutSeconds = null): array
        {
            return ['ok' => false, 'data' => [], 'raw' => '', 'model' => 'mock', 'status' => 'error', 'prompt_tokens' => 0, 'completion_tokens' => 0];
        }

        public function listModels(): array
        {
            return ['ok' => true, 'models' => [], 'status' => 'ok'];
        }
    };

    $client = new ChatbotProviderClient($fakeProvider, app(AiGovernanceService::class));
    $synth = $client->synthesize('Xin chào', 'Dữ liệu Mây Hẹn', [], null, 'greeting', true);
    expect($synth['ok'])->toBeFalse();
    expect($synth['text'])->toBe('');

    // 4. Lịch sử hội thoại bị nhiễm câu lỗi cũ trong DB tự động bị loại bỏ khỏi prompt gửi lên LLM
    $sessionHash = hash('sha256', 'sess-poisoned-hist');
    AiChatbotLog::query()->create([
        'session_hash' => $sessionHash,
        'user_message' => 'Xin chào',
        'bot_reply' => $leaked,
        'intent' => 'greeting',
        'response_mode' => AiChatbotLog::MODE_LLM_GROUNDED,
        'provider_status' => 'ok',
    ]);

    config()->set('services.ninerouter.enabled', true);
    config()->set('services.ninerouter.base_url', 'http://fake-ninerouter.local/v1');
    config()->set('services.ninerouter.model', 'healthy-model');
    config()->set('services.ninerouter.reviewer_model', 'healthy-model');
    Cache::flush();

    $capturedMessages = [];
    Http::fake([
        'http://fake-ninerouter.local/v1/chat/completions' => function ($request) use (&$capturedMessages) {
            $capturedMessages = $request->data()['messages'] ?? [];

            return Http::response([
                'choices' => [[
                    'message' => [
                        'content' => '{"out_of_scope":false,"reply":"Xin chào bạn, Mây Hẹn sẵn sàng tư vấn mẫu thiệp cưới nhé!","show_template_slugs":[],"show_doc_urls":[]}',
                    ],
                ]],
            ], 200);
        },
    ]);

    app(ProjectChatbotService::class)->ask('Cho mình xem mẫu thiệp đẹp', null, 'sess-poisoned-hist', '127.0.0.1');
    $serializedSent = json_encode($capturedMessages, JSON_UNESCAPED_UNICODE);
    expect($serializedSent)->not->toContain('Claude Sonnet 4.6');
});
