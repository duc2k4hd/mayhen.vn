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
                $facingYaw = round(atan2(-($t['x'] - $cx), -($t['z'] - $cz)), 3);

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

        $defaultSchedule = self::default72HourSchedule();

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

    /**
     * Toàn bộ kịch bản 72 giờ đám cưới Việt Nam liên tục không đứt quãng (40 chương: 05:00 D-1 -> 05:00 D+2).
     * Đầy đủ: Dọn dẹp, dựng rạp, bày bàn, tổng duyệt, tiệc nhóm họ, đón dâu, lễ gia tiên, đón khách,
     * khai tiệc, tiến vào lễ đường, trao nhẫn ôm hôn, cắt bánh & rót tháp champagne, mời rượu từng bàn,
     * tung hoa, thu dọn giữa buổi, dạ tiệc tối, first dance, nhạc DJ quẩy đêm, lại mặt, after-party & tiễn khách.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function default72HourSchedule(): array
    {
        return [
            // ===== NGÀY 1 (D-1): DỌN DẸP, DỰNG RẠP, TỔNG DUYỆT & TIỆC NHÓM HỌ (05:00 -> 24:00) =====
            ['day_offset' => -1, 'start' => '05:00', 'end' => '07:00', 'type' => 'open_doors', 'title' => 'Mở cổng Cung Điện & tổng vệ sinh sảnh tiệc sáng sớm', 'lighting' => 'dawn', 'priority' => 40, 'zones' => ['plaza_gate', 'banquet_hall']],
            ['day_offset' => -1, 'start' => '07:00', 'end' => '09:00', 'type' => 'staff_prep', 'title' => 'Dựng rạp cưới, cắm hoa tươi & trải thảm đỏ lễ đường', 'lighting' => 'morning', 'priority' => 45, 'zones' => ['banquet_hall', 'qr_checkin']],
            ['day_offset' => -1, 'start' => '09:00', 'end' => '11:30', 'type' => 'table_setup', 'title' => 'Bày biện 16 bàn tiệc, chén đĩa, khăn ăn & biển VIP', 'lighting' => 'morning', 'priority' => 45, 'zones' => ['banquet_hall']],
            ['day_offset' => -1, 'start' => '11:30', 'end' => '13:30', 'type' => 'lunch_prep', 'title' => 'Bữa trưa thân mật gia đình & kiểm tra khu vực sảnh', 'lighting' => 'noon', 'priority' => 45, 'zones' => ['banquet_hall', 'qr_checkin']],
            ['day_offset' => -1, 'start' => '13:30', 'end' => '16:00', 'type' => 'stage_check', 'title' => 'Tổng duyệt sân khấu, thử âm thanh, đèn LED & bước thảm đỏ', 'lighting' => 'noon', 'priority' => 50, 'zones' => ['ceremony_stage']],
            ['day_offset' => -1, 'start' => '16:00', 'end' => '18:00', 'type' => 'pre_wedding_welcome', 'title' => 'Đón họ hàng ở xa & tiệc trà chiều nhóm họ tại Tiền sảnh', 'lighting' => 'sunset', 'priority' => 55, 'zones' => ['plaza_gate', 'photobooth', 'banquet_hall']],
            ['day_offset' => -1, 'start' => '18:00', 'end' => '20:00', 'type' => 'rehearsal_dinner', 'title' => 'Bữa tối nhóm họ ấm cúng & nâng ly tri ân gia đình', 'lighting' => 'sunset', 'priority' => 60, 'zones' => ['banquet_hall', 'ceremony_stage']],
            ['day_offset' => -1, 'start' => '20:00', 'end' => '22:00', 'type' => 'acoustic_evening', 'title' => 'Đêm nhạc Acoustic lãng mạn & khiêu vũ tập dượt', 'lighting' => 'night', 'priority' => 60, 'zones' => ['ceremony_stage', 'banquet_hall']],
            ['day_offset' => -1, 'start' => '22:00', 'end' => '24:00', 'type' => 'night_cleanup_d1', 'title' => 'Nhân viên thu dọn tiệc nhóm họ & chuẩn bị cho ngày cưới', 'lighting' => 'night', 'priority' => 40, 'zones' => ['banquet_hall']],

            // ===== NGÀY 2 (D0 — NGÀY CƯỚI CHÍNH THỨC): ĐÓN DÂU, LÀM LỄ, TIỆC TRƯA, TIỆC TỐI & NHẠC DJ =====
            ['day_offset' => 0, 'start' => '00:00', 'end' => '05:00', 'type' => 'night_watch', 'title' => 'Sảnh cưới yên bình về đêm — Ánh đèn đô thị rực rỡ', 'lighting' => 'night', 'priority' => 35, 'zones' => ['plaza_gate', 'banquet_hall']],
            ['day_offset' => 0, 'start' => '05:00', 'end' => '06:30', 'type' => 'dawn_prep', 'title' => 'Nhân viên rà soát mặt sảnh, xịt sương hoa tươi ngày cưới', 'lighting' => 'dawn', 'priority' => 50, 'zones' => ['banquet_hall']],
            ['day_offset' => 0, 'start' => '06:30', 'end' => '07:30', 'type' => 'breakfast_family', 'title' => 'Bữa sáng gia đình hai họ & chuẩn bị nghi thức đón dâu', 'lighting' => 'morning', 'priority' => 55, 'zones' => ['plaza_gate', 'banquet_hall']],
            ['day_offset' => 0, 'start' => '07:30', 'end' => '08:30', 'type' => 'bride_procession', 'title' => 'Lễ Rước Dâu — Chú Rể đón Cô Dâu qua Cổng Rồng Phượng', 'lighting' => 'morning', 'priority' => 80, 'zones' => ['plaza_gate', 'dragon_gate', 'ceremony_stage']],
            ['day_offset' => 0, 'start' => '08:30', 'end' => '09:30', 'type' => 'ancestral_blessing', 'title' => 'Bái kiến Song Thân hai họ & chụp ảnh đại gia đình', 'lighting' => 'morning', 'priority' => 75, 'zones' => ['ceremony_stage', 'photobooth']],
            ['day_offset' => 0, 'start' => '09:30', 'end' => '10:30', 'type' => 'guest_welcome', 'title' => 'Đón khách dự tiệc trưa, Check-in QR & chụp ảnh Photobooth', 'lighting' => 'morning', 'priority' => 70, 'zones' => ['plaza_gate', 'qr_checkin', 'photobooth']],
            ['day_offset' => 0, 'start' => '10:30', 'end' => '11:00', 'type' => 'food_service_lunch', 'title' => 'Phục vụ bưng món khai vị, đồ uống & dẫn khách vào 16 bàn', 'lighting' => 'noon', 'priority' => 75, 'zones' => ['banquet_hall']],
            ['day_offset' => 0, 'start' => '11:00', 'end' => '11:30', 'type' => 'couple_entrance', 'title' => 'Khai mạc Hôn Lễ — Cô Dâu Chú Rể dắt tay tiến vào lễ đường', 'lighting' => 'noon', 'priority' => 95, 'zones' => ['dragon_gate', 'ceremony_stage', 'banquet_hall']],
            ['day_offset' => 0, 'start' => '11:30', 'end' => '12:00', 'type' => 'ceremony_vows', 'title' => 'Nghi thức Trao Nhẫn Cưới, lời thề nguyện, ôm & hôn ngọt ngào', 'lighting' => 'noon', 'priority' => 95, 'zones' => ['ceremony_stage', 'banquet_hall']],
            ['day_offset' => 0, 'start' => '12:00', 'end' => '12:30', 'type' => 'champagne_cake', 'title' => 'Rót tháp Champagne, cắt bánh cưới 5 tầng & nâng ly toàn sảnh', 'lighting' => 'noon', 'priority' => 90, 'zones' => ['ceremony_stage', 'banquet_hall']],
            ['day_offset' => 0, 'start' => '12:30', 'end' => '14:00', 'type' => 'banquet_lunch_toast', 'title' => 'Tiệc trưa hôn lễ — Phục vụ bưng món & Dâu Rể mời rượu từng bàn', 'lighting' => 'noon', 'priority' => 85, 'zones' => ['banquet_hall', 'ceremony_stage']],
            ['day_offset' => 0, 'start' => '14:00', 'end' => '15:00', 'type' => 'bouquet_photos', 'title' => 'Tung hoa cưới, tráng miệng & chụp ảnh kỷ niệm cùng quan khách', 'lighting' => 'noon', 'priority' => 75, 'zones' => ['ceremony_stage', 'photobooth']],
            ['day_offset' => 0, 'start' => '15:00', 'end' => '16:30', 'type' => 'midday_cleanup', 'title' => 'Nhân viên thu dọn tiệc trưa, thay khăn bàn & bày nến tiệc tối', 'lighting' => 'noon', 'priority' => 50, 'zones' => ['banquet_hall']],
            ['day_offset' => 0, 'start' => '16:30', 'end' => '17:30', 'type' => 'sunset_welcome', 'title' => 'Đón khách Dạ tiệc hoàng hôn & chụp ảnh chiều tà cùng Dâu Rể', 'lighting' => 'sunset', 'priority' => 70, 'zones' => ['plaza_gate', 'photobooth', 'qr_checkin']],
            ['day_offset' => 0, 'start' => '17:30', 'end' => '19:00', 'type' => 'gala_dinner', 'title' => 'Khai tiệc Gala tối 5 sao — Phục vụ bưng món & Dâu Rể mời rượu', 'lighting' => 'sunset', 'priority' => 85, 'zones' => ['banquet_hall', 'ceremony_stage']],
            ['day_offset' => 0, 'start' => '19:00', 'end' => '20:00', 'type' => 'first_dance_show', 'title' => 'Điệu nhảy đầu tiên (First Dance), ca nhạc sân khấu & pháo điện', 'lighting' => 'night', 'priority' => 90, 'zones' => ['ceremony_stage', 'banquet_hall']],
            ['day_offset' => 0, 'start' => '20:00', 'end' => '22:30', 'type' => 'dj_party_night', 'title' => 'Đêm nhạc DJ bùng nổ — Đèn laser concert, khiêu vũ & pháo hoa đêm', 'lighting' => 'night', 'priority' => 95, 'zones' => ['ceremony_stage', 'banquet_hall', 'plaza_gate']],
            ['day_offset' => 0, 'start' => '22:30', 'end' => '23:30', 'type' => 'late_night_snack', 'title' => 'Tiệc khuya nhẹ, lời tri ân & tiễn quan khách ra về', 'lighting' => 'night', 'priority' => 65, 'zones' => ['banquet_hall', 'photobooth']],
            ['day_offset' => 0, 'start' => '23:30', 'end' => '24:00', 'type' => 'night_cleanup_d0', 'title' => 'Đội ngũ phục vụ dọn dẹp bàn tiệc sau đêm hội DJ', 'lighting' => 'night', 'priority' => 45, 'zones' => ['banquet_hall']],

            // ===== NGÀY 3 (D+1 -> D+2): DỌN DẸP, LỄ LẠI MẶT, TIỆC HỌ HÀNG, DJ AFTER-PARTY & KHÉP CỔNG =====
            ['day_offset' => 1, 'start' => '00:00', 'end' => '05:00', 'type' => 'night_watch', 'title' => 'Cung điện tĩnh lặng sau đêm hội — Đèn đêm thành phố', 'lighting' => 'night', 'priority' => 35, 'zones' => ['plaza_gate', 'banquet_hall']],
            ['day_offset' => 1, 'start' => '05:00', 'end' => '07:00', 'type' => 'morning_cleanup_d1', 'title' => 'Tổng vệ sinh sáng hôm sau, thay hoa tươi & chỉnh trang bàn tiệc', 'lighting' => 'dawn', 'priority' => 45, 'zones' => ['banquet_hall']],
            ['day_offset' => 1, 'start' => '07:00', 'end' => '09:00', 'type' => 'morning_tea_d1', 'title' => 'Tiệc trà sáng & đón họ hàng ghé thăm dịp Lễ Lại Mặt', 'lighting' => 'morning', 'priority' => 60, 'zones' => ['plaza_gate', 'photobooth', 'banquet_hall']],
            ['day_offset' => 1, 'start' => '09:00', 'end' => '11:30', 'type' => 'family_reunion_d1', 'title' => 'Lễ Lại Mặt, bái lễ Song Thân & dắt tay chào khách chúc mừng muộn', 'lighting' => 'morning', 'priority' => 70, 'zones' => ['ceremony_stage', 'banquet_hall']],
            ['day_offset' => 1, 'start' => '11:30', 'end' => '13:30', 'type' => 'family_lunch_d1', 'title' => 'Bữa cơm trưa thân mật hậu lễ cưới — Phục vụ & mời rượu họ hàng', 'lighting' => 'noon', 'priority' => 75, 'zones' => ['banquet_hall', 'ceremony_stage']],
            ['day_offset' => 1, 'start' => '13:30', 'end' => '16:30', 'type' => 'afternoon_gallery_d1', 'title' => 'Triển lãm ảnh cưới, đọc sổ lưu bút & chụp ảnh cùng bạn bè', 'lighting' => 'noon', 'priority' => 60, 'zones' => ['photobooth', 'ceremony_stage', 'banquet_hall']],
            ['day_offset' => 1, 'start' => '16:30', 'end' => '18:30', 'type' => 'sunset_cocktail_d1', 'title' => 'Tiệc Cocktail hoàng hôn, nâng ly & khiêu vũ nhẹ nhàng', 'lighting' => 'sunset', 'priority' => 65, 'zones' => ['ceremony_stage', 'banquet_hall']],
            ['day_offset' => 1, 'start' => '18:30', 'end' => '20:30', 'type' => 'farewell_dinner_d1', 'title' => 'Bữa tối tri ân bạn bè thân thiết & gia đình hai họ', 'lighting' => 'sunset', 'priority' => 75, 'zones' => ['banquet_hall', 'ceremony_stage']],
            ['day_offset' => 1, 'start' => '20:30', 'end' => '22:30', 'type' => 'afterparty_dj_d1', 'title' => 'Đêm nhạc DJ After-Party chia tay — Quẩy nhạc & pháo hoa rực rỡ', 'lighting' => 'night', 'priority' => 85, 'zones' => ['ceremony_stage', 'banquet_hall', 'plaza_gate']],
            ['day_offset' => 1, 'start' => '22:30', 'end' => '24:00', 'type' => 'final_cleanup', 'title' => 'Nhân viên thu dọn không gian sảnh tiệc khuya ngày cuối', 'lighting' => 'night', 'priority' => 45, 'zones' => ['banquet_hall']],
            ['day_offset' => 2, 'start' => '00:00', 'end' => '04:00', 'type' => 'final_cleanup', 'title' => 'Thu dọn trang thiết bị & bảo toàn kỷ niệm 72 giờ cưới', 'lighting' => 'night', 'priority' => 40, 'zones' => ['banquet_hall', 'plaza_gate']],
            ['day_offset' => 2, 'start' => '04:00', 'end' => '05:00', 'type' => 'closing_farewell', 'title' => 'Nghi thức tri ân cuối cùng & khép cổng Cung Điện 72 Giờ', 'lighting' => 'dawn', 'priority' => 80, 'zones' => ['plaza_gate', 'photobooth', 'ceremony_stage']],
        ];
    }
}
