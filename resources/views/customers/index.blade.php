@use('App\Support\CreditStatus')
@use('App\Support\Money')

<x-app-shell :title="__('Clients')" active="customers" wide>
    <header class="flex items-center justify-between gap-3">
        <div class="flex flex-col">
            <h1 class="text-3xl leading-tight">{{ __('Clients') }}</h1>
            <span class="text-sm text-muted">{{ __(':count clients', ['count' => $customers->total()]) }}</span>
        </div>
        <a href="{{ route('customers.create') }}" aria-label="{{ __('Nouveau client') }}"
            class="flex size-11 items-center justify-center gap-2 rounded-2xl bg-accent text-on-accent transition-opacity hover:opacity-90 lg:w-auto lg:px-4">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            <span class="hidden text-sm font-bold lg:inline">{{ __('Nouveau client') }}</span>
        </a>
    </header>

    <form method="GET" action="{{ route('customers.index') }}" class="flex flex-col gap-3 lg:flex-row-reverse lg:items-center lg:justify-between">
        <label class="flex h-12 items-center gap-2.5 rounded-2xl border border-line bg-surface px-4 text-muted focus-within:border-accent lg:w-96">
            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <span class="sr-only">{{ __('Rechercher un client') }}</span>
            <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Nom ou téléphone') }}" data-search-shortcut
                class="min-w-0 flex-1 bg-transparent text-base text-ink outline-none placeholder:text-muted">
            <kbd class="hidden rounded-md border border-line px-1.5 text-xs text-muted lg:inline">/</kbd>
        </label>

        @if ($status)
            <input type="hidden" name="status" value="{{ $status }}">
        @endif
        <div class="flex gap-2" role="group" aria-label="{{ __('Trier') }}">
            @foreach (['debt' => __('Doit le plus'), 'name' => __('Nom'), 'recent' => __('Récents')] as $value => $label)
                <button type="submit" name="sort" value="{{ $value }}" aria-pressed="{{ $sort === $value ? 'true' : 'false' }}"
                    class="h-9 rounded-full px-4 text-sm {{ $sort === $value ? 'bg-ink font-bold text-paper' : 'border border-line font-medium' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </form>

    {{-- Status filters --}}
    @php($filters = ['' => __('Tous'), 'late' => __('En retard'), 'due' => __('Échéance proche'), 'over_limit' => __('Plafond dépassé')])
    <nav class="-mt-2 flex gap-2 overflow-x-auto pb-1 text-sm" aria-label="{{ __('Filtrer') }}">
        @foreach ($filters as $key => $label)
            @php($on = ($status ?? '') === $key)
            <a href="{{ route('customers.index', array_filter(['q' => $search ?: null, 'sort' => $sort !== 'debt' ? $sort : null, 'status' => $key ?: null])) }}"
                @if ($on) aria-current="true" @endif
                class="flex h-9 shrink-0 items-center gap-1.5 rounded-lg border px-3 font-medium {{ $on ? 'border-accent bg-accent text-on-accent' : 'border-line hover:border-accent' }}">
                {{ $label }}
                @if ($key !== '')
                    <span class="rounded-md px-1.5 text-xs font-bold {{ $on ? 'bg-paper/20' : 'bg-chip '.($key === 'due' ? 'text-debt' : 'text-late') }}">{{ $counts[$key] ?? 0 }}</span>
                @endif
            </a>
        @endforeach
    </nav>

    @if ($customers->isEmpty())
        <div class="card flex flex-col items-center gap-3 p-8 text-center">
            <p class="font-bold">{{ $search !== '' || $status ? __('Aucun client trouvé.') : __('Pas encore de clients.') }}</p>
            @if ($search === '' && ! $status)
                <a href="{{ route('customers.create') }}" class="font-bold text-accent">{{ __('Ajouter le premier client') }}</a>
            @endif
        </div>
    @else
        <ul class="flex flex-col lg:hidden">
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
                            <span class="text-xs {{ $balance > 0 ? CreditStatus::tone($customer) : 'text-muted' }}">{{ $balance > 0 ? CreditStatus::label($customer) : ($balance < 0 ? __('avance') : __('soldé')) }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>

        {{-- Computer: a real table --}}
        @php($locale = app()->getLocale() === 'ar' ? 'ar' : 'fr')
        <div class="card hidden overflow-hidden lg:block">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-start text-xs font-bold tracking-wide text-muted uppercase">
                        <th scope="col" class="px-5 py-3 text-start">{{ __('Client') }}</th>
                        <th scope="col" class="px-3 py-3 text-start">{{ __('Téléphone') }}</th>
                        <th scope="col" class="px-3 py-3 text-end whitespace-nowrap">{{ __('Solde') }}</th>
                        <th scope="col" class="px-3 py-3 text-start">{{ __('Plafond') }}</th>
                        <th scope="col" class="px-3 py-3 text-start">{{ __('Échéance') }}</th>
                        <th scope="col" class="px-3 py-3 text-start">{{ __('Statut') }}</th>
                        <th scope="col" class="hidden px-3 py-3 text-start 2xl:table-cell">{{ __('Dernière opération') }}</th>
                        <th scope="col" class="px-5 py-3"><span class="sr-only">{{ __('Actions') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($customers as $customer)
                        @php($balance = (float) $customer->balance)
                        @php($wa = $customer->hasConsent() ? $customer->reminderUrl($locale, (string) $customer->balance) : null)
                        <tr class="border-t border-line transition-colors hover:bg-chip">
                            <td class="px-5 py-3">
                                <a href="{{ route('customers.show', $customer) }}" class="flex items-center gap-3 font-bold">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-chip text-xs">{{ $customer->initials }}</span>
                                    <span class="truncate">{{ $customer->name }}</span>
                                </a>
                            </td>
                            <td class="px-3 py-3 whitespace-nowrap text-muted tabular-nums" dir="ltr">{{ $customer->phone_display ?: '—' }}</td>
                            <td class="px-3 py-3 text-end font-bold tabular-nums {{ $balance > 0 ? 'text-debt' : 'text-pay' }}" dir="ltr">{{ Money::format($balance) }}</td>
                            <td class="px-3 py-3">
                                @if ($customer->limit_used !== null)
                                    <span class="flex items-center gap-2" title="{{ Money::format($customer->credit_limit) }} {{ __('DH') }}">
                                        <span class="block h-1.5 w-16 shrink-0 overflow-hidden rounded-full bg-chip">
                                            <span class="block h-full rounded-full {{ $customer->limit_used > 100 ? 'bg-late' : ($customer->limit_used >= 80 ? 'bg-debt' : 'bg-accent') }}" style="width: {{ min(100, max(0, $customer->limit_used)) }}%"></span>
                                        </span>
                                        <span class="text-xs whitespace-nowrap text-muted tabular-nums">{{ $customer->limit_used }} %</span>
                                    </span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 {{ $customer->credit_status === 'late' ? 'text-late' : 'text-muted' }}">
                                {{ $customer->due_at ? ($customer->due_at->isToday() ? __('Aujourd’hui') : $customer->due_at->translatedFormat('j M')) : '—' }}
                            </td>
                            <td class="px-3 py-3">
                                <span class="rounded-full bg-chip px-2.5 py-1 text-xs font-bold whitespace-nowrap {{ $balance > 0 ? CreditStatus::tone($customer) : 'text-pay' }}">
                                    {{ $balance > 0 ? CreditStatus::label($customer) : ($balance < 0 ? __('avance') : __('soldé')) }}
                                </span>
                            </td>
                            <td class="hidden px-3 py-3 whitespace-nowrap text-muted 2xl:table-cell">
                                {{ $customer->last_at ? \Illuminate\Support\Carbon::parse($customer->last_at)->diffForHumans() : '—' }}
                            </td>
                            <td class="px-5 py-3 text-end whitespace-nowrap">
                                @if ($wa)
                                    <a href="{{ $wa }}" target="_blank" rel="noopener" class="font-bold text-pay hover:underline">{{ __('Relancer') }}</a>
                                    <span class="px-1 text-line" aria-hidden="true">|</span>
                                @endif
                                <a href="{{ route('customers.show', $customer) }}" class="font-bold text-accent hover:underline">{{ __('Ouvrir') }}</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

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
