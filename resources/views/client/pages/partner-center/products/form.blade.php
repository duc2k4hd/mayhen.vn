@extends('client.layouts.partner-center')
@section('title', ($product->exists ? 'Chỉnh sửa sản phẩm' : 'Thêm sản phẩm').' — '.$shop->name)
@section('breadcrumb', $product->exists ? 'Chỉnh sửa sản phẩm' : 'Thêm sản phẩm')

@section('content')
@php
    $variantsText = '';
    if ($product->exists && is_array($product->variants_json)) {
        $lines = [];
        foreach ($product->variants_json as $v) {
            if (!empty($v['label'])) {
                $lines[] = ($v['label'] ?? '').' | '.($v['price_vnd'] ?? 0).' | '.($v['stock_quantity'] ?? 0).' | '.($v['sku'] ?? '');
            }
        }
        $variantsText = implode("\n", $lines);
    }
    $attrsText = '';
    if ($product->exists && is_array($product->attributes_json)) {
        $lines = [];
        foreach ($product->attributes_json as $a) {
            if (!empty($a['key'])) {
                $lines[] = $a['key'].': '.($a['value'] ?? '');
            }
        }
        $attrsText = implode("\n", $lines);
    }
@endphp

<div class="mayhen_pc_head">
    <div>
        <h1 class="mayhen_pc_title">{{ $product->exists ? 'Chỉnh sửa sản phẩm' : 'Thêm sản phẩm mới' }}</h1>
        <p class="mayhen_pc_sub">Quản lý thông tin, SKU, giá bán, tồn kho, biến thể và thông số kỹ thuật.</p>
    </div>
    <a href="{{ route('partner_center.products') }}" class="mayhen_pc_btn">← Danh sách sản phẩm</a>
</div>

