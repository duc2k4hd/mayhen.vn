@extends('client.layouts.invitation')

@php
    $slug = 'vuon-nha-no-dung-mua-cuoi';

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

    // Couple & Date defaults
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
    $slogan = trim((string) ($extraData['slogan'] ?? 'Trong khu vườn nắng ấm, chúng mình gặp nhau đúng mùa hoa nở')) ?: 'Trong khu vườn nắng ấm, chúng mình gặp nhau đúng mùa hoa nở';

    // Story
    $storyTitle = trim((string) ($extraData['story_title'] ?? 'Chuyện Tình Yêu')) ?: 'Chuyện Tình Yêu';
    $storySubtitle = trim((string) ($extraData['story_subtitle'] ?? 'Mùa Hoa Nở Trong Vườn Nhà')) ?: 'Mùa Hoa Nở Trong Vườn Nhà';
    $coupleQuote = trim((string) ($extraData['couple_quote'] ?? 'Hạnh phúc không ở đâu xa, mà là khoảnh khắc ta chọn đi cùng nhau qua từng mùa nắng dịu.')) ?: 'Hạnh phúc không ở đâu xa, mà là khoảnh khắc ta chọn đi cùng nhau qua từng mùa nắng dịu.';
    $storyContent = trim((string) ($extraData['story_content'] ?? 'Từ những buổi chiều trò chuyện bình yên cho đến ngày chung đôi hôm nay, mỗi chặng đường đi qua đều trở thành kỷ niệm ấm áp nhất. Sự hiện diện của gia đình và những người thương quý sẽ khiến ngày vui của chúng mình trọn vẹn hơn bao giờ hết.')) ?: 'Từ những buổi chiều trò chuyện bình yên cho đến ngày chung đôi hôm nay, mỗi chặng đường đi qua đều trở thành kỷ niệm ấm áp nhất. Sự hiện diện của gia đình và những người thương quý sẽ khiến ngày vui của chúng mình trọn vẹn hơn bao giờ hết.';

    // Parents & Portraits
    $groomFather = trim((string) ($extraData['groom_father'] ?? 'Ông Nguyễn Văn Hùng')) ?: 'Ông Nguyễn Văn Hùng';
    $groomMother = trim((string) ($extraData['groom_mother'] ?? 'Bà Lê Thị Thu')) ?: 'Bà Lê Thị Thu';
    $groomParentsAddress = trim((string) ($extraData['groom_parents_address'] ?? 'Quận 1, TP. Hồ Chí Minh')) ?: 'Quận 1, TP. Hồ Chí Minh';
    $brideFather = trim((string) ($extraData['bride_father'] ?? 'Ông Trần Quốc Bảo')) ?: 'Ông Trần Quốc Bảo';
    $brideMother = trim((string) ($extraData['bride_mother'] ?? 'Bà Phạm Thị Mai')) ?: 'Bà Phạm Thị Mai';
    $brideParentsAddress = trim((string) ($extraData['bride_parents_address'] ?? 'Quận 3, TP. Hồ Chí Minh')) ?: 'Quận 3, TP. Hồ Chí Minh';
    $groomBio = trim((string) ($extraData['groom_bio'] ?? 'Điềm đạm, ấm áp và luôn là điểm tựa bình yên nhất.')) ?: 'Điềm đạm, ấm áp và luôn là điểm tựa bình yên nhất.';
    $brideBio = trim((string) ($extraData['bride_bio'] ?? 'Dịu dàng, tinh tế và mang nắng ấm vào khu vườn nhỏ.')) ?: 'Dịu dàng, tinh tế và mang nắng ấm vào khu vườn nhỏ.';

    // Events & Countdown
    $partyTime = trim((string) ($extraData['party_time'] ?? '18:00')) ?: '18:00';
    $countdownTime = trim((string) ($extraData['event_target_time'] ?? $partyTime)) ?: $partyTime;
    if (! preg_match('/^\d{1,2}:\d{2}$/', $countdownTime)) {
        $countdownTime = '18:00';
    }
    $countdownTime = str_pad($countdownTime, 5, '0', STR_PAD_LEFT);
    $targetIso = $weddingDate->format('Y-m-d').'T'.$countdownTime.':00+07:00';

    $partyVenue = trim((string) ($extraData['party_venue'] ?? 'Trung Tâm Hội Nghị White Palace')) ?: 'Trung Tâm Hội Nghị White Palace';
    $partyAddress = trim((string) ($extraData['event_party_address'] ?? '194 Hoàng Văn Thụ, Phường 9, Quận Phú Nhuận, TP. Hồ Chí Minh')) ?: '194 Hoàng Văn Thụ, Phường 9, Quận Phú Nhuận, TP. Hồ Chí Minh';
    $ceremonyTime = trim((string) ($extraData['ceremony_time'] ?? '08:00')) ?: '08:00';
    $ceremonyAddress = trim((string) ($extraData['ceremony_address'] ?? 'Tư gia Nhà Gái · Quận 3, TP. Hồ Chí Minh')) ?: 'Tư gia Nhà Gái · Quận 3, TP. Hồ Chí Minh';
    $ceremonyGroomTime = trim((string) ($extraData['ceremony_groom_time'] ?? '09:30')) ?: '09:30';
    $ceremonyGroomAddress = trim((string) ($extraData['ceremony_groom_address'] ?? 'Tư gia Nhà Trai · Quận 1, TP. Hồ Chí Minh')) ?: 'Tư gia Nhà Trai · Quận 1, TP. Hồ Chí Minh';

    $rawMapLink = trim((string) ($extraData['event_party_map_link'] ?? ''));
    $mapLink = (str_starts_with($rawMapLink, 'https://maps.google.com') || str_starts_with($rawMapLink, 'https://www.google.com/maps'))
        ? $rawMapLink
        : 'https://maps.google.com/?q='.urlencode($partyVenue.', '.$partyAddress);
    $mapEmbedUrl = 'https://maps.google.com/maps?q='.urlencode($partyVenue.', '.$partyAddress).'&t=&z=15&ie=UTF8&iwloc=&output=embed';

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
        ['time' => '17:30', 'title' => 'Đón khách & Chụp ảnh lưu niệm'],
        ['time' => '18:00', 'title' => 'Cử hành nghi thức hôn lễ'],
        ['time' => '18:30', 'title' => 'Cắt bánh & Nâng ly chúc mừng'],
        ['time' => '19:00', 'title' => 'Khai tiệc & Chung vui'],
        ['time' => '20:30', 'title' => 'Giao lưu & Kết thúc tiệc'],
    ];
    $timelineItems = is_array($extraData['timeline'] ?? null) && count($extraData['timeline']) > 0
        ? array_slice(array_values($extraData['timeline']), 0, 6)
        : $defaultTimeline;

    // Dresscode
    $dresscodeColorsRaw = trim((string) ($extraData['dresscode_colors'] ?? '#001a08,#e1bc7c,#3b5d3b,#f5e6c8'));
    $dresscodeColors = array_values(array_filter(array_map('trim', explode(',', $dresscodeColorsRaw)), static fn (string $hex): bool => (bool) preg_match('/^#[0-9a-fA-F]{3,8}$/', $hex)));
    if ($dresscodeColors === []) {
        $dresscodeColors = ['#001a08', '#e1bc7c', '#3b5d3b', '#f5e6c8'];
    }
    $dresscodeNote = trim((string) ($extraData['dresscode_note'] ?? 'Rất mong quý khách diện trang phục mang sắc xanh rừng, vàng kem hoặc nâu ấm đồng điệu cùng không gian tiệc.')) ?: 'Rất mong quý khách diện trang phục mang sắc xanh rừng, vàng kem hoặc nâu ấm đồng điệu cùng không gian tiệc.';

    // Gallery (10 local photos)
    $rawGallery = is_array($extraData['gallery'] ?? null) ? array_values($extraData['gallery']) : [];
    $galleryUrls = [];
    for ($i = 0; $i < 10; $i++) {
        $num = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
        $galleryUrls[] = $resolveAsset("assets/images/gallery-{$num}.webp", is_string($rawGallery[$i] ?? null) ? $rawGallery[$i] : null);
    }

    // Images & Audio
    $coverPhotoUrl = $resolveAsset('assets/images/hero-couple.webp', $wedding->cover_photo_url ?? ($extraData['hero_photo_url'] ?? null));
    $saveDatePhotoUrl = $resolveAsset('assets/images/save-date.webp', $extraData['save_date_photo_url'] ?? null);
    $groomPhotoUrl = $resolveAsset('assets/images/groom-portrait.webp', $extraData['groom_photo_url'] ?? null);
    $bridePhotoUrl = $resolveAsset('assets/images/bride-portrait.webp', $extraData['bride_photo_url'] ?? null);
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
    $thankYouTitle = trim((string) ($extraData['thank_you_title'] ?? 'Cảm Ơn Quý Khách')) ?: 'Cảm Ơn Quý Khách';
    $thankYouQuote = trim((string) ($extraData['thank_you_quote'] ?? 'Sự hiện diện của quý khách là niềm vinh hạnh lớn lao của gia đình chúng tôi!')) ?: 'Sự hiện diện của quý khách là niềm vinh hạnh lớn lao của gia đình chúng tôi!';

    $guestName = trim((string) ($guest->name ?? 'Quý Khách')) ?: 'Quý Khách';
    $signatureEndpoint = (! $isPreview && isset($invitation) && $invitation->id)
        ? route('invitation.signature.save', $invitation->id)
        : '';

    $groomInitial = mb_strtoupper(mb_substr($groomName, 0, 1, 'UTF-8'), 'UTF-8');
    $brideInitial = mb_strtoupper(mb_substr($brideName, 0, 1, 'UTF-8'), 'UTF-8');

    $rootStateClasses = $autoOpened ? 'mayhen_invitation_root--embed' : '';
    $calendarTitle = 'Tháng '.(int) $weddingMonth.' / '.$weddingYear;
