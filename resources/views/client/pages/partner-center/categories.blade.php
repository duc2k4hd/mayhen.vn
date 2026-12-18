@extends('client.layouts.partner-center')
@section('title', 'Quản lý danh mục — '.$shop->name)
@section('breadcrumb', 'Danh mục')

@section('content')
<div class="mayhen_pc_head">
    <div>
        <h1 class="mayhen_pc_title">Danh mục gian hàng</h1>
        <p class="mayhen_pc_sub">Hỗ trợ danh mục cha / con độc lập với website chính, tự động chống vòng lặp phân cấp.</p>
    </div>
</div>

<section class="mayhen_pc_section" style="padding-top:0;">
    <h2 class="mayhen_pc_section_title">Thêm danh mục mới</h2>
    <form action="{{ route('partner_center.categories.store') }}" method="POST" enctype="multipart/form-data" class="mayhen_pc_form_grid mayhen_pc_form_grid_2" data-pc-single-submit>
        @csrf
        <div class="mayhen_pc_field"><label class="mayhen_pc_label">Tên danh mục *</label><input type="text" name="name" required class="mayhen_pc_input"></div>
        <div class="mayhen_pc_field">
            <label class="mayhen_pc_label">Danh mục cha (tùy chọn)</label>
            <select name="parent_id" class="mayhen_pc_select">
                <option value="">— Danh mục gốc —</option>
                @foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
            </select>
        </div>
        <div class="mayhen_pc_field"><label class="mayhen_pc_label">Thứ tự hiển thị</label><input type="number" name="sort_order" value="0" min="0" class="mayhen_pc_input"></div>
        <div class="mayhen_pc_field"><label class="mayhen_pc_label">Ảnh danh mục (JPG, PNG, WebP)</label><input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" class="mayhen_pc_input"></div>
        <div class="mayhen_pc_field"><label class="mayhen_pc_label">Mô tả</label><input type="text" name="description" class="mayhen_pc_input"></div>
        <div class="mayhen_pc_actions" style="align-items:flex-end;">
            <button type="submit" class="mayhen_pc_btn mayhen_pc_btn_primary">+ Tạo danh mục</button>
        </div>
    </form>
</section>

<div class="mayhen_pc_row_list">
    @forelse($categories as $c)
        <div class="mayhen_pc_row_item">
            <div style="flex:1;min-width:200px;">
                <strong>{{ $c->name }}</strong>
                <span class="mayhen_pc_badge {{ $c->is_active ? 'is-ok' : '' }}">{{ $c->is_active ? 'Hiển thị' : 'Đang ẩn' }}</span>
                <div style="font-size:12px;color:var(--pc-muted);">
                    Slug: {{ $c->slug }} · Cha: {{ $c->parent?->name ?? 'Gốc' }} · Sản phẩm: {{ $c->products_count }} · Thứ tự: {{ $c->sort_order }}
                </div>
            </div>
            <div class="mayhen_pc_actions">
                <form action="{{ route('partner_center.categories.update', $c->id) }}" method="POST" class="mayhen_pc_actions">
                    @csrf @method('PUT')
                    <input type="hidden" name="name" value="{{ $c->name }}">
                    <input type="hidden" name="parent_id" value="{{ $c->parent_id }}">
                    <input type="hidden" name="sort_order" value="{{ $c->sort_order }}">
                    <input type="hidden" name="is_active" value="{{ $c->is_active ? 0 : 1 }}">
                    <button type="submit" class="mayhen_pc_btn mayhen_pc_btn_sm">{{ $c->is_active ? 'Ẩn' : 'Hiện' }}</button>
                </form>
                <form action="{{ route('partner_center.categories.destroy', $c->id) }}" method="POST" onsubmit="return confirm('Xóa danh mục này?');">
                    @csrf @method('DELETE')
                    <button type="submit" class="mayhen_pc_btn mayhen_pc_btn_sm mayhen_pc_btn_danger">Xóa</button>
                </form>
            </div>
        </div>
    @empty
        <p class="mayhen_pc_sub" style="padding:12px 0;">Chưa có danh mục nào.</p>
    @endforelse
</div>
@endsection
