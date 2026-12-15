@extends('layouts.app')
@section('page-title')
    {{ __('Contract Clause Settings') }} - {{ $item->name ?: __('(No name)') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('contract-settings.index') }}">{{ __('Contract Clause Settings') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Show') }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="d-print-none card mb-3">
                <div class="card-body p-3">
                    <ul class="list-inline ms-auto mb-0 d-flex justify-content-end flex-wrap">
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('contract-settings.index') }}" class="avtar avtar-s btn-link-secondary"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Back') }}">
                                <i class="ph-duotone ph-arrow-circle-left f-22"></i>
                            </a>
                        </li>
                        @can('edit contract template')
                        <li class="list-inline-item align-bottom me-2">
                            <a href="{{ route('contract-settings.edit', encrypt($item->id)) }}" class="avtar avtar-s btn-link-secondary"
                                data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit') }}">
                                <i class="ph-duotone ph-pencil-simple f-22"></i>
                            </a>
                        </li>
                        @endcan
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-sm-12">
            <div id="document-print" class="card bg-white">
                <div class="card-body p-4" style="font-family: 'Sarabun', sans-serif; font-size: 14px; line-height: 1.8; text-indent: 0;">
                    <h4 class="mb-4">{{ $item->name ?: __('(No name)') }}</h4>

                    <h6 class="fw-bold">{{ __('Clause 2. Working Days and Hours') }}</h6>
                    @if($item->contract_clause_2_1)<p class="mb-2">2.1 {{ $item->contract_clause_2_1 }}</p>@endif
                    @if($item->contract_clause_2_2)<p class="mb-2">2.2 {{ $item->contract_clause_2_2 }}</p>@endif
                    @if($item->contract_clause_2_3)<p class="mb-2">2.3 {{ $item->contract_clause_2_3 }}</p>@endif
                    @if($item->contract_clause_2_4)<p class="mb-2">2.4 {{ $item->contract_clause_2_4 }}</p>@endif
                    @if($item->contract_clause_2_5)<p class="mb-2">2.5 {!! nl2br(e($item->contract_clause_2_5)) !!}</p>@endif

                    @if($item->contract_clause3_transfer)
                        <h6 class="fw-bold mt-3">{{ __('Clause 3. Transfer Request by Permanent Unit') }}</h6>
                        <p class="mb-2">{{ $item->contract_clause3_transfer }}</p>
                    @endif

                    @foreach($item->clauseItems as $clause)
                        @if($clause->content)
                            <h6 class="fw-bold mt-3">{{ $clause->title ?: '' }}</h6>
                            <p class="mb-2">{!! nl2br(e($clause->content)) !!}</p>
                        @endif
                    @endforeach

                    @if($item->contract_clause_closing)
                        <p class="mb-2 mt-3">{!! nl2br(e($item->contract_clause_closing)) !!}</p>
                    @endif

                    @if($item->contract)
                        <div class="mt-3">{!! $item->contract !!}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
