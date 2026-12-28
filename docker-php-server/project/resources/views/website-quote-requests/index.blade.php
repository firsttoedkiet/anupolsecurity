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
                                    <th width="200">{{ __('Action') }}</th>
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
                                            @can('show website quote request')
                                                <a href="{{ route('website-quote-request.show', $row->id) }}"
                                                    class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}"><i
                                                        data-feather="eye"></i></a>
                                            @endcan
                                            @can('edit website quote request')
                                                <a href="{{ route('website-quote-request.edit', $row->id) }}"
                                                    class="avtar avtar-xs btn-link-secondary" title="{{ __('Edit') }}"><i
                                                        data-feather="edit"></i></a>
                                            @endcan
                                            @can('delete website quote request')
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['website-quote-request.destroy', $row->id], 'class' => 'd-inline']) !!}
                                                <a href="#" class="avtar avtar-xs btn-link-danger confirm_dialog"
                                                    title="{{ __('Delete') }}"><i data-feather="trash-2"></i></a>
                                                {!! Form::close() !!}
                                            @endcan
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
