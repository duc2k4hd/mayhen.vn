@extends('client.layouts.partner-center')
@section('title', 'Quản lý sản phẩm — '.$shop->name)
@section('breadcrumb', 'Sản phẩm')

@section('content')
<div class="mayhen_pc_head">
    <div>
        <h1 class="mayhen_pc_title">Quản lý sản phẩm</h1>
        <p class="mayhen_pc_sub">Sửa nhanh giá bán, tồn kho, trạng thái ngay trên danh sách hoặc Import/Export CSV Excel.</p>
    </div>
    <div class="mayhen_pc_actions">
        <a href="{{ route('partner_center.products.create') }}" class="mayhen_pc_btn mayhen_pc_btn_primary">+ Thêm sản phẩm</a>
        <a href="{{ route('partner_center.products.export') }}" class="mayhen_pc_btn">Xuất Excel/CSV</a>
    </div>
</div>

{{-- Tìm kiếm, lọc & Import CSV --}}
<div class="mayhen_pc_section" style="padding-top:0;">
    <form method="GET" action="{{ route('partner_center.products') }}" class="mayhen_pc_actions" style="margin-bottom:10px;">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Tìm tên hoặc SKU..." class="mayhen_pc_input" style="max-width:220px;">
        <select name="status" class="mayhen_pc_select" style="max-width:150px;">
            <option value="">Tất cả trạng thái</option>
            <option value="active" @selected(request('status')==='active')>Đang bán</option>
            <option value="draft" @selected(request('status')==='draft')>Bản nháp</option>
            <option value="hidden" @selected(request('status')==='hidden')>Đang ẩn</option>
        </select>
        <select name="category_id" class="mayhen_pc_select" style="max-width:170px;">
            <option value="">Tất cả danh mục</option>
            @foreach($categories as $c)
                <option value="{{ $c->id }}" @selected((int)request('category_id')===$c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="mayhen_pc_btn">Lọc</button>
    </form>

    <form action="{{ route('partner_center.products.import') }}" method="POST" enctype="multipart/form-data" class="mayhen_pc_actions">
        @csrf
        <input type="file" name="file" accept=".csv,.txt" required class="mayhen_pc_input" style="max-width:260px;">
        <button type="submit" class="mayhen_pc_btn mayhen_pc_btn_sm">Import CSV/Excel</button>
    </form>

    @if(session('import_errors') && count(session('import_errors')) > 0)
        <div class="mayhen_pc_alert is-warn" style="margin-top:10px;">
            <div>
                <strong>Chi tiết dòng lỗi khi Import:</strong>
                @foreach(session('import_errors') as $ie)
                    <div>• {{ $ie }}</div>
                @endforeach
            </div>
        </div>
    @endif
</div>

{{-- Danh sách sản phẩm phẳng + cập nhật nhanh --}}
<div class="mayhen_pc_row_list">
    @forelse($products as $p)
        <div class="mayhen_pc_row_item">
            <div style="flex:1;min-width:220px;">
                <div style="font-weight:700;">{{ $p->name }}</div>
                <div style="font-size:12px;color:var(--pc-muted);">
                    SKU: {{ $p->sku ?: '—' }} · Danh mục: {{ $p->category?->name ?? 'Chưa phân loại' }} · Lượt xem: {{ $p->view_count }}
                </div>
                <form action="{{ route('partner_center.products.quick_update', $p->id) }}" method="POST" class="mayhen_pc_actions" style="margin-top:8px;">
                    @csrf
                    <input type="number" name="price_vnd" value="{{ $p->price_vnd }}" min="0" class="mayhen_pc_input" style="width:115px;min-height:32px;" aria-label="Giá bán">
                    <input type="number" name="stock_quantity" value="{{ $p->stock_quantity }}" min="0" class="mayhen_pc_input" style="width:76px;min-height:32px;" aria-label="Tồn kho">
                    <select name="status" class="mayhen_pc_select" style="width:110px;min-height:32px;">
                        <option value="active" @selected($p->status==='active')>Đang bán</option>
                        <option value="draft" @selected($p->status==='draft')>Bản nháp</option>
                        <option value="hidden" @selected($p->status==='hidden')>Đang ẩn</option>
                    </select>
                    <button type="submit" class="mayhen_pc_btn mayhen_pc_btn_sm">Lưu nhanh</button>
                </form>
            </div>
            <div class="mayhen_pc_actions">
                <a href="{{ route('partner_center.products.edit', $p->id) }}" class="mayhen_pc_btn mayhen_pc_btn_sm">Sửa</a>
                <form action="{{ route('partner_center.products.duplicate', $p->id) }}" method="POST">@csrf<button type="submit" class="mayhen_pc_btn mayhen_pc_btn_sm">Nhân bản</button></form>
                <form action="{{ route('partner_center.products.destroy', $p->id) }}" method="POST" onsubmit="return confirm('Xóa sản phẩm này?');">@csrf @method('DELETE')<button type="submit" class="mayhen_pc_btn mayhen_pc_btn_sm mayhen_pc_btn_danger">Xóa</button></form>
            </div>
        </div>
    @empty
        <p class="mayhen_pc_sub" style="padding:16px 0;">Chưa có sản phẩm nào. Hãy bấm "+ Thêm sản phẩm" để bắt đầu.</p>
    @endforelse
</div>

<div style="margin-top:16px;">{{ $products->links() }}</div>
@endsection
