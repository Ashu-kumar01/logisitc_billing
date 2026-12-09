@props(['icon' => 'bi-inbox', 'title' => 'No records found', 'description' => 'Try adjusting your search or filter criteria, or create a new record.'])

<div class="text-center py-5 px-3">
    <div class="text-muted mb-2"><i class="bi {{ $icon }} fs-1"></i></div>
    <h5 class="fw-semibold text-dark mb-1">{{ $title }}</h5>
    <p class="text-muted small mb-3">{{ $description }}</p>
    {{ $slot }}
</div>
