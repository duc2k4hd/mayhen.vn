<?php

declare(strict_types=1);

namespace App\Services\PartnerShop;

/**
 * Danh mục 12 mẫu giao diện gian hàng chuyên nghiệp cho đối tác tự do lựa chọn.
 * Mỗi mẫu mô phỏng đúng bố cục, bảng màu và phong cách thương mại điện tử đặc trưng.
 */
class PartnerShopThemeRegistry
{
    public const DEFAULT_THEME = 'shopee-orange';

    /**
     * @return array<string, array{
     *     key: string,
     *     name: string,
     *     subtitle: string,
     *     layout: string,
     *     primary: string,
     *     secondary: string,
     *     header_text: string,
     *     badge_bg: string,
     *     badge_text: string,
     *     surface: string,
     *     has_flash_sale: bool,
     *     has_vouchers: bool,
     *     has_trust_bar: bool,
     *     grid_cols_desktop: int
     * }>
     */
    public static function all(): array
    {
        return [
            'shopee-orange' => [
                'key' => 'shopee-orange',
                'name' => 'Mẫu 01 · Sàn Thời Trang Cam',
                'subtitle' => 'Header cam rực, menu danh mục trái + banner 3 cột, top bán chạy & nút thêm giỏ cam',
                'layout' => 'hero_3col',
                'primary' => '#EE4D2D',
                'secondary' => '#C92C11',
                'header_text' => '#FFFFFF',
                'badge_bg' => '#FFD424',
                'badge_text' => '#B71C1C',
                'surface' => '#F5F5F5',
                'has_flash_sale' => true,
                'has_vouchers' => true,
                'has_trust_bar' => false,
                'grid_cols_desktop' => 4,
            ],
            'chosim-green' => [
                'key' => 'chosim-green',
                'name' => 'Mẫu 02 · Danh Bạ & Dịch Vụ Xanh Lá',
                'subtitle' => 'Menu xanh lá đậm, hộp tìm kiếm nổi bật, 2 cột nội dung + hộp hỗ trợ khách hàng bên phải',
                'layout' => 'directory_2col',
                'primary' => '#0B7A3B',
                'secondary' => '#F59E0B',
                'header_text' => '#FFFFFF',
                'badge_bg' => '#F59E0B',
                'badge_text' => '#FFFFFF',
                'surface' => '#F4F7F5',
                'has_flash_sale' => false,
                'has_vouchers' => false,
                'has_trust_bar' => true,
                'grid_cols_desktop' => 4,
            ],
            'health-blue' => [
                'key' => 'health-blue',
                'name' => 'Mẫu 03 · Siêu Thị Sức Khỏe Xanh Dương',
                'subtitle' => 'Header xanh dương hiện đại, banner rộng, dải danh mục nổi bật, mã giảm giá & khuyến mãi',
                'layout' => 'full_banner',
                'primary' => '#0066CC',
                'secondary' => '#004B99',
                'header_text' => '#FFFFFF',
                'badge_bg' => '#E53935',
                'badge_text' => '#FFFFFF',
                'surface' => '#F3F7FC',
                'has_flash_sale' => true,
                'has_vouchers' => true,
                'has_trust_bar' => false,
                'grid_cols_desktop' => 5,
            ],
            'tech-red-sidebar' => [
                'key' => 'tech-red-sidebar',
                'name' => 'Mẫu 04 · Linh Kiện & Kỹ Thuật Đỏ',
                'subtitle' => 'Header đỏ đậm, cột trái cố định danh mục & sản phẩm khuyến mãi, cột phải lưới sản phẩm theo nhóm',
                'layout' => 'left_sidebar',
                'primary' => '#CC0000',
                'secondary' => '#990000',
                'header_text' => '#FFFFFF',
                'badge_bg' => '#CC0000',
                'badge_text' => '#FFFFFF',
                'surface' => '#F6F6F6',
                'has_flash_sale' => false,
                'has_vouchers' => false,
                'has_trust_bar' => false,
                'grid_cols_desktop' => 4,
            ],
            'laptop-crimson' => [
                'key' => 'laptop-crimson',
                'name' => 'Mẫu 05 · Siêu Thị Công Nghệ Đỏ Đen',
                'subtitle' => 'Topbar đen cam kết, menu đỏ đậm có Deal Giá Sốc, hero 3 cột, badge giảm giá tròn đỏ',
                'layout' => 'hero_3col',
                'primary' => '#D70018',
                'secondary' => '#1A1A1A',
                'header_text' => '#FFFFFF',
                'badge_bg' => '#D70018',
                'badge_text' => '#FFFFFF',
                'surface' => '#F4F4F4',
                'has_flash_sale' => true,
                'has_vouchers' => false,
                'has_trust_bar' => true,
                'grid_cols_desktop' => 5,
            ],
            'tea-nature' => [
                'key' => 'tea-nature',
                'name' => 'Mẫu 06 · Nông Sản & Trà Truyền Thống',
                'subtitle' => 'Header trắng sạch, thanh menu xanh rừng, dải 5 cam kết dịch vụ, lưới 5 cột có nút thêm giỏ',
                'layout' => 'hero_2col',
                'primary' => '#1B6B2E',
                'secondary' => '#5CA927',
                'header_text' => '#FFFFFF',
                'badge_bg' => '#F59E0B',
                'badge_text' => '#FFFFFF',
                'surface' => '#F6F9F6',
                'has_flash_sale' => false,
                'has_vouchers' => false,
                'has_trust_bar' => true,
                'grid_cols_desktop' => 5,
            ],
            'plant-fresh' => [
                'key' => 'plant-fresh',
                'name' => 'Mẫu 07 · Cây Xanh & Hoa Tươi Xanh Lá',
                'subtitle' => 'Tông xanh lá tươi mát, bán chạy dạng ngang có nút xanh + lưới danh mục 4 cột badge tròn',
                'layout' => 'hero_2col',
                'primary' => '#2E9E2E',
                'secondary' => '#227C22',
                'header_text' => '#FFFFFF',
                'badge_bg' => '#2E9E2E',
                'badge_text' => '#FFFFFF',
                'surface' => '#F4F8F4',
                'has_flash_sale' => false,
                'has_vouchers' => false,
                'has_trust_bar' => false,
                'grid_cols_desktop' => 4,
            ],
            'b2b-amber' => [
                'key' => 'b2b-amber',
                'name' => 'Mẫu 08 · Sàn Thương Mại B2B Hiện Đại',
                'subtitle' => 'Header tối sang trọng nút tìm kiếm cam, 3 ô dịch vụ nổi, hero 3 cột & khối sản phẩm B2B',
                'layout' => 'hero_3col',
                'primary' => '#FF6A00',
                'secondary' => '#1F2329',
                'header_text' => '#FFFFFF',
                'badge_bg' => '#FF6A00',
                'badge_text' => '#FFFFFF',
                'surface' => '#F4F5F7',
                'has_flash_sale' => false,
                'has_vouchers' => true,
                'has_trust_bar' => true,
                'grid_cols_desktop' => 4,
            ],
            'lazada-vibrant' => [
                'key' => 'lazada-vibrant',
                'name' => 'Mẫu 09 · Sàn Sale Đa Ngành Sôi Động',
                'subtitle' => 'Tìm kiếm nút cam, hero rực rỡ có sidebar trắng nổi, 4 nút tiện ích & Deal Chớp Nhoáng đếm ngược',
                'layout' => 'hero_2col',
                'primary' => '#F57224',
                'secondary' => '#0F156D',
                'header_text' => '#FFFFFF',
                'badge_bg' => '#F57224',
                'badge_text' => '#FFFFFF',
                'surface' => '#F5F5F5',
                'has_flash_sale' => true,
                'has_vouchers' => true,
                'has_trust_bar' => true,
                'grid_cols_desktop' => 5,
            ],
            'cellphones-red' => [
                'key' => 'cellphones-red',
                'name' => 'Mẫu 10 · Bán Lẻ Di Động & Phụ Kiện Đỏ',
                'subtitle' => 'Header đỏ bo gọn, hero 3 cột kèm 3 ưu đãi bên phải, lưới 5 cột nhãn ruy-băng giảm giá đỏ',
                'layout' => 'hero_3col',
                'primary' => '#D70018',
                'secondary' => '#B80014',
                'header_text' => '#FFFFFF',
                'badge_bg' => '#D70018',
                'badge_text' => '#FFFFFF',
                'surface' => '#F4F6F8',
                'has_flash_sale' => true,
                'has_vouchers' => false,
                'has_trust_bar' => false,
                'grid_cols_desktop' => 5,
            ],
            'chotot-gold' => [
                'key' => 'chotot-gold',
                'name' => 'Mẫu 11 · Chợ Mua Bán Nhanh Vàng Tươi',
                'subtitle' => 'Header vàng tươi đặc trưng, dải tiện ích nhanh, khám phá danh mục dạng lưới ảnh thân thiện',
                'layout' => 'full_banner',
                'primary' => '#FFBA00',
                'secondary' => '#F97316',
                'header_text' => '#18181B',
                'badge_bg' => '#F97316',
                'badge_text' => '#FFFFFF',
                'surface' => '#F4F4F4',
                'has_flash_sale' => false,
                'has_vouchers' => true,
                'has_trust_bar' => true,
                'grid_cols_desktop' => 5,
            ],
            'beauty-pink' => [
                'key' => 'beauty-pink',
                'name' => 'Mẫu 12 · Mỹ Phẩm & Làm Đẹp Hồng Dâu',
                'subtitle' => 'Thanh menu hồng dâu nữ tính, hero 3 cột + 3 banner ưu đãi ngang, danh mục con kèm lưới sản phẩm',
                'layout' => 'hero_3col',
                'primary' => '#E84C88',
                'secondary' => '#C9356E',
                'header_text' => '#FFFFFF',
                'badge_bg' => '#E84C88',
                'badge_text' => '#FFFFFF',
                'surface' => '#FDF7F9',
                'has_flash_sale' => false,
                'has_vouchers' => true,
                'has_trust_bar' => false,
                'grid_cols_desktop' => 5,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function get(?string $key): array
    {
        $all = self::all();
        if ($key !== null && isset($all[$key])) {
            return $all[$key];
        }

        return $all[self::DEFAULT_THEME];
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::all());
    }
}
