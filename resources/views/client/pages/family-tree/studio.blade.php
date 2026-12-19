@extends('client.layouts.event-studio')

@php
    $brandName = \App\Models\PlatformSetting::getBrandName();
    $themeSlug = $initialTreeData['template_style'] ?? 'hoang-kim-tu-duong';
    $studioReturnUrl = request()->getRequestUri() ?: route('family_tree.studio', [], false);
    $settings = $initialTreeData['settings'] ?? [];
    $accessRole = $accessRole ?? 'new';
    $canManageCollaborators = !empty($canManageCollaborators);
    $isCollaboratorEditor = $accessRole === 'edit';
@endphp

@section('title', 'Studio Tạo Gia Phả Online Chuẩn Phả Học | ' . $brandName)
@section('robots', 'noindex, nofollow')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/common/invitation-fonts-v3.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/family-tree.css') }}">
@endpush

@section('content')
<div class="mayhen_family_tree_workspace mayhen_family_tree_theme_{{ $themeSlug }}"
     id="mayhenFamilyTreeApp"
     data-mode="studio">

    {{-- TOPBAR GỌN NHẸ TỐI ĐA KHÔNG GIAN --}}
    <header class="mayhen_family_tree_topbar">
        <div class="mayhen_family_tree_topbar_group">
            <button type="button"
                    class="mayhen_family_tree_icon_top_btn"
                    id="mayhenFtToggleSidebarBtn"
                    title="Thu gọn / Mở bảng điều khiển bên trái (tăng diện tích phả đồ)"
                    aria-label="Thu gọn hoặc mở bảng điều khiển">
                ◧
            </button>
            <a href="{{ route('family_tree.index') }}" class="mayhen_family_tree_top_link mayhen_family_tree_hide_xs">
                &larr; Gia Phả
            </a>
            <div class="mayhen_family_tree_brand_title">
                <strong id="mayhenFtTopTreeName">{{ $initialTreeData['title'] }}</strong>
                <small id="mayhenFtTopStats">Gói {{ $currentPlanLabel }} • Tạo &amp; xuất miễn phí</small>
            </div>
        </div>

        <div class="mayhen_family_tree_topbar_group">
            <button type="button"
                    class="mayhen_family_tree_autosave_pill is-idle"
                    id="mayhenFtAutosaveStatus"
                    title="Hệ thống tự động lưu nháp mỗi 5 giây khi có thay đổi. Bấm để lưu ngay lập tức.">
                <span class="mayhen_family_tree_autosave_dot" aria-hidden="true"></span>
                <span id="mayhenFtAutosaveLabel">Tự lưu 5s</span>
            </button>

            <div class="mayhen_family_tree_history_group" role="group" aria-label="Hoàn tác và làm lại">
                <button type="button" class="mayhen_family_tree_history_btn" id="mayhenFtUndoBtn" disabled title="Hoàn tác (Ctrl+Z)">
                    ↶ <span class="mayhen_family_tree_hide_md">Hoàn tác</span>
                </button>
                <button type="button" class="mayhen_family_tree_history_btn" id="mayhenFtRedoBtn" disabled title="Làm lại (Ctrl+Y)">
                    ↷ <span class="mayhen_family_tree_hide_md">Làm lại</span>
                </button>
            </div>

            <button type="button" class="mayhen_family_tree_top_link mayhen_family_tree_hide_sm" id="mayhenFtBtnAnalytics" title="Thống kê nhân khẩu & Kiểm toán lỗi phả hệ">
                📊 <span class="mayhen_family_tree_hide_lg">Thống kê</span>
                <span class="mayhen_family_tree_audit_dot" id="mayhenFtAuditBadge" hidden>0</span>
            </button>

            <button type="button" class="mayhen_family_tree_top_link mayhen_family_tree_hide_sm" id="mayhenFtBtnImport" title="Nhập nhanh từ Excel CSV, GEDCOM (.ged) hoặc JSON">
                📥 <span class="mayhen_family_tree_hide_lg">Nhập</span>
            </button>

            <button type="button" class="mayhen_family_tree_top_link mayhen_family_tree_top_preview_btn" id="mayhenFtBtnPreviewHeritage" title="Xem trước bản Phả Đồ Hoàng Gia (Cuốn Thư, Song Long, Trống Đồng) đúng như khi in và gửi link">
                👁 <span class="mayhen_family_tree_hide_xs">Xem Trước</span>
            </button>

            <button type="button" class="mayhen_family_tree_top_link" id="mayhenFtBtnExportStudio" title="Xuất PNG 4K, Vector SVG, In A0–A4, Sách A4, Excel, GEDCOM">
                📦 <span class="mayhen_family_tree_hide_xs">Xuất &amp; In</span>
            </button>

            @if($canManageCollaborators)
                <button type="button" class="mayhen_family_tree_top_link mayhen_family_tree_hide_sm" id="mayhenFtBtnCollaborators" title="Thêm tài khoản con cháu để Xem hoặc Sửa gia phả">
                    👥 <span class="mayhen_family_tree_hide_lg">Phân Quyền</span>
                </button>
            @endif

            @auth
                <a href="{{ route('family_tree.my_trees') }}" class="mayhen_family_tree_top_link mayhen_family_tree_hide_lg">
                    Của tôi
                </a>
            @endauth

            <button type="button" class="mayhen_family_tree_top_cta" id="mayhenFtTopPublishBtn">
                ✦ <span class="mayhen_family_tree_hide_xs">Link Thật</span>
            </button>
        </div>
    </header>

    {{-- THANH CHIP NHANH 1 HÀNG CHỈ HIỆN TRÊN MOBILE (<= 991px) --}}
    <div class="mayhen_family_tree_mobile_strip" aria-label="Phím tắt nhanh trên di động">
        <button type="button" class="mayhen_family_tree_mchip is-active" data-layout-btn="vertical">🌳 Đứng</button>
        <button type="button" class="mayhen_family_tree_mchip" data-layout-btn="horizontal">↔ Ngang</button>
        <button type="button" class="mayhen_family_tree_mchip" data-layout-btn="fan">🌀 Quạt</button>
        <button type="button" class="mayhen_family_tree_mchip" data-layout-btn="chronicle">📖 Phả Ký</button>
        <button type="button" class="mayhen_family_tree_mchip is-gold" data-mobile-tool="preview">👁 Xem Trước</button>
        <button type="button" class="mayhen_family_tree_mchip" data-mobile-tool="anniversary">🕯️ Giỗ</button>
        <button type="button" class="mayhen_family_tree_mchip" data-mobile-tool="kinship">🧭 3 Miền</button>
        <button type="button" class="mayhen_family_tree_mchip" data-mobile-tool="taboo">📜 Phạm Húy</button>
        <button type="button" class="mayhen_family_tree_mchip" data-mobile-tool="timeline">⏳ Lịch Sử</button>
        <button type="button" class="mayhen_family_tree_mchip" data-mobile-tool="branch">🌿 Lọc Nhánh</button>
        <button type="button" class="mayhen_family_tree_mchip" data-mobile-tool="analytics">📊 Kiểm Lỗi</button>
        <button type="button" class="mayhen_family_tree_mchip" data-mobile-tool="directory">📋 Danh Bạ</button>
        <button type="button" class="mayhen_family_tree_mchip" data-mobile-tool="import">📥 Nhập</button>
        <button type="button" class="mayhen_family_tree_mchip is-accent" data-mobile-tool="export">📦 Xuất / In</button>
    </div>

    <div class="mayhen_family_tree_main_split">
        {{-- SIDEBAR BÊN TRÁI (DESKTOP) / SHEET TRƯỢT (MOBILE) --}}
        <aside class="mayhen_family_tree_sidebar" id="mayhenFtSidebar" aria-label="Bảng điều khiển tạo gia phả">
            <div class="mayhen_family_tree_sidebar_mobile_head">
                <strong>Bảng Điều Khiển Gia Phả</strong>
                <button type="button" class="mayhen_family_tree_pill_btn" id="mayhenFtSidebarMobileClose">Đóng ✕</button>
            </div>

            <div class="mayhen_family_tree_tab_bar">
                <button type="button" class="mayhen_family_tree_tab_btn is-active" data-tab="info">1. Họ &amp; Mẫu</button>
                <button type="button" class="mayhen_family_tree_tab_btn" data-tab="members">2. Thành viên</button>
                <button type="button" class="mayhen_family_tree_tab_btn" data-tab="chronicle">3. Phả ký</button>
                <button type="button" class="mayhen_family_tree_tab_btn" data-tab="publish">4. Link thật</button>
            </div>

            <div class="mayhen_family_tree_tab_body">
                {{-- TAB 1: THÔNG TIN DÒNG HỌ, 6 PHONG CÁCH, HOÀNH PHI CÂU ĐỐI & HIỂN THỊ --}}
                <div class="mayhen_family_tree_tab_panel is-active" data-panel="info">
                    <div class="mayhen_family_tree_field">
                        <label for="mayhenFtTitleInput">Tên cuốn gia phả *</label>
                        <input type="text" id="mayhenFtTitleInput" class="mayhen_family_tree_input" value="{{ $initialTreeData['title'] }}">
                    </div>

                    <div class="mayhen_family_tree_grid_2">
                        <div class="mayhen_family_tree_field">
                            <label for="mayhenFtSurnameInput">Tên dòng họ</label>
                            <input type="text" id="mayhenFtSurnameInput" class="mayhen_family_tree_input" value="{{ $initialTreeData['family_surname'] }}">
                        </div>
                        <div class="mayhen_family_tree_field">
                            <label for="mayhenFtFoundedYearInput">Năm lập phả</label>
                            <input type="text" id="mayhenFtFoundedYearInput" class="mayhen_family_tree_input" value="{{ $settings['founded_year'] ?? date('Y') }}" placeholder="VD: 2026">
                        </div>
                    </div>

                    <div class="mayhen_family_tree_field">
                        <label for="mayhenFtHallInput">Từ đường / Quê gốc</label>
                        <input type="text" id="mayhenFtHallInput" class="mayhen_family_tree_input" value="{{ $initialTreeData['ancestral_hall'] }}">
                    </div>

                    <div class="mayhen_family_tree_grid_2">
                        <div class="mayhen_family_tree_field">
                            <label for="mayhenFtCompilerInput">Người biên soạn</label>
                            <input type="text" id="mayhenFtCompilerInput" class="mayhen_family_tree_input" value="{{ $settings['compiler_name'] ?? '' }}" placeholder="VD: Trưởng tộc Nguyễn...">
                        </div>
                        <div class="mayhen_family_tree_field">
                            <label for="mayhenFtHallMapInput">Google Maps Từ đường</label>
                            <input type="url" id="mayhenFtHallMapInput" class="mayhen_family_tree_input" value="{{ $settings['ancestral_hall_map'] ?? '' }}" placeholder="https://maps.google.com/...">
                        </div>
                    </div>

                    <div class="mayhen_family_tree_field">
                        <label>6 Phong cách phả đồ (In khổ lớn &amp; Online)</label>
                        <div class="mayhen_family_tree_theme_picker">
                            @foreach($templates as $tpl)
                                <button type="button"
                                        class="mayhen_family_tree_theme_chip {{ $themeSlug === $tpl['slug'] ? 'is-active' : '' }}"
                                        data-theme-slug="{{ $tpl['slug'] }}">
                                    <span class="mayhen_family_tree_theme_swatch" style="background:{{ $tpl['primary_color'] }}; border-color:{{ $tpl['accent_color'] }};"></span>
                                    <span class="mayhen_family_tree_theme_chip_text">
                                        <strong>{{ $tpl['name'] }}</strong>
                                        <small>{{ $tpl['badge'] }}</small>
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- HOÀNH PHI & CÂU ĐỐI --}}
                    <details class="mayhen_family_tree_accordion" open>
                        <summary>🏮 Hoành Phi &amp; Câu Đối Từ Đường</summary>
                        <div class="mayhen_family_tree_accordion_body">
                            <div class="mayhen_family_tree_field">
                                <label for="mayhenFtMottoPresetSelect">Chọn nhanh Hoành phi cổ điển</label>
                                <select id="mayhenFtMottoPresetSelect" class="mayhen_family_tree_select">
                                    <option value="">— Chọn mẫu Hoành phi —</option>
                                    <option value="0">ẨM THỦY TƯ NGUYÊN (Uống nước nhớ nguồn)</option>
                                    <option value="1">ĐỨC LƯU QUANG (Công đức tổ tiên tỏa sáng)</option>
                                    <option value="2">MỘC BẢN THỦY NGUYÊN (Cây có cội, nước có nguồn)</option>
                                    <option value="3">VẠN CỔ LƯU PHƯƠNG (Tiếng thơm dòng tộc)</option>
                                    <option value="4">PHÚC LỘC THỌ KHANG (Phúc đức tổ tông)</option>
                                    <option value="5">CỘI NGUỒN YÊU THƯƠNG (Gia đình hiện đại)</option>
                                </select>
                            </div>
                            <div class="mayhen_family_tree_field">
                                <label for="mayhenFtMottoInput">Chữ Hoành Phi (Đại tự)</label>
                                <input type="text" id="mayhenFtMottoInput" class="mayhen_family_tree_input" value="{{ $settings['scroll_motto'] ?? 'ẨM THỦY TƯ NGUYÊN' }}">
                            </div>
                            <div class="mayhen_family_tree_field">
                                <label for="mayhenFtMottoSubInput">Diễn nghĩa / Phụ đề Hoành phi</label>
                                <input type="text" id="mayhenFtMottoSubInput" class="mayhen_family_tree_input" value="{{ $settings['scroll_sub'] ?? '' }}">
                            </div>
                            <div class="mayhen_family_tree_field">
                                <label for="mayhenFtCoupletPresetSelect">Chọn nhanh Câu Đối (khi xuất &amp; in A0)</label>
                                <select id="mayhenFtCoupletPresetSelect" class="mayhen_family_tree_select">
                                    <option value="">— Chọn cặp Câu đối —</option>
                                    <option value="0">Tổ tông công đức – Tử hiếu tôn hiền</option>
                                    <option value="1">Cây có gốc – Nước có nguồn</option>
                                    <option value="2">Đức tổ lưu phương – Tôn hiền kế nghiệp</option>
                                    <option value="3">Bách thế bản chi – Thiên thu hương hỏa</option>
                                </select>
                            </div>
                            <div class="mayhen_family_tree_field">
                                <label for="mayhenFtCoupletLeftInput">Câu đối vế trái</label>
                                <input type="text" id="mayhenFtCoupletLeftInput" class="mayhen_family_tree_input" value="{{ $settings['couplet_left'] ?? '' }}">
                            </div>
                            <div class="mayhen_family_tree_field">
                                <label for="mayhenFtCoupletRightInput">Câu đối vế phải</label>
                                <input type="text" id="mayhenFtCoupletRightInput" class="mayhen_family_tree_input" value="{{ $settings['couplet_right'] ?? '' }}">
                            </div>
                        </div>
                    </details>

                    {{-- TÙY CHỈNH HIỂN THỊ & ĐƯỜNG NỐI --}}
                    <details class="mayhen_family_tree_accordion">
                        <summary>🎨 Tùy Chỉnh Hiển Thị &amp; Đường Nối</summary>
                        <div class="mayhen_family_tree_accordion_body">
                            <div class="mayhen_family_tree_grid_2">
                                <div class="mayhen_family_tree_field">
                                    <label for="mayhenFtLineStyleSelect">Kiểu đường nối</label>
                                    <select id="mayhenFtLineStyleSelect" class="mayhen_family_tree_select">
                                        <option value="orthogonal" {{ ($settings['line_style'] ?? 'orthogonal') === 'orthogonal' ? 'selected' : '' }}>Vuông góc cổ điển</option>
                                        <option value="curved" {{ ($settings['line_style'] ?? '') === 'curved' ? 'selected' : '' }}>Cong mềm mại</option>
                                    </select>
                                </div>
                                <div class="mayhen_family_tree_field">
                                    <label for="mayhenFtDensitySelect">Kích cỡ thẻ</label>
                                    <select id="mayhenFtDensitySelect" class="mayhen_family_tree_select">
                                        <option value="standard" {{ ($settings['node_density'] ?? 'standard') === 'standard' ? 'selected' : '' }}>Tiêu chuẩn</option>
                                        <option value="compact" {{ ($settings['node_density'] ?? '') === 'compact' ? 'selected' : '' }}>Gọn (cây lớn)</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mayhen_family_tree_check_grid">
                                <label class="mayhen_family_tree_check_item"><input type="checkbox" id="mayhenFtToggleAvatars" {{ ($settings['show_avatars'] ?? true) ? 'checked' : '' }}> Ảnh chân dung</label>
                                <label class="mayhen_family_tree_check_item"><input type="checkbox" id="mayhenFtToggleDates" {{ ($settings['show_dates'] ?? true) ? 'checked' : '' }}> Năm sinh / mất</label>
                                <label class="mayhen_family_tree_check_item"><input type="checkbox" id="mayhenFtToggleAnniversary" {{ ($settings['show_anniversary'] ?? true) ? 'checked' : '' }}> Ngày giỗ ÂL</label>
                                <label class="mayhen_family_tree_check_item"><input type="checkbox" id="mayhenFtToggleTitles" {{ ($settings['show_titles'] ?? true) ? 'checked' : '' }}> Danh xưng / Tự</label>
                                <label class="mayhen_family_tree_check_item"><input type="checkbox" id="mayhenFtToggleBranches" {{ ($settings['show_branches'] ?? true) ? 'checked' : '' }}> Màu Chi / Phái</label>
                                <label class="mayhen_family_tree_check_item"><input type="checkbox" id="mayhenFtToggleRuler" {{ ($settings['show_gen_ruler'] ?? true) ? 'checked' : '' }}> Thước đo Đời</label>
                                <label class="mayhen_family_tree_check_item"><input type="checkbox" id="mayhenFtToggleScroll" {{ ($settings['show_scroll_banner'] ?? true) ? 'checked' : '' }}> Hoành phi</label>
                                <label class="mayhen_family_tree_check_item"><input type="checkbox" id="mayhenFtToggleCouplets" {{ ($settings['show_couplets'] ?? true) ? 'checked' : '' }}> Câu đối (Xuất)</label>
                            </div>
                        </div>
                    </details>

                    {{-- QUẢN LÝ CHI / PHÁI --}}
                    <details class="mayhen_family_tree_accordion">
                        <summary>🌿 Quản Lý Chi / Phái Dòng Họ</summary>
                        <div class="mayhen_family_tree_accordion_body">
                            <div id="mayhenFtBranchesEditor" class="mayhen_family_tree_branch_list"></div>
                            <div class="mayhen_family_tree_branch_add_row">
                                <input type="text" id="mayhenFtNewBranchName" class="mayhen_family_tree_input" placeholder="Tên chi mới (VD: Chi Tư)...">
                                <button type="button" class="mayhen_family_tree_pill_btn is-active" id="mayhenFtAddBranchBtn">+ Thêm</button>
                            </div>
                        </div>
                    </details>

                    {{-- BỘ KHỞI TẠO NHANH --}}
                    <details class="mayhen_family_tree_accordion">
                        <summary>⚡ Khởi Tạo Mẫu Nhanh / Đặt Lại</summary>
                        <div class="mayhen_family_tree_accordion_body">
                            <div class="mayhen_family_tree_preset_stack">
                                <button type="button" class="mayhen_family_tree_quick_add_btn" id="mayhenFtResetDraftBtn">↺ Nạp mẫu chuẩn 4 đời (Đa thê • 16 người)</button>
                                <button type="button" class="mayhen_family_tree_quick_add_btn" data-quick-preset="nuclear_3gen">👨‍👩‍👧‍👦 Mẫu gia đình gọn 3 đời (7 người)</button>
                                <button type="button" class="mayhen_family_tree_quick_add_btn" data-quick-preset="blank_founder">🌱 Bắt đầu từ 1 Cụ Thủy Tổ (Trống)</button>
                            </div>
                        </div>
                    </details>
                </div>

                {{-- TAB 2: DANH SÁCH THÀNH VIÊN & KÉO THẢ --}}
                <div class="mayhen_family_tree_tab_panel" data-panel="members">
                    <div class="mayhen_family_tree_member_toolbar">
                        <div class="mayhen_family_tree_member_filter_row">
                            <input type="search"
                                   id="mayhenFtSidebarMemberSearch"
                                   class="mayhen_family_tree_input mayhen_family_tree_member_search_input"
                                   placeholder="Tìm tên, tên tự, chi...">
                            <span class="mayhen_family_tree_member_stats" id="mayhenFtSidebarMemberStats"></span>
                        </div>

                        <div class="mayhen_family_tree_selected_bar" id="mayhenFtSelectedMemberBar">
                            Đang chọn: <strong id="mayhenFtSelectedMemberName">—</strong>
                        </div>

                        <div class="mayhen_family_tree_quick_add_grid">
                            <button type="button" class="mayhen_family_tree_quick_add_btn is-primary" id="mayhenFtAddStandaloneBtn" data-toolbar-add="child">
                                + Thêm Con
                            </button>
                            <button type="button" class="mayhen_family_tree_quick_add_btn" data-toolbar-add="spouse">
                                + Vợ / Chồng
                            </button>
                            <button type="button" class="mayhen_family_tree_quick_add_btn" data-toolbar-add="parent">
                                + Cha / Mẹ
                            </button>
                            <button type="button" class="mayhen_family_tree_quick_add_btn" data-toolbar-add="sibling">
                                + Anh / Chị / Em
                            </button>
                        </div>

                        <button type="button" class="mayhen_family_tree_quick_add_btn" id="mayhenFtOpenDirectoryFromSidebar">
                            📋 Mở Bảng Danh Bạ Toàn Dòng Họ
                        </button>

                        <div class="mayhen_family_tree_dnd_hint">
                            <span>⠿</span> <strong>Kéo thả chuẩn phả học:</strong> Thả giữa thẻ = <em>Làm Con</em> • Thả góc phải trên = <em>Hôn phối</em> • Thả cạnh trái/phải = <em>Đổi thứ tự anh em</em> • Thả vùng trống = <em>Đổi Đời</em>.
                        </div>
                    </div>
                    <div id="mayhenFtSidebarMemberList" class="mayhen_family_tree_member_groups"></div>
                </div>

                {{-- TAB 3: PHẢ KÝ & TỘC ƯỚC --}}
                <div class="mayhen_family_tree_tab_panel" data-panel="chronicle">
                    <div class="mayhen_family_tree_field">
                        <label for="mayhenFtIntroInput">Lời nói đầu &amp; Phả ký dòng họ</label>
                        <textarea id="mayhenFtIntroInput" class="mayhen_family_tree_textarea" rows="7">{{ $initialTreeData['intro_chronicle'] }}</textarea>
                    </div>
                    <div class="mayhen_family_tree_field">
                        <label for="mayhenFtRulesInput">Tộc ước &amp; Gia huấn</label>
                        <textarea id="mayhenFtRulesInput" class="mayhen_family_tree_textarea" rows="7">{{ $initialTreeData['clan_rules'] }}</textarea>
                    </div>
                    <button type="button" class="mayhen_family_tree_quick_add_btn is-primary" id="mayhenFtQuickPrintBookBtn" style="width:100%;">
                        📖 Xem &amp; In Cuốn Gia Phả A4 Cổ Điển
                    </button>
                </div>

                {{-- TAB 4: XUẤT BẢN LINK THẬT, BẢO MẬT & PHÂN QUYỀN CON CHÁU --}}
                <div class="mayhen_family_tree_tab_panel" data-panel="publish">
                    @if($isCollaboratorEditor)
                        <div class="mayhen_family_tree_info_box">
                            <strong>✎ Quyền Cộng Tác Chỉnh Sửa (Con Cháu)</strong>
                            <p>
                                Bạn đang được Chủ gia phả cấp quyền <strong>Xem &amp; Sửa</strong> cây gia phả này. Mọi thay đổi sau khi bấm lưu sẽ cập nhật trực tiếp lên link dòng họ. Cài đặt mật khẩu và danh sách phân quyền chỉ Chủ gia phả mới thay đổi được.
                            </p>
                        </div>
                    @else
                        <div class="mayhen_family_tree_info_box">
                            <strong>Quyền tạo link thật: Gói Premium (0đ)</strong>
                            <p>
                                @if($canCreateRealLink)
                                    Tài khoản của bạn đang ở gói <strong>{{ $currentPlanLabel }}</strong> — đủ điều kiện xuất bản link gia phả thật và phân quyền cho tài khoản con cháu.
                                @else
                                    Bạn đang dùng thử miễn phí. Hãy đăng nhập tài khoản Mây Hẹn để nhận miễn phí gói <strong>Thành Viên (Premium)</strong> và tạo link chia sẻ thật cho dòng họ.
                                @endif
                            </p>
                        </div>

                        <div class="mayhen_family_tree_field">
                            <label for="mayhenFtVisibilitySelect">Chế độ bảo mật link chia sẻ</label>
                            <select id="mayhenFtVisibilitySelect" class="mayhen_family_tree_select">
                                <option value="public" {{ ($initialTreeData['visibility'] ?? 'public') === 'public' ? 'selected' : '' }}>Ai có link đều xem được (ẩn khỏi Google)</option>
                                <option value="password" {{ ($initialTreeData['visibility'] ?? '') === 'password' ? 'selected' : '' }}>Khóa bằng mật khẩu dòng họ (con cháu có quyền vào thẳng)</option>
                                <option value="private" {{ ($initialTreeData['visibility'] ?? '') === 'private' ? 'selected' : '' }}>Nội bộ: Chỉ chủ gia phả &amp; tài khoản con cháu được cấp quyền</option>
                            </select>
                        </div>

                        <div class="mayhen_family_tree_field" id="mayhenFtPasswordWrap" @if(($initialTreeData['visibility'] ?? '') !== 'password') hidden @endif>
                            <label for="mayhenFtPasswordInput">Mật khẩu mở xem gia phả (tối thiểu 4 ký tự)</label>
                            <input type="password" id="mayhenFtPasswordInput" class="mayhen_family_tree_input" placeholder="Nhập mật khẩu...">
                        </div>
                    @endif

                    <button type="button"
                            class="mayhen_family_tree_btn_primary mayhen_family_tree_full_btn"
                            id="mayhenFtPublishBtn"
                            data-publish-url="{{ route('family_tree.publish') }}">
                        {{ !empty($editingTree) ? ($isCollaboratorEditor ? '💾 Lưu Cập Nhật Gia Phả' : '💾 Cập Nhật Link Gia Phả Thật') : '✦ Xuất Bản & Tạo Link Thật' }}
                    </button>

                    <div id="mayhenFtPublishResult" class="mayhen_family_tree_publish_result" hidden></div>

                    @if(!$isCollaboratorEditor)
                        <div class="mayhen_family_tree_collab_sidebar_box" id="mayhenFtSidebarCollabBox">
                            <div class="mayhen_family_tree_collab_sidebar_head">
                                <strong>👥 Phân Quyền Tài Khoản Con Cháu</strong>
                                <span id="mayhenFtSidebarCollabCount" class="mayhen_family_tree_gen_pill">{{ count($initialTreeData['collaborators'] ?? []) }} người</span>
                            </div>
                            <p class="mayhen_family_tree_collab_sidebar_hint" id="mayhenFtSidebarCollabHint">
                                @if($canManageCollaborators)
                                    Nhập <strong>Email tài khoản Mây Hẹn</strong> của con cháu (bắt buộc đã đăng ký) để cấp quyền <strong>Chỉ Xem</strong> hoặc <strong>Xem &amp; Sửa</strong>. Số điện thoại chỉ là phụ, không bắt buộc.
                                @else
                                    Hãy bấm <strong>Xuất Bản &amp; Tạo Link Thật</strong> ở trên trước, sau đó bạn có thể thêm tài khoản con cháu để Xem hoặc Sửa ngay tại đây.
                                @endif
                            </p>
                            <button type="button"
                                    class="mayhen_family_tree_quick_add_btn is-primary"
                                    id="mayhenFtOpenCollabFromSidebar"
                                    style="width:100%;"
                                    @if(!$canManageCollaborators) disabled @endif>
                                👥 Quản Lý Tài Khoản Con Cháu (Xem | Sửa)
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </aside>

        {{-- SÂN KHẤU PHẢ ĐỒ TƯƠNG TÁC --}}
        <section class="mayhen_family_tree_stage_wrap" aria-label="Sân khấu cây gia phả">
            {{-- RIBBON CÔNG CỤ GỌN 1 HÀNG — CHÍNH HIỆN NGOÀI, PHỤ GOM VÀO NÚT NHANH TIỆN ÍCH --}}
            <div class="mayhen_family_tree_toolbar">
                <div class="mayhen_family_tree_toolbar_group mayhen_family_tree_toolbar_primary">
                    <div class="mayhen_family_tree_segmented" role="group" aria-label="Chế độ xem phả đồ">
                        <button type="button" class="mayhen_family_tree_seg_btn is-active" data-layout-btn="vertical" title="Phả đồ đứng truyền thống">Đứng</button>
                        <button type="button" class="mayhen_family_tree_seg_btn" data-layout-btn="horizontal" title="Phả đồ ngang trái sang phải">Ngang</button>
                        <button type="button" class="mayhen_family_tree_seg_btn" data-layout-btn="fan" title="Phả đồ hình quạt tròn cổ điển">Quạt</button>
                        <button type="button" class="mayhen_family_tree_seg_btn" data-layout-btn="chronicle" title="Đọc dạng sách Cuốn Phả Ký">Phả Ký</button>
                    </div>

                    <select id="mayhenFtStageBranchFilter" class="mayhen_family_tree_mini_select" aria-label="Lọc theo Chi hoặc Phái">
                        <option value="">Tất cả Chi / Phái</option>
                    </select>

                    <button type="button" class="mayhen_family_tree_pill_btn is-warn" id="mayhenFtResetFocusBtn" hidden>
                        ✕ Thoát lọc nhánh
                    </button>
                    <button type="button" class="mayhen_family_tree_pill_btn is-warn" id="mayhenFtClearKinshipHighlightBtn" hidden>
                        ✕ Tắt xưng hô
                    </button>
                </div>

                <div class="mayhen_family_tree_toolbar_group mayhen_family_tree_toolbar_secondary">
                    <div class="mayhen_family_tree_search_box">
                        <svg class="mayhen_family_tree_search_ico" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"></circle>
                            <path d="m20 20-3.5-3.5"></path>
                        </svg>
                        <input type="search" id="mayhenFtSearchInput" class="mayhen_family_tree_search_input" placeholder="Tìm tên, tự, chi... (/)">
                        <div id="mayhenFtSearchResults" class="mayhen_family_tree_search_results"></div>
                    </div>

                    <div class="mayhen_family_tree_tools_dropdown" id="mayhenFtToolsDropdown">
                        <button type="button"
                                class="mayhen_family_tree_pill_btn mayhen_family_tree_tools_trigger"
                                id="mayhenFtToolsMenuBtn"
                                aria-haspopup="true"
                                aria-expanded="false"
                                aria-controls="mayhenFtToolsPopover">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="3" width="7" height="7" rx="1.5"></rect>
                                <rect x="14" y="3" width="7" height="7" rx="1.5"></rect>
                                <rect x="3" y="14" width="7" height="7" rx="1.5"></rect>
                                <rect x="14" y="14" width="7" height="7" rx="1.5"></rect>
                            </svg>
                            <span>Tiện ích</span>
                            <svg class="mayhen_family_tree_tools_caret" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m6 9 6 6 6-6"></path>
                            </svg>
                        </button>

                        <div class="mayhen_family_tree_tools_popover" id="mayhenFtToolsPopover" role="menu" hidden>
                            <div class="mayhen_family_tree_tools_section_label">Công cụ phả học</div>
                            <div class="mayhen_family_tree_tools_grid">
                                <button type="button" class="mayhen_family_tree_tools_item" id="mayhenFtBtnAnniversary" role="menuitem">
                                    <strong>Lịch Giỗ Âm Lịch</strong>
                                    <span>12 tháng &amp; xuất .ics</span>
                                </button>
                                <button type="button" class="mayhen_family_tree_tools_item" id="mayhenFtBtnKinship" role="menuitem">
                                    <strong>Xưng Hô 3 Miền</strong>
                                    <span>Tra cứu 9 đời Bắc–Trung–Nam</span>
                                </button>
                                <button type="button" class="mayhen_family_tree_tools_item" id="mayhenFtBtnTaboo" role="menuitem">
                                    <strong>Kiểm Tra Phạm Húy</strong>
                                    <span>Gợi ý đặt tên con cháu</span>
                                </button>
                                <button type="button" class="mayhen_family_tree_tools_item" id="mayhenFtBtnTimeline" role="menuitem">
                                    <strong>Dòng Lịch Sử</strong>
                                    <span>Biên niên sử dòng họ</span>
                                </button>
                                <button type="button" class="mayhen_family_tree_tools_item" id="mayhenFtBtnBranch" role="menuitem">
                                    <strong>Tập Trung Nhánh</strong>
                                    <span>Lọc riêng tổ tiên / hậu duệ</span>
                                </button>
                                <button type="button" class="mayhen_family_tree_tools_item" id="mayhenFtBtnDirectory" role="menuitem">
                                    <strong>Danh Bạ Dòng Họ</strong>
                                    <span>Bảng tra cứu toàn bộ</span>
                                </button>
                            </div>
                            <div class="mayhen_family_tree_tools_footer">
                                <button type="button" class="mayhen_family_tree_tools_action" id="mayhenFtStagePreviewBtn" role="menuitem">Xem Trước Phả Đồ</button>
                                <button type="button" class="mayhen_family_tree_tools_action is-primary" id="mayhenFtExportPng" role="menuitem">Xuất Ảnh / In Sách A4</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- SÂN KHẤU CÂY GIA PHẢ (ĐỨNG & NGANG) --}}
            <div class="mayhen_family_tree_canvas_viewport" id="mayhenFtViewport">
                <div class="mayhen_family_tree_canvas_header" id="mayhenFtCanvasHeader">
                    <span class="mayhen_family_tree_canvas_motto" id="mayhenFtCanvasMotto">{{ $settings['scroll_motto'] ?? 'ẨM THỦY TƯ NGUYÊN' }}</span>
                    <div class="mayhen_family_tree_canvas_title_row">
                        <h1 id="mayhenFtCanvasTitle">{{ $initialTreeData['title'] }}</h1>
                        <p id="mayhenFtCanvasSub"></p>
                    </div>
                </div>

                <div class="mayhen_family_tree_world" id="mayhenFtWorld">
                    <div class="mayhen_family_tree_gen_ruler" id="mayhenFtGenRuler"></div>
                    <svg class="mayhen_family_tree_svg_lines" id="mayhenFtSvgLines" width="4000" height="3000"></svg>
                    <div id="mayhenFtNodes"></div>
                    {{-- THANH THAO TÁC NHANH BÁM NGAY TRÊN THẺ ĐANG CHỌN --}}
                    <div class="mayhen_family_tree_node_quick_bar" id="mayhenFtNodeQuickBar" hidden>
                        <button type="button" data-node-quick="child" title="Thêm con cho người này">+ Con</button>
                        <button type="button" data-node-quick="spouse" title="Thêm vợ hoặc chồng">+ Vợ/Chồng</button>
                        <button type="button" data-node-quick="parent" title="Thêm cha hoặc mẹ">+ Cha/Mẹ</button>
                        <button type="button" data-node-quick="sibling" title="Thêm anh, chị hoặc em">+ Anh/Em</button>
                        <button type="button" data-node-quick="edit" class="is-accent" title="Mở hồ sơ chi tiết">✎ Sửa</button>
                        <button type="button" data-node-quick="focus" title="Chỉ xem nhánh của người này">🔍 Nhánh</button>
                    </div>
                </div>

                {{-- BẢN ĐỒ THU NHỎ (MINIMAP) GÓC DƯỚI TRÁI --}}
                <div class="mayhen_family_tree_minimap" id="mayhenFtMinimap" title="Bấm vào bản đồ thu nhỏ để di chuyển nhanh">
                    <canvas id="mayhenFtMinimapCanvas" width="152" height="96"></canvas>
                </div>

                {{-- THANH ZOOM & ĐIỀU KHIỂN GÓC DƯỚI PHẢI --}}
                <div class="mayhen_family_tree_zoom_dock">
                    <button type="button" id="mayhenFtToggleAllCollapseBtn" title="Thu gọn hoặc mở rộng toàn bộ nhánh">⊟</button>
                    <button type="button" id="mayhenFtQuickDensityBtn" title="Chuyển chế độ thẻ Tiêu chuẩn / Gọn nhẹ">▤</button>
                    <span class="mayhen_family_tree_dock_sep"></span>
                    <button type="button" id="mayhenFtZoomOut" title="Thu nhỏ">−</button>
                    <span id="mayhenFtZoomLabel" class="mayhen_family_tree_zoom_pct">100%</span>
                    <button type="button" id="mayhenFtZoomIn" title="Phóng to">+</button>
                    <button type="button" id="mayhenFtZoomFit" title="Tự căn vừa màn hình">Vừa khung</button>
                </div>
            </div>

            {{-- SÂN KHẤU PHẢ ĐỒ QUẠT TRÒN (FAN CHART) --}}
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
                        <button type="button" class="mayhen_family_tree_pill_btn is-heritage-preview is-active" id="mayhenFtFanToggleHeritageBtn" title="Chuyển giữa Phả Đồ Quạt Hoàng Gia (Cuốn Thư, Song Long, Trống Đồng, Phân Màu Đời) và Quạt Tối Giản">🏮 Quạt Hoàng Gia</button>
                        <button type="button" class="mayhen_family_tree_pill_btn" id="mayhenFtFanDownloadPng">⬇ PNG Quạt</button>
                        <button type="button" class="mayhen_family_tree_pill_btn" id="mayhenFtFanDownloadSvg">📐 SVG Vector</button>
                        <button type="button" class="mayhen_family_tree_pill_btn is-active" id="mayhenFtFanPrintBtn">🖨 In Quạt A3/A2</button>
                    </div>
                </div>
                <div class="mayhen_family_tree_fan_stage" id="mayhenFtFanStage"></div>
            </div>

            {{-- CHẾ ĐỘ CUỐN PHẢ KÝ CỔ ĐIỂN --}}
            <div class="mayhen_family_tree_chronicle_view" id="mayhenFtChronicleView"></div>
        </section>
    </div>

    {{-- THANH ĐIỀU HƯỚNG DƯỚI CỐ ĐỊNH CHỈ HIỆN TRÊN MOBILE (<= 991px) --}}
    <nav class="mayhen_family_tree_mobile_nav" aria-label="Điều hướng ứng dụng di động">
        <button type="button" class="mayhen_family_tree_mnav_btn is-active" data-mobile-nav="canvas">
            <span class="mayhen_family_tree_mnav_ico">🌳</span>
            <span>Phả đồ</span>
        </button>
        <button type="button" class="mayhen_family_tree_mnav_btn" data-mobile-nav="members">
            <span class="mayhen_family_tree_mnav_ico">👥</span>
            <span>Thành viên</span>
        </button>
        <button type="button" class="mayhen_family_tree_mnav_btn is-fab" data-mobile-nav="quickadd">
            <span class="mayhen_family_tree_mnav_ico">＋</span>
            <span>Thêm</span>
        </button>
        <button type="button" class="mayhen_family_tree_mnav_btn" data-mobile-nav="menu">
            <span class="mayhen_family_tree_mnav_ico">📂</span>
            <span>Danh mục</span>
        </button>
        <button type="button" class="mayhen_family_tree_mnav_btn" data-mobile-nav="edit">
            <span class="mayhen_family_tree_mnav_ico">✎</span>
            <span>Hồ sơ</span>
        </button>
    </nav>
