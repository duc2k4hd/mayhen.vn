@extends('client.layouts.partner-center')
@section('title', 'Thông tin gian hàng — '.$shop->name)
@section('breadcrumb', 'Thông tin gian hàng')

@section('content')
<div class="mayhen_pc_head">
    <div>
        <h1 class="mayhen_pc_title">Thông tin gian hàng</h1>
        <p class="mayhen_pc_sub">Đường dẫn công khai: <strong>{{ route('partner_shops.show', $shop->slug) }}</strong></p>
    </div>
    <div class="mayhen_pc_actions">
        <a href="{{ route('partner_center.shop.preview') }}" class="mayhen_pc_btn">Xem trước Desktop / Mobile</a>
        <a href="{{ route('partner_center.shop.settings') }}" class="mayhen_pc_btn">Chính sách & Cài đặt</a>
    </div>
</div>

<form action="{{ route('partner_center.shop.update') }}" method="POST" enctype="multipart/form-data" class="mayhen_pc_form_grid" data-pc-single-submit>
    @csrf
    <div class="mayhen_pc_form_grid mayhen_pc_form_grid_2">
        <div class="mayhen_pc_field">
            <label class="mayhen_pc_label">Tên gian hàng *</label>
            <input type="text" name="name" value="{{ old('name', $shop->name) }}" required maxlength="160" class="mayhen_pc_input">
        </div>
        <div class="mayhen_pc_field">
            <label class="mayhen_pc_label">Đường dẫn gian hàng (cố định — không thể thay đổi)</label>
            <div style="display:flex;gap:6px;">
                <input type="text" value="{{ route('partner_shops.show', $shop->slug) }}" readonly disabled class="mayhen_pc_input" style="background:#F7F5F2;color:var(--pc-muted);">
                <button type="button" class="mayhen_pc_btn" data-pc-copy="{{ route('partner_shops.show', $shop->slug) }}">Sao chép</button>
            </div>
        </div>
        <div class="mayhen_pc_field">
            <label class="mayhen_pc_label">Logo gian hàng (JPG, PNG, WebP · tối đa 3MB)</label>
            @if($shop->logo_url)
                <div style="margin-bottom:6px;"><img src="{{ $shop->logo_url }}" alt="Logo hiện tại" style="width:64px;height:64px;object-fit:cover;border-radius:8px;border:1px solid var(--pc-line);"></div>
            @endif
            <input type="file" name="logo_file" accept="image/jpeg,image/png,image/webp" class="mayhen_pc_input">
        </div>
        <div class="mayhen_pc_field">
            <label class="mayhen_pc_label">Ảnh bìa gian hàng (JPG, PNG, WebP · tối đa 4MB)</label>
            @if($shop->cover_url)
                <div style="margin-bottom:6px;"><img src="{{ $shop->cover_url }}" alt="Ảnh bìa hiện tại" style="width:160px;height:64px;object-fit:cover;border-radius:6px;border:1px solid var(--pc-line);"></div>
            @endif
            <input type="file" name="cover_file" accept="image/jpeg,image/png,image/webp" class="mayhen_pc_input">
        </div>
        <div class="mayhen_pc_field">
            <label class="mayhen_pc_label">Số điện thoại công khai</label>
            <input type="text" name="public_phone" value="{{ old('public_phone', $shop->public_phone) }}" class="mayhen_pc_input">
        </div>
        <div class="mayhen_pc_field">
            <label class="mayhen_pc_label">Email liên hệ công khai</label>
            <input type="email" name="public_email" value="{{ old('public_email', $shop->public_email) }}" class="mayhen_pc_input">
        </div>
        <div class="mayhen_pc_field">
            <label class="mayhen_pc_label">Địa chỉ công khai</label>
            <input type="text" name="public_address" value="{{ old('public_address', $shop->public_address) }}" class="mayhen_pc_input">
        </div>
        <div class="mayhen_pc_field">
            <label class="mayhen_pc_label">Giờ làm việc</label>
            <input type="text" name="working_hours" value="{{ old('working_hours', $shop->working_hours) }}" class="mayhen_pc_input" placeholder="08:30 - 21:00 (Thứ 2 - Chủ Nhật)">
        </div>
    </div>

    <div class="mayhen_pc_field">
        <label class="mayhen_pc_label">Mô tả gian hàng</label>
        <textarea name="description" class="mayhen_pc_textarea">{{ old('description', $shop->description) }}</textarea>
    </div>

    <div class="mayhen_pc_section">
        <h2 class="mayhen_pc_section_title">Thông tin kho / giao hàng (không công khai)</h2>
        <div class="mayhen_pc_form_grid mayhen_pc_form_grid_2">
            <div class="mayhen_pc_field">
                <label class="mayhen_pc_label">Người phụ trách giao hàng</label>
                <input type="text" name="shipping_contact_name" value="{{ old('shipping_contact_name', $shop->shipping_contact_name) }}" class="mayhen_pc_input">
            </div>
            <div class="mayhen_pc_field">
                <label class="mayhen_pc_label">SĐT giao hàng</label>
                <input type="text" name="shipping_phone" value="{{ old('shipping_phone', $shop->shipping_phone) }}" class="mayhen_pc_input">
            </div>
        </div>
        <div class="mayhen_pc_field" style="margin-top:12px;">
            <label class="mayhen_pc_label">Địa chỉ lấy hàng</label>
            <input type="text" name="shipping_address" value="{{ old('shipping_address', $shop->shipping_address) }}" class="mayhen_pc_input">
        </div>
    </div>

    <div class="mayhen_pc_actions">
        <button type="submit" class="mayhen_pc_btn mayhen_pc_btn_primary">Lưu thông tin gian hàng</button>
    </div>
</form>
@endsection
