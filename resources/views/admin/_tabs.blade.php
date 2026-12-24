<nav class="flex gap-2 text-sm" aria-label="{{ __('Administration') }}">
    @foreach (['shops' => __('Magasins'), 'users' => __('Utilisateurs')] as $key => $label)
        <a href="{{ route('admin.'.$key.'.index') }}" @if ($tab === $key) aria-current="page" @endif
            class="flex h-9 items-center rounded-lg border px-4 font-semibold {{ $tab === $key ? 'border-accent bg-accent text-on-accent' : 'border-line hover:border-accent' }}">{{ $label }}</a>
    @endforeach
</nav>
