<x-app-shell :title="__('Nouvelle opération')" active="customers">
    <header class="flex items-center gap-3">
        <a href="{{ route('customers.show', $customer) }}" aria-label="{{ __('Annuler') }}"
            class="flex size-11 shrink-0 items-center justify-center rounded-2xl border border-line bg-surface">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </a>
        <div class="flex min-w-0 flex-col">
            <h1 class="text-2xl leading-tight">{{ __('Nouvelle opération') }}</h1>
            <span class="truncate text-sm text-muted">{{ $customer->name }}</span>
        </div>
    </header>

    <form method="POST" action="{{ route('customers.transactions.store', $customer) }}" class="flex flex-col gap-4">
        @include('transactions._form')

        @if ($customer->credit_limit !== null)
            <div class="flex flex-col gap-2 rounded-2xl border border-line px-4 py-3 text-sm" data-limit="{{ $customer->credit_limit }}">
                <span class="flex justify-between gap-3">
                    <span class="text-muted">{{ __('Plafond de crédit') }}</span>
                    <b class="tabular-nums" dir="ltr">{{ \App\Support\Money::format($customer->credit_limit) }} {{ __('DH') }}</b>
                </span>
                @if (auth()->user()->isOwner())
                    <label class="flex cursor-pointer items-center gap-2">
                        <input type="checkbox" name="over_limit" value="1" @checked(old('over_limit')) class="size-4 accent-[var(--accent)]">
                        <span>{{ __('Autoriser le dépassement cette fois') }}</span>
                    </label>
                @endif
            </div>
        @endif

        <button type="submit" class="h-14 rounded-2xl bg-accent text-base font-bold text-on-accent transition-opacity hover:opacity-90">
            {{ __('Enregistrer') }}
        </button>
    </form>
</x-app-shell>
