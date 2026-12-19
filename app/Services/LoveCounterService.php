<?php

declare(strict_types=1);

namespace App\Services;

use App\Mail\LoveCoupleInviteMail;
use App\Models\LoveCouple;
use App\Models\LoveEvent;
use App\Models\LoveMemory;
use App\Models\LoveMood;
use App\Models\LoveNote;
use App\Models\LoveWish;
use App\Models\PlatformSetting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class LoveCounterService
{
    private const ASSET_BASE = '/assets/client/images/love-counter/';

    private const ALLOWED_THEMES = LoveCouple::ALLOWED_THEMES;

    public function __construct(
        protected CloudflareR2StorageService $r2Storage,
        protected LoveCounterEmailService $emailService
    ) {}

    /**
     * Xây dựng payload đầy đủ cho trang Đếm Ngày Yêu (hỗ trợ cả trạng thái chưa khởi tạo lẫn đã thiết lập).
     *
     * @return array<string, mixed>
     */
    public function buildPageState(?User $user): array
    {
        if ($user === null) {
            return $this->buildDemoState();
        }

        $couple = $this->findCoupleForUser($user);
        $incomingInvite = $this->findIncomingInviteForUser($user, $couple);

        if ($couple === null || $this->isLegacyAutoSeededCouple($couple)) {
            return $this->buildNeedsSetupState($user, $incomingInvite);
        }

        return $this->serializeCoupleState($couple, $user, $incomingInvite);
    }

    /**
     * Trả về dữ liệu mẫu cho trang Đếm Ngày Yêu Online khi khách chưa đăng nhập.
     *
     * @return array<string, mixed>
     */
    public function buildDemoState(): array
    {
        $today = CarbonImmutable::today();
        $startDate = CarbonImmutable::parse('2023-02-14');
        $daysTogether = max(1, (int) $startDate->diffInDays($today));
        $diff = $startDate->diff($today);

        $memories = [
            [
                'id' => 101,
                'title' => 'Chuyến đi Đà Lạt đầu tiên',
                'memory_date' => '2024-11-24',
                'memory_date_display' => '24.11.2024',
                'category' => LoveMemory::CATEGORY_TRIP,
                'category_label' => 'Chuyến đi',
                'content' => 'Cùng nhau đón bình minh se lạnh, ăn bánh tráng nướng bên đồi thông và giữ ấm đôi bàn tay giữa sương sớm Đà Lạt.',
                'photo_url' => self::ASSET_BASE.'memory-dalat.webp',
                'hashtags' => ['#DuLịch', '#ĐàLạt'],
                'likes_count' => 2,
                'liked_by_me' => true,
                'comments' => [
                    ['id' => 'c1', 'author' => 'Khánh Linh', 'text' => 'Sáng hôm đó lạnh mà vui quá chừng!', 'created_at' => '25.11.2024'],
                ],
                'polaroid' => true,
            ],
            [
                'id' => 102,
                'title' => 'Kỷ niệm 500 ngày',
                'memory_date' => '2024-06-28',
                'memory_date_display' => '28.06.2024',
                'category' => LoveMemory::CATEGORY_MILESTONE,
                'category_label' => 'Cột mốc',
                'content' => 'Một buổi tối lãng mạn dưới ánh nến dịu ấm, cảm ơn vì luôn ở bên em và lắng nghe mọi câu chuyện nhỏ bé nhất.',
                'photo_url' => self::ASSET_BASE.'memory-dinner.webp',
                'hashtags' => ['#KỷNiệm', '#HẹnHò'],
                'likes_count' => 2,
                'liked_by_me' => true,
                'comments' => [],
                'polaroid' => false,
            ],
            [
                'id' => 103,
                'title' => 'Ngày đầu tiên gặp gỡ',
                'memory_date' => '2023-02-14',
                'memory_date_display' => '14.02.2023',
                'category' => LoveMemory::CATEGORY_DATE,
                'category_label' => 'Hẹn hò',
                'content' => 'Hẹn hò tại quán cà phê nhỏ ngập nắng sáng, bẽn lẽn nhìn nhau nhưng lại nhớ mãi mùi cà phê và nụ cười hôm ấy...',
                'photo_url' => self::ASSET_BASE.'memory-cafe.webp',
                'hashtags' => ['#HẹnHò', '#GặpGỡ'],
                'likes_count' => 2,
                'liked_by_me' => false,
                'comments' => [],
                'polaroid' => false,
            ],
            [
                'id' => 104,
                'title' => 'Hoàng hôn biển Phú Quốc',
                'memory_date' => '2024-04-12',
                'memory_date_display' => '12.04.2024',
                'category' => LoveMemory::CATEGORY_TRIP,
                'category_label' => 'Chuyến đi',
                'content' => 'Đứng bên bờ sóng êm nghe gió biển, ngắm vệt trời hồng san hô nhuộm dịu cả mặt nước trong chiều tháng Tư.',
                'photo_url' => self::ASSET_BASE.'memory-phuquoc.webp',
                'hashtags' => ['#DuLịch', '#PhúQuốc'],
                'likes_count' => 1,
                'liked_by_me' => true,
                'comments' => [],
                'polaroid' => false,
            ],
            [
                'id' => 105,
                'title' => 'Chiều ăn kem hồ Tây',
                'memory_date' => '2025-10-18',
                'memory_date_display' => '18.10.2025',
                'category' => LoveMemory::CATEGORY_DATE,
                'category_label' => 'Hẹn hò',
                'content' => 'Hai cây kem ốc quế giữa chiều gió se lạnh, đi bộ hết một vòng ven hồ vẫn còn biết bao chuyện nhỏ để kể nhau nghe.',
                'photo_url' => self::ASSET_BASE.'couple-icecream.webp',
                'hashtags' => ['#HẹnHò', '#HàNội'],
                'likes_count' => 2,
                'liked_by_me' => true,
                'comments' => [],
                'polaroid' => false,
            ],
            [
                'id' => 106,
                'title' => 'Dạo chơi đồng hoa nắng sớm',
                'memory_date' => '2025-02-14',
                'memory_date_display' => '14.02.2025',
                'category' => LoveMemory::CATEGORY_MILESTONE,
                'category_label' => 'Cột mốc',
                'content' => 'Hai năm trôi qua thật êm đềm, cảm ơn vì những ngày bình thường nhất khi ở cạnh nhau cũng trở nên thật đáng nhớ.',
                'photo_url' => self::ASSET_BASE.'couple-flowers.webp',
                'hashtags' => ['#KỷNiệm', '#2Năm'],
                'likes_count' => 2,
                'liked_by_me' => true,
                'comments' => [],
                'polaroid' => false,
            ],
        ];

        $events = [
            $this->formatEventItem(201, 'Sinh nhật Linh', $today->addDays(15), true, LoveEvent::TONE_BLUSH, 'Đặt bánh kem vị trà bá tước và bó hoa màu kem ấm.'),
            $this->formatEventItem(202, 'Chuyến đi Đà Lạt', $today->addDays(32), false, LoveEvent::TONE_SAGE, 'Ở homestay đồi thông và săn mây buổi sớm.'),
            $this->formatEventItem(203, 'Sinh nhật Duy Anh', $today->addDays(74), true, LoveEvent::TONE_BLUSH, 'Chuẩn bị một bữa tối ấm cúng tự tay nấu.'),
            $this->formatEventItem(204, 'Kỷ niệm ngày yêu tiếp theo', $this->nextAnnualDate($startDate, $today), true, LoveEvent::TONE_SAGE, 'Viết thêm một trang mới vào cuốn nhật ký yêu thương của hai bạn.'),
        ];

        $wishes = [
            [
                'id' => 301,
                'title' => 'Đón hoàng hôn Phú Quốc',
                'plan_note' => 'Chuyến biển đầu tiên',
                'is_completed' => true,
                'completed_at' => '2024-04-12',
                'completed_at_display' => '12.04.2024',
                'photo_url' => self::ASSET_BASE.'memory-phuquoc.webp',
                'sort_order' => 1,
            ],
            [
                'id' => 302,
                'title' => 'Cùng đi xem concert nhạc',
                'plan_note' => 'Hát vang ca khúc yêu thích',
                'is_completed' => true,
                'completed_at' => '2024-08-18',
                'completed_at_display' => '18.08.2024',
                'photo_url' => null,
                'sort_order' => 2,
            ],
            [
                'id' => 303,
                'title' => 'Học làm gốm cùng nhau',
                'plan_note' => 'Đang lên kế hoạch',
                'is_completed' => false,
                'completed_at' => null,
                'completed_at_display' => null,
                'photo_url' => null,
                'sort_order' => 3,
            ],
            [
                'id' => 304,
                'title' => 'Chinh phục Fansipan',
                'plan_note' => 'Dự định năm tới',
                'is_completed' => false,
                'completed_at' => null,
                'completed_at_display' => null,
                'photo_url' => null,
                'sort_order' => 4,
            ],
            [
                'id' => 305,
                'title' => 'Tự tay nấu bữa tối ánh nến',
                'plan_note' => 'Kỷ niệm ngày quen nhau',
                'is_completed' => true,
                'completed_at' => '2025-02-14',
                'completed_at_display' => '14.02.2025',
                'photo_url' => self::ASSET_BASE.'memory-dinner.webp',
                'sort_order' => 5,
            ],
            [
                'id' => 306,
                'title' => 'Đi tàu hỏa xuyên Việt',
                'plan_note' => 'Mùa thu năm tới',
                'is_completed' => false,
                'completed_at' => null,
                'completed_at_display' => null,
                'photo_url' => null,
                'sort_order' => 6,
            ],
        ];

        $moods = $this->buildDemoMoodSeries($today);
        $milestonePhotos = [
            '100' => self::ASSET_BASE.'memory-cafe.webp',
            '365' => self::ASSET_BASE.'couple-flowers.webp',
            '500' => self::ASSET_BASE.'memory-dinner.webp',
            '1000' => self::ASSET_BASE.'memory-dalat.webp',
        ];
        $milestones = $this->computeMilestones($startDate, $today, $milestonePhotos, true);

        $notifications = [
            [
                'id' => 401,
                'sender_name' => 'Nhắc ngày kỷ niệm',
                'type' => LoveNote::TYPE_SYSTEM,
                'message' => sprintf('Còn %d ngày nữa đến %s (%s)', $milestones['next']['days_left'], $milestones['next']['title'], $milestones['next']['date_short']),
                'is_read' => false,
                'created_at_human' => 'Hôm nay',
            ],
            [
                'id' => 402,
                'sender_name' => 'Khánh Linh',
                'type' => LoveNote::TYPE_NOTE,
                'message' => 'Hôm nay đi làm nhớ giữ ấm nhé! Thương nhiều - Linh',
                'is_read' => false,
                'created_at_human' => '2 giờ trước',
            ],
            [
                'id' => 403,
                'sender_name' => 'Nhắc lịch yêu thương',
                'type' => LoveNote::TYPE_SYSTEM,
                'message' => 'Còn 15 ngày nữa đến Sinh nhật Linh',
                'is_read' => true,
                'created_at_human' => 'Hôm qua',
            ],
        ];

        return [
            'is_authenticated' => false,
            'is_demo' => true,
            'needs_setup' => false,
            'onboarding_dismissed' => true,
            'current_user' => null,
            'incoming_invite' => null,
            'couple' => [
                'id' => null,
                'current_slot' => 1,
                'invite_status' => LoveCouple::STATUS_PAIRED,
                'invite_url' => null,
                'partner_one' => [
                    'name' => 'Duy Anh',
                    'nickname' => 'Anh',
                    'email' => 'duyanh@example.com',
                    'birthday' => '1997-08-19',
                    'avatar' => self::ASSET_BASE.'avatar-him.webp',
                    'status' => 'Đang nhớ bạn...',
                ],
                'partner_two' => [
                    'name' => 'Khánh Linh',
                    'nickname' => 'Em',
                    'email' => 'khanhlinh@example.com',
                    'birthday' => '1999-12-27',
                    'avatar' => self::ASSET_BASE.'avatar-her.webp',
                    'status' => 'Hôm nay thật vui',
                ],
                'start_date' => $startDate->format('Y-m-d'),
                'start_date_display' => $startDate->format('d.m.Y'),
                'days_together' => $daysTogether,
                'breakdown' => [
                    'years' => (int) $diff->y,
                    'months' => (int) $diff->m,
                    'days' => (int) $diff->d,
                ],
                'cover_photo_url' => self::ASSET_BASE.'couple-hero.webp',
                'polaroid_one_url' => self::ASSET_BASE.'couple-hero.webp',
                'polaroid_two_url' => self::ASSET_BASE.'couple-flowers.webp',
                'today_moment_photo_url' => self::ASSET_BASE.'couple-icecream.webp',
                'today_moment_caption' => 'Hôm nay đi ăn kem hồ Tây, trời se lạnh...',
                'love_note_content' => 'Hôm nay đi làm nhớ giữ ấm nhé!',
                'love_note_author' => 'Thương nhiều - Linh',
                'accent_theme' => LoveCouple::THEME_TERRACOTTA,
                'floating_hearts_enabled' => true,
                'base_trips_count' => 30,
                'base_photos_count' => 1534,
                'base_dates_count' => 84,
            ],
            'stats' => [
                'days_together' => $daysTogether,
                'trips_count' => 32,
                'photos_count' => 1540,
                'dates_count' => 86,
            ],
            'milestones' => $milestones,
            'memories' => $memories,
            'events' => $events,
            'wishes' => $wishes,
            'moods' => $moods,
            'notifications' => $notifications,
            'unread_notifications_count' => 2,
            'weather_hint' => $this->buildWarmWeatherHint(),
        ];
    }

    /**
     * Tìm cặp đôi hiện có của người dùng (không tự ý sinh dữ liệu giả).
     */
    public function findCoupleForUser(User $user): ?LoveCouple
    {
        return LoveCouple::query()
            ->where(function ($query) use ($user): void {
                $query->where('partner_one_user_id', $user->id)
                    ->orWhere('partner_two_user_id', $user->id);
            })
            ->orderByRaw("CASE WHEN invite_status = 'paired' THEN 0 WHEN invite_status = 'pending' THEN 1 ELSE 2 END")
            ->first();
    }

    /**
     * Nhận diện bản ghi cũ từng bị tạo tự động kèm dữ liệu giả trước khi có bước khởi tạo.
     */
    protected function isLegacyAutoSeededCouple(LoveCouple $couple): bool
    {
        $settings = is_array($couple->settings_json) ? $couple->settings_json : [];
        if (! empty($settings['setup_completed'])) {
            return false;
        }

        if ($couple->invite_status !== LoveCouple::STATUS_SOLO) {
            return false;
        }

        $hasStockPartnerTwo = is_string($couple->partner_two_avatar)
            && str_starts_with($couple->partner_two_avatar, self::ASSET_BASE);
        $hasStockTodayPhoto = is_string($couple->today_moment_photo_url)
            && str_starts_with($couple->today_moment_photo_url, self::ASSET_BASE);

        return $couple->partner_two_name === 'Người thương'
            && ($hasStockPartnerTwo || $hasStockTodayPhoto || $couple->love_note_content === 'Hôm nay đi làm nhớ giữ ấm nhé!');
    }

    /**
     * Trạng thái chờ khởi tạo ban đầu cho người dùng mới (sạch 100%, không dữ liệu giả, không ảnh người lạ).
     *
     * @param  array<string, mixed>|null  $incomingInvite
     * @return array<string, mixed>
     */
    protected function buildNeedsSetupState(User $user, ?array $incomingInvite = null): array
    {
        return [
            'is_authenticated' => true,
            'is_demo' => false,
            'needs_setup' => true,
            'onboarding_dismissed' => false,
            'current_user' => [
                'id' => $user->id,
                'name' => $this->cleanPersonName((string) $user->name, ''),
                'email' => $user->email,
            ],
            'incoming_invite' => $incomingInvite,
            'couple' => null,
            'stats' => [
                'days_together' => 0,
                'trips_count' => 0,
                'photos_count' => 0,
                'dates_count' => 0,
            ],
            'milestones' => [
                'next' => null,
                'past' => [],
                'upcoming_list' => [],
            ],
            'memories' => [],
            'events' => [],
            'wishes' => [],
            'moods' => [],
            'notifications' => [],
            'unread_notifications_count' => 0,
            'weather_hint' => $this->buildWarmWeatherHint(),
        ];
    }

    /**
     * Khởi tạo không gian Đếm Ngày Yêu sạch từ thông tin thật của hai bạn (tùy chọn mời email người thương ngay).
     *
     * @param  array<string, mixed>  $data
     * @return array{couple: LoveCouple, invite_url: ?string, mail_sent: bool, mail_warning: ?string}
     */
    public function initializeCoupleSetup(User $user, array $data): array
    {
        $p1Name = $this->cleanPersonName((string) ($data['partner_one_name'] ?? $user->name), 'Bạn');
        $p2Name = $this->cleanPersonName((string) ($data['partner_two_name'] ?? ''), 'Người thương');
        $startDate = CarbonImmutable::parse((string) $data['start_date'])->format('Y-m-d');
        $rawPartnerEmail = trim((string) ($data['partner_email'] ?? ''));

        $existing = $this->findCoupleForUser($user);
        $excludeId = ($existing !== null && ! $this->isLegacyAutoSeededCouple($existing)) ? $existing->id : null;

        if ($rawPartnerEmail !== '') {
            $this->assertPartnerEmailAvailableForInvite($rawPartnerEmail, $user, $excludeId);
        }

        $couple = DB::transaction(function () use ($user, $p1Name, $p2Name, $startDate): LoveCouple {
            $current = $this->findCoupleForUser($user);

            if ($current !== null && $this->isLegacyAutoSeededCouple($current)) {
                $current->delete();
                $current = null;
            }

            if ($current !== null) {
                $current->partner_one_name = $p1Name;
                $current->partner_one_nickname = $current->partner_one_nickname ?: $p1Name;
                $current->partner_two_name = $p2Name;
                $current->partner_two_nickname = $current->partner_two_nickname ?: $p2Name;
                $current->start_date = $startDate;
                $settings = is_array($current->settings_json) ? $current->settings_json : [];
                $settings['setup_completed'] = true;
                $settings['onboarding_dismissed'] = (bool) ($settings['onboarding_dismissed'] ?? false);
                $current->settings_json = $settings;
                $current->save();

                return $current->fresh();
            }

            return LoveCouple::create([
                'partner_one_user_id' => $user->id,
                'partner_one_email' => $this->normalizeEmail((string) $user->email),
                'partner_one_name' => $p1Name,
                'partner_one_nickname' => $p1Name,
                'partner_one_avatar' => $this->resolveUserAvatarOrNull($user),
                'partner_one_status' => null,
                'partner_two_name' => $p2Name,
                'partner_two_nickname' => $p2Name,
                'partner_two_avatar' => null,
                'partner_two_status' => null,
                'invite_status' => LoveCouple::STATUS_SOLO,
                'start_date' => $startDate,
                'cover_photo_url' => null,
                'polaroid_one_url' => null,
                'polaroid_two_url' => null,
                'today_moment_photo_url' => null,
                'today_moment_caption' => null,
                'love_note_content' => null,
                'love_note_author' => null,
                'accent_theme' => LoveCouple::THEME_TERRACOTTA,
                'floating_hearts_enabled' => true,
                'base_trips_count' => 0,
                'base_photos_count' => 0,
                'base_dates_count' => 0,
                'milestone_photos_json' => [],
                'settings_json' => [
                    'setup_completed' => true,
                    'onboarding_dismissed' => false,
                ],
            ]);
        });

        if ($rawPartnerEmail !== '' && ! $couple->isPaired()) {
            $inviteResult = $this->invitePartnerByEmail($couple, $user, $rawPartnerEmail, $p2Name);

            return [
                'couple' => $inviteResult['couple'],
                'invite_url' => $inviteResult['invite_url'],
                'mail_sent' => $inviteResult['mail_sent'],
                'mail_warning' => $inviteResult['mail_warning'],
            ];
        }

        return [
            'couple' => $couple,
            'invite_url' => null,
            'mail_sent' => false,
            'mail_warning' => null,
        ];
    }

    /**
     * Tìm cặp đôi của người dùng hoặc tạo không gian sạch (tuyệt đối không tự chèn dữ liệu giả hay ảnh người lạ).
     */
    public function resolveOrCreateCoupleForUser(User $user): LoveCouple
    {
        $existing = $this->findCoupleForUser($user);

        if ($existing !== null) {
            return $existing;
        }

        return DB::transaction(function () use ($user): LoveCouple {
            $recheck = LoveCouple::query()
                ->where(function ($query) use ($user): void {
                    $query->where('partner_one_user_id', $user->id)
                        ->orWhere('partner_two_user_id', $user->id);
                })
                ->lockForUpdate()
                ->first();

            if ($recheck !== null) {
                return $recheck;
            }

            $userEmail = $this->normalizeEmail((string) $user->email);
            $displayName = $this->cleanPersonName((string) $user->name, 'Bạn');

            return LoveCouple::create([
                'partner_one_user_id' => $user->id,
                'partner_one_email' => $userEmail,
                'partner_one_name' => $displayName,
                'partner_one_nickname' => $displayName,
                'partner_one_avatar' => $this->resolveUserAvatarOrNull($user),
                'partner_one_status' => null,
                'partner_two_name' => 'Người thương',
                'partner_two_nickname' => 'Người thương',
                'partner_two_avatar' => null,
                'partner_two_status' => null,
                'invite_status' => LoveCouple::STATUS_SOLO,
                'start_date' => CarbonImmutable::today()->format('Y-m-d'),
                'cover_photo_url' => null,
                'polaroid_one_url' => null,
                'polaroid_two_url' => null,
                'today_moment_photo_url' => null,
                'today_moment_caption' => null,
                'love_note_content' => null,
                'love_note_author' => null,
                'accent_theme' => LoveCouple::THEME_TERRACOTTA,
                'floating_hearts_enabled' => true,
                'base_trips_count' => 0,
                'base_photos_count' => 0,
                'base_dates_count' => 0,
                'milestone_photos_json' => [],
                'settings_json' => [
                    'setup_completed' => true,
                    'onboarding_dismissed' => false,
                ],
            ]);
        });
    }

    /**
     * Tìm lời mời ghép đôi đang chờ dành riêng cho email của user hiện tại.
     *
     * @return array<string, mixed>|null
     */
    public function findIncomingInviteForUser(User $user, ?LoveCouple $currentCouple = null): ?array
    {
        if ($currentCouple !== null && $currentCouple->isPaired()) {
            return null;
        }

        $email = $this->normalizeEmail((string) $user->email);
        if ($email === '') {
            return null;
        }

        $pending = LoveCouple::query()
            ->where('invite_status', LoveCouple::STATUS_PENDING)
            ->whereRaw('LOWER(partner_two_email) = ?', [$email])
            ->where('partner_one_user_id', '!=', $user->id)
            ->whereNotNull('invite_token')
            ->latest('invited_at')
            ->first();

        if ($pending === null) {
            return null;
        }

        return [
            'token' => $pending->invite_token,
            'inviter_name' => $pending->partner_one_name,
            'inviter_email' => $pending->partner_one_email,
            'inviter_avatar' => $this->resolveAssetOrNull($pending->partner_one_avatar),
            'start_date_display' => $pending->start_date ? $pending->start_date->format('d.m.Y') : '',
            'invited_at_human' => $pending->invited_at ? $pending->invited_at->diffForHumans() : 'Vừa gửi',
            'accept_url' => route('love_counter.accept', ['token' => $pending->invite_token]),
        ];
    }

    /**
     * Kiểm tra email người thương hợp lệ và chưa thuộc cặp đôi nào khác.
     */
    protected function assertPartnerEmailAvailableForInvite(string $rawEmail, User $actor, ?int $excludeCoupleId = null): ?User
    {
        $targetEmail = $this->normalizeEmail($rawEmail);
        $actorEmail = $this->normalizeEmail((string) $actor->email);

        if ($targetEmail === '' || ! filter_var($targetEmail, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages([
                'email' => 'Vui lòng nhập địa chỉ email hợp lệ của người thương.',
            ]);
        }

        if ($targetEmail === $actorEmail) {
            throw ValidationException::withMessages([
                'email' => 'Bạn không thể tự mời chính email của mình. Hãy nhập email của người yêu.',
            ]);
        }

        if ($targetEmail === 'guest@mayhen.vn') {
            throw ValidationException::withMessages([
                'email' => 'Không thể gửi lời mời kết nối tới tài khoản dùng thử.',
            ]);
        }

        $targetUser = User::query()
            ->whereRaw('LOWER(email) = ?', [$targetEmail])
            ->first();

        if ($targetUser !== null && in_array((string) $targetUser->role, ['admin', 'staff'], true)) {
            throw ValidationException::withMessages([
                'email' => 'Không thể gửi lời mời kết nối tới địa chỉ email này.',
            ]);
        }

        $emailAlreadyBound = LoveCouple::query()
            ->when($excludeCoupleId !== null, static fn ($q) => $q->where('id', '!=', $excludeCoupleId))
            ->where(function ($query) use ($targetEmail, $targetUser): void {
                $query->where(function ($q) use ($targetEmail): void {
                    $q->whereIn('invite_status', [LoveCouple::STATUS_PAIRED, LoveCouple::STATUS_PENDING])
                        ->where(function ($sub) use ($targetEmail): void {
                            $sub->whereRaw('LOWER(partner_one_email) = ?', [$targetEmail])
                                ->orWhereRaw('LOWER(partner_two_email) = ?', [$targetEmail]);
                        });
                });

                if ($targetUser !== null) {
                    $query->orWhere(function ($q) use ($targetUser): void {
                        $q->where('invite_status', LoveCouple::STATUS_PAIRED)
                            ->where(function ($sub) use ($targetUser): void {
                                $sub->where('partner_one_user_id', $targetUser->id)
                                    ->orWhere('partner_two_user_id', $targetUser->id);
                            });
                    });
                }
            })
            ->exists();

        if ($emailAlreadyBound) {
            throw ValidationException::withMessages([
                'email' => 'Email này hiện đã thuộc một cặp đôi khác hoặc đang có lời mời chờ xác nhận. Mỗi email chỉ được gắn kết trong 1 cặp đôi duy nhất.',
            ]);
        }

        return $targetUser;
    }

    /**
     * Mời người yêu ghép đôi qua email — kiểm tra nghiêm ngặt quy tắc 1 cặp đôi = đúng 2 email duy nhất.
     *
     * @return array{couple: LoveCouple, invite_url: string, mail_sent: bool, mail_warning: ?string}
     */
    public function invitePartnerByEmail(LoveCouple $couple, User $actor, string $rawEmail, ?string $partnerName = null): array
    {
        $targetEmail = $this->normalizeEmail($rawEmail);
        $actorEmail = $this->normalizeEmail((string) $actor->email);

        if ($targetEmail === '' || ! filter_var($targetEmail, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages([
                'email' => 'Vui lòng nhập địa chỉ email hợp lệ của người thương.',
            ]);
        }

        if ($targetEmail === $actorEmail) {
            throw ValidationException::withMessages([
                'email' => 'Bạn không thể tự mời chính email của mình. Hãy nhập email của người yêu.',
            ]);
        }

        if ($targetEmail === 'guest@mayhen.vn') {
            throw ValidationException::withMessages([
                'email' => 'Không thể gửi lời mời ghép đôi tới tài khoản khách dùng thử.',
            ]);
        }

        $targetUser = User::query()
            ->whereRaw('LOWER(email) = ?', [$targetEmail])
            ->first();

        if ($targetUser !== null && in_array((string) $targetUser->role, ['admin', 'staff'], true)) {
            throw ValidationException::withMessages([
                'email' => 'Không thể gửi lời mời kết nối tới địa chỉ email này.',
            ]);
        }

        $updatedCouple = DB::transaction(function () use ($couple, $actor, $targetEmail, $partnerName, $targetUser): LoveCouple {
            /** @var LoveCouple $locked */
            $locked = LoveCouple::query()->whereKey($couple->id)->lockForUpdate()->firstOrFail();

            if ((int) $locked->partner_one_user_id !== (int) $actor->id) {
                throw ValidationException::withMessages([
                    'email' => 'Chỉ người tạo trang Đếm Ngày Yêu này mới có thể gửi lời mời kết nối.',
                ]);
            }

            if ($locked->isPaired()) {
                throw ValidationException::withMessages([
                    'email' => 'Hai bạn đã kết nối đủ 2 người rồi. Mỗi cặp đôi chỉ gắn kết duy nhất 2 địa chỉ email.',
                ]);
            }

            $emailAlreadyBound = LoveCouple::query()
                ->where('id', '!=', $locked->id)
                ->where(function ($query) use ($targetEmail, $targetUser): void {
                    $query->where(function ($q) use ($targetEmail): void {
                        $q->where('invite_status', LoveCouple::STATUS_PAIRED)
                            ->where(function ($sub) use ($targetEmail): void {
                                $sub->whereRaw('LOWER(partner_one_email) = ?', [$targetEmail])
                                    ->orWhereRaw('LOWER(partner_two_email) = ?', [$targetEmail]);
                            });
                    })->orWhere(function ($q) use ($targetEmail): void {
                        $q->where('invite_status', LoveCouple::STATUS_PENDING)
                            ->where(function ($sub) use ($targetEmail): void {
                                $sub->whereRaw('LOWER(partner_one_email) = ?', [$targetEmail])
                                    ->orWhereRaw('LOWER(partner_two_email) = ?', [$targetEmail]);
                            });
                    });

                    if ($targetUser !== null) {
                        $query->orWhere(function ($q) use ($targetUser): void {
                            $q->where('invite_status', LoveCouple::STATUS_PAIRED)
                                ->where(function ($sub) use ($targetUser): void {
                                    $sub->where('partner_one_user_id', $targetUser->id)
                                        ->orWhere('partner_two_user_id', $targetUser->id);
                                });
                        });
                    }
                })
                ->lockForUpdate()
                ->exists();

            if ($emailAlreadyBound) {
                throw ValidationException::withMessages([
                    'email' => 'Email này hiện đã thuộc một cặp đôi khác hoặc đang có lời mời chờ xác nhận. Mỗi email chỉ được yêu và gắn kết trong 1 cặp đôi duy nhất.',
                ]);
            }

            $resolvedName = trim((string) $partnerName);
            if ($resolvedName === '' && $targetUser !== null) {
                $resolvedName = $this->cleanPersonName((string) $targetUser->name, 'Người thương');
            }

            $locked->partner_two_email = $targetEmail;
            if ($resolvedName !== '') {
                $locked->partner_two_name = Str::limit($resolvedName, 80, '');
            }
            $locked->invite_token = Str::random(48);
            $locked->invite_status = LoveCouple::STATUS_PENDING;
            $locked->invited_at = now();
            $locked->save();

            $locked->notes()->create([
                'sender_user_id' => $actor->id,
                'sender_name' => $locked->partner_one_name,
                'type' => LoveNote::TYPE_SYSTEM,
                'message' => "Đã gửi lời mời ghép đôi tới {$targetEmail}. Đang chờ người thương xác nhận.",
                'is_read' => false,
            ]);

            return $locked->fresh();
        });

        $acceptUrl = route('love_counter.accept', ['token' => $updatedCouple->invite_token]);
        $mailSent = false;
        $mailWarning = null;

        try {
            PlatformSetting::applyMailRuntimeConfiguration();
            Mail::to($targetEmail)->send(new LoveCoupleInviteMail(
                $updatedCouple,
                $updatedCouple->partner_one_name,
                $acceptUrl
            ));
            $mailSent = true;
        } catch (Throwable $e) {
            Log::warning('LoveCounter invite email failed to dispatch', [
                'couple_id' => $updatedCouple->id,
                'target_email' => $targetEmail,
                'error' => $e->getMessage(),
            ]);
            $mailWarning = 'Chưa gửi được thư tự động lúc này, bạn có thể sao chép ngay đường link bên dưới để gửi cho người yêu qua Zalo.';
        }

        return [
            'couple' => $updatedCouple,
            'invite_url' => $acceptUrl,
            'mail_sent' => $mailSent,
            'mail_warning' => $mailWarning,
        ];
    }

    /**
     * Chấp nhận lời mời ghép đôi bằng mã token — đảm bảo đúng email được mời và 1 cặp duy nhất 2 email.
     */
    public function acceptInviteByToken(User $user, string $token): LoveCouple
    {
        $cleanToken = trim($token);
        if ($cleanToken === '') {
            throw ValidationException::withMessages([
                'token' => 'Liên kết lời mời ghép đôi không hợp lệ hoặc đã hết hạn.',
            ]);
        }

        $userEmail = $this->normalizeEmail((string) $user->email);

        $pairedCouple = DB::transaction(function () use ($user, $userEmail, $cleanToken): LoveCouple {
            /** @var LoveCouple|null $targetCouple */
            $targetCouple = LoveCouple::query()
                ->where('invite_token', $cleanToken)
                ->lockForUpdate()
                ->first();

            if ($targetCouple === null || $targetCouple->invite_status !== LoveCouple::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'token' => 'Lời mời ghép đôi không tồn tại, đã được hủy hoặc đã hoàn tất ghép đôi trước đó.',
                ]);
            }

            if ((int) $targetCouple->partner_one_user_id === (int) $user->id) {
                throw ValidationException::withMessages([
                    'token' => 'Bạn là người đã gửi lời mời này. Hãy gửi đường link cho người yêu để xác nhận.',
                ]);
            }

            $invitedEmail = $this->normalizeEmail((string) $targetCouple->partner_two_email);
            if ($invitedEmail === '' || $invitedEmail !== $userEmail) {
                throw ValidationException::withMessages([
                    'token' => 'Lời mời này được gửi riêng cho email '.$this->maskEmail($invitedEmail).'. Vui lòng đăng nhập đúng email đó để ghép đôi.',
                ]);
            }

            // Kiểm tra người nhận có đang ghép đôi chính thức với ai khác không
            $alreadyPairedElsewhere = LoveCouple::query()
                ->where('id', '!=', $targetCouple->id)
                ->where('invite_status', LoveCouple::STATUS_PAIRED)
                ->where(function ($query) use ($user, $userEmail): void {
                    $query->where('partner_one_user_id', $user->id)
                        ->orWhere('partner_two_user_id', $user->id)
                        ->orWhereRaw('LOWER(partner_one_email) = ?', [$userEmail])
                        ->orWhereRaw('LOWER(partner_two_email) = ?', [$userEmail]);
                })
                ->lockForUpdate()
                ->exists();

            if ($alreadyPairedElsewhere) {
                throw ValidationException::withMessages([
                    'token' => 'Email của bạn hiện đang kết nối với một người khác. Hãy hủy kết nối cũ trước khi đồng ý lời mời mới.',
                ]);
            }

            // Bảo toàn 100% dữ liệu cũ nếu người nhận đang có không gian solo/pending (tránh mất kỷ niệm khi 2 người giận nhau hủy rồi kết nối lại từ chiều ngược lại)
            $this->preserveAndMergeSoloCouplesInto($user, $targetCouple);

            $targetCouple->partner_two_user_id = $user->id;
            $targetCouple->partner_two_email = $userEmail;
            if ($targetCouple->partner_two_name === '' || $targetCouple->partner_two_name === 'Người thương') {
                $targetCouple->partner_two_name = $this->cleanPersonName((string) $user->name, 'Người thương');
            }
            if ($targetCouple->partner_two_avatar === null || str_starts_with($targetCouple->partner_two_avatar, self::ASSET_BASE)) {
                $targetCouple->partner_two_avatar = $this->resolveUserAvatarOrNull($user);
            }
            $targetCouple->partner_two_status = $targetCouple->partner_two_status ?: 'Đã kết nối cùng nhau';
            $targetCouple->invite_status = LoveCouple::STATUS_PAIRED;
            $targetCouple->paired_at = now();
            $targetCouple->invite_token = null;
            $settings = is_array($targetCouple->settings_json) ? $targetCouple->settings_json : [];
            $settings['setup_completed'] = true;
            $targetCouple->settings_json = $settings;
            $targetCouple->save();

            $targetCouple->notes()->create([
                'sender_user_id' => $user->id,
                'sender_name' => $targetCouple->partner_two_name,
                'type' => LoveNote::TYPE_SYSTEM,
                'message' => "{$targetCouple->partner_two_name} đã đồng ý kết nối! Từ giờ hai bạn cùng chia sẻ chung trang Đếm Ngày Yêu này.",
                'is_read' => false,
            ]);

            return $targetCouple->fresh();
        });

        $this->emailService->sendCouplePairedEmail($pairedCouple);

        return $pairedCouple;
    }

    /**
     * Hủy lời mời đang chờ xác nhận.
     */
    public function cancelPendingInvite(LoveCouple $couple, User $actor): LoveCouple
    {
        return DB::transaction(function () use ($couple, $actor): LoveCouple {
            /** @var LoveCouple $locked */
            $locked = LoveCouple::query()->whereKey($couple->id)->lockForUpdate()->firstOrFail();

            if ((int) $locked->partner_one_user_id !== (int) $actor->id) {
                throw ValidationException::withMessages([
                    'invite' => 'Chỉ người gửi lời mời mới có thể thu hồi lời mời này.',
                ]);
            }

            if ($locked->invite_status !== LoveCouple::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'invite' => 'Hiện không có lời mời ghép đôi nào đang chờ xác nhận.',
                ]);
            }

            $locked->partner_two_email = null;
            $locked->invite_token = null;
            $locked->invite_status = LoveCouple::STATUS_SOLO;
            $locked->invited_at = null;
            $locked->save();

            return $locked->fresh();
        });
    }

    /**
     * Hủy ghép đôi để giải phóng cả 2 địa chỉ email.
     */
    public function unpairCouple(LoveCouple $couple, User $actor): void
    {
        DB::transaction(function () use ($couple, $actor): void {
            /** @var LoveCouple $locked */
            $locked = LoveCouple::query()->whereKey($couple->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isMember($actor)) {
                throw ValidationException::withMessages([
                    'couple' => 'Bạn không có quyền thực hiện thao tác này.',
                ]);
            }

            if (! $locked->isPaired()) {
                throw ValidationException::withMessages([
                    'couple' => 'Không gian này hiện chưa ghép đôi với tài khoản thứ hai.',
                ]);
            }

            $actorName = $locked->slotForUser($actor) === 2
                ? $locked->partner_two_name
                : $locked->partner_one_name;

            $settings = is_array($locked->settings_json) ? $locked->settings_json : [];
            $settings['last_unpaired_partner'] = [
                'user_id' => $locked->partner_two_user_id,
                'email' => $locked->partner_two_email,
                'name' => $locked->partner_two_name,
                'unpaired_at' => now()->toIso8601String(),
            ];

            $locked->partner_two_user_id = null;
            $locked->partner_two_email = null;
            $locked->invite_token = null;
            $locked->invite_status = LoveCouple::STATUS_SOLO;
            $locked->invited_at = null;
            $locked->paired_at = null;
            $locked->settings_json = $settings;
            $locked->save();

            $locked->notes()->create([
                'sender_user_id' => $actor->id,
                'sender_name' => $actorName,
                'type' => LoveNote::TYPE_SYSTEM,
                'message' => "{$actorName} đã tạm ngắt kết nối hai tài khoản. Toàn bộ kỷ niệm, ảnh và sổ ước nguyện vẫn được lưu giữ nguyên vẹn để sau này kết nối lại.",
                'is_read' => false,
            ]);
        });
    }

    /**
     * Bảo toàn và gộp toàn bộ kỷ niệm, sự kiện, điều ước, tâm trạng & ảnh từ không gian solo/pending cũ của người nhận
     * vào không gian mới trước khi dọn vỏ rỗng — đảm bảo 2 người hủy kết nối rồi mời lại từ bất kỳ chiều nào cũng không mất dữ liệu.
     */
    protected function preserveAndMergeSoloCouplesInto(User $joiningUser, LoveCouple $targetCouple): void
    {
        $oldCouples = LoveCouple::query()
            ->where('id', '!=', $targetCouple->id)
            ->where('partner_one_user_id', $joiningUser->id)
            ->whereIn('invite_status', [LoveCouple::STATUS_SOLO, LoveCouple::STATUS_PENDING])
            ->lockForUpdate()
            ->get();

        if ($oldCouples->isEmpty()) {
            return;
        }

        $targetHasOwnContent = $targetCouple->memories()->exists()
            || $targetCouple->events()->exists()
            || $targetCouple->wishes()->exists();

        foreach ($oldCouples as $source) {
            $sourceSettings = is_array($source->settings_json) ? $source->settings_json : [];
            $lastUnpaired = is_array($sourceSettings['last_unpaired_partner'] ?? null)
                ? $sourceSettings['last_unpaired_partner']
                : [];
            $wasPreviouslyPairedTogether = (int) ($lastUnpaired['user_id'] ?? 0) === (int) $targetCouple->partner_one_user_id;

            // Khôi phục thông tin trang trí, ngày bắt đầu yêu & ảnh nếu không gian mới chưa có dữ liệu hoặc là tái hợp cùng cặp cũ
            if (! $targetHasOwnContent || $wasPreviouslyPairedTogether) {
                if ($wasPreviouslyPairedTogether && $source->start_date !== null) {
                    $targetCouple->start_date = $source->start_date;
                }
                if (empty($targetCouple->cover_photo_url) && ! empty($source->cover_photo_url)) {
                    $targetCouple->cover_photo_url = $source->cover_photo_url;
                }
                if (empty($targetCouple->polaroid_one_url) && ! empty($source->polaroid_one_url)) {
                    $targetCouple->polaroid_one_url = $source->polaroid_one_url;
                }
                if (empty($targetCouple->polaroid_two_url) && ! empty($source->polaroid_two_url)) {
                    $targetCouple->polaroid_two_url = $source->polaroid_two_url;
                }
                if (empty($targetCouple->today_moment_photo_url) && ! empty($source->today_moment_photo_url)) {
                    $targetCouple->today_moment_photo_url = $source->today_moment_photo_url;
                }
                if (empty($targetCouple->today_moment_caption) && ! empty($source->today_moment_caption)) {
                    $targetCouple->today_moment_caption = $source->today_moment_caption;
                }
                if (empty($targetCouple->love_note_content) && ! empty($source->love_note_content)) {
                    $targetCouple->love_note_content = $source->love_note_content;
                    $targetCouple->love_note_author = $source->love_note_author;
                }
                if (empty($targetCouple->milestone_photos_json) && ! empty($source->milestone_photos_json)) {
                    $targetCouple->milestone_photos_json = $source->milestone_photos_json;
                } elseif (is_array($source->milestone_photos_json) && is_array($targetCouple->milestone_photos_json)) {
                    $targetCouple->milestone_photos_json = array_merge($source->milestone_photos_json, $targetCouple->milestone_photos_json);
                }
                if ((int) $targetCouple->base_trips_count === 0 && (int) $source->base_trips_count > 0) {
                    $targetCouple->base_trips_count = $source->base_trips_count;
                }
                if ((int) $targetCouple->base_photos_count === 0 && (int) $source->base_photos_count > 0) {
                    $targetCouple->base_photos_count = $source->base_photos_count;
                }
                if ((int) $targetCouple->base_dates_count === 0 && (int) $source->base_dates_count > 0) {
                    $targetCouple->base_dates_count = $source->base_dates_count;
                }
                if ($wasPreviouslyPairedTogether && ! empty($source->accent_theme)) {
                    $targetCouple->accent_theme = $source->accent_theme;
                }
                if (empty($targetCouple->partner_two_birthday) && ! empty($source->partner_one_birthday)) {
                    $targetCouple->partner_two_birthday = $source->partner_one_birthday;
                }
                if (empty($targetCouple->partner_two_avatar) && ! empty($source->partner_one_avatar)) {
                    $targetCouple->partner_two_avatar = $source->partner_one_avatar;
                }
            }

            // Chuyển toàn bộ bản ghi kỷ niệm, sự kiện, điều ước, thông báo sang cặp đôi đích
            LoveMemory::query()->where('love_couple_id', $source->id)->update(['love_couple_id' => $targetCouple->id]);
            LoveEvent::query()->where('love_couple_id', $source->id)->update(['love_couple_id' => $targetCouple->id]);
            LoveWish::query()->where('love_couple_id', $source->id)->update(['love_couple_id' => $targetCouple->id]);
            LoveNote::query()->where('love_couple_id', $source->id)->update(['love_couple_id' => $targetCouple->id]);

            // Chuyển tâm trạng an toàn theo khóa duy nhất (love_couple_id, user_slot, mood_date)
            $sourceMoods = LoveMood::query()->where('love_couple_id', $source->id)->get();
            foreach ($sourceMoods as $mood) {
                // Nếu là cặp đôi tái hợp đảo vai (A từng là slot 1, nay là slot 2), đảo lại slot cho khớp người
                $mappedSlot = $wasPreviouslyPairedTogether
                    ? ((int) $mood->user_slot === 1 ? 2 : 1)
                    : (int) $mood->user_slot;

                $exists = LoveMood::query()
                    ->where('love_couple_id', $targetCouple->id)
                    ->where('user_slot', $mappedSlot)
                    ->whereDate('mood_date', $mood->mood_date)
                    ->exists();

                if (! $exists) {
                    $mood->love_couple_id = $targetCouple->id;
                    $mood->user_slot = $mappedSlot;
                    $mood->save();
                } else {
                    $mood->delete();
                }
            }

            $source->delete();
        }
    }

    /**
     * Cập nhật hồ sơ cặp đôi, ảnh bìa, cài đặt thẩm mỹ và con số thống kê nền.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateProfileAndSettings(LoveCouple $couple, array $data): LoveCouple
    {
        $fields = [
            'partner_one_name',
            'partner_one_nickname',
            'partner_one_birthday',
            'partner_one_status',
            'partner_two_name',
            'partner_two_nickname',
            'partner_two_birthday',
            'partner_two_status',
            'start_date',
            'today_moment_caption',
            'love_note_content',
            'love_note_author',
        ];

        foreach ($fields as $field) {
            if (array_key_exists($field, $data)) {
                $val = $data[$field];
                $couple->{$field} = is_string($val) ? trim($val) : $val;
            }
        }

        $imageFields = [
            'partner_one_avatar',
            'partner_two_avatar',
            'cover_photo_url',
            'polaroid_one_url',
            'polaroid_two_url',
            'today_moment_photo_url',
        ];

        foreach ($imageFields as $imgField) {
            if (array_key_exists($imgField, $data) && is_string($data[$imgField])) {
                $cleanUrl = $this->sanitizeImageUrl($data[$imgField]);
                if ($cleanUrl !== null) {
                    $couple->{$imgField} = $cleanUrl;
                }
            }
        }

        if (isset($data['accent_theme']) && in_array($data['accent_theme'], self::ALLOWED_THEMES, true)) {
            $couple->accent_theme = $data['accent_theme'];
        }

        if (array_key_exists('floating_hearts_enabled', $data)) {
            $couple->floating_hearts_enabled = (bool) $data['floating_hearts_enabled'];
        }

        if (isset($data['base_trips_count'])) {
            $couple->base_trips_count = max(0, min(9999, (int) $data['base_trips_count']));
        }
        if (isset($data['base_photos_count'])) {
            $couple->base_photos_count = max(0, min(999999, (int) $data['base_photos_count']));
        }
        if (isset($data['base_dates_count'])) {
            $couple->base_dates_count = max(0, min(9999, (int) $data['base_dates_count']));
        }

        if (isset($data['milestone_key'], $data['milestone_photo_url']) && is_string($data['milestone_photo_url'])) {
            $cleanMilestoneUrl = $this->sanitizeImageUrl($data['milestone_photo_url']);
            if ($cleanMilestoneUrl !== null) {
                $photos = is_array($couple->milestone_photos_json) ? $couple->milestone_photos_json : [];
                $key = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $data['milestone_key']);
                if ($key !== '') {
                    $photos[$key] = $cleanMilestoneUrl;
                    $couple->milestone_photos_json = $photos;
                }
            }
        }

        if (array_key_exists('onboarding_dismissed', $data)) {
            $settings = is_array($couple->settings_json) ? $couple->settings_json : [];
            $settings['setup_completed'] = true;
            $settings['onboarding_dismissed'] = (bool) $data['onboarding_dismissed'];
            $couple->settings_json = $settings;
        }

        if (isset($data['email_notifications']) && is_array($data['email_notifications'])) {
            $settings = is_array($couple->settings_json) ? $couple->settings_json : [];
            $currentEmailPrefs = $this->emailService->getEmailPreferences($couple);
            foreach (['enabled', 'direct_messages', 'events_and_milestones', 'warm_checkins'] as $prefKey) {
                if (array_key_exists($prefKey, $data['email_notifications'])) {
                    $currentEmailPrefs[$prefKey] = (bool) $data['email_notifications'][$prefKey];
                }
            }
            $settings['setup_completed'] = true;
            $settings['email_notifications'] = $currentEmailPrefs;
            $couple->settings_json = $settings;
        }

        $couple->save();

        return $couple->fresh();
    }

    /**
     * Cập nhật nhanh trạng thái cảm xúc của người đang thao tác.
     */
    public function updateStatus(LoveCouple $couple, User $user, string $status): LoveCouple
    {
        $slot = $couple->slotForUser($user);
        $cleanStatus = Str::limit(trim($status), 140, '');

        if ($slot === 2) {
            $couple->partner_two_status = $cleanStatus;
        } else {
            $couple->partner_one_status = $cleanStatus;
        }
        $couple->save();

        return $couple->fresh();
    }

    /**
     * Gửi nhanh lời nhắn hoặc thẻ yêu thương.
     */
    public function sendLoveNote(LoveCouple $couple, User $user, string $message, ?string $author = null, string $type = LoveNote::TYPE_NOTE): LoveNote
    {
        $slot = $couple->slotForUser($user);
        $defaultSender = $slot === 2 ? $couple->partner_two_name : $couple->partner_one_name;
        $cleanMessage = Str::limit(trim($message), 500, '');
        $cleanAuthor = trim((string) $author) !== '' ? Str::limit(trim((string) $author), 80, '') : 'Thương nhiều - '.$defaultSender;

        $couple->love_note_content = $cleanMessage;
        $couple->love_note_author = $cleanAuthor;
        $couple->save();

        $note = $couple->notes()->create([
            'sender_user_id' => $user->id,
            'sender_name' => $defaultSender,
            'type' => in_array($type, [LoveNote::TYPE_NOTE, LoveNote::TYPE_PING], true) ? $type : LoveNote::TYPE_NOTE,
            'message' => $cleanMessage,
            'is_read' => false,
        ]);

        $this->emailService->sendDirectLoveNoteEmail($couple, $user, $cleanMessage, $cleanAuthor);

        return $note;
    }

    /**
     * Tạo mới kỷ niệm.
     *
     * @param  array<string, mixed>  $data
     */
    public function storeMemory(LoveCouple $couple, User $user, array $data): LoveMemory
    {
        $hashtags = $this->normalizeHashtags($data['hashtags'] ?? []);
        $photoUrl = isset($data['photo_url']) && is_string($data['photo_url'])
            ? $this->sanitizeImageUrl($data['photo_url'])
            : null;

        return $couple->memories()->create([
            'created_by_user_id' => $user->id,
            'title' => Str::limit(trim((string) $data['title']), 160, ''),
            'memory_date' => $data['memory_date'],
            'category' => $data['category'],
            'content' => trim((string) $data['content']),
            'photo_url' => $photoUrl,
            'hashtags_json' => $hashtags,
            'likes_count' => 0,
            'liked_by_json' => [],
            'comments_json' => [],
        ]);
    }

    /**
     * Cập nhật kỷ niệm thuộc đúng cặp đôi.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateMemory(LoveCouple $couple, int $memoryId, array $data): LoveMemory
    {
        /** @var LoveMemory $memory */
        $memory = $couple->memories()->whereKey($memoryId)->firstOrFail();

        $memory->title = Str::limit(trim((string) $data['title']), 160, '');
        $memory->memory_date = $data['memory_date'];
        $memory->category = $data['category'];
        $memory->content = trim((string) $data['content']);

        if (isset($data['photo_url']) && is_string($data['photo_url'])) {
            $cleanUrl = $this->sanitizeImageUrl($data['photo_url']);
            if ($cleanUrl !== null) {
                $memory->photo_url = $cleanUrl;
            }
        }

        if (array_key_exists('hashtags', $data)) {
            $memory->hashtags_json = $this->normalizeHashtags($data['hashtags']);
        }

        $memory->save();

        return $memory->fresh();
    }

    public function deleteMemory(LoveCouple $couple, int $memoryId): void
    {
        $memory = $couple->memories()->whereKey($memoryId)->firstOrFail();
        $memory->delete();
    }

    public function toggleMemoryLike(LoveCouple $couple, User $user, int $memoryId): LoveMemory
    {
        /** @var LoveMemory $memory */
        $memory = $couple->memories()->whereKey($memoryId)->firstOrFail();
        $likedBy = is_array($memory->liked_by_json) ? array_values(array_map('intval', $memory->liked_by_json)) : [];
        $uid = (int) $user->id;

        if (in_array($uid, $likedBy, true)) {
            $likedBy = array_values(array_filter($likedBy, static fn (int $id): bool => $id !== $uid));
        } else {
            $likedBy[] = $uid;
        }

        $memory->liked_by_json = $likedBy;
        $memory->likes_count = count($likedBy);
        $memory->save();

        return $memory->fresh();
    }

    public function addMemoryComment(LoveCouple $couple, User $user, int $memoryId, string $text): LoveMemory
    {
        /** @var LoveMemory $memory */
        $memory = $couple->memories()->whereKey($memoryId)->firstOrFail();
        $comments = is_array($memory->comments_json) ? $memory->comments_json : [];
        $slot = $couple->slotForUser($user);
        $author = $slot === 2 ? $couple->partner_two_name : $couple->partner_one_name;

        $comments[] = [
            'id' => (string) Str::uuid(),
            'user_id' => (int) $user->id,
            'author' => $author,
            'text' => Str::limit(trim($text), 300, ''),
            'created_at' => now()->format('d.m.Y H:i'),
        ];

        $memory->comments_json = array_slice($comments, -50);
        $memory->save();

        return $memory->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function storeEvent(LoveCouple $couple, array $data): LoveEvent
    {
        return $couple->events()->create([
            'title' => Str::limit(trim((string) $data['title']), 140, ''),
            'event_date' => $data['event_date'],
            'is_recurring' => (bool) ($data['is_recurring'] ?? false),
            'theme_tone' => in_array($data['theme_tone'] ?? '', [LoveEvent::TONE_BLUSH, LoveEvent::TONE_SAGE], true)
                ? $data['theme_tone']
                : LoveEvent::TONE_BLUSH,
            'note' => isset($data['note']) ? Str::limit(trim((string) $data['note']), 255, '') : null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateEvent(LoveCouple $couple, int $eventId, array $data): LoveEvent
    {
        /** @var LoveEvent $event */
        $event = $couple->events()->whereKey($eventId)->firstOrFail();
        $event->title = Str::limit(trim((string) $data['title']), 140, '');
        $event->event_date = $data['event_date'];
        $event->is_recurring = (bool) ($data['is_recurring'] ?? false);
        $event->theme_tone = in_array($data['theme_tone'] ?? '', [LoveEvent::TONE_BLUSH, LoveEvent::TONE_SAGE], true)
            ? $data['theme_tone']
            : $event->theme_tone;
        $event->note = isset($data['note']) ? Str::limit(trim((string) $data['note']), 255, '') : null;
        $event->save();

        return $event->fresh();
    }

    public function deleteEvent(LoveCouple $couple, int $eventId): void
    {
        $couple->events()->whereKey($eventId)->firstOrFail()->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function storeWish(LoveCouple $couple, array $data): LoveWish
    {
        $maxOrder = (int) $couple->wishes()->max('sort_order');
        $isCompleted = (bool) ($data['is_completed'] ?? false);
        $photoUrl = isset($data['photo_url']) && is_string($data['photo_url'])
            ? $this->sanitizeImageUrl($data['photo_url'])
            : null;

        return $couple->wishes()->create([
            'title' => Str::limit(trim((string) $data['title']), 160, ''),
            'plan_note' => isset($data['plan_note']) && trim((string) $data['plan_note']) !== ''
                ? Str::limit(trim((string) $data['plan_note']), 120, '')
                : 'Đang lên kế hoạch',
            'is_completed' => $isCompleted,
            'completed_at' => $isCompleted ? now()->format('Y-m-d') : null,
            'photo_url' => $photoUrl,
            'sort_order' => $maxOrder + 1,
        ]);
    }

    /**
     * Đánh dấu hoàn thành / bỏ hoàn thành hoặc gắn ảnh cho điều ước.
     *
     * @param  array<string, mixed>  $data
     */
    public function toggleOrUpdateWish(LoveCouple $couple, int $wishId, array $data, ?User $actor = null): LoveWish
    {
        /** @var LoveWish $wish */
        $wish = $couple->wishes()->whereKey($wishId)->firstOrFail();
        $wasCompleted = (bool) $wish->is_completed;

        if (array_key_exists('is_completed', $data)) {
            $completed = (bool) $data['is_completed'];
            $wish->is_completed = $completed;
            $wish->completed_at = $completed ? ($wish->completed_at ?? now()) : null;
        }

        if (array_key_exists('photo_url', $data) && is_string($data['photo_url'])) {
            $cleanUrl = $this->sanitizeImageUrl($data['photo_url']);
            if ($cleanUrl !== null) {
                $wish->photo_url = $cleanUrl;
            }
        }

        if (isset($data['title']) && trim((string) $data['title']) !== '') {
            $wish->title = Str::limit(trim((string) $data['title']), 160, '');
        }

        if (isset($data['plan_note'])) {
            $wish->plan_note = Str::limit(trim((string) $data['plan_note']), 120, '');
        }

        $wish->save();
        $freshWish = $wish->fresh();

        if (! $wasCompleted && (bool) $freshWish->is_completed && $actor !== null) {
            $this->emailService->sendWishCompletedEmail($couple, $actor, $freshWish);
        }

        return $freshWish;
    }

    public function deleteWish(LoveCouple $couple, int $wishId): void
    {
        $couple->wishes()->whereKey($wishId)->firstOrFail()->delete();
    }

    /**
     * Ghi nhận tâm trạng trong ngày của thành viên hiện tại.
     */
    public function recordMood(LoveCouple $couple, User $user, int $score, string $label, ?string $note = null, ?string $date = null): LoveMood
    {
        $slot = $couple->slotForUser($user);
        $moodDate = $date !== null ? CarbonImmutable::parse($date)->format('Y-m-d') : CarbonImmutable::today()->format('Y-m-d');

        $existing = LoveMood::query()
            ->where('love_couple_id', $couple->id)
            ->where('user_slot', $slot)
            ->whereDate('mood_date', $moodDate)
            ->first();

        $attributes = [
            'score' => max(1, min(5, $score)),
            'mood_label' => Str::limit(trim($label), 60, ''),
            'note' => $note !== null ? Str::limit(trim($note), 200, '') : null,
        ];

        if ($existing !== null) {
            $existing->fill($attributes);
            $existing->save();

            return $existing->fresh();
        }

        return LoveMood::query()->create(array_merge([
            'love_couple_id' => $couple->id,
            'user_slot' => $slot,
            'mood_date' => $moodDate,
        ], $attributes));
    }

    /**
     * Tải ảnh thật lên Cloudflare R2 (có tự động fallback public disk an toàn).
     *
     * @return array{url: string, disk: string}
     */
    public function uploadCouplePhoto(LoveCouple $couple, UploadedFile $file): array
    {
        $result = $this->r2Storage->upload($file, "love-counter/couple-{$couple->id}");

        if (empty($result['success']) || empty($result['url'])) {
            throw ValidationException::withMessages([
                'photo' => 'Không thể tải ảnh lên lúc này. Vui lòng thử lại sau.',
            ]);
        }

        return [
            'url' => (string) $result['url'],
            'disk' => (string) ($result['disk'] ?? 'r2'),
        ];
    }

    /**
     * Xóa sạch dữ liệu kỷ niệm/sự kiện/ước nguyện/tâm trạng/ảnh để làm mới từ đầu (giữ tên, ngày yêu & kết nối 2 email).
     */
    public function resetSampleData(LoveCouple $couple, User $user): LoveCouple
    {
        return DB::transaction(function () use ($couple): LoveCouple {
            $couple->memories()->delete();
            $couple->events()->delete();
            $couple->wishes()->delete();
            $couple->moods()->delete();
            $couple->notes()->delete();

            $couple->cover_photo_url = null;
            $couple->polaroid_one_url = null;
            $couple->polaroid_two_url = null;
            $couple->today_moment_photo_url = null;
            $couple->today_moment_caption = null;
            $couple->love_note_content = null;
            $couple->love_note_author = null;
            $couple->partner_one_status = null;
            $couple->partner_two_status = null;
            $couple->accent_theme = LoveCouple::THEME_TERRACOTTA;
            $couple->floating_hearts_enabled = true;
            $couple->base_trips_count = 0;
            $couple->base_photos_count = 0;
            $couple->base_dates_count = 0;
            $couple->milestone_photos_json = [];
            $settings = is_array($couple->settings_json) ? $couple->settings_json : [];
            $settings['setup_completed'] = true;
            $settings['onboarding_dismissed'] = false;
            $couple->settings_json = $settings;
            $couple->save();

            return $couple->fresh();
        });
    }

    public function markNotificationsRead(LoveCouple $couple): void
    {
        $couple->notes()->where('is_read', false)->update(['is_read' => true]);
    }

    /**
     * Chuyển đổi toàn bộ trạng thái cặp đôi từ DB thành JSON chuẩn cho giao diện.
     *
     * @param  array<string, mixed>|null  $incomingInvite
     * @return array<string, mixed>
     */
    public function serializeCoupleState(LoveCouple $couple, User $user, ?array $incomingInvite = null): array
    {
        $couple->load([
            'memories' => static fn ($q) => $q->orderByDesc('memory_date')->orderByDesc('id'),
            'events' => static fn ($q) => $q->orderBy('event_date')->orderBy('id'),
            'wishes' => static fn ($q) => $q->orderBy('sort_order')->orderBy('id'),
            'moods' => static fn ($q) => $q->where('mood_date', '>=', CarbonImmutable::today()->subDays(13)->format('Y-m-d'))->orderBy('mood_date'),
            'notes' => static fn ($q) => $q->latest('id')->limit(15),
        ]);

        $today = CarbonImmutable::today();
        $startDate = $couple->start_date ? CarbonImmutable::parse($couple->start_date) : $today;
        $daysTogether = $startDate->greaterThan($today) ? 0 : (int) $startDate->diffInDays($today);
        $diff = $startDate->greaterThan($today) ? $today->diff($today) : $startDate->diff($today);

        $uid = (int) $user->id;
        $slot = $couple->slotForUser($user);

        $memories = $couple->memories->values()->map(function (LoveMemory $m, int $idx) use ($uid): array {
            $likedBy = is_array($m->liked_by_json) ? array_map('intval', $m->liked_by_json) : [];

            return [
                'id' => $m->id,
                'title' => $m->title,
                'memory_date' => $m->memory_date ? $m->memory_date->format('Y-m-d') : '',
                'memory_date_display' => $m->memory_date ? $m->memory_date->format('d.m.Y') : '',
                'category' => $m->category,
                'category_label' => $this->categoryLabel($m->category),
                'content' => $m->content,
                'photo_url' => $this->resolveAssetOrNull($m->photo_url),
                'hashtags' => is_array($m->hashtags_json) ? array_values($m->hashtags_json) : [],
                'likes_count' => (int) $m->likes_count,
                'liked_by_me' => in_array($uid, $likedBy, true),
                'comments' => is_array($m->comments_json) ? array_values($m->comments_json) : [],
                'polaroid' => $idx === 0,
            ];
        })->all();

        $events = $couple->events->map(function (LoveEvent $e) use ($today): array {
            $targetDate = CarbonImmutable::parse($e->event_date);
            if ($e->is_recurring && $targetDate->lessThan($today)) {
                $targetDate = $this->nextAnnualDate($targetDate, $today);
            }

            return $this->formatEventItem($e->id, $e->title, $targetDate, (bool) $e->is_recurring, (string) $e->theme_tone, (string) ($e->note ?? ''));
        })->sortBy('days_left')->values()->all();

        $wishes = $couple->wishes->map(function (LoveWish $w): array {
            return [
                'id' => $w->id,
                'title' => $w->title,
                'plan_note' => $w->plan_note ?: 'Đang lên kế hoạch',
                'is_completed' => (bool) $w->is_completed,
                'completed_at' => $w->completed_at ? $w->completed_at->format('Y-m-d') : null,
                'completed_at_display' => $w->completed_at ? $w->completed_at->format('d.m.Y') : null,
                'photo_url' => $w->photo_url ? $this->resolveAsset($w->photo_url, '') : null,
                'sort_order' => (int) $w->sort_order,
            ];
        })->values()->all();

        $moods = $this->buildMoodSeriesFromCollection($couple->moods->all(), $today);
        $milestonePhotos = is_array($couple->milestone_photos_json) ? $couple->milestone_photos_json : [];
        $milestones = $this->computeMilestones($startDate, $today, $milestonePhotos, false);

        $notifications = $couple->notes->map(static function (LoveNote $n): array {
            return [
                'id' => $n->id,
                'sender_name' => $n->sender_name,
                'type' => $n->type,
                'message' => $n->message,
                'is_read' => (bool) $n->is_read,
                'created_at_human' => $n->created_at ? $n->created_at->diffForHumans() : 'Vừa xong',
            ];
        })->values()->all();

        // Chèn 1 nhắc nhở cột mốc sắp tới ở đầu danh sách nếu chưa có
        array_unshift($notifications, [
            'id' => 0,
            'sender_name' => 'Nhắc mốc kỷ niệm',
            'type' => LoveNote::TYPE_SYSTEM,
            'message' => sprintf('Còn %d ngày nữa đến %s (%s)', $milestones['next']['days_left'], $milestones['next']['title'], $milestones['next']['date_short']),
            'is_read' => true,
            'created_at_human' => 'Tự động',
        ]);

        $tripMemories = $couple->memories->where('category', LoveMemory::CATEGORY_TRIP)->count();
        $dateMemories = $couple->memories->where('category', LoveMemory::CATEGORY_DATE)->count();
        $photoCount = $couple->memories->whereNotNull('photo_url')->count()
            + $couple->wishes->whereNotNull('photo_url')->count();

        $inviteUrl = ($couple->invite_status === LoveCouple::STATUS_PENDING && ! empty($couple->invite_token))
            ? route('love_counter.accept', ['token' => $couple->invite_token])
            : null;

        $settings = is_array($couple->settings_json) ? $couple->settings_json : [];

        return [
            'is_authenticated' => true,
            'is_demo' => false,
            'needs_setup' => false,
            'onboarding_dismissed' => (bool) ($settings['onboarding_dismissed'] ?? false),
            'current_user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'incoming_invite' => $incomingInvite,
            'couple' => [
                'id' => $couple->id,
                'current_slot' => $slot,
                'is_owner' => (int) $couple->partner_one_user_id === $uid,
                'invite_status' => $couple->invite_status,
                'invite_url' => $inviteUrl,
                'partner_one' => [
                    'name' => $couple->partner_one_name,
                    'nickname' => $couple->partner_one_nickname ?: $couple->partner_one_name,
                    'email' => $couple->partner_one_email,
                    'birthday' => $couple->partner_one_birthday ? $couple->partner_one_birthday->format('Y-m-d') : '',
                    'avatar' => $this->resolveAssetOrNull($couple->partner_one_avatar),
                    'status' => $couple->partner_one_status ?: '',
                ],
                'partner_two' => [
                    'name' => $couple->partner_two_name,
                    'nickname' => $couple->partner_two_nickname ?: $couple->partner_two_name,
                    'email' => $couple->partner_two_email,
                    'birthday' => $couple->partner_two_birthday ? $couple->partner_two_birthday->format('Y-m-d') : '',
                    'avatar' => $this->resolveAssetOrNull($couple->partner_two_avatar),
                    'status' => $couple->partner_two_status ?: '',
                ],
                'start_date' => $startDate->format('Y-m-d'),
                'start_date_display' => $startDate->format('d.m.Y'),
                'days_together' => $daysTogether,
                'breakdown' => [
                    'years' => (int) $diff->y,
                    'months' => (int) $diff->m,
                    'days' => (int) $diff->d,
                ],
                'cover_photo_url' => $this->resolveAssetOrNull($couple->cover_photo_url),
                'polaroid_one_url' => $this->resolveAssetOrNull($couple->polaroid_one_url),
                'polaroid_two_url' => $this->resolveAssetOrNull($couple->polaroid_two_url),
                'today_moment_photo_url' => $this->resolveAssetOrNull($couple->today_moment_photo_url),
                'today_moment_caption' => $couple->today_moment_caption ?: '',
                'love_note_content' => $couple->love_note_content ?: '',
                'love_note_author' => $couple->love_note_author ?: '',
                'accent_theme' => in_array($couple->accent_theme, self::ALLOWED_THEMES, true) ? $couple->accent_theme : LoveCouple::THEME_TERRACOTTA,
                'floating_hearts_enabled' => (bool) $couple->floating_hearts_enabled,
                'base_trips_count' => (int) $couple->base_trips_count,
                'base_photos_count' => (int) $couple->base_photos_count,
                'base_dates_count' => (int) $couple->base_dates_count,
                'email_notifications' => $this->emailService->getEmailPreferences($couple),
            ],
            'stats' => [
                'days_together' => $daysTogether,
                'trips_count' => (int) $couple->base_trips_count + $tripMemories,
                'photos_count' => (int) $couple->base_photos_count + $photoCount,
                'dates_count' => (int) $couple->base_dates_count + $dateMemories,
            ],
            'milestones' => $milestones,
            'memories' => $memories,
            'events' => $events,
            'wishes' => $wishes,
            'moods' => $moods,
            'notifications' => $notifications,
            'unread_notifications_count' => $couple->notes->where('is_read', false)->count(),
            'weather_hint' => $this->buildWarmWeatherHint(),
        ];
    }

    /**
     * Nạp dữ liệu khởi đầu ấm áp khi tạo không gian mới hoặc khôi phục dữ liệu mẫu.
     */
    protected function seedStarterRecords(LoveCouple $couple, User $user): void
    {
        $today = CarbonImmutable::today();
        $startDate = $couple->start_date ? CarbonImmutable::parse($couple->start_date) : $today->subYear();

        $memories = [
            [
                'title' => 'Chuyến đi Đà Lạt đầu tiên',
                'memory_date' => $today->subDays(48)->format('Y-m-d'),
                'category' => LoveMemory::CATEGORY_TRIP,
                'content' => 'Cùng nhau đón bình minh se lạnh, ăn bánh tráng nướng bên đồi thông và giữ ấm đôi bàn tay giữa sương sớm.',
                'photo_url' => self::ASSET_BASE.'memory-dalat.webp',
                'hashtags_json' => ['#DuLịch', '#ĐàLạt'],
            ],
            [
                'title' => 'Bữa tối ánh nến kỷ niệm',
                'memory_date' => $today->subDays(115)->format('Y-m-d'),
                'category' => LoveMemory::CATEGORY_MILESTONE,
                'content' => 'Một buổi tối lãng mạn, cảm ơn vì luôn ở bên và kiên nhẫn lắng nghe mọi điều nhỏ bé nhất.',
                'photo_url' => self::ASSET_BASE.'memory-dinner.webp',
                'hashtags_json' => ['#KỷNiệm', '#HẹnHò'],
            ],
            [
                'title' => 'Ngày đầu tiên gặp gỡ',
                'memory_date' => $startDate->format('Y-m-d'),
                'category' => LoveMemory::CATEGORY_DATE,
                'content' => 'Hẹn hò tại quán cà phê nhỏ ngập nắng sáng, bẽn lẽn nhìn nhau nhưng lại nhớ mãi đến tận hôm nay...',
                'photo_url' => self::ASSET_BASE.'memory-cafe.webp',
                'hashtags_json' => ['#HẹnHò', '#GặpGỡ'],
            ],
        ];

        foreach ($memories as $item) {
            $couple->memories()->create([
                'created_by_user_id' => $user->id,
                'title' => $item['title'],
                'memory_date' => $item['memory_date'],
                'category' => $item['category'],
                'content' => $item['content'],
                'photo_url' => $item['photo_url'],
                'hashtags_json' => $item['hashtags_json'],
                'likes_count' => 1,
                'liked_by_json' => [$user->id],
                'comments_json' => [],
            ]);
        }

        $couple->events()->createMany([
            [
                'title' => 'Sinh nhật người thương',
                'event_date' => $today->addDays(15)->format('Y-m-d'),
                'is_recurring' => true,
                'theme_tone' => LoveEvent::TONE_BLUSH,
                'note' => 'Chuẩn bị hoa tươi và một món quà thật bất ngờ.',
            ],
            [
                'title' => 'Chuyến đi Đà Lạt',
                'event_date' => $today->addDays(32)->format('Y-m-d'),
                'is_recurring' => false,
                'theme_tone' => LoveEvent::TONE_SAGE,
                'note' => 'Đón bình minh sương sớm và dạo phố đêm.',
            ],
            [
                'title' => 'Kỷ niệm ngày yêu nhau',
                'event_date' => $this->nextAnnualDate($startDate, $today)->format('Y-m-d'),
                'is_recurring' => true,
                'theme_tone' => LoveEvent::TONE_BLUSH,
                'note' => 'Cùng nhìn lại chặng đường đã đi qua.',
            ],
        ]);

        $couple->wishes()->createMany([
            [
                'title' => 'Đón hoàng hôn Phú Quốc',
                'plan_note' => 'Chuyến biển đầu tiên',
                'is_completed' => true,
                'completed_at' => $today->subDays(180)->format('Y-m-d'),
                'photo_url' => self::ASSET_BASE.'memory-phuquoc.webp',
                'sort_order' => 1,
            ],
            [
                'title' => 'Cùng đi xem concert nhạc',
                'plan_note' => 'Đêm nhạc ngoài trời',
                'is_completed' => true,
                'completed_at' => $today->subDays(90)->format('Y-m-d'),
                'photo_url' => null,
                'sort_order' => 2,
            ],
            [
                'title' => 'Học làm gốm cùng nhau',
                'plan_note' => 'Đang lên kế hoạch',
                'is_completed' => false,
                'completed_at' => null,
                'photo_url' => null,
                'sort_order' => 3,
            ],
            [
                'title' => 'Chinh phục Fansipan',
                'plan_note' => 'Dự định năm tới',
                'is_completed' => false,
                'completed_at' => null,
                'photo_url' => null,
                'sort_order' => 4,
            ],
        ]);

        $demoMoods = $this->buildDemoMoodSeries($today);
        foreach ($demoMoods as $row) {
            $couple->moods()->create([
                'user_slot' => 1,
                'mood_date' => $row['date'],
                'score' => $row['p1_score'],
                'mood_label' => $row['p1_label'],
            ]);
            $couple->moods()->create([
                'user_slot' => 2,
                'mood_date' => $row['date'],
                'score' => $row['p2_score'],
                'mood_label' => $row['p2_label'],
            ]);
        }
    }

    /**
     * Tính toán tự động cột mốc sắp tới và dòng thời gian các mốc đã đi qua theo ngày bắt đầu yêu.
     *
     * @param  array<string, string>  $milestonePhotos
     * @return array{next: array<string, mixed>, past: list<array<string, mixed>>, upcoming_list: list<array<string, mixed>>}
     */
    protected function computeMilestones(CarbonImmutable $startDate, CarbonImmutable $today, array $milestonePhotos, bool $useDemoPhotos = false): array
    {
        $daysTogether = $startDate->greaterThan($today) ? 0 : (int) $startDate->diffInDays($today);

        $candidates = [
            ['key' => '1', 'days' => 1, 'title' => 'Ngày đầu bên nhau', 'note' => 'Chương đầu tiên trong cuốn nhật ký yêu thương của hai bạn.', 'default_photo' => self::ASSET_BASE.'memory-cafe.webp'],
            ['key' => '100', 'days' => 100, 'title' => 'Kỷ niệm 100 ngày', 'note' => 'Trăm ngày đầu tiên ngọt ngào và bẽn lẽn.', 'default_photo' => self::ASSET_BASE.'memory-cafe.webp'],
            ['key' => '200', 'days' => 200, 'title' => 'Kỷ niệm 200 ngày', 'note' => 'Hai trăm ngày quen dần nhịp sống có nhau.', 'default_photo' => self::ASSET_BASE.'couple-icecream.webp'],
            ['key' => '365', 'days' => 365, 'title' => 'Kỷ niệm 1 năm', 'note' => 'Trọn bốn mùa xuân hạ thu đông tay trong tay.', 'default_photo' => self::ASSET_BASE.'couple-flowers.webp'],
            ['key' => '500', 'days' => 500, 'title' => 'Kỷ niệm 500 ngày', 'note' => 'Một buổi tối ấm áp đáng nhớ bên ánh nến.', 'default_photo' => self::ASSET_BASE.'memory-dinner.webp'],
            ['key' => '730', 'days' => 730, 'title' => 'Kỷ niệm 2 năm', 'note' => 'Thêm thấu hiểu, thêm bình yên mỗi ngày.', 'default_photo' => self::ASSET_BASE.'memory-phuquoc.webp'],
            ['key' => '1000', 'days' => 1000, 'title' => 'Kỷ niệm 1.000 ngày', 'note' => 'Cột mốc nghìn ngày đáng tự hào của hai đứa.', 'default_photo' => self::ASSET_BASE.'memory-dalat.webp'],
            ['key' => '1095', 'days' => 1095, 'title' => 'Kỷ niệm 3 năm', 'note' => 'Ba năm đồng hành qua những chuyến đi thật đẹp.', 'default_photo' => self::ASSET_BASE.'couple-hero.webp'],
            ['key' => '1300', 'days' => 1300, 'title' => 'Kỷ niệm 1.300 ngày', 'note' => 'Cột mốc tròn đầy sắp gõ cửa yêu thương.', 'default_photo' => self::ASSET_BASE.'couple-flowers.webp'],
            ['key' => '1461', 'days' => 1461, 'title' => 'Kỷ niệm 4 năm', 'note' => 'Bốn năm bên nhau bền bỉ và dịu dàng.', 'default_photo' => self::ASSET_BASE.'couple-hero.webp'],
            ['key' => '1500', 'days' => 1500, 'title' => 'Kỷ niệm 1.500 ngày', 'note' => 'Hành trình một nghìn rưỡi ngày yêu thương.', 'default_photo' => self::ASSET_BASE.'memory-dalat.webp'],
            ['key' => '1826', 'days' => 1826, 'title' => 'Kỷ niệm 5 năm', 'note' => 'Nửa thập kỷ cùng chung một mái nhà nhỏ.', 'default_photo' => self::ASSET_BASE.'memory-dinner.webp'],
            ['key' => '2000', 'days' => 2000, 'title' => 'Kỷ niệm 2.000 ngày', 'note' => 'Hai nghìn ngày viết tiếp câu chuyện trọn đời.', 'default_photo' => self::ASSET_BASE.'memory-phuquoc.webp'],
            ['key' => '2500', 'days' => 2500, 'title' => 'Kỷ niệm 2.500 ngày', 'note' => 'Tình yêu chín muồi và tĩnh tại qua năm tháng.', 'default_photo' => self::ASSET_BASE.'couple-hero.webp'],
            ['key' => '3000', 'days' => 3000, 'title' => 'Kỷ niệm 3.000 ngày', 'note' => 'Ba nghìn ngày bình yên cạnh nhau.', 'default_photo' => self::ASSET_BASE.'couple-flowers.webp'],
        ];

        // Nếu số ngày vượt quá 3.000 ngày, tự động sinh thêm mốc kế tiếp làm tròn mỗi 500 ngày
        if ($daysTogether >= 3000) {
            $nextStep = (int) (ceil(($daysTogether + 1) / 500) * 500);
            $candidates[] = [
                'key' => (string) $nextStep,
                'days' => $nextStep,
                'title' => 'Kỷ niệm '.number_format($nextStep, 0, ',', '.').' ngày',
                'note' => 'Mốc kỷ niệm đặc biệt phía trước của hai bạn.',
                'default_photo' => self::ASSET_BASE.'couple-hero.webp',
            ];
        }

        $past = [];
        $upcoming = [];

        foreach ($candidates as $item) {
            $targetDate = $startDate->addDays($item['days']);
            $photo = isset($milestonePhotos[$item['key']])
                ? $this->resolveAssetOrNull($milestonePhotos[$item['key']])
                : ($useDemoPhotos ? $item['default_photo'] : null);

            $entry = [
                'key' => $item['key'],
                'days' => $item['days'],
                'title' => $item['title'],
                'note' => $item['note'],
                'date_iso' => $targetDate->format('Y-m-d'),
                'date_display' => $targetDate->format('d.m.Y'),
                'date_short' => $targetDate->format('d/m'),
                'photo_url' => $photo,
            ];

            if ($daysTogether >= $item['days']) {
                $past[] = $entry;
            } else {
                $daysLeft = max(1, $item['days'] - $daysTogether);
                $barTarget = max($item['days'], 100);
                $progress = min(99, max(6, (int) round(($daysTogether / $barTarget) * 100)));
                $entry['days_left'] = $daysLeft;
                $entry['progress_percent'] = $progress;
                $entry['scale_end_label'] = number_format($barTarget, 0, ',', '.').' ngày';
                $upcoming[] = $entry;
            }
        }

        $next = $upcoming[0] ?? [
            'key' => '100',
            'days' => 100,
            'title' => 'Kỷ niệm 100 ngày',
            'note' => 'Cột mốc đầu tiên sắp tới.',
            'date_iso' => $today->addDays(10)->format('Y-m-d'),
            'date_display' => $today->addDays(10)->format('d.m.Y'),
            'date_short' => $today->addDays(10)->format('d/m'),
            'days_left' => 10,
            'progress_percent' => 80,
            'scale_end_label' => '100 ngày',
            'photo_url' => $useDemoPhotos ? self::ASSET_BASE.'couple-hero.webp' : null,
        ];

        // Scale cuối của thẻ "Cột mốc sắp tới" trên Trang chủ làm tròn đẹp (1.500 ngày / 2.000 ngày...)
        $scaleTarget = $next['days'] <= 500 ? 500
            : ($next['days'] <= 1000 ? 1000
                : ($next['days'] <= 1500 ? 1500
                    : (int) (ceil($next['days'] / 500) * 500)));
        $next['scale_end_label'] = number_format($scaleTarget, 0, ',', '.').' ngày';
        $next['progress_percent'] = min(98, max(8, (int) round(($daysTogether / max(1, $scaleTarget)) * 100)));

        return [
            'next' => $next,
            'past' => array_reverse($past),
            'upcoming_list' => array_slice($upcoming, 0, 4),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatEventItem(int $id, string $title, CarbonImmutable $targetDate, bool $isRecurring, string $tone, string $note): array
    {
        $today = CarbonImmutable::today();
        $daysLeft = (int) $today->diffInDays($targetDate, false);
        $progress = $daysLeft <= 0
            ? 100
            : min(96, max(12, (int) round((1 - min($daysLeft, 180) / 180) * 100)));

        return [
            'id' => $id,
            'title' => $title,
            'event_date' => $targetDate->format('Y-m-d'),
            'event_date_display' => $targetDate->format('d.m.Y'),
            'days_left' => max(0, $daysLeft),
            'days_left_label' => $daysLeft <= 0 ? 'Hôm nay' : 'Còn '.$daysLeft.' ngày',
            'is_recurring' => $isRecurring,
            'theme_tone' => $tone === LoveEvent::TONE_SAGE ? LoveEvent::TONE_SAGE : LoveEvent::TONE_BLUSH,
            'note' => $note,
            'progress_percent' => $progress,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function buildDemoMoodSeries(CarbonImmutable $today): array
    {
        $pattern = [
            ['p1_score' => 4, 'p1_label' => 'Bình yên', 'p2_score' => 3, 'p2_label' => 'Đang nhớ nhau'],
            ['p1_score' => 3, 'p1_label' => 'Đang nhớ nhau', 'p2_score' => 4, 'p2_label' => 'Bình yên'],
            ['p1_score' => 5, 'p1_label' => 'Rất hạnh phúc', 'p2_score' => 4, 'p2_label' => 'Bình yên'],
            ['p1_score' => 4, 'p1_label' => 'Bình yên', 'p2_score' => 5, 'p2_label' => 'Rất hạnh phúc'],
            ['p1_score' => 4, 'p1_label' => 'Bình yên', 'p2_score' => 3, 'p2_label' => 'Hơi bận rộn'],
            ['p1_score' => 5, 'p1_label' => 'Rất hạnh phúc', 'p2_score' => 4, 'p2_label' => 'Bình yên'],
            ['p1_score' => 5, 'p1_label' => 'Rất hạnh phúc', 'p2_score' => 5, 'p2_label' => 'Rất hạnh phúc'],
        ];

        $series = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = $today->subDays($i);
            $p = $pattern[6 - $i];
            $series[] = [
                'date' => $day->format('Y-m-d'),
                'date_short' => $day->format('d/m'),
                'p1_score' => $p['p1_score'],
                'p1_label' => $p['p1_label'],
                'p2_score' => $p['p2_score'],
                'p2_label' => $p['p2_label'],
            ];
        }

        return $series;
    }

    /**
     * @param  list<LoveMood>  $rows
     * @return list<array<string, mixed>>
     */
    protected function buildMoodSeriesFromCollection(array $rows, CarbonImmutable $today): array
    {
        if ($rows === []) {
            return [];
        }

        $indexed = [];
        foreach ($rows as $row) {
            $d = $row->mood_date ? $row->mood_date->format('Y-m-d') : '';
            if ($d !== '') {
                $indexed[$d][(int) $row->user_slot] = [
                    'score' => (int) $row->score,
                    'label' => $row->mood_label,
                ];
            }
        }

        $series = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = $today->subDays($i);
            $iso = $day->format('Y-m-d');

            $p1 = $indexed[$iso][1] ?? ['score' => null, 'label' => 'Chưa ghi'];
            $p2 = $indexed[$iso][2] ?? ['score' => null, 'label' => 'Chưa ghi'];

            $series[] = [
                'date' => $iso,
                'date_short' => $day->format('d/m'),
                'p1_score' => $p1['score'],
                'p1_label' => $p1['label'],
                'p2_score' => $p2['score'],
                'p2_label' => $p2['label'],
            ];
        }

        return $series;
    }

    /**
     * @return array{temp: string, summary: string}
     */
    protected function buildWarmWeatherHint(): array
    {
        $month = (int) now()->month;
        if (in_array($month, [11, 12, 1, 2], true)) {
            return ['temp' => '22°C', 'summary' => 'Trời se lạnh, nhớ mặc ấm nhé'];
        }
        if (in_array($month, [3, 4, 5], true)) {
            return ['temp' => '26°C', 'summary' => 'Nắng dịu nhẹ, hợp đi dạo cùng nhau'];
        }
        if (in_array($month, [6, 7, 8], true)) {
            return ['temp' => '30°C', 'summary' => 'Trời ấm nắng, nhớ uống đủ nước nhé'];
        }

        return ['temp' => '24°C', 'summary' => 'Gió thu mát lành, nhớ giữ ấm buổi tối'];
    }

    protected function nextAnnualDate(CarbonImmutable $origin, CarbonImmutable $today): CarbonImmutable
    {
        $candidate = CarbonImmutable::create($today->year, $origin->month, min($origin->day, CarbonImmutable::create($today->year, $origin->month, 1)->daysInMonth));
        if ($candidate->lessThan($today)) {
            $nextYear = $today->year + 1;
            $candidate = CarbonImmutable::create($nextYear, $origin->month, min($origin->day, CarbonImmutable::create($nextYear, $origin->month, 1)->daysInMonth));
        }

        return $candidate;
    }

    protected function categoryLabel(string $category): string
    {
        return match ($category) {
            LoveMemory::CATEGORY_TRIP => 'Chuyến đi',
            LoveMemory::CATEGORY_MILESTONE => 'Cột mốc',
            default => 'Hẹn hò',
        };
    }

    /**
     * @return list<string>
     */
    protected function normalizeHashtags(mixed $raw): array
    {
        if (is_string($raw)) {
            $items = preg_split('/[\s,;]+/u', trim($raw)) ?: [];
        } elseif (is_array($raw)) {
            $items = $raw;
        } else {
            return [];
        }

        $clean = [];
        foreach ($items as $tag) {
            $t = trim((string) $tag);
            $t = ltrim($t, '#');
            $t = preg_replace('/[^\p{L}\p{N}_]/u', '', $t) ?? '';
            if ($t !== '') {
                $clean[] = '#'.Str::limit($t, 28, '');
            }
        }

        return array_values(array_slice(array_unique($clean), 0, 5));
    }

    protected function sanitizeImageUrl(string $url): ?string
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return null;
        }

        if (str_starts_with($trimmed, '/assets/') || str_starts_with($trimmed, '/storage/')) {
            return Str::limit($trimmed, 255, '');
        }

        $parsed = parse_url($trimmed);
        if (! is_array($parsed) || empty($parsed['scheme']) || empty($parsed['host'])) {
            return null;
        }

        if (! in_array(strtolower((string) $parsed['scheme']), ['http', 'https'], true)) {
            return null;
        }

        $allowedHosts = array_filter([
            parse_url((string) config('app.url', ''), PHP_URL_HOST),
            parse_url((string) $this->r2Storage->getPublicUrl(), PHP_URL_HOST),
            'media.mayhen.vn',
            'mayhen.vn',
            'localhost',
            '127.0.0.1',
        ]);

        $host = strtolower((string) $parsed['host']);
        foreach ($allowedHosts as $allowed) {
            if (strtolower((string) $allowed) === $host) {
                return Str::limit($trimmed, 255, '');
            }
        }

        return null;
    }

    protected function resolveAssetOrNull(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $clean = $this->sanitizeImageUrl($value);
        if ($clean === null || str_starts_with($clean, self::ASSET_BASE)) {
            return null;
        }

        return $clean;
    }

    protected function resolveUserAvatarOrNull(User $user): ?string
    {
        if (! empty($user->avatar) && is_string($user->avatar)) {
            $safe = $this->sanitizeImageUrl($user->avatar);
            if ($safe !== null && ! str_starts_with($safe, self::ASSET_BASE)) {
                return $safe;
            }
        }

        return null;
    }

    protected function resolveAsset(?string $value, string $fallback): string
    {
        if ($value === null || trim($value) === '') {
            return $fallback;
        }

        return $this->sanitizeImageUrl($value) ?? $fallback;
    }

    protected function resolveUserAvatar(User $user, string $fallback): string
    {
        if (! empty($user->avatar) && is_string($user->avatar)) {
            $safe = $this->sanitizeImageUrl($user->avatar);
            if ($safe !== null) {
                return $safe;
            }
        }

        return $fallback;
    }

    protected function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email), 'UTF-8');
    }

    protected function cleanPersonName(string $name, string $fallback): string
    {
        $clean = trim($name);

        return $clean !== '' ? Str::limit($clean, 80, '') : $fallback;
    }

    protected function maskEmail(string $email): string
    {
        if (! str_contains($email, '@')) {
            return $email;
        }

        [$local, $domain] = explode('@', $email, 2);
        $visible = mb_substr($local, 0, min(2, mb_strlen($local, 'UTF-8')), 'UTF-8');

        return $visible.'***@'.$domain;
    }
}
