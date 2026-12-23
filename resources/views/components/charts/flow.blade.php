@props(['days'])
@use('App\Support\Money')

@php
    $max = max(1, $days->max(fn ($d) => max($d['credit'], $d['payment'])));
    $creditSum = $days->sum('credit');
    $paymentSum = $days->sum('payment');
@endphp

{{-- Credits vs payments, last 14 days. Bars rise on load; hover a day to see its numbers. --}}
<section {{ $attributes->merge(['class' => 'card flex flex-col gap-4 p-5']) }}>
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="flex flex-col">
            <h2 class="text-lg">{{ __('Crédits et paiements') }}</h2>
            <span class="text-sm text-muted">{{ __('14 derniers jours') }}</span>
        </div>
        <div class="flex gap-4 text-sm">
            <span class="flex items-center gap-1.5"><span class="size-3 rounded-sm bg-debt"></span>{{ __('Crédits') }} <b class="tabular-nums" dir="ltr">{{ Money::format($creditSum) }}</b></span>
            <span class="flex items-center gap-1.5"><span class="size-3 rounded-sm bg-pay"></span>{{ __('Paiements') }} <b class="tabular-nums" dir="ltr">{{ Money::format($paymentSum) }}</b></span>
        </div>
    </div>

    <div class="chart-stage">
        <div class="chart-floor flex h-44 items-end gap-1.5 border-b border-line pb-px sm:gap-2.5" role="img"
            aria-label="{{ __('Crédits :credit DH, paiements :payment DH sur 14 jours', ['credit' => Money::format($creditSum), 'payment' => Money::format($paymentSum)]) }}">
            @foreach ($days as $i => $day)
                <div class="group relative flex h-full flex-1 items-end justify-center gap-0.5" tabindex="0">
                    <span class="bar3d bar3d-debt" style="height: {{ max(2, round($day['credit'] / $max * 100, 1)) }}%; animation-delay: {{ $i * 45 }}ms"></span>
                    <span class="bar3d bar3d-pay" style="height: {{ max(2, round($day['payment'] / $max * 100, 1)) }}%; animation-delay: {{ $i * 45 + 90 }}ms"></span>

                    <span class="pointer-events-none absolute bottom-full z-10 mb-2 hidden w-max flex-col rounded-xl border border-line bg-surface px-3 py-2 text-xs shadow-xl group-hover:flex group-focus:flex">
                        <b>{{ $day['date']->translatedFormat('l j M') }}</b>
                        <span class="text-debt" dir="ltr">+ {{ Money::format($day['credit']) }}</span>
                        <span class="text-pay" dir="ltr">− {{ Money::format($day['payment']) }}</span>
                    </span>
                </div>
            @endforeach
        </div>
    </div>

    <div class="flex justify-between text-xs text-muted">
        <span>{{ $days->first()['date']->translatedFormat('j M') }}</span>
        <span>{{ __('Aujourd’hui') }}</span>
    </div>
</section>
