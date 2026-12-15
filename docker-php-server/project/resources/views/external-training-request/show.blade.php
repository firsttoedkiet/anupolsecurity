@extends('layouts.app')

@section('page-title')
    {{ __('ขออนุมัติอบรมภายนอก') }} — {{ $record->document_no }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('external-training-request.index') }}">{{ __('ขออนุมัติอบรมภายนอก') }}</a></li>
        <li class="breadcrumb-item active">{{ $record->document_no }}</li>
    </ul>
@endsection

@section('content')
    @php
        $settings = settings();
        $sym = $settings['CURRENCY_SYMBOL'] ?? '';
        $total = $record->participantsTotalCost();
        $etrSigSrc = function (?string $path) {
            if ($path === null || $path === '') {
                return null;
            }
            if (! \Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
                return null;
            }

            return \Illuminate\Support\Facades\Storage::disk('public')->url($path);
        };
    @endphp
    <div class="row">
        <div class="col-lg-10">
            <div class="card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="mb-0">{{ $record->document_no }}</h5>
                    <div class="d-flex flex-wrap gap-1">
                        <a href="{{ route('external-training-request.print', encrypt($record->id)) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                            <i class="ti ti-printer"></i> {{ __('Print') }}
                        </a>
                        @if (Gate::check('edit external training request'))
                            <a href="{{ route('external-training-request.edit', encrypt($record->id)) }}" class="btn btn-sm btn-primary">{{ __('Edit') }}</a>
                        @endif
                        <a href="{{ route('external-training-request.index') }}" class="btn btn-sm btn-light">{{ __('Back') }}</a>
                    </div>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-3">{{ __('external training field requester name') }}</dt>
                        <dd class="col-sm-9">{{ $record->requester_name }}</dd>
                        <dt class="col-sm-3">{{ __('external training field request date') }}</dt>
                        <dd class="col-sm-9">{{ $record->request_date?->format('d/m/Y') }}</dd>
                        <dt class="col-sm-3">{{ __('external training field course name') }}</dt>
                        <dd class="col-sm-9">{{ $record->course_name }}</dd>
                        <dt class="col-sm-3">{{ __('external training field organizing agency') }}</dt>
                        <dd class="col-sm-9">{{ $record->organizing_agency ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('external training field venue') }}</dt>
                        <dd class="col-sm-9">{{ $record->venue ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('external training field training dates') }}</dt>
                        <dd class="col-sm-9">{{ $record->training_dates_text ?: '—' }}</dd>
                    </dl>
                    <h6 class="mt-3">{{ __('external training field objectives') }}</h6>
                    <ol class="mb-3">
                        @foreach ($record->objectivesList() as $line)
                            <li>{{ $line }}</li>
                        @endforeach
                    </ol>
                    <h6>{{ __('external training field participants') }}</h6>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>{{ __('external training col participant name') }}</th>
                                    <th>{{ __('external training col department') }}</th>
                                    <th class="text-end">{{ __('external training col cost per person') }}</th>
                                    <th>{{ __('external training col remarks') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($record->participants as $p)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $p->participant_name }}</td>
                                        <td>{{ $p->department ?: '—' }}</td>
                                        <td class="text-end">{{ $sym }}{{ number_format((float) $p->cost_per_person, 2) }}</td>
                                        <td>{{ $p->remarks ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="3" class="text-end">{{ __('external training total cost') }}</td>
                                    <td class="text-end">{{ $sym }}{{ number_format($total, 2) }}</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <h6 class="mt-3">{{ __('external training section pre approval signatures') }}</h6>
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <p class="small mb-1 fw-bold">{{ __('external training signer requester') }}</p>
                            <p class="small mb-1">{{ $record->signer_requester_name ?: '—' }}</p>
                            @if ($src = $etrSigSrc($record->signer_requester_signature))
                                <img src="{{ $src }}" alt="" class="border rounded bg-white p-1" style="max-height:72px;">
                            @endif
                        </div>
                        <div class="col-md-4">
                            <p class="small mb-1 fw-bold">{{ __('external training signer reviewer') }}</p>
                            <p class="small mb-1">{{ $record->signer_reviewer_name ?: '—' }}</p>
                            @if ($src = $etrSigSrc($record->signer_reviewer_signature))
                                <img src="{{ $src }}" alt="" class="border rounded bg-white p-1" style="max-height:72px;">
                            @endif
                        </div>
                        <div class="col-md-4">
                            <p class="small mb-1 fw-bold">{{ __('external training signer approver') }}</p>
                            <p class="small mb-1">{{ $record->signer_approver_name ?: '—' }}</p>
                            @if ($src = $etrSigSrc($record->signer_approver_signature))
                                <img src="{{ $src }}" alt="" class="border rounded bg-white p-1" style="max-height:72px;">
                            @endif
                        </div>
                    </div>
                    <h6>{{ __('external training section post evaluation') }}</h6>
                    <p class="mb-2" style="white-space: pre-wrap;">{{ $record->post_training_summary ?: '—' }}</p>
                    <ul class="small">
                        <li>{{ __('external training eval certification') }}: {{ $record->eval_certification ? __('Yes') : __('No') }}</li>
                        <li>{{ __('external training eval post report') }}: {{ $record->eval_post_training_report ? __('Yes') : __('No') }}</li>
                        <li>{{ __('external training eval supervisor') }}: {{ $record->eval_supervisor_evaluation ? __('Yes') : __('No') }}</li>
                        <li>{{ __('external training eval work output') }}: {{ $record->eval_work_output ? __('Yes') : __('No') }}</li>
                        <li>{{ __('external training eval other') }}: {{ $record->eval_other ? ($record->eval_other_text ?: __('Yes')) : __('No') }}</li>
                    </ul>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <p class="small mb-1 fw-bold">{{ __('external training signer evidence checker') }}</p>
                            <p class="small mb-1">{{ $record->signer_evidence_checker_name ?: '—' }}</p>
                            @if ($src = $etrSigSrc($record->signer_evidence_checker_signature))
                                <img src="{{ $src }}" alt="" class="border rounded bg-white p-1" style="max-height:72px;">
                            @endif
                        </div>
                        <div class="col-md-6">
                            <p class="small mb-1 fw-bold">{{ __('external training signer final approver') }}</p>
                            <p class="small mb-1">{{ $record->signer_final_approver_name ?: '—' }}</p>
                            @if ($src = $etrSigSrc($record->signer_final_approver_signature))
                                <img src="{{ $src }}" alt="" class="border rounded bg-white p-1" style="max-height:72px;">
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
