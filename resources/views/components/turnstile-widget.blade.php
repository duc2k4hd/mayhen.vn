@props([
    'wrapperClass' => '',
    'errorClass' => '',
    'errorId' => null,
    'theme' => 'light',
    'size' => 'flexible',
])

@if (\App\Http\Middleware\VerifyTurnstile::isEnabled())
    @php
        $hasKeys = \App\Http\Middleware\VerifyTurnstile::hasConfiguredKeys();
        $siteKey = \App\Http\Middleware\VerifyTurnstile::siteKey();
    @endphp
    <div class="{{ $wrapperClass }}" data-mayhen-turnstile-wrap="1">
        <div class="cf-turnstile"
             data-mayhen-turnstile="1"
             data-configured="{{ $hasKeys ? '1' : '0' }}"
             data-sitekey="{{ $siteKey }}"
             data-theme="{{ $theme }}"
             data-language="vi"
             data-size="{{ $size }}">
        </div>

        <div class="mayhen_turnstile_status_row">
            <span class="mayhen_turnstile_status" data-turnstile-status data-state="{{ $hasKeys ? 'pending' : 'error' }}" role="status" aria-live="polite">
                {{ $hasKeys ? '⏳ Đang kết nối bảo mật Cloudflare Turnstile...' : '⚠ Cloudflare Turnstile đang bật nhưng chưa đủ khóa Site Key / Secret Key.' }}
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
