<?php

declare(strict_types=1);

return [
    // Giới hạn thời lượng & kích thước media
    'max_video_duration_seconds' => 60, // Video cưới dưới 1 phút (tối đa 60 giây)
    'max_video_size_kb' => 51200, // 50MB
    'max_photos_per_reel' => 6,
    'max_photo_size_kb' => 6144, // 6MB/ảnh

    // Hạn mức đăng Video hàng tháng
    // LƯU Ý: partner_stealth_cap là trần kỹ thuật bảo vệ hạ tầng — TUYỆT ĐỐI KHÔNG hiển thị ra UI/JSON/FAQ!
    'video_monthly_quotas' => [
        'free' => 0,
        'plus' => 10,
        'pro' => 30,
        'partner_stealth_cap' => 100,
    ],

    // Hạn mức đăng Reel Ảnh cưới hàng tháng (để cặp đôi & đối tác tự do khoe ảnh đẹp mà không bị spam)
    'photo_monthly_quotas' => [
        'free' => 10,
        'plus' => 30,
        'pro' => 60,
        'partner_stealth_cap' => 150,
    ],

    'feed_per_page' => 10,

    // Danh mục Khoảnh Khắc Cưới (/reels)
    'categories' => [
        'khoanh_khac' => [
            'label' => 'Khoảnh khắc cưới',
            'short' => 'Khoảnh khắc',
        ],
        'pre_wedding' => [
            'label' => 'Ảnh cưới & Pre-wedding',
            'short' => 'Ảnh cưới',
        ],
        'phong_su' => [
            'label' => 'Phóng sự cưới',
            'short' => 'Phóng sự',
        ],
        'trang_tri' => [
            'label' => 'Trang trí & Sảnh tiệc',
            'short' => 'Trang trí',
        ],
        'hau_truong' => [
            'label' => 'Bê tráp & Hậu trường',
            'short' => 'Hậu trường',
        ],
        'vay_cuoi' => [
            'label' => 'Váy cưới & Makeup',
            'short' => 'Váy & Makeup',
        ],
    ],
];
