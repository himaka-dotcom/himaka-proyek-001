@props(['route', 'icon', 'pattern' => null])

@php
    $active = request()->routeIs($pattern ?? $route);

    $classes = $active
        ? 'bg-text-primary text-surface shadow-sm'
        : 'text-text-secondary hover:bg-surface-container-low hover:text-text-primary';
@endphp

<a href="{{ route($route) }}"
    @if ($active) aria-current="page" @endif
    {{ $attributes->merge(['class' => "flex items-center gap-space-md px-space-lg py-space-md rounded-full font-label-md text-label-md transition-all duration-150 $classes"]) }}>
    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">{{ $icon }}</span>
    <span>{{ $slot }}</span>
</a>
