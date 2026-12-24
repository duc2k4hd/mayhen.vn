<?php

declare(strict_types=1);

use App\Models\AiKnowledgeEntry;
use App\Models\AiKnowledgeGap;
use App\Models\AiKnowledgeRelation;
use App\Models\AiLearningCheckpoint;
use App\Models\AiLearningTask;
use App\Models\InvitationTemplate;
use App\Models\Plan;
use App\Models\User;
use App\Services\Chatbot\ChatbotKnowledgeService;
use App\Services\Chatbot\ProjectChatbotService;
use App\Services\Intelligence\AdaptiveResourceController;
use App\Services\Intelligence\AiGovernanceService;
use App\Services\Intelligence\AutonomousBrainWorkerService;
use App\Services\Intelligence\Contracts\LlmProviderInterface;
use App\Services\Intelligence\DataRetentionService;
use App\Services\Intelligence\IncrementalDiscoveryService;
use App\Services\Intelligence\KnowledgeGraphService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function bindV2FakeProvider(callable $jsonHandler, ?callable $chatHandler = null, string $providerName = 'v2-provider-alpha'): void
{
    $fake = new class($jsonHandler, $chatHandler, $providerName) implements LlmProviderInterface
    {
        public int $jsonCalls = 0;

        public int $chatCalls = 0;

        public function __construct(
            private mixed $jsonHandler,
            private mixed $chatHandler,
            private string $providerName
        ) {}

        public function providerName(): string
        {
            return $this->providerName;
        }

        public function isAvailable(): bool
        {
            return true;
        }

        public function completeChat(array $messages, ?string $model = null, float $temperature = 0.25, int $maxTokens = 400, ?int $timeoutSeconds = null): array
        {
            $this->chatCalls++;
            if ($this->chatHandler !== null) {
                return ($this->chatHandler)($messages, $model, $this->chatCalls);
            }

            return ['ok' => true, 'text' => 'Phản hồi mẫu an toàn từ Mây Hẹn.', 'model' => 'fake/chat', 'status' => 'ok', 'prompt_tokens' => 40, 'completion_tokens' => 20];
        }

        public function completeJson(string $systemPrompt, string $userPrompt, ?string $model = null, float $temperature = 0.2, int $maxTokens = 1600, ?int $timeoutSeconds = null): array
        {
            $this->jsonCalls++;

            return ($this->jsonHandler)($systemPrompt, $userPrompt, $model, $this->jsonCalls, $timeoutSeconds);
        }

        public function listModels(): array
        {
            return ['ok' => true, 'models' => ['fake/draft', 'fake/critic'], 'status' => 'ok'];
        }
    };

    app()->instance(LlmProviderInterface::class, $fake);
}

beforeEach(function () {
    InvitationTemplate::query()->create([
        'name' => 'Hạc Bạch Trao Duyên',
        'slug' => 'hac-bach-trao-duyen',
        'category' => 'traditional',
        'thumbnail_url' => '/assets/client/images/sample.webp',
        'default_config' => ['tier' => 'free', 'description' => 'Mẫu thiệp cưới cổ điển sang trọng'],
        'is_active' => true,
        'is_featured' => true,
    ]);

    Plan::query()->create([
        'name' => 'Gói Tiêu Chuẩn',
        'slug' => 'standard',
        'price' => 199000,
        'duration_days' => 90,
        'description' => 'Mở khóa toàn bộ tính năng RSVP, bàn tiệc và QR Check-in',
        'is_active' => true,
    ]);

    AiKnowledgeEntry::query()->create([
        'category' => 'general',
        'domain_level' => 0,
        'title' => 'Mây Hẹn là nền tảng gì?',
        'keywords' => 'mây hẹn, thiệp cưới online',
        'answer' => 'Mây Hẹn là nền tảng tạo thiệp cưới điện tử cao cấp giúp cặp đôi gửi thiệp qua Zalo, quản lý RSVP và check-in QR dễ dàng.',
        'source' => AiKnowledgeEntry::SOURCE_ADMIN,
        'source_type' => 'admin_authored',
        'status' => AiKnowledgeEntry::STATUS_APPROVED,
        'is_active' => true,
        'is_outdated' => false,
        'priority' => 9,
        'version' => 1,
        'trust_score' => 100,
    ]);
});

