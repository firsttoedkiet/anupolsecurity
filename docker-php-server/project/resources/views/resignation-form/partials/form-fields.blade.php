@php
    use App\Models\ResignationForm;
    use Collective\Html\FormFacade as Form;
    $titlePrefixes = ResignationForm::$titlePrefixes;
@endphp

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('พนักงาน (ไม่บังคับ)') }}</label>
        {{ Form::select('employee_user_id', $users, old('employee_user_id', $form->employee_user_id ?? ''), ['class' => 'form-control form-select', 'id' => 'js-resignation-employee-user']) }}
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('คำนำหน้า') }} <span class="text-danger">*</span></label>
        {{ Form::select('title_prefix', $titlePrefixes, old('title_prefix', $form->title_prefix ?? ResignationForm::PREFIX_MR), ['class' => 'form-control form-select', 'required' => true]) }}
    </div>
    <div class="col-md-12 mb-3">
        <label class="form-label">{{ __('ชื่อ-นามสกุล') }} <span class="text-danger">*</span></label>
        {{ Form::text('full_name', old('full_name', $form->full_name ?? ''), ['class' => 'form-control', 'required' => true, 'maxlength' => 255]) }}
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('รหัสพนักงาน') }}</label>
        {{ Form::text('employee_code', old('employee_code', $form->employee_code ?? ''), ['class' => 'form-control', 'maxlength' => 100]) }}
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('ตำแหน่ง') }}</label>
        {{ Form::text('position', old('position', $form->position ?? ''), ['class' => 'form-control', 'maxlength' => 255]) }}
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('เบอร์โทร') }}</label>
        {{ Form::text('phone', old('phone', $form->phone ?? ''), ['class' => 'form-control', 'maxlength' => 100]) }}
    </div>
    <div class="col-md-12 mb-3">
        <label class="form-label">{{ __('หน่วยงาน') }}</label>
        {{ Form::text('department', old('department', $form->department ?? ''), ['class' => 'form-control', 'maxlength' => 255]) }}
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('วันที่เขียนใบ') }} <span class="text-danger">*</span></label>
        {{ Form::date('form_date', old('form_date', ($form->form_date ?? null) ? $form->form_date->format('Y-m-d') : date('Y-m-d')), ['class' => 'form-control', 'required' => true]) }}
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('มีผลลาออกตั้งแต่วันที่') }} <span class="text-danger">*</span></label>
        {{ Form::date('resign_effective_date', old('resign_effective_date', ($form->resign_effective_date ?? null) ? $form->resign_effective_date->format('Y-m-d') : ''), ['class' => 'form-control', 'required' => true]) }}
    </div>
    <div class="col-md-12 mb-3">
        <label class="form-label">{{ __('เหตุผลการลาออก') }}</label>
        {{ Form::textarea('resignation_reason', old('resignation_reason', $form->resignation_reason ?? ''), ['class' => 'form-control', 'rows' => 4]) }}
    </div>
</div>

@unless ($omitApprovalFields ?? false)
    @include('resignation-form.partials.form-fields-approval', ['section' => 'all', 'formId' => null])
@endunless

@include('resignation-form.partials.form-fields-scripts')
