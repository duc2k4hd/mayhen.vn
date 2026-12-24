<?php

/*
|--------------------------------------------------------------------------
| Khóa tính năng theo gói — một nơi duy nhất, khớp với trang /bang-gia
|--------------------------------------------------------------------------
| Khóa = tên controller trong App\Http\Controllers\Client (bỏ đuôi "Controller").
| 'tier'   : gói tối thiểu (plus | pro).
| 'only'   : chỉ khóa các method này (để trống = cả controller).
| 'except' : method để mở (trang khách mời cần dùng, hoặc trang thiệp công khai gọi tới).
| Đổi ở đây thì sửa luôn Plan::DEFAULT_FEATURES và bảng so sánh trong pricing.blade.php.
*/

return [
    'enforce' => filter_var(env('PLAN_LOCK', true), FILTER_VALIDATE_BOOL),

    'features' => [
        // ── Plus ──
        'PaperInvitationScan' => ['tier' => 'plus', 'label' => 'Quét thiệp giấy'],
        'SeatingPlanner' => ['tier' => 'plus', 'label' => 'Sơ đồ bàn tiệc'],
        'GuestTableFinder' => ['tier' => 'plus', 'label' => 'Tra cứu bàn tiệc'],
        'FamilyPortal' => ['tier' => 'plus', 'label' => 'Cổng Gia Đình Hai Bên', 'except' => ['logout']],
        'CeremonyFork' => ['tier' => 'plus', 'label' => 'Tách thiệp Nhà Trai / Nhà Gái'],
        'WeddingEvent' => ['tier' => 'plus', 'label' => 'Quản lý đa sự kiện', 'except' => ['apiEvents']],
        'SmartGroupInvitation' => ['tier' => 'plus', 'label' => 'Thiệp theo nhóm khách'],
        'InvitationPersonaStudio' => ['tier' => 'plus', 'label' => 'Lời ngỏ theo nhóm khách'],
        'WeddingWaxSeal' => ['tier' => 'plus', 'label' => 'Tem sáp hoàng gia'],
        'WeddingMusic' => ['tier' => 'plus', 'label' => 'Tải nhạc MP3 riêng', 'only' => ['upload']],
        'GentleReminder' => ['tier' => 'plus', 'label' => 'Nhắc hẹn RSVP'],
        'RsvpEnforcement' => ['tier' => 'plus', 'label' => 'Hạn chót & khảo sát RSVP'],
        'HouseholdRsvp' => ['tier' => 'plus', 'label' => 'Tổng hợp bếp tiệc'],
        'DuplicateGuest' => ['tier' => 'plus', 'label' => 'Lọc trùng khách mời'],
        'RsvpChangeHistory' => ['tier' => 'plus', 'label' => 'Lịch sử RSVP'],
        'WeddingBroadcast' => ['tier' => 'plus', 'label' => 'Thông báo khẩn trên thiệp'],
        'WeddingReschedule' => ['tier' => 'plus', 'label' => 'Thông báo dời lịch cưới'],
        'StationeryKit' => ['tier' => 'plus', 'label' => 'Bộ ấn phẩm đồng bộ'],
        'CompanionCard' => ['tier' => 'plus', 'label' => 'Thẻ kẹp thiệp giấy QR'],
        'MemoryVault' => ['tier' => 'plus', 'label' => 'Két kỷ niệm & sách kỷ yếu', 'except' => ['purgeGuestPii']],
        'WeddingKeepsake' => ['tier' => 'plus', 'label' => 'Lưu giữ kỷ niệm'],
        'PublishDiff' => ['tier' => 'plus', 'label' => 'So sánh & khôi phục bản thiệp'],
        'InvitationAnalytics' => ['tier' => 'plus', 'label' => 'Thống kê lượt xem'],

        // ── Pro ──
        'CustomDomain' => ['tier' => 'pro', 'label' => 'Tên miền riêng', 'override' => 'custom_domain'],
        'MultilingualStudio' => ['tier' => 'pro', 'label' => 'Thiệp đa ngôn ngữ'],
        'MultilingualInvitation' => ['tier' => 'pro', 'label' => 'Thiệp đa ngôn ngữ'],
        'LiveCoordination' => ['tier' => 'pro', 'label' => 'Bảng điều phối ngày cưới'],
        'TableCapacityWave' => ['tier' => 'pro', 'label' => 'Điều phối chỗ ngồi tại tiệc'],
        // Link check-in cá nhân và thẻ khách mời luôn mở để không làm khó khách đến dự.
        'CheckIn' => ['tier' => 'pro', 'label' => 'Check-in QR lễ tân', 'except' => ['directScan', 'guestConcierge', 'downloadIcs']],
        'VenueWelcomeKiosk' => ['tier' => 'pro', 'label' => 'Màn hình chào sảnh cưới'],
        'LiveWall' => ['tier' => 'pro', 'label' => 'Live Wall trình chiếu'],
        'PhotoDrop' => ['tier' => 'pro', 'label' => 'Photo Drop tại tiệc', 'override' => 'live_guest_photo_drop'],
        'SignatureArchive' => ['tier' => 'pro', 'label' => 'Tranh Ký Tên Vàng'],
        'LastMinuteLog' => ['tier' => 'pro', 'label' => 'Nhật ký phát sinh giờ chót'],
        'EmergencyOfflinePack' => ['tier' => 'pro', 'label' => 'Gói dự phòng mất mạng'],
        'TimeCapsule' => ['tier' => 'pro', 'label' => 'Hộp Thời Gian'],
        'WeddingAnniversary' => ['tier' => 'pro', 'label' => 'Nhắc hẹn kỷ niệm'],
    ],
];
