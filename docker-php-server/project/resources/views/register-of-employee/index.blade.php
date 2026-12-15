@extends('layouts.app')
@section('page-title')
    {{ __('permanent employee register title') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('permanent employee register title') }}</li>
    </ul>
@endsection

@section('content')
    @php
        $f = $filters ?? [];
        $fs = $f['filter_source'] ?? '';
        $printQuery = array_filter([
            'filter_source' => $f['filter_source'] ?? null,
            'filter_zone_id' => $f['filter_zone_id'] ?? null,
            'filter_client_user_id' => $f['filter_client_user_id'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');
    @endphp
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('permanent employee register title') }}</h5>
                        </div>
                        <div class="col-auto d-flex flex-wrap gap-2 align-items-center">
                            @if (Gate::check('manage permanent employee register'))
                                <a href="{{ route('register-of-employee.print', $printQuery) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                    <i class="ti ti-printer"></i> {{ __('Print') }}
                                </a>
                            @endif
                            @if (Gate::check('create permanent employee register'))
                                <a href="{{ route('register-of-employee.create') }}" class="btn btn-secondary">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('Create') }}
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="card-body pt-0">
                    {{ Form::open(['method' => 'GET', 'route' => 'register-of-employee.index', 'class' => 'row g-2 align-items-end mb-3 p-3 rounded border']) }}
                    <div class="col-12 col-md-3">
                        <label class="form-label mb-0">{{ __('permanent employee register field source') }}</label>
                        {{ Form::select(
                            'filter_source',
                            [
                                '' => __('permanent employee register filter any'),
                                'all' => __('permanent employee register short all'),
                                'zone' => __('permanent employee register source zone'),
                                'client' => __('permanent employee register source client'),
                            ],
                            $fs,
                            ['class' => 'form-control form-control-sm', 'id' => 'filter_source'],
                        ) }}
                    </div>
                    <div class="col-12 col-md-3" id="filter_zone_wrap" style="display: {{ $fs === 'zone' ? 'block' : 'none' }};">
                        <label class="form-label mb-0">{{ __('permanent employee register select zone') }}</label>
                        {{ Form::select(
                            'filter_zone_id',
                            ['' => __('Select')] + $zones->pluck('name', 'id')->all(),
                            $f['filter_zone_id'] ?? null,
                            ['class' => 'form-control form-control-sm'],
                        ) }}
                    </div>
                    <div class="col-12 col-md-3" id="filter_client_wrap" style="display: {{ $fs === 'client' ? 'block' : 'none' }};">
                        <label class="form-label mb-0">{{ __('permanent employee register select client') }}</label>
                        {{ Form::select(
                            'filter_client_user_id',
                            ['' => __('Select')] + $clients->pluck('name', 'id')->all(),
                            $f['filter_client_user_id'] ?? null,
                            ['class' => 'form-control form-control-sm'],
                        ) }}
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-sm btn-secondary">{{ __('Filter') }}</button>
                        <a href="{{ route('register-of-employee.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('Reset filters') }}</a>
                    </div>
                    {{ Form::close() }}

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th width="56">No.</th>
                                    <th>{{ __('permanent employee register col source') }}</th>
                                    <th>{{ __('permanent employee register field date joined') }}</th>
                                    <th>{{ __('permanent employee register field employee code') }}</th>
                                    <th>{{ __('permanent employee register field full name') }}</th>
                                    <th>{{ __('permanent employee register field work unit') }}</th>
                                    <th width="160">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($entries as $row)
                                    <tr>
                                        <td>{{ $entries->firstItem() + $loop->index }}</td>
                                        <td>{{ $row->displaySourceLabel() }}</td>
                                        <td>{{ $row->date_joined?->format('d/m/Y') ?? '-' }}</td>
                                        <td>{{ $row->employee_code }}</td>
                                        <td>{{ \Illuminate\Support\Str::limit($row->full_name, 40) }}</td>
                                        <td>{{ $row->work_unit ? \Illuminate\Support\Str::limit($row->work_unit, 28) : '-' }}</td>
                                        <td>
                                            <a href="{{ route('register-of-employee.show', $row->id) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                            @if (Gate::check('edit permanent employee register'))
                                                <a href="{{ route('register-of-employee.edit', $row->id) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                            @endif
                                            @if (Gate::check('delete permanent employee register'))
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['register-of-employee.destroy', $row->id], 'class' => 'd-inline']) !!}
                                                <a href="#" class="avtar avtar-xs btn-link-danger confirm_dialog" title="{{ __('Delete') }}"><i data-feather="trash-2"></i></a>
                                                {!! Form::close() !!}
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-4">{{ __('ไม่พบข้อมูล') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($entries->hasPages())
                        <div class="d-flex justify-content-center mt-3">
                            {{ $entries->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script-page')
<script>
(function () {
    var sel = document.getElementById('filter_source');
    var wz = document.getElementById('filter_zone_wrap');
    var wc = document.getElementById('filter_client_wrap');
    if (!sel || !wz || !wc) return;
    function sync() {
        var v = sel.value;
        wz.style.display = (v === 'zone') ? 'block' : 'none';
        wc.style.display = (v === 'client') ? 'block' : 'none';
    }
    sel.addEventListener('change', sync);
    sync();
})();
</script>
@endpush
