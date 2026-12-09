@props(['variant' => 'primary', 'type' => 'submit', 'icon' => null])

<button type="{{ $type }}" {{ $attributes->merge(['class' => "btn btn-{$variant} d-inline-flex align-items-center gap-1"]) }}>
    @if($icon)<i class="bi {{ $icon }}"></i>@endif
    <span>{{ $slot }}</span>
</button>
