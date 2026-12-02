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
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset('assets/admin/js/pages/ai-quotas.js') }}?v={{ @filemtime(public_path('assets/admin/js/pages/ai-quotas.js')) ?: time() }}"></script>
@endpush
