@use('App\Enums\Role')
<x-app-shell :title="__('Administration')" active="team">
    <header class="flex items-center gap-3">
        <a href="{{ route('settings.edit') }}" aria-label="{{ __('Retour aux réglages') }}"
            class="flex size-11 shrink-0 items-center justify-center rounded-2xl border border-line bg-surface">
            <svg class="size-5 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div class="flex flex-col">
            <span class="eyebrow">{{ __('Réglages') }}</span>
            <h1 class="text-3xl leading-tight">{{ __('Administration') }}</h1>
        </div>
    </header>

    {{-- Every member, each with their own permissions --}}
    <section class="card overflow-hidden">
        @foreach ($members as $member)
            <div class="border-b border-line px-4 py-3">
                <div class="flex items-center gap-3">
                <a href="{{ route('team.members.show', $member) }}" class="group flex min-w-0 flex-1 items-center gap-3">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-chip text-sm font-bold">
                        {{ mb_strtoupper(mb_substr($member->name, 0, 2)) }}
                    </span>
                    <span class="flex min-w-0 flex-1 flex-col">
                        <span class="truncate font-bold group-hover:underline">{{ $member->is(auth()->user()) ? __('Vous') : $member->name }}</span>
                        @php($month = $monthly[$member->id] ?? collect())
                        <span class="truncate text-xs text-muted">
                            {{ __('Ce mois') }} :
                            <span class="text-debt" dir="ltr">+ {{ App\Support\Money::format($month['credit'] ?? 0) }}</span> ·
                            <span class="text-pay" dir="ltr">− {{ App\Support\Money::format($month['payment'] ?? 0) }}</span>
                        </span>
                    </span>
                    <svg class="size-4 shrink-0 text-muted rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </a>
                @if ($member->isOwner())
                    <span class="rounded-full bg-chip px-2.5 py-1 text-xs font-bold text-accent">{{ Role::Owner->label() }}</span>
                @else
                    <form method="POST" action="{{ route('team.members.access', $member) }}"
                        @unless ($member->isDisabled()) data-confirm="{{ __('Retirer l’accès de ce caissier ? Son historique reste visible.') }}" @endunless>
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="min-h-11 rounded-full bg-chip px-3 text-xs font-bold text-muted">
                            {{ $member->isDisabled() ? __('Accès retiré · rétablir') : Role::Cashier->label().' · '.__('retirer') }}
                        </button>
                    </form>
                @endif
                </div>
                @unless ($member->isOwner())
                    <details class="border-t border-line/60">
                        <summary class="flex min-h-11 cursor-pointer list-none items-center text-sm font-semibold text-accent">{{ __('Droits de :name', ['name' => $member->name]) }}</summary>
                        <x-permissions-form :member="$member" :action="route('team.members.permissions', $member)" />
                    </details>
                @endunless
            </div>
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
