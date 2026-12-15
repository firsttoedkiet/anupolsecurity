@php
    use App\Models\CustomerSatisfactionForm;
    use Collective\Html\FormFacade as Form;
    /** @var list<array{score: int|string|null, remarks: string}> $items */
    /** @var \App\Models\CustomerSatisfactionForm|null $form */
    $formModel = $form ?? null;
    $keys = CustomerSatisfactionForm::itemTranslationKeys();
    $cust = old('customer_name', $formModel?->customer_name ?? '');
    $ad = old('assessment_date', $formModel?->assessment_date ? $formModel->assessment_date->format('Y-m-d') : '');
    $sug = old('suggestions', $formModel?->suggestions ?? '');
    $impr = old('improvement_details', $formModel?->improvement_details ?? '');
    $csig = old('customer_signature_name', $formModel?->customer_signature_name ?? '');
    $ssig = old('staff_signature_name', $formModel?->staff_signature_name ?? '');
@endphp

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <label class="form-label">{{ __('csf_field_customer_name') }}</label>
        {{ Form::text('customer_name', $cust, ['class' => 'form-control' . ($errors->has('customer_name') ? ' is-invalid' : ''), 'autocomplete' => 'off']) }}
        @error('customer_name')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('csf_field_assessment_date') }}</label>
        {{ Form::date('assessment_date', $ad, ['class' => 'form-control' . ($errors->has('assessment_date') ? ' is-invalid' : '')]) }}
        @error('assessment_date')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
</div>

<p class="small text-muted mb-2">{{ __('csf_formula') }} — {{ __('csf_grade_scale') }}</p>

<div class="table-responsive mb-3">
    <table class="table table-bordered align-middle">
        <thead class="table-light">
            <tr>
                <th style="width:3rem;">{{ __('csf_col_no') }}</th>
                <th>{{ __('csf_col_item') }}</th>
                <th style="min-width:14rem;">{{ __('csf_col_result') }}</th>
                <th style="min-width:10rem;">{{ __('csf_col_remarks') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($keys as $idx => $key)
                @php
                    $row = $items[$idx] ?? ['score' => null, 'remarks' => ''];
                    $sc = old("items.{$idx}.score", $row['score']);
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ __($key) }}</td>
                    <td>
                        <div class="d-flex flex-column gap-1 small">
                            @foreach ([4 => 'csf_score_4', 3 => 'csf_score_3', 2 => 'csf_score_2', 1 => 'csf_score_1'] as $val => $lk)
                                <div class="form-check form-check-inline m-0 me-2">
                                    <input class="form-check-input csf-score-radio" type="radio" name="items[{{ $idx }}][score]" id="csf_s_{{ $idx }}_{{ $val }}" value="{{ $val }}" @checked((string) $sc === (string) $val)>
                                    <label class="form-check-label" for="csf_s_{{ $idx }}_{{ $val }}">{{ __($lk) }}</label>
                                </div>
                            @endforeach
                        </div>
                        @error("items.{$idx}.score")
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </td>
                    <td>
                        {{ Form::textarea("items[{$idx}][remarks]", old("items.{$idx}.remarks", $row['remarks'] ?? ''), ['class' => 'form-control form-control-sm' . ($errors->has("items.{$idx}.remarks") ? ' is-invalid' : ''), 'rows' => 2, 'autocomplete' => 'off']) }}
                        @error("items.{$idx}.remarks")
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div class="row g-2 mb-4 small bg-light p-3 rounded">
    <div class="col-md-4">
        <span class="text-muted">{{ __('csf_total_score') }}:</span>
        <strong id="csf-total-live">—</strong> / {{ \App\Models\CustomerSatisfactionForm::MAX_TOTAL_SCORE }}
    </div>
    <div class="col-md-4">
        <span class="text-muted">{{ __('csf_satisfaction_rate') }}:</span>
        <strong id="csf-rate-live">—</strong> %
    </div>
    <div class="col-md-4">
        <span class="text-muted">{{ __('csf_grade') }}:</span>
        <strong id="csf-grade-live">—</strong>
    </div>
    <div class="col-12 text-muted">{{ __('csf_preview_total') }}</div>
</div>

<h6 class="mb-2">{{ __('csf_suggestions') }}</h6>
<div class="mb-3">
    {{ Form::textarea('suggestions', $sug, ['class' => 'form-control', 'rows' => 3]) }}
</div>

<h6 class="mb-2">{{ __('csf_improvement_section') }}</h6>
<div class="mb-3">
    <label class="form-label small text-muted">{{ __('csf_improvement_details') }}</label>
    {{ Form::textarea('improvement_details', $impr, ['class' => 'form-control', 'rows' => 3]) }}
</div>

<h6 class="mb-2 border-bottom pb-2">{{ __('csf_summary_title') }}</h6>
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">{{ __('csf_customer_signature') }} ({{ __('Name') }})</label>
        {{ Form::text('customer_signature_name', $csig, ['class' => 'form-control', 'autocomplete' => 'off']) }}
        <p class="small text-muted mb-1">{{ __('csf_signature_pad_hint') }}</p>
        @include('partials.signature-pad-inline', ['roleKey' => 'customer', 'existingPath' => $formModel?->customer_signature_image])
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ __('csf_staff_signature') }} ({{ __('Name') }})</label>
        {{ Form::text('staff_signature_name', $ssig, ['class' => 'form-control', 'autocomplete' => 'off']) }}
        <p class="small text-muted mb-1">{{ __('csf_signature_pad_hint') }}</p>
        @include('partials.signature-pad-inline', ['roleKey' => 'staff', 'existingPath' => $formModel?->staff_signature_image])
    </div>
</div>

@push('script-page')
    <script>
        (function () {
            function gradeFromRate(r) {
                if (r >= 80) return 'A';
                if (r >= 70) return 'B';
                if (r >= 60) return 'C';
                if (r >= 50) return 'D';
                return 'E';
            }
            function recalc() {
                var total = 0;
                var complete = true;
                for (var i = 0; i < {{ CustomerSatisfactionForm::CRITERIA_COUNT }}; i++) {
                    var picked = document.querySelector('input[name="items[' + i + '][score]"]:checked');
                    if (!picked) {
                        complete = false;
                    } else {
                        total += parseInt(picked.value, 10) || 0;
                    }
                }
                var te = document.getElementById('csf-total-live');
                var re = document.getElementById('csf-rate-live');
                var ge = document.getElementById('csf-grade-live');
                if (!te || !re || !ge) return;
                if (!complete) {
                    te.textContent = '—';
                    re.textContent = '—';
                    ge.textContent = '—';
                    return;
                }
                var rate = Math.round((total / {{ CustomerSatisfactionForm::MAX_TOTAL_SCORE }}) * 10000) / 100;
                te.textContent = String(total);
                re.textContent = String(rate);
                ge.textContent = gradeFromRate(rate);
            }
            document.querySelectorAll('.csf-score-radio').forEach(function (el) {
                el.addEventListener('change', recalc);
            });
            recalc();
        })();
    </script>
@endpush
