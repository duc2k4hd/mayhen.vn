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
@endphp

<div id="mayhenPcShell" class="mayhen_pc_shell">
    @if($pcShop)
    <aside class="mayhen_pc_sidebar" aria-label="Điều hướng Partner Center">
        <div class="mayhen_pc_brand">
            <a href="{{ route('partner_center.dashboard') }}" class="mayhen_pc_brand_link">
                <span class="mayhen_pc_brand_text">Partner Center</span>
            </a>
            <button type="button" class="mayhen_pc_btn mayhen_pc_btn_sm" data-pc-sidebar-toggle aria-label="Thu gọn thanh bên">⇄</button>
        </div>

        <nav class="mayhen_pc_nav">
            <div class="mayhen_pc_nav_group">Kinh doanh</div>
            <a href="{{ route('partner_center.dashboard') }}" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.dashboard') ? 'is-active' : '' }}">
                <i class="mayhen_pc_nav_icon">◉</i><span class="mayhen_pc_nav_label">Tổng quan</span>
            </a>
            @if($can('orders.view'))
            <a href="{{ route('partner_center.orders') }}" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.orders*') ? 'is-active' : '' }}">
                <i class="mayhen_pc_nav_icon">▤</i><span class="mayhen_pc_nav_label">Đơn hàng</span>
            </a>
            @endif
            @if($can('products.view'))
            <a href="{{ route('partner_center.products') }}" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.products*') ? 'is-active' : '' }}">
                <i class="mayhen_pc_nav_icon">◫</i><span class="mayhen_pc_nav_label">Sản phẩm</span>
            </a>
            @endif
            @if($can('categories.manage'))
            <a href="{{ route('partner_center.categories') }}" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.categories*') ? 'is-active' : '' }}">
                <i class="mayhen_pc_nav_icon">☰</i><span class="mayhen_pc_nav_label">Danh mục</span>
            </a>
            @endif
            @if($can('inventory.manage'))
            <a href="{{ route('partner_center.inventory') }}" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.inventory*') ? 'is-active' : '' }}">
                <i class="mayhen_pc_nav_icon">⊞</i><span class="mayhen_pc_nav_label">Tồn kho</span>
            </a>
            @endif
            @if($can('promotions.manage'))
            <a href="{{ route('partner_center.promotions') }}" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.promotions*') ? 'is-active' : '' }}">
                <i class="mayhen_pc_nav_icon">％</i><span class="mayhen_pc_nav_label">Khuyến mãi</span>
            </a>
            @endif
            @if($can('customers.manage'))
            <a href="{{ route('partner_center.customers') }}" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.customers*') ? 'is-active' : '' }}">
                <i class="mayhen_pc_nav_icon">◎</i><span class="mayhen_pc_nav_label">Khách hàng</span>
            </a>
            @endif
            @if($can('reviews.manage'))
            <a href="{{ route('partner_center.reviews') }}" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.reviews*') ? 'is-active' : '' }}">
                <i class="mayhen_pc_nav_icon">★</i><span class="mayhen_pc_nav_label">Đánh giá</span>
            </a>
            @endif

            <div class="mayhen_pc_nav_group">Gian hàng & Dữ liệu</div>
            @if($can('shop.manage'))
            <a href="{{ route('partner_center.shop') }}" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.shop') ? 'is-active' : '' }}">
                <i class="mayhen_pc_nav_icon">⌂</i><span class="mayhen_pc_nav_label">Thông tin gian hàng</span>
            </a>
            <a href="{{ route('partner_center.shop.settings') }}" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.shop.settings*') ? 'is-active' : '' }}">
                <i class="mayhen_pc_nav_icon">⚙</i><span class="mayhen_pc_nav_label">Cài đặt gian hàng</span>
            </a>
            @endif
            @if($can('media.manage'))
            <a href="{{ route('partner_center.media') }}" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.media*') ? 'is-active' : '' }}">
                <i class="mayhen_pc_nav_icon">◪</i><span class="mayhen_pc_nav_label">Hình ảnh</span>
            </a>
            @endif
            @if($can('analytics.view'))
            <a href="{{ route('partner_center.analytics') }}" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.analytics*') ? 'is-active' : '' }}">
                <i class="mayhen_pc_nav_icon">◷</i><span class="mayhen_pc_nav_label">Thống kê</span>
            </a>
            @endif

            <div class="mayhen_pc_nav_group">Dịch vụ & Hệ thống</div>
            @if($can('billing.view'))
            <a href="{{ route('partner_center.billing') }}" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.billing') ? 'is-active' : '' }}">
                <i class="mayhen_pc_nav_icon">₫</i><span class="mayhen_pc_nav_label">Thanh toán & Gia hạn</span>
            </a>
            <a href="{{ route('partner_center.billing.history') }}" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.billing.history') ? 'is-active' : '' }}">
                <i class="mayhen_pc_nav_icon">☷</i><span class="mayhen_pc_nav_label">Lịch sử thanh toán</span>
            </a>
            @endif
            @if($can('owner_only'))
            <a href="{{ route('partner_center.staff') }}" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.staff*') ? 'is-active' : '' }}">
                <i class="mayhen_pc_nav_icon">◈</i><span class="mayhen_pc_nav_label">Nhân viên</span>
            </a>
            @endif
            @if($can('notifications.view'))
            <a href="{{ route('partner_center.notifications') }}" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.notifications*') ? 'is-active' : '' }}">
                <i class="mayhen_pc_nav_icon">◬</i><span class="mayhen_pc_nav_label">Thông báo</span>
            </a>
            @endif
            @if($can('activity.view'))
            <a href="{{ route('partner_center.activity') }}" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.activity*') ? 'is-active' : '' }}">
                <i class="mayhen_pc_nav_icon">≡</i><span class="mayhen_pc_nav_label">Lịch sử hoạt động</span>
            </a>
            @endif
            <a href="{{ route('partner_center.settings') }}" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.settings*') ? 'is-active' : '' }}">
                <i class="mayhen_pc_nav_icon">○</i><span class="mayhen_pc_nav_label">Tài khoản</span>
            </a>
            <a href="{{ route('partner_center.security') }}" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.security*') ? 'is-active' : '' }}">
                <i class="mayhen_pc_nav_icon">⛨</i><span class="mayhen_pc_nav_label">Bảo mật</span>
            </a>
            @if($can('support.manage'))
            <a href="{{ route('partner_center.support') }}" class="mayhen_pc_nav_item {{ request()->routeIs('partner_center.support*') ? 'is-active' : '' }}">
                <i class="mayhen_pc_nav_icon">?</i><span class="mayhen_pc_nav_label">Hỗ trợ</span>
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
{{-- Bottom Navigation 5 nút chuẩn Mục 16 cho Mobile --}}
<nav class="mayhen_pc_bottom_nav" aria-label="Điều hướng nhanh Partner Mobile">
    <a href="{{ route('partner_center.dashboard') }}" class="mayhen_pc_bottom_link {{ request()->routeIs('partner_center.dashboard') ? 'is-active' : '' }}">
        <span>◉</span><span>Tổng quan</span>
    </a>
    <a href="{{ route('partner_center.products') }}" class="mayhen_pc_bottom_link {{ request()->routeIs('partner_center.products*') ? 'is-active' : '' }}">
        <span>◫</span><span>Sản phẩm</span>
    </a>
    <a href="{{ route('partner_center.orders') }}" class="mayhen_pc_bottom_link {{ request()->routeIs('partner_center.orders*') ? 'is-active' : '' }}">
        <span>▤</span><span>Đơn hàng</span>
    </a>
    <a href="{{ route('partner_center.analytics') }}" class="mayhen_pc_bottom_link {{ request()->routeIs('partner_center.analytics*') ? 'is-active' : '' }}">
        <span>◷</span><span>Thống kê</span>
    </a>
    <button type="button" class="mayhen_pc_bottom_link" data-pc-drawer-open>
        <span>☰</span><span>Thêm</span>
    </button>
