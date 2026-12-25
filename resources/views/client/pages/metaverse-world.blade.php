@extends('client.layouts.master')

@php
    $groomName = $profile['groom_name'] ?? 'Chú Rể';
    $brideName = $profile['bride_name'] ?? 'Cô Dâu';
    $eventTitle = $profile['event_title'] ?? "Đám Cưới 3D Online — {$groomName} & {$brideName}";
    $vnTz = $event->getVietnamTimezone();
    $canonicalWeddingDate = $event->getCanonicalWeddingDate();
@endphp

@section('page_title', $eventTitle . ' — Mayhen Wedding Metaverse')
@section('robots', 'noindex, nofollow')
@section('hide_chrome', '1')
@section('body_class', 'mayhen_mv_world_body')
@section('main_class', 'mayhen_mv_world_main')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/metaverse-world.css') }}">
@endpush

@section('content')
<div class="mayhen_mv_world_root" data-mv-world data-csrf="{{ csrf_token() }}">
    {{-- Safe JSON Bootstrap Payload (zero inline executable scripts) --}}
    <script type="application/json" id="mayhen_mv_bootstrap">@json($bootstrap)</script>

    {{-- 1. LOBBY / COUNTDOWN / ONBOARDING OVERLAY --}}
    <section class="mayhen_mv_lobby" data-mv-lobby>
        <div class="mayhen_mv_lobby_card">
            <div class="mayhen_mv_lobby_hero">
                <div class="mayhen_mv_lobby_cover_wrap">
                    <img
                        class="mayhen_mv_lobby_cover"
                        src="{{ $profile['cover_photo_url'] ?? '/assets/virtual-venues/royal-crimson-marquee/v1/media/hero-couple.webp' }}"
                        alt="{{ $eventTitle }}"
                    >
                </div>
                <div class="mayhen_mv_lobby_hero_info">
                    <div class="mayhen_mv_lobby_badges">
                        <span class="mayhen_mv_pill mayhen_mv_pill--live">{{ $event->status_label }}</span>
                        @if($isHostPreview)
                            <span class="mayhen_mv_pill mayhen_mv_pill--gold">Chế Độ Chủ Thiệp</span>
                        @endif
                    </div>
                    <h1 class="mayhen_mv_lobby_title">{{ $eventTitle }}</h1>
                    <p class="mayhen_mv_lobby_couple">{{ $groomName }} &amp; {{ $brideName }}</p>
                    <ul class="mayhen_mv_lobby_meta_list">
                        <li class="mayhen_mv_lobby_meta_item">
                            <span class="mayhen_mv_lobby_meta_label">Địa điểm</span>
                            <span class="mayhen_mv_lobby_meta_value">{{ $profile['venue_name'] ?? 'Cung Điện Rạp Đỏ Hoàng Gia' }}</span>
                        </li>
                        <li class="mayhen_mv_lobby_meta_item">
                            <span class="mayhen_mv_lobby_meta_label">Ngày cưới</span>
                            <strong class="mayhen_mv_lobby_meta_value">{{ $canonicalWeddingDate->format('d/m/Y') }}</strong>
                        </li>
                        <li class="mayhen_mv_lobby_meta_item">
                            <span class="mayhen_mv_lobby_meta_label">Mở cửa 72h (VN)</span>
                            <span class="mayhen_mv_lobby_meta_value">{{ $event->opens_at->copy()->setTimezone($vnTz)->format('H:i d/m') }} &rarr; {{ $event->closes_at->copy()->setTimezone($vnTz)->format('H:i d/m/Y') }}</span>
                        </li>
                    </ul>
                </div>

                {{-- Server-Synced Countdown Block --}}
                <div class="mayhen_mv_countdown_box" data-mv-countdown-box>
                    <span class="mayhen_mv_countdown_label" data-mv-countdown-label>Đang đồng bộ đồng hồ máy chủ...</span>
                    <strong class="mayhen_mv_countdown_digits" data-mv-countdown-digits>--:--:--</strong>
                </div>
            </div>

            <div class="mayhen_mv_lobby_form_wrap">
                @if(!$bootstrap['event']['can_enter_world'])
                    <div class="mayhen_mv_waiting_notice">
                        @if($event->status === \App\Models\MetaverseEvent::STATUS_SCHEDULED)
                            <h2>Sảnh Đám Cưới 3D Sắp Mở Cửa</h2>
                            <p>Đúng <strong>{{ $event->opens_at->copy()->setTimezone($vnTz)->format('H:i \n\g\à\y d/m/Y') }}</strong> (giờ Việt Nam • GMT+7), cánh cổng Cung Điện Tiệc Cưới 3D sẽ tự động mở đón khách mời.</p>
                        @else
                            <h2>Sự Kiện Đám Cưới 3D Đã Kết Thúc</h2>
                            <p>Cảm ơn Quý khách đã tham dự và lưu giữ những kỷ niệm đẹp cùng {{ $groomName }} &amp; {{ $brideName }}.</p>
                            <a href="{{ $bootstrap['endpoints']['memory_archive_url'] }}" class="mayhen_mv_btn mayhen_mv_btn--primary">✨ Xem Phòng Kỷ Niệm Đám Cưới 3D</a>
                        @endif
                        <a href="{{ $bootstrap['endpoints']['invitation_url'] }}" class="mayhen_mv_btn mayhen_mv_btn--gold">Quay Lại Thiệp Cưới Gốc</a>
                    </div>
                @else
                    <form class="mayhen_mv_join_form" data-mv-join-form>
                        <h2 class="mayhen_mv_form_title">Bước Vào Đám Cưới 3D Online</h2>
                        <p class="mayhen_mv_form_hint">Trải nghiệm trực tiếp trên trình duyệt — không cần cài đặt phần mềm hay tạo tài khoản.</p>

                        <div class="mayhen_mv_form_row">
                            <label class="mayhen_mv_field">
                                <span>Họ và Tên hiển thị *</span>
                                <input type="text" name="display_name" class="mayhen_mv_input" value="{{ $bootstrap['prefill']['guest_name'] }}" placeholder="VD: Anh Minh Quân" required minlength="2" maxlength="60">
                            </label>
                            <label class="mayhen_mv_field">
                                <span>Mã tham gia @if(!$bootstrap['event']['allow_public_access'] && !$isHostPreview && !$bootstrap['prefill']['guest_token']) * @else (nếu có mã VIP/Gia đình) @endif</span>
                                <input type="text" name="access_code" class="mayhen_mv_input" placeholder="VD: VIP-AB12CD" maxlength="32">
                            </label>
                        </div>

                        <div class="mayhen_mv_field">
                            <div class="mayhen_mv_avatar_head">
                                <div class="mayhen_mv_avatar_head_copy">
                                    <span>Chọn Nhân Vật 3D Của Bạn</span>
                                    <small class="mayhen_mv_avatar_head_sub">Hiển thị toàn thân 3D sống động</small>
                                </div>
                                <div class="mayhen_mv_avatar_filters" role="group" aria-label="Lọc giới tính nhân vật">
                                    <button type="button" class="mayhen_mv_avatar_filter is-active" data-mv-avatar-filter="all">Tất cả</button>
                                    <button type="button" class="mayhen_mv_avatar_filter" data-mv-avatar-filter="female">Khách Nữ</button>
                                    <button type="button" class="mayhen_mv_avatar_filter" data-mv-avatar-filter="male">Khách Nam</button>
                                </div>
                            </div>
                            <div class="mayhen_mv_avatar_grid" data-mv-avatar-grid>
                                @foreach($bootstrap['avatars'] as $av)
                                    @php
                                        $restricted = !empty($av['restricted_roles']) && !$isHostPreview;
                                    @endphp
                                    @continue($restricted)
                                    <label class="mayhen_mv_avatar_item" data-avatar-gender="{{ $av['gender'] ?? 'female' }}">
                                        <input type="radio" name="avatar_id" value="{{ $av['id'] }}" @checked($loop->first)>
                                        <span class="mayhen_mv_avatar_card">
                                            <span class="mayhen_mv_avatar_thumb_wrap">
                                                <img
                                                    class="mayhen_mv_avatar_portrait"
                                                    src="{{ asset_v(ltrim($av['portrait_url'] ?? 'assets/virtual-venues/avatars/portraits/' . $av['id'] . '.webp', '/')) }}"
                                                    alt="{{ $av['label'] }}"
                                                    loading="lazy"
                                                    width="180"
                                                    height="240"
                                                >
                                                <span class="mayhen_mv_avatar_check" aria-hidden="true">✓</span>
                                            </span>
                                            <span class="mayhen_mv_avatar_info">
                                                <strong>{{ $av['label'] }}</strong>
                                                <small>{{ $av['description'] }}</small>
                                            </span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="mayhen_mv_form_row">
                            <label class="mayhen_mv_field">
                                <span>Mức Chất Lượng Đồ Họa</span>
                                <select name="preferred_quality" class="mayhen_mv_input mayhen_mv_select">
                                    <option value="auto" selected>Tự động — Khuyên dùng (Medium)</option>
                                    <option value="medium">Medium — 60 FPS mượt mọi thiết bị</option>
                                    <option value="high">High — Sắc nét, gương &amp; đổ bóng</option>
                                    <option value="ultra">Ultra — Siêu nét 2K &amp; Bloom</option>
                                    <option value="low">Low — Tối ưu máy yếu / 4G</option>
                                    <option value="viewer">2D Viewer — Siêu nhẹ &amp; Livestream</option>
                                </select>
                            </label>
                            <div class="mayhen_mv_field">
                                <span>Kiểm tra Microphone (Tùy chọn)</span>
                                <div class="mayhen_mv_mic_row">
                                    <button type="button" class="mayhen_mv_btn mayhen_mv_btn--ghost" data-mv-test-mic>Thử Mic</button>
                                    <div class="mayhen_mv_mic_meter"><div class="mayhen_mv_mic_bar" data-mv-mic-bar></div></div>
                                </div>
                            </div>
                        </div>

                        <label class="mayhen_mv_check">
                            <input type="checkbox" name="terms_accepted" value="1" checked required>
                            <span>Tôi đồng ý tuân thủ quy tắc ứng xử lịch sự &amp; tôn trọng quyền riêng tư trong lễ cưới.</span>
                        </label>

                        <p class="mayhen_mv_form_error" data-mv-join-error hidden role="alert"></p>

                        <button type="submit" class="mayhen_mv_btn mayhen_mv_btn--primary mayhen_mv_btn--lg" data-mv-join-btn>
                            Bước Vào Lễ Đường 3D
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </section>

    {{-- 2. LIVE 3D METAVERSE STAGE & HUD --}}
    <section class="mayhen_mv_stage" data-mv-stage hidden>
        <canvas class="mayhen_mv_canvas" data-mv-canvas></canvas>

        {{-- Điện thoại cầm dọc: yêu cầu xoay ngang (CSS tự ẩn khi đã ngang) --}}
        <div class="mayhen_mv_rotate" role="alertdialog" aria-labelledby="mayhen_mv_rotate_title">
            <div class="mayhen_mv_rotate_icon" aria-hidden="true"></div>
            <h2 id="mayhen_mv_rotate_title">Xoay ngang điện thoại</h2>
            <p>Đám cưới online chỉ hiển thị ở màn hình ngang. Nếu máy không tự xoay, hãy tắt khóa xoay màn hình.</p>
            <button type="button" class="mayhen_mv_btn mayhen_mv_btn--gold" data-mv-force-landscape>Vào toàn màn hình ngang</button>
        </div>

        {{-- 3D Perspective-Locked Right Stage LED Screen Layer (YouTube / MP4 Auto-Loop; Hidden Automatically During Livestream!) --}}
        <div class="mayhen_mv_right_led_layer" data-mv-right-led-layer hidden aria-hidden="true">
            <div class="mayhen_mv_right_led_quad" data-mv-right-led-quad></div>
        </div>
        <div class="mayhen_mv_right_led_bar" data-mv-right-led-bar hidden>
            <button type="button" class="mayhen_mv_right_led_btn" data-mv-right-led-mute>🔇 Bật tiếng Video</button>
            <button type="button" class="mayhen_mv_right_led_btn" data-mv-right-led-expand>⛶ Xem lớn</button>
        </div>

        {{-- Projected 3D Remote Peer Nameplates & Emote Bubbles --}}
        <div class="mayhen_mv_nameplates" data-mv-nameplates aria-hidden="false"></div>

        {{-- Ultra-Low / 2D Viewer Fallback Container --}}
        <div class="mayhen_mv_viewer2d" data-mv-viewer2d hidden>
            <div class="mayhen_mv_viewer2d_card">
                <span class="mayhen_mv_pill mayhen_mv_pill--gold">ULTRA LOW — CHẾ ĐỘ XEM 2D</span>
                <h2>{{ $eventTitle }}</h2>
                <p data-mv-viewer2d-phase>Đang diễn ra trong Cung Điện Tiệc Cưới Hoàng Gia</p>
                <img src="{{ $profile['cover_photo_url'] ?? '/assets/virtual-venues/royal-crimson-marquee/v1/media/hero-couple.webp' }}" alt="{{ $eventTitle }}" class="mayhen_mv_viewer2d_img">
                <button type="button" class="mayhen_mv_btn mayhen_mv_btn--gold" data-mv-switch-3d>Chuyển Lại Không Gian 3D</button>
            </div>
        </div>

        {{-- Loading Overlay --}}
        <div class="mayhen_mv_loader" data-mv-loader hidden>
            <div class="mayhen_mv_loader_box">
                <strong data-mv-loader-text>Đang mở cổng Cung Điện Tiệc Cưới 3D...</strong>
                <small>Góc nhìn FPV / TPV &bull; Di chuyển WASD / Joystick &bull; Giữ Shift hoặc nhấp đúp W để chạy &bull; Space để nhảy</small>
            </div>
        </div>

        {{-- Top HUD Bar (Desktop: full bar | Mobile <=860px: ultra-slim 1-row bar + collapsible ⚙️ quick settings sheet) --}}
        <header class="mayhen_mv_hud_top" data-mv-hud-top>
            <div class="mayhen_mv_hud_brand">
                <strong class="mayhen_mv_hud_title" data-mv-hud-title>{{ $groomName }} &amp; {{ $brideName }}</strong>
                <span class="mayhen_mv_hud_zone" data-mv-hud-zone>Quảng Trường Trung Tâm</span>
                <span class="mayhen_mv_mob_online" data-mv-mob-online aria-label="Số khách đang online">● 1</span>
            </div>
            <div class="mayhen_mv_hud_mobile_actions" aria-label="Nút nhanh trên điện thoại">
                <button type="button" class="mayhen_mv_mob_icon_btn" data-mv-mob-schedule title="Lịch trình 72 giờ" aria-label="Lịch trình 72 giờ">📅</button>
                <button type="button" class="mayhen_mv_mob_icon_btn" data-mv-mob-audio title="Bật/tắt âm thanh" aria-label="Bật hoặc tắt âm thanh">🔊</button>
                <button type="button" class="mayhen_mv_mob_icon_btn mayhen_mv_mob_icon_btn--settings" data-mv-mob-settings-toggle aria-expanded="false" title="Cài đặt &amp; thông số" aria-label="Mở bảng cài đặt nhanh">⚙️</button>
            </div>
            <div class="mayhen_mv_hud_live_chips" data-mv-hud-chips>
                <span class="mayhen_mv_hud_zone_sheet" data-mv-hud-zone-sheet>📍 Quảng Trường Trung Tâm</span>
                <button type="button" class="mayhen_mv_chip_btn mayhen_mv_chip_btn--schedule" data-mv-hud-phase title="Bấm để xem toàn bộ Lịch Trình 72 Giờ Đám Cưới">📅 Lịch trình: Đang đồng bộ</button>
                <span class="mayhen_mv_chip" data-mv-hud-online>1 đang online</span>
                <span class="mayhen_mv_chip" data-mv-hud-fps>-- FPS</span>
                <select class="mayhen_mv_quality_select" data-mv-quality-select aria-label="Chất lượng đồ họa">
                    <option value="auto" selected>Tự động</option>
                    <option value="ultra">Ultra</option>
                    <option value="high">High</option>
                    <option value="medium">Medium</option>
                    <option value="low">Low</option>
                    <option value="viewer">2D Viewer</option>
                </select>
                <button type="button" class="mayhen_mv_chip_btn" data-mv-toggle-cam>👁️ FPV</button>
                <button type="button" class="mayhen_mv_chip_btn" data-mv-toggle-sprint title="Bật/tắt chạy nhanh (hoặc giữ Shift / nhấp đúp W)">🚶 Đi bộ</button>
                <button type="button" class="mayhen_mv_chip_btn" data-mv-toggle-dnd>🔔 Nhận mời</button>
                <button type="button" class="mayhen_mv_chip_btn" data-mv-toggle-audio>🔊 Nhạc</button>
            </div>
        </header>

        {{-- Host Announcement Banner --}}
        <div class="mayhen_mv_announcement" data-mv-announcement hidden role="status"></div>

        {{-- Phase 6: Live Broadcast Status Pill, PIP Close-up, VIP FX Banner & Paid MC Call Prompt --}}
        <button type="button" class="mayhen_mv_live_pill" data-mv-live-pill hidden>🔴 TRỰC TIẾP SÂN KHẤU — Xem cận cảnh</button>
        <div class="mayhen_mv_mc_live_pill" data-mv-mc-live-pill hidden>🎤 MC Trực Tiếp: —</div>

        <div class="mayhen_mv_live_pip" data-mv-live-pip hidden>
            <div class="mayhen_mv_drawer_head">
                <h3 data-mv-live-pip-title>🔴 Trực Tiếp Sân Khấu</h3>
                <button type="button" class="mayhen_mv_drawer_close" data-mv-live-pip-close aria-label="Đóng">&times;</button>
            </div>
            <img class="mayhen_mv_live_pip_media" data-mv-live-pip-img alt="Trực tiếp sân khấu" hidden>
            <video class="mayhen_mv_live_pip_media" data-mv-live-pip-video playsinline controls hidden></video>
            <div class="mayhen_mv_live_pip_media mayhen_mv_live_pip_yt" data-mv-live-pip-yt hidden></div>
        </div>

        <div class="mayhen_mv_fx_banner" data-mv-fx-banner hidden role="status">
            <span class="mayhen_mv_fx_icon" data-mv-fx-icon>✨</span>
            <div class="mayhen_mv_fx_body">
                <strong data-mv-fx-title></strong>
                <p data-mv-fx-wish></p>
            </div>
        </div>

        <div class="mayhen_mv_consent_box mayhen_mv_mc_call_box" data-mv-mc-call hidden role="dialog">
            <div class="mayhen_mv_consent_head">
                <span class="mayhen_mv_pill mayhen_mv_pill--gold">🎤 ĐẾN LƯỢT BẠN LÀM MC SÂN KHẤU</span>
                <span class="mayhen_mv_consent_timer" data-mv-mc-call-timer>60s</span>
            </div>
            <p class="mayhen_mv_consent_text">Sân khấu đang chờ bạn phát biểu chúc mừng đôi uyên ương! Bấm bắt đầu trong vòng 60 giây để không bị nhường lượt.</p>
            <button type="button" class="mayhen_mv_btn mayhen_mv_btn--primary" data-mv-mc-start-btn>🎤 Bắt Đầu Lên Sân Khấu MC</button>
        </div>

        {{-- Active Proximity Voice HUD Bar (Only visible when 100% unanimous Voice group is active) --}}
        <div class="mayhen_mv_voice_bar" data-mv-voice-bar hidden>
            <span class="mayhen_mv_voice_badge" data-mv-voice-status>🎙️ Đàm thoại 3D (2 người)</span>
            <button type="button" class="mayhen_mv_voice_btn" data-mv-mic-toggle>🔇 Mic: Tắt</button>
            <button type="button" class="mayhen_mv_voice_btn" data-mv-ptt-mode>PTT: Tắt</button>
            <button type="button" class="mayhen_mv_voice_btn mayhen_mv_voice_btn--ptt" data-mv-ptt-hold hidden>Giữ V / Nhấn Nói</button>
            <button type="button" class="mayhen_mv_voice_btn mayhen_mv_voice_btn--danger" data-mv-leave-voice>Rời Voice</button>
        </div>

        {{-- Incoming Unanimous Consent Modal/Toast --}}
        <div class="mayhen_mv_consent_box" data-mv-consent-box hidden role="dialog" aria-live="assertive">
            <div class="mayhen_mv_consent_head">
                <span class="mayhen_mv_pill mayhen_mv_pill--gold" data-mv-consent-channel>Yêu cầu trò chuyện</span>
                <span class="mayhen_mv_consent_timer" data-mv-consent-timer>20s</span>
            </div>
            <p class="mayhen_mv_consent_text" data-mv-consent-text></p>
            <small class="mayhen_mv_consent_note">Không phản hồi sau 20 giây sẽ tự động từ chối để bảo vệ quyền riêng tư.</small>
            <div class="mayhen_mv_consent_actions">
                <button type="button" class="mayhen_mv_btn mayhen_mv_btn--primary" data-mv-consent-approve>Đồng ý</button>
                <button type="button" class="mayhen_mv_btn mayhen_mv_btn--ghost" data-mv-consent-reject>Từ chối</button>
            </div>
        </div>

        {{-- Peer Interaction Popover (Click 3D avatar or nameplate) --}}
        <div class="mayhen_mv_peer_menu" data-mv-peer-menu hidden role="dialog">
            <div class="mayhen_mv_peer_menu_head">
                <div>
                    <strong data-mv-peer-name>Khách mời</strong>
                    <small data-mv-peer-meta>Cách bạn 2.0m</small>
                </div>
                <button type="button" class="mayhen_mv_drawer_close" data-mv-peer-close aria-label="Đóng">&times;</button>
            </div>
            <div class="mayhen_mv_peer_menu_actions">
                <button type="button" class="mayhen_mv_peer_btn mayhen_mv_peer_btn--voice" data-mv-peer-invite-voice>🎙️ Mời Nói Chuyện (Voice)</button>
                <button type="button" class="mayhen_mv_peer_btn mayhen_mv_peer_btn--chat" data-mv-peer-invite-chat>💬 Mời Nhắn Tin (Chat)</button>
                <div class="mayhen_mv_peer_menu_row">
                    <button type="button" class="mayhen_mv_peer_btn mayhen_mv_peer_btn--warn" data-mv-peer-block>🚫 Chặn</button>
                    <button type="button" class="mayhen_mv_peer_btn mayhen_mv_peer_btn--warn" data-mv-peer-report>⚠️ Báo cáo</button>
                </div>
            </div>
        </div>

        {{-- Mini-map (Top Right) --}}
        <div class="mayhen_mv_minimap_wrap">
            <canvas class="mayhen_mv_minimap" width="144" height="168" data-mv-minimap></canvas>
        </div>

        {{-- Unified Zero-Overlap Bottom HUD Stack (Toast + Contextual Bars + Popovers + Slim Single-Row Dock) --}}
        <div class="mayhen_mv_bottom_stack" data-mv-bottom-stack>
            {{-- Toast Notifications (Stacked cleanly at top of bottom stack -> zero overlap with Top HUD, DJ Bar, or Dock on any screen!) --}}
            <div class="mayhen_mv_world_toast" data-mv-world-toast hidden role="status" aria-live="polite"></div>

            {{-- Contextual Photobooth Pose Bar (Only visible when standing in front of DSLR lens) --}}
            <div class="mayhen_mv_photobooth_bar" data-mv-photobooth-bar hidden role="region" aria-label="Điều khiển chụp ảnh Photobooth">
                <span class="mayhen_mv_photobooth_count" data-mv-photobooth-count>📸 Khung hình: 1 người</span>
                <button type="button" class="mayhen_mv_pb_btn mayhen_mv_pb_btn--primary" data-mv-pb-snap>📸 Chụp</button>
                <button type="button" class="mayhen_mv_pb_btn" data-mv-pb-timer>⏱ 3s</button>
                <button type="button" class="mayhen_mv_pb_btn" data-mv-pb-pose>🧍 Góc đứng</button>
            </div>

            {{-- Contextual On-Stage DJ Dance Bar (Compact single-row pill stacked cleanly above dock) --}}
            <div class="mayhen_mv_dj_stage_bar" data-mv-dj-stage-bar hidden role="region" aria-label="Điều khiển nhảy trên sân khấu DJ">
                <span class="mayhen_mv_dj_stage_status" data-mv-dj-stage-status>🎧 Sân khấu DJ</span>
                <button type="button" class="mayhen_mv_dj_btn mayhen_mv_dj_btn--neon" data-mv-dj-dance-btn>💃 Nhảy</button>
                <button type="button" class="mayhen_mv_dj_btn" data-mv-dj-go-stage hidden>🪜 Lên sân khấu</button>
                <button type="button" class="mayhen_mv_dj_btn mayhen_mv_dj_btn--stop" data-mv-dj-stop-dance hidden>⏹ Dừng</button>
                <button type="button" class="mayhen_mv_dj_btn mayhen_mv_dj_btn--gold" data-mv-dj-stage-open-deck>🎵 Nhạc</button>
            </div>

            {{-- Emote Selector Popover --}}
            <div class="mayhen_mv_emote_bar" data-mv-emote-bar hidden>
                <button type="button" class="mayhen_mv_emote_btn" data-mv-emote="wave">👋 Vẫy tay</button>
                <button type="button" class="mayhen_mv_emote_btn" data-mv-emote="clap">👏 Vỗ tay</button>
                <button type="button" class="mayhen_mv_emote_btn" data-mv-emote="handshake">🤝 Bắt tay</button>
                <button type="button" class="mayhen_mv_emote_btn" data-mv-emote="dance">💃 Nhảy</button>
                <button type="button" class="mayhen_mv_emote_btn" data-mv-emote="bow">🙇 Cúi chào</button>
                <button type="button" class="mayhen_mv_emote_btn" data-mv-emote="heart">❤️ Thả tim</button>
                <button type="button" class="mayhen_mv_emote_btn" data-mv-emote="toast">🥂 Nâng ly</button>
                <button type="button" class="mayhen_mv_emote_btn" data-mv-emote="photo">📸 Chụp ảnh</button>
            </div>

            @php
                $isInitialDjMode = (bool) ($bootstrap['initial_choreography']['dj_mode'] ?? false);
            @endphp

            {{-- Compact "More" Popover (Secondary Utilities; on mobile also hosts DJ Deck cleanly during DJ hours) --}}
            <div class="mayhen_mv_more_menu" data-mv-more-menu hidden role="menu" aria-label="Tiện ích mở rộng">
                <button type="button" class="mayhen_mv_more_item mayhen_mv_more_item--mobile-only" data-mv-open-dj-deck-menu role="menuitem"@if(! $isInitialDjMode) hidden @endif>🎧 Bàn nhạc DJ</button>
                <button type="button" class="mayhen_mv_more_item" data-mv-find-seat role="menuitem">🪑 Tìm bàn của tôi</button>
                <button type="button" class="mayhen_mv_more_item" data-mv-tour role="menuitem">🎬 Tour 3D</button>
                <button type="button" class="mayhen_mv_more_item" data-mv-fireworks role="menuitem">🎆 Pháo hoa</button>
                <a href="{{ $bootstrap['endpoints']['memory_archive_url'] }}" target="_blank" class="mayhen_mv_more_item" role="menuitem">✨ Kỷ niệm</a>
                <a href="{{ $bootstrap['endpoints']['invitation_url'] }}" class="mayhen_mv_more_item" role="menuitem">💌 Thiệp gốc</a>
            </div>

            {{-- Slim Single-Row Primary Action Dock --}}
            <nav class="mayhen_mv_hud_bottom" aria-label="Thanh công cụ đám cưới 3D">
                <button type="button" class="mayhen_mv_dock_btn" data-mv-open-tables title="Sơ đồ 16 bàn tiệc &amp; chọn ghế">🗺️ <span class="mayhen_mv_lbl_full">Bàn tiệc</span><span class="mayhen_mv_lbl_short">Bàn</span></button>
                <button type="button" class="mayhen_mv_dock_btn" data-mv-stand-up hidden title="Đứng dậy khỏi ghế">🚶 Đứng</button>
                <button type="button" class="mayhen_mv_dock_btn" data-mv-toggle-emotes title="Biểu cảm nhân vật">✨ <span class="mayhen_mv_lbl_full">Biểu cảm</span><span class="mayhen_mv_lbl_short">Vẫy</span></button>
                <button type="button" class="mayhen_mv_dock_btn mayhen_mv_dock_btn--dj mayhen_mv_dock_btn--desktop-only" data-mv-open-dj-deck title="Bàn nhạc DJ &amp; danh sách phát"@if(! $isInitialDjMode) hidden @endif>🎧 Nhạc</button>
                <button type="button" class="mayhen_mv_dock_btn mayhen_mv_dock_btn--gold" data-mv-open-shop title="Quà 3D, đăng ký MC &amp; gửi lời chúc">🎁 <span class="mayhen_mv_lbl_full">Quà &amp; MC</span><span class="mayhen_mv_lbl_short">Quà</span></button>
                <button type="button" class="mayhen_mv_dock_btn" data-mv-open-chat hidden title="Mở nhóm chat gần">💬 Chat</button>
                <button type="button" class="mayhen_mv_dock_btn mayhen_mv_dock_btn--more" data-mv-toggle-more aria-expanded="false" title="Thêm tiện ích (Nhạc DJ, Tìm bàn, Tour 3D, Pháo hoa, Thiệp gốc)"><span class="mayhen_mv_lbl_full">⋯ Thêm</span><span class="mayhen_mv_lbl_short">☰ Menu</span></button>
            </nav>
        </div>

        {{-- Mobile Virtual Analog Joystick & Action Buttons --}}
        <div class="mayhen_mv_mobile_controls" data-mv-mobile-controls>
            <div class="mayhen_mv_joystick" data-mv-joystick aria-label="Joystick di chuyển">
                <div class="mayhen_mv_joystick_knob" data-mv-joystick-knob></div>
            </div>
            <div class="mayhen_mv_mobile_btns">
                <button type="button" class="mayhen_mv_mob_btn" data-mv-mob-jump>Nhảy</button>
                <button type="button" class="mayhen_mv_mob_btn" data-mv-mob-sprint>Chạy</button>
            </div>
        </div>

        {{-- Banquet Table & Seat Picker Drawer --}}
        <aside class="mayhen_mv_drawer" data-mv-tables-drawer hidden>
            <div class="mayhen_mv_drawer_head">
                <h3>16 Bàn Tiệc &amp; Chọn Ghế Ngồi</h3>
                <button type="button" class="mayhen_mv_drawer_close" data-mv-close-drawer>&times;</button>
            </div>
            <div class="mayhen_mv_drawer_subbar">
                <button type="button" class="mayhen_mv_btn mayhen_mv_btn--gold mayhen_mv_btn--sm" data-mv-find-seat-drawer>🪑 Tìm bàn chỉ định của tôi</button>
            </div>
            <div class="mayhen_mv_drawer_body" data-mv-tables-list></div>
        </aside>

        {{-- 72-Hour Synchronized Wedding Program Drawer (3 Days / 40 Events) --}}
        <aside class="mayhen_mv_drawer mayhen_mv_schedule_drawer" data-mv-schedule-drawer hidden>
            <div class="mayhen_mv_drawer_head">
                <h3>📅 Lịch Trình 72 Giờ Đám Cưới</h3>
                <button type="button" class="mayhen_mv_drawer_close" data-mv-close-schedule aria-label="Đóng">&times;</button>
            </div>
            <div class="mayhen_mv_drawer_body">
                <p class="mayhen_mv_shop_note">
                    Ngày chính lễ: <strong>{{ $canonicalWeddingDate->format('d/m/Y') }}</strong> &bull;
                    Giờ Việt Nam hiện tại: <strong data-mv-schedule-clock>{{ now($vnTz)->format('H:i • d/m/Y') }} (GMT+7)</strong>.
                    Toàn bộ không gian 3D (Cô Dâu, Chú Rể, Song Thân, Phục vụ, DJ &amp; Ánh sáng) vận hành đồng bộ 100% theo đồng hồ máy chủ Việt Nam.
                </p>
                <div class="mayhen_mv_schedule_list" data-mv-schedule-list></div>
            </div>
        </aside>

        {{-- Phase 6: Paid 3D Gifts, Paid MC Queue (VietQR SePay / TinoPay) & Memory Wish Drawer --}}
        <aside class="mayhen_mv_drawer mayhen_mv_shop_drawer" data-mv-shop-drawer hidden>
            <div class="mayhen_mv_drawer_head">
                <h3>🎁 Dịch Vụ Đám Cưới 3D &amp; Lưu Bút</h3>
                <button type="button" class="mayhen_mv_drawer_close" data-mv-close-shop>&times;</button>
            </div>
            <div class="mayhen_mv_shop_tabs">
                <button type="button" class="mayhen_mv_shop_tab is-active" data-mv-shop-tab="gifts">🎆 Quà 3D</button>
                <button type="button" class="mayhen_mv_shop_tab" data-mv-shop-tab="mc">🎤 Làm MC</button>
                <button type="button" class="mayhen_mv_shop_tab" data-mv-shop-tab="wish">💌 Lời Chúc</button>
            </div>
            <div class="mayhen_mv_drawer_body">
                {{-- Sub-tab 1: Paid 3D Gifts --}}
                <div class="mayhen_mv_shop_pane is-active" data-mv-shop-pane="gifts">
                    <div class="mayhen_mv_gift_list" data-mv-gift-list></div>
                    <label class="mayhen_mv_field">
                        <span>Lời chúc hiển thị cùng hiệu ứng (tùy chọn)</span>
                        <input type="text" class="mayhen_mv_input" data-mv-gift-wish maxlength="260" placeholder="VD: Chúc hai bạn trăm năm hạnh phúc!">
                    </label>
                    <div class="mayhen_mv_qr_box" data-mv-gift-qr hidden>
                        <strong data-mv-gift-qr-title>Quét Mã VietQR Để Kích Hoạt Ngay</strong>
                        <img class="mayhen_mv_qr_img" data-mv-gift-qr-img alt="Mã thanh toán VietQR">
                        <small data-mv-gift-qr-meta></small>
                    </div>
                </div>

                {{-- Sub-tab 2: Paid MC Direct Queue --}}
                <div class="mayhen_mv_shop_pane" data-mv-shop-pane="mc">
                    <p class="mayhen_mv_shop_note" data-mv-mc-info>Đăng ký lên sân khấu làm MC phát biểu chúc mừng trực tiếp qua VietQR tự động.</p>
                    <p class="mayhen_mv_shop_note" data-mv-mc-queue-status>Hàng đợi hiện tại: 0 người chờ.</p>
                    <div class="mayhen_mv_mic_row">
                        <button type="button" class="mayhen_mv_btn mayhen_mv_btn--ghost" data-mv-mc-verify-mic>🎙️ Kiểm Tra Mic Bắt Buộc</button>
                        <span class="mayhen_mv_chip" data-mv-mc-mic-badge>Chưa kiểm tra</span>
                    </div>
                    <label class="mayhen_mv_check">
                        <input type="checkbox" data-mv-mc-rules>
                        <span>Tôi cam kết phát ngôn văn minh, lịch sự và tuân thủ điều phối của Chủ thiệp.</span>
                    </label>
                    <button type="button" class="mayhen_mv_btn mayhen_mv_btn--gold" data-mv-mc-checkout-btn>Tạo Mã VietQR Đăng Ký Làm MC</button>
                    <div class="mayhen_mv_qr_box" data-mv-mc-qr hidden>
                        <strong data-mv-mc-qr-title>Quét Mã VietQR Xác Nhận Lượt MC</strong>
                        <img class="mayhen_mv_qr_img" data-mv-mc-qr-img alt="Mã thanh toán VietQR MC">
                        <small data-mv-mc-qr-meta></small>
                    </div>
                </div>

                {{-- Sub-tab 3: Free Memory Keepsake Wish --}}
                <div class="mayhen_mv_shop_pane" data-mv-shop-pane="wish">
                    <p class="mayhen_mv_shop_note">Lời chúc của bạn sẽ bay nổi trong đại sảnh 3D và được lưu giữ trang trọng tại Phòng Kỷ Niệm Đám Cưới.</p>
                    <form class="mayhen_mv_wish_form" data-mv-wish-form>
                        <textarea class="mayhen_mv_input" data-mv-wish-input rows="3" maxlength="500" placeholder="Viết lời chúc tốt đẹp gửi tới Cô Dâu &amp; Chú Rể..." required></textarea>
                        <button type="submit" class="mayhen_mv_btn mayhen_mv_btn--primary">💌 Gửi Lời Chúc Vào Đại Sảnh 3D</button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- Proximity Group Text Chat Drawer --}}
        <aside class="mayhen_mv_chat_drawer" data-mv-chat-drawer hidden>
            <div class="mayhen_mv_drawer_head">
                <h3 data-mv-chat-title>💬 Nhóm Chat Gần</h3>
                <div class="mayhen_mv_chat_head_btns">
                    <button type="button" class="mayhen_mv_chip_btn mayhen_mv_chip_btn--danger" data-mv-leave-chat>Rời nhóm</button>
                    <button type="button" class="mayhen_mv_drawer_close" data-mv-close-chat aria-label="Thu gọn">&times;</button>
                </div>
            </div>
            <div class="mayhen_mv_chat_messages" data-mv-chat-messages></div>
            <form class="mayhen_mv_chat_form" data-mv-chat-form>
                <input type="text" class="mayhen_mv_input mayhen_mv_chat_input" data-mv-chat-input placeholder="Nhập tin nhắn gần..." maxlength="500" autocomplete="off">
                <button type="submit" class="mayhen_mv_btn mayhen_mv_btn--gold">Gửi</button>
            </form>
        </aside>

        {{-- Real Wedding Album Lightbox Modal (Click any 3D wedding portrait or Photobooth) --}}
        <div class="mayhen_mv_album_modal" data-mv-album-modal hidden role="dialog" aria-modal="true" aria-label="Album Ảnh Cưới HD">
            <div class="mayhen_mv_album_card">
                <div class="mayhen_mv_drawer_head">
                    <h3 data-mv-album-title>📸 Album Ảnh Cưới — {{ $groomName }} &amp; {{ $brideName }}</h3>
                    <button type="button" class="mayhen_mv_drawer_close" data-mv-album-close aria-label="Đóng">&times;</button>
                </div>
                <div class="mayhen_mv_album_stage">
                    <button type="button" class="mayhen_mv_album_nav" data-mv-album-prev aria-label="Ảnh trước">&lsaquo;</button>
                    <img class="mayhen_mv_album_img" data-mv-album-img alt="Ảnh cưới {{ $groomName }} &amp; {{ $brideName }}">
                    <button type="button" class="mayhen_mv_album_nav" data-mv-album-next aria-label="Ảnh tiếp">&rsaquo;</button>
                </div>
                <p class="mayhen_mv_album_counter" data-mv-album-counter>1 / 1</p>
            </div>
        </div>

        {{-- Shared Live DJ Music Deck & Multi-Hour Admin Playlist Drawer (VIP Code / Host can switch track & seek!) --}}
        <aside class="mayhen_mv_drawer mayhen_mv_dj_deck_drawer" data-mv-dj-deck-drawer hidden role="dialog" aria-label="Bàn Nhạc DJ Trực Tiếp">
            <div class="mayhen_mv_drawer_head">
                <h3>🎧 Bàn Nhạc DJ — Danh Sách Phát</h3>
                <button type="button" class="mayhen_mv_drawer_close" data-mv-close-dj-deck aria-label="Đóng">&times;</button>
            </div>
            <div class="mayhen_mv_drawer_body mayhen_mv_dj_deck_body">
                <div class="mayhen_mv_dj_perm_banner" data-mv-dj-perm-note>
                    🔒 Chỉ khách có mã VIP hoặc Chủ tiệc mới có quyền đổi bài &amp; tua nhạc.
                </div>

                <div class="mayhen_mv_dj_now_card">
                    <div class="mayhen_mv_dj_now_top">
                        <span class="mayhen_mv_pill mayhen_mv_pill--gold" data-mv-dj-now-badge>ĐANG PHÁT ĐỒNG BỘ</span>
                        <small class="mayhen_mv_dj_now_total" data-mv-dj-total-meta>0 bài • 00:00</small>
                    </div>
                    <strong class="mayhen_mv_dj_now_title" data-mv-dj-now-title>Chưa chọn bài nhạc</strong>
                    <small class="mayhen_mv_dj_now_artist" data-mv-dj-now-artist>DJ Mây Hẹn</small>
                    <small class="mayhen_mv_dj_now_by" data-mv-dj-updated-by></small>
                    <small class="mayhen_mv_dj_spatial_meta" data-mv-dj-spatial-meta>📍 Âm thanh sân khấu: 100% (tự lớn dần khi lại gần)</small>

                    <div class="mayhen_mv_dj_seek_wrap">
                        <input type="range" class="mayhen_mv_dj_seek" data-mv-dj-seek min="0" max="240" value="0" step="1" aria-label="Tua thời gian phát nhạc">
                        <div class="mayhen_mv_dj_time_row">
                            <span data-mv-dj-cur-time>00:00</span>
                            <span data-mv-dj-dur-time>00:00</span>
                        </div>
                    </div>

                    <div class="mayhen_mv_dj_transport">
                        <button type="button" class="mayhen_mv_dj_ctrl" data-mv-dj-prev title="Bài trước">⏮</button>
                        <button type="button" class="mayhen_mv_dj_ctrl mayhen_mv_dj_ctrl--play" data-mv-dj-play-toggle title="Phát / Tạm dừng">⏸ Dừng</button>
                        <button type="button" class="mayhen_mv_dj_ctrl" data-mv-dj-next title="Bài tiếp theo">⏭</button>
                        <label class="mayhen_mv_dj_vol_wrap" title="Âm lượng cá nhân của bạn">
                            <span>🔊</span>
                            <input type="range" class="mayhen_mv_dj_vol" data-mv-dj-vol min="0" max="100" value="78" aria-label="Âm lượng cá nhân">
                        </label>
                    </div>
                </div>

                <div class="mayhen_mv_dj_list_head">
                    <strong>📋 Danh Sách Nhạc DJ</strong>
                    <small data-mv-dj-list-hint>Bấm bài bất kỳ để đổi nhạc (Mã VIP)</small>
                </div>
                <div class="mayhen_mv_dj_playlist" data-mv-dj-playlist></div>
            </div>
        </aside>

        {{-- Hidden 1x1 YouTube Audio Engine Mount (for Admin YouTube Nonstop 1-3h DJ Sets) --}}
        <div class="mayhen_mv_dj_yt_host" data-mv-dj-yt-host aria-hidden="true"></div>

        {{-- Studio Camera Speedlight Flash & 3-2-1 Countdown Overlay --}}
        <div class="mayhen_mv_photo_flash" data-mv-photo-flash hidden aria-hidden="true"></div>
        <div class="mayhen_mv_photo_countdown" data-mv-photo-countdown hidden aria-live="assertive">3</div>

        {{-- Captured 3D Photobooth Photo Preview & Save Confirmation Modal --}}
        <div class="mayhen_mv_album_modal" data-mv-photo-modal hidden role="dialog" aria-modal="true" aria-label="Xem trước ảnh kỷ niệm Photobooth 3D">
            <div class="mayhen_mv_photo_card">
                <div class="mayhen_mv_drawer_head">
                    <h3>📸 Ảnh Kỷ Niệm Photobooth 3D</h3>
                    <button type="button" class="mayhen_mv_drawer_close" data-mv-photo-close aria-label="Đóng">&times;</button>
                </div>
                <div class="mayhen_mv_photo_preview_wrap">
                    <img class="mayhen_mv_photo_preview_img" data-mv-photo-preview alt="Ảnh chụp từ ống kính Photobooth 3D">
                </div>
                <p class="mayhen_mv_photo_prompt" data-mv-photo-prompt>Bạn có muốn lưu bức ảnh kỷ niệm này về máy tính hoặc điện thoại không?</p>
                <div class="mayhen_mv_photo_actions">
                    <button type="button" class="mayhen_mv_btn mayhen_mv_btn--primary" data-mv-photo-save>💾 Lưu Ảnh Về Máy</button>
                    <button type="button" class="mayhen_mv_btn mayhen_mv_btn--gold" data-mv-photo-retake>📸 Chụp Lại (3s)</button>
                    <button type="button" class="mayhen_mv_btn mayhen_mv_btn--ghost" data-mv-photo-discard>Không Lưu</button>
                </div>
            </div>
        </div>

        {{-- Clean Reusable NPC Story, Menu & Wedding Guide Dialog --}}
        <div class="mayhen_mv_album_modal" data-mv-npc-dialog hidden role="dialog" aria-modal="true" aria-label="Thông tin từ nhân vật lễ cưới">
            <div class="mayhen_mv_npc_card">
                <div class="mayhen_mv_drawer_head">
                    <div class="mayhen_mv_npc_head_info">
                        <img class="mayhen_mv_npc_avatar" data-mv-npc-avatar alt="" width="48" height="48">
                        <div>
                            <h3 data-mv-npc-title>Nhân Vật Lễ Cưới</h3>
                            <small class="mayhen_mv_npc_sub" data-mv-npc-sub></small>
                        </div>
                    </div>
                    <button type="button" class="mayhen_mv_drawer_close" data-mv-npc-close aria-label="Đóng">&times;</button>
                </div>
                <div class="mayhen_mv_npc_body" data-mv-npc-body></div>
                <div class="mayhen_mv_npc_footer" data-mv-npc-footer></div>
            </div>
        </div>

        {{-- Fullscreen Wedding Video Modal (Optional Expand From Right Stage LED Screen) --}}
        <div class="mayhen_mv_album_modal" data-mv-video-modal hidden role="dialog" aria-modal="true" aria-label="Xem video cưới màn hình lớn">
            <div class="mayhen_mv_photo_card">
                <div class="mayhen_mv_drawer_head">
                    <h3>🎬 Video Cưới — {{ $groomName }} &amp; {{ $brideName }}</h3>
                    <button type="button" class="mayhen_mv_drawer_close" data-mv-video-close aria-label="Đóng">&times;</button>
                </div>
                <div class="mayhen_mv_video_modal_stage" data-mv-video-modal-stage></div>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/metaverse-world.js') }}"></script>
@endpush
