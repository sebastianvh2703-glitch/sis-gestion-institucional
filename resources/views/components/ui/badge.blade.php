@props([
    'variant' => 'neutral',
])

@php
    $safeVariant = in_array($variant, ['success', 'warning', 'danger', 'info', 'neutral'], true)
        ? $variant
        : 'neutral';
@endphp

<span {{ $attributes->class(['ac-badge', "ac-badge--{$safeVariant}"]) }}>
    {{ $slot }}
</span>
