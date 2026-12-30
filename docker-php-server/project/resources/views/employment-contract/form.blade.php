{{-- ข้อมูลทั่วไป --}}
@if (!empty($contract->quotation_id) || old('quotation_id'))
    <input type="hidden" name="quotation_id" value="{{ old('quotation_id', $contract->quotation_id) }}">
@endif
<div class="border rounded p-3 mb-4">
    <h6 class="mb-3 text-primary"><i class="ti ti-calendar-event me-1"></i> {{ __('ข้อมูลทั่วไป') }}</h6>
    <div class="row">
        <div class="col-md-6 form-group mb-3">
            {{ Form::label('contract_no', __('เลขที่สัญญา'), ['class' => 'form-label']) }}
            {{ Form::text('contract_no', null, ['class' => 'form-control bg-light', 'readonly' => true]) }}
        </div>
        <div class="col-md-6 form-group mb-3">
            {{ Form::label('contract_date', __('วันที่ทำสัญญา'), ['class' => 'form-label']) }}
            {{ Form::date('contract_date', optional($contract->contract_date)->format('Y-m-d'), ['class' => 'form-control', 'required' => true]) }}
        </div>
    </div>
</div>

{{-- ฝั่งผู้รับจ้าง --}}
<div class="border rounded p-3 mb-4">
    <h6 class="mb-3 text-primary"><i class="ti ti-building me-1"></i> {{ __('ฝั่งผู้รับจ้าง (บริษัทรักษาความปลอดภัย)') }}</h6>
    <div class="row">
        <div class="col-md-12 form-group mb-3">
            {{ Form::label('contractor_company_name', __('ชื่อบริษัทผู้รับจ้าง'), ['class' => 'form-label']) }}
            {{ Form::text('contractor_company_name', null, ['class' => 'form-control bg-light', 'readonly' => true]) }}
            <small class="text-muted">{{ __('ดึงจากตั้งค่าระบบ (ชื่อบริษัท)') }}</small>
        </div>
        <div class="col-md-12 form-group mb-3">
            {{ Form::label('contractor_address', __('ที่อยู่ผู้รับจ้าง'), ['class' => 'form-label']) }}
            {{ Form::textarea('contractor_address', null, ['class' => 'form-control bg-light', 'rows' => 2, 'readonly' => true]) }}
            <small class="text-muted">{{ __('ดึงจากตั้งค่าระบบ (ที่อยู่บริษัท)') }}</small>
        </div>
        <div class="col-md-6 form-group mb-3">
            {{ Form::label('contractor_rep_user_id', __('ชื่อผู้มีอำนาจลงนาม (ผู้รับจ้าง)'), ['class' => 'form-label']) }}
            <select id="contractor_rep_user_id" class="form-control basic-select hidesearch" data-placeholder="{{ __('เลือกจากผู้ใช้ในระบบ (หรือพิมพ์แก้ไขด้านล่าง)') }}">
                <option value="">{{ __('เลือกจากผู้ใช้ในระบบ (ไม่บังคับ)') }}</option>
                @foreach ($contractorSignatoryUsers ?? [] as $u)
                    <option value="{{ $u->id }}"
                        data-name="{{ e($u->name) }}"
                        data-title="{{ e($u->title) }}">{{ $u->name }}</option>
                @endforeach
            </select>
            {{ Form::text('contractor_rep_name', old('contractor_rep_name', $contract->contractor_rep_name), ['class' => 'form-control mt-2', 'id' => 'contractor_rep_name', 'required' => true, 'placeholder' => __('ระบุชื่อผู้มีอำนาจลงนามฝั่งผู้รับจ้าง')]) }}
            <small class="text-muted">{{ __('เลือกผู้ใช้เพื่อเติมชื่อและตำแหน่งอัตโนมัติ หรือพิมพ์แก้ไขได้โดยตรง') }}</small>
        </div>
        <div class="col-md-6 form-group mb-3">
            {{ Form::label('contractor_rep_title', __('ตำแหน่ง (ผู้รับจ้าง)'), ['class' => 'form-label']) }}
            {{ Form::text('contractor_rep_title', null, ['class' => 'form-control', 'id' => 'contractor_rep_title']) }}
        </div>
    </div>
</div>

