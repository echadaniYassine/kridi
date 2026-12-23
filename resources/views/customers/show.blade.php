@use('App\Enums\TransactionType')
@use('App\Models\Transaction')
@use('App\Support\CreditStatus')
@use('App\Support\Money')
@php($owes = (float) $totals['balance'] > 0)

<x-app-shell :title="$customer->name" active="customers" wide>
    <header class="flex items-center justify-between gap-3">
        <a href="{{ route('customers.index') }}" aria-label="{{ __('Retour aux clients') }}"
            class="flex size-11 items-center justify-center rounded-2xl border border-line bg-surface">
            <svg class="size-5 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
        </a>
        @can('update', $customer)
            <a href="{{ route('customers.edit', $customer) }}" aria-label="{{ __('Modifier le client') }}"
                class="flex size-11 items-center justify-center rounded-2xl border border-line bg-surface">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
            </a>
        @endcan
    </header>

    <div class="flex flex-col gap-5 lg:grid lg:grid-cols-[22rem_minmax(0,1fr)] lg:items-start lg:gap-8">
    <div class="flex flex-col gap-5 lg:sticky lg:top-8">
    <div class="flex items-center gap-3">
        <span class="flex size-13 shrink-0 items-center justify-center rounded-full bg-chip text-lg font-bold">{{ $customer->initials }}</span>
        <div class="flex min-w-0 flex-col">
            <h1 class="truncate text-2xl leading-tight">{{ $customer->name }}</h1>
            @if ($customer->phone)
                <a href="tel:+{{ $customer->phone }}" class="text-sm text-muted" dir="ltr">{{ $customer->phone_display }}</a>
            @endif
            @if ($customer->address)
                <span class="truncate text-sm text-muted">{{ $customer->address }}</span>
            @endif
        </div>
    </div>

    <section class="card flex flex-col gap-1 p-5">
        <span class="text-sm font-medium text-muted">{{ $owes ? __('Doit actuellement') : __('Solde') }}</span>
        <p class="font-display text-4xl font-extrabold {{ $owes ? 'text-debt' : 'text-pay' }}" dir="ltr">
            {{ Money::format($totals['balance']) }} <span class="text-lg">{{ __('DH') }}</span>
        </p>
        <span class="text-sm text-muted">
            {{ __('Crédits') }} {{ Money::format($totals['credit']) }} · {{ __('Paiements') }} {{ Money::format($totals['payment']) }}
        </span>

        <div class="mt-3 flex flex-col gap-2 border-t border-line pt-3 text-sm">
            <div class="flex items-center justify-between gap-3">
                <span class="text-muted">{{ __('Statut') }}</span>
                <span class="rounded-full bg-chip px-2.5 py-1 text-xs font-bold {{ CreditStatus::tone($customer) }}">{{ CreditStatus::label($customer) }}</span>
            </div>
            @if ($customer->due_at)
                <div class="flex items-center justify-between gap-3">
                    <span class="shrink-0 text-muted">{{ CreditStatus::matches($customer, 'late') ? __('Date limite dépassée') : __('À payer avant') }}</span>
                    <span class="text-end font-medium">{{ $customer->due_at->translatedFormat('j M Y') }}</span>
                </div>
            @endif
            {{-- Month by month: what is still owed (payments clear the oldest month first) --}}
            @foreach ($customer->credit_months->filter(fn ($m) => $m['left'] > 0) as $month)
                <div class="flex items-center justify-between gap-3">
                    <span class="text-muted">{{ ucfirst($month['month']->translatedFormat('F Y')) }}</span>
                    <span class="font-medium tabular-nums" dir="ltr">{{ Money::format($month['left'] / 100) }} <span class="text-muted">/ {{ Money::format($month['credit'] / 100) }}</span></span>
                </div>
            @endforeach
        </div>
    </section>

    @if ($customer->blocked)
        <div class="flex flex-col gap-2 rounded-2xl border border-late/40 bg-late/10 p-4 text-sm">
            <span class="font-bold text-late">{{ __('Crédit bloqué') }}</span>
            <span>{{ __('Un mois reste impayé après la marge du mois suivant. Ce client peut seulement payer.') }}</span>
            @if (auth()->user()->isOwner())
                <form method="POST" action="{{ route('customers.unlock', $customer) }}">
                    @csrf
                    <button type="submit" class="font-semibold text-accent hover:underline">{{ __('Débloquer jusqu’à la fin du mois') }}</button>
                </form>
            @endif
        </div>
    @elseif ($customer->isUnlocked())
        <p class="rounded-2xl border border-dashed border-line px-4 py-3 text-sm text-muted">
            {{ __('Débloqué par le propriétaire jusqu’au :date.', ['date' => $customer->credit_unlocked_until->translatedFormat('j M')]) }}
        </p>
    @endif

    <div class="grid grid-cols-2 gap-2.5">
        @if (! $customer->blocked)
        @can('create', [Transaction::class, TransactionType::Credit])
        <a href="{{ route('customers.transactions.create', [$customer, 'type' => 'credit']) }}"
            class="flex h-13 items-center justify-center gap-2 rounded-2xl bg-accent font-bold text-on-accent transition-opacity hover:opacity-90">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            {{ __('Crédit') }}
        </a>
        @endcan
        @endif
        @can('create', [Transaction::class, TransactionType::Payment])
        <a href="{{ route('customers.transactions.create', [$customer, 'type' => 'payment']) }}"
            class="{{ $customer->blocked ? 'col-span-2' : '' }} flex h-13 items-center justify-center gap-2 rounded-2xl border border-line bg-surface font-bold">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14"/></svg>
            {{ __('Paiement') }}
        </a>
        @endcan
    </div>

    <a href="{{ route('customers.statement', $customer) }}"
        class="flex h-12 items-center justify-center gap-2 rounded-2xl border border-line font-bold transition-colors hover:border-accent">
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/></svg>
        {{ __('Relevé de compte') }}
    </a>

    {{-- Private link: the customer sees their statement on their phone, without an account --}}
    <section class="card flex flex-col gap-3 p-4">
        <div class="flex items-center justify-between gap-3">
            <span class="flex flex-col">
                <span class="font-bold">{{ __('Lien du relevé') }}</span>
                <span class="text-xs text-muted">
                    @if ($customer->shareIsActive())
                        {{ __('Valable jusqu’au :date', ['date' => $customer->shareExpiresAt()->translatedFormat('j M Y, H:i')]) }}
                    @elseif ($customer->share_token)
                        <span class="text-late">{{ __('Expiré le :date. Créez un nouveau lien.', ['date' => $customer->shareExpiresAt()->translatedFormat('j M Y')]) }}</span>
                    @else
                        {{ __('Le client voit son solde sur son téléphone, sans compte. Le lien marche :days jours.', ['days' => App\Models\Customer::SHARE_DAYS]) }}
                    @endif
                </span>
            </span>
            @unless ($customer->shareIsActive())
                <form method="POST" action="{{ route('customers.share', $customer) }}">
                    @csrf
                    <button type="submit" class="h-10 rounded-lg border border-line px-3 text-sm font-semibold transition-colors hover:border-accent">{{ __('Créer le lien') }}</button>
                </form>
            @endunless
        </div>

        @if ($customer->shareIsActive())
            <div class="flex gap-2">
                <input type="text" readonly value="{{ $customer->shareUrl() }}" aria-label="{{ __('Lien du relevé') }}" dir="ltr"
                    class="h-10 min-w-0 flex-1 rounded-lg border border-line bg-paper px-3 text-xs text-muted outline-none" data-select-on-focus>
                <button type="button" data-copy="{{ $customer->shareUrl() }}" data-copied-label="{{ __('Copié') }}"
                    class="h-10 shrink-0 rounded-lg border border-line px-3 text-sm font-semibold transition-colors hover:border-accent">{{ __('Copier') }}</button>
            </div>
            <div class="flex flex-wrap gap-2 text-sm">
                @if ($customer->phone)
                    <a href="https://wa.me/{{ $customer->phone }}?text={{ rawurlencode(__('Bonjour :name, voici votre relevé chez :shop : :url', ['name' => $customer->name, 'shop' => $customer->shop->name, 'url' => $customer->shareUrl()])) }}"
                        target="_blank" rel="noopener" class="font-semibold text-pay hover:underline">{{ __('Envoyer par WhatsApp') }}</a>
                    <span class="text-line" aria-hidden="true">|</span>
                @endif
                <a href="{{ $customer->shareUrl() }}" target="_blank" rel="noopener" class="font-semibold text-accent hover:underline">{{ __('Voir comme le client') }}</a>
                <span class="flex-1"></span>
                <form method="POST" action="{{ route('customers.share', $customer) }}" data-confirm="{{ __('Créer un nouveau lien ? L’ancien ne marchera plus.') }}">
                    @csrf
                    <button type="submit" class="font-semibold text-muted hover:underline">{{ __('Nouveau lien') }}</button>
                </form>
                <form method="POST" action="{{ route('customers.unshare', $customer) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="font-semibold text-late hover:underline">{{ __('Désactiver') }}</button>
                </form>
            </div>
        @endif
    </section>

    {{-- WhatsApp reminder: opens WhatsApp with the message ready, the owner presses Send --}}
    @if ($reminders['main'] && ! $customer->hasConsent())
        <p class="rounded-2xl border border-dashed border-line px-4 py-3 text-sm text-muted">
            {{ __('Accord WhatsApp non enregistré pour ce client.') }}
            @can('update', $customer)
                <a href="{{ route('customers.edit', $customer) }}" class="font-bold text-accent">{{ __('Enregistrer son accord') }}</a>
            @endcan
        </p>
    @endif
    @if ($reminders['main'])
        <div class="flex flex-col gap-1.5">
            <div class="flex gap-2">
                <x-reminders.button :customer="$customer" :locale="$reminders['locale']" :label="__('Rappel WhatsApp')" class="flex-1" />
                <x-reminders.button :customer="$customer" :locale="$reminders['otherLocale']" :label="$reminders['otherLocale'] === 'ar' ? 'عربي' : 'FR'"
                    :aria-label="__('Rappel WhatsApp').' ('.($reminders['otherLocale'] === 'ar' ? 'العربية' : 'Français').')'" />
            </div>
            <span class="text-center text-xs text-muted">
                @if ($lastReminder)
                    {{ __('Dernière relance :when par :name', ['when' => $lastReminder->created_at->diffForHumans(), 'name' => $lastReminder->user?->is(auth()->user()) ? __('vous') : ($lastReminder->user?->name ?? '—')]) }}
                @else
                    {{ __('Jamais relancé') }}
                @endif
            </span>
        </div>
    @elseif (! $customer->phone && (float) $totals['balance'] > 0 && auth()->user()->can('update', $customer))
        <a href="{{ route('customers.edit', $customer) }}" class="text-center text-sm font-bold text-accent">
            {{ __('Ajoutez un téléphone pour envoyer un rappel WhatsApp') }}
        </a>
    @endif

    {{-- One receipt per fully paid month, made automatically (like a Redal or Orange bill) --}}
    @if ($receipts->isNotEmpty())
        @php($otherLang = app()->getLocale() === 'ar' ? 'fr' : 'ar')
        <section class="card flex flex-col overflow-hidden">
            <header class="px-4 pt-4 pb-2">
                <span class="font-bold">{{ __('Reçus mensuels') }}</span>
            </header>
            @foreach ($receipts as $receipt)
                <div class="flex items-center gap-3 border-t border-line px-4 py-3 text-sm">
                    <span class="flex min-w-0 flex-1 flex-col">
                        <span class="font-medium">{{ ucfirst($receipt->month->translatedFormat('F Y')) }} · <span class="tabular-nums" dir="ltr">{{ Money::format($receipt->credit_total) }} {{ __('DH') }}</span></span>
                        <span class="text-xs {{ $receipt->onTime() ? 'text-pay' : 'text-late' }}">
                            {{ __('Payé le :date', ['date' => $receipt->paid_at->translatedFormat('j M Y')]) }} ·
                            {{ $receipt->onTime() ? __('à temps') : trans_choice(':count jour de retard|:count jours de retard', $receipt->days_late) }}
                        </span>
                    </span>
                    <a href="{{ route('customers.receipts.pdf', [$customer, $receipt]) }}" target="_blank" rel="noopener"
                        class="flex h-9 items-center rounded-lg border border-line px-3 font-semibold hover:border-accent">PDF</a>
                    <a href="{{ route('customers.receipts.pdf', [$customer, $receipt, 'lang' => $otherLang]) }}" target="_blank" rel="noopener"
                        lang="{{ $otherLang }}" aria-label="{{ __('PDF en :lang', ['lang' => $otherLang === 'ar' ? 'العربية' : 'Français']) }}"
                        class="flex h-9 items-center rounded-lg px-2 text-xs font-semibold text-muted hover:text-accent">{{ $otherLang === 'ar' ? 'عربي' : 'FR' }}</a>
                </div>
            @endforeach
        </section>
    @endif

    @if ($customer->note)
        <p class="card p-4 text-sm text-muted">{{ $customer->note }}</p>
    @endif

    </div>

    <section class="flex flex-col lg:card lg:px-5 lg:py-4">
        <h2 class="mb-1 text-lg">{{ __('Historique') }}</h2>
        @if ($customer->blocked)
            <p class="mb-1 text-sm text-muted">{{ __('Client bloqué : ses crédits sont verrouillés, l’app calcule la dette. Seuls les paiements peuvent être corrigés.') }}</p>
        @endif

        @forelse ($transactions as $transaction)
            @php($isCredit = $transaction->type === TransactionType::Credit)
            @php($canEdit = auth()->user()->can('update', $transaction))
            <{{ $canEdit ? 'a' : 'div' }} @if ($canEdit) href="{{ route('transactions.edit', $transaction) }}" @endif class="flex items-center gap-3 border-b border-line py-2.5">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-chip text-lg font-bold {{ $isCredit ? 'text-debt' : 'text-pay' }}" aria-hidden="true">
                    {{ $transaction->type->sign() }}
                </span>
                <span class="flex min-w-0 flex-1 flex-col">
                    <span class="font-bold">{{ $transaction->type->label() }}</span>
                    <span class="truncate text-sm text-muted">
                        @if ($transaction->note){{ $transaction->note }} · @endif{{ $transaction->occurred_at->translatedFormat('j M Y, H:i') }}@if ($transaction->creator) · {{ __('par :name', ['name' => $transaction->creator->is(auth()->user()) ? __('vous') : $transaction->creator->name]) }}@endif
                    </span>
                </span>
                <span class="font-bold tabular-nums {{ $isCredit ? 'text-debt' : 'text-pay' }}" dir="ltr">
                    {{ $transaction->type->sign() }} {{ Money::format($transaction->amount) }}
                </span>
            </{{ $canEdit ? 'a' : 'div' }}>
        @empty
            <p class="card p-6 text-center text-sm text-muted">{{ __('Aucune opération pour le moment.') }}</p>
        @endforelse

        @if ($transactions->hasPages())
            <nav class="mt-3 flex items-center justify-between gap-3 text-sm font-bold" aria-label="{{ __('Pages') }}">
                @if ($transactions->previousPageUrl())
                    <a href="{{ $transactions->previousPageUrl() }}" class="rounded-2xl border border-line px-4 py-3">{{ __('Précédent') }}</a>
                @else
                    <span></span>
                @endif
                <span class="text-muted">{{ $transactions->currentPage() }} / {{ $transactions->lastPage() }}</span>
                @if ($transactions->nextPageUrl())
                    <a href="{{ $transactions->nextPageUrl() }}" class="rounded-2xl border border-line px-4 py-3">{{ __('Suivant') }}</a>
                @else
                    <span></span>
                @endif
            </nav>
        @endif
    </section>
    </div>
</x-app-shell>
