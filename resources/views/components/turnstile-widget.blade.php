@props([
    'wrapperClass' => '',
    'errorClass' => '',
    'errorId' => null,
    'theme' => 'light',
    'size' => 'flexible',
])

@if (\App\Http\Middleware\VerifyTurnstile::isEnabled())
    <div class="{{ $wrapperClass }}">
        <div class="cf-turnstile"
             data-sitekey="{{ \App\Http\Middleware\VerifyTurnstile::siteKey() }}"
             data-theme="{{ $theme }}"
             data-language="vi"
             data-size="{{ $size }}">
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
