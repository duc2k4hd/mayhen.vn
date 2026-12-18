@extends('client.layouts.partner-center')
@section('title', 'Đăng ký Gian hàng Đối tác')
@section('breadcrumb', 'Đăng ký gian hàng')

@section('content')
<div style="max-width:680px;margin:0 auto;">
    <div class="mayhen_pc_head">
        <div>
            <h1 class="mayhen_pc_title">Đăng ký mở Gian hàng Đối tác</h1>
            <p class="mayhen_pc_sub">
                @if($hasUsedTrial)
                    Tài khoản đã từng sử dụng 7 ngày đầu tiên. Sau khi tạo gian hàng, bạn có thể gia hạn 299.000đ/tháng dương lịch để mở bán công khai.
                @else
                    Miễn phí mở bán trong 7 ngày đầu tiên (168 giờ) kể từ lúc đăng ký. Sau 7 ngày, phí duy trì là 299.000đ/tháng dương lịch.
                @endif
            </p>
        </div>
    </div>

    <form action="{{ route('partner_center.register.store') }}" method="POST" class="mayhen_pc_form_grid" data-pc-single-submit>
        @csrf
        <div class="mayhen_pc_field">
            <label class="mayhen_pc_label">Tên gian hàng *</label>
            <input type="text" name="name" value="{{ old('name') }}" required maxlength="160" class="mayhen_pc_input" placeholder="Ví dụ: Hoa Cưới An Nhiên Studio">
        </div>
        <div class="mayhen_pc_field">
            <label class="mayhen_pc_label">Đường dẫn gian hàng (tùy chọn — tự tạo từ tên nếu để trống)</label>
            <input type="text" name="slug" value="{{ old('slug') }}" maxlength="120" class="mayhen_pc_input" placeholder="hoa-cuoi-an-nhien">
        </div>
        <div class="mayhen_pc_field">
            <label class="mayhen_pc_label">Mô tả gian hàng</label>
            <textarea name="description" class="mayhen_pc_textarea" placeholder="Giới thiệu ngắn về sản phẩm, dịch vụ của gian hàng...">{{ old('description') }}</textarea>
        </div>
        <div class="mayhen_pc_form_grid mayhen_pc_form_grid_2">
            <div class="mayhen_pc_field">
                <label class="mayhen_pc_label">Số điện thoại công khai</label>
                <input type="text" name="public_phone" value="{{ old('public_phone') }}" class="mayhen_pc_input">
            </div>
            <div class="mayhen_pc_field">
                <label class="mayhen_pc_label">Email liên hệ công khai</label>
                <input type="email" name="public_email" value="{{ old('public_email', auth()->user()->email) }}" class="mayhen_pc_input">
            </div>
        </div>
        <div class="mayhen_pc_field">
            <label class="mayhen_pc_label">Địa chỉ gian hàng</label>
            <input type="text" name="public_address" value="{{ old('public_address') }}" class="mayhen_pc_input">
        </div>
        <div class="mayhen_pc_actions" style="padding-top:8px;">
            <button type="submit" class="mayhen_pc_btn mayhen_pc_btn_primary">Khởi tạo Gian hàng Đối tác</button>
            <a href="{{ route('home') }}" class="mayhen_pc_btn">Quay lại</a>
        </div>
    </form>
</div>
@endsection
