<?php

use App\Models\Guest;
use App\Models\GuestResponse;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;

beforeEach(function () {
    $this->template = InvitationTemplate::create([
        'name' => 'Mẫu Thử Nghiệm Khách Mời',
        'slug' => 'mau-khach-moi-test',
        'thumbnail_url' => '/assets/client/images/hero-default.webp',
        'is_active' => true,
        'current_version' => 'v1',
        'default_config' => ['tier' => 'free'],
    ]);

    $this->owner = User::factory()->create([
        'name' => 'Chủ Hôn Lễ',
        'email' => 'chuhonle@example.com',
    ]);

    $this->wedding = Wedding::create([
        'user_id' => $this->owner->id,
        'groom_name' => 'Hoàng Nam',
        'bride_name' => 'Phương Thảo',
        'wedding_date' => now()->addDays(20)->toDateString(),
    ]);

    $this->invitation = Invitation::create([
        'wedding_id' => $this->wedding->id,
        'template_id' => $this->template->id,
        'slug' => 'hoang-nam-phuong-thao-rsvp',
        'is_published' => true,
    ]);
});

test('owner can view guest management page with stats and guest list', function () {
    Guest::create([
        'wedding_id' => $this->wedding->id,
        'name' => 'Nguyễn Văn Minh',
        'salutation' => 'Thân mời',
        'group_name' => 'Bạn Cấp 3',
        'expected_attendees' => 2,
        'guest_token' => 'token-test-minh',
    ]);

    $response = $this->actingAs($this->owner)->get(route('guests.index', $this->invitation->id));

    $response->assertOk();
    $response->assertSee('Hoàng Nam');
    $response->assertSee('Phương Thảo');
    $response->assertSee('Nguyễn Văn Minh');
    $response->assertSee('Bạn Cấp 3');
    $response->assertSee('Xuất CSV (Excel)');
});

test('visitor cannot view guest management page without ownership', function () {
    $otherUser = User::factory()->create();

    // Khách chưa đăng nhập
    $this->get(route('guests.index', $this->invitation->id))->assertNotFound();

    // Người dùng khác đăng nhập
    $this->actingAs($otherUser)->get(route('guests.index', $this->invitation->id))->assertNotFound();
});

test('owner can filter guests by search query, group and rsvp status', function () {
    $guest1 = Guest::create([
        'wedding_id' => $this->wedding->id,
        'name' => 'Trần Văn Nam',
        'phone' => '0912345678',
        'salutation' => 'Thân mời',
        'group_name' => 'Bạn Đại Học',
        'expected_attendees' => 2,
        'guest_token' => 'token-nam',
    ]);

    GuestResponse::create([
        'wedding_id' => $this->wedding->id,
        'guest_id' => $guest1->id,
        'guest_name' => 'Trần Văn Nam',
        'attending_status' => 'attending',
        'adults_count' => 2,
        'children_count' => 0,
    ]);

    $guest2 = Guest::create([
        'wedding_id' => $this->wedding->id,
        'name' => 'Lê Thị Lan',
        'phone' => '0987654321',
        'salutation' => 'Kính mời',
        'group_name' => 'Họ Nhà Gái',
        'expected_attendees' => 1,
        'guest_token' => 'token-lan',
    ]);

    // Lọc theo search 'Nam'
    $resSearch = $this->actingAs($this->owner)->get(route('guests.index', [$this->invitation->id, 'q' => 'Nam']));
    $resSearch->assertOk();
    $resSearch->assertSee('Trần Văn Nam');
    $resSearch->assertDontSee('Lê Thị Lan');

    // Lọc theo group 'Họ Nhà Gái'
    $resGroup = $this->actingAs($this->owner)->get(route('guests.index', [$this->invitation->id, 'group' => 'Họ Nhà Gái']));
    $resGroup->assertOk();
    $resGroup->assertSee('Lê Thị Lan');
    $resGroup->assertDontSee('Trần Văn Nam');

    // Lọc theo status 'attending'
    $resStatus = $this->actingAs($this->owner)->get(route('guests.index', [$this->invitation->id, 'status' => 'attending']));
    $resStatus->assertOk();
    $resStatus->assertSee('Trần Văn Nam');
    $resStatus->assertDontSee('Lê Thị Lan');
});

