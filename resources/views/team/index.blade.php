@use('App\Enums\Role')
<x-app-shell :title="__('Équipe')" active="team">
    <header class="flex items-center gap-3">
        <a href="{{ route('settings.edit') }}" aria-label="{{ __('Retour aux réglages') }}"
            class="flex size-11 shrink-0 items-center justify-center rounded-2xl border border-line bg-surface">
            <svg class="size-5 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <div class="flex flex-col">
            <span class="eyebrow">{{ __('Réglages') }}</span>
            <h1 class="text-3xl leading-tight">{{ __('Équipe') }}</h1>
        </div>
    </header>

    {{-- Members --}}
    <section class="card overflow-hidden">
        @foreach ($members as $member)
            <div class="flex items-center gap-3 border-b border-line px-4 py-3">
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
                        @unless ($member->isDisabled()) onsubmit="return confirm(@js(__('Retirer l’accès de ce caissier ? Son historique reste visible.')))" @endunless>
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="min-h-11 rounded-full bg-chip px-3 text-xs font-bold {{ $member->isDisabled() ? 'text-muted' : 'text-pay' }}">
                            {{ $member->isDisabled() ? __('Accès retiré · rétablir') : Role::Cashier->label().' · '.__('retirer') }}
                        </button>
                    </form>
                @endif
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

    {{-- What a cashier may do --}}
    <form method="POST" action="{{ route('team.permissions') }}" class="card flex flex-col gap-1 p-4">
        @csrf
        @method('PUT')
        <h2 class="mb-2 text-lg">{{ __('Ce que le caissier peut faire') }}</h2>
        @foreach ($permissions as $item)
            <label class="flex min-h-14 cursor-pointer items-center justify-between gap-3">
                <span class="flex flex-col">
                    <span class="font-bold">{{ $item['permission']->label() }}</span>
                    <span class="text-sm text-muted">{{ $item['permission']->hint() }}</span>
                </span>
                <input type="checkbox" name="permissions[]" value="{{ $item['permission']->value }}" @checked($item['on'])
                    class="peer sr-only" role="switch">
                <span aria-hidden="true" class="flex h-7 w-12 shrink-0 items-center rounded-full bg-line p-1 transition-colors peer-checked:bg-accent peer-checked:[&>span]:translate-x-5 rtl:peer-checked:[&>span]:-translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-accent">
                    <span class="size-5 rounded-full bg-white transition-transform"></span>
                </span>
            </label>
        @endforeach
        <button type="submit" class="mt-3 h-12 rounded-2xl border border-line font-bold transition-colors hover:border-accent">
            {{ __('Enregistrer les droits') }}
        </button>
    </form>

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
