@extends('client.layouts.partner-center')
@section('title', 'Bảo mật tài khoản — '.$shop->name)
@section('breadcrumb', 'Bảo mật tài khoản')

@section('content')
<div class="mayhen_pc_head">
    <div>
        <h1 class="mayhen_pc_title">Bảo mật tài khoản</h1>
        <p class="mayhen_pc_sub">Đổi mật khẩu định kỳ để bảo vệ gian hàng và dữ liệu đơn hàng.</p>
    </div>
</div>

<form action="{{ route('partner_center.security.password') }}" method="POST" class="mayhen_pc_form_grid" style="max-width:480px;" data-pc-single-submit>
    @csrf
    <div class="mayhen_pc_field"><label class="mayhen_pc_label">Mật khẩu hiện tại *</label><input type="password" name="current_password" required class="mayhen_pc_input"></div>
    <div class="mayhen_pc_field"><label class="mayhen_pc_label">Mật khẩu mới (tối thiểu 8 ký tự) *</label><input type="password" name="password" required minlength="8" class="mayhen_pc_input"></div>
    <div class="mayhen_pc_field"><label class="mayhen_pc_label">Nhập lại mật khẩu mới *</label><input type="password" name="password_confirmation" required minlength="8" class="mayhen_pc_input"></div>
    <div class="mayhen_pc_actions"><button type="submit" class="mayhen_pc_btn mayhen_pc_btn_primary">Đổi mật khẩu</button></div>
</form>
@endsection
