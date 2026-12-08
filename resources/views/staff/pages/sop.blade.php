@extends('staff.layouts.master')

@section('title', 'Sổ Tay Quy Trình (SOP)')
@section('page_title', 'Sổ Tay SOP')

@section('content')
    <div class="mayhen_staff_page_head">
        <div>
            <h1 class="mayhen_staff_page_title">Sổ Tay Quy Trình Vận Hành (SOP)</h1>
            <p class="mayhen_staff_page_sub">Hướng dẫn thao tác chuẩn và quy tắc an toàn cho vai trò <strong>{{ $roleMeta['label'] }}</strong>.</p>
        </div>
        <div class="mayhen_staff_page_actions">
            <a href="{{ route('staff.dashboard') }}" class="mayhen_staff_btn mayhen_staff_btn--primary">Về Việc Hôm Nay</a>
        </div>
    </div>

    <div class="mayhen_staff_grid_2">
        @foreach ($guides as $guide)
            <article class="mayhen_staff_card">
                <div class="mayhen_staff_card_head">
                    <h2 class="mayhen_staff_card_title">{{ $guide['title'] }}</h2>
                    <span class="mayhen_staff_badge mayhen_staff_badge--{{ $guide['tone'] }}">{{ $guide['badge'] }}</span>
                </div>
                <div class="mayhen_staff_card_body">
                    <ol class="mayhen_staff_sop_list">
                        @foreach ($guide['steps'] as $step)
                            <li>{{ $step }}</li>
                        @endforeach
                    </ol>
                </div>
            </article>
        @endforeach
    </div>
@endsection
