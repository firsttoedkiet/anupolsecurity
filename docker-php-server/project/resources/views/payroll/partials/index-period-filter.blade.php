@php
    $filterSalaryMonth = request('salary_month', '');
    $filterPeriodScope = request('period_scope', \App\Services\PayRollService::INDEX_PERIOD_MONTH);
    $periodScopeOptions = \App\Services\PayRollService::indexPeriodScopeLabels();
    $filterMonthId = $filterMonthId ?? 'payroll_filter_salary_month';
    $filterScopeId = $filterScopeId ?? 'payroll_filter_period_scope';
@endphp
<div class="col-auto">
    <label class="form-label" for="{{ $filterMonthId }}">{{ __('Month') }}</label>
    <input type="month" name="salary_month" id="{{ $filterMonthId }}" class="form-control"
        value="{{ $filterSalaryMonth }}">
</div>
<div class="col-auto">
    <label class="form-label" for="{{ $filterScopeId }}">{{ __('Period') }}</label>
    <select name="period_scope" id="{{ $filterScopeId }}" class="form-control form-select">
        @foreach ($periodScopeOptions as $scopeKey => $scopeLabel)
            <option value="{{ $scopeKey }}" {{ $filterPeriodScope === $scopeKey ? 'selected' : '' }}>
                {{ $scopeLabel }}
            </option>
        @endforeach
    </select>
</div>
