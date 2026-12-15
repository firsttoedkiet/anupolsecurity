@extends('layouts.app')
@section('page-title')
    {{ __('แก้ไขบันทึกบุคคลภายนอก') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('third-party-record.index') }}">{{ __('บันทึกบุคคลภายนอก') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Edit') }}</li>
    </ul>
@endsection

@section('content')
    {{ Form::model($record, ['route' => ['third-party-record.update', encrypt($record->id)], 'method' => 'PUT']) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('บันทึกบุคคลภายนอก') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="form-group col-md-4">
                            {{ Form::label('record_date', __('วันที่'), ['class' => 'form-label']) }}
                            {{ Form::text('record_date', old('record_date', $record->record_date?->format('Y-m-d')), ['class' => 'form-control', 'id' => 'record_date', 'required' => 'required', 'readonly' => 'readonly']) }}
                        </div>
                        <div class="form-group col-md-8">
                            {{ Form::label('title', __('หัวข้อ'), ['class' => 'form-label']) }}
                            {{ Form::text('title', old('title', $record->title), ['class' => 'form-control', 'placeholder' => __('หัวข้อเอกสาร')]) }}
                        </div>
                    </div>

                    <h6 class="mb-2">{{ __('รายการบุคคลภายนอก') }}</h6>
                    <div class="table-responsive mb-4" id="entries-table-wrapper">
                        <table class="table table-bordered table-sm">
                            <thead>
                                <tr>
                                    <th rowspan="2" class="text-center align-middle" style="width: 40px;">{{ __('ลำดับ') }}</th>
                                    <th rowspan="2" class="text-center align-middle" style="width: 100px;">{{ __('วัน เดือน ปี') }}</th>
                                    <th rowspan="2" class="text-center align-middle" style="width: 120px;">{{ __('ชื่อ-นามสกุล') }}</th>
                                    <th rowspan="2" class="text-center align-middle" style="width: 120px;">{{ __('หมายเลขบัตรประชาชน') }}</th>
                                    <th colspan="4" class="text-center">{{ __('ประเภทยานพาหนะ (1.รถยนต์ 2.จักรยานยนต์)') }}</th>
                                    <th colspan="2" class="text-center">{{ __('เวลา') }}</th>
                                    <th rowspan="2" class="text-center align-middle">{{ __('วัตถุประสงค์ที่ติดต่อ') }}</th>
                                    <th rowspan="2" class="text-center align-middle" style="width: 40px;"></th>
                                </tr>
                                <tr>
                                    <th style="width: 50px;">{{ __('1/2') }}</th>
                                    <th style="width: 80px;">{{ __('ยี่ห้อ') }}</th>
                                    <th style="width: 80px;">{{ __('ทะเบียน') }}</th>
                                    <th style="width: 70px;">{{ __('สี') }}</th>
                                    <th style="width: 70px;">{{ __('เข้า') }}</th>
                                    <th style="width: 70px;">{{ __('ออก') }}</th>
                                </tr>
                            </thead>
                            <tbody class="entries-tbody">
                                @php
                                    $entries = old('entries', $record->entries->map(fn($e) => [
                                        'entry_date' => $e->entry_date?->format('Y-m-d'),
                                        'full_name' => $e->full_name,
                                        'id_card' => $e->id_card,
                                        'vehicle_type' => $e->vehicle_type,
                                        'vehicle_brand' => $e->vehicle_brand,
                                        'vehicle_plate' => $e->vehicle_plate,
                                        'vehicle_color' => $e->vehicle_color,
                                        'time_in' => $e->time_in,
                                        'time_out' => $e->time_out,
                                        'purpose' => $e->purpose,
                                    ])->toArray());
                                    if (empty($entries)) { $entries = [['entry_date'=>'','full_name'=>'','id_card'=>'','vehicle_type'=>'','vehicle_brand'=>'','vehicle_plate'=>'','vehicle_color'=>'','time_in'=>'','time_out'=>'','purpose'=>'']]; }
                                @endphp
                                @foreach ($entries as $idx => $row)
                                <tr class="entry-row">
                                    <td class="text-center align-middle entry-no">{{ $idx + 1 }}</td>
                                    <td><input type="text" name="entries[{{ $idx }}][entry_date]" value="{{ $row['entry_date'] ?? '' }}" class="form-control form-control-sm entry-date" placeholder="{{ __('วันที่') }}" readonly></td>
                                    <td><input type="text" name="entries[{{ $idx }}][full_name]" value="{{ $row['full_name'] ?? '' }}" class="form-control form-control-sm" placeholder="{{ __('ชื่อ-นามสกุล') }}"></td>
                                    <td><input type="text" name="entries[{{ $idx }}][id_card]" value="{{ $row['id_card'] ?? '' }}" class="form-control form-control-sm" placeholder="{{ __('เลขบัตร') }}"></td>
                                    <td><select name="entries[{{ $idx }}][vehicle_type]" class="form-control form-control-sm">
                                        <option value="">{{ __('--') }}</option>
                                        <option value="1" {{ ($row['vehicle_type'] ?? '') == '1' ? 'selected' : '' }}>1</option>
                                        <option value="2" {{ ($row['vehicle_type'] ?? '') == '2' ? 'selected' : '' }}>2</option>
                                    </select></td>
                                    <td><input type="text" name="entries[{{ $idx }}][vehicle_brand]" value="{{ $row['vehicle_brand'] ?? '' }}" class="form-control form-control-sm" placeholder="{{ __('ยี่ห้อ') }}"></td>
                                    <td><input type="text" name="entries[{{ $idx }}][vehicle_plate]" value="{{ $row['vehicle_plate'] ?? '' }}" class="form-control form-control-sm" placeholder="{{ __('ทะเบียน') }}"></td>
                                    <td><input type="text" name="entries[{{ $idx }}][vehicle_color]" value="{{ $row['vehicle_color'] ?? '' }}" class="form-control form-control-sm" placeholder="{{ __('สี') }}"></td>
                                    <td><input type="text" name="entries[{{ $idx }}][time_in]" value="{{ $row['time_in'] ?? '' }}" class="form-control form-control-sm entry-time-in" placeholder="{{ __('เข้า') }}" readonly></td>
                                    <td><input type="text" name="entries[{{ $idx }}][time_out]" value="{{ $row['time_out'] ?? '' }}" class="form-control form-control-sm entry-time-out" placeholder="{{ __('ออก') }}" readonly></td>
                                    <td><input type="text" name="entries[{{ $idx }}][purpose]" value="{{ $row['purpose'] ?? '' }}" class="form-control form-control-sm" placeholder="{{ __('วัตถุประสงค์') }}"></td>
                                    <td class="align-middle"><button type="button" class="btn btn-outline-danger btn-sm entry-remove" title="{{ __('Remove') }}"><i class="ti ti-trash"></i></button></td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <button type="button" class="btn btn-secondary btn-sm entry-add"><i class="ti ti-plus me-1"></i> {{ __('Add') }}</button>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="{{ route('third-party-record.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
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
    flatpickr('#record_date', { dateFormat: 'Y-m-d', locale: 'th', allowInput: false });

    function updateEntryNumbers() {
        $('.entry-row').each(function(i) {
            $(this).find('.entry-no').text(i + 1);
            $(this).find('input, select').each(function() {
                var name = $(this).attr('name');
                if (name && name.match(/entries\[\d+\]/)) {
                    $(this).attr('name', name.replace(/entries\[\d+\]/, 'entries[' + i + ']'));
                }
            });
        });
    }

    function addEntryRow() {
        var idx = $('.entry-row').length;
        var $row = $('<tr class="entry-row">' +
            '<td class="text-center align-middle entry-no">' + (idx + 1) + '</td>' +
            '<td><input type="text" name="entries[' + idx + '][entry_date]" class="form-control form-control-sm entry-date" placeholder="{{ __("วันที่") }}" readonly></td>' +
            '<td><input type="text" name="entries[' + idx + '][full_name]" class="form-control form-control-sm" placeholder="{{ __("ชื่อ-นามสกุล") }}"></td>' +
            '<td><input type="text" name="entries[' + idx + '][id_card]" class="form-control form-control-sm" placeholder="{{ __("เลขบัตร") }}"></td>' +
            '<td><select name="entries[' + idx + '][vehicle_type]" class="form-control form-control-sm"><option value="">{{ __("--") }}</option><option value="1">1</option><option value="2">2</option></select></td>' +
            '<td><input type="text" name="entries[' + idx + '][vehicle_brand]" class="form-control form-control-sm" placeholder="{{ __("ยี่ห้อ") }}"></td>' +
            '<td><input type="text" name="entries[' + idx + '][vehicle_plate]" class="form-control form-control-sm" placeholder="{{ __("ทะเบียน") }}"></td>' +
            '<td><input type="text" name="entries[' + idx + '][vehicle_color]" class="form-control form-control-sm" placeholder="{{ __("สี") }}"></td>' +
            '<td><input type="text" name="entries[' + idx + '][time_in]" class="form-control form-control-sm entry-time-in" placeholder="{{ __("เข้า") }}" readonly></td>' +
            '<td><input type="text" name="entries[' + idx + '][time_out]" class="form-control form-control-sm entry-time-out" placeholder="{{ __("ออก") }}" readonly></td>' +
            '<td><input type="text" name="entries[' + idx + '][purpose]" class="form-control form-control-sm" placeholder="{{ __("วัตถุประสงค์") }}"></td>' +
            '<td class="align-middle"><button type="button" class="btn btn-outline-danger btn-sm entry-remove" title="{{ __("Remove") }}"><i class="ti ti-trash"></i></button></td></tr>');
        $('.entries-tbody').append($row);
        $row.find('.entry-date').flatpickr({ dateFormat: 'Y-m-d', locale: 'th', allowInput: false });
        $row.find('.entry-time-in').flatpickr({ enableTime: true, noCalendar: true, dateFormat: 'H:i', time_24hr: true, allowInput: false });
        $row.find('.entry-time-out').flatpickr({ enableTime: true, noCalendar: true, dateFormat: 'H:i', time_24hr: true, allowInput: false });
        updateEntryNumbers();
    }

    $('.entry-add').on('click', addEntryRow);
    $('#entries-table-wrapper').on('click', '.entry-remove', function() {
        if ($('.entry-row').length > 1) {
            $(this).closest('.entry-row').remove();
            updateEntryNumbers();
        }
    });

    $('.entries-tbody .entry-date').each(function() {
        if (!$(this).data('flatpickr')) {
            flatpickr(this, { dateFormat: 'Y-m-d', locale: 'th', allowInput: false });
        }
    });
    $('.entries-tbody .entry-time-in').each(function() {
        if (!$(this).data('flatpickr')) {
            flatpickr(this, { enableTime: true, noCalendar: true, dateFormat: 'H:i', time_24hr: true, allowInput: false });
        }
    });
    $('.entries-tbody .entry-time-out').each(function() {
        if (!$(this).data('flatpickr')) {
            flatpickr(this, { enableTime: true, noCalendar: true, dateFormat: 'H:i', time_24hr: true, allowInput: false });
        }
    });
});
</script>
@endpush
