<?php

use App\Models\GuestResponse;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingWish;

beforeEach(function () {
    $this->admin = User::factory()->create([
        'name' => 'Admin Mây Hẹn',
        'email' => 'admin_test@mayhen.vn',
        'role' => 'admin',
    ]);

    $this->customer = User::factory()->create([
        'name' => 'Nguyễn Thu Thủy',
        'email' => 'thuthuy@example.com',
        'role' => 'customer',
    ]);

    $this->wedding = Wedding::create([
        'user_id' => $this->customer->id,
        'groom_name' => 'Hoàng Nam',
        'bride_name' => 'Khánh Linh',
        'wedding_date' => now()->addMonths(1),
    ]);

    $this->template = InvitationTemplate::create([
        'name' => 'Trọn Kiếp Này Bên Nhau',
        'slug' => 'tron-kiep-nay-ben-nhau',
        'tier' => 'plus',
        'category' => 'classic',
        'thumbnail_url' => '/assets/templates/tron-kiep.jpg',
        'is_active' => true,
        'default_config' => ['description' => 'Mẫu thanh lịch'],
    ]);

    $this->invitation = Invitation::create([
        'wedding_id' => $this->wedding->id,
        'template_id' => $this->template->id,
        'slug' => 'hoang-nam-khanh-linh-test',
        'is_published' => true,
    ]);

    $this->wishApproved = WeddingWish::create([
        'wedding_id' => $this->wedding->id,
        'name' => 'Bác Hùng',
        'message' => 'Chúc hai cháu trăm năm hạnh phúc, đầu bạc răng long!',
        'is_approved' => true,
        'ip_address' => '127.0.0.1',
    ]);

    $this->wishPending = WeddingWish::create([
        'wedding_id' => $this->wedding->id,
        'name' => 'Người lạ',
        'message' => 'Nghi vấn link xấu mời chơi cá độ shbet',
        'is_approved' => false,
        'ip_address' => '192.168.1.100',
    ]);

    $this->rsvpAttending = GuestResponse::create([
        'wedding_id' => $this->wedding->id,
        'guest_name' => 'Trần Văn Mạnh',
        'phone' => '0988776655',
        'attending_status' => 'attending',
        'adults_count' => 2,
        'children_count' => 1,
        'dietary_requirements' => 'Không ăn cay',
        'wishes' => 'Hẹn gặp hai bạn vào ngày vui!',
    ]);

    $this->rsvpDeclined = GuestResponse::create([
        'wedding_id' => $this->wedding->id,
        'guest_name' => 'Lê Thị Mai',
        'phone' => '0933221100',
        'attending_status' => 'declined',
        'adults_count' => 1,
        'children_count' => 0,
        'wishes' => 'Chúc hai bạn hạnh phúc!',
    ]);
});

test('guest cannot access wishes or rsvps', function () {
    $this->get(route('admin.wishes.index'))->assertRedirect(route('admin.login'));
    $this->get(route('admin.wishes.rsvps'))->assertRedirect(route('admin.login'));
});

test('regular customer cannot access wishes or rsvps', function () {
    $this->actingAs($this->customer)->get(route('admin.wishes.index'))->assertRedirect(route('admin.login'));
    $this->actingAs($this->customer)->get(route('admin.wishes.rsvps'))->assertRedirect(route('admin.login'));
});

test('admin can view wishes list and KPI metrics', function () {
    $response = $this->actingAs($this->admin)->get(route('admin.wishes.index'));

    $response->assertStatus(200);
    $response->assertSee('Bác Hùng');
    $response->assertSee('Chúc hai cháu trăm năm hạnh phúc');
    $response->assertSee('Hoàng Nam');
    $response->assertSee('Khánh Linh');
});

