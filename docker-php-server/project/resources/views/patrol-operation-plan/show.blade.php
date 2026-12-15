@extends('layouts.app')

@push('css-page')
    <style>
        .patrol-plan-show .card-header h5 { font-size: 1.2rem; }
        .patrol-plan-show .card-body { font-size: 1.0625rem; }
        .patrol-plan-show dl.row dt { font-size: 1rem; font-weight: 600; }
        .patrol-plan-show dl.row dd { font-size: 1.0625rem; }
        /* ตารางอ่านอย่างเดียว: บังคับโหมดสว่างใน shell เพื่อให้ช่อง “ติ๊กแล้ว” (ดำ) ไม่กลืนกับธีมมืดของระบบ */
        .patrol-readonly-shell {
            background: #fff;
            color: #212529;
        }
        .patrol-readonly-shell .table {
            --bs-table-color: #212529;
            /* อย่าตั้ง --bs-table-bg เป็น transparent — จะทับสีช่องที่ติ๊ก (ดำ) ทั้งที่มีข้อมูล */
            --bs-table-bg: #fff;
            margin-bottom: 0;
        }
    </style>
@endpush

@section('page-title')
    {{ __('patrol operation plan menu') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('patrol-operation-plan.index') }}">{{ __('patrol operation plan menu') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card patrol-plan-show">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5 class="mb-0">{{ $plan->periodLine() }}</h5>
                        </div>
                        <div class="col-auto d-flex flex-wrap gap-1">
                            <a href="{{ route('patrol-operation-plan.print', encrypt($plan->id)) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                                <i class="ti ti-printer"></i> {{ __('Print') }}
                            </a>
                            @if (Gate::check('edit patrol operation plan'))
                                <a href="{{ route('patrol-operation-plan.edit', encrypt($plan->id)) }}" class="btn btn-sm btn-primary">{{ __('Edit') }}</a>
                            @endif
                            <a href="{{ route('patrol-operation-plan.index') }}" class="btn btn-sm btn-secondary">{{ __('Back') }}</a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-3">{{ __('patrol operation plan prepared by name') }}</dt>
                        <dd class="col-sm-9">{{ $plan->prepared_by_name ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('patrol operation plan prepared at') }}</dt>
                        <dd class="col-sm-9">{{ $plan->prepared_at?->format('d/m/Y') ?? '—' }}</dd>
                        <dt class="col-sm-3">{{ __('patrol operation plan signature') }} — {{ __('patrol operation plan preparer role') }}</dt>
                        <dd class="col-sm-9">
                            @if ($plan->prepared_signature)
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($plan->prepared_signature) }}" alt="" class="img-fluid border rounded bg-white" style="max-height: 96px;">
                            @else
                                —
                            @endif
                        </dd>
                        <dt class="col-sm-3">{{ __('patrol operation plan approved by name') }}</dt>
                        <dd class="col-sm-9">{{ $plan->approved_by_name ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('patrol operation plan approved at') }}</dt>
                        <dd class="col-sm-9">{{ $plan->approved_at?->format('d/m/Y') ?? '—' }}</dd>
                        <dt class="col-sm-3">{{ __('patrol operation plan signature') }} — {{ __('patrol operation plan approver role') }}</dt>
                        <dd class="col-sm-9">
                            @if ($plan->approved_signature)
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($plan->approved_signature) }}" alt="" class="img-fluid border rounded bg-white" style="max-height: 96px;">
                            @else
                                —
                            @endif
                        </dd>
                    </dl>
                    <hr>
                    <div class="patrol-readonly-shell rounded border text-dark p-2">
                        @include('patrol-operation-plan.partials.readonly-grid', ['plan' => $plan])
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
