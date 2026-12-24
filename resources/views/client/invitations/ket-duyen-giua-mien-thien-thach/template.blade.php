@extends('client.layouts.invitation')

@php
    $slug = 'ket-duyen-giua-mien-thien-thach';
    $assetBase = url("/mau-thiep/{$slug}/assets");
    $templateName = $template->name ?? 'Kết Duyên Giữa Miền Thiên Thạch';

    // ---- Chế độ hiển thị: nhúng Studio / xem thử / tinh tuyển 7 section ----
    $isEmbed = ($isEmbed ?? false)
        || request()->boolean('embed')
        || in_array(request()->query('mode'), ['editor', 'showcase', 'home', 'preview_card', 'iframe'], true);
    $isPreview = request()->routeIs('templates.preview')
        || (!isset($wedding) && isset($template))
        || !isset($invitation)
        || !($invitation->id ?? null);
    $invConfig = is_array($invitation->custom_config ?? null)
        ? $invitation->custom_config
        : (json_decode((string) ($invitation->custom_config ?? '{}'), true) ?? []);
    $isCuratedSeven = isset($isCuratedSeven)
        ? (bool) $isCuratedSeven
        : (array_key_exists('is_curated_seven', $invConfig) ? (bool) $invConfig['is_curated_seven'] : (!empty($curatedSevenMode) || !empty($invConfig['is_curated'])));
    $autoOpened = $isEmbed || ($isCuratedSeven && request()->boolean('crafting'));

    // ---- Chuẩn hóa asset: ảnh nội bộ, storage hợp lệ, data URI an toàn, chặn hotlink ----
    $resolveAsset = function (string $relativePath, ?string $overrideUrl = null) use ($slug): string {
        $cleanRelative = ltrim(preg_replace('#^/?mau-thiep/[^/]+/assets/#', '', $relativePath), '/');
        $cleanRelative = ltrim(preg_replace('#^assets/#', '', $cleanRelative), '/');
        $fallbackUrl = "/mau-thiep/{$slug}/assets/{$cleanRelative}";

        $override = trim((string) ($overrideUrl ?? ''));
        if ($override === '' || str_starts_with($override, 'blob:')) {
            return $fallbackUrl;
        }
        if (str_starts_with($override, 'data:')) {
            if (preg_match('#^data:image/(png|jpeg|jpg|webp|gif);base64,[A-Za-z0-9+/=]+$#i', $override)
                || preg_match('#^data:image/svg\+xml;base64,[A-Za-z0-9+/=]+$#i', $override)) {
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
        if (preg_match('#^https?://#i', $override)) {
            return $fallbackUrl;
        }
        $cleanOverride = ltrim(preg_replace('#^/?mau-thiep/[^/]+/assets/#', '', $override), '/');
        $cleanOverride = ltrim(preg_replace('#^assets/#', '', $cleanOverride), '/');
        $localFile = resource_path("views/client/invitations/{$slug}/assets/{$cleanOverride}");
        if ($cleanOverride !== '' && file_exists($localFile)) {
            return "/mau-thiep/{$slug}/assets/{$cleanOverride}";
        }

        return $fallbackUrl;
    };

    // ---- Dữ liệu thiệp ----
    $extraData = is_array($wedding->extra_data ?? null)
        ? $wedding->extra_data
        : (json_decode((string) ($wedding->extra_data ?? '{}'), true) ?? []);
    foreach ($extraData as $k => $v) {
        if ($v === null && !in_array($k, ['gallery', 'timeline', 'dresscode_colors'], true) && !str_ends_with($k, '_url') && !str_ends_with($k, '_image')) {
            $extraData[$k] = '';
        }
    }
    $text = static fn ($v, string $fallback): string => (trim((string) ($v ?? '')) !== '') ? trim((string) $v) : $fallback;

    $groomName = $text($wedding->groom_name ?? null, 'Nguyễn Văn Hoàng');
    $brideName = $text($wedding->bride_name ?? null, 'Trần Thị Lan');
    $lastWords = static function (string $full, int $n): string {
        $parts = preg_split('/\s+/u', trim($full), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        return implode(' ', array_slice($parts, -$n)) ?: $full;
    };
    $groomShort = $lastWords($groomName, 1);
    $brideShort = $lastWords($brideName, 1);
    $groomDoor = $lastWords($groomName, 2);
    $brideDoor = $lastWords($brideName, 2);

    $weekdaysVi = ['Chủ Nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];
    try {
        $weddingDate = \Carbon\Carbon::parse($wedding->wedding_date ?? '2026-12-12');
    } catch (\Throwable $e) {
        $weddingDate = \Carbon\Carbon::parse('2026-12-12');
    }
    $weddingIso = $weddingDate->format('Y-m-d');
    $weddingDay = $weddingDate->format('d');
    $weddingMonth = $weddingDate->format('m');
    $weddingYear = $weddingDate->format('Y');
    $weddingWeekday = $weekdaysVi[$weddingDate->dayOfWeek] ?? 'Thứ Bảy';
    $weddingDigits = $weddingDate->format('d.m.Y');
    $lunarRaw = trim((string) ($extraData['wedding_lunar_date'] ?? ''), " ()\t\n\r\0\x0B");
    $weddingLunar = '(' . ($lunarRaw !== '' ? $lunarRaw : \App\Support\VietnameseLunarLabel::fromSolarDate($weddingDate, 'Tức ')) . ')';

    $ceremonyType = $text($extraData['ceremony_type'] ?? null, 'Hỷ Sự');
    $slogan = trim((string) ($extraData['slogan'] ?? ''));

    // Lịch tháng (thứ Hai đầu tuần)
    $monthStart = $weddingDate->copy()->startOfMonth();
    $leadBlank = ($monthStart->dayOfWeek + 6) % 7;
    $daysInMonth = $weddingDate->daysInMonth;
    $selectedDay = (int) $weddingDay;

    // Sự kiện
    $partyTime = $text($extraData['party_time'] ?? null, '18:00');
    $partyVenue = $text($extraData['party_venue'] ?? ($wedding->venue_name ?? null), 'Trung tâm tiệc cưới');
    $partyAddress = $text($extraData['event_party_address'] ?? ($wedding->venue_address ?? null), 'Hà Nội');
    $partyMapUrl = $text($extraData['event_party_map_link'] ?? null, 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($partyVenue . ', ' . $partyAddress));
    $welcomeTime = $text($extraData['welcome_time'] ?? null, '16:30');
    $groomCeremonyTime = $text($extraData['ceremony_groom_time'] ?? null, '10:00');
    $groomCeremonyAddress = $text($extraData['ceremony_groom_address'] ?? null, 'Ba Đình, Hà Nội');
    $brideCeremonyTime = trim((string) ($extraData['ceremony_time'] ?? ''));
    $brideCeremonyAddress = trim((string) ($extraData['ceremony_address'] ?? ''));
    $targetTime = $text($extraData['event_target_time'] ?? null, $partyTime);
    try {
        $countdownTarget = \Carbon\Carbon::createFromFormat('Y-m-d H:i', $weddingIso . ' ' . $targetTime, 'Asia/Ho_Chi_Minh');
    } catch (\Throwable $e) {
        $countdownTarget = \Carbon\Carbon::createFromFormat('Y-m-d H:i', $weddingIso . ' 18:00', 'Asia/Ho_Chi_Minh');
    }
    $countdownIso = $countdownTarget->toIso8601String();

    $calStartLocal = (clone $countdownTarget);
    try {
        $calStartLocal = \Carbon\Carbon::createFromFormat('Y-m-d H:i', $weddingIso . ' ' . $partyTime, 'Asia/Ho_Chi_Minh');
    } catch (\Throwable $e) {
    }
    $calEndLocal = (clone $calStartLocal)->addHours(3);
    $googleCalendarUrl = 'https://calendar.google.com/calendar/render?' . http_build_query([
        'action' => 'TEMPLATE',
        'text' => 'Đám cưới ' . $groomShort . ' & ' . $brideShort,
        'dates' => $calStartLocal->format('Ymd\THis') . '/' . $calEndLocal->format('Ymd\THis'),
        'ctz' => 'Asia/Ho_Chi_Minh',
        'location' => $partyVenue . ', ' . $partyAddress,
    ]);

    // Gia đình, chân dung, lời ngỏ
    // Nhãn "Ông Bà" nằm riêng như mẫu gốc: bỏ tiền tố Ông/Bà ở tên để không bị lặp
    $stripTitle = static fn (string $v): string => trim((string) preg_replace('/^(Ông|Bà)\s+/iu', '', $v));
    $groomFather = $stripTitle($text($extraData['groom_father'] ?? null, 'Nguyễn Văn Bình'));
    $groomMother = $stripTitle($text($extraData['groom_mother'] ?? null, 'Lê Thị Hoa'));
    $brideFather = $stripTitle($text($extraData['bride_father'] ?? null, 'Trần Văn Phúc'));
    $brideMother = $stripTitle($text($extraData['bride_mother'] ?? null, 'Phạm Thị Mai'));
    $groomParentsAddress = trim((string) ($extraData['groom_parents_address'] ?? ''));
    $brideParentsAddress = trim((string) ($extraData['bride_parents_address'] ?? ''));
    $groomBio = trim((string) ($extraData['groom_bio'] ?? ''));
    $brideBio = trim((string) ($extraData['bride_bio'] ?? ''));
    $storyTitle = $text($extraData['story_title'] ?? null, 'Chuyện tình yêu');
    $storySubtitle = $text($extraData['story_subtitle'] ?? null, 'Hành trình đến với nhau');
    $coupleQuote = $text($extraData['couple_quote'] ?? null, 'Hai tâm hồn đồng điệu, một lời hẹn trăm năm.');
    $storyContent = $text($extraData['story_content'] ?? null, 'Giữa muôn ngàn người, chúng mình tìm thấy nhau như một sự sắp đặt dịu dàng của duyên phận. Hôm nay, hai trái tim cùng bước vào chương mới rạng rỡ nhất của cuộc đời.');

    // Ảnh
    $heroPhoto = $resolveAsset('images/hero-couple.webp', $wedding->cover_photo_url ?? ($extraData['cover_photo_url'] ?? ($extraData['hero_photo_url'] ?? null)));
    $saveDatePhoto = $resolveAsset('images/save-date.webp', $extraData['save_date_photo_url'] ?? null);
    $groomPhoto = $resolveAsset('images/groom-portrait.webp', $wedding->groom_photo_url ?? ($extraData['groom_photo_url'] ?? null));
    $bridePhoto = $resolveAsset('images/bride-portrait.webp', $wedding->bride_photo_url ?? ($extraData['bride_photo_url'] ?? null));
    $rawGallery = (!empty($extraData['gallery']) && is_array($extraData['gallery'])) ? array_values($extraData['gallery']) : [];
    $gallery = [];
    for ($gi = 0; $gi < 10; $gi++) {
        $gallery[] = $resolveAsset('images/gallery-' . str_pad((string) ($gi + 1), 2, '0', STR_PAD_LEFT) . '.webp', $rawGallery[$gi] ?? null);
    }
    $footerPhoto = $resolveAsset('images/gallery-07.webp', $extraData['footer_photo_url'] ?? null);

    // Lịch trình
    $defaultTimeline = [
        ['time' => '17:00', 'title' => 'Đón khách', 'desc' => 'Gia đình hai bên đón tiếp, chụp ảnh lưu niệm'],
        ['time' => '18:00', 'title' => 'Khai tiệc', 'desc' => 'Lễ ra mắt của cô dâu chú rể'],
        ['time' => '18:30', 'title' => 'Cắt bánh, rót rượu', 'desc' => 'Nâng ly chúc mừng hạnh phúc'],
        ['time' => '19:00', 'title' => 'Giao lưu', 'desc' => 'Văn nghệ và chụp ảnh cùng khách mời'],
    ];
    $rawTimeline = $extraData['timeline'] ?? [];
    if (is_string($rawTimeline)) {
        $rawTimeline = json_decode($rawTimeline, true) ?: [];
    }
    $timelineItems = (is_array($rawTimeline) && count($rawTimeline) > 0) ? array_slice(array_values($rawTimeline), 0, 6) : $defaultTimeline;

    // Trang phục
    $rawDress = $extraData['dresscode_colors'] ?? '#A3121F,#D9AD55,#FBF1E0,#1E1A1A';
    $dressList = is_array($rawDress) ? $rawDress : array_map('trim', explode(',', (string) $rawDress));
    $dressList = array_values(array_filter($dressList, static fn ($c) => is_string($c) && preg_match('/^#[0-9A-Fa-f]{3,8}$/', $c)));
    if (empty($dressList)) {
        $dressList = ['#A3121F', '#D9AD55', '#FBF1E0', '#1E1A1A'];
    }
    $dressNames = ['#A3121F' => 'Đỏ son', '#D9AD55' => 'Vàng kim', '#FBF1E0' => 'Kem', '#1E1A1A' => 'Đen'];
    $dressNote = $text($extraData['dresscode_note'] ?? null, 'Rất mong quý khách diện tông đỏ – vàng – kem để ngày vui thêm rực rỡ.');

    // Mừng cưới: VietQR động theo số tài khoản khách nhập trong Studio
    $groomName4Qr = $groomShort;
    $groomBankName = $text($extraData['groom_bank_name'] ?? null, 'Vietcombank');
    $groomBankAccount = $text($extraData['groom_bank_account'] ?? null, '1029384756');
    $groomAccountName = $text($extraData['groom_bank_owner'] ?? ($extraData['groom_account_name'] ?? null), 'NGUYEN VAN HOANG');
    $groomQrRaw = $extraData['qr_groom_image'] ?? ($extraData['groom_qr_url'] ?? null);
    $qrGroomUrl = \App\Services\VietQrService::resolveQrImage(
        $groomQrRaw,
        $groomBankName,
        $groomBankAccount,
        'Mung cuoi ' . $groomName4Qr,
        $resolveAsset('images/qr-groom.webp', $groomQrRaw),
        '1029384756'
    );
    $brideBankName = $text($extraData['bride_bank_name'] ?? null, 'Techcombank');
    $brideBankAccount = $text($extraData['bride_bank_account'] ?? null, '1029384756');
    $brideAccountName = $text($extraData['bride_bank_owner'] ?? ($extraData['bride_account_name'] ?? null), 'TRAN THI LAN');
    $brideQrRaw = $extraData['qr_bride_image'] ?? ($extraData['bride_qr_url'] ?? null);
    $qrBrideUrl = \App\Services\VietQrService::resolveQrImage(
        $brideQrRaw,
        $brideBankName,
        $brideBankAccount,
        'Mung cuoi ' . $brideShort,
        $resolveAsset('images/qr-bride.webp', $brideQrRaw),
        '1029384756'
    );

    $thankTitle = $text($extraData['thank_you_title'] ?? null, 'Đa tạ quý khách');
    $thankQuote = $text($extraData['thank_you_quote'] ?? ($extraData['footer_thank_you_text'] ?? null), 'Sự hiện diện của bạn là niềm vinh hạnh của gia đình chúng tôi');
    $musicUrl = $resolveAsset('wedding-song.mp3', $wedding->music_url ?? ($extraData['music_url'] ?? null));

    // ---- Khách mời & endpoint ----
    $guestRaw = (isset($guest) && $guest && !empty($guest->name))
        ? $guest->name
        : request()->query('to', request()->query('name', request()->query('khach', 'Quý Khách')));
    $guestName = is_scalar($guestRaw) ? (trim(strip_tags((string) $guestRaw)) ?: 'Quý Khách') : 'Quý Khách';
    $guestSalutation = (isset($guest) && $guest && !empty($guest->salutation)) ? $guest->salutation : 'Thân mời';
    $isGenericGuest = $guestName === 'Quý Khách';

    $rsvpEndpoint = !empty($rsvpSubmitUrl)
        ? $rsvpSubmitUrl
        : ($isPreview
            ? route('templates.preview.rsvp', $slug)
            : (!empty($invitation->slug) ? route('rsvp.submit', $invitation->slug) : ''));
    $wishEndpoint = !empty($wishSubmitUrl)
        ? $wishSubmitUrl
        : ($isPreview
            ? route('templates.preview.wish', $slug)
            : (!empty($invitation->slug) ? route('invitation.wish.store', $invitation->slug) : ''));
    $signatureEndpoint = (!$isPreview && isset($invitation) && $invitation->id)
        ? route('invitation.signature.save', $invitation->id)
        : '';
    $isRsvpClosed = !empty($isRsvpClosed);
    $rsvpClosedNotice = $rsvpClosedNotice ?? 'Đã hết thời gian xác nhận tham dự.';
    $rsvpDeadline = $text($extraData['rsvp_deadline'] ?? null, '');

    // Lời chúc: danh sách thật, xem thử dùng lời chúc minh họa
    $wishItems = collect($wishes ?? [])->values();
    $demoWishes = $isPreview && $wishItems->isEmpty();
    if ($demoWishes) {
        $wishItems = collect([
            (object) ['name' => 'Tú & Nhi', 'message' => 'Chúc hai bạn trăm năm hạnh phúc!', 'reply' => null],
            (object) ['name' => 'Lan Vũ', 'message' => 'Mừng cho hai bạn quá! Hẹn gặp ở tiệc nha.', 'reply' => null],
            (object) ['name' => 'Minh Anh', 'message' => 'Chúc hành trình chung của hai bạn luôn đầy ắp tiếng cười và yêu thương.', 'reply' => null],
            (object) ['name' => 'Hoàng Nam', 'message' => 'Chúc mừng ngày vui! Mong hai bạn luôn nắm tay nhau qua mọi chặng đường.', 'reply' => null],
        ]);
    }

    // Hạt pháo khi mở cổng & hoa rơi (đo từ bản gốc)
    $burstItems = [[1, -40, -120, 0, '#F3D58F', 0], [0, 77, -67, 67, '#D9AD55', 0.04], [0, -114, -14, 134, '#C4121F', 0.08], [0, 151, 39, 201, '#FBF1E0', 0.12], [0, -188, 92, 268, '#F3D58F', 0.16], [0, 65, -95, 335, '#D9AD55', 0.2], [0, -102, -42, 42, '#C4121F', 0.24], [1, 139, 11, 109, '#FBF1E0', 0.28], [0, -176, 64, 176, '#F3D58F', 0], [0, 53, 117, 243, '#D9AD55', 0.04], [0, -90, -70, 310, '#C4121F', 0.08], [0, 127, -17, 17, '#FBF1E0', 0.12], [0, -164, 36, 84, '#F3D58F', 0.16], [0, 41, 89, 151, '#D9AD55', 0.2], [1, -78, -98, 218, '#C4121F', 0.24], [0, 115, -45, 285, '#FBF1E0', 0.28], [0, -152, 8, 352, '#F3D58F', 0], [0, 189, 61, 59, '#D9AD55', 0.04], [0, -66, 114, 126, '#C4121F', 0.08], [0, 103, -73, 193, '#FBF1E0', 0.12], [0, -140, -20, 260, '#F3D58F', 0.16], [1, 177, 33, 327, '#D9AD55', 0.2], [0, -54, 86, 34, '#C4121F', 0.24], [0, 91, -101, 101, '#FBF1E0', 0.28], [0, -128, -48, 168, '#F3D58F', 0], [0, 165, 5, 235, '#D9AD55', 0.04], [0, -42, 58, 302, '#C4121F', 0.08], [0, 79, 111, 9, '#FBF1E0', 0.12], [1, -116, -76, 76, '#F3D58F', 0.16], [0, 153, -23, 143, '#D9AD55', 0.2], [0, -190, 30, 210, '#C4121F', 0.24], [0, 67, 83, 277, '#FBF1E0', 0.28], [0, -104, -104, 344, '#F3D58F', 0], [0, 141, -51, 51, '#D9AD55', 0.04], [0, -178, 2, 118, '#C4121F', 0.08], [1, 55, 55, 185, '#FBF1E0', 0.12], [0, -92, 108, 252, '#F3D58F', 0.16], [0, 129, -79, 319, '#D9AD55', 0.2], [0, -166, -26, 26, '#C4121F', 0.24], [0, 43, 27, 93, '#FBF1E0', 0.28]];
    $fallItems = [[1, 9, 11, 0.0], [0, 52, 16, -3.3], [1, 95, 13, -6.6], [0, 42, 18, -9.9], [1, 85, 15, -13.2], [0, 32, 12, -0.5], [1, 75, 17, -3.8], [0, 22, 14, -7.1], [1, 65, 11, -10.4], [0, 12, 16, -13.7], [1, 55, 13, -1.0], [0, 2, 18, -4.3], [1, 45, 15, -7.6], [0, 88, 12, -10.9]];

    // Vị trí ban đầu của băng chuyền 3D (ảnh 0 ở giữa)
    $carPos = static function (int $index, int $active, int $total): array {
        $d = $index - $active;
        if ($d > $total / 2) {
            $d -= $total;
        } elseif ($d < -$total / 2) {
            $d += $total;
        }
        $abs = abs($d);
        return [
            'x' => $d * 118,
            'z' => -110 * $abs,
            'ry' => $d > 0 ? -35 : ($d < 0 ? 35 : 0),
            'op' => $abs <= 1 ? 1 : ($abs === 2 ? 0.45 : 0),
            'zi' => 10 - $abs,
            'hidden' => $abs > 2,
            'center' => $abs === 0,
        ];
    };

    $invBrandName = \App\Models\PlatformSetting::getBrandName();
    $coupleDisplay = $groomName . ' & ' . $brideName;
    $pageTitle = $isPreview
        ? 'Xem thử: "' . $templateName . '" | ' . $invBrandName
        : 'Thiệp cưới: "' . $coupleDisplay . '" | ' . $invBrandName;

    $cssFile = resource_path("views/client/invitations/{$slug}/styles.css");
    $jsFile = resource_path("views/client/invitations/{$slug}/script.js");
    $cssVersion = file_exists($cssFile) ? filemtime($cssFile) : 1;
    $jsVersion = file_exists($jsFile) ? filemtime($jsFile) : 1;
    $rootStateClasses = trim(($isEmbed ? 'is-embed ' : '') . ($autoOpened ? 'is-opened' : ''));
@endphp

@section('title', $pageTitle)
@section('meta_description', 'Trân trọng kính mời ' . $guestName . ' đến chung vui cùng lễ cưới của ' . $coupleDisplay . '.')

@push('styles')
    <link rel="stylesheet" href="{{ route('templates.asset.direct', ['slug' => $slug, 'path' => 'styles.css']) }}?v={{ $cssVersion }}">
@endpush

@section('content')
<div
    class="mayhen_invitation_root {{ $rootStateClasses }}"
    id="mayhenInvitationRoot"
    data-is-embed="{{ $isEmbed ? 'true' : 'false' }}"
    data-is-preview="{{ $isPreview ? 'true' : 'false' }}"
    data-auto-opened="{{ $autoOpened ? 'true' : 'false' }}"
    data-wedding-date="{{ $weddingIso }}"
    data-target-time="{{ $targetTime }}"
    data-rsvp-endpoint="{{ $rsvpEndpoint }}"
    data-wishes-endpoint="{{ $wishEndpoint }}"
    data-signature-endpoint="{{ $signatureEndpoint }}"
    data-csrf-token="{{ csrf_token() }}"
    data-guest-name="{{ $isGenericGuest ? '' : $guestName }}"
    data-asset-base="{{ $assetBase }}"
    data-rsvp-closed="{{ $isRsvpClosed ? 'true' : 'false' }}"
>
    {{-- Nhạc nền riêng của mẫu: nhường chỗ cho music-dock của layout, không phát chồng --}}
    <audio preload="none" loop playsinline class="mayhen_invitation_audio" data-mayhen-audio data-sync-target="music_url" @if($musicUrl) src="{{ $musicUrl }}" @endif></audio>

    {{-- Nền mờ + cột chữ bên trái (chỉ hiện ở màn hình rộng) --}}
    <div class="mayhen_invitation_backdrop" aria-hidden="true">
        <img src="{{ $heroPhoto }}" alt="" data-sync-target="cover_photo_url">
    </div>
    <aside class="mayhen_invitation_rail" aria-hidden="true">
        <span class="mayhen_invitation_rail_kicker">Thiệp mời cưới</span>
        <span class="mayhen_invitation_rail_names"><span data-short-of="groom" data-short-words="1">{{ $groomShort }}</span><i>&amp;</i><span data-short-of="bride" data-short-words="1">{{ $brideShort }}</span></span>
        <span class="mayhen_invitation_rail_date" data-sync-target="wedding_date_digits">{{ $weddingDigits }}</span>
        <span class="mayhen_invitation_rail_scroll">Cuộn để xem thiệp</span>
    </aside>

    <div class="mayhen_invitation_container"
         style="--hc-hy:url('{{ $assetBase }}/images/hy.webp');--hc-lattice:url('{{ $assetBase }}/images/song-cua.webp');--hc-wave:url('{{ $assetBase }}/images/van-song.webp');--hc-door:url('{{ $assetBase }}/images/cua-nhung.webp')">

        {{-- Hoa rơi / chữ Hỷ rơi (CSS thuần, không bắt chạm) --}}
        <div class="mayhen_invitation_fall" aria-hidden="true">
            <div class="mayhen_invitation_fall_box">
                @foreach ($fallItems as $f)
                    <i class="{{ $f[0] ? 'mayhen_invitation_fall_hy' : 'mayhen_invitation_fall_petal' }}" style="--x:{{ $f[1] }}%;--dur:{{ $f[2] }}s;--delay:{{ $f[3] }}s;--size:12px"></i>
                @endforeach
            </div>
        </div>

        {{-- ================= MÀN MỞ THIỆP: CỬA NHUNG 2 CÁNH + SÁP VÀNG ================= --}}
        @if (!$autoOpened)
        <section class="mayhen_invitation_gate mayhen_invitation_lx_gate mayhen_invitation_opening" id="mayhenOpeningGate" aria-label="Màn mở thiệp">
            <div class="mayhen_invitation_doors">
                @foreach (['l', 'r'] as $side)
                    <div class="mayhen_invitation_door {{ $side === 'l' ? 'mayhen_invitation_door_l' : 'mayhen_invitation_door_r' }}">
                        <i class="mayhen_invitation_door_face" aria-hidden="true"></i>
                        <i class="mayhen_invitation_door_edge" aria-hidden="true"></i>
                        <span class="mayhen_invitation_hy_half" aria-hidden="true"><i class="mayhen_invitation_hy mayhen_invitation_hy_gold" aria-hidden="true"></i></span>
                        <span class="mayhen_invitation_vname"><span data-short-of="{{ $side === 'l' ? 'groom' : 'bride' }}" data-short-words="2">{{ $side === 'l' ? $groomDoor : $brideDoor }}</span></span>
                        <span class="mayhen_invitation_chop">{{ $side === 'l' ? 'Nhà trai' : 'Nhà gái' }}</span>
                        <img src="{{ $assetBase }}/images/{{ $side === 'l' ? 'may-lon' : 'may-nho' }}.webp" width="{{ $side === 'l' ? 520 : 300 }}" height="{{ $side === 'l' ? 224 : 116 }}" alt="" aria-hidden="true" draggable="false" decoding="async" class="{{ $side === 'l' ? 'mayhen_invitation_door_cloud_l' : 'mayhen_invitation_door_cloud_r' }}">
                        <span class="mayhen_invitation_seal_half" aria-hidden="true">
                            <span class="mayhen_invitation_seal_art">
                                <img src="{{ $assetBase }}/images/sap-vang.webp" width="300" height="292" alt="" aria-hidden="true" draggable="false" decoding="async" class="mayhen_invitation_seal_img">
                                <i class="mayhen_invitation_hy mayhen_invitation_seal_hy" aria-hidden="true"></i>
                            </span>
                        </span>
                        <i class="mayhen_invitation_shade" aria-hidden="true"></i>
                    </div>
                @endforeach
                <i class="mayhen_invitation_slit" aria-hidden="true"></i>
                <i class="mayhen_invitation_bloom_light" aria-hidden="true"></i>
            </div>

            <div class="mayhen_invitation_seal_slot">
                <i class="mayhen_invitation_seal_glow" aria-hidden="true"></i>
                <button type="button" class="mayhen_invitation_lx_art mayhen_invitation_seal_btn mayhen_invitation_open_btn" id="mayhenOpenEnvelopeBtn" data-mayhen-wax-seal aria-label="Mở thiệp">
                    <span class="mayhen_invitation_lx_pulse" aria-hidden="true"><i></i><i></i></span>
                    <span class="mayhen_invitation_seal_breath"></span>
                </button>
                <span class="mayhen_invitation_burst" aria-hidden="true">
                    @foreach ($burstItems as $b)
                        <i @if($b[0]) class="mayhen_invitation_burst_hy" @endif style="--bx:{{ $b[1] }}px;--by:{{ $b[2] }}px;--br:{{ $b[3] }}deg;--c:{{ $b[4] }};--bd:{{ $b[5] }}s"></i>
                    @endforeach
                </span>
            </div>

            <div class="mayhen_invitation_gate_foot">
                <p class="mayhen_invitation_gate_guest">{{ $guestSalutation }} {{ $guestName }}</p>
                <p class="mayhen_invitation_gate_hint">Chạm sáp vàng để mở</p>
            </div>
        </section>
        @endif

        {{-- ================= 1. BÌA THIỆP (TRANG BÌA CHÍNH) ================= --}}
        <header class="mayhen_invitation_cover mayhen_invitation_card_wrapper {{ $autoOpened ? 'mayhen_invitation_go' : '' }}" id="mayhenCover" data-mayhen-section="hero">
            <i class="mayhen_invitation_lattice_gold" aria-hidden="true"></i>
            <div class="mayhen_invitation_moon_wrap">
                <div class="mayhen_invitation_moon">
                    <div class="mayhen_invitation_moon_img mayhen_invitation_ph">
                        <img src="{{ $heroPhoto }}" alt="Ảnh cưới {{ $groomShort }} &amp; {{ $brideShort }}" decoding="async" data-sync-target="cover_photo_url">
                    </div>
                </div>
                <img src="{{ $assetBase }}/images/may-lon.webp" width="520" height="224" alt="" aria-hidden="true" draggable="false" decoding="async" class="mayhen_invitation_moon_cloud_l">
                <img src="{{ $assetBase }}/images/may-nho.webp" width="300" height="116" alt="" aria-hidden="true" draggable="false" decoding="async" class="mayhen_invitation_moon_cloud_r">
            </div>
            <div class="mayhen_invitation_neon" aria-hidden="true"><span><span data-sync-target="ceremony_type">{{ $ceremonyType }}</span> · <span data-sync-target="wedding_date_digits">{{ $weddingDigits }}</span></span></div>
            <div class="mayhen_invitation_arch">
                <i class="mayhen_invitation_arch_lattice" aria-hidden="true"></i>
                <i class="mayhen_invitation_hy mayhen_invitation_arch_ghost" aria-hidden="true"></i>
                <i class="mayhen_invitation_arch_line" aria-hidden="true"></i>
                <img src="{{ $assetBase }}/images/may-nho.webp" width="300" height="116" alt="" aria-hidden="true" draggable="false" decoding="async" class="mayhen_invitation_arch_cloud_l">
                <img src="{{ $assetBase }}/images/may-nho.webp" width="300" height="116" alt="" aria-hidden="true" draggable="false" decoding="async" class="mayhen_invitation_arch_cloud_r">
                <p class="mayhen_invitation_save_date"><i aria-hidden="true"></i>Save the date<i aria-hidden="true"></i></p>
                <h1 class="mayhen_invitation_names"><span data-short-of="groom" data-short-words="1">{{ $groomShort }}</span><i>&amp;</i><span data-short-of="bride" data-short-words="1">{{ $brideShort }}</span></h1>
                <div class="mayhen_invitation_date_row">
                    <span data-sync-target="wedding_weekday">{{ $weddingWeekday }}</span>
                    <b data-sync-target="wedding_day">{{ $weddingDay }}</b>
                    <span>Tháng <span data-sync-target="wedding_month">{{ $weddingMonth }}</span> · <span data-sync-target="wedding_year">{{ $weddingYear }}</span></span>
                </div>
                <p class="mayhen_invitation_slogan" data-sync-target="slogan">{{ $slogan }}</p>
            </div>
        </header>

        <main class="mayhen_invitation_main">

            {{-- ================= 3. THÔNG TIN LỄ CƯỚI: SONG THÂN + LỄ THÀNH HÔN + TIỆC CƯỚI ================= --}}
            <section class="mayhen_invitation_rv mayhen_invitation_red mayhen_invitation_info_sec" data-mayhen-section="parents,groom_family,bride_family">
                <div class="mayhen_invitation_collar_box">
                    <i class="mayhen_invitation_collar_lattice" aria-hidden="true"></i>
                    <i class="mayhen_invitation_collar_lines" aria-hidden="true"></i>
                    <svg class="mayhen_invitation_collar" viewBox="0 0 390 330" preserveAspectRatio="none" aria-hidden="true">
                        <path class="mayhen_invitation_collar_fill" d="M0 22 C 26 64 40 96 74 110 C 104 122 112 140 120 162 C 128 190 136 208 158 224 C 176 238 188 252 195 276 C 202 252 214 238 232 224 C 254 208 262 190 270 162 C 278 140 286 122 316 110 C 350 96 364 64 390 22 L396 344 L-6 344 Z"></path>
                        <path class="mayhen_invitation_collar_cream_line" d="M0 22 C 26 64 40 96 74 110 C 104 122 112 140 120 162 C 128 190 136 208 158 224 C 176 238 188 252 195 276 C 202 252 214 238 232 224 C 254 208 262 190 270 162 C 278 140 286 122 316 110 C 350 96 364 64 390 22" transform="translate(0 7)"></path>
                        <path class="mayhen_invitation_collar_peach" d="M0 22 C 26 64 40 96 74 110 C 104 122 112 140 120 162 C 128 190 136 208 158 224 C 176 238 188 252 195 276 C 202 252 214 238 232 224 C 254 208 262 190 270 162 C 278 140 286 122 316 110 C 350 96 364 64 390 22"></path>
                    </svg>
                </div>
                <i class="mayhen_invitation_hy mayhen_invitation_ghost_hy mayhen_invitation_ghost_l" aria-hidden="true"></i>
                <i class="mayhen_invitation_hy mayhen_invitation_ghost_hy mayhen_invitation_ghost_r" aria-hidden="true"></i>
                <div class="mayhen_invitation_card">
                    <img src="{{ $assetBase }}/images/ren-tren.webp" width="600" height="321" alt="" aria-hidden="true" draggable="false" decoding="async" class="mayhen_invitation_lace_top">
                    <h2 class="mayhen_invitation_h">Thông tin lễ cưới</h2>
                    <div class="mayhen_invitation_parents">
                        <div>
                            <small>Nhà trai</small>
                            <span>Ông Bà</span>
                            <b data-sync-target="groom_father">{{ $groomFather }}</b>
                            <b data-sync-target="groom_mother">{{ $groomMother }}</b>
                            <span class="mayhen_invitation_family_addr" data-sync-target="groom_parents_address">{{ $groomParentsAddress }}</span>
                        </div>
                        <i aria-hidden="true"></i>
                        <div>
                            <small>Nhà gái</small>
                            <span>Ông Bà</span>
                            <b data-sync-target="bride_father">{{ $brideFather }}</b>
                            <b data-sync-target="bride_mother">{{ $brideMother }}</b>
                            <span class="mayhen_invitation_family_addr" data-sync-target="bride_parents_address">{{ $brideParentsAddress }}</span>
                        </div>
                    </div>
                    <p class="mayhen_invitation_inv">Trân trọng kính mời bạn đến chung vui cùng gia đình chúng tôi trong ngày trọng đại.</p>
                    <p class="mayhen_invitation_full_names" data-sync-target="couple_names"><span data-sync-target="groom_name">{{ $groomName }}</span><i>&amp;</i><span data-sync-target="bride_name">{{ $brideName }}</span></p>

                    {{-- Lễ vu quy (Nhà gái): chỉ hiện khi đã nhập giờ hoặc địa chỉ --}}
                    <div class="mayhen_invitation_ev_block" id="mayhenBrideCeremony" @if($brideCeremonyTime === '' && $brideCeremonyAddress === '') hidden @endif>
                        <h3>Lễ vu quy</h3>
                        <p class="mayhen_invitation_ev_venue">Tư gia nhà gái</p>
                        <p class="mayhen_invitation_caps">Vào lúc <span data-sync-target="ceremony_time">{{ $brideCeremonyTime }}</span> · <span data-sync-target="wedding_weekday">{{ $weddingWeekday }}</span></p>
                        <div class="mayhen_invitation_big_date"><b data-sync-target="wedding_day">{{ $weddingDay }}</b><span>Tháng <span data-sync-target="wedding_month">{{ $weddingMonth }}</span><br><span data-sync-target="wedding_year">{{ $weddingYear }}</span></span></div>
                        <p class="mayhen_invitation_lunar" data-sync-target="wedding_lunar_date">{{ $weddingLunar }}</p>
                        <p class="mayhen_invitation_addr" data-sync-target="ceremony_address">{{ $brideCeremonyAddress }}</p>
                        <i class="mayhen_invitation_hy mayhen_invitation_red_hy" aria-hidden="true"></i>
                    </div>

                    <div class="mayhen_invitation_ev_block">
                        <h3>Lễ thành hôn</h3>
                        <p class="mayhen_invitation_ev_venue">Tư gia nhà trai</p>
                        <p class="mayhen_invitation_caps">Vào lúc <span data-sync-target="ceremony_groom_time">{{ $groomCeremonyTime }}</span> · <span data-sync-target="wedding_weekday">{{ $weddingWeekday }}</span></p>
                        <div class="mayhen_invitation_big_date"><b data-sync-target="wedding_day">{{ $weddingDay }}</b><span>Tháng <span data-sync-target="wedding_month">{{ $weddingMonth }}</span><br><span data-sync-target="wedding_year">{{ $weddingYear }}</span></span></div>
                        <p class="mayhen_invitation_lunar" data-sync-target="wedding_lunar_date">{{ $weddingLunar }}</p>
                        <p class="mayhen_invitation_addr" data-sync-target="ceremony_groom_address">{{ $groomCeremonyAddress }}</p>
                    </div>
                    <i class="mayhen_invitation_hy mayhen_invitation_red_hy" aria-hidden="true"></i>
                    <div class="mayhen_invitation_ev_block">
                        <h3>Tiệc cưới</h3>
                        <p class="mayhen_invitation_ev_venue" data-sync-target="party_venue">{{ $partyVenue }}</p>
                        <p class="mayhen_invitation_caps">Vào lúc <span data-sync-target="party_time">{{ $partyTime }}</span> · <span data-sync-target="wedding_weekday">{{ $weddingWeekday }}</span></p>
                        <div class="mayhen_invitation_big_date"><b data-sync-target="wedding_day">{{ $weddingDay }}</b><span>Tháng <span data-sync-target="wedding_month">{{ $weddingMonth }}</span><br><span data-sync-target="wedding_year">{{ $weddingYear }}</span></span></div>
                        <p class="mayhen_invitation_lunar" data-sync-target="wedding_lunar_date">{{ $weddingLunar }}</p>
                        <p class="mayhen_invitation_addr" data-sync-target="event_party_address">{{ $partyAddress }}</p>
                    </div>
                    <img src="{{ $assetBase }}/images/ren-duoi.webp" width="600" height="212" alt="" aria-hidden="true" draggable="false" decoding="async" class="mayhen_invitation_lace_bot">
                </div>
            </section>

            {{-- ================= 4. SAVE THE DATE: BA KHUNG ẢNH + LỊCH THÁNG + ĐẾM NGƯỢC ================= --}}
            <section class="mayhen_invitation_rv mayhen_invitation_cream" data-mayhen-section="countdown_calendar">
                <i class="mayhen_invitation_lattice_red" aria-hidden="true"></i>
                <h2 class="mayhen_invitation_h_big">Save the date</h2>
                <div class="mayhen_invitation_trio">
                    @foreach ([[$weddingDay, '0.15s'], [$weddingMonth, '0.3s'], [$weddingYear, '0.45s']] as $ti => $tri)
                        <div class="mayhen_invitation_frame3" style="--d:{{ $tri[1] }}">
                            <div class="mayhen_invitation_fill mayhen_invitation_ph">
                                <img src="{{ $gallery[$ti] }}" alt="" loading="lazy" decoding="async" data-sync-target="gallery.{{ $ti }}">
                            </div>
                            <b data-sync-target="{{ ['wedding_day', 'wedding_month', 'wedding_year'][$ti] }}">{{ $tri[0] }}</b>
                        </div>
                    @endforeach
                </div>

                <div class="mayhen_invitation_cal">
                    <p class="mayhen_invitation_cal_head" data-sync-target="calendar_month_year">Tháng <span data-sync-target="wedding_month">{{ $weddingMonth }}</span> / <span data-sync-target="wedding_year">{{ $weddingYear }}</span></p>
                    <div class="mayhen_invitation_cal_grid mayhen_invitation_calendar_body" data-sync-target="wedding_calendar" role="grid" aria-label="Lịch tháng {{ $weddingMonth }} năm {{ $weddingYear }}, ngày cưới {{ $weddingDay }}">
                        @foreach (['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'] as $wd)
                            <span class="mayhen_invitation_cal_wd">{{ $wd }}</span>
                        @endforeach
                        @for ($i = 0; $i < $leadBlank; $i++)
                            <span><b></b></span>
                        @endfor
                        @for ($d = 1; $d <= $daysInMonth; $d++)
                            @if ($d === $selectedDay)
                                <span class="mayhen_invitation_cal_on mayhen_invitation_calendar_selected_day"><img src="{{ $assetBase }}/images/hy-tim.webp" width="240" height="239" alt="" aria-hidden="true" draggable="false" decoding="async" class="mayhen_invitation_cal_heart"><b>{{ $d }}</b></span>
                            @else
                                <span><b>{{ $d }}</b></span>
                            @endif
                        @endfor
                        @php $calTail = (7 - (($leadBlank + $daysInMonth) % 7)) % 7; @endphp
                        @for ($i = 0; $i < $calTail; $i++)
                            <span><b></b></span>
                        @endfor
                    </div>
                </div>
                <a class="mayhen_invitation_link" id="mayhenGoogleCalendarLink" href="{{ $googleCalendarUrl }}" target="_blank" rel="noopener noreferrer">Thêm vào lịch</a>

                <div class="mayhen_invitation_mahjong" data-countdown="{{ $countdownIso }}">
                    <p class="mayhen_invitation_h">Cùng đếm ngược</p>
                    <div class="mayhen_invitation_tiles" role="timer" aria-label="Đếm ngược đến ngày cưới">
                        <div class="mayhen_invitation_tile"><b class="mayhen_invitation_cd_day" data-sync-target="countdown_day">--</b><small>Ngày</small></div>
                        <div class="mayhen_invitation_tile"><b class="mayhen_invitation_cd_hour" data-sync-target="countdown_hour">--</b><small>Giờ</small></div>
                        <div class="mayhen_invitation_tile"><b class="mayhen_invitation_cd_min" data-sync-target="countdown_min">--</b><small>Phút</small></div>
                        <div class="mayhen_invitation_tile"><b class="mayhen_invitation_cd_sec" data-sync-target="countdown_sec">--</b><small>Giây</small></div>
                    </div>
                </div>
            </section>

            {{-- ================= 2. LỜI NGỎ & CHUYỆN TÌNH YÊU (bổ sung theo chuẩn 10 section) ================= --}}
            <section class="mayhen_invitation_rv mayhen_invitation_cream mayhen_invitation_story" data-mayhen-section="story">
                <i class="mayhen_invitation_lattice_red" aria-hidden="true"></i>
                <h2 class="mayhen_invitation_h_big" data-sync-target="story_title">{{ $storyTitle }}</h2>
                <p class="mayhen_invitation_story_sub" data-sync-target="story_subtitle">{{ $storySubtitle }}</p>
                <div class="mayhen_invitation_story_arch">
                    <div class="mayhen_invitation_ph"><img src="{{ $saveDatePhoto }}" alt="Ảnh kỷ niệm {{ $groomShort }} &amp; {{ $brideShort }}" loading="lazy" decoding="async" data-sync-target="save_date_photo_url"></div>
                </div>
                <p class="mayhen_invitation_story_quote" data-sync-target="couple_quote">{{ $coupleQuote }}</p>
                <p class="mayhen_invitation_story_text" data-sync-target="story_content">{{ $storyContent }}</p>
            </section>

            {{-- ================= 5. CÔ DÂU & CHÚ RỂ ================= --}}
            <section class="mayhen_invitation_rv mayhen_invitation_red mayhen_invitation_couple" data-mayhen-section="couple">
                <i class="mayhen_invitation_lattice_gold" aria-hidden="true"></i>
                <h2 class="mayhen_invitation_h_gold">Cô dâu &amp; chú rể</h2>
                <img src="{{ $assetBase }}/images/co-dau-chu-re.webp" width="420" height="400" alt="" aria-hidden="true" draggable="false" decoding="async" class="mayhen_invitation_couple_cut">
                <div class="mayhen_invitation_pair2">
                    @foreach ([['groom', 'Chú rể', $groomPhoto, $groomShort, $groomBio, 'groom_photo_url', 'groom_bio', ''], ['bride', 'Cô dâu', $bridePhoto, $brideShort, $brideBio, 'bride_photo_url', 'bride_bio', 'mayhen_invitation_person_r']] as $idx => $p)
                        @if ($idx === 1)
                            <span class="mayhen_invitation_pair_amp" aria-hidden="true">&amp;</span>
                        @endif
                        <div class="mayhen_invitation_person {{ $p[7] }}">
                            <div class="mayhen_invitation_bloom">
                                <div class="mayhen_invitation_bloom_photo">
                                    <div class="mayhen_invitation_fill mayhen_invitation_ph"><img src="{{ $p[2] }}" alt="{{ $p[1] }} {{ $p[3] }}" loading="lazy" decoding="async" data-sync-target="{{ $p[5] }}"></div>
                                </div>
                                <svg class="mayhen_invitation_bloom_svg" viewBox="0 0 200 200" aria-hidden="true">
                                    <path d="M100.00 12.00 Q112.40 5.81 122.78 15.00 Q136.35 12.23 144.00 23.79 Q157.83 24.63 162.23 37.77 Q175.37 42.17 176.21 56.00 Q187.77 63.65 185.00 77.22 Q194.19 87.60 188.00 100.00 Q194.19 112.40 185.00 122.78 Q187.77 136.35 176.21 144.00 Q175.37 157.83 162.23 162.23 Q157.83 175.37 144.00 176.21 Q136.35 187.77 122.78 185.00 Q112.40 194.19 100.00 188.00 Q87.60 194.19 77.22 185.00 Q63.65 187.77 56.00 176.21 Q42.17 175.37 37.77 162.23 Q24.63 157.83 23.79 144.00 Q12.23 136.35 15.00 122.78 Q5.81 112.40 12.00 100.00 Q5.81 87.60 15.00 77.22 Q12.23 63.65 23.79 56.00 Q24.63 42.17 37.77 37.77 Q42.17 24.63 56.00 23.79 Q63.65 12.23 77.22 15.00 Q87.60 5.81 100.00 12.00Z" class="mayhen_invitation_bloom_line"></path>
                                    <circle cx="100" cy="100" r="80" class="mayhen_invitation_bloom_ring"></circle>
                                    <circle cx="100" cy="100" r="85" class="mayhen_invitation_bloom_dots"></circle>
                                    <g class="mayhen_invitation_bloom_orn"><path d="M100 2 l4 6 -4 6 -4 -6z"></path><path d="M100 186 l4 6 -4 6 -4 -6z"></path><path d="M86 9 q7 -4 10 2 M114 9 q-7 -4 -10 2 M86 191 q7 4 10 -2 M114 191 q-7 4 -10 -2"></path></g>
                                </svg>
                            </div>
                            <p class="mayhen_invitation_p_role">{{ $p[1] }}</p>
                            <p class="mayhen_invitation_p_name" data-short-of="{{ $p[0] }}" data-short-words="1">{{ $p[3] }}</p>
                            <p class="mayhen_invitation_person_bio" data-sync-target="{{ $p[6] }}">{{ $p[4] }}</p>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- ================= 6. ALBUM ẢNH 3D (10 ẢNH) ================= --}}
            <section class="mayhen_invitation_rv mayhen_invitation_red mayhen_invitation_album" data-mayhen-section="album,gallery">
                <i class="mayhen_invitation_lattice_gold" aria-hidden="true"></i>
                <img src="{{ $assetBase }}/images/may-lon.webp" width="520" height="224" alt="" aria-hidden="true" draggable="false" decoding="async" class="mayhen_invitation_album_cloud_l">
                <img src="{{ $assetBase }}/images/may-nho.webp" width="300" height="116" alt="" aria-hidden="true" draggable="false" decoding="async" class="mayhen_invitation_album_cloud_r">
                <h2 class="mayhen_invitation_h_gold">Album ảnh</h2>
                <div class="mayhen_invitation_car mayhen_invitation_gallery" id="mayhenAlbum" data-total="10">
                    <div class="mayhen_invitation_car_stage">
                        @foreach ($gallery as $gi => $gUrl)
                            @php $pos = $carPos($gi, 0, 10); @endphp
                            <button type="button" class="mayhen_invitation_car_item mayhen_invitation_gallery_item" data-index="{{ $gi }}" data-lightbox-src="{{ $gUrl }}"
                                    style="--x:{{ $pos['x'] }}px;--z:{{ $pos['z'] }}px;--ry:{{ $pos['ry'] }}deg;z-index:{{ $pos['zi'] }};opacity:{{ $pos['op'] }};{{ $pos['hidden'] ? 'pointer-events:none;' : '' }}"
                                    aria-label="{{ $pos['center'] ? 'Mở ảnh ' . ($gi + 1) : 'Chuyển tới ảnh ' . ($gi + 1) }}"
                                    @if($pos['hidden']) aria-hidden="true" tabindex="-1" @endif>
                                <div class="mayhen_invitation_fill mayhen_invitation_ph"><img src="{{ $gUrl }}" alt="Ảnh album {{ $gi + 1 }}" loading="lazy" decoding="async" data-sync-target="gallery.{{ $gi }}"></div>
                            </button>
                        @endforeach
                    </div>
                    <button type="button" class="mayhen_invitation_car_nav mayhen_invitation_car_prev" aria-label="Ảnh trước">‹</button>
                    <button type="button" class="mayhen_invitation_car_nav mayhen_invitation_car_next" aria-label="Ảnh sau">›</button>
                    <p class="mayhen_invitation_count" id="mayhenAlbumCount">1 / 10</p>
                </div>
            </section>

            {{-- ================= 7. THÔNG TIN TIỆC CƯỚI + BẢN ĐỒ + DRESS CODE ================= --}}
            <section class="mayhen_invitation_rv mayhen_invitation_cream" id="mayhenEvents" data-mayhen-section="events">
                <i class="mayhen_invitation_lattice_red" aria-hidden="true"></i>
                <div class="mayhen_invitation_gate_card">
                    <h2 class="mayhen_invitation_h">Thông tin tiệc cưới</h2>
                    <p class="mayhen_invitation_caps">Tiệc cưới sẽ diễn ra vào lúc:</p>
                    <p class="mayhen_invitation_time" data-sync-target="party_time">{{ $partyTime }}</p>
                    <div class="mayhen_invitation_date_row">
                        <span data-sync-target="wedding_weekday">{{ $weddingWeekday }}</span>
                        <b data-sync-target="wedding_day">{{ $weddingDay }}</b>
                        <span>Tháng <span data-sync-target="wedding_month">{{ $weddingMonth }}</span> · <span data-sync-target="wedding_year">{{ $weddingYear }}</span></span>
                    </div>
                    <p class="mayhen_invitation_lunar" data-sync-target="wedding_lunar_date">{{ $weddingLunar }}</p>
                    <div class="mayhen_invitation_twin">
                        <span><small>Đón khách</small><b>{{ $welcomeTime }}</b></span>
                        <i aria-hidden="true"></i>
                        <span><small>Khai tiệc</small><b data-sync-target="party_time">{{ $partyTime }}</b></span>
                    </div>
                    <a class="mayhen_invitation_btn" href="#mayhenRsvpSection">Xác nhận tham dự</a>
                    <p class="mayhen_invitation_caps">Tiệc cưới sẽ tổ chức tại</p>
                    <p class="mayhen_invitation_venue" data-sync-target="party_venue">{{ $partyVenue }}</p>
                    <p class="mayhen_invitation_addr" data-sync-target="event_party_address">{{ $partyAddress }}</p>
                    <div class="mayhen_invitation_map_wrap">
                        <div class="mayhen_invitation_map mayhen_invitation_map_art" role="img" aria-label="Bản đồ chỉ đường đến {{ $partyVenue }}">
                            <span class="mayhen_invitation_map_label">Bản đồ</span>
                        </div>
                        <img src="{{ $assetBase }}/images/may-nho.webp" width="300" height="116" alt="" aria-hidden="true" draggable="false" decoding="async" class="mayhen_invitation_map_cloud_l">
                        <img src="{{ $assetBase }}/images/may-nho.webp" width="300" height="116" alt="" aria-hidden="true" draggable="false" decoding="async" class="mayhen_invitation_map_cloud_r">
                    </div>
                    <a class="mayhen_invitation_link" id="mayhenPartyMapLink" href="{{ $partyMapUrl }}" target="_blank" rel="noopener noreferrer" data-sync-target="event_party_map_link">Chỉ đường →</a>

                    @if (!$isCuratedSeven)
                    <div data-mayhen-section="dresscode">
                        <p class="mayhen_invitation_caps">Dress code</p>
                        <div class="mayhen_invitation_dc mayhen_invitation_dresscode">
                            <div class="mayhen_invitation_lx_swatches mayhen_invitation_dresscode_swatches" data-sync-target="dresscode_colors">
                                @foreach ($dressList as $hex)
                                    @php $hexUp = strtoupper($hex); @endphp
                                    <span title="{{ $dressNames[$hexUp] ?? $hexUp }}"><i style="background:{{ $hex }}"></i><small>{{ $dressNames[$hexUp] ?? $hexUp }}</small></span>
                                @endforeach
                            </div>
                            <p data-sync-target="dresscode_note">{{ $dressNote }}</p>
                        </div>
                    </div>
                    @endif
                </div>
            </section>

            {{-- ================= 8. LỊCH TRÌNH NGÀY CƯỚI ================= --}}
            <section class="mayhen_invitation_rv mayhen_invitation_red mayhen_invitation_prog_sec" data-mayhen-section="timeline">
                <i class="mayhen_invitation_lattice_gold" aria-hidden="true"></i>
                <h2 class="mayhen_invitation_h_gold">Lịch trình ngày cưới</h2>
                <ol class="mayhen_invitation_thread">
                    @foreach ($timelineItems as $ti => $item)
                        @php
                            $tTime = is_array($item) ? ($item['time'] ?? '') : '';
                            $tTitle = is_array($item) ? ($item['title'] ?? '') : '';
                            $tDesc = is_array($item) ? ($item['desc'] ?? '') : '';
                        @endphp
                        <li class="{{ $ti % 2 === 0 ? 'mayhen_invitation_t_l' : 'mayhen_invitation_t_r' }}" style="--d:{{ number_format(0.35 + 0.18 * $ti, 2) }}s">
                            <time data-sync-target="timeline.{{ $ti }}.time">{{ $tTime }}</time>
                            <span class="mayhen_invitation_knot"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><g fill="none" stroke="#D9AD55" stroke-width="1.6" stroke-linejoin="round"><path d="M12 2.5l4.5 4.5-4.5 4.5-4.5-4.5z"></path><path d="M12 11.5l4.5 4.5-4.5 4.5-4.5-4.5z"></path><path d="M7.5 7l-4.5 4.5 4.5 4.5M16.5 7l4.5 4.5-4.5 4.5"></path></g></svg></span>
                            <span class="mayhen_invitation_t_text"><b data-sync-target="timeline.{{ $ti }}.title">{{ $tTitle }}</b>@if($tDesc !== '')<small data-sync-target="timeline.{{ $ti }}.desc">{{ $tDesc }}</small>@endif</span>
                        </li>
                    @endforeach
                </ol>
            </section>

            {{-- ================= 9. XÁC NHẬN THAM DỰ (RSVP) — nền giấy thuần, không ảnh người ================= --}}
            <section class="mayhen_invitation_cream" id="mayhenRsvpSection" data-mayhen-section="ending,rsvp">
                <i class="mayhen_invitation_lattice_red" aria-hidden="true"></i>
                <div class="mayhen_invitation_rv mayhen_invitation_form_card">
                    <img src="{{ $assetBase }}/images/sap-vang.webp" width="300" height="292" alt="" aria-hidden="true" draggable="false" decoding="async" class="mayhen_invitation_form_seal">
                    <img src="{{ $assetBase }}/images/hy-tim.webp" width="240" height="239" alt="" aria-hidden="true" draggable="false" decoding="async" class="mayhen_invitation_form_hy">
                    <h2 class="mayhen_invitation_h">Xác nhận tham dự</h2>
                    @if ($isRsvpClosed)
                        <p class="mayhen_invitation_form_closed">{{ $rsvpClosedNotice }}</p>
                    @else
                        <form class="mayhen_invitation_lx_form" id="mayhenRsvpForm" novalidate>
                            @if ($rsvpDeadline !== '')
                                <p class="mayhen_invitation_lx_note">Vui lòng phản hồi trước ngày <span data-sync-target="rsvp_deadline">{{ $rsvpDeadline }}</span></p>
                            @endif
                            <label>Họ và tên
                                <input type="text" id="mayhenRsvpName" name="guest_name" maxlength="100" autocomplete="name" placeholder="Ví dụ: Minh Phạm" value="{{ $isGenericGuest ? '' : $guestName }}" required>
                            </label>
                            <div class="mayhen_invitation_lx_choice" role="radiogroup" aria-label="Bạn có tham dự không">
                                <label class="is-on"><input type="radio" name="attending_status" value="attending" checked>Sẽ tham dự</label>
                                <label><input type="radio" name="attending_status" value="declined">Tiếc quá</label>
                            </div>
                            <div class="mayhen_invitation_two_cols" id="mayhenRsvpCounts">
                                <label>Người lớn
                                    <input type="number" id="mayhenRsvpAdults" name="adults_count" min="0" max="10" inputmode="numeric" value="1">
                                </label>
                                <label>Trẻ em
                                    <input type="number" id="mayhenRsvpChildren" name="children_count" min="0" max="10" inputmode="numeric" value="0">
                                </label>
                            </div>
                            <label>Lời nhắn
                                <textarea id="mayhenRsvpWishes" name="wishes" rows="2" maxlength="1000" placeholder="Ăn chay, đi cùng em bé, hay một lời chúc nhỏ…"></textarea>
                            </label>
                            <button type="submit" class="mayhen_invitation_lx_btn mayhen_invitation_lx_submit" id="mayhenRsvpSubmit">Gửi xác nhận</button>
                            <p class="mayhen_invitation_lx_msg" id="mayhenRsvpStatus" role="status" aria-live="polite"></p>
                        </form>
                    @endif
                </div>
            </section>

            {{-- ================= SỔ KÝ TÊN ĐIỆN TỬ (Canvas) ================= --}}
            <section class="mayhen_invitation_cream mayhen_invitation_book_sec" data-mayhen-section="ending,signature">
                <div class="mayhen_invitation_rv mayhen_invitation_form_card">
                    <img src="{{ $assetBase }}/images/hy-tim.webp" width="240" height="239" alt="" aria-hidden="true" draggable="false" decoding="async" class="mayhen_invitation_form_hy">
                    <h2 class="mayhen_invitation_h">Sổ ký tên</h2>
                    <p class="mayhen_invitation_script">Lưu lại nét bút kỷ niệm</p>
                    <div class="mayhen_invitation_lx_form" id="mayhenSignatureForm">
                        <label>Tên người ký
                            <input type="text" id="mayhenSignatureName" maxlength="100" autocomplete="name" placeholder="Nhập tên của bạn" value="{{ $isGenericGuest ? '' : $guestName }}">
                        </label>
                        <div class="mayhen_invitation_sign_box" id="mayhenSignatureBox">
                            <canvas class="mayhen_invitation_sign_canvas" id="mayhenSignatureCanvas" aria-label="Khung ký tên bằng tay"></canvas>
                            <span class="mayhen_invitation_sign_hint" aria-hidden="true">Ký tên tại đây</span>
                        </div>
                        <div class="mayhen_invitation_sign_actions">
                            <button type="button" class="mayhen_invitation_lx_btn mayhen_invitation_lx_ghost" id="mayhenSignatureClear">Xóa</button>
                            <button type="button" class="mayhen_invitation_lx_btn mayhen_invitation_lx_ghost" id="mayhenSignaturePreview">Xem trước</button>
                            <button type="button" class="mayhen_invitation_lx_btn" id="mayhenSignatureSave">Lưu</button>
                        </div>
                        <div class="mayhen_invitation_sign_preview" id="mayhenSignaturePreviewBox" hidden>
                            <img id="mayhenSignaturePreviewImg" alt="Xem trước chữ ký">
                            <a id="mayhenSignatureDownload" download="chu-ky.png" href="#">Tải ảnh PNG</a>
                        </div>
                        <p class="mayhen_invitation_lx_msg" id="mayhenSignatureStatus" role="status" aria-live="polite"></p>
                    </div>
                </div>
            </section>

            {{-- ================= SỔ LƯU BÚT ================= --}}
            <section class="mayhen_invitation_cream mayhen_invitation_book_sec" data-mayhen-section="ending,wishes">
                <div class="mayhen_invitation_rv mayhen_invitation_form_card">
                    <h2 class="mayhen_invitation_h">Sổ lưu bút</h2>
                    <p class="mayhen_invitation_script">Gửi lời chúc tới hai bạn</p>
                    <div class="mayhen_invitation_lx_book">
                        <div class="mayhen_invitation_lx_wishes_frame">
                            <ul class="mayhen_invitation_lx_wishes" id="mayhenWishList">
                                @forelse ($wishItems as $wish)
                                    <li>
                                        <p>{{ $wish->message }}</p>
                                        <b>{{ $wish->name }}</b>
                                        @if (!empty($wish->reply))
                                            <p class="mayhen_invitation_wish_reply">Cô dâu &amp; Chú rể: {{ $wish->reply }}</p>
                                        @endif
                                    </li>
                                @empty
                                    <li class="mayhen_invitation_wish_empty"><p>Hãy là người đầu tiên gửi lời chúc đến đôi uyên ương.</p></li>
                                @endforelse
                            </ul>
                        </div>
                        <button type="button" class="mayhen_invitation_lx_btn mayhen_invitation_lx_write" id="mayhenWishOpen">
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16zM13.5 6.5l4 4"></path></svg>Viết lời chúc
                        </button>
                    </div>
                </div>
            </section>

            {{-- ================= 10. HỘP QUÀ MỪNG & VIETQR ================= --}}
            @if (!$isCuratedSeven)
            <section class="mayhen_invitation_rv mayhen_invitation_red" id="gift" data-mayhen-section="gift">
                <i class="mayhen_invitation_lattice_gold" aria-hidden="true"></i>
                <h2 class="mayhen_invitation_h_gold">Hộp quà mừng</h2>
                <div class="mayhen_invitation_gift_stage {{ $isEmbed ? 'mayhen_invitation_gift_on' : '' }}" id="mayhenGiftStage">
                    @foreach ([['groom', 'mayhen_invitation_env_l', 'Chú rể', $qrGroomUrl, $groomBankName, $groomBankAccount, $groomAccountName, 'qr_groom_image', 'groom_bank_name', 'groom_bank_account', 'groom_account_name', $groomShort], ['bride', 'mayhen_invitation_env_r', 'Cô dâu', $qrBrideUrl, $brideBankName, $brideBankAccount, $brideAccountName, 'qr_bride_image', 'bride_bank_name', 'bride_bank_account', 'bride_account_name', $brideShort]] as $g)
                        <figure class="mayhen_invitation_env {{ $g[1] }}" aria-hidden="{{ $isEmbed ? 'false' : 'true' }}">
                            <span class="mayhen_invitation_env_flap" aria-hidden="true"></span>
                            <span class="mayhen_invitation_env_qr"><img src="{{ $g[3] }}" alt="Mã QR mừng cưới {{ $g[2] }} {{ $g[11] }}" width="110" height="110" loading="lazy" decoding="async" data-sync-target="{{ $g[7] }}"></span>
                            <figcaption>
                                <b>{{ $g[2] }}</b>
                                <small><span data-sync-target="{{ $g[8] }}">{{ $g[4] }}</span> · <span class="mayhen_invitation_env_acc" data-sync-target="{{ $g[9] }}">{{ $g[5] }}</span></small>
                                <small data-sync-target="{{ $g[10] }}">{{ $g[6] }}</small>
                                <button type="button" class="mayhen_invitation_env_copy" data-copy-account>Sao chép STK</button>
                            </figcaption>
                        </figure>
                    @endforeach
                    <button type="button" class="mayhen_invitation_lixi" id="mayhenGiftToggle" aria-expanded="{{ $isEmbed ? 'true' : 'false' }}" aria-label="Mở hộp quà mừng cưới">
                        <img src="{{ $assetBase }}/images/li-xi.webp" width="250" height="520" alt="" aria-hidden="true" draggable="false" decoding="async" class="mayhen_invitation_lixi_img">
                        <i class="mayhen_invitation_star" aria-hidden="true">✦</i><i class="mayhen_invitation_star" aria-hidden="true">✦</i><i class="mayhen_invitation_star" aria-hidden="true">✦</i><i class="mayhen_invitation_star" aria-hidden="true">✦</i>
                    </button>
                </div>
                <p class="mayhen_invitation_gold_note">Nhấn để mở</p>
            </section>
            @endif
        </main>

        {{-- ================= LỜI CẢM ƠN KẾT THIỆP ================= --}}
        @if (!$isCuratedSeven)
        <section class="mayhen_invitation_rv mayhen_invitation_red mayhen_invitation_thanks" data-mayhen-section="ending,thanks">
            <i class="mayhen_invitation_lattice_gold" aria-hidden="true"></i>
            <span class="mayhen_invitation_cracker mayhen_invitation_crack_l mayhen_invitation_crack_thanks" aria-hidden="true"><img src="{{ $assetBase }}/images/phao.webp" width="163" height="520" alt="" aria-hidden="true" draggable="false" decoding="async" class="mayhen_invitation_crack_img"></span>
            <span class="mayhen_invitation_cracker mayhen_invitation_crack_r mayhen_invitation_crack_thanks" aria-hidden="true"><img src="{{ $assetBase }}/images/phao.webp" width="163" height="520" alt="" aria-hidden="true" draggable="false" decoding="async" class="mayhen_invitation_crack_img"></span>
            <div class="mayhen_invitation_thanks_photo"><div class="mayhen_invitation_fill mayhen_invitation_ph"><img src="{{ $footerPhoto }}" alt="" loading="lazy" decoding="async" data-sync-target="footer_photo_url"></div></div>
            <img src="{{ $assetBase }}/images/co-dau-chu-re.webp" width="420" height="400" alt="" aria-hidden="true" draggable="false" decoding="async" class="mayhen_invitation_thanks_cut">
            <h2 class="mayhen_invitation_thanks_title" data-sync-target="thank_you_title">{{ $thankTitle }}</h2>
            <p class="mayhen_invitation_thanks_text" data-sync-target="thank_you_quote">{{ $thankQuote }}</p>
            <p class="mayhen_invitation_thanks_names"><span data-short-of="groom" data-short-words="1">{{ $groomShort }}</span> &amp; <span data-short-of="bride" data-short-words="1">{{ $brideShort }}</span></p>
            <p class="mayhen_invitation_brand">♡ {{ $invBrandName }}</p>
            <i class="mayhen_invitation_wave_band" aria-hidden="true"></i>
        </section>
        @else
        <section class="mayhen_invitation_rv mayhen_invitation_red mayhen_invitation_thanks" data-mayhen-section="ending,thanks">
            <i class="mayhen_invitation_lattice_gold" aria-hidden="true"></i>
            <h2 class="mayhen_invitation_thanks_title" data-sync-target="thank_you_title">{{ $thankTitle }}</h2>
            <p class="mayhen_invitation_thanks_text" data-sync-target="thank_you_quote">{{ $thankQuote }}</p>
            <i class="mayhen_invitation_wave_band" aria-hidden="true"></i>
        </section>
        @endif

        {{-- Dock nhạc + về đầu thiệp --}}
        <div class="mayhen_invitation_dk" style="--dk-bg:#6E0A12;--dk-fg:#F3D58F;--dk-ring:#D9AD55;--dk-shape:50%;--dk-border:1.5px solid #D9AD55">
            <div class="mayhen_invitation_dk_in">
                <button type="button" class="mayhen_invitation_dk_btn mayhen_invitation_dk_music" id="mayhenMusicBtn" aria-pressed="false" aria-label="Bật nhạc nền" title="Canon in D · Pachelbel">
                    <span class="mayhen_invitation_dk_disc" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M9 18V5l11-2v13"></path><circle cx="6" cy="18" r="3"></circle><circle cx="17" cy="16" r="3"></circle></svg></span>
                    <span class="mayhen_invitation_dk_eq" aria-hidden="true"><i></i><i></i><i></i></span>
                    <span class="mayhen_invitation_dk_slash" aria-hidden="true"></span>
                </button>
                <button type="button" class="mayhen_invitation_dk_btn mayhen_invitation_dk_top" id="mayhenTopBtn" aria-label="Lên đầu thiệp" tabindex="-1">
                    <svg class="mayhen_invitation_dk_ring" viewBox="0 0 60 60" aria-hidden="true"><circle cx="30" cy="30" r="26" fill="none" stroke="var(--dk-ring)" stroke-opacity=".25" stroke-width="2"></circle><circle id="mayhenTopRing" cx="30" cy="30" r="26" fill="none" stroke="var(--dk-ring)" stroke-width="2" stroke-linecap="round" stroke-dasharray="163.36" stroke-dashoffset="163.36" transform="rotate(-90 30 30)"></circle></svg>
                    <svg width="26" height="26" viewBox="0 0 24 24" aria-hidden="true"><text x="12" y="13.5" text-anchor="middle" font-size="9" fill="#F3D58F" font-family="serif">囍</text><path d="M8.5 18.5l3.5-2.6 3.5 2.6" stroke="#F3D58F" stroke-width="1.5" fill="none" stroke-linecap="round"></path></svg>
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('modals')
    {{-- Bottom sheet viết lời chúc --}}
    <div class="mayhen_invitation_sheet" id="mayhenWishSheet" role="dialog" aria-modal="true" aria-labelledby="mayhenWishTitle" aria-hidden="true">
        <button type="button" class="mayhen_invitation_sheet_bg" data-sheet-close aria-label="Đóng"></button>
        <div class="mayhen_invitation_sheet_panel">
            <button type="button" class="mayhen_invitation_sheet_x" data-sheet-close aria-label="Đóng">✕</button>
            <h3 class="mayhen_invitation_sheet_title" id="mayhenWishTitle">Viết lời chúc</h3>
            <form class="mayhen_invitation_lx_form" id="mayhenWishForm" novalidate>
                <label>Tên của bạn
                    <input type="text" id="mayhenWishName" name="name" maxlength="100" autocomplete="name" placeholder="Ví dụ: Minh Phạm" value="{{ $isGenericGuest ? '' : $guestName }}" required>
                </label>
                <label>Lời chúc
                    <textarea id="mayhenWishMessage" name="message" rows="4" maxlength="1000" placeholder="Gửi vài dòng yêu thương đến đôi uyên ương…" required></textarea>
                </label>
                <button type="submit" class="mayhen_invitation_lx_btn mayhen_invitation_lx_submit" id="mayhenWishSubmit">Gửi lời chúc</button>
                <p class="mayhen_invitation_lx_msg" id="mayhenWishStatus" role="status" aria-live="polite"></p>
            </form>
        </div>
    </div>

    {{-- Lightbox album --}}
    <div class="mayhen_invitation_lightbox" id="mayhenLightbox" role="dialog" aria-modal="true" aria-label="Xem ảnh album" aria-hidden="true">
        <button type="button" class="mayhen_invitation_lightbox_btn mayhen_invitation_lightbox_close" data-lightbox-close aria-label="Đóng">✕</button>
        <button type="button" class="mayhen_invitation_lightbox_btn mayhen_invitation_lightbox_prev" data-lightbox-prev aria-label="Ảnh trước">‹</button>
        <img class="mayhen_invitation_lightbox_img" id="mayhenLightboxImg" alt="Ảnh cưới phóng to">
        <button type="button" class="mayhen_invitation_lightbox_btn mayhen_invitation_lightbox_next" data-lightbox-next aria-label="Ảnh sau">›</button>
        <p class="mayhen_invitation_lightbox_count" id="mayhenLightboxCount"></p>
    </div>
@endsection

@push('scripts')
    <script type="module" src="{{ route('templates.asset.direct', ['slug' => $slug, 'path' => 'script.js']) }}?v={{ $jsVersion }}"></script>
@endpush
