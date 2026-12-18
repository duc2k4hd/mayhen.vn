@extends('client.layouts.event-studio')

@php
    $brandName = \App\Models\PlatformSetting::getBrandName();
    $themeSlug = $treeData['template_style'] ?? 'hoang-kim-tu-duong';
    $settings = $treeData['settings'] ?? [];
    $accessRole = $accessRole ?? 'none';
    $canEdit = !empty($canEdit);
    $canManageCollaborators = !empty($canManageCollaborators);
    $isPrivateDenied = !empty($isPrivateDenied);
    $currentShowPath = request()->getRequestUri() ?: route('family_tree.show', $treeData['slug'], false);
    $roleBadgeText = match ($accessRole) {
        'owner' => '👑 Chủ gia phả',
        'edit' => '✎ Quyền Sửa',
        'view' => '👁 Quyền Xem',
        default => '',
    };
@endphp

@section('title', ($treeData['title'] ?? 'Gia Phả Online') . ' | ' . $brandName)
@section('robots', 'noindex, nofollow')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/common/invitation-fonts-v3.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/family-tree.css') }}">
@endpush

@section('content')
@if($isPrivateDenied)
    <div class="mayhen_family_tree_gate_page">
        <div class="mayhen_family_tree_gate_card">
            <span class="mayhen_family_tree_kicker">🛡️ Gia Phả Nội Bộ Dòng Họ</span>
            <h1 class="mayhen_family_tree_gate_h1">
                {{ $treeData['title'] }}
            </h1>
            @auth
                <p class="mayhen_family_tree_gate_desc">
                    Gia phả này chỉ mở cho <strong>Chủ gia phả</strong> và các <strong>tài khoản con cháu đã được cấp quyền</strong>.
                    Tài khoản hiện tại (<strong>{{ auth()->user()->email }}</strong>) chưa nằm trong danh sách được chia sẻ.
                    Hãy gửi địa chỉ email này cho chủ gia phả để được cấp quyền Xem hoặc Sửa.
                </p>
                <div style="display:flex; gap:8px; justify-content:center; flex-wrap:wrap;">
                    <a href="{{ route('family_tree.my_trees') }}" class="mayhen_family_tree_btn_primary">
                        Gia Phả Của Tôi &rarr;
                    </a>
                    <a href="{{ route('family_tree.index') }}" class="mayhen_family_tree_btn_outline">
                        Về Trang Gia Phả
                    </a>
                </div>
            @else
                <p class="mayhen_family_tree_gate_desc">
                    Gia phả này được chủ dòng họ cài đặt riêng tư chỉ dành cho con cháu được cấp quyền tài khoản.
                    Vui lòng đăng nhập đúng tài khoản đã được chủ gia phả cấp quyền để xem gia phả.
                </p>
                <div style="display:flex; gap:8px; justify-content:center; flex-wrap:wrap;">
                    <a href="{{ route('login', ['redirect' => $currentShowPath]) }}" class="mayhen_family_tree_btn_primary">
                        Đăng Nhập Tài Khoản Con Cháu &rarr;
                    </a>
                    <a href="{{ route('register', ['redirect' => $currentShowPath]) }}" class="mayhen_family_tree_btn_gold">
                        Đăng Ký Tài Khoản Mây Hẹn
                    </a>
                </div>
            @endauth
        </div>
    </div>
@elseif(!empty($isLocked))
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
            @guest
                <p style="margin:14px 0 0; font-size:12.5px; color:#6A635B;">
                    Con cháu đã được chủ gia phả cấp quyền tài khoản?
                    <a href="{{ route('login', ['redirect' => $currentShowPath]) }}" style="color:#85182A; font-weight:700;">Đăng nhập để vào thẳng</a>
                </p>
            @endguest
        </div>
    </div>
