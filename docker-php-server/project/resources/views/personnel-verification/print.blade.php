@extends('layouts.app')

@php
    use Illuminate\Support\Facades\Storage;
    $thMonths = [
        1 => 'มกราคม',
        2 => 'กุมภาพันธ์',
        3 => 'มีนาคม',
        4 => 'เมษายน',
        5 => 'พฤษภาคม',
        6 => 'มิถุนายน',
        7 => 'กรกฎาคม',
        8 => 'สิงหาคม',
        9 => 'กันยายน',
        10 => 'ตุลาคม',
        11 => 'พฤศจิกายน',
        12 => 'ธันวาคม',
    ];
    $rq = $record->request_date;
    $rqDay = $rq ? (string) (int) $rq->format('j') : '';
    $rqMonth = $rq ? ($thMonths[(int) $rq->format('n')] ?? '') : '';
    $rqBe = $rq ? (string) ((int) $rq->format('Y') + 543) : '';
    $dob = $record->date_of_birth;
    $dobDay = $dob ? (string) (int) $dob->format('j') : '';
    $dobMonth = $dob ? ($thMonths[(int) $dob->format('n')] ?? '') : '';
    $dobBe = $dob ? (string) ((int) $dob->format('Y') + 543) : '';
    $sigUrl = $record->applicant_signature_image ? Storage::disk('public')->url($record->applicant_signature_image) : null;
@endphp

