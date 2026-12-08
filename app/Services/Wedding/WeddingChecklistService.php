<?php

declare(strict_types=1);

namespace App\Services\Wedding;

use Carbon\Carbon;
use InvalidArgumentException;

/**
 * Smart Wedding Checklist Service (Mây Hẹn – The Wedding Journey).
 *
 * - Bộ 36+ đầu việc thực chiến chuẩn văn hóa cưới hỏi Việt Nam (Bắc / Trung / Nam) chia 6 giai đoạn rõ ràng.
 * - Tự động co giãn hạn chót theo khoảng thời gian còn lại đến ngày cưới (không tạo hạn chót ở quá khứ khi mới khởi tạo).
 * - Kiểm tra chu trình phụ thuộc (Dependency Cycle Detection bằng DFS) để ngăn deadlock công việc.
 */
class WeddingChecklistService
{
    /** @var array<string, string> */
    public const PHASES = [
        '1. Nền móng & Dạm ngõ (6–12 tháng)' => 'Thống nhất hai gia đình, xem ngày âm/dương, ngân sách tổng & lễ dạm ngõ',
        '2. Nhà hàng, Váy cưới & Pre-wedding (4–6 tháng)' => 'Khóa sảnh tiệc, ekip quay chụp phóng sự, album cưới & váy vest',
        '3. Sính lễ 3 miền, Nhẫn cưới & Pháp lý (2–3 tháng)' => 'Nhẫn cưới, vàng lễ, đăng ký kết hôn & chuẩn bị tráp/mâm quả theo vùng miền',
        '4. Thiệp cưới & Khách mời RSVP (1–2 tháng)' => 'Tạo thiệp cưới online Mây Hẹn, in thiệp giấy cho bậc trưởng thượng & thu RSVP',
        '5. Chốt bàn 3D, Kịch bản & Tổng duyệt (2 tuần cuối)' => 'Lễ ăn hỏi, xếp bàn 3D, phân công đầu mối, lì xì bê tráp & túi đồ khẩn cấp',
        '6. Ngày cưới 3 buổi & Hậu hôn lễ' => 'Lễ Vu Quy, Rước dâu, Tiệc cưới, đối soát sổ tiền mừng, trả đồ & lễ lại mặt',
    ];

