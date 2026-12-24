<?php

declare(strict_types=1);

use App\Models\CalendarFamilyEvent;
use App\Models\User;

test('renders public Vietnamese calendar pages with accurate SEO headings and status codes', function () {
    $this->get('/lich-am')
        ->assertOk()
        ->assertSee('Xem Lịch Âm &amp; Lịch Vạn Niên Online Miễn Phí Hôm Nay', false)
        ->assertSee('VẠN NIÊN LỊCH');

    $this->get('/lich-am/doi-ngay')->assertOk();
    $this->get('/lich-am/tiet-khi')->assertOk();
    $this->get('/lich-am/tinh-ngay-gio')->assertOk();
    $this->get('/lich-am/nam/2026')->assertOk()->assertSee('2026');
    $this->get('/lich-am/ngay/2026-02-17')->assertOk()->assertSee('17/02/2026');

    // Ngày không tồn tại phải trả 404
    $this->get('/lich-am/ngay/2026-02-30')->assertNotFound();
    $this->get('/lich-am/nam/1899')->assertNotFound();
});

test('handles calendar JSON APIs for day bundle, month grid, 2-way converter, date finder, and anniversary', function () {
    $this->getJson('/lich-am/api/ngay?date=2026-02-17')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('bundle.day.solar.iso', '2026-02-17')
        ->assertJsonPath('bundle.day.lunar.day', 1)
        ->assertJsonPath('bundle.day.lunar.month', 1);

    $this->getJson('/lich-am/api/thang?year=2026&month=2')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('month_grid.year', 2026)
        ->assertJsonPath('month_grid.month', 2);

    // Đổi ngày hợp lệ: Solar -> Lunar (Tết 1985)
    $this->postJson('/lich-am/api/doi-ngay', [
        'direction' => 'solar_to_lunar',
        'day' => 21,
        'month' => 1,
        'year' => 1985,
    ])->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('result.lunar.day', 1)
        ->assertJsonPath('result.lunar.month', 1)
        ->assertJsonPath('result.lunar.year', 1985);

    // Đổi ngày không hợp lệ: 31/04/2026 -> 422
    $this->postJson('/lich-am/api/doi-ngay', [
        'direction' => 'solar_to_lunar',
        'day' => 31,
        'month' => 4,
        'year' => 2026,
    ])->assertStatus(422)->assertJsonPath('success', false);

    // Đổi tháng nhuận không tồn tại -> 422
    $this->postJson('/lich-am/api/doi-ngay', [
        'direction' => 'lunar_to_solar',
        'day' => 15,
        'month' => 5,
        'year' => 2026,
        'is_leap_month' => true,
    ])->assertStatus(422)->assertJsonPath('success', false);

    // Tìm ngày phù hợp chỉ lấy cuối tuần
    $finder = $this->postJson('/lich-am/api/tim-ngay-tot', [
        'activity' => 'cuoi_hoi',
        'from_date' => '2026-03-01',
        'to_date' => '2026-04-30',
        'weekends_only' => true,
    ])->assertOk()->assertJsonPath('success', true);

    foreach ($finder->json('dates') as $row) {
        expect($row['weekday'])->toBeIn(['Thứ Bảy', 'Chủ Nhật']);
    }

    // Tính ngày giỗ âm lịch
    $this->postJson('/lich-am/api/tinh-ngay-gio', [
        'lunar_day' => 15,
        'lunar_month' => 7,
        'from_year' => 2026,
        'years_count' => 5,
        'short_month_rule' => 'last_day_of_month',
        'leap_month_rule' => 'regular_only',
    ])->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonCount(5, 'rows');
});

test('protects private family lunar calendar CRUD and exports accurate 5-year ICS without Gregorian RRULE', function () {
    // Khách chưa đăng nhập bị chuyển hướng sang trang đăng nhập
    $this->get('/lich-am/lich-cua-toi')->assertRedirect();

    $owner = User::factory()->create();
    $otherUser = User::factory()->create();

    $this->actingAs($owner)
        ->get('/lich-am/lich-cua-toi')
        ->assertOk()
        ->assertSee('Lịch Gia Đình');

    // Tạo sự kiện Ngày Giỗ Âm lịch
    $storeRes = $this->actingAs($owner)->postJson('/lich-am/lich-cua-toi', [
        'title' => 'Giỗ Ông Nội',
        'event_type' => 'death_anniversary',
        'calendar_type' => 'lunar',
        'event_day' => 15,
        'event_month' => 7,
        'short_month_rule' => 'last_day_of_month',
        'leap_month_rule' => 'regular_only',
    ])->assertOk()->assertJsonPath('success', true);

    $eventId = (int) $storeRes->json('event.id');
    expect(CalendarFamilyEvent::where('id', $eventId)->exists())->toBeTrue();

    // Xuất file ICS phải có VCALENDAR & VEVENT quy đổi từng năm, không chứa RRULE
    $icsRes = $this->actingAs($owner)->get('/lich-am/lich-cua-toi/xuat-ics');
    $icsRes->assertOk();
    $icsBody = (string) $icsRes->getContent();
    expect($icsBody)->toContain('BEGIN:VCALENDAR')
        ->and($icsBody)->toContain('BEGIN:VEVENT')
        ->and($icsBody)->toContain('Giỗ Ông Nội')
        ->and($icsBody)->not->toContain('RRULE:');

    // Người dùng khác không được phép xóa (403)
    $this->actingAs($otherUser)
        ->deleteJson('/lich-am/lich-cua-toi/'.$eventId)
        ->assertForbidden();

    // Chủ sở hữu xóa thành công
    $this->actingAs($owner)
        ->deleteJson('/lich-am/lich-cua-toi/'.$eventId)
        ->assertOk()
        ->assertJsonPath('success', true);

    expect(CalendarFamilyEvent::where('id', $eventId)->exists())->toBeFalse();
});
