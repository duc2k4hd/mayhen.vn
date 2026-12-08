@extends('staff.layouts.master')

@section('title', 'Hồ Sơ & Quyền Của Tôi')
@section('page_title', 'Hồ Sơ Cá Nhân')

@section('content')
    <div class="mayhen_staff_page_head">
        <div>
            <h1 class="mayhen_staff_page_title">Hồ Sơ &amp; Quyền Truy Cập</h1>
            <p class="mayhen_staff_page_sub">Quản lý thông tin tài khoản, đổi mật khẩu định kỳ và kiểm tra phạm vi quyền được cấp.</p>
        </div>
        <div class="mayhen_staff_page_actions">
            <a href="{{ route('staff.sop') }}" class="mayhen_staff_btn">Sổ Tay SOP</a>
            <a href="{{ route('staff.dashboard') }}" class="mayhen_staff_btn mayhen_staff_btn--primary">Về Việc Hôm Nay</a>
        </div>
    </div>

    <div class="mayhen_staff_grid_2">
        <!-- Ảnh đại diện & Thông tin nhân viên -->
        <section class="mayhen_staff_card">
            <div class="mayhen_staff_card_head">
                <h2 class="mayhen_staff_card_title">Thông Tin Tài Khoản</h2>
                <span class="mayhen_staff_role_pill" style="background: {{ $roleMeta['bg_color'] }}; color: {{ $roleMeta['badge_color'] }};">
                    {{ $roleMeta['label'] }}
                </span>
            </div>
            <div class="mayhen_staff_card_body">
                <div class="mayhen_staff_action_row mayhen_staff_mb_sm">
                    <span class="mayhen_staff_user_avatar mayhen_staff_user_avatar--lg">
                        @if ($user->avatar_url)
                            <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" width="48" height="48" referrerpolicy="no-referrer">
                        @else
                            {{ mb_strtoupper(mb_substr($user->name ?? 'N', 0, 1, 'UTF-8'), 'UTF-8') }}
                        @endif
                    </span>
                    <div class="mayhen_staff_action_row_main">
                        <div class="mayhen_staff_action_row_title">{{ $user->name }}</div>
                        <div class="mayhen_staff_action_row_sub">{{ $user->email }}</div>
                    </div>
                </div>

                <form action="{{ route('staff.profile.avatar') }}" method="POST" enctype="multipart/form-data" class="mayhen_staff_form_stack">
                    @csrf
                    <div class="mayhen_staff_field">
                        <label for="staff_avatar_input">Đổi ảnh đại diện (JPG / PNG / WebP, tối đa 3MB)</label>
                        <input type="file" id="staff_avatar_input" name="avatar" accept="image/jpeg,image/png,image/webp" required>
                    </div>
                    <div>
                        <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--primary">Cập Nhật Ảnh Đại Diện</button>
                    </div>
                </form>
            </div>
        </section>

        <!-- Đổi mật khẩu an toàn -->
        <section class="mayhen_staff_card">
            <div class="mayhen_staff_card_head">
                <h2 class="mayhen_staff_card_title">Đổi Mật Khẩu Đăng Nhập</h2>
            </div>
            <div class="mayhen_staff_card_body">
                <form action="{{ route('staff.profile.password') }}" method="POST" class="mayhen_staff_form_stack">
                    @csrf
                    <div class="mayhen_staff_field">
                        <label for="staff_current_password">Mật khẩu hiện tại</label>
                        <input type="password" id="staff_current_password" name="current_password" required autocomplete="current-password">
                    </div>
                    <div class="mayhen_staff_field">
                        <label for="staff_new_password">Mật khẩu mới (tối thiểu 8 ký tự)</label>
                        <input type="password" id="staff_new_password" name="password" minlength="8" required autocomplete="new-password">
                    </div>
                    <div class="mayhen_staff_field">
                        <label for="staff_new_password_confirmation">Xác nhận mật khẩu mới</label>
                        <input type="password" id="staff_new_password_confirmation" name="password_confirmation" minlength="8" required autocomplete="new-password">
                    </div>
                    <div>
                        <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--primary">Lưu Mật Khẩu Mới</button>
                    </div>
                </form>
            </div>
        </section>
    </div>

    <!-- Danh sách quyền đang được cấp -->
    <section class="mayhen_staff_card">
        <div class="mayhen_staff_card_head">
            <h2 class="mayhen_staff_card_title">Quyền Hạn Đang Được Cấp (Chỉ Đọc)</h2>
            <span class="mayhen_staff_badge mayhen_staff_badge--success">{{ count($grantedPermissions) }} quyền</span>
        </div>
        <div class="mayhen_staff_card_body">
            @if (empty($grantedPermissions))
                <div class="mayhen_staff_empty">Tài khoản chưa được gắn quyền nghiệp vụ cụ thể. Liên hệ Quản trị viên để cấp quyền trong /admin/rbac.</div>
            @else
                <div class="mayhen_staff_perm_grid">
                    @foreach ($grantedPermissions as $perm)
                        <div class="mayhen_staff_perm_tag">
                            <span class="mayhen_staff_perm_dot" aria-hidden="true"></span>
                            <span><strong>{{ $perm['label'] }}</strong> &middot; {{ $perm['group'] }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <!-- Nhật ký thao tác cá nhân -->
    <section class="mayhen_staff_card">
        <div class="mayhen_staff_card_head">
            <h2 class="mayhen_staff_card_title">Lịch Sử Thao Tác Cá Nhân (25 bản ghi gần nhất)</h2>
        </div>
        <div class="mayhen_staff_table_wrap">
            @if (empty($recentLogs))
                <div class="mayhen_staff_empty">Chưa có lịch sử thao tác nào được ghi nhận.</div>
            @else
                <table class="mayhen_staff_table">
                    <thead>
                        <tr>
                            <th>Thời gian</th>
                            <th>Mã hành động</th>
                            <th>Mô tả chi tiết</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentLogs as $log)
                            <tr>
                                <td class="mayhen_staff_nowrap">
                                    {{ ! empty($log['timestamp']) ? \Illuminate\Support\Carbon::parse($log['timestamp'])->format('d/m/Y H:i') : '—' }}
                                </td>
                                <td><span class="mayhen_staff_badge mayhen_staff_badge--muted">{{ $log['action'] ?? '—' }}</span></td>
                                <td>{{ $log['description'] ?? '—' }}</td>
                                <td class="mayhen_staff_nowrap mayhen_staff_muted_text">{{ $log['ip'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </section>
@endsection
