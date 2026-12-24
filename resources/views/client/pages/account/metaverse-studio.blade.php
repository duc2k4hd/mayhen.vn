@extends('client.layouts.master')

@php
    $groomName = $wedding->groom_name ?? 'Chú Rể';
    $brideName = $wedding->bride_name ?? 'Cô Dâu';
    $pageTitle = 'Wedding Control Center 3D — ' . $groomName . ' & ' . $brideName;
    $vnTz = $event ? $event->getVietnamTimezone() : (string) config('metaverse.timezone', 'Asia/Ho_Chi_Minh');
    $canonicalWeddingDate = $event ? $event->getCanonicalWeddingDate() : ($wedding?->wedding_date ? \Carbon\Carbon::createFromFormat('Y-m-d', $wedding->wedding_date->format('Y-m-d'), $vnTz) : null);
@endphp

@section('page_title', $pageTitle)
@section('hide_chrome', '1')
@section('body_class', 'mayhen_metaverse_studio_body')
@section('main_class', 'mayhen_metaverse_studio_main')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/metaverse-studio.css') }}">
@endpush

@section('content')
<div
    class="mayhen_metaverse_studio"
    data-mv-studio
    data-csrf="{{ csrf_token() }}"
    @if($event)
        data-event-id="{{ $event->id }}"
        data-settings-url="{{ route('account.metaverse.settings', $event->id) }}"
        data-sync-url="{{ route('account.metaverse.sync', $event->id) }}"
        data-codes-url="{{ route('account.metaverse.codes.store', $event->id) }}"
        data-timeline-url="{{ route('account.metaverse.timeline.store', $event->id) }}"
        data-tables-url="{{ route('account.metaverse.tables.mapping', $event->id) }}"
        data-moderation-url="{{ route('account.metaverse.moderation', $event->id) }}"
        data-announcement-url="{{ route('account.metaverse.announcement', $event->id) }}"
        data-live-start-url="{{ route('account.metaverse.livestream.start', $event->id) }}"
        data-live-frame-url="{{ route('account.metaverse.livestream.frame', $event->id) }}"
        data-live-audio-url="{{ route('account.metaverse.livestream.audio', $event->id) }}"
        data-live-stop-url="{{ route('account.metaverse.livestream.stop', $event->id) }}"
        data-mc-terminate-base="{{ url('/tai-khoan/api/metaverse/'.$event->id.'/mc') }}"
    @endif
