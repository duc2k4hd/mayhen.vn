@extends('staff.layouts.master')

@section('title', 'Duyệt Lời Chúc Mừng')
@section('page_title', 'Duyệt Lời Chúc')

@section('content')
    <div class="mayhen_staff_page_head">
        <div>
            <h1 class="mayhen_staff_page_title">Kiểm Duyệt Lời Chúc Mừng</h1>
            <p class="mayhen_staff_page_sub">Bật hiển thị hoặc tạm ẩn lời chúc khách gửi (không xóa dữ liệu gốc).</p>
        </div>
        <div class="mayhen_staff_page_actions">
            <a href="{{ route('staff.guest_photos.index') }}" class="mayhen_staff_btn">Duyệt Ảnh LED</a>
        </div>
    </div>

    <div class="mayhen_staff_tabs">
        <a href="{{ route('staff.wishes.index', ['status' => 'all', 'wedding_id' => $weddingId, 'q' => $q]) }}"
           class="mayhen_staff_tab {{ $status === 'all' ? 'is-active' : '' }}">Tất cả ({{ $counts['all'] }})</a>
        <a href="{{ route('staff.wishes.index', ['status' => 'pending', 'wedding_id' => $weddingId, 'q' => $q]) }}"
           class="mayhen_staff_tab {{ $status === 'pending' ? 'is-active' : '' }}">Chờ duyệt / Ẩn ({{ $counts['pending'] }})</a>
        <a href="{{ route('staff.wishes.index', ['status' => 'approved', 'wedding_id' => $weddingId, 'q' => $q]) }}"
           class="mayhen_staff_tab {{ $status === 'approved' ? 'is-active' : '' }}">Đang hiển thị ({{ $counts['approved'] }})</a>
    </div>

    <form method="GET" action="{{ route('staff.wishes.index') }}" class="mayhen_staff_filter_bar">
        <input type="search" name="q" value="{{ $q }}" class="mayhen_staff_filter_search" placeholder="Tìm tên người gửi hoặc nội dung lời chúc...">
        <select name="wedding_id" class="mayhen_staff_filter_select" aria-label="Lọc đám cưới">
            <option value="">Tất cả đám cưới</option>
            @foreach ($weddings as $w)
                <option value="{{ $w->id }}" @selected((string) $weddingId === (string) $w->id)>
                    {{ $w->groom_name }} &amp; {{ $w->bride_name }}
                </option>
            @endforeach
        </select>
        <input type="hidden" name="status" value="{{ $status }}">
        <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--primary">Lọc</button>
    </form>

    <section class="mayhen_staff_card">
        <div class="mayhen_staff_card_body">
            @if ($wishes->isEmpty())
                <div class="mayhen_staff_empty">Không có lời chúc nào khớp điều kiện lọc.</div>
            @else
                <div class="mayhen_staff_item_list">
                    @foreach ($wishes as $wish)
                        <div class="mayhen_staff_action_row">
                            <div class="mayhen_staff_action_row_main">
                                <div class="mayhen_staff_action_row_title">
                                    <span>{{ $wish->name ?: 'Quan khách' }}</span>
                                    @if ($wish->is_approved)
                                        <span class="mayhen_staff_badge mayhen_staff_badge--success">Đang hiển thị</span>
                                    @else
                                        <span class="mayhen_staff_badge mayhen_staff_badge--warning">Đang ẩn / Chờ duyệt</span>
                                    @endif
                                    @if ($wish->wedding)
                                        <span class="mayhen_staff_badge mayhen_staff_badge--muted">
                                            {{ $wish->wedding->groom_name }} &amp; {{ $wish->wedding->bride_name }}
                                        </span>
                                    @endif
                                </div>
                                <p class="mayhen_staff_action_row_sub">{{ $wish->message }}</p>
                                <div class="mayhen_staff_action_row_sub">{{ $wish->created_at?->format('d/m/Y H:i') }}</div>
                            </div>
                            <form action="{{ route('staff.wishes.toggle', $wish->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--sm {{ $wish->is_approved ? 'mayhen_staff_btn--warning' : 'mayhen_staff_btn--success' }}">
                                    {{ $wish->is_approved ? 'Tạm Ẩn' : 'Duyệt Hiện' }}
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
        @if ($wishes->hasPages())
            <div class="mayhen_staff_pagination">
                {{ $wishes->links() }}
            </div>
        @endif
    </section>
@endsection
