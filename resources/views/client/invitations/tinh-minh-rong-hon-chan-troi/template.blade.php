@extends('client.layouts.invitation')

@php
    use App\Services\VietQrService;
    use Carbon\Carbon;

    $slug = $template->slug ?? 'tinh-minh-rong-hon-chan-troi';
    $templateName = $template->name ?? 'Tình Mình Rộng Hơn Chân Trời';
    $assetBase = '/mau-thiep/' . $slug . '/assets';

    $resolveAsset = static function (string $relativePath, ?string $overrideUrl = null) use ($slug): string {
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
            $storageRelative = $storageMatch[1] . '/' . $storageMatch[2];
            if (file_exists(public_path($storageRelative))) {
                return '/' . $storageRelative;
            }
        }
        if (preg_match('#^/?(storage|uploads)/#', $override)) {
            $cleanStorage = ltrim($override, '/');
            if (file_exists(public_path($cleanStorage))) {
                return '/' . $cleanStorage;
            }
        }

        if (preg_match('#^https?://[^/]+(/mau-thiep/.*)$#i', $override, $localMatch)) {
            $override = $localMatch[1];
        } elseif (preg_match('#^https?://#i', $override)) {
            return $fallbackUrl;
        }

        $cleanOverride = ltrim((string) preg_replace('#^/?mau-thiep/[^/]+/assets/#', '', $override), '/');
        $cleanOverride = ltrim((string) preg_replace('#^assets/#', '', $cleanOverride), '/');
        $localFile = resource_path("views/client/invitations/{$slug}/assets/{$cleanOverride}");
        if ($cleanOverride !== '' && file_exists($localFile)) {
            return "/mau-thiep/{$slug}/assets/{$cleanOverride}";
        }

        return $fallbackUrl;
    };

    $wedding = $wedding ?? null;
    $invitation = $invitation ?? null;
    $rawExtraData = is_array($wedding?->extra_data ?? null)
        ? $wedding->extra_data
        : (json_decode((string) ($wedding?->extra_data ?? '{}'), true) ?? []);

    $extraData = [];
    foreach ($rawExtraData as $k => $v) {
        if ($v === null && !in_array($k, ['gallery', 'timeline', 'dresscode_colors'], true) && !str_ends_with((string) $k, '_url') && !str_ends_with((string) $k, '_image')) {
            $extraData[$k] = '';
        } elseif (is_string($v)) {
            $trimmed = trim($v);
            if ($trimmed !== '') {
                $extraData[$k] = $trimmed;
            }
        } elseif ($v !== null) {
            $extraData[$k] = $v;
        }
    }

    $isPreview = !empty($isPreview)
        || request()->routeIs('templates.preview')
        || (!$wedding && isset($template))
        || !$invitation
        || empty($invitation->id);

    $isEmbed = !empty($isEmbed)
        || request()->boolean('embed')
        || request()->boolean('in_modal')
        || in_array(request()->query('mode'), ['editor', 'showcase', 'home', 'preview_card', 'iframe'], true);

    $invConfig = is_array($invitation?->custom_config ?? null)
        ? $invitation->custom_config
        : (json_decode((string) ($invitation?->custom_config ?? '{}'), true) ?? []);
    $isCuratedSeven = isset($isCuratedSeven)
        ? (bool) $isCuratedSeven
        : (array_key_exists('is_curated_seven', $invConfig) ? (bool) $invConfig['is_curated_seven'] : ! empty($invConfig['is_curated']));
    $autoOpened = $isEmbed || request()->boolean('opened') || ($isCuratedSeven && request()->boolean('crafting'));

    $signatureEndpoint = (!$isPreview && $invitation && !empty($invitation->id))
        ? route('invitation.signature.save', $invitation->id)
        : '';

    // 1. Couple & Guest Identity
    $groomName = trim((string) ($wedding?->groom_name ?? ($extraData['groom_name'] ?? 'Nguyễn Minh Khôi')));
    if ($groomName === '') {
        $groomName = 'Nguyễn Minh Khôi';
    }
    $brideName = trim((string) ($wedding?->bride_name ?? ($extraData['bride_name'] ?? 'Trần Ngọc Lan')));
    if ($brideName === '') {
        $brideName = 'Trần Ngọc Lan';
    }

    $groomParts = preg_split('/\s+/u', $groomName) ?: [$groomName];
    $brideParts = preg_split('/\s+/u', $brideName) ?: [$brideName];
    $groomShort = count($groomParts) >= 2 ? implode(' ', array_slice($groomParts, -2)) : $groomName;
    $brideShort = count($brideParts) >= 2 ? implode(' ', array_slice($brideParts, -2)) : $brideName;
    $groomInitial = mb_strtoupper(mb_substr(end($groomParts) ?: 'K', 0, 1, 'UTF-8'), 'UTF-8');
    $brideInitial = mb_strtoupper(mb_substr(end($brideParts) ?: 'L', 0, 1, 'UTF-8'), 'UTF-8');

    $guestNameRaw = trim((string) ($guest?->name ?? ''));
    $guestName = $guestNameRaw !== '' ? $guestNameRaw : 'Quý Khách';

    $ceremonyType = trim((string) ($extraData['ceremony_type'] ?? 'Lễ Thành Hôn'));
    $slogan = trim((string) ($extraData['slogan'] ?? 'Giữa mùa sen nở, tình mình rộng hơn chân trời'));

    // 2. Date & Time (Asia/Ho_Chi_Minh)
    $rawDate = trim((string) ($wedding?->wedding_date?->format('Y-m-d') ?? ($wedding?->wedding_date ?? ($extraData['wedding_date'] ?? '2026-11-20'))));
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $rawDate, $dateParts) || !checkdate((int) $dateParts[2], (int) $dateParts[3], (int) $dateParts[1])) {
        $rawDate = '2026-11-20';
    }
    $weddingDate = Carbon::createFromFormat('Y-m-d', $rawDate, 'Asia/Ho_Chi_Minh') ?: Carbon::create(2026, 11, 20, 0, 0, 0, 'Asia/Ho_Chi_Minh');

    $partyTime = trim((string) ($extraData['party_time'] ?? ($extraData['event_party_time'] ?? '11:00')));
    if (!preg_match('/^\d{1,2}:\d{2}$/', $partyTime)) {
        $partyTime = '11:00';
    }
    $countdownTime = trim((string) ($extraData['event_target_time'] ?? $partyTime));
    if (!preg_match('/^\d{1,2}:\d{2}$/', $countdownTime)) {
        $countdownTime = '11:00';
    }
    $ceremonyTime = trim((string) ($extraData['ceremony_time'] ?? '09:00'));
    $ceremonyGroomTime = trim((string) ($extraData['ceremony_groom_time'] ?? '09:30'));

    $wDay = $weddingDate->format('d');
    $wMonth = $weddingDate->format('m');
    $wYear = $weddingDate->format('Y');
    $weddingDateDigits = "{$wDay}.{$wMonth}.{$wYear}";
    $weekdaysVi = ['Chủ Nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];
    $wWeekday = $weekdaysVi[$weddingDate->dayOfWeek] ?? 'Thứ Sáu';
    $lunarDate = trim((string) ($extraData['wedding_lunar_date'] ?? '')) ?: '(' . \App\Support\VietnameseLunarLabel::fromSolarDate($weddingDate, 'Tức ') . ')';

    [$tHour, $tMin] = array_pad(explode(':', $countdownTime), 2, '00');
    $targetCarbon = $weddingDate->copy()->setTime((int) $tHour, (int) $tMin, 0);
    $targetIso = $targetCarbon->toIso8601String();

    $calendarDaysInMonth = $weddingDate->daysInMonth;
    $calendarFirstWeekday = ($weddingDate->copy()->startOfMonth()->dayOfWeek + 6) % 7; // Mon = 0 .. Sun = 6
    $calendarMonthYear = 'Tháng ' . (int) $wMonth . ' · ' . $wYear;

    // 3. Photos & Local Media
    $heroPhoto = $resolveAsset('images/hero-couple.webp', $wedding?->cover_photo_url ?? ($extraData['hero_photo_url'] ?? ($extraData['cover_photo_url'] ?? null)));
    $saveDatePhoto = $resolveAsset('images/save-date.webp', $extraData['save_date_photo_url'] ?? null);
    $groomPhoto = $resolveAsset('images/groom-portrait.webp', $extraData['groom_photo_url'] ?? null);
    $bridePhoto = $resolveAsset('images/bride-portrait.webp', $extraData['bride_photo_url'] ?? null);
    $footerPhoto = $resolveAsset('images/footer-couple.webp', $extraData['footer_photo_url'] ?? null);
    $musicUrl = $resolveAsset('wedding-song.mp3', $wedding?->music_url ?? ($extraData['music_url'] ?? null));

    // 4. Parents & Couple Bios
    $groomFather = trim((string) ($extraData['groom_father'] ?? 'Nguyễn Anh Tuấn'));
    $groomMother = trim((string) ($extraData['groom_mother'] ?? 'Lê Quỳnh Anh'));
    $groomParentsAddress = trim((string) ($extraData['groom_parents_address'] ?? 'Tư gia Nhà Trai, Phường Tây Hồ, Hà Nội'));

    $brideFather = trim((string) ($extraData['bride_father'] ?? 'Trần Ngọc Hưng'));
    $brideMother = trim((string) ($extraData['bride_mother'] ?? 'Nguyễn Thị Lành'));
    $brideParentsAddress = trim((string) ($extraData['bride_parents_address'] ?? 'Tư gia Nhà Gái, Phường Ba Đình, Hà Nội'));

    $groomBio = trim((string) ($extraData['groom_bio'] ?? 'Chân thành, tinh tế và luôn quan tâm gia đình.'));
    $brideBio = trim((string) ($extraData['bride_bio'] ?? 'Dịu dàng, vui tính và giàu lòng yêu thương.'));

    // 5. Venues & Google Maps / Google Calendar
    $partyVenue = trim((string) ($extraData['party_venue'] ?? ($wedding?->venue_name ?? 'Tư Gia Nhà Gái')));
    if ($partyVenue === '') {
        $partyVenue = 'Tư Gia Nhà Gái';
    }
    $partyAddress = trim((string) ($extraData['event_party_address'] ?? ($wedding?->venue_address ?? 'Số 88 Đường Thanh Niên, Tây Hồ, Hà Nội')));
    if ($partyAddress === '') {
        $partyAddress = 'Số 88 Đường Thanh Niên, Tây Hồ, Hà Nội';
    }
    $ceremonyAddress = trim((string) ($extraData['ceremony_address'] ?? $brideParentsAddress));
    $ceremonyGroomAddress = trim((string) ($extraData['ceremony_groom_address'] ?? $groomParentsAddress));

    $rawMapLink = trim((string) ($extraData['event_party_map_link'] ?? ($wedding?->venue_map_url ?? '')));
    $partyMapLink = (preg_match('#^https?://#i', $rawMapLink))
        ? $rawMapLink
        : 'https://maps.google.com/?q=' . rawurlencode($partyAddress);
    $groomMapLink = 'https://maps.google.com/?q=' . rawurlencode($ceremonyGroomAddress);
    $brideMapLink = 'https://maps.google.com/?q=' . rawurlencode($ceremonyAddress);

    $groomMapEmbed = 'https://www.google.com/maps?q=' . rawurlencode($ceremonyGroomAddress) . '&output=embed';
    $brideMapEmbed = 'https://www.google.com/maps?q=' . rawurlencode($ceremonyAddress) . '&output=embed';

    $gcalStart = $targetCarbon->copy()->setTimezone('UTC')->format('Ymd\THis\Z');
    $gcalEnd = $targetCarbon->copy()->addHours(3)->setTimezone('UTC')->format('Ymd\THis\Z');
    $gcalUrl = 'https://calendar.google.com/calendar/render?action=TEMPLATE'
        . '&text=' . rawurlencode($ceremonyType . ' ' . $groomName . ' & ' . $brideName)
        . '&dates=' . $gcalStart . '/' . $gcalEnd
        . '&location=' . rawurlencode($partyVenue . ', ' . $partyAddress);

    // 6. Timeline (Up to 6 items)
    $defaultTimeline = [
        ['time' => $ceremonyTime, 'title' => 'Lễ Vu Quy'],
        ['time' => $partyTime, 'title' => 'Tiệc Cưới Nhà Gái'],
        ['time' => $ceremonyGroomTime, 'title' => 'Lễ Thành Hôn'],
        ['time' => '11:30', 'title' => 'Tiệc Cưới Nhà Trai'],
    ];
    $rawTimeline = $extraData['timeline'] ?? null;
    if (is_string($rawTimeline)) {
        $rawTimeline = json_decode($rawTimeline, true);
    }
    $timelineItems = (is_array($rawTimeline) && count($rawTimeline) > 0)
        ? array_slice(array_values($rawTimeline), 0, 6)
        : $defaultTimeline;

    // 7. Dresscode Swatches (4 Lotus-Matched Colors)
    $rawDressColors = $extraData['dresscode_colors'] ?? '#cc4f4f,#d4be9e,#ffffff,#222528';
    $dressColors = is_array($rawDressColors)
        ? $rawDressColors
        : array_filter(array_map('trim', explode(',', (string) $rawDressColors)));
    $validDressColors = [];
    foreach ($dressColors as $hex) {
        if (preg_match('/^#[0-9a-fA-F]{3,8}$/', (string) $hex)) {
            $validDressColors[] = (string) $hex;
        }
    }
    if (count($validDressColors) === 0) {
        $validDressColors = ['#cc4f4f', '#d4be9e', '#ffffff', '#222528'];
    }
    $dresscodeNote = trim((string) ($extraData['dresscode_note'] ?? 'Sự hiện diện của Quý Khách là niềm vinh hạnh cho gia đình chúng tôi!'));

    // 8. Album 10 Photos
    $defaultGallery = [
        'images/gallery-01.webp',
        'images/gallery-02.webp',
        'images/gallery-03.webp',
        'images/gallery-04.webp',
        'images/gallery-05.webp',
        'images/gallery-06.webp',
        'images/gallery-07.webp',
        'images/gallery-08.webp',
        'images/gallery-09.webp',
        'images/gallery-10.webp',
    ];
    $rawGallery = $extraData['gallery'] ?? null;
    if (is_string($rawGallery)) {
        $rawGallery = json_decode($rawGallery, true);
    }
    $galleryPhotos = [];
    for ($i = 0; $i < 10; $i++) {
        $override = (is_array($rawGallery) && isset($rawGallery[$i]) && is_string($rawGallery[$i])) ? $rawGallery[$i] : null;
        $galleryPhotos[$i] = $resolveAsset($defaultGallery[$i], $override);
    }

    // 9. Love Story
    $storyTitle = trim((string) ($extraData['story_title'] ?? 'Love Story'));
    $storySubtitle = trim((string) ($extraData['story_subtitle'] ?? 'Hai con người hợp tính, tạo nên mối tình rộng hơn chân trời.'));
    $coupleQuote = trim((string) ($extraData['couple_quote'] ?? 'Tình yêu là sự rung cảm của một tâm hồn khi gặp một tâm hồn đồng điệu. Khoảng cách giữa chúng ta nếu là một ngàn bước, chỉ cần em đi bước đầu tiên, anh sẽ đi về phía em chín trăm chín chín bước còn lại.'));
    $storyContent = trim((string) ($extraData['story_content'] ?? ($wedding?->story ?? 'Gặp nhau là do duyên phận, nhưng đi cùng nhau đến cuối con đường là do sự lựa chọn. Cảm ơn em đã cùng anh viết nên chương đẹp nhất của thanh xuân này.')));

    // 10. Wedding Gift & Dynamic VietQR
    $groomBankName = trim((string) ($extraData['groom_bank_name'] ?? ($wedding?->bank_name ?? 'Vietcombank')));
    $groomBankAccount = trim((string) ($extraData['groom_bank_account'] ?? ($wedding?->bank_account_number ?? '1029384756')));
    $groomAccountName = trim((string) ($extraData['groom_bank_owner'] ?? ($extraData['groom_account_name'] ?? ($wedding?->bank_account_name ?? 'NGUYEN MINH KHOI'))));
    $groomQrRaw = $extraData['qr_groom_image'] ?? ($extraData['groom_qr_url'] ?? null);
    $qrGroomUrl = VietQrService::resolveQrImage(
        $groomQrRaw,
        $groomBankName,
        $groomBankAccount,
        'Mung cuoi ' . $groomName,
        $resolveAsset('images/qr-groom.webp', $groomQrRaw),
        '1029384756'
    );

    $brideBankName = trim((string) ($extraData['bride_bank_name'] ?? 'Techcombank'));
    $brideBankAccount = trim((string) ($extraData['bride_bank_account'] ?? '190392847561'));
    $brideAccountName = trim((string) ($extraData['bride_bank_owner'] ?? ($extraData['bride_account_name'] ?? 'TRAN NGOC LAN')));
    $brideQrRaw = $extraData['qr_bride_image'] ?? ($extraData['bride_qr_url'] ?? null);
    $qrBrideUrl = VietQrService::resolveQrImage(
        $brideQrRaw,
        $brideBankName,
        $brideBankAccount,
        'Mung cuoi ' . $brideName,
        $resolveAsset('images/qr-bride.webp', $brideQrRaw),
        '190392847561'
    );

    // 11. Ending & Wishes
    $thankYouTitle = trim((string) ($extraData['thank_you_title'] ?? 'Thank You!'));
    $thankYouQuote = trim((string) ($extraData['thank_you_quote'] ?? 'Sự hiện diện và lời chúc phúc của Quý Khách là món quà trân quý nhất trong ngày trọng đại của chúng tôi.'));
    $wishesList = collect($wishes ?? [])->take(30);
    $isRsvpClosed = !empty($isRsvpClosed);
    $rsvpClosedNotice = $rsvpClosedNotice ?? 'Đã hết thời gian xác nhận tham dự.';

    $pageHeadTitle = $isPreview
        ? ('Xem thử: ' . $templateName . ' — ' . $groomName . ' & ' . $brideName)
        : ('Thiệp Cưới ' . $groomName . ' & ' . $brideName . ' — ' . $templateName);

    $rootStateClasses = ($isEmbed ? ' mayhen_invitation_root--embed' : '')
        . ($autoOpened ? ' mayhen_invitation_root--opened' : '')
        . ($isCuratedSeven ? ' mayhen_invitation_root--curated' : '');
@endphp

@section('title', $pageHeadTitle)
@section('body_class', 'mayhen_invitation_body_loture' . ($isEmbed ? ' mayhen_embed_mode' : '') . ($autoOpened ? ' mayhen_template_auto_opened' : ''))

@push('styles')
    <link rel="stylesheet" href="{{ route('templates.asset', ['slug' => $slug, 'path' => 'styles.css'], false) }}?v={{ @filemtime(resource_path('views/client/invitations/' . $slug . '/styles.css')) ?: '1' }}">
@endpush

@section('content')
<div
    class="mayhen_invitation_root{{ $rootStateClasses }}"
    data-template-slug="{{ $slug }}"
    data-asset-base="{{ $assetBase }}"
    data-is-embed="{{ $isEmbed ? '1' : '0' }}"
    data-is-preview="{{ $isPreview ? '1' : '0' }}"
    data-auto-opened="{{ $autoOpened ? '1' : '0' }}"
    data-wedding-date="{{ $weddingDate->format('Y-m-d') }}"
    data-target-time="{{ $countdownTime }}"
    data-target-iso="{{ $targetIso }}"
    data-ceremony-type="{{ $ceremonyType }}"
    data-groom-name="{{ $groomName }}"
    data-bride-name="{{ $brideName }}"
    data-party-venue="{{ $partyVenue }}"
    data-party-address="{{ $partyAddress }}"
    data-rsvp-endpoint="{{ $rsvpSubmitUrl ?? '' }}"
    data-wishes-endpoint="{{ $wishSubmitUrl ?? '' }}"
    data-signature-endpoint="{{ $signatureEndpoint }}"
    data-csrf-token="{{ csrf_token() }}"
    data-guest-name="{{ $guestName !== 'Quý Khách' ? $guestName : '' }}"
>
    {{-- Hidden Native Audio (automatically yields music-dock.blade.php) --}}
    <audio preload="none" loop playsinline class="mayhen_invitation_audio" data-mayhen-audio data-sync-target="music_url" @if($musicUrl) src="{{ $musicUrl }}" @endif></audio>

    {{-- Gentle Floating Lotus Petals & Song Hy Overlay --}}
    <div class="mayhen_invitation_particles" aria-hidden="true"></div>

    {{-- Floating Lotus Music Toggle --}}
    <button type="button" class="mayhen_invitation_music_btn" aria-label="Bật hoặc tắt nhạc nền" aria-pressed="false">
        <img src="{{ $assetBase }}/images/music-note-icon.webp" alt="" aria-hidden="true">
        <span class="mayhen_invitation_music_slash" aria-hidden="true"></span>
    </button>
    @unless($isEmbed)
        <div class="mayhen_invitation_music_hint" aria-hidden="true">Nhấn để phát nhạc</div>
    @endunless

    {{-- ================================================================
         OPENING: 2-WING LOTUS WAX-SEAL DOORS (HIDDEN ON EMBED / AUTO-OPEN)
         ================================================================ --}}
    @if(!$autoOpened)
        <div class="mayhen_invitation_opening" data-mayhen-section="opening" role="region" aria-label="Màn mở thiệp cưới">
            <div class="mayhen_invitation_door mayhen_invitation_door--left">
                <picture>
                    <source media="(min-width: 768px)" srcset="{{ $assetBase }}/images/door-desktop.webp">
                    <img src="{{ $assetBase }}/images/door-mobile.webp" alt="" aria-hidden="true" loading="eager">
                </picture>
            </div>
            <div class="mayhen_invitation_door mayhen_invitation_door--right">
                <picture>
                    <source media="(min-width: 768px)" srcset="{{ $assetBase }}/images/door-desktop.webp">
                    <img src="{{ $assetBase }}/images/door-mobile.webp" alt="" aria-hidden="true" loading="eager">
                </picture>
            </div>
            <button type="button" class="mayhen_invitation_open_btn">Chạm để mở thiệp</button>
        </div>
    @endif

    {{-- ================================================================
         MAIN INVITATION SHEET — LOTUS EMERALD FLOW LAYOUT
         ================================================================ --}}
    <main class="mayhen_invitation_card_wrapper mayhen_invitation_ladi_wraper card-wrapper">

        {{-- SECTION 1: HERO COVER — FULL-BLEED PHOTO + BRUSH SAVE THE DATE + LOTUS FLORALS --}}
        <section id="mayhen_section_hero" class="mayhen_invitation_section mayhen_invitation_hero" data-mayhen-section="hero">
            <figure class="mayhen_invitation_hero_media">
                <img
                    class="mayhen_invitation_hero_photo mayhen_invitation_ladi_image"
                    src="{{ $heroPhoto }}"
                    alt="Ảnh cưới {{ $groomName }} và {{ $brideName }}"
                    data-sync-target="cover_photo_url"
                    loading="eager"
                    fetchpriority="high"
                >
                <div class="mayhen_invitation_hero_photo_scrim" aria-hidden="true"></div>
            </figure>

            <img
                class="mayhen_invitation_hero_script_overlay"
                src="{{ $assetBase }}/images/save-the-date-script.webp"
                alt="Save the Date"
                loading="eager"
            >

            <div class="mayhen_invitation_hero_body mayhen_invitation_reveal">
                <img class="mayhen_invitation_hero_deco_left" src="{{ $assetBase }}/images/lotus-bud-left.webp" alt="" aria-hidden="true">
                <img class="mayhen_invitation_hero_deco_right" src="{{ $assetBase }}/images/lotus-pink-right.webp" alt="" aria-hidden="true">
                <img class="mayhen_invitation_hero_petal mayhen_invitation_hero_petal--a" src="{{ $assetBase }}/images/particle-petal.webp" alt="" aria-hidden="true">
                <img class="mayhen_invitation_hero_petal mayhen_invitation_hero_petal--b" src="{{ $assetBase }}/images/particle-petal.webp" alt="" aria-hidden="true">

                <p class="mayhen_invitation_ladi_headline_ceremony_type" data-sync-target="ceremony_type">{{ $ceremonyType }}</p>
                <p class="mayhen_invitation_ladi_headline_wedding_day" data-sync-target="wedding_date_digits">{{ $weddingDateDigits }}</p>

                <div class="mayhen_invitation_hero_names_stack">
                    <h1 class="mayhen_invitation_ladi_headline_name_groom" data-sync-target="groom_name">{{ $groomName }}</h1>
                    <img class="mayhen_invitation_hero_rings" src="{{ $assetBase }}/images/wedding-rings.webp" alt="" aria-hidden="true">
                    <h2 class="mayhen_invitation_ladi_headline_name_bride" data-sync-target="bride_name">{{ $brideName }}</h2>
                </div>

                <p class="mayhen_invitation_ladi_paragraph_slogan" data-sync-target="slogan">{{ $slogan }}</p>
            </div>
        </section>

        {{-- SECTION 2: PARENTS TWO-COLUMN + COUPLE ARCH PORTRAITS + QUICK CTAS --}}
        <section id="mayhen_section_parents" class="mayhen_invitation_section mayhen_invitation_parents mayhen_invitation_couple mayhen_invitation_reveal" data-mayhen-section="parents">
            <div class="mayhen_invitation_parents_grid">
                <div class="mayhen_invitation_parent_col mayhen_invitation_parent_col--groom">
                    <h3 class="mayhen_invitation_family_groom_title">Nhà Trai</h3>
                    <p class="mayhen_invitation_parent_line">Bố: <span class="mayhen_invitation_family_groom_father" data-sync-target="groom_father">{{ $groomFather }}</span></p>
                    <p class="mayhen_invitation_parent_line">Mẹ: <span class="mayhen_invitation_family_groom_mother" data-sync-target="groom_mother">{{ $groomMother }}</span></p>
                    <p class="mayhen_invitation_family_groom_address" data-sync-target="groom_parents_address">{{ $groomParentsAddress }}</p>
                </div>

                <div class="mayhen_invitation_parent_col">
                    <h3 class="mayhen_invitation_family_bride_title">Nhà Gái</h3>
                    <p class="mayhen_invitation_parent_line">Bố: <span class="mayhen_invitation_family_bride_father" data-sync-target="bride_father">{{ $brideFather }}</span></p>
                    <p class="mayhen_invitation_parent_line">Mẹ: <span class="mayhen_invitation_family_bride_mother" data-sync-target="bride_mother">{{ $brideMother }}</span></p>
                    <p class="mayhen_invitation_family_bride_address" data-sync-target="bride_parents_address">{{ $brideParentsAddress }}</p>
                </div>
            </div>

            <div class="mayhen_invitation_gold_ornaments_row" aria-hidden="true">
                <img src="{{ $assetBase }}/images/gold-butterfly.webp" alt="">
                <img src="{{ $assetBase }}/images/gold-lotus-line.webp" alt="">
            </div>

            <div class="mayhen_invitation_couple_grid">
                <article class="mayhen_invitation_couple_card">
                    <div class="mayhen_invitation_couple_arch">
                        <span class="mayhen_invitation_couple_arch_inner">
                            <img
                                class="mayhen_invitation_groom_photo"
                                src="{{ $groomPhoto }}"
                                alt="Chú rể {{ $groomName }}"
                                data-sync-target="groom_photo_url"
                                loading="lazy"
                            >
                        </span>
                    </div>
                    <span class="mayhen_invitation_groom_role">Chú Rể</span>
                    <h3 class="mayhen_invitation_groom_name" data-sync-target="groom_name">{{ $groomShort }}</h3>
                    <p class="mayhen_invitation_groom_bio" data-sync-target="groom_bio">{{ $groomBio }}</p>
                </article>

                <img class="mayhen_invitation_couple_songhy" src="{{ $assetBase }}/images/song-hy-heart.webp" alt="" aria-hidden="true">

                <article class="mayhen_invitation_couple_card">
                    <div class="mayhen_invitation_couple_arch">
                        <span class="mayhen_invitation_couple_arch_inner">
                            <img
                                class="mayhen_invitation_bride_photo"
                                src="{{ $bridePhoto }}"
                                alt="Cô dâu {{ $brideName }}"
                                data-sync-target="bride_photo_url"
                                loading="lazy"
                            >
                        </span>
                    </div>
                    <span class="mayhen_invitation_bride_role">Cô dâu</span>
                    <h3 class="mayhen_invitation_bride_name" data-sync-target="bride_name">{{ $brideShort }}</h3>
                    <p class="mayhen_invitation_bride_bio" data-sync-target="bride_bio">{{ $brideBio }}</p>
                </article>
            </div>

            <div class="mayhen_invitation_cta_pair">
                <a href="#mayhen_section_wishes" class="mayhen_invitation_green_btn">
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
                    <span>Gửi lời chúc</span>
                </a>
                @if(!$isCuratedSeven)
                    <a href="#mayhen_section_gift" class="mayhen_invitation_green_btn">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 12 20 22 4 22 4 12"/><rect x="2" y="7" width="20" height="5"/><line x1="12" y1="22" x2="12" y2="7"/><path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z"/><path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"/></svg>
                        <span>Mừng cưới</span>
                    </a>
                @endif
            </div>
        </section>

        {{-- SECTION 3: THIỆP MỜI CHÍNH & ĐỊA ĐIỂM TỔ CHỨC (EVENTS & MAPS) --}}
        <section id="mayhen_section_events" class="mayhen_invitation_section mayhen_invitation_events" data-mayhen-section="events">
            <div class="mayhen_invitation_invite_banner">
                <img
                    class="mayhen_invitation_invite_banner_img"
                    src="{{ $saveDatePhoto }}"
                    alt="Thiệp mời {{ $groomName }} và {{ $brideName }}"
                    loading="lazy"
                >
                <div class="mayhen_invitation_invite_banner_fade" aria-hidden="true"></div>
                <h2 class="mayhen_invitation_invite_banner_title">Thiệp Mời</h2>
            </div>

            <div class="mayhen_invitation_formal_stage">
                <div class="mayhen_invitation_event_card_party mayhen_invitation_reveal">
                    <img class="mayhen_invitation_card_lotus_tl" src="{{ $assetBase }}/images/card-pink-lotus.webp" alt="" aria-hidden="true">
                    <img class="mayhen_invitation_card_leaf_br" src="{{ $assetBase }}/images/card-green-leaf.webp" alt="" aria-hidden="true">

                    <div class="mayhen_invitation_formal_inner">
                        <p class="mayhen_invitation_formal_kicker">TRÂN TRỌNG KÍNH MỜI</p>
                        <h3 class="mayhen_invitation_guest_name" data-sync-target="guest_name">{{ $guestName }}</h3>
                        <p class="mayhen_invitation_formal_sub">
                            TỚI DỰ TIỆC MỪNG <span data-sync-target="ceremony_type" data-sync-transform="uppercase">{{ mb_strtoupper($ceremonyType, 'UTF-8') }}</span> CÙNG GIA ĐÌNH CHÚNG TÔI
                        </p>

                        <p class="mayhen_invitation_formal_couple" data-sync-target="couple_names">
                            <span data-sync-target="groom_name">{{ $groomShort }}</span>
                            <span class="mayhen_invitation_hero_amp">&amp;</span>
                            <span data-sync-target="bride_name">{{ $brideShort }}</span>
                        </p>

                        <p class="mayhen_invitation_formal_time">
                            ĐƯỢC TỔ CHỨC VÀO LÚC
                            <strong class="mayhen_invitation_party_time" data-sync-target="party_time">{{ $partyTime }}</strong>
                            |
                            <span data-sync-target="wedding_weekday" data-sync-transform="uppercase">{{ mb_strtoupper($wWeekday, 'UTF-8') }}</span>
                        </p>

                        <div class="mayhen_invitation_party_date">
                            <span class="mayhen_invitation_date_side">THÁNG <span data-sync-target="wedding_month">{{ $wMonth }}</span></span>
                            <span class="mayhen_invitation_date_bigday" data-sync-target="wedding_day">{{ $wDay }}</span>
                            <span class="mayhen_invitation_date_side">NĂM <span data-sync-target="wedding_year">{{ $wYear }}</span></span>
                        </div>

                        <p class="mayhen_invitation_ladi_paragraph_lunar_calendar" data-sync-target="wedding_lunar_date">{{ $lunarDate }}</p>

                        <p class="mayhen_invitation_party_venue">TẠI : <span data-sync-target="party_venue">{{ $partyVenue }}</span></p>
                        <p class="mayhen_invitation_party_address" data-sync-target="event_party_address">{{ $partyAddress }}</p>
                        <p class="mayhen_invitation_formal_honor">Sự hiện diện của quý khách là niềm vinh dự cho gia đình chúng tôi!</p>
                    </div>
                </div>

                <div class="mayhen_invitation_cta_pair">
                    <a href="#mayhen_section_rsvp" class="mayhen_invitation_green_btn">
                        <span>Xác nhận tham dự</span>
                    </a>
                    <a href="{{ $partyMapLink }}" target="_blank" rel="noopener noreferrer" class="mayhen_invitation_green_btn" data-sync-target="event_party_map_link">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                        <span>Chỉ đường</span>
                    </a>
                </div>
            </div>

            {{-- Venues & Maps Sage Arch Cards --}}
            <div class="mayhen_invitation_maps mayhen_invitation_reveal">
                <div class="mayhen_invitation_maps_header">
                    <img class="mayhen_invitation_maps_pin_img" src="{{ $assetBase }}/images/gmap-icon.webp" alt="" aria-hidden="true">
                    <h2 class="mayhen_invitation_maps_title">Địa điểm tổ chức</h2>
                </div>

                <div class="mayhen_invitation_map_cards_stack">
                    <article class="mayhen_invitation_venue_arch_card mayhen_invitation_ceremony_groom_card">
                        <h3 class="mayhen_invitation_venue_arch_title">Tiệc Cưới Nhà Trai</h3>
                        <p class="mayhen_invitation_venue_arch_time">Lễ Thành Hôn · <span class="mayhen_invitation_ceremony_groom_time" data-sync-target="ceremony_groom_time">{{ $ceremonyGroomTime }}</span></p>
                        <p class="mayhen_invitation_venue_arch_sub">Tại : Tư Gia Nhà Trai</p>
                        <p class="mayhen_invitation_venue_arch_addr mayhen_invitation_ceremony_groom_address" data-sync-target="ceremony_groom_address">{{ $ceremonyGroomAddress }}</p>
                        <div class="mayhen_invitation_map_iframe_wrap">
                            <iframe
                                class="mayhen_invitation_map_iframe"
                                src="{{ $groomMapEmbed }}"
                                title="Bản đồ Tiệc Cưới Nhà Trai"
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"
                            ></iframe>
                        </div>
                        <a href="{{ $groomMapLink }}" target="_blank" rel="noopener noreferrer" class="mayhen_invitation_map_link_btn">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                            <span>Xem GG Map</span>
                        </a>
                    </article>

                    <article class="mayhen_invitation_venue_arch_card mayhen_invitation_ceremony_bride_card">
                        <h3 class="mayhen_invitation_venue_arch_title">Tiệc Cưới Nhà Gái</h3>
                        <p class="mayhen_invitation_venue_arch_time">Lễ Vu Quy · <span class="mayhen_invitation_ceremony_bride_time" data-sync-target="ceremony_time">{{ $ceremonyTime }}</span></p>
                        <p class="mayhen_invitation_venue_arch_sub">Tại : <span data-sync-target="party_venue">{{ $partyVenue }}</span></p>
                        <p class="mayhen_invitation_venue_arch_addr mayhen_invitation_ceremony_bride_address" data-sync-target="ceremony_address">{{ $ceremonyAddress }}</p>
                        <div class="mayhen_invitation_map_iframe_wrap">
                            <iframe
                                class="mayhen_invitation_map_iframe"
                                src="{{ $brideMapEmbed }}"
                                title="Bản đồ Tiệc Cưới Nhà Gái"
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"
                            ></iframe>
                        </div>
                        <a href="{{ $brideMapLink }}" target="_blank" rel="noopener noreferrer" class="mayhen_invitation_map_link_btn" data-sync-target="event_party_map_link">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                            <span>Xem GG Map</span>
                        </a>
                    </article>
                </div>
            </div>
        </section>

        {{-- SECTION 4: LỊCH TRÌNH HÔN LỄ (TIMELINE) --}}
        <section id="mayhen_section_timeline" class="mayhen_invitation_section mayhen_invitation_timeline mayhen_invitation_reveal" data-mayhen-section="timeline">
            <h2 class="mayhen_invitation_timeline_title">Timeline</h2>

            <div class="mayhen_invitation_timeline_list">
                @foreach($timelineItems as $idx => $item)
                    @php
                        $tlTime = trim((string) ($item['time'] ?? '09:00'));
                        $tlTitle = trim((string) ($item['title'] ?? 'Nghi Lễ Cưới'));
                        $isEven = ($idx % 2 === 0);
                    @endphp
                    <div class="mayhen_invitation_timeline_item">
                        @if($isEven)
                            <div class="mayhen_invitation_timeline_col--left">
                                <span class="mayhen_invitation_timeline_text" data-sync-target="timeline.{{ $idx }}.title">{{ $tlTitle }}</span>
                            </div>
                        @else
                            <div class="mayhen_invitation_timeline_col--left">
                                <span class="mayhen_invitation_timeline_time" data-sync-target="timeline.{{ $idx }}.time">{{ $tlTime }}</span>
                            </div>
                        @endif

                        <div class="mayhen_invitation_timeline_dot" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2L14.8 9.2L22 12L14.8 14.8L12 22L9.2 14.8L2 12L9.2 9.2L12 2Z"/></svg>
                        </div>

                        @if($isEven)
                            <div class="mayhen_invitation_timeline_col--right">
                                <span class="mayhen_invitation_timeline_time" data-sync-target="timeline.{{ $idx }}.time">{{ $tlTime }}</span>
                            </div>
                        @else
                            <div class="mayhen_invitation_timeline_col--right">
                                <span class="mayhen_invitation_timeline_text" data-sync-target="timeline.{{ $idx }}.title">{{ $tlTitle }}</span>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

        {{-- SECTION 5: QUY ĐỊNH TRANG PHỤC (DRESSCODE — HIDDEN IN CURATED 7) --}}
        @if(!$isCuratedSeven)
            <section id="mayhen_section_dresscode" class="mayhen_invitation_section mayhen_invitation_dresscode mayhen_invitation_reveal" data-mayhen-section="dresscode">
                <h2 class="mayhen_invitation_dresscode_title">Dresscode</h2>

                <div class="mayhen_invitation_dresscode_swatches" data-sync-target="dresscode_colors" aria-label="Bảng màu trang phục gợi ý">
                    @foreach($validDressColors as $hex)
                        <span class="mayhen_invitation_dresscode_circle" title="{{ $hex }}">
                            <svg viewBox="0 0 58 58" width="100%" height="100%" aria-hidden="true">
                                <circle cx="29" cy="29" r="29" fill="{{ $hex }}" />
                            </svg>
                        </span>
                    @endforeach
                </div>

                <p class="mayhen_invitation_dresscode_note" data-sync-target="dresscode_note">{{ $dresscodeNote }}</p>
                <img class="mayhen_invitation_dresscode_lotus_corner" src="{{ $assetBase }}/images/gold-lotus-corner.webp" alt="" aria-hidden="true">
            </section>
        @endif

        {{-- SECTION 6: ALBUM 10 ẢNH CƯỚI + LIGHTBOX --}}
        <section id="mayhen_section_album" class="mayhen_invitation_section mayhen_invitation_gallery mayhen_invitation_reveal" data-mayhen-section="album">
            <h2 class="mayhen_invitation_gallery_title">Những khoảnh khắc ngọt ngào</h2>
            <p class="mayhen_invitation_gallery_sub">Cùng nhìn những ảnh cưới vô cùng tâm đắc của chúng mình nhé.</p>

            <div class="mayhen_invitation_gallery_grid">
                @foreach($galleryPhotos as $gIdx => $gUrl)
                    <button
                        type="button"
                        class="mayhen_invitation_gallery_item"
                        data-lightbox-index="{{ $gIdx }}"
                        aria-label="Phóng to ảnh cưới số {{ $gIdx + 1 }}"
                    >
                        <img
                            class="mayhen_invitation_gallery_img"
                            src="{{ $gUrl }}"
                            alt="Khoảnh khắc cưới {{ $gIdx + 1 }} của {{ $groomName }} và {{ $brideName }}"
                            data-sync-target="gallery.{{ $gIdx }}"
                            loading="lazy"
                        >
                    </button>
                @endforeach
            </div>
        </section>

        {{-- SECTION 7: WEDDING COUNTDOWN + CALENDAR + 3-PHOTO COLLAGE --}}
        <section id="mayhen_section_countdown" class="mayhen_invitation_section mayhen_invitation_countdown_calendar mayhen_invitation_reveal" data-mayhen-section="countdown_calendar">
            <h2 class="mayhen_invitation_countdown_title">WEDDING<br>COUNTDOWN</h2>

            <div class="mayhen_invitation_countdown" data-countdown="{{ $targetIso }}" aria-label="Đếm ngược ngày cưới">
                <div class="mayhen_invitation_cd_box">
                    <span class="mayhen_invitation_cd_num mayhen_invitation_cd_day" data-sync-target="countdown_day">00</span>
                    <span class="mayhen_invitation_cd_label">Ngày</span>
                </div>
                <div class="mayhen_invitation_cd_box">
                    <span class="mayhen_invitation_cd_num mayhen_invitation_cd_hour" data-sync-target="countdown_hour">00</span>
                    <span class="mayhen_invitation_cd_label">Giờ</span>
                </div>
                <div class="mayhen_invitation_cd_box">
                    <span class="mayhen_invitation_cd_num mayhen_invitation_cd_min" data-sync-target="countdown_min">00</span>
                    <span class="mayhen_invitation_cd_label">Phút</span>
                </div>
                <div class="mayhen_invitation_cd_box">
                    <span class="mayhen_invitation_cd_num mayhen_invitation_cd_sec" data-sync-target="countdown_sec">00</span>
                    <span class="mayhen_invitation_cd_label">Giây</span>
                </div>
            </div>

            <p class="mayhen_invitation_countdown_desc">Cùng đếm ngược Lễ Thành Hôn nhé!</p>

            {{-- Lotus Monthly Calendar --}}
            <div class="mayhen_invitation_calendar">
                <p class="mayhen_invitation_calendar_month_year" data-sync-target="calendar_month_year">{{ $calendarMonthYear }}</p>
                <div class="mayhen_invitation_calendar_weekdays" aria-hidden="true">
                    <span>T2</span><span>T3</span><span>T4</span><span>T5</span><span>T6</span><span>T7</span><span>CN</span>
                </div>
                <div class="mayhen_invitation_calendar_body" data-sync-target="wedding_calendar">
                    @for($empty = 0; $empty < $calendarFirstWeekday; $empty++)
                        <span class="mayhen_invitation_calendar_day" aria-hidden="true"></span>
                    @endfor
                    @for($day = 1; $day <= $calendarDaysInMonth; $day++)
                        @php $isWeddingDay = ($day === (int) $wDay); @endphp
                        <span class="mayhen_invitation_calendar_day{{ $isWeddingDay ? ' mayhen_invitation_selected mayhen_invitation_calendar_selected_day' : '' }}">{{ $day }}</span>
                    @endfor
                </div>
                <a href="{{ $gcalUrl }}" target="_blank" rel="noopener noreferrer" class="mayhen_invitation_add_calendar_btn" data-gcal-link="1">
                    <span>+ Thêm vào Google Calendar</span>
                </a>
            </div>

            {{-- Signature 3-Photo Overlapping Collage --}}
            <div class="mayhen_invitation_collage">
                <div class="mayhen_invitation_collage_back">
                    <div class="mayhen_invitation_collage_side">
                        <img src="{{ $groomPhoto }}" alt="Ảnh chú rể" loading="lazy">
                    </div>
                    <div class="mayhen_invitation_collage_side">
                        <img src="{{ $bridePhoto }}" alt="Ảnh cô dâu" loading="lazy">
                    </div>
                </div>
                <div class="mayhen_invitation_collage_front">
                    <img src="{{ $assetBase }}/images/gallery-05.webp" alt="Ảnh đôi uyên ương" loading="lazy">
                </div>
            </div>

            <p class="mayhen_invitation_happy_wedding">Happy Wedding</p>
            <p class="mayhen_invitation_happy_names" data-sync-target="couple_names">
                <span data-sync-target="groom_name">{{ $groomShort }}</span>
                <span>&amp;</span>
                <span data-sync-target="bride_name">{{ $brideShort }}</span>
            </p>
        </section>

        {{-- SECTION 8: LOVE STORY (3 POLAROID CHAPTERS) --}}
        <section id="mayhen_section_story" class="mayhen_invitation_section mayhen_invitation_story mayhen_invitation_quote mayhen_invitation_reveal" data-mayhen-section="story">
            <h2 class="mayhen_invitation_ladi_headline_story" data-sync-target="story_title">{{ $storyTitle }}</h2>
            <p class="mayhen_invitation_story_subtitle" data-sync-target="story_subtitle">{{ $storySubtitle }}</p>

            <div class="mayhen_invitation_story_chapters">
                <article class="mayhen_invitation_story_chapter">
                    <div class="mayhen_invitation_polaroid_wrap">
                        <div class="mayhen_invitation_polaroid">
                            <img
                                class="mayhen_invitation_story_img"
                                src="{{ $saveDatePhoto }}"
                                alt="Gặp gỡ và duyên phận"
                                data-sync-target="save_date_photo_url"
                                loading="lazy"
                            >
                            <div class="mayhen_invitation_polaroid_hearts" aria-hidden="true">&#9829; &#9829; &#9829; &#9829; &#9829;</div>
                        </div>
                        <img class="mayhen_invitation_polaroid_brush" src="{{ $assetBase }}/images/story-gold-brush.webp" alt="" aria-hidden="true">
                    </div>
                    <h3 class="mayhen_invitation_story_chapter_heading">Gặp gỡ và duyên phận</h3>
                    <blockquote class="mayhen_invitation_quote_text" data-sync-target="couple_quote">{{ $coupleQuote }}</blockquote>
                </article>

                <article class="mayhen_invitation_story_chapter">
                    <div class="mayhen_invitation_polaroid_wrap">
                        <img class="mayhen_invitation_polaroid_bow" src="{{ $assetBase }}/images/story-ribbon-bow.webp" alt="" aria-hidden="true">
                        <div class="mayhen_invitation_polaroid">
                            <img src="{{ $assetBase }}/images/gallery-01.webp" alt="Hẹn hò và tỏ tình" loading="lazy">
                        </div>
                        <img class="mayhen_invitation_polaroid_flower" src="{{ $assetBase }}/images/story-dried-flower.webp" alt="" aria-hidden="true">
                    </div>
                    <h3 class="mayhen_invitation_story_chapter_heading">Hẹn hò và tỏ tình</h3>
                    <p class="mayhen_invitation_story_content" data-sync-target="story_content">{{ $storyContent }}</p>
                </article>

                <article class="mayhen_invitation_story_chapter">
                    <div class="mayhen_invitation_polaroid_wrap">
                        <div class="mayhen_invitation_polaroid">
                            <img src="{{ $assetBase }}/images/story-photo-1.webp" alt="Ngày mình chung đôi" loading="lazy">
                        </div>
                        <img class="mayhen_invitation_polaroid_lotus" src="{{ $assetBase }}/images/story-pink-lotus.webp" alt="" aria-hidden="true">
                    </div>
                    <h3 class="mayhen_invitation_story_chapter_heading">Ngày mình chung đôi</h3>
                    <p class="mayhen_invitation_story_text">
                        Được ai đó yêu sâu sắc sẽ mang đến cho bạn sức mạnh, và yêu ai đó sâu sắc sẽ mang lại cho bạn dũng khí. Từ hôm nay, chúng mình cùng bước chung một con đường hạnh phúc.
                    </p>
                </article>
            </div>
        </section>

        {{-- SECTION 9: HỘP MỪNG CƯỚI & VIETQR ĐỘNG (HIDDEN IN CURATED 7) --}}
        @if(!$isCuratedSeven)
            <section id="mayhen_section_gift" class="mayhen_invitation_section mayhen_invitation_gift mayhen_invitation_reveal" data-mayhen-section="gift">
                <h2 class="mayhen_invitation_gift_title">Hộp mừng cưới</h2>
                <p class="mayhen_invitation_gift_desc">Cảm ơn tất cả các tình cảm mà mọi người đã dành cho vợ chồng chúng mình.</p>

                <button type="button" class="mayhen_invitation_gift_box" aria-expanded="{{ $isEmbed ? 'true' : 'false' }}" aria-controls="mayhen_gift_qr_panel">
                    <svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="10" y="26" width="44" height="28" rx="3"/>
                        <rect x="7" y="18" width="50" height="8" rx="2"/>
                        <line x1="32" y1="18" x2="32" y2="54"/>
                        <path d="M32 18C27 10 17 9 17 14.5C17 17.5 23 18 32 18Z"/>
                        <path d="M32 18C37 10 47 9 47 14.5C47 17.5 41 18 32 18Z"/>
                    </svg>
                    <span class="mayhen_invitation_gift_box_hint">Mở Hộp Mừng Cưới</span>
                </button>

                <div id="mayhen_gift_qr_panel" class="mayhen_invitation_gift_panel{{ $isEmbed ? ' is-open' : '' }}">
                    <div class="mayhen_invitation_qr_grid">
                        <div class="mayhen_invitation_gift_card_groom">
                            <span class="mayhen_invitation_gift_role">Mừng Cưới Nhà Trai</span>
                            <div class="mayhen_invitation_qr_box">
                                <img
                                    class="mayhen_invitation_gift_qr_groom"
                                    src="{{ $qrGroomUrl }}"
                                    alt="Mã VietQR Nhà Trai"
                                    data-sync-target="qr_groom_image"
                                >
                            </div>
                            <span class="mayhen_invitation_gift_bank" data-sync-target="groom_bank_name">{{ $groomBankName }}</span>
                            <b class="mayhen_invitation_gift_acc" data-sync-target="groom_bank_account">{{ $groomBankAccount }}</b>
                            <span class="mayhen_invitation_gift_holder" data-sync-target="groom_account_name">{{ $groomAccountName }}</span>
                            <button type="button" class="mayhen_invitation_copy_btn" data-copy-target="groom">Sao chép STK</button>
                        </div>

                        <div class="mayhen_invitation_gift_card_bride">
                            <span class="mayhen_invitation_gift_role">Mừng Cưới Nhà Gái</span>
                            <div class="mayhen_invitation_qr_box">
                                <img
                                    class="mayhen_invitation_gift_qr_bride"
                                    src="{{ $qrBrideUrl }}"
                                    alt="Mã VietQR Nhà Gái"
                                    data-sync-target="qr_bride_image"
                                >
                            </div>
                            <span class="mayhen_invitation_gift_bank" data-sync-target="bride_bank_name">{{ $brideBankName }}</span>
                            <b class="mayhen_invitation_gift_acc" data-sync-target="bride_bank_account">{{ $brideBankAccount }}</b>
                            <span class="mayhen_invitation_gift_holder" data-sync-target="bride_account_name">{{ $brideAccountName }}</span>
                            <button type="button" class="mayhen_invitation_copy_btn" data-copy-target="bride">Sao chép STK</button>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- SECTION 10: TƯƠNG TÁC — RSVP, SỔ KÝ TÊN CANVAS, SỔ LƯU BÚT & THANK YOU --}}
        <section id="mayhen_section_ending" class="mayhen_invitation_section mayhen_invitation_interactive_ending" data-mayhen-section="ending">

            {{-- 10.1 Xác Nhận Tham Dự (RSVP — Luật #8: Tuyệt đối KHÔNG có ảnh cặp đôi/ảnh người) --}}
            <div id="mayhen_section_rsvp" class="mayhen_invitation_rsvp mayhen_invitation_reveal">
                <img class="mayhen_invitation_rsvp_lotus_bg" src="{{ $assetBase }}/images/rsvp-lotus-left.webp" alt="" aria-hidden="true">

                <div class="mayhen_invitation_rsvp_botanical_crest" aria-hidden="true">
                    <img class="mayhen_invitation_rsvp_wreath_img" src="{{ $assetBase }}/images/rsvp-lotus-wreath.webp" alt="">
                    <div class="mayhen_invitation_wax_seal_emblem" data-mayhen-wax-seal>
                        <svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M32 14C26 22 25 32 32 42C39 32 38 22 32 14Z"/>
                            <path d="M32 42C22 39 15 31 15 21C22 22 28 29 32 42Z"/>
                            <path d="M32 42C42 39 49 31 49 21C42 22 36 29 32 42Z"/>
                            <path d="M22 45C27 47 37 47 42 45"/>
                        </svg>
                        <span class="mayhen_invitation_wax_monogram" data-mayhen-wax-monogram>
                            <span data-monogram-role="groom">{{ $groomInitial }}</span>&amp;<span data-monogram-role="bride">{{ $brideInitial }}</span>
                        </span>
                    </div>
                </div>

                <h2 class="mayhen_invitation_rsvp_title">Xác Nhận Tham Dự</h2>
                <p class="mayhen_invitation_rsvp_sub">
                    Sự có mặt của quý khách là niềm vui lớn đối với chúng tôi. Vui lòng xác nhận để buổi tiệc được chuẩn bị thật chỉn chu nhé!
                </p>

                @if($isRsvpClosed)
                    <p class="mayhen_invitation_status_msg">{{ $rsvpClosedNotice }}</p>
                @else
                    <form class="mayhen_invitation_rsvp_form" novalidate>
                        <input
                            type="text"
                            name="guest_name"
                            class="mayhen_invitation_rsvp_input"
                            placeholder="Họ và Tên"
                            maxlength="100"
                            value="{{ $guestName !== 'Quý Khách' ? $guestName : '' }}"
                            required
                            aria-label="Họ và tên khách mời"
                        >

                        <div class="mayhen_invitation_rsvp_radio_box" role="radiogroup" aria-label="Trạng thái tham dự">
                            <label class="mayhen_invitation_rsvp_radio_label">
                                <input type="radio" name="attending_status" value="attending" checked>
                                <span>Có, tôi sẽ đến</span>
                            </label>
                            <label class="mayhen_invitation_rsvp_radio_label">
                                <input type="radio" name="attending_status" value="declined">
                                <span>Xin lỗi, tôi bận mất rồi</span>
                            </label>
                            <label class="mayhen_invitation_rsvp_radio_label">
                                <input type="radio" name="attending_status" value="uncertain">
                                <span>Chưa chắc chắn</span>
                            </label>
                        </div>

                        <div class="mayhen_invitation_rsvp_row">
                            <select name="adults_count" class="mayhen_invitation_rsvp_select" aria-label="Số người lớn">
                                <option value="1" selected>1 người lớn</option>
                                <option value="2">2 người lớn</option>
                                <option value="3">3 người lớn</option>
                                <option value="4">4 người lớn</option>
                                <option value="5">5 người lớn</option>
                            </select>
                            <select name="children_count" class="mayhen_invitation_rsvp_select" aria-label="Số trẻ em">
                                <option value="0" selected>0 trẻ em</option>
                                <option value="1">1 trẻ em</option>
                                <option value="2">2 trẻ em</option>
                                <option value="3">3 trẻ em</option>
                            </select>
                        </div>

                        <textarea
                            name="wishes"
                            class="mayhen_invitation_rsvp_textarea"
                            rows="3"
                            maxlength="1000"
                            placeholder="Gửi lời nhắn cho cô dâu chú rể"
                            aria-label="Lời nhắn gửi cô dâu chú rể"
                        ></textarea>

                        <button type="submit" class="mayhen_invitation_rsvp_submit_btn">Xác nhận</button>
                        <p class="mayhen_invitation_status_msg" data-rsvp-status aria-live="polite"></p>
                    </form>
                @endif
            </div>

            {{-- 10.2 Sổ Ký Tên Điện Tử Canvas (Luật #8: Tuyệt đối KHÔNG có ảnh cặp đôi/ảnh người) --}}
            <div id="mayhen_section_signature" class="mayhen_invitation_signature mayhen_invitation_reveal">
                <div class="mayhen_invitation_signature_card">
                    <div class="mayhen_invitation_sig_crest" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 19l7-7 3 3-7 7-3-3z"/>
                            <path d="M18 13l-1.5-7.5L2 2l3.5 14.5L13 18l5-5z"/>
                            <path d="M2 2l7.586 7.586"/>
                        </svg>
                    </div>
                    <h2 class="mayhen_invitation_sig_title">Sổ Ký Tên Chúc Phúc</h2>
                    <p class="mayhen_invitation_sig_sub">Hãy lưu lại nét bút kỷ niệm ngọt ngào gửi tặng đôi uyên ương.</p>

                    <input
                        type="text"
                        class="mayhen_invitation_sig_name_input"
                        placeholder="Nhập tên của bạn trước khi lưu chữ ký"
                        maxlength="80"
                        value="{{ $guestName !== 'Quý Khách' ? $guestName : '' }}"
                        aria-label="Tên người ký tên"
                    >

                    <div class="mayhen_invitation_sig_bg">
                        <canvas class="mayhen_invitation_signature_canvas" aria-label="Khung vẽ chữ ký điện tử"></canvas>
                        <span class="mayhen_invitation_sig_placeholder">Ký tên của bạn tại đây...</span>
                    </div>

                    <div class="mayhen_invitation_sig_toolbar">
                        <div class="mayhen_invitation_sig_colors" role="group" aria-label="Chọn màu mực">
                            <button type="button" class="mayhen_invitation_sig_dot is-active" data-ink="#2b4922" aria-label="Mực xanh sen" title="Mực xanh sen">
                                <svg viewBox="0 0 24 24" width="100%" height="100%" aria-hidden="true"><circle cx="12" cy="12" r="12" fill="#2b4922"/></svg>
                            </button>
                            <button type="button" class="mayhen_invitation_sig_dot" data-ink="#9c6c24" aria-label="Mực vàng đồng" title="Mực vàng đồng">
                                <svg viewBox="0 0 24 24" width="100%" height="100%" aria-hidden="true"><circle cx="12" cy="12" r="12" fill="#9c6c24"/></svg>
                            </button>
                            <button type="button" class="mayhen_invitation_sig_dot" data-ink="#1a1d19" aria-label="Mực đen than" title="Mực đen than">
                                <svg viewBox="0 0 24 24" width="100%" height="100%" aria-hidden="true"><circle cx="12" cy="12" r="12" fill="#1a1d19"/></svg>
                            </button>
                        </div>
                    </div>

                    <div class="mayhen_invitation_sig_actions">
                        <button type="button" class="mayhen_invitation_sig_btn" data-sig-action="clear">Xóa chữ ký</button>
                        <button type="button" class="mayhen_invitation_sig_btn" data-sig-action="preview">Xem trước</button>
                        <button type="button" class="mayhen_invitation_sig_btn mayhen_invitation_sig_btn--primary mayhen_invitation_signature_save_btn" data-sig-action="save">Lưu chữ ký</button>
                    </div>

                    <div class="mayhen_invitation_sig_preview_box" data-sig-preview-box>
                        <img class="mayhen_invitation_sig_preview_img" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="Xem trước chữ ký">
                        <a href="#" download="chu-ky-chuc-phuc.png" class="mayhen_invitation_sig_download_link" data-sig-download>Tải ảnh chữ ký PNG</a>
                    </div>

                    <p class="mayhen_invitation_status_msg" data-sig-status aria-live="polite"></p>
                </div>
            </div>

            {{-- 10.3 Sổ Lưu Bút Lời Chúc (Exact Loture White Lotus Backdrop + Lime-Emerald Pill Button) --}}
            <div id="mayhen_section_wishes" class="mayhen_invitation_wishes mayhen_invitation_reveal">
                <img class="mayhen_invitation_wishes_icon" src="{{ $assetBase }}/images/wishes-icon.webp" alt="" aria-hidden="true">
                <h2 class="mayhen_invitation_wishes_title">Sổ Lưu Bút</h2>

                <div class="mayhen_invitation_wishes_glass">
                    <p class="mayhen_invitation_wishes_lead">
                        Cảm ơn bạn rất nhiều vì đã gửi những lời chúc mừng tốt đẹp nhất đến đám cưới của chúng tôi!
                    </p>

                    <form class="mayhen_invitation_wish_form" novalidate>
                        <input
                            type="text"
                            name="name"
                            class="mayhen_invitation_wish_input"
                            placeholder="Họ và Tên"
                            maxlength="100"
                            value="{{ $guestName !== 'Quý Khách' ? $guestName : '' }}"
                            required
                            aria-label="Họ và tên người chúc"
                        >

                        <textarea
                            name="message"
                            class="mayhen_invitation_wish_textarea"
                            rows="3"
                            maxlength="1000"
                            placeholder="Nhập lời chúc của bạn"
                            required
                            aria-label="Nội dung lời chúc"
                        ></textarea>

                        <select class="mayhen_invitation_wish_select" data-wish-preset aria-label="Lời chúc gợi ý sẵn">
                            <option value="">Lời chúc gợi ý sẵn</option>
                            <option value="Chúc hai bạn trăm năm hạnh phúc, sớm đón tin vui và mãi yêu thương nhau như ngày đầu!">Chúc trăm năm hạnh phúc, sớm đón tin vui</option>
                            <option value="Chúc mừng ngày trọng đại của cô dâu chú rể! Mong hành trình mới của hai bạn luôn ngập tràn tiếng cười và bình an.">Chúc hành trình mới ngập tràn tiếng cười</option>
                            <option value="Thật hạnh phúc khi được chứng kiến tình yêu đẹp của hai bạn đơm hoa kết trái. Chúc mãi bền lâu!">Chúc tình yêu đơm hoa kết trái bền lâu</option>
                        </select>

                        <button type="submit" class="mayhen_invitation_wish_submit_btn">Gửi lời chúc cho Dâu Rể</button>
                        <p class="mayhen_invitation_status_msg" data-wish-status aria-live="polite"></p>
                    </form>

                    <div class="mayhen_invitation_wish_list" data-wish-list>
                        @foreach($wishesList as $wish)
                            <article class="mayhen_invitation_wish_item">
                                <strong class="mayhen_invitation_wish_author">{{ $wish->name }}</strong>
                                <p class="mayhen_invitation_wish_msg">{{ $wish->message }}</p>
                                @if(!empty($wish->reply))
                                    <div class="mayhen_invitation_wish_reply">Phản hồi từ Dâu Rể: {{ $wish->reply }}</div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- 10.4 Thank You Ending (Full Footer vs Compact Curated Footer) --}}
            @if(!$isCuratedSeven)
                <div class="mayhen_invitation_ending mayhen_invitation_reveal">
                    <h2 class="mayhen_invitation_ending_title" data-sync-target="thank_you_title">{{ $thankYouTitle }}</h2>

                    <div class="mayhen_invitation_ending_ring">
                        <span class="mayhen_invitation_ending_photo_inner">
                            <img
                                class="mayhen_invitation_ending_photo"
                                src="{{ $footerPhoto }}"
                                alt="Cảm ơn từ {{ $groomName }} và {{ $brideName }}"
                                data-sync-target="footer_photo_url"
                                loading="lazy"
                            >
                        </span>
                    </div>

                    <p class="mayhen_invitation_ending_text" data-sync-target="thank_you_quote">{{ $thankYouQuote }}</p>

                    <p class="mayhen_invitation_ending_couple_name" data-sync-target="couple_names">
                        <span data-sync-target="groom_name">{{ $groomShort }}</span>
                        <span>&amp;</span>
                        <span data-sync-target="bride_name">{{ $brideShort }}</span>
                    </p>
                </div>
            @else
                <div class="mayhen_invitation_ending_curated">
                    <p class="mayhen_invitation_ending_text" data-sync-target="thank_you_quote">{{ $thankYouQuote }}</p>
                    <p class="mayhen_invitation_ending_couple_name" data-sync-target="couple_names">
                        <span data-sync-target="groom_name">{{ $groomShort }}</span>
                        <span>&amp;</span>
                        <span data-sync-target="bride_name">{{ $brideShort }}</span>
                    </p>
                </div>
            @endif
        </section>

    </main>
</div>
@endsection

@section('modals')
<div class="mayhen_invitation_lightbox" role="dialog" aria-modal="true" aria-label="Xem phóng to ảnh cưới" hidden>
    <button type="button" class="mayhen_invitation_lb_close" aria-label="Đóng xem ảnh">&times;</button>
    <button type="button" class="mayhen_invitation_lb_nav mayhen_invitation_lb_nav--prev" aria-label="Ảnh trước">&#8249;</button>
    <img class="mayhen_invitation_lb_img" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="Ảnh cưới phóng to">
    <button type="button" class="mayhen_invitation_lb_nav mayhen_invitation_lb_nav--next" aria-label="Ảnh kế tiếp">&#8250;</button>
    <span class="mayhen_invitation_lb_counter">1 / 10</span>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ route('templates.asset', ['slug' => $slug, 'path' => 'script.js'], false) }}?v={{ @filemtime(resource_path('views/client/invitations/' . $slug . '/script.js')) ?: '1' }}"></script>
@endpush
