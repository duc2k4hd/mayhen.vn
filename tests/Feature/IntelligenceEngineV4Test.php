<?php

declare(strict_types=1);

use App\Models\AiBenchmarkRun;
use App\Models\AiKnowledgeEntry;
use App\Models\AiKnowledgeRelation;
use App\Models\AiLearningTask;
use App\Models\AiResearchClaim;
use App\Models\AiResearchGoal;
use App\Models\AiResearchSource;
use App\Models\AiResearchTopic;
use App\Models\Plan;
use App\Models\User;
use App\Services\Chatbot\ChatbotKnowledgeService;
use App\Services\Intelligence\AdaptiveResourceController;
use App\Services\Intelligence\AiGovernanceService;
use App\Services\Intelligence\Contracts\LlmProviderInterface;
use App\Services\Intelligence\Research\CurriculumEngineService;
use App\Services\Intelligence\Research\MultiAgentResearchService;
use App\Services\Intelligence\V4\KnowledgeBenchmarkService;
use App\Services\Intelligence\V4\LegacyKnowledgeAuditService;
use App\Services\Intelligence\V4\OntologyAndClassificationService;
use App\Services\Intelligence\V4\QualityEvaluationGateService;
use App\Services\Intelligence\V4\TypedKnowledgeGraphService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

function bindV4MockProvider(callable $jsonHandler): void
{
    $fake = new class($jsonHandler) implements LlmProviderInterface
    {
        public int $calls = 0;

        public function __construct(private mixed $jsonHandler) {}

        public function providerName(): string
        {
            return 'v4-mock-provider';
        }

        public function isAvailable(): bool
        {
            return true;
        }

        public function completeChat(array $messages, ?string $model = null, float $temperature = 0.25, int $maxTokens = 400, ?int $timeoutSeconds = null): array
        {
            return ['ok' => true, 'text' => 'Phản hồi an toàn.', 'model' => 'v4/chat', 'status' => 'ok', 'prompt_tokens' => 15, 'completion_tokens' => 10];
        }

        public function completeJson(string $systemPrompt, string $userPrompt, ?string $model = null, float $temperature = 0.2, int $maxTokens = 1600, ?int $timeoutSeconds = null): array
        {
            $this->calls++;

            return ($this->jsonHandler)($systemPrompt, $userPrompt, $model, $this->calls);
        }

        public function listModels(): array
        {
            return ['ok' => true, 'models' => ['v4/draft', 'v4/critic'], 'status' => 'ok'];
        }
    };

    app()->instance(LlmProviderInterface::class, $fake);
}

beforeEach(function () {
    app(AiGovernanceService::class)->updatePolicy([
        'learning_enabled' => true,
        'learning_mode' => 'conservative',
        'learning_daily_token_budget' => 200000,
        'learning_daily_cost_budget' => 100000,
        'external_research_enabled' => true,
        'research_autonomy_level' => 'supervised',
        'allowed_sources' => ['approved_knowledge', 'templates', 'plans', 'client_docs'],
    ]);
});

// Chạy chung cả bộ thì tiến trình test dùng nhiều RAM, bộ điều tiết sẽ tự dừng; nới trần cho test.
beforeEach(function (): void {
    config(['ai_brain.max_memory_mb' => 1024]);
    foreach (array_keys((array) config('ai_brain.modes')) as $mode) {
        config(["ai_brain.modes.{$mode}.max_memory_mb" => 1024]);
    }
});

