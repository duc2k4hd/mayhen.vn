@php
    $brandName = \App\Models\PlatformSetting::getBrandName();
    $shortBrand = 'Mây Hẹn';
    $rawPageTitle = trim((string) $__env->yieldContent('title'));
    $decodedRawTitle = html_entity_decode($rawPageTitle, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if ($decodedRawTitle === '') {
        $resolvedSeoTitle = 'Cộng Đồng Cưới Hỏi Mây Hẹn, Tìm Người Bê Tráp, Thuê Rạp & Bát Đũa';
    } elseif (
        mb_stripos($decodedRawTitle, $shortBrand, 0, 'UTF-8') !== false
        || ($brandName !== '' && mb_stripos($decodedRawTitle, $brandName, 0, 'UTF-8') !== false)
    ) {
        $resolvedSeoTitle = $decodedRawTitle;
    } else {
        $resolvedSeoTitle = $decodedRawTitle . ', ' . $shortBrand;
    }

    $explicitRobots = trim((string) $__env->yieldContent('robots'));
    $resolvedRobots = $explicitRobots !== '' ? $explicitRobots : 'noindex, follow';
    $resolvedCanonical = trim((string) $__env->yieldContent('canonical')) ?: url()->current();
    $resolvedDesc = trim((string) $__env->yieldContent('meta_description'))
        ?: 'Cộng đồng kết nối đối tác cưới hỏi 34 tỉnh thành Việt Nam: tìm người bê tráp, thuê rạp cưới, bát đũa, trang trí gia tiên, chụp ảnh, MC và dịch vụ tiệc cưới gần bạn.';
    $resolvedOgImage = View::hasSection('og_image')
        ? trim(View::yieldContent('og_image'))
        : asset('storage/images/client/banners/banner-home.webp');

    $navUser = auth()->user();
    $navUserName = $navUser?->name ?: 'Tài khoản';
    $navUserAvatar = $navUser?->avatar_url;
    $navInitial = mb_strtoupper(mb_substr(trim($navUserName), 0, 1, 'UTF-8'), 'UTF-8') ?: 'T';
    $navSort = $filters['sort'] ?? 'smart';
    $isHomeFeed = request()->routeIs('community.index');
    $isReelsRoute = request()->routeIs('reels.*');
    $isReelsFeed = request()->routeIs('reels.index', 'reels.show');
    $navLocationLabel = $feed['active_location']['province_name'] ?? ($locationState['province_name'] ?? 'Toàn quốc');

    $rawFavicon = trim((string) \App\Models\PlatformSetting::getValue(\App\Models\PlatformSetting::GROUP_BRAND_SEO, 'brand_favicon', '/storage/images/client/business/mayhen-favicon.png'));
    $brandFaviconUrl = null;
    if ($rawFavicon !== '') {
        if (str_starts_with($rawFavicon, 'https://') || str_starts_with($rawFavicon, 'http://')) {
            $brandFaviconUrl = $rawFavicon;
        } elseif (file_exists(public_path(ltrim($rawFavicon, '/')))) {
            $brandFaviconUrl = asset(ltrim($rawFavicon, '/'));
        }
    }
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="application-name" content="{{ $brandName }}">
    <meta name="referrer" content="strict-origin-when-cross-origin">

    <title>{{ $resolvedSeoTitle }}</title>
    <meta name="description" content="{{ $resolvedDesc }}">
    @hasSection('meta_keywords')
        <meta name="keywords" content="@yield('meta_keywords')">
    @endif
    <meta name="robots" content="{{ $resolvedRobots }}">
    <link rel="canonical" href="{{ $resolvedCanonical }}">

    {{-- Open Graph / Twitter --}}
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:url" content="{{ $resolvedCanonical }}">
    <meta property="og:site_name" content="{{ $brandName }}">
    <meta property="og:locale" content="vi_VN">
    <meta property="og:title" content="{{ $resolvedSeoTitle }}">
    <meta property="og:description" content="{{ $resolvedDesc }}">
    <meta property="og:image" content="{{ $resolvedOgImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $resolvedSeoTitle }}">
    <meta name="twitter:description" content="{{ $resolvedDesc }}">
    <meta name="twitter:image" content="{{ $resolvedOgImage }}">

    @include('client.components.favicon')
    @include('client.components.gtm')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/community.css') }}">
    @stack('styles')
    @stack('structured_data')
</head>
<body class="mayhen_community_body {{ $isReelsFeed ? 'mayhen_reels_body_immersive' : '' }}">
    {{-- Dedicated Clean Facebook-Style App Bar (Độc lập hoàn toàn với layout web chính) --}}
    <header class="mayhen_community_topbar" role="banner">
        <div class="mayhen_community_topbar_inner">
            {{-- Left: Brand + Quick Search --}}
            <div class="mayhen_community_topbar_left">
                <a href="{{ $isReelsRoute ? route('reels.index') : route('community.index') }}" class="mayhen_community_brand" aria-label="{{ $isReelsRoute ? 'Reels' : 'Cộng Đồng' }} {{ $brandName }}">
                    @if ($brandFaviconUrl)
                        <span class="mayhen_community_brand_mark mayhen_community_brand_mark_img" data-brand-mark>
                            <img src="{{ $brandFaviconUrl }}" alt="{{ $brandName }}" width="34" height="34" data-brand-favicon>
                        </span>
                    @else
                        <span class="mayhen_community_brand_mark" aria-hidden="true">M</span>
                    @endif
                    <span class="mayhen_community_brand_text">
                        <strong>{{ $isReelsRoute ? 'Reels' : 'Cộng Đồng' }}</strong>
                        <small>Mây Hẹn</small>
                    </span>
                </a>

                @if ($isHomeFeed)
                    <form class="mayhen_community_topbar_search" data-search-form>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <input type="search"
                               name="q"
                               value="{{ $filters['q'] ?? '' }}"
                               placeholder="Tìm bê tráp, thuê rạp, bát đũa, tỉnh/thành..."
                               autocomplete="off"
                               aria-label="Tìm kiếm tin cộng đồng">
                    </form>
                @endif
            </div>

            {{-- Center: Clean Facebook-Style Navigation Tabs (Desktop) --}}
            <nav class="mayhen_community_topbar_tabs" aria-label="Điều hướng bảng tin">
                @if ($isHomeFeed)
                    <button type="button" class="mayhen_community_tab {{ $navSort === 'smart' ? 'is-active' : '' }}" data-action="filter-sort" data-sort="smart" title="Bảng tin đề xuất">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 9.5L12 3l9 6.5V20a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9.5z"/><polyline points="9 21 9 13 15 13 15 21"/></svg>
                        <span>Bảng tin</span>
                    </button>
                    <a href="{{ route('reels.index') }}" class="mayhen_community_tab" title="Reels Khoảnh khắc cưới">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="2" y="2" width="20" height="20" rx="4"/><polygon points="10 8 16 12 10 16 10 8"/></svg>
                        <span>Reels</span>
                    </a>
                    <button type="button" class="mayhen_community_tab {{ $navSort === 'nearby' ? 'is-active' : '' }}" data-action="filter-sort" data-sort="nearby" title="Gần khu vực của bạn">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                        <span>Gần bạn</span>
                    </button>
                @else
                    <a href="{{ route('community.index') }}" class="mayhen_community_tab">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 9.5L12 3l9 6.5V20a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9.5z"/><polyline points="9 21 9 13 15 13 15 21"/></svg>
                        <span>Bảng tin</span>
                    </a>
                    <a href="{{ route('reels.index') }}" class="mayhen_community_tab {{ $isReelsRoute ? 'is-active' : '' }}">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="2" y="2" width="20" height="20" rx="4"/><polygon points="10 8 16 12 10 16 10 8"/></svg>
                        <span>Reels</span>
                    </a>
                @endif
                @auth
                    <a href="{{ $isReelsRoute ? route('reels.saved_reels') : route('community.saved_posts') }}" class="mayhen_community_tab {{ request()->routeIs('community.saved_posts', 'reels.saved_reels') ? 'is-active' : '' }}">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
                        <span>Đã lưu</span>
                    </a>
                @endauth
            </nav>

            {{-- Right: Location, Mobile Search, Single Create Post CTA & Account Menu --}}
            <div class="mayhen_community_topbar_right">
                @if ($isHomeFeed)
                    <button type="button" class="mayhen_community_top_loc_btn" data-action="open-sheet" data-sheet="location" title="Chọn khu vực hiển thị">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                        <span data-active-location-label>{{ $navLocationLabel }}</span>
                    </button>

                    <button type="button"
                            class="mayhen_community_top_mobile_icon {{ (($filters['q'] ?? '') !== '' || ($filters['post_type'] ?? '') !== '' || ($filters['sort'] ?? 'smart') !== 'smart') ? 'is-active' : '' }}"
                            data-action="open-sheet"
                            data-sheet="filter"
                            aria-label="Tìm kiếm và bộ lọc">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    </button>
                @endif

                @auth
                    @if ($isReelsFeed)
                        <button type="button" class="mayhen_community_primary_btn mayhen_community_btn_sm mayhen_community_top_create_btn" data-action="open-reel-composer">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            <span>Đăng Reel</span>
                        </button>
                    @elseif ($isHomeFeed)
                        <button type="button" class="mayhen_community_primary_btn mayhen_community_btn_sm mayhen_community_top_create_btn" data-action="open-sheet" data-sheet="composer">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            <span>Đăng bài</span>
                        </button>
                    @elseif ($isReelsRoute)
                        <a href="{{ route('reels.index') }}" class="mayhen_community_primary_btn mayhen_community_btn_sm mayhen_community_top_create_btn">Xem Reels</a>
                    @else
                        <a href="{{ route('community.index') }}" class="mayhen_community_primary_btn mayhen_community_btn_sm mayhen_community_top_create_btn">Đăng bài</a>
                    @endif

                    <div class="mayhen_community_user_menu_wrap">
                        <button type="button" class="mayhen_community_user_btn" data-action="toggle-user-menu" aria-label="Menu tài khoản" aria-expanded="false">
                            <span class="mayhen_community_user_avatar">
                                @if ($navUserAvatar)
                                    <img src="{{ $navUserAvatar }}" alt="{{ $navUserName }}" width="36" height="36">
                                @else
                                    <span>{{ $navInitial }}</span>
                                @endif
                            </span>
                        </button>
                        <div class="mayhen_community_dropdown_menu" data-user-menu hidden>
                            <div class="mayhen_community_user_menu_head">
                                <strong>{{ $navUserName }}</strong>
                                <span>{{ $navUser->email ?? '' }}</span>
                            </div>
                            <a href="{{ route('community.my_posts') }}" class="mayhen_community_dropdown_item">Tin đăng của tôi</a>
                            <a href="{{ route('reels.my_reels') }}" class="mayhen_community_dropdown_item">Reels của tôi</a>
                            <a href="{{ route('community.saved_posts') }}" class="mayhen_community_dropdown_item">Bài viết đã lưu</a>
                            <a href="{{ route('reels.saved_reels') }}" class="mayhen_community_dropdown_item">Reels đã lưu</a>
                            <a href="{{ route('community.partner_plans') }}" class="mayhen_community_dropdown_item">Gói Đối tác &amp; Gia hạn</a>
                            <a href="{{ route('community.settings') }}" class="mayhen_community_dropdown_item">Cài đặt vị trí &amp; Hồ sơ</a>
                            <a href="{{ route('home') }}" class="mayhen_community_dropdown_item">Về trang chủ {{ $brandName }}</a>
                            @if ($navUser->isAdmin())
                                <a href="{{ route('admin.community.index') }}" class="mayhen_community_dropdown_item">Quản trị Cộng đồng</a>
                            @endif
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="mayhen_community_dropdown_item mayhen_community_dropdown_danger">Đăng xuất</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('home') }}" class="mayhen_community_top_back_link">Mây Hẹn</a>
                    <a href="{{ route('login', ['redirect' => request()->fullUrl()]) }}" class="mayhen_community_primary_btn mayhen_community_btn_sm">Đăng nhập</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="mayhen_community_main">
        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>
