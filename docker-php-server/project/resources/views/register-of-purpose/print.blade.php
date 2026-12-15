@extends('layouts.app')

@section('page-title')
    {{ __('register of purpose title') }} — {{ __('Print') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('register-of-purpose.index') }}">{{ __('register of purpose title') }}</a></li>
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
                            <a href="{{ route('register-of-purpose.index') }}" class="avtar avtar-s btn-link-secondary" title="{{ __('Back') }}">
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
                .rop-print { font-family: "Sarabun", sans-serif; color: #000; font-size: 13px; }
                .rop-print h2.doc-title { text-align: center; font-size: 16px; font-weight: 700; margin: 8px 0 16px; }
                .rop-print table { width: 100%; border-collapse: collapse; }
                .rop-print th, .rop-print td { border: 1px solid #000; padding: 6px 8px; vertical-align: top; }
                .rop-print th { text-align: center; font-weight: 600; }
                .rop-print .c-no { width: 40px; text-align: center; }
                .rop-print .c-target { width: 56px; text-align: center; }
                @media print {
                    body { margin: 0; padding: 10px; }
                    .rop-print { font-size: 12px; }
                }
            </style>

            <div class="rop-print">
                <h2 class="doc-title">{{ __('register of purpose document heading') }}</h2>
                <table>
                    <thead>
                        <tr>
                            <th class="c-no">{{ __('register of purpose col no') }}</th>
                            <th>{{ __('register of purpose field policy objective risk') }}</th>
                            <th>{{ __('register of purpose field kpi indicator') }}</th>
                            <th class="c-target">{{ __('register of purpose field target') }}</th>
                            <th>{{ __('register of purpose field measurement period') }}</th>
                            <th>{{ __('register of purpose field responsible department') }}</th>
                            <th>{{ __('register of purpose field action plan') }}</th>
                            <th>{{ __('register of purpose field performance') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td class="c-no">{{ $row->sort_order }}</td>
                                <td>{!! nl2br(e($row->policy_objective_risk)) !!}</td>
                                <td>{!! nl2br(e($row->kpi_indicator)) !!}</td>
                                <td class="c-target">{{ $row->target ?? '' }}</td>
                                <td>{{ $row->measurement_period ?? '' }}</td>
                                <td>{{ $row->responsible_department ?? '' }}</td>
                                <td>{!! $row->action_plan ? nl2br(e($row->action_plan)) : '' !!}</td>
                                <td>{!! $row->performance ? nl2br(e($row->performance)) : '' !!}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center">{{ __('ไม่พบข้อมูล') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
