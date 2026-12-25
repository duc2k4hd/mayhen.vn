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
    'presence_ttl_seconds' => (int) env('METAVERSE_PRESENCE_TTL_SECONDS', 25),
    'max_instance_capacity' => (int) env('METAVERSE_MAX_INSTANCE_CAPACITY', 300),
    'sync_per_ip_per_minute' => (int) env('METAVERSE_SYNC_PER_IP_PER_MINUTE', 12000),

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
    | Dịch vụ Trả Phí Bên Trong Đám Cưới 3D (TinoPay VietQR — Zero Frontend Trust)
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
    | Danh mục Nhân vật 3D Thực Tế (67-Bone Skinned GLB + Mocap)
    |--------------------------------------------------------------------------
    */
    'avatar_aliases' => [
        'lady_gown_champagne' => 'lady_tweed_cream_maxi',
        'female_aodai_crimson' => 'lady_silk_ivory_black_skirt',
        'male_aodai_emerald' => 'male_polo_black_cream',
        'elder_formal_silk' => 'male_shirt_white_black',
        'youth_modern_pastel' => 'lady_offshoulder_pink_skirt',
        'role_photographer' => 'male_polo_cream_indigo',
    ],

    'avatar_catalog' => [
        [
            'id' => 'lady_tweed_cream_maxi',
            'label' => 'Nữ Đầm Lụa Kem & Khoác Tweed',
            'category' => 'guest_female',
            'gender' => 'female',
            'accent' => '#e8d8be',
            'portrait_url' => '/assets/virtual-venues/avatars/portraits/lady_tweed_cream_maxi.webp',
            'glb_url' => '/assets/virtual-venues/avatars/lady_tweed_cream_maxi.glb',
            'description' => 'Đầm lụa kem dáng dài phối áo khoác tweed ngắn tay thanh lịch.',
            'default_colors' => ['outfit' => '#e8d8be', 'hair' => '#261c15', 'accent' => '#d4af37'],
        ],
        [
            'id' => 'lady_silk_ivory_black_skirt',
            'label' => 'Nữ Sơ Mi Lụa Trắng & Váy Dài Đen',
            'category' => 'guest_female',
            'gender' => 'female',
            'accent' => '#1c1b20',
            'portrait_url' => '/assets/virtual-venues/avatars/portraits/lady_silk_ivory_black_skirt.webp',
            'glb_url' => '/assets/virtual-venues/avatars/lady_silk_ivory_black_skirt.glb',
            'description' => 'Sơ mi lụa trắng ngọc trai tay dài kết hợp chân váy đen tôn dáng.',
            'default_colors' => ['outfit' => '#f8f5ee', 'hair' => '#18161a', 'accent' => '#1c1b20'],
        ],
        [
            'id' => 'lady_halter_ivory_maxi',
            'label' => 'Nữ Đầm Maxi Cổ Yếm Lụa Kem',
            'category' => 'guest_female',
            'gender' => 'female',
            'accent' => '#f4ebd9',
            'portrait_url' => '/assets/virtual-venues/avatars/portraits/lady_halter_ivory_maxi.webp',
            'glb_url' => '/assets/virtual-venues/avatars/lady_halter_ivory_maxi.glb',
            'description' => 'Đầm dạ tiệc cổ yếm xếp ly mềm mại, thướt tha như ngoài đời.',
            'default_colors' => ['outfit' => '#f4ebd9', 'hair' => '#18161a', 'accent' => '#c5a059'],
        ],
        [
            'id' => 'lady_black_peterpan_dress',
            'label' => 'Nữ Đầm Đen Cổ Lá Sen Trắng',
            'category' => 'guest_female',
            'gender' => 'female',
            'accent' => '#222228',
            'portrait_url' => '/assets/virtual-venues/avatars/portraits/lady_black_peterpan_dress.webp',
            'glb_url' => '/assets/virtual-venues/avatars/lady_black_peterpan_dress.glb',
            'description' => 'Đầm chữ A màu đen cổ lá sen trắng tiểu thư, giày búp bê Mary Jane.',
            'default_colors' => ['outfit' => '#1e1e24', 'hair' => '#1d1a19', 'accent' => '#f8f8f6'],
        ],
        [
            'id' => 'lady_lace_blouse_black_pants',
            'label' => 'Nữ Áo Ren Trắng & Quần Âu Đen',
            'category' => 'guest_female',
            'gender' => 'female',
            'accent' => '#33333c',
            'portrait_url' => '/assets/virtual-venues/avatars/portraits/lady_lace_blouse_black_pants.webp',
            'glb_url' => '/assets/virtual-venues/avatars/lady_lace_blouse_black_pants.glb',
            'description' => 'Áo ren trắng tay dài phối quần tây đen ống suông & cao gót trắng.',
            'default_colors' => ['outfit' => '#f7f4ec', 'hair' => '#2c1f19', 'accent' => '#1e1e24'],
        ],
        [
            'id' => 'lady_offshoulder_pink_skirt',
            'label' => 'Nữ Áo Trắng & Chân Váy Hồng Pastel',
            'category' => 'guest_female',
            'gender' => 'female',
            'accent' => '#eab0bf',
            'portrait_url' => '/assets/virtual-venues/avatars/portraits/lady_offshoulder_pink_skirt.webp',
            'glb_url' => '/assets/virtual-venues/avatars/lady_offshoulder_pink_skirt.glb',
            'description' => 'Phong cách trẻ trung ngọt ngào với chân váy hồng phấn và cao gót trắng.',
            'default_colors' => ['outfit' => '#eab0bf', 'hair' => '#1a181c', 'accent' => '#ffffff'],
        ],
        [
            'id' => 'lady_tweed_black_chanel',
            'label' => 'Nữ Set Tweed Đen Viền Ngọc Trai',
            'category' => 'guest_female',
            'gender' => 'female',
            'accent' => '#26262e',
            'portrait_url' => '/assets/virtual-venues/avatars/portraits/lady_tweed_black_chanel.webp',
            'glb_url' => '/assets/virtual-venues/avatars/lady_tweed_black_chanel.glb',
            'description' => 'Áo khoác tweed đen viền trắng ngọc trai sang trọng chuẩn tiểu thư.',
            'default_colors' => ['outfit' => '#222229', 'hair' => '#36261d', 'accent' => '#f5f2ea'],
        ],
        [
            'id' => 'lady_lace_cream_midi',
            'label' => 'Nữ Đầm Ren Kem Xòe Midi',
            'category' => 'guest_female',
            'gender' => 'female',
            'accent' => '#efe4cc',
            'portrait_url' => '/assets/virtual-venues/avatars/portraits/lady_lace_cream_midi.webp',
            'glb_url' => '/assets/virtual-venues/avatars/lady_lace_cream_midi.glb',
            'description' => 'Đầm ren kem dáng xòe midi cổ lá sen rộng dịu dàng, nữ tính.',
            'default_colors' => ['outfit' => '#efe4cc', 'hair' => '#422e20', 'accent' => '#d4af37'],
        ],
        [
            'id' => 'male_polo_black_cream',
            'label' => 'Nam Polo Đen & Quần Kaki Kem',
            'category' => 'guest_male',
            'gender' => 'male',
            'accent' => '#1c1c22',
            'portrait_url' => '/assets/virtual-venues/avatars/portraits/male_polo_black_cream.webp',
            'glb_url' => '/assets/virtual-venues/avatars/male_polo_black_cream.glb',
            'description' => 'Áo polo đen lịch lãm phối quần kaki kem & sneaker trắng hiện đại.',
            'default_colors' => ['outfit' => '#1c1c22', 'hair' => '#18161a', 'accent' => '#e8dec9'],
        ],
        [
            'id' => 'male_shirt_white_black',
            'label' => 'Nam Sơ Mi Trắng & Quần Tây Đen',
            'category' => 'guest_male',
            'gender' => 'male',
            'accent' => '#f5f5f7',
            'portrait_url' => '/assets/virtual-venues/avatars/portraits/male_shirt_white_black.webp',
            'glb_url' => '/assets/virtual-venues/avatars/male_shirt_white_black.glb',
            'description' => 'Sơ mi trắng cổ bẻ, thắt lưng da, quần tây đen & giày tây bảnh bao.',
            'default_colors' => ['outfit' => '#f5f5f7', 'hair' => '#1a181c', 'accent' => '#1c1c22'],
        ],
        [
            'id' => 'male_polo_cream_indigo',
            'label' => 'Nam Polo Kem & Quần Xanh Đậm',
            'category' => 'guest_male',
            'gender' => 'male',
            'accent' => '#e8dec9',
            'portrait_url' => '/assets/virtual-venues/avatars/portraits/male_polo_cream_indigo.webp',
            'glb_url' => '/assets/virtual-venues/avatars/male_polo_cream_indigo.glb',
            'description' => 'Polo kem sữa trẻ trung phối quần xanh indigo đậm và sneaker trắng.',
            'default_colors' => ['outfit' => '#e8dec9', 'hair' => '#261b16', 'accent' => '#1e3557'],
        ],
        [
            'id' => 'gentleman_vest_navy',
            'label' => 'Nam Vest 3 Mảnh Xanh Navy',
            'category' => 'guest_male',
            'gender' => 'male',
            'accent' => '#1e2f4d',
            'portrait_url' => '/assets/virtual-venues/avatars/portraits/gentleman_vest_navy.webp',
            'glb_url' => '/assets/virtual-venues/avatars/gentleman_vest_navy.glb',
            'description' => 'Vest cưới 3 mảnh xanh than, cà vạt đỏ rượu trang trọng cho tiệc gala.',
            'default_colors' => ['outfit' => '#1e2f4d', 'hair' => '#1a181c', 'accent' => '#d4af37'],
        ],
        [
            'id' => 'role_mc_host',
            'label' => 'MC Tuxedo Đỏ Rượu Hoàng Gia',
            'category' => 'role_mc',
            'gender' => 'male',
            'accent' => '#7f1d28',
            'portrait_url' => '/assets/virtual-venues/avatars/portraits/role_mc_host.webp',
            'glb_url' => '/assets/virtual-venues/avatars/role_mc_host.glb',
            'description' => 'Tuxedo đỏ rượu cài hoa hồng & nơ đen chuẩn MC dẫn lễ chuyên nghiệp.',
            'default_colors' => ['outfit' => '#7f1d28', 'hair' => '#18181b', 'accent' => '#eab308'],
        ],
        [
            'id' => 'role_bride_royal',
            'label' => 'Cô Dâu Váy Cưới Hoàng Gia',
            'category' => 'couple_bride',
            'gender' => 'female',
            'accent' => '#f8fafc',
            'portrait_url' => '/assets/virtual-venues/avatars/portraits/role_bride_royal.webp',
            'glb_url' => '/assets/virtual-venues/avatars/role_bride_royal.glb',
            'description' => 'Váy cưới satin trắng lộng lẫy cùng voan cưới trong suốt dành cho Cô Dâu.',
            'restricted_roles' => ['host', 'cohost'],
            'default_colors' => ['outfit' => '#ffffff', 'hair' => '#1f1612', 'accent' => '#f5d08a'],
        ],
        [
            'id' => 'role_groom_royal',
            'label' => 'Chú Rể Tuxedo Đen Hoàng Gia',
            'category' => 'couple_groom',
            'gender' => 'male',
            'accent' => '#111827',
            'portrait_url' => '/assets/virtual-venues/avatars/portraits/role_groom_royal.webp',
            'glb_url' => '/assets/virtual-venues/avatars/role_groom_royal.glb',
            'description' => 'Tuxedo đen hoàng gia, sơ mi trắng, nơ đen & hoa hồng cài áo cho Chú Rể.',
            'restricted_roles' => ['host', 'cohost'],
            'default_colors' => ['outfit' => '#111827', 'hair' => '#18181b', 'accent' => '#d4af37'],
        ],
    ],
];
