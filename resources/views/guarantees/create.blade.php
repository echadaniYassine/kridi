@use('App\Enums\GuaranteeKind')

<x-app-shell :title="__('Nouvelle garantie')" active="customers">
    <header class="flex items-center gap-3">
        <a href="{{ route('customers.show', $customer) }}" aria-label="{{ __('Annuler') }}"
            class="flex size-11 shrink-0 items-center justify-center rounded-2xl border border-line bg-surface">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </a>
        <div class="flex min-w-0 flex-col">
            <h1 class="text-2xl leading-tight">{{ __('Nouvelle garantie') }}</h1>
            <span class="truncate text-sm text-muted">{{ $customer->name }}</span>
        </div>
    </header>

    <form method="POST" action="{{ route('customers.guarantees.store', $customer) }}" enctype="multipart/form-data" class="card flex flex-col gap-4 p-5">
        @csrf

        <fieldset class="grid grid-cols-3 gap-1.5 rounded-2xl border border-line bg-paper p-1.5">
            <legend class="sr-only">{{ __('Type') }}</legend>
            @foreach (GuaranteeKind::cases() as $kind)
                <label class="cursor-pointer">
                    <input type="radio" name="kind" value="{{ $kind->value }}" class="peer sr-only" @checked(old('kind', $guarantee->kind->value) === $kind->value)>
                    <span class="flex h-11 items-center justify-center rounded-xl px-2 text-center text-sm font-bold text-muted transition-colors peer-checked:bg-accent peer-checked:text-on-accent peer-focus-visible:ring-2 peer-focus-visible:ring-accent">{{ $kind->label() }}</span>
                </label>
            @endforeach
        </fieldset>

        <div class="grid grid-cols-2 gap-3">
            <x-input name="amount" :label="__('Montant (DH)')" inputmode="decimal" placeholder="0,00" dir="ltr" />
            <x-input name="due_date" type="date" :label="__('Date sur le chèque')" />
            <x-input name="bank" :label="__('Banque')" :placeholder="__('Ex. Attijariwafa')" maxlength="80" />
            <x-input name="reference" :label="__('Numéro')" maxlength="60" dir="ltr" />
        </div>

        <div class="flex flex-col gap-1.5">
            <label for="photo" class="text-sm font-medium text-muted">{{ __('Photo (recommandé)') }}</label>
            <input id="photo" name="photo" type="file" accept="image/*" capture="environment"
                class="rounded-2xl border border-dashed border-line bg-surface p-3 text-sm file:me-3 file:rounded-lg file:border-0 file:bg-chip file:px-3 file:py-2 file:font-semibold file:text-ink">
            <p class="text-xs text-muted">{{ __('Sur téléphone, l’appareil photo s’ouvre. La photo reste privée, visible par votre équipe seulement.') }}</p>
            @error('photo')
                <p class="text-sm font-medium text-debt">{{ $message }}</p>
            @enderror
        </div>

        <x-input name="note" :label="__('Note (optionnel)')" maxlength="255" />

        <button type="submit" class="h-12 rounded-2xl bg-accent font-bold text-on-accent transition-opacity hover:opacity-90">{{ __('Enregistrer la garantie') }}</button>
    </form>
</x-app-shell>
