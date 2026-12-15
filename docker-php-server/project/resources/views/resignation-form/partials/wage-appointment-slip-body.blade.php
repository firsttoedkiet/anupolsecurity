@php
    use App\Models\ResignationForm;
    $formDateParts = ResignationForm::buddhistDateParts($form->form_date);
    $resignParts = ResignationForm::buddhistDateParts($form->resign_effective_date);
    $apptParts = ResignationForm::buddhistDateParts($form->final_wage_appointment_date);
    $titleTh = $form->titlePrefixThai();
    $displayName = $titleTh === 'นาย' || $titleTh === 'นาง' || $titleTh === 'นางสาว' ? $form->full_name : $titleTh.$form->full_name;
    $sigSrc = function (?string $path) {
        if ($path === null || $path === '') {
            return null;
        }
        if (! \Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
            return null;
        }

        return \Illuminate\Support\Facades\Storage::disk('public')->url($path);
    };
    $financePhone = trim((string) ($form->wage_slip_finance_inquiry_phone ?? ''));
    if ($financePhone === '') {
        $financePhone = (string) config('resignation.finance_inquiry_phone', '');
    }
    $chk = static function (bool $on): string {
        return $on ? '&#10003;' : '&nbsp;';
    };
@endphp
<style>
    .was-slip { font-family: "Sarabun", "TH Sarabun New", sans-serif; color: #000; line-height: 1.65; font-size: 13px; }
    .was-title { text-align: center; font-weight: bold; margin-bottom: 14px; font-size: 15px; }
    .was-line { margin-bottom: 6px; display: flex; align-items: flex-end; flex-wrap: wrap; gap: 4px 0; }
    .was-fill {
        border-bottom: 1px dotted #000;
        padding: 0 4px;
        font-weight: 600;
        display: inline-block;
        min-height: 1.1em;
        color: #000;
        line-height: 1.15;
    }
    .was-copy-label { text-align: center; color: #c00; font-weight: 600; margin-bottom: 10px; font-size: 14px; }
    .was-divider { border: none; border-top: 2px dotted #888; margin: 18px 0; }
    .was-cb { width: 14px; height: 14px; border: 1px solid #000; display: inline-flex; align-items: center; justify-content: center; font-size: 12px; flex-shrink: 0; }
    .was-cb-row { display: flex; align-items: flex-start; gap: 8px; margin: 4px 0 4px 8px; }
    .was-sig { margin: 16px 0 8px; }
    .was-sig .was-inner { display: inline-block; text-align: center; }
    .was-sig .sig-img { max-height: 36px; max-width: 220px; display: block; margin: 0 auto; }
    .was-footer { margin-top: 12px; font-size: 12px; }
</style>

@foreach ([false, true] as $copyFinance)
    @if ($copyFinance)
        <hr class="was-divider">
        <div class="was-copy-label">{{ __('สำเนาฝ่ายการเงิน') }}</div>
    @endif
    <div class="was-slip">
        <div class="was-title">{{ __('ใบนัดรับเงินค่าแรงงวดสุดท้าย') }}</div>

        <div class="was-line" style="justify-content: flex-end;">
            <span>{{ __('วันที่') }}</span>
            <span class="was-fill" style="min-width: 48px;">{{ $formDateParts['day'] ?? '' }}</span>
            <span>{{ __('เดือน') }}</span>
            <span class="was-fill" style="min-width: 120px;">{{ $formDateParts['month'] ?? '' }}</span>
            <span>{{ __('พ.ศ.') }}</span>
            <span class="was-fill" style="min-width: 64px;">{{ $formDateParts['year'] ?? '' }}</span>
        </div>

        <div class="was-line">
            <span style="white-space: nowrap;">{{ __('นาย,นาง,นางสาว') }}</span>
            <span class="was-fill" style="flex: 1; min-width: 200px;">{{ $displayName }}</span>
        </div>
        <div class="was-line">
            <span style="white-space: nowrap;">{{ __('ตำแหน่ง') }}</span>
            <span class="was-fill" style="flex: 1; min-width: 200px;">{{ $form->position ?: '' }}</span>
        </div>
        <div class="was-line">
            <span style="white-space: nowrap;">{{ __('เบอร์โทร') }}</span>
            <span class="was-fill" style="flex: 1; min-width: 200px;">{{ $form->phone ?: '' }}</span>
        </div>

        <div class="was-line" style="margin-top: 10px;">
            <span style="white-space: nowrap;">{{ __('ครบกำหนดลาออกวันที่') }}</span>
            <span class="was-fill" style="flex: 1; min-width: 200px;">
                @if ($form->resign_effective_date)
                    {{ ($resignParts['day'] ?? '').' '.($resignParts['month'] ?? '').' '.($resignParts['year'] ?? '') }}
                @endif
            </span>
        </div>
        <div class="was-line">
            <span style="white-space: nowrap;">{{ __('นัดรับเงินงวดสุดท้ายวันที่') }}</span>
            <span class="was-fill" style="flex: 1; min-width: 160px;">
                @if ($form->final_wage_appointment_date)
                    {{ ($apptParts['day'] ?? '').' '.($apptParts['month'] ?? '').' '.($apptParts['year'] ?? '') }}
                @endif
            </span>
            <span style="white-space: nowrap;">{{ __('เวลา') }}</span>
            <span class="was-fill" style="min-width: 120px;">{{ $form->final_wage_appointment_time ?: '' }}</span>
        </div>

        <div style="margin-top: 12px; margin-bottom: 4px;">{{ __('ในการลาออกครั้งนี้พนักงานลาออกโดย') }}</div>
        <div class="was-cb-row">
            <span class="was-cb">{!! $chk($form->wage_slip_compliance === ResignationForm::WAGE_SLIP_COMPLIANT) !!}</span>
            <span>{{ __('ถูกต้องตามระเบียบ') }}</span>
        </div>
        <div class="was-cb-row">
            <span class="was-cb">{!! $chk($form->wage_slip_compliance === ResignationForm::WAGE_SLIP_VIOLATION) !!}</span>
            <span>{{ __('ผิดระเบียบและยินยอมให้ตัดเงินประกัน') }}</span>
        </div>

        <div class="was-sig" style="display: flex; justify-content: space-between; flex-wrap: wrap; gap: 16px;">
            <div class="was-inner">
                <div class="was-line" style="justify-content: center;">
                    <span>{{ __('ลงชื่อ') }}</span>
                    <span class="was-fill" style="min-width: 200px; position: relative; min-height: 32px;">
                        @if ($src = $sigSrc($form->applicant_signature))
                            <img src="{{ $src }}" class="sig-img" style="position: absolute; bottom: 0; left: 50%; transform: translateX(-50%);" alt="">
                        @endif
                    </span>
                    <span>{{ __('พนักงาน/ลาออก') }}</span>
                </div>
                <div>( <span class="was-fill" style="min-width: 200px; border-bottom: none;">{{ $form->full_name }}</span> )</div>
            </div>
            <div class="was-inner">
                <div class="was-line" style="justify-content: center;">
                    <span>{{ __('ลงชื่อ') }}</span>
                    <span class="was-fill" style="min-width: 200px; position: relative; min-height: 32px;">
                        @if ($src = $sigSrc($form->appointment_officer_signature))
                            <img src="{{ $src }}" class="sig-img" style="position: absolute; bottom: 0; left: 50%; transform: translateX(-50%);" alt="">
                        @endif
                    </span>
                    <span>{{ __('ผู้นัด') }}</span>
                </div>
                <div>( <span class="was-fill" style="min-width: 200px; border-bottom: none;">{{ $form->appointment_officer_name ?: '' }}</span> )</div>
            </div>
        </div>

        <div class="was-footer">
            {{ __('สอบถามข้อมูลรับเงินได้ที่ฝ่ายการเงิน โทรศัพท์') }}
            <span class="was-fill" style="min-width: 160px;">{{ $financePhone }}</span>
        </div>
    </div>
@endforeach
