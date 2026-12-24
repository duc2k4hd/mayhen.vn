<?php

use App\Services\TuVi\TuViCalculationEngine;

it('renders /tu-vi with SEO metadata, SSR 12 palaces & 14 major stars, valid JSON-LD graph, and zero absolute privacy claims', function (): void {
    $response = $this->get('/tu-vi');

    $response->assertOk();

    $html = $response->getContent();
    expect($html)->toBeString();

    // Đúng 1 thẻ H1 khớp Search Intent
    preg_match_all('/<h1\b[^>]*>(.*?)<\/h1>/is', $html, $h1Matches);
    expect($h1Matches[0])->toHaveCount(1)
        ->and($h1Matches[1][0])->toContain('Xem Tử Vi Online');

    // Title, Canonical & không có meta keywords
    expect($html)
        ->toContain('<title>Xem Tử Vi Online, Lập Và Luận Lá Số Tử Vi Miễn Phí')
        ->toContain('rel="canonical" href="'.url('/tu-vi').'"')
        ->not->toContain('<meta name="keywords"')
        ->toContain('Lá Số Minh Họa')
        ->toContain('Tử Vi Là Gì? Tìm Hiểu Tử Vi Đẩu Số')
        ->toContain('Cách Lập Lá Số Tử Vi Theo Ngày Giờ Sinh')
        ->toContain('Không Biết Giờ Sinh Có Lập Được Lá Số Tử Vi Không?')
        ->toContain('Phương Pháp Lập Lá Số Của Mây Hẹn')
        ->toContain('Thông Tin Ngày Giờ Sinh Được Bảo Vệ Như Thế Nào?');

    // SSR chứa đủ 12 cung & 14 chính tinh từ Single Source of Truth
    $engine = new TuViCalculationEngine;
    foreach ($engine->getPalacesMeta() as $palace) {
        expect($html)->toContain($palace['name']);
    }
    foreach ($engine->getMajorStarsMeta() as $star) {
        expect($html)->toContain($star['name']);
    }

    // Không chứa các tuyên bố tuyệt đối sai chuẩn E-E-A-T
    expect($html)
        ->not->toContain('100% Riêng Tư')
        ->not->toContain('riêng tư tuyệt đối')
        ->not->toContain('Chuẩn xác 100%');

    // JSON-LD @graph hợp lệ với đủ thực thể & 12 câu FAQ khớp HTML
    preg_match_all('/<script\s+type="application\/ld\+json"[^>]*>(.*?)<\/script>/is', $html, $ldMatches);
    expect($ldMatches[1])->not->toBeEmpty();

    $graphNodes = [];
    foreach ($ldMatches[1] as $rawJson) {
        $decoded = json_decode(trim($rawJson), true);
        expect($decoded)->toBeArray();

        if (isset($decoded['@graph']) && is_array($decoded['@graph'])) {
            foreach ($decoded['@graph'] as $node) {
                $graphNodes[] = $node;
            }
        } elseif (isset($decoded['@type'])) {
            $graphNodes[] = $decoded;
        }
    }

    $types = array_map(static fn (array $node): string => (string) ($node['@type'] ?? ''), $graphNodes);
    expect($types)->toContain('Organization')
        ->toContain('WebSite')
        ->toContain('WebPage')
        ->toContain('WebApplication')
        ->toContain('BreadcrumbList')
        ->toContain('FAQPage');

    $faqNode = collect($graphNodes)->firstWhere('@type', 'FAQPage');
    expect($faqNode)->toBeArray()
        ->and($faqNode['mainEntity'])->toHaveCount(12);

    $appNode = collect($graphNodes)->firstWhere('@type', 'WebApplication');
    expect($appNode)->toBeArray()
        ->and($appNode['isAccessibleForFree'])->toBeTrue();

    // Đảm bảo từng câu hỏi trong FAQPage đều xuất hiện trong HTML SSR
    foreach ($faqNode['mainEntity'] as $qItem) {
        expect($html)->toContain($qItem['name']);
    }
});

it('requires authentication for generating personal chart via POST /tu-vi/lap-la-so', function (): void {
    $response = $this->postJson('/tu-vi/lap-la-so', [
        'gender_yin_yang' => 'female',
        'calendar_type' => 'solar',
        'birth_year' => 1995,
        'birth_month' => 8,
        'birth_day' => 15,
        'birth_time_mode' => 'exact_time',
        'birth_hour' => 6,
        'birth_minute' => 0,
    ]);

    $response->assertStatus(403)
        ->assertJsonPath('code', 'PREMIUM_LOGIN_REQUIRED');
});
