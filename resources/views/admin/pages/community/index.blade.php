@extends('admin.layouts.master')

@section('title', 'Quản Trị Cộng Đồng Đối Tác')

@section('content')
<div class="mayhen_admin_page_header">
    <div class="mayhen_admin_page_header_left">
        <h1 class="mayhen_admin_page_title">Cộng Đồng Đối Tác Cưới Hỏi (/community)</h1>
        <p class="mayhen_admin_page_subtitle">Quản lý tin đăng Cộng đồng (Gói Đối tác 299k/tháng, Plus/Pro, tin lẻ 10k/20k), liên kết ngoài và xử lý báo cáo vi phạm.</p>
    </div>
    <div class="mayhen_admin_page_actions">
        <a href="{{ route('admin.community.auto_publish.index') }}" class="mayhen_admin_btn mayhen_admin_btn_primary">
            AI Đăng Tự Động ({{ ! empty($autoPublishEnabled) ? 'Đang BẬT' : 'Đang TẮT' }})
        </a>
        <a href="{{ route('community.index') }}" target="_blank" rel="noopener" class="mayhen_admin_btn mayhen_admin_btn_secondary">Mở trang /community</a>
        <a href="{{ route('reels.index') }}" target="_blank" rel="noopener" class="mayhen_admin_btn mayhen_admin_btn_secondary">Mở trang /reels</a>
    </div>
</div>

@if (session('success'))
    <div class="mayhen_admin_alert mayhen_admin_alert_success">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="mayhen_admin_alert mayhen_admin_alert_danger">{{ session('error') }}</div>
@endif

<div class="mayhen_admin_kpi_grid">
    <div class="mayhen_admin_kpi_card">
        <span class="mayhen_admin_kpi_label">Tin đang hiển thị</span>
        <strong class="mayhen_admin_kpi_value">{{ number_format($kpis['published']) }}</strong>
    </div>
    <div class="mayhen_admin_kpi_card">
        <span class="mayhen_admin_kpi_label">Tin chờ thanh toán</span>
        <strong class="mayhen_admin_kpi_value">{{ number_format($kpis['pending_payment']) }}</strong>
    </div>
    <div class="mayhen_admin_kpi_card">
        <span class="mayhen_admin_kpi_label">Doanh thu cộng đồng</span>
        <strong class="mayhen_admin_kpi_value">{{ number_format($kpis['paid_revenue'], 0, ',', '.') }}đ</strong>
    </div>
    <div class="mayhen_admin_kpi_card">
        <span class="mayhen_admin_kpi_label">Báo cáo chờ xử lý</span>
        <strong class="mayhen_admin_kpi_value">{{ number_format($kpis['pending_reports']) }}</strong>
    </div>
</div>

{{-- Hàng đợi Báo Cáo Vi Phạm --}}
@if ($pendingReports->isNotEmpty())
    <div class="mayhen_admin_card">
        <div class="mayhen_admin_card_header">
            <h2 class="mayhen_admin_card_title">Báo cáo vi phạm chờ xử lý ({{ $pendingReports->count() }})</h2>
        </div>
        <div class="mayhen_admin_table_wrap">
            <table class="mayhen_admin_table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Bài viết</th>
                        <th>Người báo cáo</th>
                        <th>Lý do &amp; Chi tiết</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pendingReports as $rep)
                        <tr>
                            <td>#{{ $rep->id }}</td>
                            <td>
                                @if ($rep->post)
                                    <a href="{{ route('community.show', $rep->post->slug) }}" target="_blank" rel="noopener">{{ $rep->post->title }}</a>
                                    <div><small>Trạng thái: {{ $rep->post->status }}</small></div>
                                @else
                                    <span>Bài viết đã xóa</span>
                                @endif
                            </td>
                            <td>{{ $rep->reporter?->name ?? 'N/A' }}</td>
                            <td>
                                <strong>{{ $rep->reason }}</strong>
                                @if ($rep->details)
                                    <div>{{ $rep->details }}</div>
                                @endif
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.community.reports.handle', $rep->id) }}" class="mayhen_admin_inline_actions">
                                    @csrf
                                    <button type="submit" name="action" value="resolve_hide" class="mayhen_admin_btn mayhen_admin_btn_danger mayhen_admin_btn_sm">Ẩn bài &amp; Chốt</button>
                                    <button type="submit" name="action" value="dismiss" class="mayhen_admin_btn mayhen_admin_btn_secondary mayhen_admin_btn_sm">Bỏ qua</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

