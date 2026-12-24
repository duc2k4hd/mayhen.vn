@extends('client.layouts.invitation')

@php
    $slug = $slug ?? 'hanh-phuc-mang-ten-chung-minh';
    $isEmbed = !empty($isEmbed) || request()->boolean('embed') || in_array(request()->query('mode'), ['editor', 'showcase', 'home', 'preview_card', 'iframe']);
    $isPreview = request()->routeIs('templates.preview') || (!isset($wedding) && isset($template));
    $templateName = $template->name ?? 'Hạnh Phúc Mang Tên Chúng Mình';

    $data = $data ?? [];
    $extraData = $wedding->extra_data ?? [];
    foreach ($extraData as $key => $value) {
        if ($value === null && !in_array($key, ['gallery', 'timeline', 'dresscode_colors'], true) && !str_ends_with($key, '_url') && !str_ends_with($key, '_image')) {
            $extraData[$key] = '';
        }
    }

    // --- Hàm resolve asset an toàn tuyệt đối với fallback nội bộ (100% relative path chống CORS & 404) ---
    $resolveAsset = function (string $relativePath, ?string $overrideUrl = null) use ($slug): string {
        $cleanRelative = ltrim(preg_replace('#^/?mau-thiep/[^/]+/assets/#', '', $relativePath), '/');
        $cleanRelative = ltrim(preg_replace('#^assets/#', '', $cleanRelative), '/');
        $fallbackUrl   = "/mau-thiep/{$slug}/assets/{$cleanRelative}";

        $override = trim((string) ($overrideUrl ?? ''));
        if (str_starts_with($override, 'blob:')) {
            return $fallbackUrl;
        }
        if (!empty($override)) {
            if (str_starts_with($override, 'data:')) {
                return safe_data_image($override) ?? $fallbackUrl;
            }
            // Trích xuất path nếu là link Storage hoặc Uploads (kể cả full URL chứa http/127.0.0.1/domain)
            if (preg_match('#/(storage|uploads)/(.+)$#', $override, $storageMatch)) {
                $storageRelative = $storageMatch[1] . '/' . $storageMatch[2];
                if (file_exists(public_path($storageRelative))) {
                    return '/' . $storageRelative;
                }
            }
            if (preg_match('#^/?(storage|uploads)/#', $override)) {
                $storageRelative = ltrim($override, '/');
                if (file_exists(public_path($storageRelative))) {
                    return '/' . $storageRelative;
                }
            }
            if (preg_match('#^https?://#', $override)) {
                return $override;
            }
            $cleanOverride = ltrim(preg_replace('#^/?mau-thiep/[^/]+/assets/#', '', $override), '/');
            $cleanOverride = ltrim(preg_replace('#^assets/#', '', $cleanOverride), '/');
            $localFile     = resource_path("views/client/invitations/{$slug}/assets/{$cleanOverride}");
            if (file_exists($localFile)) {
                return "/mau-thiep/{$slug}/assets/{$cleanOverride}";
            }
            return $fallbackUrl;
        }
        return $fallbackUrl;
    };

    // 1. Thông tin Đôi Uyên Ương & Loại Lễ
    $ceremonyType = $data['ceremony_type'] ?? ($extraData['ceremony_type'] ?? 'Lễ Thành Hôn');
    $groomName = $data['groom_name'] ?? ($wedding->groom_name ?? ($extraData['groom_name'] ?? 'Đình Sang'));
    $brideName = $data['bride_name'] ?? ($wedding->bride_name ?? ($extraData['bride_name'] ?? 'Hoài Thương'));
    $coupleNames = $data['couple_names'] ?? ($wedding->couple_names ?? ($extraData['couple_names'] ?? ($groomName . ' & ' . $brideName)));

    $invBrandName = \App\Models\PlatformSetting::getBrandName();
    $pageTitle = $isPreview 
        ? 'Xem thử: "' . $templateName . '" | ' . $invBrandName 
        : 'Thiệp mời cưới: "' . $groomName . ' & ' . $brideName . '" | ' . $invBrandName;

    $invConfig = is_array($invitation->custom_config ?? null) 
        ? $invitation->custom_config 
        : (json_decode((string) ($invitation->custom_config ?? '{}'), true) ?? []);
    $isCuratedSeven = isset($isCuratedSeven)
        ? (bool) $isCuratedSeven
        : (array_key_exists('is_curated_seven', $invConfig) ? (bool) $invConfig['is_curated_seven'] : ! empty($invConfig['is_curated']));

    // 2. Song Thân Hai Họ & Địa Chỉ Tư Gia
    $groomFather = $data['groom_father'] ?? ($extraData['groom_father'] ?? ($wedding->groom_parents ?? 'Nguyễn Đắc Cường'));
    $groomMother = $data['groom_mother'] ?? ($extraData['groom_mother'] ?? 'Đặng Thị Hương');
    $groomParentsAddress = $data['groom_parents_address'] ?? ($extraData['groom_parents_address'] ?? 'TDP Nhân Sơn, Yên Nghĩa, Hà Nội');

    $brideFather = $data['bride_father'] ?? ($extraData['bride_father'] ?? ($wedding->bride_parents ?? 'Nguyễn Đức Trí'));
    $brideMother = $data['bride_mother'] ?? ($extraData['bride_mother'] ?? 'Bùi Thị Tầm');
    $brideParentsAddress = $data['bride_parents_address'] ?? ($extraData['bride_parents_address'] ?? 'Tổ 5 Quang Lãm, Phú Lương, Hà Đông, Hà Nội');

    // 3. Thời Gian & Lịch Cưới
    $weddingDateDigits = $data['wedding_date_digits'] ?? ($extraData['wedding_date_digits'] ?? '22.11.2026');
    $weddingDay = $data['wedding_day'] ?? ($extraData['wedding_day'] ?? '22');
    $weddingMonth = $data['wedding_month'] ?? ($extraData['wedding_month'] ?? '11');
    $weddingYear = $data['wedding_year'] ?? ($extraData['wedding_year'] ?? '2026');
    $calendarMonthYear = $data['calendar_month_year'] ?? ($extraData['calendar_month_year'] ?? "Tháng {$weddingMonth}/{$weddingYear}");
    if (isset($wedding->wedding_date)) {
        $weddingDate = \Carbon\Carbon::parse($wedding->wedding_date);
        $weddingDateDigits = $weddingDate->format('d.m.Y');
        $weddingDay = $weddingDate->format('d');
        $weddingMonth = $weddingDate->format('m');
        $weddingYear = $weddingDate->format('Y');
        $calendarMonthYear = "Tháng {$weddingMonth}/{$weddingYear}";
    }

    $solarWeddingDate = checkdate((int) $weddingMonth, (int) $weddingDay, (int) $weddingYear)
        ? \Carbon\Carbon::create((int) $weddingYear, (int) $weddingMonth, (int) $weddingDay)
        : null;
    $weddingLunarDate = trim((string) ($data['wedding_lunar_date'] ?? ($extraData['wedding_lunar_date'] ?? '')))
        ?: ($solarWeddingDate ? '(' . \App\Support\VietnameseLunarLabel::fromSolarDate($solarWeddingDate, 'Tức ') . ')' : '');

    // 4. Lễ Ăn Hỏi & Lễ Thành Hôn
    $engagementTime = $data['engagement_time'] ?? ($extraData['engagement_time'] ?? '08:00');
    // Ngày ăn hỏi: ngày đã lưu (trong tháng cưới), nếu không thì trước ngày cưới 1 ngày.
    $storedEngagementDay = $data['engagement_day'] ?? ($extraData['engagement_day'] ?? null);
    $engagementDate = $solarWeddingDate?->copy()->subDay();
    if (checkdate((int) $weddingMonth, (int) $storedEngagementDay, (int) $weddingYear)) {
        $engagementDate = \Carbon\Carbon::create((int) $weddingYear, (int) $weddingMonth, (int) $storedEngagementDay);
    }
    $engagementDay = $storedEngagementDay ?? $engagementDate?->format('d');
    $engagementLunar = trim((string) ($data['engagement_lunar_date'] ?? ($extraData['engagement_lunar_date'] ?? '')))
        ?: ($engagementDate ? '(' . \App\Support\VietnameseLunarLabel::fromSolarDate($engagementDate, 'Tức ') . ')' : '');
    $engagementVenue = $data['engagement_venue'] ?? ($extraData['engagement_venue'] ?? 'Tư Gia Nhà Gái');

    $ceremonyTime = $data['ceremony_time'] ?? ($extraData['ceremony_time'] ?? '13:00');
    $ceremonyLunar = trim((string) ($data['ceremony_lunar_date'] ?? ($extraData['ceremony_lunar_date'] ?? ''))) ?: $weddingLunarDate;
    $ceremonyVenue = $data['ceremony_venue'] ?? ($extraData['ceremony_venue'] ?? 'Tư Gia Nhà Trai');

    // 5. Tiệc Cưới Hai Bên & Địa Điểm
    $bridePartyTime = $data['bride_party_time'] ?? ($extraData['bride_party_time'] ?? '16:30');
    $bridePartyVenue = $data['bride_party_venue'] ?? ($extraData['bride_party_venue'] ?? 'Nhà Văn Hóa Tổ 5 Quang Lãm');
    $bridePartyAddress = $data['bride_party_address'] ?? ($extraData['bride_party_address'] ?? 'Phường Phú Lương, Quận Hà Đông, TP. Hà Nội');
    $bridePartyMapUrl = $data['bride_party_map_url'] ?? ($extraData['bride_party_map_url'] ?? '#map-nha-gai');

    $partyTime = $data['party_time'] ?? ($extraData['party_time'] ?? '17:30');
    $partyVenue = $data['party_venue'] ?? ($extraData['party_venue'] ?? 'Nhà Văn Hóa Tổ 6 Nhân Đạo');
    $eventPartyAddress = $data['event_party_address'] ?? ($extraData['event_party_address'] ?? 'TDP Nhân Sơn, Phường Yên Nghĩa, TP. Hà Nội');
    $partyMapUrl = $data['party_map_url'] ?? ($extraData['party_map_url'] ?? 'https://maps.google.com/?q=' . urlencode($partyVenue . ' ' . $eventPartyAddress));
    $partyMapEmbedUrl = 'https://maps.google.com/maps?q=' . urlencode($partyVenue . ', ' . $eventPartyAddress) . '&t=&z=15&ie=UTF8&iwloc=&output=embed';
    // Liên kết người dùng nhập được ưu tiên; giá trị neo mẫu (#...) thì dựng từ địa điểm hiện tại
    if ($partyMapUrl === '' || str_starts_with((string) $partyMapUrl, '#')) {
        $partyMapUrl = 'https://maps.google.com/?q=' . urlencode($partyVenue . ', ' . $eventPartyAddress);
    }
    if ($bridePartyMapUrl === '' || str_starts_with((string) $bridePartyMapUrl, '#')) {
        $bridePartyMapUrl = 'https://maps.google.com/?q=' . urlencode($bridePartyVenue . ', ' . $bridePartyAddress);
    }

    // 6. Lời Ngỏ, Câu Chuyện & Bio
    $loveQuote = $data['couple_quote'] ?? ($extraData['couple_quote'] ?? ($data['love_quote'] ?? ($extraData['love_quote'] ?? '“Hôn nhân là chuyện cả đời, Yêu người vừa ý, cưới người mình thương”')));
    $storyTitle = $data['story_title'] ?? ($extraData['story_title'] ?? 'Chuyện Tình Yêu');
    $storySubtitle = $data['story_subtitle'] ?? ($extraData['story_subtitle'] ?? 'Hạnh Phúc Mang Tên Chúng Mình');
    $storyContent = $data['story_content'] ?? ($extraData['story_content'] ?? 'Biết ơn vì đã tìm thấy nhau giữa thế giới bao la. Cùng nhau chúng ta đi qua những năm tháng tuổi trẻ, và hôm nay bước vào cánh cửa hôn nhân rạng rỡ và hạnh phúc trọn vẹn nhất.');

    if (! empty($personaMessage)) {
        $storyTitle = $personaMessage['title'] ?? $storyTitle;
        $storySubtitle = $personaMessage['subtitle'] ?? $storySubtitle;
        $storyContent = $personaMessage['content'] ?? $storyContent;
    }

    $groomBio = $data['groom_bio'] ?? ($extraData['groom_bio'] ?? 'Biết ơn Em về tất cả. Nguyện bên Em qua muôn nẻo đường phía trước, mình đồng hành cùng nhau đến mãi mãi về sau.');
    $brideBio = $data['bride_bio'] ?? ($extraData['bride_bio'] ?? 'Hành trình trưởng thành của em thật đẹp khi có sự xuất hiện của Anh. Cùng nhau chúng ta khám phá thế giới kỳ diệu này anh nhé.');

    // 7. Lịch Trình Buổi Tiệc (Timeline mốc chuẩn hóa)
    $defaultTimeline = [
        ['time' => '17:30', 'title' => 'Đón khách'],
        ['time' => '18:00', 'title' => 'Cử hành hôn lễ'],
        ['time' => '18:30', 'title' => 'Khai tiệc'],
        ['time' => '20:00', 'title' => 'Giao lưu & chụp ảnh'],
    ];
    $rawTimeline = $extraData['timeline'] ?? ($wedding->extra_data['timeline'] ?? ($data['timeline'] ?? []));
    $timelineList = is_array($rawTimeline) && count($rawTimeline) > 0 ? array_values($rawTimeline) : $defaultTimeline;
    foreach ($timelineList as $tIdx => $tVal) {
        $timelineList[$tIdx]['time'] = $tVal['time'] ?? ($data["timeline.{$tIdx}.time"] ?? ($defaultTimeline[$tIdx]['time'] ?? ''));
        $timelineList[$tIdx]['title'] = $tVal['title'] ?? ($tVal['desc'] ?? ($data["timeline.{$tIdx}.title"] ?? ($defaultTimeline[$tIdx]['title'] ?? '')));
    }

    // 8. Quy Định Trang Phục (Dresscode)
    $rawDresscodeColors = $extraData['dresscode_colors'] ?? ($data['dresscode_colors'] ?? '#a8b8a3,#233628,#c5a059,#f8f6f0');
    $dresscodeColors = is_array($rawDresscodeColors) ? $rawDresscodeColors : array_map('trim', explode(',', $rawDresscodeColors));
    $dresscodeColorNames = [
        '#a8b8a3' => 'Xanh Sage',
        '#233628' => 'Xanh Rừng Đậm',
        '#c5a059' => 'Vàng Cổ Điển',
        '#f8f6f0' => 'Kem Ấm Áp',
        '#ffffff' => 'Trắng Tinh Khôi',
        '#1f1d1a' => 'Charcoal',
    ];
    $dresscodeNote = $extraData['dresscode_note'] ?? ($data['dresscode_note'] ?? 'Khuyến khích trang phục màu xanh lá nhã nhặn hoặc tông màu ấm áp để buổi tiệc thêm phần đồng điệu và trang trọng.');

    // 9. Album 10 Ảnh Cưới Chuẩn Hóa
    $defaultGallery = [
        'gallery-1.webp', 'gallery-2.webp', 'gallery-3.webp', 'gallery-4.webp', 'gallery-5.webp',
        'gallery-6.webp', 'gallery-7.webp', 'gallery-8.webp', 'gallery-9.webp', 'gallery-10.webp',
    ];
    $rawGallery = $extraData['gallery'] ?? ($data['gallery'] ?? []);
    $gallery = [];
    for ($i = 0; $i < 10; $i++) {
        $defaultImg = $defaultGallery[$i] ?? 'gallery-1.webp';
        $userUpload = !empty($rawGallery[$i]) ? $rawGallery[$i] : ($data["gallery.{$i}"] ?? null);
        $gallery[] = $resolveAsset($defaultImg, $userUpload);
    }

    // 10. Mừng Cưới & Ngân Hàng
    $groomBankName = $extraData['groom_bank_name'] ?? ($data['groom_bank_name'] ?? 'Vietcombank');
    $groomBankAccount = $extraData['groom_bank_account'] ?? ($data['groom_bank_account'] ?? '0123456789');
    $groomAccountName = $extraData['groom_bank_owner'] ?? ($extraData['groom_account_name'] ?? ($data['groom_bank_owner'] ?? ($data['groom_account_name'] ?? ($data['groom_bank_holder'] ?? ($extraData['groom_bank_holder'] ?? 'HÀ VĂN KIÊN')))));

    $brideBankName = $extraData['bride_bank_name'] ?? ($data['bride_bank_name'] ?? 'Techcombank');
    $brideBankAccount = $extraData['bride_bank_account'] ?? ($data['bride_bank_account'] ?? '9876543210');
    $brideAccountName = $extraData['bride_bank_owner'] ?? ($extraData['bride_account_name'] ?? ($data['bride_bank_owner'] ?? ($data['bride_account_name'] ?? ($data['bride_bank_holder'] ?? ($extraData['bride_bank_holder'] ?? 'PHẠM THỊ XÔN')))));

    // 11. Ảnh Trưng Bày & Bộ Ba Ảnh Nghệ Thuật (Đồng bộ tuyệt đối với Admin Showcase)
    $heroPhotoUrl = $wedding->cover_photo_url ?? ($extraData['cover_photo_url'] ?? ($extraData['hero_photo_url'] ?? ($extraData['hero_cover_url'] ?? ($data['hero_photo_url'] ?? null))));
    $triptychLeftUrl = $extraData['triptych_left_url'] ?? ($data['triptych_left_url'] ?? ($extraData['story_photo_1'] ?? ($data['story_photo_1'] ?? null)));
    $triptychCenterUrl = $extraData['triptych_center_url'] ?? ($data['triptych_center_url'] ?? ($extraData['save_date_photo_url'] ?? ($data['save_date_photo_url'] ?? ($extraData['story_photo_2'] ?? ($data['story_photo_2'] ?? null)))));
    $triptychRightUrl = $extraData['triptych_right_url'] ?? ($data['triptych_right_url'] ?? ($extraData['story_photo_3'] ?? ($data['story_photo_3'] ?? null)));
    $saveDatePhotoUrl = $extraData['save_date_photo_url'] ?? ($data['save_date_photo_url'] ?? null);
    $couplePhotoUrl = $extraData['couple_photo_url'] ?? ($data['couple_photo_url'] ?? ($saveDatePhotoUrl ?? ($heroPhotoUrl ?? null)));
    $groomPhotoUrl = $wedding->groom_photo_url ?? ($extraData['groom_photo_url'] ?? ($data['groom_photo_url'] ?? null));
    $bridePhotoUrl = $wedding->bride_photo_url ?? ($extraData['bride_photo_url'] ?? ($data['bride_photo_url'] ?? null));
    $footerPhotoUrl = $extraData['footer_photo_url'] ?? ($data['footer_photo_url'] ?? ($couplePhotoUrl ?? ($heroPhotoUrl ?? null)));
    $groomQrRaw = $extraData['groom_qr_url'] ?? ($extraData['qr_groom_image'] ?? ($data['groom_qr_url'] ?? ($data['qr_groom_image'] ?? null)));
    $brideQrRaw = $extraData['bride_qr_url'] ?? ($extraData['qr_bride_image'] ?? ($data['bride_qr_url'] ?? ($data['qr_bride_image'] ?? null)));
    $groomQrUrl = \App\Services\VietQrService::resolveQrImage($groomQrRaw, $groomBankName, $groomBankAccount, 'Mung cuoi ' . $groomName, $resolveAsset('qr-groom.webp', $groomQrRaw), '0123456789');
    $brideQrUrl = \App\Services\VietQrService::resolveQrImage($brideQrRaw, $brideBankName, $brideBankAccount, 'Mung cuoi ' . $brideName, $resolveAsset('qr-bride.webp', $brideQrRaw), '9876543210');

    $musicUrl = $resolveAsset('music.mp3', $wedding->music_url ?? ($extraData['music_url'] ?? null));
    $sigEndpoint = (! $isPreview && isset($invitation) && $invitation->id) ? route('invitation.signature.save', $invitation->id) : '';

    // 12. Ending Lời Tri Ân Kết Thiệp
    $endingTitle = $extraData['thank_you_title'] ?? ($extraData['ending_title'] ?? ($data['thank_you_title'] ?? ($data['ending_title'] ?? 'THANK YOU')));
    $endingText = $extraData['thank_you_quote'] ?? ($extraData['ending_text'] ?? ($extraData['footer_thank_you_text'] ?? ($data['thank_you_quote'] ?? ($data['ending_text'] ?? 'Sự hiện diện và lời chúc phúc của bạn là niềm vinh hạnh lớn lao đối với gia đình chúng mình.'))));

    $guestName = isset($guest) && $guest ? $guest->name : request()->query('guest', request()->query('name', $invitation->guest_name ?? 'Quý Khách'));
    $guestSalutation = isset($guest) && $guest ? $guest->salutation : 'Kính mời';

    $cssVersion = file_exists(resource_path('views/client/invitations/hanh-phuc-mang-ten-chung-minh/styles.css'))
        ? filemtime(resource_path('views/client/invitations/hanh-phuc-mang-ten-chung-minh/styles.css'))
        : time();
    $jsVersion = file_exists(resource_path('views/client/invitations/hanh-phuc-mang-ten-chung-minh/script.js'))
        ? filemtime(resource_path('views/client/invitations/hanh-phuc-mang-ten-chung-minh/script.js'))
        : time();