</div>

{{-- DRAWER CHI TIẾT / CHỈNH SỬA THÀNH VIÊN --}}
<aside class="mayhen_family_tree_drawer" id="mayhenFtDrawer" aria-label="Thông tin thành viên">
    <div class="mayhen_family_tree_drawer_head">
        <strong id="mayhenFtDrawerTitle">Thành viên</strong>
        <button type="button" class="mayhen_family_tree_pill_btn" id="mayhenFtDrawerClose">Đóng ✕</button>
    </div>
    <div class="mayhen_family_tree_drawer_body" id="mayhenFtDrawerBody"></div>
</aside>

{{-- MODAL ĐA NĂNG: XUẤT/IN, NHẬP, THỐNG KÊ, DANH BẠ, LỊCH GIỖ, XƯNG HÔ, DANH MỤC MOBILE --}}
<div class="mayhen_family_tree_modal_backdrop" id="mayhenFtToolModal">
    <div class="mayhen_family_tree_modal" id="mayhenFtToolModalBox">
        <div class="mayhen_family_tree_modal_head">
            <h2 id="mayhenFtToolModalTitle">Công cụ gia phả</h2>
            <button type="button" class="mayhen_family_tree_pill_btn" id="mayhenFtToolModalClose">✕</button>
        </div>
        <div id="mayhenFtToolModalBody"></div>
    </div>