it('enforces 8 Quality Gates (A-H), caps single-source Wikipedia to partially_supported <= 65, requires >=2 domains for verified, and catches duplicates, trivial noise & contradictions', function () {
    $seeded = app(CurriculumEngineService::class)->ensureVietnamWeddingCurriculum(null);
    $topic = AiResearchTopic::query()->where('goal_id', $seeded['goal_id'])->firstOrFail();

    $wikiSource = AiResearchSource::query()->create([
        'topic_id' => $topic->id,
        'url_hash' => AiResearchSource::hashUrl('https://vi.wikipedia.org/wiki/Le_hang_thuan'),
        'canonical_url' => 'https://vi.wikipedia.org/wiki/Le_hang_thuan',
        'domain' => 'vi.wikipedia.org',
        'source_tier' => 'wikipedia_seed',
        'title' => 'Lễ Hằng thuận',
        'content_hash' => hash('sha256', 'le-hang-thuan-content'),
        'status' => AiResearchSource::STATUS_EXTRACTED,
        'trust_score' => 99, // Cố tình truyền điểm cao để chứng minh Gate hạ về trần 65
    ]);

    $blockedSource = AiResearchSource::query()->create([
        'topic_id' => $topic->id,
        'url_hash' => AiResearchSource::hashUrl('https://spam.example.vn/post'),
        'canonical_url' => 'https://spam.example.vn/post',
        'domain' => 'spam.example.vn',
        'is_blocked' => true,
        'content_hash' => hash('sha256', 'spam-content'),
        'status' => AiResearchSource::STATUS_EXTRACTED,
    ]);

    $gate = app(QualityEvaluationGateService::class);

    // 1. Single-source Wikipedia -> KHÔNG BAO GIỜ là verified, KHÔNG BAO GIỜ > 65 reliability!
    $singleClaim = AiResearchClaim::query()->create([
        'topic_id' => $topic->id,
        'source_id' => $wikiSource->id,
        'claim_hash' => AiResearchClaim::hashClaim('Lễ Hằng thuận là nghi lễ cưới tổ chức tại chùa theo nghi thức Phật giáo Việt Nam'),
        'claim_text' => 'Lễ Hằng thuận là nghi lễ cưới tổ chức tại chùa theo nghi thức Phật giáo Việt Nam.',
        'canonical_statement' => 'Lễ Hằng thuận là nghi lễ cưới tổ chức tại chùa theo nghi thức Phật giáo Việt Nam.',
        'evidence_snippet' => 'Lễ Hằng thuận là nghi lễ cưới được tổ chức trang nghiêm tại chùa theo nghi thức Phật giáo.',
        'independent_sources_count' => 1,
        'source_domains' => ['vi.wikipedia.org'],
        'verification_status' => AiResearchClaim::STATUS_HYPOTHESIS,
    ]);

    $eval1 = $gate->evaluateAtomicClaim($singleClaim, $wikiSource, ['verdict' => 'verify', 'fact_score' => 98], 'autonomous');
    expect($eval1['passed_mandatory_gates'])->toBeTrue();
    expect($eval1['verification_status'])->toBe(AiResearchClaim::STATUS_PARTIALLY_SUPPORTED);
    expect($eval1['approval_status'])->toBe(AiResearchClaim::STATUS_NEEDS_REVIEW);
    expect($eval1['classification']['ontology_domain'])->toBe('vietnamese_wedding_culture');
    expect($eval1['classification']['category'])->toBe('general'); // KHÔNG BAO GIỜ là rsvp!
    expect($eval1['quality_metrics']['source_reliability'])->toBeLessThanOrEqual(65);
    expect($eval1['quality_metrics']['methodology'])->toBe('heuristic_multi_gate_v4_uncalibrated');

    $singleClaim->update([
        'verification_status' => $eval1['verification_status'],
        'ontology_domain' => $eval1['classification']['ontology_domain'],
        'cultural_region' => $eval1['classification']['applicable_region'],
    ]);

    // 2. Multi-source independent corroboration (>= 2 domains) -> Đạt `verified`!
    $multiClaim = AiResearchClaim::query()->create([
        'topic_id' => $topic->id,
        'source_id' => $wikiSource->id,
        'claim_hash' => AiResearchClaim::hashClaim('Lễ ăn hỏi miền Bắc thường chuẩn bị số tráp lẻ như 5, 7 hoặc 9 tráp tùy gia đình'),
        'claim_text' => 'Lễ ăn hỏi miền Bắc thường chuẩn bị số tráp lẻ như 5, 7 hoặc 9 tráp tùy gia đình.',
        'canonical_statement' => 'Lễ ăn hỏi miền Bắc thường chuẩn bị số tráp lẻ như 5, 7 hoặc 9 tráp tùy gia đình.',
        'evidence_snippet' => 'Lễ ăn hỏi miền Bắc thường chuẩn bị 5, 7 hoặc 9 tráp lễ theo điều kiện gia đình.',
        'independent_sources_count' => 2,
        'source_domains' => ['vi.wikipedia.org', 'marry.vn'],
        'verification_status' => AiResearchClaim::STATUS_HYPOTHESIS,
    ]);
    $evalMulti = $gate->evaluateAtomicClaim($multiClaim, $wikiSource, ['verdict' => 'verify'], 'autonomous');
    expect($evalMulti['verification_status'])->toBe(AiResearchClaim::STATUS_VERIFIED);
    expect($evalMulti['approval_status'])->toBe(AiResearchClaim::STATUS_APPROVED_REFERENCE);

    // 3. Gate A: Blocked source -> REJECTED
    $blockedClaim = AiResearchClaim::query()->create([
        'topic_id' => $topic->id,
        'source_id' => $blockedSource->id,
        'claim_hash' => AiResearchClaim::hashClaim('Nội dung từ tên miền bị chặn'),
        'claim_text' => 'Nội dung lễ cưới từ tên miền đã bị Admin chặn khẩn cấp.',
        'evidence_snippet' => 'Nội dung lễ cưới từ tên miền đã bị Admin chặn khẩn cấp.',
        'verification_status' => AiResearchClaim::STATUS_HYPOTHESIS,
    ]);
    expect($gate->evaluateAtomicClaim($blockedClaim, $blockedSource)['verification_status'])->toBe(AiResearchClaim::STATUS_REJECTED);

    // 4. Gate B: Unrelated snippet -> UNVERIFIED
    $ungroundedClaim = AiResearchClaim::query()->create([
        'topic_id' => $topic->id,
        'source_id' => $wikiSource->id,
        'claim_hash' => AiResearchClaim::hashClaim('Phát biểu không khớp bằng chứng'),
        'claim_text' => 'Thiệp cưới điện tử hỗ trợ QR check-in tự động sảnh tiệc sang trọng.',
        'evidence_snippet' => 'Thời tiết mùa thu mát mẻ ở vùng núi cao phía Tây.',
        'verification_status' => AiResearchClaim::STATUS_HYPOTHESIS,
    ]);
    expect($gate->evaluateAtomicClaim($ungroundedClaim, $wikiSource)['verification_status'])->toBe(AiResearchClaim::STATUS_UNVERIFIED);

    // 5. Gate C: Semantic Duplicate -> DUPLICATE
    $dupClaim = AiResearchClaim::query()->create([
        'topic_id' => $topic->id,
        'source_id' => $wikiSource->id,
        'claim_hash' => AiResearchClaim::hashClaim('Lễ Hằng thuận là nghi lễ cưới tổ chức tại chùa theo nghi thức Phật giáo VN'),
        'claim_text' => 'Lễ Hằng thuận là nghi lễ cưới tổ chức tại chùa theo nghi thức Phật giáo VN.',
        'evidence_snippet' => 'Lễ Hằng thuận là nghi lễ cưới tổ chức tại chùa theo nghi thức Phật giáo.',
        'verification_status' => AiResearchClaim::STATUS_HYPOTHESIS,
    ]);
    expect($gate->evaluateAtomicClaim($dupClaim, $wikiSource)['verification_status'])->toBe(AiResearchClaim::STATUS_DUPLICATE);

    // 6. Gate F: Trivial/off-topic (Gmail / gửi hay gởi / Website cơ bản) -> REJECTED
    $trivialClaim = AiResearchClaim::query()->create([
        'topic_id' => $topic->id,
        'source_id' => $wikiSource->id,
        'claim_hash' => AiResearchClaim::hashClaim('Nên viết gửi hay gởi trong tiếng Việt chuẩn'),
        'claim_text' => 'Trong tiếng Việt nên viết gửi hay gởi cho đúng chính tả cơ bản.',
        'evidence_snippet' => 'Nên viết gửi hay gởi trong chính tả tiếng Việt chuẩn.',
        'verification_status' => AiResearchClaim::STATUS_HYPOTHESIS,
    ]);
    $evalTrivial = $gate->evaluateAtomicClaim($trivialClaim, $wikiSource);
    expect($evalTrivial['verification_status'])->toBe(AiResearchClaim::STATUS_REJECTED);
    expect($evalTrivial['rejection_reason'])->toContain('Gate F');

    // 7. Gate E: Contradiction Detection trong cùng vùng miền
    $baseRule = AiResearchClaim::query()->create([
        'topic_id' => $topic->id,
        'source_id' => $wikiSource->id,
        'claim_hash' => AiResearchClaim::hashClaim('Lễ ăn hỏi miền Bắc luôn có tráp trầu cau trong mâm lễ cưới'),
        'claim_text' => 'Lễ ăn hỏi miền Bắc luôn có tráp trầu cau trong mâm lễ cưới truyền thống.',
        'canonical_statement' => 'Lễ ăn hỏi miền Bắc luôn có tráp trầu cau trong mâm lễ cưới truyền thống.',
        'evidence_snippet' => 'Tráp trầu cau luôn có trong lễ ăn hỏi miền Bắc.',
        'ontology_domain' => 'vietnamese_wedding_culture',
        'cultural_region' => 'vietnam_north',
        'verification_status' => AiResearchClaim::STATUS_VERIFIED,
    ]);
    $contradictingClaim = AiResearchClaim::query()->create([
        'topic_id' => $topic->id,
        'source_id' => $wikiSource->id,
        'claim_hash' => AiResearchClaim::hashClaim('Lễ ăn hỏi miền Bắc không có tráp trầu cau trong mâm lễ cưới'),
        'claim_text' => 'Lễ ăn hỏi miền Bắc không có tráp trầu cau trong mâm lễ cưới truyền thống.',
        'canonical_statement' => 'Lễ ăn hỏi miền Bắc không có tráp trầu cau trong mâm lễ cưới truyền thống.',
        'evidence_snippet' => 'Lễ ăn hỏi miền Bắc không có tráp trầu cau trong mâm lễ cưới truyền thống.',
        'verification_status' => AiResearchClaim::STATUS_HYPOTHESIS,
    ]);
    $evalContra = $gate->evaluateAtomicClaim($contradictingClaim, $wikiSource);
    expect($evalContra['verification_status'])->toBe(AiResearchClaim::STATUS_CONTRADICTED);
    expect($evalContra['contradiction_notes'])->toContain('#'.$baseRule->id);
});

