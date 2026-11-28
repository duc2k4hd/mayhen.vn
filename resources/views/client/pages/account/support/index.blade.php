@extends('client.pages.account.layout')

@php
    $supportBrandName = \App\Models\PlatformSetting::getBrandName();
@endphp

@section('page_title', 'Trung Tâm Hỗ Trợ & Yêu Cầu')
@section('account_breadcrumb', 'Hỗ Trợ & Yêu Cầu')

@section('account_content')
<div class="mayhen_support_wrap">
    {{-- Banner VIP Concierge 48h --}}
    @if($isVip48h)
        <div class="mayhen_support_vip_banner">
            <div class="mayhen_support_vip_icon" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                </svg>
            </div>
            <div class="mayhen_support_vip_content">
                <h4 class="mayhen_support_vip_title">Ưu Tiên VIP Concierge — Tiệc Cưới Trong 48 Giờ</h4>
                <p class="mayhen_support_vip_desc">
                    Mọi yêu cầu của bạn được tự động kích hoạt chế độ <strong>Khẩn cấp (phản hồi dưới 60 phút)</strong> từ nhóm kỹ thuật trực ngày cưới.
                </p>
            </div>
        </div>
    @endif

    {{-- Header Gọn --}}
    <div class="mayhen_support_head">
        <div>
            <h2 class="mayhen_support_title">Trung Tâm Hỗ Trợ &amp; Yêu Cầu</h2>
            <p class="mayhen_support_sub">Đội ngũ {{ $supportBrandName }} luôn sẵn sàng đồng hành cùng ngày vui của hai bạn.</p>
        </div>
        <a href="#form_gui_ticket" class="mayhen_account_btn mayhen_account_btn_gold mayhen_account_btn_sm mayhen_support_head_btn">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="12" y1="5" x2="12" y2="19"></line>
                <line x1="5" y1="12" x2="19" y2="12"></line>
            </svg>
            <span>Tạo Yêu Cầu Mới</span>
        </a>
    </div>

    {{-- 3 Chỉ Số Gọn 1 Hàng Trên Cả Desktop & Mobile --}}
    <div class="mayhen_support_kpi_row">
        <div class="mayhen_support_kpi_box">
            <span class="mayhen_support_kpi_label">Tổng yêu cầu</span>
            <strong class="mayhen_support_kpi_num">{{ $tickets->total() }}</strong>
        </div>
        <div class="mayhen_support_kpi_box">
            <span class="mayhen_support_kpi_label">Đang xử lý</span>
            <strong class="mayhen_support_kpi_num mayhen_support_kpi_num--gold">{{ $openTicketsCount }}</strong>
        </div>
        <div class="mayhen_support_kpi_box">
            <span class="mayhen_support_kpi_label">Đã hoàn tất</span>
            <strong class="mayhen_support_kpi_num mayhen_support_kpi_num--green">{{ $resolvedTicketsCount }}</strong>
        </div>
    </div>

    {{-- Bố Cục 2 Cột Sạch Sẽ (Desktop: Trái Lịch Sử / Phải Gửi Mới • Mobile: Gọn 1 Cột) --}}
    <div class="mayhen_support_grid">
        {{-- Cột 1: Lịch Sử Yêu Cầu --}}
        <section class="mayhen_support_card">
            <div class="mayhen_support_card_head">
                <h3 class="mayhen_support_card_title">Lịch Sử Yêu Cầu ({{ $tickets->total() }})</h3>
            </div>

            @if($tickets->isEmpty())
                <div class="mayhen_support_empty">
                    <div class="mayhen_support_empty_icon" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <circle cx="12" cy="12" r="10"></circle>
                            <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path>
                            <line x1="12" y1="17" x2="12.01" y2="17"></line>
                        </svg>
                    </div>
                    <h4>Chưa có yêu cầu hỗ trợ nào</h4>
                    <p>Gặp trở ngại khi chỉnh sửa thiệp, tải ảnh hay xếp bàn tiệc? Gửi yêu cầu ngay để được chuyên viên hỗ trợ.</p>
                </div>
            @else
                <div class="mayhen_support_ticket_list">
                    @foreach($tickets as $t)
                        <a href="{{ route('account.support.show', $t->ticket_code) }}" class="mayhen_support_ticket_item">
                            <div class="mayhen_support_ticket_top">
                                <span class="mayhen_support_ticket_code">{{ $t->ticket_code }}</span>
                                <div class="mayhen_support_ticket_badges">
                                    @if($t->priority === 'urgent')
                                        <span class="mayhen_support_badge mayhen_support_badge--urgent">Khẩn cấp</span>
                                    @elseif($t->priority === 'high')
                                        <span class="mayhen_support_badge mayhen_support_badge--high">Cao</span>
                                    @elseif($t->priority === 'medium')
                                        <span class="mayhen_support_badge mayhen_support_badge--medium">Trung bình</span>
                                    @else
                                        <span class="mayhen_support_badge mayhen_support_badge--low">Thường</span>
                                    @endif

                                    @if($t->status === 'open')
                                        <span class="mayhen_support_badge mayhen_support_badge--open">Mới</span>
                                    @elseif($t->status === 'in_progress')
                                        <span class="mayhen_support_badge mayhen_support_badge--progress">Đang xử lý</span>
                                    @elseif($t->status === 'resolved')
                                        <span class="mayhen_support_badge mayhen_support_badge--resolved">Đã giải quyết</span>
                                    @else
                                        <span class="mayhen_support_badge mayhen_support_badge--low">Đã đóng</span>
                                    @endif
                                </div>
                            </div>
                            <div class="mayhen_support_ticket_subject">{{ Str::limit($t->subject, 72) }}</div>
                            <div class="mayhen_support_ticket_meta">
                                <span>
                                    @switch($t->category)
                                        @case('technical') Kỹ thuật thiệp @break
                                        @case('billing') Gói cước &amp; Đơn hàng @break
                                        @case('invitation') Nội dung thiệp @break
                                        @default Hỗ trợ chung
                                    @endswitch
                                </span>
                                <span>&bull;</span>
                                <span>{{ $t->created_at->format('d/m/Y H:i') }}</span>
                                <span class="mayhen_support_ticket_more">Chi tiết ›</span>
                            </div>
                        </a>
                    @endforeach
                </div>

                @if($tickets->hasPages())
                    <div class="mayhen_support_pagination">
                        {{ $tickets->links() }}
                    </div>
                @endif
            @endif
        </section>

        {{-- Cột 2: Biểu Mẫu Gửi Yêu Cầu Mới --}}
        <section id="form_gui_ticket" class="mayhen_support_card">
            <div class="mayhen_support_card_head">
                <span class="mayhen_support_eyebrow">Gửi Yêu Cầu Hỗ Trợ Mới</span>
                <h3 class="mayhen_support_card_title">Bạn cần {{ $supportBrandName }} trợ giúp vấn đề gì?</h3>
            </div>

            @if($errors->any())
                <div class="mayhen_account_alert mayhen_account_alert_danger" style="margin-bottom: 14px;">
                    <ul style="margin: 0; padding-left: 18px;">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('account.support.store') }}" method="POST" class="mayhen_support_form">
                @csrf

                <div class="mayhen_support_form_row">
                    <div class="mayhen_support_field">
                        <label class="mayhen_support_label">Phân loại <span class="mayhen_support_req">*</span></label>
                        <select name="category" required class="mayhen_support_control">
                            <option value="technical" {{ old('category') === 'technical' ? 'selected' : '' }}>Sự cố kỹ thuật / Lỗi hiển thị thiệp</option>
                            <option value="billing" {{ old('category') === 'billing' ? 'selected' : '' }}>Thanh toán, Gói cước &amp; Hoàn tiền</option>
                            <option value="invitation" {{ old('category') === 'invitation' ? 'selected' : '' }}>Chỉnh sửa nội dung, ảnh &amp; bố cục</option>
                            <option value="general" {{ old('category', 'general') === 'general' ? 'selected' : '' }}>Thắc mắc chung &amp; Tư vấn</option>
                        </select>
                    </div>

                    <div class="mayhen_support_field">
                        <label class="mayhen_support_label">Mức độ <span class="mayhen_support_req">*</span></label>
                        <select name="priority" required class="mayhen_support_control">
                            <option value="low" {{ old('priority') === 'low' ? 'selected' : '' }}>Bình thường (24h)</option>
                            <option value="medium" {{ old('priority', 'medium') === 'medium' ? 'selected' : '' }}>Cần sớm (12h)</option>
                            <option value="high" {{ old('priority') === 'high' ? 'selected' : '' }}>Ưu tiên cao (4h)</option>
                            <option value="urgent" {{ old('priority') === 'urgent' || $isVip48h ? 'selected' : '' }}>Khẩn cấp — Cưới trong 48h (&lt;60p)</option>
                        </select>
                    </div>
                </div>

                <div class="mayhen_support_field">
                    <label class="mayhen_support_label">Tiêu đề yêu cầu <span class="mayhen_support_req">*</span></label>
                    <input type="text" name="subject" value="{{ old('subject') }}" required placeholder="Ví dụ: Ảnh bìa thiệp cưới chưa hiển thị trên Safari..." class="mayhen_support_control">
                </div>

                <div class="mayhen_support_field">
                    <label class="mayhen_support_label">Nội dung chi tiết <span class="mayhen_support_req">*</span></label>
                    <textarea name="body" rows="4" required placeholder="Mô tả cụ thể sự cố, link thiệp hoặc thiết bị gặp lỗi để chuyên viên xử lý nhanh nhất..." class="mayhen_support_control mayhen_support_textarea">{{ old('body') }}</textarea>
                </div>

                <div class="mayhen_support_form_footer">
                    <span class="mayhen_support_sla_note">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                        </svg>
                        <span>Tiếp nhận &amp; phản hồi trực tiếp trong tài khoản</span>
                    </span>
                    <button type="submit" class="mayhen_account_btn mayhen_account_btn_gold mayhen_support_submit_btn">
                        Gửi Yêu Cầu Trợ Giúp
                    </button>
                </div>
            </form>
        </section>
    </div>
</div>
@endsection

