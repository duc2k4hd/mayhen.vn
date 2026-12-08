{{-- Logo AI Mây: ưu tiên Favicon thương hiệu từ Admin Settings, tự động fallback về SVG Chatbot đẹp --}}
@php
    $resolvedFaviconUrl = \App\Models\PlatformSetting::getValidFaviconUrl();
    $resolvedWrapperClass = trim((string) ($wrapperClass ?? 'mayhen_client_chatbot_avatar'));
    $resolvedImgClass = trim((string) ($imgClass ?? 'mayhen_client_chatbot_avatar_img'));
    $resolvedSvgClass = trim((string) ($svgClass ?? 'mayhen_client_chatbot_avatar_svg'));
    $resolvedImgSize = (int) ($imgSize ?? 26);
    $resolvedSvgSize = (int) ($svgSize ?? 21);
    $resolvedLoading = isset($loading) && in_array($loading, ['lazy', 'eager'], true) ? $loading : null;
    $hasFaviconLogo = $resolvedFaviconUrl !== null;
@endphp

<span
    class="{{ $resolvedWrapperClass }} {{ $hasFaviconLogo ? 'is-favicon-logo' : 'is-fallback' }}"
    data-mayhen-chatbot-logo-wrap
    aria-hidden="true"
>
    @if ($hasFaviconLogo)
        <img
            src="{{ $resolvedFaviconUrl }}"
            alt=""
            width="{{ $resolvedImgSize }}"
            height="{{ $resolvedImgSize }}"
            @if ($resolvedLoading) loading="{{ $resolvedLoading }}" @endif
            decoding="async"
            class="{{ $resolvedImgClass }}"
            data-mayhen-fallback-img
        >
    @endif
    <svg
        class="{{ $resolvedSvgClass }}"
        viewBox="0 0 24 24"
        width="{{ $resolvedSvgSize }}"
        height="{{ $resolvedSvgSize }}"
        fill="none"
        stroke="currentColor"
        stroke-width="1.75"
        stroke-linecap="round"
        stroke-linejoin="round"
        data-mayhen-fallback-svg
        @if ($hasFaviconLogo) hidden @endif
    >
        <path d="M14.2 4.6H8.6a5.4 5.4 0 0 0-5.4 5.4v3.2c0 1.9.95 3.55 2.4 4.5l-1 3.1 3.6-2.2h7.2a5.4 5.4 0 0 0 5.4-5.4v-2.8"></path>
        <circle cx="9.2" cy="11.1" r="1.1" fill="currentColor" stroke="none"></circle>
        <circle cx="14.8" cy="11.1" r="1.1" fill="currentColor" stroke="none"></circle>
        <path d="M9.6 14.2c.75.9 1.55 1.25 2.4 1.25s1.65-.35 2.4-1.25"></path>
        <path d="M18.9 2.2c.3 1.95 1.05 2.7 3 3-1.95.3-2.7 1.05-3 3-.3-1.95-1.05-2.7-3-3 1.95-.3 2.7-1.05 3-3Z" fill="currentColor" stroke="none"></path>
    </svg>
</span>
