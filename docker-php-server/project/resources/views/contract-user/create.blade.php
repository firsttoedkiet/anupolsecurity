@extends('layouts.app')
@section('page-title')
    {{ __('สร้างหนังสือสัญญาจ้างพนักงาน') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('contract-user.index') }}">{{ __('หนังสือสัญญาจ้างพนักงาน') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Create') }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('สร้างหนังสือสัญญาจ้างพนักงาน') }}</h5>
                </div>
                <div class="card-body">
                    {{ Form::open(['route' => 'contract-user.store', 'method' => 'POST', 'id' => 'contract-user-form']) }}
                    <div class="row">
                        <div class="form-group col-md-6">
                            {{ Form::label('contract_number', __('Document Number'), ['class' => 'form-label']) }}
                            {{ Form::text('contract_number', $contractNumber ?? '', ['class' => 'form-control', 'readonly' => 'readonly']) }}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('title_prefix', __('Title Prefix'), ['class' => 'form-label']) }}
                            {{ Form::select('title_prefix', \App\Models\ContractUser::TITLE_PREFIXES, old('title_prefix'), ['class' => 'form-control', 'required' => 'required']) }}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('user_id', __('Full Name'), ['class' => 'form-label']) }}
                            {!! Form::select('user_id', $users, old('user_id'), ['class' => 'form-control hidesearch', 'required' => 'required']) !!}
                        </div>
                        <div class="form-group col-md-12">
                            {{ Form::label('position_type', __('Position'), ['class' => 'form-label']) }}
                            <div class="d-flex flex-wrap gap-3">
                                @foreach (\App\Models\ContractUser::POSITION_TYPES as $key => $label)
                                    <div class="form-check">
                                        {{ Form::radio('position_type', $key, old('position_type', 'security_guard') === $key, ['class' => 'form-check-input position-radio', 'id' => 'pos_' . $key]) }}
                                        <label class="form-check-label" for="pos_{{ $key }}">{{ $label }}</label>
                                    </div>
                                @endforeach
                            </div>
                            <div id="position_other_wrap" class="mt-2" style="display:{{ old('position_type') === 'other' ? 'block' : 'none' }}">
                                {{ Form::text('position_other', old('position_other'), ['class' => 'form-control', 'placeholder' => __('Specify position')]) }}
                            </div>
                        </div>
                        <div class="form-group col-md-12">
                            {{ Form::label('unit_name', __('Assigned Unit'), ['class' => 'form-label']) }}
                            {{ Form::text('unit_name', old('unit_name'), ['class' => 'form-control', 'placeholder' => __('Assigned Unit')]) }}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('start_date', __('Start Date'), ['class' => 'form-label']) }}
                            {{ Form::date('start_date', old('start_date'), ['class' => 'form-control', 'required' => 'required']) }}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('end_date', __('End Date'), ['class' => 'form-label']) }}
                            {{ Form::date('end_date', old('end_date'), ['class' => 'form-control', 'required' => 'required']) }}
                        </div>
                        <div class="form-group col-md-12">
                            <div class="d-flex align-items-center gap-2">
                                <span>{{ __('Contract Duration') }}</span>
                                <span id="duration_display" class="text-muted">-</span>
                                <span>({{ __('Auto calculated') }})</span>
                            </div>
                        </div>
                        <div class="form-group col-md-12">
                            {{ Form::label('hourly_rate', __('Hourly Rate (Baht/8hrs)'), ['class' => 'form-label']) }}
                            {{ Form::number('hourly_rate', old('hourly_rate'), ['data-money-input' => '', 'class' => 'form-control', 'step' => '0.01', 'min' => '0', 'required' => 'required', 'placeholder' => '0']) }}
                            <small class="text-muted" id="hourly_rate_text">{{ __('Amount in Words') }}: -</small>
                        </div>
                    </div>

                    <div class="card mt-3">
                        <div class="card-header"><h5>{{ __('ลายเซ็นในเอกสาร') }}</h5></div>
                        <div class="card-body">
                            <p class="text-muted small mb-3">{{ __('ลงลายเซ็นในช่องด้านล่าง — หลังบันทึก หากมีลายเซ็น ระบบจะสร้างไฟล์ PDF แนบอัตโนมัติ') }}</p>
                            <div class="row">
                                <div class="form-group col-md-6">
                                    <label class="form-label">{{ __('พนักงาน / ลูกจ้าง') }}</label>
                                    @include('contract-user.partials.employee-signature-field', [
                                        'employeeSignaturePath' => $employeeSignaturePath ?? null,
                                        'showSelectNameHint' => true,
                                    ])
                                </div>
                                <div class="form-group col-md-6">
                                    {{ Form::label('employer_signer_name', __('นายจ้าง / ตัวแทนจ้าง (ชื่อในวงเล็บ)'), ['class' => 'form-label']) }}
                                    {{ Form::text('employer_signer_name', old('employer_signer_name'), ['class' => 'form-control']) }}
                                    @include('partials.signature-pad-inline', ['roleKey' => 'employer', 'existingPath' => null])
                                </div>
                                <div class="form-group col-md-6">
                                    {{ Form::label('witness1_name', __('พยาน (ชื่อในวงเล็บ) — คนที่ 1'), ['class' => 'form-label']) }}
                                    {{ Form::text('witness1_name', old('witness1_name'), ['class' => 'form-control']) }}
                                    @include('partials.signature-pad-inline', ['roleKey' => 'witness1', 'existingPath' => null])
                                </div>
                                <div class="form-group col-md-6">
                                    {{ Form::label('witness2_name', __('พยาน (ชื่อในวงเล็บ) — คนที่ 2'), ['class' => 'form-label']) }}
                                    {{ Form::text('witness2_name', old('witness2_name'), ['class' => 'form-control']) }}
                                    @include('partials.signature-pad-inline', ['roleKey' => 'witness2', 'existingPath' => null])
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3">
                        <a href="{{ route('contract-user.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                        {{ Form::submit(__('Create'), ['class' => 'btn btn-secondary btn-rounded']) }}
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
        if (document.querySelector('input[name="position_type"]:checked')?.value === 'other') {
            document.getElementById('position_other_wrap').style.display = 'block';
        }

        function calcDuration() {
            var start = document.querySelector('input[name="start_date"]').value;
            var end = document.querySelector('input[name="end_date"]').value;
            if (!start || !end) {
                document.getElementById('duration_display').textContent = '-';
                return;
            }
            var d1 = new Date(start);
            var d2 = new Date(end);
            var years = d2.getFullYear() - d1.getFullYear();
            var months = d2.getMonth() - d1.getMonth();
            var days = d2.getDate() - d1.getDate();
            if (days < 0) {
                months--;
                var lastDay = new Date(d2.getFullYear(), d2.getMonth(), 0);
                days += lastDay.getDate();
            }
            if (months < 0) {
                years--;
                months += 12;
            }
            document.getElementById('duration_display').textContent =
                years + ' ปี ' + months + ' เดือน ' + days + ' วัน';
        }

        document.querySelector('input[name="start_date"]').addEventListener('change', calcDuration);
        document.querySelector('input[name="end_date"]').addEventListener('change', calcDuration);

        function bahtText(n) {
            if (!n || isNaN(n)) return '';
            n = Math.floor(parseFloat(n));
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
            return (res || 'ศูนย์') + 'บาทถ้วน';
        }
        document.querySelector('input[name="hourly_rate"]').addEventListener('input', function() {
            var t = bahtText(this.value);
            document.getElementById('hourly_rate_text').textContent = '{{ __("Amount in Words") }}: ' + (t || '-');
        });
    </script>
    @endpush
@endsection
