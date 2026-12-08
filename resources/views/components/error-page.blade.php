@props(['code', 'title', 'message'])

<x-layouts.app :title="$title">
    <main class="wrap flex min-h-dvh flex-col items-center justify-center gap-4 py-10 text-center">
        <span class="font-display text-6xl font-extrabold text-accent">{{ $code }}</span>
        <h1 class="text-2xl">{{ $title }}</h1>
        <p class="max-w-xs text-muted">{{ $message }}</p>
        <a href="{{ url('/') }}" class="mt-2 flex h-12 items-center rounded-2xl bg-accent px-6 font-bold text-on-accent transition-opacity hover:opacity-90">
            {{ __('Retour à l’accueil') }}
        </a>
    </main>
</x-layouts.app>