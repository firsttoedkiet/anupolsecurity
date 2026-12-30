@extends('layouts.app')

@section('page-title')
    {{ __('vendor_selection_report_avl_page_title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('vendor-selection.index') }}">{{ __('vendor_selection_menu') }}</a></li>
        <li class="breadcrumb-item active">{{ __('vendor_selection_report_avl_short') }}</li>
    </ul>
@endsection

@push('script-page')
<script>
    $(document).on('click', '.print', function() {
        var fileName = @json('avl-' . $yearBe);
        var originalTitle = document.title;
        document.title = fileName;
        $('.action').addClass('d-none');
        var printContents = document.getElementById('avl-print-document').innerHTML;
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
    <div id="avl-print-document">
        <div class="row">
            <div class="col-12 mb-3 action d-print-none">
                <div class="card">
                    <div class="card-body py-2">
                        <ul class="list-inline mb-0 d-flex justify-content-end flex-wrap">
                            <li class="list-inline-item me-2">
                                <a href="{{ route('vendor-selection.index') }}" class="btn btn-sm btn-light">{{ __('Back') }}</a>
                            </li>
                            <li class="list-inline-item">
                                <button type="button" class="btn btn-sm btn-primary print"><i class="ti ti-printer"></i> {{ __('Print') }}</button>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-12">
                @include('partials.print-company-letterhead', [
                    'letterheadRowClass' => 'row align-items-start mb-2 pb-2 print-header',
                ])
                <style>
                    #avl-report-wrap { font-family: "Sarabun", "TH Sarabun New", sans-serif; color: #000; line-height: 1.35; font-size: 11px; }
                    .avl-title-en { font-size: 13px; font-weight: 700; text-align: center; margin-bottom: 2px; }
                    .avl-title-th { font-size: 14px; font-weight: 700; text-align: center; margin-bottom: 10px; }
                    .avl-year-line { margin-bottom: 8px; display: flex; align-items: baseline; gap: 8px; }
                    .avl-roles-row { display: flex; margin-bottom: 4px; font-weight: 700; font-size: 11px; text-align: center; }
                    .avl-roles-row > div { flex: 1; }
                    .avl-table { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 10px; }
                    .avl-table th, .avl-table td { border: 1px solid #000; padding: 3px 4px; vertical-align: top; word-break: break-word; }
                    .avl-table thead th { text-align: center; font-weight: 700; font-size: 9px; }
                    .avl-sig-area { margin-top: 36px; display: flex; }
                    .avl-sig-box { flex: 1; padding: 0 12px; text-align: center; }
                    .avl-sig-line { border-top: 1px solid #000; margin-top: 48px; padding-top: 4px; font-size: 11px; font-weight: 600; }
                    @page { size: A4 landscape; margin: 8mm; }
                    @media print {
                        html, body { margin: 0 !important; padding: 0 !important; }
                        .d-print-none, .action { display: none !important; }
                    }
                </style>

                <div id="avl-report-wrap">
                    <p class="avl-title-en">{{ __('vendor_selection_avl_title_en') }}</p>
                    <p class="avl-title-th">{{ __('vendor_selection_avl_title_th') }}</p>

                    <div class="avl-year-line">
                        <span>{{ __('vendor_selection_avl_year_label') }}</span>
                        <span style="flex: 1; border-bottom: 1px dotted #000; min-height: 18px; padding-left: 6px;">{{ $yearBe }}</span>
                    </div>

                    <div class="avl-roles-row">
                        <div>{{ __('vendor_selection_avl_role_prepared') }}</div>
                        <div>{{ __('vendor_selection_avl_role_approver') }}</div>
                    </div>

                    <div class="table-responsive">
                    <table class="avl-table">
                        <thead>
                            <tr>
                                <th style="width:3%">{{ __('vendor_selection_avl_col_no') }}</th>
                                <th style="width:12%">{{ __('vendor_selection_avl_col_category') }}</th>
                                <th style="width:13%">{{ __('vendor_selection_avl_col_company') }}</th>
                                <th style="width:10%">{{ __('vendor_selection_avl_col_contact') }}</th>
                                <th style="width:16%">{{ __('vendor_selection_avl_col_address') }}</th>
                                <th style="width:11%">{{ __('vendor_selection_avl_col_telfax') }}</th>
                                <th style="width:11%">{{ __('vendor_selection_avl_col_email') }}</th>
                                <th style="width:11%">{{ __('vendor_selection_avl_col_fb_line') }}</th>
                                <th style="width:13%">{{ __('vendor_selection_avl_col_score') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rows as $row)
                                <tr>
                                    <td class="text-center">{{ $row['no'] }}</td>
                                    <td>{{ $row['category'] }}</td>
                                    <td>{{ $row['company_name'] }}</td>
                                    <td>{{ $row['contact_person'] }}</td>
                                    <td>{{ str_replace(["\r\n", "\r", "\n"], ' ', strip_tags((string) $row['address'])) }}</td>
                                    <td>{{ $row['tel_fax'] }}</td>
                                    <td>{{ $row['email'] }}</td>
                                    <td>{{ $row['fb_line'] }}</td>
                                    <td class="text-center">{{ $row['score_grade'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center py-4">{{ __('vendor_selection_avl_empty') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                    </div>

                    <div class="avl-sig-area d-print-block">
                        <div class="avl-sig-box">
                            <div class="avl-sig-line">{{ __('vendor_selection_avl_role_prepared') }}</div>
                        </div>
                        <div class="avl-sig-box">
                            <div class="avl-sig-line">{{ __('vendor_selection_avl_role_approver') }}</div>
                        </div>
                    </div>
                    <p class="small text-muted mt-2 d-print-none">{{ __('vendor_selection_report_avl_footnote', ['year' => $calendarYearCe, 'year_be' => $yearBe]) }}</p>
                </div>
            </div>
        </div>
    </div>
@endsection
