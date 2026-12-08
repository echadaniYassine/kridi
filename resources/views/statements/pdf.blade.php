@use('App\Enums\TransactionType')
@use('App\Support\Money')

@php
    $nbsp = "\u{00A0}"; // mPDF fonts have no narrow no-break space
    $start = $isRtl ? 'right' : 'left';
    $end = $isRtl ? 'left' : 'right';
@endphp

<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: sans-serif; font-size: 10pt; color: #2b1405; }
        h1 { font-size: 16pt; margin: 0 0 2pt 0; }
        .muted { color: #7a5236; }
        .debt { color: #b45309; }
        .pay { color: #0f766e; }
        table.lines { width: 100%; border-collapse: collapse; margin-top: 12pt; }
        table.lines th { color: #7a5236; font-weight: normal; border-bottom: 1px solid #e3c9a5; padding: 5pt 4pt; }
        table.lines td { border-bottom: 1px solid #f1dcc0; padding: 5pt 4pt; vertical-align: top; }
        .summary td { padding: 2pt 12pt 2pt 0; }
    </style>
</head>
<body dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
    <table width="100%">
        <tr>
            <td style="text-align: {{ $start }}; vertical-align: top;">
                <h1>{{ $shop->shop_name }}</h1>
                <div class="muted">{{ __('Relevé de compte') }}</div>
            </td>
            <td style="text-align: {{ $end }}; vertical-align: top;">
                <div><b>{{ $customer->name }}</b></div>
                @if ($customer->phone)
                    {{-- dots, not spaces: mPDF reverses space-separated digit groups (checked in a real render) --}}
                    <div class="muted">{{ str_replace(' ', '.', $customer->phone_display) }}</div>
                @endif
                <div class="muted">{{ __('Édité le :date', ['date' => now()->translatedFormat('j F Y')]) }}</div>
            </td>
        </tr>
    </table>

    <table class="summary" style="margin-top: 12pt;">
        <tr>
            <td class="muted">{{ __('Crédits') }}</td>
            <td class="muted">{{ __('Paiements') }}</td>
            <td class="muted">{{ __('Solde') }}</td>
        </tr>
        <tr>
            <td><b>{{ Money::format($totals['credit'], $nbsp) }}</b></td>
            <td><b>{{ Money::format($totals['payment'], $nbsp) }}</b></td>
            <td class="debt"><b>{{ Money::format($totals['balance'], $nbsp) }} {{ __('DH') }}</b></td>
        </tr>
    </table>

    <table class="lines">
        <thead>
            <tr>
                <th style="text-align: {{ $start }};">{{ __('Date') }}</th>
                <th style="text-align: {{ $start }};">{{ __('Opération') }}</th>
                <th style="text-align: {{ $end }};">{{ __('Montant') }}</th>
                <th style="text-align: {{ $end }};">{{ __('Solde') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                @php($t = $row['transaction'])
                <tr>
                    <td style="text-align: {{ $start }};">{{ $t->occurred_at->translatedFormat('j M Y') }}</td>
                    <td style="text-align: {{ $start }};"><b>{{ $t->type->label() }}</b>@if ($t->note) <span class="muted">· {{ $t->note }}</span>@endif</td>
                    <td style="text-align: {{ $end }};" class="{{ $t->type === TransactionType::Credit ? 'debt' : 'pay' }}">{{ $t->type->sign() }}{{ Money::format($t->amount, $nbsp) }}</td>
                    <td style="text-align: {{ $end }};"><b>{{ Money::format($row['running'], $nbsp) }}</b></td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted" style="text-align: center;">{{ __('Aucune opération pour le moment.') }}</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="muted" style="font-size: 8pt; margin-top: 14pt;">{{ __('Montants en dirhams (DH). Document généré par Kridi.') }}</p>
</body>
</html>
