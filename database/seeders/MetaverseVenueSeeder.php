<?php

namespace Database\Seeders;

use App\Models\MetaverseVenue;
use Illuminate\Database\Seeder;

class MetaverseVenueSeeder extends Seeder
{
    public function run(): void
    {
        $tableGrid = [
            ['slot' => 'Banquet_Table_01', 'label' => 'Bàn 01 (Sảnh Sau Trái)', 'x' => -6.65, 'z' => 10.40, 'type' => 'standard'],
            ['slot' => 'Banquet_Table_02', 'label' => 'Bàn 02 (Sảnh Sau Giữa Trái)', 'x' => -3.15, 'z' => 10.40, 'type' => 'standard'],
            ['slot' => 'Banquet_Table_03', 'label' => 'Bàn 03 (Sảnh Sau Giữa Phải)', 'x' => 3.15, 'z' => 10.40, 'type' => 'standard'],
            ['slot' => 'Banquet_Table_04', 'label' => 'Bàn 04 (Sảnh Sau Phải)', 'x' => 6.65, 'z' => 10.40, 'type' => 'standard'],
            ['slot' => 'Banquet_Table_05', 'label' => 'Bàn 05 (Hàng 2 Trái)', 'x' => -6.65, 'z' => 6.50, 'type' => 'standard'],
            ['slot' => 'Banquet_Table_06', 'label' => 'Bàn 06 (Hàng 2 Giữa Trái)', 'x' => -3.15, 'z' => 6.50, 'type' => 'groom'],
            ['slot' => 'Banquet_Table_07', 'label' => 'Bàn 07 (Hàng 2 Giữa Phải)', 'x' => 3.15, 'z' => 6.50, 'type' => 'bride'],
            ['slot' => 'Banquet_Table_08', 'label' => 'Bàn 08 (Hàng 2 Phải)', 'x' => 6.65, 'z' => 6.50, 'type' => 'standard'],
            ['slot' => 'Banquet_Table_09', 'label' => 'Bàn 09 (Hàng 3 Trái)', 'x' => -6.65, 'z' => 2.60, 'type' => 'groom'],
            ['slot' => 'Banquet_Table_10', 'label' => 'Bàn 10 (Hàng 3 Giữa Trái)', 'x' => -3.15, 'z' => 2.60, 'type' => 'family'],
            ['slot' => 'Banquet_Table_11', 'label' => 'Bàn 11 (Hàng 3 Giữa Phải)', 'x' => 3.15, 'z' => 2.60, 'type' => 'family'],
            ['slot' => 'Banquet_Table_12', 'label' => 'Bàn 12 (Hàng 3 Phải)', 'x' => 6.65, 'z' => 2.60, 'type' => 'bride'],
            ['slot' => 'Banquet_Table_13', 'label' => 'Bàn 13 (Mặt Tiền Trái)', 'x' => -6.65, 'z' => -1.30, 'type' => 'family'],
            ['slot' => 'Banquet_Table_14', 'label' => 'Bàn VIP 01 (Sân Khấu Trái)', 'x' => -3.15, 'z' => -1.30, 'type' => 'vip'],
            ['slot' => 'Banquet_Table_15', 'label' => 'Bàn VIP 02 (Sân Khấu Phải)', 'x' => 3.15, 'z' => -1.30, 'type' => 'vip'],
            ['slot' => 'Banquet_Table_16', 'label' => 'Bàn 16 (Mặt Tiền Phải)', 'x' => 6.65, 'z' => -1.30, 'type' => 'family'],
        ];

        $tablesWithChairs = [];
        $chairRingRadius = 1.04;

        foreach ($tableGrid as $idx => $t) {
            $chairs = [];
            for ($s = 1; $s <= 10; $s++) {
                $angle = (($s - 1) / 10) * (2 * M_PI);
                $cx = round($t['x'] + cos($angle) * $chairRingRadius, 3);
                $cz = round($t['z'] + sin($angle) * $chairRingRadius, 3);
                $facingYaw = round(atan2($t['x'] - $cx, $t['z'] - $cz), 3);

                $chairs[] = [
                    'seat_index' => $s,
                    'world_x' => $cx,
                    'world_y' => 0.0,
                    'world_z' => $cz,
                    'facing_yaw' => $facingYaw,
                ];
            }

            $tablesWithChairs[] = [
                'order' => $idx + 1,
                'venue_slot_key' => $t['slot'],
                'default_name' => $t['label'],
                'default_type' => $t['type'],
                'capacity' => 10,
                'pos_x' => $t['x'],
                'pos_y' => 0.0,
                'pos_z' => $t['z'],
                'rotation_y' => 0.0,
                'zone_id' => 'banquet_hall',
                'chairs' => $chairs,
            ];
        }

        $defaultSchedule = [
            // Ngày trước lễ cưới (D - 1)
            ['day_offset' => -1, 'start' => '05:00', 'end' => '07:00', 'type' => 'open_doors', 'title' => 'Mở cửa khu vực Cung Điện Đám Cưới', 'lighting' => 'dawn', 'priority' => 40, 'zones' => ['plaza_gate', 'banquet_hall']],
            ['day_offset' => -1, 'start' => '07:00', 'end' => '08:00', 'type' => 'staff_prep', 'title' => 'Nhân viên bắt đầu chuẩn bị không gian', 'lighting' => 'morning', 'priority' => 45, 'zones' => ['banquet_hall', 'qr_checkin']],
            ['day_offset' => -1, 'start' => '08:00', 'end' => '10:00', 'type' => 'table_setup', 'title' => 'Sắp xếp 16 bàn tiệc, hoa tươi & trang trí', 'lighting' => 'morning', 'priority' => 45, 'zones' => ['banquet_hall']],
            ['day_offset' => -1, 'start' => '10:00', 'end' => '14:00', 'type' => 'stage_check', 'title' => 'Kiểm tra sân khấu, màn LED & ánh sáng', 'lighting' => 'noon', 'priority' => 45, 'zones' => ['ceremony_stage']],
            ['day_offset' => -1, 'start' => '14:00', 'end' => '18:00', 'type' => 'food_service', 'title' => 'Chuẩn bị thực đơn tiệc cưới & hoa lễ đường', 'lighting' => 'noon', 'priority' => 45, 'zones' => ['banquet_hall']],
            ['day_offset' => -1, 'start' => '18:00', 'end' => '22:00', 'type' => 'guest_welcome', 'title' => 'Bật nhạc nhẹ hoàng hôn, đón khách tham quan sớm', 'lighting' => 'sunset', 'priority' => 50, 'zones' => ['plaza_gate', 'photobooth', 'banquet_hall']],
            ['day_offset' => -1, 'start' => '22:00', 'end' => '23:59', 'type' => 'wind_down', 'title' => 'Chế độ lung linh ban đêm & ánh đèn đô thị', 'lighting' => 'night', 'priority' => 40, 'zones' => ['plaza_gate', 'banquet_hall']],

            // Ngày tổ chức hôn lễ chính thức (D0)
            ['day_offset' => 0, 'start' => '05:00', 'end' => '07:00', 'type' => 'staff_prep', 'title' => 'Đội ngũ phục vụ rà soát không gian ngày cưới', 'lighting' => 'dawn', 'priority' => 50, 'zones' => ['banquet_hall']],
            ['day_offset' => 0, 'start' => '07:00', 'end' => '08:00', 'type' => 'table_setup', 'title' => 'Hoàn thiện bàn tiệc VIP & khu vực đón khách', 'lighting' => 'morning', 'priority' => 50, 'zones' => ['banquet_hall', 'qr_checkin']],
            ['day_offset' => 0, 'start' => '08:00', 'end' => '09:00', 'type' => 'food_service', 'title' => 'Nhân viên bưng bê khai vị & đồ uống lên bàn', 'lighting' => 'morning', 'priority' => 55, 'zones' => ['banquet_hall']],
            ['day_offset' => 0, 'start' => '09:00', 'end' => '10:00', 'type' => 'guest_welcome', 'title' => 'Đón khách, check-in QR & dẫn về đúng bàn tiệc', 'lighting' => 'morning', 'priority' => 65, 'zones' => ['plaza_gate', 'qr_checkin', 'photobooth']],
            ['day_offset' => 0, 'start' => '10:00', 'end' => '11:00', 'type' => 'photo_session', 'title' => 'Chụp ảnh Photobooth & giao lưu cùng Dâu Rể', 'lighting' => 'morning', 'priority' => 70, 'zones' => ['photobooth', 'dragon_gate']],
            ['day_offset' => 0, 'start' => '11:00', 'end' => '11:30', 'type' => 'ceremony_start', 'title' => 'Khai mạc nghi thức hôn lễ & ban nhạc hòa tấu', 'lighting' => 'noon', 'priority' => 85, 'zones' => ['ceremony_stage', 'banquet_hall']],
            ['day_offset' => 0, 'start' => '11:30', 'end' => '12:00', 'type' => 'couple_entrance', 'title' => 'Cô dâu & Chú rể tiến vào lễ đường — Pháo điện sân khấu', 'lighting' => 'noon', 'priority' => 95, 'zones' => ['dragon_gate', 'ceremony_stage', 'banquet_hall']],
            ['day_offset' => 0, 'start' => '12:00', 'end' => '13:00', 'type' => 'mc_speech', 'title' => 'MC phát biểu chúc mừng, nâng ly & nhân viên phục vụ dọn bàn', 'lighting' => 'noon', 'priority' => 80, 'zones' => ['ceremony_stage', 'banquet_hall']],
            ['day_offset' => 0, 'start' => '13:00', 'end' => '15:00', 'type' => 'wishes_exchange', 'title' => 'Giao lưu bàn tiệc, gửi lời chúc & ký sổ lưu bút', 'lighting' => 'noon', 'priority' => 65, 'zones' => ['banquet_hall', 'qr_checkin']],
            ['day_offset' => 0, 'start' => '15:00', 'end' => '18:00', 'type' => 'entertainment', 'title' => 'Hoạt động giải trí, ngắm ảnh cưới & trò chuyện', 'lighting' => 'sunset', 'priority' => 55, 'zones' => ['banquet_hall', 'photobooth']],
            ['day_offset' => 0, 'start' => '18:00', 'end' => '19:00', 'type' => 'gala_dinner', 'title' => 'Khai tiệc Gala buổi tối lung linh ánh nến', 'lighting' => 'sunset', 'priority' => 75, 'zones' => ['banquet_hall', 'ceremony_stage']],
            ['day_offset' => 0, 'start' => '19:00', 'end' => '20:00', 'type' => 'entertainment', 'title' => 'Âm nhạc, ánh sáng & sân khấu sôi động', 'lighting' => 'night', 'priority' => 80, 'zones' => ['ceremony_stage', 'banquet_hall']],
            ['day_offset' => 0, 'start' => '20:00', 'end' => '22:00', 'type' => 'dj_dance', 'title' => 'DJ, khiêu vũ, pháo hoa & tương tác trực tiếp', 'lighting' => 'night', 'priority' => 85, 'zones' => ['ceremony_stage', 'banquet_hall', 'plaza_gate']],
            ['day_offset' => 0, 'start' => '22:00', 'end' => '23:00', 'type' => 'wind_down', 'title' => 'Giảm dần âm nhạc & lời tri ân cuối ngày', 'lighting' => 'night', 'priority' => 55, 'zones' => ['banquet_hall', 'ceremony_stage']],
        ];

        MetaverseVenue::updateOrCreate(
            ['slug' => 'royal-crimson-marquee-v1'],
            [
                'name' => 'Cung Điện Rạp Đỏ Hoàng Gia (Royal Grand Palace V3)',
                'version' => '1.1.0',
                'description' => 'Cung điện tiệc cưới 3D Hoàng Gia trung tâm đô thị 360°, Cổng Rồng Phượng Bạch Ngọc dát vàng 24K, 16 bàn tiệc (160 ghế), 2 màn hình LED 16:9, mưa pha lê, pháo điện sân khấu và khu Photobooth.',
                'thumbnail_url' => '/assets/virtual-venues/royal-crimson-marquee/v1/media/hero-couple.webp',
                'asset_manifest_json' => [
                    'glb_url' => '/assets/virtual-venues/royal-crimson-marquee/v1/mayhen_royal_crimson_marquee_v1.glb',
                    'glb_optimized_url' => '/assets/virtual-venues/royal-crimson-marquee/v1/mayhen_royal_crimson_core_v2.glb',
                    'colliders_url' => '/assets/virtual-venues/royal-crimson-marquee/v1/venue_colliders_v2.json',
                    'colliders_fallback_url' => '/assets/virtual-venues/royal-crimson-marquee/v1/venue_colliders.json',
                    'bgm_url' => '/assets/virtual-venues/royal-crimson-marquee/v1/media/wedding-bgm.mp3',
                    'spawn_points' => [
                        'plaza' => ['x' => 0.0, 'y' => 0.0, 'z' => 23.4, 'yaw' => 0.0],
                        'foyer' => ['x' => 0.0, 'y' => 0.0, 'z' => 17.8, 'yaw' => 0.0],
                        'hall' => ['x' => 0.0, 'y' => 0.0, 'z' => 9.8, 'yaw' => 0.0],
                        'stage' => ['x' => 0.0, 'y' => 0.65, 'z' => -9.2, 'yaw' => 3.1416],
                    ],
                    'led_screens' => [
                        'left' => ['node' => 'LED_Screen_Left_16x9_Surface', 'x' => -6.12, 'y' => 2.65, 'z' => -10.35, 'w' => 3.10, 'h' => 1.74],
                        'right' => ['node' => 'LED_Screen_Right_16x9_Surface', 'x' => 6.12, 'y' => 2.65, 'z' => -10.35, 'w' => 3.10, 'h' => 1.74],
                        'center_mount' => ['x' => 0.0, 'y' => 2.95, 'z' => -11.45, 'w' => 6.40, 'h' => 3.60],
                    ],
                ],
                'slot_blueprint_json' => [
                    'unit' => 'meter',
                    'coordinate_system' => 'gltf_y_up',
                    'tables' => $tablesWithChairs,
                ],
                'default_schedule_json' => $defaultSchedule,
                'max_official_tables' => 16,
                'max_instance_capacity' => 300,
                'is_active' => true,
            ]
        );
    }
}
