@extends('layouts.app')

@section('page-title')
    {{ __('permanent employee register title') }} — {{ __('Print') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('register-of-employee.index') }}">{{ __('permanent employee register title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
<script>
    $(document).on('click', '.print', function() {
        $('.action').addClass('d-none');
        var printContents = document.getElementById('permanent-employee-print').innerHTML;
        var originalContents = document.body.innerHTML;
        document.body.innerHTML = printContents;
        window.print();
        document.body.innerHTML = originalContents;
        $('.action').removeClass('d-none');
    });
</script>
@endpush

@section('content')
    @php
        $minRows = 15;
        $pad = max(0, $minRows - $entries->count());
    @endphp
    <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3 action">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap align-items-center gap-1">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('register-of-employee.index') }}" class="avtar avtar-s btn-link-secondary" title="{{ __('Back') }}">
                                <i class="ti ti-arrow-left"></i>
                            </a>
                        </li>
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('register-of-employee.print.export-excel', request()->query()) }}" class="avtar avtar-s btn-link-secondary text-success" title="{{ __('Export Excel') }}">
                                <i class="ti ti-file-export"></i>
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

        <div class="col-sm-12" id="permanent-employee-print">
            @include('partials.print-company-letterhead', [
                'letterheadRowClass' => 'row align-items-start mb-3 pb-3',
            ])

            <style>
                .perm-emp-print { font-family: "Sarabun", "TH Sarabun New", sans-serif; color: #000; font-size: 12px; }
                .perm-emp-print h2 { font-size: 16px; font-weight: 700; text-align: center; margin: 0 0 14px; }
                .perm-emp-print table { width: 100%; border-collapse: collapse; table-layout: fixed; }
                .perm-emp-print th, .perm-emp-print td { border: 1px solid #000; padding: 4px 5px; vertical-align: top; word-wrap: break-word; }
                .perm-emp-print th { text-align: center; font-weight: 600; font-size: 11px; line-height: 1.25; }
                .perm-emp-print .c-no { width: 34px; text-align: center; }
                .perm-emp-print .c-dt { width: 72px; text-align: center; }
                .perm-emp-print .c-code { width: 72px; }
                .perm-emp-print .c-name { width: 110px; }
                .perm-emp-print .c-addr { width: auto; min-width: 140px; }
                .perm-emp-print .c-nid { width: 88px; text-align: center; }
                .perm-emp-print .c-pos { width: 100px; }
                .perm-emp-print .c-unit { width: 80px; }
                .perm-emp-print .c-phone { width: 78px; }
                .perm-emp-print .c-left { width: 72px; text-align: center; }
                .perm-emp-print .empty-row td { height: 22px; }
                @media print {
                    @page { size: landscape; margin: 10mm; }
                    body { margin: 0; padding: 0; }
                    .perm-emp-print { font-size: 11px; }
                }
            </style>

            <div class="perm-emp-print">
                <h2>{{ $reportHeading }}</h2>
                <table>
                    <thead>
                        <tr>
                            <th class="c-no">{{ __('permanent employee register col no') }}</th>
                            <th class="c-dt">{{ __('permanent employee register col date joined') }}</th>
                            <th class="c-code">{{ __('permanent employee register col employee code') }}</th>
                            <th class="c-name">{{ __('permanent employee register col full name') }}</th>
                            <th class="c-addr">{{ __('permanent employee register col domicile') }}</th>
                            <th class="c-nid">{{ __('permanent employee register col national id') }}</th>
                            <th class="c-pos">{{ __('permanent employee register col position department') }}</th>
                            <th class="c-unit">{{ __('permanent employee register col work unit') }}</th>
                            <th class="c-phone">{{ __('permanent employee register col phone') }}</th>
                            <th class="c-left">{{ __('permanent employee register col date left') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($entries as $row)
                            <tr>
                                <td class="c-no">{{ $loop->iteration }}</td>
                                <td class="c-dt">{{ $row->date_joined?->format('d/m/Y') ?? '' }}</td>
                                <td class="c-code">{{ $row->employee_code }}</td>
                                <td class="c-name">{{ $row->full_name }}</td>
                                <td class="c-addr">{{ $row->domicile }}</td>
                                <td class="c-nid">{{ $row->national_id }}</td>
                                <td class="c-pos">{{ $row->position_department }}</td>
                                <td class="c-unit">{{ $row->work_unit }}</td>
                                <td class="c-phone">{{ $row->phone }}</td>
                                <td class="c-left">{{ $row->date_left?->format('d/m/Y') ?? '' }}</td>
                            </tr>
                        @endforeach
                        @for ($i = 0; $i < $pad; $i++)
                            <tr class="empty-row">
                                <td class="c-no">&nbsp;</td>
                                <td class="c-dt"></td>
                                <td class="c-code"></td>
                                <td class="c-name"></td>
                                <td class="c-addr"></td>
                                <td class="c-nid"></td>
                                <td class="c-pos"></td>
                                <td class="c-unit"></td>
                                <td class="c-phone"></td>
                                <td class="c-left"></td>
                            </tr>
                        @endfor
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
