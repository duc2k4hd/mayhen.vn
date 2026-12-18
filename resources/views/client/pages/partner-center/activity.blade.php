@extends('client.layouts.partner-center')
@section('title', 'Lịch sử hoạt động — '.$shop->name)
@section('breadcrumb', 'Lịch sử hoạt động')

@section('content')
<div class="mayhen_pc_head">
    <div>
        <h1 class="mayhen_pc_title">Lịch sử hoạt động (Audit Log)</h1>
        <p class="mayhen_pc_sub">Nhật ký chỉ đọc, không thể chỉnh sửa hoặc xóa, phục vụ đối soát và bảo mật.</p>
    </div>
</div>

<div class="mayhen_pc_table_wrap">
    <table class="mayhen_pc_table">
        <thead><tr><th>Thời gian</th><th>Người thực hiện</th><th>Vai trò</th><th>Hành động</th><th>Lý do / Chi tiết</th><th>IP</th></tr></thead>
        <tbody>
            @forelse($logs as $log)
                <tr>
                    <td style="white-space:nowrap;">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                    <td>{{ $log->actor?->name ?? 'Hệ thống' }}</td>
                    <td>{{ $log->actor_role ?: '—' }}</td>
                    <td><code>{{ $log->action }}</code></td>
                    <td>{{ $log->reason ?: '—' }}</td>
                    <td>{{ $log->ip_address ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" style="color:var(--pc-muted);">Chưa có nhật ký hoạt động nào.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div style="margin-top:12px;">{{ $logs->links() }}</div>
@endsection
