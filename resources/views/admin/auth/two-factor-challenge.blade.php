@extends('admin.auth.two-factor-layout')

@section('title', 'Xác thực 2 lớp')

@section('content')
    <h1>Nhập mã xác thực</h1>
    <p>Mở ứng dụng xác thực trên điện thoại và nhập mã 6 số. Nếu mất điện thoại, hãy nhập một mã khôi phục.</p>
    <form method="POST" action="{{ route('two_factor.verify') }}">
        @csrf
        <label for="code">Mã xác thực</label>
        <input id="code" name="code" autocomplete="one-time-code" maxlength="20" required autofocus>
        <button type="submit">Xác nhận</button>
    </form>
    <form method="POST" action="{{ route('admin.logout') }}">
        @csrf
        <button type="submit" class="link">Đăng xuất</button>
    </form>
@endsection
