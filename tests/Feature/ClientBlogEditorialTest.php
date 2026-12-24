<?php

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->category = BlogCategory::create([
        'name' => 'Phong Cách Cưới',
        'slug' => 'phong-cach-cuoi',
        'is_active' => true,
    ]);

    $this->publishedPost = BlogPost::create([
        'title' => 'Nghệ thuật tổ chức lễ cưới ấm cúng',
        'slug' => 'nghe-thuat-to-chuc-le-cuoi-am-cung',
        'summary' => 'Tóm tắt bài viết đám cưới ấm cúng',
        'content' => '<h2>1. Chọn địa điểm</h2><p>Địa điểm không gian mở.</p><h3>Chi tiết sảnh tiệc</h3><p>Ánh đèn vàng.</p>',
        'category_id' => $this->category->id,
        'status' => 'published',
        'published_at' => now()->subDay(),
        'is_featured' => true,
        'view_count' => 0,
    ]);

    $this->draftPost = BlogPost::create([
        'title' => 'Bài viết nội bộ chưa đăng',
        'slug' => 'bai-viet-noi-bo-chua-dang',
        'content' => '<p>Đang biên soạn</p>',
        'status' => 'draft',
        'published_at' => null,
    ]);
});

test('khach co the xem danh sach cam nang cuoi', function () {
    $response = $this->get(route('blog.index'));

    $response->assertStatus(200);
    $response->assertSee('Cảm Hứng Ngày Chung Đôi');
    $response->assertSee('Nghệ thuật tổ chức lễ cưới ấm cúng');
    $response->assertDontSee('Bài viết nội bộ chưa đăng');
});

test('khach co the loc bai viet theo chuyen muc', function () {
    $response = $this->get(route('blog.index', ['category' => 'phong-cach-cuoi']));

    $response->assertStatus(200);
    $response->assertSee('Nghệ thuật tổ chức lễ cưới ấm cúng');
});

test('khach co the xem chi tiet bai viet da xuat ban kem muc luc tu dong', function () {
    $response = $this->get(route('blog.show', $this->publishedPost->slug));

    $response->assertStatus(200);
    $response->assertSee('Nghệ thuật tổ chức lễ cưới ấm cúng');
    $response->assertSee('Mục Lục Bài Viết');
    $response->assertSee('1. Chọn địa điểm');
    $response->assertSee('Chi tiết sảnh tiệc');
    $response->assertSee('Khám Phá Kho Mẫu Thiệp Ngay');
});

test('bai viet ban nhap tra ve 404 voi khach vang lai nhung cho phep admin xem truoc', function () {
    // Khách vãng lai
    $guestResponse = $this->get(route('blog.show', $this->draftPost->slug));
    $guestResponse->assertStatus(404);

    // Admin xem trước
    $admin = User::factory()->create(['role' => 'admin']);
    $adminResponse = $this->actingAs($admin)->get(route('blog.show', $this->draftPost->slug));
    $adminResponse->assertStatus(200);
    $adminResponse->assertSee('Bài viết nội bộ chưa đăng');
});

test('xem chi tiet bai viet chua day du tien ich doc bai quiet luxury va schema seo', function () {
    $response = $this->get(route('blog.show', $this->publishedPost->slug));

    $response->assertStatus(200);

    // Kiểm tra thanh tiện ích đọc bài (Font size stepper, Bookmark, Copy link, Print)
    $response->assertSee('mayhen_blog_reading_progress', false);
    $response->assertSee('mayhen_blog_toolbar', false);
    $response->assertSee('mayhen_blog_font_stepper', false);
    $response->assertSee('mayhen_blog_bookmark_btn', false);
    $response->assertSee('mayhen_blog_copy_link_btn', false);
    $response->assertSee('mayhen_blog_print_btn', false);

    // Kiểm tra cấu trúc thân bài viết nền trắng và widget mục lục
    $response->assertSee('mayhen_blog_toc_widget', false);
    $response->assertSee('mayhen_blog_article_body', false);
    $response->assertSee('mayhen_blog_back_to_top', false);

    // Kiểm tra cấu trúc SEO Schema JSON-LD
    $response->assertSee('application/ld+json', false);
    $response->assertSee('BlogPosting');
    $response->assertSee('BreadcrumbList');
});

test('xem bai viet lam tang luot doc trong session', function () {
    $this->assertEquals(0, (int) $this->publishedPost->view_count);

    $this->get(route('blog.show', $this->publishedPost->slug));

    $this->assertEquals(1, (int) $this->publishedPost->fresh()->view_count);

    // F5 lại cùng session không tăng liên tục
    $this->get(route('blog.show', $this->publishedPost->slug));
    $this->assertEquals(1, (int) $this->publishedPost->fresh()->view_count);
});
