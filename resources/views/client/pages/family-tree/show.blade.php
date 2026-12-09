@extends('client.layouts.event-studio')

@php
    $brandName = \App\Models\PlatformSetting::getBrandName();
    $themeSlug = $treeData['template_style'] ?? 'hoang-kim-tu-duong';
    $settings = $treeData['settings'] ?? [];
@endphp

@section('title', ($treeData['title'] ?? 'Gia Phả Online') . ' | ' . $brandName)
@section('robots', 'noindex, nofollow')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/common/invitation-fonts-v3.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/family-tree.css') }}">
@endpush

@section('content')
@if(!empty($isLocked))
    <div class="mayhen_family_tree_gate_page">
        <div class="mayhen_family_tree_gate_card">
            <span class="mayhen_family_tree_kicker">🔒 Gia Phả Riêng Tư</span>
            <h1 class="mayhen_family_tree_gate_h1">
                {{ $treeData['title'] }}
            </h1>
            <p class="mayhen_family_tree_gate_desc">
                Gia phả này được chủ dòng họ bảo vệ bằng mật khẩu riêng. Vui lòng nhập mật khẩu để xem phả đồ và lịch giỗ.
            </p>
            @if($errors->has('password'))
                <p class="mayhen_family_tree_gate_err">
                    {{ $errors->first('password') }}
                </p>
            @endif
            <form method="POST" action="{{ route('family_tree.unlock', $treeData['slug']) }}">
                @csrf
                <div class="mayhen_family_tree_field">
                    <input type="password" name="password" class="mayhen_family_tree_input" placeholder="Nhập mật khẩu gia phả..." required>
                </div>
                <button type="submit" class="mayhen_family_tree_btn_primary mayhen_family_tree_full_btn">
                    Mở Xem Gia Phả &rarr;
                </button>
            </form>
        </div>
    </div>
