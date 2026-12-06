<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\CommunityPost;
use App\Models\CommunityStory;
use App\Models\Partner;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CommunityShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        $partnersSpec = [
            [
                'email' => 'doitac.betrap.hn@mayhen.vn',
                'name' => 'Đội Hình Bê Tráp Hỷ Lạc Hà Nội',
                'slug' => 'doi-hinh-be-trap-hy-lac-ha-noi',
                'phone' => '0968112233',
                'address' => 'Quận Cầu Giấy, Hà Nội',
                'tier' => 'gold',
                'post' => [
                    'slug' => 'tuyen-6-nam-6-nu-be-trap-an-hoi-sang-chu-nhat-cau-giay-ha-noi',
                    'order_code' => 'CMPTDEMO0001',
                    'category' => 'be_trap',
                    'post_type' => 'hiring',
                    'title' => 'Tuyển gấp 6 nam 6 nữ bê tráp lễ ăn hỏi sáng Chủ nhật khu vực Cầu Giấy, Hà Nội',
                    'content' => "Đội hình Hỷ Lạc cần tuyển thêm 6 bạn nam (cao từ 1m72) và 6 bạn nữ (cao từ 1m58), ngoại hình ưa nhìn, đúng giờ cho lễ ăn hỏi sáng Chủ nhật tại Cầu Giấy.\n\n• Quyền lợi: Cát-xê 350.000đ/ca sáng + bao lì xì duyên 100.000đ + hỗ trợ trang phục áo dài lụa cao cấp & ăn sáng.\n• Tập trung lúc 6h45, kết thúc trước 10h30.\n• Các bạn sinh viên hoặc cộng tác viên đã có kinh nghiệm vui lòng bình luận hoặc nhắn Zalo trực tiếp để giữ slot!",
                    'province_code' => 'ha-noi',
                    'district_name' => 'Quận Cầu Giấy',
                    'budget_min' => 350000,
                    'budget_max' => 450000,
                    'budget_unit' => 'người/ca',
                    'event_date' => now()->addDays(4)->format('Y-m-d'),
                    'is_urgent' => true,
                    'is_featured' => true,
                    'hours_ago' => 2,
                    'media' => [
                        '/assets/client/images/blog/sap-xep-ban-tiec-cuoi-chinh-xac-nho-rsvp.webp',
                        '/assets/client/images/blog/mau-loi-moi-rsvp-cuoi-tinh-te.webp',
                        '/assets/client/images/blog/cach-tao-rsvp-cuoi-bia.webp',
                        '/assets/client/images/blog/rsvp-dam-cuoi-la-gi-va-loi-ich.webp',
                        '/assets/client/images/blog/moc-thoi-gian-gui-thiep-va-chot-rsvp-cuoi.webp',
                        '/assets/client/images/blog/thiep-cuoi-giay-ket-hop-ma-qr-rsvp.webp',
                        '/assets/client/images/blog/so-sanh-4-cach-tao-rsvp-cuoi.webp',
                        '/assets/client/images/blog/luu-y-thiet-ke-rsvp-cho-nguoi-lon-tuoi.webp',
                    ],
                ],
            ],
            [
                'email' => 'doitac.nharap.hcm@mayhen.vn',
                'name' => 'Nhà Rạp & Tiệc Cưới Hoàng Kim Sài Gòn',
                'slug' => 'nha-rap-tiec-cuoi-hoang-kim-sg',
                'phone' => '0909334455',
                'address' => 'TP. Thủ Đức, TP. Hồ Chí Minh',
                'tier' => 'platinum',
                'post' => [
                    'slug' => 'cho-thue-rap-cuoi-ban-ghe-tiffany-bat-dua-su-cao-cap-tphcm',
                    'order_code' => 'CMPTDEMO0002',
                    'category' => 'rap_bat_dua',
                    'post_type' => 'service',
                    'title' => 'Nhận đám cưới cho thuê rạp sự kiện trong suốt, bàn ghế Tiffany & 60 mâm bát đũa sứ TP.HCM',
                    'content' => "Nhà Rạp Hoàng Kim còn trống lịch cuối tuần này và tuần sau cho các đám cưới gia đình tại TP. Thủ Đức, Bình Thạnh, Quận 7, Gò Vấp và lân cận.\n\n• Rạp khung không gian che mưa nắng, trần voan đèn fairy light lung linh.\n• Cho thuê trọn bộ bát đũa sứ Minh Long, ly pha lê, khăn trải bàn kem champagne, ghế Tiffany mạ vàng.\n• Miễn phí khảo sát mặt bằng & vận chuyển trong bán kính 15km. Nhận hợp tác chạy show cùng các đơn vị nấu cỗ & Wedding Planner!",
                    'province_code' => 'ho-chi-minh',
                    'district_name' => 'TP. Thủ Đức',
                    'budget_min' => 6500000,
                    'budget_max' => 18000000,
                    'budget_unit' => 'gói tiệc',
                    'event_date' => now()->addDays(9)->format('Y-m-d'),
                    'is_urgent' => false,
                    'is_featured' => true,
                    'hours_ago' => 4,
                    'media' => [
                        '/assets/client/images/blog/sap-xep-ban-tiec-cuoi-chinh-xac-nho-rsvp.webp',
                        '/assets/client/images/blog/rsvp-dam-cuoi-la-gi-va-loi-ich.webp',
                        '/assets/client/images/blog/cach-tao-rsvp-cuoi-bia.webp',
                        '/assets/client/images/blog/mau-loi-moi-rsvp-cuoi-tinh-te.webp',
                        '/assets/client/images/blog/thiep-cuoi-giay-ket-hop-ma-qr-rsvp.webp',
                        '/assets/client/images/blog/moc-thoi-gian-gui-thiep-va-chot-rsvp-cuoi.webp',
                        '/assets/client/images/blog/trai-nghiem-form-rsvp-cuoi-tren-dien-thoai.webp',
                    ],
                ],
            ],
            [
                'email' => 'doitac.giatien.dn@mayhen.vn',
                'name' => 'Mộc Miên Wedding Decor Đà Nẵng',
                'slug' => 'moc-mien-wedding-decor-da-nang',
                'phone' => '0914556677',
                'address' => 'Quận Hải Châu, Đà Nẵng',
                'tier' => 'gold',
                'post' => [
                    'slug' => 'trang-tri-gia-tien-cong-hoa-rong-phuong-da-nang-hoi-an',
                    'order_code' => 'CMPTDEMO0003',
                    'category' => 'gia_tien',
                    'post_type' => 'promo',
                    'title' => 'Ưu đãi mùa cưới: Trang trí gia tiên hoa tươi & cổng rồng phượng cao cấp Đà Nẵng – Hội An',
                    'content' => "Mộc Miên mở ưu đãi trọn gói trang trí bàn thờ gia tiên tông kem vàng – đỏ rượu vang theo phong cách Quiet Luxury cho các cặp đôi tổ chức trong tháng này.\n\n• Bao gồm: Phông lụa chữ Hỷ nổi, 2 bàn hai họ phủ sequin, 12 ghế nơ lụa, bộ ấm trà cao cấp, cổng hoa tươi thiết kế riêng.\n• Tặng kèm 100% chi phí bảng Welcome tên cô dâu chú rể khi đặt lịch trước 14 ngày.",
                    'province_code' => 'da-nang',
                    'district_name' => 'Quận Hải Châu',
                    'budget_min' => 4900000,
                    'budget_max' => 12500000,
                    'budget_unit' => 'trọn gói',
                    'event_date' => now()->addDays(15)->format('Y-m-d'),
                    'is_urgent' => false,
                    'is_featured' => true,
                    'hours_ago' => 7,
                    'media' => [
                        '/assets/client/images/blog/mau-loi-moi-rsvp-cuoi-tinh-te.webp',
                        '/assets/client/images/blog/thiep-cuoi-giay-ket-hop-ma-qr-rsvp.webp',
                    ],
                ],
            ],
            [
                'email' => 'doitac.batdua.hp@mayhen.vn',
                'name' => 'Cỗ Cưới & Cho Thuê Bát Đũa An Khang Hải Phòng',
                'slug' => 'co-cuoi-cho-thue-bat-dua-an-khang-hp',
                'phone' => '0936778899',
                'address' => 'Quận Lê Chân, Hải Phòng',
                'tier' => 'silver',
                'post' => [
                    'slug' => 'tim-dam-cuoi-thue-bat-dua-ban-ghe-nha-rap-hai-phong',
                    'order_code' => 'CMPTDEMO0004',
                    'category' => 'rap_bat_dua',
                    'post_type' => 'need_partner',
                    'title' => 'Tìm đám cưới thuê bát đũa, nồi nấu cỗ, rạp cưới trọn gói tại Hải Phòng & Hải Dương',
                    'content' => "Đơn vị An Khang sở hữu kho hơn 120 bộ bát đũa sứ trắng viền vàng, mâm inox 304, bàn ghế tiệc cưới bọc áo ghế mới tinh 100%.\n\n• Nhận phục vụ từ 15 đến 100 mâm cỗ cưới tại gia.\n• Có sẵn đội ngũ rửa dọn & setup bàn tiệc nhanh gọn sau lễ.\n• Đặc biệt có chính sách chiết khấu hấp dẫn cho các đội nấu cỗ lưu động và đối tác tổ chức sự kiện hợp tác lâu dài.",
                    'province_code' => 'hai-phong',
                    'district_name' => 'Quận Lê Chân',
                    'budget_min' => 120000,
                    'budget_max' => 250000,
                    'budget_unit' => 'mâm/ngày',
                    'event_date' => null,
                    'is_urgent' => false,
                    'is_featured' => false,
                    'hours_ago' => 11,
                    'media' => [
                        '/assets/client/images/blog/sap-xep-ban-tiec-cuoi-chinh-xac-nho-rsvp.webp',
                    ],
                ],
            ],
            [
                'email' => 'doitac.mc.dnai@mayhen.vn',
                'name' => 'Vũ Phong MC & Âm Thanh Ánh Sáng Đồng Nai',
                'slug' => 'vu-phong-mc-am-thanh-dong-nai',
                'phone' => '0977445566',
                'address' => 'Biên Hòa, Đồng Nai',
                'tier' => 'silver',
                'post' => [
                    'slug' => 'mc-dan-le-cuoi-dan-am-thanh-anh-sang-ban-nhac-dong-nai',
                    'order_code' => 'CMPTDEMO0005',
                    'category' => 'mc_am_thanh',
                    'post_type' => 'service',
                    'title' => 'Cung cấp MC lễ cưới trang trọng, ban nhạc Acoustic & dàn loa ánh sáng sân khấu Đồng Nai – Bình Phước cũ',
                    'content' => "Nhận lịch dẫn chương trình Lễ Gia Tiên, Lễ Thành Hôn, Tiệc Nhà Hàng và cho thuê trọn bộ dàn âm thanh line-array, màn LED tiệc cưới khắp khu vực Đồng Nai (Biên Hòa, Long Khánh, Đồng Xoài) và lân cận TP.HCM.\n\n• Kịch bản lễ cưới tinh tế, ấm cúng, đúng lễ nghi hai họ.\n• Nhận kết hợp với các sảnh tiệc & đơn vị nhà rạp cần đội âm thanh – MC đồng bộ.",
                    'province_code' => 'dong-nai',
                    'district_name' => 'Biên Hòa',
                    'budget_min' => 2500000,
                    'budget_max' => 8500000,
                    'budget_unit' => 'buổi lễ',
                    'event_date' => now()->addDays(12)->format('Y-m-d'),
                    'is_urgent' => false,
                    'is_featured' => false,
                    'hours_ago' => 16,
                    'media' => [
                        '/assets/client/images/blog/cach-tao-rsvp-cuoi-bia.webp',
                        '/assets/client/images/blog/nhac-hen-xac-nhan-tham-du-rsvp-qua-zalo.webp',
                        '/assets/client/images/blog/so-sanh-4-cach-tao-rsvp-cuoi.webp',
                    ],
                ],
            ],
            [
                'email' => 'doitac.anhcuoi.ct@mayhen.vn',
                'name' => 'Lụa Studio — Phóng Sự Cưới Miền Tây',
                'slug' => 'lua-studio-phong-su-cuoi-mien-tay',
                'phone' => '0944889900',
                'address' => 'Quận Ninh Kiều, Cần Thơ',
                'tier' => 'gold',
                'post' => [
                    'slug' => 'tuyen-tho-phu-chup-anh-quay-phim-phong-su-cuoi-can-tho',
                    'order_code' => 'CMPTDEMO0006',
                    'category' => 'anh_phim',
                    'post_type' => 'hiring',
                    'title' => 'Tuyển thợ phụ chụp ảnh phóng sự cưới & quay highlight sáng Thứ 7 tại Ninh Kiều, Cần Thơ',
                    'content' => "Lụa Studio cần tuyển gấp 1 bạn chụp phóng sự góc phụ (sử dụng Sony/Canon full-frame) và 1 bạn quay highlight cho tiệc cưới 40 bàn tại Ninh Kiều.\n\n• Yêu cầu: Có máy riêng, gu ảnh tự nhiên, đúng giờ và trang phục lịch sự.\n• Thanh toán cát-xê ngay sau khi chép file gốc cuối buổi tiệc.",
                    'province_code' => 'can-tho',
                    'district_name' => 'Quận Ninh Kiều',
                    'budget_min' => 1500000,
                    'budget_max' => 2500000,
                    'budget_unit' => 'show',
                    'event_date' => now()->addDays(6)->format('Y-m-d'),
                    'is_urgent' => true,
                    'is_featured' => false,
                    'hours_ago' => 5,
                    'media' => [
                        '/assets/client/images/blog/rsvp-dam-cuoi-la-gi-va-loi-ich.webp',
                        '/assets/client/images/blog/moc-thoi-gian-gui-thiep-va-chot-rsvp-cuoi.webp',
                        '/assets/client/images/blog/luu-y-thiet-ke-rsvp-cho-nguoi-lon-tuoi.webp',
                        '/assets/client/images/blog/trai-nghiem-form-rsvp-cuoi-tren-dien-thoai.webp',
                    ],
                ],
            ],
        ];

        foreach ($partnersSpec as $spec) {
            $user = User::firstOrCreate(
                ['email' => $spec['email']],
                [
                    'name' => $spec['name'],
                    'phone' => $spec['phone'],
                    'password' => Hash::make(Str::random(24)),
                    'role' => 'partner',
                ]
            );

            $partner = Partner::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'business_name' => $spec['name'],
                    'slug' => $spec['slug'],
                    'partner_code' => Partner::generatePartnerCode(),
                    'phone' => $spec['phone'],
                    'email' => $spec['email'],
                    'address' => $spec['address'],
                    'tier' => $spec['tier'],
                    'commission_rate' => 20.00,
                    'wallet_balance' => 0.00,
                    'status' => 'active',
                ]
            );

            $p = $spec['post'];
            $provMeta = config('community.provinces.'.$p['province_code'], ['name' => 'Hà Nội', 'lat' => 21.0285, 'lng' => 105.8542]);

            $existing = CommunityPost::where('payment_order_code', $p['order_code'])->first();
            if ($existing !== null) {
                if (empty($existing->media_json) && ! empty($p['media'])) {
                    $existing->update(['media_json' => $p['media']]);
                }

                continue;
            }

            CommunityPost::create(
                [
                    'payment_order_code' => $p['order_code'],
                    'uuid' => (string) Str::uuid(),
                    'slug' => $p['slug'],
                    'user_id' => $user->id,
                    'partner_id' => $partner->id,
                    'category' => $p['category'],
                    'post_type' => $p['post_type'],
                    'title' => $p['title'],
                    'content' => $p['content'],
                    'province_code' => $p['province_code'],
                    'province_name' => $provMeta['name'],
                    'district_name' => $p['district_name'],
                    'latitude' => $provMeta['lat'],
                    'longitude' => $provMeta['lng'],
                    'budget_min' => $p['budget_min'],
                    'budget_max' => $p['budget_max'],
                    'budget_unit' => $p['budget_unit'],
                    'event_date' => $p['event_date'],
                    'contact_phone' => $spec['phone'],
                    'contact_zalo' => $spec['phone'],
                    'contact_visible' => true,
                    'media_json' => $p['media'] ?? [],
                    'tags_json' => [config('community.categories.'.$p['category'].'.short', 'Dịch vụ'), $provMeta['name']],
                    'status' => CommunityPost::STATUS_PUBLISHED,
                    'is_featured' => $p['is_featured'],
                    'is_urgent' => $p['is_urgent'],
                    'featured_until' => $p['is_featured'] ? now()->addDays(5) : now()->addDays(2),
                    'published_at' => now()->subHours($p['hours_ago']),
                    'expires_at' => now()->addDays(30),
                    'fee_amount' => 299000,
                    'billing_tier' => CommunityPost::TIER_PARTNER_MONTHLY,
                    'allows_external_link' => true,
                    'payment_status' => CommunityPost::PAY_PAID,
                    'payment_checkout_token' => bin2hex(random_bytes(32)),
                    'paid_at' => now()->subHours($p['hours_ago']),
                    'quality_score' => 88.0,
                    'risk_score' => 0.0,
                    'ai_signals_json' => ['seeded' => true],
                ]
            );
        }

        // Seed 5 Tin 24h (Stories) mẫu đang hoạt động nếu chưa có tin nào
        if (CommunityStory::query()->active()->count() === 0) {
            $storySpecs = [
                [
                    'email' => 'doitac.betrap.hn@mayhen.vn',
                    'story_type' => CommunityStory::TYPE_PHOTO,
                    'media_url' => '/assets/client/images/blog/mau-loi-moi-rsvp-cuoi-tinh-te.webp',
                    'caption' => 'Còn trống 1 đội bê tráp 6 nam 6 nữ sáng Chủ nhật tại Cầu Giấy — nhắn Zalo giữ lịch ngay!',
                    'bg_theme' => 'burgundy',
                    'province_code' => 'ha-noi',
                    'hours_ago' => 1,
                ],
                [
                    'email' => 'doitac.nharap.hcm@mayhen.vn',
                    'story_type' => CommunityStory::TYPE_PHOTO,
                    'media_url' => '/assets/client/images/blog/sap-xep-ban-tiec-cuoi-chinh-xac-nho-rsvp.webp',
                    'caption' => 'Vừa bàn giao xong sảnh tiệc 45 bàn bát đũa sứ trắng viền vàng tại TP. Thủ Đức ✨',
                    'bg_theme' => 'obsidian',
                    'province_code' => 'ho-chi-minh',
                    'hours_ago' => 2,
                ],
                [
                    'email' => 'doitac.giatien.dn@mayhen.vn',
                    'story_type' => CommunityStory::TYPE_TEXT,
                    'media_url' => null,
                    'caption' => 'Mộc Miên mở thêm 2 suất trang trí gia tiên hoa tươi tuần sau tại Đà Nẵng – Hội An. Miễn phí bảng Welcome cho cặp đôi đặt sớm!',
                    'bg_theme' => 'burgundy',
                    'province_code' => 'da-nang',
                    'hours_ago' => 3,
                ],
                [
                    'email' => 'doitac.batdua.hp@mayhen.vn',
                    'story_type' => CommunityStory::TYPE_PHOTO,
                    'media_url' => '/assets/client/images/blog/cach-tao-rsvp-cuoi-bia.webp',
                    'caption' => 'Kho bát đũa sứ & bàn ghế tiệc cưới Hải Phòng sẵn sàng phục vụ cuối tuần này.',
                    'bg_theme' => 'emerald',
                    'province_code' => 'hai-phong',
                    'hours_ago' => 5,
                ],
                [
                    'email' => 'doitac.anhcuoi.ct@mayhen.vn',
                    'story_type' => CommunityStory::TYPE_PHOTO,
                    'media_url' => '/assets/client/images/blog/rsvp-dam-cuoi-la-gi-va-loi-ich.webp',
                    'caption' => 'Cần gấp 1 thợ phụ phóng sự cưới sáng Thứ 7 tại Ninh Kiều, Cần Thơ — thanh toán ngay cuối buổi!',
                    'bg_theme' => 'midnight',
                    'province_code' => 'can-tho',
                    'hours_ago' => 4,
                ],
            ];

            foreach ($storySpecs as $st) {
                $u = User::where('email', $st['email'])->first();
                if (! $u) {
                    continue;
                }
                $prov = config('community.provinces.'.$st['province_code'], ['name' => 'Toàn quốc']);
                $createdAt = now()->subHours($st['hours_ago']);
                CommunityStory::create([
                    'uuid' => (string) Str::uuid(),
                    'user_id' => $u->id,
                    'partner_id' => $u->partner?->id,
                    'story_type' => $st['story_type'],
                    'media_url' => $st['media_url'],
                    'caption' => $st['caption'],
                    'bg_theme' => $st['bg_theme'],
                    'province_code' => $st['province_code'],
                    'province_name' => $prov['name'] ?? 'Toàn quốc',
                    'contact_phone' => $u->partner?->phone ?: $u->phone,
                    'status' => CommunityStory::STATUS_ACTIVE,
                    'expires_at' => $createdAt->copy()->addHours(24),
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
            }
        }
    }
}