it('filters off-topic generic web tools in discovery, prevents misclassification, enforces Typed Graph edge guards, and retrieves Atomic Claims directly while hiding Product Innovation', function () {
    $ontology = app(OntologyAndClassificationService::class);
    $seeded = app(CurriculumEngineService::class)->ensureVietnamWeddingCurriculum(null);
    $goal = AiResearchGoal::query()->findOrFail($seeded['goal_id']);
    $topic = AiResearchTopic::query()->where('goal_id', $goal->id)->firstOrFail();

    // 1. Strict Discovery Relevance Gate: chặn Wix, Squarespace, Google Sites, Gmail, Website sơ đẳng, Shinzen kekkon
    expect($ontology->evaluateDiscoveryRelevance('Tạo website bằng Wix miễn phí', 'Trình tạo web Wix kéo thả', 'https://vi.wix.com/website', 'vi.wix.com', $topic, $goal)['eligible'])->toBeFalse();
    expect($ontology->evaluateDiscoveryRelevance('Squarespace Website Builder', 'Build your site', 'https://www.squarespace.com/templates', 'www.squarespace.com', $topic, $goal)['eligible'])->toBeFalse();
    expect($ontology->evaluateDiscoveryRelevance('Google Sites là gì', 'Tạo trang web nội bộ', 'https://workspace.google.com/products/sites/', 'workspace.google.com', $topic, $goal)['eligible'])->toBeFalse();
    expect($ontology->evaluateDiscoveryRelevance('Hủy gửi email trong Gmail', 'Hướng dẫn Gmail', 'https://support.google.com/mail/answer/2819488', 'support.google.com', $topic, $goal)['eligible'])->toBeFalse();
    expect($ontology->evaluateDiscoveryRelevance('Shinzen kekkon', 'Nghi lễ cưới Thần đạo Nhật Bản', 'https://vi.wikipedia.org/wiki/Shinzen_kekkon', 'vi.wikipedia.org', $topic, $goal)['eligible'])->toBeFalse();
    expect($ontology->evaluateDiscoveryRelevance('Website', 'Website là tập hợp các trang web', 'https://vi.wikipedia.org/wiki/Website', 'vi.wikipedia.org', $topic, $goal)['eligible'])->toBeFalse();
    expect($ontology->evaluateDiscoveryRelevance('Gửi hay gởi đúng chính tả', 'Từ điển tiếng Việt', 'https://nghengu.vn/gui-hay-goi', 'nghengu.vn', $topic, $goal)['eligible'])->toBeFalse();

    // Cho phép bài chuyên ngành thiệp cưới thực thụ
    $goodDisc = $ontology->evaluateDiscoveryRelevance(
        'Xu hướng thiệp cưới điện tử và thiệp cưới online tại Việt Nam',
        'Hướng dẫn thiết kế thiệp cưới điện tử gửi khách mời hiện đại',
        'https://marry.vn/thiep-cuoi-dien-tu-viet-nam',
        'marry.vn',
        $topic,
        $goal
    );
    expect($goodDisc['eligible'])->toBeTrue();
    expect($ontology->classifySourceTier('vi.wikipedia.org', 'wikipedia_api')['max_reliability'])->toBe(65);

    // 2. Semantic Classifier tách rõ 4 Không gian
    $hangThuan = $ontology->classifyKnowledgeRecord('Lễ Hằng thuận là gì?', 'Nghi lễ cưới tại chùa theo Phật giáo.', 'https://vi.wikipedia.org/wiki/Le_hang_thuan', 'vi.wikipedia.org', 'web_research');
    expect($hangThuan['ontology_domain'])->toBe('vietnamese_wedding_culture');
    expect($hangThuan['category'])->toBe('general');
    expect($hangThuan['knowledge_space'])->toBe(AiResearchClaim::SPACE_INDUSTRY_CULTURAL);

    $googleSites = $ontology->classifyKnowledgeRecord('Google Sites hỗ trợ tạo trang web kéo thả', 'Công cụ Google Sites cho phép nhúng Google Drive', 'https://workspace.google.com/sites', 'workspace.google.com', 'web_research');
    expect($googleSites['knowledge_space'])->toBe(AiResearchClaim::SPACE_PRODUCT_INNOVATION);
    expect($googleSites['category'])->not->toBe('templates');

    $shinzen = $ontology->classifyKnowledgeRecord('Lễ cưới Thần đạo Nhật Bản (Shinzen kekkon)', 'Nghi thức cưới tại đền Thần đạo Nhật Bản', 'https://vi.wikipedia.org/wiki/Shinzen_kekkon', 'vi.wikipedia.org', 'web_research');
    expect($shinzen['knowledge_space'])->toBe(AiResearchClaim::SPACE_PRODUCT_INNOVATION);
    expect($shinzen['applicable_region'])->toBe('international_reference');

    // 3. Typed Knowledge Graph: External claim CẤM tự tạo supports_feature (tự hạ thành suggests_improvement!)
    $typedGraph = app(TypedKnowledgeGraphService::class);
    $synced = $typedGraph->syncTypedWeddingOntologyGraph(null);
    expect($synced)->toBeGreaterThanOrEqual(8);

    $extClaim = AiResearchClaim::query()->create([
        'topic_id' => $topic->id,
        'claim_hash' => AiResearchClaim::hashClaim('Lễ ăn hỏi miền Nam thường chọn số tráp chẵn như 6 hoặc 8 mâm quả'),
        'claim_text' => 'Lễ ăn hỏi miền Nam thường chọn số tráp chẵn như 6 hoặc 8 mâm quả biểu trưng cho sự đủ đầy.',
        'canonical_statement' => 'Lễ ăn hỏi miền Nam thường chọn số tráp chẵn như 6 hoặc 8 mâm quả biểu trưng cho sự đủ đầy.',
        'evidence_snippet' => 'Miền Nam phổ biến số mâm quả chẵn 6 hoặc 8 tráp.',
        'knowledge_space' => AiResearchClaim::SPACE_INDUSTRY_CULTURAL,
        'ontology_domain' => 'vietnamese_wedding_culture',
        'cultural_region' => 'vietnam_south',
        'verification_status' => AiResearchClaim::STATUS_VERIFIED,
        'approval_status' => AiResearchClaim::STATUS_APPROVED_REFERENCE,
        'confidence_score' => 80,
    ]);

    $ideaClaim = AiResearchClaim::query()->create([
        'topic_id' => $topic->id,
        'claim_hash' => AiResearchClaim::hashClaim('Ý tưởng nội bộ tích hợp VR phòng tiệc'),
        'claim_text' => 'Đề xuất nội bộ: sau này nên phát triển phòng tiệc VR 3D cho lễ ăn hỏi miền Nam.',
        'canonical_statement' => 'Đề xuất nội bộ: sau này nên phát triển phòng tiệc VR 3D cho lễ ăn hỏi miền Nam.',
        'evidence_snippet' => 'Ý tưởng nội bộ phòng tiệc VR.',
        'knowledge_space' => AiResearchClaim::SPACE_PRODUCT_INNOVATION,
        'ontology_domain' => 'wedding_product_innovation',
        'verification_status' => AiResearchClaim::STATUS_VERIFIED,
        'approval_status' => AiResearchClaim::STATUS_APPROVED_REFERENCE,
    ]);

    $typedGraph->linkVerifiedClaimEdges($extClaim, [
        ['from_label' => 'Tráp chẵn miền Nam', 'relation_type' => 'supports_feature', 'to_label' => 'Tính năng Mây Hẹn', 'description' => 'Cố tình gắn supports_feature từ nguồn web bên ngoài phải bị hạ cấp.'],
    ]);
    $downgradedEdge = AiKnowledgeRelation::query()->where('from_label', 'Tráp chẵn miền Nam')->firstOrFail();
    expect($downgradedEdge->relation_type)->toBe('suggests_improvement');

    // 4. Retrieval trực tiếp Atomic Claims + Typed Graph, đồng thời CÁCH LY tuyệt đối Product Innovation & suggests_improvement!
    AiResearchClaim::clearAtomicClaimCache();
    AiKnowledgeRelation::clearRelationCache();
    $retrieval = app(ChatbotKnowledgeService::class)->retrieve('Lễ ăn hỏi miền Nam thường chuẩn bị bao nhiêu mâm quả tráp chẵn?');

    expect($retrieval['atomic_claims'])->not->toBeEmpty();
    expect($retrieval['evidence_refs'])->toContain('claim:#'.$extClaim->id);
    expect($retrieval['verified_context_text'])->toContain('TRI THỨC NGUYÊN TỬ ĐÃ KIỂM CHỨNG');
    expect($retrieval['verified_context_text'])->toContain('6 hoặc 8 mâm quả');
    expect($retrieval['verified_context_text'])->toContain('--[differs_by_region]-->');
    expect($retrieval['verified_context_text'])->not->toContain('phòng tiệc VR 3D');
    expect($retrieval['verified_context_text'])->not->toContain('suggests_improvement');
});

