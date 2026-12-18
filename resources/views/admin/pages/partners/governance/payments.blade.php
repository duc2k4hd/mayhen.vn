@extends('admin.layouts.master')
@section('title', 'Thanh toán & Đối soát Đối tác')

@section('content')
<div style="padding:18px 20px;background:#fff;">
    <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:12px;border-bottom:1px solid #e5e7eb;margin-bottom:14px;">
        <h1 style="margin:0;font-size:20px;font-weight:700;">Thanh toán & Đối soát phí gian hàng (299.000đ)</h1>
        <a href="{{ route('admin.partners.index') }}" class="mayhen_admin_btn">← Danh sách đối tác</a>
    </div>
    <div style="display:flex;gap:8px;margin-bottom:12px;flex-wrap:wrap;">
        @foreach(['' => 'Tất cả', 'pending' => 'Chờ đối soát', 'amount_mismatch' => 'Sai số tiền', 'paid' => 'Đã thanh toán'] as $sk => $sl)
            <a href="{{ route('admin.partners.payments', $sk ? ['status' => $sk] : []) }}" class="mayhen_admin_btn {{ request('status', '')===$sk ? 'mayhen_admin_btn_primary' : '' }}">{{ $sl }}</a>
        @endforeach
    </div>
    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;font-size:13px;">
            <thead><tr style="border-bottom:1px solid #e5e7eb;text-align:left;"><th style="padding:8px;">Mã thanh toán</th><th style="padding:8px;">Gian hàng</th><th style="padding:8px;">Số tiền</th><th style="padding:8px;">Trạng thái</th><th style="padding:8px;">Đối soát thủ công</th></tr></thead>
            <tbody>
                @forelse($payments as $p)
                    <tr style="border-bottom:1px solid #f3f4f6;">
                        <td style="padding:8px;"><code>{{ $p->request_code }}</code><div style="font-size:11.5px;color:#6b7280;">{{ $p->created_at?->format('d/m/Y H:i') }}</div></td>
                        <td style="padding:8px;">{{ $p->shop?->name ?? '#'.$p->partner_shop_id }}</td>
                        <td style="padding:8px;">{{ number_format($p->amount_vnd,0,',','.') }}đ</td>
                        <td style="padding:8px;"><strong>{{ $p->status }}</strong></td>
                        <td style="padding:8px;">
                            @if(in_array($p->status, ['pending', 'amount_mismatch'], true))
                                <form action="{{ route('admin.partners.payments.confirm', $p->id) }}" method="POST" style="display:flex;gap:6px;flex-wrap:wrap;">
                                    @csrf
                                    <input type="text" name="provider_transaction_id" placeholder="Mã GD NH..." style="padding:5px 8px;border:1px solid #d1d5db;border-radius:4px;width:130px;">
                                    <input type="text" name="admin_note" required placeholder="Ghi chú đối soát..." style="padding:5px 8px;border:1px solid #d1d5db;border-radius:4px;width:170px;">
                                    <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_primary">Xác nhận đã thu</button>
                                </form>
                            @else
                                {{ $p->provider_transaction_id ?: '—' }}
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="padding:12px;color:#6b7280;">Chưa có giao dịch nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:12px;">{{ $payments->links() }}</div>
</div>
@endsection
