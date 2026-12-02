<?php

declare(strict_types=1);

namespace App\Services\Palmistry;

use App\Models\PalmistrySource;

class PalmistrySeoContentService
{
    /**
     * Curated interactive demo data for Free & Guest users (0 AI calls, explicitly labeled "Bản mẫu minh họa").
     *
     * @return array<string, mixed>
     */
    public function getDemoReportPayload(): array
    {
        $sources = PalmistrySource::query()
            ->where('review_status', 'APPROVED')
            ->orderBy('source_key')
            ->get()
            ->map(static fn (PalmistrySource $s): array => [
                'source_key' => $s->source_key,
                'title' => $s->title,
                'author' => $s->author,
                'edition' => $s->edition,
                'reference' => $s->reference,
                'license' => $s->license,
                'limitations' => $s->limitations,
            ])
            ->values()
            ->all();

        $lines = [
            [
                'feature_id' => 'F001',
                'feature_type' => 'LIFE_LINE',
                'label' => 'Đường Sinh Đạo',
                'short_note' => 'Đường Sinh Đạo — độ cong rõ, ôm gọn vùng gốc ngón cái.',
                'color' => '#1E4D3B',
                'symbol' => 'S',
                'section_key' => 'LIFE_LINE',
                'visibility' => 'CLEAR',
                'verification_status' => 'ACCEPTED',
                'dashed' => false,
                'points' => [
                    ['x' => 0.34, 'y' => 0.44],
                    ['x' => 0.42, 'y' => 0.52],
                    ['x' => 0.47, 'y' => 0.63],
                    ['x' => 0.46, 'y' => 0.74],
                    ['x' => 0.42, 'y' => 0.82],
                ],
            ],
            [
                'feature_id' => 'F002',
                'feature_type' => 'HEAD_LINE',
                'label' => 'Đường Trí Đạo',
                'short_note' => 'Đường Trí Đạo — kéo dài ngang lòng bàn tay, uốn nhẹ về cuối.',
                'color' => '#2E5A78',
                'symbol' => 'T',
                'section_key' => 'HEAD_LINE',
                'visibility' => 'CLEAR',
                'verification_status' => 'ACCEPTED',
                'dashed' => false,
                'points' => [
                    ['x' => 0.34, 'y' => 0.44],
                    ['x' => 0.46, 'y' => 0.47],
                    ['x' => 0.58, 'y' => 0.51],
                    ['x' => 0.69, 'y' => 0.56],
                ],
            ],
            [
                'feature_id' => 'F003',
                'feature_type' => 'HEART_LINE',
                'label' => 'Đường Tâm Đạo',
                'short_note' => 'Đường Tâm Đạo — quan sát rõ từ cạnh ngoài hướng về gốc ngón trỏ.',
                'color' => '#85182A',
                'symbol' => 'C',
                'section_key' => 'HEART_LINE',
                'visibility' => 'CLEAR',
                'verification_status' => 'ACCEPTED',
                'dashed' => false,
                'points' => [
                    ['x' => 0.72, 'y' => 0.41],
                    ['x' => 0.62, 'y' => 0.40],
                    ['x' => 0.51, 'y' => 0.38],
                    ['x' => 0.40, 'y' => 0.35],
                ],
            ],
            [
                'feature_id' => 'F004',
                'feature_type' => 'FATE_LINE',
                'label' => 'Đường Vận Mệnh',
                'short_note' => 'Đường Vận Mệnh — trục dọc chạy rõ ở nửa giữa lòng bàn tay.',
                'color' => '#B68934',
                'symbol' => 'V',
                'section_key' => 'FATE_LINE',
                'visibility' => 'PARTIAL',
                'verification_status' => 'ACCEPTED',
                'dashed' => true,
                'points' => [
                    ['x' => 0.53, 'y' => 0.77],
                    ['x' => 0.54, 'y' => 0.64],
                    ['x' => 0.55, 'y' => 0.50],
                    ['x' => 0.54, 'y' => 0.39],
                ],
            ],
        ];

        $projected3d = [];
        foreach ($lines as $line) {
            $uvs = [];
            foreach ($line['points'] as $pt) {
                $uvs[] = [
                    'u' => round(max(0.05, min(0.95, ($pt['x'] - 0.22) / 0.56)), 4),
                    'v' => round(max(0.05, min(0.95, ($pt['y'] - 0.26) / 0.60)), 4),
                ];
            }
            $projected3d[] = [
                'feature_id' => $line['feature_id'],
                'feature_type' => $line['feature_type'],
                'label' => $line['label'],
                'color' => $line['color'],
                'section_key' => $line['section_key'],
                'uv_points' => $uvs,
            ];
        }

        return [
            'is_demo' => true,
            'uuid' => 'demo-mau-ban-tay',
            'created_at' => 'Bản mẫu minh họa',
            'handedness' => 'RIGHT',
            'overlay' => [
                'coordinate_system' => 'normalized_top_left_0_1',
                'image_width' => 800,
                'image_height' => 1000,
                'handedness' => 'RIGHT',
                'palm_bbox' => [0.22, 0.26, 0.56, 0.60],
                'lines' => $lines,
            ],
            'mesh_config' => [
                'renderer' => 'mayhen_parametric_hand_3d_v1',
                'disclaimer_vi' => 'Mô hình 3D minh họa từ dữ liệu bản mẫu, không phải bản quét 3D bàn tay thật.',
                'handedness' => 'RIGHT',
                'is_mappable' => true,
                'palm_width_scale' => 1.0,
                'palm_height_scale' => 1.0,
                'default_material' => 'ivory',
                'projected_lines' => $projected3d,
            ],
            'display' => [
                'fixed_facts' => [
                    'Ảnh mẫu là bàn tay phải với bốn đường chính hiện rõ ràng và cân đối.',
                    'Đường Sinh Đạo: hiện rõ nét, vòng cung uốn cong mềm ôm gọn vùng gốc ngón cái.',
                    'Đường Trí Đạo: hiện rõ nét, chạy ngang trung tâm và uốn nhẹ về cuối.',
                    'Đường Tâm Đạo: hiện rõ nét, cong mềm hướng về phía gốc ngón trỏ.',
                    'Đường Vận Mệnh: hiện rõ một phần theo trục dọc ở giữa lòng bàn tay.',
                    'Đường Hôn Nhân: chưa nhìn thấy rõ do góc chụp thẳng chính diện.',
                ],
                'sources' => $sources,
                'report' => [
                    'summary' => 'Đây là bản mẫu minh họa giúp bạn hình dung cách Mây Hẹn trình bày một hồ sơ xem chỉ tay chi tiết, dễ đọc bằng tiếng Việt tự nhiên. Trên bàn tay mẫu, cả ba đường chính là Sinh Đạo, Trí Đạo và Tâm Đạo đều hiện rõ, kết hợp với trục dọc Vận Mệnh ở mức vừa phải — gợi nên hình ảnh một người sống có nhịp điệu ổn định, suy nghĩ thực tế nhưng vẫn giữ được sự tinh tế và ấm áp trong tình cảm.',
                    'sections' => [
                        [
                            'section_key' => 'OVERVIEW',
                            'title_vi' => 'Tổng Quan Bàn Tay',
                            'status' => 'SUPPORTED',
                            'feature_ids' => ['F001', 'F002', 'F003', 'F004'],
                            'rule_ids' => [],
                            'observation' => 'Trên bàn tay mẫu, ba đường chính là Sinh Đạo, Trí Đạo và Tâm Đạo đều hiện rõ nét, đi kèm một đoạn trục dọc của Đường Vận Mệnh ở vùng trung tâm lòng bàn tay.',
                            'interpretation' => [
                                'Tổng thể các đường nét phân bố thoáng và rõ ràng, không bị rối nếp chồng chéo. Trong nghệ thuật xem chỉ tay truyền thống, bố cục bàn tay gọn gàng như vậy thường gợi lên cảm giác về một người biết sắp xếp cuộc sống có trật tự và dễ tìm lại sự bình tĩnh khi đối mặt với áp lực.',
                                'Sự hài hòa giữa độ cong mềm của Sinh Đạo, nét chạy đều của Trí Đạo và đường vòng ấm áp của Tâm Đạo cho thấy đây là kiểu người không quá cực đoan theo một thái cực: vừa cần sự vững chắc thực tế, vừa coi trọng giá trị tinh thần và sự gắn bó bền lâu.',
                            ],
                            'limitations' => [
                                'Đây là dữ liệu mẫu để bạn xem trước cách trình bày, không đại diện cho bàn tay thực tế của bạn.',
                            ],
                        ],
                        [
                            'section_key' => 'LIFE_LINE',
                            'title_vi' => 'Đường Sinh Đạo',
                            'status' => 'SUPPORTED',
                            'feature_ids' => ['F001'],
                            'rule_ids' => ['RULE_LIFE_LONG_CURVED'],
                            'observation' => 'Đường Sinh Đạo khởi đầu từ mép tay giữa ngón cái và ngón trỏ, uốn cong đều ôm trọn vùng gốc ngón cái hướng xuống cổ tay.',
                            'interpretation' => [
                                'Theo cả truyền thống phương Tây lẫn cổ thư Á Đông, vòng cung rộng và liền mạch của Đường Sinh Đạo thường tượng trưng cho nhịp sống dẻo dai, sức bền tốt và khả năng thích nghi ổn định trước những thay đổi về môi trường hay công việc.',
                                'Kiểu đường nét này thường gắn với người biết giữ lửa cho những thói quen lành mạnh: khi đã có lịch sinh hoạt và mục tiêu rõ ràng, bạn sẽ đi đường dài rất chắc chắn thay vì chỉ hào hứng nhất thời.',
                            ],
                            'limitations' => [
                                'Độ dài Đường Sinh Đạo chỉ mang ý nghĩa biểu tượng về nhịp sống, tuyệt đối không dùng để đoán tuổi thọ hay sức khỏe y khoa.',
                            ],
                        ],
                        [
                            'section_key' => 'HEAD_LINE',
                            'title_vi' => 'Đường Trí Đạo',
                            'status' => 'SUPPORTED',
                            'feature_ids' => ['F002'],
                            'rule_ids' => ['RULE_HEAD_CURVED'],
                            'observation' => 'Đường Trí Đạo chạy ngang vùng giữa lòng bàn tay và hơi uốn cong mềm ở phần đuôi.',
                            'interpretation' => [
                                'Nét chạy ban đầu vững vàng rồi uốn mềm về cuối thường gợi ý sự kết hợp khá đẹp giữa tư duy thực tế và trí tưởng tượng linh hoạt. Bạn có thể vừa nhìn thẳng vào vấn đề, sắp xếp công việc mạch lạc, vừa cảm nhận được sắc thái tinh tế của con người và thẩm mỹ.',
                                'Khi đứng trước một quyết định lớn, điểm mạnh của bạn là không vội vàng cảm tính nhưng cũng không quá cứng nhắc — hãy tin vào sự cân bằng giữa dữ kiện cụ thể và trực giác đã được trải nghiệm rèn giũa.',
                            ],
                            'limitations' => [
                                'Đường Trí Đạo không dùng để đánh giá chỉ số thông minh (IQ) hay năng lực học thuật.',
                            ],
                        ],
                        [
                            'section_key' => 'HEART_LINE',
                            'title_vi' => 'Đường Tâm Đạo',
                            'status' => 'SUPPORTED',
                            'feature_ids' => ['F003'],
                            'rule_ids' => ['RULE_HEART_CURVED'],
                            'observation' => 'Đường Tâm Đạo xuất phát từ cạnh ngoài dưới ngón út và cong mềm hướng dần lên vùng gốc ngón trỏ.',
                            'interpretation' => [
                                'Trong sách chỉ tay cổ điển, Đường Tâm Đạo uốn cong hướng lên trên thường gắn với phong cách tình cảm chân thành, ấm áp và trân trọng sự đồng hành lâu dài. Bạn thường quan tâm đến người thân qua những điều nhỏ bé nhưng bền bỉ.',
                                'Trong tình yêu và hôn nhân, việc chia sẻ thẳng thắn kỳ vọng của bản thân sẽ giúp người thương dễ hiểu bạn hơn thay vì phải tự đoán.',
                            ],
                            'limitations' => [
                                'Không thể xác định lòng chung thủy hay tương lai hôn nhân từ một đường chỉ tay.',
                            ],
                        ],
                        [
                            'section_key' => 'FATE_LINE',
                            'title_vi' => 'Đường Vận Mệnh',
                            'status' => 'PARTIAL',
                            'feature_ids' => ['F004'],
                            'rule_ids' => ['RULE_FATE_VISIBLE'],
                            'observation' => 'Đường Vận Mệnh hiện rõ một đoạn theo trục dọc ở phần giữa lòng bàn tay.',
                            'interpretation' => [
                                'Sự xuất hiện của trục dọc ở trung tâm thường gợi mở chủ đề về tinh thần trách nhiệm với công việc và mong muốn xây dựng một hướng đi vững vàng trong trung và dài hạn.',
                                'Bạn thường làm việc hiệu quả nhất khi nhìn thấy rõ ý nghĩa của điều mình đang theo đuổi và có lộ trình cụ thể theo từng chặng.',
                            ],
                            'limitations' => [
                                'Nhiều bàn tay tự nhiên không có đường này rõ; việc hiện rõ hay mờ hoàn toàn không quyết định giàu nghèo.',
                            ],
                        ],
                    ],
                    'reflection_topics' => [
                        'Thói quen nào giúp bạn giữ năng lượng bền bỉ mỗi tuần?',
                        'Bạn thường ưu tiên sự rõ ràng lý trí hay sự đồng điệu cảm xúc khi trò chuyện với người thương?',
                        'Mục tiêu cá nhân nào bạn muốn dành tâm sức rõ ràng hơn trong năm nay?',
                    ],
                ],
            ],
        ];
    }

