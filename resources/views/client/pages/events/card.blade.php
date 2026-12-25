@php
    $brandName = \App\Models\PlatformSetting::getBrandName();
    $inv = $demoInvitation;
    $custom = is_array($inv->custom_data) ? $inv->custom_data : [];
    $envColor = $custom['envelope_color'] ?? ($template['envelope_color'] ?? 'crimson-red');
    $envLiner = $custom['envelope_liner'] ?? ($template['envelope_liner'] ?? 'gold-foil');
    $cardBorder = $custom['card_border'] ?? ($template['card_border'] ?? 'gold-double');
    $artworkMotif = $custom['artwork_motif'] ?? ($template['artwork_motif'] ?? 'tet-blossom');
    $backdrop = $custom['backdrop'] ?? ($template['backdrop'] ?? 'silk-cream');
    $envelopeBackImg = $template['envelope_back_img'] ?? null;
    $backdropImg = $template['backdrop_img'] ?? null;
    $fontStyle = $custom['font_style'] ?? 'serif';
    $showDatetimeVenue = array_key_exists('show_datetime_venue', $custom) ? (bool) $custom['show_datetime_venue'] : true;
    $rsvpQuestion = $custom['rsvp_question'] ?? '';
    $customPhotoData = $custom['custom_photo_data'] ?? '';

    $eventDateCarbon = $inv->event_date ? \Illuminate\Support\Carbon::parse($inv->event_date, 'Asia/Ho_Chi_Minh') : now('Asia/Ho_Chi_Minh')->addDays(15);
    $eventDateDisplay = $eventDateCarbon->format('d . m . Y');
    $partyTimeClean = preg_match('/^\d{2}:\d{2}$/', (string) ($inv->party_time ?? '')) ? $inv->party_time : '18:00';
    $gcalStart = \Illuminate\Support\Carbon::parse($eventDateCarbon->format('Y-m-d') . ' ' . $partyTimeClean, 'Asia/Ho_Chi_Minh')->utc()->format('Ymd\THis\Z');
    $gcalEnd = \Illuminate\Support\Carbon::parse($eventDateCarbon->format('Y-m-d') . ' ' . $partyTimeClean, 'Asia/Ho_Chi_Minh')->addHours(3)->utc()->format('Ymd\THis\Z');
    $googleCalendarUrl = 'https://calendar.google.com/calendar/render?action=TEMPLATE'
        . '&text=' . urlencode(trim(($inv->event_badge ? $inv->event_badge . ': ' : '') . $inv->host_name))
        . '&dates=' . $gcalStart . '/' . $gcalEnd
        . '&details=' . urlencode((string) $inv->invitation_message)
        . '&location=' . urlencode(trim($inv->venue_name . ($inv->venue_address ? ', ' . $inv->venue_address : '')));
    $giftHeading = $category['field_labels']['gift_title'] ?? 'Phong Bao Lì Xì & Mừng Quà (VietQR)';
    $shareUrl = url()->current();
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $inv->title }} | {{ $brandName }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit($inv->invitation_message, 155) }}">
    <meta property="og:type" content="article">
    <meta property="og:title" content="{{ $inv->title }} — Trân Trọng Gửi Tới {{ $guestName }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit($inv->invitation_message, 155) }}">
    @if(!empty($isDemoPreview))
        <meta name="robots" content="noindex, follow">
    @else
        <meta name="robots" content="noindex, nofollow">
    @endif
    @include('client.components.favicon')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/common/tokens.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/common/invitation-fonts-v3.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/event-invitations.css') }}">
</head>
<body style="margin: 0; padding: 0;">

