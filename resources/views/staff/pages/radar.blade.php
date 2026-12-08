@extends('staff.layouts.master')

@section('title', 'Radar Sự Kiện 14 Ngày')
@section('page_title', 'Radar Sự Kiện')

@section('content')
    <div class="mayhen_staff_page_head">
        <div>
            <h1 class="mayhen_staff_page_title">Radar Sự Kiện 14 Ngày Tới</h1>
            <p class="mayhen_staff_page_sub">Theo dõi độ sẵn sàng của các đám cưới sắp diễn ra để chủ động nhắc khách và bố trí lễ tân.</p>
        </div>
        <div class="mayhen_staff_page_actions">
            <a href="{{ route('staff.checkin.index') }}" class="mayhen_staff_btn mayhen_staff_btn--primary">Mở Trạm Điểm Danh</a>
        </div>
    </div>

    <section class="mayhen_staff_kpi_grid">
        <div class="mayhen_staff_kpi_card">
            <span class="mayhen_staff_kpi_label">Diễn Ra Hôm Nay</span>
            <span class="mayhen_staff_kpi_value mayhen_staff_kpi_value--primary">{{ $stats['today'] }}</span>
            <span class="mayhen_staff_kpi_sub">Ưu tiên giám sát trực tiếp</span>
        </div>
        <div class="mayhen_staff_kpi_card">
            <span class="mayhen_staff_kpi_label">Trong 7 Ngày Tới</span>
            <span class="mayhen_staff_kpi_value">{{ $stats['next_7'] }}</span>
            <span class="mayhen_staff_kpi_sub">Cần chốt sơ đồ bàn</span>
        </div>
        <div class="mayhen_staff_kpi_card">
            <span class="mayhen_staff_kpi_label">Tổng 14 Ngày Tới</span>
            <span class="mayhen_staff_kpi_value">{{ $stats['total_14'] }}</span>
            <span class="mayhen_staff_kpi_sub">Lịch sự kiện toàn hệ thống</span>
        </div>
        <div class="mayhen_staff_kpi_card">
            <span class="mayhen_staff_kpi_label">Cần Rà Soát Sớm</span>
            <span class="mayhen_staff_kpi_value {{ $stats['needs_attention'] > 0 ? 'mayhen_staff_kpi_value--warning' : 'mayhen_staff_kpi_value--success' }}">
                {{ $stats['needs_attention'] }}
            </span>
            <span class="mayhen_staff_kpi_sub">Thiếu thiệp / khách / địa điểm</span>
        </div>
    </section>

    <section class="mayhen_staff_card">
        <div class="mayhen_staff_card_head">
            <h2 class="mayhen_staff_card_title">Danh Sách Đám Cưới Sắp Diễn Ra</h2>
        </div>

        @if ($items->isEmpty())
            <div class="mayhen_staff_empty">Không có đám cưới nào diễn ra trong 14 ngày tới.</div>
        @else
            <div class="mayhen_staff_table_wrap">
                <table class="mayhen_staff_table">
                    <thead>
                        <tr>
                            <th>Ngày cưới</th>
                            <th>Cặp đôi &amp; Địa điểm</th>
                            <th>Khách / Lời chúc</th>
                            <th>Mức sẵn sàng</th>
                            <th>Thao tác nhanh</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $item)
                            @php
                                $w = $item['wedding'];
                            @endphp
                            <tr>
                                <td class="mayhen_staff_nowrap">
                                    <strong>{{ $w->wedding_date?->format('d/m/Y') }}</strong><br>
                                    <span class="mayhen_staff_badge {{ $item['days_left'] === 0 ? 'mayhen_staff_badge--danger' : 'mayhen_staff_badge--muted' }}">
                                        {{ $item['days_left'] === 0 ? 'Hôm nay' : 'Còn '.$item['days_left'].' ngày' }}
                                    </span>
                                </td>
                                <td>
                                    <strong>{{ $w->groom_name }} &amp; {{ $w->bride_name }}</strong>
                                    <div class="mayhen_staff_action_row_sub">{{ $w->venue_name ?: 'Chưa cập nhật địa điểm' }}</div>
                                </td>
                                <td class="mayhen_staff_nowrap">
                                    {{ $w->guests_count }} khách &middot; {{ $w->wishes_count }} lời chúc
                                </td>
                                <td>
                                    @if ($item['is_ready'])
                                        <span class="mayhen_staff_badge mayhen_staff_badge--success">Sẵn sàng</span>
                                    @else
                                        <div class="mayhen_staff_badge_group">
                                            @foreach ($item['issues'] as $issue)
                                                <span class="mayhen_staff_badge mayhen_staff_badge--warning">{{ $issue }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <div class="mayhen_staff_row_actions">
                                        <a href="{{ route('staff.checkin.index', ['wedding_id' => $w->id]) }}" class="mayhen_staff_btn mayhen_staff_btn--sm mayhen_staff_btn--primary">Check-in</a>
                                        <a href="{{ route('staff.seating.index', ['wedding_id' => $w->id]) }}" class="mayhen_staff_btn mayhen_staff_btn--sm">Sơ đồ bàn</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
