@extends('client.pages.account.layout')

@php
    $pageTitle = 'Tổng Quan Tài Khoản';
    $wedding = $activeInvitation?->wedding;
    $groomName = $wedding->groom_name ?? 'Chú Rể';
    $brideName = $wedding->bride_name ?? 'Cô Dâu';
    $daysLeft = null;
    if ($wedding && $wedding->wedding_date) {
        $daysLeft = (int) now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($wedding->wedding_date)->startOfDay(), false);
    }
@endphp

@section('account_breadcrumb', 'Tổng Quan')

@section('account_content')
    <!-- 4 KPI Summary Cards -->
    <div class="mayhen_account_kpi_grid" data-ops-tour-anchor="account-kpis">
        <a href="{{ route('account.invitations') }}" class="mayhen_account_kpi_card mayhen_account_kpi_card--link">
            <div class="mayhen_account_kpi_header">
                <span class="mayhen_account_kpi_title">Thiệp Cưới Đã Tạo</span>
                <svg class="mayhen_account_kpi_icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                    <polyline points="22,6 12,13 2,6"></polyline>
                </svg>
            </div>
            <div class="mayhen_account_kpi_val">{{ number_format($totalInvitations) }}</div>
            <div class="mayhen_account_kpi_desc">Mẫu thiệp đang quản lý</div>
        </a>

        <a href="{{ $activeInvitation ? route('guests.index', $activeInvitation->id) : route('account.invitations') }}" class="mayhen_account_kpi_card mayhen_account_kpi_card--link">
            <div class="mayhen_account_kpi_header">
                <span class="mayhen_account_kpi_title">Suất Dự Kiến (Danh Sách)</span>
                <svg class="mayhen_account_kpi_icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
            </div>
            <div class="mayhen_account_kpi_val">{{ number_format($totalGuests) }}</div>
            <div class="mayhen_account_kpi_desc">{{ number_format($accountMetrics['invited_links_count'] ?? 0) }} lời mời • {{ number_format($accountMetrics['sent_links_count'] ?? 0) }} đã gửi</div>
        </a>

        <a href="{{ $activeInvitation ? route('guests.index', $activeInvitation->id) : route('account.invitations') }}" class="mayhen_account_kpi_card mayhen_account_kpi_card--link">
            <div class="mayhen_account_kpi_header">
                <span class="mayhen_account_kpi_title">Người Xác Nhận Đến</span>
                <svg class="mayhen_account_kpi_icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
            </div>
            <div class="mayhen_account_kpi_val">{{ number_format($attendingGuests) }}</div>
            <div class="mayhen_account_kpi_desc">{{ number_format($accountMetrics['confirmed_adults'] ?? 0) }} người lớn • {{ number_format($accountMetrics['confirmed_children'] ?? 0) }} trẻ em</div>
        </a>

        <a href="{{ $activeInvitation ? route('account.wishes.index', $activeInvitation->id) : route('account.invitations') }}" class="mayhen_account_kpi_card mayhen_account_kpi_card--link">
            <div class="mayhen_account_kpi_header">
                <span class="mayhen_account_kpi_title">Lời Chúc Phúc</span>
                <svg class="mayhen_account_kpi_icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                </svg>
            </div>
            <div class="mayhen_account_kpi_val">{{ number_format($totalWishes) }}</div>
            <div class="mayhen_account_kpi_desc">Tình cảm từ bạn bè &amp; gia đình</div>
        </a>
    </div>

    <!-- Compact Countdown / Status Strip (No heavy invitation preview on Overview) -->
    @if($activeInvitation)
        <div class="mayhen_account_overview_strip" data-ops-tour-anchor="account-active-wedding">
            <div class="mayhen_account_overview_strip_info">
                <span class="mayhen_account_overview_dot {{ $activeInvitation->is_published ? 'is-live' : 'is-draft' }}"></span>
                <div class="mayhen_account_overview_strip_text">
                    <strong>{{ $groomName }} &amp; {{ $brideName }}</strong>
                    <span>
                        @if($wedding && $wedding->wedding_date)
                            Ngày cưới {{ \Carbon\Carbon::parse($wedding->wedding_date)->format('d/m/Y') }}
                            @if($daysLeft > 0)
                                &bull; Còn <strong>{{ $daysLeft }} ngày</strong>
                            @elseif($daysLeft === 0)
                                &bull; <strong>Hôm nay là Ngày Trọng Đại!</strong>
                            @else
                                &bull; Kỷ niệm {{ abs($daysLeft) }} ngày
                            @endif
                        @else
                            Chưa thiết lập ngày cưới
                        @endif
                    </span>
                </div>
            </div>
            <div class="mayhen_account_overview_strip_actions">
                <a href="{{ route('account.invitations') }}" class="mayhen_account_btn mayhen_account_btn_outline mayhen_account_btn_sm">
                    Quản Lý Thiệp Cưới &rarr;
                </a>
            </div>
        </div>
    @else
        <div class="mayhen_account_overview_strip" data-ops-tour-anchor="account-active-wedding">
            <div class="mayhen_account_overview_strip_info">
                <div class="mayhen_account_overview_strip_text">
                    <strong>Bạn chưa tạo mẫu thiệp cưới nào</strong>
                    <span>Khám phá kho mẫu Quiet Luxury và khởi tạo thiệp chỉ trong vài phút.</span>
                </div>
            </div>
            <div class="mayhen_account_overview_strip_actions">
                <a href="{{ route('templates.index') }}" class="mayhen_account_btn mayhen_account_btn_gold mayhen_account_btn_sm">
                    Khám Phá Kho Mẫu &rarr;
                </a>
            </div>
        </div>
    @endif

    <!-- Clean Overview Workspace Tools Grid -->
    <section class="mayhen_account_section" data-ops-tour-anchor="account-quick-actions">
        <div class="mayhen_account_section_header">
            <h2 class="mayhen_account_section_title">Tiện Ích Quản Lý Tiệc Cưới</h2>
            <a href="{{ route('pricing') }}" class="mayhen_account_section_link">Xem bảng giá &amp; quyền lợi &rarr;</a>
        </div>

        <div class="mayhen_account_overview_tools">
            <a href="{{ route('account.invitations') }}" class="mayhen_account_tool_tile">
                <span class="mayhen_account_tool_icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                        <polyline points="22,6 12,13 2,6"></polyline>
                    </svg>
                </span>
                <span class="mayhen_account_tool_body">
                    <span class="mayhen_account_tool_title">Thiệp Cưới Của Tôi</span>
                    <span class="mayhen_account_tool_sub">Sửa Studio, link gửi &amp; mã QR</span>
                </span>
                <span class="mayhen_account_tool_arrow" aria-hidden="true">›</span>
            </a>

            <a href="{{ $activeInvitation ? route('account.slideshow.studio', $activeInvitation->id) : route('account.invitations') }}" class="mayhen_account_tool_tile">
                <span class="mayhen_account_tool_icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="2" y="4" width="20" height="14" rx="2"></rect>
                        <polygon points="10 8.5 15 11 10 13.5 10 8.5" fill="currentColor" stroke="none"></polygon>
                        <line x1="8" y1="21" x2="16" y2="21"></line>
                    </svg>
                </span>
                <span class="mayhen_account_tool_body">
                    <span class="mayhen_account_tool_title">Slide Trình Chiếu 16:9</span>
                    <span class="mayhen_account_tool_sub">Phim ảnh cưới chiếu LED tiệc</span>
                </span>
                <span class="mayhen_account_tool_arrow" aria-hidden="true">›</span>
            </a>

            <a href="{{ $activeInvitation ? route('account.metaverse.studio', $activeInvitation->id) : route('account.invitations') }}" class="mayhen_account_tool_tile mayhen_account_tool_tile--metaverse">
                <span class="mayhen_account_tool_icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 2L2 7l10 5 10-5-10-5z"></path>
                        <path d="M2 17l10 5 10-5"></path>
                        <path d="M2 12l10 5 10-5"></path>
                    </svg>
                </span>
                <span class="mayhen_account_tool_body">
                    <span class="mayhen_account_tool_title">Đám Cưới Online 3D</span>
                    <span class="mayhen_account_tool_sub">Cung điện 3D, xếp ghế &amp; sự kiện 72h</span>
                </span>
                <span class="mayhen_account_tool_arrow" aria-hidden="true">›</span>
            </a>

            <a href="{{ $activeInvitation ? route('guests.index', $activeInvitation->id) : route('account.invitations') }}" class="mayhen_account_tool_tile">
                <span class="mayhen_account_tool_icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                    </svg>
                </span>
                <span class="mayhen_account_tool_body">
                    <span class="mayhen_account_tool_title">Khách Mời &amp; RSVP</span>
                    <span class="mayhen_account_tool_sub">Thiệp tên riêng &amp; xác nhận đến</span>
                </span>
                <span class="mayhen_account_tool_arrow" aria-hidden="true">›</span>
            </a>

            <a href="{{ $activeInvitation ? route('account.gifts.index', $activeInvitation->id) : route('account.invitations') }}" class="mayhen_account_tool_tile">
                <span class="mayhen_account_tool_icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="20 12 20 22 4 22 4 12"></polyline>
                        <rect x="2" y="7" width="20" height="5"></rect>
                        <line x1="12" y1="22" x2="12" y2="7"></line>
                    </svg>
                </span>
                <span class="mayhen_account_tool_body">
                    <span class="mayhen_account_tool_title">Sổ Mừng Cưới</span>
                    <span class="mayhen_account_tool_sub">Ghi nhận tiền mừng &amp; thống kê</span>
                </span>
                <span class="mayhen_account_tool_arrow" aria-hidden="true">›</span>
            </a>

            <a href="{{ $activeInvitation ? route('seating.index', $activeInvitation->id) : route('account.invitations') }}" class="mayhen_account_tool_tile">
                <span class="mayhen_account_tool_icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"></circle>
                        <circle cx="12" cy="12" r="3.5"></circle>
                        <line x1="12" y1="3" x2="12" y2="6"></line>
                        <line x1="12" y1="18" x2="12" y2="21"></line>
                    </svg>
                </span>
                <span class="mayhen_account_tool_body">
                    <span class="mayhen_account_tool_title">Sơ Đồ Xếp Bàn Tiệc</span>
                    <span class="mayhen_account_tool_sub">Xếp chỗ trực quan &amp; in A4</span>
                </span>
                <span class="mayhen_account_tool_arrow" aria-hidden="true">›</span>
            </a>

            <a href="{{ $activeInvitation ? route('live_wall.settings', $activeInvitation->id) : route('account.invitations') }}" class="mayhen_account_tool_tile">
                <span class="mayhen_account_tool_icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="2" y="3" width="20" height="14" rx="2"></rect>
                        <line x1="8" y1="21" x2="16" y2="21"></line>
                        <line x1="12" y1="17" x2="12" y2="21"></line>
                    </svg>
                </span>
                <span class="mayhen_account_tool_body">
                    <span class="mayhen_account_tool_title">Màn Chiếu &amp; Điều Phối</span>
                    <span class="mayhen_account_tool_sub">Live Wall lời chúc &amp; đón khách</span>
                </span>
                <span class="mayhen_account_tool_arrow" aria-hidden="true">›</span>
            </a>

            <a href="{{ $activeInvitation ? route('memory.settings', $activeInvitation->id) : route('account.invitations') }}" class="mayhen_account_tool_tile">
                <span class="mayhen_account_tool_icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                    </svg>
                </span>
                <span class="mayhen_account_tool_body">
                    <span class="mayhen_account_tool_title">Két Kỷ Niệm &amp; Hộp Thư</span>
                    <span class="mayhen_account_tool_sub">Lưu ảnh, lời chúc &amp; sách kỷ yếu</span>
                </span>
                <span class="mayhen_account_tool_arrow" aria-hidden="true">›</span>
            </a>

            <a href="{{ route('account.orders') }}" class="mayhen_account_tool_tile">
                <span class="mayhen_account_tool_icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                        <line x1="2" y1="10" x2="22" y2="10"></line>
                    </svg>
                </span>
                <span class="mayhen_account_tool_body">
                    <span class="mayhen_account_tool_title">Đơn Hàng &amp; Gói Cước</span>
                    <span class="mayhen_account_tool_sub">Lịch sử VietQR &amp; thời hạn gói</span>
                </span>
                <span class="mayhen_account_tool_arrow" aria-hidden="true">›</span>
            </a>
        </div>
    </section>

    <!-- Recent Wishes from Guests -->
    <div class="mayhen_account_section" data-ops-tour-anchor="account-wishes">
        <div class="mayhen_account_section_header">
            <h2 class="mayhen_account_section_title">Lời Chúc Phúc Mới Nhất</h2>
            @if($activeInvitation)
                <a href="{{ route('account.wishes.index', $activeInvitation->id) }}" class="mayhen_account_section_link">
                    Quản lý sổ lưu bút ({{ $totalWishes }}) &rarr;
                </a>
            @endif
        </div>

        @if($recentWishes->isNotEmpty())
            <div class="mayhen_account_wishes_list">
                @foreach($recentWishes as $wish)
                    <div class="mayhen_account_wish_item">
                        <div class="mayhen_account_wish_meta">
                            <span class="mayhen_account_wish_author">{{ $wish->name ?? 'Khách quý' }}</span>
                            <span>{{ $wish->created_at ? $wish->created_at->format('d/m/Y H:i') : '' }}</span>
                        </div>
                        <div class="mayhen_account_wish_text">
                            "{{ $wish->message }}"
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="mayhen_account_wishes_empty">
                Chưa có lời chúc nào được gửi đến. Hãy chia sẻ liên kết thiệp cưới trong mục <strong>Thiệp Cưới Của Tôi</strong> nhé!
            </div>
        @endif
    </div>
@endsection
