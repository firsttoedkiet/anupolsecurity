@extends('layouts.app')
@php
    use App\Models\AuditChecklist;
@endphp
@section('page-title')
    {{ __('Edit') }} — {{ __('คำถามการตรวจติดตามคุณภาพภายใน') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a
                href="{{ route('audit-checklist.index') }}">{{ __('คำถามการตรวจติดตามคุณภาพภายใน') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }}</li>
    </ul>
@endsection

@section('content')
    @php $encId = encrypt($checklist->id); @endphp
    {{ Form::model($checklist, ['route' => ['audit-checklist.update', $encId], 'method' => 'PUT']) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Edit') }} — {{ __('คำถามการตรวจติดตามคุณภาพภายใน') }}</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-4">
                        {{ __('audit checklist question_unit_scope_locked', [
                            'scope' => $checklist->question_unit_scope ?: '—',
                        ]) }}
                    </p>
                    <p class="text-muted small mb-4">{{ __('audit_checklist questions hint') }}</p>

                    @include('audit-checklist.partials.header-fields', [
                        'checklist' => $checklist,
                    ])

                    <div class="table-responsive mt-4">
                        <table class="table table-bordered align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 4%" class="text-center">{{ __('audit_checklist table_no') }}</th>
                                    <th style="width: 36%">{{ __('audit_checklist table_question') }}</th>
                                    <th class="text-center" style="width: 18%">{{ __('audit_checklist result_nc') }}</th>
                                    <th class="text-center" style="width: 12%">{{ __('audit_checklist result_ob') }}</th>
                                    <th class="text-center" style="width: 10%">{{ __('audit_checklist result_c') }}</th>
                                    <th style="width: 20%">{{ __('audit_checklist table_evidence') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $prevSection = null; @endphp
                                @foreach ($checklist->responses as $resp)
                                    @if ($prevSection !== $resp->snapshot_section)
                                        @php $prevSection = $resp->snapshot_section; @endphp
                                        <tr class="table-secondary">
                                            <td colspan="6" class="fw-semibold">{{ e($resp->snapshot_section) }}</td>
                                        </tr>
                                    @endif
                                    <tr>
                                        <td class="text-center text-nowrap">{{ e($resp->snapshot_code) }}</td>
                                        <td>{!! nl2br(e($resp->snapshot_text)) !!}</td>
                                        @foreach (['nc' => AuditChecklist::RESULT_NC, 'ob' => AuditChecklist::RESULT_OB, 'c' => AuditChecklist::RESULT_C] as $col => $val)
                                            <td class="text-center">
                                                <div class="form-check d-flex justify-content-center mb-0">
                                                    {{ Form::radio(
                                                        'result[' . $resp->id . ']',
                                                        $val,
                                                        old('result.' . $resp->id, $resp->result) === $val,
                                                        ['class' => 'form-check-input', 'id' => 'r-' . $resp->id . '-' . $col],
                                                    ) }}
                                                </div>
                                            </td>
                                        @endforeach
                                        <td>
                                            {{ Form::textarea(
                                                'remarks[' . $resp->id . ']',
                                                old('remarks.' . $resp->id, $resp->remarks),
                                                ['class' => 'form-control form-control-sm', 'rows' => 2],
                                            ) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer d-flex gap-2">
                    <a href="{{ route('audit-checklist.show', $encId) }}" class="btn btn-light">{{ __('Cancel') }}</a>
                    {{ Form::submit(__('Save'), ['class' => 'btn btn-primary']) }}
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection
