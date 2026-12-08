@extends('client.layouts.master')

@section('title', $pageTitle)
@section('meta_description', $pageDesc)
@if ($activeCategory->meta_keywords)
    @section('meta_keywords', $activeCategory->meta_keywords)
@endif
@section('canonical', $canonicalUrl)
@section('og_image', $activeCategory->resolvedIconUrl())
@section('og_image_alt', $activeCategory->name)

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/shop.css') }}">
@endpush

@push('structured_data')
    <script type="application/ld+json">{!! $jsonLd !!}</script>
@endpush

@section('content')
<div class="mayhen_shop_page">
    <section class="mayhen_shop_top_strip">
        <div class="mayhen_shop_container">
            <nav class="mayhen_shop_breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Trang chủ</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('shop.index') }}">Shop Cưới</a>
                <span aria-hidden="true">/</span>
                <span class="mayhen_shop_breadcrumb_current">{{ $activeCategory->name }}</span>
            </nav>

            <div class="mayhen_shop_head_row">
                <div class="mayhen_shop_title_group">
                    <h1 class="mayhen_shop_h1">{{ $activeCategory->name }}</h1>
                    @if ($activeCategory->short_description)
                        <p class="mayhen_shop_lead">{{ $activeCategory->short_description }}</p>
                    @endif
                </div>

                <div class="mayhen_shop_head_tools">
                    <form action="{{ route('shop.category', ['categorySlug' => $activeCategory->slug]) }}" method="GET" class="mayhen_shop_search_form" role="search">
                        <input type="search"
                               name="q"
                               value="{{ $filters['q'] }}"
                               placeholder="Tìm nhanh trong {{ $activeCategory->name }}..."
                               aria-label="Tìm kiếm trong {{ $activeCategory->name }}"
                               class="mayhen_shop_search_input">
                        <button type="submit" class="mayhen_shop_search_btn">Tìm</button>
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
                'baseRouteUrl' => route('shop.category', ['categorySlug' => $activeCategory->slug]),
                'categories' => $categories,
                'filters' => $filters,
                'stages' => $stages,
                'activeCategory' => $activeCategory,
            ])
        </div>
    </section>

    <section class="mayhen_shop_container">
        @include('client.components.shop-filter-strip', [
            'mode' => 'filters',
            'baseRouteUrl' => route('shop.category', ['categorySlug' => $activeCategory->slug]),
            'categories' => $categories,
            'filters' => $filters,
            'stages' => $stages,
            'activeCategory' => $activeCategory,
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
                <p>Chưa có sản phẩm khớp với điều kiện lọc trong danh mục {{ $activeCategory->name }}.</p>
                <a href="{{ route('shop.category', ['categorySlug' => $activeCategory->slug]) }}" class="mayhen_shop_outline_link">
                    Xóa bộ lọc danh mục &rarr;
                </a>
            </div>
        @endif

        @if ($activeCategory->seo_intro_html)
            @php
                $rawIntro = trim((string) $activeCategory->seo_intro_html);
                $safeIntro = str_contains($rawIntro, '<')
                    ? strip_tags($rawIntro, '<p><br><strong><b><em><i><ul><ol><li><h2><h3><a>')
                    : nl2br(e($rawIntro));
            @endphp
            <article class="mayhen_shop_seo_note">
                {!! $safeIntro !!}
            </article>
        @endif

        <aside class="mayhen_shop_planner_strip" aria-label="Khám phá công cụ cưới Mây Hẹn">
            <div class="mayhen_shop_planner_text">
                <strong>Gợi ý từ Mây Hẹn:</strong> Kết hợp {{ mb_strtolower($activeCategory->name, 'UTF-8') }} đồng điệu với tông màu Thiệp Cưới Online và kịch bản lễ 3 miền để ngày trọng đại trọn vẹn từng chi tiết.
            </div>
            <div class="mayhen_shop_planner_links">
                <a href="{{ route('wedding.planner.index') }}" class="mayhen_shop_outline_link">Checklist Chuẩn Bị Cưới &rarr;</a>
                <a href="{{ route('templates.index') }}" class="mayhen_shop_outline_link">Chọn Mẫu Thiệp Đồng Tông &rarr;</a>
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
