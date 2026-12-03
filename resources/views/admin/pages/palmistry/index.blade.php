@extends('admin.layouts.master')

@section('title', 'Quản Trị Xem Chỉ Tay AI (Palmistry)')
@section('page_title', 'Quản Trị Xem Chỉ Tay AI — Mây Hẹn The Art of Palmistry')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/admin/css/pages/palmistry.css') }}">
@endpush

@section('content')
<div class="mayhen_admin_palmistry_wrap" id="mayhenAdminPalmistryRoot">
    @if (session('success'))
        <div class="mayhen_admin_palmistry_alert mayhen_admin_palmistry_alert--success" role="status">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mayhen_admin_palmistry_alert mayhen_admin_palmistry_alert--error" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="mayhen_admin_palmistry_header">
        <div>
            <h2 class="mayhen_admin_palmistry_header_title">Trung Tâm Điều Hành Xem Chỉ Tay (/xem-chi-tay)</h2>
            <p class="mayhen_admin_palmistry_header_sub">
                Giám sát toàn bộ 2 mô hình AI độc lập qua 9router, hạn mức gói cước, kiểm duyệt nội dung, cảnh báo lạm dụng và chính sách lưu trữ riêng tư.
            </p>
        </div>
        <div class="mayhen_admin_palmistry_header_actions">
            <a href="{{ route('palmistry.index') }}" target="_blank" rel="noopener" class="mayhen_admin_palmistry_btn">
                Mở trang /xem-chi-tay ↗
            </a>
            <button type="button" id="palmTestConnectionBtn" class="mayhen_admin_palmistry_btn" data-endpoint="{{ route('admin.palmistry.test_connection') }}">
                Kiểm tra 9router
            </button>
            <button type="button" id="palmValidateSchemasBtn" class="mayhen_admin_palmistry_btn" data-endpoint="{{ route('admin.palmistry.validate_schemas') }}">
                Kiểm định Schema
            </button>
        </div>
    </div>

    <div id="palmAdminProbeResult" class="mayhen_admin_palmistry_probe_box" aria-live="polite"></div>

    @php
        $tabs = [
            'overview' => 'Tổng Quan',
            'requests' => 'Lịch Sử & Báo Cáo',
            'abuse' => 'Kiểm Duyệt Lạm Dụng',
            'ai' => 'Mô Hình AI & Logs',
            'prompts' => 'Phiên Bản Prompt',
            'knowledge' => 'Kho Nguồn & Luật',
            'settings' => 'Gói, Hạn Mức & Bảo Mật',
            'audit' => 'Audit Log',
        ];
    @endphp

    <nav class="mayhen_admin_palmistry_tabs" aria-label="Điều hướng phân hệ Xem Chỉ Tay">
        @foreach ($tabs as $tabKey => $tabLabel)
            <a href="{{ route('admin.palmistry.index', ['tab' => $tabKey]) }}"
               class="mayhen_admin_palmistry_tab {{ $activeTab === $tabKey ? 'is-active' : '' }}">
                <span>{{ $tabLabel }}</span>
                @if ($tabKey === 'abuse' && ($metrics['open_abuse_flags'] ?? 0) > 0)
                    <span class="mayhen_admin_palmistry_tab_badge">{{ $metrics['open_abuse_flags'] }}</span>
                @endif
            </a>
        @endforeach
    </nav>

    {{-- TAB 1: OVERVIEW --}}
    @if ($activeTab === 'overview')
        <div class="mayhen_admin_palmistry_kpi_grid">
            <div class="mayhen_admin_palmistry_kpi_card">
                <div class="mayhen_admin_palmistry_kpi_label">Tổng lượt yêu cầu</div>
                <div class="mayhen_admin_palmistry_kpi_value">{{ number_format($metrics['total_requests']) }}</div>
                <div class="mayhen_admin_palmistry_kpi_meta">Hoàn thành: {{ number_format($metrics['completed']) }} ({{ $metrics['completion_rate'] }}%)</div>
            </div>
            <div class="mayhen_admin_palmistry_kpi_card">
                <div class="mayhen_admin_palmistry_kpi_label">Tái sử dụng báo cáo cũ</div>
                <div class="mayhen_admin_palmistry_kpi_value">{{ number_format($metrics['reused']) }}</div>
                <div class="mayhen_admin_palmistry_kpi_meta">Tỷ lệ deduplication: {{ $metrics['reuse_rate'] }}%</div>
            </div>
            <div class="mayhen_admin_palmistry_kpi_card">
                <div class="mayhen_admin_palmistry_kpi_label">Từ chối / Lỗi kỹ thuật</div>
                <div class="mayhen_admin_palmistry_kpi_value">{{ number_format($metrics['rejected']) }} / {{ number_format($metrics['failed']) }}</div>
                <div class="mayhen_admin_palmistry_kpi_meta">Mờ: {{ $metrics['blur_rejects'] }} · Thiếu sáng: {{ $metrics['low_light_rejects'] }}</div>
            </div>
            <div class="mayhen_admin_palmistry_kpi_card">
                <div class="mayhen_admin_palmistry_kpi_label">Cảnh báo lạm dụng mở</div>
                <div class="mayhen_admin_palmistry_kpi_value">{{ number_format($metrics['open_abuse_flags']) }}</div>
                <div class="mayhen_admin_palmistry_kpi_meta">Tổng báo cáo đã xuất: {{ number_format($metrics['total_reports']) }}</div>
            </div>
            <div class="mayhen_admin_palmistry_kpi_card">
                <div class="mayhen_admin_palmistry_kpi_label">Tổng Token &amp; Ước tính chi phí</div>
                <div class="mayhen_admin_palmistry_kpi_value">{{ number_format($metrics['total_tokens']) }}</div>
                <div class="mayhen_admin_palmistry_kpi_meta">Ước tính: ${{ number_format((float) $metrics['total_cost_usd'], 4) }} USD</div>
            </div>
            <div class="mayhen_admin_palmistry_kpi_card">
                <div class="mayhen_admin_palmistry_kpi_label">Hiệu năng AI (9router)</div>
                <div class="mayhen_admin_palmistry_kpi_value">{{ number_format($metrics['avg_latency_ms']) }} ms</div>
                <div class="mayhen_admin_palmistry_kpi_meta">Lỗi Vision: {{ $metrics['ai_vision_errors'] }} · Lỗi Writer: {{ $metrics['ai_interp_errors'] }}</div>
            </div>
        </div>

        <div class="mayhen_admin_palmistry_two_col">
            <div class="mayhen_admin_palmistry_card">
                <div class="mayhen_admin_palmistry_card_head">
                    <div>
                        <h3 class="mayhen_admin_palmistry_card_title">Trạng Thái 2 Mô Hình AI Đang Hoạt Động</h3>
                        <p class="mayhen_admin_palmistry_card_desc">Cấu hình tách biệt hoàn toàn — không tự ý fallback sang model khác.</p>
                    </div>
                </div>
                <div class="mayhen_admin_palmistry_table_wrap">
                    <table class="mayhen_admin_palmistry_table">
                        <thead>
                            <tr>
                                <th>Vai trò</th>
                                <th>Model Alias (9router)</th>
                                <th>Phiên bản</th>
                                <th>Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>AI 1 · Palm Vision Analyst</strong></td>
                                <td><span class="mayhen_admin_palmistry_code">{{ $visionConfig['model_alias'] ?? 'Chưa cấu hình' }}</span></td>
                                <td>v{{ $visionConfig['version'] ?? 1 }}</td>
                                <td><span class="mayhen_admin_palmistry_badge mayhen_admin_palmistry_badge--ok">ACTIVE</span></td>
                            </tr>
                            <tr>
                                <td><strong>AI 2 · Interpretation Writer</strong></td>
                                <td><span class="mayhen_admin_palmistry_code">{{ $interpConfig['model_alias'] ?? 'Chưa cấu hình' }}</span></td>
                                <td>v{{ $interpConfig['version'] ?? 1 }}</td>
                                <td><span class="mayhen_admin_palmistry_badge mayhen_admin_palmistry_badge--ok">ACTIVE</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mayhen_admin_palmistry_card">
                <div class="mayhen_admin_palmistry_card_head">
                    <div>
                        <h3 class="mayhen_admin_palmistry_card_title">Chính Sách Gói &amp; Vận Hành Hiện Hành</h3>
                        <p class="mayhen_admin_palmistry_card_desc">Múi giờ tính hạn mức: Asia/Ho_Chi_Minh.</p>
                    </div>
                </div>
                <div class="mayhen_admin_palmistry_table_wrap">
                    <table class="mayhen_admin_palmistry_table">
                        <tbody>
                            <tr>
                                <td>Kill-Switch khẩn cấp</td>
                                <td>
                                    @if (!empty($allSettings['global_kill_switch']))
                                        <span class="mayhen_admin_palmistry_badge mayhen_admin_palmistry_badge--err">ĐANG BẬT (CHẶN PHÂN TÍCH)</span>
                                    @else
                                        <span class="mayhen_admin_palmistry_badge mayhen_admin_palmistry_badge--ok">BÌNH THƯỜNG</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td>Chế độ thực thi Pipeline</td>
                                <td><span class="mayhen_admin_palmistry_code">{{ $allSettings['execution_mode'] ?? 'sync' }}</span></td>
                            </tr>
                            <tr>
                                <td>Hạn mức gói</td>
                                <td>
                                    Free: {{ !empty($allSettings['free_access_enabled']) ? 'Mở' : '0 lượt' }} ·
                                    Premium: {{ $allSettings['premium_period_limit'] ?? 1 }}/kỳ ·
                                    Plus: {{ $allSettings['plus_daily_limit'] ?? 3 }}/ngày ({{ (int) (($allSettings['plus_cooldown_seconds'] ?? 900) / 60) }}p) ·
                                    Pro: {{ $allSettings['pro_daily_limit'] ?? 10 }}/ngày ({{ (int) (($allSettings['pro_cooldown_seconds'] ?? 300) / 60) }}p)
                                </td>
                            </tr>
                            <tr>
                                <td>Lưu trữ dữ liệu riêng tư</td>
                                <td>
                                    Quarantine: {{ $allSettings['retention_quarantine_hours'] ?? 24 }}h ·
                                    Rejected: {{ $allSettings['retention_rejected_days'] ?? 7 }} ngày ·
                                    Accepted: {{ $allSettings['retention_accepted_days'] ?? 90 }} ngày
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- TAB 2: REQUESTS & REPORTS --}}
    @if ($activeTab === 'requests')
        <div class="mayhen_admin_palmistry_card">
            <div class="mayhen_admin_palmistry_card_head">
                <div>
                    <h3 class="mayhen_admin_palmistry_card_title">40 Yêu Cầu Phân Tích Gần Nhất</h3>
                    <p class="mayhen_admin_palmistry_card_desc">Hiển thị trạng thái máy trạng thái, mã lỗi kỹ thuật và trạng thái tái sử dụng snapshot.</p>
                </div>
            </div>
            <div class="mayhen_admin_palmistry_table_wrap">
                <table class="mayhen_admin_palmistry_table">
                    <thead>
                        <tr>
                            <th>ID / UUID</th>
                            <th>Người dùng</th>
                            <th>Gói</th>
                            <th>Trạng thái</th>
                            <th>Mã lỗi / Ghi chú</th>
                            <th>Tái sử dụng</th>
                            <th>Thời điểm</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentRequests as $req)
                            @php
                                $st = $req->status instanceof \App\Enums\PalmistryRequestStatus ? $req->status->value : (string) $req->status;
                                $badgeClass = match ($st) {
                                    'COMPLETED' => 'mayhen_admin_palmistry_badge--ok',
                                    'REJECTED', 'FAILED' => 'mayhen_admin_palmistry_badge--err',
                                    default => 'mayhen_admin_palmistry_badge--warn',
                                };
                            @endphp
                            <tr>
                                <td>
                                    <strong>#{{ $req->id }}</strong><br>
                                    <span class="mayhen_admin_palmistry_code">{{ \Illuminate\Support\Str::limit($req->uuid, 14) }}</span>
                                </td>
                                <td>
                                    {{ $req->user?->name ?? 'Không rõ' }}<br>
                                    <span class="mayhen_admin_palmistry_help">{{ $req->user?->email ?? '' }}</span>
                                </td>
                                <td><span class="mayhen_admin_palmistry_badge mayhen_admin_palmistry_badge--neutral">{{ strtoupper((string) $req->plan_snapshot) }}</span></td>
                                <td><span class="mayhen_admin_palmistry_badge {{ $badgeClass }}">{{ $st }}</span></td>
                                <td>
                                    @php
                                        $latestFailedAi = $req->aiLogs->firstWhere('status', 'FAILED');
                                        $latestVisionRes = $req->visionResults->first();
                                        $visionErrors = is_array($latestVisionRes?->validation_errors) ? $latestVisionRes->validation_errors : [];
                                    @endphp
                                    @if ($req->error_code)
                                        <span class="mayhen_admin_palmistry_code">{{ $req->error_code }}</span>
                                        @if ($latestFailedAi)
                                            <div class="mayhen_admin_palmistry_help" style="margin-top: 4px; color: #991b1b;">
                                                <strong>{{ $latestFailedAi->stage }}:</strong>
                                                {{ $latestFailedAi->error_code ?: 'UNKNOWN' }}
                                                @if ($latestFailedAi->model_alias)
                                                    ({{ $latestFailedAi->model_alias }}{{ $latestFailedAi->latency_ms ? ', ' . number_format((int) $latestFailedAi->latency_ms) . 'ms' : '' }})
                                                @endif
                                            </div>
                                        @endif
                                        @if (! empty($visionErrors))
                                            <div class="mayhen_admin_palmistry_help" style="margin-top: 3px; color: #92400e;">
                                                <strong>{{ $latestVisionRes->validation_status ?? 'VISION' }}:</strong>
                                                {{ implode(', ', array_slice($visionErrors, 0, 4)) }}
                                            </div>
                                        @endif
                                    @else
                                        <span class="mayhen_admin_palmistry_help">{{ $req->latestReport ? ('Report v' . $req->latestReport->version) : '—' }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($req->reused_from_request_id)
                                        <span class="mayhen_admin_palmistry_badge mayhen_admin_palmistry_badge--ok">Tái sử dụng #{{ $req->reused_from_request_id }}</span>
                                    @else
                                        <span class="mayhen_admin_palmistry_help">Phân tích mới</span>
                                    @endif
                                </td>
                                <td>{{ $req->created_at?->format('d/m/Y H:i:s') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="mayhen_admin_palmistry_empty">Chưa có yêu cầu phân tích chỉ tay nào.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TAB 3: ABUSE REVIEW --}}
    @if ($activeTab === 'abuse')
        <div class="mayhen_admin_palmistry_card">
            <div class="mayhen_admin_palmistry_card_head">
                <div>
                    <h3 class="mayhen_admin_palmistry_card_title">Hàng Đợi Kiểm Duyệt Lạm Dụng (Abuse Review)</h3>
                    <p class="mayhen_admin_palmistry_card_desc">Ảnh liên quan luôn hiển thị làm mờ mặc định; quản trị viên phải chủ động bấm nút mới hiển thị rõ.</p>
                </div>
            </div>
            <div class="mayhen_admin_palmistry_table_wrap">
                <table class="mayhen_admin_palmistry_table">
                    <thead>
                        <tr>
                            <th>Flag</th>
                            <th>Ảnh kiểm duyệt (Mờ mặc định)</th>
                            <th>Người dùng / Yêu cầu</th>
                            <th>Loại &amp; Mức độ</th>
                            <th>Lý do</th>
                            <th>Trạng thái &amp; Xử lý</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($abuseFlags as $flag)
                            <tr>
                                <td><strong>#{{ $flag->id }}</strong><br><span class="mayhen_admin_palmistry_help">{{ $flag->created_at?->format('d/m/Y H:i') }}</span></td>
                                <td>
                                    @if ($flag->request?->uuid && $flag->request?->image)
                                        <div class="mayhen_admin_palmistry_abuse_thumb_wrap">
                                            <img class="mayhen_admin_palmistry_abuse_thumb"
                                                 src="{{ route('api.palmistry.image', ['uuid' => $flag->request->uuid, 'variant' => 'thumb']) }}"
                                                 alt="Ảnh kiểm duyệt (làm mờ mặc định)"
                                                 loading="lazy">
                                            <button type="button" class="mayhen_admin_palmistry_btn mayhen_admin_palmistry_btn--sm" data-palm-toggle-blur>
                                                Hiện ảnh kiểm duyệt
                                            </button>
                                        </div>
                                    @else
                                        <span class="mayhen_admin_palmistry_help">Không có ảnh lưu trữ</span>
                                    @endif
                                </td>
                                <td>
                                    {{ $flag->user?->name ?? 'N/A' }}<br>
                                    <span class="mayhen_admin_palmistry_help">Req #{{ $flag->request_id ?? '—' }}</span>
                                </td>
                                <td>
                                    <span class="mayhen_admin_palmistry_code">{{ $flag->category }}</span><br>
                                    <span class="mayhen_admin_palmistry_badge {{ in_array($flag->severity, ['HIGH', 'CRITICAL'], true) ? 'mayhen_admin_palmistry_badge--err' : 'mayhen_admin_palmistry_badge--warn' }}">
                                        {{ $flag->severity }}
                                    </span>
                                </td>
                                <td><span class="mayhen_admin_palmistry_code">{{ json_encode($flag->details_json, JSON_UNESCAPED_UNICODE) }}</span></td>
                                <td>
                                    <div class="mayhen_admin_palmistry_help">Hiện tại: <strong>{{ $flag->review_status }}</strong></div>
                                    <form method="POST" action="{{ route('admin.palmistry.abuse.review', ['flag' => $flag->id]) }}" class="mayhen_admin_palmistry_inline_form">
                                        @csrf
                                        <select name="review_status">
                                            <option value="REVIEWED" @selected($flag->review_status === 'REVIEWED')>Đã xem xét</option>
                                            <option value="DISMISSED" @selected($flag->review_status === 'DISMISSED')>Bỏ qua</option>
                                            <option value="ACTIONED" @selected($flag->review_status === 'ACTIONED')>Đã xử lý vi phạm</option>
                                        </select>
                                        <button type="submit" class="mayhen_admin_palmistry_btn mayhen_admin_palmistry_btn--primary mayhen_admin_palmistry_btn--sm">Lưu</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="mayhen_admin_palmistry_empty">Chưa ghi nhận cảnh báo lạm dụng nào.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TAB 4: AI MODEL CONFIGS & LOGS --}}
    @if ($activeTab === 'ai')
        <div class="mayhen_admin_palmistry_two_col">
            @foreach ([
                ['role' => 'vision', 'title' => 'AI 1 · Palm Vision Analyst (Đọc Ảnh)', 'desc' => 'Model mặc định: ag/gemini-4-hydrogen-medium. Chỉ nhận ảnh bàn tay để trích xuất cấu trúc.', 'cfg' => $visionConfig],
                ['role' => 'interpretation', 'title' => 'AI 2 · Palm Interpretation Writer (Viết Báo Cáo)', 'desc' => 'Model mặc định: cx/gpt-6-luna. Chỉ nhận JSON Canonical + Rule đã duyệt, không bao giờ nhận ảnh.', 'cfg' => $interpConfig],
            ] as $block)
                @php $cfgJson = $block['cfg']['config_json'] ?? $block['cfg']['config'] ?? []; @endphp
                <div class="mayhen_admin_palmistry_card">
                    <div class="mayhen_admin_palmistry_card_head">
                        <div>
                            <h3 class="mayhen_admin_palmistry_card_title">{{ $block['title'] }}</h3>
                            <p class="mayhen_admin_palmistry_card_desc">{{ $block['desc'] }}</p>
                        </div>
                        <span class="mayhen_admin_palmistry_badge mayhen_admin_palmistry_badge--ok">v{{ $block['cfg']['version'] ?? 1 }}</span>
                    </div>
                    <form method="POST" action="{{ route('admin.palmistry.models.update') }}">
                        @csrf
                        <input type="hidden" name="role" value="{{ $block['role'] }}">
                        <div class="mayhen_admin_palmistry_form_grid">
                            <div class="mayhen_admin_palmistry_field mayhen_admin_palmistry_field--full">
                                <label class="mayhen_admin_palmistry_label">Model Alias trên 9router</label>
                                <input type="text" name="model_alias" value="{{ $block['cfg']['model_alias'] ?? '' }}" required>
                            </div>
                            <div class="mayhen_admin_palmistry_field">
                                <label class="mayhen_admin_palmistry_label">Timeout (giây)</label>
                                <input type="number" name="timeout" min="15" max="500" value="{{ $cfgJson['timeout'] ?? 75 }}" required>
                            </div>
                            <div class="mayhen_admin_palmistry_field">
                                <label class="mayhen_admin_palmistry_label">Max Tokens</label>
                                <input type="number" name="max_tokens" min="400" max="20000" value="{{ $cfgJson['max_tokens'] ?? 2400 }}" required>
                            </div>
                            <div class="mayhen_admin_palmistry_field">
                                <label class="mayhen_admin_palmistry_label">Temperature (0 – 1)</label>
                                <input type="number" step="0.05" name="temperature" min="0" max="1" value="{{ $cfgJson['temperature'] ?? 0.1 }}" required>
                            </div>
                            <div class="mayhen_admin_palmistry_field">
                                <label class="mayhen_admin_palmistry_label">Seed cố định (tùy chọn)</label>
                                <input type="number" name="seed" min="0" max="999999" value="{{ $cfgJson['seed'] ?? '' }}">
                            </div>
                            <div class="mayhen_admin_palmistry_field">
                                <label class="mayhen_admin_palmistry_label">Retry lỗi tạm thời (0 hoặc 1)</label>
                                <input type="number" name="retry_count" min="0" max="1" value="{{ $cfgJson['retry_count'] ?? 1 }}" required>
                            </div>
                            <div class="mayhen_admin_palmistry_field">
                                <label class="mayhen_admin_palmistry_label">Structured Output Mode</label>
                                <select name="structured_output_mode">
                                    <option value="json_object" @selected(($cfgJson['structured_output_mode'] ?? 'json_object') === 'json_object')>json_object (ưu tiên)</option>
                                    <option value="prompt_only" @selected(($cfgJson['structured_output_mode'] ?? '') === 'prompt_only')>prompt_only</option>
                                </select>
                            </div>
                        </div>
                        <div class="mayhen_admin_palmistry_form_actions">
                            <button type="submit" class="mayhen_admin_palmistry_btn mayhen_admin_palmistry_btn--primary">
                                Lưu &amp; Kích Hoạt Phiên Bản Mới
                            </button>
                        </div>
                    </form>
                </div>
            @endforeach
        </div>

        <div class="mayhen_admin_palmistry_card">
            <div class="mayhen_admin_palmistry_card_head">
                <div>
                    <h3 class="mayhen_admin_palmistry_card_title">50 Nhật Ký Gọi AI Gần Nhất (Palmistry AI Logs)</h3>
                    <p class="mayhen_admin_palmistry_card_desc">Ghi nhận đầy đủ model, trạng thái HTTP, độ trễ và token thực tế.</p>
                </div>
            </div>
            <div class="mayhen_admin_palmistry_table_wrap">
                <table class="mayhen_admin_palmistry_table">
                    <thead>
                        <tr>
                            <th>Thời điểm</th>
                            <th>Req ID</th>
                            <th>Giai đoạn</th>
                            <th>Model</th>
                            <th>Trạng thái</th>
                            <th>Độ trễ</th>
                            <th>Tokens (In / Out)</th>
                            <th>Lỗi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($aiLogs as $log)
                            <tr>
                                <td>{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                                <td>#{{ $log->request_id ?? '—' }}</td>
                                <td><span class="mayhen_admin_palmistry_code">{{ $log->stage }}</span></td>
                                <td><span class="mayhen_admin_palmistry_code">{{ $log->model_alias }}</span></td>
                                <td>
                                    <span class="mayhen_admin_palmistry_badge {{ $log->status === 'SUCCESS' ? 'mayhen_admin_palmistry_badge--ok' : 'mayhen_admin_palmistry_badge--err' }}">
                                        {{ $log->status }}{{ $log->finish_reason ? ' (' . $log->finish_reason . ')' : '' }}
                                    </span>
                                </td>
                                <td>{{ number_format((int) $log->latency_ms) }} ms</td>
                                <td>{{ number_format((int) $log->input_tokens) }} / {{ number_format((int) $log->output_tokens) }}</td>
                                <td>
                                    @if ($log->error_code)
                                        @php
                                            $aiErrorHint = match ($log->error_code) {
                                                'PROVIDER_AUTH_ERROR' => 'HTTP 401/403 từ 9Router upstream (kiểm tra tài khoản OAuth/API key)',
                                                'PROVIDER_RATE_LIMIT' => 'HTTP 429 quá tải / giới hạn tốc độ từ nhà cung cấp AI',
                                                'PROVIDER_TIMEOUT' => 'AI xử lý quá thời gian Timeout cấu hình',
                                                'PROVIDER_CONNECTION_ERROR' => 'Lỗi kết nối mạng tới máy chủ 9Router',
                                                'CIRCUIT_OPEN' => 'Mạch bảo vệ tự ngắt 60s do >= 3 lỗi liên tiếp',
                                                'TRUNCATED_RESPONSE' => 'Phản hồi bị cắt ngắn do chạm trần Max Tokens',
                                                'INVALID_JSON_ENVELOPE', 'MALFORMED_JSON', 'DUPLICATE_JSON_KEYS', 'NON_OBJECT_JSON' => 'AI trả về sai định dạng JSON chuẩn',
                                                'MODEL_NOT_FOUND' => 'Model alias chưa có trên 9Router',
                                                'PROVIDER_DISABLED' => '9Router đang tắt hoặc thiếu Base URL',
                                                default => null,
                                            };
                                        @endphp
                                        <span class="mayhen_admin_palmistry_code" style="color: #991b1b;">{{ $log->error_code }}</span>
                                        @if ($aiErrorHint)
                                            <div class="mayhen_admin_palmistry_help" style="margin-top: 3px;">{{ $aiErrorHint }}</div>
                                        @endif
                                    @else
                                        <span class="mayhen_admin_palmistry_help">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="mayhen_admin_palmistry_empty">Chưa có lượt gọi AI nào được ghi nhận.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TAB 5: PROMPT VERSIONS --}}
    @if ($activeTab === 'prompts')
        <div class="mayhen_admin_palmistry_card">
            <div class="mayhen_admin_palmistry_card_head">
                <div>
                    <h3 class="mayhen_admin_palmistry_card_title">Tạo Bản Nháp Prompt Mới (DRAFT)</h3>
                    <p class="mayhen_admin_palmistry_card_desc">Mọi thay đổi prompt đều được lưu thành phiên bản mới và có thể rollback bất cứ lúc nào.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('admin.palmistry.prompts.store') }}">
                @csrf
                <div class="mayhen_admin_palmistry_form_grid">
                    <div class="mayhen_admin_palmistry_field mayhen_admin_palmistry_field--full">
                        <label class="mayhen_admin_palmistry_label">Khóa Prompt</label>
                        <select name="prompt_key" required>
                            <option value="PALM_VISION_SYSTEM_V1">PALM_VISION_SYSTEM_V1 (AI 1 System)</option>
                            <option value="PALM_VISION_USER_V1">PALM_VISION_USER_V1 (AI 1 User)</option>
                            <option value="PALM_INTERPRETATION_SYSTEM_V1">PALM_INTERPRETATION_SYSTEM_V1 (AI 2 System)</option>
                            <option value="PALM_INTERPRETATION_USER_V1">PALM_INTERPRETATION_USER_V1 (AI 2 User)</option>
                        </select>
                    </div>
                    <div class="mayhen_admin_palmistry_field mayhen_admin_palmistry_field--full">
                        <label class="mayhen_admin_palmistry_label">Nội dung Prompt</label>
                        <textarea name="content" class="mayhen_admin_palmistry_textarea" required placeholder="Nhập nội dung prompt phiên bản mới..."></textarea>
                    </div>
                </div>
                <div class="mayhen_admin_palmistry_form_actions">
                    <button type="submit" class="mayhen_admin_palmistry_btn mayhen_admin_palmistry_btn--primary">Tạo Bản Nháp (DRAFT)</button>
                </div>
            </form>
        </div>

        <div class="mayhen_admin_palmistry_card">
            <div class="mayhen_admin_palmistry_card_head">
                <div>
                    <h3 class="mayhen_admin_palmistry_card_title">Danh Sách Phiên Bản Prompt</h3>
                    <p class="mayhen_admin_palmistry_card_desc">Hỗ trợ kích hoạt hoặc quay lại (rollback) bất kỳ phiên bản trước nào.</p>
                </div>
            </div>
            <div class="mayhen_admin_palmistry_table_wrap">
                <table class="mayhen_admin_palmistry_table">
                    <thead>
                        <tr>
                            <th>Khóa Prompt</th>
                            <th>Phiên bản</th>
                            <th>Trạng thái</th>
                            <th>Nội dung</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($promptVersions as $pv)
                            <tr>
                                <td><span class="mayhen_admin_palmistry_code">{{ $pv->prompt_key }}</span></td>
                                <td><strong>v{{ $pv->version }}</strong></td>
                                <td>
                                    <span class="mayhen_admin_palmistry_badge {{ $pv->status === 'ACTIVE' ? 'mayhen_admin_palmistry_badge--ok' : ($pv->status === 'DRAFT' ? 'mayhen_admin_palmistry_badge--warn' : 'mayhen_admin_palmistry_badge--neutral') }}">
                                        {{ $pv->status }}
                                    </span>
                                </td>
                                <td>
                                    <div class="mayhen_admin_palmistry_prompt_preview">{{ $pv->content }}</div>
                                    <button type="button" class="mayhen_admin_palmistry_btn mayhen_admin_palmistry_btn--sm" data-palm-toggle-prompt>Xem đầy đủ</button>
                                </td>
                                <td>
                                    @if ($pv->status !== 'ACTIVE')
                                        <form method="POST" action="{{ route('admin.palmistry.prompts.activate', ['prompt' => $pv->id]) }}">
                                            @csrf
                                            <button type="submit" class="mayhen_admin_palmistry_btn mayhen_admin_palmistry_btn--primary mayhen_admin_palmistry_btn--sm">
                                                Kích hoạt / Rollback
                                            </button>
                                        </form>
                                    @else
                                        <span class="mayhen_admin_palmistry_help">Đang hoạt động</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TAB 6: KNOWLEDGE BASE & SOURCE REGISTRY --}}
    @if ($activeTab === 'knowledge')
        <div class="mayhen_admin_palmistry_card">
            <div class="mayhen_admin_palmistry_card_head">
                <div>
                    <h3 class="mayhen_admin_palmistry_card_title">Source Registry ({{ $sources->count() }} Nguồn Tham Khảo Đã Kiểm Duyệt)</h3>
                    <p class="mayhen_admin_palmistry_card_desc">Ghi rõ tác giả, ấn bản, giấy phép và giới hạn học thuật — không xem là bằng chứng dự đoán tương lai.</p>
                </div>
            </div>
            <div class="mayhen_admin_palmistry_table_wrap">
                <table class="mayhen_admin_palmistry_table">
                    <thead>
                        <tr>
                            <th>Source ID</th>
                            <th>Tác phẩm &amp; Tác giả</th>
                            <th>Trường phái / Phương pháp</th>
                            <th>Giấy phép</th>
                            <th>Giới hạn</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sources as $src)
                            <tr>
                                <td><span class="mayhen_admin_palmistry_code">{{ $src->source_key }}</span></td>
                                <td><strong>{{ $src->title }}</strong><br><span class="mayhen_admin_palmistry_help">{{ $src->author }} · {{ $src->edition }}</span></td>
                                <td><span class="mayhen_admin_palmistry_code">{{ $src->method_family }}</span></td>
                                <td><span class="mayhen_admin_palmistry_badge mayhen_admin_palmistry_badge--ok">{{ $src->license }}</span></td>
                                <td>{{ $src->limitations }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mayhen_admin_palmistry_card">
            <div class="mayhen_admin_palmistry_card_head">
                <div>
                    <h3 class="mayhen_admin_palmistry_card_title">Bảng Quy Tắc Diễn Giải Truyền Thống ({{ $rules->count() }} Luật)</h3>
                    <p class="mayhen_admin_palmistry_card_desc">AI 2 chỉ được phép diễn đạt trong phạm vi các Rule ID đã được Rule Engine đối khớp từ Canonical Data.</p>
                </div>
            </div>
            <div class="mayhen_admin_palmistry_table_wrap">
                <table class="mayhen_admin_palmistry_table">
                    <thead>
                        <tr>
                            <th>Rule ID</th>
                            <th>Đặc điểm</th>
                            <th>Diễn giải truyền thống</th>
                            <th>Lưu ý cấm / Giới hạn</th>
                            <th>Nguồn</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rules as $rule)
                            <tr>
                                <td><span class="mayhen_admin_palmistry_code">{{ $rule->rule_key }}</span></td>
                                <td><span class="mayhen_admin_palmistry_code">{{ $rule->feature_type }}</span></td>
                                <td>{{ $rule->traditional_interpretation }}</td>
                                <td><span class="mayhen_admin_palmistry_help">{{ $rule->contraindications }}</span></td>
                                <td><span class="mayhen_admin_palmistry_code">{{ $rule->source?->source_key ?? '—' }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- TAB 7: SETTINGS, QUOTA & RETENTION --}}
    @if ($activeTab === 'settings')
        <div class="mayhen_admin_palmistry_card">
            <div class="mayhen_admin_palmistry_card_head">
                <div>
                    <h3 class="mayhen_admin_palmistry_card_title">Cấu Hình Gói Cước, Cooldown, Chất Lượng Ảnh &amp; Lưu Trữ</h3>
                    <p class="mayhen_admin_palmistry_card_desc">Mọi thay đổi đều được ghi nhật ký Audit Log ngay lập tức.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('admin.palmistry.settings.update') }}">
                @csrf
                <div class="mayhen_admin_palmistry_form_grid">
                    <div class="mayhen_admin_palmistry_field">
                        <label class="mayhen_admin_palmistry_checkbox_row">
                            <input type="checkbox" name="free_access_enabled" value="1" @checked(!empty($allSettings['free_access_enabled']))>
                            <span>Cho phép tài khoản Free phân tích ảnh (Mặc định: Tắt)</span>
                        </label>
                    </div>
                    <div class="mayhen_admin_palmistry_field">
                        <label class="mayhen_admin_palmistry_checkbox_row">
                            <input type="checkbox" name="global_kill_switch" value="1" @checked(!empty($allSettings['global_kill_switch']))>
                            <span>Bật Kill-Switch khẩn cấp (Tạm dừng toàn bộ phân tích AI)</span>
                        </label>
                    </div>
                    <div class="mayhen_admin_palmistry_field">
                        <label class="mayhen_admin_palmistry_label">Hạn mức gói Premium (lượt / toàn kỳ gói)</label>
                        <input type="number" name="premium_period_limit" min="0" max="50" value="{{ $allSettings['premium_period_limit'] ?? 1 }}" required>
                    </div>
                    <div class="mayhen_admin_palmistry_field">
                        <label class="mayhen_admin_palmistry_label">Chế độ thực thi Pipeline</label>
                        <select name="execution_mode" required>
                            <option value="sync" @selected(($allSettings['execution_mode'] ?? 'sync') === 'sync')>sync (Chạy trực tiếp — phù hợp hosting cPanel không có Queue Worker)</option>
                            <option value="queue" @selected(($allSettings['execution_mode'] ?? 'sync') === 'queue')>queue (Chạy nền qua Queue Worker)</option>
                        </select>
                    </div>
                    <div class="mayhen_admin_palmistry_field">
                        <label class="mayhen_admin_palmistry_label">Hạn mức gói Plus (lượt / ngày)</label>
                        <input type="number" name="plus_daily_limit" min="0" max="100" value="{{ $allSettings['plus_daily_limit'] ?? 3 }}" required>
                    </div>
                    <div class="mayhen_admin_palmistry_field">
                        <label class="mayhen_admin_palmistry_label">Cooldown gói Plus (giây — mặc định 900 = 15 phút)</label>
                        <input type="number" name="plus_cooldown_seconds" min="0" max="86400" value="{{ $allSettings['plus_cooldown_seconds'] ?? 900 }}" required>
                    </div>
                    <div class="mayhen_admin_palmistry_field">
                        <label class="mayhen_admin_palmistry_label">Hạn mức gói Pro (lượt / ngày)</label>
                        <input type="number" name="pro_daily_limit" min="0" max="200" value="{{ $allSettings['pro_daily_limit'] ?? 10 }}" required>
                    </div>
                    <div class="mayhen_admin_palmistry_field">
                        <label class="mayhen_admin_palmistry_label">Cooldown gói Pro (giây — mặc định 300 = 5 phút)</label>
                        <input type="number" name="pro_cooldown_seconds" min="0" max="86400" value="{{ $allSettings['pro_cooldown_seconds'] ?? 300 }}" required>
                    </div>
                    <div class="mayhen_admin_palmistry_field">
                        <label class="mayhen_admin_palmistry_label">Giới hạn số lần thử thất bại / giờ / user</label>
                        <input type="number" name="max_attempts_per_hour" min="3" max="200" value="{{ $allSettings['max_attempts_per_hour'] ?? 15 }}" required>
                    </div>
                    <div class="mayhen_admin_palmistry_field">
                        <label class="mayhen_admin_palmistry_label">Ngân sách AI tối đa / ngày (USD)</label>
                        <input type="number" step="0.5" name="daily_cost_limit_usd" min="1" max="10000" value="{{ $allSettings['daily_cost_limit_usd'] ?? 25 }}" required>
                    </div>
                    <div class="mayhen_admin_palmistry_field">
                        <label class="mayhen_admin_palmistry_label">Ngưỡng độ nét Laplacian tối thiểu</label>
                        <input type="number" step="0.5" name="blur_laplacian_min" min="1" max="200" value="{{ $allSettings['blur_laplacian_min'] ?? 28 }}" required>
                    </div>
                    <div class="mayhen_admin_palmistry_field">
                        <label class="mayhen_admin_palmistry_label">Giữ ảnh Quarantine (giờ)</label>
                        <input type="number" name="retention_quarantine_hours" min="1" max="72" value="{{ $allSettings['retention_quarantine_hours'] ?? 24 }}" required>
                    </div>
                    <div class="mayhen_admin_palmistry_field">
                        <label class="mayhen_admin_palmistry_label">Giữ ảnh Rejected (ngày)</label>
                        <input type="number" name="retention_rejected_days" min="1" max="60" value="{{ $allSettings['retention_rejected_days'] ?? 7 }}" required>
                    </div>
                    <div class="mayhen_admin_palmistry_field">
                        <label class="mayhen_admin_palmistry_label">Giữ ảnh Accepted (ngày)</label>
                        <input type="number" name="retention_accepted_days" min="7" max="730" value="{{ $allSettings['retention_accepted_days'] ?? 90 }}" required>
                    </div>
                </div>
                <div class="mayhen_admin_palmistry_form_actions">
                    <button type="submit" class="mayhen_admin_palmistry_btn mayhen_admin_palmistry_btn--primary">Lưu Cấu Hình</button>
                </div>
            </form>
        </div>

        <div class="mayhen_admin_palmistry_card">
            <div class="mayhen_admin_palmistry_card_head">
                <div>
                    <h3 class="mayhen_admin_palmistry_card_title">Dọn Dẹp Dữ Liệu Riêng Tư Quá Hạn (Retention Pruning)</h3>
                    <p class="mayhen_admin_palmistry_card_desc">Lệnh <code>mayhen:prune-palmistry-data</code> chạy tự động mỗi ngày lúc 04:00, hoặc kích hoạt thủ công tại đây.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('admin.palmistry.prune') }}">
                @csrf
                <button type="submit" class="mayhen_admin_palmistry_btn mayhen_admin_palmistry_btn--danger">
                    Chạy Dọn Dẹp Dữ Liệu Quá Hạn Ngay
                </button>
            </form>
        </div>
    @endif

    {{-- TAB 8: AUDIT LOGS --}}
    @if ($activeTab === 'audit')
        <div class="mayhen_admin_palmistry_card">
            <div class="mayhen_admin_palmistry_card_head">
                <div>
                    <h3 class="mayhen_admin_palmistry_card_title">50 Nhật Ký Quản Trị Gần Nhất (Palmistry Audit Logs)</h3>
                    <p class="mayhen_admin_palmistry_card_desc">Theo dõi mọi thay đổi cấu hình, phiên bản model, prompt và xử lý lạm dụng.</p>
                </div>
            </div>
            <div class="mayhen_admin_palmistry_table_wrap">
                <table class="mayhen_admin_palmistry_table">
                    <thead>
                        <tr>
                            <th>Thời điểm</th>
                            <th>Quản trị viên</th>
                            <th>Hành động</th>
                            <th>Đối tượng</th>
                            <th>Chi tiết thay đổi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($auditLogs as $audit)
                            <tr>
                                <td>{{ $audit->occurred_at?->format('d/m/Y H:i:s') }}</td>
                                <td>{{ $audit->actor?->name ?? 'System' }}</td>
                                <td><span class="mayhen_admin_palmistry_code">{{ $audit->action }}</span></td>
                                <td>{{ $audit->target_type }} #{{ $audit->target_id }}</td>
                                <td><span class="mayhen_admin_palmistry_code">{{ json_encode($audit->changed_fields, JSON_UNESCAPED_UNICODE) }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="mayhen_admin_palmistry_empty">Chưa có nhật ký quản trị nào.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/admin/js/pages/palmistry.js') }}"></script>
@endpush
