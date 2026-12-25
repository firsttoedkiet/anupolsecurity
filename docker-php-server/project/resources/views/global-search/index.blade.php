@extends('layouts.app')

@section('page-title')
    {{ __('global_search.page_title') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item active">{{ __('global_search.page_title') }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('global_search.page_title') }}</h5>
                </div>
                <div class="card-body">
                    <form method="get" action="{{ route('global-search.index') }}" class="mb-4">
                        <div class="input-group">
                            <span class="input-group-text"><i class="ti ti-search"></i></span>
                            <input type="search" name="q" class="form-control" value="{{ $q }}"
                                placeholder="{{ __('global_search.placeholder') }}" autocomplete="off" minlength="2"
                                autofocus required />
                            <button type="submit" class="btn btn-primary">{{ __('Search') }}</button>
                        </div>
                        <small class="text-muted">{{ __('global_search.hint_min_length') }}</small>
                    </form>

                    @if ($q !== '' && mb_strlen($q) < 2)
                        <p class="text-muted mb-0">{{ __('global_search.hint_min_length') }}</p>
                    @elseif ($q === '')
                        <p class="text-muted mb-0">{{ __('global_search.empty_prompt') }}</p>
                    @elseif (($result['total'] ?? 0) === 0)
                        <p class="text-muted mb-0">{{ __('global_search.no_results', ['query' => $q]) }}</p>
                    @else
                        <p class="text-muted small mb-3">
                            {{ __('global_search.results_count', ['count' => $result['total'], 'query' => $q]) }}
                        </p>
                        @foreach ($result['groups'] as $group)
                            <h6 class="text-uppercase text-muted mt-3 mb-2">{{ $group['label'] }}</h6>
                            <div class="list-group mb-3">
                                @foreach ($group['items'] as $item)
                                    <a href="{{ $item['url'] }}"
                                        class="list-group-item list-group-item-action d-flex align-items-start gap-2">
                                        <i class="ti {{ $item['icon'] ?? 'ti-point' }} mt-1"></i>
                                        <span>
                                            <span class="d-block fw-semibold">{{ $item['title'] }}</span>
                                            @if (!empty($item['subtitle']))
                                                <span class="d-block small text-muted">{{ $item['subtitle'] }}</span>
                                            @endif
                                        </span>
                                    </a>
                                @endforeach
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection