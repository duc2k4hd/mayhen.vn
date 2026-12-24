<?php

use App\Models\Guest;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingGift;

beforeEach(function () {
    $this->admin = User::factory()->create([
        'email' => 'admin_test@mayhen.vn',
        'role' => 'admin',
    ]);

    $this->customer = User::factory()->create([
        'email' => 'customer_test@mayhen.vn',
        'role' => 'customer',
    ]);

    $this->template = InvitationTemplate::create([
        'name' => 'Ngày Tình Yêu Đơm Hoa',
        'slug' => 'ngay-tinh-yeu-dom-hoa',
        'category' => 'modern',
        'thumbnail_url' => '/test-thumb.webp',
        'description' => 'Mẫu thiệp cưới thanh lịch',
        'is_active' => true,
        'is_featured' => true,
        'tier' => 'plus',
    ]);

    $this->wedding = Wedding::create([
        'user_id' => $this->customer->id,
        'groom_name' => 'Nguyễn Văn Anh',
        'bride_name' => 'Trần Thị Bình',
        'wedding_date' => now()->addMonth(),
        'venue_name' => 'Trung Tâm Hội Nghị White Palace',
        'venue_address' => '194 Hoàng Văn Thụ, Phú Nhuận',
    ]);

    $this->invitation = Invitation::create([
        'wedding_id' => $this->wedding->id,
        'template_id' => $this->template->id,
        'slug' => 'anh-binh-wedding-2026',
        'title' => 'Thiệp Cưới Anh & Bình',
        'is_published' => true,
        'published_at' => now(),
        'expires_at' => now()->addDays(60),
    ]);
});

test('guest cannot access admin invitations list', function () {
    $response = $this->get(route('admin.invitations.index'));
    $response->assertRedirect(route('admin.login'));
});

test('regular customer cannot access admin invitations list', function () {
    $response = $this->actingAs($this->customer)->get(route('admin.invitations.index'));
    $response->assertRedirect(route('admin.login'));
});

test('admin can view invitations list with data', function () {
    $response = $this->actingAs($this->admin)->get(route('admin.invitations.index'));

    $response->assertStatus(200);
    $response->assertSee('Nguyễn Văn Anh');
    $response->assertSee('Trần Thị Bình');
    $response->assertSee('anh-binh-wedding-2026');
    $response->assertSee('Ngày Tình Yêu Đơm Hoa');
});

test('admin can filter invitations by search query and status', function () {
    $response = $this->actingAs($this->admin)->get(route('admin.invitations.index', [
        'q' => 'Nguyễn Văn Anh',
        'status' => 'published',
        'template_id' => $this->template->id,
    ]));

    $response->assertStatus(200);
    $response->assertSee('anh-binh-wedding-2026');

    // Searching for nonexistent text should return empty state
    $emptyResponse = $this->actingAs($this->admin)->get(route('admin.invitations.index', [
        'q' => 'TênKhôngTồnTại123XYZ',
    ]));

    $emptyResponse->assertStatus(200);
    $emptyResponse->assertSee('Không tìm thấy thiệp cưới nào');
});

test('admin can view invitation detail with phone mockup frame', function () {
    $response = $this->actingAs($this->admin)->get(route('admin.invitations.show', $this->invitation->id));

    $response->assertStatus(200);
    $response->assertSee('Nguyễn Văn Anh');
    $response->assertSee('White Palace');
    $response->assertSee('embed=1');
});

test('admin can toggle publish status of an invitation', function () {
    expect($this->invitation->is_published)->toBeTrue();

    $response = $this->actingAs($this->admin)->post(route('admin.invitations.toggle_publish', $this->invitation->id));

    $response->assertSessionHas('success');
    expect($this->invitation->fresh()->is_published)->toBeFalse();

    // Toggle back
    $this->actingAs($this->admin)->post(route('admin.invitations.toggle_publish', $this->invitation->id));
    expect($this->invitation->fresh()->is_published)->toBeTrue();
});

