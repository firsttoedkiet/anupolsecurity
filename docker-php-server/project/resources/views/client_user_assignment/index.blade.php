@php use Collective\Html\FormFacade as Form; @endphp
@extends('layouts.app')
@section('page-title')
    {{ __('Client user assignment') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item">
            <a href="{{ route('dashboard') }}">
                {{ __('Dashboard') }}
            </a>
        </li>
        <li class="breadcrumb-item active">
            <a href="#">{{ __('Client user assignment') }}</a>
        </li>
    </ul>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Client user assignment list') }}</h5>
                        </div>
                        @if (Gate::check('create client user assignment'))
                            <div class="col-auto">
                                <a class="btn btn-secondary customModal" href="#" data-size="lg"
                                    data-url="{{ route('client-user-assignment.create') }}"
                                    data-title="{{ __('Create client user assignment') }}">
                                    <i class="ti ti-circle-plus align-text-bottom"></i>
                                    {{ __('Create client user assignment') }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card-body pt-0">
                    @if (session('info'))
                        <div class="alert alert-info alert-dismissible fade show" role="alert">
                            {{ session('info') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    <th>{{ __('User') }}</th>
                                    <th>{{ __('Client Name') }}</th>
                                    <th>{{ __('Client Location') }}</th>
                                    <th>{{ __('Duty') }}</th>
                                    <th>{{ __('Start Date') }}</th>
                                    <th>{{ __('End Date') }}</th>
                                    @if (Gate::check('show client user assignment') || Gate::check('edit client user assignment') || Gate::check('delete client user assignment'))
                                        <th>{{ __('Action') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($assignments as $row)
                                    <tr>
                                        <td>{{ $row->assigneeUser?->name }}</td>
                                        <td>{{ $row->clientUser?->name }}</td>
                                        <td>
                                            @if ($row->clientLocation)
                                                {{ $row->clientLocation->site_name ?: $row->clientLocation->location }}
                                            @endif
                                        </td>
                                        <td>{{ $row->dutys?->title }}</td>
                                        <td>{{ $row->start_date ? dateFormat($row->start_date) : '' }}</td>
                                        <td>{{ $row->end_date ? dateFormat($row->end_date) : '' }}</td>
                                        @if (Gate::check('show client user assignment') || Gate::check('edit client user assignment') || Gate::check('delete client user assignment'))
                                            <td>
                                                <div class="cart-action">
                                                    {!! Form::open(['method' => 'DELETE', 'route' => ['client-user-assignment.destroy', encrypt($row->id)]]) !!}
                                                    @can('show client user assignment')
                                                        <a class="avtar avtar-xs btn-link-warning text-warning" data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Detail') }}"
                                                            href="{{ route('client-user-assignment.show', encrypt($row->id)) }}">
                                                            <i data-feather="eye"></i></a>
                                                    @endcan
                                                    @if (Gate::check('edit client user assignment'))
                                                        <button type="button" class="avtar avtar-xs btn-link-info text-info border-0 bg-transparent p-0"
                                                            data-bs-toggle="modal" data-bs-target="#cuaInsertModal"
                                                            title="{{ __('Insert work') }}"
                                                            data-post-url="{{ route('client-user-assignment.insert', encrypt($row->id)) }}"
                                                            data-range-start="{{ $row->start_date ? \Carbon\Carbon::parse($row->start_date)->format('Y-m-d') : '' }}"
                                                            data-range-end="{{ $row->end_date ? \Carbon\Carbon::parse($row->end_date)->format('Y-m-d') : '' }}">
                                                            <i data-feather="calendar"></i>
                                                        </button>
                                                        <a class="avtar avtar-xs btn-link-secondary text-secondary customModal" data-bs-toggle="tooltip"
                                                            data-size="lg" data-bs-original-title="{{ __('Edit') }}"
                                                            href="#"
                                                            data-url="{{ route('client-user-assignment.edit', encrypt($row->id)) }}"
                                                            data-title="{{ __('Edit client user assignment') }}"> <i
                                                                data-feather="edit"></i></a>
                                                    @endif
                                                    @if (Gate::check('delete client user assignment'))
                                                        <a class="avtar avtar-xs btn-link-danger text-danger confirm_dialog" data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Detete') }}" href="#"> <i
                                                                data-feather="trash-2"></i></a>
                                                    @endif
                                                    {!! Form::close() !!}
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($assignments->hasPages())
                        <div class="d-flex justify-content-end mt-3">
                            {{ $assignments->withQueryString()->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if (Gate::check('edit client user assignment'))
        <div class="modal fade" id="cuaInsertModal" tabindex="-1" aria-labelledby="cuaInsertModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    {{ Form::open(['url' => old('insert_post_url', '#'), 'method' => 'post', 'id' => 'cuaInsertForm']) }}
                    @csrf
                    <input type="hidden" name="insert_context_url" value="{{ old('insert_context_url', request()->fullUrl()) }}">
                    <input type="hidden" name="insert_post_url" id="cua_insert_post_url_field" value="{{ old('insert_post_url') }}">
                    <div class="modal-header">
                        <h5 class="modal-title" id="cuaInsertModalLabel">{{ __('Insert work') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted mb-3" id="cuaInsertRangeHint"></p>
                        @if ($errors->any() && old('insert_post_url'))
                            <div class="alert alert-danger small">
                                <ul class="mb-0 ps-3">
                                    @foreach ($errors->all() as $err)
                                        <li>{{ $err }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        <div class="row">
                            <div class="form-group col-md-6 mb-3">
                                {{ Form::label('insert_start', __('Insert start date'), ['class' => 'form-label']) }}
                                {{ Form::date('insert_start', old('insert_start'), ['class' => 'form-control', 'required' => true]) }}
                            </div>
                            <div class="form-group col-md-6 mb-3">
                                {{ Form::label('insert_end', __('Insert end date'), ['class' => 'form-label']) }}
                                {{ Form::date('insert_end', old('insert_end'), ['class' => 'form-control', 'required' => true]) }}
                            </div>
                            <div class="form-group col-md-6 mb-3">
                                {{ Form::label('client', __('Client'), ['class' => 'form-label']) }}
                                {!! Form::select('client', $clients, old('client'), [
                                    'class' => 'form-control basic-select hidesearch',
                                    'required' => true,
                                    'id' => 'cua_insert_client',
                                ]) !!}
                            </div>
                            <div class="form-group col-md-6 mb-3">
                                {{ Form::label('location', __('location'), ['class' => 'form-label']) }}
                                <div class="cua_insert_location_div" id="cua_insert_location_div">
                                    <select class="form-control hidesearch" id="cua_insert_location" name="location" required>
                                        <option value="">{{ __('Select location') }}</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group col-md-6 mb-3">
                                {{ Form::label('duty_time', __('duty time'), ['class' => 'form-label']) }}
                                {!! Form::select('duty_time', $duty_times, old('duty_time'), [
                                    'class' => 'form-control basic-select hidesearch',
                                    'required' => true,
                                    'id' => 'cua_insert_duty',
                                ]) !!}
                            </div>
                            <div class="form-group col-12 mb-3">
                                {{ Form::label('notes', __('notes'), ['class' => 'form-label']) }}
                                {{ Form::textarea('notes', old('notes'), ['class' => 'form-control', 'rows' => 2]) }}
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('Submit') }}</button>
                    </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
    @endif
@endsection

@push('script-page')
    <script>
        (function() {
            var modalEl = document.getElementById('cuaInsertModal');
            if (modalEl) {
                modalEl.addEventListener('show.bs.modal', function(event) {
                    var btn = event.relatedTarget;
                    var form = document.getElementById('cuaInsertForm');
                    var hint = document.getElementById('cuaInsertRangeHint');
                    var postField = document.getElementById('cua_insert_post_url_field');
                    if (btn && btn.getAttribute('data-post-url') && form) {
                        var u = btn.getAttribute('data-post-url');
                        form.setAttribute('action', u);
                        if (postField) postField.value = u;
                    }
                    if (hint && btn) {
                        var rs = btn.getAttribute('data-range-start') || '';
                        var re = btn.getAttribute('data-range-end') || '';
                        hint.textContent = rs && re ?
                            '{{ __('Original assignment') }}: ' + rs + ' — ' + re :
                            '';
                    }
                });
                @if (old('insert_post_url'))
                document.addEventListener('DOMContentLoaded', function() {
                    var m = new bootstrap.Modal(modalEl);
                    m.show();
                });
                @endif
            }
        })();
    </script>
    <script>
        $(document).on("change", "#cua_insert_client", function() {
            var value = $(this).val();
            var preselect = $(this).data('preselect-location');
            $.ajax({
                type: "POST",
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                url: "{{ route('client.location') }}",
                data: {
                    value: value,
                },
                success: function(response) {
                    var opts = '<option value="">{{ __('Select location') }}</option>';
                    $.each(response.location, function(key, val) {
                        opts += '<option value="' + key + '">' + val + '</option>';
                    });
                    $('#cua_insert_location_div').html(
                        '<select class="form-control hidesearch" id="cua_insert_location" name="location" required>' +
                        opts + '</select>');
                    if (preselect) {
                        $('#cua_insert_location').val(String(preselect));
                        $('#cua_insert_client').removeData('preselect-location');
                    }
                    if (typeof select2 === 'function') {
                        select2();
                    }
                }
            });
        });
        @if (old('client') && old('insert_post_url'))
        $(function() {
            var cid = @json(old('client'));
            var lid = @json(old('location'));
            if (cid) {
                $('#cua_insert_client').data('preselect-location', lid);
                $('#cua_insert_client').val(String(cid)).trigger('change');
            }
        });
        @endif
    </script>
    <script>
        $(document).on("change", "#client", function(e) {
            var value = $(this).val();
            $.ajax({
                type: "POST",
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                url: "{{ route('client.location') }}",
                data: {
                    value: value,
                },

                success: function(response) {
                    $('.location').empty();
                    var locationDropdown = `<select class="form-control hidesearch location" id="location" name="location">
                                <option value="">{{ __('Select location') }}</option>`;

                    $.each(response.location, function(key, value) {
                        locationDropdown += `<option value="${key}">${value}</option>`;
                    });

                    locationDropdown += `</select>`;

                    $('.location_div').html(locationDropdown);

                    select2();
                }


            });
        });
    </script>
@endpush
