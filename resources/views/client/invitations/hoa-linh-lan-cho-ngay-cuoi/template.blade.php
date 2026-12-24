@extends('client.layouts.invitation')

@php
    $slug = 'hoa-linh-lan-cho-ngay-cuoi';

    $isEmbed = $isEmbed
        ?? request()->boolean('embed')
        || in_array(request()->query('mode'), ['editor', 'showcase', 'home', 'preview_card', 'iframe'], true);

    $isPreview = request()->routeIs('templates.preview')
        || (! isset($wedding) && isset($template))
        || ! isset($invitation)
        || ! $invitation->id;

    $invConfig = is_array($invitation->custom_config ?? null)
        ? $invitation->custom_config
        : (json_decode((string) ($invitation->custom_config ?? '{}'), true) ?? []);

    $isCuratedSeven = isset($isCuratedSeven)
        ? (bool) $isCuratedSeven
        : (array_key_exists('is_curated_seven', $invConfig) ? (bool) $invConfig['is_curated_seven'] : ! empty($invConfig['is_curated']));

    $autoOpened = $isEmbed || ($isCuratedSeven && request()->boolean('crafting'));

    $extraData = is_array($wedding->extra_data ?? null)
        ? $wedding->extra_data
        : (json_decode((string) ($wedding->extra_data ?? '{}'), true) ?? []);

    foreach ($extraData as $k => $v) {
        if ($v === null && ! in_array($k, ['gallery', 'timeline', 'dresscode_colors'], true) && ! str_ends_with((string) $k, '_url') && ! str_ends_with((string) $k, '_image')) {
            $extraData[$k] = '';
        }
    }

    $resolveAsset = function (string $relativePath, ?string $overrideUrl = null) use ($slug): string {
        $cleanRelative = ltrim((string) preg_replace('#^/?mau-thiep/[^/]+/assets/#', '', $relativePath), '/');
        $cleanRelative = ltrim((string) preg_replace('#^assets/#', '', $cleanRelative), '/');
        $fallbackUrl = "/mau-thiep/{$slug}/assets/{$cleanRelative}";

        $override = trim((string) ($overrideUrl ?? ''));
        if ($override === '' || str_starts_with($override, 'blob:')) {
            return $fallbackUrl;
        }

        if (str_starts_with($override, 'data:')) {
            if (
                preg_match('#^data:image/(png|jpeg|jpg|webp|gif);base64,[A-Za-z0-9+/=]+$#i', $override)
                || preg_match('#^data:image/svg\+xml;base64,[A-Za-z0-9+/=]+$#i', $override)
            ) {
                return $override;
            }

            return $fallbackUrl;
        }

        if (preg_match('#/(storage|uploads)/(.+)$#', $override, $storageMatch)) {
            $storageRelative = $storageMatch[1].'/'.$storageMatch[2];
            if (file_exists(public_path($storageRelative))) {
                return '/'.$storageRelative;
            }
        }

        if (preg_match('#^/?(storage|uploads)/#', $override)) {
            $cleanStorage = ltrim($override, '/');
            if (file_exists(public_path($cleanStorage))) {
                return '/'.$cleanStorage;
            }
        }

        if (preg_match('#^https?://#i', $override)) {
            return $fallbackUrl;
        }

        $cleanOverride = ltrim((string) preg_replace('#^/?mau-thiep/[^/]+/assets/#', '', $override), '/');
        $cleanOverride = ltrim((string) preg_replace('#^assets/#', '', $cleanOverride), '/');
        $localFile = resource_path("views/client/invitations/{$slug}/assets/{$cleanOverride}");
        if (file_exists($localFile)) {
            return "/mau-thiep/{$slug}/assets/{$cleanOverride}";
        }

        return $fallbackUrl;
    };

    // Couple & Date defaults (privacy-safe demo data)
    $ceremonyType = trim((string) ($extraData['ceremony_type'] ?? 'Lễ Thành Hôn')) ?: 'Lễ Thành Hôn';
    $groomName = trim((string) ($wedding->groom_name ?? 'Minh Tuấn')) ?: 'Minh Tuấn';
    $brideName = trim((string) ($wedding->bride_name ?? 'Thu Hà')) ?: 'Thu Hà';

    $rawDate = $wedding->wedding_date ?? ($extraData['wedding_date'] ?? '2026-12-20');
    try {
        $weddingDate = $rawDate instanceof \Carbon\CarbonInterface
            ? $rawDate->copy()->timezone('Asia/Ho_Chi_Minh')
            : \Carbon\Carbon::parse((string) $rawDate, 'Asia/Ho_Chi_Minh');
    } catch (\Throwable) {
        $weddingDate = \Carbon\Carbon::parse('2026-12-20', 'Asia/Ho_Chi_Minh');
    }

    $weddingDay = $weddingDate->format('d');
    $weddingMonth = $weddingDate->format('m');
    $weddingYear = $weddingDate->format('Y');
    $weddingDateDigits = "{$weddingDay} . {$weddingMonth} . {$weddingYear}";
    $monthShortMap = [
        1 => 'JAN', 2 => 'FEB', 3 => 'MAR', 4 => 'APR', 5 => 'MAY', 6 => 'JUN',
        7 => 'JUL', 8 => 'AUG', 9 => 'SEP', 10 => 'OCT', 11 => 'NOV', 12 => 'DEC',
    ];
    $heroDateTop = ($monthShortMap[(int) $weddingMonth] ?? 'DEC')." {$weddingDay} {$weddingYear}";

    $weekdayMap = [
        0 => 'Chủ Nhật',
        1 => 'Thứ Hai',
        2 => 'Thứ Ba',
        3 => 'Thứ Tư',
        4 => 'Thứ Năm',
        5 => 'Thứ Sáu',
        6 => 'Thứ Bảy',
    ];
    $weddingWeekday = $weekdayMap[(int) $weddingDate->dayOfWeek] ?? 'Chủ Nhật';
    $weddingLunarDate = trim((string) ($extraData['wedding_lunar_date'] ?? '')) ?: \App\Support\VietnameseLunarLabel::fromSolarDate($weddingDate);
    $slogan = trim((string) ($extraData['slogan'] ?? 'Giữa mùa hoa linh lan tinh khôi, chúng mình hẹn nhau ngày chung đôi')) ?: 'Giữa mùa hoa linh lan tinh khôi, chúng mình hẹn nhau ngày chung đôi';

    // Story
    $storyTitle = trim((string) ($extraData['story_title'] ?? 'Love Story')) ?: 'Love Story';
    $storySubtitle = trim((string) ($extraData['story_subtitle'] ?? 'Đôi Lời Ngỏ Gửi Người Thương')) ?: 'Đôi Lời Ngỏ Gửi Người Thương';
    $coupleQuote = trim((string) ($extraData['couple_quote'] ?? 'Hạnh phúc không phải là điểm đến, mà là hành trình bình yên khi có nhau kề bên.')) ?: 'Hạnh phúc không phải là điểm đến, mà là hành trình bình yên khi có nhau kề bên.';
    $storyContent = trim((string) ($extraData['story_content'] ?? 'Từ những ngày đầu gặp gỡ dịu dàng cho đến khoảnh khắc nắm tay bước vào lễ đường, từng kỷ niệm nhỏ bé đã dệt nên câu chuyện tình yêu trọn vẹn của chúng mình. Cảm ơn gia đình và những người bạn thân thương đã luôn dõi theo và chúc phúc.')) ?: 'Từ những ngày đầu gặp gỡ dịu dàng cho đến khoảnh khắc nắm tay bước vào lễ đường, từng kỷ niệm nhỏ bé đã dệt nên câu chuyện tình yêu trọn vẹn của chúng mình. Cảm ơn gia đình và những người bạn thân thương đã luôn dõi theo và chúc phúc.';

    // Parents & Couple Bios
    $groomFather = trim((string) ($extraData['groom_father'] ?? 'Ông Nguyễn Văn Hùng')) ?: 'Ông Nguyễn Văn Hùng';
    $groomMother = trim((string) ($extraData['groom_mother'] ?? 'Bà Lê Thị Thu')) ?: 'Bà Lê Thị Thu';
    $groomParentsAddress = trim((string) ($extraData['groom_parents_address'] ?? 'Quận Ba Đình, TP. Hà Nội')) ?: 'Quận Ba Đình, TP. Hà Nội';
    $brideFather = trim((string) ($extraData['bride_father'] ?? 'Ông Trần Quốc Bảo')) ?: 'Ông Trần Quốc Bảo';
    $brideMother = trim((string) ($extraData['bride_mother'] ?? 'Bà Phạm Thị Mai')) ?: 'Bà Phạm Thị Mai';
    $brideParentsAddress = trim((string) ($extraData['bride_parents_address'] ?? 'Quận Cầu Giấy, TP. Hà Nội')) ?: 'Quận Cầu Giấy, TP. Hà Nội';
    $groomBio = trim((string) ($extraData['groom_bio'] ?? 'Chàng trai điềm đạm, chân thành, luôn trân trọng gia đình và là điểm tựa vững vàng trong mọi chặng đường.')) ?: 'Chàng trai điềm đạm, chân thành, luôn trân trọng gia đình và là điểm tựa vững vàng trong mọi chặng đường.';
    $brideBio = trim((string) ($extraData['bride_bio'] ?? 'Cô gái dịu dàng, yêu những điều tinh tế và luôn mang lại nguồn năng lượng ấm áp cho ngôi nhà nhỏ.')) ?: 'Cô gái dịu dàng, yêu những điều tinh tế và luôn mang lại nguồn năng lượng ấm áp cho ngôi nhà nhỏ.';

    // Events & Countdown
    $partyTime = trim((string) ($extraData['party_time'] ?? '11:00')) ?: '11:00';
    $countdownTime = trim((string) ($extraData['event_target_time'] ?? $partyTime)) ?: $partyTime;
    if (! preg_match('/^\d{1,2}:\d{2}$/', $countdownTime)) {
        $countdownTime = '10:00';
    }
    $countdownTime = str_pad($countdownTime, 5, '0', STR_PAD_LEFT);

    $partyVenue = trim((string) ($extraData['party_venue'] ?? 'Trung Tâm Tiệc Cưới Hoàng Gia Palace')) ?: 'Trung Tâm Tiệc Cưới Hoàng Gia Palace';
    $partyAddress = trim((string) ($extraData['event_party_address'] ?? 'Số 88 Đường Láng Hạ, Quận Đống Đa, TP. Hà Nội')) ?: 'Số 88 Đường Láng Hạ, Quận Đống Đa, TP. Hà Nội';
    $ceremonyTime = trim((string) ($extraData['ceremony_time'] ?? '08:30')) ?: '08:30';
    $ceremonyAddress = trim((string) ($extraData['ceremony_address'] ?? 'Tư gia Nhà Gái · Quận Cầu Giấy, TP. Hà Nội')) ?: 'Tư gia Nhà Gái · Quận Cầu Giấy, TP. Hà Nội';
    $ceremonyGroomTime = trim((string) ($extraData['ceremony_groom_time'] ?? '10:00')) ?: '10:00';
    $ceremonyGroomAddress = trim((string) ($extraData['ceremony_groom_address'] ?? 'Tư gia Nhà Trai · Quận Ba Đình, TP. Hà Nội')) ?: 'Tư gia Nhà Trai · Quận Ba Đình, TP. Hà Nội';

    $rawMapLink = trim((string) ($extraData['event_party_map_link'] ?? ''));
    $mapLink = (str_starts_with($rawMapLink, 'https://maps.google.com') || str_starts_with($rawMapLink, 'https://www.google.com/maps') || str_starts_with($rawMapLink, 'https://maps.app.goo.gl'))
        ? $rawMapLink
        : 'https://maps.google.com/?q='.urlencode($partyVenue.', '.$partyAddress);

    // Dynamic Google Calendar link
    $gcalStart = \Carbon\Carbon::parse($weddingDate->format('Y-m-d').' '.$countdownTime, 'Asia/Ho_Chi_Minh')->utc()->format('Ymd\THis\Z');
    $gcalEnd = \Carbon\Carbon::parse($weddingDate->format('Y-m-d').' '.$countdownTime, 'Asia/Ho_Chi_Minh')->addHours(3)->utc()->format('Ymd\THis\Z');
    $googleCalendarUrl = 'https://calendar.google.com/calendar/render?action=TEMPLATE'
        .'&text='.urlencode("{$ceremonyType}: {$groomName} & {$brideName}")
        .'&dates='.$gcalStart.'/'.$gcalEnd
        .'&details='.urlencode($slogan)
        .'&location='.urlencode("{$partyVenue}, {$partyAddress}");

    // Timeline (up to 6 items)
    $defaultTimeline = [
        ['time' => '09:30', 'title' => 'Đón khách & Chụp ảnh lưu niệm'],
        ['time' => '10:00', 'title' => 'Cử hành nghi thức Hôn Lễ'],
        ['time' => '11:00', 'title' => 'Khai tiệc & Nâng ly chúc mừng'],
        ['time' => '12:30', 'title' => 'Giao lưu âm nhạc & Chung vui'],
    ];
    $timelineItems = is_array($extraData['timeline'] ?? null) && count($extraData['timeline']) > 0
        ? array_slice(array_values($extraData['timeline']), 0, 6)
        : $defaultTimeline;

    // Dresscode
    $dresscodeColorsRaw = trim((string) ($extraData['dresscode_colors'] ?? '#FAF7F5,#CF4242,#8B5B13,#2B2A29'));
    $dresscodeColors = array_values(array_filter(array_map('trim', explode(',', $dresscodeColorsRaw)), static fn (string $hex): bool => (bool) preg_match('/^#[0-9a-fA-F]{3,8}$/', $hex)));
    if ($dresscodeColors === []) {
        $dresscodeColors = ['#FAF7F5', '#CF4242', '#8B5B13', '#2B2A29'];
    }
    $dresscodeNote = trim((string) ($extraData['dresscode_note'] ?? 'Kính mời quý khách diện trang phục trang nhã với các tông màu trắng kem, đỏ rượu, nâu đồng hoặc đen thanh lịch để cùng lưu giữ những khung hình thật đẹp.')) ?: 'Kính mời quý khách diện trang phục trang nhã với các tông màu trắng kem, đỏ rượu, nâu đồng hoặc đen thanh lịch để cùng lưu giữ những khung hình thật đẹp.';

    // Gallery (10 local WebP photos)
    $rawGallery = is_array($extraData['gallery'] ?? null) ? array_values($extraData['gallery']) : [];
    $galleryUrls = [];
    for ($i = 0; $i < 10; $i++) {
        $num = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
        $galleryUrls[] = $resolveAsset("assets/images/gallery-{$num}.webp", is_string($rawGallery[$i] ?? null) ? $rawGallery[$i] : null);
    }

    // Core photos & audio
    $coverPhotoUrl = $resolveAsset('assets/images/hero-couple.webp', $wedding->cover_photo_url ?? ($extraData['hero_photo_url'] ?? null));
    $saveDatePhotoUrl = $resolveAsset('assets/images/save-date.webp', $extraData['save_date_photo_url'] ?? null);
    $groomPhotoUrl = $resolveAsset('assets/images/groom-portrait.webp', $extraData['groom_photo_url'] ?? null);
    $bridePhotoUrl = $resolveAsset('assets/images/bride-portrait.webp', $extraData['bride_photo_url'] ?? null);
    $footerPhotoUrl = $resolveAsset('assets/images/footer-couple.webp', $extraData['footer_photo_url'] ?? null);
    $musicUrl = $resolveAsset('assets/wedding-song.mp3', $wedding->music_url ?? ($extraData['music_url'] ?? null));

    // Gift & VietQR
    $groomBankName = trim((string) ($extraData['groom_bank_name'] ?? 'Vietcombank')) ?: 'Vietcombank';
    $groomBankAccount = trim((string) ($extraData['groom_bank_account'] ?? '1029384756')) ?: '1029384756';
    $groomAccountName = trim((string) ($extraData['groom_account_name'] ?? ($extraData['groom_bank_owner'] ?? 'NGUYEN MINH TUAN'))) ?: 'NGUYEN MINH TUAN';
    $groomQrRaw = $extraData['qr_groom_image'] ?? ($extraData['groom_qr_url'] ?? null);
    $qrGroomUrl = \App\Services\VietQrService::resolveQrImage(
        $groomQrRaw,
        $groomBankName,
        $groomBankAccount,
        'Mung cuoi '.$groomName,
        $resolveAsset('assets/images/qr-groom.webp', is_string($groomQrRaw) ? $groomQrRaw : null),
        '1029384756'
    );

    $brideBankName = trim((string) ($extraData['bride_bank_name'] ?? 'Techcombank')) ?: 'Techcombank';
    $brideBankAccount = trim((string) ($extraData['bride_bank_account'] ?? '1903847562')) ?: '1903847562';
    $brideAccountName = trim((string) ($extraData['bride_account_name'] ?? ($extraData['bride_bank_owner'] ?? 'TRAN THU HA'))) ?: 'TRAN THU HA';
    $brideQrRaw = $extraData['qr_bride_image'] ?? ($extraData['bride_qr_url'] ?? null);
    $qrBrideUrl = \App\Services\VietQrService::resolveQrImage(
        $brideQrRaw,
        $brideBankName,
        $brideBankAccount,
        'Mung cuoi '.$brideName,
        $resolveAsset('assets/images/qr-bride.webp', is_string($brideQrRaw) ? $brideQrRaw : null),
        '1903847562'
    );

    // Ending & Guest & Signature
    $thankYouTitle = trim((string) ($extraData['thank_you_title'] ?? 'Thank you!')) ?: 'Thank you!';
    $thankYouQuote = trim((string) ($extraData['thank_you_quote'] ?? 'Sự hiện diện và lời chúc phúc của Quý khách là món quà trân quý nhất đối với gia đình chúng tôi.')) ?: 'Sự hiện diện và lời chúc phúc của Quý khách là món quà trân quý nhất đối với gia đình chúng tôi.';

    $guestName = trim((string) ($guest->name ?? 'Quý Khách & Người Thương')) ?: 'Quý Khách & Người Thương';
    $guestInputDefault = ($guestName !== 'Quý Khách & Người Thương' && $guestName !== 'Quý Khách') ? $guestName : '';
    $signatureEndpoint = (! $isPreview && isset($invitation) && $invitation->id)
        ? route('invitation.signature.save', $invitation->id)
        : '';

    $rootStateClasses = $autoOpened ? 'mayhen_invitation_root--embed' : '';
    $calendarTitle = 'Tháng '.(int) $weddingMonth.' / '.$weddingYear;
