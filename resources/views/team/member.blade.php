@use('App\Enums\TransactionType')
@use('App\Support\Money')

@php
    $collected = $totals['credit'] > 0 ? round($totals['payment'] / $totals['credit'] * 100) : null;
    $kpis = [
        ['label' => __('Crédits accordés'), 'value' => Money::format($totals['credit']), 'unit' => __('DH'), 'sub' => trans_choice(':count opération|:count opérations', $totals['creditCount']), 'class' => 'text-debt'],
        ['label' => __('Encaissements'), 'value' => Money::format($totals['payment']), 'unit' => __('DH'), 'sub' => trans_choice(':count opération|:count opérations', $totals['paymentCount']), 'class' => 'text-pay'],
        ['label' => __('Clients servis'), 'value' => $totals['customers'], 'unit' => '', 'sub' => $collected === null ? __('pas de crédit sur la période') : __(':rate % encaissé / crédité', ['rate' => $collected]), 'class' => ''],
        ['label' => __('Modifications'), 'value' => $totals['updated'] + $totals['deleted'], 'unit' => '', 'sub' => __(':updated modifiées · :deleted supprimées', ['updated' => $totals['updated'], 'deleted' => $totals['deleted']]), 'class' => $totals['deleted'] > 0 ? 'text-late' : ''],
    ];
@endphp