{{-- ฝั่งผู้ว่าจ้าง --}}
<div class="border rounded p-3 mb-4">
    <h6 class="mb-3 text-primary"><i class="ti ti-users me-1"></i> {{ __('ฝั่งผู้ว่าจ้าง (ลูกค้า)') }}</h6>
    @php
        $employerNameSaved = trim((string) old('employer_company_name', $contract->employer_company_name ?? ''));
        $employerSelectRequired = ($selectedEmployerClientId ?? null) !== null || $employerNameSaved === '';
    @endphp
    <div class="row">
        <div class="col-md-12 form-group mb-3">
            {{ Form::label('employer_client_id', __('เลือกลูกค้าในระบบ (ผู้ว่าจ้าง)'), ['class' => 'form-label', 'for' => 'employer_client_id']) }}
            {{ Form::hidden('client_id', old('client_id', $contract->client_id), ['id' => 'contract_client_id']) }}
            <select id="employer_client_id" class="form-control basic-select hidesearch" data-placeholder="{{ __('Select client') }}" @if ($employerSelectRequired && empty($contract->id)) required @endif>
                @foreach (($employerClients ?? collect()) as $cid => $clabel)
                    @php $rec = ($employerClientRecords ?? collect())->get($cid); @endphp
                    <option value="{{ $cid }}" data-client-id="{{ $rec->id ?? '' }}" @selected((string) ($selectedEmployerClientId ?? '') === (string) $cid)>{{ $clabel }}</option>
                @endforeach
            </select>
            <small class="text-muted">{{ __('เลือกลูกค้าเพื่อเติมชื่อบริษัท ที่อยู่ และไซต์อัตโนมัติ (สามารถแก้ไขรายละเอียดด้านล่างได้ทั้งหมด)') }}</small>
        </div>
        <div class="col-md-12 form-group mb-3">
            {{ Form::label('employer_company_name', __('ชื่อบริษัทผู้ว่าจ้าง (แสดงในสัญญา)'), ['class' => 'form-label']) }}
            {{ Form::text('employer_company_name', old('employer_company_name', $contract->employer_company_name), ['class' => 'form-control', 'id' => 'employer_company_name', 'required' => true, 'placeholder' => __('ระบุชื่อบริษัทผู้ว่าจ้าง')]) }}
        </div>
        <div class="col-md-12 form-group mb-3">
            <div class="form-check">
                <input type="hidden" name="is_master_copy" value="0">
                <input type="checkbox" name="is_master_copy" id="is_master_copy" value="1" class="form-check-input" @checked(old('is_master_copy', $contract->is_master_copy ?? false))>
                <label class="form-check-label" for="is_master_copy">{{ __('บันทึกเป็นสัญญาต้นฉบับ (Master Template) สำหรับคัดลอกให้ลูกค้ารายอื่น') }}</label>
            </div>
        </div>
        <div class="col-md-12 form-group mb-3">
            {{ Form::label('employer_site_select', __('รายละเอียดไซต์ / ชื่อไซต์ (ไซต์หลัก)'), ['class' => 'form-label', 'for' => 'employer_site_select']) }}
            {{ Form::hidden('employer_client_location_id', old('employer_client_location_id', $contract->employer_client_location_id), ['id' => 'employer_client_location_id']) }}
            <select id="employer_site_select" class="form-control basic-select hidesearch" data-placeholder="{{ __('เลือกไซต์ (ถ้ามี)') }}">
                <option value="">{{ __('เลือกไซต์ (ถ้ามี)') }}</option>
            </select>
            <small class="text-muted">{{ __('เช่นเดียวกับคอลัมน์ Site Name ในลูกค้า > รายละเอียดไซต์') }}</small>
        </div>
        <div class="col-md-12 form-group mb-3">
            {{ Form::label('employer_address', __('ที่อยู่ผู้ว่าจ้าง'), ['class' => 'form-label']) }}
            {{ Form::textarea('employer_address', null, ['class' => 'form-control', 'rows' => 2, 'required' => true, 'id' => 'employer_address']) }}
            <small class="text-muted">{{ __('ที่อยู่เติมจากลูกค้าที่เลือก (แก้ไขได้)') }}</small>
        </div>
        <div class="col-md-6 form-group mb-3">
            {{ Form::label('employer_rep_name', __('ชื่อผู้มีอำนาจลงนาม (ผู้ว่าจ้าง)') . ' (' . __('ไม่บังคับ') . ')', ['class' => 'form-label']) }}
            {{ Form::text('employer_rep_name', null, ['class' => 'form-control']) }}
        </div>
        <div class="col-md-6 form-group mb-0">
            {{ Form::label('employer_rep_title', __('ตำแหน่ง (ผู้ว่าจ้าง)') . ' (' . __('ไม่บังคับ') . ')', ['class' => 'form-label']) }}
            {{ Form::text('employer_rep_title', null, ['class' => 'form-control']) }}
        </div>
    </div>
