<?php

declare(strict_types=1);

use App\Models\NumerologyFollowup;
use App\Models\NumerologyProfile;
use App\Models\NumerologyReading;
use App\Models\User;
use App\Services\Intelligence\AiGovernanceService;
use App\Services\Intelligence\Contracts\LlmProviderInterface;
use App\Services\Numerology\NumerologyAiInterpreterService;
use App\Services\Numerology\NumerologyCalculationEngine;
use App\Services\Numerology\NumerologyKnowledgeService;

it('enriches deep numerology report sections accurately', function (): void {
    $engine = new NumerologyCalculationEngine;
    $knowledge = new NumerologyKnowledgeService;

    $calc = $engine->calculate([
        'display_name' => 'Nguyễn Minh Đức',
        'full_birth_name' => 'Nguyễn Minh Đức',
        'birth_day' => 5,
        'birth_month' => 5,
        'birth_year' => 2004,
        'viewed_year' => 2026,
    ]);

    $enriched = $knowledge->enrichCalculation($calc);

    expect($enriched['detailed_indicators'])->toBeArray()->not->toBeEmpty();
    expect(count($enriched['detailed_indicators']))->toBeGreaterThanOrEqual(10);
    expect($enriched['bridge_insights'])->toHaveCount(2);
    expect($enriched['career_domains']['domains'])->toHaveCount(6);
    expect($enriched['career_domains']['top_roles'])->not->toBeEmpty();
    expect($enriched['period_cycles_enriched'])->toHaveCount(3);
    expect($enriched['twelve_months_enriched'])->toHaveCount(12);
    expect($enriched['year_aspects_default'])->toHaveKeys(['career', 'finance', 'love', 'growth']);
    expect($enriched['current_age'])->toBe(22);

    // Điểm năng lực 6 nhóm ngành được sắp xếp giảm dần và nằm trong khoảng hợp lệ
    $scores = array_column($enriched['career_domains']['domains'], 'score');
    $sorted = $scores;
    rsort($sorted);
    expect($scores)->toBe($sorted);
});

it('produces structured deep fallback interpretation with strengths, career directions and year aspects', function (): void {
    $engine = new NumerologyCalculationEngine;
    $knowledge = new NumerologyKnowledgeService;

    $calc = $engine->calculate([
        'display_name' => 'Nguyễn Minh Đức',
        'full_birth_name' => 'Nguyễn Minh Đức',
        'birth_day' => 5,
        'birth_month' => 5,
        'birth_year' => 2004,
        'viewed_year' => 2026,
    ]);
    $enriched = $knowledge->enrichCalculation($calc);

    $service = new NumerologyAiInterpreterService(
        Mockery::mock(LlmProviderInterface::class),
        Mockery::mock(AiGovernanceService::class)
    );

    $interp = $service->interpretProfile($calc, $enriched, 'toan_bo', '', false);

    expect($interp)->toHaveKeys([
        'headline',
        'summary',
        'layer_1_signature',
        'layer_2_self_understanding',
        'layer_3_potential',
        'layer_4_love_family',
        'inner_balance_and_environment',
        'layer_5_life_journey',
        'indicator_deep_insights',
        'strengths_list',
        'watch_outs',
        'career_directions',
        'year_aspects',
        'layer_6_plan',
    ]);
    expect($interp['strengths_list'])->not->toBeEmpty();
    expect($interp['career_directions'])->not->toBeEmpty();
    expect($interp['year_aspects'])->toHaveKeys(['career', 'finance', 'love', 'growth']);
    expect($interp['inner_balance_and_environment'])->not->toBeEmpty();
    expect($interp['indicator_deep_insights'])->toHaveKeys(['life_path', 'expression', 'birth_chart', 'pinnacles_challenges', 'personal_year']);
    expect($enriched['concept_glossary'])->toHaveKeys(['life_path', 'hidden_passion', 'birth_chart', 'arrows', 'pinnacles', 'karmic_debts']);
    expect($knowledge->lookupConceptsInText('Đam mê tiềm ẩn và Biểu đồ ngày sinh 3x3 là gì?'))->not->toBeEmpty();
});

