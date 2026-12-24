@extends('admin.layouts.master')

@section('title', 'Chi Tiết Đơn Hàng #' . $order->order_code . '')
@section('page_title', 'Chi Tiết Đơn Hàng: #' . $order->order_code)

@section('breadcrumb_parent')
    <a href="{{ route('admin.orders.index') }}">Đơn Hàng</a>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/admin/css/pages/orders.css') }}">
@endpush

@section('content')
    <!-- Top Action Breadcrumb Bar -->
    <div class="mayhen_admin_page_header">
        <div>
            <div class="mayhen_admin_page_title">
                <span>Đơn Hàng #{{ $order->order_code }}</span>
                @if ($order->isPaid())
                    <span class="mayhen_admin_badge mayhen_admin_badge_success">Đã Thanh Toán</span>
                @elseif ($order->status === 'refunded')
                    <span class="mayhen_admin_badge" style="background: #FEF3C7; color: #92400E;">Đã Hoàn Tiền</span>
                @elseif ($order->status === 'failed')
                    <span class="mayhen_admin_badge mayhen_admin_badge_danger">Thanh Toán Lỗi</span>
                @elseif ($order->status === 'cancelled')
                    <span class="mayhen_admin_badge mayhen_admin_badge_danger">Đã Hủy</span>
                @elseif ($order->isRefundPending())
                    <span class="mayhen_admin_badge" style="background: #EDE9FE; color: #5B21B6;">Chờ Chuyển Tiền Hoàn</span>
                @elseif ($order->isReconciliationPending())
                    <span class="mayhen_admin_badge" style="background: #FFF7ED; color: #C2410C; border: 1px solid #FFEDD5;">Chờ Duyệt Đối Soát (Maker-Checker)</span>
                @else
                    <span class="mayhen_admin_badge mayhen_admin_badge_warning">Chờ Chuyển Khoản</span>
                @endif
            </div>
            <div class="mayhen_admin_page_subtitle">
                Tạo lúc: <strong>{{ $order->created_at->format('d/m/Y H:i:s') }}</strong> &bull; Cổng thanh toán: <span class="mayhen_admin_method_badge">{{ strtoupper($order->payment_method) }}</span>
            </div>
        </div>

        <div style="display: flex; gap: 8px;">
            <a href="{{ route('admin.orders.index') }}" class="mayhen_admin_btn mayhen_admin_btn_outline">
                &larr; Quay Lại Danh Sách
            </a>
            @if ($invitation)
                <a href="{{ route('admin.invitations.show', $invitation->id) }}" class="mayhen_admin_btn mayhen_admin_btn_primary">
                    Xem Thiệp Cưới Kèm Theo &nearr;
                </a>
            @endif
        </div>
    </div>

    <!-- 2 Columns Layout: Left Order & Customer | Right Plan & Actions -->
    <div class="mayhen_admin_order_detail_grid">
        <!-- Left: Order & Customer Information -->
        <div>
            <!-- Hero Amount Box -->
            <div class="mayhen_admin_order_amount_hero">
                <div>
                    <div style="font-size: 0.8125rem; text-transform: uppercase; letter-spacing: 0.08em; color: var(--mh-admin-gold);">
                        Tổng Số Tiền Thanh Toán
                    </div>
                    <div class="mayhen_admin_order_amount_hero_val">
                        {{ number_format($order->amount, 0, ',', '.') }}đ
                    </div>
                </div>
                <div style="text-align: right;">
                    <div style="font-size: 0.75rem; color: #BDB7AF; margin-bottom: 4px;">Mã Giao Dịch</div>
                    <code style="font-size: 1.15rem; color: #FFFFFF; background: rgba(255,255,255,0.1); padding: 4px 8px; border-radius: 4px;">
                        {{ $order->order_code }}
                    </code>
                </div>
            </div>

            <!-- Transaction Details Card -->
            <div class="mayhen_admin_card">
                <div class="mayhen_admin_card_header">
                    <div class="mayhen_admin_card_title">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--mh-admin-gold);">
                            <rect x="2" y="5" width="20" height="14" rx="2"></rect>
                            <line x1="2" y1="10" x2="22" y2="10"></line>
                        </svg>
                        <span>Chi Tiết Giao Dịch & Đối Soát</span>
                    </div>
                </div>

                <div class="mayhen_admin_card_body">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                        <div style="background-color: var(--mh-admin-bg); padding: 12px 16px; border-radius: 6px; border: 1px solid var(--mh-admin-border-subtle);">
                            <div style="font-size: 0.6875rem; font-weight: 700; text-transform: uppercase; color: var(--mh-admin-muted); margin-bottom: 4px;">
                                Phương Thức Thanh Toán
                            </div>
                            <div style="font-size: 0.9375rem; font-weight: 600;">
                                {{ strtoupper($order->payment_method) }} (VietQR / {{ $activeGatewayLabel ?? 'TinoPay' }} Auto Check)
                            </div>
                        </div>

                        <div style="background-color: var(--mh-admin-bg); padding: 12px 16px; border-radius: 6px; border: 1px solid var(--mh-admin-border-subtle);">
                            <div style="font-size: 0.6875rem; font-weight: 700; text-transform: uppercase; color: var(--mh-admin-muted); margin-bottom: 4px;">
                                Trạng Thái Đơn Hàng
                            </div>
                            <div style="font-size: 0.9375rem; font-weight: 600;">
                                @if ($order->isPaid())
                                    <span style="color: #1B5E20;">Đã Thanh Toán Thành Công</span>
                                @elseif ($order->status === 'failed')
                                    <span style="color: #C62828;">Thanh Toán Lỗi (Có Thể Check Lại {{ $activeGatewayLabel ?? 'TinoPay' }})</span>
                                @elseif ($order->status === 'cancelled')
                                    <span style="color: #C62828;">Đã Hủy Giao Dịch</span>
                                @else
                                    <span style="color: #B78103;">Đang Chờ Khách Chuyển Khoản</span>
                                @endif
                            </div>
                        </div>

                        <div style="background-color: var(--mh-admin-bg); padding: 12px 16px; border-radius: 6px; border: 1px solid var(--mh-admin-border-subtle);">
                            <div style="font-size: 0.6875rem; font-weight: 700; text-transform: uppercase; color: var(--mh-admin-muted); margin-bottom: 4px;">
                                Mã Giao Dịch {{ $activeGatewayLabel ?? 'SePay / TinoPay' }} / Ngân Hàng
                            </div>
                            <div style="font-size: 0.9375rem; font-weight: 600;">
                                @if ($order->provider_transaction_id)
                                    <code>{{ $order->provider_transaction_id }}</code>
                                @else
                                    <span style="color: var(--mh-admin-muted);">Chưa ghi nhận</span>
                                @endif
                            </div>
                        </div>

                        <div style="background-color: var(--mh-admin-bg); padding: 12px 16px; border-radius: 6px; border: 1px solid var(--mh-admin-border-subtle);">
                            <div style="font-size: 0.6875rem; font-weight: 700; text-transform: uppercase; color: var(--mh-admin-muted); margin-bottom: 4px;">
                                Hạng Tài Khoản Hiện Tại Của Khách
                            </div>
                            <div style="font-size: 0.9375rem; font-weight: 600;">
                                {{ $customerPlanLabel ?? 'Gói Thành Viên' }}
                                @if (! empty($customerPlanExpiry))
                                    <span style="font-size: 0.75rem; color: var(--mh-admin-muted); font-weight: 400;">(Hạn: {{ $customerPlanExpiry->format('d/m/Y') }})</span>
                                @endif
                            </div>
                        </div>

                        <div style="background-color: var(--mh-admin-bg); padding: 12px 16px; border-radius: 6px; border: 1px solid var(--mh-admin-border-subtle);">
                            <div style="font-size: 0.6875rem; font-weight: 700; text-transform: uppercase; color: var(--mh-admin-muted); margin-bottom: 4px;">
                                Thời Gian Khởi Tạo Đơn
                            </div>
                            <div style="font-size: 0.9375rem; font-weight: 600;">
                                {{ $order->created_at->format('d/m/Y H:i:s') }}
                            </div>
                        </div>

                        <div style="background-color: var(--mh-admin-bg); padding: 12px 16px; border-radius: 6px; border: 1px solid var(--mh-admin-border-subtle);">
                            <div style="font-size: 0.6875rem; font-weight: 700; text-transform: uppercase; color: var(--mh-admin-muted); margin-bottom: 4px;">
                                Thời Gian Nhận Tiền
                            </div>
                            <div style="font-size: 0.9375rem; font-weight: 600;">
                                {{ $order->paid_at ? $order->paid_at->format('d/m/Y H:i:s') : 'Chưa nhận được thanh toán' }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Customer Details Card -->
            <div class="mayhen_admin_card">
                <div class="mayhen_admin_card_header">
                    <div class="mayhen_admin_card_title">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--mh-admin-gold);">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                        <span>Thông Tin Khách Hàng Đặt Mua</span>
                    </div>
                </div>

                <div class="mayhen_admin_card_body">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                        <div>
                            <div style="font-size: 0.75rem; color: var(--mh-admin-muted); margin-bottom: 4px;">Họ và Tên</div>
                            <div style="font-size: 1rem; font-weight: 600; color: var(--mh-admin-charcoal);">
                                {{ $user->name ?? 'Khách vãng lai' }}
                            </div>
                        </div>

                        <div>
                            <div style="font-size: 0.75rem; color: var(--mh-admin-muted); margin-bottom: 4px;">Email Liên Hệ</div>
                            <div style="font-size: 1rem; font-weight: 600; color: var(--mh-admin-charcoal);">
                                {{ $user->email ?? '—' }}
                            </div>
                        </div>

                        <div>
                            <div style="font-size: 0.75rem; color: var(--mh-admin-muted); margin-bottom: 4px;">Số Điện Thoại</div>
                            <div style="font-size: 1rem; font-weight: 600; color: var(--mh-admin-charcoal);">
                                {{ $user->phone ?? 'Chưa cập nhật' }}
                            </div>
                        </div>

                        <div>
                            <div style="font-size: 0.75rem; color: var(--mh-admin-muted); margin-bottom: 4px;">Vai Trò Tài Khoản</div>
                            <div>
                                <span class="mayhen_admin_badge mayhen_admin_badge_info">
                                    {{ strtoupper($user->role ?? 'CUSTOMER') }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Finance Evidence Ledger Card (NXT-01) -->
            <div class="mayhen_admin_card">
                <div class="mayhen_admin_card_header">
                    <div class="mayhen_admin_card_title">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--mh-admin-gold);">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                            <polyline points="10 9 9 9 8 9"></polyline>
                        </svg>
                        <span>Sổ Cái Đối Soát Tài Chính & Chứng Từ (Finance Evidence Ledger — {{ count($reconciliations) }})</span>
                    </div>
                </div>

                <div class="mayhen_admin_table_responsive">
                    <table class="mayhen_admin_table">
                        <thead>
                            <tr>
                                <th>Thời Gian</th>
                                <th>Nghiệp Vụ</th>
                                <th>Mã Giao Dịch</th>
                                <th>Số Tiền</th>
                                <th>Người Đề Xuất / Duyệt</th>
                                <th>Trạng Thái</th>
                                <th>Ghi Chú</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($reconciliations as $rec)
                                <tr>
                                    <td style="font-size: 0.75rem; white-space: nowrap;">
                                        {{ $rec->created_at->format('d/m/Y H:i') }}
                                    </td>
                                    <td>
                                        <span class="mayhen_admin_badge mayhen_admin_badge--neutral" style="font-size: 0.75rem;">
                                            {{ $rec->action_type_label }}
                                        </span>
                                    </td>
                                    <td>
                                        <code style="font-size: 0.8125rem; font-weight: 700; color: var(--mh-admin-charcoal);">
                                            {{ $rec->reference_code }}
                                        </code>
                                        @if ($rec->bank_name || $rec->bank_account_number)
                                            <div style="font-size: 0.6875rem; color: var(--mh-admin-muted); margin-top: 2px;">
                                                {{ $rec->bank_name }}: {{ $rec->bank_account_number }}
                                                @if ($rec->bank_account_holder)
                                                    ({{ $rec->bank_account_holder }})
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td style="font-weight: 700; font-size: 0.875rem; color: #1B5E20; white-space: nowrap;">
                                        {{ number_format($rec->amount, 0, ',', '.') }}đ
                                    </td>
                                    <td style="font-size: 0.8125rem;">
                                        <div><strong>Maker:</strong> {{ $rec->creator?->name ?? 'Hệ thống' }}</div>
                                        <div><strong>Checker:</strong> {{ $rec->approver?->name ?? '—' }}</div>
                                    </td>
                                    <td>
                                        @if ($rec->isApproved() || $rec->isCompleted())
                                            <span class="mayhen_admin_badge mayhen_admin_badge_success">{{ $rec->status_label }}</span>
                                        @elseif ($rec->isRejected())
                                            <span class="mayhen_admin_badge mayhen_admin_badge_danger">{{ $rec->status_label }}</span>
                                        @else
                                            <span class="mayhen_admin_badge mayhen_admin_badge_warning">{{ $rec->status_label }}</span>
                                        @endif
                                    </td>
                                    <td style="font-size: 0.75rem; max-width: 200px;">
                                        <div>{{ $rec->reconciliation_note }}</div>
                                        @if ($rec->review_note)
                                            <div style="color: var(--mh-admin-gold); margin-top: 2px;"><em>Kiểm toán: {{ $rec->review_note }}</em></div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" style="text-align: center; color: var(--mh-admin-muted); padding: 24px;">
                                        Chưa có bản ghi đối soát tài chính thủ công nào cho đơn hàng này.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right: Plan, Associated Invitation & Admin Actions -->
        <div>
            <!-- Plan Details Card -->
            <div class="mayhen_admin_card">
                <div class="mayhen_admin_card_header">
                    <div class="mayhen_admin_card_title">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--mh-admin-gold);">
                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                        </svg>
                        <span>Gói Dịch Vụ Đã Mua</span>
                    </div>
                </div>

                <div class="mayhen_admin_card_body">
                    <div style="margin-bottom: 12px;">
                        <strong style="font-size: 1.15rem; color: var(--mh-admin-charcoal);">{{ $plan->name ?? 'Gói Bản Quyền' }}</strong><br>
                        <span style="font-size: 0.8125rem; color: var(--mh-admin-muted);">
                            Giá niêm yết: {{ number_format($plan->price ?? 0, 0, ',', '.') }}đ &bull; Thời hạn: <strong>{{ $plan->duration_days ?? 365 }} ngày</strong>
                        </span>
                    </div>

                    @if (!empty($plan->features))
                        <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--mh-admin-muted); margin-top: 16px; margin-bottom: 8px;">
                            Quyền Lợi Gói:
                        </div>
                        <ul style="padding-left: 20px; font-size: 0.8125rem; color: #4A453E; line-height: 1.6;">
                            @foreach ($plan->display_features as $feat)
                                <li>{{ $feat }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            <!-- Associated Invitation Card -->
            <div class="mayhen_admin_card">
                <div class="mayhen_admin_card_header">
                    <div class="mayhen_admin_card_title">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--mh-admin-gold);">
                            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                            <polyline points="22,6 12,13 2,6"></polyline>
                        </svg>
                        <span>Thiệp Cưới Kích Hoạt</span>
                    </div>
                </div>

                <div class="mayhen_admin_card_body">
                    @if ($invitation)
                        @php $wedding = $invitation->wedding; @endphp
                        <div style="margin-bottom: 12px;">
                            <strong style="font-size: 1rem; color: var(--mh-admin-charcoal);">
                                {{ $wedding->groom_name ?? 'Chú Rể' }} & {{ $wedding->bride_name ?? 'Cô Dâu' }}
                            </strong><br>
                            <span style="font-size: 0.75rem; color: var(--mh-admin-muted);">
                                Đường dẫn: <code>/thiep/{{ $invitation->slug }}</code>
                            </span>
                        </div>
                        <div style="font-size: 0.8125rem; margin-bottom: 16px;">
                            Hạn lưu trữ: <strong>{{ $invitation->expires_at ? $invitation->expires_at->format('d/m/Y') : 'Chưa định ngày' }}</strong>
                        </div>
                        <a href="{{ route('admin.invitations.show', $invitation->id) }}" class="mayhen_admin_btn mayhen_admin_btn_outline mayhen_admin_btn_sm" style="width: 100%;">
                            Xem Quản Lý Thiệp Này &nearr;
                        </a>
                    @else
                        <div style="text-align: center; color: var(--mh-admin-muted); font-size: 0.8125rem; padding: 12px 0;">
                            Đơn hàng thanh toán trước, chưa liên kết với thiệp cưới cụ thể nào.
                        </div>
                    @endif
                </div>
            </div>

            <!-- Admin Actions Card -->
            <div class="mayhen_admin_card">
                <div class="mayhen_admin_card_header">
                    <div class="mayhen_admin_card_title">
                        <span>Hành Động Quản Trị & Đối Soát (NXT-01)</span>
                    </div>
                </div>

                <div class="mayhen_admin_card_body" style="display: flex; flex-direction: column; gap: 12px;">
                    @php
                        $pendingRecon = $reconciliations->firstWhere('status', 'pending');
                    @endphp

                    {{-- 1. Dual Approval Review Box (Khi đang có đề xuất chờ duyệt) --}}
                    @if ($order->isReconciliationPending() && $pendingRecon)
                        <div style="background: #FFF7ED; border: 1px solid #FDBA74; border-radius: 8px; padding: 14px;">
                            <div style="font-size: 0.8125rem; font-weight: 700; color: #9A3412; margin-bottom: 6px;">
                                ⚠️ Đề Xuất Đối Soát Chờ Phê Duyệt (Dual Approval)
                            </div>
                            <div style="font-size: 0.75rem; color: #7C2D12; line-height: 1.5; margin-bottom: 10px;">
                                <strong>Người đề xuất:</strong> {{ $pendingRecon->creator?->name ?? 'Quản lý' }}<br>
                                <strong>Mã GD ngân hàng:</strong> <code>{{ $pendingRecon->reference_code }}</code><br>
                                <strong>Lý do:</strong> {{ $pendingRecon->reconciliation_note }}
                            </div>

                            @if (Auth::user()?->isSuperAdmin())
                                <div style="display: flex; gap: 8px; flex-direction: column;">
                                    <form action="{{ route('admin.orders.reconciliations.approve', $pendingRecon->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_primary" style="width: 100%;" onclick="return confirm('Xác nhận phê duyệt đối soát và kích hoạt đơn hàng #{{ $order->order_code }}?');">
                                            ✓ Phê Duyệt Đối Soát & Kích Hoạt
                                        </button>
                                    </form>

                                    <form action="{{ route('admin.orders.reconciliations.reject', $pendingRecon->id) }}" method="POST">
                                        @csrf
                                        <input type="text" name="reason" placeholder="Nhập lý do từ chối..." required class="mayhen_admin_input" style="width: 100%; font-size: 0.75rem; padding: 6px 8px; margin-bottom: 6px;">
                                        <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_danger" style="width: 100%;" onclick="return confirm('Từ chối đề xuất đối soát này?');">
                                            ✕ Từ Chối Đề Xuất
                                        </button>
                                    </form>
                                </div>
                            @else
                                <div style="font-size: 0.75rem; color: #9A3412; font-style: italic;">
                                    Đang chờ Quản trị viên cấp cao (Super Admin) kiểm tra sao kê ngân hàng và phê duyệt.
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- 1.5. Đối Soát Tự Động Qua Cổng Thanh Toán API (SePay / TinoPay — Hỗ trợ đơn pending / failed / cancelled) --}}
                    @if ($order->canBeVerifiedWithSepay())
                        @php $gwLabel = $activeGatewayLabel ?? 'TinoPay'; @endphp
                        <div style="background: #F4FAF6; border: 1px solid #B7DEC2; border-radius: 8px; padding: 14px;">
                            <div style="font-size: 0.8125rem; font-weight: 700; color: #166534; margin-bottom: 6px;">
                                Kiểm Tra &amp; Đối Soát Trực Tiếp Với {{ $gwLabel }} API
                            </div>
                            <p style="font-size: 0.75rem; color: #1F4E2E; line-height: 1.55; margin: 0 0 10px 0;">
                                Hệ thống sẽ truy vấn sao kê thật từ {{ $gwLabel }}, kiểm tra đủ <strong>5 điều kiện</strong> (tiền vào thật, đúng STK/VA Mây Hẹn, khớp mã <code>{{ $order->order_code }}</code>, khớp đúng <strong>{{ number_format($order->amount, 0, ',', '.') }}đ</strong>, chưa dùng cho đơn khác). Nếu khớp sẽ tự động chuyển <strong>Đã Thanh Toán</strong> và kích hoạt đúng <strong>{{ $plan->name ?? 'Gói Dịch Vụ' }}</strong> cho khách.
                            </p>

                            @if ($order->last_sepay_check_at)
                                <div style="font-size: 0.72rem; color: #475569; background: #FFFFFF; border: 1px solid #DCE7DF; border-radius: 6px; padding: 8px 10px; margin-bottom: 10px;">
                                    <strong>Kiểm tra gần nhất ({{ $order->last_sepay_check_at->format('d/m/Y H:i:s') }}):</strong><br>
                                    {{ $order->last_sepay_check_message }}
                                </div>
                            @endif

                            @if (! ($canQueryTinoPayApi ?? $canQuerySepayApi ?? false))
                                <div style="font-size: 0.75rem; color: #9A3412; background: #FFF7ED; border: 1px solid #FED7AA; border-radius: 6px; padding: 8px 10px; margin-bottom: 10px;">
                                    Chưa cấu hình <strong>{{ $gwLabel }} API Token</strong>. Vào <a href="{{ route('admin.settings.banking') }}" style="text-decoration: underline; font-weight: 600;">Cài Đặt Ngân Hàng &amp; Cổng Thanh Toán</a> để nhập token đối soát.
                                </div>
                            @endif

                            <form action="{{ ($activeGateway ?? 'tinopay') === 'sepay' ? route('admin.orders.check_sepay', $order->id) : route('admin.orders.check_tinopay', $order->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_primary" style="width: 100%; background: #1B5E20; border-color: #1B5E20;">
                                    Kiểm Tra Lại Với {{ $gwLabel }} &amp; Tự Động Kích Hoạt
                                </button>
                            </form>
                        </div>
                    @endif

                    {{-- 2. Đơn hàng Pending: Form Đối soát thủ công --}}
                    @if ($order->status === 'pending' && ! $order->isReconciliationPending())
                        <form action="{{ route('admin.orders.approve', $order->id) }}" method="POST" style="background: #FAF8F5; border: 1px solid var(--mh-admin-border-subtle); padding: 14px; border-radius: 8px;">
                            @csrf
                            <div style="font-size: 0.8125rem; font-weight: 700; color: var(--mh-admin-charcoal); margin-bottom: 8px;">
                                Đối Soát & Duyệt Thanh Toán Thủ Công
                            </div>
                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; color: #64748B; font-weight: 600; display: block; margin-bottom: 4px;">
                                    Mã GD Ngân Hàng / Tham Chiếu Thật <span style="color: #DC2626;">*</span>
                                </label>
                                <input type="text" name="reference_code" required placeholder="VD: FT26312984920..." class="mayhen_admin_input" style="width: 100%; font-size: 0.8125rem; padding: 6px 10px;">
                            </div>
                            <div style="margin-bottom: 8px;">
                                <label style="font-size: 0.75rem; color: #64748B; font-weight: 600; display: block; margin-bottom: 4px;">
                                    Ngân Hàng Nhận (Tùy chọn)
                                </label>
                                <input type="text" name="bank_name" placeholder="VD: VietinBank, Vietcombank..." class="mayhen_admin_input" style="width: 100%; font-size: 0.8125rem; padding: 6px 10px;">
                            </div>
                            <div style="margin-bottom: 12px;">
                                <label style="font-size: 0.75rem; color: #64748B; font-weight: 600; display: block; margin-bottom: 4px;">
                                    Ghi Chú Đối Soát Chứng Từ <span style="color: #DC2626;">*</span>
                                </label>
                                <input type="text" name="reconciliation_note" required placeholder="VD: Đã kiểm tra sao kê khớp số tiền {{ number_format($order->amount, 0, ',', '.') }}đ..." class="mayhen_admin_input" style="width: 100%; font-size: 0.8125rem; padding: 6px 10px;">
                            </div>

                            @if (Auth::user()?->isSuperAdmin())
                                <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_primary" style="width: 100%;" onclick="return confirm('Bạn có chắc chắn đã nhận được tiền vào tài khoản ngân hàng và muốn kích hoạt gói cho đơn hàng #{{ $order->order_code }} không?');">
                                    ✓ Duyệt Thanh Toán Thủ Công (Super Admin)
                                </button>
                            @else
                                <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_primary" style="width: 100%;" onclick="return confirm('Tạo đề xuất đối soát thanh toán cho đơn hàng #{{ $order->order_code }} gửi Super Admin duyệt?');">
                                    📝 Đề Xuất Duyệt Thanh Toán (Maker-Checker)
                                </button>
                            @endif
                        </form>

                        <form action="{{ route('admin.orders.cancel', $order->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_danger" style="width: 100%;" onclick="return confirm('Bạn có chắc chắn muốn hủy đơn hàng này không?');">
                                ✕ Hủy Đơn Hàng Này
                            </button>
                        </form>
                    @endif

                    {{-- 3. Đơn hàng đang có yêu cầu hoàn tiền (Refund Pending) --}}
                    @if ($order->isRefundPending())
                        <div style="background: #F5F3FF; border: 1px solid #DDD6FE; border-radius: 8px; padding: 14px;">
                            <div style="font-size: 0.8125rem; font-weight: 700; color: #5B21B6; margin-bottom: 6px;">
                                ↺ Hồ Sơ Đề Nghị Hoàn Tiền Chờ Chi Trả
                            </div>
                            <div style="font-size: 0.75rem; color: #6D28D9; line-height: 1.5; margin-bottom: 10px;">
                                <strong>Số tiền hoàn:</strong> {{ number_format($order->refund_amount ?: $order->amount, 0, ',', '.') }}đ<br>
                                Vui lòng chuyển khoản ngân hàng hoàn tiền cho khách, sau đó nhập mã GD chuyển tiền bên dưới để xác nhận hoàn tất.
                            </div>

                            <form action="{{ route('admin.orders.confirm_refund', $order->id) }}" method="POST">
                                @csrf
                                <div style="margin-bottom: 8px;">
                                    <label style="font-size: 0.75rem; color: #4C1D95; font-weight: 600; display: block; margin-bottom: 4px;">
                                        Mã GD Chuyển Khoản Hoàn Tiền <span style="color: #DC2626;">*</span>
                                    </label>
                                    <input type="text" name="payout_reference_code" required placeholder="VD: FT263991823..." class="mayhen_admin_input" style="width: 100%; font-size: 0.8125rem; padding: 6px 10px;">
                                </div>
                                <div style="margin-bottom: 10px;">
                                    <label style="font-size: 0.75rem; color: #4C1D95; font-weight: 600; display: block; margin-bottom: 4px;">
                                        Ghi chú chi trả
                                    </label>
                                    <input type="text" name="payout_note" placeholder="VD: Đã hoàn tiền qua Internet Banking VietinBank..." class="mayhen_admin_input" style="width: 100%; font-size: 0.8125rem; padding: 6px 10px;">
                                </div>
                                <button type="submit" class="mayhen_admin_btn" style="width: 100%; background: #7C3AED; color: #FFFFFF;" onclick="return confirm('Xác nhận tiền đã được chuyển thành công về tài khoản của khách và hoàn tất thu hồi thiệp cưới?');">
                                    ✓ Xác Nhận Đã Chuyển Tiền Hoàn
                                </button>
                            </form>
                        </div>
                    @endif

                    {{-- 4. Đơn hàng đã thanh toán thành công (Paid) và chưa yêu cầu hoàn tiền --}}
                    @if ($order->isPaid() && ! $order->isRefundPending())
                        <div style="padding: 12px; background-color: var(--mh-admin-success-bg); color: var(--mh-admin-success-text); border-radius: 6px; font-size: 0.8125rem; text-align: center; font-weight: 600;">
                            Đơn hàng đã được thanh toán và kích hoạt thành công.
                        </div>

                        {{-- Form Đề Nghị Hoàn Tiền Có Chứng Từ --}}
                        <div style="background: #FAF8F5; border: 1px solid var(--mh-admin-border-subtle); padding: 14px; border-radius: 8px; margin-top: 4px;">
                            <div style="font-size: 0.8125rem; font-weight: 700; color: var(--mh-admin-charcoal); margin-bottom: 8px;">
                                Tạo Đề Nghị Hoàn Tiền (Refund Request)
                            </div>
                            <form action="{{ route('admin.orders.request_refund', $order->id) }}" method="POST">
                                @csrf
                                <div style="margin-bottom: 8px;">
                                    <label style="font-size: 0.75rem; color: #64748B; font-weight: 600; display: block; margin-bottom: 4px;">
                                        Số Tiền Hoàn (VNĐ) <span style="color: #DC2626;">*</span>
                                    </label>
                                    <input type="number" name="refund_amount" value="{{ $order->amount }}" max="{{ $order->amount }}" required class="mayhen_admin_input" style="width: 100%; font-size: 0.8125rem; padding: 6px 10px;">
                                </div>
                                <div style="margin-bottom: 8px;">
                                    <label style="font-size: 0.75rem; color: #64748B; font-weight: 600; display: block; margin-bottom: 4px;">
                                        Ngân Hàng Thụ Hưởng Của Khách <span style="color: #DC2626;">*</span>
                                    </label>
                                    <input type="text" name="customer_bank_name" required placeholder="VD: Vietcombank, MB Bank..." class="mayhen_admin_input" style="width: 100%; font-size: 0.8125rem; padding: 6px 10px;">
                                </div>
                                <div style="margin-bottom: 8px;">
                                    <label style="font-size: 0.75rem; color: #64748B; font-weight: 600; display: block; margin-bottom: 4px;">
                                        Số Tài Khoản Của Khách <span style="color: #DC2626;">*</span>
                                    </label>
                                    <input type="text" name="customer_bank_account" required placeholder="VD: 1029384756..." class="mayhen_admin_input" style="width: 100%; font-size: 0.8125rem; padding: 6px 10px;">
                                </div>
                                <div style="margin-bottom: 8px;">
                                    <label style="font-size: 0.75rem; color: #64748B; font-weight: 600; display: block; margin-bottom: 4px;">
                                        Tên Chủ Tài Khoản <span style="color: #DC2626;">*</span>
                                    </label>
                                    <input type="text" name="customer_bank_holder" required placeholder="VD: NGUYEN VAN A" class="mayhen_admin_input" style="width: 100%; font-size: 0.8125rem; padding: 6px 10px;">
                                </div>
                                <div style="margin-bottom: 10px;">
                                    <label style="font-size: 0.75rem; color: #64748B; font-weight: 600; display: block; margin-bottom: 4px;">
                                        Lý Do Đề Nghị Hoàn Tiền <span style="color: #DC2626;">*</span>
                                    </label>
                                    <input type="text" name="reason" required placeholder="VD: Khách hàng đổi ngày cưới, yêu cầu hủy gói..." class="mayhen_admin_input" style="width: 100%; font-size: 0.8125rem; padding: 6px 10px;">
                                </div>
                                <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_outline" style="width: 100%; color: var(--mh-admin-danger); border-color: var(--mh-admin-danger);" onclick="return confirm('Tạo đề nghị hoàn tiền cho đơn hàng #{{ $order->order_code }}?');">
                                    ↺ Tạo Hồ Sơ Đề Nghị Hoàn Tiền
                                </button>
                            </form>
                        </div>
                    @endif

                    {{-- 5. Đơn hàng đã hoàn tiền (Refunded) --}}
                    @if ($order->status === 'refunded')
                        <div style="padding: 12px; background-color: #FEF3C7; color: #92400E; border-radius: 6px; font-size: 0.8125rem; text-align: center; font-weight: 600;">
                            Đơn hàng này đã được hoàn tiền (Refunded).@if($order->refunded_at) (Thời gian: {{ $order->refunded_at->format('d/m/Y H:i') }})@endif
                        </div>
                    @endif

                    {{-- 6. Đơn hàng đã hủy (Cancelled) --}}
                    @if ($order->status === 'cancelled')
                        <div style="padding: 12px; background-color: var(--mh-admin-danger-bg); color: var(--mh-admin-danger-text); border-radius: 6px; font-size: 0.8125rem; text-align: center; font-weight: 600;">
                            Đơn hàng đã ở trạng thái hủy.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

