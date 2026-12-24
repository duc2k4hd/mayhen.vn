<?php

use App\Models\SiteAnnouncement;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\SiteAnnouncementService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create([
        'name' => 'Quản Trị Viên Thông Báo',
        'email' => 'admin-announce@mayhen.vn',
        'role' => 'admin',
    ]);

    $this->customer = User::factory()->create([
        'name' => 'Khách Hàng',
        'email' => 'customer@gmail.com',
        'role' => 'customer',
    ]);
});

test('it allows admin to view announcements index with statistics', function () {
    SiteAnnouncement::create([
        'title' => 'Ưu đãi mùa cưới 2026',
        'content' => 'Giảm 20% các gói thiệp',
        'type' => 'promotion',
        'placement' => 'top_bar',
        'is_active' => true,
    ]);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.announcements.index'));

    $response->assertSuccessful();
    $response->assertSee('Thông Báo Công Khai & Banners');
    $response->assertSee('Ưu đãi mùa cưới 2026');
});

test('it allows admin to create new announcement with audit log', function () {
    $response = $this->actingAs($this->admin)
        ->post(route('admin.announcements.store'), [
            'title' => 'Bảo trì máy chủ định kỳ',
            'content' => 'Hệ thống bảo trì từ 01:00 đến 02:00 sáng ngày 15/11.',
            'type' => 'warning',
            'placement' => 'top_bar',
            'cta_text' => 'Xem Lịch',
            'cta_url' => '/tin-tuc/lich-bao-tri',
            'is_active' => 1,
            'is_dismissible' => 1,
        ]);

    $response->assertRedirect(route('admin.announcements.index'));

    $this->assertDatabaseHas('site_announcements', [
        'title' => 'Bảo trì máy chủ định kỳ',
        'type' => 'warning',
        'placement' => 'top_bar',
        'is_active' => true,
    ]);

    $logs = AuditLogger::getRecentLogs(10, 'ANNOUNCEMENT_CREATED');
    expect($logs)->not->toBeEmpty();
});

test('it allows admin to update existing announcement', function () {
    $item = SiteAnnouncement::create([
        'title' => 'Tiêu đề cũ',
        'content' => 'Nội dung cũ',
        'type' => 'info',
        'placement' => 'top_bar',
        'is_active' => true,
    ]);

    $response = $this->actingAs($this->admin)
        ->put(route('admin.announcements.update', $item->id), [
            'title' => 'Tiêu đề đã cập nhật',
            'content' => 'Nội dung mới',
            'type' => 'promotion',
            'placement' => 'client_dashboard',
            'is_active' => 1,
            'is_dismissible' => 1,
        ]);

    $response->assertRedirect(route('admin.announcements.index'));

    $item->refresh();
    expect($item->title)->toBe('Tiêu đề đã cập nhật');
    expect($item->placement)->toBe('client_dashboard');
});

test('it allows admin to toggle announcement active state', function () {
    $item = SiteAnnouncement::create([
        'title' => 'Toggle Test',
        'content' => 'Nội dung',
        'type' => 'info',
        'placement' => 'top_bar',
        'is_active' => true,
    ]);

    $response = $this->actingAs($this->admin)
        ->post(route('admin.announcements.toggle', $item->id));

    $response->assertRedirect();
    expect($item->fresh()->is_active)->toBeFalse();
});

test('it allows admin to delete announcement', function () {
    $item = SiteAnnouncement::create([
        'title' => 'Cần Xóa',
        'content' => 'Nội dung xóa',
        'type' => 'danger',
        'placement' => 'top_bar',
        'is_active' => false,
    ]);

    $response = $this->actingAs($this->admin)
        ->delete(route('admin.announcements.destroy', $item->id));

    $response->assertRedirect(route('admin.announcements.index'));
    expect(SiteAnnouncement::find($item->id))->toBeNull();
});

test('it renders active top bar announcement on client pages', function () {
    SiteAnnouncement::create([
        'title' => 'KHUYẾN MÃI MÂY HẸN',
        'content' => 'Tặng 100% tên miền riêng cho gói Pro',
        'type' => 'promotion',
        'placement' => 'top_bar',
        'cta_text' => 'Xem Chi Tiết',
        'cta_url' => '/bang-gia',
        'is_active' => true,
    ]);

    $response = $this->get(route('home'));

    $response->assertSuccessful();
    $response->assertSee('KHUYẾN MÃI MÂY HẸN');
    $response->assertSee('Tặng 100% tên miền riêng cho gói Pro');
    $response->assertSee('Xem Chi Tiết');
});

test('it hides announcement when starts_at is in future or ends_at is in past', function () {
    // 1. Tương lai
    $future = SiteAnnouncement::create([
        'title' => 'Sự kiện sắp diễn ra',
        'content' => 'Chưa bắt đầu',
        'type' => 'info',
        'placement' => 'top_bar',
        'is_active' => true,
        'starts_at' => now()->addDays(2),
    ]);

    expect($future->isCurrentlyActive())->toBeFalse();

    $service = app(SiteAnnouncementService::class);
    $active = $service->getActiveAnnouncement('top_bar');
    expect($active)->toBeNull();

    // 2. Quá khứ
    $past = SiteAnnouncement::create([
        'title' => 'Sự kiện đã kết thúc',
        'content' => 'Đã hết hạn',
        'type' => 'info',
        'placement' => 'top_bar',
        'is_active' => true,
        'ends_at' => now()->subDay(),
    ]);

    expect($past->isCurrentlyActive())->toBeFalse();
});

test('it tracks clicks when guest clicks cta url', function () {
    $item = SiteAnnouncement::create([
        'title' => 'Click Tracker',
        'content' => 'Nội dung',
        'type' => 'promotion',
        'placement' => 'top_bar',
        'cta_text' => 'Click Me',
        'cta_url' => 'https://mayhen.vn/bang-gia',
        'is_active' => true,
    ]);

    $response = $this->get(route('announcement.click', $item->id));

    $response->assertRedirect('https://mayhen.vn/bang-gia');
    expect($item->fresh()->clicks_count)->toBe(1);
});

test('it tracks impressions via api', function () {
    $item = SiteAnnouncement::create([
        'title' => 'Impression Tracker',
        'content' => 'Nội dung',
        'type' => 'info',
        'placement' => 'top_bar',
        'is_active' => true,
    ]);

    $response = $this->postJson(route('announcement.impression', $item->id));

    $response->assertSuccessful();
    expect($item->fresh()->views_count)->toBe(1);
});

test('it blocks non-admin from managing announcements', function () {
    $response = $this->actingAs($this->customer)
        ->get(route('admin.announcements.index'));

    $response->assertRedirect(route('admin.login'));
});
