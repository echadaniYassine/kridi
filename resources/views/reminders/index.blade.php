@use('App\Support\CreditStatus')
@use('App\Support\Money')
@use('App\Support\ReminderQueue')

@php
    $other = $locale === 'ar' ? 'fr' : 'ar';
    $sections = [
        ['key' => 'late', 'title' => __('À relancer aujourd’hui'), 'hint' => __('En retard ou au-dessus du plafond'), 'items' => $late],
        ['key' => 'due', 'title' => __('Échéance dans les :days jours', ['days' => CreditStatus::SOON_DAYS]), 'hint' => __('Un petit rappel avant la date'), 'items' => $due],
    ];
@endphp

<x-app-shell :title="__('Relances')" active="reminders" wide>
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div class="flex flex-col">
            <h1 class="font-sans text-2xl font-semibold tracking-tight">{{ __('Relances') }}</h1>
            <p class="text-sm text-muted">{{ __('Un clic ouvre WhatsApp avec le message prêt. Vous appuyez sur Envoyer.') }}</p>
        </div>
        <div class="flex gap-2 text-sm">
            <span class="rounded-lg border border-line px-3 py-1.5"><b class="text-late">{{ $late->count() }}</b> {{ __('à relancer') }}</span>
            <span class="rounded-lg border border-line px-3 py-1.5"><b class="text-debt">{{ $due->count() }}</b> {{ __('bientôt') }}</span>
            <span class="rounded-lg border border-line px-3 py-1.5"><b class="text-pay">{{ $recent->count() }}</b> {{ __('déjà relancés') }}</span>
        </div>
    </header>

    @php($toCash = \App\Models\Guarantee::query()->where('status', 'pending')->whereNotNull('due_date')->whereDate('due_date', '<=', today()->addDays(\App\Models\Guarantee::DUE_SOON_DAYS))->count())
    @if ($toCash > 0)
        <a href="{{ route('guarantees.index') }}" class="flex items-center justify-between gap-3 rounded-xl border border-line bg-surface px-4 py-3 text-sm hover:border-accent">
            <span>{{ trans_choice(':count chèque à déposer cette semaine|:count chèques à déposer cette semaine', $toCash) }}</span>
            <span class="font-semibold text-accent">{{ __('Voir') }} <span class="inline-block rtl:-scale-x-100" aria-hidden="true">→</span></span>
        </a>
    @endif

    @if ($noPhone > 0)
        <p class="rounded-xl border border-dashed border-line px-4 py-3 text-sm text-muted">
            {{ trans_choice(':count client en retard n’a pas de téléphone.|:count clients en retard n’ont pas de téléphone.', $noPhone) }}
            <a href="{{ route('customers.index', ['status' => 'late']) }}" class="font-semibold text-accent hover:underline">{{ __('Voir les clients en retard') }}</a>
        </p>
    @endif

    <div class="flex flex-col gap-4 lg:grid lg:grid-cols-3 lg:items-start">
        <div class="flex flex-col gap-4 lg:col-span-2">
            @foreach ($sections as $section)
                <section class="card flex flex-col overflow-hidden rounded-xl">
                    <header class="flex items-start justify-between gap-3 border-b border-line px-5 py-4">
                        <div class="flex flex-col gap-0.5">
                            <h2 class="font-sans text-base font-semibold">{{ $section['title'] }}</h2>
                            <p class="text-sm text-muted">{{ $section['hint'] }}</p>
                        </div>
                        <span class="rounded-md bg-chip px-2 py-0.5 text-sm font-bold {{ $section['key'] === 'late' ? 'text-late' : 'text-debt' }}">{{ $section['items']->count() }}</span>
                    </header>

                    @forelse ($section['items'] as $customer)
                        <div class="flex flex-wrap items-center gap-3 border-b border-line px-5 py-3 last:border-b-0">
                            <a href="{{ route('customers.show', $customer) }}" class="flex min-w-0 flex-1 items-center gap-3">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-chip text-xs font-semibold">{{ $customer->initials }}</span>
                                <span class="flex min-w-0 flex-col">
                                    <span class="truncate font-medium hover:underline">{{ $customer->name }}</span>
                                    <span class="flex flex-wrap items-center gap-x-2 text-xs text-muted">
                                        <span class="font-semibold {{ CreditStatus::tone($customer) }}">{{ CreditStatus::label($customer) }}</span>
                                        @if ($customer->over_limit && $customer->credit_status === 'late')
                                            <span class="font-semibold text-late">· {{ __('Plafond dépassé') }}</span>
                                        @endif
                                        <span>· {{ $customer->last_reminded_at ? __('relancé :when', ['when' => $customer->last_reminded_at->diffForHumans()]) : __('jamais relancé') }}</span>
                                        @unless ($customer->hasConsent())
                                            <span class="text-debt">· {{ __('accord non enregistré') }}</span>
                                        @endunless
                                    </span>
                                </span>
                            </a>
                            <span class="font-semibold tabular-nums text-debt" dir="ltr">{{ Money::format($customer->balance) }} <span class="text-xs font-normal text-muted">{{ __('DH') }}</span></span>
                            <div class="flex gap-2">
                                <x-reminders.button :customer="$customer" :locale="$locale" :label="__('WhatsApp')" />
                                <x-reminders.button :customer="$customer" :locale="$other" :label="$other === 'ar' ? 'عربي' : 'FR'"
                                    :aria-label="__('WhatsApp').' ('.($other === 'ar' ? 'العربية' : 'Français').')'" />
                            </div>
                        </div>
                    @empty
                        <p class="px-5 py-8 text-center text-sm text-muted">{{ __('Personne pour le moment.') }}</p>
                    @endforelse
                </section>
            @endforeach
        </div>

        <div class="flex flex-col gap-4">
            <section class="card flex flex-col rounded-xl">
                <header class="border-b border-line px-5 py-4">
                    <h2 class="font-sans text-base font-semibold">{{ __('Relancés récemment') }}</h2>
                    <p class="text-sm text-muted">{{ __('Ils reviennent dans la liste après :days jours', ['days' => ReminderQueue::COOLDOWN_DAYS]) }}</p>
                </header>
                <ul class="flex flex-col px-5 py-2">
                    @forelse ($recent as $customer)
                        <li class="flex items-center justify-between gap-3 border-b border-line py-2.5 text-sm last:border-b-0">
                            <a href="{{ route('customers.show', $customer) }}" class="min-w-0 truncate font-medium hover:underline">{{ $customer->name }}</a>
                            <span class="shrink-0 text-xs text-muted">{{ $customer->last_reminded_at->diffForHumans() }}</span>
                        </li>
                    @empty
                        <li class="py-6 text-center text-sm text-muted">{{ __('Personne pour le moment.') }}</li>
                    @endforelse
                </ul>
            </section>

            <section class="card flex flex-col rounded-xl">
                <header class="border-b border-line px-5 py-4">
                    <h2 class="font-sans text-base font-semibold">{{ __('Historique des relances') }}</h2>
                    <p class="text-sm text-muted">{{ __('Qui a relancé qui, et pour combien') }}</p>
                </header>
                <ul class="flex flex-col px-5 py-2">
                    @forelse ($history as $reminder)
                        <li class="flex flex-col border-b border-line py-2.5 text-sm last:border-b-0">
                            <span><b class="font-medium">{{ $reminder->user?->is(auth()->user()) ? __('Vous') : ($reminder->user?->name ?? __('Système')) }}</b>
                                <span class="inline-block rtl:-scale-x-100" aria-hidden="true">→</span> {{ $reminder->customer?->name ?? '—' }} · <span class="tabular-nums" dir="ltr">{{ Money::format($reminder->balance) }} {{ __('DH') }}</span></span>
                            <span class="text-xs text-muted">{{ $reminder->created_at->translatedFormat('j M Y, H:i') }} · {{ $reminder->locale === 'ar' ? 'العربية' : 'Français' }}</span>
                        </li>
                    @empty
                        <li class="py-6 text-center text-sm text-muted">{{ __('Aucune relance pour le moment.') }}</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
</x-app-shell>
