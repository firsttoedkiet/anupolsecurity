@extends('layouts.app')

@section('page-title')
    {{ __('View') }} — {{ __('management plan document title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('management-plan.index') }}">{{ __('management plan document title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-xl-12">
            <div class="card mb-3 d-print-none">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h5 class="mb-0">{{ __('management plan document title') }}</h5>
                    <div class="d-flex flex-wrap gap-1">
                        <a href="{{ route('management-plan.print', $record->id) }}" target="_blank" class="btn btn-sm btn-secondary"><i class="ti ti-printer"></i> {{ __('Print') }}</a>
                        @if (Gate::check('edit management plan document'))
                            <a href="{{ route('management-plan.edit', $record->id) }}" class="btn btn-sm btn-secondary"><i class="ti ti-edit"></i> {{ __('Edit') }}</a>
                        @endif
                        <a href="{{ route('management-plan.index') }}" class="btn btn-sm btn-light border">{{ __('Back') }}</a>
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-body p-0 overflow-auto">
                    <style>
                        .mp-doc { font-family: 'Sarabun', 'TH Sarabun New', sans-serif; font-size: 13px; color: #000; }
                        .mp-title { text-align: center; font-weight: bold; font-size: 16px; margin: 6px 0 10px 0; }
                        .mp-box-empty {
                            display: inline-block;
                            width: 20px;
                            height: 12px;
                            border: 2px solid #ed7d31;
                            margin-right: 6px;
                            vertical-align: middle;
                        }
                        .mp-box-filled {
                            display: inline-block;
                            width: 20px;
                            height: 12px;
                            background-color: #ed7d31;
                            border: 2px solid #ed7d31;
                            margin-right: 6px;
                            vertical-align: middle;
                        }
                        table.mp-matrix { border-collapse: collapse; width: 100%; margin-top: 8px; border: 1px solid #000; }
                        table.mp-matrix th, table.mp-matrix td { border: 1px solid #000; padding: 2px 4px; vertical-align: middle; }
                        table.mp-matrix th.mp-left-h, table.mp-matrix td.mp-left-h { text-align: left !important; }
                        .mp-plan-cell { background: #ffff00 !important; text-align: center; font-size: 10px; }
                        .mp-exec-cell { background: #fff !important; text-align: center; font-size: 10px; font-weight: bold; }
                        .mp-exec-plain { background: #fff !important; border: 1px solid #000 !important; }
                        .mp-left { text-align: left !important; }
                    </style>
                    <div class="mp-wrapper mx-auto" style="min-width: 1000px; max-width: 297mm; background: #fff; padding: 10mm;">
                        @include('partials.print-company-letterhead-settings', [
                            'letterheadLogoMaxHeight' => '90px',
                            'letterheadCertMaxHeight' => '54px',
                        ])

                        <div class="mp-doc">
                            <div class="mp-title">{{ __('mp_print_title') }}</div>

                            <div class="d-flex justify-content-between align-items-center mb-2" style="font-size: 13px;">
                                <span>
                                    {!! $record->cat_quality_policy ? '<span class="mp-box-filled"></span>' : '<span class="mp-box-empty"></span>' !!} {{ __('mp_cat_quality_policy') }}
                                </span>
                                <span>
                                    {!! $record->cat_risk_management ? '<span class="mp-box-filled"></span>' : '<span class="mp-box-empty"></span>' !!} {{ __('mp_cat_risk_management') }}
                                </span>
                                <span>
                                    {!! $record->cat_change_support ? '<span class="mp-box-filled"></span>' : '<span class="mp-box-empty"></span>' !!} {{ __('mp_cat_change_support') }}
                                </span>
                            </div>

                            <table style="width:100%; border-collapse:collapse; margin-bottom: 8px; border: 1px solid #000;">
                                <tr style="text-align: center;">
                                    <td style="border: 1px solid #000; width: 15%; padding: 4px;">{{ __('mp_field_objective') }} :</td>
                                    <td style="border: 1px solid #000; width: 35%; padding: 4px;">{{ $record->objective }}</td>
                                    <td style="border: 1px solid #000; width: 15%; padding: 4px;">{{ __('mp_field_department') }}</td>
                                    <td style="border: 1px solid #000; width: 35%; padding: 4px;">{{ $record->department_unit }}</td>
                                </tr>
                                <tr style="text-align: center;">
                                    <td style="border: 1px solid #000; padding: 4px;">{{ __('mp_field_indicator') }}</td>
                                    <td style="border: 1px solid #000; padding: 4px;">{{ $record->indicator_1 }}</td>
                                    <td style="border: 1px solid #000; padding: 4px;">{{ __('mp_field_goal') }}</td>
                                    <td style="border: 1px solid #000; padding: 4px;">{{ $record->goal_1 }}</td>
                                </tr>
                                <tr style="text-align: center;">
                                    <td style="border: 1px solid #000; padding: 4px;">{{ __('mp_field_indicator') }}</td>
                                    <td style="border: 1px solid #000; padding: 4px;">{{ $record->indicator_2 }}</td>
                                    <td style="border: 1px solid #000; padding: 4px;">{{ __('mp_field_goal') }}</td>
                                    <td style="border: 1px solid #000; padding: 4px;">{{ $record->goal_2 }}</td>
                                </tr>
                            </table>

                            @include('management-plan.partials.tasks-timeline-matrix', [
                                'mpTimelineTasks' => $record->tasks,
                            ])
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
