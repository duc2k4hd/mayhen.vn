@extends('client.layouts.master')

@section('title', $product->name.' — '.$shop->name)
@section('meta_description', $product->short_description ?: $product->name)
@section('robots', 'noindex, follow')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/partner-shop.css') }}">
@endpush

@section('content')
@php
    $variants = $product->normalizedVariants();
    $hasVariants = count($variants) > 0;
    $stock = $product->effectiveStock();
@endphp
<div class="mayhen_pshop_page">
    <div class="mayhen_pshop_wrap">
        <header class="mayhen_pshop_topbar">
            <div class="mayhen_pshop_brand">
                <a href="{{ route('partner_shops.show', $shop->slug) }}" class="mayhen_pshop_icon_btn">←</a>
                <div class="mayhen_pshop_shop_meta">
                    <a href="{{ route('partner_shops.show', $shop->slug) }}" class="mayhen_pshop_shop_name" style="text-decoration: none; display: block;">{{ $shop->name }}</a>
                    <p class="mayhen_pshop_shop_sub">Gian hàng đối tác</p>
                </div>
            </div>
            <div class="mayhen_pshop_topbar_actions">
                <button type="button" class="mayhen_pshop_icon_btn" data-pshop-share="{{ url()->current() }}" data-pshop-share-title="{{ $product->name }}">Chia sẻ</button>
                <a href="{{ route('partner_shops.cart.index') }}" class="mayhen_pshop_icon_btn">
                    Giỏ @if($cartCount > 0)<span class="mayhen_pshop_cart_badge">{{ $cartCount }}</span>@endif
                </a>
            </div>
        </header>

        @if(session('success'))
            <div class="mayhen_pshop_notice is-success">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="mayhen_pshop_notice is-error">{{ $errors->first() }}</div>
        @endif

        <div class="mayhen_pshop_product_layout">
            <div class="mayhen_pshop_product_hero_img">
                @if($product->thumbnail_url)
                    <img src="{{ $product->thumbnail_url }}" alt="{{ $product->name }}" width="600" height="600">
                @else
                    <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#9A9086;">Chưa có ảnh sản phẩm</div>
                @endif
            </div>

            <div>
                <h1 class="mayhen_pshop_product_title">{{ $product->name }}</h1>
                <div style="font-size: 13px; color: var(--pshop-muted); margin-bottom: 10px;">
                    Bán bởi <a href="{{ route('partner_shops.show', $shop->slug) }}" style="color: var(--pshop-accent); font-weight: 600;">{{ $shop->name }}</a>
                    @if($product->sku) · Mã hàng: {{ $product->sku }} @endif
                </div>

                <div class="mayhen_pshop_item_price_row" style="margin-bottom: 8px;">
                    <span id="mayhenPshopPriceDisplay" class="mayhen_pshop_price" style="font-size: 22px;">{{ number_format($product->price_vnd, 0, ',', '.') }} đ</span>
                    @if($product->original_price_vnd && $product->original_price_vnd > $product->price_vnd)
                        <span class="mayhen_pshop_price_old" style="font-size: 14px;">{{ number_format($product->original_price_vnd, 0, ',', '.') }} đ</span>
                    @endif
                </div>

                <div id="mayhenPshopStockDisplay" class="mayhen_pshop_stock_note {{ $stock <= 0 ? 'is-out' : '' }}" style="font-size: 13px; margin-bottom: 14px;">
                    {{ $stock > 0 ? "Còn {$stock} sản phẩm" : 'Tạm hết hàng' }}
                </div>

                <form action="{{ route('partner_shops.cart.add') }}" method="POST" id="mayhenPshopMainAddForm" data-pshop-single-submit>
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="hidden" name="variant_label" value="" data-pshop-variant-input>

                    @if($hasVariants)
                        <div style="padding: 12px 0; border-top: 1px solid var(--pshop-line); border-bottom: 1px solid var(--pshop-line); margin-bottom: 14px;">
                            <div class="mayhen_pshop_label">Chọn phân loại (bắt buộc):</div>
                            <div class="mayhen_pshop_variant_chips">
                                @foreach($variants as $v)
                                    <button type="button"
                                            class="mayhen_pshop_variant_chip"
                                            data-variant-label="{{ $v['label'] }}"
                                            data-variant-price="{{ $v['price_vnd'] }}"
                                            data-variant-stock="{{ $v['stock_quantity'] }}"
                                            {{ $v['stock_quantity'] <= 0 ? 'disabled' : '' }}>
                                        {{ $v['label'] }} · {{ number_format($v['price_vnd'], 0, ',', '.') }}đ
                                    </button>
                                @endforeach
                            </div>
                            <span id="mayhenPshopVariantError" class="mayhen_pshop_error"></span>
                        </div>
                    @endif

                    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 16px;">
                        <label for="pshopQtyInput" class="mayhen_pshop_label" style="margin: 0;">Số lượng:</label>
                        <input id="pshopQtyInput" type="number" name="quantity" value="1" min="1" max="{{ max(1, $stock) }}" class="mayhen_pshop_input" style="width: 96px;">
                    </div>

                    {{-- Thanh thao tác cố định đáy trên mobile: Giỏ hàng, Thêm vào giỏ, Mua ngay --}}
                    <div class="mayhen_pshop_sticky_bar">
                        <a href="{{ route('partner_shops.cart.index') }}" class="mayhen_pshop_btn" style="flex-shrink: 0;">
                            Giỏ ({{ $cartCount }})
                        </a>
                        <button type="submit" name="buy_now" value="0" class="mayhen_pshop_btn" style="flex: 1;"
                                data-pshop-open-sheet="add" data-has-variants="{{ $hasVariants ? '1' : '0' }}"
                                {{ $stock <= 0 ? 'disabled' : '' }}>
                            Thêm vào giỏ
                        </button>
                        <button type="submit" name="buy_now" value="1" class="mayhen_pshop_btn mayhen_pshop_btn_primary" style="flex: 1;"
                                data-pshop-open-sheet="buy" data-has-variants="{{ $hasVariants ? '1' : '0' }}"
                                {{ $stock <= 0 ? 'disabled' : '' }}>
                            Mua ngay
                        </button>
                    </div>
                </form>

                @if($product->short_description || $product->description)
                    <div class="mayhen_pshop_section" style="margin-top: 18px;">
                        <h2 class="mayhen_pshop_section_title">Mô tả sản phẩm</h2>
                        @if($product->short_description)
                            <p style="margin: 0 0 8px; font-size: 14px; line-height: 1.6;">{{ $product->short_description }}</p>
                        @endif
                        @if($product->description)
                            <div style="font-size: 14px; color: var(--pshop-muted); line-height: 1.7; white-space: pre-line;">{{ $product->description }}</div>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        @if($relatedProducts->isNotEmpty())
            <section class="mayhen_pshop_section">
                <h2 class="mayhen_pshop_section_title">Sản phẩm khác từ {{ $shop->name }}</h2>
                <div class="mayhen_pshop_grid">
                    @foreach($relatedProducts as $rel)
                        <article class="mayhen_pshop_item">
                            <a href="{{ route('partner_shops.product', [$shop->slug, $rel->slug]) }}" class="mayhen_pshop_item_media">
                                @if($rel->thumbnail_url)
                                    <img src="{{ $rel->thumbnail_url }}" alt="{{ $rel->name }}" loading="lazy" width="240" height="240">
                                @endif
                            </a>
                            <a href="{{ route('partner_shops.product', [$shop->slug, $rel->slug]) }}" class="mayhen_pshop_item_name">{{ $rel->name }}</a>
                            <span class="mayhen_pshop_price">{{ number_format($rel->price_vnd, 0, ',', '.') }} đ</span>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</div>

