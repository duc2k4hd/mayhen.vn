<?php

declare(strict_types=1);

use App\Models\InvitationTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('trang /tao-thiep-tu-dong đạt chuẩn SEO on-page, technical SEO và JSON-LD hợp lệ', function (): void {
    $response = $this->get('/tao-thiep-tu-dong');

    $response->assertOk();

    $html = $response->getContent();
    $canonicalUrl = route('curated.create');

    // 1. Tiêu đề chuẩn minh bạch, meta description, canonical, không còn meta keywords và cho phép lập chỉ mục
    expect($html)
        ->toContain('<title>Tạo Thiệp Cưới Bằng AI, Tạo Thiệp Mời Cưới Nhanh Miễn Phí | ')
        ->toContain('<link rel="canonical" href="'.$canonicalUrl.'">')
        ->toContain('<meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">')
        ->not->toContain('<meta name="keywords"')
        ->toContain('Tạo Thiệp Cưới Bằng AI')
        ->toContain('tạo thiệp cưới nhanh')
        ->not->toContain('trong 30 giây');

    // 2. Đúng 1 thẻ <h1> duy nhất trên toàn trang
    preg_match_all('/<h1\b[^>]*>.*?<\/h1>/is', $html, $h1Matches);
    expect($h1Matches[0])->toHaveCount(1);

    // 3. JSON-LD parse hợp lệ, có BreadcrumbList + WebApplication + FAQPage và không dùng đánh giá giả
    preg_match_all('/<script type="application\/ld\+json">\s*(.*?)\s*<\/script>/is', $html, $schemaMatches);
    expect($schemaMatches[1])->not->toBeEmpty();

    $foundWebApp = false;
    $foundBreadcrumb = false;
    $foundFaq = false;

    foreach ($schemaMatches[1] as $rawJson) {
        $decoded = json_decode($rawJson, true, 512, JSON_THROW_ON_ERROR);
        expect($decoded)->toBeArray();
        $graph = $decoded['@graph'] ?? [$decoded];
        foreach ($graph as $node) {
            $type = $node['@type'] ?? '';
            if ($type === 'WebApplication') {
                $foundWebApp = true;
                expect($node)->not->toHaveKey('aggregateRating');
                expect($node['url'] ?? null)->toBe($canonicalUrl);
            }
            if ($type === 'BreadcrumbList') {
                $foundBreadcrumb = true;
            }
            if ($type === 'FAQPage') {
                $foundFaq = true;
                expect($node['mainEntity'] ?? [])->toHaveCount(10);
            }
        }
    }

    expect($foundWebApp)->toBeTrue()
        ->and($foundBreadcrumb)->toBeTrue()
        ->and($foundFaq)->toBeTrue();

    // 4. Bài viết landing page thân thiện, không để lộ thuật ngữ kỹ thuật/nội bộ
    preg_match('/<article class="mayhen_curated_seo_article[^"]*".*?<\/article>/is', $html, $articleMatch);
    expect($articleMatch)->not->toBeEmpty();
    $articleText = strip_tags($articleMatch[0]);

    expect($articleText)
        ->toContain('Hướng Dẫn 4 Bước Tạo Thiệp Cưới Bằng AI')
        ->toContain('Bước 1')
        ->toContain('Bước 4')
        ->not->toContain('Laravel')
        ->not->toContain('Blade')
        ->not->toContain('Webhook')
        ->not->toContain('RBAC')
        ->not->toContain('Master Prompt')
        ->not->toContain('Curated 7')
        ->not->toContain('Variant A')
        ->not->toContain('Admin');
});

test('các đường dẫn riêng tư (/tao-thiep và /tao-thiep-tu-dong/khoi-tao) vẫn được khóa noindex và robots.txt đúng chuẩn', function (): void {
    InvitationTemplate::create([
        'slug' => 'mau-thiep-seo-test',
        'name' => 'Mẫu Thiệp SEO Test',
        'category' => 'minimal',
        'thumbnail_url' => '/assets/client/images/placeholder.webp',
        'demo_url' => '/xem-thu/mau-thiep-seo-test',
        'default_config' => ['tier' => 'free'],
        'current_version' => 'v1',
        'is_active' => true,
    ]);

    $editorResponse = $this->get('/tao-thiep');
    $editorResponse->assertOk();
    expect($editorResponse->getContent())->toContain('<meta name="robots" content="noindex, nofollow">');

    $user = User::factory()->create(['role' => 'customer']);
    $aliasResponse = $this->actingAs($user)->get('/tao-thiep-tu-dong/khoi-tao');
    $aliasResponse->assertOk();
    expect($aliasResponse->getContent())
        ->toContain('<meta name="robots" content="noindex, nofollow">')
        ->toContain('<link rel="canonical" href="'.route('curated.create').'">');

    $robotsTxt = file_get_contents(public_path('robots.txt'));
    expect($robotsTxt)
        ->toContain('Allow: /tao-thiep-tu-dong')
        ->toContain('Disallow: /tao-thiep')
        ->toContain('Disallow: /tao-thiep-tu-dong/');

    $sitemapResponse = $this->get('/sitemap-pages.xml');
    $sitemapResponse->assertOk();
    expect($sitemapResponse->getContent())->toContain(route('curated.create'));
});
