@props([
    'wrapperClass' => '',
    'errorClass' => '',
    'errorId' => null,
    'theme' => 'light',
    'size' => 'flexible',
])

@if (\App\Http\Middleware\VerifyTurnstile::shouldEnforce())
    @php
        $siteKey = \App\Http\Middleware\VerifyTurnstile::siteKey();
        $fallbackMeta = \App\Http\Middleware\VerifyTurnstile::createClientFallbackSignature(request());
    @endphp
    <div class="{{ $wrapperClass }}" data-mayhen-turnstile-wrap="1">
        <div class="cf-turnstile"
             data-mayhen-turnstile="1"
             data-configured="1"
             data-sitekey="{{ $siteKey }}"
             data-fallback-ts="{{ $fallbackMeta['ts'] }}"
             data-fallback-sig="{{ $fallbackMeta['sig'] }}"
             data-theme="{{ $theme }}"
             data-language="vi"
             data-size="{{ $size }}">
        </div>

        <div class="mayhen_turnstile_status_row">
            <span class="mayhen_turnstile_status" data-turnstile-status data-state="pending" role="status" aria-live="polite">
                ⏳ Đang kết nối bảo mật Cloudflare Turnstile...
            </span>
            <button type="button" class="mayhen_turnstile_retry_btn" data-turnstile-retry hidden>
                ↻ Thử lại
            </button>
        </div>

        @if ($errorId)
            <div class="{{ $errorClass }}" id="{{ $errorId }}" aria-live="polite">
                @error('cf-turnstile-response') {{ $message }} @enderror
            </div>
        @else
            @error('cf-turnstile-response')
                <p class="{{ $errorClass }}">{{ $message }}</p>
            @enderror
        @endif
    </div>
@endif
