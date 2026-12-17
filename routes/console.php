<?php

use App\Services\AuditLogger;
use App\Services\Community\AutoPublish\CommunityAutoPublishService;
use App\Services\Community\CommunityStoryService;
use App\Services\Intelligence\DataRetentionService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Tự động kiểm tra và gửi thư thời gian kỷ niệm ngày cưới lúc 08:00 sáng
Schedule::command('mayhen:check-time-capsules')->dailyAt('08:00');

// Đếm Ngày Yêu Online: Đúng 00:00 gửi email chúc mừng sự kiện, cột mốc yêu nhau & sinh nhật từ no-reply@mayhen.vn
Schedule::command('mayhen:send-love-counter-emails --slot=midnight')
    ->dailyAt('00:00')
    ->withoutOverlapping();

// Đếm Ngày Yêu Online: 09:30 sáng gửi thư hỏi thăm dịu dàng ngẫu nhiên (giãn cách tối thiểu 14 ngày, không gửi trùng ngày sự kiện)
Schedule::command('mayhen:send-love-counter-emails --slot=checkin')
    ->dailyAt('09:30')
    ->withoutOverlapping();

// Tự động dọn dẹp dữ liệu AI Memory & Chat Logs quá hạn Retention lúc 03:30 sáng
Schedule::command('mayhen:ai-retention-purge')->dailyAt('03:30');

// Dọn gọn bảng user_activity_logs & cắt gọn tệp admin_audit.jsonl (chống phình DB/ổ đĩa)
Artisan::command('mayhen:prune-activity-logs {--days=14 : Số ngày giữ lại nhật ký hành vi} {--max-rows=10000 : Trần số dòng tối đa giữ lại}', function () {
    $days = max(1, (int) $this->option('days'));
    $maxRows = max(100, (int) $this->option('max-rows'));
    $deleted = app(DataRetentionService::class)->pruneUserActivityLogs($days, $maxRows);
    $trimmed = AuditLogger::pruneFile(2000);
    $this->info("Đã dọn {$deleted} dòng cũ trong user_activity_logs và cắt gọn {$trimmed} dòng cũ trong admin_audit.jsonl.");
})->purpose('Dọn gọn bảng user_activity_logs và xoay vòng tệp admin_audit.jsonl chống phình server');

Schedule::command('mayhen:prune-activity-logs --days=14 --max-rows=10000')
    ->dailyAt('03:15')
    ->withoutOverlapping();

// Dọn gọn bảng user_activity_logs & cắt gọn tệp admin_audit.jsonl (chống phình DB/ổ đĩa)
Artisan::command('mayhen:prune-activity-logs {--days=14 : Số ngày giữ lại nhật ký hành vi} {--max-rows=10000 : Trần số dòng tối đa giữ lại}', function () {
    $days = max(1, (int) $this->option('days'));
    $maxRows = max(100, (int) $this->option('max-rows'));
    $deleted = app(\App\Services\Intelligence\DataRetentionService::class)->pruneUserActivityLogs($days, $maxRows);
    $trimmed = \App\Services\AuditLogger::pruneFile(2000);
    $this->info("Đã dọn {$deleted} dòng cũ trong user_activity_logs và cắt gọn {$trimmed} dòng cũ trong admin_audit.jsonl.");
})->purpose('Dọn gọn bảng user_activity_logs và xoay vòng tệp admin_audit.jsonl chống phình server');

Schedule::command('mayhen:prune-activity-logs --days=14 --max-rows=10000')
    ->dailyAt('03:15')
    ->withoutOverlapping();

// Tự động lưu bản tóm tắt phân tích & dọn sạch dữ liệu/link của 9 công cụ quá hạn 6 tháng lúc 03:45 sáng
Schedule::command('mayhen:prune-expired-tools --months=6')
    ->dailyAt('03:45')
    ->withoutOverlapping();

// Tự động kiểm tra hết hạn gói Pro/Plus (gỡ gói hết hạn về Premium, luôn giữ Pro cho Admin) và đóng đơn pending quá hạn 30 phút
Schedule::command('mayhen:sync-plan-expirations')
    ->everyFiveMinutes()
    ->withoutOverlapping();

// Liên tục kiểm tra DNS tên miền riêng giống Cloudflare: tự động kích hoạt khi trỏ đúng & cảnh báo nếu mất trỏ DNS
Schedule::command('mayhen:verify-custom-domains --limit=50')
    ->everyFiveMinutes()
    ->withoutOverlapping();

