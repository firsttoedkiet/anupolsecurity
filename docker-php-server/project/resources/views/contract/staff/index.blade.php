@extends('layouts.app')
@section('page-title')
    {{ __('สัญญาเจ้าหน้าที่') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('contract.index') }}">{{ __('Contract') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('สัญญาเจ้าหน้าที่') }}</li>
@endsection

@section('content')
    @include('contract.partials.list-card', [
        'listTitle' => __('สัญญาเจ้าหน้าที่'),
        'party' => $party,
        'contracts' => $contracts,
    ])
@endsection
