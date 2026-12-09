@if (\App\Http\Middleware\VerifyTurnstile::isEnabled())
    @if (\App\Http\Middleware\VerifyTurnstile::hasConfiguredKeys())
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit" async defer></script>
    @endif
    <script type="module" src="{{ asset_v('assets/client/js/components/turnstile-guard.js') }}"></script>
@endif
