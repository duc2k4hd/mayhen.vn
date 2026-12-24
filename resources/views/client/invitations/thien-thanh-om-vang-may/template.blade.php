@extends('client.layouts.invitation')

@php
    $isEmbed = request()->boolean('embed') || request()->get('mode') === 'editor';
    $isCuratedSeven = !empty($curatedSevenMode);
    $autoOpened = $isEmbed || ($isCuratedSeven && request()->boolean('crafting'));
    $slug = 'thien-thanh-om-vang-may';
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
    $monogram = mb_strtoupper(mb_substr($groomShort, 0, 1)) . '&' . mb_strtoupper(mb_substr($brideShort, 0, 1));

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
    $weddingDateSpaced = $weddingDay . ' · ' . $weddingMonth . ' · ' . $weddingYear;

    $lunarDate = trim((string) ($extraData['lunar_date'] ?? $extraData['wedding_lunar_date'] ?? '')) ?: '(' . \App\Support\VietnameseLunarLabel::fromSolarDate($weddingDateObj, 'Tức ') . ')';
    $heroSubtitle = $extraData['hero_subtitle'] ?? 'Thiệp Mời Cưới';
    $heroPhoto = $resolveAsset($extraData['hero_photo'] ?? '', 'images/hero-couple.webp');
    $musicUrl = $resolveAsset($extraData['music_url'] ?? '', 'wedding-song.mp3');

    $saveDatePhoto = $resolveAsset($extraData['save_date_photo'] ?? '', 'images/save-date.webp');
    $loveQuote = $extraData['love_quote'] ?? 'Giữa muôn vàn ngã rẽ của cuộc đời, điều dịu dàng nhất là được nắm tay nhau viết tiếp những tháng ngày bình yên phía trước.';
    $groomBio = $extraData['groom_bio'] ?? 'Điềm đạm, chân thành và luôn là bờ vai ấm áp mang lại cảm giác an yên trong từng khoảnh khắc nhỏ bé.';
    $brideBio = $extraData['bride_bio'] ?? 'Dịu dàng, tinh tế và luôn thắp sáng mỗi ngày bằng nụ cười rạng rỡ cùng trái tim ấm áp yêu thương.';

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
    $welcomeTime = $extraData['welcome_time'] ?? '17:30';
    $countdownTitle = $extraData['countdown_title'] ?? 'Cùng đếm ngược';
    $calendarNote = $extraData['calendar_note'] ?? 'Ngày chung đôi ngập tràn yêu thương';

    $ceremonyTitle = $extraData['ceremony_title'] ?? 'Lễ Thành Hôn';
    $ceremonyTime = $extraData['ceremony_time'] ?? '10:00';
    $ceremonyVenue = $extraData['ceremony_venue'] ?? 'Tư Gia Nhà Trai';
    $ceremonyAddress = $extraData['ceremony_address'] ?? 'Số 18 Hoàng Diệu, Ba Đình, Hà Nội';
    $ceremonyMapUrl = trim((string) ($extraData['ceremony_map_url'] ?? '')) ?: 'https://maps.google.com/?q=' . urlencode($ceremonyVenue . ', ' . $ceremonyAddress);

    $venueName = $extraData['venue_name'] ?? ($wedding->venue_name ?? 'Trung Tâm Tiệc Cưới Mộc Thư Garden');
    $venueAddress = $extraData['venue_address'] ?? ($wedding->venue_address ?? 'Số 68 Láng Hạ, Đống Đa, Hà Nội');
    $receptionTime = $extraData['reception_time'] ?? $weddingTime;
    $receptionMapUrl = trim((string) ($extraData['reception_map_url'] ?? '')) ?: 'https://maps.google.com/?q=' . urlencode($venueName . ', ' . $venueAddress);

    $timelineItems = [
        [
            'idx' => 1,
            'time' => $extraData['timeline_1_time'] ?? '17:00',
            'title' => $extraData['timeline_1_title'] ?? 'Đón khách',
            'desc' => $extraData['timeline_1_desc'] ?? 'Gia đình hai bên đón tiếp, chụp ảnh lưu niệm',
        ],
        [
            'idx' => 2,
            'time' => $extraData['timeline_2_time'] ?? '18:00',
            'title' => $extraData['timeline_2_title'] ?? 'Khai tiệc',
            'desc' => $extraData['timeline_2_desc'] ?? 'Lễ ra mắt của cô dâu chú rể và hai bên gia đình',
        ],
        [
            'idx' => 3,
            'time' => $extraData['timeline_3_time'] ?? '18:30',
            'title' => $extraData['timeline_3_title'] ?? 'Cắt bánh, rót rượu',
            'desc' => $extraData['timeline_3_desc'] ?? 'Nâng ly chúc mừng hạnh phúc trăm năm',
        ],
        [
            'idx' => 4,
            'time' => $extraData['timeline_4_time'] ?? '19:00',
            'title' => $extraData['timeline_4_title'] ?? 'Giao lưu',
            'desc' => $extraData['timeline_4_desc'] ?? 'Văn nghệ và chụp ảnh kỷ niệm cùng quý khách',
        ],
    ];

    $dresscodeSubtitle = $extraData['dresscode_subtitle'] ?? 'Trang phục dự tiệc';
    $dresscodeNote = $extraData['dresscode_note'] ?? 'Rất mong quý khách diện tông trầm ấm để ngày vui thêm trọn vẹn.';
    $dresscodeColors = $extraData['dresscode_colors'] ?? [
        ['name' => 'Xanh rêu', 'hex' => '#163324'],
        ['name' => 'Vàng bơ', 'hex' => '#D4AF73'],
        ['name' => 'Xanh lá', 'hex' => '#3B5E3E'],
        ['name' => 'Kem', 'hex' => '#EFE8C8'],
    ];
    if (is_string($dresscodeColors)) {
        $dresscodeColors = json_decode($dresscodeColors, true) ?: [];
    }

    $albumTitle = $extraData['album_title'] ?? 'Album ảnh';
    $albumPhotos = [];
    for ($i = 1; $i <= 10; $i++) {
        $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
        $albumPhotos[$i] = $resolveAsset($extraData['album_photo_' . $i] ?? '', 'images/gallery-' . $num . '.webp');
    }

    $giftTitle = $extraData['gift_title'] ?? 'Hộp quà mừng';
    $giftNote = $extraData['gift_note'] ?? 'Sự hiện diện của bạn là món quà quý giá nhất. Nếu không thể chung vui trực tiếp, bạn có thể gửi lời chúc qua hộp mừng cưới dưới đây.';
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

    $rsvpDeadline = $extraData['rsvp_deadline'] ?? '01.12.2026';
    $thankYouTitle = $extraData['thank_you_title'] ?? 'Cảm ơn';
    $thankYouMessage = $extraData['thank_you_message'] ?? 'Sự hiện diện của bạn là niềm vinh hạnh của gia đình chúng tôi.';

    // Bắt đầu đúng giờ cưới hiển thị (giờ Việt Nam), kéo dài 5 tiếng
    $calTime = preg_match('/^\d{1,2}:\d{2}$/', (string) $weddingTime) ? $weddingTime : '18:00';
    $calStartAt = \Carbon\Carbon::parse($weddingDateObj->format('Y-m-d') . ' ' . $calTime, 'Asia/Ho_Chi_Minh')->utc();
    $calStart = $calStartAt->format('Ymd\THis\Z');
    $calEnd = $calStartAt->copy()->addHours(5)->format('Ymd\THis\Z');
    $googleCalendarUrl = 'https://calendar.google.com/calendar/render?action=TEMPLATE'
        . '&text=' . urlencode('Tiệc Cưới ' . $groomName . ' & ' . $brideName)
        . '&dates=' . $calStart . '/' . $calEnd
        . '&location=' . urlencode($venueName . ' - ' . $venueAddress);

    $invitationId = $invitation->id ?? 0;
    $isPreview = !$invitationId;
    $rsvpEndpoint = !empty($rsvpSubmitUrl) ? $rsvpSubmitUrl : ($isPreview ? route('templates.preview.rsvp', $slug) : (!empty($invitation->slug) ? route('rsvp.submit', $invitation->slug) : ''));
    $wishEndpoint = !empty($wishSubmitUrl) ? $wishSubmitUrl : ($isPreview ? route('templates.preview.wish', $slug) : (!empty($invitation->slug) ? route('invitation.wish.store', $invitation->slug) : ''));
    $signatureEndpoint = $invitationId ? route('invitation.signature.save', $invitationId) : '';

    $wishesList = isset($wishes) && count($wishes) > 0 ? $wishes : collect([
        (object) ['name' => 'Tú & Nhi', 'message' => 'Chúc hai bạn trăm năm hạnh phúc, luôn nắm tay nhau thật chặt trên chặng đường mới!'],
        (object) ['name' => 'Lan Vũ', 'message' => 'Mừng cho hai bạn quá! Hẹn gặp hai bạn trong ngày trọng đại thật rạng rỡ nhé.'],
        (object) ['name' => 'Minh Anh', 'message' => 'Chúc hành trình chung của hai bạn luôn đầy ắp tiếng cười, bình yên và yêu thương.'],
    ]);

    $invBrandName = \App\Models\PlatformSetting::getBrandName();
    $tplDisplayName = $template->name ?? 'Thiên Thanh Ôm Vầng Mây';
    $coupleNames = $groomName . ' & ' . $brideName;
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
        <span class="mayhen_invitation_rail_label" data-sync-target="hero_subtitle">{{ $heroSubtitle }}</span>
        <p class="mayhen_invitation_rail_names">
            <span data-sync-target="groom_name">{{ $groomName }}</span>
            <span class="mayhen_invitation_rail_amp">&amp;</span>
            <span data-sync-target="bride_name">{{ $brideName }}</span>
        </p>
        <p class="mayhen_invitation_rail_date" data-sync-target="wedding_date">{{ $weddingDateDot }}</p>
        <span class="mayhen_invitation_rail_hint">Cuộn để xem thiệp ↓</span>
    </aside>

    {{-- Floating Paper Petals --}}
    <div class="mayhen_invitation_petals" aria-hidden="true">
        <span class="mayhen_invitation_petal mayhen_invitation_petal--1"></span>
        <span class="mayhen_invitation_petal mayhen_invitation_petal--2"></span>
        <span class="mayhen_invitation_petal mayhen_invitation_petal--3"></span>
        <span class="mayhen_invitation_petal mayhen_invitation_petal--4"></span>
        <span class="mayhen_invitation_petal mayhen_invitation_petal--5"></span>
    </div>

    {{-- SECTION 1: OPENING ENVELOPE GATE WITH WAX SEAL --}}
    <section class="mayhen_invitation_gate{{ $autoOpened ? ' is-opened' : '' }}" id="mayhenOpeningGate" data-mayhen-gate aria-label="Phong thư mời cưới">
        <div class="mayhen_invitation_gate_card">
            <img class="mayhen_invitation_gate_lavender" src="{{ $assetBase }}/images/oai-huong.webp" alt="" aria-hidden="true">
            <img class="mayhen_invitation_gate_leaf" src="{{ $assetBase }}/images/canh-la.webp" alt="" aria-hidden="true">

            <div class="mayhen_invitation_gate_emblem" aria-hidden="true">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                </svg>
            </div>

            <h1 class="mayhen_invitation_gate_names">
                <span data-sync-target="groom_name">{{ $groomName }}</span>
                <span class="mayhen_invitation_gate_amp">&amp;</span>
                <span data-sync-target="bride_name">{{ $brideName }}</span>
            </h1>

            <div class="mayhen_invitation_gate_divider" aria-hidden="true">
                <span class="mayhen_invitation_gate_diamond"></span>
            </div>

            <p class="mayhen_invitation_gate_date" data-sync-target="wedding_date">{{ $weddingDateSpaced }}</p>

            <p class="mayhen_invitation_gate_invite_label">Thân mời</p>
            <p class="mayhen_invitation_gate_guest">{{ $guestDisplayName }}</p>

            <button
                type="button"
                class="mayhen_invitation_wax_btn"
                id="mayhenOpenEnvelopeBtn"
                aria-label="Chạm dấu sáp để mở thư mời cưới"
            >
                <img class="mayhen_invitation_wax_img" src="{{ $assetBase }}/images/dau-sap.webp" alt="">
                <span class="mayhen_invitation_wax_initials" id="mayhenWaxInitials">{{ $monogram }}</span>
            </button>
        </div>
        <p class="mayhen_invitation_gate_hint">Chạm dấu sáp để mở thư</p>
    </section>

    {{-- MAIN PARCHMENT LETTER SHELL --}}
    <div class="mayhen_invitation_shell">
        <main class="mayhen_invitation_main" id="mayhenInvitationMain">

            {{-- SECTION 2: HERO COVER --}}
            <section class="mayhen_invitation_section mayhen_invitation_hero mayhen_invitation_reveal" data-mayhen-section="hero">
                <div class="mayhen_invitation_sheet mayhen_invitation_hero_card">
                    <img class="mayhen_invitation_sheet_decor_tl" src="{{ $assetBase }}/images/oai-huong.webp" alt="" aria-hidden="true">
                    <img class="mayhen_invitation_sheet_decor_tr" src="{{ $assetBase }}/images/canh-la.webp" alt="" aria-hidden="true">

                    <p class="mayhen_invitation_hero_kicker" data-sync-target="hero_subtitle">{{ $heroSubtitle }}</p>
                    <h2 class="mayhen_invitation_hero_names">
                        <span data-sync-target="groom_name">{{ $groomName }}</span>
                        <span class="mayhen_invitation_hero_amp">&amp;</span>
                        <span data-sync-target="bride_name">{{ $brideName }}</span>
                    </h2>

                    <div class="mayhen_invitation_hero_polaroid">
                        <img class="mayhen_invitation_hero_tape" src="{{ $assetBase }}/images/bang-keo-1.webp" alt="" aria-hidden="true">
                        <div class="mayhen_invitation_hero_photo_wrap">
                            <img
                                class="mayhen_invitation_hero_photo"
                                src="{{ $heroPhoto }}"
                                alt="Ảnh cưới {{ $groomName }} và {{ $brideName }}"
                                data-sync-target="hero_photo"
                                loading="eager"
                            >
                        </div>
                        <p class="mayhen_invitation_hero_caption" data-sync-target="wedding_date">{{ $weddingDateSpaced }}</p>
                    </div>

                    <p class="mayhen_invitation_hero_lunar" data-sync-target="lunar_date">{{ $lunarDate }}</p>
                </div>
            </section>

            {{-- SECTION 3: LOVE STORY & QUOTE --}}
            <section class="mayhen_invitation_section mayhen_invitation_reveal" data-mayhen-section="story">
                <div class="mayhen_invitation_sheet">
                    <img class="mayhen_invitation_sheet_decor_tl" src="{{ $assetBase }}/images/canh-la.webp" alt="" aria-hidden="true">
                    <h2 class="mayhen_invitation_heading">Chuyện tình của chúng mình</h2>
                    <blockquote class="mayhen_invitation_story_quote" data-sync-target="love_quote">
                        “{{ $loveQuote }}”
                    </blockquote>

                    <div class="mayhen_invitation_story_frame">
                        <img class="mayhen_invitation_hero_tape" src="{{ $assetBase }}/images/bang-keo-2.webp" alt="" aria-hidden="true">
                        <img
                            class="mayhen_invitation_story_photo"
                            src="{{ $saveDatePhoto }}"
                            alt="Save the date {{ $groomName }} &amp; {{ $brideName }}"
                            data-sync-target="save_date_photo"
                            loading="lazy"
                        >
                    </div>

                    <div class="mayhen_invitation_bio_grid">
                        <article class="mayhen_invitation_bio_card">
                            <img class="mayhen_invitation_bio_avatar" src="{{ $groomPortrait }}" alt="Chú rể {{ $groomName }}" data-sync-target="groom_portrait" loading="lazy">
                            <p class="mayhen_invitation_bio_role">Chú rể</p>
                            <h3 class="mayhen_invitation_bio_name" data-sync-target="groom_name">{{ $groomName }}</h3>
                            <p class="mayhen_invitation_bio_text" data-sync-target="groom_bio">{{ $groomBio }}</p>
                        </article>

                        <article class="mayhen_invitation_bio_card">
                            <img class="mayhen_invitation_bio_avatar" src="{{ $bridePortrait }}" alt="Cô dâu {{ $brideName }}" data-sync-target="bride_portrait" loading="lazy">
                            <p class="mayhen_invitation_bio_role">Cô dâu</p>
                            <h3 class="mayhen_invitation_bio_name" data-sync-target="bride_name">{{ $brideName }}</h3>
                            <p class="mayhen_invitation_bio_text" data-sync-target="bride_bio">{{ $brideBio }}</p>
                        </article>
                    </div>
                </div>
            </section>

            {{-- SECTION 4: PARENTS & FAMILY INFO --}}
            <section class="mayhen_invitation_section mayhen_invitation_reveal" data-mayhen-section="parents">
                <div class="mayhen_invitation_sheet">
                    <img class="mayhen_invitation_sheet_decor_tl" src="{{ $assetBase }}/images/oai-huong.webp" alt="" aria-hidden="true">
                    <h2 class="mayhen_invitation_heading">Thông tin lễ cưới</h2>

                    <div class="mayhen_invitation_parents_grid">
                        <div class="mayhen_invitation_family_col">
                            <p class="mayhen_invitation_family_label">Nhà trai</p>
                            <p class="mayhen_invitation_family_prefix">Ông Bà</p>
                            <p class="mayhen_invitation_family_parent" data-sync-target="groom_father">{{ $groomFather }}</p>
                            <p class="mayhen_invitation_family_parent" data-sync-target="groom_mother">{{ $groomMother }}</p>
                            <p class="mayhen_invitation_family_address" data-sync-target="groom_address">{{ $groomAddress }}</p>
                        </div>

                        <div class="mayhen_invitation_family_col">
                            <p class="mayhen_invitation_family_label">Nhà gái</p>
                            <p class="mayhen_invitation_family_prefix">Ông Bà</p>
                            <p class="mayhen_invitation_family_parent" data-sync-target="bride_father">{{ $brideFather }}</p>
                            <p class="mayhen_invitation_family_parent" data-sync-target="bride_mother">{{ $brideMother }}</p>
                            <p class="mayhen_invitation_family_address" data-sync-target="bride_address">{{ $brideAddress }}</p>
                        </div>
                    </div>

                    <p class="mayhen_invitation_invite_intro">
                        Trân trọng kính mời bạn đến chung vui cùng gia đình chúng tôi trong ngày trọng đại.
                    </p>

                    <div class="mayhen_invitation_couple_stack">
                        <p class="mayhen_invitation_couple_fullname" data-sync-target="groom_name">{{ $groomName }}</p>
                        <p class="mayhen_invitation_couple_rank" data-sync-target="groom_title">{{ $groomTitle }}</p>
                        <p class="mayhen_invitation_couple_amp">&amp;</p>
                        <p class="mayhen_invitation_couple_fullname" data-sync-target="bride_name">{{ $brideName }}</p>
                        <p class="mayhen_invitation_couple_rank" data-sync-target="bride_title">{{ $brideTitle }}</p>
                    </div>

                    <div class="mayhen_invitation_ceremony_summary">
                        <p class="mayhen_invitation_ceremony_label">
                            <span data-sync-target="ceremony_title">{{ $ceremonyTitle }}</span> được cử hành tại
                        </p>
                        <p class="mayhen_invitation_ceremony_place" data-sync-target="ceremony_venue">{{ $ceremonyVenue }}</p>
                        <p class="mayhen_invitation_ceremony_label">Vào lúc</p>
                        <p class="mayhen_invitation_ceremony_time" data-sync-target="ceremony_time">{{ $ceremonyTime }}</p>
                        <div class="mayhen_invitation_date_triplet">
                            <span class="mayhen_invitation_date_side" id="mayhenCeremonyWeekday">{{ $weddingWeekday }}</span>
                            <span class="mayhen_invitation_date_day" id="mayhenCeremonyDay">{{ $weddingDay }}</span>
                            <span class="mayhen_invitation_date_side" id="mayhenCeremonyMonth">Tháng {{ $weddingMonth }}</span>
                        </div>
                        <p class="mayhen_invitation_date_year" id="mayhenCeremonyYear">{{ $weddingYear }}</p>
                        <p class="mayhen_invitation_hero_lunar" data-sync-target="lunar_date">{{ $lunarDate }}</p>
                    </div>
                </div>
            </section>

            {{-- SECTION 5: COUNTDOWN & CALENDAR --}}
            <section class="mayhen_invitation_section mayhen_invitation_reveal" data-mayhen-section="countdown_calendar">
                <div class="mayhen_invitation_sheet">
                    <img class="mayhen_invitation_sheet_decor_tr" src="{{ $assetBase }}/images/canh-la.webp" alt="" aria-hidden="true">
                    <h2 class="mayhen_invitation_heading">Thông tin tiệc cưới</h2>

                    <p class="mayhen_invitation_ceremony_label">Tiệc cưới sẽ diễn ra vào lúc:</p>
                    <p class="mayhen_invitation_ceremony_time" data-sync-target="wedding_time">{{ $weddingTime }}</p>

                    <div class="mayhen_invitation_date_triplet">
                        <span class="mayhen_invitation_date_side" id="mayhenReceptionWeekday">{{ $weddingWeekday }}</span>
                        <span class="mayhen_invitation_date_day" id="mayhenReceptionDay">{{ $weddingDay }}</span>
                        <span class="mayhen_invitation_date_side" id="mayhenReceptionMonth">Tháng {{ $weddingMonth }}</span>
                    </div>
                    <p class="mayhen_invitation_date_year" id="mayhenReceptionYear">{{ $weddingYear }}</p>
                    <p class="mayhen_invitation_hero_lunar" data-sync-target="lunar_date">{{ $lunarDate }}</p>

                    <div class="mayhen_invitation_schedule_pair">
                        <div class="mayhen_invitation_schedule_col">
                            <p class="mayhen_invitation_schedule_lbl">Đón khách</p>
                            <p class="mayhen_invitation_schedule_val" data-sync-target="welcome_time">{{ $welcomeTime }}</p>
                        </div>
                        <span class="mayhen_invitation_schedule_sep" aria-hidden="true"></span>
                        <div class="mayhen_invitation_schedule_col">
                            <p class="mayhen_invitation_schedule_lbl">Khai tiệc</p>
                            <p class="mayhen_invitation_schedule_val" data-sync-target="wedding_time">{{ $weddingTime }}</p>
                        </div>
                    </div>

                    <p class="mayhen_invitation_script_sub" data-sync-target="countdown_title">{{ $countdownTitle }}</p>

                    <div class="mayhen_invitation_countdown_grid" id="mayhenCountdown" aria-live="polite">
                        <div class="mayhen_invitation_countdown_ring">
                            <span class="mayhen_invitation_countdown_num" id="mayhenCdDays">00</span>
                            <span class="mayhen_invitation_countdown_unit">Ngày</span>
                        </div>
                        <div class="mayhen_invitation_countdown_ring">
                            <span class="mayhen_invitation_countdown_num" id="mayhenCdHours">00</span>
                            <span class="mayhen_invitation_countdown_unit">Giờ</span>
                        </div>
                        <div class="mayhen_invitation_countdown_ring">
                            <span class="mayhen_invitation_countdown_num" id="mayhenCdMinutes">00</span>
                            <span class="mayhen_invitation_countdown_unit">Phút</span>
                        </div>
                        <div class="mayhen_invitation_countdown_ring">
                            <span class="mayhen_invitation_countdown_num" id="mayhenCdSeconds">00</span>
                            <span class="mayhen_invitation_countdown_unit">Giây</span>
                        </div>
                    </div>

                    <div class="mayhen_invitation_calendar_card">
                        <div class="mayhen_invitation_calendar_header">
                            <span class="mayhen_invitation_calendar_month" id="mayhenCalendarMonth">Tháng {{ $weddingMonth }}</span>
                            <span class="mayhen_invitation_calendar_year" id="mayhenCalendarYear">{{ $weddingYear }}</span>
                        </div>
                        <div class="mayhen_invitation_calendar_weekdays" aria-hidden="true">
                            <span>T2</span><span>T3</span><span>T4</span><span>T5</span><span>T6</span><span>T7</span><span>CN</span>
                        </div>
                        <div class="mayhen_invitation_calendar_days" id="mayhenCalendarGrid"></div>
                        <p class="mayhen_invitation_calendar_note" data-sync-target="calendar_note">{{ $calendarNote }}</p>
                    </div>

                    <div class="mayhen_invitation_calendar_actions">
                        <a
                            class="mayhen_invitation_text_link"
                            id="mayhenGoogleCalendarBtn"
                            href="{{ $googleCalendarUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            Thêm vào lịch
                        </a>
                        <a class="mayhen_invitation_pill_btn" href="#mayhenRsvpSection">
                            Xác nhận tham dự
                        </a>
                    </div>
                </div>
            </section>

            {{-- SECTION 6: EVENTS & MAPS --}}
            <section class="mayhen_invitation_section mayhen_invitation_venue_section mayhen_invitation_reveal" data-mayhen-section="events">
                <h2 class="mayhen_invitation_heading">Tiệc cưới sẽ tổ chức tại</h2>
                <p class="mayhen_invitation_venue_name" data-sync-target="venue_name">{{ $venueName }}</p>
                <p class="mayhen_invitation_venue_addr" data-sync-target="venue_address">{{ $venueAddress }}</p>

                <div class="mayhen_invitation_map_frame">
                    <div class="mayhen_invitation_map_inner">
                        <span class="mayhen_invitation_map_badge">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                                <circle cx="12" cy="10" r="3"/>
                            </svg>
                            Bản đồ
                        </span>
                        <a
                            class="mayhen_invitation_text_link"
                            id="mayhenReceptionMapLink"
                            href="{{ $receptionMapUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            data-sync-target="reception_map_url"
                        >
                            → Chỉ đường tiệc cưới
                        </a>
                    </div>
                </div>

                <div class="mayhen_invitation_events_list">
                    <article class="mayhen_invitation_event_card">
                        <h3 class="mayhen_invitation_event_title" data-sync-target="ceremony_title">{{ $ceremonyTitle }}</h3>
                        <p class="mayhen_invitation_event_meta">
                            <strong data-sync-target="ceremony_time">{{ $ceremonyTime }}</strong> · <span data-sync-target="ceremony_venue">{{ $ceremonyVenue }}</span>
                        </p>
                        <p class="mayhen_invitation_event_meta" data-sync-target="ceremony_address">{{ $ceremonyAddress }}</p>
                        <a
                            class="mayhen_invitation_text_link"
                            id="mayhenCeremonyMapLink"
                            href="{{ $ceremonyMapUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            data-sync-target="ceremony_map_url"
                        >
                            → Chỉ đường tư gia
                        </a>
                    </article>
                </div>
            </section>

            {{-- SECTION 7: TIMELINE --}}
            <section class="mayhen_invitation_section mayhen_invitation_reveal" data-mayhen-section="timeline">
                <div class="mayhen_invitation_sheet">
                    <img class="mayhen_invitation_sheet_decor_tl" src="{{ $assetBase }}/images/oai-huong.webp" alt="" aria-hidden="true">
                    <h2 class="mayhen_invitation_heading">Lịch trình ngày cưới</h2>

                    <div class="mayhen_invitation_timeline_list">
                        @foreach ($timelineItems as $item)
                            <div class="mayhen_invitation_timeline_item">
                                <div class="mayhen_invitation_timeline_left">
                                    <span class="mayhen_invitation_timeline_icon" aria-hidden="true">
                                        @if ($item['idx'] === 1)
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                                        @elseif ($item['idx'] === 2)
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 22h8M12 15v7M7 3h10l-1 7a4 4 0 0 1-8 0L7 3z"/></svg>
                                        @elseif ($item['idx'] === 3)
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20 21v-8a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8M2 21h20M12 7V4"/></svg>
                                        @else
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                                        @endif
                                    </span>
                                    <span class="mayhen_invitation_timeline_time" data-sync-target="timeline_{{ $item['idx'] }}_time">{{ $item['time'] }}</span>
                                </div>
                                <span class="mayhen_invitation_timeline_dot" aria-hidden="true"></span>
                                <div>
                                    <h3 class="mayhen_invitation_timeline_title" data-sync-target="timeline_{{ $item['idx'] }}_title">{{ $item['title'] }}</h3>
                                    <p class="mayhen_invitation_timeline_desc" data-sync-target="timeline_{{ $item['idx'] }}_desc">{{ $item['desc'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- SECTION 8: DRESSCODE --}}
            @if (!$isCuratedSeven)
                <section class="mayhen_invitation_section mayhen_invitation_reveal" data-mayhen-section="dresscode">
                    <div class="mayhen_invitation_sheet">
                        <h2 class="mayhen_invitation_heading">Dress code</h2>
                        <p class="mayhen_invitation_script_sub" data-sync-target="dresscode_subtitle">{{ $dresscodeSubtitle }}</p>

                        <div class="mayhen_invitation_dresscode_swatches" id="mayhenDresscodeSwatches" data-sync-target="dresscode_colors">
                            @foreach ($dresscodeColors as $swatch)
                                @php
                                    $hex = is_array($swatch) ? ($swatch['hex'] ?? '#163324') : (string) $swatch;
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

                        <p class="mayhen_invitation_dresscode_note" data-sync-target="dresscode_note">{{ $dresscodeNote }}</p>
                    </div>
                </section>
            @endif

            {{-- SECTION 9: ALBUM (10 PHOTOS WITH CLOTHESLINE & CAROUSEL) --}}
            <section class="mayhen_invitation_section mayhen_invitation_album_section mayhen_invitation_reveal" data-mayhen-section="album">
                <h2 class="mayhen_invitation_heading" data-sync-target="album_title">{{ $albumTitle }}</h2>

                <div class="mayhen_invitation_clothesline" aria-hidden="true">
                    <img class="mayhen_invitation_clothesline_img" src="{{ $assetBase }}/images/day-phoi.webp" alt="">
                </div>

                <div class="mayhen_invitation_carousel">
                    <button type="button" class="mayhen_invitation_carousel_nav mayhen_invitation_carousel_nav--prev" id="mayhenAlbumPrev" aria-label="Ảnh trước">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
                    </button>

                    <div class="mayhen_invitation_carousel_stage" id="mayhenAlbumStage" role="button" tabindex="0" aria-label="Phóng to ảnh cưới">
                        <img
                            class="mayhen_invitation_carousel_img"
                            id="mayhenAlbumFeatured"
                            src="{{ $albumPhotos[1] }}"
                            alt="Ảnh album cưới 1"
                        >
                    </div>

                    <button type="button" class="mayhen_invitation_carousel_nav mayhen_invitation_carousel_nav--next" id="mayhenAlbumNext" aria-label="Ảnh tiếp theo">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                    </button>
                </div>

                <p class="mayhen_invitation_carousel_counter" id="mayhenAlbumCounter">1 / 10</p>

                <div class="mayhen_invitation_album_thumbs" id="mayhenAlbumThumbs">
                    @for ($i = 1; $i <= 10; $i++)
                        <button
                            type="button"
                            class="mayhen_invitation_album_thumb{{ $i === 1 ? ' is-active' : '' }}"
                            data-album-index="{{ $i - 1 }}"
                            aria-label="Xem ảnh {{ $i }}"
                        >
                            <img
                                src="{{ $albumPhotos[$i] }}"
                                alt="Ảnh cưới {{ $i }}"
                                data-sync-target="album_photo_{{ $i }}"
                                loading="lazy"
                            >
                        </button>
                    @endfor
                </div>
            </section>

            {{-- SECTION 10A: GIFT BOX & VIETQR --}}
            @if (!$isCuratedSeven)
                <section class="mayhen_invitation_section mayhen_invitation_gift_section mayhen_invitation_reveal" data-mayhen-section="gift">
                    <h2 class="mayhen_invitation_heading" data-sync-target="gift_title">{{ $giftTitle }}</h2>

                    <button type="button" class="mayhen_invitation_gift_trigger" id="mayhenGiftToggleBtn" aria-expanded="{{ $isEmbed ? 'true' : 'false' }}">
                        <img class="mayhen_invitation_gift_box_img" src="{{ $assetBase }}/images/hop-qua.webp" alt="Hộp quà mừng cưới">
                        <span class="mayhen_invitation_gift_tap_hint">Nhấn để mở</span>
                    </button>

                    <div class="mayhen_invitation_gift_panel{{ $isEmbed ? ' is-open' : '' }}" id="mayhenGiftPanel">
                        <p class="mayhen_invitation_gift_note" data-sync-target="gift_note">{{ $giftNote }}</p>

                        <div class="mayhen_invitation_qr_grid">
                            <article class="mayhen_invitation_qr_card">
                                <p class="mayhen_invitation_qr_side">Mừng cưới Nhà Trai</p>
                                <img class="mayhen_invitation_qr_img" src="{{ $groomQr }}" alt="QR Chú rể {{ $groomName }}" data-sync-target="groom_qr" loading="lazy">
                                <p class="mayhen_invitation_qr_bank" data-sync-target="groom_bank_name">{{ $groomBankName }}</p>
                                <p class="mayhen_invitation_qr_holder" data-sync-target="groom_bank_holder">{{ $groomBankHolder }}</p>
                                <p class="mayhen_invitation_qr_number" id="mayhenGroomAcct" data-sync-target="groom_bank_account">{{ $groomBankAccount }}</p>
                                <button type="button" class="mayhen_invitation_copy_btn" data-copy-target="mayhenGroomAcct">
                                    Sao chép số tài khoản
                                </button>
                            </article>

                            <article class="mayhen_invitation_qr_card">
                                <p class="mayhen_invitation_qr_side">Mừng cưới Nhà Gái</p>
                                <img class="mayhen_invitation_qr_img" src="{{ $brideQr }}" alt="QR Cô dâu {{ $brideName }}" data-sync-target="bride_qr" loading="lazy">
                                <p class="mayhen_invitation_qr_bank" data-sync-target="bride_bank_name">{{ $brideBankName }}</p>
                                <p class="mayhen_invitation_qr_holder" data-sync-target="bride_bank_holder">{{ $brideBankHolder }}</p>
                                <p class="mayhen_invitation_qr_number" id="mayhenBrideAcct" data-sync-target="bride_bank_account">{{ $brideBankAccount }}</p>
                                <button type="button" class="mayhen_invitation_copy_btn" data-copy-target="mayhenBrideAcct">
                                    Sao chép số tài khoản
                                </button>
                            </article>
                        </div>
                    </div>
                </section>
            @endif

            {{-- SECTION 10B: RSVP, SIGNATURE BOOK (ZERO COUPLE PHOTOS) & GUESTBOOK WISHES --}}
            <section class="mayhen_invitation_section mayhen_invitation_reveal" id="mayhenRsvpSection" data-mayhen-section="ending">
                {{-- RSVP Card (Pure Parchment, Zero Couple Photos) --}}
                <div class="mayhen_invitation_sheet">
                    <img class="mayhen_invitation_sheet_decor_tr" src="{{ $assetBase }}/images/oai-huong.webp" alt="" aria-hidden="true">
                    <h2 class="mayhen_invitation_heading">Xác nhận tham dự</h2>
                    <p class="mayhen_invitation_form_intro">Gia đình rất mong được đón tiếp {{ $guestDisplayName }}.</p>
                    <p class="mayhen_invitation_form_deadline">
                        Vui lòng phản hồi trước ngày <span data-sync-target="rsvp_deadline">{{ $rsvpDeadline }}</span>
                    </p>

                    <form class="mayhen_invitation_form" id="mayhenRsvpForm" novalidate>
                        <div>
                            <label class="mayhen_invitation_field_label" for="mayhenRsvpName">Họ và tên</label>
                            <input
                                class="mayhen_invitation_input"
                                id="mayhenRsvpName"
                                name="guest_name"
                                type="text"
                                value="{{ $guestDisplayName !== 'Quý Khách' ? $guestDisplayName : '' }}"
                                placeholder="Nhập họ và tên của bạn..."
                                required
                            >
                        </div>

                        <div class="mayhen_invitation_radio_row" role="radiogroup" aria-label="Trạng thái tham dự">
                            <label class="mayhen_invitation_radio_pill is-selected">
                                <input type="radio" name="attending_status" value="attending" checked>
                                <span>Sẽ đến</span>
                            </label>
                            <label class="mayhen_invitation_radio_pill">
                                <input type="radio" name="attending_status" value="not_attending">
                                <span>Rất tiếc</span>
                            </label>
                        </div>

                        <div class="mayhen_invitation_count_row">
                            <div>
                                <label class="mayhen_invitation_field_label" for="mayhenRsvpAdults">Người lớn</label>
                                <input class="mayhen_invitation_input" id="mayhenRsvpAdults" name="adults_count" type="number" min="1" max="10" value="1">
                            </div>
                            <div>
                                <label class="mayhen_invitation_field_label" for="mayhenRsvpChildren">Trẻ em</label>
                                <input class="mayhen_invitation_input" id="mayhenRsvpChildren" name="children_count" type="number" min="0" max="10" value="0">
                            </div>
                        </div>

                        <div>
                            <label class="mayhen_invitation_field_label" for="mayhenRsvpWishes">Lời nhắn gửi cặp đôi</label>
                            <textarea
                                class="mayhen_invitation_textarea"
                                id="mayhenRsvpWishes"
                                name="wishes"
                                placeholder="Ăn chay, đi cùng em bé, hay một lời chúc nhỏ..."
                            ></textarea>
                        </div>

                        <button type="submit" class="mayhen_invitation_pill_btn" id="mayhenRsvpSubmitBtn">
                            Gửi xác nhận
                        </button>
                        <p class="mayhen_invitation_form_status" id="mayhenRsvpStatus" role="status" aria-live="polite"></p>
                    </form>
                </div>

                {{-- Signature Canvas Card (Pure Parchment, Zero Couple Photos) --}}
                <div class="mayhen_invitation_sheet mayhen_invitation_sheet--spaced">
                    <img class="mayhen_invitation_sheet_decor_tl" src="{{ $assetBase }}/images/canh-la.webp" alt="" aria-hidden="true">
                    <h2 class="mayhen_invitation_heading">Sổ ký tên kỷ niệm</h2>
                    <p class="mayhen_invitation_script_sub">Lưu lại nét bút yêu thương</p>

                    <div class="mayhen_invitation_form">
                        <div>
                            <label class="mayhen_invitation_field_label" for="mayhenSignatureName">Tên của bạn</label>
                            <input
                                class="mayhen_invitation_input"
                                id="mayhenSignatureName"
                                type="text"
                                value="{{ $guestDisplayName !== 'Quý Khách' ? $guestDisplayName : '' }}"
                                placeholder="Nhập tên người ký..."
                            >
                        </div>

                        <div class="mayhen_invitation_signature_box">
                            <canvas
                                class="mayhen_invitation_signature_canvas"
                                id="mayhenSignatureCanvas"
                                aria-label="Bảng ký tên tay"
                            ></canvas>
                        </div>

                        <div class="mayhen_invitation_signature_actions">
                            <button type="button" class="mayhen_invitation_pill_btn mayhen_invitation_pill_btn--outline" id="mayhenSigClearBtn">
                                Xóa nét
                            </button>
                            <button type="button" class="mayhen_invitation_pill_btn mayhen_invitation_pill_btn--outline" id="mayhenSigPreviewBtn">
                                Xem trước
                            </button>
                            <button type="button" class="mayhen_invitation_pill_btn" id="mayhenSigSaveBtn">
                                Lưu chữ ký
                            </button>
                        </div>

                        <div class="mayhen_invitation_signature_preview" id="mayhenSigPreviewWrap">
                            <img id="mayhenSigPreviewImg" src="{{ $assetBase }}/images/dau-sap.webp" alt="Xem trước chữ ký">
                        </div>
                        <p class="mayhen_invitation_form_status" id="mayhenSigStatus" role="status" aria-live="polite"></p>
                    </div>
                </div>

                {{-- Guestbook Wishes Card (Washi-Taped Notes) --}}
                <div class="mayhen_invitation_sheet mayhen_invitation_sheet--spaced">
                    <img class="mayhen_invitation_sheet_decor_tr" src="{{ $assetBase }}/images/oai-huong.webp" alt="" aria-hidden="true">
                    <h2 class="mayhen_invitation_heading">Sổ lưu bút</h2>
                    <p class="mayhen_invitation_script_sub">Gửi đôi lời chúc phúc</p>

                    <div class="mayhen_invitation_wishes_list" id="mayhenWishesList">
                        @foreach ($wishesList as $idx => $wish)
                            <article class="mayhen_invitation_wish_note">
                                <img
                                    class="mayhen_invitation_wish_tape"
                                    src="{{ $assetBase }}/images/{{ $idx % 2 === 0 ? 'bang-keo-1.webp' : 'bang-keo-2.webp' }}"
                                    alt=""
                                    aria-hidden="true"
                                >
                                <p class="mayhen_invitation_wish_text">{{ $wish->message ?? '' }}</p>
                                <p class="mayhen_invitation_wish_author">{{ $wish->name ?? 'Khách mời' }}</p>
                            </article>
                        @endforeach
                    </div>

                    <form class="mayhen_invitation_form" id="mayhenWishForm" novalidate>
                        <div>
                            <label class="mayhen_invitation_field_label" for="mayhenWishName">Tên người gửi</label>
                            <input
                                class="mayhen_invitation_input"
                                id="mayhenWishName"
                                name="name"
                                type="text"
                                value="{{ $guestDisplayName !== 'Quý Khách' ? $guestDisplayName : '' }}"
                                placeholder="Tên của bạn..."
                                required
                            >
                        </div>
                        <div>
                            <label class="mayhen_invitation_field_label" for="mayhenWishMessage">Lời chúc phúc</label>
                            <textarea
                                class="mayhen_invitation_textarea"
                                id="mayhenWishMessage"
                                name="message"
                                placeholder="Viết đôi lời chúc gửi tới cô dâu & chú rể..."
                                required
                            ></textarea>
                        </div>
                        <button type="submit" class="mayhen_invitation_pill_btn" id="mayhenWishSubmitBtn">
                            Gửi lời chúc
                        </button>
                        <p class="mayhen_invitation_form_status" id="mayhenWishStatus" role="status" aria-live="polite"></p>
                    </form>
                </div>
            </section>

            {{-- CLOSING POLAROID & THANK YOU FOOTER --}}
            @if (!$isCuratedSeven)
                <footer class="mayhen_invitation_ending mayhen_invitation_reveal">
                    <div class="mayhen_invitation_ending_polaroid">
                        <img class="mayhen_invitation_hero_tape" src="{{ $assetBase }}/images/bang-keo-1.webp" alt="" aria-hidden="true">
                        <img
                            class="mayhen_invitation_ending_photo"
                            src="{{ $albumPhotos[8] }}"
                            alt="Cảm ơn từ {{ $groomName }} &amp; {{ $brideName }}"
                            data-sync-target="album_photo_8"
                            loading="lazy"
                        >
                    </div>

                    <h2 class="mayhen_invitation_ending_title" data-sync-target="thank_you_title">{{ $thankYouTitle }}</h2>
                    <p class="mayhen_invitation_ending_msg" data-sync-target="thank_you_message">{{ $thankYouMessage }}</p>
                    <p class="mayhen_invitation_ending_couple">
                        <span data-sync-target="groom_name">{{ $groomName }}</span>
                        &amp;
                        <span data-sync-target="bride_name">{{ $brideName }}</span>
                    </p>
                    <p class="mayhen_invitation_ending_brand">♡ Mây Hẹn — Thiệp Cưới Điện Tử</p>
                </footer>
            @endif
        </main>
    </div>

    {{-- Floating Music & Scroll Top Controls --}}
    <div class="mayhen_invitation_controls">
        <button type="button" class="mayhen_invitation_fab" id="mayhenMusicToggleBtn" aria-label="Bật hoặc tắt nhạc nền" aria-pressed="false">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M9 18V5l12-2v13"/>
                <circle cx="6" cy="18" r="3"/>
                <circle cx="18" cy="16" r="3"/>
            </svg>
        </button>
        <button type="button" class="mayhen_invitation_fab" id="mayhenScrollTopBtn" aria-label="Lên đầu trang">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <polyline points="18 15 12 9 6 15"/>
            </svg>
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
