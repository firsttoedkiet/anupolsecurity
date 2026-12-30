@extends('layouts.app')

@section('page-title')
    {{ __('document_settings.title') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item active">{{ __('document_settings.title') }}</li>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row">
        <div class="col-lg-7">
            {{ Form::open(['route' => 'document-settings.store', 'method' => 'post']) }}
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('document_settings.letterhead_section') }}</h5>
                    <small class="text-muted">{{ __('document_settings.letterhead_hint') }}</small>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            {{ Form::label('document_letterhead_logo_max_px', __('document_settings.logo_max_px'), ['class' => 'form-label']) }}
                            {{ Form::number('document_letterhead_logo_max_px', $settings['document_letterhead_logo_max_px'] ?? 115, ['class' => 'form-control', 'min' => 40, 'max' => 200, 'required' => true]) }}
                        </div>
                        <div class="col-md-6">
                            {{ Form::label('document_letterhead_cert_max_px', __('document_settings.cert_max_px'), ['class' => 'form-label']) }}
                            {{ Form::number('document_letterhead_cert_max_px', $settings['document_letterhead_cert_max_px'] ?? 66, ['class' => 'form-control', 'min' => 24, 'max' => 120, 'required' => true]) }}
                        </div>
                        <div class="col-md-6">
                            {{ Form::label('document_letterhead_logo_col_width_px', __('document_settings.logo_col_width_px'), ['class' => 'form-label']) }}
                            {{ Form::number('document_letterhead_logo_col_width_px', $settings['document_letterhead_logo_col_width_px'] ?? 112, ['class' => 'form-control', 'min' => 60, 'max' => 180, 'required' => true]) }}
                        </div>
                        <div class="col-md-6">
                            {{ Form::label('document_letterhead_cert_col_width_px', __('document_settings.cert_col_width_px'), ['class' => 'form-label']) }}
                            {{ Form::number('document_letterhead_cert_col_width_px', $settings['document_letterhead_cert_col_width_px'] ?? 132, ['class' => 'form-control', 'min' => 60, 'max' => 180, 'required' => true]) }}
                        </div>
                        <div class="col-md-6">
                            {{ Form::label('document_letterhead_name_th_font_rem', __('document_settings.name_th_font_rem'), ['class' => 'form-label']) }}
                            {{ Form::number('document_letterhead_name_th_font_rem', $settings['document_letterhead_name_th_font_rem'] ?? 1.45, ['class' => 'form-control', 'step' => '0.01', 'min' => 0.8, 'max' => 2.5, 'required' => true]) }}
                        </div>
                        <div class="col-md-6">
                            {{ Form::label('document_letterhead_name_en_font_rem', __('document_settings.name_en_font_rem'), ['class' => 'form-label']) }}
                            {{ Form::number('document_letterhead_name_en_font_rem', $settings['document_letterhead_name_en_font_rem'] ?? 1.12, ['class' => 'form-control', 'step' => '0.01', 'min' => 0.8, 'max' => 2.5, 'required' => true]) }}
                        </div>
                        <div class="col-md-6">
                            {{ Form::label('document_letterhead_address_font_px', __('document_settings.address_font_px'), ['class' => 'form-label']) }}
                            {{ Form::number('document_letterhead_address_font_px', $settings['document_letterhead_address_font_px'] ?? 13, ['class' => 'form-control', 'min' => 9, 'max' => 18, 'required' => true]) }}
                        </div>
                        <div class="col-md-6">
                            {{ Form::label('document_print_font_px', __('document_settings.body_font_px'), ['class' => 'form-label']) }}
                            {{ Form::number('document_print_font_px', $settings['document_print_font_px'] ?? 12, ['class' => 'form-control', 'min' => 9, 'max' => 16, 'required' => true]) }}
                            <small class="text-muted">{{ __('document_settings.body_font_hint') }}</small>
                        </div>
                    </div>
                </div>
                <div class="card-footer text-end">
                    <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                </div>
            </div>
            {{ Form::close() }}
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('document_settings.preview') }}</h5>
                </div>
                <div class="card-body bg-white document-letterhead-preview" style="font-family: Sarabun, 'TH Sarabun New', Tahoma, sans-serif; overflow-x: auto;">
                    <div style="min-width: 720px;">
                        @include('partials.print-company-letterhead-settings')
                    </div>
                    <p class="small text-muted mb-0 mt-2">{{ __('document_settings.preview_note') }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-12">
            <div class="card table-card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('document_settings.document_list') }}</h5>
                    <small class="text-muted">
                        {{ __('document_settings.document_list_hint') }}
                        @php $docListCount = is_countable($documentTemplates ?? null) ? count($documentTemplates) : 0; @endphp
                        @if ($docListCount > 0)
                            — {{ __('document_settings.document_list_count', ['count' => $docListCount]) }}
                        @endif
                    </small>
                </div>
                <div class="card-body pt-0">
                    <div class="dt-responsive">
                        <div class="table-responsive">
                        <table class="table table-hover" id="document-settings-list-table">
                            <thead>
                                <tr>
                                    <th>{{ __('document_settings.document_name') }}</th>
                                    <th>{{ __('document_settings.document_desc') }}</th>
                                    <th>{{ __('document_settings.print_apply_col') }}</th>
                                    <th>{{ __('Action') }}</th>
                                    <th class="d-none">{{ __('Search') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($documentTemplates ?? [] as $tplKey => $tpl)
                                    @php
                                        $docSearchIndex = trim(
                                            ($tpl['label'] ?? $tplKey).' '
                                            .($tpl['description'] ?? '').' '
                                            .($tpl['search_keywords'] ?? '').' '
                                            .str_replace('-', ' ', $tplKey)
                                        );
                                    @endphp
                                    <tr>
                                        <td class="fw-semibold">{{ $tpl['label'] ?? $tplKey }}</td>
                                        <td class="text-muted">{{ $tpl['description'] ?? '' }}</td>
                                        <td>
                                            @if (! empty($tpl['print_applied']))
                                                <span class="badge bg-success">{{ __('document_settings.print_applied_yes') }}</span>
                                            @else
                                                <span class="badge bg-light text-muted">{{ __('document_settings.print_applied_pending') }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if (! empty($tpl['layout_enabled']))
                                                <a href="{{ route('document-settings.layout.edit', ['key' => $tplKey]) }}" class="btn btn-sm btn-outline-primary">
                                                    {{ __('document_settings.edit_layout') }}
                                                </a>
                                            @endif
                                        </td>
                                        <td class="d-none">{{ $docSearchIndex }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('css-page')
    <style>
        #document-settings-list-table_wrapper .dataTables_length label,
        #document-settings-list-table_wrapper .dataTables_filter label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0;
            font-weight: 400;
        }

        #document-settings-list-table_wrapper .dataTables_filter input {
            margin-left: 0;
            width: 100%;
            max-width: 280px;
        }

        #document-settings-list-table_wrapper > .row:first-child {
            margin-bottom: 0.75rem;
        }
    </style>
@endpush

@push('script-page')
    <script>
        $(function () {
            if (!$.fn.dataTable) {
                return;
            }
            var $table = $('#document-settings-list-table');
            if (!$table.length || $.fn.dataTable.isDataTable($table[0])) {
                return;
            }
            $table.DataTable({
                scrollX: false,
                ordering: true,
                order: [[0, 'asc']],
                pageLength: 25,
                lengthMenu: [[10, 25, 50, -1], [10, 25, 50, @json(__('All'))]],
                stateSave: false,
                dom: "<'row align-items-center'<'col-sm-6 col-md-4'l><'col-sm-6 col-md-8'f>>rtip",
                language: {
                    search: @json(__('document_settings.search_documents')).concat(':'),
                    lengthMenu: @json(__('document_settings.dt_length_menu')),
                    info: @json(__('document_settings.dt_info')),
                    infoEmpty: @json(__('document_settings.dt_info_empty')),
                    zeroRecords: @json(__('document_settings.search_no_results')),
                    paginate: {
                        first: @json(__('First')),
                        last: @json(__('Last')),
                        next: @json(__('Next')),
                        previous: @json(__('Previous')),
                    },
                },
                columnDefs: [
                    { orderable: false, targets: [2, 3] },
                    { visible: false, searchable: true, targets: [4] },
                ],
                initComplete: function () {
                    var $filterInput = $('#document-settings-list-table_wrapper .dataTables_filter input');
                    $filterInput.addClass('form-control form-control-sm');
                    $filterInput.attr('placeholder', @json(__('document_settings.search_documents_placeholder')));
                },
            });
        });
    </script>
@endpush
