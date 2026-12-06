<?php

declare(strict_types=1);

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use Illuminate\View\View;

/**
 * Controller quản lý các trang SEO Pillar / Landing Page công khai chuẩn Google Search Central:
 * - /cong-cu: Trung tâm Hệ Sinh Thái 13 Công Cụ Văn Hóa & Chuẩn Bị Cưới Miễn Phí
 * - /dam-cuoi-online: Giới thiệu Đám Cưới Online 3D (Mayhen Wedding Metaverse)
 * - /slide-trinh-chieu-dam-cuoi: Giới thiệu Slide Trình Chiếu Tiệc Cưới 16:9 Màn LED & Xuất Video MP4
 * - /quan-ly-khach-moi-rsvp: Giới thiệu Quản Lý Khách Mời, RSVP Trực Tuyến, Sơ Đồ Bàn Tiệc & Điểm Danh QR
 */
class SeoLandingController extends Controller
{
    /**
     * Trang Pillar SEO: Hệ Sinh Thái 13 Công Cụ Văn Hóa & Chuẩn Bị Cưới Miễn Phí (/cong-cu).
     */
    public function toolsHub(): View
    {
        $brandName = PlatformSetting::getBrandName();

        $destinyTools = [
            [
                'badge' => 'Nổi bật',
                'title' => 'Gieo Quẻ Kinh Dịch',
                'desc' => 'Xin quẻ 3 đồng xu chuẩn Chu Dịch, Mai Hoa Dịch Số & Gieo Quẻ Đầu Năm kèm thư viện 64 Quẻ chi tiết.',
                'url' => route('iching.index'),
                'secondary_label' => 'Thư viện 64 Quẻ',
                'secondary_url' => route('iching.library'),
            ],
            [
                'badge' => 'Nổi bật',
                'title' => 'Lập Lá Số Tử Vi Đẩu Số',
                'desc' => 'An sao 12 cung chuẩn Nam phái, xem đại vận 10 năm, 12 Thiên Mệnh Bài 3D và Nhân Duyên Song Mệnh.',
                'url' => route('tuvi.index'),
                'secondary_label' => 'Nhân Duyên Song Mệnh',
                'secondary_url' => route('tuvi.synastry.index'),
            ],
            [
                'badge' => 'Phổ biến',
                'title' => 'Tra Cứu Thần Số Học',
                'desc' => 'Tính Con Số Chủ Đạo, Biểu Đồ Ngày Sinh, 4 Đỉnh Cao Cuộc Đời, Năm Cá Nhân và Thần Số Học Tình Duyên.',
                'url' => route('numerology.index'),
                'secondary_label' => 'Thần Số Tình Duyên',
                'secondary_url' => route('numerology.love.index'),
            ],
            [
                'badge' => '78 Lá RWS',
                'title' => 'Xem Bài Tarot Online',
                'desc' => 'Trải bài tương tác 3D với trọn bộ 78 lá Rider–Waite–Smith: Tarot Tình Yêu, Hôm Nay và Celtic Cross.',
                'url' => route('tarot.index'),
                'secondary_label' => 'Kho 78 Lá Bài',
                'secondary_url' => route('tarot.library'),
            ],
            [
                'badge' => 'AI Vision',
                'title' => 'Xem Chỉ Tay AI',
                'desc' => 'Tải ảnh lòng bàn tay sắc nét để lập bản đồ 2D/3D các đường Sinh Đạo, Trí Đạo, Tâm Đạo, Vận Mệnh và Chữ M.',
                'url' => route('palmistry.index'),
                'secondary_label' => 'Thư viện Chỉ Tay',
                'secondary_url' => route('palmistry.topic', ['slug' => 'thu-vien']),
            ],
            [
                'badge' => 'Tử Bình',
                'title' => 'Tra Cứu Bát Tự & Tứ Trụ',
                'desc' => 'Lập lá số Tứ Trụ theo giờ mặt trời thực, phân tích Nhật Chủ, Thập Thần, Dụng Thần và Ngũ Hành.',
                'url' => route('bazi.index'),
                'secondary_label' => 'Bát Tự Tình Duyên',
                'secondary_url' => route('bazi.love'),
            ],
            [
                'badge' => 'Khoa học',
                'title' => 'Trắc Nghiệm Tính Cách 16 Nhóm & Big Five',
                'desc' => 'Bài test 32/64/96 câu xác định rõ căn cứ, Big Five OCEAN 50 câu và đối chiếu Tính Cách Cặp Đôi.',
                'url' => route('personality.index'),
                'secondary_label' => 'Big Five OCEAN',
                'secondary_url' => route('personality.big_five'),
            ],
            [
                'badge' => 'UTC+7',
                'title' => 'Xem Lịch Âm & Lịch Vạn Niên',
                'desc' => 'Tra cứu Lịch Âm hôm nay, giờ Hoàng Đạo, 12 Trực, 28 Tú, 24 Tiết Khí và đổi ngày Âm Dương 1900–2100.',
                'url' => route('calendar.index'),
                'secondary_label' => 'Đổi ngày Âm Dương',
                'secondary_url' => route('calendar.converter'),
            ],
        ];

        $weddingTools = [
            [
                'badge' => 'Mùa cưới',
                'title' => 'Xem Ngày Cưới Hỏi Tốt',
                'desc' => 'Tìm ngày lành tháng tốt cho lễ dạm ngõ, lễ ăn hỏi, giờ đón dâu và so sánh trực quan nhiều ngày đẹp.',
                'url' => route('wedding.dates.index'),
                'secondary_label' => 'Xem Giờ Đón Dâu',
                'secondary_url' => route('wedding.dates.focus', ['focus' => 'gio-don-dau']),
            ],
            [
                'badge' => 'Kế hoạch',
                'title' => 'Tổ Chức Đám Cưới Online',
                'desc' => 'Checklist 12 tháng, dự toán ngân sách cưới VND, quản lý nhà cung cấp, sơ đồ bàn 2D và nghi lễ 3 miền.',
                'url' => route('wedding.planner.index'),
                'secondary_label' => 'Nghi Lễ 3 Miền',
                'secondary_url' => route('wedding.ceremonies'),
            ],
            [
                'badge' => 'Đa phương pháp',
                'title' => 'Xem Tuổi Vợ Chồng',
                'desc' => 'Đối chiếu Can Chi, Nạp Âm, Cung Phi Bát Trạch, Du Niên 8×8 và tính năm cưới tránh hạn Kim Lâu.',
                'url' => route('marriage.compatibility.index'),
                'secondary_label' => 'Bảng Tra Cao Ly',
                'secondary_url' => route('marriage.caoly.matrix'),
            ],
            [
                'badge' => '120 Tổ Hợp',
                'title' => 'Xem Cao Ly Đầu Hình',
                'desc' => 'Vòng Thiên Văn 10 Thiên Can × 12 Địa Chi với đầy đủ 120 tổ hợp và 6 Huy Chương Lục Cảnh nhân văn.',
                'url' => route('marriage.caoly.index'),
                'secondary_label' => 'Ý nghĩa Lục Cảnh',
                'secondary_url' => route('marriage.caoly.scenes'),
            ],
            [
                'badge' => 'Dòng họ',
                'title' => 'Dựng Gia Phả Online',
                'desc' => 'Vẽ cây gia phả dòng họ trực quan miễn phí, xuất ảnh sắc nét và quản lý lịch giỗ Âm lịch hàng năm.',
                'url' => route('family_tree.index'),
                'secondary_label' => 'Mở Studio Gia Phả',
                'secondary_url' => route('family_tree.studio'),
            ],
        ];

        $faqs = [
            [
                'q' => 'Các công cụ văn hóa và chuẩn bị cưới trên '.$brandName.' có miễn phí không?',
                'a' => 'Toàn bộ 13 công cụ đều cho phép tra cứu, lập lá số, xem ngày lành và sử dụng chức năng cốt lõi hoàn toàn miễn phí. Khi đăng nhập tài khoản '.$brandName.', bạn có thể lưu hồ sơ lâu dài và mở rộng lượt phân tích chuyên sâu theo gói.',
            ],
            [
                'q' => 'Kết quả Xem Ngày Cưới, Lịch Âm hay Tử Vi có chính xác theo lịch Việt Nam không?',
                'a' => 'Tất cả phép tính Lịch Âm, 24 Tiết Khí, Thiên Can Địa Chi, 64 Quẻ Kinh Dịch và 120 tổ hợp Cao Ly đều được tính trực tiếp bằng thuật toán thiên văn chuẩn múi giờ Việt Nam (UTC+7), hoàn toàn minh bạch và nhất quán.',
            ],
            [
                'q' => 'Dữ liệu cá nhân ngày giờ sinh khi tra cứu có được bảo mật không?',
                'a' => 'Các hồ sơ cá nhân của bạn mặc định ở chế độ riêng tư (không lập chỉ mục Google) và tuân thủ Luật Bảo vệ Dữ liệu Cá nhân 91/2025/QH15. Bạn có thể thu hồi link chia sẻ hoặc xóa hồ sơ bất cứ lúc nào.',
            ],
        ];

        return view('client.pages.seo.tools-hub', compact('brandName', 'destinyTools', 'weddingTools', 'faqs'));
    }

