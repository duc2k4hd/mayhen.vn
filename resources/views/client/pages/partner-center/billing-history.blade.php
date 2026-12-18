@extends('client.layouts.partner-center')
@section('title', 'Lịch sử thanh toán — '.$shop->name)
@section('breadcrumb', 'Lịch sử thanh toán')

@section('content')
<div class="mayhen_pc_head">
    <div>
        <h1 class="mayhen_pc_title">Lịch sử thanh toán & Kỳ dịch vụ</h1>
        <p class="mayhen_pc_sub">Toàn bộ giao dịch và các kỳ hoạt động của gian hàng.</p>
    </div>
    <a href="{{ route('partner_center.billing') }}" class="mayhen_pc_btn mayhen_pc_btn_primary">← Trang gia hạn</a>
</div>

<section class="mayhen_pc_section" style="padding-top:0;">
    <h2 class="mayhen_pc_section_title">Giao dịch thanh toán</h2>
    <div class="mayhen_pc_table_wrap">
        <table class="mayhen_pc_table">
            <thead><tr><th>Mã yêu cầu</th><th>Số tiền</th><th>Trạng thái</th><th>Mã giao dịch</th><th>Thời gian</th></tr></thead>
            <tbody>
                @forelse($payments as $p)
                    <tr>
                        <td><code>{{ $p->request_code }}</code></td>
                        <td>{{ number_format($p->amount_vnd, 0, ',', '.') }}đ</td>
                        <td><span class="mayhen_pc_badge {{ $p->status === 'paid' ? 'is-ok' : ($p->status === 'amount_mismatch' ? 'is-err' : '') }}">{{ $p->status }}</span></td>
                        <td>{{ $p->provider_transaction_id ?: '—' }}</td>
                        <td>{{ $p->created_at?->format('d/m/Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="color:var(--pc-muted);">Chưa có giao dịch thanh toán nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:10px;">{{ $payments->links() }}</div>
</section>

<section class="mayhen_pc_section">
    <h2 class="mayhen_pc_section_title">Các kỳ hiệu lực</h2>
    <div class="mayhen_pc_table_wrap">
        <table class="mayhen_pc_table">
            <thead><tr><th>Nguồn cấp</th><th>Bắt đầu</th><th>Kết thúc</th></tr></thead>
            <tbody>
                @forelse($periods as $pr)
                    <tr>
                        <td>{{ $pr->source }}</td>
                        <td>{{ $pr->starts_at?->setTimezone(\App\Models\PartnerShop::TIMEZONE)->format('d/m/Y H:i') }}</td>
                        <td>{{ $pr->ends_at?->setTimezone(\App\Models\PartnerShop::TIMEZONE)->format('d/m/Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" style="color:var(--pc-muted);">Chưa có kỳ dịch vụ nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
