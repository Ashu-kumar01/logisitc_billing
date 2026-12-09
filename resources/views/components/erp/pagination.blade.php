@props(['paginator'])

@if($paginator && $paginator->hasPages())
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 py-2 border-top bg-light-subtle small">
        <div class="text-muted">
            Showing {{ $paginator->firstItem() }} to {{ $paginator->lastItem() }} of {{ $paginator->total() }} entries
        </div>
        <div>
            {{ $paginator->links() }}
        </div>
    </div>
@endif
