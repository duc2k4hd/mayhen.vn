@extends('staff.layouts.master')

@section('title', 'Quản Lý Sản Phẩm Shop Cưới')
@section('page_title', 'Shop Cưới')

@section('content')
    <div class="mayhen_staff_page_head">
        <div>
            <h1 class="mayhen_staff_page_title">Quản Lý Sản Phẩm Shop Cưới</h1>
            <p class="mayhen_staff_page_sub">
                Cập nhật giá bán, link Affiliate và thêm sản phẩm mới (không xóa vĩnh viễn).
                @if (! $canPublish)
                    Sản phẩm mới sẽ ở trạng thái <strong>Chờ duyệt</strong>.
                @endif
            </p>
        </div>
    </div>

    @if ($canEdit)
        <details class="mayhen_staff_card">
            <summary class="mayhen_staff_card_head mayhen_staff_summary_toggle">
                <span class="mayhen_staff_card_title">+ Thêm Sản Phẩm Shop Cưới Mới</span>
                <span class="mayhen_staff_badge mayhen_staff_badge--primary">{{ $canPublish ? 'Có thể mở bán ngay' : 'Lưu Chờ Duyệt' }}</span>
            </summary>
            <div class="mayhen_staff_card_body">
                <form action="{{ route('staff.shop.store') }}" method="POST" enctype="multipart/form-data" class="mayhen_staff_form_stack">
                    @csrf
                    <div class="mayhen_staff_grid_2">
                        <div class="mayhen_staff_field">
                            <label for="shop_name">Tên sản phẩm *</label>
                            <input type="text" id="shop_name" name="name" value="{{ old('name') }}" required placeholder="VD: Hộp đựng nhẫn cưới nhung kem">
                        </div>
                        <div class="mayhen_staff_field">
                            <label for="shop_cat">Danh mục *</label>
                            <select id="shop_cat" name="category_id" required>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}" @selected(old('category_id') == $cat->id)>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mayhen_staff_field">
                            <label for="shop_price">Giá bán (VNĐ) *</label>
                            <input type="number" id="shop_price" name="price_vnd" value="{{ old('price_vnd') }}" min="1000" required placeholder="89000">
                        </div>
                        <div class="mayhen_staff_field">
                            <label for="shop_orig_price">Giá gốc niêm yết (VNĐ)</label>
                            <input type="number" id="shop_orig_price" name="original_price_vnd" value="{{ old('original_price_vnd') }}" min="0" placeholder="145000">
                        </div>
                        <div class="mayhen_staff_field">
                            <label for="shop_stage">Giai đoạn lễ cưới</label>
                            <select id="shop_stage" name="wedding_stage_tag">
                                <option value="">-- Không bắt buộc --</option>
                                @foreach ($stages as $sKey => $sLabel)
                                    <option value="{{ $sKey }}">{{ $sLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mayhen_staff_field">
                            <label for="shop_image">Ảnh sản phẩm (lưu cục bộ giữ nguyên tên)</label>
                            <input type="file" id="shop_image" name="image" accept="image/*">
                        </div>
                    </div>
                    <div class="mayhen_staff_field">
                        <label for="shop_affiliate_url">Đường dẫn Affiliate (Shopee / Lazada / TikTok...) *</label>
                        <input type="url" id="shop_affiliate_url" name="affiliate_url" value="{{ old('affiliate_url') }}" required placeholder="https://shopee.vn/...">
                    </div>
                    @if ($canPublish)
                        <label class="mayhen_staff_login_remember">
                            <input type="checkbox" name="is_active" value="1" checked>
                            <span>Bật hiển thị công khai trên Shop Cưới ngay</span>
                        </label>
                    @endif
                    <div>
                        <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--primary">Lưu Sản Phẩm</button>
                    </div>
                </form>
            </div>
        </details>
    @endif

    <div class="mayhen_staff_tabs">
        <a href="{{ route('staff.shop.index', ['status' => 'all', 'category_id' => $categoryId, 'q' => $q]) }}" class="mayhen_staff_tab {{ $status === 'all' ? 'is-active' : '' }}">Tất cả ({{ $counts['all'] }})</a>
        <a href="{{ route('staff.shop.index', ['status' => 'active', 'category_id' => $categoryId, 'q' => $q]) }}" class="mayhen_staff_tab {{ $status === 'active' ? 'is-active' : '' }}">Đang bán ({{ $counts['active'] }})</a>
        <a href="{{ route('staff.shop.index', ['status' => 'inactive', 'category_id' => $categoryId, 'q' => $q]) }}" class="mayhen_staff_tab {{ $status === 'inactive' ? 'is-active' : '' }}">Chờ duyệt / Ẩn ({{ $counts['inactive'] }})</a>
    </div>

    <form method="GET" action="{{ route('staff.shop.index') }}" class="mayhen_staff_filter_bar">
        <input type="search" name="q" value="{{ $q }}" class="mayhen_staff_filter_search" placeholder="Tìm tên sản phẩm, mã SKU hoặc mã ẩn...">
        <select name="category_id" class="mayhen_staff_filter_select" aria-label="Danh mục">
            <option value="">Tất cả danh mục</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat->id }}" @selected((string) $categoryId === (string) $cat->id)>{{ $cat->name }}</option>
            @endforeach
        </select>
        <input type="hidden" name="status" value="{{ $status }}">
        <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--primary">Lọc</button>
    </form>

    <section class="mayhen_staff_card">
        <div class="mayhen_staff_card_body">
            @if ($products->isEmpty())
                <div class="mayhen_staff_empty">Không có sản phẩm nào khớp bộ lọc.</div>
            @else
                <div class="mayhen_staff_item_list">
                    @foreach ($products as $product)
                        <div class="mayhen_staff_card mayhen_staff_sub_card">
                            <div class="mayhen_staff_card_head">
                                <div class="mayhen_staff_shop_head_info">
                                    @if ($product->thumbnail_url)
                                        <img src="{{ $product->thumbnail_url }}" alt="{{ $product->name }}" class="mayhen_staff_shop_thumb" loading="lazy">
                                    @endif
                                    <div>
                                        <strong>{{ $product->name }}</strong>
                                        <div class="mayhen_staff_action_row_sub">
                                            {{ $product->category?->name ?? 'Shop Cưới' }}
                                            &middot; Mã ẩn: <code>/shop/di/{{ $product->public_code }}</code>
                                            &middot; {{ $product->click_count }} click
                                        </div>
                                    </div>
                                </div>
                                <span class="mayhen_staff_badge {{ $product->is_active ? 'mayhen_staff_badge--success' : 'mayhen_staff_badge--warning' }}">
                                    {{ $product->is_active ? 'Đang bán' : 'Chờ duyệt / Ẩn' }}
                                </span>
                            </div>

                            @if ($canEdit)
                                <div class="mayhen_staff_card_body">
                                    <form action="{{ route('staff.shop.quick_update', $product->id) }}" method="POST" class="mayhen_staff_form_stack">
                                        @csrf
                                        <div class="mayhen_staff_shop_quick_grid">
                                            <input type="number" name="price_vnd" value="{{ $product->price_vnd }}" min="1000" required aria-label="Giá bán" placeholder="Giá bán">
                                            <input type="number" name="original_price_vnd" value="{{ $product->original_price_vnd }}" min="0" aria-label="Giá gốc" placeholder="Giá gốc">
                                            @if ($canPublish)
                                                <select name="is_active" class="mayhen_staff_select_sm" aria-label="Hiển thị">
                                                    <option value="1" @selected($product->is_active)>Đang bán</option>
                                                    <option value="0" @selected(! $product->is_active)>Tạm ẩn</option>
                                                </select>
                                            @endif
                                        </div>
                                        <div class="mayhen_staff_inline_update_form">
                                            <input type="url" name="affiliate_url" value="{{ $product->affiliate_url }}" required class="mayhen_staff_filter_search" placeholder="https://shopee.vn/..." aria-label="Link Affiliate">
                                            <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--sm mayhen_staff_btn--primary">Lưu Nhanh</button>
                                        </div>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
        @if ($products->hasPages())
            <div class="mayhen_staff_pagination">
                {{ $products->links() }}
            </div>
        @endif
    </section>
@endsection
