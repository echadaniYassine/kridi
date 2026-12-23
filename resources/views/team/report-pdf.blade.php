@use('App\Enums\TransactionType')

@php
    $start = $isRtl ? 'right' : 'left';
    $end = $isRtl ? 'left' : 'right';
@endphp

<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: sans-serif; font-size: 10pt; color: #1f2937; }
        h1 { font-size: 16pt; margin: 0 0 2pt 0; }
        .muted { color: #6b7280; }
        .debt { color: #b45309; }
        .pay { color: #0f766e; }
        table.kpis { width: 100%; border-collapse: separate; border-spacing: 6pt; margin: 10pt -6pt 0; }
        table.kpis td { border: 1px solid #e5e7eb; border-radius: 6pt; padding: 8pt; width: 25%; }
        table.kpis .v { font-size: 13pt; font-weight: bold; }
        table.lines { width: 100%; border-collapse: collapse; margin-top: 12pt; }
        table.lines th { color: #6b7280; font-weight: normal; border-bottom: 1px solid #d1d5db; padding: 5pt 4pt; }
        table.lines td { border-bottom: 1px solid #e5e7eb; padding: 5pt 4pt; vertical-align: top; }
    </style>
</head>
<body dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
    <table width="100%">
        <tr>
            <td style="text-align: {{ $start }}; vertical-align: top;">
                <h1>{{ __('Rapport d’activité') }} · {{ $member->name }}</h1>
                <div class="muted">{{ $shop->name }} · {{ $member->role->label() }} · {{ $member->email }}</div>
            </td>
            <td style="text-align: {{ $end }}; vertical-align: top;" class="muted">
                {{ __('Du :from au :to', ['from' => $report->from->translatedFormat('j M Y'), 'to' => $report->to->translatedFormat('j M Y')]) }}<br>
                {{ __('Édité le :date', ['date' => now()->translatedFormat('j M Y, H:i')]) }}
            </td>
        </tr>
    </table>

    <table class="kpis">
        <tr>
            <td><div class="muted">{{ __('Crédits accordés') }}</div><div class="v debt">{{ $money($totals['credit']) }} {{ __('DH') }}</div><div class="muted">{{ trans_choice(':count opération|:count opérations', $totals['creditCount']) }}</div></td>
            <td><div class="muted">{{ __('Encaissements') }}</div><div class="v pay">{{ $money($totals['payment']) }} {{ __('DH') }}</div><div class="muted">{{ trans_choice(':count opération|:count opérations', $totals['paymentCount']) }}</div></td>
            <td><div class="muted">{{ __('Clients servis') }}</div><div class="v">{{ $totals['customers'] }}</div></td>
            <td><div class="muted">{{ __('Modifications') }}</div><div class="v">{{ $totals['updated'] + $totals['deleted'] }}</div><div class="muted">{{ __(':updated modifiées · :deleted supprimées', ['updated' => $totals['updated'], 'deleted' => $totals['deleted']]) }}</div></td>
        </tr>
    </table>

    <table class="lines">
        <thead>
            <tr>
                <th style="text-align: {{ $start }};">{{ __('Date') }}</th>
                <th style="text-align: {{ $start }};">{{ __('Client') }}</th>
                <th style="text-align: {{ $start }};">{{ __('Type') }}</th>
                <th style="text-align: {{ $start }};">{{ __('Note') }}</th>
                <th style="text-align: {{ $end }};">{{ __('Montant') }} ({{ __('DH') }})</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($lines as $line)
                @php($isCredit = $line->type === TransactionType::Credit)
                <tr>
                    <td style="text-align: {{ $start }};">{{ $line->occurred_at->format('d/m/Y H:i') }}</td>
                    <td style="text-align: {{ $start }};">{{ $line->customer?->name ?? '—' }}</td>
                    <td style="text-align: {{ $start }};">{{ $line->type->label() }}</td>
                    <td style="text-align: {{ $start }};" class="muted">{{ $line->note }}</td>
                    <td style="text-align: {{ $end }};" class="{{ $isCredit ? 'debt' : 'pay' }}" dir="ltr">{{ $line->type->sign() }} {{ $money($line->amount) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted" style="text-align: center;">{{ __('Aucune opération sur cette période.') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
