@php
    /** @var \App\Models\ShopProduct $product */
    $isEager = isset($cardIndex) && (int) $cardIndex < 4;
    $isTopLcp = isset($cardIndex) && (int) $cardIndex === 0;
    $cardPlacement = $placement ?? 'grid_card';
    $qvPayloadJson = json_encode(
        $product->toPublicQuickViewPayload(),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_APOS | JSON_HEX_QUOT
    );
@endphp
<article class="mayhen_shop_card">
    <a href="{{ route('shop.show', ['productSlug' => $product->slug]) }}" class="mayhen_shop_card_media">
        <img src="{{ $product->resolvedThumbnailUrl() }}"
             alt="{{ $product->resolvedImageAlt() }}"
             class="mayhen_shop_card_img"
             width="400"
             height="400"
             loading="{{ $isEager ? 'eager' : 'lazy' }}"
             @if ($isTopLcp) fetchpriority="high" @endif
             decoding="async">

        @if ($product->discount_percent > 0)
            <span class="mayhen_shop_card_discount">-{{ $product->discount_percent }}%</span>
        @endif

        @if ($product->is_featured)
            <span class="mayhen_shop_card_hot">Hot Cưới</span>
        @endif

        @if ($product->stageLabel())
            <span class="mayhen_shop_card_stage">{{ $product->stageLabel() }}</span>
        @endif
    </a>

    <div class="mayhen_shop_card_body">
        <a href="{{ route('shop.show', ['productSlug' => $product->slug]) }}" class="mayhen_shop_card_title">
            {{ $product->name }}
        </a>

        <div class="mayhen_shop_card_price_row">
            <span class="mayhen_shop_card_price">{{ $product->formattedPrice() }}</span>
            @if ($product->formattedOriginalPrice())
                <span class="mayhen_shop_card_orig">{{ $product->formattedOriginalPrice() }}</span>
            @endif
        </div>

        <div class="mayhen_shop_card_meta">
            <span>{{ $product->sold_display ?: ($product->category?->name ?? 'Tuyển chọn') }}</span>
            @if ($product->recommended_days_before)
                <span>Trước lễ ~{{ $product->recommended_days_before }} ngày</span>
            @endif
        </div>

        @if ($product->voucher_note || $product->voucher_code)
            <div class="mayhen_shop_card_voucher" title="{{ $product->voucher_note ?: ('Mã: ' . $product->voucher_code) }}">
                {{ $product->voucher_code ? ('Mã ' . $product->voucher_code . ($product->voucher_note ? ' · ' . $product->voucher_note : '')) : $product->voucher_note }}
            </div>
        @endif

        <div class="mayhen_shop_card_actions">
            <button type="button"
                    class="mayhen_shop_card_qv_btn"
                    data-mayhen-shop-qv
                    data-product-payload="{{ $qvPayloadJson }}"
                    aria-label="Xem nhanh {{ $product->name }}">
                Xem nhanh
            </button>

            <form action="{{ route('shop.go', ['publicCode' => $product->public_code]) }}"
                  method="POST"
                  target="_blank"
                  rel="nofollow noopener"
                  class="mayhen_shop_go_form">
                <input type="hidden" name="placement" value="{{ $cardPlacement }}">
                <button type="submit" class="mayhen_shop_buy_btn">
                    <span>Mua Ưu Đãi</span>
                    <span aria-hidden="true">&nearr;</span>
                </button>
            </form>
        </div>
    </div>
</article>
