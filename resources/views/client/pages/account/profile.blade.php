@extends('client.pages.account.layout')

@php
    $pageTitle = 'Hồ Sơ & Bảo Mật';
    $profileNameParts = preg_split('/\s+/', trim((string) ($user->name ?? 'T')));
    $profileLastName = end($profileNameParts) ?: ($user->name ?? 'T');
    $profileInitial = mb_strtoupper(mb_substr($profileLastName, 0, 1, 'UTF-8'), 'UTF-8');
    $profileAvatarUrl = $user->avatar_url;
@endphp

@section('account_breadcrumb', 'Hồ Sơ & Bảo Mật')

@section('account_content')
    <div class="mayhen_account_profile_grid">
        <!-- Form Thông Tin Hồ Sơ -->
        <div class="mayhen_account_form_card">
            <h2 class="mayhen_account_form_title">Thông Tin Cá Nhân</h2>

            <form action="{{ route('account.profile.update') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="mayhen_account_avatar_setting_row">
                    <div class="mayhen_account_avatar mayhen_account_avatar--profile" aria-hidden="true">
                        @if($profileAvatarUrl)
                            <img src="{{ $profileAvatarUrl }}" alt="{{ $user->name }}" width="64" height="64" referrerpolicy="no-referrer">
                        @else
                            {{ $profileInitial }}
                        @endif
                    </div>
                    <div class="mayhen_account_avatar_setting_body">
                        <div class="mayhen_account_avatar_setting_head">
                            <label for="avatar" class="mayhen_account_label" style="margin-bottom: 0;">Ảnh đại diện tài khoản</label>
                            @if(!empty($user->google_id))
                                <span class="mayhen_account_google_pill">Đã liên kết Google</span>
                            @endif
                        </div>
                        <input type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp" class="mayhen_account_input mayhen_account_file_input">
                        <span class="mayhen_account_avatar_hint">
                            {{ $profileAvatarUrl ? 'Đang dùng ảnh đại diện của bạn (tự động đồng bộ từ Google hoặc ảnh tải lên). Chọn ảnh mới JPG/PNG/WebP tối đa 3MB để thay đổi.' : 'Hỗ trợ JPG, PNG, WebP tối đa 3MB. Nếu đăng nhập bằng Google, ảnh sẽ được đồng bộ tự động.' }}
                        </span>
                        @error('avatar')
                            <span class="mayhen_account_field_error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="mayhen_account_field">
                    <label for="name" class="mayhen_account_label">Họ và tên của bạn</label>
                    <input type="text" id="name" name="name" class="mayhen_account_input" value="{{ old('name', $user->name) }}" required>
                    @error('name')
                        <span class="mayhen_account_field_error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="mayhen_account_field">
                    <label for="email" class="mayhen_account_label">Địa chỉ Email</label>
                    <input type="email" id="email" name="email" class="mayhen_account_input" value="{{ old('email', $user->email) }}" required>
                    @error('email')
                        <span class="mayhen_account_field_error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="mayhen_account_field">
                    <label for="phone" class="mayhen_account_label">Số điện thoại liên hệ</label>
                    <input type="tel" id="phone" name="phone" class="mayhen_account_input" value="{{ old('phone', $user->phone) }}" placeholder="Ví dụ: 0912345678">
                    @error('phone')
                        <span class="mayhen_account_field_error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="mayhen_account_field">
                    <label class="mayhen_account_label">Vai trò tài khoản (Phân quyền)</label>
                    <input type="text" class="mayhen_account_input" value="{{ $user->role_label }} — Nền tảng {{ \App\Models\PlatformSetting::getBrandName() }}" disabled style="background: #FAF8F5; cursor: not-allowed; color: #7A726A; font-weight: 500;">
                </div>

                <div style="margin-top: 24px;">
                    <button type="submit" class="mayhen_account_btn mayhen_account_btn_primary">
                        <span>Lưu Thay Đổi Hồ Sơ</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Form Đổi Mật Khẩu -->
        <div class="mayhen_account_form_card">
            <h2 class="mayhen_account_form_title">Bảo Mật & Đổi Mật Khẩu</h2>

            <form action="{{ route('account.password.update') }}" method="POST">
                @csrf

                <div class="mayhen_account_field">
                    <label for="current_password" class="mayhen_account_label">Mật khẩu hiện tại</label>
                    <input type="password" id="current_password" name="current_password" class="mayhen_account_input" required autocomplete="current-password">
                    @error('current_password')
                        <span class="mayhen_account_field_error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="mayhen_account_field">
                    <label for="password" class="mayhen_account_label">Mật khẩu mới (Tối thiểu 8 ký tự)</label>
                    <input type="password" id="password" name="password" class="mayhen_account_input" required autocomplete="new-password">
                    @error('password')
                        <span class="mayhen_account_field_error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="mayhen_account_field">
                    <label for="password_confirmation" class="mayhen_account_label">Xác nhận lại mật khẩu mới</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="mayhen_account_input" required autocomplete="new-password">
                </div>

                <div style="margin-top: 24px;">
                    <button type="submit" class="mayhen_account_btn mayhen_account_btn_outline">
                        <span>Cập Nhật Mật Khẩu</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

