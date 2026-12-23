{{-- Offline notebook: works from this browser's copy of the clients when there is no internet. Filled by resources/js/offline.js --}}
<x-layouts.app :title="__('Carnet hors ligne')">
    @php
        $i18n = [
        'online' => __('En ligne'),
        'offline' => __('Hors ligne'),
        'updated' => __('Liste du :time'),
        'never_synced' => __('Ouvrez Kridi une fois avec internet pour avoir la liste des clients ici.'),
        'all_sent' => __('Tout est envoyé.'),
        'sending' => __('Envoi en cours…'),
        'pending' => __(':count à envoyer'),
        'not_sent' => __('pas encore envoyé'),
        'new_client_pending' => __('Nouveau client'),
        'no_match' => __('Aucun client trouvé.'),
        'credit' => __('Crédit'),
        'payment' => __('Paiement'),
        'dh' => __('DH'),
        'amount_required' => __('Saisissez un montant.'),
        'no_advance' => __('Pas d’avance : le paiement ne peut pas dépasser :max DH.'),
        'name_required' => __('Prénom et nom sont obligatoires.'),
        'phone_invalid' => __('Numéro de téléphone invalide.'),
        ];
    @endphp
    <script type="application/json" id="offline-i18n">{!! json_encode($i18n, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>

    <div id="offline-app" class="mx-auto flex min-h-dvh w-full max-w-md flex-col gap-4 px-5 pt-5 pb-10 lg:max-w-2xl lg:pt-8">
        <header class="flex items-center gap-3">
            <a href="{{ route('dashboard') }}" aria-label="{{ __('Accueil') }}" class="flex size-10 items-center justify-center rounded-xl border border-line">
                <svg class="size-5 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            </a>
            <h1 class="flex-1 font-sans text-xl font-semibold tracking-tight">{{ __('Carnet hors ligne') }}</h1>
            <span data-net></span>
        </header>

        <section class="card flex flex-col gap-2 rounded-xl p-4 text-sm">
            <p class="text-muted">{{ __('Sans internet, vous pouvez ajouter un crédit, un paiement ou un nouveau client. Tout part dès que la connexion revient. Les autres pages ont besoin d’internet.') }}</p>
            <div class="flex items-center gap-3">
                <span class="flex flex-1 flex-col">
                    <span data-pending class="font-semibold"></span>
                    <span data-updated class="text-xs text-muted"></span>
                </span>
                <button type="button" data-sync-now class="h-10 rounded-lg border border-line px-3 font-semibold disabled:opacity-50">{{ __('Envoyer') }}</button>
            </div>
            <p data-login hidden class="font-medium text-late">
                {{ __('Session expirée.') }} <a href="{{ route('login') }}" class="underline">{{ __('Reconnectez-vous') }}</a> {{ __('pour envoyer : rien n’est perdu.') }}
            </p>
            <p data-inactive hidden class="font-medium text-late">{{ __('Abonnement terminé : seuls les paiements sont possibles.') }}</p>
        </section>

        <section data-rejected hidden class="flex flex-col gap-2 rounded-xl border border-late/40 bg-late/10 p-4 text-sm">
            <h2 class="font-semibold text-late">{{ __('Refusé par le serveur') }}</h2>
            <ul data-rejected-list></ul>
            <button type="button" data-clear-rejected class="self-start font-semibold underline">{{ __('J’ai compris') }}</button>
        </section>

        <div class="flex gap-2">
            <input type="search" data-search placeholder="{{ __('Nom ou téléphone') }}" aria-label="{{ __('Rechercher un client') }}"
                class="h-12 min-w-0 flex-1 rounded-xl border border-line bg-surface px-4 outline-none focus:border-accent">
            <button type="button" data-new-btn class="h-12 rounded-xl bg-accent px-4 font-semibold text-on-accent">{{ __('+ Client') }}</button>
        </div>

        <section class="card overflow-hidden rounded-xl">
            <div data-list></div>
            <p data-empty hidden class="px-4 py-8 text-center text-sm text-muted"></p>
        </section>

        {{-- credit / payment --}}
        <dialog data-client-dialog class="m-auto w-[min(26rem,calc(100%-2rem))] rounded-2xl border border-line bg-surface p-0 text-ink backdrop:bg-black/60">
            <form data-op-form class="flex flex-col gap-4 p-5" novalidate>
                <div class="flex items-start gap-3">
                    <div class="flex min-w-0 flex-1 flex-col">
                        <span data-client-name class="truncate text-lg font-bold"></span>
                        <span data-client-status class="text-sm"></span>
                    </div>
                    <button type="button" data-close aria-label="{{ __('Fermer') }}" class="text-2xl leading-none text-muted">×</button>
                </div>
                <p class="flex items-baseline justify-between rounded-xl bg-chip px-4 py-3">
                    <span class="text-sm text-muted">{{ __('Reste à payer') }}</span>
                    <span data-client-balance class="text-xl font-bold tabular-nums"></span>
                </p>
                <label class="flex flex-col gap-1.5 text-sm font-medium">{{ __('Montant (DH)') }}
                    <input name="amount" inputmode="decimal" dir="ltr" autocomplete="off" class="h-14 rounded-xl border border-line bg-paper px-4 text-2xl font-bold tabular-nums outline-none focus:border-accent">
                </label>
                <label class="flex flex-col gap-1.5 text-sm font-medium">{{ __('Note (facultatif)') }}
                    <input name="note" maxlength="255" class="h-11 rounded-xl border border-line bg-paper px-4 outline-none focus:border-accent">
                </label>
                <p data-op-error role="alert" class="text-sm font-medium text-late"></p>
                <div class="grid grid-cols-2 gap-2">
                    <button type="submit" name="type" value="credit" data-credit-btn class="h-12 rounded-xl bg-debt font-bold text-paper disabled:opacity-40">{{ __('Crédit') }}</button>
                    <button type="submit" name="type" value="payment" data-payment-btn class="col-start-2 h-12 rounded-xl bg-pay font-bold text-paper disabled:opacity-40">{{ __('Paiement') }}</button>
                </div>
            </form>
        </dialog>

        {{-- new client --}}
        <dialog data-new-dialog class="m-auto w-[min(26rem,calc(100%-2rem))] rounded-2xl border border-line bg-surface p-0 text-ink backdrop:bg-black/60">
            <form data-new-form class="flex flex-col gap-3 p-5" novalidate>
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-bold">{{ __('Nouveau client') }}</h2>
                    <button type="button" data-close aria-label="{{ __('Fermer') }}" class="text-2xl leading-none text-muted">×</button>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <label class="flex flex-col gap-1.5 text-sm font-medium">{{ __('Prénom') }}
                        <input name="first_name" maxlength="60" autocomplete="off" class="h-11 rounded-xl border border-line bg-paper px-3 outline-none focus:border-accent">
                    </label>
                    <label class="flex flex-col gap-1.5 text-sm font-medium">{{ __('Nom') }}
                        <input name="last_name" maxlength="60" autocomplete="off" class="h-11 rounded-xl border border-line bg-paper px-3 outline-none focus:border-accent">
                    </label>
                </div>
                <label class="flex flex-col gap-1.5 text-sm font-medium">{{ __('Téléphone') }}
                    <input name="phone" type="tel" dir="ltr" placeholder="06 12 34 56 78" class="h-11 rounded-xl border border-line bg-paper px-3 outline-none focus:border-accent">
                </label>
                <label class="flex flex-col gap-1.5 text-sm font-medium">{{ __('Adresse (facultatif)') }}
                    <input name="address" maxlength="255" class="h-11 rounded-xl border border-line bg-paper px-3 outline-none focus:border-accent">
                </label>
                <p data-new-error role="alert" class="text-sm font-medium text-late"></p>
                <button type="submit" class="h-12 rounded-xl bg-accent font-bold text-on-accent">{{ __('Enregistrer') }}</button>
            </form>
        </dialog>
    </div>
</x-layouts.app>
