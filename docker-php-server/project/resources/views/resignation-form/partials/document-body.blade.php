@php
    use App\Models\ResignationForm;
    $formDateParts = ResignationForm::buddhistDateParts($form->form_date);
    $resignParts = ResignationForm::buddhistDateParts($form->resign_effective_date);
    $hrStartParts = ResignationForm::buddhistDateParts($form->hr_work_start_date);
    $titleTh = $form->titlePrefixThai();
@endphp
@include('partials.standard-print-styles')
<style>
    .paper-form {
        color: #000;
        line-height: 1.31;
        font-size: 14pt; 
    }
    .resignation-doc.anupol-doc { font-size: 14pt; line-height: 1.2; }
    .resignation-doc { position: relative; padding: 10px 40px; }
    .rd-date-line { margin-bottom: 15px; }
    .rd-title {
        text-align: center;
        font-weight: bold;
        margin-bottom: 15px;
        font-size: 16pt;
    }
    .rd-line { margin-bottom: 5px; }
    .rd-para { margin-top: 0; margin-bottom: 5px; text-align: justify; }
    .rd-indent { padding-left: 60px; }
    .rd-fill {
        border-bottom: 1px dotted #000;
        padding: 0 4px;
        font-weight: 600;
        display: inline-block;
        text-align: center;
        color: #000;
        line-height: 1.1;
    }
    .text-center { text-align: center; }
    .rd-mt { margin-top: 10px; }
    .rd-ol { margin-bottom: 10px; list-style-type: none; padding-left: 60px; }
    .rd-ol li { margin-bottom: 2px; }
    .rd-close { margin: 12px 0 10px; padding-left: 60px; }
    .rd-sig-block { margin: 12px 0 15px; text-align: center; }
    .rd-grid { width: 100%; border-collapse: collapse; margin-top: 10px; table-layout: fixed; }
    .rd-cell {
        width: 50%;
        border: 1px solid #000;
        vertical-align: top;
        padding: 6px 12px;
        font-size: 11pt;
        line-height: 1.1;
        position: relative;
    }
    .rd-cell-title { font-weight: bold; margin-bottom: 4px; }
    .sig-img {
        max-height: 36px;
        max-width: 100%;
        display: block;
        margin: 0 auto;
    }
    .sig-box {
        min-height: 38px;
        margin-bottom: 2px;
        display: flex;
        align-items: flex-end;
        justify-content: center;
    }
    @media print {
        .paper-form {
            font-size: 13pt;
            line-height: 1.12;
        }
        .resignation-doc {
            padding: 0 10px;
        }
        .rd-title {
            font-size: 15pt;
            margin-bottom: 10px;
        }
        .rd-date-line {
            margin-bottom: 10px;
        }
        .rd-close {
            margin: 8px 0 6px;
        }
        .rd-sig-block {
            margin: 8px 0 10px;
        }
        .rd-grid {
            margin-top: 8px;
            min-height: 96mm;
        }
        .rd-cell {
            height: 48mm;
            min-height: 48mm;
            padding: 8px 10px;
            font-size: 11pt;
            line-height: 1.1;
        }
        .sig-img {
            max-height: 32px;
        }
    }
</style>

@if (empty($layoutEditorMode))
    @include('partials.document-layout-styles', [
        'templateKey' => 'resignation-form',
        'layoutOverride' => $layoutOverride ?? null,
        'forceLayoutPreview' => $forceLayoutPreview ?? false,
    ])
@endif

