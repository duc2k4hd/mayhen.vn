<?php

/*
|--------------------------------------------------------------------------
| Danh mục tính năng bật/tắt theo gói
|--------------------------------------------------------------------------
| 'tier'        : gói tối thiểu MẶC ĐỊNH. Admin đổi được ở /admin/plans (lưu trong platform_settings).
| 'controllers' : controller (App\Http\Controllers\Client, bỏ đuôi "Controller") bị middleware khóa.
|                 'only' = chỉ khóa các method này; 'except' = method để mở.
|                 Để rỗng = tính năng được service/controller tự hỏi App\Services\FeatureAccess.
| 'override'    : khóa quyền lợi admin cấp/thu hồi riêng cho một thiệp (custom_config.entitlement_overrides).
| Quyền lợi dạng số lượng (lượt AI, số thiệp, dung lượng...) không nằm ở đây.
*/

return [
    'enforce' => filter_var(env('PLAN_LOCK', true), FILTER_VALIDATE_BOOL),

    'groups' => [
        'design' => 'Tạo & tùy biến thiệp',
        'guest' => 'Khách mời & RSVP',
        'event' => 'Vận hành ngày cưới',
        'memory' => 'Ấn phẩm & kỷ niệm',
        'tech' => 'Kỹ thuật',
        'tools' => 'Công cụ văn hóa',
    ],

    'features' => [
        // ── Tạo & tùy biến thiệp ──
        'ai_studio' => ['group' => 'design', 'tier' => 'plus', 'label' => 'Tạo Thiệp Tự Động bằng AI', 'controllers' => []],
        'paper_scan' => ['group' => 'design', 'tier' => 'plus', 'label' => 'Quét thiệp giấy', 'controllers' => ['PaperInvitationScan' => []]],
        'ceremony_fork' => ['group' => 'design', 'tier' => 'plus', 'label' => 'Tách thiệp Nhà Trai / Nhà Gái', 'override' => 'multi_family_invitations', 'controllers' => ['CeremonyFork' => []]],
        'multi_event' => ['group' => 'design', 'tier' => 'plus', 'label' => 'Quản lý đa sự kiện', 'controllers' => ['WeddingEvent' => ['except' => ['apiEvents']]]],
        'smart_groups' => ['group' => 'design', 'tier' => 'plus', 'label' => 'Lời ngỏ theo nhóm khách', 'controllers' => ['SmartGroupInvitation' => [], 'InvitationPersonaStudio' => []]],
        'wax_seal' => ['group' => 'design', 'tier' => 'plus', 'label' => 'Tem sáp hoàng gia', 'controllers' => ['WeddingWaxSeal' => []]],
        'music_upload' => ['group' => 'design', 'tier' => 'plus', 'label' => 'Tải nhạc MP3 riêng', 'override' => 'background_music', 'controllers' => ['WeddingMusic' => ['only' => ['upload']]]],
        // Thiệp dưới gói này hiện logo và lời giới thiệu Mây Hẹn ở cuối (components/brand-credit).
        'remove_branding' => ['group' => 'design', 'tier' => 'plus', 'label' => 'Bỏ logo Mây Hẹn trên thiệp', 'override' => 'remove_branding', 'controllers' => []],
        'multilingual' => ['group' => 'design', 'tier' => 'pro', 'label' => 'Thiệp đa ngôn ngữ', 'controllers' => ['MultilingualStudio' => [], 'MultilingualInvitation' => []]],

        // ── Khách mời & RSVP ──
        'gentle_reminder' => ['group' => 'guest', 'tier' => 'plus', 'label' => 'Nhắc hẹn RSVP', 'controllers' => ['GentleReminder' => []]],
        'rsvp_survey' => ['group' => 'guest', 'tier' => 'plus', 'label' => 'Hạn chót RSVP & khảo sát suất ăn, xe đón', 'controllers' => ['RsvpEnforcement' => [], 'HouseholdRsvp' => []]],
        'duplicate_guest' => ['group' => 'guest', 'tier' => 'plus', 'label' => 'Lọc trùng khách & lịch sử RSVP', 'controllers' => ['DuplicateGuest' => [], 'RsvpChangeHistory' => []]],
        'family_portal' => ['group' => 'guest', 'tier' => 'plus', 'label' => 'Cổng Gia Đình Hai Bên', 'controllers' => ['FamilyPortal' => ['except' => ['logout']]]],
        'broadcast' => ['group' => 'guest', 'tier' => 'plus', 'label' => 'Thông báo khẩn & dời lịch cưới', 'controllers' => ['WeddingBroadcast' => [], 'WeddingReschedule' => []]],

        // ── Vận hành ngày cưới ──
        'slideshow' => ['group' => 'event', 'tier' => 'plus', 'label' => 'Slide trình chiếu 16:9', 'controllers' => []],
        'video_1080p' => ['group' => 'event', 'tier' => 'plus', 'label' => 'Xuất video Full HD 1080p', 'requires' => 'slideshow', 'controllers' => []],
        'video_4k' => ['group' => 'event', 'tier' => 'pro', 'label' => 'Xuất video 4K', 'requires' => 'slideshow', 'controllers' => []],
        'seating' => ['group' => 'event', 'tier' => 'plus', 'label' => 'Sơ đồ bàn tiệc', 'controllers' => ['SeatingPlanner' => []]],
        'table_finder' => ['group' => 'event', 'tier' => 'plus', 'label' => 'Khách tự tra cứu bàn tiệc', 'controllers' => ['GuestTableFinder' => []]],
        'metaverse' => ['group' => 'event', 'tier' => 'pro', 'label' => 'Đám Cưới Online 3D', 'controllers' => []],
        'live_coordination' => ['group' => 'event', 'tier' => 'pro', 'label' => 'Bảng điều phối ngày cưới', 'controllers' => ['LiveCoordination' => []]],
        // Link check-in cá nhân và thẻ khách mời luôn mở để không làm khó khách đến dự.
        'checkin' => ['group' => 'event', 'tier' => 'pro', 'label' => 'Check-in QR lễ tân', 'controllers' => ['CheckIn' => ['except' => ['directScan', 'guestConcierge', 'downloadIcs']]]],
        'kiosk' => ['group' => 'event', 'tier' => 'pro', 'label' => 'Màn hình chào sảnh cưới', 'controllers' => ['VenueWelcomeKiosk' => []]],
        'live_wall' => ['group' => 'event', 'tier' => 'pro', 'label' => 'Live Wall trình chiếu', 'controllers' => ['LiveWall' => []]],
        'photo_drop' => ['group' => 'event', 'tier' => 'pro', 'label' => 'Photo Drop tại tiệc', 'override' => 'live_guest_photo_drop', 'controllers' => ['PhotoDrop' => []]],
        'signature_mosaic' => ['group' => 'event', 'tier' => 'pro', 'label' => 'Tranh Ký Tên Vàng', 'controllers' => ['SignatureArchive' => []]],
        'usher_tablet' => ['group' => 'event', 'tier' => 'pro', 'label' => 'Tablet điều phối chỗ ngồi', 'controllers' => ['TableCapacityWave' => []]],
        'last_minute_log' => ['group' => 'event', 'tier' => 'pro', 'label' => 'Nhật ký phát sinh giờ chót', 'controllers' => ['LastMinuteLog' => []]],
        'offline_pack' => ['group' => 'event', 'tier' => 'pro', 'label' => 'Gói dự phòng mất mạng', 'controllers' => ['EmergencyOfflinePack' => []]],

        // ── Ấn phẩm & kỷ niệm ──
        'stationery' => ['group' => 'memory', 'tier' => 'plus', 'label' => 'Bộ ấn phẩm & thẻ kẹp thiệp QR', 'controllers' => ['StationeryKit' => [], 'CompanionCard' => []]],
        'memory_vault' => ['group' => 'memory', 'tier' => 'plus', 'label' => 'Két kỷ niệm & sách kỷ yếu', 'controllers' => ['MemoryVault' => ['except' => ['purgeGuestPii']], 'WeddingKeepsake' => []]],
        'time_capsule' => ['group' => 'memory', 'tier' => 'pro', 'label' => 'Hộp Thời Gian', 'controllers' => ['TimeCapsule' => []]],
        'anniversary' => ['group' => 'memory', 'tier' => 'pro', 'label' => 'Nhắc hẹn kỷ niệm', 'controllers' => ['WeddingAnniversary' => []]],

        // ── Kỹ thuật ──
        'publish_diff' => ['group' => 'tech', 'tier' => 'plus', 'label' => 'So sánh & khôi phục bản thiệp', 'controllers' => ['PublishDiff' => []]],
        'analytics' => ['group' => 'tech', 'tier' => 'plus', 'label' => 'Thống kê lượt xem', 'controllers' => ['InvitationAnalytics' => []]],
        'custom_domain' => ['group' => 'tech', 'tier' => 'pro', 'label' => 'Tên miền riêng', 'override' => 'custom_domain', 'controllers' => ['CustomDomain' => []]],

        // ── Công cụ văn hóa ──
        'bazi_advanced' => ['group' => 'tools', 'tier' => 'plus', 'label' => 'Bát Tự nâng cao (giờ mặt trời, so sánh, tra ngược)', 'controllers' => []],
        'tarot_manual' => ['group' => 'tools', 'tier' => 'plus', 'label' => 'Tarot tự nhập lá bài', 'controllers' => []],
        'palm_export' => ['group' => 'tools', 'tier' => 'plus', 'label' => 'Xuất kết quả Xem Chỉ Tay', 'controllers' => []],
    ],
];
