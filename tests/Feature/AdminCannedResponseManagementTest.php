<?php

use App\Models\CannedResponse;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createSuperAdminCannedUser(): User
{
    return User::factory()->create([
        'role' => 'admin',
    ]);
}

function createCustomerCannedUser(): User
{
    return User::factory()->create([
        'role' => 'customer',
    ]);
}

test('khách vãng lai chưa đăng nhập bị redirect về trang đăng nhập admin', function () {
    $response = $this->get(route('admin.support.canned.index'));

    $response->assertRedirect(route('admin.login'));
});

test('tài khoản customer thông thường không có quyền truy cập kho mẫu phản hồi', function () {
    $customer = createCustomerCannedUser();

    $response = $this->actingAs($customer)->get(route('admin.support.canned.index'));

    $response->assertRedirect(route('admin.login'));
});

test('super admin truy cập thành công màn hình kho mẫu phản hồi và thấy các thẻ kpi', function () {
    $admin = createSuperAdminCannedUser();

    $response = $this->actingAs($admin)->get(route('admin.support.canned.index'));

    $response->assertOk();
    $response->assertSee('Kho Quản Trị Mẫu Phản Hồi Nhanh & Macro CSKH', false);
    $response->assertSee('Tổng Mẫu Phản Hồi');
    $response->assertSee('Đang Kích Hoạt');
    $response->assertSee('Lượt Sử Dụng Tích Lũy');
});

test('super admin tạo mẫu phản hồi nhanh mới thành công', function () {
    $admin = createSuperAdminCannedUser();

    $payload = [
        'title' => 'Hướng Dẫn Mở Nhạc Safari iOS',
        'shortcut' => ':ios_music',
        'category' => CannedResponse::CATEGORY_TEMPLATE,
        'body' => 'Chào {customer_name}, bạn chạm nhẹ vào màn hình thiệp cưới {wedding_title} để phát nhạc nhé.',
        'is_active' => '1',
    ];

    $response = $this->actingAs($admin)
        ->post(route('admin.support.canned.store'), $payload);

    $response->assertRedirect(route('admin.support.canned.index'));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('canned_responses', [
        'title' => 'Hướng Dẫn Mở Nhạc Safari iOS',
        'shortcut' => ':ios_music',
        'category' => CannedResponse::CATEGORY_TEMPLATE,
    ]);
});

test('báo lỗi validation khi tạo phím tắt shortcut bị trùng lặp', function () {
    $admin = createSuperAdminCannedUser();

    CannedResponse::create([
        'title' => 'Mẫu 1',
        'shortcut' => ':duplicate_shortcut',
        'category' => 'general',
        'body' => 'Nội dung mẫu 1',
        'is_active' => true,
    ]);

    $payload = [
        'title' => 'Mẫu 2',
        'shortcut' => ':duplicate_shortcut',
        'category' => 'general',
        'body' => 'Nội dung mẫu 2',
    ];

    $response = $this->actingAs($admin)
        ->post(route('admin.support.canned.store'), $payload);

    $response->assertSessionHasErrors(['shortcut']);
});

test('super admin cập nhật thông tin mẫu phản hồi nhanh thành công', function () {
    $admin = createSuperAdminCannedUser();

    $canned = CannedResponse::create([
        'title' => 'Tiêu đề cũ',
        'shortcut' => ':old_cut',
        'category' => 'technical',
        'body' => 'Nội dung cũ',
        'is_active' => true,
    ]);

    $payload = [
        'title' => 'Tiêu đề mới đã sửa',
        'shortcut' => ':new_cut',
        'category' => 'billing',
        'body' => 'Nội dung mới đã sửa chuẩn Quiet Luxury',
        'is_active' => '1',
    ];

    $response = $this->actingAs($admin)
        ->put(route('admin.support.canned.update', $canned), $payload);

    $response->assertRedirect(route('admin.support.canned.index'));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('canned_responses', [
        'id' => $canned->id,
        'title' => 'Tiêu đề mới đã sửa',
        'shortcut' => ':new_cut',
        'category' => 'billing',
    ]);
});

