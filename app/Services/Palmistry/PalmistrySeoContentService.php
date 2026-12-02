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
                    'Đây là bản mẫu minh họa giúp bạn trải nghiệm cách đọc bản đồ 2D, tượng 3D và cấu trúc báo cáo có căn cứ của Mây Hẹn.',
                    'Bàn tay mẫu được thiết lập là tay phải với 4 đường chính đạt mức rõ.',
                    'Vùng cạnh bàn tay dưới ngón út (đường hôn nhân) được đánh dấu chưa đủ dữ liệu trên góc chụp chính diện.',
                ],
                'sources' => $sources,
                'report' => [
                    'summary' => 'Bản mẫu minh họa thể hiện cách Mây Hẹn tách bạch ba lớp dữ liệu: đặc điểm quan sát hình học (Lớp A), cách diễn giải truyền thống có nguồn (Lớp B) và gợi ý chiêm nghiệm hiện đại (Lớp C).',
                    'sections' => [
                        [
                            'section_key' => 'OVERVIEW',
                            'title_vi' => 'Tổng Quan Bàn Tay',
                            'status' => 'SUPPORTED',
                            'feature_ids' => ['F001', 'F002', 'F003', 'F004'],
                            'rule_ids' => [],
                            'observation' => 'Trên bàn tay mẫu, 3 đường chính (Sinh đạo F001, Trí đạo F002, Tâm đạo F003) thể hiện rõ nét, kèm trục dọc Vận mệnh F004 ở mức bán phần.',
                            'interpretation' => [
                                'Cấu trúc rõ ràng giữa các đường chính giúp dễ phân tách vùng quan sát và đối chiếu trực tiếp với hệ quy tắc truyền thống.',
                            ],
                            'limitations' => [
                                'Dữ liệu minh họa chỉ nhằm mục đích trải nghiệm giao diện, không đại diện cho bàn tay cá nhân của bạn.',
                            ],
                        ],
                        [
                            'section_key' => 'LIFE_LINE',
                            'title_vi' => 'Đường Sinh Đạo',
                            'status' => 'SUPPORTED',
                            'feature_ids' => ['F001'],
                            'rule_ids' => ['RULE_LIFE_LONG_CURVED'],
                            'observation' => 'Đường F001 khởi đầu giữa ngón cái và ngón trỏ, uốn cong đều ôm gọn vùng gốc ngón cái về phía cổ tay.',
                            'interpretation' => [
                                'Theo tài liệu cổ điển (Cheiro 1916 & Tam Tài Văn), độ cong đều và kéo dài của đường sinh đạo thường gắn với hình ảnh nhịp sống ổn định, giàu sức bền duy trì thói quen.',
                                'Gợi ý chiêm nghiệm: Đâu là thói quen nền tảng giúp bạn giữ được trạng thái cân bằng tốt nhất trong công việc và gia đình?',
                            ],
                            'limitations' => [
                                'Độ dài đường sinh đạo tuyệt đối không dùng để dự đoán tuổi thọ hoặc chẩn đoán sức khỏe.',
                            ],
                        ],
                        [
                            'section_key' => 'HEAD_LINE',
                            'title_vi' => 'Đường Trí Đạo',
                            'status' => 'SUPPORTED',
                            'feature_ids' => ['F002'],
                            'rule_ids' => ['RULE_HEAD_CURVED'],
                            'observation' => 'Đường F002 chạy ngang trung tâm lòng bàn tay và hơi uốn mềm về cuối.',
                            'interpretation' => [
                                'Trong sách cổ điển, đường trí đạo có độ uốn nhẹ ở phần đuôi thường gợi ý sự kết hợp giữa tư duy có cấu trúc và khả năng linh hoạt sáng tạo.',
                                'Gợi ý chiêm nghiệm: Khi cần quyết định quan trọng, bạn có thể thử viết ra cả dữ kiện khách quan lẫn cảm nhận cá nhân để cân bằng hai góc nhìn.',
                            ],
                            'limitations' => [
                                'Không sử dụng đường trí đạo để đánh giá chỉ số thông minh hay năng lực học thuật.',
                            ],
                        ],
                        [
                            'section_key' => 'HEART_LINE',
                            'title_vi' => 'Đường Tâm Đạo',
                            'status' => 'SUPPORTED',
                            'feature_ids' => ['F003'],
                            'rule_ids' => ['RULE_HEART_CURVED'],
                            'observation' => 'Đường F003 xuất phát từ cạnh ngoài dưới ngón út và cong nhẹ hướng lên phía gốc ngón trỏ.',
                            'interpretation' => [
                                'Cách diễn giải truyền thống thường liên hệ đường tâm đạo uốn mềm với sự coi trọng cảm xúc chân thành, ấm áp và mong muốn đồng hành lâu dài.',
                                'Gợi ý chiêm nghiệm: Trong mối quan hệ tình cảm, việc chia sẻ kỳ vọng rõ ràng giúp cả hai thấu hiểu nhau sâu hơn.',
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
                            'observation' => 'Đường F004 chạy theo trục dọc ở phần giữa lòng bàn tay với độ rõ mức bán phần.',
                            'interpretation' => [
                                'Theo cổ thư, trục dọc trung tâm thường gắn với chủ đề định hướng công việc và tinh thần trách nhiệm với mục tiêu dài hạn.',
                            ],
                            'limitations' => [
                                'Nhiều bàn tay tự nhiên không có đường này rõ; không mang ý nghĩa bất lợi hay dự báo tài chính.',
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
                'title' => 'Hướng Dẫn Chụp Ảnh Xem Chỉ Tay Chuẩn & Cách Đọc Báo Cáo | Mây Hẹn',
                'meta_description' => 'Hướng dẫn chi tiết cách chụp ảnh lòng bàn tay đủ sáng, sắc nét, không bị mờ và cách đọc bản đồ 2D, 3D Dấu Ấn Bàn Tay tại Mây Hẹn.',
                'h1' => 'Hướng Dẫn Chụp Ảnh Xem Chỉ Tay Chuẩn',
                'intro' => 'Chất lượng bức ảnh quyết định trực tiếp đến khả năng nhận diện các đường nếp gấp chính trên lòng bàn tay. Dưới đây là 6 nguyên tắc thực tế giúp ảnh đạt chuẩn kiểm duyệt ngay từ lần chụp đầu tiên.',
                'sections' => [
                    [
                        'heading' => '1. Đặt lòng bàn tay đúng khung và giữ khoảng cách hợp lý',
                        'paragraphs' => [
                            'Mở lòng bàn tay hướng thẳng về ống kính, duỗi các ngón tay tự nhiên thay vì khum chặt. Giữ khoảng cách khoảng 20–30 cm để toàn bộ lòng bàn tay và gốc các ngón nằm gọn trong khung chụp.',
                            'Mỗi ảnh chỉ chụp duy nhất một bàn tay trên nền trơn (mặt bàn sáng, vải trung tính) và không để xuất hiện khuôn mặt hoặc vật thể gây nhiễu.',
                        ],
                    ],
                    [
                        'heading' => '2. Ánh sáng đều, tránh cháy sáng và bóng gắt',
                        'paragraphs' => [
                            'Nên chụp gần cửa sổ có ánh sáng tự nhiên gián tiếp hoặc dưới đèn phòng tản sáng đều. Tránh bật đèn flash chiếu thẳng vào lòng bàn tay vì ánh phản chiếu sẽ làm mờ các đường chỉ mảnh.',
                            'Không áp bộ lọc làm mịn da hoặc chỉnh màu trên điện thoại trước khi tải lên.',
                        ],
                    ],
                    [
                        'heading' => '3. Quy trình kiểm duyệt 3 lớp trước khi luận giải',
                        'paragraphs' => [
                            'Mây Hẹn kiểm tra định dạng an toàn, xóa toàn bộ dữ liệu EXIF/GPS, đánh giá độ nét và ánh sáng vùng lòng bàn tay, sau đó mới chuyển qua hệ thống nhận diện AI Vision. Ảnh mờ hoặc không phải bàn tay sẽ bị từ chối và hoàn lại lượt giữ chỗ theo chính sách.',
                        ],
                    ],
                ],
            ],
            'thu-vien' => [
                'slug' => 'thu-vien',
                'title' => 'Thư Viện Kiến Thức Xem Chỉ Tay — Các Đường Chính & Dấu Hiệu | Mây Hẹn',
                'meta_description' => 'Tổng hợp thư viện kiến thức xem chỉ tay có trích nguồn văn hóa: đường sinh đạo, trí đạo, tâm đạo, vận mệnh, chỉ tay chữ M, chữ X và đường hôn nhân.',
                'h1' => 'Thư Viện Kiến Thức Xem Chỉ Tay',
                'intro' => 'Khám phá hệ thống kiến thức chỉ tay được biên tập minh bạch, phân tách rõ giữa giải phẫu nếp gấp bàn tay, cách diễn giải truyền thống phương Đông – phương Tây và góc nhìn chiêm nghiệm hiện đại.',
                'sections' => [
                    [
                        'heading' => 'Hệ thống bốn đường chỉ tay cốt lõi',
                        'paragraphs' => [
                            'Trong cả thư tịch Á Đông (Tam Tài Văn gồm Thiên Văn, Nhân Văn, Địa Văn) lẫn truyền thống phương Tây cổ điển (Cheiro, Benham), ba nếp gấp chính là Sinh đạo, Trí đạo, Tâm đạo cùng trục dọc Vận mệnh tạo nên khung quan sát nền tảng.',
                        ],
                    ],
                    [
                        'heading' => 'Nguyên tắc minh bạch học thuật tại Mây Hẹn',
                        'paragraphs' => [
                            'Mọi quy tắc luận giải trong thư viện đều gắn mã nguồn tham khảo rõ ràng (Source Registry), đồng thời nêu minh bạch giới hạn: thuật xem chỉ tay là di sản văn hóa biểu tượng, không thay thế y học hay dự báo khoa học.',
                        ],
                    ],
                ],
            ],
            'duong-sinh-dao' => [
                'slug' => 'duong-sinh-dao',
                'title' => 'Đường Sinh Đạo Là Gì? Vị Trí, Cách Quan Sát & Diễn Giải | Mây Hẹn',
                'meta_description' => 'Tìm hiểu đường sinh đạo (Địa Văn): vị trí giải phẫu quanh gốc ngón cái, các đặc điểm độ cong, tính liên tục và giới hạn không dùng để đoán tuổi thọ.',
                'h1' => 'Đường Sinh Đạo — Vị Trí & Cách Quan Sát',
                'intro' => 'Đường sinh đạo (Thenar crease / Địa Văn) là nếp gấp lớn uốn cong quanh vùng gò Kim Tinh ở gốc ngón cái, xuất hiện tự nhiên do chuyển động đối chiếu của ngón cái.',
                'sections' => [
                    [
                        'heading' => 'Đặc điểm hình học thường quan sát',
                        'paragraphs' => [
                            'Khi quan sát trên ảnh lòng bàn tay, hệ thống ghi nhận điểm khởi đầu gần rìa giữa ngón cái và ngón trỏ, bán kính uốn cong, chiều dài tương đối hướng về cổ tay và các đoạn chuyển nhịp nếu có.',
                        ],
                    ],
                    [
                        'heading' => 'Diễn giải truyền thống & giới hạn bắt buộc',
                        'paragraphs' => [
                            'Tài liệu truyền thống thường gắn đường sinh đạo với hình ảnh nhịp sống, sức bền và sự ổn định của thói quen hằng ngày. Tuy nhiên, độ dài đường sinh đạo tuyệt đối không thể dùng để tính tuổi thọ hay chẩn đoán bệnh lý.',
                        ],
                    ],
                ],
            ],
            'duong-tri-dao' => [
                'slug' => 'duong-tri-dao',
                'title' => 'Đường Trí Đạo Là Gì? Đặc Điểm Thẳng, Cong & Góc Nhìn Hiện Đại | Mây Hẹn',
                'meta_description' => 'Tìm hiểu đường trí đạo (Nhân Văn): phân biệt đường trí đạo thẳng và cong mềm, cách quan sát trên ảnh bàn tay và chủ đề chiêm nghiệm tư duy.',
                'h1' => 'Đường Trí Đạo — Cấu Trúc & Diễn Giải',
                'intro' => 'Đường trí đạo (Proximal transverse crease / Nhân Văn) chạy ngang phần giữa lòng bàn tay, thường bắt đầu gần hoặc chạm nhẹ vào đầu đường sinh đạo.',
                'sections' => [
                    [
                        'heading' => 'Đường trí đạo thẳng và đường trí đạo cong nhẹ',
                        'paragraphs' => [
                            'Trong trường phái cổ điển (Benham 1901, Cheiro 1916), hướng chạy thẳng ngang thường được liên hệ với lối tiếp cận thực tế, có cấu trúc; hướng uốn cong mềm về cuối thường gắn với trí tưởng tượng và sự linh hoạt thẩm mỹ.',
                        ],
                    ],
                    [
                        'heading' => 'Giới hạn quan sát',
                        'paragraphs' => [
                            'Đường trí đạo không đo lường chỉ số thông minh (IQ), không phản ánh bằng cấp và không thay thế các đánh giá tâm lý hay thần kinh học.',
                        ],
                    ],
                ],
            ],
            'duong-tam-dao' => [
                'slug' => 'duong-tam-dao',
                'title' => 'Đường Tâm Đạo Là Gì? Ý Nghĩa Tình Cảm & Giao Tiếp | Mây Hẹn',
                'meta_description' => 'Giải mã đường tâm đạo (Thiên Văn) ở phần trên lòng bàn tay theo góc nhìn văn hóa truyền thống và gợi ý chiêm nghiệm giao tiếp trong tình yêu.',
                'h1' => 'Đường Tâm Đạo — Cảm Xúc & Kết Nối',
                'intro' => 'Đường tâm đạo (Distal transverse crease / Thiên Văn) nằm ở phần trên lòng bàn tay ngay dưới gốc các ngón tay, chạy từ cạnh ngoài dưới ngón út hướng sang phía ngón giữa hoặc ngón trỏ.',
                'sections' => [
                    [
                        'heading' => 'Cách đọc truyền thống',
                        'paragraphs' => [
                            'Các tài liệu xem chỉ tay cổ điển thường liên hệ đường tâm đạo với sắc thái bộc lộ cảm xúc, cách quan tâm người thân và sự ưu tiên trong đời sống tình cảm.',
                        ],
                    ],
                    [
                        'heading' => 'Góc nhìn lành mạnh về tình yêu và hôn nhân',
                        'paragraphs' => [
                            'Không thể khẳng định lòng chung thủy, nguy cơ chia tay hay thời điểm kết hôn dựa vào đường tâm đạo. Ý nghĩa tích cực nhất của việc đọc đường tâm đạo là gợi mở những cuộc trò chuyện chân thành hơn với người bạn đồng hành.',
                        ],
                    ],
                ],
            ],
            'duong-van-menh' => [
                'slug' => 'duong-van-menh',
                'title' => 'Đường Vận Mệnh Là Gì? Vì Sao Nhiều Người Không Có Đường Này? | Mây Hẹn',
                'meta_description' => 'Tìm hiểu đường vận mệnh (Ngọc Trụ Văn): trục dọc trung tâm lòng bàn tay, lý do nhiều bàn tay không có đường này rõ và cách nhìn nhận khách quan.',
                'h1' => 'Đường Vận Mệnh — Trục Dọc Trung Tâm',
                'intro' => 'Đường vận mệnh (Ngọc Trụ Văn / Line of Fate) là đường chạy theo trục dọc từ vùng cổ tay hoặc giữa lòng bàn tay hướng lên phía gốc ngón giữa.',
                'sections' => [
                    [
                        'heading' => 'Không phải bàn tay nào cũng có đường vận mệnh rõ',
                        'paragraphs' => [
                            'Khác với ba nếp gấp gập chính, đường vận mệnh là nếp phụ không bắt buộc xuất hiện ở tất cả mọi người. Nếu ảnh không thể hiện rõ đường này, Mây Hẹn sẽ ghi nhận trạng thái chưa đủ dữ liệu thay vì tự vẽ thêm.',
                        ],
                    ],
                    [
                        'heading' => 'Chủ đề chiêm nghiệm công việc',
                        'paragraphs' => [
                            'Trong văn hóa xem chỉ tay, trục dọc thường gợi nhắc đến mục tiêu dài hạn và tinh thần trách nhiệm nghề nghiệp — hoàn toàn không phải lời khẳng định về giàu nghèo hay thành bại tất yếu.',
                        ],
                    ],
                ],
            ],
            'chi-tay-chu-m' => [
                'slug' => 'chi-tay-chu-m',
                'title' => 'Chỉ Tay Chữ M Là Gì? Điều Kiện Nhận Diện Đúng & Sự Thật | Mây Hẹn',
                'meta_description' => 'Tìm hiểu cấu tạo hình học thật sự của chỉ tay chữ M từ 4 đường chính và giải đáp khách quan về quan niệm chỉ tay chữ M có chắc chắn giàu có không.',
                'h1' => 'Chỉ Tay Chữ M — Điều Kiện Hình Học & Góc Nhìn Khách Quan',
                'intro' => 'Hình dạng gần giống chữ M trên lòng bàn tay xuất hiện khi bốn đường (Sinh đạo, Trí đạo, Tâm đạo và một đoạn đường Vận mệnh rõ nét) kết nối tạo thành cấu trúc bốn nét liền mạch.',
                'sections' => [
                    [
                        'heading' => 'Tiêu chí nhận diện nghiêm ngặt tại Mây Hẹn',
                        'paragraphs' => [
                            'Mây Hẹn chỉ ghi nhận khả năng hình thành cấu trúc chữ M khi cả bốn đường thành phần đều đạt độ rõ xác minh trên ảnh chuẩn hóa và có điểm giao hợp lý. Hệ thống không tự gán chữ M chỉ vì bàn tay có nhiều nếp nhăn giao cắt.',
                        ],
                    ],
                    [
                        'heading' => 'Sự thật về quan niệm giàu có',
                        'paragraphs' => [
                            'Nhiều nội dung truyền miệng thổi phồng chỉ tay chữ M là dấu hiệu chắc chắn giàu sang. Thực tế, đây chỉ là một cấu hình nếp gấp phổ biến và thành công luôn đến từ năng lực, lựa chọn và nỗ lực thực tế.',
                        ],
                    ],
                ],
            ],
            'chi-tay-chu-x' => [
                'slug' => 'chi-tay-chu-x',
                'title' => 'Chỉ Tay Chữ X Là Gì? Vị Trí Giữa Trí Đạo & Tâm Đạo | Mây Hẹn',
                'meta_description' => 'Phân tích chỉ tay chữ X ở vùng tứ giác giữa đường trí đạo và tâm đạo theo tài liệu cổ điển và giới hạn nhận diện qua ảnh 2D.',
                'h1' => 'Chỉ Tay Chữ X — Nhận Diện & Diễn Giải Văn Hóa',
                'intro' => 'Dấu hiệu chữ X thường được nhắc tới khi có hai nét cắt nhau độc lập nằm gọn trong khoảng tứ giác giữa đường Trí đạo và đường Tâm đạo (thường gọi là Thập Tự Thần Bí trong sách phương Tây cổ).',
                'sections' => [
                    [
                        'heading' => 'Phân biệt chữ X thực sự với nếp gấp chồng chéo',
                        'paragraphs' => [
                            'Trên ảnh chụp thực tế, các nhánh phụ hoặc nếp da nhỏ rất dễ tạo ảo giác giao cắt. Do đó cần ánh sáng đều và độ nét cao; nếu vùng trung tâm mờ, hệ thống giữ nguyên trạng thái chưa xác định.',
                        ],
                    ],
                ],
            ],
            'chi-tay-hon-nhan' => [
                'slug' => 'chi-tay-hon-nhan',
                'title' => 'Đường Chỉ Tay Hôn Nhân & Tình Duyên — Vị Trí & Giới Hạn | Mây Hẹn',
                'meta_description' => 'Tìm hiểu đường hôn nhân ở cạnh bàn tay dưới ngón út, lý do ảnh chụp thẳng khó thấy rõ và góc nhìn lành mạnh về tình yêu, hôn nhân.',
                'h1' => 'Đường Chỉ Tay Hôn Nhân & Tình Duyên',
                'intro' => 'Đường hôn nhân (đường gắn kết) là các nếp gấp ngang ngắn nằm ở mép ngoài cạnh bàn tay, ngay phía dưới gốc ngón út và phía trên đường Tâm đạo.',
                'sections' => [
                    [
                        'heading' => 'Vì sao ảnh chụp chính diện thường không thấy rõ đường này?',
                        'paragraphs' => [
                            'Vì đường này nằm uốn cong sang mép cạnh bên của bàn tay, một bức ảnh chụp thẳng lòng bàn tay thường không thể hiện trọn vẹn số lượng hay độ dài của chúng. Mây Hẹn luôn thông báo minh bạch khi thiếu góc nhìn thay vì bịa đặt.',
                        ],
                    ],
                    [
                        'heading' => 'Không đếm đường để dự đoán số lần kết hôn hay ly hôn',
                        'paragraphs' => [
                            'Hạnh phúc gia đình được vun đắp từ sự tôn trọng, lắng nghe và trách nhiệm giữa hai người. Mây Hẹn tuyệt đối không dự đoán năm kết hôn, số lần lập gia đình hay nguy cơ tan vỡ từ các nếp da cạnh tay.',
                        ],
                    ],
                ],
            ],
        ];
    }
}
