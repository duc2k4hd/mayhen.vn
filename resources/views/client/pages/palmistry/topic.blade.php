@extends('client.layouts.master')

@section('title', $topic['title'])
@section('meta_description', $topic['meta_description'])
@section('canonical', route('palmistry.topic', ['slug' => $topic['slug']]))

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/client/css/pages/palmistry.css') }}?v={{ file_exists(public_path('assets/client/css/pages/palmistry.css')) ? filemtime(public_path('assets/client/css/pages/palmistry.css')) : 1 }}">
@endpush

@section('content')
<div class="mayhen_palmistry_page">
    <section class="mayhen_palmistry_hero">
        <div class="mayhen_palmistry_container">
            <nav class="mayhen_palmistry_breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">Trang chủ</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('palmistry.index') }}">Xem Chỉ Tay Online</a>
                <span aria-hidden="true">/</span>
                <span>{{ $topic['h1'] }}</span>
            </nav>

            <p class="mayhen_palmistry_kicker">Thư Viện Dấu Ấn Bàn Tay · Mây Hẹn</p>
            <h1 class="mayhen_palmistry_h1">{{ $topic['h1'] }}</h1>
            <p class="mayhen_palmistry_lead">{{ $topic['intro'] }}</p>

            <div class="mayhen_palmistry_hero_actions">
                <a href="{{ route('palmistry.index') }}" class="mayhen_palmistry_btn mayhen_palmistry_btn--primary">
                    Mở công cụ Xem Chỉ Tay 2D &amp; 3D
                </a>
            </div>
        </div>
    </section>

    <article class="mayhen_palmistry_editorial">
        <div class="mayhen_palmistry_container">
            @foreach ($topic['sections'] as $sec)
                <section class="mayhen_palmistry_editorial_block">
                    <h2 class="mayhen_palmistry_h2">{{ $sec['heading'] }}</h2>
                    @foreach ($sec['paragraphs'] as $p)
                        <p>{{ $p }}</p>
                    @endforeach
                </section>
            @endforeach

            <section class="mayhen_palmistry_editorial_block">
                <h2 class="mayhen_palmistry_h2">Chủ đề liên quan trong Thư viện Chỉ Tay</h2>
                <div class="mayhen_palmistry_links_grid">
                    @foreach ($allTopics as $slug => $item)
                        @if ($slug !== $topic['slug'])
                            <a class="mayhen_palmistry_topic_link" href="{{ route('palmistry.topic', ['slug' => $slug]) }}">
                                {{ $item['h1'] }} →
                            </a>
                        @endif
                    @endforeach
                </div>
            </section>
        </div>
    </article>
</div>
@endsection
