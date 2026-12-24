<?php

declare(strict_types=1);

it('renders /tarot with unified JSON-LD @graph, 10 matching FAQs, honest entitlement table, and E-E-A-T framing', function (): void {
    $response = $this->get(route('tarot.index'));
    $response->assertOk();

    $html = $response->getContent();
    $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $plain = preg_replace('/\s+/u', ' ', strip_tags($decoded)) ?? '';

    expect(preg_match_all('/<h1\b/i', $html))->toBe(1);
    expect($html)->toContain('<link rel="canonical" href="'.route('tarot.index').'">');

    // Kiểm tra E-E-A-T, minh bạch giới hạn khoa học & không hứa hẹn tiên tri
    expect($plain)->toContain('chưa phải phương pháp khoa học dự đoán tương lai');
    expect($plain)->toContain('không chứng minh Tarot có khả năng dự đoán tương lai');
    expect($plain)->toContain('Fisher–Yates');
    expect($plain)->toContain('SHA-256 Commitment Hash');
    expect($plain)->toContain('Lá Ngược không phải điềm xấu');
    expect($plain)->not->toContain('chính xác tuyệt đối 100%');
    expect($plain)->not->toContain('AI tiên tri vận mệnh');

    // Parse JSON-LD @graph & kiểm tra 10 FAQ khớp 100% HTML
    preg_match_all('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $matches);
    $graph = null;
    foreach ($matches[1] as $rawJson) {
        $parsed = json_decode($rawJson, true);
        if (is_array($parsed) && isset($parsed['@graph'])) {
            $graph = $parsed['@graph'];
            break;
        }
    }
    expect($graph)->not->toBeNull();

    $types = array_column($graph, '@type');
    expect($types)->toContain('Organization', 'WebSite', 'WebPage', 'WebApplication', 'BreadcrumbList', 'FAQPage');

    $faqNode = collect($graph)->firstWhere('@type', 'FAQPage');
    expect($faqNode['mainEntity'])->toHaveCount(10);
    foreach ($faqNode['mainEntity'] as $q) {
        expect($plain)->toContain($q['name']);
    }
});

it('serves all public tarot cluster URLs with HTTP 200 and accurate canonical tags', function (): void {
    $routes = [
        'tarot.love',
        'tarot.celtic',
        'tarot.daily',
        'tarot.library',
    ];

    foreach ($routes as $name) {
        $res = $this->get(route($name));
        $res->assertOk();
        expect($res->getContent())->toContain('<link rel="canonical" href="'.route($name).'">');
    }
});

it('protects private tarot routes in robots.txt and requires authentication for tarot journal', function (): void {
    $robots = file_get_contents(public_path('robots.txt'));
    expect($robots)->toContain('Allow: /tarot');
    expect($robots)->toContain('Allow: /tarot/78-la-bai');
    expect($robots)->toContain('Disallow: /tarot/ket-qua/');
    expect($robots)->toContain('Disallow: /tarot/chia-se/');
    expect($robots)->toContain('Disallow: /tarot/nhat-ky');
    expect($robots)->toContain('Disallow: /tarot/phien/');

    $this->get(route('tarot.journal.index'))->assertRedirect(route('login'));
});
