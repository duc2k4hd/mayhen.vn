@extends('client.layouts.partner-storefront')

@section('title', $shop->name.(isset($activeCategory) && $activeCategory ? ' — '.$activeCategory->name : ''))
@section('meta_description', $shop->description ?: "Gian hàng {$shop->name}")
@section('robots', 'noindex, follow')

@section('content')
@if($shop->cover_url)
    <div class="mayhen_sf_hero_cover">
        <img src="{{ $shop->cover_url }}" alt="{{ $shop->name }}">
    </div>
@endif

<div class="mayhen_sf_wrap">
    <section class="mayhen_sf_store_intro">
        <div>
            <h1 class="mayhen_sf_store_title">{{ $shop->name }}</h1>
            @if($shop->description)
                <p class="mayhen_sf_store_desc">{{ $shop->description }}</p>
            @endif
            <div class="mayhen_sf_store_meta">
                <span><strong>{{ $products->total() }}</strong> sản phẩm</span>
                @if($shop->working_hours)<span>Giờ mở cửa: {{ $shop->working_hours }}</span>@endif
                @if($shop->public_address)<span>{{ $shop->public_address }}</span>@endif
            </div>
        </div>
        @if($shop->public_phone)
            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $shop->public_phone) }}" class="mayhen_pshop_btn mayhen_pshop_btn_sm">
                Gọi tư vấn · {{ $shop->public_phone }}
            </a>
        @endif
    </section>

    {{-- Thanh danh mục dạng tab gạch chân --}}
    @if($categories->isNotEmpty())
        <nav class="mayhen_pshop_cat_strip" aria-label="Danh mục gian hàng">
            <a href="{{ route('partner_shops.show', $shop->slug) }}"
               class="mayhen_pshop_cat_link {{ empty($activeCategory) ? 'is-active' : '' }}">
                Tất cả sản phẩm
            </a>
            @foreach($categories as $cat)
                <a href="{{ route('partner_shops.category', [$shop->slug, $cat->slug]) }}"
                   class="mayhen_pshop_cat_link {{ isset($activeCategory) && $activeCategory && $activeCategory->id === $cat->id ? 'is-active' : '' }}">
                    {{ $cat->name }}
                </a>
            @endforeach
        </nav>
    @endif

    {{-- Thanh công cụ sắp xếp & chuyển đổi Lưới / Danh sách --}}
    <div class="mayhen_pshop_toolbar">
        <div class="mayhen_pshop_count">
            @if(request('q'))
                Kết quả cho "<strong>{{ request('q') }}</strong>": {{ $products->total() }} sản phẩm
            @elseif(isset($activeCategory) && $activeCategory)
                Danh mục <strong>{{ $activeCategory->name }}</strong> · {{ $products->total() }} sản phẩm
            @else
                Hiển thị {{ $products->count() }} / {{ $products->total() }} sản phẩm
            @endif
        </div>

        <div class="mayhen_pshop_toolbar_right">
            <form method="GET" action="{{ url()->current() }}">
                @if(request('q'))<input type="hidden" name="q" value="{{ request('q') }}">@endif
                <select name="sort" class="mayhen_pshop_select" onchange="this.form.submit()" aria-label="Sắp xếp sản phẩm">
                    <option value="latest" @selected(request('sort', 'latest') === 'latest')>Mới nhất</option>
                    <option value="price_asc" @selected(request('sort') === 'price_asc')>Giá thấp đến cao</option>
                    <option value="price_desc" @selected(request('sort') === 'price_desc')>Giá cao đến thấp</option>
                </select>
            </form>

            <div class="mayhen_pshop_view_toggle" role="group" aria-label="Chế độ xem">
                <button type="button" class="mayhen_pshop_view_btn is-active" data-pshop-view="grid" aria-label="Xem dạng lưới">
                    <svg viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" stroke-width="1.8" fill="none"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
                </button>
                <button type="button" class="mayhen_pshop_view_btn" data-pshop-view="list" aria-label="Xem dạng danh sách">
                    <svg viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" stroke-width="1.8" fill="none"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>
                </button>
            </div>
        </div>
    </div>

    {{-- Lưới sản phẩm chuẩn E-commerce cao cấp --}}
    @if($products->isEmpty())
        <div style="padding:48px 0;text-align:center;color:var(--pshop-muted);">
            <p style="margin:0 0 12px;">Chưa tìm thấy sản phẩm phù hợp.</p>
            <a href="{{ route('partner_shops.show', $shop->slug) }}" class="mayhen_pshop_btn mayhen_pshop_btn_sm">Xem tất cả sản phẩm</a>
        </div>
    @else
        <div class="mayhen_pshop_grid" data-pshop-grid>
            @foreach($products as $product)
                @php
                    $stock = $product->effectiveStock();
                    $hasDiscount = $product->original_price_vnd && $product->original_price_vnd > $product->price_vnd;
                    $discountPct = $hasDiscount ? (int) round((($product->original_price_vnd - $product->price_vnd) / $product->original_price_vnd) * 100) : 0;
                    $variantsCount = count($product->normalizedVariants());
                @endphp
                <article class="mayhen_pshop_item">
                    <a href="{{ route('partner_shops.product', [$shop->slug, $product->slug]) }}" class="mayhen_pshop_item_media">
                        @if($product->thumbnail_url)
                            <img src="{{ $product->thumbnail_url }}" alt="{{ $product->name }}" loading="lazy" width="360" height="450">
                        @endif
                        @if($discountPct > 0)
                            <span class="mayhen_sf_discount_tag">-{{ $discountPct }}%</span>
                        @endif
                        @if($stock <= 0)
                            <span class="mayhen_sf_oos_tag">Hết hàng</span>
                        @endif
                    </a>
                    <div style="min-width:0;flex:1;">
                        <a href="{{ route('partner_shops.product', [$shop->slug, $product->slug]) }}" class="mayhen_pshop_item_name">{{ $product->name }}</a>
                        <div class="mayhen_pshop_item_price_row">
                            <span class="mayhen_pshop_price">{{ number_format($product->price_vnd, 0, ',', '.') }}đ</span>
                            @if($hasDiscount)
                                <span class="mayhen_pshop_price_old">{{ number_format($product->original_price_vnd, 0, ',', '.') }}đ</span>
                            @endif
                        </div>
                        <div class="mayhen_pshop_stock_note {{ $stock <= 0 ? 'is-out' : '' }}">
                            @if($stock <= 0)
                                Tạm hết hàng
                            @elseif($variantsCount > 0)
                                {{ $variantsCount }} phân loại · Còn {{ $stock }}
                            @else
                                Còn {{ $stock }} sản phẩm
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div style="padding-bottom:24px;">
            {{ $products->links() }}
        </div>
    @endif
</div>
@endsection