@else
    <div class="mayhen_family_tree_workspace mayhen_family_tree_viewer_mode mayhen_family_tree_theme_{{ $themeSlug }}"
         id="mayhenFamilyTreeApp"
         data-mode="viewer">

        {{-- THANH TIÊU ĐỀ HOÀNG GIA (ĐÚNG PHONG CÁCH TRÌNH CHIẾU TRANH PHẢ ĐỒ CHỈ XEM) --}}
        <header class="mayhen_family_tree_preview_bar mayhen_family_tree_viewer_topbar">
            <div class="mayhen_family_tree_preview_head">
                <a href="{{ route('family_tree.index') }}" class="mayhen_family_tree_preview_back_btn mayhen_family_tree_hide_xs">
                    &larr; Gia Phả
                </a>
                <div class="mayhen_family_tree_preview_heading">
                    <strong id="mayhenFtTopTreeName">
                        🏮 {{ $treeData['title'] }}
                        @if($roleBadgeText)
                            <span class="mayhen_family_tree_role_badge is-{{ $accessRole }}">{{ $roleBadgeText }}</span>
                        @endif
                    </strong>
                    <small id="mayhenFtTopStats">{{ $stats['total_members'] }} thành viên • {{ $stats['generations_count'] }} đời • {{ $stats['memorial_count'] }} ngày giỗ Âm lịch</small>
                </div>
            </div>

            <div class="mayhen_family_tree_preview_controls">
                <div class="mayhen_family_tree_preview_seg" role="group" aria-label="Chế độ xem gia phả">
                    <button type="button" class="mayhen_family_tree_preview_seg_btn is-active" data-layout-btn="vertical">🏮 Phả Đồ</button>
                    <button type="button" class="mayhen_family_tree_preview_seg_btn" data-layout-btn="fan">🌀 Quạt Tròn</button>
                    <button type="button" class="mayhen_family_tree_preview_seg_btn" data-layout-btn="chronicle">📖 Phả Ký</button>
                </div>

                <button type="button" class="mayhen_family_tree_preview_ctrl_btn is-active" id="mayhenFtViewerToggleCardsBtn" title="Chuyển giữa thẻ Phân Màu Theo Đời và Thẻ Trắng Cổ Điển">
                    🎨 Phân Màu Đời
                </button>

                <div class="mayhen_family_tree_preview_zoom" id="mayhenFtViewerZoomGroup" role="group" aria-label="Thu phóng phả đồ">
                    <button type="button" id="mayhenFtViewerZoomOut" title="Thu nhỏ">−</button>
                    <span id="mayhenFtViewerZoomPct">100%</span>
                    <button type="button" id="mayhenFtViewerZoomIn" title="Phóng to">+</button>
                    <button type="button" id="mayhenFtViewerZoomFit" title="Căn vừa khung">Vừa</button>
                </div>
            </div>

            <div class="mayhen_family_tree_preview_actions">
                @if($canManageCollaborators)
                    <button type="button" class="mayhen_family_tree_preview_act_btn" id="mayhenFtBtnCollaborators" title="Thêm tài khoản con cháu để Xem hoặc Sửa gia phả">
                        👥 <span class="mayhen_family_tree_hide_md">Phân Quyền</span>
                    </button>
                @endif
                <button type="button" class="mayhen_family_tree_preview_act_btn" id="mayhenFtBtnExportStudio" title="Tải ảnh PNG 3x, Vector SVG A0 hoặc In PDF">
                    📦 <span class="mayhen_family_tree_hide_xs">Xuất &amp; In</span>
                </button>
                @if(!empty($isTemplatePreview))
                    <a href="{{ route('family_tree.studio', ['mau' => $themeSlug]) }}" class="mayhen_family_tree_preview_act_btn is-cta">
                        ✦ Dùng Mẫu Này &rarr;
                    </a>
                @elseif($canEdit)
                    <a href="{{ route('family_tree.studio', ['tree' => $treeData['slug']]) }}" class="mayhen_family_tree_preview_act_btn is-cta" id="mayhenFtViewerEditLink">
                        ✎ <span class="mayhen_family_tree_hide_xs">Chỉnh Sửa</span>
                    </a>
                @else
                    <a href="{{ route('family_tree.studio') }}" class="mayhen_family_tree_preview_act_btn is-cta mayhen_family_tree_hide_sm">
                        ✦ Tạo Gia Phả
                    </a>
                @endif
            </div>
        </header>

        {{-- THANH CÔNG CỤ TRA CỨU CHỈ ĐỌC (DESKTOP) --}}
        <div class="mayhen_family_tree_toolbar mayhen_family_tree_viewer_subbar">
            <div class="mayhen_family_tree_toolbar_group">
                <select id="mayhenFtStageBranchFilter" class="mayhen_family_tree_mini_select" aria-label="Lọc theo Chi hoặc Phái">
                    <option value="">Tất cả Chi / Phái</option>
                </select>
                <button type="button" class="mayhen_family_tree_pill_btn is-warn" id="mayhenFtResetFocusBtn" hidden>
                    ✕ Thoát lọc nhánh
                </button>
                <button type="button" class="mayhen_family_tree_pill_btn is-warn" id="mayhenFtClearKinshipHighlightBtn" hidden>
                    ✕ Tắt chiếu sáng xưng hô
                </button>
                <span class="mayhen_family_tree_viewer_readonly_hint">
                    ✦ Bấm vào từng thẻ thành viên để xem hồ sơ chi tiết • Chế độ chỉ xem
                </span>
            </div>

            <div class="mayhen_family_tree_toolbar_group">
                <div class="mayhen_family_tree_search_box">
                    <input type="search" id="mayhenFtSearchInput" class="mayhen_family_tree_search_input" placeholder="Tìm tên người thân...">
                    <div id="mayhenFtSearchResults" class="mayhen_family_tree_search_results"></div>
                </div>
                <button type="button" class="mayhen_family_tree_pill_btn" id="mayhenFtBtnAnniversary">🕯️ Lịch Giỗ</button>
                <button type="button" class="mayhen_family_tree_pill_btn" id="mayhenFtBtnKinship">🧭 Xưng Hô 3 Miền</button>
                <button type="button" class="mayhen_family_tree_pill_btn" id="mayhenFtBtnTaboo">📜 Phạm Húy</button>
                <button type="button" class="mayhen_family_tree_pill_btn" id="mayhenFtBtnTimeline">⏳ Lịch Sử</button>
                <button type="button" class="mayhen_family_tree_pill_btn" id="mayhenFtBtnBranch">🌿 Nhánh</button>
                <button type="button" class="mayhen_family_tree_pill_btn" id="mayhenFtBtnDirectory">📋 Danh Bạ</button>
                <button type="button" class="mayhen_family_tree_pill_btn" id="mayhenFtBtnAnalytics">📊 Thống Kê</button>
            </div>
        </div>

        {{-- THANH CHIP NHANH 1 HÀNG TRÊN MOBILE --}}
        <div class="mayhen_family_tree_mobile_strip" aria-label="Phím tắt nhanh xem gia phả">
            <button type="button" class="mayhen_family_tree_mchip is-active" data-layout-btn="vertical">🏮 Phả Đồ</button>
            <button type="button" class="mayhen_family_tree_mchip" data-layout-btn="fan">🌀 Quạt</button>
            <button type="button" class="mayhen_family_tree_mchip" data-layout-btn="chronicle">📖 Phả Ký</button>
            <button type="button" class="mayhen_family_tree_mchip is-gold" data-mobile-tool="toggle-cards">🎨 Màu Đời</button>
            @if($canManageCollaborators)
                <button type="button" class="mayhen_family_tree_mchip" data-mobile-tool="collaborators">👥 Phân Quyền</button>
            @endif
            <button type="button" class="mayhen_family_tree_mchip" data-mobile-tool="anniversary">🕯️ Giỗ</button>
            <button type="button" class="mayhen_family_tree_mchip" data-mobile-tool="kinship">🧭 3 Miền</button>
            <button type="button" class="mayhen_family_tree_mchip" data-mobile-tool="taboo">📜 Phạm Húy</button>
            <button type="button" class="mayhen_family_tree_mchip" data-mobile-tool="timeline">⏳ Lịch Sử</button>
            <button type="button" class="mayhen_family_tree_mchip" data-mobile-tool="branch">🌿 Nhánh</button>
            <button type="button" class="mayhen_family_tree_mchip" data-mobile-tool="directory">📋 Danh Bạ</button>
            <button type="button" class="mayhen_family_tree_mchip is-accent" data-mobile-tool="export">📦 Xuất / In</button>
        </div>

        <div class="mayhen_family_tree_main_split">
            <section class="mayhen_family_tree_stage_wrap" aria-label="Tranh phả đồ gia tộc">
                {{-- SÂN KHẤU TRANH PHẢ ĐỒ HOÀNG GIA CHỈ XEM (KHÔNG KÉO CHUỘT / KHÔNG CHỈNH SỬA — BẤM TỪNG NGƯỜI ĐỂ XEM CHI TIẾT) --}}
                <div class="mayhen_family_tree_viewer_gallery" id="mayhenFtViewerPosterView">
                    <div class="mayhen_family_tree_viewer_poster_wrap" id="mayhenFtViewerPosterStage">
                        <div class="mayhen_family_tree_preview_loading">Đang kết xuất Tranh Phả Đồ Hoàng Gia...</div>
                    </div>
                </div>

                {{-- SÂN KHẤU PHẢ ĐỒ QUẠT TRÒN HOÀNG GIA --}}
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

                {{-- SÂN KHẤU CUỐN PHẢ KÝ SƠN SON RỒNG VÀNG --}}
                <div class="mayhen_family_tree_chronicle_view" id="mayhenFtChronicleView"></div>
            </section>
        </div>

        {{-- THANH ĐIỀU HƯỚNG DƯỚI CỐ ĐỊNH TRÊN MOBILE (CHẾ ĐỘ XEM) --}}
        <nav class="mayhen_family_tree_mobile_nav" aria-label="Điều hướng xem gia phả">
            <button type="button" class="mayhen_family_tree_mnav_btn is-active" data-mobile-nav="canvas">
                <span class="mayhen_family_tree_mnav_ico">🏮</span>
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
            <strong id="mayhenFtDrawerTitle">Hồ sơ thành viên</strong>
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
