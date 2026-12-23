<x-auth-card :title="__('Créer votre compte')">
    <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-4">
        @csrf

        <x-input name="name" :label="__('Votre nom')" autocomplete="name" required autofocus />
        <x-input name="shop_name" :label="__('Nom du magasin')" autocomplete="organization" required />

        {{-- Shop type: tiles, one tap --}}
        <fieldset class="flex flex-col gap-1.5">
            <legend class="mb-1.5 text-sm font-medium text-muted">{{ __('Votre commerce') }}</legend>
            <div class="grid grid-cols-2 gap-2">
                @foreach (\App\Enums\BusinessType::cases() as $type)
                    <label class="cursor-pointer">
                        <input type="radio" name="business_type" value="{{ $type->value }}" class="peer sr-only" required @checked(old('business_type') === $type->value)>
                        <span class="flex min-h-11 items-center rounded-xl border border-line px-3 py-2 text-sm font-medium transition-colors peer-checked:border-accent peer-checked:bg-accent peer-checked:text-on-accent peer-focus-visible:ring-2 peer-focus-visible:ring-accent">{{ $type->label() }}</span>
                    </label>
                @endforeach
            </div>
            @error('business_type')
                <p class="text-sm font-medium text-debt">{{ $message }}</p>
            @enderror
        </fieldset>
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
