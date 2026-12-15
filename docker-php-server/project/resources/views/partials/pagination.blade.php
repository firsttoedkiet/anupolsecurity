@php
    /** @var \Illuminate\Contracts\Pagination\Paginator|\Illuminate\Contracts\Pagination\LengthAwarePaginator|null $paginator */
@endphp
@if (isset($paginator) && $paginator instanceof \Illuminate\Contracts\Pagination\Paginator && $paginator->hasPages())
    <div class="d-flex justify-content-center mt-3">
        {{ $paginator->withQueryString()->links() }}
    </div>
@endif
