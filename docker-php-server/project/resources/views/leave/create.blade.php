{{ Form::open(['route' => 'leave.store', 'method' => 'post', 'enctype' => 'multipart/form-data', 'id' => 'leave-form', 'data-guard-details-url' => route('leave.guard-details', ['guardId' => '__ID__'])]) }}
<div class="modal-body">
    <div class="leave-modal-sections">
        @if (!empty($canSelectApplicant))
        <div class="leave-section mb-4">
            <div class="d-flex align-items-center gap-2 mb-3">
                <span class="leave-section-icon bg-primary bg-opacity-10 text-primary rounded-2 p-2">
                    <i class="ti ti-user fs-5"></i>
                </span>
                <h6 class="mb-0 fw-semibold">{{ __('พนักงาน') }}</h6>
            </div>
            <div class="row g-3">
                <div class="col-12">
                    {!! Form::select('guard_id', $applicants, null, [
                        'class' => 'form-select basic-select hidesearch',
                        'required' => 'required',
                    ]) !!}
                </div>
            </div>
        </div>
        <hr class="my-4 opacity-25">
        @else
            <input type="hidden" name="guard_id" value="{{ auth()->user()->id }}">
        @endif

        <div class="leave-section mb-4">
            <div class="d-flex align-items-center gap-2 mb-3">
                <span class="leave-section-icon bg-info bg-opacity-10 text-info rounded-2 p-2">
                    <i class="ti ti-id fs-5"></i>
                </span>
                <h6 class="mb-0 fw-semibold">{{ __('ข้อมูลผู้ขอลา') }}</h6>
                <small class="text-muted">({{ __('ดึงมาจากข้อมูลเจ้าหน้าที่') }})</small>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small text-muted">{{ __('ตำแหน่ง') }}</label>
                    {{ Form::text('position', $guardInfo['position'] ?? null, ['class' => 'form-control', 'placeholder' => __('กรอกตำแหน่ง'), 'id' => 'leave_position']) }}
                </div>
                <div class="col-md-6">
                    <label class="form-label small text-muted">{{ __('รหัส') }}</label>
                    {{ Form::text('employee_code', $guardInfo['employee_code'] ?? null, ['class' => 'form-control', 'placeholder' => __('กรอกรหัสพนักงาน'), 'id' => 'leave_employee_code']) }}
                </div>
                <div class="col-md-6">
                    <label class="form-label small text-muted">{{ __('หน่วยงาน') }}</label>
                    {{ Form::text('department', $guardInfo['department'] ?? null, ['class' => 'form-control', 'placeholder' => __('กรอกหน่วยงาน'), 'id' => 'leave_department']) }}
                </div>
                <div class="col-md-6">
                    <label class="form-label small text-muted">{{ __('ฝ่าย') }}</label>
                    {{ Form::text('division', $guardInfo['division'] ?? null, ['class' => 'form-control', 'placeholder' => __('กรอกฝ่าย'), 'id' => 'leave_division']) }}
                </div>
            </div>
        </div>
        <hr class="my-4 opacity-25">

        <div class="leave-section mb-4">
            <div class="d-flex align-items-center gap-2 mb-3">
                <span class="leave-section-icon bg-success bg-opacity-10 text-success rounded-2 p-2">
                    <i class="ti ti-calendar-event fs-5"></i>
                </span>
                <h6 class="mb-0 fw-semibold">{{ __('รายละเอียดการลา') }}</h6>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small text-muted">{{ __('ประเภทการลา') }}</label>
                    {!! Form::select('leave_type', [
                        '' => __('เลือกประเภทการลา'),
                        'personal' => __('ลากิจ'),
                        'emergency_personal' => __('ลากิจฉุกเฉิน'),
                        'sick' => __('ลาป่วย'),
                    ], null, [
                        'class' => 'form-select basic-select hidesearch',
                        'required' => 'required',
                    ]) !!}
                </div>
                <div class="col-md-6">
                    <label class="form-label small text-muted">{{ __('รูปแบบการลา') }}</label>
                    {!! Form::select('leave_unit', [
                        'day' => __('ลาวัน'),
                        'hour' => __('ลาชั่วโมง'),
                    ], 'day', ['class' => 'form-select', 'id' => 'leave_unit']) !!}
                </div>

                <div id="leave-day-fields" class="col-12">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small text-muted">{{ __('ตั้งแต่วันที่') }}</label>
                            {{ Form::date('start_date', null, ['class' => 'form-control']) }}
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small text-muted">{{ __('ถึงวันที่') }}</label>
                            {{ Form::date('end_date', null, ['class' => 'form-control']) }}
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small text-muted">{{ __('วันที่กลับเข้าปฏิบัติหน้าที่') }}</label>
                            {{ Form::date('return_to_work_date', null, ['class' => 'form-control', 'placeholder' => 'วว/ดด/ปปปป']) }}
                            <small class="text-muted d-block mt-1" style="font-size: 0.7rem;">{{ __('เมื่อครบกำหนดการลา') }}</small>
                        </div>
                    </div>
                </div>

                <div id="leave-hour-fields" class="col-12 d-none">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small text-muted">{{ __('ลาชั่วโมงวันที่') }}</label>
                            {{ Form::date('hourly_leave_date', null, ['class' => 'form-control']) }}
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small text-muted">{{ __('ตั้งแต่เวลา') }}</label>
                            {{ Form::time('hourly_from_time', null, ['class' => 'form-control', 'id' => 'hourly_from_time']) }}
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small text-muted">{{ __('ถึงเวลา') }}</label>
                            {{ Form::time('hourly_to_time', null, ['class' => 'form-control', 'id' => 'hourly_to_time']) }}
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small text-muted">{{ __('จำนวนชั่วโมง') }}</label>
                            {{ Form::number('hourly_hours', null, ['class' => 'form-control', 'id' => 'hourly_hours', 'step' => '0.5', 'min' => '0', 'placeholder' => __('ชม.'), 'readonly' => true]) }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <hr class="my-4 opacity-25">

        <div class="leave-section mb-4">
            <div class="d-flex align-items-center gap-2 mb-3">
                <span class="leave-section-icon bg-warning bg-opacity-10 text-warning rounded-2 p-2">
                    <i class="ti ti-notes fs-5"></i>
                </span>
                <h6 class="mb-0 fw-semibold">{{ __('เหตุผลและข้อมูลเพิ่มเติม') }}</h6>
            </div>
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label small text-muted">{{ __('เหตุผลการลาในครั้งนี้') }}</label>
                    {{ Form::textarea('reason', null, ['class' => 'form-control', 'placeholder' => __('กรอกเหตุผล'), 'rows' => '3', 'required' => 'required']) }}
                </div>
                <div class="col-12">
                    <label class="form-label small text-muted">{{ __('ระหว่างที่ลาพักอยู่ที่ / ติดต่อได้ที่') }}</label>
                    {{ Form::textarea('contact_during_leave', null, ['class' => 'form-control', 'placeholder' => __('ที่อยู่หรือเบอร์โทรติดต่อ'), 'rows' => '2']) }}
                </div>
                <div class="col-12">
                    <label class="form-label small text-muted">{{ __('Attachment') }}</label>
                    {{ Form::file('attachment', ['class' => 'form-control', 'accept' => 'image/*,.pdf']) }}
                    <small class="text-muted">{{ __('Accepted: images, PDF. Max 10MB') }}</small>
                </div>
            </div>
        </div>

        @if (Gate::check('leave approve'))
        <hr class="my-4 opacity-25">
        <div class="leave-section">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small text-muted">{{ __('Status') }}</label>
                    {!! Form::select('status', leaveStatus(), null, [
                        'class' => 'form-select basic-select hidesearch',
                        'required' => 'required',
                    ]) !!}
                </div>
            </div>
        </div>
        @else
            <input type="hidden" name="status" value="Pending">
        @endif
    </div>
</div>
<div class="modal-footer border-0 pt-0 px-4 pb-4">
    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
    {{ Form::submit(__('Create'), ['class' => 'btn btn-primary px-4']) }}
</div>
{{ Form::close() }}
