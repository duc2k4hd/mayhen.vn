@extends('staff.layouts.master')

@section('title', 'Kiểm Duyệt Đánh Giá & Vi Phạm')
@section('page_title', 'Kiểm Duyệt')

@section('content')
    <div class="mayhen_staff_page_head">
        <div>
            <h1 class="mayhen_staff_page_title">Kiểm Duyệt Đánh Giá &amp; Báo Cáo Vi Phạm</h1>
            <p class="mayhen_staff_page_sub">Duyệt đánh giá khách hàng và xử lý báo cáo nội dung vi phạm an toàn (chỉ ẩn/từ chối, không xóa cứng).</p>
        </div>
    </div>

    <div class="mayhen_staff_tabs">
        <a href="{{ route('staff.moderation.index', ['tab' => 'reviews']) }}" class="mayhen_staff_tab {{ $tab === 'reviews' ? 'is-active' : '' }}">
            Đánh Giá Khách Hàng ({{ $counts['pending_reviews'] }} chờ duyệt)
        </a>
        <a href="{{ route('staff.moderation.index', ['tab' => 'reports']) }}" class="mayhen_staff_tab {{ $tab === 'reports' ? 'is-active' : '' }}">
            Báo Cáo Vi Phạm ({{ $counts['pending_reports'] }} chờ xử lý)
        </a>
    </div>

    @if ($tab === 'reviews')
        <section class="mayhen_staff_card">
            <div class="mayhen_staff_card_body">
                @if ($reviews->isEmpty())
                    <div class="mayhen_staff_empty">Chưa có đánh giá nào cần kiểm duyệt.</div>
                @else
                    <div class="mayhen_staff_item_list">
                        @foreach ($reviews as $review)
                            <div class="mayhen_staff_action_row">
                                <div class="mayhen_staff_action_row_main">
                                    <div class="mayhen_staff_action_row_title">
                                        <span>{{ $review->couple_name ?: ($review->user?->name ?? 'Khách hàng') }}</span>
                                        <span class="mayhen_staff_badge mayhen_staff_badge--primary">{{ $review->rating }}&#9733;</span>
                                        <span class="mayhen_staff_badge {{ $review->status === 'approved' ? 'mayhen_staff_badge--success' : ($review->status === 'pending' ? 'mayhen_staff_badge--warning' : 'mayhen_staff_badge--muted') }}">
                                            {{ $review->status }}
                                        </span>
                                    </div>
                                    @if ($review->title)
                                        <div class="mayhen_staff_action_row_sub"><strong>{{ $review->title }}</strong></div>
                                    @endif
                                    <p class="mayhen_staff_action_row_sub">{{ $review->content }}</p>
                                </div>
                                <div class="mayhen_staff_row_actions">
                                    @if ($review->status !== 'approved')
                                        <form action="{{ route('staff.moderation.review_status', $review) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="status" value="approved">
                                            <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--sm mayhen_staff_btn--success">Duyệt</button>
                                        </form>
                                    @endif
                                    @if ($review->status !== 'rejected')
                                        <form action="{{ route('staff.moderation.review_status', $review) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="status" value="rejected">
                                            <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--sm mayhen_staff_btn--warning">Ẩn / Từ chối</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
            @if ($reviews->hasPages())
                <div class="mayhen_staff_pagination">
                    {{ $reviews->links() }}
                </div>
            @endif
        </section>
    @else
        <section class="mayhen_staff_card">
            <div class="mayhen_staff_card_body">
                @if ($reports->isEmpty())
                    <div class="mayhen_staff_empty">Chưa có báo cáo vi phạm nào trong hệ thống.</div>
                @else
                    <div class="mayhen_staff_item_list">
                        @foreach ($reports as $report)
                            <div class="mayhen_staff_action_row {{ $report->isPending() ? 'mayhen_staff_action_row--urgent' : '' }}">
                                <div class="mayhen_staff_action_row_main">
                                    <div class="mayhen_staff_action_row_title">
                                        <span>Báo cáo #{{ $report->id }} &middot; {{ $report->reason }}</span>
                                        <span class="mayhen_staff_badge {{ $report->isPending() ? 'mayhen_staff_badge--danger' : 'mayhen_staff_badge--success' }}">
                                            {{ $report->status }}
                                        </span>
                                    </div>
                                    <p class="mayhen_staff_action_row_sub">{{ $report->details ?: 'Không có mô tả thêm.' }}</p>
                                    <div class="mayhen_staff_action_row_sub">
                                        Người báo: {{ $report->reporter_name ?: 'Ẩn danh' }}
                                        @if ($report->wedding)
                                            &middot; Tiệc: {{ $report->wedding->groom_name }} &amp; {{ $report->wedding->bride_name }}
                                        @endif
                                    </div>
                                </div>
                                @if ($report->isPending())
                                    <div class="mayhen_staff_row_actions">
                                        <form action="{{ route('staff.moderation.report_resolve', $report) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="status" value="hidden">
                                            <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--sm mayhen_staff_btn--danger-soft">Ẩn Nội Dung</button>
                                        </form>
                                        <form action="{{ route('staff.moderation.report_resolve', $report) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="status" value="dismissed">
                                            <button type="submit" class="mayhen_staff_btn mayhen_staff_btn--sm">Bỏ Qua</button>
                                        </form>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
            @if ($reports->hasPages())
                <div class="mayhen_staff_pagination">
                    {{ $reports->links() }}
                </div>
            @endif
        </section>
    @endif
@endsection