// Chạy chung cả bộ thì tiến trình test dùng nhiều RAM, bộ điều tiết sẽ tự dừng; nới trần cho test.
beforeEach(function (): void {
    config(['ai_brain.max_memory_mb' => 1024]);
    foreach (array_keys((array) config('ai_brain.modes')) as $mode) {
        config(["ai_brain.modes.{$mode}.max_memory_mb" => 1024]);
    }
});

it('enforces safe-by-default disabled learning and zero budget blocking until Admin configures positive limits', function () {
    // Độc lập với .env cục bộ của lập trình viên: kiểm chứng cấu hình mặc định an toàn
    config([
        'ai_brain.learning_enabled' => false,
        'ai_brain.daily_token_budget' => 0,
        'ai_brain.daily_cost_budget' => 0,
    ]);
    Cache::forget(AiGovernanceService::CACHE_KEY);

    $gov = app(AiGovernanceService::class);
    $opDefault = $gov->isLearningOperational(false);
    expect($opDefault['allowed'])->toBeFalse();
    expect($opDefault['code'])->toBe('learning_disabled');

    // Bật learning nhưng giữ budget = 0 -> PHẢI chặn LLM (0 = chặn, không hiểu là vô hạn!)
    $gov->updatePolicy([
        'learning_enabled' => true,
        'learning_mode' => 'conservative',
        'learning_daily_token_budget' => 0,
        'learning_daily_cost_budget' => 0,
        'allowed_sources' => ['approved_knowledge', 'templates', 'plans', 'client_docs'],
    ]);

    $budgetCheck = $gov->hasRemainingLearningBudget();
    expect($budgetCheck['allowed'])->toBeFalse();
    expect($budgetCheck['code'])->toBe('token_budget_zero');
});

it('runs incremental discovery with dry-run safety, zero duplicate tasks on re-scan, and no infinite fake tasks', function () {
    $discovery = app(IncrementalDiscoveryService::class);

    // 1. Dry-run KHÔNG được ghi bất kỳ task hoặc checkpoint nào vào DB
    $dry = $discovery->discover(dryRun: true);
    expect($dry['dry_run'])->toBeTrue();
    expect($dry['tasks_planned'])->toBeGreaterThan(0);
    expect($dry['tasks_enqueued'])->toBe(0);
    expect(AiLearningTask::query()->count())->toBe(0);
    expect(AiLearningCheckpoint::query()->count())->toBe(0);

    // 2. Chạy thật lần 1 -> tạo task idempotent & lưu checkpoint
    $run1 = $discovery->discover(dryRun: false);
    expect($run1['tasks_enqueued'])->toBeGreaterThan(0);
    $initialTasks = AiLearningTask::query()->count();
    $initialCheckpoints = AiLearningCheckpoint::query()->count();
    expect($initialCheckpoints)->toBeGreaterThan(0);

    // 3. Chạy lại lần 2 khi dữ liệu không đổi -> tạo ĐÚNG 0 task mới (không tạo bản ghi giả vô hạn)
    $run2 = $discovery->discover(dryRun: false);
    expect($run2['tasks_enqueued'])->toBe(0);
    expect(AiLearningTask::query()->count())->toBe($initialTasks);
});

