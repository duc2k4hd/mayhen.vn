<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Chính sách Thời gian Hoạt động (72 giờ — Múi giờ Việt Nam)
    |--------------------------------------------------------------------------
    | Có thể điều chỉnh linh hoạt qua .env mà không cần sửa mã nguồn.
    */
    'timezone' => env('METAVERSE_TIMEZONE', 'Asia/Ho_Chi_Minh'),
    'open_day_offset' => (int) env('METAVERSE_OPEN_DAY_OFFSET', -1),
    'open_time' => env('METAVERSE_OPEN_TIME', '05:00'),
    'duration_hours' => (int) env('METAVERSE_DURATION_HOURS', 72),
    'ending_window_minutes' => (int) env('METAVERSE_ENDING_WINDOW_MINUTES', 60),
    'extend_on_late_create' => (bool) env('METAVERSE_EXTEND_ON_LATE_CREATE', false),

    /*
    |--------------------------------------------------------------------------
    | Tương thích Shared Hosting & Redis
    |--------------------------------------------------------------------------
    | Nếu hosting đã bật Redis (CACHE_STORE=redis hoặc METAVERSE_CACHE_STORE=redis),
    | toàn bộ khóa ghế (seat lock), JTI revocation và bộ đếm presence dùng Redis tức thì.
    | Nếu chạy trên Shared Hosting (file/database), hệ thống tự dùng cache lock an toàn.
    */
    'cache_store' => env('METAVERSE_CACHE_STORE', null),
    'seat_grace_seconds' => (int) env('METAVERSE_SEAT_GRACE_SECONDS', 120),
    'presence_ttl_seconds' => (int) env('METAVERSE_PRESENCE_TTL_SECONDS', 45),
    'max_instance_capacity' => (int) env('METAVERSE_MAX_INSTANCE_CAPACITY', 300),

    /*
    |--------------------------------------------------------------------------
    | Token & Bảo mật Phiên Khách mời
    |--------------------------------------------------------------------------
    */
    'jwt_secret' => env('METAVERSE_JWT_SECRET', null),
    'jwt_ttl_seconds' => (int) env('METAVERSE_JWT_TTL_SECONDS', 900),
    'refresh_ttl_hours' => (int) env('METAVERSE_REFRESH_TTL_HOURS', 76),

    /*
    |--------------------------------------------------------------------------
    | Tích hợp Tầng Realtime / Media Mở rộng (Giai đoạn 4-5)
    |--------------------------------------------------------------------------
    | Mặc định 'hosting_sync' chạy thuần trên Hosting (Laravel + Redis/DB Lock).
    | Khi kết nối VPS Go Game Server + LiveKit SFU, đổi driver sang 'distributed'.
    */
    'realtime' => [
        'driver' => env('METAVERSE_REALTIME_DRIVER', 'hosting_sync'),
        'ws_url' => env('METAVERSE_WS_URL', null),
        'livekit_url' => env('METAVERSE_LIVEKIT_URL', null),
        'livekit_api_key' => env('METAVERSE_LIVEKIT_API_KEY', null),
        'livekit_api_secret' => env('METAVERSE_LIVEKIT_API_SECRET', null),
    ],

    'default_venue_slug' => env('METAVERSE_DEFAULT_VENUE', 'royal-crimson-marquee-v1'),

    /*
    |--------------------------------------------------------------------------
    | Dịch vụ Trả Phí Bên Trong Đám Cưới 3D (SePay VietQR — Zero Frontend Trust)
    |--------------------------------------------------------------------------
    */
    'mc_defaults' => [
        'price_vnd' => 199000,
        'duration_seconds' => 180,
        'no_show_grace_seconds' => 60,
        'disconnect_freeze_seconds' => 45,
        'max_requeues' => 1,
        'checkout_ttl_minutes' => 10,
    ],

    'gift_catalog' => [
        [
            'type' => 'sky_lantern_wish',
            'label' => 'Đèn Trời & Lời Chúc Vàng 3D',
            'icon' => '🏮',
            'price_vnd' => 29000,
            'description' => 'Thả lời chúc phát sáng bay khắp đại sảnh và lưu vĩnh viễn trong Sổ Kỷ Niệm 3D.',
            'duration_seconds' => 20,
        ],
        [
            'type' => 'fireworks_royal',
            'label' => 'Pháo Hoa Hoàng Gia Toàn Bầu Trời',
            'icon' => '🎆',
            'price_vnd' => 49000,
            'description' => 'Bắn loạt pháo hoa 3D rực rỡ toàn bầu trời kèm vinh danh tên bạn trước toàn thể khách mời.',
            'duration_seconds' => 25,
        ],
        [
            'type' => 'champagne_tower_toast',
            'label' => 'Tháp Champagne & Pháo Điện Sân Khấu',
            'icon' => '🥂',
            'price_vnd' => 99000,
            'description' => 'Kích hoạt 4 máy pháo điện lạnh sân khấu cùng nghi thức nâng ly chúc phúc đôi uyên ương.',
            'duration_seconds' => 30,
        ],
        [
            'type' => 'led_shoutout',
            'label' => 'Vinh Danh Lên 2 Màn Hình LED 16:9',
            'icon' => '📺',
            'price_vnd' => 149000,
            'description' => 'Hiển thị trực tiếp tên và lời chúc của bạn trên 2 màn hình LED khổng lồ sân khấu trong 60 giây.',
            'duration_seconds' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Danh mục Nhân vật 3D Chuẩn Lễ Cưới Việt Nam
    |--------------------------------------------------------------------------
    */
    'avatar_catalog' => [
        [
            'id' => 'gentleman_vest_navy',
            'label' => 'Nam mặc Vest Lịch Lãm',
            'category' => 'guest_male',
            'gender' => 'male',
            'accent' => '#1e293b',
            'description' => 'Vest cưới sang trọng, phù hợp khách mời nam & đồng nghiệp.',
            'default_colors' => ['outfit' => '#1e293b', 'hair' => '#1c1917', 'accent' => '#d4af37'],
        ],
        [
            'id' => 'lady_gown_champagne',
            'label' => 'Nữ Váy Dạ Hội Champagne',
            'category' => 'guest_female',
            'gender' => 'female',
            'accent' => '#d6b48c',
            'description' => 'Đầm dự tiệc thanh lịch phong cách Quiet Luxury.',
            'default_colors' => ['outfit' => '#e8d5c4', 'hair' => '#261c15', 'accent' => '#c5a059'],
        ],
        [
            'id' => 'male_aodai_emerald',
            'label' => 'Nam Áo Dài Gấm Truyền Thống',
            'category' => 'traditional_male',
            'gender' => 'male',
            'accent' => '#1f5e43',
            'description' => 'Áo dài gấm cổ đứng trang trọng cho gia đình & họ hàng.',
            'default_colors' => ['outfit' => '#1f5e43', 'hair' => '#1c1917', 'accent' => '#d4af37'],
        ],
        [
            'id' => 'female_aodai_crimson',
            'label' => 'Nữ Áo Dài Lụa Đỏ Son',
            'category' => 'traditional_female',
            'gender' => 'female',
            'accent' => '#9b1c31',
            'description' => 'Áo dài lụa Việt Nam dịu dàng, nổi bật trong đại sảnh.',
            'default_colors' => ['outfit' => '#9b1c31', 'hair' => '#1c1917', 'accent' => '#f5d08a'],
        ],
        [
            'id' => 'elder_formal_silk',
            'label' => 'Trưởng Bối / Người Lớn Tuổi',
            'category' => 'elder',
            'gender' => 'neutral',
            'accent' => '#6b4f3a',
            'description' => 'Lễ phục nhung/lụa trang nghiêm dành cho bậc phụ huynh, trưởng bối.',
            'default_colors' => ['outfit' => '#5c3d2e', 'hair' => '#9ca3af', 'accent' => '#d4af37'],
        ],
        [
            'id' => 'youth_modern_pastel',
            'label' => 'Khách Trẻ Hiện Đại Pastel',
            'category' => 'youth',
            'gender' => 'neutral',
            'accent' => '#7c9082',
            'description' => 'Trang phục tiệc cưới trẻ trung cho hội bạn thân.',
            'default_colors' => ['outfit' => '#7c9082', 'hair' => '#2b211a', 'accent' => '#f3e5ab'],
        ],
        [
            'id' => 'role_mc_host',
            'label' => 'MC Sân Khấu Chuyên Nghiệp',
            'category' => 'role_mc',
            'gender' => 'male',
            'accent' => '#7f1d1d',
            'description' => 'Tuxedo sân khấu chuẩn người dẫn chương trình.',
            'default_colors' => ['outfit' => '#3f1116', 'hair' => '#18181b', 'accent' => '#eab308'],
        ],
        [
            'id' => 'role_photographer',
            'label' => 'Nhiếp Ảnh Gia Tiệc Cưới',
            'category' => 'role_staff',
            'gender' => 'male',
            'accent' => '#374151',
            'description' => 'Trang phục gọn nhẹ kèm dây đeo máy ảnh DSLR.',
            'default_colors' => ['outfit' => '#27272a', 'hair' => '#1c1917', 'accent' => '#d4af37'],
        ],
        [
            'id' => 'role_bride_royal',
            'label' => 'Cô Dâu Lễ Đường Hoàng Gia',
            'category' => 'couple_bride',
            'gender' => 'female',
            'accent' => '#f8fafc',
            'description' => 'Váy cưới trắng lộng lẫy dành riêng cho Cô Dâu / Chủ thiệp.',
            'restricted_roles' => ['host', 'cohost'],
            'default_colors' => ['outfit' => '#ffffff', 'hair' => '#1f1612', 'accent' => '#f5d08a'],
        ],
        [
            'id' => 'role_groom_royal',
            'label' => 'Chú Rể Tuxedo Hoàng Gia',
            'category' => 'couple_groom',
            'gender' => 'male',
            'accent' => '#111827',
            'description' => 'Tuxedo đen nơ vàng dành riêng cho Chú Rể / Chủ thiệp.',
            'restricted_roles' => ['host', 'cohost'],
            'default_colors' => ['outfit' => '#0f172a', 'hair' => '#18181b', 'accent' => '#d4af37'],
        ],
    ],
];