test('owner can add single guest with valid data', function () {
    $response = $this->actingAs($this->owner)->post(route('guests.store', $this->invitation->id), [
        'name' => 'Bác Hai & Gia Đình',
        'salutation' => 'Kính mời',
        'group_name' => 'Họ Nhà Trai',
        'expected_attendees' => 4,
        'phone' => '0909000111',
    ]);

    $response->assertRedirect(route('guests.index', $this->invitation->id));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('guests', [
        'wedding_id' => $this->wedding->id,
        'name' => 'Bác Hai & Gia Đình',
        'salutation' => 'Kính mời',
        'group_name' => 'Họ Nhà Trai',
        'expected_attendees' => 4,
    ]);
});

test('owner can batch import multiple guests simultaneously', function () {
    $batchText = "Nguyễn Văn A | Thân mời | Bạn Thân | 2 | 0911111111\n".
                 "Trần Thị B | Kính mời | Đồng Nghiệp | 1\n".
                 'Gia Đình Bác Tư | Kính mời | Họ Hàng | 4 | 0933333333';

    $response = $this->actingAs($this->owner)->post(route('guests.batch_store', $this->invitation->id), [
        'batch_input' => $batchText,
        'default_salutation' => 'Thân mời',
        'default_group' => 'Bạn Bè',
    ]);

    $response->assertRedirect(route('guests.index', $this->invitation->id));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('guests', [
        'wedding_id' => $this->wedding->id,
        'name' => 'Nguyễn Văn A',
        'group_name' => 'Bạn Thân',
        'expected_attendees' => 2,
    ]);

    $this->assertDatabaseHas('guests', [
        'wedding_id' => $this->wedding->id,
        'name' => 'Trần Thị B',
        'group_name' => 'Đồng Nghiệp',
        'expected_attendees' => 1,
    ]);

    $this->assertDatabaseHas('guests', [
        'wedding_id' => $this->wedding->id,
        'name' => 'Gia Đình Bác Tư',
        'expected_attendees' => 4,
    ]);
});

test('owner can export guests list as utf8 csv with bom', function () {
    Guest::create([
        'wedding_id' => $this->wedding->id,
        'name' => 'Đặng Văn Lâm',
        'salutation' => 'Thân mời',
        'group_name' => 'Bạn Bè',
        'expected_attendees' => 2,
        'guest_token' => 'token-lam-csv',
    ]);

    $response = $this->actingAs($this->owner)->get(route('guests.export', $this->invitation->id));

    $response->assertOk();
    $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

    ob_start();
    $response->sendContent();
    $content = ob_get_clean();

    // Kiểm tra BOM UTF-8
    expect(str_starts_with($content, "\xEF\xBB\xBF"))->toBeTrue();
    expect($content)->toContain('Đặng Văn Lâm');
    expect($content)->toContain('token-lam-csv');
    expect($content)->toContain('Tên Khách Mời');
});

test('owner can delete a guest from the wedding list', function () {
    $guest = Guest::create([
        'wedding_id' => $this->wedding->id,
        'name' => 'Khách Cần Xóa',
        'expected_attendees' => 1,
        'guest_token' => 'token-delete-me',
    ]);

    $response = $this->actingAs($this->owner)->delete(route('guests.destroy', $guest->id));
    $response->assertRedirect();
    $response->assertSessionHas('success');

    $this->assertDatabaseMissing('guests', ['id' => $guest->id]);
});

test('non owner cannot export or delete another users guests', function () {
    $guest = Guest::create([
        'wedding_id' => $this->wedding->id,
        'name' => 'Khách Được Bảo Vệ',
        'expected_attendees' => 1,
        'guest_token' => 'token-protected',
    ]);

    $stranger = User::factory()->create();

    // Thử xuất CSV
    $this->actingAs($stranger)->get(route('guests.export', $this->invitation->id))->assertNotFound();

    // Thử xóa khách
    $this->actingAs($stranger)->delete(route('guests.destroy', $guest->id))->assertNotFound();

    $this->assertDatabaseHas('guests', ['id' => $guest->id]);
});

