@extends('layouts.app')

@section('page-title')
    {{ __('Create Document Template') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('marketing.templates.index') }}">{{ __('Document Templates') }}</a></li>
    <li class="breadcrumb-item" aria-current="page">{{ __('Create') }}</li>
@endsection

@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('Create Document Template') }}</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('marketing.templates.store') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="name" class="form-label">{{ __('Template Name') }} <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                                    value="{{ old('name') }}" required maxlength="255">
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-4">
                                <label for="doc_type" class="form-label">{{ __('Document Type') }} <span class="text-danger">*</span></label>
                                <select name="doc_type" id="doc_type" class="form-select basic-select @error('doc_type') is-invalid @enderror" required>
                                    @foreach ($docTypes as $value => $label)
                                        <option value="{{ $value }}" {{ old('doc_type') === $value ? 'selected' : '' }}>
                                            {{ __($label) }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('doc_type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-2">
                                <label for="is_active" class="form-label">{{ __('Status') }}</label>
                                <select name="is_active" id="is_active" class="form-select basic-select">
                                    <option value="1" {{ old('is_active', '1') == '1' ? 'selected' : '' }}>{{ __('Active') }}</option>
                                    <option value="0" {{ old('is_active') === '0' ? 'selected' : '' }}>{{ __('Inactive') }}</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="file" class="form-label">{{ __('Template File (PDF/DOC/DOCX/Image)') }}</label>
                                <input type="file" name="file" id="file" class="form-control @error('file') is-invalid @enderror"
                                    accept=".pdf,.doc,.docx,.png,.jpg,.jpeg">
                                @error('file')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="change_note" class="form-label">{{ __('Change Note') }}</label>
                                <input type="text" name="change_note" id="change_note" class="form-control @error('change_note') is-invalid @enderror"
                                    value="{{ old('change_note', __('Initial version')) }}" maxlength="1000">
                                @error('change_note')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12">
                                <label for="body_html" class="form-label">{{ __('Template HTML Content (Optional)') }}</label>
                                <textarea name="body_html" id="body_html" rows="8" class="form-control @error('body_html') is-invalid @enderror">{{ old('body_html') }}</textarea>
                                @error('body_html')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mt-4 d-flex justify-content-end gap-2">
                            <a href="{{ route('marketing.templates.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                            <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
