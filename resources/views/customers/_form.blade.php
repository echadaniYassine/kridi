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
