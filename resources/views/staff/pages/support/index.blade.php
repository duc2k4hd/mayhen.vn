@extends('staff.layouts.master')

@section('title', 'Ticket Hỗ Trợ Khách Hàng')
@section('page_title', 'Ticket CSKH')

@section('content')
    <div class="mayhen_staff_page_head">
        <div>
            <h1 class="mayhen_staff_page_title">Hộp Thư Ticket Hỗ Trợ (CSKH)</h1>
            <p class="mayhen_staff_page_sub">Xử lý yêu cầu khách hàng theo SLA, hỗ trợ Macro nhanh và chuyển cấp khi cần.</p>
        </div>
        <div class="mayhen_staff_page_actions">
            <a href="{{ route('staff.lookup.index') }}" class="mayhen_staff_btn">Tra Cứu Nhanh</a>
            <a href="{{ route('staff.contacts.index') }}" class="mayhen_staff_btn">Liên Hệ / Leads</a>
        </div>
    </div>

    <section class="mayhen_staff_kpi_grid">
        <a href="{{ route('staff.support.index', ['status' => 'open']) }}" class="mayhen_staff_kpi_card">
            <span class="mayhen_staff_kpi_label">Đang Mở / Xử Lý</span>
            <span class="mayhen_staff_kpi_value mayhen_staff_kpi_value--primary">{{ $counts['open'] }}</span>
            <span class="mayhen_staff_kpi_sub">Cần phản hồi</span>
        </a>
        <a href="{{ route('staff.support.index', ['status' => 'open', 'priority' => 'urgent']) }}" class="mayhen_staff_kpi_card">
            <span class="mayhen_staff_kpi_label">Khẩn Cấp / Quá SLA</span>
            <span class="mayhen_staff_kpi_value {{ $counts['urgent'] > 0 ? 'mayhen_staff_kpi_value--danger' : 'mayhen_staff_kpi_value--success' }}">
                {{ $counts['urgent'] }}
            </span>
            <span class="mayhen_staff_kpi_sub">Ưu tiên P0</span>
        </a>
        <a href="{{ route('staff.support.index', ['status' => 'waiting_customer']) }}" class="mayhen_staff_kpi_card">
            <span class="mayhen_staff_kpi_label">Chờ Khách Phản Hồi</span>
            <span class="mayhen_staff_kpi_value mayhen_staff_kpi_value--warning">{{ $counts['waiting_customer'] }}</span>
            <span class="mayhen_staff_kpi_sub">Đã gửi hướng dẫn</span>
        </a>
        <a href="{{ route('staff.support.index', ['status' => 'resolved']) }}" class="mayhen_staff_kpi_card">
            <span class="mayhen_staff_kpi_label">Đã Giải Quyết</span>
            <span class="mayhen_staff_kpi_value mayhen_staff_kpi_value--success">{{ $counts['resolved'] }}</span>
            <span class="mayhen_staff_kpi_sub">Tổng {{ $counts['all'] }} ticket</span>
        </a>
    </section>

    <div class="mayhen_staff_tabs">
        <a href="{{ route('staff.support.index', ['status' => 'open', 'q' => $q]) }}" class="mayhen_staff_tab {{ $status === 'open' ? 'is-active' : '' }}">Đang mở ({{ $counts['open'] }})</a>
        <a href="{{ route('staff.support.index', ['status' => 'waiting_customer', 'q' => $q]) }}" class="mayhen_staff_tab {{ $status === 'waiting_customer' ? 'is-active' : '' }}">Chờ khách ({{ $counts['waiting_customer'] }})</a>
        <a href="{{ route('staff.support.index', ['status' => 'resolved', 'q' => $q]) }}" class="mayhen_staff_tab {{ $status === 'resolved' ? 'is-active' : '' }}">Đã xử lý ({{ $counts['resolved'] }})</a>
        <a href="{{ route('staff.support.index', ['status' => 'all', 'q' => $q]) }}" class="mayhen_staff_tab {{ $status === 'all' ? 'is-active' : '' }}">Tất cả ({{ $counts['all'] }})</a>
    </div>

    <form method="GET" action="{{ route('staff.support.index') }}" class="mayhen_staff_filter_bar">
        <input type="search" name="q" value="{{ $q }}" class="mayhen_staff_filter_search" placeholder="Tìm mã TK-..., tiêu đề hoặc tên/email khách...">
        <select name="priority" class="mayhen_staff_filter_select" aria-label="Mức ưu tiên">
            <option value="">Mọi mức ưu tiên</option>
            <option value="urgent" @selected($priority === 'urgent')>Khẩn cấp</option>
            <option value="high" @selected($priority === 'high')>Cao</option>
            <option value="normal" @selected($priority === 'normal')>Bình thường</option>
            <option value="low" @selected($priority === 'low')>Thấp</option>
        </select>
        <select name="mine" class="mayhen_staff_filter_select" aria-label="Phụ trách">
            <option value="0" @selected(! $mine)>Mọi nhân viên</option>
            <option value="1" @selected($mine)>Chỉ ticket của tôi</option>
        </select>
        <input type="hidden" name="status" value="{{ $status }}">
        <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--primary">Lọc</button>
    </form>

    <section class="mayhen_staff_card">
        <div class="mayhen_staff_card_body">
            @if ($tickets->isEmpty())
                <div class="mayhen_staff_empty">Không có ticket nào khớp bộ lọc hiện tại.</div>
            @else
                <div class="mayhen_staff_item_list">
                    @foreach ($tickets as $ticket)
                        @php
                            $isUrgent = $ticket->priority === 'urgent' || $ticket->isBreached();
                        @endphp
                        <div class="mayhen_staff_action_row {{ $isUrgent ? 'mayhen_staff_action_row--urgent' : '' }}">
                            <div class="mayhen_staff_action_row_main">
                                <div class="mayhen_staff_action_row_title">
                                    <span class="mayhen_staff_badge mayhen_staff_badge--muted">{{ $ticket->ticket_code }}</span>
                                    <span>{{ $ticket->subject }}</span>
                                    @if ($isUrgent)
                                        <span class="mayhen_staff_badge mayhen_staff_badge--danger">Ưu tiên / SLA</span>
                                    @endif
                                    @if ($ticket->isEscalated())
                                        <span class="mayhen_staff_badge mayhen_staff_badge--warning">Đã Escalate</span>
                                    @endif
                                </div>
                                <div class="mayhen_staff_action_row_sub">
                                    Khách: {{ $ticket->user?->name ?? 'Khách' }}
                                    &middot; Trạng thái: <strong>{{ $ticket->status }}</strong>
                                    @if ($ticket->assignedStaff)
                                        &middot; Phụ trách: {{ $ticket->assignedStaff->name }}
                                    @endif
                                    &middot; {{ $ticket->updated_at?->diffForHumans() }}
                                </div>
                            </div>
                            <a href="{{ route('staff.support.show', $ticket) }}" class="mayhen_staff_btn mayhen_staff_btn--sm mayhen_staff_btn--primary">
                                Xử Lý
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
        @if ($tickets->hasPages())
            <div class="mayhen_staff_pagination">
                {{ $tickets->links() }}
            </div>
        @endif
    </section>
@endsection