it('prevents overlapping cron runs, recovers killed workers from stale locks, and keeps DB transactions closed on LLM timeout', function () {
    $gov = app(AiGovernanceService::class);
    $gov->updatePolicy([
        'learning_enabled' => true,
        'learning_mode' => 'conservative',
        'learning_daily_token_budget' => 100000,
        'learning_daily_cost_budget' => 50000,
        'allowed_sources' => ['approved_knowledge', 'templates', 'plans', 'client_docs'],
    ]);

    $worker = app(AutonomousBrainWorkerService::class);

    // 1. Giả lập Cron chạy trùng khi khóa đang bị tiến trình khác giữ -> bỏ qua an toàn
    $heldLock = Cache::lock(AutonomousBrainWorkerService::WORKER_LOCK_KEY, 60);
    expect($heldLock->get())->toBeTrue();
    $overlapRes = $worker->runSingleCycle(20, 2, 'cron-overlap-test');
    expect($overlapRes['status'])->toBe('locked_overlap');
    expect($overlapRes['tasks_processed'])->toBe(0);
    $heldLock->release();

    // 2. Giả lập worker bị kill giữa job (task kẹt ở processing quá 120s) -> tự động khôi phục về queued
    $staleTask = AiLearningTask::query()->create([
        'idempotency_key' => 'stale-recovery-test',
        'domain_level' => 2,
        'task_type' => AiLearningTask::TYPE_BUILD_GRAPH_RELATION,
        'topic' => 'general',
        'priority' => 9,
        'status' => AiLearningTask::STATUS_PROCESSING,
        'attempts' => 1,
        'max_attempts' => 3,
        'locked_by' => 'dead-worker-pid-999',
        'locked_at' => now()->subMinutes(5),
        'fencing_token' => 1,
    ]);
    $recovered = $worker->recoverStaleProcessingTasks(120);
    expect($recovered)->toBe(1);
    expect($staleTask->fresh()->status)->toBe(AiLearningTask::STATUS_QUEUED);

    // 3. Giả lập LLM provider timeout -> KHÔNG để lại transaction DB treo, task tự retry backoff
    bindV2FakeProvider(
        jsonHandler: fn () => ['ok' => false, 'data' => [], 'raw' => '', 'model' => 'fake/draft', 'status' => 'connection_error', 'prompt_tokens' => 0, 'completion_tokens' => 0]
    );
    $timeoutTask = AiLearningTask::query()->create([
        'idempotency_key' => 'timeout-safety-test',
        'domain_level' => 0,
        'task_type' => AiLearningTask::TYPE_LEARN_DOMAIN_MODULE,
        'topic' => 'pricing',
        'priority' => 10,
        'status' => AiLearningTask::STATUS_QUEUED,
        'attempts' => 0,
        'max_attempts' => 3,
        'payload' => ['source_key' => 'internal:plans:l0', 'per_topic' => 1],
    ]);

    $txBefore = DB::transactionLevel();
    $resTimeout = $worker->runSingleCycle(20, 1, 'timeout-test-worker');
    expect(DB::transactionLevel())->toBe($txBefore);
    expect($timeoutTask->fresh()->status)->toBe(AiLearningTask::STATUS_QUEUED);
    expect($timeoutTask->fresh()->attempts)->toBe(1);
    expect($timeoutTask->fresh()->next_retry_at)->not->toBeNull();
});

