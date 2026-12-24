@extends('client.layouts.master')

@php
    $groomName = $wedding->groom_name ?? 'Chú Rể';
    $brideName = $wedding->bride_name ?? 'Cô Dâu';
    $pageTitle = 'Studio Slide 16:9 — ' . $groomName . ' & ' . $brideName;
@endphp

@section('page_title', $pageTitle)
@section('hide_chrome', '1')
@section('body_class', 'mayhen_slideshow_app_body')
@section('main_class', 'mayhen_slideshow_app_main')

@push('styles')
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600;700&family=Dancing+Script:wght@500;600;700&family=Oswald:wght@600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/client/css/pages/slideshow-player.css') }}?v={{ file_exists(public_path('assets/client/css/pages/slideshow-player.css')) ? filemtime(public_path('assets/client/css/pages/slideshow-player.css')) : '2.0' }}">
    <link rel="stylesheet" href="{{ asset('assets/client/css/pages/slideshow-dkbd.css') }}?v={{ file_exists(public_path('assets/client/css/pages/slideshow-dkbd.css')) ? filemtime(public_path('assets/client/css/pages/slideshow-dkbd.css')) : '1.0' }}">
    <link rel="stylesheet" href="{{ asset('assets/client/css/pages/slideshow-sage.css') }}?v={{ file_exists(public_path('assets/client/css/pages/slideshow-sage.css')) ? filemtime(public_path('assets/client/css/pages/slideshow-sage.css')) : '1.0' }}">
    <link rel="stylesheet" href="{{ asset('assets/client/css/pages/slideshow-studio.css') }}?v={{ file_exists(public_path('assets/client/css/pages/slideshow-studio.css')) ? filemtime(public_path('assets/client/css/pages/slideshow-studio.css')) : '3.0' }}">
@endpush

