<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $slideshow->title ?: ('Slide Trình Chiếu — ' . $coupleTitle) }} | {{ \App\Models\PlatformSetting::getBrandName() }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/client/css/common/tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/client/css/pages/slideshow-player.css') }}?v={{ file_exists(public_path('assets/client/css/pages/slideshow-player.css')) ? filemtime(public_path('assets/client/css/pages/slideshow-player.css')) : '1.0' }}">
</head>
<body class="mayhen_slideshow_body">
    <main class="mayhen_slideshow_viewport" aria-label="Trình chiếu tiệc cưới 16:9">
        <div
            class="mayhen_slideshow_stage"
            data-ms-public-player
            data-template="{{ $slideshow->template_key }}"
            data-transition="{{ $slideshow->transition_style }}"
        >
            <div class="mayhen_slideshow_slides" data-ms-slides></div>
            <canvas class="mayhen_slideshow_particles" data-ms-particles aria-hidden="true"></canvas>
            <div class="mayhen_slideshow_frame_deco" aria-hidden="true"></div>
            <div class="mayhen_slideshow_songhy" aria-hidden="true">囍</div>
            <div class="mayhen_slideshow_letterbox mayhen_slideshow_letterbox--top" aria-hidden="true"></div>
            <div class="mayhen_slideshow_letterbox mayhen_slideshow_letterbox--bottom" aria-hidden="true"></div>
            <div class="mayhen_slideshow_grain" aria-hidden="true"></div>

            @if(!empty($slideshow->music_url))
                <button type="button" class="mayhen_slideshow_audio_prompt is-hidden" data-ms-audio-prompt>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M9 18V5l12-2v13"></path>
                        <circle cx="6" cy="18" r="3"></circle>
                        <circle cx="18" cy="16" r="3"></circle>
                    </svg>
                    <span>Chạm để bật nhạc nền tiệc cưới</span>
                </button>
                <audio data-ms-audio preload="auto" playsinline></audio>
            @endif

            <div class="mayhen_slideshow_hud" role="toolbar" aria-label="Điều khiển trình chiếu">
                <div class="mayhen_slideshow_hud_group">
                    <button type="button" class="mayhen_slideshow_hud_btn" data-ms-action="prev" title="Slide trước (←)" aria-label="Slide trước">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="15 18 9 12 15 6"/></svg>
                    </button>
                    <button type="button" class="mayhen_slideshow_hud_btn" data-ms-action="toggle-play" title="Phát / Tạm dừng (Space)" aria-label="Tạm dừng"></button>
                    <button type="button" class="mayhen_slideshow_hud_btn" data-ms-action="next" title="Slide kế tiếp (→)" aria-label="Slide kế tiếp">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="9 18 15 12 9 6"/></svg>
                    </button>
                </div>

                <div class="mayhen_slideshow_progress_track" aria-hidden="true">
                    <div class="mayhen_slideshow_progress_fill" data-ms-progress></div>
                </div>

                <div class="mayhen_slideshow_hud_group">
                    <span class="mayhen_slideshow_hud_counter" data-ms-counter>1 / {{ count($slides) }}</span>
                    @if(!empty($slideshow->music_url))
                        <button type="button" class="mayhen_slideshow_hud_btn" data-ms-action="toggle-mute" title="Bật / Tắt nhạc (M)" aria-label="Bật tắt nhạc">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/></svg>
                        </button>
                    @endif
                    <button type="button" class="mayhen_slideshow_hud_btn" data-ms-action="fullscreen" title="Toàn màn hình LED (F)" aria-label="Toàn màn hình">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/></svg>
                    </button>
                </div>
            </div>
        </div>
    </main>

    @php
        $playerPayload = [
            'template_key' => $slideshow->template_key,
            'transition_style' => $slideshow->transition_style,
            'loop_mode' => (bool) $slideshow->loop_mode,
            'slide_duration_ms' => (int) $slideshow->slide_duration_ms,
            'music_url' => $slideshow->music_url,
            'music_volume' => (int) $slideshow->music_volume,
            'theme_config' => $slideshow->theme_config ?? $templateMeta['theme_config'],
            'slides' => $slides,
        ];
    @endphp
    <script type="application/json" id="mayhen_slideshow_payload">@json($playerPayload)</script>
    <script type="module" src="{{ asset('assets/client/js/pages/slideshow-engine.js') }}?v={{ file_exists(public_path('assets/client/js/pages/slideshow-engine.js')) ? filemtime(public_path('assets/client/js/pages/slideshow-engine.js')) : '1.0' }}"></script>
</body>
</html>