@endphp

@section('title', "Thiệp Cưới {$groomName} & {$brideName} — Hoa Linh Lan Chờ Ngày Cưới | Mây Hẹn")

@push('fonts')
    <link rel="preload" href="{{ route('templates.asset', ['slug' => $slug, 'path' => 'fonts/vni-24-love.ttf']) }}" as="font" type="font/ttf" crossorigin>
    <link rel="preload" href="{{ route('templates.asset', ['slug' => $slug, 'path' => 'fonts/uvn-vivi.ttf']) }}" as="font" type="font/ttf" crossorigin>
    <link rel="preload" href="{{ route('templates.asset', ['slug' => $slug, 'path' => 'fonts/quicksand-400-vietnamese.woff2']) }}" as="font" type="font/woff2" crossorigin>
@endpush

@push('styles')
    <link rel="stylesheet" href="{{ route('templates.asset', ['slug' => $slug, 'path' => 'styles.css']) }}?v=1.0.0">
@endpush

@section('content')
<div
    class="mayhen_invitation_root {{ $rootStateClasses }}"
    data-is-embed="{{ $autoOpened ? 'true' : 'false' }}"
    data-is-preview="{{ $isPreview ? 'true' : 'false' }}"
    data-wedding-date="{{ $weddingDate->format('Y-m-d') }}"
    data-target-time="{{ $countdownTime }}"
    data-rsvp-endpoint="{{ $rsvpSubmitUrl ?? '' }}"
    data-wishes-endpoint="{{ $wishSubmitUrl ?? '' }}"
    data-signature-endpoint="{{ $signatureEndpoint }}"
    data-csrf-token="{{ csrf_token() }}"
    data-guest-name="{{ $guestInputDefault }}"
    data-rsvp-closed="{{ ! empty($isRsvpClosed) ? 'true' : 'false' }}"
