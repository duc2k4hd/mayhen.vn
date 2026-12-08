@extends('client.layouts.master')

@section('title', 'Hồ Sơ Tổ Chức Đám Cưới Của Tôi')
@section('meta_robots', 'noindex, nofollow')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/wedding-journey.css') }}">
@endpush

@section('content')
<div class="mayhen_wedding_planner_page">
    <div class="mayhen_wedding_planner_container">
        <section class="mayhen_wedding_planner_hero">
            <span class="mayhen_wedding_planner_eyebrow">Không Gian Tổ Chức Hôn Lễ Cá Nhân &amp; Đồng Sở Hữu Cặp Đôi</span>
            <h1 class="mayhen_wedding_planner_h1">Hồ Sơ Kế Hoạch Cưới 3D Của Hai Bạn</h1>
            <p class="mayhen_wedding_planner_lead">
                Gói hiện tại: <strong>{{ $planSummary['tier_label'] }}</strong> — Hiển thị cả hồ sơ bạn khởi tạo và hồ sơ được người thương mời ghép đôi trực tuyến.
            </p>
            <div class="mayhen_wedding_planner_subnav">
                <a href="{{ route('wedding.planner.index') }}" class="mayhen_wedding_planner_pill mayhen_wedding_planner_pill--crimson">+ Tạo Hồ Sơ Đám Cưới Mới</a>
                <a href="{{ route('wedding.tutorial') }}" class="mayhen_wedding_planner_pill">Hướng Dẫn 6 Bước</a>
                <a href="{{ route('wedding.dates.index') }}" class="mayhen_wedding_planner_pill">Xem Ngày Cưới</a>
                <a href="{{ route('account.invitations') }}" class="mayhen_wedding_planner_pill">Thiệp Cưới Của Tôi</a>
            </div>
        </section>

        @if ($projects->isEmpty())
            <section class="mayhen_wedding_planner_card mayhen_wedding_empty_card">
                <h2 class="mayhen_wedding_planner_card_title">Bạn chưa có hồ sơ tổ chức đám cưới nào</h2>
                <p class="mayhen_wedding_planner_card_sub">Khởi tạo miễn phí trong 10 giây để nhận ngay Checklist 35+ việc 3 miền, Ngân sách hai họ, Sổ tiền mừng riêng tư và Mô hình Sảnh Tiệc 3D.</p>
                <a href="{{ route('wedding.planner.index') }}" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--crimson">Khởi Tạo Hồ Sơ Kế Hoạch 3D Ngay →</a>
            </section>
        @else
            <div class="mayhen_wedding_planner_grid_3">
                @foreach ($projects as $p)
                    @php
                        $isPrimaryOwner = (int) $p->user_id === (int) auth()->id();
                    @endphp
                    <article class="mayhen_wedding_planner_card mayhen_wedding_project_item">
                        <div class="mayhen_wedding_ws_badges">
                            <span class="mayhen_wedding_date_badge mayhen_wedding_date_badge--favorable">{{ strtoupper($p->status) }}</span>
                            @if ($p->coPlanner)
                                <span class="mayhen_wedding_ws_tag mayhen_wedding_ws_tag--paired">♥ Đã ghép đôi: {{ $p->user?->name }} &amp; {{ $p->coPlanner->name }}</span>
                            @elseif (! $isPrimaryOwner)
                                <span class="mayhen_wedding_ws_tag mayhen_wedding_ws_tag--paired">♥ Đồng lập kế hoạch</span>
                            @endif
                        </div>

                        <h2 class="mayhen_wedding_project_title">{{ $p->title }}</h2>
                        <div class="mayhen_wedding_project_meta">
                            <div>Ngày cưới: <strong>{{ $p->wedding_date ? $p->wedding_date->format('d/m/Y') : 'Chưa chốt ngày' }}</strong></div>
                            <div>Ngân sách: <strong>{{ number_format((int) $p->budget_total_vnd, 0, ',', '.') }} ₫</strong> · {{ $p->guest_target }} khách</div>
                            <div>{{ $p->tasks_count }} việc · {{ $p->expenses_count }} khoản chi · {{ $p->gifts_count ?? 0 }} mừng cưới · {{ $p->vendors_count }} NCC</div>
                        </div>

                        <div class="mayhen_wedding_btn_row">
                            <a href="{{ route('wedding.workspace.show', ['slug' => $p->slug]) }}" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--crimson mayhen_wedding_planner_btn--sm">
                                Mở Studio Kế Hoạch 3D →
                            </a>
                            @if ($isPrimaryOwner)
                                <form action="{{ route('wedding.workspace.destroy', ['slug' => $p->slug]) }}" method="POST" data-confirm-delete="Xóa vĩnh viễn hồ sơ đám cưới này?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--outline mayhen_wedding_planner_btn--sm">Xóa</button>
                                </form>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/wedding-journey.js') }}"></script>
@endpush
