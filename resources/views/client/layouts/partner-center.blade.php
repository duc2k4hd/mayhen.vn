<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Partner Center') — {{ \App\Models\PlatformSetting::getBrandName() }}</title>
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/partner-center.css') }}">
</head>
<body class="mayhen_pc_body">
@php
    $pcCtx = $ctx ?? request()->attributes->get('partner_context');
    $pcShop = $shop ?? ($pcCtx['shop'] ?? null);
    $pcPerms = $pcCtx['permissions'] ?? [];
    $pcIsOwner = (bool) ($pcCtx['is_owner'] ?? false);
    $can = static function (string $perm) use ($pcIsOwner, $pcPerms): bool {
        if ($perm === 'owner_only') return $pcIsOwner;
        if ($pcIsOwner) return true;
        if (in_array($perm, $pcPerms, true)) return true;
        if (str_ends_with($perm, '.view') && in_array(substr($perm, 0, -5).'.manage', $pcPerms, true)) return true;
        return false;
    };
    $icons = [
        'dashboard' => '<svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>',
        'orders' => '<svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6M9 16h4"/></svg>',
        'products' => '<svg viewBox="0 0 24 24"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/></svg>',
        'categories' => '<svg viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h10"/></svg>',
        'inventory' => '<svg viewBox="0 0 24 24"><path d="M3 7h18v13a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V7Z"/><path d="M16 3H8L3 7h18l-5-4Z"/><path d="M10 12h4"/></svg>',
        'promotions' => '<svg viewBox="0 0 24 24"><path d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82Z"/><circle cx="7" cy="7" r="1.5"/></svg>',
        'customers' => '<svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
        'reviews' => '<svg viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>',
        'shop' => '<svg viewBox="0 0 24 24"><path d="M3 9 5 4h14l2 5"/><path d="M4 9v11h16V9"/><path d="M9 20v-6h6v6"/></svg>',
        'settings' => '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 0 1 0 4h-.09c-.66 0-1.25.4-1.51 1Z"/></svg>',
        'media' => '<svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>',
        'analytics' => '<svg viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="M7 16v-4M12 16V8M17 16v-6"/></svg>',
        'billing' => '<svg viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>',
        'history' => '<svg viewBox="0 0 24 24"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/></svg>',
        'staff' => '<svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 11h-6M20 8v6"/></svg>',
        'bell' => '<svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>',
        'activity' => '<svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>',
        'user' => '<svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
        'shield' => '<svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/></svg>',
        'support' => '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
        'menu' => '<svg viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>',
    ];
@endphp

