@extends('layouts.app')
@section('page-title')
    {{ __('ใบตรวจอุปกรณ์') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('ใบตรวจอุปกรณ์') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('ใบตรวจอุปกรณ์') }}</h5>
                        </div>
                        <div class="col-auto">
                            {{ Form::open(['method' => 'GET', 'url' => route('asset-inspection.index'), 'class' => 'd-inline-flex gap-2 align-items-center flex-wrap']) }}
                            {{ Form::select('requester_affiliation', $affiliations ?? [], request('requester_affiliation'), ['class' => 'form-control form-select form-select-sm', 'style' => 'width: auto;']) }}
                            {{ Form::selectMonth('month', request('month'), ['class' => 'form-control form-select form-select-sm', 'style' => 'width: auto;', 'placeholder' => __('เดือน')]) }}
                            {{ Form::selectRange('year', date('Y'), date('Y') - 5, request('year', date('Y')), ['class' => 'form-control form-select form-select-sm', 'style' => 'width: auto;', 'placeholder' => __('ปี')]) }}
                            <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('Filter') }}</button>
                            {{ Form::close() }}
                        </div>
                        @if (Gate::check('create asset inspection'))
                        <div class="col-auto">
                            <a href="{{ route('asset-inspection.create') }}" class="btn btn-secondary">
                                <i class="ti ti-circle-plus align-text-bottom"></i>
                                {{ __('สร้างรายงาน') }}
                            </a>
                        </div>
                        @endif
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>{{ __('วันที่ตรวจ') }}</th>
                                    <th>{{ __('สังกัด') }}</th>
                                    <th>{{ __('ผู้ตรวจสอบ') }}</th>
                                    <th>{{ __('ฝ่ายจัดซื้อ') }}</th>
                                    <th width="120">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($inspections as $ins)
                                    <tr>
                                        <td>{{ $ins->inspected_at->format('d/m/Y') }}</td>
                                        <td>{{ $ins->requester_affiliation ?? '-' }}</td>
                                        <td>{{ $ins->inspector?->name ?? '-' }}</td>
                                        <td>{{ $ins->purchaser?->name ?? '-' }}</td>
                                        <td>
                                            <a href="{{ route('asset-inspection.show', encrypt($ins->id)) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                            <a href="{{ route('asset-inspection.print', encrypt($ins->id)) }}" target="_blank" class="avtar avtar-xs btn-link-secondary" title="{{ __('พิมพ์') }}"><i data-feather="printer"></i></a>
                                            @if (Gate::check('edit asset inspection'))
                                            <a href="{{ route('asset-inspection.edit', encrypt($ins->id)) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                            @endif
                                            @if (Gate::check('delete asset inspection'))
                                            {!! Form::open(['method' => 'DELETE', 'route' => ['asset-inspection.destroy', encrypt($ins->id)], 'class' => 'd-inline']) !!}
                                            <a href="#" class="avtar avtar-xs btn-link-danger confirm_dialog" title="{{ __('Delete') }}"><i data-feather="trash-2"></i></a>
                                            {!! Form::close() !!}
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-4">{{ __('ไม่พบข้อมูล') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($inspections->hasPages())
                        <div class="d-flex justify-content-center mt-3">
                            {{ $inspections->withQueryString()->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
