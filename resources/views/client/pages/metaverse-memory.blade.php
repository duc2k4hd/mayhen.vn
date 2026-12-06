@extends('client.layouts.master')

@php
    $groomName = $profile['groom_name'] ?? 'Chú Rể';
    $brideName = $profile['bride_name'] ?? 'Cô Dâu';
    $eventTitle = $profile['event_title'] ?? "Kỷ Niệm Đám Cưới 3D — {$groomName} & {$brideName}";
    $vnTz = $event->getVietnamTimezone();
    $canonicalWeddingDate = $event->getCanonicalWeddingDate();
@endphp

@section('page_title', 'Kỷ Niệm Đám Cưới 3D — ' . $groomName . ' & ' . $brideName)
@section('robots', 'noindex, nofollow')
@section('body_class', 'mayhen_mv_memory_body')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/metaverse-memory.css') }}">
@endpush

@section('content')
<div class="mayhen_mv_memory_wrap">
    <header class="mayhen_mv_memory_hero">
        <img
            class="mayhen_mv_memory_cover"
            src="{{ $profile['cover_photo_url'] ?? '/assets/virtual-venues/royal-crimson-marquee/v1/media/hero-couple.webp' }}"
            alt="{{ $eventTitle }}"
        >
        <div class="mayhen_mv_memory_hero_info">
            <span class="mayhen_mv_memory_pill">PHÒNG LƯU TRỮ KỶ NIỆM 3D &bull; {{ strtoupper($event->status_label) }}</span>
            <h1 class="mayhen_mv_memory_title">{{ $groomName }} &amp; {{ $brideName }}</h1>
            <p class="mayhen_mv_memory_sub">{{ $eventTitle }}</p>
            <p class="mayhen_mv_memory_meta">
                {{ $profile['venue_name'] ?? 'Cung Điện Tiệc Cưới Hoàng Gia' }} &bull;
                Ngày cưới: <strong>{{ $canonicalWeddingDate->format('d/m/Y') }}</strong> &bull;
                72h (Giờ VN): {{ $event->opens_at->copy()->setTimezone($vnTz)->format('H:i d/m') }} – {{ $event->closes_at->copy()->setTimezone($vnTz)->format('H:i d/m/Y') }}
            </p>
            <div class="mayhen_mv_memory_stats">
                <div class="mayhen_mv_memory_stat">
                    <strong>{{ number_format($totalParticipants) }}</strong>
                    <span>Khách Tham Dự 3D</span>
                </div>
                <div class="mayhen_mv_memory_stat">
                    <strong>{{ number_format($paidGifts->count()) }}</strong>
                    <span>Khoảnh Khắc Quà VIP</span>
                </div>
                <div class="mayhen_mv_memory_stat">
                    <strong>{{ number_format($wishes->count()) }}</strong>
                    <span>Lời Chúc Lưu Bút</span>
                </div>
            </div>
            <div class="mayhen_mv_memory_actions">
                @if($event->isGuestEnterable())
                    <a href="{{ $worldUrl }}" class="mayhen_mv_memory_btn mayhen_mv_memory_btn--gold">Bước Vào Không Gian 3D ↗</a>
                @endif
                <a href="{{ $invitationUrl }}" class="mayhen_mv_memory_btn mayhen_mv_memory_btn--ghost">Xem Thiệp Cưới Gốc</a>
            </div>
        </div>
    </header>

    <section class="mayhen_mv_memory_section">
        <h2 class="mayhen_mv_memory_heading">✨ Khoảnh Khắc Vinh Danh &amp; Hiệu Ứng 3D Đã Trao Tặng</h2>
        @if($paidGifts->isEmpty())
            <p class="mayhen_mv_memory_empty">Các khoảnh khắc pháo hoa, đèn trời và lời chúc LED 3D sẽ được lưu giữ trang trọng tại đây.</p>
        @else
            <div class="mayhen_mv_memory_grid">
                @foreach($paidGifts as $gift)
                    <article class="mayhen_mv_memory_card">
                        <div class="mayhen_mv_memory_card_head">
                            <strong>{{ $gift->sender_name }}</strong>
                            <span>{{ $gift->paid_at?->copy()->setTimezone($vnTz)->format('H:i d/m/Y') }}</span>
                        </div>
                        <span class="mayhen_mv_memory_tag">{{ strtoupper(str_replace('_', ' ', $gift->gift_type)) }}</span>
                        @if($gift->wish_message)
                            <p class="mayhen_mv_memory_quote">“{{ $gift->wish_message }}”</p>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <section class="mayhen_mv_memory_section">
        <h2 class="mayhen_mv_memory_heading">💌 Sổ Lưu Bút Kỷ Niệm Từ Khách Mời</h2>
        @if($wishes->isEmpty())
            <p class="mayhen_mv_memory_empty">Chưa có lời chúc nào được ghi nhận.</p>
        @else
            <div class="mayhen_mv_memory_grid">
                @foreach($wishes as $w)
                    <article class="mayhen_mv_memory_card">
                        <div class="mayhen_mv_memory_card_head">
                            <strong>{{ $w->guest_name }}</strong>
                            <span>{{ $w->created_at?->copy()->setTimezone($vnTz)->format('H:i d/m/Y') }}</span>
                        </div>
                        <p class="mayhen_mv_memory_quote">{{ $w->message }}</p>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection
