@props(['active' => null])

@php
    $tabs = [
        'profile'  => ['label' => __('Profile'),  'route' => 'settings.profile'],
        'security' => ['label' => __('Security'), 'route' => 'settings.security'],
        'academic' => ['label' => __('Academic'), 'route' => 'settings.academic'],
    ];
@endphp

<div class="flex items-center gap-1 overflow-x-auto rounded-full border border-slate-200
            dark:border-zinc-800 bg-white dark:bg-zinc-950 p-1 shadow-sm">
    @foreach ($tabs as $key => $tab)
        <a href="{{ route($tab['route']) }}" wire:navigate
            @class([
                'relative inline-flex shrink-0 items-center gap-1.5 rounded-full px-3 py-1.5 text-[11px] font-medium transition',
                'bg-violet-600 text-white shadow-sm' => $active === $key,
                'text-slate-600 dark:text-zinc-400 hover:bg-slate-100 dark:hover:bg-zinc-800' => $active !== $key,
            ])>
            {{ $tab['label'] }}
        </a>
    @endforeach
</div>