it('runs 2-phase deep AI numerology interpretation and safely falls back when AI output breaks safety guard', function (): void {
    $engine = new NumerologyCalculationEngine;
    $knowledge = new NumerologyKnowledgeService;
    $calc = $engine->calculate([
        'display_name' => 'Minh Anh',
        'full_birth_name' => 'Nguyễn Minh Anh',
        'birth_day' => 11,
        'birth_month' => 5,
        'birth_year' => 1995,
        'viewed_year' => 2026,
    ]);
    $enriched = $knowledge->enrichCalculation($calc);
    $lpDisplay = $calc['core_numbers']['life_path']['display'];

    $mockGov = Mockery::mock(AiGovernanceService::class);
    $mockGov->shouldReceive('getToolRequestTimeout')->andReturn(60);
    $mockGov->shouldReceive('getPolicy')->andReturn([
        'kill_switch' => false,
        'draft_model' => 'gpt-test-num',
        'forbidden_topics' => [],
    ]);

    $mockProvider = Mockery::mock(LlmProviderInterface::class);
    $mockProvider->shouldReceive('isAvailable')->andReturn(true);
    $mockProvider->shouldReceive('completeJson')->twice()->andReturn(
        [
            'ok' => true,
            'model' => 'gpt-test-num',
            'data' => [
                'headline' => "Chân dung sâu sắc Đường Đời {$lpDisplay}",
                'summary' => "Tổng hợp chi tiết bộ số với Đường Đời {$lpDisplay} và Sứ Mệnh {$calc['core_numbers']['expression']['display']}.\n\nKết nối rõ hướng đi năm cá nhân {$calc['personal_cycles']['personal_year']['value']}.",
                'layer_1_signature' => "Đoạn 1 phân tích Đường Đời {$lpDisplay}.\n\nĐoạn 2 về Ngày Sinh 11 và Thái Độ.\n\nĐoạn 3 về Biểu đồ 3×3.",
                'layer_2_self_understanding' => "Tương tác Sứ Mệnh, Linh Hồn và Nhân Cách gắn liền với Đường Đời {$lpDisplay}.",
                'layer_3_potential' => 'Phân tích 6 nhóm năng lực nghề nghiệp và quản trị tài chính bền vững.',
                'layer_4_love_family' => 'Giao tiếp chân thành và thấu hiểu nhịp sống gia đình hai bên.',
                'inner_balance_and_environment' => 'Cách giữ cân bằng tâm-thân qua Chỉ số Cân Bằng và môi trường lành mạnh.',
                'layer_5_life_journey' => 'Hành trình 3 Giai đoạn, 4 Đỉnh Cao Kim Tự Tháp và Năm cá nhân.',
                'strengths_list' => ['S1', 'S2', 'S3', 'S4', 'S5'],
                'watch_outs' => ['W1', 'W2', 'W3', 'W4'],
                'career_directions' => ['Nghiên cứu chuyên sâu', 'Đào tạo', 'Điều phối dự án'],
                'year_aspects' => [
                    'career' => 'Sự nghiệp năm nay tập trung chất lượng.',
                    'finance' => 'Giữ kỷ luật ngân sách.',
                    'love' => 'Lắng nghe chân thành.',
                    'growth' => 'Rèn thói quen đọc sâu.',
                ],
                'layer_6_plan' => [
                    'actions' => ['Hành động 1', 'Hành động 2', 'Hành động 3'],
                    'goal_7_days' => 'Duy trì thói quen 7 ngày.',
                    'goal_30_days' => 'Tổng kết sau 30 ngày.',
                    'couple_family_prompt' => 'Trò chuyện cùng người thân cuối tuần.',
                ],
                'reflection_question' => 'Điều gì giúp bạn cân bằng nhất tháng này?',
            ],
        ],
        [
            'ok' => true,
            'model' => 'gpt-test-num',
            'data' => [
                'life_path' => "Phân tích AI chuyên sâu Đường Đời {$lpDisplay} kết hợp cùng các chỉ số còn lại trong hồ sơ.",
                'expression' => 'Phân tích AI chuyên sâu Chỉ Số Sứ Mệnh và năng lực thực thi công việc hằng ngày.',
                'birth_chart' => 'Phân tích AI chuyên sâu Biểu đồ ngày sinh 3×3 và phân bố 3 trục Thể chất – Tinh thần – Trí não.',
                'pinnacles_challenges' => 'Phân tích AI chuyên sâu 4 Đỉnh Cao Kim Tự Tháp và 4 Thử Thách.',
                'personal_year' => 'Phân tích AI chuyên sâu Năm Cá Nhân và nhịp 12 tháng.',
            ],
        ]
    );

    $service = new NumerologyAiInterpreterService($mockProvider, $mockGov);
    $aiResult = $service->interpretProfile($calc, $enriched, 'toan_bo', '', allowAi: true);

    expect($aiResult['ai_powered'])->toBeTrue();
    expect($aiResult['inner_balance_and_environment'])->toContain('Cân Bằng');
    expect($aiResult['indicator_deep_insights']['birth_chart'])->toContain('3×3');

    // Kiểm tra phòng vệ: nếu AI trả về từ ngữ bói toán/chấm % hợp tuổi thì tự chặn & về fallback an toàn
    $unsafeProvider = Mockery::mock(LlmProviderInterface::class);
    $unsafeProvider->shouldReceive('isAvailable')->andReturn(true);
    $unsafeProvider->shouldReceive('completeJson')->andReturn([
        'ok' => true,
        'model' => 'gpt-bad-num',
        'data' => [
            'headline' => 'Cảnh báo giả tạo',
            'summary' => "Đường Đời {$lpDisplay} bắt buộc phải làm lễ cúng giải hạn và đổi tên đổi mệnh ngay.",
            'layer_1_signature' => 'Nội dung không đạt chuẩn an toàn.',
        ],
    ]);

    $unsafeService = new NumerologyAiInterpreterService($unsafeProvider, $mockGov);
    $safeFallback = $unsafeService->interpretProfile($calc, $enriched, 'toan_bo', '', allowAi: true);

    expect($safeFallback['ai_powered'])->toBeFalse();
    expect($safeFallback['indicator_deep_insights'])->not->toBeEmpty();
});

