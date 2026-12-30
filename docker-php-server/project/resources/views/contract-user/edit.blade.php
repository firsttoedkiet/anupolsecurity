@extends('layouts.app')
@section('page-title')
    {{ __('แก้ไขหนังสือสัญญาจ้างพนักงาน') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('contract-user.index') }}">{{ __('หนังสือสัญญาจ้างพนักงาน') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Edit') }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('แก้ไขหนังสือสัญญาจ้างพนักงาน') }}</h5>
                </div>
                <div class="card-body">
                    {{ Form::model($contractUser, ['route' => ['contract-user.update', encrypt($contractUser->id)], 'method' => 'PUT', 'files' => true, 'id' => 'contract-user-form']) }}
                    <div class="row">
                        <div class="form-group col-md-6">
                            {{ Form::label('contract_number', __('Document Number'), ['class' => 'form-label']) }}
                            {{ Form::text('contract_number', null, ['class' => 'form-control', 'readonly' => 'readonly']) }}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('title_prefix', __('Title Prefix'), ['class' => 'form-label']) }}
                            {{ Form::select('title_prefix', \App\Models\ContractUser::TITLE_PREFIXES, null, ['class' => 'form-control', 'required' => 'required']) }}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('user_id', __('Full Name'), ['class' => 'form-label']) }}
                            {!! Form::select('user_id', $users, null, ['class' => 'form-control hidesearch', 'required' => 'required']) !!}
                        </div>
                        <div class="form-group col-md-12">
                            {{ Form::label('position_type', __('Position'), ['class' => 'form-label']) }}
                            <div class="d-flex flex-wrap gap-3">
                                @foreach (\App\Models\ContractUser::POSITION_TYPES as $key => $label)
                                    <div class="form-check">
                                        {{ Form::radio('position_type', $key, $contractUser->position_type === $key, ['class' => 'form-check-input position-radio', 'id' => 'pos_' . $key]) }}
                                        <label class="form-check-label" for="pos_{{ $key }}">{{ $label }}</label>
                                    </div>
                                @endforeach
                            </div>
                            <div id="position_other_wrap" class="mt-2" style="display:{{ $contractUser->position_type === 'other' ? 'block' : 'none' }}">
                                {{ Form::text('position_other', null, ['class' => 'form-control', 'placeholder' => __('Specify position')]) }}
                            </div>
                        </div>
                        <div class="form-group col-md-12">
                            {{ Form::label('unit_name', __('Assigned Unit'), ['class' => 'form-label']) }}
                            {{ Form::text('unit_name', null, ['class' => 'form-control', 'placeholder' => __('Assigned Unit')]) }}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('start_date', __('Start Date'), ['class' => 'form-label']) }}
                            {{ Form::date('start_date', $contractUser->start_date?->format('Y-m-d'), ['class' => 'form-control', 'required' => 'required']) }}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('end_date', __('End Date'), ['class' => 'form-label']) }}
                            {{ Form::date('end_date', $contractUser->end_date?->format('Y-m-d'), ['class' => 'form-control', 'required' => 'required']) }}
                        </div>
                        <div class="form-group col-md-12">
                            <div class="d-flex align-items-center gap-2">
                                <span>{{ __('Contract Duration') }}</span>
                                @php $d = $contractUser->duration; @endphp
                                <span id="duration_display">{{ $d['years'] }} ปี {{ $d['months'] }} เดือน {{ $d['days'] }} วัน</span>
                                <span>({{ __('Auto calculated') }})</span>
                            </div>
                        </div>
                        <div class="form-group col-md-12">
                            {{ Form::label('hourly_rate', __('Hourly Rate (Baht/8hrs)'), ['class' => 'form-label']) }}
                            {{ Form::number('hourly_rate', null, ['data-money-input' => '', 'class' => 'form-control', 'step' => '0.01', 'min' => '0', 'required' => 'required', 'placeholder' => '0']) }}
                            <small class="text-muted" id="hourly_rate_text">{{ __('Amount in Words') }}: {{ bahtText($contractUser->hourly_rate ?? 0) }}</small>
                        </div>
                        <div class="form-group col-md-12">
                            {{ Form::label('signed_attachment', __('Signed Contract Attachment'), ['class' => 'form-label']) }}
                            <small class="d-block text-muted mb-1">{{ __('Optional: upload a scan/PDF instead of using auto-generated PDF from signatures below') }}</small>
                            {{ Form::file('signed_attachment', ['class' => 'form-control', 'accept' => 'application/pdf,image/*']) }}
                            @if($contractUser->signed_attachment)
                                <div class="mt-2">
                                    <a href="{{ asset('storage/' . $contractUser->signed_attachment) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                                        <i class="ti ti-file"></i> {{ __('View attached document') }}
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="card mt-3">
                        <div class="card-header"><h5>{{ __('ลายเซ็นในเอกสาร') }}</h5></div>
                        <div class="card-body">
                            <p class="text-muted small mb-3">{{ __('ลงลายเซ็นในช่องด้านล่าง — หลังบันทึก หากมีลายเซ็น ระบบจะสร้างไฟล์ PDF แนบอัตโนมัติ (ยกเว้นเมื่ออัปโหลดไฟล์ด้านบนในรอบเดียวกัน)') }}</p>
                            <div class="row">
                                <div class="form-group col-md-6">
                                    <label class="form-label">{{ __('พนักงาน / ลูกจ้าง') }}</label>
                                    @include('contract-user.partials.employee-signature-field', [
                                        'employeeSignaturePath' => $employeeSignaturePath ?? $contractUser->employee_signature,
                                        'contractUserId' => $contractUser->id,
                                        'contractStoredSignature' => $contractUser->employee_signature,
                                    ])
                                </div>
                                <div class="form-group col-md-6">
                                    {{ Form::label('employer_signer_name', __('นายจ้าง / ตัวแทนจ้าง (ชื่อในวงเล็บ)'), ['class' => 'form-label']) }}
                                    {{ Form::text('employer_signer_name', null, ['class' => 'form-control']) }}
                                    @include('partials.signature-pad-inline', ['roleKey' => 'employer', 'existingPath' => $contractUser->employer_signature])
                                </div>
                                <div class="form-group col-md-6">
                                    {{ Form::label('witness1_name', __('พยาน (ชื่อในวงเล็บ) — คนที่ 1'), ['class' => 'form-label']) }}
                                    {{ Form::text('witness1_name', null, ['class' => 'form-control']) }}
                                    @include('partials.signature-pad-inline', ['roleKey' => 'witness1', 'existingPath' => $contractUser->witness1_signature])
                                </div>
                                <div class="form-group col-md-6">
                                    {{ Form::label('witness2_name', __('พยาน (ชื่อในวงเล็บ) — คนที่ 2'), ['class' => 'form-label']) }}
                                    {{ Form::text('witness2_name', null, ['class' => 'form-control']) }}
                                    @include('partials.signature-pad-inline', ['roleKey' => 'witness2', 'existingPath' => $contractUser->witness2_signature])
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-3">
                        <a href="{{ route('contract-user.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                        {{ Form::submit(__('Update'), ['class' => 'btn btn-secondary btn-rounded']) }}
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>

    @push('script-page')
    <script>
        document.querySelectorAll('.position-radio').forEach(function(radio) {
            radio.addEventListener('change', function() {
                document.getElementById('position_other_wrap').style.display =
                    this.value === 'other' ? 'block' : 'none';
            });
        });

        function calcDuration() {
            var start = document.querySelector('input[name="start_date"]').value;
            var end = document.querySelector('input[name="end_date"]').value;
            if (!start || !end) return;
            var d1 = new Date(start);
            var d2 = new Date(end);
            var years = d2.getFullYear() - d1.getFullYear();
            var months = d2.getMonth() - d1.getMonth();
            var days = d2.getDate() - d1.getDate();
            if (days < 0) { months--; days += new Date(d2.getFullYear(), d2.getMonth(), 0).getDate(); }
            if (months < 0) { years--; months += 12; }
            document.getElementById('duration_display').textContent =
                years + ' ปี ' + months + ' เดือน ' + days + ' วัน';
        }
        document.querySelector('input[name="start_date"]').addEventListener('change', calcDuration);
        document.querySelector('input[name="end_date"]').addEventListener('change', calcDuration);

        function updateBahtText(n) {
            if (n < 0 || isNaN(n)) {
                document.getElementById('hourly_rate_text').textContent = 'จำนวนเงินเป็นตัวอักษร: -';
                return;
            }
            n = Math.floor(n);
            var th = ['','หนึ่ง','สอง','สาม','สี่','ห้า','หก','เจ็ด','แปด','เก้า'];
            var u = ['','สิบ','ร้อย','พัน','หมื่น','แสน'];
            function conv(s) {
                var r = '';
                for (var i = 0; i < s.length; i++) {
                    var d = parseInt(s[i]);
                    if (d === 0) continue;
                    var un = u[s.length - i - 1];
                    if (d === 1 && un === 'สิบ') r += 'สิบ';
                    else if (d === 2 && un === 'สิบ') r += 'ยี่สิบ';
                    else if (d === 1 && un === '' && s.length > 1 && parseInt(s.substr(0,s.length-1)) > 0) r += 'เอ็ด';
                    else r += th[d] + un;
                }
                return r;
            }
            var res = '';
            if (n >= 1000000) {
                res += conv(String(Math.floor(n/1000000))) + 'ล้าน';
                n = n % 1000000;
            }
            if (n > 0) res += conv(String(n).padStart(6,'0'));
            document.getElementById('hourly_rate_text').textContent = 'จำนวนเงินเป็นตัวอักษร: ' + (res || 'ศูนย์') + 'บาทถ้วน';
        }
        document.querySelector('input[name="hourly_rate"]').addEventListener('input', function() {
            updateBahtText(parseFloat(this.value) || 0);
        });
    </script>
    @endpush
@endsection