</div>

{{-- พยาน --}}
<div class="border rounded p-3 mb-4">
    <h6 class="mb-3 text-primary"><i class="ti ti-writing me-1"></i> {{ __('พยาน (ฝ่ายละหนึ่งคน)') }}</h6>
    <div class="row">
        <div class="col-md-6 form-group mb-3">
            {{ Form::label('employer_witness_name', __('ชื่อพยาน (ฝ่ายผู้ว่าจ้าง)'), ['class' => 'form-label']) }}
            {{ Form::text('employer_witness_name', null, ['class' => 'form-control', 'placeholder' => __('Optional')]) }}
        </div>
        <div class="col-md-6 form-group mb-0">
            {{ Form::label('contractor_witness_user_id', __('ชื่อพยาน (ฝ่ายผู้รับจ้าง)'), ['class' => 'form-label', 'for' => 'contractor_witness_user_id']) }}
            <select id="contractor_witness_user_id" class="form-control basic-select hidesearch" data-placeholder="{{ __('เลือกผู้ใช้') }}">
                <option value="">{{ __('เลือกผู้ใช้ (ไม่บังคับ)') }}</option>
                @foreach ($contractorSignatoryUsers ?? [] as $u)
                    <option value="{{ $u->id }}" data-name="{{ e($u->name) }}">{{ $u->name }}</option>
                @endforeach
            </select>
            {{ Form::text('contractor_witness_name', old('contractor_witness_name', $contract->contractor_witness_name), ['class' => 'form-control mt-2', 'id' => 'contractor_witness_name', 'placeholder' => __('ระบุชื่อพยานฝั่งผู้รับจ้าง (แก้ไขได้)')]) }}
            <small class="text-muted">{{ __('เลือกจากผู้ใช้ในระบบ หรือพิมพ์แก้ไขได้โดยตรง') }}</small>
        </div>
    </div>
</div>

{{-- สถานที่และระยะเวลา --}}
<div class="border rounded p-3 mb-4">
    <h6 class="mb-3 text-primary"><i class="ti ti-map-pin me-1"></i> {{ __('สถานที่และระยะเวลา') }}</h6>
    <div class="row">
        <div class="col-md-12 form-group mb-3">
            {{ Form::label('site_location_detail', __('บริเวณพื้นที่ปฏิบัติงาน (ข้อความเต็มในข้อ 1)'), ['class' => 'form-label']) }}
            {{ Form::textarea('site_location_detail', null, ['class' => 'form-control', 'rows' => 8, 'required' => true]) }}
        </div>
        <div class="col-md-4 form-group mb-3">
            {{ Form::label('contract_start_date', __('วันเริ่มสัญญา'), ['class' => 'form-label']) }}
            {{ Form::date('contract_start_date', optional($contract->contract_start_date)->format('Y-m-d'), ['class' => 'form-control', 'required' => true]) }}
        </div>
        <div class="col-md-4 form-group mb-3">
            {{ Form::label('contract_end_date', __('วันสิ้นสุดสัญญา'), ['class' => 'form-label']) }}
            {{ Form::date('contract_end_date', optional($contract->contract_end_date)->format('Y-m-d'), ['class' => 'form-control', 'required' => true]) }}
        </div>
        <div class="col-md-4 form-group mb-0">
            {{ Form::label('renewal_period_months', __('ต่ออายุคราวละ (เดือน)'), ['class' => 'form-label']) }}
            {{ Form::number('renewal_period_months', null, ['class' => 'form-control', 'min' => 1, 'max' => 120, 'required' => true]) }}
        </div>
    </div>
</div>

