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
                Biến thiệp cưới <strong>{{ $groomName }} &amp; {{ $brideName }}</strong> thành bản trình chiếu 16:9 tự động phát lặp vô hạn qua đường link riêng — không cần xuất file nặng, tự động đồng bộ ảnh &amp; thông tin lễ cưới, chỉnh sửa chữ/ảnh/căn chỉnh trực quan và phát mượt 60fps trên mọi màn hình LED, máy chiếu, TV.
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

            {{-- CENTER PANEL: LIVE 16:9 STAGE --}}
            <section class="mayhen_slideshow_studio_center">
                <div class="mayhen_slideshow_studio_stage_box">
                    <div class="mayhen_slideshow_stage mayhen_slideshow_stage--embedded" data-ms-preview-stage>
                        <div class="mayhen_slideshow_slides" data-ms-slides></div>
                        <canvas class="mayhen_slideshow_particles" data-ms-particles aria-hidden="true"></canvas>
                        <div class="mayhen_slideshow_frame_deco" aria-hidden="true"></div>
                        <div class="mayhen_slideshow_songhy" aria-hidden="true">囍</div>
                        <div class="mayhen_slideshow_letterbox mayhen_slideshow_letterbox--top" aria-hidden="true"></div>
                        <div class="mayhen_slideshow_letterbox mayhen_slideshow_letterbox--bottom" aria-hidden="true"></div>
                        <div class="mayhen_slideshow_grain" aria-hidden="true"></div>

                        <div class="mayhen_slideshow_hud">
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
                    </div>

                    <div class="mayhen_slideshow_studio_stage_meta">
                        <span>Tỷ lệ khung hình khóa chuẩn <strong>16:9</strong> (LED sảnh tiệc / TV / Máy chiếu)</span>
                        <span>Bấm nút <strong>▶</strong> để xem chạy tự động như video</span>
                    </div>
                </div>

                <div class="mayhen_slideshow_studio_link_bar">
                    <div>
                        <strong style="display:block; color:#1F1D1A; margin-bottom:2px;">Đường link trình chiếu công khai (tự lặp vô hạn):</strong>
                        <span class="mayhen_slideshow_studio_link_code">{{ $publicUrl }}</span>
                    </div>
                    <div style="display:flex; gap:8px;">
                        <button type="button" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--sm" data-ms-copy-link>Sao chép</button>
                        <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="mayhen_slideshow_studio_btn mayhen_slideshow_studio_btn--primary mayhen_slideshow_studio_btn--sm">Chiếu Ngay</a>
                    </div>
                </div>
            </section>

            {{-- RIGHT PANEL: INSPECTOR (3 TABS) --}}
            <aside class="mayhen_slideshow_studio_panel">
                <div class="mayhen_slideshow_studio_tabs" role="tablist">
                    <button type="button" class="mayhen_slideshow_studio_tab is-active" data-studio-tab="content">Nội Dung</button>
                    <button type="button" class="mayhen_slideshow_studio_tab" data-studio-tab="media">Hình Ảnh</button>
                    <button type="button" class="mayhen_slideshow_studio_tab" data-studio-tab="theme">Mẫu &amp; Nhạc</button>
                </div>

                {{-- TAB 1: CONTENT & ALIGNMENT --}}
                <div class="mayhen_slideshow_studio_tab_body" data-studio-pane="content">
                    <div class="mayhen_slideshow_studio_row2">
                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">Tên gợi nhớ slide</label>
                            <input type="text" class="mayhen_slideshow_studio_input" data-field="label">
                        </div>
                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">Bố cục slide</label>
                            <select class="mayhen_slideshow_studio_select" data-field="layout">
                                <option value="hero_center">Toàn màn hình (Hero)</option>
                                <option value="split_editorial">Chia đôi chân dung (1–2 ảnh)</option>
                                <option value="story_quote">Khung câu chuyện tình yêu</option>
                                <option value="gallery_duo">Album đôi (2 ảnh)</option>
                                <option value="gallery_triptych">Album bộ ba (3 ảnh)</option>
                                <option value="ceremony_card">Thẻ thông tin hôn lễ</option>
                                <option value="ending_finale">Màn kết cảm ơn</option>
                            </select>
                        </div>
                    </div>

                    <div class="mayhen_slideshow_studio_field">
                        <label class="mayhen_slideshow_studio_label">Dòng mở đầu nhỏ (Eyebrow)</label>
                        <input type="text" class="mayhen_slideshow_studio_input" data-field="eyebrow" placeholder="VD: SAVE THE DATE">
                    </div>

                    <div class="mayhen_slideshow_studio_field">
                        <label class="mayhen_slideshow_studio_label">Tiêu đề chính (hỗ trợ xuống dòng)</label>
                        <textarea class="mayhen_slideshow_studio_textarea" style="min-height:54px;" data-field="title"></textarea>
                    </div>

                    <div class="mayhen_slideshow_studio_field">
                        <label class="mayhen_slideshow_studio_label">Dòng phụ / Ngày nổi bật</label>
                        <input type="text" class="mayhen_slideshow_studio_input" data-field="subtitle">
                    </div>

                    <div class="mayhen_slideshow_studio_field">
                        <label class="mayhen_slideshow_studio_label">Nội dung / Lời nhắn</label>
                        <textarea class="mayhen_slideshow_studio_textarea" data-field="body"></textarea>
                    </div>

                    <div class="mayhen_slideshow_studio_row2">
                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">Nhãn ngày</label>
                            <input type="text" class="mayhen_slideshow_studio_input" data-field="date_text">
                        </div>
                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">Nhãn địa điểm</label>
                            <input type="text" class="mayhen_slideshow_studio_input" data-field="venue_text">
                        </div>
                    </div>

                    <div class="mayhen_slideshow_studio_row2">
                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">Căn ngang</label>
                            <div class="mayhen_slideshow_studio_seg">
                                <button type="button" class="mayhen_slideshow_studio_seg_btn" data-seg-field="text_align" data-seg-value="left">Trái</button>
                                <button type="button" class="mayhen_slideshow_studio_seg_btn" data-seg-field="text_align" data-seg-value="center">Giữa</button>
                                <button type="button" class="mayhen_slideshow_studio_seg_btn" data-seg-field="text_align" data-seg-value="right">Phải</button>
                            </div>
                        </div>
                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">Căn dọc</label>
                            <div class="mayhen_slideshow_studio_seg">
                                <button type="button" class="mayhen_slideshow_studio_seg_btn" data-seg-field="vertical_align" data-seg-value="top">Trên</button>
                                <button type="button" class="mayhen_slideshow_studio_seg_btn" data-seg-field="vertical_align" data-seg-value="center">Giữa</button>
                                <button type="button" class="mayhen_slideshow_studio_seg_btn" data-seg-field="vertical_align" data-seg-value="bottom">Dưới</button>
                            </div>
                        </div>
                    </div>

                    <div class="mayhen_slideshow_studio_field">
                        <label class="mayhen_slideshow_studio_label">
                            <span>Cỡ chữ tiêu đề</span>
                            <span data-val-label="title_size">100%</span>
                        </label>
                        <input type="range" min="70" max="140" step="2" data-field="title_size">
                    </div>

                    <div class="mayhen_slideshow_studio_field">
                        <label class="mayhen_slideshow_studio_label">
                            <span>Độ phủ làm nổi chữ</span>
                            <span data-val-label="overlay_opacity">45%</span>
                        </label>
                        <input type="range" min="0" max="85" step="2" data-field="overlay_opacity">
                    </div>

                    <div class="mayhen_slideshow_studio_row2">
                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">
                                <span>Thời lượng</span>
                                <span data-val-label="duration_ms">6.5s</span>
                            </label>
                            <input type="range" min="3000" max="15000" step="500" data-field="duration_ms">
                        </div>
                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">Chuyển động ảnh</label>
                            <select class="mayhen_slideshow_studio_select" data-field="animation">
                                <option value="ken_burns_in">Phóng vào chậm</option>
                                <option value="ken_burns_out">Thu ra chậm</option>
                                <option value="pan_left">Lia sang trái</option>
                                <option value="pan_right">Lia sang phải</option>
                                <option value="static">Giữ tĩnh</option>
                            </select>
                        </div>
                    </div>
                </div>

                {{-- TAB 2: PHOTOS & FOCAL POINT --}}
                <div class="mayhen_slideshow_studio_tab_body" data-studio-pane="media" hidden>
                    <div class="mayhen_slideshow_studio_field">
                        <label class="mayhen_slideshow_studio_label">Đang chọn vị trí ảnh</label>
                        <div class="mayhen_slideshow_studio_seg">
                            <button type="button" class="mayhen_slideshow_studio_seg_btn is-active" data-photo-slot="photo_url">Ảnh chính</button>
                            <button type="button" class="mayhen_slideshow_studio_seg_btn" data-photo-slot="photo_url_2">Ảnh 2</button>
                            <button type="button" class="mayhen_slideshow_studio_seg_btn" data-photo-slot="photo_url_3">Ảnh 3</button>
                        </div>
                    </div>

                    <div class="mayhen_slideshow_studio_field">
                        <label class="mayhen_slideshow_studio_label">Tải ảnh mới từ máy</label>
                        <input type="file" accept="image/*" class="mayhen_slideshow_studio_input" data-ms-upload-photo>
                    </div>

                    <div class="mayhen_slideshow_studio_field">
                        <label class="mayhen_slideshow_studio_label">Chọn nhanh từ Album của thiệp cưới</label>
                        <div class="mayhen_slideshow_studio_photo_grid" data-ms-photo-grid></div>
                    </div>

                    <div class="mayhen_slideshow_studio_field">
                        <label class="mayhen_slideshow_studio_label">Link ảnh chính</label>
                        <input type="text" class="mayhen_slideshow_studio_input" data-field="photo_url">
                    </div>
                    <div class="mayhen_slideshow_studio_field">
                        <label class="mayhen_slideshow_studio_label">Link ảnh 2 (dùng cho layout 2–3 ảnh)</label>
                        <input type="text" class="mayhen_slideshow_studio_input" data-field="photo_url_2">
                    </div>
                    <div class="mayhen_slideshow_studio_field">
                        <label class="mayhen_slideshow_studio_label">Link ảnh 3 (dùng cho layout 3 ảnh)</label>
                        <input type="text" class="mayhen_slideshow_studio_input" data-field="photo_url_3">
                    </div>

                    <div class="mayhen_slideshow_studio_field">
                        <label class="mayhen_slideshow_studio_label">
                            <span>Căn khung ngang (Focus X)</span>
                            <span data-val-label="photo_focus_x">50%</span>
                        </label>
                        <input type="range" min="0" max="100" step="1" data-field="photo_focus_x">
                    </div>
                    <div class="mayhen_slideshow_studio_field">
                        <label class="mayhen_slideshow_studio_label">
                            <span>Căn khung dọc (Focus Y)</span>
                            <span data-val-label="photo_focus_y">35%</span>
                        </label>
                        <input type="range" min="0" max="100" step="1" data-field="photo_focus_y">
                    </div>
                    <div class="mayhen_slideshow_studio_field">
                        <label class="mayhen_slideshow_studio_label">
                            <span>Độ phóng Ken Burns</span>
                            <span data-val-label="photo_zoom">108%</span>
                        </label>
                        <input type="range" min="100" max="135" step="1" data-field="photo_zoom">
                    </div>
                </div>

                {{-- TAB 3: TEMPLATES, EFFECTS & MUSIC --}}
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
                            <label class="mayhen_slideshow_studio_label">Hiệu ứng chuyển cảnh</label>
                            <select class="mayhen_slideshow_studio_select" data-global="transition_style">
                                <option value="cinematic">Mờ điện ảnh (Cinematic)</option>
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
                                <option value="petals">Cánh hoa trắng rơi</option>
                                <option value="starlight">Vì sao lấp lánh LED</option>
                                <option value="gold_leaf">Lá vàng Á Đông</option>
                                <option value="none">Tắt hiệu ứng hạt</option>
                            </select>
                        </div>
                    </div>

                    <div class="mayhen_slideshow_studio_row2">
                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">Màu nhấn chủ đạo</label>
                            <input type="color" class="mayhen_slideshow_studio_input" style="height:38px; padding:3px;" data-theme="accent_color">
                        </div>
                        <div class="mayhen_slideshow_studio_field">
                            <label class="mayhen_slideshow_studio_label">Âm lượng nhạc nền</label>
                            <input type="range" min="0" max="100" step="5" data-global="music_volume">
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
                            <input type="checkbox" data-theme="film_grain"> Chất liệu hạt phim cổ điển (Film Grain)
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
