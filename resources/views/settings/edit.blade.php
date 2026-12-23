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
                <label for="business_type" class="text-sm font-medium text-muted">{{ __('Type de commerce') }}</label>
                <select id="business_type" name="business_type"
                    class="h-12 rounded-2xl border border-line bg-surface px-3 text-base text-ink outline-none focus:border-accent">
                    @foreach (\App\Enums\BusinessType::cases() as $option)
                        <option value="{{ $option->value }}" @selected(old('business_type', $user->shop->business_type?->value) === $option->value)>{{ $option->label() }}</option>
                    @endforeach
                </select>
                <p class="text-xs text-muted">{{ __('Le crédit du mois est à payer avant le 5 du mois suivant.') }}</p>
            </div>
        @else
            <p class="text-sm text-muted">{{ $user->shop_name }} · {{ $user->role->label() }}</p>
        @endif
        <x-input name="name" :label="__('Votre nom')" :value="$user->name" autocomplete="name" required />
        <x-input name="email" type="email" :label="__('E-mail')" :value="$user->email" autocomplete="email" required />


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

    {{-- Two-step login: a code from an app on the phone, on top of the password --}}
    <section class="card flex flex-col gap-4 p-5">
        <div class="flex flex-col gap-1">
            <h2 class="text-lg">{{ __('Vérification en deux étapes') }}</h2>
            <p class="text-sm text-muted">{{ __('En plus du mot de passe, un code de 6 chiffres de Google Authenticator (ou une autre app). Recommandé pour le propriétaire.') }}</p>
        </div>

        @if (! $user->two_factor_secret)
            <form method="POST" action="{{ route('two-factor.enable') }}">
                @csrf
                <button type="submit" class="h-12 w-full rounded-2xl border border-line font-bold transition-colors hover:border-accent">{{ __('Activer') }}</button>
            </form>
        @elseif (! $user->two_factor_confirmed_at)
            <p class="text-sm">{{ __('1. Scannez ce code avec l’app. 2. Tapez le code affiché.') }}</p>
            {{-- SVG made by the QR library from our own secret: safe to print as is --}}
            <div class="self-center rounded-xl bg-white p-3">{!! $user->twoFactorQrCodeSvg() !!}</div>
            <p class="text-center text-xs text-muted" dir="ltr">{{ decrypt($user->two_factor_secret) }}</p>
            <form method="POST" action="{{ route('two-factor.confirm') }}" class="flex flex-col gap-3">
                @csrf
                <x-input name="code" bag="confirmTwoFactorAuthentication" :label="__('Code')" inputmode="numeric" autocomplete="one-time-code" dir="ltr" required />
                <button type="submit" class="h-12 rounded-2xl bg-accent font-bold text-on-accent">{{ __('Confirmer') }}</button>
            </form>
        @else
            <p class="font-semibold text-pay">{{ __('Activée') }}</p>
            @if (session('status') === 'two-factor-authentication-confirmed' || session('status') === 'recovery-codes-generated')
                <div class="flex flex-col gap-2 rounded-xl border border-dashed border-line p-3">
                    <p class="text-sm font-semibold">{{ __('Codes de secours : gardez-les sur papier. Chaque code marche une fois si vous perdez votre téléphone.') }}</p>
                    <ul class="grid grid-cols-2 gap-1 font-mono text-sm" dir="ltr">
                        @foreach ($user->recoveryCodes() as $code)
                            <li>{{ $code }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <div class="grid grid-cols-2 gap-3">
                <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}">
                    @csrf
                    <button type="submit" class="h-11 w-full rounded-xl border border-line text-sm font-semibold">{{ __('Nouveaux codes de secours') }}</button>
                </form>
                <form method="POST" action="{{ route('two-factor.disable') }}" data-confirm="{{ __('Désactiver la vérification en deux étapes ?') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="h-11 w-full rounded-xl border border-line text-sm font-semibold text-late">{{ __('Désactiver') }}</button>
                </form>
            </div>
        @endif
    </section>

    {{-- Offline notebook (phones: the computer sidebar has it too) --}}
    <a href="{{ route('offline') }}" class="card flex items-center gap-3 rounded-xl px-5 py-4">
        <span class="flex flex-1 flex-col">
            <span class="font-semibold">{{ __('Carnet hors ligne') }} <span data-sync-badge hidden class="ms-1 rounded-md bg-debt/15 px-1.5 text-xs font-bold text-debt"></span></span>
            <span class="text-sm text-muted">{{ __('Notez crédits et paiements sans internet. Pour installer Kridi : menu du navigateur → « Ajouter à l’écran d’accueil ».') }}</span>
        </span>
        <span aria-hidden="true" class="text-muted rtl:rotate-180">→</span>
    </a>

    {{-- Theme and logout (also on the dashboard) --}}
    <div class="grid grid-cols-2 gap-3">
        <button type="button" data-theme-toggle class="h-12 rounded-2xl border border-line bg-surface font-bold">
            {{ __('Thème') }}
        </button>
        <form method="POST" action="{{ route('logout') }}" data-logout data-pending-warning="{{ __(':count opérations hors ligne pas encore envoyées seront perdues. Se déconnecter quand même ?') }}">
            @csrf
            <button type="submit" class="h-12 w-full rounded-2xl border border-line bg-surface font-bold text-debt">
                {{ __('Déconnexion') }}
            </button>
        </form>
    </div>
</x-app-shell>