    /**
     * Trang SEO Landing Page: Đám Cưới Online 3D — Mayhen Wedding Metaverse (/dam-cuoi-online).
     */
    public function metaverseLanding(): View
    {
        $brandName = PlatformSetting::getBrandName();

        $venues = [
            [
                'tag' => 'Phong cách Hoàng Gia',
                'name' => 'Cung Điện Rạp Đỏ Hoàng Gia',
                'desc' => 'Sảnh đại tiệc ánh vàng champagne và rèm lụa đỏ thẫm, sân khấu LED trung tâm cỡ lớn cùng bàn tiệc tròn cổ điển.',
                'image' => '/assets/virtual-venues/royal-crimson-marquee/v1/media/hero-couple.webp',
            ],
            [
                'tag' => 'Phong cách Ngoài Trời',
                'name' => 'Khu Vườn Hoa Nắng Mai',
                'desc' => 'Không gian sân vườn rợp hoa tươi, ánh sáng dịu nhẹ Quiet Luxury cho tiệc cưới thân mật và lãng mạn.',
                'image' => '/assets/client/images/home/hero-wedding-card.webp',
            ],
            [
                'tag' => 'Phong cách Biển Đảo',
                'name' => 'Hoàng Hôn Bên Bờ Biển',
                'desc' => 'Cổng hoa hướng biển thơ mộng cùng sóng chiều êm dịu, hoàn hảo cho lễ thề nguyện kết nối bạn bè năm châu.',
                'image' => '/storage/images/client/banners/banner-home.webp',
            ],
        ];

        $features = [
            ['title' => 'Sảnh Tiệc 3D Chạy Ngay Trên Trình Duyệt', 'desc' => 'Khách mời ở nước ngoài hay tỉnh xa chỉ cần mở link trên điện thoại hoặc máy tính, chọn Avatar 3D và bước vào sảnh cưới không cần cài ứng dụng.'],
            ['title' => 'Livestream Từ Camera Điện Thoại Lên Màn LED', 'desc' => 'Phát trực tiếp khoảnh khắc làm lễ ngoài đời thực lên màn hình LED sân khấu 3D để người thân phương xa chứng kiến trọn vẹn.'],
            ['title' => 'Đồng Bộ Danh Sách Khách & Bàn Tiệc 3D', 'desc' => 'Khách mời tự tìm đúng bàn tiệc đã xếp sẵn, vẫy tay, thả tim, gửi pháo hoa chúc mừng và trò chuyện ngay tại bàn tiệc.'],
            ['title' => 'DJ Deck Nhạc Cưới & Kịch Bản Nghi Lễ', 'desc' => 'Tự động phát nhạc nền đám cưới êm ái, đồng bộ dòng thời gian nghi lễ đón khách, cắt bánh, nâng ly và gửi thông báo toàn sảnh.'],
            ['title' => 'Hộp Quà Mừng & Sổ Kỷ Niệm Lưu Trữ Vĩnh Viễn', 'desc' => 'Sau khi sảnh tiệc 3D khép lại, toàn bộ lời chúc và dấu ấn tham dự được gom gọn vào trang Lưu Trữ Kỷ Niệm riêng của cặp đôi.'],
            ['title' => 'Kiểm Soát Quyền Riêng Tư Với Mã Mời', 'desc' => 'Chủ tiệc toàn quyền cấp mã mời riêng, đặt thời gian mở cửa 72 giờ quanh ngày cưới và điều phối khách tham dự an toàn.'],
        ];

        $faqs = [
            [
                'q' => 'Khách mời có cần cài đặt phần mềm để vào Đám Cưới Online 3D không?',
                'a' => 'Không cần cài bất kỳ ứng dụng nào. Khách chỉ cần nhấn vào đường dẫn thiệp hoặc mã mời từ Zalo, trình duyệt trên iPhone, Android và máy tính sẽ tự mở sảnh tiệc 3D mượt mà.',
            ],
            [
                'q' => 'Gói dịch vụ nào của '.$brandName.' bao gồm tính năng Đám Cưới Online 3D?',
                'a' => 'Không gian Đám Cưới Online 3D (Wedding Metaverse) là đặc quyền nằm trong Gói Pro VIP của '.$brandName.', đồng bộ trực tiếp với thiệp cưới, sơ đồ bàn tiệc và danh sách khách mời của bạn.',
            ],
            [
                'q' => 'Khách lớn tuổi có dễ dàng theo dõi lễ cưới trực tuyến không?',
                'a' => 'Có. Giao diện sảnh chào mừng có chế độ xem sân khấu LED trực tiếp chỉ với 1 chạm, chữ to rõ ràng và tự động điều chỉnh chất lượng hình ảnh theo tốc độ mạng.',
            ],
        ];

        return view('client.pages.seo.metaverse-landing', compact('brandName', 'venues', 'features', 'faqs'));
    }

