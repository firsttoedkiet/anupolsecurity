@extends('layouts.app')
@section('page-title')
    {{ __('สัญญาลูกค้า') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('contract.index') }}">{{ __('Contract') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('สัญญาลูกค้า') }}</li>
@endsection

@section('content')
    @include('contract.partials.list-card', [
        'listTitle' => __('สัญญาลูกค้า'),
        'party' => $party,
        'contracts' => $contracts,
    ])
@endsection
