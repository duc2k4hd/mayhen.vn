@extends('client.layouts.partner-center')
@section('title', 'Tổng quan — '.$shop->name)
@section('breadcrumb', 'Tổng quan')

@section('content')
<div class="mayhen_pc_head">
    <div style="display:flex;align-items:center;gap:12px;min-width:0;">
        @if($shop->logo_url)
            <img src="{{ $shop->logo_url }}" alt="{{ $shop->name }}" style="width:44px;height:44px;border-radius:6px;object-fit:cover;border:1px solid var(--pc-line);">
        @endif
        <div style="min-width:0;">
            <h1 class="mayhen_pc_title">{{ $shop->name }}</h1>
            <p class="mayhen_pc_sub">
                Trạng thái: <strong>{{ $status['label'] }}</strong>
                · Đăng ký: {{ $shop->first_registered_at?->setTimezone(\App\Models\PartnerShop::TIMEZONE)->format('d/m/Y H:i') ?? '—' }}
                @if($status['expires_at_vn'])
                    · Hết hạn: <strong>{{ $status['expires_at_vn'] }}</strong> ({{ $status['remaining_human'] }})
                @endif
            </p>
        </div>
    </div>
    <div class="mayhen_pc_actions">
        <a href="{{ route('partner_center.products.create') }}" class="mayhen_pc_btn mayhen_pc_btn_primary">+ Thêm sản phẩm</a>
        <button type="button" class="mayhen_pc_btn" data-pc-copy="{{ route('partner_shops.show', $shop->slug) }}">Sao chép link</button>
        <a href="{{ route('partner_center.billing') }}" class="mayhen_pc_btn">Gia hạn</a>
    </div>
</div>

{{-- Số liệu tổng quan phẳng không card --}}
<div class="mayhen_pc_metrics">
    <div class="mayhen_pc_metric">
        <div class="mayhen_pc_metric_label">Doanh thu hoàn tất</div>
        <div class="mayhen_pc_metric_val">{{ number_format($metrics['revenue']['completed_vnd'], 0, ',', '.') }}đ</div>
    </div>
    <div class="mayhen_pc_metric">
        <div class="mayhen_pc_metric_label">Giá trị đơn đang xử lý</div>
        <div class="mayhen_pc_metric_val">{{ number_format($metrics['revenue']['pending_vnd'], 0, ',', '.') }}đ</div>
    </div>
    <div class="mayhen_pc_metric">
        <div class="mayhen_pc_metric_label">Tổng đơn (Mới / Xử lý / Xong / Hủy)</div>
        <div class="mayhen_pc_metric_val">{{ $metrics['orders']['total'] }} <span style="font-size:12px;font-weight:500;color:var(--pc-muted);">({{ $metrics['orders']['new'] }}/{{ $metrics['orders']['processing'] }}/{{ $metrics['orders']['completed'] }}/{{ $metrics['orders']['cancelled'] }})</span></div>
    </div>
    <div class="mayhen_pc_metric">
        <div class="mayhen_pc_metric_label">Sản phẩm (Đang bán / Hết / Sắp hết)</div>
        <div class="mayhen_pc_metric_val">{{ $metrics['products']['total'] }} <span style="font-size:12px;font-weight:500;color:var(--pc-muted);">({{ $metrics['products']['active'] }}/{{ $metrics['products']['out_of_stock'] }}/{{ $metrics['products']['low_stock'] }})</span></div>
    </div>
</div>

{{-- Thao tác nhanh --}}
<section class="mayhen_pc_section">
    <h2 class="mayhen_pc_section_title">Thao tác nhanh</h2>
    <div class="mayhen_pc_actions">
        <a href="{{ route('partner_center.products.create') }}" class="mayhen_pc_btn">Thêm sản phẩm</a>
        <a href="{{ route('partner_center.categories') }}" class="mayhen_pc_btn">Thêm danh mục</a>
        <a href="{{ route('partner_center.orders', ['status' => 'pending']) }}" class="mayhen_pc_btn">Đơn hàng mới ({{ $metrics['orders']['new'] }})</a>
        <a href="{{ route('partner_center.inventory', ['filter' => 'low']) }}" class="mayhen_pc_btn">Cập nhật tồn kho</a>
        <a href="{{ route('partner_center.shop') }}" class="mayhen_pc_btn">Chỉnh sửa gian hàng</a>
        <a href="{{ route('partner_center.shop.preview') }}" class="mayhen_pc_btn">Xem trước</a>
        <a href="{{ route('partner_center.notifications') }}" class="mayhen_pc_btn">Thông báo ({{ $unreadNotifications }})</a>
    </div>
