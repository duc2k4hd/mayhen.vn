@extends('staff.layouts.master')

@section('title', 'Tra Cứu Nhanh An Toàn')
@section('page_title', 'Tra Cứu Nhanh')

@section('content')
    <div class="mayhen_staff_page_head">
        <div>
            <h1 class="mayhen_staff_page_title">Tra Cứu Nhanh Khách / Đơn / Thiệp</h1>
            <p class="mayhen_staff_page_sub">Chế độ chỉ đọc (Read-only): gõ mã đơn MH*, slug thiệp, email hoặc SĐT cụ thể để kiểm tra hỗ trợ khách.</p>
        </div>
    </div>

    <form method="GET" action="{{ route('staff.lookup.index') }}" class="mayhen_staff_filter_bar">
        <input type="search" name="q" value="{{ $q }}" class="mayhen_staff_filter_search" placeholder="Nhập mã đơn MH..., slug thiệp, email hoặc SĐT khách (ít nhất 2 ký tự)..." autofocus>
        <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--primary">Tra Cứu</button>
    </form>

    @if ($q === '')
        <section class="mayhen_staff_card">
            <div class="mayhen_staff_empty">
                Nhập chính xác thông tin khách cung cấp để tra cứu trạng thái thiệp và đơn hàng. Hệ thống không hiển thị danh sách hàng loạt để bảo vệ dữ liệu khách hàng.
            </div>
        </section>
    @elseif ($orders->isEmpty() && $invitations->isEmpty() && $customers->isEmpty())
        <section class="mayhen_staff_card">
            <div class="mayhen_staff_empty">Không tìm thấy đơn hàng, thiệp cưới hoặc tài khoản nào khớp với từ khóa "{{ $q }}".</div>
        </section>
    @else
        <!-- Kết quả Thiệp cưới -->
        @if ($invitations->isNotEmpty())
            <section class="mayhen_staff_card">
                <div class="mayhen_staff_card_head">
                    <h2 class="mayhen_staff_card_title">Thiệp Cưới Khớp ({{ $invitations->count() }})</h2>
                </div>
                <div class="mayhen_staff_card_body">
                    <div class="mayhen_staff_item_list">
                        @foreach ($invitations as $inv)
                            <div class="mayhen_staff_action_row">
                                <div class="mayhen_staff_action_row_main">
                                    <div class="mayhen_staff_action_row_title">
                                        <span>{{ $inv->wedding ? ($inv->wedding->groom_name.' & '.$inv->wedding->bride_name) : ('Thiệp #'.$inv->id) }}</span>
                                        <span class="mayhen_staff_badge {{ $inv->is_published || $inv->status === 'published' ? 'mayhen_staff_badge--success' : 'mayhen_staff_badge--warning' }}">
                                            {{ $inv->is_published || $inv->status === 'published' ? 'Đã xuất bản' : 'Bản nháp' }}
                                        </span>
                                    </div>
                                    <div class="mayhen_staff_action_row_sub">
                                        Slug: <strong>{{ $inv->slug }}</strong>
                                        @if ($inv->wedding?->wedding_date)
                                            &middot; Ngày cưới: {{ $inv->wedding->wedding_date->format('d/m/Y') }}
                                        @endif
                                        &middot; Chủ thiệp: {{ $inv->user?->name ?? '—' }} ({{ $inv->user?->email ?? '—' }})
                                    </div>
                                </div>
                                @if (! empty($inv->slug))
                                    <a href="{{ url('/thiep/'.$inv->slug) }}" target="_blank" rel="noopener" class="mayhen_staff_btn mayhen_staff_btn--sm">
                                        Mở Thiệp &nearr;
                                    </a>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <!-- Kết quả Đơn hàng -->
        @if ($orders->isNotEmpty())
            <section class="mayhen_staff_card">
                <div class="mayhen_staff_card_head">
                    <h2 class="mayhen_staff_card_title">Đơn Hàng Khớp ({{ $orders->count() }})</h2>
                </div>
                <div class="mayhen_staff_card_body">
                    <div class="mayhen_staff_item_list">
                        @foreach ($orders as $order)
                            <div class="mayhen_staff_action_row">
                                <div class="mayhen_staff_action_row_main">
                                    <div class="mayhen_staff_action_row_title">
                                        <span>{{ $order->order_code }}</span>
                                        <span class="mayhen_staff_badge {{ $order->status === 'paid' ? 'mayhen_staff_badge--success' : ($order->status === 'pending' ? 'mayhen_staff_badge--warning' : 'mayhen_staff_badge--muted') }}">
                                            {{ $order->status }}
                                        </span>
                                        <strong>{{ number_format((float) $order->amount, 0, ',', '.') }}đ</strong>
                                    </div>
                                    <div class="mayhen_staff_action_row_sub">
                                        Gói: {{ $order->plan?->name ?? '—' }}
                                        &middot; Khách: {{ $order->user?->name ?? '—' }} ({{ $order->user?->email ?? '—' }})
                                        &middot; Tạo lúc {{ $order->created_at?->format('d/m/Y H:i') }}
                                    </div>
                                </div>
                                <button type="button" class="mayhen_staff_btn mayhen_staff_btn--sm" data-staff-copy="{{ $order->order_code }}">
                                    Chép Mã
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <!-- Kết quả Tài khoản khách (Chỉ đọc) -->
        @if ($customers->isNotEmpty())
            <section class="mayhen_staff_card">
                <div class="mayhen_staff_card_head">
                    <h2 class="mayhen_staff_card_title">Tài Khoản Khách Hàng ({{ $customers->count() }})</h2>
                </div>
                <div class="mayhen_staff_card_body">
                    <div class="mayhen_staff_item_list">
                        @foreach ($customers as $cust)
                            <div class="mayhen_staff_action_row">
                                <div class="mayhen_staff_action_row_main">
                                    <div class="mayhen_staff_action_row_title">
                                        <span>{{ $cust->name }}</span>
                                        @if ($cust->is_locked)
                                            <span class="mayhen_staff_badge mayhen_staff_badge--danger">Đang bị khóa</span>
                                        @else
                                            <span class="mayhen_staff_badge mayhen_staff_badge--success">Hoạt động</span>
                                        @endif
                                    </div>
                                    <div class="mayhen_staff_action_row_sub">
                                        {{ $cust->email }}
                                        @if ($cust->phone)
                                            &middot; {{ $cust->phone }}
                                        @endif
                                        &middot; {{ $cust->weddings_count }} đám cưới &middot; {{ $cust->orders_count }} đơn hàng
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif
    @endif
@endsection
