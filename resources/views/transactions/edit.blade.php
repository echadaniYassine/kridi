<x-app-shell :title="__('Modifier l’opération')" active="customers">
    <header class="flex items-center gap-3">
        <a href="{{ route('customers.show', $customer) }}" aria-label="{{ __('Annuler') }}"
            class="flex size-11 shrink-0 items-center justify-center rounded-2xl border border-line bg-surface">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </a>
        <div class="flex min-w-0 flex-col">
            <h1 class="text-2xl leading-tight">{{ __('Modifier l’opération') }}</h1>
            <span class="truncate text-sm text-muted">{{ $customer->name }}</span>
        </div>
    </header>

    <form method="POST" action="{{ route('transactions.update', $transaction) }}" class="flex flex-col gap-4">
        @method('PUT')
        @include('transactions._form')

        <button type="submit" class="h-14 rounded-2xl bg-accent text-base font-bold text-on-accent transition-opacity hover:opacity-90">
            {{ __('Enregistrer') }}
        </button>
    </form>

    <form method="POST" action="{{ route('transactions.destroy', $transaction) }}"
        onsubmit="return confirm(@js(__('Supprimer cette opération ? Elle ne comptera plus dans le solde.')))">
        @csrf
        @method('DELETE')
        <button type="submit" class="h-12 w-full rounded-2xl border border-line font-bold text-debt">
            {{ __('Supprimer l’opération') }}
        </button>
    </form>
</x-app-shell>