</section>

{{-- Biểu đồ doanh thu & đơn hàng theo bộ lọc --}}
<section class="mayhen_pc_section">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:10px;">
        <h2 class="mayhen_pc_section_title" style="margin:0;">Biểu đồ doanh thu & đơn hàng ({{ $metrics['from_date'] }} — {{ $metrics['to_date'] }})</h2>
        <form method="GET" action="{{ route('partner_center.dashboard') }}" class="mayhen_pc_actions">
            @foreach(['today' => 'Hôm nay', '7d' => '7 ngày', '30d' => '30 ngày', 'month' => 'Tháng này', 'year' => 'Năm nay'] as $k => $lbl)
                <a href="{{ route('partner_center.dashboard', ['range' => $k]) }}" class="mayhen_pc_btn mayhen_pc_btn_sm {{ $metrics['range'] === $k ? 'mayhen_pc_btn_primary' : '' }}">{{ $lbl }}</a>
            @endforeach
            <input type="hidden" name="range" value="custom">
            <input type="date" name="from" value="{{ $metrics['from_date'] }}" class="mayhen_pc_input" style="width:auto;min-height:32px;padding:2px 6px;">
            <input type="date" name="to" value="{{ $metrics['to_date'] }}" class="mayhen_pc_input" style="width:auto;min-height:32px;padding:2px 6px;">
            <button type="submit" class="mayhen_pc_btn mayhen_pc_btn_sm">Lọc</button>
        </form>
    </div>
    @php
        $maxRev = max(1, (int) collect($metrics['chart'])->max('revenue_vnd'));
    @endphp
    <div class="mayhen_pc_chart" role="img" aria-label="Biểu đồ doanh thu hoàn tất theo ngày">
        @foreach($metrics['chart'] as $pt)
            @php $pct = max(2, (int) round(($pt['revenue_vnd'] / $maxRev) * 100)); @endphp
            <div class="mayhen_pc_chart_col" title="{{ $pt['date'] }}: {{ number_format($pt['revenue_vnd'], 0, ',', '.') }}đ ({{ $pt['orders'] }} đơn)">
                <div class="mayhen_pc_chart_bar" style="height:{{ $pct }}%;"></div>
                <span class="mayhen_pc_chart_lbl">{{ $pt['date'] }}</span>
            </div>
        @endforeach
    </div>
    <div style="display:flex;gap:16px;flex-wrap:wrap;font-size:12.5px;color:var(--pc-muted);padding-top:8px;">
        <span>Lượt xem gian hàng: <strong>{{ number_format($metrics['views']['shop']) }}</strong></span>
        <span>Lượt xem sản phẩm: <strong>{{ number_format($metrics['views']['products']) }}</strong></span>
        <span>Bản nháp: <strong>{{ $metrics['products']['draft'] }}</strong></span>
        <span>Đang ẩn: <strong>{{ $metrics['products']['hidden'] }}</strong></span>
    </div>
</section>

{{-- Sản phẩm bán chạy --}}
<section class="mayhen_pc_section">
    <h2 class="mayhen_pc_section_title">Sản phẩm bán chạy</h2>
    @if($metrics['top_products']->isEmpty())
        <p class="mayhen_pc_sub">Chưa có dữ liệu đơn hàng bán chạy.</p>
    @else
        <div class="mayhen_pc_table_wrap">
            <table class="mayhen_pc_table">
                <thead>
                    <tr><th>Sản phẩm</th><th>Số lượng đã bán</th><th>Doanh thu</th></tr>
                </thead>
                <tbody>
                    @foreach($metrics['top_products'] as $tp)
                        <tr>
                            <td><strong>{{ $tp->name }}</strong></td>
                            <td>{{ number_format((int) $tp->total_qty) }}</td>
                            <td>{{ number_format((int) $tp->total_vnd, 0, ',', '.') }}đ</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
