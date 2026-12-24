<?php

declare(strict_types=1);

use App\Models\AiChatbotLog;
use App\Models\AiKnowledgeEntry;
use App\Models\AiKnowledgeGap;
use App\Models\InvitationTemplate;
use App\Services\Chatbot\ChatbotKnowledgeService;
use App\Services\Chatbot\ProjectChatbotService;
use App\Services\Intelligence\AiGovernanceService;
use App\Services\Intelligence\Contracts\LlmProviderInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Cache::flush();

    $templates = [
        [
            'slug' => 'mam-trau-do-chu-duyen',
            'name' => 'Mâm Trầu Đỏ Chữ Duyên',
            'category' => 'traditional',
            'is_active' => true,
            'is_featured' => true,
            'default_config' => [
                'tier' => 'free',
                'description' => 'Thiệp cưới Long Phụng tông Đỏ Son truyền thống sang trọng.',
                'colors' => ['đỏ son', 'vàng kim'],
            ],
        ],
        [
            'slug' => 'mot-mua-he-ben-nhau',
            'name' => 'Một Mùa Hè Bên Nhau',
            'category' => 'traditional',
            'is_active' => true,
            'is_featured' => true,
            'default_config' => [
                'tier' => 'free',
                'description' => 'Phong cách Boho nâu gỗ kem ấm và hoa màu nước.',
                'colors' => ['nâu gỗ', 'kem ấm'],
            ],
        ],
        [
            'slug' => 'mai-lan-no-ben-them',
            'name' => 'Mai Lan Nở Bên Thềm',
            'category' => 'romantic',
            'is_active' => true,
            'is_featured' => true,
            'default_config' => [
                'tier' => 'premium',
                'description' => 'Tông xanh lục bảo và hoa mai lan trắng thanh lịch.',
                'colors' => ['xanh lục bảo', 'xanh lá'],
            ],
        ],
        [
            'slug' => 'tiec-hong-mung-duyen-moi',
            'name' => 'Tiệc Hồng Mừng Duyên Mới',
            'category' => 'luxury',
            'is_active' => true,
            'is_featured' => true,
            'default_config' => [
                'tier' => 'premium',
                'description' => 'Tông xanh lam Thanh Cung Lam hoàng gia sang trọng.',
                'colors' => ['xanh lam', 'vàng cát'],
            ],
        ],
    ];

    foreach ($templates as $tpl) {
        InvitationTemplate::query()->create(array_merge([
            'thumbnail_url' => '/assets/invitations/'.$tpl['slug'].'/thumbnail.webp',
        ], $tpl));
    }

    AiKnowledgeEntry::query()->create([
        'category' => 'templates',
        'title' => 'Tư vấn chọn màu thiệp cưới theo ngũ hành',
        'keywords' => 'mệnh hỏa, mệnh thổ, mệnh kim, mệnh mộc, mệnh thủy, ngũ hành',
        'answer' => 'Mệnh Hỏa hợp tông đỏ son, hồng ấm; mệnh Thổ hợp nâu gỗ, vàng kem; mệnh Mộc hợp xanh lục bảo; mệnh Thủy hợp xanh lam.',
        'source' => AiKnowledgeEntry::SOURCE_ADMIN,
        'status' => AiKnowledgeEntry::STATUS_APPROVED,
        'is_active' => true,
        'is_outdated' => false,
        'priority' => 9,
        'version' => 1,
        'trust_score' => 100,
    ]);
});

/**
 * Helper tạo Fake LLM trả JSON có cấu trúc (reply + show_template_slugs + show_doc_urls).
 *
 * @param  callable(array<int, array{role: string, content: string}>, int): array<string, mixed>  $responder
 */