it('rejects candidates lacking verified internal evidence or with fabricated prices even when both Teacher and Critic agree', function () {
    $gov = app(AiGovernanceService::class);
    $gov->updatePolicy([
        'learning_enabled' => true,
        'learning_mode' => 'conservative',
        'learning_daily_token_budget' => 100000,
        'learning_daily_cost_budget' => 50000,
        'allowed_sources' => ['approved_knowledge', 'templates', 'plans', 'client_docs'],
    ]);

    bindV2FakeProvider(
        jsonHandler: function ($sys, $user, $model, $callNo) {
            if ($callNo === 1) {
                return [
                    'ok' => true,
                    'data' => [
                        'candidates' => [
                            // Ứng viên 0: Không có evidence_refs hợp lệ dù Teacher & Critic cùng đồng ý!
                            [
                                'title' => 'Mây Hẹn có tặng dịch vụ chụp ảnh cưới miễn phí không?',
                                'keywords' => 'chụp ảnh cưới miễn phí',
                                'answer' => 'Mây Hẹn tặng gói chụp ảnh cưới ngoại cảnh cho khách hàng đăng ký sớm.',
                                'template_slug' => null,
                                'doc_url' => null,
                                'evidence_refs' => [],
                            ],
                            // Ứng viên 1: Nguồn ngoài Internet -> bị Internal-Only Policy chặn!
                            [
                                'title' => 'Chi phí tổ chức đám cưới trung bình ở đối thủ là bao nhiêu?',
                                'keywords' => 'đối thủ, ngoài hệ thống',
                                'answer' => 'Theo tham khảo bên ngoài, chi phí là 500.000đ mỗi thiệp cưới online.',
                                'template_slug' => null,
                                'doc_url' => null,
                                'evidence_refs' => ['https://competitor.example/pricing'],
                            ],
                            // Ứng viên 2: Có bằng chứng thật, khớp bảng giá thật 199.000đ -> Đạt chuẩn vào hàng đợi Pending!
                            [
                                'title' => 'Gói Tiêu Chuẩn trên Mây Hẹn có giá bao nhiêu và gồm gì?',
                                'keywords' => 'gói tiêu chuẩn, 199000, rsvp, qr check-in',
                                'answer' => 'Gói Tiêu Chuẩn có giá 199.000đ trong 90 ngày, mở khóa đầy đủ RSVP, sơ đồ bàn tiệc và QR Check-in. Bạn xem chi tiết tại [Bảng Giá](/bang-gia) nhé!',
                                'template_slug' => null,
                                'doc_url' => null,
                                'evidence_refs' => ['plan:Gói Tiêu Chuẩn'],
                            ],
                        ],
                    ],
                    'raw' => '{}',
                    'model' => 'v2/teacher',
                    'status' => 'ok',
                    'prompt_tokens' => 150,
                    'completion_tokens' => 120,
                ];
            }

            // Critic đồng ý sai cho cả 3 ứng viên -> Deterministic Evidence Gate PHẢI chặn #0 và #1!
            return [
                'ok' => true,
                'data' => [
                    'reviews' => [
                        ['index' => 0, 'passed' => true, 'fact_score' => 95, 'has_contradiction' => false, 'reason' => 'Đồng ý sai không nguồn'],
                        ['index' => 1, 'passed' => true, 'fact_score' => 92, 'has_contradiction' => false, 'reason' => 'Đồng ý sai nguồn ngoài'],
                        ['index' => 2, 'passed' => true, 'fact_score' => 96, 'has_contradiction' => false, 'reason' => 'Khớp bảng giá thật 199.000đ'],
                    ],
                ],
                'raw' => '{}',
                'model' => 'v2/critic',
                'status' => 'ok',
                'prompt_tokens' => 120,
                'completion_tokens' => 80,
            ];
        }
    );

    AiLearningTask::query()->create([
        'idempotency_key' => 'evidence-gate-test-task',
        'domain_level' => 0,
        'task_type' => AiLearningTask::TYPE_LEARN_DOMAIN_MODULE,
        'topic' => 'pricing',
        'priority' => 10,
        'status' => AiLearningTask::STATUS_QUEUED,
        'payload' => ['source_key' => 'internal:plans:l0', 'per_topic' => 3],
    ]);

    $res = app(AutonomousBrainWorkerService::class)->runSingleCycle(20, 1, 'evidence-test-worker');
    expect($res['ok'])->toBeTrue();
    expect($res['candidates_created'])->toBe(1);

    $pending = AiKnowledgeEntry::query()->where('status', AiKnowledgeEntry::STATUS_PENDING)->get();
    expect($pending)->toHaveCount(1);
    expect($pending->first()->title)->toContain('Gói Tiêu Chuẩn');
    expect($pending->first()->is_active)->toBeFalse(); // Không bao giờ tự duyệt
    expect($pending->first()->source_type)->toBe('verified_internal');
    expect($pending->first()->content_hash)->not->toBeEmpty();
});

