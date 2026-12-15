@extends('layouts.app')
@section('page-title')
    {{ __('แก้ไขแบบฟอร์มการวัดระดับความเสี่ยง') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('measure-risk-leve.index') }}">{{ __('แบบฟอร์มการวัดระดับความเสี่ยง') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }}</li>
    </ul>
@endsection

@section('content')
    {{ Form::model($record, ['route' => ['measure-risk-leve.update', encrypt($record->id)], 'method' => 'PUT']) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('แบบฟอร์มการวัดระดับความเสี่ยง') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="form-group col-md-6">
                            {{ Form::label('organization_name', __('ชื่อหน่วยงาน'), ['class' => 'form-label']) }}
                            {{ Form::text('organization_name', old('organization_name', $record->organization_name), ['class' => 'form-control', 'placeholder' => __('ชื่อหน่วยงาน')]) }}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('survey_date', __('สำรวจวันที่'), ['class' => 'form-label']) }}
                            {{ Form::text('survey_date', old('survey_date', $record->survey_date?->format('Y-m-d')), ['class' => 'form-control', 'id' => 'survey_date', 'required' => 'required', 'readonly' => 'readonly']) }}
                        </div>
                    </div>

                    @php
                        $entriesByNumber = $record->entries->keyBy('topic_number');
                        $topicItems = \App\Http\Controllers\MeasureRiskLevelController::TOPIC_ITEMS;
                    @endphp
                    <h6 class="mb-2">{{ __('รายการประเมิน (20 ข้อ คะแนนเต็มข้อละ 10 คะแนน)') }}</h6>
                    <div class="table-responsive mb-4" id="entries-table-wrapper">
                        <table class="table table-bordered table-sm">
                            <thead>
                                <tr>
                                    <th class="text-center align-middle" style="width: 50px;">{{ __('ลำดับ') }}</th>
                                    <th class="text-center align-middle" style="min-width: 180px;">{{ __('หัวข้อ') }}</th>
                                    <th class="text-center align-middle" style="min-width: 200px;">{{ __('ประเภท') }}</th>
                                    <th class="text-center align-middle" style="width: 80px;">{{ __('คะแนน') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($topicItems as $topic)
                                @php $e = $entriesByNumber->get($topic['number']); @endphp
                                <tr>
                                    <td class="text-center align-middle">{{ $topic['number'] }}</td>
                                    <td>{{ $topic['label'] }}</td>
                                    <td>
                                        <input type="text" name="entries[{{ $topic['number'] }}][item_type]" value="{{ old('entries.'.$topic['number'].'.item_type', $e?->item_type) }}" class="form-control form-control-sm" placeholder="{{ __('ประเภท') }}">
                                    </td>
                                    <td>
                                        <input type="number" name="entries[{{ $topic['number'] }}][score]" value="{{ old('entries.'.$topic['number'].'.score', $e?->score) }}" class="form-control form-control-sm text-center" min="0" max="10" placeholder="0-10">
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="{{ route('measure-risk-leve.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                    {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection

@push('css-page')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
@endpush
@push('script-page')
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/th.js"></script>
<script>
$(function() {
    flatpickr('#survey_date', { dateFormat: 'Y-m-d', locale: 'th', allowInput: false });
});
</script>
@endpush
