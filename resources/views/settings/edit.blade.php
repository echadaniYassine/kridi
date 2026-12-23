<x-app-shell :title="__('Réglages')" active="settings">
    <h1 class="text-3xl leading-tight">{{ __('Réglages') }}</h1>

    @can('manage-team')
        <a href="{{ route('team.index') }}" class="card flex items-center gap-3 p-4 transition-colors hover:border-accent">
            <svg class="size-6 shrink-0 text-accent" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM2 21a7 7 0 0 1 14 0M16 3.5a4 4 0 0 1 0 9M22 21a7 7 0 0 0-4-6.3"/></svg>
            <span class="flex flex-1 flex-col">
                <span class="font-bold">{{ __('Équipe') }}</span>
                <span class="text-sm text-muted">{{ __('Caissiers, droits et journal d’activité') }}</span>
            </span>
            <svg class="size-5 text-muted rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
        </a>
    @endcan

    {{-- Shop and account --}}
    <form method="POST" action="{{ route('settings.profile') }}" class="card flex flex-col gap-4 p-5">
        @csrf
        @method('PUT')
        <h2 class="text-lg">{{ $user->isOwner() ? __('Mon magasin') : __('Mon compte') }}</h2>

        @if ($user->isOwner())
            <x-input name="shop_name" :label="__('Nom du magasin')" :value="$user->shop_name" required />
            <div class="flex flex-col gap-1.5">
                <label for="default_payment_term" class="text-sm font-medium text-muted">{{ __('Délai de paiement par défaut') }}</label>
                <select id="default_payment_term" name="default_payment_term"
                    class="h-12 rounded-2xl border border-line bg-surface px-3 text-base text-ink outline-none focus:border-accent">
                    @foreach (\App\Enums\PaymentTerm::cases() as $option)
                        <option value="{{ $option->value }}" @selected(old('default_payment_term', $user->shop->default_payment_term?->value) === $option->value)>{{ $option->label() }}</option>
                    @endforeach
                </select>
                <p class="text-xs text-muted">{{ __('Pour les clients sans délai à eux. Un client est en retard quand ce délai est passé.') }}</p>
            </div>
        @else
            <p class="text-sm text-muted">{{ $user->shop_name }} · {{ $user->role->label() }}</p>
        @endif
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
