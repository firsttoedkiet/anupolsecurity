@php
    use App\Models\PersonnelDevelopmentPlan;
    use App\Services\PersonnelDevelopmentPlanService;
    use Collective\Html\FormFacade as Form;
    /** @var \App\Models\PersonnelDevelopmentPlan|null $plan */
    /** @var list<array<string, mixed>> $rows */
    $planModel = $plan ?? null;
    $y = old('plan_year', $planModel?->plan_year ?? '');
    $revNo = old('revision_no', $planModel?->revision_no ?? '');
    $revDate = old(
        'revision_date',
        $planModel?->revision_date ? $planModel->revision_date->format('Y-m-d') : '',
    );
    $hrName = old('hr_approver_name', $planModel?->hr_approver_name ?? '');
    $hrDate = old(
        'hr_approval_date',
        $planModel?->hr_approval_date ? $planModel->hr_approval_date->format('Y-m-d') : '',
    );
    $mdName = old('md_approver_name', $planModel?->md_approver_name ?? '');
    $mdDate = old(
        'md_approval_date',
        $planModel?->md_approval_date ? $planModel->md_approval_date->format('Y-m-d') : '',
    );
@endphp

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <label class="form-label">{{ __('pdp_field_year') }}</label>
        {{ Form::text('plan_year', $y, ['class' => 'form-control' . ($errors->has('plan_year') ? ' is-invalid' : ''), 'autocomplete' => 'off']) }}
        @error('plan_year')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">{{ __('pdp_field_revision_no') }}</label>
        {{ Form::text('revision_no', $revNo, ['class' => 'form-control' . ($errors->has('revision_no') ? ' is-invalid' : ''), 'autocomplete' => 'off']) }}
        @error('revision_no')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">{{ __('pdp_field_revision_date') }}</label>
        {{ Form::date('revision_date', $revDate, ['class' => 'form-control' . ($errors->has('revision_date') ? ' is-invalid' : '')]) }}
        @error('revision_date')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
</div>

<p class="small text-muted mb-2">{{ __('pdp_legend') }}</p>

<div class="table-responsive mb-3 pdp-form-table-wrap">
    <table class="table table-bordered align-middle mb-0 table-sm">
        <thead class="table-light">
            <tr>
                <th style="min-width:2.5rem;" rowspan="2" class="text-center">{{ __('pdp_col_no') }}</th>
                <th style="min-width:8rem;" rowspan="2">{{ __('pdp_col_topic') }}</th>
                <th style="min-width:7rem;" rowspan="2">{{ __('pdp_col_participants') }}</th>
                <th style="min-width:5rem;" rowspan="2">{{ __('pdp_col_budget') }}</th>
                <th style="min-width:6rem;" rowspan="2">{{ __('pdp_col_arrangement') }}</th>
                <th class="text-center" colspan="{{ PersonnelDevelopmentPlan::MONTH_COUNT }}">{{ __('pdp_col_schedule') }}</th>
                <th style="min-width:7rem;" rowspan="2">{{ __('pdp_col_remarks') }}</th>
            </tr>
            <tr>
                @for ($m = 0; $m < PersonnelDevelopmentPlan::MONTH_COUNT; $m++)
                    <th class="text-center small pdp-month-head" style="min-width:4.5rem;">
                        {{ __('pdp_month_' . ($m + 1)) }}
                        <div class="fw-normal text-muted" style="font-size:0.7rem;">{{ __('pdp_month_plan') }} / {{ __('pdp_month_actual') }}</div>
                    </th>
                @endfor
            </tr>
        </thead>
        <tbody id="pdp-activity-rows">
            @foreach ($rows as $i => $row)
                <tr class="pdp-row">
                    <td class="text-center pdp-no">{{ $loop->iteration }}</td>
                    <td>{{ Form::textarea("rows[{$i}][activity_topic]", $row['activity_topic'] ?? '', ['class' => 'form-control form-control-sm', 'rows' => 2, 'autocomplete' => 'off']) }}</td>
                    <td>{{ Form::textarea("rows[{$i}][participants]", $row['participants'] ?? '', ['class' => 'form-control form-control-sm', 'rows' => 2, 'autocomplete' => 'off']) }}</td>
                    <td>{{ Form::text("rows[{$i}][budget]", $row['budget'] ?? '', ['class' => 'form-control form-control-sm', 'autocomplete' => 'off']) }}</td>
                    <td>{{ Form::text("rows[{$i}][arrangement_type]", $row['arrangement_type'] ?? '', ['class' => 'form-control form-control-sm', 'autocomplete' => 'off']) }}</td>
                    @for ($m = 0; $m < PersonnelDevelopmentPlan::MONTH_COUNT; $m++)
                        @php
                            $slot = $row['months'][$m] ?? PersonnelDevelopmentPlanService::emptyMonthSlot();
                            $planRaw = old("rows.{$i}.months.{$m}.plan", !empty($slot['plan']) ? '1' : '0');
                            $planVal = $planRaw === true || $planRaw === 1 || $planRaw === '1';
                        @endphp
                        <td class="p-1 small">
                            <input type="hidden" name="rows[{{ $i }}][months][{{ $m }}][plan]" value="0">
                            <div class="form-check mb-1 d-flex justify-content-center">
                                <input type="checkbox" name="rows[{{ $i }}][months][{{ $m }}][plan]" value="1" class="form-check-input" @checked($planVal)>
                            </div>
                            {{ Form::text("rows[{$i}][months][{$m}][actual]", old("rows.{$i}.months.{$m}.actual", $slot['actual'] ?? ''), ['class' => 'form-control form-control-sm', 'autocomplete' => 'off', 'placeholder' => __('pdp_month_actual')]) }}
                        </td>
                    @endfor
                    <td>{{ Form::textarea("rows[{$i}][remarks]", $row['remarks'] ?? '', ['class' => 'form-control form-control-sm', 'rows' => 2, 'autocomplete' => 'off']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

@if ($errors->has('rows') || $errors->has('rows.*'))
    <div class="text-danger small mb-2">{{ $errors->first('rows') ?: $errors->first() }}</div>
@endif

<div class="d-flex flex-wrap gap-2 mb-4">
    <button type="button" class="btn btn-outline-secondary btn-sm" id="pdp-add-row">
        <i class="ti ti-plus"></i> {{ __('pdp_add_row') }}
    </button>
    <button type="button" class="btn btn-outline-secondary btn-sm" id="pdp-remove-row">
        <i class="ti ti-minus"></i> {{ __('pdp_remove_row') }}
    </button>
</div>

<h6 class="mb-2 border-bottom pb-2">{{ __('pdp_section_signatures') }}</h6>
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">{{ __('pdp_hr_section') }} — {{ __('Name') }}</label>
        {{ Form::text('hr_approver_name', $hrName, ['class' => 'form-control']) }}
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('Date') }}</label>
        {{ Form::date('hr_approval_date', $hrDate, ['class' => 'form-control']) }}
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('pdp_md_section') }} — {{ __('Name') }}</label>
        {{ Form::text('md_approver_name', $mdName, ['class' => 'form-control']) }}
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('Date') }}</label>
        {{ Form::date('md_approval_date', $mdDate, ['class' => 'form-control']) }}
    </div>
