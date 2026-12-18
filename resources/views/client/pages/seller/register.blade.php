@extends('client.layouts.master')

@section('title', 'Đăng ký mở gian hàng đối tác')
@section('robots', 'noindex, nofollow')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/partner-shop.css') }}">
@endpush

@section('content')
<div class="mayhen_pshop_page">
    <div class="mayhen_pshop_wrap">
        <header class="mayhen_pshop_topbar">
            <h1 class="mayhen_pshop_shop_name">Đăng ký bán hàng trên {{ \App\Models\PlatformSetting::getBrandName() }}</h1>
            <a href="{{ route('account.invitations') }}" class="mayhen_pshop_btn mayhen_pshop_btn_sm">Tài khoản</a>
        </header>

        @if($errors->any())
            <div class="mayhen_pshop_notice is-error">{{ $errors->first() }}</div>
        @endif

        <section class="mayhen_pshop_section">
            <h2 class="mayhen_pshop_section_title">Chính sách phí và thời hạn quyền bán hàng</h2>
            <div style="font-size: 13.5px; line-height: 1.7; color: var(--pshop-ink);">
                <div>• <strong>Phí duy trì gian hàng:</strong> <strong>299.000 đ / tháng dương lịch</strong> (tính từ lúc thanh toán thành công, không tự động trừ tiền, không thu thêm hoa hồng trên đơn khách mua).</div>
                @if(!$hasUsedTrialBefore)
                    <div>• <strong>Ưu đãi 7 ngày đầu:</strong> Gian hàng đầu tiên được đăng bán và nhận đơn ngay trong <strong>đúng 7 ngày (168 giờ)</strong> kể từ thời điểm tạo thành công. Mỗi tài khoản chỉ hưởng 1 lần duy nhất.</div>
                @else
                    <div style="color: var(--pshop-warn);">• <strong>Lưu ý:</strong> Tài khoản này đã sử dụng quyền 7 ngày đầu trước đó. Sau khi tạo gian hàng, bạn cần thanh toán 299.000 đ/tháng để mở bán công khai.</div>
                @endif
                <div>• <strong>Cách tính kỳ mới:</strong> Khi thanh toán (kể cả trong 7 ngày đầu hoặc gia hạn sớm), kỳ mới 1 tháng dương lịch tính ngay từ thời điểm thanh toán thành công và không cộng dồn phần thời gian còn lại.</div>
                <div>• <strong>Khi hết hạn:</strong> Đúng giây hết hạn, mọi đường dẫn công khai của gian hàng trả về <strong>HTTP 404</strong> và ngừng nhận đơn mới; dữ liệu sản phẩm và đơn hàng cũ vẫn được giữ nguyên để bạn gia hạn mở lại bất cứ lúc nào.</div>
            </div>
        </section>

        <form action="{{ route('seller.register.store') }}" method="POST" enctype="multipart/form-data" data-pshop-single-submit>
            @csrf
            <section class="mayhen_pshop_section">
                <h2 class="mayhen_pshop_section_title">1. Thông tin công khai của gian hàng</h2>
                <div class="mayhen_pshop_form_grid mayhen_pshop_form_grid_2">
                    <div>
                        <label for="mayhenPshopRegisterName" class="mayhen_pshop_label">Tên gian hàng *</label>
                        <input id="mayhenPshopRegisterName" type="text" name="name" required value="{{ old('name') }}" class="mayhen_pshop_input" placeholder="Ví dụ: Hoa Cưới Minh Tâm">
                        @error('name')<span class="mayhen_pshop_error">{{ $message }}</span>@enderror
                    </div>
                    <div>
                        <label for="mayhenPshopRegisterSlug" class="mayhen_pshop_label">Đường dẫn gian hàng *</label>
                        <input id="mayhenPshopRegisterSlug" type="text" name="slug" required value="{{ old('slug') }}" class="mayhen_pshop_input" placeholder="hoa-cuoi-minh-tam">
                        <span class="mayhen_pshop_help">Xem trước: {{ rtrim((string) config('app.url'), '/') }}/shops/<strong id="mayhenPshopSlugPreview">{{ old('slug', 'ten-gian-hang') }}</strong></span>
                        @error('slug')<span class="mayhen_pshop_error">{{ $message }}</span>@enderror
                    </div>
                    <div>
                        <label class="mayhen_pshop_label">Số điện thoại công khai (tùy chọn)</label>
                        <input type="text" name="public_phone" value="{{ old('public_phone', $user->phone) }}" class="mayhen_pshop_input">
                    </div>
                    <div>
                        <label class="mayhen_pshop_label">Email công khai (tùy chọn)</label>
                        <input type="email" name="public_email" value="{{ old('public_email', $user->email) }}" class="mayhen_pshop_input">
                    </div>
                    <div>
                        <label class="mayhen_pshop_label">Địa chỉ hiển thị công khai (tùy chọn)</label>
                        <input type="text" name="public_address" value="{{ old('public_address') }}" class="mayhen_pshop_input" placeholder="Quận/Huyện, Tỉnh/Thành phố">
                    </div>
                    <div>
                        <label class="mayhen_pshop_label">Logo gian hàng (tùy chọn, JPG/PNG/WebP ≤ 2MB)</label>
                        <input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp" class="mayhen_pshop_input" style="padding: 8px;">
                    </div>
                    <div style="grid-column: 1 / -1;">
                        <label class="mayhen_pshop_label">Mô tả ngắn về gian hàng</label>
                        <textarea name="description" class="mayhen_pshop_textarea" placeholder="Giới thiệu mặt hàng cưới, phụ kiện, dịch vụ bạn đang cung cấp...">{{ old('description') }}</textarea>
                    </div>
                </div>
            </section>

            <section class="mayhen_pshop_section">
                <h2 class="mayhen_pshop_section_title">2. Thông tin xử lý đơn & giao hàng (chỉ dùng nội bộ, không công khai)</h2>
                <div class="mayhen_pshop_form_grid mayhen_pshop_form_grid_2">
                    <div>
                        <label class="mayhen_pshop_label">Người phụ trách đơn hàng *</label>
                        <input type="text" name="shipping_contact_name" required value="{{ old('shipping_contact_name', $user->name) }}" class="mayhen_pshop_input">
                        @error('shipping_contact_name')<span class="mayhen_pshop_error">{{ $message }}</span>@enderror
                    </div>
                    <div>
                        <label class="mayhen_pshop_label">Số điện thoại xử lý đơn *</label>
                        <input type="text" name="shipping_phone" required value="{{ old('shipping_phone', $user->phone) }}" class="mayhen_pshop_input">
                        @error('shipping_phone')<span class="mayhen_pshop_error">{{ $message }}</span>@enderror
                    </div>
                    <div style="grid-column: 1 / -1;">
                        <label class="mayhen_pshop_label">Địa chỉ kho / lấy hàng *</label>
                        <input type="text" name="shipping_address" required value="{{ old('shipping_address') }}" class="mayhen_pshop_input" placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/thành">
                        @error('shipping_address')<span class="mayhen_pshop_error">{{ $message }}</span>@enderror
                    </div>
                </div>
            </section>

            <div style="padding: 16px 0;">
                <label style="display: flex; align-items: flex-start; gap: 10px; font-size: 13.5px; cursor: pointer; margin-bottom: 14px;">
                    <input type="checkbox" name="accept_terms" value="1" {{ old('accept_terms') ? 'checked' : '' }} required style="margin-top: 3px; width: 18px; height: 18px;">
                    <span>Tôi đã đọc và đồng ý với mức phí <strong>299.000 đ/tháng</strong>, quy tắc tính thời hạn quyền bán hàng và điều kiện tự động ẩn gian hàng (HTTP 404) khi hết hạn.</span>
                </label>
                @error('accept_terms')<span class="mayhen_pshop_error">{{ $message }}</span>@enderror

                <button type="submit" class="mayhen_pshop_btn mayhen_pshop_btn_primary">Xác nhận mở gian hàng</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/partner-shop.js') }}"></script>
@endpush
