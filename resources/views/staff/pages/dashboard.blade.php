@extends('staff.layouts.master')

@section('title', 'Việc Hôm Nay')
@section('page_title', 'Việc Hôm Nay')

@section('content')
    <div class="mayhen_staff_page_head">
        <div>
            <h1 class="mayhen_staff_page_title">Xin chào, {{ $user->name }}</h1>
            <p class="mayhen_staff_page_sub">
                Chức vụ: <strong>{{ $roleMeta['label'] }}</strong> &middot; Hiển thị đúng công việc trong phạm vi phụ trách.
            </p>
        </div>

        @if (! empty($quickActions))
            <div class="mayhen_staff_page_actions">
                @foreach ($quickActions as $qa)
                    <a href="{{ $qa['route'] }}" class="mayhen_staff_btn {{ ! empty($qa['primary']) ? 'mayhen_staff_btn--primary' : '' }}">
                        {{ $qa['label'] }}
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    @if (! empty($kpis))
        <section class="mayhen_staff_kpi_grid" aria-label="Chỉ số công việc hôm nay">
            @foreach ($kpis as $kpi)
                <a href="{{ $kpi['route'] }}" class="mayhen_staff_kpi_card">
                    <span class="mayhen_staff_kpi_label">{{ $kpi['label'] }}</span>
                    <span class="mayhen_staff_kpi_value mayhen_staff_kpi_value--{{ $kpi['tone'] }}">{{ $kpi['value'] }}</span>
                    <span class="mayhen_staff_kpi_sub">{{ $kpi['sub'] }}</span>
                </a>
            @endforeach
        </section>
    @endif

    <div class="mayhen_staff_grid_split">
        <!-- Việc cần ưu tiên xử lý ngay -->
        <section class="mayhen_staff_card">
            <div class="mayhen_staff_card_head">
                <h2 class="mayhen_staff_card_title">Việc Cần Xử Lý Ngay</h2>
                <span class="mayhen_staff_badge mayhen_staff_badge--primary">{{ count($priorityTasks) }} đầu việc</span>
            </div>
            <div class="mayhen_staff_card_body">
                @if (empty($priorityTasks))
                    <div class="mayhen_staff_empty">
                        Hiện không có đầu việc tồn đọng nào cần xử lý gấp trong phân quyền của bạn.
                    </div>
                @else
                    <div class="mayhen_staff_item_list">
                        @foreach ($priorityTasks as $task)
                            <div class="mayhen_staff_action_row {{ $task['level'] === 'P0' ? 'mayhen_staff_action_row--urgent' : '' }}">
                                <div class="mayhen_staff_action_row_main">
                                    <div class="mayhen_staff_action_row_title">
                                        <span class="mayhen_staff_badge {{ $task['level'] === 'P0' ? 'mayhen_staff_badge--danger' : 'mayhen_staff_badge--warning' }}">
                                            {{ $task['level'] }}
                                        </span>
                                        <span>{{ $task['title'] }}</span>
                                    </div>
                                    <p class="mayhen_staff_action_row_sub">{{ $task['desc'] }}</p>
                                </div>
                                <a href="{{ $task['route'] }}" class="mayhen_staff_btn mayhen_staff_btn--sm mayhen_staff_btn--primary">
                                    {{ $task['cta'] }}
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <!-- Nhật ký thao tác gần đây của chính nhân viên -->
        <section class="mayhen_staff_card">
            <div class="mayhen_staff_card_head">
                <h2 class="mayhen_staff_card_title">Thao Tác Gần Đây Của Bạn</h2>
                <a href="{{ route('staff.profile') }}" class="mayhen_staff_btn mayhen_staff_btn--sm">Xem tất cả</a>
            </div>
            <div class="mayhen_staff_card_body">
                @if (empty($recentLogs))
                    <div class="mayhen_staff_empty">
                        Chưa có bản ghi thao tác nào trong phiên làm việc gần đây.
                    </div>
                @else
                    <div class="mayhen_staff_item_list">
                        @foreach ($recentLogs as $log)
                            <div class="mayhen_staff_action_row">
                                <div class="mayhen_staff_action_row_main">
                                    <div class="mayhen_staff_action_row_title">
                                        <span>{{ $log['description'] ?? ($log['action'] ?? 'Thao tác') }}</span>
                                    </div>
                                    <div class="mayhen_staff_action_row_sub">
                                        {{ ! empty($log['timestamp']) ? \Illuminate\Support\Carbon::parse($log['timestamp'])->format('d/m H:i') : '' }}
                                        &middot; {{ $log['action'] ?? '' }}
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection
