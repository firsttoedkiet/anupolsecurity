@extends('layouts.app')

@section('page-title')
    {{ __('ใบกำหนดหน้าที่งาน') }} - {{ __('พิมพ์') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('job-description.index') }}">{{ __('ใบกำหนดหน้าที่งาน') }}</a></li>
        <li class="breadcrumb-item active">{{ __('พิมพ์') }}</li>
    </ul>
@endsection

@push('script-page')
<script>
    $(document).on('click', '.print', function() {
        $('.action').addClass('d-none');
        var printContents = document.getElementById('document-print').innerHTML;
        var originalContents = document.body.innerHTML;
        document.body.innerHTML = printContents;
        window.print();
        document.body.innerHTML = originalContents;
        $('.action').removeClass('d-none');
    });
</script>
@endpush

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('job-description.index') }}" class="avtar avtar-s btn-link-secondary"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Back') }}">
                                <i class="ti ti-arrow-left"></i>
                            </a>
                        </li>
                        <li class="list-inline-item align-bottom me-2">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary print"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Print') }}">
                                <i class="ti ti-printer"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-sm-12" id="document-print">
            @include('partials.print-company-letterhead', [
                'letterheadRowClass' => 'row align-items-start mb-3 pb-3',
            ])

            <style>
                .paper-form { font-family: "Sarabun", sans-serif; color: #000; line-height: 1.6; font-size: 13px; }
                .paper-form ol { padding-left: 20px; margin-bottom: 0.75rem; }
                .paper-form li { margin-bottom: 5px; }
                .signature-table { font-size: 12px; }
                .signature-table th { border-bottom: 1px solid #000 !important; padding: 6px !important; color: #000; }
                .signature-cell-name { min-height: 90px; padding: 10px !important; vertical-align: top; border-bottom: 1px dotted #000 !important; }
                .signature-inline-img { max-height: 72px; max-width: 100%; object-fit: contain; }
                .signature-cell { min-height: 40px; padding: 6px !important; vertical-align: bottom; border-bottom: 1px dotted #000 !important; font-size: 12px; }
                @media print {
                    .no-print { display: none !important; }
                    .card { border: none !important; box-shadow: none !important; }
                    .card-body { padding: 12px 16px !important; }
                    body { margin: 0; padding: 10px; }
                    .paper-form { font-size: 12px; line-height: 1.55; }
                    .paper-form ol { margin-bottom: 0.6rem; }
                    .paper-form li { margin-bottom: 4px; }
                    .signature-table-wrap { page-break-inside: avoid; }
                }
            </style>

            <div class="card bg-white">
                <div class="card-body p-4 paper-form">
                    <h3 class="text-center fw-bold mb-2" style="text-decoration: underline; font-size: 1.25rem;">{{ __('ใบกำหนดหน้าที่งาน') }}</h3>
                    <h5 class="text-center fw-bold mb-3 text-dark" style="font-size: 1rem;">JOB DESCRIPTION</h5>

                    <div class="mb-3">
                        <strong>{{ __('ตำแหน่ง') }}</strong> {{ $jobDescription->position ?? '-' }}
                    </div>
                    <div class="mb-3">
                        <strong>{{ __('ผู้บังคับบัญชา') }}</strong> {{ $jobDescription->superior ?? '-' }}
                    </div>
                    <div class="mb-4">
                        <strong>{{ __('ผู้ใต้บังคับบัญชา') }}</strong> {{ $jobDescription->subordinates ?? '-' }}
                    </div>

                    @if (!empty($jobDescription->responsibilities))
                    <h6 class="fw-bold mb-2" style="font-size: 13px;">{{ __('หน้าที่ความรับผิดชอบและอำนาจการตัดสินใจ') }}</h6>
                    <ol class="mb-4">
                        @foreach ($jobDescription->responsibilities as $r)
                            @if (!empty(trim($r)))
                            <li class="mb-0">{{ $r }}</li>
                            @endif
                        @endforeach
                    </ol>
                    @endif

                    @if (!empty($jobDescription->qualifications))
                    <h6 class="fw-bold mb-2" style="font-size: 13px;">{{ __('คุณสมบัติ') }}</h6>
                    <ol class="mb-4">
                        @foreach ($jobDescription->qualifications as $q)
                            @if (!empty(trim($q)))
                            <li class="mb-0">{{ $q }}</li>
                            @endif
                        @endforeach
                    </ol>
                    @endif

                    @if (!empty($jobDescription->essential_abilities))
                    <h6 class="fw-bold mb-2" style="font-size: 13px;">{{ __('ความสามารถที่จำเป็น (การฝึกอบรมพื้นฐาน)') }}</h6>
                    <ol class="mb-4">
                        @foreach ($jobDescription->essential_abilities as $a)
                            @if (!empty(trim($a)))
                            <li class="mb-0">{{ $a }}</li>
                            @endif
                        @endforeach
                    </ol>
                    @endif

                    <div class="signature-table-wrap">
                    <table class="table table-bordered mt-4 signature-table">
                        <thead>
                            <tr>
                                <th class="text-center py-2">{{ __('ผู้จัดทำ') }}</th>
                                <th class="text-center py-2">{{ __('ผู้ทบทวน') }}</th>
                                <th class="text-center py-2">{{ __('ผู้อนุมัติ') }}</th>
                                <th class="text-center py-2">{{ __('รับทราบในตำแหน่ง') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="text-center signature-cell-name">
                                    @if ($jobDescription->prepared_signature)
                                        <img src="{{ Storage::url($jobDescription->prepared_signature) }}" alt="" class="signature-inline-img">
                                    @else
                                        &nbsp;
                                    @endif
                                </td>
                                <td class="text-center signature-cell-name">
                                    @if ($jobDescription->reviewed_signature)
                                        <img src="{{ Storage::url($jobDescription->reviewed_signature) }}" alt="" class="signature-inline-img">
                                    @else
                                        &nbsp;
                                    @endif
                                </td>
                                <td class="text-center signature-cell-name">
                                    @if ($jobDescription->approved_signature)
                                        <img src="{{ Storage::url($jobDescription->approved_signature) }}" alt="" class="signature-inline-img">
                                    @else
                                        &nbsp;
                                    @endif
                                </td>
                                <td class="text-center signature-cell-name">
                                    @if ($jobDescription->acknowledged_signature)
                                        <img src="{{ Storage::url($jobDescription->acknowledged_signature) }}" alt="" class="signature-inline-img">
                                    @else
                                        &nbsp;
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td class="text-center signature-cell">{{ $jobDescription->prepared_by_name ?? '' }}</td>
                                <td class="text-center signature-cell">{{ $jobDescription->reviewed_by_name ?? '' }}</td>
                                <td class="text-center signature-cell">{{ $jobDescription->approved_by_name ?? '' }}</td>
                                <td class="text-center signature-cell">{{ $jobDescription->acknowledged_by_name ?? '' }}</td>
                            </tr>
                        </tbody>
                    </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