</div>

{{-- MODAL YÊU CẦU ĐĂNG NHẬP GÓI PREMIUM KHI TẠO LINK THẬT --}}
<div class="mayhen_family_tree_modal_backdrop" id="mayhenFtPremiumModal">
    <div class="mayhen_family_tree_modal mayhen_family_tree_modal_center">
        <span class="mayhen_family_tree_kicker">Đặc quyền Thành Viên (Premium 0đ)</span>
        <h2 class="mayhen_family_tree_modal_serif_h2">
            Đăng Nhập Để Tạo Link Gia Phả Thật
        </h2>
        <p class="mayhen_family_tree_modal_lead">
            Bạn vẫn có thể vẽ, lưu nháp trên máy, xuất ảnh PNG 4K, SVG in khổ lớn A0 và in sách A4 hoàn toàn miễn phí.
            Để xuất bản đường dẫn chia sẻ online cho dòng họ (kèm bảo mật mật khẩu), hãy đăng nhập hoặc tạo tài khoản Mây Hẹn để nhận ngay <strong>gói Thành Viên Premium miễn phí</strong>!
        </p>
        <p class="mayhen_family_tree_modal_safe_box">
            ✦ Toàn bộ cây gia phả và thông tin bạn vừa nhập đã được <strong>tự động lưu an toàn</strong>. Sau khi đăng nhập hoặc đăng ký xong, hệ thống sẽ đưa bạn quay lại đúng trang này và giữ nguyên 100% dữ liệu.
        </p>
        <div class="mayhen_family_tree_modal_cta_row">
            <a href="{{ route('login', ['redirect' => $studioReturnUrl]) }}" id="mayhenFtModalLoginLink" class="mayhen_family_tree_btn_primary">
                Đăng Nhập Ngay &rarr;
            </a>
            <a href="{{ route('register', ['redirect' => $studioReturnUrl]) }}" id="mayhenFtModalRegisterLink" class="mayhen_family_tree_btn_gold">
                Đăng Ký Miễn Phí (Gói Premium)
            </a>
            <button type="button" class="mayhen_family_tree_btn_outline" id="mayhenFtPremiumModalClose">
                Tiếp Tục Dùng Thử
            </button>
        </div>
    </div>
