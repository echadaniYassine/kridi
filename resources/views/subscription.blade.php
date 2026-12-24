{{-- The whole app is closed until the shop pays. Nothing is deleted. --}}
<x-layouts.app :title="__('Abonnement terminé')">
    <main class="mx-auto flex min-h-dvh w-full max-w-md flex-col justify-center gap-4 px-5 text-center">
        <x-subscription-ended :shop="auth()->user()->shop" />
        <form method="POST" action="{{ route('logout') }}" data-logout data-pending-warning="{{ __(':count opérations hors ligne pas encore envoyées seront perdues. Se déconnecter quand même ?') }}">
            @csrf
            <button type="submit" class="h-12 w-full rounded-2xl border border-line font-bold">{{ __('Déconnexion') }}</button>
        </form>
    </main>
</x-layouts.app>