    /**
     * Curated SEO guide pages for all public topic cluster routes.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getTopicPages(): array
    {
        return [
            'huong-dan' => [
                'slug' => 'huong-dan',
                'title' => 'Hướng Dẫn Chụp Ảnh Xem Chỉ Tay Chuẩn & Cách Đọc Báo Cáo AI | Mây Hẹn',
                'meta_description' => 'Hướng dẫn chi tiết cách chụp ảnh lòng bàn tay đủ sáng, sắc nét, không bị mờ và cách đọc bản đồ chỉ tay 2D cùng bài luận chi tiết tại Mây Hẹn.',
                'kicker' => 'Cẩm Nang Thực Hành · Chuẩn Hình Ảnh Đầu Vào',
                'h1' => 'Hướng Dẫn Chụp Ảnh Xem Chỉ Tay Chuẩn & Cách Đọc Báo Cáo',
                'reading_time' => '5 phút đọc',
                'diagram_focus' => 'ALL',
                'intro' => 'Chất lượng ảnh đầu vào quyết định tới hơn 80% độ chính xác khi nhận diện các đường nếp gấp trên lòng bàn tay. Chỉ cần 30 giây chuẩn bị ánh sáng và góc máy đúng cách, bạn sẽ nhận được bản đồ 2D bám sát nếp tay thật và bài luận giải chi tiết, dễ hiểu.',
                'quick_facts' => [
                    ['label' => 'Độ phân giải tối thiểu', 'value' => 'Cạnh ngắn ≥ 720 px'],
                    ['label' => 'Khoảng cách máy ảnh', 'value' => '20 – 30 cm thẳng góc'],
                    ['label' => 'Định dạng hỗ trợ', 'value' => 'JPEG · PNG · WebP tĩnh (≤ 10 MB)'],
                    ['label' => 'Quyền riêng tư', 'value' => 'Tự động xóa 100% EXIF & GPS'],
                ],
                'key_takeaways' => [
                    'Mở lòng bàn tay hướng thẳng ống kính, các ngón duỗi tự nhiên — không khum tay khiến các nếp gấp chập vào nhau.',
                    'Ưu tiên ánh sáng tán đều gần cửa sổ ban ngày hoặc đèn phòng trắng ấm; tắt đèn flash trực tiếp để không làm cháy sáng vùng giữa lòng bàn tay.',
                    'Chụp duy nhất 1 bàn tay mỗi khung hình trên nền trơn tương phản nhẹ; không áp bộ lọc làm mịn da hay chỉnh HDR quá tay.',
                    'Mọi ảnh không đạt độ nét hoặc không phải bàn tay sẽ được hệ thống từ chối sớm và hoàn lại lượt giữ chỗ, tuyệt đối không bịa đặt kết quả.',
                ],
                'sections' => [
                    [
                        'heading' => '1. Cách đặt tay và căn bố cục để đường chỉ hiện rõ nhất',
                        'paragraphs' => [
                            'Đặt lòng bàn tay song song hoàn toàn với mặt phẳng camera điện thoại, giữ khoảng cách khoảng 20–30 cm để trọn vẹn từ phần cổ tay đến đầu 5 ngón tay đều lọt gọn bên trong khung hình. Tránh chụp nghiêng chéo góc quá 15 độ vì phép chiếu phối cảnh sẽ làm biến dạng chiều dài tương đối của đường Sinh đạo và đường Trí đạo.',
                            'Giữ các ngón tay mở nhẹ tự nhiên thay vì khép chặt hay gồng căng. Khi bàn tay hơi thả lỏng, các nếp gấp gập tự nhiên (thenar, proximal và distal transverse creases) sẽ tạo thành rãnh đổ bóng nhẹ giúp cả thuật toán CV lẫn AI Vision bám sát quỹ đạo thực tế.',
                        ],
                    ],
                    [
                        'heading' => '2. Bí quyết ánh sáng chuẩn phòng chụp ngay tại nhà',
                        'paragraphs' => [
                            'Ánh sáng lý tưởng nhất là ánh sáng tự nhiên xiên nhẹ từ cửa sổ (góc khoảng 35–45 độ so với mặt bàn tay). Độ xiên nhẹ này tạo độ tương phản tự nhiên bên trong rãnh nếp da mà không gây lóa trắng bề mặt.',
                            'Tuyệt đối tránh hai tình huống phổ biến khiến ảnh bị từ chối: (1) chụp trong phòng quá tối làm nhiễu hạt ISO che mất đường mảnh, và (2) bật đèn flash trực diện ở khoảng cách gần khiến trung tâm lòng bàn tay bị cháy sáng mất chi tiết.',
                        ],
                    ],
                    [
                        'heading' => '3. Quy trình kiểm định 5 bước tự động trên Mây Hẹn',
                        'paragraphs' => [
                            'Ngay khi bạn bấm phân tích, ảnh đi qua 5 lớp xử lý minh bạch: (1) xác thực định dạng nhị phân và mã hóa lại ảnh sạch để xóa toàn bộ metadata EXIF/GPS; (2) kiểm định độ nét Laplacian, Tenengrad và độ tương phản trên vùng lòng bàn tay trung tâm; (3) AI Vision chuyên biệt xác thực bàn tay thật và trích xuất tọa độ đường chỉ; (4) thuật toán CV bám rãnh nếp da khóa dữ liệu Canonical Data; và (5) mô hình biên soạn báo cáo kết hợp 15 lớp kiểm duyệt nội dung an toàn.',
                            'Nhờ cơ chế khóa dấu vân tay ảnh, nếu sau này bạn mở lại hoặc gửi trùng chính xác bức ảnh cũ đã hoàn thành, hệ thống sẽ trả về ngay bản báo cáo bất biến mà không gọi lại AI và không trừ thêm lượt sử dụng.',
                        ],
                    ],
                    [
                        'heading' => '4. Cách đọc bản đồ chỉ tay và bài luận giải chi tiết',
                        'paragraphs' => [
                            'Trên trang kết quả chi tiết, bạn có thể phóng to bản đồ 2D, bấm vào từng đường để xem mô tả nhanh hoặc bấm nút Ẩn/Hiện nét vẽ để đối chiếu trực tiếp với đường nếp trên ảnh thật của mình.',
                            'Mỗi chương trong bài luận đều trình bày rõ ràng từ đặc điểm nhìn thấy trên tay, ý nghĩa theo truyền thống Đông – Tây cho tới gợi ý thiết thực dễ áp dụng vào đời sống hằng ngày.',
                        ],
                    ],
                ],
                'myths_vs_truth' => [
                    'myth' => 'Chụp ảnh càng gần, cắt sát chỉ lấy phần giữa lòng bàn tay càng dễ đọc hơn.',
                    'truth' => 'Cắt mất cổ tay hoặc gốc ngón khiến hệ thống không xác định được tỷ lệ bàn tay và hướng tay trái/phải. Luôn chụp trọn lòng bàn tay và cả 5 ngón.',
                ],
                'faqs' => [
                    ['q' => 'Nên chụp tay trái hay tay phải khi xem chỉ tay online?', 'a' => 'Bạn có thể chụp tay thuận (thể hiện quá trình rèn luyện và hiện tại) hoặc tay không thuận (nền tảng ban đầu). Hệ thống hỗ trợ cả hai bàn tay và ghi rõ phía tay quan sát được.'],
                    ['q' => 'Ảnh bị mờ và bị từ chối thì có mất lượt không?', 'a' => 'Không. Ảnh không đạt chuẩn ở bước kiểm tra định dạng, độ nét/ánh sáng hoặc xác thực bàn tay sẽ tự động hoàn lại lượt giữ chỗ theo chính sách gói.'],
                ],
            ],
            'thu-vien' => [
                'slug' => 'thu-vien',
                'title' => 'Thư Viện Kiến Thức Xem Chỉ Tay — Giải Phẫu, Đông Tây & Source Registry | Mây Hẹn',
                'meta_description' => 'Thư viện kiến thức xem chỉ tay có trích nguồn học thuật rõ ràng: 4 đường chính, 7 vùng gò bàn tay, chỉ tay chữ M, chữ X, đường hôn nhân và giới hạn khoa học.',
                'kicker' => 'Bách Khoa Thuật Xem Chỉ Tay · Có Kiểm Duyệt Nguồn',
                'h1' => 'Thư Viện Kiến Thức Xem Chỉ Tay Đông – Tây',
                'reading_time' => '7 phút đọc',
                'diagram_focus' => 'ALL',
                'intro' => 'Thuật xem chỉ tay tồn tại hàng nghìn năm trong cả văn hóa Á Đông (Thủ Tướng Học) lẫn truyền thống phương Tây (Chirognomy & Chiromancy). Thư viện của Mây Hẹn hệ thống hóa các khái niệm nền tảng một cách trung thực, tách bạch hoàn toàn giữa giải phẫu sinh học và biểu tượng văn hóa.',
                'quick_facts' => [
                    ['label' => '3 nếp gấp giải phẫu chính', 'value' => 'Sinh đạo · Trí đạo · Tâm đạo'],
                    ['label' => 'Hệ Tam Tài Văn Á Đông', 'value' => 'Thiên · Nhân · Địa Văn'],
                    ['label' => 'Nguồn kiểm duyệt', 'value' => '6 thư tịch & tài liệu mở'],
                    ['label' => 'Nguyên tắc cốt lõi', 'value' => 'Biểu tượng văn hóa, không mê tín'],
                ],
                'key_takeaways' => [
                    'Mọi bàn tay người bình thường đều có 3 nếp gấp gập chính hình thành từ giai đoạn phôi thai do cử động tự nhiên của khớp bàn tay.',
                    'Á Đông gọi 3 đường chính là Tam Tài Văn (Thiên Văn = Tâm đạo, Nhân Văn = Trí đạo, Địa Văn = Sinh đạo), còn phương Tây phân chia thành Chiromancy (đường chỉ) và Chirognomy (hình dáng bàn tay & gò).',
                    'Các đường phụ như Vận mệnh (Ngọc Trụ Văn), Thái dương hay Thủy tinh không bắt buộc xuất hiện ở mọi người.',
                    'Mây Hẹn tuyệt đối không trộn lẫn trường phái thành chân lý khoa học và không dự đoán tuổi thọ, bệnh lý hay tan vỡ hôn nhân.',
                ],
                'sections' => [
                    [
                        'heading' => '1. Góc nhìn giải phẫu: Các đường chỉ tay hình thành từ đâu?',
                        'paragraphs' => [
                            'Theo các nghiên cứu giải phẫu học (tiêu biểu như tài liệu mở PMC9590507 trên PubMed Central), các nếp gấp chính trên lòng bàn tay (palmar flexion creases) hình thành từ khoảng tuần thai thứ 12–16. Chúng là điểm neo giúp lớp da lòng bàn tay gập mở linh hoạt khi cầm nắm mà không bị đùn dày gây cản trở vận động.',
                            'Ba nếp gấp cốt lõi gồm: nếp gấp gốc ngón cái (Thenar crease — tương ứng đường Sinh đạo), nếp gấp ngang gần (Proximal transverse crease — tương ứng đường Trí đạo) và nếp gấp ngang xa (Distal transverse crease — tương ứng đường Tâm đạo). Hiểu rõ bản chất giải phẫu giúp chúng ta đọc chỉ tay với tâm thế tỉnh táo và cởi mở.',
                        ],
                    ],
                    [
                        'heading' => '2. So sánh nhanh trường phái Á Đông và Phương Tây cổ điển',
                        'paragraphs' => [
                            'Trong các cổ thư Á Đông như Khâm Định Cổ Kim Đồ Thư Tập Thành (Quyển 640) hay Thần Tướng Toàn Biên – Ma Y Tướng Pháp, lòng bàn tay được đọc theo cấu trúc Tam Tài (Thiên – Nhân – Địa) kết hợp Bát Quái Chưởng (8 cung Càn, Khảm, Cấn, Chấn, Tốn, Ly, Khôn, Đoài) nhằm chiêm nghiệm khí chất, sự cân bằng âm dương và nhịp vận hành của đời sống.',
                            'Trong khi đó, trường phái phương Tây thế kỷ 19–20 (Cheiro 1897/1916, William G. Benham 1901) lại phân tích theo 7 gò mang tên các thiên thể (Kim Tinh, Mộc Tinh, Thổ Tinh, Thái Dương, Thủy Tinh, Hỏa Tinh, Thái Âm) cùng 4 hình thái bàn tay (Lửa, Đất, Khí, Nước) để diễn đạt phong cách tư duy và sắc thái cảm xúc.',
                        ],
                    ],
                    [
                        'heading' => '3. Hệ thống 7 vùng gò bàn tay thường được tham chiếu',
                        'paragraphs' => [
                            'Gò Kim Tinh (ôm quanh gốc ngón cái bên trong đường Sinh đạo) thường tượng trưng cho sự ấm áp và nguồn năng lượng sống. Gò Mộc Tinh (dưới ngón trỏ) gắn với chí tiến thủ; Gò Thổ Tinh (dưới ngón giữa) gắn với tinh thần trách nhiệm; Gò Thái Dương (dưới ngón áp út) gắn với thẩm mỹ và sự ghi nhận; Gò Thủy Tinh (dưới ngón út) gắn với giao tiếp và óc tổ chức; Gò Thái Âm (cạnh dưới đối diện ngón cái) gắn với trí tưởng tượng.',
                            'Trên một bức ảnh 2D thông thường, độ nổi vật lý của từng gò không thể đo bằng milimet như khi cầm tay trực tiếp. Do đó Mây Hẹn luôn diễn giải vùng gò ở mức tương đối và nêu rõ giới hạn góc chụp.',
                        ],
                    ],
                    [
                        'heading' => '4. Cách sử dụng thư viện chỉ tay một cách lành mạnh & hữu ích',
                        'paragraphs' => [
                            'Giá trị đẹp nhất của nghệ thuật xem chỉ tay hiện đại không nằm ở việc "đoán trước số phận" mà ở việc biến những biểu tượng cổ điển thành tấm gương soi chiếu thói quen sống, cách ra quyết định và cách giao tiếp trong tình yêu, gia đình.',
                            'Mỗi bài viết chuyên sâu dưới đây đi sâu vào từng đường chỉ và dấu hiệu phổ biến nhất để bạn dễ dàng tra cứu và đối chiếu với bản đồ bàn tay của chính mình.',
                        ],
                    ],
                ],
                'myths_vs_truth' => [
                    'myth' => 'Đường chỉ tay cố định suốt đời và quyết định sẵn mọi biến cố tương lai.',
                    'truth' => 'Nếp gấp phụ thay đổi theo thói quen lao động, độ ẩm da và tuổi tác; thuật chỉ tay là di sản văn hóa chiêm nghiệm, không quyết định tương lai của bạn.',
                ],
                'faqs' => [
                    ['q' => 'Mây Hẹn lấy kiến thức xem chỉ tay từ những nguồn nào?', 'a' => 'Toàn bộ quy tắc đều đối chiếu từ 6 nguồn công khai đã kiểm duyệt trong Source Registry: Cheiro (1897, 1916), Benham (1901), Khâm Định Cổ Kim Đồ Thư Tập Thành Q.640, Thần Tướng Toàn Biên/Ma Y Tướng Pháp và tài liệu giải phẫu PMC9590507.'],
                    ['q' => 'Có cần phân biệt "nam tả nữ hữu" khi xem chỉ tay không?', 'a' => 'Quan niệm nam tả nữ hữu xuất phát từ truyền thống Á Đông cổ; trường phái hiện đại thường ưu tiên so sánh tay thuận (hiện tại, nỗ lực) và tay không thuận (nền tảng bẩm sinh).'],
                ],
            ],
            'duong-sinh-dao' => [
                'slug' => 'duong-sinh-dao',
                'title' => 'Đường Sinh Đạo Là Gì? Vị Trí, Độ Cong & Sự Thật Về Tuổi Thọ | Mây Hẹn',
                'meta_description' => 'Giải mã toàn diện đường sinh đạo (Địa Văn / Thenar crease): vị trí quanh gốc ngón cái, phân biệt cung rộng – cung hẹp – đoạn chuyển nhịp và lý do không dùng đoán tuổi thọ.',
                'kicker' => 'Đường Chỉ Chính Thứ 1 · Địa Văn (Thenar Crease)',
                'h1' => 'Đường Sinh Đạo — Vị Trí, Hình Thái & Cách Quan Sát Đúng',
                'reading_time' => '6 phút đọc',
                'diagram_focus' => 'LIFE_LINE',
                'intro' => 'Đường Sinh Đạo (cổ thư Á Đông gọi là Địa Văn, giải phẫu học gọi là Thenar crease) là đường nếp gấp nổi bật nhất uốn cong ôm lấy vùng gốc ngón cái (gò Kim Tinh) hướng xuống cổ tay. Đây cũng là đường dễ bị hiểu lầm nhiều nhất khi người mới tưởng nhầm chiều dài đường phản ánh tuổi thọ.',
                'quick_facts' => [
                    ['label' => 'Thuật ngữ Á Đông', 'value' => 'Địa Văn (地紋)'],
                    ['label' => 'Giải phẫu học', 'value' => 'Thenar flexion crease'],
                    ['label' => 'Chủ đề biểu tượng', 'value' => 'Nhịp sống · Sức bền · Sự thích nghi'],
                    ['label' => 'Giới hạn bắt buộc', 'value' => 'Tuyệt đối không đo tuổi thọ hay bệnh lý'],
                ],
                'key_takeaways' => [
                    'Đường Sinh đạo khởi đầu từ rìa lòng bàn tay giữa ngón cái và ngón trỏ, uốn cong bao quanh gò Kim Tinh về phía cổ tay.',
                    'Độ rộng vòng cung (ôm rộng hay ôm hẹp vào gò Kim Tinh) thường được quan tâm nhiều hơn chiều dài đơn thuần.',
                    'Đường Sinh đạo ngắn hay có đoạn chuyển nhịp KHÔNG có nghĩa là đoản mệnh hay tai nạn — trong sách cổ điển đó chỉ là biểu tượng của sự thay đổi môi trường sống hoặc phong cách sinh hoạt.',
                    'Mối liên kết tại điểm khởi đầu giữa Sinh đạo và Trí đạo (chạm nhau hay tách nhẹ) là chi tiết quan trọng khi đọc tổng thể bàn tay.',
                ],
                'sections' => [
                    [
                        'heading' => '1. Cách nhận biết chính xác đường Sinh Đạo trên lòng bàn tay',
                        'paragraphs' => [
                            'Hãy mở nhẹ lòng bàn tay và hơi gập ngón cái vào trong: rãnh gấp sâu nhất uốn vòng cung quanh phần thịt dày ở gốc ngón cái chính là đường Sinh Đạo. Đường này thường xuất phát từ mép tay giữa gốc ngón cái và ngón trỏ, đôi khi hòa chung một đoạn ngắn với điểm đầu của đường Trí Đạo trước khi rẽ xuống hướng cổ tay.',
                            'Khi phân tích bằng AI tại Mây Hẹn, hệ thống đo tỷ lệ vòng cung, độ liên tục trên ảnh chuẩn hóa và kiểm tra điểm giao với đường Trí Đạo để tránh nhầm lẫn với các nếp da nhỏ nằm song song bên trong gò Kim Tinh.',
                        ],
                    ],
                    [
                        'heading' => '2. Các hình thái thường gặp theo trường phái Đông – Tây',
                        'paragraphs' => [
                            'Vòng cung rộng, uốn cong sâu vào giữa lòng bàn tay: Cả Cheiro (1916) và cổ thư Á Đông đều gắn hình thái này với nhịp sống giàu sức bền, tâm thế cởi mở, thích trải nghiệm và khả năng hồi phục năng lượng tốt trước thay đổi.',
                            'Vòng cung ôm gọn sát gốc ngón cái: Thường được diễn giải theo hướng sống kín đáo, cẩn trọng trong việc giữ gìn năng lượng cá nhân, đề cao sự an toàn và không gian riêng tư.',
                            'Đoạn chuyển nhịp hoặc đường chạy song song (đường hỗ trợ): Trong văn hóa truyền thống, đoạn ngắt nhẹ kèm nét nối kế tiếp thường biểu trưng cho bước ngoặt đổi chỗ ở, thay đổi nhịp công việc hoặc tái thiết lập thói quen sống ở một giai đoạn mới.',
                        ],
                    ],
                    [
                        'heading' => '3. Điểm giao giữa đường Sinh Đạo và đường Trí Đạo nói lên điều gì?',
                        'paragraphs' => [
                            'Nếu hai đường hòa chung một đoạn ngắn ở điểm khởi đầu rồi mới tách ra, truyền thống xem chỉ tay thường liên hệ với sự chín chắn, biết cân nhắc trước khi hành động và coi trọng nền tảng gia đình.',
                            'Nếu hai đường khởi đầu tách biệt nhẹ ngay từ mép tay, hình ảnh biểu tượng thường nghiêng về tính độc lập sớm, tinh thần chủ động thử nghiệm và thích tự quyết định hướng đi riêng.',
                        ],
                    ],
                    [
                        'heading' => '4. Phá bỏ lầm tưởng: Đường Sinh Đạo ngắn KHÔNG dự đoán tuổi thọ',
                        'paragraphs' => [
                            'Ngay từ năm 1901, William G. Benham và nhiều nhà nghiên cứu văn hóa hiện đại đã nhấn mạnh việc dùng độ dài đường Sinh Đạo để đoán số năm sống là sai lầm nguy hiểm. Tuổi thọ và sức khỏe phụ thuộc vào di truyền, chế độ dinh dưỡng, vận động, môi trường sống và chăm sóc y tế định kỳ.',
                            'Hãy xem chương Đường Sinh Đạo trong báo cáo Mây Hẹn như một lời nhắc dịu dàng để rà soát giấc ngủ, lịch sinh hoạt và mức độ cân bằng năng lượng hiện tại của chính bạn.',
                        ],
                    ],
                ],
                'myths_vs_truth' => [
                    'myth' => 'Đường Sinh Đạo ngắn hoặc bị đứt đoạn nghĩa là tuổi thọ ngắn hay gặp biến cố sức khỏe nặng.',
                    'truth' => 'Độ dài hay đoạn ngắt nếp gấp da hoàn toàn không liên quan đến tuổi thọ hay y khoa; trong biểu tượng truyền thống nó chỉ gợi nhắc về nhịp nghỉ ngơi và các bước ngoặt thói quen sống.',
                ],
                'faqs' => [
                    ['q' => 'Có đường chạy song song bên trong đường Sinh Đạo là gì?', 'a' => 'Trong truyền thống phương Tây cổ điển, nét phụ chạy song song sát phía trong đường Sinh Đạo đôi khi được gọi là đường hỗ trợ (Sister line), tượng trưng cho sự bền bỉ hoặc nguồn động viên từ gia đình, người thân.'],
                    ['q' => 'Tại sao phần đuôi đường Sinh Đạo gần cổ tay hay bị mờ trên ảnh?', 'a' => 'Vùng gần cổ tay có độ cong tự nhiên và thường nhận ít ánh sáng hơn khi chụp. Nếu đoạn đuôi mờ, hệ thống sẽ đánh dấu mức PARTIAL thay vì tự vẽ kéo dài.'],
                ],
            ],
            'duong-tri-dao' => [
                'slug' => 'duong-tri-dao',
                'title' => 'Đường Trí Đạo Là Gì? Phân Biệt Thẳng, Cong & Phong Cách Tư Duy | Mây Hẹn',
                'meta_description' => 'Tìm hiểu đường trí đạo (Nhân Văn / Proximal transverse crease): cách phân biệt đường trí đạo thẳng thực tế và cong sáng tạo, nhánh rẽ và giới hạn không đo IQ.',
                'kicker' => 'Đường Chỉ Chính Thứ 2 · Nhân Văn (Proximal Transverse)',
                'h1' => 'Đường Trí Đạo — Cấu Trúc, Độ Cong & Góc Nhìn Tư Duy',
                'reading_time' => '6 phút đọc',
                'diagram_focus' => 'HEAD_LINE',
                'intro' => 'Đường Trí Đạo (Nhân Văn / Proximal transverse crease) chạy vắt ngang qua trung tâm lòng bàn tay, nằm giữa đường Tâm Đạo ở phía trên và đường Sinh Đạo ở phía dưới. Trong nghệ thuật xem chỉ tay, đây là trục biểu trưng cho cách tiếp cận vấn đề, phong cách suy nghĩ và cách ra quyết định.',
                'quick_facts' => [
                    ['label' => 'Thuật ngữ Á Đông', 'value' => 'Nhân Văn (人紋)'],
                    ['label' => 'Giải phẫu học', 'value' => 'Proximal transverse crease'],
                    ['label' => 'Chủ đề biểu tượng', 'value' => 'Tư duy · Logic · Trực giác · Ra quyết định'],
                    ['label' => 'Giới hạn bắt buộc', 'value' => 'Không đo IQ, năng lực học thuật hay thần kinh'],
                ],
                'key_takeaways' => [
                    'Đường Trí Đạo chạy tương đối thẳng ngang lòng bàn tay thường gắn với biểu tượng tư duy thực tế, rành mạch và ưu tiên dữ kiện cụ thể.',
                    'Đường Trí Đạo uốn cong mềm hướng xuống gò Thái Âm thường liên hệ với trí tưởng tượng phong phú, gu thẩm mỹ và sự linh hoạt sáng tạo.',
                    'Nhánh rẽ đôi nhẹ ở phần cuối đường (trong sách cổ gọi là Writer’s Fork) thường biểu trưng cho khả năng dung hòa giữa phân tích thực tế và góc nhìn sáng tạo.',
                    'Độ dài hay độ sâu của đường Trí Đạo hoàn toàn không đo chỉ số thông minh (IQ).',
                ],
                'sections' => [
                    [
                        'heading' => '1. Nhận diện đường Trí Đạo và khoảng cách với đường Tâm Đạo',
                        'paragraphs' => [
                            'Đường Trí Đạo bắt đầu từ rìa bên ngón cái (gần hoặc chung gốc với đường Sinh Đạo) rồi kéo ngang qua vùng trung tâm lòng bàn tay hướng sang cạnh ngoài. Khoảng trống giữa đường Trí Đạo và đường Tâm Đạo trong thuật cổ gọi là Minh Đường (Quadrangle).',
                            'Khoảng Minh Đường cân đối, thoáng rõ thường được đọc như biểu tượng của sự cởi mở trong cách lắng nghe ý kiến khác biệt và khả năng giữ bình tĩnh khi cần cân nhắc giữa lý trí với cảm xúc.',
                        ],
                    ],
                    [
                        'heading' => '2. Đường Trí Đạo thẳng so với đường Trí Đạo uốn cong',
                        'paragraphs' => [
                            'Đường Trí Đạo chạy thẳng ngang: Theo Benham (1901) và Cheiro (1916), hình thái thẳng và đều thường tượng trưng cho phong cách làm việc có cấu trúc, ưa rõ ràng, thực tế, thích kiểm chứng số liệu và từng bước giải quyết bài toán.',
                            'Đường Trí Đạo uốn cong mềm xuống dưới: Thường gắn với khả năng liên tưởng linh hoạt, sự nhạy cảm với nghệ thuật, câu chuyện và sắc thái cảm xúc của con người. Nhóm này thường tỏa sáng khi kết hợp ý tưởng mới với một lịch trình triển khai kỷ luật.',
                        ],
                    ],
                    [
                        'heading' => '3. Trường hợp đường Trí Đạo và Tâm Đạo nhập làm một (Đường Chữ Nhất)',
                        'paragraphs' => [
                            'Một tỷ lệ nhỏ bàn tay có đường nếp gấp ngang duy nhất vắt trọn lòng bàn tay (Simian crease / Đường Chữ Nhất). Về giải phẫu, đây đơn thuần là một biến thể tự nhiên của nếp gấp gập lòng bàn tay.',
                            'Trong diễn giải văn hóa truyền thống, hình thái tập trung này thường được liên hệ với sự chuyên tâm cao độ khi theo đuổi mục tiêu, đồng thời là lời nhắc hữu ích về việc chủ động tách bạch cảm xúc cá nhân khi đưa ra quyết định công việc.',
                        ],
                    ],
                    [
                        'heading' => '4. Gợi ý chiêm nghiệm hiện đại cho công việc và giao tiếp',
                        'paragraphs' => [
                            'Thay vì dán nhãn bản thân "chỉ giỏi logic" hay "chỉ thiên về cảm tính", hãy dùng mục Đường Trí Đạo để tự quan sát: khi đứng trước một lựa chọn quan trọng, bạn có xu hướng thu thập thật nhiều dữ liệu hay tin vào trực giác đầu tiên? Điểm cân bằng giữa hai thái cực đó mới là chìa khóa ra quyết định sáng suốt.',
                        ],
                    ],
                ],
                'myths_vs_truth' => [
                    'myth' => 'Đường Trí Đạo càng dài thì chỉ số IQ càng cao, đường ngắn thì kém thông minh.',
                    'truth' => 'Chiều dài đường Trí Đạo không liên quan đến IQ hay năng lực trí tuệ. Trong truyền thống chỉ tay, đường ngắn chỉ tượng trưng cho cách suy nghĩ nhanh gọn, đi thẳng vào trọng tâm.',
                ],
                'faqs' => [
                    ['q' => 'Đường Trí Đạo rẽ nhánh đuôi cá ở cuối có ý nghĩa gì?', 'a' => 'Theo truyền thống phương Tây cổ điển, nhánh rẽ nhẹ ở cuối đường Trí Đạo biểu trưng cho sự linh hoạt nhìn nhận vấn đề từ cả góc độ thực tế lẫn sáng tạo.'],
                    ['q' => 'Vì sao phần cuối đường Trí Đạo đôi khi không vẽ hết tới mép tay?', 'a' => 'Hệ thống chỉ vẽ đúng đoạn nếp gấp có độ rõ xác minh được trên ảnh thực tế; phần đuôi mảnh mờ dần sẽ được ghi nhận minh bạch là giảm độ rõ.'],
                ],
            ],
            'duong-tam-dao' => [
                'slug' => 'duong-tam-dao',
                'title' => 'Đường Tâm Đạo Là Gì? Ý Nghĩa Cảm Xúc, Tình Yêu & Giao Tiếp | Mây Hẹn',
                'meta_description' => 'Giải mã đường tâm đạo (Thiên Văn / Distal transverse crease) ở phần trên lòng bàn tay theo truyền thống Đông – Tây và gợi ý chiêm nghiệm lành mạnh về tình yêu, hôn nhân.',
                'kicker' => 'Đường Chỉ Chính Thứ 3 · Thiên Văn (Distal Transverse)',
                'h1' => 'Đường Tâm Đạo — Sắc Thái Cảm Xúc & Sự Gắn Kết',
                'reading_time' => '6 phút đọc',
                'diagram_focus' => 'HEART_LINE',
                'intro' => 'Đường Tâm Đạo (Thiên Văn / Distal transverse crease) nằm ở phần cao nhất trên lòng bàn tay, ngay dưới gốc các ngón tay, chạy từ mép ngoài dưới ngón út hướng sang vùng dưới ngón giữa hoặc ngón trỏ. Trong cả thư tịch Á Đông và phương Tây, đây là đường đại diện cho đời sống cảm xúc và phong cách gắn kết trong tình cảm.',
                'quick_facts' => [
                    ['label' => 'Thuật ngữ Á Đông', 'value' => 'Thiên Văn (天紋)'],
                    ['label' => 'Giải phẫu học', 'value' => 'Distal transverse crease'],
                    ['label' => 'Chủ đề biểu tượng', 'value' => 'Cảm xúc · Đồng cảm · Kỳ vọng tình cảm'],
                    ['label' => 'Giới hạn bắt buộc', 'value' => 'Không phán ngoại tình, ly hôn hay số đời vợ chồng'],
                ],
                'key_takeaways' => [
                    'Đường Tâm Đạo cong hướng lên vùng dưới ngón trỏ thường gắn với biểu tượng bày tỏ tình cảm ấm áp, chân thành và đề cao sự gắn bó.',
                    'Đường Tâm Đạo chạy tương đối ngang và kết thúc quanh vùng dưới ngón giữa thường gợi mở phong cách yêu điềm đạm, thể hiện sự quan tâm bằng hành động thực tế hơn lời nói.',
                    'Các nhánh mảnh ở đầu đường gần gốc ngón trỏ cần ảnh độ phân giải cao mới quan sát rõ; góc tay khum có thể che khuất mép đầu đường.',
                    'Đường Tâm Đạo tuyệt đối không thể dùng để phán xét lòng chung thủy hay dự đoán đổ vỡ hôn nhân.',
                ],
                'sections' => [
                    [
                        'heading' => '1. Vị trí và chiều đọc chuẩn của đường Tâm Đạo',
                        'paragraphs' => [
                            'Khác với Sinh Đạo và Trí Đạo bắt đầu từ phía ngón cái, đường Tâm Đạo trong đa số tài liệu cổ điển được quan sát từ mép ngoài bàn tay (dưới ngón út) kéo dần sang bên trong hướng về gốc ngón giữa hoặc gốc ngón trỏ.',
                            'Độ cao của đường so với gốc các ngón tay và độ uốn cong ở nửa cuối đường là hai đặc điểm hình học chính được hệ thống ghi nhận trên bản đồ 2D.',
                        ],
                    ],
                    [
                        'heading' => '2. Điểm kết thúc & độ cong theo diễn giải truyền thống',
                        'paragraphs' => [
                            'Đường cong mềm hướng về gốc ngón trỏ (gò Mộc Tinh): Thường được sách Cheiro liên kết với mẫu người trân trọng lý tưởng đẹp trong tình yêu, chân thành và mong muốn sự đồng hành sâu sắc với người bạn đời.',
                            'Đường dừng quanh khoảng giữa ngón trỏ và ngón giữa: Biểu trưng cho sự hài hòa giữa sự nồng ấm và tính thực tế — biết quan tâm nhưng vẫn giữ ranh giới lành mạnh và sự tôn trọng không gian riêng của nhau.',
                            'Đường chạy tương đối thẳng ngang: Thường gắn với phong cách bộc lộ cảm xúc chừng mực, ít phô trương nhưng thể hiện sự chăm sóc bền bỉ qua những hành động cụ thể hằng ngày.',
                        ],
                    ],
                    [
                        'heading' => '3. Góc nhìn lành mạnh của Mây Hẹn về tình yêu và hôn nhân',
                        'paragraphs' => [
                            'Là nền tảng đồng hành cùng hàng nghìn cặp đôi Việt trong ngày trọng đại, Mây Hẹn kiên quyết từ chối mọi kiểu luận giải gây hoang mang như "đường tâm đạo chẻ nhánh là chia tay" hay "đường đứt là có người thứ ba". Không một nếp gấp da nào quyết định sự chung thủy hay hạnh phúc hôn nhân.',
                            'Thay vào đó, phần chiêm nghiệm tình cảm giúp hai bạn hiểu ngôn ngữ yêu thương của nhau: một người cần lời khẳng định ấm áp, người kia lại quen thể hiện qua hành động âm thầm — hiểu nhau ngay từ cách biểu đạt sẽ giúp tình yêu bền vững hơn rất nhiều.',
                        ],
                    ],
                ],
                'myths_vs_truth' => [
                    'myth' => 'Đường Tâm Đạo có nhánh nhỏ hoặc hình chuỗi nghĩa là tình duyên trắc trở, dễ chia tay.',
                    'truth' => 'Các nhánh mảnh là biến thể bình thường của nếp da khi gập các ngón tay. Hạnh phúc tình cảm được xây bằng giao tiếp, tôn trọng và đồng hành thực tế.',
                ],
                'faqs' => [
                    ['q' => 'Đường Tâm Đạo của hai người yêu nhau có cần giống nhau không?', 'a' => 'Không cần. Nhiều cặp đôi hạnh phúc có phong cách biểu đạt cảm xúc bổ trợ cho nhau — một người ấm áp cởi mở và một người điềm tĩnh thực tế.'],
                    ['q' => 'Tại sao ảnh chụp đôi khi khó thấy các nhánh mảnh cuối đường Tâm Đạo?', 'a' => 'Các nhánh mảnh rất nông nên dễ bị nhòe nếu tay cử động nhẹ hoặc ánh sáng gắt. Hãy chụp bằng ánh sáng tự nhiên đều gần cửa sổ để ảnh đạt độ sắc nét cao nhất.'],
                ],
            ],
            'duong-van-menh' => [
                'slug' => 'duong-van-menh',
                'title' => 'Đường Vận Mệnh Là Gì? Vì Sao Nhiều Người Không Có Đường Này? | Mây Hẹn',
                'meta_description' => 'Giải thích đường vận mệnh (Ngọc Trụ Văn / Line of Fate): trục dọc giữa lòng bàn tay, lý do nhiều bàn tay không có đường này và cách chiêm nghiệm sự nghiệp khách quan.',
                'kicker' => 'Đường Trục Dọc Trung Tâm · Ngọc Trụ Văn (Line of Fate)',
                'h1' => 'Đường Vận Mệnh — Trục Dọc Trung Tâm & Ý Nghĩa Nghề Nghiệp',
                'reading_time' => '5 phút đọc',
                'diagram_focus' => 'FATE_LINE',
                'intro' => 'Đường Vận Mệnh (cổ thư Á Đông gọi là Ngọc Trụ Văn, phương Tây gọi là Line of Fate hoặc Line of Saturn) là đường chạy theo trục thẳng đứng ở giữa lòng bàn tay hướng lên gốc ngón giữa. Khác với ba đường chính, đây là đường không bắt buộc hiện rõ ở mọi bàn tay.',
                'quick_facts' => [
                    ['label' => 'Thuật ngữ Á Đông', 'value' => 'Ngọc Trụ Văn (玉柱紋)'],
                    ['label' => 'Phương Tây cổ điển', 'value' => 'Line of Fate / Saturn'],
                    ['label' => 'Chủ đề biểu tượng', 'value' => 'Định hướng sự nghiệp · Trách nhiệm · Mục tiêu'],
                    ['label' => 'Sự thật quan trọng', 'value' => 'Không có đường này KHÔNG phải điềm xấu'],
                ],
                'key_takeaways' => [
                    'Đường Vận Mệnh thường xuất phát từ vùng gần cổ tay, giữa lòng bàn tay hoặc sát đường Sinh Đạo rồi đi thẳng hướng lên ngón giữa.',
                    'Rất nhiều người thành công và sống viên mãn hoàn toàn không có đường Vận Mệnh rõ nét — trong truyền thống hiện đại điều này thường tượng trưng cho tinh thần tự do lựa chọn lối đi riêng.',
                    'Nếu ảnh chụp không thể hiện rõ trục dọc này, Mây Hẹn luôn báo trạng thái chưa quan sát rõ thay vì tự vẽ thêm.',
                ],
                'sections' => [
                    [
                        'heading' => '1. Nhận diện đường Vận Mệnh trên lòng bàn tay',
                        'paragraphs' => [
                            'Đường Vận Mệnh chạy cắt dọc qua khoảng trung tâm lòng bàn tay, thường đi ngang qua đường Trí Đạo và tiến lên gần đường Tâm Đạo hướng về gốc ngón giữa. Có người đường hiện rõ từ sát cổ tay, có người chỉ xuất hiện một đoạn rõ từ giữa lòng bàn tay trở lên.',
                        ],
                    ],
                    [
                        'heading' => '2. Vì sao nhiều người không thấy đường Vận Mệnh?',
                        'paragraphs' => [
                            'Về mặt giải phẫu, trục dọc giữa lòng bàn tay không phải khớp gập bắt buộc như ba đường ngang/vòng cung chính. Vì thế sự hiện diện hay mờ nhạt của đường này phụ thuộc nhiều vào cấu trúc cơ bàn tay và thói quen cầm nắm.',
                            'Trong cách nhìn truyền thống cởi mở, bàn tay không có đường Vận Mệnh rõ hoàn toàn không mang ý nghĩa "thiếu may mắn" — ngược lại, nhiều tác giả xem đây là biểu tượng của người ưa sự tự chủ, thích tự định hình nhiều chương nghề nghiệp linh hoạt thay vì đi theo một khuôn mẫu cố định từ sớm.',
                        ],
                    ],
                    [
                        'heading' => '3. Chiêm nghiệm định hướng sự nghiệp dài hạn',
                        'paragraphs' => [
                            'Dù đường Vận Mệnh hiện rõ hay mờ nhạt, giá trị thiết thực nhất khi đọc chương này là tự hỏi: đâu là kỹ năng cốt lõi bạn muốn đầu tư trong 1–3 năm tới, và nhịp công việc hiện tại có đang phù hợp với giá trị sống của bạn hay không?',
                        ],
                    ],
                ],
                'myths_vs_truth' => [
                    'myth' => 'Không có đường Vận Mệnh là không có sự nghiệp hoặc cuộc đời bấp bênh.',
                    'truth' => 'Rất nhiều bàn tay tự nhiên không có đường dọc này; thành công nghề nghiệp đến từ kỹ năng, kỷ luật và cơ hội thực tế chứ không do một nếp da quyết định.',
                ],
                'faqs' => [
                    ['q' => 'Đường Vận Mệnh bị mờ một đoạn ở giữa có sao không?', 'a' => 'Trong truyền thống chỉ tay, sự thay đổi độ rõ theo đoạn thường chỉ tượng trưng cho các giai đoạn chuyển hướng công việc hoặc học thêm vai trò mới, hoàn toàn bình thường.'],
                ],
            ],
            'chi-tay-chu-m' => [
                'slug' => 'chi-tay-chu-m',
                'title' => 'Chỉ Tay Chữ M Là Gì? Điều Kiện Nhận Diện Đúng & Sự Thật | Mây Hẹn',
                'meta_description' => 'Phân tích cấu tạo hình học chuẩn của chỉ tay chữ M từ 4 đường chính (Sinh đạo, Trí đạo, Tâm đạo, Vận mệnh) và giải đáp khách quan về quan niệm giàu sang.',
                'kicker' => 'Cấu Hình Kết Hợp · Bốn Đường Chính',
                'h1' => 'Chỉ Tay Chữ M — Điều Kiện Hình Học & Góc Nhìn Khách Quan',
                'reading_time' => '5 phút đọc',
                'diagram_focus' => 'LETTER_M',
                'intro' => 'Chỉ tay chữ M là một trong những từ khóa được tìm kiếm nhiều nhất trên mạng xã hội. Tuy nhiên không phải bàn tay nào có nhiều nét giao nhau cũng tạo thành chữ M đúng chuẩn, và sự thật đằng sau dấu hiệu này cũng khác xa những lời thổi phồng giật gân.',
                'quick_facts' => [
                    ['label' => 'Cấu tạo bắt buộc', 'value' => 'Đủ cả 4 đường (Sinh · Trí · Tâm · Vận mệnh)'],
                    ['label' => 'Mức độ phổ biến', 'value' => 'Khá phổ biến ở nhiều bàn tay rõ nếp'],
                    ['label' => 'Chủ đề truyền thống', 'value' => 'Sự liên kết hài hòa giữa các trục chính'],
                    ['label' => 'Sự thật cần biết', 'value' => 'Không cam kết giàu có hay trúng số'],
                ],
                'key_takeaways' => [
                    'Cấu trúc chữ M chỉ hình thành khi cả 4 đường (Sinh đạo, Trí đạo, Tâm đạo và đoạn đường Vận mệnh rõ nét) nối khớp tạo thành 4 nét liền mạch ở trung tâm lòng bàn tay.',
                    'Mây Hẹn áp dụng tiêu chuẩn hình học nghiêm ngặt: nếu thiếu đường Vận mệnh rõ hoặc các đường bị mờ, hệ thống không tự gán nhãn chữ M.',
                    'Không có bằng chứng khoa học nào cho thấy người có chỉ tay chữ M chắc chắn giàu sang hơn người khác.',
                ],
                'sections' => [
                    [
                        'heading' => '1. Cấu tạo hình học thật sự của chỉ tay chữ M',
                        'paragraphs' => [
                            'Chữ M không phải một đường đơn lẻ mọc riêng mà là hình ảnh thị giác tạo ra bởi sự giao nối của 4 đường quen thuộc: nét cong đi lên của Sinh Đạo, nét chéo của Trí Đạo, trục dọc Vận Mệnh nối giữa Trí Đạo và Tâm Đạo, cùng nét vòng của Tâm Đạo.',
                            'Khi nhìn nghiêng bàn tay hoặc quan sát trên bản đồ 2D có tô màu từng đường, bạn sẽ thấy ngay bốn đường có thực sự tạo thành khối chữ M rõ ràng hay chỉ là các nếp da rời rạc.',
                        ],
                    ],
                    [
                        'heading' => '2. Giải mã sự thật đằng sau tin đồn "chỉ tay chữ M chắc chắn giàu"',
                        'paragraphs' => [
                            'Nhiều bài viết lan truyền trên mạng gắn chỉ tay chữ M với lời hứa "hiếm gặp, chắc chắn giàu sang phát tài". Trên thực tế, bất kỳ ai có 3 đường chính rõ kèm một đoạn đường Vận Mệnh đều dễ nhìn thấy hình chữ M tương đối — đây không phải dấu hiệu cực hiếm.',
                            'Ý nghĩa tích cực và chừng mực hơn theo truyền thống là sự cân bằng hài hòa giữa nhịp sống (Sinh đạo), tư duy (Trí đạo), cảm xúc (Tâm đạo) và mục tiêu nghề nghiệp (Vận mệnh). Thành quả tài chính bền vững luôn đến từ năng lực tạo giá trị và quản trị tài chính khôn ngoan.',
                        ],
                    ],
                ],
                'myths_vs_truth' => [
                    'myth' => 'Chỉ tay chữ M cực hiếm và bảo đảm người sở hữu sẽ giàu có, phát tài lớn.',
                    'truth' => 'Đây là cấu hình khá phổ biến khi 4 đường chính cùng hiện rõ; nó chỉ là biểu tượng cân bằng tổng thể và không bảo đảm tài chính.',
                ],
                'faqs' => [
                    ['q' => 'Chỉ tay chữ M xuất hiện ở tay trái hay tay phải tốt hơn?', 'a' => 'Không có tiêu chuẩn nào khẳng định bên nào tốt hơn. Bạn có thể xem cả hai tay để so sánh sự khác biệt giữa bàn tay thuận và tay không thuận.'],
                ],
            ],
            'chi-tay-chu-x' => [
                'slug' => 'chi-tay-chu-x',
                'title' => 'Chỉ Tay Chữ X Là Gì? Vị Trí Trong Vùng Tứ Giác & Cách Phân Biệt | Mây Hẹn',
                'meta_description' => 'Tìm hiểu chỉ tay chữ X (Thập Tự Thần Bí) nằm giữa đường trí đạo và tâm đạo theo sách cổ điển, cách phân biệt với nếp nhăn chồng chéo và giới hạn ảnh 2D.',
                'kicker' => 'Dấu Hiệu Vùng Minh Đường · Mystic Cross',
                'h1' => 'Chỉ Tay Chữ X — Nhận Diện Chuẩn & Diễn Giải Văn Hóa',
                'reading_time' => '5 phút đọc',
                'diagram_focus' => 'LETTER_X',
                'intro' => 'Trong các tác phẩm chỉ tay phương Tây cổ điển (Cheiro 1897), dấu chữ X nằm độc lập trong khoảng tứ giác giữa đường Trí Đạo và đường Tâm Đạo thường được nhắc đến với tên gọi "Thập Tự Thần Bí" (Mystic Cross). Tuy nhiên trên ảnh chụp thực tế, đây là dấu hiệu rất dễ bị nhầm lẫn với các nếp da giao cắt thông thường.',
                'quick_facts' => [
                    ['label' => 'Vị trí chuẩn', 'value' => 'Vùng tứ giác giữa Trí Đạo & Tâm Đạo'],
                    ['label' => 'Tên cổ điển phương Tây', 'value' => 'Mystic Cross (Thập Tự Thần Bí)'],
                    ['label' => 'Chủ đề biểu tượng', 'value' => 'Trực giác · Sự nhạy cảm · Chiêm nghiệm'],
                    ['label' => 'Yêu cầu kiểm định', 'value' => 'Cần ảnh rất nét, không nhiễu nếp da'],
                ],
                'key_takeaways' => [
                    'Chữ X theo định nghĩa cổ điển phải nằm gọn trong vùng tứ giác giữa đường Trí Đạo và đường Tâm Đạo, tạo bởi hai nét cắt độc lập rõ ràng.',
                    'Rất nhiều trường hợp người xem nhầm đoạn giao giữa đường Vận Mệnh và một nhánh phụ của Trí Đạo thành chữ X.',
                    'Nếu vùng giữa lòng bàn tay thiếu độ tương phản, Mây Hẹn giữ nguyên trạng thái chưa đủ dữ liệu thay vì suy diễn.',
                ],
                'sections' => [
                    [
                        'heading' => '1. Phân biệt chữ X thực sự với nếp gấp chồng chéo',
                        'paragraphs' => [
                            'Một bàn tay có làn da hơi khô hoặc gập nhẹ thường xuất hiện nhiều nếp nhăn li ti đan chéo vào nhau. Do đó để xác định dấu hiệu chữ X cần đặt tay phẳng tự nhiên dưới ánh sáng tán đều và kiểm tra xem hai nét giao cắt có thực sự rõ sâu ngang tầm các đường phụ hay chỉ là nếp nhăn bề mặt.',
                        ],
                    ],
                    [
                        'heading' => '2. Diễn giải truyền thống chừng mực',
                        'paragraphs' => [
                            'Các tài liệu phương Tây thế kỷ 19 thường liên kết dấu hiệu này với sự yêu thích tìm hiểu triết lý, trực giác nhạy bén và hứng thú với chiều sâu nội tâm — hoàn toàn không phải lời tiên tri về năng lực siêu nhiên hay vận mệnh phi thường.',
                        ],
                    ],
                ],
                'myths_vs_truth' => [
                    'myth' => 'Người có chỉ tay chữ X ở cả hai bàn tay là bậc kỳ tài chắc chắn làm lãnh đạo lớn.',
                    'truth' => 'Tin đồn này không có bất kỳ cơ sở nghiên cứu nào. Dấu hiệu chữ X chỉ là một mô-típ văn hóa truyền thống gắn với sự nhạy cảm nội tâm.',
                ],
                'faqs' => [
                    ['q' => 'Tại sao hệ thống AI không tự khẳng định tôi có chữ X dù tôi nhìn thấy nét cắt?', 'a' => 'Bởi vì ảnh 2D rất dễ tạo ảo giác từ nếp da mảnh hoặc ánh bóng; hệ thống chỉ ghi nhận khi cả AI Vision và kiểm định biên CV cùng đạt ngưỡng rõ nét.'],
                ],
            ],
            'chi-tay-hon-nhan' => [
                'slug' => 'chi-tay-hon-nhan',
                'title' => 'Đường Chỉ Tay Hôn Nhân & Tình Duyên — Vị Trí, Giới Hạn & Góc Nhìn Đúng | Mây Hẹn',
                'meta_description' => 'Tìm hiểu đường hôn nhân (đường gắn kết) ở cạnh bàn tay dưới ngón út, lý do ảnh chụp thẳng khó quan sát trọn vẹn và quan điểm lành mạnh về hôn nhân tại Mây Hẹn.',
                'kicker' => 'Vùng Cạnh Tay Dưới Ngón Út · Đường Gắn Kết',
                'h1' => 'Đường Chỉ Tay Hôn Nhân & Tình Duyên — Hiểu Đúng & Không Mê Tín',
                'reading_time' => '5 phút đọc',
                'diagram_focus' => 'RELATIONSHIP_LINE',
                'intro' => 'Đường Hôn Nhân (hay đúng hơn trong truyền thống hiện đại là "đường gắn kết sâu đậm") là những nếp gấp ngang ngắn nằm ở mép cạnh ngoài bàn tay, ngay phía dưới gốc ngón út và phía trên đường Tâm Đạo.',
                'quick_facts' => [
                    ['label' => 'Vị trí giải phẫu', 'value' => 'Cạnh ngoài bàn tay dưới gốc ngón út'],
                    ['label' => 'Hạn chế ảnh thẳng', 'value' => 'Ảnh 2D chính diện thường khuất mép cạnh'],
                    ['label' => 'Chủ đề biểu tượng', 'value' => 'Những mối gắn kết tình cảm sâu đậm'],
                    ['label' => 'Cam kết đạo đức', 'value' => 'Không đếm số lần cưới, không phán ly hôn'],
                ],
                'key_takeaways' => [
                    'Vì nằm uốn vòng sang cạnh bên bàn tay, ảnh chụp thẳng chính diện lòng bàn tay thường không thể hiện trọn vẹn vùng đường Hôn Nhân.',
                    'Hai hoặc ba nếp gấp ngắn dưới ngón út KHÔNG có nghĩa là kết hôn 2–3 lần; ngay cả sách cổ điển cũng giải thích đó chỉ là những mối tình hoặc mối gắn bó có dấu ấn tình cảm.',
                    'Mây Hẹn tuyệt đối không dự đoán tuổi kết hôn, nguy cơ ly hôn hay khuyên chia tay/hủy đám cưới.',
                ],
                'sections' => [
                    [
                        'heading' => '1. Vì sao ảnh chụp chính diện thường đánh dấu vùng này là "chưa đủ dữ liệu"?',
                        'paragraphs' => [
                            'Đường Hôn Nhân nằm ở mặt cạnh ngoài (ulnar edge) của gò Thủy Tinh. Khi bạn chụp thẳng lòng bàn tay để quan sát trọn 4 đường chính, phần mép cạnh bị nghiêng khuất gần 90 độ so với ống kính. Thay vì đoán mò hay bịa số lượng đường, Mây Hẹn minh bạch thông báo thiếu góc nhìn ở vùng này.',
                        ],
                    ],
                    [
                        'heading' => '2. Đừng bao giờ đếm số đường để lo lắng về hôn nhân',
                        'paragraphs' => [
                            'Rất nhiều cặp đôi sắp cưới cảm thấy bất an vì đọc phải nội dung cho rằng "có 2 đường hôn nhân là phải trải qua 2 đời chồng/vợ". Quan niệm này hoàn toàn vô căn cứ. Ngay trong truyền thống chỉ tay có trách nhiệm, các nếp gấp ngắn ở vùng gò Thủy Tinh chỉ mang tính biểu tượng cho những mối quan hệ có ảnh hưởng cảm xúc sâu sắc trong đời (kể cả mối tình sâu đậm thời trẻ hay tình bạn tri kỷ).',
                            'Một cuộc hôn nhân hạnh phúc được xây đắp từ sự tôn trọng, lắng nghe, minh bạch tài chính và cùng nhau vun vén tổ ấm mỗi ngày — không phụ thuộc vào bất kỳ nếp da nhỏ nào trên cạnh tay.',
                        ],
                    ],
                ],
                'myths_vs_truth' => [
                    'myth' => 'Có 2 đường hôn nhân nghĩa là chắc chắn ly hôn và kết hôn 2 lần.',
                    'truth' => 'Hoàn toàn sai. Số lượng nếp da ở cạnh tay dưới ngón út không dự đoán số lần kết hôn hay sự tan vỡ của bất kỳ mối quan hệ nào.',
                ],
                'faqs' => [
                    ['q' => 'Tôi sắp kết hôn, có nên xem chỉ tay tình duyên cùng người thương không?', 'a' => 'Có thể xem như một hoạt động trò chuyện nhẹ nhàng để khám phá phong cách giao tiếp và cách biểu đạt cảm xúc của nhau — luôn giữ tâm thế tích cực và không mê tín.'],
                ],
            ],
        ];
    }
}
