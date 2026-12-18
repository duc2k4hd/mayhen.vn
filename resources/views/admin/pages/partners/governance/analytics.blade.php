@extends('admin.layouts.master')
@section('title', 'Thống kê Toàn hệ thống Đối tác')

@section('content')
<div style="padding:18px 20px;background:#fff;">
    <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:12px;border-bottom:1px solid #e5e7eb;margin-bottom:16px;">
        <div>
            <h1 style="margin:0;font-size:20px;font-weight:700;">Dashboard Quản trị Toàn bộ Đối tác</h1>
            <p style="margin:4px 0 0;font-size:13px;color:#6b7280;">Phân tách rõ Doanh thu phí thuê gian hàng (của website) và Doanh thu bán sản phẩm GMV (của đối tác).</p>
        </div>
        <a href="{{ route('admin.partners.index') }}" class="mayhen_admin_btn">← Danh sách đối tác</a>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));border-top:1px solid #e5e7eb;border-bottom:1px solid #e5e7eb;margin-bottom:18px;">
        <div style="padding:12px;border-right:1px solid #e5e7eb;"><div style="font-size:12px;color:#6b7280;">Tổng đối tác</div><strong style="font-size:20px;">{{ $global['counts']['total'] }}</strong></div>
        <div style="padding:12px;border-right:1px solid #e5e7eb;"><div style="font-size:12px;color:#6b7280;">7 ngày đầu / Trả phí</div><strong style="font-size:20px;">{{ $global['counts']['in_trial'] }} / {{ $global['counts']['active_paid'] }}</strong></div>
        <div style="padding:12px;border-right:1px solid #e5e7eb;"><div style="font-size:12px;color:#6b7280;">Sắp hết hạn / Hết hạn / Khóa</div><strong style="font-size:20px;">{{ $global['counts']['expiring_soon'] }} / {{ $global['counts']['expired'] }} / {{ $global['counts']['locked'] }}</strong></div>
        <div style="padding:12px;border-right:1px solid #e5e7eb;"><div style="font-size:12px;color:#6b7280;">Tỷ lệ chuyển đổi / Gia hạn</div><strong style="font-size:20px;">{{ $global['rates']['trial_to_paid_percent'] }}% / {{ $global['rates']['renewal_percent'] }}%</strong></div>
        <div style="padding:12px;border-right:1px solid #e5e7eb;"><div style="font-size:12px;color:#6b7280;">Phí gian hàng (Tháng/Quý/Năm)</div><strong style="font-size:15px;">{{ number_format($global['platform_fee_revenue']['month_vnd'],0,',','.') }}đ / {{ number_format($global['platform_fee_revenue']['quarter_vnd'],0,',','.') }}đ / {{ number_format($global['platform_fee_revenue']['year_vnd'],0,',','.') }}đ</strong></div>
        <div style="padding:12px;"><div style="font-size:12px;color:#6b7280;">Tổng GMV bán hàng đối tác</div><strong style="font-size:18px;">{{ number_format($global['partner_gmv_vnd'],0,',','.') }}đ</strong></div>
    </div>

    <h2 style="font-size:15px;margin:16px 0 8px;">Xu hướng 6 tháng gần nhất</h2>
    <table style="width:100%;border-collapse:collapse;font-size:13px;margin-bottom:20px;">
        <thead><tr style="border-bottom:1px solid #e5e7eb;text-align:left;"><th style="padding:8px;">Tháng</th><th style="padding:8px;">Đối tác đăng ký mới</th><th style="padding:8px;">Doanh thu phí gian hàng</th></tr></thead>
        <tbody>
            @foreach($global['monthly_trend'] as $m)
                <tr style="border-bottom:1px solid #f3f4f6;"><td style="padding:8px;">{{ $m['month'] }}</td><td style="padding:8px;">{{ $m['new_shops'] }}</td><td style="padding:8px;"><strong>{{ number_format($m['fee_vnd'],0,',','.') }}đ</strong></td></tr>
            @endforeach
        </tbody>
    </table>

    <h2 style="font-size:15px;margin:16px 0 8px;">Top gian hàng hoạt động hiệu quả</h2>
    <table style="width:100%;border-collapse:collapse;font-size:13px;">
        <thead><tr style="border-bottom:1px solid #e5e7eb;text-align:left;"><th style="padding:8px;">Gian hàng</th><th style="padding:8px;">Sản phẩm</th><th style="padding:8px;">Đơn hàng</th><th style="padding:8px;">Doanh thu bán hàng (GMV)</th><th style="padding:8px;">Phí dịch vụ đã đóng</th></tr></thead>
        <tbody>
            @forelse($global['top_shops'] as $ts)
                <tr style="border-bottom:1px solid #f3f4f6;">
                    <td style="padding:8px;"><a href="{{ route('admin.partners.show', $ts->id) }}"><strong>{{ $ts->name }}</strong></a></td>
                    <td style="padding:8px;">{{ $ts->products_count }}</td>
                    <td style="padding:8px;">{{ $ts->orders_count }}</td>
                    <td style="padding:8px;">{{ number_format((int)($ts->gmv_vnd ?? 0),0,',','.') }}đ</td>
                    <td style="padding:8px;"><strong>{{ number_format((int)($ts->fee_paid_vnd ?? 0),0,',','.') }}đ</strong></td>
                </tr>
            @empty
                <tr><td colspan="5" style="padding:12px;color:#6b7280;">Chưa có dữ liệu.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
