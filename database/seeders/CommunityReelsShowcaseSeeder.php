<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\CommunityReel;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CommunityReelsShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        if (CommunityReel::query()->published()->count() > 0) {
            return;
        }

        $specs = [
            [
                'email' => 'doitac.nharap.hcm@mayhen.vn',
                'slug' => 'khong-gian-ban-tiec-cuoi-quiet-luxury-tphcm',
                'category' => 'trang_tri',
                'title' => 'Không gian bàn tiệc cưới ánh nến & hoa trắng tinh khôi tại TP. Thủ Đức',
                'caption' => 'Cận cảnh bàn tiệc 45 mâm tông kem vàng – xanh sage cùng hoa tươi nhập khẩu. Vuốt sang ngang để ngắm trọn bộ góc máy thực tế!',
                'province_code' => 'ho-chi-minh',
                'photos' => [
                    '/assets/client/images/blog/sap-xep-ban-tiec-cuoi-chinh-xac-nho-rsvp.webp',
                    '/assets/client/images/blog/mau-loi-moi-rsvp-cuoi-tinh-te.webp',
                    '/assets/client/images/blog/cach-tao-rsvp-cuoi-bia.webp',
                ],
                'is_featured' => true,
                'hours_ago' => 2,
                'likes' => 42,
                'views' => 318,
            ],
            [
                'email' => 'doitac.giatien.dn@mayhen.vn',
                'slug' => 'chi-tiet-thiep-giay-va-hoa-lan-trang-ngay-cuoi-da-nang',
                'category' => 'pre_wedding',
                'title' => 'Chi tiết sáp niêm phong & hoa lan trắng tinh tế trong buổi sáng lễ gia tiên',
                'caption' => 'Mỗi chi tiết nhỏ từ dải ruy băng lụa đến hoa tươi đều được chăm chút tỉ mỉ cho buổi lễ sáng tại Đà Nẵng.',
                'province_code' => 'da-nang',
                'photos' => [
                    '/assets/client/images/blog/mau-loi-moi-rsvp-cuoi-tinh-te.webp',
                    '/assets/client/images/blog/thiep-cuoi-giay-ket-hop-ma-qr-rsvp.webp',
                    '/assets/client/images/blog/rsvp-dam-cuoi-la-gi-va-loi-ich.webp',
                ],
                'is_featured' => true,
                'hours_ago' => 4,
                'likes' => 37,
                'views' => 264,
            ],
            [
                'email' => 'doitac.betrap.hn@mayhen.vn',
                'slug' => 'khoanh-khac-chuan-bi-le-an-hoi-sang-chu-nhat-ha-noi',
                'category' => 'hau_truong',
                'title' => 'Hậu trường chuẩn bị lễ ăn hỏi sáng Chủ nhật tại Cầu Giấy, Hà Nội',
                'caption' => 'Không khí rộn ràng từ 6h sáng cùng đội hình bê tráp áo dài lụa và mâm tráp rồng phượng sẵn sàng giờ hoàng đạo.',
                'province_code' => 'ha-noi',
                'photos' => [
                    '/assets/client/images/blog/cach-tao-rsvp-cuoi-bia.webp',
                    '/assets/client/images/blog/moc-thoi-gian-gui-thiep-va-chot-rsvp-cuoi.webp',
                ],
                'is_featured' => false,
                'hours_ago' => 6,
                'likes' => 29,
                'views' => 195,
            ],
            [
                'email' => 'doitac.anhcuoi.ct@mayhen.vn',
                'slug' => 'phong-su-cuoi-anh-nang-som-mien-tay-can-tho',
                'category' => 'phong_su',
                'title' => 'Phóng sự cưới tự nhiên đầy cảm xúc dưới ánh nắng sớm Cần Thơ',
                'caption' => 'Ghi lại những nụ cười chân thật nhất của hai họ trong ngày trọng đại — mộc mạc, ấm áp và bền mãi với thời gian.',
                'province_code' => 'can-tho',
                'photos' => [
                    '/assets/client/images/blog/rsvp-dam-cuoi-la-gi-va-loi-ich.webp',
                    '/assets/client/images/blog/luu-y-thiet-ke-rsvp-cho-nguoi-lon-tuoi.webp',
                    '/assets/client/images/blog/so-sanh-4-cach-tao-rsvp-cuoi.webp',
                ],
                'is_featured' => false,
                'hours_ago' => 9,
                'likes' => 51,
                'views' => 412,
            ],
        ];

        foreach ($specs as $sp) {
            $user = User::where('email', $sp['email'])->first() ?? User::query()->first();
            if (! $user) {
                continue;
            }
            $prov = config('community.provinces.'.$sp['province_code'], ['name' => 'Toàn quốc']);
            $publishedAt = now()->subHours($sp['hours_ago']);

            CommunityReel::firstOrCreate(
                ['slug' => $sp['slug']],
                [
                    'uuid' => (string) Str::uuid(),
                    'user_id' => $user->id,
                    'partner_id' => $user->partner?->id,
                    'media_type' => CommunityReel::TYPE_PHOTO,
                    'category' => $sp['category'],
                    'title' => $sp['title'],
                    'caption' => $sp['caption'],
                    'poster_url' => $sp['photos'][0] ?? null,
                    'photos_json' => $sp['photos'],
                    'province_code' => $sp['province_code'],
                    'province_name' => $prov['name'] ?? 'Toàn quốc',
                    'tags_json' => [config('reels.categories.'.$sp['category'].'.short', 'Khoảnh khắc')],
                    'status' => CommunityReel::STATUS_PUBLISHED,
                    'is_featured' => $sp['is_featured'],
                    'views_count' => $sp['views'],
                    'likes_count' => $sp['likes'],
                    'published_at' => $publishedAt,
                ]
            );
        }
    }
}
