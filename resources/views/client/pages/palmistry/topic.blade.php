@extends('client.layouts.master')

@section('title', $topic['title'])
@section('meta_description', $topic['meta_description'])
@section('canonical', route('palmistry.topic', ['slug' => $topic['slug']]))

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/client/css/pages/palmistry.css') }}?v={{ file_exists(public_path('assets/client/css/pages/palmistry.css')) ? filemtime(public_path('assets/client/css/pages/palmistry.css')) : 1 }}">
@endpush

@push('structured_data')
    @php
        $topicSchemas = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'Article',
                'headline' => $topic['h1'],
                'description' => $topic['meta_description'],
                'mainEntityOfPage' => route('palmistry.topic', ['slug' => $topic['slug']]),
                'inLanguage' => 'vi-VN',
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Trang chủ', 'item' => route('home')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Xem Chỉ Tay Online', 'item' => route('palmistry.index')],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $topic['h1'], 'item' => route('palmistry.topic', ['slug' => $topic['slug']])],
                ],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($topicSchemas, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
@php
    $focus = (string) ($topic['diagram_focus'] ?? 'ALL');
    $opLife = in_array($focus, ['ALL', 'LIFE_LINE', 'LETTER_M'], true) ? '1' : '0.25';
    $opHead = in_array($focus, ['ALL', 'HEAD_LINE', 'LETTER_M', 'LETTER_X'], true) ? '1' : '0.25';
    $opHeart = in_array($focus, ['ALL', 'HEART_LINE', 'LETTER_M', 'LETTER_X', 'RELATIONSHIP_LINE'], true) ? '1' : '0.25';
    $opFate = in_array($focus, ['ALL', 'FATE_LINE', 'LETTER_M'], true) ? '1' : '0.25';
@endphp

<div class="mayhen_palmistry_page mayhen_palmistry_page--topic">
    {{-- Luxury Emerald Topic Hero --}}
    <section class="mayhen_palmistry_hero mayhen_palmistry_hero--topic">
        <div class="mayhen_palmistry_container">
            <nav class="mayhen_palmistry_breadcrumb mayhen_palmistry_breadcrumb--light" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Trang chủ</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('palmistry.index') }}">Xem Chỉ Tay Online</a>
                <span aria-hidden="true">/</span>
                <span>{{ $topic['h1'] }}</span>
            </nav>

            <div class="mayhen_palmistry_hero_grid">
                <div>
                    <p class="mayhen_palmistry_kicker mayhen_palmistry_kicker--gold">{{ $topic['kicker'] ?? 'Thư Viện Dấu Ấn Bàn Tay · Mây Hẹn' }}</p>
                    <h1 class="mayhen_palmistry_h1">{{ $topic['h1'] }}</h1>
                    <p class="mayhen_palmistry_lead">{{ $topic['intro'] }}</p>

                    <div class="mayhen_palmistry_topic_meta_row">
                        <span class="mayhen_palmistry_stat_pill">{{ $topic['reading_time'] ?? '5 phút đọc' }}</span>
                        <span class="mayhen_palmistry_stat_pill">Đối chiếu Source Registry</span>
                        <span class="mayhen_palmistry_stat_pill">Kiến thức văn hóa · Không mê tín</span>
                    </div>

                    <div class="mayhen_palmistry_hero_actions">
                        <a href="{{ route('palmistry.index') }}" class="mayhen_palmistry_btn mayhen_palmistry_btn--gold">
                            Mở công cụ Xem Chỉ Tay 2D &amp; 3D
                        </a>
                        <a href="#topicArticleBody" class="mayhen_palmistry_btn mayhen_palmistry_btn--gold-outline">
                            Đọc nội dung chi tiết ↓
                        </a>
                    </div>
                </div>

                <aside class="mayhen_palmistry_hero_sculpture" aria-label="Sơ đồ minh họa vùng trọng tâm trên bàn tay">
                    <svg class="mayhen_palmistry_hero_svg" viewBox="0 0 280 340" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Sơ đồ vị trí đường chỉ tay {{ $topic['h1'] }}">
                        <circle cx="140" cy="175" r="114" stroke="#CFA860" stroke-opacity="0.24" stroke-dasharray="4 6"/>
                        <path d="M96 312 C92 276 85 250 70 222 C54 195 45 170 46 150 C47 134 60 126 72 135 C82 143 90 162 96 176 L96 82 C96 68 112 67 114 80 L119 138 L128 52 C130 39 146 39 148 52 L151 134 L164 60 C167 48 182 50 181 63 L178 140 L198 86 C203 74 217 80 213 93 L199 160 C212 178 218 212 212 246 C206 278 195 296 190 312 Z" fill="#183F30" stroke="#CFA860" stroke-width="1.8"/>
                        <path d="M98 148 Q126 184 123 252" stroke="#7AE0B2" stroke-width="{{ $focus === 'LIFE_LINE' ? '4.5' : '2.6' }}" stroke-opacity="{{ $opLife }}" stroke-linecap="round"/>
                        <path d="M98 148 Q144 157 192 178" stroke="#8BC4EA" stroke-width="{{ $focus === 'HEAD_LINE' ? '4.5' : '2.6' }}" stroke-opacity="{{ $opHead }}" stroke-linecap="round"/>
                        <path d="M198 134 Q155 131 116 118" stroke="#F08A9B" stroke-width="{{ $focus === 'HEART_LINE' ? '4.5' : '2.6' }}" stroke-opacity="{{ $opHeart }}" stroke-linecap="round"/>
                        <path d="M150 242 Q154 192 153 132" stroke="#E8C67A" stroke-width="{{ $focus === 'FATE_LINE' ? '4.2' : '2.2' }}" stroke-opacity="{{ $opFate }}" stroke-dasharray="5 4" stroke-linecap="round"/>
                        @if ($focus === 'LETTER_X')
                            <path d="M138 132 L162 152 M162 132 L138 152" stroke="#FFD97D" stroke-width="3.6" stroke-linecap="round"/>
                        @elseif ($focus === 'RELATIONSHIP_LINE')
                            <path d="M196 122 L212 121 M198 113 L210 112" stroke="#FFD97D" stroke-width="3.6" stroke-linecap="round"/>
                        @endif
                    </svg>
                    <p class="mayhen_palmistry_hero_caption">Sơ đồ định vị trọng tâm: {{ $topic['h1'] }}</p>
                </aside>
            </div>
        </div>
    </section>

    {{-- Quick Facts Bar --}}
    @if (!empty($topic['quick_facts']))
        <section class="mayhen_palmistry_facts_strip">
            <div class="mayhen_palmistry_container">
                <div class="mayhen_palmistry_quick_facts_grid">
                    @foreach ($topic['quick_facts'] as $fact)
                        <div class="mayhen_palmistry_quick_fact_card">
                            <span class="mayhen_palmistry_quick_fact_label">{{ $fact['label'] }}</span>
                            <strong class="mayhen_palmistry_quick_fact_val">{{ $fact['value'] }}</strong>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Editorial Article Content --}}
    <article class="mayhen_palmistry_editorial" id="topicArticleBody">
        <div class="mayhen_palmistry_container">
            <div class="mayhen_palmistry_topic_layout">
                <div class="mayhen_palmistry_topic_main">
                    @if (!empty($topic['key_takeaways']))
                        <div class="mayhen_palmistry_takeaways_box">
                            <p class="mayhen_palmistry_kicker">Điểm Cốt Lõi Cần Nắm</p>
                            <ul>
                                @foreach ($topic['key_takeaways'] as $point)
                                    <li>{{ $point }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @foreach ($topic['sections'] as $sec)
                        <section class="mayhen_palmistry_editorial_block">
                            <h2 class="mayhen_palmistry_h2">{{ $sec['heading'] }}</h2>
                            @foreach ($sec['paragraphs'] as $p)
                                <p>{{ $p }}</p>
                            @endforeach
                        </section>
                    @endforeach

                    @if (!empty($topic['myths_vs_truth']))
                        <section class="mayhen_palmistry_myth_grid">
                            <div class="mayhen_palmistry_myth_card mayhen_palmistry_myth_card--myth">
                                <span class="mayhen_palmistry_myth_badge">Hiểu lầm phổ biến</span>
                                <p>{{ $topic['myths_vs_truth']['myth'] }}</p>
                            </div>
                            <div class="mayhen_palmistry_myth_card mayhen_palmistry_myth_card--truth">
                                <span class="mayhen_palmistry_myth_badge">Góc nhìn chuẩn xác</span>
                                <p>{{ $topic['myths_vs_truth']['truth'] }}</p>
                            </div>
                        </section>
                    @endif

                    @if (!empty($topic['faqs']))
                        <section class="mayhen_palmistry_editorial_block">
                            <h2 class="mayhen_palmistry_h2">Câu hỏi thường gặp</h2>
                            <div class="mayhen_palmistry_faq_list">
                                @foreach ($topic['faqs'] as $faq)
                                    <details class="mayhen_palmistry_faq_item" open>
                                        <summary>{{ $faq['q'] }}</summary>
                                        <p>{{ $faq['a'] }}</p>
                                    </details>
                                @endforeach
                            </div>
                        </section>
                    @endif
                </div>

                {{-- Sticky Sidebar CTA + Sources --}}
                <aside class="mayhen_palmistry_topic_aside">
                    <div class="mayhen_palmistry_aside_cta">
                        <p class="mayhen_palmistry_kicker mayhen_palmistry_kicker--gold">Trải Nghiệm Thực Tế</p>
                        <h3>Phân tích bàn tay của bạn ngay</h3>
                        <p>Tải 1 ảnh chụp lòng bàn tay để nhận bản đồ 2D khớp nếp tay, tượng điêu khắc 3D WebGL và sổ luận giải 12+ chương có trích nguồn.</p>
                        <a href="{{ route('palmistry.index') }}" class="mayhen_palmistry_btn mayhen_palmistry_btn--gold mayhen_palmistry_btn--full">
                            Xem Chỉ Tay Online Ngay
                        </a>
                    </div>

                    <div class="mayhen_palmistry_aside_box">
                        <h4>Thư tịch đối chiếu (Source Registry)</h4>
                        <ul class="mayhen_palmistry_aside_sources">
                            @foreach ($sources->take(4) as $src)
                                <li>
                                    <strong>{{ $src->title }}</strong>
                                    <span>{{ $src->author }} · {{ $src->license }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </aside>
            </div>

            {{-- Related Topics Grid --}}
            <section class="mayhen_palmistry_editorial_block mayhen_palmistry_related_wrap">
                <p class="mayhen_palmistry_kicker">Khám Phá Tiếp</p>
                <h2 class="mayhen_palmistry_h2">Các chủ đề khác trong Thư Viện Dấu Ấn Bàn Tay</h2>
                <div class="mayhen_palmistry_links_grid">
                    @foreach ($allTopics as $slug => $item)
                        @if ($slug !== $topic['slug'])
                            <a class="mayhen_palmistry_topic_card" href="{{ route('palmistry.topic', ['slug' => $slug]) }}">
                                <span class="mayhen_palmistry_topic_card_kicker">{{ $item['kicker'] ?? 'Thư viện chỉ tay' }}</span>
                                <strong class="mayhen_palmistry_topic_card_title">{{ $item['h1'] }}</strong>
                                <p class="mayhen_palmistry_topic_card_desc">{{ \Illuminate\Support\Str::limit($item['intro'] ?? '', 105) }}</p>
                                <span class="mayhen_palmistry_topic_card_cta">Đọc tiếp →</span>
                            </a>
                        @endif
                    @endforeach
                </div>
            </section>
        </div>
    </article>
</div>
@endsection
