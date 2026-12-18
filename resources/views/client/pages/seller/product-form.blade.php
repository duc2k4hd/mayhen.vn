@extends('client.layouts.master')

@section('title', ($product->exists ? 'Sửa sản phẩm' : 'Thêm sản phẩm mới').' — '.$shop->name)
@section('robots', 'noindex, nofollow')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/partner-shop.css') }}">
@endpush

@section('content')
@php
    $variantsText = old('variants_text');
    if ($variantsText === null && $product->exists && $product->hasVariants()) {
        $variantsText = collect($product->normalizedVariants())
            ->map(static fn ($v) => "{$v['label']} | {$v['price_vnd']} | {$v['stock_quantity']} | {$v['sku']}")
            ->implode("\n");
    }
@endphp
<div class="mayhen_pshop_page">
    <div class="mayhen_pshop_wrap">
        <header class="mayhen_pshop_topbar">
            <div class="mayhen_pshop_brand">
                <a href="{{ route('seller.products') }}" class="mayhen_pshop_icon_btn">←</a>
                <h1 class="mayhen_pshop_shop_name">{{ $product->exists ? 'Sửa sản phẩm' : 'Đăng sản phẩm mới' }}</h1>
            </div>
        </header>

        @if($errors->any())
            <div class="mayhen_pshop_notice is-error">{{ $errors->first() }}</div>
        @endif

        <form action="{{ $product->exists ? route('seller.products.update', $product->id) : route('seller.products.store') }}" method="POST" enctype="multipart/form-data" data-pshop-single-submit>
            @csrf
            @if($product->exists) @method('PUT') @endif

            <section class="mayhen_pshop_section">
                <div class="mayhen_pshop_form_grid mayhen_pshop_form_grid_2">
                    <div style="grid-column: 1 / -1;">
                        <label class="mayhen_pshop_label">Tên sản phẩm *</label>
                        <input type="text" name="name" required value="{{ old('name', $product->name) }}" class="mayhen_pshop_input">
                    </div>
                    <div>
                        <label class="mayhen_pshop_label">Danh mục của gian hàng</label>
                        <select name="category_id" class="mayhen_pshop_select">
                            <option value="">— Không chọn —</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ (string) old('category_id', $product->category_id) === (string) $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mayhen_pshop_label">Mã hàng (SKU)</label>
                        <input type="text" name="sku" value="{{ old('sku', $product->sku) }}" class="mayhen_pshop_input">
                    </div>
                    <div>
                        <label class="mayhen_pshop_label">Giá bán (VND) *</label>
                        <input type="number" name="price_vnd" required min="0" value="{{ old('price_vnd', $product->price_vnd) }}" class="mayhen_pshop_input">
                    </div>
                    <div>
                        <label class="mayhen_pshop_label">Giá gốc gạch ngang (tùy chọn)</label>
                        <input type="number" name="original_price_vnd" min="0" value="{{ old('original_price_vnd', $product->original_price_vnd) }}" class="mayhen_pshop_input">
                    </div>
                    <div>
                        <label class="mayhen_pshop_label">Tồn kho *</label>
                        <input type="number" name="stock_quantity" required min="0" value="{{ old('stock_quantity', $product->stock_quantity ?? 10) }}" class="mayhen_pshop_input">
                    </div>
                    <div>
                        <label class="mayhen_pshop_label">Trạng thái hiển thị</label>
                        <select name="status" class="mayhen_pshop_select">
                            <option value="active" {{ old('status', $product->status) === 'active' ? 'selected' : '' }}>Đang bán</option>
                            <option value="draft" {{ old('status', $product->status) === 'draft' ? 'selected' : '' }}>Lưu nháp</option>
                            <option value="hidden" {{ old('status', $product->status) === 'hidden' ? 'selected' : '' }}>Tạm ẩn</option>
                        </select>
                    </div>
                    <div>
                        <label class="mayhen_pshop_label">Ảnh sản phẩm (JPG/PNG/WebP ≤ 3MB)</label>
                        <input type="file" name="thumbnail" accept=".jpg,.jpeg,.png,.webp" class="mayhen_pshop_input" style="padding: 8px;">
                    </div>
                    <div>
                        <label class="mayhen_pshop_label">Liên kết sản phẩm chung trên Mây Hẹn (tùy chọn)</label>
                        <select name="shared_product_id" class="mayhen_pshop_select">
                            <option value="">— Sản phẩm riêng của gian hàng —</option>
                            @foreach($sharedProducts as $sp)
                                <option value="{{ $sp->id }}" {{ (string) old('shared_product_id', $product->shared_product_id) === (string) $sp->id ? 'selected' : '' }}>{{ $sp->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div style="grid-column: 1 / -1;">
                        <label class="mayhen_pshop_label">Biến thể / Phân loại (tùy chọn, mỗi dòng 1 phân loại)</label>
                        <textarea name="variants_text" class="mayhen_pshop_textarea" placeholder="Màu Đỏ - Size M | 350000 | 10 | SKU-DO-M&#10;Màu Trắng - Size L | 380000 | 5 | SKU-TR-L">{{ $variantsText }}</textarea>
                        <span class="mayhen_pshop_help">Định dạng mỗi dòng: <code>Tên phân loại | Giá VND | Tồn kho | Mã SKU</code></span>
                    </div>
                    <div style="grid-column: 1 / -1;">
                        <label class="mayhen_pshop_label">Mô tả ngắn</label>
                        <input type="text" name="short_description" value="{{ old('short_description', $product->short_description) }}" class="mayhen_pshop_input">
                    </div>
                    <div style="grid-column: 1 / -1;">
                        <label class="mayhen_pshop_label">Mô tả chi tiết</label>
                        <textarea name="description" class="mayhen_pshop_textarea">{{ old('description', $product->description) }}</textarea>
                    </div>
                </div>
            </section>

            <div style="padding-top: 16px; display: flex; gap: 8px;">
                <button type="submit" class="mayhen_pshop_btn mayhen_pshop_btn_primary">{{ $product->exists ? 'Lưu sản phẩm' : 'Đăng sản phẩm' }}</button>
                <a href="{{ route('seller.products') }}" class="mayhen_pshop_btn">Hủy</a>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/partner-shop.js') }}"></script>
@endpush