    /**
     * Trang SEO Landing Page: Slide Trình Chiếu Đám Cưới 16:9 Màn LED & Xuất Video MP4 (/slide-trinh-chieu-dam-cuoi).
     */
    public function slideshowLanding(): View
    {
        $brandName = PlatformSetting::getBrandName();

        $highlights = [
            ['title' => 'Tỉ Lệ Chuẩn 16:9 Cho Màn Hình LED Sảnh Tiệc', 'desc' => 'Bố cục điện ảnh sắc nét Full-HD 16:9, hiển thị trọn vẹn tên cô dâu chú rể, ngày cưới và album ảnh không bị cắt viền đen trên màn chiếu lớn.'],
            ['title' => 'Biên Tập Trực Quan Kiểu Canva Với Dòng Thời Gian', 'desc' => 'Kéo thả thứ tự ảnh, chỉnh thời lượng từng trang, chèn lời chúc kỷ niệm, hiệu ứng chuyển cảnh mượt mà và xem trước ngay trên màn hình.'],
            ['title' => 'Tự Động Đồng Bộ Ảnh Từ Thiệp Cưới Online', 'desc' => 'Không cần tải ảnh lại từ đầu — toàn bộ album cưới và thông tin ngày giờ từ thiệp cưới '.$brandName.' được đưa thẳng vào Slide chỉ với 1 chạm.'],
            ['title' => 'Xuất File Video MP4 Sẵn Sàng Chép USB', 'desc' => 'Xuất thành tệp video MP4 mượt mà ngay trên trình duyệt để bàn giao cho kỹ thuật âm thanh ánh sáng nhà hàng phát dự phòng không cần mạng Wi-Fi.'],
            ['title' => 'Kho 20+ Giai Điệu Cưới Lãng Mạn Bản Quyền', 'desc' => 'Tích hợp sẵn nhạc piano, violin và acoustic nhẹ nhàng phong cách Quiet Luxury hoặc cho phép tải lên bản nhạc kỷ niệm riêng của hai bạn.'],
            ['title' => 'Trình Chiếu Trực Tiếp Toàn Màn Hình & Kiosk QR', 'desc' => 'Mở chế độ chiếu trực tiếp tại sảnh kèm mã QR để khách mời vừa xem ảnh cưới vừa quét mã gửi lời chúc và ảnh chụp tại tiệc.'],
        ];

        $faqs = [
            [
                'q' => 'Làm sao để đưa Slide Trình Chiếu lên màn hình LED ở nhà hàng tiệc cưới?',
                'a' => 'Bạn có 2 cách cực kỳ thuận tiện: mở trực tiếp đường dẫn trình chiếu toàn màn hình 16:9 trên máy tính của nhà hàng, hoặc bấm Xuất Video MP4 để chép vào USB phòng trường hợp hội trường không có Internet.',
            ],
            [
                'q' => 'Tôi có cần phần mềm dựng phim phức tạp để làm slide ảnh cưới không?',
                'a' => 'Hoàn toàn không. Trình biên tập Slide của '.$brandName.' hoạt động ngay trên trình duyệt web, tự động dàn trang ảnh cưới từ thiệp của bạn chỉ trong vài phút.',
            ],
            [
                'q' => 'Slide trình chiếu có đồng bộ ảnh khách chụp tại đám cưới (Photo Drop) không?',
                'a' => 'Có. Kết hợp cùng màn hình Live Wall & Photo Drop, lời chúc và ảnh chụp từ khách mời tại bàn tiệc có thể được duyệt trước rồi hiển thị trang trọng ngay trong buổi lễ.',
            ],
        ];

        return view('client.pages.seo.slideshow-landing', compact('brandName', 'highlights', 'faqs'));
    }

