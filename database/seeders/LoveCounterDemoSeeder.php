<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\LoveCouple;
use App\Models\LoveEvent;
use App\Models\LoveMemory;
use App\Models\LoveNote;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

class LoveCounterDemoSeeder extends Seeder
{
    private const SOURCE_DIR = 'assets/client/images/love-counter';

    private const ASSET_BASE = '/storage/love-counter/demo/';

    /**
     * @var list<string>
     */
    private const DEMO_IMAGES = [
        'avatar-him.webp',
        'avatar-her.webp',
        'couple-hero.webp',
        'couple-flowers.webp',
        'couple-icecream.webp',
        'memory-cafe.webp',
        'memory-dalat.webp',
        'memory-dinner.webp',
        'memory-phuquoc.webp',
    ];

    public function run(): void
    {
        $this->publishDemoImages();

        DB::transaction(function (): void {
            $today = CarbonImmutable::today();
            $startDate = CarbonImmutable::parse('2023-02-14');

            $partnerOne = User::updateOrCreate(
                ['email' => 'duyanh.love@mayhen.vn'],
                [
                    'name' => 'Duy Anh',
                    'password' => Hash::make('Mayhen@2026'),
                    'role' => 'customer',
                    'avatar' => self::ASSET_BASE.'avatar-him.webp',
                    'email_verified_at' => now(),
                ]
            );

            $partnerTwo = User::updateOrCreate(
                ['email' => 'khanhlinh.love@mayhen.vn'],
                [
                    'name' => 'Khánh Linh',
                    'password' => Hash::make('Mayhen@2026'),
                    'role' => 'customer',
                    'avatar' => self::ASSET_BASE.'avatar-her.webp',
                    'email_verified_at' => now(),
                ]
            );

            $couple = LoveCouple::updateOrCreate(
                ['partner_one_user_id' => $partnerOne->id],
                [
                    'partner_one_email' => $partnerOne->email,
                    'partner_one_name' => 'Duy Anh',
                    'partner_one_nickname' => 'Anh',
                    'partner_one_birthday' => '1997-08-19',
                    'partner_one_avatar' => self::ASSET_BASE.'avatar-him.webp',
                    'partner_one_status' => 'Đang đếm ngược đến chuyến Đà Lạt cùng em',

                    'partner_two_user_id' => $partnerTwo->id,
                    'partner_two_email' => $partnerTwo->email,
                    'partner_two_name' => 'Khánh Linh',
                    'partner_two_nickname' => 'Em',
                    'partner_two_birthday' => '1999-12-27',
                    'partner_two_avatar' => self::ASSET_BASE.'avatar-her.webp',
                    'partner_two_status' => 'Hôm nay thật dịu dàng và nhiều nắng',

                    'invite_token' => null,
                    'invite_status' => LoveCouple::STATUS_PAIRED,
                    'invited_at' => $today->subDays(90),
                    'paired_at' => $today->subDays(90),

                    'start_date' => $startDate->format('Y-m-d'),
                    'cover_photo_url' => self::ASSET_BASE.'couple-hero.webp',
                    'polaroid_one_url' => self::ASSET_BASE.'couple-hero.webp',
                    'polaroid_two_url' => self::ASSET_BASE.'couple-flowers.webp',
                    'today_moment_photo_url' => self::ASSET_BASE.'couple-icecream.webp',
                    'today_moment_caption' => 'Chiều gió se lạnh đi ăn kem ven hồ Tây, kể nhau nghe đủ chuyện nhỏ xíu cả tuần qua.',

                    'love_note_content' => 'Cảm ơn anh vì hơn ba năm qua luôn kiên nhẫn, dịu dàng và giữ ấm tay em mỗi mùa đông. Hôm nay đi làm nhớ ăn trưa đầy đủ nhé!',
                    'love_note_author' => 'Thương anh nhiều — Linh',

                    'accent_theme' => LoveCouple::THEME_TERRACOTTA,
                    'floating_hearts_enabled' => true,

                    'base_trips_count' => 12,
                    'base_photos_count' => 486,
                    'base_dates_count' => 94,

                    'milestone_photos_json' => [
                        '100' => self::ASSET_BASE.'memory-cafe.webp',
                        '365' => self::ASSET_BASE.'couple-flowers.webp',
                        '500' => self::ASSET_BASE.'memory-dinner.webp',
                        '1000' => self::ASSET_BASE.'memory-dalat.webp',
                    ],
                    'settings_json' => [
                        'setup_completed' => true,
                        'onboarding_dismissed' => true,
                        'email_notifications' => true,
                        'demo_seeded' => true,
                    ],
                ]
            );

            // Làm mới dữ liệu con của riêng cặp demo này để chạy lại seeder luôn sạch đẹp
            $couple->memories()->delete();
            $couple->events()->delete();
            $couple->wishes()->delete();
            $couple->moods()->delete();
            $couple->notes()->delete();

            // 1. 8 Kỷ niệm tình yêu đẹp đầy đủ ảnh, hashtags, thích & bình luận qua lại
            $memories = [
                [
                    'created_by_user_id' => $partnerOne->id,
                    'title' => 'Chuyến đi Đà Lạt săn mây đầu tiên',
                    'memory_date' => '2025-11-24',
                    'category' => LoveMemory::CATEGORY_TRIP,
                    'content' => '5 giờ sáng trời se lạnh 14 độ, hai đứa khoác áo len đứng trên đồi thông nhìn biển mây trôi chậm. Ăn bánh tráng nướng nóng hổi và uống sữa đậu nành ấm áp bên nhau.',
                    'photo_url' => self::ASSET_BASE.'memory-dalat.webp',
                    'hashtags_json' => ['#DuLịch', '#ĐàLạt', '#SănMây'],
                    'likes_count' => 2,
                    'liked_by_json' => [$partnerOne->id, $partnerTwo->id],
                    'comments_json' => [
                        ['id' => 'c1', 'author' => 'Khánh Linh', 'text' => 'Sáng hôm đó lạnh mà vui nhất luôn, muốn quay lại quá!', 'created_at' => '25.11.2025'],
                        ['id' => 'c2', 'author' => 'Duy Anh', 'text' => 'Tháng sau mình lại đặt đúng căn homestay đồi thông nhé.', 'created_at' => '25.11.2025'],
                    ],
                ],
                [
                    'created_by_user_id' => $partnerTwo->id,
                    'title' => 'Chiều ăn kem ốc quế ven hồ Tây',
                    'memory_date' => '2025-10-18',
                    'category' => LoveMemory::CATEGORY_DATE,
                    'content' => 'Tan làm sớm một buổi chiều thu dịu mát, hai đứa mua hai cây kem rồi đi bộ dọc con đường ven hồ ngắm hoàng hôn dần buông.',
                    'photo_url' => self::ASSET_BASE.'couple-icecream.webp',
                    'hashtags_json' => ['#HẹnHò', '#HàNội', '#MùaThu'],
                    'likes_count' => 2,
                    'liked_by_json' => [$partnerOne->id, $partnerTwo->id],
                    'comments_json' => [
                        ['id' => 'c3', 'author' => 'Duy Anh', 'text' => 'Tấm ảnh này em cười tươi cực kỳ.', 'created_at' => '18.10.2025'],
                    ],
                ],
                [
                    'created_by_user_id' => $partnerOne->id,
                    'title' => 'Kỷ niệm 1.000 ngày bên nhau',
                    'memory_date' => '2025-11-10',
                    'category' => LoveMemory::CATEGORY_MILESTONE,
                    'content' => 'Một nghìn ngày đồng hành qua đủ nắng mưa, công việc bận rộn nhưng tối nào cũng dành cho nhau vài phút hỏi thăm và lắng nghe.',
                    'photo_url' => self::ASSET_BASE.'couple-hero.webp',
                    'hashtags_json' => ['#1000Ngày', '#KỷNiệm'],
                    'likes_count' => 2,
                    'liked_by_json' => [$partnerOne->id, $partnerTwo->id],
                    'comments_json' => [
                        ['id' => 'c4', 'author' => 'Khánh Linh', 'text' => 'Cảm ơn anh vì 1.000 ngày bình yên nhất.', 'created_at' => '10.11.2025'],
                    ],
                ],
                [
                    'created_by_user_id' => $partnerTwo->id,
                    'title' => 'Dạo chơi đồng hoa nắng sớm kỷ niệm 2 năm',
                    'memory_date' => '2025-02-14',
                    'category' => LoveMemory::CATEGORY_MILESTONE,
                    'content' => 'Hai năm trôi qua nhẹ tênh như một cái chớp mắt. Bó hoa nhỏ, chút nắng sớm dịu dàng và lời hứa vẫn luôn nắm tay nhau thật chặt.',
                    'photo_url' => self::ASSET_BASE.'couple-flowers.webp',
                    'hashtags_json' => ['#2Năm', '#Valentine', '#KỷNiệm'],
                    'likes_count' => 2,
                    'liked_by_json' => [$partnerOne->id, $partnerTwo->id],
                    'comments_json' => [],
                ],
                [
                    'created_by_user_id' => $partnerOne->id,
                    'title' => 'Bữa tối ánh nến kỷ niệm 500 ngày',
                    'memory_date' => '2024-06-28',
                    'category' => LoveMemory::CATEGORY_MILESTONE,
                    'content' => 'Tự tay chuẩn bị mỳ Ý, nến thơm và bản nhạc jazz dịu nhẹ trong căn bếp nhỏ. Không cần nhà hàng cầu kỳ vẫn thấy trọn vẹn hạnh phúc.',
                    'photo_url' => self::ASSET_BASE.'memory-dinner.webp',
                    'hashtags_json' => ['#500Ngày', '#HẹnHò', '#ÁnhNến'],
                    'likes_count' => 2,
                    'liked_by_json' => [$partnerOne->id, $partnerTwo->id],
                    'comments_json' => [
                        ['id' => 'c5', 'author' => 'Khánh Linh', 'text' => 'Đầu bếp Duy Anh chấm 10/10 điểm luôn!', 'created_at' => '29.06.2024'],
                    ],
                ],
                [
                    'created_by_user_id' => $partnerTwo->id,
                    'title' => 'Đón hoàng hôn biển Phú Quốc',
                    'memory_date' => '2024-04-12',
                    'category' => LoveMemory::CATEGORY_TRIP,
                    'content' => 'Chuyến đi biển xa đầu tiên của cả hai. Đứng nghe tiếng sóng êm và nhìn bầu trời chuyển sang sắc hồng san hô tuyệt đẹp.',
                    'photo_url' => self::ASSET_BASE.'memory-phuquoc.webp',
                    'hashtags_json' => ['#DuLịch', '#PhúQuốc', '#HoàngHôn'],
                    'likes_count' => 2,
                    'liked_by_json' => [$partnerOne->id, $partnerTwo->id],
                    'comments_json' => [],
                ],
                [
                    'created_by_user_id' => $partnerOne->id,
                    'title' => 'Chủ nhật đọc sách và uống cà phê trứng',
                    'memory_date' => '2023-09-17',
                    'category' => LoveMemory::CATEGORY_DATE,
                    'content' => 'Một buổi sáng mưa nhẹ phố cổ, ngồi cạnh khung cửa gỗ nhìn mưa rơi và chia sẻ cùng nhau những trang sách hay.',
                    'photo_url' => self::ASSET_BASE.'memory-cafe.webp',
                    'hashtags_json' => ['#HẹnHò', '#CàPhê', '#CuốiTuần'],
                    'likes_count' => 1,
                    'liked_by_json' => [$partnerOne->id],
                    'comments_json' => [],
                ],
                [
                    'created_by_user_id' => $partnerTwo->id,
                    'title' => 'Ngày đầu tiên mình chính thức bên nhau',
                    'memory_date' => '2023-02-14',
                    'category' => LoveMemory::CATEGORY_DATE,
                    'content' => 'Quán cà phê nhỏ ngập nắng sáng, hai đứa còn bẽn lẽn nhìn nhau nhưng lại nhớ mãi nụ cười và cái nắm tay đầu tiên hôm ấy.',
                    'photo_url' => self::ASSET_BASE.'memory-cafe.webp',
                    'hashtags_json' => ['#NgàyĐầuTiên', '#KhởiĐầu'],
                    'likes_count' => 2,
                    'liked_by_json' => [$partnerOne->id, $partnerTwo->id],
                    'comments_json' => [
                        ['id' => 'c6', 'author' => 'Duy Anh', 'text' => 'Quyết định đúng đắn nhất tuổi trẻ của anh.', 'created_at' => '14.02.2024'],
                    ],
                ],
            ];

            foreach ($memories as $mem) {
                $couple->memories()->create($mem);
            }

            // 2. 6 Sự kiện đếm ngược & ngày lễ quan trọng
            $events = [
                [
                    'title' => 'Sinh nhật Khánh Linh',
                    'event_date' => $today->addDays(12)->format('Y-m-d'),
                    'is_recurring' => true,
                    'theme_tone' => LoveEvent::TONE_BLUSH,
                    'note' => 'Đặt bánh kem trà bá tước và bó hoa hồng kem ấm.',
                ],
                [
                    'title' => 'Chuyến đi Đà Lạt mùa thu',
                    'event_date' => $today->addDays(28)->format('Y-m-d'),
                    'is_recurring' => false,
                    'theme_tone' => LoveEvent::TONE_SAGE,
                    'note' => 'Ở homestay đồi thông, đi săn mây và chụp ảnh phim.',
                ],
                [
                    'title' => 'Kỷ niệm ngày yêu nhau (14/02)',
                    'event_date' => '2027-02-14',
                    'is_recurring' => true,
                    'theme_tone' => LoveEvent::TONE_BLUSH,
                    'note' => 'Kỷ niệm 4 năm yêu nhau — viết thêm một trang nhật ký mới.',
                ],
                [
                    'title' => 'Sinh nhật Duy Anh',
                    'event_date' => $today->addDays(68)->format('Y-m-d'),
                    'is_recurring' => true,
                    'theme_tone' => LoveEvent::TONE_BLUSH,
                    'note' => 'Tự tay nấu bữa tối ấm cúng và tặng chiếc đồng hồ anh thích.',
                ],
                [
                    'title' => 'Đêm Giáng Sinh ấm áp',
                    'event_date' => $today->addDays(6)->format('Y-m-d'),
                    'is_recurring' => true,
                    'theme_tone' => LoveEvent::TONE_SAGE,
                    'note' => 'Đi dạo phố nhà thờ, uống ca cao nóng và trao quà nhỏ.',
                ],
                [
                    'title' => 'Kỷ niệm 1.500 ngày yêu nhau',
                    'event_date' => $startDate->addDays(1500)->format('Y-m-d'),
                    'is_recurring' => false,
                    'theme_tone' => LoveEvent::TONE_BLUSH,
                    'note' => 'Chụp bộ ảnh kỷ niệm cột mốc 1.500 ngày đáng nhớ.',
                ],
            ];

            foreach ($events as $evt) {
                $couple->events()->create($evt);
            }

            // 3. 8 Điều ước chung (4 hoàn thành + 4 đang lên kế hoạch)
            $wishes = [
                [
                    'title' => 'Đón hoàng hôn trên biển Phú Quốc',
                    'plan_note' => 'Chuyến biển đầu tiên',
                    'is_completed' => true,
                    'completed_at' => '2024-04-12',
                    'photo_url' => self::ASSET_BASE.'memory-phuquoc.webp',
                    'sort_order' => 1,
                ],
                [
                    'title' => 'Tự tay nấu bữa tối dưới ánh nến',
                    'plan_note' => 'Kỷ niệm 500 ngày yêu',
                    'is_completed' => true,
                    'completed_at' => '2024-06-28',
                    'photo_url' => self::ASSET_BASE.'memory-dinner.webp',
                    'sort_order' => 2,
                ],
                [
                    'title' => 'Cùng nhau săn mây sáng sớm Đà Lạt',
                    'plan_note' => 'Mùa đông 2025',
                    'is_completed' => true,
                    'completed_at' => '2025-11-24',
                    'photo_url' => self::ASSET_BASE.'memory-dalat.webp',
                    'sort_order' => 3,
                ],
                [
                    'title' => 'Cùng đi xem đêm nhạc acoustic ngoài trời',
                    'plan_note' => 'Hát vang ca khúc yêu thích',
                    'is_completed' => true,
                    'completed_at' => '2025-05-19',
                    'photo_url' => null,
                    'sort_order' => 4,
                ],
                [
                    'title' => 'Học workshop làm gốm đôi cùng nhau',
                    'plan_note' => 'Cuối tuần tháng này',
                    'is_completed' => false,
                    'completed_at' => null,
                    'photo_url' => null,
                    'sort_order' => 5,
                ],
                [
                    'title' => 'Đi tàu hỏa xuyên Việt ngắm đèo Hải Vân',
                    'plan_note' => 'Mùa hè năm tới',
                    'is_completed' => false,
                    'completed_at' => null,
                    'photo_url' => null,
                    'sort_order' => 6,
                ],
                [
                    'title' => 'Chinh phục đỉnh Fansipan trong nắng sớm',
                    'plan_note' => 'Kế hoạch mùa thu',
                    'is_completed' => false,
                    'completed_at' => null,
                    'photo_url' => null,
                    'sort_order' => 7,
                ],
                [
                    'title' => 'Chụp bộ ảnh cưới phong cách Quiet Luxury',
                    'plan_note' => 'Giấc mơ chung của hai đứa',
                    'is_completed' => false,
                    'completed_at' => null,
                    'photo_url' => null,
                    'sort_order' => 8,
                ],
            ];

            foreach ($wishes as $w) {
                $couple->wishes()->create($w);
            }

            // 4. 14 ngày tâm trạng của cả 2 người (28 bản ghi cho biểu đồ 2 đường cong mượt mà)
            $moodLabels = [
                5 => 'Hạnh phúc',
                4 => 'Vui vẻ',
                3 => 'Bình yên',
                2 => 'Hơi mệt',
                1 => 'Cần ôm',
            ];
            $slot1Scores = [4, 5, 4, 4, 5, 3, 4, 5, 5, 4, 4, 5, 4, 5];
            $slot2Scores = [5, 4, 4, 5, 4, 4, 5, 4, 5, 5, 3, 4, 5, 5];

            for ($i = 13; $i >= 0; $i--) {
                $date = $today->subDays($i)->format('Y-m-d');
                $idx = 13 - $i;

                $s1 = $slot1Scores[$idx];
                $s2 = $slot2Scores[$idx];

                $couple->moods()->create([
                    'user_slot' => 1,
                    'mood_date' => $date,
                    'score' => $s1,
                    'mood_label' => $moodLabels[$s1],
                    'note' => $i === 0 ? 'Mong sớm đến cuối tuần để đưa em đi chơi.' : null,
                ]);

                $couple->moods()->create([
                    'user_slot' => 2,
                    'mood_date' => $date,
                    'score' => $s2,
                    'mood_label' => $moodLabels[$s2],
                    'note' => $i === 0 ? 'Trời đẹp và nhận được tin nhắn dễ thương từ anh.' : null,
                ]);
            }

            // 5. 6 Lời nhắn & Thông báo nhắc kỷ niệm
            $notes = [
                [
                    'sender_user_id' => $partnerTwo->id,
                    'sender_name' => 'Khánh Linh',
                    'type' => LoveNote::TYPE_NOTE,
                    'message' => 'Hôm nay đi làm nhớ giữ ấm và ăn trưa đầy đủ nhé! Thương anh nhiều.',
                    'is_read' => false,
                ],
                [
                    'sender_user_id' => null,
                    'sender_name' => 'Nhắc lịch yêu thương',
                    'type' => LoveNote::TYPE_SYSTEM,
                    'message' => 'Còn 6 ngày nữa đến Đêm Giáng Sinh ấm áp và 12 ngày nữa đến Sinh nhật Khánh Linh.',
                    'is_read' => false,
                ],
                [
                    'sender_user_id' => $partnerOne->id,
                    'sender_name' => 'Duy Anh',
                    'type' => LoveNote::TYPE_NOTE,
                    'message' => 'Tối nay 7 giờ anh qua đón đi ăn phở cuốn rồi dạo hồ Tây nhé em!',
                    'is_read' => true,
                ],
                [
                    'sender_user_id' => $partnerTwo->id,
                    'sender_name' => 'Khánh Linh',
                    'type' => LoveNote::TYPE_NOTE,
                    'message' => 'Em vừa thêm điều ước học làm gốm đôi vào danh sách chung rồi đó.',
                    'is_read' => true,
                ],
                [
                    'sender_user_id' => null,
                    'sender_name' => 'Mây Hẹn',
                    'type' => LoveNote::TYPE_SYSTEM,
                    'message' => 'Chúc mừng hai bạn đã đồng hành bền bỉ hơn 3 năm! Hãy lưu lại thêm thật nhiều khoảnh khắc đẹp.',
                    'is_read' => true,
                ],
            ];

            foreach ($notes as $note) {
                $couple->notes()->create($note);
            }
        });
    }

    private function publishDemoImages(): void
    {
        $sourceDir = public_path(self::SOURCE_DIR);
        $targetDir = storage_path('app/public/love-counter/demo');

        if (! File::isDirectory($targetDir)) {
            File::makeDirectory($targetDir, 0755, true);
        }

        foreach (self::DEMO_IMAGES as $filename) {
            $sourcePath = $sourceDir.DIRECTORY_SEPARATOR.$filename;
            $targetPath = $targetDir.DIRECTORY_SEPARATOR.$filename;

            if (File::exists($sourcePath) && ! File::exists($targetPath)) {
                File::copy($sourcePath, $targetPath);
            }
        }
    }
}
