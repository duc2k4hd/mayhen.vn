<?php

use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingGift;

beforeEach(function () {
    $this->template = InvitationTemplate::create([
        'name' => 'Mẫu Thử Nghiệm Sổ Mừng Cưới',
        'slug' => 'mau-so-mung-cuoi-test',
        'thumbnail_url' => '/assets/client/images/hero-default.webp',
        'is_active' => true,
        'current_version' => 'v1',
        'default_config' => ['tier' => 'free'],
    ]);

    $this->owner = User::factory()->create([
        'name' => 'Lê Hoàng Long',
        'email' => 'long@example.com',
    ]);

    $this->wedding = Wedding::create([
        'user_id' => $this->owner->id,
        'groom_name' => 'Hoàng Long',
        'bride_name' => 'Khánh Huyền',
        'wedding_date' => '2026-11-28',
    ]);

    $this->invitation = Invitation::create([
        'wedding_id' => $this->wedding->id,
        'template_id' => $this->template->id,
        'slug' => 'long-huyen-wedding-gifts-test',
        'is_published' => true,
    ]);
});

test('owner can view wedding gifts dashboard with kpi summary and list', function () {
    WeddingGift::create([
        'wedding_id' => $this->wedding->id,
        'sender_name' => 'Bác Năm & Thím Năm',
        'sender_group' => 'Họ Nhà Trai',
        'amount' => 2000000,
        'payment_method' => 'cash',
        'notes' => 'Chúc hai cháu trăm năm hạnh phúc!',
        'is_acknowledged' => true,
    ]);

    WeddingGift::create([
        'wedding_id' => $this->wedding->id,
        'sender_name' => 'Bạn Tuấn Đại Học',
        'sender_group' => 'Bạn Bè',
        'amount' => 1000000,
        'payment_method' => 'bank_transfer',
        'notes' => 'Chuyển khoản mừng cưới',
        'is_acknowledged' => false,
    ]);

    $response = $this->actingAs($this->owner)->get(route('account.gifts.index', $this->invitation->id));

    $response->assertOk();
    $response->assertSee('assets/client/css/pages/account.css');
    $response->assertSee('Hoàng Long');
    $response->assertSee('Khánh Huyền');
    $response->assertSee('Sổ Mừng Cưới & Quản Lý Tiền Mừng', false);
    $response->assertSee('3.000.000 đ'); // Tổng tiền mừng
    $response->assertSee('Bác Năm');
    $response->assertSee('Thím Năm');
    $response->assertSee('Bạn Tuấn Đại Học');
    $response->assertSee('VietQR');
    $response->assertSee('Tiền Mặt');
});

test('stranger cannot access wedding gifts page', function () {
    $stranger = User::factory()->create();

    $this->get(route('account.gifts.index', $this->invitation->id))->assertRedirect(route('login'));
    $this->actingAs($stranger)->get(route('account.gifts.index', $this->invitation->id))->assertNotFound();
});

test('owner can record a new wedding gift', function () {
    $response = $this->actingAs($this->owner)->post(route('account.gifts.store', $this->invitation->id), [
        'sender_name' => 'Cô Ba Hàng Xóm',
        'sender_group' => 'Họ Hàng',
        'amount' => 500000,
        'payment_method' => 'cash',
        'notes' => 'Phong bì gửi tại bàn lễ tân',
        'is_acknowledged' => '1',
    ]);

    $response->assertRedirect(route('account.gifts.index', $this->invitation->id));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('wedding_gifts', [
        'wedding_id' => $this->wedding->id,
        'sender_name' => 'Cô Ba Hàng Xóm',
        'sender_group' => 'Họ Hàng',
        'amount' => 500000,
        'payment_method' => 'cash',
        'is_acknowledged' => true,
    ]);
});

test('owner can update an existing wedding gift', function () {
    $gift = WeddingGift::create([
        'wedding_id' => $this->wedding->id,
        'sender_name' => 'Chú Bảy',
        'sender_group' => 'Họ Nhà Gái',
        'amount' => 1000000,
        'payment_method' => 'cash',
    ]);

    $response = $this->actingAs($this->owner)->put(route('account.gifts.update', [$this->invitation->id, $gift->id]), [
        'sender_name' => 'Gia Đình Chú Bảy',
        'sender_group' => 'Họ Nhà Gái',
        'amount' => 2000000,
        'payment_method' => 'bank_transfer',
        'notes' => 'Bác chuyển khoản thêm cho đủ',
        'is_acknowledged' => '1',
    ]);

    $response->assertRedirect(route('account.gifts.index', $this->invitation->id));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('wedding_gifts', [
        'id' => $gift->id,
        'sender_name' => 'Gia Đình Chú Bảy',
        'amount' => 2000000,
        'payment_method' => 'bank_transfer',
        'is_acknowledged' => true,
    ]);
});

test('owner can toggle acknowledge status of a gift', function () {
    $gift = WeddingGift::create([
        'wedding_id' => $this->wedding->id,
        'sender_name' => 'Anh Hải Đồng Nghiệp',
        'amount' => 1000000,
        'payment_method' => 'bank_transfer',
        'is_acknowledged' => false,
    ]);

    $response = $this->actingAs($this->owner)->post(route('account.gifts.toggle_ack', [$this->invitation->id, $gift->id]));

    $response->assertRedirect();
    expect($gift->fresh()->is_acknowledged)->toBeTrue();

    // Toggle lần nữa -> chuyển về false
    $this->actingAs($this->owner)->post(route('account.gifts.toggle_ack', [$this->invitation->id, $gift->id]));
    expect($gift->fresh()->is_acknowledged)->toBeFalse();
});

