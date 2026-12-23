<x-auth-card :title="__('Confirmez votre mot de passe')">
    <form method="POST" action="{{ route('password.confirm.store') }}" class="flex flex-col gap-4">
        @csrf
        <p class="text-sm text-muted">{{ __('Pour votre sécurité, retapez votre mot de passe avant de continuer.') }}</p>
        <x-input name="password" type="password" :label="__('Mot de passe')" autocomplete="current-password" required autofocus />
        <button type="submit" class="h-12 rounded-2xl bg-accent font-bold text-on-accent transition-opacity hover:opacity-90">
            {{ __('Confirmer') }}
        </button>
    </form>
</x-auth-card>
