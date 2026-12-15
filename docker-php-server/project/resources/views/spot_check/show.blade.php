@extends('layouts.app')
@section('page-title')
    {{ __('Spot Check') }} - {{ __('Detail') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('spot-check.index') }}">{{ __('Spot Check') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('Detail') }}</a>
        </li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mb-0">{{ __('Spot Check Report') }} - {{ __('Detail') }}</h5>
                    <a href="{{ route('spot-check.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="ti ti-arrow-left align-text-bottom"></i> {{ __('Back') }}
                    </a>
                </div>
                <div class="card-body">
                    @if (($group['contributing_guard_count'] ?? 0) > 1)
                        <div class="alert alert-light border-info border mb-4" role="status">
                            <strong>{{ __('Collaborative patrol') }}</strong>
                            <span class="d-block mt-1 text-muted small">{{ __('Guards who recorded checks at this site on this date') }}:</span>
                            <span class="d-block fw-semibold">{{ implode(', ', $group['contributing_guard_names'] ?? []) }}</span>
                        </div>
                    @endif
                    {{-- สรุปข้อมูล --}}
                    <div class="row mb-4">
                        <div class="col-md-6 col-lg-4 mb-3">
                            <label class="text-muted small text-uppercase">{{ __('Guard') }}</label>
                            <p class="fw-semibold mb-0">{{ $group['guard_name'] }}</p>
                        </div>
                        <div class="col-md-6 col-lg-4 mb-3">
                            <label class="text-muted small text-uppercase">{{ __('Site') }}</label>
                            <p class="fw-semibold mb-0">{{ $group['site_name'] }}</p>
                        </div>
                        <div class="col-md-6 col-lg-4 mb-3">
                            <label class="text-muted small text-uppercase">{{ __('Date') }}</label>
                            <p class="fw-semibold mb-0">{{ $group['date_display'] }}</p>
                        </div>
                        <div class="col-md-6 col-lg-4 mb-3">
                            <label class="text-muted small text-uppercase">{{ __('Check In') }}</label>
                            <p class="fw-semibold mb-0">{{ $group['shift_text'] }}</p>
                        </div>
                        <div class="col-md-6 col-lg-4 mb-3">
                            <label class="text-muted small text-uppercase">{{ __('Progress') }}</label>
                            <p class="mb-0">
                                <span class="badge bg-light text-dark">
                                    {{ $group['checked_count'] }}/{{ $group['total_points'] }} {{ __('Points') }}
                                    @if (($group['round_count'] ?? 0) > 1)
                                        · {{ $group['round_count'] }} {{ __('Rounds') }}
                                    @endif
                                </span>
                            </p>
                        </div>
                    </div>

                    <hr class="my-4">

                    {{-- รายละเอียดแต่ละรอบ --}}
                    @php
                        $roundCount = max(1, $group['round_count'] ?? 0);
                    @endphp
                    @for ($r = 1; $r <= $roundCount; $r++)
                        <h6 class="mb-3">{{ __('Round') }} {{ $r }}</h6>
                        <div class="table-responsive mb-4">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>{{ __('Sub-site name') }}</th>
                                        <th>{{ __('Recorded by') }}</th>
                                        <th>{{ __('Date and time') }}</th>
                                        <th>{{ __('Notes') }}</th>
                                        <th style="min-width: 120px;">{{ __('Photo') }}</th>
                                        @if (Gate::check('manage spot check'))
                                            <th style="width: 140px;">{{ __('Action') }}</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($group['points'] as $point)
                                        @php
                                            $allChecks = $point['all_spot_checks'] ?? [];
                                            $checkCount = count($allChecks);
                                            $pointIdx = $checkCount - $r;
                                            $pc = $pointIdx >= 0 ? ($allChecks[$pointIdx] ?? null) : null;
                                        @endphp
                                        <tr>
                                            <td>
                                                @if ($pc)
                                                    <i class="ti ti-circle-check text-success me-1" title="{{ __('Checked') }}"></i>
                                                @endif
                                                {{ $point['sub_site_name'] }}
                                            </td>
                                            <td>
                                                @if ($pc && $pc->guardUser)
                                                    {{ $pc->guardUser->name }}
                                                @elseif ($pc)
                                                    —
                                                @else
                                                    —
                                                @endif
                                            </td>
                                            <td>
                                                @if ($pc && $pc->checked_at)
                                                    {{ $pc->checked_at->format('d/m/Y H:i') }}
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td>{{ $pc ? ($pc->notes ?? '-') : '-' }}</td>
                                            <td>
                                                @if ($pc && $pc->photo)
                                                    <a href="{{ asset('storage/upload/spot-check/' . $pc->photo) }}" target="_blank" rel="noopener noreferrer" class="d-inline-block">
                                                        <img src="{{ asset('storage/upload/spot-check/' . $pc->photo) }}" alt="{{ __('Photo') }}" class="rounded img-thumbnail" style="max-width: 80px; max-height: 80px; object-fit: cover;">
                                                    </a>
                                                    <a href="{{ asset('storage/upload/spot-check/' . $pc->photo) }}" target="_blank" rel="noopener noreferrer" class="btn btn-link btn-sm p-0 ms-1">
                                                        {{ __('View') }}
                                                    </a>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            @if (Gate::check('manage spot check'))
                                                <td>
                                                    @if ($pc)
                                                        <button type="button" class="btn btn-link btn-sm text-primary p-0 me-2"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#editSpotCheckModal{{ $pc->id }}"
                                                            title="{{ __('Edit') }}">
                                                            <i class="ti ti-pencil"></i>
                                                        </button>
                                                        {{ Form::open(['route' => ['spot-check.destroy', encrypt($pc->id)], 'method' => 'DELETE', 'class' => 'd-inline', 'onsubmit' => 'return confirm("' . __('Are you sure?') . '");']) }}
                                                        <button type="submit" class="btn btn-link btn-sm text-danger p-0" data-bs-toggle="tooltip" title="{{ __('Delete') }}">
                                                            <i data-feather="trash-2"></i>
                                                        </button>
                                                        {{ Form::close() }}

                                                        <div class="modal fade" id="editSpotCheckModal{{ $pc->id }}" tabindex="-1"
                                                            aria-labelledby="editSpotCheckModalLabel{{ $pc->id }}" aria-hidden="true">
                                                            <div class="modal-dialog">
                                                                <div class="modal-content">
                                                                    {{ Form::open(['route' => ['spot-check.update', encrypt($pc->id)], 'method' => 'put']) }}
                                                                    <div class="modal-header">
                                                                        <h5 class="modal-title" id="editSpotCheckModalLabel{{ $pc->id }}">{{ __('Edit') }} — {{ $point['sub_site_name'] }}</h5>
                                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                                    </div>
                                                                    <div class="modal-body">
                                                                        <div class="mb-3">
                                                                            <label class="form-label">{{ __('Date and time') }}</label>
                                                                            <input type="datetime-local" name="checked_at" class="form-control @error('checked_at') is-invalid @enderror"
                                                                                value="{{ old('checked_at', $pc->checked_at ? $pc->checked_at->timezone(config('app.timezone'))->format('Y-m-d\TH:i') : '') }}"
                                                                                required>
                                                                            @error('checked_at')
                                                                                <div class="invalid-feedback">{{ $message }}</div>
                                                                            @enderror
                                                                        </div>
                                                                        <input type="hidden" name="status" value="{{ old('status', $pc->status ?? 'normal') }}">
                                                                        <div class="mb-0">
                                                                            <label class="form-label">{{ __('Notes') }}</label>
                                                                            <textarea name="notes" class="form-control @error('notes') is-invalid @enderror" rows="4">{{ old('notes', $pc->notes) }}</textarea>
                                                                            @error('notes')
                                                                                <div class="invalid-feedback">{{ $message }}</div>
                                                                            @enderror
                                                                        </div>
                                                                    </div>
                                                                    <div class="modal-footer">
                                                                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                                                                        <button type="submit" class="btn btn-primary">{{ __('Update') }}</button>
                                                                    </div>
                                                                    {{ Form::close() }}
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endfor
                </div>
            </div>
        </div>
    </div>
@endsection
