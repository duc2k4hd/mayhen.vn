@extends('client.layouts.master')

@section('title', ($activeCategory ? $activeCategory->name.' — ' : '').$shop->name)
@section('meta_description', $shop->description ?: "Gian hàng {$shop->name} trên Mây Hẹn.")
@section('robots', 'noindex, follow')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/partner-shop.css') }}">
@endpush

@section('content')
<div class="mayhen_pshop_page">
    <div class="mayhen_pshop_wrap">
        @if(!empty($isPreview))
            <div class="mayhen_pshop_notice">
                <strong>Chế độ xem trước dành riêng cho chủ gian hàng.</strong> Khách truy cập công khai chỉ xem được khi gian hàng đang còn hạn và không bị khóa.
                <a href="{{ route('seller.dashboard') }}" style="margin-left: 8px; color: var(--pshop-accent); font-weight: 600;">← Quay lại kênh người bán</a>
            </div>
        @endif

        @if(session('success'))
            <div class="mayhen_pshop_notice is-success">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="mayhen_pshop_notice is-error">{{ $errors->first() }}</div>
        @endif

        {{-- Hàng đầu: Quay lại, logo/tên gian hàng, Chia sẻ, Giỏ hàng --}}
        <header class="mayhen_pshop_topbar">
            <div class="mayhen_pshop_brand">
                <a href="{{ $activeCategory ? route('partner_shops.show', $shop->slug) : route('shop.index') }}" class="mayhen_pshop_icon_btn" aria-label="Quay lại">←</a>
                @if($shop->logo_url)
                    <img src="{{ $shop->logo_url }}" alt="{{ $shop->name }}" class="mayhen_pshop_logo" width="36" height="36">
                @endif
                <div class="mayhen_pshop_shop_meta">
                    <h1 class="mayhen_pshop_shop_name">{{ $shop->name }}</h1>
                    <p class="mayhen_pshop_shop_sub">
                        {{ $activeCategory ? $activeCategory->name : ($shop->public_address ?: 'Gian hàng đối tác Mây Hẹn') }}
                    </p>
                </div>
            </div>
            <div class="mayhen_pshop_topbar_actions">
                <button type="button" class="mayhen_pshop_icon_btn" data-pshop-share="{{ route('partner_shops.show', $shop->slug) }}" data-pshop-share-title="{{ $shop->name }}">Chia sẻ</button>
                <a href="{{ route('partner_shops.cart.index') }}" class="mayhen_pshop_icon_btn" aria-label="Giỏ hàng">
                    Giỏ
                    @if(($cartCount ?? 0) > 0)
                        <span class="mayhen_pshop_cart_badge">{{ $cartCount }}</span>
                    @endif
                </a>
            </div>
        </header>

        {{-- Tìm kiếm trong gian hàng --}}
        <form action="{{ route('partner_shops.search', $shop->slug) }}" method="GET" class="mayhen_pshop_search_bar">
            @if($activeCategory)
                <input type="hidden" name="category" value="{{ $activeCategory->slug }}">
            @endif
            <input type="search" name="q" value="{{ $searchQuery }}" class="mayhen_pshop_input" placeholder="Tìm sản phẩm trong {{ $shop->name }}...">
            <button type="submit" class="mayhen_pshop_btn mayhen_pshop_btn_primary">Tìm</button>
        </form>

        {{-- Thanh danh mục cuộn ngang --}}
        <nav class="mayhen_pshop_cat_strip" aria-label="Danh mục gian hàng">
            <a href="{{ route('partner_shops.show', $shop->slug) }}" class="mayhen_pshop_cat_link {{ !$activeCategory ? 'is-active' : '' }}">Tất cả</a>
            @foreach($categories as $cat)
                <a href="{{ route('partner_shops.category', [$shop->slug, $cat->slug]) }}" class="mayhen_pshop_cat_link {{ $activeCategory && $activeCategory->id === $cat->id ? 'is-active' : '' }}">
                    {{ $cat->name }}
                </a>
            @endforeach
            <a href="{{ route('partner_shops.categories', $shop->slug) }}" class="mayhen_pshop_cat_link">Tất cả danh mục →</a>
        </nav>

        {{-- Hàng lọc & sắp xếp + chuyển chế độ lưới/danh sách --}}
        <div class="mayhen_pshop_filter_row">
            <form action="{{ url()->current() }}" method="GET" class="mayhen_pshop_filter_group">
                @if($searchQuery !== '')
                    <input type="hidden" name="q" value="{{ $searchQuery }}">
                @endif
                <select name="sort" class="mayhen_pshop_select" style="width: auto; min-height: 36px; padding: 4px 10px;" onchange="this.form.submit()">
                    <option value="default" {{ $sort === 'default' ? 'selected' : '' }}>Mặc định</option>
                    <option value="newest" {{ $sort === 'newest' ? 'selected' : '' }}>Mới nhất</option>
                    <option value="price_asc" {{ $sort === 'price_asc' ? 'selected' : '' }}>Giá thấp đến cao</option>
                    <option value="price_desc" {{ $sort === 'price_desc' ? 'selected' : '' }}>Giá cao đến thấp</option>
                </select>
                <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 13px; cursor: pointer;">
                    <input type="checkbox" name="in_stock" value="1" {{ request()->boolean('in_stock') ? 'checked' : '' }} onchange="this.form.submit()">
                    Còn hàng
                </label>
            </form>

            <div class="mayhen_pshop_view_toggle">
                <button type="button" class="mayhen_pshop_btn mayhen_pshop_btn_sm mayhen_pshop_btn_primary" data-pshop-view="grid">Lưới</button>
                <button type="button" class="mayhen_pshop_btn mayhen_pshop_btn_sm" data-pshop-view="list">Danh sách</button>
            </div>
        </div>

        {{-- Lưới sản phẩm liền nền trắng không khung bao --}}
        @if($products->isEmpty())
            <div style="padding: 40px 0; text-align: center; color: var(--pshop-muted); font-size: 14px;">
                Chưa có sản phẩm phù hợp trong gian hàng này.
            </div>
        @else
            <div id="mayhenPshopGrid" class="mayhen_pshop_grid">
                @foreach($products as $item)
                    @php
                        $stock = $item->effectiveStock();
                        $productUrl = route('partner_shops.product', [$shop->slug, $item->slug]);
                    @endphp
                    <article class="mayhen_pshop_item">
                        <a href="{{ $productUrl }}" class="mayhen_pshop_item_media">
                            @if($item->thumbnail_url)
                                <img src="{{ $item->thumbnail_url }}" alt="{{ $item->name }}" loading="lazy" width="320" height="320">
                            @else
                                <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#9A9086;font-size:12px;">Chưa có ảnh</div>
                            @endif
                        </a>
                        <div class="mayhen_pshop_item_body">
                            <a href="{{ $productUrl }}" class="mayhen_pshop_item_name">{{ $item->name }}</a>
                            @if($item->sku)
                                <span class="mayhen_pshop_item_sku">Mã: {{ $item->sku }}</span>
                            @endif
                            <div class="mayhen_pshop_item_price_row">
                                <span class="mayhen_pshop_price">{{ number_format($item->price_vnd, 0, ',', '.') }} đ</span>
                                @if($item->original_price_vnd && $item->original_price_vnd > $item->price_vnd)
                                    <span class="mayhen_pshop_price_old">{{ number_format($item->original_price_vnd, 0, ',', '.') }} đ</span>
                                @endif
                            </div>
                            <span class="mayhen_pshop_stock_note {{ $stock <= 0 ? 'is-out' : '' }}">
                                {{ $stock > 0 ? "Còn {$stock}" : 'Tạm hết hàng' }}
                            </span>
                            @if(empty($isPreview) && $stock > 0)
                                @if($item->hasVariants())
                                    <a href="{{ $productUrl }}" class="mayhen_pshop_btn mayhen_pshop_btn_sm" style="margin-top: 4px;">Chọn phân loại</a>
                                @else
                                    <form action="{{ route('partner_shops.cart.add') }}" method="POST" style="margin-top: 4px;" data-pshop-single-submit>
                                        @csrf
                                        <input type="hidden" name="product_id" value="{{ $item->id }}">
                                        <input type="hidden" name="quantity" value="1">
                                        <button type="submit" class="mayhen_pshop_btn mayhen_pshop_btn_sm" style="width: 100%;">+ Thêm giỏ</button>
                                    </form>
                                @endif
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            @if($products->hasPages())
                <div style="padding: 16px 0; border-top: 1px solid var(--pshop-line);">
                    {{ $products->links() }}
                </div>
            @endif
        @endif

        @if($shop->description || $shop->public_phone || $shop->public_email)
            <section class="mayhen_pshop_section" style="margin-top: 12px;">
                <h2 class="mayhen_pshop_section_title">Thông tin gian hàng</h2>
                @if($shop->description)
                    <p style="margin: 0 0 8px; font-size: 13.5px; color: var(--pshop-muted); line-height: 1.6;">{{ $shop->description }}</p>
                @endif
                <div style="display: flex; gap: 16px; flex-wrap: wrap; font-size: 13px; color: var(--pshop-ink);">
                    @if($shop->public_phone)<span>Điện thoại: <strong>{{ $shop->public_phone }}</strong></span>@endif
                    @if($shop->public_email)<span>Email: <strong>{{ $shop->public_email }}</strong></span>@endif
                    @if($shop->public_address)<span>Địa chỉ: <strong>{{ $shop->public_address }}</strong></span>@endif
                </div>
            </section>
        @endif
    </div>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/partner-shop.js') }}"></script>
@endpush