test('admin can extend expiration date of an invitation', function () {
    $initialExpiry = $this->invitation->expires_at;

    $response = $this->actingAs($this->admin)->post(route('admin.invitations.extend', $this->invitation->id), [
        'days' => 30,
    ]);

    $response->assertSessionHas('success');
    $newExpiry = $this->invitation->fresh()->expires_at;

    expect($newExpiry->greaterThan($initialExpiry))->toBeTrue();
});

test('admin can migrate invitation to another template', function () {
    $newTemplate = InvitationTemplate::create([
        'name' => 'Hoàng Gia Cổ Điển',
        'slug' => 'hoang-gia-co-dien',
        'category' => 'royal',
        'thumbnail_url' => '/test-royal.webp',
        'is_active' => true,
        'tier' => 'pro',
    ]);

    $response = $this->actingAs($this->admin)->post(route('admin.invitations.migrate_template', $this->invitation->id), [
        'template_id' => $newTemplate->id,
    ]);

    $response->assertSessionHas('success');
    expect($this->invitation->fresh()->template_id)->toBe($newTemplate->id);
});

test('admin can export invitation guests as csv file', function () {
    Guest::create([
        'wedding_id' => $this->wedding->id,
        'name' => 'Nguyễn Văn Minh',
        'phone' => '0912345678',
        'group_name' => 'Bạn Chú Rể',
        'is_sent' => true,
    ]);

    $response = $this->actingAs($this->admin)->get(route('admin.invitations.export_guests', $this->invitation->id));

    $response->assertStatus(200);
    $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    expect($response->streamedContent())->toContain('Nguyễn Văn Minh');
    expect($response->streamedContent())->toContain('0912345678');
    expect($response->streamedContent())->toContain('Bạn Chú Rể');
});

test('admin can lock and unlock invitation, displaying locked view to visitors', function () {
    // 1. Lock invitation
    $lockResponse = $this->actingAs($this->admin)->post(route('admin.invitations.lock', $this->invitation->id), [
        'reason' => 'Vi phạm điều khoản cộng đồng về nội dung',
    ]);

    $lockResponse->assertSessionHas('success');

    $config = $this->invitation->fresh()->custom_config;
    expect($config['is_locked'])->toBeTrue();
    expect($config['lock_reason'])->toBe('Vi phạm điều khoản cộng đồng về nội dung');

    // 2. Public visitor sees locked page
    $publicResponse = $this->get('/thiep/'.$this->invitation->slug);
    $publicResponse->assertStatus(200);
    $publicResponse->assertSee('Thiệp Cưới Tạm Thời Khóa');
    $publicResponse->assertSee('Vi phạm điều khoản cộng đồng về nội dung');

    // 3. Admin unlocks invitation
    $unlockResponse = $this->actingAs($this->admin)->post(route('admin.invitations.unlock', $this->invitation->id));
    $unlockResponse->assertSessionHas('success');

    $freshConfig = $this->invitation->fresh()->custom_config;
    expect(isset($freshConfig['is_locked']))->toBeFalse();
});

test('admin can view wedding gifts tab and export gifts as csv', function () {
    WeddingGift::create([
        'wedding_id' => $this->wedding->id,
        'sender_name' => 'Bác Bảy Đại Diện',
        'sender_group' => 'Họ Nhà Trai',
        'amount' => 5000000,
        'payment_method' => 'bank_transfer',
        'notes' => 'Chúc mừng hạnh phúc hai cháu!',
        'is_acknowledged' => true,
    ]);

    // 1. Xem chi tiết thiệp có tab Sổ mừng cưới
    $response = $this->actingAs($this->admin)->get(route('admin.invitations.show', $this->invitation->id));
    $response->assertStatus(200);
    $response->assertSee('Sổ Mừng Cưới (1)');
    $response->assertSee('Bác Bảy Đại Diện');
    $response->assertSee('5.000.000 đ');
    $response->assertSee('VietQR');

    // 2. Xuất file CSV mừng cưới
    $exportResponse = $this->actingAs($this->admin)->get(route('admin.invitations.export_gifts', $this->invitation->id));
    $exportResponse->assertStatus(200);
    $exportResponse->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    expect($exportResponse->streamedContent())->toContain('Bác Bảy Đại Diện');
    expect($exportResponse->streamedContent())->toContain('5.000.000');
    expect($exportResponse->streamedContent())->toContain('VietQR');
});
