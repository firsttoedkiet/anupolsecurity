@extends('layouts.app')
@push('css-page')
    <link rel="stylesheet" href="{{ asset('css/marketing-ui.css') }}?v=20261224e">
@endpush
@section('page-title')
    {{ __('Dashboard') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item" aria-current="page">{{ __('Dashboard') }}</li>
@endsection

@section('content')
    @php
        $dashboardMode = $result['dashboardMode'] ?? 'default';
        $showCompanyOverview = !empty($result['showCompanyOverview']);
        $showScheduleCalendar = !empty($result['showScheduleCalendar']);
        $isRoleDedicated = in_array($dashboardMode, ['patrol', 'marketing', 'mk_manager', 'operations', 'hr', 'finance', 'procurement', 'warehouse'], true);
    @endphp
    <div class="row">
        @if (auth()->user()->type == 'security guard')
            <div class="col-lg-12 col-md-12 mb-3 text-end">
                <a class="btn btn-secondary {{ empty($canClokin) ? '' : 'disabled' }} "
                    href="{{ empty($canClokin) ? route('punch', ['type' => 'in']) : '#!' }}"
                    data-title="{{ __('Clock In') }}">
                    {{ __('Clock In') }}</a>
                <a class="btn btn-secondary  {{ empty($canClokin) ? 'disabled' : '' }}"
                    href="{{ empty($canClokin) ? '#!' : route('punch', ['aid' => $canClokin, 'type' => 'out']) }}"
                    data-title="{{ __('Clock Out') }}"> {{ __('Clock Out') }}</a>
            </div>
        @endif

        @if ($showCompanyOverview)
            <div class="col-lg-3 col-md-6">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="avtar bg-light-secondary">
                                    <i class="ti ti-users f-24"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <p class="mb-1">{{ __('Total Guard') }}</p>
                                <div class="d-flex align-items-center justify-content-between">
                                    <h4 class="mb-0">{{ $result['totalGuards'] }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="avtar bg-light-warning">
                                    <i class="ti ti-package f-24"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <p class="mb-1">{{ __('Total Client') }}</p>
                                <div class="d-flex align-items-center justify-content-between">
                                    <h4 class="mb-0">{{ $result['totalClients'] }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="avtar bg-light-primary">
                                    <i class="ti ti-history f-24"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <p class="mb-1">{{ __('Today Leave') }}</p>
                                <div class="d-flex align-items-center justify-content-between">
                                    <h4 class="mb-0">{{ $result['todayLeaves'] }}</h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @if (!empty($result['showDashboardExpense']))
            <div class="col-lg-3 col-md-6">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="avtar bg-light-danger">
                                    <i class="ti ti-credit-card f-24"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <p class="mb-1">{{ __('Total Expense') }}</p>
                                <div class="d-flex align-items-center justify-content-between">
                                    <h4 class="mb-0">{{ @$settings['CURRENCY_SYMBOL'] }}<span
                                            class="count">{{ number_format((float) ($result['totalExpense'] ?? 0), 2, '.', ',') }}</span>
                                    </h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            @if (!empty($roleDashboard['heading']))
                @include('dashboard.partials.role_section', ['roleDashboard' => $roleDashboard])
            @endif
        @elseif ($isRoleDedicated)
            @include('dashboard.partials.role_section', ['roleDashboard' => $roleDashboard ?? []])
        @else
            <div class="col-lg-4 col-md-6">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="avtar bg-light-secondary">
                                    <i class="ti ti-users f-24"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <p class="mb-1">{{ __('Total Guard') }}</p>
                                <h4 class="mb-0">{{ $result['totalGuards'] }}</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="avtar bg-light-warning">
                                    <i class="ti ti-package f-24"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <p class="mb-1">{{ __('Total Client') }}</p>
                                <h4 class="mb-0">{{ $result['totalClients'] }}</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-12">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <div class="avtar bg-light-primary">
                                    <i class="ti ti-history f-24"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <p class="mb-1">{{ __('Today Leave') }}</p>
                                <h4 class="mb-0">{{ $result['todayLeaves'] }}</h4>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if (!empty($result['showDashboardExpense']))
        <div class="col-lg-12 col-md-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between">
                        <div>
                            <h5 class="mb-1">{{ __('Analysis Report') }}</h5>
                            <p class="text-muted mb-2">{{ __('Expense Overview') }}</p>
                        </div>

                    </div>
                    <div id="expenseByMonth"></div>
                </div>
            </div>
        </div>
        @endif

        @if ($showScheduleCalendar)
        <div class="col-lg-12 col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-1">{{ __('Schedule') }}</h5>
                </div>

                <div class="card-body">
                    <div id="calendar" class="calendar"></div>
                </div>
            </div>
        </div>
        @endif
    </div>



    <div class="modal fade" id="calendar-modal" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header justify-content-between align-items-center">
                    <h3 class="calendar-modal-title f-w-600 text-truncate">Modal title</h3>
                    <a href="#" class="avtar avtar-s btn-link-danger btn-pc-default" data-bs-dismiss="modal">
                        <i class="ti ti-x f-20"></i>
                    </a>
                </div>
                <div class="modal-body">
                    <div class="d-flex">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-xs bg-light-secondary">
                                <i class="ti ti-heading f-20"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h5 class="mb-1"><b>{{ __('Title') }}</b></h5>
                            <p class="pc-event-title text-muted"></p>
                        </div>
                    </div>
                    <div class="d-flex pc-event-assignment-row">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-xs bg-light-primary">
                                <i class="ti ti-user f-20"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h5 class="mb-1"><b>{{ __('Schedule of') }}</b></h5>
                            <p class="pc-event-assignment text-muted"></p>
                        </div>
                    </div>
                    <div class="d-flex">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-xs bg-light-warning">
                                <i class="ti ti-map-pin f-20"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h5 class="mb-1"><b>{{ __('Location') }}</b></h5>
                            <p class="pc-event-location text-muted"></p>
                        </div>
                    </div>
                    <div class="d-flex">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-xs bg-light-danger">
                                <i class="ti ti-calendar-event f-20"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h5 class="mb-1"><b>{{ __('Start Date') }}</b></h5>
                            <p class="pc-event-date text-muted"></p>
                        </div>
                    </div>
                    <div class="d-flex">
                        <div class="flex-shrink-0">
                            <div class="avtar avtar-xs bg-light-info">
                                <i class="ti ti-clock f-20"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3">
                            <h5 class="mb-1"><b>{{ __('End time') }}</b></h5>
                            <p class="pc-event-end-date text-muted"></p>
                        </div>
                    </div>

                </div>
                <div class="modal-footer justify-content-between">
                    <div id="pc_event_show"></div>
                    <div class="flex-grow-1 text-end">
                        <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script-page')
    @if (!empty($result['showScheduleCalendar']))
    <script>
        var eventData = {!! json_encode($eventData) !!};
    </script>
    <script src="{{ asset('assets/js/plugins/index.global.min.js') }}"></script>
    <script src="{{ asset('assets/js/pages/calendar.js') }}?v=2"></script>
    @endif
    @if (!empty($result['showDashboardExpense']))
    <script>
        function formatDashboardExpenseValue(val) {
            if (val === undefined || val === null || (typeof val === 'number' && isNaN(val))) return '';
            return Number(val).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
        var options = {
            chart: {
                type: 'area',
                height: 450,
                toolbar: {
                    show: false
                }
            },
            colors: ['#e74c3c'],
            dataLabels: {
                enabled: false
            },
            legend: {
                show: true,
                position: 'top'
            },
            markers: {
                size: 1,
                colors: ['#fff'],
                strokeColors: ['#e74c3c'],
                strokeWidth: 1,
                shape: 'circle',
                hover: {
                    size: 4
                }
            },
            stroke: {
                width: 2,
                curve: 'smooth'
            },
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    type: 'vertical',
                    inverseColors: false,
                    opacityFrom: 0.5,
                    opacityTo: 0
                }
            },
            grid: {
                show: false
            },
            series: [{
                name: "{{ __('Total Expense') }}",
                data: {!! json_encode(@$result['expenseByMonth']['expense']) !!}
            }],
            xaxis: {
                categories: {!! json_encode(@$result['expenseByMonth']['label']) !!},
                tooltip: {
                    enabled: false
                },
                labels: {
                    hideOverlappingLabels: true
                },
                axisBorder: {
                    show: false
                },
                axisTicks: {
                    show: false
                }
            },
            yaxis: {
                labels: {
                    formatter: function (val) {
                        return formatDashboardExpenseValue(val);
                    }
                }
            },
            tooltip: {
                y: {
                    formatter: function (val) {
                        return formatDashboardExpenseValue(val);
                    }
                }
            }
        };

        var chart = new ApexCharts(document.querySelector('#expenseByMonth'), options);
        chart.render();
    </script>
    @endif
@endpush
