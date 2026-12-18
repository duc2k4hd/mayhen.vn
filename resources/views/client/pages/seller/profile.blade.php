@extends('client.layouts.master')

@section('title', 'Hồ sơ gian hàng — '.$shop->name)
@section('robots', 'noindex, nofollow')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/partner-shop.css') }}">
@endpush

@section('content')
<div class="mayhen_pshop_page">
    <div class="mayhen_pshop_wrap">
        <header class="mayhen_pshop_topbar">
            <div class="mayhen_pshop_brand">
                <a href="{{ route('seller.dashboard') }}" class="mayhen_pshop_icon_btn">←</a>
                <h1 class="mayhen_pshop_shop_name">Hồ sơ gian hàng</h1>
            </div>
            <a href="{{ route('seller.billing') }}" class="mayhen_pshop_btn mayhen_pshop_btn_sm">Gia hạn</a>
        </header>

        @if(session('success'))
            <div class="mayhen_pshop_notice is-success">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="mayhen_pshop_notice is-error">{{ $errors->first() }}</div>
        @endif

        <form action="{{ route('seller.profile.update') }}" method="POST" enctype="multipart/form-data" data-pshop-single-submit>
            @csrf
            <section class="mayhen_pshop_section">
                <h2 class="mayhen_pshop_section_title">Thông tin công khai</h2>
                <div class="mayhen_pshop_form_grid mayhen_pshop_form_grid_2">
                    <div>
                        <label class="mayhen_pshop_label">Tên gian hàng *</label>
                        <input type="text" name="name" required value="{{ old('name', $shop->name) }}" class="mayhen_pshop_input">
                    </div>
                    <div>
                        <label class="mayhen_pshop_label">Đường dẫn gian hàng *</label>
                        <input type="text" name="slug" required value="{{ old('slug', $shop->slug) }}" class="mayhen_pshop_input">
                        <span class="mayhen_pshop_help">Đổi đường dẫn không thay đổi hay cấp lại thời hạn quyền bán.</span>
                    </div>
                    <div>
                        <label class="mayhen_pshop_label">Số điện thoại công khai</label>
                        <input type="text" name="public_phone" value="{{ old('public_phone', $shop->public_phone) }}" class="mayhen_pshop_input">
                    </div>
                    <div>
                        <label class="mayhen_pshop_label">Email công khai</label>
                        <input type="email" name="public_email" value="{{ old('public_email', $shop->public_email) }}" class="mayhen_pshop_input">
                    </div>
                    <div>
                        <label class="mayhen_pshop_label">Địa chỉ công khai</label>
                        <input type="text" name="public_address" value="{{ old('public_address', $shop->public_address) }}" class="mayhen_pshop_input">
                    </div>
                    <div>
                        <label class="mayhen_pshop_label">Đổi logo gian hàng</label>
                        <input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp" class="mayhen_pshop_input" style="padding: 8px;">
                    </div>
                    <div style="grid-column: 1 / -1;">
                        <label class="mayhen_pshop_label">Mô tả ngắn</label>
                        <textarea name="description" class="mayhen_pshop_textarea">{{ old('description', $shop->description) }}</textarea>
                    </div>
                    <div style="grid-column: 1 / -1;">
                        <label style="display: inline-flex; align-items: center; gap: 8px; font-size: 13.5px; cursor: pointer;">
                            <input type="checkbox" name="is_visible" value="1" {{ old('is_visible', $shop->is_visible) ? 'checked' : '' }}>
                            Hiển thị gian hàng công khai (khi còn hạn và không bị khóa)
                        </label>
                    </div>
                </div>
            </section>

            <section class="mayhen_pshop_section">
                <h2 class="mayhen_pshop_section_title">Thông tin giao hàng & xử lý đơn (riêng tư)</h2>
                <div class="mayhen_pshop_form_grid mayhen_pshop_form_grid_2">
                    <div>
                        <label class="mayhen_pshop_label">Người phụ trách đơn *</label>
                        <input type="text" name="shipping_contact_name" required value="{{ old('shipping_contact_name', $shop->shipping_contact_name) }}" class="mayhen_pshop_input">
                    </div>
                    <div>
                        <label class="mayhen_pshop_label">Số điện thoại xử lý đơn *</label>
                        <input type="text" name="shipping_phone" required value="{{ old('shipping_phone', $shop->shipping_phone) }}" class="mayhen_pshop_input">
                    </div>
                    <div style="grid-column: 1 / -1;">
                        <label class="mayhen_pshop_label">Địa chỉ lấy hàng *</label>
                        <input type="text" name="shipping_address" required value="{{ old('shipping_address', $shop->shipping_address) }}" class="mayhen_pshop_input">
                    </div>
                </div>
            </section>

            <div style="padding-top: 16px;">
                <button type="submit" class="mayhen_pshop_btn mayhen_pshop_btn_primary">Lưu thay đổi</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/partner-shop.js') }}"></script>
@endpush
