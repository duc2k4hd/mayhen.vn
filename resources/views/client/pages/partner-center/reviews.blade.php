@extends('client.layouts.partner-center')
@section('title', 'Quản lý đánh giá — '.$shop->name)
@section('breadcrumb', 'Đánh giá')

@section('content')
<div class="mayhen_pc_head">
    <div>
        <h1 class="mayhen_pc_title">Đánh giá sản phẩm</h1>
        <p class="mayhen_pc_sub">Phản hồi khách hàng hoặc báo cáo nội dung vi phạm. Đối tác không thể sửa điểm hay xóa đánh giá khách hàng.</p>
    </div>
    <div class="mayhen_pc_actions">
        <a href="{{ route('partner_center.reviews') }}" class="mayhen_pc_btn mayhen_pc_btn_sm {{ !request('rating') ? 'mayhen_pc_btn_primary' : '' }}">Tất cả</a>
        @foreach([5,4,3,2,1] as $star)
            <a href="{{ route('partner_center.reviews', ['rating' => $star]) }}" class="mayhen_pc_btn mayhen_pc_btn_sm {{ (int)request('rating')===$star ? 'mayhen_pc_btn_primary' : '' }}">{{ $star }}★</a>
        @endforeach
    </div>
</div>

<div class="mayhen_pc_row_list">
    @forelse($reviews as $r)
        <div class="mayhen_pc_row_item" style="flex-direction:column;align-items:stretch;">
            <div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;">
                <div><strong>{{ $r->buyer_name }}</strong> · {{ str_repeat('★', $r->rating) }} · <span>{{ $r->product?->name ?? 'Sản phẩm' }}</span></div>
                <div style="font-size:12px;color:var(--pc-muted);">{{ $r->created_at?->format('d/m/Y H:i') }}</div>
            </div>
            <p style="margin:6px 0;">{{ $r->comment ?: 'Không có nhận xét.' }}</p>
            @if($r->seller_reply)
                <div style="padding-left:10px;border-left:2px solid var(--pc-accent);font-size:13px;color:var(--pc-muted);margin-bottom:8px;">
                    <strong>Phản hồi của bạn:</strong> {{ $r->seller_reply }}
                </div>
            @endif
            <div class="mayhen_pc_actions">
                <form action="{{ route('partner_center.reviews.reply', $r->id) }}" method="POST" class="mayhen_pc_actions" style="flex:1;">
                    @csrf
                    <input type="text" name="seller_reply" value="{{ $r->seller_reply }}" required placeholder="Nhập phản hồi khách hàng..." class="mayhen_pc_input" style="min-height:32px;">
                    <button type="submit" class="mayhen_pc_btn mayhen_pc_btn_sm mayhen_pc_btn_primary">Phản hồi</button>
                </form>
                @if(!$r->is_reported)
                <form action="{{ route('partner_center.reviews.report', $r->id) }}" method="POST" class="mayhen_pc_actions">
                    @csrf
                    <input type="text" name="report_reason" required placeholder="Lý do báo cáo..." class="mayhen_pc_input" style="width:160px;min-height:32px;">
                    <button type="submit" class="mayhen_pc_btn mayhen_pc_btn_sm mayhen_pc_btn_danger">Báo cáo</button>
                </form>
                @else
                    <span class="mayhen_pc_badge is-warn">Đã báo cáo vi phạm</span>
                @endif
            </div>
        </div>
    @empty
        <p class="mayhen_pc_sub" style="padding:14px 0;">Chưa có đánh giá nào cho sản phẩm của gian hàng.</p>
    @endforelse
</div>
<div style="margin-top:12px;">{{ $reviews->links() }}</div>
@endsection