it('protects production traffic & business queues, auto-pauses on resource exhaustion, and obeys immediate PAUSE ALL AI LEARNING', function () {
    $gov = app(AiGovernanceService::class);
    $gov->updatePolicy([
        'learning_enabled' => true,
        'learning_mode' => 'conservative',
        'learning_daily_token_budget' => 100000,
        'learning_daily_cost_budget' => 50000,
        'learning_max_memory_mb' => 128,
        'learning_auto_pause' => true,
        'allowed_sources' => ['approved_knowledge', 'templates', 'plans', 'client_docs'],
    ]);

    $resources = app(AdaptiveResourceController::class);

    // 1. Khi queue nghiệp vụ tồn đọng (payment/email/RSVP) -> AI Learning phải nhường ngay
    $backlogPerm = $resources->evaluateStepPermission(20, microtime(true), false, ['business_queue_backlog' => 35]);
    expect($backlogPerm['allowed'])->toBeFalse();
    expect($backlogPerm['code'])->toBe('business_queue_backlog');

    // 2. Khi khách thật đang chat -> AI Learning phải nhường ngay
    $trafficPerm = $resources->evaluateStepPermission(20, microtime(true), false, ['client_chat_active' => true]);
    expect($trafficPerm['allowed'])->toBeFalse();
    expect($trafficPerm['code'])->toBe('client_traffic_priority');

    // 3. Khi RAM vượt ngưỡng -> tự động dừng & kích hoạt Auto-Pause
    $memPerm = $resources->evaluateStepPermission(20, microtime(true), false, ['memory_mb' => 160.0]);
    expect($memPerm['allowed'])->toBeFalse();
    expect($memPerm['code'])->toBe('memory_limit_reached');
    expect($gov->getPolicy()['learning_paused'])->toBeTrue();

    // 4. Gỡ pause rồi kích hoạt PAUSE ALL AI LEARNING -> Worker dừng ngay lập tức, Chatbot thật vẫn phục vụ khách bình thường!
    $gov->setLearningPaused(false);
    $gov->setLearningPaused(true, null, 'Kiểm tra nút dừng khẩn cấp');

    $workerRes = app(AutonomousBrainWorkerService::class)->runSingleCycle(20, 2, 'pause-check-worker');
    expect($workerRes['status'])->toBe('learning_paused');
    expect($workerRes['tasks_processed'])->toBe(0);

    // Chatbot real-time vẫn hoạt động không gián đoạn khi AI Learning đang Pause
    config()->set('ai_brain.chat_direct_answer', false);
    bindV2FakeProvider(
        jsonHandler: fn () => ['ok' => true, 'data' => ['verdict' => 'approve', 'grounded_score' => 95, 'issues' => [], 'revision_guidance' => ''], 'raw' => '{}', 'model' => 'fake/critic', 'status' => 'ok', 'prompt_tokens' => 20, 'completion_tokens' => 10],
        chatHandler: fn () => ['ok' => true, 'text' => 'Mây Hẹn giúp bạn tạo thiệp cưới online và gửi nhanh qua Zalo tại [Studio Tạo Thiệp](/tao-thiep).', 'model' => 'fake/chat', 'status' => 'ok', 'prompt_tokens' => 30, 'completion_tokens' => 20]
    );
    $chatRes = app(ProjectChatbotService::class)->ask('Mây Hẹn là nền tảng gì?', null, 'sess-live-ok', '127.0.0.1');
    expect($chatRes['reply'])->toContain('Studio Tạo Thiệp');
});

