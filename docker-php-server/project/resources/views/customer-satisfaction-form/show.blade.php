@php
    use App\Models\CustomerSatisfactionForm;
@endphp
@extends('layouts.app')

@section('page-title')
    {{ __('customer satisfaction form title') }} — {{ __('View') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('customer-satisfaction-form.index') }}">{{ __('customer satisfaction form title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h5 class="mb-0">{{ __('customer satisfaction form title') }}</h5>
                    <div class="d-flex flex-wrap gap-1">
                        <a href="{{ route('customer-satisfaction-form.print', ['customer_satisfaction_form' => $form->id]) }}" target="_blank" class="btn btn-sm btn-secondary">
                            <i class="ti ti-printer"></i> {{ __('Print') }}
                        </a>
                        @if (Gate::check('edit customer satisfaction form'))
                            <a href="{{ route('customer-satisfaction-form.edit', $form->id) }}" class="btn btn-sm btn-secondary">{{ __('Edit') }}</a>
                        @endif
                        <a href="{{ route('customer-satisfaction-form.index') }}" class="btn btn-sm btn-light">{{ __('Back') }}</a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="csf-doc mx-auto" style="max-width: 800px;">
                        <style>
                            .csf-doc { font-family: 'Sarabun', 'TH Sarabun New', sans-serif; font-size: 16px; color: #000; line-height: 1.5; }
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
                            .csf-doc .signature-row { display: flex; justify-content: space-around; margin-top: 40px; text-align: center; }
                            .csf-doc .signature-box { width: 45%; }
                        </style>

                        @include('partials.print-company-letterhead-settings', [
                            'letterheadLogoMaxHeight' => '115px',
                            'letterheadCertMaxHeight' => '58px',
                        ])

                        <div class="form-title">แบบประเมินความพึงพอใจ</div>

                        <div class="header-row">
                            <div class="header-col">
                                ชื่อลูกค้า <span class="line-fill" style="min-width: 250px;">{{ $form->customer_name ?: '' }}</span>
                            </div>
                            <div class="header-col right">
                                วันที่ประเมิน <span class="line-fill" style="min-width: 200px;">{{ btDate($form->assessment_date, 'd/m/Y') ?: '' }}</span>
                            </div>
                        </div>

                        <div class="table-responsive">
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
                        </div>

                        <div class="mb-3">
                            <div class="section-title">ข้อเสนอแนะ:</div>
                            @if ($form->suggestions)
                                <div style="white-space: pre-wrap; line-height: 1.8; margin-top: 10px; min-height: 96px; border-bottom: 1px solid #000; padding-bottom: 5px;">{{ $form->suggestions }}</div>
                            @else
                                <div class="line-fill-full"></div>
                                <div class="line-fill-full"></div>
                                <div class="line-fill-full"></div>
                                <div class="line-fill-full"></div>
                            @endif
                        </div>

                        <div class="mb-3" style="font-size: 14px;">
                            <strong>หมายเหตุ</strong> กรุณาลงเหตุผลในช่องหมายเหตุ ในกรณีที่ประเมินผลให้ปรับปรุง
                        </div>

                        <div class="mb-3">
                            <div class="section-title" style="margin-bottom: 0;">สิ่งที่ต้องการให้บริษัทปรับปรุง / เพิ่มเติม</div>
                            <div>
                                รายละเอียด 
                                @if ($form->improvement_details)
                                    <span style="white-space: pre-wrap; line-height: 1.8;">{{ $form->improvement_details }}</span>
                                @else
                                    <span class="line-fill-dotted-full" style="display:inline-block; width:calc(100% - 75px); vertical-align: bottom;"></span>
                                    <div class="line-fill-dotted-full"></div>
                                    <div class="line-fill-dotted-full"></div>
                                @endif
                            </div>
                        </div>

                        <div class="mb-3 mt-4" style="padding-left: 20px;">
                            <div class="table-responsive">
                            <table style="width: 100%; border: none; margin: 0;">
                                <tr>
                                    <td style="width: 25%; font-weight: bold; border: none; padding: 0;">สูตรคำนวณ อัตราความพึงพอใจ =</td>
                                    <td style="border: none; padding: 0;">(คะแนนรวม) / 28 x 100</td>
                                </tr>
                            </table>
                            </div>
                        </div>

                        <div class="mb-3 mt-4" style="text-align: center; display: flex; justify-content: center; gap: 30px;">
                            <span>การให้เกรด</span>
                            <span>ช่วงคะแนน 80-100 = A</span>
                            <span>70-79 = B</span>
                            <span>60-69 = C</span>
                            <span>50 - 59 = D</span>
                        </div>

                        <div class="mb-3 mt-4">
                            <div class="table-responsive">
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
                        </div>

                        <div class="signature-row">
                            <div class="signature-box">
                                <div style="height: 60px; display: flex; align-items: end; justify-content: center; border-bottom: 1px dotted #000; margin: 0 40px; position: relative;">
                                    @if ($form->customer_signature_image)
                                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($form->customer_signature_image) }}" alt="" style="max-height: 80px; position: absolute; bottom: 5px;">
                                    @elseif ($form->customer_signature_name)
                                        <span style="position: absolute; bottom: 5px;">{{ $form->customer_signature_name }}</span>
                                    @endif
                                </div>
                                <div style="margin-top: 5px;">ลงชื่อลูกค้า</div>
                            </div>
                            <div class="signature-box">
                                <div style="height: 60px; display: flex; align-items: end; justify-content: center; border-bottom: 1px dotted #000; margin: 0 40px; position: relative;">
                                    @if ($form->staff_signature_image)
                                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($form->staff_signature_image) }}" alt="" style="max-height: 80px; position: absolute; bottom: 5px;">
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
    </div>
@endsection
