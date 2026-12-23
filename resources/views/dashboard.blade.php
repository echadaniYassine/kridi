@use('App\Enums\TransactionType')
@use('App\Support\Money')

<x-app-shell :title="__('Tableau de bord')" active="dashboard" wide>
    <header class="flex items-center justify-between gap-3">
        <div class="flex min-w-0 items-center gap-3">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-accent font-display text-xl font-extrabold text-on-accent lg:hidden">K</span>
            <div class="flex min-w-0 flex-col">
                <span class="eyebrow">{{ now()->translatedFormat('l j F') }}</span>
                <span class="truncate font-bold lg:hidden">{{ auth()->user()->shop_name }}</span>
                <h1 class="hidden text-3xl leading-tight lg:block">{{ __('Accueil') }}</h1>
            </div>
        </div>

        <div class="flex shrink-0 gap-2">
            <a href="{{ route('customers.create') }}"
                class="hidden h-11 items-center rounded-2xl bg-accent px-4 text-sm font-bold text-on-accent transition-opacity hover:opacity-90 lg:flex">
                + {{ __('Nouveau client') }}
            </a>
            <button type="button" data-theme-toggle aria-label="{{ __('Thème') }}"
                class="flex size-11 items-center justify-center rounded-2xl border border-line bg-surface transition-colors hover:border-accent lg:hidden">
                <svg class="hidden size-5 dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                <svg class="size-5 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
            </button>
            <form method="POST" action="{{ route('logout') }}" class="lg:hidden">
                @csrf
                <button type="submit" aria-label="{{ __('Déconnexion') }}"
                    class="flex size-11 items-center justify-center rounded-2xl border border-line bg-surface transition-colors hover:border-accent">
                    <svg class="size-5 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg>
                </button>
            </form>
        </div>
    </header>

    {{-- Phone: one big card --}}
    <section class="card flex flex-col gap-1.5 p-5 lg:hidden">
        <span class="text-sm font-medium text-muted">{{ __('Total à recevoir') }}</span>
        <p class="font-display text-4xl font-extrabold leading-tight" dir="ltr">
            <span data-count-up>{{ Money::format($total) }}</span> <span class="text-xl text-muted">{{ __('DH') }}</span>
        </p>
        <div class="mt-2 flex flex-wrap gap-2 text-sm font-medium">
            <span class="rounded-full bg-chip px-3 py-1.5 text-debt">{{ __(':count clients doivent', ['count' => $debtors]) }}</span>
            @if ((float) $receivedToday > 0)
                <span class="rounded-full bg-chip px-3 py-1.5 text-pay">{{ __(':amount DH reçus aujourd’hui', ['amount' => Money::format($receivedToday)]) }}</span>
            @endif
        </div>
    </section>

    {{-- Computer: four numbers in a row --}}
    @php($kpis = [
        ['label' => __('Total à recevoir'), 'value' => Money::format($total).' '.__('DH'), 'class' => 'text-ink'],
        ['label' => __('Clients qui doivent'), 'value' => $debtors, 'class' => 'text-debt'],
        ['label' => __('Reçu aujourd’hui'), 'value' => Money::format($receivedToday).' '.__('DH'), 'class' => 'text-pay'],
        ['label' => __('Encaissé ce mois'), 'value' => Money::format($receivedMonth).' '.__('DH'), 'class' => 'text-pay'],
    ])
    <div class="hidden grid-cols-4 gap-4 lg:grid">
        @foreach ($kpis as $kpi)
            <div class="card kpi flex flex-col gap-1 px-5 py-4">
                <span class="text-sm text-muted">{{ $kpi['label'] }}</span>
                <span class="font-display text-2xl font-extrabold tabular-nums {{ $kpi['class'] }}" dir="ltr" data-count-up>{{ $kpi['value'] }}</span>
            </div>
        @endforeach
    </div>

    <div class="grid grid-cols-2 gap-3 lg:hidden">
        <a href="{{ route('customers.index') }}"
            class="flex h-13 items-center justify-center rounded-2xl bg-accent font-bold text-on-accent transition-opacity hover:opacity-90">
            {{ __('Voir les clients') }}
        </a>
        <a href="{{ route('customers.create') }}"
            class="flex h-13 items-center justify-center rounded-2xl border border-line bg-surface font-bold">
            {{ __('Nouveau client') }}
        </a>
    </div>

    <div class="flex flex-col gap-5 lg:grid lg:grid-cols-3 lg:gap-6">
        <x-charts.flow :days="$days" class="lg:col-span-2" />
        <x-charts.split :split="$split" :total="$total" />
    </div>

    <div class="flex flex-col gap-5 lg:grid lg:grid-cols-3 lg:items-start lg:gap-6">
        <section class="flex flex-col lg:card lg:col-span-2 lg:px-5 lg:py-4">
            <h2 class="mb-1 text-lg">{{ __('Activité récente') }}</h2>

            @forelse ($recent as $transaction)
                @php($isCredit = $transaction->type === TransactionType::Credit)
                <a href="{{ route('customers.show', $transaction->customer_id) }}" class="flex items-center gap-3 border-b border-line py-2.5 last:border-b-0">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-chip text-sm font-bold">{{ $transaction->customer->initials }}</span>
                    <span class="flex min-w-0 flex-1 flex-col">
                        <span class="truncate font-bold">{{ $transaction->customer->name }}</span>
                        <span class="text-sm text-muted">{{ $transaction->type->label() }} · {{ $transaction->occurred_at->isToday() ? $transaction->occurred_at->format('H:i') : $transaction->occurred_at->translatedFormat('j M') }}</span>
                    </span>
                    <span class="font-bold tabular-nums {{ $isCredit ? 'text-debt' : 'text-pay' }}" dir="ltr">
                        {{ $transaction->type->sign() }} {{ Money::format($transaction->amount) }}
                    </span>
                </a>
            @empty
                <p class="card p-6 text-center text-sm text-muted lg:border-0">{{ __('Aucune opération pour le moment.') }}</p>
            @endforelse
        </section>

        <section class="hidden flex-col lg:card lg:flex lg:px-5 lg:py-4">
            <h2 class="mb-1 text-lg">{{ __('Doivent le plus') }}</h2>
            @forelse ($topDebtors as $customer)
                <a href="{{ route('customers.show', $customer) }}" class="flex items-center gap-3 border-b border-line py-2.5 last:border-b-0">
                    <span class="flex min-w-0 flex-1 truncate font-bold">{{ $customer->name }}</span>
                    <span class="font-bold tabular-nums text-debt" dir="ltr">{{ Money::format($customer->balance) }}</span>
                </a>
            @empty
                <p class="py-4 text-sm text-muted">{{ __('Personne ne doit rien.') }}</p>
            @endforelse
            <a href="{{ route('customers.index') }}" class="mt-3 text-sm font-bold text-accent">{{ __('Voir tous les clients') }}</a>
        </section>
    </div>
</x-app-shell>
