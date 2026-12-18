@extends('client.layouts.partner-center')
@section('title', 'Khuyến mãi — '.$shop->name)
@section('breadcrumb', 'Khuyến mãi')

@section('content')
<div class="mayhen_pc_head">
    <div>
        <h1 class="mayhen_pc_title">Chương trình khuyến mãi & Mã giảm giá</h1>
        <p class="mayhen_pc_sub">Khuyến mãi chỉ áp dụng trong phạm vi gian hàng của bạn, được máy chủ kiểm tra điều kiện tự động.</p>
    </div>
</div>

<form action="{{ route('partner_center.promotions.store') }}" method="POST" class="mayhen_pc_section mayhen_pc_form_grid mayhen_pc_form_grid_2" style="padding-top:0;" data-pc-single-submit>
    @csrf
    <div class="mayhen_pc_field"><label class="mayhen_pc_label">Tên chương trình *</label><input type="text" name="name" required class="mayhen_pc_input" placeholder="Ưu đãi mùa cưới"></div>
    <div class="mayhen_pc_field"><label class="mayhen_pc_label">Mã giảm giá *</label><input type="text" name="code" required class="mayhen_pc_input" placeholder="CUOI2027"></div>
    <div class="mayhen_pc_field">
        <label class="mayhen_pc_label">Loại giảm *</label>
        <select name="type" class="mayhen_pc_select">
            <option value="percent">Giảm theo phần trăm (%)</option>
            <option value="fixed">Giảm số tiền cố định (VNĐ)</option>
        </select>
    </div>
    <div class="mayhen_pc_field"><label class="mayhen_pc_label">Giá trị giảm *</label><input type="number" name="discount_value" required min="1" class="mayhen_pc_input"></div>
    <div class="mayhen_pc_field"><label class="mayhen_pc_label">Đơn tối thiểu (VNĐ)</label><input type="number" name="min_order_vnd" value="0" min="0" class="mayhen_pc_input"></div>
    <div class="mayhen_pc_field"><label class="mayhen_pc_label">Giảm tối đa (VNĐ)</label><input type="number" name="max_discount_vnd" min="0" class="mayhen_pc_input"></div>
    <div class="mayhen_pc_field"><label class="mayhen_pc_label">Giới hạn lượt dùng</label><input type="number" name="usage_limit" min="1" class="mayhen_pc_input"></div>
    <div class="mayhen_pc_field"><label class="mayhen_pc_label">Ngân sách tối đa (VNĐ)</label><input type="number" name="budget_vnd" min="0" class="mayhen_pc_input"></div>
    <div class="mayhen_pc_field"><label class="mayhen_pc_label">Bắt đầu</label><input type="datetime-local" name="starts_at" class="mayhen_pc_input"></div>
    <div class="mayhen_pc_field"><label class="mayhen_pc_label">Kết thúc</label><input type="datetime-local" name="ends_at" class="mayhen_pc_input"></div>
    <div class="mayhen_pc_actions"><button type="submit" class="mayhen_pc_btn mayhen_pc_btn_primary">+ Tạo khuyến mãi</button></div>
</form>

<div class="mayhen_pc_row_list">
    @forelse($promotions as $pr)
        <div class="mayhen_pc_row_item">
            <div style="flex:1;min-width:210px;">
                <strong>{{ $pr->code }}</strong> — {{ $pr->name }}
                <span class="mayhen_pc_badge {{ $pr->is_active ? 'is-ok' : '' }}">{{ $pr->is_active ? 'Đang bật' : 'Tạm dừng' }}</span>
                <div style="font-size:12.5px;color:var(--pc-muted);">
                    Giảm: {{ $pr->type === 'percent' ? $pr->discount_value.'%' : number_format($pr->discount_value,0,',','.').'đ' }}
                    · Đã dùng: {{ $pr->used_count }}{{ $pr->usage_limit ? '/'.$pr->usage_limit : '' }}
                    · Đã chi: {{ number_format($pr->used_budget_vnd, 0, ',', '.') }}đ
                </div>
            </div>
            <div class="mayhen_pc_actions">
                <form action="{{ route('partner_center.promotions.toggle', $pr->id) }}" method="POST">@csrf<button type="submit" class="mayhen_pc_btn mayhen_pc_btn_sm">{{ $pr->is_active ? 'Tạm dừng' : 'Bật lại' }}</button></form>
                <form action="{{ route('partner_center.promotions.destroy', $pr->id) }}" method="POST" onsubmit="return confirm('Xóa khuyến mãi?');">@csrf @method('DELETE')<button type="submit" class="mayhen_pc_btn mayhen_pc_btn_sm mayhen_pc_btn_danger">Xóa</button></form>
            </div>
        </div>
    @empty
        <p class="mayhen_pc_sub" style="padding:14px 0;">Chưa có chương trình khuyến mãi nào.</p>
    @endforelse
</div>
@endsection
