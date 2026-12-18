@extends('client.layouts.master')

@section('title', 'Quản lý sản phẩm — '.$shop->name)
@section('robots', 'noindex, nofollow')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/partner-shop.css') }}">
@endpush

@section('content')
<div class="mayhen_pshop_page">
    <div class="mayhen_pshop_wrap">
        <header class="mayhen_pshop_topbar">
            <div class="mayhen_pshop_brand">
                <a href="{{ route('seller.dashboard') }}" class="mayhen_pshop_icon_btn">←</a>
                <h1 class="mayhen_pshop_shop_name">Sản phẩm ({{ $products->total() }})</h1>
            </div>
            <a href="{{ route('seller.products.create') }}" class="mayhen_pshop_btn mayhen_pshop_btn_primary mayhen_pshop_btn_sm">+ Thêm SP</a>
        </header>

        @if(session('success'))
            <div class="mayhen_pshop_notice is-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="mayhen_pshop_notice is-error">{{ session('error') }}</div>
        @endif

        <form action="{{ route('seller.products') }}" method="GET" class="mayhen_pshop_search_bar" style="border-bottom: 1px solid var(--pshop-line);">
            <input type="search" name="q" value="{{ request('q') }}" class="mayhen_pshop_input" placeholder="Tìm theo tên hoặc mã SKU...">
            <select name="status" class="mayhen_pshop_select" style="width: auto;">
                <option value="">Tất cả trạng thái</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Đang bán</option>
                <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Bản nháp</option>
                <option value="hidden" {{ request('status') === 'hidden' ? 'selected' : '' }}>Đang ẩn</option>
                <option value="locked" {{ request('status') === 'locked' ? 'selected' : '' }}>Bị khóa</option>
            </select>
            <button type="submit" class="mayhen_pshop_btn">Lọc</button>
        </form>

        <form action="{{ route('seller.products.bulk') }}" method="POST" id="mayhenPshopBulkForm" onsubmit="return confirm('Thực hiện thao tác hàng loạt cho các sản phẩm đã chọn?');">
            @csrf
            <div style="display: flex; gap: 8px; align-items: center; padding: 10px 0; border-bottom: 1px solid var(--pshop-line); flex-wrap: wrap;">
                <select name="action" class="mayhen_pshop_select" style="width: auto; min-height: 36px; padding: 4px 10px;">
                    <option value="activate">Mở bán đã chọn</option>
                    <option value="hide">Ẩn đã chọn</option>
                    <option value="draft">Chuyển bản nháp</option>
                    <option value="delete">Xóa đã chọn</option>
                </select>
                <button type="submit" class="mayhen_pshop_btn mayhen_pshop_btn_sm">Áp dụng hàng loạt</button>
            </div>
        </form>

        <div class="mayhen_pshop_row_list">
            @forelse($products as $p)
                <div class="mayhen_pshop_row">
                    <div style="display: flex; gap: 10px; align-items: flex-start; flex: 1; min-width: 220px;">
                        <input type="checkbox" name="ids[]" value="{{ $p->id }}" form="mayhenPshopBulkForm" style="margin-top: 4px; width: 18px; height: 18px;">
                        @if($p->thumbnail_url)
                            <img src="{{ $p->thumbnail_url }}" alt="{{ $p->name }}" style="width: 52px; height: 52px; object-fit: cover; border-radius: 6px; border: 1px solid var(--pshop-line); flex-shrink: 0;">
                        @endif
                        <div style="min-width: 0; flex: 1;">
                            <div style="font-weight: 600; font-size: 14px;">{{ $p->name }}</div>
                            <div style="font-size: 12px; color: var(--pshop-muted);">
                                {{ $p->category?->name ?? 'Chưa phân loại' }}
                                @if($p->sku) · SKU: {{ $p->sku }} @endif
                                · {{ $p->statusLabel() }}
                            </div>

                            @if($p->status !== 'locked')
                                <form action="{{ route('seller.products.quick_update', $p->id) }}" method="POST" style="display: flex; gap: 6px; flex-wrap: wrap; align-items: center; margin-top: 8px;">
                                    @csrf
                                    <input type="number" name="price_vnd" value="{{ $p->price_vnd }}" min="0" class="mayhen_pshop_input" style="width: 112px; min-height: 36px; padding: 4px 8px;" title="Giá VND">
                                    <input type="number" name="stock_quantity" value="{{ $p->stock_quantity }}" min="0" class="mayhen_pshop_input" style="width: 74px; min-height: 36px; padding: 4px 8px;" title="Tồn kho">
                                    <select name="status" class="mayhen_pshop_select" style="width: auto; min-height: 36px; padding: 4px 8px;">
                                        <option value="active" {{ $p->status === 'active' ? 'selected' : '' }}>Đang bán</option>
                                        <option value="hidden" {{ $p->status === 'hidden' ? 'selected' : '' }}>Ẩn</option>
                                        <option value="draft" {{ $p->status === 'draft' ? 'selected' : '' }}>Nháp</option>
                                    </select>
                                    <button type="submit" class="mayhen_pshop_btn mayhen_pshop_btn_sm">Lưu nhanh</button>
                                </form>
                            @endif
                        </div>
                    </div>

                    <div style="display: flex; gap: 6px; flex-wrap: wrap; align-items: center;">
                        <a href="{{ route('seller.products.edit', $p->id) }}" class="mayhen_pshop_btn mayhen_pshop_btn_sm">Sửa</a>
                        <form action="{{ route('seller.products.duplicate', $p->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="mayhen_pshop_btn mayhen_pshop_btn_sm">Nhân bản</button>
                        </form>
                        @if($status['is_public'] && $p->status === 'active')
                            <button type="button" class="mayhen_pshop_btn mayhen_pshop_btn_sm" data-pshop-share="{{ route('partner_shops.product', [$shop->slug, $p->slug]) }}">Chép link</button>
                        @endif
                        <form action="{{ route('seller.products.destroy', $p->id) }}" method="POST" onsubmit="return confirm('Xóa sản phẩm này?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="mayhen_pshop_btn mayhen_pshop_btn_sm mayhen_pshop_btn_danger">Xóa</button>
                        </form>
                    </div>
                </div>
            @empty
                <div style="padding: 36px 0; text-align: center; color: var(--pshop-muted);">
                    Chưa có sản phẩm nào. <a href="{{ route('seller.products.create') }}" style="color: var(--pshop-accent); font-weight: 600;">Đăng sản phẩm đầu tiên →</a>
                </div>
            @endforelse
        </div>

        @if($products->hasPages())
            <div style="padding: 16px 0;">{{ $products->links() }}</div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/partner-shop.js') }}"></script>
@endpush