// Tự động quét và đưa các thiệp hết hạn (3 tháng / 6 tháng / 1 năm) hoặc khách đã xóa vào hàng đợi xóa media vĩnh viễn & lưu hồ sơ trọn đời cho Admin
Schedule::command('mayhen:purge-expired-invitations --limit=100')
    ->hourly()
    ->withoutOverlapping();

// Chạy nền từng vi-bước AI Learning siêu nhẹ mỗi phút (khóa chống chạy đè tối đa 15 phút để luôn chờ AI chậm trả về xong)
Schedule::command('mayhen:ai-self-train-step')
    ->everyMinute()
    ->withoutOverlapping(15);

// Autonomous Intelligence Engine V4 (khung chu kỳ dài 240s + withoutOverlapping 15 phút để luôn chờ các model AI suy luận lâu trả về trọn vẹn)
Schedule::command('ai:brain:work --once --budget-seconds=240 --max-tasks=2')
    ->everyMinute()
    ->withoutOverlapping(15);

// Tự động xử lý hàng đợi gửi mail trên Hosting (dừng khi hết việc để tiết kiệm RAM & CPU, không bị CloudLinux kill)
Schedule::command('queue:work --stop-when-empty --tries=3 --timeout=25')
    ->everyMinute()
    ->withoutOverlapping();

// Tự động kéo thư đến IMAP cho 3 hộp thư Admin (admin@, support@, no-reply@mayhen.vn) mỗi 5 phút (giữ tối đa 50 thư mới nhất mỗi hộp thư)
Schedule::command('mayhen:sync-admin-mailboxes --limit=50')
    ->everyFiveMinutes()
    ->withoutOverlapping(10);

// Tự động dọn dẹp ảnh chỉ tay quá hạn lưu trữ (quarantine 24h, rejected-safe, accepted) và log kỹ thuật lúc 04:00 sáng
Schedule::command('mayhen:prune-palmistry-data')
    ->dailyAt('04:00')
    ->withoutOverlapping();

// Tự động đồng bộ khung thời gian 72h & lịch trình Wedding Metaverse theo đồng hồ server
Schedule::command('mayhen:sync-metaverse-lifecycle')
    ->everyMinute()
    ->withoutOverlapping();

// Tự động dọn sạch Tin 24h (Stories) đã quá hạn trên Cộng Đồng kèm tệp ảnh đính kèm mỗi giờ
Artisan::command('mayhen:prune-community-stories', function () {
    $count = app(CommunityStoryService::class)->pruneExpiredStories();
    $this->info("Đã dọn sạch {$count} Tin 24h quá hạn trên Cộng Đồng.");
})->purpose('Dọn dẹp các Tin 24h đã hết hạn trên Cộng Đồng Mây Hẹn');

Schedule::command('mayhen:prune-community-stories')
    ->hourly()
    ->withoutOverlapping();

// AI Tự Động Đăng Bài Cộng Đồng (/community) & Reels (/reels) theo khung giờ ngẫu nhiên trong ngày
Artisan::command('mayhen:community-auto-publish {--plan-only : Chỉ tạo lịch khung giờ ngẫu nhiên cho hôm nay} {--channel= : Chạy ngay 1 bài cho kênh community hoặc reels}', function () {
    $service = app(CommunityAutoPublishService::class);

    if ($this->option('plan-only')) {
        $planned = $service->planDailySlots(now(), false);
        $this->info("Đã lập lịch hôm nay: {$planned['community_planned']} bài Cộng đồng, {$planned['reels_planned']} Reels.");

        return;
    }

    $forcedChannel = trim((string) $this->option('channel'));
    if (in_array($forcedChannel, ['community', 'reels'], true)) {
        $res = $service->runNowForChannel($forcedChannel);
        $res['ok'] ? $this->info($res['message']) : $this->error($res['message']);

        return;
    }

    $res = $service->processDueSlot();
    $res['ok'] ? $this->info("[{$res['status']}] {$res['message']}") : $this->error("[{$res['status']}] {$res['message']}");
})->purpose('Tự động tìm nguồn, biên tập bằng AI và đăng bài ngẫu nhiên lên /community và /reels');

Schedule::command('mayhen:community-auto-publish')
    ->everyFiveMinutes()
    ->withoutOverlapping(15);