{{-- ค่าบริการรายเดือน --}}
<div class="row">
    <div class="col-12">
        <h6 class="mt-2 d-flex justify-content-between align-items-center">
            <span class="text-primary"><i class="ti ti-report-money me-1"></i> {{ __('ค่าบริการรายเดือน') }}</span>
            <a href="javascript:void(0)" class="btn btn-sm btn-secondary ec-item-add"><i class="ti ti-plus"></i> {{ __('Add') }}</a>
        </h6>
    </div>
    <div class="col-12 mb-3">
        <div class="table-responsive">
            <table class="table table-bordered table-hover mb-0" id="ec-items-table">
                <thead class="table-light">
                    <tr>
                        <th style="min-width:180px;">{{ __('เวลาทำงาน') }}</th>
                        <th style="min-width:160px;">{{ __('ตำแหน่ง') }}</th>
                        <th class="text-center" style="width:90px;">{{ __('กะกลางวัน') }}</th>
                        <th class="text-center" style="width:90px;">{{ __('กะกลางคืน') }}</th>
                        <th class="text-center" style="width:80px;">{{ __('TOTAL') }}</th>
                        <th class="text-end" style="width:120px;">{{ __('ราคา/คน') }}</th>
                        <th class="text-end" style="width:130px;">{{ __('ราคา/ต่อเดือน') }}</th>
                        <th style="width:50px;"></th>
                    </tr>
                </thead>
                <tbody class="ec-items-body">
                    @php
                        $existingItems = ($contract->items ?? collect());
                        if ($existingItems->isEmpty() && !empty($contract->quotation_id)) {
                            $linkedQuotation = $contract->relationLoaded('quotation')
                                ? $contract->quotation
                                : \App\Models\Quotation::with('items')->find($contract->quotation_id);
                            if ($linkedQuotation && $linkedQuotation->items && $linkedQuotation->items->isNotEmpty()) {
                                $existingItems = $linkedQuotation->items->map(function ($qi) {
                                    return (object) [
                                        'working_hours' => $qi->working_hours ?: '07.00-19.00 น. และ 19.00-07.00 น.',
                                        'position' => $qi->position ?: '',
                                        'day_shift_count' => (int) ($qi->day_shift_count ?? 0),
                                        'night_shift_count' => (int) ($qi->night_shift_count ?? 0),
                                        'total_count' => (int) ($qi->total_count ?? ((int) ($qi->day_shift_count ?? 0) + (int) ($qi->night_shift_count ?? 0))),
                                        'price_per_person' => (float) ($qi->price_per_person ?? 0),
                                        'price_per_month' => (float) ($qi->price_per_month ?? 0),
                                    ];
                                });
                            }
                        }
                        if ($existingItems->isEmpty() && (int) ($contract->guard_count ?? 0) > 0) {
                            $gc = (int) $contract->guard_count;
                            $fee = (float) ($contract->guard_team_monthly_fee ?? $contract->subtotal_amount ?? 0);
                            $ppp = $gc > 0 ? round($fee / $gc, 2) : 0;
                            $defaultPos = collect($guardTypes ?? [])->first() ?? 'พนักงานรักษาความปลอดภัย';
                            $existingItems = collect([
                                (object) [
                                    'working_hours' => '07.00-19.00 น. และ 19.00-07.00 น.',
                                    'position' => $defaultPos,
                                    'day_shift_count' => $gc,
                                    'night_shift_count' => 0,
                                    'total_count' => $gc,
                                    'price_per_person' => $ppp,
                                    'price_per_month' => $fee,
                                ],
                            ]);
                        }
                        if ($existingItems->isEmpty()) {
                            $existingItems = collect([
                                (object)['working_hours' => '07.00-19.00 น. และ 19.00-07.00 น.', 'position' => '', 'day_shift_count' => 0, 'night_shift_count' => 0, 'total_count' => 0, 'price_per_person' => 0, 'price_per_month' => 0],
                            ]);
                        }
                    @endphp
                    @foreach ($existingItems as $item)
                    <tr class="ec-item-row">
                        <td>
                            @php
                                $whVal = $item->working_hours ?? '07.00-19.00 น. และ 19.00-07.00 น.';
                                $whOpts = $workingHoursOptions ?? quotationWorkingHoursOptions();
                                $whIsOther = !isset($whOpts[$whVal]);
                            @endphp
                            <select class="form-control form-control-sm basic-select ec-wh-select">
                                @foreach($whOpts as $optVal => $optLabel)
                                    <option value="{{ $optVal }}" {{ ($optVal !== '__other__' && $optVal === $whVal) ? 'selected' : '' }}{{ ($optVal === '__other__' && $whIsOther) ? 'selected' : '' }}>{{ $optLabel }}</option>
                                @endforeach
                            </select>
                            <input type="text" class="form-control form-control-sm ec-wh-custom mt-1" style="display:{{ $whIsOther ? 'block' : 'none' }}" placeholder="{{ __('Enter other') }}" value="{{ $whIsOther ? $whVal : '' }}">
                            <input type="hidden" name="working_hours[]" class="ec-wh-value" value="{{ $whVal }}">
                        </td>
                        <td>
                            @php
                                $posName = $item->position ?? '';
                                $posGuardTypeId = null;
                                if ($posName !== '') {
                                    foreach (($guardTypes ?? []) as $gtId => $gtName) {
                                        if ($gtName === $posName) { $posGuardTypeId = $gtId; break; }
                                    }
                                }
                            @endphp
                            <select class="form-control form-control-sm basic-select ec-position-select" required>
                                <option value="">{{ __('Select Position') }}</option>
                                @if ($posName !== '' && $posGuardTypeId === null)
                                    <option value="{{ $posName }}" selected>{{ $posName }}</option>
                                @endif
                                @foreach (($guardTypes ?? []) as $gtId => $gtName)
                                    <option value="{{ $gtName }}" {{ $posGuardTypeId === $gtId ? 'selected' : '' }}>{{ $gtName }}</option>
                                @endforeach
                            </select>
                            <input type="hidden" name="position[]" class="ec-position-value" value="{{ $posName }}">
                        </td>
                        <td><input type="number" name="day_shift_count[]" class="form-control form-control-sm ec-day" min="0" value="{{ (int)($item->day_shift_count ?? 0) }}"></td>
                        <td><input type="number" name="night_shift_count[]" class="form-control form-control-sm ec-night" min="0" value="{{ (int)($item->night_shift_count ?? 0) }}"></td>
                        <td><input type="number" name="total_count[]" class="form-control form-control-sm ec-total" readonly value="{{ (int)($item->total_count ?? 0) }}"></td>
                        <td><input data-money-input type="number" name="price_per_person[]" class="form-control form-control-sm ec-ppp" step="0.01" min="0" value="{{ number_format((float)($item->price_per_person ?? 0), 2, '.', '') }}"></td>
                        <td><input data-money-input type="number" name="price_per_month[]" class="form-control form-control-sm ec-ppm" step="0.01" readonly value="{{ number_format((float)($item->price_per_month ?? 0), 2, '.', '') }}"></td>
                        <td><a href="#!" class="text-danger ec-item-remove"><i data-feather="trash-2"></i></a></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="col-12 mt-3">
        <div class="border rounded p-3 bg-light">
            <h6 class="mb-3 text-primary"><i class="ti ti-calculator me-1"></i> {{ __('สรุปยอดและ VAT') }}</h6>
            <div class="row">
                <div class="col-md-4 form-group mb-3">
                    <label class="form-label">{{ __('รวมค่าบริการ (ก่อน VAT)') }}</label>
                    <input type="text" id="ec_subtotal_display" class="form-control bg-white" readonly value="0.00">
                    @if ((float) ($contract->discount_amount ?? 0) > 0)
                        <small class="text-success">{{ __('หักส่วนลดจากผู้บริหารแล้ว') }} <span id="ec_discount_display">0.00</span> {{ __('บาท') }}</small>
                    @endif
                </div>
                <div class="col-md-4 form-group mb-3">
                    <label class="form-label d-flex align-items-center gap-2">
                        {{ __('ภาษีมูลค่าเพิ่ม (VAT)') }}
                        <div class="form-check form-switch mb-0 ms-2">
                            <input class="form-check-input" type="checkbox" id="ec_vat_toggle" {{ (float)($contract->vat_rate ?? 7) > 0 ? 'checked' : '' }}>
                        </div>
                    </label>
                    {{ Form::hidden('vat_rate', null, ['id' => 'ec_vat_rate_input']) }}
                    <input type="text" id="ec_vat_display" class="form-control bg-white" readonly value="0.00">
                    <small class="text-muted" id="ec_vat_label">{{ (float)($contract->vat_rate ?? 7) > 0 ? '7%' : __('ไม่มี VAT') }}</small>
                </div>
                <div class="col-md-4 form-group mb-3">
                    <label class="form-label fw-bold">{{ __('รวมทั้งสิ้น') }}</label>
                    <input type="text" id="ec_grand_total_display" class="form-control bg-white border-primary fw-bold" readonly value="0.00">
                </div>
                <div class="col-md-12 form-group mb-0">
                    {{ Form::label('total_amount_thai', __('จำนวนเงินเป็นตัวอักษร'), ['class' => 'form-label']) }}
                    {{ Form::text('total_amount_thai', null, ['class' => 'form-control bg-white', 'id' => 'ec_total_amount_thai', 'readonly' => true]) }}
                    <small class="text-muted">{{ __('คำนวณอัตโนมัติจากยอดรวม') }}</small>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ลายเซ็นในระบบ --}}
