<x-layouts.app :title="__('Lien expiré')">
    {{-- Seen by the customer, not the shop: no app links here --}}
    <div data-theme="light" class="min-h-dvh bg-paper text-ink">
        <main class="wrap flex min-h-dvh flex-col items-center justify-center gap-3 py-10 text-center">
            <span class="font-display text-xl font-extrabold">{{ $shop->name }}</span>
            <h1 class="text-2xl">{{ __('Ce lien a expiré') }}</h1>
            <p class="max-w-xs text-muted">
                {{ __('Pour votre sécurité, un lien de relevé marche :days jours. Demandez un nouveau lien au magasin.', ['days' => App\Models\Customer::SHARE_DAYS]) }}
            </p>
        </main>
    </div>
</x-layouts.app>