test('super admin có thể bật tắt trạng thái kích hoạt của mẫu', function () {
    $admin = createSuperAdminCannedUser();

    $canned = CannedResponse::create([
        'title' => 'Mẫu Thử Toggle',
        'shortcut' => ':toggle_test',
        'category' => 'general',
        'body' => 'Nội dung mẫu thử',
        'is_active' => true,
    ]);

    $response = $this->actingAs($admin)
        ->post(route('admin.support.canned.toggle', $canned));

    $response->assertRedirect(route('admin.support.canned.index'));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('canned_responses', [
        'id' => $canned->id,
        'is_active' => false,
    ]);
});

test('super admin xóa mẫu phản hồi nhanh thành công', function () {
    $admin = createSuperAdminCannedUser();

    $canned = CannedResponse::create([
        'title' => 'Mẫu Sẽ Bị Xóa',
        'shortcut' => ':delete_me',
        'category' => 'general',
        'body' => 'Nội dung xóa',
        'is_active' => true,
    ]);

    $response = $this->actingAs($admin)
        ->delete(route('admin.support.canned.destroy', $canned));

    $response->assertRedirect(route('admin.support.canned.index'));
    $response->assertSessionHas('success');

    $this->assertDatabaseMissing('canned_responses', [
        'id' => $canned->id,
    ]);
});

test('hàm renderMergedBody thay thế chính xác các placeholder với dữ liệu của ticket', function () {
    $user = User::factory()->create([
        'name' => 'Nguyễn Minh Đức',
    ]);

    Wedding::create([
        'user_id' => $user->id,
        'groom_name' => 'Minh Đức',
        'bride_name' => 'Lan Chi',
        'wedding_date' => now()->addDays(30),
    ]);

    $ticket = SupportTicket::create([
        'ticket_code' => 'TK-DEMO123',
        'user_id' => $user->id,
        'subject' => 'Hỗ trợ âm thanh',
        'body' => 'Nội dung thắc mắc',
        'status' => 'open',
    ]);

    $canned = new CannedResponse([
        'title' => 'Mẫu Merge',
        'body' => 'Chào {customer_name}, mã yêu cầu của bạn là {ticket_code} cho đám cưới {wedding_title}.',
    ]);

    $rendered = $canned->renderMergedBody($ticket);

    expect($rendered)->toContain('Chào Nguyễn Minh Đức')
        ->toContain('mã yêu cầu của bạn là TK-DEMO123')
        ->toContain('đám cưới Minh Đức & Lan Chi');
});

test('màn hình chi tiết ticket nạp mẫu macro động và ghi nhận tăng biến đếm usage_count khi dùng', function () {
    $admin = createSuperAdminCannedUser();

    $ticket = SupportTicket::create([
        'ticket_code' => 'TK-TESTUSAGE',
        'user_id' => $admin->id,
        'subject' => 'Kiểm thử phản hồi',
        'body' => 'Nội dung ticket',
        'status' => 'open',
    ]);

    $canned = CannedResponse::create([
        'title' => 'Mẫu Thử Tăng Lượt Dùng',
        'shortcut' => ':usage_test',
        'category' => 'general',
        'body' => 'Phản hồi nhanh nội dung mẫu',
        'is_active' => true,
        'usage_count' => 5,
    ]);

    // Màn hình show hiển thị mẫu
    $showResponse = $this->actingAs($admin)->get(route('admin.support.show', $ticket));
    $showResponse->assertOk();
    $showResponse->assertSee('Mẫu Thử Tăng Lượt Dùng');

    // Gửi phản hồi với canned_response_id
    $replyResponse = $this->actingAs($admin)->post(route('admin.support.reply', $ticket), [
        'body' => 'Phản hồi nhanh nội dung mẫu gửi tới khách',
        'canned_response_id' => $canned->id,
    ]);

    $replyResponse->assertRedirect(route('admin.support.show', $ticket));

    // Biến đếm usage_count được tăng từ 5 lên 6
    $this->assertDatabaseHas('canned_responses', [
        'id' => $canned->id,
        'usage_count' => 6,
    ]);
});
