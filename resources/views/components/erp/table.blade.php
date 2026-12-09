<div class="table-responsive">
    <table {{ $attributes->merge(['class' => 'table table-hover align-middle mb-0']) }}>
        @isset($head)
            <thead>{{ $head }}</thead>
        @endisset
        <tbody>
            {{ $slot }}
        </tbody>
    </table>
</div>
