@use('App\Enums\TransactionType')
@use('App\Support\Money')

<x-app-shell :title="__('Tableau de bord')" active="dashboard">
    <header class="flex items-center justify-between gap-3">
        <div class="flex min-w-0 items-center gap-3">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-accent font-display text-xl font-extrabold text-on-accent">K</span>
            <div class="flex min-w-0 flex-col">
                <span class="eyebrow">{{ now()->translatedFormat('l j F') }}</span>
                <span class="truncate font-bold">{{ auth()->user()->shop_name }}</span>
            </div>
        </div>

        <div class="flex shrink-0 gap-2">
            <button type="button" data-theme-toggle aria-label="{{ __('Thème') }}"
                class="flex size-11 items-center justify-center rounded-2xl border border-line bg-surface transition-colors hover:border-accent">
                <svg class="hidden size-5 dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                <svg class="size-5 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
            </button>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" aria-label="{{ __('Déconnexion') }}"
                    class="flex size-11 items-center justify-center rounded-2xl border border-line bg-surface transition-colors hover:border-accent">
                    <svg class="size-5 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg>
                </button>
            </form>
        </div>
    </header>

    <section class="card flex flex-col gap-1.5 p-5">
        <span class="text-sm font-medium text-muted">{{ __('Total à recevoir') }}</span>
        <p class="font-display text-4xl font-extrabold leading-tight" dir="ltr">
            {{ Money::format($total) }} <span class="text-xl text-muted">{{ __('DH') }}</span>
        </p>
        <div class="mt-2 flex flex-wrap gap-2 text-sm font-medium">
            <span class="rounded-full bg-chip px-3 py-1.5 text-debt">{{ __(':count clients doivent', ['count' => $debtors]) }}</span>
            @if ((float) $receivedToday > 0)
                <span class="rounded-full bg-chip px-3 py-1.5 text-pay">{{ __(':amount DH reçus aujourd’hui', ['amount' => Money::format($receivedToday)]) }}</span>
            @endif
        </div>
    </section>

    <div class="grid grid-cols-2 gap-3">
        <a href="{{ route('customers.index') }}"
            class="flex h-13 items-center justify-center rounded-2xl bg-accent font-bold text-on-accent transition-opacity hover:opacity-90">
            {{ __('Voir les clients') }}
        </a>
        <a href="{{ route('customers.create') }}"
            class="flex h-13 items-center justify-center rounded-2xl border border-line bg-surface font-bold">
            {{ __('Nouveau client') }}
        </a>
    </div>

    <section class="flex flex-col">
        <h2 class="mb-1 text-lg">{{ __('Activité récente') }}</h2>

        @forelse ($recent as $transaction)
            @php($isCredit = $transaction->type === TransactionType::Credit)
            <a href="{{ route('customers.show', $transaction->customer_id) }}" class="flex items-center gap-3 border-b border-line py-2.5">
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
            <p class="card p-6 text-center text-sm text-muted">{{ __('Aucune opération pour le moment.') }}</p>
        @endforelse
    </section>
</x-app-shell>
