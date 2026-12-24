<?php

declare(strict_types=1);

use App\Models\User;
use App\Models\WeddingProject;

test('public wedding date and planner SEO pages render cleanly with expected H1s', function () {
    $this->get('/xem-ngay-cuoi')
        ->assertOk()
        ->assertSee('Xem Ngày Cưới Hỏi & Tổ Chức Hôn Lễ Online Miễn Phí')
        ->assertSee('application/ld+json', false)
        ->assertSee('almanac3DScene', false)
        ->assertSee('BreadcrumbList', false)
        ->assertSee('HowTo', false);

    $this->get('/xem-ngay-cuoi/ngay-an-hoi')->assertOk();
    $this->get('/to-chuc-dam-cuoi')
        ->assertOk()
        ->assertSee('Tổ Chức Đám Cưới & Lập Kế Hoạch Hôn Lễ Online Miễn Phí')
        ->assertSee('publicHall3DFloor', false)
        ->assertSee('application/ld+json', false);

    $this->get('/to-chuc-dam-cuoi/nghi-le')
        ->assertOk()
        ->assertSee('dichvucong.gov.vn', false)
        ->assertSee('ceremonyTrays3DFloor', false)
        ->assertSee('application/ld+json', false);
});

test('public APIs for date search, comparison, quick budget, and free script templates work without login', function () {
    $this->postJson('/xem-ngay-cuoi/tim-ngay', [
        'year' => 2026,
        'month' => 12,
        'activity' => 'le_thanh_hon',
        'weekends_only' => true,
        'groom_year' => 1996,
        'bride_year' => 1998,
    ])->assertOk()->assertJsonPath('ok', true);

    $this->postJson('/xem-ngay-cuoi/so-sanh', [
        'dates' => ['2026-12-12', '2026-12-13', '2026-12-19'],
        'activity' => 'le_thanh_hon',
    ])->assertOk()->assertJsonPath('data.count', 3);

    $this->postJson('/to-chuc-dam-cuoi/tinh-ngan-sach', [
        'total_budget_vnd' => 200_000_000,
        'guest_count' => 200,
        'seats_per_table' => 10,
    ])->assertOk()
        ->assertJsonPath('data.estimated_tables', 20)
        ->assertJsonPath('data.cost_per_guest_vnd', 1_000_000);

    // Mẫu biên tập chuẩn miễn phí cho khách
    $this->postJson('/to-chuc-dam-cuoi/tao-noi-dung', [
        'script_type' => 'mc_ceremony',
        'groom_name' => 'Minh Quân',
        'bride_name' => 'Thảo Vy',
        'use_ai' => false,
    ])->assertOk()->assertJsonPath('data.source', 'template');

    // Bật AI khi chưa đăng nhập bị chặn 401
    $this->postJson('/to-chuc-dam-cuoi/tao-noi-dung', [
        'script_type' => 'mc_ceremony',
        'groom_name' => 'Minh Quân',
        'bride_name' => 'Thảo Vy',
        'use_ai' => true,
    ])->assertStatus(401);
});

test('personal wedding workspace enforces auth, 403 isolation, budget math, and CSV export', function () {
    $this->get('/to-chuc-dam-cuoi/ho-so')->assertRedirect('/dang-nhap');

    $owner = User::factory()->create(['current_plan_slug' => 'premium']);
    $stranger = User::factory()->create(['current_plan_slug' => 'premium']);

    $res = $this->actingAs($owner)->postJson('/to-chuc-dam-cuoi/ho-so', [
        'groom_name' => 'Hoàng Nam',
        'bride_name' => 'Ngọc Anh',
        'wedding_date' => now()->addMonths(5)->toDateString(),
        'region_style' => 'bac',
        'budget_total_vnd' => 180_000_000,
        'guest_target' => 180,
    ])->assertOk()->assertJsonPath('ok', true);

    $slug = $res->json('project.slug');
    expect($slug)->not->toBeEmpty();

    $project = WeddingProject::where('slug', $slug)->firstOrFail();
    expect($project->tasks()->count())->toBeGreaterThanOrEqual(13);
    expect($project->expenses()->count())->toBe(8);

    // Chủ sở hữu truy cập OK
    $this->actingAs($owner)->get("/to-chuc-dam-cuoi/du-an/{$slug}")
        ->assertOk()
        ->assertSee('Hoàng Nam', false);

    // Người dùng khác bị chặn 403 tuyệt đối
    $this->actingAs($stranger)->get("/to-chuc-dam-cuoi/du-an/{$slug}")->assertForbidden();
    $this->actingAs($stranger)->get("/to-chuc-dam-cuoi/du-an/{$slug}/ngan-sach/xuat-csv")->assertForbidden();

    // Thêm khoản chi có tiền cọc và kiểm tra CSV
    $this->actingAs($owner)->postJson("/to-chuc-dam-cuoi/du-an/{$slug}/ngan-sach", [
        'category' => 'venue_catering',
        'title' => 'Sảnh tiệc Royal',
        'committed_vnd' => 90_000_000,
        'deposit_vnd' => 25_000_000,
        'paid_vnd' => 25_000_000,
    ])->assertOk()
        ->assertJsonPath('summary.total_committed_vnd', 90_000_000)
        ->assertJsonPath('summary.total_paid_vnd', 25_000_000)
        ->assertJsonPath('summary.total_outstanding_vnd', 65_000_000);

    $this->actingAs($owner)->get("/to-chuc-dam-cuoi/du-an/{$slug}/ngan-sach/xuat-csv")
        ->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
});
