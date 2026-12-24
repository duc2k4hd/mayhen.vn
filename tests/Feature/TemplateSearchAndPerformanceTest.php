<?php

use App\Http\Controllers\Client\TemplateController;
use App\Models\InvitationTemplate;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    TemplateController::clearMemoization();
    Cache::forget('mayhen_active_templates_collection');
});

test('tim kiem mau thiep da tu khoa tokenized va khong dau hoat dong chinh xac', function () {
    // Seed mẫu giả định nếu chưa có
    InvitationTemplate::query()->firstOrCreate(
        ['slug' => 'ngay-tinh-yeu-dom-hoa'],
        [
            'name' => 'Ngày Tình Yêu Đơm Hoa',
            'category' => 'floral',
            'thumbnail_url' => '/test-thumb-1.jpg',
            'demo_url' => '/xem-thu/ngay-tinh-yeu-dom-hoa',
            'default_config' => ['tier' => 'plus'],
            'is_active' => true,
            'is_featured' => true,
            'usage_count' => 120,
        ]
    );

    InvitationTemplate::query()->firstOrCreate(
        ['slug' => 'hanh-phuc-mang-ten-chung-minh'],
        [
            'name' => 'Hạnh Phúc Mang Tên Chúng Mình',
            'category' => 'romantic',
            'thumbnail_url' => '/test-thumb-2.jpg',
            'demo_url' => '/xem-thu/hanh-phuc-mang-ten-chung-minh',
            'default_config' => ['tier' => 'pro'],
            'is_active' => true,
            'is_featured' => false,
            'usage_count' => 95,
        ]
    );

    InvitationTemplate::query()->firstOrCreate(
        ['slug' => 'giua-muon-ngan-vi-sao'],
        [
            'name' => 'Giữa Muôn Ngàn Vì Sao',
            'category' => 'minimal',
            'thumbnail_url' => '/test-thumb-3.jpg',
            'demo_url' => '/xem-thu/giua-muon-ngan-vi-sao',
            'default_config' => ['tier' => 'free'],
            'is_active' => true,
            'is_featured' => true,
            'usage_count' => 300,
        ]
    );

    TemplateController::clearMemoization();
    Cache::forget('mayhen_active_templates_collection');

    // 1. Tìm "ngày mình" (có chứa từ "ngày" và từ "mình")
    $response = $this->get(route('templates.index', ['q' => 'ngày mình']));
    $response->assertStatus(200);
    $response->assertSee('Ngày Tình Yêu Đơm Hoa', false);
    $response->assertSee('Hạnh Phúc Mang Tên Chúng Mình', false);
    $response->assertSee('class="mayhen_templates_search_submit">Tìm Kiếm</button>', false);

    // 2. Tìm không dấu "ngay minh"
    $responseNoAccent = $this->get(route('templates.index', ['q' => 'ngay minh']));
    $responseNoAccent->assertStatus(200);
    $responseNoAccent->assertSee('Ngày Tình Yêu Đơm Hoa', false);
    $responseNoAccent->assertSee('Hạnh Phúc Mang Tên Chúng Mình', false);

    // 3. Tìm "vì sao" -> chỉ thấy "Giữa Muôn Ngàn Vì Sao"
    $responseStar = $this->get(route('templates.index', ['q' => 'vì sao']));
    $responseStar->assertStatus(200);
    $responseStar->assertSee('Giữa Muôn Ngàn Vì Sao', false);
    $responseStar->assertDontSee('Hạnh Phúc Mang Tên Chúng Mình', false);

    // 4. Tìm từ khóa không tồn tại
    $responseEmpty = $this->get(route('templates.index', ['q' => 'tu-khoa-hoan-toan-khong-ton-tai-xyz']));
    $responseEmpty->assertStatus(200);
    $responseEmpty->assertSee('Không tìm thấy mẫu thiệp phù hợp trong tiêu chí lọc này.', false);
});

test('trang mau thiep dat zero db bottleneck tren cac luot truy cap lap lai va ho tro 304 not modified', function () {
    // Làm ấm cache tầng 2
    $this->get(route('templates.index'));

    // Bật query log
    DB::enableQueryLog();

    $response = $this->get(route('templates.index', ['q' => 'ngày']));
    $response->assertStatus(200);

    // Kiểm tra 0 query vào bảng templates (dữ liệu được lấy 100% từ RAM / Cache)
    $queries = DB::getQueryLog();
    $templateQueries = array_filter($queries, fn ($q) => str_contains($q['query'], 'invitation_templates'));
    expect($templateQueries)->toBeEmpty();

    // Kiểm tra ETag & HTTP 304 Not Modified
    $etag = $response->headers->get('ETag');
    expect($etag)->not->toBeNull();

    $response304 = $this->withHeaders(['If-None-Match' => $etag])
        ->get(route('templates.index', ['q' => 'ngày']));

    $response304->assertStatus(304);
});