    /**
     * Sinh danh sách công việc mẫu thực chiến có co giãn thời gian theo ngày cưới, vùng miền và phong cách.
     *
     * @return list<array<string, mixed>>
     */
    public function generateStarterTasks(?string $weddingDateIso, string $region = 'bac', string $style = 'nha_hang'): array
    {
        $today = Carbon::now('Asia/Ho_Chi_Minh')->startOfDay();
        $weddingDate = $weddingDateIso
            ? Carbon::parse($weddingDateIso, 'Asia/Ho_Chi_Minh')->startOfDay()
            : $today->copy()->addMonths(6);

        $daysRemaining = max(10, (int) $today->diffInDays($weddingDate, false));
        $scaleRatio = min(1.0, $daysRemaining / 240.0);

        $p1 = '1. Nền móng & Dạm ngõ (6–12 tháng)';
        $p2 = '2. Nhà hàng, Váy cưới & Pre-wedding (4–6 tháng)';
        $p3 = '3. Sính lễ 3 miền, Nhẫn cưới & Pháp lý (2–3 tháng)';
        $p4 = '4. Thiệp cưới & Khách mời RSVP (1–2 tháng)';
        $p5 = '5. Chốt bàn 3D, Kịch bản & Tổng duyệt (2 tuần cuối)';
        $p6 = '6. Ngày cưới 3 buổi & Hậu hôn lễ';

        $baseTasks = [
            // Giai đoạn 1
            ['code' => 'T01', 'phase' => $p1, 'title' => 'Họp mặt hai bên gia đình thống nhất quy mô & hình thức tổ chức', 'offset_days' => 240, 'priority' => 'high', 'assignee' => 'Cặp đôi & Hai họ', 'depends_on' => null, 'notes' => 'Thống nhất tổ chức riêng hay gộp tiệc, số buổi lễ tại tư gia.'],
            ['code' => 'T02', 'phase' => $p1, 'title' => 'Xem ngày lành tháng tốt (Dạm ngõ, Ăn hỏi, Ngày cưới & Giờ rước dâu)', 'offset_days' => 225, 'priority' => 'high', 'assignee' => 'Hai gia đình', 'depends_on' => 'T01', 'notes' => 'Đối chiếu Lịch Âm & giờ Hoàng Đạo ban ngày trên công cụ Xem Ngày Cưới Mây Hẹn.'],
            ['code' => 'T03', 'phase' => $p1, 'title' => 'Lập bảng ngân sách tổng & phân định rõ khoản chi Nhà trai – Nhà gái – Cặp đôi', 'offset_days' => 210, 'priority' => 'high', 'assignee' => 'Cô dâu & Chú rể', 'depends_on' => 'T01', 'notes' => 'Dành tối thiểu 5–8% ngân sách cho quỹ dự phòng phát sinh.'],
            ['code' => 'T04', 'phase' => $p1, 'title' => 'Chuẩn bị lễ vật & tổ chức Lễ Dạm Ngõ ấm cúng tại nhà gái', 'offset_days' => 195, 'priority' => 'medium', 'assignee' => 'Nhà trai', 'depends_on' => 'T02', 'notes' => 'Trầu cau, trà rượu, bánh trái tươi và lời thưa chuyện chính thức của đại diện nhà trai.'],
            ['code' => 'T05', 'phase' => $p1, 'title' => 'Lên danh sách khách mời sơ bộ từng bên để ước lượng số bàn tiệc', 'offset_days' => 180, 'priority' => 'high', 'assignee' => 'Hai gia đình', 'depends_on' => 'T03', 'notes' => 'Tách rõ khách bố mẹ, họ hàng, bạn bè, đồng nghiệp để chọn sảnh vừa sức chứa.'],

            // Giai đoạn 2
            ['code' => 'T06', 'phase' => $p2, 'title' => $style === 'toi_gian' ? 'Khảo sát & đặt không gian tiệc thân mật / nhà hàng ấm cúng' : 'Khảo sát 3–4 trung tâm tiệc cưới, thương lượng ưu đãi & đặt cọc giữ sảnh', 'offset_days' => 160, 'priority' => 'high', 'assignee' => 'Cô dâu & Chú rể', 'depends_on' => 'T05', 'notes' => 'Kiểm tra kỹ phí phục vụ đồ uống, màn LED, âm thanh ánh sáng và chính sách bàn dự phòng.'],
            ['code' => 'T07', 'phase' => $p2, 'title' => 'Chốt studio chụp ảnh Pre-wedding, lịch chụp & concept trang phục', 'offset_days' => 140, 'priority' => 'medium', 'assignee' => 'Cô dâu & Chú rể', 'depends_on' => 'T06', 'notes' => 'Chụp sớm để kịp chọn ảnh phóng cổng 60×90, album bàn gallery và ảnh cho Thiệp Cưới Online.'],
            ['code' => 'T08', 'phase' => $p2, 'title' => 'Đặt ekip quay phim – chụp ảnh phóng sự/truyền thống cho lễ ăn hỏi & ngày cưới', 'offset_days' => 130, 'priority' => 'high', 'assignee' => 'Cô dâu & Chú rể', 'depends_on' => 'T02', 'notes' => 'Ekip đẹp thường kín lịch mùa cưới cuối tuần trước 4–6 tháng.'],
            ['code' => 'T09', 'phase' => $p2, 'title' => 'Đặt chuyên gia trang điểm (MUA) cô dâu & mẹ hai bên cho cả lễ sáng và tiệc tối', 'offset_days' => 120, 'priority' => 'high', 'assignee' => 'Cô dâu', 'depends_on' => 'T02', 'notes' => 'Nên hẹn buổi makeup thử để chọn layout hợp gương mặt và ánh sáng tiệc.'],
            ['code' => 'T10', 'phase' => $p2, 'title' => 'Chọn thuê hoặc may đo váy cưới chính, váy chào bàn, vest chú rể & áo dài hai họ', 'offset_days' => 105, 'priority' => 'medium', 'assignee' => 'Cô dâu & Chú rể', 'depends_on' => 'T06', 'notes' => 'Lưu ý váy chào bàn nên nhẹ nhàng, dễ di chuyển giữa các dãy bàn tiệc.'],
            ['code' => 'T11', 'phase' => $p2, 'title' => 'Khám sức khỏe tiền hôn nhân & chăm sóc da/dáng trước ngày cưới', 'offset_days' => 100, 'priority' => 'low', 'assignee' => 'Cô dâu & Chú rể', 'depends_on' => null, 'notes' => 'Chủ động sức khỏe và tinh thần thoải mái nhất cho hai vợ chồng.'],

            // Giai đoạn 3
            ['code' => 'T12', 'phase' => $p3, 'title' => 'Chọn mua nhẫn cưới & chuẩn bị trang sức/vàng cưới trao lễ gia tiên', 'offset_days' => 85, 'priority' => 'high', 'assignee' => 'Chú rể & Nhà trai', 'depends_on' => 'T03', 'notes' => 'Đặt khắc tên hoặc ngày cưới bên trong lòng nhẫn trước 3–4 tuần.'],
            ['code' => 'T13', 'phase' => $p3, 'title' => 'Nộp hồ sơ Đăng ký kết hôn trên Cổng Dịch vụ công Quốc gia & ký tại UBND', 'offset_days' => 75, 'priority' => 'high', 'assignee' => 'Cô dâu & Chú rể', 'depends_on' => null, 'notes' => 'Mang bản chính CCCD và giấy xác nhận tình trạng hôn nhân nếu khác địa phương.'],
            ['code' => 'T14', 'phase' => $p3, 'title' => $this->getRegionalCeremonyTaskTitle($region), 'offset_days' => 68, 'priority' => 'high', 'assignee' => 'Hai gia đình', 'depends_on' => 'T04', 'notes' => $this->getRegionalCeremonyNote($region)],
            ['code' => 'T15', 'phase' => $p3, 'title' => 'Đặt trang trí lễ gia tiên, cổng hoa, phông rạp & bàn ghế tư gia hai bên', 'offset_days' => 62, 'priority' => 'medium', 'assignee' => 'Cô dâu & Chú rể', 'depends_on' => 'T14', 'notes' => 'Đồng bộ tông màu trang trí gia tiên với màu áo dài ăn hỏi/vu quy.'],
            ['code' => 'T16', 'phase' => $p3, 'title' => 'Sửa sang phòng tân hôn, mua chăn ga gối nệm mới & nội thất thiết yếu', 'offset_days' => 58, 'priority' => 'medium', 'assignee' => 'Chú rể & Nhà trai', 'depends_on' => null, 'notes' => 'Chuẩn bị không gian riêng ấm cúng trước ngày rước dâu ít nhất 2 tuần.'],
            ['code' => 'T17', 'phase' => $p3, 'title' => 'Mời đội bê tráp nam – nữ & chốt trang phục áo dài bê tráp đồng bộ', 'offset_days' => 52, 'priority' => 'medium', 'assignee' => 'Cô dâu & Chú rể', 'depends_on' => 'T14', 'notes' => 'Lấy chiều cao/cân nặng đội bê tráp để thuê đúng size áo dài.'],
            ['code' => 'T18', 'phase' => $p3, 'title' => 'Đặt xe hoa rước dâu & xe 16–29 chỗ đưa đón đoàn họ hàng hai bên', 'offset_days' => 48, 'priority' => 'medium', 'assignee' => 'Chú rể', 'depends_on' => 'T02', 'notes' => 'Xác nhận lộ trình, chỗ đỗ xe và giờ tập trung xuất phát.'],

            // Giai đoạn 4
            ['code' => 'T19', 'phase' => $p4, 'title' => 'Tạo Thiệp Cưới Online trên Mây Hẹn, cài nhạc nền, bản đồ chỉ đường & mã QR mừng cưới', 'offset_days' => 42, 'priority' => 'high', 'assignee' => 'Cô dâu & Chú rể', 'depends_on' => 'T07', 'notes' => 'Kết nối Thiệp cưới vào Hồ sơ Kế hoạch này để đồng bộ tự động danh sách RSVP & Sảnh 3D.'],
            ['code' => 'T20', 'phase' => $p4, 'title' => 'In thiệp giấy cho khách lớn tuổi của bố mẹ & viết tay trang trọng', 'offset_days' => 36, 'priority' => 'medium', 'assignee' => 'Hai gia đình', 'depends_on' => 'T05', 'notes' => 'In dư khoảng 5–10% phôi thiệp phòng trường hợp viết sai tên hoặc bổ sung khách.'],
            ['code' => 'T21', 'phase' => $p4, 'title' => 'Gửi thiệp mời (trực tiếp + link thiệp cá nhân hóa qua Zalo) & theo dõi xác nhận RSVP', 'offset_days' => 28, 'priority' => 'high', 'assignee' => 'Cặp đôi & Hai họ', 'depends_on' => 'T19', 'notes' => 'Ghi nhận kèm số người đi cùng và nhu cầu ăn chay / ghế trẻ em.'],
            ['code' => 'T22', 'phase' => $p4, 'title' => 'Thử món tại nhà hàng, chốt thực đơn chính thức & gói đồ uống cho tiệc cưới', 'offset_days' => 24, 'priority' => 'high', 'assignee' => 'Cặp đôi & Phụ huynh', 'depends_on' => 'T06', 'notes' => 'Cân đối món khai vị – món chính – lẩu/cơm – tráng miệng hài hòa khẩu vị đa số khách.'],
            ['code' => 'T23', 'phase' => $p4, 'title' => 'Biên tập Slide trình chiếu màn LED 16:9, chọn nhạc bước lên lễ đường & nhạc khai tiệc', 'offset_days' => 20, 'priority' => 'medium', 'assignee' => 'Cô dâu & Chú rể', 'depends_on' => 'T07', 'notes' => 'Dùng công cụ Slide Trình Chiếu Đám Cưới Mây Hẹn để xuất video nét gửi kỹ thuật sảnh.'],

            // Giai đoạn 5
            ['code' => 'T24', 'phase' => $p5, 'title' => 'Tổ chức Lễ Ăn Hỏi / Đính Hôn & chia quà lại quả chu đáo cho nhà trai, họ hàng', 'offset_days' => 15, 'priority' => 'high', 'assignee' => 'Hai gia đình', 'depends_on' => 'T14', 'notes' => 'Nhớ chuẩn bị sẵn phong bì lì xì trao duyên cho đội bê tráp hai bên.'],
            ['code' => 'T25', 'phase' => $p5, 'title' => 'Chốt số bàn chính thức (+10% bàn dự phòng) & chạy "Mây Tự Xếp Bàn" trên Sảnh Tiệc 3D', 'offset_days' => 12, 'priority' => 'high', 'assignee' => 'Cô dâu & Chú rể', 'depends_on' => 'T21', 'notes' => 'Kiểm tra góc nhìn 3D từ sân khấu tới bàn VIP hai họ và xuất sơ đồ A4 gửi nhà hàng.'],
            ['code' => 'T26', 'phase' => $p5, 'title' => 'Phân công 7 đầu mối ngày cưới (Giữ nhẫn, Thùng tiền mừng, Giữ giờ, Đón khách, Lì xì, Thanh toán)', 'offset_days' => 10, 'priority' => 'high', 'assignee' => 'Cô dâu & Chú rể', 'depends_on' => 'T25', 'notes' => 'Điền tên + SĐT vào tab Kịch bản rồi gửi Link Điều Phối Ngày Cưới cho cả ekip qua Zalo.'],
            ['code' => 'T27', 'phase' => $p5, 'title' => 'Duyệt kịch bản MC chi tiết, bài phát biểu đại diện hai họ & kiểm tra xung đột giờ giấc', 'offset_days' => 7, 'priority' => 'high', 'assignee' => 'Cặp đôi & MC', 'depends_on' => 'T26', 'notes' => 'Đảm bảo có tối thiểu 20–30 phút đệm di chuyển giữa nhà gái – nhà trai – nhà hàng.'],
            ['code' => 'T28', 'phase' => $p5, 'title' => 'Thử lại váy cưới, vest, giày cưới lần cuối & nhận trang phục về bảo quản phẳng phiu', 'offset_days' => 4, 'priority' => 'high', 'assignee' => 'Cô dâu & Chú rể', 'depends_on' => 'T10', 'notes' => 'Đi thử giày cưới quanh nhà 15–20 phút để mềm da, tránh đau chân ngày lễ.'],
            ['code' => 'T29', 'phase' => $p5, 'title' => 'Gói sẵn Túi đồ khẩn cấp cô dâu & các phong bì lì xì (tài xế, bê tráp, lễ tân, mở cửa)', 'offset_days' => 2, 'priority' => 'high', 'assignee' => 'Phù dâu & Cô dâu', 'depends_on' => 'T26', 'notes' => 'Túi khẩn cấp: kim chỉ, băng cá nhân, giày bệt thay thế, khăn giấy thấm dầu, sạc dự phòng, kẹo ngọt, ống hút.'],
            ['code' => 'T30', 'phase' => $p5, 'title' => 'Gọi xác nhận lần cuối với toàn bộ Nhà cung cấp (MUA, Quay chụp, Xe hoa, Hoa tươi, Sảnh tiệc)', 'offset_days' => 1, 'priority' => 'high', 'assignee' => 'Chú rể & Người điều phối', 'depends_on' => 'T27', 'notes' => 'Chốt giờ có mặt chính xác và gửi định vị Google Maps từng điểm đón.'],

            // Giai đoạn 6
            ['code' => 'T31', 'phase' => $p6, 'title' => 'Ngày trọng đại: Thực hiện Lễ Vu Quy, Rước Dâu, Lễ Tân Hôn & Tiệc Cưới viên mãn', 'offset_days' => 0, 'priority' => 'high', 'assignee' => 'Đại gia đình & Ekip', 'depends_on' => 'T30', 'notes' => 'Ăn sáng nhẹ trước giờ làm lễ và tận hưởng trọn vẹn từng khoảnh khắc hạnh phúc!'],
            ['code' => 'T32', 'phase' => $p6, 'title' => 'Nghiệm thu số bàn thực tế, tất toán hợp đồng nhà hàng & các nhà cung cấp', 'offset_days' => -1, 'priority' => 'high', 'assignee' => 'Người phụ trách tài chính & Chú rể', 'depends_on' => 'T31', 'notes' => 'Cập nhật cột Đã thanh toán trong tab Ngân sách để chốt sổ chi phí.'],
            ['code' => 'T33', 'phase' => $p6, 'title' => 'Hoàn trả váy cưới, vest, áo dài bê tráp & phụ kiện thuê đúng hạn hợp đồng', 'offset_days' => -2, 'priority' => 'medium', 'assignee' => 'Cô dâu & Chú rể', 'depends_on' => 'T31', 'notes' => 'Kiểm tra kỹ biên bản nhận lại tiền cọc thế chân trang phục.'],
            ['code' => 'T34', 'phase' => $p6, 'title' => 'Lễ Lại Mặt (Nhị Hỷ) — Hai vợ chồng mang lễ vật về thăm và cảm tạ bố mẹ vợ', 'offset_days' => -3, 'priority' => 'medium', 'assignee' => 'Cô dâu & Chú rể', 'depends_on' => 'T31', 'notes' => 'Nét đẹp hiếu nghĩa truyền thống sau ngày cưới 1–3 ngày.'],
            ['code' => 'T35', 'phase' => $p6, 'title' => 'Tổng kết Sổ Tiền Mừng & Vàng Cưới, đối soát Thu – Chi và gửi lời cảm ơn khách mời', 'offset_days' => -5, 'priority' => 'medium', 'assignee' => 'Cô dâu & Chú rể', 'depends_on' => 'T32', 'notes' => 'Lưu rõ vào Sổ Tiền Mừng riêng tư trên Mây Hẹn để nhớ đáp lễ chu đáo sau này.'],
        ];

        if ($style === 'ngoai_troi') {
            $baseTasks[] = [
                'code' => 'T36',
                'phase' => $p4,
                'title' => 'Chốt phương án dự phòng thời tiết tiệc ngoài trời (nhà bạt trong suốt, dù che, quạt/sưởi, sảnh backup)',
                'offset_days' => 32,
                'priority' => 'high',
                'assignee' => 'Cặp đôi & Điều phối sảnh',
                'depends_on' => 'T06',
                'notes' => 'Thỏa thuận rõ thời điểm kích hoạt phương án mưa trước giờ đón khách 6–12 tiếng.',
            ];
        }

        $result = [];
        foreach ($baseTasks as $idx => $task) {
            $offset = (int) $task['offset_days'];
            if ($offset <= 0) {
                $dueDate = $weddingDate->copy()->addDays(abs($offset));
            } else {
                $scaledOffset = (int) round($offset * $scaleRatio);
                $dueDate = $weddingDate->copy()->subDays(max(1, $scaledOffset));
                if ($dueDate->lt($today)) {
                    $dueDate = $today->copy()->addDays(min(max(1, $daysRemaining - 1), max(1, (int) ceil(($idx + 1) / 3))));
                }
            }

            $result[] = [
                'code' => $task['code'],
                'phase' => $task['phase'],
                'title' => $task['title'],
                'due_date' => $dueDate->toDateString(),
                'priority' => $task['priority'],
                'status' => 'todo',
                'assignee' => $task['assignee'],
                'depends_on_code' => $task['depends_on'],
                'notes' => $task['notes'] ?? null,
                'sort_order' => ($idx + 1) * 10,
            ];
        }

        return $result;
    }

