<x-app-shell :title="__('Administration')" active="admin" wide>
    <header class="flex flex-col gap-1">
        <h1 class="font-sans text-2xl font-semibold tracking-tight">{{ __('Utilisateurs') }}</h1>
        <p class="text-sm text-muted">{{ __('Dernière connexion, adresse IP et navigateur de chaque compte.') }}</p>
    </header>

    @include('admin._tabs', ['tab' => 'users'])

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ([__('Comptes') => $counts['all'], __('Connectés sous 24 h') => $counts['day'], __('Connectés sous 7 j') => $counts['week'], __('Comptes arrêtés') => $counts['disabled']] as $label => $value)
            <div class="card flex flex-col gap-1 rounded-xl p-4">
                <span class="text-xs font-medium text-muted">{{ $label }}</span>
                <span class="text-2xl font-bold tabular-nums">{{ $value }}</span>
            </div>
        @endforeach
    </div>

    <form method="GET" class="flex gap-2">
        <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Nom, e-mail ou magasin') }}" aria-label="{{ __('Rechercher') }}"
            class="h-11 min-w-0 flex-1 rounded-xl border border-line bg-surface px-4 outline-none focus:border-accent">
        <button type="submit" class="h-11 rounded-xl border border-line px-4 font-semibold">{{ __('Rechercher') }}</button>
    </form>

    <section class="card flex flex-col overflow-hidden rounded-xl">
        @foreach ($users as $account)
            @php($last = $account->connections->first())
            <a href="{{ route('admin.users.show', $account) }}" class="flex flex-col gap-1 border-b border-line px-5 py-4 last:border-b-0 hover:bg-chip lg:flex-row lg:items-center lg:gap-4">
                <span class="flex min-w-0 flex-1 flex-col">
                    <span class="truncate font-semibold">{{ $account->name }}
                        <span class="font-normal text-muted">· {{ $account->shop?->name }} · {{ $account->role->label() }}</span>
                        @if ($account->isDisabled() || ! $account->shop?->isActive())
                            <span class="rounded-md bg-late/15 px-1.5 text-xs font-bold text-late">{{ __('Arrêté') }}</span>
                        @endif
                    </span>
                    <span class="truncate text-sm text-muted" dir="ltr">{{ $account->email }}</span>
                </span>
                <span class="flex flex-col text-sm lg:items-end">
                    <span class="font-medium">{{ $last ? $last->last_seen_at->diffForHumans() : __('Jamais connecté') }}</span>
                    @if ($last)
                        <span class="text-muted"><span dir="ltr">{{ $last->ip }}</span> · {{ $last->device() }}</span>
                    @endif
                </span>
            </a>
        @endforeach
    </section>
    {{ $users->links() }}
</x-app-shell>