</div>

{{-- POPUP TỰ CODE CẢNH BÁO KHI RỜI TRANG / TẢI LẠI TRANG LÚC CÓ THAY ĐỔI MỚI --}}
<div class="mayhen_family_tree_modal_backdrop" id="mayhenFtLeaveModal" role="dialog" aria-modal="true" aria-labelledby="mayhenFtLeaveModalTitle">
    <div class="mayhen_family_tree_modal mayhen_family_tree_leave_modal">
        <div class="mayhen_family_tree_leave_icon" aria-hidden="true">🛡️</div>
        <span class="mayhen_family_tree_kicker">Bảo vệ công sức dựng gia phả</span>
        <h2 class="mayhen_family_tree_modal_serif_h2" id="mayhenFtLeaveModalTitle">
            Bạn đang có thay đổi mới trên gia phả
        </h2>
        <p class="mayhen_family_tree_modal_lead" id="mayhenFtLeaveModalDesc">
            Bạn vừa bấm sang đường dẫn khác hoặc tải lại trang. Hệ thống đã bật chế độ tự động lưu nháp mỗi 5 giây để tránh thất lạc dữ liệu.
        </p>
        <div class="mayhen_family_tree_leave_meta" id="mayhenFtLeaveModalMeta">
            <span>⏱ Tự động lưu mỗi 5 giây</span>
            <strong id="mayhenFtLeaveLastSaved">Đang kiểm tra trạng thái lưu...</strong>
        </div>
        <div class="mayhen_family_tree_leave_actions">
            <button type="button" class="mayhen_family_tree_btn_primary" id="mayhenFtLeaveSaveStayBtn">
                💾 Lưu Ngay &amp; Ở Lại
            </button>
            <button type="button" class="mayhen_family_tree_btn_gold" id="mayhenFtLeaveStayBtn">
                ↩ Ở Lại Tiếp Tục
            </button>
            <button type="button" class="mayhen_family_tree_btn_outline mayhen_family_tree_leave_proceed_btn" id="mayhenFtLeaveProceedBtn">
                ↗ Lưu Nháp &amp; Rời Trang
            </button>
        </div>
    </div>
