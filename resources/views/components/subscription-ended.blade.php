@props(['shop'])

<div {{ $attributes->class('card flex flex-col gap-3 rounded-2xl p-6 text-center') }}>
    <h1 class="text-2xl leading-tight">{{ __('Abonnement terminé') }}</h1>
    <p class="text-sm text-muted">{{ __('Kridi est arrêté pour ce magasin. Vos clients et vos comptes sont gardés : tout revient dès que l’abonnement est payé.') }}</p>
    @if ($support = config('kridi.support_phone'))
        <a href="https://wa.me/{{ $support }}?text={{ rawurlencode(__('Bonjour, je veux renouveler Kridi pour :shop.', ['shop' => $shop->name])) }}" target="_blank" rel="noopener"
            class="flex h-12 items-center justify-center rounded-2xl bg-accent font-bold text-on-accent">{{ __('Renouveler') }}</a>
    @endif
</div>
