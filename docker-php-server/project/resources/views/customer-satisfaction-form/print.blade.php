@extends('layouts.app')

@php
    use App\Models\CustomerSatisfactionForm;
@endphp

@section('page-title')
    {{ __('customer satisfaction form title') }} — {{ __('Print') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('customer-satisfaction-form.index') }}">{{ __('customer satisfaction form title') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('customer-satisfaction-form.show', $form->id) }}">{{ __('View') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
    <script>
        $(document).on('click', '.csf-print-btn', function () {
            $('.csf-print-action').addClass('d-none');
            var printContents = document.getElementById('csf-print-root').innerHTML;
            var originalContents = document.body.innerHTML;
            document.body.innerHTML = printContents;
            window.print();
            document.body.innerHTML = originalContents;
            $('.csf-print-action').removeClass('d-none');
        });
    </script>
@endpush

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 csf-print-action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item me-2">
                            <a href="{{ route('customer-satisfaction-form.show', $form->id) }}" class="avtar avtar-s btn-link-secondary" title="{{ __('Back') }}"><i class="ti ti-arrow-left"></i></a>
                        </li>
                        <li class="list-inline-item">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary csf-print-btn" title="{{ __('Print') }}"><i class="ti ti-printer"></i></a>
                        </li>
                    </ul>
                </div>
            </div>

            <div id="csf-print-root" class="col-sm-12">
                <style>
                    .csf-doc { font-family: 'Sarabun', 'TH Sarabun New', sans-serif; font-size: 16px; color: #000; line-height: 1.5; padding: 20px; }
                    .csf-doc .form-title { text-align: center; font-weight: bold; font-size: 20px; margin-bottom: 20px; }
                    .csf-doc .header-row { display: flex; justify-content: space-between; margin-bottom: 10px; }
                    .csf-doc .header-col { flex: 1; }
                    .csf-doc .header-col.right { text-align: right; }
                    .csf-doc table.form-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
                    .csf-doc table.form-table th, .csf-doc table.form-table td { border: 1px solid #000; padding: 4px 8px; vertical-align: middle; }
                    .csf-doc table.form-table th { text-align: center; font-weight: bold; }
                    .csf-doc .text-center { text-align: center; }
                    .csf-doc .line-fill { display: inline-block; border-bottom: 1px dotted #000; min-width: 150px; text-align: center; color: #000; }
                    .csf-doc .line-fill-full { display: block; border-bottom: 1px solid #000; min-height: 24px; margin-top: 5px; }
                    .csf-doc .line-fill-dotted-full { display: block; border-bottom: 1px dotted #000; min-height: 24px; margin-top: 5px; }
                    .csf-doc .section-title { font-weight: bold; margin-top: 15px; margin-bottom: 5px; }
                    .csf-doc .signature-row { display: flex; justify-content: space-around; margin-top: 40px; text-align: center; page-break-inside: avoid; }
                    .csf-doc .signature-box { width: 45%; }
                    .csf-doc .csf-print-block { margin-bottom: 1rem; }
                    .csf-doc .csf-grade-row { text-align: center; display: flex; justify-content: center; flex-wrap: wrap; gap: 30px; }
                    .csf-doc .csf-suggestions-body { white-space: pre-wrap; line-height: 1.8; margin-top: 10px; min-height: 96px; border-bottom: 1px solid #000; padding-bottom: 5px; }
                    .csf-doc .csf-sign-line { height: 60px; display: flex; align-items: end; justify-content: center; border-bottom: 1px dotted #000; margin: 0 40px; position: relative; }
                    .csf-doc .csf-sign-img { max-height: 80px; position: absolute; bottom: 5px; }

                    @page {
                        size: A4 portrait;
                        margin: 8mm;
                    }
                    @media print {
                        html, body { background: #fff !important; height: auto !important; margin: 0 !important; padding: 0 !important; }
                        #csf-print-root { width: 100% !important; max-width: none !important; }
                        #csf-print-root * {
                            -webkit-print-color-adjust: exact;
                            print-color-adjust: exact;
                        }
                        #csf-print-root .csf-print-letterhead > table {
                            padding-bottom: 6px !important;
                            margin-bottom: 6px !important;
                        }
                        #csf-print-root .csf-print-letterhead img { max-height: 62px !important; width: auto !important; }
                        #csf-print-root .csf-print-letterhead h5 {
                            font-size: 0.98rem !important;
                            line-height: 1.2 !important;
                            margin: 0 !important;
                        }
                        #csf-print-root .csf-print-letterhead h6 {
                            font-size: 0.88rem !important;
                            line-height: 1.15 !important;
                            margin: 0 0 3px !important;
                        }
                        #csf-print-root .csf-print-letterhead td div[style*="font-size: 10px"] {
                            font-size: 9pt !important;
                            line-height: 1.35 !important;
                            margin-top: 3px !important;
                        }

                        .csf-doc {
                            max-width: none !important;
                            padding: 0 !important;
                            font-size: 10.5pt !important;
                            line-height: 1.38 !important;
                        }
                        .csf-doc.mx-auto { margin-left: 0 !important; margin-right: 0 !important; }
                        .csf-doc .form-title {
                            font-size: 15pt !important;
                            margin: 6px 0 8px !important;
                        }
                        .csf-doc .header-row { margin-bottom: 8px !important; }
                        .csf-doc table.form-table { margin-bottom: 8px !important; }
                        .csf-doc table.form-table th,
                        .csf-doc table.form-table td {
                            padding: 4px 6px !important;
                            font-size: 10pt !important;
                            line-height: 1.3 !important;
                        }
                        .csf-doc .section-title { margin-top: 8px !important; margin-bottom: 3px !important; font-size: 10.5pt !important; }
                        .csf-doc .csf-print-block { margin-bottom: 6px !important; }
                        .csf-doc .mt-4 { margin-top: 6px !important; }
                        .csf-doc .mb-3 { margin-bottom: 6px !important; }
                        .csf-doc .csf-note-inline { font-size: 10pt !important; margin-bottom: 6px !important; }
                        .csf-doc .csf-formula-block { padding-left: 10px !important; margin-top: 6px !important; margin-bottom: 4px !important; }
                        .csf-doc .csf-grade-row {
                            gap: 10px 16px !important;
                            margin-top: 6px !important;
                            margin-bottom: 6px !important;
                            font-size: 10pt !important;
                            justify-content: flex-start !important;
                        }
                        .csf-doc .csf-summary-block { margin-top: 6px !important; margin-bottom: 6px !important; }
                        .csf-doc .csf-summary-block td { padding-top: 4px !important; padding-bottom: 4px !important; font-size: 10.5pt !important; }

                        .csf-doc .csf-suggestions-body {
                            min-height: auto !important;
                            margin-top: 6px !important;
                            line-height: 1.4 !important;
                            padding-bottom: 4px !important;
                            font-size: 10pt !important;
                        }
                        .csf-doc .csf-improvement-body {
                            font-size: 10pt !important;
                            line-height: 1.4 !important;
                        }
                        .csf-doc .line-fill-full {
                            min-height: 16px !important;
                            margin-top: 3px !important;
                        }
                        .csf-doc .line-fill-dotted-full {
                            min-height: 16px !important;
                            margin-top: 3px !important;
                        }
                        .csf-doc .signature-row { margin-top: 14px !important; }
                        .csf-doc .csf-sign-line {
                            height: 56px !important;
                            margin: 0 24px !important;
                        }
                        .csf-doc .csf-sign-img { max-height: 52px !important; }

                        .csf-doc .csf-blank-lines .line-fill-full:nth-child(n+3) {
                            display: none !important;
                        }
                        .csf-doc .csf-blank-dotted > *:nth-child(n+3) {
                            display: none !important;
                        }

                        .csf-doc table.form-table { page-break-inside: auto; }
                        .csf-doc .signature-row,
                        .csf-doc table.form-table thead { page-break-inside: avoid; }
                    }
                </style>

                <div class="csf-print-letterhead">
                    @include('partials.print-company-letterhead-settings', [
                        'letterheadLogoMaxHeight' => '115px',
                        'letterheadCertMaxHeight' => '58px',
                    ])
                </div>

                <div class="csf-doc mx-auto" style="max-width: 800px;">
                    <div class="form-title">แบบประเมินความพึงพอใจ</div>

                    <div class="header-row">
                        <div class="header-col">
                            ชื่อลูกค้า <span class="line-fill" style="min-width: 250px;">{{ $form->customer_name ?: '' }}</span>
                        </div>
                        <div class="header-col right">
                            วันที่ประเมิน <span class="line-fill" style="min-width: 200px;">{{ $form->assessment_date?->format('d/m/Y') ?: '' }}</span>
                        </div>
                    </div>

                    <table class="form-table">
                        <thead>
                            <tr>
                                <th rowspan="2" style="width: 5%;">ลำดับ</th>
                                <th rowspan="2" style="width: 35%;">รายการที่ประเมิน</th>
                                <th colspan="4">ผลการประเมิน</th>
                                <th rowspan="2" style="width: 25%;">หมายเหตุ</th>
                            </tr>
                            <tr>
                                <th style="width: 8%;">ดีมาก(4)</th>
                                <th style="width: 8%;">ดี (3)</th>
                                <th style="width: 8%;">พอใช้ (2)</th>
                                <th style="width: 8%;">ปรับปรุง(1)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach (CustomerSatisfactionForm::itemTranslationKeys() as $idx => $key)
                                @php $row = $items[$idx] ?? ['score' => null, 'remarks' => '']; @endphp
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td>{{ __($key) }}</td>
                                    <td class="text-center">{{ (isset($row['score']) && $row['score'] == 4) ? '✓' : '' }}</td>
                                    <td class="text-center">{{ (isset($row['score']) && $row['score'] == 3) ? '✓' : '' }}</td>
                                    <td class="text-center">{{ (isset($row['score']) && $row['score'] == 2) ? '✓' : '' }}</td>
                                    <td class="text-center">{{ (isset($row['score']) && $row['score'] == 1) ? '✓' : '' }}</td>
                                    <td>{{ $row['remarks'] ?? '' }}</td>
                                </tr>
                            @endforeach
                            <tr>
                                <td colspan="2" class="text-center" style="font-weight: bold;">คะแนนรวม</td>
                                <td colspan="4" class="text-center" style="font-weight: bold;">{{ $form->total_score ?? '' }}</td>
                                <td style="border: none;"></td>
                            </tr>
                        </tbody>
                    </table>

                    <div class="csf-print-block mb-3">
                        <div class="section-title">ข้อเสนอแนะ:</div>
                        @if ($form->suggestions)
                            <div class="csf-suggestions-body">{{ $form->suggestions }}</div>
                        @else
                            <div class="csf-blank-lines">
                                <div class="line-fill-full"></div>
                                <div class="line-fill-full"></div>
                                <div class="line-fill-full"></div>
                                <div class="line-fill-full"></div>
                            </div>
                        @endif
                    </div>

                    <div class="csf-print-block mb-3 csf-note-inline" style="font-size: 14px;">
                        <strong>หมายเหตุ</strong> กรุณาลงเหตุผลในช่องหมายเหตุ ในกรณีที่ประเมินผลให้ปรับปรุง
                    </div>

                    <div class="csf-print-block mb-3">
                        <div class="section-title" style="margin-bottom: 0;">สิ่งที่ต้องการให้บริษัทปรับปรุง / เพิ่มเติม</div>
                        <div>
                            รายละเอียด 
                            @if ($form->improvement_details)
                                <span class="csf-improvement-body" style="white-space: pre-wrap; line-height: 1.8;">{{ $form->improvement_details }}</span>
                            @else
                                <div class="csf-blank-dotted">
                                    <span class="line-fill-dotted-full" style="display:inline-block; width:calc(100% - 75px); vertical-align: bottom;"></span>
                                    <div class="line-fill-dotted-full"></div>
                                    <div class="line-fill-dotted-full"></div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="csf-print-block mb-3 mt-4 csf-formula-block" style="padding-left: 20px;">
                        <table style="width: 100%; border: none; margin: 0;">
                            <tr>
                                <td style="width: 25%; font-weight: bold; border: none; padding: 0;">สูตรคำนวณ อัตราความพึงพอใจ =</td>
                                <td style="border: none; padding: 0;">(คะแนนรวม) / 28 x 100</td>
                            </tr>
                        </table>
                    </div>

                    <div class="csf-print-block mb-3 mt-4 csf-grade-row">
                        <span>การให้เกรด</span>
                        <span>ช่วงคะแนน 80-100 = A</span>
                        <span>70-79 = B</span>
                        <span>60-69 = C</span>
                        <span>50 - 59 = D</span>
                    </div>

                    <div class="csf-print-block mb-3 mt-4 csf-summary-block">
                        <table style="border: none; margin: 0;">
                            <tr>
                                <td style="font-weight: bold; padding-right: 10px; border: none; padding-top: 5px; padding-bottom: 5px;">สรุปผลการประเมิน อัตราความพึงพอใจ</td>
                                <td style="width: 250px; border-bottom: 1px dotted #000; text-align: center; padding-top: 5px; padding-bottom: 5px; border-top: none; border-left: none; border-right: none;">
                                    {{ $form->satisfaction_rate !== null ? number_format((float) $form->satisfaction_rate, 2) . ' %' : '' }}
                                </td>
                            </tr>
                            <tr>
                                <td style="font-weight: bold; padding-right: 10px; text-align: right; border: none; padding-top: 5px; padding-bottom: 5px;">เกรดที่ได้</td>
                                <td style="border-bottom: 1px dotted #000; text-align: center; padding-top: 5px; padding-bottom: 5px; border-top: none; border-left: none; border-right: none;">
                                    {{ $form->grade ?: '' }}
                                </td>
                            </tr>
                        </table>
                    </div>

                    <div class="signature-row">
                        <div class="signature-box">
                            <div class="csf-sign-line">
                                @if ($form->customer_signature_image)
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($form->customer_signature_image) }}" alt="" class="csf-sign-img">
                                @elseif ($form->customer_signature_name)
                                    <span style="position: absolute; bottom: 5px;">{{ $form->customer_signature_name }}</span>
                                @endif
                            </div>
                            <div style="margin-top: 5px;">ลงชื่อลูกค้า</div>
                        </div>
                        <div class="signature-box">
                            <div class="csf-sign-line">
                                @if ($form->staff_signature_image)
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($form->staff_signature_image) }}" alt="" class="csf-sign-img">
                                @elseif ($form->staff_signature_name)
                                    <span style="position: absolute; bottom: 5px;">{{ $form->staff_signature_name }}</span>
                                @endif
                            </div>
                            <div style="margin-top: 5px;">ลงชื่อพนักงาน(ตัวแทนบริษัท)</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
