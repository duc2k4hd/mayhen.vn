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
    $saveAmount = $hasDiscount ? ($product->original_price_vnd - $product->price_vnd) : 0;
    $promotions = $shop->promotions()->where('is_active', true)->latest('id')->limit(3)->get();
    $reviews = \App\Models\PartnerShopReview::query()
        ->where('partner_shop_id', $shop->id)
        ->where('product_id', $product->id)
        ->where('status', 'published')
        ->latest('id')
        ->limit(10)
        ->get();
@endphp

<div class="mayhen_sf_wrap">
    <nav class="mayhen_sf_breadcrumb" aria-label="Đường dẫn">
        <a href="{{ route('partner_shops.show', $shop->slug) }}">{{ $shop->name }}</a>
        <span>/</span>
        @if($product->category)
            <a href="{{ route('partner_shops.category', [$shop->slug, $product->category->slug]) }}">{{ $product->category->name }}</a>
            <span>/</span>
        @endif
        <span style="color:var(--tm-ink);font-weight:600;">{{ $product->name }}</span>
    </nav>

    @if(session('success'))
        <div class="mayhen_pshop_notice is-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="mayhen_pshop_notice is-error">{{ $errors->first() }}</div>
    @endif

    {{-- Khối sản phẩm chính đồng bộ 100% phong cách mẫu đang chọn --}}
    <div class="mayhen_tm_pd_card">
        <div class="mayhen_pshop_product_layout" style="padding:0;">
            <div>
                <div class="mayhen_pshop_product_hero_img" style="position:relative;border:1px solid var(--tm-line);">
                    @if($product->thumbnail_url)
                        <img id="mayhenPshopMainImg" src="{{ $product->thumbnail_url }}" alt="{{ $product->name }}" width="640" height="640">
                    @else
                        <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:var(--tm-muted);">Chưa có ảnh sản phẩm</div>
                    @endif
                    @if($discountPct > 0)
                        <span class="mayhen_tm_discount" style="font-size:13px;padding:4px 10px;">-{{ $discountPct }}%</span>
                    @endif
                </div>
                @if(is_array($product->gallery_json) && count($product->gallery_json) > 1)
                    <div style="display:flex;gap:8px;margin-top:10px;overflow-x:auto;">
                        @foreach($product->gallery_json as $gUrl)
                            <button type="button" onclick="document.getElementById('mayhenPshopMainImg').src='{{ $gUrl }}'" style="padding:0;border:1px solid var(--tm-line);border-radius:4px;overflow:hidden;width:64px;height:64px;flex-shrink:0;cursor:pointer;background:none;">
                                <img src="{{ $gUrl }}" alt="" style="width:100%;height:100%;object-fit:cover;display:block;">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div>
                <h1 class="mayhen_pshop_product_title" style="font-family:inherit;font-weight:800;">{{ $product->name }}</h1>
                <div style="display:flex;gap:12px;flex-wrap:wrap;font-size:13px;color:var(--tm-muted);margin-bottom:8px;">
                    <span>Gian hàng: <a href="{{ route('partner_shops.show', $shop->slug) }}" style="color:var(--tm-primary);font-weight:700;text-decoration:none;">{{ $shop->name }}</a></span>
                    @if($product->sku)<span>SKU: <strong>{{ $product->sku }}</strong></span>@endif
                    @if($reviews->isNotEmpty())<span style="color:#F59E0B;font-weight:700;">★ {{ number_format($reviews->avg('rating'), 1) }} ({{ $reviews->count() }} đánh giá)</span>@endif
                </div>

                <div class="mayhen_tm_pd_price_box">
                    <div class="mayhen_pshop_item_price_row">
                        <span id="mayhenPshopPriceDisplay" class="mayhen_tm_pd_price">{{ number_format($product->price_vnd, 0, ',', '.') }}đ</span>
                        @if($hasDiscount)
                            <span class="mayhen_pshop_price_old" style="font-size:15px;">{{ number_format($product->original_price_vnd, 0, ',', '.') }}đ</span>
                            <span class="mayhen_tm_pd_save">Tiết kiệm {{ number_format($saveAmount, 0, ',', '.') }}đ (-{{ $discountPct }}%)</span>
                        @endif
                    </div>
                    <div id="mayhenPshopStockDisplay" style="font-size:12.5px;margin-top:6px;color:{{ $stock > 0 ? '#067647' : '#B42318' }};font-weight:600;">
                        {{ $stock > 0 ? "✓ Còn {$stock} sản phẩm sẵn sàng giao" : '✕ Tạm hết hàng' }}
                    </div>
                </div>

                @if($promotions->isNotEmpty())
                    <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px;">
                        @foreach($promotions as $promo)
                            <button type="button" onclick="navigator.clipboard?.writeText('{{ $promo->code }}');this.textContent='Đã sao chép {{ $promo->code }}';" style="border:1px dashed var(--tm-primary);background:#FFFFFF;color:var(--tm-primary);border-radius:4px;padding:4px 10px;font-size:12px;font-weight:700;cursor:pointer;">
                                Mã {{ $promo->code }} · {{ $promo->name }}
                            </button>
                        @endforeach
                    </div>
                @endif

                <form action="{{ route('partner_shops.shop_cart.add', $shop->slug) }}" method="POST" id="mayhenPshopMainAddForm" data-pshop-single-submit>
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="hidden" name="variant_label" value="" data-pshop-variant-input>

                    @if($hasVariants)
                        <div style="padding:12px 0;border-top:1px solid var(--tm-line);border-bottom:1px solid var(--tm-line);margin-bottom:14px;">
                            <div class="mayhen_pshop_label">Chọn phân loại:</div>
                            <div class="mayhen_pshop_variant_chips">
                                @foreach($variants as $v)
                                    <button type="button"
                                            class="mayhen_pshop_variant_chip mayhen_tm_pd_chip"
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

                    <div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;">
                        <label for="pshopQtyInput" class="mayhen_pshop_label" style="margin:0;">Số lượng:</label>
                        <input id="pshopQtyInput" type="number" name="quantity" value="1" min="1" max="{{ max(1, $stock) }}" class="mayhen_pshop_input" style="width:92px;">
                    </div>

                    <div class="mayhen_pshop_sticky_bar">
                        <a href="{{ route('partner_shops.shop_cart', $shop->slug) }}" class="mayhen_pshop_btn" style="flex-shrink:0;">Giỏ ({{ $cartCount }})</a>
                        <button type="submit" name="buy_now" value="0" class="mayhen_pshop_btn mayhen_tm_pd_btn_outline" style="flex:1;"
                                data-pshop-open-sheet="add" data-has-variants="{{ $hasVariants ? '1' : '0' }}"
                                {{ $stock <= 0 ? 'disabled' : '' }}>
                            Thêm vào giỏ hàng
                        </button>
                        <button type="submit" name="buy_now" value="1" class="mayhen_pshop_btn mayhen_tm_pd_btn_solid" style="flex:1;"
                                data-pshop-open-sheet="buy" data-has-variants="{{ $hasVariants ? '1' : '0' }}"
                                {{ $stock <= 0 ? 'disabled' : '' }}>
                            Mua ngay
                        </button>
                    </div>
                </form>

                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:16px;padding-top:14px;border-top:1px solid var(--tm-line);font-size:12px;color:var(--tm-muted);">
                    <div><strong style="color:var(--tm-ink);display:block;">Chính hãng</strong>Đúng mô tả 100%</div>
                    <div><strong style="color:var(--tm-ink);display:block;">Giao nhanh</strong>Kiểm hàng nhận</div>
                    <div><strong style="color:var(--tm-ink);display:block;">Hỗ trợ</strong>{{ $shop->public_phone ?: 'Trực tiếp 24/7' }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- 2 cột bên dưới: Trái = Mô tả + Thông số + Đánh giá; Phải = Chính sách & Liên hệ Shop --}}
    <div class="mayhen_tm_pd_two_col">
        <div class="mayhen_tm_block" style="margin-bottom:0;">
            <div class="mayhen_tm_block_head"><h2 class="mayhen_tm_block_title">Chi tiết sản phẩm</h2></div>
            @if($product->short_description)<p style="font-weight:600;margin:0 0 8px;">{{ $product->short_description }}</p>@endif
            <div style="font-size:14px;color:var(--tm-muted);white-space:pre-line;line-height:1.7;">{{ $product->description ?: 'Chưa có mô tả chi tiết cho sản phẩm này.' }}</div>

            @if(count($attributes) > 0)
                <h3 style="margin:20px 0 10px;font-size:15px;">Thông số kỹ thuật</h3>
                <table style="width:100%;border-collapse:collapse;font-size:13.5px;">
                    @foreach($attributes as $attr)
                        <tr style="border-bottom:1px solid var(--tm-line);">
                            <td style="padding:8px 0;color:var(--tm-muted);width:42%;">{{ $attr['key'] ?? '' }}</td>
                            <td style="padding:8px 0;font-weight:600;">{{ $attr['value'] ?? '' }}</td>
                        </tr>
                    @endforeach
                </table>
            @endif

            <h3 style="margin:22px 0 10px;font-size:15px;">Đánh giá từ khách hàng ({{ $reviews->count() }})</h3>
            @forelse($reviews as $rev)
                <div style="padding:10px 0;border-bottom:1px solid var(--tm-line);">
                    <div style="display:flex;justify-content:space-between;font-size:13px;">
                        <strong>{{ $rev->buyer_name }}</strong>
                        <span style="color:#F59E0B;">{{ str_repeat('★', $rev->rating) }}</span>
                    </div>
                    <p style="margin:4px 0 0;font-size:13.5px;">{{ $rev->comment }}</p>
                    @if($rev->seller_reply)
                        <div style="margin-top:6px;padding-left:10px;border-left:2px solid var(--tm-primary);font-size:12.5px;color:var(--tm-muted);">
                            <strong>Phản hồi của {{ $shop->name }}:</strong> {{ $rev->seller_reply }}
                        </div>
                    @endif
                </div>
            @empty
                <p style="font-size:13px;color:var(--tm-muted);margin:0;">Chưa có đánh giá nào cho sản phẩm này.</p>
            @endforelse
        </div>

        <aside class="mayhen_tm_block" style="margin-bottom:0;">
            <div class="mayhen_tm_block_head"><h2 class="mayhen_tm_block_title">Chính sách gian hàng</h2></div>
            @if($shop->sales_policy)<div style="margin-bottom:12px;"><strong>Bán hàng & Giao nhận:</strong><div style="font-size:13px;color:var(--tm-muted);margin-top:2px;">{{ $shop->sales_policy }}</div></div>@endif
            @if($shop->warranty_policy)<div style="margin-bottom:12px;"><strong>Bảo hành:</strong><div style="font-size:13px;color:var(--tm-muted);margin-top:2px;">{{ $shop->warranty_policy }}</div></div>@endif
            @if($shop->return_policy)<div style="margin-bottom:12px;"><strong>Đổi trả:</strong><div style="font-size:13px;color:var(--tm-muted);margin-top:2px;">{{ $shop->return_policy }}</div></div>@endif
            @if($shop->public_phone)
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $shop->public_phone) }}" class="mayhen_tm_buy_btn" style="margin-top:10px;">Gọi tư vấn: {{ $shop->public_phone }}</a>
            @endif
        </aside>
    </div>

    {{-- Sản phẩm liên quan cùng phong cách mẫu --}}
    @if($relatedProducts->isNotEmpty())
        <section class="mayhen_tm_block">
            <div class="mayhen_tm_block_head"><h2 class="mayhen_tm_block_title">Sản phẩm khác từ {{ $shop->name }}</h2></div>
            <div class="mayhen_tm_grid">
                @foreach($relatedProducts as $rel)
                    <article class="mayhen_tm_card">
                        <a href="{{ route('partner_shops.product', [$shop->slug, $rel->slug]) }}" class="mayhen_tm_card_media">
                            @if($rel->thumbnail_url)<img src="{{ $rel->thumbnail_url }}" alt="{{ $rel->name }}" loading="lazy">@endif
                        </a>
                        <div class="mayhen_tm_card_body">
                            <a href="{{ route('partner_shops.product', [$shop->slug, $rel->slug]) }}" class="mayhen_tm_card_title">{{ $rel->name }}</a>
                            <span class="mayhen_tm_price">{{ number_format($rel->price_vnd, 0, ',', '.') }}đ</span>
                            <a href="{{ route('partner_shops.product', [$shop->slug, $rel->slug]) }}" class="mayhen_tm_buy_btn">Xem chi tiết</a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
</div>

@if($hasVariants)
<div id="mayhenPshopVariantSheet" class="mayhen_pshop_sheet_backdrop" role="dialog" aria-modal="true" aria-label="Chọn phân loại sản phẩm">
    <div class="mayhen_pshop_sheet">
        <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:10px;border-bottom:1px solid var(--tm-line);margin-bottom:12px;">
            <strong style="font-size:15px;">Chọn phân loại sản phẩm</strong>
            <button type="button" class="mayhen_pshop_btn mayhen_pshop_btn_sm" data-pshop-close-sheet>Đóng</button>
        </div>
        <form action="{{ route('partner_shops.shop_cart.add', $shop->slug) }}" method="POST" data-pshop-single-submit>
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            <input type="hidden" name="variant_label" value="" data-pshop-variant-input>
            <input type="hidden" name="buy_now" value="0">

            <div class="mayhen_pshop_variant_chips">
                @foreach($variants as $v)
                    <button type="button"
                            class="mayhen_pshop_variant_chip mayhen_tm_pd_chip"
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
            <button type="submit" class="mayhen_pshop_btn mayhen_tm_pd_btn_solid" style="width:100%;">Xác nhận</button>
        </form>
    </div>
</div>
@endif
@endsection
