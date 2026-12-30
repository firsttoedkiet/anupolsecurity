@extends('layouts.app')
@section('page-title')
    {{ $quotation->quotation_prefix_id }} {{ __('Details') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('quotation.index') }}">{{ __('Quotation') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Details') }}</li>
@endsection
@php
    $settings = settings();
    $qtAppStatus = (string) ($quotation->approval_status ?: 'draft');
    $qtLockedForEdit = in_array($qtAppStatus, ['pending_mk_manager', 'pending_executive', 'approved'], true);
@endphp
@section('content')
<div class="row">
    <div class="col-sm-12">
        <div class="alert alert-light border d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 d-print-none">
            <div class="small"><i class="ti ti-checks text-primary me-1"></i> <strong>{{ __('Quotation Approval & Customer Response Workflow') }}:</strong> {{ __('Status') }} <span class="badge bg-primary">{{ __(\Illuminate\Support\Str::headline($quotation->approval_status ?: 'draft')) }}</span> ({{ __('Revision') }} {{ $quotation->revision_no ?: 1 }})</div>
            <a href="{{ route('marketing.v24.quotation.show', $quotation->id) }}" class="btn btn-sm btn-primary">{{ __('Open in Approval Page') }} →</a>
        </div>
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">{{ __('ใบเสนอราคา') }} {{ $quotation->quotation_prefix_id }}</h5>
                <div class="d-flex gap-1 flex-wrap">
                    @can('show quotation')
                        <a href="{{ route('quotation.document', encrypt($quotation->id)) }}" class="btn btn-sm btn-info" target="_blank"><i class="ti ti-file-text"></i> {{ __('Document') }}</a>
                        @if($quotation->signed_document)
                        <a href="{{ signedDownloadUrl('quotation.signed-document.download', encrypt($quotation->id)) }}" class="btn btn-sm btn-success" target="_blank"><i class="ti ti-file-check"></i> {{ __('Signed document') }}</a>
                        @endif
                        @if(!empty($quotation->company_profile_version_id))
                        <a href="{{ signedDownloadUrl('marketing.templates.versions.download', $quotation->company_profile_version_id) }}" class="btn btn-sm btn-outline-primary" target="_blank"><i class="ti ti-download"></i> {{ __('Company Profile') }}</a>
                        @endif
                        @php
                            $qAnySig = collect([
                                $quotation->sign_proposer ?? null,
                                $quotation->sign_managing_director ?? null,
                                $quotation->signatory_signature ?? null,
                            ])->first(fn ($p) => $p && \Illuminate\Support\Facades\Storage::disk('public')->exists($p));
                        @endphp
                        @if($qAnySig)
                        <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($qAnySig) }}" class="btn btn-sm btn-outline-success" target="_blank"><i class="ti ti-writing"></i> {{ __('ลายเซ็นในเอกสาร') }}</a>
                        @endif
                    @endcan
                    @can('edit quotation')
                        @if (!$qtLockedForEdit)
                            <a href="{{ route('quotation.edit', encrypt($quotation->id)) }}" class="btn btn-sm btn-secondary"><i class="ti ti-edit"></i> {{ __('Edit') }}</a>
                        @endif
                    @endcan
                </div>
            </div>
            <div class="card-body quotation-document">
                @include('quotation.partials.quotation-document-styles', ['styleScope' => '.quotation-document'])

                @php
                    $qShowSig = function (?string $path): ?string {
                        if (empty($path) || !\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
                            return null;
                        }
                        return \Illuminate\Support\Facades\Storage::disk('public')->url($path);
                    };
                    $urlProposer = $qShowSig($quotation->sign_proposer ?? null);
                    $urlDirector = $qShowSig($quotation->sign_managing_director ?? null);
                    $urlOrder = $qShowSig($quotation->signatory_signature ?? null);
                @endphp
                @if($urlProposer || $urlDirector || $urlOrder)
                <div class="alert alert-light border mb-4">
                    <strong class="d-block mb-2">{{ __('ลายเซ็นในเอกสาร (3 ช่อง)') }}</strong>
                    <div class="row g-2">
                        @if($urlProposer)
                        <div class="col-md-4 text-center">
                            <div class="small text-muted mb-1">{{ __('Proposer') }}</div>
                            <img src="{{ $urlProposer }}" alt="" class="img-fluid border rounded bg-white" style="max-height: 72px;">
                        </div>
                        @endif
                        @if($urlDirector)
                        <div class="col-md-4 text-center">
                            <div class="small text-muted mb-1">{{ __('Managing Director') }}</div>
                            <img src="{{ $urlDirector }}" alt="" class="img-fluid border rounded bg-white" style="max-height: 72px;">
                        </div>
                        @endif
                        @if($urlOrder)
                        <div class="col-md-4 text-center">
                            <div class="small text-muted mb-1">{{ __('Order Confirmer') }}</div>
                            <img src="{{ $urlOrder }}" alt="" class="img-fluid border rounded bg-white" style="max-height: 72px;">
                        </div>
                        @endif
                    </div>
                </div>
                @endif

                @include('quotation.partials.complete-stamp', ['quotation' => $quotation, 'settings' => $settings])
                <h5 class="text-center fw-bold doc-title">{{ __('Quotation') }}</h5>

                @include('quotation.partials.customer-info-block', ['quotation' => $quotation])

                @include('quotation.partials.pricing-table', ['quotation' => $quotation])

                @include('quotation.partials.equipment-table', ['quotation' => $quotation, 'showInternalCost' => auth()->user()->canViewDocumentPrices()])

                @php
                    // TOR SYS-05: ตัวชี้วัดภายใน — ต้นทุน/กำไร ไม่แสดงบนเอกสารที่ลูกค้าเห็น (d-print-none)
                    $quotationProfit = $quotation->profit_percent;
                    $minProfitCfg = null;
                    if ($quotationProfit !== null) {
                        try {
                            $minProfitCfg = \App\Models\GeneralSetting::getForParent(parentId())['min_profit_percent'] ?? null;
                        } catch (\Throwable $e) {
                            $minProfitCfg = null;
                        }
                    }
                @endphp
                @if($quotationProfit !== null)
                    <div class="alert {{ $minProfitCfg !== null && $minProfitCfg !== '' && $quotationProfit < (float) $minProfitCfg ? 'alert-warning' : 'alert-light border' }} d-print-none py-2 small">
                        {{ __('ต้นทุนรวม/เดือน') }}: {{ number_format((float) $quotation->total_cost, 2) }} ฿
                        · {{ __('กำไร') }}: {{ number_format($quotationProfit, 2) }} %
                        @if($minProfitCfg !== null && $minProfitCfg !== '' && $quotationProfit < (float) $minProfitCfg)
                            <strong class="ms-2">{{ __('ต่ำกว่ากำไรขั้นต่ำที่ตั้งไว้') }} ({{ rtrim(rtrim(number_format((float) $minProfitCfg, 2), '0'), '.') }} %) {{ __('— ควรทบทวนราคา') }}</strong>
                        @endif
                    </div>
                @endif

                @include('quotation.partials.contact-block', ['quotation' => $quotation, 'settings' => $settings])

                @include('quotation.partials.signature-blocks', ['quotation' => $quotation])

                @include('quotation.partials.footer-notes-display', ['quotation' => $quotation, 'settings' => $settings])

                @if(!empty($quotation->images) && count($quotation->images) > 0)
                <hr class="mt-4">
                <h6>{{ __('Images') }}</h6>
                <div class="d-flex flex-wrap gap-2 mt-2">
                    @foreach($quotation->images as $img)
                    <a href="{{ asset(Storage::url('upload/quotation/' . $img)) }}" target="_blank" class="d-inline-block">
                        <img src="{{ asset(Storage::url('upload/quotation/' . $img)) }}" alt="" class="rounded border" style="max-width: 120px; max-height: 120px; object-fit: cover;">
                    </a>
                    @endforeach
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
