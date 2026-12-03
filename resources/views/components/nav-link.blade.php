{{-- Active Saat Navabar Dibuka --}}
    @props(['active' => false])

@php
    $classes = $active
    ? 'rounded-full px-3.5 py-1.5 bg-surface-container-low font-bold text-text-primary transition-colors'
    : 'rounded-full px-3.5 py-1.5 text-text-muted hover:bg-surface-card hover:text-text-primary transition-colors';
@endphp

<a {{$attributes -> merge (['class' => $classes])}}
    @if ($active) aria-current="page" @endif>
    {{ $slot }}
</a>