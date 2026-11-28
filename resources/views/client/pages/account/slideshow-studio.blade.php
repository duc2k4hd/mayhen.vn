@extends('client.layouts.master')

@php
    $groomName = $wedding->groom_name ?? 'Chú Rể';
    $brideName = $wedding->bride_name ?? 'Cô Dâu';
    $pageTitle = 'Slide Trình Chiếu 16:9 — ' . $groomName . ' & ' . $brideName;
@endphp

@section('page_title', $pageTitle)

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/client/css/pages/slideshow-player.css') }}?v={{ file_exists(public_path('assets/client/css/pages/slideshow-player.css')) ? filemtime(public_path('assets/client/css/pages/slideshow-player.css')) : '1.0' }}">
    <link rel="stylesheet" href="{{ asset('assets/client/css/pages/slideshow-studio.css') }}?v={{ file_exists(public_path('assets/client/css/pages/slideshow-studio.css')) ? filemtime(public_path('assets/client/css/pages/slideshow-studio.css')) : '1.0' }}">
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
            <h2 class="mayhen_slideshow_upgrade_title">Trình Chiếu Màn Hình LED 16:9 Độc Bản Như Video Điện Ảnh</h2>
            <p class="mayhen_slideshow_upgrade_desc">
                Biến thiệp cưới <strong>{{ $groomName }} &amp; {{ $brideName }}</strong> thành bản trình chiếu 16:9 tự động phát lặp vô hạn qua đường link riêng — chọn 1 trong 5 mẫu có sẵn, bấm kéo thả trực tiếp từng dòng chữ &amp; bức ảnh như Canva/PowerPoint và phát mượt 60fps trên mọi màn hình LED, máy chiếu, TV.
            </p>

            <div class="mayhen_slideshow_upgrade_grid">
                @foreach($templates as $tpl)
                    <div class="mayhen_slideshow_upgrade_tpl">
                        <div class="mayhen_slideshow_upgrade_tpl_preview" style="background: {{ $tpl['preview_bg'] }};">
                            <span>{{ $tpl['name'] }}</span>
                        </div>
                        <div class="mayhen_slideshow_upgrade_tpl_body">
                            <strong style="display:block; font-size:12px; color:#1F1D1A;">{{ $tpl['name'] }}</strong>
                            <span style="display:block; font-size:11px; color:#8A6F4D; margin-top:2px;">{{ $tpl['badge'] }}</span>
                        </div>
                    </div>
                @endforeach
            </div>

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

        <div class="mayhen_slideshow_studio_grid">
            {{-- LEFT PANEL: SLIDE LIST --}}
            <aside class="mayhen_slideshow_studio_panel">
                <div class="mayhen_slideshow_studio_panel_head">
                    <h2 class="mayhen_slideshow_studio_panel_title">Danh Sách Slide</h2>
                    <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--sm" data-ms-add-slide>+ Thêm</button>
                </div>
                <div class="mayhen_slideshow_studio_slide_list" data-ms-slide-list></div>
            </aside>

            {{-- CENTER PANEL: CANVA/POWERPOINT DIRECT-MANIPULATION 16:9 CANVAS --}}
            <section class="mayhen_slideshow_studio_center">
                <div class="mayhen_slideshow_studio_canvas_bar">
                    <div class="mayhen_slideshow_studio_canvas_group">
                        <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--sm" data-ms-add-el="text">+ Thêm Chữ</button>
                        <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--sm" data-ms-add-el="image">+ Thêm Ảnh</button>
                        <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--sm" data-ms-undo title="Hoàn tác (Ctrl+Z)">↶ Hoàn tác</button>
                    </div>
                    <div class="mayhen_slideshow_studio_canvas_group">
                        <span class="mayhen_slideshow_studio_ctx_badge" data-ms-selection-label>Đang chọn: Nền Slide</span>
                        <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--primary mayhen_slideshow_studio_btn--sm" data-ms-toggle-preview>▶ Xem thử như video</button>
                    </div>
                </div>

                <div class="mayhen_slideshow_studio_stage_box" data-ms-stage-box>
                    <div class="mayhen_slideshow_stage mayhen_slideshow_stage--embedded is-interactive" data-ms-preview-stage>
                        <div class="mayhen_slideshow_slides" data-ms-slides></div>
                        <canvas class="mayhen_slideshow_particles" data-ms-particles aria-hidden="true"></canvas>
                        <div class="mayhen_slideshow_frame_deco" aria-hidden="true"></div>
                        <div class="mayhen_slideshow_songhy" aria-hidden="true">囍</div>
                        <div class="mayhen_slideshow_letterbox mayhen_slideshow_letterbox--top" aria-hidden="true"></div>
                        <div class="mayhen_slideshow_letterbox mayhen_slideshow_letterbox--bottom" aria-hidden="true"></div>
                        <div class="mayhen_slideshow_grain" aria-hidden="true"></div>
                        <div class="mayhen_slideshow_guide mayhen_slideshow_guide--v" data-ms-guide-v aria-hidden="true"></div>
                        <div class="mayhen_slideshow_guide mayhen_slideshow_guide--h" data-ms-guide-h aria-hidden="true"></div>
                    </div>

                    <div class="mayhen_slideshow_hud mayhen_slideshow_hud--docked" role="toolbar" aria-label="Điều khiển xem trước">
                        <div class="mayhen_slideshow_hud_group">
                            <button type="button" class="mayhen_slideshow_hud_btn" data-ms-action="prev" title="Slide trước">‹</button>
                            <button type="button" class="mayhen_slideshow_hud_btn" data-ms-action="toggle-play" title="Phát thử"></button>
                            <button type="button" class="mayhen_slideshow_hud_btn" data-ms-action="next" title="Slide sau">›</button>
                        </div>
                        <div class="mayhen_slideshow_progress_track">
                            <div class="mayhen_slideshow_progress_fill" data-ms-progress></div>
                        </div>
                        <div class="mayhen_slideshow_hud_group">
                            <span class="mayhen_slideshow_hud_counter" data-ms-counter>1 / 7</span>
                            <button type="button" class="mayhen_slideshow_hud_btn" data-ms-action="fullscreen" title="Phóng to xem thử">⛶</button>
                        </div>
                    </div>

                    <div class="mayhen_slideshow_studio_stage_meta">
                        <span><strong>Mẹo chỉnh nhanh:</strong> Kéo trực tiếp vùng nền để dịch chuyển ảnh nền lên/xuống/trái/phải &bull; Bấm chữ/ảnh để kéo vị trí &amp; kéo 4 góc &bull; Bấm đúp chữ để gõ trực tiếp.</span>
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

            {{-- RIGHT PANEL: CONTEXTUAL INSPECTOR (Auto-switches to Text / Image / Background) + Templates & Music --}}
            <aside class="mayhen_slideshow_studio_panel">
                <div class="mayhen_slideshow_studio_tabs" role="tablist">
                    <button type="button" class="mayhen_slideshow_studio_tab is-active" data-studio-tab="inspector" data-ms-inspector-tab-label>Chỉnh Slide</button>
                    <button type="button" class="mayhen_slideshow_studio_tab" data-studio-tab="theme">Mẫu &amp; Nhạc</button>
                </div>

                {{-- TAB 1: CONTEXTUAL INSPECTOR --}}
                <div class="mayhen_slideshow_studio_tab_body" data-studio-pane="inspector">
                    {{-- 1A. DEDICATED TEXT ELEMENT INSPECTOR --}}
                    <div class="mayhen_slideshow_studio_ctx_panel" data-ctx-panel="text" hidden>
                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">Nội dung chữ (hoặc bấm đúp trên slide để sửa)</label>
                            <textarea class="mayhen_slideshow_studio_textarea" data-el-input="text"></textarea>
                        </div>

                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">Kiểu phông chữ</label>
                            <div class="mayhen_slideshow_studio_presets mayhen_slideshow_studio_presets--3">
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-el-choice="font" data-val="serif">Sang trọng</button>
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-el-choice="font" data-val="sans">Hiện đại</button>
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-el-choice="font" data-val="script">Thư pháp</button>
                            </div>
                        </div>

                        <div class="mayhen_slideshow_studio_row2">
                            <div class="mayhen_slideshow_studio_field">
                                <label class="mayhen_slideshow_studio_label">Cỡ chữ</label>
                                <div class="mayhen_slideshow_studio_stepper">
                                    <button type="button" data-el-size-delta="-0.25">A−</button>
                                    <span data-el-size-display>2.4</span>
                                    <button type="button" data-el-size-delta="0.25">A+</button>
                                </div>
                            </div>
                            <div class="mayhen_slideshow_studio_field">
                                <label class="mayhen_slideshow_studio_label">Định dạng</label>
                                <div class="mayhen_slideshow_studio_row2" style="gap:5px;">
                                    <button type="button" class="mayhen_slideshow_studio_preset_btn" data-el-toggle="bold"><strong>B</strong> Đậm</button>
                                    <button type="button" class="mayhen_slideshow_studio_preset_btn" data-el-toggle="italic"><em>I</em> Nghiêng</button>
                                </div>
                            </div>
                        </div>

                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">Căn lề chữ</label>
                            <div class="mayhen_slideshow_studio_presets mayhen_slideshow_studio_presets--3">
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-el-choice="align" data-val="left">Trái</button>
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-el-choice="align" data-val="center">Giữa</button>
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-el-choice="align" data-val="right">Phải</button>
                            </div>
                        </div>

                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">Màu chữ</label>
                            <div class="mayhen_slideshow_studio_swatches">
                                <button type="button" class="mayhen_slideshow_studio_swatch" data-el-color="" title="Theo màu mẫu" style="background:linear-gradient(135deg,#fff 50%,#C5A880 50%);"></button>
                                <button type="button" class="mayhen_slideshow_studio_swatch" data-el-color="#FFFFFF" title="Trắng tinh" style="background:#FFFFFF;"></button>
                                <button type="button" class="mayhen_slideshow_studio_swatch" data-el-color="#F6E6C9" title="Kem ánh vàng" style="background:#F6E6C9;"></button>
                                <button type="button" class="mayhen_slideshow_studio_swatch" data-el-color="#E5C07B" title="Vàng hoàng gia" style="background:#E5C07B;"></button>
                                <button type="button" class="mayhen_slideshow_studio_swatch" data-el-color="#27211C" title="Đen than" style="background:#27211C;"></button>
                                <button type="button" class="mayhen_slideshow_studio_swatch" data-el-color="#7B1922" title="Đỏ rượu vang" style="background:#7B1922;"></button>
                                <input type="color" data-el-color-picker title="Chọn màu tự do" style="width:28px; height:28px; padding:0; border:1px solid #DDD4C7; border-radius:6px; cursor:pointer;">
                            </div>
                        </div>

                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">Khung nền chữ</label>
                            <div class="mayhen_slideshow_studio_presets mayhen_slideshow_studio_presets--3">
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-el-choice="bg_style" data-val="none">Không khung</button>
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-el-choice="bg_style" data-val="glass">Kính mờ</button>
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-el-choice="bg_style" data-val="pill">Nhãn bo tròn</button>
                            </div>
                        </div>

                        <div class="mayhen_slideshow_studio_row2">
                            <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--sm" data-el-action="center-x">Căn giữa ngang</button>
                            <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--sm" data-el-action="center-y">Căn giữa dọc</button>
                        </div>
                        <div class="mayhen_slideshow_studio_row2">
                            <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--sm" data-el-action="front">Đưa lên trên</button>
                            <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--sm" data-el-action="back">Đưa xuống dưới</button>
                        </div>
                        <div class="mayhen_slideshow_studio_row2">
                            <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--sm" data-el-action="dup">Nhân bản</button>
                            <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--sm mayhen_slideshow_studio_danger_btn" data-el-action="delete">Xóa chữ này</button>
                        </div>
                    </div>

                    {{-- 1B. DEDICATED IMAGE ELEMENT INSPECTOR --}}
                    <div class="mayhen_slideshow_studio_ctx_panel" data-ctx-panel="image" hidden>
                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">Thay ảnh mới từ máy</label>
                            <input type="file" accept="image/*" class="mayhen_slideshow_studio_input" data-ms-upload-target="element">
                        </div>

                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">Hoặc chọn nhanh 1 chạm từ Album thiệp</label>
                            <div class="mayhen_slideshow_studio_photo_grid" data-ms-photo-grid="element"></div>
                        </div>

                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">Kiểu khung ảnh</label>
                            <div class="mayhen_slideshow_studio_presets mayhen_slideshow_studio_presets--3">
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-el-choice="frame" data-val="rounded">Bo góc</button>
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-el-choice="frame" data-val="arch">Khung vòm</button>
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-el-choice="frame" data-val="circle">Hình tròn</button>
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-el-choice="frame" data-val="polaroid">Polaroid</button>
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-el-choice="frame" data-val="square">Vuông</button>
                            </div>
                        </div>

                        <div class="mayhen_slideshow_studio_row2">
                            <button type="button" class="mayhen_slideshow_studio_preset_btn" data-el-toggle="border">Viền vàng</button>
                            <button type="button" class="mayhen_slideshow_studio_preset_btn" data-el-toggle="shadow">Đổ bóng</button>
                        </div>

                        <div class="mayhen_slideshow_studio_row2">
                            <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--sm" data-el-action="center-x">Căn giữa ngang</button>
                            <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--sm" data-el-action="center-y">Căn giữa dọc</button>
                        </div>
                        <div class="mayhen_slideshow_studio_row2">
                            <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--sm" data-el-action="front">Đưa lên trên</button>
                            <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--sm" data-el-action="back">Đưa xuống dưới</button>
                        </div>
                        <div class="mayhen_slideshow_studio_row2">
                            <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--sm" data-el-action="dup">Nhân bản ảnh</button>
                            <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--sm mayhen_slideshow_studio_danger_btn" data-el-action="delete">Xóa ảnh này</button>
                        </div>
                    </div>

                    {{-- 1C. SLIDE BACKGROUND INSPECTOR (when clicking empty slide area) --}}
                    <div class="mayhen_slideshow_studio_ctx_panel" data-ctx-panel="background">
                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">Tên gợi nhớ slide</label>
                            <input type="text" class="mayhen_slideshow_studio_input" data-slide-field="label">
                        </div>

                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">Thay ảnh nền slide từ máy</label>
                            <input type="file" accept="image/*" class="mayhen_slideshow_studio_input" data-ms-upload-target="background">
                        </div>

                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">Chọn ảnh nền từ Album thiệp cưới</label>
                            <div class="mayhen_slideshow_studio_photo_grid" data-ms-photo-grid="background"></div>
                        </div>

                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">Căn chỉnh vùng hiển thị ảnh nền</label>
                            <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--sm" data-ms-toggle-bg-pan>
                                ✋ Bật kéo di chuyển ảnh nền trực tiếp
                            </button>
                            <div class="mayhen_slideshow_studio_presets mayhen_slideshow_studio_presets--3" style="margin-top:4px;">
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-bg-zoom-delta="-5">Thu nhỏ −</button>
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-bg-zoom-delta="5">Phóng to +</button>
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-bg-reset-pos>Căn giữa lại</button>
                            </div>
                        </div>

                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">Độ phủ tối nền (để chữ dễ đọc)</label>
                            <div class="mayhen_slideshow_studio_presets">
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-slide-preset="overlay_opacity" data-val="25">Sáng</button>
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-slide-preset="overlay_opacity" data-val="45">Vừa</button>
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-slide-preset="overlay_opacity" data-val="60">Sâu</button>
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-slide-preset="overlay_opacity" data-val="75">Điện ảnh</button>
                            </div>
                        </div>

                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">Thời lượng chiếu slide này</label>
                            <div class="mayhen_slideshow_studio_presets">
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-slide-preset="duration_ms" data-val="5000">5 giây</button>
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-slide-preset="duration_ms" data-val="6500">6.5 giây</button>
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-slide-preset="duration_ms" data-val="8000">8 giây</button>
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-slide-preset="duration_ms" data-val="10000">10 giây</button>
                            </div>
                        </div>

                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">Hiệu ứng chuyển động ảnh nền khi chiếu</label>
                            <div class="mayhen_slideshow_studio_presets mayhen_slideshow_studio_presets--3">
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-slide-preset="animation" data-val="ken_burns_in">Phóng vào</button>
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-slide-preset="animation" data-val="ken_burns_out">Thu ra</button>
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-slide-preset="animation" data-val="pan_left">Lia trái</button>
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-slide-preset="animation" data-val="pan_right">Lia phải</button>
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-slide-preset="animation" data-val="static">Đứng yên</button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- TAB 2: TEMPLATES, EFFECTS & MUSIC --}}
                <div class="mayhen_slideshow_studio_tab_body" data-studio-pane="theme" hidden>
                    <div class="mayhen_slideshow_studio_field">
                        <label class="mayhen_slideshow_studio_label">Chọn 1 trong 5 Mẫu Trình Chiếu 16:9</label>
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

                    <div class="mayhen_slideshow_studio_row2">
                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">Chuyển cảnh</label>
                            <select class="mayhen_slideshow_studio_select" data-global="transition_style">
                                <option value="cinematic">Mờ điện ảnh</option>
                                <option value="fade_zoom">Thu phóng mượt</option>
                                <option value="slide_soft">Trượt êm</option>
                                <option value="spotlight">Ánh đèn sân khấu</option>
                                <option value="curtain">Mở màn cung đình</option>
                            </select>
                        </div>
                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">Hiệu ứng hạt bay</label>
                            <select class="mayhen_slideshow_studio_select" data-theme="particle_style">
                                <option value="gold_dust">Bụi vàng Champagne</option>
                                <option value="bokeh">Ánh Bokeh tròn</option>
                                <option value="petals">Cánh hoa trắng</option>
                                <option value="starlight">Vì sao LED</option>
                                <option value="gold_leaf">Lá vàng Á Đông</option>
                                <option value="none">Tắt hiệu ứng</option>
                            </select>
                        </div>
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

                    <div style="display:flex; flex-direction:column; gap:8px; font-size:13px; color:#3D362D;">
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                            <input type="checkbox" data-global="loop_mode"> Tự động phát lặp lại liên tục (LED Loop)
                        </label>
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                            <input type="checkbox" data-global="is_published"> Cho phép xem qua link trình chiếu công khai
                        </label>
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                            <input type="checkbox" data-theme="show_letterbox"> Viền đen điện ảnh 2.35:1 (Letterbox)
                        </label>
                        <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                            <input type="checkbox" data-theme="film_grain"> Chất liệu hạt phim cổ điển
                        </label>
                    </div>

                    <button type="button" class="mayhen_slideshow_studio_btn" data-ms-reset-slides>
                        ↻ Đồng bộ lại 7 slide từ thông tin thiệp cưới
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
                'templates' => $templates,
                'invitation_photos' => $invitationPhotos,
            ];
        @endphp
        <script type="application/json" id="mayhen_slideshow_studio_data">@json($studioPayload)</script>
    @endif
</div>
@endsection

@if($hasPlusAccess)
    @push('scripts')
        <script type="module" src="{{ asset('assets/client/js/pages/slideshow-studio.js') }}?v={{ file_exists(public_path('assets/client/js/pages/slideshow-studio.js')) ? filemtime(public_path('assets/client/js/pages/slideshow-studio.js')) : '1.0' }}"></script>
    @endpush
@endif
