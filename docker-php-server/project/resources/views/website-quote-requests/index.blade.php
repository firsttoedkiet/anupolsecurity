@extends('layouts.app')

@section('page-title')
    {{ __('ลูกค้าขอใบเสนอราคา') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item active">{{ __('ลูกค้าขอใบเสนอราคา') }}</li>
    </ul>
@endsection

@section('content')
    <style>
        .wqr-action-btn {
            white-space: nowrap;
        }
        .wqr-action-btn:focus-visible {
            outline: 2px solid #0d6efd;
            outline-offset: 2px;
            box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
        }
    </style>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ __('ลูกค้าขอใบเสนอราคา') }}</h5>
                        </div>
                        @if (Gate::check('manage website quote request') || Gate::check('create website quote request'))
                            <div class="col-auto d-flex gap-2 flex-wrap">
                                @if (Gate::check('manage website quote request'))
                                    <a class="btn btn-outline-success" href="{{ route('website-quote-request.export-excel') }}" target="_blank" rel="noopener noreferrer">
                                        <i class="ti ti-file-export align-text-bottom"></i>
                                        {{ __('ส่งออก Excel') }}
                                    </a>
                                @endif
                                @if (Gate::check('create website quote request'))
                                    <a href="{{ route('website-quote-request.create') }}" class="btn btn-secondary">
                                        <i class="ti ti-circle-plus align-text-bottom"></i>
                                        {{ __('Create') }}
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th width="72">ID</th>
                                    <th>{{ __('ชื่อ-นามสกุล') }}</th>
                                    <th>{{ __('ชื่อหน่วยงาน') }}</th>
                                    <th>{{ __('เบอร์โทร') }}</th>
                                    <th>{{ __('ประเภทสถานที่') }}</th>
                                    <th width="140">{{ __('วันที่ส่ง') }}</th>
                                    <th width="230">{{ __('จัดการ') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($requests as $row)
                                    <tr>
                                        <td>{{ $row->id }}</td>
                                        <td>{{ \Illuminate\Support\Str::limit($row->name, 40) }}</td>
                                        <td>{{ \Illuminate\Support\Str::limit($row->company_name, 40) }}</td>
                                        <td>{{ $row->phone }}</td>
                                        <td>{{ filled($row->place_type) ? \Illuminate\Support\Str::limit(__($row->place_type), 36) : '-' }}</td>
                                        <td>{{ $row->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                                        <td>
                                            <div class="d-flex flex-wrap gap-1 align-items-center">
                                                @can('show website quote request')
                                                    <a href="{{ route('website-quote-request.show', $row->id) }}"
                                                        class="btn btn-sm btn-outline-secondary wqr-action-btn d-inline-flex align-items-center gap-1"
                                                        title="{{ __('ดู') }}" aria-label="{{ __('ดู') }}">
                                                        <i data-feather="eye" style="width: 14px; height: 14px;"></i>
                                                        <span class="d-none d-xl-inline">{{ __('ดู') }}</span>
                                                    </a>
                                                @endcan
                                                @can('edit website quote request')
                                                    <a href="{{ route('website-quote-request.edit', $row->id) }}"
                                                        class="btn btn-sm btn-outline-primary wqr-action-btn d-inline-flex align-items-center gap-1"
                                                        title="{{ __('แก้ไข') }}" aria-label="{{ __('แก้ไข') }}">
                                                        <i data-feather="edit" style="width: 14px; height: 14px;"></i>
                                                        <span class="d-none d-xl-inline">{{ __('แก้ไข') }}</span>
                                                    </a>
                                                @endcan
                                                @can('delete website quote request')
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['website-quote-request.destroy', $row->id], 'class' => 'd-inline']) !!}
                                                    <a href="#" role="button"
                                                        class="btn btn-sm btn-outline-danger wqr-action-btn d-inline-flex align-items-center gap-1 confirm_dialog"
                                                        title="{{ __('ลบ') }}" aria-label="{{ __('ลบ') }}">
                                                        <i data-feather="trash-2" style="width: 14px; height: 14px;"></i>
                                                        <span class="d-none d-xl-inline">{{ __('ลบ') }}</span>
                                                    </a>
                                                    {!! Form::close() !!}
                                                @endcan
                                            </div>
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
                    @if ($requests->hasPages())
                        <div class="d-flex justify-content-center mt-3">
                            {{ $requests->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
