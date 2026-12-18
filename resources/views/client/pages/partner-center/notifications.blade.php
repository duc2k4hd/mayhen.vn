@extends('client.layouts.partner-center')
@section('title', 'Thông báo — '.$shop->name)
@section('breadcrumb', 'Thông báo')

@section('content')
<div class="mayhen_pc_head">
    <div>
        <h1 class="mayhen_pc_title">Thông báo gian hàng</h1>
        <p class="mayhen_pc_sub">Nhắc hạn 7 ngày, 3 ngày, 1 ngày, hết hạn và phản hồi từ quản trị viên.</p>
    </div>
    <form action="{{ route('partner_center.notifications.read_all') }}" method="POST">
        @csrf
        <button type="submit" class="mayhen_pc_btn">Đánh dấu đã đọc tất cả</button>
    </form>
</div>

<div class="mayhen_pc_row_list">
    @forelse($notifications as $n)
        <div class="mayhen_pc_row_item">
            <div style="flex:1;min-width:200px;">
                <div style="font-weight:{{ $n->read_at ? '500' : '700' }};">{{ $n->title }}</div>
                <div style="font-size:13px;color:var(--pc-muted);margin-top:2px;">{{ $n->body }}</div>
                <div style="font-size:11.5px;color:var(--pc-muted);margin-top:4px;">{{ $n->created_at?->format('d/m/Y H:i') }} · {{ $n->type }}</div>
            </div>
            @if($n->action_url)
                <a href="{{ $n->action_url }}" class="mayhen_pc_btn mayhen_pc_btn_sm">Xem</a>
            @endif
        </div>
    @empty
        <p class="mayhen_pc_sub" style="padding:14px 0;">Chưa có thông báo nào.</p>
    @endforelse
</div>
<div style="margin-top:12px;">{{ $notifications->links() }}</div>
@endsection
