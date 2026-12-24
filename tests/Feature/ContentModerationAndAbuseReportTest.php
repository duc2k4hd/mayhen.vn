<?php

use App\Models\ContentReport;
use App\Models\GuestPhoto;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingWish;
use App\Services\AbuseReportService;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->template = InvitationTemplate::create([
        'slug' => 'test-moderation-template',
        'name' => 'Test Moderation Template',
        'category' => 'classic',
        'thumbnail_url' => '/assets/sample.jpg',
        'is_active' => true,
    ]);

    $this->owner = User::factory()->create([
        'name' => 'Cô Dâu Thùy Dung',
        'email' => 'thuydung@gmail.com',
        'role' => 'customer',
    ]);

    $this->admin = User::factory()->create([
        'name' => 'Quản Trị Viên Kiểm Duyệt',
        'email' => 'admin-mod@mayhen.vn',
        'role' => 'admin',
    ]);

    $this->wedding = Wedding::create([
        'user_id' => $this->owner->id,
        'groom_name' => 'Văn Hậu',
        'bride_name' => 'Thùy Dung',
        'wedding_date' => now()->addMonth(),
    ]);

    $this->invitation = Invitation::create([
        'wedding_id' => $this->wedding->id,
        'template_id' => $this->template->id,
        'slug' => 'van-hau-thuy-dung-mod',
        'title' => 'Thiệp cưới Văn Hậu & Thùy Dung',
        'is_published' => true,
    ]);

    $this->wish = WeddingWish::create([
        'wedding_id' => $this->wedding->id,
        'name' => 'Kẻ Phá Hoại',
        'message' => 'Nội dung phản cảm spam link lừa đảo...',
        'is_approved' => true,
    ]);

    $this->photo = GuestPhoto::create([
        'wedding_id' => $this->wedding->id,
        'uploader_name' => 'Người lạ',
        'photo_url' => '/storage/photos/test_inappropriate.jpg',
        'caption' => 'Ảnh nhạy cảm',
        'is_approved' => true,
    ]);
});

test('it allows guest to report inappropriate wedding wish via api', function () {
    $response = $this->postJson(route('invitation.wish.report', $this->wish->id), [
        'reason' => 'spam',
        'details' => 'Đây là tin nhắn chứa liên kết cờ bạc lừa đảo.',
        'reporter_name' => 'Khách Ăn Cưới',
        'reporter_phone' => '0912345678',
    ]);

    $response->assertSuccessful();
    $response->assertJson([
        'success' => true,
    ]);

    $this->assertDatabaseHas('content_reports', [
        'reportable_type' => WeddingWish::class,
        'reportable_id' => $this->wish->id,
        'wedding_id' => $this->wedding->id,
        'reason' => 'spam',
        'status' => ContentReport::STATUS_PENDING,
    ]);
});

test('it auto-hides wish immediately when reported by wedding owner', function () {
    expect($this->wish->is_approved)->toBeTrue();

    $response = $this->actingAs($this->owner)
        ->postJson(route('invitation.wish.report', $this->wish->id), [
            'reason' => 'harassment',
            'details' => 'Tôi là cô dâu, yêu cầu gỡ lời chúc này ngay.',
        ]);

    $response->assertSuccessful();
    expect($response->json('is_hidden'))->toBeTrue();

    // Lời chúc tự động bị ẩn ngay lập tức
    expect($this->wish->fresh()->is_approved)->toBeFalse();
});

test('it auto-hides content when reaching 3 pending reports threshold', function () {
    $service = app(AbuseReportService::class);

    // Báo cáo lần 1
    $service->createReport($this->wish, ['reason' => 'inappropriate', 'reporter_ip' => '1.1.1.1']);
    expect($this->wish->fresh()->is_approved)->toBeTrue();

    // Báo cáo lần 2
    $service->createReport($this->wish, ['reason' => 'inappropriate', 'reporter_ip' => '2.2.2.2']);
    expect($this->wish->fresh()->is_approved)->toBeTrue();

    // Báo cáo lần 3 -> Đạt ngưỡng tự động ẩn
    $service->createReport($this->wish, ['reason' => 'inappropriate', 'reporter_ip' => '3.3.3.3']);
    expect($this->wish->fresh()->is_approved)->toBeFalse();
});

test('it allows guest to report guest photo', function () {
    $response = $this->postJson(route('invitation.photo.report', $this->photo->id), [
        'reason' => 'privacy_violation',
        'details' => 'Ảnh riêng tư chụp trộm chưa được sự đồng ý.',
    ]);

    $response->assertSuccessful();
    $this->assertDatabaseHas('content_reports', [
        'reportable_type' => GuestPhoto::class,
        'reportable_id' => $this->photo->id,
        'reason' => 'privacy_violation',
    ]);
});

test('it allows admin to view moderation desk with stats and list', function () {
    $service = app(AbuseReportService::class);
    $service->createReport($this->wish, ['reason' => 'spam', 'details' => 'Spam test']);

    $response = $this->actingAs($this->admin)
        ->get(route('admin.moderation.index'));

    $response->assertSuccessful();
    $response->assertSee('Trung Tâm Kiểm Duyệt Nội Dung');
    $response->assertSee('Spam test');
    $response->assertSee('Quảng cáo rác / Lừa đảo');
});

test('it allows admin to resolve report by hiding content with audit log', function () {
    $service = app(AbuseReportService::class);
    $report = $service->createReport($this->wish, ['reason' => 'harassment']);

    $response = $this->actingAs($this->admin)
        ->post(route('admin.moderation.resolve', $report->id), [
            'action' => 'hide',
            'notes' => 'Đã ẩn vì chứa nội dung quấy rối.',
        ]);

    $response->assertRedirect();
    expect($report->fresh()->status)->toBe(ContentReport::STATUS_HIDDEN);
    expect($this->wish->fresh()->is_approved)->toBeFalse();

    $logs = AuditLogger::getRecentLogs(10, 'MODERATION_CASE_RESOLVED');
    expect($logs)->not->toBeEmpty();
});

test('it allows admin to resolve report by deleting content', function () {
    $service = app(AbuseReportService::class);
    $report = $service->createReport($this->wish, ['reason' => 'spam']);

    $response = $this->actingAs($this->admin)
        ->post(route('admin.moderation.resolve', $report->id), [
            'action' => 'delete',
            'notes' => 'Xóa vĩnh viễn tin rác.',
        ]);

    $response->assertRedirect();
    expect($report->fresh()->status)->toBe(ContentReport::STATUS_DELETED);
    expect(WeddingWish::find($this->wish->id))->toBeNull();
});

test('it allows admin to dismiss report as safe and restore content', function () {
    $this->wish->update(['is_approved' => false]);
    $service = app(AbuseReportService::class);
    $report = $service->createReport($this->wish, ['reason' => 'other']);

    $response = $this->actingAs($this->admin)
        ->post(route('admin.moderation.resolve', $report->id), [
            'action' => 'dismiss',
            'notes' => 'Nội dung lành tính, khách báo cáo nhầm.',
        ]);

    $response->assertRedirect();
    expect($report->fresh()->status)->toBe(ContentReport::STATUS_DISMISSED);
    expect($this->wish->fresh()->is_approved)->toBeTrue();
});

test('it blocks non-admin from accessing moderation desk', function () {
    $response = $this->actingAs($this->owner)
        ->get(route('admin.moderation.index'));

    $response->assertRedirect(route('admin.login'));
});
