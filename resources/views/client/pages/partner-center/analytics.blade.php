@extends('client.layouts.partner-center')
@section('title', 'Thống kê hoạt động — '.$shop->name)
@section('breadcrumb', 'Thống kê hoạt động')

@section('content')
<div class="mayhen_pc_head">
    <div>
        <h1 class="mayhen_pc_title">Thống kê hoạt động gian hàng</h1>
        <p class="mayhen_pc_sub">Khoảng dữ liệu: {{ $metrics['from_date'] }} đến {{ $metrics['to_date'] }}</p>
    </div>
    <form method="GET" action="{{ route('partner_center.analytics') }}" class="mayhen_pc_actions">
        @foreach(['today' => 'Ngày', '7d' => 'Tuần', 'month' => 'Tháng', 'year' => 'Năm'] as $k => $lbl)
            <a href="{{ route('partner_center.analytics', ['range' => $k]) }}" class="mayhen_pc_btn mayhen_pc_btn_sm {{ $metrics['range'] === $k ? 'mayhen_pc_btn_primary' : '' }}">{{ $lbl }}</a>
        @endforeach
        <input type="hidden" name="range" value="custom">
        <input type="date" name="from" value="{{ $metrics['from_date'] }}" class="mayhen_pc_input" style="width:auto;min-height:32px;padding:2px 6px;">
        <input type="date" name="to" value="{{ $metrics['to_date'] }}" class="mayhen_pc_input" style="width:auto;min-height:32px;padding:2px 6px;">
        <button type="submit" class="mayhen_pc_btn mayhen_pc_btn_sm">Xem</button>
    </form>
</div>

<div class="mayhen_pc_metrics">
    <div class="mayhen_pc_metric"><div class="mayhen_pc_metric_label">Doanh thu hoàn tất</div><div class="mayhen_pc_metric_val">{{ number_format($metrics['revenue']['completed_vnd'], 0, ',', '.') }}đ</div></div>
    <div class="mayhen_pc_metric"><div class="mayhen_pc_metric_label">Đơn chưa hoàn tất</div><div class="mayhen_pc_metric_val">{{ number_format($metrics['revenue']['pending_vnd'], 0, ',', '.') }}đ</div></div>
    <div class="mayhen_pc_metric"><div class="mayhen_pc_metric_label">Lượt xem gian hàng</div><div class="mayhen_pc_metric_val">{{ number_format($metrics['views']['shop']) }}</div></div>
    <div class="mayhen_pc_metric"><div class="mayhen_pc_metric_label">Lượt xem sản phẩm</div><div class="mayhen_pc_metric_val">{{ number_format($metrics['views']['products']) }}</div></div>
</div>

<section class="mayhen_pc_section">
    <h2 class="mayhen_pc_section_title">Chi tiết theo ngày</h2>
    <div class="mayhen_pc_table_wrap">
        <table class="mayhen_pc_table">
            <thead><tr><th>Ngày</th><th>Số đơn hàng</th><th>Doanh thu hoàn tất</th></tr></thead>
            <tbody>
                @foreach($metrics['chart'] as $pt)
                    <tr>
                        <td>{{ $pt['date'] }}</td>
                        <td>{{ $pt['orders'] }}</td>
                        <td>{{ number_format($pt['revenue_vnd'], 0, ',', '.') }}đ</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@endsection