test('admin can filter wishes by status and search keywords', function () {
    // 1. Search text
    $response = $this->actingAs($this->admin)->get(route('admin.wishes.index', ['q' => 'Bác Hùng']));
    $response->assertStatus(200);
    $response->assertSee('Bác Hùng');
    $response->assertDontSee('Nghi vấn link xấu');

    // 2. Filter approved
    $responseApproved = $this->actingAs($this->admin)->get(route('admin.wishes.index', ['status' => 'approved']));
    $responseApproved->assertStatus(200);
    $responseApproved->assertSee('Bác Hùng');
    $responseApproved->assertDontSee('shbet');

    // 3. Filter flagged
    $responseFlagged = $this->actingAs($this->admin)->get(route('admin.wishes.index', ['status' => 'flagged']));
    $responseFlagged->assertStatus(200);
    $responseFlagged->assertSee('shbet');
});

test('admin can toggle wish approval status', function () {
    expect($this->wishApproved->is_approved)->toBeTrue();

    // Toggle to false
    $response = $this->actingAs($this->admin)->post(route('admin.wishes.toggle_approval', $this->wishApproved->id));
    $response->assertSessionHas('success');

    $this->wishApproved->refresh();
    expect($this->wishApproved->is_approved)->toBeFalse();

    // Toggle back to true
    $this->actingAs($this->admin)->post(route('admin.wishes.toggle_approval', $this->wishApproved->id));
    $this->wishApproved->refresh();
    expect($this->wishApproved->is_approved)->toBeTrue();
});

test('admin can permanently delete inappropriate wish', function () {
    expect(WeddingWish::count())->toBe(2);

    $response = $this->actingAs($this->admin)->delete(route('admin.wishes.destroy', $this->wishPending->id));
    $response->assertSessionHas('success');

    expect(WeddingWish::count())->toBe(1);
    expect(WeddingWish::find($this->wishPending->id))->toBeNull();
});

test('admin can view centralized rsvp report with filters', function () {
    $response = $this->actingAs($this->admin)->get(route('admin.wishes.rsvps'));

    $response->assertStatus(200);
    $response->assertSee('Trần Văn Mạnh');
    $response->assertSee('0988776655');
    $response->assertSee('Có Tham Dự');
    $response->assertSee('Lê Thị Mai');
    $response->assertSee('Không Đến Được');

    // Filter by attending
    $filterResponse = $this->actingAs($this->admin)->get(route('admin.wishes.rsvps', ['status' => 'attending']));
    $filterResponse->assertStatus(200);
    $filterResponse->assertSee('Trần Văn Mạnh');
    $filterResponse->assertDontSee('Lê Thị Mai');
});

test('admin can export wishes as utf-8 bom csv', function () {
    $response = $this->actingAs($this->admin)->get(route('admin.wishes.export', [
        'q' => 'Bác Hùng',
        'status' => 'approved',
    ]));

    $response->assertStatus(200);
    $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
    expect($response->headers->get('content-disposition'))->toContain('danh-sach-loi-chuc-mayhen-');

    $content = $response->streamedContent();
    expect(str_starts_with($content, "\xEF\xBB\xBF"))->toBeTrue();
    expect($content)->toContain('Bác Hùng');
    expect($content)->toContain('Chúc hai cháu trăm năm hạnh phúc');
    expect($content)->toContain('Hoàng Nam & Khánh Linh');
});

test('admin can export centralized rsvps as utf-8 bom csv', function () {
    $response = $this->actingAs($this->admin)->get(route('admin.wishes.rsvps.export', [
        'status' => 'attending',
    ]));

    $response->assertStatus(200);
    $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
    expect($response->headers->get('content-disposition'))->toContain('bao-cao-rsvp-quan-khach-mayhen-');

    $content = $response->streamedContent();
    expect(str_starts_with($content, "\xEF\xBB\xBF"))->toBeTrue();
    expect($content)->toContain('Trần Văn Mạnh');
    expect($content)->toContain('0988776655');
    expect($content)->toContain('Sẽ tham dự');
});

test('customer cannot export wishes or rsvps csv', function () {
    $this->actingAs($this->customer)
        ->get(route('admin.wishes.export'))
        ->assertRedirect(route('admin.login'));

    $this->actingAs($this->customer)
        ->get(route('admin.wishes.rsvps.export'))
        ->assertRedirect(route('admin.login'));
});
