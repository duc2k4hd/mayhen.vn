@extends('client.layouts.master')

@php
    $brandName = \App\Models\PlatformSetting::getBrandName();
    $activeTrigramLabel = $selectedTrigram !== '' && isset($trigrams[$selectedTrigram])
        ? ' — Quái ' . $trigrams[$selectedTrigram]['name'] . ' (' . $trigrams[$selectedTrigram]['nature'] . ')'
        : '';
@endphp

@section('title', 'Thư Viện 64 Quẻ Kinh Dịch, Ý Nghĩa Quái Từ & Ứng Dụng Đời Sống' . $activeTrigramLabel . ' | ' . $brandName)
@section('meta_description', 'Tra cứu trọn bộ 64 Quẻ Kinh Dịch (Chu Dịch) chi tiết bằng Tiếng Việt: hình quẻ 6 hào, Quái từ, Tượng truyện, ý nghĩa tình duyên, hôn nhân, sự nghiệp, tài lộc, gia đạo và lời khuyên hành động.')
@section('canonical', route('iching.library'))
@if ($selectedTrigram !== '')
    @section('robots', 'noindex, follow')
@endif

@push('styles')
    <link rel="stylesheet" href="{{ asset_v('assets/client/css/pages/seo-hub.css') }}">
@endpush

@push('schema')
@if ($selectedTrigram === '')
<script type="application/ld+json">
{!! json_encode([
    '@' . 'context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Trang chủ', 'item' => route('home')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Gieo Quẻ Kinh Dịch', 'item' => route('iching.index')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => 'Thư Viện 64 Quẻ Kinh Dịch', 'item' => route('iching.library')],
            ],
        ],
        [
            '@type' => 'CollectionPage',
            'name' => 'Thư Viện 64 Quẻ Kinh Dịch (Chu Dịch)',
            'url' => route('iching.library'),
            'inLanguage' => 'vi-VN',
            'description' => 'Bách khoa tra cứu đầy đủ 64 Quẻ Kinh Dịch theo cổ thư Chu Dịch với diễn giải nhân văn, hiện đại cho người Việt.',
        ],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
</script>
@endif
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
                <span>Thư viện 64 Quẻ</span>
            </nav>

            <p class="mayhen_seo_kicker">✦ Mây Hẹn Dịch Tâm · Chu Dịch Bách Khoa</p>
            <h1 class="mayhen_seo_h1">Thư Viện 64 Quẻ Kinh Dịch &amp; Luận Giải Chi Tiết</h1>
            <p class="mayhen_seo_lead">
                Tra cứu đầy đủ {{ $allCount }} Quẻ Kinh Dịch từ Thuần Càn (#01) đến Hỏa Thủy Vị Tế (#64): cấu trúc 6 hào Thượng – Hạ Quái, Quái từ cổ thư, Tượng truyện, góc nhìn Tình duyên – Hôn nhân, Công danh, Tài lộc và Gia đạo.
            </p>
            <div class="mayhen_seo_actions">
                <a href="{{ route('iching.index') }}" class="mayhen_seo_btn mayhen_seo_btn--gold">Gieo Quẻ 3 Đồng Xu Miễn Phí</a>
                <a href="{{ route('docs.show', ['category' => 'services-and-ai', 'slug' => 'CLI-SVC-007']) }}" class="mayhen_seo_btn mayhen_seo_btn--ghost-light">Hướng Dẫn Gieo Quẻ</a>
            </div>
        </div>
    </section>

    <section class="mayhen_seo_section">
        <div class="mayhen_seo_container">
            <div class="mayhen_seo_section_head">
                <h2 class="mayhen_seo_h2">Lọc Theo Bát Quái (Thượng Quái hoặc Hạ Quái)</h2>
                <p class="mayhen_seo_section_desc">Chọn một trong 8 quái Tiên Thiên để xem nhanh các quẻ liên quan hoặc xem trọn bộ 64 quẻ.</p>
            </div>

            <div class="mayhen_seo_filter_bar">
                <a href="{{ route('iching.library') }}" class="mayhen_seo_filter_pill {{ $selectedTrigram === '' ? 'mayhen_seo_filter_pill--active' : '' }}">
                    Tất cả ({{ $allCount }})
                </a>
                @foreach ($trigrams as $triKey => $tri)
                    <a href="{{ route('iching.library', ['quai' => $triKey]) }}" class="mayhen_seo_filter_pill {{ $selectedTrigram === $triKey ? 'mayhen_seo_filter_pill--active' : '' }}">
                        <span>{{ $tri['symbol'] }}</span>
                        <span>{{ $tri['name'] }} ({{ $tri['nature'] }} · {{ $tri['element'] }})</span>
                    </a>
                @endforeach
            </div>

            <div class="mayhen_seo_grid_4">
                @foreach ($hexagrams as $hex)
                    @php
                        $bits = str_pad((string) ($hex['code'] ?? '111111'), 6, '1');
                    @endphp
                    <a href="{{ route('iching.hexagram_detail', ['slug' => $hex['slug']]) }}" class="mayhen_seo_hex_card">
                        <div class="mayhen_seo_hex_head">
                            <div>
                                <div class="mayhen_seo_hex_no">QUẺ #{{ sprintf('%02d', (int) $hex['no']) }}</div>
                                <h3 class="mayhen_seo_card_title">{{ $hex['name'] }}</h3>
                            </div>
                            <span class="mayhen_seo_hex_hanzi" lang="zh">{{ $hex['hanzi'] }}</span>
                        </div>

                        <svg class="mayhen_seo_hex_svg" viewBox="0 0 80 66" fill="none" aria-hidden="true">
                            @for ($lineIdx = 5; $lineIdx >= 0; $lineIdx--)
                                @php
                                    $yPos = (5 - $lineIdx) * 11 + 3;
                                    $isYang = ($bits[$lineIdx] ?? '1') === '1';
                                @endphp
                                @if ($isYang)
                                    <rect x="4" y="{{ $yPos }}" width="72" height="5.5" rx="2.5" fill="#1E4D3B" />
                                @else
                                    <rect x="4" y="{{ $yPos }}" width="31" height="5.5" rx="2.5" fill="#8C6A32" />
                                    <rect x="45" y="{{ $yPos }}" width="31" height="5.5" rx="2.5" fill="#8C6A32" />
                                @endif
                            @endfor
                        </svg>

                        <p class="mayhen_seo_card_desc">{{ $hex['meaning_short'] }}</p>

                        <div class="mayhen_seo_card_links">
                            <span class="mayhen_seo_link_primary">Xem chi tiết &rarr;</span>
                            @if (! empty($hex['upper_trigram']) && ! empty($hex['lower_trigram']))
                                <span class="mayhen_seo_link_muted">{{ $hex['upper_trigram']['name'] }}/{{ $hex['lower_trigram']['name'] }}</span>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
</div>
@endsection
