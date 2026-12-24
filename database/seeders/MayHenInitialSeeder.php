<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class MayHenInitialSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Initial Plans (4 gói chuẩn mới: Free 0đ (1 thiệp/3 tháng) → Premium 0đ (3 thiệp/3 tháng) → Plus 99k (10 thiệp/6 tháng) → Pro 199k (30 thiệp/1 năm))
        $plans = [
            [
                'slug' => 'free',
                'name' => 'Trải Nghiệm (Free)',
                'price' => 0,
                'duration_days' => 90,
                'max_invitations' => 1,
                'features' => [
                    'Tạo tối đa 1 thiệp cưới · Link lưu trữ 3 tháng',
                    'Đủ 10 Section chuẩn (Ảnh bìa, Đếm ngược, Bản đồ, Album, VietQR, Ký tên, RSVP)',
                    'Studio Tạo Thiệp V2 kéo sửa realtime, xem trước không giới hạn',
                    'Mở kho mẫu thiệp Free & kho nhạc nền cưới có sẵn',
                    'Dùng thử Thiệp Sự Kiện & tạo thử Gia Phả Online',
                    'Tra cứu Vạn Niên Lịch, Xem Ngày Cưới Đẹp, Nghi Lễ 3 Miền',
                    'Trải nghiệm cơ bản Tử Vi, Bát Tự, Thần Số Học, Tarot, Kinh Dịch, MBTI',
                ],
                'is_active' => true,
            ],
            [
                'slug' => 'premium',
                'name' => 'Thành Viên (Premium)',
                'price' => 0,
                'duration_days' => 90,
                'max_invitations' => 3,
                'features' => [
                    'Bao gồm toàn bộ gói Free · Tạo tối đa 3 thiệp, lưu 3 tháng',
                    'Mở khóa kho mẫu Premium & Căn tiêu điểm ảnh thông minh',
                    'Quản lý Danh sách khách mời, RSVP, Sổ lưu bút & Sổ mừng cưới',
                    'Chia sẻ Zalo cá nhân hóa tên khách & Bác sĩ chất lượng thiệp',
                    'Bảo vệ thiệp bằng mật khẩu & Quản lý Album, Hành trình yêu, Dresscode',
                    'Xuất bản Gia Phả Online (tối đa 3 cây) & Lưu Lịch Gia Đình (.ics)',
                    '2 hồ sơ Kế hoạch cưới & 5 lượt AI/ngày cho toàn bộ công cụ',
                ],
                'is_active' => true,
            ],
            [
                'slug' => 'plus',
                'name' => 'Hạnh Phúc (Plus)',
                'price' => 99000,
                'duration_days' => 180,
                'max_invitations' => 10,
                'features' => [
                    'Bao gồm toàn bộ gói Premium · Tạo tối đa 10 thiệp, lưu 6 tháng',
                    'Tạo Thiệp Tự Động AI Curated & Quét thiệp giấy sang thiệp online',
                    'Slide Trình Chiếu 16:9 (Màn LED) — 3 mẫu điện ảnh, chỉnh kiểu Canva',
                    'Sơ đồ xếp bàn tiệc 2D, Khách tự tra cứu bàn & Cổng Gia Đình 2 bên',
                    'Tách lễ tiệc Nhà Trai/Nhà Gái, Đa sự kiện & Cá nhân hóa lời ngỏ theo nhóm',
                    'Tem sáp hoàng gia, tải MP3 riêng, Nhắc hẹn RSVP & Khảo sát bếp/xe',
                    'Két Kỷ Niệm số, Sách kỷ yếu, Bộ ấn phẩm QR & 10 gia phả · 10 lượt AI/ngày',
                ],
                'is_active' => true,
            ],
            [
                'slug' => 'pro',
                'name' => 'Trọn Vẹn (Wedding Pro)',
                'price' => 199000,
                'duration_days' => 365,
                'max_invitations' => 30,
                'features' => [
                    'Bao gồm toàn bộ gói Plus · Tạo tối đa 30 thiệp, lưu 1 năm',
                    'Mở khóa toàn bộ mẫu Hoàng Gia Pro & Tên miền riêng (Custom Domain)',
                    'Thiệp cưới Đa ngôn ngữ quốc tế (Việt – Anh – Nhật – Hàn...)',
                    'Cổng QR Check-in Lễ Tân, Điều phối Realtime, Usher Tablet & Kiosk Sảnh Cưới',
                    'Màn hình Live Wall, Photo Drop QR & Tranh Ký Tên Vàng toàn màn hình',
                    'Hộp Thời Gian (Time Capsule), Gói dự phòng mất mạng & Tải gói .ZIP lưu ngoại tuyến',
                    'Xuất bản link thật Thiệp Sự Kiện (/thiep-su-kien), 30 gia phả · 30 lượt AI/ngày',
                ],
                'is_active' => true,
            ],
        ];

        foreach ($plans as $planData) {
            Plan::updateOrCreate(['slug' => $planData['slug']], $planData);
        }

        $this->call(InvitationTemplateSeeder::class);
    }
}
