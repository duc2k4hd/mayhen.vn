<?php

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create([
        'role' => 'admin',
    ]);

    $this->category = BlogCategory::create([
        'name' => 'Nghi Thức Lễ Cưới',
        'slug' => 'nghi-thuc-le-cuoi',
        'description' => 'Chuyên đề nghi lễ hôn nhân',
        'sort_order' => 1,
        'is_active' => true,
    ]);
});

test('quan tri vien co the xem danh sach bai viet blog', function () {
    BlogPost::create([
        'title' => 'Cẩm nang đám cưới 2026',
        'slug' => 'cam-nang-dam-cuoi-2026',
        'content' => '<h2>Nội dung</h2><p>Chi tiết bài viết</p>',
        'category_id' => $this->category->id,
        'status' => 'published',
        'published_at' => now(),
    ]);

    $response = $this->actingAs($this->admin)->get(route('admin.blog.index'));

    $response->assertStatus(200);
    $response->assertSee('Cẩm nang đám cưới 2026');
    $response->assertSee('Quản Lý Bài Viết');
});

test('quan tri vien co the tao bai viet cam nang moi', function () {
    $response = $this->actingAs($this->admin)->post(route('admin.blog.store'), [
        'title' => 'Xu hướng thiệp cưới tối giản Quiet Luxury',
        'slug' => 'xu-huong-thiep-cuoi-toi-gian-quiet-luxury',
        'category_id' => $this->category->id,
        'summary' => 'Tóm tắt bài viết phong cách Quiet Luxury',
        'content' => '<h2>1. Định nghĩa</h2><p>Nội dung chi tiết về phong cách tối giản.</p>',
        'author_name' => 'Biên Tập Viên Mây Hẹn',
        'status' => 'published',
        'published_at' => now()->format('Y-m-d H:i:s'),
        'tags' => 'Quiet Luxury, Thiệp Cưới',
        'is_featured' => 1,
    ]);

    $response->assertRedirect(route('admin.blog.index'));
    $this->assertDatabaseHas('blog_posts', [
        'slug' => 'xu-huong-thiep-cuoi-toi-gian-quiet-luxury',
        'author_name' => 'Biên Tập Viên Mây Hẹn',
        'status' => 'published',
        'is_featured' => 1,
    ]);
});

test('quan tri vien co the cap nhat bai viet', function () {
    $post = BlogPost::create([
        'title' => 'Bài viết gốc',
        'slug' => 'bai-viet-goc',
        'content' => '<p>Nội dung cũ</p>',
        'status' => 'draft',
    ]);

    $response = $this->actingAs($this->admin)->put(route('admin.blog.update', $post->id), [
        'title' => 'Bài viết đã cập nhật',
        'slug' => 'bai-viet-da-cap-nhat',
        'category_id' => $this->category->id,
        'content' => '<h2>Nội dung mới</h2><p>Đã sửa đổi</p>',
        'status' => 'published',
    ]);

    $response->assertRedirect(route('admin.blog.index'));
    $this->assertDatabaseHas('blog_posts', [
        'id' => $post->id,
        'title' => 'Bài viết đã cập nhật',
        'status' => 'published',
    ]);
});

test('quan tri vien co the chuyen trang thai xuat ban bai viet qua toggle ajax', function () {
    $post = BlogPost::create([
        'title' => 'Bài viết nháp',
        'slug' => 'bai-viet-nhap',
        'content' => '<p>Chờ duyệt</p>',
        'status' => 'draft',
    ]);

    $response = $this->actingAs($this->admin)->postJson(route('admin.blog.toggle_publish', $post->id));

    $response->assertStatus(200);
    $response->assertJson(['success' => true, 'status' => 'published']);
    expect($post->fresh()->status)->toBe('published');
});

test('quan tri vien co the tao chuyen muc blog moi', function () {
    $response = $this->actingAs($this->admin)->post(route('admin.blog.categories.store'), [
        'name' => 'Trang Trí Sân Vườn',
        'slug' => 'trang-tri-san-vuon',
        'description' => 'Xu hướng tiệc ngoài trời',
        'sort_order' => 5,
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('blog_categories', [
        'slug' => 'trang-tri-san-vuon',
    ]);
});

test('nguoi dung thuong khong the truy cap trang quan tri blog', function () {
    $user = User::factory()->create(['role' => 'client']);

    $response = $this->actingAs($user)->get(route('admin.blog.index'));

    $response->assertRedirect();
});
