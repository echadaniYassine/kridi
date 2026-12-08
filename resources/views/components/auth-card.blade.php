@props(['title'])

@php($otherLocale = app()->getLocale() === 'ar' ? 'fr' : 'ar')

<x-layouts.app :title="$title">
    <main class="wrap flex min-h-dvh flex-col justify-center gap-6 py-10">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="flex size-10 items-center justify-center rounded-xl bg-accent font-display text-xl font-extrabold text-on-accent">K</span>
                <span class="font-display text-xl font-extrabold">Kridi</span>
            </div>

            <form method="POST" action="{{ route('locale') }}">
                @csrf
                <input type="hidden" name="locale" value="{{ $otherLocale }}">
                <button type="submit" lang="{{ $otherLocale }}"
                    class="h-11 rounded-2xl border border-line bg-surface px-4 text-sm font-bold transition-colors hover:border-accent">
                    {{ $otherLocale === 'ar' ? 'العربية' : 'Français' }}
                </button>
            </form>
        </div>

        <section class="card flex flex-col gap-5 p-6">
            <h1 class="text-2xl">{{ $title }}</h1>

            @if (session('status'))
                <p role="status" class="rounded-2xl bg-chip px-4 py-3 text-sm font-medium text-pay">{{ session('status') }}</p>
            @endif

            {{ $slot }}
        </section>

        {{ $footer ?? '' }}
    </main>
</x-layouts.app>
