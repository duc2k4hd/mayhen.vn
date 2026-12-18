@extends('client.layouts.partner-storefront')

@section('title', $shop->name.(isset($activeCategory) && $activeCategory ? ' — '.$activeCategory->name : ''))
@section('meta_description', $shop->description ?: "Gian hàng {$shop->name}")
@section('robots', 'noindex, follow')

@section('content')
@php
    $requestedPreview = request()->query('preview_theme');
    $themeKey = is_string($requestedPreview) && in_array($requestedPreview, \App\Services\PartnerShop\PartnerShopThemeRegistry::keys(), true)
        ? $requestedPreview
        : ($shop->theme_key ?? \App\Services\PartnerShop\PartnerShopThemeRegistry::DEFAULT_THEME);
    $theme = \App\Services\PartnerShop\PartnerShopThemeRegistry::get($themeKey);
    $layout = $theme['layout'];
    $promotions = $shop->promotions()->where('is_active', true)->latest('id')->limit(4)->get();
    $bannerImg = $shop->cover_url ?: ($products->first()?->thumbnail_url ?? $shop->logo_url);
    $promoProducts = $products->filter(fn ($p) => $p->original_price_vnd && $p->original_price_vnd > $p->price_vnd)->take(5);
@endphp

<div class="mayhen_sf_wrap">
    {{-- Danh mục cuộn ngang trên Mobile --}}
    @if($categories->isNotEmpty())
        <div class="mayhen_tm_mobile_cats" aria-label="Danh mục nhanh">
            <a href="{{ route('partner_shops.show', $shop->slug) }}" class="mayhen_tm_mobile_cat_chip {{ empty($activeCategory) ? 'is-active' : '' }}">Tất cả</a>
            @foreach($categories as $c)
                <a href="{{ route('partner_shops.category', [$shop->slug, $c->slug]) }}" class="mayhen_tm_mobile_cat_chip {{ isset($activeCategory) && $activeCategory && $activeCategory->id === $c->id ? 'is-active' : '' }}">{{ $c->name }}</a>
            @endforeach
        </div>
    @endif

    {{-- LAYOUT RIÊNG CHO MẪU 04 (Cột trái cố định: Danh mục + Sản phẩm khuyến mãi) --}}
    @if($layout === 'left_sidebar')
        <div class="mayhen_tm_left_layout">
            <aside style="display:grid;gap:14px;">
                <div class="mayhen_tm_cat_sidebar" style="display:block;">
                    <div class="mayhen_tm_cat_sidebar_title">Danh mục sản phẩm</div>
                    <a href="{{ route('partner_shops.show', $shop->slug) }}" class="{{ empty($activeCategory) ? 'is-active' : '' }}"><span>Tất cả sản phẩm</span><span>›</span></a>
                    @foreach($categories as $c)
                        <a href="{{ route('partner_shops.category', [$shop->slug, $c->slug]) }}" class="{{ isset($activeCategory) && $activeCategory && $activeCategory->id === $c->id ? 'is-active' : '' }}"><span>{{ $c->name }}</span><span>›</span></a>
                    @endforeach
                </div>
                @if($promoProducts->isNotEmpty())
                <div class="mayhen_tm_cat_sidebar" style="display:block;">
                    <div class="mayhen_tm_cat_sidebar_title">Sản phẩm khuyến mãi</div>
                    @foreach($promoProducts->take(4) as $pp)
                        <a href="{{ route('partner_shops.product', [$shop->slug, $pp->slug]) }}" style="gap:8px;justify-content:flex-start;">
                            @if($pp->thumbnail_url)<img src="{{ $pp->thumbnail_url }}" alt="" style="width:42px;height:42px;object-fit:cover;border-radius:4px;flex-shrink:0;">@endif
                            <div style="min-width:0;">
                                <div style="font-size:12px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $pp->name }}</div>
                                <div style="font-size:12px;font-weight:700;color:var(--tm-primary);">{{ number_format($pp->price_vnd,0,',','.') }}đ</div>
                            </div>
                        </a>
                    @endforeach
                </div>
                @endif
            </aside>
            <div>
                <div class="mayhen_tm_banner_main" style="margin-bottom:16px;">
                    @if($bannerImg)<img src="{{ $bannerImg }}" alt="{{ $shop->name }}">@endif
                    <div class="mayhen_tm_banner_content">
                        <h1 class="mayhen_tm_banner_title">{{ $shop->name }}</h1>
                        <p class="mayhen_tm_banner_desc">{{ $shop->description ?: 'Khám phá toàn bộ sản phẩm chất lượng được tuyển chọn.' }}</p>
                        <a href="#san-pham-shop" class="mayhen_tm_banner_cta">Mua sắm ngay →</a>
                    </div>
                </div>
    @else
        {{-- HERO 3 CỘT / 2 CỘT / FULL BANNER / DIRECTORY --}}
        <section class="mayhen_tm_hero is-{{ $layout }}">
            @if(in_array($layout, ['hero_3col', 'hero_2col'], true))
                <aside class="mayhen_tm_cat_sidebar">
                    <div class="mayhen_tm_cat_sidebar_title">Danh mục sản phẩm</div>
                    <a href="{{ route('partner_shops.show', $shop->slug) }}" class="{{ empty($activeCategory) ? 'is-active' : '' }}"><span>Tất cả sản phẩm</span><span>›</span></a>
                    @foreach($categories as $c)
                        <a href="{{ route('partner_shops.category', [$shop->slug, $c->slug]) }}" class="{{ isset($activeCategory) && $activeCategory && $activeCategory->id === $c->id ? 'is-active' : '' }}"><span>{{ $c->name }}</span><span>›</span></a>
                    @endforeach
                </aside>
            @endif

            <div class="mayhen_tm_banner_main">
                @if($bannerImg)<img src="{{ $bannerImg }}" alt="{{ $shop->name }}">@endif
                <div class="mayhen_tm_banner_content">
                    <h1 class="mayhen_tm_banner_title">{{ $shop->name }}</h1>
                    <p class="mayhen_tm_banner_desc">{{ $shop->description ?: 'Chào mừng bạn ghé thăm gian hàng chính thức.' }}</p>
                    <a href="#san-pham-shop" class="mayhen_tm_banner_cta">Khám phá {{ $products->total() }} sản phẩm →</a>
                </div>
            </div>

            @if(in_array($layout, ['hero_3col', 'directory_2col'], true))
                <div class="mayhen_tm_hero_side">
                    <div class="mayhen_tm_side_box is-accent">
                        <div style="font-size:11px;font-weight:700;text-transform:uppercase;opacity:0.9;">Ưu đãi hôm nay</div>
                        <strong style="font-size:18px;">FLASH SALE</strong>
                        <span style="font-size:12.5px;opacity:0.92;">{{ $promoProducts->count() }} sản phẩm đang giảm giá sâu</span>
                    </div>
                    <div class="mayhen_tm_side_box">
                        <div style="font-size:11.5px;font-weight:700;color:var(--tm-primary);text-transform:uppercase;">Hỗ trợ khách hàng</div>
                        @if($shop->public_phone)<strong style="font-size:16px;">{{ $shop->public_phone }}</strong>@endif
                        <span style="font-size:12px;color:var(--tm-muted);">{{ $shop->working_hours ?: 'Tư vấn tận tâm mỗi ngày' }}</span>
                    </div>
                </div>
            @endif
        </section>
    @endif

    {{-- DẢI CAM KẾT DỊCH VỤ --}}
    @if($theme['has_trust_bar'])
        <div class="mayhen_tm_trust_bar">
            <div class="mayhen_tm_trust_item"><span class="mayhen_tm_trust_dot">✓</span><div><strong>Chính hãng 100%</strong><div style="font-size:11.5px;color:var(--tm-muted);">Cam kết đúng mô tả</div></div></div>
            <div class="mayhen_tm_trust_item"><span class="mayhen_tm_trust_dot">⚡</span><div><strong>Giao hàng nhanh</strong><div style="font-size:11.5px;color:var(--tm-muted);">Đóng gói cẩn thận</div></div></div>
            <div class="mayhen_tm_trust_item"><span class="mayhen_tm_trust_dot">↺</span><div><strong>Đổi trả linh hoạt</strong><div style="font-size:11.5px;color:var(--tm-muted);">Hỗ trợ tận tình</div></div></div>
            <div class="mayhen_tm_trust_item"><span class="mayhen_tm_trust_dot">★</span><div><strong>Tư vấn trực tiếp</strong><div style="font-size:11.5px;color:var(--tm-muted);">{{ $shop->public_phone ?: 'Qua giỏ hàng & Zalo' }}</div></div></div>
        </div>
    @endif

    {{-- DẢI MÃ GIẢM GIÁ THẬT CỦA SHOP --}}
    @if($theme['has_vouchers'] && $promotions->isNotEmpty())
        <div class="mayhen_tm_vouchers">
            @foreach($promotions as $promo)
                <div class="mayhen_tm_voucher">
                    <div style="min-width:0;">
                        <div style="font-weight:800;font-size:13.5px;color:var(--tm-primary);">{{ $promo->code }}</div>
                        <div style="font-size:12px;color:var(--tm-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $promo->name }}</div>
                    </div>
                    <button type="button" class="mayhen_tm_voucher_btn" onclick="navigator.clipboard?.writeText('{{ $promo->code }}');this.textContent='Đã lưu';">Sao chép</button>
                </div>
            @endforeach
        </div>
    @endif

    {{-- KHỐI FLASH SALE / KHUYẾN MÃI NỔI BẬT --}}
    @if($theme['has_flash_sale'] && $promoProducts->isNotEmpty() && empty($activeCategory) && !request('q'))
        <section class="mayhen_tm_block">
            <div class="mayhen_tm_block_head">
                <h2 class="mayhen_tm_block_title">⚡ Khuyến mãi hấp dẫn · Deal giá sốc</h2>
                <a href="{{ route('partner_shops.products', $shop->slug) }}" style="font-size:13px;font-weight:700;color:var(--tm-primary);text-decoration:none;">Xem tất cả ›</a>
            </div>
            <div class="mayhen_tm_grid">
                @foreach($promoProducts as $fp)
                    @php
                        $pct = (int) round((($fp->original_price_vnd - $fp->price_vnd) / $fp->original_price_vnd) * 100);
                    @endphp
                    <article class="mayhen_tm_card">
                        <a href="{{ route('partner_shops.product', [$shop->slug, $fp->slug]) }}" class="mayhen_tm_card_media">
                            @if($fp->thumbnail_url)<img src="{{ $fp->thumbnail_url }}" alt="{{ $fp->name }}" loading="lazy">@endif
                            <span class="mayhen_tm_discount">-{{ $pct }}%</span>
                        </a>
                        <div class="mayhen_tm_card_body">
                            <a href="{{ route('partner_shops.product', [$shop->slug, $fp->slug]) }}" class="mayhen_tm_card_title">{{ $fp->name }}</a>
                            <div class="mayhen_tm_price_row">
                                <span class="mayhen_tm_price">{{ number_format($fp->price_vnd, 0, ',', '.') }}đ</span>
                                <span class="mayhen_tm_price_old">{{ number_format($fp->original_price_vnd, 0, ',', '.') }}đ</span>
                            </div>
                            <a href="{{ route('partner_shops.product', [$shop->slug, $fp->slug]) }}" class="mayhen_tm_buy_btn">Xem & Mua ngay</a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- KHỐI SẢN PHẨM CHÍNH + SẮP XẾP + CHUYỂN LƯỚI / DANH SÁCH --}}
    <section id="san-pham-shop" class="mayhen_tm_block">
        <div class="mayhen_tm_block_head">
            <h2 class="mayhen_tm_block_title">
                @if(request('q'))
                    Kết quả tìm kiếm: "{{ request('q') }}" ({{ $products->total() }})
                @elseif(isset($activeCategory) && $activeCategory)
                    {{ $activeCategory->name }} ({{ $products->total() }})
                @else
                    Sản phẩm nổi bật ({{ $products->total() }})
                @endif
            </h2>
            <div class="mayhen_pshop_toolbar_right">
                <form method="GET" action="{{ url()->current() }}">
                    @if(request('q'))<input type="hidden" name="q" value="{{ request('q') }}">@endif
                    @if(request('preview_theme'))<input type="hidden" name="preview_theme" value="{{ request('preview_theme') }}">@endif
                    <select name="sort" class="mayhen_pshop_select" onchange="this.form.submit()" aria-label="Sắp xếp sản phẩm">
                        <option value="latest" @selected(request('sort', 'latest') === 'latest')>Mới nhất</option>
                        <option value="price_asc" @selected(request('sort') === 'price_asc')>Giá tăng dần</option>
                        <option value="price_desc" @selected(request('sort') === 'price_desc')>Giá giảm dần</option>
                    </select>
                </form>
                <div class="mayhen_pshop_view_toggle" role="group" aria-label="Chế độ xem">
                    <button type="button" class="mayhen_pshop_view_btn is-active" data-pshop-view="grid" aria-label="Lưới">⊞</button>
                    <button type="button" class="mayhen_pshop_view_btn" data-pshop-view="list" aria-label="Danh sách">☰</button>
                </div>
            </div>
        </div>

        @if($products->isEmpty())
            <p style="padding:28px 0;text-align:center;color:var(--tm-muted);">Chưa có sản phẩm phù hợp.</p>
        @else
            <div class="mayhen_tm_grid" data-pshop-grid>
                @foreach($products as $product)
                    @php
                        $stock = $product->effectiveStock();
                        $hasDiscount = $product->original_price_vnd && $product->original_price_vnd > $product->price_vnd;
                        $discountPct = $hasDiscount ? (int) round((($product->original_price_vnd - $product->price_vnd) / $product->original_price_vnd) * 100) : 0;
                    @endphp
                    <article class="mayhen_tm_card">
                        <a href="{{ route('partner_shops.product', [$shop->slug, $product->slug]) }}" class="mayhen_tm_card_media">
                            @if($product->thumbnail_url)
                                <img src="{{ $product->thumbnail_url }}" alt="{{ $product->name }}" loading="lazy" width="320" height="320">
                            @endif
                            @if($discountPct > 0)<span class="mayhen_tm_discount">-{{ $discountPct }}%</span>@endif
                            @if($stock <= 0)<span class="mayhen_sf_oos_tag">Hết hàng</span>@endif
                        </a>
                        <div class="mayhen_tm_card_body">
                            <a href="{{ route('partner_shops.product', [$shop->slug, $product->slug]) }}" class="mayhen_tm_card_title">{{ $product->name }}</a>
                            <div class="mayhen_tm_price_row">
                                <span class="mayhen_tm_price">{{ number_format($product->price_vnd, 0, ',', '.') }}đ</span>
                                @if($hasDiscount)
                                    <span class="mayhen_tm_price_old">{{ number_format($product->original_price_vnd, 0, ',', '.') }}đ</span>
                                @endif
                            </div>
                            <div style="font-size:11.5px;color:var(--tm-muted);">
                                {{ $stock > 0 ? "Còn {$stock} sản phẩm" : 'Tạm hết hàng' }}
                            </div>
                            <a href="{{ route('partner_shops.product', [$shop->slug, $product->slug]) }}" class="mayhen_tm_buy_btn">
                                {{ $stock > 0 ? 'Thêm vào giỏ' : 'Xem chi tiết' }}
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
            <div style="margin-top:16px;">{{ $products->links() }}</div>
        @endif
    </section>

    @if($layout === 'left_sidebar')
            </div>
        </div>
    @endif
</div>
@endsection
