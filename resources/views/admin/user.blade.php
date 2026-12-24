<x-app-shell :title="$account->name" active="users" wide>
    <header class="flex flex-col gap-1">
        <a href="{{ route('admin.users.index') }}" class="text-sm font-semibold text-accent hover:underline">{{ __('Utilisateurs') }}</a>
        <h1 class="font-sans text-2xl font-semibold tracking-tight">{{ $account->name }}</h1>
        <p class="text-sm text-muted"><span dir="ltr">{{ $account->email }}</span> · {{ $account->shop?->name }} · {{ $account->role->label() }}</p>
    </header>

    @unless ($account->is(auth()->user()))
        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ route('admin.users.access', $account) }}" @unless ($account->isDisabled()) data-confirm="{{ __('Arrêter ce compte ?') }}" @endunless>
                @csrf
                @method('PATCH')
                <input type="hidden" name="disabled" value="{{ $account->isDisabled() ? 0 : 1 }}">
                <button type="submit" class="h-11 rounded-xl border border-line px-4 text-sm font-semibold {{ $account->isDisabled() ? 'text-pay' : 'text-late' }}">
                    {{ $account->isDisabled() ? __('Réactiver le compte') : __('Arrêter le compte') }}
                </button>
            </form>
            <form method="POST" action="{{ route('admin.users.logout', $account) }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="h-11 rounded-xl border border-line px-4 text-sm font-semibold">{{ __('Déconnecter ses appareils') }}</button>
            </form>
        </div>
    @endunless

    @unless ($account->isOwner() || $account->is_admin)
        <section class="card flex flex-col gap-2 rounded-xl p-5">
            <h2 class="font-sans text-base font-semibold">{{ __('Droits de :name', ['name' => $account->name]) }}</h2>
            <x-permissions-form :member="$account" :action="route('admin.users.permissions', $account)" />
        </section>
    @endunless

    @unless ($account->is(auth()->user()))
        <form method="POST" action="{{ route('admin.users.password', $account) }}" class="card flex flex-col gap-3 rounded-xl p-5">
            @csrf
            @method('PATCH')
            <h2 class="font-sans text-base font-semibold">{{ __('Nouveau mot de passe') }}</h2>
            <x-input name="password" type="password" :label="__('Mot de passe')" autocomplete="new-password" required />
            <x-input name="password_confirmation" type="password" :label="__('Confirmer le mot de passe')" autocomplete="new-password" required />
            <button type="submit" class="h-11 rounded-xl border border-line text-sm font-semibold">{{ __('Changer le mot de passe') }}</button>
        </form>
    @endunless

    <section class="card flex flex-col rounded-xl">
        <h2 class="border-b border-line px-5 py-4 font-sans text-base font-semibold">{{ __('Connexions (90 derniers jours)') }}</h2>
        @forelse ($account->connections as $connection)
            <div class="flex flex-col gap-0.5 border-b border-line px-5 py-3 text-sm last:border-b-0">
                <span class="font-medium">{{ $connection->device() }} · <span dir="ltr">{{ $connection->ip }}</span></span>
                <span class="text-muted">{{ __('Dernière fois le :date', ['date' => $connection->last_seen_at->translatedFormat('j M Y, H:i')]) }} · {{ __('première fois le :date', ['date' => $connection->first_seen_at->translatedFormat('j M Y')]) }}</span>
                <span class="truncate text-xs text-muted" dir="ltr">{{ $connection->user_agent }}</span>
            </div>
        @empty
            <p class="px-5 py-8 text-center text-sm text-muted">{{ __('Jamais connecté') }}</p>
        @endforelse
    </section>
</x-app-shell>
