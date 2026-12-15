@extends('layouts.app')
@section('page-title')
    {{ __('Role') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item" aria-current="page"> {{ __('Role') }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card table-card">
                <div class="card-header">
                    <div class="row align-items-center g-2">
                        <div class="col">
                            <h5>{{ __('Role List') }}</h5>
                        </div>
                        @if (Gate::check('create role'))
                            <div class="col-auto">
                                <a class="btn btn-secondary"
                                href="{{ route('role.create') }}"> <i
                                        class="ti ti-circle-plus align-text-bottom"></i> {{ __('Create Role') }}</a>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div class="dt-responsive table-responsive">
                        <table class="table table-hover advance-datatable-laravel-page">
                            <thead>
                                <tr>
                                    <th>{{ __('Role') }}</th>
                                    <th>{{ __('Assigned Users') }}</th>
                                    <th>{{ __('Assigned Permissions') }}</th>
                                    <th class="text-right">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($roleData as $role)
                                    @php
                                        $assignedCount = \Auth::user()->roleWiseUserCount($role->name);
                                    @endphp
                                    <tr>
                                        <td>{{ ucfirst($role->name) }} </td>
                                        <td>
                                            @canany(['manage role', 'create role', 'edit role'])
                                                <button type="button"
                                                    class="btn btn-link p-0 align-baseline text-primary role-assigned-users-open"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#roleAssignedUsersModal"
                                                    data-fetch-url="{{ route('role.assigned-users', encrypt($role->id)) }}"
                                                    data-role-label="{{ e(ucfirst($role->name)) }}">{{ $assignedCount }}</button>
                                            @else
                                                <span class="text-body">{{ $assignedCount }}</span>
                                            @endcanany
                                        </td>
                                        <td>{{ $role->permissions()->count() }}</td>
                                        <td>
                                            <div class="cart-action">
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['role.destroy', encrypt($role->id)]]) !!}
                                                @can('edit role')
                                                    <a class="avtar avtar-xs btn-link-secondary text-secondary" data-bs-toggle="tooltip" data-bs-original-title="{{ __('Edit') }}"
                                                        href="{{ route('role.edit', encrypt($role->id)) }}"> <i data-feather="edit"></i></a>
                                                @endcan
                                                @if ($role->name != 'tenant' && $role->name != 'maintainer')
                                                    @can('delete role')
                                                        <a class=" avtar avtar-xs btn-link-danger text-danger confirm_dialog" data-bs-toggle="tooltip"
                                                            data-bs-original-title="{{ __('Detete') }}" href="#"> <i
                                                                data-feather="trash-2"></i></a>
                                                    @endcan
                                                @endif
                                                {!! Form::close() !!}
                                            </div>

                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @include('partials.pagination', ['paginator' => $roleData])

                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="roleAssignedUsersModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        {{ __('Assigned Users') }}
                        <span class="text-muted fw-normal fs-6 d-block role-assigned-users-subtitle"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body role-assigned-users-body"></div>
            </div>
        </div>
    </div>
@endsection

@push('css-page')
    <style>
        .role-assigned-users-open {
            text-decoration: underline dotted;
            text-underline-offset: 2px;
        }
    </style>
@endpush

@push('script-page')
    <script>
        (function () {
            var modalEl = document.getElementById('roleAssignedUsersModal');
            if (!modalEl || typeof bootstrap === 'undefined') {
                return;
            }
            var bodyEl = modalEl.querySelector('.role-assigned-users-body');
            var subtitleEl = modalEl.querySelector('.role-assigned-users-subtitle');
            var i18n = {
                empty: @json(__('No data')),
                error: @json(__('Something went wrong.')),
            };
            modalEl.addEventListener('show.bs.modal', function (event) {
                var trigger = event.relatedTarget;
                if (!trigger || !trigger.getAttribute('data-fetch-url')) {
                    return;
                }
                var url = trigger.getAttribute('data-fetch-url');
                var label = trigger.getAttribute('data-role-label') || '';
                subtitleEl.textContent = label;
                bodyEl.innerHTML = '<div class="text-center py-4"><span class="spinner-border text-primary" role="status"></span></div>';
                fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin'
                })
                    .then(function (r) {
                        if (!r.ok) {
                            throw new Error();
                        }
                        return r.json();
                    })
                    .then(function (data) {
                        var names = data.names || [];
                        if (names.length === 0) {
                            bodyEl.innerHTML = '<p class="text-muted mb-0">' + i18n.empty + '</p>';
                            return;
                        }
                        var ul = document.createElement('ul');
                        ul.className = 'list-group list-group-flush';
                        names.forEach(function (name) {
                            var li = document.createElement('li');
                            li.className = 'list-group-item';
                            li.textContent = name;
                            ul.appendChild(li);
                        });
                        bodyEl.innerHTML = '';
                        bodyEl.appendChild(ul);
                    })
                    .catch(function () {
                        bodyEl.innerHTML = '<p class="text-danger mb-0">' + i18n.error + '</p>';
                    });
            });
        })();
    </script>
@endpush
