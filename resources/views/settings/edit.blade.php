<x-app-shell :title="__('Réglages')" active="settings">
    <h1 class="text-3xl leading-tight">{{ __('Réglages') }}</h1>

    {{-- Shop and account --}}
    <form method="POST" action="{{ route('settings.profile') }}" class="card flex flex-col gap-4 p-5">
        @csrf
        @method('PUT')
        <h2 class="text-lg">{{ __('Mon magasin') }}</h2>

        <x-input name="shop_name" :label="__('Nom du magasin')" :value="$user->shop_name" required />
        <x-input name="name" :label="__('Votre nom')" :value="$user->name" autocomplete="name" required />
        <x-input name="email" type="email" :label="__('E-mail')" :value="$user->email" autocomplete="email" required />

        <fieldset class="flex flex-col gap-1.5">
            <legend class="mb-1.5 text-sm font-medium text-muted">{{ __('Langue') }}</legend>
            <div class="grid grid-cols-2 gap-1.5 rounded-2xl border border-line bg-paper p-1.5">
                @foreach (['fr' => 'Français', 'ar' => 'العربية'] as $code => $label)
                    <label class="cursor-pointer">
                        <input type="radio" name="locale" value="{{ $code }}" class="peer sr-only" @checked(old('locale', $user->locale) === $code)>
                        <span lang="{{ $code }}" class="flex h-11 items-center justify-center rounded-xl font-bold text-muted transition-colors peer-checked:bg-accent peer-checked:text-on-accent peer-focus-visible:ring-2 peer-focus-visible:ring-accent">
                            {{ $label }}
                        </span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <button type="submit" class="h-12 rounded-2xl bg-accent font-bold text-on-accent transition-opacity hover:opacity-90">
            {{ __('Enregistrer') }}
        </button>
    </form>

    {{-- Password --}}
    <form method="POST" action="{{ route('settings.password') }}" class="card flex flex-col gap-4 p-5">
        @csrf
        @method('PUT')
        <h2 class="text-lg">{{ __('Mot de passe') }}</h2>

        <x-input name="current_password" type="password" bag="password" :label="__('Mot de passe actuel')" autocomplete="current-password" required />
        <x-input name="password" type="password" bag="password" :label="__('Nouveau mot de passe')" autocomplete="new-password" required />
        <x-input name="password_confirmation" type="password" bag="password" :label="__('Confirmer le mot de passe')" autocomplete="new-password" required />

        <button type="submit" class="h-12 rounded-2xl border border-line font-bold transition-colors hover:border-accent">
            {{ __('Changer le mot de passe') }}
        </button>
    </form>

    {{-- Theme and logout (also on the dashboard) --}}
    <div class="grid grid-cols-2 gap-3">
        <button type="button" data-theme-toggle class="h-12 rounded-2xl border border-line bg-surface font-bold">
            {{ __('Thème') }}
        </button>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="h-12 w-full rounded-2xl border border-line bg-surface font-bold text-debt">
                {{ __('Déconnexion') }}
            </button>
        </form>
    </div>
</x-app-shell>
