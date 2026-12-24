@props([
    'density' => 'standard',
])

<div
    {{ $attributes->class(['ac-table-shell']) }}
    @if($density === 'compact') data-table-density="compact" @endif
>
    {{ $slot }}
</div>
