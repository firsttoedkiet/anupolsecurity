@extends('layouts.app')
@php
    use App\Models\AuditChecklist;
@endphp
@section('page-title')
    {{ __('Create') }} — {{ __('คำถามการตรวจติดตามคุณภาพภายใน') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a
                href="{{ route('audit-checklist.index') }}">{{ __('คำถามการตรวจติดตามคุณภาพภายใน') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Create') }}</li>
    </ul>
@endsection

@section('content')
    {{ Form::open(['route' => 'audit-checklist.store', 'method' => 'POST']) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Create') }} — {{ __('คำถามการตรวจติดตามคุณภาพภายใน') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3 mb-4 pb-3 border-bottom align-items-end">
                        <div class="col-md-12 col-lg-8">
                            <div class="form-group">
                                <label class="form-label" for="ac_question_scope_input">{{ __('audit checklist question_unit_scope') }}</label>
                                <input type="text" name="question_unit_scope" id="ac_question_scope_input" maxlength="191"
                                    autocomplete="off" list="ac_scope_suggestions" required
                                    class="form-control @error('question_unit_scope') is-invalid @enderror"
                                    value="{{ $scopeDraft ?? '' }}">
                                <datalist id="ac_scope_suggestions">
                                    @foreach (($scopeSuggestions ?? []) as $s)
                                        <option value="{{ $s }}">{{ $s }}</option>
                                    @endforeach
                                </datalist>
                                <small class="text-muted d-block mt-1">{{ __('audit checklist question_unit_scope hint') }}</small>
                                @error('question_unit_scope')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-auto">
                            <button type="button" class="btn btn-outline-secondary"
                                id="ac_question_scope_reload">{{ __('audit checklist load_scope_questions') }}</button>
                        </div>
                    </div>
                    @if ($questions->isEmpty())
                        <div class="alert alert-warning">{{ __('audit checklist no questions for this scope') }}</div>
                    @else
                        <p class="text-muted small mb-4">{{ __('audit_checklist questions hint') }}</p>
                    @endif

                    @include('audit-checklist.partials.header-fields', [
                        'checklist' => $checklist,
                    ])

                    @if (!$questions->isEmpty())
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
                                    @foreach ($questions as $q)
                                        @if ($prevSection !== $q->section_name)
                                            @php $prevSection = $q->section_name; @endphp
                                            <tr class="table-secondary">
                                                <td colspan="6" class="fw-semibold">{{ e($q->section_name) }}</td>
                                            </tr>
                                        @endif
                                        <tr>
                                            <td class="text-center text-nowrap">{{ e($q->question_code) }}</td>
                                            <td>{!! nl2br(e($q->question_text)) !!}</td>
                                            @foreach (['nc' => AuditChecklist::RESULT_NC, 'ob' => AuditChecklist::RESULT_OB, 'c' => AuditChecklist::RESULT_C] as $col => $val)
                                                <td class="text-center">
                                                    <div class="form-check d-flex justify-content-center mb-0">
                                                        {{ Form::radio('result[' . $q->id . ']', $val, old('result.' . $q->id) === $val, ['class' => 'form-check-input', 'id' => 'r-' . $q->id . '-' . $col]) }}
                                                    </div>
                                                </td>
                                            @endforeach
                                            <td>
                                                {{ Form::textarea('remarks[' . $q->id . ']', old('remarks.' . $q->id), ['class' => 'form-control form-control-sm', 'rows' => 2]) }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
                <div class="card-footer d-flex gap-2">
                    <a href="{{ route('audit-checklist.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                    @if (!$questions->isEmpty())
                        {{ Form::submit(__('Save'), ['class' => 'btn btn-primary']) }}
                    @endif
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection

@push('script-page')
    <script>
        (function () {
            var btn = document.getElementById('ac_question_scope_reload');
            var inp = document.getElementById('ac_question_scope_input');
            if (!btn || !inp) return;
            btn.addEventListener('click', function () {
                var v = inp.value.trim();
                if (!v) {
                    inp.focus();
                    return;
                }
                window.location.href = "{{ route('audit-checklist.create') }}?question_unit_scope=" + encodeURIComponent(v);
            });
        })();
    </script>
@endpush
