@php
    $staffUser = Auth::user();
    $staffBrandName = \App\Models\PlatformSetting::getBrandName();
    $staffBrandUpper = \App\Models\PlatformSetting::getBrandNameUpper();
    $staffMonogram = mb_strtoupper(mb_substr(trim($staffBrandName), 0, 1, 'UTF-8'), 'UTF-8') ?: 'M';

    $navService = app(\App\Services\Staff\StaffNavigationService::class);
    $staffRoleMeta = $navService->getRoleMeta($staffUser);
    $staffCounts = $navService->getPendingCounts($staffUser);
    $staffSections = $navService->getSidebarSections($staffUser, $staffCounts);
    $staffBottomNav = $navService->getMobileBottomNav($staffUser, $staffCounts);
    $staffSearchItems = $navService->flattenSearchItems($staffSections);
    $staffPageTitle = trim((string) $__env->yieldContent('page_title', $__env->yieldContent('title', 'Việc Hôm Nay')));
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Cổng Nhân Viên') | {{ $staffBrandName }} Staff</title>
    @include('client.components.favicon')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset_v('assets/staff/css/common/base.css') }}">
    <link rel="stylesheet" href="{{ asset_v('assets/staff/css/common/layout.css') }}">
    @stack('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/staff/css/common/mobile.css') }}">
