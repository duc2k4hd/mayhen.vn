<?php

declare(strict_types=1);

use App\Models\NumerologyFollowup;
use App\Models\NumerologyProfile;
use App\Models\NumerologyReading;
use App\Models\TuViChart;
use App\Models\TuViChartFollowup;
use App\Models\TuViProfile;
use App\Models\User;
use App\Services\Intelligence\SafeAiMarkdownFormatter;
use App\Services\Numerology\NumerologyAiInterpreterService;
use App\Services\Numerology\NumerologyCalculationEngine;
use App\Services\Numerology\NumerologyKnowledgeService;
use App\Services\TuVi\TuViAiInterpreterService;
use App\Services\TuVi\TuViCalculationEngine;
use App\Services\TuVi\TuViKnowledgeRuleEngine;

it('parses AI markdown answers into clean editorial HTML and blocks XSS payloads', function (): void {
    $raw = <<<'MD'
### Phân tích Cung Tử Tức

Giải mã trực tiếp cho **Cung Tử Tức** (`tu_tuc`):

• **Thiên Giải** (*Phúc Thiện Tinh* • Cát tinh): Hóa giải áp lực nhờ sự rộng lượng.
↳ Tính chất (Cát tinh): Mang ý nghĩa hỗ trợ và giảm nhẹ khó khăn.

1. Tập trung lắng nghe trong gia đình.
2. Duy trì thói quen trò chuyện đều đặn.

> Lời khuyên *trọng tâm*: Không nóng vội 2 * 3 * 4 và giữ cân bằng life_path_number.

---

Link nội bộ [Xem Tử Vi](/tu-vi) và [Trang chủ May Hẹn](https://mayhen.vn/than-so-hoc).
MD;

    $html = SafeAiMarkdownFormatter::toHtml($raw);

    expect($html)
        ->toContain('<h4 class="mayhen_md_heading">Phân tích Cung Tử Tức</h4>')
        ->toContain('<strong>Cung Tử Tức</strong>')
        ->toContain('<code class="mayhen_md_code">tu_tuc</code>')
        ->toContain('<ul class="mayhen_md_list"><li><strong>Thiên Giải</strong> (<em>Phúc Thiện Tinh</em> • Cát tinh): Hóa giải áp lực nhờ sự rộng lượng.<div class="mayhen_md_subline"><span class="mayhen_md_sub_arrow" aria-hidden="true">↳</span><span>Tính chất (Cát tinh): Mang ý nghĩa hỗ trợ và giảm nhẹ khó khăn.</span></div></li></ul>')
        ->toContain('<ol class="mayhen_md_list mayhen_md_list--ordered"><li>Tập trung lắng nghe trong gia đình.</li><li>Duy trì thói quen trò chuyện đều đặn.</li></ol>')
        ->toContain('<blockquote class="mayhen_md_quote">Lời khuyên <em>trọng tâm</em>: Không nóng vội 2 * 3 * 4 và giữ cân bằng life_path_number.</blockquote>')
        ->toContain('<hr class="mayhen_md_hr">')
        ->toContain('<a class="mayhen_md_link" href="/tu-vi" target="_blank" rel="noopener noreferrer">Xem Tử Vi</a>')
        ->toContain('<a class="mayhen_md_link" href="https://mayhen.vn/than-so-hoc" target="_blank" rel="noopener noreferrer">Trang chủ May Hẹn</a>')
        ->not->toContain('**Thiên Giải**')
        ->not->toContain('<em>path</em>');

    $xssPayload = implode("\n\n", [
        '<script>alert("xss")</script>',
        '**<img src=x onerror=alert(1)>**',
        '[Bấm ngay](javascript:alert(1))',
        '[Phishing](https://evil.example/steal)',
        '[Data](data:text/html,<script>alert(1)</script>)',
    ]);

    $safe = SafeAiMarkdownFormatter::toHtml($xssPayload);

    expect($safe)
        ->toContain('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;')
        ->toContain('<strong>&lt;img src=x onerror=alert(1)&gt;</strong>')
        ->toContain('Bấm ngay')
        ->toContain('Phishing')
        ->not->toContain('<script')
        ->not->toContain('<img')
        ->not->toContain('javascript:')
        ->not->toContain('https://evil.example')
        ->not->toContain('data:text/html');

    expect(safe_ai_markdown_inline('**Đường Đời 5** & <svg onload=alert(1)>'))
        ->toBe('<strong>Đường Đời 5</strong> &amp; &lt;svg onload=alert(1)&gt;');
});

it('renders formatted AI markdown instead of raw asterisks on TuVi and Numerology result views', function (): void {
    $user = User::factory()->create();

    // 1. Tạo bản ghi Tử Vi chứa Markdown + payload XSS
    $tuviEngine = app(TuViCalculationEngine::class);
    $tuviRule = app(TuViKnowledgeRuleEngine::class);
    $tuviChart = $tuviEngine->generateChart([
        'nickname' => 'Trọng Hùng MD',
        'gender_yin_yang' => 'male',
        'calendar_type' => 'solar',
        'birth_year' => 1997,
        'birth_month' => 11,
        'birth_day' => 8,
        'birth_time_mode' => 'exact_time',
        'birth_hour' => 6,
        'birth_minute' => 10,
        'viewed_year' => 2026,
    ]);
    $tuviAnalysis = $tuviRule->analyzeChart($tuviChart);
    $tuviInterp = app(TuViAiInterpreterService::class)->interpretChart($tuviChart, $tuviAnalysis, 'toan_bo', allowAi: false);
    $tuviInterp['core_message'] = "Tổng quan **Trục Mệnh – Thân**.\n\n• **Thiên Mã** đồng cung.\n↳ Tính chất: Năng động di chuyển.";

    $tuviProfile = TuViProfile::create([
        'user_id' => $user->id,
        'slug' => 'hs-md-'.uniqid(),
        'nickname' => 'Trọng Hùng MD',
        'gender_yin_yang' => 'male',
        'calendar_type' => 'solar',
        'birth_year' => 1997,
        'birth_month' => 11,
        'birth_day' => 8,
        'birth_time_mode' => 'exact_time',
        'birth_hour' => 6,
        'birth_minute' => 10,
    ]);

    $tuviModel = TuViChart::create([
        'profile_id' => $tuviProfile->id,
        'user_id' => $user->id,
        'slug' => 'ls-md-'.uniqid(),
        'version_number' => 1,
        'input_hash' => hash('sha256', 'tuvi-md-'.uniqid()),
        'viewed_year' => 2026,
        'focus_topic' => 'toan_bo',
        'chart_payload_json' => $tuviChart,
        'patterns_json' => $tuviAnalysis['verified_patterns'] ?? [],
        'interpretation_json' => $tuviInterp,
        'ai_powered' => true,
        'ai_status' => 'completed',
    ]);

    TuViChartFollowup::create([
        'chart_id' => $tuviModel->id,
        'user_id' => $user->id,
        'palace_code' => 'tu_tuc',
        'question' => 'Thiên giải là gì?',
        'answer' => "• **Thiên Giải** (Phúc Thiện Tinh • Cát tinh): Hóa giải áp lực.\n↳ Tính chất (Cát tinh): Mang ý nghĩa hỗ trợ.\n\n<script>alert('tuvi')</script>",
        'ai_powered' => true,
        'ai_model' => 'test-model',
    ]);

    $tuviResp = $this->actingAs($user)->get(route('tuvi.show', $tuviModel->slug));
    $tuviResp->assertOk()
        ->assertSee('<strong>Trục Mệnh – Thân</strong>', false)
        ->assertSee('<strong>Thiên Giải</strong>', false)
        ->assertSee('class="mayhen_md_subline"', false)
        ->assertSee('&lt;script&gt;alert(&#039;tuvi&#039;)&lt;/script&gt;', false)
        ->assertDontSee('<p class="mayhen_tuvi_long_prose">• **Thiên Giải**', false);

    $tuviBody = (string) $tuviResp->getContent();
    expect($tuviBody)->not->toContain('<script>alert(\'tuvi\')</script>');

    // 2. Tạo bản ghi Thần Số Học chứa Markdown + payload XSS
    $numEngine = app(NumerologyCalculationEngine::class);
    $numKnowledge = app(NumerologyKnowledgeService::class);
    $numCalc = $numEngine->calculate([
        'display_name' => 'Minh Đức MD',
        'full_birth_name' => 'Nguyễn Minh Đức',
        'birth_day' => 5,
        'birth_month' => 5,
        'birth_year' => 2004,
        'viewed_year' => 2026,
    ]);
    $numEnriched = $numKnowledge->enrichCalculation($numCalc);
    $numInterp = app(NumerologyAiInterpreterService::class)->interpretProfile($numCalc, $numEnriched, 'toan_bo', '', allowAi: false);
    $numInterp['summary'] = "Điểm nhấn **Đường Đời 7** và *Sứ Mệnh 8*.\n\n• Cần giữ nhịp cân bằng nội tâm.\n<img src=x onerror=alert(9)>";

    $numProfile = NumerologyProfile::create([
        'user_id' => $user->id,
        'slug' => 'tsh-md-'.uniqid(),
        'display_name' => 'Minh Đức MD',
        'full_birth_name' => 'Nguyễn Minh Đức',
        'birth_date' => $numCalc['birth']['iso'],
        'method_id' => $numCalc['method_id'],
        'method_version' => $numCalc['method_version'],
    ]);

    $numReading = NumerologyReading::create([
        'profile_id' => $numProfile->id,
        'user_id' => $user->id,
        'slug' => 'kq-md-'.uniqid(),
        'version_number' => 1,
        'input_hash' => hash('sha256', 'num-md-'.uniqid()),
        'method_id' => $numCalc['method_id'],
        'method_version' => $numCalc['method_version'],
        'kb_version' => $numCalc['kb_version'],
        'viewed_year' => 2026,
        'focus_topic' => 'toan_bo',
        'calculation_payload_json' => $numCalc,
        'interpretation_json' => $numInterp,
        'ai_powered' => true,
        'ai_status' => 'completed',
    ]);

    NumerologyFollowup::create([
        'reading_id' => $numReading->id,
        'user_id' => $user->id,
        'topic_code' => 'ind:life_path',
        'question' => 'Đường đời là gì?',
        'answer' => "### Giải mã Đường Đời\n\n• **Điểm sáng**: Tư duy độc lập.\n↳ Ứng dụng thực tế: Lên kế hoạch tuần.",
        'ai_powered' => true,
        'ai_model' => 'test-model',
    ]);

    $numResp = $this->actingAs($user)->get(route('numerology.show', $numReading->slug));
    $numResp->assertOk()
        ->assertSee('<strong>Đường Đời 7</strong>', false)
        ->assertSee('<em>Sứ Mệnh 8</em>', false)
        ->assertSee('<h4 class="mayhen_md_heading">Giải mã Đường Đời</h4>', false)
        ->assertSee('<strong>Điểm sáng</strong>', false)
        ->assertSee('class="mayhen_md_subline"', false)
        ->assertSee('&lt;img src=x onerror=alert(9)&gt;', false);

    $numBody = (string) $numResp->getContent();
    expect($numBody)->not->toContain('<img src=x onerror=alert(9)>');
});