<div class="mayhen_event_card_page mayhen_event_single_screen_mode mayhen_event_palette_{{ $inv->color_palette ?: 'ruby' }} mayhen_event_env_{{ $envColor }} mayhen_event_backdrop_{{ $backdrop }} mayhen_event_font_{{ $fontStyle }}"
     id="mayhenEventPreviewRoot"
     data-event-motif="{{ $artworkMotif }}"
     data-event-share-title="{{ $inv->title }}"
     data-event-share-url="{{ $shareUrl }}"
     @if(!empty($backdropImg)) style="background-image: url('{{ asset($backdropImg) }}'); background-size: cover; background-position: center;" @endif>

    {{-- Lớp hiệu ứng hạt/hoa/ánh sao rơi 60fps GPU theo chủ đề sự kiện --}}
    <div class="mayhen_event_ambient_layer" id="mayhenEventAmbientLayer" aria-hidden="true"></div>

    {{-- Toast thông báo thao tác nhanh (Copy STK / Copy Link / Chế độ đọc) --}}
    <div class="mayhen_event_floating_toast" id="mayhenEventFloatingToast" role="status" aria-live="polite"></div>

    {{-- Thanh điều hướng 1 hàng gọn đẹp trên cùng khi khách đang xem mẫu Demo --}}
    @if(!empty($isDemoPreview) && empty($isEmbed))
        <header class="mayhen_event_card_topbar" aria-label="Điều hướng nhanh mẫu thiệp sự kiện">
            <div class="mayhen_event_topbar_left">
                <a href="{{ route('event_invitations.category', $template['category_slug']) }}"
                   class="mayhen_event_topbar_icon_btn"
                   title="Quay lại danh mục {{ $category['short_name'] ?? '' }}"
                   aria-label="Quay lại danh mục">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="19" y1="12" x2="5" y2="12"></line>
                        <polyline points="12 19 5 12 12 5"></polyline>
                    </svg>
                    <span class="mayhen_event_topbar_back_label">Danh mục</span>
                </a>
                <span class="mayhen_event_topbar_title">{{ $template['name'] }}</span>
            </div>

            <div class="mayhen_event_topbar_actions">
                <button type="button"
                        class="mayhen_event_topbar_icon_btn"
                        data-event-toggle-envelope
                        title="Xem lại hiệu ứng mở phong bì & rút thiệp"
                        aria-label="Xem lại hiệu ứng rút thiệp">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polygon points="6 4 20 12 6 20 6 4"></polygon>
                    </svg>
                    <span class="mayhen_event_topbar_btn_text">Rút thiệp</span>
                </button>
                <button type="button"
                        class="mayhen_event_topbar_icon_btn"
                        data-event-share-card
                        title="Sao chép link hoặc chia sẻ thiệp"
                        aria-label="Chia sẻ thiệp">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="18" cy="5" r="3"></circle>
                        <circle cx="6" cy="12" r="3"></circle>
                        <circle cx="18" cy="19" r="3"></circle>
                        <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line>
                        <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line>
                    </svg>
                </button>
                <a href="{{ route('event_invitations.studio', $template['slug']) }}" class="mayhen_event_topbar_cta">
                    <span>✦ Tạo Thử</span>
                    <span class="mayhen_event_topbar_cta_ext"> &amp; Tùy Chỉnh</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </div>
        </header>
    @endif

    <div class="mayhen_event_single_stage_viewport">

        @if(session('success'))
            <div class="mayhen_event_toast_banner">
                {{ session('success') }}
            </div>
        @endif

        {{-- SÂN KHẤU 1 TRANG DUY NHẤT — KIẾN TRÚC 4 LỚP VẬT LÝ CHUẨN PAPERLESS POST --}}
        @component('client.components.event-envelope-stage', [
            'isStudio' => false,
            'isEmbed' => ! empty($isEmbed),
            'envelopeBackImg' => $envelopeBackImg ?? null,
            'envLiner' => $envLiner,
            'cardBorder' => $cardBorder,
        ])
            {{-- Lớp tranh minh họa bao quanh 4 cạnh mặt thiệp theo đúng từng sự kiện --}}
            <div class="mayhen_event_card_scene_layer" aria-hidden="true">
                {!! \App\Services\EventInvitationService::renderCardSceneSvg($artworkMotif) !!}
            </div>

            <div class="mayhen_event_card_inner_content">
                <span class="mayhen_event_guest_greeting">
                    Kính gửi: <strong data-event-sync="guest_preview">{{ $guestName }}</strong>
                </span>

                <div class="mayhen_event_badge_kicker" data-event-sync="event_badge">{{ $inv->event_badge }}</div>

                {{-- Ảnh riêng của khách tải lên (nếu có) --}}
                <div class="mayhen_event_custom_photo_wrap" id="evtCustomPhotoPreviewWrap" style="{{ empty($customPhotoData) ? 'display: none;' : '' }}">
                    <img src="{{ $customPhotoData }}" alt="{{ $inv->host_name }}" id="evtCustomPhotoPreviewImg">
                </div>

                <h1 class="mayhen_event_host_heading" data-event-sync="host_name">{{ $inv->host_name }}</h1>
                <p class="mayhen_event_subhost" data-event-sync="sub_host_name">{{ $inv->sub_host_name }}</p>

                <p class="mayhen_event_message_body" data-event-sync="invitation_message">{{ $inv->invitation_message }}</p>

                {{-- THỜI GIAN & ĐỊA ĐIỂM IN TRỰC TIẾP TRÊN MẶT THIỆP 1 TRANG (Y HỆT VIDEO PAPERLESS POST) --}}
                <div class="mayhen_event_oncard_details" id="evtPreviewDatetimeSection" style="{{ !$showDatetimeVenue ? 'display: none;' : '' }}">
                    <div class="mayhen_event_oncard_divider" aria-hidden="true">✦</div>
                    <div class="mayhen_event_oncard_datetime">
                        <span data-event-sync="event_date">{{ $eventDateDisplay }}</span>
                        <span>&bull;</span>
                        <span>LÚC <strong data-event-sync="party_time">{{ $inv->party_time ?: '18:00' }}</strong></span>
                    </div>
                    <div class="mayhen_event_oncard_lunar" data-event-sync="lunar_note">{{ $inv->lunar_note }}</div>
                    <div class="mayhen_event_oncard_venue" data-event-sync="venue_name">{{ $inv->venue_name }}</div>
                    <div class="mayhen_event_oncard_address" data-event-sync="venue_address">{{ $inv->venue_address }}</div>
                </div>
            </div>
        @endcomponent

        {{-- BẢNG NÚT CHỨC NĂNG NHANH DƯỚI CHÂN SÂN KHẤU (TẬN DỤNG KHOẢNG TRẮNG, 1 CHẠM MỞ CHỨC NĂNG NHANH) --}}
        <nav class="mayhen_event_floating_dock" aria-label="Tác vụ nhanh của khách mời">
            <button type="button"
                    class="mayhen_event_dock_pill mayhen_event_dock_pill_primary"
                    id="evtPreviewRsvpBox"
                    data-open-event-popup="rsvp"
                    style="{{ !$inv->enable_rsvp ? 'display: none;' : '' }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                    <polyline points="22,6 12,13 2,6"></polyline>
                </svg>
                <span>Xác Nhận Tham Dự &amp; Lời Chúc</span>
                @if(isset($responses) && $responses->isNotEmpty())
                    <span class="mayhen_event_dock_count">{{ $responses->count() }}</span>
                @endif
            </button>

            @php
                $safeMapUrl = (is_string($inv->map_url ?? null) && preg_match('/^https?:\/\//i', trim($inv->map_url)))
                    ? trim($inv->map_url)
                    : '#';
            @endphp
            <div class="mayhen_event_dock_quick_grid">
                <a href="{{ $safeMapUrl }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="mayhen_event_dock_tile"
                   id="evtPreviewVenueSection"
                   data-event-sync="map_url"
                   style="{{ !$showDatetimeVenue ? 'display: none;' : '' }}">
                    <span class="mayhen_event_dock_tile_ico" aria-hidden="true">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                    </span>
                    <span class="mayhen_event_dock_tile_label">Bản Đồ</span>
                </a>

                <button type="button"
                        class="mayhen_event_dock_tile"
                        id="evtPreviewGiftQrBox"
                        data-open-event-popup="gift"
                        style="{{ !$inv->enable_gift_qr ? 'display: none;' : '' }}">
                    <span class="mayhen_event_dock_tile_ico" aria-hidden="true">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 12 20 22 4 22 4 12"></polyline><rect x="2" y="7" width="20" height="5"></rect><line x1="12" y1="22" x2="12" y2="7"></line><path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z"></path><path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"></path></svg>
                    </span>
                    <span class="mayhen_event_dock_tile_label">Lì Xì / QR</span>
                </button>

                <a href="{{ $googleCalendarUrl }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="mayhen_event_dock_tile"
                   style="{{ !$showDatetimeVenue ? 'display: none;' : '' }}">
                    <span class="mayhen_event_dock_tile_ico" aria-hidden="true">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                    </span>
                    <span class="mayhen_event_dock_tile_label">Lưu Lịch</span>
                </a>

                <button type="button"
                        class="mayhen_event_dock_tile"
                        data-event-share-card>
                    <span class="mayhen_event_dock_tile_ico" aria-hidden="true">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"></circle><circle cx="6" cy="12" r="3"></circle><circle cx="18" cy="19" r="3"></circle><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line></svg>
                    </span>
                    <span class="mayhen_event_dock_tile_label">Chia Sẻ</span>
                </button>
            </div>
        </nav>

    </div>

    {{-- POPUP 1: XÁC NHẬN THAM DỰ (RSVP) & SỔ LỜI CHÚC (KHÔNG LÀM DÀI TRANG THIỆP) --}}
    <div class="mayhen_event_modal_overlay" id="mayhenEventRsvpPopup" role="dialog" aria-modal="true" aria-label="Xác nhận tham dự và gửi lời chúc">
        <div class="mayhen_event_modal_dialog" style="max-width: 520px; text-align: left;">
            <button type="button" class="mayhen_event_modal_close" data-close-event-popup>&times;</button>
            <span class="mayhen_event_badge_kicker">Phản Hồi &amp; Lời Chúc Mừng</span>
            <h2 class="mayhen_event_venue_title" style="margin-bottom: 14px;">Xác Nhận Tham Dự &amp; Gửi Lời Chúc</h2>

            @if(!empty($isDemoPreview))
                <div style="padding: 14px; border-radius: 12px; background: #FFF8EC; border: 1px solid #E5C896; font-size: 13px; color: #7A5823; margin-bottom: 12px;">
                    ✦ Đây là bản xem trước. Khi xuất bản thiệp chính thức (Gói Pro), khách mời có thể gửi xác nhận tham dự và viết lời chúc trực tiếp tại popup này.
                </div>
            @endif

            <form method="POST" action="{{ empty($isDemoPreview) ? route('event_invitations.rsvp', $inv->slug) : '#' }}" class="mayhen_event_rsvp_form" @if(!empty($isDemoPreview)) onsubmit="return false;" @endif>
                @csrf
                <div>
                    <input type="text" name="guest_name" class="mayhen_event_input" placeholder="Tên của bạn / Gia đình *" required maxlength="120">
                </div>
                <div class="mayhen_event_rsvp_grid_2">
                    <select name="attendance_status" class="mayhen_event_select">
                        <option value="attending">Sẽ tham dự chung vui</option>
                        <option value="maybe">Đang sắp xếp thời gian</option>
                        <option value="declined">Gửi lời chúc từ xa</option>
                    </select>
                    <select name="guests_count" class="mayhen_event_select">
                        <option value="1">Đi 1 người</option>
                        <option value="2">Đi 2 người</option>
                        <option value="3">Đi 3 người</option>
                        <option value="4">Đi cả gia đình (4 người)</option>
                    </select>
                </div>
                @if(!empty($rsvpQuestion))
                    <div>
                        <label style="display: block; font-size: 12px; font-weight: 600; color: #5C5349; margin-bottom: 4px;" data-event-sync="rsvp_question">{{ $rsvpQuestion }}</label>
                        <input type="text" name="custom_answer" class="mayhen_event_input" placeholder="Câu trả lời của bạn (tùy chọn)">
                    </div>
                @endif
                <div>
                    <textarea name="wish_message" rows="3" class="mayhen_event_textarea" placeholder="Nhập lời chúc tốt đẹp gửi tới chủ tiệc..."></textarea>
                </div>
                @if(empty($isDemoPreview))
                    <button type="submit" class="mayhen_event_btn_primary" style="width: 100%; padding: 13px;">
                        ✦ Gửi Phản Hồi &amp; Lời Chúc
                    </button>
                @endif
            </form>

            @if(isset($responses) && $responses->isNotEmpty())
                <div style="margin-top: 18px; border-top: 1px solid #EAE2D6; padding-top: 14px; max-height: 220px; overflow-y: auto;">
                    <h3 style="font-size: 14px; margin: 0 0 10px; color: var(--mh-evt-primary);">Lời chúc từ người thân &amp; bạn bè ({{ $responses->count() }})</h3>
                    @foreach($responses as $resp)
                        @if(!empty($resp->wish_message))
                            <div style="padding: 9px 12px; border-radius: 10px; background: var(--mh-evt-bg); margin-bottom: 8px;">
                                <strong style="font-size: 12.5px; color: #1F1D1A;">{{ $resp->guest_name }}</strong>
                                <p style="margin: 3px 0 0; font-size: 13px; color: #4A433C;">{{ $resp->wish_message }}</p>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- POPUP 2: PHONG BAO LÌ XÌ / MỪNG QUÀ VIETQR --}}
    <div class="mayhen_event_modal_overlay" id="mayhenEventGiftPopup" role="dialog" aria-modal="true" aria-label="Phong bao lì xì và mừng quà">
        <div class="mayhen_event_modal_dialog">
            <button type="button" class="mayhen_event_modal_close" data-close-event-popup>&times;</button>
            <span class="mayhen_event_badge_kicker">Phong Bao May Mắn &amp; Quà Mừng</span>
            <h2 class="mayhen_event_venue_title">{{ $giftHeading }}</h2>
            <p style="font-size: 13.5px; color: #6A635B; margin: 6px 0 14px;" data-event-sync="gift_note">
                {{ $inv->gift_note ?: 'Cảm ơn tình cảm và lời chúc tốt đẹp của Quý vị dành cho gia đình.' }}
            </p>
            <div class="mayhen_event_qr_box">
                <div style="font-size: 13px; color: #5C5349; margin-bottom: 4px;">
                    Ngân hàng: <strong data-event-sync="bank_name">{{ $inv->bank_name ?: 'Vietcombank' }}</strong>
                </div>
                <div style="font-size: 18px; font-weight: 700; color: var(--mh-evt-primary); letter-spacing: 0.05em; margin-bottom: 4px;" data-event-sync="bank_account_number">
                    {{ $inv->bank_account_number ?: '0123456789' }}
                </div>
                <div style="font-size: 13px; font-weight: 600; color: #1F1D1A;" data-event-sync="bank_account_holder">
                    {{ $inv->bank_account_holder ?: 'CHU TAI KHOAN' }}
                </div>
                <button type="button" class="mayhen_event_copy_stk_btn" data-copy-event-bank>
                    Sao Chép Số Tài Khoản
                </button>
            </div>
        </div>
    </div>

</div>

@if(empty($isDemoPreview) && empty($isEmbed))
    @include('client.components.brand-credit', [
        'creditOwner' => $inv->user,
        'creditCreateUrl' => route('event_invitations.studio', $template['slug'], false),
        'creditSource' => 'thiep_su_kien',
        'creditTemplate' => $template['slug'],
        'creditForOwner' => auth()->check() && auth()->id() === $inv->user_id,
    ])
@endif

<script src="{{ asset_v('assets/client/js/pages/event-invitations.js') }}"></script>
</body>
</html>