</head>
<body>
    <div class="mayhen_staff_layout">
        <div class="mayhen_staff_backdrop" aria-hidden="true"></div>

        <!-- Dynamic Role-Scoped Staff Sidebar -->
        <aside class="mayhen_staff_sidebar" aria-label="Menu Cổng Nhân Viên">
            <a href="{{ route('staff.dashboard') }}" class="mayhen_staff_sidebar_brand">
                <div class="mayhen_staff_logo_mark">{{ $staffMonogram }}</div>
                <div class="mayhen_staff_brand_text">
                    <span class="mayhen_staff_brand_title">{{ $staffBrandUpper }}</span>
                    <span class="mayhen_staff_brand_sub">Staff Portal</span>
                </div>
            </a>

            <div class="mayhen_staff_role_strip">
                <span class="mayhen_staff_role_pill" style="background: {{ $staffRoleMeta['bg_color'] }}; color: {{ $staffRoleMeta['badge_color'] }};">
                    ● {{ $staffRoleMeta['short_label'] }}
                </span>
                <span style="font-size: 0.68rem; color: #64748B;">An toàn · Đúng quyền</span>
            </div>

            <!-- Mobile Sidebar Instant Filter -->
            <div class="mayhen_staff_sidebar_search">
                @include('staff.partials.icon', ['name' => 'search', 'size' => 14])
                <input type="search" id="mayhen_staff_sidebar_filter" class="mayhen_staff_sidebar_search_input" placeholder="Tìm nhanh mục công việc..." autocomplete="off">
            </div>

            <nav class="mayhen_staff_nav_menu">
                @foreach ($staffSections as $section)
                    <div class="mayhen_staff_menu_section">{{ $section['section'] }}</div>
                    @foreach ($section['items'] as $item)
                        <a href="{{ route($item['route']) }}" class="mayhen_staff_nav_link {{ request()->routeIs($item['active']) ? 'is-active' : '' }}">
                            <span class="mayhen_staff_nav_icon">
                                @include('staff.partials.icon', ['name' => $item['icon'], 'size' => 17])
                            </span>
                            <span class="mayhen_staff_nav_label">{{ $item['label'] }}</span>
                            @if (! empty($item['badge']))
                                <span class="mayhen_staff_nav_badge {{ ! empty($item['badge_urgent']) ? 'mayhen_staff_nav_badge--urgent' : '' }}">
                                    {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}
                                </span>
                            @endif
                        </a>
                    @endforeach
                @endforeach
            </nav>

            <div class="mayhen_staff_sidebar_footer">
                @if ($staffUser->canAccessAdminPanel())
                    <a href="{{ route('admin.dashboard') }}" class="mayhen_staff_sidebar_switch_link">
                        Quay Lại Phòng Admin &nearr;
                    </a>
                @endif
                <a href="{{ route('home') }}" target="_blank" rel="noopener" class="mayhen_staff_sidebar_switch_link">
                    Xem Trang Khách &nearr;
                </a>
            </div>
        </aside>

        <!-- Main Workspace -->
        <div class="mayhen_staff_main">
            <header class="mayhen_staff_topbar">
                <div class="mayhen_staff_topbar_left">
                    <button type="button" class="mayhen_staff_sidebar_toggle" aria-label="Bật tắt menu">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="16" rx="2"></rect>
                            <line x1="9" y1="4" x2="9" y2="20"></line>
                        </svg>
                    </button>
                    <span class="mayhen_staff_topbar_title">{{ $staffPageTitle }}</span>
                </div>

                <div class="mayhen_staff_topbar_right">
                    <button type="button" class="mayhen_staff_cmd_trigger" id="mayhen_staff_cmd_trigger" aria-label="Tìm trang nhanh">
                        @include('staff.partials.icon', ['name' => 'search', 'size' => 15])
                        <span class="mayhen_staff_cmd_trigger_text">Tìm nhanh...</span>
                        <kbd class="mayhen_staff_kbd">Ctrl K</kbd>
                    </button>

                    <div class="mayhen_staff_user_wrap">
                        <button type="button" class="mayhen_staff_user_pill" aria-label="Tài khoản nhân viên">
                            <span class="mayhen_staff_user_avatar">
                                @if ($staffUser->avatar_url)
                                    <img src="{{ $staffUser->avatar_url }}" alt="{{ $staffUser->name }}" width="30" height="30" referrerpolicy="no-referrer">
                                @else
                                    {{ mb_strtoupper(mb_substr($staffUser->name ?? 'N', 0, 1, 'UTF-8'), 'UTF-8') }}
                                @endif
                            </span>
                            <span class="mayhen_staff_user_meta">
                                <span class="mayhen_staff_user_name">{{ $staffUser->name }}</span>
                                <span class="mayhen_staff_user_role">{{ $staffRoleMeta['short_label'] }}</span>
                            </span>
                        </button>

                        <div class="mayhen_staff_user_dropdown" role="menu">
                            <div class="mayhen_staff_user_dropdown_head">
                                <strong>{{ $staffUser->name }}</strong>
                                <span>{{ $staffUser->email }}</span><br>
                                <span style="color: {{ $staffRoleMeta['badge_color'] }}; font-weight: 600;">{{ $staffUser->role_label }}</span>
                            </div>
                            <a href="{{ route('staff.profile') }}" class="mayhen_staff_user_dropdown_item">Hồ Sơ &amp; Quyền Của Tôi</a>
                            <a href="{{ route('two_factor.setup') }}" class="mayhen_staff_user_dropdown_item">Xác Thực 2 Lớp</a>
                            <a href="{{ route('staff.sop') }}" class="mayhen_staff_user_dropdown_item">Sổ Tay Quy Trình (SOP)</a>
                            @if ($staffUser->canAccessAdminPanel())
                                <a href="{{ route('admin.dashboard') }}" class="mayhen_staff_user_dropdown_item">Phòng Quản Trị (/admin) &nearr;</a>
                            @endif
                            <form action="{{ route('staff.logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="mayhen_staff_user_dropdown_item mayhen_staff_user_dropdown_item--danger">
                                    Đăng Xuất An Toàn
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="mayhen_staff_content">
                @if (session('success'))
                    <div class="mayhen_staff_alert mayhen_staff_alert--success" role="alert">{{ session('success') }}</div>
                @endif

                @if (session('error'))
                    <div class="mayhen_staff_alert mayhen_staff_alert--danger" role="alert">{{ session('error') }}</div>
                @endif

                @if ($errors->any())
                    <div class="mayhen_staff_alert mayhen_staff_alert--danger" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <!-- Role-Scoped Command Palette -->
    <div class="mayhen_staff_cmd_palette" id="mayhen_staff_cmd_palette" role="dialog" aria-modal="true" aria-label="Tìm nhanh tính năng">
        <div class="mayhen_staff_cmd_dialog">
            <div class="mayhen_staff_cmd_head">
                @include('staff.partials.icon', ['name' => 'search', 'size' => 16])
                <input type="text" id="mayhen_staff_cmd_input" class="mayhen_staff_cmd_input" placeholder="Gõ tên mục công việc cần mở..." autocomplete="off">
            </div>
            <div class="mayhen_staff_cmd_list" id="mayhen_staff_cmd_list">
                @foreach ($staffSearchItems as $sItem)
                    <a href="{{ route($sItem['route']) }}" class="mayhen_staff_cmd_item" data-search="{{ $sItem['label'] }} {{ $sItem['section'] }} {{ $sItem['keywords'] }}">
                        <span>{{ $sItem['label'] }}</span>
                        <span class="mayhen_staff_cmd_meta">{{ $sItem['section'] }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Dynamic 5-Button Mobile Bottom Navigation Bar -->
    <nav class="mayhen_staff_mobile_nav" aria-label="Điều hướng nhanh di động">
        @foreach ($staffBottomNav as $slot)
            @if (! empty($slot['is_menu_trigger']))
                <button type="button" class="mayhen_staff_mobile_nav_item" data-staff-menu-trigger aria-label="Mở menu">
                    <span class="mayhen_staff_mobile_nav_icon_wrap">
                        @include('staff.partials.icon', ['name' => 'menu', 'size' => 20])
                    </span>
                    <span>{{ $slot['label'] }}</span>
                </button>
            @elseif (! empty($slot['is_quick_trigger']))
                <button type="button" class="mayhen_staff_mobile_nav_item mayhen_staff_mobile_nav_item--primary" data-staff-quick-trigger aria-label="Thao tác nhanh">
                    <span class="mayhen_staff_mobile_fab">
                        @include('staff.partials.icon', ['name' => $slot['icon'], 'size' => 20])
                    </span>
                    <span>{{ $slot['label'] }}</span>
                </button>
            @else
                <a href="{{ route($slot['route']) }}" class="mayhen_staff_mobile_nav_item {{ ! empty($slot['primary']) ? 'mayhen_staff_mobile_nav_item--primary' : '' }} {{ ! empty($slot['active']) && request()->routeIs($slot['active']) ? 'is-active' : '' }}">
                    @if (! empty($slot['primary']))
                        <span class="mayhen_staff_mobile_fab">
                            @include('staff.partials.icon', ['name' => $slot['icon'], 'size' => 20])
                        </span>
                    @else
                        <span class="mayhen_staff_mobile_nav_icon_wrap">
                            @include('staff.partials.icon', ['name' => $slot['icon'], 'size' => 20])
                            @if (! empty($slot['badge']))
                                <span class="mayhen_staff_mobile_nav_dot">{{ $slot['badge'] > 99 ? '99+' : $slot['badge'] }}</span>
                            @endif
                        </span>
                    @endif
                    <span>{{ $slot['label'] }}</span>
                </a>
            @endif
        @endforeach
    </nav>

    <!-- Mobile Quick Sheet (for Manager / Quick Hub) -->
    <div id="mayhen_staff_quick_sheet" class="mayhen_staff_sheet" hidden role="dialog" aria-modal="true">
        <div class="mayhen_staff_sheet_backdrop" data-staff-close-sheet></div>
        <div class="mayhen_staff_sheet_panel">
            <div class="mayhen_staff_sheet_handle"></div>
            <div class="mayhen_staff_sheet_head">
                <strong>Lối Tắt Công Việc</strong>
                <button type="button" class="mayhen_staff_sheet_close" data-staff-close-sheet aria-label="Đóng">&times;</button>
            </div>
            <div class="mayhen_staff_quick_grid">
                @foreach (array_slice($staffSearchItems, 0, 8) as $qItem)
                    <a href="{{ route($qItem['route']) }}" class="mayhen_staff_quick_tile">
                        <span>{{ $qItem['label'] }}</span>
                    </a>
                @endforeach
                <button type="button" class="mayhen_staff_quick_tile" data-staff-open-cmd>
                    <span>Tìm Nhanh</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Reusable Overflow Action Sheet -->
    <div id="mayhen_staff_more_sheet" class="mayhen_staff_sheet" hidden role="dialog" aria-modal="true">
        <div class="mayhen_staff_sheet_backdrop" data-staff-close-sheet></div>
        <div class="mayhen_staff_sheet_panel">
            <div class="mayhen_staff_sheet_handle"></div>
            <div class="mayhen_staff_sheet_head">
                <strong>Tác Vụ Khác</strong>
                <button type="button" class="mayhen_staff_sheet_close" data-staff-close-sheet aria-label="Đóng">&times;</button>
            </div>
            <div id="mayhen_staff_more_list" class="mayhen_staff_more_list"></div>
        </div>
    </div>

    <script type="module" src="{{ asset_v('assets/staff/js/common/staff-core.js') }}"></script>
    @stack('scripts')
</body>
</html>
