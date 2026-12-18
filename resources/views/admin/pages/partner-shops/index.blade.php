@extends('admin.layouts.master')

@section('title', 'Quản Trị Gian Hàng Đối Tác (299.000đ/tháng)')

@section('content')
<div class="mayhen_admin_page_header">
    <div class="mayhen_admin_page_header_left">
        <h1 class="mayhen_admin_page_title">Quản Trị Gian Hàng Đối Tác (299.000đ/tháng)</h1>
        <p class="mayhen_admin_page_desc">Giám sát trạng thái hoạt động, thời hạn quyền bán, khóa/mở khóa và đối soát thanh toán thủ công có lưu vết kiểm toán.</p>
    </div>
</div>

@if(!$bankConfig['configured'])
    <div class="mayhen_admin_card" style="padding: 14px 18px; margin-bottom: 16px; border: 1px solid #F59E0B; background: #FFFBEB; color: #92400E; font-size: 13px;">
        ⚠️ <strong>Chưa đủ cấu hình tài khoản nhận tiền:</strong> Thiếu {{ implode(', ', $bankConfig['missing_fields']) }}. Vui lòng cấu hình tại <a href="{{ route('admin.settings.banking') }}" style="color: #B45309; font-weight: 700;">Ngân Hàng & VietQR</a>.
    </div>
@endif

<div style="background: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 6px; padding: 16px; margin-bottom: 20px;">
    <form action="{{ route('admin.partner_shops.index') }}" method="GET" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-bottom: 14px;">
        <input type="text" name="q" value="{{ $search }}" placeholder="Tìm theo tên gian hàng, chủ sở hữu hoặc mã giao dịch PS..." class="mayhen_admin_form_input" style="flex: 1; min-width: 240px;">
        <select name="filter" class="mayhen_admin_form_select" style="width: 210px;">
            <option value="all" {{ $filter === 'all' ? 'selected' : '' }}>Tất cả gian hàng</option>
            <option value="active" {{ $filter === 'active' ? 'selected' : '' }}>Đang hoạt động</option>
            <option value="expiring_soon" {{ $filter === 'expiring_soon' ? 'selected' : '' }}>Sắp hết hạn (≤ 3 ngày)</option>
            <option value="expired" {{ $filter === 'expired' ? 'selected' : '' }}>Đã hết hạn</option>
            <option value="locked" {{ $filter === 'locked' ? 'selected' : '' }}>Bị khóa</option>
            <option value="pending_reconcile" {{ $filter === 'pending_reconcile' ? 'selected' : '' }}>Chờ đối soát thanh toán</option>
        </select>
        <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_primary">Tìm & Lọc</button>
    </form>

    <table class="mayhen_admin_table" style="width: 100%; border-collapse: collapse;">
        <thead>
            <tr>
                <th>Gian Hàng</th>
                <th>Chủ Sở Hữu</th>
                <th>Trạng Thái & Hạn Quyền Bán</th>
                <th>SP / Đơn</th>
                <th style="text-align: right;">Thao Tác</th>
            </tr>
        </thead>
        <tbody>
            @forelse($shops as $shop)
                @php $st = $entitlement->describeStatus($shop); @endphp
                <tr>
                    <td>
                        <div style="font-weight: 600;">{{ $shop->name }}</div>
                        <div style="font-size: 12px; color: #6B7280;">/shops/{{ $shop->slug }}</div>
                    </td>
                    <td>
                        <div>{{ $shop->owner?->name ?? 'N/A' }}</div>
                        <div style="font-size: 12px; color: #6B7280;">{{ $shop->owner?->email }}</div>
                    </td>
                    <td>
                        <div style="font-weight: 600; color: {{ $st['is_public'] ? '#15803D' : '#B91C1C' }};">{{ $st['label'] }}</div>
                        <div style="font-size: 12px; color: #6B7280;">Hạn: {{ $st['expires_at_vn'] }}</div>
                    </td>
                    <td>{{ $shop->products_count }} SP · {{ $shop->orders_count }} đơn</td>
                    <td style="text-align: right;">
                        <a href="{{ route('admin.partner_shops.show', $shop->id) }}" class="mayhen_admin_btn mayhen_admin_btn_outline" style="padding: 4px 10px; font-size: 12px;">Chi tiết & Đối soát</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align: center; padding: 32px; color: #6B7280;">Chưa có gian hàng đối tác nào.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if($shops->hasPages())
        <div style="margin-top: 12px;">{{ $shops->links() }}</div>
    @endif
</div>

@if($pendingPayments->isNotEmpty())
<div style="background: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 6px; padding: 16px;">
    <h2 style="margin: 0 0 12px; font-size: 15px;">Yêu cầu thanh toán chờ đối soát / sai số tiền ({{ $pendingPayments->count() }})</h2>
    <table class="mayhen_admin_table" style="width: 100%; border-collapse: collapse;">
        <thead>
            <tr>
                <th>Mã Yêu Cầu</th>
                <th>Gian Hàng</th>
                <th>Số Tiền</th>
                <th>Trạng Thái</th>
                <th>Xác Nhận Thủ Công</th>
            </tr>
        </thead>
        <tbody>
            @foreach($pendingPayments as $pay)
                <tr>
                    <td style="font-family: monospace; font-weight: 700;">{{ $pay->request_code }}</td>
                    <td>{{ $pay->shop?->name }}</td>
                    <td>{{ number_format($pay->amount_vnd, 0, ',', '.') }} đ</td>
                    <td>{{ $pay->statusLabel() }}</td>
                    <td>
                        <form action="{{ route('admin.partner_shops.payments.confirm', $pay->id) }}" method="POST" style="display: flex; gap: 6px; flex-wrap: wrap;" onsubmit="return confirm('Xác nhận đã nhận đủ tiền cho mã {{ $pay->request_code }}?');">
                            @csrf
                            <input type="number" name="received_amount_vnd" value="{{ $pay->amount_vnd }}" required class="mayhen_admin_form_input" style="width: 110px; padding: 4px 8px; font-size: 12px;">
                            <input type="text" name="provider_transaction_id" placeholder="Mã GD NH" class="mayhen_admin_form_input" style="width: 120px; padding: 4px 8px; font-size: 12px;">
                            <input type="text" name="admin_note" required placeholder="Lý do / Sao kê..." class="mayhen_admin_form_input" style="width: 160px; padding: 4px 8px; font-size: 12px;">
                            <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_primary" style="padding: 4px 10px; font-size: 12px;">Xác nhận tiền</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif
@endsection
