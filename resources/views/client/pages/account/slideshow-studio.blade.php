@extends('client.layouts.master')

@php
    $groomName = $wedding->groom_name ?? 'Chú Rể';
    $brideName = $wedding->bride_name ?? 'Cô Dâu';
    $pageTitle = 'Slide Trình Chiếu 16:9 — ' . $groomName . ' & ' . $brideName;
@endphp

@section('page_title', $pageTitle)

@push('styles')
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600&family=Dancing+Script:wght@500;600;700&family=Oswald:wght@600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/client/css/pages/slideshow-player.css') }}?v={{ file_exists(public_path('assets/client/css/pages/slideshow-player.css')) ? filemtime(public_path('assets/client/css/pages/slideshow-player.css')) : '2.0' }}">
    <link rel="stylesheet" href="{{ asset('assets/client/css/pages/slideshow-dkbd.css') }}?v={{ file_exists(public_path('assets/client/css/pages/slideshow-dkbd.css')) ? filemtime(public_path('assets/client/css/pages/slideshow-dkbd.css')) : '1.0' }}">
    <link rel="stylesheet" href="{{ asset('assets/client/css/pages/slideshow-studio.css') }}?v={{ file_exists(public_path('assets/client/css/pages/slideshow-studio.css')) ? filemtime(public_path('assets/client/css/pages/slideshow-studio.css')) : '2.0' }}">
@endpush

