<?php

declare(strict_types=1);

namespace App\Services;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Thuật toán tính ngày yêu & cột mốc kỷ niệm chuẩn lịch Gregorian (múi giờ Asia/Ho_Chi_Minh).
 * Tách biệt rõ:
 * - Calendar date difference (Ngày 0: số ngày lịch đã trôi qua)
 * - Inclusive day counting (Ngày 1: ngày thứ bao nhiêu đang yêu)
 * - Calendar anniversary (Mốc theo năm lịch: giữ nguyên ngày/tháng; riêng 29/02 quy về 28/02 ở năm không nhuận)
 * - Fixed-day milestone (Mốc theo số ngày cố định: 30, 50, 100, ..., 2.000 ngày)
 */
class LoveDateCalculatorService
{
    public const DEFAULT_TIMEZONE = 'Asia/Ho_Chi_Minh';

    /**
     * Danh sách 16 cột mốc tham khảo chuẩn (11 mốc theo số ngày cố định + 5 mốc theo năm lịch).
     *
     * @var list<array{key: string, type: string, value: int, label: string, meaning: string}>
     */
    public const MILESTONES = [
        ['key' => 'd30', 'type' => 'fixed_days', 'value' => 30, 'label' => '30 ngày', 'meaning' => 'Trọn tháng đầu tiên bên nhau'],
        ['key' => 'd50', 'type' => 'fixed_days', 'value' => 50, 'label' => '50 ngày', 'meaning' => 'Nửa chặng đường đến 100 ngày'],
        ['key' => 'd100', 'type' => 'fixed_days', 'value' => 100, 'label' => '100 ngày', 'meaning' => 'Cột mốc trăm ngày đầu ngọt ngào'],
        ['key' => 'd200', 'type' => 'fixed_days', 'value' => 200, 'label' => '200 ngày', 'meaning' => 'Hơn nửa năm thấu hiểu nhau'],
        ['key' => 'd300', 'type' => 'fixed_days', 'value' => 300, 'label' => '300 ngày', 'meaning' => 'Tiến gần kỷ niệm năm đầu tiên'],
        ['key' => 'd365', 'type' => 'fixed_days', 'value' => 365, 'label' => '365 ngày', 'meaning' => 'Đủ 365 ngày (khác 1 năm lịch nếu qua ngày 29/02)'],
        ['key' => 'y1', 'type' => 'calendar_years', 'value' => 1, 'label' => '1 năm', 'meaning' => 'Tròn 1 năm theo lịch Gregorian'],
        ['key' => 'd500', 'type' => 'fixed_days', 'value' => 500, 'label' => '500 ngày', 'meaning' => 'Nửa chặng đường nghìn ngày'],
        ['key' => 'y2', 'type' => 'calendar_years', 'value' => 2, 'label' => '2 năm', 'meaning' => 'Hai năm đồng hành bền chặt'],
        ['key' => 'd777', 'type' => 'fixed_days', 'value' => 777, 'label' => '777 ngày', 'meaning' => 'Con số may mắn của cặp đôi'],
        ['key' => 'd1000', 'type' => 'fixed_days', 'value' => 1000, 'label' => '1.000 ngày', 'meaning' => 'Cột mốc nghìn ngày đáng nhớ'],
        ['key' => 'y3', 'type' => 'calendar_years', 'value' => 3, 'label' => '3 năm', 'meaning' => 'Ba năm trưởng thành cùng nhau'],
        ['key' => 'd1500', 'type' => 'fixed_days', 'value' => 1500, 'label' => '1.500 ngày', 'meaning' => 'Hơn bốn năm gắn bó sâu sắc'],
        ['key' => 'y5', 'type' => 'calendar_years', 'value' => 5, 'label' => '5 năm', 'meaning' => 'Nửa thập kỷ yêu thương'],
        ['key' => 'd2000', 'type' => 'fixed_days', 'value' => 2000, 'label' => '2.000 ngày', 'meaning' => 'Hai nghìn ngày kỷ niệm'],
        ['key' => 'y10', 'type' => 'calendar_years', 'value' => 10, 'label' => '10 năm', 'meaning' => 'Một thập kỷ đồng hành'],
    ];

