<x-auth-card :title="__('Connexion')">
    <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-4">
        @csrf

        <x-input name="email" type="email" :label="__('E-mail')" autocomplete="email" required autofocus />
        <x-input name="password" type="password" :label="__('Mot de passe')" autocomplete="current-password" required />

        <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
            <label class="flex min-h-11 items-center gap-2">
                <input type="checkbox" name="remember" class="size-4 accent-accent">
                {{ __('Rester connecté') }}
            </label>
            <a href="{{ route('password.request') }}" class="font-bold text-accent">{{ __('Mot de passe oublié ?') }}</a>
        </div>

        <button type="submit" class="h-12 rounded-2xl bg-accent font-bold text-on-accent transition-opacity hover:opacity-90">
            {{ __('Se connecter') }}
        </button>
    </form>

    <x-slot:footer>
        <p class="text-center text-sm text-muted">
            {{ __('Pas encore de compte ?') }}
            <a href="{{ route('register') }}" class="font-bold text-accent">{{ __('Créer un compte') }}</a>
        </p>
    </x-slot:footer>
</x-auth-card>
