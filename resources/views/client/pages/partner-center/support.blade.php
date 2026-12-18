@extends('client.layouts.partner-center')
@section('title', 'Trung tâm hỗ trợ — '.$shop->name)
@section('breadcrumb', 'Hỗ trợ')

@section('content')
<div class="mayhen_pc_head">
    <div>
        <h1 class="mayhen_pc_title">Trung tâm hỗ trợ đối tác</h1>
        <p class="mayhen_pc_sub">Gửi yêu cầu hỗ trợ kỹ thuật, đối soát thanh toán hoặc khiếu nại trực tiếp đến quản trị viên.</p>
    </div>
</div>

<form action="{{ route('partner_center.support.store') }}" method="POST" class="mayhen_pc_section mayhen_pc_form_grid" style="padding-top:0;max-width:640px;" data-pc-single-submit>
    @csrf
    <div class="mayhen_pc_field"><label class="mayhen_pc_label">Tiêu đề yêu cầu *</label><input type="text" name="subject" required maxlength="200" class="mayhen_pc_input"></div>
    <div class="mayhen_pc_field"><label class="mayhen_pc_label">Nội dung chi tiết *</label><textarea name="message" required maxlength="4000" class="mayhen_pc_textarea"></textarea></div>
    <div class="mayhen_pc_actions"><button type="submit" class="mayhen_pc_btn mayhen_pc_btn_primary">Gửi yêu cầu hỗ trợ</button></div>
</form>

<div class="mayhen_pc_row_list">
    @forelse($tickets as $t)
        <div class="mayhen_pc_row_item" style="flex-direction:column;align-items:stretch;">
            <div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;">
                <strong>#{{ $t->id }} — {{ $t->subject }}</strong>
                <span class="mayhen_pc_badge">{{ $t->status }}</span>
            </div>
            <p style="margin:6px 0;font-size:13.5px;">{{ $t->message }}</p>
            @if($t->admin_reply)
                <div style="padding-left:10px;border-left:2px solid var(--pc-success);font-size:13px;">
                    <strong>Phản hồi quản trị:</strong> {{ $t->admin_reply }}
                </div>
            @endif
        </div>
    @empty
        <p class="mayhen_pc_sub" style="padding:14px 0;">Chưa có yêu cầu hỗ trợ nào.</p>
    @endforelse
</div>
@endsection
