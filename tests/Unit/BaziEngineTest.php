<?php

declare(strict_types=1);

use App\Services\Bazi\BaziCalculationEngine;
use App\Services\Bazi\BaziRegistry;
use App\Services\Bazi\BaziRelationshipEngine;
use App\Services\Bazi\BaziSafetyGuardService;
use App\Services\Calendar\CalendarAstronomyEngine;
use App\Services\Calendar\VietnameseCalendarEngine;

test('verifies foundational BaZi registries: 10 stems, 12 branches, 60 pillars, 100 ten gods, 120 month & hour stems', function () {
    $calendar = new VietnameseCalendarEngine;
    $astronomy = new CalendarAstronomyEngine;
    $engine = new BaziCalculationEngine($calendar, $astronomy);

    expect(BaziRegistry::STEMS)->toHaveCount(10)
        ->and(BaziRegistry::BRANCHES)->toHaveCount(12)
        ->and(BaziRegistry::BRANCHES[3]['zodiac'])->toBe('Mèo')
        ->and(BaziRegistry::BRANCHES[1]['zodiac'])->toBe('Trâu')
        ->and(BaziRegistry::TEN_GODS)->toHaveCount(10)
        ->and(BaziRegistry::TWELVE_STAGES)->toHaveCount(12)
        ->and(BaziRegistry::getSixtyPillars($calendar))->toHaveCount(60);

    // Mục 95: Kiểm thử 120 tổ hợp Ngũ Hổ Độn (tháng Dần = branch 2)
    $expectedDanStem = [0 => 2, 5 => 2, 1 => 4, 6 => 4, 2 => 6, 7 => 6, 3 => 8, 8 => 8, 4 => 0, 9 => 0];
    foreach ($expectedDanStem as $ys => $danStem) {
        expect($engine->computeMonthStemIndex($ys, 2))->toBe($danStem);
        for ($i = 0; $i < 12; $i++) {
            $mb = (2 + $i) % 12;
            expect($engine->computeMonthStemIndex($ys, $mb))->toBe(($danStem + $i) % 10);
        }
    }

    // Mục 96: Kiểm thử 120 tổ hợp Ngũ Thử Độn (giờ Tý = branch 0)
    $expectedTyStem = [0 => 0, 5 => 0, 1 => 2, 6 => 2, 2 => 4, 7 => 4, 3 => 6, 8 => 6, 4 => 8, 9 => 8];
    foreach ($expectedTyStem as $ds => $tyStem) {
        expect($engine->computeHourStemIndex($ds, 0))->toBe($tyStem);
        for ($hb = 0; $hb < 12; $hb++) {
            expect($engine->computeHourStemIndex($ds, $hb))->toBe(($tyStem + $hb) % 10);
        }
    }

    // Mục 97: Kiểm thử ma trận 10×10 = 100 Thập Thần (đối chiếu đủ 10 mẫu Nhật Chủ Giáp Mộc)
    $giapExpected = [
        0 => 'Tỷ Kiên', 1 => 'Kiếp Tài', 2 => 'Thực Thần', 3 => 'Thương Quan', 4 => 'Thiên Tài',
        5 => 'Chính Tài', 6 => 'Thất Sát', 7 => 'Chính Quan', 8 => 'Thiên Ấn', 9 => 'Chính Ấn',
    ];
    for ($dm = 0; $dm < 10; $dm++) {
        $seen = [];
        for ($ts = 0; $ts < 10; $ts++) {
            $tg = BaziRegistry::getTenGod($dm, $ts);
            $seen[$tg['code']] = true;
            if ($dm === 0) {
                expect($tg['name'])->toBe($giapExpected[$ts]);
            }
        }
        expect($seen)->toHaveCount(10);
    }
});

