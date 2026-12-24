<?php

use App\Http\Controllers\Client\PageController;
use App\Models\PlatformSetting;

beforeEach(function (): void {
    PlatformSetting::clearRuntimeCache();
    PageController::clearMemoization();
});

test('trang /lien-he đồng bộ đầy đủ thông tin từ PlatformSetting lên cả HTML và JSON-LD Schema', function (): void {
    PlatformSetting::setValue(PlatformSetting::GROUP_BRAND_SEO, 'brand_name', 'Thiệp Cưới Mây Hẹn');
    PlatformSetting::setValue(PlatformSetting::GROUP_BRAND_SEO, 'company_name', 'Công Ty TNHH Mây Hẹn Studio');
    PlatformSetting::setValue(PlatformSetting::GROUP_BRAND_SEO, 'business_license', '0109998888');
    PlatformSetting::setValue(PlatformSetting::GROUP_BRAND_SEO, 'business_address', 'Số 68 Nguyễn Du, Hai Bà Trưng, Hà Nội');
    PlatformSetting::setValue(PlatformSetting::GROUP_BRAND_SEO, 'working_hours', '09:00 - 20:30 (Thứ 2 - Chủ Nhật)');
    PlatformSetting::setValue(PlatformSetting::GROUP_BRAND_SEO, 'hotline', '0968.123.456');
    PlatformSetting::setValue(PlatformSetting::GROUP_BRAND_SEO, 'support_email', 'cskh@mayhen.vn');
    PlatformSetting::setValue(PlatformSetting::GROUP_BRAND_SEO, 'zalo_url', 'https://zalo.me/0968123456');
    PlatformSetting::setValue(PlatformSetting::GROUP_BRAND_SEO, 'facebook_url', 'https://facebook.com/mayhen.vn');

    $response = $this->get(route('contact'));

    $response->assertOk();
    $response->assertSee('Công Ty TNHH Mây Hẹn Studio', false);
    $response->assertSee('0109998888', false);
    $response->assertSee('Số 68 Nguyễn Du, Hai Bà Trưng, Hà Nội', false);
    $response->assertSee('09:00 - 20:30 (Thứ 2 - Chủ Nhật)', false);
    $response->assertSee('tel:0968123456', false);
    $response->assertSee('0968.123.456', false);
    $response->assertSee('mailto:cskh@mayhen.vn', false);
    $response->assertSee('https://zalo.me/0968123456', false);
    $response->assertSee('https://facebook.com/mayhen.vn', false);
    $response->assertSee('https://www.google.com/maps/search/?api=1&query='.rawurlencode('Số 68 Nguyễn Du, Hai Bà Trưng, Hà Nội'));

    // Kiểm tra JSON-LD LocalBusiness chuẩn xác
    $response->assertSee('"+84968123456"', false);
    $response->assertSee('"opens": "09:00"', false);
    $response->assertSee('"closes": "20:30"', false);
    $response->assertSee('"sameAs"', false);

    // Đảm bảo không còn dữ liệu hardcode giả
    $response->assertDontSee('0988000000', false);
    $response->assertDontSee('0988.xxx.xxx', false);
    $response->assertDontSee('hotro@mayhen.vn', false);
    $response->assertDontSee('doitac@mayhen.vn', false);
    $response->assertDontSee('Quận Đống Đa', false);
    $response->assertDontSee('og-share.jpg', false);
});

test('trang /lien-he xử lý an toàn khi hotline là placeholder có chữ x và zalo_url để trống', function (): void {
    PlatformSetting::setValue(PlatformSetting::GROUP_BRAND_SEO, 'brand_name', 'Mây Hẹn Atelier');
    PlatformSetting::setValue(PlatformSetting::GROUP_BRAND_SEO, 'hotline', '0988.776.xxx');
    PlatformSetting::setValue(PlatformSetting::GROUP_BRAND_SEO, 'support_email', 'contact@mayhen.vn');
    PlatformSetting::setValue(PlatformSetting::GROUP_BRAND_SEO, 'business_address', 'Hà Nội, Việt Nam');
    PlatformSetting::setValue(PlatformSetting::GROUP_BRAND_SEO, 'working_hours', '08:00 - 22:00 (Thứ 2 - Chủ Nhật)');
    PlatformSetting::setValue(PlatformSetting::GROUP_BRAND_SEO, 'zalo_url', '');

    $response = $this->get(route('contact'));

    $response->assertOk();
    $response->assertSee('mailto:contact@mayhen.vn', false);
    $response->assertSee('Hà Nội, Việt Nam', false);
    $response->assertSee('08:00 - 22:00 (Thứ 2 - Chủ Nhật)', false);
    $response->assertSee('Gửi Yêu Cầu Tư Vấn Ngay', false);
    $response->assertSee('Để Lại Số Zalo Nhận Tư Vấn', false);

    // Kiểm tra riêng phần thân trang /lien-he không xuất link gọi hỏng hay link Zalo rỗng
    $html = (string) $response->getContent();
    $contactStart = strpos($html, '<div class="mayhen_contact_page">');
    $contactEnd = strpos($html, '</main>', $contactStart ?: 0);
    $contactSection = ($contactStart !== false && $contactEnd !== false)
        ? substr($html, $contactStart, $contactEnd - $contactStart)
        : $html;

    expect($contactSection)->not->toContain('tel:0988000000');
    expect($contactSection)->not->toContain('href="https://zalo.me"');
    $response->assertDontSee('"telephone"', false);
});

test('cập nhật cài đặt liên hệ trong PlatformSetting tự động làm mới chữ ký và nội dung trang /lien-he', function (): void {
    PlatformSetting::setValue(PlatformSetting::GROUP_BRAND_SEO, 'hotline', '0911.222.333');
    PlatformSetting::setValue(PlatformSetting::GROUP_BRAND_SEO, 'business_address', 'Địa chỉ cũ Hà Nội');

    $firstSignature = PlatformSetting::getPublicContactProfile()['signature'];
    $this->get(route('contact'))
        ->assertOk()
        ->assertSee('0911.222.333', false)
        ->assertSee('Địa chỉ cũ Hà Nội', false);

    // Admin thay đổi hotline & địa chỉ trong Settings
    PlatformSetting::setValue(PlatformSetting::GROUP_BRAND_SEO, 'hotline', '0977.888.999');
    PlatformSetting::setValue(PlatformSetting::GROUP_BRAND_SEO, 'business_address', 'Địa chỉ mới TP. Hồ Chí Minh');

    $secondSignature = PlatformSetting::getPublicContactProfile()['signature'];
    expect($secondSignature)->not->toBe($firstSignature);

    $this->get(route('contact'))
        ->assertOk()
        ->assertSee('0977.888.999', false)
        ->assertSee('Địa chỉ mới TP. Hồ Chí Minh', false)
        ->assertDontSee('0911.222.333', false)
        ->assertDontSee('Địa chỉ cũ Hà Nội', false);
});