it('builds relational Knowledge Graph L2, deduplicates gaps, prunes bloat safely, and preserves knowledge across provider swaps', function () {
    // 1. Đồng bộ Knowledge Graph L2 và kiểm chứng Chatbot retrieval nhận được quan hệ liên kết
    $synced = app(KnowledgeGraphService::class)->syncVerifiedCoreRelations(null);
    expect($synced)->toBeGreaterThanOrEqual(8);
    expect(AiKnowledgeRelation::query()->activeApproved()->count())->toBe($synced);

    $retrieval = app(ChatbotKnowledgeService::class)->retrieve('Khách mời xác nhận RSVP rồi xếp bàn tiệc và quét mã QR check-in thế nào?');
    expect($retrieval['relations'])->not->toBeEmpty();
    expect($retrieval['verified_context_text'])->toContain('MỐI QUAN HỆ TÍNH NĂNG LIÊN KẾT');

    // 2. Xóa / Đánh dấu lỗi thời tri thức -> lập tức biến mất khỏi retrieval
    $entry = AiKnowledgeEntry::query()->firstOrFail();
    $entry->delete();
    $afterDelete = app(ChatbotKnowledgeService::class)->retrieve('Mây Hẹn là nền tảng gì?');
    expect(collect($afterDelete['knowledge'])->pluck('id')->all())->not->toContain($entry->id);

    // 3. Chống phình DB: 1 câu hỏi lặp lại 25 lần -> chỉ lưu ĐÚNG 1 dòng AiKnowledgeGap với occurrence_count = 25
    for ($i = 0; $i < 25; $i++) {
        AiKnowledgeGap::recordGap('Thiệp cưới có hỗ trợ tích hợp livestream youtube không?', 'general', 3);
    }
    expect(AiKnowledgeGap::query()->count())->toBe(1);
    expect(AiKnowledgeGap::query()->first()->occurrence_count)->toBe(25);

    // 4. DataRetentionService dọn candidate hết hạn, trùng content_hash và task cũ, KHÔNG chạm tri thức đã duyệt
    $approvedKeep = AiKnowledgeEntry::query()->create([
        'category' => 'pricing',
        'title' => 'Tri thức đã duyệt cần giữ',
        'answer' => 'Thông tin chính thức không được xóa tự động.',
        'source' => AiKnowledgeEntry::SOURCE_ADMIN,
        'status' => AiKnowledgeEntry::STATUS_APPROVED,
        'is_active' => true,
    ]);
    AiKnowledgeEntry::query()->create([
        'category' => 'pricing',
        'title' => 'Candidate hết hạn',
        'answer' => 'Ứng viên cũ cần dọn.',
        'source' => AiKnowledgeEntry::SOURCE_AI_SELF_TRAIN,
        'status' => AiKnowledgeEntry::STATUS_PENDING,
        'is_active' => false,
        'expires_at' => now()->subDay(),
    ]);
    $dupHash = hash('sha256', 'dup-test-hash');
    AiKnowledgeEntry::query()->create([
        'category' => 'docs', 'title' => 'Trùng A', 'content_hash' => $dupHash, 'answer' => 'Nội dung trùng lặp',
        'source' => AiKnowledgeEntry::SOURCE_AI_SELF_TRAIN, 'status' => AiKnowledgeEntry::STATUS_PENDING, 'is_active' => false,
    ]);
    AiKnowledgeEntry::query()->create([
        'category' => 'docs', 'title' => 'Trùng B', 'content_hash' => $dupHash, 'answer' => 'Nội dung trùng lặp',
        'source' => AiKnowledgeEntry::SOURCE_AI_SELF_TRAIN, 'status' => AiKnowledgeEntry::STATUS_PENDING, 'is_active' => false,
    ]);

    $cleanup = app(DataRetentionService::class)->runCleanup(null);
    expect($cleanup['expired_candidates_deleted'])->toBeGreaterThanOrEqual(1);
    expect($cleanup['duplicate_candidates_deleted'])->toBeGreaterThanOrEqual(1);
    expect(AiKnowledgeEntry::query()->whereKey($approvedKeep->id)->exists())->toBeTrue();

    // 5. Đổi Provider AI khác -> 100% Knowledge & Graph của Mây Hẹn vẫn giữ nguyên
    bindV2FakeProvider(
        jsonHandler: fn () => ['ok' => true, 'data' => [], 'raw' => '{}', 'model' => 'alt/model', 'status' => 'ok', 'prompt_tokens' => 0, 'completion_tokens' => 0],
        providerName: 'switched-provider-beta'
    );
    expect(AiKnowledgeEntry::query()->whereKey($approvedKeep->id)->exists())->toBeTrue();
    expect(AiKnowledgeRelation::query()->activeApproved()->count())->toBe($synced);
});

