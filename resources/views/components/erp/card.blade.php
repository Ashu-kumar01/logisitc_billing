@props(['title' => null])

<div {{ $attributes->merge(['class' => 'erp-card mb-3']) }}>
    @if($title || isset($headerActions))
        <div class="erp-card-header">
            @if($title)
                <h2 class="h6 fw-bold mb-0">{{ $title }}</h2>
            @endif
            @isset($headerActions)
                <div class="d-flex gap-2">{{ $headerActions }}</div>
            @endisset
        </div>
    @endif
    <div class="p-3 p-md-4">
        {{ $slot }}
    </div>
</div>
