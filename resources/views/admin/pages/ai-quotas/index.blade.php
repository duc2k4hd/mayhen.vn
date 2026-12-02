@extends('admin.layouts.master')

@section('title', 'Quản Lý Hạn Mức AI')
@section('page_title', 'Hạn Mức Luận Giải AI')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/admin/css/pages/ai-quotas.css') }}?v={{ @filemtime(public_path('assets/admin/css/pages/ai-quotas.css')) ?: time() }}">
@endpush

@section('content')
<div class="mayhen_admin_aiquota_page" id="mayhenAdminAiQuotaRoot">
    <div class="mayhen_admin_aiquota_header">
        <div>
            <h1 class="mayhen_admin_aiquota_title">Quản Lý Hạn Mức Luận Giải AI (Chung &amp; Từng Công Cụ)</h1>
            <p class="mayhen_admin_aiquota_subtitle">
                Nguồn cấu hình duy nhất cho cả 8 phân hệ AI (Tử Vi, Thần Số Học, Bát Tự, Kinh Dịch, Tarot, Xem Tuổi Cưới, MBTI/Big Five, Xem Chỉ Tay).
                Mọi thay đổi được đồng bộ tức thì 100% tới logic chặn backend, bảng giá (/bang-gia) và toàn bộ trang công cụ.
            </p>
        </div>

        <div class="mayhen_admin_aiquota_header_actions">
            <button type="button" class="mayhen_admin_aiquota_btn_ghost" id="mayhenCopyGlobalToCustomBtn">
                Chép mức chung xuống ô tùy chỉnh
            </button>
            <form method="POST" action="{{ route('admin.ai_quotas.reset') }}">
                @csrf
                <input type="hidden" name="target" value="all">
                <button type="submit" class="mayhen_admin_aiquota_btn_ghost">
                    Khôi phục mặc định chuẩn
                </button>
            </form>
        </div>
    </div>

    @if (session('success'))
        <div class="mayhen_admin_aiquota_alert" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mayhen_admin_aiquota_alert mayhen_admin_aiquota_alert_error" role="alert">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="mayhen_admin_aiquota_alert mayhen_admin_aiquota_alert_error" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('admin.ai_quotas.update') }}">
        @csrf

        {{-- KHỐI 1: CẤU HÌNH CHUNG TOÀN HỆ THỐNG --}}
        <section class="mayhen_admin_aiquota_card">
            <div class="mayhen_admin_aiquota_card_head">
                <div>
                    <h2 class="mayhen_admin_aiquota_card_title">1. Cấu Hình Chung Toàn Hệ Thống</h2>
                    <p class="mayhen_admin_aiquota_card_desc">
                        Áp dụng mặc định cho tất cả các công cụ đang bật chế độ "Dùng cấu hình chung" và hiển thị trên trang Bảng giá (/bang-gia). Đặt số lượt = 0 nghĩa là gói đó chỉ xem cơ bản, không gọi AI.
                    </p>
                </div>
            </div>

            <div class="mayhen_admin_aiquota_global_grid">
                @foreach ($tiers as $tierKey => $tierLabel)
                    @php
                        $row = $matrix['global'][$tierKey] ?? ['daily_limit' => 0, 'cooldown_seconds' => 0];
                        $mins = (int) floor(((int) ($row['cooldown_seconds'] ?? 0)) / 60);
                    @endphp
                    <div class="mayhen_admin_aiquota_tier_box {{ $tierKey === 'pro' ? 'is-pro' : '' }}">
                        <div class="mayhen_admin_aiquota_tier_head">
                            <span class="mayhen_admin_aiquota_tier_name">{{ $tierLabel }}</span>
                            <span class="mayhen_admin_aiquota_tier_badge">{{ strtoupper($tierKey) }}</span>
                        </div>

                        <div class="mayhen_admin_aiquota_field">
                            <label class="mayhen_admin_aiquota_label" for="global_limit_{{ $tierKey }}">Số lượt luận AI (0 = chỉ xem)</label>
                            <input
                                id="global_limit_{{ $tierKey }}"
                                type="number"
                                min="0"
                                max="500"
                                class="mayhen_admin_aiquota_input"
                                name="global[{{ $tierKey }}][daily_limit]"
                                value="{{ (int) ($row['daily_limit'] ?? 0) }}"
                                data-global-limit="{{ $tierKey }}"
                                required
                            >
                        </div>

                        <div class="mayhen_admin_aiquota_field">
                            <label class="mayhen_admin_aiquota_label" for="global_min_{{ $tierKey }}">Giãn cách giữa các lượt (phút)</label>
                            <input
                                id="global_min_{{ $tierKey }}"
                                type="number"
                                min="0"
                                max="1440"
                                class="mayhen_admin_aiquota_input"
                                name="global[{{ $tierKey }}][cooldown_minutes]"
                                value="{{ $mins }}"
                                data-global-minutes="{{ $tierKey }}"
                                required
                            >
                        </div>

                        <div class="mayhen_admin_aiquota_preview_pill" data-global-preview="{{ $tierKey }}">
                            Hiển thị khách: {{ $globalPreviews[$tierKey] ?? '' }}
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- KHỐI 2: THIẾT LẬP RIÊNG CHO TỪNG CÔNG CỤ AI --}}
        <section class="mayhen_admin_aiquota_card">
            <div class="mayhen_admin_aiquota_card_head">
                <div>
                    <h2 class="mayhen_admin_aiquota_card_title">2. Thiết Lập Riêng Cho Từng Công Cụ AI (8 Phân Hệ)</h2>
                    <p class="mayhen_admin_aiquota_card_desc">
                        Mặc định mọi công cụ đều ăn theo Cấu hình chung ở trên. Bật "Tùy chỉnh riêng" nếu bạn muốn thiết lập giới hạn hoặc thời gian chờ khác biệt cho một công cụ cụ thể.
                    </p>
                </div>
            </div>

            <div class="mayhen_admin_aiquota_modules_grid">
                @foreach ($modules as $modKey => $modMeta)
                    @php
                        $modCfg = $matrix['modules'][$modKey] ?? ['use_global' => true, 'tiers' => $matrix['global']];
                        $isCustom = ! (bool) ($modCfg['use_global'] ?? true);
                    @endphp
                    <article class="mayhen_admin_aiquota_module_card {{ $isCustom ? 'is-custom' : '' }}" data-module-card="{{ $modKey }}">
                        <input
                            type="hidden"
                            name="modules[{{ $modKey }}][mode]"
                            value="{{ $isCustom ? 'custom' : 'global' }}"
                            data-module-mode-input="{{ $modKey }}"
                        >

                        <div class="mayhen_admin_aiquota_module_head">
                            <div>
                                <h3 class="mayhen_admin_aiquota_module_name">{{ $modMeta['name'] }}</h3>
                                <span class="mayhen_admin_aiquota_module_route">{{ $modMeta['route'] }}</span>
                            </div>

                            <div class="mayhen_admin_aiquota_mode_switch" role="group" aria-label="Chế độ cấu hình {{ $modMeta['name'] }}">
                                <button type="button" class="mayhen_admin_aiquota_mode_btn {{ ! $isCustom ? 'is-active' : '' }}" data-set-mode="global">
                                    Dùng chung
                                </button>
                                <button type="button" class="mayhen_admin_aiquota_mode_btn {{ $isCustom ? 'is-active' : '' }}" data-set-mode="custom">
                                    Tùy chỉnh riêng
                                </button>
                            </div>
                        </div>

                        <div class="mayhen_admin_aiquota_inherited_note">
                            @foreach ($tiers as $tierKey => $tierLabel)
                                <span
                                    class="mayhen_admin_aiquota_inherited_chip"
                                    data-inherited-tier="{{ $tierKey }}"
                                    data-tier-label="{{ $tierLabel }}"
                                >
                                    {{ $tierLabel }}: {{ $globalPreviews[$tierKey] ?? '' }}
                                </span>
                            @endforeach
                        </div>

                        <div class="mayhen_admin_aiquota_custom_table">
                            @foreach ($tiers as $tierKey => $tierLabel)
                                @php
                                    $tRow = $modCfg['tiers'][$tierKey] ?? ($matrix['global'][$tierKey] ?? ['daily_limit' => 0, 'cooldown_seconds' => 0]);
                                    $tMins = (int) floor(((int) ($tRow['cooldown_seconds'] ?? 0)) / 60);
                                @endphp
                                <div class="mayhen_admin_aiquota_mini_tier">
                                    <span class="mayhen_admin_aiquota_mini_title">{{ $tierLabel }}</span>
                                    <div class="mayhen_admin_aiquota_mini_row">
                                        <div class="mayhen_admin_aiquota_field">
                                            <label class="mayhen_admin_aiquota_label">Lượt AI</label>
                                            <input
                                                type="number"
                                                min="0"
                                                max="500"
                                                class="mayhen_admin_aiquota_input"
                                                name="modules[{{ $modKey }}][tiers][{{ $tierKey }}][daily_limit]"
                                                value="{{ (int) ($tRow['daily_limit'] ?? 0) }}"
                                                data-mod-limit="{{ $tierKey }}"
                                            >
                                        </div>
                                        <div class="mayhen_admin_aiquota_field">
                                            <label class="mayhen_admin_aiquota_label">Chờ (phút)</label>
                                            <input
                                                type="number"
                                                min="0"
                                                max="1440"
                                                class="mayhen_admin_aiquota_input"
                                                name="modules[{{ $modKey }}][tiers][{{ $tierKey }}][cooldown_minutes]"
                                                value="{{ $tMins }}"
                                                data-mod-minutes="{{ $tierKey }}"
                                            >
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <div class="mayhen_admin_aiquota_footer_bar">
            <span class="mayhen_admin_aiquota_card_desc">
                Mọi thay đổi sẽ tự động cập nhật cache, đồng bộ bảng <strong>palmistry_settings</strong>, bảng giá và 8 công cụ ngay lập tức.
            </span>
            <button type="submit" class="mayhen_admin_aiquota_btn_primary">
                Lưu &amp; Đồng Bộ Toàn Hệ Thống
            </button>
        </div>
    </form>

    {{-- KHỐI 3: RESET LƯỢT ĐÃ DÙNG (QUOTA & COOLDOWN) — TÁCH BIỆT HOÀN TOÀN VỚI KHÓA/MỞ TÀI KHOẢN --}}
    <section class="mayhen_admin_aiquota_card">
        <div class="mayhen_admin_aiquota_card_head">
            <div>
                <h2 class="mayhen_admin_aiquota_card_title">3. Reset Lượt Luận AI &amp; Thời Gian Chờ (Riêng Tài Khoản &amp; Toàn Hệ Thống)</h2>
                <p class="mayhen_admin_aiquota_card_desc">
                    Chỉ đặt lại số lượt AI đã dùng và thời gian giãn cách chờ. <strong>Không</strong> xóa lịch sử bài luận/lá số cũ và <strong>không</strong> mở khóa các tài khoản đang bị khóa.
                </p>
            </div>
        </div>

        <div class="mayhen_admin_aiquota_reset_grid">
            {{-- Reset riêng 1 tài khoản --}}
            <form method="POST" action="{{ route('admin.ai_quotas.reset_user') }}" class="mayhen_admin_aiquota_reset_box">
                @csrf
                <h3 class="mayhen_admin_aiquota_module_name">Reset cho RIÊNG 1 tài khoản</h3>
                <p class="mayhen_admin_aiquota_card_desc">
                    Cấp lại ngay toàn bộ lượt luận AI và xóa thời gian chờ hiện tại cho một khách hàng cụ thể (có thể thao tác nhanh cả trong trang Chi tiết tài khoản).
                </p>

                <div class="mayhen_admin_aiquota_field">
                    <label class="mayhen_admin_aiquota_label" for="reset_user_identifier">Email hoặc ID tài khoản</label>
                    <input
                        id="reset_user_identifier"
                        type="text"
                        name="user_identifier"
                        class="mayhen_admin_aiquota_input"
                        placeholder="Ví dụ: khachhang@gmail.com hoặc 125"
                        required
                    >
                </div>

                <div class="mayhen_admin_aiquota_field">
                    <label class="mayhen_admin_aiquota_label" for="reset_user_scope">Phạm vi công cụ cần reset</label>
                    <select id="reset_user_scope" name="scope" class="mayhen_admin_aiquota_input">
                        <option value="all">Tất cả 8 công cụ AI</option>
                        @foreach ($modules as $modKey => $modMeta)
                            <option value="{{ $modKey }}">{{ $modMeta['name'] }}</option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="mayhen_admin_aiquota_btn_primary">
                    Reset Lượt Cho Tài Khoản Này
                </button>
            </form>

            {{-- Reset cho TẤT CẢ tài khoản --}}
            <form method="POST" action="{{ route('admin.ai_quotas.reset_all') }}" class="mayhen_admin_aiquota_reset_box is-all">
                @csrf
                <h3 class="mayhen_admin_aiquota_module_name">Reset cho TẤT CẢ tài khoản</h3>
                <p class="mayhen_admin_aiquota_card_desc">
                    Đặt lại lượt luận AI &amp; thời gian chờ cho toàn bộ người dùng trên hệ thống (phù hợp sau bảo trì AI hoặc mở đợt trải nghiệm mới).
                </p>

                <div class="mayhen_admin_aiquota_field">
                    <label class="mayhen_admin_aiquota_label" for="reset_all_scope">Phạm vi công cụ cần reset</label>
                    <select id="reset_all_scope" name="scope" class="mayhen_admin_aiquota_input">
                        <option value="all">Tất cả 8 công cụ AI</option>
                        @foreach ($modules as $modKey => $modMeta)
                            <option value="{{ $modKey }}">{{ $modMeta['name'] }}</option>
                        @endforeach
                    </select>
                </div>

                <label class="mayhen_admin_aiquota_check_row">
                    <input type="checkbox" name="confirm_reset_all" value="1" required>
                    <span>Tôi xác nhận muốn reset lượt luận AI cho toàn bộ tài khoản (không mở khóa các tài khoản bị khóa).</span>
                </label>

                @if (! empty($globalResets['all']))
                    <div class="mayhen_admin_aiquota_preview_pill">
                        Lần reset toàn hệ thống gần nhất: {{ \Carbon\Carbon::parse($globalResets['all'])->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i:s') }}
                    </div>
                @endif

                <button type="submit" class="mayhen_admin_aiquota_btn_warn">
                    Reset Lượt Cho Tất Cả Tài Khoản
                </button>
            </form>
        </div>
    </section>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset('assets/admin/js/pages/ai-quotas.js') }}?v={{ @filemtime(public_path('assets/admin/js/pages/ai-quotas.js')) ?: time() }}"></script>
@endpush
