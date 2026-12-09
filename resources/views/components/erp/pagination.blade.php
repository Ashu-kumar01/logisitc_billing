@props(['paginator'])

@if($paginator && $paginator->hasPages())
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 px-3 py-2 border-top bg-light-subtle small text-center text-md-start">
        <div class="text-muted">
            Showing {{ $paginator->firstItem() }} to {{ $paginator->lastItem() }} of {{ $paginator->total() }} entries
        </div>
        <div class="overflow-auto mw-100">
            {{ $paginator->onEachSide(1)->links() }}
        </div>
    </div>
@endif
