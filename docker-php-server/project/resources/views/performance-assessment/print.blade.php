@extends('layouts.app')

@section('page-title')
    {{ __('Performance Assessment') }} - {{ $assessment->assessment_date->format('d/m/Y') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('performance-assessment.index') }}">{{ __('Performance Assessment') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
<script>
    $(document).on('click', '.print', function() {
        var fileName = '{{ "assessment-" . $assessment->assessment_date->format("Y-m-d") . "-" . ($assessment->appraisee->id ?? "") }}';
        var originalTitle = document.title;
        document.title = fileName;
        $('.action').addClass('d-none');
        var printContents = document.getElementById('document-print').innerHTML;
        var originalContents = document.body.innerHTML;
        document.body.innerHTML = printContents;
        window.print();
        document.body.innerHTML = originalContents;
        document.title = originalTitle;
        $('.action').removeClass('d-none');
    });
</script>
@endpush

@section('content')
    <div id="document-print">
        <div class="print-fit">
        <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('performance-assessment.show', encrypt($assessment->id)) }}" class="avtar avtar-s btn-link-secondary"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Back') }}">
                                <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                            </a>
                        </li>
                        <li class="list-inline-item align-bottom me-2">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary print"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Print') }}">
                                <i class="ph-duotone ph-printer f-22"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-sm-12">
            @include('partials.print-company-letterhead', [
                'letterheadRowClass' => 'row align-items-start mb-3 pb-3 print-header',
            ])

            <style>
                .paper-form { font-family: "Sarabun", sans-serif; color: #000; line-height: 1.35; font-size: 12px; }
                .paper-row { display: flex; flex-wrap: wrap; align-items: baseline; margin-bottom: 5px; }
                .paper-label { white-space: nowrap; margin-right: 5px; font-size: 12px; }
                .paper-input { border-bottom: 1px dotted #000; padding: 0 5px; flex-grow: 1; min-width: 90px; }
                .paper-input.fixed-small { flex-grow: 0; width: 110px; }
                .paper-input.fixed-medium { flex-grow: 0; width: 190px; }
                h3.form-title { text-align: center; text-decoration: underline; font-weight: bold; margin-bottom: 8px; font-size: 15px; }
                .eval-table { font-size: 11px; line-height: 1.2; margin-bottom: 8px !important; }
                .eval-table th, .eval-table td { vertical-align: middle !important; padding: 4px 5px !important; }
                .eval-table thead th { background: #f8f9fa; font-weight: 600; text-align: center; color: #000; }
                .eval-table .col-no { width: 32px; text-align: center; }
                .eval-table .col-title { min-width: 150px; }
                .eval-table .col-rating { width: 42px; text-align: center; }
                .eval-table .col-remarks { min-width: 95px; }
                .score-table { font-size: 11px; max-width: 580px; margin-bottom: 8px !important; }
                .score-table th, .score-table td { padding: 4px 7px !important; }
                .analysis-section { margin-top: 10px; }
                .analysis-section .paper-row { margin-bottom: 6px; }
                
                @page { size: A4; margin: 12mm; }
                @media print {
                    .no-print { display: none !important; }
                    html, body { margin: 0 !important; padding: 0 !important; }
                    .print-fit { transform: scale(1.08); transform-origin: top left; width: 92.59%; }
                    .card { border: none !important; box-shadow: none !important; margin-bottom: 0 !important; }
                    .card-body { padding: 0 !important; }
                    .print-page { page-break-inside: avoid !important; }
                    #document-print { page-break-inside: avoid !important; }
                    
                    .print-header { margin-bottom: 5px !important; padding-bottom: 5px !important; border-bottom: 1px solid #000 !important; }
                    .print-header > .col-auto:first-child img { max-height: 115px !important; width: auto; }
                    .print-header > .col-auto.text-end img { max-height: 58px !important; width: auto; }
                    .print-header h5 { font-size: 15px !important; line-height: 1.2 !important; margin-bottom: 0 !important; }
                    .print-header h6 { font-size: 13px !important; line-height: 1.2 !important; margin-bottom: 0 !important; }
                    .print-header > .col.ps-0 > div { font-size: 12px !important; line-height: 1.35 !important; }

                    .paper-form { font-size: 12px !important; line-height: 1.35 !important; }
                    .paper-label { font-size: 12px !important; }
                    h3.form-title { font-size: 14px !important; margin-bottom: 6px !important; }
                    .paper-row { margin-bottom: 5px !important; }
                    
                    .eval-table { font-size: 11px !important; margin-bottom: 6px !important; }
                    .eval-table th, .eval-table td { padding: 4px 5px !important; }
                    .eval-table .col-no { width: 30px !important; }
                    .eval-table .col-rating { width: 38px !important; }
                    
                    .score-table { font-size: 11px !important; margin-bottom: 6px !important; }
                    .score-table th, .score-table td { padding: 4px 6px !important; }
                    
                    .analysis-section { margin-top: 10px !important; }
                    .analysis-section h6 { font-size: 12px !important; margin-bottom: 5px !important; }
                    .analysis-section .paper-row { margin-bottom: 6px !important; }
                    .paper-input { font-size: 11px !important; min-height: 22px !important; }
                }
            </style>

            <div class="card bg-white print-page">
                <div class="card-body p-3 paper-form">
                    <h3 class="form-title">{{ $assessment->assessmentForm->name }}</h3>

                    <div class="paper-row">
                        <span class="paper-label">{{ __('Appraisee') }}</span>
                        <div class="paper-input">{{ $assessment->appraisee->name ?? '' }}</div>
                    </div>
                    <div class="paper-row">
                        <span class="paper-label">{{ __('Appraiser') }}</span>
                        <div class="paper-input fixed-medium">{{ $assessment->appraiser->name ?? '' }}</div>
                        <span class="paper-label ms-3">{{ __('Position') }}</span>
                        <div class="paper-input fixed-small">{{ $assessment->position ?? '' }}</div>
                        <span class="paper-label ms-3">{{ __('Date') }}</span>
                        <div class="paper-input fixed-small">{{ $assessment->assessment_date->format('d/m/Y') }}</div>
                    </div>

                    @php $resultsByItem = $assessment->results->keyBy('assessment_form_item_id'); @endphp
                    <table class="table table-bordered mt-3 eval-table">
                        <thead>
                            <tr>
                                <th class="col-no">{{ __('No.') }}</th>
                                <th class="col-title">{{ __('Title Evaluation') }}</th>
                                @foreach ($assessment->assessmentForm->ratingLevels as $level)
                                    <th class="col-rating">{{ $level->name }}</th>
                                @endforeach
                                <th class="col-remarks">{{ __('Remarks') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($assessment->assessmentForm->items as $idx => $item)
                                @php $res = $resultsByItem->get($item->id); @endphp
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td>{{ $item->title }}</td>
                                    @foreach ($assessment->assessmentForm->ratingLevels as $level)
                                        <td class="text-center">
                                            @if ($res && $res->assessment_form_rating_level_id == $level->id)
                                                ✓
                                            @else
                                                &nbsp;
                                            @endif
                                        </td>
                                    @endforeach
                                    <td>{{ $res->remarks ?? '' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    @if ($assessment->assessmentForm->ratingLevels->isNotEmpty())
                        @php
                            $levels = $assessment->assessmentForm->ratingLevels->sortByDesc('score')->values();
                            $levelCount = $levels->count();
                            $levelPoints = $levels->mapWithKeys(fn($l, $i) => [$l->id => $levelCount - $i]);
                            $itemCount = $assessment->assessmentForm->items->count();
                            $maxTotalScore = $itemCount * $levelCount;
                            $totalScore = $assessment->results->unique('assessment_form_item_id')->sum(function ($r) use ($levelPoints) {
                                return $levelPoints[$r->assessment_form_rating_level_id] ?? 0;
                            });
                            $percent = $maxTotalScore > 0 ? round(($totalScore / $maxTotalScore) * 100) : 0;
                            $matchedLevel = $levels->first(fn($l) => $percent >= $l->score);
                        @endphp
                        <div class="mt-3">
                            <h6 class="fw-bold mb-2" style="font-size: 13px;">{{ __('Performance Results') }}</h6>
                            <table class="table table-bordered score-table">
                                <thead>
                                    <tr>
                                        @foreach ($assessment->assessmentForm->ratingLevels as $level)
                                            <th class="text-center {{ $matchedLevel && $matchedLevel->id == $level->id ? 'text-success fw-bold' : '' }}">{{ $level->name }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        @foreach ($assessment->assessmentForm->ratingLevels as $level)
                                            <td class="text-center {{ $matchedLevel && $matchedLevel->id == $level->id ? 'text-success fw-bold' : '' }}">≥ {{ $level->score }}</td>
                                        @endforeach
                                    </tr>
                                </tbody>
                            </table>
                            <div class="paper-row mt-2">
                                <span class="paper-label fw-bold">{{ __('Total Score') }}</span>
                                <div class="paper-input" style="flex-grow: 0; width: 80px;">{{ $totalScore }} / {{ $maxTotalScore }} {{ __('points') }}</div>
                            </div>
                        </div>
                    @endif

                    <div class="analysis-section mt-4">
                        <h6 class="fw-bold mb-2" style="font-size: 13px;">{{ __('Potential Analysis') }}</h6>
                        <div class="paper-row">
                            <span class="paper-label" style="min-width: 210px;">{{ __('Strengths or outstanding achievements') }}</span>
                            <div class="paper-input" style="min-height: 24px;">{{ $assessment->strengths ?: '' }}</div>
                        </div>
                        <div class="paper-row">
                            <span class="paper-label" style="min-width: 210px;">{{ __('Weaknesses that need improvement') }}</span>
                            <div class="paper-input" style="min-height: 24px;">{{ $assessment->weaknesses ?: '' }}</div>
                        </div>
                        <div class="paper-row">
                            <span class="paper-label" style="min-width: 210px;">{{ __('Areas for further development') }}</span>
                            <div class="paper-input" style="min-height: 24px;">{{ $assessment->areas_for_development ?: '' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </div>
        </div>
    </div>
@endsection
