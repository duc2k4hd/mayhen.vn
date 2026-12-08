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
                Ẩn 100% đường dẫn Shopee khỏi mã nguồn HTML &amp; Googlebot &bull; Tự nén ảnh WebP cục bộ 1:1 &bull; Tự đồng bộ <code>sitemap-shop.xml</code>.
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
                Nhập / Xuất CSV
            </button>
            <a href="{{ route('admin.shop.products.create') }}" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--primary">
                + Thêm Sản Phẩm Mới
            </a>
        </div>
    </header>

    {{-- Khung Nhập / Xuất CSV hàng loạt --}}
    <section id="mayhenAdminShopCsvPanel" class="mayhen_admin_shop_csv_panel" hidden>
        <div class="mayhen_admin_shop_csv_row">
            <div>
                <strong>Nhập &amp; Xuất Hàng Loạt Bằng Excel / CSV</strong>
                <div class="mayhen_admin_shop_help">
                    Tải file CSV mẫu, điền nhanh danh sách tên sản phẩm, giá và link Shopee Affiliate rồi tải lên để thêm hoặc cập nhật hàng chục sản phẩm cùng lúc.
                </div>
            </div>

            <div class="mayhen_admin_shop_csv_form">
                <a href="{{ route('admin.shop.csv.template') }}" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--sm">
                    Tải File CSV Mẫu
                </a>
                <a href="{{ route('admin.shop.csv.export') }}" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--sm">
                    Xuất Toàn Bộ Ra CSV
                </a>
                <form action="{{ route('admin.shop.csv.import') }}" method="POST" enctype="multipart/form-data" class="mayhen_admin_shop_csv_form">
                    @csrf
                    <input type="file" name="csv_file" accept=".csv,text/csv" required class="mayhen_admin_shop_input mayhen_admin_shop_input--compact">
                    <button type="submit" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--primary mayhen_admin_shop_btn--sm">
                        Nhập File CSV Ngay
                    </button>
                </form>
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
                                            Mã ẩn: /shop/di/{{ $prod->public_code }} &bull;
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
