@csrf

@php
    $type = old('type', $transaction->type?->value ?? 'credit');
    $amount = old('amount', $transaction->exists ? str_replace('.', ',', (string) $transaction->amount) : '');
@endphp

{{-- Credit / Payment toggle: real radio buttons, styled as a segmented control --}}
<fieldset class="grid grid-cols-2 gap-1.5 rounded-2xl border border-line bg-surface p-1.5">
    <legend class="sr-only">{{ __('Type d’opération') }}</legend>
    <label class="cursor-pointer">
        <input type="radio" name="type" value="credit" class="peer sr-only" @checked($type === 'credit')>
        <span class="flex h-12 items-center justify-center rounded-xl font-bold text-muted transition-colors peer-checked:bg-debt peer-checked:text-on-accent peer-focus-visible:ring-2 peer-focus-visible:ring-accent">
            {{ __('Crédit (il prend)') }}
        </span>
    </label>
    <label class="cursor-pointer">
        <input type="radio" name="type" value="payment" class="peer sr-only" @checked($type === 'payment')>
        <span class="flex h-12 items-center justify-center rounded-xl font-bold text-muted transition-colors peer-checked:bg-pay peer-checked:text-on-accent peer-focus-visible:ring-2 peer-focus-visible:ring-accent">
            {{ __('Paiement (il paie)') }}
        </span>
    </label>
</fieldset>
@error('type')
    <p class="text-sm font-medium text-debt">{{ $message }}</p>
@enderror

<div class="card flex flex-col gap-1.5 p-4">
    <label for="amount" class="text-sm font-medium text-muted">{{ __('Montant') }}</label>
    <div class="flex items-baseline gap-2">
        <input id="amount" name="amount" type="text" inputmode="decimal" autocomplete="off" required autofocus
            value="{{ $amount }}" placeholder="0,00" dir="ltr"
            @error('amount') aria-invalid="true" aria-describedby="amount-error" @enderror
            class="min-w-0 flex-1 bg-transparent font-display text-4xl font-extrabold text-ink outline-none placeholder:text-muted">
        <span class="text-lg font-bold text-muted">{{ __('DH') }}</span>
    </div>
    @error('amount')
        <p id="amount-error" class="text-sm font-medium text-debt">{{ $message }}</p>
    @enderror
</div>

<div class="grid grid-cols-5 gap-2" aria-label="{{ __('Ajouter rapidement') }}">
    @foreach ([10, 20, 50, 100, 200] as $step)
        <button type="button" data-add-amount="{{ $step }}" class="h-11 rounded-xl bg-chip text-sm font-bold" dir="ltr">+{{ $step }}</button>
    @endforeach
</div>

<div class="grid grid-cols-2 gap-3">
    <x-input name="date" type="date" :label="__('Date')" :value="$transaction->occurred_at?->format('Y-m-d')" max="{{ now()->format('Y-m-d') }}" required />
    <x-input name="note" :label="__('Note (optionnel)')" :value="$transaction->note" :placeholder="__('Ex. lait, pain')" maxlength="255" />
</div>

{{-- Live preview, updated by resources/js/app.js --}}
<div class="flex items-center justify-between rounded-2xl border border-dashed border-line px-4 py-3"
    data-balance-preview data-base="{{ $baseBalance }}">
    <span class="text-sm text-muted">{{ __('Nouveau solde') }}</span>
    <span class="font-bold tabular-nums" dir="ltr"><span data-new-balance>{{ \App\Support\Money::format($baseBalance) }}</span> {{ __('DH') }}</span>
</div>
