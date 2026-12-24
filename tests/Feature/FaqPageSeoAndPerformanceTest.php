<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FaqPageSeoAndPerformanceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * FAQ-001: Trang /cau-hoi-thuong-gap tải thành công với đầy đủ thẻ SEO Meta chuẩn.
     */
    public function test_faq_page_renders_successfully_with_full_seo_meta_tags(): void
    {
        $response = $this->get('/cau-hoi-thuong-gap');

        $response->assertOk();
        $content = $response->getContent();

        // 1. Thẻ Title & Description
        $this->assertStringContainsString('Câu Hỏi Thường Gặp (FAQ) Về Thiệp Cưới Online | ', $content);
        $this->assertStringContainsString('Tổng hợp và giải đáp 100% câu hỏi thường gặp về tạo thiệp cưới online Mây Hẹn', $content);

        // 2. Thẻ Robots & Canonical
        $this->assertStringContainsString('index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1', $content);
        $this->assertStringContainsString(route('faq'), $content);

        // 3. OpenGraph & Twitter Cards
        $this->assertStringContainsString('property="og:title"', $content);
        $this->assertStringContainsString('property="og:description"', $content);
        $this->assertStringContainsString('property="og:image"', $content);

        // 4. Stylesheet & Script thuần
        $this->assertStringContainsString('assets/client/css/pages/faq.css', $content);
        $this->assertStringContainsString('assets/client/js/pages/faq.js', $content);
    }

    /**
     * FAQ-002: Trang /cau-hoi-thuong-gap tích hợp cấu trúc dữ liệu JSON-LD Schema đầy đủ (BreadcrumbList & FAQPage 20 câu hỏi).
     */
    public function test_faq_page_contains_complete_faqpage_and_breadcrumb_schema(): void
    {
        $response = $this->get('/cau-hoi-thuong-gap');
        $response->assertOk();

        $content = $response->getContent();

        // Trích xuất JSON-LD Schema
        preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $content, $matches);
        $this->assertNotEmpty($matches, 'Trang FAQ phải chứa thẻ script JSON-LD');

        $schemaData = json_decode($matches[1], true);
        $this->assertIsArray($schemaData);
        $this->assertArrayHasKey('@graph', $schemaData);

        $graph = $schemaData['@graph'];
        $breadcrumb = null;
        $faqPage = null;

        foreach ($graph as $item) {
            if (($item['@type'] ?? '') === 'BreadcrumbList') {
                $breadcrumb = $item;
            }
            if (($item['@type'] ?? '') === 'FAQPage') {
                $faqPage = $item;
            }
        }

        // Kiểm tra BreadcrumbList
        $this->assertNotNull($breadcrumb);
        $this->assertCount(2, $breadcrumb['itemListElement']);
        $this->assertEquals('Trang chủ', $breadcrumb['itemListElement'][0]['name']);
        $this->assertEquals('Câu hỏi thường gặp', $breadcrumb['itemListElement'][1]['name']);

        // Kiểm tra FAQPage & 20 Questions
        $this->assertNotNull($faqPage);
        $this->assertEquals('Câu Hỏi Thường Gặp (FAQ) Về Thiệp Cưới Online — Mây Hẹn (mayhen.vn)', $faqPage['name']);
        $this->assertArrayHasKey('mainEntity', $faqPage);

        $questions = $faqPage['mainEntity'];
        $this->assertCount(20, $questions, 'FAQPage Schema phải chứa đầy đủ 20 câu hỏi chuẩn hóa');

        foreach ($questions as $q) {
            $this->assertEquals('Question', $q['@type']);
            $this->assertNotEmpty($q['name']);
            $this->assertEquals('Answer', $q['acceptedAnswer']['@type']);
            $this->assertNotEmpty($q['acceptedAnswer']['text']);
        }
    }

    /**
     * FAQ-003: Giao diện hiển thị đầy đủ 6 nhóm chuyên mục, ô tìm kiếm và thẻ hỗ trợ tư vấn.
     */
    public function test_faq_page_displays_all_categories_and_key_interactive_elements(): void
    {
        $response = $this->get('/cau-hoi-thuong-gap');
        $response->assertOk();
        $content = $response->getContent();

        // 1. Kiểm tra 6 nhóm chuyên mục
        $this->assertStringContainsString('Khởi Tạo &amp; Trải Nghiệm Mẫu Thiệp', $content);
        $this->assertStringContainsString('Tương Tác Khách Mời, RSVP &amp; Đón Khách', $content);
        $this->assertStringContainsString('Hộp Mừng Cưới &amp; Mã VietQR 24/7', $content);
        $this->assertStringContainsString('Gửi Thiệp, Tương Thích &amp; Hiển Thị Mạng Xã Hội', $content);
        $this->assertStringContainsString('Gói Cước, Thanh Toán &amp; Thời Hạn Lưu Trữ', $content);
        $this->assertStringContainsString('Bảo Mật, Quyền Riêng Tư &amp; An Toàn Dữ Liệu', $content);

        // 2. Ô tìm kiếm câu hỏi tức thì
        $this->assertStringContainsString('id="mayhen_faq_search_input"', $content);
        $this->assertStringContainsString('id="mayhen_faq_search_clear"', $content);

        // 3. Khung hỗ trợ tư vấn trực tiếp
        $this->assertStringContainsString('Hai Bạn Vẫn Còn Thắc Mắc Khác?', $content);
        $this->assertStringContainsString('zalo.me/0968988636', $content);
        $this->assertStringContainsString(route('docs.index'), $content);
    }

    /**
     * FAQ-004: Tốc độ cao cực hạn — Đạt 0 Database Query và hỗ trợ HTTP 304 Not Modified qua ETag.
     */
    public function test_faq_page_supports_etag_304_and_zero_db_queries(): void
    {
        $this->flushHeaders();

        // Request 1: Nạp cache & worker memory
        $firstResp = $this->get('/cau-hoi-thuong-gap');
        $firstResp->assertOk();

        $etag = $firstResp->headers->get('ETag');
        $this->assertNotNull($etag);
        $this->assertStringContainsString('public', $firstResp->headers->get('Cache-Control'));

        // Request 2: Kiểm tra HTTP 304 Not Modified
        $secondResp = $this->withHeaders(['If-None-Match' => $etag])->get('/cau-hoi-thuong-gap');
        $this->assertEquals(304, $secondResp->getStatusCode());

        $this->flushHeaders();

        // Request 3: Đo lường Database Query (phải đạt tuyệt đối 0 queries)
        DB::flushQueryLog();
        DB::enableQueryLog();

        $thirdResp = $this->get('/cau-hoi-thuong-gap');
        $thirdResp->assertOk();

        $queries = DB::getQueryLog();
        $this->assertEmpty($queries, 'Trang FAQ phải đạt tuyệt đối 0 câu truy vấn DB!');
    }
}
