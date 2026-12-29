@extends('layouts.app')
@section('page-title')
    {{ __('File history') }}
@endsection
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('documents.index') }}">{{ __('Document Center') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('File history') }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card table-card mb-3">
                <div class="card-header">
                    <h5>{{ $meta['title'] ?? $fileCol }} — {{ \App\Support\DocumentCenterRegistry::recordLabel($moduleKey, $record) }}</h5>
                </div>
                <div class="card-body py-2 small text-muted">
                    {{ $entry['label'] }} · ID {{ $record->id }} · {{ __('Uploaded') }}
                    {{ $createdAt ? btDate($createdAt, 'd/m/Y H:i') : '—' }}
                    @if ($currentPath)
                        · {{ __('Current file') }}: {{ basename($currentPath) }}
                        @if (! Storage::disk('public')->exists($currentPath))
                            <span class="badge bg-danger">{{ __('File missing') }}</span>
                        @endif
                    @endif
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><h5>{{ __('Version history') }} ({{ $versions->count() }})</h5></div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{{ __('File') }}</th>
                                <th>{{ __('Replaced at') }}</th>
                                <th>{{ __('Replaced by') }}</th>
                                <th>{{ __('Size') }}</th>
                                <th class="text-end">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($versions as $i => $version)
                                <tr>
                                    <td>{{ $versions->count() - $i }}</td>
                                    <td>{{ $version->file_name }}</td>
                                    <td class="text-nowrap">{{ $version->replaced_at ? btDate($version->replaced_at, 'd/m/Y H:i') : '—' }}</td>
                                    <td>{{ $userNames[$version->replaced_by] ?? '—' }}</td>
                                    <td>{{ $version->size_bytes ? number_format($version->size_bytes / 1024).' KB' : '—' }}</td>
                                    <td class="text-end">
                                        @if ($version->file_path && Storage::disk('public')->exists($version->file_path))
                                            <a class="btn btn-sm btn-outline-primary"
                                               href="{{ signedDownloadUrl('documents.version-download', ['v' => $version->id]) }}">{{ __('Download') }}</a>
                                        @else
                                            <span class="badge bg-secondary">{{ __('Not retained') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-3">{{ __('No records found.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5>{{ __('Access history') }} ({{ $accesses->count() }})</h5></div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('Date') }}</th>
                                <th>{{ __('User') }}</th>
                                <th>{{ __('Action') }}</th>
                                <th>IP</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($accesses as $access)
                                <tr>
                                    <td class="text-nowrap">{{ btDate($access->created_at, 'd/m/Y H:i') }}</td>
                                    <td>{{ $userNames[$access->user_id] ?? '—' }}</td>
                                    <td><span class="badge bg-light text-dark border">{{ $access->action }}</span></td>
                                    <td class="small text-muted">{{ $access->ip ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">{{ __('No records found.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <a href="{{ route('documents.index', ['module' => $moduleKey]) }}" class="btn btn-outline-secondary mt-3">{{ __('Back') }}</a>
        </div>
    </div>
@endsection
