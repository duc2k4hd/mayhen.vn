<div id="mayhenShopQuickView" class="mayhen_shop_qv_backdrop" hidden role="dialog" aria-modal="true" aria-labelledby="mayhenQvTitle">
    <div class="mayhen_shop_qv_dialog">
        <button type="button" class="mayhen_shop_qv_close" data-mayhen-qv-close aria-label="Đóng xem nhanh">&times;</button>

        <div class="mayhen_shop_qv_top">
            <img id="mayhenQvImg" src="{{ asset('assets/client/images/shop/default-product-400.webp') }}" alt="" class="mayhen_shop_qv_img" width="140" height="140">
            <div>
                <div class="mayhen_shop_qv_meta_line">
                    <span id="mayhenQvStage" hidden></span>
                    <span id="mayhenQvDiscount" class="mayhen_shop_savings_badge" hidden></span>
                </div>
                <h3 id="mayhenQvTitle" class="mayhen_shop_qv_title"></h3>
                <div class="mayhen_shop_price_main_line">
                    <span id="mayhenQvPrice" class="mayhen_shop_detail_price"></span>
                    <span id="mayhenQvOrig" class="mayhen_shop_detail_orig" hidden></span>
                </div>
            </div>
        </div>

        <div id="mayhenQvVoucher" class="mayhen_shop_qv_voucher" hidden></div>
        <p id="mayhenQvSummary" class="mayhen_shop_summary_text" hidden></p>
        <ul id="mayhenQvHighlights" class="mayhen_shop_highlights_list" hidden></ul>

        <div class="mayhen_shop_qv_actions">
            <a id="mayhenQvDetailLink" href="{{ route('shop.index') }}" class="mayhen_shop_card_qv_btn">
                Xem chi tiết
            </a>

            <button type="button"
                    id="mayhenQvBoardBtn"
                    class="mayhen_shop_card_qv_btn mayhen_shop_qv_board_btn"
                    data-mayhen-board-toggle
                    data-board-code=""
                    data-board-payload=""
                    data-board-label-add="+ Góc Phối"
                    data-board-label-added="✓ Đã Lưu"
                    aria-pressed="false">
                + Góc Phối
            </button>

            <form id="mayhenQvGoForm" action="{{ route('shop.index') }}" method="POST" target="_blank" rel="nofollow noopener" class="mayhen_shop_go_form">
                <input type="hidden" name="placement" value="quick_view">
                <button type="submit" class="mayhen_shop_buy_btn mayhen_shop_buy_btn--lg">
                    <span>Mua Giá Ưu Đãi Ngay</span>
                    <span aria-hidden="true">&nearr;</span>
                </button>
            </form>
        </div>
    </div>
</div>
