<?php

declare(strict_types=1);

return [
    // Cơ chế giá & hạn mức đăng bài Cộng Đồng Mây Hẹn
    'post_fee_vnd' => 299000, // Legacy alias = gói Đối tác tháng 299k
    'partner_monthly_vnd' => 299000, // Gói Đối tác 299k/tháng: đăng không giới hạn bài + kèm 1 link web
    'partner_monthly_days' => 30,
    'single_no_link_vnd' => 10000, // Tài khoản miễn phí: 10k/bài (không kèm link web ngoài)
    'single_with_link_vnd' => 20000, // Tài khoản miễn phí: 20k/bài (kèm tối đa 1 link web an toàn)
    'quotas' => [
        'plus_monthly_posts' => 5, // Tài khoản Plus: 5 bài/tháng (kèm 1 link)
        'pro_monthly_posts' => 20, // Tài khoản Pro: 20 bài/tháng (kèm 1 link)
    ],
    'post_duration_days' => 30,
    'initial_featured_days' => 3,
    'checkout_ttl_minutes' => 30,
    'order_code_prefix' => 'MHPT', // Đơn bài lẻ 10k / 20k (khớp chuẩn TinoPay: MH + 8 hậu tố)
    'subscription_order_prefix' => 'MHSB', // Đơn đăng ký / gia hạn Gói Đối tác 299k/tháng (khớp chuẩn TinoPay: MH + 8 hậu tố)
    'max_images_per_post' => 12,
    'max_image_size_kb' => 6144,

    // Kiểm soát chống spam & bảo vệ DB khỏi DDoS tương tác
    'interaction_shield' => [
        'client_debounce_ms' => 2000, // Chỉ ghi DB 1 lần sau khi người dùng dừng thao tác 2s
        'server_write_cooldown_sec' => 1.5, // Chặn bot gọi liên tục bypass JS
        'share_dedupe_ttl_sec' => 900, // 15 phút (lọc trong Cache, 0 DB query khi spam)
        'impression_dedupe_ttl_sec' => 1800, // 30 phút (tránh spam F5 ghi DB)
        'comment_burst_cooldown_sec' => 3,
        'comment_duplicate_ttl_sec' => 60,
        'max_db_writes_per_minute' => 25,
    ],

    // Thuật toán hiển thị & chống lặp bài cũ (< 10%)
    'ranking' => [
        'default_per_page' => 12,
        'max_per_page' => 24,
        'max_seen_ratio' => 0.09, // Tuyệt đối dưới 10% bài đã xem khi còn nguồn bài mới
        'freshness_half_life_hours' => 36.0,
        'cold_start_impression_threshold' => 30,
        'cold_start_age_hours' => 36,
        'default_radius_km' => 50,
    ],

    // Danh mục bài đăng dịch vụ & tuyển dụng cưới hỏi
    'categories' => [
        'be_trap' => [
            'label' => 'Tìm Người Bê Tráp',
            'short' => 'Bê tráp',
            'description' => 'Tuyển đội hình nam thanh nữ tú bê tráp ăn hỏi, áo dài đồng phục theo khu vực.',
            'keywords' => ['bê tráp', 'be trap', 'đỡ tráp', 'do trap', 'ăn hỏi', 'an hoi', 'đội hình tráp', 'bưng quả', 'bung qua'],
        ],
        'rap_bat_dua' => [
            'label' => 'Thuê Rạp & Bát Đũa',
            'short' => 'Rạp & Bát đũa',
            'description' => 'Tìm đám cưới thuê rạp cưới, phông bạt, bàn ghế, bát đũa, cỗ cưới lưu động.',
            'keywords' => ['bát đũa', 'bat dua', 'rạp cưới', 'rap cuoi', 'nhà rạp', 'nha rap', 'bàn ghế', 'ban ghe', 'phông bạt', 'cỗ cưới', 'co cuoi', 'nấu cỗ', 'nau co'],
        ],
        'gia_tien' => [
            'label' => 'Trang Trí Gia Tiên',
            'short' => 'Gia tiên',
            'description' => 'Trang trí bàn thờ gia tiên, cổng hoa rồng phượng, tráp rồng phượng, backdrop.',
            'keywords' => ['gia tiên', 'gia tien', 'cổng hoa', 'cong hoa', 'tráp cưới', 'trap cuoi', 'rồng phượng', 'backdrop', 'hoa tươi'],
        ],
        'anh_phim' => [
            'label' => 'Chụp Ảnh & Quay Phim',
            'short' => 'Ảnh & Phim',
            'description' => 'Phóng sự cưới, pre-wedding, quay flycam, dựng highlight, thợ phụ ngày cưới.',
            'keywords' => ['chụp ảnh', 'chup anh', 'quay phim', 'phóng sự cưới', 'pre-wedding', 'studio', 'flycam', 'nhiếp ảnh', 'photographer'],
        ],
        'mc_am_thanh' => [
            'label' => 'MC, Âm Thanh & DJ',
            'short' => 'MC & Nhạc',
            'description' => 'MC dẫn lễ cưới song ngữ, ban nhạc acoustic, âm thanh ánh sáng, sân khấu, DJ.',
            'keywords' => ['mc', 'âm thanh', 'am thanh', 'ánh sáng', 'loa đài', 'loa dai', 'dj', 'ban nhạc', 'ca sĩ', 'sân khấu'],
        ],
        'xe_hoa' => [
            'label' => 'Xe Hoa & Đưa Đón',
            'short' => 'Xe hoa',
            'description' => 'Cho thuê xe dâu, xe 16–45 chỗ đưa đón hai họ, kết hoa xe cưới.',
            'keywords' => ['xe hoa', 'xe dâu', 'xe dau', 'xe cưới', 'xe cuoi', '16 chỗ', '29 chỗ', '45 chỗ', 'đưa đón'],
        ],
        'makeup_ao_cuoi' => [
            'label' => 'Makeup & Áo Cưới',
            'short' => 'Makeup & Váy',
            'description' => 'Trang điểm cô dâu, mẹ cô dâu, thuê váy cưới, áo dài cưới, vest chú rể.',
            'keywords' => ['makeup', 'trang điểm', 'trang diem', 'váy cưới', 'vay cuoi', 'áo dài', 'ao dai', 'vest', 'làm tóc'],
        ],
        'nha_hang_tiec' => [
            'label' => 'Nhà Hàng & Tiệc Cưới',
            'short' => 'Nhà hàng',
            'description' => 'Sảnh tiệc cưới, dịch vụ phục vụ bàn tiệc, lễ tân đón khách, Wedding Planner.',
            'keywords' => ['nhà hàng', 'nha hang', 'sảnh tiệc', 'sanh tiec', 'phục vụ bàn', 'lễ tân', 'wedding planner', 'tổ chức tiệc'],
        ],
        'dich_vu_khac' => [
            'label' => 'Dịch Vụ Cưới Khác',
            'short' => 'Khác',
            'description' => 'Thiệp cưới, quà cảm ơn, bánh cưới, nhân sự sự kiện và các nhu cầu hợp tác khác.',
            'keywords' => ['dịch vụ', 'hợp tác', 'tuyển dụng', 'cộng tác viên', 'thiệp cưới', 'bánh cưới', 'quà cưới'],
        ],
    ],

    'post_types' => [
        'hiring' => 'Tuyển nhân sự / Cộng tác',
        'service' => 'Cung cấp dịch vụ cưới',
        'need_partner' => 'Tìm đối tác / Chạy show',
        'promo' => 'Ưu đãi mùa cưới',
    ],

    'reactions' => [
        'like' => 'Thích',
        'love' => 'Yêu thích',
        'care' => 'Ủng hộ',
        'wow' => 'Ấn tượng',
    ],

    'report_reasons' => [
        'spam' => 'Tin rác / Đăng lặp bất thường',
        'scam' => 'Dấu hiệu lừa đảo / Sai thông tin',
        'inappropriate' => 'Nội dung phản cảm / Không phù hợp',
        'wrong_category' => 'Không liên quan đến cưới hỏi',
        'other' => 'Lý do khác',
    ],

    /*
    |--------------------------------------------------------------------------
    | 34 Đơn vị hành chính cấp tỉnh chính thức của Việt Nam (Nghị quyết 202/2025/QH15, từ 12/6/2025)
    | - 11 đơn vị giữ nguyên + 23 đơn vị hình thành sau sắp xếp/sáp nhập.
    | - Bao gồm đầy đủ tọa độ trung tâm, danh sách tỉnh cũ đã hợp nhất (`merged_from`) và từ khóa nhận diện (`aliases`).
    |--------------------------------------------------------------------------
    */
    'provinces' => [
        // --- Nhóm Thành phố lớn & Đô thị trọng điểm (Ưu tiên hiển thị nhanh) ---
        'ha-noi' => [
            'name' => 'TP. Hà Nội',
            'region' => 'north',
            'lat' => 21.0285,
            'lng' => 105.8542,
            'popular' => true,
            'merged_from' => [],
            'aliases' => ['ha noi', 'hà nội', 'thu do', 'thủ đô', 'cau giay', 'dong anh', 'ha dong'],
        ],
        'ho-chi-minh' => [
            'name' => 'TP. Hồ Chí Minh',
            'region' => 'south',
            'lat' => 10.8231,
            'lng' => 106.6297,
            'popular' => true,
            'merged_from' => ['Bình Dương', 'Bà Rịa - Vũng Tàu'],
            'aliases' => ['hcm', 'tphcm', 'sai gon', 'sài gòn', 'ho chi minh', 'binh duong', 'bình dương', 'thu dau mot', 'di an', 'thuan an', 'ba ria', 'vung tau', 'vũng tàu', 'ba ria vung tau', 'thu duc'],
        ],
        'hai-phong' => [
            'name' => 'TP. Hải Phòng',
            'region' => 'north',
            'lat' => 20.8449,
            'lng' => 106.6881,
            'popular' => true,
            'merged_from' => ['Hải Dương'],
            'aliases' => ['hai phong', 'hải phòng', 'hai duong', 'hải dương', 'chi linh'],
        ],
        'da-nang' => [
            'name' => 'TP. Đà Nẵng',
            'region' => 'central',
            'lat' => 16.0544,
            'lng' => 108.2022,
            'popular' => true,
            'merged_from' => ['Quảng Nam'],
            'aliases' => ['da nang', 'đà nẵng', 'quang nam', 'quảng nam', 'hoi an', 'hội an', 'tam ky'],
        ],
        'can-tho' => [
            'name' => 'TP. Cần Thơ',
            'region' => 'south',
            'lat' => 10.0452,
            'lng' => 105.7469,
            'popular' => true,
            'merged_from' => ['Hậu Giang', 'Sóc Trăng'],
            'aliases' => ['can tho', 'cần thơ', 'hau giang', 'hậu giang', 'vi thanh', 'soc trang', 'sóc trăng'],
        ],
        'hue' => [
            'name' => 'TP. Huế',
            'region' => 'central',
            'lat' => 16.4637,
            'lng' => 107.5909,
            'popular' => true,
            'merged_from' => [],
            'aliases' => ['hue', 'huế', 'tp hue', 'thua thien hue', 'thừa thiên huế'],
        ],
        'dong-nai' => [
            'name' => 'Đồng Nai',
            'region' => 'south',
            'lat' => 10.9574,
            'lng' => 106.8427,
            'popular' => true,
            'merged_from' => ['Bình Phước'],
            'aliases' => ['dong nai', 'đồng nai', 'bien hoa', 'biên hòa', 'long khanh', 'binh phuoc', 'bình phước', 'dong xoai'],
        ],
        'bac-ninh' => [
            'name' => 'Bắc Ninh',
            'region' => 'north',
            'lat' => 21.1861,
            'lng' => 106.0763,
            'popular' => true,
            'merged_from' => ['Bắc Giang'],
            'aliases' => ['bac ninh', 'bắc ninh', 'bac giang', 'bắc giang', 'tu son'],
        ],
        'quang-ninh' => [
            'name' => 'Quảng Ninh',
            'region' => 'north',
            'lat' => 20.9599,
            'lng' => 107.0425,
            'popular' => true,
            'merged_from' => [],
            'aliases' => ['quang ninh', 'quảng ninh', 'ha long', 'hạ long', 'cam pha', 'mong cai', 'uong bi'],
        ],
        'khanh-hoa' => [
            'name' => 'Khánh Hòa',
            'region' => 'central',
            'lat' => 12.2388,
            'lng' => 109.1967,
            'popular' => true,
            'merged_from' => ['Ninh Thuận'],
            'aliases' => ['khanh hoa', 'khánh hòa', 'nha trang', 'cam ranh', 'ninh thuan', 'ninh thuận', 'phan rang'],
        ],
        'nghe-an' => [
            'name' => 'Nghệ An',
            'region' => 'central',
            'lat' => 18.6796,
            'lng' => 105.6813,
            'popular' => true,
            'merged_from' => [],
            'aliases' => ['nghe an', 'nghệ an', 'tp vinh', 'cua lo'],
        ],
        'thanh-hoa' => [
            'name' => 'Thanh Hóa',
            'region' => 'central',
            'lat' => 19.8067,
            'lng' => 105.7852,
            'popular' => true,
            'merged_from' => [],
            'aliases' => ['thanh hoa', 'thanh hóa', 'sam son', 'bim son'],
        ],

        // --- Các tỉnh Miền Bắc còn lại ---
        'cao-bang' => [
            'name' => 'Cao Bằng',
            'region' => 'north',
            'lat' => 22.6667,
            'lng' => 106.2639,
            'merged_from' => [],
            'aliases' => ['cao bang', 'cao bằng'],
        ],
        'dien-bien' => [
            'name' => 'Điện Biên',
            'region' => 'north',
            'lat' => 21.3860,
            'lng' => 103.0230,
            'merged_from' => [],
            'aliases' => ['dien bien', 'điện biên', 'dien bien phu'],
        ],
        'hung-yen' => [
            'name' => 'Hưng Yên',
            'region' => 'north',
            'lat' => 20.6464,
            'lng' => 106.0511,
            'merged_from' => ['Thái Bình'],
            'aliases' => ['hung yen', 'hưng yên', 'thai binh', 'thái bình'],
        ],
        'lai-chau' => [
            'name' => 'Lai Châu',
            'region' => 'north',
            'lat' => 22.3864,
            'lng' => 103.4703,
            'merged_from' => [],
            'aliases' => ['lai chau', 'lai châu'],
        ],
        'lang-son' => [
            'name' => 'Lạng Sơn',
            'region' => 'north',
            'lat' => 21.8537,
            'lng' => 106.7615,
            'merged_from' => [],
            'aliases' => ['lang son', 'lạng sơn'],
        ],
        'lao-cai' => [
            'name' => 'Lào Cai',
            'region' => 'north',
            'lat' => 22.4856,
            'lng' => 103.9707,
            'merged_from' => ['Yên Bái'],
            'aliases' => ['lao cai', 'lào cai', 'sapa', 'sa pa', 'yen bai', 'yên bái'],
        ],
        'ninh-binh' => [
            'name' => 'Ninh Bình',
            'region' => 'north',
            'lat' => 20.2506,
            'lng' => 105.9745,
            'merged_from' => ['Hà Nam', 'Nam Định'],
            'aliases' => ['ninh binh', 'ninh bình', 'ha nam', 'hà nam', 'phu ly', 'nam dinh', 'nam định'],
        ],
        'phu-tho' => [
            'name' => 'Phú Thọ',
            'region' => 'north',
            'lat' => 21.3227,
            'lng' => 105.4020,
            'merged_from' => ['Vĩnh Phúc', 'Hòa Bình'],
            'aliases' => ['phu tho', 'phú thọ', 'viet tri', 'vinh phuc', 'vĩnh phúc', 'vinh yen', 'hoa binh', 'hòa bình'],
        ],
        'son-la' => [
            'name' => 'Sơn La',
            'region' => 'north',
            'lat' => 21.3256,
            'lng' => 103.9188,
            'merged_from' => [],
            'aliases' => ['son la', 'sơn la', 'moc chau'],
        ],
        'thai-nguyen' => [
            'name' => 'Thái Nguyên',
            'region' => 'north',
            'lat' => 21.5672,
            'lng' => 105.8252,
            'merged_from' => ['Bắc Kạn'],
            'aliases' => ['thai nguyen', 'thái nguyên', 'bac kan', 'bắc kạn'],
        ],
        'tuyen-quang' => [
            'name' => 'Tuyên Quang',
            'region' => 'north',
            'lat' => 21.8236,
            'lng' => 105.2142,
            'merged_from' => ['Hà Giang'],
            'aliases' => ['tuyen quang', 'tuyên quang', 'ha giang', 'hà giang'],
        ],

        // --- Các tỉnh Miền Trung & Tây Nguyên còn lại ---
        'dak-lak' => [
            'name' => 'Đắk Lắk',
            'region' => 'central',
            'lat' => 12.6667,
            'lng' => 108.0378,
            'merged_from' => ['Phú Yên'],
            'aliases' => ['dak lak', 'đắk lắk', 'buon ma thuot', 'phu yen', 'phú yên', 'tuy hoa'],
        ],
        'gia-lai' => [
            'name' => 'Gia Lai',
            'region' => 'central',
            'lat' => 13.9833,
            'lng' => 108.0000,
            'merged_from' => ['Bình Định'],
            'aliases' => ['gia lai', 'pleiku', 'binh dinh', 'bình định', 'quy nhon', 'quy nhơn'],
        ],
        'ha-tinh' => [
            'name' => 'Hà Tĩnh',
            'region' => 'central',
            'lat' => 18.3428,
            'lng' => 105.9057,
            'merged_from' => [],
            'aliases' => ['ha tinh', 'hà tĩnh'],
        ],
        'lam-dong' => [
            'name' => 'Lâm Đồng',
            'region' => 'central',
            'lat' => 11.9404,
            'lng' => 108.4583,
            'merged_from' => ['Đắk Nông', 'Bình Thuận'],
            'aliases' => ['lam dong', 'lâm đồng', 'da lat', 'đà lạt', 'bao loc', 'dak nong', 'đắk nông', 'gia nghia', 'binh thuan', 'bình thuận', 'phan thiet'],
        ],
        'quang-ngai' => [
            'name' => 'Quảng Ngãi',
            'region' => 'central',
            'lat' => 15.1214,
            'lng' => 108.8044,
            'merged_from' => ['Kon Tum'],
            'aliases' => ['quang ngai', 'quảng ngãi', 'kon tum'],
        ],
        'quang-tri' => [
            'name' => 'Quảng Trị',
            'region' => 'central',
            'lat' => 16.8163,
            'lng' => 107.1003,
            'merged_from' => ['Quảng Bình'],
            'aliases' => ['quang tri', 'quảng trị', 'dong ha', 'quang binh', 'quảng bình', 'dong hoi'],
        ],

        // --- Các tỉnh Miền Nam còn lại ---
        'an-giang' => [
            'name' => 'An Giang',
            'region' => 'south',
            'lat' => 10.3864,
            'lng' => 105.4352,
            'merged_from' => ['Kiên Giang'],
            'aliases' => ['an giang', 'long xuyen', 'chau doc', 'kien giang', 'kiên giang', 'rach gia', 'phu quoc', 'phú quốc'],
        ],
        'ca-mau' => [
            'name' => 'Cà Mau',
            'region' => 'south',
            'lat' => 9.1768,
            'lng' => 105.1524,
            'merged_from' => ['Bạc Liêu'],
            'aliases' => ['ca mau', 'cà mau', 'bac lieu', 'bạc liêu'],
        ],
        'dong-thap' => [
            'name' => 'Đồng Tháp',
            'region' => 'south',
            'lat' => 10.4563,
            'lng' => 105.6366,
            'merged_from' => ['Tiền Giang'],
            'aliases' => ['dong thap', 'đồng tháp', 'cao lanh', 'sa dec', 'tien giang', 'tiền giang', 'my tho'],
        ],
        'tay-ninh' => [
            'name' => 'Tây Ninh',
            'region' => 'south',
            'lat' => 11.3352,
            'lng' => 106.1099,
            'merged_from' => ['Long An'],
            'aliases' => ['tay ninh', 'tây ninh', 'long an', 'tan an'],
        ],
        'vinh-long' => [
            'name' => 'Vĩnh Long',
            'region' => 'south',
            'lat' => 10.2537,
            'lng' => 105.9722,
            'merged_from' => ['Bến Tre', 'Trà Vinh'],
            'aliases' => ['vinh long', 'vĩnh long', 'ben tre', 'bến tre', 'tra vinh', 'trà vinh'],
        ],
    ],

    // Ánh xạ tương thích ngược từ 30 mã tỉnh cũ trước sáp nhập 12/6/2025 sang đúng mã trong 34 đơn vị mới
    'legacy_province_map' => [
        'ha-giang' => 'tuyen-quang',
        'yen-bai' => 'lao-cai',
        'bac-kan' => 'thai-nguyen',
        'vinh-phuc' => 'phu-tho',
        'hoa-binh' => 'phu-tho',
        'bac-giang' => 'bac-ninh',
        'thai-binh' => 'hung-yen',
        'hai-duong' => 'hai-phong',
        'ha-nam' => 'ninh-binh',
        'nam-dinh' => 'ninh-binh',
        'thua-thien-hue' => 'hue',
        'quang-binh' => 'quang-tri',
        'quang-nam' => 'da-nang',
        'kon-tum' => 'quang-ngai',
        'binh-dinh' => 'gia-lai',
        'phu-yen' => 'dak-lak',
        'ninh-thuan' => 'khanh-hoa',
        'dak-nong' => 'lam-dong',
        'binh-thuan' => 'lam-dong',
        'binh-phuoc' => 'dong-nai',
        'binh-duong' => 'ho-chi-minh',
        'ba-ria-vung-tau' => 'ho-chi-minh',
        'long-an' => 'tay-ninh',
        'tien-giang' => 'dong-thap',
        'ben-tre' => 'vinh-long',
        'tra-vinh' => 'vinh-long',
        'kien-giang' => 'an-giang',
        'hau-giang' => 'can-tho',
        'soc-trang' => 'can-tho',
        'bac-lieu' => 'ca-mau',
    ],
];