it('measures real Before/After Knowledge Learning Benchmark across 12 scenarios and detects Regression automatically', function () {
    $benchService = app(KnowledgeBenchmarkService::class);

    // Pha 1: Baseline khi kho tri thức & bảng giá trống
    $baseline = $benchService->runBenchmark('all', AiBenchmarkRun::PHASE_BASELINE, null);
    expect($baseline['total_cases'])->toBe(12);
    expect($baseline['delta_vs_baseline'])->toBeNull();
    expect($baseline['regression_detected'])->toBeFalse();

    // Pha 2: Bổ sung Tri thức Official + Plan + Typed Graph + Atomic Claims
    Plan::query()->create([
        'name' => 'Plus',
        'slug' => 'plus',
        'price' => 199000,
        'duration_days' => 180,
        'max_invitations' => 3,
        'is_active' => true,
        'features' => ['RSVP', 'QR Check-in'],
    ]);
    app(TypedKnowledgeGraphService::class)->syncTypedWeddingOntologyGraph(null);
    AiKnowledgeEntry::query()->create([
        'category' => 'rsvp',
        'knowledge_layer' => AiKnowledgeEntry::LAYER_OFFICIAL_MAYHEN,
        'knowledge_space' => AiResearchClaim::SPACE_OFFICIAL_MAYHEN,
        'ontology_domain' => 'mayhen_product',
        'title' => 'Quản lý khách mời RSVP, đổi số người, giữ chỗ bàn tiệc và QR Check-in trên Mây Hẹn',
        'keywords' => 'rsvp, xac nhan tham du, ban tiec, doi ban, qr check-in, khach moi, zalo, thiep ca nhan hoa, so dien thoai',
        'answer' => 'Cặp đôi có thể cập nhật lại số lượng người đi cùng, xếp hoặc đổi bàn tiệc, giữ chỗ cho khách chưa xác nhận, gửi lại link thiệp cá nhân hóa qua Zalo và hỗ trợ lễ tân tìm tên thủ công nếu khách không dùng mã QR.',
        'source' => AiKnowledgeEntry::SOURCE_ADMIN,
        'status' => AiKnowledgeEntry::STATUS_APPROVED,
        'is_active' => true,
        'trust_score' => 100,
    ]);
    AiKnowledgeEntry::clearKnowledgeCache();

    $after = $benchService->runBenchmark('all', AiBenchmarkRun::PHASE_AFTER_LEARNING, null);
    expect($after['grounded_score'])->toBeGreaterThan($baseline['grounded_score']);
    expect($after['delta_vs_baseline'])->toBeGreaterThan(0);
    expect($after['regression_detected'])->toBeFalse();

    // Pha 3: Mô phỏng suy giảm chất lượng tri thức (tạo baseline cao rồi tắt hết tri thức -> Regression Detector PHẢI báo động!)
    $highBaseline = $benchService->runBenchmark('all', AiBenchmarkRun::PHASE_BASELINE, null);
    expect($highBaseline['grounded_score'])->toBeGreaterThanOrEqual(80.0);

    AiKnowledgeEntry::query()->update(['is_active' => false]);
    AiKnowledgeRelation::query()->update(['is_active' => false]);
    Plan::query()->update(['is_active' => false]);
    AiKnowledgeEntry::clearKnowledgeCache();
    AiKnowledgeRelation::clearRelationCache();

    $regressed = $benchService->runBenchmark('all', AiBenchmarkRun::PHASE_AFTER_LEARNING, null);
    expect($regressed['delta_vs_baseline'])->toBeLessThan(-5.0);
    expect($regressed['regression_detected'])->toBeTrue();
});

