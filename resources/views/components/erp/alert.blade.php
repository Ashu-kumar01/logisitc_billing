@props(['type' => 'info', 'message' => null])

@php
    $icon = match ($type) {
        'success' => 'bi-check-circle-fill',
        'danger' => 'bi-exclamation-octagon-fill',
        'warning' => 'bi-exclamation-triangle-fill',
        default => 'bi-info-circle-fill',
    };
@endphp

<div {{ $attributes->merge(['class' => "alert alert-{$type} alert-dismissible fade show d-flex align-items-center gap-2"]) }} role="alert">
    <i class="bi {{ $icon }}"></i>
    <div class="flex-grow-1">{{ $message ?? $slot }}</div>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
