@props(['title', 'active' => null, 'wide' => false, 'offline' => false])

@php
    $icons = [
        'dashboard' => 'M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z',
        'customers' => 'M9 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM2 21a7 7 0 0 1 14 0M16 3.5a4 4 0 0 1 0 9M22 21a7 7 0 0 0-4-6.3',
        'new' => 'M12 8v8M8 12h8M5 3h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z',
        'team' => 'M12 3 4 6v6c0 4.5 3.4 8.3 8 9 4.6-.7 8-4.5 8-9V6zM9 12l2 2 4-4',
        'reminders' => 'M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10.3 21a1.9 1.9 0 0 0 3.4 0',
        'admin' => 'M4 21V8l8-5 8 5v13M9 21v-6h6v6M9 10h.01M15 10h.01',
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
    ];
    if (auth()->user()->can('manage-team')) {
        $side['team'] = ['route' => 'team.index', 'label' => __('Équipe')];
    }
    $side['settings'] = ['route' => 'settings.edit', 'label' => __('Réglages')];
    if (auth()->user()->is_admin) {
        $side['admin'] = ['route' => 'admin.shops.index', 'label' => __('Administration')];
    }

    $user = auth()->user();
    $shop = $user->shop;
    $badge = \App\Support\ReminderQueue::badge($user->shop_id);
    $badges = [
        'reminders' => $badge,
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
                <x-lang-toggle size="h-10 w-full rounded-xl" class="flex-1" />
                <form method="POST" action="{{ route('logout') }}" data-logout data-pending-warning="{{ __(':count opérations hors ligne pas encore envoyées seront perdues. Se déconnecter quand même ?') }}" class="flex flex-1">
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
            {{-- Filled by offline.js: no internet, items waiting to be sent, items the server refused --}}
            <p data-offline-bar hidden role="status" data-needs-net="{{ __('Cette action a besoin d’internet.') }}" class="rounded-xl border border-late/40 bg-late/10 px-4 py-3 text-sm font-medium text-late">
                {{ __('Pas d’internet. Vous pouvez continuer : tout sera envoyé au retour de la connexion.') }}
            </p>
            <p data-pending-bar hidden role="status" class="rounded-xl bg-chip px-4 py-2 text-sm font-medium text-debt">
                <span data-pending-text data-text="{{ __(':count à envoyer') }}"></span>
                <a data-login-link hidden href="{{ route('login') }}" class="ms-2 underline">{{ __('Reconnectez-vous') }}</a>
            </p>
            <div data-rejected hidden class="flex flex-col gap-2 rounded-xl border border-late/40 bg-late/10 p-4 text-sm">
                <span class="font-semibold text-late">{{ __('Refusé par le serveur') }}</span>
                <ul data-rejected-list data-credit="{{ __('Crédit') }}" data-payment="{{ __('Paiement') }}" data-dh="{{ __('DH') }}"></ul>
                <button type="button" data-clear-rejected class="self-start font-semibold underline">{{ __('J’ai compris') }}</button>
            </div>

            @if (session('status'))
                <p role="status" class="rounded-2xl bg-chip px-4 py-3 text-sm font-medium text-pay">{{ session('status') }}</p>
            @endif

            {{-- Subscription: a reminder a week before the end, then a clear message --}}
            @php($daysLeft = $shop->daysLeft())
            @if (! $offline && $daysLeft !== null && $daysLeft >= 0 && $daysLeft <= 7)
                @php($support = config('kridi.support_phone'))
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 rounded-xl border border-line bg-surface px-4 py-3 text-sm">
                    <span class="flex-1 font-medium">
                        {{ trans_choice('Votre abonnement se termine dans :count jour.|Votre abonnement se termine dans :count jours.', $daysLeft) }}
                    </span>
                    @if ($support)
                        <a href="https://wa.me/{{ $support }}?text={{ rawurlencode(__('Bonjour, je veux renouveler Kridi pour :shop.', ['shop' => $shop->name])) }}" target="_blank" rel="noopener" class="font-semibold text-accent hover:underline">{{ __('Renouveler') }}</a>
                    @endif
                </div>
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
                        @if ($key === 'dashboard')
                            <span data-sync-badge hidden class="absolute -end-2 -top-1 min-w-4 rounded-full bg-debt px-1 text-center text-[10px] leading-4 font-bold text-paper"></span>
                        @endif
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
