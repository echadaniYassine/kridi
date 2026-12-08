@use('App\Support\Money')

<x-app-shell :title="__('Clients')" active="customers">
    <header class="flex items-center justify-between gap-3">
        <div class="flex flex-col">
            <h1 class="text-3xl leading-tight">{{ __('Clients') }}</h1>
            <span class="text-sm text-muted">{{ __(':count clients', ['count' => $customers->total()]) }}</span>
        </div>
        <a href="{{ route('customers.create') }}" aria-label="{{ __('Nouveau client') }}"
            class="flex size-11 items-center justify-center rounded-2xl bg-accent text-on-accent transition-opacity hover:opacity-90">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
        </a>
    </header>

    <form method="GET" action="{{ route('customers.index') }}" class="flex flex-col gap-3">
        <label class="flex h-12 items-center gap-2.5 rounded-2xl border border-line bg-surface px-4 text-muted focus-within:border-accent">
            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <span class="sr-only">{{ __('Rechercher un client') }}</span>
            <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Nom ou téléphone') }}"
                class="min-w-0 flex-1 bg-transparent text-base text-ink outline-none placeholder:text-muted">
        </label>

        <div class="flex gap-2" role="group" aria-label="{{ __('Trier') }}">
            @foreach (['debt' => __('Doit le plus'), 'name' => __('Nom'), 'recent' => __('Récents')] as $value => $label)
                <button type="submit" name="sort" value="{{ $value }}" aria-pressed="{{ $sort === $value ? 'true' : 'false' }}"
                    class="h-9 rounded-full px-4 text-sm {{ $sort === $value ? 'bg-ink font-bold text-paper' : 'border border-line font-medium' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </form>

    @if ($customers->isEmpty())
        <div class="card flex flex-col items-center gap-3 p-8 text-center">
            <p class="font-bold">{{ $search !== '' ? __('Aucun client trouvé.') : __('Pas encore de clients.') }}</p>
            @if ($search === '')
                <a href="{{ route('customers.create') }}" class="font-bold text-accent">{{ __('Ajouter le premier client') }}</a>
            @endif
        </div>
    @else
        <ul class="flex flex-col">
            @foreach ($customers as $customer)
                <li>
                    <a href="{{ route('customers.show', $customer) }}" class="flex items-center gap-3 border-b border-line py-2.5">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-chip text-sm font-bold">{{ $customer->initials }}</span>
                        <span class="flex min-w-0 flex-1 flex-col">
                            <span class="truncate font-bold">{{ $customer->name }}</span>
                            <span class="text-sm text-muted" dir="ltr">{{ $customer->phone_display ?: '—' }}</span>
                        </span>
                        @php($balance = (float) $customer->balance)
                        <span class="flex shrink-0 flex-col items-end">
                            <span class="font-bold tabular-nums {{ $balance > 0 ? 'text-debt' : 'text-pay' }}" dir="ltr">{{ Money::format($balance) }} {{ __('DH') }}</span>
                            <span class="text-xs text-muted">{{ $balance > 0 ? __('doit') : ($balance < 0 ? __('avance') : __('soldé')) }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>

        @if ($customers->hasPages())
            <nav class="flex items-center justify-between gap-3 text-sm font-bold" aria-label="{{ __('Pages') }}">
                @if ($customers->previousPageUrl())
                    <a href="{{ $customers->previousPageUrl() }}" class="rounded-2xl border border-line px-4 py-3">{{ __('Précédent') }}</a>
                @else
                    <span></span>
                @endif
                <span class="text-muted">{{ $customers->currentPage() }} / {{ $customers->lastPage() }}</span>
                @if ($customers->nextPageUrl())
                    <a href="{{ $customers->nextPageUrl() }}" class="rounded-2xl border border-line px-4 py-3">{{ __('Suivant') }}</a>
                @else
                    <span></span>
                @endif
            </nav>
        @endif
    @endif
</x-app-shell>
