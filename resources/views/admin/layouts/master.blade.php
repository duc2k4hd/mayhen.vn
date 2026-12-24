@php
    $adminBrandName = \App\Models\PlatformSetting::getBrandName();
    $adminBrandNameUpper = \App\Models\PlatformSetting::getBrandNameUpper();
    $adminBrandMonogram = mb_strtoupper(mb_substr(trim($adminBrandName), 0, 1, 'UTF-8'), 'UTF-8') ?: 'M';
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="application-name" content="{{ $adminBrandName }}">
    <title>@yield('title', 'Admin Panel') | {{ $adminBrandName }} (mayhen.vn)</title>
    @include('client.components.favicon')
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:ital,wght@0,300..800;1,300..800&display=swap" rel="stylesheet">

    <!-- Admin Isolated Styles (Zero External CDN / Zero CSS Frameworks) -->
    <link rel="stylesheet" href="{{ asset_v('assets/admin/css/common/base.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/admin/vendor/slimselect/slimselect.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/admin/css/common/layout.css') }}">
    @stack('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/admin/css/common/mobile.css') }}">
</head>
<body>
    <div class="mayhen_admin_layout">
        <!-- Mobile Drawer Backdrop -->
        <div class="mayhen_admin_backdrop" aria-hidden="true"></div>

        <!-- Sidebar Navigation -->
        <aside class="mayhen_admin_sidebar">
            <!-- Sidebar Header Brand -->
            <a href="{{ route('admin.dashboard') }}" class="mayhen_admin_sidebar_brand">
                <div class="mayhen_admin_sidebar_logo_mark">{{ $adminBrandMonogram }}</div>
                <div class="mayhen_admin_sidebar_brand_text">
                    <span class="mayhen_admin_sidebar_brand_title">{{ $adminBrandNameUpper }}</span>
                    <span class="mayhen_admin_sidebar_brand_sub">Atelier Control</span>
                </div>
            </a>

            <!-- Mobile Sidebar Instant Filter (Only shown inside Mobile Drawer) -->
            <div class="mayhen_admin_sidebar_mobile_search">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="search" id="mayhen_admin_sidebar_filter" class="mayhen_admin_sidebar_mobile_search_input" placeholder="Lọc nhanh mục quản trị..." autocomplete="off">
            </div>

            <!-- Nav Menu Sections -->
            @php
                $mc = $adminMenuCounts ?? [];
                $renderMenuBadge = static function (string $key, ?string $urgentKey = null, string $urgentClass = 'mayhen_admin_nav_badge_gold', string $urgentLabel = 'chờ xử lý') use ($mc): string {
                    $urgent = $urgentKey !== null ? (int) ($mc[$urgentKey] ?? 0) : 0;
                    $total = (int) ($mc[$key] ?? 0);

                    if ($urgent > 0) {
                        $title = $total > $urgent
                            ? number_format($urgent) . ' ' . $urgentLabel . ' / ' . number_format($total) . ' tổng'
                            : number_format($urgent) . ' ' . $urgentLabel;

                        return '<span class="mayhen_admin_nav_badge ' . e($urgentClass) . '" title="' . e($title) . '">' . number_format($urgent) . '</span>';
                    }

                    if ($total > 0) {
                        return '<span class="mayhen_admin_nav_badge" title="' . e(number_format($total) . ' dữ liệu') . '">' . number_format($total) . '</span>';
                    }

                    return '';
                };
            @endphp
            <nav class="mayhen_admin_nav_menu" aria-label="Menu quản trị chính">
                <!-- Section 1: Tổng Quan & Trí Tuệ Vận Hành -->
                <div class="mayhen_admin_menu_section">Tổng Quan & Trí Tuệ</div>
                <a href="{{ route('admin.docs.index') }}" target="_blank" rel="noopener" class="mayhen_admin_nav_link {{ request()->routeIs('admin.docs.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                        </svg>
                    </span>
                    <span>Sổ Tay Quy Trình (SOP)</span>
                    {!! $renderMenuBadge('docs_admin') !!}
                </a>

                <a href="{{ route('admin.docs_manager.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.docs_manager.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                            <polyline points="10 9 9 9 8 9"></polyline>
                        </svg>
                    </span>
                    <span>Quản Lý Toàn Bộ Docs</span>
                    {!! $renderMenuBadge('docs_all') !!}
                </a>

                <a href="{{ route('admin.dashboard') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.dashboard') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="7" height="9"></rect>
                            <rect x="14" y="3" width="7" height="5"></rect>
                            <rect x="14" y="12" width="7" height="9"></rect>
                            <rect x="3" y="16" width="7" height="5"></rect>
                        </svg>
                    </span>
                    <span>Bảng Điều Khiển (KPI)</span>
                </a>

                <a href="{{ route('admin.tools_hub.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.tools_hub.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <ellipse cx="12" cy="5" rx="9" ry="3"></ellipse>
                            <path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path>
                            <path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path>
                        </svg>
                    </span>
                    <span>Trung Tâm 9 Công Cụ &amp; 6T</span>
                    {!! $renderMenuBadge('tools_hub') !!}
                </a>

                <!-- Section: Quản Trị Từng Phân Hệ Công Cụ -->
                <div class="mayhen_admin_menu_section">Hệ Sinh Thái 9 Công Cụ</div>
                @php
                    $sidebarToolModules = [
                        'family-tree' => 'Quản Lý Gia Phả',
                        'iching' => 'Quản Lý Gieo Quẻ',
                        'tuvi' => 'Quản Lý Tử Vi',
                        'numerology' => 'Quản Lý Thần Số Học',
                        'tarot' => 'Quản Lý Xem Tarot',
                        'calendar' => 'Quản Lý Lịch Âm',
                        'bazi' => 'Quản Lý Bát Tự',
                        'marriage-compatibility' => 'Quản Lý Cao Ly & Tuổi',
                        'wedding-journey' => 'Quản Lý Ngày & Tổ Chức Cưới',
                    ];
                @endphp
                @foreach ($sidebarToolModules as $slug => $label)
                    <a href="{{ route('admin.tool_module.index', ['moduleSlug' => $slug]) }}" class="mayhen_admin_nav_link {{ request()->is('admin/' . $slug . '*') ? 'mayhen_admin_nav_link_active' : '' }}">
                        <span class="mayhen_admin_nav_icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="3"></circle>
                                <path d="M12 2v3M12 19v3M4.93 4.93l2.12 2.12M16.95 16.95l2.12 2.12M2 12h3M19 12h3"></path>
                            </svg>
                        </span>
                        <span>{{ $label }}</span>
                        {!! $renderMenuBadge('tool_' . $slug) !!}
                    </a>
                @endforeach

                <a href="{{ route('admin.palmistry.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.palmistry.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 11V6a2 2 0 0 0-2-2 2 2 0 0 0-2 2"></path>
                            <path d="M14 10V4a2 2 0 0 0-2-2 2 2 0 0 0-2 2v2"></path>
                            <path d="M10 10.5V6a2 2 0 0 0-2-2 2 2 0 0 0-2 2v8"></path>
                            <path d="M18 8a2 2 0 1 1 4 0v6a8 8 0 0 1-8 8h-2c-2.8 0-4.5-.86-5.99-2.34l-3.6-3.6a2 2 0 0 1 2.83-2.82L7 15"></path>
                        </svg>
                    </span>
                    <span>Xem Chỉ Tay</span>
                    {!! $renderMenuBadge('tool_palmistry') !!}
                </a>

                <a href="{{ route('admin.ai_quotas.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.ai_quotas.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="4" y1="21" x2="4" y2="14"></line>
                            <line x1="4" y1="10" x2="4" y2="3"></line>
                            <line x1="12" y1="21" x2="12" y2="12"></line>
                            <line x1="12" y1="8" x2="12" y2="3"></line>
                            <line x1="20" y1="21" x2="20" y2="16"></line>
                            <line x1="20" y1="12" x2="20" y2="3"></line>
                            <line x1="1" y1="14" x2="7" y2="14"></line>
                            <line x1="9" y1="8" x2="15" y2="8"></line>
                            <line x1="17" y1="16" x2="23" y2="16"></line>
                        </svg>
                    </span>
                    <span>Hạn Mức AI</span>
                </a>

                <a href="{{ route('admin.intelligence.inbox') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.intelligence.inbox') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="22 12 16 12 14 15 10 15 8 12 2 12"></polyline>
                            <path d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"></path>
                        </svg>
                    </span>
                    <span>Hộp Thư Tác Vụ</span>
                    {!! $renderMenuBadge('inbox', 'inbox', 'mayhen_admin_nav_badge_gold', 'tác vụ cần xử lý') !!}
                </a>

                <a href="{{ route('admin.intelligence.radar') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.intelligence.radar') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"></path>
                            <path d="M2 12h20"></path>
                        </svg>
                    </span>
                    <span>Radar Sẵn Sàng Ngày Cưới</span>
                    {!! $renderMenuBadge('radar') !!}
                </a>

                <a href="{{ route('admin.intelligence.funnel') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.intelligence.funnel') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="20" x2="18" y2="10"></line>
                            <line x1="12" y1="20" x2="12" y2="4"></line>
                            <line x1="6" y1="20" x2="6" y2="14"></line>
                        </svg>
                    </span>
                    <span>Phễu Chuyển Đổi Vận Hành</span>
                    {!! $renderMenuBadge('funnel') !!}
                </a>

                <a href="{{ route('admin.ai_observatory.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.ai_observatory.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </span>
                    <span>Đài Quan Sát AI (Tokens & Cost)</span>
                    {!! $renderMenuBadge('ai_observatory') !!}
                </a>

                <a href="{{ route('admin.ai_chatbot.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.ai_chatbot.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                            <path d="M9 10h6"></path>
                            <path d="M9 14h4"></path>
                        </svg>
                    </span>
                    <span>Huấn Luyện Chatbot AI</span>
                    {!! $renderMenuBadge('ai_knowledge_total', 'pending_ai_training', 'mayhen_admin_nav_badge_gold', 'kiến thức chờ duyệt') !!}
                </a>

                <a href="{{ route('admin.intelligence.feedback_loop') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.intelligence.feedback_loop') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                        </svg>
                    </span>
                    <span>Phản Hồi CSAT & NPS</span>
                    {!! $renderMenuBadge('feedback_loop') !!}
                </a>

                <a href="{{ route('admin.intelligence.replay.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.intelligence.replay.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                    </span>
                    <span>Tái Hiện Vận Hành (Replay)</span>
                    {!! $renderMenuBadge('replay') !!}
                </a>

                <a href="{{ route('admin.analytics.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.analytics.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="20" x2="18" y2="10"></line>
                            <line x1="12" y1="20" x2="12" y2="4"></line>
                            <line x1="6" y1="20" x2="6" y2="14"></line>
                        </svg>
                    </span>
                    <span>Báo Cáo & Phân Tích</span>
                    {!! $renderMenuBadge('analytics') !!}
                </a>

                <!-- Section 2: Vận Hành Thiệp Cưới -->
                <div class="mayhen_admin_menu_section">Vận Hành Thiệp Cưới</div>
                <a href="{{ route('admin.invitations.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.invitations.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                            <polyline points="22,6 12,13 2,6"></polyline>
                        </svg>
                    </span>
                    <span>Thiệp Cưới Khách Hàng</span>
                    {!! $renderMenuBadge('invitations') !!}
                </a>

                <a href="{{ route('admin.templates.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.templates.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <path d="M14.31 8l5.74 9.94M9.69 8h11.48M7.38 12l5.74-9.94M9.69 16L3.95 6.06M14.31 16H2.83m13.79-4l-5.74 9.94"></path>
                        </svg>
                    </span>
                    <span>Kho Mẫu Thiệp</span>
                    {!! $renderMenuBadge('templates') !!}
                </a>

                <a href="{{ route('admin.template_music.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.template_music.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 18V5l12-2v13"></path>
                            <circle cx="6" cy="18" r="3"></circle>
                            <circle cx="18" cy="16" r="3"></circle>
                        </svg>
                    </span>
                    <span>Nhạc Mẫu Thiệp</span>
                </a>

                <a href="{{ route('admin.media.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.media.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                            <circle cx="8.5" cy="8.5" r="1.5"></circle>
                            <polyline points="21 15 16 10 5 21"></polyline>
                        </svg>
                    </span>
                    <span>Thư Viện Media</span>
                </a>

                <a href="{{ route('admin.metaverse_music.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.metaverse_music.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 18V5l12-2v13"></path>
                            <circle cx="6" cy="18" r="3"></circle>
                            <circle cx="18" cy="16" r="3"></circle>
                        </svg>
                    </span>
                    <span>Nhạc DJ &amp; Sảnh 3D</span>
                </a>

                <a href="{{ route('admin.assets.diagnostics.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.assets.diagnostics*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                            <line x1="12" y1="9" x2="12" y2="13"></line>
                            <line x1="12" y1="17" x2="12.01" y2="17"></line>
                        </svg>
                    </span>
                    <span>Chẩn Đoán Lỗi Ảnh</span>
                </a>

                <a href="{{ route('admin.paper_scans.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.paper_scans*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                            <polyline points="10 9 9 9 8 9"></polyline>
                        </svg>
                    </span>
                    <span>Quét Thiệp Giấy OCR</span>
                    {!! $renderMenuBadge('paper_scans') !!}
                </a>

                <a href="{{ route('admin.wishes.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.wishes.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                        </svg>
                    </span>
                    <span>Lời Chúc & RSVP</span>
                    {!! $renderMenuBadge('wishes_total', 'pending_wishes', 'mayhen_admin_nav_badge_gold', 'lời chúc chờ duyệt') !!}
                </a>

                <a href="{{ route('admin.guest_photos.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.guest_photos.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                            <circle cx="8.5" cy="8.5" r="1.5"></circle>
                            <polyline points="21 15 16 10 5 21"></polyline>
                        </svg>
                    </span>
                    <span>Ảnh Khách Gửi & Live LED</span>
                    {!! $renderMenuBadge('guest_photos') !!}
                </a>

                <a href="{{ route('admin.gifts.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.gifts.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 12 20 22 4 22 4 12"></polyline>
                            <rect x="2" y="7" width="20" height="5"></rect>
                            <line x1="12" y1="22" x2="12" y2="7"></line>
                        </svg>
                    </span>
                    <span>Sổ Mừng Cưới</span>
                    {!! $renderMenuBadge('gifts') !!}
                </a>

                <a href="{{ route('admin.guests.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.guests.index') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="8.5" cy="7" r="4"></circle>
                            <polyline points="17 11 19 13 23 9"></polyline>
                        </svg>
                    </span>
                    <span>Khách Mời & Check-in</span>
                    {!! $renderMenuBadge('guests') !!}
                </a>

                <a href="{{ route('admin.guests.checkin.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.guests.checkin*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 11l3 3L22 4"></path>
                            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                        </svg>
                    </span>
                    <span>Trạm Điểm Danh Live</span>
                    {!! $renderMenuBadge('guests_checkin') !!}
                </a>

                <a href="{{ route('admin.guests.seating.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.guests.seating*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="18" height="18" rx="2"></rect>
                            <line x1="3" y1="9" x2="21" y2="9"></line>
                            <line x1="9" y1="21" x2="9" y2="9"></line>
                        </svg>
                    </span>
                    <span>Sơ Đồ Bàn & Chỗ Ngồi</span>
                    {!! $renderMenuBadge('seating') !!}
                </a>

                <a href="{{ route('admin.keepsakes.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.keepsakes*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path>
                        </svg>
                    </span>
                    <span>Lưu Trữ Kỷ Niệm</span>
                    {!! $renderMenuBadge('keepsakes') !!}
                </a>

                <a href="{{ route('admin.reschedule.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.reschedule*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                    </span>
                    <span>Dời Lịch & Tái Xác Nhận</span>
                    {!! $renderMenuBadge('reschedule') !!}
                </a>

                <a href="{{ route('admin.guests.rescue') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.guests.rescue') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                    </span>
                    <span>Rescue Cockpit Ngày Cưới</span>
                    {!! $renderMenuBadge('rescue') !!}
                </a>

                <a href="{{ route('admin.messaging.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.messaging.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="22" y1="2" x2="11" y2="13"></line>
                            <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                        </svg>
                    </span>
                    <span>Phát Tin Thiệp Mời</span>
                    {!! $renderMenuBadge('messaging') !!}
                </a>

                <!-- Section 3: Kinh Doanh & Đơn Hàng -->
                <div class="mayhen_admin_menu_section">Kinh Doanh & Doanh Thu</div>
                <a href="{{ route('admin.shop.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.shop.*') && !request()->routeIs('admin.shop.categories.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                            <line x1="3" y1="6" x2="21" y2="6"></line>
                            <path d="M16 10a4 4 0 0 1-8 0"></path>
                        </svg>
                    </span>
                    <span>Shop Cưới Affiliate</span>
                    {!! $renderMenuBadge('shop_products') !!}
                </a>
                <a href="{{ route('admin.shop.categories.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.shop.categories.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="7" height="7"></rect>
                            <rect x="14" y="3" width="7" height="7"></rect>
                            <rect x="14" y="14" width="7" height="7"></rect>
                            <rect x="3" y="14" width="7" height="7"></rect>
                        </svg>
                    </span>
                    <span>Danh Mục Shop Cưới</span>
                    {!! $renderMenuBadge('shop_categories') !!}
                </a>
                <a href="{{ route('admin.orders.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.orders.*') && !request()->routeIs('admin.intelligence.reconciliation') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="1" x2="12" y2="23"></line>
                            <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                        </svg>
                    </span>
                    <span>Đơn Hàng & Doanh Thu</span>
                    {!! $renderMenuBadge('orders_total', 'pending_orders', 'mayhen_admin_nav_badge_gold', 'đơn hàng chờ đối soát') !!}
                </a>
                <a href="{{ route('admin.reconciliations.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.reconciliations.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                            <line x1="2" y1="10" x2="22" y2="10"></line>
                            <path d="M7 15h2"></path>
                            <path d="M15 15h2"></path>
                        </svg>
                    </span>
                    <span>Đối Soát Giao Dịch & Webhook</span>
                    {!! $renderMenuBadge('reconciliations') !!}
                </a>
                <a href="{{ route('admin.intelligence.reconciliation') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.intelligence.reconciliation') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                    </span>
                    <span>Thám Tử Đối Soát</span>
                    {!! $renderMenuBadge('reconciliation_detective') !!}
                </a>
                <a href="{{ route('admin.renewals.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.renewals.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                    </span>
                    <span>Gia Hạn & Hết Hạn Thiệp</span>
                    {!! $renderMenuBadge('renewals') !!}
                </a>
                <a href="{{ route('admin.invoices.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.invoices.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                            <polyline points="10 9 9 9 8 9"></polyline>
                        </svg>
                    </span>
                    <span>Hóa Đơn & Phiếu Thu VAT</span>
                    {!! $renderMenuBadge('invoices') !!}
                </a>
                <a href="{{ route('admin.refunds.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.refunds.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="1 4 1 10 7 10"></polyline>
                            <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
                        </svg>
                    </span>
                    <span>Sổ Hoàn Tiền & Khiếu Nại</span>
                    {!! $renderMenuBadge('refunds') !!}
                </a>
                <a href="{{ route('admin.plans.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.plans.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"></path>
                        </svg>
                    </span>
                    <span>Gói Cước & Đăng Ký</span>
                    {!! $renderMenuBadge('plans') !!}
                </a>
                <a href="{{ route('admin.coupons.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.coupons.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                            <line x1="7" y1="7" x2="7.01" y2="7"></line>
                        </svg>
                    </span>
                    <span>Mã Giảm Giá & Ưu Đãi</span>
                    {!! $renderMenuBadge('coupons') !!}
                </a>

                <!-- Section: Mạng Lưới Đối Tác & Studio -->
                <div class="mayhen_admin_menu_section">Đối Tác & Studio B2B</div>
                <a href="{{ route('admin.partners.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.partners.index') || request()->routeIs('admin.partners.show') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                    </span>
                    <span>Mạng Lưới Đối Tác</span>
                    {!! $renderMenuBadge('partners') !!}
                </a>
                <a href="{{ route('admin.studio_partners.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.studio_partners.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <polyline points="16 11 18 13 22 9"></polyline>
                        </svg>
                    </span>
                    <span>Duyệt Studio Đối Tác</span>
                    {!! $renderMenuBadge('studio_partners_pending') !!}
                </a>
                <a href="{{ route('admin.partners.commissions') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.partners.commissions*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="1" x2="12" y2="23"></line>
                            <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                        </svg>
                    </span>
                    <span>Quyết Toán Hoa Hồng</span>
                    {!! $renderMenuBadge('partner_commissions') !!}
                </a>
                <a href="{{ route('admin.partner_shops.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.partner_shops*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 9l2-5h14l2 5"></path>
                            <path d="M4 9v11h16V9"></path>
                            <path d="M9 20v-6h6v6"></path>
                        </svg>
                    </span>
                    <span>Gian Hàng Đối Tác</span>
                </a>
                <a href="{{ route('admin.community.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.community.*') && ! request()->routeIs('admin.community.auto_publish.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>
                        </svg>
                    </span>
                    <span>Cộng Đồng Đối Tác</span>
                    {!! $renderMenuBadge('community_posts', 'community_reports_pending', 'mayhen_admin_nav_badge_gold', 'báo cáo chờ duyệt') !!}
                </a>
                <a href="{{ route('admin.community.auto_publish.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.community.auto_publish.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                    </span>
                    <span>AI Đăng Tự Động</span>
                </a>

                <!-- Section 4: Người Dùng & Hỗ Trợ -->
                <div class="mayhen_admin_menu_section">Người Dùng & Hỗ Trợ</div>
                <a href="{{ route('admin.users.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.users.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                    </span>
                    <span>Quản Lý Người Dùng</span>
                    {!! $renderMenuBadge('users') !!}
                </a>

                <a href="{{ route('admin.rbac.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.rbac.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                    </span>
                    <span>Phân Quyền & Nhân Sự</span>
                    {!! $renderMenuBadge('rbac_staff') !!}
                </a>

                <a href="{{ route('admin.support.index') }}" class="mayhen_admin_nav_link {{ (request()->routeIs('admin.support.*') && !request()->routeIs('admin.support.canned.*')) ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>
                        </svg>
                    </span>
                    <span>Trung Tâm Hỗ Trợ</span>
                    {!! $renderMenuBadge('tickets_total', 'open_tickets', 'mayhen_admin_nav_badge_gold', 'ticket đang chờ xử lý') !!}
                </a>

                <a href="{{ route('admin.support.canned.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.support.canned.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                            <polyline points="10 9 9 9 8 9"></polyline>
                        </svg>
                    </span>
                    <span>Mẫu Phản Hồi CSKH</span>
                    {!! $renderMenuBadge('canned_responses') !!}
                </a>

                <a href="{{ route('admin.moderation.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.moderation.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                    </span>
                    <span>Kiểm Duyệt & Báo Cáo</span>
                    {!! $renderMenuBadge('moderation_total', 'moderation_pending', 'mayhen_admin_nav_badge_gold', 'báo cáo chờ duyệt') !!}
                </a>

                <a href="{{ route('admin.contacts.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.contacts.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                            <polyline points="22,6 12,13 2,6"></polyline>
                        </svg>
                    </span>
                    <span>Liên Hệ & Báo Giá</span>
                    {!! $renderMenuBadge('contacts') !!}
                </a>

                <a href="{{ route('admin.reviews.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.reviews.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                        </svg>
                    </span>
                    <span>Đánh Giá Khách Hàng</span>
                    {!! $renderMenuBadge('reviews') !!}
                </a>

                <a href="{{ route('admin.blog.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.blog.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                        </svg>
                    </span>
                    <span>Bài Viết & Cẩm Nang</span>
                    {!! $renderMenuBadge('blog') !!}
                </a>

                <a href="{{ route('admin.news.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.news.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 20H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v1m2 13a2 2 0 0 1-2-2V7m2 13a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-2"></path>
                        </svg>
                    </span>
                    <span>Tin Tức & Bản Tin (/tin-tuc)</span>
                    {!! $renderMenuBadge('news') !!}
                </a>

                <a href="{{ route('admin.pages.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.pages.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                            <polyline points="10 9 9 9 8 9"></polyline>
                        </svg>
                    </span>
                    <span>Trang Nội Dung Tĩnh</span>
                    {!! $renderMenuBadge('pages') !!}
                </a>

                <a href="{{ route('admin.announcements.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.announcements.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                        </svg>
                    </span>
                    <span>Banner & Thông Báo</span>
                    {!! $renderMenuBadge('announcements') !!}
                </a>

                <a href="{{ route('admin.email-templates.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.email-templates.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                            <polyline points="22,6 12,13 2,6"></polyline>
                        </svg>
                    </span>
                    <span>Mẫu Email & Tin Nhắn</span>
                    {!! $renderMenuBadge('email_templates') !!}
                </a>

                <a href="{{ route('admin.campaigns.automation.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.campaigns.automation.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                    </span>
                    <span>Tự Động Hóa Vòng Đời</span>
                    {!! $renderMenuBadge('automation_rules') !!}
                </a>

                <a href="{{ route('admin.privacy.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.privacy.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                    <span class="mayhen_admin_nav_icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                        </svg>
                    </span>
                    <span>Quyền Riêng Tư & Lưu Trữ</span>
                    {!! $renderMenuBadge('privacy') !!}
                </a>

                <!-- Section 5: Hệ Thống & Cài Đặt (Chỉ Quản trị viên cấp cao) -->
                @if (Auth::user()?->isSuperAdmin())
                    <div class="mayhen_admin_menu_section">Hệ Thống & Cài Đặt</div>
                    <a href="{{ route('admin.settings.platform') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.settings.platform*') ? 'mayhen_admin_nav_link_active' : '' }}">
                        <span class="mayhen_admin_nav_icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="3"></circle>
                                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                            </svg>
                        </span>
                        <span>Thiết Lập Nền Tảng (Safe Config)</span>
                        {!! $renderMenuBadge('platform_settings') !!}
                    </a>

                    <a href="{{ route('admin.settings.banking') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.settings.banking') ? 'mayhen_admin_nav_link_active' : '' }}">
                        <span class="mayhen_admin_nav_icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                                <line x1="2" y1="10" x2="22" y2="10"></line>
                            </svg>
                        </span>
                        <span>Ngân Hàng & VietQR</span>
                    </a>

                    <a href="{{ route('admin.settings.storage') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.settings.storage') ? 'mayhen_admin_nav_link_active' : '' }}">
                        <span class="mayhen_admin_nav_icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <ellipse cx="12" cy="5" rx="9" ry="3"></ellipse>
                                <path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path>
                                <path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path>
                            </svg>
                        </span>
                        <span>Thanh Tra Bộ Nhớ Lưu Trữ</span>
                    </a>

                    <a href="{{ route('admin.settings.backups.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.settings.backups*') ? 'mayhen_admin_nav_link_active' : '' }}">
                        <span class="mayhen_admin_nav_icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                <polyline points="7 10 12 15 17 10"></polyline>
                                <line x1="12" y1="15" x2="12" y2="3"></line>
                            </svg>
                        </span>
                        <span>Sao Lưu & Khôi Phục (Backup)</span>
                        {!! $renderMenuBadge('backups') !!}
                    </a>

                    <a href="{{ route('admin.settings.developer.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.settings.developer*') ? 'mayhen_admin_nav_link_active' : '' }}">
                        <span class="mayhen_admin_nav_icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="16 18 22 12 16 6"></polyline>
                                <polyline points="8 6 2 12 8 18"></polyline>
                            </svg>
                        </span>
                        <span>Khóa API & Webhooks</span>
                        {!! $renderMenuBadge('developer_keys') !!}
                    </a>

                    <a href="{{ route('admin.settings.security.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.settings.security*') ? 'mayhen_admin_nav_link_active' : '' }}">
                        <span class="mayhen_admin_nav_icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                            </svg>
                        </span>
                        <span>An Ninh & Rate Limits</span>
                        {!! $renderMenuBadge('security_rules') !!}
                    </a>

                    <a href="{{ route('admin.settings.flags.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.settings.flags*') ? 'mayhen_admin_nav_link_active' : '' }}">
                        <span class="mayhen_admin_nav_icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"></path>
                                <line x1="4" y1="22" x2="4" y2="15"></line>
                            </svg>
                        </span>
                        <span>Cờ Tính Năng & Rollout</span>
                        {!! $renderMenuBadge('feature_flags') !!}
                    </a>

                    <a href="{{ route('admin.settings.notifications.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.settings.notifications*') ? 'mayhen_admin_nav_link_active' : '' }}">
                        <span class="mayhen_admin_nav_icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                            </svg>
                        </span>
                        <span>Cổng SMS & Zalo ZNS</span>
                        {!! $renderMenuBadge('notification_logs') !!}
                    </a>

                    <a href="{{ route('admin.settings.domains.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.settings.domains*') ? 'mayhen_admin_nav_link_active' : '' }}">
                        <span class="mayhen_admin_nav_icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="2" y1="12" x2="22" y2="12"></line>
                                <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
                            </svg>
                        </span>
                        <span>Tên Miền & Định Tuyến</span>
                        {!! $renderMenuBadge('domains') !!}
                    </a>

                    <a href="{{ route('admin.settings.seo') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.settings.seo*') ? 'mayhen_admin_nav_link_active' : '' }}">
                        <span class="mayhen_admin_nav_icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="2" y1="12" x2="22" y2="12"></line>
                                <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
                            </svg>
                        </span>
                        <span>Thanh Tra SEO & Sitemap</span>
                        {!! $renderMenuBadge('seo_redirects') !!}
                    </a>

                    <a href="{{ route('admin.settings.audit_logs') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.settings.audit_logs') ? 'mayhen_admin_nav_link_active' : '' }}">
                        <span class="mayhen_admin_nav_icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14 2 14 8 20 8"></polyline>
                                <line x1="16" y1="13" x2="8" y2="13"></line>
                                <line x1="16" y1="17" x2="8" y2="17"></line>
                                <polyline points="10 9 9 9 8 9"></polyline>
                            </svg>
                        </span>
                        <span>Nhật Ký Quản Trị (Audit)</span>
                        {!! $renderMenuBadge('audit_logs') !!}
                    </a>

                    <a href="{{ route('admin.jobs.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.jobs.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                        <span class="mayhen_admin_nav_icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline>
                            </svg>
                        </span>
                        <span>Job Center (Tác Vụ Nền)</span>
                        {!! $renderMenuBadge('queued_jobs', 'failed_jobs', 'mayhen_admin_nav_badge_danger', 'tác vụ lỗi cần xử lý') !!}
                    </a>

                    <a href="{{ route('admin.system.acceptance.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.system.acceptance.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                        <span class="mayhen_admin_nav_icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M9 11l3 3L22 4"></path>
                                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                            </svg>
                        </span>
                        <span>Kiểm Định Chất Lượng</span>
                        {!! $renderMenuBadge('acceptance_runs') !!}
                    </a>

                    <a href="{{ route('admin.system.health.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.system.health.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                        <span class="mayhen_admin_nav_icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 12h-4l-3 9L9 3l-3 9H2"></path>
                            </svg>
                        </span>
                        <span>Trạng Thái Dịch Vụ & Lỗi</span>
                    </a>

                    <a href="{{ route('admin.release.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.release.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                        <span class="mayhen_admin_nav_icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"></path>
                                <line x1="4" y1="22" x2="4" y2="15"></line>
                            </svg>
                        </span>
                        <span>Kiểm Soát Phát Hành (Rollout)</span>
                        {!! $renderMenuBadge('releases') !!}
                    </a>

                    <a href="{{ route('admin.resilience.index') }}" class="mayhen_admin_nav_link {{ request()->routeIs('admin.resilience.*') ? 'mayhen_admin_nav_link_active' : '' }}">
                        <span class="mayhen_admin_nav_icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                            </svg>
                        </span>
                        <span>Sức Chống Chịu & Tải Cao</span>
                    </a>
                @endif
            </nav>

            <!-- Sidebar Footer -->
            <div class="mayhen_admin_sidebar_footer">
                <a href="{{ route('home') }}" class="mayhen_admin_btn_view_site" target="_blank" rel="noopener noreferrer">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                        <polyline points="15 3 21 3 21 9"></polyline>
                        <line x1="10" y1="14" x2="21" y2="3"></line>
                    </svg>
                    <span>Xem Trang Khách &nearr;</span>
                </a>
            </div>
        </aside>

        <!-- Main Workspace Area -->
        <div class="mayhen_admin_main">
            <!-- Topbar Header -->
            <header class="mayhen_admin_topbar">
                <div class="mayhen_admin_topbar_left">
                    <button type="button" class="mayhen_admin_sidebar_toggle" title="Thu gọn menu (chỉ hiển thị icon)" aria-label="Menu Toggle">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="9" y1="3" x2="9" y2="21"></line>
                            <path d="M15 9l-3 3 3 3"></path>
                        </svg>
                    </button>

                    <!-- Breadcrumbs -->
                    <nav class="mayhen_admin_breadcrumbs" aria-label="Đường dẫn trang">
                        <div class="mayhen_admin_breadcrumb_item">
                            <a href="{{ route('admin.dashboard') }}">Admin</a>
                        </div>
                        @hasSection('breadcrumb_parent')
                            <span class="mayhen_admin_breadcrumb_sep">/</span>
                            <div class="mayhen_admin_breadcrumb_item">
                                @yield('breadcrumb_parent')
                            </div>
                        @endif
                        @php
                            $rawBreadcrumbTitle = trim((string) $__env->yieldContent('page_title'));
                            if ($rawBreadcrumbTitle === '') {
                                $rawBreadcrumbTitle = trim((string) $__env->yieldContent('title'));
                                $rawBreadcrumbTitle = trim((string) preg_replace('/\s*\|\s*.*$/u', '', $rawBreadcrumbTitle));
                            }
                            $rawBreadcrumbTitle = html_entity_decode($rawBreadcrumbTitle, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                            if ($rawBreadcrumbTitle === '') {
                                $rawBreadcrumbTitle = 'Bảng Điều Khiển';
                            }
                        @endphp
                        <span class="mayhen_admin_breadcrumb_sep">/</span>
                        <div class="mayhen_admin_breadcrumb_item active">
                            <span>{{ $rawBreadcrumbTitle }}</span>
                        </div>
                    </nav>

                    <!-- Compact Current Page Title for Mobile Topbar -->
                    <span class="mayhen_admin_mobile_page_title">{{ $rawBreadcrumbTitle }}</span>
                </div>

                <!-- Topbar Actions & User Dropdown -->
                <div class="mayhen_admin_topbar_right">
                    <!-- Unsaved Changes Live Pill -->
                    <button type="button" class="mayhen_admin_unsaved_badge" id="mayhen_admin_unsaved_badge" hidden title="Bạn có thay đổi chưa lưu trên trang này — bấm để lưu hoặc xem">
                        <span class="mayhen_admin_unsaved_dot" aria-hidden="true"></span>
                        <span>Đang sửa chưa lưu</span>
                    </button>

                    <!-- Quick Command Search Trigger -->
                    <button type="button" class="mayhen_admin_quick_search_btn" id="mayhen_admin_command_trigger" title="Tìm nhanh menu hoặc thao tác (Phím tắt: Ctrl+K hoặc /)" aria-label="Tìm kiếm nhanh">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <span class="mayhen_admin_quick_search_text">Tìm trang hoặc thao tác...</span>
                        <kbd class="mayhen_admin_kbd">Ctrl K</kbd>
                    </button>

                    <!-- SOP Docs Quick Trigger (TSK-W04-04) -->
                    <a href="{{ route('admin.docs.index') }}" target="_blank" rel="noopener noreferrer" class="mayhen_admin_quick_search_btn mayhen_admin_topbar_sop_btn" title="Mở Sổ Tay Quy Trình Vận Hành Tiêu Chuẩn (SOP Docs)">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
                            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
                        </svg>
                        <span class="mayhen_admin_quick_search_text">Sổ Tay SOP</span>
                    </a>

                    <div class="mayhen_admin_user_dropdown_wrap">
                        <button type="button" class="mayhen_admin_user_pill" aria-label="Tài khoản Quản trị">
                            <div class="mayhen_admin_user_avatar">
                                @if (Auth::user()?->avatar_url)
                                    <img src="{{ Auth::user()->avatar_url }}" alt="{{ Auth::user()->name ?? 'Quản Trị Viên' }}" width="32" height="32" referrerpolicy="no-referrer">
                                @else
                                    {{ strtoupper(mb_substr(Auth::user()->name ?? 'Q', 0, 1, 'UTF-8')) }}
                                @endif
                            </div>
                            <div class="mayhen_admin_user_meta">
                                <span class="mayhen_admin_user_name">{{ Auth::user()->name ?? 'Quản Trị Viên' }}</span>
                                <span class="mayhen_admin_user_role">{{ Auth::user()->role_label ?? 'Quản Trị Viên' }}</span>
                            </div>
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: #8C847A;">
                                <polyline points="6 9 12 15 18 9"></polyline>
                            </svg>
                        </button>

                        <!-- Dropdown Menu -->
                        <div class="mayhen_admin_user_dropdown" role="menu">
                            <div style="padding: 10px 14px; font-size: 0.75rem; color: #7A756E; border-bottom: 1px solid var(--mh-admin-border-subtle); background: #FAF8F5; border-radius: 8px 8px 0 0;">
                                Đăng nhập với tư cách:<br>
                                <strong style="color: var(--mh-admin-charcoal); font-size: 0.8125rem;">{{ Auth::user()->name ?? 'Quản Trị Viên' }}</strong>
                                <div style="font-size: 0.71875rem; color: #8C827A; margin-top: 2px;">{{ Auth::user()->email ?? 'admin@mayhen.vn' }} &bull; <span style="font-weight: 600; color: var(--mh-admin-gold);">{{ Auth::user()->role_label ?? 'Quản Trị Viên' }}</span></div>
                            </div>

                            @if (Auth::user())
                                <a href="{{ route('admin.users.show', Auth::id()) }}" class="mayhen_admin_user_dropdown_item">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                        <circle cx="12" cy="7" r="4"></circle>
                                    </svg>
                                    <span>Hồ Sơ & Đổi Mật Khẩu</span>
                                </a>
                            @endif

                            @if (Auth::user()?->isSuperAdmin())
                                <a href="{{ route('admin.settings.audit_logs') }}" class="mayhen_admin_user_dropdown_item">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                        <polyline points="14 2 14 8 20 8"></polyline>
                                        <line x1="16" y1="13" x2="8" y2="13"></line>
                                        <line x1="16" y1="17" x2="8" y2="17"></line>
                                    </svg>
                                    <span>Nhật Ký Quản Trị (Audit)</span>
                                </a>
                            @endif

                            <a href="{{ route('home') }}" class="mayhen_admin_user_dropdown_item" target="_blank" rel="noopener noreferrer">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                                    <polyline points="15 3 21 3 21 9"></polyline>
                                    <line x1="10" y1="14" x2="21" y2="3"></line>
                                </svg>
                                <span>Xem Trang Khách &nearr;</span>
                            </a>
                            <a href="{{ route('two_factor.setup') }}" class="mayhen_admin_user_dropdown_item">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="11" width="18" height="11" rx="2"></rect>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                </svg>
                                <span>Xác Thực 2 Lớp {{ Auth::user()?->two_factor_confirmed_at ? '(Đang bật)' : '(Chưa bật)' }}</span>
                            </a>

                            <div class="mayhen_admin_user_dropdown_divider"></div>
                            <form action="{{ route('admin.logout') }}" method="POST" style="margin: 0;">
                                @csrf
                                <button type="submit" class="mayhen_admin_user_dropdown_item danger" onclick="return confirm('Bạn có chắc chắn muốn đăng xuất khỏi không gian Quản trị?');">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                                        <polyline points="16 17 21 12 16 7"></polyline>
                                        <line x1="21" y1="12" x2="9" y2="12"></line>
                                    </svg>
                                    <span>Đăng Xuất An Toàn</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Main Content Container -->
            <main class="mayhen_admin_content">
                @if (session('success'))
                    <div class="mayhen_admin_alert mayhen_admin_alert_success" role="alert">
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if (session('error'))
                    <div class="mayhen_admin_alert mayhen_admin_alert_danger" role="alert">
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <!-- Command Palette (Ctrl+K Quick Navigation) -->
    <div class="mayhen_admin_cmd_palette" id="mayhen_admin_command_palette" role="dialog" aria-modal="true" aria-label="Tìm kiếm trang nhanh">
        <div class="mayhen_admin_cmd_dialog">
            <div class="mayhen_admin_cmd_header">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--mh-admin-gold);">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text" class="mayhen_admin_cmd_input" id="mayhen_admin_command_input" placeholder="Gõ tên trang, phân hệ hoặc thao tác cần tìm..." autocomplete="off">
                <kbd class="mayhen_admin_kbd">ESC để đóng</kbd>
            </div>
            <div class="mayhen_admin_cmd_list" id="mayhen_admin_command_list">
                <a href="{{ route('admin.dashboard') }}" class="mayhen_admin_cmd_item" data-search="kpi dashboard tổng quan báo cáo số liệu">
                    <span>📊 Bảng Điều Khiển (KPI Dashboard)</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/dashboard</span>
                </a>
                <a href="{{ route('admin.intelligence.inbox') }}" class="mayhen_admin_cmd_item" data-search="action inbox hộp thư tác vụ việc cần làm p0 p1 p2 khẩn cấp">
                    <span>📥 Hộp Thư Tác Vụ Vận Hành (Action Inbox)</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/intelligence/inbox</span>
                </a>
                <a href="{{ route('admin.intelligence.radar') }}" class="mayhen_admin_cmd_item" data-search="radar sẵn sàng ngày cưới readiness kiểm tra thiếu sót đám cưới rủi ro">
                    <span>📡 Radar Sẵn Sàng Ngày Cưới (Readiness Radar)</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/intelligence/radar</span>
                </a>
                <a href="{{ route('admin.reconciliations.index') }}" class="mayhen_admin_cmd_item" data-search="đối soát giao dịch webhook tinopay vietqr ngân hàng tài chính pay-01 pay-02 pay-03 refund hoàn tiền">
                    <span>💳 Sổ Đối Soát Giao Dịch & Webhook</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/reconciliations</span>
                </a>
                <a href="{{ route('admin.intelligence.reconciliation') }}" class="mayhen_admin_cmd_item" data-search="đối soát thám tử tài chính ngân hàng sepay vietqr khớp lệnh sai lệch thừa thiếu">
                    <span>⚖️ Thám Tử Đối Soát Tài Chính (Reconciliation)</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/intelligence/reconciliation</span>
                </a>
                <a href="{{ route('admin.intelligence.feedback_loop') }}" class="mayhen_admin_cmd_item" data-search="feedback đánh giá csat nps sự hài lòng khách hàng can thiệp delight">
                    <span>🌟 Vòng Lặp Phản Hồi CSAT & NPS (Customer Delight)</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/intelligence/feedback-loop</span>
                </a>
                <a href="{{ route('admin.intelligence.replay.index') }}" class="mayhen_admin_cmd_item" data-search="replay tái hiện chuỗi sự kiện timeline lịch sử vận hành điều tra sự cố">
                    <span>⏱️ Tái Hiện Chuỗi Vận Hành (Operations Replay)</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/intelligence/replay</span>
                </a>
                <a href="{{ route('admin.invitations.index') }}" class="mayhen_admin_cmd_item" data-search="thiệp cưới khách hàng dự án weddings invitations">
                    <span>💌 Thiệp Cưới Khách Hàng</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/invitations</span>
                </a>
                <a href="{{ route('admin.templates.index') }}" class="mayhen_admin_cmd_item" data-search="kho mẫu thiệp cưới templates giao diện">
                    <span>🎨 Kho Mẫu Thiệp Cưới</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/templates</span>
                </a>
                <a href="{{ route('admin.template_music.index') }}" class="mayhen_admin_cmd_item" data-search="nhạc mẫu thiệp cưới mp3 âm thanh xuất nhập zip export import template music">
                    <span>🎵 Quản Lý Nhạc Mẫu Thiệp &amp; Xuất/Nhập ZIP</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/template-music</span>
                </a>
                <a href="{{ route('admin.metaverse_music.index') }}" class="mayhen_admin_cmd_item" data-search="nhạc dj sảnh cưới 3d metaverse music xuất nhập zip">
                    <span>🎧 Nhạc DJ &amp; Sảnh Cưới 3D (Xuất/Nhập ZIP)</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/metaverse-music</span>
                </a>
                <a href="{{ route('admin.media.index') }}" class="mayhen_admin_cmd_item" data-search="thư viện phương tiện media ảnh nhạc mp3 dọn dẹp file mồ côi storage">
                    <span>🖼️ Thư Viện Media & Dọn Dẹp File Mồ Côi</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/media</span>
                </a>
                <a href="{{ route('admin.assets.diagnostics.index') }}" class="mayhen_admin_cmd_item" data-search="chẩn đoán lỗi ảnh mất ảnh vỡ hình phục hồi fallback localize missing media asset diagnostics 404 luồng f">
                    <span>🔍 Chẩn Đoán Lỗi Ảnh & Phục Hồi Asset</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/assets/diagnostics</span>
                </a>
                <a href="{{ route('admin.paper_scans.index') }}" class="mayhen_admin_cmd_item" data-search="quét thiệp giấy ocr ai vision trích xuất dữ liệu thiệp cưới truyền thống paper scan">
                    <span>📄 Đài Giám Sát Quét Thiệp Giấy AI OCR</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/paper-scans</span>
                </a>
                <a href="{{ route('admin.orders.index') }}" class="mayhen_admin_cmd_item" data-search="đơn hàng doanh thu thanh toán sepay vietqr orders">
                    <span>💰 Đơn Hàng & Doanh Thu</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/orders</span>
                </a>
                <a href="{{ route('admin.shop.index') }}" class="mayhen_admin_cmd_item" data-search="shop cửa hàng bán hàng phụ kiện cưới shopee affiliate sản phẩm hoa hồng">
                    <span>🛍️ Quản Trị Shop Phụ Kiện Cưới Affiliate</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/shop</span>
                </a>
                <a href="{{ route('admin.shop.products.create') }}" class="mayhen_admin_cmd_item" data-search="thêm sản phẩm shop mới đăng bán phụ kiện cưới shopee affiliate">
                    <span>➕ Thêm Sản Phẩm Shop Affiliate Mới</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/shop/products/create</span>
                </a>
                <a href="{{ route('admin.shop.categories.index') }}" class="mayhen_admin_cmd_item" data-search="danh mục shop cửa hàng phụ kiện cưới sính lễ">
                    <span>🗂️ Quản Lý Danh Mục Shop Cưới</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/shop/categories</span>
                </a>
                <a href="{{ route('admin.renewals.index') }}" class="mayhen_admin_cmd_item" data-search="gia hạn hết hạn thiệp cưới renewals grace period expiration lưu trữ ân hạn">
                    <span>⏳ Gia Hạn & Hết Hạn Thiệp Cưới (Grace Period)</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/renewals</span>
                </a>
                <a href="{{ route('admin.invoices.index') }}" class="mayhen_admin_cmd_item" data-search="hóa đơn điện tử phiếu thu vat invoices chứng từ tài chính billing e-receipt">
                    <span>🧾 Hóa Đơn Điện Tử & Phiếu Thu VAT</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/invoices</span>
                </a>
                <a href="{{ route('admin.refunds.index') }}" class="mayhen_admin_cmd_item" data-search="hoàn tiền khiếu nại tranh chấp trả lại tiền refund disputes hủy đơn chi trả">
                    <span>🔄 Sổ Hoàn Tiền & Xử Lý Khiếu Nại</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/orders/refunds</span>
                </a>
                <a href="{{ route('admin.plans.index') }}" class="mayhen_admin_cmd_item" data-search="gói cước bảng giá plans subscription pricing đăng ký gói">
                    <span>📦 Gói Cước & Đăng Ký</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/plans</span>
                </a>
                <a href="{{ route('admin.coupons.index') }}" class="mayhen_admin_cmd_item" data-search="mã giảm giá ưu đãi coupons khuyến mãi promotion voucher discount">
                    <span>🎟️ Mã Giảm Giá & Khuyến Mãi</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/coupons</span>
                </a>
                <a href="{{ route('admin.orders.webhooks') }}" class="mayhen_admin_cmd_item" data-search="webhook sepay tinopay vietqr đối soát thanh toán giao dịch">
                    <span>⚡ Nhật Ký Webhook SePay / TinoPay</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/orders/webhooks/audit</span>
                </a>
                <a href="{{ route('admin.wishes.index') }}" class="mayhen_admin_cmd_item" data-search="lời chúc sổ lưu bút guestbook kiểm duyệt">
                    <span>✍️ Kiểm Duyệt Lời Chúc Mừng</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/wishes</span>
                </a>
                <a href="{{ route('admin.guest_photos.index') }}" class="mayhen_admin_cmd_item" data-search="ảnh khách gửi khoảnh khắc live slideshow tường ảnh photo gallery led tiệc cưới guest photos">
                    <span>📸 Ảnh Khách Gửi & Trình Chiếu Live LED</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/guest-photos</span>
                </a>
                <a href="{{ route('admin.wishes.rsvps') }}" class="mayhen_admin_cmd_item" data-search="rsvp khách mời xác nhận tham dự attendance">
                    <span>📋 Giám Sát Phản Hồi RSVP</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/wishes/rsvps</span>
                </a>
                <a href="{{ route('admin.gifts.index') }}" class="mayhen_admin_cmd_item" data-search="sổ mừng cưới quà mừng phong bì tiền mặt vietqr ngân hàng gift ledger shugi-bukuro quà tặng">
                    <span>🧧 Sổ Mừng Cưới & Quản Lý Quà Tặng</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/gifts</span>
                </a>
                <a href="{{ route('admin.guests.index') }}" class="mayhen_admin_cmd_item" data-search="khách mời điểm danh check-in ngày cưới seating bàn tiệc guests">
                    <span>🎟️ Khách Mời & Điểm Danh Ngày Cưới</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/guests</span>
                </a>
                <a href="{{ route('admin.guests.checkin.index') }}" class="mayhen_admin_cmd_item" data-search="trạm điểm danh live check-in scanner qr code đón khách timeline ngày cưới walk-in">
                    <span>⚡ Trạm Điểm Danh Live & Giám Sát Luồng Khách</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/guests/checkin</span>
                </a>
                <a href="{{ route('admin.guests.seating.index') }}" class="mayhen_admin_cmd_item" data-search="sơ đồ bàn tiệc chỗ ngồi seating plan capacity guardian quá tải xếp bàn sảnh">
                    <span>🪑 Sơ Đồ Bàn Tiệc & Điều Phối Chỗ Ngồi</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/guests/seating</span>
                </a>
                <a href="{{ route('admin.keepsakes.index') }}" class="mayhen_admin_cmd_item" data-search="kỷ niệm hậu sự kiện lưu trữ hộp thư thời gian time capsule keepsake archive hậu hôn lễ wrap-up">
                    <span>⏳ Lưu Trữ Kỷ Niệm & Hậu Sự Kiện</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/keepsakes</span>
                </a>
                <a href="{{ route('admin.reschedule.index') }}" class="mayhen_admin_cmd_item" data-search="dời lịch cưới đổi ngày cưới tái xác nhận rsvp đính chính reschedule postpone wedding date">
                    <span>📅 Dời Lịch Cưới & Tái Xác Nhận RSVP</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/reschedule</span>
                </a>
                <a href="{{ route('admin.guests.import.index') }}" class="mayhen_admin_cmd_item" data-search="nhập khách hàng loạt batch import csv excel sđt 4 bước">
                    <span>📥 Nhập Khách Mời Hàng Loạt (Batch 4 Bước)</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/guests/import</span>
                </a>
                <a href="{{ route('admin.guests.rescue') }}" class="mayhen_admin_cmd_item" data-search="rescue cockpit ngày cưới sự cố xếp bàn khẩn cấp overcapacity bàn dự phòng walk-in">
                    <span>🚨 Rescue Cockpit Ngày Cưới (Sự Cố & Bàn Dự Phòng)</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/guests/rescue</span>
                </a>
                <a href="{{ route('admin.users.index') }}" class="mayhen_admin_cmd_item" data-search="người dùng tài khoản khách hàng users">
                    <span>👥 Quản Lý Người Dùng & Khách Hàng</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/users</span>
                </a>
                <a href="{{ route('admin.rbac.index') }}" class="mayhen_admin_cmd_item" data-search="phân quyền ma trận rbac nhân sự vai trò bàn giao role permission staff matrix">
                    <span>🛡️ Ma Trận Phân Quyền & Bàn Giao Vai Trò Vận Hành</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/rbac</span>
                </a>
                <a href="{{ route('admin.support.index') }}" class="mayhen_admin_cmd_item" data-search="trung tâm hỗ trợ support tickets khiếu nại báo lỗi trợ giúp khách hàng">
                    <span>🎧 Trung Tâm Hỗ Trợ Khách Hàng (Tickets)</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/support</span>
                </a>
                <a href="{{ route('admin.support.canned.index') }}" class="mayhen_admin_cmd_item" data-search="mẫu phản hồi nhanh macro cskh canned responses câu trả lời nhanh trợ giúp">
                    <span>📝 Mẫu Phản Hồi Nhanh & Macro CSKH</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/support/canned-responses</span>
                </a>
                <a href="{{ route('admin.campaigns.automation.index') }}" class="mayhen_admin_cmd_item" data-search="tự động hóa vòng đời ngày cưới drip campaigns lifecycle automation d-day reminder zalo sms email">
                    <span>⏱️ Tự Động Hóa Vòng Đời Cưới (Drip Campaigns)</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/campaigns/automation</span>
                </a>
                <a href="{{ route('admin.contacts.index') }}" class="mayhen_admin_cmd_item" data-search="liên hệ báo giá đặt hẹn showroom in thiệp contacts leads tư vấn">
                    <span>📬 Yêu Cầu Liên Hệ & Báo Giá (Leads)</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/contacts</span>
                </a>
                <a href="{{ route('admin.reviews.index') }}" class="mayhen_admin_cmd_item" data-search="đánh giá cảm nhận khách hàng reviews feedback sao csat kiểm duyệt">
                    <span>⭐ Đánh Giá & Cảm Nhận Khách Hàng (Reviews)</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/reviews</span>
                </a>
                <a href="{{ route('admin.partners.index') }}" class="mayhen_admin_cmd_item" data-search="đối tác studio wedding planner b2b agency mạng lưới hoa hồng commissions chiết khấu">
                    <span>🤝 Mạng Lưới Đối Tác & Studio (B2B)</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/partners</span>
                </a>
                <a href="{{ route('admin.partners.commissions') }}" class="mayhen_admin_cmd_item" data-search="quyết toán hoa hồng đối tác chi trả đối soát payout commissions bank">
                    <span>💳 Quyết Toán Hoa Hồng Đối Tác</span>
                    <span class="mayhen_admin_cmd_item_meta">/admin/partners/commissions</span>
                </a>
                @if (Auth::user()?->isSuperAdmin())
                    <a href="{{ route('admin.settings.platform') }}" class="mayhen_admin_cmd_item" data-search="thiết lập cấu hình nền tảng an toàn chẩn đoán kết nối safe platform settings mail storage payment security">
                        <span>⚙️ Thiết Lập Nền Tảng (Safe Config & Test)</span>
                        <span class="mayhen_admin_cmd_item_meta">/admin/settings/platform</span>
                    </a>
                    <a href="{{ route('admin.settings.banking') }}" class="mayhen_admin_cmd_item" data-search="ngân hàng vietqr sepay tinopay tài khoản thụ hưởng banking va hạn mức bảo trì">
                        <span>🏦 Ngân Hàng, SePay &amp; TinoPay</span>
                        <span class="mayhen_admin_cmd_item_meta">/admin/settings/banking</span>
                    </a>
                    <a href="{{ route('admin.settings.storage') }}" class="mayhen_admin_cmd_item" data-search="thanh tra bộ nhớ lưu trữ storage media inspector">
                        <span>💾 Thanh Tra Bộ Nhớ Lưu Trữ</span>
                        <span class="mayhen_admin_cmd_item_meta">/admin/settings/storage</span>
                    </a>
                    <a href="{{ route('admin.settings.backups.index') }}" class="mayhen_admin_cmd_item" data-search="sao lưu khôi phục thảm họa backup restore database snapshot ops-01">
                        <span>📦 Sao Lưu & Khôi Phục (Backup Vault)</span>
                        <span class="mayhen_admin_cmd_item_meta">/admin/settings/backups</span>
                    </a>
                    <a href="{{ route('admin.settings.developer.index') }}" class="mayhen_admin_cmd_item" data-search="khóa api webhooks developer webhook token tích hợp đối tác api keys scopes secret">
                        <span>🔑 Khóa API & Webhooks Ngoại Vi</span>
                        <span class="mayhen_admin_cmd_item_meta">/admin/settings/developer-integrations</span>
                    </a>
                    <a href="{{ route('admin.settings.security.index') }}" class="mayhen_admin_cmd_item" data-search="an ninh bảo mật firewall rate limits sổ đen ip blacklist whitelist brute force tấn công">
                        <span>🛡️ An Ninh Mạng & Rate Limits (Firewall)</span>
                        <span class="mayhen_admin_cmd_item_meta">/admin/settings/security</span>
                    </a>
                    <a href="{{ route('admin.settings.flags.index') }}" class="mayhen_admin_cmd_item" data-search="cờ tính năng feature flags rollout kill switch safe release cầu dao khẩn cấp thử nghiệm">
                        <span>🚩 Cờ Tính Năng & Safe Rollout (Kill-Switch)</span>
                        <span class="mayhen_admin_cmd_item_meta">/admin/settings/flags</span>
                    </a>
                    <a href="{{ route('admin.settings.notifications.index') }}" class="mayhen_admin_cmd_item" data-search="cổng tin nhắn zalo zns sms brandname viễn thông esms speedsms gateway kiểm thử">
                        <span>💬 Cổng Tin Nhắn SMS & Zalo ZNS</span>
                        <span class="mayhen_admin_cmd_item_meta">/admin/settings/notifications</span>
                    </a>
                    <a href="{{ route('admin.settings.domains.index') }}" class="mayhen_admin_cmd_item" data-search="tên miền riêng subdomain custom domains định tuyến dns cname ssl https liên kết thiệp cưới">
                        <span>🌐 Tên Miền Riêng & Định Tuyến DNS</span>
                        <span class="mayhen_admin_cmd_item_meta">/admin/settings/domains</span>
                    </a>
                    <a href="{{ route('admin.settings.seo') }}" class="mayhen_admin_cmd_item" data-search="thanh tra seo sitemap xml google robots meta search index">
                        <span>🌐 Thanh Tra SEO & Sitemap XML</span>
                        <span class="mayhen_admin_cmd_item_meta">/admin/settings/seo</span>
                    </a>
                    <a href="{{ route('admin.settings.audit_logs') }}" class="mayhen_admin_cmd_item" data-search="nhật ký kiểm toán audit logs trail lịch sử thao tác">
                        <span>📜 Nhật Ký Quản Trị (Audit Logs)</span>
                        <span class="mayhen_admin_cmd_item_meta">/admin/settings/audit-logs</span>
                    </a>
                    <a href="{{ route('admin.jobs.index') }}" class="mayhen_admin_cmd_item" data-search="hàng đợi failed jobs queue worker tác vụ nền lỗi retry">
                        <span>⚙️ Giám Sát Hàng Đợi (Queue & Jobs)</span>
                        <span class="mayhen_admin_cmd_item_meta">/admin/system/jobs</span>
                    </a>
                    <a href="{{ route('admin.system.acceptance.index') }}" class="mayhen_admin_cmd_item" data-search="kiểm định chất lượng ma trận nghiệm thu acceptance qa matrix audit prd v3 tiêu chí chuẩn hóa">
                        <span>🎯 Kiểm Định Chất Lượng & Ma Trận Nghiệm Thu</span>
                        <span class="mayhen_admin_cmd_item_meta">/admin/system/acceptance</span>
                    </a>
                    <a href="{{ route('admin.system.health.index') }}" class="mayhen_admin_cmd_item" data-search="trạng thái dịch vụ sức khỏe hạ tầng error logs laravel nhật ký lỗi system health metrics">
                        <span>🩺 Trạng Thái Dịch Vụ & Nhật Ký Lỗi</span>
                        <span class="mayhen_admin_cmd_item_meta">/admin/system/health</span>
                    </a>
                    <a href="{{ route('admin.resilience.index') }}" class="mayhen_admin_cmd_item" data-search="resilience sức chống chịu tải cao concurrency chaos webhook burst snapshot sha256">
                        <span>🛡️ Sức Chống Chịu & Tải Cao (Resilience)</span>
                        <span class="mayhen_admin_cmd_item_meta">/admin/resilience</span>
                    </a>
                @endif
                <a href="{{ route('home') }}" class="mayhen_admin_cmd_item" target="_blank" data-search="trang chủ website khách hàng landing home">
                    <span>🌐 Xem Trang Khách Hàng (Website) &nearr;</span>
                    <span class="mayhen_admin_cmd_item_meta">mayhen.vn</span>
                </a>
            </div>
            <div class="mayhen_admin_cmd_footer">
                <span>Dùng phím <kbd class="mayhen_admin_kbd">&uarr;</kbd> <kbd class="mayhen_admin_kbd">&darr;</kbd> để chọn &bull; <kbd class="mayhen_admin_kbd">Enter</kbd> để mở</span>
                <span>ESC để đóng</span>
            </div>
        </div>
    </div>

    <!-- Unsaved Changes Guard Modal (Custom Styled Global Admin Guard) -->
    <div id="mayhen_admin_unsaved_modal" class="mayhen_admin_unsaved_modal" hidden role="dialog" aria-modal="true" aria-labelledby="mayhen_admin_unsaved_title">
        <div class="mayhen_admin_unsaved_backdrop" data-unsaved-stay></div>
        <div class="mayhen_admin_unsaved_dialog">
            <div class="mayhen_admin_unsaved_icon_wrap" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                    <line x1="12" y1="9" x2="12" y2="13"></line>
                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                </svg>
            </div>
            <h3 id="mayhen_admin_unsaved_title" class="mayhen_admin_unsaved_title">Bạn có thay đổi chưa được lưu!</h3>
            <p id="mayhen_admin_unsaved_desc" class="mayhen_admin_unsaved_desc">
                Nội dung bạn vừa chỉnh sửa trên trang này vẫn chưa được lưu lại. Nếu rời đi hoặc tải lại trang ngay bây giờ, toàn bộ phần chỉnh sửa sẽ bị mất.
            </p>
            <div id="mayhen_admin_unsaved_target_box" class="mayhen_admin_unsaved_target_box" hidden>
                <span class="mayhen_admin_unsaved_target_label">Thao tác đang chờ:</span>
                <strong id="mayhen_admin_unsaved_target_text"></strong>
            </div>
            <div class="mayhen_admin_unsaved_actions">
                <button type="button" class="mayhen_admin_unsaved_btn mayhen_admin_unsaved_btn_stay" id="mayhen_admin_unsaved_stay_btn" data-unsaved-stay>
                    Ở lại tiếp tục sửa
                </button>
                <button type="button" class="mayhen_admin_unsaved_btn mayhen_admin_unsaved_btn_save" id="mayhen_admin_unsaved_save_btn">
                    ✓ Lưu thay đổi ngay
                </button>
                <button type="button" class="mayhen_admin_unsaved_btn mayhen_admin_unsaved_btn_leave" id="mayhen_admin_unsaved_leave_btn">
                    Vẫn rời trang (Bỏ thay đổi)
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile Admin Bottom Navigation Bar (Only visible <= 991px) -->
    @php
        $mobilePendingOrders = (int) (($adminMenuCounts['pending_orders'] ?? 0));
        $mobileInboxCount = (int) (($adminMenuCounts['inbox'] ?? 0));
    @endphp
    <nav id="mayhen_admin_mobile_nav" class="mayhen_admin_mobile_nav" aria-label="Điều hướng nhanh quản trị di động">
        <a href="{{ route('admin.dashboard') }}" class="mayhen_admin_mobile_nav_item {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="3" width="7" height="9" rx="1"></rect>
                <rect x="14" y="3" width="7" height="5" rx="1"></rect>
                <rect x="14" y="12" width="7" height="9" rx="1"></rect>
                <rect x="3" y="16" width="7" height="5" rx="1"></rect>
            </svg>
            <span>Tổng quan</span>
        </a>

        <a href="{{ route('admin.orders.index') }}" class="mayhen_admin_mobile_nav_item {{ request()->routeIs('admin.orders.*', 'admin.reconciliations.*', 'admin.refunds.*') ? 'is-active' : '' }}">
            <span class="mayhen_admin_mobile_nav_icon_wrap">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                    <line x1="2" y1="10" x2="22" y2="10"></line>
                </svg>
                @if ($mobilePendingOrders > 0)
                    <span class="mayhen_admin_mobile_nav_dot">{{ $mobilePendingOrders > 99 ? '99+' : $mobilePendingOrders }}</span>
                @endif
            </span>
            <span>Đơn hàng</span>
        </a>

        <button type="button" class="mayhen_admin_mobile_nav_item mayhen_admin_mobile_nav_item--quick" id="mayhen_admin_mobile_quick_trigger" aria-haspopup="dialog" aria-expanded="false">
            <span class="mayhen_admin_mobile_quick_fab" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
                </svg>
            </span>
            <span>Nhanh</span>
        </button>

        <a href="{{ route('admin.shop.index') }}" class="mayhen_admin_mobile_nav_item {{ request()->routeIs('admin.shop.*') ? 'is-active' : '' }}">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <path d="M16 10a4 4 0 0 1-8 0"></path>
            </svg>
            <span>Shop</span>
        </a>

        <button type="button" class="mayhen_admin_mobile_nav_item" data-mayhen-mobile-menu-trigger aria-label="Mở toàn bộ menu quản trị">
            <span class="mayhen_admin_mobile_nav_icon_wrap">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <line x1="3" y1="12" x2="21" y2="12"></line>
                    <line x1="3" y1="18" x2="21" y2="18"></line>
                </svg>
                @if ($mobileInboxCount > 0)
                    <span class="mayhen_admin_mobile_nav_dot">{{ $mobileInboxCount > 99 ? '99+' : $mobileInboxCount }}</span>
                @endif
            </span>
            <span>Menu</span>
        </button>
    </nav>

    <!-- Mobile Quick-Actions Bottom Sheet (Tất cả nút thao tác nhanh gom gọn 1 chạm) -->
    <div id="mayhen_admin_quick_sheet" class="mayhen_admin_mobile_sheet" hidden role="dialog" aria-modal="true" aria-labelledby="mayhen_admin_quick_sheet_title">
        <div class="mayhen_admin_mobile_sheet_backdrop" data-close-mobile-sheet></div>
        <div class="mayhen_admin_mobile_sheet_panel">
            <div class="mayhen_admin_mobile_sheet_handle" aria-hidden="true"></div>
            <div class="mayhen_admin_mobile_sheet_head">
                <strong id="mayhen_admin_quick_sheet_title">Thao Tác Nhanh Quản Trị</strong>
                <button type="button" class="mayhen_admin_mobile_sheet_close" data-close-mobile-sheet aria-label="Đóng">&times;</button>
            </div>
            <div class="mayhen_admin_quick_sheet_grid">
                <a href="{{ route('admin.shop.products.create') }}" class="mayhen_admin_quick_sheet_tile mayhen_admin_quick_sheet_tile--primary">
                    <span class="mayhen_admin_quick_sheet_icon">+</span>
                    <span>Thêm SP Shop</span>
                </a>
                <a href="{{ route('admin.blog.create') }}" class="mayhen_admin_quick_sheet_tile mayhen_admin_quick_sheet_tile--primary">
                    <span class="mayhen_admin_quick_sheet_icon">✎</span>
                    <span>Viết Bài Blog</span>
                </a>
                <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="mayhen_admin_quick_sheet_tile">
                    <span class="mayhen_admin_quick_sheet_icon">₫</span>
                    <span>Đơn Chờ Duyệt</span>
                </a>
                <a href="{{ route('admin.intelligence.inbox') }}" class="mayhen_admin_quick_sheet_tile">
                    <span class="mayhen_admin_quick_sheet_icon">📥</span>
                    <span>Hộp Thư Tác Vụ</span>
                </a>
                <a href="{{ route('admin.invitations.index') }}" class="mayhen_admin_quick_sheet_tile">
                    <span class="mayhen_admin_quick_sheet_icon">💌</span>
                    <span>Thiệp Khách</span>
                </a>
                <a href="{{ route('admin.users.index') }}" class="mayhen_admin_quick_sheet_tile">
                    <span class="mayhen_admin_quick_sheet_icon">👥</span>
                    <span>Người Dùng</span>
                </a>
                <a href="{{ route('admin.community.index') }}" class="mayhen_admin_quick_sheet_tile">
                    <span class="mayhen_admin_quick_sheet_icon">✦</span>
                    <span>Cộng Đồng</span>
                </a>
                @if (Auth::user()?->isSuperAdmin())
                    <a href="{{ route('admin.settings.banking') }}" class="mayhen_admin_quick_sheet_tile">
                        <span class="mayhen_admin_quick_sheet_icon">🏦</span>
                        <span>SePay / TinoPay</span>
                    </a>
                @endif
                <button type="button" class="mayhen_admin_quick_sheet_tile" data-open-command-palette>
                    <span class="mayhen_admin_quick_sheet_icon">⌕</span>
                    <span>Tìm Mọi Trang</span>
                </button>
                <a href="{{ route('admin.docs.index') }}" target="_blank" rel="noopener" class="mayhen_admin_quick_sheet_tile">
                    <span class="mayhen_admin_quick_sheet_icon">📖</span>
                    <span>Sổ Tay SOP</span>
                </a>
                <a href="{{ route('home') }}" target="_blank" rel="noopener" class="mayhen_admin_quick_sheet_tile">
                    <span class="mayhen_admin_quick_sheet_icon">↗</span>
                    <span>Xem Web Khách</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Reusable Mobile Overflow Action Sheet (Cho cụm nút "⋯ Thêm" tự động gom gọn trên từng trang) -->
    <div id="mayhen_admin_more_sheet" class="mayhen_admin_mobile_sheet" hidden role="dialog" aria-modal="true" aria-labelledby="mayhen_admin_more_sheet_title">
        <div class="mayhen_admin_mobile_sheet_backdrop" data-close-more-sheet></div>
        <div class="mayhen_admin_mobile_sheet_panel">
            <div class="mayhen_admin_mobile_sheet_handle" aria-hidden="true"></div>
            <div class="mayhen_admin_mobile_sheet_head">
                <strong id="mayhen_admin_more_sheet_title">Tác Vụ Khác</strong>
                <button type="button" class="mayhen_admin_mobile_sheet_close" data-close-more-sheet aria-label="Đóng">&times;</button>
            </div>
            <div id="mayhen_admin_more_sheet_list" class="mayhen_admin_more_sheet_list"></div>
        </div>
    </div>

    <!-- SlimSelect Local + Core Vanilla Native JS -->
    <script src="{{ asset_v('assets/admin/vendor/slimselect/slimselect.min.js') }}"></script>
    <script type="module" src="{{ asset_v('assets/admin/js/common/admin-core.js') }}"></script>
    @stack('scripts')
</body>
</html>
