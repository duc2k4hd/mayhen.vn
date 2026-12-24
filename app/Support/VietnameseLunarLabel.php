<?php

namespace App\Support;

use App\Services\Calendar\VietnameseCalendarEngine;
use DateTimeInterface;

/**
 * Nhãn ngày âm lịch Việt Nam trên thiệp, suy ra từ đúng ngày dương của sự kiện.
 *
 * Dùng cùng định dạng với bộ chuyển đổi trong Studio
 * (public/assets/client/js/editor/lunar-calendar.js).
 */
class VietnameseLunarLabel
{
    private const STEMS = ['Canh', 'Tân', 'Nhâm', 'Quý', 'Giáp', 'Ất', 'Bính', 'Đinh', 'Mậu', 'Kỷ'];

    private const BRANCHES = ['Thân', 'Dậu', 'Tuất', 'Hợi', 'Tý', 'Sửu', 'Dần', 'Mão', 'Thìn', 'Tỵ', 'Ngọ', 'Mùi'];

    /**
     * @param  DateTimeInterface|string|null  $date  Ngày dương lịch (chuỗi phải ở dạng Y-m-d).
     * @return string Chuỗi rỗng khi ngày thiếu, không hợp lệ hoặc ngoài phạm vi lịch hỗ trợ.
     */
    public static function fromSolarDate(DateTimeInterface|string|null $date, string $prefix = 'Nhằm '): string
    {
        $iso = $date instanceof DateTimeInterface ? $date->format('Y-m-d') : trim((string) $date);

        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $iso, $parts)) {
            return '';
        }

        [$year, $month, $day] = [(int) $parts[1], (int) $parts[2], (int) $parts[3]];

        if (! checkdate($month, $day, $year)
            || $year < VietnameseCalendarEngine::MIN_YEAR
            || $year > VietnameseCalendarEngine::MAX_YEAR) {
            return '';
        }

        $lunar = app(VietnameseCalendarEngine::class)->convertSolarToLunar($day, $month, $year)['lunar'];

        return sprintf(
            '%sngày %02d tháng %02d%s năm %s %s',
            $prefix,
            $lunar['day'],
            $lunar['month'],
            $lunar['is_leap_month'] ? ' nhuận' : '',
            self::STEMS[$lunar['year'] % 10],
            self::BRANCHES[$lunar['year'] % 12],
        );
    }
}
