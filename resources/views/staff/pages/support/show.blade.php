@extends('staff.layouts.master')

@section('title', 'Chi Tiết Ticket '.$ticket->ticket_code)
@section('page_title', 'Ticket '.$ticket->ticket_code)

@section('content')
    <div class="mayhen_staff_page_head">
        <div>
            <h1 class="mayhen_staff_page_title">{{ $ticket->subject }}</h1>
            <p class="mayhen_staff_page_sub">
                Mã: <strong>{{ $ticket->ticket_code }}</strong>
                &middot; Khách hàng: <strong>{{ $ticket->user?->name ?? 'Khách' }}</strong>
                ({{ $ticket->user?->email ?? '—' }})
            </p>
        </div>
        <div class="mayhen_staff_page_actions">
            <a href="{{ route('staff.lookup.index', ['q' => $ticket->user?->email ?? '']) }}" class="mayhen_staff_btn">Tra Cứu Khách</a>
            <a href="{{ route('staff.support.index') }}" class="mayhen_staff_btn">Danh Sách Ticket</a>
        </div>
    </div>

    <div class="mayhen_staff_grid_split">
        <!-- Luồng hội thoại + Form phản hồi -->
        <section class="mayhen_staff_card">
            <div class="mayhen_staff_card_head">
                <h2 class="mayhen_staff_card_title">Nội Dung &amp; Hội Thoại</h2>
                <span class="mayhen_staff_badge mayhen_staff_badge--primary">{{ $ticket->status }}</span>
            </div>
            <div class="mayhen_staff_card_body">
                <div class="mayhen_staff_item_list">
                    <div class="mayhen_staff_chat_bubble">
                        <div class="mayhen_staff_action_row_title">
                            <span>{{ $ticket->user?->name ?? 'Khách hàng' }}</span>
                            <span class="mayhen_staff_badge mayhen_staff_badge--muted">Yêu cầu ban đầu</span>
                        </div>
                        <p class="mayhen_staff_chat_text">{{ $ticket->body }}</p>
                        <div class="mayhen_staff_action_row_sub">{{ $ticket->created_at?->format('d/m/Y H:i') }}</div>
                    </div>

                    @foreach ($ticket->replies as $reply)
                        @php
                            $bubbleClass = $reply->is_internal_note
                                ? 'mayhen_staff_chat_bubble mayhen_staff_chat_bubble--note'
                                : ($reply->is_staff_reply ? 'mayhen_staff_chat_bubble mayhen_staff_chat_bubble--staff' : 'mayhen_staff_chat_bubble');
                        @endphp
                        <div class="{{ $bubbleClass }}">
                            <div class="mayhen_staff_action_row_title">
                                <span>{{ $reply->user?->name ?? 'Hệ thống' }}</span>
                                @if ($reply->is_internal_note)
                                    <span class="mayhen_staff_badge mayhen_staff_badge--warning">Ghi chú nội bộ (Khách không thấy)</span>
                                @elseif ($reply->is_staff_reply)
                                    <span class="mayhen_staff_badge mayhen_staff_badge--primary">Nhân viên CSKH</span>
                                @endif
                            </div>
                            <p class="mayhen_staff_chat_text">{{ $reply->body }}</p>
                            <div class="mayhen_staff_action_row_sub">{{ $reply->created_at?->format('d/m/Y H:i') }}</div>
                        </div>
                    @endforeach
                </div>

                <hr class="mayhen_staff_divider">

                <!-- Mẫu Macro phản hồi nhanh -->
                <div class="mayhen_staff_field">
                    <label>Chèn nhanh mẫu câu CSKH (Macro)</label>
                    <div class="mayhen_staff_macro_chips">
                        @foreach ($macros as $macro)
                            <button type="button"
                                    class="mayhen_staff_macro_chip"
                                    data-staff-macro-target="staff_reply_body"
                                    data-staff-macro-text="{{ $macro['body'] }}">
                                + {{ $macro['title'] }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <form action="{{ route('staff.support.reply', $ticket) }}" method="POST" class="mayhen_staff_form_stack">
                    @csrf
                    <div class="mayhen_staff_field">
                        <label for="staff_reply_body">Nội dung phản hồi *</label>
                        <textarea id="staff_reply_body" name="body" rows="4" required placeholder="Nhập câu trả lời tới khách hàng hoặc ghi chú bàn giao ca..."></textarea>
                    </div>
                    <label class="mayhen_staff_login_remember">
                        <input type="checkbox" name="is_internal_note" value="1">
                        <span>Đánh dấu là Ghi chú nội bộ (chỉ nhân viên xem, không gửi cho khách)</span>
                    </label>
                    <div>
                        <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--primary">Gửi Phản Hồi</button>
                    </div>
                </form>
            </div>
        </section>

        <!-- Cột điều khiển trạng thái & Leo thang -->
        <aside class="mayhen_staff_form_stack">
            <section class="mayhen_staff_card">
                <div class="mayhen_staff_card_head">
                    <h2 class="mayhen_staff_card_title">Trạng Thái Xử Lý</h2>
                </div>
                <div class="mayhen_staff_card_body">
                    <form action="{{ route('staff.support.status', $ticket) }}" method="POST" class="mayhen_staff_form_stack">
                        @csrf
                        <div class="mayhen_staff_field">
                            <label for="ticket_status_select">Cập nhật trạng thái</label>
                            <select id="ticket_status_select" name="status">
                                <option value="open" @selected($ticket->status === 'open')>Mới mở (Open)</option>
                                <option value="in_progress" @selected($ticket->status === 'in_progress')>Đang xử lý</option>
                                <option value="waiting_customer" @selected($ticket->status === 'waiting_customer')>Chờ khách phản hồi</option>
                                <option value="resolved" @selected($ticket->status === 'resolved')>Đã giải quyết</option>
                            </select>
                        </div>
                        <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--primary">Lưu Trạng Thái</button>
                    </form>
                </div>
            </section>

            @if ($canAssign)
                <section class="mayhen_staff_card">
                    <div class="mayhen_staff_card_head">
                        <h2 class="mayhen_staff_card_title">Phân Công Nhân Sự</h2>
                    </div>
                    <div class="mayhen_staff_card_body">
                        <form action="{{ route('staff.support.assign', $ticket) }}" method="POST" class="mayhen_staff_form_stack">
                            @csrf
                            <div class="mayhen_staff_field">
                                <label for="ticket_assign_select">Người phụ trách</label>
                                <select id="ticket_assign_select" name="assigned_to">
                                    <option value="">-- Chưa phân công --</option>
                                    @foreach ($assignableStaff as $member)
                                        <option value="{{ $member->id }}" @selected((int) $ticket->assigned_to === (int) $member->id)>
                                            {{ $member->name }} ({{ $member->role }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="mayhen_staff_btn">Cập Nhật Phụ Trách</button>
                        </form>
                    </div>
                </section>
            @endif

            <section class="mayhen_staff_card">
                <div class="mayhen_staff_card_head">
                    <h2 class="mayhen_staff_card_title">Chuyển Cấp Quản Lý (Escalate)</h2>
                    @if ($ticket->isEscalated())
                        <span class="mayhen_staff_badge mayhen_staff_badge--danger">Đã chuyển L2</span>
                    @endif
                </div>
                <div class="mayhen_staff_card_body">
                    @if ($ticket->escalation_reason)
                        <div class="mayhen_staff_alert mayhen_staff_alert--info">
                            Lý do đã ghi nhận: {{ $ticket->escalation_reason }}
                        </div>
                    @endif
                    <form action="{{ route('staff.support.escalate', $ticket) }}" method="POST" class="mayhen_staff_form_stack">
                        @csrf
                        <div class="mayhen_staff_field">
                            <label for="escalate_reason">Lý do cần Quản lý / Kỹ thuật can thiệp *</label>
                            <textarea id="escalate_reason" name="reason" rows="3" required placeholder="VD: Khách yêu cầu hoàn tiền / lỗi kỹ thuật sâu cần Admin hỗ trợ..."></textarea>
                        </div>
                        <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--danger-soft">Gửi Chuyển Cấp (Escalate)</button>
                    </form>
                </div>
            </section>
        </aside>
    </div>
@endsection
