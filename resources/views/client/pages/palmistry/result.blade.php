@extends('client.layouts.master')

@section('title', 'Hồ Sơ Dấu Ấn Bàn Tay Cá Nhân — Báo Cáo Chỉ Tay AI')
@section('meta_description', 'Hồ sơ phân tích chỉ tay riêng tư gồm bản đồ tương tác 2D khớp nếp tay, tượng điêu khắc 3D và sổ luận giải chuyên sâu có căn cứ nguồn.')
@section('robots', 'noindex, nofollow')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/client/css/pages/palmistry.css') }}?v={{ file_exists(public_path('assets/client/css/pages/palmistry.css')) ? filemtime(public_path('assets/client/css/pages/palmistry.css')) : 1 }}">
@endpush

@section('content')
@php
    $handednessRaw = (string) ($reportPayload['handedness'] ?? 'UNKNOWN');
    $handednessVi = match ($handednessRaw) {
        'RIGHT' => 'Bàn Tay Phải',
        'LEFT' => 'Bàn Tay Trái',
        default => 'Chưa Xác Định Phía Tay',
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
    data-module3d-url="{{ asset('assets/client/js/pages/palmistry-3d.js') }}?v={{ file_exists(public_path('assets/client/js/pages/palmistry-3d.js')) ? filemtime(public_path('assets/client/js/pages/palmistry-3d.js')) : 1 }}"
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
                    <p class="mayhen_palmistry_kicker mayhen_palmistry_kicker--gold">Mây Hẹn · Hồ Sơ Dấu Ấn Bàn Tay Độc Bản</p>
                    <h1 class="mayhen_palmistry_result_h1" id="palmReportTitle">Sổ Luận Giải Dấu Ấn Bàn Tay Cá Nhân</h1>
                    <p class="mayhen_palmistry_result_meta" id="palmReportMeta">
                        {{ $reportPayload['created_at'] ?? '' }} · {{ $handednessVi }} · Phiên bản v{{ $reportPayload['version'] ?? 1 }}
                    </p>
                    <div class="mayhen_palmistry_result_stats">
                        <span class="mayhen_palmistry_stat_pill">{{ $handednessVi }}</span>
                        <span class="mayhen_palmistry_stat_pill">{{ $acceptedCount }} đường chỉ xác minh</span>
                        <span class="mayhen_palmistry_stat_pill">{{ $sectionsCount }} chương luận giải</span>
                        <span class="mayhen_palmistry_stat_pill">Riêng tư · Không lập chỉ mục</span>
                    </div>
                </div>

                <div class="mayhen_palmistry_result_actions">
                    <a href="{{ route('palmistry.index') }}" class="mayhen_palmistry_btn mayhen_palmistry_btn--gold-outline">
                        ← Phân tích ảnh khác
                    </a>
                    <button type="button" class="mayhen_palmistry_btn mayhen_palmistry_btn--gold-outline" id="palmPrintBtn">
                        In / Lưu PDF
                    </button>
                    <button type="button" class="mayhen_palmistry_btn mayhen_palmistry_btn--gold mayhen_palmistry_export_btn" id="palmExportBtn">
                        Xuất hồ sơ JSON
                    </button>
                </div>
            </div>
        </div>
    </section>

    {{-- Main Interactive Studio + Executive Summary --}}
    <section class="mayhen_palmistry_result_studio">
        <div class="mayhen_palmistry_container">
            <div class="mayhen_palmistry_viewer_grid">
                {{-- Interactive 2D / Smooth WebGL 3D Gallery --}}
                <div class="mayhen_palmistry_atlas_card">
                    <div class="mayhen_palmistry_toolbar">
                        <div class="mayhen_palmistry_mode_switch" role="group" aria-label="Chuyển chế độ 2D hoặc 3D">
                            <button type="button" class="mayhen_palmistry_mode_btn is-active" id="palmMode2DBtn">Bản đồ 2D</button>
                            <button type="button" class="mayhen_palmistry_mode_btn" id="palmMode3DBtn">Tượng 3D WebGL</button>
                        </div>
                        <div class="mayhen_palmistry_mini_controls">
                            <button type="button" class="mayhen_palmistry_mini_btn" id="palmZoomInBtn" aria-label="Phóng to">+</button>
                            <button type="button" class="mayhen_palmistry_mini_btn" id="palmZoomOutBtn" aria-label="Thu nhỏ">−</button>
                            <button type="button" class="mayhen_palmistry_mini_btn" id="palmResetViewBtn">Đặt lại</button>
                            <button type="button" class="mayhen_palmistry_mini_btn" id="palmCompareOverlayBtn">Ẩn nét vẽ</button>
                        </div>
                    </div>

                    <div class="mayhen_palmistry_atlas_viewport" id="palmAtlasViewport">
                        <div class="mayhen_palmistry_atlas_stage" id="palmAtlasStage">
                            <img class="mayhen_palmistry_atlas_img" id="palmAtlasImg" alt="Ảnh lòng bàn tay đã chuẩn hóa">
                            <svg class="mayhen_palmistry_atlas_svg" id="palmAtlasSvg" aria-label="Lớp đường chỉ tay tương tác 2D"></svg>
                        </div>
                    </div>

                    <div class="mayhen_palmistry_3d_viewport" id="palm3DViewport">
                        <canvas class="mayhen_palmistry_3d_canvas" id="palm3DCanvas" aria-label="Mô hình tượng bàn tay 3D WebGL"></canvas>
                        <div class="mayhen_palmistry_3d_hint">Kéo để xoay 360° · Cuộn để phóng to · Chạm vào đường chỉ để đối chiếu</div>
                    </div>

                    <div class="mayhen_palmistry_3d_bar" id="palm3DBar">
                        <div class="mayhen_palmistry_mini_controls">
                            <button type="button" class="mayhen_palmistry_mini_btn is-active" data-palm-material="ivory">Ngà Hoàng Gia</button>
                            <button type="button" class="mayhen_palmistry_mini_btn" data-palm-material="jade">Ngọc Bích</button>
                            <button type="button" class="mayhen_palmistry_mini_btn" data-palm-material="natural">Gốm Cổ</button>
                        </div>
                        <div class="mayhen_palmistry_mini_controls">
                            <button type="button" class="mayhen_palmistry_mini_btn" id="palm3DAutoBtn">Quay tự động</button>
                            <button type="button" class="mayhen_palmistry_mini_btn" id="palm3DFaceBtn">Mặt lòng tay</button>
                            <button type="button" class="mayhen_palmistry_mini_btn" id="palm3DResetBtn">Đặt lại</button>
                        </div>
                    </div>
                    <p class="mayhen_palmistry_3d_disclaimer" id="palm3DDisclaimer"></p>

                    <div class="mayhen_palmistry_callout" id="palmAtlasCallout"></div>
                    <div class="mayhen_palmistry_legend" id="palmAtlasLegend"></div>
                </div>

                {{-- Executive Synthesis Panel --}}
                <div class="mayhen_palmistry_report_summary">
                    <div class="mayhen_palmistry_summary_badge">Tổng Hợp Dấu Ấn Bàn Tay</div>
                    <h2 class="mayhen_palmistry_summary_heading">Bức Tranh Tổng Thể &amp; Dữ Liệu Xác Minh</h2>
                    <p class="mayhen_palmistry_summary_lead" id="palmReportSummary"></p>

                    <div class="mayhen_palmistry_summary_block">
                        <h3>Đặc điểm cố định đã khóa (Canonical Data)</h3>
                        <ul class="mayhen_palmistry_facts_list" id="palmFixedFactsList"></ul>
                    </div>

                    <div class="mayhen_palmistry_summary_block">
                        <h3>Câu hỏi chiêm nghiệm dành riêng cho bạn</h3>
                        <ul class="mayhen_palmistry_reflection_list" id="palmReflectionTopics"></ul>
                    </div>

                    <div class="mayhen_palmistry_hash_footer">
                        <span>Mã dấu vân tay hồ sơ bất biến:</span>
                        <code>{{ \Illuminate\Support\Str::limit((string) ($reportPayload['report_hash'] ?? ''), 24, '…') }}</code>
                    </div>
                </div>
            </div>

            {{-- Deep Multi-Chapter Manuscript --}}
            <div class="mayhen_palmistry_manuscript_header">
                <p class="mayhen_palmistry_kicker">Luận Giải Chuyên Sâu Từng Chương</p>
                <h2 class="mayhen_palmistry_h2">Chi Tiết Các Đường Chỉ, Vùng Gò &amp; Căn Cứ Đối Chiếu</h2>
            </div>

            <div class="mayhen_palmistry_report_body">
                <aside class="mayhen_palmistry_toc">
                    <p class="mayhen_palmistry_toc_title">Mục lục hồ sơ</p>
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
