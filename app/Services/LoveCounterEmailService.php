<?php

declare(strict_types=1);

namespace App\Services;

use App\Mail\LoveCounterNotificationMail;
use App\Models\LoveCouple;
use App\Models\LoveEmailDispatch;
use App\Models\LoveEvent;
use App\Models\LoveWish;
use App\Models\PlatformSetting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class LoveCounterEmailService
{
    private const DIRECT_NOTE_COOLDOWN_MINUTES = 10;

    private const WISH_COMPLETED_COOLDOWN_MINUTES = 15;

    private const WARM_CHECKIN_MIN_DAYS = 14;

    private const WARM_CHECKIN_MAX_DAYS = 21;

    /**
     * Lấy cấu hình nhận email thông báo của cặp đôi (mặc định bật có chọn lọc, chống spam).
     *
     * @return array{enabled: bool, direct_messages: bool, events_and_milestones: bool, warm_checkins: bool}
     */
    public function getEmailPreferences(LoveCouple $couple): array
    {
        $settings = is_array($couple->settings_json) ? $couple->settings_json : [];
        $prefs = is_array($settings['email_notifications'] ?? null) ? $settings['email_notifications'] : [];

        return [
            'enabled' => array_key_exists('enabled', $prefs) ? (bool) $prefs['enabled'] : true,
            'direct_messages' => array_key_exists('direct_messages', $prefs) ? (bool) $prefs['direct_messages'] : true,
            'events_and_milestones' => array_key_exists('events_and_milestones', $prefs) ? (bool) $prefs['events_and_milestones'] : true,
            'warm_checkins' => array_key_exists('warm_checkins', $prefs) ? (bool) $prefs['warm_checkins'] : true,
        ];
    }

    /**
     * Gửi email tức thì cho nửa kia khi có lời nhắn yêu thương mới (có cooldown chống spam 10 phút).
     */
    public function sendDirectLoveNoteEmail(LoveCouple $couple, User $sender, string $message, string $author): bool
    {
        $prefs = $this->getEmailPreferences($couple);
        if (! $prefs['enabled'] || ! $prefs['direct_messages'] || ! $couple->isPaired()) {
            return false;
        }

        $slot = $couple->slotForUser($sender);
        $recipientEmail = $slot === 2 ? $this->cleanEmail($couple->partner_one_email) : $this->cleanEmail($couple->partner_two_email);
        $recipientName = $slot === 2 ? $couple->partner_one_name : $couple->partner_two_name;
        $senderName = $slot === 2 ? $couple->partner_two_name : $couple->partner_one_name;

        if ($recipientEmail === null) {
            return false;
        }

        if ($this->hasRecentCategoryDispatch($couple->id, LoveEmailDispatch::CATEGORY_LOVE_NOTE, $recipientEmail, self::DIRECT_NOTE_COOLDOWN_MINUTES)) {
            return false;
        }

        $workspaceUrl = route('love_counter.workspace');
        $dispatchKey = sprintf('love_note:%s:%s', now()->format('YmdHi'), $recipientEmail);

        return $this->deliverOnce($couple, LoveEmailDispatch::CATEGORY_LOVE_NOTE, $dispatchKey, $recipientEmail, [
            'subject' => "{$senderName} vừa gửi cho bạn một lời nhắn yêu thương",
            'eyebrow' => 'Lời nhắn cho bạn',
            'headline' => "{$senderName} vừa để lại đôi lời cho bạn",
            'greeting' => "Chào {$recipientName},",
            'body_lines' => [
                "Trên trang Đếm Ngày Yêu của hai bạn vừa có một lời nhắn mới từ {$senderName}.",
            ],
            'highlight_label' => 'Nội dung lời nhắn',
            'highlight_value' => "“{$message}”",
            'highlight_note' => $author !== '' ? "— {$author}" : null,
            'cta_label' => 'Mở hộp thư & nhắn lại',
            'cta_url' => $workspaceUrl,
        ]);
    }

    /**
     * Gửi email báo tin ngay khi người thương đồng ý kết nối 2 email.
     */
    public function sendCouplePairedEmail(LoveCouple $couple): bool
    {
        $prefs = $this->getEmailPreferences($couple);
        if (! $prefs['enabled'] || ! $couple->isPaired()) {
            return false;
        }

        $ownerEmail = $this->cleanEmail($couple->partner_one_email);
        if ($ownerEmail === null) {
            return false;
        }

        $partnerTwoName = $couple->partner_two_name ?: 'Người thương';
        $dispatchKey = sprintf('couple_paired:%d:%s', $couple->id, $this->cleanEmail($couple->partner_two_email) ?? 'partner');

        return $this->deliverOnce($couple, LoveEmailDispatch::CATEGORY_COUPLE_PAIRED, $dispatchKey, $ownerEmail, [
            'subject' => "{$partnerTwoName} đã đồng ý kết nối Đếm Ngày Yêu cùng bạn",
            'eyebrow' => 'Kết nối thành công',
            'headline' => 'Hai bạn đã chính thức dùng chung trang Đếm Ngày Yêu',
            'greeting' => "Chào {$couple->partner_one_name},",
            'body_lines' => [
                "{$partnerTwoName} vừa xác nhận lời mời kết nối. Từ bây giờ, mọi kỷ niệm, sự kiện đếm ngược, sổ ước nguyện và lời nhắn của hai bạn đều tự động đồng bộ riêng tư giữa hai tài khoản.",
            ],
            'highlight_label' => 'Cặp đôi đã gắn kết',
            'highlight_value' => "{$couple->partner_one_name} ♥ {$partnerTwoName}",
            'highlight_note' => $couple->start_date ? 'Bắt đầu hành trình từ ngày '.$couple->start_date->format('d.m.Y') : null,
            'cta_label' => 'Vào trang Đếm Ngày Yêu',
            'cta_url' => route('love_counter.workspace'),
        ]);
    }

    /**
     * Gửi email chúc mừng nhỏ cho nửa kia khi hoàn thành 1 điều ước chung (cooldown 15 phút chống spam).
     */
    public function sendWishCompletedEmail(LoveCouple $couple, User $actor, LoveWish $wish): bool
    {
        $prefs = $this->getEmailPreferences($couple);
        if (! $prefs['enabled'] || ! $prefs['direct_messages'] || ! $couple->isPaired()) {
            return false;
        }

        $slot = $couple->slotForUser($actor);
        $recipientEmail = $slot === 2 ? $this->cleanEmail($couple->partner_one_email) : $this->cleanEmail($couple->partner_two_email);
        $recipientName = $slot === 2 ? $couple->partner_one_name : $couple->partner_two_name;
        $actorName = $slot === 2 ? $couple->partner_two_name : $couple->partner_one_name;

        if ($recipientEmail === null) {
            return false;
        }

        if ($this->hasRecentCategoryDispatch($couple->id, LoveEmailDispatch::CATEGORY_WISH_COMPLETED, $recipientEmail, self::WISH_COMPLETED_COOLDOWN_MINUTES)) {
            return false;
        }

        $dispatchKey = sprintf('wish_completed:%d:%s', $wish->id, $recipientEmail);

        return $this->deliverOnce($couple, LoveEmailDispatch::CATEGORY_WISH_COMPLETED, $dispatchKey, $recipientEmail, [
            'subject' => "Hai bạn vừa hoàn thành một điều ước: {$wish->title}",
            'eyebrow' => 'Sổ ước nguyện',
            'headline' => 'Thêm một điều ước của hai bạn đã thành hiện thực',
            'greeting' => "Chào {$recipientName},",
            'body_lines' => [
                "{$actorName} vừa đánh dấu hoàn thành một mục trong Sổ ước nguyện chung của hai bạn. Đừng quên gắn thêm một bức ảnh kỷ niệm cho khoảnh khắc này nhé!",
            ],
            'highlight_label' => 'Điều ước vừa hoàn thành',
            'highlight_value' => $wish->title,
            'highlight_note' => 'Hoàn thành ngày '.now()->format('d.m.Y'),
            'cta_label' => 'Xem Sổ ước nguyện',
            'cta_url' => route('love_counter.workspace'),
        ]);
    }

    /**
     * Chạy lúc 00:00 mỗi ngày: gửi đúng ngày Sự kiện đếm ngược, Cột mốc yêu nhau & Sinh nhật.
     *
     * @return array{couples_scanned: int, events_sent: int, milestones_sent: int, birthdays_sent: int}
     */
    public function dispatchMidnightNotifications(?CarbonImmutable $date = null): array
    {
        $today = ($date ?? CarbonImmutable::today())->startOfDay();
        $todayIso = $today->format('Y-m-d');
        $todayMd = $today->format('m-d');
        $stats = [
            'couples_scanned' => 0,
            'events_sent' => 0,
            'milestones_sent' => 0,
            'birthdays_sent' => 0,
        ];

        PlatformSetting::applyMailRuntimeConfiguration();

        LoveCouple::query()
            ->with('events')
            ->whereNotNull('start_date')
            ->orderBy('id')
            ->chunkById(100, function ($couples) use ($today, $todayIso, $todayMd, &$stats): void {
                foreach ($couples as $couple) {
                    if (! $this->isConfiguredCouple($couple)) {
                        continue;
                    }

                    $stats['couples_scanned']++;
                    $prefs = $this->getEmailPreferences($couple);
                    if (! $prefs['enabled'] || ! $prefs['events_and_milestones']) {
                        continue;
                    }

                    $recipients = $this->resolveCoupleRecipients($couple);
                    if ($recipients === []) {
                        continue;
                    }

                    // 1. Đúng ngày Sự kiện đếm ngược (00:00)
                    foreach ($couple->events as $event) {
                        if (! $this->isEventDueToday($event, $today, $todayIso, $todayMd)) {
                            continue;
                        }

                        foreach ($recipients as $recipient) {
                            $key = sprintf('event_day:%d:%s:%s', $event->id, $todayIso, $recipient['email']);
                            $sent = $this->deliverOnce($couple, LoveEmailDispatch::CATEGORY_EVENT_DAY, $key, $recipient['email'], [
                                'subject' => "Hôm nay là ngày đặc biệt: {$event->title}",
                                'eyebrow' => 'Sự kiện hôm nay • 00:00',
                                'headline' => "Chúc mừng ngày {$event->title}",
                                'greeting' => "Chào {$recipient['name']},",
                                'body_lines' => [
                                    "Đồng hồ vừa điểm 00:00 ngày {$today->format('d.m.Y')} — hôm nay chính là ngày sự kiện mà hai bạn đã cùng nhau đếm ngược.",
                                    'Chúc hai bạn có một ngày thật trọn vẹn, dịu dàng và nhiều kỷ niệm đáng nhớ bên nhau.',
                                ],
                                'highlight_label' => 'Sự kiện diễn ra hôm nay',
                                'highlight_value' => $event->title,
                                'highlight_note' => $event->note ?: "Ngày {$today->format('d.m.Y')}",
                                'cta_label' => 'Xem sự kiện & lưu kỷ niệm',
                                'cta_url' => route('love_counter.workspace'),
                            ]);

                            if ($sent) {
                                $stats['events_sent']++;
                            }
                        }
                    }

                    // 2. Đúng ngày Cột mốc yêu nhau (100 ngày, 200 ngày, 1 năm, 500 ngày, 1.000 ngày...)
                    $milestone = $this->detectTodayMilestone($couple, $today);
                    if ($milestone !== null) {
                        foreach ($recipients as $recipient) {
                            $key = sprintf('milestone_day:%s:%s:%s', $milestone['key'], $todayIso, $recipient['email']);
                            $sent = $this->deliverOnce($couple, LoveEmailDispatch::CATEGORY_MILESTONE_DAY, $key, $recipient['email'], [
                                'subject' => "Chúc mừng {$couple->partner_one_name} & {$couple->partner_two_name} chạm mốc {$milestone['title']}!",
                                'eyebrow' => 'Cột mốc yêu thương • 00:00',
                                'headline' => "Chúc mừng {$milestone['title']}",
                                'greeting' => "Gửi {$couple->partner_one_name} & {$couple->partner_two_name},",
                                'body_lines' => [
                                    "Hôm nay ({$today->format('d.m.Y')}) đánh dấu {$milestone['title']} kể từ ngày hai bạn bắt đầu đồng hành cùng nhau.",
                                    $milestone['wish'],
                                ],
                                'highlight_label' => 'Dấu mốc tình yêu của hai bạn',
                                'highlight_value' => "{$milestone['days_formatted']} ngày bên nhau",
                                'highlight_note' => 'Bắt đầu từ ngày '.$couple->start_date->format('d.m.Y').' — Hãy lưu lại một bức ảnh đẹp cho cột mốc hôm nay nhé!',
                                'cta_label' => 'Lưu ảnh kỷ niệm cột mốc',
                                'cta_url' => route('love_counter.workspace'),
                            ]);

                            if ($sent) {
                                $stats['milestones_sent']++;
                            }
                        }
                    }

                    // 3. Đúng ngày Sinh nhật của người 1 hoặc người 2 (00:00)
                    $stats['birthdays_sent'] += $this->dispatchBirthdayIfToday($couple, $today, $todayIso, $todayMd, $recipients);
                }
            });

        return $stats;
    }

    /**
     * Chạy lúc 09:30 sáng mỗi ngày: gửi thư hỏi thăm ngẫu nhiên dịu dàng (tối đa 1 lần / 14–21 ngày, không gửi trùng ngày lễ/sự kiện).
     *
     * @return array{couples_scanned: int, checkins_sent: int}
     */
    public function dispatchWarmCheckinNotifications(?CarbonImmutable $date = null, bool $forceEligible = false): array
    {
        $today = ($date ?? CarbonImmutable::today())->startOfDay();
        $todayIso = $today->format('Y-m-d');
        $stats = [
            'couples_scanned' => 0,
            'checkins_sent' => 0,
        ];

        PlatformSetting::applyMailRuntimeConfiguration();

        LoveCouple::query()
            ->whereNotNull('start_date')
            ->where('created_at', '<=', $today->subDays(7))
            ->orderBy('id')
            ->chunkById(100, function ($couples) use ($today, $todayIso, $forceEligible, &$stats): void {
                foreach ($couples as $couple) {
                    if (! $this->isConfiguredCouple($couple)) {
                        continue;
                    }

                    $stats['couples_scanned']++;
                    $prefs = $this->getEmailPreferences($couple);
                    if (! $prefs['enabled'] || ! $prefs['warm_checkins']) {
                        continue;
                    }

                    $recipients = $this->resolveCoupleRecipients($couple);
                    if ($recipients === []) {
                        continue;
                    }

                    // Không gửi thư hỏi thăm nếu hôm nay cặp đôi đã nhận bất kỳ email nào (sự kiện, cột mốc, sinh nhật, lời nhắn...)
                    $sentToday = LoveEmailDispatch::query()
                        ->where('love_couple_id', $couple->id)
                        ->whereDate('sent_at', $todayIso)
                        ->exists();

                    if ($sentToday) {
                        continue;
                    }

                    // Giãn cách tối thiểu 14 ngày kể từ thư hỏi thăm trước đó
                    $lastCheckin = LoveEmailDispatch::query()
                        ->where('love_couple_id', $couple->id)
                        ->where('category', LoveEmailDispatch::CATEGORY_WARM_CHECKIN)
                        ->latest('sent_at')
                        ->value('sent_at');

                    $daysSinceLast = $lastCheckin !== null
                        ? (int) CarbonImmutable::parse($lastCheckin)->startOfDay()->diffInDays($today)
                        : (int) CarbonImmutable::parse($couple->created_at)->startOfDay()->diffInDays($today);

                    if ($daysSinceLast < self::WARM_CHECKIN_MIN_DAYS) {
                        continue;
                    }

                    // Ngẫu nhiên nhẹ (~20% mỗi ngày từ ngày 14 -> 20, chắc chắn gửi từ ngày 21 trở đi)
                    if (! $forceEligible && $daysSinceLast < self::WARM_CHECKIN_MAX_DAYS && random_int(1, 5) !== 1) {
                        continue;
                    }

                    $startDate = CarbonImmutable::parse($couple->start_date)->startOfDay();
                    $daysTogether = $startDate->greaterThan($today) ? 0 : (int) $startDate->diffInDays($today);
                    $template = $this->pickWarmCheckinMessage($couple, $daysTogether);

                    foreach ($recipients as $recipient) {
                        $key = sprintf('warm_checkin:%s:%s', $todayIso, $recipient['email']);
                        $sent = $this->deliverOnce($couple, LoveEmailDispatch::CATEGORY_WARM_CHECKIN, $key, $recipient['email'], [
                            'subject' => $template['subject'],
                            'eyebrow' => 'Góc nhỏ hỏi thăm',
                            'headline' => $template['headline'],
                            'greeting' => "Chào {$recipient['name']},",
                            'body_lines' => $template['body_lines'],
                            'highlight_label' => 'Hành trình hiện tại của hai bạn',
                            'highlight_value' => number_format($daysTogether, 0, ',', '.').' ngày bên nhau',
                            'highlight_note' => $template['prompt'],
                            'cta_label' => 'Ghé trang Đếm Ngày Yêu',
                            'cta_url' => route('love_counter.workspace'),
                        ]);

                        if ($sent) {
                            $stats['checkins_sent']++;
                        }
                    }
                }
            });

        return $stats;
    }

    /**
     * @param  list<array{email: string, name: string, slot: int}>  $recipients
     */
    protected function dispatchBirthdayIfToday(
        LoveCouple $couple,
        CarbonImmutable $today,
        string $todayIso,
        string $todayMd,
        array $recipients
    ): int {
        $sentCount = 0;
        $birthdays = [
            1 => ['date' => $couple->partner_one_birthday, 'name' => $couple->partner_one_name],
            2 => ['date' => $couple->partner_two_birthday, 'name' => $couple->partner_two_name],
        ];

        foreach ($birthdays as $slot => $info) {
            if ($info['date'] === null || $info['date']->format('m-d') !== $todayMd) {
                continue;
            }

            $birthdayName = $info['name'] ?: 'Người thương';
            foreach ($recipients as $recipient) {
                $isSelf = $recipient['slot'] === $slot;
                $key = sprintf('birthday_day:p%d:%s:%s', $slot, $todayIso, $recipient['email']);

                $payload = $isSelf
                    ? [
                        'subject' => "Chúc mừng sinh nhật {$birthdayName}!",
                        'eyebrow' => 'Chúc mừng sinh nhật • 00:00',
                        'headline' => "Chúc mừng sinh nhật thật dịu dàng, {$birthdayName}!",
                        'greeting' => "Chào {$birthdayName},",
                        'body_lines' => [
                            "Hôm nay ({$today->format('d.m.Y')}) là một ngày thật đặc biệt. Chúc bạn bước sang tuổi mới luôn bình an, rạng rỡ và đón nhận thật nhiều yêu thương bên nửa kia của mình.",
                        ],
                        'highlight_label' => 'Lời chúc đầu ngày từ Đếm Ngày Yêu',
                        'highlight_value' => "Happy Birthday, {$birthdayName}",
                        'highlight_note' => 'Hãy lưu lại một tấm ảnh sinh nhật đáng nhớ vào Nhật ký yêu thương hôm nay nhé!',
                        'cta_label' => 'Lưu kỷ niệm sinh nhật',
                        'cta_url' => route('love_counter.workspace'),
                    ]
                    : [
                        'subject' => "Hôm nay là sinh nhật của {$birthdayName}!",
                        'eyebrow' => 'Nhắc sinh nhật • 00:00',
                        'headline' => "Đừng quên gửi lời chúc tới {$birthdayName} nhé!",
                        'greeting' => "Chào {$recipient['name']},",
                        'body_lines' => [
                            "Đồng hồ vừa sang ngày mới {$today->format('d.m.Y')} — hôm nay là sinh nhật của {$birthdayName}.",
                            'Một lời nhắn ấm áp hay một bất ngờ nhỏ ngay lúc này chắc chắn sẽ khiến người thương mỉm cười thật tươi.',
                        ],
                        'highlight_label' => 'Gợi ý nhỏ cho bạn',
                        'highlight_value' => "Sinh nhật {$birthdayName}",
                        'highlight_note' => 'Bạn có thể gửi ngay một lời nhắn yêu thương trên trang Đếm Ngày Yêu.',
                        'cta_label' => 'Gửi lời chúc ngay',
                        'cta_url' => route('love_counter.workspace'),
                    ];

                if ($this->deliverOnce($couple, LoveEmailDispatch::CATEGORY_BIRTHDAY_DAY, $key, $recipient['email'], $payload)) {
                    $sentCount++;
                }
            }
        }

        return $sentCount;
    }

    /**
     * Phát hiện cột mốc tròn chính xác rơi vào đúng hôm nay.
     *
     * @return array{key: string, title: string, wish: string, days_formatted: string}|null
     */
    protected function detectTodayMilestone(LoveCouple $couple, CarbonImmutable $today): ?array
    {
        if ($couple->start_date === null) {
            return null;
        }

        $startDate = CarbonImmutable::parse($couple->start_date)->startOfDay();
        if (! $startDate->lessThan($today)) {
            return null;
        }

        $daysTogether = (int) $startDate->diffInDays($today);
        $formatted = number_format($daysTogether, 0, ',', '.');

        // Ưu tiên mốc tròn năm đúng ngày dương lịch (ví dụ 14/02 hằng năm)
        if ($startDate->format('m-d') === $today->format('m-d')) {
            $years = (int) $startDate->diffInYears($today);
            if ($years >= 1) {
                return [
                    'key' => "year_{$years}",
                    'title' => "Kỷ niệm {$years} năm bên nhau",
                    'wish' => "Tròn {$years} năm đi qua biết bao mùa nắng mưa cùng nhau. Chúc hai bạn luôn giữ được sự bình yên, thấu hiểu và dịu dàng như những ngày đầu tiên.",
                    'days_formatted' => $formatted,
                ];
            }
        }

        $dayMilestones = [
            100 => ['title' => 'Kỷ niệm 100 ngày yêu nhau', 'wish' => 'Trăm ngày đầu tiên ngọt ngào và đáng nhớ đã trôi qua. Chúc hai bạn luôn giữ trọn niềm vui nhỏ bé mỗi ngày bên nhau.'],
            200 => ['title' => 'Kỷ niệm 200 ngày yêu nhau', 'wish' => 'Hai trăm ngày đồng hành, thêm nhiều thói quen chung và thêm nhiều câu chuyện để kể nhau nghe mỗi tối.'],
            300 => ['title' => 'Kỷ niệm 300 ngày yêu nhau', 'wish' => 'Ba trăm ngày thương nhau bền bỉ — chỉ còn ít tuần nữa là chạm tròn một năm bên nhau rồi!'],
            500 => ['title' => 'Kỷ niệm 500 ngày yêu nhau', 'wish' => 'Năm trăm ngày tay trong tay là một chặng đường thật đẹp. Chúc hai bạn có một buổi tối thật ấm áp bên nhau.'],
            1000 => ['title' => 'Kỷ niệm 1.000 ngày yêu nhau', 'wish' => 'Một nghìn ngày đồng hành cùng nhau là cột mốc thật đáng tự hào. Chúc câu chuyện của hai bạn ngày càng sâu sắc và vững bền.'],
            1300 => ['title' => 'Kỷ niệm 1.300 ngày yêu nhau', 'wish' => 'Thêm một dấu mốc tròn đầy trên hành trình yêu thương của hai bạn.'],
            1500 => ['title' => 'Kỷ niệm 1.500 ngày yêu nhau', 'wish' => 'Một nghìn năm trăm ngày bình yên bên nhau — cảm ơn vì luôn chọn ở lại và lắng nghe nhau mỗi ngày.'],
            2000 => ['title' => 'Kỷ niệm 2.000 ngày yêu nhau', 'wish' => 'Hai nghìn ngày yêu thương bền chặt. Chúc hai bạn sớm viết tiếp những chương thật rực rỡ phía trước.'],
            2500 => ['title' => 'Kỷ niệm 2.500 ngày yêu nhau', 'wish' => 'Hai nghìn rưỡi ngày bên nhau — tình yêu chín muồi và tĩnh tại qua từng năm tháng.'],
            3000 => ['title' => 'Kỷ niệm 3.000 ngày yêu nhau', 'wish' => 'Ba nghìn ngày đồng hành đáng trân quý. Chúc hai bạn mãi an yên và hạnh phúc.'],
        ];

        if (isset($dayMilestones[$daysTogether])) {
            return [
                'key' => "days_{$daysTogether}",
                'title' => $dayMilestones[$daysTogether]['title'],
                'wish' => $dayMilestones[$daysTogether]['wish'],
                'days_formatted' => $formatted,
            ];
        }

        if ($daysTogether > 3000 && $daysTogether % 500 === 0) {
            return [
                'key' => "days_{$daysTogether}",
                'title' => "Kỷ niệm {$formatted} ngày yêu nhau",
                'wish' => 'Chúc hai bạn luôn giữ trọn hơi ấm và niềm vui trên chặng đường dài phía trước.',
                'days_formatted' => $formatted,
            ];
        }

        return null;
    }

    /**
     * @return array{subject: string, headline: string, body_lines: list<string>, prompt: string}
     */
    protected function pickWarmCheckinMessage(LoveCouple $couple, int $daysTogether): array
    {
        $p1 = $couple->partner_one_name ?: 'Bạn';
        $p2 = $couple->partner_two_name ?: 'Người thương';
        $daysText = number_format($daysTogether, 0, ',', '.');

        $library = [
            [
                'subject' => "Hôm nay của {$p1} & {$p2} thế nào rồi?",
                'headline' => 'Ghé hỏi thăm hai bạn một chút hôm nay',
                'body_lines' => [
                    'Giữa những ngày bận rộn, đôi khi chỉ cần dừng lại một phút để hỏi thăm nhau một câu nhỏ cũng đủ thấy lòng dịu lại.',
                    "Hai bạn đã cùng nhau đi qua {$daysText} ngày rồi — hôm nay có khoảnh khắc nhỏ nào muốn giữ lại không?",
                ],
                'prompt' => 'Gợi ý nhỏ: Viết 2 dòng lời nhắn gửi nửa kia hoặc lưu 1 tấm ảnh hôm nay.',
            ],
            [
                'subject' => 'Cuối tuần này hai bạn có dự định gì chưa?',
                'headline' => 'Một buổi hẹn nhỏ cho hai bạn cuối tuần này',
                'body_lines' => [
                    'Không cần đi đâu thật xa — chỉ một quán cà phê quen, một bữa tối tự nấu hay đi dạo cùng nhau cũng đủ làm mới cả tuần.',
                    'Mở Sổ ước nguyện để xem còn điều nhỏ xinh nào hai bạn muốn cùng nhau làm nhé!',
                ],
                'prompt' => 'Gợi ý nhỏ: Chọn 1 điều trong Sổ ước nguyện để thực hiện cuối tuần này.',
            ],
            [
                'subject' => "{$daysText} ngày bên nhau — có điều gì muốn cảm ơn nửa kia không?",
                'headline' => 'Một lời cảm ơn nhỏ cho những điều bình dị',
                'body_lines' => [
                    'Những điều khiến tình yêu bền lâu thường đến từ những việc rất nhỏ: một tin nhắn hỏi đã ăn cơm chưa, hay kiên nhẫn lắng nghe nhau cuối ngày.',
                    'Nếu hôm nay bạn thấy biết ơn nửa kia vì một điều gì đó, hãy nhắn lại ngay trên hộp thư của hai bạn nhé.',
                ],
                'prompt' => 'Gợi ý nhỏ: Để lại một câu cảm ơn ngắn trong hộp "Lời nhắn cho bạn".',
            ],
            [
                'subject' => 'Đã lâu rồi hai bạn chưa thêm ảnh vào Nhật ký yêu thương',
                'headline' => 'Lưu lại một tấm ảnh trước khi quên mất cảm giác hôm ấy',
                'body_lines' => [
                    'Thời gian trôi nhanh lắm, những tấm ảnh chụp vội trong điện thoại rồi sẽ bị trôi xuống dưới cùng.',
                    'Dành 1 phút lưu lại một bức ảnh đáng nhớ gần đây vào Nhật ký yêu thương để sau này cùng nhau xem lại nhé.',
                ],
                'prompt' => 'Gợi ý nhỏ: Chọn 1 tấm ảnh đẹp nhất tuần qua để lưu vào mục Kỷ niệm.',
            ],
            [
                'subject' => 'Hôm nay tâm trạng của hai bạn ở mức nào?',
                'headline' => 'Chạm nhẹ một điểm cảm xúc cho ngày hôm nay',
                'body_lines' => [
                    'Dù hôm nay là một ngày thật vui, bình yên hay hơi mệt một chút vì công việc, chia sẻ cảm xúc thật sẽ giúp nửa kia hiểu và thương bạn nhiều hơn.',
                ],
                'prompt' => 'Gợi ý nhỏ: Mở mục Thống kê để ghi nhận tâm trạng hôm nay của bạn.',
            ],
            [
                'subject' => "Gửi chút dịu dàng tới {$p1} & {$p2}",
                'headline' => 'Chúc hai bạn một ngày thật nhẹ nhàng và ấm áp',
                'body_lines' => [
                    "Hai bạn đã đồng hành cùng nhau {$daysText} ngày. Mong rằng hôm nay cả hai đều có thật nhiều năng lượng tốt và những cuộc trò chuyện thật êm đềm.",
                ],
                'prompt' => 'Gợi ý nhỏ: Đừng quên nhắn hỏi thăm nửa kia khi rảnh tay nhé!',
            ],
        ];

        return $library[array_rand($library)];
    }

    protected function isEventDueToday(LoveEvent $event, CarbonImmutable $today, string $todayIso, string $todayMd): bool
    {
        if ($event->event_date === null) {
            return false;
        }

        $eventIso = $event->event_date->format('Y-m-d');
        if ($eventIso === $todayIso) {
            return true;
        }

        return (bool) $event->is_recurring
            && $event->event_date->format('m-d') === $todayMd
            && $eventIso <= $todayIso;
    }

    protected function isConfiguredCouple(LoveCouple $couple): bool
    {
        if ($couple->isPaired() || $couple->invite_status === LoveCouple::STATUS_PENDING) {
            return true;
        }

        $settings = is_array($couple->settings_json) ? $couple->settings_json : [];

        return ! empty($settings['setup_completed']);
    }

    /**
     * @return list<array{email: string, name: string, slot: int}>
     */
    protected function resolveCoupleRecipients(LoveCouple $couple): array
    {
        $list = [];
        $e1 = $this->cleanEmail($couple->partner_one_email);
        if ($e1 !== null) {
            $list[] = [
                'email' => $e1,
                'name' => $couple->partner_one_name ?: 'Bạn',
                'slot' => 1,
            ];
        }

        if ($couple->isPaired()) {
            $e2 = $this->cleanEmail($couple->partner_two_email);
            if ($e2 !== null && $e2 !== $e1) {
                $list[] = [
                    'email' => $e2,
                    'name' => $couple->partner_two_name ?: 'Người thương',
                    'slot' => 2,
                ];
            }
        }

        return $list;
    }

    protected function hasRecentCategoryDispatch(int $coupleId, string $category, string $recipientEmail, int $minutes): bool
    {
        return LoveEmailDispatch::query()
            ->where('love_couple_id', $coupleId)
            ->where('category', $category)
            ->where('recipient_email', $recipientEmail)
            ->where('sent_at', '>=', now()->subMinutes($minutes))
            ->exists();
    }

    /**
     * Gửi email đúng 1 lần theo khóa idempotent `dispatch_key`, dùng `no-reply@mayhen.vn` đã cấu hình trong Admin.
     *
     * @param  array<string, mixed>  $payload
     */
    protected function deliverOnce(
        LoveCouple $couple,
        string $category,
        string $dispatchKey,
        string $recipientEmail,
        array $payload
    ): bool {
        try {
            $exists = LoveEmailDispatch::query()
                ->where('love_couple_id', $couple->id)
                ->where('dispatch_key', $dispatchKey)
                ->exists();

            if ($exists) {
                return false;
            }

            PlatformSetting::applyMailRuntimeConfiguration();
            Mail::to($recipientEmail)->send(new LoveCounterNotificationMail($payload));

            LoveEmailDispatch::query()->create([
                'love_couple_id' => $couple->id,
                'category' => $category,
                'dispatch_key' => $dispatchKey,
                'recipient_email' => $recipientEmail,
                'sent_at' => now(),
            ]);

            return true;
        } catch (UniqueConstraintViolationException) {
            return false;
        } catch (Throwable $e) {
            Log::warning('LoveCounter notification email failed to send', [
                'couple_id' => $couple->id,
                'category' => $category,
                'recipient' => $recipientEmail,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    protected function cleanEmail(?string $email): ?string
    {
        $clean = mb_strtolower(trim((string) $email), 'UTF-8');
        if ($clean === '' || $clean === 'guest@mayhen.vn' || ! filter_var($clean, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        return $clean;
    }
}
