@use('App\Support\Money')

<x-app-shell :title="__('Vue d’ensemble')" active="dashboard" wide>
    <header class="flex flex-col gap-1">
        <h1 class="font-sans text-2xl font-semibold tracking-tight">{{ __('Vue d’ensemble') }}</h1>
        <p class="text-sm text-muted">{{ now()->translatedFormat('l j F Y') }}</p>
    </header>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-3">
        @foreach ([
            [__('Magasins'), $stats['shops'], 'admin.shops.index', ''],
            [__('Actifs'), $stats['active'], 'admin.shops.index', 'text-pay'],
            [__('Arrêtés'), $stats['stopped'], 'admin.shops.index', $stats['stopped'] ? 'text-late' : ''],
            [__('Encaissé ce mois'), Money::format($stats['revenue']).' '.__('DH'), 'admin.shops.index', ''],
            [__('Comptes'), $stats['accounts'], 'admin.users.index', ''],
            [__('Connectés sous 24 h'), $stats['online'], 'admin.users.index', ''],
        ] as [$label, $value, $route, $class])
            <a href="{{ route($route) }}" class="card flex flex-col gap-1 rounded-xl p-4 transition-colors hover:border-accent">
                <span class="text-xs font-medium text-muted">{{ $label }}</span>
                <span class="text-2xl font-bold tabular-nums {{ $class }}">{{ $value }}</span>
            </a>
        @endforeach
    </div>

    <div class="flex flex-col gap-4 lg:grid lg:grid-cols-3 lg:items-start">
        <section class="card flex flex-col rounded-xl">
            <h2 class="border-b border-line px-5 py-4 font-sans text-base font-semibold">{{ __('Finissent sous 7 j') }}</h2>
            @forelse ($ending as $shop)
                <a href="{{ route('admin.shops.index', ['q' => $shop->name]) }}" class="flex justify-between gap-3 border-b border-line px-5 py-3 text-sm last:border-b-0 hover:bg-chip">
                    <span class="truncate font-medium">{{ $shop->name }}</span>
                    <span class="shrink-0 text-muted">{{ $shop->paid_until->translatedFormat('j M') }}</span>
                </a>
            @empty
                <p class="px-5 py-6 text-center text-sm text-muted">{{ __('Aucun magasin.') }}</p>
            @endforelse
        </section>

        <section class="card flex flex-col rounded-xl">
            <h2 class="border-b border-line px-5 py-4 font-sans text-base font-semibold">{{ __('Derniers paiements') }}</h2>
            @forelse ($payments as $payment)
                <p class="flex justify-between gap-3 border-b border-line px-5 py-3 text-sm last:border-b-0">
                    <span class="truncate font-medium">{{ $payment->shop?->name }}</span>
                    <span class="shrink-0 text-muted">{{ $payment->amount !== null ? Money::format($payment->amount).' '.__('DH') : '—' }}</span>
                </p>
            @empty
                <p class="px-5 py-6 text-center text-sm text-muted">{{ __('Aucun paiement.') }}</p>
            @endforelse
        </section>

        <section class="card flex flex-col rounded-xl">
            <h2 class="border-b border-line px-5 py-4 font-sans text-base font-semibold">{{ __('Dernières connexions') }}</h2>
            @forelse ($connections as $connection)
                <a href="{{ route('admin.users.show', $connection->user) }}" class="flex flex-col border-b border-line px-5 py-3 text-sm last:border-b-0 hover:bg-chip">
                    <span class="flex justify-between gap-3"><span class="truncate font-medium">{{ $connection->user->name }}</span><span class="shrink-0 text-muted">{{ $connection->last_seen_at->diffForHumans() }}</span></span>
                    <span class="truncate text-xs text-muted"><span dir="ltr">{{ $connection->ip }}</span> · {{ $connection->device() }}</span>
                </a>
            @empty
                <p class="px-5 py-6 text-center text-sm text-muted">{{ __('Jamais connecté') }}</p>
            @endforelse
        </section>
    </div>
</x-app-shell>
