@extends('layouts.app')
@section('page-title')
    {{ __('ประกันสังคม') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('ประกันสังคม') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('ประกันสังคม') }}</h5>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('social-security.index') }}" class="mb-4">
                        <div class="row g-2 align-items-end flex-wrap">
                            <div class="col-12 col-sm-auto">
                                <label class="form-label">{{ __('ปี') }}</label>
                                <select name="year" class="form-control form-select">
                                    <option value="">{{ __('ทั้งหมด') }}</option>
                                    @foreach ($years as $y)
                                        <option value="{{ $y }}" {{ ($year ?? '') == $y ? 'selected' : '' }}>{{ $y }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-sm-auto">
                                <label class="form-label">{{ __('เดือน') }}</label>
                                <select name="month" class="form-control form-select">
                                    <option value="">{{ __('ทั้งหมด') }}</option>
                                    @foreach ($months as $num => $name)
                                        <option value="{{ $num }}" {{ ($month ?? '') == $num ? 'selected' : '' }}>{{ $name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-sm-auto">
                                <label class="form-label">{{ __('บุคคล') }}</label>
                                <select name="guard_id" class="form-control form-select">
                                    <option value="">{{ __('ทั้งหมด') }}</option>
                                    @foreach ($guards as $guard)
                                        <option value="{{ $guard->user_id }}" {{ ($guardId ?? '') == $guard->user_id ? 'selected' : '' }}>
                                            {{ $guard->display_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-sm-auto">
                                <button type="submit" class="btn btn-primary">
                                    <i class="ti ti-filter align-text-bottom"></i> {{ __('ค้นหา') }}
                                </button>
                                <a href="{{ route('social-security.index') }}" class="btn btn-outline-secondary">
                                    <i class="ti ti-x align-text-bottom"></i> {{ __('ล้าง') }}
                                </a>
                            </div>
                            <div class="col-12 col-sm-auto ms-sm-auto text-sm-end">
                                <a href="{{ route('social-security.export', ['year' => $year, 'month' => $month, 'guard_id' => $guardId]) }}"
                                    class="btn btn-primary">
                                    <i class="ti ti-file-export align-text-bottom"></i> {{ __('ส่งออก Excel') }}
                                </a>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>{{ __('เลขบัตรประชาชน') }}</th>
                                    <th>{{ __('คำนำหน้า') }}</th>
                                    <th>{{ __('ชื่อ') }}</th>
                                    <th>{{ __('สกุล') }}</th>
                                    <th class="text-end">{{ __('ค่าจ้าง') }}</th>
                                    <th class="text-end">{{ __('เงินสมทบ') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if (!$searched)
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">
                                            {{ __('กรุณากดค้นหาเพื่อแสดงข้อมูล') }}
                                        </td>
                                    </tr>
                                @else
                                    @forelse ($records as $i => $row)
                                        <tr>
                                            <td>{{ $i + 1 }}</td>
                                            <td>{{ $row['tax_id'] ?: '-' }}</td>
                                            <td>{{ $row['name_prefix'] ?: '-' }}</td>
                                            <td>{{ $row['first_name'] ?: '-' }}</td>
                                            <td>{{ $row['last_name'] ?: '-' }}</td>
                                            <td class="text-end">{{ number_format($row['wage'], 2) }}</td>
                                            <td class="text-end">{{ number_format($row['contribution'], 2) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center text-muted py-4">
                                                {{ __('ไม่มีข้อมูล') }}
                                            </td>
                                        </tr>
                                    @endforelse
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
