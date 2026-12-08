@extends('staff.layouts.master')

@section('title', 'Đối Soát 4-Eyes')
@section('page_title', 'Đối Soát 4-Eyes')

@section('content')
    <div class="mayhen_staff_page_head">
        <div>
            <h1 class="mayhen_staff_page_title">Đề Xuất Đối Soát &amp; Hoàn Tiền (Chuẩn 4-Eyes)</h1>
            <p class="mayhen_staff_page_sub">Mọi đề xuất duyệt khớp lệnh thủ công hoặc hoàn tiền từ đây đều ở trạng thái Chờ Super Admin phê duyệt cuối.</p>
        </div>
        <div class="mayhen_staff_page_actions">
            <a href="{{ route('staff.orders.index') }}" class="mayhen_staff_btn">Danh Sách Đơn Hàng</a>
        </div>
    </div>

    @if ($canReconcile || $canRefund)
        <details class="mayhen_staff_card" @if($prefillOrderCode !== '') open @endif>
            <summary class="mayhen_staff_card_head mayhen_staff_summary_toggle">
                <span class="mayhen_staff_card_title">+ Lập Phiếu Đề Xuất Đối Soát Mới</span>
                <span class="mayhen_staff_badge mayhen_staff_badge--primary">Kiểm duyệt 2 lớp</span>
            </summary>
            <div class="mayhen_staff_card_body">
                <form action="{{ route('staff.reconciliations.store') }}" method="POST" class="mayhen_staff_form_stack">
                    @csrf
                    <div class="mayhen_staff_grid_2">
                        <div class="mayhen_staff_field">
                            <label for="rec_order_code">Mã đơn hàng (MH...) *</label>
                            <input type="text" id="rec_order_code" name="order_code" value="{{ old('order_code', $prefillOrderCode) }}" required placeholder="VD: MH20260401ABC">
                        </div>
                        <div class="mayhen_staff_field">
                            <label for="rec_action_type">Loại đề xuất *</label>
                            <select id="rec_action_type" name="action_type" required>
                                @if ($canReconcile)
                                    <option value="manual_approval">Duyệt khớp lệnh thủ công (Khách ghi sai nội dung CK)</option>
                                    <option value="amount_mismatch_resolution">Xử lý lệch số tiền chuyển khoản</option>
                                @endif
                                @if ($canRefund)
                                    <option value="refund_request">Yêu cầu hoàn tiền đơn hàng</option>
                                @endif
                            </select>
                        </div>
                        <div class="mayhen_staff_field">
                            <label for="rec_reference_code">Mã giao dịch / FT ngân hàng *</label>
                            <input type="text" id="rec_reference_code" name="reference_code" value="{{ old('reference_code') }}" required placeholder="VD: FT26098123456">
                        </div>
                        <div class="mayhen_staff_field">
                            <label for="rec_bank_name">Ngân hàng đối chiếu</label>
                            <input type="text" id="rec_bank_name" name="bank_name" value="{{ old('bank_name') }}" placeholder="VD: MBBank, Vietcombank...">
                        </div>
                    </div>
                    <div class="mayhen_staff_field">
                        <label for="rec_note">Bằng chứng &amp; lý do chi tiết *</label>
                        <textarea id="rec_note" name="reconciliation_note" rows="3" required placeholder="Ghi rõ thời gian nhận tiền, số tiền thực nhận trên sao kê và lý do đề xuất...">{{ old('reconciliation_note') }}</textarea>
                    </div>
                    <div>
                        <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--primary">Gửi Đề Xuất Chờ Admin Duyệt</button>
                    </div>
                </form>
            </div>
        </details>
    @endif

    <div class="mayhen_staff_tabs">
        <a href="{{ route('staff.reconciliations.index', ['status' => 'all']) }}" class="mayhen_staff_tab {{ $status === 'all' ? 'is-active' : '' }}">Tất cả ({{ $counts['all'] }})</a>
        <a href="{{ route('staff.reconciliations.index', ['status' => 'pending']) }}" class="mayhen_staff_tab {{ $status === 'pending' ? 'is-active' : '' }}">Chờ duyệt ({{ $counts['pending'] }})</a>
        <a href="{{ route('staff.reconciliations.index', ['status' => 'approved']) }}" class="mayhen_staff_tab {{ $status === 'approved' ? 'is-active' : '' }}">Đã duyệt ({{ $counts['approved'] }})</a>
        <a href="{{ route('staff.reconciliations.index', ['status' => 'rejected']) }}" class="mayhen_staff_tab {{ $status === 'rejected' ? 'is-active' : '' }}">Từ chối ({{ $counts['rejected'] }})</a>
    </div>

    <section class="mayhen_staff_card">
        <div class="mayhen_staff_card_body">
            @if ($reconciliations->isEmpty())
                <div class="mayhen_staff_empty">Chưa có phiếu đề xuất đối soát nào.</div>
            @else
                <div class="mayhen_staff_item_list">
                    @foreach ($reconciliations as $rec)
                        <div class="mayhen_staff_action_row">
                            <div class="mayhen_staff_action_row_main">
                                <div class="mayhen_staff_action_row_title">
                                    <span>Đơn {{ $rec->order?->order_code ?? ('#'.$rec->order_id) }}</span>
                                    <span class="mayhen_staff_badge mayhen_staff_badge--primary">{{ $rec->action_label }}</span>
                                    <span class="mayhen_staff_badge {{ $rec->isApproved() ? 'mayhen_staff_badge--success' : ($rec->isPending() ? 'mayhen_staff_badge--warning' : 'mayhen_staff_badge--danger') }}">
                                        {{ $rec->status_label }}
                                    </span>
                                </div>
                                <div class="mayhen_staff_action_row_sub">
                                    Số tiền: <strong>{{ $rec->formatted_amount }}</strong>
                                    &middot; Mã GD: <strong>{{ $rec->reference_code ?: '—' }}</strong>
                                    &middot; Người lập: {{ $rec->creator?->name ?? '—' }}
                                    @if ($rec->approver)
                                        &middot; Người duyệt: {{ $rec->approver->name }}
                                    @endif
                                </div>
                                <p class="mayhen_staff_action_row_sub">{{ $rec->reconciliation_note }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
        @if ($reconciliations->hasPages())
            <div class="mayhen_staff_pagination">
                {{ $reconciliations->links() }}
            </div>
        @endif
    </section>
@endsection
