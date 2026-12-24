@props([
    'title',
    'description' => null,
    'eyebrow' => null,
])

<header {{ $attributes->class(['ac-page-header']) }}>
    <div class="ac-page-header__copy">
        @if($eyebrow)
            <span class="ac-page-header__eyebrow">{{ $eyebrow }}</span>
        @endif
        <h1 class="ac-page-header__title">{{ $title }}</h1>
        @if($description)
            <p class="ac-page-header__description">{{ $description }}</p>
        @endif
    </div>
    @if(isset($actions) && $actions->isNotEmpty())
        <div class="ac-page-header__actions">{{ $actions }}</div>
    @endif
</header>
