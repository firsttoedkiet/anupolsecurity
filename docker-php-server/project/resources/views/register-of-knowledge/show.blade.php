@extends('layouts.app')

@section('page-title')
    {{ __('knowledge register title') }}
@endsection

@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('register-of-knowledge.index') }}">{{ __('knowledge register title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('View') }}</li>
    </ul>
@endsection

@php use Illuminate\Support\Facades\Storage; @endphp
@section('content')
    <div class="row">
        <div class="col-xl-11">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h5 class="mb-0">{{ __('knowledge register title') }}</h5>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('register-of-knowledge.print', ['knowledge_register' => $knowledgeRegister->id]) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                            <i class="ti ti-printer"></i> {{ __('Print') }}
                        </a>
                        @if (Gate::check('edit knowledge register'))
                            <a href="{{ route('register-of-knowledge.edit', $knowledgeRegister->id) }}" class="btn btn-sm btn-secondary">{{ __('Edit') }}</a>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <dl class="row mb-4">
                        <dt class="col-sm-3">{{ __('knowledge register review no') }}</dt>
                        <dd class="col-sm-9">{{ $knowledgeRegister->review_number ?: '—' }}</dd>
                        <dt class="col-sm-3">{{ __('knowledge register year') }}</dt>
                        <dd class="col-sm-9">{{ $knowledgeRegister->year ?: '—' }}</dd>
                    </dl>

                    @php $line = 1; @endphp
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm mb-4">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ __('knowledge register col no') }}</th>
                                    <th>{{ __('knowledge register col topic') }}</th>
                                    <th>{{ __('knowledge register col format') }}</th>
                                    <th>{{ __('knowledge register col learner') }}</th>
                                    <th>{{ __('knowledge register instructor internal') }}</th>
                                    <th>{{ __('knowledge register instructor external') }}</th>
                                    <th>{{ __('knowledge register col action date') }}</th>
                                    <th>{{ __('knowledge register col remarks') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($knowledgeRegister->rows ?? [] as $r)
                                    @if (is_array($r))
                                        <tr>
                                            <td>{{ $line++ }}</td>
                                            <td>{{ $r['topic'] ?? '' }}</td>
                                            <td>{{ $r['format'] ?? '' }}</td>
                                            <td>{{ $r['learner'] ?? '' }}</td>
                                            <td class="text-center">{{ ! empty($r['instructor_internal']) ? '✓' : '' }}</td>
                                            <td class="text-center">{{ ! empty($r['instructor_external']) ? '✓' : '' }}</td>
                                            <td>{{ $r['action_date'] ?? '' }}</td>
                                            <td>{{ $r['remarks'] ?? '' }}</td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <h6>{{ __('knowledge register prepared by') }}</h6>
                            <div>{{ __('Name') }}: {{ $knowledgeRegister->prepared_by_name ?: '—' }}</div>
                            <div>{{ __('knowledge register position label') }}: {{ $knowledgeRegister->prepared_by_position ?: '—' }}</div>
                            @if ($knowledgeRegister->prepared_by_signature)
                                <div class="mt-2">
                                    <img src="{{ Storage::url($knowledgeRegister->prepared_by_signature) }}" alt="" class="img-fluid border rounded bg-white" style="max-height: 96px;">
                                </div>
                            @endif
                        </div>
                        <div class="col-md-6 mb-3">
                            <h6>{{ __('knowledge register approved by') }}</h6>
                            <div>{{ __('Name') }}: {{ $knowledgeRegister->approved_by_name ?: '—' }}</div>
                            <div>{{ __('knowledge register position label') }}: {{ $knowledgeRegister->approved_by_position ?: '—' }}</div>
                            @if ($knowledgeRegister->approved_by_signature)
                                <div class="mt-2">
                                    <img src="{{ Storage::url($knowledgeRegister->approved_by_signature) }}" alt="" class="img-fluid border rounded bg-white" style="max-height: 96px;">
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