    /**
     * Trang SEO Landing Page: Quản Lý Khách Mời, RSVP, Sơ Đồ Bàn Tiệc & Điểm Danh QR (/quan-ly-khach-moi-rsvp).
     */
    public function rsvpSeatingLanding(): View
    {
        $brandName = PlatformSetting::getBrandName();

        $pillars = [
            [
                'step' => '01',
                'title' => 'Quản Lý Khách Mời & Nhập Excel 500+ Khách',
                'desc' => 'Phân nhóm rõ ràng (Họ nội, Họ ngoại, Bạn cô dâu, Bạn chú rể, Đồng nghiệp), lọc trùng tự động và nhập hàng loạt từ tệp mẫu Excel/CSV trong 1 phút.',
            ],
            [
                'step' => '02',
                'title' => 'Link Thiệp Cá Nhân Hóa & Gửi Zalo 1 Chạm',
                'desc' => 'Mỗi vị khách có một đường dẫn riêng hiển thị chuẩn xác danh xưng (VD: "Kính mời Anh Minh & Gia đình"), theo dõi trạng thái đã gửi hay chưa gửi.',
            ],
            [
                'step' => '03',
                'title' => 'Xác Nhận Tham Dự RSVP Hộ Gia Đình & Khẩu Phần',
                'desc' => 'Khách báo tham dự, số người đi cùng, yêu cầu món chay/dị ứng và xe đưa đón. Thống kê sĩ số thời gian thực giúp nhà hàng đặt bàn chuẩn xác không thừa thiếu.',
            ],
            [
                'step' => '04',
                'title' => 'Sơ Đồ Bàn Tiệc 2D & Điểm Danh QR 1 Giây',
                'desc' => 'Kéo thả khách vào từng mâm tiệc, cảnh báo quá sức chứa, hỗ trợ khách tự tra cứu bàn ngồi (Table Finder) và lễ tân quét mã QR check-in ngay cả khi yếu sóng.',
            ],
        ];

        $faqs = [
            [
                'q' => 'Phụ huynh hai bên nhà trai, nhà gái có tự thêm danh sách khách mời được không?',
                'a' => 'Có. Tính năng Cổng Gia Đình Đồng Chủ Trì cho phép bạn cấp liên kết bảo mật mã PIN riêng cho nhà trai và nhà gái để bố mẹ tự cập nhật khách mời mà không sợ chỉnh nhầm giao diện thiệp.',
            ],
            [
                'q' => 'Nếu khách thay đổi số người đi kèm sát ngày cưới thì hệ thống xử lý ra sao?',
                'a' => 'Hệ thống tự động ghi nhận lịch sử thay đổi RSVP, cập nhật tổng sĩ số theo thời gian thực và cảnh báo nếu bàn tiệc vượt quá số ghế quy định để bạn kịp sắp xếp bàn dự phòng.',
            ],
            [
                'q' => 'Tại sảnh tiệc mạng Wi-Fi yếu thì lễ tân có quét QR điểm danh được không?',
                'a' => 'Có. '.$brandName.' hỗ trợ Gói Dự Phòng Ngoại Tuyến (Emergency Offline Pack) và chế độ điểm danh ngoại tuyến giúp lễ tân tra cứu tên khách, số bàn và đồng bộ lại ngay khi có mạng.',
            ],
        ];

        return view('client.pages.seo.rsvp-seating-landing', compact('brandName', 'pillars', 'faqs'));
    }
}
