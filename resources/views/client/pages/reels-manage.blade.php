@extends('client.layouts.community')

@php
    $isMine = $mode === 'my_reels';
@endphp

@section('title', $isMine ? 'Reels Của Tôi, Khoảnh Khắc Cưới Mây Hẹn' : 'Reels Đã Lưu, Khoảnh Khắc Cưới Mây Hẹn')
@section('robots', 'noindex, nofollow')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/reels.css') }}">
@endpush

@section('content')
<div class="mayhen_community_page" id="mayhenReelsManage">
    <div class="mayhen_community_manage_shell">
        <a href="{{ route('reels.index') }}" class="mayhen_community_back_link">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 12H5"/><path d="M12 19l-7-7 7-7"/></svg>
            <span>Quay lại Reels</span>
        </a>

        <div class="mayhen_community_manage_head">
            <div>
                <h1 class="mayhen_community_manage_h1">{{ $isMine ? 'Reels Của Tôi' : 'Reels Đã Lưu' }}</h1>
                <p class="mayhen_community_rail_muted">{{ $isMine ? ($reelQuota['video_quota_label'] ?? '') : 'Những khoảnh khắc ảnh và video cưới bạn đã đánh dấu lưu lại.' }}</p>
            </div>
            <a href="{{ route('reels.index') }}" class="mayhen_community_primary_btn mayhen_community_btn_sm">Khám phá Reels</a>
        </div>

        @if (! empty($reels))
            <div class="mayhen_reels_manage_grid">
                @foreach ($reels as $item)
                    <a href="{{ $item['url'] }}" class="mayhen_reels_grid_card">
                        @if (! empty($item['poster_url']))
                            <img src="{{ $item['poster_url'] }}" alt="{{ $item['title'] }}" loading="lazy">
                        @elseif (! empty($item['video_url']))
                            <video src="{{ $item['video_url'] }}" muted playsinline preload="metadata"></video>
                        @endif
                        <span class="mayhen_reels_grid_scrim" aria-hidden="true"></span>
                        <span class="mayhen_reels_grid_badge">
                            {{ $item['media_type'] === 'video' ? ('Video ' . ($item['duration_label'] ?? '')) : (count($item['photos'] ?? []) . ' ảnh') }}
                        </span>
                        <div class="mayhen_reels_grid_info">
                            <strong>{{ $item['title'] }}</strong>
                            <span>{{ number_format((int) ($item['stats']['views'] ?? 0)) }} lượt xem &middot; {{ number_format((int) ($item['stats']['likes'] ?? 0)) }} thích</span>
                        </div>
                    </a>
                @endforeach
            </div>
        @else
            <div class="mayhen_community_empty_state">
                <h2 class="mayhen_community_empty_title">{{ $isMine ? 'Bạn chưa đăng khoảnh khắc nào' : 'Chưa có Reel nào được lưu' }}</h2>
                <p class="mayhen_community_empty_sub">Ghé trang Reels để ngắm và chia sẻ những tấm ảnh cưới, thước phim ngắn tuyệt đẹp.</p>
                <a href="{{ route('reels.index') }}" class="mayhen_community_primary_btn">Mở trang Reels</a>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
    <script type="module" src="{{ asset_v('assets/client/js/pages/reels.js') }}"></script>
@endpush
