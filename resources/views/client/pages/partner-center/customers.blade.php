@extends('client.layouts.partner-center')
@section('title', 'Khách hàng — '.$shop->name)
@section('breadcrumb', 'Khách hàng')

@section('content')
<div class="mayhen_pc_head">
    <div>
        <h1 class="mayhen_pc_title">Khách hàng đã giao dịch</h1>
        <p class="mayhen_pc_sub">Chỉ hiển thị khách đã đặt hàng tại gian hàng của bạn và ghi chú chăm sóc riêng.</p>
    </div>
    <form method="GET" action="{{ route('partner_center.customers') }}" class="mayhen_pc_actions">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Tìm tên hoặc SĐT..." class="mayhen_pc_input" style="max-width:210px;">
        <button type="submit" class="mayhen_pc_btn">Tìm</button>
    </form>
</div>

<div class="mayhen_pc_row_list">
    @forelse($customers as $c)
        <div class="mayhen_pc_row_item">
            <div style="flex:1;min-width:210px;">
                <strong>{{ $c->buyer_name }}</strong> · {{ $c->buyer_phone }}
                <div style="font-size:12.5px;color:var(--pc-muted);">
                    {{ $c->order_count }} đơn · Tổng chi tiêu: <strong>{{ number_format((int)$c->total_spent_vnd, 0, ',', '.') }}đ</strong> · Đơn gần nhất: {{ $c->last_order_at }}
                </div>
            </div>
            <form action="{{ route('partner_center.customers.note') }}" method="POST" class="mayhen_pc_actions">
                @csrf
                <input type="hidden" name="customer_phone" value="{{ $c->buyer_phone }}">
                <input type="hidden" name="customer_name" value="{{ $c->buyer_name }}">
                <input type="text" name="note" value="{{ $notes[$c->buyer_phone] ?? '' }}" placeholder="Ghi chú CSKH..." class="mayhen_pc_input" style="width:220px;min-height:32px;">
                <button type="submit" class="mayhen_pc_btn mayhen_pc_btn_sm">Lưu</button>
            </form>
        </div>
    @empty
        <p class="mayhen_pc_sub" style="padding:14px 0;">Chưa có khách hàng nào giao dịch tại gian hàng.</p>
    @endforelse
</div>
<div style="margin-top:12px;">{{ $customers->links() }}</div>
@endsection