@section('content')
<div class="mayhen_slideshow_studio_app" @if($hasPlusAccess) data-ms-studio data-mobile-panel="scenes" @endif>
    {{-- Compact 56px Pro App Header (Desktop) / 48px Clean Mobile Bar --}}
    <header class="mayhen_slideshow_studio_topbar">
        <div class="mayhen_slideshow_studio_top_left">
            <a href="{{ route('account.invitations') }}" class="mayhen_slideshow_studio_back" title="Quay lại Thiệp Của Tôi">
                <span aria-hidden="true">←</span>
                <span class="mayhen_slideshow_studio_back_text">Thiệp Của Tôi</span>
            </a>
            <div class="mayhen_slideshow_studio_brand">
                <h1 class="mayhen_slideshow_studio_heading">Slide Trình Chiếu Tiệc Cưới 16:9</h1>
                <p class="mayhen_slideshow_studio_sub">
                    {{ $groomName }} &amp; {{ $brideName }} &bull; {{ $effectivePlanLabel }}
                    @if($invitation->expires_at)
                        <span class="mayhen_slideshow_studio_sub_exp"> &bull; Hạn link: {{ $invitation->expires_at->format('d/m/Y') }}</span>
                    @endif
                </p>
            </div>
        </div>

        @if($hasPlusAccess)
            {{-- Center Template Switcher (Desktop) --}}
            <div class="mayhen_slideshow_studio_tpl_pills" role="group" aria-label="Chọn mẫu phim slide 16:9">
                @foreach($templates as $tpl)
                    <button type="button" class="mayhen_slideshow_studio_tpl_pill" data-template-pick="{{ $tpl['key'] }}">
                        <span class="mayhen_slideshow_studio_tpl_dot" style="background: {{ $tpl['preview_bg'] }};"></span>
                        <span>{{ $tpl['name'] }}</span>
                    </button>
                @endforeach
            </div>

            {{-- Right Primary Actions --}}
            <div class="mayhen_slideshow_studio_top_actions">
                <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_desktop_only" data-ms-toggle-preview>▶ Xem thử</button>
                <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_desktop_only" data-ms-copy-link>Chép Link</button>
                <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="mayhen_slideshow_studio_btn mayhen_slideshow_desktop_only">Chiếu 16:9 ↗</a>
                <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_desktop_only" data-ms-video-open>Tải video ⬇</button>
                <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--gold" data-ms-save>Lưu Slide</button>

                {{-- Mobile Compact "⋯" Overflow Actions Menu --}}
                <div class="mayhen_slideshow_mobile_more_wrap">
                    <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_mobile_more_btn" data-ms-mobile-menu-toggle aria-expanded="false" aria-label="Thao tác khác">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <circle cx="5" cy="12" r="2.2"/><circle cx="12" cy="12" r="2.2"/><circle cx="19" cy="12" r="2.2"/>
                        </svg>
                    </button>
                    <div class="mayhen_slideshow_mobile_menu" data-ms-mobile-menu hidden>
                        <button type="button" class="mayhen_slideshow_mobile_menu_item" data-ms-toggle-preview>
                            <span>▶</span>
                            <span data-ms-preview-label>Xem thử chuyển động</span>
                        </button>
                        <button type="button" class="mayhen_slideshow_mobile_menu_item" data-ms-copy-link>
                            <span>⧉</span>
                            <span>Sao chép link chiếu 16:9</span>
                        </button>
                        <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="mayhen_slideshow_mobile_menu_item">
                            <span>↗</span>
                            <span>Mở trình chiếu Fullscreen</span>
                        </a>
                        <button type="button" class="mayhen_slideshow_mobile_menu_item" data-ms-reset-slides>
                            <span>↻</span>
                            <span>Đồng bộ lại từ thiệp cưới</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </header>

    @if(!$hasPlusAccess)
        <div class="mayhen_slideshow_upgrade_shell">
            <section class="mayhen_slideshow_upgrade_card">
                <span class="mayhen_slideshow_upgrade_badge">Đặc Quyền Từ Gói {{ app(\App\Services\FeatureAccess::class)->planName('slideshow') }}</span>
                <h2 class="mayhen_slideshow_upgrade_title">Phim Ảnh Cưới Trình Chiếu 16:9</h2>
                <p class="mayhen_slideshow_upgrade_desc">
                    Biến thiệp cưới <strong>{{ $groomName }} &amp; {{ $brideName }}</strong> thành phim trình chiếu 16:9 chuẩn màn hình LED sảnh tiệc với 2 mẫu điện ảnh (<strong>Định Mệnh Có Em</strong> — 15 phân cảnh &amp; <strong>Đến Khi Bạc Đầu</strong> — 24 phân cảnh), tự động phát lặp mượt 60fps.
                </p>
                <div style="display:flex; justify-content:center; gap:10px; flex-wrap:wrap;">
                    <a href="{{ route('checkout.show', app(\App\Services\FeatureAccess::class)->checkoutSlug('slideshow')) }}" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--gold">Nâng Cấp Gói {{ app(\App\Services\FeatureAccess::class)->planName('slideshow') }}</a>
                    <a href="{{ route('pricing') }}" class="mayhen_slideshow_studio_btn">So Sánh Gói</a>
                </div>
            </section>
        </div>
    @else
        {{-- 3-Pane Full-Height Web App Workspace --}}
        <div class="mayhen_slideshow_studio_grid">
            {{-- LEFT PANE: SCENES LIST --}}
            <aside class="mayhen_slideshow_studio_panel mayhen_slideshow_studio_panel--left">
                <div class="mayhen_slideshow_studio_panel_head">
                    <h2 class="mayhen_slideshow_studio_panel_title" data-ms-scene-count-title>Danh Sách Cảnh</h2>
                    <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--sm" data-ms-reset-slides title="Đồng bộ lại ảnh & chữ từ thiệp cưới">↻ Đồng bộ</button>
                </div>
                <div class="mayhen_slideshow_studio_slide_list" data-ms-slide-list></div>
            </aside>

            {{-- CENTER WORKSPACE: 16:9 STAGE + DOCKED PLAYBACK BAR --}}
            <section class="mayhen_slideshow_studio_center">
                @if($isInvitationExpired)
                    <div style="width:100%; max-width:920px; background:#FFF3F2; border:1px solid #F5C2C0; color:#8E2420; padding:8px 14px; border-radius:9px; font-size:12px;">
                        <strong>Lưu ý:</strong> Thiệp cưới đã hết hạn lưu trữ nên link trình chiếu công khai hiện tạm ngưng hiển thị.
                    </div>
                @endif

                <div class="mayhen_slideshow_studio_stage_box" data-ms-stage-box>
                    <div class="mayhen_slideshow_studio_status_row">
                        <span class="mayhen_slideshow_studio_ctx_badge" data-ms-scene-badge>Cảnh 01</span>
                        <span>Giữ chuột kéo trực tiếp ảnh trong khung để căn khuôn mặt</span>
                    </div>

                    <div class="mayhen_slideshow_studio_stage_frame" data-ms-stage-frame>
                        <button type="button" class="mayhen_slideshow_theater_close" data-ms-action="exit-theater" aria-label="Thoát xem toàn màn hình">
                            ✕ Thoát
                        </button>
                        <div class="mayhen_slideshow_stage mayhen_slideshow_stage--embedded is-interactive" data-ms-preview-stage>
                            <div class="mayhen_slideshow_slides" data-ms-slides></div>
                            <canvas class="mayhen_slideshow_particles" data-ms-particles aria-hidden="true"></canvas>
                        </div>

                        <div class="mayhen_slideshow_hud mayhen_slideshow_hud--docked" role="toolbar" aria-label="Điều khiển xem trước">
                            <div class="mayhen_slideshow_hud_group">
                                <button type="button" class="mayhen_slideshow_hud_btn" data-ms-action="prev" title="Cảnh trước">‹</button>
                                <button type="button" class="mayhen_slideshow_hud_btn" data-ms-action="toggle-play" title="Phát thử"></button>
                                <button type="button" class="mayhen_slideshow_hud_btn" data-ms-action="next" title="Cảnh sau">›</button>
                                <button type="button" class="mayhen_slideshow_hud_btn" data-ms-action="restart" title="Phát lại từ đầu">↺</button>
                            </div>
                            <div class="mayhen_slideshow_progress_track">
                                <div class="mayhen_slideshow_progress_fill" data-ms-progress></div>
                            </div>
                            <div class="mayhen_slideshow_hud_group">
                                <span class="mayhen_slideshow_hud_counter" data-ms-counter>1 / 15</span>
                                <button type="button" class="mayhen_slideshow_hud_btn" data-ms-action="fullscreen" title="Toàn màn hình 16:9">⛶</button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- MOBILE-ONLY TEMPLATE PICKER PANEL --}}
            <aside class="mayhen_slideshow_studio_panel mayhen_slideshow_mobile_tpl_panel">
                <div class="mayhen_slideshow_studio_panel_head">
                    <h2 class="mayhen_slideshow_studio_panel_title">Chọn Mẫu Phim 16:9</h2>
                </div>
                <div class="mayhen_slideshow_mobile_tpl_list">
                    @foreach($templates as $tpl)
                        <button type="button" class="mayhen_slideshow_mobile_tpl_card" data-template-pick="{{ $tpl['key'] }}">
                            <span class="mayhen_slideshow_mobile_tpl_swatch" style="background: {{ $tpl['preview_bg'] }}; border-color: {{ $tpl['accent'] ?? '#C5A880' }};"></span>
                            <span class="mayhen_slideshow_mobile_tpl_info">
                                <span class="mayhen_slideshow_mobile_tpl_name">{{ $tpl['name'] }}</span>
                                <span class="mayhen_slideshow_mobile_tpl_desc">{{ $tpl['scene_count'] ?? '' }} phân cảnh &bull; {{ $tpl['subtitle'] ?? 'Mẫu điện ảnh 16:9' }}</span>
                            </span>
                            <span class="mayhen_slideshow_mobile_tpl_check" aria-hidden="true">✓</span>
                        </button>
                    @endforeach
                </div>
            </aside>

            {{-- RIGHT PANE: CLEAN INSPECTOR --}}
            <aside class="mayhen_slideshow_studio_panel mayhen_slideshow_studio_panel--right">
                <div class="mayhen_slideshow_studio_tabs" role="tablist">
                    <button type="button" class="mayhen_slideshow_studio_tab is-active" data-studio-tab="scene">Chỉnh Cảnh Này</button>
                    <button type="button" class="mayhen_slideshow_studio_tab" data-studio-tab="settings">Nhạc &amp; Link</button>
                </div>

                {{-- TAB 1: SCENE EDITOR --}}
                <div class="mayhen_slideshow_studio_tab_body" data-studio-pane="scene">
                    <div class="mayhen_slideshow_studio_section" data-mobile-section="photos">
                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">
                                <span>Chọn ảnh trong cảnh</span>
                                <button type="button" class="mayhen_slideshow_studio_icon_btn" data-ms-reset-focus>Căn giữa ảnh</button>
                            </label>
                            <div class="mayhen_slideshow_studio_presets" data-ms-slot-buttons></div>
                        </div>

                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">Tải ảnh mới từ máy (tự nén nhẹ WebP)</label>
                            <input type="file" accept="image/*" class="mayhen_slideshow_studio_input" data-ms-upload-photo>
                        </div>

                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">Hoặc chọn nhanh từ Album thiệp cưới</label>
                            <div class="mayhen_slideshow_studio_photo_grid" data-ms-photo-grid></div>
                        </div>
                    </div>

                    <div class="mayhen_slideshow_studio_section" data-mobile-section="text">
                        <p class="mayhen_slideshow_studio_empty_note" data-ms-no-text-note hidden>Cảnh này chỉ hiển thị ảnh cưới, không có khung chữ.</p>

                        <div class="mayhen_slideshow_studio_field" data-scene-field-wrap="eyebrow">
                            <label class="mayhen_slideshow_studio_label" data-scene-field-label="eyebrow">Dòng chữ phụ phía trên</label>
                            <input type="text" class="mayhen_slideshow_studio_input" data-scene-field="eyebrow">
                        </div>

                        <div class="mayhen_slideshow_studio_field" data-scene-field-wrap="title">
                            <label class="mayhen_slideshow_studio_label" data-scene-field-label="title">Tiêu đề chính / Tên</label>
                            <textarea class="mayhen_slideshow_studio_textarea" style="min-height:44px;" data-scene-field="title"></textarea>
                        </div>

                        <div class="mayhen_slideshow_studio_field" data-scene-field-wrap="subtitle">
                            <label class="mayhen_slideshow_studio_label" data-scene-field-label="subtitle">Tiêu đề phụ</label>
                            <input type="text" class="mayhen_slideshow_studio_input" data-scene-field="subtitle">
                        </div>

                        <div class="mayhen_slideshow_studio_field" data-scene-field-wrap="body">
                            <label class="mayhen_slideshow_studio_label" data-scene-field-label="body">Nội dung lời nhắn</label>
                            <textarea class="mayhen_slideshow_studio_textarea" data-scene-field="body"></textarea>
                        </div>

                        <div class="mayhen_slideshow_studio_field" data-scene-field-wrap="date_text">
                            <label class="mayhen_slideshow_studio_label" data-scene-field-label="date_text">Ngày cưới / Nhãn thời gian</label>
                            <input type="text" class="mayhen_slideshow_studio_input" data-scene-field="date_text">
                        </div>
                    </div>

                    <div class="mayhen_slideshow_studio_section" data-mobile-section="text">
                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">Thời lượng chiếu cảnh này</label>
                            <div class="mayhen_slideshow_studio_presets">
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-dur-preset="3000">3 giây</button>
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-dur-preset="5000">5 giây</button>
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-dur-preset="8000">8 giây</button>
                                <button type="button" class="mayhen_slideshow_studio_preset_btn" data-dur-preset="12000">12 giây</button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- TAB 2: MUSIC, LOOP & PUBLIC LINK --}}
                <div class="mayhen_slideshow_studio_tab_body" data-studio-pane="settings" hidden>
                    <div class="mayhen_slideshow_studio_section">
                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">Đường link trình chiếu 16:9 công khai</label>
                            <div class="mayhen_slideshow_studio_link_box">{{ $publicUrl }}</div>
                            <div style="display:flex; gap:6px; margin-top:4px;">
                                <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--sm" style="flex:1;" data-ms-copy-link>Sao chép link</button>
                                <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--primary mayhen_slideshow_studio_btn--sm" style="flex:1;">Mở Fullscreen ↗</a>
                            </div>
                        </div>
                    </div>

                    <div class="mayhen_slideshow_studio_section">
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

                        <div style="display:flex; flex-direction:column; gap:8px; font-size:12.5px; color:#3D362D; margin-top:4px;">
                            <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                                <input type="checkbox" data-global="loop_mode"> Tự động phát lặp lại liên tục (LED Loop)
                            </label>
                            <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                                <input type="checkbox" data-global="is_published"> Cho phép xem qua link trình chiếu công khai
                            </label>
                            <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                                <input type="checkbox" data-theme="subtle_dust"> Hiệu ứng cánh hoa, bokeh &amp; ánh sao lấp lánh (60fps)
                            </label>
                        </div>
                    </div>

                    <div class="mayhen_slideshow_studio_section">
                        <button type="button" class="mayhen_slideshow_studio_btn" data-ms-reset-slides>
                            ↻ Đồng bộ lại toàn bộ cảnh từ thiệp cưới
                        </button>
                    </div>
                </div>
            </aside>
        </div>

        {{-- MOBILE BOTTOM TOOL DOCK (CapCut / Canva Mobile Style) --}}
        <nav class="mayhen_slideshow_mobile_dock" aria-label="Công cụ chỉnh sửa slide">
            <button type="button" class="mayhen_slideshow_mobile_dock_btn is-active" data-mobile-dock="scenes">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="4" width="18" height="16" rx="2"/><line x1="7" y1="4" x2="7" y2="20"/><line x1="17" y1="4" x2="17" y2="20"/><line x1="3" y1="12" x2="21" y2="12"/>
                </svg>
                <span>Cảnh</span>
            </button>
            <button type="button" class="mayhen_slideshow_mobile_dock_btn" data-mobile-dock="templates">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>
                </svg>
                <span>Mẫu</span>
            </button>
            <button type="button" class="mayhen_slideshow_mobile_dock_btn" data-mobile-dock="photos">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8.5" cy="10" r="1.5"/><path d="M21 15l-5-5L5 19"/>
                </svg>
                <span>Ảnh</span>
            </button>
            <button type="button" class="mayhen_slideshow_mobile_dock_btn" data-mobile-dock="text">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="4 7 4 4 20 4 20 7"/><line x1="9" y1="20" x2="15" y2="20"/><line x1="12" y1="4" x2="12" y2="20"/>
                </svg>
                <span>Chữ</span>
            </button>
            <button type="button" class="mayhen_slideshow_mobile_dock_btn" data-mobile-dock="music">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>
                </svg>
                <span>Nhạc</span>
            </button>
        </nav>

        <div class="mayhen_slideshow_studio_toast" data-ms-toast role="status" aria-live="polite"></div>

        {{-- Hộp thoại Tải video MP4: dựng 100% trên trình duyệt (PixiJS + WebCodecs + Mediabunny), hosting không xử lý/lưu video --}}
        <div class="mayhen_slideshow_studio_video" data-ms-video-modal hidden role="dialog" aria-modal="true" aria-labelledby="mayhen_slideshow_studio_video_title"
             data-options-url="{{ route('account.slideshow.video.options', $invitation->id) }}"
             data-bundle-url="{{ asset('assets/client/js/export/slideshow-export.js') }}?v={{ file_exists(public_path('assets/client/js/export/slideshow-export.js')) ? filemtime(public_path('assets/client/js/export/slideshow-export.js')) : '1' }}">
            <div class="mayhen_slideshow_studio_video_card">
                <h2 class="mayhen_slideshow_studio_video_title" id="mayhen_slideshow_studio_video_title">Tải slide thành video</h2>
                <p class="mayhen_slideshow_studio_video_desc">Xuất slide trình chiếu thành video MP4 kèm nhạc nền để phát trên màn hình tiệc cưới hoặc chia sẻ cho người thân. Hãy bấm <strong>Lưu Slide</strong> trước để video có đủ chỉnh sửa mới nhất.</p>

                <div class="mayhen_slideshow_studio_video_group" data-ms-video-quality-wrap>
                    <span class="mayhen_slideshow_studio_video_label">Chất lượng</span>
                    <div class="mayhen_slideshow_studio_video_choices" data-ms-video-quality></div>
                    <p class="mayhen_slideshow_studio_video_hint" data-ms-video-hint></p>
                </div>

                <p class="mayhen_slideshow_studio_video_warning" data-ms-video-warning hidden></p>
                <div class="mayhen_slideshow_studio_video_progress" data-ms-video-progress hidden>
                    <div class="mayhen_slideshow_studio_video_bar"><span data-ms-video-bar></span></div>
                    <p class="mayhen_slideshow_studio_video_status" data-ms-video-status role="status" aria-live="polite"></p>
                </div>
                <p class="mayhen_slideshow_studio_video_error" data-ms-video-error hidden role="alert"></p>
                <a class="mayhen_slideshow_studio_video_upgrade" data-ms-video-upgrade hidden href="#">Nâng cấp để mở khóa 4K</a>

                <div class="mayhen_slideshow_studio_video_actions">
                    <button type="button" class="mayhen_slideshow_studio_btn" data-ms-video-close>Đóng</button>
                    <button type="button" class="mayhen_slideshow_studio_btn" data-ms-video-cancel hidden>Hủy tải xuống</button>
                    <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--gold" data-ms-video-start>Tải video xuống</button>
                </div>
            </div>
        </div>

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
        <script type="module" src="{{ asset('assets/client/js/pages/slideshow-video-export.js') }}?v={{ file_exists(public_path('assets/client/js/pages/slideshow-video-export.js')) ? filemtime(public_path('assets/client/js/pages/slideshow-video-export.js')) : '1.0' }}"></script>
        <script type="module" src="{{ asset('assets/client/js/pages/slideshow-studio.js') }}?v={{ file_exists(public_path('assets/client/js/pages/slideshow-studio.js')) ? filemtime(public_path('assets/client/js/pages/slideshow-studio.js')) : '3.0' }}"></script>
    @endpush
@endif
