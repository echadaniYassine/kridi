@props(['split', 'total'])
@use('App\Support\Money')

@php
    $colors = ['var(--debt)', 'var(--pay)', 'var(--accent)', 'var(--late, #ff8a8a)', 'var(--muted)'];
    $sum = max(0.01, $split->sum('value'));
    $stops = [];
    $at = 0;
    foreach ($split as $i => $part) {
        $next = $at + $part['value'] / $sum * 100;
        $stops[] = $colors[$i % count($colors)].' '.round($at, 2).'% '.round($next, 2).'%';
        $at = $next;
    }
    $gradient = $stops ? 'conic-gradient('.implode(', ', $stops).')' : 'conic-gradient(var(--line) 0 100%)';
@endphp

{{-- Who holds the debt: a tilted 3D ring that spins in, legend on the side --}}
<section {{ $attributes->merge(['class' => 'card flex flex-col gap-4 p-5']) }}>
    <div class="flex flex-col">
        <h2 class="text-lg">{{ __('Qui doit quoi') }}</h2>
        <span class="text-sm text-muted">{{ __('Part de chaque client dans le total') }}</span>
    </div>

    <div class="flex items-center gap-5">
        <div class="donut-stage shrink-0">
            <div class="donut3d" style="--ring: {{ $gradient }}" role="img"
                aria-label="{{ __('Total à recevoir') }} {{ Money::format($total) }} {{ __('DH') }}"><div class="donut-ring"></div></div>
        </div>

        <ul class="flex min-w-0 flex-1 flex-col gap-2 text-sm">
            @forelse ($split as $i => $part)
                <li class="flex items-center gap-2">
                    <span class="size-3 shrink-0 rounded-sm" style="background: {{ $colors[$i % count($colors)] }}"></span>
                    <span class="min-w-0 flex-1 truncate">{{ $part['label'] }}</span>
                    <span class="font-bold tabular-nums">{{ round($part['value'] / $sum * 100) }} %</span>
                </li>
            @empty
                <li class="text-muted">{{ __('Personne ne doit rien.') }}</li>
            @endforelse
        </ul>
    </div>
</section>
