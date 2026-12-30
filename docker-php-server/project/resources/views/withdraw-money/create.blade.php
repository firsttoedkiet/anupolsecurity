@extends('layouts.app')
@php
use Collective\Html\FormFacade as Form;
@endphp
@section('page-title')
    {{ __('เบิกเงิน') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('withdraw-money.index') }}">{{ __('เบิกเงิน') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('เบิกเงิน') }}</a>
        </li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('เบิกเงิน') }}</h5>
                </div>
                <div class="card-body">
                    {{ Form::open(['route' => 'withdraw-money.store', 'method' => 'POST', 'id' => 'withdraw-money-create-form', 'files' => true]) }}
                    @csrf
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="form-group">
                                {{ Form::label('withdrawal_type', __('ประเภทการเบิก'), ['class' => 'form-label']) }}
                                <select name="withdrawal_type" id="withdrawal_type" class="form-control withdraw-money-select2" required>
                                    <option value="normal">{{ __('เบิกเงิน') }}</option>
                                    <option value="cash">{{ __('เบิกเงินสด') }}</option>
                                    <option value="rent_withdraw">{{ __('เบิกค่าห้องเช่า') }}</option>
                                    <option value="fuel_withdraw">{{ __('เบิกค่าน้ำมัน') }}</option>
                                    @if (!empty($canCreateReserve))
                                        <option value="reserve_general">{{ __('สำรองเบิกเงินทั่วไป') }}</option>
                                        <option value="reserve_fuel">{{ __('สำรองเบิกเงินค่าน้ำมัน') }}</option>
                                    @endif
                                    @if (!in_array(\Auth::user()->type ?? '', ['security guard', 'security_guard']))
                                        <option value="non_security_guard">{{ __('เบิกเงิน ยกเว้น security guard') }}</option>
                                    @endif
                                </select>
                            </div>
                        </div>
                    </div>
                    <div id="wrap-work-tier" class="row mb-3">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="tier">{{ __('ระดับพนักงาน') }}</label>
                                <select name="tier" id="tier" class="form-control withdraw-money-select2" data-placeholder="{{ __('เลือกระดับพนักงาน') }}">
                                    <option value="">{{ __('เลือกระดับพนักงาน') }}</option>
                                    <option value="new">{{ __('พนักงานใหม่ (ช่วง 7 วันแรก · โควต้าตามระบบ)') }}</option>
                                    <option value="under_2_months">{{ __('เข้างานยังไม่ถึง 2 เดือน') }}</option>
                                    <option value="over_2_months">{{ __('เข้างาน 2 เดือนขึ้นไป') }}</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div id="rules-normal" class="alert alert-light border mb-3">
                        @if (!empty($isSecurityGuard))
                            <small class="text-muted d-block">{{ __('รปภ. เบิกเอง — ระดับพนักงานและจำนวนเงินถูกล็อกตามที่ระบบกำหนด') }}</small>
                        @elseif (!empty($isSelfWithdrawUser))
                            <small class="text-muted d-block">{{ __('เบิกเป็นตนเอง (เช่น Patrol) — ระบบแนะนำระดับและจำนวนเงินตามเพดา — แก้ระดับ/ยอดได้หากไม่ตรงเงื่อนไข') }}</small>
                        @else
                            <small class="text-muted d-block">{{ __('ระบบตรวจสอบตามวันเริ่มงานและประวัติการเบิก — ต้องเลือกระดับให้ตรงเงื่อนไข') }}</small>
                        @endif
                        <small class="text-muted d-block mt-2">{{ __('• พนักงานใหม่: ไม่เกิน 200 บาทต่อวัน / ไม่เกิน 7 ครั้งต่อสัปดาห์ (เมื่อครบ 7 วันแรกหรือครบ 7 ครั้งในช่วงนั้น → ใช้ระดับถัดไป)') }}</small>
                        <small class="text-muted d-block">{{ __('• ยังไม่ถึง 2 เดือน: เฉพาะวันจันทร์และพฤหัสบดี (เลือกเบิกล่วงหน้า เสาร์–อาทิตย์ก่อนจันทร์ / อังคาร–พุธก่อนพฤหัสได้ — ระบบบันทึกเป็นวันที่จ่ายจริง) / สัปดาห์ละไม่เกิน 1,000 บาท (จันทร์ 500 / พฤหัส 500)') }}</small>
                        <small class="text-muted d-block">{{ __('• 2 เดือนขึ้นไป: วันที่ 7 และ 22 (เบิกล่วงหน้า 5–6 และ 20–21 ได้ — ระบบบันทึกเป็นวันที่จ่ายจริง) / สัปดาห์ละไม่เกิน 1,000 บาท') }}</small>
                        <small class="text-muted d-block mt-2">{{ __('withdraw money hint join date ce') }}</small>
                    </div>
                    <div id="rules-cash" class="alert alert-secondary mb-3 d-none">
                        {{ __('เบิกเงินสด - กรอกจำนวนเงินที่ต้องการเบิก') }}
                    </div>
                    <div id="rules-rent" class="alert alert-secondary mb-3 d-none">
                        {{ __('เบิกค่าห้องเช่า — กรอกจำนวนเงินที่ต้องการเบิก และแนบหลักฐานการขอเบิก (PDF/JPG/PNG ไม่เกิน 5MB)') }}
                    </div>
                    <div id="rules-mts" class="alert alert-secondary mb-3 d-none">
                        {{ __('เงินเบิกเงินเดือน มทส. — กรอกจำนวนเงินที่ต้องการเบิก') }}
                    </div>
                    <div id="rules-fuel" class="alert alert-secondary mb-3 d-none">
                        {{ __('เบิกค่าน้ำมัน — กรอกจำนวนเงินที่ต้องการเบิก และแนบหลักฐานการขอเบิก (PDF/JPG/PNG ไม่เกิน 5MB)') }}
                    </div>
                    <div id="rules-non-guard" class="alert alert-light border mb-3 d-none">
                        <small class="text-muted d-block">{{ __('พนักงานออฟฟิต — ครั้งละ 2,000 บาท / ไม่เกิน 4 ครั้งต่อเดือน / วันเบิกเป็นวันจันทร์ (เลือกเสาร์หรืออาทิตย์ก่อนจันทร์ได้ — ระบบบันทึกเป็นวันจันทร์)') }}</small>
                    </div>
                    <div id="wrap-reserve-general" class="d-none">
                        @include('withdraw-money.partials.reserve-general-fields', ['banks' => $banks ?? [], 'reserveRequesters' => $reserveRequesters ?? []])
                    </div>
                    <div id="wrap-reserve-fuel" class="d-none">
                        @include('withdraw-money.partials.reserve-fuel-fields', ['banks' => $banks ?? [], 'reserveRequesters' => $reserveRequesters ?? []])
                    </div>
                    <div id="wrap-standard-withdraw">
                    <div class="row">
                        @if (empty($isSelfWithdrawUser))
                        <div class="col-md-6" id="wrap-guard-sg">
                            <div class="form-group">
                                {{ Form::label('guard_id_sg', __('พนักงาน (รปภ. / Patrol)'), ['class' => 'form-label']) }}
                                {!! Form::select('guard_id', $guards, null, ['class' => 'form-control withdraw-money-select2 guard-id-field', 'id' => 'guard_id_sg', 'required' => true, 'data-placeholder' => __('Select Guard')]) !!}
                            </div>
                        </div>
                        <div class="col-md-6 d-none" id="wrap-guard-staff">
                            <div class="form-group">
                                {{ Form::label('guard_id_staff', __('พนักงาน (ยกเว้น รปภ.)'), ['class' => 'form-label']) }}
                                {!! Form::select('guard_id', $staffNonGuard, null, ['class' => 'form-control withdraw-money-select2 guard-id-field', 'id' => 'guard_id_staff', 'disabled' => true, 'data-placeholder' => __('Select employee')]) !!}
                            </div>
                        </div>
                        @endif
                        <div class="col-md-6">
                            <div class="form-group" id="withdraw-date-field-wrap">
                                {{ Form::label('withdraw_date', __('วันที่เบิก'), ['class' => 'form-label']) }}
                                <input type="hidden" name="withdraw_date" id="withdraw_date_submit" value="{{ $todayYmd ?? date('Y-m-d') }}" required autocomplete="off" />
                                <input type="text" id="withdraw_date_calendar" class="form-control mb-2" value="" readonly placeholder="{{ __('แตะเพื่อเปิดปฏิทิน') }}" autocomplete="off" />
                                <small class="text-muted d-block" id="withdraw_date_hint"></small>
                            </div>
                        </div>
                        <div id="amount-field" class="col-md-6">
                            <div class="form-group">
                                {{ Form::label('amount', __('จำนวนเงิน (บาท)'), ['class' => 'form-label']) }}
                                {{ Form::number('amount', null, ['data-money-input' => '', 'class' => 'form-control', 'id' => 'withdraw_money_amount', 'step' => '0.01', 'min' => '0.01', 'placeholder' => __('ระบบเติมให้อัตโนมัติ — แก้ได้เมื่อเป็นยอดตามเพดา')]) }}
                                <small class="text-muted d-block mt-1" id="withdraw_money_amount_hint"></small>
                            </div>
                        </div>
                        <div class="col-md-6 d-none" id="wrap-rent-attachment">
                            <div class="form-group">
                                {{ Form::label('request_attachment', __('หลักฐานการขอเบิก'), ['class' => 'form-label']) }}
                                <input type="file" name="request_attachment" id="request_attachment" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                <small class="text-muted d-block mt-1">{{ __('รองรับ PDF, JPG, PNG — ไม่เกิน 5MB') }}</small>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-group">
                                {{ Form::label('notes', __('หมายเหตุ'), ['class' => 'form-label']) }}
                                {{ Form::textarea('notes', null, ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('หมายเหตุ (ถ้ามี)')]) }}
                            </div>
                        </div>
                    </div>
                    </div>{{-- /wrap-standard-withdraw --}}
                    <div class="mt-3">
                        <button type="submit" class="btn btn-secondary">
                            <i class="ti ti-send"></i> {{ __('ยืนยันเบิกเงิน') }}
                        </button>
                        <a href="{{ route('withdraw-money.index') }}" class="btn btn-outline-secondary">{{ __('ยกเลิก') }}</a>
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
@endsection

