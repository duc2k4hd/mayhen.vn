@extends('client.layouts.partner-center')
@section('title', 'Quản lý tồn kho — '.$shop->name)
@section('breadcrumb', 'Tồn kho')

@section('content')
<div class="mayhen_pc_head">
    <div>
        <h1 class="mayhen_pc_title">Quản lý tồn kho</h1>
        <p class="mayhen_pc_sub">Theo dõi hàng tồn, cảnh báo sắp hết hàng và ghi nhận lịch sử nhập / xuất / kiểm kê.</p>
    </div>
    <div class="mayhen_pc_actions">
        @foreach(['all' => 'Tất cả', 'in' => 'Còn hàng', 'low' => 'Sắp hết', 'out' => 'Hết hàng'] as $fk => $fl)
            <a href="{{ route('partner_center.inventory', ['filter' => $fk]) }}" class="mayhen_pc_btn mayhen_pc_btn_sm {{ $filter === $fk ? 'mayhen_pc_btn_primary' : '' }}">{{ $fl }}</a>
        @endforeach
    </div>
</div>

<div class="mayhen_pc_row_list">
    @forelse($products as $p)
        <div class="mayhen_pc_row_item">
            <div style="flex:1;min-width:200px;">
                <strong>{{ $p->name }}</strong>
                <div style="font-size:12.5px;color:var(--pc-muted);">
                    SKU: {{ $p->sku ?: '—' }} · Tồn hiện tại: <strong>{{ $p->stock_quantity }}</strong> (Ngưỡng cảnh báo: {{ $p->low_stock_threshold }})
                </div>
            </div>
            <form action="{{ route('partner_center.inventory.adjust') }}" method="POST" class="mayhen_pc_actions">
                @csrf
                <input type="hidden" name="product_id" value="{{ $p->id }}">
                <select name="change_type" class="mayhen_pc_select" style="width:110px;min-height:32px;">
                    <option value="import">Nhập thêm</option>
                    <option value="export">Xuất kho</option>
                    <option value="adjustment">Đặt lại tồn</option>
                </select>
                <input type="number" name="quantity" value="1" min="0" required class="mayhen_pc_input" style="width:76px;min-height:32px;">
                <input type="text" name="reason" required placeholder="Lý do điều chỉnh..." class="mayhen_pc_input" style="width:170px;min-height:32px;">
                <button type="submit" class="mayhen_pc_btn mayhen_pc_btn_sm mayhen_pc_btn_primary">Cập nhật</button>
            </form>
        </div>
    @empty
        <p class="mayhen_pc_sub" style="padding:12px 0;">Không có sản phẩm nào phù hợp bộ lọc tồn kho.</p>
    @endforelse
</div>
<div style="margin-top:12px;">{{ $products->links() }}</div>

<section class="mayhen_pc_section" style="margin-top:16px;">
    <h2 class="mayhen_pc_section_title">Lịch sử nhập / xuất / điều chỉnh kho gần đây</h2>
    <div class="mayhen_pc_table_wrap">
        <table class="mayhen_pc_table">
            <thead><tr><th>Thời gian</th><th>Sản phẩm</th><th>Loại</th><th>Trước → Sau</th><th>Người thực hiện</th><th>Lý do</th></tr></thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td>{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                        <td>{{ $log->product?->name ?? '#'.$log->product_id }}</td>
                        <td>{{ $log->change_type }}</td>
                        <td>{{ $log->quantity_before }} → <strong>{{ $log->quantity_after }}</strong> ({{ $log->quantity_delta >= 0 ? '+'.$log->quantity_delta : $log->quantity_delta }})</td>
                        <td>{{ $log->actor?->name ?? 'Hệ thống' }}</td>
                        <td>{{ $log->reason }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="color:var(--pc-muted);">Chưa có lịch sử tồn kho.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
