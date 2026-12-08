@extends('staff.layouts.master')

@section('title', 'Hóa Đơn VAT')
@section('page_title', 'Hóa Đơn VAT')

@section('content')
    <div class="mayhen_staff_page_head">
        <div>
            <h1 class="mayhen_staff_page_title">Hồ Sơ Hóa Đơn Điện Tử (VAT)</h1>
            <p class="mayhen_staff_page_sub">Lập hồ sơ hóa đơn chờ phát hành và theo dõi tình trạng xuất hóa đơn cho khách hàng.</p>
        </div>
        <div class="mayhen_staff_page_actions">
            <a href="{{ route('staff.orders.index') }}" class="mayhen_staff_btn">Đơn Hàng VietQR</a>
        </div>
    </div>

    @if ($canReconcile)
        <details class="mayhen_staff_card">
            <summary class="mayhen_staff_card_head mayhen_staff_summary_toggle">
                <span class="mayhen_staff_card_title">+ Lập Hồ Sơ Hóa Đơn Mới</span>
                <span class="mayhen_staff_badge mayhen_staff_badge--primary">Mở biểu mẫu</span>
            </summary>
            <div class="mayhen_staff_card_body">
                <form action="{{ route('staff.invoices.store') }}" method="POST" class="mayhen_staff_form_stack">
                    @csrf
                    <div class="mayhen_staff_grid_2">
                        <div class="mayhen_staff_field">
                            <label for="inv_order_code">Mã đơn hàng *</label>
                            <input type="text" id="inv_order_code" name="order_code" required placeholder="MH...">
                        </div>
                        <div class="mayhen_staff_field">
                            <label for="inv_customer_name">Tên khách / Người đại diện *</label>
                            <input type="text" id="inv_customer_name" name="customer_name" required>
                        </div>
                        <div class="mayhen_staff_field">
                            <label for="inv_company_name">Tên công ty / Đơn vị</label>
                            <input type="text" id="inv_company_name" name="company_name">
                        </div>
                        <div class="mayhen_staff_field">
                            <label for="inv_tax_id">Mã số thuế</label>
                            <input type="text" id="inv_tax_id" name="tax_id">
                        </div>
                        <div class="mayhen_staff_field">
                            <label for="inv_email">Email nhận hóa đơn</label>
                            <input type="email" id="inv_email" name="customer_email">
                        </div>
                        <div class="mayhen_staff_field">
                            <label for="inv_vat_rate">Thuế suất VAT (%)</label>
                            <select id="inv_vat_rate" name="vat_rate">
                                <option value="0">0% (Không chịu thuế / HKD)</option>
                                <option value="8">8%</option>
                                <option value="10">10%</option>
                            </select>
                        </div>
                    </div>
                    <div class="mayhen_staff_field">
                        <label for="inv_address">Địa chỉ xuất hóa đơn</label>
                        <input type="text" id="inv_address" name="company_address">
                    </div>
                    <div>
                        <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--primary">Lưu Hồ Sơ Hóa Đơn</button>
                    </div>
                </form>
            </div>
        </details>
    @endif

    <div class="mayhen_staff_tabs">
        <a href="{{ route('staff.invoices.index', ['status' => 'all']) }}" class="mayhen_staff_tab {{ $status === 'all' ? 'is-active' : '' }}">Tất cả ({{ $counts['all'] }})</a>
        <a href="{{ route('staff.invoices.index', ['status' => 'pending']) }}" class="mayhen_staff_tab {{ $status === 'pending' ? 'is-active' : '' }}">Chờ xuất ({{ $counts['pending'] }})</a>
        <a href="{{ route('staff.invoices.index', ['status' => 'issued']) }}" class="mayhen_staff_tab {{ $status === 'issued' ? 'is-active' : '' }}">Đã phát hành ({{ $counts['issued'] }})</a>
    </div>

    <section class="mayhen_staff_card">
        @if ($invoices->isEmpty())
            <div class="mayhen_staff_empty">Chưa có hồ sơ hóa đơn nào.</div>
        @else
            <div class="mayhen_staff_table_wrap">
                <table class="mayhen_staff_table">
                    <thead>
                        <tr>
                            <th>Số hóa đơn</th>
                            <th>Đơn hàng &amp; Người mua</th>
                            <th>Tổng tiền</th>
                            <th>Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($invoices as $invoice)
                            <tr>
                                <td class="mayhen_staff_nowrap">
                                    <strong>{{ $invoice->invoice_number }}</strong>
                                    <div class="mayhen_staff_action_row_sub">{{ $invoice->created_at?->format('d/m/Y H:i') }}</div>
                                </td>
                                <td>
                                    <strong>{{ $invoice->company_name ?: $invoice->customer_name }}</strong>
                                    <div class="mayhen_staff_action_row_sub">
                                        Đơn: {{ $invoice->order?->order_code ?? '—' }}
                                        @if ($invoice->tax_id)
                                            &middot; MST: {{ $invoice->tax_id }}
                                        @endif
                                    </div>
                                </td>
                                <td class="mayhen_staff_nowrap"><strong>{{ $invoice->formatted_total }}</strong></td>
                                <td class="mayhen_staff_nowrap">
                                    <span class="mayhen_staff_badge {{ $invoice->isIssued() ? 'mayhen_staff_badge--success' : ($invoice->isPending() ? 'mayhen_staff_badge--warning' : 'mayhen_staff_badge--muted') }}">
                                        {{ $invoice->status_label }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @if ($invoices->hasPages())
            <div class="mayhen_staff_pagination">
                {{ $invoices->links() }}
            </div>
        @endif
    </section>
@endsection
