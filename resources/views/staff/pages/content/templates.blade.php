@extends('staff.layouts.master')

@section('title', 'Kho Mẫu Thiệp Cưới')
@section('page_title', 'Mẫu Thiệp')

@section('content')
    <div class="mayhen_staff_page_head">
        <div>
            <h1 class="mayhen_staff_page_title">Kho Mẫu Thiệp Cưới Mây Hẹn</h1>
            <p class="mayhen_staff_page_sub">Kiểm tra giao diện thực tế, phiên bản mẫu và bật/tắt hiển thị theo phân quyền (không xóa cứng mẫu).</p>
        </div>
    </div>

    <div class="mayhen_staff_tabs">
        <a href="{{ route('staff.templates.index', ['status' => 'all', 'q' => $q]) }}" class="mayhen_staff_tab {{ $status === 'all' ? 'is-active' : '' }}">Tất cả ({{ $counts['all'] }})</a>
        <a href="{{ route('staff.templates.index', ['status' => 'active', 'q' => $q]) }}" class="mayhen_staff_tab {{ $status === 'active' ? 'is-active' : '' }}">Đang bật ({{ $counts['active'] }})</a>
        <a href="{{ route('staff.templates.index', ['status' => 'inactive', 'q' => $q]) }}" class="mayhen_staff_tab {{ $status === 'inactive' ? 'is-active' : '' }}">Đang ẩn ({{ $counts['inactive'] }})</a>
    </div>

    <form method="GET" action="{{ route('staff.templates.index') }}" class="mayhen_staff_filter_bar">
        <input type="search" name="q" value="{{ $q }}" class="mayhen_staff_filter_search" placeholder="Tìm tên mẫu, slug hoặc phong cách...">
        <input type="hidden" name="status" value="{{ $status }}">
        <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--primary">Tìm</button>
    </form>

    <section class="mayhen_staff_card">
        <div class="mayhen_staff_card_body">
            @if ($templates->isEmpty())
                <div class="mayhen_staff_empty">Không có mẫu thiệp nào khớp từ khóa tìm kiếm.</div>
            @else
                <div class="mayhen_staff_item_list">
                    @foreach ($templates as $tpl)
                        <div class="mayhen_staff_action_row">
                            <div class="mayhen_staff_action_row_main">
                                <div class="mayhen_staff_action_row_title">
                                    <span>{{ $tpl->name }}</span>
                                    <span class="mayhen_staff_badge {{ $tpl->is_active ? 'mayhen_staff_badge--success' : 'mayhen_staff_badge--muted' }}">
                                        {{ $tpl->is_active ? 'Đang bật' : 'Đang ẩn' }}
                                    </span>
                                    @if ($tpl->category)
                                        <span class="mayhen_staff_badge mayhen_staff_badge--primary">{{ $tpl->category }}</span>
                                    @endif
                                </div>
                                <div class="mayhen_staff_action_row_sub">
                                    Slug: <strong>{{ $tpl->slug }}</strong>
                                    &middot; Đang dùng: {{ $tpl->invitations_count }} thiệp
                                    @if ($tpl->current_version)
                                        &middot; Phiên bản: {{ $tpl->current_version }}
                                    @endif
                                </div>
                            </div>
                            <div class="mayhen_staff_row_actions">
                                <a href="{{ url('/mau-thiep/'.$tpl->slug) }}" target="_blank" rel="noopener" class="mayhen_staff_btn mayhen_staff_btn--sm">
                                    Xem Mẫu &nearr;
                                </a>
                                @if ($canPublish)
                                    <form action="{{ route('staff.templates.toggle', $tpl->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--sm {{ $tpl->is_active ? 'mayhen_staff_btn--warning' : 'mayhen_staff_btn--success' }}">
                                            {{ $tpl->is_active ? 'Tạm Ẩn' : 'Bật Hiển Thị' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
        @if ($templates->hasPages())
            <div class="mayhen_staff_pagination">
                {{ $templates->links() }}
            </div>
        @endif
    </section>
@endsection