    /**
     * Phân tích nghiêm ngặt chuỗi ngày YYYY-MM-DD (không cho phép ngày ảo như 2025-02-29 hay 2025-04-31).
     */
    public function parseStrictIsoDate(string $isoDate, string $timezone = self::DEFAULT_TIMEZONE): ?CarbonImmutable
    {
        $trimmed = trim($isoDate);
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $trimmed, $m)) {
            return null;
        }

        $year = (int) $m[1];
        $month = (int) $m[2];
        $day = (int) $m[3];

        if ($year < 1900 || $year > 2100 || ! checkdate($month, $day, $year)) {
            return null;
        }

        return CarbonImmutable::create($year, $month, $day, 0, 0, 0, $timezone);
    }

    /**
     * Tính ngày kỷ niệm theo năm lịch (quy ước nhất quán: 29/02 trong năm không nhuận sẽ rơi vào 28/02).
     */
    public function addCalendarYears(CarbonImmutable $startDate, int $years): CarbonImmutable
    {
        $targetYear = $startDate->year + $years;
        $month = $startDate->month;
        $day = $startDate->day;

        if ($month === 2 && $day === 29 && ! checkdate(2, 29, $targetYear)) {
            $day = 28;
        }

        return CarbonImmutable::create($targetYear, $month, $day, 0, 0, 0, $startDate->timezone);
    }

    /**
     * Tính toán toàn bộ chỉ số ngày yêu và 16 cột mốc kỷ niệm.
     *
     * @return array{
     *   start_date: string,
     *   reference_date: string,
     *   timezone: string,
     *   inclusive_day_one: bool,
     *   calendar_days_elapsed: int,
     *   inclusive_day_number: int,
     *   display_days: int,
     *   total_weeks: int,
     *   remaining_week_days: int,
     *   years: int,
     *   months: int,
     *   days: int,
     *   next_milestone: array<string, mixed>,
     *   milestones: list<array<string, mixed>>
     * }
     */
    public function calculate(
        string $startDateIso,
        ?string $referenceDateIso = null,
        bool $inclusiveDayOne = false,
        string $timezone = self::DEFAULT_TIMEZONE
    ): array {
        $start = $this->parseStrictIsoDate($startDateIso, $timezone);
        if ($start === null) {
            throw new InvalidArgumentException('INVALID_START_DATE');
        }

        $reference = $referenceDateIso !== null
            ? $this->parseStrictIsoDate($referenceDateIso, $timezone)
            : CarbonImmutable::now($timezone)->startOfDay();

        if ($reference === null) {
            throw new InvalidArgumentException('INVALID_REFERENCE_DATE');
        }

        if ($start->greaterThan($reference)) {
            throw new InvalidArgumentException('FUTURE_START_DATE');
        }

        // Phép hiệu ngày lịch chính xác (không chia milliseconds thô để tránh lỗi DST)
        $elapsedDays = (int) $start->diffInDays($reference);
        $inclusiveDayNumber = $elapsedDays + 1;
        $displayDays = $inclusiveDayOne ? $inclusiveDayNumber : $elapsedDays;

        $totalWeeks = intdiv($elapsedDays, 7);
        $remainingWeekDays = $elapsedDays % 7;

        $diff = $start->diff($reference);
        $years = (int) $diff->y;
        $months = (int) $diff->m;
        $days = (int) $diff->d;

        $milestones = [];
        foreach (self::MILESTONES as $item) {
            if ($item['type'] === 'fixed_days') {
                // Nếu tính Ngày 1 (inclusive): ngày đạt mốc N là start + (N - 1) ngày; nếu Ngày 0: start + N ngày
                $offsetDays = $inclusiveDayOne ? max(0, $item['value'] - 1) : $item['value'];
                $targetDate = $start->addDays($offsetDays);
            } else {
                $targetDate = $this->addCalendarYears($start, $item['value']);
            }

            $daysDiff = (int) $reference->diffInDays($targetDate, false);
            $status = $daysDiff < 0 ? 'reached' : ($daysDiff === 0 ? 'today' : 'upcoming');

            $milestones[] = [
                'key' => $item['key'],
                'type' => $item['type'],
                'value' => $item['value'],
                'label' => $item['label'],
                'meaning' => $item['meaning'],
                'target_date' => $targetDate->format('Y-m-d'),
                'target_date_vn' => $targetDate->format('d/m/Y'),
                'days_from_reference' => $daysDiff,
                'status' => $status,
            ];
        }

        // Tìm mốc sắp tới gần nhất (ưu tiên mốc hôm nay hoặc ngày còn lại nhỏ nhất > 0)
        $upcoming = array_values(array_filter(
            $milestones,
            static fn (array $m): bool => $m['days_from_reference'] >= 0
        ));

        usort($upcoming, static fn (array $a, array $b): int => $a['days_from_reference'] <=> $b['days_from_reference']);

        if (! empty($upcoming)) {
            $nextMilestone = $upcoming[0];
        } else {
            $nextRound = (int) (floor($displayDays / 500) + 1) * 500;
            $offset = $inclusiveDayOne ? max(0, $nextRound - 1) : $nextRound;
            $targetDate = $start->addDays($offset);
            $daysDiff = (int) $reference->diffInDays($targetDate, false);

            $nextMilestone = [
                'key' => 'd'.$nextRound,
                'type' => 'fixed_days',
                'value' => $nextRound,
                'label' => number_format($nextRound, 0, ',', '.').' ngày',
                'meaning' => 'Cột mốc tròn ngày tiếp theo',
                'target_date' => $targetDate->format('Y-m-d'),
                'target_date_vn' => $targetDate->format('d/m/Y'),
                'days_from_reference' => max(0, $daysDiff),
                'status' => $daysDiff === 0 ? 'today' : 'upcoming',
            ];
        }

        return [
            'start_date' => $start->format('Y-m-d'),
            'reference_date' => $reference->format('Y-m-d'),
            'timezone' => $timezone,
            'inclusive_day_one' => $inclusiveDayOne,
            'calendar_days_elapsed' => $elapsedDays,
            'inclusive_day_number' => $inclusiveDayNumber,
            'display_days' => $displayDays,
            'total_weeks' => $totalWeeks,
            'remaining_week_days' => $remainingWeekDays,
            'years' => $years,
            'months' => $months,
            'days' => $days,
            'next_milestone' => $nextMilestone,
            'milestones' => $milestones,
        ];
    }
}
