<header class="mayhen_client_header_wrapper">
    <div class="mayhen_client_layout_container mayhen_client_header_container">
        @php
            $headerBrandName = \App\Models\PlatformSetting::getBrandName();
            $headerBrandLogo = \App\Models\PlatformSetting::getValue(\App\Models\PlatformSetting::GROUP_BRAND_SEO, 'brand_logo', '/storage/images/client/business/mayhen-logo.png');
        @endphp
        <!-- Logo -->
        <a href="{{ route('home') }}" class="mayhen_client_header_brand" aria-label="{{ $headerBrandName }} - Thiệp Cưới Online">
            <img src="{{ resolve_webp_asset($headerBrandLogo) }}" 
                 alt="{{ $headerBrandName }} - Thiệp Cưới Online" 
                 class="mayhen_client_header_brand_logo" 
                 width="230" 
                 height="55" 
                 loading="eager"
                 decoding="async">
        </a>

        <!-- Desktop Navigation (6 mục cân đối: Mẫu Thiệp Cưới, Thiệp Sự Kiện, Tạo Thiệp AI, Cộng Đồng, Công Cụ, Bảng Giá) -->
        @php
            $isToolsMenuActive = request()->routeIs('iching.*', 'tuvi.*', 'numerology.*', 'personality.*', 'family_tree.*', 'tarot.*', 'calendar.*', 'bazi.*', 'marriage.*', 'wedding.*', 'palmistry.*', 'shop.*');
        @endphp
        <nav class="mayhen_client_header_nav" aria-label="Điều hướng chính">
            <a href="{{ route('templates.index') }}" class="mayhen_client_header_nav_link {{ request()->routeIs('templates.*') ? 'mayhen_client_header_nav_link_active' : '' }}">Mẫu Thiệp Cưới</a>
            <a href="{{ route('event_invitations.index') }}" class="mayhen_client_header_nav_link {{ request()->routeIs('event_invitations.*') ? 'mayhen_client_header_nav_link_active' : '' }}">
                <span>Thiệp Sự Kiện</span>
                <span class="mayhen_client_header_pro_tag">PRO</span>
            </a>
            <a href="{{ route('curated.create') }}" class="mayhen_client_header_nav_link {{ request()->routeIs('curated.*') ? 'mayhen_client_header_nav_link_active' : '' }}">Tạo Thiệp AI</a>
            <a href="{{ route('community.index') }}" class="mayhen_client_header_nav_link {{ request()->routeIs('community.*', 'reels.*') ? 'mayhen_client_header_nav_link_active' : '' }}">Cộng Đồng</a>

            <div class="mayhen_client_header_nav_dropdown" data-mayhen-component="tools-menu">
                <button type="button" class="mayhen_client_header_nav_link mayhen_client_header_nav_dropdown_trigger {{ $isToolsMenuActive ? 'mayhen_client_header_nav_link_active' : '' }}" data-mayhen-action="toggle-tools-menu" aria-expanded="false" aria-haspopup="true">
                    <span>Công Cụ</span>
                    <svg class="mayhen_client_header_nav_chevron" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M2.5 4.5L6 8L9.5 4.5" stroke="currentColor" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>

                <div class="mayhen_client_header_nav_dropdown_menu mayhen_client_header_mega_panel" role="menu" aria-label="Hệ sinh thái công cụ Mây Hẹn">
                    <div class="mayhen_client_header_mega_body">
                        {{-- Nhóm 1: Khám Phá Bản Mệnh & Tâm Linh (Gieo Quẻ & Tử Vi ở đầu nổi bật) --}}
                        <div class="mayhen_client_header_mega_col mayhen_client_header_mega_col_wide">
                            <div class="mayhen_client_header_mega_heading">Khám Phá Bản Mệnh &amp; Tâm Linh</div>
                            <div class="mayhen_client_header_mega_grid_2">
                                <a href="{{ route('iching.index') }}" class="mayhen_client_header_mega_card mayhen_client_header_mega_card_featured {{ request()->routeIs('iching.*') ? 'is-active' : '' }}" role="menuitem">
                                    <span class="mayhen_client_header_mega_icon" aria-hidden="true">
                                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><circle cx="12" cy="12" r="9"/><path d="M12 3a4.5 4.5 0 0 1 0 9 4.5 4.5 0 0 0 0 9"/><circle cx="12" cy="7.5" r="1" fill="currentColor"/><circle cx="12" cy="16.5" r="1" fill="currentColor"/></svg>
                                    </span>
                                    <span class="mayhen_client_header_mega_text">
                                        <span class="mayhen_client_header_mega_title_row">
                                            <span class="mayhen_client_header_nav_dropdown_title">Gieo Quẻ</span>
                                            <span class="mayhen_client_header_mega_badge">Nổi bật</span>
                                        </span>
                                        <span class="mayhen_client_header_nav_dropdown_sub">Xin quẻ Kinh Dịch 64 quẻ &amp; luận giải chi tiết</span>
                                    </span>
                                </a>

                                <a href="{{ route('tuvi.index') }}" class="mayhen_client_header_mega_card mayhen_client_header_mega_card_featured {{ request()->routeIs('tuvi.*') ? 'is-active' : '' }}" role="menuitem">
                                    <span class="mayhen_client_header_mega_icon" aria-hidden="true">
                                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><polygon points="12 2 14.8 9.2 22 12 14.8 14.8 12 22 9.2 14.8 2 12 9.2 9.2 12 2"/></svg>
                                    </span>
                                    <span class="mayhen_client_header_mega_text">
                                        <span class="mayhen_client_header_mega_title_row">
                                            <span class="mayhen_client_header_nav_dropdown_title">Tử Vi</span>
                                            <span class="mayhen_client_header_mega_badge">Nổi bật</span>
                                        </span>
                                        <span class="mayhen_client_header_nav_dropdown_sub">Lập lá số Tử Vi Đẩu Số 12 cung &amp; đại vận</span>
                                    </span>
                                </a>

                                <a href="{{ route('numerology.index') }}" class="mayhen_client_header_mega_card {{ request()->routeIs('numerology.*') ? 'is-active' : '' }}" role="menuitem">
                                    <span class="mayhen_client_header_mega_icon" aria-hidden="true">
                                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><polygon points="12 3 21 19 3 19"/><circle cx="12" cy="14" r="2.2"/></svg>
                                    </span>
                                    <span class="mayhen_client_header_mega_text">
                                        <span class="mayhen_client_header_nav_dropdown_title">Thần Số Học</span>
                                        <span class="mayhen_client_header_nav_dropdown_sub">Số chủ đạo, biểu đồ ngày sinh &amp; năm cá nhân</span>
                                    </span>
                                </a>

                                <a href="{{ route('tarot.index') }}" class="mayhen_client_header_mega_card {{ request()->routeIs('tarot.*') ? 'is-active' : '' }}" role="menuitem">
                                    <span class="mayhen_client_header_mega_icon" aria-hidden="true">
                                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="5" y="2.5" width="14" height="19" rx="2"/><path d="M12 8l1.8 4-1.8 4-1.8-4L12 8Z"/></svg>
                                    </span>
                                    <span class="mayhen_client_header_mega_text">
                                        <span class="mayhen_client_header_nav_dropdown_title">Xem Tarot</span>
                                        <span class="mayhen_client_header_nav_dropdown_sub">Trải bài 78 lá Rider–Waite–Smith 3D</span>
                                    </span>
                                </a>

                                <a href="{{ route('palmistry.index') }}" class="mayhen_client_header_mega_card {{ request()->routeIs('palmistry.*') ? 'is-active' : '' }}" role="menuitem">
                                    <span class="mayhen_client_header_mega_icon" aria-hidden="true">
                                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M18 11V6a2 2 0 0 0-4 0v4"/><path d="M14 10V4a2 2 0 0 0-4 0v6"/><path d="M10 10.5V6a2 2 0 0 0-4 0v8"/><path d="M18 8a2 2 0 1 1 4 0v6a8 8 0 0 1-8 8h-2c-2.8 0-4.5-.86-5.99-2.34l-3.6-3.6a2 2 0 0 1 2.83-2.82L7 15"/></svg>
                                    </span>
                                    <span class="mayhen_client_header_mega_text">
                                        <span class="mayhen_client_header_nav_dropdown_title">Xem Chỉ Tay AI</span>
                                        <span class="mayhen_client_header_nav_dropdown_sub">Dấu Ấn Bàn Tay 2D, 3D &amp; báo cáo có căn cứ</span>
                                    </span>
                                </a>

                                <a href="{{ route('bazi.index') }}" class="mayhen_client_header_mega_card {{ request()->routeIs('bazi.*') ? 'is-active' : '' }}" role="menuitem">
                                    <span class="mayhen_client_header_mega_icon" aria-hidden="true">
                                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="4" width="3.5" height="16" rx="0.8"/><rect x="8.2" y="4" width="3.5" height="16" rx="0.8"/><rect x="13.4" y="4" width="3.5" height="16" rx="0.8"/><rect x="18.5" y="4" width="2.5" height="16" rx="0.8"/></svg>
                                    </span>
                                    <span class="mayhen_client_header_mega_text">
                                        <span class="mayhen_client_header_nav_dropdown_title">Tra Cứu Bát Tự</span>
                                        <span class="mayhen_client_header_nav_dropdown_sub">Lập lá số Tứ Trụ &amp; Dụng Thần chuẩn Tử Bình</span>
                                    </span>
                                </a>

                                <a href="{{ route('personality.index') }}" class="mayhen_client_header_mega_card {{ request()->routeIs('personality.*') ? 'is-active' : '' }}" role="menuitem">
                                    <span class="mayhen_client_header_mega_icon" aria-hidden="true">
                                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><polygon points="12 2.5 20.5 7.5 20.5 16.5 12 21.5 3.5 16.5 3.5 7.5 12 2.5"/><circle cx="12" cy="12" r="3"/></svg>
                                    </span>
                                    <span class="mayhen_client_header_mega_text">
                                        <span class="mayhen_client_header_nav_dropdown_title">Trắc Nghiệm Tính Cách</span>
                                        <span class="mayhen_client_header_nav_dropdown_sub">Khám phá 16 nhóm tính cách, Big Five &amp; AI</span>
                                    </span>
                                </a>

                                <a href="{{ route('calendar.index') }}" class="mayhen_client_header_mega_card {{ request()->routeIs('calendar.*') ? 'is-active' : '' }}" role="menuitem">
                                    <span class="mayhen_client_header_mega_icon" aria-hidden="true">
                                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M8 2v4M16 2v4M3 10h18"/><circle cx="12" cy="15" r="2"/></svg>
                                    </span>
                                    <span class="mayhen_client_header_mega_text">
                                        <span class="mayhen_client_header_nav_dropdown_title">Xem Lịch Âm</span>
                                        <span class="mayhen_client_header_nav_dropdown_sub">Vạn Niên Lịch UTC+7 &amp; ngày Hoàng Đạo</span>
                                    </span>
                                </a>
                            </div>
                        </div>

                        {{-- Nhóm 2: Chuẩn Bị Cưới & Gia Đình --}}
                        <div class="mayhen_client_header_mega_col mayhen_client_header_mega_col_side">
                            <div class="mayhen_client_header_mega_heading">Chuẩn Bị Cưới &amp; Gia Đình</div>
                            <div class="mayhen_client_header_mega_stack">
                                <a href="{{ route('wedding.dates.index') }}" class="mayhen_client_header_mega_card {{ request()->routeIs('wedding.dates.*') ? 'is-active' : '' }}" role="menuitem">
                                    <span class="mayhen_client_header_mega_icon" aria-hidden="true">
                                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                                    </span>
                                    <span class="mayhen_client_header_mega_text">
                                        <span class="mayhen_client_header_nav_dropdown_title">Xem Ngày Cưới</span>
                                        <span class="mayhen_client_header_nav_dropdown_sub">Ngày lành, giờ đón dâu &amp; so sánh 3+ ngày</span>
                                    </span>
                                </a>

                                <a href="{{ route('wedding.planner.index') }}" class="mayhen_client_header_mega_card {{ request()->routeIs('wedding.planner.*', 'wedding.workspace.*', 'wedding.ceremonies') ? 'is-active' : '' }}" role="menuitem">
                                    <span class="mayhen_client_header_mega_icon" aria-hidden="true">
                                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                                    </span>
                                    <span class="mayhen_client_header_mega_text">
                                        <span class="mayhen_client_header_nav_dropdown_title">Tổ Chức Đám Cưới</span>
                                        <span class="mayhen_client_header_nav_dropdown_sub">Checklist, Ngân sách VND &amp; Sơ đồ bàn 2D</span>
                                    </span>
                                </a>

                                <a href="{{ route('marriage.compatibility.index') }}" class="mayhen_client_header_mega_card {{ request()->routeIs('marriage.compatibility.*', 'marriage.book.*') ? 'is-active' : '' }}" role="menuitem">
                                    <span class="mayhen_client_header_mega_icon" aria-hidden="true">
                                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><circle cx="9" cy="12" r="5"/><circle cx="15" cy="12" r="5"/></svg>
                                    </span>
                                    <span class="mayhen_client_header_mega_text">
                                        <span class="mayhen_client_header_nav_dropdown_title">Xem Tuổi Vợ Chồng</span>
                                        <span class="mayhen_client_header_nav_dropdown_sub">Hai Vòng Kết Duyên, Nạp Âm &amp; Bát Trạch</span>
                                    </span>
                                </a>

                                <a href="{{ route('marriage.caoly.index') }}" class="mayhen_client_header_mega_card {{ request()->routeIs('marriage.caoly.*') ? 'is-active' : '' }}" role="menuitem">
                                    <span class="mayhen_client_header_mega_icon" aria-hidden="true">
                                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><circle cx="12" cy="12" r="9"/><polygon points="12 7 14 12 12 17 10 12 12 7"/></svg>
                                    </span>
                                    <span class="mayhen_client_header_mega_text">
                                        <span class="mayhen_client_header_nav_dropdown_title">Cao Ly Đầu Hình</span>
                                        <span class="mayhen_client_header_nav_dropdown_sub">Vòng Can Chi 120 tổ hợp &amp; Lục Cảnh</span>
                                    </span>
                                </a>

                                <a href="{{ route('family_tree.index') }}" class="mayhen_client_header_mega_card {{ request()->routeIs('family_tree.*') ? 'is-active' : '' }}" role="menuitem">
                                    <span class="mayhen_client_header_mega_icon" aria-hidden="true">
                                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 3v6M12 9H6v6M12 9h6v6M6 15v6M18 15v6"/></svg>
                                    </span>
                                    <span class="mayhen_client_header_mega_text">
                                        <span class="mayhen_client_header_nav_dropdown_title">Dựng Gia Phả</span>
                                        <span class="mayhen_client_header_nav_dropdown_sub">Cây gia phả dòng họ trực quan miễn phí</span>
                                    </span>
                                </a>

                                <a href="{{ route('love_counter.index') }}" class="mayhen_client_header_mega_card {{ request()->routeIs('love_counter.*') ? 'is-active' : '' }}" role="menuitem">
                                    <span class="mayhen_client_header_mega_icon" aria-hidden="true">
                                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78Z"/></svg>
                                    </span>
                                    <span class="mayhen_client_header_mega_text">
                                        <span class="mayhen_client_header_mega_title_row">
                                            <span class="mayhen_client_header_nav_dropdown_title">Đếm Ngày Yêu</span>
                                            <span class="mayhen_client_header_mega_badge">Mới</span>
                                        </span>
                                        <span class="mayhen_client_header_nav_dropdown_sub">Đếm ngày yêu, nhật ký ảnh &amp; kết nối 2 email</span>
                                    </span>
                                </a>

                                <a href="{{ route('shop.index') }}" class="mayhen_client_header_mega_card mayhen_client_header_mega_card_featured {{ request()->routeIs('shop.*') ? 'is-active' : '' }}" role="menuitem">
                                    <span class="mayhen_client_header_mega_icon" aria-hidden="true">
                                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                                    </span>
                                    <span class="mayhen_client_header_mega_text">
                                        <span class="mayhen_client_header_mega_title_row">
                                            <span class="mayhen_client_header_nav_dropdown_title">Shop Phụ Kiện Cưới</span>
                                            <span class="mayhen_client_header_mega_badge">Ưu đãi</span>
                                        </span>
                                        <span class="mayhen_client_header_nav_dropdown_sub">Sính lễ, hộp nhẫn, phòng cưới &amp; quà cảm ơn</span>
                                    </span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="mayhen_client_header_mega_foot">
                        <a href="{{ route('tools.hub') }}" class="mayhen_client_header_mega_foot_link">Xem toàn bộ 13 công cụ miễn phí &rarr;</a>
                        <div class="mayhen_client_header_mega_foot_links">
                            <a href="{{ route('reels.index') }}" class="mayhen_client_header_mega_foot_link">Reels Khoảnh Khắc Cưới &rarr;</a>
                            <a href="{{ route('community.index') }}" class="mayhen_client_header_mega_foot_link">Cộng Đồng Đối Tác &rarr;</a>
                        </div>
                    </div>
                </div>
            </div>

            <a href="{{ route('pricing') }}" class="mayhen_client_header_nav_link {{ request()->routeIs('pricing') ? 'mayhen_client_header_nav_link_active' : '' }}">Bảng Giá</a>
        </nav>

        <!-- Header Actions -->
        <div class="mayhen_client_header_actions">
            @auth
                @php
                    $headerUser = auth()->user();
                    $headerUserName = $headerUser->name ?? 'Tài khoản';
                    $headerUserAvatar = $headerUser->avatar_url ?? null;
                    $headerNameParts = preg_split('/\s+/', trim($headerUserName));
                    $headerLastName = end($headerNameParts) ?: $headerUserName;
                    $headerUserInitial = mb_strtoupper(mb_substr($headerLastName, 0, 1, 'UTF-8'), 'UTF-8');
                    $headerShortName = Str::limit($headerLastName, 9, '');
                @endphp
                <div class="mayhen_client_header_user_menu" data-mayhen-component="user-menu">
                    <button type="button" class="mayhen_client_header_user_trigger" data-mayhen-action="toggle-user-menu" aria-expanded="false" aria-haspopup="true" aria-label="Menu tài khoản">
                        <span class="mayhen_client_header_user_avatar" aria-hidden="true">
                            @if ($headerUserAvatar)
                                <img src="{{ $headerUserAvatar }}" alt="{{ $headerUserName }}" width="24" height="24" referrerpolicy="no-referrer">
                            @else
                                {{ $headerUserInitial }}
                            @endif
                        </span>
                        <span class="mayhen_client_header_user_name">{{ $headerShortName }}</span>
                        <svg class="mayhen_client_header_user_chevron" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <path d="M2.5 4.5L6 8L9.5 4.5" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>

                    <div class="mayhen_client_header_user_dropdown" data-mayhen-component="user-dropdown" role="menu">
                        {{-- 1. Header tài khoản gọn gàng (ghim cố định) --}}
                        <div class="mayhen_client_header_user_head">
                            <span class="mayhen_client_header_user_head_ava" aria-hidden="true">
                                @if ($headerUserAvatar)
                                    <img src="{{ $headerUserAvatar }}" alt="{{ $headerUserName }}" width="36" height="36" referrerpolicy="no-referrer">
                                @else
                                    {{ $headerUserInitial }}
                                @endif
                            </span>
                            <div class="mayhen_client_header_user_info">
                                <span class="mayhen_client_header_user_fullname">{{ $headerUserName }}</span>
                                <span class="mayhen_client_header_user_meta">{{ $headerUser->email ?? $headerUser->phone }}</span>
                            </div>
                            @if ($headerUser->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="mayhen_client_header_user_admin_pill" role="menuitem">Quản trị</a>
                            @elseif ($headerUser->canAccessStaffPortal())
                                <a href="{{ route('staff.dashboard') }}" class="mayhen_client_header_user_admin_pill" role="menuitem">Nhân viên</a>
                            @endif
                        </div>

                        {{-- 2. Thân cuộn an toàn trên màn hình ngắn --}}
                        <div class="mayhen_client_header_user_scroll">
                            {{-- Nhóm chính: Lưới 2×2 gọn mắt --}}
                            <div class="mayhen_client_header_user_grid_2">
                                <a href="{{ route('account.dashboard') }}" class="mayhen_client_header_user_tile" role="menuitem">
                                    <svg class="mayhen_client_header_user_item_icon" viewBox="0 0 16 16" fill="none"><rect x="2" y="2" width="5" height="5" rx="1" stroke="currentColor" stroke-width="1.3"/><rect x="9" y="2" width="5" height="5" rx="1" stroke="currentColor" stroke-width="1.3"/><rect x="2" y="9" width="5" height="5" rx="1" stroke="currentColor" stroke-width="1.3"/><rect x="9" y="9" width="5" height="5" rx="1" stroke="currentColor" stroke-width="1.3"/></svg>
                                    <span>Bảng Điều Khiển</span>
                                </a>
                                <a href="{{ route('account.invitations') }}" class="mayhen_client_header_user_tile" role="menuitem">
                                    <svg class="mayhen_client_header_user_item_icon" viewBox="0 0 16 16" fill="none"><path d="M2.5 3.5h11c.55 0 1 .45 1 1v8c0 .55-.45 1-1 1h-11c-.55 0-1-.45-1-1v-8c0-.55.45-1 1-1z" stroke="currentColor" stroke-width="1.3"/><path d="M14.5 4.5l-6.5 4.5-6.5-4.5" stroke="currentColor" stroke-width="1.3"/></svg>
                                    <span>Thiệp Của Tôi</span>
                                </a>
                                <a href="{{ route('wedding.workspace.index') }}" class="mayhen_client_header_user_tile" role="menuitem">
                                    <svg class="mayhen_client_header_user_item_icon" viewBox="0 0 16 16" fill="none"><path d="M3 4.5h10M3 8h10M3 11.5h6" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/></svg>
                                    <span>Hồ Sơ Đám Cưới</span>
                                </a>
                                <a href="{{ route('invitation.create') }}" class="mayhen_client_header_user_tile mayhen_client_header_user_tile_accent" role="menuitem">
                                    <svg class="mayhen_client_header_user_item_icon" viewBox="0 0 16 16" fill="none"><path d="M8 3V13M3 8H13" stroke="currentColor" stroke-width="1.45" stroke-linecap="round"/></svg>
                                    <span>Tạo Thiệp Mới</span>
                                </a>
                                @php
                                    $userPartnerShop = auth()->check()
                                        ? \App\Models\PartnerShop::query()->where('user_id', auth()->id())->whereNull('deleted_at')->first()
                                        : null;
                                    $userPartnerShopStatus = $userPartnerShop
                                        ? app(\App\Services\PartnerShop\PartnerShopEntitlementService::class)->describeStatus($userPartnerShop)
                                        : null;
                                @endphp
                                <a href="{{ $userPartnerShop ? route('partner_center.dashboard') : route('partner_center.register') }}" class="mayhen_client_header_user_tile" role="menuitem" style="grid-column: 1 / -1;">
                                    <svg class="mayhen_client_header_user_item_icon" viewBox="0 0 16 16" fill="none"><path d="M2.5 6.5L3.5 3h9l1 3.5M3 6.5V13h10V6.5M6 13V9.5h4V13" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    <span>
                                        @if($userPartnerShop)
                                            Quản lý gian hàng ({{ $userPartnerShopStatus['label'] }})
                                        @else
                                            Đăng ký bán hàng (299.000đ/tháng)
                                        @endif
                                    </span>
                                </a>
                            </div>

                            {{-- Nhóm 2: Hồ Sơ & Sổ Lưu Công Cụ (Lưới 2 cột cô đọng) --}}
                            <div class="mayhen_client_header_user_section_lbl">Sổ Lưu &amp; Hồ Sơ Công Cụ</div>
                            <div class="mayhen_client_header_user_mini_grid">
                                <a href="{{ route('iching.history') }}" class="mayhen_client_header_user_mini_link" role="menuitem">
                                    <svg class="mayhen_client_header_user_item_icon" viewBox="0 0 16 16" fill="none"><circle cx="8" cy="8" r="5.5" stroke="currentColor" stroke-width="1.25"/><path d="M8 2.5a2.75 2.75 0 0 1 0 5.5 2.75 2.75 0 0 0 0 5.5" stroke="currentColor" stroke-width="1.25"/></svg>
                                    <span>Sổ Quẻ Kinh Dịch</span>
                                </a>
                                <a href="{{ route('tuvi.profiles') }}" class="mayhen_client_header_user_mini_link" role="menuitem">
                                    <svg class="mayhen_client_header_user_item_icon" viewBox="0 0 16 16" fill="none"><polygon points="8,1.5 9.8,6.2 14.5,8 9.8,9.8 8,14.5 6.2,9.8 1.5,8 6.2,6.2" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round"/></svg>
                                    <span>Hồ Sơ Tử Vi</span>
                                </a>
                                <a href="{{ route('numerology.profiles') }}" class="mayhen_client_header_user_mini_link" role="menuitem">
                                    <svg class="mayhen_client_header_user_item_icon" viewBox="0 0 16 16" fill="none"><polygon points="8,2 14,13 2,13" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round"/><circle cx="8" cy="9.2" r="1.4" stroke="currentColor" stroke-width="1.2"/></svg>
                                    <span>Thần Số Học</span>
                                </a>
                                <a href="{{ route('tarot.journal.index') }}" class="mayhen_client_header_user_mini_link" role="menuitem">
                                    <svg class="mayhen_client_header_user_item_icon" viewBox="0 0 16 16" fill="none"><rect x="3.5" y="1.8" width="9" height="12.4" rx="1.2" stroke="currentColor" stroke-width="1.2"/><path d="M8 5.2L9.1 8L8 10.8L6.9 8L8 5.2Z" stroke="currentColor" stroke-width="1.1" stroke-linejoin="round"/></svg>
                                    <span>Sổ Bài Tarot</span>
                                </a>
                                <a href="{{ route('family_tree.my_trees') }}" class="mayhen_client_header_user_mini_link" role="menuitem">
                                    <svg class="mayhen_client_header_user_item_icon" viewBox="0 0 16 16" fill="none"><path d="M8 2v4M8 6H4v4M8 6h4v4M4 10v4M12 10v4" stroke="currentColor" stroke-width="1.25" stroke-linecap="round"/></svg>
                                    <span>Gia Phả Của Tôi</span>
                                </a>
                                <a href="{{ route('calendar.my_events') }}" class="mayhen_client_header_user_mini_link" role="menuitem">
                                    <svg class="mayhen_client_header_user_item_icon" viewBox="0 0 16 16" fill="none"><rect x="2" y="3" width="12" height="11" rx="1.5" stroke="currentColor" stroke-width="1.2"/><path d="M5 1.8V4.2M11 1.8V4.2M2 6.5H14" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"/></svg>
                                    <span>Lịch Gia Đình</span>
                                </a>
                                <a href="{{ route('bazi.profiles') }}" class="mayhen_client_header_user_mini_link" role="menuitem">
                                    <svg class="mayhen_client_header_user_item_icon" viewBox="0 0 16 16" fill="none"><rect x="2" y="2.5" width="2.4" height="11" rx="0.6" stroke="currentColor" stroke-width="1.15"/><rect x="5.4" y="2.5" width="2.4" height="11" rx="0.6" stroke="currentColor" stroke-width="1.15"/><rect x="8.8" y="2.5" width="2.4" height="11" rx="0.6" stroke="currentColor" stroke-width="1.15"/><rect x="12.2" y="2.5" width="2.4" height="11" rx="0.6" stroke="currentColor" stroke-width="1.15"/></svg>
                                    <span>Hồ Sơ Bát Tự</span>
                                </a>
                                <a href="{{ route('personality.history') }}" class="mayhen_client_header_user_mini_link" role="menuitem">
                                    <svg class="mayhen_client_header_user_item_icon" viewBox="0 0 16 16" fill="none"><polygon points="8,1.8 13.4,5 13.4,11 8,14.2 2.6,11 2.6,5" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round"/><circle cx="8" cy="8" r="2" stroke="currentColor" stroke-width="1.15"/></svg>
                                    <span>Tính Cách 16 Nhóm</span>
                                </a>
                            </div>

                            {{-- Nhóm 3: Tiện ích tài khoản trên 1 hàng gọn --}}
                            <div class="mayhen_client_header_user_util_row">
                                <a href="{{ route('account.orders') }}" class="mayhen_client_header_user_util_chip" role="menuitem">Đơn Hàng</a>
                                <a href="{{ route('account.profile') }}" class="mayhen_client_header_user_util_chip" role="menuitem">Hồ Sơ &amp; MK</a>
                                <a href="{{ route('docs.index') }}" class="mayhen_client_header_user_util_chip" role="menuitem">Hướng Dẫn</a>
                            </div>
                        </div>

                        {{-- 3. Chân ghim Đăng Xuất (luôn hiển thị, không bao giờ bị che khuất) --}}
                        <div class="mayhen_client_header_user_foot">
                            <form action="{{ route('logout') }}" method="POST" class="mayhen_client_header_user_logout_form">
                                @csrf
                                <button type="submit" class="mayhen_client_header_user_item mayhen_client_header_user_logout_btn" role="menuitem">
                                    <svg class="mayhen_client_header_user_item_icon" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M6 14H3.33333C2.97971 14 2.64057 13.8595 2.39052 13.6095C2.14048 13.3594 2 13.0203 2 12.6667V3.33333C2 2.97971 2.14048 2.64057 2.39052 2.39052C2.64057 2.14048 2.97971 2 3.33333 2H6" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>
                                        <path d="M10.6667 11.3333L14 8L10.6667 4.66667" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                                        <path d="M14 8H6" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>
                                    </svg>
                                    <span>Đăng Xuất</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @else
                <a href="{{ request()->is('dang-nhap*', 'dang-ky*') ? route('login') : route('login', ['redirect' => request()->fullUrl()]) }}" class="mayhen_client_header_login_btn">
                    Đăng Nhập
                </a>
            @endauth
            <a href="{{ route('templates.index') }}" class="mayhen_client_button_base mayhen_client_button_primary mayhen_client_button_sm mayhen_client_header_cta">
                Tạo Thiệp Ngay
            </a>
            
            <!-- Mobile Menu Toggle Button -->
            <button type="button" class="mayhen_client_header_toggle" data-mayhen-action="toggle-mobile-menu" aria-label="Mở menu di động" aria-expanded="false">
                <span class="mayhen_client_header_toggle_bar"></span>
                <span class="mayhen_client_header_toggle_bar"></span>
                <span class="mayhen_client_header_toggle_bar"></span>
            </button>
        </div>
    </div>

    <!-- Mobile Drawer Menu (Quiet Luxury tinh gọn: màu sắc tiết chế đồng bộ, đa dạng bố cục, đầy đủ Công cụ & Hướng dẫn) -->
    <div class="mayhen_client_header_drawer" data-mayhen-component="mobile-drawer" role="navigation" aria-label="Menu di động">
        @php
            $drawerHotline = \App\Models\PlatformSetting::getValue(\App\Models\PlatformSetting::GROUP_BRAND_SEO, 'hotline', '0988 888 888');
            $drawerHotlineClean = preg_replace('/[^0-9]/', '', $drawerHotline);
            $drawerZalo = \App\Models\PlatformSetting::getValue(\App\Models\PlatformSetting::GROUP_BRAND_SEO, 'contact_zalo', 'https://zalo.me');
        @endphp

        {{-- 1. Tài Khoản / Chào Mừng --}}
        @auth
            <div class="mayhen_client_drawer_auth_card">
                <a href="{{ route('account.profile') }}" class="mayhen_client_drawer_auth_user" title="Xem hồ sơ tài khoản">
                    <span class="mayhen_client_drawer_avatar" aria-hidden="true">
                        @if ($headerUserAvatar)
                            <img src="{{ $headerUserAvatar }}" alt="{{ $headerUserName }}" width="34" height="34" referrerpolicy="no-referrer">
                        @else
                            {{ $headerUserInitial }}
                        @endif
                    </span>
                    <div class="mayhen_client_drawer_user_details">
                        <div class="mayhen_client_drawer_user_name_row">
                            <span class="mayhen_client_drawer_user_fullname">{{ $headerUserName }}</span>
                            <span class="mayhen_client_drawer_user_badge">{{ auth()->user()->isAdmin() ? 'Admin' : 'Thành viên' }}</span>
                        </div>
                        <span class="mayhen_client_drawer_user_sub">{{ auth()->user()->email ?? auth()->user()->phone }}</span>
                    </div>
                </a>
                <form action="{{ route('logout') }}" method="POST" class="mayhen_client_header_user_logout_form">
                    @csrf
                    <button type="submit" class="mayhen_client_drawer_logout_btn" title="Đăng xuất" aria-label="Đăng xuất">
                        <svg viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" width="14" height="14">
                            <path d="M6 14H3.33333C2.97971 14 2.64057 13.8595 2.39052 13.6095C2.14048 13.3594 2 13.0203 2 12.6667V3.33333C2 2.97971 2.14048 2.64057 2.39052 2.39052C2.64057 2.14048 2.97971 2 3.33333 2H6" stroke="currentColor" stroke-width="1.35" stroke-linecap="round"/>
                            <path d="M10.6667 11.3333L14 8L10.6667 4.66667" stroke="currentColor" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M14 8H6" stroke="currentColor" stroke-width="1.35" stroke-linecap="round"/>
                        </svg>
                    </button>
                </form>
            </div>
        @else
            <div class="mayhen_client_drawer_guest_card">
                <div class="mayhen_client_drawer_guest_head">
                    <span class="mayhen_client_drawer_guest_title">Chào mừng đến với {{ $headerBrandName }}</span>
                    <span class="mayhen_client_drawer_guest_sub">Lưu thiệp &amp; quản lý khách mời trọn đời</span>
                </div>
                <div class="mayhen_client_drawer_guest_buttons">
                    <a href="{{ request()->is('dang-nhap*', 'dang-ky*') ? route('login') : route('login', ['redirect' => request()->fullUrl()]) }}" class="mayhen_client_drawer_guest_btn mayhen_client_drawer_guest_btn_login">Đăng Nhập</a>
                    <a href="{{ request()->is('dang-nhap*', 'dang-ky*') ? route('register') : route('register', ['redirect' => request()->fullUrl()]) }}" class="mayhen_client_drawer_guest_btn mayhen_client_drawer_guest_btn_register">Đăng Ký 0đ</a>
                </div>
            </div>
        @endauth

        {{-- 2. Điểm Nhấn Hành Động Chính (Banner Vàng Champagne Trầm + 2 Lối Vào Nhanh) --}}
        <div class="mayhen_client_drawer_cta_block">
            <a href="{{ route('templates.index') }}" class="mayhen_client_drawer_cta_hero">
                <div class="mayhen_client_drawer_cta_left">
                    <span class="mayhen_client_drawer_cta_icon">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 20h9"/>
                            <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                        </svg>
                    </span>
                    <div class="mayhen_client_drawer_cta_text">
                        <span class="mayhen_client_drawer_cta_title">Tạo Thiệp Cưới Miễn Phí</span>
                        <span class="mayhen_client_drawer_cta_sub">Không cần thẻ &bull; Xuất bản trong 5 phút</span>
                    </div>
                </div>
                <svg class="mayhen_client_drawer_cta_arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>
                </svg>
            </a>
            <div class="mayhen_client_drawer_cta_sublinks">
                <a href="{{ route('curated.create') }}" class="mayhen_client_drawer_cta_sublink">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3L12 3Z"/></svg>
                    <span>Tạo Thiệp AI</span>
                </a>
                <a href="{{ route('pricing.advisor') }}" class="mayhen_client_drawer_cta_sublink">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><circle cx="12" cy="12" r="9"/><path d="M12 8v4l2.5 2.5"/></svg>
                    <span>Tư Vấn Chọn Gói</span>
                </a>
            </div>
        </div>

        {{-- 3. Bộ Sưu Tập Thiệp & Dịch Vụ (Bố cục kết hợp: 1 thẻ nổi bật + dải phong cách cuộn ngang + 3 ô dọc) --}}
        <div class="mayhen_client_drawer_section">
            <span class="mayhen_client_drawer_section_title">Thiệp &amp; Dịch Vụ</span>
            <a href="{{ route('templates.index') }}" class="mayhen_client_drawer_feature_row {{ request()->routeIs('templates.*') ? 'is-active' : '' }}">
                <span class="mayhen_client_drawer_icon_box">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                </span>
                <div class="mayhen_client_drawer_row_text">
                    <span class="mayhen_client_drawer_row_title">Kho Mẫu Thiệp Cưới</span>
                    <span class="mayhen_client_drawer_row_sub">Hơn 50+ mẫu thiết kế độc bản</span>
                </div>
                <span class="mayhen_client_drawer_tag">50+ Mẫu</span>
                <svg class="mayhen_client_drawer_card_chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m9 18 6-6-6-6"/></svg>
            </a>

            <div class="mayhen_client_drawer_pills_scroll" aria-label="Phong cách thiệp nổi bật">
                <a href="{{ route('templates.index', ['category' => 'hoang-gia-tem-sap']) }}" class="mayhen_client_drawer_pill">Hoàng Gia Tem Sáp</a>
                <a href="{{ route('templates.index', ['category' => 'han-quoc-toi-gian']) }}" class="mayhen_client_drawer_pill">Hàn Quốc Tối Giản</a>
                <a href="{{ route('templates.index', ['category' => 'hien-dai-tre-trung']) }}" class="mayhen_client_drawer_pill">Hiện Đại Trẻ Trung</a>
                <a href="{{ route('templates.index', ['category' => 'truyen-thong-a-dong']) }}" class="mayhen_client_drawer_pill">Truyền Thống Á Đông</a>
            </div>

            <div class="mayhen_client_drawer_grid_3">
                <a href="{{ route('event_invitations.index') }}" class="mayhen_client_drawer_mini_tile {{ request()->routeIs('event_invitations.*') ? 'is-active' : '' }}">
                    <span class="mayhen_client_drawer_mini_icon">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13"/><path d="M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7"/><path d="M7.5 8a2.5 2.5 0 0 1 0-5A4.8 8 0 0 1 12 8a4.8 8 0 0 1 4.5-5 2.5 2.5 0 0 1 0 5"/></svg>
                    </span>
                    <span class="mayhen_client_drawer_mini_label">Thiệp Sự Kiện</span>
                </a>
                <a href="{{ route('services') }}" class="mayhen_client_drawer_mini_tile {{ request()->routeIs('services') ? 'is-active' : '' }}">
                    <span class="mayhen_client_drawer_mini_icon">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                    </span>
                    <span class="mayhen_client_drawer_mini_label">Dịch Vụ</span>
                </a>
                <a href="{{ route('pricing') }}" class="mayhen_client_drawer_mini_tile {{ request()->routeIs('pricing') ? 'is-active' : '' }}">
                    <span class="mayhen_client_drawer_mini_icon">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 3h12l4 6-10 12L2 9z"/><path d="M2 9h20"/></svg>
                    </span>
                    <span class="mayhen_client_drawer_mini_label">Bảng Giá</span>
                </a>
            </div>

            <div class="mayhen_client_drawer_cards_2">
                <a href="{{ route('community.index') }}" class="mayhen_client_drawer_icon_card {{ request()->routeIs('community.*') ? 'is-active' : '' }}">
                    <span class="mayhen_client_drawer_icon_box">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    </span>
                    <div class="mayhen_client_drawer_row_text">
                        <span class="mayhen_client_drawer_row_title">Cộng Đồng</span>
                        <span class="mayhen_client_drawer_row_sub">Bê tráp, rạp cưới</span>
                    </div>
                </a>
                <a href="{{ route('reels.index') }}" class="mayhen_client_drawer_icon_card {{ request()->routeIs('reels.*') ? 'is-active' : '' }}">
                    <span class="mayhen_client_drawer_icon_box">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="2" width="20" height="20" rx="4"/><polygon points="10 8 16 12 10 16 10 8"/></svg>
                    </span>
                    <div class="mayhen_client_drawer_row_text">
                        <span class="mayhen_client_drawer_row_title">Reels Cưới</span>
                        <span class="mayhen_client_drawer_row_sub">Ảnh &amp; video &lt; 1p</span>
                    </div>
                </a>
            </div>
        </div>

        {{-- 4. Hệ Sinh Thái Công Cụ (Tab lọc gọn gàng — Gieo Quẻ & Tử Vi ngay đầu, lưới 2 cột sắc nét trên Mobile) --}}
        <div class="mayhen_client_drawer_section" data-mayhen-component="mobile-tools-panel">
            <div class="mayhen_client_drawer_tools_head">
                <span class="mayhen_client_drawer_section_title">Công Cụ Mây Hẹn</span>
                <div class="mayhen_client_drawer_tools_tabs" role="tablist" aria-label="Lọc nhóm công cụ">
                    <button type="button" class="mayhen_client_drawer_tools_tab is-active" data-mayhen-tool-tab="all" role="tab" aria-selected="true">Tất cả</button>
                    <button type="button" class="mayhen_client_drawer_tools_tab" data-mayhen-tool-tab="spiritual" role="tab" aria-selected="false">Bản mệnh</button>
                    <button type="button" class="mayhen_client_drawer_tools_tab" data-mayhen-tool-tab="wedding" role="tab" aria-selected="false">Cưới hỏi</button>
                </div>
            </div>

            <div class="mayhen_client_drawer_tools_panel">
                <div class="mayhen_client_drawer_tools_grid">
                    {{-- 1 & 2: Gieo Quẻ & Tử Vi ở ngay đầu nổi bật --}}
                    <a href="{{ route('iching.index') }}" class="mayhen_client_drawer_tool_card mayhen_client_drawer_tool_card_featured {{ request()->routeIs('iching.*') ? 'is-active' : '' }}" data-tool-group="spiritual">
                        <span class="mayhen_client_drawer_icon_box">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 3a4.5 4.5 0 0 1 0 9 4.5 4.5 0 0 0 0 9"/></svg>
                        </span>
                        <div class="mayhen_client_drawer_row_text">
                            <span class="mayhen_client_drawer_row_title">Gieo Quẻ</span>
                            <span class="mayhen_client_drawer_row_sub">64 quẻ Kinh Dịch</span>
                        </div>
                    </a>

                    <a href="{{ route('tuvi.index') }}" class="mayhen_client_drawer_tool_card mayhen_client_drawer_tool_card_featured {{ request()->routeIs('tuvi.*') ? 'is-active' : '' }}" data-tool-group="spiritual">
                        <span class="mayhen_client_drawer_icon_box">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><polygon points="12 2 14.8 9.2 22 12 14.8 14.8 12 22 9.2 14.8 2 12 9.2 9.2 12 2"/></svg>
                        </span>
                        <div class="mayhen_client_drawer_row_text">
                            <span class="mayhen_client_drawer_row_title">Tử Vi</span>
                            <span class="mayhen_client_drawer_row_sub">Lá số 12 cung</span>
                        </div>
                    </a>

                    <a href="{{ route('numerology.index') }}" class="mayhen_client_drawer_tool_card {{ request()->routeIs('numerology.*') ? 'is-active' : '' }}" data-tool-group="spiritual">
                        <span class="mayhen_client_drawer_icon_box">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><polygon points="12 3 21 19 3 19"/><circle cx="12" cy="14" r="2.2"/></svg>
                        </span>
                        <div class="mayhen_client_drawer_row_text">
                            <span class="mayhen_client_drawer_row_title">Thần Số Học</span>
                            <span class="mayhen_client_drawer_row_sub">Số chủ đạo &amp; năm</span>
                        </div>
                    </a>

                    <a href="{{ route('tarot.index') }}" class="mayhen_client_drawer_tool_card {{ request()->routeIs('tarot.*') ? 'is-active' : '' }}" data-tool-group="spiritual">
                        <span class="mayhen_client_drawer_icon_box">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="5" y="2.5" width="14" height="19" rx="2"/><path d="M12 8l1.8 4-1.8 4-1.8-4L12 8Z"/></svg>
                        </span>
                        <div class="mayhen_client_drawer_row_text">
                            <span class="mayhen_client_drawer_row_title">Xem Tarot</span>
                            <span class="mayhen_client_drawer_row_sub">Trải bài 78 lá 3D</span>
                        </div>
                    </a>

                    <a href="{{ route('palmistry.index') }}" class="mayhen_client_drawer_tool_card {{ request()->routeIs('palmistry.*') ? 'is-active' : '' }}" data-tool-group="spiritual">
                        <span class="mayhen_client_drawer_icon_box">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 11V6a2 2 0 0 0-4 0v4"/><path d="M14 10V4a2 2 0 0 0-4 0v6"/><path d="M10 10.5V6a2 2 0 0 0-4 0v8"/><path d="M18 8a2 2 0 1 1 4 0v6a8 8 0 0 1-8 8h-2c-2.8 0-4.5-.86-5.99-2.34l-3.6-3.6a2 2 0 0 1 2.83-2.82L7 15"/></svg>
                        </span>
                        <div class="mayhen_client_drawer_row_text">
                            <span class="mayhen_client_drawer_row_title">Xem Chỉ Tay AI</span>
                            <span class="mayhen_client_drawer_row_sub">Bàn tay 2D &amp; 3D</span>
                        </div>
                    </a>

                    <a href="{{ route('bazi.index') }}" class="mayhen_client_drawer_tool_card {{ request()->routeIs('bazi.*') ? 'is-active' : '' }}" data-tool-group="spiritual">
                        <span class="mayhen_client_drawer_icon_box">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="4" width="3.5" height="16" rx="0.8"/><rect x="8.2" y="4" width="3.5" height="16" rx="0.8"/><rect x="13.4" y="4" width="3.5" height="16" rx="0.8"/><rect x="18.5" y="4" width="2.5" height="16" rx="0.8"/></svg>
                        </span>
                        <div class="mayhen_client_drawer_row_text">
                            <span class="mayhen_client_drawer_row_title">Tra Cứu Bát Tự</span>
                            <span class="mayhen_client_drawer_row_sub">Tứ Trụ &amp; Dụng Thần</span>
                        </div>
                    </a>

                    <a href="{{ route('personality.index') }}" class="mayhen_client_drawer_tool_card {{ request()->routeIs('personality.*') ? 'is-active' : '' }}" data-tool-group="spiritual">
                        <span class="mayhen_client_drawer_icon_box">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><polygon points="12 2.5 20.5 7.5 20.5 16.5 12 21.5 3.5 16.5 3.5 7.5 12 2.5"/><circle cx="12" cy="12" r="3"/></svg>
                        </span>
                        <div class="mayhen_client_drawer_row_text">
                            <span class="mayhen_client_drawer_row_title">Tính Cách</span>
                            <span class="mayhen_client_drawer_row_sub">16 nhóm &amp; Big Five</span>
                        </div>
                    </a>

                    <a href="{{ route('calendar.index') }}" class="mayhen_client_drawer_tool_card {{ request()->routeIs('calendar.*') ? 'is-active' : '' }}" data-tool-group="spiritual">
                        <span class="mayhen_client_drawer_icon_box">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M8 2v4M16 2v4M3 10h18"/><circle cx="12" cy="15" r="2"/></svg>
                        </span>
                        <div class="mayhen_client_drawer_row_text">
                            <span class="mayhen_client_drawer_row_title">Xem Lịch Âm</span>
                            <span class="mayhen_client_drawer_row_sub">Vạn Niên &amp; Hoàng Đạo</span>
                        </div>
                    </a>

                    <a href="{{ route('wedding.dates.index') }}" class="mayhen_client_drawer_tool_card {{ request()->routeIs('wedding.dates.*') ? 'is-active' : '' }}" data-tool-group="wedding">
                        <span class="mayhen_client_drawer_icon_box">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                        </span>
                        <div class="mayhen_client_drawer_row_text">
                            <span class="mayhen_client_drawer_row_title">Xem Ngày Cưới</span>
                            <span class="mayhen_client_drawer_row_sub">Ngày lành &amp; giờ đón</span>
                        </div>
                    </a>

                    <a href="{{ route('wedding.planner.index') }}" class="mayhen_client_drawer_tool_card {{ request()->routeIs('wedding.planner.*', 'wedding.workspace.*', 'wedding.ceremonies') ? 'is-active' : '' }}" data-tool-group="wedding">
                        <span class="mayhen_client_drawer_icon_box">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                        </span>
                        <div class="mayhen_client_drawer_row_text">
                            <span class="mayhen_client_drawer_row_title">Tổ Chức Cưới</span>
                            <span class="mayhen_client_drawer_row_sub">Checklist &amp; ngân sách</span>
                        </div>
                    </a>

                    <a href="{{ route('marriage.compatibility.index') }}" class="mayhen_client_drawer_tool_card {{ request()->routeIs('marriage.compatibility.*', 'marriage.book.*') ? 'is-active' : '' }}" data-tool-group="wedding">
                        <span class="mayhen_client_drawer_icon_box">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="12" r="5"/><circle cx="15" cy="12" r="5"/></svg>
                        </span>
                        <div class="mayhen_client_drawer_row_text">
                            <span class="mayhen_client_drawer_row_title">Tuổi Vợ Chồng</span>
                            <span class="mayhen_client_drawer_row_sub">Nạp Âm &amp; Bát Trạch</span>
                        </div>
                    </a>

                    <a href="{{ route('marriage.caoly.index') }}" class="mayhen_client_drawer_tool_card {{ request()->routeIs('marriage.caoly.*') ? 'is-active' : '' }}" data-tool-group="wedding">
                        <span class="mayhen_client_drawer_icon_box">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><polygon points="12 7 14 12 12 17 10 12 12 7"/></svg>
                        </span>
                        <div class="mayhen_client_drawer_row_text">
                            <span class="mayhen_client_drawer_row_title">Cao Ly Đầu Hình</span>
                            <span class="mayhen_client_drawer_row_sub">120 tổ hợp Can Chi</span>
                        </div>
                    </a>

                    <a href="{{ route('family_tree.index') }}" class="mayhen_client_drawer_tool_card {{ request()->routeIs('family_tree.*') ? 'is-active' : '' }}" data-tool-group="wedding">
                        <span class="mayhen_client_drawer_icon_box">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3v6M12 9H6v6M12 9h6v6M6 15v6M18 15v6"/></svg>
                        </span>
                        <div class="mayhen_client_drawer_row_text">
                            <span class="mayhen_client_drawer_row_title">Dựng Gia Phả</span>
                            <span class="mayhen_client_drawer_row_sub">Cây dòng họ miễn phí</span>
                        </div>
                    </a>

                    <a href="{{ route('love_counter.index') }}" class="mayhen_client_drawer_tool_card {{ request()->routeIs('love_counter.*') ? 'is-active' : '' }}" data-tool-group="wedding">
                        <span class="mayhen_client_drawer_icon_box">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78Z"/></svg>
                        </span>
                        <div class="mayhen_client_drawer_row_text">
                            <span class="mayhen_client_drawer_row_title">Đếm Ngày Yêu</span>
                            <span class="mayhen_client_drawer_row_sub">Kết nối 2 người miễn phí</span>
                        </div>
                    </a>

                    <a href="{{ route('shop.index') }}" class="mayhen_client_drawer_tool_card mayhen_client_drawer_tool_card_featured {{ request()->routeIs('shop.*') ? 'is-active' : '' }}" data-tool-group="wedding">
                        <span class="mayhen_client_drawer_icon_box">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                        </span>
                        <div class="mayhen_client_drawer_row_text">
                            <span class="mayhen_client_drawer_row_title">Shop Phụ Kiện Cưới</span>
                            <span class="mayhen_client_drawer_row_sub">Sính lễ, decor &amp; quà cưới</span>
                        </div>
                    </a>
                </div>
            </div>
        </div>

        {{-- 6. Không Gian Cá Nhân (hiển thị khi đăng nhập) --}}
        @auth
            <div class="mayhen_client_drawer_section">
                <span class="mayhen_client_drawer_section_title">Không Gian Của Tôi</span>
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="mayhen_client_drawer_admin_row">
                        <span class="mayhen_client_drawer_admin_icon">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M2 5l3 11h14l3-11-6 6-4-6-4 6-6-6zm3 14h14v2H5v-2z"/></svg>
                        </span>
                        <div class="mayhen_client_drawer_row_text">
                            <span class="mayhen_client_drawer_admin_title">Trang Quản Trị Hệ Thống</span>
                            <span class="mayhen_client_drawer_admin_sub">Admin Control Panel</span>
                        </div>
                        <svg class="mayhen_client_drawer_admin_chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                    </a>
                @endif
                <div class="mayhen_client_drawer_cards_2">
                    <a href="{{ route('account.invitations') }}" class="mayhen_client_drawer_icon_card {{ request()->routeIs('account.invitations*') ? 'is-active' : '' }}">
                        <span class="mayhen_client_drawer_icon_box">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 8v13H3V8"/><path d="M1 3h22v5H1z"/><path d="M10 12h4"/></svg>
                        </span>
                        <div class="mayhen_client_drawer_row_text">
                            <span class="mayhen_client_drawer_row_title">Thiệp Của Tôi</span>
                            <span class="mayhen_client_drawer_row_sub">Chỉnh sửa &amp; gửi link</span>
                        </div>
                    </a>
                    <a href="{{ route('account.dashboard') }}" class="mayhen_client_drawer_icon_card {{ request()->routeIs('account.dashboard') ? 'is-active' : '' }}">
                        <span class="mayhen_client_drawer_icon_box">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/></svg>
                        </span>
                        <div class="mayhen_client_drawer_row_text">
                            <span class="mayhen_client_drawer_row_title">Khách Mời &amp; RSVP</span>
                            <span class="mayhen_client_drawer_row_sub">Điểm danh &amp; lời chúc</span>
                        </div>
                    </a>
                    <a href="{{ route('wedding.workspace.index') }}" class="mayhen_client_drawer_icon_card">
                        <span class="mayhen_client_drawer_icon_box">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 6h16M4 12h16M4 18h10"/></svg>
                        </span>
                        <div class="mayhen_client_drawer_row_text">
                            <span class="mayhen_client_drawer_row_title">Hồ Sơ Đám Cưới</span>
                            <span class="mayhen_client_drawer_row_sub">Tiến độ &amp; dự toán</span>
                        </div>
                    </a>
                    <a href="{{ route('account.orders') }}" class="mayhen_client_drawer_icon_card {{ request()->routeIs('account.orders*') ? 'is-active' : '' }}">
                        <span class="mayhen_client_drawer_icon_box">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                        </span>
                        <div class="mayhen_client_drawer_row_text">
                            <span class="mayhen_client_drawer_row_title">Đơn Hàng &amp; Gói</span>
                            <span class="mayhen_client_drawer_row_sub">Lịch sử thanh toán</span>
                        </div>
                    </a>
                </div>
            </div>
        @endauth

        {{-- 7. Hướng Dẫn & Thông Tin (Danh sách gọn có icon đường mảnh) --}}
        <div class="mayhen_client_drawer_section">
            <span class="mayhen_client_drawer_section_title">Hướng Dẫn &amp; Thông Tin</span>
            <div class="mayhen_client_drawer_list">
                <a href="{{ route('docs.index') }}" class="mayhen_client_drawer_list_item {{ request()->routeIs('docs.*') ? 'is-active' : '' }}">
                    <span class="mayhen_client_drawer_list_icon">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>
                    </span>
                    <div class="mayhen_client_drawer_list_text">
                        <span class="mayhen_client_drawer_list_title">Trung Tâm Hướng Dẫn (Docs)</span>
                        <span class="mayhen_client_drawer_list_sub">Quy trình tự tạo thiệp trong 5 phút</span>
                    </div>
                    <svg class="mayhen_client_drawer_card_chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m9 18 6-6-6-6"/></svg>
                </a>
                <a href="{{ route('blog.index') }}" class="mayhen_client_drawer_list_item {{ request()->routeIs('blog.*') ? 'is-active' : '' }}">
                    <span class="mayhen_client_drawer_list_icon">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                    </span>
                    <div class="mayhen_client_drawer_list_text">
                        <span class="mayhen_client_drawer_list_title">Cẩm Nang &amp; Ý Tưởng Cưới</span>
                        <span class="mayhen_client_drawer_list_sub">Kinh nghiệm chuẩn bị lễ cưới tinh tế</span>
                    </div>
                    <svg class="mayhen_client_drawer_card_chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m9 18 6-6-6-6"/></svg>
                </a>
                <a href="{{ route('faq') }}" class="mayhen_client_drawer_list_item {{ request()->routeIs('faq') ? 'is-active' : '' }}">
                    <span class="mayhen_client_drawer_list_icon">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    </span>
                    <div class="mayhen_client_drawer_list_text">
                        <span class="mayhen_client_drawer_list_title">Câu Hỏi Thường Gặp (FAQ)</span>
                        <span class="mayhen_client_drawer_list_sub">Giải đáp về gói cước, gửi thiệp, bảo mật</span>
                    </div>
                    <svg class="mayhen_client_drawer_card_chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m9 18 6-6-6-6"/></svg>
                </a>
                <a href="{{ route('news.index') }}" class="mayhen_client_drawer_list_item {{ request()->routeIs('news.*') ? 'is-active' : '' }}">
                    <span class="mayhen_client_drawer_list_icon">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/></svg>
                    </span>
                    <div class="mayhen_client_drawer_list_text">
                        <span class="mayhen_client_drawer_list_title">Tin Tức &amp; Cập Nhật</span>
                        <span class="mayhen_client_drawer_list_sub">Mẫu thiệp mới &amp; tính năng vừa ra mắt</span>
                    </div>
                    <svg class="mayhen_client_drawer_card_chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m9 18 6-6-6-6"/></svg>
                </a>
                <div class="mayhen_client_drawer_inline_links">
                    <a href="{{ route('about') }}" class="mayhen_client_drawer_inline_link">Về {{ $headerBrandName }}</a>
                    <a href="{{ route('contact') }}" class="mayhen_client_drawer_inline_link">Liên Hệ Tư Vấn</a>
                </div>
            </div>
        </div>

        {{-- 8. Hỗ Trợ Nhanh --}}
        <div class="mayhen_client_drawer_concierge">
            <div class="mayhen_client_drawer_concierge_head">
                <span class="mayhen_client_drawer_concierge_dot" aria-hidden="true"></span>
                <span class="mayhen_client_drawer_concierge_label">Hỗ trợ cặp đôi trực tiếp</span>
                <span class="mayhen_client_drawer_concierge_time">08:00 – 22:00</span>
            </div>
            <div class="mayhen_client_drawer_concierge_buttons">
                <a href="tel:{{ $drawerHotlineClean }}" class="mayhen_client_drawer_concierge_btn mayhen_client_drawer_concierge_call">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.58 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                    <span>Gọi Hotline</span>
                </a>
                <a href="{{ $drawerZalo }}" target="_blank" rel="noopener noreferrer" class="mayhen_client_drawer_concierge_btn mayhen_client_drawer_concierge_zalo">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                    <span>Chat Zalo</span>
                </a>
            </div>
        </div>

        <div class="mayhen_client_drawer_footer">
            <span class="mayhen_client_drawer_footer_text">{{ $headerBrandName }} &bull; Thiệp cưới &amp; tiện ích văn hóa Việt</span>
        </div>
    </div>
</header>
