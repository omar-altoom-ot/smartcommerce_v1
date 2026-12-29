@php
    $size = $size ?? 20;
    $iconName = \App\Support\UiIcon::resolve($name);
    $class = trim('icon icon--'.$iconName.' '.(\App\Support\UiIcon::directional($iconName) ? 'icon--directional ' : '').($class ?? ''));
@endphp
<svg class="{{ $class }}" data-icon="{{ $iconName }}" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none"
     stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    <use href="{{ asset('images/ui-icons.svg') }}#{{ $iconName }}"></use>
</svg>
