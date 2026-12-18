@extends('admin.layouts.master')
@section('title', 'Quản trị Đối tác Bán hàng')

@section('content')
<div style="padding:18px 20px;background:#fff;">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;padding-bottom:14px;border-bottom:1px solid #e5e7eb;margin-bottom:16px;">
        <div>
            <h1 style="margin:0;font-size:20px;font-weight:700;">Quản trị Đối tác & Gian hàng</h1>
            <p style="margin:4px 0 0;color:#6b7280;font-size:13px;">Giám sát toàn bộ đối tác, trạng thái kiểm duyệt, kỳ dịch vụ 299.000đ/tháng, doanh thu phí và đối soát.</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="{{ route('admin.partners.create') }}" class="mayhen_admin_btn mayhen_admin_btn_primary">+ Tạo đối tác</a>
            <a href="{{ route('admin.partners.analytics') }}" class="mayhen_admin_btn">Thống kê</a>
            <a href="{{ route('admin.partners.subscriptions') }}" class="mayhen_admin_btn">Kỳ dịch vụ</a>
            <a href="{{ route('admin.partners.payments') }}" class="mayhen_admin_btn">Thanh toán & Đối soát</a>
            <a href="{{ route('admin.partners.reports') }}" class="mayhen_admin_btn">Báo cáo & Hỗ trợ</a>
            <a href="{{ route('admin.partners.settings') }}" class="mayhen_admin_btn">Cấu hình</a>
            <a href="{{ route('admin.partners.export') }}" class="mayhen_admin_btn">Xuất CSV</a>
        </div>
    </div>

    {{-- Strip chỉ số tổng quan --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));border-top:1px solid #e5e7eb;border-bottom:1px solid #e5e7eb;margin-bottom:16px;">
        <div style="padding:10px 12px;border-right:1px solid #e5e7eb;"><div style="font-size:12px;color:#6b7280;">Tổng đối tác</div><strong style="font-size:18px;">{{ $global['counts']['total'] }}</strong></div>
        <div style="padding:10px 12px;border-right:1px solid #e5e7eb;"><div style="font-size:12px;color:#6b7280;">7 ngày đầu / Trả phí</div><strong style="font-size:18px;">{{ $global['counts']['in_trial'] }} / {{ $global['counts']['active_paid'] }}</strong></div>
        <div style="padding:10px 12px;border-right:1px solid #e5e7eb;"><div style="font-size:12px;color:#6b7280;">Hết hạn / Bị khóa</div><strong style="font-size:18px;">{{ $global['counts']['expired'] }} / {{ $global['counts']['locked'] }}</strong></div>
        <div style="padding:10px 12px;border-right:1px solid #e5e7eb;"><div style="font-size:12px;color:#6b7280;">Phí gian hàng đã thu</div><strong style="font-size:18px;">{{ number_format($global['platform_fee_revenue']['total_vnd'],0,',','.') }}đ</strong></div>
        <div style="padding:10px 12px;"><div style="font-size:12px;color:#6b7280;">Doanh thu bán hàng (GMV)</div><strong style="font-size:18px;">{{ number_format($global['partner_gmv_vnd'],0,',','.') }}đ</strong></div>
    </div>

    <form method="GET" action="{{ route('admin.partners.index') }}" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Tìm tên gian hàng, slug, chủ sở hữu, email..." style="padding:7px 10px;border:1px solid #d1d5db;border-radius:6px;min-width:240px;">
        @foreach(['all' => 'Tất cả', 'active' => 'Đang hoạt động', 'expired' => 'Hết hạn', 'locked' => 'Bị khóa', 'pending_moderation' => 'Chờ duyệt'] as $fk => $fl)
            <a href="{{ route('admin.partners.index', array_merge(request()->query(), ['filter' => $fk])) }}" class="mayhen_admin_btn {{ $filter === $fk ? 'mayhen_admin_btn_primary' : '' }}">{{ $fl }}</a>
        @endforeach
        <button type="submit" class="mayhen_admin_btn">Tìm</button>
    </form>

    <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;font-size:13px;">
            <thead>
                <tr style="border-bottom:1px solid #e5e7eb;text-align:left;color:#6b7280;">
                    <th style="padding:8px;">ID / Gian hàng</th>
                    <th style="padding:8px;">Chủ sở hữu</th>
                    <th style="padding:8px;">Đăng ký / Hết hạn</th>
                    <th style="padding:8px;">Trạng thái độc lập</th>
                    <th style="padding:8px;">SP / Đơn</th>
                    <th style="padding:8px;">GMV / Phí đóng</th>
                    <th style="padding:8px;">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse($shops as $s)
                    @php $st = $entitlement->resolveStatus($s); @endphp
                    <tr style="border-bottom:1px solid #f3f4f6;">
                        <td style="padding:8px;">
                            <strong>#{{ $s->id }} · {{ $s->name }}</strong>
                            <div style="font-size:12px;color:#6b7280;">/shops/{{ $s->slug }}</div>
                        </td>
                        <td style="padding:8px;">
                            <div>{{ $s->owner?->name ?? '—' }}</div>
                            <div style="font-size:12px;color:#6b7280;">{{ $s->owner?->email }}</div>
                        </td>
                        <td style="padding:8px;font-size:12px;">
                            <div>ĐK: {{ $s->first_registered_at?->format('d/m/Y H:i') ?? '—' }}</div>
                            <div>Hạn: <strong>{{ $st['expires_at_vn'] ?? '—' }}</strong> ({{ $st['remaining_human'] }})</div>
                        </td>
                        <td style="padding:8px;font-size:12px;">
                            <div>Kỳ: <strong>{{ $st['label'] }}</strong></div>
                            <div>Duyệt: {{ $s->moderation_status ?? 'approved' }} · Hiển thị: {{ $s->is_visible ? 'Mở' : 'Ẩn' }} · Khóa: {{ $s->is_locked ? 'CÓ' : 'Không' }}</div>
                        </td>
                        <td style="padding:8px;">{{ $s->products_count }} SP / {{ $s->orders_count }} đơn</td>
                        <td style="padding:8px;font-size:12px;">
                            <div>GMV: {{ number_format((int)($s->gmv_vnd ?? 0),0,',','.') }}đ</div>
                            <div>Phí: <strong>{{ number_format((int)($s->fee_paid_vnd ?? 0),0,',','.') }}đ</strong></div>
                        </td>
                        <td style="padding:8px;">
                            <a href="{{ route('admin.partners.show', $s->id) }}" class="mayhen_admin_btn">Hồ sơ</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="padding:16px;color:#6b7280;">Chưa có đối tác bán hàng nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:14px;">{{ $shops->links() }}</div>
</div>
@endsection
