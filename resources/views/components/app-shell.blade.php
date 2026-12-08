@props(['title', 'active' => null])

@php
    $links = [
        'dashboard' => ['route' => 'dashboard', 'label' => __('Accueil'), 'icon' => 'M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z'],
        'customers' => ['route' => 'customers.index', 'label' => __('Clients'), 'icon' => 'M9 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM2 21a7 7 0 0 1 14 0M16 3.5a4 4 0 0 1 0 9M22 21a7 7 0 0 0-4-6.3'],
        'new' => ['route' => 'customers.create', 'label' => __('Nouveau'), 'icon' => 'M12 8v8M8 12h8M5 3h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z'],
        'settings' => ['route' => 'settings.edit', 'label' => __('Réglages'), 'icon' => 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM12 2v3M12 19v3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M2 12h3M19 12h3M4.9 19.1 7 17M17 7l2.1-2.1'],
    ];
@endphp

<x-layouts.app :title="$title">
    <div class="wrap flex min-h-dvh flex-col gap-5 pt-5 pb-28">
        @if (session('status'))
            <p role="status" class="rounded-2xl bg-chip px-4 py-3 text-sm font-medium text-pay">{{ session('status') }}</p>
        @endif

        {{ $slot }}
    </div>

    <nav aria-label="{{ __('Navigation principale') }}" class="fixed inset-x-0 bottom-0 border-t border-line bg-surface">
        <div class="mx-auto grid max-w-md grid-cols-4 px-3 pt-2 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
            @foreach ($links as $key => $link)
                <a href="{{ route($link['route']) }}" @if ($active === $key) aria-current="page" @endif
                    class="flex min-h-12 flex-col items-center justify-center gap-1 text-xs {{ $active === $key ? 'font-bold text-accent' : 'font-medium text-muted' }}">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $link['icon'] }}"/></svg>
                    {{ $link['label'] }}
                </a>
            @endforeach
        </div>
    </nav>
</x-layouts.app>
