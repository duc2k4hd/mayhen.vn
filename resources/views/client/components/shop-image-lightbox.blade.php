@php
    /** @var \App\Models\ShopProduct $product */
    /** @var list<array{thumb: string, cover: string, alt: string}> $galleryItems */
    $totalPhotos = count($galleryItems);
@endphp
<div id="mayhenShopLightbox"
     class="mayhen_shop_lb_backdrop"
     hidden
     role="dialog"
     aria-modal="true"
     aria-label="Trình xem ảnh phóng to {{ $product->name }}">
    <div class="mayhen_shop_lb_shell" id="mayhenShopLbShell">
        {{-- Thanh công cụ trên cùng: Đếm ảnh, Zoom, Xoay, Trình chiếu, Toàn màn hình, Đóng --}}
        <div class="mayhen_shop_lb_topbar">
            <div class="mayhen_shop_lb_counter_group">
                <span id="mayhenLbCounter" class="mayhen_shop_lb_counter">1 / {{ $totalPhotos }}</span>
                <span class="mayhen_shop_lb_prod_name">{{ $product->name }}</span>
            </div>

            <div class="mayhen_shop_lb_tools" role="toolbar" aria-label="Công cụ xem ảnh">
                <button type="button" class="mayhen_shop_lb_tool_btn" data-lb-action="zoom-out" title="Thu nhỏ (-)" aria-label="Thu nhỏ">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/><line x1="8" y1="11" x2="14" y2="11"/></svg>
                </button>
                <span id="mayhenLbZoomLabel" class="mayhen_shop_lb_zoom_pct">100%</span>
                <button type="button" class="mayhen_shop_lb_tool_btn" data-lb-action="zoom-in" title="Phóng to (+)" aria-label="Phóng to">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/><line x1="11" y1="8" x2="11" y2="14"/><line x1="8" y1="11" x2="14" y2="11"/></svg>
                </button>
                <button type="button" class="mayhen_shop_lb_tool_btn mayhen_shop_lb_tool_btn--hide-xs" data-lb-action="reset" title="Về tỷ lệ gốc (0)" aria-label="Đặt lại tỷ lệ gốc">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
                </button>
                <button type="button" class="mayhen_shop_lb_tool_btn" data-lb-action="rotate" title="Xoay ảnh 90° (R)" aria-label="Xoay ảnh 90 độ">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/></svg>
                </button>
                @if ($totalPhotos > 1)
                    <button type="button" class="mayhen_shop_lb_tool_btn" data-lb-action="slideshow" id="mayhenLbSlideshowBtn" title="Trình chiếu tự động" aria-label="Trình chiếu tự động" aria-pressed="false">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" data-icon-play><polygon points="6 4 20 12 6 20 6 4"/></svg>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" data-icon-pause hidden><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>
                    </button>
                @endif
                <button type="button" class="mayhen_shop_lb_tool_btn mayhen_shop_lb_tool_btn--hide-xs" data-lb-action="fullscreen" title="Toàn màn hình" aria-label="Toàn màn hình">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3H5a2 2 0 0 0-2 2v3"/><path d="M21 8V5a2 2 0 0 0-2-2h-3"/><path d="M3 16v3a2 2 0 0 0 2 2h3"/><path d="M16 21h3a2 2 0 0 0 2-2v-3"/></svg>
                </button>
                <button type="button" class="mayhen_shop_lb_tool_btn mayhen_shop_lb_close_btn" data-lb-action="close" title="Đóng (ESC)" aria-label="Đóng trình xem ảnh">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
        </div>

        {{-- Sân khấu xem ảnh trung tâm: Vuốt mượt 60fps, Chụm/Chạm đúp phóng to, Kéo di chuyển --}}
        <div class="mayhen_shop_lb_stage" id="mayhenLbStage">
            @if ($totalPhotos > 1)
                <button type="button" class="mayhen_shop_lb_nav mayhen_shop_lb_nav--prev" data-lb-action="prev" aria-label="Ảnh trước">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
                </button>
            @endif

            <div class="mayhen_shop_lb_canvas" id="mayhenLbCanvas">
                <img id="mayhenLbImg"
                     src="{{ $galleryItems[0]['cover'] ?? $product->resolvedCoverUrl() }}"
                     alt="{{ $galleryItems[0]['alt'] ?? $product->resolvedImageAlt() }}"
                     class="mayhen_shop_lb_img"
                     draggable="false">
            </div>

            @if ($totalPhotos > 1)
                <button type="button" class="mayhen_shop_lb_nav mayhen_shop_lb_nav--next" data-lb-action="next" aria-label="Ảnh tiếp theo">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                </button>
            @endif

            <div id="mayhenLbCaption" class="mayhen_shop_lb_caption">
                {{ $galleryItems[0]['alt'] ?? $product->resolvedImageAlt() }}
            </div>
        </div>

        {{-- Thanh dưới: Dải thumbnail lướt chọn nhanh + Giá & nút Mua 1 chạm --}}
        <div class="mayhen_shop_lb_footer">
            @if ($totalPhotos > 1)
                <div id="mayhenLbThumbs" class="mayhen_shop_lb_thumbs" role="tablist" aria-label="Danh sách toàn bộ ảnh sản phẩm">
                    @foreach ($galleryItems as $lbIdx => $lbItem)
                        <button type="button"
                                class="mayhen_shop_lb_thumb {{ $lbIdx === 0 ? 'is-active' : '' }}"
                                data-lb-thumb-index="{{ $lbIdx }}"
                                aria-label="Chuyển tới ảnh {{ $lbIdx + 1 }}">
                            <img src="{{ $lbItem['thumb'] }}" alt="{{ $lbItem['alt'] }}" width="52" height="52" loading="lazy">
                        </button>
                    @endforeach
                </div>
            @endif

            <div class="mayhen_shop_lb_buy_strip">
                <div class="mayhen_shop_lb_price_info">
                    <span class="mayhen_shop_lb_price">{{ $product->formattedPrice() }}</span>
                    @if ($product->formattedOriginalPrice())
                        <span class="mayhen_shop_lb_orig">{{ $product->formattedOriginalPrice() }}</span>
                    @endif
                </div>

                <div class="mayhen_shop_lb_cta_group">
                    <button type="button"
                            class="mayhen_shop_lb_board_btn"
                            data-mayhen-board-toggle
                            data-board-code="{{ $product->public_code }}"
                            data-board-payload="{{ json_encode($product->toPublicBoardPayload(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_APOS | JSON_HEX_QUOT) }}"
                            data-board-label-add="+ Góc Phối"
                            data-board-label-added="✓ Góc Phối"
                            aria-pressed="false">
                        + Góc Phối
                    </button>

                    <form action="{{ route('shop.go', ['publicCode' => $product->public_code]) }}"
                          method="POST"
                          target="_blank"
                          rel="nofollow noopener"
                          class="mayhen_shop_go_form">
                        <input type="hidden" name="placement" value="lightbox">
                        <button type="submit" class="mayhen_shop_buy_btn mayhen_shop_lb_buy_btn">
                            <span>Mua Giá Ưu Đãi</span>
                            <span aria-hidden="true">&nearr;</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
