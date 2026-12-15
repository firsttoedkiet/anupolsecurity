@php
    use Collective\Html\FormFacade as Form;
    $record = $record ?? new \App\Models\ExternalTrainingRequest();
    $objectiveLines = old('objectives');
    if ($objectiveLines === null) {
        $objectiveLines = $defaultObjectives ?? ['', ''];
    }
    if (! is_array($objectiveLines)) {
        $objectiveLines = ['', ''];
    }
    $participantRows = old('participants');
    if ($participantRows === null) {
        $participantRows = $defaultParticipants ?? [];
    }
    if (! is_array($participantRows) || $participantRows === []) {
        $participantRows = [['participant_name' => '', 'department' => '', 'cost_per_person' => '', 'remarks' => '']];
    }
@endphp

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('external training field requester name') }} <span class="text-danger">*</span></label>
        {{ Form::text('requester_name', old('requester_name', $record->requester_name), ['class' => 'form-control', 'required' => true, 'maxlength' => 255]) }}
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('external training field request date') }} <span class="text-danger">*</span></label>
        {{ Form::date('request_date', old('request_date', $record->request_date ? $record->request_date->format('Y-m-d') : date('Y-m-d')), ['class' => 'form-control', 'required' => true]) }}
    </div>
    <div class="col-12 mb-3">
        <label class="form-label">{{ __('external training field course name') }} <span class="text-danger">*</span></label>
        {{ Form::text('course_name', old('course_name', $record->course_name), ['class' => 'form-control', 'required' => true, 'maxlength' => 500]) }}
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('external training field organizing agency') }}</label>
        {{ Form::text('organizing_agency', old('organizing_agency', $record->organizing_agency), ['class' => 'form-control', 'maxlength' => 500]) }}
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('external training field venue') }}</label>
        {{ Form::text('venue', old('venue', $record->venue), ['class' => 'form-control', 'maxlength' => 500]) }}
    </div>
    <div class="col-12 mb-3">
        <label class="form-label">{{ __('external training field training dates') }}</label>
        {{ Form::text('training_dates_text', old('training_dates_text', $record->training_dates_text), ['class' => 'form-control', 'maxlength' => 500, 'placeholder' => __('เช่น 1–3 เม.ย. 2569')]) }}
    </div>

    <div class="col-12 mb-3">
        <label class="form-label">{{ __('external training field objectives') }} <span class="text-danger">*</span></label>
        <p class="small text-muted mb-2">{{ __('external training objectives hint') }}</p>
        <div id="js-ext-train-objective-rows">
            @foreach ($objectiveLines as $i => $line)
                @php
                    $val = is_string($line) ? $line : '';
                    $val = old("objectives.$i", $val);
                @endphp
                <div class="input-group mb-2 js-ext-objective-row">
                    <span class="input-group-text js-ext-objective-no">{{ $loop->iteration }}</span>
                    {{ Form::text("objectives[$i]", $val, ['class' => 'form-control', 'maxlength' => 2000, 'placeholder' => __('วัตถุประสงค์')]) }}
                    <button type="button" class="btn btn-outline-danger js-ext-remove-objective" title="{{ __('Delete') }}">&times;</button>
                </div>
            @endforeach
        </div>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="js-ext-add-objective">
            <i class="ti ti-row-insert-bottom"></i> {{ __('เพิ่มวัตถุประสงค์') }}
        </button>
    </div>

    <div class="col-12 mb-3">
        <label class="form-label">{{ __('external training field participants') }} <span class="text-danger">*</span></label>
        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width:48px">#</th>
                        <th>{{ __('external training col participant name') }}</th>
                        <th style="width:160px">{{ __('external training col department') }}</th>
                        <th style="width:130px">{{ __('external training col cost per person') }}</th>
                        <th>{{ __('external training col remarks') }}</th>
                        <th style="width:44px"></th>
                    </tr>
                </thead>
                <tbody id="js-ext-participant-rows">
                    @foreach ($participantRows as $i => $prow)
                        @php
                            $prow = is_array($prow) ? $prow : [];
                            $pn = old("participants.$i.participant_name", $prow['participant_name'] ?? '');
                            $pd = old("participants.$i.department", $prow['department'] ?? '');
                            $pc = old("participants.$i.cost_per_person", $prow['cost_per_person'] ?? '');
                            $pr = old("participants.$i.remarks", $prow['remarks'] ?? '');
                        @endphp
                        <tr>
                            <td class="text-muted js-ext-part-line-no">{{ $loop->iteration }}</td>
                            <td>{{ Form::text("participants[$i][participant_name]", $pn, ['class' => 'form-control', 'maxlength' => 255]) }}</td>
                            <td>{{ Form::text("participants[$i][department]", $pd, ['class' => 'form-control', 'maxlength' => 255]) }}</td>
                            <td>{{ Form::number("participants[$i][cost_per_person]", $pc, ['class' => 'form-control js-ext-cost', 'step' => '0.01', 'min' => '0']) }}</td>
                            <td>{{ Form::text("participants[$i][remarks]", $pr, ['class' => 'form-control', 'maxlength' => 2000]) }}</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-danger js-ext-remove-participant" title="{{ __('Delete') }}">&times;</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="js-ext-add-participant">
            <i class="ti ti-row-insert-bottom"></i> {{ __('เพิ่มผู้เข้าร่วม') }}
        </button>
    </div>

    <div class="col-12 mb-2"><h6 class="text-primary mb-0">{{ __('external training section pre approval signatures') }}</h6></div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('external training signer requester') }}</label>
        {{ Form::text('signer_requester_name', old('signer_requester_name', $record->signer_requester_name), ['class' => 'form-control', 'maxlength' => 255]) }}
        <small class="text-muted d-block mb-1">{{ __('Signature') }}</small>
        @include('partials.signature-pad-inline', ['roleKey' => 'etr_requester', 'existingPath' => $record->signer_requester_signature])
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('external training signer reviewer') }}</label>
        {{ Form::text('signer_reviewer_name', old('signer_reviewer_name', $record->signer_reviewer_name), ['class' => 'form-control', 'maxlength' => 255]) }}
        <small class="text-muted d-block mb-1">{{ __('Signature') }}</small>
        @include('partials.signature-pad-inline', ['roleKey' => 'etr_reviewer', 'existingPath' => $record->signer_reviewer_signature])
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('external training signer approver') }}</label>
        {{ Form::text('signer_approver_name', old('signer_approver_name', $record->signer_approver_name), ['class' => 'form-control', 'maxlength' => 255]) }}
        <small class="text-muted d-block mb-1">{{ __('Signature') }}</small>
        @include('partials.signature-pad-inline', ['roleKey' => 'etr_approver', 'existingPath' => $record->signer_approver_signature])
    </div>

    <div class="col-12 mb-2"><h6 class="text-primary mb-0">{{ __('external training section post evaluation') }}</h6></div>
    <div class="col-12 mb-3">
        <label class="form-label">{{ __('external training field post summary') }}</label>
        {{ Form::textarea('post_training_summary', old('post_training_summary', $record->post_training_summary), ['class' => 'form-control', 'rows' => 5, 'maxlength' => 10000]) }}
    </div>
    <div class="col-12 mb-3">
        <label class="form-label d-block">{{ __('external training eval checklist title') }}</label>
        <div class="form-check">
            {{ Form::checkbox('eval_certification', 1, old('eval_certification', $record->eval_certification), ['class' => 'form-check-input', 'id' => 'eval_cert']) }}
            <label class="form-check-label" for="eval_cert">{{ __('external training eval certification') }}</label>
        </div>
        <div class="form-check">
            {{ Form::checkbox('eval_post_training_report', 1, old('eval_post_training_report', $record->eval_post_training_report), ['class' => 'form-check-input', 'id' => 'eval_report']) }}
            <label class="form-check-label" for="eval_report">{{ __('external training eval post report') }}</label>
        </div>
        <div class="form-check">
            {{ Form::checkbox('eval_supervisor_evaluation', 1, old('eval_supervisor_evaluation', $record->eval_supervisor_evaluation), ['class' => 'form-check-input', 'id' => 'eval_sup']) }}
            <label class="form-check-label" for="eval_sup">{{ __('external training eval supervisor') }}</label>
        </div>
        <div class="form-check">
            {{ Form::checkbox('eval_work_output', 1, old('eval_work_output', $record->eval_work_output), ['class' => 'form-check-input', 'id' => 'eval_work']) }}
            <label class="form-check-label" for="eval_work">{{ __('external training eval work output') }}</label>
        </div>
        <div class="form-check d-flex align-items-center gap-2 flex-wrap">
            {{ Form::checkbox('eval_other', 1, old('eval_other', $record->eval_other), ['class' => 'form-check-input', 'id' => 'eval_other']) }}
            <label class="form-check-label" for="eval_other">{{ __('external training eval other') }}</label>
            {{ Form::text('eval_other_text', old('eval_other_text', $record->eval_other_text), ['class' => 'form-control form-control-sm', 'style' => 'max-width:420px', 'maxlength' => 500, 'placeholder' => __('ระบุ')]) }}
        </div>
    </div>

    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('external training signer evidence checker') }}</label>
        {{ Form::text('signer_evidence_checker_name', old('signer_evidence_checker_name', $record->signer_evidence_checker_name), ['class' => 'form-control', 'maxlength' => 255]) }}
        <small class="text-muted d-block mb-1">{{ __('Signature') }}</small>
        @include('partials.signature-pad-inline', ['roleKey' => 'etr_evidence_checker', 'existingPath' => $record->signer_evidence_checker_signature])
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('external training signer final approver') }}</label>
        {{ Form::text('signer_final_approver_name', old('signer_final_approver_name', $record->signer_final_approver_name), ['class' => 'form-control', 'maxlength' => 255]) }}
        <small class="text-muted d-block mb-1">{{ __('Signature') }}</small>
        @include('partials.signature-pad-inline', ['roleKey' => 'etr_final_approver', 'existingPath' => $record->signer_final_approver_signature])
    </div>
