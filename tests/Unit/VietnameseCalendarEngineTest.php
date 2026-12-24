<?php

declare(strict_types=1);

use App\Services\Calendar\CalendarAstronomyEngine;
use App\Services\Calendar\TraditionalAlmanacEngine;
use App\Services\Calendar\VietnameseCalendarEngine;
use App\Services\Calendar\VietnameseHolidayEngine;

test('validates Gregorian leap year and calendar boundaries strictly', function () {
    $engine = new VietnameseCalendarEngine;

    expect($engine->isGregorianLeapYear(1900))->toBeFalse()
        ->and($engine->isGregorianLeapYear(2000))->toBeTrue()
        ->and($engine->isGregorianLeapYear(2100))->toBeFalse()
        ->and($engine->isGregorianLeapYear(2024))->toBeTrue()
        ->and($engine->getGregorianMonthLength(1900, 2))->toBe(28)
        ->and($engine->getGregorianMonthLength(2000, 2))->toBe(29)
        ->and($engine->getGregorianMonthLength(2100, 2))->toBe(28);

    // Ngày hợp lệ
    $d1 = $engine->convertSolarToLunar(28, 2, 1900);
    expect($d1['solar']['iso'])->toBe('1900-02-28');

    $d2 = $engine->convertSolarToLunar(29, 2, 2000);
    expect($d2['solar']['iso'])->toBe('2000-02-29');

    // Các ngày Dương lịch không tồn tại phải ném InvalidArgumentException
    expect(fn () => $engine->convertSolarToLunar(29, 2, 1900))->toThrow(InvalidArgumentException::class);
    expect(fn () => $engine->convertSolarToLunar(29, 2, 2100))->toThrow(InvalidArgumentException::class);
    expect(fn () => $engine->convertSolarToLunar(31, 4, 2026))->toThrow(InvalidArgumentException::class);
});

test('matches official Vietnamese UTC+7 reference Tet and leap month milestones', function () {
    $engine = new VietnameseCalendarEngine;

    // Tết Ất Sửu 1985 = 21/01/1985 (khác lịch Trung Quốc UTC+8 là 20/02/1985)
    $tet1985 = $engine->convertLunarToSolar(1, 1, 1985, false);
    expect($tet1985['solar']['iso'])->toBe('1985-01-21')
        ->and($tet1985['can_chi']['year']['label'])->toBe('Ất Sửu')
        ->and($tet1985['can_chi']['year']['zodiac'])->toBe('Trâu');

    // Tết Đinh Hợi 2007 = 17/02/2007
    $tet2007 = $engine->convertLunarToSolar(1, 1, 2007, false);
    expect($tet2007['solar']['iso'])->toBe('2007-02-17')
        ->and($tet2007['can_chi']['year']['label'])->toBe('Đinh Hợi');

    // Tết Canh Tuất 2030 = 02/02/2030
    $tet2030 = $engine->convertLunarToSolar(1, 1, 2030, false);
    expect($tet2030['solar']['iso'])->toBe('2030-02-02')
        ->and($tet2030['can_chi']['year']['label'])->toBe('Canh Tuất');

    // Năm 2004 (Giáp Thân) có tháng 2 nhuận
    expect($engine->getLeapMonth(2004))->toBe(2);

    // Kiểm tra bản sắc con giáp Việt Nam: Mão = Mèo, Sửu = Trâu
    expect(VietnameseCalendarEngine::BRANCHES[3]['zodiac'])->toBe('Mèo')
        ->and(VietnameseCalendarEngine::BRANCHES[1]['zodiac'])->toBe('Trâu');

    // Chế độ lịch sử minh bạch múi giờ UTC+8 giai đoạn 1960–1975
    $hist1968 = $engine->convertSolarToLunar(30, 1, 1968, VietnameseCalendarEngine::MODE_HISTORICAL);
    expect($hist1968['tz_offset'])->toBe(8.0)
        ->and($hist1968['warning'])->toContain('UTC+8');
});

