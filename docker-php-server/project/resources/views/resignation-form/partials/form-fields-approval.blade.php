@php
    use App\Models\ResignationForm;
    use Collective\Html\FormFacade as Form;
    $formId = $formId ?? null;
    $section = $section ?? 'all';
    $fa = static function (array $attrs) use ($formId): array {
        if ($formId !== null && $formId !== '') {
            $attrs['form'] = $formId;
        }

        return $attrs;
    };
    $controlClass = ($formId !== null && $formId !== '') ? 'form-control form-control-sm' : 'form-control';
    $show = static function (string $key) use ($section): bool {
        return $section === 'all' || $section === $key;
    };
    $selectClass = ($formId !== null && $formId !== '') ? 'form-select form-select-sm' : 'form-control form-select';
    $mdOpts = ['' => __('ไม่ระบุ')] + ResignationForm::$mdApprovalStatuses;
@endphp

@if ($section === 'all')
    <hr class="my-4">
    <h6 class="mb-3 text-muted">{{ __('ข้อมูลสำหรับแบบฟอร์มฝ่ายต่างๆ (ไม่บังคับ)') }}</h6>
@endif

<div class="row">
    @if ($show('operations_staff'))
        <div class="{{ $section === 'all' ? 'col-md-6 mb-3' : 'col-12' }}">
            <label class="form-label {{ $formId ? 'small' : '' }}">{{ __('วันที่ลงนาม ฝ่ายปฏิบัติการ (ลงชื่อ)') }}</label>
            {{ Form::date('operations_staff_signed_date', old('operations_staff_signed_date', ($form->operations_staff_signed_date ?? null) ? $form->operations_staff_signed_date->format('Y-m-d') : ''), $fa(['class' => $controlClass])) }}
        </div>
    @endif
    @if ($show('operations_manager'))
        <div class="{{ $section === 'all' ? 'col-md-6 mb-3' : 'col-12' }}">
            <label class="form-label {{ $formId ? 'small' : '' }}">{{ __('วันที่ลงนาม หน.ศูนย์ประสานงานฯ/ผจก.ฝ่ายปฏิบัติการ') }}</label>
            {{ Form::date('operations_manager_signed_date', old('operations_manager_signed_date', ($form->operations_manager_signed_date ?? null) ? $form->operations_manager_signed_date->format('Y-m-d') : ''), $fa(['class' => $controlClass])) }}
        </div>
    @endif
    @if ($show('hr'))
        <div class="col-md-6 mb-3">
            <label class="form-label {{ $formId ? 'small' : '' }}">{{ __('วันเริ่มงาน (ฝ่ายทรัพยากรมนุษย์)') }}</label>
            {{ Form::date('hr_work_start_date', old('hr_work_start_date', ($form->hr_work_start_date ?? null) ? $form->hr_work_start_date->format('Y-m-d') : ''), $fa(['class' => $controlClass])) }}
        </div>
        <div class="col-md-2 mb-3">
            <label class="form-label {{ $formId ? 'small' : '' }}">{{ __('อายุงาน (ปี)') }}</label>
            {{ Form::number('hr_tenure_years', old('hr_tenure_years', $form->hr_tenure_years ?? ''), $fa(['class' => $controlClass, 'min' => 0, 'max' => 200])) }}
        </div>
        <div class="col-md-2 mb-3">
            <label class="form-label {{ $formId ? 'small' : '' }}">{{ __('เดือน') }}</label>
            {{ Form::number('hr_tenure_months', old('hr_tenure_months', $form->hr_tenure_months ?? ''), $fa(['class' => $controlClass, 'min' => 0, 'max' => 11])) }}
        </div>
        <div class="col-md-2 mb-3">
            <label class="form-label {{ $formId ? 'small' : '' }}">{{ __('วัน') }}</label>
            {{ Form::number('hr_tenure_days', old('hr_tenure_days', $form->hr_tenure_days ?? ''), $fa(['class' => $controlClass, 'min' => 0, 'max' => 31])) }}
        </div>
        <div class="col-md-12 mb-3">
            <label class="form-label {{ $formId ? 'small' : '' }}">{{ __('เหตุผลการลาออก (บันทึกโดยฝ่ายทรัพยากรมนุษย์)') }}</label>
            {{ Form::textarea('hr_resignation_reason_note', old('hr_resignation_reason_note', $form->hr_resignation_reason_note ?? ''), $fa(['class' => $controlClass, 'rows' => 2, 'maxlength' => 2000])) }}
        </div>
        <div class="col-md-6 mb-3">
            <label class="form-label {{ $formId ? 'small' : '' }}">{{ __('วันที่ลงนาม ฝ่ายทรัพยากรมนุษย์') }}</label>
            {{ Form::date('hr_signed_date', old('hr_signed_date', ($form->hr_signed_date ?? null) ? $form->hr_signed_date->format('Y-m-d') : ''), $fa(['class' => $controlClass])) }}
        </div>
    @endif
    @if ($show('finance'))
        <div class="col-md-6 mb-3">
            <label class="form-label {{ $formId ? 'small' : '' }}">{{ __('เงินเบิก (บาท)') }}</label>
            {{ Form::number('finance_advance_amount', old('finance_advance_amount', $form->finance_advance_amount !== null ? $form->finance_advance_amount : ''), $fa(['class' => $controlClass, 'step' => '0.01', 'min' => 0])) }}
        </div>
        <div class="col-md-6 mb-3">
            <label class="form-label {{ $formId ? 'small' : '' }}">{{ __('ค่าชุด (บาท)') }}</label>
            {{ Form::number('finance_uniform_cost', old('finance_uniform_cost', $form->finance_uniform_cost !== null ? $form->finance_uniform_cost : ''), $fa(['class' => $controlClass, 'step' => '0.01', 'min' => 0])) }}
        </div>
        <div class="col-md-6 mb-3">
            <label class="form-label {{ $formId ? 'small' : '' }}">{{ __('หักผิดระเบียบ') }}</label>
            {{ Form::text('finance_violation_deduction', old('finance_violation_deduction', $form->finance_violation_deduction ?? ''), $fa(['class' => $controlClass, 'maxlength' => 255])) }}
        </div>
        <div class="col-md-6 mb-3">
            <label class="form-label {{ $formId ? 'small' : '' }}">{{ __('อื่นๆ (การเงิน)') }}</label>
            {{ Form::text('finance_other_note', old('finance_other_note', $form->finance_other_note ?? ''), $fa(['class' => $controlClass, 'maxlength' => 255])) }}
        </div>
        <div class="col-md-6 mb-3">
            <label class="form-label {{ $formId ? 'small' : '' }}">{{ __('วันที่ลงนาม ฝ่ายการเงิน') }}</label>
            {{ Form::date('finance_signed_date', old('finance_signed_date', ($form->finance_signed_date ?? null) ? $form->finance_signed_date->format('Y-m-d') : ''), $fa(['class' => $controlClass])) }}
        </div>
    @endif
    @if ($show('md'))
        <div class="col-md-6 mb-3">
            <label class="form-label {{ $formId ? 'small' : '' }}">{{ __('การอนุมัติ (กรรมการผู้จัดการ)') }}</label>
            {{ Form::select('md_approval_status', $mdOpts, old('md_approval_status', $form->md_approval_status ?? ''), $fa(['class' => $selectClass])) }}
        </div>
        <div class="col-md-6 mb-3">
            <label class="form-label {{ $formId ? 'small' : '' }}">{{ __('วันที่ลงนาม กรรมการผู้จัดการ/ผู้รับมอบอำนาจ') }}</label>
            {{ Form::date('md_signed_date', old('md_signed_date', ($form->md_signed_date ?? null) ? $form->md_signed_date->format('Y-m-d') : ''), $fa(['class' => $controlClass])) }}
        </div>
    @endif
</div>
