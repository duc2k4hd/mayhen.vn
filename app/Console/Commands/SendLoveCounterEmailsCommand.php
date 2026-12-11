<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\LoveCounterEmailService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class SendLoveCounterEmailsCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'mayhen:send-love-counter-emails
        {--slot=midnight : Khung giờ chạy: midnight (00:00 sự kiện/cột mốc/sinh nhật), checkin (09:30 hỏi thăm), hoặc all}
        {--date= : Ngày chạy định dạng YYYY-MM-DD (mặc định hôm nay)}
        {--force-checkin : Gửi ngay cho toàn bộ cặp đôi đủ điều kiện giãn cách 14 ngày}';

    /**
     * @var string
     */
    protected $description = 'Gửi email thông báo quan trọng từ no-reply@mayhen.vn cho các cặp đôi Đếm Ngày Yêu (00:00 sự kiện/cột mốc/sinh nhật & 09:30 hỏi thăm dịu dàng)';

    public function handle(LoveCounterEmailService $emailService): int
    {
        $slot = strtolower(trim((string) $this->option('slot')));
        $rawDate = trim((string) $this->option('date'));
        $targetDate = $rawDate !== '' ? CarbonImmutable::parse($rawDate) : CarbonImmutable::today();

        if (! in_array($slot, ['midnight', 'checkin', 'all'], true)) {
            $this->error('Giá trị --slot không hợp lệ. Chỉ chấp nhận: midnight, checkin hoặc all.');

            return self::FAILURE;
        }

        if ($slot === 'midnight' || $slot === 'all') {
            $stats = $emailService->dispatchMidnightNotifications($targetDate);
            $this->info(sprintf(
                '[00:00 %s] Đã quét %d cặp đôi — Sự kiện: %d, Cột mốc: %d, Sinh nhật: %d email.',
                $targetDate->format('d.m.Y'),
                $stats['couples_scanned'],
                $stats['events_sent'],
                $stats['milestones_sent'],
                $stats['birthdays_sent']
            ));
        }

        if ($slot === 'checkin' || $slot === 'all') {
            $stats = $emailService->dispatchWarmCheckinNotifications($targetDate, (bool) $this->option('force-checkin'));
            $this->info(sprintf(
                '[09:30 %s] Đã quét %d cặp đôi — Thư hỏi thăm dịu dàng: %d email.',
                $targetDate->format('d.m.Y'),
                $stats['couples_scanned'],
                $stats['checkins_sent']
            ));
        }

        return self::SUCCESS;
    }
}
