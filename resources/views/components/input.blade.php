@props(['name', 'label', 'type' => 'text', 'value' => null])

<div class="flex flex-col gap-1.5">
    <label for="{{ $name }}" class="text-sm font-medium text-muted">{{ $label }}</label>
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
        {{ $attributes->merge(['class' => 'h-12 rounded-2xl border border-line bg-surface px-4 text-base text-ink outline-none transition-colors focus:border-accent']) }}
    >
    @error($name)
        <p id="{{ $name }}-error" class="text-sm font-medium text-debt">{{ $message }}</p>
    @enderror
</div>
