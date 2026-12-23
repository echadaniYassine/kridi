@props(['guarantee', 'showCustomer' => false])
@use('App\Enums\GuaranteeStatus')
@use('App\Enums\Permission')
@use('App\Support\Money')

@php
    $g = $guarantee;
    $canSettle = auth()->user()->hasPermission(Permission::TakePayment);
    $overdue = $g->isPending() && $g->due_date && $g->due_date->lt(today());
@endphp

<div class="flex flex-wrap items-center gap-3 border-b border-line px-5 py-3 last:border-b-0">
    @if ($g->photo_path)
        <a href="{{ route('guarantees.photo', $g) }}" target="_blank" rel="noopener" class="shrink-0" aria-label="{{ __('Voir la photo') }}">
            <img src="{{ route('guarantees.photo', $g) }}" alt="" loading="lazy" class="size-12 rounded-lg border border-line object-cover">
        </a>
    @else
        <span class="flex size-12 shrink-0 items-center justify-center rounded-lg border border-dashed border-line text-muted" aria-hidden="true">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="12" rx="2"/><path d="M6 14h6M15 10h3"/></svg>
        </span>
    @endif

    <div class="flex min-w-40 flex-1 flex-col">
        <span class="truncate font-medium">
            @if ($showCustomer && $g->customer)
                <a href="{{ route('customers.show', $g->customer) }}" class="hover:underline">{{ $g->customer->name }}</a> ·
            @endif
            {{ $g->kind->label() }}@if ($g->reference) {{ __('n°') }} <bdi dir="ltr">{{ $g->reference }}</bdi>@endif
        </span>
        <span class="flex flex-wrap gap-x-2 text-xs text-muted">
            @if ($g->bank)<span>{{ $g->bank }}</span>@endif
            @if ($g->due_date)
                <span class="{{ $overdue ? 'font-semibold text-late' : '' }}">{{ __('Date :date', ['date' => $g->due_date->translatedFormat('j M Y')]) }}</span>
            @endif
            <span class="font-semibold {{ $g->status->tone() }}">{{ $g->status->label() }}@if ($g->settled_at) · {{ $g->settled_at->translatedFormat('j M') }}@endif</span>
            @if ($g->note)<span>· {{ $g->note }}</span>@endif
        </span>
    </div>

    <span class="font-semibold tabular-nums" dir="ltr">{{ $g->amount !== null ? Money::format($g->amount).' '.__('DH') : '—' }}</span>

    @if ($canSettle && ($g->isPending() || $g->status === GuaranteeStatus::Returned))
        <details class="relative">
            <summary class="flex h-9 cursor-pointer list-none items-center rounded-lg border border-line px-3 text-sm font-semibold hover:border-accent">{{ __('Action') }}</summary>
            <div class="absolute end-0 z-10 mt-1 flex w-64 flex-col gap-1 rounded-xl border border-line bg-surface p-2 text-sm shadow-lg">
                @if ($g->isPending())
                    <form method="POST" action="{{ route('guarantees.status', $g) }}" class="flex flex-col gap-2 rounded-lg p-2 hover:bg-chip">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="cashed">
                        @if ($g->amount)
                            <label class="flex items-center gap-2 text-xs text-muted">
                                <input type="hidden" name="record_payment" value="0">
                                <input type="checkbox" name="record_payment" value="1" checked class="size-4 accent-[var(--accent)]">
                                {{ __('Enregistrer un paiement de :amount DH', ['amount' => Money::format($g->amount)]) }}
                            </label>
                        @endif
                        <button type="submit" class="text-start font-semibold text-pay">{{ __('Encaissé') }}</button>
                    </form>
                    <form method="POST" action="{{ route('guarantees.status', $g) }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="returned">
                        <button type="submit" class="w-full rounded-lg p-2 text-start font-semibold text-late hover:bg-chip">{{ __('Impayé (retourné par la banque)') }}</button>
                    </form>
                @endif
                <form method="POST" action="{{ route('guarantees.status', $g) }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="given_back">
                    <button type="submit" class="w-full rounded-lg p-2 text-start font-semibold hover:bg-chip">{{ __('Rendu au client') }}</button>
                </form>
                @if (auth()->user()->hasPermission(Permission::EditDelete))
                    <form method="POST" action="{{ route('guarantees.destroy', $g) }}" onsubmit="return confirm(@js(__('Supprimer cette garantie ?')))">
                        @csrf @method('DELETE')
                        <button type="submit" class="w-full rounded-lg p-2 text-start text-muted hover:bg-chip">{{ __('Supprimer') }}</button>
                    </form>
                @endif
            </div>
        </details>
    @endif
</div>
