<?php

declare(strict_types=1);

use App\Models\AiChatbotLog;
use App\Models\AiKnowledgeEntry;
use App\Services\Chatbot\ChatbotKnowledgeService;
use App\Services\Chatbot\ProjectChatbotService;
use App\Services\Intelligence\Contracts\LlmProviderInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Cache::flush();
});

function forbidLlmCalls(): void
{
    $provider = Mockery::mock(LlmProviderInterface::class);
    $provider->shouldReceive('providerName')->andReturn('fake');
    $provider->shouldNotReceive('completeChat');
    app()->instance(LlmProviderInterface::class, $provider);
}

function savingEntry(string $title, string $answer, int $priority = 5): AiKnowledgeEntry
{
    return AiKnowledgeEntry::query()->create([
        'category' => 'general',
        'title' => $title,
        'answer' => $answer,
        'keywords' => $title,
        'status' => AiKnowledgeEntry::STATUS_APPROVED,
        'source' => AiKnowledgeEntry::SOURCE_ADMIN,
        'priority' => $priority,
        'is_active' => true,
    ]);
}

test('off topic openers are refused without calling the AI', function (): void {
    forbidLlmCalls();

    $result = app(ProjectChatbotService::class)->ask('Đội nào vô địch bóng đá', null, 'save-junk', '127.0.0.1');

    expect($result['mode'])->toBe(AiChatbotLog::MODE_OUT_OF_SCOPE)
        ->and($result['templates'])->toBe([]);
});

test('greetings and, when enabled, exactly matching approved questions are answered without calling the AI', function (): void {
    config()->set('ai_brain.chat_direct_answer', true);
    forbidLlmCalls();
    savingEntry('Làm sao gửi thiệp cưới qua Zalo?', 'Bạn mở Studio, bấm Chia sẻ rồi chọn Zalo để gửi đường dẫn thiệp.');
    $service = app(ProjectChatbotService::class);

    $greeting = $service->ask('Xin chào Mây', null, 'save-1', '127.0.0.1');
    expect($greeting['reply'])->toContain('Mây');

    $answer = $service->ask('Mình hỏi làm sao gửi thiệp cưới qua Zalo ạ', null, 'save-2', '127.0.0.1');
    expect($answer['reply'])->toContain('bấm Chia sẻ rồi chọn Zalo');

    $log = AiChatbotLog::query()->findOrFail($answer['log_id']);
    expect($log->provider_status)->toBe('direct_answer')
        ->and($log->trace_metadata['prompt_tokens'])->toBe(0);
});

test('knowledge beyond the in-memory limit is still found through the database', function (): void {
    config()->set('ai_brain.chat_index_limit', 100);
    foreach (range(1, 130) as $i) {
        savingEntry("Câu hỏi nền số {$i} về đám cưới", 'Nội dung nền dùng để lấp đầy chỉ mục.', 9);
    }
    $target = savingEntry('Phong bì lì xì phù dâu chuẩn bị thế nào?', 'Chuẩn bị phong bì nhỏ cho từng phù dâu trước giờ đón dâu.', 1);

    $retrieval = app(ChatbotKnowledgeService::class)->retrieve('phong bì lì xì phù dâu');

    expect(array_column($retrieval['knowledge'], 'id'))->toContain($target->id);
});
