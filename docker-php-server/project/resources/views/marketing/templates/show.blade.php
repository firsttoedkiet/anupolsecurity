@extends('layouts.app')

@section('page-title')
    {{ __('Document Template') }} - {{ $template->name }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('marketing.templates.index') }}">{{ __('Document Templates') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ $template->name }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h5 class="mb-1">{{ $template->name }}</h5>
                        <div class="text-muted small">
                            <span class="badge bg-info text-white me-1">{{ __($docTypes[$template->doc_type] ?? $template->doc_type) }}</span>
                            @if($template->is_active)
                                <span class="badge bg-success me-1">{{ __('Active') }}</span>
                            @else
                                <span class="badge bg-secondary me-1">{{ __('Inactive') }}</span>
                            @endif
                            @if($template->currentVersion)
                                {{ __('Current Version') }}: <strong>v{{ $template->currentVersion->version_no }}</strong>
                            @endif
                            @if($template->legacy_contract_setting_id)
                                | {{ __('Linked Contract Setting') }} #{{ $template->legacy_contract_setting_id }}
                            @endif
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('marketing.templates.index') }}" class="btn btn-light btn-sm">
                            <i class="ti ti-arrow-left align-text-bottom"></i> {{ __('Back') }}
                        </a>
                        @if($template->currentVersion && $template->currentVersion->file_path)
                            <a href="{{ signedDownloadUrl('marketing.templates.versions.download', $template->currentVersion->id) }}" class="btn btn-primary btn-sm">
                                <i class="ti ti-download align-text-bottom"></i> {{ __('Download Current') }}
                            </a>
                        @endif
                    </div>
                </div>
                @if($template->currentVersion && $template->currentVersion->body_html)
                    <div class="card-body">
                        <h6 class="fw-bold mb-2">{{ __('Current Version Content') }} (v{{ $template->currentVersion->version_no }})</h6>
                        <div class="border rounded p-3 bg-light" style="font-family: 'Sarabun', sans-serif;">
                            {!! $template->currentVersion->body_html !!}
                        </div>
                    </div>
                @endif
            </div>
        </div>

        @canany(['manage document template', 'manage contract template', 'edit document template', 'edit contract template'])
            <div class="col-sm-12">
                <div class="card mb-3">
                    <div class="card-header">
                        <h5>{{ __('Add New Version') }}</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('marketing.templates.versions.store', $template->id) }}" enctype="multipart/form-data">
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="file" class="form-label">{{ __('Upload New File (Optional)') }}</label>
                                    <input type="file" name="file" id="file" class="form-control @error('file') is-invalid @enderror"
                                        accept=".pdf,.doc,.docx,.png,.jpg,.jpeg">
                                    @error('file')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="change_note" class="form-label">{{ __('Change Note') }}</label>
                                    <input type="text" name="change_note" id="change_note" class="form-control @error('change_note') is-invalid @enderror"
                                        value="{{ old('change_note') }}" maxlength="1000">
                                    @error('change_note')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-12">
                                    <label for="body_html" class="form-label">{{ __('HTML Content (Optional)') }}</label>
                                    <textarea name="body_html" id="body_html" rows="5" class="form-control @error('body_html') is-invalid @enderror">{{ old('body_html') }}</textarea>
                                    @error('body_html')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="mt-3 d-flex justify-content-end">
                                <button type="submit" class="btn btn-primary btn-sm">
                                    <i class="ti ti-upload align-text-bottom"></i> {{ __('Publish New Version') }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endcanany

        <div class="col-sm-12">
            <div class="card table-card">
                <div class="card-header">
                    <h5>{{ __('Version History') }}</h5>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>{{ __('Version') }}</th>
                                    <th>{{ __('Change Note') }}</th>
                                    <th>{{ __('File') }}</th>
                                    <th>{{ __('Created By') }}</th>
                                    <th>{{ __('Created At') }}</th>
                                    <th>{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($template->versions as $version)
                                    <tr>
                                        <td>
                                            v{{ $version->version_no }}
                                            @if($template->current_version_id === $version->id)
                                                <span class="badge bg-success ms-1">{{ __('Current') }}</span>
                                            @endif
                                        </td>
                                        <td>{{ $version->change_note ?: '-' }}</td>
                                        <td>{{ $version->file_path ? basename($version->file_path) : '-' }}</td>
                                        <td>{{ $version->creator?->name ?? '-' }}</td>
                                        <td>{{ $version->created_at ? btDate($version->created_at, 'd/m/Y H:i') : '-' }}</td>
                                        <td>
                                            @if($version->file_path)
                                                <a href="{{ signedDownloadUrl('marketing.templates.versions.download', $version->id) }}" class="btn btn-outline-primary btn-sm">
                                                    <i class="ti ti-download align-text-bottom"></i> {{ __('Download') }}
                                                </a>
                                            @else
                                                <span class="text-muted small">{{ __('HTML only') }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted">{{ __('No versions available') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
