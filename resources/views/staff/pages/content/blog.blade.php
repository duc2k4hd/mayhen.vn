@extends('staff.layouts.master')

@section('title', 'Biên Tập Blog Cẩm Nang')
@section('page_title', 'Blog Cẩm Nang')

@section('content')
    <div class="mayhen_staff_page_head">
        <div>
            <h1 class="mayhen_staff_page_title">Biên Tập Bài Viết Blog Cẩm Nang Cưới</h1>
            <p class="mayhen_staff_page_sub">
                @if ($canPublish)
                    Bạn có quyền xuất bản trực tiếp hoặc lưu nháp bài viết.
                @else
                    Chế độ an toàn: Bài viết tạo mới sẽ lưu dạng <strong>Bản nháp (Chờ duyệt)</strong> để Quản lý kiểm duyệt xuất bản.
                @endif
            </p>
        </div>
    </div>

    @if ($canEdit)
        <details class="mayhen_staff_card">
            <summary class="mayhen_staff_card_head mayhen_staff_summary_toggle">
                <span class="mayhen_staff_card_title">+ Soạn Bài Viết Blog Mới</span>
                <span class="mayhen_staff_badge mayhen_staff_badge--primary">{{ $canPublish ? 'Nháp / Xuất bản' : 'Lưu Bản Nháp' }}</span>
            </summary>
            <div class="mayhen_staff_card_body">
                <form action="{{ route('staff.blog.store') }}" method="POST" class="mayhen_staff_form_stack">
                    @csrf
                    <div class="mayhen_staff_grid_2">
                        <div class="mayhen_staff_field">
                            <label for="blog_title">Tiêu đề bài viết *</label>
                            <input type="text" id="blog_title" name="title" value="{{ old('title') }}" required placeholder="VD: Kinh nghiệm chuẩn bị lễ ăn hỏi gọn đẹp">
                        </div>
                        <div class="mayhen_staff_field">
                            <label for="blog_category">Chuyên mục</label>
                            <select id="blog_category" name="category_id">
                                <option value="">-- Chưa chọn chuyên mục --</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}" @selected(old('category_id') == $cat->id)>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mayhen_staff_field">
                        <label for="blog_summary">Tóm tắt ngắn (SAPO)</label>
                        <input type="text" id="blog_summary" name="summary" value="{{ old('summary') }}" placeholder="1-2 câu giới thiệu nội dung chính...">
                    </div>
                    <div class="mayhen_staff_field">
                        <label for="blog_content">Nội dung bài viết *</label>
                        <textarea id="blog_content" name="content" rows="6" required placeholder="Nhập nội dung bài viết...">{{ old('content') }}</textarea>
                    </div>
                    @if ($canPublish)
                        <div class="mayhen_staff_field">
                            <label for="blog_status">Trạng thái đăng</label>
                            <select id="blog_status" name="status">
                                <option value="draft">Lưu bản nháp</option>
                                <option value="published">Xuất bản ngay</option>
                            </select>
                        </div>
                    @endif
                    <div>
                        <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--primary">
                            {{ $canPublish ? 'Lưu Bài Viết' : 'Lưu Bản Nháp Chờ Duyệt' }}
                        </button>
                    </div>
                </form>
            </div>
        </details>
    @endif

    <div class="mayhen_staff_tabs">
        <a href="{{ route('staff.blog.index', ['status' => 'all', 'q' => $q]) }}" class="mayhen_staff_tab {{ $status === 'all' ? 'is-active' : '' }}">Tất cả ({{ $counts['all'] }})</a>
        <a href="{{ route('staff.blog.index', ['status' => 'draft', 'q' => $q]) }}" class="mayhen_staff_tab {{ $status === 'draft' ? 'is-active' : '' }}">Bản nháp ({{ $counts['draft'] }})</a>
        <a href="{{ route('staff.blog.index', ['status' => 'published', 'q' => $q]) }}" class="mayhen_staff_tab {{ $status === 'published' ? 'is-active' : '' }}">Đã xuất bản ({{ $counts['published'] }})</a>
    </div>

    <form method="GET" action="{{ route('staff.blog.index') }}" class="mayhen_staff_filter_bar">
        <input type="search" name="q" value="{{ $q }}" class="mayhen_staff_filter_search" placeholder="Tìm tiêu đề hoặc slug bài viết...">
        <input type="hidden" name="status" value="{{ $status }}">
        <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--primary">Tìm</button>
    </form>

    <section class="mayhen_staff_card">
        <div class="mayhen_staff_card_body">
            @if ($posts->isEmpty())
                <div class="mayhen_staff_empty">Chưa có bài viết nào trong bộ lọc này.</div>
            @else
                <div class="mayhen_staff_item_list">
                    @foreach ($posts as $post)
                        <div class="mayhen_staff_card mayhen_staff_sub_card">
                            <div class="mayhen_staff_card_head">
                                <div>
                                    <strong>{{ $post->title }}</strong>
                                    <div class="mayhen_staff_action_row_sub">
                                        {{ $post->category?->name ?? 'Chưa phân loại' }} &middot; Tác giả: {{ $post->author_name ?: 'Biên tập' }} &middot; {{ $post->updated_at?->format('d/m/Y H:i') }}
                                    </div>
                                </div>
                                <span class="mayhen_staff_badge {{ $post->status === 'published' ? 'mayhen_staff_badge--success' : 'mayhen_staff_badge--warning' }}">
                                    {{ $post->status === 'published' ? 'Đã xuất bản' : 'Bản nháp' }}
                                </span>
                            </div>
                            @if ($canEdit)
                                <div class="mayhen_staff_card_body">
                                    <form action="{{ route('staff.blog.update', $post) }}" method="POST" class="mayhen_staff_inline_update_form">
                                        @csrf
                                        <input type="text" name="title" value="{{ $post->title }}" required class="mayhen_staff_filter_search" aria-label="Tiêu đề">
                                        @if ($canPublish)
                                            <select name="status" class="mayhen_staff_select_sm" aria-label="Trạng thái">
                                                <option value="draft" @selected($post->status === 'draft')>Bản nháp</option>
                                                <option value="published" @selected($post->status === 'published')>Xuất bản</option>
                                            </select>
                                        @endif
                                        <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--sm mayhen_staff_btn--primary">Cập Nhật</button>
                                    </form>
                                </div>
                            @endif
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
