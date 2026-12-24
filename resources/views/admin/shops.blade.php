@use('App\Support\Money')

<x-app-shell :title="__('Administration')" active="admin" wide>
    <header class="flex flex-col gap-1">
        <h1 class="font-sans text-2xl font-semibold tracking-tight">{{ __('Magasins et abonnements') }}</h1>
        <p class="text-sm text-muted">{{ __('Paiement en espèces : enregistrez-le ici, la date de fin avance.') }}</p>
    </header>

    @include('admin._tabs', ['tab' => 'shops'])

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ([
            ['label' => __('Magasins'), 'value' => $counts['all'], 'class' => ''],
            ['label' => __('Actifs'), 'value' => $counts['active'], 'class' => 'text-pay'],
            ['label' => __('Finissent sous 7 j'), 'value' => $counts['ending'], 'class' => 'text-debt'],
            ['label' => __('Arrêtés'), 'value' => $counts['expired'], 'class' => 'text-late'],
        ] as $kpi)
            <div class="card flex flex-col gap-1 rounded-xl p-4">
                <span class="text-xs font-medium text-muted">{{ $kpi['label'] }}</span>
                <span class="text-2xl font-bold tabular-nums {{ $kpi['class'] }}">{{ $kpi['value'] }}</span>
            </div>
        @endforeach
    </div>

    <form method="GET" class="flex gap-2">
        <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Magasin ou e-mail') }}" aria-label="{{ __('Rechercher') }}"
            class="h-11 min-w-0 flex-1 rounded-xl border border-line bg-surface px-4 outline-none focus:border-accent">
        <button type="submit" class="h-11 rounded-xl border border-line px-4 font-semibold">{{ __('Rechercher') }}</button>
    </form>

    <section class="card flex flex-col overflow-hidden rounded-xl">
        @forelse ($shops as $shop)
            @php($left = $shop->daysLeft())
            <div class="flex flex-col gap-3 border-b border-line px-5 py-4 last:border-b-0 lg:flex-row lg:items-center">
                <div class="flex min-w-0 flex-1 flex-col">
                    <span class="truncate font-semibold">{{ $shop->name }} <span class="font-normal text-muted">· {{ $shop->business_type?->label() }}</span></span>
                    <span class="truncate text-sm text-muted">
                        <span dir="ltr">{{ $shop->owner?->email ?? '—' }}</span> ·
                        {{ trans_choice(':count client|:count clients', $shop->customers_count) }} ·
                        {{ __('créé le :date', ['date' => $shop->created_at->translatedFormat('j M Y')]) }}
                    </span>
                    <span class="text-sm font-medium {{ $left === null ? 'text-pay' : ($left < 0 ? 'text-late' : ($left <= 7 ? 'text-debt' : 'text-pay')) }}">
                        @if ($shop->suspended_at)
                            <span class="font-bold text-late">{{ __('Arrêté le :date', ['date' => $shop->suspended_at->translatedFormat('j M Y')]) }}</span> ·
                        @endif
                        @if ($left === null)
                            {{ __('Sans limite') }}
                        @elseif ($left < 0)
                            {{ __('Terminé le :date', ['date' => $shop->paid_until->translatedFormat('j M Y')]) }}
                        @else
                            {{ __('Payé jusqu’au :date', ['date' => $shop->paid_until->translatedFormat('j M Y')]) }} · {{ trans_choice(':count jour|:count jours', $left) }}
                        @endif
                    </span>
                </div>
                <form method="POST" action="{{ route('admin.shops.payments.store', $shop) }}" class="flex flex-wrap items-end gap-2">
                    @csrf
                    <label class="flex flex-col gap-1 text-xs text-muted">{{ __('Montant (DH)') }}
                        <input type="text" name="amount" inputmode="decimal" dir="ltr" class="h-10 w-24 rounded-lg border border-line bg-surface px-2 text-sm text-ink outline-none focus:border-accent">
                    </label>
                    <label class="flex flex-col gap-1 text-xs text-muted">{{ __('Payé jusqu’au') }}
                        <input type="date" name="paid_until" required value="{{ ($shop->paid_until && $shop->paid_until->isFuture() ? $shop->paid_until : today())->copy()->addMonthNoOverflow()->toDateString() }}"
                            class="h-10 rounded-lg border border-line bg-surface px-2 text-sm text-ink outline-none focus:border-accent">
                    </label>
                    <button type="submit" class="h-10 rounded-lg bg-accent px-3 text-sm font-semibold text-on-accent">{{ __('Enregistrer') }}</button>
                </form>
                <form method="POST" action="{{ route('admin.shops.suspension', $shop) }}" @unless ($shop->suspended_at) data-confirm="{{ __('Arrêter ce magasin maintenant ?') }}" @endunless>
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="suspended" value="{{ $shop->suspended_at ? 0 : 1 }}">
                    <button type="submit" class="h-10 rounded-lg border border-line px-3 text-sm font-semibold {{ $shop->suspended_at ? 'text-pay' : 'text-late' }}">{{ $shop->suspended_at ? __('Réactiver') : __('Arrêter') }}</button>
                </form>
            </div>
        @empty
            <p class="px-5 py-8 text-center text-sm text-muted">{{ __('Aucun magasin.') }}</p>
        @endforelse
    </section>
    {{ $shops->links() }}

    @if ($recent->isNotEmpty())
        <section class="card flex flex-col rounded-xl">
            <h2 class="border-b border-line px-5 py-4 font-sans text-base font-semibold">{{ __('Derniers paiements') }}</h2>
            @foreach ($recent as $payment)
                <p class="border-b border-line px-5 py-3 text-sm last:border-b-0">
                    <b>{{ $payment->shop?->name }}</b> ·
                    {{ $payment->amount !== null ? Money::format($payment->amount).' '.__('DH') : '—' }} ·
                    {{ __('jusqu’au :date', ['date' => $payment->paid_until->translatedFormat('j M Y')]) }}
                    <span class="text-muted">· {{ $payment->created_at->translatedFormat('j M Y') }}</span>
                </p>
            @endforeach
        </section>
    @endif
</x-app-shell>
