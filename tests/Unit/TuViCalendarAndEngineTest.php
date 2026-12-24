<?php

use App\Services\TuVi\TuViCalculationEngine;
use App\Services\TuVi\TuViSafetyGuardService;
use App\Services\TuVi\VietnameseCalendarService;
use Tests\TestCase;

uses(TestCase::class);

it('normalizes solar dates around Tet Nguyen Dan accurately', function (): void {
    $calendar = new VietnameseCalendarService;

    // 2024-02-09 là 30 Tết năm Quý Mão (2023)
    $beforeTet = $calendar->normalizeBirthData([
        'calendar_type' => 'solar',
        'birth_year' => 2024,
        'birth_month' => 2,
        'birth_day' => 9,
        'birth_time_mode' => 'exact_time',
        'birth_hour' => 10,
        'birth_minute' => 0,
    ]);

    // 2024-02-10 là Mùng 1 Tết năm Giáp Thìn (2024)
    $onTet = $calendar->normalizeBirthData([
        'calendar_type' => 'solar',
        'birth_year' => 2024,
        'birth_month' => 2,
        'birth_day' => 10,
        'birth_time_mode' => 'exact_time',
        'birth_hour' => 10,
        'birth_minute' => 0,
    ]);

    // 2024-02-11 là Mùng 2 Tết năm Giáp Thìn (2024)
    $afterTet = $calendar->normalizeBirthData([
        'calendar_type' => 'solar',
        'birth_year' => 2024,
        'birth_month' => 2,
        'birth_day' => 11,
        'birth_time_mode' => 'exact_time',
        'birth_hour' => 10,
        'birth_minute' => 0,
    ]);

    expect($beforeTet['lunar']['year'])->toBe(2023)
        ->and($beforeTet['pillars']['year']['label'])->toBe('Quý Mão')
        ->and($onTet['lunar']['year'])->toBe(2024)
        ->and($onTet['lunar']['month'])->toBe(1)
        ->and($onTet['lunar']['day'])->toBe(1)
        ->and($onTet['pillars']['year']['label'])->toBe('Giáp Thìn')
        ->and($afterTet['lunar']['day'])->toBe(2);
});

it('handles leap solar day, late Rat hour boundaries, foreign timezone, and rejects invalid dates', function (): void {
    $calendar = new VietnameseCalendarService;

    // Năm nhuận Dương lịch 29/02/2024
    $leapSolar = $calendar->normalizeBirthData([
        'calendar_type' => 'solar',
        'birth_year' => 2024,
        'birth_month' => 2,
        'birth_day' => 29,
        'birth_time_mode' => 'exact_time',
        'birth_hour' => 8,
        'birth_minute' => 0,
    ]);
    expect($leapSolar['solar']['day'])->toBe(29);

    // Giờ Hợi 22:59 vs Giờ Tý muộn 23:00 (next_lunar_day vs keep_day) vs Giờ Tý sớm 00:30 vs Giờ Sửu 01:00
    $h2259 = $calendar->normalizeBirthData([
        'calendar_type' => 'solar', 'birth_year' => 2024, 'birth_month' => 5, 'birth_day' => 10,
        'birth_time_mode' => 'exact_time', 'birth_hour' => 22, 'birth_minute' => 59,
    ]);
    $h2300Next = $calendar->normalizeBirthData([
        'calendar_type' => 'solar', 'birth_year' => 2024, 'birth_month' => 5, 'birth_day' => 10,
        'birth_time_mode' => 'exact_time', 'birth_hour' => 23, 'birth_minute' => 0, 'late_rat_rule' => 'next_lunar_day',
    ]);
    $h2359Keep = $calendar->normalizeBirthData([
        'calendar_type' => 'solar', 'birth_year' => 2024, 'birth_month' => 5, 'birth_day' => 10,
        'birth_time_mode' => 'exact_time', 'birth_hour' => 23, 'birth_minute' => 59, 'late_rat_rule' => 'keep_day',
    ]);
    $h0059 = $calendar->normalizeBirthData([
        'calendar_type' => 'solar', 'birth_year' => 2024, 'birth_month' => 5, 'birth_day' => 11,
        'birth_time_mode' => 'exact_time', 'birth_hour' => 0, 'birth_minute' => 59,
    ]);
    $h0100 = $calendar->normalizeBirthData([
        'calendar_type' => 'solar', 'birth_year' => 2024, 'birth_month' => 5, 'birth_day' => 11,
        'birth_time_mode' => 'exact_time', 'birth_hour' => 1, 'birth_minute' => 0,
    ]);

    expect($h2259['pillars']['hour']['branch_index'])->toBe(11) // Hợi
        ->and($h2300Next['pillars']['hour']['branch_index'])->toBe(0) // Tý
        ->and($h2300Next['lunar']['day'])->toBe($h0059['lunar']['day'])
        ->and($h2359Keep['pillars']['hour']['branch_index'])->toBe(0) // Tý
        ->and($h2359Keep['lunar']['day'])->toBe($h2259['lunar']['day'])
        ->and($h0059['pillars']['hour']['branch_index'])->toBe(0) // Tý
        ->and($h0100['pillars']['hour']['branch_index'])->toBe(1); // Sửu

    // Múi giờ nước ngoài
    $foreignTz = $calendar->normalizeBirthData([
        'calendar_type' => 'solar', 'birth_year' => 1995, 'birth_month' => 8, 'birth_day' => 15,
        'birth_time_mode' => 'exact_time', 'birth_hour' => 6, 'birth_minute' => 0,
        'birth_timezone' => 'America/Los_Angeles',
    ]);
    expect($foreignTz['timezone'])->toBe('America/Los_Angeles');

    // Ngày không tồn tại & năm ngoài phạm vi phải ném InvalidArgumentException
    expect(fn () => $calendar->normalizeBirthData([
        'calendar_type' => 'solar', 'birth_year' => 2024, 'birth_month' => 2, 'birth_day' => 30,
        'birth_time_mode' => 'exact_time', 'birth_hour' => 8, 'birth_minute' => 0,
    ]))->toThrow(InvalidArgumentException::class);

    expect(fn () => $calendar->normalizeBirthData([
        'calendar_type' => 'solar', 'birth_year' => 1899, 'birth_month' => 5, 'birth_day' => 10,
        'birth_time_mode' => 'exact_time', 'birth_hour' => 8, 'birth_minute' => 0,
    ]))->toThrow(InvalidArgumentException::class);
});

