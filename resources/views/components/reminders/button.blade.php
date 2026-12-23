@props(['customer', 'locale', 'label' => null, 'compact' => false])

{{-- Logs the reminder, then opens WhatsApp in a new tab with the message ready --}}
<form method="POST" action="{{ route('customers.remind', $customer) }}" target="_blank" data-no-lock {{ $attributes->only('class') }}>
    @csrf
    <input type="hidden" name="locale" value="{{ $locale }}">
    <button type="submit" lang="{{ $locale }}"
        @if ($attributes->has('aria-label')) aria-label="{{ $attributes->get('aria-label') }}" @endif
        class="{{ $compact
            ? 'font-bold text-pay hover:underline'
            : 'flex h-10 w-full items-center justify-center gap-2 rounded-lg border border-line px-3 text-sm font-semibold text-pay transition-colors hover:border-pay' }}">
        @unless ($compact)
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.4 8.4 0 0 1-12.4 7.4L3 21l2.1-5.4A8.4 8.4 0 1 1 21 11.5z"/></svg>
        @endunless
        {{ $label ?? __('Relancer') }}
    </button>
</form>
