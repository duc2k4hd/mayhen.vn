@extends('admin.layouts.master')

@section('title', 'Chi tiết gian hàng: '.$shop->name)

@section('content')
<div class="mayhen_admin_page_header">
    <div class="mayhen_admin_page_header_left">
        <h1 class="mayhen_admin_page_title">{{ $shop->name }} (/shops/{{ $shop->slug }})</h1>
        <p class="mayhen_admin_page_desc">Chủ sở hữu: {{ $shop->owner?->name }} ({{ $shop->owner?->email }}) · Trạng thái: <strong>{{ $status['label'] }}</strong> · Hạn: <strong>{{ $status['expires_at_vn'] }}</strong></p>
    </div>
    <a href="{{ route('admin.partner_shops.index') }}" class="mayhen_admin_btn mayhen_admin_btn_outline">← Danh sách gian hàng</a>
</div>

<div style="background: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 6px; padding: 16px; margin-bottom: 18px;">
    <h2 style="margin: 0 0 10px; font-size: 15px;">Khóa / Mở khóa gian hàng</h2>
    @if(!$shop->is_locked)
        <form action="{{ route('admin.partner_shops.lock', $shop->id) }}" method="POST" style="display: flex; gap: 8px; flex-wrap: wrap;" onsubmit="return confirm('Xác nhận khóa gian hàng {{ $shop->name }}? Mọi URL công khai sẽ trả HTTP 404 ngay lập tức.');">
            @csrf
            <input type="text" name="reason" required placeholder="Nhập lý do khóa gian hàng..." class="mayhen_admin_form_input" style="flex: 1; min-width: 240px;">
            <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_outline" style="color: #DC2626; border-color: #FECACA;">Khóa gian hàng</button>
        </form>
    @else
        <div style="font-size: 13px; color: #B91C1C; margin-bottom: 10px;">Đang bị khóa với lý do: <strong>{{ $shop->locked_reason }}</strong></div>
        <form action="{{ route('admin.partner_shops.unlock', $shop->id) }}" method="POST" style="display: flex; gap: 8px; flex-wrap: wrap;" onsubmit="return confirm('Xác nhận mở khóa gian hàng? Hệ thống sẽ kiểm tra lại thời hạn thực tế sau khi mở khóa.');">
            @csrf
            <input type="text" name="reason" required placeholder="Nhập lý do mở khóa..." class="mayhen_admin_form_input" style="flex: 1; min-width: 240px;">
            <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_primary">Mở khóa gian hàng</button>
        </form>
    @endif
</div>

<div style="background: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 6px; padding: 16px; margin-bottom: 18px;">
    <h2 style="margin: 0 0 10px; font-size: 15px;">Lịch sử thanh toán & Đối soát</h2>
    <table class="mayhen_admin_table" style="width: 100%; border-collapse: collapse;">
        <thead>
            <tr>
                <th>Mã</th>
                <th>Số tiền</th>
                <th>Trạng thái</th>
                <th>Thời điểm thanh toán</th>
                <th>Xác nhận</th>
            </tr>
        </thead>
        <tbody>
            @forelse($shop->payments as $pay)
                <tr>
                    <td style="font-family: monospace;">{{ $pay->request_code }}</td>
                    <td>{{ number_format($pay->amount_vnd, 0, ',', '.') }} đ</td>
                    <td>{{ $pay->statusLabel() }}</td>
                    <td>{{ $entitlement->formatVnDateTime($pay->paid_at) }}</td>
                    <td>
                        @if(in_array($pay->status, ['pending', 'amount_mismatch'], true))
                            <form action="{{ route('admin.partner_shops.payments.confirm', $pay->id) }}" method="POST" style="display: flex; gap: 6px; flex-wrap: wrap;" onsubmit="return confirm('Xác nhận nhận tiền thủ công cho {{ $pay->request_code }}?');">
                                @csrf
                                <input type="number" name="received_amount_vnd" value="{{ $pay->amount_vnd }}" required class="mayhen_admin_form_input" style="width: 105px; padding: 4px 6px; font-size: 12px;">
                                <input type="text" name="admin_note" required placeholder="Lý do xác nhận..." class="mayhen_admin_form_input" style="width: 160px; padding: 4px 6px; font-size: 12px;">
                                <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_primary" style="padding: 4px 8px; font-size: 12px;">Xác nhận</button>
                            </form>
                        @else
                            {{ $pay->confirmedBy?->name ?? 'Tự động (Webhook)' }}
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align: center; padding: 20px; color: #6B7280;">Chưa có giao dịch.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div style="background: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 6px; padding: 16px;">
    <h2 style="margin: 0 0 10px; font-size: 15px;">Lịch sử kiểm toán thay đổi quyền bán</h2>
    <table class="mayhen_admin_table" style="width: 100%; border-collapse: collapse;">
        <thead>
            <tr>
                <th>Thời gian</th>
                <th>Người thao tác</th>
                <th>Hành động</th>
                <th>Lý do</th>
            </tr>
        </thead>
        <tbody>
            @forelse($shop->auditLogs as $log)
                <tr>
                    <td>{{ $entitlement->formatVnDateTime($log->created_at) }}</td>
                    <td>{{ $log->actor?->name ?? 'Hệ thống' }}</td>
                    <td><code>{{ $log->action }}</code></td>
                    <td>{{ $log->reason }}</td>
                </tr>
            @empty
                <tr><td colspan="4" style="text-align: center; padding: 20px; color: #6B7280;">Chưa có lịch sử.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
