@if (\App\Http\Middleware\VerifyTurnstile::shouldEnforce())
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit" data-mayhen-turnstile-api="1" async defer></script>
    <script type="module" src="{{ asset_v('assets/client/js/components/turnstile-guard.js') }}"></script>
@endif
