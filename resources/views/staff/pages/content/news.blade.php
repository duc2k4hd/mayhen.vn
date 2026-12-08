@extends('staff.layouts.master')

@section('title', 'Biên Tập Tin Tức')
@section('page_title', 'Tin Tức')

@section('content')
    <div class="mayhen_staff_page_head">
        <div>
            <h1 class="mayhen_staff_page_title">Tin Tức &amp; Thông Báo Mây Hẹn</h1>
            <p class="mayhen_staff_page_sub">
                {{ $canPublish ? 'Có quyền đăng xuất bản trực tiếp hoặc lưu nháp.' : 'Tin tạo mới lưu ở dạng Bản nháp chờ Quản lý phê duyệt.' }}
            </p>
        </div>
    </div>

    @if ($canEdit)
        <details class="mayhen_staff_card">
            <summary class="mayhen_staff_card_head mayhen_staff_summary_toggle">
                <span class="mayhen_staff_card_title">+ Soạn Tin Tức Mới</span>
                <span class="mayhen_staff_badge mayhen_staff_badge--primary">{{ $canPublish ? 'Nháp / Xuất bản' : 'Lưu Bản Nháp' }}</span>
            </summary>
            <div class="mayhen_staff_card_body">
                <form action="{{ route('staff.news.store') }}" method="POST" class="mayhen_staff_form_stack">
                    @csrf
                    <div class="mayhen_staff_grid_2">
                        <div class="mayhen_staff_field">
                            <label for="news_title">Tiêu đề tin tức *</label>
                            <input type="text" id="news_title" name="title" value="{{ old('title') }}" required>
                        </div>
                        <div class="mayhen_staff_field">
                            <label for="news_category">Nhãn chuyên mục</label>
                            <select id="news_category" name="category_label">
                                @foreach ($categoryLabels as $label)
                                    <option value="{{ $label }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mayhen_staff_field">
                        <label for="news_summary">Tóm tắt ngắn</label>
                        <input type="text" id="news_summary" name="summary" value="{{ old('summary') }}">
                    </div>
                    <div class="mayhen_staff_field">
                        <label for="news_content">Nội dung tin tức *</label>
                        <textarea id="news_content" name="content" rows="5" required>{{ old('content') }}</textarea>
                    </div>
                    @if ($canPublish)
                        <div class="mayhen_staff_field">
                            <label for="news_status">Trạng thái</label>
                            <select id="news_status" name="status">
                                <option value="draft">Lưu nháp</option>
                                <option value="published">Xuất bản ngay</option>
                            </select>
                        </div>
                    @endif
                    <div>
                        <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--primary">Lưu Tin Tức</button>
                    </div>
                </form>
            </div>
        </details>
    @endif

    <div class="mayhen_staff_tabs">
        <a href="{{ route('staff.news.index', ['status' => 'all']) }}" class="mayhen_staff_tab {{ $status === 'all' ? 'is-active' : '' }}">Tất cả ({{ $counts['all'] }})</a>
        <a href="{{ route('staff.news.index', ['status' => 'draft']) }}" class="mayhen_staff_tab {{ $status === 'draft' ? 'is-active' : '' }}">Bản nháp ({{ $counts['draft'] }})</a>
        <a href="{{ route('staff.news.index', ['status' => 'published']) }}" class="mayhen_staff_tab {{ $status === 'published' ? 'is-active' : '' }}">Đã xuất bản ({{ $counts['published'] }})</a>
    </div>

    <section class="mayhen_staff_card">
        <div class="mayhen_staff_card_body">
            @if ($posts->isEmpty())
                <div class="mayhen_staff_empty">Chưa có tin tức nào.</div>
            @else
                <div class="mayhen_staff_item_list">
                    @foreach ($posts as $post)
                        <div class="mayhen_staff_action_row">
                            <div class="mayhen_staff_action_row_main">
                                <div class="mayhen_staff_action_row_title">
                                    <span>{{ $post->title }}</span>
                                    <span class="mayhen_staff_badge mayhen_staff_badge--primary">{{ $post->category_label ?: 'Tin tức' }}</span>
                                    <span class="mayhen_staff_badge {{ $post->status === 'published' ? 'mayhen_staff_badge--success' : 'mayhen_staff_badge--warning' }}">
                                        {{ $post->status === 'published' ? 'Đã đăng' : 'Bản nháp' }}
                                    </span>
                                </div>
                                <div class="mayhen_staff_action_row_sub">
                                    {{ $post->summary ?: '—' }} &middot; {{ $post->created_at?->format('d/m/Y H:i') }}
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
        @if ($posts->hasPages())
            <div class="mayhen_staff_pagination">
                {{ $posts->links() }}
            </div>
        @endif
    </section>
@endsection
