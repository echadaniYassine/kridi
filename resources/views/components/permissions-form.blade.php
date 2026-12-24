@use('App\Enums\Permission')
@props(['member', 'action'])

{{-- The switches of one team member --}}
<form method="POST" action="{{ $action }}" class="flex flex-col gap-1 pb-2">
    @csrf
    @method('PUT')
    @foreach (Permission::cases() as $permission)
        <label class="flex min-h-12 cursor-pointer items-center justify-between gap-3">
            <span class="flex flex-col">
                <span class="text-sm font-semibold">{{ $permission->label() }}</span>
                <span class="text-xs text-muted">{{ $permission->hint() }}</span>
            </span>
            <input type="checkbox" name="permissions[]" value="{{ $permission->value }}" @checked($member->hasPermission($permission) || ($member->isDisabled() && ($member->permissions[$permission->value] ?? false)))
                class="peer sr-only" role="switch">
            <span aria-hidden="true" class="flex h-7 w-12 shrink-0 items-center rounded-full bg-line p-1 transition-colors peer-checked:bg-accent peer-checked:[&>span]:translate-x-5 rtl:peer-checked:[&>span]:-translate-x-5 peer-focus-visible:ring-2 peer-focus-visible:ring-accent">
                <span class="size-5 rounded-full bg-white shadow transition-transform"></span>
            </span>
        </label>
    @endforeach
    <button type="submit" class="mt-2 h-11 rounded-xl border border-line text-sm font-semibold transition-colors hover:border-accent">{{ __('Enregistrer les droits') }}</button>
</form>