test('owner can update guest details and non owner is rejected', function () {
    $guest = Guest::create([
        'wedding_id' => $this->wedding->id,
        'name' => 'Nguyễn Văn Cũ',
        'salutation' => 'Bạn',
        'group_name' => 'Hàng Xóm',
        'expected_attendees' => 1,
        'phone' => '0901234567',
        'guest_token' => 'token-update-test',
    ]);

    $stranger = User::factory()->create();

    // Người lạ không thể cập nhật
    $this->actingAs($stranger)->put(route('guests.update', $guest->id), [
        'name' => 'Kẻ Giả Mạo',
        'expected_attendees' => 5,
    ])->assertNotFound();

    // Chủ sở hữu cập nhật thành công
    $response = $this->actingAs($this->owner)->put(route('guests.update', $guest->id), [
        'name' => 'Nguyễn Văn Mới',
        'salutation' => 'Kính mời',
        'group_name' => 'Gia Đình Thân Thiết',
        'expected_attendees' => 3,
        'phone' => '0999888777',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('guests', [
        'id' => $guest->id,
        'name' => 'Nguyễn Văn Mới',
        'salutation' => 'Kính mời',
        'group_name' => 'Gia Đình Thân Thiết',
        'expected_attendees' => 3,
        'phone' => '0999888777',
    ]);
});

test('owner can manually confirm and update rsvp status for a guest', function () {
    $guest = Guest::create([
        'wedding_id' => $this->wedding->id,
        'name' => 'Bác Bảy Miền Tây',
        'salutation' => 'Kính mời',
        'group_name' => 'Họ Hàng Xa',
        'expected_attendees' => 2,
        'guest_token' => 'token-bac-bay-rsvp',
    ]);

    // 1. Cập nhật thành tham dự (2 người lớn, 1 trẻ em, ăn chay)
    $response = $this->actingAs($this->owner)->post(route('guests.manual_rsvp', $guest->id), [
        'attending_status' => 'attending',
        'adults_count' => 2,
        'children_count' => 1,
        'dietary_requirements' => 'Ăn chay thanh đạm',
        'notes' => 'Bác gọi điện báo sẽ đi cùng thím và cháu',
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('guest_responses', [
        'wedding_id' => $this->wedding->id,
        'guest_id' => $guest->id,
        'attending_status' => 'attending',
        'adults_count' => 2,
        'children_count' => 1,
        'dietary_requirements' => 'Ăn chay thanh đạm',
    ]);

    // 2. Chuyển sang không tham gia (declined)
    $this->actingAs($this->owner)->post(route('guests.manual_rsvp', $guest->id), [
        'attending_status' => 'declined',
    ])->assertRedirect();

    $this->assertDatabaseHas('guest_responses', [
        'guest_id' => $guest->id,
        'attending_status' => 'declined',
        'adults_count' => 0,
    ]);

    // 3. Reset về pending (chưa phản hồi - xóa record response)
    $this->actingAs($this->owner)->post(route('guests.manual_rsvp', $guest->id), [
        'attending_status' => 'pending',
    ])->assertRedirect();

    $this->assertDatabaseMissing('guest_responses', [
        'guest_id' => $guest->id,
    ]);
});

test('owner can view reception check-in print sheet with stats and guest list', function () {
    $guest = Guest::create([
        'wedding_id' => $this->wedding->id,
        'name' => 'Chú Bảy Họ Hàng',
        'salutation' => 'Kính mời',
        'group_name' => 'Họ Nhà Gái',
        'phone' => '0901234567',
        'expected_attendees' => 2,
    ]);

    GuestResponse::create([
        'wedding_id' => $this->wedding->id,
        'guest_id' => $guest->id,
        'guest_name' => $guest->name,
        'attending_status' => 'attending',
        'adults_count' => 2,
        'children_count' => 1,
        'dietary_requirements' => '1 suất ăn chay',
    ]);

    $response = $this->actingAs($this->owner)->get(route('guests.print', $this->invitation->id));

    $response->assertOk();
    $response->assertSee('BẢNG ĐIỂM DANH & ĐÓN TIẾP HÔN LỄ', false);
    $response->assertSee('Hoàng Nam');
    $response->assertSee('Phương Thảo');
    $response->assertSee('Chú Bảy Họ Hàng');
    $response->assertSee('Họ Nhà Gái');
    $response->assertSee('0901234567');
    $response->assertSee('2 lớn');
    $response->assertSee('Ăn chay:');
    $response->assertSee('In Bảng Điểm Danh (A4)', false);
});

test('stranger cannot view reception check-in print sheet', function () {
    $stranger = User::factory()->create();

    $this->actingAs($stranger)->get(route('guests.print', $this->invitation->id))->assertNotFound();
});
