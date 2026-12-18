{{-- F1-03: Cloudflare Turnstile. Solo aparece si las llaves están en el .env --}}
@if(\App\Services\TurnstileService::activo())
    <div class="mb-3">
        <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}"
             data-language="es" data-theme="light" data-size="flexible"></div>
        @error('turnstile')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    </div>
    @once
        <script @nonce src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endonce
@endif
