@extends('layouts.app')
@php
use Collective\Html\FormFacade as Form;
$withdrawDateValue = $withdrawal->withdraw_date
    ? $withdrawal->withdraw_date->format('Y-m-d')
    : '';
@endphp
@section('page-title')
    {{ __('แก้ไขข้อมูลเบิกเงิน') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('withdraw-money.index') }}">{{ __('เบิกเงิน') }}</a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('แก้ไขข้อมูล') }}</a>
        </li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12 col-lg-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mb-0">{{ __('แก้ไขข้อมูลเบิกเงิน') }}</h5>
                    <a href="{{ route('withdraw-money.show', encrypt($withdrawal->id)) }}" class="btn btn-sm btn-outline-primary">
                        {{ __('เปลี่ยนสถานะอนุมัติ') }}
                    </a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-4">
                        <tr>
                            <th width="35%">{{ __('พนักงาน') }}</th>
                            <td>{{ optional($withdrawal->userData)->name ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th>{{ __('ประเภท') }}</th>
                            <td>{{ \App\Models\WithdrawMoney::withdrawalTypeLabel($withdrawal->withdrawal_type) }}</td>
                        </tr>
                        <tr>
                            <th>{{ __('สถานะ') }}</th>
                            <td>
                                @if ($withdrawal->status == 'Pending')
                                    <span class="badge text-bg-warning">{{ __('รออนุมัติ') }}</span>
                                @elseif ($withdrawal->status == 'Approved')
                                    <span class="badge text-bg-success">{{ __('อนุมัติแล้ว') }}</span>
                                @else
                                    <span class="badge text-bg-danger">{{ __('ไม่อนุมัติ') }}</span>
                                @endif
                            </td>
                        </tr>
                    </table>
                    </div>

                    @if ($withdrawal->status === 'Approved')
                        <div class="alert alert-info py-2 mb-3">
                            {{ __('รายการอนุมัติแล้ว — เมื่อบันทึกการแก้ไข ระบบปรับยอดค่าใช้จ่ายตามวันเบิกและจำนวนเงินใหม่อัตโนมัติ') }}
                        </div>
                    @endif

                    {{ Form::open(['route' => ['withdraw-money.update', encrypt($withdrawal->id)], 'method' => 'PUT']) }}
                    @csrf
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            {{ Form::label('withdraw_date', __('วันที่เบิก'), ['class' => 'form-label']) }}
                            {{ Form::date('withdraw_date', old('withdraw_date', $withdrawDateValue), ['class' => 'form-control', 'required' => true]) }}
                        </div>
                        <div class="col-md-6 mb-3">
                            {{ Form::label('amount', __('จำนวนเงิน'), ['class' => 'form-label']) }}
                            {{ Form::number('amount', old('amount', $withdrawal->amount), ['data-money-input' => '', 'class' => 'form-control', 'step' => '0.01', 'min' => '0.01', 'required' => true]) }}
                        </div>
                        @if (($withdrawal->withdrawal_type ?? 'normal') === 'normal')
                            <div class="col-md-6 mb-3">
                                {{ Form::label('tier', __('ระดับพนักงาน'), ['class' => 'form-label']) }}
                                {!! Form::select('tier', [
                                    'new' => __('พนักงานใหม่'),
                                    'under_2_months' => __('ยังไม่ถึง 2 เดือน'),
                                    'over_2_months' => __('2 เดือนขึ้นไป'),
                                ], old('tier', $withdrawal->tier), ['class' => 'form-control form-select', 'required' => true]) !!}
                            </div>
                        @endif
                        <div class="col-12 mb-3">
                            {{ Form::label('notes', __('หมายเหตุ'), ['class' => 'form-label']) }}
                            {{ Form::textarea('notes', old('notes', $withdrawal->notes), ['class' => 'form-control', 'rows' => 3, 'maxlength' => 500]) }}
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-primary">{{ __('บันทึก') }}</button>
                        <a href="{{ route('withdraw-money.index') }}" class="btn btn-outline-secondary">{{ __('ยกเลิก') }}</a>
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    </div>
@endsection