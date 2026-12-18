@extends('client.layouts.partner-center')
@section('title', 'Cài đặt tài khoản — '.$shop->name)
@section('breadcrumb', 'Cài đặt tài khoản')

@section('content')
<div class="mayhen_pc_head">
    <div>
        <h1 class="mayhen_pc_title">Cài đặt tài khoản</h1>
        <p class="mayhen_pc_sub">Tài khoản vừa dùng Partner Center vừa mua hàng khách hàng bình thường trên Mây Hẹn.</p>
    </div>
</div>

<form action="{{ route('partner_center.settings.update') }}" method="POST" class="mayhen_pc_form_grid" style="max-width:560px;" data-pc-single-submit>
    @csrf
    <div class="mayhen_pc_field"><label class="mayhen_pc_label">Họ và tên *</label><input type="text" name="name" value="{{ old('name', $user->name) }}" required class="mayhen_pc_input"></div>
    <div class="mayhen_pc_field"><label class="mayhen_pc_label">Email đăng nhập</label><input type="email" value="{{ $user->email }}" disabled class="mayhen_pc_input"></div>
    <div class="mayhen_pc_field"><label class="mayhen_pc_label">Số điện thoại</label><input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="mayhen_pc_input"></div>
    <div class="mayhen_pc_actions"><button type="submit" class="mayhen_pc_btn mayhen_pc_btn_primary">Lưu thay đổi</button></div>
</form>
@endsection