<div class="border rounded p-3 mb-4">
    <h6 class="mb-3 text-primary"><i class="ti ti-writing-sign me-1"></i> {{ __('ลายเซ็นในเอกสาร') }}</h6>
    <p class="text-muted small mb-3">{{ __('ลงลายเซ็นในช่องด้านล่าง — หลังบันทึก หากมีลายเซ็น ระบบจะสร้างไฟล์ PDF แนบอัตโนมัติ') }}</p>
    <div class="row g-3">
        <div class="col-md-6 form-group mb-3">
            <label class="form-label">{{ __('ผู้ว่าจ้าง') }}</label>
            @include('partials.signature-pad-inline', ['roleKey' => 'employer', 'existingPath' => $contract->employer_signature ?? null])
        </div>
        <div class="col-md-6 form-group mb-3">
            <label class="form-label">{{ __('ผู้รับจ้าง') }}</label>
            @include('partials.approver-signature-pad', ['documentClass' => \App\Models\SecurityEmploymentContract::class, 'document' => ($contract->exists ?? false) ? $contract : null, 'roleKey' => 'contractor', 'existingPath' => $contract->contractor_signature ?? null])
        </div>
        <div class="col-md-6 form-group mb-3">
            <label class="form-label">{{ __('พยาน (ฝ่ายผู้ว่าจ้าง)') }}</label>
            @include('partials.signature-pad-inline', ['roleKey' => 'employer_witness', 'existingPath' => $contract->employer_witness_signature ?? null])
        </div>
        <div class="col-md-6 form-group mb-3">
            <label class="form-label">{{ __('พยาน (ฝ่ายผู้รับจ้าง)') }}</label>
            @include('partials.approver-signature-pad', ['documentClass' => \App\Models\SecurityEmploymentContract::class, 'document' => ($contract->exists ?? false) ? $contract : null, 'roleKey' => 'contractor_witness', 'existingPath' => $contract->contractor_witness_signature ?? null])
        </div>
    </div>
