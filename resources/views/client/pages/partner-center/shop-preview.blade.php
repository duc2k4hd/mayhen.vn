@extends('client.layouts.partner-center')
@section('title', 'Xem trước gian hàng — '.$shop->name)
@section('breadcrumb', 'Xem trước gian hàng')

@section('content')
<div class="mayhen_pc_head">
    <div>
        <h1 class="mayhen_pc_title">Xem trước gian hàng ({{ $device === 'mobile' ? 'Mobile 390px' : 'Desktop' }})</h1>
        <p class="mayhen_pc_sub">Chế độ xem trước dành riêng cho đối tác — hoạt động ngay cả khi gian hàng đã hết hạn.</p>
    </div>
    <div class="mayhen_pc_actions">
        <a href="{{ route('partner_center.shop.preview', ['device' => 'desktop']) }}" class="mayhen_pc_btn {{ $device === 'desktop' ? 'mayhen_pc_btn_primary' : '' }}">Desktop</a>
        <a href="{{ route('partner_center.shop.preview', ['device' => 'mobile']) }}" class="mayhen_pc_btn {{ $device === 'mobile' ? 'mayhen_pc_btn_primary' : '' }}">Mobile (390px)</a>
    </div>
</div>

<div style="margin:0 auto;border:1px solid var(--pc-line-strong);border-radius:8px;overflow:hidden;background:#FFFFFF;max-width:{{ $device === 'mobile' ? '390px' : '100%' }};">
    <div style="padding:16px;border-bottom:1px solid var(--pc-line);">
        <strong style="font-size:18px;">{{ $shop->name }}</strong>
        <p style="margin:4px 0 0;font-size:13px;color:var(--pc-muted);">{{ $shop->description ?: 'Chưa có mô tả gian hàng.' }}</p>
        @if($shop->public_phone || $shop->public_address)
            <div style="margin-top:6px;font-size:12.5px;color:var(--pc-muted);">
                {{ implode(' · ', array_filter([$shop->public_phone, $shop->public_address, $shop->working_hours])) }}
            </div>
        @endif
    </div>
    <div style="padding:14px;display:grid;grid-template-columns:{{ $device === 'mobile' ? 'repeat(2,minmax(0,1fr))' : 'repeat(auto-fill,minmax(190px,1fr))' }};gap:12px;">
        @forelse($products as $p)
            <div style="border-bottom:1px solid var(--pc-line);padding-bottom:10px;">
                <div style="aspect-ratio:1/1;background:#FAF8F6;border:1px solid var(--pc-line);border-radius:6px;overflow:hidden;margin-bottom:6px;">
                    @if($p->thumbnail_url)
                        <img src="{{ $p->thumbnail_url }}" alt="{{ $p->name }}" style="width:100%;height:100%;object-fit:cover;">
                    @endif
                </div>
                <div style="font-size:13px;font-weight:600;line-height:1.35;">{{ $p->name }}</div>
                <div style="font-size:14px;font-weight:700;color:var(--pc-accent);margin-top:2px;">{{ number_format($p->price_vnd, 0, ',', '.') }}đ</div>
            </div>
        @empty
            <p class="mayhen_pc_sub">Chưa có sản phẩm nào đang mở bán.</p>
        @endforelse
    </div>
</div>
@endsection