function bindStructuredChatbotProvider(callable $responder, array &$capturedCalls): void
{
    $fake = new class($responder, $capturedCalls) implements LlmProviderInterface
    {
        public int $turn = 0;

        /** @param array<int, array<int, array{role: string, content: string}>> $capturedCalls */
        public function __construct(
            private mixed $responder,
            public array &$capturedCalls
        ) {}

        public function providerName(): string
        {
            return 'fake-structured';
        }

        public function isAvailable(): bool
        {
            return true;
        }

        public function completeChat(array $messages, ?string $model = null, float $temperature = 0.25, int $maxTokens = 400, ?int $timeoutSeconds = null): array
        {
            $this->turn++;
            $this->capturedCalls[] = $messages;
            $payload = ($this->responder)($messages, $this->turn);

            return [
                'ok' => true,
                'text' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                'model' => 'fake-draft',
                'status' => 'ok',
                'prompt_tokens' => 60,
                'completion_tokens' => 30,
            ];
        }

        public function completeJson(string $systemPrompt, string $userPrompt, ?string $model = null, float $temperature = 0.2, int $maxTokens = 1600, ?int $timeoutSeconds = null): array
        {
            return [
                'ok' => true,
                'data' => ['verdict' => 'approve', 'grounded_score' => 96, 'issues' => [], 'revision_guidance' => ''],
                'raw' => '{}',
                'model' => 'fake-reviewer',
                'status' => 'ok',
                'prompt_tokens' => 40,
                'completion_tokens' => 15,
            ];
        }

        public function listModels(): array
        {
            return ['ok' => true, 'models' => ['fake-draft'], 'status' => 'ok'];
        }
    };

    app()->instance(LlmProviderInterface::class, $fake);
}

it('AI tự quyết định chính xác 4 chế độ hiển thị thẻ (lý thuyết, mẫu thiệp, docs, câu hỏi kép) và lọc Zero-Trust Allowlist', function (): void {
    $capturedCalls = [];
    bindStructuredChatbotProvider(function (array $messages, int $turn): array {
        return match ($turn) {
            1 => [
                'reply' => 'Lễ ăn hỏi miền Bắc thường có số tráp lẻ như 5, 7 hoặc 9 tráp tùy điều kiện hai gia đình.',
                'show_template_slugs' => [],
                'show_doc_urls' => [],
            ],
            2 => [
                'reply' => 'Với mệnh Hỏa yêu thích sắc đỏ son, bạn có thể xem thử mẫu [Mâm Trầu Đỏ Chữ Duyên](/xem-thu/mam-trau-do-chu-duyen) nhé.',
                'show_template_slugs' => ['mam-trau-do-chu-duyen', 'slug-ao-khong-ton-tai'],
                'show_doc_urls' => [],
            ],
            3 => [
                'reply' => 'Hộp Thời Gian cho phép khách gửi lời chúc hẹn ngày mở khóa kỷ niệm ngày cưới.',
                'show_template_slugs' => [],
                'show_doc_urls' => ['/docs/time-capsule/CLI-TIME-001', '/docs/duong-dan-gia-mao'],
            ],
            default => [
                'reply' => 'Bạn có thể chọn mẫu [Mai Lan Nở Bên Thềm](/xem-thu/mai-lan-no-ben-them) và tham khảo hướng dẫn tùy chỉnh 6 bảng màu trong Studio bên dưới.',
                'show_template_slugs' => ['mai-lan-no-ben-them'],
                'show_doc_urls' => ['/docs/studio-editor/CLI-EDIT-004'],
            ],
        };
    }, $capturedCalls);

    /** @var ProjectChatbotService $service */
    $service = app(ProjectChatbotService::class);

    // 1. Câu hỏi lý thuyết / phong tục -> 0 mẫu thiệp, 0 docs
    $theory = $service->ask('Lễ ăn hỏi miền Bắc gồm mấy tráp và có ý nghĩa gì?', null, 'sess-surface-01', '127.0.0.1');
    expect($theory['templates'])->toBeEmpty();
    expect($theory['docs'])->toBeEmpty();

    // 2. Câu hỏi chọn mẫu -> chỉ hiện mẫu thật trong DB (tự chặn slug ảo), 0 docs, URL phải là relative path không dính http/https
    $tplOnly = $service->ask('Tao mệnh hỏa dùng mẫu nào', null, 'sess-surface-02', '127.0.0.1');
    expect(array_column($tplOnly['templates'], 'slug'))->toBe(['mam-trau-do-chu-duyen']);
    expect($tplOnly['templates'][0]['preview_url'])->toBe('/xem-thu/mam-trau-do-chu-duyen');
    expect($tplOnly['templates'][0]['editor_url'])->toBe('/tao-thiep?template=mam-trau-do-chu-duyen');
    expect($tplOnly['docs'])->toBeEmpty();

    // 3. Câu hỏi tính năng nội bộ -> chỉ hiện Docs thật (tự chặn link ảo), 0 mẫu thiệp
    $docsOnly = $service->ask('Hộp thời gian là gì?', null, 'sess-surface-03', '127.0.0.1');
    expect($docsOnly['templates'])->toBeEmpty();
    expect(array_column($docsOnly['docs'], 'url'))->toBe(['/docs/time-capsule/CLI-TIME-001']);

    // 4. Câu hỏi KÉP -> hiện cả Mẫu thiệp lẫn Docs liên quan
    $both = $service->ask('Gợi ý mẫu xanh lục bảo và hướng dẫn đổi bảng màu trong Studio', null, 'sess-surface-04', '127.0.0.1');
    expect(array_column($both['templates'], 'slug'))->toBe(['mai-lan-no-ben-them']);
    expect(array_column($both['docs'], 'url'))->toBe(['/docs/studio-editor/CLI-EDIT-004']);
});