</nav>

{{-- Drawer mở đầy đủ danh mục trên Mobile --}}
<div id="mayhenPcDrawer" class="mayhen_pc_drawer_backdrop" role="dialog" aria-modal="true" aria-label="Danh mục chức năng Partner Center">
    <div class="mayhen_pc_drawer">
        <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:8px;border-bottom:1px solid var(--pc-line);">
            <strong>Tất cả chức năng Partner Center</strong>
            <button type="button" class="mayhen_pc_btn mayhen_pc_btn_sm" data-pc-drawer-close>Đóng</button>
        </div>
        <div class="mayhen_pc_drawer_grid">
            <a href="{{ route('partner_center.shop') }}" class="mayhen_pc_drawer_link">⌂ Thông tin gian hàng</a>
            <a href="{{ route('partner_center.shop.settings') }}" class="mayhen_pc_drawer_link">⚙ Cài đặt gian hàng</a>
            <a href="{{ route('partner_center.categories') }}" class="mayhen_pc_drawer_link">☰ Danh mục</a>
            <a href="{{ route('partner_center.inventory') }}" class="mayhen_pc_drawer_link">⊞ Tồn kho</a>
            <a href="{{ route('partner_center.customers') }}" class="mayhen_pc_drawer_link">◎ Khách hàng</a>
            <a href="{{ route('partner_center.reviews') }}" class="mayhen_pc_drawer_link">★ Đánh giá</a>
            <a href="{{ route('partner_center.promotions') }}" class="mayhen_pc_drawer_link">％ Khuyến mãi</a>
            <a href="{{ route('partner_center.media') }}" class="mayhen_pc_drawer_link">◪ Hình ảnh</a>
            <a href="{{ route('partner_center.billing') }}" class="mayhen_pc_drawer_link">₫ Thanh toán & Gia hạn</a>
            <a href="{{ route('partner_center.billing.history') }}" class="mayhen_pc_drawer_link">☷ Lịch sử thanh toán</a>
            <a href="{{ route('partner_center.notifications') }}" class="mayhen_pc_drawer_link">◬ Thông báo</a>
            @if($can('owner_only'))
            <a href="{{ route('partner_center.staff') }}" class="mayhen_pc_drawer_link">◈ Nhân viên</a>
            @endif
            <a href="{{ route('partner_center.activity') }}" class="mayhen_pc_drawer_link">≡ Lịch sử hoạt động</a>
            <a href="{{ route('partner_center.settings') }}" class="mayhen_pc_drawer_link">○ Tài khoản</a>
            <a href="{{ route('partner_center.security') }}" class="mayhen_pc_drawer_link">⛨ Bảo mật</a>
            <a href="{{ route('partner_center.support') }}" class="mayhen_pc_drawer_link">? Hỗ trợ</a>
        </div>
    </div>
</div>
@endif

<script type="module" src="{{ asset_v('assets/client/js/pages/partner-center.js') }}"></script>
</body>
</html>
