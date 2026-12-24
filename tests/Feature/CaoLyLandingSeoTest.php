<?php

use App\Services\Marriage\CaoLyRegistry;

it('renders /cao-ly-dau-hinh with complete SEO metadata, SSR 120-cell matrix, and valid JSON-LD graph', function (): void {
    $response = $this->get('/cao-ly-dau-hinh');

    $response->assertOk();

    $html = $response->getContent();
    expect($html)->toBeString();

    // Exactly one H1 containing primary keyword
    preg_match_all('/<h1\b[^>]*>(.*?)<\/h1>/is', $html, $h1Matches);
    expect($h1Matches[0])->toHaveCount(1)
        ->and($h1Matches[1][0])->toContain('Cao Ly Đầu Hình');

    // Title & Canonical
    expect($html)
        ->toContain('<title>Xem Cao Ly Đầu Hình &amp; Xem Tuổi Vợ Chồng Online Miễn Phí')
        ->toContain('rel="canonical" href="'.url('/cao-ly-dau-hinh').'"')
        ->toContain('Nam dụng Can – Nữ dụng Chi')
        ->toContain('Nguồn gốc lịch sử chính xác của Cao Ly Đầu Hình chưa được xác định rõ');

    // SSR 120-cell matrix renders real scene short labels instead of bare dots
    preg_match_all('/class="mayhen_cao_ly_matrix_cell[^"]*"[^>]*>([^<]+)<\/button>/u', $html, $cellMatches);
    expect($cellMatches[1])->toHaveCount(120);

    $allowedShortLabels = array_map(
        static fn (array $scene): string => $scene['short_label'],
        array_values(CaoLyRegistry::LUC_CANH)
    );
    foreach ($cellMatches[1] as $cellText) {
        expect(trim($cellText))->toBeIn($allowedShortLabels)
            ->and(trim($cellText))->not->toBe('·');
    }

    // Valid JSON-LD @graph with core entities & 10 FAQ items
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
        ->and($faqNode['mainEntity'])->toHaveCount(10);

    // Must never contain fake scientific certainty claims
    expect($html)
        ->not->toContain('Chính xác 100%')
        ->not->toContain('chính xác tuyệt đối');
});

it('renders individual combination detail page /cao-ly-dau-hinh/canh-mui with noindex, follow and keeps /cao-ly-dau-hinh indexable', function (): void {
    $this->get('/cao-ly-dau-hinh')
        ->assertOk()
        ->assertSee('<meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">', false);

    foreach (['/cao-ly-dau-hinh/bang-tra', '/cao-ly-dau-hinh/luc-canh', '/cao-ly-dau-hinh/canh-mui'] as $subPath) {
        $this->get($subPath)
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow">', false);
    }
});
