<x-app-shell :title="__('Administration')" active="team">
    <header class="flex items-center gap-3">
        <a href="{{ route('settings.edit') }}" aria-label="{{ __('Retour aux réglages') }}"
            class="flex size-11 shrink-0 items-center justify-center rounded-2xl border border-line bg-surface lg:hidden">
            <svg class="size-5 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div class="flex flex-col">
            <h1 class="text-3xl leading-tight">{{ __('Administration') }}</h1>
            <p class="text-sm text-muted">{{ __('Profil, droits et accès de chaque membre') }}</p>
        </div>
    </header>

    {{-- One block per member: open it to manage profile, permissions, password and access --}}
    <section class="card overflow-hidden">
        @foreach ($members as $member)
            @php
                $month = $monthly[$member->id] ?? collect();
                $hasErrors = $errors->getBag('profile'.$member->id)->any() || $errors->getBag('password'.$member->id)->any();
            @endphp
            <details class="group border-b border-line" data-member="{{ $member->id }}" @if ($hasErrors) open @endif>
                <summary class="flex cursor-pointer list-none items-center gap-3 px-4 py-3 hover:bg-chip/50">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-chip text-sm font-bold">{{ mb_strtoupper(mb_substr($member->name, 0, 2)) }}</span>
                    <span class="flex min-w-0 flex-1 flex-col">
                        <span class="truncate font-bold">{{ $member->is(auth()->user()) ? __('Vous') : $member->name }}</span>
                        <span class="truncate text-xs text-muted">
                            {{ __('Ce mois') }} :
                            <span class="text-debt" dir="ltr">+ {{ App\Support\Money::format($month['credit'] ?? 0) }}</span> ·
                            <span class="text-pay" dir="ltr">− {{ App\Support\Money::format($month['payment'] ?? 0) }}</span>
                        </span>
                    </span>
                    <span class="rounded-full bg-chip px-2.5 py-1 text-xs font-bold {{ $member->isDisabled() ? 'text-late' : 'text-muted' }}">
                        {{ $member->isDisabled() ? __('Accès retiré') : $member->role->label() }}
                    </span>
                    <svg class="size-4 shrink-0 text-muted transition-transform group-open:rotate-90 rtl:rotate-180 rtl:group-open:rotate-90" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </summary>

                <div class="flex flex-col gap-5 border-t border-line/60 px-4 py-4">
                    <a href="{{ route('team.members.show', $member) }}" class="text-sm font-semibold text-accent hover:underline">{{ __('Activité et rapports') }}</a>

                    @if ($member->isOwner())
                        <a href="{{ route('settings.edit') }}" class="text-sm font-semibold text-accent hover:underline">{{ __('Modifier mon profil et mon mot de passe') }}</a>
                    @else
                        <div class="flex flex-col gap-5 lg:grid lg:grid-cols-2 lg:items-start lg:gap-6">
                            <form method="POST" action="{{ route('team.members.update', $member) }}" class="flex flex-col gap-3">
                                @csrf
                                @method('PATCH')
                                <h2 class="font-sans text-sm font-semibold">{{ __('Profil') }}</h2>
                                <x-input name="name" :bag="'profile'.$member->id" :value="$member->name" :label="__('Nom du caissier')" required />
                                <x-input name="email" type="email" :bag="'profile'.$member->id" :value="$member->email" :label="__('E-mail de connexion')" autocomplete="off" required />
                                <button type="submit" class="h-11 rounded-xl border border-line text-sm font-semibold transition-colors hover:border-accent">{{ __('Enregistrer le profil') }}</button>
                            </form>

                            <div class="flex flex-col gap-2">
                                <h2 class="font-sans text-sm font-semibold">{{ __('Droits de :name', ['name' => $member->name]) }}</h2>
                                <x-permissions-form :member="$member" :action="route('team.members.permissions', $member)" />
                            </div>

                            <form method="POST" action="{{ route('team.members.password', $member) }}" class="flex flex-col gap-3">
                                @csrf
                                @method('PATCH')
                                <h2 class="font-sans text-sm font-semibold">{{ __('Nouveau mot de passe') }}</h2>
                                <x-input name="password" type="password" :bag="'password'.$member->id" :label="__('Nouveau mot de passe')" autocomplete="new-password" required />
                                <x-input name="password_confirmation" type="password" :bag="'password'.$member->id" :label="__('Confirmer le mot de passe')" autocomplete="new-password" required />
                                <p class="text-xs text-muted">{{ __('Ses autres sessions sont fermées : il devra se reconnecter avec ce mot de passe.') }}</p>
                                <button type="submit" class="h-11 rounded-xl border border-line text-sm font-semibold transition-colors hover:border-accent">{{ __('Changer le mot de passe') }}</button>
                            </form>

                            <form method="POST" action="{{ route('team.members.access', $member) }}" class="flex flex-col gap-3"
                                @unless ($member->isDisabled()) data-confirm="{{ __('Retirer l’accès de ce caissier ? Son historique reste visible.') }}" @endunless>
                                @csrf
                                @method('PATCH')
                                <h2 class="font-sans text-sm font-semibold">{{ __('Accès') }}</h2>
                                <button type="submit" class="h-11 rounded-xl border border-line text-sm font-semibold transition-colors hover:border-accent {{ $member->isDisabled() ? '' : 'text-late' }}">
                                    {{ $member->isDisabled() ? __('Rétablir l’accès') : __('Retirer l’accès') }}
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </details>
        @endforeach

        {{-- Add a cashier (opens in place) --}}
        <details class="group" @if ($errors->member->any()) open @endif>
            <summary class="flex h-12 cursor-pointer list-none items-center justify-center font-bold text-accent">
                + {{ __('Ajouter un caissier') }}
            </summary>
            <form method="POST" action="{{ route('team.members.store') }}" class="flex flex-col gap-4 border-t border-line p-4">
                @csrf
                <x-input name="name" bag="member" :label="__('Nom du caissier')" required />
                <x-input name="email" type="email" bag="member" :label="__('E-mail de connexion')" autocomplete="off" required />
                <x-input name="password" type="password" bag="member" :label="__('Mot de passe')" autocomplete="new-password" required />
                <x-input name="password_confirmation" type="password" bag="member" :label="__('Confirmer le mot de passe')" autocomplete="new-password" required />
                <p class="text-sm text-muted">{{ __('Donnez ces informations au caissier en personne. Il pourra changer son mot de passe dans Réglages.') }}</p>
                <button type="submit" class="h-12 rounded-2xl bg-accent font-bold text-on-accent transition-opacity hover:opacity-90">
                    {{ __('Créer l’accès') }}
                </button>
            </form>
        </details>
    </section>

    {{-- Activity log --}}
    <section class="flex flex-col">
        <h2 class="mb-1 text-lg">{{ __('Journal d’activité') }}</h2>
        @forelse ($log as $line)
            <div class="flex flex-col border-b border-line py-2.5">
                <span class="text-sm"><b>{{ $line->user?->is(auth()->user()) ? __('Vous') : ($line->user?->name ?? __('Système')) }}</b> {{ $line->description() }}</span>
                <span class="text-xs text-muted">{{ $line->created_at->translatedFormat('j M Y, H:i') }}</span>
            </div>
        @empty
            <p class="card p-6 text-center text-sm text-muted">{{ __('Rien pour le moment. Chaque ajout, modification ou suppression apparaîtra ici.') }}</p>
        @endforelse
    </section>
</x-app-shell>