<div id="mayhenPcShell" class="mayhen_pc_shell">
    @if($pcShop)
    <aside class="mayhen_pc_sidebar" aria-label="Điều hướng Partner Center">
        <div class="mayhen_pc_brand">
            <a href="{{ route('partner_center.dashboard') }}" class="mayhen_pc_brand_link">
                <span class="mayhen_pc_brand_text">Partner Center</span>
            </a>
            <button type="button" class="mayhen_pc_btn mayhen_pc_btn_sm" data-pc-sidebar-toggle aria-label="Thu gọn thanh bên" title="Thu gọn / Mở rộng menu" style="width:32px;padding:0;">
                <span class="mayhen_pc_nav_icon">{!! $icons['menu'] !!}</span>
            </button>
        </div>

        <nav class="mayhen_pc_nav">
            <div class="mayhen_pc_nav_group">Kinh doanh</div>
            <a href="{{ route('partner_center.dashboard') }}" title="Tổng quan" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.dashboard') ? 'is-active' : '' }}">
                <span class="mayhen_pc_nav_icon">{!! $icons['dashboard'] !!}</span><span class="mayhen_pc_nav_label">Tổng quan</span>
            </a>
            @if($can('orders.view'))
            <a href="{{ route('partner_center.orders') }}" title="Đơn hàng" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.orders*') ? 'is-active' : '' }}">
                <span class="mayhen_pc_nav_icon">{!! $icons['orders'] !!}</span><span class="mayhen_pc_nav_label">Đơn hàng</span>
            </a>
            @endif
            @if($can('products.view'))
            <a href="{{ route('partner_center.products') }}" title="Sản phẩm" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.products*') ? 'is-active' : '' }}">
                <span class="mayhen_pc_nav_icon">{!! $icons['products'] !!}</span><span class="mayhen_pc_nav_label">Sản phẩm</span>
            </a>
            @endif
            @if($can('categories.manage'))
            <a href="{{ route('partner_center.categories') }}" title="Danh mục" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.categories*') ? 'is-active' : '' }}">
                <span class="mayhen_pc_nav_icon">{!! $icons['categories'] !!}</span><span class="mayhen_pc_nav_label">Danh mục</span>
            </a>
            @endif
            @if($can('inventory.manage'))
            <a href="{{ route('partner_center.inventory') }}" title="Tồn kho" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.inventory*') ? 'is-active' : '' }}">
                <span class="mayhen_pc_nav_icon">{!! $icons['inventory'] !!}</span><span class="mayhen_pc_nav_label">Tồn kho</span>
            </a>
            @endif
            @if($can('promotions.manage'))
            <a href="{{ route('partner_center.promotions') }}" title="Khuyến mãi" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.promotions*') ? 'is-active' : '' }}">
                <span class="mayhen_pc_nav_icon">{!! $icons['promotions'] !!}</span><span class="mayhen_pc_nav_label">Khuyến mãi</span>
            </a>
            @endif
            @if($can('customers.manage'))
            <a href="{{ route('partner_center.customers') }}" title="Khách hàng" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.customers*') ? 'is-active' : '' }}">
                <span class="mayhen_pc_nav_icon">{!! $icons['customers'] !!}</span><span class="mayhen_pc_nav_label">Khách hàng</span>
            </a>
            @endif
            @if($can('reviews.manage'))
            <a href="{{ route('partner_center.reviews') }}" title="Đánh giá" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.reviews*') ? 'is-active' : '' }}">
                <span class="mayhen_pc_nav_icon">{!! $icons['reviews'] !!}</span><span class="mayhen_pc_nav_label">Đánh giá</span>
            </a>
            @endif

            <div class="mayhen_pc_nav_group">Gian hàng & Dữ liệu</div>
            @if($can('shop.manage'))
            <a href="{{ route('partner_center.shop') }}" title="Thông tin gian hàng" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.shop') ? 'is-active' : '' }}">
                <span class="mayhen_pc_nav_icon">{!! $icons['shop'] !!}</span><span class="mayhen_pc_nav_label">Thông tin gian hàng</span>
            </a>
            <a href="{{ route('partner_center.shop.settings') }}" title="Cài đặt gian hàng" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.shop.settings*') ? 'is-active' : '' }}">
                <span class="mayhen_pc_nav_icon">{!! $icons['settings'] !!}</span><span class="mayhen_pc_nav_label">Cài đặt gian hàng</span>
            </a>
            @endif
            @if($can('media.manage'))
            <a href="{{ route('partner_center.media') }}" title="Hình ảnh" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.media*') ? 'is-active' : '' }}">
                <span class="mayhen_pc_nav_icon">{!! $icons['media'] !!}</span><span class="mayhen_pc_nav_label">Hình ảnh</span>
            </a>
            @endif
            @if($can('analytics.view'))
            <a href="{{ route('partner_center.analytics') }}" title="Thống kê" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.analytics*') ? 'is-active' : '' }}">
                <span class="mayhen_pc_nav_icon">{!! $icons['analytics'] !!}</span><span class="mayhen_pc_nav_label">Thống kê</span>
            </a>
            @endif

            <div class="mayhen_pc_nav_group">Dịch vụ & Hệ thống</div>
            @if($can('billing.view'))
            <a href="{{ route('partner_center.billing') }}" title="Thanh toán & Gia hạn" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.billing') ? 'is-active' : '' }}">
                <span class="mayhen_pc_nav_icon">{!! $icons['billing'] !!}</span><span class="mayhen_pc_nav_label">Thanh toán & Gia hạn</span>
            </a>
            <a href="{{ route('partner_center.billing.history') }}" title="Lịch sử thanh toán" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.billing.history') ? 'is-active' : '' }}">
                <span class="mayhen_pc_nav_icon">{!! $icons['history'] !!}</span><span class="mayhen_pc_nav_label">Lịch sử thanh toán</span>
            </a>
            @endif
            @if($can('owner_only'))
            <a href="{{ route('partner_center.staff') }}" title="Nhân viên" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.staff*') ? 'is-active' : '' }}">
                <span class="mayhen_pc_nav_icon">{!! $icons['staff'] !!}</span><span class="mayhen_pc_nav_label">Nhân viên</span>
            </a>
            @endif
            @if($can('notifications.view'))
            <a href="{{ route('partner_center.notifications') }}" title="Thông báo" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.notifications*') ? 'is-active' : '' }}">
                <span class="mayhen_pc_nav_icon">{!! $icons['bell'] !!}</span><span class="mayhen_pc_nav_label">Thông báo</span>
            </a>
            @endif
            @if($can('activity.view'))
            <a href="{{ route('partner_center.activity') }}" title="Lịch sử hoạt động" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.activity*') ? 'is-active' : '' }}">
                <span class="mayhen_pc_nav_icon">{!! $icons['activity'] !!}</span><span class="mayhen_pc_nav_label">Lịch sử hoạt động</span>
            </a>
            @endif
            <a href="{{ route('partner_center.settings') }}" title="Tài khoản" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.settings*') ? 'is-active' : '' }}">
                <span class="mayhen_pc_nav_icon">{!! $icons['user'] !!}</span><span class="mayhen_pc_nav_label">Tài khoản</span>
            </a>
            <a href="{{ route('partner_center.security') }}" title="Bảo mật" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.security*') ? 'is-active' : '' }}">
                <span class="mayhen_pc_nav_icon">{!! $icons['shield'] !!}</span><span class="mayhen_pc_nav_label">Bảo mật</span>
            </a>
            @if($can('support.manage'))
            <a href="{{ route('partner_center.support') }}" title="Hỗ trợ" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.support*') ? 'is-active' : '' }}">
                <span class="mayhen_pc_nav_icon">{!! $icons['support'] !!}</span><span class="mayhen_pc_nav_label">Hỗ trợ</span>
            </a>
            @endif
        </nav>
    </aside>
    @endif

    <div class="mayhen_pc_main">
        <header class="mayhen_pc_topbar">
            <div class="mayhen_pc_topbar_left">
                <div class="mayhen_pc_breadcrumb">
                    <a href="{{ route('partner_center.dashboard') }}" style="color:inherit;text-decoration:none;">Partner</a>
                    <span>/</span>
                    <strong>@yield('breadcrumb', 'Tổng quan')</strong>
                </div>
            </div>
            <div class="mayhen_pc_topbar_actions">
                @if($pcShop)
                    <a href="{{ route('partner_center.shop.preview') }}" class="mayhen_pc_btn mayhen_pc_btn_sm">Xem trước</a>
                    @if(isset($status) && $status['is_public'])
                        <a href="{{ route('partner_shops.show', $pcShop->slug) }}" target="_blank" rel="noopener" class="mayhen_pc_btn mayhen_pc_btn_sm">Mở gian hàng</a>
                    @endif
                @endif
                <a href="{{ route('home') }}" class="mayhen_pc_btn mayhen_pc_btn_sm">Về Mây Hẹn</a>
            </div>
        </header>

        @if(isset($status) && $pcShop)
            @if($status['code'] === 'locked')
                <div class="mayhen_pc_alert is-err">
                    <span><strong>Gian hàng đang bị khóa:</strong> {{ $pcShop->locked_reason ?: 'Vui lòng liên hệ quản trị viên.' }}</span>
                    <a href="{{ route('partner_center.support') }}" class="mayhen_pc_btn mayhen_pc_btn_sm">Gửi hỗ trợ</a>
                </div>
            @elseif($status['code'] === 'expired')
                <div class="mayhen_pc_alert is-err">
                    <span><strong>Gian hàng đã hết hạn</strong> ({{ $status['expires_at_vn'] }}). Trang công khai trả 404; dữ liệu vẫn được giữ nguyên.</span>
                    <a href="{{ route('partner_center.billing') }}" class="mayhen_pc_btn mayhen_pc_btn_primary mayhen_pc_btn_sm">Gia hạn 299.000đ</a>
                </div>
            @elseif($status['remaining_seconds'] > 0 && $status['remaining_seconds'] <= 7 * 86400)
                <div class="mayhen_pc_alert is-warn">
                    <span><strong>Sắp hết hạn:</strong> {{ $status['remaining_human'] }} (hạn {{ $status['expires_at_vn'] }}).</span>
                    <a href="{{ route('partner_center.billing') }}" class="mayhen_pc_btn mayhen_pc_btn_sm">Gia hạn ngay</a>
                </div>
            @endif
        @endif

        <main class="mayhen_pc_content">
            @if(session('success'))
                <div class="mayhen_pc_alert is-ok" style="margin-bottom:12px;">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="mayhen_pc_alert is-err" style="margin-bottom:12px;">{{ session('error') }}</div>
            @endif
            @if(session('info'))
                <div class="mayhen_pc_alert" style="margin-bottom:12px;">{{ session('info') }}</div>
            @endif
            @if($errors->any())
                <div class="mayhen_pc_alert is-err" style="margin-bottom:12px;">
                    <div>
                        @foreach($errors->all() as $err)
                            <div>{{ $err }}</div>
                        @endforeach
                    </div>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

