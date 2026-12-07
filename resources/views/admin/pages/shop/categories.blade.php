@extends('admin.layouts.master')

@section('title', 'Quản Lý Danh Mục Shop Phụ Kiện Cưới')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/admin/css/pages/shop.css') }}">
@endpush

@section('content')
@php
    $isEditingCat = $editingCategory !== null;
@endphp

<div class="mayhen_admin_shop_page">
    <header class="mayhen_admin_shop_header">
        <div>
            <h1 class="mayhen_admin_shop_title">Danh Mục Cửa Hàng Phụ Kiện Cưới (/shop/danh-muc/*)</h1>
            <p class="mayhen_admin_shop_subtitle">
                Mỗi danh mục là một trang đích SEO độc lập đón trọn bộ từ khóa ngách cưới hỏi và tự động xuất vào <code>sitemap-shop.xml</code>.
            </p>
        </div>

        <div class="mayhen_admin_shop_header_actions">
            <a href="{{ route('admin.shop.index') }}" class="mayhen_admin_shop_btn">
                &larr; Quản Lý Sản Phẩm
            </a>
            <form action="{{ route('admin.shop.categories.seed_defaults') }}" method="POST">
                @csrf
                <button type="submit" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--gold">
                    ✦ Nạp 8 Danh Mục Cưới Mẫu
                </button>
            </form>
            <a href="{{ route('admin.shop.products.create') }}" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--primary">
                + Thêm Sản Phẩm
            </a>
        </div>
    </header>

    @if ($errors->any())
        <div class="mayhen_admin_alert mayhen_admin_alert_danger" role="alert">
            <div>
                <strong>Vui lòng kiểm tra lại:</strong>
                <ul>
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <div class="mayhen_admin_shop_cat_grid">
        {{-- CỘT TRÁI: FORM THÊM / SỬA DANH MỤC --}}
        <section class="mayhen_admin_shop_section">
            <div class="mayhen_admin_shop_section_head">
                <h2 class="mayhen_admin_shop_section_title">
                    {{ $isEditingCat ? 'Sửa Danh Mục: ' . $editingCategory->name : 'Tạo Danh Mục Mới' }}
                </h2>
                @if ($isEditingCat)
                    <a href="{{ route('admin.shop.categories.index') }}" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--sm">
                        + Tạo Mới
                    </a>
                @endif
            </div>

            <form action="{{ $isEditingCat ? route('admin.shop.categories.update', $editingCategory->id) : route('admin.shop.categories.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @if ($isEditingCat)
                    @method('PUT')
                @endif

                <div class="mayhen_admin_shop_field">
                    <label for="shopFieldName" class="mayhen_admin_shop_label">
                        <span>Tên danh mục <span class="mayhen_admin_shop_req">*</span></span>
                    </label>
                    <input type="text" id="shopFieldName" name="name" value="{{ old('name', $editingCategory?->name) }}" required maxlength="150" placeholder="VD: Trang Trí Phòng Tân Hôn" class="mayhen_admin_shop_input">
                </div>

                <div class="mayhen_admin_shop_field_grid_2">
                    <div class="mayhen_admin_shop_field">
                        <label for="shopFieldSlug" class="mayhen_admin_shop_label">
                            <span>Slug URL <span class="mayhen_admin_shop_req">*</span></span>
                        </label>
                        <input type="text" id="shopFieldSlug" name="slug" value="{{ old('slug', $editingCategory?->slug) }}" required maxlength="160" placeholder="trang-tri-phong-tan-hon" class="mayhen_admin_shop_input">
                    </div>

                    <div class="mayhen_admin_shop_field">
                        <label for="catSortOrder" class="mayhen_admin_shop_label">
                            <span>Thứ tự ưu tiên</span>
                        </label>
                        <input type="number" id="catSortOrder" name="sort_order" value="{{ old('sort_order', $editingCategory?->sort_order ?? 0) }}" min="0" class="mayhen_admin_shop_input">
                    </div>
                </div>

                <div class="mayhen_admin_shop_field">
                    <label for="shopFieldSummary" class="mayhen_admin_shop_label">
                        <span>Mô tả ngắn trên đầu trang danh mục</span>
                    </label>
                    <textarea id="shopFieldSummary" name="short_description" rows="2" maxlength="350" placeholder="Giới thiệu ngắn gọn các món phụ kiện trong danh mục này..." class="mayhen_admin_shop_textarea">{{ old('short_description', $editingCategory?->short_description) }}</textarea>
                </div>

                <div class="mayhen_admin_shop_field">
                    <label for="catSeoIntro" class="mayhen_admin_shop_label">
                        <span>Đoạn dẫn tư vấn SEO cuối trang danh mục (HTML sạch)</span>
                    </label>
                    <textarea id="catSeoIntro" name="seo_intro_html" rows="3" maxlength="4000" placeholder="<p>Kinh nghiệm chọn phụ kiện đồng bộ tông màu đám cưới...</p>" class="mayhen_admin_shop_textarea">{{ old('seo_intro_html', $editingCategory?->seo_intro_html) }}</textarea>
                </div>

                <div class="mayhen_admin_shop_field">
                    <label for="catIconFile" class="mayhen_admin_shop_label">
                        <span>Ảnh đại diện tròn trên thanh Pill danh mục (WebP 1:1)</span>
                    </label>
                    <input type="file" id="catIconFile" name="icon_file" accept="image/jpeg,image/png,image/webp" class="mayhen_admin_shop_input mayhen_admin_shop_input--compact">
                </div>

                <div class="mayhen_admin_shop_section_head">
                    <span class="mayhen_admin_shop_section_title">Cấu Hình Meta SEO Danh Mục</span>
                    <button type="button" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--gold mayhen_admin_shop_btn--sm" data-mayhen-shop-action="autofill-seo">
                        ✦ Điền Nhanh SEO
                    </button>
                </div>

                <div class="mayhen_admin_shop_field">
                    <label for="shopFieldMetaTitle" class="mayhen_admin_shop_label">
                        <span>Meta Title</span>
                        <span id="shopMetaTitleCount">0/65</span>
                    </label>
                    <input type="text" id="shopFieldMetaTitle" name="meta_title" value="{{ old('meta_title', $editingCategory?->meta_title) }}" maxlength="180" class="mayhen_admin_shop_input">
                </div>

                <div class="mayhen_admin_shop_field">
                    <label for="shopFieldMetaDesc" class="mayhen_admin_shop_label">
                        <span>Meta Description</span>
                        <span id="shopMetaDescCount">0/158</span>
                    </label>
                    <textarea id="shopFieldMetaDesc" name="meta_description" rows="2" maxlength="320" class="mayhen_admin_shop_textarea">{{ old('meta_description', $editingCategory?->meta_description) }}</textarea>
                </div>

                <div class="mayhen_admin_shop_field">
                    <label class="mayhen_admin_shop_check_item">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $editingCategory?->is_active ?? true) ? 'checked' : '' }}>
                        <span><strong>Kích hoạt hiển thị danh mục</strong></span>
                    </label>
                </div>

                <button type="submit" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--primary">
                    {{ $isEditingCat ? '✓ Cập Nhật Danh Mục' : '+ Lưu Danh Mục Mới' }}
                </button>
            </form>
        </section>

        {{-- CỘT PHẢI: BẢNG DANH SÁCH DANH MỤC --}}
        <section class="mayhen_admin_shop_card">
            <div class="mayhen_admin_shop_table_wrap">
                <table class="mayhen_admin_shop_table">
                    <thead>
                        <tr>
                            <th>Thứ Tự</th>
                            <th>Danh Mục &amp; URL SEO</th>
                            <th>Số SP</th>
                            <th>Trạng Thái</th>
                            <th>Thao Tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($categories as $cat)
                            <tr>
                                <td class="mayhen_admin_shop_stat_num">#{{ $cat->sort_order }}</td>
                                <td>
                                    <div class="mayhen_admin_shop_prod_cell">
                                        <img src="{{ $cat->resolvedIconUrl() }}" alt="{{ $cat->name }}" class="mayhen_admin_shop_prod_thumb" width="44" height="44" loading="lazy">
                                        <div>
                                            <a href="{{ route('admin.shop.categories.index', ['edit' => $cat->id]) }}" class="mayhen_admin_shop_prod_title">
                                                {{ $cat->name }}
                                            </a>
                                            <div class="mayhen_admin_shop_code_hint">
                                                <a href="{{ route('shop.category', ['categorySlug' => $cat->slug]) }}" target="_blank" rel="noopener">
                                                    /shop/danh-muc/{{ $cat->slug }} &nearr;
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="mayhen_admin_shop_stat_num">{{ $cat->active_products_count }} / {{ $cat->products_count }}</div>
                                    <div class="mayhen_admin_shop_stat_sub">đang mở bán</div>
                                </td>
                                <td>
                                    <form action="{{ route('admin.shop.categories.toggle', $cat->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="mayhen_admin_shop_pill_toggle {{ $cat->is_active ? 'is-on' : '' }}">
                                            {{ $cat->is_active ? '● Đang bật' : '○ Đang ẩn' }}
                                        </button>
                                    </form>
                                </td>
                                <td>
                                    <div class="mayhen_admin_shop_row_actions">
                                        <a href="{{ route('admin.shop.index', ['category_id' => $cat->id]) }}" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--sm">
                                            Xem SP
                                        </a>
                                        <a href="{{ route('admin.shop.categories.index', ['edit' => $cat->id]) }}" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--sm">
                                            Sửa
                                        </a>
                                        @if ($cat->products_count === 0)
                                            <form action="{{ route('admin.shop.categories.destroy', $cat->id) }}" method="POST" data-confirm-message="Xóa danh mục &quot;{{ $cat->name }}&quot;?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="mayhen_admin_shop_btn mayhen_admin_shop_btn--danger mayhen_admin_shop_btn--sm">
                                                    Xóa
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="mayhen_admin_shop_empty">
                                    Chưa có danh mục nào. Bấm <strong>✦ Nạp 8 Danh Mục Cưới Mẫu</strong> ở góc trên để khởi tạo ngay.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/admin/js/pages/shop.js') }}"></script>
@endpush