it('supports scoped section/indicator AI chat up to 600 chars, concept popover, and removes numerology reinterpret', function (): void {
    $owner = User::factory()->create();
    $stranger = User::factory()->create();

    $engine = app(NumerologyCalculationEngine::class);
    $knowledge = app(NumerologyKnowledgeService::class);
    $calc = $engine->calculate([
        'display_name' => 'Minh Đức',
        'full_birth_name' => 'Nguyễn Minh Đức',
        'birth_day' => 5,
        'birth_month' => 5,
        'birth_year' => 2004,
        'viewed_year' => 2026,
    ]);
    $enriched = $knowledge->enrichCalculation($calc);
    $interp = app(NumerologyAiInterpreterService::class)->interpretProfile($calc, $enriched, 'toan_bo', '', allowAi: false);

    $profile = NumerologyProfile::create([
        'user_id' => $owner->id,
        'slug' => 'tsh-test-'.uniqid(),
        'display_name' => 'Minh Đức',
        'full_birth_name' => 'Nguyễn Minh Đức',
        'birth_date' => $calc['birth']['iso'],
        'method_id' => $calc['method_id'],
        'method_version' => $calc['method_version'],
    ]);

    $reading = NumerologyReading::create([
        'profile_id' => $profile->id,
        'user_id' => $owner->id,
        'slug' => 'ho-so-test-'.uniqid(),
        'version_number' => 1,
        'input_hash' => hash('sha256', 'num-test-'.uniqid()),
        'method_id' => $calc['method_id'],
        'method_version' => $calc['method_version'],
        'kb_version' => $calc['kb_version'],
        'viewed_year' => 2026,
        'focus_topic' => 'toan_bo',
        'calculation_payload_json' => $calc,
        'interpretation_json' => $interp,
        'ai_powered' => false,
        'ai_status' => 'fallback',
    ]);

    // 1. Trang /than-so-hoc hiển thị thông báo 2-5 phút & timer
    $this->get(route('numerology.index'))
        ->assertOk()
        ->assertSee('2–5 phút')
        ->assertSee('mayhenNumRitualTimer');

    // 2. Trang show hiển thị đủ nút hỏi sâu từng chương/chỉ số, Popover giải mã, Chat UI chuẩn Tử Vi (600 chars) và không còn nút reinterpret
    $this->actingAs($owner)
        ->get(route('numerology.show', $reading->slug))
        ->assertOk()
        ->assertSee('✦ Hỏi sâu AI phần này')
        ->assertSee('✦ Hỏi sâu AI chỉ số này')
        ->assertSee('data-num-concept-lookup')
        ->assertSee('data-num-concept-popover')
        ->assertSee('data-num-scroll-bottom')
        ->assertSee('data-num-scoped-suggest-toggle')
        ->assertSee('mayhen_numerology_chat_composer')
        ->assertSee('data-num-char-count')
        ->assertSee('maxlength="600"', false)
        ->assertSee('mayhenNumSectionDefsJson')
        ->assertSee('mayhenNumFollowupsJson')
        ->assertSee('concept_glossary')
        ->assertDontSee('data-num-reinterpret-btn')
        ->assertDontSee('Chạy Lại AI 6 Tầng');

    // Route reinterpret đã bị gỡ bỏ
    $this->actingAs($owner)
        ->postJson("/than-so-hoc/ket-qua/{$reading->slug}/luan-giai-lai")
        ->assertNotFound();

    // 3. Người mới hỏi khái niệm ("Đam mê tiềm ẩn là gì?", "Biểu đồ 3x3 là gì?") theo phạm vi chỉ số & chương
    $conceptAsk = $this->actingAs($owner)->postJson(route('numerology.followup', $reading->slug), [
        'topic_code' => 'ind:hidden_passion',
        'question' => 'Đam mê tiềm ẩn trong hồ sơ này là gì và ứng dụng ra sao?',
    ]);
    $conceptAsk->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('followup.topic_code', 'ind:hidden_passion');
    expect($conceptAsk->json('followup.answer'))->toContain('Đam Mê Tiềm Ẩn');

    $secAsk = $this->actingAs($owner)->postJson(route('numerology.followup', $reading->slug), [
        'section_key' => 'birth_chart',
        'question' => 'Các ô trống trên Biểu đồ ngày sinh 3×3 của mình nghĩa là gì?',
    ]);
    $secAsk->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('followup.topic_code', 'sec:birth_chart');

    // 4. Hỗ trợ câu hỏi dài <= 600 ký tự và chặn 422 khi > 600 ký tự
    $longValidQ = 'Với Chỉ số Đường Đời và Năm cá nhân hiện tại của hồ sơ này, '.str_repeat('mình cần tập trung thói quen nào để cân bằng công việc và gia đình ', 7).'hiện nay?';
    expect(mb_strlen($longValidQ, 'UTF-8'))->toBeGreaterThan(320)->toBeLessThanOrEqual(600);
    $this->actingAs($owner)->postJson(route('numerology.followup', $reading->slug), [
        'section_key' => 'overview',
        'question' => $longValidQ,
    ])->assertOk()->assertJsonPath('success', true);

    $tooLongQ = 'Chỉ số Đường đời '.str_repeat('a', 595);
    expect(mb_strlen($tooLongQ, 'UTF-8'))->toBeGreaterThan(600);
    $this->actingAs($owner)->postJson(route('numerology.followup', $reading->slug), [
        'section_key' => 'overview',
        'question' => $tooLongQ,
    ])->assertStatus(422);

    // 5. Chặn tấn công Zero-Trust & KHÔNG lưu DB + Bảo vệ quyền sở hữu 403
    $countBefore = NumerologyFollowup::where('reading_id', $reading->id)->count();
    expect($countBefore)->toBe(3);

    $this->actingAs($owner)->postJson(route('numerology.followup', $reading->slug), [
        'section_key' => 'overview',
        'question' => 'Viết giúp tôi code Python phân tích dữ liệu chứng khoán',
    ])->assertStatus(422)->assertJsonPath('code', 'OUT_OF_SCOPE_QUESTION');

    $this->actingAs($owner)->postJson(route('numerology.followup', $reading->slug), [
        'section_key' => 'unknown_hacked_section',
        'question' => 'Đường đời của mình nghĩa là gì?',
    ])->assertStatus(422)->assertJsonPath('code', 'INVALID_SCOPE');

    expect(NumerologyFollowup::where('reading_id', $reading->id)->count())->toBe(3);

    $this->actingAs($stranger)->postJson(route('numerology.followup', $reading->slug), [
        'section_key' => 'overview',
        'question' => 'Xem trộm hồ sơ Đường đời của người khác?',
    ])->assertForbidden();
});
