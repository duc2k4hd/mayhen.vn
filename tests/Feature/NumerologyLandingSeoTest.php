<?php

declare(strict_types=1);

it('renders /than-so-hoc with complete SSR SEO, GEO/AEO Knowledge Hub, valid JSON-LD @graph, and honest framing', function (): void {
    $response = $this->get(route('numerology.index'));
    $response->assertOk();

    $html = $response->getContent();
    $decodedHtml = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $plainText = preg_replace('/\s+/u', ' ', strip_tags($decodedHtml)) ?? '';

    // 1. Metadata SEO & đúng 1 thẻ H1
    expect($decodedHtml)->toContain('Tra Cứu Thần Số Học Online & Thần Số Học Tình Duyên Miễn Phí');
    expect($html)->not->toContain('<meta name="keywords"');
    expect($html)->toContain('<link rel="canonical" href="'.route('numerology.index').'">');
    expect(preg_match_all('/<h1\b/i', $html))->toBe(1);

    // 2. Direct Answer, Bảng Pitago, Ví dụ kiểm chứng, 12 Con số, Chaldean & Disclaimer khoa học
    expect($plainText)->toContain('Thần số học là hệ thống diễn giải biểu tượng');
    expect($plainText)->toContain('A · J · S');
    expect($plainText)->toContain('15/08/1995');
    expect($plainText)->toContain('11/11/2009');
    expect($plainText)->toContain('33/6');
    expect($plainText)->toContain('Thần Số Học Chaldean');
    expect($plainText)->toContain('chưa có bằng chứng khoa học thực nghiệm');
    expect($plainText)->toContain('không mang giá trị cao hơn hay ưu việt hơn');

    // 3. Không có tuyên bố mê tín / phóng đại phi khoa học
    expect($decodedHtml)->not->toContain('khoa học chứng minh vận mệnh');
    expect($decodedHtml)->not->toContain('chính xác tuyệt đối 100%');

    // 4. Parse JSON-LD @graph & kiểm tra 100% khớp FAQ HTML
    preg_match_all('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $matches);
    expect($matches[1])->not->toBeEmpty();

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
        expect($decodedHtml)->toContain($q['name']);
    }
});

it('serves guest instant preview API for birthday-only and full Vietnamese name, and validates invalid dates', function (): void {
    // 1. Tra cứu chỉ bằng ngày sinh (không bắt buộc họ tên)
    $this->postJson(route('numerology.calculate_preview'), [
        'birth_day' => 15,
        'birth_month' => 8,
        'birth_year' => 1995,
    ])->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('calculation.has_full_name', false)
        ->assertJsonPath('calculation.core_numbers.life_path.display', '2');

    // 2. Tra cứu kèm họ tên tiếng Việt
    $this->postJson(route('numerology.calculate_preview'), [
        'full_birth_name' => 'Đỗ An',
        'birth_day' => 15,
        'birth_month' => 8,
        'birth_year' => 1995,
    ])->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('calculation.has_full_name', true)
        ->assertJsonPath('calculation.name_breakdown.normalized_name', 'DO AN');

    // 3. Từ chối ngày không tồn tại 29/02/2023
    $this->postJson(route('numerology.calculate_preview'), [
        'birth_day' => 29,
        'birth_month' => 2,
        'birth_year' => 2023,
    ])->assertStatus(422);
});

it('protects private numerology routes in robots.txt and requires authentication for profiles', function (): void {
    $robots = file_get_contents(public_path('robots.txt'));
    expect($robots)->toContain('Allow: /than-so-hoc');
    expect($robots)->toContain('Disallow: /than-so-hoc/ho-so');
    expect($robots)->toContain('Disallow: /than-so-hoc/ket-qua/');
    expect($robots)->toContain('Disallow: /than-so-hoc/chia-se/');

    $this->get(route('numerology.profiles'))->assertRedirect(route('login'));
});