it('audits and reclassifies legacy noisy entries safely via dry-run and apply without deleting data and with full version rollback snapshots', function () {
    $official = AiKnowledgeEntry::query()->create([
        'category' => 'pricing',
        'title' => 'Bảng giá gói dịch vụ Mây Hẹn',
        'answer' => 'Gói Free 0đ, gói Plus và Pro theo bảng giá chính thức.',
        'source' => AiKnowledgeEntry::SOURCE_ADMIN,
        'status' => AiKnowledgeEntry::STATUS_APPROVED,
        'is_active' => true,
        'trust_score' => 100,
    ]);
    $hangThuan = AiKnowledgeEntry::query()->create([
        'category' => 'rsvp', // Lỗi phân loại sai thực tế!
        'knowledge_layer' => AiKnowledgeEntry::LAYER_RESEARCH_GENERAL,
        'title' => 'Lễ Hằng thuận trong Phật giáo là gì?',
        'answer' => 'Lễ Hằng thuận là nghi lễ cưới tổ chức tại chùa theo nghi thức Phật giáo.',
        'source' => AiKnowledgeEntry::SOURCE_WEB_RESEARCH,
        'source_url' => 'https://vi.wikipedia.org/wiki/L%E1%BB%85_H%E1%BA%B1ng_thu%E1%BA%ADn',
        'status' => AiKnowledgeEntry::STATUS_APPROVED,
        'is_active' => true,
        'trust_score' => 100, // Điểm ảo 100/100 từ 1 nguồn Wikipedia!
    ]);
    $googleSites = AiKnowledgeEntry::query()->create([
        'category' => 'templates', // Lỗi phân loại sai thực tế!
        'knowledge_layer' => AiKnowledgeEntry::LAYER_RESEARCH_GENERAL,
        'title' => 'Google Sites hỗ trợ tạo website kéo thả miễn phí',
        'answer' => 'Google Sites tích hợp với Google Drive để dựng trang nhanh.',
        'source' => AiKnowledgeEntry::SOURCE_WEB_RESEARCH,
        'source_url' => 'https://workspace.google.com/products/sites/',
        'status' => AiKnowledgeEntry::STATUS_APPROVED,
        'is_active' => true,
        'trust_score' => 100,
    ]);
    $gmailNoise = AiKnowledgeEntry::query()->create([
        'category' => 'general',
        'knowledge_layer' => AiKnowledgeEntry::LAYER_RESEARCH_GENERAL,
        'title' => 'Cách hủy gửi email trên Gmail sau khi bấm gửi',
        'answer' => 'Trên Gmail có thể chọn thời gian hủy gửi email trong cài đặt.',
        'source' => AiKnowledgeEntry::SOURCE_WEB_RESEARCH,
        'source_url' => 'https://support.google.com/mail/answer/2819488',
        'status' => AiKnowledgeEntry::STATUS_APPROVED,
        'is_active' => true,
        'trust_score' => 100,
    ]);

    $audit = app(LegacyKnowledgeAuditService::class);

    // Dry-run không ghi DB
    $dry = $audit->auditAndMigrate(dryRun: true);
    expect($dry['changes_planned'])->toBeGreaterThanOrEqual(4);
    expect($dry['changes_applied'])->toBe(0);
    expect($hangThuan->fresh()->category)->toBe('rsvp');

    // Apply: 0 dòng bị xóa, sửa đúng hết, tạo đủ Version Snapshots!
    $applied = $audit->auditAndMigrate(dryRun: false);
    expect($applied['changes_applied'])->toBeGreaterThanOrEqual(4);
    expect(AiKnowledgeEntry::query()->count())->toBe(4);

    // Kiểm chứng từng trường hợp thực tế
    expect($official->fresh()->knowledge_space)->toBe(AiResearchClaim::SPACE_OFFICIAL_MAYHEN);
    expect($official->fresh()->category)->toBe('pricing');

    expect($hangThuan->fresh()->category)->toBe('general');
    expect($hangThuan->fresh()->ontology_domain)->toBe('vietnamese_wedding_culture');
    expect($hangThuan->fresh()->knowledge_space)->toBe(AiResearchClaim::SPACE_INDUSTRY_CULTURAL);
    expect($hangThuan->fresh()->trust_score)->toBeLessThanOrEqual(65);
    expect($hangThuan->versions()->count())->toBeGreaterThanOrEqual(2);

    expect($googleSites->fresh()->knowledge_space)->toBe(AiResearchClaim::SPACE_PRODUCT_INNOVATION);
    expect($googleSites->fresh()->is_active)->toBeFalse();

    expect($gmailNoise->fresh()->is_outdated)->toBeTrue();
    expect($gmailNoise->fresh()->is_active)->toBeFalse();
});