test('passes 1900 to 2100 lunar invariants and round-trip Solar <-> Lunar verification', function () {
    $engine = new VietnameseCalendarEngine;

    for ($year = 1900; $year <= 2099; $year++) {
        $months = $engine->getLunarYearMonths($year);
        $count = count($months);
        expect($count)->toBeIn([12, 13]);

        $leapCount = 0;
        foreach ($months as $m) {
            expect($m['days'])->toBeIn([29, 30]);
            if ($m['is_leap']) {
                $leapCount++;
            }

            // Kiểm tra round-trip ngày đầu tháng (1), giữa tháng (15) và cuối tháng (29 hoặc 30)
            foreach ([1, 15, $m['days']] as $ld) {
                // Bỏ qua các ngày tháng Chạp năm 2100 rơi vào đầu năm Dương lịch 2101 vượt MAX_YEAR
                $targetSolar = $engine->dateFromJd($m['start_jdn'] + $ld - 1);
                if ($targetSolar['year'] > VietnameseCalendarEngine::MAX_YEAR) {
                    continue;
                }
                $solar = $engine->convertLunarToSolar($ld, $m['month'], $year, $m['is_leap']);
                $back = $engine->convertSolarToLunar(
                    $solar['solar']['day'],
                    $solar['solar']['month'],
                    $solar['solar']['year']
                );

                expect($back['lunar']['day'])->toBe($ld)
                    ->and($back['lunar']['month'])->toBe($m['month'])
                    ->and($back['lunar']['year'])->toBe($year)
                    ->and($back['lunar']['is_leap_month'])->toBe($m['is_leap'])
                    ->and($back['lunar']['month_length'])->toBe($m['days']);
            }
        }

        expect($leapCount)->toBeLessThanOrEqual(1);
    }

    // Từ chối tháng nhuận không tồn tại (năm 2026 không có tháng 5 nhuận)
    expect($engine->getLeapMonth(2026))->toBeNull();
    expect(fn () => $engine->convertLunarToSolar(1, 5, 2026, true))->toThrow(InvalidArgumentException::class);

    // Từ chối ngày 30 trong tháng thiếu 29 ngày
    $months2026 = $engine->getLunarYearMonths(2026);
    $shortMonth = collect($months2026)->first(fn (array $m) => $m['days'] === 29);
    expect($shortMonth)->not->toBeNull();
    expect(fn () => $engine->convertLunarToSolar(30, $shortMonth['month'], 2026, $shortMonth['is_leap']))
        ->toThrow(InvalidArgumentException::class);
});

test('computes accurate 24 solar terms, moon phase, and Vietnam sunrise/sunset', function () {
    $astronomy = new CalendarAstronomyEngine;

    $terms2026 = $astronomy->getYearSolarTerms(2026);
    expect($terms2026)->toHaveCount(24);

    $vernal = collect($terms2026)->firstWhere('name', 'Xuân Phân');
    $winter = collect($terms2026)->firstWhere('name', 'Đông Chí');

    expect($vernal)->not->toBeNull()
        ->and($vernal['date_iso'])->toStartWith('2026-03-')
        ->and($winter)->not->toBeNull()
        ->and($winter['date_iso'])->toStartWith('2026-12-');

    $moon = $astronomy->getMoonPhaseForDate(17, 2, 2026);
    expect($moon['illumination_pct'])->toBeGreaterThanOrEqual(0.0)
        ->and($moon['illumination_pct'])->toBeLessThanOrEqual(100.0)
        ->and($moon['next_full_moon_vn'])->not->toBeEmpty()
        ->and($moon['next_new_moon_vn'])->not->toBeEmpty();

    $sun = $astronomy->getSunTimes(17, 2, 2026, 'ha-noi');
    expect($sun['city_name'])->toBe('Hà Nội')
        ->and($sun['sunrise'])->toMatch('/^\d{2}:\d{2}$/')
        ->and($sun['sunset'])->toMatch('/^\d{2}:\d{2}$/')
        ->and($sun['sunrise'] < $sun['solar_noon'])->toBeTrue()
        ->and($sun['solar_noon'] < $sun['sunset'])->toBeTrue();
});

test('computes traditional almanac transparently with 6 hoang dao hours and no fake percentages', function () {
    $engine = new VietnameseCalendarEngine;
    $astronomy = new CalendarAstronomyEngine;
    $almanac = new TraditionalAlmanacEngine;

    $day = $engine->convertSolarToLunar(17, 2, 2026);
    $term = $astronomy->getSolarTermForDate(17, 2, 2026);
    $analysis = $almanac->analyzeDay($day, $term);

    expect($analysis['hours'])->toHaveCount(12)
        ->and($analysis['hoang_dao_hours'])->toHaveCount(6)
        ->and($analysis['day_quality']['type'])->toBeIn(['hoang_dao', 'hac_dao'])
        ->and($analysis['truc']['name'])->not->toBeEmpty()
        ->and($analysis['mansion']['name'])->not->toBeEmpty();

    $eval = $almanac->evaluateDateForActivity($analysis, 'cuoi_hoi');
    expect($eval['status'])->toBeIn(['favorable', 'mixed', 'caution'])
        ->and($eval)->not->toHaveKey('percent')
        ->and(count($eval['favorable_rules']) + count($eval['caution_rules']))->toBeGreaterThan(0);
});

test('calculates lunar anniversary across multiple years respecting short month rules', function () {
    $engine = new VietnameseCalendarEngine;
    $holidays = new VietnameseHolidayEngine($engine);

    $rowsFallback = $holidays->calculateLunarAnniversary(30, 12, 2025, 6, 'last_day_of_month', 'regular_only');
    expect($rowsFallback)->toHaveCount(6);

    $rowsSkip = $holidays->calculateLunarAnniversary(30, 12, 2025, 6, 'skip', 'regular_only');
    expect(count($rowsSkip))->toBeLessThanOrEqual(6);
});
