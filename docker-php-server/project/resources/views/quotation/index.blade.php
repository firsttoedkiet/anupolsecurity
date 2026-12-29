@extends('layouts.app')
@section('page-title')
    {{ __('Quotation') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Quotation') }}</li>
@endsection

@section('content')
@php
    $canOpenWorkflow = Gate::check('manage marketing workspace') || in_array(auth()->user()->type, ['owner', 'super admin'], true);
    $canShow = Gate::check('show quotation');
    $filterQuery = array_filter(\Illuminate\Support\Arr::only($filters, ['q', 'date_from', 'date_to']), fn ($v) => $v !== null && $v !== '');
@endphp
<div class="mkt-page">
    <div class="card mkt-card">
        <div class="card-header d-flex flex-column gap-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h5 class="mb-0 fw-bold" style="color: var(--mkt-navy);"><i class="ti ti-file-text me-1 text-primary"></i>{{ __('Quotation') }}</h5>
                @can('create quotation')
                    <a class="btn btn-secondary" href="{{ route('quotation.create') }}">
                        <i class="ti ti-circle-plus align-text-bottom"></i> {{ __('Create Quotation') }}
                    </a>
                @endcan
            </div>

            <nav class="mkt-filter-pills" aria-label="{{ __('สถานะใบเสนอราคา') }}">
                @foreach (['all' => __('ทั้งหมด')] + array_map(fn ($label) => $label[0], $statusLabels) as $key => $label)
                    @php $count = $key === 'all' ? array_sum($statusCounts) : ($statusCounts[$key] ?? 0); @endphp
                    <a href="{{ route('quotation.index', $filterQuery + ($key === 'all' ? [] : ['status' => $key])) }}"
                        @if ($activeStatus === $key) aria-current="page" @endif
                        class="btn d-inline-flex align-items-center gap-1 {{ $activeStatus === $key ? 'btn-primary' : 'btn-outline-secondary' }}">
                        <span>{{ $label }}</span>
                        <span class="badge {{ $activeStatus === $key ? 'bg-white text-primary' : 'bg-light text-dark border' }}">{{ number_format($count) }}</span>
                    </a>
                @endforeach
            </nav>

            <form method="GET" action="{{ route('quotation.index') }}" class="row g-2 align-items-end">
                @if ($activeStatus !== 'all')
                    <input type="hidden" name="status" value="{{ $activeStatus }}">
                @endif
                <div class="col-md-5">
                    <label class="form-label mb-1" for="qt_q">{{ __('ค้นหา') }}</label>
                    <input type="search" id="qt_q" name="q" value="{{ $filters['q'] }}" maxlength="100" class="form-control" placeholder="{{ __('เลขที่ใบเสนอราคา ลูกค้า หรือสถานที่') }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label mb-1" for="qt_from">{{ __('สร้างตั้งแต่วันที่') }}</label>
                    <input type="date" id="qt_from" name="date_from" value="{{ $filters['date_from'] }}" class="form-control">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label mb-1" for="qt_to">{{ __('ถึงวันที่') }}</label>
                    <input type="date" id="qt_to" name="date_to" value="{{ $filters['date_to'] }}" class="form-control">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="ti ti-search me-1"></i>{{ __('ค้นหา') }}</button>
                    @if ($filterQuery)
                        <a href="{{ route('quotation.index', $activeStatus === 'all' ? [] : ['status' => $activeStatus]) }}" class="btn btn-light">{{ __('ล้างตัวกรอง') }}</a>
                    @endif
                </div>
            </form>
            @if ($errors->any())
                <div class="alert alert-danger py-2 mb-0">{{ $errors->first() }}</div>
            @endif
        </div>

        <div class="card-body p-0">
            @if ($quotations->isEmpty())
                <div class="text-center py-5 text-muted">{{ __('ไม่พบใบเสนอราคาตามเงื่อนไขที่เลือก') }}</div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 mkt-table-compact w-100" id="quotationTable">
                        <thead class="table-light">
                            <tr>
                                @include('partials.sortable-th', ['col' => 'quotation_prefix_id', 'label' => __('เลขที่ใบเสนอราคา')])
                                @include('partials.sortable-th', ['col' => 'customer_name', 'label' => __('ลูกค้า / หน่วยงาน')])
                                @include('partials.sortable-th', ['col' => 'work_location', 'label' => __('สถานที่')])
                                <th class="text-end">{{ __('มูลค่า (บาท)') }}</th>
                                <th>{{ __('ผู้รับผิดชอบ') }}</th>
                                @include('partials.sortable-th', ['col' => 'created_at', 'label' => __('วันที่สร้าง')])
                                <th>{{ __('สถานะ') }}</th>
                                <th class="text-center">{{ __('ครั้งที่แก้ไข') }}</th>
                                <th class="qt-no-export"><span class="visually-hidden">{{ __('Action') }}</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($quotations as $item)
                                @php
                                    $statusKey = $item->listStatusKey();
                                    [$statusLabel, $statusPill] = $statusLabels[$statusKey];
                                    $customer = $item->customer_name ?: optional($item->client)->name;
                                    $detailUrl = $canOpenWorkflow
                                        ? route('marketing.v24.quotation.show', $item->id)
                                        : ($canShow ? route('quotation.show', encrypt($item->id)) : null);
                                    $isOpen = in_array($statusKey, ['draft', 'returned'], true);
                                    $canEditRow = $isOpen && Gate::check('edit quotation');
                                    $canDeleteRow = $isOpen && Gate::check('delete quotation');
                                @endphp
                                <tr @if ($detailUrl) data-href="{{ $detailUrl }}" style="cursor: pointer;" @endif>
                                    <td class="text-nowrap fw-bold">
                                        @if ($detailUrl)
                                            <a href="{{ $detailUrl }}">{{ $item->quotation_prefix_id }}</a>
                                        @else
                                            {{ $item->quotation_prefix_id }}
                                        @endif
                                    </td>
                                    <td style="max-width: 260px;"><div class="text-truncate" title="{{ $customer }}">{{ $customer ?: '-' }}</div></td>
                                    <td style="max-width: 220px;"><div class="text-truncate" title="{{ $item->work_location }}">{{ $item->work_location ?: '-' }}</div></td>
                                    <td class="text-end text-nowrap">{{ number_format($item->grand_total, 2) }}</td>
                                    <td>{{ $item->creator?->name ?? $submitters[$item->id] ?? '-' }}</td>
                                    <td class="text-nowrap">{{ dateFormatThaiBuddhist($item->created_at) }}</td>
                                    <td class="text-nowrap"><span class="mkt-pill {{ $statusPill }}">{{ $statusLabel }}</span></td>
                                    <td class="text-center">{{ $item->revision_no ?: 1 }}</td>
                                    <td class="text-end">
                                        @if ($canShow || $canEditRow || $canDeleteRow)
                                            <div class="dropdown">
                                                <button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="{{ __('ตัวเลือกของ :no', ['no' => $item->quotation_prefix_id]) }}">
                                                    <i class="ti ti-dots-vertical"></i>
                                                </button>
                                                <div class="dropdown-menu dropdown-menu-end">
                                                    @if ($canShow)
                                                        <a class="dropdown-item" href="{{ route('quotation.show', encrypt($item->id)) }}"><i class="ti ti-eye me-2"></i>{{ __('Show') }}</a>
                                                        <a class="dropdown-item" href="{{ route('quotation.document', encrypt($item->id)) }}" target="_blank"><i class="ti ti-file-text me-2"></i>{{ __('Document') }}</a>
                                                    @endif
                                                    @if ($canEditRow)
                                                        <a class="dropdown-item" href="{{ route('quotation.edit', encrypt($item->id)) }}"><i class="ti ti-edit me-2"></i>{{ __('Edit') }}</a>
                                                    @endif
                                                    @if ($canDeleteRow)
                                                        {!! Form::open(['method' => 'DELETE', 'class' => 'd-inline js-void-form', 'route' => ['quotation.destroy', encrypt($item->id)]]) !!}
                                                        <a class="dropdown-item text-danger confirm_dialog" href="#"><i class="ti ti-trash me-2"></i>{{ __('Delete') }}</a>
                                                        {!! Form::close() !!}
                                                    @endif
                                                </div>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-3">@include('partials.pagination', ['paginator' => $quotations])</div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('script-page')
<script>
$(function () {
    var $table = $('#quotationTable');
    if (!$table.length) return;

    // ส่งออก/คัดลอก/เลือกคอลัมน์ ตามเดิม ส่วนการค้นหาและแบ่งหน้าทำที่เซิร์ฟเวอร์
    var columns = ':visible:not(.qt-no-export)';
    $table.DataTable({
        ordering: false, paging: false, info: false, searching: false, dom: '<"p-3 pb-2"B>rt',
        buttons: [
            { extend: 'excelHtml5', text: @json(__('ส่งออก Excel')), exportOptions: { columns: columns } },
            { extend: 'copyHtml5', text: @json(__('คัดลอก')), exportOptions: { columns: columns } },
            { extend: 'colvis', text: @json(__('เลือกคอลัมน์')), columns: ':not(.qt-no-export)' }
        ]
    });

    $table.on('click', 'tbody tr[data-href]', function (e) {
        if ($(e.target).closest('a, button, form, .dropdown-menu').length || window.getSelection().toString()) return;
        if (e.ctrlKey || e.metaKey) { window.open(this.dataset.href, '_blank'); return; }
        window.location.href = this.dataset.href;
    });
});
</script>
@endpush
