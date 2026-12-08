@extends('staff.layouts.master')

@section('title', 'Duyệt Ảnh Khách LED')
@section('page_title', 'Ảnh Khách LED')

@section('content')
    <div class="mayhen_staff_page_head">
        <div>
            <h1 class="mayhen_staff_page_title">Kiểm Duyệt Ảnh Khách Mời / Màn Hình LED</h1>
            <p class="mayhen_staff_page_sub">Chạm nhanh để duyệt chiếu lên tường ảnh hoặc tạm ẩn ảnh chưa phù hợp.</p>
        </div>
        <div class="mayhen_staff_page_actions">
            <a href="{{ route('staff.wishes.index') }}" class="mayhen_staff_btn">Duyệt Lời Chúc</a>
        </div>
    </div>

    <div class="mayhen_staff_tabs">
        <a href="{{ route('staff.guest_photos.index', ['status' => 'all', 'wedding_id' => $weddingId]) }}"
           class="mayhen_staff_tab {{ $status === 'all' ? 'is-active' : '' }}">Tất cả ({{ $counts['all'] }})</a>
        <a href="{{ route('staff.guest_photos.index', ['status' => 'pending', 'wedding_id' => $weddingId]) }}"
           class="mayhen_staff_tab {{ $status === 'pending' ? 'is-active' : '' }}">Chờ duyệt ({{ $counts['pending'] }})</a>
        <a href="{{ route('staff.guest_photos.index', ['status' => 'approved', 'wedding_id' => $weddingId]) }}"
           class="mayhen_staff_tab {{ $status === 'approved' ? 'is-active' : '' }}">Đang chiếu LED ({{ $counts['approved'] }})</a>
    </div>

    <form method="GET" action="{{ route('staff.guest_photos.index') }}" class="mayhen_staff_filter_bar">
        <select name="wedding_id" class="mayhen_staff_filter_search" aria-label="Lọc theo đám cưới">
            <option value="">Tất cả đám cưới</option>
            @foreach ($weddings as $w)
                <option value="{{ $w->id }}" @selected((string) $weddingId === (string) $w->id)>
                    {{ $w->groom_name }} &amp; {{ $w->bride_name }}
                </option>
            @endforeach
        </select>
        <input type="hidden" name="status" value="{{ $status }}">
        <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--primary">Lọc Ảnh</button>
    </form>

    <section class="mayhen_staff_card">
        <div class="mayhen_staff_card_body">
            @if ($photos->isEmpty())
                <div class="mayhen_staff_empty">Chưa có ảnh khách mời nào trong bộ lọc này.</div>
            @else
                <div class="mayhen_staff_photo_grid">
                    @foreach ($photos as $photo)
                        <article class="mayhen_staff_photo_card">
                            <img src="{{ $photo->photo_url }}" alt="{{ $photo->caption ?: 'Ảnh khách mời' }}" class="mayhen_staff_photo_thumb" loading="lazy">
                            <div class="mayhen_staff_photo_meta">
                                <strong>{{ $photo->uploader_name ?: 'Quan khách' }}</strong>
                                @if ($photo->wedding)
                                    <span class="mayhen_staff_action_row_sub">{{ $photo->wedding->groom_name }} &amp; {{ $photo->wedding->bride_name }}</span>
                                @endif
                                @if ($photo->caption)
                                    <span class="mayhen_staff_action_row_sub">{{ $photo->caption }}</span>
                                @endif
                                <span class="mayhen_staff_badge {{ $photo->is_approved ? 'mayhen_staff_badge--success' : 'mayhen_staff_badge--warning' }}">
                                    {{ $photo->is_approved ? 'Đang chiếu' : 'Chờ duyệt' }}
                                </span>
                                <form action="{{ route('staff.guest_photos.toggle', $photo->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--sm {{ $photo->is_approved ? 'mayhen_staff_btn--warning' : 'mayhen_staff_btn--success' }} mayhen_staff_btn--full">
                                        {{ $photo->is_approved ? 'Tạm Ẩn' : 'Duyệt LED' }}
                                    </button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
        @if ($photos->hasPages())
            <div class="mayhen_staff_pagination">
                {{ $photos->links() }}
            </div>
        @endif
    </section>
@endsection
