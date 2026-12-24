@extends('partner.layouts.master')

@section('title', 'Đăng Ký Đối Tác Studio & Wedding Planner | ' . \App\Models\PlatformSetting::getBrandName())

@section('content')
@php
    $brandName = \App\Models\PlatformSetting::getBrandName();
    $brandNameUpper = \App\Models\PlatformSetting::getBrandNameUpper();
@endphp
<div class="mayhen_partner_reg_wrap">
    {{-- Header Banner --}}
    <div class="mayhen_partner_reg_header">
        <span class="mayhen_partner_portal_pill">MẠNG LƯỚI ĐỐI TÁC {{ $brandNameUpper }}</span>
        <h1 class="mayhen_partner_reg_title">
            Gia Nhập Cổng Đối Tác Studio &amp; Wedding Planner
        </h1>
        <p class="mayhen_partner_reg_desc">
            Nâng tầm dịch vụ cưới, khởi tạo thiệp cưới không giới hạn số lượng cho khách hàng (mỗi thiệp lưu {{ \App\Models\Partner::CLIENT_INVITATION_MONTHS }} tháng, mở quyền sau khi hồ sơ được duyệt; tính năng Plus/Pro áp dụng cho từng thiệp được đưa vào gói), gắn logo thương hiệu độc quyền và nhận chiết khấu hoa hồng hấp dẫn.
        </p>
    </div>

    @if(session('info'))
        <div class="mayhen_partner_alert mayhen_partner_alert--info">
            {{ session('info') }}
        </div>
    @endif
    @if(session('warning'))
        <div class="mayhen_partner_alert mayhen_partner_alert--error">
            {{ session('warning') }}
        </div>
    @endif
    @if(session('error'))
        <div class="mayhen_partner_alert mayhen_partner_alert--error">
            {{ session('error') }}
        </div>
    @endif

    {{-- 3 Key Benefits Bar --}}
    <div class="mayhen_partner_reg_benefits">
        <div class="mayhen_partner_reg_benefit_card">
            <div class="mayhen_partner_reg_benefit_icon">⚜️</div>
            <strong>Co-Branding Độc Quyền</strong>
            <span>Khắc tên &amp; logo Studio ở chân thiệp của khách</span>
        </div>
        <div class="mayhen_partner_reg_benefit_card">
            <div class="mayhen_partner_reg_benefit_icon">💰</div>
            <strong>Chiết Khấu 20% - 30%</strong>
            <span>Hoa hồng theo từng đơn khách nhập mã của bạn, chi sau đối soát</span>
        </div>
        <div class="mayhen_partner_reg_benefit_card">
            <div class="mayhen_partner_reg_benefit_icon">🔑</div>
            <strong>Bàn Giao 1-Chạm</strong>
            <span>Chuyển giao quyền chỉnh sửa cho cặp đôi bảo mật</span>
        </div>
    </div>

    {{-- Registration Form Card --}}
    <div class="mayhen_partner_card">
        <form action="{{ route('partner.register.store') }}" method="POST">
            @csrf

            <div class="form_group">
                <label class="form_label" for="business_name">Tên Studio / Ảnh Viện / Wedding Planner *</label>
                <input 
                    type="text" 
                    name="business_name" 
                    id="business_name" 
                    class="form_input" 
                    required 
                    placeholder="Ví dụ: Élysee Wedding Studio, The Planners Vietnam..." 
                    value="{{ old('business_name') }}"
                >
                @error('business_name')
                    <span class="mayhen_partner_field_error">{{ $message }}</span>
                @enderror
            </div>

            <div class="mayhen_partner_form_row_2">
                <div class="form_group">
                    <label class="form_label" for="phone">Số điện thoại liên hệ *</label>
                    <input 
                        type="tel" 
                        name="phone" 
                        id="phone" 
                        class="form_input" 
                        required 
                        placeholder="0912 345 678" 
                        value="{{ old('phone', auth()->user()?->phone) }}"
                    >
                    @error('phone')
                        <span class="mayhen_partner_field_error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form_group">
                    <label class="form_label" for="email">Email doanh nghiệp *</label>
                    <input 
                        type="email" 
                        name="email" 
                        id="email" 
                        class="form_input" 
                        required 
                        placeholder="contact@studio.vn" 
                        value="{{ old('email', auth()->user()?->email) }}"
                    >
                    @error('email')
                        <span class="mayhen_partner_field_error">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="mayhen_partner_form_row_2">
                <div class="form_group">
                    <label class="form_label" for="partner_type">Lĩnh vực hoạt động chính</label>
                    <select name="partner_type" id="partner_type" class="form_select">
                        <option value="wedding_studio">Studio Áo Cưới &amp; Chụp Ảnh Cưới</option>
                        <option value="wedding_planner">Wedding Planner &amp; Điều Phối Tiệc Cưới</option>
                        <option value="venue_hotel">Trung Tâm Tiệc Cưới &amp; Khách Sạn</option>
                        <option value="makeup_stylist">Chuyên Viên Trang Điểm / Stylist Cưới</option>
                        <option value="other">Dịch Vụ Cưới Khác</option>
                    </select>
                </div>

                <div class="form_group">
                    <label class="form_label" for="website">Website / Fanpage / TikTok (tùy chọn)</label>
                    <input 
                        type="url" 
                        name="website" 
                        id="website" 
                        class="form_input" 
                        placeholder="https://facebook.com/studio..." 
                        value="{{ old('website') }}"
                    >
                </div>
            </div>

            <div class="form_group">
                <label class="form_label" for="address">Địa chỉ cơ sở Studio</label>
                <input 
                    type="text" 
                    name="address" 
                    id="address" 
                    class="form_input" 
                    placeholder="Ví dụ: 128 Nguyễn Trãi, Quận 1, TP. Hồ Chí Minh" 
                    value="{{ old('address') }}"
                >
            </div>

            <div class="mayhen_partner_reg_submit">
                <button type="submit" class="mayhen_partner_btn mayhen_partner_btn--gold mayhen_partner_reg_submit_btn">
                    Hoàn Tất Đăng Ký &amp; Kích Hoạt Cổng Đối Tác
                </button>
            </div>

            <p class="mayhen_partner_reg_terms">
                Bằng việc đăng ký, bạn đồng ý với Điều khoản Đối tác &amp; Chính sách bảo mật dữ liệu khách hàng của {{ $brandName }}.
            </p>
        </form>
    </div>
</div>
@endsection

