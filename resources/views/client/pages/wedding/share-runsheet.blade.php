@extends('client.layouts.master')

@section('title', 'Lịch Trình & Sơ Đồ Bàn Tiệc 3D — ' . $project->title)
@section('meta_robots', 'noindex, nofollow')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/wedding-journey.css') }}">
@endpush

@php
    $coupleMonogram = trim(($project->groom_name ?: 'Chú rể') . ' ♥ ' . ($project->bride_name ?: 'Cô dâu'));
    $groupedTimeline = collect($timelineItems)->groupBy(fn ($i) => $i['event_group'] ?? 'Ngày Cưới Chính');
    $activeCrew = array_values(array_filter($crewRoles, fn ($r) => trim((string) ($r['assignee_name'] ?? '')) !== '' || trim((string) ($r['phone'] ?? '')) !== ''));
@endphp

@section('content')
<div class="mayhen_wedding_planner_page"
     data-wedding-page="public-share"
     data-couple-title="{{ $coupleMonogram }}"
     data-floorplan="{{ json_encode($floorplan, JSON_UNESCAPED_UNICODE) }}">
    <div class="mayhen_wedding_planner_container">
        <header class="mayhen_wedding_ws_header">
            <div class="mayhen_wedding_ws_header_top">
                <div>
                    <span class="mayhen_wedding_planner_eyebrow">Bản Điều Phối Ngày Cưới &amp; Tra Cứu Bàn Tiệc 3D · Mây Hẹn</span>
                    <h1 class="mayhen_wedding_planner_h1">{{ $project->title }}</h1>
                    <div class="mayhen_wedding_ws_date_strip">
                        <span><strong>Ngày lễ:</strong> {{ $project->wedding_date ? $project->wedding_date->format('d/m/Y') : 'Đang cập nhật' }}</span>
                        @if ($lunarMeta)
                            <span class="mayhen_wedding_ws_lunar_pill">
                                Âm lịch: {{ $lunarMeta['lunar']['day'] ?? '' }}/{{ $lunarMeta['lunar']['month'] ?? '' }} ÂL ({{ $lunarMeta['can_chi_day'] ?? '' }})
                            </span>
                        @endif
                        @if ($project->venue_name)
                            <span><strong>Địa điểm:</strong> {{ $project->venue_name }}</span>
                        @endif
                        @if ($daysLeft !== null && $daysLeft >= 0)
                            <span class="mayhen_wedding_ws_countdown_pill">{{ $daysLeft === 0 ? 'Hôm nay cử hành hôn lễ!' : "Còn {$daysLeft} ngày" }}</span>
                        @endif
                    </div>
                </div>
                <div class="mayhen_wedding_ws_actions mayhen_wedding_no_print">
                    <button type="button" id="printRunsheetBtn" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--crimson">
                        In Bản Điều Phối &amp; Sơ Đồ A4
                    </button>
                    <button type="button" id="exportShareHall3DBtn" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--outline">
                        Tải Ảnh Sảnh 3D (.PNG)
                    </button>
                </div>
            </div>
        </header>

        {{-- 1. INTERACTIVE 3D SEATING MAP & INSTANT GUEST TABLE FINDER --}}
        <section class="mayhen_wedding_planner_card">
            <div class="mayhen_wedding_section_head">
                <div>
                    <h2 class="mayhen_wedding_planner_card_title">Tra Cứu Vị Trí Bàn Tiệc Trên Mô Hình Sảnh 3D</h2>
                    <p class="mayhen_wedding_planner_card_sub">Gõ tên khách mời để tô sáng ngay bàn ngồi trên không gian 3D hoặc chạm trực tiếp vào từng bàn để xem danh sách khách.</p>
                </div>
            </div>

            <div class="mayhen_wedding_hall3d_bar mayhen_wedding_no_print">
                <div class="mayhen_wedding_hall3d_presets">
                    <button type="button" class="mayhen_wedding_3d_preset_btn is-active" data-hall3d-cam="iso">Phối Cảnh 3D</button>
                    <button type="button" class="mayhen_wedding_3d_preset_btn" data-hall3d-cam="aisle">Góc Cổng Hoa</button>
                    <button type="button" class="mayhen_wedding_3d_preset_btn" data-hall3d-cam="top">Mặt Bằng Trên Cao</button>
                    <button type="button" class="mayhen_wedding_3d_preset_btn" data-hall3d-cam="auto">Tự Xoay 360°</button>
                </div>
                <div class="mayhen_wedding_hall3d_filters">
                    <input type="search" id="shareGuestFinderInput" class="mayhen_wedding_planner_input" placeholder="Nhập tên khách để tìm bàn ngay...">
                </div>
            </div>

            <div id="shareGuestFinderResult" class="mayhen_wedding_finder_result" hidden></div>

            <div class="mayhen_wedding_hall3d_workspace">
                <div class="mayhen_wedding_hall3d_canvas_box">
                    <canvas id="publicShareHall3DCanvas" class="mayhen_wedding_hall3d_canvas" aria-label="Sơ đồ sảnh tiệc cưới 3D"></canvas>
                </div>
                <aside class="mayhen_wedding_hall3d_sidebar">
                    <h3 class="mayhen_wedding_sidebar_heading">Danh Sách Bàn Tiệc ({{ count($floorplan['tables'] ?? []) }} bàn)</h3>
                    <div class="mayhen_wedding_public_tables_list" id="shareTablesDirectory">
                        @foreach (($floorplan['tables'] ?? []) as $idx => $tb)
                            <div class="mayhen_wedding_public_table_card" data-share-table-card="{{ $idx }}">
                                <div class="mayhen_wedding_public_table_head">
                                    <strong>{{ $tb['label'] ?? ('Bàn ' . ($idx + 1)) }}</strong>
                                    <span>{{ count($tb['guests'] ?? []) }} nhóm · tối đa {{ $tb['capacity'] ?? 10 }} ghế</span>
                                </div>
                                <div class="mayhen_wedding_public_table_guests">
                                    {{ ! empty($tb['guests']) ? implode(' · ', $tb['guests']) : 'Đang để trống / dự phòng' }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                </aside>
            </div>
        </section>

        {{-- 2. 3-SESSION WEDDING DAY TIMELINE --}}
        <section class="mayhen_wedding_planner_card">
            <h2 class="mayhen_wedding_planner_card_title">Kịch Bản Điều Phối Ngày Cưới 3 Buổi</h2>
            <p class="mayhen_wedding_planner_card_sub">Lịch trình thống nhất cho Gia đình hai họ, Phù dâu – Phù rể, Ekip quay chụp, MC và Trung tâm tiệc cưới.</p>

            <div class="mayhen_wedding_sessions_stack">
                @foreach ($groupedTimeline as $groupTitle => $slots)
                    <div class="mayhen_wedding_session_block">
                        <h3 class="mayhen_wedding_session_title">{{ $groupTitle }}</h3>
                        @foreach ($slots as $ti)
                            <div class="mayhen_wedding_timeline_item">
                                <div class="mayhen_wedding_timeline_time">{{ $ti['start_time'] }} – {{ $ti['end_time'] }}</div>
                                <div class="mayhen_wedding_timeline_content">
                                    <strong>{{ $ti['title'] }}</strong>
                                    <div class="mayhen_wedding_table_sub">
                                        Địa điểm: {{ $ti['location'] ?: 'Theo lịch đoàn' }} · Phụ trách: {{ $ti['assignee'] ?: 'Gia đình & Ekip' }}
                                    </div>
                                    @if (! empty($ti['notes']))
                                        <div class="mayhen_wedding_timeline_note">{{ $ti['notes'] }}</div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </section>

        {{-- 3. DAY-OF CREW CONTACTS --}}
        <section class="mayhen_wedding_planner_card">
            <h2 class="mayhen_wedding_planner_card_title">Danh Bạ Đầu Mối Phụ Trách Trong Ngày Lễ</h2>
            <p class="mayhen_wedding_planner_card_sub">Chạm trực tiếp vào số điện thoại để gọi nhanh khi cần phối hợp trong ngày cưới.</p>

            <div class="mayhen_wedding_crew_grid">
                @foreach (($activeCrew !== [] ? $activeCrew : $crewRoles) as $cr)
                    <div class="mayhen_wedding_crew_card">
                        <strong class="mayhen_wedding_crew_public_role">{{ $cr['role_label'] }}</strong>
                        <div class="mayhen_wedding_crew_public_person">
                            <span>{{ $cr['assignee_name'] ?: 'Chưa điền tên' }}</span>
                            @if (! empty($cr['phone']))
                                <a href="tel:{{ $cr['phone'] }}" class="mayhen_wedding_call_pill">Gọi {{ $cr['phone'] }}</a>
                            @endif
                        </div>
                        @if (! empty($cr['note']))
                            <p class="mayhen_wedding_task_note">{{ $cr['note'] }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/wedding-journey.js') }}"></script>
@endpush