@section('page-title')
    {{ __('personnel verification title') }} — {{ __('Print') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('personnel-verification.index') }}">{{ __('personnel verification title') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('personnel-verification.show', $record->id) }}">{{ __('View') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
    <script>
        $(document).on('click', '.pv-print-btn', function () {
            $('.pv-print-action').addClass('d-none');
            var printContents = document.getElementById('pv-print-root').innerHTML;
            var originalContents = document.body.innerHTML;
            document.body.innerHTML = printContents;
            window.print();
            document.body.innerHTML = originalContents;
            $('.pv-print-action').removeClass('d-none');
        });
    </script>
@endpush

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 pv-print-action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item me-2">
                            <a href="{{ route('personnel-verification.show', $record->id) }}" class="avtar avtar-s btn-link-secondary" title="{{ __('Back') }}"><i class="ti ti-arrow-left"></i></a>
                        </li>
                        <li class="list-inline-item">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary pv-print-btn" title="{{ __('Print') }}"><i class="ti ti-printer"></i></a>
                        </li>
                    </ul>
                </div>
            </div>

            <div id="pv-print-root">
                <style>
                    .pv-doc-wrapper {
                        font-family: 'Sarabun', 'TH Sarabun New', sans-serif;
                        font-size: 16px;
                        color: #000;
                        line-height: 1.6;
                    }
                    .pv-doc-wrapper .dotted-ans {
                        border-bottom: 1px dotted #000;
                        min-height: 1.2em;
                        padding: 0 4px;
                        white-space: pre-wrap;
                        word-break: break-word;
                        display: inline-block;
                        line-height: 1;
                    }
                    .pv-doc-wrapper p, .pv-doc-wrapper div {
                        margin-bottom: 0;
                    }
                    @media print {
                        @page {
                            size: A4 portrait;
                            margin: 10mm;
                        }
                        body {
                            background: #fff !important;
                        }
                        .pv-doc-wrapper {
                            padding: 0 !important;
                            margin: 0 !important;
                            max-width: 100% !important;
                            box-shadow: none !important;
                        }
                    }
                    .pv-doc-wrapper .check-box {
                        display: inline-block;
                        width: 16px;
                        height: 16px;
                        border: 1px solid #000;
                        text-align: center;
                        line-height: 14px;
                        font-size: 14px;
                        vertical-align: middle;
                        margin-right: 8px;
                        margin-left: 8px;
                        margin-top: -2px;
                    }
                </style>

                <div class="pv-doc-wrapper mx-auto" style="max-width: 210mm; background: #fff; padding: 10mm; box-shadow: 0 0 10px rgba(0,0,0,0.1);">
                    <table style="width: 100%; border-collapse: collapse; border: none;">
                        <tbody>
                            <tr>
                                <td style="border: none; padding: 0;">
                                    <div class="pv-print-letterhead" style="margin-bottom: 16px;">
                                        @include('partials.print-company-letterhead-settings', [
                                            'letterheadLogoMaxHeight' => '90px',
                                            'letterheadCertMaxHeight' => '50px',
                                        ])
                                    </div>

                                    <div style="text-align: center; margin-bottom: 16px; padding-left: 20%;">
                                        วันที่ขอตรวจสอบ <span class="dotted-ans" style="width: 50px; text-align: center;">{{ $rqDay }}</span>
                                        เดือน <span class="dotted-ans" style="width: 100px; text-align: center;">{{ $rqMonth }}</span>
                                        พ.ศ. <span class="dotted-ans" style="width: 50px; text-align: center;">{{ $rqBe }}</span>
                                    </div>

                                    <div style="margin-bottom: 8px;">
                                        เรื่อง ขอตรวจสอบประวัติอาชญากรรมด้วยชื่อ - ชื่อสกุล
                                    </div>
                                    <div style="margin-bottom: 16px;">
                                        เรียน ผู้บังคับการกองทะเบียนประวัติอาชญากร
                                    </div>

                                    <div style="margin-bottom: 8px; padding-left: 60px; display: flex;">
                                        <span style="white-space: nowrap; margin-right: 4px;">ด้วยข้าพเจ้า</span>
                                        <span class="dotted-ans" style="flex: 1;">{{ $record->full_name }}</span>
                                    </div>

                                    <div style="margin-bottom: 8px; display: flex;">
                                        <span style="white-space: nowrap; margin-right: 4px;">เลขประจำตัวประชาชน</span>
                                        <span class="dotted-ans" style="flex: 2; text-align: center;">{{ $record->national_id }}</span>
                                        <span style="white-space: nowrap; margin-left: 4px; margin-right: 4px;">วันเดือนปีเกิด</span>
                                        <span class="dotted-ans" style="flex: 2; text-align: center;">{{ $dobDay }} {{ $dobMonth }} {{ $dobBe }}</span>
                                        <span style="white-space: nowrap; margin-left: 4px; margin-right: 4px;">อายุ</span>
                                        <span class="dotted-ans" style="flex: 1; text-align: center;">{{ $record->age !== null ? (string) $record->age : '' }}</span>
                                    </div>

                                    <div style="margin-bottom: 8px; display: flex;">
                                        <span style="white-space: nowrap; margin-right: 4px;">ชื่อบิดา</span>
                                        <span class="dotted-ans" style="flex: 1; text-align: center;">{{ $record->father_name }}</span>
                                        <span style="white-space: nowrap; margin-left: 4px; margin-right: 4px;">ชื่อมารดา</span>
                                        <span class="dotted-ans" style="flex: 1; text-align: center;">{{ $record->mother_name }}</span>
                                    </div>

                                    <div style="margin-bottom: 8px; display: flex;">
                                        <span style="white-space: nowrap; margin-right: 4px;">ที่อยู่ปัจจุบัน</span>
                                        <span class="dotted-ans" style="flex: 1;">{{ $record->current_address }}</span>
                                    </div>

                                    <div style="margin-bottom: 8px; display: flex;">
                                        <span style="white-space: nowrap; margin-right: 4px;">อีเมล</span>
                                        <span class="dotted-ans" style="flex: 1;">{{ $record->email }}</span>
                                    </div>

                                    <div style="margin-bottom: 8px; display: flex;">
                                        <span style="white-space: nowrap; margin-right: 4px;">เบอร์โทรศัพท์ที่ติดต่อได้</span>
                                        <span class="dotted-ans" style="flex: 1;">{{ $record->phone }}</span>
                                    </div>

                                    <div style="margin-bottom: 8px;">
                                        มีความประสงค์จะขอตรวจสอบประวัติอาชญากรรมของตนเองด้วย ชื่อ - ชื่อสกุล ตามพระราชบัญญัติข้อมูลข่าวสารของ
                                    </div>

                                    <div style="margin-bottom: 8px; display: flex;">
                                        <span style="white-space: nowrap; margin-right: 4px;">ราชการ พ.ศ.2540 มาตรา 25 โดยมีวัตถุประสงค์เพื่อ</span>
                                        <span class="dotted-ans" style="flex: 1;">{{ $record->purpose_objective }}</span>
                                    </div>

                                    <div style="margin-bottom: 16px; display: flex;">
                                        <span style="white-space: nowrap; margin-right: 4px;">หน่วยงานที่ขอรับผลตรวจสอบ</span>
                                        <span class="dotted-ans" style="flex: 1;">{{ $record->requesting_agency }}</span>
                                    </div>

                                    @php
                                        $pvHas = ($record->criminal_record_status ?? '') === 'has';
                                        $pvNone = ($record->criminal_record_status ?? '') === 'none';
                                    @endphp

                                    <div style="margin-bottom: 6px; padding-left: 60px; display: flex; align-items: center;">
                                        <span style="width: 50px;">ข้าพเจ้า</span>
                                        <span class="check-box">{{ $pvHas ? '✓' : '' }}</span>
                                        <span>เคยมีประวัติต้องหาคดีอาญา</span>
                                    </div>
                                    <div style="margin-bottom: 16px; padding-left: 60px; display: flex; align-items: center;">
                                        <span style="width: 50px;"></span>
                                        <span class="check-box">{{ $pvNone ? '✓' : '' }}</span>
                                        <span>ไม่เคยมีประวัติต้องหาคดีอาญา /</span>
                                    </div>

                                    <div style="margin-bottom: 16px; padding-left: 60px;">
                                        ข้าพเจ้ารับรองว่า การให้ข้อมูลเพื่อขอตรวจสอบประวัติอาชญากรรมนั้น เป็นจริงทุกประการ
                                    </div>

                                    <div style="margin-bottom: 32px; padding-left: 60px;">
                                        จึงเรียนมาเพื่อโปรดทราบ
                                    </div>

                                    <table style="width: 100%; border: none;">
                                        <tr>
                                            <td style="width: 45%; border: none;"></td>
                                            <td style="width: 55%; text-align: center; border: none; padding: 0;">
                                                <div style="margin-bottom: 16px;">ขอแสดงความนับถือ</div>
                                                <div style="margin-bottom: 8px;">
                                                    ลงชื่อ 
                                                    <span class="dotted-ans" style="width: 220px; display: inline-block; position: relative;">
                                                        @if ($sigUrl)
                                                            <img src="{{ $sigUrl }}" alt="" style="max-height: 48px; width: auto; position: absolute; bottom: 0; left: 50%; transform: translateX(-50%);">
                                                        @endif
                                                    </span>
                                                </div>
                                                <div>
                                                    ( <span class="dotted-ans" style="width: 200px; display: inline-block; text-align: center; border-bottom: none;">{{ $record->printed_name }}</span> )
                                                </div>
                                            </td>
                                        </tr>
                                    </table>

                                    <div style="margin-top: 32px; padding-left: 60px;">
                                        หมายเหตุ : การขอตรวจสอบประวัติอาชญากรรม หากให้ข้อมูลไม่ถูกต้องหรือไม่ครบถ้วน อาจเป็นความผิดตามประมวลกฎหมายอาญา มาตรา ๑๓๗ ฐานแจ้งความอันเป็นเท็จแก่เจ้าพนักงาน
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
