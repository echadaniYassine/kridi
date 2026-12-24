@props(['series', 'range', 'ranges', 'period', 'rangeRoute' => 'dashboard', 'rangeParams' => []])
@use('App\Support\Money')

@php
    // Round the top of the scale to a clean number: 1 000, 2 500, 5 000...
    $peak = max(1, $series->max(fn ($p) => max($p['credit'], $p['payment'])));
    $magnitude = 10 ** floor(log10($peak));
    $top = collect([1, 2, 2.5, 5, 10])->map(fn ($m) => $m * $magnitude)->first(fn ($v) => $v >= $peak);
    $ticks = collect([1, 0.75, 0.5, 0.25, 0])->map(fn ($f) => $top * $f);

    $count = $series->count();
    $x = fn (int $i) => $count > 1 ? round($i / ($count - 1) * 100, 3) : 50;
    $y = fn (float $v) => round(100 - $v / $top * 100, 3);

    // Smooth curve that never overshoots: each segment bends at its horizontal middle
    $line = function (string $key) use ($series, $x, $y) {
        $points = $series->values();
        $path = 'M'.$x(0).' '.$y($points[0][$key]);
        for ($i = 1; $i < $points->count(); $i++) {
            [$x0, $y0, $x1, $y1] = [$x($i - 1), $y($points[$i - 1][$key]), $x($i), $y($points[$i][$key])];
            $mid = round(($x0 + $x1) / 2, 3);
            $path .= " C{$mid} {$y0} {$mid} {$y1} {$x1} {$y1}";
        }

        return $path;
    };
    $area = fn (string $key) => $line($key).' L100 100 L0 100 Z';

    // What the hover tooltip reads (already formatted, so JS does no money math)
    $points = $series->values()->map(fn ($p) => [
        'd' => $p['date']->translatedFormat('D j M'),
        'c' => Money::format($p['credit']),
        'p' => Money::format($p['payment']),
        'yc' => $y($p['credit']),
        'yp' => $y($p['payment']),
    ]);

    $labelEvery = max(1, (int) ceil($count / 6));
    $short = fn (float $v) => $v >= 1000 ? rtrim(rtrim(number_format($v / 1000, 1, ',', ''), '0'), ',').' k' : (string) round($v);
@endphp

