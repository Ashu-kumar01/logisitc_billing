@props(['status'])

@php
    $normalized = strtolower((string) $status);
    $badgeClass = match ($normalized) {
        'active', 'delivered', 'paid', 'completed', 'issued' => 'bg-success-subtle text-success border border-success-subtle',
        'booked', 'received', 'ready_for_dispatch' => 'bg-primary-subtle text-primary border border-primary-subtle',
        'dispatched', 'in_transit', 'partially_dispatched', 'partially_delivered', 'partial' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        'cancelled', 'failed_delivery', 'returned', 'inactive', 'unpaid', 'reversed', 'maintenance' => 'bg-danger-subtle text-danger border border-danger-subtle',
        default => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
    };
    $label = ucwords(str_replace('_', ' ', (string) $status));
@endphp

<span {{ $attributes->merge(['class' => "badge rounded-pill fw-semibold px-2 py-1 {$badgeClass}"]) }}>
    {{ $label }}
</span>
