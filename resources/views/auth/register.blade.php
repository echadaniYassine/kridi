<x-auth-card :title="__('Créer votre compte')">
    <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-4">
        @csrf

        <x-input name="name" :label="__('Votre nom')" autocomplete="name" required autofocus />
        <x-input name="shop_name" :label="__('Nom du magasin')" autocomplete="organization" required />
        <x-input name="email" type="email" :label="__('E-mail')" autocomplete="email" required />
        <x-input name="password" type="password" :label="__('Mot de passe')" autocomplete="new-password" required />
        <x-input name="password_confirmation" type="password" :label="__('Confirmer le mot de passe')" autocomplete="new-password" required />

        <button type="submit" class="h-12 rounded-2xl bg-accent font-bold text-on-accent transition-opacity hover:opacity-90">
            {{ __('Créer le compte') }}
        </button>
    </form>

    <x-slot:footer>
        <p class="text-center text-sm text-muted">
            {{ __('Déjà un compte ?') }}
            <a href="{{ route('login') }}" class="font-bold text-accent">{{ __('Se connecter') }}</a>
        </p>
    </x-slot:footer>
</x-auth-card>
