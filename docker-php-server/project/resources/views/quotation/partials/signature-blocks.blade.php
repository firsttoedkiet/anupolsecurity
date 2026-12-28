<div class="quotation-signature-section mt-2">
    <div class="quotation-signature-box">
    <table class="quotation-signature-table" role="presentation">
        <tr class="quotation-signature-titles">
            <td>
                <p class="mb-0 fw-bold">{{ __('Proposer') }}</p>
            </td>
            <td>
                <p class="mb-0 fw-bold">{{ __('Managing Director') }}</p>
            </td>
            <td>
                <p class="mb-0 fw-bold quotation-signature-title-full">{{ __('Approved to proceed according to this quotation document') }}</p>
                <p class="mb-0 fw-bold quotation-signature-title-short">เห็นชอบตามใบเสนอราคา</p>
            </td>
        </tr>
        <tr class="quotation-signature-lines">
            <td>
                <div class="quotation-signature-line">
                    @if($quotation->sign_proposer && \Illuminate\Support\Facades\Storage::disk('public')->exists($quotation->sign_proposer))
                        <img src="{{ asset('storage/' . ltrim($quotation->sign_proposer, '/')) }}" alt="">
                    @endif
                </div>
            </td>
            <td>
                <div class="quotation-signature-line">
                    @if($quotation->sign_managing_director && \Illuminate\Support\Facades\Storage::disk('public')->exists($quotation->sign_managing_director))
                        <img src="{{ asset('storage/' . ltrim($quotation->sign_managing_director, '/')) }}" alt="">
                    @endif
                </div>
            </td>
            <td>
                <div class="quotation-signature-line">
                    @if($quotation->signatory_signature && \Illuminate\Support\Facades\Storage::disk('public')->exists($quotation->signatory_signature))
                        <img src="{{ asset('storage/' . ltrim($quotation->signatory_signature, '/')) }}" alt="">
                    @endif
                </div>
            </td>
        </tr>
        <tr class="quotation-signature-meta">
            <td>
                @php($stamped = \App\Services\Marketing\ApproverSignatureService::isStamped($quotation->sign_proposer))
                <p class="mb-0">({{ $stamped ? ($quotation->mkManagerReviewer?->name ?? '______________________') : '______________________' }})</p>
                <p class="mb-0">{{ __('Sales Manager') }}</p>
                <p class="quotation-signature-date mb-0">วันที่ {{ $stamped ? dateFormatThaiBuddhist($quotation->mk_manager_reviewed_at) : '______________________' }}</p>
            </td>
            <td>
                @php($stamped = \App\Services\Marketing\ApproverSignatureService::isStamped($quotation->sign_managing_director))
                <p class="mb-0">({{ $stamped ? ($quotation->executiveReviewer?->name ?? '______________________') : '______________________' }})</p>
                <p class="quotation-signature-date mb-0">วันที่ {{ $stamped ? dateFormatThaiBuddhist($quotation->executive_reviewed_at) : '______________________' }}</p>
            </td>
            <td>
                <p class="mb-0">(______________________)</p>
                <p class="mb-0">{{ __('Order Confirmer') }}</p>
                <p class="quotation-signature-date mb-0">วันที่ ______________________</p>
            </td>
        </tr>
    </table>
    </div>
</div>
