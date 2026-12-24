<?php

use App\Models\Guest;
use App\Models\GuestResponse;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\Order;
use App\Models\Plan;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\Wedding;
use App\Services\AnalyticsReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create([
        'name' => 'Quản Trị Viên Phân Tích',
        'email' => 'admin-analytics@mayhen.vn',
        'role' => 'admin',
    ]);

    $this->customer = User::factory()->create([
        'name' => 'Khách Hàng',
        'email' => 'customer-analytics@gmail.com',
        'role' => 'customer',
    ]);
});

test('it prevents unauthorized users from accessing analytics dashboard', function () {
    $this->get(route('admin.analytics.index'))
        ->assertRedirect(route('admin.login'));

    $this->actingAs($this->customer)
        ->get(route('admin.analytics.index'))
        ->assertRedirect(route('admin.login'));
});

test('it allows admin to view analytics dashboard revenue tab by default', function () {
    $plan = Plan::create([
        'name' => 'Gói Trọn Đời',
        'slug' => 'lifetime',
        'price' => 499000,
        'is_active' => true,
    ]);

    Order::create([
        'user_id' => $this->customer->id,
        'plan_id' => $plan->id,
        'order_code' => 'MH-AN-01',
        'amount' => 449000,
        'status' => 'paid',
        'paid_at' => now(),
    ]);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.analytics.index'));

    $response->assertSuccessful();
    $response->assertSee('Trung Tâm Phân Tích & Báo Cáo Toàn Diện');
    $response->assertSee('Doanh Thu Thực Thu');
    $response->assertSee('449.000 đ');
});

test('it parses date ranges correctly in analytics service', function () {
    $service = app(AnalyticsReportService::class);

    $range7 = $service->parseDateRange('7_days');
    expect($range7['label'])->toBe('7 ngày qua');
    expect((int) $range7['start']->diffInDays($range7['end']) + 1)->toBe(7);

    $rangeMonth = $service->parseDateRange('this_month');
    expect($rangeMonth['label'])->toContain('Tháng này');
});

test('it displays acquisition funnel tab with conversion steps', function () {
    $wedding = Wedding::create([
        'user_id' => $this->customer->id,
        'groom_name' => 'Hoàng Nam',
        'bride_name' => 'Mai Phương',
        'wedding_date' => now()->addDays(30),
    ]);

    $template = InvitationTemplate::create([
        'name' => 'The Celestial Silk',
        'slug' => 'the-celestial-silk',
        'thumbnail_url' => '/assets/images/default.jpg',
        'is_active' => true,
    ]);

    $invitation = Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $template->id,
        'slug' => 'hoang-nam-mai-phuong',
        'is_published' => true,
    ]);

    DB::table('invitation_views')->insert([
        'invitation_id' => $invitation->id,
        'wedding_id' => $wedding->id,
        'visitor_hash' => hash('sha256', '127.0.0.1'),
        'viewed_at' => now(),
    ]);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.analytics.index', ['tab' => 'funnel']));

    $response->assertSuccessful();
    $response->assertSee('Hành Trình Chuyển Đổi');
    $response->assertSee('LƯỢT XEM MẪU');
    $response->assertSee('BẮT ĐẦU TẠO DỰ ÁN CƯỚI');
    $response->assertSee('THIỆP ĐÃ XUẤT BẢN CÔNG KHAI');
});

test('it displays template performance tab with usage rates', function () {
    $wedding = Wedding::create([
        'user_id' => $this->customer->id,
        'groom_name' => 'Tuấn',
        'bride_name' => 'Mai',
        'wedding_date' => now()->addDays(20),
    ]);

    $template = InvitationTemplate::create([
        'name' => 'Royal Velvet Ruby',
        'slug' => 'royal-velvet-ruby',
        'thumbnail_url' => '/assets/images/default.jpg',
        'default_config' => ['tier' => 'vip'],
        'is_active' => true,
    ]);

    Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $template->id,
        'slug' => 'tuan-mai-vip',
        'is_published' => true,
    ]);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.analytics.index', ['tab' => 'templates']));

    $response->assertSuccessful();
    $response->assertSee('Royal Velvet Ruby');
    $response->assertSee('royal-velvet-ruby');
    $response->assertSee('VIP');
});

