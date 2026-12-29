@php
    $proposerApproval = \App\Services\Marketing\ApproverSignatureService::approval($quotation, 'proposer');
    $directorApproval = \App\Services\Marketing\ApproverSignatureService::approval($quotation, 'managing_director');
@endphp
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
                    @elseif($proposerApproval)
                        <span class="quotation-signature-name">{{ $proposerApproval['name'] }}</span>
                    @endif
                </div>
            </td>
            <td>
                <div class="quotation-signature-line">
                    @if($quotation->sign_managing_director && \Illuminate\Support\Facades\Storage::disk('public')->exists($quotation->sign_managing_director))
                        <img src="{{ asset('storage/' . ltrim($quotation->sign_managing_director, '/')) }}" alt="">
                    @elseif($directorApproval)
                        <span class="quotation-signature-name">{{ $directorApproval['name'] }}</span>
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
                <p class="mb-0">({{ $proposerApproval['name'] ?? '______________________' }})</p>
                <p class="mb-0">{{ __('Sales Manager') }}</p>
                <p class="quotation-signature-date mb-0">วันที่ {{ $proposerApproval ? dateFormatThaiBuddhist($proposerApproval['at']) : '______________________' }}</p>
            </td>
            <td>
                <p class="mb-0">({{ $directorApproval['name'] ?? '______________________' }})</p>
                <p class="quotation-signature-date mb-0">วันที่ {{ $directorApproval ? dateFormatThaiBuddhist($directorApproval['at']) : '______________________' }}</p>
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
