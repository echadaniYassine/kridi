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

    <form method="POST" action="{{ route('customers.transactions.store', $customer) }}" class="flex flex-col gap-4" data-offline="operation" data-customer="{{ $customer->id }}" data-customer-url="{{ route('customers.show', $customer) }}">
        @include('transactions._form')

        <button type="submit" class="h-14 rounded-2xl bg-accent text-base font-bold text-on-accent transition-opacity hover:opacity-90">
            {{ __('Enregistrer') }}
        </button>
    </form>
</x-app-shell>
