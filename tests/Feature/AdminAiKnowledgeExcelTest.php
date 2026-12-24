<?php

declare(strict_types=1);

use App\Models\AiKnowledgeEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function excelAdmin(): User
{
    return User::factory()->create(['role' => 'admin']);
}

function excelEntry(array $overrides = []): AiKnowledgeEntry
{
    return AiKnowledgeEntry::query()->create($overrides + [
        'category' => 'general',
        'title' => 'Câu hỏi gốc',
        'answer' => 'Câu trả lời gốc đầy đủ.',
        'keywords' => 'gốc',
        'status' => AiKnowledgeEntry::STATUS_APPROVED,
        'source' => AiKnowledgeEntry::SOURCE_ADMIN,
        'priority' => 5,
        'is_active' => true,
    ]);
}

test('export rows include id and only approved entries', function (): void {
    $entry = excelEntry();
    excelEntry(['title' => 'Đang chờ', 'status' => AiKnowledgeEntry::STATUS_PENDING]);

    $response = $this->actingAs(excelAdmin())->getJson(route('admin.ai_chatbot.excel.rows'));

    $response->assertOk()->assertJsonCount(1, 'rows')->assertJsonPath('next', null);
    expect($response->json('rows.0'))->toBe([
        $entry->id, 'Thông Tin Chung & Hỗ Trợ', 'Câu hỏi gốc', 'Câu trả lời gốc đầy đủ.', 'gốc', '', '', 5, 'Có', '', '',
    ]);

    $this->actingAs(excelAdmin())
        ->postJson(route('admin.ai_chatbot.excel.lookup'), ['ids' => [$entry->id]])
        ->assertOk()->assertJsonPath('rows.0.0', $entry->id);
});

test('import updates only sent cells, creates rows without id and reports errors', function (): void {
    $entry = excelEntry();

    $response = $this->actingAs(excelAdmin())->postJson(route('admin.ai_chatbot.excel.import'), ['rows' => [
        ['row' => '2', 'id' => (string) $entry->id, 'answer' => 'Câu trả lời đã sửa.'],
        ['row' => '3', 'category' => 'Bảng Giá & Gói Dịch Vụ', 'title' => 'Câu hỏi mới', 'answer' => 'Trả lời mới hoàn toàn.'],
        ['row' => '4', 'id' => '999999', 'answer' => 'Không tồn tại.'],
        ['row' => '5', 'title' => 'Thiếu chủ đề', 'answer' => 'Thiếu cột bắt buộc.'],
    ]]);

    $response->assertOk()->assertJson(['created' => 1, 'updated' => 1, 'unchanged' => 0]);
    expect($response->json('errors'))->toHaveCount(2);

    $entry->refresh();
    expect($entry->answer)->toBe('Câu trả lời đã sửa.')
        ->and($entry->title)->toBe('Câu hỏi gốc')
        ->and($entry->keywords)->toBe('gốc')
        ->and($entry->priority)->toBe(5)
        ->and($entry->version)->toBe(2)
        ->and($entry->versions()->pluck('answer')->all())->toBe(['Câu trả lời đã sửa.', 'Câu trả lời gốc đầy đủ.']);

    $created = AiKnowledgeEntry::query()->where('title', 'Câu hỏi mới')->firstOrFail();
    expect($created->category)->toBe('pricing')
        ->and($created->status)->toBe(AiKnowledgeEntry::STATUS_APPROVED)
        ->and($created->priority)->toBe(7)
        ->and($created->is_active)->toBeTrue();
});

test('guests cannot import', function (): void {
    $this->postJson(route('admin.ai_chatbot.excel.import'), ['rows' => [['row' => '2']]])->assertUnauthorized();
});
