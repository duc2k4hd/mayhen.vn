@extends('client.layouts.master')

@section('title', $project->title . ' — Studio Kế Hoạch Cưới 3D')
@section('meta_robots', 'noindex, nofollow')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/wedding-journey.css') }}">
@endpush

@php
    $todayVn = \Carbon\Carbon::now('Asia/Ho_Chi_Minh')->startOfDay();
    $totalTasks = $project->tasks->count();
    $doneTasks = $project->tasks->where('status', 'done')->count();
    $overdueTasks = $project->tasks->filter(fn ($t) => $t->status !== 'done' && $t->due_date && $t->due_date->lt($todayVn))->count();
    $progressPct = $totalTasks > 0 ? (int) round(($doneTasks / $totalTasks) * 100) : 0;
    $coupleMonogram = trim(($project->groom_name ?: 'Chú rể') . ' ♥ ' . ($project->bride_name ?: 'Cô dâu'));
    $regionLabel = match ($project->region_style) {
        'trung' => 'Nghi lễ Miền Trung',
        'nam' => 'Nghi lễ Miền Nam',
        default => 'Nghi lễ Miền Bắc',
    };
@endphp

@section('content')
<div class="mayhen_wedding_planner_page"
     data-wedding-page="workspace"
     data-project-slug="{{ $project->slug }}"
     data-couple-title="{{ $coupleMonogram }}"
     data-revision="{{ $project->updated_at?->timestamp ?? 0 }}"
     data-poll-url="{{ route('wedding.workspace.poll', ['slug' => $project->slug]) }}"
     data-update-project-url="{{ route('wedding.workspace.update', ['slug' => $project->slug]) }}"
     data-sharing-url="{{ route('wedding.workspace.sharing.update', ['slug' => $project->slug]) }}"
     data-sync-invitation-url="{{ route('wedding.workspace.sync_invitation', ['slug' => $project->slug]) }}"
     data-enrich-tasks-url="{{ route('wedding.workspace.tasks.enrich', ['slug' => $project->slug]) }}"
     data-floorplan-url="{{ route('wedding.workspace.floorplan.save', ['slug' => $project->slug]) }}"
     data-autoseat-url="{{ route('wedding.workspace.floorplan.auto_seat', ['slug' => $project->slug]) }}"
     data-guests-url="{{ route('wedding.workspace.guests.save', ['slug' => $project->slug]) }}"
     data-seed-timeline-url="{{ route('wedding.workspace.timeline.seed_3_sessions', ['slug' => $project->slug]) }}"
     data-crew-url="{{ route('wedding.workspace.crew.save', ['slug' => $project->slug]) }}"
     data-script-url="{{ route('wedding.api.generate_script') }}"
     data-floorplan="{{ json_encode($floorplan, JSON_UNESCAPED_UNICODE) }}"
     data-guests-pool="{{ json_encode($guestsPool, JSON_UNESCAPED_UNICODE) }}">
    <div class="mayhen_wedding_planner_container">
        {{-- COMMAND HEADER: Couple Monogram + Lunar Almanac + Co-Planning Bar + Dual Sharing --}}
        <header class="mayhen_wedding_ws_header">
            <div class="mayhen_wedding_ws_header_top">
                <div class="mayhen_wedding_ws_identity">
                    <div class="mayhen_wedding_ws_badges">
                        <span class="mayhen_wedding_ws_tag">{{ $regionLabel }}</span>
                        @if ($project->coPlanner)
                            <span class="mayhen_wedding_ws_tag mayhen_wedding_ws_tag--paired">
                                ♥ Đang cùng lên kế hoạch: {{ $project->user?->name }} &amp; {{ $project->coPlanner->name }}
                            </span>
                        @else
                            <span class="mayhen_wedding_ws_tag mayhen_wedding_ws_tag--solo">Chưa ghép đôi tài khoản người thương</span>
                        @endif
                        <span class="mayhen_wedding_ws_live_actor" id="wsLastActorBadge">
                            @if ($project->last_updated_by_name)
                                Cập nhật gần nhất: {{ $project->last_updated_by_name }}
                            @endif
                        </span>
                    </div>
                    <h1 class="mayhen_wedding_planner_h1">{{ $project->title }}</h1>
                    <div class="mayhen_wedding_ws_date_strip">
                        <span>
                            <strong>Dương lịch:</strong>
                            {{ $project->wedding_date ? $project->wedding_date->format('d/m/Y') : 'Chưa chốt ngày cưới' }}
                        </span>
                        @if ($lunarMeta)
                            <span class="mayhen_wedding_ws_lunar_pill">
                                Âm lịch: {{ $lunarMeta['lunar']['day'] ?? '' }}/{{ $lunarMeta['lunar']['month'] ?? '' }} ÂL ({{ $lunarMeta['can_chi_day'] ?? '' }} · {{ $lunarMeta['day_quality']['label'] ?? 'Cát nhật' }})
                            </span>
                        @endif
                        @if ($daysLeft !== null)
                            <span class="mayhen_wedding_ws_countdown_pill">
                                {{ $daysLeft > 0 ? "Còn {$daysLeft} ngày đến lễ cưới" : ($daysLeft === 0 ? 'Hôm nay là Ngày Trọng Đại!' : 'Đã hoàn thành ngày lễ') }}
                            </span>
                        @endif
                    </div>
                </div>

                <div class="mayhen_wedding_ws_actions">
                    <button type="button" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--crimson" data-open-modal="wsShareModal">
                        ♥ Mời Người Thương &amp; Chia Sẻ 3D
                    </button>
                    <button type="button" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--outline" data-open-modal="wsSettingsModal">
                        Chỉnh Khung Đám Cưới
                    </button>
                    <a href="{{ route('wedding.workspace.export_ics', ['slug' => $project->slug]) }}" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--outline">
                        Lưu Lịch Điện Thoại (.ICS)
                    </a>
                </div>
            </div>

            {{-- INVITATION SYNC BAR --}}
            <div class="mayhen_wedding_ws_sync_bar">
                <div class="mayhen_wedding_ws_sync_info">
                    <strong>Đồng bộ 1 chạm với Thiệp Cưới Online Mây Hẹn:</strong>
                    <span>Tự kéo khách đã xác nhận RSVP &amp; tiền mừng QR vào thẳng Sảnh Tiệc 3D mà không cần nhập lại.</span>
                </div>
                <div class="mayhen_wedding_ws_sync_controls">
                    @if ($userInvitations->isNotEmpty())
                        <select id="wsSyncInvitationSelect" class="mayhen_wedding_planner_select mayhen_wedding_planner_select--compact" aria-label="Chọn thiệp cưới để đồng bộ">
                            @foreach ($userInvitations as $inv)
                                <option value="{{ $inv->id }}" {{ (int) $project->invitation_id === (int) $inv->id ? 'selected' : '' }}>
                                    {{ $inv->title ?: ('Thiệp #' . $inv->slug) }}
                                </option>
                            @endforeach
                        </select>
                        <button type="button" id="wsSyncInvitationBtn" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--primary mayhen_wedding_planner_btn--sm">
                            Đồng Bộ RSVP &amp; Xếp Bàn 3D
                        </button>
                    @else
                        <a href="{{ route('templates.index') }}" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--primary mayhen_wedding_planner_btn--sm">
                            + Tạo Thiệp Cưới Để Đồng Bộ Khách
                        </a>
                    @endif
                    <a href="{{ route('wedding.tutorial') }}" class="mayhen_wedding_planner_pill">Xem Hướng Dẫn Từng Bước</a>
                    <a href="{{ route('wedding.workspace.index') }}" class="mayhen_wedding_planner_pill">Tất Cả Hồ Sơ</a>
                </div>
            </div>

            {{-- Live Partner Update Notification Banner --}}
            <div id="wsPartnerLiveNotice" class="mayhen_wedding_ws_live_banner" hidden>
                <span id="wsPartnerLiveText">Người thương vừa cập nhật kế hoạch cưới.</span>
                <button type="button" id="wsPartnerReloadBtn" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--primary mayhen_wedding_planner_btn--sm">Làm mới ngay</button>
            </div>
        </header>

        {{-- 5 KPI CARDS --}}
        <section class="mayhen_wedding_ws_kpi_grid" aria-label="Chỉ số tổng quan kế hoạch cưới">
            <div class="mayhen_wedding_budget_kpi">
                <div class="mayhen_wedding_budget_kpi_label">Tiến độ chuẩn bị</div>
                <div class="mayhen_wedding_budget_kpi_value mayhen_wedding_budget_kpi_value--jade" id="kpiTaskCount">
                    {{ $doneTasks }}/{{ $totalTasks }} việc ({{ $progressPct }}%)
                </div>
                <div class="mayhen_wedding_progress_track">
                    <span class="mayhen_wedding_progress_fill" id="kpiTaskBar" data-progress-width="{{ $progressPct }}"></span>
                </div>
                @if ($overdueTasks > 0)
                    <div class="mayhen_wedding_kpi_sub mayhen_wedding_kpi_sub--danger" id="kpiOverdueHint">{{ $overdueTasks }} việc quá hạn cần ưu tiên</div>
                @else
                    <div class="mayhen_wedding_kpi_sub" id="kpiOverdueHint">Đúng tiến độ, không có việc trễ hạn</div>
                @endif
            </div>

            <div class="mayhen_wedding_budget_kpi">
                <div class="mayhen_wedding_budget_kpi_label">Ngân sách mục tiêu</div>
                <div class="mayhen_wedding_budget_kpi_value">{{ number_format((int) $project->budget_total_vnd, 0, ',', '.') }} ₫</div>
                <div class="mayhen_wedding_kpi_sub">Đã chốt HĐ: <strong id="kpiCommittedVnd">{{ number_format($budgetSummary['total_committed_vnd'], 0, ',', '.') }} ₫</strong></div>
            </div>

            <div class="mayhen_wedding_budget_kpi">
                <div class="mayhen_wedding_budget_kpi_label">Đã thanh toán / Còn trả</div>
                <div class="mayhen_wedding_budget_kpi_value mayhen_wedding_budget_kpi_value--crimson" id="kpiOutstandingVnd">
                    {{ number_format($budgetSummary['total_outstanding_vnd'], 0, ',', '.') }} ₫
                </div>
                <div class="mayhen_wedding_kpi_sub">Đã trả (gồm cọc): <strong id="kpiPaidVnd">{{ number_format($budgetSummary['total_paid_vnd'], 0, ',', '.') }} ₫</strong></div>
            </div>

            <div class="mayhen_wedding_budget_kpi">
                <div class="mayhen_wedding_budget_kpi_label">Sổ tiền mừng &amp; Vàng cưới</div>
                <div class="mayhen_wedding_budget_kpi_value mayhen_wedding_budget_kpi_value--jade" id="kpiGiftTotalVnd">
                    {{ number_format($giftSummary['total_vnd'], 0, ',', '.') }} ₫
                </div>
                <div class="mayhen_wedding_kpi_sub" id="kpiGiftSub">
                    {{ $giftSummary['count'] }} khách mừng · {{ number_format($giftSummary['total_gold_chi'], 1, ',', '.') }} chỉ vàng
                </div>
            </div>

            <div class="mayhen_wedding_budget_kpi">
                <div class="mayhen_wedding_budget_kpi_label">Sơ đồ Sảnh Tiệc 3D</div>
                <div class="mayhen_wedding_budget_kpi_value" id="kpiSeatingRatio">
                    {{ $floorplanValidation['total_assigned'] }}/{{ $floorplanValidation['total_capacity'] }} ghế
                </div>
                <div class="mayhen_wedding_kpi_sub" id="kpiTablesSub">
                    {{ $floorplanValidation['total_tables'] }} bàn tiệc · Mục tiêu {{ $project->guest_target }} khách
                </div>
            </div>
        </section>

        {{-- STICKY RESPONSIVE WORKSPACE TABS --}}
        <nav class="mayhen_wedding_planner_tabs" role="tablist" aria-label="Các phân hệ lập kế hoạch cưới">
            <button type="button" class="mayhen_wedding_planner_tab_btn is-active" data-tab-target="hall3d">1. Sảnh Tiệc 3D &amp; Xếp Bàn</button>
            <button type="button" class="mayhen_wedding_planner_tab_btn" data-tab-target="checklist">2. Checklist 6 Giai Đoạn (<span id="tabChecklistCount">{{ $totalTasks }}</span>)</button>
            <button type="button" class="mayhen_wedding_planner_tab_btn" data-tab-target="budget">3. Ngân Sách Hai Họ</button>
            <button type="button" class="mayhen_wedding_planner_tab_btn" data-tab-target="gifts">4. Sổ Tiền Mừng &amp; Thu–Chi</button>
            <button type="button" class="mayhen_wedding_planner_tab_btn" data-tab-target="timeline">5. Kịch Bản 3 Buổi &amp; Đầu Mối</button>
            <button type="button" class="mayhen_wedding_planner_tab_btn" data-tab-target="vendors">6. Nhà Cung Cấp ({{ $project->vendors->count() }})</button>
            <button type="button" class="mayhen_wedding_planner_tab_btn" data-tab-target="ai">7. AI Concierge &amp; Phát Biểu</button>
        </nav>

        {{-- =====================================================================
             TAB 1: INTERACTIVE 3D BANQUET HALL & SMART AUTO-SEATING STUDIO
             ===================================================================== --}}
        <section class="mayhen_wedding_planner_card mayhen_wedding_planner_tab_panel is-active" data-tab-panel="hall3d">
            <div class="mayhen_wedding_section_head">
                <div>
                    <h2 class="mayhen_wedding_planner_card_title">Mô Hình Sảnh Tiệc Cưới 3D &amp; Tự Xếp Bàn Thông Minh</h2>
                    <p class="mayhen_wedding_planner_card_sub">Xoay 360°, phóng to, chọn 4 concept màu cưới, chạm trực tiếp vào bàn 3D để xếp khách và xuất bản vẽ gửi nhà hàng.</p>
                </div>
                <div class="mayhen_wedding_btn_row">
                    <button type="button" id="autoSeatSmartBtn" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--crimson mayhen_wedding_planner_btn--sm">
                        ✦ Mây Tự Xếp Bàn Thông Minh
                    </button>
                    <button type="button" id="addFloorTableBtn" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--outline mayhen_wedding_planner_btn--sm">
                        + Thêm Bàn Mới
                    </button>
                    <button type="button" id="saveFloorPlanBtn" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--primary mayhen_wedding_planner_btn--sm">
                        Lưu Sơ Đồ 3D
                    </button>
                    <button type="button" id="exportHall3DPngBtn" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--outline mayhen_wedding_planner_btn--sm">
                        Xuất Ảnh 3D PNG
                    </button>
                </div>
            </div>

            {{-- 3D Controls Bar: Theme + Camera Presets + Guest Search --}}
            <div class="mayhen_wedding_hall3d_bar">
                <div class="mayhen_wedding_hall3d_presets">
                    <button type="button" class="mayhen_wedding_3d_preset_btn is-active" data-hall3d-cam="iso">Phối Cảnh 3D</button>
                    <button type="button" class="mayhen_wedding_3d_preset_btn" data-hall3d-cam="aisle">Góc Bước Vào Cổng Hoa</button>
                    <button type="button" class="mayhen_wedding_3d_preset_btn" data-hall3d-cam="stage">Nhìn Từ Sân Khấu</button>
                    <button type="button" class="mayhen_wedding_3d_preset_btn" data-hall3d-cam="top">Mặt Bằng Trên Cao</button>
                    <button type="button" class="mayhen_wedding_3d_preset_btn" data-hall3d-cam="auto">Tự Xoay 360°</button>
                </div>

                <div class="mayhen_wedding_hall3d_filters">
                    <select id="hall3DThemeSelect" class="mayhen_wedding_planner_select mayhen_wedding_planner_select--compact" aria-label="Concept màu sảnh 3D">
                        @foreach ($hallThemes as $tk => $tl)
                            <option value="{{ $tk }}" {{ ($floorplan['theme'] ?? 'royal_champagne') === $tk ? 'selected' : '' }}>
                                Concept: {{ $tl }}
                            </option>
                        @endforeach
                    </select>
                    <input type="search" id="hall3DGuestSearch" class="mayhen_wedding_planner_input mayhen_wedding_planner_input--compact" placeholder="Tìm tên khách trên sảnh 3D...">
                </div>
            </div>

            {{-- Group Color Legend --}}
            <div class="mayhen_wedding_legend_strip">
                @foreach ($tableGroups as $gk => $gm)
                    <span class="mayhen_wedding_legend_item" data-group-dot="{{ $gk }}">
                        <i class="mayhen_wedding_legend_dot mayhen_wedding_legend_dot--{{ $gk }}"></i>
                        {{ $gm['label'] }}
                    </span>
                @endforeach
                <span class="mayhen_wedding_legend_hint">Mẹo: Kéo để xoay 3D · Lăn chuột / chụm 2 ngón để zoom · Chạm vào bàn để sửa khách</span>
            </div>

            {{-- Split 3D Stage + Right Inspector --}}
            <div class="mayhen_wedding_hall3d_workspace">
                <div class="mayhen_wedding_hall3d_canvas_box">
                    <canvas id="workspaceHall3DCanvas" class="mayhen_wedding_hall3d_canvas" aria-label="Mô hình sảnh tiệc cưới 3D tương tác"></canvas>
                </div>

                <aside class="mayhen_wedding_hall3d_sidebar">
                    <div class="mayhen_wedding_sidebar_tabs">
                        <button type="button" class="mayhen_wedding_sidebar_tab is-active" data-side-tab="table">Bàn Đang Chọn</button>
                        <button type="button" class="mayhen_wedding_sidebar_tab" data-side-tab="pool">Danh Sách Khách Chờ (<span id="poolGuestCount">{{ count($guestsPool) }}</span>)</button>
                        <button type="button" class="mayhen_wedding_sidebar_tab" data-side-tab="2d">Kéo Thả 2D</button>
                    </div>

                    <div class="mayhen_wedding_sidebar_panel is-active" data-side-panel="table">
                        <div id="selectedTableEditor"></div>
                    </div>

                    <div class="mayhen_wedding_sidebar_panel" data-side-panel="pool">
                        <form id="quickAddPoolGuestForm" class="mayhen_wedding_pool_form">
                            <input type="text" id="poolGuestName" class="mayhen_wedding_planner_input mayhen_wedding_planner_input--compact" placeholder="Tên khách / hộ gia đình *" required>
                            <div class="mayhen_wedding_planner_row_2">
                                <select id="poolGuestSide" class="mayhen_wedding_planner_select mayhen_wedding_planner_select--compact">
                                    <option value="groom">Nhà Trai</option>
                                    <option value="bride">Nhà Gái</option>
                                    <option value="joint">Khách Chung</option>
                                </select>
                                <select id="poolGuestGroup" class="mayhen_wedding_planner_select mayhen_wedding_planner_select--compact">
                                    @foreach ($tableGroups as $gk => $gm)
                                        @if ($gk !== 'reserve')
                                            <option value="{{ $gk }}">{{ $gm['label'] }}</option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                            <div class="mayhen_wedding_pool_form_foot">
                                <label class="mayhen_wedding_inline_num">
                                    Số ghế:
                                    <input type="number" id="poolGuestSeats" min="1" max="12" value="1" class="mayhen_wedding_planner_input mayhen_wedding_planner_input--compact">
                                </label>
                                <button type="submit" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--primary mayhen_wedding_planner_btn--sm">+ Thêm Khách</button>
                            </div>
                        </form>
                        <div id="guestsPoolList" class="mayhen_wedding_pool_list"></div>
                    </div>

                    <div class="mayhen_wedding_sidebar_panel" data-side-panel="2d">
                        <p class="mayhen_wedding_helper_note">Kéo trực tiếp hình tròn bàn để đổi vị trí mặt bằng — mô hình 3D bên trái cập nhật tức thì.</p>
                        <div class="mayhen_wedding_seating_mini_wrap">
                            <svg id="weddingFloorPlanSvg" class="mayhen_wedding_seating_svg" viewBox="0 0 960 620" aria-label="Mặt bằng kéo thả bàn 2D"></svg>
                        </div>
                        <button type="button" id="exportFloorPngBtn" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--outline mayhen_wedding_planner_btn--sm mayhen_wedding_w_full">
                            Tải Sơ Đồ Phẳng 2D (.PNG)
                        </button>
                    </div>
                </aside>
            </div>

            <div id="floorPlanIssues" class="mayhen_wedding_issues_stack">
                @foreach ($floorplanValidation['issues'] as $iss)
                    <div class="mayhen_wedding_budget_alert mayhen_wedding_budget_alert--warn">{{ $iss['message'] }}</div>
                @endforeach
            </div>
        </section>

        {{-- =====================================================================
             TAB 2: 6-STAGE VIETNAMESE CULTURAL CHECKLIST (ZERO-RELOAD)
             ===================================================================== --}}
        <section class="mayhen_wedding_planner_card mayhen_wedding_planner_tab_panel" data-tab-panel="checklist">
            <div class="mayhen_wedding_section_head">
                <div>
                    <h2 class="mayhen_wedding_planner_card_title">Checklist Chuẩn Bị Đám Cưới 6 Giai Đoạn ({{ $regionLabel }})</h2>
                    <p class="mayhen_wedding_planner_card_sub">Tự động tính hạn hoàn thành từ ngày cưới thực tế, đánh dấu đỏ việc trễ hạn và đồng bộ tức thì giữa Cô dâu &amp; Chú rể.</p>
                </div>
                <div class="mayhen_wedding_btn_row">
                    @if ($totalTasks < 30)
                        <button type="button" id="enrichStandardTasksBtn" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--crimson mayhen_wedding_planner_btn--sm">
                            + Nạp Đủ 35 Đầu Việc Chuẩn Việt Nam
                        </button>
                    @endif
                    <a href="{{ route('wedding.workspace.export_ics', ['slug' => $project->slug]) }}" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--outline mayhen_wedding_planner_btn--sm">
                        Xuất Lịch Nhắc Việc (.ICS)
                    </a>
                </div>
            </div>

            {{-- Filter Strip --}}
            <div class="mayhen_wedding_filter_bar">
                <input type="search" id="taskSearchInput" class="mayhen_wedding_planner_input mayhen_wedding_planner_input--compact" placeholder="Tìm đầu việc hoặc người phụ trách...">
                <select id="taskPhaseFilter" class="mayhen_wedding_planner_select mayhen_wedding_planner_select--compact" aria-label="Lọc theo giai đoạn">
                    <option value="all">Tất cả giai đoạn</option>
                    @foreach (array_keys($phases) as $pName)
                        <option value="{{ $pName }}">{{ $pName }}</option>
                    @endforeach
                </select>
                <select id="taskStatusFilter" class="mayhen_wedding_planner_select mayhen_wedding_planner_select--compact" aria-label="Lọc theo trạng thái">
                    <option value="all">Mọi trạng thái</option>
                    <option value="pending_only">Chưa hoàn thành</option>
                    <option value="overdue">Quá hạn (Cần gấp)</option>
                    <option value="done">Đã hoàn tất</option>
                </select>
            </div>

            {{-- Add Task Form --}}
            <form id="addTaskForm" action="{{ route('wedding.workspace.tasks.store', ['slug' => $project->slug]) }}" class="mayhen_wedding_inline_form_5">
                <div class="mayhen_wedding_planner_field">
                    <label class="mayhen_wedding_planner_label">Tên đầu việc mới *</label>
                    <input name="title" type="text" required placeholder="VD: Đặt tráp ăn hỏi & lì xì bê tráp" class="mayhen_wedding_planner_input">
                </div>
                <div class="mayhen_wedding_planner_field">
                    <label class="mayhen_wedding_planner_label">Giai đoạn</label>
                    <select name="phase" class="mayhen_wedding_planner_select">
                        @foreach (array_keys($phases) as $pName)
                            <option value="{{ $pName }}">{{ $pName }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mayhen_wedding_planner_field">
                    <label class="mayhen_wedding_planner_label">Người phụ trách</label>
                    <select name="assignee" class="mayhen_wedding_planner_select">
                        <option value="Cô dâu & Chú rể">Cô dâu &amp; Chú rể</option>
                        <option value="Cô dâu">Cô dâu</option>
                        <option value="Chú rể">Chú rể</option>
                        <option value="Nhà trai">Nhà trai</option>
                        <option value="Nhà gái">Nhà gái</option>
                        <option value="Hai gia đình">Hai gia đình</option>
                        <option value="Phù dâu & Phù rể">Phù dâu &amp; Phù rể</option>
                    </select>
                </div>
                <div class="mayhen_wedding_planner_field">
                    <label class="mayhen_wedding_planner_label">Hạn hoàn thành</label>
                    <input name="due_date" type="date" class="mayhen_wedding_planner_input">
                </div>
                <button type="submit" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--primary">+ Thêm Việc</button>
            </form>

            {{-- Responsive Task Cards Grouped List --}}
            <div class="mayhen_wedding_task_list" id="workspaceTaskList">
                @foreach ($project->tasks as $t)
                    @php
                        $isDone = $t->status === 'done';
                        $isOverdue = ! $isDone && $t->due_date && $t->due_date->lt($todayVn);
                    @endphp
                    <article class="mayhen_wedding_task_row {{ $isDone ? 'is-done' : '' }} {{ $isOverdue ? 'is-overdue' : '' }}"
                             data-task-row
                             data-task-id="{{ $t->id }}"
                             data-phase="{{ $t->phase }}"
                             data-status="{{ $t->status }}"
                             data-overdue="{{ $isOverdue ? '1' : '0' }}"
                             data-search="{{ mb_strtolower($t->title . ' ' . $t->assignee . ' ' . $t->notes, 'UTF-8') }}">
                        <label class="mayhen_wedding_task_check_wrap" aria-label="Đánh dấu hoàn thành {{ $t->title }}">
                            <input type="checkbox"
                                   class="mayhen_wedding_task_checkbox"
                                   {{ $isDone ? 'checked' : '' }}
                                   data-task-toggle-url="{{ route('wedding.workspace.tasks.update', ['slug' => $project->slug, 'taskId' => $t->id]) }}">
                        </label>
                        <div class="mayhen_wedding_task_body">
                            <div class="mayhen_wedding_task_meta_top">
                                <span class="mayhen_wedding_task_phase_tag">{{ $t->phase }}</span>
                                @if ($isOverdue)
                                    <span class="mayhen_wedding_task_overdue_badge">Quá hạn · {{ $t->due_date->format('d/m/Y') }}</span>
                                @elseif ($t->due_date)
                                    <span class="mayhen_wedding_task_due_badge">Hạn: {{ $t->due_date->format('d/m/Y') }}</span>
                                @endif
                                @if ($t->priority === 'high')
                                    <span class="mayhen_wedding_task_prio_badge">Quan trọng</span>
                                @endif
                            </div>
                            <h3 class="mayhen_wedding_task_title">{{ $t->title }}</h3>
                            @if ($t->notes)
                                <p class="mayhen_wedding_task_note">{{ $t->notes }}</p>
                            @endif
                        </div>
                        <div class="mayhen_wedding_task_controls">
                            <span class="mayhen_wedding_task_assignee">{{ $t->assignee ?: 'Cặp đôi' }}</span>
                            <select class="mayhen_wedding_planner_select mayhen_wedding_planner_select--compact"
                                    aria-label="Trạng thái công việc"
                                    data-task-status-url="{{ route('wedding.workspace.tasks.update', ['slug' => $project->slug, 'taskId' => $t->id]) }}">
                                <option value="todo" {{ $t->status === 'todo' ? 'selected' : '' }}>Chưa làm</option>
                                <option value="in_progress" {{ $t->status === 'in_progress' ? 'selected' : '' }}>Đang làm</option>
                                <option value="done" {{ $t->status === 'done' ? 'selected' : '' }}>Hoàn tất</option>
                            </select>
                            <button type="button"
                                    class="mayhen_wedding_icon_del_btn"
                                    title="Xóa đầu việc"
                                    aria-label="Xóa đầu việc"
                                    data-delete-task-url="{{ route('wedding.workspace.tasks.destroy', ['slug' => $project->slug, 'taskId' => $t->id]) }}">×</button>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        {{-- =====================================================================
             TAB 3: FAMILY-SPLIT BUDGET VND (CHỐNG TÍNH TRÙNG TIỀN CỌC)
             ===================================================================== --}}
        <section class="mayhen_wedding_planner_card mayhen_wedding_planner_tab_panel" data-tab-panel="budget">
            <div class="mayhen_wedding_section_head">
                <div>
                    <h2 class="mayhen_wedding_planner_card_title">Phân Bổ Ngân Sách Theo Hai Họ &amp; Cặp Đôi (Số Nguyên VND)</h2>
                    <p class="mayhen_wedding_planner_card_sub">Phân định rõ khoản chi Nhà Trai – Nhà Gái – Hai vợ chồng. Tiền cọc nằm trong cột <em>Đã trả</em> và không bao giờ cộng trùng vào <em>Hợp đồng chốt</em>.</p>
                </div>
                <a href="{{ route('wedding.workspace.expenses.export_csv', ['slug' => $project->slug]) }}" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--outline mayhen_wedding_planner_btn--sm">
                    Xuất Bảng Ngân Sách (.CSV)
                </a>
            </div>

            {{-- Family Side Breakdown Strip --}}
            <div class="mayhen_wedding_planner_grid_3">
                <div class="mayhen_wedding_side_card">
                    <span>Hai vợ chồng tự chi</span>
                    <strong id="payerCoupleVnd">{{ number_format($budgetSummary['by_payer_vnd']['couple'] ?? 0, 0, ',', '.') }} ₫</strong>
                </div>
                <div class="mayhen_wedding_side_card mayhen_wedding_side_card--groom">
                    <span>Phần Nhà Trai phụ trách</span>
                    <strong id="payerGroomVnd">{{ number_format($budgetSummary['by_payer_vnd']['groom_family'] ?? 0, 0, ',', '.') }} ₫</strong>
                </div>
                <div class="mayhen_wedding_side_card mayhen_wedding_side_card--bride">
                    <span>Phần Nhà Gái phụ trách</span>
                    <strong id="payerBrideVnd">{{ number_format($budgetSummary['by_payer_vnd']['bride_family'] ?? 0, 0, ',', '.') }} ₫</strong>
                </div>
            </div>

            @if ($budgetSummary['is_over_budget'])
                <div class="mayhen_wedding_budget_alert mayhen_wedding_budget_alert--warn">
                    Cảnh báo vượt ngân sách mục tiêu: <strong>+{{ number_format($budgetSummary['over_budget_vnd'], 0, ',', '.') }} ₫</strong>. Hãy rà soát lại các khoản chưa ký hợp đồng.
                </div>
            @endif

            <form id="addExpenseForm" action="{{ route('wedding.workspace.expenses.store', ['slug' => $project->slug]) }}" class="mayhen_wedding_inline_form_6">
                <div class="mayhen_wedding_planner_field">
                    <label class="mayhen_wedding_planner_label">Nhóm hạng mục</label>
                    <select name="category" class="mayhen_wedding_planner_select">
                        @foreach ($categories as $ck => $cm)
                            <option value="{{ $ck }}">{{ $cm['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mayhen_wedding_planner_field">
                    <label class="mayhen_wedding_planner_label">Khoản chi *</label>
                    <input name="title" type="text" required placeholder="VD: Đặt cọc sảnh tiệc White Palace" class="mayhen_wedding_planner_input">
                </div>
                <div class="mayhen_wedding_planner_field">
                    <label class="mayhen_wedding_planner_label">Bên chi trả</label>
                    <select name="payer_side" class="mayhen_wedding_planner_select">
                        <option value="couple">Hai vợ chồng</option>
                        <option value="groom_family">Nhà trai</option>
                        <option value="bride_family">Nhà gái</option>
                    </select>
                </div>
                <div class="mayhen_wedding_planner_field">
                    <label class="mayhen_wedding_planner_label">Hợp đồng chốt (₫)</label>
                    <input name="committed_vnd" type="number" min="0" step="100000" value="0" class="mayhen_wedding_planner_input">
                </div>
                <div class="mayhen_wedding_planner_field">
                    <label class="mayhen_wedding_planner_label">Đã cọc / Đã trả (₫)</label>
                    <input name="paid_vnd" type="number" min="0" step="100000" value="0" class="mayhen_wedding_planner_input">
                </div>
                <button type="submit" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--primary">+ Lưu Khoản Chi</button>
            </form>

            <div class="mayhen_wedding_date_compare_table_wrap">
                <table class="mayhen_wedding_date_compare_table" id="budgetExpenseTable">
                    <thead>
                        <tr>
                            <th>Khoản chi</th>
                            <th>Bên chi</th>
                            <th>Dự trù (₫)</th>
                            <th>Hợp đồng chốt (₫)</th>
                            <th>Đã thanh toán (₫)</th>
                            <th>Còn phải trả (₫)</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($budgetSummary['items'] as $exp)
                            @php
                                $payerLabel = match ($exp['payer_side'] ?? 'couple') {
                                    'groom_family' => 'Nhà trai',
                                    'bride_family' => 'Nhà gái',
                                    default => 'Hai vợ chồng',
                                };
                            @endphp
                            <tr data-expense-row="{{ $exp['id'] }}">
                                <td>
                                    <strong>{{ $exp['title'] }}</strong>
                                    <div class="mayhen_wedding_table_sub">{{ $categories[$exp['category']]['label'] ?? $exp['category'] }}</div>
                                </td>
                                <td>
                                    <select class="mayhen_wedding_planner_select mayhen_wedding_planner_select--compact"
                                            data-expense-field="payer_side"
                                            data-expense-update-url="{{ route('wedding.workspace.expenses.update', ['slug' => $project->slug, 'expenseId' => $exp['id']]) }}">
                                        <option value="couple" {{ ($exp['payer_side'] ?? 'couple') === 'couple' ? 'selected' : '' }}>Hai vợ chồng</option>
                                        <option value="groom_family" {{ ($exp['payer_side'] ?? '') === 'groom_family' ? 'selected' : '' }}>Nhà trai</option>
                                        <option value="bride_family" {{ ($exp['payer_side'] ?? '') === 'bride_family' ? 'selected' : '' }}>Nhà gái</option>
                                    </select>
                                </td>
                                <td>{{ number_format($exp['budgeted_vnd'], 0, ',', '.') }}</td>
                                <td>
                                    <input type="number" min="0" step="100000"
                                           class="mayhen_wedding_planner_input mayhen_wedding_planner_input--num"
                                           value="{{ $exp['committed_vnd'] }}"
                                           data-expense-field="committed_vnd"
                                           data-expense-update-url="{{ route('wedding.workspace.expenses.update', ['slug' => $project->slug, 'expenseId' => $exp['id']]) }}">
                                </td>
                                <td>
                                    <input type="number" min="0" step="100000"
                                           class="mayhen_wedding_planner_input mayhen_wedding_planner_input--num"
                                           value="{{ $exp['paid_vnd'] }}"
                                           data-expense-field="paid_vnd"
                                           data-expense-update-url="{{ route('wedding.workspace.expenses.update', ['slug' => $project->slug, 'expenseId' => $exp['id']]) }}">
                                </td>
                                <td class="mayhen_wedding_text_crimson" data-expense-outstanding>{{ number_format($exp['outstanding_vnd'], 0, ',', '.') }} ₫</td>
                                <td>
                                    <button type="button" class="mayhen_wedding_icon_del_btn"
                                            title="Xóa khoản chi"
                                            data-delete-url="{{ route('wedding.workspace.expenses.destroy', ['slug' => $project->slug, 'expenseId' => $exp['id']]) }}">×</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        {{-- =====================================================================
             TAB 4: PRIVATE GIFT MONEY LEDGER & NET RECONCILIATION (SỔ TIỀN MỪNG)
             ===================================================================== --}}
        <section class="mayhen_wedding_planner_card mayhen_wedding_planner_tab_panel" data-tab-panel="gifts">
            <div class="mayhen_wedding_section_head">
                <div>
                    <h2 class="mayhen_wedding_planner_card_title">Sổ Tiền Mừng, Vàng Cưới &amp; Đối Soát Thu – Chi Riêng Tư</h2>
                    <p class="mayhen_wedding_planner_card_sub">Bảo mật tuyệt đối chỉ hai vợ chồng xem được (không bao giờ hiển thị trên link chia sẻ công khai) — lưu rõ để đáp lễ chu đáo sau này.</p>
                </div>
                <a href="{{ route('wedding.workspace.gifts.export_csv', ['slug' => $project->slug]) }}" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--outline mayhen_wedding_planner_btn--sm">
                    Xuất Sổ Tiền Mừng (.CSV)
                </a>
            </div>

            {{-- Net Balance Reconciliation Banner --}}
            <div class="mayhen_wedding_planner_grid_4">
                <div class="mayhen_wedding_side_card mayhen_wedding_side_card--groom">
                    <span>Tiền mừng phía Nhà Trai</span>
                    <strong id="giftGroomVnd">{{ number_format($giftSummary['groom_vnd'], 0, ',', '.') }} ₫</strong>
                </div>
                <div class="mayhen_wedding_side_card mayhen_wedding_side_card--bride">
                    <span>Tiền mừng phía Nhà Gái</span>
                    <strong id="giftBrideVnd">{{ number_format($giftSummary['bride_vnd'], 0, ',', '.') }} ₫</strong>
                </div>
                <div class="mayhen_wedding_side_card">
                    <span>Vàng cưới tích lũy</span>
                    <strong id="giftGoldChi">{{ number_format($giftSummary['total_gold_chi'], 1, ',', '.') }} chỉ vàng</strong>
                </div>
                <div class="mayhen_wedding_side_card {{ $giftSummary['net_balance_vnd'] >= 0 ? 'mayhen_wedding_side_card--surplus' : 'mayhen_wedding_side_card--deficit' }}">
                    <span>Cân đối Thu (Mừng) – Chi (Cưới)</span>
                    <strong id="giftNetBalanceVnd">
                        {{ $giftSummary['net_balance_vnd'] >= 0 ? '+' : '' }}{{ number_format($giftSummary['net_balance_vnd'], 0, ',', '.') }} ₫
                    </strong>
                </div>
            </div>

            <form id="addGiftForm" action="{{ route('wedding.workspace.gifts.store', ['slug' => $project->slug]) }}" class="mayhen_wedding_inline_form_6">
                <div class="mayhen_wedding_planner_field">
                    <label class="mayhen_wedding_planner_label">Tên khách mừng *</label>
                    <input name="guest_name" type="text" required placeholder="VD: Bác Cả Minh / Anh Tuấn IT" class="mayhen_wedding_planner_input">
                </div>
                <div class="mayhen_wedding_planner_field">
                    <label class="mayhen_wedding_planner_label">Phía khách</label>
                    <select name="side" class="mayhen_wedding_planner_select">
                        <option value="groom">Khách Nhà Trai</option>
                        <option value="bride">Khách Nhà Gái</option>
                        <option value="joint">Khách Chung</option>
                    </select>
                </div>
                <div class="mayhen_wedding_planner_field">
                    <label class="mayhen_wedding_planner_label">Hình thức</label>
                    <select name="gift_type" class="mayhen_wedding_planner_select">
                        <option value="cash">Phong bì tiền mặt</option>
                        <option value="transfer">Chuyển khoản QR</option>
                        <option value="gold">Vàng cưới</option>
                    </select>
                </div>
                <div class="mayhen_wedding_planner_field">
                    <label class="mayhen_wedding_planner_label">Số tiền (VND)</label>
                    <input name="amount_vnd" type="number" min="0" step="100000" value="1000000" class="mayhen_wedding_planner_input">
                </div>
                <div class="mayhen_wedding_planner_field">
                    <label class="mayhen_wedding_planner_label">Vàng (chỉ) / Ghi chú đáp lễ</label>
                    <div class="mayhen_wedding_split_inputs">
                        <input name="gold_chi" type="number" min="0" step="0.5" value="0" placeholder="Chỉ" class="mayhen_wedding_planner_input" title="Số chỉ vàng">
                        <input name="reciprocation_note" type="text" placeholder="Ghi nhớ đáp lễ..." class="mayhen_wedding_planner_input">
                    </div>
                </div>
                <button type="submit" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--primary">+ Ghi Sổ Mừng</button>
            </form>

            <div class="mayhen_wedding_filter_bar">
                <input type="search" id="giftSearchInput" class="mayhen_wedding_planner_input mayhen_wedding_planner_input--compact" placeholder="Tìm nhanh tên khách mừng hoặc ghi chú đáp lễ...">
            </div>

            <div class="mayhen_wedding_date_compare_table_wrap">
                <table class="mayhen_wedding_date_compare_table" id="giftLedgerTable">
                    <thead>
                        <tr>
                            <th>Khách mừng</th>
                            <th>Phía</th>
                            <th>Số tiền mừng</th>
                            <th>Vàng cưới</th>
                            <th>Ghi chú nhớ đáp lễ</th>
                            <th>Đã cảm ơn</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($project->gifts as $g)
                            <tr data-gift-row="{{ $g->id }}" data-search="{{ mb_strtolower($g->guest_name . ' ' . $g->reciprocation_note, 'UTF-8') }}">
                                <td><strong>{{ $g->guest_name }}</strong></td>
                                <td>{{ $g->side === 'groom' ? 'Nhà trai' : ($g->side === 'bride' ? 'Nhà gái' : 'Khách chung') }}</td>
                                <td class="mayhen_wedding_text_jade"><strong>{{ number_format((int) $g->amount_vnd, 0, ',', '.') }} ₫</strong></td>
                                <td>{{ (float) $g->gold_chi > 0 ? number_format((float) $g->gold_chi, 1, ',', '.') . ' chỉ' : '—' }}</td>
                                <td>{{ $g->reciprocation_note ?: '—' }}</td>
                                <td>
                                    <input type="checkbox"
                                           {{ $g->thanked ? 'checked' : '' }}
                                           aria-label="Đã gửi lời cảm ơn {{ $g->guest_name }}"
                                           data-gift-thank-url="{{ route('wedding.workspace.gifts.update', ['slug' => $project->slug, 'giftId' => $g->id]) }}">
                                </td>
                                <td>
                                    <button type="button" class="mayhen_wedding_icon_del_btn"
                                            data-delete-url="{{ route('wedding.workspace.gifts.destroy', ['slug' => $project->slug, 'giftId' => $g->id]) }}">×</button>
                                </td>
                            </tr>
                        @empty
                            <tr id="giftEmptyRow"><td colspan="7" class="mayhen_wedding_empty_cell">Chưa có bản ghi tiền mừng nào. Bạn có thể ghi trực tiếp hoặc đồng bộ từ Thiệp Cưới Online Mây Hẹn.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- =====================================================================
             TAB 5: 3-SESSION WEDDING TIMELINE & 7 DAY-OF CREW ROLES
             ===================================================================== --}}
        <section class="mayhen_wedding_planner_card mayhen_wedding_planner_tab_panel" data-tab-panel="timeline">
            <div class="mayhen_wedding_section_head">
                <div>
                    <h2 class="mayhen_wedding_planner_card_title">Kịch Bản Ngày Cưới 3 Buổi &amp; Phân Công Đầu Mối Điều Phối</h2>
                    <p class="mayhen_wedding_planner_card_sub">Tự động cảnh báo thiếu đệm di chuyển &lt;15 phút, phân công rõ người giữ nhẫn – thùng tiền mừng – giữ giờ và chia sẻ link cho ekip.</p>
                </div>
                <div class="mayhen_wedding_btn_row">
                    @if ($project->timelineItems->count() < 7)
                        <button type="button" id="seed3SessionTimelineBtn" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--outline mayhen_wedding_planner_btn--sm">
                            + Nạp Mẫu Kịch Bản 3 Buổi
                        </button>
                    @endif
                    <a href="{{ $publicShareUrl }}" target="_blank" rel="noopener" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--crimson mayhen_wedding_planner_btn--sm">
                        Mở Bản Chia Sẻ &amp; In A4 Cho MC / Ekip ↗
                    </a>
                </div>
            </div>

            <div id="timelineConflictBox">
                @if ($timelineAnalysis['conflicts'] === [])
                    <div class="mayhen_wedding_budget_alert mayhen_wedding_budget_alert--info">Kịch bản 3 buổi hợp lệ — đảm bảo đủ thời gian di chuyển giữa Nhà Gái, Nhà Trai và Trung tâm Tiệc cưới.</div>
                @else
                    @foreach ($timelineAnalysis['conflicts'] as $cf)
                        <div class="mayhen_wedding_budget_alert mayhen_wedding_budget_alert--warn">{{ $cf['message'] }}</div>
                    @endforeach
                @endif
            </div>

            <form id="addTimelineForm" action="{{ route('wedding.workspace.timeline.store', ['slug' => $project->slug]) }}" class="mayhen_wedding_inline_form_6">
                <div class="mayhen_wedding_planner_field">
                    <label class="mayhen_wedding_planner_label">Buổi lễ</label>
                    <select name="event_group" class="mayhen_wedding_planner_select">
                        <option value="1. Buổi sáng — Lễ Vu Quy & Xin Dâu (Nhà Gái)">1. Sáng — Lễ Vu Quy (Nhà Gái)</option>
                        <option value="2. Buổi trưa — Rước Dâu & Lễ Tân Hôn (Nhà Trai)">2. Trưa — Rước Dâu &amp; Tân Hôn</option>
                        <option value="3. Tiệc Cưới Nhà Hàng — Đón Khách & Khai Tiệc">3. Tiệc Cưới Nhà Hàng</option>
                    </select>
                </div>
                <div class="mayhen_wedding_planner_field">
                    <label class="mayhen_wedding_planner_label">Hoạt động *</label>
                    <input name="title" type="text" required placeholder="VD: Chụp ảnh giao lưu Photobooth" class="mayhen_wedding_planner_input">
                </div>
                <div class="mayhen_wedding_planner_field">
                    <label class="mayhen_wedding_planner_label">Giờ bắt đầu</label>
                    <input name="start_time" type="time" value="17:30" required class="mayhen_wedding_planner_input">
                </div>
                <div class="mayhen_wedding_planner_field">
                    <label class="mayhen_wedding_planner_label">Giờ kết thúc</label>
                    <input name="end_time" type="time" value="18:15" required class="mayhen_wedding_planner_input">
                </div>
                <div class="mayhen_wedding_planner_field">
                    <label class="mayhen_wedding_planner_label">Địa điểm / Phụ trách</label>
                    <div class="mayhen_wedding_split_inputs">
                        <input name="location" type="text" placeholder="Địa điểm" class="mayhen_wedding_planner_input">
                        <input name="assignee" type="text" placeholder="Phụ trách" class="mayhen_wedding_planner_input">
                    </div>
                </div>
                <button type="submit" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--primary">+ Thêm Mốc</button>
            </form>

            @php
                $groupedTimeline = collect($timelineAnalysis['sorted_items'])->groupBy(fn ($i) => $i['event_group'] ?? 'Ngày Cưới Chính');
            @endphp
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
                                        Địa điểm: {{ $ti['location'] ?: 'Chưa ghi' }} · Phụ trách: {{ $ti['assignee'] ?: 'Cặp đôi' }}
                                    </div>
                                    @if (! empty($ti['notes']))
                                        <div class="mayhen_wedding_timeline_note">{{ $ti['notes'] }}</div>
                                    @endif
                                </div>
                                <button type="button" class="mayhen_wedding_icon_del_btn"
                                        data-delete-url="{{ route('wedding.workspace.timeline.destroy', ['slug' => $project->slug, 'itemId' => $ti['id']]) }}">×</button>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>

            {{-- DAY-OF CREW ROLES ASSIGNMENT --}}
            <div class="mayhen_wedding_crew_section">
                <div class="mayhen_wedding_section_head">
                    <div>
                        <h3 class="mayhen_wedding_planner_card_title">Bảng Phân Công 7 Đầu Mối Trọng Yếu Ngày Cưới</h3>
                        <p class="mayhen_wedding_planner_card_sub">Điền tên &amp; số điện thoại người thân/bạn bè phụ trách — sẽ hiển thị kèm nút Gọi 1 chạm trên Link Điều Phối Ngày Cưới.</p>
                    </div>
                    <button type="button" id="saveCrewRolesBtn" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--primary mayhen_wedding_planner_btn--sm">
                        Lưu Bảng Phân Công
                    </button>
                </div>

                <div class="mayhen_wedding_crew_grid" id="crewRolesGrid">
                    @foreach ($crewRoles as $idx => $cr)
                        <div class="mayhen_wedding_crew_card" data-crew-card data-role-key="{{ $cr['role_key'] ?? ('role_' . $idx) }}">
                            <input type="text" class="mayhen_wedding_crew_role_input" data-crew-label value="{{ $cr['role_label'] }}">
                            <div class="mayhen_wedding_planner_row_2">
                                <input type="text" class="mayhen_wedding_planner_input mayhen_wedding_planner_input--compact" data-crew-name value="{{ $cr['assignee_name'] }}" placeholder="Tên người phụ trách">
                                <input type="tel" class="mayhen_wedding_planner_input mayhen_wedding_planner_input--compact" data-crew-phone value="{{ $cr['phone'] }}" placeholder="Số điện thoại">
                            </div>
                            <input type="text" class="mayhen_wedding_planner_input mayhen_wedding_planner_input--compact" data-crew-note value="{{ $cr['note'] }}" placeholder="Lưu ý bàn giao...">
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- =====================================================================
             TAB 6: VENDORS & MAYHEN COMMUNITY MARKETPLACE LINK
             ===================================================================== --}}
        <section class="mayhen_wedding_planner_card mayhen_wedding_planner_tab_panel" data-tab-panel="vendors">
            <div class="mayhen_wedding_section_head">
                <div>
                    <h2 class="mayhen_wedding_planner_card_title">So Sánh Nhà Cung Cấp Cưới &amp; Theo Dõi Đặt Cọc</h2>
                    <p class="mayhen_wedding_planner_card_sub">Lưu báo giá thực tế, tiền cọc và ưu/nhược điểm từng đơn vị để hai vợ chồng cùng thảo luận chọn ra ekip ưng ý nhất.</p>
                </div>
                <a href="{{ route('community.index') }}" target="_blank" rel="noopener" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--crimson mayhen_wedding_planner_btn--sm">
                    Tìm Đội Bê Tráp, Rạp Cưới, Quay Chụp Gần Bạn (/community) ↗
                </a>
            </div>

            <form id="addVendorForm" action="{{ route('wedding.workspace.vendors.store', ['slug' => $project->slug]) }}" class="mayhen_wedding_inline_form_6">
                <div class="mayhen_wedding_planner_field">
                    <label class="mayhen_wedding_planner_label">Hạng mục</label>
                    <select name="category" class="mayhen_wedding_planner_select">
                        @foreach ($categories as $ck => $cm)
                            <option value="{{ $ck }}">{{ $cm['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mayhen_wedding_planner_field">
                    <label class="mayhen_wedding_planner_label">Tên nhà cung cấp *</label>
                    <input name="name" type="text" required placeholder="VD: Studio Cưới Mây Trắng" class="mayhen_wedding_planner_input">
                </div>
                <div class="mayhen_wedding_planner_field">
                    <label class="mayhen_wedding_planner_label">Số điện thoại</label>
                    <input name="phone" type="tel" placeholder="09xx..." class="mayhen_wedding_planner_input">
                </div>
                <div class="mayhen_wedding_planner_field">
                    <label class="mayhen_wedding_planner_label">Báo giá (₫)</label>
                    <input name="quote_vnd" type="number" min="0" step="100000" value="0" class="mayhen_wedding_planner_input">
                </div>
                <div class="mayhen_wedding_planner_field">
                    <label class="mayhen_wedding_planner_label">Đã đặt cọc (₫)</label>
                    <input name="deposit_vnd" type="number" min="0" step="100000" value="0" class="mayhen_wedding_planner_input">
                </div>
                <button type="submit" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--primary">+ Lưu Báo Giá</button>
            </form>

            <div class="mayhen_wedding_date_compare_table_wrap">
                <table class="mayhen_wedding_date_compare_table">
                    <thead>
                        <tr>
                            <th>Nhà cung cấp</th>
                            <th>Hạng mục</th>
                            <th>Báo giá</th>
                            <th>Đã cọc</th>
                            <th>Còn lại</th>
                            <th>Trạng thái</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($project->vendors as $v)
                            <tr>
                                <td>
                                    <strong>{{ $v->name }}</strong>
                                    @if ($v->phone)
                                        <div class="mayhen_wedding_table_sub"><a href="tel:{{ $v->phone }}">{{ $v->phone }}</a></div>
                                    @endif
                                </td>
                                <td>{{ $categories[$v->category]['label'] ?? $v->category }}</td>
                                <td><strong>{{ number_format((int) $v->quote_vnd, 0, ',', '.') }} ₫</strong></td>
                                <td class="mayhen_wedding_text_jade">{{ number_format((int) $v->deposit_vnd, 0, ',', '.') }} ₫</td>
                                <td class="mayhen_wedding_text_crimson">{{ number_format(max(0, (int) $v->quote_vnd - (int) $v->deposit_vnd), 0, ',', '.') }} ₫</td>
                                <td>
                                    <select class="mayhen_wedding_planner_select mayhen_wedding_planner_select--compact"
                                            data-vendor-status-url="{{ route('wedding.workspace.vendors.update', ['slug' => $project->slug, 'vendorId' => $v->id]) }}">
                                        <option value="shortlisted" {{ $v->status === 'shortlisted' ? 'selected' : '' }}>Đang tham khảo</option>
                                        <option value="quoted" {{ $v->status === 'quoted' ? 'selected' : '' }}>Đã nhận báo giá</option>
                                        <option value="booked" {{ $v->status === 'booked' ? 'selected' : '' }}>Đã chốt đặt cọc</option>
                                        <option value="rejected" {{ $v->status === 'rejected' ? 'selected' : '' }}>Bỏ qua</option>
                                    </select>
                                </td>
                                <td>
                                    <button type="button" class="mayhen_wedding_icon_del_btn"
                                            data-delete-url="{{ route('wedding.workspace.vendors.destroy', ['slug' => $project->slug, 'vendorId' => $v->id]) }}">×</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="mayhen_wedding_empty_cell">Chưa lưu nhà cung cấp nào. Hãy thêm báo giá hoặc khám phá đối tác cưới hỏi trên Cộng đồng Mây Hẹn.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- =====================================================================
             TAB 7: AI WEDDING CONCIERGE & SPEECHES
             ===================================================================== --}}
        <section class="mayhen_wedding_planner_card mayhen_wedding_planner_tab_panel" data-tab-panel="ai">
            <h2 class="mayhen_wedding_planner_card_title">Trợ Lý AI Phân Tích Tiến Độ &amp; Soạn Lời Phát Biểu Hai Họ</h2>
            <p class="mayhen_wedding_planner_card_sub">Còn <strong>{{ $planSummary['remaining_ai_today'] }}/{{ $planSummary['daily_ai'] }}</strong> lượt AI hôm nay ({{ $planSummary['tier_label'] }}). Dựa 100% trên dữ liệu thật của hồ sơ — không bịa báo giá hay tự ý sửa số liệu.</p>

            <div class="mayhen_wedding_planner_grid_equal">
                <form id="weddingScriptForm">
                    <div class="mayhen_wedding_planner_field">
                        <label class="mayhen_wedding_planner_label">Yêu cầu biên soạn / phân tích</label>
                        <select name="script_type" class="mayhen_wedding_planner_select">
                            @foreach ($scriptTypes as $sk => $sl)
                                <option value="{{ $sk }}">{{ $sl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <input type="hidden" name="groom_name" value="{{ $project->groom_name }}">
                    <input type="hidden" name="bride_name" value="{{ $project->bride_name }}">
                    <input type="hidden" name="wedding_date" value="{{ $project->wedding_date ? $project->wedding_date->format('d/m/Y') : '' }}">
                    <input type="hidden" name="region" value="{{ $project->region_style }}">
                    <div class="mayhen_wedding_planner_field">
                        <label class="mayhen_wedding_planner_label">Ghi chú câu chuyện riêng hoặc ưu tiên của hai bạn</label>
                        <textarea name="custom_notes" rows="3" placeholder="VD: Muốn rà soát các việc cần làm gấp trong 14 ngày cuối, hoặc viết lời cảm ơn ấm áp..." class="mayhen_wedding_planner_textarea"></textarea>
                    </div>
                    <label class="mayhen_wedding_planner_check">
                        <input type="checkbox" name="use_ai" value="1" checked>
                        <span>Dùng AI phân tích trực tiếp trên số liệu hồ sơ đám cưới này</span>
                    </label>
                    <button type="submit" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--crimson">Tạo Bản Đề Xuất Ngay</button>
                </form>

                <div id="weddingScriptOutput">
                    @if ($project->scripts->isNotEmpty())
                        <div class="mayhen_wedding_budget_alert mayhen_wedding_budget_alert--info">Bản lưu gần nhất: <strong>{{ $project->scripts->first()->title }}</strong></div>
                        <pre class="mayhen_wedding_script_pre">{{ $project->scripts->first()->content }}</pre>
                    @else
                        <div class="mayhen_wedding_budget_alert mayhen_wedding_budget_alert--info">Chọn một loại nội dung hoặc phân tích tiến độ rồi bấm <strong>Tạo Bản Đề Xuất Ngay</strong>.</div>
                    @endif
                </div>
            </div>
        </section>
    </div>
</div>

{{-- =========================================================================
     MODAL 1: COUPLE CO-PLANNING & PUBLIC 3D RUN-SHEET SHARING
     ========================================================================= --}}
<div id="wsShareModal" class="mayhen_wedding_modal" hidden role="dialog" aria-modal="true" aria-labelledby="wsShareModalTitle">
    <div class="mayhen_wedding_modal_backdrop" data-close-modal="wsShareModal"></div>
    <div class="mayhen_wedding_modal_dialog">
        <div class="mayhen_wedding_modal_header">
            <h2 id="wsShareModalTitle">Ghép Đôi Cô Dâu ♥ Chú Rể &amp; Chia Sẻ Sảnh 3D</h2>
            <button type="button" class="mayhen_wedding_modal_close" data-close-modal="wsShareModal" aria-label="Đóng">×</button>
        </div>
        <div class="mayhen_wedding_modal_body">
            {{-- Mode 1: Co-Planner Link --}}
            <div class="mayhen_wedding_share_box">
                <div class="mayhen_wedding_share_badge mayhen_wedding_share_badge--crimson">1. Link Ghép Đôi Cô Dâu &amp; Chú Rể (Cùng Chỉnh Sửa Online)</div>
                <p class="mayhen_wedding_helper_note">Gửi link bảo mật này qua Zalo cho vợ/chồng sắp cưới. Khi người ấy bấm kết nối, cả hai sẽ cùng dùng chung toàn bộ Checklist, Ngân sách, Sổ tiền mừng &amp; Sảnh Tiệc 3D trên cả điện thoại và máy tính.</p>

                @if ($project->coPlanner)
                    <div class="mayhen_wedding_paired_box">
                        <div>
                            <strong>Đã ghép đôi cùng: {{ $project->coPlanner->name }}</strong>
                            <div class="mayhen_wedding_table_sub">{{ $project->coPlanner->email }}</div>
                        </div>
                        <button type="button" id="wsDisconnectPartnerBtn" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--outline mayhen_wedding_planner_btn--sm">
                            Ngắt kết nối
                        </button>
                    </div>
                @endif

                <div class="mayhen_wedding_copy_row">
                    <input type="text" id="wsInviteUrlInput" readonly value="{{ $inviteUrl }}" class="mayhen_wedding_planner_input">
                    <button type="button" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--crimson mayhen_wedding_planner_btn--sm" data-copy-input="wsInviteUrlInput">
                        Sao Chép Link Mời
                    </button>
                </div>
                @if ($isOwner)
                    <button type="button" id="wsRegenInviteBtn" class="mayhen_wedding_text_link_btn">Đổi mã link mời mới (vô hiệu hóa link cũ)</button>
                @endif
            </div>

            {{-- Mode 2: Public Day-of Run-Sheet & 3D Seating Link --}}
            <div class="mayhen_wedding_share_box">
                <div class="mayhen_wedding_share_head_flex">
                    <span class="mayhen_wedding_share_badge">2. Link Điều Phối Ngày Cưới &amp; Tra Bàn 3D (Cho Hai Họ / MC / Nhà Hàng)</span>
                    <label class="mayhen_wedding_planner_check">
                        <input type="checkbox" id="wsTogglePublicShare" {{ $project->public_share_enabled ? 'checked' : '' }}>
                        <span>Đang bật chia sẻ</span>
                    </label>
                </div>
                <p class="mayhen_wedding_helper_note">Ai có link đều mở xem ngay trên Zalo không cần đăng nhập: xem Kịch bản 3 buổi, SĐT 7 đầu mối, xoay Sảnh 3D và gõ tên tìm bàn ngồi. <strong>Ẩn tuyệt đối 100% Ngân sách &amp; Sổ tiền mừng!</strong></p>
                <div class="mayhen_wedding_copy_row">
                    <input type="text" id="wsPublicShareUrlInput" readonly value="{{ $publicShareUrl }}" class="mayhen_wedding_planner_input">
                    <button type="button" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--primary mayhen_wedding_planner_btn--sm" data-copy-input="wsPublicShareUrlInput">
                        Sao Chép Link
                    </button>
                    <a href="{{ $publicShareUrl }}" target="_blank" rel="noopener" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--outline mayhen_wedding_planner_btn--sm">Xem ↗</a>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- =========================================================================
     MODAL 2: EDIT PROJECT CORE SETTINGS
     ========================================================================= --}}
<div id="wsSettingsModal" class="mayhen_wedding_modal" hidden role="dialog" aria-modal="true" aria-labelledby="wsSettingsModalTitle">
    <div class="mayhen_wedding_modal_backdrop" data-close-modal="wsSettingsModal"></div>
    <div class="mayhen_wedding_modal_dialog">
        <div class="mayhen_wedding_modal_header">
            <h2 id="wsSettingsModalTitle">Chỉnh Khung Hồ Sơ Đám Cưới</h2>
            <button type="button" class="mayhen_wedding_modal_close" data-close-modal="wsSettingsModal" aria-label="Đóng">×</button>
        </div>
        <form id="wsUpdateProjectForm" class="mayhen_wedding_modal_body">
            <div class="mayhen_wedding_planner_field">
                <label class="mayhen_wedding_planner_label">Tiêu đề hồ sơ đám cưới</label>
                <input type="text" name="title" value="{{ $project->title }}" required class="mayhen_wedding_planner_input">
            </div>
            <div class="mayhen_wedding_planner_row_2">
                <div class="mayhen_wedding_planner_field">
                    <label class="mayhen_wedding_planner_label">Tên chú rể</label>
                    <input type="text" name="groom_name" value="{{ $project->groom_name }}" required class="mayhen_wedding_planner_input">
                </div>
                <div class="mayhen_wedding_planner_field">
                    <label class="mayhen_wedding_planner_label">Tên cô dâu</label>
                    <input type="text" name="bride_name" value="{{ $project->bride_name }}" required class="mayhen_wedding_planner_input">
                </div>
            </div>
            <div class="mayhen_wedding_planner_row_2">
                <div class="mayhen_wedding_planner_field">
                    <label class="mayhen_wedding_planner_label">Ngày cưới chính thức</label>
                    <input type="date" name="wedding_date" value="{{ $project->wedding_date?->format('Y-m-d') }}" class="mayhen_wedding_planner_input">
                </div>
                <div class="mayhen_wedding_planner_field">
                    <label class="mayhen_wedding_planner_label">Nghi lễ vùng miền</label>
                    <select name="region_style" class="mayhen_wedding_planner_select">
                        <option value="bac" {{ $project->region_style === 'bac' ? 'selected' : '' }}>Miền Bắc</option>
                        <option value="trung" {{ $project->region_style === 'trung' ? 'selected' : '' }}>Miền Trung</option>
                        <option value="nam" {{ $project->region_style === 'nam' ? 'selected' : '' }}>Miền Nam</option>
                    </select>
                </div>
            </div>
            <div class="mayhen_wedding_planner_row_2">
                <div class="mayhen_wedding_planner_field">
                    <label class="mayhen_wedding_planner_label">Ngân sách mục tiêu (VND)</label>
                    <input type="number" name="budget_total_vnd" min="10000000" step="1000000" value="{{ $project->budget_total_vnd }}" class="mayhen_wedding_planner_input">
                </div>
                <div class="mayhen_wedding_planner_field">
                    <label class="mayhen_wedding_planner_label">Số lượng khách dự kiến</label>
                    <input type="number" name="guest_target" min="10" max="5000" value="{{ $project->guest_target }}" class="mayhen_wedding_planner_input">
                </div>
            </div>
            <div class="mayhen_wedding_planner_field">
                <label class="mayhen_wedding_planner_label">Tên sảnh / Địa điểm tổ chức tiệc</label>
                <input type="text" name="venue_name" value="{{ $project->venue_name }}" placeholder="VD: Trung tâm Hội nghị & Tiệc cưới..." class="mayhen_wedding_planner_input">
            </div>
            <div class="mayhen_wedding_btn_row">
                <button type="submit" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--crimson">Lưu Cập Nhật</button>
                <button type="button" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--outline" data-close-modal="wsSettingsModal">Đóng</button>
            </div>
        </form>
    </div>
</div>

<div id="mayhenWeddingToast" class="mayhen_wedding_toast" role="status" aria-live="polite" hidden></div>

<div id="mayhenWeddingOverlay" class="mayhen_wedding_planner_overlay" role="status" aria-live="polite">
    <div class="mayhen_wedding_planner_overlay_box">
        <div class="mayhen_wedding_planner_spinner"></div>
        <h3 data-overlay-title class="mayhen_wedding_overlay_title">Đang xử lý...</h3>
        <p data-overlay-desc class="mayhen_wedding_overlay_desc">Vui lòng đợi trong giây lát.</p>
    </div>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/wedding-journey.js') }}"></script>
@endpush
