<x-auth-card :title="__('Vérification en deux étapes')">
    <form method="POST" action="{{ route('two-factor.login.store') }}" class="flex flex-col gap-4">
        @csrf
        <p class="text-sm text-muted">{{ __('Ouvrez votre application d’authentification et tapez le code à 6 chiffres.') }}</p>
        <x-input name="code" :label="__('Code')" inputmode="numeric" autocomplete="one-time-code" dir="ltr" autofocus />

        <details class="text-sm">
            <summary class="cursor-pointer font-semibold text-accent">{{ __('Téléphone perdu ? Utiliser un code de secours') }}</summary>
            <div class="mt-3">
                <x-input name="recovery_code" :label="__('Code de secours')" autocomplete="off" dir="ltr" />
            </div>
        </details>

        <button type="submit" class="h-12 rounded-2xl bg-accent font-bold text-on-accent transition-opacity hover:opacity-90">
            {{ __('Vérifier') }}
        </button>
    </form>
</x-auth-card>
