<x-layouts.app :title="__('Tableau de bord')">
    <main class="wrap flex min-h-dvh flex-col gap-6 py-6">
        <header class="flex items-center justify-between gap-3">
            <div class="flex min-w-0 flex-col">
                <span class="eyebrow">{{ __('Bonjour') }}, {{ auth()->user()->name }}</span>
                <span class="truncate text-lg font-bold">{{ auth()->user()->shop_name }}</span>
            </div>

            <div class="flex gap-2">
                <button type="button" data-theme-toggle
                    class="h-11 rounded-2xl border border-line bg-surface px-4 text-sm font-bold transition-colors hover:border-accent">
                    {{ __('Thème') }}
                </button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="h-11 rounded-2xl border border-line bg-surface px-4 text-sm font-bold transition-colors hover:border-accent">
                        {{ __('Déconnexion') }}
                    </button>
                </form>
            </div>
        </header>

        <section class="card flex flex-col gap-1 p-5">
            <span class="text-sm font-medium text-muted">{{ __('Total à recevoir') }}</span>
            <p class="font-display text-4xl font-extrabold">0,00 <span class="text-xl text-muted">{{ __('DH') }}</span></p>
            <p class="text-sm text-muted">{{ __('Vos clients arrivent à l’étape 6.') }}</p>
        </section>
    </main>
</x-layouts.app>
