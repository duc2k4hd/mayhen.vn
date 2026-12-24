<?php

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

beforeEach(function (): void {
    $this->admin = User::factory()->create([
        'email' => 'admin_blog_studio@mayhen.vn',
        'role' => 'admin',
    ]);
    $this->createdTestFiles = [];
});

afterEach(function (): void {
    foreach ($this->createdTestFiles as $absPath) {
        if (is_file($absPath)) {
            File::delete($absPath);
        }
    }
});

test('trang tạo bài blog nạp TinyMCE Cloud theo APP_KEY_TINYMCE và tự fallback bản local khi trống', function (): void {
    config(['services.tinymce.key' => 'test-tinymce-api-key-123']);

    $cloudRes = $this->actingAs($this->admin)->get(route('admin.blog.create'));
    $cloudRes->assertOk();
    $cloudRes->assertSee('https://cdn.tiny.cloud/1/test-tinymce-api-key-123/tinymce/8/tinymce.min.js', false);
    $cloudRes->assertSee('assets/admin/vendor/slimselect/slimselect.css', false);
    $cloudRes->assertSee('assets/admin/vendor/slimselect/slimselect.min.js', false);
    $cloudRes->assertSee('mayhen_admin_unsaved_modal', false);
    $cloudRes->assertSee('mayhen_admin_unsaved_badge', false);
    $cloudRes->assertSee('mayhenBlogEditorField', false);
    $cloudRes->assertSee('mayhenBlogMediaModal', false);
    $cloudRes->assertSee('mayhenBlogLinkModal', false);
    $cloudRes->assertSee('mayhenBlogHtmlModal', false);
    $cloudRes->assertSee('mayhenBlogOpenCoverMediaBtn', false);
    $cloudRes->assertSee('mayhenBlogPreviewBtn', false);

    config(['services.tinymce.key' => '']);

    $localRes = $this->actingAs($this->admin)->get(route('admin.blog.create'));
    $localRes->assertOk();
    $localRes->assertSee('assets/admin/vendor/tinymce/tinymce.min.js', false);
    $localRes->assertDontSee('cdn.tiny.cloud', false);
});

test('upload ảnh blog nén WebP lưu phẳng trong /assets/client/images/blog và quét được trên Media Picker', function (): void {
    $file = UploadedFile::fake()->image('anh-test-rsvp-cuoi.png', 1200, 675);

    $uploadRes = $this->actingAs($this->admin)
        ->postJson(route('admin.blog.upload_image'), [
            'file' => $file,
            'seo_prefix' => 'test-blog-rsvp',
        ]);

    $uploadRes->assertOk()
        ->assertJsonPath('success', true);

    $location = (string) $uploadRes->json('location');
    expect($location)->toStartWith('/assets/client/images/blog/');
    expect($location)->toEndWith('.webp');

    $absPath = public_path(ltrim($location, '/'));
    $this->createdTestFiles[] = $absPath;
    expect(is_file($absPath))->toBeTrue();
    expect($uploadRes->json('item.width'))->toBe(1200);
    expect($uploadRes->json('item.height'))->toBe(675);

    // Kiểm tra batch upload nhiều ảnh cùng lúc trong Media Picker
    $batchRes = $this->actingAs($this->admin)
        ->postJson(route('admin.blog.upload_image'), [
            'files' => [
                UploadedFile::fake()->image('anh-batch-mot.jpg', 800, 600),
                UploadedFile::fake()->image('anh-batch-hai.png', 800, 600),
            ],
            'seo_prefix' => 'test-batch',
        ]);

    $batchRes->assertOk()->assertJsonPath('success', true);
    expect($batchRes->json('items'))->toHaveCount(2);
    foreach ($batchRes->json('items') as $uploadedItem) {
        $p = public_path(ltrim($uploadedItem['url'], '/'));
        $this->createdTestFiles[] = $p;
        expect(is_file($p))->toBeTrue();
    }

    // Kiểm tra API media-library tìm thấy đúng ảnh vừa upload
    $listRes = $this->actingAs($this->admin)
        ->getJson(route('admin.blog.media_library', ['folder' => 'blog', 'search' => 'anh-test-rsvp-cuoi']));

    $listRes->assertOk()->assertJsonPath('success', true);
    $urls = collect($listRes->json('items'))->pluck('url')->all();
    expect($urls)->toContain($location);
});

