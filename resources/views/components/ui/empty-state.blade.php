@props([
    'title',
    'description' => null,
    'icon' => 'fa-regular fa-folder-open',
])

<section {{ $attributes->class(['ac-empty-state']) }} role="status">
    <span class="ac-empty-state__icon" aria-hidden="true"><i class="{{ $icon }}"></i></span>
    <h2 class="ac-empty-state__title">{{ $title }}</h2>
    @if($description)
        <p class="ac-empty-state__description">{{ $description }}</p>
    @endif
    @if(isset($actions) && $actions->isNotEmpty())
        <div class="ac-empty-state__actions">{{ $actions }}</div>
    @endif
</section>