<div class="anupol-doc resignation-doc doc-layout-root-resignation_form">
    <div class="doc-layout-block rd-title" data-block="title">ใบลาออก</div>

    <div class="doc-layout-block rd-date-line" data-block="date_line" style="display: flex; justify-content: flex-end; align-items: flex-end;">
        <div>วันที่</div>
        <div class="rd-fill" style="min-width: 60px; margin: 0 5px;">{{ $formDateParts['day'] ?? '' }}</div>
        <div>เดือน</div>
        <div class="rd-fill" style="min-width: 150px; margin: 0 5px;">{{ $formDateParts['month'] ?? '' }}</div>
        <div>พ.ศ.</div>
        <div class="rd-fill" style="min-width: 80px; margin-left: 5px;">{{ $formDateParts['year'] ?? '' }}</div>
    </div>

    <div class="doc-layout-block" data-block="header_lines">
    <div class="rd-line" style="display: flex;">
        <div style="min-width: 60px;">เรื่อง</div>
        <div>ขอลาออก</div>
    </div>
    <div class="rd-line mb-3" style="display: flex;">
        <div style="min-width: 60px;">เรียน</div>
        <div>กรรมการผู้จัดการ (ผ่านฝ่ายทรัพยากรมนุษย์)</div>
    </div>
    </div>

    <div class="doc-layout-block" data-block="employee_info">
    <div style="display: flex; align-items: flex-end; margin-bottom: 8px;">
        <div class="rd-indent">ด้วยข้าพเจ้า นาย/นาง/นางสาว</div>
        <div class="rd-fill" style="flex: 2; margin: 0 5px; white-space: nowrap;">{{ $titleTh === 'นาย' || $titleTh === 'นาง' || $titleTh === 'นางสาว' ? $form->full_name : $titleTh.$form->full_name }}</div>
        <div>รหัส</div>
        <div class="rd-fill" style="flex: 1; margin: 0 5px; white-space: nowrap;">{{ $form->employee_code ?: '' }}</div>
        <div>ตำแหน่ง</div>
        <div class="rd-fill" style="flex: 1; margin-left: 5px; white-space: nowrap;">{{ $form->position ?: '' }}</div>
    </div>
    
    <div style="display: flex; align-items: flex-end; margin-bottom: 8px;">
        <div>หน่วยงาน</div>
        <div class="rd-fill" style="flex: 1.5; margin: 0 5px; white-space: nowrap;">{{ $form->department ?: '' }}</div>
        <div>เบอร์โทร</div>
        <div class="rd-fill" style="flex: 1; margin: 0 5px; white-space: nowrap;">{{ $form->phone ?: '' }}</div>
        <div style="white-space: nowrap;">มีความประสงค์</div>
    </div>
    
    <div style="display: flex; align-items: flex-end; margin-bottom: 8px;">
        <div>ขอลาออกจากบริษัทตั้งแต่วัน ที่</div>
        <div class="rd-fill" style="flex: 0.5; margin: 0 5px;">{{ $resignParts['day'] ?? '' }}</div>
        <div>เดือน</div>
        <div class="rd-fill" style="flex: 1; margin: 0 5px;">{{ $resignParts['month'] ?? '' }}</div>
        <div>พ.ศ.</div>
        <div class="rd-fill" style="flex: 0.5; margin: 0 5px;">{{ $resignParts['year'] ?? '' }}</div>
        <div>เป็นต้นไป</div>
    </div>
    
    <div style="display: flex; align-items: flex-end; margin-bottom: 8px;">
        <div style="white-space: nowrap;">เหตุผลที่ลาออกเนื่องจาก</div>
        <div class="rd-fill" style="flex: 1; margin-left: 5px;">{{ $form->resignation_reason ?: '' }}</div>
    </div>
    </div>

    <div class="doc-layout-block" data-block="terms">
    <div class="rd-para rd-mt">โดยข้าพเจ้ายอมรับข้อตกลงตามระเบียบบริษัทฯที่กำหนดไว้ดังนี้</div>
    <ul class="rd-ol">
        <li>1.ข้าพเจ้ายินยอมชดใช้ค่าเสียหายและ/หรือหนี้สินที่มีทั้งหมด โดยให้หักจากเงินค่าแรงค้างจ่าย</li>
        <li>2. ข้าพเจ้ายินดีปฏิบัติตามระเบียบการลาออกกรณีออกผิดระเบียนยินยอมให้หักเงินประกัน</li>
        <li>3. ข้าพเจ้าเต็มใจลาออกด้วยตนเองและจะไม่เรียกร้องสิทธิใด ๆ ทั้งสิ้น</li>
    </ul>

    <div class="rd-close">
        จึงเรียนมาเพื่อพิจารณาอนุมัติ ขอแสดงความนับถือ
    </div>
    </div>

    <div class="doc-layout-block rd-sig-block" data-block="applicant_sig">
@include('partials.standard-signature-block', [
    'slots' => [
        \App\Support\DocumentSignatureSlot::paper('ผู้ขอลาออก', $form->applicant_signature, $form->full_name),
    ],
    'variant' => 'clean',
    'compact' => true,
])
    </div>

    <div class="doc-layout-block" data-block="footer_grid">
    <div class="table-responsive">
    <table class="rd-grid" cellpadding="0" cellspacing="0">
        <tr>
            <td class="rd-cell" style="padding: 4px 8px;">
                <div class="rd-cell-title">ฝ่ายปฏิบัติการ</div>
                
                <div style="border-bottom: 1px dotted #000; margin: 14px 0 6px 0;"></div>
                <div style="border-bottom: 1px dotted #000; margin: 14px 0 6px 0;"></div>