>
    <header class="mayhen_metaverse_topbar">
        <div class="mayhen_metaverse_topbar_left">
            <a href="{{ route('account.invitations') }}" class="mayhen_metaverse_back_btn">← Thiệp Của Tôi</a>
            <div>
                <h1 class="mayhen_metaverse_heading">Mayhen Wedding Metaverse — Trung Tâm Điều Hành 3D</h1>
                <p class="mayhen_metaverse_sub">
                    {{ $groomName }} &amp; {{ $brideName }} &bull; Gói hiện tại: <strong>{{ $effectivePlanLabel }}</strong>
                    &bull; Bộ đệm đồng bộ: <code>{{ strtoupper($cacheDriver) }}</code>
                </p>
            </div>
        </div>
        <div class="mayhen_metaverse_topbar_actions">
            @if($event)
                <a href="{{ route('metaverse.memory.show', $event->slug) }}" target="_blank" class="mayhen_metaverse_btn mayhen_metaverse_btn--ghost">
                    ✨ Trang Kỷ Niệm ↗
                </a>
                <a href="{{ route('metaverse.world.show', $event->slug) }}" target="_blank" class="mayhen_metaverse_btn mayhen_metaverse_btn--gold">
                    Vào Không Gian 3D (Xem Trước / Trực Tiếp) ↗
                </a>
            @endif
        </div>
    </header>

    @if(session('success'))
        <div class="mayhen_metaverse_alert mayhen_metaverse_alert--success" role="status">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mayhen_metaverse_alert mayhen_metaverse_alert--error" role="alert">{{ session('error') }}</div>
    @endif

    <div class="mayhen_metaverse_toast" data-mv-toast hidden role="status" aria-live="polite"></div>

    @if(!$hasProAccess)
        {{-- PRO Gate UI --}}
        <section class="mayhen_metaverse_gate_card">
            <span class="mayhen_metaverse_pill mayhen_metaverse_pill--pro">CHỈ DÀNH CHO GÓI {{ mb_strtoupper(app(\App\Services\FeatureAccess::class)->planName('metaverse')) }}</span>
            <h2 class="mayhen_metaverse_gate_title">Khởi tạo Đám Cưới Online 3D — Mayhen Wedding Metaverse</h2>
            <p class="mayhen_metaverse_gate_desc">
                Biến thiệp cưới của bạn thành Cung Điện Tiệc Cưới 3D thời gian thực hoạt động trọn vẹn 72 giờ:
                tự động kế thừa toàn bộ ảnh cưới, bàn tiệc, khách mời VIP, lịch trình tự động, mã tham gia bảo mật và điều phối trực tiếp trên trình duyệt không cần cài app.
            </p>
            <div class="mayhen_metaverse_gate_actions">
                <a href="{{ route('checkout.show', app(\App\Services\FeatureAccess::class)->checkoutSlug('metaverse')) }}" class="mayhen_metaverse_btn mayhen_metaverse_btn--primary">
                    Nâng Cấp Gói {{ mb_strtoupper(app(\App\Services\FeatureAccess::class)->planName('metaverse')) }} Ngay
                </a>
                <a href="{{ route('account.invitations') }}" class="mayhen_metaverse_btn mayhen_metaverse_btn--ghost">
                    Quay Lại Quản Lý Thiệp
                </a>
            </div>
        </section>
    @elseif(!$event)
        {{-- One-click Auto-Hydrated Creation Panel --}}
        <section class="mayhen_metaverse_create_card">
            <span class="mayhen_metaverse_pill mayhen_metaverse_pill--active">ĐỦ ĐIỀU KIỆN TẠO ĐÁM CƯỚI 3D</span>
            <h2 class="mayhen_metaverse_gate_title">Tạo Đám Cưới Online 3D Từ Thiệp Của Bạn</h2>
            <p class="mayhen_metaverse_gate_desc">
                Hệ thống sẽ tự động lấy toàn bộ thông tin đã có trên thiệp (<strong>{{ $groomName }} &amp; {{ $brideName }}</strong>,
                {{ $wedding?->guests?->count() ?? 0 }} khách mời, {{ $weddingTables->count() }} bàn tiệc, album ảnh, nhạc nền &amp; lời chúc) —
                bạn không cần nhập lại bất kỳ dữ liệu nào. Khung hoạt động chuẩn 72 giờ theo giờ Việt Nam (<code>05:00</code> ngày trước lễ cưới).
            </p>

            <form action="{{ route('account.metaverse.create', $invitation->id) }}" method="POST" class="mayhen_metaverse_create_form">
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

                <div class="mayhen_metaverse_venue_grid">
                    @foreach($venues as $v)
                        <label class="mayhen_metaverse_venue_option">
                            <input type="radio" name="venue_slug" value="{{ $v->slug }}" @checked($loop->first)>
                            <div class="mayhen_metaverse_venue_box">
                                <strong class="mayhen_metaverse_venue_name">{{ $v->name }}</strong>
                                <span class="mayhen_metaverse_venue_meta">{{ $v->max_official_tables }} bàn tiệc (160 ghế) &bull; Màn hình LED 16:9 &bull; 360° Thành phố</span>
                                <p class="mayhen_metaverse_venue_desc">{{ $v->description }}</p>
                            </div>
                        </label>
                    @endforeach
                </div>

                <div class="mayhen_metaverse_gate_actions">
                    <button type="submit" class="mayhen_metaverse_btn mayhen_metaverse_btn--primary" @disabled($isInvitationExpired)>
                        Khởi Tạo Đám Cưới Online 3D Ngay
                    </button>
                </div>
            </form>
        </section>
    @else
        {{-- Full Wedding Control Center --}}
        <div class="mayhen_metaverse_kpi_grid">
            <article class="mayhen_metaverse_kpi">
                <span class="mayhen_metaverse_kpi_label">Trạng Thái Sự Kiện</span>
                <strong class="mayhen_metaverse_kpi_value">{{ $event->status_label }}</strong>
                <span class="mayhen_metaverse_kpi_sub">Mã: {{ strtoupper($event->status) }}</span>
            </article>
            <article class="mayhen_metaverse_kpi">
                <span class="mayhen_metaverse_kpi_label">Khung Hoạt Động (72 Giờ • Giờ VN)</span>
                <strong class="mayhen_metaverse_kpi_value">
                    {{ $event->opens_at->copy()->setTimezone($vnTz)->format('H:i d/m') }}
                    →
                    {{ $event->closes_at->copy()->setTimezone($vnTz)->format('H:i d/m') }}
                </strong>
                <span class="mayhen_metaverse_kpi_sub">
                    Chính lễ: <strong>{{ $canonicalWeddingDate?->format('d/m/Y') ?? '—' }}</strong> &bull; GMT+7 (Asia/Ho_Chi_Minh)
                </span>
            </article>
            <article class="mayhen_metaverse_kpi">
                <span class="mayhen_metaverse_kpi_label">Khách Đang Online / Ghế Đang Ngồi</span>
                <strong class="mayhen_metaverse_kpi_value">{{ $onlineCount }} online / {{ count($occupiedSeats) }} ghế</strong>
                <span class="mayhen_metaverse_kpi_sub">Tổng {{ $event->participants->count() }} khách đã tham dự</span>
            </article>
            <article class="mayhen_metaverse_kpi">
                <span class="mayhen_metaverse_kpi_label">Đường Dẫn Đám Cưới 3D</span>
                <div class="mayhen_metaverse_link_row">
                    <input type="text" readonly class="mayhen_metaverse_input" value="{{ route('metaverse.world.show', $event->slug) }}" data-mv-share-link>
                    <button type="button" class="mayhen_metaverse_btn mayhen_metaverse_btn--sm" data-mv-copy-link>Copy</button>
                </div>
            </article>
        </div>

        @if(!empty($issuedCodesFlash))
            <section class="mayhen_metaverse_card mayhen_metaverse_card--highlight">
                <h2 class="mayhen_metaverse_card_title">Bộ Mã Tham Gia Khởi Tạo Lần Đầu (Vui lòng lưu lại ngay)</h2>
                <p class="mayhen_metaverse_card_hint">Vì lý do bảo mật, mã gốc chỉ hiển thị 1 lần duy nhất tại đây (hệ thống lưu mã băm SHA-256).</p>
                <div class="mayhen_metaverse_issued_grid">
                    @foreach($issuedCodesFlash as $ic)
                        <div class="mayhen_metaverse_issued_item">
                            <span>{{ $ic['label'] ?? $ic['type'] }}</span>
                            <code>{{ $ic['plain_code'] }}</code>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <nav class="mayhen_metaverse_tabs" role="tablist">
            <button type="button" class="mayhen_metaverse_tab is-active" data-mv-tab="overview">1. Thông Tin &amp; Đồng Bộ</button>
            <button type="button" class="mayhen_metaverse_tab" data-mv-tab="codes">2. Mã Tham Gia ({{ $event->accessCodes->count() }})</button>
            <button type="button" class="mayhen_metaverse_tab" data-mv-tab="tables">3. Bàn Tiệc 3D ({{ $event->tableMappings->count() }})</button>
            <button type="button" class="mayhen_metaverse_tab" data-mv-tab="timeline">4. Lịch Trình ({{ $event->timelineItems->count() }})</button>
            <button type="button" class="mayhen_metaverse_tab" data-mv-tab="stage">5. Livestream &amp; Sân Khấu</button>
            <button type="button" class="mayhen_metaverse_tab" data-mv-tab="commerce">6. Quà 3D &amp; MC ({{ $giftOrders->count() + $mcBookings->count() }})</button>
            <button type="button" class="mayhen_metaverse_tab" data-mv-tab="audit">7. Nhật Ký Kiểm Toán</button>
        </nav>

        {{-- TAB 1: Profile Overrides & Safe-Merge Sync --}}
        <section class="mayhen_metaverse_panel is-active" data-mv-panel="overview">
            <div class="mayhen_metaverse_grid_2">
                <div class="mayhen_metaverse_card">
                    <h2 class="mayhen_metaverse_card_title">Tùy Chỉnh Riêng Cho Đám Cưới 3D (Không Sửa Thiệp Gốc)</h2>
                    <p class="mayhen_metaverse_card_hint">
                        Các trường bạn chỉnh tại đây sẽ được đánh dấu tùy chỉnh riêng và không bị ghi đè khi bấm Đồng Bộ An Toàn.
                    </p>
                    <form class="mayhen_metaverse_form" data-mv-settings-form>
                        <label class="mayhen_metaverse_field">
                            <span>Tiêu đề hiển thị trong cung điện 3D</span>
                            <input type="text" name="event_title" class="mayhen_metaverse_input" value="{{ $effectiveProfile['event_title'] ?? '' }}" maxlength="160">
                        </label>
                        <div class="mayhen_metaverse_form_row">
                            <label class="mayhen_metaverse_field">
                                <span>Tên Chú Rể</span>
                                <input type="text" name="groom_name" class="mayhen_metaverse_input" value="{{ $effectiveProfile['groom_name'] ?? '' }}">
                            </label>
                            <label class="mayhen_metaverse_field">
                                <span>Tên Cô Dâu</span>
                                <input type="text" name="bride_name" class="mayhen_metaverse_input" value="{{ $effectiveProfile['bride_name'] ?? '' }}">
                            </label>
                        </div>
                        <label class="mayhen_metaverse_field">
                            <span>Ngày Tổ Chức Hôn Lễ (tự tính khung mở cửa 72 giờ từ 05:00 ngày trước lễ, giờ Việt Nam)</span>
                            <input type="date" name="wedding_date" class="mayhen_metaverse_input" value="{{ $canonicalWeddingDate?->format('Y-m-d') ?? ($effectiveProfile['wedding_date'] ?? '') }}">
                        </label>
                        <label class="mayhen_metaverse_field">
                            <span>Tên Địa Điểm / Sảnh</span>
                            <input type="text" name="venue_name" class="mayhen_metaverse_input" value="{{ $effectiveProfile['venue_name'] ?? '' }}">
                        </label>
                        <label class="mayhen_metaverse_field">
                            <span>Link Video Cưới (tùy chọn, YouTube / MP4)</span>
                            <input type="url" name="wedding_video_url" class="mayhen_metaverse_input" value="{{ $effectiveProfile['wedding_video_url'] ?? '' }}" placeholder="https://youtu.be/... hoặc link .mp4">
                            <small class="mayhen_metaverse_card_hint">Gắn link YouTube/MP4 sẽ phát &amp; lặp tự động trên <strong>màn hình LED bên phải</strong> sân khấu. Để trống: cả 2 màn hiển thị ảnh cưới mặc định. Khi phát <strong>Livestream</strong>: cả 2 màn tự động chuyển sang Livestream.</small>
                        </label>
                        <div class="mayhen_metaverse_toggles">
                            <label class="mayhen_metaverse_check">
                                <input type="checkbox" name="allow_public_access" value="1" @checked(!empty($event->settings_json['allow_public_access']))>
                                <span>Cho phép khách công khai vào không cần mã riêng</span>
                            </label>
                            <label class="mayhen_metaverse_check">
                                <input type="checkbox" name="enable_paid_mc" value="1" @checked(!empty($event->settings_json['enable_paid_mc']))>
                                <span>Bật tính năng Thuê Quyền Làm MC Trực Tiếp (VietQR Tự Động)</span>
                            </label>
                            <label class="mayhen_metaverse_check">
                                <input type="checkbox" name="enable_fireworks" value="1" @checked(!empty($event->settings_json['enable_fireworks']))>
                                <span>Bật hiệu ứng pháo điện &amp; pháo hoa lễ đường</span>
                            </label>
                        </div>
                        <button type="submit" class="mayhen_metaverse_btn mayhen_metaverse_btn--primary">Lưu Cấu Hình 3D</button>
                    </form>
                </div>

                <div class="mayhen_metaverse_card">
                    <h2 class="mayhen_metaverse_card_title">Đồng Bộ Dữ Liệu Từ Thiệp Cưới Gốc</h2>
                    <p class="mayhen_metaverse_card_hint">
                        Lần đồng bộ gần nhất: <strong>{{ $event->last_synced_from_invitation_at?->copy()->setTimezone($vnTz)->format('H:i d/m/Y') ?? 'Chưa đồng bộ' }}</strong> (Giờ Việt Nam)
                    </p>
                    <p class="mayhen_metaverse_card_hint">
                        Trường đã tùy chỉnh riêng (được bảo vệ):
                        <strong>{{ !empty($event->customized_fields_json) ? implode(', ', $event->customized_fields_json) : 'Chưa có' }}</strong>
                    </p>
                    <div class="mayhen_metaverse_btn_stack">
                        <button type="button" class="mayhen_metaverse_btn mayhen_metaverse_btn--gold" data-mv-sync="safe_merge">
                            Đồng Bộ An Toàn (Giữ Nguyên Trường Đã Tùy Chỉnh)
                        </button>
                        <button type="button" class="mayhen_metaverse_btn mayhen_metaverse_btn--ghost" data-mv-sync="force_overwrite">
                            Ghi Đè Toàn Bộ Theo Thiệp Gốc
                        </button>
                    </div>
                </div>
            </div>
        </section>

        {{-- TAB 2: 9 Types of Access Codes --}}
        <section class="mayhen_metaverse_panel" data-mv-panel="codes">
            <div class="mayhen_metaverse_card">
                <h2 class="mayhen_metaverse_card_title">Tạo Mã Tham Gia Mới (9 Loại Quyền Chuẩn)</h2>
                <form class="mayhen_metaverse_inline_form" data-mv-code-form>
                    <select name="code_type" class="mayhen_metaverse_input">
                        @foreach($codeTypes as $ct)
                            <option value="{{ $ct }}">{{ \App\Models\MetaverseAccessCode::typeLabel($ct) }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="label" class="mayhen_metaverse_input" placeholder="Nhãn mô tả (VD: Nhóm Bạn Đại Học)">
                    <input type="number" name="max_uses" class="mayhen_metaverse_input" placeholder="Giới hạn lượt (trống = KGH)" min="1">
                    <select name="guest_id" class="mayhen_metaverse_input">
                        <option value="">-- Không gắn khách riêng --</option>
                        @foreach($guests as $g)
                            <option value="{{ $g->id }}">{{ $g->name }} ({{ $g->table_name ?: 'Chưa xếp bàn' }})</option>
                        @endforeach
                    </select>
                    <button type="submit" class="mayhen_metaverse_btn mayhen_metaverse_btn--primary">Tạo Mã</button>
                </form>

                <div class="mayhen_metaverse_new_code_box" data-mv-new-code-box hidden></div>

                <div class="mayhen_metaverse_table_wrap">
                    <table class="mayhen_metaverse_table">
                        <thead>
                            <tr>
                                <th>Loại Mã</th>
                                <th>Nhãn</th>
                                <th>Mã Hiển Thị</th>
                                <th>Quyền Cấp</th>
                                <th>Đã Dùng</th>
                                <th>Trạng Thái</th>
                                <th>Thao Tác</th>
                            </tr>
                        </thead>
                        <tbody data-mv-codes-tbody>
                            @foreach($event->accessCodes as $code)
                                <tr>
                                    <td>{{ \App\Models\MetaverseAccessCode::typeLabel($code->code_type) }}</td>
                                    <td>{{ $code->label }}</td>
                                    <td><code>{{ $code->code_preview }}</code></td>
                                    <td>{{ strtoupper($code->role_granted) }} @if($code->grants_vip)<span class="mayhen_metaverse_badge_vip">VIP</span>@endif</td>
                                    <td>{{ $code->used_count }} / {{ $code->max_uses ?? '∞' }}</td>
                                    <td>{{ $code->revoked_at ? 'Đã thu hồi' : 'Hiệu lực' }}</td>
                                    <td>
                                        @if(!$code->revoked_at)
                                            <button type="button" class="mayhen_metaverse_btn mayhen_metaverse_btn--danger mayhen_metaverse_btn--xs" data-mv-revoke-code="{{ route('account.metaverse.codes.revoke', [$event->id, $code->id]) }}">Thu hồi</button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        {{-- TAB 3: 16 Banquet Tables Mapped to wedding_tables --}}
        <section class="mayhen_metaverse_panel" data-mv-panel="tables">
            <div class="mayhen_metaverse_card">
                <div class="mayhen_metaverse_card_head">
                    <div>
                        <h2 class="mayhen_metaverse_card_title">Ánh Xạ Bàn Tiệc Thiệp Cưới ↔ 16 Bàn 3D (160 Ghế)</h2>
                        <p class="mayhen_metaverse_card_hint">Tái sử dụng trực tiếp dữ liệu từ Sơ Đồ Bàn Tiệc gốc (không nhân bản dữ liệu). Ghế VIP được bảo vệ tại server.</p>
                    </div>
                    <a href="{{ route('seating.index', $invitation->id) }}" class="mayhen_metaverse_btn mayhen_metaverse_btn--ghost mayhen_metaverse_btn--sm">Mở Sơ Đồ Xếp Bàn 2D ↗</a>
                </div>
                <div class="mayhen_metaverse_table_wrap">
                    <table class="mayhen_metaverse_table">
                        <thead>
                            <tr>
                                <th>Slot 3D</th>
                                <th>Tọa Độ (X, Z)</th>
                                <th>Liên Kết Bàn Gốc</th>
                                <th>Tên Hiển Thị 3D</th>
                                <th>Phân Loại</th>
                                <th>Quyền Ngồi</th>
                                <th>Ghế Đã Gán</th>
                                <th>Lưu</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($event->tableMappings as $map)
                                <tr data-mv-table-row="{{ $map->id }}">
                                    <td><code>{{ $map->venue_slot_key }}</code></td>
                                    <td>({{ number_format($map->pos_x, 2) }}, {{ number_format($map->pos_z, 2) }})</td>
                                    <td>
                                        <select class="mayhen_metaverse_input mayhen_metaverse_input--sm" data-field="wedding_table_id">
                                            <option value="">-- Tự do --</option>
                                            @foreach($weddingTables as $wt)
                                                <option value="{{ $wt->id }}" @selected((int) $map->wedding_table_id === (int) $wt->id)>{{ $wt->name }} ({{ $wt->capacity }} ghế)</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td><input type="text" class="mayhen_metaverse_input mayhen_metaverse_input--sm" data-field="display_name" value="{{ $map->display_name }}"></td>
                                    <td>
                                        <select class="mayhen_metaverse_input mayhen_metaverse_input--sm" data-field="table_type">
                                            @foreach(['vip' => 'Bàn VIP', 'family' => 'Gia Đình', 'groom' => 'Nhà Trai', 'bride' => 'Nhà Gái', 'standard' => 'Khách Thường'] as $val => $lbl)
                                                <option value="{{ $val }}" @selected($map->table_type === $val)>{{ $lbl }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <select class="mayhen_metaverse_input mayhen_metaverse_input--sm" data-field="access_rule">
                                            @foreach(['open' => 'Tự do', 'vip_only' => 'Chỉ VIP', 'family_only' => 'Chỉ Gia đình', 'assigned_only' => 'Đúng khách xếp'] as $val => $lbl)
                                                <option value="{{ $val }}" @selected($map->access_rule === $val)>{{ $lbl }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>{{ $map->seats->whereNotNull('assigned_guest_id')->count() }} / {{ $map->seats->count() }}</td>
                                    <td><button type="button" class="mayhen_metaverse_btn mayhen_metaverse_btn--primary mayhen_metaverse_btn--xs" data-mv-save-table="{{ $map->id }}">Lưu</button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        {{-- TAB 4: Wedding Timeline Engine --}}
        <section class="mayhen_metaverse_panel" data-mv-panel="timeline">
            <div class="mayhen_metaverse_card">
                <h2 class="mayhen_metaverse_card_title">Lịch Trình Tự Động (Wedding Timeline Engine)</h2>
                <form class="mayhen_metaverse_inline_form" data-mv-timeline-form>
                    <select name="day_offset" class="mayhen_metaverse_input">
                        <option value="-1">Ngày Trước Lễ (D-1 • {{ $canonicalWeddingDate?->copy()->subDay()->format('d/m') }})</option>
                        <option value="0" selected>Ngày Chính Lễ (D0 • {{ $canonicalWeddingDate?->format('d/m') }})</option>
                        <option value="1">Ngày Sau Lễ (D+1 • {{ $canonicalWeddingDate?->copy()->addDay()->format('d/m') }})</option>
                        <option value="2">Rạng Sáng Khép Cổng (D+2 • {{ $canonicalWeddingDate?->copy()->addDays(2)->format('d/m') }})</option>
                    </select>
                    <input type="time" name="start_time" class="mayhen_metaverse_input" value="11:30" required>
                    <input type="time" name="end_time" class="mayhen_metaverse_input" value="12:30" required>
                    <input type="text" name="title" class="mayhen_metaverse_input" placeholder="Tên hoạt động..." required>
                    <select name="activity_type" class="mayhen_metaverse_input">
                        <option value="ceremony_start">Nghi thức hôn lễ</option>
                        <option value="couple_entrance">Cô dâu chú rể xuất hiện</option>
                        <option value="mc_speech">MC phát biểu</option>
                        <option value="food_service">Phục vụ món ăn</option>
                        <option value="dj_dance">DJ &amp; Khiêu vũ</option>
                        <option value="entertainment">Giải trí &amp; Giao lưu</option>
                    </select>
                    <select name="lighting_preset" class="mayhen_metaverse_input">
                        <option value="dawn">Bình minh</option>
                        <option value="morning">Buổi sáng</option>
                        <option value="noon" selected>Trưa rực rỡ</option>
                        <option value="sunset">Hoàng hôn</option>
                        <option value="night">Đêm Gala</option>
                    </select>
                    <button type="submit" class="mayhen_metaverse_btn mayhen_metaverse_btn--primary">Thêm Mục</button>
                </form>

                <div class="mayhen_metaverse_table_wrap">
                    <table class="mayhen_metaverse_table">
                        <thead>
                            <tr>
                                <th>Ngày (Giờ VN)</th>
                                <th>Khung Giờ (GMT+7)</th>
                                <th>Hoạt Động</th>
                                <th>Ánh Sáng</th>
                                <th>Ưu Tiên</th>
                                <th>Trạng Thái</th>
                                <th>Xóa</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($event->timelineItems as $ti)
                                @php
                                    $tiStartVn = $ti->starts_at->copy()->setTimezone($vnTz);
                                    $tiEndVn = $ti->ends_at->copy()->setTimezone($vnTz);
                                    $tiEndLabel = ($tiEndVn->format('H:i') === '00:00' && $tiEndVn->gt($tiStartVn)) ? '24:00' : $tiEndVn->format('H:i');
                                    $tiDayText = match ((int) $ti->day_offset) {
                                        -1 => 'D-1',
                                        0 => 'Chính lễ',
                                        default => 'D+'.$ti->day_offset,
                                    };
                                @endphp
                                <tr>
                                    <td>{{ $tiDayText }} ({{ $tiStartVn->format('d/m') }})</td>
                                    <td>{{ $tiStartVn->format('H:i') }} – {{ $tiEndLabel }}</td>
                                    <td>{{ $ti->title }}</td>
                                    <td><code>{{ $ti->lighting_preset }}</code></td>
                                    <td>{{ $ti->priority }}</td>
                                    <td><span class="mayhen_metaverse_state_tag mayhen_metaverse_state_tag--{{ $ti->execution_state }}">{{ strtoupper($ti->execution_state) }}</span></td>
                                    <td><button type="button" class="mayhen_metaverse_btn mayhen_metaverse_btn--danger mayhen_metaverse_btn--xs" data-mv-delete-timeline="{{ route('account.metaverse.timeline.delete', [$event->id, $ti->id]) }}">Xóa</button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        {{-- TAB 5: Mobile Camera Livestream Broadcaster, Live Stage Broadcast & Moderation --}}
        <section class="mayhen_metaverse_panel" data-mv-panel="stage">
            <div class="mayhen_metaverse_card mayhen_metaverse_card--live">
                <div class="mayhen_metaverse_live_head">
                    <div>
                        <h2 class="mayhen_metaverse_card_title">📹 Phát Livestream Trực Tiếp Từ Điện Thoại Lên 2 Màn Hình LED 16:9</h2>
                        <p class="mayhen_metaverse_card_hint">
                            Bật camera &amp; micro điện thoại/laptop để chiếu hình ảnh kèm âm thanh trực tiếp vào cung điện 3D (hoặc dán link YouTube Live / HLS / MP4 ngoài). Khi phát trực tiếp, nhạc DJ/nhạc nền tự tắt nhường âm thanh hoàn toàn cho Livestream.
                        </p>
                    </div>
                    <span class="mayhen_metaverse_live_badge {{ ($liveState['status'] ?? '') === 'live' ? 'is-live' : '' }}" data-mv-live-badge>
                        {{ ($liveState['status'] ?? '') === 'live' ? '● ĐANG PHÁT TRỰC TIẾP' : 'CHƯA PHÁT' }}
                    </span>
                </div>

                <div class="mayhen_metaverse_live_grid">
                    <div class="mayhen_metaverse_live_stage">
                        <video class="mayhen_metaverse_live_video" data-mv-live-video autoplay playsinline muted></video>
                        <canvas class="mayhen_metaverse_live_canvas" width="640" height="360" data-mv-live-canvas hidden></canvas>
                        <p class="mayhen_metaverse_live_telemetry" data-mv-live-telemetry>Sẵn sàng kết nối camera điện thoại (tỉ lệ 16:9 chuẩn LED sân khấu).</p>
                    </div>
                    <div class="mayhen_metaverse_form">
                        <label class="mayhen_metaverse_field">
                            <span>Tiêu đề chạy trên màn hình LED 3D</span>
                            <input type="text" class="mayhen_metaverse_input" data-mv-live-title value="{{ $liveState['title'] ?? 'Trực Tiếp Nghi Thức Lễ Thành Hôn' }}" maxlength="160">
                        </label>
                        <label class="mayhen_metaverse_field">
                            <span>Link Stream YouTube Live / HLS / MP4 ngoài (bỏ trống để dùng Camera &amp; Micro)</span>
                            <input type="url" class="mayhen_metaverse_input" data-mv-live-url value="{{ $liveState['stream_url'] ?? '' }}" placeholder="https://youtube.com/live/... hoặc https://.../stream.mp4">
                        </label>
                        <div class="mayhen_metaverse_live_actions">
                            <button type="button" class="mayhen_metaverse_btn mayhen_metaverse_btn--primary" data-mv-live-start>📹 Bắt Đầu Phát Trực Tiếp</button>
                            <button type="button" class="mayhen_metaverse_btn mayhen_metaverse_btn--ghost" data-mv-live-flip>🔄 Đổi Camera Trước/Sau</button>
                            <button type="button" class="mayhen_metaverse_btn mayhen_metaverse_btn--danger" data-mv-live-stop>⏹️ Dừng Phát</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mayhen_metaverse_grid_2">
                <div class="mayhen_metaverse_card">
                    <h2 class="mayhen_metaverse_card_title">Điều Khiển Sân Khấu &amp; Thông Báo Toàn Sảnh</h2>
                    <form class="mayhen_metaverse_form" data-mv-announcement-form>
                        <label class="mayhen_metaverse_field">
                            <span>Thông báo gửi tới tất cả khách mời đang trực tuyến</span>
                            <input type="text" name="message" class="mayhen_metaverse_input" maxlength="240" placeholder="VD: Kính mời quý khách ổn định chỗ ngồi chuẩn bị nghi thức lễ thành hôn!" required>
                        </label>
                        <label class="mayhen_metaverse_field">
                            <span>Chuyển ánh sáng tức thời</span>
                            <select name="lighting_override" class="mayhen_metaverse_input">
                                <option value="auto">Tự động theo lịch trình</option>
                                <option value="dawn">Bình minh (05:00)</option>
                                <option value="morning">Đón khách buổi sáng (08:00)</option>
                                <option value="noon">Lễ thành hôn ban trưa (12:00)</option>
                                <option value="sunset">Hoàng hôn lãng mạn (17:00)</option>
                                <option value="night">Đêm Gala rực rỡ (20:00)</option>
                            </select>
                        </label>
                        <label class="mayhen_metaverse_check">
                            <input type="checkbox" name="trigger_fireworks" value="1">
                            <span>Kích hoạt hiệu ứng pháo hoa sân khấu ngay lập tức</span>
                        </label>
                        <button type="submit" class="mayhen_metaverse_btn mayhen_metaverse_btn--gold">Phát Thông Báo Toàn Sảnh</button>
                    </form>
                </div>

                <div class="mayhen_metaverse_card">
                    <h2 class="mayhen_metaverse_card_title">Danh Sách Khách Tham Dự &amp; Kiểm Duyệt</h2>
                    <div class="mayhen_metaverse_table_wrap">
                        <table class="mayhen_metaverse_table">
                            <thead>
                                <tr>
                                    <th>Tên Hiển Thị</th>
                                    <th>Vai Trò</th>
                                    <th>Trạng Thái</th>
                                    <th>Điều Phối</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($event->participants as $p)
                                    <tr>
                                        <td>{{ $p->display_name }}</td>
                                        <td>{{ strtoupper($p->role) }} @if($p->is_vip)<span class="mayhen_metaverse_badge_vip">VIP</span>@endif</td>
                                        <td>{{ $p->banned_at ? 'ĐÃ CẤM' : ($p->is_muted_by_host ? 'TẮT MIC' : 'Bình thường') }}</td>
                                        <td>
                                            <button type="button" class="mayhen_metaverse_btn mayhen_metaverse_btn--ghost mayhen_metaverse_btn--xs" data-mv-moderate="{{ $p->participant_uuid }}" data-action="{{ $p->is_muted_by_host ? 'unmute' : 'mute' }}">{{ $p->is_muted_by_host ? 'Mở mic' : 'Tắt mic' }}</button>
                                            <button type="button" class="mayhen_metaverse_btn mayhen_metaverse_btn--danger mayhen_metaverse_btn--xs" data-mv-moderate="{{ $p->participant_uuid }}" data-action="{{ $p->banned_at ? 'unban' : 'ban' }}">{{ $p->banned_at ? 'Bỏ cấm' : 'Cấm' }}</button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4">Chưa có khách mời nào bước vào không gian 3D.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        {{-- TAB 6: Paid 3D Wedding Gifts & Paid MC Queue Moderation (VietQR SePay / TinoPay) --}}
        <section class="mayhen_metaverse_panel" data-mv-panel="commerce">
            <div class="mayhen_metaverse_card mayhen_metaverse_card--highlight">
                <h2 class="mayhen_metaverse_card_title">Tổng Doanh Thu Dịch Vụ Trong Đám Cưới 3D (VietQR Tự Động): {{ number_format($commerceRevenueVnd) }}đ</h2>
                <p class="mayhen_metaverse_card_hint">
                    Tự động đối soát 100% qua webhook SePay / TinoPay (khớp chính xác mã đơn <code>MHMC*</code> / <code>MHGF*</code> &amp; số tiền VNĐ). Chủ thiệp có quyền ngắt mic MC khẩn cấp bất kỳ lúc nào.
                </p>
            </div>

            <div class="mayhen_metaverse_grid_2">
                <div class="mayhen_metaverse_card">
                    <h2 class="mayhen_metaverse_card_title">🎤 Hàng Đợi MC Trực Tiếp ({{ $mcBookings->count() }})</h2>
                    <div class="mayhen_metaverse_table_wrap">
                        <table class="mayhen_metaverse_table">
                            <thead>
                                <tr>
                                    <th>Mã Đơn</th>
                                    <th>Khách</th>
                                    <th>Số Tiền</th>
                                    <th>Trạng Thái</th>
                                    <th>Khẩn Cấp</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($mcBookings as $mc)
                                    <tr>
                                        <td><code>{{ $mc->order_code }}</code></td>
                                        <td>{{ $mc->display_name }}</td>
                                        <td>{{ number_format($mc->amount_vnd) }}đ</td>
                                        <td>{{ strtoupper($mc->payment_status) }} / {{ strtoupper($mc->queue_status) }}</td>
                                        <td>
                                            @if(in_array($mc->queue_status, ['queued', 'calling', 'live'], true))
                                                <button type="button" class="mayhen_metaverse_btn mayhen_metaverse_btn--danger mayhen_metaverse_btn--xs" data-mv-terminate-mc="{{ $mc->id }}">🛑 Ngắt Mic</button>
                                            @else
                                                <span>—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5">Chưa có khách đăng ký làm MC trực tiếp.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mayhen_metaverse_card">
                    <h2 class="mayhen_metaverse_card_title">🎆 Quà Tặng Hiệu Ứng 3D &amp; Vinh Danh LED ({{ $giftOrders->count() }})</h2>
                    <div class="mayhen_metaverse_table_wrap">
                        <table class="mayhen_metaverse_table">
                            <thead>
                                <tr>
                                    <th>Mã Đơn</th>
                                    <th>Người Tặng</th>
                                    <th>Hiệu Ứng &amp; Lời Chúc</th>
                                    <th>Số Tiền</th>
                                    <th>Thanh Toán</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($giftOrders as $go)
                                    <tr>
                                        <td><code>{{ $go->order_code }}</code></td>
                                        <td>{{ $go->sender_name }}</td>
                                        <td>
                                            <strong>{{ $go->gift_type }}</strong>
                                            @if($go->wish_message)
                                                <br><small>{{ $go->wish_message }}</small>
                                            @endif
                                        </td>
                                        <td>{{ number_format($go->amount_vnd) }}đ</td>
                                        <td>{{ strtoupper($go->payment_status) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5">Chưa có quà hiệu ứng 3D nào được gửi.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        {{-- TAB 7: Immutable Audit Logs --}}
        <section class="mayhen_metaverse_panel" data-mv-panel="audit">
            <div class="mayhen_metaverse_card">
                <h2 class="mayhen_metaverse_card_title">Nhật Ký Kiểm Toán Thao Tác Quản Trị (Audit Log)</h2>
                <div class="mayhen_metaverse_table_wrap">
                    <table class="mayhen_metaverse_table">
                        <thead>
                            <tr>
                                <th>Thời Gian</th>
                                <th>Tác Nhân</th>
                                <th>Hành Động</th>
                                <th>Mô Tả</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($event->auditLogs as $log)
                                <tr>
                                    <td>{{ $log->created_at?->copy()->setTimezone($vnTz)->format('H:i:s d/m/Y') }}</td>
                                    <td><code>{{ $log->actor_type }}</code></td>
                                    <td><code>{{ $log->action }}</code></td>
                                    <td>{{ $log->description }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4">Chưa có bản ghi kiểm toán.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endif
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/metaverse-studio.js') }}"></script>
@endpush
