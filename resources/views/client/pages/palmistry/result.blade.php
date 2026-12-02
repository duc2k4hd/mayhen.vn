@extends('client.layouts.master')

@section('title', 'Hồ Sơ Luận Giải Chỉ Tay Cá Nhân')
@section('meta_description', 'Hồ sơ luận giải chỉ tay cá nhân gồm bản đồ tương tác 2D khớp nếp bàn tay và các chương phân tích chi tiết, dễ hiểu.')
@section('robots', 'noindex, nofollow')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/client/css/pages/palmistry.css') }}?v={{ file_exists(public_path('assets/client/css/pages/palmistry.css')) ? filemtime(public_path('assets/client/css/pages/palmistry.css')) : 1 }}">
@endpush

@section('content')
@php
    $userProfile = is_array($reportPayload['user_profile'] ?? null) ? $reportPayload['user_profile'] : null;
    $handednessRaw = (string) ($reportPayload['handedness'] ?? 'UNKNOWN');
    $handednessVi = $userProfile['captured_hand_vi'] ?? match ($handednessRaw) {
        'RIGHT' => 'Bàn Tay Phải',
        'LEFT' => 'Bàn Tay Trái',
        default => 'Bàn Tay Cá Nhân',
    };
    $lines = (array) ($reportPayload['overlay']['lines'] ?? []);
    $acceptedCount = count(array_filter($lines, static fn ($l): bool => ($l['verification_status'] ?? '') === 'ACCEPTED'));
    $sectionsCount = count((array) ($reportPayload['display']['report']['sections'] ?? []));
@endphp

<div
    class="mayhen_palmistry_page mayhen_palmistry_page--result"
    id="mayhenPalmistryApp"
    data-mode="result"
    data-entitlement-url="{{ route('api.palmistry.entitlement') }}"
    data-store-url="{{ route('api.palmistry.store') }}"
    data-history-url="{{ route('api.palmistry.history') }}"
