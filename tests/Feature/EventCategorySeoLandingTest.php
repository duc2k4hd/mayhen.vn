<?php

use App\Services\EventInvitationService;

it('renders all 10 /thiep-su-kien/{category} pages with unique SEO metadata, SSR gallery, Image SEO alt, and valid JSON-LD graph', function (): void {
    $eventService = app(EventInvitationService::class);
    $categories = $eventService->getCategories();

    expect($categories)->toHaveCount(10);

    $seenTitles = [];
    $seenH1s = [];
    $seenDescriptions = [];

    foreach ($categories as $slug => $category) {
        $response = $this->get('/thiep-su-kien/'.$slug);
        $response->assertOk();

        $html = $response->getContent();
        expect($html)->toBeString();

        // Đúng 1 thẻ H1
        preg_match_all('/<h1\b[^>]*>(.*?)<\/h1>/is', $html, $h1Matches);
        expect($h1Matches[0])->toHaveCount(1);
        $h1Text = trim(strip_tags($h1Matches[1][0]));
        $seenH1s[] = $h1Text;

        // Title & Meta Description duy nhất cho từng danh mục
        preg_match('/<title>(.*?)<\/title>/is', $html, $titleMatch);
        preg_match('/<meta\s+name="description"\s+content="([^"]*)"/is', $html, $descMatch);
        expect($titleMatch[1] ?? '')->not->toBeEmpty()
            ->and($descMatch[1] ?? '')->not->toBeEmpty();
        $seenTitles[] = trim($titleMatch[1]);
        $seenDescriptions[] = trim($descMatch[1]);

        // Canonical & sạch meta keywords + sạch câu tagline trùng lặp + sạch inline onchange
        expect($html)
            ->toContain('rel="canonical" href="'.url('/thiep-su-kien/'.$slug).'"')
            ->not->toContain('<meta name="keywords"')
            ->not->toContain('Thiết kế thiệp một trang hiện đại kèm phong bì mở nắp mềm mại và phông nền tinh tế chuẩn Mây Hẹn')
            ->not->toContain('onchange="this.form.submit()"')
            ->not->toContain('Sở hữu Gói Pro để xuất bản đường dẫn riêng');

        // Image SEO: mọi ảnh phong bì thật đều có alt không rỗng
        preg_match_all('/<img[^>]*class="mayhen_event_pp_real_env_thumb"[^>]*>/is', $html, $imgTags);
        foreach ($imgTags[0] as $imgTag) {
            expect($imgTag)->not->toContain('alt=""');
        }

        // JSON-LD @graph đầy đủ thực thể & FAQPage khớp HTML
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
            }
        }

        $types = array_map(static fn (array $node): string => (string) ($node['@type'] ?? ''), $graphNodes);
        expect($types)->toContain('Organization')
            ->toContain('WebSite')
            ->toContain('CollectionPage')
            ->toContain('ItemList')
            ->toContain('BreadcrumbList')
            ->toContain('FAQPage');

        $decodedHtml = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $faqNode = collect($graphNodes)->firstWhere('@type', 'FAQPage');
        expect($faqNode['mainEntity'])->not->toBeEmpty();
        foreach ($faqNode['mainEntity'] as $faqItem) {
            expect($decodedHtml)->toContain($faqItem['name']);
        }
    }

    // Toàn bộ 10 danh mục phải có Title, H1 và Meta Description khác nhau hoàn toàn (chống Cannibalization)
    expect(array_unique($seenTitles))->toHaveCount(10)
        ->and(array_unique($seenH1s))->toHaveCount(10)
        ->and(array_unique($seenDescriptions))->toHaveCount(10);
});

it('renders /thiep-su-kien/tan-gia-nha-moi with 12 wording templates, essential info table, and transparent 4-tier pricing', function (): void {
    $response = $this->get('/thiep-su-kien/tan-gia-nha-moi');
    $response->assertOk();

    $html = $response->getContent();
    preg_match_all('/data-copy-wording="/', $html, $copyMatches);

    expect($copyMatches[0])->toHaveCount(12)
        ->and($html)->toContain('Mẫu Thiệp Mời Tân Gia Đẹp – Tự Tạo Thiệp Online')
        ->and($html)->toContain('Thiệp Mời Tân Gia Cần Ghi Những Thông Tin Gì?')
        ->and($html)->toContain('Nên Gửi Thiệp Mời Tân Gia Trước Bao Nhiêu Ngày?')
        ->and($html)->toContain('Tạo Thiệp Mời Tân Gia Cho Tổ Ấm Mới Của Bạn')
        ->and($html)->toContain('Thành viên Premium (0đ)')
        ->and($html)->toContain('Gói Plus (còn hạn)')
        ->and($html)->toContain('Gói Pro (còn hạn)');
});

it('marks filtered category query URLs as noindex while keeping canonical to base category URL', function (): void {
    $response = $this->get('/thiep-su-kien/tan-gia-nha-moi?mode=invitation');
    $response->assertOk();

    $html = $response->getContent();
    expect($html)
        ->toContain('rel="canonical" href="'.url('/thiep-su-kien/tan-gia-nha-moi').'"')
        ->toContain('noindex, follow');
});
