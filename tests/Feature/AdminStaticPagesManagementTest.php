<?php

use App\Models\CmsPage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create([
        'role' => 'admin',
    ]);

    $this->termsPage = CmsPage::create([
        'slug' => 'dieu-khoan-dich-vu',
        'title' => 'Điều Khoản Dịch Vụ',
        'lead_summary' => 'Quy định sử dụng dịch vụ tại mayhen.vn',
        'content' => '<h2>1. Điều khoản chung</h2><p>Nội dung quy định dịch vụ.</p>',
        'is_system' => true,
        'is_published' => true,
        'published_at' => now(),
    ]);

    $this->privacyPage = CmsPage::create([
        'slug' => 'chinh-sach-bao-mat',
        'title' => 'Chính Sách Bảo Mật Dữ Liệu Cá Nhân',
        'lead_summary' => 'Bảo vệ dữ liệu cá nhân theo Luật 91/2025/QH15',
        'content' => '<h2>1. Thu thập dữ liệu</h2><p>Bảo mật thông tin khách hàng.</p>',
        'is_system' => true,
        'is_published' => true,
        'published_at' => now(),
    ]);
});

test('quan tri vien co the xem danh sach trang noi dung tinh', function () {
    $response = $this->actingAs($this->admin)->get(route('admin.pages.index'));

    $response->assertStatus(200);
    $response->assertSee('Quản Lý Trang Nội Dung Tĩnh');
    $response->assertSee('Điều Khoản Dịch Vụ');
    $response->assertSee('Chính Sách Bảo Mật Dữ Liệu Cá Nhân');
    $response->assertSee('Hệ thống');
});

test('quan tri vien co the cap nhat trang noi dung he thong', function () {
    $response = $this->actingAs($this->admin)->put(route('admin.pages.update', $this->termsPage->id), [
        'title' => 'Điều Khoản Dịch Vụ Mới 2026',
        'lead_summary' => 'Tóm tắt quy định cập nhật mới',
        'content' => '<h2>1. Điều khoản bổ sung</h2><p>Quy định chi tiết năm 2026.</p>',
        'is_published' => 1,
        'meta_title' => 'Điều Khoản Dịch Vụ Cập Nhật 2026',
    ]);

    $response->assertRedirect(route('admin.pages.index'));
    $this->assertDatabaseHas('cms_pages', [
        'id' => $this->termsPage->id,
        'title' => 'Điều Khoản Dịch Vụ Mới 2026',
        'slug' => 'dieu-khoan-dich-vu', // Slug hệ thống được giữ nguyên
    ]);
});

test('quan tri vien co the tao trang noi dung tuy chinh moi', function () {
    $response = $this->actingAs($this->admin)->post(route('admin.pages.store'), [
        'title' => 'Chính Sách Hoàn Tiền & Đổi Mẫu',
        'slug' => 'chinh-sach-hoan-tien-doi-mau',
        'lead_summary' => 'Quy định giải quyết hoàn tiền cho khách hàng',
        'content' => '<h2>1. Điều kiện hoàn tiền</h2><p>Hỗ trợ đổi mẫu trong 24h.</p>',
        'is_published' => 1,
    ]);

    $response->assertRedirect(route('admin.pages.index'));
    $this->assertDatabaseHas('cms_pages', [
        'slug' => 'chinh-sach-hoan-tien-doi-mau',
        'is_system' => 0,
    ]);
});

test('he thong ngan chan xoa trang noi dung cot loi he thong', function () {
    $response = $this->actingAs($this->admin)->delete(route('admin.pages.destroy', $this->termsPage->id));

    $response->assertRedirect();
    $this->assertDatabaseHas('cms_pages', [
        'id' => $this->termsPage->id,
    ]);
});

test('quan tri vien co the xoa trang noi dung tuy chinh', function () {
    $customPage = CmsPage::create([
        'slug' => 'trang-tam-thoi',
        'title' => 'Trang Tạm Thời',
        'content' => '<p>Nội dung thử nghiệm</p>',
        'is_system' => false,
    ]);

    $response = $this->actingAs($this->admin)->delete(route('admin.pages.destroy', $customPage->id));

    $response->assertRedirect(route('admin.pages.index'));
    $this->assertDatabaseMissing('cms_pages', [
        'id' => $customPage->id,
    ]);
});

test('khach hang truy cap trang dieu khoan va chinh sach thay noi dung cap nhat', function () {
    $termsResponse = $this->get(route('terms'));
    $termsResponse->assertStatus(200);
    $termsResponse->assertSee('Điều Khoản Dịch Vụ');
    $termsResponse->assertSee('Chấp Thuận Các Điều Khoản & Phạm Vi Áp Dụng');

    $privacyResponse = $this->get(route('privacy'));
    $privacyResponse->assertStatus(200);
    $privacyResponse->assertSee('Chính Sách Bảo Mật');
    $privacyResponse->assertSee('Cơ Sở Pháp Lý & Tôn Chỉ Bảo Vệ Dữ Liệu');
});

test('khach hang co the xem trang tuy chinh moi tao qua duong dan trang slug', function () {
    $customPage = CmsPage::create([
        'slug' => 'huong-dan-thanh-toan-vietqr',
        'title' => 'Hướng Dẫn Thanh Toán VietQR Tự Động',
        'lead_summary' => 'Thao tác thanh toán quét mã QR chuẩn Napas247',
        'content' => '<h2>Các bước thực hiện</h2><p>Quét mã VietQR trên ứng dụng ngân hàng.</p>',
        'is_published' => true,
    ]);

    $response = $this->get(route('page.show', $customPage->slug));

    $response->assertStatus(200);
    $response->assertSee('Hướng Dẫn Thanh Toán VietQR Tự Động');
    $response->assertSee('Các bước thực hiện');
});

test('nguoi dung thuong khong the truy cap quan tri trang noi dung', function () {
    $user = User::factory()->create(['role' => 'client']);

    $response = $this->actingAs($user)->get(route('admin.pages.index'));

    $response->assertRedirect();
});