@else
    <div class="mayhen_family_tree_workspace mayhen_family_tree_theme_{{ $themeSlug }} is-heritage-view"
         id="mayhenFamilyTreeApp"
         data-mode="viewer">

        <header class="mayhen_family_tree_topbar">
            <div class="mayhen_family_tree_topbar_group">
                <a href="{{ route('family_tree.index') }}" class="mayhen_family_tree_top_link mayhen_family_tree_hide_xs">
                    &larr; {{ $brandName }} Gia Phả
                </a>
                <div class="mayhen_family_tree_brand_title">
                    <strong id="mayhenFtTopTreeName">{{ $treeData['title'] }}</strong>
                    <small id="mayhenFtTopStats">{{ $stats['total_members'] }} thành viên • {{ $stats['generations_count'] }} đời • {{ $stats['memorial_count'] }} ngày giỗ Âm lịch</small>
                </div>
            </div>

            <div class="mayhen_family_tree_topbar_group">
                <button type="button" class="mayhen_family_tree_top_link mayhen_family_tree_hide_sm" id="mayhenFtBtnAnalytics">
                    📊 Thống kê
                </button>
                <button type="button" class="mayhen_family_tree_top_link" id="mayhenFtBtnExportStudio">
                    📦 <span class="mayhen_family_tree_hide_xs">Xuất &amp; In</span>
                </button>
                @if(!empty($isTemplatePreview))
                    <a href="{{ route('family_tree.studio', ['mau' => $themeSlug]) }}" class="mayhen_family_tree_top_cta">
                        ✦ Dùng Mẫu Này &rarr;
                    </a>
                @else
                    <a href="{{ route('family_tree.studio') }}" class="mayhen_family_tree_top_cta">
                        ✦ <span class="mayhen_family_tree_hide_xs">Tạo Gia Phả</span>
                    </a>
                @endif
            </div>
        </header>

        {{-- THANH CHIP NHANH 1 HÀNG TRÊN MOBILE --}}
        <div class="mayhen_family_tree_mobile_strip" aria-label="Phím tắt nhanh xem gia phả">
            <button type="button" class="mayhen_family_tree_mchip is-active" data-layout-btn="vertical">🌳 Đứng</button>
            <button type="button" class="mayhen_family_tree_mchip" data-layout-btn="horizontal">↔ Ngang</button>
            <button type="button" class="mayhen_family_tree_mchip" data-layout-btn="fan">🌀 Quạt</button>
            <button type="button" class="mayhen_family_tree_mchip" data-layout-btn="chronicle">📖 Phả Ký</button>
            <button type="button" class="mayhen_family_tree_mchip is-gold" data-mobile-tool="toggle-heritage" id="mayhenFtMobileHeritageToggle">🏮 Hoàng Gia</button>
            <button type="button" class="mayhen_family_tree_mchip" data-mobile-tool="anniversary">🕯️ Giỗ</button>
            <button type="button" class="mayhen_family_tree_mchip" data-mobile-tool="kinship">🧭 Xưng Hô</button>
            <button type="button" class="mayhen_family_tree_mchip" data-mobile-tool="directory">📋 Danh Bạ</button>
            <button type="button" class="mayhen_family_tree_mchip" data-mobile-tool="analytics">📊 Thống Kê</button>
            <button type="button" class="mayhen_family_tree_mchip is-accent" data-mobile-tool="export">📦 Xuất / In</button>
        </div>

        <div class="mayhen_family_tree_main_split">
            <section class="mayhen_family_tree_stage_wrap" aria-label="Cây gia phả trực tuyến">
                <div class="mayhen_family_tree_toolbar">
                    <div class="mayhen_family_tree_toolbar_group">
                        <div class="mayhen_family_tree_segmented" role="group" aria-label="Chế độ xem phả đồ">
                            <button type="button" class="mayhen_family_tree_seg_btn is-active" data-layout-btn="vertical">🌳 Đứng</button>
                            <button type="button" class="mayhen_family_tree_seg_btn" data-layout-btn="horizontal">↔ Ngang</button>
                            <button type="button" class="mayhen_family_tree_seg_btn" data-layout-btn="fan">🌀 Quạt</button>
                            <button type="button" class="mayhen_family_tree_seg_btn" data-layout-btn="chronicle">📖 Phả Ký</button>
                        </div>

                        <select id="mayhenFtStageBranchFilter" class="mayhen_family_tree_mini_select" aria-label="Lọc theo Chi hoặc Phái">
                            <option value="">Tất cả Chi / Phái</option>
                        </select>

                        <button type="button" class="mayhen_family_tree_pill_btn is-heritage-preview is-active" id="mayhenFtToggleHeritageViewBtn" title="Chuyển đổi giữa giao diện Phả Đồ Hoàng Gia (Cuốn Thư, Song Long, Trống Đồng) và giao diện Tối Giản">
                            🏮 Bản Hoàng Gia
                        </button>

                        <button type="button" class="mayhen_family_tree_pill_btn is-warn" id="mayhenFtResetFocusBtn" hidden>
                            ✕ Thoát lọc nhánh
                        </button>
                        <button type="button" class="mayhen_family_tree_pill_btn is-warn" id="mayhenFtClearKinshipHighlightBtn" hidden>
                            ✕ Tắt chiếu sáng xưng hô
                        </button>
                    </div>

                    <div class="mayhen_family_tree_toolbar_group">
                        <div class="mayhen_family_tree_search_box">
                            <input type="search" id="mayhenFtSearchInput" class="mayhen_family_tree_search_input" placeholder="Tìm tên người thân...">
                            <div id="mayhenFtSearchResults" class="mayhen_family_tree_search_results"></div>
                        </div>
                        <button type="button" class="mayhen_family_tree_pill_btn" id="mayhenFtBtnAnniversary">🕯️ Lịch Giỗ</button>
                        <button type="button" class="mayhen_family_tree_pill_btn" id="mayhenFtBtnKinship">🧭 Xưng Hô</button>
                        <button type="button" class="mayhen_family_tree_pill_btn" id="mayhenFtBtnDirectory">📋 Danh Bạ</button>
                        <button type="button" class="mayhen_family_tree_pill_btn is-accent" id="mayhenFtExportPng">⬇ Xuất / In</button>
                    </div>
                </div>

                <div class="mayhen_family_tree_canvas_viewport" id="mayhenFtViewport">
                    {{-- LỚP MỸ THUẬT DI SẢN HOÀNG GIA (HIỂN THỊ MẶC ĐỊNH TRÊN LINK CHIA SẺ) --}}
                    <div class="mayhen_family_tree_heritage_frame" aria-hidden="true"></div>
                    <img class="mayhen_family_tree_heritage_drum"
                         src="{{ asset('assets/client/images/family-tree/heritage-trong-dong.webp') }}"
                         alt=""
                         aria-hidden="true">
                    <div class="mayhen_family_tree_heritage_couplet is-left" id="mayhenFtViewerCoupletLeft" aria-hidden="true"></div>
                    <div class="mayhen_family_tree_heritage_couplet is-right" id="mayhenFtViewerCoupletRight" aria-hidden="true"></div>
                    <img class="mayhen_family_tree_heritage_lotus is-left"
                         src="{{ asset('assets/client/images/family-tree/heritage-lotus.webp') }}"
                         alt=""
                         aria-hidden="true">
                    <img class="mayhen_family_tree_heritage_lotus is-right"
                         src="{{ asset('assets/client/images/family-tree/heritage-lotus.webp') }}"
                         alt=""
                         aria-hidden="true">

                    <div class="mayhen_family_tree_canvas_header" id="mayhenFtCanvasHeader">
                        <span class="mayhen_family_tree_canvas_motto" id="mayhenFtCanvasMotto">{{ $settings['scroll_motto'] ?? 'ẨM THỦY TƯ NGUYÊN' }}</span>
                        <div class="mayhen_family_tree_canvas_title_row">
                            <h1 id="mayhenFtCanvasTitle">{{ $treeData['title'] }}</h1>
                            <p id="mayhenFtCanvasSub">{{ $treeData['ancestral_hall'] }}</p>
                        </div>
                    </div>

                    <div class="mayhen_family_tree_world" id="mayhenFtWorld">
                        <div class="mayhen_family_tree_heritage_crown" id="mayhenFtHeritageCrown" hidden></div>
                        <div class="mayhen_family_tree_gen_ruler" id="mayhenFtGenRuler"></div>
                        <svg class="mayhen_family_tree_svg_lines" id="mayhenFtSvgLines" width="4000" height="3000"></svg>
                        <div id="mayhenFtNodes"></div>
                    </div>

                    <div class="mayhen_family_tree_minimap" id="mayhenFtMinimap" title="Bấm để di chuyển nhanh">
                        <canvas id="mayhenFtMinimapCanvas" width="152" height="96"></canvas>
                    </div>

                    <div class="mayhen_family_tree_zoom_dock">
                        <button type="button" id="mayhenFtToggleAllCollapseBtn" title="Thu gọn / mở rộng toàn bộ nhánh">⊟</button>
                        <button type="button" id="mayhenFtQuickDensityBtn" title="Tiêu chuẩn / Gọn nhẹ">▤</button>
                        <span class="mayhen_family_tree_dock_sep"></span>
                        <button type="button" id="mayhenFtZoomOut" title="Thu nhỏ">−</button>
                        <span id="mayhenFtZoomLabel" class="mayhen_family_tree_zoom_pct">100%</span>
                        <button type="button" id="mayhenFtZoomIn" title="Phóng to">+</button>
                        <button type="button" id="mayhenFtZoomFit" title="Vừa màn hình">Vừa khung</button>
                    </div>
                </div>

                <div class="mayhen_family_tree_fan_view" id="mayhenFtFanView">
                    <div class="mayhen_family_tree_fan_bar">
                        <div class="mayhen_family_tree_fan_controls">
                            <label>Gốc quạt:
                                <select id="mayhenFtFanRootSelect" class="mayhen_family_tree_mini_select"></select>
                            </label>
                            <label>Kiểu quạt:
                                <select id="mayhenFtFanSpanSelect" class="mayhen_family_tree_mini_select">
                                    <option value="180" selected>Quạt 180° Cổ Điển</option>
                                    <option value="220">Quạt 220° Xòe Rộng</option>
                                    <option value="360">Vòng Tròn 360°</option>
                                </select>
                            </label>
                            <label>Số đời:
                                <select id="mayhenFtFanDepthSelect" class="mayhen_family_tree_mini_select">
                                    <option value="3">3 đời</option>
                                    <option value="4">4 đời</option>
                                    <option value="5" selected>5 đời</option>
                                    <option value="6">6 đời</option>
                                </select>
                            </label>
                        </div>
                        <div class="mayhen_family_tree_fan_actions">
                            <button type="button" class="mayhen_family_tree_pill_btn is-heritage-preview is-active" id="mayhenFtFanToggleHeritageBtn" title="Chuyển giữa Phả Đồ Quạt Hoàng Gia và Quạt Tối Giản">🏮 Quạt Hoàng Gia</button>
                            <button type="button" class="mayhen_family_tree_pill_btn" id="mayhenFtFanDownloadPng">⬇ PNG Quạt</button>
                            <button type="button" class="mayhen_family_tree_pill_btn" id="mayhenFtFanDownloadSvg">📐 SVG Vector</button>
                            <button type="button" class="mayhen_family_tree_pill_btn is-active" id="mayhenFtFanPrintBtn">🖨 In Quạt A3/A2</button>
                        </div>
                    </div>
                    <div class="mayhen_family_tree_fan_stage" id="mayhenFtFanStage"></div>
                </div>

                <div class="mayhen_family_tree_chronicle_view" id="mayhenFtChronicleView"></div>
            </section>
        </div>

        {{-- THANH ĐIỀU HƯỚNG DƯỚI CỐ ĐỊNH TRÊN MOBILE (CHẾ ĐỘ XEM) --}}
        <nav class="mayhen_family_tree_mobile_nav" aria-label="Điều hướng xem gia phả">
            <button type="button" class="mayhen_family_tree_mnav_btn is-active" data-mobile-nav="canvas">
                <span class="mayhen_family_tree_mnav_ico">🌳</span>
                <span>Phả đồ</span>
            </button>
            <button type="button" class="mayhen_family_tree_mnav_btn" data-mobile-tool="directory">
                <span class="mayhen_family_tree_mnav_ico">📋</span>
                <span>Danh bạ</span>
            </button>
            <button type="button" class="mayhen_family_tree_mnav_btn" data-mobile-tool="anniversary">
                <span class="mayhen_family_tree_mnav_ico">🕯️</span>
                <span>Lịch giỗ</span>
            </button>
            <button type="button" class="mayhen_family_tree_mnav_btn" data-mobile-tool="kinship">
                <span class="mayhen_family_tree_mnav_ico">🧭</span>
                <span>Xưng hô</span>
            </button>
            <button type="button" class="mayhen_family_tree_mnav_btn" data-mobile-nav="menu">
                <span class="mayhen_family_tree_mnav_ico">📂</span>
                <span>Danh mục</span>
            </button>
        </nav>
    </div>

    <aside class="mayhen_family_tree_drawer" id="mayhenFtDrawer" aria-label="Hồ sơ thành viên">
        <div class="mayhen_family_tree_drawer_head">
            <strong id="mayhenFtDrawerTitle">Hồ sơ</strong>
            <button type="button" class="mayhen_family_tree_pill_btn" id="mayhenFtDrawerClose">Đóng ✕</button>
        </div>
        <div class="mayhen_family_tree_drawer_body" id="mayhenFtDrawerBody"></div>
    </aside>

    <div class="mayhen_family_tree_modal_backdrop" id="mayhenFtToolModal">
        <div class="mayhen_family_tree_modal" id="mayhenFtToolModalBox">
            <div class="mayhen_family_tree_modal_head">
                <h2 id="mayhenFtToolModalTitle">Công cụ</h2>
                <button type="button" class="mayhen_family_tree_pill_btn" id="mayhenFtToolModalClose">✕</button>
            </div>
            <div id="mayhenFtToolModalBody"></div>
        </div>
    </div>

    <div class="mayhen_family_tree_toast" id="mayhenFtToast"></div>

    <script id="mayhenFamilyTreeBootstrap" type="application/json">@json($treeData, JSON_UNESCAPED_UNICODE)</script>
@endif
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/family-tree.js') }}"></script>
@endpush