@section('content')
<div class="mayhen_slideshow_studio_wrap" @if($hasPlusAccess) data-ms-studio @endif>
    {{-- Top Bar --}}
    <div class="mayhen_slideshow_studio_topbar">
        <div class="mayhen_slideshow_studio_top_left">
            <a href="{{ route('account.invitations') }}" class="mayhen_slideshow_studio_back">
                ← Thiệp Của Tôi
            </a>
            <div>
                <h1 class="mayhen_slideshow_studio_heading">Slide Trình Chiếu Tiệc Cưới 16:9</h1>
                <p class="mayhen_slideshow_studio_sub">
                    Thiệp: <strong>{{ $groomName }} &amp; {{ $brideName }}</strong>
                    &bull; Hạng hiện tại: <strong>{{ $effectivePlanLabel }}</strong>
                    @if($invitation->expires_at)
                        &bull; Link tồn tại đến: <strong>{{ $invitation->expires_at->format('d/m/Y') }}</strong>
                    @endif
                </p>
            </div>
        </div>

        @if($hasPlusAccess)
            <div class="mayhen_slideshow_studio_top_actions">
                <button type="button" class="mayhen_slideshow_studio_btn" data-ms-copy-link>Chép Link Trình Chiếu</button>
                <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="mayhen_slideshow_studio_btn">Mở Fullscreen 16:9 ↗</a>
                <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--gold" data-ms-save>Lưu Slide Trình Chiếu</button>
            </div>
        @endif
    </div>

    @if(!$hasPlusAccess)
        {{-- Upgrade Gate for Free / Premium users --}}
        <section class="mayhen_slideshow_upgrade_card">
            <span class="mayhen_slideshow_upgrade_badge">Đặc Quyền Gói Plus &amp; Pro VIP</span>
            <h2 class="mayhen_slideshow_upgrade_title">Phim Ảnh Cưới Trình Chiếu 16:9 — Định Mệnh Có Em</h2>
            <p class="mayhen_slideshow_upgrade_desc">
                15 phân cảnh biên đạo theo nhịp phim cưới điện ảnh (Xanh Ngọc Lục Bảo &amp; Vàng Kim cổ điển, mở màn rèm sáng, Song Hỷ, đĩa than Vinyl xoay 360°, bố cục 2–3–4 ảnh tạp chí) — tự động lấy thông tin &amp; ảnh từ thiệp cưới <strong>{{ $groomName }} &amp; {{ $brideName }}</strong>, phát lặp mượt 60fps trên mọi màn hình LED sảnh tiệc.
            </p>

            <div style="display:flex; justify-content:center; gap:12px; flex-wrap:wrap;">
                <a href="{{ route('checkout.show', 'plus') }}" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--gold">
                    Nâng Cấp Gói Plus (Mở Khóa Ngay)
                </a>
                <a href="{{ route('pricing') }}" class="mayhen_slideshow_studio_btn">
                    So Sánh Gói Plus &amp; Pro
                </a>
            </div>
        </section>
    @else
        @if($isInvitationExpired)
            <div style="background:#FFF3F2; border:1px solid #F5C2C0; color:#8E2420; padding:12px 16px; border-radius:10px; margin-bottom:16px; font-size:13px;">
                <strong>Lưu ý:</strong> Thiệp cưới này đã hết hạn lưu trữ nên đường link Slide Trình Chiếu công khai hiện cũng đã tạm ngưng hiển thị. Hãy gia hạn thiệp để tiếp tục phát trình chiếu.
            </div>
        @endif

        {{-- Thanh Chọn Nhanh Mẫu Slide 16:9 Nổi Bật Ngay Đầu Trang --}}
        <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; background:#FFFFFF; border:1px solid #E8DFD3; border-radius:12px; padding:10px 14px; margin-bottom:14px;">
            <span style="font-size:12px; font-weight:700; letter-spacing:0.04em; text-transform:uppercase; color:#6B6258;">
                Chọn Mẫu Phim Slide 16:9:
            </span>
            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; flex:1;">
                @foreach($templates as $tpl)
                    <button type="button" class="mayhen_slideshow_studio_tpl_card" data-template-pick="{{ $tpl['key'] }}" style="padding:7px 12px;">
                        <span class="mayhen_slideshow_studio_tpl_swatch" style="width:40px; height:24px; background: {{ $tpl['preview_bg'] }};"></span>
                        <span>
                            <span class="mayhen_slideshow_studio_tpl_name" style="font-size:13px;">{{ $tpl['name'] }}</span>
                            <span class="mayhen_slideshow_studio_tpl_badge">{{ $tpl['badge'] }}</span>
                        </span>
                    </button>
                @endforeach
            </div>
        </div>

        <div class="mayhen_slideshow_studio_grid">
            {{-- LEFT PANEL: 15 CHOREOGRAPHED SCENES --}}
            <aside class="mayhen_slideshow_studio_panel">
                <div class="mayhen_slideshow_studio_panel_head">
                    <h2 class="mayhen_slideshow_studio_panel_title" data-ms-scene-count-title>Danh Sách Phân Cảnh</h2>
                    <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--sm" data-ms-reset-slides title="Đồng bộ lại các cảnh từ thiệp cưới">↻ Đồng bộ</button>
                </div>
                <div class="mayhen_slideshow_studio_slide_list" data-ms-slide-list></div>
            </aside>

            {{-- CENTER PANEL: 16:9 CINEMA STAGE + DOCKED HUD BELOW --}}
            <section class="mayhen_slideshow_studio_center">
                <div class="mayhen_slideshow_studio_canvas_bar">
                    <div class="mayhen_slideshow_studio_canvas_group">
                        <span class="mayhen_slideshow_studio_ctx_badge" data-ms-scene-badge>Cảnh 01 / 15</span>
                        <span style="font-size:12px; color:#6B6258;">Kéo trực tiếp trên từng khung ảnh để căn khuôn mặt</span>
                    </div>
                    <div class="mayhen_slideshow_studio_canvas_group">
                        <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--primary mayhen_slideshow_studio_btn--sm" data-ms-toggle-preview>▶ Xem thử chuyển động phim</button>
                    </div>
                </div>

                <div class="mayhen_slideshow_studio_stage_box" data-ms-stage-box>
                    <div class="mayhen_slideshow_stage mayhen_slideshow_stage--embedded is-interactive" data-ms-preview-stage>
                        <div class="mayhen_slideshow_slides" data-ms-slides></div>
                        <canvas class="mayhen_slideshow_particles" data-ms-particles aria-hidden="true"></canvas>
                    </div>

                    <div class="mayhen_slideshow_hud mayhen_slideshow_hud--docked" role="toolbar" aria-label="Điều khiển xem trước">
                        <div class="mayhen_slideshow_hud_group">
                            <button type="button" class="mayhen_slideshow_hud_btn" data-ms-action="prev" title="Cảnh trước">‹</button>
                            <button type="button" class="mayhen_slideshow_hud_btn" data-ms-action="toggle-play" title="Phát thử"></button>
                            <button type="button" class="mayhen_slideshow_hud_btn" data-ms-action="next" title="Cảnh sau">›</button>
                            <button type="button" class="mayhen_slideshow_hud_btn" data-ms-action="restart" title="Phát lại từ cảnh 1">↺</button>
                        </div>
                        <div class="mayhen_slideshow_progress_track">
                            <div class="mayhen_slideshow_progress_fill" data-ms-progress></div>
                        </div>
                        <div class="mayhen_slideshow_hud_group">
                            <span class="mayhen_slideshow_hud_counter" data-ms-counter>1 / 15</span>
                            <button type="button" class="mayhen_slideshow_hud_btn" data-ms-action="fullscreen" title="Phóng to xem thử">⛶</button>
                        </div>
                    </div>

                    <div class="mayhen_slideshow_studio_stage_meta">
                        <span>Tỷ lệ khung hình khóa chuẩn <strong>16:9 Full HD</strong> (1920 × 1080) &bull; Bấm chọn bất kỳ ảnh nào trên khung để thay ảnh hoặc giữ chuột kéo căn vị trí.</span>
                    </div>
                </div>

                <div class="mayhen_slideshow_studio_link_bar">
                    <div>
                        <strong style="display:block; color:#1F1D1A; margin-bottom:2px;">Đường link trình chiếu 16:9 công khai (tự lặp vô hạn):</strong>
                        <span class="mayhen_slideshow_studio_link_code">{{ $publicUrl }}</span>
                    </div>
                    <div style="display:flex; gap:8px;">
                        <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--sm" data-ms-copy-link>Sao chép</button>
                        <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--primary mayhen_slideshow_studio_btn--sm">Chiếu Ngay</a>
                    </div>
                </div>
            </section>

            {{-- RIGHT PANEL: SCENE EDITOR + MUSIC & SETTINGS --}}
            <aside class="mayhen_slideshow_studio_panel">
                <div class="mayhen_slideshow_studio_tabs" role="tablist">
                    <button type="button" class="mayhen_slideshow_studio_tab is-active" data-studio-tab="scene">Chỉnh Cảnh Này</button>
                    <button type="button" class="mayhen_slideshow_studio_tab" data-studio-tab="settings">Mẫu &amp; Nhạc</button>
                </div>

                {{-- TAB 1: EDIT CURRENT SCENE --}}
                <div class="mayhen_slideshow_studio_tab_body" data-studio-pane="scene">
                    <div class="mayhen_slideshow_studio_field">
                        <label class="mayhen_slideshow_studio_label">Chọn ảnh cần thay trong cảnh này</label>
                        <div class="mayhen_slideshow_studio_presets" data-ms-slot-buttons></div>
                    </div>

                    <div class="mayhen_slideshow_studio_field">
                        <label class="mayhen_slideshow_studio_label">Tải ảnh mới từ máy</label>
                        <input type="file" accept="image/*" class="mayhen_slideshow_studio_input" data-ms-upload-photo>
                    </div>

                    <div class="mayhen_slideshow_studio_field">
                        <label class="mayhen_slideshow_studio_label">Hoặc chọn nhanh 1 chạm từ Album thiệp cưới</label>
                        <div class="mayhen_slideshow_studio_photo_grid" data-ms-photo-grid></div>
                    </div>

                    <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--sm" data-ms-reset-focus>
                        Căn giữa lại khung ảnh đang chọn
                    </button>

                    <div class="mayhen_slideshow_studio_field" data-field-wrap="eyebrow">
                        <label class="mayhen_slideshow_studio_label">Dòng chữ nhỏ phía trên</label>
                        <input type="text" class="mayhen_slideshow_studio_input" data-scene-field="eyebrow">
                    </div>

                    <div class="mayhen_slideshow_studio_field" data-field-wrap="title">
                        <label class="mayhen_slideshow_studio_label">Tiêu đề thư pháp / Tên chính</label>
                        <textarea class="mayhen_slideshow_studio_textarea" style="min-height:48px;" data-scene-field="title"></textarea>
                    </div>

                    <div class="mayhen_slideshow_studio_field" data-field-wrap="subtitle">
                        <label class="mayhen_slideshow_studio_label">Dòng tiêu đề phụ</label>
                        <input type="text" class="mayhen_slideshow_studio_input" data-scene-field="subtitle">
                    </div>

                    <div class="mayhen_slideshow_studio_field" data-field-wrap="body">
                        <label class="mayhen_slideshow_studio_label">Lời nhắn / Câu chuyện</label>
                        <textarea class="mayhen_slideshow_studio_textarea" data-scene-field="body"></textarea>
                    </div>

                    <div class="mayhen_slideshow_studio_field" data-field-wrap="date_text">
                        <label class="mayhen_slideshow_studio_label">Ngày cưới hiển thị</label>
                        <input type="text" class="mayhen_slideshow_studio_input" data-scene-field="date_text">
                    </div>

                    <div class="mayhen_slideshow_studio_field">
                        <label class="mayhen_slideshow_studio_label">Thời lượng chiếu cảnh này</label>
                        <div class="mayhen_slideshow_studio_presets">
                            <button type="button" class="mayhen_slideshow_studio_preset_btn" data-dur-preset="8000">8 giây</button>
                            <button type="button" class="mayhen_slideshow_studio_preset_btn" data-dur-preset="11000">11 giây</button>
                            <button type="button" class="mayhen_slideshow_studio_preset_btn" data-dur-preset="13000">13 giây</button>
                            <button type="button" class="mayhen_slideshow_studio_preset_btn" data-dur-preset="15000">15 giây</button>
                        </div>
                    </div>
                </div>

                {{-- TAB 2: TEMPLATES, MUSIC & GENERAL SETTINGS --}}
                <div class="mayhen_slideshow_studio_tab_body" data-studio-pane="settings" hidden>
                    <div class="mayhen_slideshow_studio_field">
                        <label class="mayhen_slideshow_studio_label">Chọn Mẫu Phim Ảnh Cưới 16:9</label>
                        <div class="mayhen_slideshow_studio_tpl_list">
                            @foreach($templates as $tpl)
                                <button type="button" class="mayhen_slideshow_studio_tpl_card" data-template-pick="{{ $tpl['key'] }}">
                                    <span class="mayhen_slideshow_studio_tpl_swatch" style="background: {{ $tpl['preview_bg'] }};"></span>
                                    <span>
                                        <span class="mayhen_slideshow_studio_tpl_name">{{ $tpl['name'] }}</span>
                                        <span class="mayhen_slideshow_studio_tpl_badge">{{ $tpl['badge'] }}</span>
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="mayhen_slideshow_studio_field">
                        <label class="mayhen_slideshow_studio_label">Tiêu đề trang trình chiếu</label>
                        <input type="text" class="mayhen_slideshow_studio_input" data-global="title">
                    </div>

                    <div class="mayhen_slideshow_studio_field">
                        <label class="mayhen_slideshow_studio_label">Nhạc nền trình chiếu</label>
                        <select class="mayhen_slideshow_studio_select" data-global="music_url">
                            <option value="">— Không phát nhạc nền —</option>
                            @foreach($musicTracks as $track)
                                <option value="{{ $track['url'] }}">{{ $track['label'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div style="display:flex; flex-direction:column; gap:9px; font-size:13px; color:#3D362D;">
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                            <input type="checkbox" data-global="loop_mode"> Tự động phát lặp lại liên tục (LED Loop)
                        </label>
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                            <input type="checkbox" data-global="is_published"> Cho phép xem qua link trình chiếu công khai
                        </label>
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                            <input type="checkbox" data-theme="subtle_dust"> Ánh bụi vàng dịu nhẹ trên nền xanh lục bảo
                        </label>
                    </div>

                    <button type="button" class="mayhen_slideshow_studio_btn" data-ms-reset-slides>
                        ↻ Đồng bộ lại toàn bộ 15 cảnh từ thiệp cưới
                    </button>
                </div>
            </aside>
        </div>

        <div class="mayhen_slideshow_studio_toast" data-ms-toast role="status" aria-live="polite"></div>

        @php
            $studioPayload = [
                'csrf' => csrf_token(),
                'invitation_id' => $invitation->id,
                'save_url' => route('account.slideshow.save', $invitation->id),
                'reset_url' => route('account.slideshow.reset', $invitation->id),
                'upload_url' => route('invitation.uploadAsset'),
                'public_url' => $publicUrl,
                'slideshow' => $slideshow,
                'invitation_photos' => $invitationPhotos,
            ];
        @endphp
        <script type="application/json" id="mayhen_slideshow_studio_data">@json($studioPayload)</script>
    @endif
</div>
@endsection

@if($hasPlusAccess)
    @push('scripts')
        <script type="module" src="{{ asset('assets/client/js/pages/slideshow-studio.js') }}?v={{ file_exists(public_path('assets/client/js/pages/slideshow-studio.js')) ? filemtime(public_path('assets/client/js/pages/slideshow-studio.js')) : '2.0' }}"></script>
    @endpush
@endif
