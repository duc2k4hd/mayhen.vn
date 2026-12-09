@if (\App\Http\Middleware\VerifyTurnstile::isEnabled())
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
@endif
