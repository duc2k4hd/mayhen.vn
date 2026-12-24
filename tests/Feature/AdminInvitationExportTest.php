<?php

use App\Models\GuestResponse;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingWish;

beforeEach(function () {
    $this->admin = User::factory()->create([
        'name' => 'Quản Trị Viên Mây Hẹn',
        'email' => 'admin-export-test@mayhen.vn',
        'role' => 'admin',
    ]);

    $this->template = InvitationTemplate::create([
        'name' => 'Mẫu Thử Nghiệm Export',
        'slug' => 'mau-thu-nghiem-export-test',
        'thumbnail_url' => '/assets/client/images/hero-default.webp',
        'is_active' => true,
        'current_version' => 'v1',
        'default_config' => ['tier' => 'plus'],
    ]);

    $this->wedding = Wedding::create([
        'user_id' => $this->admin->id,
        'groom_name' => 'Tuấn Kiệt',
        'bride_name' => 'Bảo Trâm',
        'wedding_date' => now()->addMonths(2),
    ]);

    $this->invitation = Invitation::create([
        'wedding_id' => $this->wedding->id,
        'template_id' => $this->template->id,
        'slug' => 'kiet-tram-export-test',
        'is_published' => true,
    ]);
});

test('admin can export invitation rsvp responses as utf-8 bom csv', function () {
    GuestResponse::create([
        'wedding_id' => $this->wedding->id,
        'guest_name' => 'Bác Sáu Đồng Nai',
        'phone' => '0912345678',
        'attending_status' => 'attending',
        'adults_count' => 2,
        'children_count' => 1,
        'dietary_requirements' => 'Không ăn cay',
        'ip_address' => '127.0.0.1',
    ]);

    GuestResponse::create([
        'wedding_id' => $this->wedding->id,
        'guest_name' => 'Bạn Long Đại Học',
        'phone' => '0987654321',
        'attending_status' => 'declined',
        'adults_count' => 1,
        'children_count' => 0,
        'dietary_requirements' => null,
        'ip_address' => '127.0.0.1',
    ]);

    $response = $this->actingAs($this->admin)->get(route('admin.invitations.export_rsvps', $this->invitation->id));

    $response->assertOk();
    $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    expect($response->headers->get('Content-Disposition'))->toContain('danh-sach-rsvp-kiet-tram-export-test.csv');

    $content = $response->streamedContent();
    expect($content)->toStartWith("\xEF\xBB\xBF") // UTF-8 BOM
        ->toContain('Tên Quan Khách')
        ->toContain('Xác Nhận Tham Dự')
        ->toContain('Bác Sáu Đồng Nai')
        ->toContain('Có tham dự')
        ->toContain('Không ăn cay')
        ->toContain('Bạn Long Đại Học')
        ->toContain('Không tham dự');
});

test('admin can export invitation wishes as utf-8 bom csv', function () {
    WeddingWish::create([
        'wedding_id' => $this->wedding->id,
        'name' => 'Chị Hai Cần Thơ',
        'message' => 'Chúc hai em trăm năm hòa hợp hạnh phúc viên mãn!',
        'reply' => 'Dạ chúng em cảm ơn chị Hai nhiều ạ!',
        'is_approved' => true,
        'ip_address' => '127.0.0.1',
    ]);

    $response = $this->actingAs($this->admin)->get(route('admin.invitations.export_wishes', $this->invitation->id));

    $response->assertOk();
    $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    expect($response->headers->get('Content-Disposition'))->toContain('loi-chuc-mung-kiet-tram-export-test.csv');

    $content = $response->streamedContent();
    expect($content)->toStartWith("\xEF\xBB\xBF")
        ->toContain('Người Gửi Lời Chúc')
        ->toContain('Nội Dung Lời Chúc')
        ->toContain('Chị Hai Cần Thơ')
        ->toContain('Chúc hai em trăm năm hòa hợp hạnh phúc viên mãn!')
        ->toContain('Dạ chúng em cảm ơn chị Hai nhiều ạ!')
        ->toContain('Đã duyệt');
});

test('customer or guest cannot export invitation rsvps or wishes csv', function () {
    $customer = User::factory()->create(['role' => 'customer']);

    $this->get(route('admin.invitations.export_rsvps', $this->invitation->id))
        ->assertRedirect(route('admin.login'));

    $this->actingAs($customer)
        ->get(route('admin.invitations.export_rsvps', $this->invitation->id))
        ->assertRedirect(route('admin.login'));

    $this->actingAs($customer)
        ->get(route('admin.invitations.export_wishes', $this->invitation->id))
        ->assertRedirect(route('admin.login'));
});
