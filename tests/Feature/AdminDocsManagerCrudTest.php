<?php

use App\Models\User;
use App\Services\DocumentationService;

beforeEach(function () {
    $this->admin = User::factory()->create([
        'email' => 'admin_docs_crud@mayhen.vn',
        'role' => 'admin',
    ]);

    $this->customer = User::factory()->create([
        'email' => 'customer_docs_crud@mayhen.vn',
        'role' => 'customer',
    ]);

    $this->docsService = app(DocumentationService::class);
});

afterEach(function () {
    // Dọn dẹp bất kỳ tệp test nào nếu còn sót lại
    $this->docsService->deleteArticle('client', 'test-category', 'TEST-CLI-999');
    $this->docsService->deleteArticle('admin', 'test-admin-cat', 'TEST-ADM-999');
});

test('non-admin user cannot access docs manager', function () {
    $this->actingAs($this->customer)
        ->get(route('admin.docs_manager.index'))
        ->assertStatus(302);
});

test('admin can access docs manager index and view stat counters', function () {
    $response = $this->actingAs($this->admin)
        ->get(route('admin.docs_manager.index'))
        ->assertOk()
        ->assertViewIs('admin.pages.docs_manager.index')
        ->assertViewHasAll([
            'articles',
            'currentSpace',
            'totalDocs',
            'clientDocsCount',
            'adminDocsCount',
            'categoryOptions',
        ]);

    expect($response['totalDocs'])->toBeGreaterThanOrEqual(1);
});

test('admin can filter docs manager by space and search query', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.docs_manager.index', ['space' => 'client']))
        ->assertOk()
        ->assertSee('Khách Hàng');

    $this->actingAs($this->admin)
        ->get(route('admin.docs_manager.index', ['space' => 'admin']))
        ->assertOk()
        ->assertSee('Admin SOP');
});

test('admin can preview markdown in realtime via preview api', function () {
    $response = $this->actingAs($this->admin)
        ->postJson(route('admin.docs_manager.preview'), [
            'content' => "## 1. Giới thiệu\n\nNội dung thử nghiệm preview **in đậm**.\n",
            'title' => 'Tiêu đề xem thử',
            'summary' => 'Tóm tắt xem thử',
            'category_name' => 'Khởi Đầu Nhanh',
            'space' => 'client',
        ])
        ->assertOk()
        ->assertJsonStructure([
            'success',
            'html_body',
            'toc',
            'title',
            'summary',
            'category_name',
            'space',
        ]);

    expect($response->json('success'))->toBeTrue()
        ->and($response->json('html_body'))->toContain('<h2')
        ->and($response->json('html_body'))->toContain('<strong>in đậm</strong>');
});

test('admin can create, view, update and delete a client doc article cleanly', function () {
    $createPayload = [
        'space' => 'client',
        'category_name' => 'Chuyên Mục Kiểm Thử',
        'new_category_slug' => 'test-category',
        'id' => 'TEST-CLI-999',
        'title' => 'Hướng dẫn kiểm thử tài liệu tự động',
        'summary' => 'Tóm tắt bài viết kiểm thử cho quy trình quản trị tài liệu.',
        'reader' => 'Tester & Developer',
        'order' => 99,
        'tags' => 'test, automated, pest',
        'risk_level' => 'LOW',
        'required_role' => 'all',
        'mapped_page' => '/test-page',
        'mapped_route' => 'test.route',
        'content' => "## 1. Mục tiêu kiểm thử\n\nNội dung Markdown kiểm thử tự động.\n",
    ];

    // 1. Tạo bài viết
    $this->actingAs($this->admin)
        ->post(route('admin.docs_manager.store'), $createPayload)
        ->assertRedirect(route('admin.docs_manager.index', ['space' => 'client']))
        ->assertSessionHas('success');

    // 2. Xác minh bài viết tồn tại ở dạng raw
    $raw = $this->docsService->getArticleRaw('client', 'test-category', 'TEST-CLI-999');
    expect($raw)->not->toBeNull()
        ->and($raw['id'])->toBe('TEST-CLI-999')
        ->and($raw['title'])->toBe('Hướng dẫn kiểm thử tài liệu tự động');

    // 3. Mở màn hình edit
    $this->actingAs($this->admin)
        ->get(route('admin.docs_manager.edit', [
            'space' => 'client',
            'category' => 'test-category',
            'slug' => 'TEST-CLI-999',
        ]))
        ->assertOk()
        ->assertSee('Hướng dẫn kiểm thử tài liệu tự động');

    // 4. Cập nhật bài viết
    $updatePayload = array_merge($createPayload, [
        'title' => 'Hướng dẫn kiểm thử tài liệu ĐÃ CẬP NHẬT',
        'summary' => 'Tóm tắt đã được cập nhật thành công.',
        'content' => "## 1. Mục tiêu kiểm thử đã cập nhật\n\nNội dung mới.\n",
    ]);

    $this->actingAs($this->admin)
        ->put(route('admin.docs_manager.update', [
            'space' => 'client',
            'category' => 'test-category',
            'slug' => 'TEST-CLI-999',
        ]), $updatePayload)
        ->assertRedirect(route('admin.docs_manager.index', ['space' => 'client']))
        ->assertSessionHas('success');

    $rawUpdated = $this->docsService->getArticleRaw('client', 'test-category', 'TEST-CLI-999');
    expect($rawUpdated['title'])->toBe('Hướng dẫn kiểm thử tài liệu ĐÃ CẬP NHẬT');

    // 5. Xóa bài viết
    $this->actingAs($this->admin)
        ->delete(route('admin.docs_manager.destroy', [
            'space' => 'client',
            'category' => 'test-category',
            'slug' => 'TEST-CLI-999',
        ]))
        ->assertRedirect(route('admin.docs_manager.index', ['space' => 'client']))
        ->assertSessionHas('success');

    $rawDeleted = $this->docsService->getArticleRaw('client', 'test-category', 'TEST-CLI-999');
    expect($rawDeleted)->toBeNull();
});