>
    {{-- Audio Element (Auto-hides global music-dock cleanly to prevent double playback) --}}
    <audio
        preload="none"
        loop
        playsinline
        class="mayhen_invitation_audio"
        data-mayhen-audio
        data-sync-target="music_url"
        @if($musicUrl) src="{{ $musicUrl }}" @endif
    ></audio>

    {{-- Ambient Floating Hearts & Cherry Blossoms Layer --}}
    <div class="mayhen_invitation_petals_layer" aria-hidden="true"></div>

    {{-- Floating Music Control Button (Bottom-Left Pasiona White Disc) --}}
    <div class="mayhen_invitation_audio_dock">
        <button type="button" class="mayhen_invitation_music_btn" aria-label="Phát nhạc cưới" title="Phát nhạc cưới">
            <svg class="mayhen_invitation_music_icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M9 18V5l12-2v13"/>
                <circle cx="6" cy="18" r="3"/>
                <circle cx="18" cy="16" r="3"/>
                <line class="mayhen_invitation_music_slash" x1="3" y1="3" x2="21" y2="21"/>
            </svg>
        </button>
    </div>

    {{-- 0. OPENING VEIL SCREEN (Auto-hidden in Studio Embed / Curated Crafting) --}}
    @if(! $autoOpened)
        <div class="mayhen_invitation_opening" data-mayhen-section="opening" aria-label="Màn mở thiệp cưới">
            <div class="mayhen_invitation_opening_card">
                <p class="mayhen_invitation_opening_kicker" data-sync-target="ceremony_type">{{ $ceremonyType }}</p>
                <p class="mayhen_invitation_opening_script">Save The Date</p>
                <h1 class="mayhen_invitation_opening_names" data-sync-target="couple_names">
                    <span data-sync-target="groom_name">{{ $groomName }}</span>
                    <span class="mayhen_invitation_opening_heart" aria-hidden="true">♥</span>
                    <span data-sync-target="bride_name">{{ $brideName }}</span>
                </h1>
                <p class="mayhen_invitation_opening_date" data-sync-target="wedding_date_digits">{{ $weddingDateDigits }}</p>
                <p class="mayhen_invitation_opening_guest">Trân trọng kính mời · {{ $guestName }}</p>
                <button type="button" class="mayhen_invitation_open_btn">
                    <span>Mở Thiệp Mời</span>
                </button>
            </div>
        </div>
    @endif

    {{-- MAIN INVITATION WRAPPER --}}
    <main class="mayhen_invitation_card_wrapper">

        {{-- SECTION 1: HERO COVER + FLOATING CIRCULAR COUNTDOWN --}}
        <section class="mayhen_invitation_hero" data-mayhen-section="hero">
            <img
                src="{{ $coverPhotoUrl }}"
                alt="Ảnh cưới {{ $groomName }} và {{ $brideName }}"
                class="mayhen_invitation_hero_bg"
                data-sync-target="cover_photo_url"
                fetchpriority="high"
            >
            <div class="mayhen_invitation_hero_overlay" aria-hidden="true"></div>

            <div class="mayhen_invitation_hero_inner">
                <p class="mayhen_invitation_hero_date_top" data-sync-target="hero_date_top">{{ $heroDateTop }}</p>
                <h2 class="mayhen_invitation_hero_script">Save The Date</h2>
                <p class="mayhen_invitation_hero_names" data-sync-target="couple_names">
                    <span data-sync-target="groom_name">{{ $groomName }}</span>
                    <span aria-hidden="true"> ♥ </span>
                    <span data-sync-target="bride_name">{{ $brideName }}</span>
                </p>
                <p class="mayhen_invitation_hero_slogan" data-sync-target="slogan">{{ $slogan }}</p>

                <div class="mayhen_invitation_countdown_grid" aria-label="Đếm ngược đến ngày cưới">
                    <div class="mayhen_invitation_countdown_circle">
                        <span class="mayhen_invitation_countdown_num" data-sync-target="countdown_day">00</span>
                        <span class="mayhen_invitation_countdown_label">Ngày</span>
                    </div>
                    <div class="mayhen_invitation_countdown_circle">
                        <span class="mayhen_invitation_countdown_num" data-sync-target="countdown_hour">00</span>
                        <span class="mayhen_invitation_countdown_label">Giờ</span>
                    </div>
                    <div class="mayhen_invitation_countdown_circle">
                        <span class="mayhen_invitation_countdown_num" data-sync-target="countdown_min">00</span>
                        <span class="mayhen_invitation_countdown_label">Phút</span>
                    </div>
                    <div class="mayhen_invitation_countdown_circle">
                        <span class="mayhen_invitation_countdown_num" data-sync-target="countdown_sec">00</span>
                        <span class="mayhen_invitation_countdown_label">Giây</span>
                    </div>
                </div>
            </div>
        </section>

        {{-- SECTIONS 2, 3, 4: SIGNATURE PASIONA 3 CRIMSON-BORDERED PAPER CARDS --}}
        <div class="mayhen_invitation_cards_stack">

            {{-- CARD 1: WEDDING CALENDAR WITH WATERCOLOR FLOWER --}}
            <section class="mayhen_invitation_crimson_card mayhen_invitation_calendar_card mayhen_invitation_reveal" data-mayhen-section="countdown_calendar">
                <h2 class="mayhen_invitation_calendar_script">Save The Date</h2>
                <p class="mayhen_invitation_calendar_month" data-sync-target="calendar_month_year">{{ $calendarTitle }}</p>

                <div class="mayhen_invitation_calendar_layout">
                    <div class="mayhen_invitation_calendar_box">
                        <div class="mayhen_invitation_calendar_weekdays" aria-hidden="true">
                            <span>T2</span>
                            <span>T3</span>
                            <span>T4</span>
                            <span>T5</span>
                            <span>T6</span>
                            <span>T7</span>
                            <span>CN</span>
                        </div>
                        <div class="mayhen_invitation_calendar_days" data-sync-target="wedding_calendar"></div>
                    </div>

                    <img
                        src="{{ route('templates.asset', ['slug' => $slug, 'path' => 'images/flower-calendar.webp']) }}"
                        alt=""
                        class="mayhen_invitation_calendar_flower"
                        loading="lazy"
                        aria-hidden="true"
                    >
                </div>

                <div class="mayhen_invitation_calendar_footer">
                    <a
                        href="{{ $googleCalendarUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="mayhen_invitation_add_calendar_btn"
                    >
                        <span>Thêm vào Lịch Google</span>
                    </a>
                </div>
            </section>

            {{-- CARD 2: TRÂN TRỌNG KÍNH MỜI & SONG THÂN HAI HỌ --}}
            <section class="mayhen_invitation_crimson_card mayhen_invitation_reveal" data-mayhen-section="parents">
                <h2 class="mayhen_invitation_card_heading">Trân Trọng Kính Mời</h2>
                <p class="mayhen_invitation_guest_greeting">{{ $guestName }}</p>
                <p class="mayhen_invitation_card_subtext">Tới dự bữa tiệc thân mật cùng gia đình chúng tôi</p>

                <p class="mayhen_invitation_time_line">
                    Vào hồi <span data-sync-target="party_time">{{ $partyTime }}</span>
                </p>
                <p class="mayhen_invitation_date_highlight" data-sync-target="wedding_date_digits">{{ $weddingDateDigits }}</p>
                <p class="mayhen_invitation_lunar_line" data-sync-target="wedding_lunar_date">{{ $weddingLunarDate }}</p>

                <div class="mayhen_invitation_venue_block">
                    <p class="mayhen_invitation_venue_name" data-sync-target="party_venue">{{ $partyVenue }}</p>
                    <p class="mayhen_invitation_venue_addr" data-sync-target="event_party_address">{{ $partyAddress }}</p>
                </div>

                <div class="mayhen_invitation_parents_grid">
                    <div class="mayhen_invitation_family_col">
                        <p class="mayhen_invitation_family_side">Nhà Trai</p>
                        <p class="mayhen_invitation_family_parent" data-sync-target="groom_father">{{ $groomFather }}</p>
                        <p class="mayhen_invitation_family_parent" data-sync-target="groom_mother">{{ $groomMother }}</p>
                        <p class="mayhen_invitation_family_addr" data-sync-target="groom_parents_address">{{ $groomParentsAddress }}</p>
                    </div>
                    <div class="mayhen_invitation_family_col">
                        <p class="mayhen_invitation_family_side">Nhà Gái</p>
                        <p class="mayhen_invitation_family_parent" data-sync-target="bride_father">{{ $brideFather }}</p>
                        <p class="mayhen_invitation_family_parent" data-sync-target="bride_mother">{{ $brideMother }}</p>
                        <p class="mayhen_invitation_family_addr" data-sync-target="bride_parents_address">{{ $brideParentsAddress }}</p>
                    </div>
                </div>

                <p class="mayhen_invitation_card_quote">
                    Sự hiện diện của Quý khách là niềm vinh hạnh cho gia đình chúng tôi!
                </p>
            </section>

            {{-- CARD 3: LỄ THÀNH HÔN & BẢN ĐỒ CHỈ ĐƯỜNG --}}
            <section class="mayhen_invitation_crimson_card mayhen_invitation_reveal" data-mayhen-section="events">
                <h2 class="mayhen_invitation_card_heading" data-sync-target="ceremony_type">{{ $ceremonyType }}</h2>
                <p class="mayhen_invitation_card_couple_script" data-sync-target="couple_names">
                    <span data-sync-target="groom_name">{{ $groomName }}</span> &amp; <span data-sync-target="bride_name">{{ $brideName }}</span>
                </p>

                <p class="mayhen_invitation_time_line">
                    <span data-sync-target="wedding_weekday">{{ $weddingWeekday }}</span> · <span data-sync-target="wedding_date_digits">{{ $weddingDateDigits }}</span>
                </p>
                <p class="mayhen_invitation_lunar_line" data-sync-target="wedding_lunar_date">{{ $weddingLunarDate }}</p>

                <div class="mayhen_invitation_ceremony_grid">
                    <div class="mayhen_invitation_ceremony_item">
                        <p class="mayhen_invitation_ceremony_title">Lễ Vu Quy (Nhà Gái)</p>
                        <p class="mayhen_invitation_ceremony_time" data-sync-target="ceremony_time">{{ $ceremonyTime }}</p>
                        <p class="mayhen_invitation_ceremony_addr" data-sync-target="ceremony_address">{{ $ceremonyAddress }}</p>
                    </div>
                    <div class="mayhen_invitation_ceremony_item">
                        <p class="mayhen_invitation_ceremony_title">Lễ Thành Hôn (Nhà Trai)</p>
                        <p class="mayhen_invitation_ceremony_time" data-sync-target="ceremony_groom_time">{{ $ceremonyGroomTime }}</p>
                        <p class="mayhen_invitation_ceremony_addr" data-sync-target="ceremony_groom_address">{{ $ceremonyGroomAddress }}</p>
                    </div>
                </div>

                <p class="mayhen_invitation_event_venue_script" data-sync-target="party_venue">{{ $partyVenue }}</p>
                <p class="mayhen_invitation_venue_addr" data-sync-target="event_party_address">{{ $partyAddress }}</p>
            </section>

            <div class="mayhen_invitation_event_actions">
                <button type="button" class="mayhen_invitation_taupe_btn" data-scroll-target="#mayhen_section_rsvp">
                    Xác nhận tham dự
                </button>
                <a
                    href="{{ $mapLink }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="mayhen_invitation_taupe_btn"
                    data-sync-target="event_party_map_link"
                >
                    Xem bản đồ
                </a>
            </div>
        </div>

        {{-- SECTION 5: TIMELINE (HANDMADE PAPER + BRONZE SPINE & ICONS) --}}
        <section class="mayhen_invitation_timeline_section mayhen_invitation_reveal" data-mayhen-section="timeline">
            <div class="mayhen_invitation_timeline_inner">
                <h2 class="mayhen_invitation_timeline_heading">Timeline</h2>

                <div class="mayhen_invitation_timeline_list">
                    @foreach($timelineItems as $idx => $item)
                        <div class="mayhen_invitation_timeline_row">
                            <div class="mayhen_invitation_timeline_icon_wrap" aria-hidden="true">
                                @if($idx % 4 === 0)
                                    <svg class="mayhen_invitation_timeline_icon" viewBox="0 0 36 36" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M6 30V15a12 12 0 0 1 24 0v15"/>
                                        <path d="M10 30V16a8 8 0 0 1 16 0v14"/>
                                        <path d="M18 11c1.2-2.2 4.5-1.5 4.5 1 0 2-4.5 4.5-4.5 4.5s-4.5-2.5-4.5-4.5c0-2.5 3.3-3.2 4.5-1z"/>
                                    </svg>
                                @elseif($idx % 4 === 1)
                                    <svg class="mayhen_invitation_timeline_icon" viewBox="0 0 36 36" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="14" cy="21" r="7"/>
                                        <circle cx="22" cy="21" r="7"/>
                                        <path d="M18 8l2 4-2 2-2-2 2-4z"/>
                                    </svg>
                                @elseif($idx % 4 === 2)
                                    <svg class="mayhen_invitation_timeline_icon" viewBox="0 0 36 36" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M9 10h8l-1.2 8.2a3.5 3.5 0 0 1-5.6 0L9 10z"/>
                                        <path d="M13 19.5V29m-3 0h6"/>
                                        <path d="M19 10h8l-1.2 8.2a3.5 3.5 0 0 1-5.6 0L19 10z"/>
                                        <path d="M23 19.5V29m-3 0h6"/>
                                    </svg>
                                @else
                                    <svg class="mayhen_invitation_timeline_icon" viewBox="0 0 36 36" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="6" y="12" width="24" height="16" rx="3"/>
                                        <path d="M13 12l2-3h6l2 3"/>
                                        <circle cx="18" cy="20" r="4.5"/>
                                    </svg>
                                @endif
                            </div>
                            <div class="mayhen_invitation_timeline_content">
                                <p class="mayhen_invitation_timeline_time" data-sync-target="timeline.{{ $idx }}.time">{{ $item['time'] ?? '10:00' }}</p>
                                <p class="mayhen_invitation_timeline_title" data-sync-target="timeline.{{ $idx }}.title">{{ $item['title'] ?? 'Nghi thức hôn lễ' }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>

                <p class="mayhen_invitation_timeline_quote" data-sync-target="couple_quote">{{ $coupleQuote }}</p>
            </div>
        </section>

        {{-- SECTION 6: LOVE STORY COLLAGE + GROOM & BRIDE EDITORIAL PROFILES --}}
        <section class="mayhen_invitation_reveal" data-mayhen-section="story">
            <div class="mayhen_invitation_story_dark">
                <div class="mayhen_invitation_story_collage">
                    <div class="mayhen_invitation_story_col">
                        <img src="{{ $galleryUrls[0] }}" alt="Khoảnh khắc chuyện tình 1" class="mayhen_invitation_story_photo mayhen_invitation_story_photo--tall" loading="lazy">
                        <img src="{{ $bridePhotoUrl }}" alt="Khoảnh khắc chuyện tình 3" class="mayhen_invitation_story_photo mayhen_invitation_story_photo--tall" loading="lazy">
                    </div>
                    <div class="mayhen_invitation_story_col mayhen_invitation_story_col--right">
                        <img src="{{ $saveDatePhotoUrl }}" alt="Khoảnh khắc chuyện tình 2" class="mayhen_invitation_story_photo mayhen_invitation_story_photo--tall" data-sync-target="save_date_photo_url" loading="lazy">
                        <img src="{{ $coverPhotoUrl }}" alt="Khoảnh khắc chuyện tình 4" class="mayhen_invitation_story_photo mayhen_invitation_story_photo--wide" loading="lazy">
                    </div>
                </div>

                <h2 class="mayhen_invitation_story_title" data-sync-target="story_title">{{ $storyTitle }}</h2>
                <p class="mayhen_invitation_story_subtitle" data-sync-target="story_subtitle">{{ $storySubtitle }}</p>
                <p class="mayhen_invitation_story_text" data-sync-target="story_content">{{ $storyContent }}</p>
            </div>

            <div class="mayhen_invitation_couple_profiles">
                <article class="mayhen_invitation_profile_card">
                    <div class="mayhen_invitation_profile_img_wrap">
                        <img src="{{ $groomPhotoUrl }}" alt="Chú rể {{ $groomName }}" class="mayhen_invitation_profile_img" data-sync-target="groom_photo_url" loading="lazy">
                    </div>
                    <div class="mayhen_invitation_profile_body mayhen_invitation_profile_body--right">
                        <p class="mayhen_invitation_profile_role">Chú Rể</p>
                        <h3 class="mayhen_invitation_profile_name" data-sync-target="groom_name">{{ $groomName }}</h3>
                        <p class="mayhen_invitation_profile_bio" data-sync-target="groom_bio">{{ $groomBio }}</p>
                    </div>
                </article>

                <article class="mayhen_invitation_profile_card">
                    <div class="mayhen_invitation_profile_body mayhen_invitation_profile_body--left">
                        <p class="mayhen_invitation_profile_role">Cô Dâu</p>
                        <h3 class="mayhen_invitation_profile_name" data-sync-target="bride_name">{{ $brideName }}</h3>
                        <p class="mayhen_invitation_profile_bio" data-sync-target="bride_bio">{{ $brideBio }}</p>
                    </div>
                    <div class="mayhen_invitation_profile_img_wrap">
                        <img src="{{ $bridePhotoUrl }}" alt="Cô dâu {{ $brideName }}" class="mayhen_invitation_profile_img" data-sync-target="bride_photo_url" loading="lazy">
                    </div>
                </article>
            </div>
        </section>

        {{-- SECTION 7: ALBUM ẢNH CƯỚI (10 PHOTOS ASYMMETRIC EDITORIAL GRID + LIGHTBOX) --}}
        <section class="mayhen_invitation_album_section mayhen_invitation_reveal" data-mayhen-section="album">
            <h2 class="mayhen_invitation_album_heading">Album Ảnh Cưới</h2>

            <div class="mayhen_invitation_album_grid">
                {{-- Row 1: Large Left (0) + 2 Stacked Right (1, 2) --}}
                <div class="mayhen_invitation_album_row mayhen_invitation_album_row--left-lg">
                    <button type="button" class="mayhen_invitation_album_tile mayhen_invitation_album_tile--tall" data-lightbox-index="0" aria-label="Xem ảnh cưới 1">
                        <img src="{{ $galleryUrls[0] }}" alt="Ảnh cưới 1" class="mayhen_invitation_album_img" data-sync-target="gallery.0" loading="lazy">
                    </button>
                    <div class="mayhen_invitation_album_subcol">
                        <button type="button" class="mayhen_invitation_album_tile mayhen_invitation_album_tile--sm" data-lightbox-index="1" aria-label="Xem ảnh cưới 2">
                            <img src="{{ $galleryUrls[1] }}" alt="Ảnh cưới 2" class="mayhen_invitation_album_img" data-sync-target="gallery.1" loading="lazy">
                        </button>
                        <button type="button" class="mayhen_invitation_album_tile mayhen_invitation_album_tile--sm" data-lightbox-index="2" aria-label="Xem ảnh cưới 3">
                            <img src="{{ $galleryUrls[2] }}" alt="Ảnh cưới 3" class="mayhen_invitation_album_img" data-sync-target="gallery.2" loading="lazy">
                        </button>
                    </div>
                </div>

                {{-- Row 2: 2 Stacked Left (3, 4) + Large Right (5) --}}
                <div class="mayhen_invitation_album_row mayhen_invitation_album_row--right-lg">
                    <div class="mayhen_invitation_album_subcol">
                        <button type="button" class="mayhen_invitation_album_tile mayhen_invitation_album_tile--sm" data-lightbox-index="3" aria-label="Xem ảnh cưới 4">
                            <img src="{{ $galleryUrls[3] }}" alt="Ảnh cưới 4" class="mayhen_invitation_album_img" data-sync-target="gallery.3" loading="lazy">
                        </button>
                        <button type="button" class="mayhen_invitation_album_tile mayhen_invitation_album_tile--sm" data-lightbox-index="4" aria-label="Xem ảnh cưới 5">
                            <img src="{{ $galleryUrls[4] }}" alt="Ảnh cưới 5" class="mayhen_invitation_album_img" data-sync-target="gallery.4" loading="lazy">
                        </button>
                    </div>
                    <button type="button" class="mayhen_invitation_album_tile mayhen_invitation_album_tile--tall" data-lightbox-index="5" aria-label="Xem ảnh cưới 6">
                        <img src="{{ $galleryUrls[5] }}" alt="Ảnh cưới 6" class="mayhen_invitation_album_img" data-sync-target="gallery.5" loading="lazy">
                    </button>
                </div>

                {{-- Row 3: 3 Equal Portraits (6, 7, 8) --}}
                <div class="mayhen_invitation_album_row mayhen_invitation_album_row--three">
                    <button type="button" class="mayhen_invitation_album_tile mayhen_invitation_album_tile--sm" data-lightbox-index="6" aria-label="Xem ảnh cưới 7">
                        <img src="{{ $galleryUrls[6] }}" alt="Ảnh cưới 7" class="mayhen_invitation_album_img" data-sync-target="gallery.6" loading="lazy">
                    </button>
                    <button type="button" class="mayhen_invitation_album_tile mayhen_invitation_album_tile--sm" data-lightbox-index="7" aria-label="Xem ảnh cưới 8">
                        <img src="{{ $galleryUrls[7] }}" alt="Ảnh cưới 8" class="mayhen_invitation_album_img" data-sync-target="gallery.7" loading="lazy">
                    </button>
                    <button type="button" class="mayhen_invitation_album_tile mayhen_invitation_album_tile--sm" data-lightbox-index="8" aria-label="Xem ảnh cưới 9">
                        <img src="{{ $galleryUrls[8] }}" alt="Ảnh cưới 9" class="mayhen_invitation_album_img" data-sync-target="gallery.8" loading="lazy">
                    </button>
                </div>

                {{-- Row 4: Full-Width Feature Frame (9) --}}
                <button type="button" class="mayhen_invitation_album_tile mayhen_invitation_album_tile--banner" data-lightbox-index="9" aria-label="Xem ảnh cưới 10">
                    <img src="{{ $galleryUrls[9] }}" alt="Ảnh cưới 10" class="mayhen_invitation_album_img" data-sync-target="gallery.9" loading="lazy">
                </button>
            </div>

            <button type="button" class="mayhen_invitation_album_more_btn" data-lightbox-index="0">Xem Thêm</button>
        </section>

        {{-- SECTION 8: ĐÔI LỜI NGÕ & DRESSCODE (GUARDED BY !$isCuratedSeven) --}}
        @if(! $isCuratedSeven)
            <section class="mayhen_invitation_dresscode_section mayhen_invitation_reveal" data-mayhen-section="dresscode">
                <div class="mayhen_invitation_bronze_card">
                    <h2 class="mayhen_invitation_note_heading">Đôi Lời Ngỏ</h2>
                    <div class="mayhen_invitation_note_avatar">
                        <img src="{{ $saveDatePhotoUrl }}" alt="Khoảnh khắc đôi uyên ương" loading="lazy">
                    </div>
                    <p class="mayhen_invitation_note_body">
                        Bữa tiệc được nâng niu, chỉn chu từng chi tiết đang chờ bạn đến tận hưởng khoảnh khắc thiêng liêng nhất trong cuộc đời chúng mình. Sẽ trọn vẹn hơn khi bạn cùng chúng mình ghi lại ký ức vô giá này!
                    </p>

                    <div class="mayhen_invitation_dresscode_divider" aria-hidden="true"></div>
                    <p class="mayhen_invitation_dresscode_label">Dresscode · Quy Định Trang Phục</p>
                    <div class="mayhen_invitation_dresscode_swatches" data-sync-target="dresscode_colors" aria-label="Bảng màu trang phục gợi ý">
                        @foreach($dresscodeColors as $hex)
                            <span class="mayhen_invitation_dresscode_circle" data-color="{{ $hex }}" title="{{ $hex }}"></span>
                        @endforeach
                    </div>
                    <p class="mayhen_invitation_dresscode_note" data-sync-target="dresscode_note">{{ $dresscodeNote }}</p>
                </div>
            </section>
        @endif

        {{-- SECTION 9: MỪNG CƯỚI & VIETQR (GUARDED BY !$isCuratedSeven) --}}
        @if(! $isCuratedSeven)
            <section class="mayhen_invitation_gift_section mayhen_invitation_reveal" data-mayhen-section="gift">
                <div class="mayhen_invitation_gift_inner">
                    <h2 class="mayhen_invitation_gift_heading">Mừng Cưới</h2>
                    <p class="mayhen_invitation_gift_desc">
                        Cảm ơn tất cả tình cảm của cô dì chú bác, bạn bè và anh chị em đã dành cho <span data-sync-target="groom_name">{{ $groomName }}</span> &amp; <span data-sync-target="bride_name">{{ $brideName }}</span>
                    </p>

                    <div class="mayhen_invitation_gift_grid">
                        <div class="mayhen_invitation_gift_person">
                            <div class="mayhen_invitation_gift_avatar">
                                <img src="{{ $groomPhotoUrl }}" alt="Chú rể {{ $groomName }}" loading="lazy">
                            </div>
                            <p class="mayhen_invitation_gift_role">Chú Rể</p>
                            <p class="mayhen_invitation_gift_name" data-sync-target="groom_name">{{ $groomName }}</p>
                            <button type="button" class="mayhen_invitation_gift_btn" data-gift-toggle="groom" aria-expanded="false">Mừng cưới</button>
                        </div>

                        <div class="mayhen_invitation_gift_person">
                            <div class="mayhen_invitation_gift_avatar">
                                <img src="{{ $bridePhotoUrl }}" alt="Cô dâu {{ $brideName }}" loading="lazy">
                            </div>
                            <p class="mayhen_invitation_gift_role">Cô Dâu</p>
                            <p class="mayhen_invitation_gift_name" data-sync-target="bride_name">{{ $brideName }}</p>
                            <button type="button" class="mayhen_invitation_gift_btn" data-gift-toggle="bride" aria-expanded="false">Mừng cưới</button>
                        </div>
                    </div>

                    <div class="mayhen_invitation_gift_qr_drawer" aria-live="polite">
                        <div class="mayhen_invitation_gift_qr_panel" data-gift-panel="groom">
                            <img src="{{ $qrGroomUrl }}" alt="Mã QR Mừng cưới Chú rể" class="mayhen_invitation_gift_qr_img" data-sync-target="qr_groom_image">
                            <span class="mayhen_invitation_gift_bank_line" data-sync-target="groom_bank_name">{{ $groomBankName }}</span>
                            <strong class="mayhen_invitation_gift_stk" data-sync-target="groom_bank_account">{{ $groomBankAccount }}</strong>
                            <span class="mayhen_invitation_gift_owner" data-sync-target="groom_account_name">{{ $groomAccountName }}</span>
                            <button type="button" class="mayhen_invitation_copy_btn" data-copy-target="groom_bank_account">Sao chép STK</button>
                        </div>

                        <div class="mayhen_invitation_gift_qr_panel" data-gift-panel="bride">
                            <img src="{{ $qrBrideUrl }}" alt="Mã QR Mừng cưới Cô dâu" class="mayhen_invitation_gift_qr_img" data-sync-target="qr_bride_image">
                            <span class="mayhen_invitation_gift_bank_line" data-sync-target="bride_bank_name">{{ $brideBankName }}</span>
                            <strong class="mayhen_invitation_gift_stk" data-sync-target="bride_bank_account">{{ $brideBankAccount }}</strong>
                            <span class="mayhen_invitation_gift_owner" data-sync-target="bride_account_name">{{ $brideAccountName }}</span>
                            <button type="button" class="mayhen_invitation_copy_btn" data-copy-target="bride_bank_account">Sao chép STK</button>
                        </div>

                        <p class="mayhen_invitation_feedback" data-feedback-for="gift" aria-live="polite"></p>
                    </div>
                </div>
            </section>
        @endif

        {{-- SECTION 10: RSVP + SIGNATURE CANVAS + WISHES + ENDING (ZERO COUPLE PHOTOS IN RSVP & SIGNATURE!) --}}
        <section class="mayhen_invitation_interactive_wrap mayhen_invitation_reveal" data-mayhen-section="ending,rsvp,wishes">

            {{-- 10.1 RSVP FORM (Pure Sage Paper Surface — ZERO Couple Photos per Rule #8) --}}
            <div class="mayhen_invitation_rsvp_block" id="mayhen_section_rsvp">
                <div class="mayhen_invitation_rsvp_inner">
                    <h2 class="mayhen_invitation_rsvp_script">Save The Date</h2>
                    <p class="mayhen_invitation_rsvp_lead">
                        Đám cưới sẽ trọn vẹn và ý nghĩa hơn khi có sự hiện diện và chúc phúc của bạn. Hãy xác nhận tham dự để <span data-sync-target="groom_name">{{ $groomName }}</span> &amp; <span data-sync-target="bride_name">{{ $brideName }}</span> đón tiếp chu đáo nhất nhé!
                    </p>

                    @if(! empty($isRsvpClosed))
                        <p class="mayhen_invitation_feedback is-visible mayhen_invitation_feedback--err">
                            {{ $rsvpClosedNotice ?? 'Đã hết thời gian xác nhận tham dự.' }}
                        </p>
                    @else
                        <form class="mayhen_invitation_rsvp_form" novalidate>
                            <div class="mayhen_invitation_underline_field">
                                <label class="mayhen_invitation_field_label" for="mayhenHllRsvpName">Họ Tên của bạn *</label>
                                <input
                                    id="mayhenHllRsvpName"
                                    type="text"
                                    name="guest_name"
                                    class="mayhen_invitation_underline_input"
                                    placeholder="Nhập họ tên của bạn..."
                                    maxlength="100"
                                    value="{{ $guestInputDefault }}"
                                    required
                                >
                            </div>

                            <div class="mayhen_invitation_underline_field">
                                <span class="mayhen_invitation_field_label">Bạn sẽ tham gia chứ?</span>
                                <div class="mayhen_invitation_choice_row">
                                    <button type="button" class="mayhen_invitation_rsvp_choice is-selected" data-rsvp-status="attending">Có, tôi sẽ tham gia</button>
                                    <button type="button" class="mayhen_invitation_rsvp_choice" data-rsvp-status="uncertain">Chưa chắc chắn</button>
                                    <button type="button" class="mayhen_invitation_rsvp_choice" data-rsvp-status="declined">Xin lỗi, tôi bận mất rồi!</button>
                                </div>
                            </div>

                            <div class="mayhen_invitation_underline_field">
                                <label class="mayhen_invitation_field_label" for="mayhenHllRsvpSide">Bạn là khách mời của ai?</label>
                                <select id="mayhenHllRsvpSide" class="mayhen_invitation_underline_select">
                                    <option value="Cả hai">Khách mời Cô Dâu &amp; Chú Rể</option>
                                    <option value="Cô Dâu">Khách mời Cô Dâu</option>
                                    <option value="Chú Rể">Khách mời Chú Rể</option>
                                </select>
                            </div>

                            <div class="mayhen_invitation_rsvp_bottom_row">
                                <div class="mayhen_invitation_rsvp_counts">
                                    <div class="mayhen_invitation_underline_field">
                                        <label class="mayhen_invitation_field_label" for="mayhenHllRsvpAdults">Người lớn</label>
                                        <select id="mayhenHllRsvpAdults" class="mayhen_invitation_underline_select">
                                            <option value="1" selected>1 người</option>
                                            <option value="2">2 người</option>
                                            <option value="3">3 người</option>
                                            <option value="4">4 người</option>
                                            <option value="5">5 người</option>
                                        </select>
                                    </div>
                                    <div class="mayhen_invitation_underline_field">
                                        <label class="mayhen_invitation_field_label" for="mayhenHllRsvpChildren">Trẻ em</label>
                                        <select id="mayhenHllRsvpChildren" class="mayhen_invitation_underline_select">
                                            <option value="0" selected>0 bé</option>
                                            <option value="1">1 bé</option>
                                            <option value="2">2 bé</option>
                                            <option value="3">3 bé</option>
                                        </select>
                                    </div>
                                </div>

                                <button type="submit" class="mayhen_invitation_rsvp_submit_btn">Phản hồi</button>
                            </div>

                            <div class="mayhen_invitation_underline_field">
                                <label class="mayhen_invitation_field_label" for="mayhenHllRsvpNote">Ghi chú thêm (nếu có)</label>
                                <input id="mayhenHllRsvpNote" type="text" maxlength="400" class="mayhen_invitation_underline_input" placeholder="Ghi chú ăn chay hoặc lời nhắn ngắn...">
                            </div>

                            <p class="mayhen_invitation_feedback" data-feedback-for="rsvp" aria-live="polite"></p>
                        </form>
                    @endif

                    <div class="mayhen_invitation_rsvp_ornament" aria-hidden="true">
                        <span class="mayhen_invitation_rsvp_ornament_line"></span>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                        </svg>
                        <span class="mayhen_invitation_rsvp_ornament_line"></span>
                    </div>
                </div>
            </div>

            {{-- 10.2 ELECTRONIC SIGNATURE BOOK (Pure Paper & Wax Seal Vector — ZERO Couple Photos per Rule #8) --}}
            <div class="mayhen_invitation_signature_block mayhen_invitation_signature">
                <div class="mayhen_invitation_sig_seal" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 19l7-7 3 3-7 7-3-3z"/>
                        <path d="M18 13l-1.5-7.5L2 2l3.5 14.5L13 18l5-5z"/>
                        <path d="M2 2l7.586 7.586"/>
                    </svg>
                </div>
                <h2 class="mayhen_invitation_sig_heading">Ký Tên Lưu Niệm</h2>
                <p class="mayhen_invitation_sig_desc">Lưu lại nét chữ ký chúc phúc trên trang sổ kỷ niệm của đôi uyên ương.</p>

                <input
                    id="mayhenHllSignerName"
                    type="text"
                    class="mayhen_invitation_sig_input"
                    placeholder="Nhập họ tên người ký..."
                    maxlength="100"
                    value="{{ $guestInputDefault }}"
                    aria-label="Họ tên người ký"
                >

                <div class="mayhen_invitation_signature_bg">
                    <canvas class="mayhen_invitation_signature_canvas" aria-label="Khung ký tên điện tử"></canvas>
                </div>

                <div class="mayhen_invitation_signature_actions">
                    <button type="button" class="mayhen_invitation_sig_btn" data-sig-action="clear">Xóa chữ ký</button>
                    <button type="button" class="mayhen_invitation_sig_btn" data-sig-action="preview">Xem trước</button>
                    <button type="button" class="mayhen_invitation_sig_btn mayhen_invitation_sig_btn--primary" data-sig-action="save">Lưu chữ ký</button>
                </div>

                <div class="mayhen_invitation_signature_preview" aria-live="polite">
                    <img src="" alt="Xem trước chữ ký">
                    <a href="#" download="chu-ky-luu-niem.png" class="mayhen_invitation_copy_btn">Tải ảnh PNG</a>
                </div>
                <p class="mayhen_invitation_feedback" data-feedback-for="signature" aria-live="polite"></p>
            </div>

            {{-- 10.3 WISHES GUESTBOOK (Pasiona Blush Panel + Preset Wishes + Mauve Pill) --}}
            <div class="mayhen_invitation_wishes_block mayhen_invitation_wishes">
                <h2 class="mayhen_invitation_wishes_heading">Gửi lời chúc mừng tới<br>Dâu Rể</h2>

                <form class="mayhen_invitation_wish_form" novalidate>
                    <div class="mayhen_invitation_wishes_panel">
                        <div class="mayhen_invitation_wishes_row">
                            <input
                                id="mayhenHllWishName"
                                type="text"
                                name="name"
                                class="mayhen_invitation_box_input"
                                placeholder="Họ và Tên *"
                                maxlength="100"
                                value="{{ $guestInputDefault }}"
                                required
                                aria-label="Họ và tên người gửi lời chúc"
                            >
                            <select id="mayhenHllWishRelation" class="mayhen_invitation_box_select" aria-label="Mối quan hệ">
                                <option value="">Bạn Dâu Rể</option>
                                <option value="Bạn Cô Dâu">Bạn Cô Dâu</option>
                                <option value="Bạn Chú Rể">Bạn Chú Rể</option>
                                <option value="Người thân gia đình">Người thân gia đình</option>
                                <option value="Đồng nghiệp">Đồng nghiệp</option>
                            </select>
                        </div>

                        <textarea
                            id="mayhenHllWishMsg"
                            name="message"
                            rows="3"
                            maxlength="1000"
                            class="mayhen_invitation_box_textarea"
                            placeholder="Nhập lời chúc của bạn..."
                            required
                            aria-label="Nội dung lời chúc"
                        ></textarea>

                        <select id="mayhenHllWishPreset" class="mayhen_invitation_box_select" aria-label="Lời chúc gợi ý sẵn">
                            <option value="">— Chọn lời chúc gợi ý sẵn —</option>
                            <option value="Chúc hai bạn trăm năm hạnh phúc, mãi bình yên và rạng rỡ bên nhau!">Chúc hai bạn trăm năm hạnh phúc, mãi bình yên...</option>
                            <option value="Mừng ngày chung đôi! Chúc gia đình nhỏ luôn ngập tràn tiếng cười và yêu thương.">Mừng ngày chung đôi! Chúc gia đình nhỏ ngập tràn tiếng cười...</option>
                            <option value="Chúc Cô Dâu và Chú Rể bạc đầu giai lão, sớm đón tin vui!">Chúc Cô Dâu và Chú Rể bạc đầu giai lão...</option>
                            <option value="Thật hạnh phúc khi được chung vui cùng hai bạn. Chúc hành trình mới thật ngọt ngào!">Thật hạnh phúc khi được chung vui cùng hai bạn...</option>
                        </select>

                        <button type="submit" class="mayhen_invitation_wish_submit_btn">Gửi lời chúc cho Dâu Rể</button>
                        <p class="mayhen_invitation_feedback" data-feedback-for="wish" aria-live="polite"></p>
                    </div>
                </form>

                <div class="mayhen_invitation_wish_list" aria-label="Danh sách lời chúc của khách mời">
                    @forelse($wishes ?? [] as $wish)
                        <article class="mayhen_invitation_wish_item">
                            <div class="mayhen_invitation_wish_head">
                                <strong class="mayhen_invitation_wish_name">{{ $wish->name }}</strong>
                                <span class="mayhen_invitation_wish_time">{{ optional($wish->created_at)->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y') }}</span>
                            </div>
                            <p class="mayhen_invitation_wish_msg">{{ $wish->message }}</p>
                            @if(! empty($wish->reply))
                                <p class="mayhen_invitation_wish_reply">Phản hồi từ {{ $groomName }} &amp; {{ $brideName }}: {{ $wish->reply }}</p>
                            @endif
                        </article>
                    @empty
                        <article class="mayhen_invitation_wish_item">
                            <div class="mayhen_invitation_wish_head">
                                <strong class="mayhen_invitation_wish_name">Hoàng Anh &amp; Minh Châu</strong>
                                <span class="mayhen_invitation_wish_time">Mây Hẹn</span>
                            </div>
                            <p class="mayhen_invitation_wish_msg">Chúc hai bạn trăm năm hạnh phúc, mãi nắm tay nhau đi qua thật nhiều mùa hoa đẹp!</p>
                        </article>
                    @endforelse
                </div>
            </div>

            {{-- 10.4 THANK YOU ENDING FOOTER (Guarded by !$isCuratedSeven) --}}
            @if(! $isCuratedSeven)
                <footer class="mayhen_invitation_ending">
                    <div class="mayhen_invitation_ending_hearts" aria-hidden="true">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
                    </div>
                    <h2 class="mayhen_invitation_ending_title" data-sync-target="thank_you_title">{{ $thankYouTitle }}</h2>
                    <p class="mayhen_invitation_ending_couple" data-sync-target="couple_names">
                        <span data-sync-target="groom_name">{{ $groomName }}</span> - <span data-sync-target="bride_name">{{ $brideName }}</span>
                    </p>
                    <p class="mayhen_invitation_ending_quote" data-sync-target="thank_you_quote">{{ $thankYouQuote }}</p>

                    <div class="mayhen_invitation_ending_portrait_wrap">
                        <div class="mayhen_invitation_ending_portrait_circle">
                            <img src="{{ $footerPhotoUrl }}" alt="Ảnh kết thiệp {{ $groomName }} và {{ $brideName }}" loading="lazy">
                        </div>
                        <img
                            src="{{ route('templates.asset', ['slug' => $slug, 'path' => 'images/ending-flower.webp']) }}"
                            alt=""
                            class="mayhen_invitation_ending_flower"
                            loading="lazy"
                            aria-hidden="true"
                        >
                    </div>

                    <div class="mayhen_invitation_ending_ribbon">
                        Happy Wedding - <span data-sync-target="groom_name">{{ $groomName }}</span> &amp; <span data-sync-target="bride_name">{{ $brideName }}</span>
                    </div>
                </footer>
            @else
                <footer class="mayhen_invitation_ending">
                    <p class="mayhen_invitation_ending_quote" data-sync-target="thank_you_quote">{{ $thankYouQuote }}</p>
                    <div class="mayhen_invitation_ending_ribbon">
                        Happy Wedding - <span data-sync-target="groom_name">{{ $groomName }}</span> &amp; <span data-sync-target="bride_name">{{ $brideName }}</span>
                    </div>
                </footer>
            @endif
        </section>
    </main>
</div>
@endsection

@section('modals')
<div class="mayhen_invitation_lightbox" role="dialog" aria-modal="true" aria-label="Xem ảnh cưới phóng to">
    <button type="button" class="mayhen_invitation_lightbox_btn mayhen_invitation_lightbox_close" aria-label="Đóng">×</button>
    <button type="button" class="mayhen_invitation_lightbox_btn mayhen_invitation_lightbox_prev" aria-label="Ảnh trước">‹</button>
    <img src="" alt="Ảnh cưới phóng to" class="mayhen_invitation_lightbox_img">
    <button type="button" class="mayhen_invitation_lightbox_btn mayhen_invitation_lightbox_next" aria-label="Ảnh tiếp theo">›</button>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ route('templates.asset', ['slug' => $slug, 'path' => 'script.js']) }}?v=1.0.0"></script>
@endpush