@include('partials.standard-signature-block', [
    'slots' => [
        \App\Support\DocumentSignatureSlot::paper('เจ้าหน้าที่ฝ่ายปฏิบัติการ', $form->operations_staff_signature, null, $form->operations_staff_signed_date),
        \App\Support\DocumentSignatureSlot::paper('หน.ศูนย์ประสานงานฯ/ผจก.ฝ่ายปฏิบัติการ', $form->operations_manager_signature, null, $form->operations_manager_signed_date),
    ],
    'variant' => 'clean',
    'compact' => true,
])
            </td>
            <td class="rd-cell" style="padding: 4px 8px;">
                <div class="rd-cell-title" style="margin-bottom: 4px;">ฝ่ายทรัพยากรมนุษย์</div>
                <div style="margin-bottom: 4px;">นำเรียน เพื่อกรุณาพิจารณา</div>
                
                <div style="display: flex; align-items: flex-end; margin-bottom: 4px;">
                    <div>วันเริ่มงาน</div>
                    <div class="rd-fill" style="flex: 1; margin-left: 5px;">
                        @if ($form->hr_work_start_date)
                            {{ $hrStartParts['day'] }} {{ $hrStartParts['month'] }} {{ $hrStartParts['year'] }}
                        @endif
                    </div>
                </div>
                
                <div style="display: flex; align-items: flex-end; margin-bottom: 4px;">
                    <div>อายุงาน</div>
                    <div class="rd-fill" style="flex: 1; margin: 0 5px;">{{ $form->hr_tenure_years ?? '' }}</div>
                    <div>ปี</div>
                    <div class="rd-fill" style="flex: 1; margin: 0 5px;">{{ $form->hr_tenure_months ?? '' }}</div>
                    <div>เดือน</div>
                    <div class="rd-fill" style="flex: 1; margin: 0 5px;">{{ $form->hr_tenure_days ?? '' }}</div>
                    <div>วัน</div>
                </div>
                
                <div style="display: flex; align-items: flex-end; margin-bottom: 15px;">
                    <div>เหตุผลการลาออก</div>
                    <div class="rd-fill" style="flex: 1; margin-left: 5px;">{{ $form->hr_resignation_reason_note }}</div>
                </div>
                
                @include('partials.standard-signature-block', [
    'slots' => [
        \App\Support\DocumentSignatureSlot::paper('ผช./ผจก.ฝ่ายทรัพยากรมนุษย์', $form->hr_signature, null, $form->hr_signed_date),
    ],
    'variant' => 'clean',
    'compact' => true,
    'fullWidth' => true,
])
            </td>
        </tr>
        <tr>
            <td class="rd-cell" style="padding: 4px 8px;">
                <div class="rd-cell-title" style="margin-bottom: 4px;">ฝ่ายการเงิน</div>
                <div style="display: flex; align-items: flex-end; margin-bottom: 4px;">
                    <div>เงินเบิก</div>
                    <div class="rd-fill" style="flex: 1; margin: 0 5px;">{{ $form->finance_advance_amount !== null ? number_format((float) $form->finance_advance_amount, 2) : '' }}</div>
                    <div>บาท ค่าชุด</div>
                    <div class="rd-fill" style="flex: 1; margin: 0 5px;">{{ $form->finance_uniform_cost !== null ? number_format((float) $form->finance_uniform_cost, 2) : '' }}</div>
                    <div>บาท</div>
                </div>
                <div style="display: flex; align-items: flex-end; margin-bottom: 4px;">
                    <div>หักผิดระเบียบ</div>
                    <div class="rd-fill" style="flex: 2; margin: 0 5px;">{{ $form->finance_violation_deduction }}</div>
                    <div>อื่นๆ</div>
                </div>
                <div style="display: flex; align-items: flex-end; margin-bottom: 15px;">
                    <div class="rd-fill" style="width: 100%;">{{ $form->finance_other_note }}</div>
                </div>
                
                @include('partials.standard-signature-block', [
    'slots' => [
        \App\Support\DocumentSignatureSlot::paper('ฝ่ายการเงิน', $form->finance_signature, null, $form->finance_signed_date),
    ],
    'variant' => 'clean',
    'compact' => true,
    'fullWidth' => true,
])
            </td>
            <td class="rd-cell" style="padding: 4px 8px;">
                <div class="rd-cell-title" style="margin-bottom: 4px;">กรรมการผู้จัดการ/ผู้รับมอบอำนาจ</div>
                
                <div style="padding-left: 20px; margin-bottom: 4px; display: flex; align-items: center;">
                    <div style="width: 14px; height: 14px; border: 1px solid #000; margin-right: 8px; display: flex; align-items: center; justify-content: center; font-size: 15pt; padding-bottom: 2px;">
                        {!! $form->md_approval_status === ResignationForm::MD_APPROVED ? '&#10003;' : '&nbsp;' !!}
                    </div>
                    อนุมัติ
                </div>
                <div style="padding-left: 20px; margin-bottom: 30px; display: flex; align-items: center;">
                    <div style="width: 14px; height: 14px; border: 1px solid #000; margin-right: 8px; display: flex; align-items: center; justify-content: center; font-size: 15pt; padding-bottom: 2px;">
                        {!! $form->md_approval_status === ResignationForm::MD_DISAPPROVED ? '&#10003;' : '&nbsp;' !!}
                    </div>
                    ไม่อนุมัติ
                </div>
                
                @include('partials.standard-signature-block', [
    'slots' => [
        \App\Support\DocumentSignatureSlot::paper('กรรมการผู้จัดการ/ผู้รับมอบอำนาจ', $form->managing_director_signature, null, $form->md_signed_date),
    ],
    'variant' => 'clean',
    'compact' => true,
    'fullWidth' => true,
])
            </td>
        </tr>
    </table>
    </div>
    </div>
</div>
