@if (Auth::user()->type !== 'client' && app(\App\Services\FinanceDocumentSignatureService::class)->canSignAny(Auth::user(), $document))
    <li class="list-inline-item align-bottom me-2">
        <a href="{{ $href }}" class="btn btn-sm btn-primary">
            <i class="ti ti-signature"></i> {{ __('ลงลายเซ็น') }}
        </a>
    </li>
@endif
