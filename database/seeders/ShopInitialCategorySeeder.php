<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ShopCategory;
use App\Models\ShopProduct;
use App\Services\Shop\ShopImageService;
use Illuminate\Database\Seeder;

class ShopInitialCategorySeeder extends Seeder
{
    public function run(): void
    {
        $imageService = app(ShopImageService::class);
        $imageService->ensureDefaultPlaceholders();

        $categories = [
            [
                'slug' => 'sinh-le-phu-kien-an-hoi',
                'name' => 'Sính Lễ & Phụ Kiện Ăn Hỏi',
                'short_description' => 'Khăn phủ tráp thêu song hỷ, nơ lụa, chữ Hỷ nổi 3D, tem dán lễ vật và phụ kiện bày mâm quả trang trọng chuẩn 3 miền.',
                'seo_intro_html' => '<p>Bộ sưu tập <strong>phụ kiện lễ ăn hỏi &amp; dạm ngõ</strong> được tuyển chọn giúp mâm sính lễ hai họ chỉn chu, đồng điệu tông màu đỏ son, vàng champagne và kem ngà.</p>',
                'meta_title' => 'Phụ Kiện Lễ Ăn Hỏi, Trang Trí Tráp & Gia Tiên Đẹp Giá Tốt',
                'meta_description' => 'Tuyển chọn khăn phủ tráp, chữ Song Hỷ 3D, tem dán sính lễ và phụ kiện trang trí lễ ăn hỏi trang trọng, giao nhanh tận nhà.',
                'sort_order' => 1,
                'palette' => [[248, 240, 238], [156, 44, 56]],
            ],
            [
                'slug' => 'trang-tri-phong-tan-hon',
                'name' => 'Trang Trí Phòng Tân Hôn',
                'short_description' => 'Set chữ Hỷ nhung nỉ dán đầu giường, đèn ngủ ấm áp, ga gối lụa thêu tinh tế và cánh hoa lụa trải phòng cưới không lem màu.',
                'seo_intro_html' => '<p>Gợi ý các set <strong>trang trí phòng tân hôn</strong> sang trọng, dễ tự tay hoàn thiện trong 20 phút, không làm bong sơn tường và lên hình phóng sự cưới cực đẹp.</p>',
                'meta_title' => 'Set Trang Trí Phòng Cưới, Phòng Tân Hôn Sang Trọng Dễ Dán',
                'meta_description' => 'Tổng hợp set chữ Hỷ nỉ nhung đầu giường, đèn trang trí và phụ kiện phòng tân hôn tinh tế, không bong tróc tường, giá ưu đãi.',
                'sort_order' => 2,
                'palette' => [[250, 242, 240], [178, 86, 94]],
            ],
            [
                'slug' => 'hop-nhan-khay-trau-phong-bao',
                'name' => 'Hộp Nhẫn, Khay Trầu & Phong Bao',
                'short_description' => 'Hộp nhẫn cưới nhung/gỗ khắc tinh xảo, phong bao lì xì bê tráp dày dặn ép kim vàng và khay rượu lễ gia tiên.',
                'seo_intro_html' => '<p>Những chi tiết nhỏ nhưng xuất hiện cận cảnh nhiều nhất trong bộ ảnh phóng sự cưới: <strong>hộp đựng nhẫn cưới, phong bao lì xì trao duyên</strong> và bộ khay trà rượu gia tiên.</p>',
                'meta_title' => 'Hộp Đựng Nhẫn Cưới, Phong Bao Lì Xì Bê Tráp Ép Kim Cao Cấp',
                'meta_description' => 'Chọn hộp nhẫn cưới nhung, hộp gỗ đôi, phong bao lì xì bê tráp giấy mỹ thuật ép kim sang trọng cho khoảnh khắc trao nhẫn.',
                'sort_order' => 3,
                'palette' => [[248, 244, 236], [176, 138, 84]],
            ],
            [
                'slug' => 'phu-kien-co-dau-chu-re',
                'name' => 'Phụ Kiện Cô Dâu & Chú Rể',
                'short_description' => 'Voan cài tóc cô dâu, trâm cài áo dài, hoa cài áo chú rể, găng tay ren, áo choàng lụa makeup buổi sáng và giày cưới êm chân.',
                'seo_intro_html' => '<p>Tuyển chọn <strong>phụ kiện cô dâu &amp; chú rể</strong> tôn dáng, thoải mái suốt 8 tiếng tiếp khách và ăn ảnh dưới ánh đèn sảnh tiệc.</p>',
                'meta_title' => 'Phụ Kiện Cô Dâu Chú Rể: Voan Cài Tóc, Áo Choàng Makeup, Cài Áo',
                'meta_description' => 'Sắm nhanh voan cô dâu, áo choàng lụa chụp ảnh makeup, trâm cài áo dài và nơ/cài áo chú rể lịch lãm với mức giá tiết kiệm.',
                'sort_order' => 4,
                'palette' => [[249, 246, 242], [158, 132, 104]],
            ],
            [
                'slug' => 'ban-gallery-khung-anh',
                'name' => 'Bàn Gallery & Khung Ảnh Cưới',
                'short_description' => 'Bộ khung ảnh để bàn nhiều kích cỡ, sổ ký tên lưu bút, thùng tiền mừng an toàn, nến điện tử và chân đế bảng Welcome.',
                'seo_intro_html' => '<p>Tự set-up <strong>bàn đón khách Gallery</strong> mang dấu ấn riêng của hai vợ chồng với chi phí chỉ bằng 1/3 thuê gói trang trí lẻ bên ngoài.</p>',
                'meta_title' => 'Phụ Kiện Trang Trí Bàn Gallery Đám Cưới, Khung Ảnh & Thùng Tiền Mừng',
                'meta_description' => 'Trọn bộ khung ảnh bàn Gallery, thùng tiền mừng cưới sang trọng, sổ ký tên và nến LED an toàn cho sảnh đón khách tiệc cưới.',
                'sort_order' => 5,
                'palette' => [[244, 246, 241], [122, 142, 112]],
            ],
            [
                'slug' => 'qua-cam-on-khach-moi',
                'name' => 'Quà Cảm Ơn Khách Mời',
                'short_description' => 'Hộp quà đáp lễ gấp sẵn, nến thơm mini, trà hoa thảo mộc, mật ong lọ thủy tinh kèm nơ lụa & thẻ cảm ơn in sẵn.',
                'seo_intro_html' => '<p>Gửi trao lời tri ân tinh tế tại mỗi bàn tiệc bằng những <strong>set quà cảm ơn khách mời (Wedding Favors)</strong> hữu dụng, đẹp mắt và vừa vặn ngân sách từ 8k–35k/phần.</p>',
                'meta_title' => 'Quà Cảm Ơn Khách Mời Đám Cưới (Wedding Favors) Tinh Tế Từ 8K',
                'meta_description' => 'Gợi ý hộp quà đáp lễ đám cưới, nến thơm, trà hoa, socola và túi quà cảm ơn khách mời sang trọng, tối ưu chi phí theo số bàn.',
                'sort_order' => 6,
                'palette' => [[246, 243, 237], [166, 136, 98]],
            ],
            [
                'slug' => 'phao-giay-canh-hoa-dao-cu',
                'name' => 'Pháo Giấy, Cánh Hoa & Đạo Cụ Lễ',
                'short_description' => 'Ống pháo hoa giấy ruy-băng an toàn không khói, giỏ tung cánh hoa, bong bóng sảnh tiệc và bảng cầm tay chụp ảnh bạn bè.',
                'seo_intro_html' => '<p>Bí quyết tạo hiệu ứng bùng nổ cảm xúc lúc rước dâu ra cổng và bước lên lễ đường bằng <strong>pháo ruy-băng &amp; cánh hoa tung an toàn</strong>, dễ thu dọn.</p>',
                'meta_title' => 'Pháo Giấy Đám Cưới, Pháo Ruy Băng Không Khói & Đạo Cụ Chụp Ảnh',
                'meta_description' => 'Đặt mua pháo giấy ruy-băng cầm tay an toàn, cánh hoa tung lễ đường và bảng hashtag chụp ảnh đám cưới vui nhộn, giá sỉ.',
                'sort_order' => 7,
                'palette' => [[250, 245, 239], [184, 114, 88]],
            ],
            [
                'slug' => 'tui-khan-cap-ngay-cuoi',
                'name' => 'Túi Khẩn Cấp Ngày Cưới',
                'short_description' => 'Miếng dán chống phồng gót giày, băng keo thời trang cố định cổ váy, giấy thấm dầu, kim chỉ mini và miếng dán ngực cô dâu.',
                'seo_intro_html' => '<p>Danh sách những món "nhỏ mà cứu nguy tức thì" cần có trong <strong>túi khẩn cấp của phù dâu</strong> trong suốt ngày ăn hỏi và ngày đãi tiệc.</p>',
                'meta_title' => 'Đồ Dùng Khẩn Cấp Cho Cô Dâu Ngày Cưới: Băng Keo Váy, Êm Gót Giày',
                'meta_description' => 'Chuẩn bị trọn bộ phụ kiện cứu nguy ngày cưới: băng dính cố định váy cưới, lót êm chân cao gót, giấy thấm dầu giữ lớp makeup.',
                'sort_order' => 8,
                'palette' => [[245, 244, 247], [128, 116, 138]],
            ],
        ];

        $categoryMap = [];
        foreach ($categories as $catData) {
            $art = $imageService->ensureStarterProductArtwork(
                'cat-'.$catData['slug'],
                $catData['palette'][0],
                $catData['palette'][1]
            );

            $cat = ShopCategory::query()->updateOrCreate(
                ['slug' => $catData['slug']],
                [
                    'name' => $catData['name'],
                    'icon_url' => $art['thumb'],
                    'short_description' => $catData['short_description'],
                    'seo_intro_html' => $catData['seo_intro_html'],
                    'meta_title' => $catData['meta_title'],
                    'meta_description' => $catData['meta_description'],
                    'sort_order' => $catData['sort_order'],
                    'is_active' => true,
                ]
            );

            $categoryMap[$catData['slug']] = [
                'model' => $cat,
                'palette' => $catData['palette'],
            ];
        }

        // Chỉ khởi tạo 8 sản phẩm mẫu đầu tiên khi bảng sản phẩm hoàn toàn trống (không ghi đè sản phẩm thật của Admin)
        if (ShopProduct::query()->exists()) {
            return;
        }

        $starterProducts = [
            [
                'cat_slug' => 'hop-nhan-khay-trau-phong-bao',
                'slug' => 'hop-dung-nhan-cuoi-nhung-kem-khe-doi',
                'name' => 'Hộp Đựng Nhẫn Cưới Nhung Kem Khe Đôi Phong Cách Bắc Âu',
                'price_vnd' => 89_000,
                'original_price_vnd' => 145_000,
                'voucher_note' => 'Miễn phí vận chuyển đơn từ 99k trên sàn',
                'affiliate_url' => 'https://shopee.vn/search?keyword=hop%20dung%20nhan%20cuoi%20nhung%20kem',
                'sold_display' => 'Đã chọn 1,4k+',
                'wedding_stage_tag' => 'co-dau-chu-re',
                'recommended_days_before' => 15,
                'short_summary' => 'Hộp nhung mịn màu kem champagne hai khe cắm nhẫn chắc chắn, lên hình chụp cận cảnh trao nhẫn cực sang và không lóa đèn flash.',
                'highlights_json' => [
                    'Chất nhung lì mịn tông kem ngà đồng điệu váy cưới & áo dài trắng',
                    'Thiết kế 2 khe song song giữ đứng cả nhẫn nam bản to lẫn nhẫn nữ đính đá',
                    'Kích thước gọn trong lòng bàn tay phù rể/phù dâu khi bưng khay trao nhẫn',
                ],
                'specs_json' => [
                    ['label' => 'Kích thước', 'value' => '5.5 × 5.5 × 4.8 cm'],
                    ['label' => 'Chất liệu', 'value' => 'Cốt gỗ bọc nhung mịn cao cấp'],
                    ['label' => 'Số khe nhẫn', 'value' => '2 khe đôi (Cô dâu & Chú rể)'],
                    ['label' => 'Tông màu', 'value' => 'Kem Champagne / Đỏ Rượu Vang'],
                ],
                'wedding_tip_note' => 'Nên đặt trước lễ cưới ít nhất 2 tuần để thợ chụp phóng sự dùng chụp flatlay cùng thiệp giấy, nước hoa và giày cưới vào sáng sớm.',
                'editorial_rating' => 4.9,
                'editorial_review_note' => 'Phom hộp bát giác bo góc rất ăn ảnh dưới ánh sáng tự nhiên, nhung dày không bám bụi và tôn màu vàng/bạch kim của cặp nhẫn cưới.',
                'is_featured' => true,
                'sort_order' => 1,
            ],
            [
                'cat_slug' => 'trang-tri-phong-tan-hon',
                'slug' => 'set-chu-hy-ni-nhung-3d-dan-dau-giuong-cuoi',
                'name' => 'Set Chữ Hỷ Nỉ Nhung Cắt Laser 3D Trang Trí Đầu Giường Tân Hôn',
                'price_vnd' => 129_000,
                'original_price_vnd' => 199_000,
                'voucher_note' => 'Tặng kèm keo đất sét chuyên dụng không bong sơn tường',
                'affiliate_url' => 'https://shopee.vn/search?keyword=set%20chu%20hy%20ni%20nhung%20trang%20tri%20phong%20cuoi',
                'sold_display' => 'Đã chọn 2,1k+',
                'wedding_stage_tag' => 'phong-tan-hon',
                'recommended_days_before' => 10,
                'short_summary' => 'Trọn bộ chữ Song Hỷ nhung dày 3mm phối họa tiết hoa trà thanh lịch, dán hoàn thiện đầu giường chỉ trong 15 phút mà không làm tróc sơn.',
                'highlights_json' => [
                    'Vải nỉ nhung ép dày 3mm cứng cáp, không quăn mép như decal giấy mỏng',
                    'Đi kèm sáp dán tường chuyên dụng, tháo ra sau lễ sạch 100% vết keo',
                    'Tông đỏ trầm hoàng gia kết hợp viền nhũ kim sang trọng, không chói gắt',
                ],
                'specs_json' => [
                    ['label' => 'Đường kính chữ chính', 'value' => '45 cm (phù hợp giường 1m6 – 2m)'],
                    ['label' => 'Chất liệu', 'value' => 'Nỉ nhung dày 3mm cắt laser sắc nét'],
                    ['label' => 'Phụ kiện kèm theo', 'value' => 'Đôi chim câu / Hoa phụ + Keo dán không dấu'],
                ],
                'wedding_tip_note' => 'Lau sạch bụi trên mảng tường đầu giường bằng khăn khô trước khi dán 1–2 ngày trước lễ đón dâu để bám chắc nhất.',
                'editorial_rating' => 4.8,
                'editorial_review_note' => 'Giải pháp trang trí phòng cưới tiết kiệm và thẩm mỹ nhất cho cặp đôi yêu thích nét Á Đông tinh giản.',
                'is_featured' => true,
                'sort_order' => 2,
            ],
            [
                'cat_slug' => 'sinh-le-phu-kien-an-hoi',
                'slug' => 'bo-20-phong-bao-li-xi-be-trap-ep-kim-song-hy',
                'name' => 'Bộ 20 Phong Bao Lì Xì Trao Duyên Bê Tráp Giấy Mỹ Thuật Ép Kim',
                'price_vnd' => 45_000,
                'original_price_vnd' => 75_000,
                'voucher_note' => 'Mua 2 bộ đủ cho cả đội bê tráp nhà trai & nhà gái',
                'affiliate_url' => 'https://shopee.vn/search?keyword=phong%20bao%20li%20xi%20be%20trap%20ep%20kim',
                'sold_display' => 'Đã chọn 3,8k+',
                'wedding_stage_tag' => 'le-an-hoi',
                'recommended_days_before' => 14,
                'short_summary' => 'Giấy mỹ thuật ánh nhũ định lượng 180gsm dày dặn, để thẳng tờ tiền mới không cần gấp đôi, ép kim chữ Song Hỷ nổi bật.',
                'highlights_json' => [
                    'Định lượng giấy dày 180gsm cầm chắc tay, không nhăn gãy khi bỏ túi áo dài',
                    'Khổ lớn để phẳng tờ polime mới nguyên tờ cực kỳ lịch sự',
                    'Nắp gài sẵn tiện lợi, không cần dùng băng dính hay hồ dán',
                ],
                'specs_json' => [
                    ['label' => 'Quy cách', 'value' => '20 phong bao / hộp'],
                    ['label' => 'Kích thước', 'value' => '9 × 17 cm (để thẳng tờ tiền)'],
                    ['label' => 'Định lượng giấy', 'value' => 'Giấy nhũ mỹ thuật 180gsm ép kim nổi'],
                ],
                'wedding_tip_note' => 'Với lễ 5 tráp cần chuẩn bị 10 phong bao, 7 tráp cần 14 phong bao và 9 tráp cần 18 phong bao (cho cả hai bên trao lại duyên).',
                'editorial_rating' => 4.9,
                'editorial_review_note' => 'Món phụ kiện nhỏ dưới 50k nhưng nâng tầm nghi thức trao duyên trước cổng hoa lên rất trang nhã.',
                'is_featured' => true,
                'sort_order' => 3,
            ],
            [
                'cat_slug' => 'phu-kien-co-dau-chu-re',
                'slug' => 'ao-choang-lua-co-dau-chup-anh-makeup-buoi-sang',
                'name' => 'Áo Choàng Lụa Cô Dâu Thêu Chữ Bride Chụp Ảnh Makeup Sáng Ngày Cưới',
                'price_vnd' => 159_000,
                'original_price_vnd' => 240_000,
                'voucher_note' => 'Mặc cài dây đai dễ cởi, không chạm hỏng tóc & lớp nền makeup',
                'affiliate_url' => 'https://shopee.vn/search?keyword=ao%20choang%20lua%20co%20dau%20bride',
                'sold_display' => 'Đã chọn 1,1k+',
                'wedding_stage_tag' => 'co-dau-chu-re',
                'recommended_days_before' => 14,
                'short_summary' => 'Áo choàng lụa satin mềm mát giúp cô dâu thoải mái trong 2–3 tiếng trang điểm làm tóc mà khi cởi ra thay váy cưới không hề chạm vào mặt.',
                'highlights_json' => [
                    'Thiết kế buộc đai mở vạt trước — cởi thay váy cưới 0% nguy cơ quệt hỏng tóc búi',
                    'Chất lụa satin rủ nhẹ, không xuyên thấu, lên hình hậu trường cực kỳ sang',
                    'Có đủ màu Trắng Kem cho Cô dâu và Hồng Phấn/Champagne cho hội Phù dâu',
                ],
                'specs_json' => [
                    ['label' => 'Chất liệu', 'value' => 'Lụa Satin mềm ít nhăn'],
                    ['label' => 'Freesize', 'value' => 'Phù hợp từ 42kg – 65kg'],
                    ['label' => 'Chi tiết lưng', 'value' => 'Thêu chữ Bride chỉ vàng tinh tế'],
                ],
                'wedding_tip_note' => 'Ủi hơi nước nhẹ và treo sẵn lên móc gỗ từ tối hôm trước để sáng sớm thợ chụp ảnh quay cảnh treo váy & áo choàng đẹp nhất.',
                'editorial_rating' => 4.8,
                'editorial_review_note' => 'Rất thiết thực cho buổi sáng ngày cưới: vừa kín đáo lịch sự khi ekip quay chụp vào phòng, vừa bảo vệ tuyệt đối kiểu tóc cô dâu.',
                'is_featured' => true,
                'sort_order' => 4,
            ],
            [
                'cat_slug' => 'ban-gallery-khung-anh',
                'slug' => 'set-9-khung-anh-ban-gallery-dam-cuoi-vien-vang-kem',
                'name' => 'Set 9 Khung Ảnh Trang Trí Bàn Gallery Tiệc Cưới Phối Viền Vàng Champagne',
                'price_vnd' => 265_000,
                'original_price_vnd' => 390_000,
                'voucher_note' => 'Đủ bố cục cao thấp chuẩn studio, tái sử dụng bày phòng khách sau cưới',
                'affiliate_url' => 'https://shopee.vn/search?keyword=bo%20khung%20anh%20ban%20gallery%20dam%20cuoi',
                'sold_display' => 'Đã chọn 860+',
                'wedding_stage_tag' => 'ban-gallery',
                'recommended_days_before' => 12,
                'short_summary' => 'Phối sẵn 3 kích cỡ ngang – dọc hài hòa cho bàn đón khách sảnh tiệc, sau lễ cưới dùng trưng bày kệ tivi và bàn trang điểm cực bền.',
                'highlights_json' => [
                    'Phối sẵn 3 cỡ (13×18, 15×21, 20×30 cm) tạo chiều sâu cao thấp tự nhiên trên bàn lễ tân',
                    'Mặt mica trong suốt chống vỡ an toàn tuyệt đối khi vận chuyển ra nhà hàng',
                    'Chân chống cứng cáp cả chiều đứng lẫn chiều ngang',
                ],
                'specs_json' => [
                    ['label' => 'Số lượng bộ', 'value' => '9 khung ảnh phối 3 kích thước'],
                    ['label' => 'Màu viền', 'value' => 'Vàng Champagne / Trắng Kem / Vân Gỗ'],
                    ['label' => 'Mặt bảo vệ', 'value' => 'Mica HD trong suốt chống vỡ'],
                ],
                'wedding_tip_note' => 'Lồng sẵn ảnh cưới vào khung tại nhà rồi bọc xốp nổ theo từng cặp để đội hậu cần mang ra sảnh chỉ mất 5 phút xếp lên bàn.',
                'editorial_rating' => 4.9,
                'editorial_review_note' => 'Đầu tư 1 lần dùng được cả ngày ăn hỏi tại gia lẫn sảnh nhà hàng, sau đám cưới bày luôn trong tổ ấm mới.',
                'is_featured' => true,
                'sort_order' => 5,
            ],
            [
                'cat_slug' => 'qua-cam-on-khach-moi',
                'slug' => 'combo-50-hop-qua-cam-on-khach-moi-kem-no-lua',
                'name' => 'Combo 50 Hộp Quà Cảm Ơn Khách Mời Giấy Mỹ Thuật Kèm Ruy-Băng Lụa & Tag Thank You',
                'price_vnd' => 135_000,
                'original_price_vnd' => 210_000,
                'voucher_note' => 'Chỉ ~2.700đ/hộp đầy đủ nơ lụa + thẻ cảm ơn ép nhũ',
                'affiliate_url' => 'https://shopee.vn/search?keyword=hop%20qua%20cam%20on%20khach%20moi%20dam%20cuoi',
                'sold_display' => 'Đã chọn 2,6k+',
                'wedding_stage_tag' => 'qua-cam-on',
                'recommended_days_before' => 21,
                'short_summary' => 'Hộp giấy cứng bế nếp gấp nhanh không cần keo, vừa vặn 2–4 viên socola Ferrero, túi trà hoa hoặc lọ mật ong mini đặt tại mỗi ghế tiệc.',
                'highlights_json' => [
                    'Bế nếp chuẩn xác, gấp 50 hộp chỉ khoảng 20 phút không tốn băng keo',
                    'Giấy bìa cứng 300gsm đứng phom sang trọng ngay trên khăn ăn bàn tiệc',
                    'Đã gồm sẵn dây ruy-băng lụa bản đẹp và thẻ Thank You đồng bộ',
                ],
                'specs_json' => [
                    ['label' => 'Số lượng', 'value' => '50 vỏ hộp + 50 dây lụa + 50 tag'],
                    ['label' => 'Kích thước lòng hộp', 'value' => '7.5 × 7.5 × 8 cm'],
                    ['label' => 'Chất giấy', 'value' => 'Ivory 300gsm cán mờ chống ẩm'],
                ],
                'wedding_tip_note' => 'Nên đặt dư thêm khoảng 5–8% số lượng khách dự kiến để tránh thiếu quà cho bàn phát sinh.',
                'editorial_rating' => 4.8,
                'editorial_review_note' => 'Chi phí cực mềm nhưng khiến bàn tiệc nhìn như khách sạn 5 sao, khách mời rất thích mang về.',
                'is_featured' => false,
                'sort_order' => 6,
            ],
            [
                'cat_slug' => 'phao-giay-canh-hoa-dao-cu',
                'slug' => 'combo-10-phao-ruy-bang-cam-tay-khong-roi-vun',
                'name' => 'Combo 10 Pháo Ruy-Băng Lụa Cầm Tay Tung Khoảnh Khắc Rước Dâu (Không Vụn Rác)',
                'price_vnd' => 68_000,
                'original_price_vnd' => 110_000,
                'voucher_note' => 'Nhà hàng tiệc cưới cho phép dùng vì ruy-băng dính liền đế, thu gọn trong 3 giây',
                'affiliate_url' => 'https://shopee.vn/search?keyword=phao%20ruy%20bang%20cam%20tay%20dam%20cuoi',
                'sold_display' => 'Đã chọn 4,2k+',
                'wedding_stage_tag' => 'dao-cu-chup-anh',
                'recommended_days_before' => 10,
                'short_summary' => 'Tung dải lụa bay dài 4m tạo khung hình cực thơ khi cô dâu chú rể bước ra cổng hoặc lên sân khấu mà không rơi mảnh vụn xuống sàn/tóc.',
                'highlights_json' => [
                    '100% cơ học quăng tay, không thuốc nổ, không khói, an toàn tuyệt đối trong phòng kín',
                    'Đầu dây ruy-băng giữ cố định ở tay cầm — không xả vụn giấy nên không bị nhà hàng tính phí vệ sinh',
                    'Tạo hiệu ứng dải lụa vòm cung cực bắt sáng trong ảnh & video slow-motion',
                ],
                'specs_json' => [
                    ['label' => 'Quy cách', 'value' => '10 ống pháo ruy-băng / combo'],
                    ['label' => 'Độ vươn dải lụa', 'value' => '3.5 – 4.5 mét'],
                    ['label' => 'Màu sắc', 'value' => 'Trắng Sữa / Vàng Champagne / Đỏ Hỷ'],
                ],
                'wedding_tip_note' => 'Phát cho 6–8 bạn bè đứng hai bên lối đi và nhắc tung chếch góc 45 độ lên cao ngay khi cặp đôi bước qua để không che mặt.',
                'editorial_rating' => 5.0,
                'editorial_review_note' => 'Món đạo cụ được các ekip quay phim phóng sự cưới khuyên dùng nhất hiện nay vì sạch sẽ và lên khung hình cực điện ảnh.',
                'is_featured' => true,
                'sort_order' => 7,
            ],
            [
                'cat_slug' => 'tui-khan-cap-ngay-cuoi',
                'slug' => 'bang-keo-thoi-trang-2-mat-co-dinh-vay-cuoi-co-dau',
                'name' => 'Hộp 36 Miếng Băng Keo Thời Trang Trong Suốt Cố Định Cổ Váy Cưới & Áo Dài',
                'price_vnd' => 39_000,
                'original_price_vnd' => 69_000,
                'voucher_note' => 'Keo y tế dịu nhẹ cho da, bám chắc cả ngày dù ra mồ hôi',
                'affiliate_url' => 'https://shopee.vn/search?keyword=bang%20keo%20thoi%20trang%202%20mat%20co%20dinh%20vay',
                'sold_display' => 'Đã chọn 5,1k+',
                'wedding_stage_tag' => 'co-dau-chu-re',
                'recommended_days_before' => 7,
                'short_summary' => 'Vật bất ly thân giúp cô dâu tự tin cúi chào bàn tiệc, ôm hoa và khiêu vũ với váy cúp ngực hoặc váy trễ vai mà không lo hở hay xô lệch.',
                'highlights_json' => [
                    'Trong suốt hoàn toàn, ẩn kín dưới lớp ren/lụa mỏng của váy cưới và tà áo dài',
                    'Keo chuẩn y tế thân thiện làn da nhạy cảm, không để lại vệt keo trên vải váy thuê',
                    'Hộp thiếc nhỏ gọn bỏ vừa ví cầm tay của phù dâu',
                ],
                'specs_json' => [
                    ['label' => 'Số lượng', 'value' => '36 miếng cắt sẵn / hộp'],
                    ['label' => 'Kích thước miếng', 'value' => '1.8 × 8.5 cm'],
                    ['label' => 'Đặc tính', 'value' => 'Chống mồ hôi, không hại vải lụa & voan'],
                ],
                'wedding_tip_note' => 'Dán lên vùng da sạch khô (chưa thoa phấn body hoặc kem dưỡng ẩm tại điểm dán) để đạt độ bám tối đa suốt buổi tiệc.',
                'editorial_rating' => 4.9,
                'editorial_review_note' => 'Nhỏ gọn dưới 40k nhưng giúp cô dâu thoải mái tươi cười cúi chào từng bàn mà không phải lấy tay giữ ngực váy.',
                'is_featured' => false,
                'sort_order' => 8,
            ],
        ];

        foreach ($starterProducts as $item) {
            $catBundle = $categoryMap[$item['cat_slug']] ?? null;
            if ($catBundle === null) {
                continue;
            }

            /** @var ShopCategory $catModel */
            $catModel = $catBundle['model'];
            $art = $imageService->ensureStarterProductArtwork(
                $item['slug'],
                $catBundle['palette'][0],
                $catBundle['palette'][1]
            );

            ShopProduct::query()->create([
                'category_id' => $catModel->id,
                'name' => $item['name'],
                'slug' => $item['slug'],
                'price_vnd' => $item['price_vnd'],
                'original_price_vnd' => $item['original_price_vnd'],
                'voucher_note' => $item['voucher_note'],
                'affiliate_url' => $item['affiliate_url'],
                'platform_label' => 'Gian Hàng Chính Hãng',
                'sold_display' => $item['sold_display'],
                'thumbnail_url' => $art['thumb'],
                'cover_image_url' => $art['cover'],
                'image_alt' => $item['name'].' — Phụ kiện cưới tuyển chọn Mây Hẹn',
                'short_summary' => $item['short_summary'],
                'highlights_json' => $item['highlights_json'],
                'specs_json' => $item['specs_json'],
                'wedding_stage_tag' => $item['wedding_stage_tag'],
                'recommended_days_before' => $item['recommended_days_before'],
                'wedding_tip_note' => $item['wedding_tip_note'],
                'editorial_rating' => $item['editorial_rating'],
                'editorial_review_note' => $item['editorial_review_note'],
                'is_featured' => $item['is_featured'],
                'is_active' => true,
                'in_stock' => true,
                'sort_order' => $item['sort_order'],
            ]);
        }
    }
}
