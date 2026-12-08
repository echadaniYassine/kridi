<x-auth-card :title="__('Mot de passe oublié')">
    <p class="text-sm text-muted">{{ __('Entrez votre e-mail, nous vous envoyons un lien pour choisir un nouveau mot de passe.') }}</p>

    <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-4">
        @csrf

        <x-input name="email" type="email" :label="__('E-mail')" autocomplete="email" required autofocus />

        <button type="submit" class="h-12 rounded-2xl bg-accent font-bold text-on-accent transition-opacity hover:opacity-90">
            {{ __('Envoyer le lien') }}
        </button>
    </form>

    <x-slot:footer>
        <p class="text-center text-sm text-muted">
            <a href="{{ route('login') }}" class="font-bold text-accent">{{ __('Retour à la connexion') }}</a>
        </p>
    </x-slot:footer>
</x-auth-card>
