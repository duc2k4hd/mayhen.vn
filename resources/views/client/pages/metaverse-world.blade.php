@extends('client.layouts.master')

@php
    $groomName = $profile['groom_name'] ?? 'Chú Rể';
    $brideName = $profile['bride_name'] ?? 'Cô Dâu';
    $eventTitle = $profile['event_title'] ?? "Đám Cưới 3D Online — {$groomName} & {$brideName}";
@endphp

@section('page_title', $eventTitle . ' — Mayhen Wedding Metaverse')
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
                <img
                    class="mayhen_mv_lobby_cover"
                    src="{{ $profile['cover_photo_url'] ?? '/assets/virtual-venues/royal-crimson-marquee/v1/media/hero-couple.webp' }}"
                    alt="{{ $eventTitle }}"
                >
                <div class="mayhen_mv_lobby_badges">
                    <span class="mayhen_mv_pill">{{ $event->status_label }}</span>
                    @if($isHostPreview)
                        <span class="mayhen_mv_pill mayhen_mv_pill--gold">Chế Độ Chủ Thiệp</span>
                    @endif
                </div>
                <h1 class="mayhen_mv_lobby_title">{{ $eventTitle }}</h1>
                <p class="mayhen_mv_lobby_couple">{{ $groomName }} &amp; {{ $brideName }}</p>
                <p class="mayhen_mv_lobby_meta">
                    {{ $profile['venue_name'] ?? 'Cung Điện Rạp Đỏ Hoàng Gia' }} &bull;
                    Hoạt động 72h: {{ $event->opens_at->copy()->setTimezone($event->timezone)->format('H:i d/m') }}
                    → {{ $event->closes_at->copy()->setTimezone($event->timezone)->format('H:i d/m/Y') }}
                </p>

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
                            <p>Đúng <strong>{{ $event->opens_at->copy()->setTimezone($event->timezone)->format('H:i \n\g\à\y d/m/Y') }}</strong> (giờ Việt Nam), cánh cổng Cung Điện Tiệc Cưới 3D sẽ tự động mở đón khách mời.</p>
                        @else
                            <h2>Sự Kiện Đám Cưới 3D Đã Kết Thúc</h2>
                            <p>Cảm ơn Quý khách đã tham dự và lưu giữ những kỷ niệm đẹp cùng {{ $groomName }} &amp; {{ $brideName }}.</p>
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
                            <span>Chọn Nhân Vật 3D Của Bạn (Người khác sẽ thấy nhân vật này)</span>
                            <div class="mayhen_mv_avatar_grid" data-mv-avatar-grid>
                                @foreach($bootstrap['avatars'] as $av)
                                    @php
                                        $restricted = !empty($av['restricted_roles']) && !$isHostPreview;
                                    @endphp
                                    @continue($restricted)
                                    <label class="mayhen_mv_avatar_item">
                                        <input type="radio" name="avatar_id" value="{{ $av['id'] }}" @checked($loop->first)>
                                        <span class="mayhen_mv_avatar_card">
                                            <span class="mayhen_mv_avatar_dot" data-color="{{ $av['accent'] }}"></span>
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
                                <select name="preferred_quality" class="mayhen_mv_input">
                                    <option value="auto" selected>Tự động theo thiết bị (Khuyên dùng)</option>
                                    <option value="ultra">Ultra — Siêu nét, Phản chiếu &amp; Bloom</option>
                                    <option value="high">High — Sắc nét, Đổ bóng mượt</option>
                                    <option value="medium">Medium — Cân bằng điện thoại phổ thông</option>
                                    <option value="low">Low — Tối ưu máy yếu / 4G</option>
                                    <option value="viewer">Ultra Low — Chế độ Xem 2D &amp; Livestream</option>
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
                <small>Góc nhìn FPV / TPV &bull; Di chuyển WASD / Joystick &bull; Nhấp vào khách khác để tương tác</small>
            </div>
        </div>

        {{-- Top HUD Bar --}}
        <header class="mayhen_mv_hud_top">
            <div class="mayhen_mv_hud_brand">
                <strong data-mv-hud-title>{{ $groomName }} &amp; {{ $brideName }}</strong>
                <span class="mayhen_mv_hud_zone" data-mv-hud-zone>Quảng Trường Trung Tâm</span>
            </div>
            <div class="mayhen_mv_hud_live_chips">
                <span class="mayhen_mv_chip" data-mv-hud-phase>Lịch trình: Đang đồng bộ</span>
                <span class="mayhen_mv_chip" data-mv-hud-online>1 đang online</span>
                <span class="mayhen_mv_chip" data-mv-hud-fps>-- FPS</span>
                <select class="mayhen_mv_quality_select" data-mv-quality-select aria-label="Chất lượng đồ họa">
                    <option value="ultra">Ultra</option>
                    <option value="high" selected>High</option>
                    <option value="medium">Medium</option>
                    <option value="low">Low</option>
                    <option value="viewer">2D Viewer</option>
                </select>
                <button type="button" class="mayhen_mv_chip_btn" data-mv-toggle-cam>👁️ FPV</button>
                <button type="button" class="mayhen_mv_chip_btn" data-mv-toggle-dnd>🔔 Nhận mời</button>
                <button type="button" class="mayhen_mv_chip_btn" data-mv-toggle-audio>🔊 Nhạc</button>
            </div>
        </header>

        {{-- Host Announcement Banner --}}
        <div class="mayhen_mv_announcement" data-mv-announcement hidden role="status"></div>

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

        {{-- Emote Selector Bar --}}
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

        {{-- Bottom Action Dock --}}
        <div class="mayhen_mv_hud_bottom">
            <button type="button" class="mayhen_mv_dock_btn" data-mv-find-seat>🪑 Tìm Bàn</button>
            <button type="button" class="mayhen_mv_dock_btn" data-mv-open-tables>🗺️ 16 Bàn</button>
            <button type="button" class="mayhen_mv_dock_btn" data-mv-stand-up hidden>🚶 Đứng Dậy</button>
            <button type="button" class="mayhen_mv_dock_btn" data-mv-toggle-emotes>✨ Biểu Cảm</button>
            <button type="button" class="mayhen_mv_dock_btn" data-mv-open-chat hidden>💬 Nhóm Chat</button>
            <button type="button" class="mayhen_mv_dock_btn" data-mv-tour>🎬 Tour</button>
            <button type="button" class="mayhen_mv_dock_btn" data-mv-fireworks>🎆 Pháo Hoa</button>
            <a href="{{ $bootstrap['endpoints']['invitation_url'] }}" class="mayhen_mv_dock_btn">💌 Thiệp Gốc</a>
        </div>

        {{-- Mobile Virtual Analog Joystick & Action Buttons --}}
        <div class="mayhen_mv_mobile_controls" data-mv-mobile-controls>
            <div class="mayhen_mv_joystick" data-mv-joystick aria-label="Joystick di chuyển">
                <div class="mayhen_mv_joystick_knob" data-mv-joystick-knob></div>
            </div>
            <div class="mayhen_mv_mobile_btns">
                <button type="button" class="mayhen_mv_mob_btn" data-mv-mob-sprint>Chạy</button>
                <button type="button" class="mayhen_mv_mob_btn" data-mv-mob-jump>Nhảy</button>
            </div>
        </div>

        {{-- Banquet Table & Seat Picker Drawer --}}
        <aside class="mayhen_mv_drawer" data-mv-tables-drawer hidden>
            <div class="mayhen_mv_drawer_head">
                <h3>16 Bàn Tiệc &amp; Chọn Ghế Ngồi</h3>
                <button type="button" class="mayhen_mv_drawer_close" data-mv-close-drawer>&times;</button>
            </div>
            <div class="mayhen_mv_drawer_body" data-mv-tables-list></div>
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

        {{-- Toast Notifications --}}
        <div class="mayhen_mv_world_toast" data-mv-world-toast hidden role="status" aria-live="polite"></div>
    </section>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/metaverse-world.js') }}"></script>
@endpush
