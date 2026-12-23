@props(['size' => 'size-11 rounded-2xl'])
{{-- One tap switches French <-> Arabic (saved on the account) --}}
@php($other = app()->getLocale() === 'ar' ? 'fr' : 'ar')
<form method="POST" action="{{ route('locale') }}" {{ $attributes->merge(['class' => 'flex']) }}>
    @csrf
    <input type="hidden" name="locale" value="{{ $other }}">
    <button type="submit" lang="{{ $other }}" aria-label="{{ $other === 'ar' ? 'العربية' : 'Français' }}"
        class="flex {{ $size }} items-center justify-center border border-line bg-surface text-sm font-bold transition-colors hover:border-accent">
        {{ $other === 'ar' ? 'ع' : 'FR' }}
    </button>
</form>