@if($pcShop)
<nav class="mayhen_pc_bottom_nav" aria-label="Điều hướng nhanh Partner Mobile">
    <a href="{{ route('partner_center.dashboard') }}" class="mayhen_pc_bottom_link {{ request()->routeIs('partner_center.dashboard') ? 'is-active' : '' }}">
        <span class="mayhen_pc_nav_icon">{!! $icons['dashboard'] !!}</span><span>Tổng quan</span>
    </a>
    <a href="{{ route('partner_center.products') }}" class="mayhen_pc_bottom_link {{ request()->routeIs('partner_center.products*') ? 'is-active' : '' }}">
        <span class="mayhen_pc_nav_icon">{!! $icons['products'] !!}</span><span>Sản phẩm</span>
    </a>
    <a href="{{ route('partner_center.orders') }}" class="mayhen_pc_bottom_link {{ request()->routeIs('partner_center.orders*') ? 'is-active' : '' }}">
        <span class="mayhen_pc_nav_icon">{!! $icons['orders'] !!}</span><span>Đơn hàng</span>
    </a>
    <a href="{{ route('partner_center.analytics') }}" class="mayhen_pc_bottom_link {{ request()->routeIs('partner_center.analytics*') ? 'is-active' : '' }}">
        <span class="mayhen_pc_nav_icon">{!! $icons['analytics'] !!}</span><span>Thống kê</span>
    </a>
    <button type="button" class="mayhen_pc_bottom_link" data-pc-drawer-open>
        <span class="mayhen_pc_nav_icon">{!! $icons['menu'] !!}</span><span>Thêm</span>
    </button>
