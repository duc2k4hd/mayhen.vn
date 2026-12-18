@extends('admin.layouts.master')
@section('title', 'Báo cáo vi phạm & Hỗ trợ Đối tác')

@section('content')
<div style="padding:18px 20px;background:#fff;">
    <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:12px;border-bottom:1px solid #e5e7eb;margin-bottom:14px;">
        <h1 style="margin:0;font-size:20px;font-weight:700;">Báo cáo vi phạm & Hỗ trợ Đối tác</h1>
        <a href="{{ route('admin.partners.index') }}" class="mayhen_admin_btn">← Danh sách đối tác</a>
    </div>
    @forelse($tickets as $t)
        <div style="padding:12px 0;border-bottom:1px solid #e5e7eb;">
            <div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;">
                <strong>#{{ $t->id }} [{{ $t->type }}] — {{ $t->subject }}</strong>
                <span>Gian hàng: {{ $t->shop?->name }} · Trạng thái: <strong>{{ $t->status }}</strong></span>
            </div>
            <p style="margin:6px 0;font-size:13.5px;">{{ $t->message }}</p>
            <form action="{{ route('admin.partners.reports.resolve', $t->id) }}" method="POST" style="display:flex;gap:8px;flex-wrap:wrap;">
                @csrf
                <select name="status" style="padding:6px 8px;border:1px solid #d1d5db;border-radius:6px;">
                    @foreach(['open' => 'Mở', 'in_progress' => 'Đang xử lý', 'resolved' => 'Đã xử lý', 'closed' => 'Đóng'] as $sk => $sl)
                        <option value="{{ $sk }}" @selected($t->status===$sk)>{{ $sl }}</option>
                    @endforeach
                </select>
                <input type="text" name="admin_reply" value="{{ $t->admin_reply }}" required placeholder="Nhập phản hồi gửi đối tác..." style="flex:1;min-width:220px;padding:6px 8px;border:1px solid #d1d5db;border-radius:6px;">
                <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_primary">Phản hồi</button>
            </form>
        </div>
    @empty
        <p style="color:#6b7280;">Chưa có báo cáo vi phạm hoặc yêu cầu hỗ trợ nào.</p>
    @endforelse
    <div style="margin-top:12px;">{{ $tickets->links() }}</div>
</div>
@endsection
