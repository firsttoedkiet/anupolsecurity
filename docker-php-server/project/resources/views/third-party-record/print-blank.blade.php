@extends('layouts.app')

@section('page-title')
    {{ __('พิมพ์ฟอร์มเปล่า - บันทึกบุคคลภายนอก') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('third-party-record.index') }}">{{ __('บันทึกบุคคลภายนอก') }}</a></li>
        <li class="breadcrumb-item active">{{ __('พิมพ์ฟอร์มเปล่า') }}</li>
    </ul>
@endsection

@push('script-page')
<script>
    $(document).on('click', '.print', function() {
        var originalTitle = document.title;
        document.title = 'third-party-record-blank';
        $('.action').addClass('d-none');
        var printContents = document.getElementById('document-print').innerHTML;
        var originalContents = document.body.innerHTML;
        document.body.innerHTML = printContents;
        window.print();
        document.body.innerHTML = originalContents;
        document.title = originalTitle;
        $('.action').removeClass('d-none');
    });
</script>
@endpush

@section('content')
    <div class="d-print-none card mb-3 action">
        <div class="card-body">
            {{ Form::open(['route' => 'third-party-record.print-blank', 'method' => 'GET']) }}
            <div class="row align-items-end">
                <div class="col-md-3">
                    <label class="form-label">{{ __('วันที่') }}</label>
                    <input type="date" name="record_date" class="form-control" value="{{ $recordDate }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('หัวข้อ') }}</label>
                    <input type="text" name="title" class="form-control" value="{{ $title }}" placeholder="{{ __('หัวข้อเอกสาร') }}">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-secondary me-2">
                        <i class="ti ti-refresh"></i> {{ __('แสดงตัวอย่าง') }}
                    </button>
                    <a href="javascript:void(0);" class="btn btn-secondary print">
                        <i class="ti ti-printer"></i> {{ __('Print') }}
                    </a>
                </div>
            </div>
            {{ Form::close() }}
            <div class="mt-2">
                <a href="{{ route('third-party-record.index') }}" class="btn btn-light btn-sm">
                    <i class="ti ti-arrow-left"></i> {{ __('Back') }}
                </a>
                <a href="{{ route('third-party-record.index') }}?open=attach&record_date={{ $recordDate }}&title={{ urlencode($title) }}" class="btn btn-outline-success btn-sm ms-2">
                    <i class="ti ti-upload"></i> {{ __('แนบเอกสารที่กรอกแล้ว') }}
                </a>
            </div>
        </div>
    </div>

    <div id="document-print">
        <div class="print-fit">
            <div class="col-sm-12">
                @include('partials.print-company-letterhead')

                <style>
                    .paper-form { font-family: "Sarabun", sans-serif; color: #000; line-height: 1.4; font-size: 12px; }
                    .report-table { font-size: 11px; margin-bottom: 6px !important; border-collapse: collapse; width: 100%; border: 1px solid #000; }
                    .report-table th, .report-table td { vertical-align: middle !important; padding: 4px 6px !important; border: 1px solid #000 !important; }
                    .report-table thead th { background: transparent; font-weight: normal; text-align: center; color: #000; }
                    @page { size: A4 landscape; margin: 10mm; }
                    @media print {
                        .no-print { display: none !important; }
                        html, body { margin: 0 !important; padding: 0 !important; }
                        .print-fit { transform: scale(1.0); transform-origin: top left; width: 100%; }
                        .card { border: none !important; box-shadow: none !important; margin-bottom: 0 !important; }
                        .card-body { padding: 0 !important; }
                        .print-page { page-break-inside: avoid !important; }
                    }
                </style>

                <div class="card bg-white print-page">
                    <div class="card-body p-2 paper-form">
                        @if ($title)
                        <div class="text-center mb-2">
                            <p class="mb-0 fw-bold">{{ $title }}</p>
                        </div>
                        @endif

                        <table class="report-table">
                            <thead>
                                <tr>
                                    <th rowspan="2" class="text-center align-middle" style="width: 35px;">{{ __('ลำดับ') }}</th>
                                    <th rowspan="2" class="text-center align-middle" style="width: 75px;">{{ __('วัน เดือน ปี') }}</th>
                                    <th rowspan="2" class="text-center align-middle" style="width: 100px;">{{ __('ชื่อ-นามสกุล') }}</th>
                                    <th rowspan="2" class="text-center align-middle" style="width: 100px;">{{ __('หมายเลขบัตรประชาชน') }}</th>
                                    <th colspan="4" class="text-center">{{ __('ประเภทยานพาหนะ (1.รถยนต์ 2.จักรยานยนต์)') }}</th>
                                    <th colspan="2" class="text-center">{{ __('เวลา') }}</th>
                                    <th rowspan="2" class="text-center align-middle">{{ __('วัตถุประสงค์ที่ติดต่อ') }}</th>
                                </tr>
                                <tr>
                                    <th style="width: 35px;">{{ __('1/2') }}</th>
                                    <th style="width: 60px;">{{ __('ยี่ห้อ') }}</th>
                                    <th style="width: 60px;">{{ __('ทะเบียน') }}</th>
                                    <th style="width: 50px;">{{ __('สี') }}</th>
                                    <th style="width: 50px;">{{ __('เข้า') }}</th>
                                    <th style="width: 50px;">{{ __('ออก') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @for ($i = 0; $i < 18; $i++)
                                <tr>
                                    <td class="text-center" style="height: 24px;">{{ $i + 1 }}</td>
                                    <td style="height: 24px;"></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                </tr>
                                @endfor
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