it('handles lunar leap month split_15 vs keep_month rules transparently', function (): void {
    $calendar = new VietnameseCalendarService;

    // Năm 2023 có tháng 2 nhuận Âm lịch
    $day15 = $calendar->normalizeBirthData([
        'calendar_type' => 'lunar', 'birth_year' => 2023, 'birth_month' => 2, 'birth_day' => 15,
        'is_leap_month' => true, 'leap_month_rule' => 'split_15',
        'birth_time_mode' => 'earthly_branch', 'birth_branch_index' => 3,
    ]);
    $day16Split = $calendar->normalizeBirthData([
        'calendar_type' => 'lunar', 'birth_year' => 2023, 'birth_month' => 2, 'birth_day' => 16,
        'is_leap_month' => true, 'leap_month_rule' => 'split_15',
        'birth_time_mode' => 'earthly_branch', 'birth_branch_index' => 3,
    ]);
    $day16Keep = $calendar->normalizeBirthData([
        'calendar_type' => 'lunar', 'birth_year' => 2023, 'birth_month' => 2, 'birth_day' => 16,
        'is_leap_month' => true, 'leap_month_rule' => 'keep_month',
        'birth_time_mode' => 'earthly_branch', 'birth_branch_index' => 3,
    ]);

    expect($day15['lunar']['effective_month'])->toBe(2)
        ->and($day16Split['lunar']['effective_month'])->toBe(3)
        ->and($day16Keep['lunar']['effective_month'])->toBe(2);
});

it('generates deterministic 12-palace chart with all 14 unique major stars and never fabricates hour when unknown', function (): void {
    $engine = new TuViCalculationEngine;

    $input = [
        'nickname' => 'Test Fixture',
        'gender_yin_yang' => 'female',
        'calendar_type' => 'solar',
        'birth_year' => 1995,
        'birth_month' => 8,
        'birth_day' => 15,
        'birth_time_mode' => 'earthly_branch',
        'birth_branch_index' => 3,
        'birth_timezone' => 'Asia/Ho_Chi_Minh',
        'viewed_year' => 2026,
    ];

    $chartA = $engine->generateChart($input);
    $chartB = $engine->generateChart($input);

    // Tất định 100% giữa hai lần gọi
    expect($chartA)->toBe($chartB)
        ->and($chartA['status'])->toBe('complete')
        ->and($chartA['rule_version'])->toBe(TuViCalculationEngine::RULE_VERSION)
        ->and($chartA['palaces_by_branch'])->toHaveCount(12);

    $majorStarCodes = [];
    $menhCount = 0;
    $thanCount = 0;

    foreach ($chartA['palaces_by_branch'] as $palace) {
        if (! empty($palace['is_menh'])) {
            $menhCount++;
        }
        if (! empty($palace['is_than'])) {
            $thanCount++;
        }
        foreach (($palace['major_stars'] ?? []) as $star) {
            $majorStarCodes[] = $star['code'];
        }
    }

    expect($menhCount)->toBe(1)
        ->and($thanCount)->toBe(1)
        ->and($majorStarCodes)->toHaveCount(14)
        ->and(array_unique($majorStarCodes))->toHaveCount(14)
        ->and($chartA['summary']['tu_hoa'])->toHaveKeys(['loc', 'quyen', 'khoa', 'ky'])
        ->and($chartA['summary']['cuc']['number'])->toBeIn([2, 3, 4, 5, 6]);

    // Chế độ không biết giờ sinh tuyệt đối không gán giờ giả 12:00
    $unknownChart = $engine->generateChart([
        'gender_yin_yang' => 'male',
        'calendar_type' => 'solar',
        'birth_year' => 1992,
        'birth_month' => 4,
        'birth_day' => 20,
        'birth_time_mode' => 'unknown',
        'viewed_year' => 2026,
    ]);

    expect($unknownChart['status'])->toBe('partial_no_birth_hour')
        ->and($unknownChart['palaces_by_branch'] ?? [])->toBeEmpty()
        ->and($unknownChart['birth']['pillars']['hour'])->toBeNull();
});

it('blocks superstitious fear-mongering and fake percentage claims in AI safety guard', function (): void {
    $guard = new TuViSafetyGuardService;

    $bad1 = $guard->validateAiOutput(['core_message' => 'Bạn cần cúng sao giải hạn ngay để tránh tai nạn.']);
    $bad2 = $guard->validateAiOutput(['core_message' => 'Cặp đôi có độ chính xác 95% và hợp tuổi 88%.']);
    $good = $guard->validateAiOutput(['core_message' => 'Cung Mệnh có Thái Dương tại Mão gợi mở tinh thần nhiệt huyết và cống hiến.']);

    expect($bad1['valid'])->toBeFalse()
        ->and($bad2['valid'])->toBeFalse()
        ->and($good['valid'])->toBeTrue();
});
