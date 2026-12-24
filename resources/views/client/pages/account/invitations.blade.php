@extends('client.pages.account.layout')

@php
    $pageTitle = 'Thiệp Cưới Của Tôi';
@endphp

@section('account_breadcrumb', 'Thiệp Cưới Của Tôi')

@section('account_content')
    <div class="mayhen_inv_page_head">
        <div class="mayhen_inv_page_head_left">
            <div class="mayhen_inv_title_row">
                <h2 class="mayhen_inv_page_title">Thiệp Cưới Của Tôi ({{ $invitations->total() }})</h2>
                @if(!empty($quotaSummary))
                    <span class="mayhen_inv_quota_pill">
                        {{ $quotaSummary['plan_label'] }}
                        @if(!$quotaSummary['is_unlimited'])
                            &bull; {{ $quotaSummary['used'] }}/{{ $quotaSummary['limit'] }} thiệp
                        @endif
                    </span>
                @endif
            </div>
            @if(!empty($quotaSummary) && !$quotaSummary['is_unlimited'])
                <p class="mayhen_inv_page_sub">
                    Còn <strong>{{ $quotaSummary['remaining'] }}</strong> lượt tạo &bull; mỗi thiệp mới lưu trữ <strong>{{ $quotaSummary['duration_months'] }} tháng</strong>
                    @if(!empty($quotaSummary['plan_expires_at']))
                        &bull; Hạn gói: {{ $quotaSummary['plan_expires_at']->format('d/m/Y') }}
                    @endif
                </p>
            @endif
        </div>
        <div class="mayhen_inv_page_head_actions">
            @if(!empty($quotaSummary) && !$quotaSummary['is_unlimited'] && $quotaSummary['plan_slug'] !== 'pro')
                <a href="{{ $quotaSummary['plan_slug'] === 'plus' ? route('checkout.show', 'pro') : route('pricing') }}" class="mayhen_account_btn mayhen_account_btn_outline mayhen_account_btn_sm">
                    Nâng Cấp Gói
                </a>
            @endif
            <a href="{{ route('templates.index') }}" class="mayhen_account_btn mayhen_account_btn_gold mayhen_account_btn_sm">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                <span>Tạo Mẫu Mới</span>
            </a>
        </div>
    </div>

    {{-- Thanh Gọn Nhập Mã Bàn Giao Từ Studio (mở khi cần để tiết kiệm không gian) --}}
    <details class="mayhen_inv_claim_bar">
        <summary class="mayhen_inv_claim_summary">
            <span>🔑 Có mã nhận thiệp cưới 6 ký tự từ Studio / Wedding Planner?</span>
            <span class="mayhen_inv_claim_cta">Nhập mã ▾</span>
        </summary>
        <form action="{{ route('account.claim_partner_invitation') }}" method="POST" class="mayhen_inv_claim_form">
            @csrf
            <input
                type="text"
                name="handover_code"
                maxlength="6"
                placeholder="Ví dụ: AB88CD"
                required
                class="mayhen_inv_claim_input"
            >
            <button type="submit" class="mayhen_account_btn mayhen_account_btn_primary mayhen_account_btn_sm">
                Nhận Thiệp
            </button>
        </form>
    </details>

    @if($invitations->isNotEmpty())
        <div class="mayhen_account_invitations_grid">
            @foreach($invitations as $inv)
                @php
                    $wedding = $inv->wedding;
                    $groomName = $wedding->groom_name ?? 'Chú Rể';
                    $brideName = $wedding->bride_name ?? 'Cô Dâu';
                    $templateName = $inv->template->name ?? ('Mẫu Thiệp ' . \App\Models\PlatformSetting::getBrandName());
                    $coverPhoto = $wedding->cover_photo_url ?: ($inv->template->thumbnail_url ?: asset('assets/client/images/hero-default.webp'));
                    $isLocked = !empty($inv->custom_config['is_locked']);
                    $guestCount = $wedding ? $wedding->guests->count() : 0;
                @endphp
                <div class="mayhen_account_invitation_card">
                    <div class="mayhen_account_card_media">
                        <img src="{{ $coverPhoto }}" alt="{{ $groomName }} & {{ $brideName }}" class="mayhen_account_card_img" onerror="this.onerror=null; this.src='{{ asset('assets/client/images/hero-default.webp') }}';">
                        <span class="mayhen_account_card_badge">{{ $templateName }}</span>

                        <div style="position: absolute; bottom: 10px; right: 10px;">
                            @if($isLocked)
                                <span class="mayhen_account_status_badge locked" style="background: rgba(255,235,238,0.9); backdrop-filter: blur(4px);">
                                    <span class="mayhen_account_status_dot"></span>
                                    Bị Khóa
                                </span>
                            @elseif($inv->is_published)
                                <span class="mayhen_account_status_badge published" style="background: rgba(232,245,233,0.9); backdrop-filter: blur(4px);">
                                    <span class="mayhen_account_status_dot"></span>
                                    Đang Xuất Bản
                                </span>
                            @else
                                <span class="mayhen_account_status_badge draft" style="background: rgba(255,248,225,0.9); backdrop-filter: blur(4px);">
                                    <span class="mayhen_account_status_dot"></span>
                                    Bản Nháp
                                </span>
                            @endif
                        </div>
                    </div>

                    <div class="mayhen_account_card_body">
                        <div class="mayhen_inv_card_head">
                            <h3 class="mayhen_account_card_title">{{ $groomName }} &amp; {{ $brideName }}</h3>
                            <div class="mayhen_inv_card_meta">
                                <span>{{ $wedding && $wedding->wedding_date ? \Carbon\Carbon::parse($wedding->wedding_date)->format('d/m/Y') : 'Chưa đặt ngày' }}</span>
                                <span>&bull;</span>
                                <span>{{ $guestCount }} khách</span>
                                <span>&bull;</span>
                                @if($inv->expires_at)
                                    @php
                                        $isExpired = $inv->expires_at->isPast();
                                        $daysDiff = (int) now()->diffInDays($inv->expires_at, false);
                                    @endphp
                                    @if(!$isExpired && $daysDiff <= 14)
                                        <span class="mayhen_inv_exp_warn">Còn {{ $daysDiff }} ngày</span>
                                    @elseif($isExpired && abs($daysDiff) <= 7)
                                        <span class="mayhen_inv_exp_danger">Ân hạn {{ 7 - abs($daysDiff) }} ngày</span>
                                    @elseif($isExpired)
                                        <span class="mayhen_inv_exp_muted">Hết hạn</span>
                                    @else
                                        <span>HSD {{ $inv->expires_at->format('d/m/Y') }}</span>
                                    @endif
                                @else
                                    <span>Vĩnh viễn</span>
                                @endif
                            </div>
                        </div>

                        {{-- Độ Sẵn Sàng (gọn 1 hàng) --}}
                        @php
                            $readiness = $readinessMap[$inv->id] ?? null;
                        @endphp
                        @if($readiness)
                            <div class="mayhen_readiness_indicator mayhen_inv_readiness_compact">
                                <div class="mayhen_readiness_header">
                                    <span class="mayhen_readiness_title">
                                        Sẵn sàng: <strong style="color: {{ $readiness['score'] >= 85 ? '#2E7D32' : ($readiness['score'] >= 50 ? '#9C7A4A' : '#C62828') }};">{{ $readiness['score'] }}%</strong>
                                    </span>
                                    <button
                                        type="button"
                                        class="mayhen_readiness_toggle_btn"
                                        data-invitation-id="{{ $inv->id }}"
                                        data-couple-name="{{ $groomName }} & {{ $brideName }}"
                                        data-readiness="{{ json_encode($readiness) }}"
                                    >
                                        {{ $readiness['passed_count'] }}/{{ $readiness['total_count'] }} bước ›
                                    </button>
                                </div>
                                <div class="mayhen_readiness_track">
                                    <div class="mayhen_readiness_fill" style="background: {{ $readiness['score'] >= 85 ? '#2E7D32' : ($readiness['score'] >= 50 ? '#C5A880' : '#D9B4A7') }}; width: {{ $readiness['score'] }}%;"></div>
                                </div>
                            </div>
                        @endif

                        <!-- Link thiệp công khai -->
                        <div class="mayhen_inv_link_row">
                            <span class="mayhen_inv_link_text">{{ url('/thiep/' . $inv->slug) }}</span>
                            <button type="button" class="mayhen_account_copy_btn mayhen_inv_copy_sm" data-copy-invitation-url="{{ url('/thiep/' . $inv->slug) }}" data-default-label="Chép">
                                <span class="mayhen_copy_label">Chép</span>
                            </button>
                        </div>

                        <!-- 1. Cặp nút hành động chính -->
                        <div class="mayhen_inv_primary_row">
                            <a href="{{ route('invitation.create', ['edit' => $inv->slug]) }}" class="mayhen_account_btn mayhen_account_btn_primary mayhen_account_btn_sm">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 20h9"></path>
                                    <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                                </svg>
                                <span>Vào Studio</span>
                            </a>

                            <a href="{{ route('invitation.show', $inv->slug) }}" target="_blank" class="mayhen_account_btn mayhen_account_btn_outline mayhen_account_btn_sm">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                <span>Xem Thiệp</span>
                            </a>
                        </div>

                        <!-- 1b. Cổng Đám Cưới Online 3D (Mayhen Wedding Metaverse — Gói PRO) -->
                        <div class="mayhen_inv_metaverse_row">
                            <a href="{{ route('account.metaverse.studio', $inv->id) }}" class="mayhen_inv_metaverse_btn" title="Tạo & Quản lý Không gian Đám Cưới 3D Online (Gói PRO)">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 2L2 7l10 5 10-5-10-5z"></path>
                                    <path d="M2 17l10 5 10-5"></path>
                                    <path d="M2 12l10 5 10-5"></path>
                                </svg>
                                <span>{{ $inv->metaverseEvent ? 'Quản Lý Đám Cưới Online 3D' : 'Tạo Đám Cưới Online 3D' }}</span>
                                <span class="mayhen_inv_metaverse_badge">{{ $inv->metaverseEvent ? $inv->metaverseEvent->status_label : 'PRO' }}</span>
                            </a>
                        </div>

                        <!-- 2. Lưới 6 nút gọn 3 cột (tận dụng toàn bộ chiều ngang) -->
                        <div class="mayhen_inv_quick_grid">
                            <a href="{{ route('guests.index', $inv->id) }}" class="mayhen_inv_quick_btn" title="Quản lý danh sách khách mời & RSVP">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="9" cy="7" r="4"></circle>
                                </svg>
                                <span>Khách Mời</span>
                            </a>

                            <a href="{{ route('account.slideshow.studio', $inv->id) }}" class="mayhen_inv_quick_btn mayhen_inv_quick_btn--gold" title="Tạo Slide Trình Chiếu 16:9 màn hình LED tiệc cưới (Gói Plus trở lên)">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                                    <polygon points="10 7.5 15 10 10 12.5 10 7.5"></polygon>
                                </svg>
                                <span>Slide 16:9</span>
                            </a>

                            <a href="{{ route('seating.index', $inv->id) }}" class="mayhen_inv_quick_btn" title="Sơ đồ xếp bàn tiệc cưới">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <circle cx="12" cy="12" r="4"></circle>
                                </svg>
                                <span>Xếp Bàn</span>
                            </a>

                            <a href="{{ route('account.wishes.index', $inv->id) }}" class="mayhen_inv_quick_btn" title="Sổ lưu bút & lời chúc phúc">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                                </svg>
                                <span>Lưu Bút</span>
                            </a>

                            <a href="{{ route('account.gifts.index', $inv->id) }}" class="mayhen_inv_quick_btn" title="Quản lý tiền mừng cưới & VietQR">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                                    <line x1="2" y1="10" x2="22" y2="10"></line>
                                </svg>
                                <span>Sổ Mừng</span>
                            </a>

                            <a href="{{ route('account.invitations.settings', $inv->id) }}" class="mayhen_inv_quick_btn" title="Cài đặt thiệp cưới">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="3"></circle>
                                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                                </svg>
                                <span>Cài Đặt</span>
                            </a>
                        </div>

                        <!-- 3. Nút mở Popup Công cụ & Quản lý thiệp (thay thế dropdown xổ xuống) -->
                        <button type="button"
                            class="mayhen_account_more_tools_trigger"
                            data-open-inv-tools="{{ $inv->id }}"
                            data-couple-name="{{ $groomName }} &amp; {{ $brideName }}"
                            data-template-name="{{ $templateName }}"
                            data-status-label="{{ $isLocked ? 'Tạm khóa' : ($inv->is_published ? 'Đang xuất bản' : 'Bản nháp') }}">
                            <span class="mayhen_account_more_tools_trigger_label">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="3" y="3" width="7" height="7" rx="1.5"></rect>
                                    <rect x="14" y="3" width="7" height="7" rx="1.5"></rect>
                                    <rect x="14" y="14" width="7" height="7" rx="1.5"></rect>
                                    <rect x="3" y="14" width="7" height="7" rx="1.5"></rect>
                                </svg>
                                <span>Công cụ &amp; Quản lý thiệp</span>
                            </span>
                            <svg class="mayhen_account_more_tools_trigger_arrow" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="9 18 15 12 9 6"></polyline>
                            </svg>
                        </button>

                        <template id="mayhen_inv_tools_tpl_{{ $inv->id }}">
                            {{-- Hàng thao tác nhanh đầu popup --}}
                            <div class="mayhen_account_tools_quickbar" data-tools-quickbar>
                                @if(!$isLocked)
                                    <form action="{{ route('account.invitations.toggle_publish', $inv->id) }}" method="POST" class="mayhen_account_tools_quickbar_form" @if($inv->is_published) onsubmit="return confirm('Bạn có chắc muốn tạm dừng xuất bản thiệp cưới này về bản nháp? Khách truy cập đường link công khai sẽ tạm thời không xem được thiệp.');" @endif>
                                        @csrf
                                        <button type="submit" class="mayhen_account_tools_pill">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <circle cx="12" cy="12" r="10"></circle>
                                                @if($inv->is_published)
                                                    <line x1="10" y1="15" x2="10" y2="9"></line>
                                                    <line x1="14" y1="15" x2="14" y2="9"></line>
                                                @else
                                                    <polygon points="10 8 16 12 10 16 10 8"></polygon>
                                                @endif
                                            </svg>
                                            <span>{{ $inv->is_published ? 'Tạm Dừng Xuất Bản' : 'Xuất Bản Trực Tuyến' }}</span>
                                        </button>
                                    </form>
                                @else
                                    <button type="button" disabled class="mayhen_account_tools_pill">
                                        <span>Tạm Khóa Bởi Quản Trị</span>
                                    </button>
                                @endif

                                @if($inv->wedding?->partner && (int) $inv->wedding->user_id === (int) auth()->id() && (int) $inv->wedding->partner->user_id !== (int) auth()->id())
                                    <form action="{{ route('account.studio_access.toggle', $inv->id) }}" method="POST" class="mayhen_account_tools_quickbar_form">
                                        @csrf
                                        <button type="submit" class="mayhen_account_tools_pill" title="Studio xem và quản lý khách mời, sơ đồ bàn, sổ mừng cưới, check-in, tên miền của thiệp này">
                                            <span>{{ $inv->wedding->studio_access_granted ? 'Tắt quyền studio' : 'Cho phép studio' }} {{ $inv->wedding->partner->business_name }}{{ $inv->wedding->studio_access_granted ? '' : ' hỗ trợ' }}</span>
                                        </button>
                                    </form>
                                @endif

                                <button type="button" class="mayhen_account_tools_pill mayhen_account_tools_pill--accent btn-open-renewal-modal" data-invitation-id="{{ $inv->id }}">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
                                    </svg>
                                    <span>Gia Hạn</span>
                                </button>

                                <button type="button"
                                    class="mayhen_account_tools_pill mayhen_account_qr_trigger"
                                    data-invitation-url="{{ url('/thiep/' . $inv->slug) }}"
                                    data-couple-name="{{ $groomName }} &amp; {{ $brideName }}"
                                    data-wedding-date="{{ $wedding && $wedding->wedding_date ? \Carbon\Carbon::parse($wedding->wedding_date)->format('d/m/Y') : '' }}"
                                    data-template-name="{{ $templateName }}"
                                    data-invitation-slug="{{ $inv->slug }}"
                                    title="Tạo mã QR &amp; thẻ in thiệp cưới">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect x="3" y="3" width="7" height="7"></rect>
                                        <rect x="14" y="3" width="7" height="7"></rect>
                                        <rect x="14" y="14" width="7" height="7"></rect>
                                        <rect x="3" y="14" width="7" height="7"></rect>
                                    </svg>
                                    <span>Mã QR</span>
                                </button>

                                <button type="button"
                                    class="mayhen_account_tools_pill btn-open-ceremony-fork-modal"
                                    data-invitation-id="{{ $inv->id }}"
                                    data-title="{{ $inv->title ?? 'Thiệp Cưới' }}"
                                    data-groom="{{ $groomName }}"
                                    data-bride="{{ $brideName }}"
                                    data-options-url="{{ route('account.ceremony.fork_options', $inv->id) }}"
                                    data-fork-url="{{ route('account.ceremony.fork', $inv->id) }}"
                                    title="Nhân bản thiệp cưới riêng cho Nhà Trai (Lễ Thành Hôn) hoặc Nhà Gái (Lễ Vu Quy)">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                                        <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                                    </svg>
                                    <span>Nhân Bản Vu Quy / Tân Hôn</span>
                                </button>

                                <a href="{{ route('account.invitations.download_archive', $inv->id) }}" class="mayhen_account_tools_pill" title="Tải toàn bộ dữ liệu kỷ niệm .ZIP">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                        <polyline points="7 10 12 15 17 10"></polyline>
                                        <line x1="12" y1="15" x2="12" y2="3"></line>
                                    </svg>
                                    <span>Tải .ZIP</span>
                                </a>
                            </div>

                            {{-- Nhóm 1: Nội dung & Trải nghiệm thiệp --}}
                            <div class="mayhen_account_tools_group" data-tools-group>
                                <h4 class="mayhen_account_tools_group_title">Nội dung &amp; Trải nghiệm thiệp</h4>
                                <div class="mayhen_account_tools_list">
                                    <a href="{{ route('account.love_story.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Quản lý các cột mốc tình yêu, ảnh kỷ niệm và dòng thời gian lãng mạn">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg></span>
                                        <span class="mayhen_account_tools_item_text">Hành Trình Yêu</span>
                                    </a>
                                    <a href="{{ route('account.gallery.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Quản lý Album 10 ảnh cưới nghệ thuật, bố cục tạp chí và chế độ Lightbox phóng to">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg></span>
                                        <span class="mayhen_account_tools_item_text">Album 10 Ảnh Cưới</span>
                                    </a>
                                    <a href="{{ route('account.focal_point.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Căn chỉnh điểm lấy nét và bố cục ảnh cưới đa tỷ lệ màn hình">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><circle cx="12" cy="12" r="3"></circle><line x1="12" y1="2" x2="12" y2="6"></line><line x1="12" y1="18" x2="12" y2="22"></line><line x1="2" y1="12" x2="6" y2="12"></line><line x1="18" y1="12" x2="22" y2="12"></line></svg></span>
                                        <span class="mayhen_account_tools_item_text">Tiêu Cự Ảnh</span>
                                    </a>
                                    <a href="{{ route('account.music.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Thư viện nhạc Quiet Luxury, tải nhạc riêng &amp; nút đĩa than nổi">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><circle cx="12" cy="12" r="3"></circle></svg></span>
                                        <span class="mayhen_account_tools_item_text">Âm Nhạc Hôn Lễ</span>
                                    </a>
                                    <a href="{{ route('account.wax_seal.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Tùy biến con dấu sáp 3D, khắc monogram và hiệu ứng mở phong bì">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle><circle cx="12" cy="12" r="4.5"></circle></svg></span>
                                        <span class="mayhen_account_tools_item_text">Dấu Sáp Hoàng Gia</span>
                                    </a>
                                    <a href="{{ route('account.dresscode.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Quản lý quy chuẩn trang phục và bảng màu gợi ý cho khách">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20.38 3.46L16 2a4 4 0 0 1-8 0L3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z"></path></svg></span>
                                        <span class="mayhen_account_tools_item_text">Bảng Màu Dresscode</span>
                                    </a>
                                    <a href="{{ route('account.timeline.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Quản lý lịch trình nghi thức hôn lễ chi tiết">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 15 14"></polyline></svg></span>
                                        <span class="mayhen_account_tools_item_text">Lịch Trình Hôn Lễ</span>
                                    </a>
                                    <a href="{{ route('account.location_advisory.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Quản lý định vị GPS, bãi đỗ xe và dự báo thời tiết ngày cưới">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg></span>
                                        <span class="mayhen_account_tools_item_text">Bản Đồ &amp; Thời Tiết</span>
                                    </a>
                                    <a href="{{ route('account.gift_registry.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Cấu hình Hộp Mừng Cưới 3D, VietQR NAPAS và Quà tân hôn">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 12 20 22 4 22 4 12"></polyline><rect x="2" y="7" width="20" height="5"></rect><line x1="12" y1="22" x2="12" y2="7"></line><path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z"></path><path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"></path></svg></span>
                                        <span class="mayhen_account_tools_item_text">Hộp Mừng &amp; VietQR</span>
                                    </a>
                                    <a href="{{ route('account.interactive_ending.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Quản lý Sổ Ký Tên cảm ứng, Lưu Bút và Lời Cảm Ơn">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg></span>
                                        <span class="mayhen_account_tools_item_text">Sổ Ký Tên &amp; Cảm Ơn</span>
                                    </a>
                                    <a href="{{ route('account.multilingual.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Cấu hình đa ngôn ngữ (Anh, Hàn, Trung) và bản dịch quốc tế">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg></span>
                                        <span class="mayhen_account_tools_item_text">Đa Ngôn Ngữ</span>
                                    </a>
                                    <a href="{{ route('account.persona.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Soạn lời ngỏ riêng biệt cho từng nhóm khách">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg></span>
                                        <span class="mayhen_account_tools_item_text">Lời Ngỏ Nhóm</span>
                                    </a>
                                    <a href="{{ route('account.smart_groups.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Phân tuyến sự kiện &amp; lịch trình riêng cho từng nhóm khách">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"></polygon><polyline points="2 17 12 22 22 17"></polyline><polyline points="2 12 12 17 22 12"></polyline></svg></span>
                                        <span class="mayhen_account_tools_item_text">Thiệp Theo Nhóm</span>
                                    </a>
                                    <a href="{{ route('account.paper_scan.create', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Quét ảnh thiệp cưới giấy &amp; tự động trích xuất thông tin bằng AI">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path><circle cx="12" cy="13" r="4"></circle></svg></span>
                                        <span class="mayhen_account_tools_item_text">Quét Thiệp Giấy AI</span>
                                    </a>
                                    <a href="{{ route('account.stationery.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Bộ ấn phẩm &amp; thiệp đồng bộ đa định dạng">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"></rect><line x1="3" y1="9" x2="21" y2="9"></line></svg></span>
                                        <span class="mayhen_account_tools_item_text">Bộ Thiệp Đồng Bộ</span>
                                    </a>
                                    <a href="{{ route('account.companion_card.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Thẻ kẹp kèm thiệp giấy &amp; QR để bàn">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"></rect><line x1="2" y1="10" x2="22" y2="10"></line></svg></span>
                                        <span class="mayhen_account_tools_item_text">Thẻ Kẹp Thiệp Giấy</span>
                                    </a>
                                </div>
                            </div>

                            {{-- Nhóm 2: Vận hành & Ngày cưới --}}
                            <div class="mayhen_account_tools_group" data-tools-group>
                                <h4 class="mayhen_account_tools_group_title">Vận hành &amp; Ngày cưới</h4>
                                <div class="mayhen_account_tools_list">
                                    <a href="{{ route('coordination.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Bảng điều khiển &amp; điều phối ngày cưới realtime">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg></span>
                                        <span class="mayhen_account_tools_item_text">Điều Phối</span>
                                    </a>
                                    <a href="{{ route('account.planner.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Kế hoạch việc cần làm &amp; dự toán chi phí">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"></path><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg></span>
                                        <span class="mayhen_account_tools_item_text">Kế Hoạch &amp; Chi Phí</span>
                                    </a>
                                    <a href="{{ route('account.events.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Quản lý đa sự kiện: Lễ Vu Quy, Thành Hôn, Tiệc Cưới">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg></span>
                                        <span class="mayhen_account_tools_item_text">Sự Kiện &amp; Lễ</span>
                                    </a>
                                    <a href="{{ route('account.table_capacity.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Báo cáo sĩ số bàn tiệc &amp; sóng lấp đầy thời gian thực">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"></rect><line x1="3" y1="9" x2="21" y2="9"></line><line x1="9" y1="21" x2="9" y2="9"></line></svg></span>
                                        <span class="mayhen_account_tools_item_text">Sĩ Số Bàn</span>
                                    </a>
                                    <a href="{{ route('account.table_finder.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Cấu hình thẻ vị trí bàn tiệc và thanh tra cứu số bàn">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polygon points="12 8 8 12 12 16 16 12 12 8"></polygon></svg></span>
                                        <span class="mayhen_account_tools_item_text">Tra Cứu Bàn Tiệc</span>
                                    </a>
                                    <a href="{{ route('account.household.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Báo cáo khách mời hộ gia đình &amp; bảng kê Bếp trưởng">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg></span>
                                        <span class="mayhen_account_tools_item_text">Bếp Tiệc &amp; Hộ Gia Đình</span>
                                    </a>
                                    <a href="{{ route('account.family_portal.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Cổng phụ huynh &amp; phân quyền gia đình hai bên">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg></span>
                                        <span class="mayhen_account_tools_item_text">Cổng Gia Đình</span>
                                    </a>
                                    <a href="{{ route('account.reminder.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Rà soát khách chưa phản hồi và nhắc hẹn RSVP 1-chạm">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg></span>
                                        <span class="mayhen_account_tools_item_text">Nhắc Hẹn RSVP</span>
                                    </a>
                                    <a href="{{ route('account.rsvp_history.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Sổ kiểm toán &amp; lịch sử biến động xác nhận tham dự">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg></span>
                                        <span class="mayhen_account_tools_item_text">Biến Động RSVP</span>
                                    </a>
                                    <a href="{{ route('account.rsvp_enforcement.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Hạn chót xác nhận tham dự, xe đưa đón &amp; khảo sát thực đơn">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg></span>
                                        <span class="mayhen_account_tools_item_text">Hạn Chót &amp; Đưa Đón</span>
                                    </a>
                                    <a href="{{ route('account.duplicate_guests.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Rà soát khách mời trùng lặp và gộp 1-chạm">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><polyline points="17 11 19 13 23 9"></polyline></svg></span>
                                        <span class="mayhen_account_tools_item_text">Lọc Trùng Khách</span>
                                    </a>
                                    <a href="{{ route('account.last_minute_logs.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Nhật ký thay đổi giờ chót &amp; xử lý phát sinh ngày cưới">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 8v4l3 3"></path><circle cx="12" cy="12" r="9"></circle></svg></span>
                                        <span class="mayhen_account_tools_item_text">Phát Sinh Giờ Chót</span>
                                    </a>
                                    <a href="{{ route('account.broadcast.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Ghim thông báo khẩn cấp đổi sảnh, lùi giờ hoặc bãi xe lên thiệp">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg></span>
                                        <span class="mayhen_account_tools_item_text">Băng Tin Khẩn Cấp</span>
                                    </a>
                                    <a href="{{ route('live_wall.settings', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Màn chiếu LED sân khấu thời gian thực">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg></span>
                                        <span class="mayhen_account_tools_item_text">Màn Chiếu LED</span>
                                    </a>
                                    <a href="{{ route('account.welcome_kiosk.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Màn hình chào mừng lễ tân &amp; Kiosk đón tiếp sảnh cưới">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"></rect><circle cx="12" cy="10" r="3"></circle><line x1="8" y1="21" x2="16" y2="21"></line></svg></span>
                                        <span class="mayhen_account_tools_item_text">Kiosk Sảnh Cưới</span>
                                    </a>
                                    <a href="{{ route('account.reschedule.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Thông báo dời ngày cưới &amp; yêu cầu xác nhận lại RSVP">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><path d="M8 14h8"></path></svg></span>
                                        <span class="mayhen_account_tools_item_text">Dời Lịch Cưới</span>
                                    </a>
                                </div>
                            </div>

                            {{-- Nhóm 3: Chia sẻ, Kỹ thuật & Lưu giữ kỷ niệm --}}
                            <div class="mayhen_account_tools_group" data-tools-group>
                                <h4 class="mayhen_account_tools_group_title">Chia sẻ, Kỹ thuật &amp; Lưu giữ kỷ niệm</h4>
                                <div class="mayhen_account_tools_list">
                                    <a href="{{ route('account.share.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Bộ công cụ chia sẻ Zalo &amp; thẻ xem trước OpenGraph">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"></circle><circle cx="6" cy="12" r="3"></circle><circle cx="18" cy="19" r="3"></circle><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line></svg></span>
                                        <span class="mayhen_account_tools_item_text">Chia Sẻ Zalo</span>
                                    </a>
                                    <a href="{{ route('account.invitations.domain', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Cấu hình tên miền riêng &amp; subdomain">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg></span>
                                        <span class="mayhen_account_tools_item_text">Tên Miền</span>
                                    </a>
                                    <a href="{{ route('account.invitations.analytics', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Báo cáo phân tích tương tác, lượt xem &amp; phễu chuyển đổi">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg></span>
                                        <span class="mayhen_account_tools_item_text">Thống Kê</span>
                                    </a>
                                    <a href="{{ route('account.quality_doctor.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Rà soát sức khỏe 10 Section và diễn tập mở thiệp">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"></path></svg></span>
                                        <span class="mayhen_account_tools_item_text">Bác Sĩ Chất Lượng</span>
                                    </a>
                                    <a href="{{ route('account.device_simulator.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Soi trực quan thiệp cưới trên iPhone, Android, iPad và Desktop">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2"></rect><line x1="12" y1="18" x2="12.01" y2="18"></line></svg></span>
                                        <span class="mayhen_account_tools_item_text">Soi Đa Thiết Bị</span>
                                    </a>
                                    <a href="{{ route('account.publish_diff.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Thanh tra &amp; so sánh bản nháp vs bản xuất bản">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="9" y1="15" x2="15" y2="15"></line></svg></span>
                                        <span class="mayhen_account_tools_item_text">So Sánh Nháp</span>
                                    </a>
                                    <a href="{{ route('photo_drop.manage', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Quản lý ảnh do khách mời chụp tại bàn tiệc">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path><circle cx="12" cy="13" r="4"></circle></svg></span>
                                        <span class="mayhen_account_tools_item_text">Ảnh Khách</span>
                                    </a>
                                    <a href="{{ route('account.signature_archive.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Kho lưu trữ nét ký tay độc bản của quan khách">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19l7-7 3 3-7 7-3-3z"></path><path d="M18 13l-1.5-7.5L2 2l3.5 14.5L13 18l5-5z"></path></svg></span>
                                        <span class="mayhen_account_tools_item_text">Bút Tích Ký Tên</span>
                                    </a>
                                    <a href="{{ route('memory.settings', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Két lưu trữ kỷ niệm số &amp; sách kỷ yếu lưu bút">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg></span>
                                        <span class="mayhen_account_tools_item_text">Két Kỷ Niệm</span>
                                    </a>
                                    <a href="{{ route('account.keepsake.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Lưu giữ kỷ niệm hậu sự kiện &amp; tâm thư cảm ơn">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg></span>
                                        <span class="mayhen_account_tools_item_text">Lưu Giữ Kỷ Niệm</span>
                                    </a>
                                    <a href="{{ route('account.time_capsule.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Hộp thời gian kỷ niệm tương lai">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg></span>
                                        <span class="mayhen_account_tools_item_text">Hộp Thời Gian</span>
                                    </a>
                                    <a href="{{ route('account.anniversary.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Nhắc hẹn kỷ niệm ngày cưới hàng năm">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle><polyline points="12 7 12 12 15 15"></polyline></svg></span>
                                        <span class="mayhen_account_tools_item_text">Kỷ Niệm Ngày Cưới</span>
                                    </a>
                                    <a href="{{ route('account.wedding_media.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Quản lý kho tệp hình ảnh &amp; dung lượng lưu trữ">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path></svg></span>
                                        <span class="mayhen_account_tools_item_text">Kho Tệp &amp; Dung Lượng</span>
                                    </a>
                                    <a href="{{ route('account.offline_pack.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Gói cứu cánh ngoại tuyến khi sảnh cưới mất sóng">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg></span>
                                        <span class="mayhen_account_tools_item_text">Gói Mất Mạng</span>
                                    </a>
                                    <a href="{{ route('account.invitations.resilience_kit', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Bộ tài liệu in ấn dự phòng sự cố ngày cưới A4/A3">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg></span>
                                        <span class="mayhen_account_tools_item_text">Bộ Dự Phòng</span>
                                    </a>
                                    <a href="{{ route('account.invitations.vendor_brief', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Tài liệu tác nghiệp tối giản cho MC, Nhà hàng &amp; Ekip ảnh">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg></span>
                                        <span class="mayhen_account_tools_item_text">Bản Đối Tác</span>
                                    </a>
                                    <a href="{{ route('memory.offline_archive', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Xuất toàn bộ kỷ niệm thành gói ZIP ngoại tuyến độc lập">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg></span>
                                        <span class="mayhen_account_tools_item_text">Gói Ngoại Tuyến</span>
                                    </a>
                                    <a href="{{ route('account.webhooks.index', $inv->id) }}" class="mayhen_account_tools_item" data-tool-item title="Tự động hóa &amp; Webhook (Telegram, Google Sheets, Zapier)">
                                        <span class="mayhen_account_tools_item_icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path></svg></span>
                                        <span class="mayhen_account_tools_item_text">Webhook</span>
                                    </a>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            @endforeach
        </div>

        @if($invitations->hasPages())
            <div style="margin-top: 24px;">
                {{ $invitations->links() }}
            </div>
        @endif
    @else
        <div class="mayhen_account_section mayhen_account_empty_state">
            <svg class="mayhen_account_empty_icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                <polyline points="22,6 12,13 2,6"></polyline>
            </svg>
            <h2 class="mayhen_account_empty_title">Chưa Có Thiệp Cưới Nào</h2>
            <p class="mayhen_account_empty_desc">
                Bạn chưa khởi tạo mẫu thiệp cưới nào. Hãy duyệt qua bộ sưu tập mẫu thiệp nghệ thuật của {{ \App\Models\PlatformSetting::getBrandName() }} và tạo thiệp ngay hôm nay.
            </p>
            <a href="{{ route('templates.index') }}" class="mayhen_account_btn mayhen_account_btn_gold" style="margin-top: 8px;">
                <span>Xem Kho Mẫu Thiệp</span>
            </a>
        </div>
    @endif

    {{-- Popup Công cụ & Quản lý thiệp (bo tròn mềm mại, không màu mè, không lạm dụng card) --}}
    <div id="mayhen_inv_tools_modal" class="mayhen_account_tools_modal" role="dialog" aria-modal="true" aria-labelledby="mayhen_inv_tools_modal_title" aria-hidden="true">
        <div class="mayhen_account_tools_modal_dialog">
            <div class="mayhen_account_tools_modal_handle" aria-hidden="true"></div>
            <div class="mayhen_account_tools_modal_header">
                <div class="mayhen_account_tools_modal_heading">
                    <h3 id="mayhen_inv_tools_modal_title" class="mayhen_account_tools_modal_title">Công cụ &amp; Quản lý thiệp</h3>
                    <div class="mayhen_account_tools_modal_meta">
                        <span id="mayhen_inv_tools_modal_template"></span>
                        <span id="mayhen_inv_tools_modal_status" class="mayhen_account_tools_modal_status"></span>
                    </div>
                </div>
                <button type="button" id="mayhen_inv_tools_modal_close" class="mayhen_account_tools_modal_close" aria-label="Đóng hộp thoại">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>
            <div class="mayhen_account_tools_modal_search_wrap">
                <div class="mayhen_account_tools_modal_search_box">
                    <svg class="mayhen_account_tools_modal_search_icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="search" id="mayhen_inv_tools_modal_search" class="mayhen_account_tools_modal_search" placeholder="Tìm nhanh công cụ (VD: nhạc, dấu sáp, tên miền, RSVP...)" autocomplete="off">
                </div>
            </div>
            <div id="mayhen_inv_tools_modal_body" class="mayhen_account_tools_modal_body"></div>
            <div id="mayhen_inv_tools_modal_empty" class="mayhen_account_tools_empty">Không tìm thấy công cụ phù hợp với từ khóa của bạn.</div>
        </div>
    </div>

    {{-- Modal Tự Phục Vụ Gia Hạn & Nâng Cấp Hạn Dùng Thiệp Cưới (Mục 13.4 DOCX) --}}
    <div id="mayhen_renewal_modal" style="display: none; position: fixed; inset: 0; background: rgba(31, 29, 26, 0.7); backdrop-filter: blur(6px); z-index: 99999; align-items: center; justify-content: center; padding: 16px;">
        <div style="background: #FFFFFF; border-radius: 18px; width: 100%; max-width: 580px; max-height: 90vh; overflow-y: auto; box-shadow: 0 20px 50px rgba(0,0,0,0.25); display: flex; flex-direction: column;">
            <div style="padding: 18px 24px; border-bottom: 1px solid #EAE3D9; display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span style="font-size: 20px;">⚡</span>
                    <h3 style="font-family: 'Playfair Display', serif; font-size: 1.25rem; font-weight: 700; color: #1F1D1A; margin: 0;">Gia Hạn & Nâng Cấp Thời Lượng</h3>
                </div>
                <button type="button" id="btn-close-renewal-modal" style="background: none; border: none; font-size: 20px; color: #7A726A; cursor: pointer; padding: 4px;">✕</button>
            </div>
            
            <div style="padding: 24px; display: flex; flex-direction: column; gap: 18px;">
                {{-- Thông tin hiện tại --}}
                <div style="background: #FAF8F5; border: 1px solid #EAE3D9; border-radius: 12px; padding: 14px 18px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
                    <div>
                        <span style="font-size: 11px; letter-spacing: 1px; color: #9C7A4A; font-weight: 700; text-transform: uppercase;">Trạng Thái Hạn Dùng</span>
                        <h4 id="renewal-inv-title" style="font-size: 14px; color: #1F1D1A; margin: 2px 0;">Đang tải...</h4>
                        <span id="renewal-inv-expiry" style="font-size: 12px; color: #7A726A;">Hạn hiện tại: ...</span>
                    </div>
                    <span id="renewal-status-badge" style="padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: 600; background: #EFE8DD; color: #6B5E4B;">Đang kiểm tra</span>
                </div>

                <div>
                    <h4 style="font-size: 13px; font-weight: 600; color: #1F1D1A; margin-bottom: 10px;">Chọn gói gia hạn / nâng cấp mong muốn:</h4>
                    <div id="renewal-plans-list" style="display: flex; flex-direction: column; gap: 10px;">
                        <div style="text-align: center; padding: 20px; color: #7A726A; font-style: italic;">Đang tải danh sách gói...</div>
                    </div>
                </div>
            </div>

            <div style="padding: 16px 24px; background: #FAF8F5; border-top: 1px solid #EAE3D9; display: flex; align-items: center; justify-content: flex-end; gap: 10px;">
                <button type="button" id="btn-cancel-renewal" class="mayhen_account_btn mayhen_account_btn_outline mayhen_account_btn_sm">Đóng</button>
                <button type="button" id="btn-proceed-renewal" class="mayhen_account_btn mayhen_account_btn_primary mayhen_account_btn_sm" style="background: linear-gradient(135deg, #C5A880 0%, #9C7A4A 100%); color: #FFF; border: none;" disabled>
                    Tiến Hành Gia Hạn
                </button>
            </div>
        </div>
    </div>

    {{-- Modal Nhân Bản Thiệp Cưới & Phân Tách Lễ Vu Quy - Tân Hôn (Mục 2.2 DOCX & Đề Án 125) --}}
    <div id="mayhen_ceremony_fork_modal" style="display: none; position: fixed; inset: 0; background: rgba(31, 29, 26, 0.7); backdrop-filter: blur(6px); z-index: 99999; align-items: center; justify-content: center; padding: 16px;">
        <div style="background: #FFFFFF; border-radius: 18px; width: 100%; max-width: 620px; max-height: 90vh; overflow-y: auto; box-shadow: 0 20px 50px rgba(0,0,0,0.25); display: flex; flex-direction: column;">
            <div style="padding: 18px 24px; border-bottom: 1px solid #EAE3D9; display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span style="font-size: 20px;">🌸👑</span>
                    <div>
                        <h3 style="font-family: 'Playfair Display', serif; font-size: 1.25rem; font-weight: 700; color: #1F1D1A; margin: 0;">Nhân Bản Lễ Cưới & Phân Nhánh</h3>
                        <span style="font-size: 12px; color: #7A726A;">Nhà Trai (Thành Hôn) • Nhà Gái (Vu Quy) • Tiệc Báo Hỷ</span>
                    </div>
                </div>
                <button type="button" id="btn-close-fork-modal" style="background: none; border: none; font-size: 20px; color: #7A726A; cursor: pointer; padding: 4px;">✕</button>
            </div>

            <form id="mayhen_fork_form" style="display: flex; flex-direction: column; margin: 0;">
                <div style="padding: 20px 24px; display: flex; flex-direction: column; gap: 16px;">
                    {{-- Thiệp gốc tóm tắt --}}
                    <div style="background: #FAF8F5; border: 1px solid #EAE3D9; border-radius: 12px; padding: 12px 16px;">
                        <span style="font-size: 11px; letter-spacing: 1px; color: #9C7A4A; font-weight: 700; text-transform: uppercase;">Thiệp Gốc Được Chọn</span>
                        <div id="fork-modal-source-title" style="font-size: 14px; font-weight: 600; color: #1F1D1A; margin-top: 2px;">...</div>
                        <div id="fork-modal-source-meta" style="font-size: 12px; color: #7A726A; margin-top: 2px;">...</div>
                    </div>

                    {{-- Danh sách 4 chế độ --}}
                    <div>
                        <label style="display: block; font-size: 13px; font-weight: 600; color: #1F1D1A; margin-bottom: 8px;">
                            Chọn Chế Độ Nhân Bản Phù Hợp Phong Tục:
                        </label>
                        <div id="fork-modes-container" style="display: flex; flex-direction: column; gap: 8px;">
                            {{-- Sẽ được nạp động hoặc fallback sẵn --}}
                            <label class="mayhen_fork_mode_card" style="display: flex; align-items: flex-start; gap: 12px; border: 1.5px solid #C5A880; border-radius: 10px; padding: 12px 14px; background: #FAF7F2; cursor: pointer;">
                                <input type="radio" name="fork_mode" value="bride_side" checked style="margin-top: 3px; accent-color: #9C7A4A; width: 17px; height: 17px;">
                                <div style="flex: 1;">
                                    <div style="display: flex; align-items: center; justify-content: space-between;">
                                        <strong style="font-size: 14px; color: #1F1D1A;">🌸 Nhà Gái — Lễ Vu Quy</strong>
                                        <span style="font-size: 11px; background: #FCE7F3; color: #9D174D; padding: 2px 8px; border-radius: 12px; font-weight: 600;">Khuyên Dùng</span>
                                    </div>
                                    <p style="font-size: 12px; color: #665E55; margin: 4px 0 0 0; line-height: 1.4;">
                                        Ưu tiên hiển thị nhà gái & cô dâu trước, đổi tiêu đề thành Lễ Vu Quy, cấu hình giờ tiệc và tài khoản mừng cưới bên nhà gái.
                                    </p>
                                </div>
                            </label>

                            <label class="mayhen_fork_mode_card" style="display: flex; align-items: flex-start; gap: 12px; border: 1px solid #EAE3D9; border-radius: 10px; padding: 12px 14px; background: #FFF; cursor: pointer;">
                                <input type="radio" name="fork_mode" value="groom_side" style="margin-top: 3px; accent-color: #9C7A4A; width: 17px; height: 17px;">
                                <div style="flex: 1;">
                                    <div style="display: flex; align-items: center; justify-content: space-between;">
                                        <strong style="font-size: 14px; color: #1F1D1A;">👑 Nhà Trai — Lễ Thành Hôn</strong>
                                        <span style="font-size: 11px; background: #FEF3C7; color: #92400E; padding: 2px 8px; border-radius: 12px; font-weight: 600;">Phổ Biến</span>
                                    </div>
                                    <p style="font-size: 12px; color: #665E55; margin: 4px 0 0 0; line-height: 1.4;">
                                        Ưu tiên hiển thị nhà trai & chú rể trước, đổi tiêu đề thành Lễ Thành Hôn, cấu hình giờ tiệc và tài khoản mừng cưới bên nhà trai.
                                    </p>
                                </div>
                            </label>

                            <label class="mayhen_fork_mode_card" style="display: flex; align-items: flex-start; gap: 12px; border: 1px solid #EAE3D9; border-radius: 10px; padding: 12px 14px; background: #FFF; cursor: pointer;">
                                <input type="radio" name="fork_mode" value="party_side" style="margin-top: 3px; accent-color: #9C7A4A; width: 17px; height: 17px;">
                                <div style="flex: 1;">
                                    <strong style="font-size: 14px; color: #1F1D1A;">🕊️ Tiệc Báo Hỷ — Bạn Hữu</strong>
                                    <p style="font-size: 12px; color: #665E55; margin: 4px 0 0 0; line-height: 1.4;">
                                        Dành cho tiệc thân mật cùng bạn bè, đồng nghiệp tại nơi làm việc/sinh sống xa quê hương.
                                    </p>
                                </div>
                            </label>

                            <label class="mayhen_fork_mode_card" style="display: flex; align-items: flex-start; gap: 12px; border: 1px solid #EAE3D9; border-radius: 10px; padding: 12px 14px; background: #FFF; cursor: pointer;">
                                <input type="radio" name="fork_mode" value="backup_copy" style="margin-top: 3px; accent-color: #9C7A4A; width: 17px; height: 17px;">
                                <div style="flex: 1;">
                                    <strong style="font-size: 14px; color: #1F1D1A;">📋 Bản Sao Lưu Dự Phòng</strong>
                                    <p style="font-size: 12px; color: #665E55; margin: 4px 0 0 0; line-height: 1.4;">
                                        Tạo bản sao lưu nguyên trạng toàn bộ thông tin để thử nghiệm giao diện hoặc chỉnh sửa an toàn.
                                    </p>
                                </div>
                            </label>
                        </div>
                    </div>

                    {{-- Tùy chọn nâng cao --}}
                    <div style="border-top: 1px dashed #EAE3D9; padding-top: 14px;">
                        <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; font-size: 13px; font-weight: 600; color: #1F1D1A;">
                            <input type="checkbox" id="fork-separate-project" name="separate_project" value="1" checked style="accent-color: #9C7A4A; width: 17px; height: 17px;">
                            <span>Tách thành dự án riêng để quản lý khách mời, RSVP & xếp bàn độc lập</span>
                        </label>
                        <p style="font-size: 11px; color: #8C827A; margin: 4px 0 0 27px; line-height: 1.4;">
                            Giúp gia đình hai bên quản lý danh sách khách và thống kê tiền mừng hoàn toàn riêng tư mà không bị lẫn lộn dữ liệu.
                        </p>
                    </div>

                    {{-- Form tùy biến địa chỉ & ngày giờ riêng --}}
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                        <div>
                            <label style="display: block; font-size: 12px; font-weight: 600; color: #4A433C; margin-bottom: 4px;">Địa điểm tiệc (Tùy chọn):</label>
                            <input type="text" id="fork-venue-name" name="venue_name" placeholder="VD: Trung tâm Tiệc Cưới White Palace" style="width: 100%; padding: 8px 12px; border: 1px solid #D9D2C7; border-radius: 8px; font-size: 12px; box-sizing: border-box;">
                        </div>
                        <div>
                            <label style="display: block; font-size: 12px; font-weight: 600; color: #4A433C; margin-bottom: 4px;">Ngày tổ chức (Tùy chọn):</label>
                            <input type="date" id="fork-wedding-date" name="wedding_date" style="width: 100%; padding: 8px 12px; border: 1px solid #D9D2C7; border-radius: 8px; font-size: 12px; box-sizing: border-box;">
                        </div>
                    </div>
                </div>

                <div style="padding: 16px 24px; background: #FAF8F5; border-top: 1px solid #EAE3D9; display: flex; align-items: center; justify-content: flex-end; gap: 10px;">
                    <button type="button" id="btn-cancel-fork" class="mayhen_account_btn mayhen_account_btn_outline mayhen_account_btn_sm">Hủy Bỏ</button>
                    <button type="submit" id="btn-submit-fork" class="mayhen_account_btn mayhen_account_btn_primary mayhen_account_btn_sm" style="background: linear-gradient(135deg, #C5A880 0%, #9C7A4A 100%); color: #FFF; border: none;">
                        Xác Nhận Nhân Bản
                    </button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const modal = document.getElementById('mayhen_renewal_modal');
                const btnClose = document.getElementById('btn-close-renewal-modal');
                const btnCancel = document.getElementById('btn-cancel-renewal');
                const btnProceed = document.getElementById('btn-proceed-renewal');
                const plansList = document.getElementById('renewal-plans-list');
                const invTitle = document.getElementById('renewal-inv-title');
                const invExpiry = document.getElementById('renewal-inv-expiry');
                const statusBadge = document.getElementById('renewal-status-badge');

                let currentInvitationId = null;
                let selectedPlanId = null;

                const closeModal = () => {
                    if (modal) modal.style.display = 'none';
                    selectedPlanId = null;
                    if (btnProceed) btnProceed.disabled = true;
                };

                if (btnClose) btnClose.addEventListener('click', closeModal);
                if (btnCancel) btnCancel.addEventListener('click', closeModal);
                if (modal) {
                    modal.addEventListener('click', (e) => {
                        if (e.target === modal) closeModal();
                    });
                }

                // Popup Công cụ & Quản lý thiệp (thay thế dropdown xổ xuống)
                const toolsModal = document.getElementById('mayhen_inv_tools_modal');
                const toolsModalTitle = document.getElementById('mayhen_inv_tools_modal_title');
                const toolsModalTemplate = document.getElementById('mayhen_inv_tools_modal_template');
                const toolsModalStatus = document.getElementById('mayhen_inv_tools_modal_status');
                const toolsModalBody = document.getElementById('mayhen_inv_tools_modal_body');
                const toolsModalSearch = document.getElementById('mayhen_inv_tools_modal_search');
                const toolsModalEmpty = document.getElementById('mayhen_inv_tools_modal_empty');
                const toolsModalClose = document.getElementById('mayhen_inv_tools_modal_close');

                const normalizeSearchText = (str) => (str || '')
                    .toLowerCase()
                    .normalize('NFD')
                    .replace(/[\u0300-\u036f]/g, '')
                    .replace(/đ/g, 'd')
                    .trim();

                const closeToolsModal = () => {
                    if (!toolsModal) return;
                    toolsModal.classList.remove('is-open');
                    toolsModal.setAttribute('aria-hidden', 'true');
                    document.body.style.overflow = '';
                };

                const openToolsModal = (triggerBtn) => {
                    const invId = triggerBtn.getAttribute('data-open-inv-tools');
                    const tpl = invId ? document.getElementById(`mayhen_inv_tools_tpl_${invId}`) : null;
                    if (!toolsModal || !toolsModalBody || !tpl) return;

                    if (toolsModalTitle) toolsModalTitle.textContent = triggerBtn.getAttribute('data-couple-name') || 'Công cụ & Quản lý thiệp';
                    if (toolsModalTemplate) toolsModalTemplate.textContent = triggerBtn.getAttribute('data-template-name') || '';
                    if (toolsModalStatus) toolsModalStatus.textContent = triggerBtn.getAttribute('data-status-label') || '';

                    toolsModalBody.innerHTML = '';
                    toolsModalBody.appendChild(tpl.content.cloneNode(true));
                    if (toolsModalSearch) toolsModalSearch.value = '';
                    if (toolsModalEmpty) toolsModalEmpty.style.display = 'none';

                    toolsModal.classList.add('is-open');
                    toolsModal.setAttribute('aria-hidden', 'false');
                    document.body.style.overflow = 'hidden';
                    toolsModalBody.scrollTop = 0;
                };

                document.addEventListener('click', (e) => {
                    const openBtn = e.target.closest('[data-open-inv-tools]');
                    if (openBtn) {
                        e.preventDefault();
                        openToolsModal(openBtn);
                        return;
                    }

                    // Nếu bấm mở Modal con (QR / Gia hạn / Nhân bản) từ bên trong popup thì đóng popup công cụ trước
                    if (toolsModal && toolsModal.contains(e.target) && e.target.closest('.mayhen_account_qr_trigger, .btn-open-renewal-modal, .btn-open-ceremony-fork-modal')) {
                        closeToolsModal();
                    }
                });

                if (toolsModalClose) toolsModalClose.addEventListener('click', closeToolsModal);
                if (toolsModal) {
                    toolsModal.addEventListener('click', (e) => {
                        if (e.target === toolsModal) closeToolsModal();
                    });
                }
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape' && toolsModal && toolsModal.classList.contains('is-open')) {
                        closeToolsModal();
                    }
                });

                if (toolsModalSearch && toolsModalBody) {
                    toolsModalSearch.addEventListener('input', () => {
                        const q = normalizeSearchText(toolsModalSearch.value);
                        const quickbar = toolsModalBody.querySelector('[data-tools-quickbar]');
                        const groups = toolsModalBody.querySelectorAll('[data-tools-group]');
                        let visibleTotal = 0;

                        if (quickbar) {
                            quickbar.style.display = q ? 'none' : '';
                        }

                        groups.forEach((group) => {
                            let groupVisible = 0;
                            group.querySelectorAll('[data-tool-item]').forEach((item) => {
                                const hay = normalizeSearchText(`${item.textContent} ${item.getAttribute('title') || ''}`);
                                const matched = !q || hay.includes(q);
                                item.style.display = matched ? '' : 'none';
                                if (matched) {
                                    groupVisible++;
                                    visibleTotal++;
                                }
                            });
                            group.style.display = groupVisible > 0 ? '' : 'none';
                        });

                        if (toolsModalEmpty) {
                            toolsModalEmpty.style.display = (q && visibleTotal === 0) ? 'block' : 'none';
                        }
                    });
                }

                document.addEventListener('click', async (e) => {
                    const btn = e.target.closest('.btn-open-renewal-modal');
                    if (!btn) return;
                    currentInvitationId = btn.getAttribute('data-invitation-id');
                    if (!currentInvitationId || !modal) return;

                    modal.style.display = 'flex';
                        plansList.innerHTML = '<div style="text-align: center; padding: 20px; color: #7A726A; font-style: italic;">Đang tải thông tin...</div>';

                        try {
                            const res = await fetch(`/tai-khoan/thiep/${currentInvitationId}/vong-doi`, {
                                headers: { 'Accept': 'application/json' }
                            });
                            const data = await res.json();

                            if (data && data.success && data.lifecycle) {
                                const lc = data.lifecycle;
                                if (invTitle) invTitle.innerText = data.title;
                                if (invExpiry) invExpiry.innerText = `Hạn dùng hiện tại: ${lc.expires_at_formatted}`;
                                if (statusBadge) {
                                    statusBadge.innerText = lc.status_label;
                                    statusBadge.className = `mayhen_badge ${lc.badge_class}`;
                                }

                                plansList.innerHTML = '';
                                if (lc.renewal_options && lc.renewal_options.length > 0) {
                                    lc.renewal_options.forEach((opt, idx) => {
                                        const card = document.createElement('label');
                                        card.style.cssText = 'display: flex; align-items: center; justify-content: space-between; border: 1px solid #EAE3D9; border-radius: 10px; padding: 12px 16px; background: #FFF; cursor: pointer; transition: all 0.2s ease;';
                                        card.innerHTML = `
                                            <div style="display: flex; align-items: center; gap: 12px;">
                                                <input type="radio" name="renewal_plan" value="${opt.plan_id}" ${idx === 0 ? 'checked' : ''} style="accent-color: #C5A880; width: 18px; height: 18px; cursor: pointer;">
                                                <div>
                                                    <div style="display: flex; align-items: center; gap: 8px;">
                                                        <strong style="font-size: 14px; color: #1F1D1A;">${opt.name}</strong>
                                                        <span style="font-size: 11px; font-weight: 600; padding: 2px 6px; border-radius: 4px; background: ${opt.is_upgrade ? '#FEF3C7' : '#EFE8DD'}; color: ${opt.is_upgrade ? '#B45309' : '#6B5E4B'};">${opt.type_label}</span>
                                                    </div>
                                                    <span style="font-size: 12px; color: #7A726A;">Thời lượng: +${opt.duration_label}</span>
                                                </div>
                                            </div>
                                            <strong style="font-size: 15px; color: #9C7A4A;">${opt.formatted_price}</strong>
                                        `;

                                        const radio = card.querySelector('input[type="radio"]');
                                        radio.addEventListener('change', () => {
                                            selectedPlanId = opt.plan_id;
                                            if (btnProceed) btnProceed.disabled = false;
                                        });

                                        if (idx === 0) {
                                            selectedPlanId = opt.plan_id;
                                            if (btnProceed) btnProceed.disabled = false;
                                        }

                                        plansList.appendChild(card);
                                    });
                                }
                            }
                        } catch (err) {
                            plansList.innerHTML = '<div style="color: #C62828; padding: 12px; text-align: center;">Không thể nạp thông tin. Vui lòng thử lại.</div>';
                        }
                });

                if (btnProceed) {
                    btnProceed.addEventListener('click', async () => {
                        if (!currentInvitationId || !selectedPlanId) return;

                        btnProceed.disabled = true;
                        btnProceed.innerText = 'Đang chuyển hướng...';

                        try {
                            const res = await fetch(`/tai-khoan/thiep/${currentInvitationId}/gia-han`, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                    'Accept': 'application/json'
                                },
                                body: JSON.stringify({ plan_id: selectedPlanId })
                            });
                            const data = await res.json();

                            if (data && data.success && data.checkout_url) {
                                window.location.href = data.checkout_url;
                            } else {
                                alert(data?.message || 'Có lỗi xảy ra khi tạo yêu cầu.');
                                btnProceed.disabled = false;
                                btnProceed.innerText = 'Tiến Hành Gia Hạn';
                            }
                        } catch (err) {
                            alert('Có lỗi xảy ra. Vui lòng thử lại.');
                            btnProceed.disabled = false;
                            btnProceed.innerText = 'Tiến Hành Gia Hạn';
                        }
                    });
                }

                // Xử lý Modal Nhân Bản Lễ Cưới & Phân Nhánh (Đề Án 125)
                const forkModal = document.getElementById('mayhen_ceremony_fork_modal');
                const btnCloseFork = document.getElementById('btn-close-fork-modal');
                const btnCancelFork = document.getElementById('btn-cancel-fork');
                const forkForm = document.getElementById('mayhen_fork_form');
                const btnSubmitFork = document.getElementById('btn-submit-fork');
                const forkSourceTitle = document.getElementById('fork-modal-source-title');
                const forkSourceMeta = document.getElementById('fork-modal-source-meta');
                const forkVenueName = document.getElementById('fork-venue-name');
                const forkWeddingDate = document.getElementById('fork-wedding-date');

                let currentForkUrl = null;

                const closeForkModal = () => {
                    if (forkModal) forkModal.style.display = 'none';
                    if (btnSubmitFork) {
                        btnSubmitFork.disabled = false;
                        btnSubmitFork.innerText = 'Xác Nhận Nhân Bản';
                    }
                };

                if (btnCloseFork) btnCloseFork.addEventListener('click', closeForkModal);
                if (btnCancelFork) btnCancelFork.addEventListener('click', closeForkModal);
                if (forkModal) {
                    forkModal.addEventListener('click', (e) => {
                        if (e.target === forkModal) closeForkModal();
                    });
                }

                document.addEventListener('click', async (e) => {
                    const btn = e.target.closest('.btn-open-ceremony-fork-modal');
                    if (!btn) return;
                    const invId = btn.getAttribute('data-invitation-id');
                    const title = btn.getAttribute('data-title');
                    const groom = btn.getAttribute('data-groom');
                    const bride = btn.getAttribute('data-bride');
                    const optionsUrl = btn.getAttribute('data-options-url');
                    currentForkUrl = btn.getAttribute('data-fork-url');

                    if (!invId || !forkModal) return;

                    if (forkSourceTitle) forkSourceTitle.innerText = title;
                    if (forkSourceMeta) forkSourceMeta.innerText = `Cặp đôi: ${groom} & ${bride}`;

                    forkModal.style.display = 'flex';

                    // Highlight radio cards khi click
                    const modeCards = forkModal.querySelectorAll('.mayhen_fork_mode_card');
                    modeCards.forEach(card => {
                        card.onclick = () => {
                            modeCards.forEach(c => {
                                c.style.borderColor = '#EAE3D9';
                                c.style.background = '#FFF';
                            });
                            card.style.borderColor = '#C5A880';
                            card.style.background = '#FAF7F2';
                        };
                    });

                    // Nạp options từ backend nếu cần
                    try {
                        const res = await fetch(optionsUrl, {
                            headers: { 'Accept': 'application/json' }
                        });
                        const data = await res.json();
                        if (data && data.success && data.wedding) {
                            if (forkWeddingDate && data.wedding.wedding_date) {
                                forkWeddingDate.value = data.wedding.wedding_date;
                            }
                            if (forkVenueName && data.wedding.venue_name) {
                                forkVenueName.placeholder = `Gốc: ${data.wedding.venue_name}`;
                            }
                        }
                    } catch (err) {
                        // Im lặng dùng fallback
                    }
                });

                if (forkForm) {
                    forkForm.addEventListener('submit', async (e) => {
                        e.preventDefault();
                        if (!currentForkUrl || !btnSubmitFork) return;

                        btnSubmitFork.disabled = true;
                        btnSubmitFork.innerText = 'Đang nhân bản...';

                        const formData = new FormData(forkForm);
                        const selectedMode = formData.get('fork_mode') || 'bride_side';
                        const separateProject = formData.get('separate_project') ? 1 : 0;
                        const venueName = formData.get('venue_name') || '';
                        const weddingDate = formData.get('wedding_date') || '';

                        try {
                            const res = await fetch(currentForkUrl, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                    'Accept': 'application/json'
                                },
                                body: JSON.stringify({
                                    mode: selectedMode,
                                    separate_project: separateProject,
                                    venue_name: venueName,
                                    wedding_date: weddingDate
                                })
                            });

                            const data = await res.json();
                            if (data && data.success) {
                                alert(data.message || 'Đã nhân bản thiệp cưới thành công!');
                                window.location.href = data.redirect_url || window.location.href;
                            } else {
                                alert(data?.message || 'Có lỗi xảy ra trong quá trình nhân bản.');
                                btnSubmitFork.disabled = false;
                                btnSubmitFork.innerText = 'Xác Nhận Nhân Bản';
                            }
                        } catch (err) {
                            alert('Không thể kết nối đến máy chủ. Vui lòng thử lại.');
                            btnSubmitFork.disabled = false;
                            btnSubmitFork.innerText = 'Xác Nhận Nhân Bản';
                        }
                    });
                }
            });
        </script>
    @endpush
@endsection