    /**
     * Kiểm tra vòng lặp phụ thuộc (Dependency Cycle Detection bằng DFS).
     *
     * @param  array<int|string, int|string|null>  $dependencyMap  [taskId => parentTaskId|null]
     * @return list<int|string>
     */
    public function detectDependencyCycle(array $dependencyMap): array
    {
        $state = [];

        foreach (array_keys($dependencyMap) as $node) {
            if (($state[$node] ?? 0) !== 0) {
                continue;
            }

            $path = [];
            $curr = $node;
            while ($curr !== null && array_key_exists($curr, $dependencyMap)) {
                if (($state[$curr] ?? 0) === 1) {
                    $cycleStart = array_search($curr, $path, true);
                    $cycle = $cycleStart !== false ? array_slice($path, (int) $cycleStart) : [$curr];
                    $cycle[] = $curr;

                    return $cycle;
                }
                if (($state[$curr] ?? 0) === 2) {
                    break;
                }

                $state[$curr] = 1;
                $path[] = $curr;
                $curr = $dependencyMap[$curr];
            }

            foreach ($path as $visitedNode) {
                $state[$visitedNode] = 2;
            }
        }

        return [];
    }

    /**
     * Xác thực trước khi gắn phụ thuộc cho một công việc.
     *
     * @param  array<int|string, int|string|null>  $existingDependencies
     */
    public function assertValidDependency(int|string $taskId, int|string|null $dependsOnId, array $existingDependencies): void
    {
        if ($dependsOnId === null || $dependsOnId === '') {
            return;
        }
        if ((string) $taskId === (string) $dependsOnId) {
            throw new InvalidArgumentException('Một công việc không thể tự phụ thuộc vào chính nó.');
        }

        $existingDependencies[$taskId] = $dependsOnId;
        $cycle = $this->detectDependencyCycle($existingDependencies);
        if ($cycle !== []) {
            throw new InvalidArgumentException('Phát hiện vòng lặp phụ thuộc công việc ('.implode(' → ', $cycle).'). Vui lòng chọn công việc tiền đề khác.');
        }
    }

