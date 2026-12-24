@csrf

<div class="grid grid-cols-2 gap-3">
    <x-input name="first_name" :label="__('Prénom')" :value="$customer->first_name" autocomplete="off" required autofocus />
    <x-input name="last_name" :label="__('Nom de famille')" :value="$customer->last_name" autocomplete="off" required />
</div>
<x-input name="phone" type="tel" :label="__('Téléphone')" :value="$customer->phone_display" inputmode="tel" placeholder="06 12 34 56 78" dir="ltr" required />
<x-input name="address" :label="__('Adresse')" :value="$customer->address" autocomplete="off" :placeholder="__('Quartier, rue, numéro')" />

<div class="flex flex-col gap-1.5">
    <label for="note" class="text-sm font-medium text-muted">{{ __('Note (optionnel)') }}</label>
    <textarea id="note" name="note" rows="2" maxlength="500"
        class="rounded-2xl border border-line bg-surface px-4 py-3 text-base text-ink outline-none transition-colors focus:border-accent">{{ old('note', $customer->note) }}</textarea>
    @error('note')
        <p class="text-sm font-medium text-late">{{ $message }}</p>
    @enderror
</div>
