@extends('layouts.app')
@section('page-title')
    {{ __('บันทึกบุคคลภายนอก') }} - {{ $record->record_date?->format('d/m/Y') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('third-party-record.index') }}">{{ __('บันทึกบุคคลภายนอก') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Show') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5>{{ __('บันทึกบุคคลภายนอก') }}</h5>
                    <div>
                        @if (Gate::check('edit third party record'))
                        <a href="{{ route('third-party-record.edit', encrypt($record->id)) }}" class="btn btn-secondary btn-sm">
                            <i class="ti ti-edit"></i> {{ __('Edit') }}
                        </a>
                        <button type="button" class="btn btn-{{ $record->signed_attachment ? 'success' : 'warning' }} btn-sm" data-bs-toggle="modal" data-bs-target="#uploadSignedModal">
                            <i class="ti ti-{{ $record->signed_attachment ? 'file-check' : 'upload' }}"></i> {{ __('แนบไฟล์ที่เซ็นแล้ว') }}
                        </button>
                        @endif
                        <a href="{{ route('third-party-record.print', encrypt($record->id)) }}" target="_blank" class="btn btn-secondary btn-sm">
                            <i class="ti ti-printer"></i> {{ __('Print') }}
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    @if ($record->signed_attachment)
                    <div class="alert alert-success mb-3">
                        <strong>{{ __('ไฟล์ที่แนบกลับ') }}:</strong>
                        <a href="{{ Storage::url('upload/third-party-record/' . $record->signed_attachment) }}" target="_blank" class="ms-2">
                            <i class="ti ti-file"></i> {{ __('ดูไฟล์') }}
                        </a>
                    </div>
                    @elseif ($record->signatory_signature && \Illuminate\Support\Facades\Storage::disk('public')->exists($record->signatory_signature))
                    <div class="alert alert-success mb-3">
                        <strong>{{ __('ลายเซ็นในระบบ (เก่า)') }}:</strong>
                        <span class="ms-2 d-inline-block align-middle">
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($record->signatory_signature) }}" alt="" class="img-fluid border rounded bg-white" style="max-height: 72px;">
                        </span>
                    </div>
                    @elseif (Gate::check('edit third party record'))
                    <div class="alert alert-warning mb-3">
                        <strong>{{ __('ไฟล์ที่แนบกลับ') }}:</strong> {{ __('ไม่บังคับ — ถ้ามีเอกสารที่พิมพ์และเซ็นแล้วสามารถแนบ PDF/JPG/PNG ได้') }}
                    </div>
                    @endif

                    <div class="row mb-4">
                        <div class="col-md-4">
                            <p><strong>{{ __('วันที่') }}:</strong> {{ $record->record_date?->format('d/m/Y') ?? '-' }}</p>
                        </div>
                        <div class="col-md-8">
                            <p><strong>{{ __('หัวข้อ') }}:</strong> {{ $record->title ?? '-' }}</p>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th rowspan="2" class="text-center align-middle" style="width: 40px;">{{ __('ลำดับ') }}</th>
                                    <th rowspan="2" class="text-center align-middle" style="width: 100px;">{{ __('วัน เดือน ปี') }}</th>
                                    <th rowspan="2" class="text-center align-middle">{{ __('ชื่อ-นามสกุล') }}</th>
                                    <th rowspan="2" class="text-center align-middle">{{ __('หมายเลขบัตรประชาชน') }}</th>
                                    <th colspan="4" class="text-center">{{ __('ประเภทยานพาหนะ (1.รถยนต์ 2.จักรยานยนต์)') }}</th>
                                    <th colspan="2" class="text-center">{{ __('เวลา') }}</th>
                                    <th rowspan="2" class="text-center align-middle">{{ __('วัตถุประสงค์ที่ติดต่อ') }}</th>
                                </tr>
                                <tr>
                                    <th style="width: 50px;">{{ __('1/2') }}</th>
                                    <th>{{ __('ยี่ห้อ') }}</th>
                                    <th>{{ __('ทะเบียน') }}</th>
                                    <th>{{ __('สี') }}</th>
                                    <th>{{ __('เข้า') }}</th>
                                    <th>{{ __('ออก') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($record->entries as $idx => $item)
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td>{{ $item->entry_date?->format('d/m/Y') ?? '-' }}</td>
                                    <td>{{ $item->full_name ?? '-' }}</td>
                                    <td>{{ $item->id_card ?? '-' }}</td>
                                    <td class="text-center">{{ $item->vehicle_type ?? '-' }}</td>
                                    <td>{{ $item->vehicle_brand ?? '-' }}</td>
                                    <td>{{ $item->vehicle_plate ?? '-' }}</td>
                                    <td>{{ $item->vehicle_color ?? '-' }}</td>
                                    <td>{{ $item->time_in ?? '-' }}</td>
                                    <td>{{ $item->time_out ?? '-' }}</td>
                                    <td>{{ $item->purpose ?? '-' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if (Gate::check('edit third party record'))
    <div class="modal fade" id="uploadSignedModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('แนบไฟล์ที่เซ็นแล้ว') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                {{ \Collective\Html\FormFacade::open(['method' => 'POST', 'route' => ['third-party-record.upload-signed', encrypt($record->id)], 'enctype' => 'multipart/form-data']) }}
                <div class="modal-body">
                    <p class="text-muted small">{{ __('พิมพ์ออกมา เซ็น แล้วแนบกลับเข้าระบบ (PDF, JPG, PNG สูงสุด 5MB)') }}</p>
                    {{ \Collective\Html\FormFacade::file('signed_attachment', ['class' => 'form-control', 'accept' => '.pdf,.jpg,.jpeg,.png', 'required' => true]) }}
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    {{ \Collective\Html\FormFacade::submit(__('บันทึก'), ['class' => 'btn btn-secondary']) }}
                </div>
                {{ \Collective\Html\FormFacade::close() }}
            </div>
        </div>
    </div>
    @endif
@endsection
