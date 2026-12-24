<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LegalAndPolicyPagesSeoTest extends TestCase
{
    use RefreshDatabase;

    /**
     * LEGAL-001: Trang /dieu-khoan-dich-vu hiển thị chuẩn SEO, đầy đủ Meta, Schema và 9 điều khoản.
     */
    public function test_terms_page_renders_successfully_with_full_seo_and_schema(): void
    {
        $response = $this->get('/dieu-khoan-dich-vu');
        $response->assertOk();

        $content = $response->getContent();

        // 1. Kiểm tra SEO Title & Description
        $this->assertStringContainsString('Điều Khoản Dịch Vụ — Quy Định Sử Dụng Nền Tảng | ', $content);
        $this->assertStringContainsString('Quy định và điều khoản sử dụng nền tảng tạo thiệp cưới online cao cấp Mây Hẹn', $content);

        // 2. Thẻ Robots & Canonical
        $this->assertStringContainsString('index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1', $content);
        $this->assertStringContainsString(route('terms'), $content);

        // 3. OpenGraph & Twitter Cards
        $this->assertStringContainsString('property="og:title"', $content);
        $this->assertStringContainsString('property="og:description"', $content);
        $this->assertStringContainsString('property="og:image"', $content);

        // 4. Stylesheet & Script
        $this->assertStringContainsString('assets/client/css/pages/legal.css', $content);
        $this->assertStringContainsString('assets/client/js/pages/legal.js', $content);

        // 5. Cấu trúc JSON-LD Schema
        preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $content, $matches);
        $this->assertNotEmpty($matches, 'Trang Điều khoản phải chứa thẻ script JSON-LD');

        $schemaData = json_decode($matches[1], true);
        $this->assertIsArray($schemaData);
        $this->assertArrayHasKey('@graph', $schemaData);

        $graph = $schemaData['@graph'];
        $hasBreadcrumb = false;
        $hasWebPage = false;

        foreach ($graph as $item) {
            if (($item['@type'] ?? '') === 'BreadcrumbList') {
                $hasBreadcrumb = true;
                $this->assertEquals('Trang chủ', $item['itemListElement'][0]['name']);
                $this->assertEquals('Điều khoản dịch vụ', $item['itemListElement'][1]['name']);
            }
            if (($item['@type'] ?? '') === 'WebPage') {
                $hasWebPage = true;
                $this->assertEquals('Điều Khoản Dịch Vụ — Mây Hẹn (mayhen.vn)', $item['name']);
            }
        }

        $this->assertTrue($hasBreadcrumb, 'Cần có BreadcrumbList Schema');
        $this->assertTrue($hasWebPage, 'Cần có WebPage Schema');

        // 6. Kiểm tra các điều khoản cốt lõi
        $this->assertStringContainsString('Chấp Thuận Các Điều Khoản &amp; Phạm Vi Áp Dụng', $content);
        $this->assertStringContainsString('Tài Khoản Người Dùng &amp; Trách Nhiệm Bảo Mật', $content);
        $this->assertStringContainsString('Quyền Sở Hữu Trí Tuệ &amp; Bản Quyền Mẫu Thiệp', $content);
        $this->assertStringContainsString('Tính Năng Mừng Cưới VietQR &amp; Miễn Trừ Trách Nhiệm Tài Chính', $content);
        $this->assertStringContainsString('Các Gói Dịch Vụ, Kích Hoạt Tự Động &amp; Chính Sách Hoàn Tiền', $content);
        $this->assertStringContainsString('Trách Nhiệm Về Nội Dung &amp; Quy Trình Xử Lý Báo Cáo Vi Phạm', $content);
        $this->assertStringContainsString('Cam Kết Thời Gian Hoạt Động (SLA Uptime 99.9%)', $content);
        $this->assertStringContainsString('Lưu Trữ Dữ Liệu Thiệp &amp; Xuất Kỷ Niệm', $content);
        $this->assertStringContainsString('Luật Áp Dụng &amp; Giải Quyết Tranh Chấp', $content);
    }

    /**
     * LEGAL-002: Trang /chinh-sach-bao-mat hiển thị chuẩn SEO, tuân thủ Luật 91/2025/QH15 và Nghị định 13.
     */
    public function test_privacy_page_renders_successfully_with_full_seo_and_schema(): void
    {
        $response = $this->get('/chinh-sach-bao-mat');
        $response->assertOk();

        $content = $response->getContent();

        // 1. Kiểm tra SEO Title & Description
        $this->assertStringContainsString('Chính Sách Bảo Mật Dữ Liệu Cá Nhân — Luật 91/2025/QH15 | ', $content);
        $this->assertStringContainsString('Chính sách bảo vệ dữ liệu cá nhân của Mây Hẹn (mayhen.vn) tuân thủ Luật 91/2025/QH15', $content);

        // 2. Thẻ Robots & Canonical
        $this->assertStringContainsString('index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1', $content);
        $this->assertStringContainsString(route('privacy'), $content);

        // 3. OpenGraph & Twitter Cards
        $this->assertStringContainsString('property="og:title"', $content);
        $this->assertStringContainsString('property="og:description"', $content);
        $this->assertStringContainsString('property="og:image"', $content);

        // 4. Stylesheet & Script
        $this->assertStringContainsString('assets/client/css/pages/legal.css', $content);
        $this->assertStringContainsString('assets/client/js/pages/legal.js', $content);

        // 5. Cấu trúc JSON-LD Schema
        preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $content, $matches);
        $this->assertNotEmpty($matches, 'Trang Bảo mật phải chứa thẻ script JSON-LD');

        $schemaData = json_decode($matches[1], true);
        $this->assertIsArray($schemaData);
        $this->assertArrayHasKey('@graph', $schemaData);

        $graph = $schemaData['@graph'];
        $hasBreadcrumb = false;
        $hasWebPage = false;

        foreach ($graph as $item) {
            if (($item['@type'] ?? '') === 'BreadcrumbList') {
                $hasBreadcrumb = true;
                $this->assertEquals('Trang chủ', $item['itemListElement'][0]['name']);
                $this->assertEquals('Chính sách bảo mật', $item['itemListElement'][1]['name']);
            }
            if (($item['@type'] ?? '') === 'WebPage') {
                $hasWebPage = true;
                $this->assertEquals('Chính Sách Bảo Mật Dữ Liệu Cá Nhân — Mây Hẹn (mayhen.vn)', $item['name']);
            }
        }

        $this->assertTrue($hasBreadcrumb, 'Cần có BreadcrumbList Schema');
        $this->assertTrue($hasWebPage, 'Cần có WebPage Schema');

        // 6. Kiểm tra các điều khoản bảo mật cốt lõi
        $this->assertStringContainsString('Luật Bảo vệ Dữ liệu Cá nhân', $content);
        $this->assertStringContainsString('Luật số 91/2025/QH15', $content);
        $this->assertStringContainsString('Nghị định số 13/2023/NĐ-CP', $content);
        $this->assertStringContainsString('Mục Đích &amp; Nguyên Tắc Xử Lý Dữ Liệu (Data Minimization)', $content);
        $this->assertStringContainsString('Cơ Chế Bảo Vệ Quyền Riêng Tư Đa Tầng', $content);
        $this->assertStringContainsString('Quyền Của Chủ Thể Dữ Liệu (DSAR Protocols)', $content);
        $this->assertStringContainsString('Right to be Forgotten', $content);
        $this->assertStringContainsString('Mã hóa đường truyền TLS 1.3', $content);
        $this->assertStringContainsString('Nhật Ký Kiểm Toán Bảo Mật (Immutable Audit Logs)', $content);
        $this->assertStringContainsString('Thông Tin Liên Hệ Bộ Phận Bảo Vệ Dữ Liệu (DPO)', $content);
    }

    /**
     * LEGAL-003: Cả hai trang hỗ trợ ETag HTTP 304 Not Modified và đạt 0 Database Queries.
     */
    public function test_policy_pages_support_etag_304_and_zero_db_bottleneck(): void
    {
        // === 1. Kiểm tra trang /dieu-khoan-dich-vu ===
        $this->flushHeaders();

        // Request 1: Nạp cache & worker memory
        $termsResp1 = $this->get('/dieu-khoan-dich-vu');
        $termsResp1->assertOk();

        $termsEtag = $termsResp1->headers->get('ETag');
        $this->assertNotNull($termsEtag);
        $this->assertStringContainsString('public', $termsResp1->headers->get('Cache-Control'));

        // Request 2: Kiểm tra 304 Not Modified
        $termsResp2 = $this->withHeaders(['If-None-Match' => $termsEtag])->get('/dieu-khoan-dich-vu');
        $this->assertEquals(304, $termsResp2->getStatusCode());

        // Request 3: Đo lường database queries
        $this->flushHeaders();
        DB::flushQueryLog();
        DB::enableQueryLog();

        $termsResp3 = $this->get('/dieu-khoan-dich-vu');
        $termsResp3->assertOk();

        $this->assertEmpty(DB::getQueryLog(), 'Trang Điều khoản phải đạt 0 câu truy vấn DB!');

        // === 2. Kiểm tra trang /chinh-sach-bao-mat ===
        $this->flushHeaders();

        // Request 1: Nạp cache & worker memory
        $privResp1 = $this->get('/chinh-sach-bao-mat');
        $privResp1->assertOk();

        $privEtag = $privResp1->headers->get('ETag');
        $this->assertNotNull($privEtag);
        $this->assertStringContainsString('public', $privResp1->headers->get('Cache-Control'));

        // Request 2: Kiểm tra 304 Not Modified
        $privResp2 = $this->withHeaders(['If-None-Match' => $privEtag])->get('/chinh-sach-bao-mat');
        $this->assertEquals(304, $privResp2->getStatusCode());

        // Request 3: Đo lường database queries
        $this->flushHeaders();
        DB::flushQueryLog();
        DB::enableQueryLog();

        $privResp3 = $this->get('/chinh-sach-bao-mat');
        $privResp3->assertOk();

        $this->assertEmpty(DB::getQueryLog(), 'Trang Bảo mật phải đạt 0 câu truy vấn DB!');
    }

    /**
     * LEGAL-004: Có liên kết chéo mượt mà giữa các trang chính sách và nút in văn bản.
     */
    public function test_policy_pages_link_to_each_other_and_include_print_support(): void
    {
        $response = $this->get('/dieu-khoan-dich-vu');
        $response->assertOk();
        $content = $response->getContent();

        $this->assertStringContainsString(route('privacy'), $content);
        $this->assertStringContainsString(route('faq'), $content);
        $this->assertStringContainsString('id="mayhen_legal_print_btn"', $content);
    }
}
