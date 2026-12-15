@php
    use Collective\Html\FormFacade as Form;
    $clientOptions = $clientOptions ?? collect(['' => __('Select')]);
    $employeeUserOptions = $employeeUserOptions ?? collect(['' => __('Select')]);
    $contactUserOptions = $contactUserOptions ?? collect(['' => __('Select')]);
    $employeeRows = old('employees');
    if ($employeeRows === null) {
        $employeeRows = $defaultEmployees ?? [];
    }
    if (! is_array($employeeRows) || $employeeRows === []) {
        $employeeRows = [['employee_user_id' => '', 'full_name' => '', 'position' => '', 'remark' => '', 'phone' => '']];
    }
    $attachmentRows = old('attachments');
    if ($attachmentRows === null) {
        $attachmentRows = $defaultAttachments ?? [];
    }
    if (! is_array($attachmentRows) || $attachmentRows === []) {
        $attachmentRows = [['item_name' => '', 'quantity' => '', 'unit' => '']];
    }
    $contactRows = old('contacts');
    if ($contactRows === null) {
        $contactRows = $defaultContacts ?? [];
    }
    if (! is_array($contactRows) || $contactRows === []) {
        $contactRows = [['contact_user_id' => '', 'contact_name' => '', 'contact_phone' => '']];
    }
@endphp

