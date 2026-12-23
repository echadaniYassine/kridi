@csrf

<x-input name="name" :label="__('Nom du client')" :value="$customer->name" autocomplete="off" required autofocus />
<x-input name="phone" type="tel" :label="__('Téléphone (optionnel)')" :value="$customer->phone_display" inputmode="tel" placeholder="06 12 34 56 78" dir="ltr" />

<div class="flex flex-col gap-1.5">
    <label for="note" class="text-sm font-medium text-muted">{{ __('Note (optionnel)') }}</label>
    <textarea id="note" name="note" rows="3" maxlength="500"
        class="rounded-2xl border border-line bg-surface px-4 py-3 text-base text-ink outline-none transition-colors focus:border-accent">{{ old('note', $customer->note) }}</textarea>
    @error('note')
        <p class="text-sm font-medium text-debt">{{ $message }}</p>
    @enderror
</div>

{{-- Credit rules for this customer --}}
@php
    $shopTerm = auth()->user()->shop->default_payment_term ?? \App\Enums\PaymentTerm::Days30;
    $term = old('payment_term', $customer->payment_term?->value ?? '');
    $limit = old('credit_limit', $customer->credit_limit !== null ? str_replace('.', ',', (string) $customer->credit_limit) : '');
@endphp
<fieldset class="flex flex-col gap-4 border-t border-line pt-4">
    <legend class="sr-only">{{ __('Règles de crédit') }}</legend>
    <div class="grid grid-cols-2 gap-3">
        <div class="flex flex-col gap-1.5">
            <label for="payment_term" class="text-sm font-medium text-muted">{{ __('Délai de paiement') }}</label>
            <select id="payment_term" name="payment_term"
                class="h-12 rounded-2xl border border-line bg-surface px-3 text-base text-ink outline-none focus:border-accent">
                <option value="" @selected($term === '')>{{ __('Par défaut (:term)', ['term' => $shopTerm->label()]) }}</option>
                @foreach (\App\Enums\PaymentTerm::cases() as $option)
                    <option value="{{ $option->value }}" @selected($term === $option->value)>{{ $option->label() }}</option>
                @endforeach
            </select>
            @error('payment_term')
                <p class="text-sm font-medium text-debt">{{ $message }}</p>
            @enderror
        </div>
        <x-input name="credit_limit" :label="__('Plafond de crédit (DH)')" :value="$limit" inputmode="decimal" :placeholder="__('Sans plafond')" dir="ltr" />
    </div>

    <label class="flex cursor-pointer items-start gap-3 rounded-2xl border border-line p-3">
        <input type="hidden" name="whatsapp_consent" value="0">
        <input type="checkbox" name="whatsapp_consent" value="1" @checked(old('whatsapp_consent', $customer->hasConsent()))
            class="mt-0.5 size-5 shrink-0 accent-[var(--accent)]">
        <span class="flex flex-col">
            <span class="font-medium">{{ __('Accepte les rappels WhatsApp') }}</span>
            <span class="text-sm text-muted">
                @if ($customer->hasConsent())
                    {{ __('Accord enregistré le :date.', ['date' => $customer->whatsapp_consent_at->translatedFormat('j M Y')]) }}
                @else
                    {{ __('Cochez seulement si le client a dit oui. La date est enregistrée.') }}
                @endif
            </span>
        </span>
    </label>
</fieldset>
