@extends('client.layouts.master')

@section('title', $sharedTitle !== '' ? ($sharedTitle . ' — Góc Phối Đồ Cưới Mây Hẹn') : 'Góc Phối & Dự Trù Đồ Cưới Trực Quan')
@section('meta_description', 'Gom các phụ kiện cưới, sính lễ ăn hỏi và đồ decor phòng tân hôn vào cùng một bảng phối màu trực quan, dự trù chi phí tự động và gửi người thương xem duyệt qua Zalo.')
@section('meta_robots', 'noindex, follow')
@section('canonical', $canonicalUrl)

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/shop.css') }}">
@endpush

@section('content')
@php
    $sharedItemsJson = json_encode($sharedItems, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_APOS | JSON_HEX_QUOT);
    $stagesJson = json_encode($stages, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_APOS | JSON_HEX_QUOT);
    $initialSuggestionsPayload = $suggestedProducts->map(static fn ($p) => $p->toPublicBoardPayload())->values()->all();
    $initialSuggestionsJson = json_encode($initialSuggestionsPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_APOS | JSON_HEX_QUOT);
@endphp

<div class="mayhen_shop_page mayhen_shop_board_page"
     id="mayhenShopBoardPage"
     data-board-url="{{ route('shop.board') }}"
     data-hydrate-url="{{ route('shop.board.hydrate') }}"
     data-shop-index-url="{{ route('shop.index') }}"
     data-shared-mode="{{ $sharedMode ? '1' : '0' }}"
     data-shared-bg="{{ $sharedBg }}"
     data-shared-layout="{{ $sharedLayout ?? 'grid' }}"
     data-shared-title="{{ $sharedTitle }}"
     data-shared-items="{{ $sharedItemsJson }}"
     data-stages="{{ $stagesJson }}"
     data-initial-suggestions="{{ $initialSuggestionsJson }}">

    {{-- Thanh Đầu Trang Góc Phối Trắng Tinh Gọn --}}
    <section class="mayhen_shop_top_strip mayhen_shop_board_top_strip">
        <div class="mayhen_shop_container">
            <nav class="mayhen_shop_breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Trang chủ</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('shop.index') }}">Shop Cưới</a>
                <span aria-hidden="true">/</span>
                <span class="mayhen_shop_breadcrumb_current">Góc Phối &amp; Dự Trù Đồ Cưới</span>
            </nav>

            <div class="mayhen_shop_board_hero_row">
                <div class="mayhen_shop_board_title_col">
                    <div class="mayhen_shop_board_eyebrow">Bảng Phối Decor &amp; Dự Trù Sắm Cưới</div>
                    <div class="mayhen_shop_board_title_edit_wrap">
                        <h1 class="mayhen_shop_h1 mayhen_shop_board_h1" id="mayhenBoardHeadingDisplay">
                            {{ $sharedTitle !== '' ? $sharedTitle : 'Góc Phối Đồ Cưới Của Chúng Mình' }}
                        </h1>
                        <input type="text"
                               id="mayhenBoardTitleInput"
                               class="mayhen_shop_board_title_input"
                               value="{{ $sharedTitle !== '' ? $sharedTitle : 'Góc Phối Đồ Cưới Của Chúng Mình' }}"
                               maxlength="80"
                               aria-label="Đặt tên cho Góc Phối Cưới"
                               placeholder="VD: Phòng Tân Hôn &amp; Lễ Ăn Hỏi 12/2026"
                               hidden>
                        <button type="button"
                                id="mayhenBoardEditTitleBtn"
                                class="mayhen_shop_board_icon_pill"
                                title="Đặt tên cho bảng phối này"
                                aria-label="Đổi tên Góc Phối">
                            Đổi tên
                        </button>
                        <span id="mayhenBoardSavedBadge" class="mayhen_shop_board_saved_badge" hidden>
                            &#10003; Đã tự động lưu
                        </span>
                    </div>
                    <p class="mayhen_shop_lead mayhen_shop_board_lead">
                        Đặt các món decor &amp; phụ kiện cưới cạnh nhau để ướm tone màu, nhẩm tổng chi phí, gửi Zalo cho người thương duyệt rồi bấm Mua Ưu Đãi từng món.
                    </p>
                </div>

                <div class="mayhen_shop_board_hero_actions">
                    <button type="button" class="mayhen_shop_board_btn_outline" id="mayhenBoardShareBtn">
                        Gửi Vợ / Chồng (Zalo)
                    </button>
                    <button type="button" class="mayhen_shop_board_btn_outline" id="mayhenBoardExportPngBtn">
                        Tải Ảnh Bảng Phối (PNG)
                    </button>
                    <a href="{{ route('shop.index') }}" class="mayhen_shop_board_btn_primary">
                        + Chọn Thêm Đồ Cưới
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="mayhen_shop_container mayhen_shop_board_body_wrap">
        {{-- Dải Thông Báo Khi Mở Link Chia Sẻ Từ Vợ / Chồng / Người Thân --}}
        <div id="mayhenBoardSharedBanner" class="mayhen_shop_board_shared_banner" {{ $sharedMode ? '' : 'hidden' }}>
            <div class="mayhen_shop_board_shared_text">
                <strong>Bạn đang xem Góc Phối Cưới được chia sẻ.</strong>
                Có thể bấm <em>Mua Ưu Đãi</em> ngay từng món hoặc lưu bản phối này về máy để tự điều chỉnh thêm.
            </div>
            <div class="mayhen_shop_board_shared_actions">
                <button type="button" class="mayhen_shop_board_btn_primary" id="mayhenBoardAdoptSharedBtn">
                    Lưu Thành Góc Phối Của Tôi
                </button>
                <a href="{{ route('shop.board') }}" class="mayhen_shop_board_btn_outline">
                    Về Bảng Của Tôi
                </a>
            </div>
        </div>

        {{-- 4 Chỉ Số Dự Trù Nhanh (Gọn 2x2 trên Mobile, 4x1 trên Desktop) --}}
        <div id="mayhenBoardSummaryGrid" class="mayhen_shop_board_summary_grid" hidden>
            <div class="mayhen_shop_board_stat_card">
                <div class="mayhen_shop_board_stat_label">Món Trong Góc Phối</div>
                <div class="mayhen_shop_board_stat_val" id="mayhenBoardStatCount">0 món</div>
                <div class="mayhen_shop_board_stat_sub" id="mayhenBoardStatUnits">Tổng 0 sản phẩm</div>
            </div>

            <div class="mayhen_shop_board_stat_card mayhen_shop_board_stat_card--accent">
                <div class="mayhen_shop_board_stat_label">Tổng Dự Trù Chi Phí</div>
                <div class="mayhen_shop_board_stat_val" id="mayhenBoardStatTotal">0đ</div>
                <div class="mayhen_shop_board_stat_sub" id="mayhenBoardStatRemaining">Còn cần mua: 0đ</div>
            </div>

            <div class="mayhen_shop_board_stat_card">
                <div class="mayhen_shop_board_stat_label">Tiết Kiệm Ưu Đãi</div>
                <div class="mayhen_shop_board_stat_val" id="mayhenBoardStatSavings">0đ</div>
                <div class="mayhen_shop_board_stat_sub" id="mayhenBoardStatDays">Đặt trước lễ để kịp nhận</div>
            </div>

            <div class="mayhen_shop_board_stat_card">
                <div class="mayhen_shop_board_stat_label">Tiến Độ Đã Đặt Shopee</div>
                <div class="mayhen_shop_board_stat_val" id="mayhenBoardStatProgress">0 / 0 món</div>
                <div class="mayhen_shop_board_progress_track">
                    <div id="mayhenBoardProgressBar" class="mayhen_shop_board_progress_bar"></div>
                </div>
            </div>
        </div>

        {{-- Thanh Chuyển Chế Độ Xem + Lọc Theo Không Gian Cưới --}}
        <div id="mayhenBoardToolbar" class="mayhen_shop_board_toolbar" hidden>
            <div class="mayhen_shop_board_mode_tabs" role="tablist" aria-label="Chế độ xem Góc Phối">
                <button type="button"
                        class="mayhen_shop_board_mode_tab is-active"
                        role="tab"
                        aria-selected="true"
                        data-board-view="moodboard">
                    Bảng Phối Trực Quan (Moodboard)
                </button>
                <button type="button"
                        class="mayhen_shop_board_mode_tab"
                        role="tab"
                        aria-selected="false"
                        data-board-view="checklist">
                    Dự Trù &amp; Checklist Mua Sắm
                </button>
            </div>

            <div class="mayhen_shop_board_zone_filters" id="mayhenBoardZoneFilters" aria-label="Lọc theo khu vực đám cưới">
                <button type="button" class="mayhen_shop_quick_chip is-active" data-board-zone="">Tất cả góc cưới</button>
            </div>
        </div>

        {{-- CHẾ ĐỘ 1: SÂN KHẤU PHỐI ĐỒ TRỰC QUAN (MOODBOARD 4 PHÔNG NỀN + LƯỚI / KÉO THẢ TỰ DO) --}}
        <section id="mayhenBoardMoodboardPanel" class="mayhen_shop_board_workspace_card" hidden>
            <div class="mayhen_shop_board_stage_controls">
                <div class="mayhen_shop_board_swatches" role="group" aria-label="Chọn phông nền không gian cưới">
                    <span class="mayhen_shop_board_ctrl_label">Phông nền ướm màu:</span>
                    <button type="button" class="mayhen_shop_board_swatch is-active" data-board-bg="linen" aria-label="Nền Kem Lụa Linen">
                        <span class="mayhen_shop_board_swatch_dot mayhen_shop_board_swatch_dot--linen"></span>
                        <span>Kem Linen</span>
                    </button>
                    <button type="button" class="mayhen_shop_board_swatch" data-board-bg="gallery" aria-label="Nền Trắng Sảnh Tiệc">
                        <span class="mayhen_shop_board_swatch_dot mayhen_shop_board_swatch_dot--gallery"></span>
                        <span>Trắng Sảnh</span>
                    </button>
                    <button type="button" class="mayhen_shop_board_swatch" data-board-bg="walnut" aria-label="Nền Gỗ Óc Chó Ấm">
                        <span class="mayhen_shop_board_swatch_dot mayhen_shop_board_swatch_dot--walnut"></span>
                        <span>Gỗ Óc Chó</span>
                    </button>
                    <button type="button" class="mayhen_shop_board_swatch" data-board-bg="crimson" aria-label="Nền Đỏ Son Gia Tiên">
                        <span class="mayhen_shop_board_swatch_dot mayhen_shop_board_swatch_dot--crimson"></span>
                        <span>Đỏ Gia Tiên</span>
                    </button>
                </div>

                <div class="mayhen_shop_board_layout_controls">
                    <button type="button" class="mayhen_shop_board_mini_tab is-active" data-board-layout="grid">
                        Xếp Lưới Gọn
                    </button>
                    <button type="button" class="mayhen_shop_board_mini_tab" data-board-layout="canvas">
                        Kéo Thả Tự Do
                    </button>
                    <button type="button" class="mayhen_shop_board_mini_tab" id="mayhenBoardResetCanvasBtn" hidden>
                        Đặt Lại Vị Trí
                    </button>
                    <button type="button" class="mayhen_shop_board_mini_tab mayhen_shop_board_mini_tab--danger" id="mayhenBoardClearAllBtn">
                        Xóa Hết
                    </button>
                </div>
            </div>

            <p id="mayhenBoardCanvasHint" class="mayhen_shop_board_canvas_hint" hidden>
                Kéo từng tấm ảnh đến vị trí mong muốn để ướm bố cục bàn Gallery / phòng cưới, bấm <strong>− / +</strong> trên góc ảnh để chỉnh kích thước to nhỏ.
            </p>

            <div id="mayhenBoardStage"
                 class="mayhen_shop_board_stage mayhen_shop_board_stage--linen mayhen_shop_board_stage--grid"
                 data-bg-theme="linen"
                 data-layout-mode="grid">
            </div>
        </section>

        {{-- CHẾ ĐỘ 2: BẢNG DỰ TRÙ CHI PHÍ & CHECKLIST MUA SẮM THEO TỪNG GÓC LỄ --}}
        <section id="mayhenBoardChecklistPanel" class="mayhen_shop_board_checklist_wrap" hidden></section>

        {{-- TRẠNG THÁI TRỐNG KHI CHƯA CHỌN MÓN NÀO --}}
        <section id="mayhenBoardEmptyState" class="mayhen_shop_board_empty_card" {{ $sharedMode && $sharedItems !== [] ? 'hidden' : '' }}>
            <div class="mayhen_shop_board_empty_badge">Góc Phối Trực Quan &bull; Không Cần Đăng Nhập</div>
            <h2 class="mayhen_shop_board_empty_title">Góc Phối Đồ Cưới Của Bạn Đang Trống</h2>
            <p class="mayhen_shop_board_empty_desc">
                Hãy bấm nút <strong>+</strong> trên các món decor phòng tân hôn, hộp nhẫn cưới, sính lễ ăn hỏi hoặc quà cảm ơn bên dưới để gom vào cùng một khung ngắm tone màu và dự trù chi phí.
            </p>
            <div class="mayhen_shop_board_empty_actions">
                <a href="{{ route('shop.index') }}" class="mayhen_shop_board_btn_primary">
                    Khám Phá Toàn Bộ Shop Cưới &rarr;
                </a>
                @if ($categories->isNotEmpty())
                    @foreach ($categories->take(3) as $quickCat)
                        <a href="{{ route('shop.category', ['categorySlug' => $quickCat->slug]) }}" class="mayhen_shop_board_btn_outline">
                            {{ $quickCat->name }}
                        </a>
                    @endforeach
                @endif
            </div>
        </section>

        {{-- GỢI Ý LẤP ĐẦY GÓC CƯỚI (SMART CROSS-SELL 1 CHẠM) --}}
        <section id="mayhenBoardSuggestSection" class="mayhen_shop_board_suggest_section">
            <div class="mayhen_shop_section_bar">
                <div>
                    <h2 class="mayhen_shop_section_h2" id="mayhenBoardSuggestHeading">Gợi Ý Sắm Thêm Cho Đồng Bộ Đám Cưới</h2>
                    <p class="mayhen_shop_board_suggest_sub">Bấm <strong>+ Phối ngay</strong> để đặt thử món này cạnh các món đã chọn.</p>
                </div>
                <a href="{{ route('shop.index') }}" class="mayhen_shop_outline_link">Xem toàn bộ kệ hàng &rarr;</a>
            </div>
            <div id="mayhenBoardSuggestGrid" class="mayhen_shop_board_suggest_grid"></div>
        </section>

        {{-- DẢI KẾT NỐI KẾ HOẠCH CƯỚI 3D & THIỆP CƯỚI --}}
        <aside class="mayhen_shop_planner_strip" aria-label="Đồng bộ với hệ sinh thái cưới Mây Hẹn">
            <div class="mayhen_shop_planner_text">
                <strong>Chốt xong danh sách đồ cưới?</strong> Đưa tổng dự trù này vào Bảng Ngân Sách Hai Họ, dựng Sảnh Tiệc 3D và chọn Mẫu Thiệp Cưới Online đồng điệu tông màu.
            </div>
            <div class="mayhen_shop_planner_links">
                <a href="{{ route('wedding.planner.index') }}" class="mayhen_shop_outline_link">Lập Kế Hoạch &amp; Sảnh 3D &rarr;</a>
                <a href="{{ route('templates.index') }}" class="mayhen_shop_outline_link">Kho Thiệp Cưới Online &rarr;</a>
            </div>
        </aside>
    </section>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/shop.js') }}"></script>
@endpush
