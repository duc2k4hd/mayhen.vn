@extends('client.layouts.partner-center')
@section('title', 'Quản lý đơn hàng — '.$shop->name)
@section('breadcrumb', 'Đơn hàng')

@section('content')
<div class="mayhen_pc_head">
    <div>
        <h1 class="mayhen_pc_title">Quản lý đơn hàng</h1>
        <p class="mayhen_pc_sub">Chỉ hiển thị đơn hàng thuộc gian hàng của bạn. Đơn cũ vẫn xử lý bình thường kể cả khi gian hàng hết hạn.</p>
    </div>
    <a href="{{ route('partner_center.orders.export') }}" class="mayhen_pc_btn">Xuất Excel/CSV</a>
</div>

<form method="GET" action="{{ route('partner_center.orders') }}" class="mayhen_pc_actions" style="padding-bottom:12px;border-bottom:1px solid var(--pc-line);">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Mã đơn, tên hoặc SĐT khách..." class="mayhen_pc_input" style="max-width:220px;">
    <select name="status" class="mayhen_pc_select" style="max-width:160px;">
        <option value="">Tất cả trạng thái</option>
        <option value="pending" @selected(request('status')==='pending')>Chờ xác nhận</option>
        <option value="confirmed" @selected(request('status')==='confirmed')>Đã xác nhận</option>
        <option value="shipping" @selected(request('status')==='shipping')>Đang giao hàng</option>
        <option value="completed" @selected(request('status')==='completed')>Hoàn thành</option>
        <option value="cancelled" @selected(request('status')==='cancelled')>Đã hủy</option>
    </select>
    <input type="date" name="from" value="{{ request('from') }}" class="mayhen_pc_input" style="width:auto;">
    <input type="date" name="to" value="{{ request('to') }}" class="mayhen_pc_input" style="width:auto;">
    <button type="submit" class="mayhen_pc_btn">Lọc</button>
</form>

<div class="mayhen_pc_row_list">
    @forelse($orders as $o)
        <div class="mayhen_pc_row_item">
            <div style="flex:1;min-width:210px;">
                <a href="{{ route('partner_center.orders.show', $o->id) }}" style="font-weight:700;color:var(--pc-ink);text-decoration:none;">{{ $o->order_code }}</a>
                <span class="mayhen_pc_badge">{{ $o->statusLabel() }}</span>
                <div style="font-size:12.5px;color:var(--pc-muted);margin-top:3px;">
                    {{ $o->buyer_name }} · {{ $o->buyer_phone }} · {{ $o->created_at?->format('d/m/Y H:i') }}
                </div>
                <div style="font-size:13px;font-weight:700;color:var(--pc-accent);margin-top:2px;">
                    {{ number_format($o->total_vnd, 0, ',', '.') }}đ ({{ $o->items->count() }} món)
                </div>
            </div>
            <div class="mayhen_pc_actions">
                <a href="{{ route('partner_center.orders.show', $o->id) }}" class="mayhen_pc_btn mayhen_pc_btn_sm mayhen_pc_btn_primary">Xử lý</a>
                <a href="{{ route('partner_center.orders.print', $o->id) }}" target="_blank" class="mayhen_pc_btn mayhen_pc_btn_sm">In phiếu</a>
            </div>
        </div>
    @empty
        <p class="mayhen_pc_sub" style="padding:16px 0;">Chưa có đơn hàng nào.</p>
    @endforelse
</div>

<div style="margin-top:14px;">{{ $orders->links() }}</div>
@endsection