it('executes all Artisan V2 CLI commands and Admin Emergency Control endpoints reliably', function () {
    // 1. Kiểm thử toàn bộ lệnh CLI bắt buộc (tương thích Windows/Linux/cPanel PHP CLI)
    $this->artisan('ai:brain:doctor')->assertSuccessful();
    $this->artisan('ai:brain:status')->assertSuccessful();
    $this->artisan('ai:brain:backfill', ['--dry-run' => true])->assertSuccessful();
    $this->artisan('ai:brain:evaluate')->assertSuccessful();
    $this->artisan('ai:brain:pause', ['--reason' => 'CLI test pause'])->assertSuccessful();
    expect(app(AiGovernanceService::class)->getPolicy()['learning_paused'])->toBeTrue();

    $this->artisan('ai:brain:resume')->assertSuccessful();
    expect(app(AiGovernanceService::class)->getPolicy()['learning_paused'])->toBeFalse();

    $this->artisan('ai:brain:work', ['--once' => true, '--budget-seconds' => 15, '--max-tasks' => 1])->assertSuccessful();
    $this->artisan('mayhen:ai-retention-purge')->assertSuccessful();

    // 2. Kiểm thử Admin HTTP Emergency Control (PAUSE ALL AI LEARNING, Resume, Sync Graph & Reanalyze)
    $admin = User::factory()->create(['role' => 'admin']);
    $customer = User::factory()->create(['role' => 'customer']);

    $this->actingAs($customer)
        ->post(route('admin.ai_chatbot.learning.pause_all'))
        ->assertRedirect();
    expect(app(AiGovernanceService::class)->getPolicy()['learning_paused'])->toBeFalse();

    $this->actingAs($admin)
        ->get(route('admin.ai_chatbot.index', ['tab' => 'approved']))
        ->assertOk()
        ->assertSee('? Hướng dẫn')
        ->assertSee('mayhenAiGuideModal')
        ->assertSee('php artisan ai:brain:work')
        ->assertSee('php artisan ai:brain:doctor');

    $this->actingAs($admin)
        ->post(route('admin.ai_chatbot.learning.pause_all'))
        ->assertRedirect();
    expect(app(AiGovernanceService::class)->getPolicy()['learning_paused'])->toBeTrue();

    $this->actingAs($admin)
        ->post(route('admin.ai_chatbot.learning.resume_all'))
        ->assertRedirect();
    expect(app(AiGovernanceService::class)->getPolicy()['learning_paused'])->toBeFalse();

    $this->actingAs($admin)
        ->post(route('admin.ai_chatbot.learning.sync_graph'))
        ->assertRedirect(route('admin.ai_chatbot.index', ['tab' => 'learning']));
    expect(AiKnowledgeRelation::query()->activeApproved()->count())->toBeGreaterThanOrEqual(8);

    // Kiểm thử nút Phân tích lại ứng viên bởi Critic AI
    $pendingCandidate = AiKnowledgeEntry::query()->create([
        'category' => 'pricing',
        'title' => 'Gói Tiêu Chuẩn bao nhiêu tiền?',
        'answer' => 'Gói Tiêu Chuẩn có giá 199.000đ trong 90 ngày tại /bang-gia.',
        'source' => AiKnowledgeEntry::SOURCE_AI_SELF_TRAIN,
        'status' => AiKnowledgeEntry::STATUS_PENDING,
        'is_active' => false,
        'trust_score' => 85,
    ]);
    bindV2FakeProvider(
        jsonHandler: fn () => [
            'ok' => true,
            'data' => ['passed' => true, 'fact_score' => 97, 'reason' => 'Khớp chính xác giá 199.000đ'],
            'raw' => '{}',
            'model' => 'v2/critic-recheck',
            'status' => 'ok',
            'prompt_tokens' => 80,
            'completion_tokens' => 40,
        ]
    );
    $this->actingAs($admin)
        ->post(route('admin.ai_chatbot.entries.reanalyze', $pendingCandidate))
        ->assertRedirect(route('admin.ai_chatbot.index', ['tab' => 'learning']));
    expect($pendingCandidate->fresh()->trust_score)->toBe(97);
});
