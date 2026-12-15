@extends('layouts.app')

@section('page-title')
    {{ __('unit asset register menu') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('unit-asset-register.index') }}">{{ __('unit asset register menu') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@section('content')
    @php
        use Illuminate\Support\Facades\Storage;
        $uarImages = is_array($register->images) ? $register->images : [];
    @endphp
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('unit asset register document title') }}</h5>
                        </div>
                        <div class="col-auto d-flex gap-2">
                            <a href="{{ route('unit-asset-register.print', $register->id) }}" target="_blank" class="btn btn-sm btn-primary">
                                <i class="ti ti-printer"></i> {{ __('Print') }}
                            </a>
                            @if (Gate::check('edit unit asset register'))
                                <a href="{{ route('unit-asset-register.edit', $register->id) }}" class="btn btn-sm btn-secondary">{{ __('Edit') }}</a>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-3">{{ __('unit asset register field company') }}</dt>
                        <dd class="col-sm-9">{{ $register->company_name }}</dd>
                        <dt class="col-sm-3">{{ __('unit asset register field unit') }}</dt>
                        <dd class="col-sm-9">{{ $register->unit_name }}</dd>
                        <dt class="col-sm-3">{{ __('unit asset register field check date') }}</dt>
                        <dd class="col-sm-9">{{ $register->check_date?->format('d/m/Y') ?? '—' }}</dd>
                        <dt class="col-sm-3">{{ __('unit asset register field inspector') }}</dt>
                        <dd class="col-sm-9">{{ $register->inspector_name ?: '—' }}</dd>
                    </dl>
                    @if (count($uarImages) > 0)
                        <hr>
                        <h6 class="mb-2">{{ __('unit asset register field attachments') }}</h6>
                        <div class="row g-2">
                            @foreach ($uarImages as $path)
                                @if (is_string($path) && $path !== '' && Storage::disk('public')->exists($path))
                                    <div class="col-6 col-md-4 col-lg-3">
                                        <a href="{{ Storage::disk('public')->url($path) }}" target="_blank" rel="noopener">
                                            <img src="{{ Storage::disk('public')->url($path) }}" alt="" class="img-fluid rounded border w-100" style="max-height: 160px; object-fit: contain;">
                                        </a>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endif
                    <hr>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>{{ __('unit asset register col no') }}</th>
                                    <th>{{ __('unit asset register col item') }}</th>
                                    <th>{{ __('unit asset register col quantity') }}</th>
                                    <th>{{ __('unit asset register col normal') }}</th>
                                    <th>{{ __('unit asset register col damaged') }}</th>
                                    <th>{{ __('unit asset register col lost') }}</th>
                                    <th>{{ __('unit asset register col remarks') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($register->lines as $ln)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $ln->item_name }}</td>
                                        <td>{{ $ln->quantity }}</td>
                                        <td>{{ $ln->qty_normal }}</td>
                                        <td>{{ $ln->qty_damaged }}</td>
                                        <td>{{ $ln->qty_lost }}</td>
                                        <td>{{ $ln->remarks ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
