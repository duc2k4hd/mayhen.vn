@extends('admin.layouts.master')

@section('title', 'Quản Trị Shop Phụ Kiện Cưới Affiliate')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/admin/css/pages/shop.css') }}">
@endpush

@section('content')
<div class="mayhen_admin_shop_page">
    <header class="mayhen_admin_shop_header">
        <div>
            <h1 class="mayhen_admin_shop_title">Shop Phụ Kiện &amp; Sính Lễ Cưới Affiliate (/shop)</h1>
            <p class="mayhen_admin_shop_subtitle">
                Ẩn 100% đường dẫn Shopee khỏi mã nguồn HTML &amp; Googlebot &bull; Lưu ảnh giữ nguyên tên gốc (trùng tự ghi đè) &bull; Nhập/Xuất CSV đa luồng O(1) RAM &amp; Diff từng ô.
            </p>
        </div>

        <div class="mayhen_admin_shop_header_actions">
            <a href="{{ route('shop.index') }}" target="_blank" rel="noopener" class="mayhen_admin_shop_btn">
                Xem /shop Ngoài Web &nearr;
            </a>
            <a href="{{ route('admin.shop.categories.index') }}" class="mayhen_admin_shop_btn">
                Danh Mục ({{ $categories->count() }})
            </a>
            <button type="button" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--gold" data-mayhen-shop-action="toggle-csv-panel">
                Nhập / Xuất CSV &amp; Ảnh Hàng Loạt
            </button>
            <a href="{{ route('admin.shop.products.create') }}" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--primary">
                + Thêm Sản Phẩm Mới
            </a>
        </div>
    </header>

    {{-- Khung Nhập / Xuất CSV Đa Luồng (O(1) RAM, Diff Từng Ô) & Tải Ảnh Hàng Loạt Giữ Nguyên Tên Gốc --}}
    <section id="mayhenAdminShopCsvPanel" class="mayhen_admin_shop_csv_panel" hidden>
        <div class="mayhen_admin_shop_csv_hub_grid">
            {{-- CỘT TRÁI: ĐỘNG CƠ NHẬP / XUẤT CSV ĐA LUỒNG SIÊU TỐC --}}
            <div class="mayhen_admin_shop_csv_box">
                <div class="mayhen_admin_shop_csv_box_head">
                    <div>
                        <strong class="mayhen_admin_shop_csv_box_title">1. Nhập / Xuất CSV Đa Luồng (Hàng Triệu Dòng &bull; Diff Từng Ô)</strong>
                        <p class="mayhen_admin_shop_help">
                            Xuất stream Keyset Cursor (O(1) RAM) có sẵn cột <code>id</code> &amp; <code>images</code>. Nhập đọc cắt mảnh 512KB/lần, chia batch đa luồng không tốn RAM hosting.
                        </p>
                    </div>
                </div>

                <div class="mayhen_admin_shop_csv_export_bar">
                    <a href="{{ route('admin.shop.csv.template') }}" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--sm">
                        ⬇ Tải File CSV Mẫu (có id &amp; images)
                    </a>
                    <a href="{{ route('admin.shop.csv.export') }}" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--gold mayhen_admin_shop_btn--sm">
                        ⬇ Xuất Toàn Bộ CSV (Streaming)
                    </a>
                    @if ($filters['category_id'] > 0 || $filters['status'] !== '')
                        <a href="{{ route('admin.shop.csv.export', ['category_id' => $filters['category_id'] ?: null, 'status' => $filters['status'] ?: null]) }}" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--sm">
                            ⬇ Xuất Theo Bộ Lọc Đang Chọn
                        </a>
                    @endif
                </div>

                <form
                    id="mayhenShopCsvImportForm"
                    action="{{ route('admin.shop.csv.import') }}"
                    method="POST"
                    enctype="multipart/form-data"
                    class="mayhen_admin_shop_csv_import_form"
                    data-batch-url="{{ route('admin.shop.csv.import_batch') }}"
                    data-finalize-url="{{ route('admin.shop.csv.import_finalize') }}"
                >
                    @csrf
                    <div class="mayhen_admin_shop_csv_config_row">
                        <div class="mayhen_admin_shop_csv_field">
                            <label for="mayhenShopCsvFile" class="mayhen_admin_shop_csv_mini_label">Tệp CSV (UTF-8 / Excel CSV)</label>
                            <input type="file" id="mayhenShopCsvFile" name="csv_file" accept=".csv,text/csv" required class="mayhen_admin_shop_input mayhen_admin_shop_input--compact">
                        </div>

                        <div class="mayhen_admin_shop_csv_field">
                            <label for="mayhenShopCsvThreads" class="mayhen_admin_shop_csv_mini_label">Số luồng song song</label>
                            <select id="mayhenShopCsvThreads" class="mayhen_admin_shop_select mayhen_admin_shop_input--compact">
                                <option value="1">1 luồng (Hosting siêu yếu)</option>
                                <option value="2" selected>2 luồng (Khuyên dùng)</option>
                                <option value="4">4 luồng (VPS / Cloud nhanh)</option>
                                <option value="6">6 luồng (Tối đa tốc độ)</option>
                            </select>
                        </div>

                        <div class="mayhen_admin_shop_csv_field">
                            <label for="mayhenShopCsvBatchSize" class="mayhen_admin_shop_csv_mini_label">Số dòng / batch</label>
                            <select id="mayhenShopCsvBatchSize" class="mayhen_admin_shop_select mayhen_admin_shop_input--compact">
                                <option value="200">200 dòng / batch</option>
                                <option value="500" selected>500 dòng / batch</option>
                                <option value="1000">1.000 dòng / batch</option>
                            </select>
                        </div>
                    </div>

                    <div class="mayhen_admin_shop_csv_actions_row">
                        <button type="submit" id="mayhenShopCsvStartBtn" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--primary mayhen_admin_shop_btn--sm">
                            ▶ Bắt Đầu Nhập Đa Luồng
                        </button>
                        <button type="button" id="mayhenShopCsvPauseBtn" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--sm" hidden>
                            ⏸ Tạm Dừng
                        </button>
                        <button type="button" id="mayhenShopCsvCancelBtn" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--danger mayhen_admin_shop_btn--sm" hidden>
                            ✕ Hủy Phiên
                        </button>
                        <button type="button" id="mayhenShopCsvReloadBtn" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--gold mayhen_admin_shop_btn--sm" hidden>
                            ↻ Tải Lại Bảng Sản Phẩm
                        </button>
                    </div>
                </form>

                {{-- Thanh tiến trình thời gian thực cho CSV Batch Engine --}}
                <div id="mayhenShopCsvHud" class="mayhen_admin_shop_progress_hud" hidden>
                    <div class="mayhen_admin_shop_progress_head">
                        <span id="mayhenShopCsvStatusText" class="mayhen_admin_shop_progress_status">Đang khởi tạo luồng đọc tệp...</span>
                        <span class="mayhen_admin_shop_progress_meta">
                            <span id="mayhenShopCsvSpeedText">0 dòng/giây</span> &bull;
                            <strong id="mayhenShopCsvPercent">0%</strong>
                        </span>
                    </div>
                    <div class="mayhen_admin_shop_progress_track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" id="mayhenShopCsvProgressTrack">
                        <div id="mayhenShopCsvProgressBar" class="mayhen_admin_shop_progress_bar"></div>
                    </div>
                    <div class="mayhen_admin_shop_metric_pills">
                        <span class="mayhen_admin_shop_metric_pill mayhen_admin_shop_metric_pill--green">
                            Tạo mới: <strong id="mayhenShopCsvStatCreated">0</strong>
                        </span>
                        <span class="mayhen_admin_shop_metric_pill mayhen_admin_shop_metric_pill--gold">
                            Cập nhật SP: <strong id="mayhenShopCsvStatUpdated">0</strong>
                        </span>
                        <span class="mayhen_admin_shop_metric_pill">
                            Ô đã đổi: <strong id="mayhenShopCsvStatCells">0</strong>
                        </span>
                        <span class="mayhen_admin_shop_metric_pill mayhen_admin_shop_metric_pill--muted">
                            Giữ nguyên (0 SQL): <strong id="mayhenShopCsvStatUnchanged">0</strong>
                        </span>
                        <span class="mayhen_admin_shop_metric_pill mayhen_admin_shop_metric_pill--red">
                            Bỏ qua / Lỗi: <strong id="mayhenShopCsvStatSkipped">0</strong>
                        </span>
                    </div>
                    <div id="mayhenShopCsvErrorWrap" class="mayhen_admin_shop_error_box" hidden>
                        <div class="mayhen_admin_shop_error_title">Chi tiết dòng bỏ qua (tối đa 50 dòng mẫu):</div>
                        <ul id="mayhenShopCsvErrorList" class="mayhen_admin_shop_error_list"></ul>
                    </div>
                </div>

                <ul class="mayhen_admin_shop_csv_rules">
                    <li><strong>Quy tắc đối chiếu:</strong> Trùng <code>id</code> &rarr; cập nhật theo <code>id</code>; để trống <code>id</code> &rarr; dò theo <code>slug</code>; không trùng cả hai &rarr; <strong>tạo mới</strong>.</li>
                    <li><strong>Diff từng ô:</strong> Chỉ chạy SQL <code>UPDATE</code> đúng những ô có giá trị thay đổi; hàng không đổi gì sẽ bỏ qua hoàn toàn (0 câu SQL). Hỗ trợ nhập file chỉ chứa vài cột cần sửa (VD: <code>id, price_vnd, images</code>).</li>
                    <li><strong>Cột <code>images</code>:</strong> Ghi tên ảnh kèm đuôi cách nhau dấu phẩy (VD: <code>sp1.jpg, sp2.jpg, sp3.webp</code>). Ảnh đầu tiên là <strong>ảnh chính</strong>, các ảnh sau là <strong>ảnh phụ</strong>. Có thể nhập CSV trước rồi tải ảnh sau.</li>
                </ul>
            </div>

            {{-- CỘT PHẢI: TẢI ẢNH SẢN PHẨM HÀNG LOẠT GIỮ NGUYÊN TÊN GỐC & TỰ GHI ĐÈ --}}
            <div class="mayhen_admin_shop_csv_box">
                <div class="mayhen_admin_shop_csv_box_head">
                    <div>
                        <strong class="mayhen_admin_shop_csv_box_title">2. Tải Lên Hàng Loạt Ảnh Sản Phẩm (Giữ Nguyên Tên Gốc)</strong>
                        <p class="mayhen_admin_shop_help">
                            Lưu trực tiếp vào <code>/assets/client/images/shop/products/{tên-gốc.ext}</code> &mdash; <strong>không tiền tố, không hậu tố</strong>. Nếu trùng tên tệp cũ sẽ tự động <strong>ghi đè (replace)</strong> an toàn.
                        </p>
                    </div>
                </div>

                <div
                    id="mayhenShopBulkImageZone"
                    class="mayhen_admin_shop_bulk_dropzone"
                    tabindex="0"
                    data-bulk-upload-url="{{ route('admin.shop.media.bulk_upload') }}"
                >
                    <div class="mayhen_admin_shop_bulk_drop_title">📁 Kéo Thả Hàng Trăm / Hàng Nghìn Ảnh Vào Đây Hoặc Bấm Chọn</div>
                    <div class="mayhen_admin_shop_bulk_drop_desc">
                        Tự động chia nhóm nhỏ (tối đa 5 ảnh / lượt &bull; 3 luồng song song) để tải mượt trên mọi hosting yếu không bị giới hạn <code>max_file_uploads</code>. Hỗ trợ JPG, PNG, WebP, GIF, AVIF.
                    </div>
                    <input
                        type="file"
                        id="mayhenShopBulkImageInput"
                        accept="image/jpeg,image/png,image/webp,image/gif,image/avif"
                        multiple
                        hidden
                    >
                </div>

                <div id="mayhenShopBulkImgHud" class="mayhen_admin_shop_progress_hud" hidden>
                    <div class="mayhen_admin_shop_progress_head">
                        <span id="mayhenShopBulkImgStatus" class="mayhen_admin_shop_progress_status">Đang tải ảnh lên máy chủ...</span>
                        <strong id="mayhenShopBulkImgPercent">0%</strong>
                    </div>
                    <div class="mayhen_admin_shop_progress_track">
                        <div id="mayhenShopBulkImgProgressBar" class="mayhen_admin_shop_progress_bar"></div>
                    </div>
                    <div class="mayhen_admin_shop_metric_pills">
                        <span class="mayhen_admin_shop_metric_pill mayhen_admin_shop_metric_pill--green">
                            Lưu mới: <strong id="mayhenShopBulkImgCreated">0</strong>
                        </span>
                        <span class="mayhen_admin_shop_metric_pill mayhen_admin_shop_metric_pill--gold">
                            Ghi đè ảnh cũ: <strong id="mayhenShopBulkImgReplaced">0</strong>
                        </span>
                        <span class="mayhen_admin_shop_metric_pill mayhen_admin_shop_metric_pill--red">
                            Lỗi: <strong id="mayhenShopBulkImgFailed">0</strong>
                        </span>
                    </div>

                    <div class="mayhen_admin_shop_bulk_log_head">
                        <span class="mayhen_admin_shop_csv_mini_label">Tệp đã tải lên (đúng tên gốc để điền vào cột <code>images</code>):</span>
                        <button type="button" id="mayhenShopBulkImgCopyBtn" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--sm" hidden>
                            📋 Copy Danh Sách Tên Ảnh Cho Excel
                        </button>
                    </div>
                    <div id="mayhenShopBulkImgLog" class="mayhen_admin_shop_bulk_log"></div>
                </div>
            </div>
        </div>
    </section>

    {{-- 4 Thẻ KPI Doanh Thu Affiliate --}}
    <section class="mayhen_admin_shop_kpi_grid" aria-label="Thống kê hiệu quả Affiliate">
        <article class="mayhen_admin_shop_kpi_card">
            <div class="mayhen_admin_shop_kpi_label">Sản Phẩm Đang Mở Bán</div>
            <div class="mayhen_admin_shop_kpi_value">
                {{ number_format($kpis['active_products']) }} / {{ number_format($kpis['total_products']) }}
            </div>
            <div class="mayhen_admin_shop_kpi_meta">
                Phân bổ trên {{ number_format($kpis['active_categories']) }} danh mục đang bật
            </div>
        </article>

        <article class="mayhen_admin_shop_kpi_card">
            <div class="mayhen_admin_shop_kpi_label">Tổng Lượt Xem Chi Tiết SP</div>
            <div class="mayhen_admin_shop_kpi_value">{{ number_format($kpis['total_views']) }}</div>
            <div class="mayhen_admin_shop_kpi_meta">
                Lưu lượng tự nhiên từ Google, Công cụ cưới &amp; Menu
            </div>
        </article>

        <article class="mayhen_admin_shop_kpi_card mayhen_admin_shop_kpi_card--highlight">
            <div class="mayhen_admin_shop_kpi_label">Lượt Bấm Sang Shopee (Clicks)</div>
            <div class="mayhen_admin_shop_kpi_value">{{ number_format($kpis['total_clicks']) }}</div>
            <div class="mayhen_admin_shop_kpi_meta">
                7 ngày qua: <strong>{{ number_format($kpis['clicks_7d']) }}</strong> &bull; 30 ngày: <strong>{{ number_format($kpis['clicks_30d']) }}</strong>
            </div>
        </article>

        <article class="mayhen_admin_shop_kpi_card">
            <div class="mayhen_admin_shop_kpi_label">Tỷ Lệ Chuyển Đổi Mua (CTR)</div>
            <div class="mayhen_admin_shop_kpi_value">{{ number_format($kpis['overall_ctr'], 1) }}%</div>
            <div class="mayhen_admin_shop_kpi_meta">
                Lưới SP: {{ number_format((int) ($placementBreakdown['grid_card'] ?? 0)) }}
                &bull; Trang chi tiết: {{ number_format((int) (($placementBreakdown['detail_hero'] ?? 0) + ($placementBreakdown['sticky_bar'] ?? 0))) }}
            </div>
        </article>
    </section>

    {{-- Top 5 Sản phẩm hút click cao nhất --}}
    @if ($topPerformers->isNotEmpty())
        <section class="mayhen_admin_shop_top_box">
            <div class="mayhen_admin_shop_top_head">
                <h2 class="mayhen_admin_shop_top_title">🔥 Top Sản Phẩm Hút Click Kiếm Hoa Hồng Cao Nhất</h2>
                <a href="{{ route('admin.shop.index', ['sort' => 'clicks_desc']) }}" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--sm">
                    Sắp xếp theo lượt click &rarr;
                </a>
            </div>
            <div class="mayhen_admin_shop_top_list">
                @foreach ($topPerformers as $topItem)
                    <div class="mayhen_admin_shop_top_item">
                        <img src="{{ $topItem->resolvedThumbnailUrl() }}" alt="{{ $topItem->name }}" class="mayhen_admin_shop_top_thumb" width="38" height="38" loading="lazy">
                        <div class="mayhen_admin_shop_top_info">
                            <div class="mayhen_admin_shop_top_name" title="{{ $topItem->name }}">{{ $topItem->name }}</div>
                            <div class="mayhen_admin_shop_top_stats">
                                {{ number_format($topItem->click_count) }} click &bull; CTR {{ number_format($topItem->ctrPercent(), 1) }}% &bull; {{ $topItem->formattedPrice() }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Thanh Lọc & Tìm Kiếm Nhanh --}}
    <section class="mayhen_admin_shop_filter_bar">
        <form action="{{ route('admin.shop.index') }}" method="GET" class="mayhen_admin_shop_filter_grid">
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Tìm tên sản phẩm, mã SKU, slug hoặc mã ẩn /shop/di/..." class="mayhen_admin_shop_input">

            <select name="category_id" class="mayhen_admin_shop_select">
                <option value="">Tất cả danh mục</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" {{ $filters['category_id'] === $cat->id ? 'selected' : '' }}>
                        {{ $cat->name }} ({{ $cat->products_count }})
                    </option>
                @endforeach
            </select>

            <select name="stage" class="mayhen_admin_shop_select">
                <option value="">Tất cả dịp lễ cưới</option>
                @foreach ($stages as $stageKey => $stageLabel)
                    <option value="{{ $stageKey }}" {{ $filters['stage'] === $stageKey ? 'selected' : '' }}>
                        {{ $stageLabel }}
                    </option>
                @endforeach
            </select>

            <select name="status" class="mayhen_admin_shop_select">
                <option value="">Mọi trạng thái</option>
                <option value="active" {{ $filters['status'] === 'active' ? 'selected' : '' }}>Đang mở bán</option>
                <option value="hidden" {{ $filters['status'] === 'hidden' ? 'selected' : '' }}>Đang tạm ẩn</option>
                <option value="featured" {{ $filters['status'] === 'featured' ? 'selected' : '' }}>Gắn nhãn Hot</option>
            </select>

            <select name="sort" class="mayhen_admin_shop_select">
                <option value="priority" {{ $filters['sort'] === 'priority' ? 'selected' : '' }}>Ưu tiên hiển thị</option>
                <option value="clicks_desc" {{ $filters['sort'] === 'clicks_desc' ? 'selected' : '' }}>Click Shopee giảm dần</option>
                <option value="views_desc" {{ $filters['sort'] === 'views_desc' ? 'selected' : '' }}>Lượt xem giảm dần</option>
                <option value="newest" {{ $filters['sort'] === 'newest' ? 'selected' : '' }}>Mới thêm gần nhất</option>
                <option value="price_asc" {{ $filters['sort'] === 'price_asc' ? 'selected' : '' }}>Giá thấp &rarr; cao</option>
            </select>

            <div class="mayhen_admin_shop_header_actions">
                <button type="submit" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--primary">Lọc</button>
                @if ($filters['q'] !== '' || $filters['category_id'] > 0 || $filters['stage'] !== '' || $filters['status'] !== '')
                    <a href="{{ route('admin.shop.index') }}" class="mayhen_admin_shop_btn">Xóa lọc</a>
                @endif
            </div>
        </form>
    </section>

    {{-- Bảng Danh Sách Sản Phẩm + Sửa Nhanh Trực Tiếp (Inline Quick-Edit) --}}
    <section class="mayhen_admin_shop_card">
        <div class="mayhen_admin_shop_table_wrap">
            <table class="mayhen_admin_shop_table">
                <thead>
                    <tr>
                        <th>Sản Phẩm &amp; Đường Dẫn</th>
                        <th>Sửa Nhanh Giá (VND), Thứ Tự &amp; Link Shopee</th>
                        <th>Hiệu Suất</th>
                        <th>Trạng Thái (1 Chạm)</th>
                        <th>Thao Tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $prod)
                        <tr>
                            <td>
                                <div class="mayhen_admin_shop_prod_cell">
                                    <img src="{{ $prod->resolvedThumbnailUrl() }}" alt="{{ $prod->name }}" class="mayhen_admin_shop_prod_thumb" width="54" height="54" loading="lazy">
                                    <div>
                                        <a href="{{ route('admin.shop.products.edit', $prod->id) }}" class="mayhen_admin_shop_prod_title">
                                            {{ $prod->name }}
                                        </a>
                                        <div class="mayhen_admin_shop_badges">
                                            @if ($prod->category)
                                                <span class="mayhen_admin_shop_badge">{{ $prod->category->name }}</span>
                                            @endif
                                            @if ($prod->stageLabel())
                                                <span class="mayhen_admin_shop_badge mayhen_admin_shop_badge--stage">{{ $prod->stageLabel() }}</span>
                                            @endif
                                            <span class="mayhen_admin_shop_badge mayhen_admin_shop_badge--discount" data-shop-discount-badge {{ $prod->discount_percent > 0 ? '' : 'hidden' }}>
                                                -{{ $prod->discount_percent }}%
                                            </span>
                                        </div>
                                        <div class="mayhen_admin_shop_code_hint">
                                            ID #{{ $prod->id }} &bull; Mã ẩn: /shop/di/{{ $prod->public_code }} &bull;
                                            <a href="{{ route('shop.show', ['productSlug' => $prod->slug]) }}" target="_blank" rel="noopener">Xem trang SP &nearr;</a>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <form action="{{ route('admin.shop.products.quick_update', $prod->id) }}" method="POST" class="mayhen_admin_shop_quick_form" data-mayhen-shop-quick-form>
                                    @csrf
                                    <div class="mayhen_admin_shop_quick_prices">
                                        <input type="text" name="price_vnd" value="{{ number_format($prod->price_vnd, 0, ',', '.') }}" placeholder="Giá bán VND" title="Giá bán hiển thị (VND)" class="mayhen_admin_shop_input mayhen_admin_shop_input--compact">
                                        <input type="text" name="original_price_vnd" value="{{ $prod->original_price_vnd ? number_format($prod->original_price_vnd, 0, ',', '.') : '' }}" placeholder="Giá gốc VND" title="Giá gốc gạch ngang (VND)" class="mayhen_admin_shop_input mayhen_admin_shop_input--compact">
                                        <input type="number" name="sort_order" value="{{ $prod->sort_order }}" min="0" title="Thứ tự ưu tiên (số nhỏ lên trước)" class="mayhen_admin_shop_input mayhen_admin_shop_input--compact">
                                    </div>
                                    <div class="mayhen_admin_shop_quick_url_row">
                                        <input type="url" name="affiliate_url" value="{{ $prod->getAttribute('affiliate_url') }}" placeholder="https://s.shopee.vn/..." title="Link Shopee Affiliate bí mật" class="mayhen_admin_shop_input mayhen_admin_shop_input--compact">
                                        <button type="submit" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--gold mayhen_admin_shop_btn--sm">
                                            Lưu
                                        </button>
                                    </div>
                                </form>
                            </td>

                            <td>
                                <div class="mayhen_admin_shop_stat_num">{{ number_format($prod->click_count) }} click</div>
                                <div class="mayhen_admin_shop_stat_sub">
                                    {{ number_format($prod->view_count) }} xem &bull; CTR {{ number_format($prod->ctrPercent(), 1) }}%
                                </div>
                            </td>

                            <td>
                                <div class="mayhen_admin_shop_toggle_stack">
                                    <form action="{{ route('admin.shop.products.quick_update', $prod->id) }}" method="POST" data-mayhen-shop-toggle-form>
                                        @csrf
                                        <input type="hidden" name="toggle_field" value="is_active">
                                        <button type="submit" class="mayhen_admin_shop_pill_toggle {{ $prod->is_active ? 'is-on' : '' }}">
                                            {{ $prod->is_active ? '● Đang bán' : '○ Đang ẩn' }}
                                        </button>
                                    </form>

                                    <form action="{{ route('admin.shop.products.quick_update', $prod->id) }}" method="POST" data-mayhen-shop-toggle-form>
                                        @csrf
                                        <input type="hidden" name="toggle_field" value="is_featured">
                                        <button type="submit" class="mayhen_admin_shop_pill_toggle {{ $prod->is_featured ? 'is-featured' : '' }}">
                                            {{ $prod->is_featured ? '★ Nổi bật' : '☆ Thường' }}
                                        </button>
                                    </form>
                                </div>
                            </td>

                            <td>
                                <div class="mayhen_admin_shop_row_actions">
                                    <a href="{{ route('admin.shop.products.edit', $prod->id) }}" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--sm">
                                        Sửa
                                    </a>

                                    <form action="{{ route('admin.shop.products.duplicate', $prod->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--sm" title="Nhân bản nhanh sản phẩm cùng nhóm">
                                            Nhân bản
                                        </button>
                                    </form>

                                    <form action="{{ route('admin.shop.products.destroy', $prod->id) }}" method="POST" data-confirm-message="Xóa vĩnh viễn sản phẩm &quot;{{ $prod->name }}&quot;?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--danger mayhen_admin_shop_btn--sm">
                                            Xóa
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="mayhen_admin_shop_empty">
                                <p>Chưa có sản phẩm nào khớp điều kiện lọc.</p>
                                <a href="{{ route('admin.shop.products.create') }}" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--primary">
                                    + Thêm Sản Phẩm Đầu Tiên Ngay
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($products->hasPages())
            <div class="mayhen_admin_shop_pagination">
                {{ $products->links() }}
            </div>
        @endif
    </section>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/admin/js/pages/shop.js') }}"></script>
@endpush
