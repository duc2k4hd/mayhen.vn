@extends('client.layouts.master')

@section('title', 'Danh mục gian hàng — '.$shop->name)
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
                <h1 class="mayhen_pshop_shop_name">Danh mục của {{ $shop->name }}</h1>
            </div>
        </header>

        @if(session('success'))
            <div class="mayhen_pshop_notice is-success">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="mayhen_pshop_notice is-error">{{ $errors->first() }}</div>
        @endif

        <section class="mayhen_pshop_section">
            <h2 class="mayhen_pshop_section_title">Tạo danh mục mới</h2>
            <form action="{{ route('seller.categories.store') }}" method="POST" style="display: flex; gap: 8px; flex-wrap: wrap;" data-pshop-single-submit>
                @csrf
                <input type="text" name="name" required placeholder="Tên danh mục (VD: Phụ kiện cô dâu)" class="mayhen_pshop_input" style="flex: 1; min-width: 180px;">
                <input type="number" name="sort_order" value="0" min="0" placeholder="Thứ tự" class="mayhen_pshop_input" style="width: 90px;">
                <input type="hidden" name="is_active" value="1">
                <button type="submit" class="mayhen_pshop_btn mayhen_pshop_btn_primary">+ Tạo</button>
            </form>
        </section>

        <section class="mayhen_pshop_section">
            <h2 class="mayhen_pshop_section_title">Danh sách danh mục ({{ $categories->count() }})</h2>
            <div class="mayhen_pshop_row_list">
                @forelse($categories as $cat)
                    <div class="mayhen_pshop_row">
                        <form action="{{ route('seller.categories.update', $cat->id) }}" method="POST" style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center; flex: 1;">
                            @csrf
                            @method('PUT')
                            <input type="text" name="name" value="{{ $cat->name }}" required class="mayhen_pshop_input" style="flex: 1; min-width: 150px; min-height: 36px;">
                            <input type="number" name="sort_order" value="{{ $cat->sort_order }}" min="0" class="mayhen_pshop_input" style="width: 72px; min-height: 36px;" title="Thứ tự hiển thị">
                            <label style="display: inline-flex; align-items: center; gap: 4px; font-size: 12.5px;">
                                <input type="checkbox" name="is_active" value="1" {{ $cat->is_active ? 'checked' : '' }}> Hiện
                            </label>
                            <span style="font-size: 12px; color: var(--pshop-muted);">{{ $cat->products_count }} SP</span>
                            <button type="submit" class="mayhen_pshop_btn mayhen_pshop_btn_sm">Lưu</button>
                        </form>
                        <form action="{{ route('seller.categories.destroy', $cat->id) }}" method="POST" onsubmit="return confirm('Xóa danh mục này?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="mayhen_pshop_btn mayhen_pshop_btn_sm mayhen_pshop_btn_danger">Xóa</button>
                        </form>
                    </div>
                @empty
                    <div style="padding: 24px 0; color: var(--pshop-muted);">Chưa có danh mục nào.</div>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/partner-shop.js') }}"></script>
@endpush
