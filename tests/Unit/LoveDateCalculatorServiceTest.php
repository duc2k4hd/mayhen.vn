<?php

use App\Services\LoveDateCalculatorService;

test('tinh ngay bat dau bang ngay hien tai theo ngay 0 va ngay 1', function () {
    $calc = new LoveDateCalculatorService;

    $zero = $calc->calculate('2026-12-14', '2026-12-14', false);
    expect($zero['calendar_days_elapsed'])->toBe(0)
        ->and($zero['inclusive_day_number'])->toBe(1)
        ->and($zero['display_days'])->toBe(0)
        ->and($zero['years'])->toBe(0)
        ->and($zero['months'])->toBe(0)
        ->and($zero['days'])->toBe(0)
        ->and($zero['total_weeks'])->toBe(0);

    $one = $calc->calculate('2026-12-14', '2026-12-14', true);
    expect($one['display_days'])->toBe(1)
        ->and($one['calendar_days_elapsed'])->toBe(0);
});

test('tinh ngay bat dau truoc ngay hien tai 1 ngay va qua giao thua', function () {
    $calc = new LoveDateCalculatorService;

    $res = $calc->calculate('2025-12-31', '2026-01-01', false);
    expect($res['calendar_days_elapsed'])->toBe(1)
        ->and($res['inclusive_day_number'])->toBe(2)
        ->and($res['years'])->toBe(0)
        ->and($res['months'])->toBe(0)
        ->and($res['days'])->toBe(1);
});

test('chan ngay tuong lai va ngay khong hop le nhu 29/02 nam khong nhuan', function () {
    $calc = new LoveDateCalculatorService;

    expect(fn () => $calc->calculate('2026-12-15', '2026-12-14'))
        ->toThrow(InvalidArgumentException::class, 'FUTURE_START_DATE');

    expect(fn () => $calc->calculate('2025-02-29', '2026-12-14'))
        ->toThrow(InvalidArgumentException::class, 'INVALID_START_DATE');

    expect(fn () => $calc->calculate('2025-04-31', '2026-12-14'))
        ->toThrow(InvalidArgumentException::class, 'INVALID_START_DATE');
});

test('kiem chung vi du co dinh nam nhuan 14/02/2024 den 14/02/2025 bang 366 ngay va moc 100 ngay', function () {
    $calc = new LoveDateCalculatorService;

    // 14/02/2024 -> 14/02/2025 đi qua 29/02/2024 nên 1 năm lịch = 366 ngày (khác 365 ngày!)
    $leapYear = $calc->calculate('2024-02-14', '2025-02-14', false);
    expect($leapYear['calendar_days_elapsed'])->toBe(366)
        ->and($leapYear['years'])->toBe(1)
        ->and($leapYear['months'])->toBe(0)
        ->and($leapYear['days'])->toBe(0);

    $byKeyZero = collect($leapYear['milestones'])->keyBy('key');
    expect($byKeyZero['d100']['target_date'])->toBe('2024-05-24')
        ->and($byKeyZero['d365']['target_date'])->toBe('2025-02-13')
        ->and($byKeyZero['y1']['target_date'])->toBe('2025-02-14')
        ->and($byKeyZero['y1']['status'])->toBe('today')
        ->and($byKeyZero['d365']['status'])->toBe('reached');

    // Quy ước Ngày 1: mốc 100 ngày rơi vào 23/05/2024
    $dayOne = $calc->calculate('2024-02-14', '2025-02-14', true);
    $byKeyOne = collect($dayOne['milestones'])->keyBy('key');
    expect($byKeyOne['d100']['target_date'])->toBe('2024-05-23');
});

test('quy uoc nhat quan ngay 29/02 trong nam khong nhuan la 28/02 va nam nhuan giu 29/02', function () {
    $calc = new LoveDateCalculatorService;

    $res = $calc->calculate('2024-02-29', '2026-03-01', false);
    $byKey = collect($res['milestones'])->keyBy('key');

    expect($byKey['y1']['target_date'])->toBe('2025-02-28')
        ->and($byKey['y2']['target_date'])->toBe('2026-02-28')
        ->and($byKey['y3']['target_date'])->toBe('2027-02-28')
        ->and($byKey['y5']['target_date'])->toBe('2029-02-28');

    // 4 năm sau (2028 là năm nhuận) giữ đúng 29/02/2028
    $fourYears = $calc->addCalendarYears($calc->parseStrictIsoDate('2024-02-29'), 4);
    expect($fourYears->format('Y-m-d'))->toBe('2028-02-29');
});

test('tinh chinh xac cuoi thang 28/29/30/31 ngay va moc 1000 ngay', function () {
    $calc = new LoveDateCalculatorService;

    // 31/01/2025 -> 01/03/2025 = 29 ngày (tháng 2 có 28 ngày)
    $endMonth = $calc->calculate('2025-01-31', '2025-03-01', false);
    expect($endMonth['calendar_days_elapsed'])->toBe(29);

    // Mốc 1.000 ngày từ 2023-02-14 (Ngày 0) = 2025-11-10
    $k1000 = $calc->calculate('2023-02-14', '2025-11-10', false);
    $byKey = collect($k1000['milestones'])->keyBy('key');
    expect($k1000['calendar_days_elapsed'])->toBe(1000)
        ->and($byKey['d1000']['target_date'])->toBe('2025-11-10')
        ->and($byKey['d1000']['status'])->toBe('today');
});
