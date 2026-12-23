@props(['title', 'active' => null, 'wide' => false])

@php
    $icons = [
        'dashboard' => 'M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z',
        'customers' => 'M9 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM2 21a7 7 0 0 1 14 0M16 3.5a4 4 0 0 1 0 9M22 21a7 7 0 0 0-4-6.3',
        'new' => 'M12 8v8M8 12h8M5 3h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z',
        'team' => 'M12 3 4 6v6c0 4.5 3.4 8.3 8 9 4.6-.7 8-4.5 8-9V6zM9 12l2 2 4-4',
        'guarantees' => 'M2 7a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2zM6 15h6M15 11h3',
        'reminders' => 'M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10.3 21a1.9 1.9 0 0 0 3.4 0',
        'settings' => 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM12 2v3M12 19v3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M2 12h3M19 12h3M4.9 19.1 7 17M17 7l2.1-2.1',
    ];

    // Phone: 4 tabs at the bottom. Computer: the same links in a sidebar, plus Team for the owner.
    $tabs = [
        'dashboard' => ['route' => 'dashboard', 'label' => __('Accueil')],
        'customers' => ['route' => 'customers.index', 'label' => __('Clients')],
        'new' => ['route' => 'customers.create', 'label' => __('Nouveau')],
        'reminders' => ['route' => 'reminders.index', 'label' => __('Relances')],
        'settings' => ['route' => 'settings.edit', 'label' => __('Réglages')],
    ];

    $side = [
        'dashboard' => ['route' => 'dashboard', 'label' => __('Accueil')],
        'customers' => ['route' => 'customers.index', 'label' => __('Clients')],
        'new' => ['route' => 'customers.create', 'label' => __('Nouveau client')],
        'reminders' => ['route' => 'reminders.index', 'label' => __('Relances')],
        'guarantees' => ['route' => 'guarantees.index', 'label' => __('Chèques')],
    ];
    if (auth()->user()->can('manage-team')) {
        $side['team'] = ['route' => 'team.index', 'label' => __('Équipe')];
    }
    $side['settings'] = ['route' => 'settings.edit', 'label' => __('Réglages')];

    $user = auth()->user();
    $shop = $user->shop;
    $badge = \App\Support\ReminderQueue::badge($user->shop_id);
    $badges = [
        'reminders' => $badge,
        'guarantees' => \App\Models\Guarantee::query()->where('status', 'pending')->whereNotNull('due_date')
            ->whereDate('due_date', '<=', today()->addDays(\App\Models\Guarantee::DUE_SOON_DAYS))->count(),
    ];
@endphp

<x-layouts.app :title="$title">
    {{-- Computer sidebar (hidden on phones) --}}
    <aside class="fixed inset-y-0 start-0 hidden w-60 flex-col gap-1.5 border-e border-line bg-surface px-4 py-6 lg:flex">
        <div class="flex items-center gap-2.5 px-2 pb-5">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-accent font-display text-xl font-extrabold text-on-accent">K</span>
            <span class="flex min-w-0 flex-col">
                <span class="truncate text-sm font-bold">{{ $shop->name }}</span>
                <span class="truncate text-xs text-muted">{{ $shop->business_type->label() }} · {{ $user->role->label() }}</span>
            </span>
        </div>

        <nav aria-label="{{ __('Navigation principale') }}" class="flex flex-col gap-1">
            @foreach ($side as $key => $link)
                <a href="{{ route($link['route']) }}" @if ($active === $key) aria-current="page" @endif
                    class="flex h-11 items-center gap-3 rounded-xl px-3 text-sm transition-colors {{ $active === $key ? 'bg-chip font-bold text-ink' : 'font-medium text-muted hover:bg-chip hover:text-ink' }}">
                    <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icons[$key] }}"/></svg>
                    <span class="flex-1">{{ $link['label'] }}</span>
                    @if (($badges[$key] ?? 0) > 0)
                        <span class="rounded-md px-1.5 text-xs font-bold {{ $key === 'reminders' ? 'bg-late/15 text-late' : 'bg-debt/15 text-debt' }}">{{ $badges[$key] }}</span>
                    @endif
                </a>
            @endforeach
        </nav>

        <div class="mt-auto flex flex-col gap-2 border-t border-line pt-4">
            <span class="truncate px-3 text-xs text-muted">{{ $user->email }}</span>
            <div class="flex gap-2">
                <button type="button" data-theme-toggle aria-label="{{ __('Thème') }}"
                    class="flex h-10 flex-1 items-center justify-center rounded-xl border border-line transition-colors hover:border-accent">
                    <svg class="hidden size-5 dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                    <svg class="size-5 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
                </button>
                <form method="POST" action="{{ route('logout') }}" class="flex flex-1">
                    @csrf
                    <button type="submit" aria-label="{{ __('Déconnexion') }}"
                        class="flex h-10 flex-1 items-center justify-center rounded-xl border border-line transition-colors hover:border-accent">
                        <svg class="size-5 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div class="lg:ps-60">
        <div class="mx-auto flex min-h-dvh w-full max-w-md flex-col gap-5 px-5 pt-5 pb-28 lg:px-8 lg:pt-8 lg:pb-12 {{ $wide ? 'lg:max-w-6xl' : 'lg:max-w-2xl' }}">
            @if (session('status'))
                <p role="status" class="rounded-2xl bg-chip px-4 py-3 text-sm font-medium text-pay">{{ session('status') }}</p>
            @endif

            {{ $slot }}
        </div>
    </div>

    {{-- Phone tab bar (hidden on computers) --}}
    <nav aria-label="{{ __('Navigation principale') }}" class="fixed inset-x-0 bottom-0 border-t border-line bg-surface lg:hidden">
        <div class="mx-auto grid max-w-md grid-cols-5 px-2 pt-2 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
            @foreach ($tabs as $key => $link)
                @php($on = $active === $key || ($key === 'settings' && $active === 'team'))
                <a href="{{ route($link['route']) }}" @if ($on) aria-current="page" @endif
                    class="flex min-h-12 flex-col items-center justify-center gap-1 text-xs {{ $on ? 'font-bold text-accent' : 'font-medium text-muted' }}">
                    <span class="relative">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icons[$key] }}"/></svg>
                        @if ($key === 'reminders' && $badge > 0)
                            <span class="absolute -end-2 -top-1 min-w-4 rounded-full bg-late px-1 text-center text-[10px] leading-4 font-bold text-paper">{{ $badge }}</span>
                        @endif
                    </span>
                    {{ $link['label'] }}
                </a>
            @endforeach
        </div>
    </nav>
</x-layouts.app>