test('it displays rsvp analytics tab and calculates headcount correctly', function () {
    $wedding = Wedding::create([
        'user_id' => $this->customer->id,
        'groom_name' => 'Minh Triết',
        'bride_name' => 'Khánh Linh',
        'wedding_date' => now()->addDays(20),
    ]);

    // Khách 1: Tham dự + 1 người đi kèm = 2
    $g1 = Guest::create([
        'wedding_id' => $wedding->id,
        'name' => 'Bác Tuấn',
        'group_name' => 'Nhà Trai',
        'opened_at' => now(),
    ]);
    GuestResponse::create([
        'wedding_id' => $wedding->id,
        'guest_id' => $g1->id,
        'guest_name' => 'Bác Tuấn',
        'attending_status' => 'attending',
        'adults_count' => 2,
        'children_count' => 0,
    ]);

    // Khách 2: Tham dự + 0 = 1
    $g2 = Guest::create([
        'wedding_id' => $wedding->id,
        'name' => 'Cô Lan',
        'group_name' => 'Nhà Gái',
        'opened_at' => now(),
    ]);
    GuestResponse::create([
        'wedding_id' => $wedding->id,
        'guest_id' => $g2->id,
        'guest_name' => 'Cô Lan',
        'attending_status' => 'attending',
        'adults_count' => 1,
        'children_count' => 0,
    ]);

    // Khách 3: Báo bận
    $g3 = Guest::create([
        'wedding_id' => $wedding->id,
        'name' => 'Bạn Huy',
        'group_name' => 'Nhà Trai',
    ]);
    GuestResponse::create([
        'wedding_id' => $wedding->id,
        'guest_id' => $g3->id,
        'guest_name' => 'Bạn Huy',
        'attending_status' => 'declined',
        'adults_count' => 0,
        'children_count' => 0,
    ]);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.analytics.index', ['tab' => 'rsvp']));

    $response->assertSuccessful();
    $response->assertSee('Tổng Số Khách Mời');
    $response->assertSee('3'); // 3 khách
    $response->assertSee('3 người'); // 2 + 1 = 3 headcount
});

test('it displays operations metrics tab with ticket resolution rates', function () {
    SupportTicket::create([
        'user_id' => $this->customer->id,
        'ticket_code' => 'TK-9901',
        'subject' => 'Hỏi về thời hạn lưu trữ thiệp cưới',
        'body' => 'Chi tiết câu hỏi hỗ trợ khách hàng',
        'status' => 'resolved',
        'priority' => 'normal',
    ]);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.analytics.index', ['tab' => 'operations']));

    $response->assertSuccessful();
    $response->assertSee('Tỷ Lệ Giải Quyết Ticket');
    $response->assertSee('100%');
});

test('it exports revenue analytics report to csv with utf8 bom', function () {
    $plan = Plan::create([
        'name' => 'Gói Vĩnh Cửu',
        'slug' => 'forever',
        'price' => 599000,
        'is_active' => true,
    ]);

    Order::create([
        'user_id' => $this->customer->id,
        'plan_id' => $plan->id,
        'order_code' => 'MH-EXPORT-CSV',
        'amount' => 599000,
        'status' => 'paid',
        'paid_at' => now(),
    ]);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.analytics.export', ['tab' => 'revenue']));

    $response->assertSuccessful();
    $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    $content = $response->streamedContent();

    expect($content)->toContain('MH-EXPORT-CSV');
    expect($content)->toContain('599.000 đ');
});

test('it exports rsvp analytics report to csv', function () {
    $wedding = Wedding::create([
        'user_id' => $this->customer->id,
        'groom_name' => 'Đức Anh',
        'bride_name' => 'Hải Yến',
        'wedding_date' => now()->addDays(15),
    ]);

    $g = Guest::create([
        'wedding_id' => $wedding->id,
        'name' => 'Anh Hoàng Nam Khách VIP',
        'group_name' => 'Nhà Trai',
        'phone' => '0988776655',
    ]);

    GuestResponse::create([
        'wedding_id' => $wedding->id,
        'guest_id' => $g->id,
        'guest_name' => 'Anh Hoàng Nam Khách VIP',
        'attending_status' => 'attending',
        'adults_count' => 1,
        'children_count' => 0,
    ]);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.analytics.export', ['tab' => 'rsvp']));

    $response->assertSuccessful();
    $content = $response->streamedContent();

    expect($content)->toContain('Anh Hoàng Nam Khách VIP');
    expect($content)->toContain('Tham dự');
});

test('it ensures revenue metrics consistency between admin dashboard and analytics report', function () {
    $plan = Plan::create([
        'name' => 'Gói Tiêu Chuẩn',
        'slug' => 'standard',
        'price' => 299000,
        'is_active' => true,
    ]);

    Order::create([
        'user_id' => $this->customer->id,
        'plan_id' => $plan->id,
        'order_code' => 'MH-CONSISTENT-01',
        'amount' => 299000,
        'status' => 'paid',
        'paid_at' => now(),
    ]);

    $service = app(AnalyticsReportService::class);
    $range = $service->parseDateRange('this_month');
    $revenueReport = $service->getRevenueReport($range['start'], $range['end'], $range['prev_start'], $range['prev_end']);

    $totalPaidInDb = (float) Order::where('status', 'paid')
        ->whereBetween('paid_at', [$range['start'], $range['end']])
        ->sum('amount');

    expect($revenueReport['gross_revenue'])->toBe($totalPaidInDb);
    expect($revenueReport['net_revenue'])->toBe($totalPaidInDb);
    expect($revenueReport['orders_count'])->toBe(1);
});
