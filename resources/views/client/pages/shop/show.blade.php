@extends('client.layouts.master')

@section('title', $product->resolvedMetaTitle())
@section('meta_description', $product->resolvedMetaDescription())
@if ($product->meta_keywords)
    @section('meta_keywords', $product->meta_keywords)
@endif
@section('canonical', $canonicalUrl)
@section('og_type', 'product')
@section('og_image', $product->resolvedCoverUrl())
@section('og_image_width', '800')
@section('og_image_height', '800')
@section('og_image_alt', $product->resolvedImageAlt())
@section('body_class', 'mayhen_shop_body_sticky')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/shop.css') }}">
@endpush

@push('structured_data')
    <script type="application/ld+json">{!! $jsonLd !!}</script>
@endpush

@section('content')
@php
    $highlights = array_values(array_filter((array) ($product->highlights_json ?? [])));
    $specs = array_values(array_filter((array) ($product->specs_json ?? []), static fn ($s) => is_array($s) && !empty($s['label']) && !empty($s['value'])));
    $goEndpoint = route('shop.go', ['publicCode' => $product->public_code]);
    $totalPhotos = count($galleryItems);
    $galleryJson = json_encode($galleryItems, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_APOS | JSON_HEX_QUOT);
    $detailBoardPayloadJson = json_encode(
        $product->toPublicBoardPayload(),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_APOS | JSON_HEX_QUOT
    );
@endphp

