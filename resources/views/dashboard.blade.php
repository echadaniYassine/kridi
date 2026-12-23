@use('App\Enums\TransactionType')
@use('App\Support\Money')

@php
    if (! $reports) {
        $kpis = [];
    } else {
    $delta = function (?float $value, bool $upIsGood = true) {
        if ($value === null) {
            return ['text' => __('pas de comparaison'), 'class' => 'text-muted'];
        }
        $good = $upIsGood ? $value >= 0 : $value <= 0;

        return [
            // the isolate marks keep "+12,5 %" in one piece inside Arabic text
            'text' => "\u{2066}".($value > 0 ? '+' : '').number_format($value, 1, ',', '')." %\u{2069} ".__('vs mois dernier'),
            'class' => $good ? 'text-pay' : 'text-late',
        ];
    };

    $kpis = [
        [
            'label' => __('Total à recevoir'),
            'value' => Money::format($total),
            'unit' => __('DH'),
            'sub' => $lateCount > 0
                ? ['text' => __(':amount DH en retard (:count clients)', ['amount' => Money::format($lateTotal), 'count' => $lateCount]), 'class' => 'text-late', 'href' => route('customers.index', ['status' => 'late'])]
                : ['text' => __(':count clients doivent', ['count' => $debtors]), 'class' => 'text-muted'],
            'icon' => 'M3 7h18v12H3zM3 7l3-3h12l3 3M12 11v4M10 13h4',
        ],
        [
            'label' => __('Crédits ce mois'),
            'value' => Money::format($month['credit']),
            'unit' => __('DH'),
            'sub' => $delta($month['creditDelta'], false),
            'icon' => 'M7 17 17 7M9 7h8v8',
        ],
        [
            'label' => __('Encaissé ce mois'),
            'value' => Money::format($month['payment']),
            'unit' => __('DH'),
            'sub' => $delta($month['paymentDelta']),
            'icon' => 'M17 7 7 17M15 17H7V9',
        ],
        [
            'label' => __('Taux de recouvrement'),
            'value' => $recovery === null ? '—' : $recovery,
            'unit' => $recovery === null ? '' : '%',
            'sub' => ['text' => __('encaissé / crédité sur :days j', ['days' => $range]), 'class' => 'text-muted'],
            'icon' => 'M21 12a9 9 0 1 1-9-9M21 3l-9 9M15 3h6v6',
        ],
    ];

    $topMax = max(1, (float) ($topDebtors->first()->balance ?? 1));
    }
@endphp