</nav>

<div id="mayhenPcDrawer" class="mayhen_pc_drawer_backdrop" role="dialog" aria-modal="true" aria-label="Danh mục chức năng Partner Center">
    <div class="mayhen_pc_drawer">
        <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:8px;border-bottom:1px solid var(--pc-line);">
            <strong>Tất cả chức năng Partner Center</strong>
            <button type="button" class="mayhen_pc_btn mayhen_pc_btn_sm" data-pc-drawer-close>Đóng</button>
        </div>
        <div class="mayhen_pc_drawer_grid">
            <a href="{{ route('partner_center.shop') }}" class="mayhen_pc_drawer_link">Thông tin gian hàng</a>
            <a href="{{ route('partner_center.shop.settings') }}" class="mayhen_pc_drawer_link">Cài đặt gian hàng</a>
            <a href="{{ route('partner_center.categories') }}" class="mayhen_pc_drawer_link">Danh mục</a>
            <a href="{{ route('partner_center.inventory') }}" class="mayhen_pc_drawer_link">Tồn kho</a>
            <a href="{{ route('partner_center.customers') }}" class="mayhen_pc_drawer_link">Khách hàng</a>
            <a href="{{ route('partner_center.reviews') }}" class="mayhen_pc_drawer_link">Đánh giá</a>
            <a href="{{ route('partner_center.promotions') }}" class="mayhen_pc_drawer_link">Khuyến mãi</a>
            <a href="{{ route('partner_center.media') }}" class="mayhen_pc_drawer_link">Hình ảnh</a>
            <a href="{{ route('partner_center.billing') }}" class="mayhen_pc_drawer_link">Thanh toán & Gia hạn</a>
            <a href="{{ route('partner_center.billing.history') }}" class="mayhen_pc_drawer_link">Lịch sử thanh toán</a>
            <a href="{{ route('partner_center.notifications') }}" class="mayhen_pc_drawer_link">Thông báo</a>
            @if($can('owner_only'))
            <a href="{{ route('partner_center.staff') }}" class="mayhen_pc_drawer_link">Nhân viên</a>
            @endif
            <a href="{{ route('partner_center.activity') }}" class="mayhen_pc_drawer_link">Lịch sử hoạt động</a>
            <a href="{{ route('partner_center.settings') }}" class="mayhen_pc_drawer_link">Tài khoản</a>
            <a href="{{ route('partner_center.security') }}" class="mayhen_pc_drawer_link">Bảo mật</a>
            <a href="{{ route('partner_center.support') }}" class="mayhen_pc_drawer_link">Hỗ trợ</a>
        </div>
    </div>
</div>
@endif

<script type="module" src="{{ asset_v('assets/client/js/pages/partner-center.js') }}"></script>
</body>
</html>
