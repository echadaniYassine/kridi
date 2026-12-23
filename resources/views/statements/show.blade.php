@use('App\Enums\TransactionType')
@use('App\Support\Money')

<x-layouts.app :title="__('Relevé de compte').' · '.$customer->name">
    {{-- Always light, like paper, whatever theme the app is in --}}
    <div data-theme="light" class="min-h-dvh bg-paper text-ink print:bg-white">
        <div class="mx-auto flex max-w-2xl flex-wrap items-center gap-2 px-5 pt-5 print:hidden">
            @if ($backUrl)
                <a href="{{ $backUrl }}" class="flex h-11 items-center rounded-2xl border border-line bg-surface px-4 text-sm font-bold">
                    {{ __('Retour') }}
                </a>
            @endif
            <span class="flex-1"></span>
            <button type="button" onclick="window.print()" class="h-11 rounded-2xl border border-line bg-surface px-4 text-sm font-bold">
                {{ __('Imprimer') }}
            </button>
            <a href="{{ $pdfUrl }}" class="flex h-11 items-center rounded-2xl bg-accent px-4 text-sm font-bold text-on-accent">
                {{ __('Télécharger le PDF') }}
            </a>
            @php($otherLang = app()->getLocale() === 'ar' ? 'fr' : 'ar')
            <a href="{{ $pdfUrl }}?lang={{ $otherLang }}" lang="{{ $otherLang }}" aria-label="{{ __('PDF en :lang', ['lang' => $otherLang === 'ar' ? 'العربية' : 'Français']) }}"
                class="flex h-11 items-center rounded-2xl border border-line bg-surface px-3 text-sm font-bold">{{ $otherLang === 'ar' ? 'عربي' : 'FR' }}</a>
        </div>

        <main class="mx-auto my-5 flex max-w-2xl flex-col gap-6 rounded-3xl border border-line bg-surface p-6 print:my-0 print:rounded-none print:border-0 print:p-0">
            <header class="flex flex-wrap items-start justify-between gap-4 border-b border-line pb-4">
                <div class="flex flex-col">
                    <span class="font-display text-xl font-extrabold">{{ $shop->name }}</span>
                    <span class="text-sm text-muted">{{ __('Relevé de compte') }}</span>
                </div>
                <div class="flex flex-col text-sm sm:items-end">
                    <span class="font-bold">{{ $customer->name }}</span>
                    @if ($customer->phone)
                        <span class="text-muted" dir="ltr">{{ $customer->phone_display }}</span>
                    @endif
                    <span class="text-muted">{{ __('Édité le :date', ['date' => now()->translatedFormat('j F Y')]) }}</span>
                </div>
            </header>

            <section class="grid grid-cols-3 gap-3 text-sm">
                <div class="flex flex-col">
                    <span class="text-muted">{{ __('Crédits') }}</span>
                    <span class="font-bold tabular-nums" dir="ltr">{{ Money::format($totals['credit']) }}</span>
                </div>
                <div class="flex flex-col">
                    <span class="text-muted">{{ __('Paiements') }}</span>
                    <span class="font-bold tabular-nums" dir="ltr">{{ Money::format($totals['payment']) }}</span>
                </div>
                <div class="flex flex-col">
                    <span class="text-muted">{{ __('Solde') }}</span>
                    <span class="font-bold tabular-nums text-debt" dir="ltr">{{ Money::format($totals['balance']) }} {{ __('DH') }}</span>
                </div>
            </section>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-line text-muted">
                            <th scope="col" class="py-2 text-start font-medium">{{ __('Date') }}</th>
                            <th scope="col" class="py-2 text-start font-medium">{{ __('Opération') }}</th>
                            <th scope="col" class="py-2 text-end font-medium">{{ __('Montant') }}</th>
                            <th scope="col" class="py-2 text-end font-medium">{{ __('Solde') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            @php($t = $row['transaction'])
                            <tr class="border-b border-line align-top">
                                <td class="py-2 pe-3 whitespace-nowrap">{{ $t->occurred_at->translatedFormat('j M Y') }}</td>
                                <td class="py-2 pe-3">
                                    <span class="font-bold">{{ $t->type->label() }}</span>
                                    @if ($t->note)<span class="text-muted"> · {{ $t->note }}</span>@endif
                                </td>
                                <td class="py-2 pe-3 text-end whitespace-nowrap tabular-nums {{ $t->type === TransactionType::Credit ? 'text-debt' : 'text-pay' }}" dir="ltr">
                                    {{ $t->type->sign() }} {{ Money::format($t->amount) }}
                                </td>
                                <td class="py-2 text-end whitespace-nowrap font-bold tabular-nums" dir="ltr">{{ Money::format($row['running']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-6 text-center text-muted">{{ __('Aucune opération pour le moment.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <p class="text-xs text-muted">{{ __('Montants en dirhams (DH). Document généré par Kridi.') }}</p>
        </main>
    </div>
</x-layouts.app>
