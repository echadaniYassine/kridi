\<x-app-shell :title="$customer->name" active="customers">
    <header class="flex items-center justify-between gap-3">
        <a href="{{ route('customers.index') }}" aria-label="{{ __('Retour aux clients') }}"
            class="flex size-11 items-center justify-center rounded-2xl border border-line bg-surface">
            <svg class="size-5 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        <a href="{{ route('customers.edit', $customer) }}" aria-label="{{ __('Modifier le client') }}"
            class="flex size-11 items-center justify-center rounded-2xl border border-line bg-surface">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
        </a>
    </header>

    <div class="flex items-center gap-3">
        <span class="flex size-13 shrink-0 items-center justify-center rounded-full bg-chip text-lg font-bold">{{ $customer->initials }}</span>
        <div class="flex min-w-0 flex-col">
            <h1 class="truncate text-2xl leading-tight">{{ $customer->name }}</h1>
            @if ($customer->phone)
                <a href="tel:+{{ $customer->phone }}" class="text-sm text-muted" dir="ltr">{{ $customer->phone_display }}</a>
            @endif
        </div>
    </div>

    @if ($customer->note)
        <p class="card p-4 text-sm text-muted">{{ $customer->note }}</p>
    @endif

    {{-- balance, credit / payment buttons and history arrive in steps 7 and 8 --}}
    <section class="card flex flex-col gap-1 p-5">
        <span class="text-sm font-medium text-muted">{{ __('Doit actuellement') }}</span>
        <p class="font-display text-4xl font-extrabold">0,00 <span class="text-lg text-muted">{{ __('DH') }}</span></p>
    </section>
</x-app-shell>