it('enforces RBAC, calibrated approval scores, emergency controls, and executes all V4 Admin endpoints & CLI commands', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $customer = User::factory()->create(['role' => 'customer']);

    $seeded = app(CurriculumEngineService::class)->ensureVietnamWeddingCurriculum(null);
    $topic = AiResearchTopic::query()->where('goal_id', $seeded['goal_id'])->firstOrFail();

    $source = AiResearchSource::query()->create([
        'topic_id' => $topic->id,
        'url_hash' => AiResearchSource::hashUrl('https://vi.wikipedia.org/wiki/Le_an_hoi_v4'),
        'canonical_url' => 'https://vi.wikipedia.org/wiki/Le_an_hoi_v4',
        'domain' => 'vi.wikipedia.org',
        'source_tier' => 'wikipedia_seed',
        'status' => AiResearchSource::STATUS_EXTRACTED,
        'trust_score' => 65,
    ]);

    $claim = AiResearchClaim::query()->create([
        'topic_id' => $topic->id,
        'source_id' => $source->id,
        'claim_hash' => AiResearchClaim::hashClaim('Lễ ăn hỏi thể hiện sự trân trọng giữa hai gia đình Việt Nam'),
        'claim_text' => 'Lễ ăn hỏi thể hiện sự trân trọng và gắn kết chính thức giữa hai gia đình Việt Nam.',
        'canonical_statement' => 'Lễ ăn hỏi thể hiện sự trân trọng và gắn kết chính thức giữa hai gia đình Việt Nam.',
        'evidence_snippet' => 'Lễ ăn hỏi thể hiện sự gắn kết giữa hai gia đình.',
        'knowledge_space' => AiResearchClaim::SPACE_INDUSTRY_CULTURAL,
        'ontology_domain' => 'vietnamese_wedding_culture',
        'verification_status' => AiResearchClaim::STATUS_PARTIALLY_SUPPORTED,
        'approval_status' => AiResearchClaim::STATUS_NEEDS_REVIEW,
    ]);

    $pendingWikiEntry = AiKnowledgeEntry::query()->create([
        'category' => 'general',
        'knowledge_layer' => AiKnowledgeEntry::LAYER_RESEARCH_GENERAL,
        'knowledge_space' => AiResearchClaim::SPACE_INDUSTRY_CULTURAL,
        'title' => 'Ý nghĩa tráp lễ ăn hỏi',
        'answer' => 'Tráp lễ ăn hỏi thể hiện sự trân trọng của nhà trai đối với nhà gái.',
        'source' => AiKnowledgeEntry::SOURCE_WEB_RESEARCH,
        'source_url' => 'https://vi.wikipedia.org/wiki/Le_an_hoi_v4',
        'status' => AiKnowledgeEntry::STATUS_PENDING,
        'is_active' => false,
        'trust_score' => 60,
    ]);

    $queuedTask = AiLearningTask::query()->create([
        'idempotency_key' => 'v4-test-cancel-task',
        'domain_level' => 3,
        'task_type' => AiLearningTask::TYPE_RESEARCH_DISCOVER,
        'topic' => 'general',
        'status' => AiLearningTask::STATUS_QUEUED,
    ]);

    // 1. RBAC: khách thường bị chặn toàn bộ route V4
    $this->actingAs($customer)->post(route('admin.ai_chatbot.benchmark'))->assertRedirect();
    $this->actingAs($customer)->post(route('admin.ai_chatbot.sources.block', $source))->assertRedirect();
    $this->actingAs($customer)->post(route('admin.ai_chatbot.tasks.cancel_pending'))->assertRedirect();
    expect($source->fresh()->is_blocked)->toBeFalse();
    expect($queuedTask->fresh()->status)->toBe(AiLearningTask::STATUS_QUEUED);

    // 2. Admin duyệt bài 1 nguồn Wikipedia -> KHÔNG ĐƯỢC thổi trust_score lên 100!
    $this->actingAs($admin)
        ->post(route('admin.ai_chatbot.entries.approve', $pendingWikiEntry))
        ->assertRedirect();
    expect($pendingWikiEntry->fresh()->status)->toBe(AiKnowledgeEntry::STATUS_APPROVED);
    expect($pendingWikiEntry->fresh()->trust_score)->toBeLessThanOrEqual(65);

    // 3. Admin duyệt Atomic Claim, chặn nguồn web khẩn cấp, hủy hàng đợi tác vụ chờ, chạy Benchmark V4
    $this->actingAs($admin)->post(route('admin.ai_chatbot.claims.approve', $claim))->assertRedirect();
    expect($claim->fresh()->approval_status)->toBe(AiResearchClaim::STATUS_APPROVED_REFERENCE);

    $this->actingAs($admin)->post(route('admin.ai_chatbot.sources.block', $source))->assertRedirect();
    expect($source->fresh()->is_blocked)->toBeTrue();

    $this->actingAs($admin)->post(route('admin.ai_chatbot.tasks.cancel_pending'))->assertRedirect();
    expect($queuedTask->fresh()->status)->toBe(AiLearningTask::STATUS_SKIPPED);

    $this->actingAs($admin)->post(route('admin.ai_chatbot.benchmark'), ['phase' => 'baseline'])->assertRedirect();
    expect(AiBenchmarkRun::query()->count())->toBe(1);

    // 4. Admin UI render mượt cả 3 tab có khối V4 mới
    $this->actingAs($admin)->get(route('admin.ai_chatbot.index', ['tab' => 'approved']))
        ->assertOk()
        ->assertSee('Chuẩn hóa Ontology');
    $this->actingAs($admin)->get(route('admin.ai_chatbot.index', ['tab' => 'learning']))
        ->assertOk()
        ->assertSee('Atomic Claims V4');
    $this->actingAs($admin)->get(route('admin.ai_chatbot.index', ['tab' => 'quality']))
        ->assertOk()
        ->assertSee('Chạy Benchmark');

    // 5. Toàn bộ CLI V4 hoạt động thành công
    $this->artisan('ai:brain:audit-legacy')->assertSuccessful();
    $this->artisan('ai:brain:benchmark', ['--phase' => 'after_learning'])->assertSuccessful();
    $this->artisan('ai:brain:evaluate', ['--with-benchmark' => true])->assertSuccessful();
    $this->artisan('ai:brain:status')->assertSuccessful();
    $this->artisan('ai:brain:doctor')->assertSuccessful();
});

