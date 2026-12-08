@extends('client.layouts.master')

@section('title', $pageTitle)
@section('meta_description', $pageDesc)
@section('meta_keywords', 'shop phụ kiện cưới, sính lễ ăn hỏi, trang trí phòng tân hôn, hộp đựng nhẫn cưới, quà cảm ơn khách mời, đồ cưới đẹp giá tốt')
@section('canonical', $canonicalUrl)

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/shop.css') }}">
@endpush

@push('structured_data')
    <script type="application/ld+json">{!! $jsonLd !!}</script>
@endpush

@section('content')
<div class="mayhen_shop_page">
    {{-- Thanh đầu trang trắng tinh gọn, đồng nhất tuyệt đối với Header Mây Hẹn --}}
    <section class="mayhen_shop_top_strip">
        <div class="mayhen_shop_container">
            <nav class="mayhen_shop_breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Trang chủ</a>
                <span aria-hidden="true">/</span>
                <span class="mayhen_shop_breadcrumb_current">Shop Phụ Kiện &amp; Sính Lễ Cưới</span>
            </nav>

            <div class="mayhen_shop_head_row">
                <div class="mayhen_shop_title_group">
                    <h1 class="mayhen_shop_h1">Shop Phụ Kiện, Sính Lễ &amp; Quà Cưới</h1>
                    <p class="mayhen_shop_lead">
                        Tuyển chọn tinh tế theo từng nghi lễ cưới Việt &bull; Bấm 1 chạm nhận giá ưu đãi trực tiếp.
                    </p>
                </div>

                <div class="mayhen_shop_head_tools">
                    <form action="{{ route('shop.index') }}" method="GET" class="mayhen_shop_search_form" role="search">
                        <input type="search"
                               name="q"
                               value="{{ $filters['q'] }}"
                               placeholder="Tìm hộp nhẫn, chữ Hỷ, pháo ruy-băng, quà cảm ơn..."
                               aria-label="Tìm kiếm phụ kiện cưới"
                               class="mayhen_shop_search_input">
                        <button type="submit" class="mayhen_shop_search_btn">Tìm kiếm</button>
                    </form>

                    <a href="{{ route('shop.board') }}" class="mayhen_shop_board_entry_pill" aria-label="Mở Góc Phối &amp; Dự Trù Đồ Cưới">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                        <span>Góc Phối</span>
                        <span class="mayhen_shop_board_entry_count" data-mayhen-board-count-badge hidden>0</span>
                    </a>
                </div>
            </div>

            @include('client.components.shop-filter-strip', [
                'mode' => 'tabs',
                'baseRouteUrl' => route('shop.index'),
                'categories' => $categories,
                'filters' => $filters,
                'stages' => $stages,
                'activeCategory' => null,
            ])
        </div>
    </section>

    {{-- Phần Kệ Hàng trên nền #F2EFE9 dịu mắt để từng thẻ trắng nổi khối sắc nét --}}
    <section class="mayhen_shop_container">
        @include('client.components.shop-filter-strip', [
            'mode' => 'filters',
            'baseRouteUrl' => route('shop.index'),
            'categories' => $categories,
            'filters' => $filters,
            'stages' => $stages,
            'activeCategory' => null,
            'totalCount' => $products->total(),
        ])

        @if ($products->isNotEmpty())
            <div class="mayhen_shop_grid">
                @foreach ($products as $idx => $product)
                    @include('client.components.shop-product-card', [
                        'product' => $product,
                        'cardIndex' => $idx,
                        'placement' => 'grid_card',
                    ])
                @endforeach
            </div>

            @if ($products->hasPages())
                <div class="mayhen_shop_pagination_wrap">
                    {{ $products->links() }}
                </div>
            @endif
        @else
            <div class="mayhen_shop_empty_box">
                <p>Chưa tìm thấy sản phẩm khớp với bộ lọc hiện tại.</p>
                <a href="{{ route('shop.index') }}" class="mayhen_shop_outline_link">Xem lại toàn bộ kệ hàng &rarr;</a>
            </div>
        @endif

        <aside class="mayhen_shop_planner_strip" aria-label="Công cụ chuẩn bị đám cưới đồng bộ">
            <div class="mayhen_shop_planner_text">
                <strong>Đang chuẩn bị lễ ăn hỏi &amp; tiệc cưới?</strong> Đồng bộ ngay danh sách mua sắm với Bảng dự toán ngân sách hai họ, Sảnh Tiệc 3D và Thiệp Cưới Online miễn phí.
            </div>
            <div class="mayhen_shop_planner_links">
                <a href="{{ route('wedding.planner.index') }}" class="mayhen_shop_outline_link">Lập Kế Hoạch Cưới 3D &rarr;</a>
                <a href="{{ route('wedding.dates.index') }}" class="mayhen_shop_outline_link">Xem Ngày Lành Tháng Tốt &rarr;</a>
                <a href="{{ route('templates.index') }}" class="mayhen_shop_outline_link">Kho Mẫu Thiệp Cưới &rarr;</a>
            </div>
        </aside>
    </section>

    @include('client.components.shop-quick-view')
    @include('client.components.shop-board-dock')
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/shop.js') }}"></script>
@endpush