</div>

@push('script-page')
    <script>
        (function () {
            function renameRowInputs(tr, idx) {
                tr.querySelectorAll('input[name^="rows["], textarea[name^="rows["]').forEach(function (inp) {
                    if (!inp.name) {
                        return;
                    }
                    inp.name = inp.name.replace(/^rows\[\d+]/, 'rows[' + idx + ']');
                });
            }

            function setRowNo(cell, num) {
                if (cell) {
                    cell.textContent = String(num);
                }
            }

            const tbody = document.getElementById('pdp-activity-rows');
            const maxRows = {{ PersonnelDevelopmentPlanService::MAX_INPUT_ROWS }};
            const minRows = {{ PersonnelDevelopmentPlanService::MIN_INPUT_ROWS }};
            if (!tbody) {
                return;
            }

            document.getElementById('pdp-add-row')?.addEventListener('click', function () {
                if (tbody.rows.length >= maxRows) {
                    return;
                }
                const n = tbody.rows.length;
                const last = tbody.rows[tbody.rows.length - 1];
                const tr = last.cloneNode(true);
                renameRowInputs(tr, n);
                tr.querySelectorAll('textarea, input[type="text"]').forEach(function (inp) {
                    inp.value = '';
                });
                tr.querySelectorAll('input[type="checkbox"]').forEach(function (cb) {
                    cb.checked = false;
                });
                tr.querySelectorAll('input[type="hidden"][name$="[plan]"]').forEach(function (h) {
                    if (h.name.indexOf('[months]') !== -1) {
                        h.value = '0';
                    }
                });
                tbody.appendChild(tr);
                tbody.querySelectorAll('tr.pdp-row').forEach(function (r, i) {
                    renameRowInputs(r, i);
                    setRowNo(r.querySelector('.pdp-no'), i + 1);
                });
            });

            document.getElementById('pdp-remove-row')?.addEventListener('click', function () {
                if (tbody.rows.length <= minRows) {
                    return;
                }
                tbody.deleteRow(tbody.rows.length - 1);
                tbody.querySelectorAll('tr.pdp-row').forEach(function (r, i) {
                    renameRowInputs(r, i);
                    setRowNo(r.querySelector('.pdp-no'), i + 1);
                });
            });
        })();
    </script>
@endpush