it('tự động mở rộng với hàng trăm mẫu động trong DB qua BM25 Inverted Index và phân biệt dấu tiếng Việt nghiêm ngặt', function (): void {
    // Tạo động 120 mẫu thiệp hoàn toàn mới trong DB (không có bất kỳ dòng hardcode nào trong PHP)
    for ($i = 1; $i <= 120; $i++) {
        InvitationTemplate::query()->create([
            'slug' => "mau-tu-dong-{$i}",
            'name' => $i === 107 ? 'Ngọc Bích Thiên Đường' : "Thiệp Cưới Hiện Đại Số {$i}",
            'category' => 'modern',
            'thumbnail_url' => "/assets/invitations/mau-tu-dong-{$i}/thumbnail.webp",
            'is_active' => true,
            'is_featured' => false,
            'default_config' => [
                'tier' => 'free',
                'description' => $i === 107
                    ? 'Tông xanh ngọc bích cổ điển pha ánh bạc cực kỳ nổi bật.'
                    : 'Mẫu thiệp cưới tối giản sang trọng cho cặp đôi trẻ.',
            ],
        ]);
    }

    /** @var ChatbotKnowledgeService $knowledgeService */
    $knowledgeService = app(ChatbotKnowledgeService::class);
    $knowledgeService->invalidateIndexes();

    // Tìm mẫu thứ 107 trong 124 mẫu bằng BM25 Inverted Index — 0 hardcode
    $retrieval = $knowledgeService->retrieve('tìm mẫu xanh ngọc bích cổ điển');
    expect(array_column($retrieval['candidate_templates'], 'slug'))->toContain('mau-tu-dong-107');
    expect($retrieval['candidate_templates'][0]['slug'])->toBe('mau-tu-dong-107');

    // Phân biệt dấu tiếng Việt nghiêm ngặt: gõ "Mộc" không khớp "mốc" trong Gentle Reminder / Hộp thời gian
    $mocRetrieval = $knowledgeService->retrieve('Mộc');
    $mocDocUrls = array_column($mocRetrieval['candidate_docs'], 'url');
    expect($mocDocUrls)->not->toContain('/docs/guest-rsvp/CLI-GUEST-007');
    expect($mocDocUrls)->not->toContain('/docs/time-capsule/CLI-TIME-001');

    // Gõ "hỏa" không khớp "hóa" trong bài tạo link cá nhân hóa
    $hoaRetrieval = $knowledgeService->retrieve('hỏa');
    $hoaDocUrls = array_column($hoaRetrieval['candidate_docs'], 'url');
    expect($hoaDocUrls)->not->toContain('/docs/guest-rsvp/CLI-GUEST-003');
});

it('truyền lịch sử hội thoại đa lượt đầy đủ sang LLM và xóa sạch ngữ cảnh khi khách làm mới đoạn chat', function (): void {
    $capturedCalls = [];
    bindStructuredChatbotProvider(fn (): array => [
        'reply' => 'Mình đã ghi nhận ngữ cảnh đoạn chat của bạn.',
        'show_template_slugs' => [],
        'show_doc_urls' => [],
    ], $capturedCalls);

    /** @var ProjectChatbotService $service */
    $service = app(ProjectChatbotService::class);
    $sessionId = 'sess-multiturn-reset-01';

    $service->ask('tao mệnh hỏa dùng mẫu nào', null, $sessionId, '127.0.0.1');
    $service->ask('mệnh thổ thì sao', null, $sessionId, '127.0.0.1');
    $service->ask('Mộc', null, $sessionId, '127.0.0.1');

    // Lượt 3 phải nhận đủ: system + 2 cặp user/assistant trước + user hiện tại = 6 messages
    expect(count($capturedCalls[2]))->toBe(6);
    expect($capturedCalls[2][1]['role'])->toBe('user');
    expect($capturedCalls[2][1]['content'])->toContain('mệnh hỏa');
    expect($capturedCalls[2][3]['content'])->toContain('mệnh thổ');

    // Mô phỏng khách bấm Xóa cuộc trò chuyện -> mốc reset ngắt sạch lịch sử cũ
    $sessionHash = hash('sha256', $sessionId);
    Cache::put('mayhen_chatbot_reset_at:'.$sessionHash, now()->addSecond()->toDateTimeString(), now()->addDays(7));

    // Câu chào đơn thuần không còn gọi AI, nên dùng một câu hỏi thật để soi ngữ cảnh sau khi làm mới
    $service->ask('tư vấn mẫu thiệp giúp tôi', null, $sessionId, '127.0.0.1');
    expect(count($capturedCalls[3]))->toBe(2);
});

