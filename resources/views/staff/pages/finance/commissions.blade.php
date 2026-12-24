@extends('staff.layouts.master')

@section('title', 'Đối Soát Hoa Hồng Đối Tác')
@section('page_title', 'Hoa Hồng Đối Tác')

@section('content')
    <div class="mayhen_staff_page_head">
        <div>
            <h1 class="mayhen_staff_page_title">Sổ Đối Soát Hoa Hồng Cộng Tác Viên / Studio</h1>
            <p class="mayhen_staff_page_sub">Chế độ chỉ đọc phục vụ kế toán kiểm tra số liệu trước kỳ chi trả (lệnh chi trả thực hiện tại /admin).</p>
        </div>
    </div>

    <section class="mayhen_staff_kpi_grid">
        <div class="mayhen_staff_kpi_card">
            <span class="mayhen_staff_kpi_label">Khoản Chờ Chi Trả</span>
            <span class="mayhen_staff_kpi_value mayhen_staff_kpi_value--warning">{{ $totals['pending_count'] }}</span>
            <span class="mayhen_staff_kpi_sub">{{ number_format($totals['pending_sum'], 0, ',', '.') }}đ</span>
        </div>
        <div class="mayhen_staff_kpi_card">
            <span class="mayhen_staff_kpi_label">Khoản Đã Chi Trả</span>
            <span class="mayhen_staff_kpi_value mayhen_staff_kpi_value--success">{{ $totals['paid_count'] }}</span>
            <span class="mayhen_staff_kpi_sub">{{ number_format($totals['paid_sum'], 0, ',', '.') }}đ</span>
        </div>
    </section>

    <div class="mayhen_staff_tabs">
        <a href="{{ route('staff.commissions.index', ['status' => 'all']) }}" class="mayhen_staff_tab {{ $status === 'all' ? 'is-active' : '' }}">Tất cả</a>
        <a href="{{ route('staff.commissions.index', ['status' => 'pending']) }}" class="mayhen_staff_tab {{ $status === 'pending' ? 'is-active' : '' }}">Chờ xử lý</a>
        <a href="{{ route('staff.commissions.index', ['status' => 'approved']) }}" class="mayhen_staff_tab {{ $status === 'approved' ? 'is-active' : '' }}">Đã duyệt</a>
        <a href="{{ route('staff.commissions.index', ['status' => 'paid']) }}" class="mayhen_staff_tab {{ $status === 'paid' ? 'is-active' : '' }}">Đã chi trả</a>
    </div>

    <section class="mayhen_staff_card">
        @if ($commissions->isEmpty())
            <div class="mayhen_staff_empty">Không có bản ghi hoa hồng nào.</div>
        @else
            <div class="mayhen_staff_table_wrap">
                <table class="mayhen_staff_table">
                    <thead>
                        <tr>
                            <th>Đối tác / Studio</th>
                            <th>Đơn hàng / Mô tả</th>
                            <th>Số tiền</th>
                            <th>Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($commissions as $item)
                            <tr>
                                <td>
                                    <strong>{{ $item->partner?->business_name ?: ($item->partner?->user?->name ?? 'Đối tác #'.$item->partner_id) }}</strong>
                                    <div class="mayhen_staff_action_row_sub">{{ $item->created_at?->format('d/m/Y H:i') }}</div>
                                </td>
                                <td>
                                    {{ $item->order?->order_code ?? '—' }}
                                    <div class="mayhen_staff_action_row_sub">{{ $item->description ?: 'Hoa hồng giới thiệu' }}</div>
                                </td>
                                <td class="mayhen_staff_nowrap"><strong>{{ $item->formatted_amount }}</strong></td>
                                <td class="mayhen_staff_nowrap">
                                    <span class="mayhen_staff_badge {{ $item->status === 'paid' ? 'mayhen_staff_badge--success' : ($item->status === 'pending' ? 'mayhen_staff_badge--warning' : 'mayhen_staff_badge--primary') }}">
                                        {{ $item->status_label }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @if ($commissions->hasPages())
            <div class="mayhen_staff_pagination">
                {{ $commissions->links() }}
            </div>
        @endif
    </section>
@endsection