</div>

<div class="mayhen_family_tree_toast" id="mayhenFtToast"></div>

{{-- OVERLAY XEM TRƯỚC BẢN HOÀNG GIA (TRỰC QUAN TRƯỚC KHI IN & TẠO LINK THẬT) --}}
<div class="mayhen_family_tree_preview_overlay" id="mayhenFtPreviewModal" role="dialog" aria-modal="true" aria-labelledby="mayhenFtPreviewTitle">
    <header class="mayhen_family_tree_preview_bar">
        <div class="mayhen_family_tree_preview_head">
            <button type="button" class="mayhen_family_tree_preview_back_btn" id="mayhenFtPreviewClose">
                &larr; Quay Lại Sửa
            </button>
            <div class="mayhen_family_tree_preview_heading">
                <strong id="mayhenFtPreviewTitle">🏮 Xem Trước Bản Phả Đồ Hoàng Gia</strong>
                <small>Đúng 100% giao diện khách nhận link &amp; bản in khổ lớn A0–A4</small>
            </div>
        </div>

        <div class="mayhen_family_tree_preview_controls">
            <div class="mayhen_family_tree_preview_seg" role="group" aria-label="Chế độ xem trước">
                <button type="button" class="mayhen_family_tree_preview_seg_btn is-active" data-preview-mode="poster">🏮 Phả Đồ</button>
                <button type="button" class="mayhen_family_tree_preview_seg_btn" data-preview-mode="fan">🌀 Quạt Tròn</button>
            </div>

            <button type="button" class="mayhen_family_tree_preview_ctrl_btn is-active" id="mayhenFtPreviewToggleCardsBtn" title="Bật / tắt thẻ phân màu theo từng Đời">
                🎨 Phân Màu Đời
            </button>

            <div class="mayhen_family_tree_preview_zoom" role="group" aria-label="Thu phóng bản xem trước">
                <button type="button" id="mayhenFtPreviewZoomOut" title="Thu nhỏ">−</button>
                <span id="mayhenFtPreviewZoomPct">100%</span>
                <button type="button" id="mayhenFtPreviewZoomIn" title="Phóng to">+</button>
                <button type="button" id="mayhenFtPreviewZoomFit" title="Căn vừa khung">Vừa</button>
            </div>
        </div>

        <div class="mayhen_family_tree_preview_actions">
            <button type="button" class="mayhen_family_tree_preview_act_btn" id="mayhenFtPreviewDlPng">⬇ PNG 3x</button>
            <button type="button" class="mayhen_family_tree_preview_act_btn" id="mayhenFtPreviewDlSvg">📐 SVG A0</button>
            <button type="button" class="mayhen_family_tree_preview_act_btn" id="mayhenFtPreviewPrint">🖨 In / PDF</button>
            <button type="button" class="mayhen_family_tree_preview_act_btn is-cta" id="mayhenFtPreviewPublish">✦ Link Thật</button>
        </div>
    </header>

    <div class="mayhen_family_tree_preview_viewport" id="mayhenFtPreviewViewport">
        <div class="mayhen_family_tree_preview_canvas_wrap" id="mayhenFtPreviewStage">
            <div class="mayhen_family_tree_preview_loading">Đang kết xuất bản Phả Đồ Hoàng Gia...</div>
        </div>
    </div>

    <div class="mayhen_family_tree_preview_foot">
        <span>✦ Mẹo: Kéo để di chuyển • Bấm <strong>+/−</strong> để phóng to kiểm tra từng chữ • Bấm trực tiếp vào thẻ thành viên để xem nhanh hồ sơ</span>
    </div>
</div>

<script id="mayhenFamilyTreeBootstrap" type="application/json">@json($initialTreeData, JSON_UNESCAPED_UNICODE)</script>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/family-tree.js') }}"></script>
@endpush