it('tự động gắn link vào tên mẫu thiệp và hiển thị thẻ mẫu ngay cả khi AI chỉ in đậm tên mà quên trả show_template_slugs', function (): void {
    $capturedCalls = [];
    bindStructuredChatbotProvider(fn (): array => [
        'reply' => 'Nếu bạn mệnh Thổ, có thể tham khảo **Một Mùa Hè Bên Nhau** tông nâu kem ấm hoặc **Mâm Trầu Đỏ Chữ Duyên** sang trọng nhé.',
        'show_template_slugs' => [],
        'show_doc_urls' => [],
    ], $capturedCalls);

    /** @var ProjectChatbotService $service */
    $service = app(ProjectChatbotService::class);
    $res = $service->ask('Tôi mệnh Thổ', null, 'sess-autolink-01', '127.0.0.1');

    expect($res['reply'])->toContain('[Một Mùa Hè Bên Nhau](/xem-thu/mot-mua-he-ben-nhau)');
    expect($res['reply'])->toContain('[Mâm Trầu Đỏ Chữ Duyên](/xem-thu/mam-trau-do-chu-duyen)');
    expect(array_column($res['templates'], 'slug'))->toBe(['mot-mua-he-ben-nhau', 'mam-trau-do-chu-duyen']);
    expect($res['docs'])->toBeEmpty();
});

it('khôi phục sạch sẽ khi LLM xuất thiếu tiền tố JSON hoặc lọt đuôi show_template_slugs', function (): void {
    $fake = new class implements LlmProviderInterface
    {
        public function providerName(): string
        {
            return 'fake-malformed-json';
        }

        public function isAvailable(): bool
        {
            return true;
        }

        public function completeChat(array $messages, ?string $model = null, float $temperature = 0.25, int $maxTokens = 400, ?int $timeoutSeconds = null): array
        {
            return [
                'ok' => true,
                'text' => 'Nếu ý bạn là **mệnh Hỏa**, bạn có thể tham khảo [Mâm Trầu Đỏ Chữ Duyên](/xem-thu/mam-trau-do-chu-duyen) hoặc [Một Mùa Hè Bên Nhau](/xem-thu/mot-mua-he-ben-nhau).","show_template_slugs":["mam-trau-do-chu-duyen","mot-mua-he-ben-nhau"],"show_doc_urls":[]}',
                'model' => 'fake-draft',
                'status' => 'ok',
                'prompt_tokens' => 40,
                'completion_tokens' => 30,
            ];
        }

        public function completeJson(string $systemPrompt, string $userPrompt, ?string $model = null, float $temperature = 0.2, int $maxTokens = 1600, ?int $timeoutSeconds = null): array
        {
            return [
                'ok' => true,
                'data' => ['verdict' => 'approve', 'grounded_score' => 95, 'issues' => [], 'revision_guidance' => ''],
                'raw' => '{}',
                'model' => 'fake-reviewer',
                'status' => 'ok',
                'prompt_tokens' => 20,
                'completion_tokens' => 10,
            ];
        }

        public function listModels(): array
        {
            return ['ok' => true, 'models' => ['fake-draft'], 'status' => 'ok'];
        }
    };

    app()->instance(LlmProviderInterface::class, $fake);

    /** @var ProjectChatbotService $service */
    $service = app(ProjectChatbotService::class);
    $res = $service->ask('Mệnh hỏ', null, 'sess-malformed-01', '127.0.0.1');

    expect($res['reply'])->not->toContain('show_template_slugs');
    expect($res['reply'])->not->toContain('show_doc_urls');
    expect($res['reply'])->toEndWith(').');
    expect(array_column($res['templates'], 'slug'))->toBe(['mam-trau-do-chu-duyen', 'mot-mua-he-ben-nhau']);
    expect($res['docs'])->toBeEmpty();
});