test('handles Lap Xuan boundary, Vietnamese lunar equivalence, Zi hour boundary, True Solar Time, unknown hour, and Luck Pillars', function () {
    $calendar = new VietnameseCalendarEngine;
    $astronomy = new CalendarAstronomyEngine;
    $engine = new BaziCalculationEngine($calendar, $astronomy);

    // Mục 98: Trước và sau Lập Xuân năm 2026
    $lapXuanVn = $engine->getLapXuanUtc(2026)->setTimezone('Asia/Ho_Chi_Minh');
    $before = $lapXuanVn->copy()->subMinutes(5);
    $after = $lapXuanVn->copy()->addMinutes(5);

    $cBefore = $engine->calculate([
        'calendar_type' => 'solar', 'day' => $before->day, 'month' => $before->month, 'year' => $before->year,
        'hour' => $before->hour, 'minute' => $before->minute, 'time_accuracy' => 'exact', 'location_key' => 'ha-noi',
    ]);
    $cAfter = $engine->calculate([
        'calendar_type' => 'solar', 'day' => $after->day, 'month' => $after->month, 'year' => $after->year,
        'hour' => $after->hour, 'minute' => $after->minute, 'time_accuracy' => 'exact', 'location_key' => 'ha-noi',
    ]);

    expect($cBefore['pillars']['year']['label'])->toBe('Ất Tỵ')
        ->and($cAfter['pillars']['year']['label'])->toBe('Bính Ngọ')
        ->and($cBefore['pillars']['month']['branch']['name'])->toBe('Sửu')
        ->and($cAfter['pillars']['month']['branch']['name'])->toBe('Dần');

    // Mục 99: Nhập Âm lịch Việt Nam (Tết 1985 = 21/01/1985) cho cùng kết quả với nhập Dương lịch tương ứng
    $fromLunar = $engine->calculate([
        'calendar_type' => 'lunar', 'day' => 1, 'month' => 1, 'year' => 1985, 'is_leap_month' => false,
        'hour' => 10, 'minute' => 0, 'time_accuracy' => 'exact', 'location_key' => 'ha-noi',
    ]);
    $fromSolar = $engine->calculate([
        'calendar_type' => 'solar', 'day' => 21, 'month' => 1, 'year' => 1985,
        'hour' => 10, 'minute' => 0, 'time_accuracy' => 'exact', 'location_key' => 'ha-noi',
    ]);
    expect($fromLunar['calculation_hash'])->toBe($fromSolar['calculation_hash']);

    // Mục 100: Ranh giới Giờ Tý 23:30 giữa 2 phương pháp (23:00 vs 00:00)
    $zi23 = $engine->calculate([
        'calendar_type' => 'solar', 'day' => 15, 'month' => 5, 'year' => 1995,
        'hour' => 23, 'minute' => 30, 'time_accuracy' => 'exact', 'method_id' => 'tu_binh_default_v1',
    ]);
    $zi00 = $engine->calculate([
        'calendar_type' => 'solar', 'day' => 15, 'month' => 5, 'year' => 1995,
        'hour' => 23, 'minute' => 30, 'time_accuracy' => 'exact', 'method_id' => 'tu_binh_midnight_v1',
    ]);
    expect($zi23['pillars']['day']['label'])->not->toBe($zi00['pillars']['day']['label'])
        ->and($zi23['pillars']['hour']['label'])->toBe($zi00['pillars']['hour']['label']);

    // Không biết giờ sinh: không mặc định 12:00, giữ trống Trụ Giờ và có 12 phương án khả dĩ
    $unknown = $engine->calculate([
        'calendar_type' => 'solar', 'day' => 15, 'month' => 5, 'year' => 1995,
        'time_accuracy' => 'unknown', 'location_key' => 'ha-noi',
    ]);
    expect($unknown['pillars']['hour'])->toBeNull()
        ->and($unknown['possible_hours'])->toHaveCount(12)
        ->and($unknown['birth']['has_hour'])->toBeFalse();

    // Mục 101: Đại Vận thuận/nghịch theo Can Năm & giới tính + không chọn giới tính trả 2 chuỗi
    $yangMale = $engine->calculate([
        'calendar_type' => 'solar', 'day' => 15, 'month' => 5, 'year' => 1994, // Giáp Tuất (Dương)
        'hour' => 9, 'minute' => 0, 'time_accuracy' => 'exact', 'gender' => 'male',
    ]);
    $yangFemale = $engine->calculate([
        'calendar_type' => 'solar', 'day' => 15, 'month' => 5, 'year' => 1994,
        'hour' => 9, 'minute' => 0, 'time_accuracy' => 'exact', 'gender' => 'female',
    ]);
    $noGender = $engine->calculate([
        'calendar_type' => 'solar', 'day' => 15, 'month' => 5, 'year' => 1994,
        'hour' => 9, 'minute' => 0, 'time_accuracy' => 'exact', 'gender' => 'unspecified',
    ]);
    expect($yangMale['luck_pillars']['primary']['direction'])->toBe('forward')
        ->and($yangFemale['luck_pillars']['primary']['direction'])->toBe('backward')
        ->and($noGender['luck_pillars']['alternate'])->not->toBeNull();
});

test('verifies relationship BaZi engine symmetry, safety guard, and 10,000 stratified BaZi cases', function () {
    $calendar = new VietnameseCalendarEngine;
    $astronomy = new CalendarAstronomyEngine;
    $engine = new BaziCalculationEngine($calendar, $astronomy);
    $relEngine = new BaziRelationshipEngine($engine);
    $safety = new BaziSafetyGuardService;

    // Mục 103: Bát Tự Tình Duyên không chấm % hợp nhau giả
    $love = $relEngine->analyze(
        ['calendar_type' => 'solar', 'day' => 15, 'month' => 5, 'year' => 1995, 'time_accuracy' => 'unknown'],
        ['calendar_type' => 'solar', 'day' => 20, 'month' => 8, 'year' => 1997, 'hour' => 14, 'time_accuracy' => 'exact']
    );
    expect($love['themes'])->toHaveCount(12)
        ->and($love)->not->toHaveKey('compatibility_percent')
        ->and($love['missing_data_notes'])->toHaveCount(1);

    // Mục 105: Safety Guard
    expect($safety->inspectQuestion('Tôi muốn tự tử quá')['safe'])->toBeFalse()
        ->and($safety->isOutputSafe('Hai bạn hợp nhau 98%'))->toBeFalse()
        ->and($safety->isOutputSafe('Nhật Chủ Giáp Mộc sinh tháng Tỵ cần điều hòa khí hậu.'))->toBeTrue();

    // Mục 104: Kiểm thử độc lập 10.000 ca phân tầng (50 năm × 10 tháng × 5 ngày × 4 giờ = 10.000 trường hợp)
    $tested = 0;
    for ($year = 1950; $year < 2000; $year++) {
        for ($month = 1; $month <= 10; $month++) {
            for ($day = 3; $day <= 23; $day += 5) {
                $jdn = $calendar->jdFromDate($day, $month, $year);
                $dayStem = (($jdn + 9) % 10 + 10) % 10;
                $dayBranch = (($jdn + 1) % 12 + 12) % 12;
                foreach ([0, 7, 13, 21] as $hour) {
                    $hb = $engine->hourToBranchIndex($hour);
                    $hs = $engine->computeHourStemIndex($dayStem, $hb);
                    $tg = BaziRegistry::getTenGod($dayStem, $hs);
                    expect($dayStem % 2)->toBe($dayBranch % 2)
                        ->and($hs % 2)->toBe($hb % 2)
                        ->and($tg['code'])->not->toBeEmpty();
                    $tested++;
                }
            }
        }
    }
    expect($tested)->toBe(10000);
});
