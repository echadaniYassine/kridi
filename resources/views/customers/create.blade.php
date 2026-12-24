<x-app-shell :title="__('Nouveau client')" active="new">
    <header class="flex items-center gap-3">
        <a href="{{ route('customers.index') }}" aria-label="{{ __('Retour') }}"
            class="flex size-11 items-center justify-center rounded-2xl border border-line bg-surface">
            <svg class="size-5 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <h1 class="text-2xl">{{ __('Nouveau client') }}</h1>
    </header>

    <form method="POST" action="{{ route('customers.store') }}" class="card flex flex-col gap-4 p-5" data-offline="customer">
        @include('customers._form')

        <button type="submit" class="h-12 rounded-2xl bg-accent font-bold text-on-accent transition-opacity hover:opacity-90">
            {{ __('Ajouter le client') }}
        </button>
    </form>
</x-app-shell>