<form action="{{ $product->exists ? route('partner_center.products.update', $product->id) : route('partner_center.products.store') }}" method="POST" enctype="multipart/form-data" class="mayhen_pc_form_grid" data-pc-single-submit>
    @csrf
    @if($product->exists) @method('PUT') @endif

    <div class="mayhen_pc_form_grid mayhen_pc_form_grid_2">
        <div class="mayhen_pc_field">
            <label class="mayhen_pc_label">Tên sản phẩm *</label>
            <input type="text" name="name" value="{{ old('name', $product->name) }}" required maxlength="200" class="mayhen_pc_input">
        </div>
        <div class="mayhen_pc_field">
            <label class="mayhen_pc_label">Mã SKU</label>
            <input type="text" name="sku" value="{{ old('sku', $product->sku) }}" maxlength="80" class="mayhen_pc_input">
        </div>
        <div class="mayhen_pc_field">
            <label class="mayhen_pc_label">Danh mục gian hàng</label>
            <select name="category_id" class="mayhen_pc_select">
                <option value="">— Chưa phân loại —</option>
                @foreach($categories as $c)
                    <option value="{{ $c->id }}" @selected((int)old('category_id', $product->category_id)===$c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="mayhen_pc_field">
            <label class="mayhen_pc_label">Gắn catalog chung (tùy chọn)</label>
            <select name="shared_product_id" class="mayhen_pc_select">
                <option value="">— Sản phẩm riêng của gian hàng —</option>
                @foreach($sharedProducts as $sp)
                    <option value="{{ $sp->id }}" @selected((int)old('shared_product_id', $product->shared_product_id)===$sp->id)>{{ $sp->name }} ({{ $sp->public_code }})</option>
                @endforeach
            </select>
        </div>
        <div class="mayhen_pc_field">
            <label class="mayhen_pc_label">Giá bán (VNĐ) *</label>
            <input type="number" name="price_vnd" value="{{ old('price_vnd', $product->price_vnd ?? 0) }}" required min="0" class="mayhen_pc_input">
        </div>
        <div class="mayhen_pc_field">
            <label class="mayhen_pc_label">Giá gốc gạch ngang (VNĐ)</label>
            <input type="number" name="original_price_vnd" value="{{ old('original_price_vnd', $product->original_price_vnd) }}" min="0" class="mayhen_pc_input">
        </div>
        <div class="mayhen_pc_field">
            <label class="mayhen_pc_label">Số lượng tồn kho *</label>
            <input type="number" name="stock_quantity" value="{{ old('stock_quantity', $product->stock_quantity ?? 10) }}" required min="0" class="mayhen_pc_input">
        </div>
        <div class="mayhen_pc_field">
            <label class="mayhen_pc_label">Ngưỡng cảnh báo sắp hết hàng</label>
            <input type="number" name="low_stock_threshold" value="{{ old('low_stock_threshold', $product->low_stock_threshold ?? 5) }}" min="0" class="mayhen_pc_input">
        </div>
        <div class="mayhen_pc_field">
            <label class="mayhen_pc_label">Ảnh đại diện sản phẩm (JPG, PNG, WebP · tối đa 3MB)</label>
            @if($product->thumbnail_url)
                <div style="margin-bottom:6px;"><img src="{{ $product->thumbnail_url }}" alt="{{ $product->name }}" style="width:64px;height:64px;object-fit:cover;border-radius:6px;border:1px solid var(--pc-line);"></div>
            @endif
            <input type="file" name="thumbnail_file" accept="image/jpeg,image/png,image/webp" class="mayhen_pc_input">
        </div>
        <div class="mayhen_pc_field">
            <label class="mayhen_pc_label">Ảnh chi tiết sản phẩm (chọn nhiều ảnh)</label>
            <input type="file" name="gallery_files[]" multiple accept="image/jpeg,image/png,image/webp" class="mayhen_pc_input">
        </div>
        <div class="mayhen_pc_field">
            <label class="mayhen_pc_label">Trạng thái *</label>
            <select name="status" class="mayhen_pc_select">
                <option value="active" @selected(old('status', $product->status)==='active')>Đang bán</option>
                <option value="draft" @selected(old('status', $product->status)==='draft')>Lưu bản nháp</option>
                <option value="hidden" @selected(old('status', $product->status)==='hidden')>Đang ẩn</option>
            </select>
        </div>
    </div>

    <div class="mayhen_pc_field">
        <label class="mayhen_pc_label">Mô tả ngắn</label>
        <input type="text" name="short_description" value="{{ old('short_description', $product->short_description) }}" maxlength="500" class="mayhen_pc_input">
    </div>
    <div class="mayhen_pc_field">
        <label class="mayhen_pc_label">Mô tả chi tiết</label>
        <textarea name="description" class="mayhen_pc_textarea">{{ old('description', $product->description) }}</textarea>
    </div>
    <div class="mayhen_pc_form_grid mayhen_pc_form_grid_2">
        <div class="mayhen_pc_field">
            <label class="mayhen_pc_label">Biến thể (mỗi dòng: Tên | Giá | Tồn | SKU)</label>
            <textarea name="variants_text" class="mayhen_pc_textarea" placeholder="Size S | 250000 | 10 | SP-S&#10;Size M | 290000 | 8 | SP-M">{{ old('variants_text', $variantsText) }}</textarea>
        </div>
        <div class="mayhen_pc_field">
            <label class="mayhen_pc_label">Thông số kỹ thuật (mỗi dòng: Thuộc tính: Giá trị)</label>
            <textarea name="attributes_text" class="mayhen_pc_textarea" placeholder="Chất liệu: Lụa tơ tằm&#10;Xuất xứ: Việt Nam">{{ old('attributes_text', $attrsText) }}</textarea>
        </div>
    </div>

    <div class="mayhen_pc_actions">
        <button type="submit" class="mayhen_pc_btn mayhen_pc_btn_primary">{{ $product->exists ? 'Lưu thay đổi' : 'Tạo sản phẩm' }}</button>
    </div>
</form>

@if(isset($priceStockHistory) && $priceStockHistory->isNotEmpty())
<section class="mayhen_pc_section" style="margin-top:16px;">
    <h2 class="mayhen_pc_section_title">Lịch sử thay đổi giá & tồn kho</h2>
    <div class="mayhen_pc_table_wrap">
        <table class="mayhen_pc_table">
            <thead><tr><th>Thời gian</th><th>Loại</th><th>Tồn trước → sau</th><th>Giá trước → sau</th><th>Người thực hiện</th><th>Lý do</th></tr></thead>
            <tbody>
                @foreach($priceStockHistory as $h)
                    <tr>
                        <td>{{ $h->created_at?->format('d/m/Y H:i') }}</td>
                        <td>{{ $h->change_type }}</td>
                        <td>{{ $h->quantity_before }} → <strong>{{ $h->quantity_after }}</strong></td>
                        <td>{{ $h->price_before_vnd !== null ? number_format($h->price_before_vnd).'đ' : '—' }} → {{ $h->price_after_vnd !== null ? number_format($h->price_after_vnd).'đ' : '—' }}</td>
                        <td>{{ $h->actor?->name ?? 'Hệ thống' }}</td>
                        <td>{{ $h->reason }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endif
@endsection