<div class="row">
    <div class="col-12 mb-2">
        <h6 class="text-primary">{{ __('หนังสือ (ใบที่ 1)') }}</h6>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('วันที่เอกสาร') }} <span class="text-danger">*</span></label>
        {{ Form::date('document_date', old('document_date', ($form->document_date ?? null) ? $form->document_date->format('Y-m-d') : date('Y-m-d')), ['class' => 'form-control', 'required' => true]) }}
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('วันมีผลส่งตัว / ปฏิบัติงาน') }}</label>
        {{ Form::date('effective_date', old('effective_date', ($form->effective_date ?? null) ? $form->effective_date->format('Y-m-d') : ''), ['class' => 'form-control']) }}
    </div>
    <div class="col-md-12 mb-3">
        <label class="form-label">{{ __('เรื่อง') }} <span class="text-danger">*</span></label>
        {{ Form::text('subject_line', old('subject_line', $form->subject_line ?? ''), ['class' => 'form-control', 'required' => true, 'maxlength' => 500, 'placeholder' => __('เช่น ขอส่งตัวและประวัติพนักงานรักษาความปลอดภัย')]) }}
    </div>
    <div class="col-md-12 mb-3">
        <label class="form-label" for="referral_recipient_client_id">{{ __('เรียน (เลือกลูกค้า/บริษัท)') }} <span class="text-danger">*</span></label>
        {{ Form::select(
            'recipient_client_user_id',
            $clientOptions,
            old('recipient_client_user_id', $form->recipient_client_user_id ?? ''),
            [
                'class' => 'form-control form-select',
                'id' => 'referral_recipient_client_id',
                'required' => true,
                'data-placeholder' => __('เลือกลูกค้า/บริษัท'),
            ]
        ) }}
        <p class="small text-muted mb-0 mt-1">{{ __('รายชื่อจากผู้ใช้ประเภทลูกค้า — เหมือนเมนูลูกค้า (Clients)') }}</p>
    </div>
    <div class="col-md-12 mb-3">
        <label class="form-label">{{ __('สิ่งที่ส่งมาด้วย') }}</label>
        <p class="small text-muted mb-2">{{ __('ระบุชื่อรายการ จำนวน และหน่วยในแต่ละแถว (ไม่บังคับ)') }}</p>
        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width: 48px">#</th>
                        <th>{{ __('ชื่อรายการ') }}</th>
                        <th style="width: 120px">{{ __('จำนวน') }}</th>
                        <th style="width: 140px">{{ __('หน่วย') }}</th>
                        <th style="width: 44px"></th>
                    </tr>
                </thead>
                <tbody id="js-referral-attachment-rows">
                    @foreach ($attachmentRows as $i => $arow)
                        @php
                            $arow = is_array($arow) ? $arow : [];
                            $an = old("attachments.$i.item_name", $arow['item_name'] ?? '');
                            $aq = old("attachments.$i.quantity", $arow['quantity'] ?? '');
                            $au = old("attachments.$i.unit", $arow['unit'] ?? '');
                        @endphp
                        <tr>
                            <td class="text-muted js-referral-attach-line-no">{{ $loop->iteration }}</td>
                            <td>{{ Form::text("attachments[$i][item_name]", $an, ['class' => 'form-control', 'maxlength' => 500]) }}</td>
                            <td>{{ Form::text("attachments[$i][quantity]", $aq, ['class' => 'form-control', 'maxlength' => 50]) }}</td>
                            <td>{{ Form::text("attachments[$i][unit]", $au, ['class' => 'form-control', 'maxlength' => 50]) }}</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-danger js-referral-remove-attachment-row" title="{{ __('Delete') }}">&times;</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="js-referral-add-attachment-row">
            <i class="ti ti-row-insert-bottom"></i> {{ __('เพิ่มแถว') }}
        </button>
    </div>
    <div class="col-md-12 mb-3">
        <label class="form-label">{{ __('เนื้อหาหนังสือ') }} <span class="text-danger">*</span></label>
        {{ Form::textarea('body_letter', old('body_letter', $form->body_letter ?? ''), ['class' => 'form-control', 'rows' => 8, 'required' => true]) }}
    </div>
    <div class="col-md-12 mb-3">
        <label class="form-label">{{ __('ผู้ติดต่อ') }}</label>
        <p class="small text-muted mb-2">{{ __('ระบุชื่อและเบอร์โทรในแต่ละแถว (ไม่บังคับ)') }}</p>
        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width: 48px">#</th>
                        <th style="min-width: 200px">{{ __('เลือกผู้ใช้') }}</th>
                        <th>{{ __('ชื่อผู้ติดต่อ') }}</th>
                        <th style="width: 200px">{{ __('เบอร์โทร') }}</th>
                        <th style="width: 44px"></th>
                    </tr>
                </thead>
                <tbody id="js-referral-contact-rows">
                    @foreach ($contactRows as $i => $crow)
                        @php
                            $crow = is_array($crow) ? $crow : [];
                            $ccuid = old("contacts.$i.contact_user_id", $crow['contact_user_id'] ?? '');
                            if ($ccuid === null || $ccuid === '' || $ccuid === 0 || $ccuid === '0') {
                                $ccuid = '';
                            }
                            $cn = old("contacts.$i.contact_name", $crow['contact_name'] ?? '');
                            $cp = old("contacts.$i.contact_phone", $crow['contact_phone'] ?? '');
                        @endphp
                        <tr>
                            <td class="text-muted js-referral-contact-line-no">{{ $loop->iteration }}</td>
                            <td>
                                {{ Form::select(
                                    "contacts[$i][contact_user_id]",
                                    $contactUserOptions,
                                    $ccuid === '' ? '' : $ccuid,
                                    ['class' => 'form-control form-select js-referral-contact-user-select']
                                ) }}
                            </td>
                            <td>{{ Form::text("contacts[$i][contact_name]", $cn, ['class' => 'form-control', 'maxlength' => 255]) }}</td>
                            <td>{{ Form::text("contacts[$i][contact_phone]", $cp, ['class' => 'form-control', 'maxlength' => 100]) }}</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-danger js-referral-remove-contact-row" title="{{ __('Delete') }}">&times;</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="js-referral-add-contact-row">
            <i class="ti ti-row-insert-bottom"></i> {{ __('เพิ่มแถว') }}
        </button>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('ผู้ลงนาม (ชื่อ)') }}</label>
        {{ Form::text('signatory_name', old('signatory_name', $form->signatory_name ?? ''), ['class' => 'form-control', 'maxlength' => 255]) }}
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('ผู้ลงนาม (ตำแหน่ง)') }}</label>
        {{ Form::text('signatory_position', old('signatory_position', $form->signatory_position ?? ''), ['class' => 'form-control', 'maxlength' => 255]) }}
    </div>

    <div class="col-12 mb-2 mt-3">
        <h6 class="text-primary">{{ __('บัญชีรายชื่อ (ใบที่ 2)') }}</h6>
    </div>
    <div class="col-md-12 mb-3">
        <p class="small text-muted mb-0">{{ __('หัวบัญชีรายชื่อใช้ชื่อเดียวกับลูกค้า/บริษัทในฟิลด์เรียนด้านบน') }}</p>
    </div>

    <div class="col-12 mb-2 mt-3">
        <h6 class="text-primary">{{ __('รายชื่อพนักงาน (แสดงในเอกสารที่ 2 บัญชีรายชื่อ)') }} <span class="text-danger">*</span></h6>
        <p class="small text-muted mb-2">{{ __('กรอกอย่างน้อย 1 แถว ชื่อ-นามสกุลเป็นข้อมูลบังคับ') }}</p>
    </div>
    <div class="col-12 mb-3">
        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width: 48px">#</th>
                        <th style="min-width: 200px">{{ __('Select employee') }}</th>
                        <th>{{ __('ชื่อ-นามสกุล') }} <span class="text-danger">*</span></th>
                        <th>{{ __('ตำแหน่ง') }}</th>
                        <th>{{ __('เบอร์โทร') }}</th>
                        <th>{{ __('หมายเหตุ') }}</th>
                        <th style="width: 44px"></th>
                    </tr>
                </thead>
                <tbody id="js-referral-employee-rows">
                    @foreach ($employeeRows as $i => $row)
                        @php
                            $row = is_array($row) ? $row : [];
                            $uid = old("employees.$i.employee_user_id", $row['employee_user_id'] ?? '');
                            if ($uid === null || $uid === '' || $uid === 0 || $uid === '0') {
                                $uid = '';
                            }
                            $fn = old("employees.$i.full_name", $row['full_name'] ?? '');
                            $pos = old("employees.$i.position", $row['position'] ?? '');
                            $rm = old("employees.$i.remark", $row['remark'] ?? '');
                            $ph = old("employees.$i.phone", $row['phone'] ?? '');
                        @endphp
                        <tr>
                            <td class="text-muted js-referral-line-no">{{ $loop->iteration }}</td>
                            <td>
                                {{ Form::select(
                                    "employees[$i][employee_user_id]",
                                    $employeeUserOptions,
                                    $uid === '' ? '' : $uid,
                                    ['class' => 'form-control form-select js-referral-employee-user-select']
                                ) }}
                            </td>
                            <td>{{ Form::text("employees[$i][full_name]", $fn, ['class' => 'form-control', 'maxlength' => 255]) }}</td>
                            <td>{{ Form::text("employees[$i][position]", $pos, ['class' => 'form-control', 'maxlength' => 255]) }}</td>
                            <td>{{ Form::text("employees[$i][phone]", $ph, ['class' => 'form-control', 'maxlength' => 100]) }}</td>
                            <td>{{ Form::text("employees[$i][remark]", $rm, ['class' => 'form-control', 'maxlength' => 500]) }}</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-danger js-referral-remove-row" title="{{ __('Delete') }}">&times;</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="js-referral-add-row">
            <i class="ti ti-row-insert-bottom"></i> {{ __('เพิ่มแถว') }}
        </button>
    </div>

    <div class="col-12 mb-2 mt-3">
        <h6 class="text-muted">{{ __('ข้อมูลเพิ่มเติม (ไม่แสดงในเอกสารพิมพ์หลัก)') }}</h6>
    </div>
    <div class="col-md-12 mb-3">
        <label class="form-label">{{ __('หมายเหตุภายใน') }}</label>
        {{ Form::textarea('notes', old('notes', $form->notes ?? ''), ['class' => 'form-control', 'rows' => 2]) }}
    </div>
</div>

@include('referral-form.partials.form-fields-scripts')
