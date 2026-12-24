<?php

use App\Models\Guest;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;
use App\Services\ReceptionDeskService;
use App\Services\WeddingRescheduleService;
use App\Services\WeddingTimelineService;
use App\Support\VietnameseLunarLabel;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/*
 * Mốc đối chiếu: Tết Ất Tỵ 29/01/2025, Tết Bính Ngọ 17/02/2026, Tết Đinh Mùi 06/02/2027,
 * tháng 6 nhuận bắt đầu 25/07/2025; 20/12/2026 = 12/11 Bính Ngọ (lịch báo Thanh Niên, Báo Quốc Tế).
 */
dataset('lunar anchors', [
    'Tết Ất Tỵ' => ['2025-01-29', 'ngày 01 tháng 01 năm Ất Tỵ'],
    'đầu tháng 6 nhuận' => ['2025-07-25', 'ngày 01 tháng 06 nhuận năm Ất Tỵ'],
    'giáp Tết Bính Ngọ' => ['2026-02-16', 'ngày 29 tháng 12 năm Ất Tỵ'],
    'mùng Một Bính Ngọ' => ['2026-02-17', 'ngày 01 tháng 01 năm Bính Ngọ'],
    'cuối năm dương' => ['2026-12-20', 'ngày 12 tháng 11 năm Bính Ngọ'],
    'mùng Một Đinh Mùi' => ['2027-02-06', 'ngày 01 tháng 01 năm Đinh Mùi'],
]);

function makeCalendarInvitation(array $weddingAttributes = []): Invitation
{
    $wedding = Wedding::create(array_merge([
        'user_id' => User::factory()->create()->id,
        'groom_name' => 'Minh Tuấn',
        'bride_name' => 'Thu Hà',
        'wedding_date' => '2026-12-31',
        'venue_name' => 'Nhà hàng Sen; Sảnh A',
        'venue_address' => '12 Lê Lợi, Huế',
        'extra_data' => ['party_time' => '22:30'],
    ], $weddingAttributes));

    $template = InvitationTemplate::create([
        'name' => 'Mẫu kiểm thử',
        'slug' => 'mau-kiem-thu-'.uniqid(),
        'blade_view' => 'client.invitations.celestial.template',
        'thumbnail_url' => '/assets/thumb.jpg',
        'is_active' => true,
    ]);

    return Invitation::create([
        'wedding_id' => $wedding->id,
        'template_id' => $template->id,
        'slug' => 'tuan-ha-'.uniqid(),
        'is_published' => true,
        'is_active' => true,
    ]);
}

it('đổi ngày dương sang âm lịch Việt Nam đúng tại các mốc đối chiếu', function (string $solar, string $lunar) {
    expect(VietnameseLunarLabel::fromSolarDate($solar, ''))->toBe($lunar);
})->with('lunar anchors');

it('không bịa ngày âm cho ngày dương không hợp lệ', function () {
    expect(VietnameseLunarLabel::fromSolarDate('2027-02-29'))->toBe('')
        ->and(VietnameseLunarLabel::fromSolarDate(null))->toBe('')
        ->and(VietnameseLunarLabel::fromSolarDate('20/12/2026'))->toBe('')
        ->and(VietnameseLunarLabel::fromSolarDate('2028-02-29'))->not->toBe('');
});

it('bộ chuyển đổi trong Studio cho cùng kết quả với máy chủ', function () {
    $node = (new ExecutableFinder)->find('node');
    if ($node === null) {
        $this->markTestSkipped('Môi trường không có Node.js.');
    }

    $script = <<<'JS'
    import { pathToFileURL } from 'node:url';
    const { calcVietnameseLunar } = await import(pathToFileURL(process.argv[1]));
    const labels = {};
    for (let day = new Date(Date.UTC(2025, 0, 1)); day < new Date(Date.UTC(2033, 0, 1)); day.setUTCDate(day.getUTCDate() + 1)) {
        const iso = day.toISOString().slice(0, 10);
        labels[iso] = calcVietnameseLunar(iso);
    }
    process.stdout.write(JSON.stringify(labels));
    JS;

    $process = new Process([$node, '--input-type=module', '-e', $script, public_path('assets/client/js/editor/lunar-calendar.js')]);
    $process->mustRun();
    $labels = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);

    $differences = array_filter(
        $labels,
        fn (string $label, string $iso): bool => $label !== VietnameseLunarLabel::fromSolarDate($iso),
        ARRAY_FILTER_USE_BOTH
    );

    expect($labels)->toHaveCount(2922)->and($differences)->toBe([]);
});

it('tệp lịch của khách giữ đúng giờ Việt Nam, qua ngày, và escape nội dung', function () {
    $invitation = makeCalendarInvitation();
    $wedding = $invitation->wedding;
    $guest = new Guest(['name' => 'Lan', 'salutation' => 'Chị']);
    $guest->id = 7;

    $ics = ReceptionDeskService::buildIcsContent($wedding, $wedding->extra_data, $guest);
    $url = ReceptionDeskService::buildGoogleCalendarUrl($wedding, $wedding->extra_data, $guest);

    expect($ics)->toContain('DTSTART;TZID=Asia/Ho_Chi_Minh:20261231T223000')
        ->toContain('DTEND;TZID=Asia/Ho_Chi_Minh:20270101T013000')
        ->toContain('BEGIN:VTIMEZONE')
        ->toContain('LOCATION:Nhà hàng Sen\; Sảnh A\, 12 Lê Lợi\, Huế')
        ->and($url)->toContain('dates=20261231T223000/20270101T013000')
        ->toContain('ctz=Asia/Ho_Chi_Minh')
        ->toContain(urlencode('Minh Tuấn & Thu Hà'));
});

it('tệp lịch trình dùng giờ tổ chức đã nhập thay vì giờ cố định', function () {
    $invitation = makeCalendarInvitation(['extra_data' => ['party_time' => '11:00']]);

    $ics = WeddingTimelineService::generateIcsContent($invitation);
    $links = WeddingTimelineService::generateCalendarLinks($invitation);

    // 11:00 và 14:00 giờ Việt Nam
    expect($ics)->toContain('DTSTART:20261231T040000Z')->toContain('DTEND:20261231T070000Z')
        ->and($links['google'])->toContain('dates=20261231T040000Z/20261231T070000Z');
});

it('tính lại ngày âm tự động khi dời lịch nhưng giữ lời ghi tự viết', function (string $stored, string $expected) {
    $invitation = makeCalendarInvitation([
        'wedding_date' => '2026-12-20',
        'extra_data' => ['wedding_lunar_date' => $stored],
    ]);

    app(WeddingRescheduleService::class)->executeReschedule($invitation->wedding, $invitation, ['new_date' => '2027-02-06']);

    expect($invitation->wedding->fresh()->extra_data['wedding_lunar_date'])->toBe($expected);
})->with([
    'do hệ thống điền' => ['(Tức ngày 12 tháng 11 năm Bính Ngọ)', '(Tức ngày 01 tháng 01 năm Đinh Mùi)'],
    'người dùng tự viết' => ['Ngày lành tháng tốt', 'Ngày lành tháng tốt'],
]);