<div class="mayhen_shop_page mayhen_shop_page--detail">
    {{-- Thanh Điều Hướng 1 Dòng Siêu Gọn Cho Mobile & Desktop (0 bị tràn, vào trang thấy ngay ảnh & giá) --}}
    <div class="mayhen_shop_detail_topbar">
        <div class="mayhen_shop_container">
            <div class="mayhen_shop_detail_topbar_inner">
                <nav class="mayhen_shop_detail_nav_trail" aria-label="Breadcrumb">
                    <a href="{{ route('shop.index') }}" class="mayhen_shop_back_pill">
                        <span aria-hidden="true">&larr;</span>
                        <span>Shop Cưới</span>
                    </a>
                    @if ($product->category)
                        <span aria-hidden="true">/</span>
                        <a href="{{ route('shop.category', ['categorySlug' => $product->category->slug]) }}" class="mayhen_shop_detail_cat_crumb">
                            {{ $product->category->name }}
                        </a>
                    @endif
                </nav>

                <div class="mayhen_shop_detail_topbar_right">
                    <a href="{{ route('shop.board') }}" class="mayhen_shop_detail_topbar_board" aria-label="Mở Góc Phối Cưới">
                        <span>Góc Phối</span>
                        <span class="mayhen_shop_board_entry_count" data-mayhen-board-count-badge hidden>0</span>
                    </a>

                    <button type="button"
                            class="mayhen_shop_detail_topbar_share"
                            data-mayhen-shop-share
                            data-share-url="{{ $canonicalUrl }}"
                            data-share-title="{{ $product->name }}">
                        Chia sẻ
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Khối 3 Cột Kín Đẹp Đồng Nhất Màu Sắc Quiet Luxury --}}
    <section class="mayhen_shop_container mayhen_shop_detail_wrap">
        <div class="mayhen_shop_detail_grid">
            {{-- CỘT 1: GALLERY ẢNH VUÔNG 1:1 STICKY + LƯỚT NHIỀU ẢNH + MỞ MODAL PHÓNG TO --}}
            <div class="mayhen_shop_gallery_card" data-mayhen-shop-gallery data-gallery-items="{{ $galleryJson }}">
                <div class="mayhen_shop_main_stage" id="mayhenShopMainStage">
                    <button type="button"
                            class="mayhen_shop_stage_zoom_trigger"
                            data-mayhen-shop-open-lb
                            aria-label="Mở trình xem ảnh phóng to {{ $product->name }}">
                        <img id="mayhenShopMainImg"
                             src="{{ $galleryItems[0]['cover'] ?? $product->resolvedCoverUrl() }}"
                             alt="{{ $galleryItems[0]['alt'] ?? $product->resolvedImageAlt() }}"
                             class="mayhen_shop_main_img"
                             width="800"
                             height="800"
                             loading="eager"
                             fetchpriority="high"
                             decoding="async">
                    </button>

                    @if ($product->discount_percent > 0)
                        <span class="mayhen_shop_card_discount">-{{ $product->discount_percent }}%</span>
                    @endif

                    @if ($totalPhotos > 1)
                        <button type="button" class="mayhen_shop_stage_arrow mayhen_shop_stage_arrow--prev" data-mayhen-gallery-prev aria-label="Ảnh trước">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
                        </button>
                        <button type="button" class="mayhen_shop_stage_arrow mayhen_shop_stage_arrow--next" data-mayhen-gallery-next aria-label="Ảnh tiếp theo">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                        </button>
                    @endif

                    <button type="button" class="mayhen_shop_stage_expand_pill" data-mayhen-shop-open-lb aria-label="Xem ảnh lớn toàn màn hình">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h6v6"/><path d="M9 21H3v-6"/><path d="M21 3l-7 7"/><path d="M3 21l7-7"/></svg>
                        <span id="mayhenShopStageCount">{{ $totalPhotos > 1 ? ('1 / ' . $totalPhotos) : 'Phóng to' }}</span>
                    </button>
                </div>

                @if ($totalPhotos > 1)
                    <div class="mayhen_shop_stage_dots" id="mayhenShopStageDots" aria-hidden="true">
                        @foreach ($galleryItems as $dotIdx => $dotItem)
                            <span class="mayhen_shop_stage_dot {{ $dotIdx === 0 ? 'is-active' : '' }}" data-mayhen-stage-dot="{{ $dotIdx }}"></span>
                        @endforeach
                    </div>

                    <div class="mayhen_shop_thumb_strip_wrap">
                        <div class="mayhen_shop_thumb_strip" id="mayhenShopThumbStrip" role="tablist" aria-label="Ảnh chi tiết các góc">
                            @foreach ($galleryItems as $gIdx => $gItem)
                                <button type="button"
                                        class="mayhen_shop_thumb_btn {{ $gIdx === 0 ? 'is-active' : '' }}"
                                        data-mayhen-shop-thumb="{{ $gIdx }}"
                                        data-cover-src="{{ $gItem['cover'] }}"
                                        data-cover-alt="{{ $gItem['alt'] }}"
                                        aria-label="Xem ảnh góc {{ $gIdx + 1 }}">
                                    <img src="{{ $gItem['thumb'] }}" alt="{{ $gItem['alt'] }}" width="60" height="60" loading="lazy">
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="mayhen_shop_share_bar">
                    <button type="button"
                            class="mayhen_shop_share_btn mayhen_shop_share_btn--board"
                            data-mayhen-board-toggle
                            data-board-code="{{ $product->public_code }}"
                            data-board-payload="{{ $detailBoardPayloadJson }}"
                            data-board-label-add="+ Thêm Vào Góc Phối"
                            data-board-label-added="✓ Đã Trong Góc Phối"
                            aria-pressed="false">
                        + Thêm Vào Góc Phối
                    </button>
                    <button type="button"
                            class="mayhen_shop_share_btn"
                            data-mayhen-shop-share
                            data-share-url="{{ $canonicalUrl }}"
                            data-share-title="{{ $product->name }}">
                        Gửi Vợ / Chồng Xem
                    </button>
                </div>
            </div>

            {{-- CỘT 2: GIÁ, ƯU ĐÃI, NÚT MUA CHÍNH, ĐIỂM NỔI BẬT & BẢNG THÔNG SỐ --}}
            <div class="mayhen_shop_info_card">
                <div class="mayhen_shop_meta_eyebrow">
                    @if ($product->stageLabel())
                        <strong>{{ $product->stageLabel() }}</strong>
                    @endif
                    @if ($product->recommended_days_before)
                        <span>&bull; Nên sắm trước lễ ~{{ $product->recommended_days_before }} ngày</span>
                    @endif
                    @if ($product->sku)
                        <span>&bull; Mã {{ $product->sku }}</span>
                    @endif
                </div>

                <h1 class="mayhen_shop_detail_h1">{{ $product->name }}</h1>

                <div class="mayhen_shop_price_box">
                    <div class="mayhen_shop_price_main_line">
                        <span class="mayhen_shop_detail_price">{{ $product->formattedPrice() }}</span>
                        @if ($product->formattedOriginalPrice())
                            <span class="mayhen_shop_detail_orig">{{ $product->formattedOriginalPrice() }}</span>
                        @endif
                        @if ($product->discount_percent > 0)
                            <span class="mayhen_shop_savings_badge">
                                -{{ $product->discount_percent }}%{{ $product->formattedSavings() ? ' · Tiết kiệm ' . $product->formattedSavings() : '' }}
                            </span>
                        @endif
                    </div>

                    <div class="mayhen_shop_trust_subline">
                        <span>✓ {{ $product->platform_label ?: 'Gian Hàng Chính Hãng' }}</span>
                        @if ($product->sold_display)
                            <span>&bull; {{ $product->sold_display }}</span>
                        @endif
                        <span>&bull; {{ $product->in_stock ? 'Đang còn hàng' : 'Tạm hết hàng' }}</span>
                    </div>
                </div>

                @if ($product->voucher_code || $product->voucher_note)
                    <div class="mayhen_shop_voucher_strip">
                        <div class="mayhen_shop_voucher_text">
                            {{ $product->voucher_code ? ('Mã ưu đãi: ' . $product->voucher_code) : 'Ưu đãi đi kèm' }}
                            @if ($product->voucher_note)
                                &mdash; {{ $product->voucher_note }}
                            @endif
                        </div>
                        @if ($product->voucher_code)
                            <button type="button"
                                    class="mayhen_shop_voucher_copy_btn"
                                    data-mayhen-shop-copy-voucher
                                    data-voucher-code="{{ $product->voucher_code }}">
                                Sao chép mã
                            </button>
                        @endif
                    </div>
                @endif

                <div class="mayhen_shop_cta_block">
                    <form action="{{ $goEndpoint }}" method="POST" target="_blank" rel="nofollow noopener" class="mayhen_shop_go_form">
                        <input type="hidden" name="placement" value="detail_hero">
                        <button type="submit" class="mayhen_shop_buy_btn mayhen_shop_buy_btn--lg">
                            <span>Xem &amp; Mua Giá Ưu Đãi Hôm Nay</span>
                            <span aria-hidden="true">&nearr;</span>
                        </button>
                    </form>
                    <div class="mayhen_shop_cta_micro">
                        Chuyển trực tiếp tới gian hàng ưu đãi đã chọn lọc &bull; Áp thêm mã vận chuyển khi đặt
                    </div>
                </div>

                @if ($product->short_summary)
                    <p class="mayhen_shop_summary_text">{{ $product->short_summary }}</p>
                @endif

                @if ($highlights !== [])
                    <h2 class="mayhen_shop_highlights_title">Điểm Đáng Sắm Cho Ngày Trọng Đại</h2>
                    <ul class="mayhen_shop_highlights_list">
                        @foreach ($highlights as $hl)
                            <li>{{ $hl }}</li>
                        @endforeach
                    </ul>
                @endif

                @if ($specs !== [])
                    <h2 class="mayhen_shop_specs_title">Thông Số Chi Tiết</h2>
                    <table class="mayhen_shop_specs_table">
                        <tbody>
                            @foreach ($specs as $spec)
                                <tr>
                                    <th>{{ $spec['label'] }}</th>
                                    <td>{{ $spec['value'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            {{-- CỘT 3: HỘP KINH NGHIỆM CƯỚI + MUA KÈM TRỌN BỘ (ĐỒNG NHẤT NỀN TRẮNG) --}}
            <aside class="mayhen_shop_rail_col" aria-label="Kinh nghiệm chuẩn bị cưới và sản phẩm mua kèm">
                @if ($product->wedding_tip_note || $product->editorial_review_note)
                    <div class="mayhen_shop_rail_card">
                        <h2 class="mayhen_shop_rail_heading">
                            <span>Kinh Nghiệm Chuẩn Bị Cưới</span>
                            @if ($product->editorial_rating)
                                <span class="mayhen_shop_rating_pill">★ {{ number_format((float) $product->editorial_rating, 1) }}/5</span>
                            @endif
                        </h2>

                        @if ($product->wedding_tip_note)
                            <p class="mayhen_shop_tip_body">{{ $product->wedding_tip_note }}</p>
                        @endif

                        @if ($product->editorial_review_note)
                            <div class="mayhen_shop_editorial_review">
                                <strong>Nhận định Mây Hẹn:</strong> “{{ $product->editorial_review_note }}”
                            </div>
                        @endif
                    </div>
                @endif

                @if ($bundleProducts->isNotEmpty())
                    <div class="mayhen_shop_rail_card">
                        <h2 class="mayhen_shop_rail_heading">
                            <span>Sắm Kèm Trọn Bộ Đám Cưới</span>
                        </h2>

                        <div class="mayhen_shop_bundle_list">
                            @foreach ($bundleProducts as $bundleItem)
                                @php
                                    $bundleBoardPayload = json_encode(
                                        $bundleItem->toPublicBoardPayload(),
                                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_APOS | JSON_HEX_QUOT
                                    );
                                @endphp
                                <div class="mayhen_shop_bundle_item">
                                    <a href="{{ route('shop.show', ['productSlug' => $bundleItem->slug]) }}">
                                        <img src="{{ $bundleItem->resolvedThumbnailUrl() }}"
                                             alt="{{ $bundleItem->name }}"
                                             class="mayhen_shop_bundle_thumb"
                                             width="48"
                                             height="48"
                                             loading="lazy">
                                    </a>
                                    <div>
                                        <a href="{{ route('shop.show', ['productSlug' => $bundleItem->slug]) }}" class="mayhen_shop_bundle_title" title="{{ $bundleItem->name }}">
                                            {{ $bundleItem->name }}
                                        </a>
                                        <div class="mayhen_shop_bundle_price">{{ $bundleItem->formattedPrice() }}</div>
                                    </div>
                                    <div class="mayhen_shop_bundle_btns">
                                        <button type="button"
                                                class="mayhen_shop_bundle_board_btn"
                                                data-mayhen-board-toggle
                                                data-board-code="{{ $bundleItem->public_code }}"
                                                data-board-payload="{{ $bundleBoardPayload }}"
                                                aria-pressed="false"
                                                title="Thêm vào Góc Phối Cưới"
                                                aria-label="Thêm {{ $bundleItem->name }} vào Góc Phối">
                                            <span data-board-icon-plus aria-hidden="true">+</span>
                                            <span data-board-icon-check aria-hidden="true" hidden>&#10003;</span>
                                        </button>
                                        <form action="{{ route('shop.go', ['publicCode' => $bundleItem->public_code]) }}"
                                              method="POST"
                                              target="_blank"
                                              rel="nofollow noopener"
                                              class="mayhen_shop_go_form">
                                            <input type="hidden" name="placement" value="bundle_rail">
                                            <button type="submit" class="mayhen_shop_buy_btn mayhen_shop_bundle_buy">
                                                Mua &nearr;
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="mayhen_shop_rail_card">
                    <h2 class="mayhen_shop_rail_heading">
                        <span>Tiện Ích Cưới Miễn Phí</span>
                    </h2>
                    <div class="mayhen_shop_planner_links">
                        <a href="{{ route('wedding.planner.index') }}" class="mayhen_shop_outline_link">Ngân Sách &amp; Sảnh 3D &rarr;</a>
                        <a href="{{ route('templates.index') }}" class="mayhen_shop_outline_link">Tạo Thiệp Cưới Online &rarr;</a>
                    </div>
                </div>
            </aside>
        </div>

        {{-- Mô tả mở rộng --}}
        @if ($product->content_html)
            @php
                $rawBody = trim((string) $product->content_html);
                $safeBody = str_contains($rawBody, '<')
                    ? strip_tags($rawBody, '<p><br><strong><b><em><i><ul><ol><li><h2><h3><h4><a><blockquote><table><thead><tbody><tr><th><td>')
                    : nl2br(e($rawBody));
            @endphp
            <section class="mayhen_shop_detail_section">
                <div class="mayhen_shop_section_bar">
                    <h2 class="mayhen_shop_section_h2">Hướng Dẫn Ứng Dụng &amp; Lưu Ý Khi Chuẩn Bị</h2>
                </div>
                <article class="mayhen_shop_prose_card">
                    {!! $safeBody !!}
                </article>
            </section>
        @endif

        {{-- Chào bán trực tiếp từ các Gian Hàng Đối Tác đang còn hiệu lực (tự loại khi gian hàng hết hạn) --}}
        @if (isset($partnerOffers) && $partnerOffers->isNotEmpty())
            <section class="mayhen_shop_detail_section" aria-label="Gian hàng đối tác đang bán sản phẩm này">
                <div class="mayhen_shop_section_bar">
                    <h2 class="mayhen_shop_section_h2">Gian Hàng Đối Tác Đang Bán Sản Phẩm Này ({{ $partnerOffers->count() }})</h2>
                </div>
                <div style="background: #FFFFFF; border-top: 1px solid #EAE5DD;">
                    @foreach ($partnerOffers as $offer)
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 0; border-bottom: 1px solid #EAE5DD; flex-wrap: wrap;">
                            <div>
                                <a href="{{ route('partner_shops.show', $offer->shop->slug) }}" style="font-weight: 700; color: #1F1D1A; text-decoration: none;">
                                    {{ $offer->shop->name }}
                                </a>
                                <div style="font-size: 12.5px; color: #665F57;">
                                    {{ $offer->name }} · {{ $offer->effectiveStock() > 0 ? 'Còn '.$offer->effectiveStock() : 'Tạm hết hàng' }}
                                </div>
                            </div>
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <strong style="color: #8B5A2B; font-size: 15px;">{{ number_format($offer->price_vnd, 0, ',', '.') }} đ</strong>
                                <a href="{{ route('partner_shops.product', [$offer->shop->slug, $offer->slug]) }}" style="display: inline-flex; align-items: center; padding: 6px 12px; border: 1px solid #8B5A2B; border-radius: 6px; color: #8B5A2B; text-decoration: none; font-size: 12.5px; font-weight: 600;">
                                    Xem tại shop →
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Lưới 10 Sản Phẩm Cùng Dịp Cưới --}}
        @if ($similarProducts->isNotEmpty())
            <section class="mayhen_shop_detail_section" aria-label="Phụ kiện cưới gợi ý tương tự">
                <div class="mayhen_shop_section_bar">
                    <h2 class="mayhen_shop_section_h2">Gợi Ý Sắm Cùng Đợt Chuẩn Bị Cưới</h2>
                    @if ($product->category)
                        <a href="{{ route('shop.category', ['categorySlug' => $product->category->slug]) }}" class="mayhen_shop_outline_link">
                            Xem toàn bộ {{ $product->category->name }} &rarr;
                        </a>
                    @endif
                </div>

                <div class="mayhen_shop_grid">
                    @foreach ($similarProducts as $sIdx => $simProduct)
                        @include('client.components.shop-product-card', [
                            'product' => $simProduct,
                            'cardIndex' => $sIdx + 4,
                            'placement' => 'similar_grid',
                        ])
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Khối Chuyển Danh Mục Nằm Gọn Cuối Trang (Không Chắn Màn Đầu Trên Mobile) --}}
        @if ($categories->isNotEmpty())
            <section class="mayhen_shop_browse_cats_box" aria-label="Khám phá các danh mục phụ kiện cưới khác">
                <div class="mayhen_shop_browse_cats_label">Khám Phá Danh Mục Khác</div>
                <div class="mayhen_shop_browse_cats_links">
                    <a href="{{ route('shop.index') }}" class="mayhen_shop_outline_link">Tất cả sản phẩm</a>
                    @foreach ($categories as $catItem)
                        <a href="{{ route('shop.category', ['categorySlug' => $catItem->slug]) }}" class="mayhen_shop_outline_link">
                            {{ $catItem->name }} ({{ $catItem->active_products_count }})
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </section>

    {{-- Thanh Mua Hàng Ghim Đáy Điện Thoại (Gọn Gàng, Đồng Nhất Tông Vàng Đồng Mây Hẹn) --}}
    <div class="mayhen_shop_sticky_bar" aria-label="Thanh mua nhanh di động">
        <img src="{{ $product->resolvedThumbnailUrl() }}"
             alt="{{ $product->name }}"
             class="mayhen_shop_sticky_thumb"
             width="40"
             height="40"
             loading="lazy">

        <div class="mayhen_shop_sticky_price_col">
            <div class="mayhen_shop_sticky_price">{{ $product->formattedPrice() }}</div>
            <div class="mayhen_shop_sticky_sub">
                {{ $product->discount_percent > 0 ? ('Tiết kiệm ' . $product->discount_percent . '%') : 'Giá ưu đãi hôm nay' }}
            </div>
        </div>

        <form action="{{ $goEndpoint }}" method="POST" target="_blank" rel="nofollow noopener" class="mayhen_shop_go_form">
            <input type="hidden" name="placement" value="sticky_bar">
            <button type="submit" class="mayhen_shop_buy_btn">
                <span>Mua Ưu Đãi</span>
                <span aria-hidden="true">&nearr;</span>
            </button>
        </form>
    </div>

    @include('client.components.shop-image-lightbox')
    @include('client.components.shop-quick-view')
    @include('client.components.shop-board-dock', ['isDetailPage' => true])
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/shop.js') }}"></script>
@endpush
