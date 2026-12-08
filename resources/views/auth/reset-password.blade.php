<x-auth-card :title="__('Nouveau mot de passe')">
    <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-input name="email" type="email" :label="__('E-mail')" :value="$request->email" autocomplete="email" required />
        <x-input name="password" type="password" :label="__('Nouveau mot de passe')" autocomplete="new-password" required autofocus />
        <x-input name="password_confirmation" type="password" :label="__('Confirmer le mot de passe')" autocomplete="new-password" required />

        <button type="submit" class="h-12 rounded-2xl bg-accent font-bold text-on-accent transition-opacity hover:opacity-90">
            {{ __('Enregistrer') }}
        </button>
    </form>
</x-auth-card>
