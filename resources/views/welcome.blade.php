<x-layouts.app title="Bienvenue">
    <main class="wrap flex min-h-dvh flex-col justify-center gap-6 py-10">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="flex size-10 items-center justify-center rounded-xl bg-accent font-display text-xl font-extrabold text-on-accent">K</span>
                <span class="font-display text-xl font-extrabold">Kridi</span>
            </div>

            <button type="button" data-theme-toggle aria-label="Changer de thème"
                class="flex size-11 items-center justify-center rounded-2xl border border-line bg-surface text-ink transition-colors hover:border-accent">
                {{-- sun shows in dark mode, moon in light mode --}}
                <svg class="hidden size-5 dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                <svg class="size-5 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
            </button>
        </div>

        <section class="card flex flex-col gap-2 p-5">
            <span class="eyebrow">Étape 4 : installation</span>
            <h1 class="text-3xl leading-tight">Le carnet de crédit de votre hanout.</h1>
            <p class="text-muted">Laravel {{ app()->version() }} · PHP {{ PHP_VERSION }}</p>
            <div class="mt-2 flex flex-wrap gap-2 text-sm font-medium">
                <span class="rounded-full bg-chip px-3 py-1.5 text-debt">Crédit</span>
                <span class="rounded-full bg-chip px-3 py-1.5 text-pay">Paiement</span>
            </div>
        </section>
    </main>
</x-layouts.app>
