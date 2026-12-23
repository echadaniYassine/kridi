@use('App\Support\Money')

@php
    $nbsp = "\u{00A0}"; // mPDF fonts have no narrow no-break space
    $start = $isRtl ? 'right' : 'left';
    $end = $isRtl ? 'left' : 'right';
    $money = fn ($amount) => Money::format($amount, $nbsp);
    $date = fn (string $at) => \Illuminate\Support\Carbon::parse($at)->translatedFormat('j M Y');
    $period = ucfirst($receipt->month->translatedFormat('F Y'));
@endphp

<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: sans-serif; font-size: 10pt; color: #2b1405; }
        h1 { font-size: 16pt; margin: 0 0 2pt 0; }
        h2 { font-size: 11pt; margin: 16pt 0 4pt 0; }
        .muted { color: #7a5236; }
        .pay { color: #0f766e; }
        .late { color: #b91c1c; }
        .box { border: 1px solid #e3c9a5; padding: 8pt 10pt; margin-top: 12pt; }
        .box td { padding: 3pt 0; }
        table.lines { width: 100%; border-collapse: collapse; }
        table.lines th { color: #7a5236; font-weight: normal; border-bottom: 1px solid #e3c9a5; padding: 4pt; }
        table.lines td { border-bottom: 1px solid #f1dcc0; padding: 4pt; vertical-align: top; }
        .stamp { font-size: 12pt; font-weight: bold; }
    </style>
</head>
<body dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
    <table width="100%">
        <tr>
            <td style="text-align: {{ $start }}; vertical-align: top;">
                <h1>{{ $shop->name }}</h1>
                <div class="muted">{{ $shop->business_type?->label() }}</div>
            </td>
            <td style="text-align: {{ $end }}; vertical-align: top;">
                <div style="font-size: 13pt;"><b>{{ __('Reçu de paiement') }}</b></div>
                <div class="muted">{{ $period }}</div>
            </td>
        </tr>
    </table>

    <table width="100%" style="margin-top: 10pt;">
        <tr>
            <td style="text-align: {{ $start }};">
                <div><b>{{ $customer->name }}</b></div>
                @if ($customer->phone)
                    {{-- dots, not spaces: mPDF reverses space-separated digit groups --}}
                    <div class="muted">{{ str_replace(' ', '.', $customer->phone_display) }}</div>
                @endif
                @if ($customer->address)
                    <div class="muted">{{ $customer->address }}</div>
                @endif
            </td>
        </tr>
    </table>

    <div class="box">
        <table width="100%">
            <tr>
                <td class="muted" style="text-align: {{ $start }};">{{ __('Période') }}</td>
                <td style="text-align: {{ $end }};"><b>{{ $period }}</b></td>
            </tr>
            <tr>
                <td class="muted" style="text-align: {{ $start }};">{{ __('Crédit du mois') }}</td>
                <td style="text-align: {{ $end }};"><b>{{ $money($receipt->credit_total) }} {{ __('DH') }}</b></td>
            </tr>
            <tr>
                <td class="muted" style="text-align: {{ $start }};">{{ __('À payer avant le') }}</td>
                <td style="text-align: {{ $end }};">{{ $receipt->due_date->translatedFormat('j F Y') }}</td>
            </tr>
            <tr>
                <td class="muted" style="text-align: {{ $start }};">{{ __('Payé le') }}</td>
                <td style="text-align: {{ $end }};">{{ $receipt->paid_at->translatedFormat('j F Y') }}</td>
            </tr>
            <tr>
                <td colspan="2" style="text-align: {{ $start }}; padding-top: 6pt;">
                    @if ($receipt->onTime())
                        <span class="stamp pay">{{ __('PAYÉ · à temps') }}</span>
                    @else
                        <span class="stamp late">{{ trans_choice('PAYÉ · :count jour de retard|PAYÉ · :count jours de retard', $receipt->days_late) }}</span>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <h2>{{ __('Crédits du mois') }}</h2>
    <table class="lines">
        <thead>
            <tr>
                <th style="text-align: {{ $start }};">{{ __('Date') }}</th>
                <th style="text-align: {{ $start }};">{{ __('Note') }}</th>
                <th style="text-align: {{ $end }};">{{ __('Montant') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($receipt->lines['credits'] ?? [] as $line)
                <tr>
                    <td style="text-align: {{ $start }};">{{ $date($line['at']) }}</td>
                    <td style="text-align: {{ $start }};" class="muted">{{ $line['note'] ?? '' }}</td>
                    <td style="text-align: {{ $end }};">{{ $money($line['amount']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2>{{ __('Paiements') }}</h2>
    <table class="lines">
        <thead>
            <tr>
                <th style="text-align: {{ $start }};">{{ __('Date') }}</th>
                <th style="text-align: {{ $end }};">{{ __('Montant pour ce mois') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($receipt->lines['payments'] ?? [] as $line)
                <tr>
                    <td style="text-align: {{ $start }};">{{ $date($line['at']) }}</td>
                    <td style="text-align: {{ $end }};" class="pay">{{ $money($line['amount']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p class="muted" style="font-size: 8pt; margin-top: 14pt;">{{ __('Montants en dirhams (DH). Document généré par Kridi.') }}</p>
</body>
</html>
