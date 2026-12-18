@extends('client.layouts.partner-storefront')

@section('title', $product->name.' — '.$shop->name)
@section('meta_description', $product->short_description ?: $product->name)
@section('robots', 'noindex, follow')

@section('content')
@php
    $variants = $product->normalizedVariants();
    $hasVariants = count($variants) > 0;
    $stock = $product->effectiveStock();
    $attributes = is_array($product->attributes_json) ? $product->attributes_json : [];
    $hasDiscount = $product->original_price_vnd && $product->original_price_vnd > $product->price_vnd;
    $discountPct = $hasDiscount ? (int) round((($product->original_price_vnd - $product->price_vnd) / $product->original_price_vnd) * 100) : 0;
@endphp

<div class="mayhen_sf_wrap">
    <nav class="mayhen_sf_breadcrumb" aria-label="Đường dẫn">
        <a href="{{ route('partner_shops.show', $shop->slug) }}">{{ $shop->name }}</a>
        <span>/</span>
        @if($product->category)
            <a href="{{ route('partner_shops.category', [$shop->slug, $product->category->slug]) }}">{{ $product->category->name }}</a>
            <span>/</span>
        @endif
        <span style="color:var(--pshop-ink);">{{ $product->name }}</span>
    </nav>

    @if(session('success'))
        <div class="mayhen_pshop_notice is-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="mayhen_pshop_notice is-error">{{ $errors->first() }}</div>
    @endif

    <div class="mayhen_pshop_product_layout">
        <div>
            <div class="mayhen_pshop_product_hero_img">
                @if($product->thumbnail_url)
                    <img id="mayhenPshopMainImg" src="{{ $product->thumbnail_url }}" alt="{{ $product->name }}" width="640" height="800">
                @else
                    <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:var(--pshop-muted);">Chưa có ảnh sản phẩm</div>
                @endif
            </div>
            @if(is_array($product->gallery_json) && count($product->gallery_json) > 1)
                <div style="display:flex;gap:8px;margin-top:10px;overflow-x:auto;">
                    @foreach($product->gallery_json as $gUrl)
                        <button type="button" onclick="document.getElementById('mayhenPshopMainImg').src='{{ $gUrl }}'" style="padding:0;border:1px solid var(--pshop-line);border-radius:4px;overflow:hidden;width:64px;height:80px;flex-shrink:0;cursor:pointer;background:none;">
                            <img src="{{ $gUrl }}" alt="" style="width:100%;height:100%;object-fit:cover;display:block;">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div>
            <h1 class="mayhen_pshop_product_title">{{ $product->name }}</h1>
            <div style="font-size:13px;color:var(--pshop-muted);margin-bottom:14px;">
                Cung cấp bởi <a href="{{ route('partner_shops.show', $shop->slug) }}" style="color:var(--pshop-ink);font-weight:600;text-decoration:none;">{{ $shop->name }}</a>
                @if($product->sku) · SKU: {{ $product->sku }} @endif
            </div>

            <div class="mayhen_pshop_item_price_row" style="margin-bottom:8px;">
                <span id="mayhenPshopPriceDisplay" class="mayhen_pshop_price" style="font-size:24px;">{{ number_format($product->price_vnd, 0, ',', '.') }}đ</span>
                @if($hasDiscount)
                    <span class="mayhen_pshop_price_old" style="font-size:15px;">{{ number_format($product->original_price_vnd, 0, ',', '.') }}đ</span>
                    <span style="padding:2px 7px;background:#181615;color:#fff;font-size:11.5px;font-weight:700;border-radius:3px;">-{{ $discountPct }}%</span>
                @endif
            </div>

            <div id="mayhenPshopStockDisplay" class="mayhen_pshop_stock_note {{ $stock <= 0 ? 'is-out' : '' }}" style="font-size:13px;margin-bottom:16px;">
                {{ $stock > 0 ? "Còn {$stock} sản phẩm sẵn sàng giao" : 'Tạm hết hàng' }}
            </div>

            <form action="{{ route('partner_shops.cart.add') }}" method="POST" id="mayhenPshopMainAddForm" data-pshop-single-submit>
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <input type="hidden" name="variant_label" value="" data-pshop-variant-input>

                @if($hasVariants)
                    <div style="padding:14px 0;border-top:1px solid var(--pshop-line);border-bottom:1px solid var(--pshop-line);margin-bottom:16px;">
                        <div class="mayhen_pshop_label">Chọn phân loại:</div>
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

                <div style="display:flex;align-items:center;gap:12px;margin-bottom:16px;">
                    <label for="pshopQtyInput" class="mayhen_pshop_label" style="margin:0;">Số lượng:</label>
                    <input id="pshopQtyInput" type="number" name="quantity" value="1" min="1" max="{{ max(1, $stock) }}" class="mayhen_pshop_input" style="width:92px;">
                </div>

                <div class="mayhen_pshop_sticky_bar">
                    <a href="{{ route('partner_shops.cart.index') }}" class="mayhen_pshop_btn" style="flex-shrink:0;">
                        Giỏ ({{ $cartCount }})
                    </a>
                    <button type="submit" name="buy_now" value="0" class="mayhen_pshop_btn" style="flex:1;"
                            data-pshop-open-sheet="add" data-has-variants="{{ $hasVariants ? '1' : '0' }}"
                            {{ $stock <= 0 ? 'disabled' : '' }}>
                        Thêm vào giỏ
                    </button>
                    <button type="submit" name="buy_now" value="1" class="mayhen_pshop_btn mayhen_pshop_btn_primary" style="flex:1;"
                            data-pshop-open-sheet="buy" data-has-variants="{{ $hasVariants ? '1' : '0' }}"
                            {{ $stock <= 0 ? 'disabled' : '' }}>
                        Mua ngay
                    </button>
                </div>
            </form>

            @if($product->short_description || $product->description)
                <div class="mayhen_pshop_section" style="margin-top:20px;">
                    <h2 class="mayhen_pshop_section_title">Mô tả sản phẩm</h2>
                    @if($product->short_description)
                        <p style="margin:0 0 8px;font-size:14px;">{{ $product->short_description }}</p>
                    @endif
                    @if($product->description)
                        <div style="font-size:14px;color:var(--pshop-muted);white-space:pre-line;">{{ $product->description }}</div>
                    @endif
                </div>
            @endif

            @if(count($attributes) > 0)
                <div class="mayhen_pshop_section">
                    <h2 class="mayhen_pshop_section_title">Thông số sản phẩm</h2>
                    <table style="width:100%;border-collapse:collapse;font-size:13.5px;">
                        @foreach($attributes as $attr)
                            <tr style="border-bottom:1px solid var(--pshop-line);">
                                <td style="padding:8px 0;color:var(--pshop-muted);width:42%;">{{ $attr['key'] ?? '' }}</td>
                                <td style="padding:8px 0;font-weight:500;">{{ $attr['value'] ?? '' }}</td>
                            </tr>
                        @endforeach
                    </table>
                </div>
            @endif

            @if($shop->sales_policy || $shop->warranty_policy || $shop->return_policy)
                <div style="margin-top:14px;">
                    @if($shop->sales_policy)
                        <details class="mayhen_sf_policy_item">
                            <summary>Chính sách bán hàng & giao nhận</summary>
                            <p style="margin:8px 0 0;font-size:13.5px;color:var(--pshop-muted);">{{ $shop->sales_policy }}</p>
                        </details>
                    @endif
                    @if($shop->warranty_policy)
                        <details class="mayhen_sf_policy_item">
                            <summary>Chính sách bảo hành</summary>
                            <p style="margin:8px 0 0;font-size:13.5px;color:var(--pshop-muted);">{{ $shop->warranty_policy }}</p>
                        </details>
                    @endif
                    @if($shop->return_policy)
                        <details class="mayhen_sf_policy_item">
                            <summary>Chính sách đổi trả</summary>
                            <p style="margin:8px 0 0;font-size:13.5px;color:var(--pshop-muted);">{{ $shop->return_policy }}</p>
                        </details>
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
                                <img src="{{ $rel->thumbnail_url }}" alt="{{ $rel->name }}" loading="lazy" width="320" height="400">
                            @endif
                        </a>
                        <a href="{{ route('partner_shops.product', [$shop->slug, $rel->slug]) }}" class="mayhen_pshop_item_name">{{ $rel->name }}</a>
                        <span class="mayhen_pshop_price">{{ number_format($rel->price_vnd, 0, ',', '.') }}đ</span>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
</div>

@if($hasVariants)
<div id="mayhenPshopVariantSheet" class="mayhen_pshop_sheet_backdrop" role="dialog" aria-modal="true" aria-label="Chọn phân loại sản phẩm">
    <div class="mayhen_pshop_sheet">
        <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:10px;border-bottom:1px solid var(--pshop-line);margin-bottom:12px;">
            <strong style="font-size:15px;">Chọn phân loại sản phẩm</strong>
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

            <div style="display:flex;align-items:center;gap:10px;margin:14px 0;">
                <label class="mayhen_pshop_label" style="margin:0;">Số lượng:</label>
                <input type="number" name="quantity" value="1" min="1" max="99" class="mayhen_pshop_input" style="width:92px;">
            </div>
            <button type="submit" class="mayhen_pshop_btn mayhen_pshop_btn_primary" style="width:100%;">Xác nhận</button>
        </form>
    </div>
</div>
@endif
@endsection