@endphp

@push('styles')
    <link rel="stylesheet" href="{{ route('templates.asset', ['slug' => 'hanh-phuc-mang-ten-chung-minh', 'path' => 'styles.css']) }}?v={{ $cssVersion }}">
@endpush

@section('content')
<div class="mayhen_invitation_ladi_wraper mayhen_invitation_app {{ $isEmbed ? 'mayhen_invitation_is_embed' : '' }}" data-is-embed="{{ $isEmbed ? 'true' : 'false' }}" data-rsvp-endpoint="{{ $rsvpSubmitUrl ?? '' }}" data-signature-endpoint="{{ $sigEndpoint }}" data-guest-name="{{ $guestName }}">

    {{-- ==================== NÚT ĐĨA THAN NHẠC CỐ ĐỊNH GÓC TRÊN BÊN TRÁI ==================== --}}
    <div class="mayhen_invitation_music_dock" data-ignore-autoscroll="true">
        <button type="button" class="mayhen_invitation_music_btn" aria-label="Bật/Tắt nhạc nền" title="Bật/Tắt âm nhạc">
            <svg class="mayhen_invitation_music_icon" viewBox="0 0 24 24"><path d="M12 3v10.55c-.59-.34-1.27-.55-2-.55-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4V7h4V3h-6z"/></svg>
        </button>
    </div>

    {{-- ==================== MÀN MỞ THIỆP PHONG BÌ / CÁNH CỬA SONG HỶ ==================== --}}
    <div class="mayhen_invitation_opening {{ ($isEmbed || ($isCuratedSeven && request()->boolean('crafting'))) ? 'mayhen_invitation_opening--opened' : '' }}"
         style="{{ ($isEmbed || ($isCuratedSeven && request()->boolean('crafting'))) ? 'display: none !important;' : '' }}"
         aria-label="Màn hình mở thiệp">
        <div class="mayhen_invitation_door mayhen_invitation_door--left"></div>
        <div class="mayhen_invitation_door mayhen_invitation_door--right"></div>
        <div class="mayhen_invitation_opening_center">
            <span class="mayhen_invitation_opening_subtitle">Hạnh Phúc Mang Tên Chúng Mình</span>
            <h2 class="mayhen_invitation_opening_names" data-sync-target="couple_names">{{ $coupleNames }}</h2>
            <button type="button" class="mayhen_invitation_open_btn" aria-label="Chạm để mở thiệp">
                <span class="mayhen_invitation_wax_seal">
                    <img src="{{ $resolveAsset('wax-seal.svg') }}" alt="Tem sáp niêm phong {{ $invBrandName }}">
                    <span class="mayhen_invitation_wax_initials" data-mayhen-wax-monogram></span>
                </span>
                <span class="mayhen_invitation_open_hint">Chạm Để Mở Thiệp</span>
            </button>
        </div>
    </div>

    {{-- ==================== HIỆU ỨNG LÁ SAGE RƠI NHẸ 60FPS ==================== --}}
    <div class="mayhen_invitation_petals" aria-hidden="true">
        <span class="mayhen_invitation_petal"></span>
        <span class="mayhen_invitation_petal"></span>
        <span class="mayhen_invitation_petal"></span>
        <span class="mayhen_invitation_petal"></span>
        <span class="mayhen_invitation_petal"></span>
        <span class="mayhen_invitation_petal"></span>
    </div>

    {{-- ==================== SECTION 1: TRANG BÌA CHÍNH (HERO COVER) ==================== --}}
    <section class="mayhen_invitation_section mayhen_invitation_hero mayhen_invitation_hero--sage"
             data-mayhen-section="hero,couple"
             style="background-image: url('{{ $resolveAsset('bg-paper-sage.webp') }}');">
        <div class="mayhen_invitation_hero_card mayhen_invitation_reveal mayhen_invitation_visible">
            <span class="mayhen_invitation_corner mayhen_invitation_corner--tl"><img src="{{ $resolveAsset('floral-corner.svg') }}" alt=""></span>
            <span class="mayhen_invitation_corner mayhen_invitation_corner--tr"><img src="{{ $resolveAsset('floral-corner.svg') }}" alt=""></span>
            <span class="mayhen_invitation_corner mayhen_invitation_corner--bl"><img src="{{ $resolveAsset('floral-corner.svg') }}" alt=""></span>
            <span class="mayhen_invitation_corner mayhen_invitation_corner--br"><img src="{{ $resolveAsset('floral-corner.svg') }}" alt=""></span>

            <p class="mayhen_invitation_hero_badge" data-sync-target="ceremony_type">{{ $ceremonyType }}</p>
            <h1 class="mayhen_invitation_hero_couple" data-sync-target="couple_names">{{ $coupleNames }}</h1>

            <div class="mayhen_invitation_crest">
                <img src="{{ $resolveAsset('botanical-crest.svg') }}" alt="Hoa văn {{ $invBrandName }}">
            </div>

            <div class="mayhen_invitation_hero_frame mayhen_invitation_lightbox_trigger">
                <img src="{{ $resolveAsset('hero-couple.webp', $heroPhotoUrl) }}"
                     alt="{{ $coupleNames }}"
                     data-sync-target="hero_photo_url">
            </div>

            <div class="mayhen_invitation_hero_date_pill">
                <span data-sync-target="wedding_date_digits">{{ $weddingDateDigits }}</span>
            </div>
            <p class="mayhen_invitation_lunar_note" style="margin-top: 0.35rem; font-size: 0.8rem;" data-sync-target="wedding_lunar_date">{{ $weddingLunarDate }}</p>

            <div class="mayhen_invitation_scroll_cue" data-scroll-to=".mayhen_invitation_story">
                <span>Kéo Xuống Để Xem Chi Tiết Thiệp Cưới</span>
                <svg viewBox="0 0 24 24"><path d="M7.41 8.59L12 13.17l4.59-4.58L18 10l-6 6-6-6z"/></svg>
            </div>
        </div>
    </section>

    {{-- ==================== SECTION 2: LỜI NGỎ & CHUYỆN TÌNH YÊU (LOVE STORY & QUOTE) ==================== --}}
    <section class="mayhen_invitation_section mayhen_invitation_story"
             data-mayhen-section="story"
             style="background-image: url('{{ $resolveAsset('bg-paper-sage.webp') }}');">
        <div class="mayhen_invitation_section_header mayhen_invitation_reveal">
            <span class="mayhen_invitation_eyebrow" data-sync-target="story_subtitle">{{ $storySubtitle }}</span>
            <h2 class="mayhen_invitation_script_title" data-sync-target="story_title">{{ $storyTitle }}</h2>
            <div class="mayhen_invitation_divider">
                <img src="{{ $resolveAsset('divider-ornament.svg') }}" alt="">
            </div>
        </div>

        <blockquote class="mayhen_invitation_quote_box mayhen_invitation_reveal" data-sync-target="couple_quote">
            {{ $loveQuote }}
        </blockquote>

        <div class="mayhen_invitation_triptych mayhen_invitation_reveal">
            <div class="mayhen_invitation_triptych_item mayhen_invitation_lightbox_trigger">
                <img src="{{ $resolveAsset('story-1.webp', $triptychLeftUrl) }}" alt="Ảnh kỷ niệm 1" data-sync-target="triptych_left_url">
            </div>
            <div class="mayhen_invitation_triptych_item mayhen_invitation_triptych_item--center mayhen_invitation_lightbox_trigger">
                <img src="{{ $resolveAsset('story-2.webp', $triptychCenterUrl) }}" alt="Ảnh kỷ niệm 2" data-sync-target="triptych_center_url">
            </div>
            <div class="mayhen_invitation_triptych_item mayhen_invitation_lightbox_trigger">
                <img src="{{ $resolveAsset('story-3.webp', $triptychRightUrl) }}" alt="Ảnh kỷ niệm 3" data-sync-target="triptych_right_url">
            </div>
        </div>

        <p class="mayhen_invitation_story_content mayhen_invitation_reveal" data-sync-target="story_content" style="max-width: 420px; margin: 1.25rem auto 0; text-align: center; font-size: 0.88rem; line-height: 1.7; color: var(--mayhen-text-muted);">
            {{ $storyContent }}
        </p>
    </section>

    {{-- ==================== SECTION 3: SONG THÂN & ĐÔI UYÊN ƯƠNG (FAMILY & COUPLE) ==================== --}}
    <section class="mayhen_invitation_section mayhen_invitation_section--sage mayhen_invitation_family_section mayhen_invitation_parents"
             data-mayhen-section="parents,groom_family,bride_family">
        <div class="mayhen_invitation_section_header mayhen_invitation_reveal">
            <span class="mayhen_invitation_eyebrow">Song Thân Hai Họ</span>
            <h2 class="mayhen_invitation_title">Trân Trọng Thông Báo Hôn Lễ</h2>
            <div class="mayhen_invitation_divider">
                <img src="{{ $resolveAsset('divider-ornament.svg') }}" alt="">
            </div>
        </div>

        <div class="mayhen_invitation_family_grid">
            <div class="mayhen_invitation_family_card mayhen_invitation_reveal mayhen_invitation_reveal--left">
                <h3 class="mayhen_invitation_family_side">Nhà Trai</h3>
                <p class="mayhen_invitation_family_parent">Bố: <strong data-sync-target="groom_father">{{ $groomFather }}</strong></p>
                <p class="mayhen_invitation_family_parent">Mẹ: <strong data-sync-target="groom_mother">{{ $groomMother }}</strong></p>
                <p class="mayhen_invitation_family_parent" style="font-size: 0.78rem; color: var(--mayhen-text-muted); margin-top: 0.35rem;" data-sync-target="groom_parents_address">{{ $groomParentsAddress }}</p>
            </div>
            <div class="mayhen_invitation_family_card mayhen_invitation_reveal mayhen_invitation_reveal--right">
                <h3 class="mayhen_invitation_family_side">Nhà Gái</h3>
                <p class="mayhen_invitation_family_parent">Bố: <strong data-sync-target="bride_father">{{ $brideFather }}</strong></p>
                <p class="mayhen_invitation_family_parent">Mẹ: <strong data-sync-target="bride_mother">{{ $brideMother }}</strong></p>
                <p class="mayhen_invitation_family_parent" style="font-size: 0.78rem; color: var(--mayhen-text-muted); margin-top: 0.35rem;" data-sync-target="bride_parents_address">{{ $brideParentsAddress }}</p>
            </div>
        </div>

        <div class="mayhen_invitation_announce_box mayhen_invitation_reveal">
            <div class="mayhen_invitation_announce_names">
                <span class="mayhen_invitation_announce_name" data-sync-target="groom_name">{{ $groomName }}</span>
                <span class="mayhen_invitation_announce_amp">&amp;</span>
                <span class="mayhen_invitation_announce_name" data-sync-target="bride_name">{{ $brideName }}</span>
            </div>
            <div class="mayhen_invitation_banner_photo mayhen_invitation_lightbox_trigger">
                <img src="{{ $resolveAsset('banner-couple.webp', $couplePhotoUrl) }}"
                     alt="{{ $coupleNames }}"
                     data-sync-target="couple_photo_url">
            </div>
        </div>

        <div class="mayhen_invitation_couple_list">
            <div class="mayhen_invitation_couple_row mayhen_invitation_reveal mayhen_invitation_reveal--left">
                <div class="mayhen_invitation_couple_photo mayhen_invitation_lightbox_trigger">
                    <img src="{{ $resolveAsset('groom-portrait.webp', $groomPhotoUrl) }}"
                         alt="{{ $groomName }}"
                         data-sync-target="groom_photo_url">
                </div>
                <div class="mayhen_invitation_couple_info">
                    <span class="mayhen_invitation_couple_role">Chú Rể</span>
                    <h3 class="mayhen_invitation_couple_name" data-sync-target="groom_name">{{ $groomName }}</h3>
                    <p class="mayhen_invitation_couple_bio" data-sync-target="groom_bio">{{ $groomBio }}</p>
                </div>
            </div>

            <div class="mayhen_invitation_couple_row mayhen_invitation_couple_row--reverse mayhen_invitation_reveal mayhen_invitation_reveal--right">
                <div class="mayhen_invitation_couple_info">
                    <span class="mayhen_invitation_couple_role">Cô Dâu</span>
                    <h3 class="mayhen_invitation_couple_name" data-sync-target="bride_name">{{ $brideName }}</h3>
                    <p class="mayhen_invitation_couple_bio" data-sync-target="bride_bio">{{ $brideBio }}</p>
                </div>
                <div class="mayhen_invitation_couple_photo mayhen_invitation_lightbox_trigger">
                    <img src="{{ $resolveAsset('bride-portrait.webp', $bridePhotoUrl) }}"
                         alt="{{ $brideName }}"
                         data-sync-target="bride_photo_url">
                </div>
            </div>
        </div>
    </section>

    {{-- ==================== SECTION 4: ĐẾM NGƯỢC & LỊCH THÁNG (COUNTDOWN & CALENDAR) ==================== --}}
    <section class="mayhen_invitation_section mayhen_invitation_section--sage mayhen_invitation_calendar mayhen_invitation_countdown_calendar"
             data-mayhen-section="countdown_calendar">
        <div class="mayhen_invitation_section_header mayhen_invitation_reveal">
            <span class="mayhen_invitation_eyebrow">Ngày Chung Đôi</span>
            <h2 class="mayhen_invitation_title">Save The Date</h2>
            <div class="mayhen_invitation_divider">
                <img src="{{ $resolveAsset('divider-ornament.svg') }}" alt="">
            </div>
        </div>

        <div class="mayhen_invitation_calendar_card mayhen_invitation_reveal">
            <div class="mayhen_invitation_calendar_header">
                <h3 class="mayhen_invitation_calendar_month" data-sync-target="calendar_month_year">{{ $calendarMonthYear }}</h3>
            </div>
            <div class="mayhen_invitation_calendar_weekdays">
                <span>T2</span><span>T3</span><span>T4</span><span>T5</span><span>T6</span><span>T7</span><span>CN</span>
            </div>
            <div class="mayhen_invitation_calendar_grid"
                 data-sync-target="wedding_calendar"
                 data-wedding-year="{{ $weddingYear }}"
                 data-wedding-month="{{ $weddingMonth }}"
                 data-wedding-day="{{ $weddingDay }}">
                {{-- Được tự động điền và đồng bộ qua renderMayhenWeddingCalendar() --}}
            </div>
        </div>

        <div class="mayhen_invitation_countdown mayhen_invitation_reveal"
             data-wedding-target="{{ $weddingYear }}-{{ str_pad($weddingMonth, 2, '0', STR_PAD_LEFT) }}-{{ str_pad($weddingDay, 2, '0', STR_PAD_LEFT) }}T{{ preg_match('/^\d{1,2}:\d{2}$/', (string) ($extraData['event_target_time'] ?? $ceremonyTime)) ? str_pad((string) ($extraData['event_target_time'] ?? $ceremonyTime), 5, '0', STR_PAD_LEFT) : '13:00' }}:00+07:00">
            <div class="mayhen_invitation_countdown_box">
                <span class="mayhen_invitation_countdown_num" data-countdown-unit="days">00</span>
                <span class="mayhen_invitation_countdown_label">Ngày</span>
            </div>
            <div class="mayhen_invitation_countdown_box">
                <span class="mayhen_invitation_countdown_num" data-countdown-unit="hours">00</span>
                <span class="mayhen_invitation_countdown_label">Giờ</span>
            </div>
            <div class="mayhen_invitation_countdown_box">
                <span class="mayhen_invitation_countdown_num" data-countdown-unit="minutes">00</span>
                <span class="mayhen_invitation_countdown_label">Phút</span>
            </div>
            <div class="mayhen_invitation_countdown_box">
                <span class="mayhen_invitation_countdown_num" data-countdown-unit="seconds">00</span>
                <span class="mayhen_invitation_countdown_label">Giây</span>
            </div>
        </div>
    </section>

    {{-- ==================== SECTION 5: THÔNG TIN SỰ KIỆN, TIỆC CƯỚI & BẢN ĐỒ (EVENTS & MAPS) ==================== --}}
    <section class="mayhen_invitation_section mayhen_invitation_events"
             data-mayhen-section="events,wedding_event"
             style="background-image: url('{{ $resolveAsset('bg-paper-sage.webp') }}');">
        <div class="mayhen_invitation_section_header mayhen_invitation_reveal">
            <span class="mayhen_invitation_eyebrow">Save Our Joy</span>
            <h2 class="mayhen_invitation_script_title">Thư Mời Tiệc Cưới</h2>
            <div class="mayhen_invitation_divider">
                <img src="{{ $resolveAsset('divider-ornament.svg') }}" alt="">
            </div>
        </div>

        <div class="mayhen_invitation_guest_banner mayhen_invitation_reveal">
            <p class="mayhen_invitation_guest_title">Trân Trọng Kính Mời</p>
            <h3 class="mayhen_invitation_guest_name" data-sync-target="guest_name">{{ $guestName }}</h3>
            <p class="mayhen_invitation_guest_desc">Tới dự buổi tiệc chung vui cùng gia đình chúng tôi</p>
        </div>

        <div class="mayhen_invitation_party_grid">
            {{-- Tiệc Cưới Nhà Gái --}}
            <article class="mayhen_invitation_party_card mayhen_invitation_reveal">
                <h3 class="mayhen_invitation_ceremony_name">Tiệc Cưới Nhà Gái</h3>
                <p class="mayhen_invitation_ceremony_time" data-sync-target="bride_party_time">{{ $bridePartyTime }}</p>
                <div class="mayhen_invitation_date_split">
                    <div class="mayhen_invitation_date_side">Tháng <span data-sync-target="wedding_month">{{ $weddingMonth }}</span></div>
                    <div class="mayhen_invitation_date_big" data-sync-target="engagement_day">{{ $engagementDay }}</div>
                    <div class="mayhen_invitation_date_side">Năm <span data-sync-target="wedding_year">{{ $weddingYear }}</span></div>
                </div>
                <p class="mayhen_invitation_lunar_note" data-sync-target="engagement_lunar_date">{{ $engagementLunar }}</p>
                <h4 class="mayhen_invitation_venue_title" data-sync-target="bride_party_venue">{{ $bridePartyVenue }}</h4>
                <p class="mayhen_invitation_party_address" data-sync-target="bride_party_address">{{ $bridePartyAddress }}</p>
                <a href="{{ $bridePartyMapUrl }}" target="_blank" rel="noopener" class="mayhen_invitation_map_btn" data-sync-target="bride_party_map_url">
                    <span>Xem Bản Đồ Chỉ Đường</span>
                </a>
            </article>

            {{-- Tiệc Cưới Nhà Trai --}}
            <article class="mayhen_invitation_party_card mayhen_invitation_reveal">
                <h3 class="mayhen_invitation_ceremony_name">Tiệc Cưới Nhà Trai</h3>
                <p class="mayhen_invitation_ceremony_time" data-sync-target="party_time">{{ $partyTime }}</p>
                <div class="mayhen_invitation_date_split">
                    <div class="mayhen_invitation_date_side">Tháng <span data-sync-target="wedding_month">{{ $weddingMonth }}</span></div>
                    <div class="mayhen_invitation_date_big" data-sync-target="wedding_day">{{ $weddingDay }}</div>
                    <div class="mayhen_invitation_date_side">Năm <span data-sync-target="wedding_year">{{ $weddingYear }}</span></div>
                </div>
                <p class="mayhen_invitation_lunar_note" data-sync-target="wedding_lunar_date">{{ $weddingLunarDate }}</p>
                <h4 class="mayhen_invitation_venue_title" data-sync-target="party_venue">{{ $partyVenue }}</h4>
                <p class="mayhen_invitation_party_address" data-sync-target="event_party_address">{{ $eventPartyAddress }}</p>
                <a href="{{ $partyMapUrl }}" target="_blank" rel="noopener" class="mayhen_invitation_map_btn" data-sync-target="party_map_url">
                    <span>Xem Bản Đồ Chỉ Đường</span>
                </a>
            </article>
        </div>

        <div class="mayhen_invitation_ceremony_list" style="margin-top: 1.5rem;">
            {{-- Lễ Ăn Hỏi --}}
            <article class="mayhen_invitation_ceremony_card mayhen_invitation_reveal">
                <div class="mayhen_invitation_ceremony_icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
                </div>
                <h3 class="mayhen_invitation_ceremony_name">Lễ Ăn Hỏi</h3>
                <p class="mayhen_invitation_ceremony_time" data-sync-target="engagement_time">{{ $engagementTime }}</p>
                <p class="mayhen_invitation_lunar_note" data-sync-target="engagement_lunar_date">{{ $engagementLunar }}</p>
                <div class="mayhen_invitation_venue_pill">
                    <span class="mayhen_invitation_venue_label">Hôn lễ cử hành tại</span>
                    <h4 class="mayhen_invitation_venue_title" data-sync-target="engagement_venue">{{ $engagementVenue }}</h4>
                </div>
            </article>

            {{-- Lễ Thành Hôn --}}
            <article class="mayhen_invitation_ceremony_card mayhen_invitation_reveal">
                <div class="mayhen_invitation_ceremony_icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67z"/></svg>
                </div>
                <h3 class="mayhen_invitation_ceremony_name">Lễ Thành Hôn</h3>
                <p class="mayhen_invitation_ceremony_time" data-sync-target="ceremony_time">{{ $ceremonyTime }}</p>
                <p class="mayhen_invitation_lunar_note" data-sync-target="wedding_lunar_date">{{ $weddingLunarDate }}</p>
                <div class="mayhen_invitation_venue_pill">
                    <span class="mayhen_invitation_venue_label">Hôn lễ cử hành tại</span>
                    <h4 class="mayhen_invitation_venue_title" data-sync-target="ceremony_venue">{{ $ceremonyVenue }}</h4>
                </div>
            </article>
        </div>

        {{-- Khung Bản Đồ Google Maps Tương Tác --}}
        <div class="mayhen_invitation_map_box mayhen_invitation_reveal">
            <iframe class="mayhen_invitation_map_iframe"
                    src="{{ $partyMapEmbedUrl }}"
                    loading="lazy"
                    allowfullscreen
                    referrerpolicy="no-referrer-when-downgrade"
                    title="Bản đồ chỉ đường tiệc cưới">
            </iframe>
            <div class="mayhen_invitation_map_meta">
                <strong data-sync-target="party_venue">{{ $partyVenue }}</strong>
                <p class="mayhen_invitation_map_address_text" data-sync-target="event_party_address">{{ $eventPartyAddress }}</p>
                <a href="{{ $partyMapUrl }}" target="_blank" rel="noopener" class="mayhen_invitation_map_btn" style="align-self: center; margin-top: 0.35rem;" data-sync-target="party_map_url">
                    <span>Mở Chỉ Đường Google Maps</span>
                </a>
            </div>
        </div>
    </section>

    {{-- ==================== SECTION 6: LỊCH TRÌNH TIỆC CƯỚI (TIMELINE) ==================== --}}
    <section class="mayhen_invitation_section mayhen_invitation_section--sage mayhen_invitation_timeline"
             data-mayhen-section="timeline">
        <div class="mayhen_invitation_section_header mayhen_invitation_reveal">
            <span class="mayhen_invitation_eyebrow">Timeline</span>
            <h2 class="mayhen_invitation_title">Lịch Trình Buổi Tiệc</h2>
            <div class="mayhen_invitation_divider">
                <img src="{{ $resolveAsset('divider-ornament.svg') }}" alt="">
            </div>
        </div>

        <div class="mayhen_invitation_timeline_card mayhen_invitation_reveal">
            <div class="mayhen_invitation_timeline_list">
                @php
                    $timelineIcons = [
                        0 => '<svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 14.5v-9l6 4.5-6 4.5z"/></svg>',
                        1 => '<svg viewBox="0 0 24 24"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>',
                        2 => '<svg viewBox="0 0 24 24"><path d="M11 9H9V2H7v7H5V2H3v7c0 2.12 1.66 3.84 3.75 3.97V22h2.5v-9.03C11.34 12.84 13 11.12 13 9V2h-2v7zm5-3v8h2.5v8H21V2c-2.76 0-5 2.24-5 4z"/></svg>',
                        3 => '<svg viewBox="0 0 24 24"><path d="M21 6h-3.17L16 4H8L6.17 6H3a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h18a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2zm-9 13a5 5 0 1 1 5-5 5 5 0 0 1-5 5z"/></svg>',
                    ];
                @endphp
                @foreach ($timelineList as $tIdx => $tItem)
                    <div class="mayhen_invitation_timeline_item">
                        <div class="mayhen_invitation_timeline_time" data-sync-target="timeline.{{ $tIdx }}.time">{{ $tItem['time'] }}</div>
                        <div class="mayhen_invitation_timeline_col">
                            <div class="mayhen_invitation_timeline_dot">
                                {!! $timelineIcons[$tIdx % 4] !!}
                            </div>
                            @if (!$loop->last)
                                <div class="mayhen_invitation_timeline_line"></div>
                            @endif
                        </div>
                        <div class="mayhen_invitation_timeline_text" data-sync-target="timeline.{{ $tIdx }}.title">{{ $tItem['title'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ==================== SECTION 7: QUY ĐỊNH TRANG PHỤC (DRESSCODE) ==================== --}}
    @if(! $isCuratedSeven)
    <section class="mayhen_invitation_section mayhen_invitation_dresscode"
             data-mayhen-section="dresscode"
             style="background-image: url('{{ $resolveAsset('bg-paper-sage.webp') }}');">
        <div class="mayhen_invitation_section_header mayhen_invitation_reveal">
            <span class="mayhen_invitation_eyebrow">Dresscode</span>
            <h2 class="mayhen_invitation_title">Gợi Ý Trang Phục</h2>
            <div class="mayhen_invitation_divider">
                <img src="{{ $resolveAsset('divider-ornament.svg') }}" alt="">
            </div>
        </div>

        <div class="mayhen_invitation_dresscode_card mayhen_invitation_reveal">
            <div class="mayhen_invitation_dresscode_icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" stroke-width="1.8">
                    <path d="M20.38 3.46 16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z"/>
                </svg>
            </div>

            <div class="mayhen_invitation_dresscode_swatches">
                @foreach ($dresscodeColors as $cHex)
                    @php
                        $hex = trim($cHex);
                        $cName = $dresscodeColorNames[strtolower($hex)] ?? ($dresscodeColorNames[$hex] ?? $hex);
                    @endphp
                    <div class="mayhen_invitation_dresscode_item">
                        <div class="mayhen_invitation_dresscode_circle" style="background-color: {{ $hex }};" title="{{ $cName }}"></div>
                        <span class="mayhen_invitation_dresscode_label">{{ $cName }}</span>
                    </div>
                @endforeach
            </div>

            <p class="mayhen_invitation_dresscode_note" data-sync-target="dresscode_note">
                {{ $dresscodeNote }}
            </p>
        </div>
    </section>
    @endif

    {{-- ==================== SECTION 8: KHOẢNH KHẮC HẠNH PHÚC (ALBUM 10 PHOTOS) ==================== --}}
    <section class="mayhen_invitation_section mayhen_invitation_section--sage mayhen_invitation_gallery"
             data-mayhen-section="album,gallery">
        <div class="mayhen_invitation_section_header mayhen_invitation_reveal">
            <span class="mayhen_invitation_eyebrow">Khoảnh Khắc Ngọt Ngào</span>
            <h2 class="mayhen_invitation_script_title">Album Hình Cưới</h2>
            <div class="mayhen_invitation_divider">
                <img src="{{ $resolveAsset('divider-ornament.svg') }}" alt="">
            </div>
        </div>

        <div class="mayhen_invitation_gallery_grid">
            @for ($i = 0; $i < 10; $i++)
                <div class="mayhen_invitation_gallery_item mayhen_invitation_reveal mayhen_invitation_lightbox_trigger" data-gallery-index="{{ $i }}">
                    <img src="{{ $gallery[$i] }}"
                         alt="Ảnh cưới {{ $i + 1 }}"
                         data-sync-target="gallery.{{ $i }}">
                </div>
            @endfor
        </div>

        <button type="button" class="mayhen_invitation_gallery_more_btn" data-open-gallery="0">
            <span>Xem Trình Chiếu Toàn Màn Hình</span>
        </button>
    </section>

    @if($isCuratedSeven)
        {{-- CHÂN TRANG ĐỘC BẢN CHO BẢN TỰ PHỐI 7 SECTION (CURATED LUXURY FOOTER) --}}
        <footer class="mayhen_invitation_curated_footer" style="padding: 3rem 1.5rem 4rem; text-align: center; background: rgba(35, 54, 40, 0.05); border-top: 1px solid rgba(197, 168, 128, 0.35);">
            <div style="font-size: 1.1rem; color: #233628; margin-bottom: 0.5rem;">✦</div>
            <h3 style="font-family: var(--mayhen-font-serif, 'Cormorant Garamond', serif); font-size: 1.35rem; color: #1F1D1A; margin: 0 0 0.5rem 0; font-weight: 600;">
                {{ $groomName }} &amp; {{ $brideName }}
            </h3>
            <p style="font-size: 0.82rem; color: #7A726A; margin: 0 0 1.25rem 0; letter-spacing: 0.05em;">
                Trân trọng cảm ơn tình cảm và sự hiện diện của Quý khách
            </p>
            <div style="display: inline-flex; align-items: center; gap: 8px; font-size: 0.72rem; letter-spacing: 0.15em; text-transform: uppercase; color: #233628; border: 1px solid rgba(35, 54, 40, 0.35); padding: 5px 14px; border-radius: 999px;">
                <span>{{ $invBrandName }}</span>
                <span>&bull;</span>
                <span>Atelier Curated</span>
            </div>
        </footer>
    @endif

    @if(! $isCuratedSeven)
    {{-- ==================== SECTION 9: HỘP MỪNG CƯỚI (WEDDING GIFT & VIETQR) ==================== --}}
    <section class="mayhen_invitation_section mayhen_invitation_gift"
             data-mayhen-section="gift"
             style="background-image: url('{{ $resolveAsset('bg-paper-sage.webp') }}');">
        <div class="mayhen_invitation_section_header mayhen_invitation_reveal">
            <span class="mayhen_invitation_eyebrow">Gửi Trao Yêu Thương</span>
            <h2 class="mayhen_invitation_title">Hộp Mừng Cưới</h2>
            <div class="mayhen_invitation_divider">
                <img src="{{ $resolveAsset('divider-ornament.svg') }}" alt="">
            </div>
            <p style="font-size:0.86rem;color:var(--mayhen-text-muted);margin-top:0.55rem;">
                Thật vui vì được gặp và đón tiếp quý khách trong dịp đặc biệt của gia đình chúng tôi.
            </p>
        </div>

        <div class="mayhen_invitation_gift_grid">
            {{-- Mừng cưới Chú Rể --}}
            <div class="mayhen_invitation_gift_card mayhen_invitation_reveal mayhen_invitation_reveal--left">
                <h3 class="mayhen_invitation_gift_title">Mừng Cưới Đến<br>Chú Rể</h3>
                <div class="mayhen_invitation_gift_qr mayhen_invitation_lightbox_trigger">
                    <img src="{{ $resolveAsset('qr-groom.webp', $groomQrUrl) }}"
                         alt="QR Chú Rể"
                         data-sync-target="groom_qr_url">
                </div>
                <div class="mayhen_invitation_gift_meta">
                    <span data-sync-target="groom_bank_name">{{ $groomBankName }}</span>
                    <span class="mayhen_invitation_gift_bank_no" data-sync-target="groom_bank_account">{{ $groomBankAccount }}</span>
                    <span data-sync-target="groom_account_name">{{ $groomAccountName }}</span>
                </div>
                <div class="mayhen_invitation_gift_actions">
                    <button type="button" class="mayhen_invitation_chip_btn" data-copy-target="groom_bank_account">Sao chép STK</button>
                    <a href="{{ $resolveAsset('qr-groom.webp', $groomQrUrl) }}" download="QR-Chu-Re.webp" class="mayhen_invitation_chip_btn">Tải ảnh QR</a>
                </div>
            </div>

            {{-- Mừng cưới Cô Dâu --}}
            <div class="mayhen_invitation_gift_card mayhen_invitation_reveal mayhen_invitation_reveal--right">
                <h3 class="mayhen_invitation_gift_title">Mừng Cưới Đến<br>Cô Dâu</h3>
                <div class="mayhen_invitation_gift_qr mayhen_invitation_lightbox_trigger">
                    <img src="{{ $resolveAsset('qr-bride.webp', $brideQrUrl) }}"
                         alt="QR Cô Dâu"
                         data-sync-target="bride_qr_url">
                </div>
                <div class="mayhen_invitation_gift_meta">
                    <span data-sync-target="bride_bank_name">{{ $brideBankName }}</span>
                    <span class="mayhen_invitation_gift_bank_no" data-sync-target="bride_bank_account">{{ $brideBankAccount }}</span>
                    <span data-sync-target="bride_account_name">{{ $brideAccountName }}</span>
                </div>
                <div class="mayhen_invitation_gift_actions">
                    <button type="button" class="mayhen_invitation_chip_btn" data-copy-target="bride_bank_account">Sao chép STK</button>
                    <a href="{{ $resolveAsset('qr-bride.webp', $brideQrUrl) }}" download="QR-Co-Dau.webp" class="mayhen_invitation_chip_btn">Tải ảnh QR</a>
                </div>
            </div>
        </div>
    </section>

    {{-- ==================== SECTION 10: TƯƠNG TÁC, SỔ KÝ TÊN, RSVP & LỜI CẢM ƠN ==================== --}}
    {{-- 10.1 Sổ Ký Tên Điện Tử (TUYỆT ĐỐI KHÔNG ẢNH NGƯỜI) --}}
    <section class="mayhen_invitation_section mayhen_invitation_section--sage mayhen_invitation_signature"
             data-mayhen-section="signature">
        <div class="mayhen_invitation_section_header mayhen_invitation_reveal">
            <span class="mayhen_invitation_eyebrow">Dấu Ấn Kỷ Niệm</span>
            <h2 class="mayhen_invitation_title">Sổ Lưu Bút Chữ Ký</h2>
            <div class="mayhen_invitation_divider">
                <img src="{{ $resolveAsset('divider-ornament.svg') }}" alt="">
            </div>
        </div>

        <div class="mayhen_invitation_signature_card mayhen_invitation_reveal">
            <div class="mayhen_invitation_signature_board_wrap">
                <p class="mayhen_invitation_signature_board_label">Bảng Lưu Giữ Chữ Ký Khách Mời (Có thể kéo thả vị trí)</p>
                <div class="mayhen_invitation_signature_board">
                    <div class="mayhen_invitation_signature_watermark">
                        <img src="{{ $resolveAsset('wax-seal.svg') }}" alt="">
                    </div>
                </div>
            </div>

            <div class="mayhen_invitation_signature_pad_box">
                <div class="mayhen_invitation_signature_toolbar">
                    <span>Chọn màu mực ký tên:</span>
                    <div class="mayhen_invitation_ink_group">
                        <button type="button" class="mayhen_invitation_ink_dot mayhen_invitation_ink_dot--active" data-ink="#233628" style="background:#233628;" aria-label="Xanh rừng đậm"></button>
                        <button type="button" class="mayhen_invitation_ink_dot" data-ink="#967332" style="background:#967332;" aria-label="Vàng cổ điển"></button>
                        <button type="button" class="mayhen_invitation_ink_dot" data-ink="#2c2c2c" style="background:#2c2c2c;" aria-label="Đen than"></button>
                    </div>
                </div>
                <div class="mayhen_invitation_canvas_wrap">
                    <canvas class="mayhen_invitation_signature_canvas" width="380" height="165"></canvas>
                </div>
                <div class="mayhen_invitation_signature_actions">
                    <button type="button" class="mayhen_invitation_btn mayhen_invitation_btn--outline" data-sig-action="clear">Xóa Nét</button>
                    <button type="button" class="mayhen_invitation_btn mayhen_invitation_btn--sage" data-sig-action="preview">Xem Thử</button>
                    <button type="button" class="mayhen_invitation_btn mayhen_invitation_btn--forest" data-sig-action="save">Lưu Chữ Ký</button>
                </div>
            </div>
        </div>
    </section>

    {{-- 10.2 Xác Nhận Tham Dự & Sổ Lưu Bút Lời Chúc (TUYỆT ĐỐI KHÔNG ẢNH NGƯỜI) --}}
    <section class="mayhen_invitation_section mayhen_invitation_rsvp mayhen_invitation_wishes"
             data-mayhen-section="rsvp,wishes"
             style="background-image: url('{{ $resolveAsset('bg-paper-sage.webp') }}');">
        <div class="mayhen_invitation_section_header mayhen_invitation_reveal">
            <span class="mayhen_invitation_eyebrow">Sự Hiện Diện Trân Quý</span>
            <h2 class="mayhen_invitation_title">Xác Nhận Tham Dự &amp; Gửi Lời Chúc</h2>
            <div class="mayhen_invitation_divider">
                <img src="{{ $resolveAsset('divider-ornament.svg') }}" alt="">
            </div>
        </div>

        <div class="mayhen_invitation_rsvp_card mayhen_invitation_reveal">
            <div class="mayhen_invitation_rsvp_seal_header">
                <div class="mayhen_invitation_rsvp_seal_icon">
                    <img src="{{ $resolveAsset('wax-seal.svg') }}" alt="Tem sáp">
                </div>
            </div>

            <form class="mayhen_invitation_form" autocomplete="off">
                <div class="mayhen_invitation_field">
                    <input type="text" name="name" required class="mayhen_invitation_input" placeholder="Họ và Tên của bạn *">
                </div>

                <div class="mayhen_invitation_radio_group">
                    <label class="mayhen_invitation_radio_label">
                        <input type="radio" name="attending" value="Có, tôi sẽ đến" checked>
                        <span>Có, mình sẽ đến</span>
                    </label>
                    <label class="mayhen_invitation_radio_label">
                        <input type="radio" name="attending" value="Xin lỗi, tôi bận mất rồi">
                        <span>Tiếc quá, mình bận</span>
                    </label>
                </div>

                <div class="mayhen_invitation_row_2col">
                    <select name="guest_count" class="mayhen_invitation_select" aria-label="Số người lớn">
                        <option value="1">1 Người lớn</option>
                        <option value="2">2 Người lớn</option>
                        <option value="3">3 Người lớn</option>
                        <option value="4">4 Người lớn</option>
                        <option value="5">5 Người lớn</option>
                    </select>
                    <select name="children_count" class="mayhen_invitation_select" aria-label="Số trẻ em">
                        <option value="0">0 Trẻ em</option>
                        <option value="1">1 Trẻ em</option>
                        <option value="2">2 Trẻ em</option>
                        <option value="3">3 Trẻ em</option>
                        <option value="4">4 Trẻ em</option>
                        <option value="5">5 Trẻ em</option>
                    </select>
                </div>

                <div class="mayhen_invitation_field">
                    <textarea name="message" class="mayhen_invitation_textarea" placeholder="Gửi lời chúc tốt đẹp nhất tới cô dâu chú rể..."></textarea>
                    <p>Lời chúc sẽ hiển thị công khai trên thiệp.</p>
                </div>

                <button type="submit" class="mayhen_invitation_submit_btn">Xác Nhận &amp; Gửi Lời Chúc</button>
                <p class="mayhen_invitation_form_status" role="status" aria-live="polite"></p>
            </form>
        </div>

        <div class="mayhen_invitation_wishes_box mayhen_invitation_reveal">
            <div class="mayhen_invitation_wishes_list">
                @foreach ($wishes ?? [] as $wish)
                <div class="mayhen_invitation_wish_item">
                    <p class="mayhen_invitation_wish_msg">“{{ $wish->message }}”</p>
                    <span class="mayhen_invitation_wish_author">— {{ $wish->name }}</span>
                    @if (!empty($wish->reply))
                        <div class="mayhen_invitation_wish_reply" style="margin-top: 8px; padding: 8px 12px; background: rgba(197, 168, 128, 0.12); border-left: 2px solid #C5A880; border-radius: 4px; font-size: 0.85em; text-align: left;">
                            <div style="font-weight: 600; color: #9C7A4A; margin-bottom: 2px;">
                                Phản hồi từ Cô Dâu &amp; Chú Rể:
                            </div>
                            <div style="font-style: italic; opacity: 0.9;">
                                {{ $wish->reply }}
                            </div>
                        </div>
                    @endif
                </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 10.3 Lời Cảm Ơn Cuối Thiệp (ENDING & THANK YOU) --}}
    <footer class="mayhen_invitation_section mayhen_invitation_section--forest mayhen_invitation_footer mayhen_invitation_ending"
            data-mayhen-section="ending">
        <span class="mayhen_invitation_eyebrow">Forever &amp; Always</span>
        <div class="mayhen_invitation_footer_ring mayhen_invitation_lightbox_trigger">
            <img src="{{ $resolveAsset('footer-couple.webp', $footerPhotoUrl) }}"
                 alt="{{ $coupleNames }}"
                 data-sync-target="footer_photo_url">
        </div>
        <h2 class="mayhen_invitation_footer_thank" data-sync-target="thank_you_title">{{ $endingTitle }}</h2>
        <p class="mayhen_invitation_footer_names"><span data-sync-target="groom_name">{{ $groomName }}</span> &amp; <span data-sync-target="bride_name">{{ $brideName }}</span></p>
        <p class="mayhen_invitation_footer_sub" data-sync-target="thank_you_quote">
            {{ $endingText }}
        </p>
    </footer>
    @endif

    {{-- ==================== LIGHTBOX TRÌNH CHIẾU ẢNH ==================== --}}
    <div class="mayhen_invitation_lightbox" role="dialog" aria-modal="true" aria-label="Xem ảnh phóng to">
        <div class="mayhen_invitation_lightbox_inner">
            <button type="button" class="mayhen_invitation_lightbox_close" aria-label="Đóng">✕</button>
            <button type="button" class="mayhen_invitation_lightbox_nav mayhen_invitation_lightbox_nav--prev" aria-label="Ảnh trước">❮</button>
            <img src="" alt="Wedding Photo" class="mayhen_invitation_lightbox_img">
            <button type="button" class="mayhen_invitation_lightbox_nav mayhen_invitation_lightbox_nav--next" aria-label="Ảnh sau">❯</button>
        </div>
    </div>

    {{-- ==================== TOAST NOTIFICATION ==================== --}}
    <div class="mayhen_invitation_toast" role="status" aria-live="polite"></div>

    {{-- ==================== LOCAL AUDIO PLAYER ==================== --}}
    <audio class="mayhen_invitation_audio" src="{{ $musicUrl }}" data-sync-target="music_url" preload="{{ ($isEmbed || request()->boolean('crafting')) ? 'none' : 'auto' }}" loop playsinline></audio>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ route('templates.asset', ['slug' => 'hanh-phuc-mang-ten-chung-minh', 'path' => 'script.js']) }}?v={{ $jsVersion }}"></script>
@endpush