<x-app-shell :title="__('Tableau de bord')" active="dashboard" wide>
    <header class="flex items-center justify-between gap-3">
        <div class="flex min-w-0 items-center gap-3">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-accent font-display text-xl font-extrabold text-on-accent lg:hidden">K</span>
            <div class="flex min-w-0 flex-col">
                <span class="truncate font-bold lg:hidden">{{ auth()->user()->shop_name }}</span>
                <h1 class="hidden font-sans text-2xl font-semibold tracking-tight lg:block">{{ __('Tableau de bord') }}</h1>
                <span class="text-sm text-muted">{{ now()->translatedFormat('l j F Y') }}</span>
            </div>
        </div>

        <div class="flex shrink-0 gap-2">
            <a href="{{ route('customers.create') }}"
                class="hidden h-9 items-center gap-1.5 rounded-lg bg-accent px-3.5 text-sm font-semibold text-on-accent transition-opacity hover:opacity-90 lg:flex">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                {{ __('Nouveau client') }}
            </a>
            <x-lang-toggle class="lg:hidden" />
            <button type="button" data-theme-toggle aria-label="{{ __('Thème') }}"
                class="flex size-11 items-center justify-center rounded-2xl border border-line bg-surface transition-colors hover:border-accent lg:hidden">
                <svg class="hidden size-5 dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                <svg class="size-5 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
            </button>
            <form method="POST" action="{{ route('logout') }}" data-logout data-pending-warning="{{ __(':count opérations hors ligne pas encore envoyées seront perdues. Se déconnecter quand même ?') }}" class="lg:hidden">
                @csrf
                <button type="submit" aria-label="{{ __('Déconnexion') }}"
                    class="flex size-11 items-center justify-center rounded-2xl border border-line bg-surface transition-colors hover:border-accent">
                    <svg class="size-5 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg>
                </button>
            </form>
        </div>
    </header>

    @if ($reports)
    {{-- KPIs: 2 per row on phone, 4 on computer --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
        @foreach ($kpis as $i => $kpi)
            {{-- phone: only "total to receive" and "collected this month" --}}
            <div class="card min-w-0 flex-col gap-1 rounded-xl p-4 lg:flex lg:p-5 {{ in_array($i, [0, 2], true) ? 'flex' : 'hidden' }}">
                <div class="flex items-center justify-between gap-2">
                    <span class="truncate text-xs font-medium text-muted lg:text-sm">{{ $kpi['label'] }}</span>
                    <svg class="size-4 shrink-0 text-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $kpi['icon'] }}"/></svg>
                </div>
                <span class="text-xl font-bold tracking-tight tabular-nums lg:text-2xl" dir="ltr">{{ $kpi['value'] }}<span class="ms-1 text-sm font-medium text-muted">{{ $kpi['unit'] }}</span></span>
                @if (isset($kpi['sub']['href']))
                    <a href="{{ $kpi['sub']['href'] }}" class="truncate text-xs font-medium hover:underline {{ $kpi['sub']['class'] }}">{{ $kpi['sub']['text'] }}</a>
                @else
                    <span class="truncate text-xs {{ $kpi['sub']['class'] }}">{{ $kpi['sub']['text'] }}</span>
                @endif
            </div>
        @endforeach
    </div>

    {{-- Charts and rankings: computer only. The phone stays simple. --}}
    <div class="hidden gap-4 lg:grid lg:grid-cols-3">
        <x-charts.area :series="$series" :range="$range" :ranges="$ranges" :period="$period" class="rounded-xl lg:col-span-2" />

        {{-- Top debtors as a bar list --}}
        <section class="card flex flex-col rounded-xl">
            <header class="flex items-start justify-between gap-3 border-b border-line px-5 py-4">
                <div class="flex flex-col gap-0.5">
                    <h2 class="font-sans text-base font-semibold">{{ __('Plus gros encours') }}</h2>
                    <p class="text-sm text-muted">{{ __('Part du total à recevoir') }}</p>
                </div>
                <a href="{{ route('customers.index') }}" class="text-sm font-medium text-accent hover:underline">{{ __('Tout voir') }}</a>
            </header>
            <ul class="flex flex-col gap-4 px-5 py-4">
                @forelse ($topDebtors as $customer)
                    @php($share = (float) $total > 0 ? (float) $customer->balance / (float) $total * 100 : 0)
                    <li>
                        <a href="{{ route('customers.show', $customer) }}" class="group flex flex-col gap-1.5">
                            <span class="flex items-center justify-between gap-3 text-sm">
                                <span class="truncate font-medium group-hover:underline">{{ $customer->name }}</span>
                                <span class="shrink-0 tabular-nums" dir="ltr"><b class="font-semibold">{{ Money::format($customer->balance) }}</b> <span class="text-xs text-muted">{{ number_format($share, 0) }} %</span></span>
                            </span>
                            <span class="h-1.5 overflow-hidden rounded-full bg-chip">
                                <span class="block h-full rounded-full bg-debt" style="width: {{ round((float) $customer->balance / $topMax * 100, 1) }}%"></span>
                            </span>
                        </a>
                    </li>
                @empty
                    <li class="py-6 text-center text-sm text-muted">{{ __('Personne ne doit rien.') }}</li>
                @endforelse
            </ul>
        </section>
    </div>

    @endif

    {{-- Recent activity: table on computer, compact rows on phone --}}
    <section class="card flex flex-col overflow-hidden rounded-xl">
        <header class="flex items-start justify-between gap-3 border-b border-line px-5 py-4">
            <div class="flex flex-col gap-0.5">
                <h2 class="font-sans text-base font-semibold">{{ __('Activité récente') }}</h2>
                <p class="text-sm text-muted">{{ $reports ? __('Les 8 dernières opérations') : __('Vos 8 dernières opérations') }}</p>
            </div>
        </header>

        @if ($recent->isEmpty())
            <p class="px-5 py-8 text-center text-sm text-muted">{{ __('Aucune opération pour le moment.') }}</p>
        @else
            <table class="w-full text-sm">
                <thead class="hidden lg:table-header-group">
                    <tr class="border-b border-line text-xs text-muted">
                        <th scope="col" class="px-5 py-2.5 text-start font-medium">{{ __('Client') }}</th>
                        <th scope="col" class="px-3 py-2.5 text-start font-medium">{{ __('Type') }}</th>
                        <th scope="col" class="px-3 py-2.5 text-start font-medium">{{ __('Par') }}</th>
                        <th scope="col" class="px-3 py-2.5 text-start font-medium">{{ __('Date') }}</th>
                        <th scope="col" class="px-5 py-2.5 text-end font-medium">{{ __('Montant') }} ({{ __('DH') }})</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recent as $transaction)
                        @php($isCredit = $transaction->type === TransactionType::Credit)
                        <tr class="border-b border-line last:border-b-0 hover:bg-chip/50">
                            <td class="px-5 py-3">
                                <a href="{{ route('customers.show', $transaction->customer_id) }}" class="flex items-center gap-3">
                                    <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-chip text-xs font-semibold">{{ $transaction->customer->initials }}</span>
                                    <span class="flex min-w-0 flex-col">
                                        <span class="truncate font-medium">{{ $transaction->customer->name }}</span>
                                        <span class="text-xs text-muted lg:hidden">{{ $transaction->type->label() }} · {{ $transaction->occurred_at->translatedFormat('j M, H:i') }}</span>
                                    </span>
                                </a>
                            </td>
                            <td class="hidden px-3 py-3 lg:table-cell">
                                <span class="rounded-md border border-line px-2 py-0.5 text-xs font-medium {{ $isCredit ? 'text-debt' : 'text-pay' }}">{{ $transaction->type->label() }}</span>
                            </td>
                            <td class="hidden px-3 py-3 text-muted lg:table-cell">{{ $transaction->creator?->name ?? '—' }}</td>
                            <td class="hidden px-3 py-3 text-muted lg:table-cell">{{ $transaction->occurred_at->translatedFormat('j M Y, H:i') }}</td>
                            <td class="px-5 py-3 text-end font-semibold tabular-nums {{ $isCredit ? 'text-debt' : 'text-pay' }}" dir="ltr">{{ $transaction->type->sign() }} {{ Money::format($transaction->amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
</x-app-shell>
