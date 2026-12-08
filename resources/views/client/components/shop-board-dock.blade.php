@php
    $isDetailPage = ! empty($isDetailPage);
@endphp
<div id="mayhenShopBoardRoot"
     data-board-url="{{ route('shop.board') }}"
     data-hydrate-url="{{ route('shop.board.hydrate') }}"
     data-has-sticky-bar="{{ $isDetailPage ? '1' : '0' }}">

    {{-- Thanh Khay Nổi Thông Minh (Chỉ hiện khi khách đã thêm từ 1 món vào Góc Phối Cưới) --}}
    <button type="button"
            id="mayhenShopBoardDock"
            class="mayhen_shop_board_dock {{ $isDetailPage ? 'mayhen_shop_board_dock--above-sticky' : '' }}"
            hidden
            aria-label="Mở nhanh Góc Phối Đồ Cưới">
        <span id="mayhenShopBoardDockThumbs" class="mayhen_shop_board_dock_thumbs" aria-hidden="true"></span>
        <span class="mayhen_shop_board_dock_copy">
            <span class="mayhen_shop_board_dock_label">Góc Phối Cưới</span>
            <span id="mayhenShopBoardDockMeta" class="mayhen_shop_board_dock_meta">0 món &bull; 0đ</span>
        </span>
        <span class="mayhen_shop_board_dock_cta">Xem &rarr;</span>
    </button>

    {{-- Ngăn Kéo Trượt Nhanh Xem Trước Góc Phối Không Rời Trang --}}
    <div id="mayhenShopBoardDrawer"
         class="mayhen_shop_board_drawer_backdrop"
         hidden
         role="dialog"
         aria-modal="true"
         aria-labelledby="mayhenShopDrawerTitle">
        <div class="mayhen_shop_board_drawer_panel">
            <div class="mayhen_shop_board_drawer_head">
                <div>
                    <h2 id="mayhenShopDrawerTitle" class="mayhen_shop_board_drawer_title">Góc Phối &amp; Dự Trù Cưới</h2>
                    <p id="mayhenShopDrawerSub" class="mayhen_shop_board_drawer_sub">Xem nhanh độ hợp tone &amp; tổng chi phí dự kiến</p>
                </div>
                <button type="button" class="mayhen_shop_board_drawer_close" data-mayhen-board-drawer-close aria-label="Đóng Góc Phối">&times;</button>
            </div>

            <div class="mayhen_shop_board_drawer_body">
                {{-- Dải ảnh ghép mini nhìn nhanh độ hài hòa màu sắc --}}
                <div id="mayhenShopDrawerMosaicWrap" class="mayhen_shop_board_drawer_mosaic_wrap" hidden>
                    <div class="mayhen_shop_board_drawer_section_label">Xem nhanh tổng thể phối màu</div>
                    <div id="mayhenShopDrawerMosaic" class="mayhen_shop_board_drawer_mosaic"></div>
                </div>

                {{-- Danh sách món đã gom kèm tăng/giảm SL, tick Đã đặt & Mua Ưu Đãi 1 chạm --}}
                <div id="mayhenShopDrawerList" class="mayhen_shop_board_drawer_list"></div>

                <div id="mayhenShopDrawerEmpty" class="mayhen_shop_board_drawer_empty" hidden>
                    <p>Chưa có món đồ cưới nào trong Góc Phối.</p>
                    <p class="mayhen_shop_board_drawer_empty_hint">Bấm nút <strong>+</strong> ở góc ảnh bất kỳ sản phẩm nào để gom vào ngắm chung và dự trù chi phí.</p>
                </div>
            </div>

            <div class="mayhen_shop_board_drawer_foot">
                <div class="mayhen_shop_board_drawer_totals">
                    <div>
                        <span class="mayhen_shop_board_drawer_total_lbl">Tổng dự trù</span>
                        <strong id="mayhenShopDrawerTotalPrice" class="mayhen_shop_board_drawer_total_val">0đ</strong>
                    </div>
                    <span id="mayhenShopDrawerSavings" class="mayhen_shop_board_drawer_savings" hidden></span>
                </div>

                <div class="mayhen_shop_board_drawer_actions">
                    <button type="button"
                            class="mayhen_shop_board_btn_outline"
                            data-mayhen-board-share>
                        Gửi Zalo
                    </button>
                    <a href="{{ route('shop.board') }}" class="mayhen_shop_board_btn_primary">
                        Mở Bảng Phối Đầy Đủ &rarr;
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