{{-- Bottom Sheet chọn biến thể trên điện thoại --}}
@if($hasVariants)
<div id="mayhenPshopVariantSheet" class="mayhen_pshop_sheet_backdrop" role="dialog" aria-modal="true" aria-label="Chọn phân loại sản phẩm">
    <div class="mayhen_pshop_sheet">
        <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 10px; border-bottom: 1px solid var(--pshop-line); margin-bottom: 12px;">
            <strong style="font-size: 15px;">Chọn phân loại sản phẩm</strong>
            <button type="button" class="mayhen_pshop_btn mayhen_pshop_btn_sm" data-pshop-close-sheet>Đóng</button>
        </div>
        <form action="{{ route('partner_shops.cart.add') }}" method="POST" data-pshop-single-submit>
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            <input type="hidden" name="variant_label" value="" data-pshop-variant-input>
            <input type="hidden" name="buy_now" value="0">

            <div class="mayhen_pshop_variant_chips">
                @foreach($variants as $v)
                    <button type="button"
                            class="mayhen_pshop_variant_chip"
                            data-variant-label="{{ $v['label'] }}"
                            data-variant-price="{{ $v['price_vnd'] }}"
                            data-variant-stock="{{ $v['stock_quantity'] }}"
                            {{ $v['stock_quantity'] <= 0 ? 'disabled' : '' }}>
                        {{ $v['label'] }} · {{ number_format($v['price_vnd'], 0, ',', '.') }}đ (Còn {{ $v['stock_quantity'] }})
                    </button>
                @endforeach
            </div>

            <div style="display: flex; align-items: center; gap: 10px; margin: 12px 0;">
                <label class="mayhen_pshop_label" style="margin: 0;">Số lượng:</label>
                <input type="number" name="quantity" value="1" min="1" max="99" class="mayhen_pshop_input" style="width: 96px;">
            </div>

            <button type="submit" class="mayhen_pshop_btn mayhen_pshop_btn_primary" style="width: 100%;">Xác nhận</button>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/partner-shop.js') }}"></script>
@endpush
