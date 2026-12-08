@extends('staff.layouts.master')

@section('title', 'Trạm Điểm Danh QR')
@section('page_title', 'Điểm Danh QR')

@section('content')
    <div class="mayhen_staff_page_head">
        <div>
            <h1 class="mayhen_staff_page_title">Trạm Điểm Danh &amp; Đón Khách</h1>
            <p class="mayhen_staff_page_sub">
                @if ($activeWedding)
                    Tiệc đang chọn: <strong>{{ $activeWedding->groom_name }} &amp; {{ $activeWedding->bride_name }}</strong>
                    @if ($activeWedding->wedding_date)
                        ({{ $activeWedding->wedding_date->format('d/m/Y') }})
                    @endif
                @else
                    Chưa có đám cưới nào trong hệ thống.
                @endif
            </p>
        </div>
        <div class="mayhen_staff_page_actions">
            @if ($activeWedding)
                <a href="{{ route('staff.seating.index', ['wedding_id' => $activeWedding->id]) }}" class="mayhen_staff_btn">Sơ Đồ Bàn</a>
            @endif
            <a href="{{ route('staff.checkin.index', ['wedding_id' => $activeWedding?->id]) }}" class="mayhen_staff_btn mayhen_staff_btn--primary">Làm Mới</a>
        </div>
    </div>

    <!-- Bộ chọn đám cưới & tìm khách nhanh -->
    <form method="GET" action="{{ route('staff.checkin.index') }}" class="mayhen_staff_filter_bar">
        <input type="search" name="q" value="{{ $filters['q'] }}" class="mayhen_staff_filter_search" placeholder="Tìm tên khách, SĐT, nhóm hoặc tên bàn...">
        <select name="wedding_id" class="mayhen_staff_filter_select" aria-label="Chọn đám cưới">
            @foreach ($allWeddings as $w)
                <option value="{{ $w->id }}" @selected($activeWedding && $activeWedding->id === $w->id)>
                    {{ $w->groom_name }} &amp; {{ $w->bride_name }} ({{ $w->wedding_date?->format('d/m/Y') ?? 'Chưa rõ ngày' }})
                </option>
            @endforeach
        </select>
        @if ($cockpit && $cockpit['tables']->isNotEmpty())
            <select name="table_id" class="mayhen_staff_filter_select" aria-label="Lọc theo bàn">
                <option value="">Tất cả bàn tiệc</option>
                @foreach ($cockpit['tables'] as $t)
                    <option value="{{ $t['id'] }}" @selected((string) $filters['table_id'] === (string) $t['id'])>
                        {{ $t['name'] }} ({{ $t['occupied_seats'] }}/{{ $t['capacity'] }})
                    </option>
                @endforeach
            </select>
        @endif
        <input type="hidden" name="status" value="{{ $filters['status'] }}">
        <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--primary">Tìm</button>
    </form>

    @if (! $activeWedding || ! $cockpit)
        <section class="mayhen_staff_card">
            <div class="mayhen_staff_empty">Chưa có dữ liệu đám cưới để mở trạm điểm danh.</div>
        </section>
    @else
        <!-- 4 KPI Đón Khách (2x2 trên Mobile) -->
        <section class="mayhen_staff_kpi_grid">
            <div class="mayhen_staff_kpi_card">
                <span class="mayhen_staff_kpi_label">Đã Điểm Danh</span>
                <span class="mayhen_staff_kpi_value mayhen_staff_kpi_value--success">
                    {{ number_format($cockpit['stats']['checked_in_guests']) }}
                </span>
                <span class="mayhen_staff_kpi_sub">{{ number_format($cockpit['stats']['checked_in_attendees']) }} khách thực tế ({{ $cockpit['stats']['turnout_rate'] }}%)</span>
            </div>
            <div class="mayhen_staff_kpi_card">
                <span class="mayhen_staff_kpi_label">Chưa Đến</span>
                <span class="mayhen_staff_kpi_value mayhen_staff_kpi_value--warning">
                    {{ number_format($cockpit['stats']['not_checked_in_guests']) }}
                </span>
                <span class="mayhen_staff_kpi_sub">Dự kiến {{ number_format($cockpit['stats']['not_checked_in_attendees']) }} người</span>
            </div>
            <div class="mayhen_staff_kpi_card">
                <span class="mayhen_staff_kpi_label">Tổng Khách Mời</span>
                <span class="mayhen_staff_kpi_value mayhen_staff_kpi_value--primary">
                    {{ number_format($cockpit['stats']['total_guests']) }}
                </span>
                <span class="mayhen_staff_kpi_sub">{{ number_format($cockpit['stats']['total_expected_attendees']) }} suất dự kiến</span>
            </div>
            <div class="mayhen_staff_kpi_card">
                <span class="mayhen_staff_kpi_label">Khách Phát Sinh</span>
                <span class="mayhen_staff_kpi_value">{{ number_format($cockpit['stats']['walk_in_guests']) }}</span>
                <span class="mayhen_staff_kpi_sub">Walk-in tại sảnh</span>
            </div>
        </section>

        <!-- Thêm khách phát sinh (Walk-in) thu gọn gọn gàng -->
        <details class="mayhen_staff_card">
            <summary class="mayhen_staff_card_head mayhen_staff_summary_toggle">
                <span class="mayhen_staff_card_title">+ Đón Tiếp Khách Phát Sinh (Walk-in)</span>
                <span class="mayhen_staff_badge mayhen_staff_badge--primary">Mở biểu mẫu nhanh</span>
            </summary>
            <div class="mayhen_staff_card_body">
                <form action="{{ route('staff.checkin.walk_in', $activeWedding->id) }}" method="POST" class="mayhen_staff_form_stack">
                    @csrf
                    <div class="mayhen_staff_grid_2">
                        <div class="mayhen_staff_field">
                            <label for="walkin_name">Họ tên khách *</label>
                            <input type="text" id="walkin_name" name="name" required placeholder="VD: Anh Minh Quân">
                        </div>
                        <div class="mayhen_staff_field">
                            <label for="walkin_attendees">Số người đi cùng *</label>
                            <input type="number" id="walkin_attendees" name="attendees" value="1" min="1" max="20" required>
                        </div>
                        <div class="mayhen_staff_field">
                            <label for="walkin_phone">Số điện thoại (nếu có)</label>
                            <input type="tel" id="walkin_phone" name="phone" placeholder="09xx xxx xxx">
                        </div>
                        <div class="mayhen_staff_field">
                            <label for="walkin_table_id">Xếp vào bàn tiệc</label>
                            <select id="walkin_table_id" name="table_id">
                                <option value="">-- Chưa xếp bàn --</option>
                                @foreach ($cockpit['tables'] as $t)
                                    <option value="{{ $t['id'] }}">
                                        {{ $t['name'] }} (Trống {{ $t['available_seats'] }}/{{ $t['capacity'] }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mayhen_staff_field">
                        <label for="walkin_note">Ghi chú đón tiếp</label>
                        <input type="text" id="walkin_note" name="note" placeholder="VD: Bạn chú rể đi cùng gia đình">
                    </div>
                    <div>
                        <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--success">Lưu &amp; Điểm Danh Ngay</button>
                    </div>
                </form>
            </div>
        </details>

        <!-- Thanh Tab trạng thái 1 dòng cuộn ngang -->
        <div class="mayhen_staff_tabs">
            <a href="{{ route('staff.checkin.index', array_merge(request()->query(), ['wedding_id' => $activeWedding->id, 'status' => 'all'])) }}"
               class="mayhen_staff_tab {{ $filters['status'] === 'all' ? 'is-active' : '' }}">
                Tất cả ({{ $cockpit['stats']['total_guests'] }})
            </a>
            <a href="{{ route('staff.checkin.index', array_merge(request()->query(), ['wedding_id' => $activeWedding->id, 'status' => 'not_checked_in'])) }}"
               class="mayhen_staff_tab {{ $filters['status'] === 'not_checked_in' ? 'is-active' : '' }}">
                Chưa đến ({{ $cockpit['stats']['not_checked_in_guests'] }})
            </a>
            <a href="{{ route('staff.checkin.index', array_merge(request()->query(), ['wedding_id' => $activeWedding->id, 'status' => 'checked_in'])) }}"
               class="mayhen_staff_tab {{ $filters['status'] === 'checked_in' ? 'is-active' : '' }}">
                Đã điểm danh ({{ $cockpit['stats']['checked_in_guests'] }})
            </a>
        </div>

        <!-- Danh sách khách mời 1-Tap Action Cards -->
        <section class="mayhen_staff_card">
            <div class="mayhen_staff_card_head">
                <h2 class="mayhen_staff_card_title">Danh Sách Quan Khách</h2>
                <span class="mayhen_staff_badge mayhen_staff_badge--muted">{{ $cockpit['guests']->total() }} kết quả</span>
            </div>
            <div class="mayhen_staff_card_body">
                @if ($cockpit['guests']->isEmpty())
                    <div class="mayhen_staff_empty">Không tìm thấy quan khách khớp bộ lọc hiện tại.</div>
                @else
                    <div class="mayhen_staff_item_list">
                        @foreach ($cockpit['guests'] as $guest)
                            @php
                                $isCheckedIn = $guest->checked_in_at !== null;
                                $tableLabel = $guest->table?->name ?? $guest->table_name ?? 'Chưa xếp bàn';
                                $expected = max(1, (int) ($guest->checked_in_attendees ?: $guest->expected_attendees ?: 1));
                            @endphp
                            <div class="mayhen_staff_action_row">
                                <div class="mayhen_staff_action_row_main">
                                    <div class="mayhen_staff_action_row_title">
                                        <span>{{ $guest->salutation ? $guest->salutation.' ' : '' }}{{ $guest->name }}</span>
                                        @if ($isCheckedIn)
                                            <span class="mayhen_staff_badge mayhen_staff_badge--success">
                                                Đã đến &middot; {{ $guest->checked_in_at->format('H:i') }}
                                            </span>
                                        @else
                                            <span class="mayhen_staff_badge mayhen_staff_badge--warning">Chưa đến</span>
                                        @endif
                                        <span class="mayhen_staff_badge mayhen_staff_badge--primary">{{ $tableLabel }}</span>
                                    </div>
                                    <div class="mayhen_staff_action_row_sub">
                                        {{ $guest->group_name ?: 'Khách chung' }}
                                        @if ($guest->phone)
                                            &middot; {{ $guest->phone }}
                                        @endif
                                        &middot; Sĩ số: {{ $expected }} người
                                        @if ($guest->check_in_note)
                                            &middot; {{ $guest->check_in_note }}
                                        @endif
                                    </div>
                                </div>

                                <div class="mayhen_staff_row_actions">
                                    @if (! $isCheckedIn)
                                        <form action="{{ route('staff.checkin.mark', $guest->id) }}" method="POST" class="mayhen_staff_inline_checkin">
                                            @csrf
                                            <input type="number" name="attendees" value="{{ $expected }}" min="1" max="30" class="mayhen_staff_qty_input" aria-label="Số người">
                                            <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--sm mayhen_staff_btn--success">
                                                Điểm Danh
                                            </button>
                                        </form>
                                    @else
                                        <form action="{{ route('staff.checkin.cancel', $guest->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--sm mayhen_staff_btn--danger-soft">
                                                Hủy Check-in
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
            @if ($cockpit['guests']->hasPages())
                <div class="mayhen_staff_pagination">
                    {{ $cockpit['guests']->links() }}
                </div>
            @endif
        </section>
    @endif
@endsection
