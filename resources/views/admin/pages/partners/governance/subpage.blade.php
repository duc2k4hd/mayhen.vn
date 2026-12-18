@extends('admin.layouts.master')
@section('title', ucfirst($tab).' — '.$shop->name)

@section('content')
<div style="padding:18px 20px;background:#fff;">
    <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:12px;border-bottom:1px solid #e5e7eb;margin-bottom:14px;">
        <h1 style="margin:0;font-size:19px;font-weight:700;">#{{ $shop->id }} · {{ $shop->name }} — {{ strtoupper($tab) }}</h1>
        <a href="{{ route('admin.partners.show', $shop->id) }}" class="mayhen_admin_btn">← Hồ sơ đối tác</a>
    </div>

    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;">
        @foreach(['products' => 'Sản phẩm', 'categories' => 'Danh mục', 'orders' => 'Đơn hàng', 'staff' => 'Nhân viên', 'billing' => 'Thanh toán', 'activity' => 'Hoạt động'] as $tk => $tl)
            <a href="{{ route('admin.partners.'.$tk, $shop->id) }}" class="mayhen_admin_btn {{ $tab === $tk ? 'mayhen_admin_btn_primary' : '' }}">{{ $tl }}</a>
        @endforeach
    </div>

    <div style="overflow-x:auto;">
        @if($tab === 'products')
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <thead><tr style="border-bottom:1px solid #e5e7eb;text-align:left;"><th style="padding:8px;">Tên SP</th><th style="padding:8px;">SKU</th><th style="padding:8px;">Giá</th><th style="padding:8px;">Tồn</th><th style="padding:8px;">Trạng thái</th></tr></thead>
                <tbody>
                    @forelse($items as $p)
                        <tr style="border-bottom:1px solid #f3f4f6;"><td style="padding:8px;">{{ $p->name }}</td><td style="padding:8px;">{{ $p->sku ?: '—' }}</td><td style="padding:8px;">{{ number_format($p->price_vnd,0,',','.') }}đ</td><td style="padding:8px;">{{ $p->stock_quantity }}</td><td style="padding:8px;">{{ $p->status }}</td></tr>
                    @empty
                        <tr><td colspan="5" style="padding:12px;color:#6b7280;">Chưa có sản phẩm.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @elseif($tab === 'categories')
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <thead><tr style="border-bottom:1px solid #e5e7eb;text-align:left;"><th style="padding:8px;">Danh mục</th><th style="padding:8px;">Cha</th><th style="padding:8px;">Số SP</th><th style="padding:8px;">Hiển thị</th></tr></thead>
                <tbody>
                    @forelse($items as $c)
                        <tr style="border-bottom:1px solid #f3f4f6;"><td style="padding:8px;">{{ $c->name }}</td><td style="padding:8px;">{{ $c->parent?->name ?? 'Gốc' }}</td><td style="padding:8px;">{{ $c->products_count }}</td><td style="padding:8px;">{{ $c->is_active ? 'Có' : 'Ẩn' }}</td></tr>
                    @empty
                        <tr><td colspan="4" style="padding:12px;color:#6b7280;">Chưa có danh mục.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @elseif($tab === 'orders')
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <thead><tr style="border-bottom:1px solid #e5e7eb;text-align:left;"><th style="padding:8px;">Mã đơn</th><th style="padding:8px;">Khách</th><th style="padding:8px;">Tổng tiền</th><th style="padding:8px;">Trạng thái</th><th style="padding:8px;">Ngày đặt</th></tr></thead>
                <tbody>
                    @forelse($items as $o)
                        <tr style="border-bottom:1px solid #f3f4f6;"><td style="padding:8px;">{{ $o->order_code }}</td><td style="padding:8px;">{{ $o->buyer_name }} ({{ $o->buyer_phone }})</td><td style="padding:8px;">{{ number_format($o->total_vnd,0,',','.') }}đ</td><td style="padding:8px;">{{ $o->statusLabel() }}</td><td style="padding:8px;">{{ $o->created_at?->format('d/m/Y H:i') }}</td></tr>
                    @empty
                        <tr><td colspan="5" style="padding:12px;color:#6b7280;">Chưa có đơn hàng.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @elseif($tab === 'staff')
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <thead><tr style="border-bottom:1px solid #e5e7eb;text-align:left;"><th style="padding:8px;">Nhân viên</th><th style="padding:8px;">Vai trò</th><th style="padding:8px;">Trạng thái</th></tr></thead>
                <tbody>
                    @forelse($items as $st)
                        <tr style="border-bottom:1px solid #f3f4f6;"><td style="padding:8px;">{{ $st->user?->name }} ({{ $st->user?->email }})</td><td style="padding:8px;">{{ $st->role_key }}</td><td style="padding:8px;">{{ $st->status }}</td></tr>
                    @empty
                        <tr><td colspan="3" style="padding:12px;color:#6b7280;">Chưa có nhân viên.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @elseif($tab === 'billing')
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <thead><tr style="border-bottom:1px solid #e5e7eb;text-align:left;"><th style="padding:8px;">Mã thanh toán</th><th style="padding:8px;">Số tiền</th><th style="padding:8px;">Trạng thái</th><th style="padding:8px;">Ngày tạo</th></tr></thead>
                <tbody>
                    @forelse($items as $pay)
                        <tr style="border-bottom:1px solid #f3f4f6;"><td style="padding:8px;"><code>{{ $pay->request_code }}</code></td><td style="padding:8px;">{{ number_format($pay->amount_vnd,0,',','.') }}đ</td><td style="padding:8px;">{{ $pay->status }}</td><td style="padding:8px;">{{ $pay->created_at?->format('d/m/Y H:i') }}</td></tr>
                    @empty
                        <tr><td colspan="4" style="padding:12px;color:#6b7280;">Chưa có giao dịch thanh toán.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @else
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <thead><tr style="border-bottom:1px solid #e5e7eb;text-align:left;"><th style="padding:8px;">Thời gian</th><th style="padding:8px;">Người thực hiện</th><th style="padding:8px;">Hành động</th><th style="padding:8px;">Lý do</th><th style="padding:8px;">IP</th></tr></thead>
                <tbody>
                    @forelse($items as $log)
                        <tr style="border-bottom:1px solid #f3f4f6;"><td style="padding:8px;">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td><td style="padding:8px;">{{ $log->actor?->name ?? 'Hệ thống' }}</td><td style="padding:8px;"><code>{{ $log->action }}</code></td><td style="padding:8px;">{{ $log->reason ?: '—' }}</td><td style="padding:8px;">{{ $log->ip_address ?: '—' }}</td></tr>
                    @empty
                        <tr><td colspan="5" style="padding:12px;color:#6b7280;">Chưa có nhật ký hoạt động.</td></tr>
                    @endforelse
                </tbody>
            </table>
        @endif
    </div>
    @if(method_exists($items, 'links'))<div style="margin-top:12px;">{{ $items->links() }}</div>@endif
</div>
@endsection
