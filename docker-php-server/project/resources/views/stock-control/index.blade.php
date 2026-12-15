@extends('layouts.app')
@section('page-title')
    {{ __('ทะเบียนคุมสต๊อก') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a>
        </li>
        <li class="breadcrumb-item">
            <a href="{{ route('stock.index') }}">{{ __('ระบบคลัง') }}</a>
        </li>
        <li class="breadcrumb-item active">{{ __('ทะเบียนคุมสต๊อก') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('ทะเบียนคุมสต๊อก') }}</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-3">{{ __('เลือกคลังและเดือนเพื่อส่งออก Excel ทะเบียนคุมสต๊อก (รับเข้าแยกวันที่ / เบิกแยกวันในเดือน)') }}</p>
                    <form method="GET" action="{{ route('stock-control.export-excel') }}" class="row g-3 align-items-end flex-wrap">
                        <div class="col-auto">
                            <label class="form-label">{{ __('คลัง') }}</label>
                            <select name="warehouse_id" class="form-select" style="min-width: 240px;">
                                <option value="" {{ ($warehouseId === null || $warehouseId === '') ? 'selected' : '' }}>{{ __('ทุกคลัง') }}</option>
                                @foreach ($warehouses ?? [] as $wid => $wname)
                                    <option value="{{ $wid }}" {{ (string) ($warehouseId ?? '') === (string) $wid ? 'selected' : '' }}>{{ $wname }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-auto">
                            <label class="form-label">{{ __('เดือน') }}</label>
                            <select name="month" class="form-select" style="min-width: 140px;">
                                @foreach ([1=>'มกราคม',2=>'กุมภาพันธ์',3=>'มีนาคม',4=>'เมษายน',5=>'พฤษภาคม',6=>'มิถุนายน',7=>'กรกฎาคม',8=>'สิงหาคม',9=>'กันยายน',10=>'ตุลาคม',11=>'พฤศจิกายน',12=>'ธันวาคม'] as $m => $name)
                                    <option value="{{ $m }}" {{ (int) ($month ?? now()->month) === $m ? 'selected' : '' }}>{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-auto">
                            <label class="form-label">{{ __('ปี (ค.ศ.)') }}</label>
                            <select name="year" class="form-select" style="min-width: 100px;">
                                @for ($y = now()->year + 1; $y >= now()->year - 5; $y--)
                                    <option value="{{ $y }}" {{ (int) ($year ?? now()->year) === $y ? 'selected' : '' }}>{{ $y }} (พ.ศ. {{ $y + 543 }})</option>
                                @endfor
                            </select>
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-primary">
                                <i class="ti ti-file-export align-text-bottom"></i>
                                {{ __('ส่งออก Excel') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
