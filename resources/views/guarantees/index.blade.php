@use('App\Support\Money')

@php
    $tabs = [
        'to_cash' => __('À encaisser (7 j)'),
        'pending' => __('En attente'),
        'returned' => __('Impayés'),
        'closed' => __('Clôturés'),
    ];
@endphp

<x-app-shell :title="__('Chèques et garanties')" active="guarantees" wide>
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div class="flex flex-col">
            <h1 class="font-sans text-2xl font-semibold tracking-tight">{{ __('Chèques et garanties') }}</h1>
            <p class="text-sm text-muted">{{ __('Ce que les clients ont laissé au magasin, et quand le déposer.') }}</p>
        </div>
    </header>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
        <div class="card flex flex-col gap-1 rounded-xl p-4">
            <span class="text-xs font-medium text-muted lg:text-sm">{{ __('À encaisser sous 7 jours') }}</span>
            <span class="text-xl font-bold tabular-nums text-debt lg:text-2xl" dir="ltr">{{ Money::format($totals['to_cash']) }}<span class="ms-1 text-sm font-medium text-muted">{{ __('DH') }}</span></span>
            <span class="text-xs text-muted">{{ trans_choice(':count garantie|:count garanties', $counts['to_cash']) }}</span>
        </div>
        <div class="card flex flex-col gap-1 rounded-xl p-4">
            <span class="text-xs font-medium text-muted lg:text-sm">{{ __('Total en attente') }}</span>
            <span class="text-xl font-bold tabular-nums lg:text-2xl" dir="ltr">{{ Money::format($totals['pending']) }}<span class="ms-1 text-sm font-medium text-muted">{{ __('DH') }}</span></span>
            <span class="text-xs text-muted">{{ trans_choice(':count garantie|:count garanties', $counts['pending']) }}</span>
        </div>
        <div class="card flex flex-col gap-1 rounded-xl p-4">
            <span class="text-xs font-medium text-muted lg:text-sm">{{ __('Impayés') }}</span>
            <span class="text-xl font-bold tabular-nums lg:text-2xl {{ $counts['returned'] ? 'text-late' : '' }}">{{ $counts['returned'] }}</span>
            <span class="text-xs text-muted">{{ __('retournés par la banque') }}</span>
        </div>
        <div class="card flex flex-col gap-1 rounded-xl p-4">
            <span class="text-xs font-medium text-muted lg:text-sm">{{ __('Clôturés') }}</span>
            <span class="text-xl font-bold tabular-nums lg:text-2xl">{{ $counts['closed'] }}</span>
            <span class="text-xs text-muted">{{ __('encaissés ou rendus') }}</span>
        </div>
    </div>

    <section class="card flex flex-col rounded-xl">
        <nav class="flex gap-1 overflow-x-auto border-b border-line px-3 pt-3 text-sm" aria-label="{{ __('Filtrer') }}">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('guarantees.index', ['filter' => $key]) }}" @if ($filter === $key) aria-current="true" @endif
                    class="-mb-px flex shrink-0 items-center gap-1.5 border-b-2 px-3 pb-2.5 font-medium {{ $filter === $key ? 'border-accent text-ink' : 'border-transparent text-muted hover:text-ink' }}">
                    {{ $label }} <span class="rounded-md bg-chip px-1.5 text-xs font-bold">{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </nav>

        @forelse ($guarantees as $guarantee)
            <x-guarantees.row :guarantee="$guarantee" show-customer />
        @empty
            <p class="px-5 py-10 text-center text-sm text-muted">{{ __('Rien ici. Ajoutez un chèque depuis la fiche d’un client.') }}</p>
        @endforelse

        @if ($guarantees->hasPages())
            <nav class="flex items-center justify-between gap-3 border-t border-line px-5 py-3 text-sm font-medium" aria-label="{{ __('Pages') }}">
                @if ($guarantees->previousPageUrl())<a href="{{ $guarantees->previousPageUrl() }}" class="rounded-lg border border-line px-3 py-1.5">{{ __('Précédent') }}</a>@else<span></span>@endif
                <span class="text-muted">{{ $guarantees->currentPage() }} / {{ $guarantees->lastPage() }}</span>
                @if ($guarantees->nextPageUrl())<a href="{{ $guarantees->nextPageUrl() }}" class="rounded-lg border border-line px-3 py-1.5">{{ __('Suivant') }}</a>@else<span></span>@endif
            </nav>
        @endif
    </section>
</x-app-shell>
