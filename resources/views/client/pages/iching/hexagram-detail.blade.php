@extends('client.layouts.master')

@php
    $brandName = \App\Models\PlatformSetting::getBrandName();
    $hexNoPadded = sprintf('%02d', (int) $hexagram['no']);
    $hexUrl = route('iching.hexagram_detail', ['slug' => $hexagram['slug']]);
    $bits = str_pad((string) ($hexagram['code'] ?? '111111'), 6, '1');
    $upperTri = $hexagram['upper_trigram'] ?? null;
    $lowerTri = $hexagram['lower_trigram'] ?? null;
@endphp

@section('title', 'Quẻ ' . $hexagram['name'] . ' (Quẻ Số ' . $hexNoPadded . ' Kinh Dịch), Quái Từ & Ý Nghĩa | ' . $brandName)
@section('meta_description', 'Luận giải chi tiết Quẻ ' . $hexagram['name'] . ' (' . $hexagram['hanzi'] . ' - số ' . $hexNoPadded . '/64 Kinh Dịch): ' . $hexagram['meaning_short'] . '. Xem Quái từ, Tượng truyện, Tình duyên, Sự nghiệp, Tài lộc và Gia đạo.')
@section('canonical', $hexUrl)
@section('robots', 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1')

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/seo-hub.css') }}">
@endpush

@push('schema')
<script type="application/ld+json">
{!! json_encode([
    '@' . 'context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Trang chủ', 'item' => route('home')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Gieo Quẻ Kinh Dịch', 'item' => route('iching.index')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => '64 Quẻ Kinh Dịch', 'item' => route('iching.library')],
                ['@type' => 'ListItem', 'position' => 4, 'name' => 'Quẻ ' . $hexagram['name'], 'item' => $hexUrl],
            ],
        ],
        [
            '@type' => 'Article',
            'headline' => 'Quẻ ' . $hexagram['name'] . ' (' . $hexagram['hanzi'] . ') — Quẻ Số ' . $hexNoPadded . ' Kinh Dịch',
            'description' => $hexagram['summary'] ?? $hexagram['meaning_short'],
            'mainEntityOfPage' => $hexUrl,
            'inLanguage' => 'vi-VN',
            'publisher' => [
                '@type' => 'Organization',
                'name' => $brandName,
                'url' => route('home'),
            ],
        ],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
</script>
@endpush

@section('content')
<div class="mayhen_seo_page">
    <section class="mayhen_seo_hero mayhen_seo_hero--emerald">
        <div class="mayhen_seo_container">
            <nav class="mayhen_seo_breadcrumb mayhen_seo_breadcrumb--light" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Trang chủ</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('iching.index') }}">Gieo Quẻ Kinh Dịch</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('iching.library') }}">64 Quẻ</a>
                <span aria-hidden="true">/</span>
                <span>Quẻ {{ $hexagram['name'] }}</span>
            </nav>

            <div class="mayhen_seo_hero_grid">
                <div>
                    <p class="mayhen_seo_kicker">✦ Quẻ Số {{ $hexNoPadded }} / 64 · Kinh Dịch (Chu Dịch)</p>
                    <h1 class="mayhen_seo_h1">Quẻ {{ $hexagram['name'] }} ({{ $hexagram['hanzi'] }})</h1>
                    <p class="mayhen_seo_lead">
                        <strong>Ý nghĩa cốt lõi:</strong> {{ $hexagram['meaning_short'] }}.
                        @if ($upperTri && $lowerTri)
                            Cấu trúc gồm Thượng quái <strong>{{ $upperTri['name'] }} ({{ $upperTri['nature'] }} · hành {{ $upperTri['element'] }})</strong> đặt trên Hạ quái <strong>{{ $lowerTri['name'] }} ({{ $lowerTri['nature'] }} · hành {{ $lowerTri['element'] }})</strong>.
                        @endif
                    </p>
                    <div class="mayhen_seo_actions">
                        <a href="{{ route('iching.index') }}" class="mayhen_seo_btn mayhen_seo_btn--gold">Gieo Quẻ Cho Câu Hỏi Của Bạn</a>
                        <a href="{{ route('iching.library') }}" class="mayhen_seo_btn mayhen_seo_btn--ghost-light">Về Kho 64 Quẻ</a>
                    </div>
                </div>

                <aside class="mayhen_seo_hex_visual_box" aria-label="Hình 6 hào quẻ {{ $hexagram['name'] }}">
                    <svg class="mayhen_seo_hex_svg mayhen_seo_hex_svg--lg" viewBox="0 0 160 132" fill="none" role="img" aria-label="Hình 6 hào Quẻ {{ $hexagram['name'] }}">
                        @for ($lineIdx = 5; $lineIdx >= 0; $lineIdx--)
                            @php
                                $yPos = (5 - $lineIdx) * 22 + 5;
                                $isYang = ($bits[$lineIdx] ?? '1') === '1';
                            @endphp
                            @if ($isYang)
                                <rect x="8" y="{{ $yPos }}" width="144" height="11" rx="5" fill="#F3D79E" />
                            @else
                                <rect x="8" y="{{ $yPos }}" width="62" height="11" rx="5" fill="#D8B26E" />
                                <rect x="90" y="{{ $yPos }}" width="62" height="11" rx="5" fill="#D8B26E" />
                            @endif
                        @endfor
                    </svg>
                    <div class="mayhen_seo_hex_trigrams">
                        @if ($upperTri)
                            <span>Thượng: {{ $upperTri['symbol'] }} {{ $upperTri['name'] }} ({{ $upperTri['element'] }})</span>
                        @endif
                        @if ($lowerTri)
                            <span>Hạ: {{ $lowerTri['symbol'] }} {{ $lowerTri['name'] }} ({{ $lowerTri['element'] }})</span>
                        @endif
                    </div>
                </aside>
            </div>
        </div>
    </section>

    <section class="mayhen_seo_section">
        <div class="mayhen_seo_container">
            <div class="mayhen_seo_quote_box">
                <div class="mayhen_seo_quote_label">Quái Từ (Thoán Từ)</div>
                <p class="mayhen_seo_quote_text">{{ $hexagram['judgment'] }}</p>
            </div>

            <div class="mayhen_seo_quote_box">
                <div class="mayhen_seo_quote_label">Đại Tượng Truyện</div>
                <p class="mayhen_seo_quote_text">{{ $hexagram['image'] }}</p>
            </div>

            <article class="mayhen_seo_card" style="margin-bottom: 24px;">
                <span class="mayhen_seo_card_badge mayhen_seo_card_badge--green">Tổng Quan Quẻ {{ $hexagram['name'] }}</span>
                <h2 class="mayhen_seo_h2">Giải Nghĩa Tổng Quan &amp; Lời Khuyên Hành Động</h2>
                <p class="mayhen_seo_card_desc">{{ $hexagram['summary'] }}</p>
                <p class="mayhen_seo_card_desc"><strong>Lời khuyên thực hành:</strong> {{ $hexagram['advice'] }}</p>
            </article>

            <div class="mayhen_seo_detail_grid">
                <article class="mayhen_seo_card">
                    <span class="mayhen_seo_card_badge mayhen_seo_card_badge--crimson">Tình Duyên &amp; Hôn Nhân</span>
                    <h3 class="mayhen_seo_card_title">Ứng Dụng Về Tình Cảm &amp; Cưới Hỏi</h3>
                    <p class="mayhen_seo_card_desc">{{ $hexagram['love'] }}</p>
                </article>
                <article class="mayhen_seo_card">
                    <span class="mayhen_seo_card_badge">Công Danh &amp; Sự Nghiệp</span>
                    <h3 class="mayhen_seo_card_title">Định Hướng Công Việc &amp; Hợp Tác</h3>
                    <p class="mayhen_seo_card_desc">{{ $hexagram['career'] }}</p>
                </article>
                <article class="mayhen_seo_card">
                    <span class="mayhen_seo_card_badge mayhen_seo_card_badge--green">Tài Lộc &amp; Kinh Doanh</span>
                    <h3 class="mayhen_seo_card_title">Quản Trị Tài Chính &amp; Đầu Tư</h3>
                    <p class="mayhen_seo_card_desc">{{ $hexagram['wealth'] }}</p>
                </article>
                <article class="mayhen_seo_card">
                    <span class="mayhen_seo_card_badge">Gia Đạo &amp; Bình An</span>
                    <h3 class="mayhen_seo_card_title">Hòa Khí Gia Đình &amp; Đời Sống</h3>
                    <p class="mayhen_seo_card_desc">{{ $hexagram['family'] }}</p>
                </article>
            </div>
        </div>
    </section>

    @if (! empty($related))
    <section class="mayhen_seo_section">
        <div class="mayhen_seo_container">
            <div class="mayhen_seo_section_head">
                <h2 class="mayhen_seo_h2">Mối Liên Hệ Dịch Lý Của Quẻ {{ $hexagram['name'] }}</h2>
                <p class="mayhen_seo_section_desc">Khám phá Quẻ Hỗ, Quẻ Thác và Quẻ Tông để nhìn đa chiều diễn biến của sự việc.</p>
            </div>
            <div class="mayhen_seo_grid_3">
                @foreach ($related as $relItem)
                    <a href="{{ route('iching.hexagram_detail', ['slug' => $relItem['slug']]) }}" class="mayhen_seo_hex_card">
                        <span class="mayhen_seo_card_badge">{{ $relItem['relation_label'] }}</span>
                        <h3 class="mayhen_seo_card_title">Quẻ #{{ sprintf('%02d', (int) $relItem['no']) }}: {{ $relItem['name'] }} ({{ $relItem['hanzi'] }})</h3>
                        <p class="mayhen_seo_card_desc">{{ $relItem['meaning_short'] }}</p>
                        <span class="mayhen_seo_link_primary">Xem chi tiết &rarr;</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    <section class="mayhen_seo_section">
        <div class="mayhen_seo_container">
            <nav class="mayhen_seo_pager" aria-label="Điều hướng quẻ liền kề">
                @if ($prevHex)
                    <a href="{{ route('iching.hexagram_detail', ['slug' => $prevHex['slug']]) }}" class="mayhen_seo_pager_link">
                        <span class="mayhen_seo_pager_label">&larr; Quẻ trước</span>
                        <strong>Quẻ #{{ sprintf('%02d', (int) $prevHex['no']) }}: {{ $prevHex['name'] }} ({{ $prevHex['hanzi'] }})</strong>
                    </a>
                @endif
                @if ($nextHex)
                    <a href="{{ route('iching.hexagram_detail', ['slug' => $nextHex['slug']]) }}" class="mayhen_seo_pager_link mayhen_seo_pager_link--next">
                        <span class="mayhen_seo_pager_label">Quẻ tiếp theo &rarr;</span>
                        <strong>Quẻ #{{ sprintf('%02d', (int) $nextHex['no']) }}: {{ $nextHex['name'] }} ({{ $nextHex['hanzi'] }})</strong>
                    </a>
                @endif
            </nav>
        </div>
    </section>
</div>
@endsection
