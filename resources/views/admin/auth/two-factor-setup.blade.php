@extends('admin.auth.two-factor-layout')

@section('title', 'Thiết lập xác thực 2 lớp')

@section('content')
    <h1>Xác thực 2 lớp</h1>

    @if ($recoveryCodes)
        <div class="alert alert--ok" role="status">Đã bật xác thực 2 lớp.</div>
        <p><strong>Lưu 8 mã khôi phục này ở nơi an toàn.</strong> Chúng chỉ hiện một lần. Mỗi mã dùng được một lần khi bạn mất điện thoại.</p>
        <div class="codes">
            @foreach ($recoveryCodes as $code)
                <code>{{ $code }}</code>
            @endforeach
        </div>
        <p><a href="{{ $homeUrl }}">Tôi đã lưu, vào trang quản trị</a></p>
    @elseif ($enabled)
        <p>Đang bật. Còn {{ $codesLeft }} mã khôi phục chưa dùng. Muốn đổi điện thoại hoặc tạo mã khôi phục mới, hãy tắt rồi bật lại.</p>
        <form method="POST" action="{{ route('two_factor.disable') }}">
            @csrf
            <label for="password">Mật khẩu hiện tại</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            <label for="code">Mã xác thực hoặc mã khôi phục</label>
            <input id="code" name="code" autocomplete="one-time-code" maxlength="20" required>
            <button type="submit" class="danger">Tắt xác thực 2 lớp</button>
        </form>
        <p style="margin-top: 14px;"><a href="{{ $homeUrl }}">Về trang quản trị</a></p>
    @else
        <p>1. Cài Google Authenticator, Authy hoặc ứng dụng tương tự.<br>2. Quét mã QR, hoặc nhập khóa bên dưới.<br>3. Nhập mã 6 số để xác nhận.</p>
        <canvas id="two-factor-qr" data-uri="{{ $uri }}" role="img" aria-label="Mã QR thiết lập xác thực 2 lớp"></canvas>
        <p>Khóa nhập tay: <code>{{ trim(chunk_split($secret, 4, ' ')) }}</code></p>
        <form method="POST" action="{{ route('two_factor.enable') }}">
            @csrf
            <label for="password">Mật khẩu hiện tại</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            <label for="code">Mã 6 số trong ứng dụng</label>
            <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required>
            <button type="submit">Bật xác thực 2 lớp</button>
        </form>
        @push('scripts')
            <script type="module">
                import { renderQrCode } from '{{ asset_v('assets/client/js/common/qrcode.js') }}';
                const canvas = document.getElementById('two-factor-qr');
                renderQrCode(canvas, canvas.dataset.uri, { size: 220 });
            </script>
        @endpush
    @endif
@endsection
