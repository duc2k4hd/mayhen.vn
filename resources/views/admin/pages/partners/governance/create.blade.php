@extends('admin.layouts.master')
@section('title', 'Tạo đối tác bán hàng mới')

@section('content')
<div style="padding:18px 20px;background:#fff;max-width:680px;">
    <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:12px;border-bottom:1px solid #e5e7eb;margin-bottom:16px;">
        <h1 style="margin:0;font-size:20px;font-weight:700;">Tạo gian hàng đối tác mới</h1>
        <a href="{{ route('admin.partners.index') }}" class="mayhen_admin_btn">← Danh sách</a>
    </div>

    <form action="{{ route('admin.partners.store') }}" method="POST" style="display:grid;gap:12px;">
        @csrf
        <div>
            <label style="display:block;font-weight:600;margin-bottom:4px;">Tài khoản chủ sở hữu *</label>
            <select name="user_id" required style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:6px;">
                @foreach($users as $u)
                    <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                @endforeach
            </select>
        </div>
        <div><label style="display:block;font-weight:600;margin-bottom:4px;">Tên gian hàng *</label><input type="text" name="name" required style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:6px;"></div>
        <div><label style="display:block;font-weight:600;margin-bottom:4px;">Slug (tùy chọn)</label><input type="text" name="slug" style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:6px;"></div>
        <div><label style="display:block;font-weight:600;margin-bottom:4px;">Số điện thoại công khai</label><input type="text" name="public_phone" style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:6px;"></div>
        <div><label style="display:block;font-weight:600;margin-bottom:4px;">Email công khai</label><input type="email" name="public_email" style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:6px;"></div>
        <div><label style="display:block;font-weight:600;margin-bottom:4px;">Địa chỉ</label><input type="text" name="public_address" style="width:100%;padding:8px;border:1px solid #d1d5db;border-radius:6px;"></div>
        <div><button type="submit" class="mayhen_admin_btn mayhen_admin_btn_primary">Khởi tạo gian hàng</button></div>
    </form>
</div>
@endsection