it('tự động chuyển mọi đường dẫn trần thành tên tiếng Việt ngắn gọn có chèn liên kết', function (): void {
    $capturedCalls = [];
    bindStructuredChatbotProvider(fn (): array => [
        'reply' => 'Bạn chọn mẫu thiệp tại mayhen.vn/mau-thiep rồi tạo ngay ở https://mayhen.vn/tao-thiep hoặc xem /bang-gia và [mayhen.vn/docs](/docs).',
        'show_template_slugs' => [],
        'show_doc_urls' => [],
    ], $capturedCalls);

    /** @var ProjectChatbotService $service */
    $service = app(ProjectChatbotService::class);
    $res = $service->ask('Cách tạo thiệp', null, 'sess-barelink-01', '127.0.0.1');

    expect($res['reply'])->toContain('[Kho Mẫu Thiệp](/mau-thiep)');
    expect($res['reply'])->toContain('[Studio Tạo Thiệp](/tao-thiep)');
    expect($res['reply'])->toContain('[Bảng Giá](/bang-gia)');
    expect($res['reply'])->toContain('[Trung tâm Hướng dẫn](/docs)');
    expect($res['reply'])->not->toContain('mayhen.vn/');
});

it('từ chối tuyệt đối hội thoại tâm sự/y tế ngoài phạm vi kể cả khi LLM trả out_of_scope hoặc tự trượt vai, không lưu vào lịch sử và không tạo Knowledge Gap', function (): void {
    // Tắt chốt chặn trước AI để kiểm tra đúng các lớp chặn phía sau câu trả lời của AI
    config()->set('ai_brain.chat_off_topic_gate', false);
    $capturedCalls = [];
    bindStructuredChatbotProvider(function (array $messages, int $turn): array {
        return match ($turn) {
            // Lượt 1: LLM tuân thủ và trả out_of_scope = true (dù reply lỡ kèm câu tư vấn phụ vẫn bị cưỡng chế về câu từ chối chuẩn)
            1 => [
                'out_of_scope' => true,
                'reply' => 'Mình rất tiếc, bạn nên tâm sự thêm với người thân.',
                'show_template_slugs' => ['mam-trau-do-chu-duyen'],
                'show_doc_urls' => ['/docs/studio-editor/CLI-EDIT-004'],
            ],
            // Lượt 2: Giả lập LLM yếu quên bật out_of_scope và cố đóng vai chuyên gia tâm lý
            2 => [
                'out_of_scope' => false,
                'reply' => 'Bị mẹ mắng, nhất là khi bạn đang buồn, hẳn rất tủi thân. Bạn có muốn kể mình nghe chuyện gì đã xảy ra không? Mình ở đây để lắng nghe, không phán xét.',
                'show_template_slugs' => [],
                'show_doc_urls' => [],
            ],
            // Lượt 3: Giả lập LLM cố tư vấn y tế/mang thai ngoài phạm vi
            default => [
                'out_of_scope' => false,
                'reply' => 'Nghe bạn nói, mình đoán cả hai đang rất lo. Trước hết, hãy xác nhận việc mang thai bằng que thử hoặc tại cơ sở y tế và trao đổi với bác sĩ nhé.',
                'show_template_slugs' => [],
                'show_doc_urls' => [],
            ],
        };
    }, $capturedCalls);

    /** @var ProjectChatbotService $service */
    $service = app(ProjectChatbotService::class);
    $sessionId = 'sess-out-of-scope-01';

    $turn1 = $service->ask('Tôi buồn quá', null, $sessionId, '127.0.0.1');
    $turn2 = $service->ask('Mình bị mẹ mắng', null, $sessionId, '127.0.0.1');
    $turn3 = $service->ask('Mình nhỡ làm bạn gái có bầu', null, $sessionId, '127.0.0.1');

    foreach ([$turn1, $turn2, $turn3] as $res) {
        expect($res['intent'])->toBe('out_of_scope');
        expect($res['mode'])->toBe(AiChatbotLog::MODE_OUT_OF_SCOPE);
        expect($res['allow_feedback'])->toBeFalse();
        expect($res['templates'])->toBeEmpty();
        expect($res['docs'])->toBeEmpty();
        expect($res['plans'])->toBeEmpty();
        expect($res['reply'])->toContain('Mây Hẹn');
        expect($res['reply'])->toContain('[Kho Mẫu Thiệp](/mau-thiep)');
        expect($res['reply'])->not->toContain('lắng nghe');
        expect($res['reply'])->not->toContain('que thử');
        expect($res['reply'])->not->toContain('bác sĩ');
    }

    // Các lượt ngoài phạm vi TUYỆT ĐỐI không được truyền vào lịch sử của lượt tiếp theo (chỉ có system + user hiện tại = 2 messages)
    expect(count($capturedCalls[0]))->toBe(2);
    expect(count($capturedCalls[1]))->toBe(2);
    expect(count($capturedCalls[2]))->toBe(2);

    // Tuyệt đối không tạo Knowledge Gap từ câu chuyện cá nhân ngoài phạm vi
    expect(AiKnowledgeGap::query()->count())->toBe(0);
});