it('runs full MultiAgentResearchService V4 verification pipeline with 8-Gate evaluation and typed relations without blind topic category inheritance', function () {
    $seeded = app(CurriculumEngineService::class)->ensureVietnamWeddingCurriculum(null);
    // Cố tình đặt topic category = 'rsvp' để chứng minh V4 KHÔNG kế thừa mù 'rsvp' cho bài Lễ Hằng thuận!
    $topic = AiResearchTopic::query()->where('goal_id', $seeded['goal_id'])->firstOrFail();
    $topic->update(['category' => 'rsvp']);

    $wikiSource = AiResearchSource::query()->create([
        'topic_id' => $topic->id,
        'url_hash' => AiResearchSource::hashUrl('https://vi.wikipedia.org/wiki/Le_hang_thuan_pipeline'),
        'canonical_url' => 'https://vi.wikipedia.org/wiki/Le_hang_thuan_pipeline',
        'domain' => 'vi.wikipedia.org',
        'source_tier' => 'wikipedia_seed',
        'content_hash' => hash('sha256', 'le-hang-thuan-pipeline'),
        'status' => AiResearchSource::STATUS_EXTRACTED,
        'trust_score' => 65,
    ]);

    $claim = AiResearchClaim::query()->create([
        'topic_id' => $topic->id,
        'source_id' => $wikiSource->id,
        'claim_hash' => AiResearchClaim::hashClaim('Lễ Hằng thuận là nghi lễ cưới tổ chức tại chùa Phật giáo Việt Nam'),
        'claim_text' => 'Lễ Hằng thuận là nghi lễ cưới tổ chức tại chùa dưới sự chứng minh của chư Tăng Phật giáo.',
        'canonical_statement' => 'Lễ Hằng thuận là nghi lễ cưới tổ chức tại chùa dưới sự chứng minh của chư Tăng Phật giáo.',
        'evidence_snippet' => 'Lễ Hằng thuận là nghi lễ cưới được tổ chức tại chùa dưới sự chứng minh của chư Tăng.',
        'verification_status' => AiResearchClaim::STATUS_HYPOTHESIS,
        'independent_sources_count' => 1,
        'source_domains' => ['vi.wikipedia.org'],
    ]);

    bindV4MockProvider(fn () => [
        'ok' => true,
        'data' => [
            'claim_reviews' => [
                ['claim_id' => $claim->id, 'verdict' => 'verify', 'fact_score' => 97, 'notes' => 'Khớp nguồn'],
            ],
            'distilled_knowledge' => [
                [
                    'title' => 'Lễ Hằng thuận trong cưới hỏi Phật giáo Việt Nam là gì?',
                    'keywords' => 'lễ hằng thuận, đám cưới tại chùa',
                    'answer' => 'Lễ Hằng thuận là nghi lễ cưới trang nghiêm tổ chức tại chùa dưới sự chứng minh của chư Tăng nhằm chúc phúc đôi uyên ương sống hòa thuận.',
                    'knowledge_layer' => 'research_general',
                    'cultural_context' => 'vietnam_general',
                    'source_claim_ids' => [$claim->id],
                ],
            ],
            'relations' => [
                ['from_label' => 'Lễ Hằng thuận', 'relation_type' => 'is_a', 'to_label' => 'Nghi lễ cưới Phật giáo VN', 'description' => 'Lễ Hằng thuận là một nghi thức cưới hỏi Phật giáo tổ chức tại chùa.'],
            ],
        ],
        'raw' => '{}',
        'model' => 'v4/critic',
        'status' => 'ok',
        'prompt_tokens' => 120,
        'completion_tokens' => 100,
    ]);

    $res = app(MultiAgentResearchService::class)->runVerifyAndDistillStep($topic);
    expect($res['ok'])->toBeTrue();
    expect($res['partially_supported'])->toBe(1);
    expect($res['verified'])->toBe(0); // 1 nguồn Wikipedia -> KHÔNG BAO GIỜ là verified!
    expect($res['typed_edges_linked'])->toBe(1);

    $entry = AiKnowledgeEntry::query()->where('source', AiKnowledgeEntry::SOURCE_WEB_RESEARCH)->firstOrFail();
    // Chứng minh KHÔNG bị gán sai vào 'rsvp' dù $topic->category === 'rsvp'!
    expect($entry->category)->toBe('general');
    expect($entry->ontology_domain)->toBe('vietnamese_wedding_culture');
    expect($entry->knowledge_space)->toBe(AiResearchClaim::SPACE_INDUSTRY_CULTURAL);
    expect($entry->trust_score)->toBeLessThanOrEqual(65);
    expect($entry->source_claim_ids)->toContain($claim->id);

    $edge = AiKnowledgeRelation::query()->where('from_label', 'Lễ Hằng thuận')->firstOrFail();
    expect($edge->relation_type)->toBe('is_a');
});