test('admin can access edit page of real existing article without fatal error', function () {
    $this->actingAs($this->admin)
        ->get('/admin/docs-manager/client/getting-started/CLI-START-001/edit')
        ->assertOk()
        ->assertViewIs('admin.pages.docs_manager.edit')
        ->assertSee('CLI-START-001')
        ->assertViewHasAll(['allArticles', 'docsImages']);
});

test('docs editor canvas receives allArticles and docsImages and renders image with caption and internal links in preview', function () {
    // 1. Kiểm tra màn hình Create truyền đúng allArticles và docsImages
    $this->actingAs($this->admin)
        ->get(route('admin.docs_manager.create'))
        ->assertOk()
        ->assertViewHasAll([
            'allArticles',
            'docsImages',
            'categoryOptions',
        ]);

    // 2. Kiểm tra API preview render đúng hình ảnh có caption và internal links
    $contentWithImageAndLink = "## Xem tiếp bài viết:\n\n"
        ."- [Hướng dẫn đăng ký tài khoản & khảo sát Onboarding 4 bước](/docs/getting-started/CLI-START-002)\n\n"
        ."![Giao diện Trang chủ Mây Hẹn](/assets/client/docs/images/client/01-getting-started/cli-start-001-step-1.png)\n"
        .'*Giao diện Trang chủ Mây Hẹn: Tôn vinh nét đẹp thanh lịch.*';

    $response = $this->actingAs($this->admin)
        ->postJson(route('admin.docs_manager.preview'), [
            'content' => $contentWithImageAndLink,
            'title' => 'Bài viết có ảnh và link nội bộ',
            'category_name' => 'Khởi Đầu Nhanh',
            'space' => 'client',
        ])
        ->assertOk();

    $html = $response->json('html_body');

    // Link nội bộ phải được render thẻ a chuẩn
    expect($html)->toContain('<a href="/docs/getting-started/CLI-START-002"')
        ->and($html)->toContain('Hướng dẫn đăng ký tài khoản &amp; khảo sát Onboarding 4 bước');

    // Ảnh phải được render trong thẻ figure/img
    expect($html)->toContain('<img')
        ->and($html)->toContain('/assets/client/docs/images/client/01-getting-started/cli-start-001-step-1.png');
});

test('admin can create and delete an admin SOP doc article', function () {
    $createPayload = [
        'space' => 'admin',
        'category_name' => 'Quy Trình Vận Hành Thử Nghiệm',
        'new_category_slug' => 'test-admin-cat',
        'id' => 'TEST-ADM-999',
        'title' => 'Quy trình xử lý sự cố thử nghiệm',
        'summary' => 'SOP hướng dẫn nội bộ cho quản trị viên.',
        'reader' => 'Super Admin',
        'order' => 1,
        'tags' => 'sop, admin, test',
        'risk_level' => 'HIGH',
        'required_role' => 'admin',
        'content' => "## 1. Quy chuẩn SOP\n\nCác bước thực hiện khi gặp sự cố.\n",
    ];

    $this->actingAs($this->admin)
        ->post(route('admin.docs_manager.store'), $createPayload)
        ->assertRedirect(route('admin.docs_manager.index', ['space' => 'admin']));

    $raw = $this->docsService->getArticleRaw('admin', 'test-admin-cat', 'TEST-ADM-999');
    expect($raw)->not->toBeNull()
        ->and($raw['risk_level'])->toBe('HIGH')
        ->and($raw['required_role'])->toBe('admin');

    // Xóa bài viết
    $this->actingAs($this->admin)
        ->delete(route('admin.docs_manager.destroy', [
            'space' => 'admin',
            'category' => 'test-admin-cat',
            'slug' => 'TEST-ADM-999',
        ]))
        ->assertRedirect(route('admin.docs_manager.index', ['space' => 'admin']));

    expect($this->docsService->getArticleRaw('admin', 'test-admin-cat', 'TEST-ADM-999'))->toBeNull();
});
