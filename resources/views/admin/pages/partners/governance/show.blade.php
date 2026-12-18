@extends('admin.layouts.master')
@section('title', 'Hồ sơ đối tác — '.$shop->name)

@section('content')
<div style="padding:18px 20px;background:#fff;">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;padding-bottom:12px;border-bottom:1px solid #e5e7eb;margin-bottom:14px;">
        <div>
            <h1 style="margin:0;font-size:20px;font-weight:700;">#{{ $shop->id }} · {{ $shop->name }}</h1>
            <p style="margin:4px 0 0;color:#6b7280;font-size:13px;">Chủ sở hữu: {{ $shop->owner?->name }} ({{ $shop->owner?->email }}) · Slug: <code>{{ $shop->slug }}</code></p>
        </div>
        <a href="{{ route('admin.partners.index') }}" class="mayhen_admin_btn">← Danh sách đối tác</a>
    </div>

    <div style="display:flex;gap:8px;flex-wrap:wrap;padding-bottom:12px;border-bottom:1px solid #e5e7eb;margin-bottom:16px;">
        <a href="{{ route('admin.partners.show', $shop->id) }}" class="mayhen_admin_btn mayhen_admin_btn_primary">Hồ sơ</a>
        <a href="{{ route('admin.partners.products', $shop->id) }}" class="mayhen_admin_btn">Sản phẩm</a>
        <a href="{{ route('admin.partners.categories', $shop->id) }}" class="mayhen_admin_btn">Danh mục</a>
        <a href="{{ route('admin.partners.orders', $shop->id) }}" class="mayhen_admin_btn">Đơn hàng</a>
        <a href="{{ route('admin.partners.staff', $shop->id) }}" class="mayhen_admin_btn">Nhân viên</a>
        <a href="{{ route('admin.partners.billing', $shop->id) }}" class="mayhen_admin_btn">Thanh toán & Kỳ</a>
        <a href="{{ route('admin.partners.activity', $shop->id) }}" class="mayhen_admin_btn">Nhật ký hoạt động</a>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));border-top:1px solid #e5e7eb;border-bottom:1px solid #e5e7eb;margin-bottom:16px;">
        <div style="padding:10px;border-right:1px solid #e5e7eb;"><div style="font-size:12px;color:#6b7280;">Trạng thái kỳ</div><strong>{{ $status['label'] }}</strong></div>
        <div style="padding:10px;border-right:1px solid #e5e7eb;"><div style="font-size:12px;color:#6b7280;">Hết hạn</div><strong>{{ $status['expires_at_vn'] ?? '—' }}</strong></div>
        <div style="padding:10px;border-right:1px solid #e5e7eb;"><div style="font-size:12px;color:#6b7280;">Kiểm duyệt</div><strong>{{ $shop->moderation_status ?? 'approved' }}</strong></div>
        <div style="padding:10px;"><div style="font-size:12px;color:#6b7280;">Khóa Admin</div><strong>{{ $shop->is_locked ? 'ĐANG KHÓA' : 'Không khóa' }}</strong></div>
    </div>

    {{-- Khóa / Mở khóa --}}
    <div style="padding:14px 0;border-bottom:1px solid #e5e7eb;">
        <h2 style="margin:0 0 8px;font-size:15px;">Khóa / Mở khóa gian hàng</h2>
        @if(!$shop->is_locked)
            <form action="{{ route('admin.partners.lock', $shop->id) }}" method="POST" style="display:flex;gap:8px;flex-wrap:wrap;">
                @csrf
                <input type="text" name="reason" required placeholder="Nhập lý do khóa gian hàng..." style="flex:1;min-width:220px;padding:7px 10px;border:1px solid #d1d5db;border-radius:6px;">
                <button type="submit" class="mayhen_admin_btn" style="color:#b42318;border-color:#fecdca;">Khóa gian hàng</button>
            </form>
        @else
            <p style="color:#b42318;margin:0 0 8px;">Đang khóa vì: {{ $shop->locked_reason }}</p>
            <form action="{{ route('admin.partners.unlock', $shop->id) }}" method="POST" style="display:flex;gap:8px;flex-wrap:wrap;">
                @csrf
                <input type="text" name="reason" required placeholder="Lý do mở khóa..." style="flex:1;min-width:220px;padding:7px 10px;border:1px solid #d1d5db;border-radius:6px;">
                <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_primary">Mở khóa gian hàng</button>
            </form>
        @endif
    </div>

    {{-- Kiểm duyệt --}}
    <div style="padding:14px 0;border-bottom:1px solid #e5e7eb;">
        <h2 style="margin:0 0 8px;font-size:15px;">Kiểm duyệt gian hàng</h2>
        <form action="{{ route('admin.partners.moderate', $shop->id) }}" method="POST" style="display:flex;gap:8px;flex-wrap:wrap;">
            @csrf
            <select name="moderation_status" style="padding:7px 10px;border:1px solid #d1d5db;border-radius:6px;">
                @foreach(['approved' => 'Đã duyệt', 'pending' => 'Chờ duyệt', 'needs_review' => 'Cần rà soát', 'rejected' => 'Từ chối'] as $mk => $ml)
                    <option value="{{ $mk }}" @selected(($shop->moderation_status ?? 'approved')===$mk)>{{ $ml }}</option>
                @endforeach
            </select>
            <input type="text" name="moderation_note" value="{{ $shop->moderation_note }}" placeholder="Ghi chú kiểm duyệt..." style="flex:1;min-width:200px;padding:7px 10px;border:1px solid #d1d5db;border-radius:6px;">
            <button type="submit" class="mayhen_admin_btn">Cập nhật duyệt</button>
        </form>
    </div>

    {{-- Điều chỉnh kỳ dịch vụ đặc biệt (nguồn manual_admin, KHÔNG tạo giao dịch giả) --}}
    <div style="padding:14px 0;border-bottom:1px solid #e5e7eb;">
        <h2 style="margin:0 0 8px;font-size:15px;">Điều chỉnh kỳ dịch vụ đặc biệt (không tạo giao dịch thanh toán giả)</h2>
        <form action="{{ route('admin.partners.adjust_period', $shop->id) }}" method="POST" style="display:flex;gap:8px;flex-wrap:wrap;">
            @csrf
            <input type="datetime-local" name="ends_at" required style="padding:7px 10px;border:1px solid #d1d5db;border-radius:6px;">
            <input type="text" name="reason" required placeholder="Lý do điều chỉnh kỳ (bắt buộc)..." style="flex:1;min-width:220px;padding:7px 10px;border:1px solid #d1d5db;border-radius:6px;">
            <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_primary">Cấp kỳ dịch vụ</button>
        </form>
    </div>
</div>
@endsection