>
    {{-- Luxury Editorial Result Masthead --}}
    <section class="mayhen_palmistry_result_hero">
        <div class="mayhen_palmistry_container">
            <nav class="mayhen_palmistry_breadcrumb mayhen_palmistry_breadcrumb--light" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Trang chủ</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('palmistry.index') }}">Xem Chỉ Tay Online</a>
                <span aria-hidden="true">/</span>
                <span>Hồ Sơ Dấu Ấn Cá Nhân</span>
            </nav>

            <div class="mayhen_palmistry_result_masthead">
                <div>
                    <p class="mayhen_palmistry_kicker mayhen_palmistry_kicker--gold">Mây Hẹn · Dấu Ấn Bàn Tay</p>
                    <h1 class="mayhen_palmistry_result_h1" id="palmReportTitle">Sổ Luận Giải Dấu Ấn Bàn Tay Cá Nhân</h1>
                    <p class="mayhen_palmistry_result_meta" id="palmReportMeta">
                        {{ $reportPayload['created_at'] ?? '' }} · {{ $handednessVi }}
                    </p>
                    <div class="mayhen_palmistry_result_stats">
                        @if ($userProfile)
                            <span class="mayhen_palmistry_stat_pill">{{ $userProfile['gender_vi'] }}</span>
                            <span class="mayhen_palmistry_stat_pill">{{ $userProfile['dominant_hand_vi'] }}</span>
                            <span class="mayhen_palmistry_stat_pill">Đang xem: {{ $userProfile['captured_hand_vi'] }}</span>
                            <span class="mayhen_palmistry_stat_pill">{{ $userProfile['modern_role_label'] }}</span>
                        @else
                            <span class="mayhen_palmistry_stat_pill">{{ $handednessVi }}</span>
                        @endif
                        <span class="mayhen_palmistry_stat_pill">{{ $acceptedCount }} đường chỉ nhìn rõ</span>
                        <span class="mayhen_palmistry_stat_pill">{{ $sectionsCount }} chương luận giải chi tiết</span>
                    </div>
                </div>

                <div class="mayhen_palmistry_result_actions">
                    <a href="{{ route('palmistry.index') }}" class="mayhen_palmistry_btn mayhen_palmistry_btn--gold-outline">
                        ← Phân tích ảnh khác
                    </a>
                    <button type="button" class="mayhen_palmistry_btn mayhen_palmistry_btn--gold" id="palmPrintBtn">
                        In / Lưu PDF
                    </button>
                </div>
            </div>
        </div>
    </section>

    {{-- Main Interactive 2D Atlas + Executive Summary --}}
    <section class="mayhen_palmistry_result_studio">
        <div class="mayhen_palmistry_container">
            <div class="mayhen_palmistry_viewer_grid">
                {{-- Interactive 2D Palm Atlas --}}
                <div class="mayhen_palmistry_atlas_card">
                    <div class="mayhen_palmistry_toolbar">
                        <span class="mayhen_palmistry_atlas_title">Bản Đồ Đường Chỉ Trên Tay Bạn</span>
                        <div class="mayhen_palmistry_mini_controls">
                            <button type="button" class="mayhen_palmistry_mini_btn" id="palmZoomInBtn" aria-label="Phóng to">+</button>
                            <button type="button" class="mayhen_palmistry_mini_btn" id="palmZoomOutBtn" aria-label="Thu nhỏ">−</button>
                            <button type="button" class="mayhen_palmistry_mini_btn" id="palmResetViewBtn">Đặt lại</button>
                            <button type="button" class="mayhen_palmistry_mini_btn" id="palmCompareOverlayBtn">Ẩn nét vẽ</button>
                        </div>
                    </div>

                    <div class="mayhen_palmistry_atlas_viewport" id="palmAtlasViewport">
                        <div class="mayhen_palmistry_atlas_stage" id="palmAtlasStage">
                            <img class="mayhen_palmistry_atlas_img" id="palmAtlasImg" alt="Ảnh lòng bàn tay của bạn">
                            <svg class="mayhen_palmistry_atlas_svg" id="palmAtlasSvg" aria-label="Bản đồ các đường chỉ tay"></svg>
                        </div>
                    </div>

                    <div class="mayhen_palmistry_callout" id="palmAtlasCallout"></div>
                    <div class="mayhen_palmistry_legend" id="palmAtlasLegend"></div>
                </div>

                {{-- Executive Synthesis Panel --}}
                <div class="mayhen_palmistry_report_summary">
                    <div class="mayhen_palmistry_summary_badge">Tổng Quan Bàn Tay</div>
                    <h2 class="mayhen_palmistry_summary_heading">Bức Tranh Tổng Thể Về Bạn</h2>
                    <p class="mayhen_palmistry_summary_lead" id="palmReportSummary"></p>

                    <div class="mayhen_palmistry_summary_block">
                        <h3>Điểm nổi bật nhìn thấy trên tay</h3>
                        <ul class="mayhen_palmistry_facts_list" id="palmFixedFactsList"></ul>
                    </div>

                    <div class="mayhen_palmistry_summary_block">
                        <h3>Gợi ý suy ngẫm dành riêng cho bạn</h3>
                        <ul class="mayhen_palmistry_reflection_list" id="palmReflectionTopics"></ul>
                    </div>
                </div>
            </div>

            {{-- Deep Multi-Chapter Manuscript --}}
            <div class="mayhen_palmistry_manuscript_header">
                <p class="mayhen_palmistry_kicker">Luận Giải Chi Tiết Từng Phần</p>
                <h2 class="mayhen_palmistry_h2">Phân Tích Sâu Các Đường Chỉ, Khí Chất &amp; Định Hướng</h2>
            </div>

            <div class="mayhen_palmistry_report_body">
                <aside class="mayhen_palmistry_toc">
                    <p class="mayhen_palmistry_toc_title">Mục lục bài luận</p>
                    <ul class="mayhen_palmistry_toc_list" id="palmReportToc"></ul>
                </aside>
                <div class="mayhen_palmistry_sections_col" id="palmReportChapters"></div>
            </div>
        </div>
    </section>

    <script type="application/json" id="mayhenPalmistryInitialReportJson">{!! json_encode($reportPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset('assets/client/js/pages/palmistry.js') }}?v={{ file_exists(public_path('assets/client/js/pages/palmistry.js')) ? filemtime(public_path('assets/client/js/pages/palmistry.js')) : 1 }}"></script>
@endpush
