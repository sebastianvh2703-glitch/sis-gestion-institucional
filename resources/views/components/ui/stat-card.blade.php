@props([
    'label',
    'value',
    'icon' => null,
    'hint' => null,
    'valueAttributes' => [],
    'hintAttributes' => [],
])

<article {{ $attributes->class(['ac-stat-card']) }}>
    @if($icon)
        <span class="ac-stat-card__icon" aria-hidden="true"><i class="{{ $icon }}"></i></span>
    @endif
    <div class="ac-stat-card__copy">
        <span class="ac-stat-card__label">{{ $label }}</span>
        <strong {{ (new \Illuminate\View\ComponentAttributeBag($valueAttributes))->class(['ac-stat-card__value']) }}>{{ $value }}</strong>
        @if($hint)
            <span {{ (new \Illuminate\View\ComponentAttributeBag($hintAttributes))->class(['ac-stat-card__label', 'ac-stat-card__hint']) }}>{{ $hint }}</span>
        @endif
    </div>
</article>
