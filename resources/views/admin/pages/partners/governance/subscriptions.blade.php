@extends('admin.layouts.master')
@section('title', 'Quản lý Kỳ dịch vụ Đối tác')

@section('content')
<div style="padding:18px 20px;background:#fff;">
    <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:12px;border-bottom:1px solid #e5e7eb;margin-bottom:14px;">
        <h1 style="margin:0;font-size:20px;font-weight:700;">Quản lý Kỳ dịch vụ Đối tác</h1>
        <a href="{{ route('admin.partners.index') }}" class="mayhen_admin_btn">← Danh sách đối tác</a>
    </div>
    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;font-size:13px;">
            <thead><tr style="border-bottom:1px solid #e5e7eb;text-align:left;"><th style="padding:8px;">Gian hàng</th><th style="padding:8px;">Nguồn cấp</th><th style="padding:8px;">Bắt đầu</th><th style="padding:8px;">Kết thúc</th><th style="padding:8px;">Mã thanh toán</th></tr></thead>
            <tbody>
                @forelse($periods as $pr)
                    <tr style="border-bottom:1px solid #f3f4f6;">
                        <td style="padding:8px;"><a href="{{ route('admin.partners.show', $pr->partner_shop_id) }}">{{ $pr->shop?->name ?? '#'.$pr->partner_shop_id }}</a></td>
                        <td style="padding:8px;"><code>{{ $pr->source }}</code></td>
                        <td style="padding:8px;">{{ $entitlement->formatVnDateTime($pr->starts_at) }}</td>
                        <td style="padding:8px;"><strong>{{ $entitlement->formatVnDateTime($pr->ends_at) }}</strong></td>
                        <td style="padding:8px;">{{ $pr->payment?->request_code ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="padding:12px;color:#6b7280;">Chưa có kỳ dịch vụ nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:12px;">{{ $periods->links() }}</div>
</div>
@endsection