{{-- Bộ lọc & Bảng Tin Đối Tác --}}
<div class="mayhen_admin_card">
    <div class="mayhen_admin_card_header">
        <h2 class="mayhen_admin_card_title">Danh sách tin đối tác ({{ $posts->total() }})</h2>
        <form method="GET" action="{{ route('admin.community.index') }}" class="mayhen_admin_filter_bar">
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Mã đơn MHPT*, tiêu đề, tỉnh..." class="mayhen_admin_input">
            <select name="status" class="mayhen_admin_select">
                <option value="">Tất cả trạng thái</option>
                @foreach (['published' => 'Đang hiển thị', 'pending_payment' => 'Chờ thanh toán', 'hidden' => 'Đang ẩn', 'rejected' => 'Từ chối', 'expired' => 'Hết hạn'] as $sk => $sl)
                    <option value="{{ $sk }}" {{ $filters['status'] === $sk ? 'selected' : '' }}>{{ $sl }}</option>
                @endforeach
            </select>
            <select name="payment" class="mayhen_admin_select">
                <option value="">Thanh toán</option>
                <option value="paid" {{ $filters['payment'] === 'paid' ? 'selected' : '' }}>Đã thanh toán / Hợp lệ</option>
                <option value="unpaid" {{ $filters['payment'] === 'unpaid' ? 'selected' : '' }}>Chưa thanh toán</option>
            </select>
            <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_primary">Lọc</button>
        </form>
    </div>

    <div class="mayhen_admin_table_wrap">
        <table class="mayhen_admin_table">
            <thead>
                <tr>
                    <th>Mã đơn / Tin đăng</th>
                    <th>Đối tác &amp; Khu vực</th>
                    <th>Thanh toán</th>
                    <th>Chỉ số &amp; An toàn</th>
                    <th>Quản trị</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($posts as $p)
                    <tr>
                        <td>
                            <strong>#{{ $p->payment_order_code }}</strong>
                            <div>
                                <a href="{{ route('community.show', $p->slug) }}" target="_blank" rel="noopener">{{ $p->title }}</a>
                            </div>
                            <small>{{ $p->category_label }} &bull; {{ $p->created_at?->format('d/m/Y H:i') }}</small>
                            @if ($p->external_url_domain)
                                <div><small>Link ngoài: {{ $p->external_url_domain }}</small></div>
                            @endif
                        </td>
                        <td>
                            <div><strong>{{ $p->partner?->business_name ?? $p->user?->name ?? 'N/A' }}</strong></div>
                            <small>{{ $p->province_name }}{{ $p->district_name ? ' - '.$p->district_name : '' }}</small>
                        </td>
                        <td>
                            <div><strong>{{ number_format($p->fee_amount, 0, ',', '.') }}đ</strong></div>
                            <span class="mayhen_admin_badge {{ $p->isPaid() ? 'mayhen_admin_badge_success' : 'mayhen_admin_badge_warning' }}">
                                {{ $p->isPaid() ? 'Đã thanh toán' : 'Chưa thanh toán' }}
                            </span>
                            <div><small>Trạng thái: {{ $p->status }}</small></div>
                        </td>
                        <td>
                            <div>👁 {{ $p->unique_views_count }} &bull; ❤️ {{ $p->reactions_count }} &bull; 💬 {{ $p->comments_count }}</div>
                            <small>Điểm chất lượng: {{ round($p->quality_score) }} | Rủi ro: {{ round($p->risk_score) }}</small>
                            @if ($p->pending_reports_count > 0)
                                <div><strong class="mayhen_admin_text_danger">{{ $p->pending_reports_count }} báo cáo chờ</strong></div>
                            @endif
                        </td>
                        <td>
                            <div class="mayhen_admin_inline_actions">
                                @if (! $p->isPaid())
                                    <form method="POST" action="{{ route('admin.community.approve_payment', $p->id) }}">
                                        @csrf
                                        <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_primary mayhen_admin_btn_sm">Xác nhận {{ number_format($p->fee_amount, 0, ',', '.') }}đ</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.community.toggle_featured', $p->id) }}">
                                        @csrf
                                        <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_secondary mayhen_admin_btn_sm">{{ $p->is_featured ? 'Tắt nổi bật' : 'Ghim nổi bật' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.community.status', $p->id) }}">
                                        @csrf
                                        <input type="hidden" name="status" value="{{ $p->status === 'published' ? 'hidden' : 'published' }}">
                                        <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_secondary mayhen_admin_btn_sm">{{ $p->status === 'published' ? 'Tạm ẩn' : 'Hiện lại' }}</button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('admin.community.destroy', $p->id) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="mayhen_admin_btn mayhen_admin_btn_danger mayhen_admin_btn_sm">Xóa</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">Chưa có bài đăng đối tác nào.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mayhen_admin_pagination_wrap">
        {{ $posts->links() }}
    </div>
</div>
@endsection
