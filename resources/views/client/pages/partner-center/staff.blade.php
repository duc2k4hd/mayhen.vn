@extends('client.layouts.partner-center')
@section('title', 'Quản lý nhân viên — '.$shop->name)
@section('breadcrumb', 'Nhân viên')

@section('content')
<div class="mayhen_pc_head">
    <div>
        <h1 class="mayhen_pc_title">Quản lý nhân viên gian hàng</h1>
        <p class="mayhen_pc_sub">Chỉ chủ gian hàng được mời, sửa hoặc thu hồi quyền nhân viên. Khi thu hồi, phiên hiện tại mất quyền ngay lập tức.</p>
    </div>
</div>

<form action="{{ route('partner_center.staff.invite') }}" method="POST" class="mayhen_pc_section mayhen_pc_form_grid" style="padding-top:0;" data-pc-single-submit>
    @csrf
    <h2 class="mayhen_pc_section_title">Mời nhân viên mới</h2>
    <div class="mayhen_pc_form_grid mayhen_pc_form_grid_2">
        <div class="mayhen_pc_field"><label class="mayhen_pc_label">Email tài khoản đã đăng ký *</label><input type="email" name="email" required class="mayhen_pc_input" placeholder="nhanvien@domain.com"></div>
        <div class="mayhen_pc_field">
            <label class="mayhen_pc_label">Nhóm vai trò *</label>
            <select name="role_key" class="mayhen_pc_select">
                @foreach($rolePresets as $rk => $preset)
                    <option value="{{ $rk }}">{{ $preset['label'] }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div>
        <div class="mayhen_pc_label" style="margin-bottom:6px;">Tùy chỉnh quyền chi tiết (để trống để dùng mặc định theo vai trò):</div>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:6px;">
            @foreach($allPermissions as $pk => $pl)
                <label style="display:flex;align-items:center;gap:6px;font-size:12.5px;">
                    <input type="checkbox" name="permissions[]" value="{{ $pk }}"> {{ $pl }}
                </label>
            @endforeach
        </div>
    </div>
    <div class="mayhen_pc_actions"><button type="submit" class="mayhen_pc_btn mayhen_pc_btn_primary">+ Cấp quyền nhân viên</button></div>
</form>

<div class="mayhen_pc_row_list">
    @forelse($staffMembers as $s)
        <div class="mayhen_pc_row_item">
            <div style="flex:1;min-width:210px;">
                <strong>{{ $s->user?->name ?? 'Tài khoản' }}</strong> ({{ $s->user?->email }})
                <span class="mayhen_pc_badge {{ $s->isActive() ? 'is-ok' : 'is-err' }}">{{ $s->status }}</span>
                <div style="font-size:12.5px;color:var(--pc-muted);">
                    Vai trò: {{ $rolePresets[$s->role_key]['label'] ?? $s->role_key }} · Quyền: {{ implode(', ', $s->effectivePermissions()) ?: 'Không có' }}
                </div>
            </div>
            @if($s->isActive())
                <form action="{{ route('partner_center.staff.revoke', $s->id) }}" method="POST" onsubmit="return confirm('Thu hồi quyền nhân viên này ngay lập tức?');">
                    @csrf
                    <button type="submit" class="mayhen_pc_btn mayhen_pc_btn_sm mayhen_pc_btn_danger">Thu hồi quyền</button>
                </form>
            @endif
        </div>
    @empty
        <p class="mayhen_pc_sub" style="padding:14px 0;">Chưa có nhân viên nào được cấp quyền.</p>
    @endforelse
</div>
@endsection
