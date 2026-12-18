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
    $bestSellers = $products->take(6);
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

    {{-- ================= BỐ CỤC ĐẶC THÙ TỪNG MẪU ================= --}}
    @if($themeKey === 'tech-red-sidebar')
        {{-- MẪU 04 (NShop Đỏ): Cột trái cố định Danh mục + SP khuyến mãi, Cột phải Banner + Danh mục vát đỏ --}}
        <div class="mayhen_tm_left_layout">
            <aside style="display:grid;gap:14px;">
                <div class="mayhen_tm_cat_sidebar" style="display:block;">
                    <div class="mayhen_tm_cat_sidebar_title">Danh mục sản phẩm</div>
                    <a href="{{ route('partner_shops.show', $shop->slug) }}" class="{{ empty($activeCategory) ? 'is-active' : '' }}"><span>Tất cả sản phẩm</span><span>›</span></a>
                    @foreach($categories as $c)
                        <a href="{{ route('partner_shops.category', [$shop->slug, $c->slug]) }}" class="{{ isset($activeCategory) && $activeCategory && $activeCategory->id === $c->id ? 'is-active' : '' }}"><span>{{ $c->name }}</span><span>›</span></a>
                    @endforeach
                </div>
                <div class="mayhen_tm_cat_sidebar" style="display:block;">
                    <div class="mayhen_tm_cat_sidebar_title">Sản phẩm khuyến mãi</div>
                    @foreach($bestSellers->take(5) as $pp)
                        <a href="{{ route('partner_shops.product', [$shop->slug, $pp->slug]) }}" style="gap:8px;justify-content:flex-start;">
                            @if($pp->thumbnail_url)<img src="{{ $pp->thumbnail_url }}" alt="" style="width:46px;height:46px;object-fit:cover;border-radius:4px;flex-shrink:0;">@endif
                            <div style="min-width:0;">
                                <div style="font-size:12px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $pp->name }}</div>
                                <div style="font-size:12.5px;font-weight:800;color:var(--tm-primary);">{{ number_format($pp->price_vnd,0,',','.') }}đ</div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </aside>
            <div>
                <div class="mayhen_tm_banner_main" style="margin-bottom:16px;">
                    @if($bannerImg)<img src="{{ $bannerImg }}" alt="{{ $shop->name }}">@endif
                    <div class="mayhen_tm_banner_content">
                        <h1 class="mayhen_tm_banner_title">{{ $shop->name }}</h1>
                        <p class="mayhen_tm_banner_desc">{{ $shop->description ?: 'Chuyên cung cấp sản phẩm chính hãng, giao nhanh toàn quốc.' }}</p>
                        <a href="#san-pham-shop" class="mayhen_tm_banner_cta">Khám phá ngay →</a>
                    </div>
                </div>
    @elseif($themeKey === 'chosim-green')
        {{-- MẪU 02 (Chợ Sim 247 Xanh Lá): 2 cột — Trái là hộp tìm kiếm xanh đậm + danh mục; Phải là hộp Hỗ trợ khách hàng --}}
        <section class="mayhen_tm_hero is-directory_2col">
            <div>
                <div class="mayhen_tm_dir_search">
                    <h1 style="margin:0 0 8px;font-size:20px;font-weight:800;">Tra cứu nhanh tại {{ $shop->name }}</h1>
                    <form action="{{ route('partner_shops.search', $shop->slug) }}" method="GET" style="display:flex;gap:6px;margin-bottom:8px;">
                        <input type="search" name="q" value="{{ request('q') }}" placeholder="Nhập tên sản phẩm, mã SKU cần tìm..." style="flex:1;height:40px;padding:0 12px;border:0;border-radius:4px;font-size:14px;">
                        <button type="submit" style="height:40px;padding:0 18px;border:0;border-radius:4px;background:#F59E0B;color:#fff;font-weight:800;cursor:pointer;">TÌM KIẾM</button>
                    </form>
                    <div style="font-size:12px;opacity:0.9;">• {{ $products->total() }} sản phẩm chính hãng · Giao hàng tận nơi · Tư vấn trực tiếp {{ $shop->public_phone ?: '24/7' }}</div>
                </div>
                @if($categories->isNotEmpty())
                    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:6px;background:#fff;padding:12px;border:1px solid var(--tm-line);border-radius:6px;">
                        @foreach($categories as $c)
                            <a href="{{ route('partner_shops.category', [$shop->slug, $c->slug]) }}" style="padding:7px 10px;border:1px solid #E5E7EB;border-radius:4px;color:var(--tm-ink);text-decoration:none;font-size:12.5px;font-weight:600;text-align:center;">{{ $c->name }}</a>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="mayhen_tm_hero_side">
                <div class="mayhen_tm_side_box" style="border-top:3px solid var(--tm-primary);">
                    <div style="font-weight:800;color:var(--tm-primary);font-size:13px;text-transform:uppercase;">Hỗ trợ khách hàng</div>
                    <div style="font-size:12.5px;color:var(--tm-muted);">{{ $shop->working_hours ?: '08:00 - 21:00 hàng ngày' }}</div>
                    @if($shop->public_phone)<div style="font-size:18px;font-weight:800;color:#0B7A3B;margin-top:4px;">☎ {{ $shop->public_phone }}</div>@endif
                    @if($shop->public_email)<div style="font-size:12px;color:var(--tm-muted);">{{ $shop->public_email }}</div>@endif
                </div>
                <div class="mayhen_tm_side_box is-accent">
                    <strong>CAM KẾT CHÍNH HÃNG</strong>
                    <span style="font-size:12px;opacity:0.92;">Kiểm tra hàng trước khi thanh toán · Đổi trả nhanh chóng</span>
                </div>
            </div>
        </section>
    @else
        {{-- CÁC MẪU HERO 3 CỘT / 2 CỘT / FULL BANNER --}}
        @if($themeKey === 'b2b-amber')
            <div class="mayhen_tm_subbanners_3" style="margin-top:14px;">
                <div class="mayhen_tm_promo_banner"><strong>Báo giá & Đặt hàng nhanh</strong><span style="font-size:12.5px;color:var(--tm-muted);">Xử lý đơn trong ngày, hỗ trợ số lượng lớn</span></div>
                <div class="mayhen_tm_promo_banner"><strong>Hàng sẵn kho giao ngay</strong><span style="font-size:12.5px;color:var(--tm-muted);">Kiểm soát tồn kho theo thời gian thực</span></div>
                <div class="mayhen_tm_promo_banner"><strong>Đảm bảo chất lượng</strong><span style="font-size:12.5px;color:var(--tm-muted);">Chính sách bảo hành & đổi trả minh bạch</span></div>
            </div>
        @endif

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

            <div>
                <div class="mayhen_tm_banner_main">
                    @if($bannerImg)<img src="{{ $bannerImg }}" alt="{{ $shop->name }}">@endif
                    <div class="mayhen_tm_banner_content">
                        <h1 class="mayhen_tm_banner_title">{{ $shop->name }}</h1>
                        <p class="mayhen_tm_banner_desc">{{ $shop->description ?: 'Chào mừng bạn ghé thăm gian hàng chính thức.' }}</p>
                        <a href="#san-pham-shop" class="mayhen_tm_banner_cta">Khám phá {{ $products->total() }} sản phẩm →</a>
                    </div>
                </div>
                @if($themeKey === 'shopee-orange')
                    <div class="mayhen_tm_subbanners_2">
                        <a href="#san-pham-shop" class="mayhen_tm_subbanner_tile"><strong>TƯNG BỪNG ƯU ĐÃI</strong><span style="font-size:12px;opacity:0.9;">Giảm sốc nhiều sản phẩm hot</span></a>
                        <a href="#san-pham-shop" class="mayhen_tm_subbanner_tile is-alt"><strong>BỘ SƯU TẬP MỚI</strong><span style="font-size:12px;opacity:0.9;">Cập nhật mẫu mới mỗi tuần</span></a>
                    </div>
                @endif
            </div>

            @if($layout === 'hero_3col')
                <div class="mayhen_tm_hero_side">
                    <div class="mayhen_tm_side_box is-accent">
                        <div style="font-size:11px;font-weight:700;text-transform:uppercase;opacity:0.9;">Ưu đãi nổi bật</div>
                        <strong style="font-size:19px;">FLASH SALE</strong>
                        <span style="font-size:12.5px;opacity:0.92;">{{ $promoProducts->count() }} sản phẩm đang giảm giá sâu</span>
                    </div>
                    <div class="mayhen_tm_side_box">
                        <div style="font-size:11.5px;font-weight:700;color:var(--tm-primary);text-transform:uppercase;">Tư vấn & Đặt hàng</div>
                        @if($shop->public_phone)<strong style="font-size:16px;">{{ $shop->public_phone }}</strong>@endif
                        <span style="font-size:12px;color:var(--tm-muted);">{{ $shop->working_hours ?: 'Mở cửa mỗi ngày' }}</span>
                    </div>
                    @if(in_array($themeKey, ['laptop-crimson', 'cellphones-red'], true))
                        <div class="mayhen_tm_side_box" style="background:#18181B;color:#FFFFFF;border-color:#18181B;">
                            <strong style="font-size:13.5px;">TRẢ GÓP & GIAO NHANH</strong>
                            <span style="font-size:12px;opacity:0.85;">Đặt online giữ hàng ngay lập tức</span>
                        </div>
                    @endif
                </div>
            @endif
        </section>
    @endif

    {{-- DẢI DANH MỤC TRÒN NỔI BẬT (Mẫu 03 Health Blue & Mẫu 11 Chợ Tốt) --}}
    @if(in_array($themeKey, ['health-blue', 'chotot-gold'], true) && $categories->isNotEmpty())
        <div class="mayhen_tm_cat_circles">
            @foreach($categories->take(6) as $cc)
                <a href="{{ route('partner_shops.category', [$shop->slug, $cc->slug]) }}" class="mayhen_tm_cat_circle_item">
                    <span class="mayhen_tm_cat_circle_thumb">
                        @if($cc->image_url)
                            <img src="{{ $cc->image_url }}" alt="{{ $cc->name }}">
                        @else
                            {{ mb_strtoupper(mb_substr($cc->name, 0, 1)) }}
                        @endif
                    </span>
                    <span>{{ $cc->name }}</span>
                </a>
            @endforeach
        </div>
    @endif

    {{-- 3 BANNER ƯU ĐÃI NGANG (Mẫu 12 Mỹ phẩm Hồng) --}}
    @if($themeKey === 'beauty-pink')
        <div class="mayhen_tm_subbanners_3">
            <div class="mayhen_tm_promo_banner"><strong style="color:var(--tm-primary);">GIAO HÀNG NHANH</strong><span style="font-size:12.5px;color:var(--tm-muted);">Đóng gói tinh tế, giao tận tay toàn quốc</span></div>
            <div class="mayhen_tm_promo_banner"><strong style="color:var(--tm-primary);">SIÊU KHUYẾN MÃI</strong><span style="font-size:12.5px;color:var(--tm-muted);">Nhiều ưu đãi & mã giảm giá độc quyền</span></div>
            <div class="mayhen_tm_promo_banner"><strong style="color:var(--tm-primary);">CAM KẾT CHÍNH HÃNG</strong><span style="font-size:12.5px;color:var(--tm-muted);">Đổi trả dễ dàng theo chính sách gian hàng</span></div>
        </div>
    @endif

    {{-- DẢI CAM KẾT DỊCH VỤ --}}
    @if($theme['has_trust_bar'])
        <div class="mayhen_tm_trust_bar">
            <div class="mayhen_tm_trust_item"><span class="mayhen_tm_trust_dot">✓</span><div><strong>Chính hãng 100%</strong><div style="font-size:11.5px;color:var(--tm-muted);">Cam kết đúng mô tả</div></div></div>
            <div class="mayhen_tm_trust_item"><span class="mayhen_tm_trust_dot">⚡</span><div><strong>Giao hàng nhanh</strong><div style="font-size:11.5px;color:var(--tm-muted);">Đóng gói cẩn thận</div></div></div>
            <div class="mayhen_tm_trust_item"><span class="mayhen_tm_trust_dot">↺</span><div><strong>Đổi trả linh hoạt</strong><div style="font-size:11.5px;color:var(--tm-muted);">Hỗ trợ tận tình</div></div></div>
            <div class="mayhen_tm_trust_item"><span class="mayhen_tm_trust_dot">★</span><div><strong>Tư vấn trực tiếp</strong><div style="font-size:11.5px;color:var(--tm-muted);">{{ $shop->public_phone ?: 'Hỗ trợ nhanh' }}</div></div></div>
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

    {{-- KHỐI TOP BÁN CHẠY NẰM NGANG 3 CỘT (Mẫu 01 Shopee & Mẫu 07 Cây Xanh) --}}
    @if(in_array($themeKey, ['shopee-orange', 'plant-fresh'], true) && $bestSellers->isNotEmpty() && empty($activeCategory) && !request('q'))
        <section class="mayhen_tm_block">
            <div class="mayhen_tm_block_head" style="justify-content:center;">
                <h2 class="mayhen_tm_block_title">🔥 {{ $themeKey === 'shopee-orange' ? 'Top bán chạy nhất tuần' : 'Sản phẩm bán chạy' }}</h2>
            </div>
            <div class="mayhen_tm_horiz_grid">
                @foreach($bestSellers as $bs)
                    @php
                        $pct = ($bs->original_price_vnd && $bs->original_price_vnd > $bs->price_vnd)
                            ? (int) round((($bs->original_price_vnd - $bs->price_vnd) / $bs->original_price_vnd) * 100) : 0;
                    @endphp
                    <article class="mayhen_tm_horiz_card">
                        <a href="{{ route('partner_shops.product', [$shop->slug, $bs->slug]) }}" class="mayhen_tm_horiz_media">
                            @if($bs->thumbnail_url)<img src="{{ $bs->thumbnail_url }}" alt="{{ $bs->name }}" loading="lazy">@endif
                            @if($pct > 0)<span class="mayhen_tm_discount">-{{ $pct }}%</span>@endif
                        </a>
                        <div style="flex:1;min-width:0;display:flex;flex-direction:column;gap:4px;">
                            <a href="{{ route('partner_shops.product', [$shop->slug, $bs->slug]) }}" class="mayhen_tm_card_title">{{ $bs->name }}</a>
                            <div style="color:#F59E0B;font-size:11px;">★★★★★</div>
                            <div class="mayhen_tm_price_row">
                                <span class="mayhen_tm_price">{{ number_format($bs->price_vnd,0,',','.') }}đ</span>
                                @if($pct > 0)<span class="mayhen_tm_price_old">{{ number_format($bs->original_price_vnd,0,',','.') }}đ</span>@endif
                            </div>
                            <a href="{{ route('partner_shops.product', [$shop->slug, $bs->slug]) }}" class="mayhen_tm_buy_btn" style="height:30px;font-size:12px;">Thêm vào giỏ</a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- KHỐI FLASH SALE NỀN ĐẬM CÓ ĐẾM NGƯỢC (Mẫu 03 Health Blue & Mẫu 09 Lazada) --}}
    @if(in_array($themeKey, ['health-blue', 'lazada-vibrant'], true) && $promoProducts->isNotEmpty() && empty($activeCategory) && !request('q'))
        <section class="mayhen_tm_flash_banner">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:14px;">
                <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
                    <h2 style="margin:0;font-size:17px;font-weight:800;">⚡ {{ $themeKey === 'lazada-vibrant' ? 'DEAL CHỚP NHOÁNG' : 'KHUYẾN MÃI HẤP DẪN' }}</h2>
                    <div class="mayhen_tm_countdown" aria-label="Thời gian ưu đãi">
                        <span class="mayhen_tm_cd_box">08</span><span>:</span><span class="mayhen_tm_cd_box">25</span><span>:</span><span class="mayhen_tm_cd_box">00</span>
                    </div>
                </div>
                <a href="{{ route('partner_shops.products', $shop->slug) }}" style="color:inherit;font-size:12.5px;font-weight:700;text-decoration:none;border:1px solid currentColor;padding:4px 10px;border-radius:4px;">Xem tất cả ›</a>
            </div>
            <div class="mayhen_tm_grid">
                @foreach($promoProducts as $fp)
                    @php $pct = (int) round((($fp->original_price_vnd - $fp->price_vnd) / $fp->original_price_vnd) * 100); @endphp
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
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- KHỐI SẢN PHẨM CHÍNH --}}
    <section id="san-pham-shop" class="mayhen_tm_block">
        <div class="mayhen_tm_block_head">
            <h2 class="mayhen_tm_block_title">
                @if(request('q'))
                    Kết quả tìm kiếm: "{{ request('q') }}" ({{ $products->total() }})
                @elseif(isset($activeCategory) && $activeCategory)
                    {{ $activeCategory->name }} ({{ $products->total() }})
                @else
                    Tất cả sản phẩm ({{ $products->total() }})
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

        @if($themeKey === 'beauty-pink' && $categories->isNotEmpty())
            <div class="mayhen_tm_beauty_split">
                <div class="mayhen_tm_beauty_side">
                    <div class="mayhen_tm_cat_sidebar_title">Ngành hàng</div>
                    @foreach($categories as $bc)
                        <a href="{{ route('partner_shops.category', [$shop->slug, $bc->slug]) }}" style="display:block;padding:9px 12px;border-bottom:1px solid #F3F4F6;color:var(--tm-ink);text-decoration:none;font-size:13px;">{{ $bc->name }}</a>
                    @endforeach
                </div>
                <div>
        @endif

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

        @if($themeKey === 'beauty-pink' && $categories->isNotEmpty())
                </div>
            </div>
        @endif
    </section>

    @if($themeKey === 'tech-red-sidebar')
            </div>
        </div>
    @endif
</div>
@endsection
