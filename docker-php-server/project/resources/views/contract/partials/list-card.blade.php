<div class="row">
    <div class="col-sm-12">
        <div class="card table-card">
            <div class="card-header">
                <div class="row align-items-center g-2">
                    <div class="col">
                        <h5>{{ $listTitle }}</h5>
                    </div>
                    @can('create contract')
                        <div class="col-auto">
                            <a href="#" class="btn btn-secondary customModal" data-size="lg"
                                data-url="{{ route('contract.create', ['party' => $party]) }}"
                                data-title="{{ __('Create New Contract') }}">
                                <i class="ti ti-circle-plus align-text-bottom"></i> {{ __('Create Contract') }}</a>
                        </div>
                    @endcan
                </div>
            </div>
            <div class="card-body pt-0">
                <div class="dt-responsive table-responsive">
                    <table class="table table-hover advance-datatable-laravel-page">
                        <thead>
                            <tr>
                                <th>{{ __('Name') }}</th>
                                <th>{{ __('Type') }}</th>
                                <th>{{ __('Attachment') }}</th>
                                @if (Gate::check('edit contract') || Gate::check('delete contract') || Gate::check('show contract'))
                                    <th>{{ __('Action') }}</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($contracts as $item)
                                <tr>
                                    <td>{{ optional($item->usedData)->name ?? '-' }} </td>
                                    <td>{{ optional($item->usedData)->type ?? '-' }} </td>
                                    <td>
                                        @forelse ($item->attachmentList() as $fn)
                                            <a href="{{ Storage::url('upload/contract/' . $fn) }}" target="_blank" class="me-1 d-inline-block" title="{{ $fn }}"><i data-feather="file"></i></a>
                                        @empty
                                            -
                                        @endforelse
                                    </td>
                                    @if (Gate::check('edit contract') || Gate::check('delete contract') || Gate::check('show contract'))
                                        <td>
                                            <div class="cart-action">
                                                {!! Form::open(['method' => 'DELETE', 'class' => 'js-void-form', 'route' => ['contract.destroy', encrypt($item->id)]]) !!}
                                                @can('show contract')
                                                    <a class="avtar avtar-xs btn-link-info text-info customModal" data-bs-toggle="tooltip"
                                                        data-size="lg" data-bs-original-title="{{ __('Show') }}"
                                                        href="#" data-url="{{ route('contract.show', encrypt($item->id)) }}"
                                                        data-title="{{ __('Show Contract') }}"> <i data-feather="eye"></i></a>
                                                @endcan
                                                @can('edit contract')
                                                    <a class="avtar avtar-xs btn-link-secondary text-secondary customModal" data-bs-toggle="tooltip"
                                                        data-size="lg" data-bs-original-title="{{ __('Edit') }}"
                                                        href="#" data-url="{{ route('contract.edit', encrypt($item->id)) }}"
                                                        data-title="{{ __('Edit Contract') }}"> <i data-feather="edit"></i></a>
                                                @endcan
                                                @can('delete contract')
                                                    <a class=" avtar avtar-xs btn-link-danger text-danger confirm_dialog" data-bs-toggle="tooltip"
                                                        data-bs-original-title="{{ __('Detete') }}" href="#"> <i
                                                            data-feather="trash-2"></i></a>
                                                @endcan
                                                {!! Form::close() !!}
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                    @include('partials.pagination', ['paginator' => $contracts])

            </div>
        </div>
    </div>
</div>
