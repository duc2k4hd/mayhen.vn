@extends('staff.layouts.master')

@section('title', 'Liên Hệ & Yêu Cầu Báo Giá')
@section('page_title', 'Liên Hệ / Leads')

@section('content')
    <div class="mayhen_staff_page_head">
        <div>
            <h1 class="mayhen_staff_page_title">Liên Hệ &amp; Yêu Cầu Báo Giá (Leads)</h1>
            <p class="mayhen_staff_page_sub">Cập nhật trạng thái tư vấn và ghi chú chăm sóc khách hàng (không xóa dữ liệu leads).</p>
        </div>
        <div class="mayhen_staff_page_actions">
            <a href="{{ route('staff.support.index') }}" class="mayhen_staff_btn">Hộp Thư Ticket</a>
        </div>
    </div>

    <div class="mayhen_staff_tabs">
        <a href="{{ route('staff.contacts.index', ['status' => 'all', 'q' => $q]) }}" class="mayhen_staff_tab {{ $status === 'all' ? 'is-active' : '' }}">Tất cả ({{ $counts['all'] }})</a>
        <a href="{{ route('staff.contacts.index', ['status' => 'new', 'q' => $q]) }}" class="mayhen_staff_tab {{ $status === 'new' ? 'is-active' : '' }}">Mới ({{ $counts['new'] }})</a>
        <a href="{{ route('staff.contacts.index', ['status' => 'contacted', 'q' => $q]) }}" class="mayhen_staff_tab {{ $status === 'contacted' ? 'is-active' : '' }}">Đã liên hệ ({{ $counts['contacted'] }})</a>
        <a href="{{ route('staff.contacts.index', ['status' => 'converted', 'q' => $q]) }}" class="mayhen_staff_tab {{ $status === 'converted' ? 'is-active' : '' }}">Đã chốt ({{ $counts['converted'] }})</a>
    </div>

    <form method="GET" action="{{ route('staff.contacts.index') }}" class="mayhen_staff_filter_bar">
        <input type="search" name="q" value="{{ $q }}" class="mayhen_staff_filter_search" placeholder="Tìm tên khách, SĐT, email hoặc nội dung yêu cầu...">
        <input type="hidden" name="status" value="{{ $status }}">
        <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--primary">Tìm</button>
    </form>

    <section class="mayhen_staff_card">
        <div class="mayhen_staff_card_body">
            @if ($contacts->isEmpty())
                <div class="mayhen_staff_empty">Không có yêu cầu liên hệ nào khớp bộ lọc.</div>
            @else
                <div class="mayhen_staff_item_list">
                    @foreach ($contacts as $contact)
                        <div class="mayhen_staff_card mayhen_staff_sub_card">
                            <div class="mayhen_staff_card_head">
                                <div>
                                    <strong>{{ $contact->name }}</strong>
                                    @if ($contact->phone)
                                        &middot; <a href="tel:{{ $contact->phone }}" class="mayhen_staff_link">{{ $contact->phone }}</a>
                                    @endif
                                    @if ($contact->email)
                                        &middot; <span class="mayhen_staff_action_row_sub">{{ $contact->email }}</span>
                                    @endif
                                </div>
                                <span class="mayhen_staff_badge {{ $contact->status === 'new' ? 'mayhen_staff_badge--danger' : ($contact->status === 'converted' ? 'mayhen_staff_badge--success' : 'mayhen_staff_badge--primary') }}">
                                    {{ $contact->status_label }}
                                </span>
                            </div>
                            <div class="mayhen_staff_card_body">
                                <div class="mayhen_staff_action_row_sub">
                                    <strong>Nhu cầu:</strong> {{ $contact->need_label ?: 'Tư vấn chung' }}
                                    @if ($contact->wedding_date)
                                        &middot; Ngày cưới dự kiến: {{ $contact->wedding_date->format('d/m/Y') }}
                                    @endif
                                    @if ($contact->quantity)
                                        &middot; Số lượng: {{ $contact->quantity }}
                                    @endif
                                </div>
                                @if ($contact->message)
                                    <p class="mayhen_staff_chat_text">{{ $contact->message }}</p>
                                @endif

                                <form action="{{ route('staff.contacts.update', $contact) }}" method="POST" class="mayhen_staff_inline_update_form">
                                    @csrf
                                    <select name="status" class="mayhen_staff_select_sm" aria-label="Trạng thái lead">
                                        <option value="new" @selected($contact->status === 'new')>Mới tiếp nhận</option>
                                        <option value="contacted" @selected($contact->status === 'contacted')>Đã liên hệ</option>
                                        <option value="consulting" @selected($contact->status === 'consulting')>Đang tư vấn</option>
                                        <option value="quoted" @selected($contact->status === 'quoted')>Đã gửi báo giá</option>
                                        <option value="converted" @selected($contact->status === 'converted')>Đã chốt đơn</option>
                                        <option value="closed" @selected($contact->status === 'closed')>Đóng / Không nhu cầu</option>
                                    </select>
                                    <input type="text" name="admin_notes" value="{{ $contact->admin_notes }}" placeholder="Ghi chú nội dung đã trao đổi..." class="mayhen_staff_filter_search">
                                    <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--sm mayhen_staff_btn--primary">Lưu</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
        @if ($contacts->hasPages())
            <div class="mayhen_staff_pagination">
                {{ $contacts->links() }}
            </div>
        @endif
    </section>
@endsection