@push('css-page')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
<style>
.flatpickr-calendar.fp-withdraw-money {
    border-radius: 8px;
    box-shadow: 0 10px 28px rgba(0, 0, 0, .14);
}
.flatpickr-calendar.fp-withdraw-money .flatpickr-custom-footer {
    border-top: 1px solid #e9ecef;
    padding: .4rem .55rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #fafafa;
}
.flatpickr-calendar.fp-withdraw-money .flatpickr-day.selected,
.flatpickr-calendar.fp-withdraw-money .flatpickr-day.selected:hover {
    background: #0d6efd;
    border-color: #000;
    color: #fff;
}
.flatpickr-calendar.fp-withdraw-money .flatpickr-day.today {
    border-color: rgba(13, 110, 253, .55);
}
</style>
@endpush

@push('script-page')
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/th.js"></script>
<script>
    $(function() {
        var withdrawMoneyAllowedDatesUrl = "{{ route('withdraw-money.allowed-dates') }}";
        var withdrawMoneySelfGuardId = @json(!empty($isSelfWithdrawUser) ? (int) Auth::id() : null);
        var withdrawMoneyIsSecurityGuard = @json(!empty($isSecurityGuard));
        var withdrawMoneyTodayYmd = @json($todayYmd ?? date('Y-m-d'));
        var withdrawMoneyLastGuardForTier = withdrawMoneySelfGuardId ? parseInt(withdrawMoneySelfGuardId, 10) : null;

        var $form = $('#withdraw-money-create-form');
        var tierPlaceholder = $('#tier').data('placeholder') || '';
        var withdrawMoneyFlatpickrInstance = null;
        var withdrawMoneyFpFooterCfg = { enableDates: null };

        function destroyWithdrawMoneyFlatpickr() {
            if (withdrawMoneyFlatpickrInstance) {
                try {
                    withdrawMoneyFlatpickrInstance.destroy();
                } catch (e) {}
                withdrawMoneyFlatpickrInstance = null;
            }
        }

        function attachWithdrawFlatpickrFooter(inst) {
            var cal = inst.calendarContainer;
            if (!cal || cal.querySelector('.flatpickr-custom-footer')) {
                return;
            }
            cal.classList.add('fp-withdraw-money');
            var footer = document.createElement('div');
            footer.className = 'flatpickr-custom-footer';
            var btnClear = document.createElement('button');
            btnClear.type = 'button';
            btnClear.className = 'btn btn-link btn-sm text-secondary p-0';
            btnClear.textContent = '{{ __('ล้าง') }}';
            var btnToday = document.createElement('button');
            btnToday.type = 'button';
            btnToday.className = 'btn btn-link btn-sm text-primary p-0';
            btnToday.textContent = '{{ __('วันนี้') }}';
            footer.appendChild(btnClear);
            footer.appendChild(btnToday);
            cal.appendChild(footer);

            btnClear.addEventListener('click', function(e) {
                e.preventDefault();
                inst.clear();
                $('#withdraw_date_submit').val('');
            });
            btnToday.addEventListener('click', function(e) {
                e.preventDefault();
                var ymd = withdrawMoneyTodayYmd;
                var en = withdrawMoneyFpFooterCfg.enableDates;
                if (en && en.length) {
                    if (en.indexOf(ymd) === -1) {
                        ymd = en[0];
                    }
                }
                inst.setDate(ymd, true, 'Y-m-d');
            });
        }

        function buildThLocale() {
            var base = flatpickr.l10ns.th ? Object.assign({}, flatpickr.l10ns.th) : {};
            base.firstDayOfWeek = 1;
            return base;
        }

        function withdrawMoneyThaiMonthNames() {
            return ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
        }

        function withdrawMoneySyncFlatpickrAltThai(inst) {
            if (!inst || !inst.altInput) {
                return;
            }
            if (!inst.selectedDates.length) {
                inst.altInput.value = '';
                return;
            }
            var d = inst.selectedDates[0];
            var day = ('0' + d.getDate()).slice(-2);
            var months = withdrawMoneyThaiMonthNames();
            var m = months[d.getMonth()] || '';
            var be = d.getFullYear() + 543;
            inst.altInput.value = day + ' ' + m + ' ' + be;
        }

        function initWithdrawMoneyFlatpickr(opts) {
            destroyWithdrawMoneyFlatpickr();
            var el = document.getElementById('withdraw_date_calendar');
            if (!el || $(el).hasClass('d-none')) {
                return;
            }

            withdrawMoneyFpFooterCfg = {
                enableDates: opts.enableDates || null
            };

            var defaultYmd = opts.defaultDate || withdrawMoneyTodayYmd;
            var fpOpts = {
                dateFormat: 'Y-m-d',
                altInput: true,
                altInputClass: 'form-control mb-2',
                altFormat: 'Y-m-d',
                locale: buildThLocale(),
                allowInput: false,
                disableMobile: true,
                clickOpens: true,
                defaultDate: defaultYmd,
                onValueUpdate: function(selectedDates, dateStr, inst) {
                    $('#withdraw_date_submit').val(dateStr || '');
                    var d0 = selectedDates[0];
                    if (d0) {
                        setTimeout(function() {
                            withdrawMoneySyncFlatpickrAltThai(inst);
                        }, 0);
                    } else {
                        withdrawMoneySyncFlatpickrAltThai(inst);
                    }
                },
                onReady: function(selectedDates, dateStr, inst) {
                    attachWithdrawFlatpickrFooter(inst);
                    setTimeout(function() {
                        withdrawMoneySyncFlatpickrAltThai(inst);
                    }, 0);
                },
                onOpen: function(selectedDates, dateStr, inst) {
                    if (inst.calendarContainer) {
                        inst.calendarContainer.classList.add('fp-withdraw-money');
                    }
                    setTimeout(function() {
                        withdrawMoneySyncFlatpickrAltThai(inst);
                    }, 0);
                }
            };

            if (opts.enableDates && opts.enableDates.length) {
                var allowed = opts.enableDates.slice();
                fpOpts.enable = [
                    function(date) {
                        var ymd = date.getFullYear() + '-' +
                            String(date.getMonth() + 101).substring(1) + '-' +
                            String(date.getDate() + 100).substring(1);
                        return allowed.indexOf(ymd) !== -1;
                    }
                ];
            } else {
                fpOpts.minDate = withdrawMoneyTodayYmd;
            }

            withdrawMoneyFlatpickrInstance = flatpickr(el, fpOpts);
            $('#withdraw_date_submit').val(defaultYmd);
        }

        function getEffectiveGuardId() {
            if (withdrawMoneySelfGuardId) {
                return String(withdrawMoneySelfGuardId);
            }
            var type = $('#withdrawal_type').val();
            if (type === 'non_security_guard') {
                return $('#guard_id_staff').val() || '';
            }
            return $('#guard_id_sg').val() || '';
        }

        function syncWithdrawMoneyAmountFromResponse(res) {
            var wt = $('#withdrawal_type').val();
            var $inp = $('#withdraw_money_amount');
            var $hint = $('#withdraw_money_amount_hint');
            if (!$inp.length) {
                return;
            }
            if (wt === 'cash' || wt === 'rent_withdraw' || wt === 'mts_salary' || wt === 'fuel_withdraw') {
                $inp.val('').prop('readonly', false);
                if ($hint.length) {
                    $hint.text('{{ __('กรอกจำนวนเงินที่ต้องการเบิก') }}').removeClass('d-none');
                }
                return;
            }
            if (wt === 'non_security_guard') {
                var fix = res.suggested_amount != null ? res.suggested_amount : 2000;
                $inp.val(fix).prop('readonly', true);
                if ($hint.length) {
                    $hint.text('{{ __('ระบบกำหนดครั้งละ 2,000 บาท — ไม่ต้องแก้ไข') }}').removeClass('d-none');
                }
                return;
            }
            if (wt === 'normal') {
                if (res.suggested_amount != null && res.suggested_amount !== '') {
                    $inp.val(res.suggested_amount);
                } else {
                    $inp.val('');
                }
                if (withdrawMoneyIsSecurityGuard) {
                    $inp.prop('readonly', true);
                    if ($hint.length) {
                        $hint.text('{{ __('ระบบล็อกตามระดับที่ระบุ — ไม่ต้องแก้ไข') }}').removeClass('d-none');
                    }
                } else {
                    $inp.prop('readonly', false);
                    if ($hint.length) {
                        $hint.text('{{ __('ระบบเติมยอดตามเพดาต่อครั้งของระดับที่เลือก — แก้ได้หากเบิกไม่เต็มเพดา') }}').removeClass('d-none');
                    }
                }
            }
        }

        function refreshWithdrawDatePicker() {
            var wt = $('#withdrawal_type').val();
            if (isReserveWithdrawType(wt)) {
                return;
            }
            var gid = parseInt(getEffectiveGuardId(), 10) || 0;

            if (wt === 'normal') {
                if (gid > 0) {
                    if (withdrawMoneyLastGuardForTier !== null && gid !== withdrawMoneyLastGuardForTier) {
                        $('#tier').val('');
                    }
                    withdrawMoneyLastGuardForTier = gid;
                } else {
                    withdrawMoneyLastGuardForTier = null;
                }
            } else {
                withdrawMoneyLastGuardForTier = null;
            }

            var tier = $('#tier').val();
            $('#withdraw_date_hint').text('');
            destroyWithdrawMoneyFlatpickr();

            $.getJSON(withdrawMoneyAllowedDatesUrl, {
                withdrawal_type: wt,
                tier: tier,
                guard_id: gid
            }).done(function(res) {
                if (!res.success) {
                    return;
                }

                syncWithdrawMoneyAmountFromResponse(res);

                if (res.suggested_tier && wt === 'normal') {
                    var $tierEl = $('#tier');
                    if (withdrawMoneyIsSecurityGuard || !$tierEl.val()) {
                        $tierEl.val(res.suggested_tier);
                        if ($tierEl.hasClass('select2-hidden-accessible')) {
                            $tierEl.trigger('change.select2');
                        }
                    }
                }

                var dates = res.dates;
                var mode = res.mode;
                var $cal = $('#withdraw_date_calendar');

                if (mode === 'pick_guard') {
                    $cal.removeClass('d-none').prop('readonly', true).prop('disabled', false).attr('placeholder', '{{ __('เลือกวันที่') }}');
                    $('#withdraw_date_hint').text('{{ __('เลือกพนักงานก่อน แล้วจึงเลือกวันที่จากปฏิทิน') }}');
                    initWithdrawMoneyFlatpickr({ defaultDate: withdrawMoneyTodayYmd });
                    return;
                }

                if (mode === 'free') {
                    $cal.removeClass('d-none').prop('readonly', true).prop('disabled', false).attr('placeholder', '{{ __('เลือกวันที่') }}');
                    $('#withdraw_date_hint').text('{{ __('เลือกได้เฉพาะวันนี้เป็นต้นไป') }}');
                    initWithdrawMoneyFlatpickr({ defaultDate: withdrawMoneyTodayYmd });
                    return;
                }

                if (!dates.length) {
                    $cal.addClass('d-none').prop('disabled', true).val('');
                    $('#withdraw_date_submit').val('');
                    var noDateMsg = '{{ __('ไม่มีวันที่ในรายการ — แก้ระดับพนักงานหรือตรวจสอบวันเข้างานในระบบ') }}';
                    if (res.profile_hint) {
                        noDateMsg = res.profile_hint;
                    }
                    $('#withdraw_date_hint').text(noDateMsg);
                    return;
                }

                $cal.removeClass('d-none').prop('readonly', true).prop('disabled', false).attr('placeholder', '{{ __('เลือกวันที่') }}');
                $('#withdraw_date_hint').text('{{ __('เลือกได้เฉพาะวันที่กำหนด (วันที่ย้อนหลังไม่สามารถเลือกได้)') }}');
                initWithdrawMoneyFlatpickr({
                    enableDates: dates,
                    defaultDate: dates[0]
                });
            });
        }

        $(document).on('change', '#guard_id_sg, #guard_id_staff, #tier, #withdrawal_type', function() {
            refreshWithdrawDatePicker();
        });
        $(document).on('select2:select', '#guard_id_sg, #guard_id_staff, #tier, #withdrawal_type', function() {
            refreshWithdrawDatePicker();
        });

        function destroyWithdrawMoneySelect2() {
            $('#withdrawal_type, #tier, #guard_id_sg, #guard_id_staff').each(function() {
                var $el = $(this);
                if ($el.length && $el.hasClass('select2-hidden-accessible')) {
                    $el.select2('destroy');
                }
            });
            if (typeof destroyReserveRequesterSelect2 === 'function') {
                destroyReserveRequesterSelect2($form);
            }
        }

        function isReserveWithdrawType(type) {
            return type === 'reserve_general' || type === 'reserve_fuel';
        }

        function syncStandardWithdrawInputs(enabled) {
            var $wrap = $('#wrap-standard-withdraw');
            if (!$wrap.length) {
                return;
            }
            $wrap.find(':input').each(function() {
                var $el = $(this);
                if ($el.attr('id') === 'withdrawal_type') {
                    return;
                }
                if (!enabled) {
                    $el.prop('disabled', true).prop('required', false);
                    return;
                }
                $el.prop('disabled', false);
            });
        }

        /** ปิด validation ของฟิลด์สำรองที่ซ่อน (กัน browser error: not focusable) */
        function syncReserveFormInputs(activeType) {
            var $general = $('#wrap-reserve-general');
            var $fuel = $('#wrap-reserve-fuel');
            $general.add($fuel).find(':input').each(function() {
                $(this).prop('disabled', true).prop('required', false);
            });
            if (activeType === 'reserve_general') {
                $general.find(':input').prop('disabled', false);
                $general.find('[name="requester_user_id"], [name="reserve_date"]').prop('required', true);
            } else if (activeType === 'reserve_fuel') {
                $fuel.find(':input').prop('disabled', false);
                $fuel.find('[name="requester_user_id"], [name="reserve_date"]').prop('required', true);
            }
        }

        function applyToggleLogic() {
            var type = $('#withdrawal_type').val();
            if (isReserveWithdrawType(type)) {
                syncStandardWithdrawInputs(false);
                syncReserveFormInputs(type);
                $('#wrap-standard-withdraw').addClass('d-none');
                $('#wrap-reserve-general').toggleClass('d-none', type !== 'reserve_general');
                $('#wrap-reserve-fuel').toggleClass('d-none', type !== 'reserve_fuel');
                $('#wrap-work-tier, #rules-normal, #rules-cash, #rules-rent, #rules-mts, #rules-fuel, #rules-non-guard').addClass('d-none');
                $('#wrap-rent-attachment').addClass('d-none');
                $('#request_attachment').prop('required', false);
                $('#withdraw_date_submit').prop('required', false);
                $('#withdraw_money_amount').prop('required', false);
                $('#tier').prop('required', false).prop('disabled', true);
                $('.guard-id-field').prop('required', false);
                destroyWithdrawMoneyFlatpickr();
                return;
            }
            syncReserveFormInputs(null);
            syncStandardWithdrawInputs(true);
            $('#wrap-standard-withdraw').removeClass('d-none');
            $('#wrap-reserve-general, #wrap-reserve-fuel').addClass('d-none');
            if (type === 'cash') {
                $('#wrap-work-tier').addClass('d-none');
                $('#tier').prop('required', false).prop('disabled', true).val('');
                $('#rules-normal').addClass('d-none');
                $('#rules-non-guard').addClass('d-none');
                $('#rules-cash').removeClass('d-none');
                $('#rules-rent, #rules-mts, #rules-fuel').addClass('d-none');
                $('#wrap-rent-attachment').addClass('d-none');
                $('#request_attachment').prop('required', false).val('');
                $('#amount-field').removeClass('d-none');
                $('#amount-field input').prop('required', true).val('').prop('readonly', false);
                $('#withdraw_money_amount_hint').text('{{ __('กรอกจำนวนเงินที่ต้องการเบิก') }}').removeClass('d-none');
            } else if (type === 'rent_withdraw') {
                $('#wrap-work-tier').addClass('d-none');
                $('#tier').prop('required', false).prop('disabled', true).val('');
                $('#rules-normal').addClass('d-none');
                $('#rules-non-guard').addClass('d-none');
                $('#rules-cash, #rules-mts, #rules-fuel').addClass('d-none');
                $('#rules-rent').removeClass('d-none');
                $('#wrap-rent-attachment').removeClass('d-none');
                $('#request_attachment').prop('required', true);
                $('#amount-field').removeClass('d-none');
                $('#amount-field input').prop('required', true).val('').prop('readonly', false);
                $('#withdraw_money_amount_hint').text('{{ __('กรอกจำนวนเงินที่ต้องการเบิก') }}').removeClass('d-none');
            } else if (type === 'mts_salary') {
                $('#wrap-work-tier').addClass('d-none');
                $('#tier').prop('required', false).prop('disabled', true).val('');
                $('#rules-normal').addClass('d-none');
                $('#rules-non-guard').addClass('d-none');
                $('#rules-cash, #rules-rent, #rules-fuel').addClass('d-none');
                $('#wrap-rent-attachment').addClass('d-none');
                $('#request_attachment').prop('required', false).val('');
                $('#rules-mts').removeClass('d-none');
                $('#amount-field').removeClass('d-none');
                $('#amount-field input').prop('required', true).val('').prop('readonly', false);
                $('#withdraw_money_amount_hint').text('{{ __('กรอกจำนวนเงินที่ต้องการเบิก') }}').removeClass('d-none');
            } else if (type === 'fuel_withdraw') {
                $('#wrap-work-tier').addClass('d-none');
                $('#tier').prop('required', false).prop('disabled', true).val('');
                $('#rules-normal').addClass('d-none');
                $('#rules-non-guard').addClass('d-none');
                $('#rules-cash, #rules-rent, #rules-mts').addClass('d-none');
                $('#wrap-rent-attachment').removeClass('d-none');
                $('#request_attachment').prop('required', true);
                $('#rules-fuel').removeClass('d-none');
                $('#amount-field').removeClass('d-none');
                $('#amount-field input').prop('required', true).val('').prop('readonly', false);
                $('#withdraw_money_amount_hint').text('{{ __('กรอกจำนวนเงินที่ต้องการเบิก') }}').removeClass('d-none');
            } else if (type === 'non_security_guard') {
                $('#wrap-work-tier').addClass('d-none');
                $('#tier').prop('required', false).prop('disabled', true).val('');
                $('#rules-normal').addClass('d-none');
                $('#rules-cash, #rules-rent, #rules-mts, #rules-fuel').addClass('d-none');
                $('#wrap-rent-attachment').addClass('d-none');
                $('#request_attachment').prop('required', false).val('');
                $('#rules-non-guard').removeClass('d-none');
                $('#amount-field').removeClass('d-none');
                $('#amount-field input').prop('required', true).val('2000').prop('readonly', true);
                $('#withdraw_money_amount_hint').text('{{ __('ระบบกำหนดครั้งละ 2,000 บาท — ไม่ต้องแก้ไข') }}').removeClass('d-none');
            } else {
                $('#wrap-work-tier').removeClass('d-none');
                $('#tier').prop('required', true).prop('disabled', withdrawMoneyIsSecurityGuard);
                $('#rules-normal').removeClass('d-none');
                $('#rules-cash, #rules-rent, #rules-mts, #rules-fuel').addClass('d-none');
                $('#wrap-rent-attachment').addClass('d-none');
                $('#request_attachment').prop('required', false).val('');
                $('#rules-non-guard').addClass('d-none');
                $('#amount-field').removeClass('d-none');
                $('#amount-field input').prop('required', true).val('');
                if (withdrawMoneyIsSecurityGuard) {
                    $('#withdraw_money_amount').prop('readonly', true);
                    $('#withdraw_money_amount_hint').text('{{ __('ระบบล็อกตามระดับที่ระบุ — ไม่ต้องแก้ไข') }}').removeClass('d-none');
                } else {
                    $('#withdraw_money_amount').prop('readonly', false);
                    $('#withdraw_money_amount_hint').text('{{ __('ระบบเติมยอดตามเพดาต่อครั้งของระดับที่เลือก — แก้ได้หากเบิกไม่เต็มเพดา') }}').removeClass('d-none');
                }
            }
            if ($('#wrap-guard-sg').length && $('#wrap-guard-staff').length) {
                if (type === 'non_security_guard') {
                    $('#wrap-guard-sg').addClass('d-none');
                    $('#guard_id_sg').prop('disabled', true).removeAttr('name');
                    $('#wrap-guard-staff').removeClass('d-none');
                    $('#guard_id_staff').prop('disabled', false).attr('name', 'guard_id').prop('required', true);
                } else {
                    $('#wrap-guard-staff').addClass('d-none');
                    $('#guard_id_staff').prop('disabled', true).removeAttr('name').prop('required', false);
                    $('#wrap-guard-sg').removeClass('d-none');
                    $('#guard_id_sg').prop('disabled', false).attr('name', 'guard_id').prop('required', true);
                }
            }
        }

        function initWithdrawMoneySelect2() {
            if (!$.fn.select2 || !$form.length) {
                return;
            }
            var dropdownParent = $form;

            function bindSmall($el) {
                if (!$el.length || $el.prop('disabled') || $el.closest('.d-none').length) {
                    return;
                }
                $el.select2({
                    width: '100%',
                    dropdownParent: dropdownParent,
                    minimumResultsForSearch: Infinity,
                });
            }

            function bindSearchable($el) {
                if (!$el.length || $el.prop('disabled') || $el.closest('.d-none').length) {
                    return;
                }
                var ph = $el.data('placeholder') || '';
                $el.select2({
                    width: '100%',
                    dropdownParent: dropdownParent,
                    placeholder: ph || undefined,
                    allowClear: !!ph,
                });
            }

            bindSmall($('#withdrawal_type'));

            var $tier = $('#tier');
            if ($tier.length && !$tier.prop('disabled') && !$tier.closest('#wrap-work-tier').hasClass('d-none')) {
                $tier.select2({
                    width: '100%',
                    dropdownParent: dropdownParent,
                    minimumResultsForSearch: Infinity,
                    placeholder: tierPlaceholder ? { id: '', text: tierPlaceholder } : undefined,
                    allowClear: true,
                });
            }

            bindSearchable($('#guard_id_sg'));
            bindSearchable($('#guard_id_staff'));

            var wt = $('#withdrawal_type').val();
            if (isReserveWithdrawType(wt) && typeof initReserveRequesterSelect2 === 'function') {
                initReserveRequesterSelect2({ scope: $form, dropdownParent: dropdownParent });
            }
        }

        function refreshWithdrawMoneyForm() {
            destroyWithdrawMoneySelect2();
            applyToggleLogic();
            initWithdrawMoneySelect2();
            refreshWithdrawDatePicker();
        }

        applyToggleLogic();
        initWithdrawMoneySelect2();
        refreshWithdrawDatePicker();

        $('#withdrawal_type').on('change.withdrawMoneyS2', function() {
            refreshWithdrawMoneyForm();
        });

        $form.on('submit', function() {
            var wt = $('#withdrawal_type').val();
            if (isReserveWithdrawType(wt)) {
                syncStandardWithdrawInputs(false);
                syncReserveFormInputs(wt);
                $('#withdraw_date_submit').prop('required', false);
                $('#withdraw_money_amount').prop('required', false);
                $('#tier').prop('disabled', false).prop('required', false);
                $('.guard-id-field').prop('required', false);
                return;
            }
            syncReserveFormInputs(null);
            syncStandardWithdrawInputs(true);
            if (withdrawMoneyIsSecurityGuard) {
                $('#tier').prop('disabled', false);
            }
        });

        $(document).on('input', '.bank-account-input', function() {
            var v = $(this).val().replace(/\D/g, '');
            if (v.length > 3) v = v.substr(0, 3) + '-' + v.substr(3);
            if (v.length > 11) v = v.substr(0, 11);
            $(this).val(v);
        });

        function initRmGeneralItemsTable() {
            var tbody = $('.rm-general-items-tbody');
            function renumber() {
                tbody.find('.item-row').each(function(i) {
                    $(this).find('.item-no').text(i + 1);
                });
            }
            $(document).off('click.rmGeneralAdd').on('click.rmGeneralAdd', '.rm-general-item-add', function() {
                var row = tbody.find('.item-row').first().clone();
                row.find('input').val('');
                row.appendTo(tbody);
                renumber();
            });
            $(document).off('click.rmGeneralRemove').on('click.rmGeneralRemove', '.rm-general-item-remove', function() {
                if (tbody.find('.item-row').length > 1) {
                    $(this).closest('.item-row').remove();
                    renumber();
                }
            });
        }

        function initRmFuelItemsTable() {
            var tbody = $('.rm-fuel-items-tbody');
            function renumber() {
                tbody.find('.item-row').each(function(i) {
                    $(this).find('.item-no').text(i + 1);
                    $(this).find('input[type="file"]').attr('name', 'item_odometer_photo[' + i + ']');
                });
            }
            $(document).off('click.rmFuelAdd').on('click.rmFuelAdd', '.rm-fuel-item-add', function() {
                var row = tbody.find('.item-row').first().clone();
                row.find('input').val('');
                row.find('input[type="file"]').val('');
                row.appendTo(tbody);
                renumber();
            });
            $(document).off('click.rmFuelRemove').on('click.rmFuelRemove', '.rm-fuel-item-remove', function() {
                if (tbody.find('.item-row').length > 1) {
                    $(this).closest('.item-row').remove();
                    renumber();
                }
            });
        }

        initRmGeneralItemsTable();
        initRmFuelItemsTable();
    });
</script>
@endpush