<x-app-shell :title="$member->name" active="team" wide>
    <header class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex min-w-0 items-center gap-3">
            <a href="{{ route('team.index') }}" aria-label="{{ __('Retour à l’équipe') }}"
                class="flex size-11 shrink-0 items-center justify-center rounded-2xl border border-line bg-surface lg:size-9 lg:rounded-lg">
                <svg class="size-5 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
            </a>
            <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-chip text-sm font-bold">{{ mb_strtoupper(mb_substr($member->name, 0, 2)) }}</span>
            <div class="flex min-w-0 flex-col">
                <h1 class="truncate font-sans text-2xl font-semibold tracking-tight">{{ $member->name }}</h1>
                <span class="flex flex-wrap items-center gap-x-2 text-sm text-muted">
                    <span dir="ltr">{{ $member->email }}</span>
                    <span aria-hidden="true">·</span>
                    <span>{{ $member->role->label() }}</span>
                    <span aria-hidden="true">·</span>
                    @if ($member->isDisabled())
                        <span class="font-medium text-late">{{ __('Accès retiré') }}</span>
                    @else
                        <span class="font-medium text-pay">{{ __('Actif') }}</span>
                    @endif
                    <span aria-hidden="true">·</span>
                    <span>{{ $member->last_login_at ? __('Dernière connexion :when', ['when' => $member->last_login_at->diffForHumans()]) : __('Jamais connecté') }}</span>
                </span>
            </div>
        </div>

        <div class="flex gap-2">
            <a href="{{ route('team.members.csv', [$member, 'range' => $report->range]) }}"
                class="flex h-10 items-center gap-2 rounded-lg border border-line bg-surface px-3.5 text-sm font-semibold transition-colors hover:border-accent">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg>
                {{ __('Excel') }}
            </a>
            <a href="{{ route('team.members.pdf', [$member, 'range' => $report->range]) }}"
                class="flex h-10 items-center gap-2 rounded-lg bg-accent px-3.5 text-sm font-semibold text-on-accent transition-opacity hover:opacity-90">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg>
                {{ __('Rapport PDF') }}
            </a>
            @php($otherLang = app()->getLocale() === 'ar' ? 'fr' : 'ar')
            <a href="{{ route('team.members.pdf', [$member, 'range' => $report->range, 'lang' => $otherLang]) }}" lang="{{ $otherLang }}"
                aria-label="{{ __('PDF en :lang', ['lang' => $otherLang === 'ar' ? 'العربية' : 'Français']) }}"
                class="flex h-10 items-center rounded-lg border border-line bg-surface px-3 text-sm font-semibold transition-colors hover:border-accent">{{ $otherLang === 'ar' ? 'عربي' : 'FR' }}</a>
        </div>
    </header>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
        @foreach ($kpis as $kpi)
            <div class="card flex min-w-0 flex-col gap-1 rounded-xl p-4 lg:p-5">
                <span class="truncate text-xs font-medium text-muted lg:text-sm">{{ $kpi['label'] }}</span>
                <span class="text-xl font-bold tracking-tight tabular-nums lg:text-2xl {{ $kpi['class'] }}" dir="ltr">{{ $kpi['value'] }}<span class="ms-1 text-sm font-medium text-muted">{{ $kpi['unit'] }}</span></span>
                <span class="truncate text-xs text-muted">{{ $kpi['sub'] }}</span>
            </div>
        @endforeach
    </div>

    <div class="flex flex-col gap-4 lg:grid lg:grid-cols-3">
        <x-charts.area :series="$series" :range="$report->range" :ranges="App\Support\MemberReport::RANGES"
            :period="['credit' => $totals['credit'], 'payment' => $totals['payment']]"
            range-route="team.members.show" :range-params="['member' => $member]" class="rounded-xl lg:col-span-2" />

        <section class="card flex flex-col rounded-xl">
            <header class="border-b border-line px-5 py-4">
                <h2 class="font-sans text-base font-semibold">{{ __('Journal de :name', ['name' => $member->name]) }}</h2>
                <p class="text-sm text-muted">{{ __('Ajouts, modifications, suppressions') }}</p>
            </header>
            <ul class="flex flex-col px-5 py-2">
                @forelse ($log as $line)
                    <li class="flex flex-col border-b border-line py-2.5 last:border-b-0">
                        <span class="text-sm">{{ ucfirst($line->description()) }}</span>
                        <span class="text-xs text-muted">{{ $line->created_at->translatedFormat('j M Y, H:i') }}</span>
                    </li>
                @empty
                    <li class="py-6 text-center text-sm text-muted">{{ __('Rien pour le moment.') }}</li>
                @endforelse
            </ul>
        </section>
    </div>

    <section class="card flex flex-col overflow-hidden rounded-xl">
        <header class="flex flex-wrap items-start justify-between gap-3 border-b border-line px-5 py-4">
            <div class="flex flex-col gap-0.5">
                <h2 class="font-sans text-base font-semibold">{{ __('Opérations enregistrées') }}</h2>
                <p class="text-sm text-muted">{{ __(':days derniers jours', ['days' => $report->range]) }} · {{ trans_choice(':count opération|:count opérations', $lines->total()) }}</p>
            </div>
        </header>

        @if ($lines->isEmpty())
            <p class="px-5 py-8 text-center text-sm text-muted">{{ __('Aucune opération sur cette période.') }}</p>
        @else
            <table class="w-full text-sm">
                <thead class="hidden lg:table-header-group">
                    <tr class="border-b border-line text-xs text-muted">
                        <th scope="col" class="px-5 py-2.5 text-start font-medium">{{ __('Client') }}</th>
                        <th scope="col" class="px-3 py-2.5 text-start font-medium">{{ __('Type') }}</th>
                        <th scope="col" class="px-3 py-2.5 text-start font-medium">{{ __('Note') }}</th>
                        <th scope="col" class="px-3 py-2.5 text-start font-medium">{{ __('Date') }}</th>
                        <th scope="col" class="px-5 py-2.5 text-end font-medium">{{ __('Montant') }} ({{ __('DH') }})</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lines as $line)
                        @php($isCredit = $line->type === TransactionType::Credit)
                        <tr class="border-b border-line last:border-b-0 hover:bg-chip/50">
                            <td class="px-5 py-3">
                                @if ($line->customer && ! $line->customer->trashed())
                                    <a href="{{ route('customers.show', $line->customer) }}" class="font-medium hover:underline">{{ $line->customer->name }}</a>
                                @else
                                    <span class="font-medium text-muted">{{ $line->customer?->name ?? '—' }}</span>
                                @endif
                                <span class="block text-xs text-muted lg:hidden">{{ $line->type->label() }} · {{ $line->occurred_at->translatedFormat('j M, H:i') }}</span>
                            </td>
                            <td class="hidden px-3 py-3 lg:table-cell">
                                <span class="rounded-md border border-line px-2 py-0.5 text-xs font-medium {{ $isCredit ? 'text-debt' : 'text-pay' }}">{{ $line->type->label() }}</span>
                            </td>
                            <td class="hidden max-w-60 truncate px-3 py-3 text-muted lg:table-cell">{{ $line->note ?: '—' }}</td>
                            <td class="hidden px-3 py-3 text-muted lg:table-cell">{{ $line->occurred_at->translatedFormat('j M Y, H:i') }}</td>
                            <td class="px-5 py-3 text-end font-semibold tabular-nums {{ $isCredit ? 'text-debt' : 'text-pay' }}" dir="ltr">{{ $line->type->sign() }} {{ Money::format($line->amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if ($lines->hasPages())
                <nav class="flex items-center justify-between gap-3 border-t border-line px-5 py-3 text-sm font-medium" aria-label="{{ __('Pages') }}">
                    @if ($lines->previousPageUrl())
                        <a href="{{ $lines->previousPageUrl() }}" class="rounded-lg border border-line px-3 py-1.5">{{ __('Précédent') }}</a>
                    @else
                        <span></span>
                    @endif
                    <span class="text-muted">{{ $lines->currentPage() }} / {{ $lines->lastPage() }}</span>
                    @if ($lines->nextPageUrl())
                        <a href="{{ $lines->nextPageUrl() }}" class="rounded-lg border border-line px-3 py-1.5">{{ __('Suivant') }}</a>
                    @else
                        <span></span>
                    @endif
                </nav>
            @endif
        @endif
    </section>

    {{-- Cashier forgot the password: the owner sets a new one and gives it in person --}}
    @unless ($member->isOwner())
        <details class="card rounded-xl">
            <summary class="cursor-pointer px-5 py-4 font-semibold">{{ __('Nouveau mot de passe pour :name', ['name' => $member->name]) }}</summary>
            <form method="POST" action="{{ route('team.members.password', $member) }}" class="flex flex-col gap-3 border-t border-line px-5 py-4 lg:max-w-md">
                @csrf
                @method('PATCH')
                <x-input name="password" type="password" bag="memberPassword" :label="__('Nouveau mot de passe')" autocomplete="new-password" required />
                <x-input name="password_confirmation" type="password" bag="memberPassword" :label="__('Confirmer le mot de passe')" autocomplete="new-password" required />
                <p class="text-xs text-muted">{{ __('Ses autres sessions sont fermées : il devra se reconnecter avec ce mot de passe.') }}</p>
                <button type="submit" class="h-11 rounded-xl border border-line font-semibold transition-colors hover:border-accent">{{ __('Changer le mot de passe') }}</button>
            </form>
        </details>
    @endunless
</x-app-shell>
