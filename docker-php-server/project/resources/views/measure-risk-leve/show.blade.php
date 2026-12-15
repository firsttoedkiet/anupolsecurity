{{-- cspell:ignore endsection --}}
@extends('layouts.app')
@section('page-title')
    {{ __('แบบฟอร์มการวัดระดับความเสี่ยง') }} - {{ $record->survey_date?->format('d/m/Y') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('measure-risk-leve.index') }}">{{ __('แบบฟอร์มการวัดระดับความเสี่ยง') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Show') }}</li>
    </ul>
@endsection

@php
    $mrlSigSvc = app(\App\Services\MeasureRiskLevelSignatureImageService::class);
    $mrlHasSig = $mrlSigSvc->hasSignatory($record);
@endphp

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5>{{ __('แบบฟอร์มการวัดระดับความเสี่ยง') }}</h5>
                    <div>
                        @if (Gate::check('edit measure risk level'))
                        <a href="{{ route('measure-risk-leve.edit', encrypt($record->id)) }}" class="btn btn-secondary btn-sm">
                            <i class="ti ti-edit"></i> {{ __('Edit') }}
                        </a>
                        @endif
                        <a href="{{ route('measure-risk-leve.print', encrypt($record->id)) }}" target="_blank" class="btn btn-secondary btn-sm">
                            <i class="ti ti-printer"></i> {{ __('Print') }}
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    @if (Gate::check('edit measure risk level'))
                    <div class="card border mb-3">
                        <div class="card-header py-2"><h6 class="mb-0">{{ __('ลายเซ็นในเอกสาร') }}</h6></div>
                        <div class="card-body">
                            <p class="text-muted small mb-2">{{ __('ลงลายเซ็นแล้วกดบันทึก (จะแทนที่ไฟล์แนบเดิมถ้ามี)') }}</p>
                            {{ \Collective\Html\FormFacade::open(['method' => 'POST', 'route' => ['measure-risk-leve.signatures', encrypt($record->id)], 'id' => 'mrl-sig-form']) }}
                            @include('partials.signature-pad-inline', ['roleKey' => 'signatory', 'existingPath' => $record->signatory_signature])
                            <div class="mt-2">
                                {{ \Collective\Html\FormFacade::submit(__('บันทึกลายเซ็น'), ['class' => 'btn btn-primary btn-sm']) }}
                            </div>
                            {{ \Collective\Html\FormFacade::close() }}
                        </div>
                    </div>
                    @endif

                    @if ($record->signed_attachment)
                    <div class="alert alert-success mb-3">
                        <strong>{{ __('ไฟล์ที่แนบกลับ') }}:</strong>
                        <a href="{{ Storage::url('upload/measure-risk-level/' . $record->signed_attachment) }}" target="_blank" class="ms-2">
                            <i class="ti ti-file"></i> {{ __('ดูไฟล์') }}
                        </a>
                    </div>
                    @elseif ($mrlHasSig && $record->signatory_signature && \Illuminate\Support\Facades\Storage::disk('public')->exists($record->signatory_signature))
                    <div class="alert alert-success mb-3">
                        <strong>{{ __('ลายเซ็นในเอกสาร') }}:</strong>
                        <span class="ms-2 d-inline-block align-middle">
                            <img src="{{ asset('storage/' . ltrim($record->signatory_signature, '/')) }}" alt="" class="img-fluid border rounded bg-white" style="max-height: 72px;">
                        </span>
                    </div>
                    @elseif (Gate::check('edit measure risk level'))
                    <div class="alert alert-warning mb-3">
                        <strong>{{ __('ลายเซ็น / ไฟล์แนบ') }}:</strong> {{ __('ยังไม่มี — ลงลายเซ็นด้านบน หรือใช้เมนูแนบเอกสารตอนสร้างรายการ') }}
                    </div>
                    @endif

                    <div class="row mb-4">
                        <div class="col-md-6">
                            <p><strong>{{ __('ชื่อหน่วยงาน') }}:</strong> {{ $record->organization_name ?? '-' }}</p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>{{ __('สำรวจวันที่') }}:</strong> {{ $record->survey_date?->format('d/m/Y') ?? '-' }}</p>
                        </div>
                    </div>

                    @php $entriesByNumber = $record->entries->keyBy('topic_number'); @endphp
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th class="text-center align-middle" style="width: 50px;">{{ __('ลำดับ') }}</th>
                                    <th class="text-center align-middle" style="min-width: 180px;">{{ __('หัวข้อ') }}</th>
                                    <th class="text-center align-middle" style="min-width: 200px;">{{ __('ประเภท') }}</th>
                                    <th class="text-center align-middle" style="width: 80px;">{{ __('คะแนน') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach (\App\Http\Controllers\MeasureRiskLevelController::TOPIC_ITEMS as $topic)
                                @php $e = $entriesByNumber->get($topic['number']); @endphp
                                <tr>
                                    <td class="text-center">{{ $topic['number'] }}</td>
                                    <td>{{ $topic['label'] }}</td>
                                    <td>{{ $e?->item_type ?? '-' }}</td>
                                    <td class="text-center">{{ $e?->score ?? '-' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="alert alert-info mt-3 mb-0">
                        <strong>{{ __('สรุปผล') }}:</strong>
                        {{ __('คะแนนรวม') }}: {{ $record->total_score ?? 0 }} / 200
                        | {{ __('ความเสี่ยงเมื่อคิดเป็นเปอร์เซ็นต์') }}: {{ $record->risk_percentage ? $record->risk_percentage . '%' : '-' }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
