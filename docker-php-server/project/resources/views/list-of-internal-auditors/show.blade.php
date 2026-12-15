@extends('layouts.app')

@section('page-title')
    {{ __('internal auditor list title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('list-of-internal-auditors.index') }}">{{ __('internal auditor list title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-xl-11">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mb-0">{{ __('internal auditor list title') }}</h5>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('list-of-internal-auditors.print', ['internal_auditor_list' => $internalAuditorList->id]) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                            <i class="ti ti-printer"></i> {{ __('Print') }}
                        </a>
                        @if (Gate::check('edit list of internal auditors'))
                            <a href="{{ route('list-of-internal-auditors.edit', $internalAuditorList->id) }}" class="btn btn-sm btn-secondary">{{ __('Edit') }}</a>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <dl class="row mb-4">
                        <dt class="col-sm-3">{{ __('internal auditor list prepared by') }}</dt>
                        <dd class="col-sm-9">{{ $internalAuditorList->prepared_by ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('internal auditor list approved by') }}</dt>
                        <dd class="col-sm-9">{{ $internalAuditorList->approved_by ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('internal auditor list document date') }}</dt>
                        <dd class="col-sm-9">{{ $internalAuditorList->document_date?->format('d/m/Y') ?? '—' }}</dd>
                    </dl>

                    @php $line = 1; @endphp
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="align-middle text-center">{{ __('internal auditor list col no') }}</th>
                                    <th class="align-middle">{{ __('internal auditor list col full name') }}</th>
                                    <th class="align-middle">{{ __('internal auditor list col department') }}</th>
                                    <th class="align-middle">{{ __('internal auditor list col qualification') }}</th>
                                    <th class="align-middle">{{ __('internal auditor list col certification date') }}</th>
                                    <th class="align-middle">{{ __('internal auditor list col remarks') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($internalAuditorList->auditors ?? [] as $r)
                                    @if (is_array($r))
                                        @php
                                            $certRaw = $r['certification_date'] ?? '';
                                            $certShow = '';
                                            if ($certRaw !== '') {
                                                try {
                                                    $certShow = \Carbon\Carbon::parse($certRaw)->format('d/m/Y');
                                                } catch (\Throwable $e) {
                                                    $certShow = (string) $certRaw;
                                                }
                                            }
                                        @endphp
                                        <tr>
                                            <td class="text-center">{{ $line++ }}</td>
                                            <td>{{ $r['full_name'] ?? '' }}</td>
                                            <td>{{ $r['department'] ?? '' }}</td>
                                            <td>{!! nl2br(e($r['qualification_details'] ?? '')) !!}</td>
                                            <td>{{ $certShow }}</td>
                                            <td>{!! nl2br(e($r['remarks'] ?? '')) !!}</td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