@endphp

@section('title', "Thiệp Cưới {$groomName} & {$brideName} — Vườn Nhà Nở Đúng Mùa Cưới | Mây Hẹn")

@push('fonts')
    <link rel="preload" href="{{ route('templates.asset', ['slug' => $slug, 'path' => 'fonts/EBGaramond-Variable.woff2']) }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ route('templates.asset', ['slug' => $slug, 'path' => 'fonts/Lora-Regular.woff2']) }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ route('templates.asset', ['slug' => $slug, 'path' => 'fonts/TheNautigal-Regular.woff2']) }}" as="font" type="font/woff2" crossorigin>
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
    data-guest-name="{{ $guestName !== 'Quý Khách' ? $guestName : '' }}"
    data-rsvp-closed="{{ ! empty($isRsvpClosed) ? 'true' : 'false' }}"
>
    {{-- Audio Element (Takes over from default music-dock cleanly) --}}
    <audio
        preload="none"
        loop
        playsinline
        class="mayhen_invitation_audio"
        data-mayhen-audio
        data-sync-target="music_url"
        @if($musicUrl) src="{{ $musicUrl }}" @endif
    ></audio>

    {{-- Floating Music Equalizer Button --}}
    <div class="mayhen_invitation_music_dock">
        <button type="button" class="mayhen_invitation_music_btn" aria-label="Phát nhạc" title="Phát nhạc">
            <span class="mayhen_invitation_music_eq" aria-hidden="true">
                <span class="mayhen_invitation_music_bar"></span>
                <span class="mayhen_invitation_music_bar"></span>
                <span class="mayhen_invitation_music_bar"></span>
                <span class="mayhen_invitation_music_bar"></span>
            </span>
        </button>
    </div>

    {{-- OPENING SCREEN (Hidden immediately when $autoOpened / Studio Embed) --}}
    @if(! $autoOpened)
        <div class="mayhen_invitation_opening" data-mayhen-section="opening" aria-label="Màn mở thiệp cưới">
            <div class="mayhen_invitation_opening_leaves" aria-hidden="true"></div>

            <div class="mayhen_invitation_opening_card">
                <img
                    src="{{ route('templates.asset', ['slug' => $slug, 'path' => 'images/decor/flower2-decoration.webp']) }}"
                    alt=""
                    class="mayhen_invitation_opening_decor mayhen_invitation_opening_decor--tl"
                >
                <img
                    src="{{ route('templates.asset', ['slug' => $slug, 'path' => 'images/decor/flower2-decoration.webp']) }}"
                    alt=""
                    class="mayhen_invitation_opening_decor mayhen_invitation_opening_decor--br"
                >

                <div class="mayhen_invitation_opening_seal_wrap">
                    <span class="mayhen_invitation_opening_seal_ring" aria-hidden="true"></span>
                    <span class="mayhen_invitation_opening_seal" data-mayhen-wax-seal aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                        </svg>
                    </span>
                </div>

                <h1 class="mayhen_invitation_opening_names" data-sync-target="couple_names">
                    <span data-sync-target="groom_name">{{ $groomName }}</span>
                    <span class="mayhen_invitation_opening_amp">&amp;</span>
                    <span data-sync-target="bride_name">{{ $brideName }}</span>
                </h1>

                <div class="mayhen_invitation_opening_rule" aria-hidden="true">❦</div>

                <p class="mayhen_invitation_opening_date" data-sync-target="wedding_date_digits">{{ $weddingDateDigits }}</p>
                <p class="mayhen_invitation_opening_invite">Thân Mời · {{ $guestName }}</p>

                <button type="button" class="mayhen_invitation_open_btn">Mở thiệp</button>
            </div>
        </div>
    @endif

    {{-- MAIN INVITATION CARD WRAPPER --}}
    <main class="mayhen_invitation_card_wrapper mayhen_invitation_ladi_wraper">

        {{-- SECTION 1: HERO COVER --}}
        <section class="mayhen_invitation_hero" data-mayhen-section="hero">
            <img
                src="{{ route('templates.asset', ['slug' => $slug, 'path' => 'images/decor/leaf-background.webp']) }}"
                alt=""
                class="mayhen_invitation_hero_leaf_bg"
                aria-hidden="true"
            >
            <img
                src="{{ route('templates.asset', ['slug' => $slug, 'path' => 'images/decor/house-background.webp']) }}"
                alt=""
                class="mayhen_invitation_hero_house_bg"
                aria-hidden="true"
            >

            <div class="mayhen_invitation_hero_inner">
                <p class="mayhen_invitation_hero_eyebrow">
                    THE WEDDING OF · <span class="mayhen_invitation_ladi_headline_ceremony_type" data-sync-target="ceremony_type">{{ $ceremonyType }}</span>
                </p>

                <h2 class="mayhen_invitation_hero_couple" data-sync-target="couple_names">
                    <span class="mayhen_invitation_ladi_headline_name_groom" data-sync-target="groom_name">{{ $groomName }}</span>
                    <span class="mayhen_invitation_hero_amp">&amp;</span>
                    <span class="mayhen_invitation_ladi_headline_name_bride" data-sync-target="bride_name">{{ $brideName }}</span>
                </h2>

                <div class="mayhen_invitation_polaroid_wrap">
                    <div class="mayhen_invitation_polaroid_card">
                        <span class="mayhen_invitation_polaroid_tape" aria-hidden="true"></span>
                        <div class="mayhen_invitation_hero_media">
                            <img
                                src="{{ $coverPhotoUrl }}"
                                alt="{{ $groomName }} &amp; {{ $brideName }}"
                                class="mayhen_invitation_ladi_image"
                                data-sync-target="cover_photo_url"
                            >
                        </div>
                        <img
                            src="{{ route('templates.asset', ['slug' => $slug, 'path' => 'images/decor/flower2-decoration.webp']) }}"
                            alt=""
                            class="mayhen_invitation_polaroid_flower"
                            aria-hidden="true"
                        >
                        <span class="mayhen_invitation_polaroid_seal" data-mayhen-wax-seal aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                            </svg>
                        </span>
                    </div>
                </div>

                <p class="mayhen_invitation_hero_date_digits mayhen_invitation_ladi_headline_wedding_day" data-sync-target="wedding_date_digits">{{ $weddingDateDigits }}</p>
                <p class="mayhen_invitation_hero_lunar mayhen_invitation_ladi_paragraph_lunar_calendar" data-sync-target="wedding_lunar_date">({{ $weddingLunarDate }})</p>
                <p class="mayhen_invitation_hero_slogan mayhen_invitation_ladi_paragraph_slogan" data-sync-target="slogan">{{ $slogan }}</p>
            </div>
        </section>

        {{-- SECTION 2: LOVE STORY & QUOTE --}}
        <section class="mayhen_invitation_section mayhen_invitation_story mayhen_invitation_quote mayhen_invitation_reveal" data-mayhen-section="story">
            <div class="mayhen_invitation_story_card">
                <p class="mayhen_invitation_sub_kicker">Love Story</p>
                <h2 class="mayhen_invitation_heading mayhen_invitation_ladi_headline_story" data-sync-target="story_title">{{ $storyTitle }}</h2>

                <div class="mayhen_invitation_story_frame">
                    <img
                        src="{{ $saveDatePhotoUrl }}"
                        alt="{{ $storyTitle }}"
                        class="mayhen_invitation_story_img"
                        loading="lazy"
                        data-sync-target="save_date_photo_url"
                    >
                </div>

                <h3 class="mayhen_invitation_story_subtitle" data-sync-target="story_subtitle">{{ $storySubtitle }}</h3>
                <blockquote class="mayhen_invitation_quote_text" data-sync-target="couple_quote">“{{ $coupleQuote }}”</blockquote>
                <p class="mayhen_invitation_story_content" data-sync-target="story_content">{{ $storyContent }}</p>

                <div class="mayhen_invitation_monogram">
                    <span data-monogram-role="groom">{{ $groomInitial }}</span>
                    <span aria-hidden="true">&amp;</span>
                    <span data-monogram-role="bride">{{ $brideInitial }}</span>
                </div>
            </div>
        </section>

        {{-- SECTION 3: PARENTS & COUPLE (THÔNG TIN LỄ CƯỚI) --}}
        <section class="mayhen_invitation_section mayhen_invitation_parents mayhen_invitation_couple mayhen_invitation_reveal" data-mayhen-section="parents">
            <div class="mayhen_invitation_linen_card">
                <p class="mayhen_invitation_sub_kicker">Hai Bên Gia Đình</p>
                <h2 class="mayhen_invitation_heading">Thông Tin Lễ Cưới</h2>

                <div class="mayhen_invitation_family_grid">
                    <div class="mayhen_invitation_family_col">
                        <p class="mayhen_invitation_family_role">Nhà Trai</p>
                        <span class="mayhen_invitation_family_parent" data-sync-target="groom_father">{{ $groomFather }}</span>
                        <span class="mayhen_invitation_family_parent" data-sync-target="groom_mother">{{ $groomMother }}</span>
                        <p class="mayhen_invitation_family_addr" data-sync-target="groom_parents_address">{{ $groomParentsAddress }}</p>
                    </div>
                    <div class="mayhen_invitation_family_col">
                        <p class="mayhen_invitation_family_role">Nhà Gái</p>
                        <span class="mayhen_invitation_family_parent" data-sync-target="bride_father">{{ $brideFather }}</span>
                        <span class="mayhen_invitation_family_parent" data-sync-target="bride_mother">{{ $brideMother }}</span>
                        <p class="mayhen_invitation_family_addr" data-sync-target="bride_parents_address">{{ $brideParentsAddress }}</p>
                    </div>
                </div>

                <p class="mayhen_invitation_family_notice">Trân trọng báo tin lễ thành hôn của con chúng tôi</p>

                <div class="mayhen_invitation_couple_names_stack">
                    <h3 class="mayhen_invitation_couple_name_lg" data-sync-target="groom_name">{{ $groomName }}</h3>
                    <span class="mayhen_invitation_couple_order">Trưởng Nam</span>
                    <span class="mayhen_invitation_opening_amp">&amp;</span>
                    <h3 class="mayhen_invitation_couple_name_lg" data-sync-target="bride_name">{{ $brideName }}</h3>
                    <span class="mayhen_invitation_couple_order">Út Nữ</span>
                </div>

                <div class="mayhen_invitation_portraits_grid">
                    <div class="mayhen_invitation_portrait_card">
                        <img
                            src="{{ $groomPhotoUrl }}"
                            alt="Chú rể {{ $groomName }}"
                            class="mayhen_invitation_portrait_img"
                            loading="lazy"
                            data-sync-target="groom_photo_url"
                        >
                        <strong class="mayhen_invitation_family_parent" data-sync-target="groom_name">{{ $groomName }}</strong>
                        <p class="mayhen_invitation_portrait_bio" data-sync-target="groom_bio">{{ $groomBio }}</p>
                    </div>
                    <div class="mayhen_invitation_portrait_card">
                        <img
                            src="{{ $bridePhotoUrl }}"
                            alt="Cô dâu {{ $brideName }}"
                            class="mayhen_invitation_portrait_img"
                            loading="lazy"
                            data-sync-target="bride_photo_url"
                        >
                        <strong class="mayhen_invitation_family_parent" data-sync-target="bride_name">{{ $brideName }}</strong>
                        <p class="mayhen_invitation_portrait_bio" data-sync-target="bride_bio">{{ $brideBio }}</p>
                    </div>
                </div>

                <img
                    src="{{ route('templates.asset', ['slug' => $slug, 'path' => 'images/decor/flower2-decoration.webp']) }}"
                    alt=""
                    class="mayhen_invitation_edge_flower mayhen_invitation_edge_flower--br"
                    aria-hidden="true"
                >
            </div>
        </section>

        {{-- SECTION 4: COUNTDOWN & CALENDAR (THÔNG TIN TIỆC CƯỚI & LỊCH THÁNG) --}}
        <section class="mayhen_invitation_section mayhen_invitation_countdown_calendar mayhen_invitation_reveal" data-mayhen-section="countdown_calendar">
            <div class="mayhen_invitation_linen_card">
                <p class="mayhen_invitation_sub_kicker">Save The Date</p>
                <h2 class="mayhen_invitation_heading">Thông Tin Tiệc Cưới</h2>

                <p class="mayhen_invitation_family_notice">
                    Tiệc cưới diễn ra vào lúc <strong data-sync-target="party_time">{{ $partyTime }}</strong>
                </p>

                <div class="mayhen_invitation_date_trio">
                    <span class="mayhen_invitation_date_trio_side" data-sync-target="wedding_weekday">{{ $weddingWeekday }}</span>
                    <span class="mayhen_invitation_date_trio_day" data-sync-target="wedding_day">{{ $weddingDay }}</span>
                    <span class="mayhen_invitation_date_trio_side">Tháng <span data-sync-target="wedding_month">{{ $weddingMonth }}</span></span>
                </div>
                <p class="mayhen_invitation_date_year" data-sync-target="wedding_year">{{ $weddingYear }}</p>
                <p class="mayhen_invitation_hero_lunar" data-sync-target="wedding_lunar_date">({{ $weddingLunarDate }})</p>

                {{-- Real-time Countdown --}}
                <div class="mayhen_invitation_countdown" data-countdown="{{ $targetIso }}">
                    <div class="mayhen_invitation_cd_box">
                        <span class="mayhen_invitation_cd_val mayhen_invitation_cd_day" data-sync-target="countdown_day">00</span>
                        <span class="mayhen_invitation_cd_lbl">Ngày</span>
                    </div>
                    <div class="mayhen_invitation_cd_box">
                        <span class="mayhen_invitation_cd_val mayhen_invitation_cd_hour" data-sync-target="countdown_hour">00</span>
                        <span class="mayhen_invitation_cd_lbl">Giờ</span>
                    </div>
                    <div class="mayhen_invitation_cd_box">
                        <span class="mayhen_invitation_cd_val mayhen_invitation_cd_min" data-sync-target="countdown_min">00</span>
                        <span class="mayhen_invitation_cd_lbl">Phút</span>
                    </div>
                    <div class="mayhen_invitation_cd_box">
                        <span class="mayhen_invitation_cd_val mayhen_invitation_cd_sec" data-sync-target="countdown_sec">00</span>
                        <span class="mayhen_invitation_cd_lbl">Giây</span>
                    </div>
                </div>

                {{-- Dark Brown Calendar Widget --}}
                <div class="mayhen_invitation_calendar">
                    <p class="mayhen_invitation_calendar_month_year" data-sync-target="calendar_month_year">{{ $calendarTitle }}</p>
                    <div class="mayhen_invitation_calendar_weekdays" aria-hidden="true">
                        <span>T2</span><span>T3</span><span>T4</span><span>T5</span><span>T6</span><span>T7</span><span>CN</span>
                    </div>
                    <div class="mayhen_invitation_calendar_body" data-sync-target="wedding_calendar"></div>
                </div>

                <a
                    href="{{ $googleCalendarUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="mayhen_invitation_add_calendar_btn"
                >
                    Thêm vào lịch Google
                </a>

                <div>
                    <a href="#mayhen_section_rsvp" class="mayhen_invitation_pill_btn">Xác Nhận Tham Dự</a>
                </div>

                <img
                    src="{{ route('templates.asset', ['slug' => $slug, 'path' => 'images/decor/flower2-decoration.webp']) }}"
                    alt=""
                    class="mayhen_invitation_edge_flower mayhen_invitation_edge_flower--bl"
                    aria-hidden="true"
                >
            </div>
        </section>

        {{-- SECTION 5: EVENTS & MAPS --}}
        <section class="mayhen_invitation_section mayhen_invitation_events mayhen_invitation_maps mayhen_invitation_reveal" data-mayhen-section="events">
            <p class="mayhen_invitation_sub_kicker">Events &amp; Venue</p>
            <h2 class="mayhen_invitation_heading">Địa Điểm Tổ Chức</h2>

            <div class="mayhen_invitation_events_subgrid">
                <div class="mayhen_invitation_event_mini_card">
                    <h3 class="mayhen_invitation_event_mini_title">Lễ Vu Quy</h3>
                    <p class="mayhen_invitation_event_mini_time" data-sync-target="ceremony_time">{{ $ceremonyTime }}</p>
                    <p class="mayhen_invitation_event_mini_addr" data-sync-target="ceremony_address">{{ $ceremonyAddress }}</p>
                </div>
                <div class="mayhen_invitation_event_mini_card">
                    <h3 class="mayhen_invitation_event_mini_title">Lễ Thành Hôn</h3>
                    <p class="mayhen_invitation_event_mini_time" data-sync-target="ceremony_groom_time">{{ $ceremonyGroomTime }}</p>
                    <p class="mayhen_invitation_event_mini_addr" data-sync-target="ceremony_groom_address">{{ $ceremonyGroomAddress }}</p>
                </div>
            </div>

            <div class="mayhen_invitation_venue_block">
                <h3 class="mayhen_invitation_venue_name" data-sync-target="party_venue">{{ $partyVenue }}</h3>
                <p class="mayhen_invitation_venue_addr" data-sync-target="event_party_address">{{ $partyAddress }}</p>

                <div class="mayhen_invitation_map_box">
                    <iframe
                        class="mayhen_invitation_map_iframe"
                        src="{{ $mapEmbedUrl }}"
                        title="Bản đồ địa điểm tiệc cưới"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                    ></iframe>
                </div>

                <a
                    href="{{ $mapLink }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="mayhen_invitation_pill_btn mayhen_invitation_pill_btn--outline"
                    data-sync-target="event_party_map_link"
                >
                    Chỉ đường Google Maps
                </a>
            </div>
        </section>

        {{-- SECTION 6: TIMELINE --}}
        <section class="mayhen_invitation_section mayhen_invitation_timeline mayhen_invitation_reveal" data-mayhen-section="timeline">
            <div class="mayhen_invitation_linen_card">
                <p class="mayhen_invitation_sub_kicker">Timeline</p>
                <h2 class="mayhen_invitation_heading">Lịch Trình Ngày Cưới</h2>

                <div class="mayhen_invitation_timeline_list">
                    @foreach($timelineItems as $idx => $item)
                        @php
                            $iconPath = match ($idx % 3) {
                                1 => 'images/decor/gate.webp',
                                2 => 'images/decor/cake.webp',
                                default => 'images/decor/water.webp',
                            };
                        @endphp
                        <div class="mayhen_invitation_timeline_item">
                            <div class="mayhen_invitation_timeline_left">
                                @if($idx > 0 && $idx <= 3)
                                    <img
                                        src="{{ route('templates.asset', ['slug' => $slug, 'path' => $iconPath]) }}"
                                        alt=""
                                        class="mayhen_invitation_timeline_icon"
                                        loading="lazy"
                                    >
                                @endif
                                <div class="mayhen_invitation_timeline_time" data-sync-target="timeline.{{ $idx }}.time">
                                    {{ $item['time'] ?? '18:00' }}
                                </div>
                            </div>
                            <div class="mayhen_invitation_timeline_dot" aria-hidden="true"></div>
                            <div class="mayhen_invitation_timeline_text" data-sync-target="timeline.{{ $idx }}.title">
                                {{ $item['title'] ?? '' }}
                            </div>
                        </div>
                    @endforeach
                </div>

                <img
                    src="{{ route('templates.asset', ['slug' => $slug, 'path' => 'images/decor/flower2-decoration.webp']) }}"
                    alt=""
                    class="mayhen_invitation_edge_flower mayhen_invitation_edge_flower--tr"
                    aria-hidden="true"
                >
            </div>
        </section>

        {{-- SECTION 7: DRESSCODE (Guarded by @if(!$isCuratedSeven)) --}}
        @if(! $isCuratedSeven)
            <section class="mayhen_invitation_section mayhen_invitation_dresscode mayhen_invitation_reveal" data-mayhen-section="dresscode">
                <p class="mayhen_invitation_sub_kicker">Trang Phục Dự Tiệc</p>
                <h2 class="mayhen_invitation_heading">Dress Code</h2>

                <div class="mayhen_invitation_dresscode_swatches" data-sync-target="dresscode_colors">
                    @foreach($dresscodeColors as $hex)
                        <span class="mayhen_invitation_dresscode_circle" data-swatch-color="{{ $hex }}" style="background-color: {{ $hex }};" title="{{ $hex }}"></span>
                    @endforeach
                </div>

                <p class="mayhen_invitation_dresscode_note" data-sync-target="dresscode_note">{{ $dresscodeNote }}</p>
            </section>
        @endif

        {{-- SECTION 8: ALBUM 10 PHOTOS --}}
        <section class="mayhen_invitation_section mayhen_invitation_gallery mayhen_invitation_reveal" data-mayhen-section="album,gallery">
            <img
                src="{{ route('templates.asset', ['slug' => $slug, 'path' => 'images/decor/leaf-background.webp']) }}"
                alt=""
                class="mayhen_invitation_gallery_leaf"
                aria-hidden="true"
            >
            <p class="mayhen_invitation_sub_kicker">Khoảnh Khắc Hạnh Phúc</p>
            <h2 class="mayhen_invitation_heading">Album Ảnh</h2>

            <div class="mayhen_invitation_gallery_grid">
                @foreach($galleryUrls as $gIdx => $photoUrl)
                    <div
                        class="mayhen_invitation_gallery_item {{ $gIdx >= 4 ? 'mayhen_invitation_gallery_item--extra' : '' }}"
                        data-gallery-index="{{ $gIdx }}"
                        data-lightbox-src="{{ $photoUrl }}"
                        role="button"
                        tabindex="0"
                        aria-label="Xem ảnh cưới {{ $gIdx + 1 }}"
                    >
                        <img
                            src="{{ $photoUrl }}"
                            alt="Ảnh cưới {{ $groomName }} &amp; {{ $brideName }} #{{ $gIdx + 1 }}"
                            class="mayhen_invitation_gallery_img"
                            loading="lazy"
                            data-sync-target="gallery.{{ $gIdx }}"
                        >
                        @if($gIdx === 3)
                            <div class="mayhen_invitation_gallery_more_overlay">
                                <span>+6</span>
                                <span class="mayhen_invitation_gallery_more_sub">Xem tất cả</span>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

        {{-- SECTION 9: GIFT BOX & VIETQR (Guarded by @if(!$isCuratedSeven)) --}}
        @if(! $isCuratedSeven)
            <section class="mayhen_invitation_section mayhen_invitation_gift mayhen_invitation_reveal" data-mayhen-section="gift">
                <p class="mayhen_invitation_sub_kicker">Wedding Gift</p>
                <h2 class="mayhen_invitation_heading">Hộp Quà Mừng</h2>
                <p class="mayhen_invitation_gift_desc">
                    Tấm lòng yêu thương và lời chúc phúc của quý khách là món quà quý giá nhất đối với chúng mình.
                </p>

                <button type="button" class="mayhen_invitation_gift_trigger" aria-expanded="false">
                    <img
                        src="{{ route('templates.asset', ['slug' => $slug, 'path' => 'images/decor/giftbox-minimalism-brown.webp']) }}"
                        alt="Mở hộp quà mừng"
                        class="mayhen_invitation_gift_box_img"
                        loading="lazy"
                    >
                    <span class="mayhen_invitation_gift_prompt">Nhấn để mở hộp quà</span>
                </button>

                <div class="mayhen_invitation_gift_cards">
                    <div class="mayhen_invitation_gift_card">
                        <div class="mayhen_invitation_gift_role">Mừng Cưới Chú Rể</div>
                        <img src="{{ $qrGroomUrl }}" alt="VietQR Chú rể" class="mayhen_invitation_gift_qr" data-sync-target="qr_groom_image">
                        <span class="mayhen_invitation_gift_bank" data-sync-target="groom_bank_name">{{ $groomBankName }}</span>
                        <strong class="mayhen_invitation_gift_stk" data-sync-target="groom_bank_account">{{ $groomBankAccount }}</strong>
                        <span class="mayhen_invitation_gift_owner" data-sync-target="groom_account_name">{{ $groomAccountName }}</span>
                        <button type="button" class="mayhen_invitation_copy_btn" data-copy-target="groom_bank_account">Sao chép STK</button>
                    </div>

                    <div class="mayhen_invitation_gift_card">
                        <div class="mayhen_invitation_gift_role">Mừng Cưới Cô Dâu</div>
                        <img src="{{ $qrBrideUrl }}" alt="VietQR Cô dâu" class="mayhen_invitation_gift_qr" data-sync-target="qr_bride_image">
                        <span class="mayhen_invitation_gift_bank" data-sync-target="bride_bank_name">{{ $brideBankName }}</span>
                        <strong class="mayhen_invitation_gift_stk" data-sync-target="bride_bank_account">{{ $brideBankAccount }}</strong>
                        <span class="mayhen_invitation_gift_owner" data-sync-target="bride_account_name">{{ $brideAccountName }}</span>
                        <button type="button" class="mayhen_invitation_copy_btn" data-copy-target="bride_bank_account">Sao chép STK</button>
                    </div>
                </div>
            </section>
        @endif

        {{-- SECTION 10: SIGNATURE + RSVP + WISHES + ENDING (ZERO COUPLE PHOTOS IN SIG/RSVP!) --}}
        <section class="mayhen_invitation_section mayhen_invitation_interactive_ending mayhen_invitation_reveal" data-mayhen-section="ending,rsvp,wishes">
            <div class="mayhen_invitation_interactive_stack">

                {{-- 10.1 Electronic Signature Canvas (Pure Paper Surface — No Couple Photos) --}}
                <div class="mayhen_invitation_signature_card mayhen_invitation_signature">
                    <p class="mayhen_invitation_sub_kicker">Signature Book</p>
                    <h2 class="mayhen_invitation_heading">Ký Tên Lưu Niệm</h2>

                    <div class="mayhen_invitation_form_field">
                        <label class="mayhen_invitation_form_label" for="mayhenVnSignerName">Tên của bạn</label>
                        <input
                            id="mayhenVnSignerName"
                            type="text"
                            class="mayhen_invitation_input"
                            placeholder="Nhập họ tên người ký..."
                            maxlength="100"
                            value="{{ $guestName !== 'Quý Khách' ? $guestName : '' }}"
                        >
                    </div>

                    <div class="mayhen_invitation_signature_bg">
                        <canvas class="mayhen_invitation_signature_canvas" aria-label="Khung ký tên điện tử"></canvas>
                    </div>

                    <div class="mayhen_invitation_signature_actions">
                        <button type="button" class="mayhen_invitation_pill_btn mayhen_invitation_pill_btn--outline" data-sig-action="clear">Xóa chữ ký</button>
                        <button type="button" class="mayhen_invitation_pill_btn mayhen_invitation_pill_btn--outline" data-sig-action="preview">Xem trước</button>
                        <button type="button" class="mayhen_invitation_pill_btn mayhen_invitation_signature_save_btn" data-sig-action="save">Lưu chữ ký</button>
                    </div>

                    <div class="mayhen_invitation_signature_preview" aria-live="polite">
                        <img src="" alt="Xem trước chữ ký">
                        <a href="#" download="chu-ky-luu-niem.png" class="mayhen_invitation_copy_btn">Tải ảnh PNG</a>
                    </div>
                    <p class="mayhen_invitation_feedback" data-feedback-for="signature" aria-live="polite"></p>
                </div>

                {{-- 10.2 RSVP Form (Zero Couple Photos) --}}
                <div class="mayhen_invitation_rsvp_card mayhen_invitation_rsvp" id="mayhen_section_rsvp">
                    <p class="mayhen_invitation_sub_kicker">RSVP</p>
                    <h2 class="mayhen_invitation_heading">Xác Nhận Tham Dự</h2>

                    @if(! empty($isRsvpClosed))
                        <p class="mayhen_invitation_feedback is-visible mayhen_invitation_feedback--err">
                            {{ $rsvpClosedNotice ?? 'Đã hết thời gian xác nhận tham dự.' }}
                        </p>
                    @else
                        <form class="mayhen_invitation_rsvp_form" novalidate>
                            <div class="mayhen_invitation_form_field">
                                <label class="mayhen_invitation_form_label" for="mayhenVnRsvpName">Họ và tên khách mời *</label>
                                <input
                                    id="mayhenVnRsvpName"
                                    type="text"
                                    name="guest_name"
                                    class="mayhen_invitation_input mayhen_invitation_rsvp_name_input"
                                    placeholder="Nhập tên của bạn..."
                                    maxlength="100"
                                    value="{{ $guestName !== 'Quý Khách' ? $guestName : '' }}"
                                    required
                                >
                            </div>

                            <div class="mayhen_invitation_form_field">
                                <span class="mayhen_invitation_form_label">Bạn sẽ tham dự chứ?</span>
                                <div class="mayhen_invitation_rsvp_status_group">
                                    <button type="button" class="mayhen_invitation_rsvp_choice is-selected" data-rsvp-status="attending">Sẽ tham dự</button>
                                    <button type="button" class="mayhen_invitation_rsvp_choice" data-rsvp-status="uncertain">Chưa chắc chắn</button>
                                    <button type="button" class="mayhen_invitation_rsvp_choice" data-rsvp-status="declined">Xin phép vắng</button>
                                </div>
                            </div>

                            <div class="mayhen_invitation_rsvp_counts">
                                <div class="mayhen_invitation_form_field">
                                    <label class="mayhen_invitation_form_label" for="mayhenVnRsvpAdults">Số người lớn</label>
                                    <input id="mayhenVnRsvpAdults" type="number" min="0" max="10" value="1" class="mayhen_invitation_input">
                                </div>
                                <div class="mayhen_invitation_form_field">
                                    <label class="mayhen_invitation_form_label" for="mayhenVnRsvpChildren">Số trẻ em</label>
                                    <input id="mayhenVnRsvpChildren" type="number" min="0" max="10" value="0" class="mayhen_invitation_input">
                                </div>
                            </div>

                            <div class="mayhen_invitation_form_field">
                                <label class="mayhen_invitation_form_label" for="mayhenVnRsvpWishes">Ghi chú / Lời nhắn</label>
                                <textarea id="mayhenVnRsvpWishes" rows="2" maxlength="1000" class="mayhen_invitation_textarea" placeholder="Ghi chú ăn chay hoặc lời nhắn gửi cặp đôi..."></textarea>
                            </div>

                            <button type="submit" class="mayhen_invitation_pill_btn mayhen_invitation_rsvp_submit_btn">Xác Nhận Tham Dự</button>
                            <p class="mayhen_invitation_feedback" data-feedback-for="rsvp" aria-live="polite"></p>
                        </form>
                    @endif
                </div>

                {{-- 10.3 Guestbook Wishes --}}
                <div class="mayhen_invitation_wishes_card mayhen_invitation_wishes">
                    <p class="mayhen_invitation_sub_kicker">Guestbook</p>
                    <h2 class="mayhen_invitation_heading">Sổ Lưu Bút</h2>

                    <form class="mayhen_invitation_wish_form" novalidate>
                        <div class="mayhen_invitation_form_field">
                            <label class="mayhen_invitation_form_label" for="mayhenVnWishName">Tên của bạn *</label>
                            <input
                                id="mayhenVnWishName"
                                type="text"
                                name="name"
                                class="mayhen_invitation_input mayhen_invitation_wish_name_input"
                                placeholder="Nhập tên*"
                                maxlength="100"
                                value="{{ $guestName !== 'Quý Khách' ? $guestName : '' }}"
                                required
                            >
                        </div>

                        <div class="mayhen_invitation_form_field">
                            <label class="mayhen_invitation_form_label" for="mayhenVnWishMsg">Lời chúc phúc *</label>
                            <textarea
                                id="mayhenVnWishMsg"
                                name="message"
                                rows="3"
                                maxlength="1000"
                                class="mayhen_invitation_textarea mayhen_invitation_wish_textarea"
                                placeholder="Nhập lời chúc*"
                                required
                            ></textarea>
                        </div>

                        <button type="submit" class="mayhen_invitation_pill_btn mayhen_invitation_wish_submit_btn">Gửi Lời Chúc</button>
                        <p class="mayhen_invitation_feedback" data-feedback-for="wish" aria-live="polite"></p>
                    </form>

                    <div class="mayhen_invitation_wish_list">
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
                                    <strong class="mayhen_invitation_wish_name">Lan Anh &amp; Đức Minh</strong>
                                    <span class="mayhen_invitation_wish_time">Mây Hẹn</span>
                                </div>
                                <p class="mayhen_invitation_wish_msg">Chúc hai bạn trăm năm hạnh phúc, mãi bình yên và rạng rỡ bên nhau!</p>
                            </article>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>

        {{-- 10.4 Ending Footer (Guarded by @if(!$isCuratedSeven)) --}}
        @if(! $isCuratedSeven)
            <footer class="mayhen_invitation_ending">
                <img
                    src="{{ route('templates.asset', ['slug' => $slug, 'path' => 'images/decor/house-background.webp']) }}"
                    alt=""
                    class="mayhen_invitation_ending_house"
                    aria-hidden="true"
                >
                <div class="mayhen_invitation_ending_inner">
                    <h2 class="mayhen_invitation_ending_title" data-sync-target="thank_you_title">{{ $thankYouTitle }}</h2>
                    <p class="mayhen_invitation_ending_text" data-sync-target="thank_you_quote">{{ $thankYouQuote }}</p>
                    <p class="mayhen_invitation_ending_couple_name" data-sync-target="couple_names">
                        <span data-sync-target="groom_name">{{ $groomName }}</span> &amp; <span data-sync-target="bride_name">{{ $brideName }}</span>
                    </p>
                </div>
            </footer>
        @else
            <footer class="mayhen_invitation_ending">
                <div class="mayhen_invitation_ending_inner">
                    <p class="mayhen_invitation_ending_text" data-sync-target="thank_you_quote">{{ $thankYouQuote }}</p>
                    <p class="mayhen_invitation_ending_couple_name" data-sync-target="couple_names">
                        <span data-sync-target="groom_name">{{ $groomName }}</span> &amp; <span data-sync-target="bride_name">{{ $brideName }}</span>
                    </p>
                </div>
            </footer>
        @endif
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
