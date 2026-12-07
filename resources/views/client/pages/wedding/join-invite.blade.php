@extends('client.layouts.master')

@section('title', 'Lời Mời Cùng Lập Kế Hoạch Đám Cưới — ' . $project->title)
@section('meta_robots', 'noindex, nofollow')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/wedding-journey.css') }}">
@endpush

@section('content')
<div class="mayhen_wedding_planner_page">
    <div class="mayhen_wedding_planner_container mayhen_wedding_narrow_container">
        <section class="mayhen_wedding_planner_card mayhen_wedding_invite_card">
            <span class="mayhen_wedding_planner_eyebrow">Ghép Đôi Tài Khoản Cô Dâu ♥ Chú Rể · Mây Hẹn</span>
            <h1 class="mayhen_wedding_planner_h1">{{ $project->title }}</h1>
            <p class="mayhen_wedding_planner_lead">
                <strong>{{ $project->user?->name ?: 'Người thương của bạn' }}</strong> mời bạn cùng tham gia quản lý chung Hồ sơ Kế hoạch Đám cưới trực tuyến:
                cùng tick Checklist 6 giai đoạn, theo dõi Ngân sách hai họ, ghi Sổ tiền mừng riêng tư và sắp xếp Sảnh Tiệc 3D.
            </p>

            <div class="mayhen_wedding_invite_summary">
                <div><span>Cặp đôi</span><strong>{{ $project->groom_name }} ♥ {{ $project->bride_name }}</strong></div>
                <div><span>Ngày cưới dự kiến</span><strong>{{ $project->wedding_date ? $project->wedding_date->format('d/m/Y') : 'Đang chọn ngày lành' }}</strong></div>
                <div><span>Quy mô dự kiến</span><strong>{{ $project->guest_target }} khách mời</strong></div>
            </div>

            @if ($alreadyPairedWithOther)
                <div class="mayhen_wedding_budget_alert mayhen_wedding_budget_alert--warn">
                    Hồ sơ này hiện đã được ghép đôi đủ 2 tài khoản. Nếu bạn muốn đổi tài khoản liên kết, hãy nhờ {{ $project->user?->name }} bấm "Ngắt kết nối" trong mục Chia sẻ.
                </div>
            @else
                @auth
                    <form action="{{ route('wedding.invite.accept', ['token' => $token]) }}" method="POST" class="mayhen_wedding_invite_form">
                        @csrf
                        <div class="mayhen_wedding_planner_field">
                            <label class="mayhen_wedding_planner_label">Vai trò của bạn trong đám cưới</label>
                            <select name="co_planner_role" class="mayhen_wedding_planner_select">
                                <option value="bride">Cô dâu (Đồng chủ sở hữu kế hoạch)</option>
                                <option value="groom">Chú rể (Đồng chủ sở hữu kế hoạch)</option>
                                <option value="family">Phụ huynh / Người thân đồng hành</option>
                            </select>
                        </div>
                        <button type="submit" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--crimson mayhen_wedding_w_full">
                            ♥ Kết Nối &amp; Cùng Lên Kế Hoạch Ngay
                        </button>
                    </form>
                @else
                    <div class="mayhen_wedding_invite_auth_box">
                        <p>Vui lòng đăng nhập hoặc tạo tài khoản miễn phí trong 15 giây để bảo mật dữ liệu ngân sách &amp; sổ tiền mừng riêng tư của hai bạn.</p>
                        <div class="mayhen_wedding_btn_row mayhen_wedding_btn_row--center">
                            <a href="{{ route('login', ['redirect' => url()->current()]) }}" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--crimson">
                                Đăng Nhập Để Kết Nối Ngay
                            </a>
                            <a href="{{ route('register', ['redirect' => url()->current()]) }}" class="mayhen_wedding_planner_btn mayhen_wedding_planner_btn--outline">
                                Tạo Tài Khoản Mới
                            </a>
                        </div>
                    </div>
                @endauth
            @endif
        </section>
    </div>
</div>
@endsection
