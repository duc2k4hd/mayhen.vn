<?php

declare(strict_types=1);

use App\Services\Calendar\CalendarAstronomyEngine;
use App\Services\Calendar\TraditionalAlmanacEngine;
use App\Services\Calendar\VietnameseCalendarEngine;
use App\Services\Marriage\KuaDuNienEngine;
use App\Services\Marriage\MarriageCompatibilityEngine;
use App\Services\Wedding\WeddingBudgetEngine;
use App\Services\Wedding\WeddingChecklistService;
use App\Services\Wedding\WeddingDateEngine;
use App\Services\Wedding\WeddingSeatingAndTimelineEngine;

function makeWeddingDateEngine(): WeddingDateEngine
{
    $cal = new VietnameseCalendarEngine;

    return new WeddingDateEngine(
        $cal,
        new CalendarAstronomyEngine($cal),
        new TraditionalAlmanacEngine,
        new MarriageCompatibilityEngine($cal, new KuaDuNienEngine)
    );
}

test('WeddingDateEngine strictly enforces hard constraints and compares candidate dates', function () {
    $engine = makeWeddingDateEngine();

    $result = $engine->findCandidateDates([
        'year' => 2026,
        'month' => 12,
        'activity' => 'le_thanh_hon',
        'weekends_only' => true,
        'excluded_dates' => ['2026-12-05', '2026-12-06'],
        'groom_year' => 1996,
        'bride_year' => 1998,
        'check_kim_lau' => true,
        'check_dai_loi' => true,
    ]);

    expect($result['recommended'])->not->toBeEmpty();
    foreach ($result['recommended'] as $cand) {
        expect($cand['is_weekend'])->toBeTrue();
        expect($cand['iso_date'])->not->toBeIn(['2026-12-05', '2026-12-06']);
        expect($cand['passes_hard_constraints'])->toBeTrue();
    }

    // Kim Lâu: cô dâu 1998, cưới 2026 -> tuổi mụ = 2026 - 1998 + 1 = 29; 29 % 9 = 2 (không phạm)
    expect($result['couple']['kim_lau']['tuoi_mu'])->toBe(29);
    expect($result['couple']['kim_lau']['is_kim_lau'])->toBeFalse();

    // Cô dâu 1999, cưới 2026 -> tuổi mụ = 28; 28 % 9 = 1 (Kim Lâu Thân)
    $kl = $engine->evaluateKimLau(1999, 2026, true);
    expect($kl['is_kim_lau'])->toBeTrue();
    expect($kl['type'])->toBe('Kim Lâu Thân');

    // Compare 3 dates
    $cmp = $engine->compareCandidateDates(['2026-12-12', '2026-12-13', '2026-12-19'], [
        'activity' => 'le_thanh_hon',
        'groom_year' => 1996,
        'bride_year' => 1998,
    ]);
    expect($cmp['count'])->toBe(3);
});

test('WeddingBudgetEngine uses exact integer VND and never double-counts deposits', function () {
    $budget = new WeddingBudgetEngine;

    $alloc = $budget->suggestAllocation(177_777_777);
    $sum = array_sum(array_column($alloc, 'budgeted_vnd'));
    expect($sum)->toBe(177_777_777);

    // Hợp đồng chốt 100.000.000, đặt cọc 30.000.000 -> Committed PHẢI là 100.000.000, Paid = 30.000.000, Outstanding = 70.000.000
    $summary = $budget->summarize(150_000_000, [
        [
            'category' => 'venue_catering',
            'title' => 'Nhà hàng tiệc cưới',
            'payer_side' => 'couple',
            'status' => 'partially_paid',
            'budgeted_vnd' => 80_000_000,
            'estimated_vnd' => 100_000_000,
            'committed_vnd' => 100_000_000,
            'deposit_vnd' => 30_000_000,
            'paid_vnd' => 30_000_000,
        ],
        [
            'category' => 'photo_video',
            'title' => 'Gói chụp hủy',
            'payer_side' => 'couple',
            'status' => 'cancelled',
            'budgeted_vnd' => 20_000_000,
            'committed_vnd' => 20_000_000,
            'deposit_vnd' => 5_000_000,
            'paid_vnd' => 5_000_000,
            'refunded_vnd' => 5_000_000,
        ],
    ]);

    expect($summary['total_committed_vnd'])->toBe(100_000_000);
    expect($summary['total_paid_vnd'])->toBe(30_000_000);
    expect($summary['total_outstanding_vnd'])->toBe(70_000_000);
    expect($summary['cancelled_count'])->toBe(1);

    $csv = $budget->exportCsv('Đám cưới A & B', $summary['items']);
    expect(str_starts_with($csv, "\xEF\xBB\xBF"))->toBeTrue();
    expect($csv)->toContain('100000000');
    expect($csv)->toContain('70000000');
});

test('WeddingChecklistService scales deadlines without past dates and detects dependency cycles', function () {
    $svc = new WeddingChecklistService;
    $soonDate = now('Asia/Ho_Chi_Minh')->addDays(14)->toDateString();
    $today = now('Asia/Ho_Chi_Minh')->toDateString();

    $tasks = $svc->generateStarterTasks($soonDate, 'nam', 'ngoai_troi');
    expect(count($tasks))->toBeGreaterThanOrEqual(14);
    foreach ($tasks as $t) {
        expect($t['due_date'] >= $today)->toBeTrue();
    }

    // Cycle A -> B -> C -> A
    $cycle = $svc->detectDependencyCycle([
        1 => 2,
        2 => 3,
        3 => 1,
    ]);
    expect($cycle)->not->toBeEmpty();

    expect(fn () => $svc->assertValidDependency(3, 1, [1 => 2, 2 => 3, 3 => null]))
        ->toThrow(InvalidArgumentException::class);
});

test('WeddingSeatingAndTimelineEngine detects layout overlaps, duplicate guests, and timeline conflicts', function () {
    $engine = new WeddingSeatingAndTimelineEngine;

    $fp = $engine->validateFloorPlan([
        'room_width' => 800,
        'room_height' => 500,
        'tables' => [
            ['label' => 'Bàn 1', 'x' => 150, 'y' => 200, 'radius' => 40, 'capacity' => 2, 'guests' => ['Nguyễn Văn A', 'Trần Thị B', 'Lê Văn C']],
            ['label' => 'Bàn 2', 'x' => 170, 'y' => 200, 'radius' => 40, 'capacity' => 10, 'guests' => ['Nguyễn Văn A']],
        ],
    ]);

    expect($fp['valid'])->toBeFalse();
    $types = array_column($fp['issues'], 'type');
    expect($types)->toContain('capacity_exceeded');
    expect($types)->toContain('duplicate_guest');
    expect($types)->toContain('table_overlap');

    $tl = $engine->detectTimelineConflicts([
        ['title' => 'Lễ gia tiên', 'start_time' => '09:00', 'end_time' => '10:00', 'location' => 'Nhà gái', 'assignee' => 'MC Hùng'],
        ['title' => 'Đón khách sảnh', 'start_time' => '09:45', 'end_time' => '10:30', 'location' => 'Nhà hàng', 'assignee' => 'MC Hùng'],
        ['title' => 'Lỗi giờ âm', 'start_time' => '14:00', 'end_time' => '13:30', 'location' => 'Nhà hàng', 'assignee' => 'Ekip'],
    ]);

    expect($tl['valid'])->toBeFalse();
    $tlTypes = array_column($tl['conflicts'], 'type');
    expect($tlTypes)->toContain('assignee_overlap');
    expect($tlTypes)->toContain('negative_duration');
    expect($tlTypes)->toContain('missing_travel_buffer');
});
