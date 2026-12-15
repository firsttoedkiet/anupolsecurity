@extends('layouts.app')

@section('page-title')
    {{ __('unit asset register document title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('unit-asset-register.index') }}">{{ __('unit asset register menu') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Print') }}</li>
    </ul>
@endsection

@push('script-page')
<script>
    $(document).on('click', '.print', function() {
        var fileName = @json('unit-asset-' . $register->id);
        var originalTitle = document.title;
        document.title = fileName;
        $('.action').addClass('d-none');
        var printContents = document.getElementById('uar-print').innerHTML;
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
    @php
        use Illuminate\Support\Facades\Storage;
        $uarPrintImages = is_array($register->images) ? $register->images : [];
        $d = $register->check_date;
        $day = $d ? $d->format('d') : '';
        $month = $d ? $d->format('m') : '';
        $beYear = $d ? (string) ((int) $d->format('Y') + 543) : '';
    @endphp
    <div id="uar-print">
        <div class="row">
            <div class="col-12 mb-2 action d-print-none">
                <div class="card">
                    <div class="card-body py-2">
                        <ul class="list-inline mb-0 d-flex justify-content-end">
                            <li class="list-inline-item me-2">
                                <a href="{{ route('unit-asset-register.show', $register->id) }}" class="btn btn-sm btn-light">{{ __('Back') }}</a>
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
                    .uar-paper { font-family: "Sarabun", "TH Sarabun New", sans-serif; color: #000; font-size: 12px; line-height: 1.35; }
                    .uar-paper .doc-title { text-align: center; font-weight: 700; font-size: 18px; margin: 12px 0 16px; }
                    .uar-meta { margin-bottom: 12px; font-size: 13px; text-align:left;max-width: 100%; }
                    .uar-meta-row { margin-bottom: 6px; display: flex; flex-wrap: wrap; gap: 6px 24px; align-items: baseline; }
                    .uar-meta-row .lbl { white-space: nowrap; font-weight: 600; }
                    .uar-dots { border-bottom: 1px dotted #000; min-height: 1.2em; flex: 1 1 120px; }
                    .uar-tbl { width: 100%; border-collapse: collapse; table-layout: fixed; margin-top: 8px; }
                    .uar-tbl th, .uar-tbl td { border: 1px solid #000; padding: 4px 5px; vertical-align: middle; word-break: break-word; }
                    .uar-tbl thead th { text-align: center; font-weight: 700; font-size: 11px; }
                    .uar-tbl .txt-c { text-align: center; }
                    .uar-photos { margin-top: 14px; page-break-inside: avoid; }
                    .uar-photos-title { font-weight: 700; font-size: 12px; margin-bottom: 8px; }
                    .uar-photos-grid { display: flex; flex-wrap: wrap; gap: 8px; align-items: flex-start; }
                    .uar-photos-grid img { max-height: 100px; max-width: 140px; object-fit: contain; border: 1px solid #000; }
                    @page { size: A4; margin: 10mm; }
                    @media print {
                        html, body { margin: 0 !important; padding: 0 !important; }
                        .action { display: none !important; }
                    }
                </style>
                <div class="uar-paper">
                    <div class="doc-title">{{ __('unit asset register document title') }}</div>
                    <div class="uar-meta">
                        <div class="uar-meta-row">
                            <span class="lbl">{{ __('unit asset register field company') }}:</span>
                            <span class="uar-dots">{{ $register->company_name }}</span>
                        </div>
                        <div class="uar-meta-row">
                            <span class="lbl">{{ __('unit asset register field unit short') }}:</span>
                            <span class="uar-dots">{{ $register->unit_name }}</span>
                        </div>
                        <div class="uar-meta-row">
                            <span class="lbl">{{ __('unit asset register print check date label') }}</span>
                            <span>{{ __('unit asset register print date day') }} <strong>{{ $day ?: '…..' }}</strong></span>
                            <span>{{ __('unit asset register print date month') }} <strong>{{ $month ?: '…………' }}</strong></span>
                            <span>{{ __('unit asset register print date year be') }} <strong>{{ $beYear ?: '…………..' }}</strong></span>
                            <span class="ms-4 lbl">{{ __('unit asset register field inspector short') }}</span>
                            <span class="uar-dots" style="min-width:140px">{{ $register->inspector_name }}</span>
                        </div>
                    </div>

                    <table class="uar-tbl">
                        <thead>
                            <tr>
                                <th rowspan="2" style="width:4%">{{ __('unit asset register col no') }}</th>
                                <th rowspan="2" style="width:28%">{{ __('unit asset register col item') }}</th>
                                <th rowspan="2" style="width:7%">{{ __('unit asset register col quantity') }}</th>
                                <th colspan="3">{{ __('unit asset register col condition group') }}</th>
                                <th rowspan="2">{{ __('unit asset register col remarks') }}</th>
                            </tr>
                            <tr>
                                <th style="width:9%">{{ __('unit asset register col normal') }}</th>
                                <th style="width:9%">{{ __('unit asset register col damaged') }}</th>
                                <th style="width:9%">{{ __('unit asset register col lost') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($register->lines as $ln)
                                <tr>
                                    <td class="txt-c">{{ $loop->iteration }}</td>
                                    <td>{{ $ln->item_name }}</td>
                                    <td class="txt-c">{{ $ln->quantity }}</td>
                                    <td class="txt-c">{{ $ln->qty_normal }}</td>
                                    <td class="txt-c">{{ $ln->qty_damaged }}</td>
                                    <td class="txt-c">{{ $ln->qty_lost }}</td>
                                    <td>{{ $ln->remarks }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    @if (count($uarPrintImages) > 0)
                        <div class="uar-photos">
                            <div class="uar-photos-title">{{ __('unit asset register print photos') }}</div>
                            <div class="uar-photos-grid">
                                @foreach ($uarPrintImages as $pth)
                                    @if (is_string($pth) && $pth !== '' && Storage::disk('public')->exists($pth))
                                        <img src="{{ Storage::disk('public')->url($pth) }}" alt="">
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