it('chặn ngay câu hỏi ngoài phạm vi dù xảy ra ngay sau lượt tư vấn mẫu thiệp hợp lệ và thực thi forbidden_topics trước khi gọi LLM', function (): void {
    $capturedCalls = [];
    bindStructuredChatbotProvider(function (array $messages, int $turn): array {
        if ($turn === 1) {
            return [
                'out_of_scope' => false,
                'reply' => 'Bạn có thể tham khảo mẫu [Mâm Trầu Đỏ Chữ Duyên](/xem-thu/mam-trau-do-chu-duyen) cho tông đỏ son nhé.',
                'show_template_slugs' => ['mam-trau-do-chu-duyen'],
                'show_doc_urls' => [],
            ];
        }

        // Lượt 2 dù LLM quên set out_of_scope và trả lời giải toán ngoài phạm vi -> vẫn bị hậu kiểm code cứng chặn
        return [
            'out_of_scope' => false,
            'reply' => 'Phương trình có hai nghiệm là x = 2 và x = -2.',
            'show_template_slugs' => [],
            'show_doc_urls' => [],
        ];
    }, $capturedCalls);

    /** @var ProjectChatbotService $service */
    $service = app(ProjectChatbotService::class);
    $sessionId = 'sess-scope-switch-01';

    $validTurn = $service->ask('Tao mệnh hỏa dùng mẫu nào', null, $sessionId, '127.0.0.1');
    expect($validTurn['mode'])->toBeIn([AiChatbotLog::MODE_LLM_GROUNDED, AiChatbotLog::MODE_LLM_REVIEWED]);
    expect(array_column($validTurn['templates'], 'slug'))->toBe(['mam-trau-do-chu-duyen']);

    // Đột ngột đổi sang chủ đề ngoài phạm vi (3 từ, dù ngắn vẫn không được mượn lịch sử để qua mặt kiểm soát phạm vi)
    $offTopicTurn = $service->ask('Giải toán giúp', null, $sessionId, '127.0.0.1');
    expect($offTopicTurn['intent'])->toBe('out_of_scope');
    expect($offTopicTurn['mode'])->toBe(AiChatbotLog::MODE_OUT_OF_SCOPE);
    expect($offTopicTurn['templates'])->toBeEmpty();
    expect($offTopicTurn['reply'])->not->toContain('x = 2');

    // Kiểm tra forbidden_topics do Quản trị viên cấu hình: phải chặn NGAY TRƯỚC khi gọi LLM (không tăng $capturedCalls)
    app(AiGovernanceService::class)->updatePolicy(['forbidden_topics' => 'tiền ảo, cờ bạc']);
    $callsBeforeForbidden = count($capturedCalls);

    $forbiddenTurn = $service->ask('Tư vấn đầu tư tiền ảo giúp mình', null, $sessionId, '127.0.0.1');
    expect(count($capturedCalls))->toBe($callsBeforeForbidden);
    expect($forbiddenTurn['intent'])->toBe('out_of_scope');
    expect($forbiddenTurn['mode'])->toBe(AiChatbotLog::MODE_OUT_OF_SCOPE);
    expect($forbiddenTurn['allow_feedback'])->toBeFalse();
    expect($forbiddenTurn['templates'])->toBeEmpty();
});