test('lưu bài viết chọn ảnh đại diện từ Media Picker, chuẩn hóa URL ảnh trong HTML và hỗ trợ Lưu & Sửa tiếp', function (): void {
    $category = BlogCategory::create([
        'name' => 'Kinh Nghiệm Khách Mời & RSVP',
        'slug' => 'kinh-nghiem-khach-moi-rsvp',
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $rawHtml = '<h2>1. Giới thiệu</h2><p>Nội dung có ảnh nội bộ</p>'
        .'<figure><img src="http://localhost:8000/assets/client/images/blog/demo-1.webp" alt="Ảnh 1"></figure>'
        .'<figure><img src="../../assets/client/images/blog/demo-2.webp" alt="Ảnh 2"></figure>';

    $storeRes = $this->actingAs($this->admin)->post(route('admin.blog.store'), [
        'title' => 'Hướng Dẫn Tạo Form RSVP Chuẩn Đẹp',
        'slug' => 'huong-dan-tao-form-rsvp-chuan-dep',
        'category_id' => $category->id,
        'summary' => 'Tóm tắt hướng dẫn tạo RSVP nhanh cho đám cưới Việt.',
        'content' => $rawHtml,
        'status' => 'published',
        'cover_image_url' => '/assets/client/images/blog/demo-cover.webp',
        'author_name' => 'Ban Biên Tập Mây Hẹn',
        'tags' => 'rsvp cưới, thiệp cưới online',
        'meta_title' => 'Hướng Dẫn Tạo RSVP Cưới Chuẩn Đẹp',
        'meta_description' => 'Cách tạo RSVP cưới miễn phí trong 5 phút và chốt bàn tiệc chính xác.',
        'save_action' => 'stay',
    ]);

    $post = BlogPost::where('slug', 'huong-dan-tao-form-rsvp-chuan-dep')->firstOrFail();
    $storeRes->assertRedirect(route('admin.blog.edit', $post->id));

    expect($post->cover_image_url)->toBe('/assets/client/images/blog/demo-cover.webp');
    expect($post->content)->toContain('src="/assets/client/images/blog/demo-1.webp"');
    expect($post->content)->toContain('src="/assets/client/images/blog/demo-2.webp"');
    expect($post->content)->not->toContain('http://localhost:8000/assets');
    expect($post->content)->not->toContain('../../assets');

    // Mở trang chỉnh sửa và xác minh hiển thị lại đúng ảnh đại diện
    $editRes = $this->actingAs($this->admin)->get(route('admin.blog.edit', $post->id));
    $editRes->assertOk();
    $editRes->assertSee('/assets/client/images/blog/demo-cover.webp', false);
});

test('đổi tên ảnh SEO tự động cập nhật bài viết đang dùng và chặn xóa ảnh đang gắn bài viết nếu chưa force', function (): void {
    $uploadRes = $this->actingAs($this->admin)->postJson(route('admin.blog.upload_image'), [
        'file' => UploadedFile::fake()->image('anh-goc-test-rename.png', 1000, 600),
    ]);
    $uploadRes->assertOk();
    $oldUrl = (string) $uploadRes->json('location');
    $oldAbs = public_path(ltrim($oldUrl, '/'));
    $this->createdTestFiles[] = $oldAbs;

    $post = BlogPost::create([
        'user_id' => $this->admin->id,
        'title' => 'Bài viết kiểm thử đổi tên ảnh',
        'slug' => 'bai-viet-kiem-thu-doi-ten-anh',
        'content' => '<p>Ảnh minh họa</p><figure><img src="'.$oldUrl.'" alt="Minh họa"></figure>',
        'cover_image_url' => $oldUrl,
        'status' => 'published',
        'published_at' => now(),
    ]);

    // 1. Đổi tên ảnh SEO
    $newBase = 'anh-da-doi-ten-seo-'.time();
    $renameRes = $this->actingAs($this->admin)->postJson(route('admin.blog.media_rename'), [
        'url' => $oldUrl,
        'new_name' => $newBase,
    ]);

    $renameRes->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('updated_posts', 1);

    $newUrl = (string) $renameRes->json('new_url');
    $newAbs = public_path(ltrim($newUrl, '/'));
    $this->createdTestFiles[] = $newAbs;

    expect(is_file($oldAbs))->toBeFalse();
    expect(is_file($newAbs))->toBeTrue();

    $post->refresh();
    expect($post->cover_image_url)->toBe($newUrl);
    expect($post->content)->toContain($newUrl);

    // 2. Xóa không có force phải bị chặn (409) vì đang dùng trong bài viết
    $blockedDelete = $this->actingAs($this->admin)->deleteJson(route('admin.blog.media_delete'), [
        'url' => $newUrl,
    ]);
    $blockedDelete->assertStatus(409)->assertJsonPath('in_use', true);
    expect(is_file($newAbs))->toBeTrue();

    // 3. Xóa có force = true sẽ xóa thành công
    $forceDelete = $this->actingAs($this->admin)->deleteJson(route('admin.blog.media_delete'), [
        'url' => $newUrl,
        'force' => true,
    ]);
    $forceDelete->assertOk()->assertJsonPath('success', true);
    expect(is_file($newAbs))->toBeFalse();
});

test('lưu bài viết có meta_keywords dài hơn 255 ký tự, dọn sạch thuộc tính rác bis_size và tự giới hạn meta_description', function (): void {
    $category = BlogCategory::create([
        'name' => 'Cảm Hứng Thiệp Cưới',
        'slug' => 'cam-hung-thiep-cuoi',
        'is_active' => true,
        'sort_order' => 2,
    ]);

    $longKeywords = 'mẫu thiệp cưới hàn quốc, thiệp cưới phong cách hàn quốc, mẫu thiệp cưới hàn quốc pastel, thiệp cưới hàn quốc tối giản, thiệp cưới hàn quốc sang trọng, thiệp cưới online phong cách hàn quốc, thiệp cưới hàn quốc có ảnh, chọn giấy in thiệp cưới hàn quốc, thiệp cưới quiet luxury';
    expect(mb_strlen($longKeywords))->toBeGreaterThan(255);

    $longSummary = str_repeat('Tóm tắt rất dài về thiệp cưới phong cách Hàn Quốc tối giản, tinh tế và dễ đọc cho hai bên gia đình Việt Nam. ', 6);
    $dirtyHtml = '<div class="callout-note" bis_size="{&quot;x&quot;:16,&quot;y&quot;:222}" bis_skin_checked="1"><p>Nội dung chuẩn UTF-8 tiếng Việt</p></div>'
        .'<figure class="image" data-mh-img-active="1" bis_id="abc"><img src="/assets/client/images/blog/demo.webp" alt="Thiệp Hàn Quốc"><figcaption>Chú thích ảnh</figcaption></figure>';

    $res = $this->actingAs($this->admin)->post(route('admin.blog.store'), [
        'title' => 'Mẫu Thiệp Cưới Hàn Quốc Đẹp, Tinh Tế & Cách Chọn Cho Cặp Đôi Việt',
        'slug' => 'mau-thiep-cuoi-han-quoc-test',
        'category_id' => $category->id,
        'summary' => $longSummary,
        'content' => $dirtyHtml,
        'status' => 'draft',
        'meta_keywords' => $longKeywords,
    ]);

    $res->assertRedirect(route('admin.blog.index'));

    $post = BlogPost::where('slug', 'mau-thiep-cuoi-han-quoc-test')->firstOrFail();
    expect($post->meta_keywords)->toBe($longKeywords);
    expect(mb_strlen((string) $post->meta_description))->toBeLessThanOrEqual(500);
    expect($post->content)->not->toContain('bis_size');
    expect($post->content)->not->toContain('bis_skin_checked');
    expect($post->content)->not->toContain('bis_id');
    expect($post->content)->not->toContain('data-mh-img-active');
    expect($post->content)->toContain('Nội dung chuẩn UTF-8 tiếng Việt');
});
