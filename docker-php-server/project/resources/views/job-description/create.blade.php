@extends('layouts.app')
@section('page-title')
    {{ __('สร้างใบกำหนดหน้าที่งาน') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('job-description.index') }}">{{ __('ใบกำหนดหน้าที่งาน') }}</a></li>
        <li class="breadcrumb-item active">{{ __('สร้าง') }}</li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            {{ Form::open(['route' => 'job-description.store', 'method' => 'post', 'id' => 'job-description-form']) }}
            <div class="card">
                <div class="card-header"><h5>{{ __('ข้อมูลตำแหน่งงาน') }}</h5></div>
                <div class="card-body">
                    <div class="row">
                        <div class="form-group col-md-12">
                            {{ Form::label('position', __('ตำแหน่ง'), ['class' => 'form-label']) }}
                            {{ Form::text('position', null, ['class' => 'form-control', 'required' => true, 'placeholder' => __('ฝ่ายปฏิบัติการ (สายตรวจ) บริษัท ...')]) }}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('superior', __('ผู้บังคับบัญชา'), ['class' => 'form-label']) }}
                            {{ Form::text('superior', null, ['class' => 'form-control', 'placeholder' => __('หัวหน้าศูนย์ประสานงานฯ')]) }}
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('subordinates', __('ผู้ใต้บังคับบัญชา'), ['class' => 'form-label']) }}
                            {{ Form::text('subordinates', null, ['class' => 'form-control', 'placeholder' => __('หัวหน้าชุดรักษาความปลอดภัย และพนักงานรักษาความปลอดภัย')]) }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">{{ __('หน้าที่ความรับผิดชอบและอำนาจการตัดสินใจ') }}</h5>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="add-responsibility"><i class="ti ti-plus"></i> {{ __('เพิ่ม') }}</button>
                </div>
                <div class="card-body">
                    <div id="responsibilities-container">
                        <div class="input-group mb-2 responsibility-row">
                            <span class="input-group-text" style="min-width: 35px;">1.</span>
                            {{ Form::text('responsibilities[]', null, ['class' => 'form-control']) }}
                            <button type="button" class="btn btn-outline-danger remove-row"><i class="ti ti-trash"></i></button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">{{ __('คุณสมบัติ') }}</h5>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="add-qualification"><i class="ti ti-plus"></i> {{ __('เพิ่ม') }}</button>
                </div>
                <div class="card-body">
                    <div id="qualifications-container">
                        <div class="input-group mb-2 qualification-row">
                            <span class="input-group-text" style="min-width: 35px;">1.</span>
                            {{ Form::text('qualifications[]', null, ['class' => 'form-control']) }}
                            <button type="button" class="btn btn-outline-danger remove-row"><i class="ti ti-trash"></i></button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">{{ __('ความสามารถที่จำเป็น (การฝึกอบรมพื้นฐาน)') }}</h5>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="add-ability"><i class="ti ti-plus"></i> {{ __('เพิ่ม') }}</button>
                </div>
                <div class="card-body">
                    <div id="abilities-container">
                        <div class="input-group mb-2 ability-row">
                            <span class="input-group-text" style="min-width: 35px;">1.</span>
                            {{ Form::text('essential_abilities[]', null, ['class' => 'form-control']) }}
                            <button type="button" class="btn btn-outline-danger remove-row"><i class="ti ti-trash"></i></button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5>{{ __('ผู้ลงนาม') }}</h5></div>
                <div class="card-body">
                    <p class="text-muted small mb-3">{{ __('ลงลายเซ็นในช่องด้านล่าง — จะแสดงในเอกสารพิมพ์โดยไม่ต้องแนบไฟล์') }}</p>
                    <div class="row">
                        <div class="form-group col-md-6">
                            {{ Form::label('prepared_by_name', __('ผู้จัดทำ'), ['class' => 'form-label']) }}
                            {{ Form::text('prepared_by_name', null, ['class' => 'form-control']) }}
                            @include('partials.signature-pad-inline', ['roleKey' => 'prepared', 'existingPath' => null])
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('reviewed_by_name', __('ผู้ทบทวน'), ['class' => 'form-label']) }}
                            {{ Form::text('reviewed_by_name', null, ['class' => 'form-control']) }}
                            @include('partials.signature-pad-inline', ['roleKey' => 'reviewed', 'existingPath' => null])
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('approved_by_name', __('ผู้อนุมัติ'), ['class' => 'form-label']) }}
                            {{ Form::text('approved_by_name', null, ['class' => 'form-control']) }}
                            @include('partials.signature-pad-inline', ['roleKey' => 'approved', 'existingPath' => null])
                        </div>
                        <div class="form-group col-md-6">
                            {{ Form::label('acknowledged_by_name', __('รับทราบในตำแหน่ง'), ['class' => 'form-label']) }}
                            {{ Form::text('acknowledged_by_name', null, ['class' => 'form-control']) }}
                            @include('partials.signature-pad-inline', ['roleKey' => 'acknowledged', 'existingPath' => null])
                        </div>
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <a href="{{ route('job-description.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                {{ Form::submit(__('บันทึก'), ['class' => 'btn btn-secondary']) }}
            </div>
            {{ Form::close() }}
        </div>
    </div>

    @push('script-page')
    <script>
        function renumberRows(container, prefix) {
            container.find('.' + prefix + '-row').each(function(i) {
                $(this).find('.input-group-text').first().text((i + 1) + '.');
            });
        }
        $(function() {
            $('#add-responsibility').on('click', function() {
                var n = $('#responsibilities-container .responsibility-row').length + 1;
                var html = '<div class="input-group mb-2 responsibility-row"><span class="input-group-text" style="min-width:35px">' + n + '.</span><input type="text" name="responsibilities[]" class="form-control"><button type="button" class="btn btn-outline-danger remove-row"><i class="ti ti-trash"></i></button></div>';
                $('#responsibilities-container').append(html);
            });
            $('#add-qualification').on('click', function() {
                var n = $('#qualifications-container .qualification-row').length + 1;
                var html = '<div class="input-group mb-2 qualification-row"><span class="input-group-text" style="min-width:35px">' + n + '.</span><input type="text" name="qualifications[]" class="form-control"><button type="button" class="btn btn-outline-danger remove-row"><i class="ti ti-trash"></i></button></div>';
                $('#qualifications-container').append(html);
            });
            $('#add-ability').on('click', function() {
                var n = $('#abilities-container .ability-row').length + 1;
                var html = '<div class="input-group mb-2 ability-row"><span class="input-group-text" style="min-width:35px">' + n + '.</span><input type="text" name="essential_abilities[]" class="form-control"><button type="button" class="btn btn-outline-danger remove-row"><i class="ti ti-trash"></i></button></div>';
                $('#abilities-container').append(html);
            });
            $(document).on('click', '.remove-row', function() {
                var row = $(this).closest('.input-group');
                if (row.closest('#responsibilities-container').length) {
                    row.remove();
                    renumberRows($('#responsibilities-container'), 'responsibility');
                } else if (row.closest('#qualifications-container').length) {
                    row.remove();
                    renumberRows($('#qualifications-container'), 'qualification');
                } else if (row.closest('#abilities-container').length) {
                    row.remove();
                    renumberRows($('#abilities-container'), 'ability');
                }
            });
        });
    </script>
    @endpush
@endsection
