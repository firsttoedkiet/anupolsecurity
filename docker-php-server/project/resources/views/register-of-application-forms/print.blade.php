@extends('layouts.app')

@section('page-title')
    {{ __('car corrective request log title') }} — {{ __('Print') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('register-of-application-forms.index') }}">{{ __('car corrective request log title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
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
                            <a href="{{ route('register-of-application-forms.index') }}" class="avtar avtar-s btn-link-secondary" title="{{ __('Back') }}">
                                <i class="ti ti-arrow-left"></i>
                            </a>
                        </li>
                        <li class="list-inline-item align-bottom me-2">
                            <a href="javascript:void(0);" class="avtar avtar-s btn-link-secondary print" title="{{ __('Print') }}">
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
                .car-print { font-family: "Sarabun", sans-serif; color: #000; font-size: 13px; }
                .car-print h2.doc-title { text-align: center; font-size: 16px; font-weight: 700; margin: 8px 0 16px; line-height: 1.35; }
                .car-print table { width: 100%; border-collapse: collapse; }
                .car-print th, .car-print td { border: 1px solid #000; padding: 6px 8px; vertical-align: top; }
                .car-print th { text-align: center; font-weight: 600; }
                .car-print th.sub { font-weight: 600; }
                .car-print .c-car { width: 72px; }
                .car-print .c-date { width: 88px; text-align: center; }
                .car-print .c-status { width: 72px; text-align: center; }
                @media print {
                    body { margin: 0; padding: 10px; }
                    .car-print { font-size: 12px; }
                }
            </style>

            <div class="car-print">
                <h2 class="doc-title">{{ __('car corrective request log document heading') }}</h2>
                <table>
                    <thead>
                        <tr>
                            <th rowspan="2" class="c-car">{{ __('car corrective request log field car no') }}</th>
                            <th rowspan="2" class="c-date">{{ __('car corrective request log field issue date') }}</th>
                            <th rowspan="2">{{ __('car corrective request log field issuer') }}</th>
                            <th rowspan="2">{{ __('car corrective request log field details') }}</th>
                            <th colspan="2">{{ __('car corrective request log related department group') }}</th>
                            <th rowspan="2" class="c-date">{{ __('car corrective request log field closure date') }}</th>
                            <th rowspan="2" class="c-status">{{ __('car corrective request log field status') }}</th>
                            <th rowspan="2">{{ __('car corrective request log field remarks') }}</th>
                        </tr>
                        <tr>
                            <th class="sub">{{ __('car corrective request log field recipient') }}</th>
                            <th class="sub">{{ __('car corrective request log field department') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td class="c-car">{{ $row->car_no }}</td>
                                <td class="c-date">{{ $row->car_issue_date?->format('d/m/Y') ?? '' }}</td>
                                <td>{{ $row->car_issuer }}</td>
                                <td>{!! nl2br(e($row->details)) !!}</td>
                                <td>{{ $row->car_recipient ?? '' }}</td>
                                <td>{{ $row->department ?? '' }}</td>
                                <td class="c-date">{{ $row->car_target_closure_date?->format('d/m/Y') ?? '' }}</td>
                                <td class="c-status">{{ $row->is_closed ? __('car corrective request log status closed') : __('car corrective request log status open') }}</td>
                                <td>{!! $row->remarks ? nl2br(e($row->remarks)) : '' !!}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center">{{ __('ไม่พบข้อมูล') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