test('owner can delete a gift and stranger is blocked', function () {
    $gift = WeddingGift::create([
        'wedding_id' => $this->wedding->id,
        'sender_name' => 'Món Quà Nhầm Lẫn',
        'amount' => 500000,
    ]);

    $stranger = User::factory()->create();

    // Người lạ không thể xóa
    $this->actingAs($stranger)->delete(route('account.gifts.destroy', [$this->invitation->id, $gift->id]))->assertNotFound();
    $this->assertDatabaseHas('wedding_gifts', ['id' => $gift->id]);

    // Chủ sở hữu xóa thành công
    $response = $this->actingAs($this->owner)->delete(route('account.gifts.destroy', [$this->invitation->id, $gift->id]));
    $response->assertRedirect(route('account.gifts.index', $this->invitation->id));
    $response->assertSessionHas('success');

    $this->assertDatabaseMissing('wedding_gifts', ['id' => $gift->id]);
});

test('owner can export wedding gifts as utf8 csv with bom', function () {
    WeddingGift::create([
        'wedding_id' => $this->wedding->id,
        'sender_name' => 'Đỗ Mỹ Linh',
        'sender_group' => 'Bạn Thân',
        'amount' => 3000000,
        'payment_method' => 'bank_transfer',
        'notes' => 'Quà cưới bạn thân từ Hà Nội',
        'is_acknowledged' => true,
    ]);

    $response = $this->actingAs($this->owner)->get(route('account.gifts.export', $this->invitation->id));

    $response->assertOk();
    $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

    ob_start();
    $response->sendContent();
    $csvContent = ob_get_clean();

    // Kiểm tra ký tự BOM UTF-8
    expect(str_starts_with($csvContent, "\xEF\xBB\xBF"))->toBeTrue();
    expect($csvContent)->toContain('Đỗ Mỹ Linh');
    expect($csvContent)->toContain('3.000.000');
    expect($csvContent)->toContain('Chuyển khoản VietQR');
    expect($csvContent)->toContain('Đã cảm ơn');
});

test('filter gifts by keyword and payment method', function () {
    WeddingGift::create([
        'wedding_id' => $this->wedding->id,
        'sender_name' => 'Trần Kim Cương',
        'amount' => 5000000,
        'payment_method' => 'cash',
    ]);

    WeddingGift::create([
        'wedding_id' => $this->wedding->id,
        'sender_name' => 'Phạm Văn Đồng',
        'amount' => 1000000,
        'payment_method' => 'bank_transfer',
    ]);

    // Lọc theo search
    $resSearch = $this->actingAs($this->owner)->get(route('account.gifts.index', [$this->invitation->id, 'q' => 'Kim Cương']));
    $resSearch->assertOk();
    $resSearch->assertSee('Trần Kim Cương');
    $resSearch->assertDontSee('Phạm Văn Đồng');

    // Lọc theo payment method
    $resMethod = $this->actingAs($this->owner)->get(route('account.gifts.index', [$this->invitation->id, 'method' => 'bank_transfer']));
    $resMethod->assertOk();
    $resMethod->assertSee('Phạm Văn Đồng');
    $resMethod->assertDontSee('Trần Kim Cương');
});

test('owner can view and print wedding gifts ledger a4 sheet', function () {
    WeddingGift::create([
        'wedding_id' => $this->wedding->id,
        'sender_name' => 'Bác Hai Sài Gòn',
        'sender_group' => 'Họ Nhà Gái',
        'amount' => 5000000,
        'payment_method' => 'cash',
        'notes' => 'Phong bì mừng hạnh phúc hai cháu',
        'is_acknowledged' => true,
    ]);

    WeddingGift::create([
        'wedding_id' => $this->wedding->id,
        'sender_name' => 'Bạn Nam Công Ty',
        'sender_group' => 'Bạn Bè',
        'amount' => 1500000,
        'payment_method' => 'bank_transfer',
        'notes' => 'Mừng cưới qua VietQR',
        'is_acknowledged' => false,
    ]);

    $response = $this->actingAs($this->owner)->get(route('account.gifts.print', $this->invitation->id));

    $response->assertOk();
    $response->assertSee('SỔ GHI NHẬN MỪNG CƯỚI', false);
    $response->assertSee('ĐỐI SOÁT TÀI CHÍNH', false);
    $response->assertSee('Hoàng Long');
    $response->assertSee('Khánh Huyền');
    $response->assertSee('6.500.000đ'); // Tổng tiền
    $response->assertSee('Bác Hai Sài Gòn');
    $response->assertSee('5.000.000đ');
    $response->assertSee('Bạn Nam Công Ty');
    $response->assertSee('1.500.000đ');
    $response->assertSee('In Sổ Mừng Cưới (Ctrl + P)');
});

test('stranger cannot access wedding gifts print sheet', function () {
    $stranger = User::factory()->create();

    $this->get(route('account.gifts.print', $this->invitation->id))->assertRedirect(route('login'));
    $this->actingAs($stranger)->get(route('account.gifts.print', $this->invitation->id))->assertNotFound();
});
