@extends('client.layouts.partner-center')
@section('title', 'Quản lý hình ảnh — '.$shop->name)
@section('breadcrumb', 'Hình ảnh')

@section('content')
<div class="mayhen_pc_head">
    <div>
        <h1 class="mayhen_pc_title">Thư viện hình ảnh gian hàng</h1>
        <p class="mayhen_pc_sub">Chỉ chấp nhận ảnh thật (JPG, PNG, WebP tối đa 3MB/ảnh), cô lập hoàn toàn theo gian hàng.</p>
    </div>
</div>

<form action="{{ route('partner_center.media.upload') }}" method="POST" enctype="multipart/form-data" class="mayhen_pc_actions" style="padding-bottom:14px;border-bottom:1px solid var(--pc-line);">
    @csrf
    <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required class="mayhen_pc_input" style="max-width:300px;">
    <button type="submit" class="mayhen_pc_btn mayhen_pc_btn_primary">Tải ảnh lên</button>
</form>

<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:12px;padding-top:16px;">
    @forelse($files as $f)
        <div style="border-bottom:1px solid var(--pc-line);padding-bottom:10px;">
            <img src="{{ $f['url'] }}" alt="{{ $f['name'] }}" style="width:100%;aspect-ratio:1/1;object-fit:cover;border-radius:6px;border:1px solid var(--pc-line);">
            <div style="font-size:11.5px;color:var(--pc-muted);margin:6px 0;word-break:break-all;">{{ $f['name'] }} ({{ $f['size_kb'] }} KB)</div>
            <div class="mayhen_pc_actions">
                <button type="button" class="mayhen_pc_btn mayhen_pc_btn_sm" data-pc-copy="{{ $f['url'] }}">Copy URL</button>
                <form action="{{ route('partner_center.media.delete') }}" method="POST" onsubmit="return confirm('Xóa ảnh này?');">
                    @csrf @method('DELETE')
                    <input type="hidden" name="filename" value="{{ $f['name'] }}">
                    <button type="submit" class="mayhen_pc_btn mayhen_pc_btn_sm mayhen_pc_btn_danger">Xóa</button>
                </form>
            </div>
        </div>
    @empty
        <p class="mayhen_pc_sub">Chưa có hình ảnh nào được tải lên.</p>
    @endforelse
</div>
@endsection
