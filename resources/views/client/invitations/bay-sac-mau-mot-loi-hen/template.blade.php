@extends('client.layouts.invitation')

@php
    $isEmbed = request()->boolean('embed') || request()->get('mode') === 'editor';
    $isCuratedSeven = !empty($curatedSevenMode);
    $autoOpened = $isEmbed || ($isCuratedSeven && request()->boolean('crafting'));
    $slug = 'bay-sac-mau-mot-loi-hen';
    $assetBase = url('/mau-thiep/' . $slug . '/assets');

    $resolveAsset = function ($val, $fallbackRel) use ($assetBase) {
        $v = trim((string) $val);
        if ($v === '') {
            return $assetBase . '/' . ltrim($fallbackRel, '/');
        }
        if (str_starts_with($v, 'http://') || str_starts_with($v, 'https://')) {
            return $v;
        }
        if (str_starts_with($v, '/storage/') || str_starts_with($v, '/mau-thiep/') || str_starts_with($v, '/assets/')) {
            return url($v);
        }
        return $assetBase . '/' . ltrim($v, '/');
    };

    $extraData = $wedding->extra_data ?? ($invitation->extra_data ?? []);
    if (is_string($extraData)) {
        $extraData = json_decode($extraData, true) ?? [];
    }
    if (!is_array($extraData)) {
        $extraData = [];
    }

    $groomName = trim((string) ($wedding->groom_name ?? '')) ?: 'Nguyễn Văn Hoàng';
    $brideName = trim((string) ($wedding->bride_name ?? '')) ?: 'Trần Thị Lan';
    $groomShort = collect(explode(' ', $groomName))->filter()->last() ?: 'Hoàng';
    $brideShort = collect(explode(' ', $brideName))->filter()->last() ?: 'Lan';
    $coupleNames = $groomName . ' & ' . $brideName;

    $guestDisplayName = trim((string) ($guestName ?? request()->query('khach', ''))) ?: 'Quý Khách';

    $weddingDateRaw = trim((string) ($wedding->wedding_date ?? '')) ?: '2026-12-12';
    try {
        $weddingDateObj = \Carbon\Carbon::parse($weddingDateRaw);
    } catch (\Throwable $e) {
        $weddingDateObj = \Carbon\Carbon::parse('2026-12-12');
    }

    $weekdaysVi = ['Chủ Nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];
    $weddingWeekday = $weekdaysVi[$weddingDateObj->dayOfWeek] ?? 'Thứ Bảy';
    $weddingDay = $weddingDateObj->format('d');
    $weddingMonth = $weddingDateObj->format('m');
    $weddingYear = $weddingDateObj->format('Y');
    $weddingDateIso = $weddingDateObj->format('Y-m-d');
    $weddingDateDot = $weddingDateObj->format('d.m.Y');
    $weddingDayMonth = $weddingDay . '.' . $weddingMonth;

    $lunarDate = trim((string) ($extraData['lunar_date'] ?? $extraData['wedding_lunar_date'] ?? '')) ?: '( ' . \App\Support\VietnameseLunarLabel::fromSolarDate($weddingDateObj, '') . ' )';
    $heroSubtitle = $extraData['hero_subtitle'] ?? 'Song hỷ lâm môn';
    $heroPhoto = $resolveAsset($extraData['hero_photo'] ?? '', 'images/hero-couple.webp');
    $musicUrl = $resolveAsset($extraData['music_url'] ?? '', 'wedding-song.mp3');

    $saveDatePhoto = $resolveAsset($extraData['save_date_photo'] ?? '', 'images/save-date.webp');
    $loveQuote = $extraData['love_quote'] ?? 'Trăm năm tình viên mãn, bạc đầu nghĩa phu thê — cùng nhau bước qua bảy sắc màu cuộc đời bằng một lời hẹn son sắt.';
    $groomBio = $extraData['groom_bio'] ?? 'Chân thành, vững chãi và luôn dành trọn yêu thương để cùng xây tổ ấm bình yên.';
    $brideBio = $extraData['bride_bio'] ?? 'Dịu dàng, rạng rỡ và là mảnh ghép ngọt ngào nhất trong hành trình chung đôi.';

    $groomFather = $extraData['groom_father'] ?? 'Ông Nguyễn Văn Bình';
    $groomMother = $extraData['groom_mother'] ?? 'Bà Lê Thị Hoa';
    $groomAddress = $extraData['groom_address'] ?? 'Ba Đình, Hà Nội';
    $groomTitle = $extraData['groom_title'] ?? 'Trưởng nam';
    $groomPortrait = $resolveAsset($extraData['groom_portrait'] ?? '', 'images/groom-portrait.webp');

    $brideFather = $extraData['bride_father'] ?? 'Ông Trần Văn Phúc';
    $brideMother = $extraData['bride_mother'] ?? 'Bà Phạm Thị Mai';
    $brideAddress = $extraData['bride_address'] ?? 'Cầu Giấy, Hà Nội';
    $brideTitle = $extraData['bride_title'] ?? 'Thứ nữ';
    $bridePortrait = $resolveAsset($extraData['bride_portrait'] ?? '', 'images/bride-portrait.webp');

    $weddingTime = $extraData['wedding_time'] ?? '18:00';
    $weddingTimeH = str_replace(':', 'h', $weddingTime);
    $countdownTitle = $extraData['countdown_title'] ?? 'Đếm ngược ngày chung đôi';
    $calendarNote = $extraData['calendar_note'] ?? 'Ngày lành tháng tốt — Song Hỷ Lâm Môn';

    $venueName = $extraData['venue_name'] ?? ($wedding->venue_name ?? 'Trung Tâm Tiệc Cưới Hoàng Gia');
    $venueAddress = $extraData['venue_address'] ?? ($wedding->venue_address ?? 'Hà Nội');
    $receptionMapUrl = trim((string) ($extraData['reception_map_url'] ?? '')) ?: 'https://maps.google.com/?q=' . urlencode($venueName . ', ' . $venueAddress);

    $vuquyTime = $extraData['vuquy_time'] ?? '08:00';
    $vuquyVenue = $extraData['vuquy_venue'] ?? 'Tư gia nhà gái · Cầu Giấy, Hà Nội';
    $ceremonyTitle = $extraData['ceremony_title'] ?? 'Lễ Thành Hôn';
    $ceremonyTime = $extraData['ceremony_time'] ?? '10:00';
    $ceremonyVenue = $extraData['ceremony_venue'] ?? 'Tư gia nhà trai · Ba Đình, Hà Nội';
    $ceremonyMapUrl = trim((string) ($extraData['ceremony_map_url'] ?? '')) ?: 'https://maps.google.com/?q=' . urlencode($ceremonyVenue);

    $timelineItems = [
        [
            'idx' => 1,
            'time' => $extraData['timeline_1_time'] ?? '17h00',
            'title' => $extraData['timeline_1_title'] ?? 'Đón khách',
            'desc' => $extraData['timeline_1_desc'] ?? 'Đón tiếp quý khách & chụp ảnh lưu niệm cùng gia đình',
        ],
        [
            'idx' => 2,
            'time' => $extraData['timeline_2_time'] ?? '18h00',
            'title' => $extraData['timeline_2_title'] ?? 'Khai tiệc',
            'desc' => $extraData['timeline_2_desc'] ?? 'Nghi lễ ra mắt hai bên gia đình & khai tiệc mừng tân hôn',
        ],
        [
            'idx' => 3,
            'time' => $extraData['timeline_3_time'] ?? '18h30',
            'title' => $extraData['timeline_3_title'] ?? 'Cắt bánh, rót rượu',
            'desc' => $extraData['timeline_3_desc'] ?? 'Nâng ly chúc phúc trăm năm viên mãn',
        ],
        [
            'idx' => 4,
            'time' => $extraData['timeline_4_time'] ?? '19h00',
            'title' => $extraData['timeline_4_title'] ?? 'Giao lưu',
            'desc' => $extraData['timeline_4_desc'] ?? 'Văn nghệ, tung hoa cưới và lưu giữ kỷ niệm',
        ],
    ];

    $dresscodeSubtitle = $extraData['dresscode_subtitle'] ?? 'Gợi ý sắc màu dự tiệc';
    $dresscodeNote = $extraData['dresscode_note'] ?? 'Rất hân hạnh đón tiếp quý khách trong trang phục tông đỏ nhung, vàng champagne, kem ngà hoặc đen cổ điển.';
    $dresscodeColors = $extraData['dresscode_colors'] ?? [
        ['name' => 'Đỏ Nhung', 'hex' => '#8E1B26'],
        ['name' => 'Vàng Đồng', 'hex' => '#D9AD55'],
        ['name' => 'Kem Ngà', 'hex' => '#FBF3EC'],
        ['name' => 'Đen Huyền', 'hex' => '#2B1A1D'],
    ];
    if (is_string($dresscodeColors)) {
        $dresscodeColors = json_decode($dresscodeColors, true) ?: [];
    }

    $albumTitle = $extraData['album_title'] ?? 'Khoảnh Khắc Hạnh Phúc';
    $albumPhotos = [];
    for ($i = 1; $i <= 10; $i++) {
        $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
        $albumPhotos[$i] = $resolveAsset($extraData['album_photo_' . $i] ?? '', 'images/gallery-' . $num . '.webp');
    }

    $giftTitle = $extraData['gift_title'] ?? 'Lì xì mừng';
    $giftNote = $extraData['gift_note'] ?? 'Sự hiện diện của bạn là món quà quý giá nhất. Nếu không thể tham dự trực tiếp, bạn có thể gửi chút lộc hỷ tới đôi uyên ương.';
    $groomBankName = $extraData['groom_bank_name'] ?? 'Vietcombank';
    $groomBankAccount = $extraData['groom_bank_account'] ?? '1028889999';
    $groomBankHolder = $extraData['groom_bank_holder'] ?? 'NGUYEN VAN HOANG';
    $groomQrRaw = $extraData['groom_qr'] ?? '';
    $groomQr = \App\Services\VietQrService::resolveQrImage(
        $groomQrRaw,
        $groomBankName,
        $groomBankAccount,
        $groomBankHolder,
        'Mung cuoi ' . $groomShort . ' ' . $brideShort
    ) ?: $resolveAsset($groomQrRaw, 'images/qr-groom.webp');

    $brideBankName = $extraData['bride_bank_name'] ?? 'Techcombank';
    $brideBankAccount = $extraData['bride_bank_account'] ?? '19036668888';
    $brideBankHolder = $extraData['bride_bank_holder'] ?? 'TRAN THI LAN';
    $brideQrRaw = $extraData['bride_qr'] ?? '';
    $brideQr = \App\Services\VietQrService::resolveQrImage(
        $brideQrRaw,
        $brideBankName,
        $brideBankAccount,
        $brideBankHolder,
        'Mung cuoi ' . $groomShort . ' ' . $brideShort
    ) ?: $resolveAsset($brideQrRaw, 'images/qr-bride.webp');

    $thankYouTitle = $extraData['thank_you_title'] ?? 'Đa tạ quý khách';
    $thankYouMessage = $extraData['thank_you_message'] ?? 'Sự hiện diện của bạn là niềm vinh hạnh của gia đình chúng tôi.';

    $invitationId = $invitation->id ?? 0;
    $isPreview = !$invitationId;
    $rsvpEndpoint = !empty($rsvpSubmitUrl) ? $rsvpSubmitUrl : ($isPreview ? route('templates.preview.rsvp', $slug) : (!empty($invitation->slug) ? route('rsvp.submit', $invitation->slug) : ''));
    $wishEndpoint = !empty($wishSubmitUrl) ? $wishSubmitUrl : ($isPreview ? route('templates.preview.wish', $slug) : (!empty($invitation->slug) ? route('invitation.wish.store', $invitation->slug) : ''));
    $signatureEndpoint = $invitationId ? route('invitation.signature.save', $invitationId) : '';

    $wishesList = isset($wishes) && count($wishes) > 0 ? $wishes : collect([
        (object) ['name' => 'Tú & Nhi', 'message' => 'Chúc hai bạn song hỷ lâm môn, trăm năm hạnh phúc viên mãn!'],
        (object) ['name' => 'Lan Vũ', 'message' => 'Chúc mừng ngày trọng đại! Hẹn gặp hai bạn thật rạng rỡ tại buổi tiệc.'],
        (object) ['name' => 'Minh Anh', 'message' => 'Mãi nắm tay nhau thật chặt qua mọi chặng đường yêu thương nhé!'],
    ]);

    $invBrandName = \App\Models\PlatformSetting::getBrandName();
    $tplDisplayName = $template->name ?? 'Bảy Sắc Màu Một Lời Hẹn';
    $pageTitle = $isPreview
        ? 'Xem thử: "' . $tplDisplayName . '" | ' . $invBrandName
        : 'Thiệp cưới: "' . $coupleNames . '" | ' . $invBrandName;
@endphp

@section('title', $pageTitle)

@push('styles')
    <link rel="stylesheet" href="{{ url('/mau-thiep/' . $slug . '/styles.css?v=1') }}">
@endpush

@section('content')
<div
    class="mayhen_invitation_root{{ $isEmbed ? ' is-embed' : '' }}{{ $autoOpened ? ' is-opened' : '' }}"
    id="mayhenInvitationRoot"
    data-is-embed="{{ $isEmbed ? '1' : '0' }}"
    data-auto-opened="{{ $autoOpened ? '1' : '0' }}"
    data-is-preview="{{ $isPreview ? '1' : '0' }}"
    data-wedding-date="{{ $weddingDateIso }}"
    data-wedding-time="{{ $weddingTime }}"
    data-rsvp-endpoint="{{ $rsvpEndpoint }}"
    data-wish-endpoint="{{ $wishEndpoint }}"
    data-signature-endpoint="{{ $signatureEndpoint }}"
    data-csrf-token="{{ csrf_token() }}"
    data-asset-base="{{ $assetBase }}"
>
    {{-- Background Audio --}}
    <audio class="mayhen_invitation_audio" data-mayhen-audio data-sync-target="music_url" preload="none" loop>
        <source src="{{ $musicUrl }}" type="audio/mpeg">
    </audio>

    {{-- Desktop Blurred Backdrop --}}
    <div class="mayhen_invitation_backdrop" aria-hidden="true">
        <img class="mayhen_invitation_backdrop_img" src="{{ $heroPhoto }}" alt="" data-sync-target="hero_photo">
    </div>

    {{-- Desktop Left Editorial Caption Rail --}}
    <aside class="mayhen_invitation_desktop_rail" aria-hidden="true">
        <span class="mayhen_invitation_rail_label">Thiệp mời cưới</span>
        <p class="mayhen_invitation_rail_names">
            <span data-sync-target="groom_name">{{ $groomName }}</span> &amp; <span data-sync-target="bride_name">{{ $brideName }}</span>
        </p>
        <p class="mayhen_invitation_rail_date" data-sync-target="wedding_date">{{ $weddingDateDot }}</p>
        <span class="mayhen_invitation_rail_hint">Cuộn để xem thiệp ↓</span>
    </aside>

    {{-- Floating Song Hỷ Particles --}}
    <div class="mayhen_invitation_particles" aria-hidden="true">
        <span class="mayhen_invitation_particle mayhen_invitation_particle--1">囍</span>
        <span class="mayhen_invitation_particle mayhen_invitation_particle--2">囍</span>
        <span class="mayhen_invitation_particle mayhen_invitation_particle--3">囍</span>
        <span class="mayhen_invitation_particle mayhen_invitation_particle--4">囍</span>
    </div>

    {{-- SECTION 1: OPENING VELVET SONG HỶ ENVELOPE GATE --}}
    <section class="mayhen_invitation_gate mayhen_invitation_velvet{{ $autoOpened ? ' is-opened' : '' }}" id="mayhenOpeningGate" data-mayhen-gate aria-label="Phong bì nhung mở thiệp hỷ">
        <img class="mayhen_invitation_lantern mayhen_invitation_lantern--left" src="{{ $assetBase }}/images/hoa-giay.webp" alt="" aria-hidden="true">
        <img class="mayhen_invitation_lantern mayhen_invitation_lantern--right" src="{{ $assetBase }}/images/hoa-giay.webp" alt="" aria-hidden="true">

        <p class="mayhen_invitation_gate_hy" aria-hidden="true">囍</p>
        <p class="mayhen_invitation_gate_kicker" data-sync-target="hero_subtitle">{{ $heroSubtitle }}</p>

        <div class="mayhen_invitation_gate_guest_row">
            <img class="mayhen_invitation_cloud" src="{{ $assetBase }}/images/may-vang.webp" alt="" aria-hidden="true">
            <h1 class="mayhen_invitation_gate_guest">Kính gửi {{ $guestDisplayName }}</h1>
            <img class="mayhen_invitation_cloud mayhen_invitation_cloud--right" src="{{ $assetBase }}/images/may-vang.webp" alt="" aria-hidden="true">
        </div>

        <button
            type="button"
            class="mayhen_invitation_env_btn"
            id="mayhenOpenEnvelopeBtn"
            aria-label="Mở thiệp hỷ"
        >
            <img
                class="mayhen_invitation_env_img"
                id="mayhenEnvelopeImg"
                src="{{ $assetBase }}/images/phong-bi-dong.webp"
                data-open-src="{{ $assetBase }}/images/phong-bi-mo.webp"
                alt="Phong bì nhung đỏ hoa hồng"
            >
            <span class="mayhen_invitation_env_pulse" aria-hidden="true"></span>
        </button>

        <p class="mayhen_invitation_gate_hint">Mở thiệp hỷ</p>
    </section>

    {{-- MAIN INVITATION SHELL --}}
    <div class="mayhen_invitation_shell">
        <main class="mayhen_invitation_main" id="mayhenInvitationMain">

            {{-- SECTION 2: HERO COVER (CRIMSON VELVET) --}}
            <section class="mayhen_invitation_hero mayhen_invitation_velvet mayhen_invitation_reveal" data-mayhen-section="hero">
                <img class="mayhen_invitation_hero_lantern_l" src="{{ $assetBase }}/images/hoa-giay.webp" alt="" aria-hidden="true">
                <img class="mayhen_invitation_hero_lantern_r" src="{{ $assetBase }}/images/hoa-giay.webp" alt="" aria-hidden="true">

                <p class="mayhen_invitation_hero_hy" aria-hidden="true">囍</p>
                <p class="mayhen_invitation_hero_kicker" data-sync-target="hero_subtitle">{{ $heroSubtitle }}</p>

                <div class="mayhen_invitation_hero_frame">
                    <img
                        class="mayhen_invitation_hero_photo"
                        src="{{ $heroPhoto }}"
                        alt="Ảnh cưới {{ $coupleNames }}"
                        data-sync-target="hero_photo"
                        loading="eager"
                    >
                </div>

                <h2 class="mayhen_invitation_hero_names">
                    <span data-sync-target="groom_name">{{ $groomName }}</span>
                    <span class="mayhen_invitation_hero_amp">&amp;</span>
                    <span data-sync-target="bride_name">{{ $brideName }}</span>
                </h2>
                <p class="mayhen_invitation_hero_date" data-sync-target="wedding_date">{{ $weddingDateDot }}</p>
                <p class="mayhen_invitation_hero_lunar" data-sync-target="lunar_date">{{ $lunarDate }}</p>
            </section>

            {{-- SECTION 3: PARENTS & 4-BLADE FANNED LOTUS COLLAGE (WARM IVORY) --}}
            <section class="mayhen_invitation_parents_section mayhen_invitation_reveal" data-mayhen-section="parents">
                <span class="mayhen_invitation_hy_watermark" aria-hidden="true">囍</span>
                <img class="mayhen_invitation_plum_branch" src="{{ $assetBase }}/images/hoa-mai.webp" alt="" aria-hidden="true">

                <div class="mayhen_invitation_parents_layout">
                    <div>
                        <span class="mayhen_invitation_family_stamp">Nhà<br>Trai</span>
                        <p class="mayhen_invitation_parent_name" data-sync-target="groom_father">{{ $groomFather }}</p>
                        <p class="mayhen_invitation_parent_name" data-sync-target="groom_mother">{{ $groomMother }}</p>
                        <p class="mayhen_invitation_parent_addr" data-sync-target="groom_address">{{ $groomAddress }}</p>
                    </div>

                    <span class="mayhen_invitation_vertical_notice">Trân trọng báo tin</span>

                    <div>
                        <span class="mayhen_invitation_family_stamp">Nhà<br>Gái</span>
                        <p class="mayhen_invitation_parent_name" data-sync-target="bride_father">{{ $brideFather }}</p>
                        <p class="mayhen_invitation_parent_name" data-sync-target="bride_mother">{{ $brideMother }}</p>
                        <p class="mayhen_invitation_parent_addr" data-sync-target="bride_address">{{ $brideAddress }}</p>
                    </div>
                </div>

                <p class="mayhen_invitation_announce_sub">lễ thành hôn của con chúng tôi</p>

                <div class="mayhen_invitation_fan_collage">
                    <div class="mayhen_invitation_fan_blade mayhen_invitation_fan_blade--1">
                        <img src="{{ $groomPortrait }}" alt="Chú rể {{ $groomName }}" data-sync-target="groom_portrait" loading="lazy">
                    </div>
                    <div class="mayhen_invitation_fan_blade mayhen_invitation_fan_blade--2">
                        <img src="{{ $albumPhotos[1] }}" alt="Ảnh đôi 1" loading="lazy">
                    </div>
                    <div class="mayhen_invitation_fan_blade mayhen_invitation_fan_blade--3">
                        <img src="{{ $albumPhotos[3] }}" alt="Ảnh đôi 2" loading="lazy">
                    </div>
                    <div class="mayhen_invitation_fan_blade mayhen_invitation_fan_blade--4">
                        <img src="{{ $bridePortrait }}" alt="Cô dâu {{ $brideName }}" data-sync-target="bride_portrait" loading="lazy">
                    </div>
                </div>

                <div class="mayhen_invitation_couple_row">
                    <div>
                        <p class="mayhen_invitation_couple_role" data-sync-target="groom_title">{{ $groomTitle }}</p>
                        <p class="mayhen_invitation_couple_script" data-sync-target="groom_name">{{ $groomName }}</p>
                    </div>
                    <span class="mayhen_invitation_couple_hy" aria-hidden="true">囍</span>
                    <div>
                        <p class="mayhen_invitation_couple_role" data-sync-target="bride_title">{{ $brideTitle }}</p>
                        <p class="mayhen_invitation_couple_script" data-sync-target="bride_name">{{ $brideName }}</p>
                    </div>
                </div>

                <img class="mayhen_invitation_rose_petals" src="{{ $assetBase }}/images/canh-hoa.webp" alt="" aria-hidden="true">
            </section>

            {{-- SECTION 4: LOVE STORY & BIO (BLUSH SILK) --}}
            <section class="mayhen_invitation_story_section mayhen_invitation_reveal" data-mayhen-section="story">
                <h2 class="mayhen_invitation_sec_heading">Lời Hẹn Trăm Năm</h2>
                <blockquote class="mayhen_invitation_quote" data-sync-target="love_quote">
                    “{{ $loveQuote }}”
                </blockquote>

                <div class="mayhen_invitation_story_banner">
                    <img src="{{ $saveDatePhoto }}" alt="Kỷ niệm {{ $coupleNames }}" data-sync-target="save_date_photo" loading="lazy">
                </div>

                <div class="mayhen_invitation_bio_grid">
                    <article class="mayhen_invitation_bio_card">
                        <h3 class="mayhen_invitation_bio_name" data-sync-target="groom_name">{{ $groomName }}</h3>
                        <p class="mayhen_invitation_bio_text" data-sync-target="groom_bio">{{ $groomBio }}</p>
                    </article>
                    <article class="mayhen_invitation_bio_card">
                        <h3 class="mayhen_invitation_bio_name" data-sync-target="bride_name">{{ $brideName }}</h3>
                        <p class="mayhen_invitation_bio_text" data-sync-target="bride_bio">{{ $brideBio }}</p>
                    </article>
                </div>
            </section>

            {{-- SECTION 5, 6, 7: CEREMONY DATE, EVENTS, TIMELINE & COUNTDOWN (CRIMSON VELVET) --}}
            <section class="mayhen_invitation_ceremony_section mayhen_invitation_velvet mayhen_invitation_reveal" data-mayhen-section="events">
                <div class="mayhen_invitation_ceremony_clouds" aria-hidden="true">
                    <img class="mayhen_invitation_cloud" src="{{ $assetBase }}/images/may-vang.webp" alt="">
                    <img class="mayhen_invitation_cloud mayhen_invitation_cloud--right" src="{{ $assetBase }}/images/may-vang.webp" alt="">
                </div>

                <h2 class="mayhen_invitation_sec_heading mayhen_invitation_sec_heading--gold">Hôn lễ được tổ chức</h2>

                <div class="mayhen_invitation_date_triptych">
                    <div class="mayhen_invitation_date_rail" id="mayhenCeremonyWeekday">{{ $weddingWeekday }}</div>
                    <div class="mayhen_invitation_date_center">
                        <p class="mayhen_invitation_date_bigday" id="mayhenCeremonyDay">{{ $weddingDay }}</p>
                        <p class="mayhen_invitation_date_month" id="mayhenCeremonyMonth">Tháng {{ $weddingMonth }}</p>
                        <p class="mayhen_invitation_date_year" id="mayhenCeremonyYear">{{ $weddingYear }}</p>
                    </div>
                    <div class="mayhen_invitation_date_rail">Vào lúc <span data-sync-target="wedding_time">{{ $weddingTimeH }}</span></div>
                </div>

                <p class="mayhen_invitation_hero_lunar" data-sync-target="lunar_date">{{ $lunarDate }}</p>

                <div class="mayhen_invitation_venue_block">
                    <p class="mayhen_invitation_venue_kicker">Tại tư gia / nhà hàng</p>
                    <p class="mayhen_invitation_venue_name" data-sync-target="venue_name">{{ $venueName }}</p>
                    <p class="mayhen_invitation_venue_addr" data-sync-target="venue_address">{{ $venueAddress }}</p>
                    <a
                        class="mayhen_invitation_gold_btn"
                        id="mayhenReceptionMapLink"
                        href="{{ $receptionMapUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        data-sync-target="reception_map_url"
                    >
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                            <circle cx="12" cy="10" r="3"/>
                        </svg>
                        Chỉ đường
                    </a>
                </div>

                <p class="mayhen_invitation_rituals_title">Các nghi lễ</p>

                <div class="mayhen_invitation_ritual_row">
                    <div>
                        <p class="mayhen_invitation_ritual_date" id="mayhenRitualDate1">{{ $weddingDayMonth }}</p>
                        <p class="mayhen_invitation_ritual_time"><span data-sync-target="vuquy_time">{{ $vuquyTime }}</span> · <span id="mayhenRitualWeekday1">{{ $weddingWeekday }}</span></p>
                    </div>
                    <div>
                        <p class="mayhen_invitation_ritual_name">Lễ vu quy</p>
                        <p class="mayhen_invitation_ritual_place" data-sync-target="vuquy_venue">{{ $vuquyVenue }}</p>
                    </div>
                    <a class="mayhen_invitation_ritual_pin" href="{{ $ceremonyMapUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Bản đồ Lễ Vu Quy">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    </a>
                </div>

                <div class="mayhen_invitation_ritual_row">
                    <div>
                        <p class="mayhen_invitation_ritual_date" id="mayhenRitualDate2">{{ $weddingDayMonth }}</p>
                        <p class="mayhen_invitation_ritual_time"><span data-sync-target="ceremony_time">{{ $ceremonyTime }}</span> · <span id="mayhenRitualWeekday2">{{ $weddingWeekday }}</span></p>
                    </div>
                    <div>
                        <p class="mayhen_invitation_ritual_name" data-sync-target="ceremony_title">{{ $ceremonyTitle }}</p>
                        <p class="mayhen_invitation_ritual_place" data-sync-target="ceremony_venue">{{ $ceremonyVenue }}</p>
                    </div>
                    <a class="mayhen_invitation_ritual_pin" id="mayhenCeremonyMapLink" href="{{ $ceremonyMapUrl }}" target="_blank" rel="noopener noreferrer" data-sync-target="ceremony_map_url" aria-label="Bản đồ Lễ Thành Hôn">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    </a>
                </div>

                {{-- TIMELINE --}}
                <div class="mayhen_invitation_timeline_wrap" data-mayhen-section="timeline">
                    @foreach ($timelineItems as $item)
                        <div class="mayhen_invitation_timeline_row">
                            <span class="mayhen_invitation_timeline_time" data-sync-target="timeline_{{ $item['idx'] }}_time">{{ $item['time'] }}</span>
                            <div>
                                <p class="mayhen_invitation_timeline_title" data-sync-target="timeline_{{ $item['idx'] }}_title">{{ $item['title'] }}</p>
                                <p class="mayhen_invitation_timeline_desc" data-sync-target="timeline_{{ $item['idx'] }}_desc">{{ $item['desc'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- COUNTDOWN --}}
                <p class="mayhen_invitation_rituals_title" data-sync-target="countdown_title">{{ $countdownTitle }}</p>
                <div class="mayhen_invitation_countdown_grid" id="mayhenCountdown" aria-live="polite">
                    <div class="mayhen_invitation_countdown_box">
                        <span class="mayhen_invitation_countdown_num" id="mayhenCdDays">00</span>
                        <span class="mayhen_invitation_countdown_unit">Ngày</span>
                    </div>
                    <div class="mayhen_invitation_countdown_box">
                        <span class="mayhen_invitation_countdown_num" id="mayhenCdHours">00</span>
                        <span class="mayhen_invitation_countdown_unit">Giờ</span>
                    </div>
                    <div class="mayhen_invitation_countdown_box">
                        <span class="mayhen_invitation_countdown_num" id="mayhenCdMinutes">00</span>
                        <span class="mayhen_invitation_countdown_unit">Phút</span>
                    </div>
                    <div class="mayhen_invitation_countdown_box">
                        <span class="mayhen_invitation_countdown_num" id="mayhenCdSeconds">00</span>
                        <span class="mayhen_invitation_countdown_unit">Giây</span>
                    </div>
                </div>
            </section>

            {{-- SECTION 8 & 9: SONG HỶ CALENDAR, DRESSCODE & GOLD-FRAMED EDITORIAL ALBUM (BLUSH SILK) --}}
            <section class="mayhen_invitation_calendar_album_section mayhen_invitation_reveal" data-mayhen-section="countdown_calendar">
                <p class="mayhen_invitation_cal_title">
                    <span id="mayhenCalendarMonth">Tháng {{ $weddingMonth }}</span> · <span id="mayhenCalendarYear">{{ $weddingYear }}</span>
                </p>

                <div class="mayhen_invitation_calendar_card">
                    <div class="mayhen_invitation_cal_weekdays" aria-hidden="true">
                        <span>T2</span><span>T3</span><span>T4</span><span>T5</span><span>T6</span><span>T7</span><span>CN</span>
                    </div>
                    <div class="mayhen_invitation_cal_days" id="mayhenCalendarGrid"></div>
                </div>
                <p class="mayhen_invitation_cal_note" data-sync-target="calendar_note">{{ $calendarNote }}</p>

                {{-- DRESSCODE --}}
                @if (!$isCuratedSeven)
                    <div class="mayhen_invitation_dresscode_box" data-mayhen-section="dresscode">
                        <h2 class="mayhen_invitation_sec_heading">Dress Code</h2>
                        <p class="mayhen_invitation_cal_note" data-sync-target="dresscode_subtitle">{{ $dresscodeSubtitle }}</p>
                        <div class="mayhen_invitation_dresscode_swatches" id="mayhenDresscodeSwatches" data-sync-target="dresscode_colors">
                            @foreach ($dresscodeColors as $swatch)
                                @php
                                    $hex = is_array($swatch) ? ($swatch['hex'] ?? '#8E1B26') : (string) $swatch;
                                    $swatchName = is_array($swatch) ? ($swatch['name'] ?? '') : '';
                                @endphp
                                <div class="mayhen_invitation_dresscode_item">
                                    <span class="mayhen_invitation_dresscode_dot" style="background-color: {{ e($hex) }};"></span>
                                    @if ($swatchName !== '')
                                        <span class="mayhen_invitation_dresscode_name">{{ $swatchName }}</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                        <p class="mayhen_invitation_bio_text" data-sync-target="dresscode_note">{{ $dresscodeNote }}</p>
                    </div>
                @endif

                {{-- ALBUM 10 PHOTOS --}}
                <div data-mayhen-section="album">
                    <h2 class="mayhen_invitation_sec_heading" data-sync-target="album_title">{{ $albumTitle }}</h2>

                    <div class="mayhen_invitation_album_editorial">
                        <button type="button" class="mayhen_invitation_album_card mayhen_invitation_album_card--tall" data-lightbox-trigger>
                            <img src="{{ $albumPhotos[1] }}" alt="Ảnh cưới 1" data-sync-target="album_photo_1" loading="lazy">
                        </button>
                        <button type="button" class="mayhen_invitation_album_card mayhen_invitation_album_card--stack" data-lightbox-trigger>
                            <img src="{{ $albumPhotos[2] }}" alt="Ảnh cưới 2" data-sync-target="album_photo_2" loading="lazy">
                        </button>
                        <button type="button" class="mayhen_invitation_album_card mayhen_invitation_album_card--stack" data-lightbox-trigger>
                            <img src="{{ $albumPhotos[3] }}" alt="Ảnh cưới 3" data-sync-target="album_photo_3" loading="lazy">
                        </button>
                        <button type="button" class="mayhen_invitation_album_card mayhen_invitation_album_card--wide" data-lightbox-trigger>
                            <img src="{{ $albumPhotos[4] }}" alt="Ảnh cưới 4" data-sync-target="album_photo_4" loading="lazy">
                        </button>
                    </div>

                    <div class="mayhen_invitation_album_strip">
                        @for ($i = 5; $i <= 10; $i++)
                            <button type="button" class="mayhen_invitation_album_card" data-lightbox-trigger>
                                <img src="{{ $albumPhotos[$i] }}" alt="Ảnh cưới {{ $i }}" data-sync-target="album_photo_{{ $i }}" loading="lazy">
                            </button>
                        @endfor
                    </div>
                </div>
            </section>

            {{-- SECTION 10: RSVP, SIGNATURE BOOK, GUESTBOOK WISHES & RED LÌ XÌ (WARM IVORY) --}}
            <section class="mayhen_invitation_interactive_section mayhen_invitation_reveal" id="mayhenRsvpSection" data-mayhen-section="ending">
                <img class="mayhen_invitation_rsvp_lantern" src="{{ $assetBase }}/images/hoa-giay.webp" alt="" aria-hidden="true">

                {{-- RSVP Card (Zero Couple Photos) --}}
                <div class="mayhen_invitation_gold_panel">
                    <p class="mayhen_invitation_panel_hy" aria-hidden="true">囍</p>
                    <h2 class="mayhen_invitation_panel_title">Xác nhận tham dự</h2>

                    <form class="mayhen_invitation_form" id="mayhenRsvpForm" novalidate>
                        <div>
                            <label class="mayhen_invitation_label" for="mayhenRsvpName">Tên của bạn</label>
                            <input
                                class="mayhen_invitation_input"
                                id="mayhenRsvpName"
                                name="guest_name"
                                type="text"
                                value="{{ $guestDisplayName !== 'Quý Khách' ? $guestDisplayName : '' }}"
                                placeholder="Nhập họ và tên..."
                                required
                            >
                        </div>

                        <div>
                            <span class="mayhen_invitation_label">Bạn sẽ tham dự chứ?</span>
                            <div class="mayhen_invitation_toggle_row" role="radiogroup">
                                <label class="mayhen_invitation_toggle_btn is-selected">
                                    <input type="radio" name="attending_status" value="attending" checked>
                                    <span>Sẽ đến</span>
                                </label>
                                <label class="mayhen_invitation_toggle_btn">
                                    <input type="radio" name="attending_status" value="not_attending">
                                    <span>Rất tiếc</span>
                                </label>
                            </div>
                        </div>

                        <div class="mayhen_invitation_toggle_row">
                            <div>
                                <label class="mayhen_invitation_label" for="mayhenRsvpAdults">Người lớn</label>
                                <input class="mayhen_invitation_input" id="mayhenRsvpAdults" name="adults_count" type="number" min="1" max="10" value="1">
                            </div>
                            <div>
                                <label class="mayhen_invitation_label" for="mayhenRsvpChildren">Trẻ em</label>
                                <input class="mayhen_invitation_input" id="mayhenRsvpChildren" name="children_count" type="number" min="0" max="10" value="0">
                            </div>
                        </div>

                        <div>
                            <label class="mayhen_invitation_label" for="mayhenRsvpWishes">Lời nhắn gửi gia đình</label>
                            <textarea
                                class="mayhen_invitation_textarea"
                                id="mayhenRsvpWishes"
                                name="wishes"
                                placeholder="Ghi chú ăn chay hoặc lời chúc nhỏ..."
                            ></textarea>
                        </div>

                        <button type="submit" class="mayhen_invitation_red_btn" id="mayhenRsvpSubmitBtn">Gửi xác nhận</button>
                        <p class="mayhen_invitation_status" id="mayhenRsvpStatus" role="status" aria-live="polite"></p>
                    </form>
                </div>

                {{-- Signature Canvas Card (Zero Couple Photos) --}}
                <div class="mayhen_invitation_gold_panel">
                    <p class="mayhen_invitation_panel_hy" aria-hidden="true">囍</p>
                    <h2 class="mayhen_invitation_panel_title">Sổ ký tên kỷ niệm</h2>

                    <div class="mayhen_invitation_form">
                        <div>
                            <label class="mayhen_invitation_label" for="mayhenSignatureName">Tên người ký</label>
                            <input
                                class="mayhen_invitation_input"
                                id="mayhenSignatureName"
                                type="text"
                                value="{{ $guestDisplayName !== 'Quý Khách' ? $guestDisplayName : '' }}"
                                placeholder="Nhập tên của bạn..."
                            >
                        </div>

                        <div class="mayhen_invitation_sig_box">
                            <canvas class="mayhen_invitation_sig_canvas" id="mayhenSignatureCanvas" aria-label="Khung ký tên tay"></canvas>
                        </div>

                        <div class="mayhen_invitation_sig_actions">
                            <button type="button" class="mayhen_invitation_outline_btn" id="mayhenSigClearBtn">Xóa nét</button>
                            <button type="button" class="mayhen_invitation_outline_btn" id="mayhenSigPreviewBtn">Xem trước</button>
                            <button type="button" class="mayhen_invitation_red_btn" id="mayhenSigSaveBtn">Lưu chữ ký</button>
                        </div>

                        <div class="mayhen_invitation_sig_preview" id="mayhenSigPreviewWrap">
                            <img id="mayhenSigPreviewImg" src="{{ $assetBase }}/images/may-vang.webp" alt="Xem trước chữ ký">
                        </div>
                        <p class="mayhen_invitation_status" id="mayhenSigStatus" role="status" aria-live="polite"></p>
                    </div>
                </div>

                {{-- Guestbook Wishes --}}
                <div class="mayhen_invitation_gold_panel">
                    <p class="mayhen_invitation_panel_hy" aria-hidden="true">囍</p>
                    <h2 class="mayhen_invitation_panel_title">Sổ lưu bút chúc phúc</h2>

                    <div class="mayhen_invitation_wishes_list" id="mayhenWishesList">
                        @foreach ($wishesList as $wish)
                            <article class="mayhen_invitation_wish_card">
                                <p class="mayhen_invitation_wish_msg">{{ $wish->message ?? '' }}</p>
                                <p class="mayhen_invitation_wish_author">{{ $wish->name ?? 'Khách mời' }}</p>
                            </article>
                        @endforeach
                    </div>

                    <form class="mayhen_invitation_form" id="mayhenWishForm" novalidate>
                        <div>
                            <label class="mayhen_invitation_label" for="mayhenWishName">Tên của bạn</label>
                            <input
                                class="mayhen_invitation_input"
                                id="mayhenWishName"
                                name="name"
                                type="text"
                                value="{{ $guestDisplayName !== 'Quý Khách' ? $guestDisplayName : '' }}"
                                placeholder="Nhập tên của bạn..."
                                required
                            >
                        </div>
                        <div>
                            <label class="mayhen_invitation_label" for="mayhenWishMessage">Lời chúc phúc</label>
                            <textarea
                                class="mayhen_invitation_textarea"
                                id="mayhenWishMessage"
                                name="message"
                                placeholder="Gửi đôi lời chúc hạnh phúc tới cô dâu chú rể..."
                                required
                            ></textarea>
                        </div>
                        <button type="submit" class="mayhen_invitation_red_btn" id="mayhenWishSubmitBtn">Gửi lời chúc</button>
                        <p class="mayhen_invitation_status" id="mayhenWishStatus" role="status" aria-live="polite"></p>
                    </form>
                </div>

                {{-- RED ENVELOPE LÌ XÌ MỪNG & VIETQR --}}
                @if (!$isCuratedSeven)
                    <div class="mayhen_invitation_lixi_wrap" data-mayhen-section="gift">
                        <button type="button" class="mayhen_invitation_lixi_btn" id="mayhenGiftToggleBtn" aria-expanded="{{ $isEmbed ? 'true' : 'false' }}">
                            <span class="mayhen_invitation_lixi_coin" aria-hidden="true">囍</span>
                            <span class="mayhen_invitation_lixi_label" data-sync-target="gift_title">{{ $giftTitle }}</span>
                        </button>

                        <div class="mayhen_invitation_gift_panel{{ $isEmbed ? ' is-open' : '' }}" id="mayhenGiftPanel">
                            <p class="mayhen_invitation_cal_note" data-sync-target="gift_note">{{ $giftNote }}</p>

                            <div class="mayhen_invitation_qr_grid">
                                <article class="mayhen_invitation_qr_card">
                                    <p class="mayhen_invitation_qr_side">Lì Xì Nhà Trai</p>
                                    <img class="mayhen_invitation_qr_img" src="{{ $groomQr }}" alt="QR Chú rể {{ $groomName }}" data-sync-target="groom_qr" loading="lazy">
                                    <p class="mayhen_invitation_qr_bank" data-sync-target="groom_bank_name">{{ $groomBankName }}</p>
                                    <p class="mayhen_invitation_qr_holder" data-sync-target="groom_bank_holder">{{ $groomBankHolder }}</p>
                                    <p class="mayhen_invitation_qr_number" id="mayhenGroomAcct" data-sync-target="groom_bank_account">{{ $groomBankAccount }}</p>
                                    <button type="button" class="mayhen_invitation_outline_btn" data-copy-target="mayhenGroomAcct">Sao chép STK</button>
                                </article>

                                <article class="mayhen_invitation_qr_card">
                                    <p class="mayhen_invitation_qr_side">Lì Xì Nhà Gái</p>
                                    <img class="mayhen_invitation_qr_img" src="{{ $brideQr }}" alt="QR Cô dâu {{ $brideName }}" data-sync-target="bride_qr" loading="lazy">
                                    <p class="mayhen_invitation_qr_bank" data-sync-target="bride_bank_name">{{ $brideBankName }}</p>
                                    <p class="mayhen_invitation_qr_holder" data-sync-target="bride_bank_holder">{{ $brideBankHolder }}</p>
                                    <p class="mayhen_invitation_qr_number" id="mayhenBrideAcct" data-sync-target="bride_bank_account">{{ $brideBankAccount }}</p>
                                    <button type="button" class="mayhen_invitation_outline_btn" data-copy-target="mayhenBrideAcct">Sao chép STK</button>
                                </article>
                            </div>
                        </div>
                    </div>
                @endif
            </section>

            {{-- CLOSING FULL-BLEED PORTRAIT FOOTER (CRIMSON VELVET) --}}
            @if (!$isCuratedSeven)
                <footer class="mayhen_invitation_ending mayhen_invitation_velvet mayhen_invitation_reveal">
                    <div class="mayhen_invitation_ending_frame">
                        <img
                            class="mayhen_invitation_ending_photo"
                            src="{{ $albumPhotos[7] }}"
                            alt="Đa tạ từ {{ $coupleNames }}"
                            data-sync-target="album_photo_7"
                            loading="lazy"
                        >
                        <div class="mayhen_invitation_ending_scrim" aria-hidden="true"></div>
                        <div class="mayhen_invitation_ending_content">
                            <p class="mayhen_invitation_ending_hy" aria-hidden="true">囍</p>
                            <h2 class="mayhen_invitation_ending_title" data-sync-target="thank_you_title">{{ $thankYouTitle }}</h2>
                            <p class="mayhen_invitation_ending_msg" data-sync-target="thank_you_message">{{ $thankYouMessage }}</p>
                            <p class="mayhen_invitation_ending_couple">
                                <span data-sync-target="groom_name">{{ $groomName }}</span> · <span data-sync-target="bride_name">{{ $brideName }}</span>
                            </p>
                            <p class="mayhen_invitation_ending_brand">♡ Mây Hẹn — Thiệp Cưới Điện Tử</p>
                        </div>
                    </div>
                </footer>
            @endif
        </main>
    </div>

    {{-- Floating Music & Back-To-Top Controls --}}
    <div class="mayhen_invitation_controls">
        <button type="button" class="mayhen_invitation_fab" id="mayhenMusicToggleBtn" aria-label="Bật hoặc tắt nhạc nền" aria-pressed="false">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M9 18V5l12-2v13"/>
                <circle cx="6" cy="18" r="3"/>
                <circle cx="18" cy="16" r="3"/>
            </svg>
        </button>
        <button type="button" class="mayhen_invitation_fab" id="mayhenScrollTopBtn" aria-label="Lên đầu trang">
            <span aria-hidden="true">囍</span>
        </button>
    </div>

    {{-- Album Lightbox Modal --}}
    <div class="mayhen_invitation_lightbox" id="mayhenLightbox" role="dialog" aria-modal="true" aria-label="Xem ảnh phóng to">
        <button type="button" class="mayhen_invitation_lightbox_close" id="mayhenLightboxClose" aria-label="Đóng">×</button>
        <img class="mayhen_invitation_lightbox_img" id="mayhenLightboxImg" src="{{ $albumPhotos[1] }}" alt="Ảnh cưới phóng to">
    </div>

    {{-- Toast Feedback --}}
    <div class="mayhen_invitation_toast" id="mayhenToast" role="status" aria-live="polite"></div>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ url('/mau-thiep/' . $slug . '/script.js?v=1') }}"></script>
@endpush
