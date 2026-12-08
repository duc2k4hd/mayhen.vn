@extends('staff.layouts.master')

@section('title', 'Đơn Hàng VietQR')
@section('page_title', 'Đơn Hàng VietQR')

@section('content')
    <div class="mayhen_staff_page_head">
        <div>
            <h1 class="mayhen_staff_page_title">Đơn Hàng &amp; Đối Chiếu Cổng {{ $activeGatewayLabel }}</h1>
            <p class="mayhen_staff_page_sub">Kiểm tra giao dịch trực tiếp qua API cổng thanh toán hoặc lập phiếu đối soát 4-Eyes (không duyệt tay trực tiếp).</p>
        </div>
        <div class="mayhen_staff_page_actions">
            <a href="{{ route('staff.reconciliations.index') }}" class="mayhen_staff_btn mayhen_staff_btn--primary">Đối Soát 4-Eyes</a>
            <a href="{{ route('staff.invoices.index') }}" class="mayhen_staff_btn">Hóa Đơn VAT</a>
        </div>
    </div>

    <div class="mayhen_staff_tabs">
        <a href="{{ route('staff.orders.index', ['status' => 'all', 'q' => $q]) }}" class="mayhen_staff_tab {{ $status === 'all' ? 'is-active' : '' }}">Tất cả ({{ $counts['all'] }})</a>
        <a href="{{ route('staff.orders.index', ['status' => 'pending', 'q' => $q]) }}" class="mayhen_staff_tab {{ $status === 'pending' ? 'is-active' : '' }}">Chờ thanh toán ({{ $counts['pending'] }})</a>
        <a href="{{ route('staff.orders.index', ['status' => 'paid', 'q' => $q]) }}" class="mayhen_staff_tab {{ $status === 'paid' ? 'is-active' : '' }}">Đã thanh toán ({{ $counts['paid'] }})</a>
        <a href="{{ route('staff.orders.index', ['status' => 'refunded', 'q' => $q]) }}" class="mayhen_staff_tab {{ $status === 'refunded' ? 'is-active' : '' }}">Đã hoàn tiền ({{ $counts['refunded'] }})</a>
    </div>

    <form method="GET" action="{{ route('staff.orders.index') }}" class="mayhen_staff_filter_bar">
        <input type="search" name="q" value="{{ $q }}" class="mayhen_staff_filter_search" placeholder="Tìm mã đơn MH..., mã giao dịch hoặc tên/email khách...">
        <input type="hidden" name="status" value="{{ $status }}">
        <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--primary">Tìm</button>
    </form>

    <section class="mayhen_staff_card">
        @if ($orders->isEmpty())
            <div class="mayhen_staff_empty">Không có đơn hàng nào khớp bộ lọc.</div>
        @else
            <div class="mayhen_staff_table_wrap">
                <table class="mayhen_staff_table">
                    <thead>
                        <tr>
                            <th>Mã đơn</th>
                            <th>Khách hàng &amp; Gói</th>
                            <th>Số tiền</th>
                            <th>Trạng thái</th>
                            <th>Thao tác an toàn</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr>
                                <td class="mayhen_staff_nowrap">
                                    <strong>{{ $order->order_code }}</strong>
                                    <div class="mayhen_staff_action_row_sub">{{ $order->created_at?->format('d/m/Y H:i') }}</div>
                                </td>
                                <td>
                                    <strong>{{ $order->user?->name ?? '—' }}</strong>
                                    <div class="mayhen_staff_action_row_sub">
                                        {{ $order->user?->email ?? '—' }} &middot; {{ $order->plan?->name ?? 'Gói dịch vụ' }}
                                    </div>
                                </td>
                                <td class="mayhen_staff_nowrap">
                                    <strong>{{ number_format((float) $order->amount, 0, ',', '.') }}đ</strong>
                                </td>
                                <td class="mayhen_staff_nowrap">
                                    <span class="mayhen_staff_badge {{ $order->status === 'paid' ? 'mayhen_staff_badge--success' : ($order->status === 'pending' ? 'mayhen_staff_badge--warning' : 'mayhen_staff_badge--muted') }}">
                                        {{ $order->status }}
                                    </span>
                                    @if ($order->reconciliation_status === 'pending')
                                        <span class="mayhen_staff_badge mayhen_staff_badge--primary">Chờ 4-Eyes</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="mayhen_staff_row_actions">
                                        @if ($canReconcile && $order->status === 'pending')
                                            <form action="{{ route('staff.orders.verify_gateway', $order->id) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--sm mayhen_staff_btn--primary">
                                                    Kiểm Tra GD API
                                                </button>
                                            </form>
                                        @endif
                                        @if ($canReconcile || $canRefund)
                                            <a href="{{ route('staff.reconciliations.index', ['order_code' => $order->order_code]) }}" class="mayhen_staff_btn mayhen_staff_btn--sm">
                                                Lập 4-Eyes
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @if ($orders->hasPages())
            <div class="mayhen_staff_pagination">
                {{ $orders->links() }}
            </div>
        @endif
    </section>
@endsection
