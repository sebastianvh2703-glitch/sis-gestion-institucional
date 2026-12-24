@props([
    'label',
    'value',
    'icon' => null,
    'hint' => null,
])

<article {{ $attributes->class(['ac-stat-card']) }}>
    @if($icon)
        <span class="ac-stat-card__icon" aria-hidden="true"><i class="{{ $icon }}"></i></span>
    @endif
    <div class="ac-stat-card__copy">
        <span class="ac-stat-card__label">{{ $label }}</span>
        <strong class="ac-stat-card__value">{{ $value }}</strong>
        @if($hint)
            <span class="ac-stat-card__label">{{ $hint }}</span>
        @endif
    </div>
</article>