<section {{ $attributes->merge(['class' => 'card flex flex-col']) }}>
    <header class="flex flex-wrap items-start justify-between gap-3 border-b border-line px-5 py-4">
        <div class="flex flex-col gap-0.5">
            <h2 class="font-sans text-base font-semibold">{{ __('Crédits et encaissements') }}</h2>
            <p class="text-sm text-muted">{{ __(':days derniers jours', ['days' => $range]) }}</p>
        </div>
        <nav class="flex rounded-lg border border-line p-0.5 text-xs font-medium" aria-label="{{ __('Période') }}">
            @foreach ($ranges as $option)
                <a href="{{ route($rangeRoute, [...$rangeParams, 'range' => $option]) }}" @if ($option === $range) aria-current="true" @endif
                    class="rounded-md px-2.5 py-1 {{ $option === $range ? 'bg-chip text-ink' : 'text-muted hover:text-ink' }}">
                    {{ __(':days j', ['days' => $option]) }}
                </a>
            @endforeach
        </nav>
    </header>

    <div class="grid grid-cols-2 border-b border-line">
        <div class="flex flex-col gap-0.5 border-e border-line px-5 py-3">
            <span class="flex items-center gap-1.5 text-xs text-muted"><span class="size-2 rounded-full bg-accent"></span>{{ __('Crédits accordés') }}</span>
            <span class="text-lg font-semibold tabular-nums" dir="ltr">{{ Money::format($period['credit']) }} <span class="text-xs font-normal text-muted">{{ __('DH') }}</span></span>
        </div>
        <div class="flex flex-col gap-0.5 px-5 py-3">
            <span class="flex items-center gap-1.5 text-xs text-muted"><span class="size-2 rounded-full bg-pay"></span>{{ __('Encaissements') }}</span>
            <span class="text-lg font-semibold tabular-nums" dir="ltr">{{ Money::format($period['payment']) }} <span class="text-xs font-normal text-muted">{{ __('DH') }}</span></span>
        </div>
    </div>

    <div class="flex gap-2 px-5 pt-5 pb-3" dir="ltr">
        {{-- Y axis --}}
        <div class="relative h-52 w-9 shrink-0 text-end text-[11px] text-muted tabular-nums" aria-hidden="true">
            @foreach ($ticks as $i => $tick)
                <span class="absolute end-0 -translate-y-1/2" style="top: {{ $i * 25 }}%">{{ $short($tick) }}</span>
            @endforeach
        </div>

        <div class="flex min-w-0 flex-1 flex-col gap-2">
            <div class="relative h-52" data-area-chart data-points='@json($points)'>
                {{-- grid --}}
                @foreach ($ticks as $i => $tick)
                    <span class="absolute inset-x-0 border-t border-line {{ $i < 4 ? 'border-dashed' : '' }}" style="top: {{ $i * 25 }}%" aria-hidden="true"></span>
                @endforeach

                <svg class="absolute inset-0 size-full overflow-visible" viewBox="0 0 100 100" preserveAspectRatio="none" role="img"
                    aria-label="{{ __('Crédits accordés') }} {{ Money::format($period['credit']) }} {{ __('DH') }}, {{ __('Encaissements') }} {{ Money::format($period['payment']) }} {{ __('DH') }}">
                    <defs>
                        <linearGradient id="fill-credit" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="var(--accent)" stop-opacity="0.28"/>
                            <stop offset="100%" stop-color="var(--accent)" stop-opacity="0"/>
                        </linearGradient>
                        <linearGradient id="fill-payment" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="var(--pay)" stop-opacity="0.28"/>
                            <stop offset="100%" stop-color="var(--pay)" stop-opacity="0"/>
                        </linearGradient>
                    </defs>
                    <path d="{{ $area('credit') }}" fill="url(#fill-credit)"/>
                    <path d="{{ $area('payment') }}" fill="url(#fill-payment)"/>
                    <path d="{{ $line('credit') }}" class="chart-line" stroke="var(--accent)"/>
                    <path d="{{ $line('payment') }}" class="chart-line" stroke="var(--pay)"/>
                </svg>

                {{-- hover: guide line, two dots, tooltip (filled by app.js) --}}
                <div data-guide class="pointer-events-none absolute inset-y-0 hidden w-px bg-muted/40">
                    <span data-dot-c class="absolute -left-[4px] size-[9px] -translate-y-1/2 rounded-full border-2 border-surface bg-accent"></span>
                    <span data-dot-p class="absolute -left-[4px] size-[9px] -translate-y-1/2 rounded-full border-2 border-surface bg-pay"></span>
                </div>
                <div data-tip class="pointer-events-none absolute top-0 z-10 hidden min-w-40 flex-col gap-1 rounded-lg border border-line bg-surface px-3 py-2 text-xs shadow-lg">
                    <b data-tip-d class="font-semibold"></b>
                    <span class="flex items-center justify-between gap-4"><span class="flex items-center gap-1.5 text-muted"><span class="size-2 rounded-full bg-accent"></span>{{ __('Crédits') }}</span><b data-tip-c class="tabular-nums"></b></span>
                    <span class="flex items-center justify-between gap-4"><span class="flex items-center gap-1.5 text-muted"><span class="size-2 rounded-full bg-pay"></span>{{ __('Encaissements') }}</span><b data-tip-p class="tabular-nums"></b></span>
                </div>
            </div>

            {{-- X axis: about 6 dates on computer, 3 on phone --}}
            <div class="relative h-4 text-[11px] text-muted">
                @php($shown = 0)
                @foreach ($series->values() as $i => $point)
                    @php($isLast = $i === $count - 1)
                    @if (($i % $labelEvery === 0 && $count - 1 - $i >= $labelEvery / 2) || $isLast)
                        <span class="absolute whitespace-nowrap {{ $i === 0 ? '' : ($isLast ? '-translate-x-full' : '-translate-x-1/2') }} {{ ! $isLast && $shown % 2 === 1 ? 'hidden sm:block' : '' }}" style="left: {{ $x($i) }}%">
                            {{ $point['date']->translatedFormat('j M') }}
                        </span>
                        @php($shown++)
                    @endif
                @endforeach
            </div>
        </div>
    </div>
</section>
