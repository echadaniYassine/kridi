{{--
  The app without internet. The service worker shows this page at whatever address the user
  opens (/dashboard, /customers, /customers/12 …) and resources/js/offline.js fills the matching
  screen from the copy of the shop's data kept in this browser. Same menu, same forms.
--}}
@use('App\Models\Customer')
@use('App\Models\Transaction')

@php
    $i18n = [
        'dh' => __('DH'),
        'dashboard' => __('Tableau de bord'),
        'clients' => __('Clients'),
        'reminders' => __('Relances'),
        'total' => __('Total à recevoir'),
        'collected' => __('Encaissé ce mois'),
        'recent' => __('Activité récente'),
        'no_operations' => __('Aucune opération pour le moment.'),
        'new_client' => __('Nouveau client'),
        'search' => __('Nom ou téléphone'),
        'all' => __('Tous'),
        'late' => __('En retard'),
        'blocked_filter' => __('Bloqués'),
        'no_match' => __('Aucun client trouvé.'),
        'settled' => __('soldé'),
        'owes' => __('Doit actuellement'),
        'balance' => __('Solde'),
        'credit' => __('Crédit'),
        'payment' => __('Paiement'),
        'history' => __('Historique'),
        'blocked' => __('Crédit bloqué'),
        'blocked_text' => __('Un mois reste impayé plus de 60 jours après la date limite. Ce client peut seulement payer.'),
        'not_sent' => __('pas encore envoyé'),
        'you' => __('vous'),
        'by' => __('par :name'),
        'new_operation' => __('Nouvelle opération'),
        'save' => __('Enregistrer'),
        'whatsapp' => __('Rappel WhatsApp'),
        'no_late' => __('Personne n’est en retard.'),
        'needs_net' => __('Cette page a besoin d’internet. Les clients, les crédits et les paiements marchent sans.'),
        'never_synced' => __('Ouvrez Kridi une fois avec internet pour avoir la liste des clients ici.'),
        'amount_required' => __('Saisissez un montant.'),
        'no_advance' => __('Le client doit :balance DH : le paiement ne peut pas dépasser ce montant. Pour un paiement plus grand, ajoutez d’abord le crédit.'),
        'no_credit' => __('Client bloqué : il doit d’abord payer ses anciens mois.'),
        'not_allowed' => __('Action non autorisée.'),
        'name_required' => __('Prénom et nom sont obligatoires.'),
        'phone_invalid' => __('Numéro de téléphone invalide.'),
        'client_missing' => __('Client introuvable.'),
        'locked' => __('Abonnement terminé'),
        'clock' => __('La date du téléphone a reculé. Connectez-vous à internet pour continuer.'),
    ];
@endphp

<x-app-shell :title="__('Kridi')" active="dashboard" wide :offline="true">
    <script type="application/json" id="offline-i18n">{!! json_encode($i18n, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>

    <div id="offline-app" class="flex flex-col gap-4"></div>

    <template id="screen-operation">
        <header class="flex items-center gap-3">
            <a data-back aria-label="{{ __('Annuler') }}" class="flex size-11 shrink-0 items-center justify-center rounded-2xl border border-line bg-surface">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </a>
            <div class="flex min-w-0 flex-col">
                <h1 class="text-2xl leading-tight">{{ __('Nouvelle opération') }}</h1>
                <span data-name class="truncate text-sm text-muted"></span>
            </div>
        </header>
        <form method="POST" class="flex flex-col gap-4" data-offline="operation" novalidate>
            @include('transactions._form', ['transaction' => new Transaction(['occurred_at' => now()]), 'baseBalance' => 0])
            <p data-form-error role="alert" class="text-sm font-medium text-late"></p>
            <button type="submit" class="h-14 rounded-2xl bg-accent text-base font-bold text-on-accent">{{ __('Enregistrer') }}</button>
        </form>
    </template>

    <template id="screen-customer-form">
        <header class="flex items-center gap-3">
            <a href="{{ route('customers.index') }}" aria-label="{{ __('Annuler') }}" class="flex size-11 shrink-0 items-center justify-center rounded-2xl border border-line bg-surface">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </a>
            <h1 class="text-2xl leading-tight">{{ __('Nouveau client') }}</h1>
        </header>
        <form method="POST" class="card flex flex-col gap-4 p-5" data-offline="customer" novalidate>
            @include('customers._form', ['customer' => new Customer])
            <p data-form-error role="alert" class="text-sm font-medium text-late"></p>
            <button type="submit" class="h-14 rounded-2xl bg-accent text-base font-bold text-on-accent">{{ __('Enregistrer') }}</button>
        </form>
    </template>

    <template id="screen-locked">
        <x-subscription-ended :shop="auth()->user()->shop" />
    </template>
</x-app-shell>
