@extends('layouts.app')
@section('page-title')
    {{ __('General Settings') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('General Settings') }}</li>
@endsection

@section('content')
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{ Form::open(['route' => 'general-settings.store', 'method' => 'post']) }}
    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('Rate & Money Settings') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                {{ Form::label('rate_fine', __('Fine Amount'), ['class' => 'form-label']) }}
                                {{ Form::number('rate_fine', $settings['rate_fine'] ?? 0, ['class' => 'form-control', 'step' => '0.01', 'min' => '0']) }}
                                <small class="text-muted">{{ __('Late arrival fine per day') }}</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                {{ Form::label('rate_fine_early_checkout', __('Early checkout fine amount'), ['class' => 'form-label']) }}
                                {{ Form::number('rate_fine_early_checkout', $settings['rate_fine_early_checkout'] ?? 50, ['class' => 'form-control', 'step' => '0.01', 'min' => '0']) }}
                                <small class="text-muted">{{ __('Early checkout fine per day') }}</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                {{ Form::label('rate_hourly', __('Hourly Rate'), ['class' => 'form-label']) }}
                                {{ Form::number('rate_hourly', $settings['rate_hourly'] ?? 0, ['class' => 'form-control', 'step' => '0.01', 'min' => '0']) }}
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                {{ Form::label('rate_ot', __('OT Rate'), ['class' => 'form-label']) }}
                                {{ Form::number('rate_ot', $settings['rate_ot'] ?? 0, ['class' => 'form-control', 'step' => '0.01', 'min' => '0']) }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('เพดานการเบิกเงินและการเตือน') }}</h5>
                    <small class="text-muted">{{ __('เว้นว่างหรือใส่ 0 = ใช้ค่าเริ่มต้นของระบบ (4/7/7/7)') }}</small>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                {{ Form::label('withdraw_office_monthly_max', __('จำนวนครั้งเบิกพนักงานออฟฟิต/เดือน'), ['class' => 'form-label']) }}
                                {{ Form::number('withdraw_office_monthly_max', $settings['withdraw_office_monthly_max'] ?? 4, ['class' => 'form-control', 'min' => '0', 'max' => '31', 'step' => '1']) }}
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                {{ Form::label('withdraw_new_weekly_max', __('ครั้งเบิก รปภ. ใหม่/สัปดาห์'), ['class' => 'form-label']) }}
                                {{ Form::number('withdraw_new_weekly_max', $settings['withdraw_new_weekly_max'] ?? 7, ['class' => 'form-control', 'min' => '0', 'max' => '7', 'step' => '1']) }}
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                {{ Form::label('withdraw_new_phase_max', __('ครั้งเบิกช่วง 7 วันแรกก่อนย้ายระดับ'), ['class' => 'form-label']) }}
                                {{ Form::number('withdraw_new_phase_max', $settings['withdraw_new_phase_max'] ?? 7, ['class' => 'form-control', 'min' => '0', 'max' => '7', 'step' => '1']) }}
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                {{ Form::label('expiry_warn_days', __('วันเตือนก่อนหมดอายุ (training)'), ['class' => 'form-label']) }}
                                {{ Form::number('expiry_warn_days', $settings['expiry_warn_days'] ?? 7, ['class' => 'form-control', 'min' => '0', 'max' => '180', 'step' => '1']) }}
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                {{ Form::label('min_profit_percent', __('กำไรขั้นต่ำ (%) ใบเสนอราคา'), ['class' => 'form-label']) }}
                                {{ Form::number('min_profit_percent', $settings['min_profit_percent'] ?? '', ['class' => 'form-control', 'min' => '0', 'max' => '99', 'step' => '0.01']) }}
                                <small class="text-muted">{{ __('เว้นว่าง = ไม่บังคับ — ใบเสนอราคาที่มีต้นทุนจะแสดงคำเตือนถ้ากำไรต่ำกว่านี้') }}</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('วันหยุด (Holidays)') }}</h5>
                    <small class="text-muted">{{ __('รายชื่อวันหยุดนักขัตฤกษ์/หยุดบริษัท ตั้งได้สูงสุด 200 รายการ — ผูกกับใบลงเวลา/ตารางสาย-ขาด แล้ว: ออฟฟิศหยุดอัตโนมัติ, หน้างาน รปภ. ดูตามปุ่ม "เปิดทำการวันหยุด" ของ client แต่ละที่') }}</small>
                </div>
                <div class="card-body">
                    @php
                        $holidayRows = json_decode((string) ($settings['holidays'] ?? ''), true);
                        if (! is_array($holidayRows)) {
                            $holidayRows = [];
                        }
                    @endphp
                    {{-- ส่งค่าว่างไว้ก่อน เพื่อให้การลบทุกแถวถูกบันทึก (แถวที่มีอยู่จะเขียนทับค่านี้) --}}
                    <input type="hidden" name="holidays_rows" value="">
                    <div id="holiday-rows" data-next-idx="{{ count($holidayRows) }}">
                        @foreach ($holidayRows as $row)
                            <div class="row g-2 mb-2 catalog-row">
                                <div class="col-md-3">
                                    <input type="date" name="holidays_rows[{{ $loop->index }}][date]" value="{{ $row['date'] ?? '' }}" class="form-control" required>
                                </div>
                                <div class="col-md-7">
                                    <input type="text" name="holidays_rows[{{ $loop->index }}][name]" value="{{ $row['name'] ?? '' }}"
                                        class="form-control" placeholder="{{ __('เช่น วันขึ้นปีใหม่ (จำเป็น)') }}" maxlength="80" required>
                                </div>
                                <div class="col-md-2 d-grid">
                                    <button type="button" class="btn btn-outline-danger btn-sm catalog-remove">{{ __('ลบ') }}</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-catalog-add="holiday-rows"
                        data-row-template='{"name":"holidays_rows","type":"holiday"}'>
                        <i class="ti ti-plus align-text-bottom"></i> {{ __('เพิ่มวันหยุด') }}
                    </button>

                    <hr class="my-3">
                    <div class="fw-bold mb-1">{{ __('ตำแหน่งที่ต้องทำงานวันหยุด') }}</div>
                    <small class="text-muted d-block mb-2">{{ __('ติ๊กเฉพาะตำแหน่งที่อยากให้ "ทำงานต่อ" ในวันหยุด — ตำแหน่งอื่นของออฟฟิศจะหยุดอัตโนมัติ (ไม่คิดสาย/ขาด ไม่ตัดวันลา) และได้รับค่าจ้าง') }}</small>
                    <input type="hidden" name="holiday_work_positions[]" value="">
                    <div class="row g-2">
                        @foreach (\App\Support\HolidayPolicy::CHOICES_OFFICE as $type)
                            <div class="col-md-4 col-6">
                                <label class="form-check small mb-0">
                                    <input type="checkbox" name="holiday_work_positions[]" value="{{ $type }}"
                                        class="form-check-input" @checked(in_array($type, $holidayWorkPositions, true))>
                                    {{ $type }}
                                </label>
                            </div>
                        @endforeach
                        <div class="col-12 mt-2 mb-1 text-muted small">{{ __('สายหน้างาน (ถ้าติ๊ก = ต้องทำงานทุกหน้างาน แม้ที่ที่ปิดวันหยุด)') }}</div>
                        @foreach (\App\Support\HolidayPolicy::CHOICES_FIELD as $type)
                            <div class="col-md-4 col-6">
                                <label class="form-check small mb-0">
                                    <input type="checkbox" name="holiday_work_positions[]" value="{{ $type }}"
                                        class="form-check-input" @checked(in_array($type, $holidayWorkPositions, true))>
                                    {{ $type }}
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('ค่าจ้างทำงานวันหยุด') }}</h5>
                    <small class="text-muted">{{ __('ตัวคูณที่ใช้เสนอค่าจ้างเมื่อพนักงานทำงานในวันหยุด — ค่าเริ่มต้นตามกฎหมายคุ้มครองแรงงาน ทำงานวันหยุดได้ค่าจ้าง 2 เท่า, OT วันหยุด 3 เท่า, พนักงานเงินเดือนประจำ 2 เท่า · ล้างช่องทั้งหมด = คืนค่าเริ่มต้น · ระบบเสนอเป็นค่าแนะนำบนสลิปและแก้ยอดเองได้เสมอ') }}</small>
                </div>
                <div class="card-body">
                    @php
                        $holidayPayRules = \App\Support\HolidayPayRules::get((int) parentId());
                    @endphp
                    <div class="row g-3">
                        <div class="form-group col-md-4">
                            <label class="form-label" for="holiday-pay-daily">{{ __('ตัวคูณค่าจ้างรายวันวันหยุด') }}</label>
                            <input type="number" step="0.01" min="0" max="10" class="form-control"
                                id="holiday-pay-daily" name="holiday_pay_rules[daily_multiplier]"
                                value="{{ number_format((float) $holidayPayRules['daily_multiplier'], 2, '.', '') }}">
                        </div>
                        <div class="form-group col-md-4">
                            <label class="form-label" for="holiday-pay-ot">{{ __('ตัวคูณ OT วันหยุด') }}</label>
                            <input type="number" step="0.01" min="0" max="10" class="form-control"
                                id="holiday-pay-ot" name="holiday_pay_rules[holiday_ot_multiplier]"
                                value="{{ number_format((float) $holidayPayRules['holiday_ot_multiplier'], 2, '.', '') }}">
                        </div>
                        <div class="form-group col-md-4">
                            <label class="form-label" for="holiday-pay-monthly">{{ __('ตัวคูณพนักงานประจำ') }}</label>
                            <input type="number" step="0.01" min="0" max="10" class="form-control"
                                id="holiday-pay-monthly" name="holiday_pay_rules[monthly_multiplier]"
                                value="{{ number_format((float) $holidayPayRules['monthly_multiplier'], 2, '.', '') }}">
                        </div>
                    </div>
                    <small class="text-muted d-block mt-2">{{ __('ตัวคูณพนักงานประจำเก็บไว้สำหรับกฎค่าจ้างรายเดือน ส่วนสลิปที่คิดจากวัน/ชั่วโมงทำงานจริงใช้ตัวคูณรายวัน (จ่ายส่วนเพิ่มจากฐานที่จ่ายในงวดแล้ว)') }}</small>
                </div>
            </div>
        </div>

        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('การแจ้งเตือนระบบคลังสินค้า') }}</h5>
                    <small class="text-muted">{{ __('กำหนดจำนวนวันเตือนอนุมัติใบสั่งซื้อฉุกเฉิน และวันที่เตือนตรวจนับสต็อกประจำเดือน') }}</small>
                </div>
                <div class="card-body">
                    @php
                        $whEmergencyDays = \App\Support\WarehousePolicySettings::emergencyPoApprovalDays();
                        $whCountReminderDay = \App\Support\WarehousePolicySettings::countReminderDay();
                    @endphp
                    <div class="row g-3">
                        <div class="form-group col-md-6">
                            <label class="form-label" for="warehouse_emergency_po_approval_days">{{ __('เตือนใบสั่งซื้อฉุกเฉินเมื่อรออนุมัติเกิน (วัน)') }}</label>
                            <input type="number" min="1" max="30" class="form-control"
                                id="warehouse_emergency_po_approval_days" name="warehouse_emergency_po_approval_days"
                                value="{{ old('warehouse_emergency_po_approval_days', $whEmergencyDays) }}">
                            <small class="text-muted">{{ __('ค่าตั้งต้น 3 วัน (ช่วง 1–30 วัน)') }}</small>
                        </div>
                        <div class="form-group col-md-6">
                            <label class="form-label" for="warehouse_count_reminder_day">{{ __('วันที่แจ้งเตือนตรวจนับสต็อกประจำเดือน (1–31)') }}</label>
                            <input type="number" min="1" max="31" class="form-control"
                                id="warehouse_count_reminder_day" name="warehouse_count_reminder_day"
                                value="{{ old('warehouse_count_reminder_day', $whCountReminderDay) }}"
                                placeholder="{{ __('เว้นว่างเพื่อปิดการเตือน') }}">
                            <small class="text-muted">{{ __('ค่าตั้งต้นวันที่ 25 (เดือนที่ไม่มีวันที่ตั้งไว้ ระบบจะเตือนในวันสุดท้ายของเดือน)') }}</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('การตั้งค่าเวลาในการแจ้งเตือน') }}</h5>
                    <small class="text-muted">{{ __('ตั้งค่าต่อผลัดงาน ถ้าไม่มีผลัดให้ไปสร้างที่ Duty Time ก่อน') }}</small>
                </div>
                <div class="card-body">
                    @forelse($dutyTimes ?? [] as $dutyTime)
                        @php
                            $defaults = $dutyTimeNotifyDefaults[$dutyTime->id] ?? [
                                'lineup_notify' => '06:30', 'normal_notify' => '06:55',
                                'late_notify' => '07:06', 'absent_notify' => '07:30',
                            ];
                        @endphp
                        <h6 class="mb-3 {{ !$loop->first ? 'mt-4' : '' }}">{{ $dutyTime->title }}</h6>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>{{ __('Condition') }}</th>
                                        <th>{{ __('เวลาในการแจ้งเตือน') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>{{ __('Check lineup count') }}</td>
                                        <td>{{ Form::time("shift_notify[{$dutyTime->id}][lineup_notify]", $defaults['lineup_notify'], ['class' => 'form-control']) }}</td>
                                    </tr>
                                    <tr>
                                        <td>{{ __('Check normal work') }}</td>
                                        <td>{{ Form::time("shift_notify[{$dutyTime->id}][normal_notify]", $defaults['normal_notify'], ['class' => 'form-control']) }}</td>
                                    </tr>
                                    <tr>
                                        <td>{{ __('Check late count') }}</td>
                                        <td>{{ Form::time("shift_notify[{$dutyTime->id}][late_notify]", $defaults['late_notify'], ['class' => 'form-control']) }}</td>
                                    </tr>
                                    <tr>
                                        <td>{{ __('Check absent count') }}</td>
                                        <td>{{ Form::time("shift_notify[{$dutyTime->id}][absent_notify]", $defaults['absent_notify'], ['class' => 'form-control']) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    @empty
                        <p class="text-muted">{{ __('ยังไม่มีผลัดงาน กรุณาไปสร้างที่') }} <a href="{{ route('duty-time.index') }}">{{ __('Duty Time') }}</a> {{ __('ก่อน') }}</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('Check Spot Settings') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                {{ Form::label('check_spot_max_minutes', __('ระยะเวลา Check Spot จุดต่อจุด (นาที)'), ['class' => 'form-label']) }}
                                {{ Form::number('check_spot_max_minutes', $settings['check_spot_max_minutes'] ?? 30, ['class' => 'form-control', 'min' => '1', 'max' => '999']) }}
                                <small class="text-muted">{{ __('ระยะเวลาสูงสุดที่อนุญาตจาก Check Spot A ไป Check Spot B (นาที) เกิน = ผิดปกติ') }}</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                {{ Form::label('check_spot_min_interval_minutes', __('ระยะเวลาขั้นต่ำระหว่างรอบ (นาที)'), ['class' => 'form-label']) }}
                                {{ Form::number('check_spot_min_interval_minutes', $settings['check_spot_min_interval_minutes'] ?? 60, ['class' => 'form-control', 'min' => '0', 'max' => '999']) }}
                                <small class="text-muted">{{ __('รอบถัดไปต้องเริ่มหลังจากรอบก่อนเสร็จอย่างน้อย X นาที (0 = ไม่กำหนด)') }}</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                {{ Form::label('replacement_grace_minutes', __('เวลาปรับตัวหลังมอบหมายแทน (นาที)'), ['class' => 'form-label']) }}
                                {{ Form::number('replacement_grace_minutes', $settings['replacement_grace_minutes'] ?? 60, ['class' => 'form-control', 'min' => '0', 'max' => '9999']) }}
                                <small class="text-muted">{{ __('ช่วงเวลาที่ยังไม่แสดงว่ามาสาย/ขาดงานหลังมอบหมายแทน') }}</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('ประเภทการลา (Leave Types)') }}</h5>
                    <small class="text-muted">{{ __('แก้ชื่อ/เรียงลำดับ/เพิ่ม-ลบประเภทรายบริษัท — อย่างน้อย 1 รายการ ตัวอักษรย่อต้องเป็น a-z0-9_- ความยาว 2-30; ล้างทั้งหมด = คืนค่าเริ่มต้น 5 ชนิด') }}</small>
                </div>
                <div class="card-body">
                    @php
                        $leaveTypeRows = json_decode((string) ($settings['leave_types'] ?? ''), true);
                        if (! is_array($leaveTypeRows) || $leaveTypeRows === []) {
                            $leaveTypeRows = array_map(
                                fn ($v, $l) => ['value' => $v, 'label' => $l],
                                array_keys(\App\Support\LeaveTypeCatalog::DEFAULTS),
                                array_values(\App\Support\LeaveTypeCatalog::DEFAULTS)
                            );
                        }
                    @endphp
                    <input type="hidden" name="leave_types_rows" value="">
                    <div id="leave-type-rows" data-next-idx="{{ count($leaveTypeRows) }}">
                        @foreach ($leaveTypeRows as $row)
                            <div class="row g-2 mb-2 leave-type-row">
                                <div class="col-md-4">
                                    <input type="text" name="leave_types_rows[{{ $loop->index }}][value]" value="{{ $row['value'] ?? '' }}"
                                        class="form-control" placeholder="{{ __('เช่น personal') }}" maxlength="30">
                                </div>
                                <div class="col-md-6">
                                    <input type="text" name="leave_types_rows[{{ $loop->index }}][label]" value="{{ $row['label'] ?? '' }}"
                                        class="form-control" placeholder="{{ __('ชื่อที่แสดง เช่น ลากิจ') }}" maxlength="60">
                                </div>
                                <div class="col-md-2 d-grid">
                                    <button type="button" class="btn btn-outline-danger btn-sm leave-type-remove">{{ __('ลบ') }}</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="leave-type-add">
                        <i class="ti ti-plus align-text-bottom"></i> {{ __('เพิ่มประเภท') }}
                    </button>
                </div>
            </div>
        </div>

        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('ประเภทเอกสาร (Document Types)') }}</h5>
                    <small class="text-muted">{{ __('ตั้งประเภทรายบริษัทสำหรับทะเบียนเอกสาร — ค่า other จะถูกเก็บไว้เสมอ; ล้างทั้งหมด = คืนค่าเริ่มต้น 5 ชนิด') }}</small>
                </div>
                <div class="card-body">
                    @php
                        $docTypeRows = json_decode((string) ($settings['document_types'] ?? ''), true);
                        if (! is_array($docTypeRows) || $docTypeRows === []) {
                            $docTypeRows = array_map(
                                fn ($v, $l) => ['value' => $v, 'label' => $l],
                                array_keys(\App\Support\DocumentTypeCatalog::defaults()),
                                array_values(\App\Support\DocumentTypeCatalog::defaults())
                            );
                        }
                    @endphp
                    <input type="hidden" name="document_types_rows" value="">
                    <div id="doc-type-rows" data-next-idx="{{ count($docTypeRows) }}">
                        @foreach ($docTypeRows as $row)
                            <div class="row g-2 mb-2 catalog-row">
                                <div class="col-md-4">
                                    <input type="text" name="document_types_rows[{{ $loop->index }}][value]" value="{{ $row['value'] ?? '' }}"
                                        class="form-control" placeholder="{{ __('เช่น regulation') }}" maxlength="30">
                                </div>
                                <div class="col-md-6">
                                    <input type="text" name="document_types_rows[{{ $loop->index }}][label]" value="{{ $row['label'] ?? '' }}"
                                        class="form-control" placeholder="{{ __('ชื่อที่แสดง เช่น ระเบียบ') }}" maxlength="60">
                                </div>
                                <div class="col-md-2 d-grid">
                                    <button type="button" class="btn btn-outline-danger btn-sm catalog-remove">{{ __('ลบ') }}</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-catalog-add="doc-type-rows"
                        data-row-template='{"name":"document_types_rows","valuePlaceholder":"{{ __('เช่น regulation') }}","labelPlaceholder":"{{ __('ชื่อที่แสดง เช่น ระเบียบ') }}"}'>
                        <i class="ti ti-plus align-text-bottom"></i> {{ __('เพิ่มประเภท') }}
                    </button>
                </div>
            </div>
        </div>

        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('รายการธนาคาร (Banks)') }}</h5>
                    <small class="text-muted">{{ __('ใช้กับฟอร์มธนาคาร รปภ./เงินสำรอง/เงินเบิก — เพิ่ม-ลบ-เรียงลำดับได้ สูงสุด 40 รายการ; ล้างทั้งหมด = คืนค่าเริ่มต้น') }}</small>
                </div>
                <div class="card-body">
                    @php
                        $bankNames = json_decode((string) ($settings['banks'] ?? ''), true);
                        if (! is_array($bankNames) || $bankNames === []) {
                            $bankNames = \App\Support\ThaiBankCatalog::defaultNames();
                        }
                    @endphp
                    <input type="hidden" name="banks_rows" value="">
                    <div id="bank-rows" class="row">
                        @foreach ($bankNames as $bankName)
                            <div class="col-md-6 mb-2 catalog-row d-flex gap-2">
                                <input type="text" name="banks_rows[]" value="{{ $bankName }}" class="form-control" maxlength="80">
                                <button type="button" class="btn btn-outline-danger btn-sm catalog-remove flex-shrink-0">{{ __('ลบ') }}</button>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-catalog-add="bank-rows"
                        data-row-template='{"name":"banks_rows","maxlength":80}'>
                        <i class="ti ti-plus align-text-bottom"></i> {{ __('เพิ่มธนาคาร') }}
                    </button>
                </div>
            </div>
        </div>

        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('ประเภทบัญชี (Account Types)') }}</h5>
                    <small class="text-muted">{{ __('รายการกลางสำหรับฟอร์มค่าใช้จ่าย — เพิ่ม-ลบ-แก้ชื่อได้สูงสุด 20 รายการ ตัวอักษรย่อต้องเป็น a-z0-9_- ความยาว 2-30; ล้างทั้งหมด = คืนค่าเริ่มต้น 5 ชนิด') }}</small>
                </div>
                <div class="card-body">
                    @php
                        $accountTypeRows = json_decode((string) ($settings['account_types'] ?? ''), true);
                        if (! is_array($accountTypeRows) || $accountTypeRows === []) {
                            $accountTypeRows = array_map(
                                fn ($v, $l) => ['value' => $v, 'label' => $l],
                                array_keys(\App\Support\AccountTypeCatalog::DEFAULTS),
                                array_values(\App\Support\AccountTypeCatalog::DEFAULTS)
                            );
                        }
                    @endphp
                    <input type="hidden" name="account_types_rows" value="">
                    <div id="account-type-rows" data-next-idx="{{ count($accountTypeRows) }}">
                        @foreach ($accountTypeRows as $row)
                            <div class="row g-2 mb-2 catalog-row">
                                <div class="col-md-4">
                                    <input type="text" name="account_types_rows[{{ $loop->index }}][value]" value="{{ $row['value'] ?? '' }}"
                                        class="form-control" placeholder="{{ __('เช่น salary') }}" maxlength="30">
                                </div>
                                <div class="col-md-6">
                                    <input type="text" name="account_types_rows[{{ $loop->index }}][label]" value="{{ $row['label'] ?? '' }}"
                                        class="form-control" placeholder="{{ __('ชื่อที่แสดง เช่น ค่าจ้าง/เงินเดือน') }}" maxlength="60">
                                </div>
                                <div class="col-md-2 d-grid">
                                    <button type="button" class="btn btn-outline-danger btn-sm catalog-remove">{{ __('ลบ') }}</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-catalog-add="account-type-rows"
                        data-row-template='{"name":"account_types_rows","valuePlaceholder":"{{ __('เช่น salary') }}","labelPlaceholder":"{{ __('ชื่อที่แสดง เช่น ค่าจ้าง/เงินเดือน') }}"}'>
                        <i class="ti ti-plus align-text-bottom"></i> {{ __('เพิ่มประเภท') }}
                    </button>
                </div>
            </div>
        </div>

        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('วิธีชำระเงิน (Payment Methods)') }}</h5>
                    <small class="text-muted">{{ __('รายการกลางสำหรับฟอร์มบันทึกการชำระเงิน — เพิ่ม-ลบ-แก้ชื่อได้สูงสุด 20 รายการ ตัวอักษรย่อต้องเป็น a-z0-9_- ความยาว 2-30; ล้างทั้งหมด = คืนค่าเริ่มต้น 4 วิธี (ช่องทางออนไลน์ เช่น Stripe/Paypal ยังรับได้เสมอแม้ไม่อยู่ในรายการ)') }}</small>
                </div>
                <div class="card-body">
                    @php
                        $paymentMethodRows = json_decode((string) ($settings['payment_methods'] ?? ''), true);
                        if (! is_array($paymentMethodRows) || $paymentMethodRows === []) {
                            $paymentMethodRows = array_map(
                                fn ($v, $l) => ['value' => $v, 'label' => $l],
                                array_keys(\App\Support\PaymentMethodCatalog::DEFAULTS),
                                array_values(\App\Support\PaymentMethodCatalog::DEFAULTS)
                            );
                        }
                    @endphp
                    <input type="hidden" name="payment_methods_rows" value="">
                    <div id="payment-method-rows" data-next-idx="{{ count($paymentMethodRows) }}">
                        @foreach ($paymentMethodRows as $row)
                            <div class="row g-2 mb-2 catalog-row">
                                <div class="col-md-4">
                                    <input type="text" name="payment_methods_rows[{{ $loop->index }}][value]" value="{{ $row['value'] ?? '' }}"
                                        class="form-control" placeholder="{{ __('เช่น promptpay') }}" maxlength="30">
                                </div>
                                <div class="col-md-6">
                                    <input type="text" name="payment_methods_rows[{{ $loop->index }}][label]" value="{{ $row['label'] ?? '' }}"
                                        class="form-control" placeholder="{{ __('ชื่อที่แสดง เช่น พร้อมเพย์') }}" maxlength="60">
                                </div>
                                <div class="col-md-2 d-grid">
                                    <button type="button" class="btn btn-outline-danger btn-sm catalog-remove">{{ __('ลบ') }}</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-catalog-add="payment-method-rows"
                        data-row-template='{"name":"payment_methods_rows","valuePlaceholder":"{{ __('เช่น promptpay') }}","labelPlaceholder":"{{ __('ชื่อที่แสดง เช่น พร้อมเพย์') }}"}'>
                        <i class="ti ti-plus align-text-bottom"></i> {{ __('เพิ่มวิธีชำระเงิน') }}
                    </button>
                </div>
            </div>
        </div>

        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('ความปลอดภัย: ตำแหน่งที่ต้องบังคับ 2FA') }}</h5>
                    <small class="text-muted">{{ __('เลือกตำแหน่งที่ต้องเปิดใช้ 2FA ก่อนใช้งานระบบ — เว้นว่างทั้งหมด = 2FA ยังเป็นเรื่องสมัครใจสำหรับทุกคน') }}</small>
                </div>
                <div class="card-body">
                    @php
                        $requiredTwofaRoles = \App\Support\TwoFaPolicy::roles((int) parentId());
                    @endphp
                    <input type="hidden" name="twofa_required_roles[]" value="">
                    <div class="row">
                        @forelse ($twofaRoleOptions as $roleName)
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" name="twofa_required_roles[]"
                                        value="{{ $roleName }}" id="twofa-role-{{ $loop->index }}" @checked(in_array(mb_strtolower($roleName), array_map('mb_strtolower', $requiredTwofaRoles), true))>
                                    <label class="form-check-label" for="twofa-role-{{ $loop->index }}">{{ $roleName }}</label>
                                </div>
                            </div>
                        @empty
                            <div class="col-md-12">
                                <small class="text-muted">{{ __('ยังไม่มีตำแหน่งในระบบ') }}</small>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('วัน-เวลาทำงานตั้งเอง (Work Schedule)') }}</h5>
                    <small class="text-muted">{{ __('ใช้กับรายการในใบเสนอราคาและสัญญาจ้าง — เพิ่ม-ลบได้สูงสุด 15 รายการต่อชุด (ชื่อที่เลือกจะถูกเก็บลงเอกสารตรง ๆ); ล้างทั้งหมด = คืนค่าเริ่มต้น และตัวเลือก "อื่น ๆ" มีเสมอ') }}</small>
                </div>
                <div class="card-body">
                    @php
                        $workDayNames = json_decode((string) ($settings['work_days'] ?? ''), true);
                        if (! is_array($workDayNames) || $workDayNames === []) {
                            $workDayNames = \App\Support\WorkScheduleCatalog::DEFAULT_DAYS;
                        }
                        $workHourNames = json_decode((string) ($settings['work_hours'] ?? ''), true);
                        if (! is_array($workHourNames) || $workHourNames === []) {
                            $workHourNames = \App\Support\WorkScheduleCatalog::DEFAULT_HOURS;
                        }
                    @endphp
                    <h6>{{ __('วันทำงาน') }}</h6>
                    <input type="hidden" name="work_days_rows" value="">
                    <div id="work-day-rows" class="row">
                        @foreach ($workDayNames as $workDayName)
                            <div class="col-md-6 mb-2 catalog-row d-flex gap-2">
                                <input type="text" name="work_days_rows[]" value="{{ $workDayName }}" class="form-control" maxlength="60">
                                <button type="button" class="btn btn-outline-danger btn-sm catalog-remove flex-shrink-0">{{ __('ลบ') }}</button>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-outline-secondary btn-sm mb-3" data-catalog-add="work-day-rows"
                        data-row-template='{"name":"work_days_rows","type":"textlist","maxlength":60}'>
                        <i class="ti ti-plus align-text-bottom"></i> {{ __('เพิ่มวันทำงาน') }}
                    </button>
                    <h6>{{ __('เวลาทำงาน') }}</h6>
                    <input type="hidden" name="work_hours_rows" value="">
                    <div id="work-hour-rows" class="row">
                        @foreach ($workHourNames as $workHourName)
                            <div class="col-md-6 mb-2 catalog-row d-flex gap-2">
                                <input type="text" name="work_hours_rows[]" value="{{ $workHourName }}" class="form-control" maxlength="60">
                                <button type="button" class="btn btn-outline-danger btn-sm catalog-remove flex-shrink-0">{{ __('ลบ') }}</button>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-catalog-add="work-hour-rows"
                        data-row-template='{"name":"work_hours_rows","type":"textlist","maxlength":60}'>
                        <i class="ti ti-plus align-text-bottom"></i> {{ __('เพิ่มเวลาทำงาน') }}
                    </button>
                </div>
            </div>
        </div>

        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('ประเภทสถานที่สำรวจ') }}</h5>
                    <small class="text-muted">{{ __('รายการกลางสำหรับเลือกประเภทสถานที่ในฟอร์มสำรวจและใบเสนอราคา — เพิ่ม-ลบ-แก้ชื่อได้สูงสุด 15 รายการ; ล้างทั้งหมด = คืนค่าเริ่มต้น และตัวเลือก "อื่นๆ" มีเสมอ') }}</small>
                </div>
                <div class="card-body">
                    @php
                        $placeTypeNames = json_decode((string) ($settings['place_types'] ?? ''), true);
                        if (! is_array($placeTypeNames) || $placeTypeNames === []) {
                            $placeTypeNames = \App\Support\PlaceTypeCatalog::DEFAULTS;
                        }
                    @endphp
                    <input type="hidden" name="place_types_rows" value="">
                    <div id="place-type-rows" class="row">
                        @foreach ($placeTypeNames as $placeTypeName)
                            <div class="col-md-6 mb-2 catalog-row d-flex gap-2">
                                <input type="text" name="place_types_rows[]" value="{{ $placeTypeName }}" class="form-control" maxlength="60">
                                <button type="button" class="btn btn-outline-danger btn-sm catalog-remove flex-shrink-0">{{ __('ลบ') }}</button>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-catalog-add="place-type-rows"
                        data-row-template='{"name":"place_types_rows","type":"textlist","maxlength":60}'>
                        <i class="ti ti-plus align-text-bottom"></i> {{ __('เพิ่มประเภทสถานที่') }}
                    </button>
                </div>
            </div>
        </div>

        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('แหล่งที่มาของลูกค้า (Lead Channels)') }}</h5>
                    <small class="text-muted">{{ __('รายการกลางสำหรับช่องทางที่ลูกค้าเข้ามาติดต่อ — เพิ่ม-ลบ-แก้ชื่อได้สูงสุด 20 รายการ ตัวอักษรย่อต้องเป็น a-z0-9_- ความยาว 2-30; ล้างทั้งหมด = คืนค่าเริ่มต้น 8 ช่องทาง และข้อมูลเก่าที่ช่องทางถูกนำออกแล้วยังแสดงชื่อเดิมได้') }}</small>
                </div>
                <div class="card-body">
                    @php
                        $leadChannelRows = json_decode((string) ($settings['lead_channels'] ?? ''), true);
                        if (! is_array($leadChannelRows) || $leadChannelRows === []) {
                            $leadChannelRows = array_map(
                                fn ($v, $l) => ['value' => $v, 'label' => $l],
                                array_keys(\App\Support\LeadChannelCatalog::DEFAULTS),
                                array_values(\App\Support\LeadChannelCatalog::DEFAULTS)
                            );
                        }
                    @endphp
                    <input type="hidden" name="lead_channels_rows" value="">
                    <div id="lead-channel-rows" data-next-idx="{{ count($leadChannelRows) }}">
                        @foreach ($leadChannelRows as $row)
                            <div class="row g-2 mb-2 catalog-row">
                                <div class="col-md-4">
                                    <input type="text" name="lead_channels_rows[{{ $loop->index }}][value]" value="{{ $row['value'] ?? '' }}"
                                        class="form-control" placeholder="{{ __('เช่น agent') }}" maxlength="30">
                                </div>
                                <div class="col-md-6">
                                    <input type="text" name="lead_channels_rows[{{ $loop->index }}][label]" value="{{ $row['label'] ?? '' }}"
                                        class="form-control" placeholder="{{ __('ชื่อที่แสดง เช่น ตัวแทนจำหน่าย') }}" maxlength="60">
                                </div>
                                <div class="col-md-2 d-grid">
                                    <button type="button" class="btn btn-outline-danger btn-sm catalog-remove">{{ __('ลบ') }}</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-catalog-add="lead-channel-rows"
                        data-row-template='{"name":"lead_channels_rows","valuePlaceholder":"{{ __('เช่น agent') }}","labelPlaceholder":"{{ __('ชื่อที่แสดง เช่น ตัวแทนจำหน่าย') }}"}'>
                        <i class="ti ti-plus align-text-bottom"></i> {{ __('เพิ่มช่องทาง') }}
                    </button>
                </div>
            </div>
        </div>

        <div class="col-sm-12">
            <div class="text-end">
                {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
            </div>
        </div>

        <script>
        (function () {
            var wrap = document.getElementById('leave-type-rows');
            if (wrap) {
                document.getElementById('leave-type-add').addEventListener('click', function () {
                    var idx = parseInt(wrap.getAttribute('data-next-idx') || wrap.children.length, 10) || 0;
                    wrap.setAttribute('data-next-idx', idx + 1);
                    var row = document.createElement('div');
                    row.className = 'row g-2 mb-2 leave-type-row';
                    row.innerHTML = '<div class="col-md-4"><input type="text" name="leave_types_rows[' + idx + '][value]" class="form-control" placeholder="{{ __('เช่น personal') }}" maxlength="30"></div>'
                        + '<div class="col-md-6"><input type="text" name="leave_types_rows[' + idx + '][label]" class="form-control" placeholder="{{ __('ชื่อที่แสดง เช่น ลากิจ') }}" maxlength="60"></div>'
                        + '<div class="col-md-2 d-grid"><button type="button" class="btn btn-outline-danger btn-sm leave-type-remove">{{ __('ลบ') }}</button></div>';
                    wrap.appendChild(row);
                });
                wrap.addEventListener('click', function (e) {
                    if (e.target && e.target.classList.contains('leave-type-remove')) {
                        var r = e.target.closest('.leave-type-row');
                        if (r) r.remove();
                    }
                });
            }

            // catalog rows แบบทั่วไป (document_types / banks) — ปุ่มที่มี data-catalog-add
            document.querySelectorAll('[data-catalog-add]').forEach(function (btn) {
                var container = document.getElementById(btn.getAttribute('data-catalog-add'));
                if (!container) return;
                var tpl;
                try { tpl = JSON.parse(btn.getAttribute('data-row-template') || '{}'); } catch (err) { return; }
                btn.addEventListener('click', function () {
                    var idx = parseInt(container.getAttribute('data-next-idx') || container.children.length, 10) || 0;
                    container.setAttribute('data-next-idx', idx + 1);
                    var row = document.createElement('div');
                    if (tpl.name === 'banks_rows' || tpl.type === 'textlist') {
                        row.className = 'col-md-6 mb-2 catalog-row d-flex gap-2';
                        row.innerHTML = '<input type="text" name="' + tpl.name + '[]" class="form-control" maxlength="' + (tpl.maxlength || 60) + '">'
                            + '<button type="button" class="btn btn-outline-danger btn-sm catalog-remove flex-shrink-0">{{ __('ลบ') }}</button>';
                    } else if (tpl.type === 'holiday') {
                        row.className = 'row g-2 mb-2 catalog-row';
                        row.innerHTML = '<div class="col-md-3"><input type="date" name="holidays_rows[' + idx + '][date]" class="form-control" required></div>'
                            + '<div class="col-md-7"><input type="text" name="holidays_rows[' + idx + '][name]" class="form-control" placeholder="{{ __('เช่น วันหยุดบริษัท (จำเป็น)') }}" maxlength="80" required></div>'
                            + '<div class="col-md-2 d-grid"><button type="button" class="btn btn-outline-danger btn-sm catalog-remove">{{ __('ลบ') }}</button></div>';
                    } else {
                        row.className = 'row g-2 mb-2 catalog-row';
                        row.innerHTML = '<div class="col-md-4"><input type="text" name="' + tpl.name + '[' + idx + '][value]" class="form-control" placeholder="'
                            + (tpl.valuePlaceholder || '') + '" maxlength="30"></div>'
                            + '<div class="col-md-6"><input type="text" name="' + tpl.name + '[' + idx + '][label]" class="form-control" placeholder="'
                            + (tpl.labelPlaceholder || '') + '" maxlength="60"></div>'
                            + '<div class="col-md-2 d-grid"><button type="button" class="btn btn-outline-danger btn-sm catalog-remove">{{ __('ลบ') }}</button></div>';
                    }
                    container.appendChild(row);
                });
                container.addEventListener('click', function (e) {
                    if (e.target && e.target.classList.contains('catalog-remove')) {
                        var r = e.target.closest('.catalog-row');
                        if (r) r.remove();
                    }
                });
            });
        })();
        </script>
    </div>
    {{ Form::close() }}
@endsection
