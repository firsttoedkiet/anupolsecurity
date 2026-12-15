@extends('layouts.app')
@section('page-title')
    {{ __('แบบฟอร์มการวัดระดับความเสี่ยง') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('measure-risk-leve.index') }}">{{ __('แบบฟอร์มการวัดระดับความเสี่ยง') }}</a></li>
        <li class="breadcrumb-item active">{{ __('แบบฟอร์มการวัดระดับความเสี่ยง') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('แบบฟอร์มการวัดระดับความเสี่ยง') }}</h5>
                        </div>
                        @if (Gate::check('create measure risk level') || Gate::check('manage measure risk level'))
                        <div class="col-auto">
                            <a href="{{ route('measure-risk-leve.print-blank') }}" target="_blank" class="btn btn-outline-secondary me-2">
                                <i class="ti ti-printer align-text-bottom"></i>
                                {{ __('พิมพ์ฟอร์มเปล่า') }}
                            </a>
                            @if (Gate::check('create measure risk level'))
                            <button type="button" class="btn btn-outline-secondary me-2" data-bs-toggle="modal" data-bs-target="#attachModal">
                                <i class="ti ti-upload align-text-bottom"></i>
                                {{ __('แนบเอกสารที่กรอกแล้ว') }}
                            </button>
                            <a href="{{ route('measure-risk-leve.create') }}" class="btn btn-secondary">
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
                                    <th>{{ __('ชื่อหน่วยงาน') }}</th>
                                    <th>{{ __('สำรวจวันที่') }}</th>
                                    <th>{{ __('คะแนนรวม') }}</th>
                                    <th>{{ __('ความเสี่ยง %') }}</th>
                                    <th>{{ __('ไฟล์แนบ') }}</th>
                                    <th width="140">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($records as $record)
                                    <tr>
                                        <td>{{ $record->organization_name ?? '-' }}</td>
                                        <td>{{ $record->survey_date?->format('d/m/Y') ?? '-' }}</td>
                                        <td>{{ $record->total_score ?? '-' }}</td>
                                        <td>{{ $record->risk_percentage ? $record->risk_percentage . '%' : '-' }}</td>
                                        <td>
                                            @if ($record->signed_attachment)
                                                <a href="{{ Storage::url('upload/measure-risk-level/' . $record->signed_attachment) }}" target="_blank" class="text-success">
                                                    <i class="ti ti-file-check"></i> {{ __('มีไฟล์') }}
                                                </a>
                                            @elseif ($record->signatory_signature)
                                                <span class="text-success"><i class="ti ti-signature"></i> {{ __('ลายเซ็นในระบบ') }}</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            <a href="{{ route('measure-risk-leve.show', encrypt($record->id)) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('View') }}"><i data-feather="eye"></i></a>
                                            <a href="{{ route('measure-risk-leve.print', encrypt($record->id)) }}" target="_blank" class="avtar avtar-xs btn-link-secondary" title="{{ __('Print') }}"><i data-feather="printer"></i></a>
                                            @if (Gate::check('edit measure risk level'))
                                            <a href="{{ route('measure-risk-leve.edit', encrypt($record->id)) }}" class="avtar avtar-xs btn-link-secondary" title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                            @endif
                                            @if (Gate::check('delete measure risk level'))
                                            {!! Form::open(['method' => 'DELETE', 'route' => ['measure-risk-leve.destroy', encrypt($record->id)], 'class' => 'd-inline']) !!}
                                            <a href="#" class="avtar avtar-xs btn-link-danger confirm_dialog" title="{{ __('Delete') }}"><i data-feather="trash-2"></i></a>
                                            {!! Form::close() !!}
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-4">{{ __('ไม่พบข้อมูล') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($records->hasPages())
                        <div class="d-flex justify-content-center mt-3">
                            {{ $records->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if (Gate::check('create measure risk level'))
    <div class="modal fade" id="attachModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('แนบเอกสารที่กรอกแล้ว') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                {{ Form::open(['route' => 'measure-risk-leve.store-with-attachment', 'method' => 'POST', 'enctype' => 'multipart/form-data', 'id' => 'form-attachment']) }}
                <div class="modal-body">
                    <p class="small text-muted mb-3">{{ __('สำหรับกรณีพิมพ์ฟอร์มเปล่าออกมา กรอกด้วยมือ แล้วสแกน/ถ่ายรูปกลับมาแนบ') }}</p>
                    <div class="mb-3">
                        <label class="form-label">{{ __('ชื่อหน่วยงาน') }}</label>
                        <input type="text" name="organization_name" class="form-control" id="attach_organization_name" value="{{ request('organization_name') }}" placeholder="{{ __('ชื่อหน่วยงาน') }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">{{ __('สำรวจวันที่') }}</label>
                        <input type="date" name="survey_date" class="form-control" id="attach_survey_date" value="{{ request('survey_date', date('Y-m-d')) }}" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">{{ __('ไฟล์เอกสารที่กรอกแล้ว') }}</label>
                        <input type="file" name="signed_attachment" class="form-control" accept=".pdf,.jpg,.jpeg,.png" required>
                        <p class="small text-muted mt-1 mb-0">{{ __('รองรับไฟล์ PDF, JPG, PNG สูงสุด 5MB') }}</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-secondary">{{ __('บันทึก') }}</button>
                </div>
                {{ Form::close() }}
            </div>
        </div>
    </div>
    @endif
@endsection

@if (Gate::check('create measure risk level'))
@push('script-page')
<script>
$(function() {
    var urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('open') === 'attach') {
        var el = document.getElementById('attachModal');
        if (el) {
            var modal = new bootstrap.Modal(el);
            modal.show();
            if (urlParams.get('survey_date')) {
                $('#attach_survey_date').val(urlParams.get('survey_date'));
            }
            if (urlParams.get('organization_name')) {
                $('#attach_organization_name').val(urlParams.get('organization_name') || '');
            }
            history.replaceState({}, document.title, '{{ route("measure-risk-leve.index") }}');
        }
    }
});
</script>
@endpush
@endif