    protected function getRegionalCeremonyTaskTitle(string $region): string
    {
        return match ($region) {
            'trung' => 'Đặt mâm lễ ăn hỏi Miền Trung (trầu cau, bánh phu thê Huế, cặp nến tơ hồng, trà rượu)',
            'nam' => 'Đặt mâm quả cưới Miền Nam (số chẵn 6 hoặc 8 mâm, cặp đèn cầy Long Phụng lễ lên đèn, heo quay)',
            default => 'Đặt tráp ăn hỏi Miền Bắc (số lẻ 5, 7 hoặc 9 tráp sơn son thếp vàng & phong bì Lễ Đen nạp tài)',
        };
    }

    protected function getRegionalCeremonyNote(string $region): string
    {
        return match ($region) {
            'trung' => 'Miền Trung coi trọng sự trang nhã, lễ nghĩa gia phong và cặp nến hồng thắp trên bàn thờ tổ tiên.',
            'nam' => 'Miền Nam chuộng mâm quả số chẵn (6 hoặc 8 = Tài Lộc/Phát), trầu cau 105 quả và nghi thức Lên Đèn thiêng liêng.',
            default => 'Miền Bắc dùng số tráp lẻ (5, 7, 9), lễ vật bên trong từng tráp xếp số chẵn (100 bánh cốm, 100 bánh phu thê) và có phong bì Lễ Đen.',
        };
    }
}
