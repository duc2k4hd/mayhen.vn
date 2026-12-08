@extends('staff.layouts.master')

@section('title', 'Sơ Đồ Bàn Tiệc')
@section('page_title', 'Sơ Đồ Bàn')

@section('content')
    <div class="mayhen_staff_page_head">
        <div>
            <h1 class="mayhen_staff_page_title">Điều Phối Sơ Đồ Bàn Tiệc</h1>
            <p class="mayhen_staff_page_sub">Xếp chỗ và chuyển bàn nhanh cho khách mời (chế độ an toàn: không xóa bàn/xóa khách).</p>
        </div>
        <div class="mayhen_staff_page_actions">
            @if ($selectedWedding)
                <a href="{{ route('staff.checkin.index', ['wedding_id' => $selectedWedding->id]) }}" class="mayhen_staff_btn mayhen_staff_btn--primary">
                    Mở Trạm Điểm Danh
                </a>
            @endif
        </div>
    </div>

    <form method="GET" action="{{ route('staff.seating.index') }}" class="mayhen_staff_filter_bar">
        <select name="wedding_id" class="mayhen_staff_filter_search" aria-label="Chọn đám cưới">
            @foreach ($weddings as $w)
                <option value="{{ $w->id }}" @selected($selectedWedding && $selectedWedding->id === $w->id)>
                    {{ $w->groom_name }} &amp; {{ $w->bride_name }} ({{ $w->wedding_date?->format('d/m/Y') ?? 'Chưa rõ ngày' }})
                </option>
            @endforeach
        </select>
        <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--primary">Xem Sơ Đồ</button>
    </form>

    @if (! $selectedWedding)
        <section class="mayhen_staff_card">
            <div class="mayhen_staff_empty">Chưa có đám cưới nào để hiển thị sơ đồ bàn.</div>
        </section>
    @else
        @if (is_array($health))
            <section class="mayhen_staff_kpi_grid">
                <div class="mayhen_staff_kpi_card">
                    <span class="mayhen_staff_kpi_label">Tổng Số Bàn</span>
                    <span class="mayhen_staff_kpi_value mayhen_staff_kpi_value--primary">{{ $tables->count() }}</span>
                    <span class="mayhen_staff_kpi_sub">Sức chứa {{ $health['total_capacity'] ?? 0 }} ghế</span>
                </div>
                <div class="mayhen_staff_kpi_card">
                    <span class="mayhen_staff_kpi_label">Đã Xếp Chỗ</span>
                    <span class="mayhen_staff_kpi_value mayhen_staff_kpi_value--success">{{ $health['assigned_guests'] ?? 0 }}</span>
                    <span class="mayhen_staff_kpi_sub">Khách đã có bàn</span>
                </div>
                <div class="mayhen_staff_kpi_card">
                    <span class="mayhen_staff_kpi_label">Chưa Xếp Bàn</span>
                    <span class="mayhen_staff_kpi_value {{ $unassigned_guests->count() > 0 ? 'mayhen_staff_kpi_value--warning' : '' }}">
                        {{ $unassigned_guests->count() }}
                    </span>
                    <span class="mayhen_staff_kpi_sub">Cần xếp trước giờ tiệc</span>
                </div>
                <div class="mayhen_staff_kpi_card">
                    <span class="mayhen_staff_kpi_label">Tỷ Lệ Phủ Bàn</span>
                    <span class="mayhen_staff_kpi_value">{{ $health['utilization_rate'] ?? 0 }}%</span>
                    <span class="mayhen_staff_kpi_sub">Cân đối không gian sảnh</span>
                </div>
            </section>
        @endif

        <div class="mayhen_staff_grid_split">
            <!-- Danh sách bàn theo sảnh -->
            <section class="mayhen_staff_card">
                <div class="mayhen_staff_card_head">
                    <h2 class="mayhen_staff_card_title">Danh Sách Bàn Tiệc ({{ $tables->count() }})</h2>
                </div>
                <div class="mayhen_staff_card_body">
                    @if ($tables->isEmpty())
                        <div class="mayhen_staff_empty">Tiệc cưới này chưa khởi tạo bàn tiệc.</div>
                    @else
                        <div class="mayhen_staff_item_list">
                            @foreach ($tables_by_zone as $zoneName => $zoneTables)
                                <div class="mayhen_staff_zone_label">{{ $zoneName }}</div>
                                @foreach ($zoneTables as $table)
                                    @php
                                        $occupied = (int) $table->guests->sum(fn ($g) => max(1, (int) ($g->expected_attendees ?: 1)));
                                        $isOver = $occupied > (int) $table->capacity;
                                    @endphp
                                    <div class="mayhen_staff_card mayhen_staff_sub_card">
                                        <div class="mayhen_staff_card_head">
                                            <strong>{{ $table->name }}</strong>
                                            <span class="mayhen_staff_badge {{ $isOver ? 'mayhen_staff_badge--danger' : 'mayhen_staff_badge--primary' }}">
                                                {{ $occupied }}/{{ $table->capacity }} ghế
                                            </span>
                                        </div>
                                        <div class="mayhen_staff_card_body">
                                            @if ($table->guests->isEmpty())
                                                <div class="mayhen_staff_action_row_sub">Chưa có khách ngồi bàn này.</div>
                                            @else
                                                <div class="mayhen_staff_item_list">
                                                    @foreach ($table->guests as $guest)
                                                        <div class="mayhen_staff_action_row">
                                                            <div class="mayhen_staff_action_row_main">
                                                                <div class="mayhen_staff_action_row_title">{{ $guest->name }}</div>
                                                                <div class="mayhen_staff_action_row_sub">
                                                                    {{ $guest->group_name ?: 'Khách chung' }} &middot; {{ max(1, (int) ($guest->expected_attendees ?: 1)) }} người
                                                                </div>
                                                            </div>
                                                            <form action="{{ route('staff.seating.assign', $guest->id) }}" method="POST" class="mayhen_staff_inline_checkin">
                                                                @csrf
                                                                <select name="table_id" class="mayhen_staff_select_sm" aria-label="Đổi bàn">
                                                                    @foreach ($tables as $opt)
                                                                        <option value="{{ $opt->id }}" @selected($opt->id === $table->id)>{{ $opt->name }}</option>
                                                                    @endforeach
                                                                </select>
                                                                <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--sm">Chuyển</button>
                                                            </form>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>

            <!-- Khách chưa xếp bàn -->
            <section class="mayhen_staff_card">
                <div class="mayhen_staff_card_head">
                    <h2 class="mayhen_staff_card_title">Khách Chưa Xếp Bàn</h2>
                    <span class="mayhen_staff_badge mayhen_staff_badge--warning">{{ $unassigned_guests->count() }}</span>
                </div>
                <div class="mayhen_staff_card_body">
                    @if ($unassigned_guests->isEmpty())
                        <div class="mayhen_staff_empty">Tất cả quan khách đã được xếp bàn đầy đủ.</div>
                    @elseif ($tables->isEmpty())
                        <div class="mayhen_staff_empty">Cần có bàn tiệc trước khi xếp chỗ cho khách.</div>
                    @else
                        <div class="mayhen_staff_item_list">
                            @foreach ($unassigned_guests as $guest)
                                <div class="mayhen_staff_action_row">
                                    <div class="mayhen_staff_action_row_main">
                                        <div class="mayhen_staff_action_row_title">{{ $guest->name }}</div>
                                        <div class="mayhen_staff_action_row_sub">
                                            {{ $guest->group_name ?: 'Khách chung' }} &middot; {{ max(1, (int) ($guest->expected_attendees ?: 1)) }} người
                                        </div>
                                    </div>
                                    <form action="{{ route('staff.seating.assign', $guest->id) }}" method="POST" class="mayhen_staff_inline_checkin">
                                        @csrf
                                        <select name="table_id" class="mayhen_staff_select_sm" required aria-label="Chọn bàn">
                                            @foreach ($tables as $opt)
                                                <option value="{{ $opt->id }}">{{ $opt->name }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--sm mayhen_staff_btn--primary">Xếp</button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>
        </div>
    @endif
@endsection
