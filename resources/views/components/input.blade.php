@props(['name', 'label', 'type' => 'text', 'value' => null, 'bag' => 'default'])

<div class="flex flex-col gap-1.5">
    <label for="{{ $bag }}-{{ $name }}" class="text-sm font-medium text-muted">{{ $label }}</label>
    <input
        id="{{ $bag }}-{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'password') value="{{ $bag === 'default' || $errors->getBag($bag)->any() ? old($name, $value) : $value }}" @endif
        @error($name, $bag) aria-invalid="true" aria-describedby="{{ $bag }}-{{ $name }}-error" @enderror
        {{ $attributes->merge(['class' => 'h-12 rounded-2xl border border-line bg-surface px-4 text-base text-ink outline-none transition-colors focus:border-accent']) }}
    >
    @error($name, $bag)
        <p id="{{ $bag }}-{{ $name }}-error" class="text-sm font-medium text-late">{{ $message }}</p>
    @enderror
</div>