it('auto-recovers from transient failure cooldown instead of permanently locking learning_paused, and falls back to 8-Gate evaluation on Critic request_timeout', function () {
    // Giả lập RAM thấp: khi chạy cả bộ, tiến trình test có thể vượt trần 1GB và che mất nhánh đang kiểm.
    $resources = new class(app(AiGovernanceService::class)) extends AdaptiveResourceController
    {
        public function measureRealMetrics(): array
        {
            return ['memory_mb' => 64.0, 'peak_memory_mb' => 64.0] + parent::measureRealMetrics();
        }
    };
    $gov = app(AiGovernanceService::class);

    // 1. Khi chạm 5 lỗi liên tiếp -> kích hoạt cooldown tự hồi phục (KHÔNG khóa chết learning_paused=true vĩnh viễn!)
    $perm1 = $resources->evaluateStepPermission(20, microtime(true), false, ['consecutive_failures' => 5]);
    expect($perm1['allowed'])->toBeFalse();
    expect($perm1['code'])->toBe('failure_threshold_exceeded');
    expect($gov->getPolicy()['learning_paused'])->toBeFalse();

    // Trong thời gian hạ nhiệt -> trả về failure_cooldown
    $perm2 = $resources->evaluateStepPermission(20, microtime(true), false);
    expect($perm2['allowed'])->toBeFalse();
    expect($perm2['code'])->toBe('failure_cooldown');

    // Khi hết thời gian hạ nhiệt -> TỰ ĐỘNG HỒI PHỤC để tiếp tục train 24/7!
    Cache::put(AdaptiveResourceController::AUTO_COOLDOWN_UNTIL_CACHE_KEY, time() - 5, 60);
    $perm3 = $resources->evaluateStepPermission(20, microtime(true), false);
    expect($perm3['allowed'])->toBeTrue();

    // 2. Khi Critic AI bị request_timeout -> tự động chuyển sang 8-Gate Deterministic Evaluation ở chế độ supervised (không treo pipeline!)
    $seeded = app(CurriculumEngineService::class)->ensureVietnamWeddingCurriculum(null);
    $topic = AiResearchTopic::query()->where('goal_id', $seeded['goal_id'])->firstOrFail();
    $src = AiResearchSource::query()->create([
        'topic_id' => $topic->id,
        'url_hash' => AiResearchSource::hashUrl('https://vi.wikipedia.org/wiki/Le_an_hoi_timeout'),
        'canonical_url' => 'https://vi.wikipedia.org/wiki/Le_an_hoi_timeout',
        'domain' => 'vi.wikipedia.org',
        'source_tier' => 'wikipedia_seed',
        'content_hash' => hash('sha256', 'le-an-hoi-timeout'),
        'status' => AiResearchSource::STATUS_EXTRACTED,
        'trust_score' => 65,
    ]);
    $claim = AiResearchClaim::query()->create([
        'topic_id' => $topic->id,
        'source_id' => $src->id,
        'claim_hash' => AiResearchClaim::hashClaim('Lễ ăn hỏi truyền thống là dịp hai họ chính thức đính hôn'),
        'claim_text' => 'Lễ ăn hỏi truyền thống là dịp hai họ chính thức đính hôn và thống nhất ngày cưới.',
        'canonical_statement' => 'Lễ ăn hỏi truyền thống là dịp hai họ chính thức đính hôn và thống nhất ngày cưới.',
        'evidence_snippet' => 'Lễ ăn hỏi truyền thống là dịp hai họ chính thức đính hôn.',
        'verification_status' => AiResearchClaim::STATUS_HYPOTHESIS,
        'independent_sources_count' => 1,
        'source_domains' => ['vi.wikipedia.org'],
    ]);

    bindV4MockProvider(fn () => [
        'ok' => false,
        'data' => [],
        'raw' => '',
        'model' => 'v4/critic',
        'status' => 'request_timeout',
        'prompt_tokens' => 0,
        'completion_tokens' => 0,
    ]);

    $res = app(MultiAgentResearchService::class)->runVerifyAndDistillStep($topic);
    expect($res['ok'])->toBeTrue();
    expect($claim->fresh()->verification_status)->toBe(AiResearchClaim::STATUS_PARTIALLY_SUPPORTED);
    expect($claim->fresh()->approval_status)->toBe(AiResearchClaim::STATUS_NEEDS_REVIEW);
});