</div>

@push('script-page')
<script>
    (function () {
        function syncContractClientId() {
            var $opt = $('#employer_client_id').find('option:selected');
            var cid = $opt.data('client-id');
            if (typeof cid !== 'undefined' && cid !== '') {
                $('#contract_client_id').val(cid);
            }
        }
        $(document).on('change', '#employer_client_id', syncContractClientId);
        $(syncContractClientId);
    })();
    (function () {
        var $sel = $('#contractor_rep_user_id');
        if (!$sel.length) {
            return;
        }
        var $nameHidden = $('#contractor_rep_name');
        var $titleInput = $('#contractor_rep_title');

        function applyFromOption($opt) {
            var name = $opt.data('name');
            var title = $opt.data('title');
            if (typeof name === 'undefined') {
                name = '';
            }
            if (typeof title === 'undefined') {
                title = '';
            }
            $nameHidden.val(name);
            $titleInput.val(title);
        }

        $sel.on('change', function () {
            if (!$(this).val()) {
                return;
            }
            applyFromOption($(this).find('option:selected'));
        });

        $(function () {
            var savedName = $nameHidden.val();
            if (savedName) {
                $sel.find('option').each(function () {
                    var $o = $(this);
                    if ($o.data('name') === savedName) {
                        $sel.val($o.val()).trigger('change');
                        return false;
                    }
                });
            }
        });
    })();

    (function () {
        var $sel = $('#contractor_witness_user_id');
        if (!$sel.length) {
            return;
        }
        var $nameHidden = $('#contractor_witness_name');

        function applyWitnessFromOption($opt) {
            var name = $opt.data('name');
            if (typeof name === 'undefined') {
                name = '';
            }
            $nameHidden.val(name);
        }

        $sel.on('change', function () {
            if (!$(this).val()) {
                return;
            }
            applyWitnessFromOption($(this).find('option:selected'));
        });

        $(function () {
            var savedName = $nameHidden.val();
            if (savedName) {
                $sel.find('option').each(function () {
                    var $o = $(this);
                    if ($o.data('name') === savedName) {
                        $sel.val($o.val()).trigger('change');
                        return false;
                    }
                });
            }
        });
    })();

    (function () {
        var $client = $('#employer_client_id');
        if (!$client.length) {
            return;
        }
        var url = {!! json_encode(route('receipt.client-details')) !!};
        var sitesUrl = {!! json_encode(route('security-employment-contract.employer-locations')) !!};

        function ecEmployerSiteSelect2() {
            var $ss = $('#employer_site_select');
            if (!$ss.length || !$.fn.select2) {
                return;
            }
            var ph = $ss.attr('data-placeholder') || '';
            if ($ss.hasClass('select2-hidden-accessible')) {
                $ss.select2('destroy');
            }
            $ss.select2({
                width: '100%',
                dropdownParent: $ss.closest('form'),
                allowClear: true,
                placeholder: {
                    id: '',
                    text: ph
                }
            });
        }

        function ecClearEmployerSite() {
            $('#employer_client_location_id').val('');
            var $ss = $('#employer_site_select');
            $ss.empty().append($('<option></option>').val('').text({!! json_encode(__('เลือกไซต์ (ถ้ามี)')) !!}));
            ecEmployerSiteSelect2();
            $ss.val('').trigger('change');
        }

        function ecRefreshEmployerSites(clientId, after) {
            if (!clientId) {
                ecClearEmployerSite();
                if (typeof after === 'function') {
                    after();
                }
                return;
            }
            $.get(sitesUrl, { client_id: clientId }, function (res) {
                var $ss = $('#employer_site_select');
                var placeholder = {!! json_encode(__('เลือกไซต์ (ถ้ามี)')) !!};
                $ss.empty().append($('<option></option>').val('').text(placeholder));
                (res.sites || []).forEach(function (s) {
                    var opt = $('<option></option>')
                        .val(String(s.location_id))
                        .text(s.label)
                        .attr('data-detail-preview', s.detail_preview || '');
                    $ss.append(opt);
                });
                ecEmployerSiteSelect2();
                if (typeof after === 'function') {
                    after();
                }
            });
        }

        function ecMatchSavedEmployerSite() {
            var wantLid = $('#employer_client_location_id').val();
            if (!wantLid) {
                return;
            }
            var $ss = $('#employer_site_select');
            $ss.val(String(wantLid)).trigger('change');
        }

        $('#employer_site_select').on('change', function () {
            $('#employer_client_location_id').val($(this).val() || '');
            var $opt = $(this).find('option:selected');
            var preview = $opt.attr('data-detail-preview') || '';
            var $ta = $('#site_location_detail');
            if (preview && $ta.length && !$.trim($ta.val())) {
                $ta.val(preview);
            }
        });

        $client.on('change', function () {
            var id = $(this).val();
            if (!id) {
                $('#employer_company_name').val('');
                $('#employer_address').val('');
                ecClearEmployerSite();
                return;
            }
            $.get(url, { client_id: id }, function (res) {
                $('#employer_company_name').val(res.name || '');
                $('#employer_address').val(res.address || '');
            });
            ecRefreshEmployerSites(id);
        });

        $(function () {
            var cid = $client.val();
            if (cid) {
                ecRefreshEmployerSites(cid, function () {
                    ecMatchSavedEmployerSite();
                });
            } else {
                ecEmployerSiteSelect2();
            }
        });
    })();

    $(document).on('click', '.ec-item-add', function () {
        var $first = $('.ec-item-row').first();
        var clone = $first.clone();
        clone.find('.select2-container').remove();
        clone.find('select').removeClass('select2-hidden-accessible').removeAttr('data-select2-id tabindex aria-hidden');
        clone.find('select option').removeAttr('data-select2-id');
        clone.find('.ec-wh-select').val($first.find('.ec-wh-select').val());
        clone.find('.ec-wh-custom').hide().val('');
        clone.find('.ec-wh-value').val($first.find('.ec-wh-select').val());
        clone.find('.ec-position-select').val('');
        clone.find('.ec-position-value').val('');
        clone.find('.ec-day').val(0);
        clone.find('.ec-night').val(0);
        clone.find('.ec-total').val(0);
        clone.find('.ec-ppp').val('0.00');
        clone.find('.ec-ppm').val('0.00');
        clone.appendTo('.ec-items-body');
        if (typeof feather !== 'undefined') feather.replace();
    });

    $(document).on('click', '.ec-item-remove', function () {
        if ($('.ec-item-row').length > 1) {
            $(this).closest('.ec-item-row').remove();
            ecCalcSummary();
        }
    });

    $(document).on('change', '.ec-wh-select', function () {
        var $row = $(this).closest('.ec-item-row');
        var val = $(this).val();
        if (val === '__other__') {
            $row.find('.ec-wh-custom').show();
            $row.find('.ec-wh-value').val($row.find('.ec-wh-custom').val());
        } else {
            $row.find('.ec-wh-custom').hide().val('');
            $row.find('.ec-wh-value').val(val);
        }
    });

    $(document).on('input', '.ec-wh-custom', function () {
        $(this).closest('.ec-item-row').find('.ec-wh-value').val($(this).val());
    });

    $(document).on('change', '.ec-position-select', function () {
        $(this).closest('.ec-item-row').find('.ec-position-value').val($(this).val());
    });

    function ecCalcRow($row) {
        var day = parseInt($row.find('.ec-day').val()) || 0;
        var night = parseInt($row.find('.ec-night').val()) || 0;
        var total = day + night;
        var ppp = parseFloat($row.find('.ec-ppp').val()) || 0;
        $row.find('.ec-total').val(total);
        $row.find('.ec-ppm').val((total * ppp).toFixed(2));
        ecCalcSummary();
    }

    $(document).on('input', '.ec-day, .ec-night, .ec-ppp', function () {
        ecCalcRow($(this).closest('.ec-item-row'));
    });

    var EC_VAT_RATE = 7;

    function ecCalcSummary() {
        var subtotal = 0;
        $('.ec-ppm').each(function () {
            subtotal += parseFloat($(this).val()) || 0;
        });
        // ส่วนลดจากผู้บริหารหักก่อนคำนวณภาษี ตัวเลขจริงคำนวณอีกครั้งที่เซิร์ฟเวอร์ตอนบันทึก
        var discountType = @json((string) ($contract->discount_type ?? 'none'));
        var discountValue = @json((float) ($contract->discount_value ?? 0));
        var discount = discountType === 'percent' ? Math.round(subtotal * discountValue) / 100 : (discountType === 'fixed' ? Math.min(subtotal, discountValue) : 0);
        $('#ec_discount_display').text(ecFormatNumber(discount));
        subtotal = Math.round((subtotal - discount) * 100) / 100;
        var hasVat = $('#ec_vat_toggle').is(':checked');
        var vatRate = hasVat ? EC_VAT_RATE : 0;
        var vatAmt = Math.round(subtotal * (vatRate / 100) * 100) / 100;
        var grandTotal = Math.round((subtotal + vatAmt) * 100) / 100;

        $('#ec_subtotal_display').val(ecFormatNumber(subtotal));
        $('#ec_vat_display').val(ecFormatNumber(vatAmt));
        $('#ec_grand_total_display').val(ecFormatNumber(grandTotal));
        $('#ec_vat_rate_input').val(vatRate.toFixed(2));
        $('#ec_vat_label').text(hasVat ? vatRate + '%' : {!! json_encode(__('ไม่มี VAT')) !!});
        $('#ec_total_amount_thai').val(ecBahtText(grandTotal));
    }

    function ecFormatNumber(n) {
        return AnupolMoney.format(n);
    }

    function ecBahtText(number) {
        if (isNaN(number) || number === 0) return '';
        number = AnupolMoney.parse(AnupolMoney.format(number));
        var baht = Math.floor(number);
        var satang = Math.round((number - baht) * 100);
        var thaiNum = ['', 'หนึ่ง', 'สอง', 'สาม', 'สี่', 'ห้า', 'หก', 'เจ็ด', 'แปด', 'เก้า'];
        var thaiUnit = ['', 'สิบ', 'ร้อย', 'พัน', 'หมื่น', 'แสน'];

        function convertSection(n) {
            if (n === 0) return '';
            var s = '', str = ('000000' + n).slice(-6);
            for (var i = 0; i < 6; i++) {
                var d = parseInt(str[i]);
                if (d === 0) continue;
                var u = thaiUnit[5 - i];
                if (d === 1 && u === 'สิบ') { s += 'สิบ'; }
                else if (d === 2 && u === 'สิบ') { s += 'ยี่สิบ'; }
                else if (d === 1 && i === 5 && parseInt(str.substring(0, 5)) > 0) { s += 'เอ็ด'; }
                else { s += thaiNum[d] + u; }
            }
            return s;
        }

        var result = '';
        if (baht >= 1000000) {
            var m = Math.floor(baht / 1000000);
            result += convertSection(m) + 'ล้าน';
            baht = baht % 1000000;
        }
        result += convertSection(baht) + 'บาท';

        if (satang > 0) {
            result += convertSection(satang) + 'สตางค์';
        } else {
            result += 'ถ้วน';
        }
        return result;
    }

    $('#ec_vat_toggle').on('change', function () {
        ecCalcSummary();
    });

    $(function () {
        ecCalcSummary();
    });
</script>
@endpush
