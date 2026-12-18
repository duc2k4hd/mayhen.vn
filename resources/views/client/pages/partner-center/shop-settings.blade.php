@extends('client.layouts.partner-center')
@section('title', 'Cài đặt gian hàng — '.$shop->name)
@section('breadcrumb', 'Cài đặt gian hàng')

@section('content')
@php $socials = is_array($shop->social_links_json) ? $shop->social_links_json : []; @endphp
<div class="mayhen_pc_head">
    <div>
        <h1 class="mayhen_pc_title">Cài đặt & Chính sách gian hàng</h1>
        <p class="mayhen_pc_sub">Chính sách bán hàng, bảo hành, đổi trả, mạng xã hội và chế độ tạm ngừng bán hàng.</p>
    </div>
</div>

<form action="{{ route('partner_center.shop.settings.update') }}" method="POST" class="mayhen_pc_form_grid" data-pc-single-submit>
    @csrf
    <div class="mayhen_pc_field">
        <label class="mayhen_pc_label">Chính sách bán hàng</label>
        <textarea name="sales_policy" class="mayhen_pc_textarea">{{ old('sales_policy', $shop->sales_policy) }}</textarea>
    </div>
    <div class="mayhen_pc_field">
        <label class="mayhen_pc_label">Chính sách bảo hành</label>
        <textarea name="warranty_policy" class="mayhen_pc_textarea">{{ old('warranty_policy', $shop->warranty_policy) }}</textarea>
    </div>
    <div class="mayhen_pc_field">
        <label class="mayhen_pc_label">Chính sách đổi trả</label>
        <textarea name="return_policy" class="mayhen_pc_textarea">{{ old('return_policy', $shop->return_policy) }}</textarea>
    </div>

    <div class="mayhen_pc_section">
        <h2 class="mayhen_pc_section_title">Liên kết mạng xã hội</h2>
        <div class="mayhen_pc_form_grid mayhen_pc_form_grid_2">
            <div class="mayhen_pc_field"><label class="mayhen_pc_label">Facebook</label><input type="url" name="facebook" value="{{ old('facebook', $socials['facebook'] ?? '') }}" class="mayhen_pc_input" placeholder="https://facebook.com/..."></div>
            <div class="mayhen_pc_field"><label class="mayhen_pc_label">Zalo</label><input type="text" name="zalo" value="{{ old('zalo', $socials['zalo'] ?? '') }}" class="mayhen_pc_input" placeholder="Số Zalo hoặc liên kết"></div>
            <div class="mayhen_pc_field"><label class="mayhen_pc_label">TikTok</label><input type="url" name="tiktok" value="{{ old('tiktok', $socials['tiktok'] ?? '') }}" class="mayhen_pc_input"></div>
            <div class="mayhen_pc_field"><label class="mayhen_pc_label">Instagram</label><input type="url" name="instagram" value="{{ old('instagram', $socials['instagram'] ?? '') }}" class="mayhen_pc_input"></div>
            <div class="mayhen_pc_field"><label class="mayhen_pc_label">Website</label><input type="url" name="website" value="{{ old('website', $socials['website'] ?? '') }}" class="mayhen_pc_input"></div>
        </div>
    </div>

    <div class="mayhen_pc_section">
        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-weight:600;">
            <input type="checkbox" name="is_visible" value="1" {{ old('is_visible', $shop->is_visible) ? 'checked' : '' }}>
            Đang mở hiển thị công khai (bỏ tích để tạm ngừng bán hàng — khách truy cập sẽ nhận 404)
        </label>
    </div>

    <div class="mayhen_pc_actions">
        <button type="submit" class="mayhen_pc_btn mayhen_pc_btn_primary">Lưu cài đặt</button>
    </div>
</form>
@endsection