</div>

@push('script-page')
    <script>
        (function () {
            function reindexObjectives() {
                var c = 0;
                $('#js-ext-train-objective-rows .js-ext-objective-row').each(function () {
                    var i = c++;
                    $(this).find('.js-ext-objective-no').text(i + 1);
                    $(this).find('input[type="text"]').attr('name', 'objectives[' + i + ']');
                });
            }
            function reindexParticipants() {
                $('#js-ext-participant-rows tr').each(function (idx) {
                    $(this).find('.js-ext-part-line-no').text(idx + 1);
                    var $inputs = $(this).find('input');
                    $inputs.eq(0).attr('name', 'participants[' + idx + '][participant_name]');
                    $inputs.eq(1).attr('name', 'participants[' + idx + '][department]');
                    $inputs.eq(2).attr('name', 'participants[' + idx + '][cost_per_person]');
                    $inputs.eq(3).attr('name', 'participants[' + idx + '][remarks]');
                });
            }
            $(document).on('click', '#js-ext-add-objective', function () {
                var row = $('<div class="input-group mb-2 js-ext-objective-row">' +
                    '<span class="input-group-text js-ext-objective-no">0</span>' +
                    '<input type="text" class="form-control" maxlength="2000" name="objectives[0]" placeholder="{{ __('วัตถุประสงค์') }}">' +
                    '<button type="button" class="btn btn-outline-danger js-ext-remove-objective" title="{{ __('Delete') }}">&times;</button></div>');
                $('#js-ext-train-objective-rows').append(row);
                reindexObjectives();
            });
            $(document).on('click', '.js-ext-remove-objective', function () {
                if ($('#js-ext-train-objective-rows .js-ext-objective-row').length <= 1) return;
                $(this).closest('.js-ext-objective-row').remove();
                reindexObjectives();
            });
            $(document).on('click', '#js-ext-add-participant', function () {
                var tr = $('<tr>' +
                    '<td class="text-muted js-ext-part-line-no">0</td>' +
                    '<td><input type="text" class="form-control" name="participants[0][participant_name]" maxlength="255"></td>' +
                    '<td><input type="text" class="form-control" name="participants[0][department]" maxlength="255"></td>' +
                    '<td><input type="number" class="form-control js-ext-cost" name="participants[0][cost_per_person]" step="0.01" min="0"></td>' +
                    '<td><input type="text" class="form-control" name="participants[0][remarks]" maxlength="2000"></td>' +
                    '<td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger js-ext-remove-participant" title="{{ __('Delete') }}">&times;</button></td>' +
                    '</tr>');
                $('#js-ext-participant-rows').append(tr);
                reindexParticipants();
            });
            $(document).on('click', '.js-ext-remove-participant', function () {
                if ($('#js-ext-participant-rows tr').length <= 1) return;
                $(this).closest('tr').remove();
                reindexParticipants();
            });
        })();
    </script>
@endpush
