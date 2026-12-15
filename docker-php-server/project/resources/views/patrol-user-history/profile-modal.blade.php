@php
    $profileBase = asset(Storage::url('upload/profile'));
    $tz = config('app.timezone');
    $attachments = $display['attachments'] ?? ($profile ? $profile->attachmentList() : []);
    $totalVisits = (int) ($stats?->visit_count ?? 0);
    $lastCheckIn = ! empty($stats?->last_check_in_at)
        ? \Carbon\Carbon::parse($stats->last_check_in_at)->timezone($tz)->format('d/m/Y H:i')
        : '—';
    $roleLabel = $user->roles->pluck('name')->implode(', ') ?: '—';
    $readOnly = empty($canEdit);
    $isPatrolUser = ! empty($isPatrolUser);
    $displayDob = $display['date_of_birth'] ?? null;
    $displayJoin = $display['work_start_date'] ?? null;
    $displayAddress = $display['address'] ?? null;
    $displayHistory = $display['personal_history'] ?? null;
    $historyDocumentUrl = $display['history_document_url'] ?? null;
    $filledFromGuard = ! empty($display['filled_from_guard']);
    $filledFromApplication = ! empty($display['filled_from_application']);
    $hasImportedData = $filledFromGuard || $filledFromApplication;

    $attachmentUrl = static function (array $doc) use ($user): string {
        $file = basename((string) ($doc['file'] ?? ''));
        if ($file === '') {
            return '#';
        }

        return route('patrol-user-history.attachment', [
            'userId' => $user->id,
            'filename' => $file,
        ]);
    };

    $attachmentLabel = static function (array $doc): string {
        $name = trim((string) ($doc['name'] ?? ''));
        if ($name !== '' && ! preg_match('/^\(\d+\)$/', $name)) {
            return $name;
        }

        $file = (string) ($doc['file'] ?? '');

        return $file !== '' ? $file : __('Document');
    };

    $primaryAttachments = [];
    $otherAttachments = [];
    $guardAttachments = [];

    foreach ($attachments as $index => $doc) {
        $entry = ['index' => $index, 'doc' => $doc];
        $source = $doc['source'] ?? 'profile';
        $file = (string) ($doc['file'] ?? '');
        $isPrimary = ! empty($doc['is_primary'])
            || ($source === 'profile' && ! empty($profile?->document) && $file === $profile->document);

        if ($source === 'guard') {
            $guardAttachments[] = $entry;
        } elseif ($isPrimary) {
            $primaryAttachments[] = $entry;
        } else {
            $otherAttachments[] = $entry;
        }
    }
@endphp
@if($readOnly)
    <div class="modal-body">
        <div class="row g-3">
            <div class="col-md-4 text-center">
                <img src="{{ !empty($user->profile) ? $profileBase . '/' . $user->profile : $profileBase . '/avatar.jpg' }}"
                    alt="{{ $user->name }}" class="rounded-circle mb-2"
                    style="width: 72px; height: 72px; object-fit: cover;">
                <p class="text-muted small mb-0">{{ $roleLabel }}</p>
                @if($isPatrolUser)
                    <p class="small mb-0 mt-2">{{ __('Total patrol visits') }}: <strong>{{ $totalVisits }}</strong></p>
                    <p class="small mb-0">{{ __('Last patrol check-in') }}: <strong>{{ $lastCheckIn }}</strong></p>
                @endif
                @if($historyDocumentUrl)
                    <a href="{{ $historyDocumentUrl }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm mt-2">
                        <i class="ti ti-file-text me-1"></i>{{ __('Security guard history document') }}
                    </a>
                @endif
            </div>
            <div class="col-md-8">
                @if($hasImportedData)
                    <div class="alert alert-info py-2 px-3 small mb-2">
                        {{ __('Profile data loaded from existing records.') }}
                    </div>
                @endif
                <dl class="row mb-0 small">
                    <dt class="col-sm-4">{{ __('Name') }}</dt>
                    <dd class="col-sm-8">{{ $user->name }}</dd>
                    <dt class="col-sm-4">{{ __('Email') }}</dt>
                    <dd class="col-sm-8">{{ $user->email ?? '—' }}</dd>
                    <dt class="col-sm-4">{{ __('Phone Number') }}</dt>
                    <dd class="col-sm-8">{{ $user->phone_number ?? '—' }}</dd>
                    <dt class="col-sm-4">{{ __('Date of Birth') }}</dt>
                    <dd class="col-sm-8">{{ !empty($displayDob) ? $displayDob->format('d/m/Y') : '—' }}</dd>
                    <dt class="col-sm-4">{{ __('Join Date') }}</dt>
                    <dd class="col-sm-8">{{ !empty($displayJoin) ? $displayJoin->format('d/m/Y') : '—' }}</dd>
                    <dt class="col-sm-4">{{ __('Address') }}</dt>
                    <dd class="col-sm-8" style="white-space: pre-line;">{{ $displayAddress ?: '—' }}</dd>
                    <dt class="col-sm-4">{{ __('Personal history') }}</dt>
                    <dd class="col-sm-8" style="white-space: pre-line;">{{ $displayHistory ?: '—' }}</dd>
                </dl>
                @if(count($attachments) > 0)
                    <hr class="my-2">
                    <p class="small fw-bold mb-1">{{ __('Attach documents') }}</p>
                    <ul class="list-unstyled small mb-0">
                        @foreach($attachments as $doc)
                            @php
                                $file = $doc['file'] ?? '';
                                $docUrl = $file !== '' ? $attachmentUrl($doc) : '';
                                $docName = $attachmentLabel($doc);
                            @endphp
                            @if($file !== '' && $docUrl !== '')
                                <li class="mb-1">
                                    <a href="{{ $docUrl }}" target="_blank" rel="noopener" class="text-decoration-none">
                                        <i class="ti ti-file-text me-1"></i>{{ $docName }}
                                    </a>
                                    <a href="{{ $docUrl }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm py-0 px-2 ms-1">{{ __('View') }}</a>
                                    @if(($doc['source'] ?? '') === 'guard')
                                        <span class="text-muted">({{ __('from guard profile') }})</span>
                                    @endif
                                </li>
                            @endif
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
    <div class="modal-footer">
        @if($isPatrolUser)
            <a href="{{ route('patrol-user-history.show', $user->id) }}" class="btn btn-outline-info btn-sm">
                <i class="ti ti-map-pin me-1"></i>{{ __('Patrol visit history by day') }}
            </a>
        @endif
    </div>
@else
    {{ Form::model($profile, ['route' => ['patrol-user-history.update-profile', $user->id], 'method' => 'PUT', 'files' => true]) }}
    {{ Form::hidden('return_to', 'users') }}
    <div class="modal-body">
        <div class="row g-3 mb-2">
            <div class="col-md-4 text-center">
                <img src="{{ !empty($user->profile) ? $profileBase . '/' . $user->profile : $profileBase . '/avatar.jpg' }}"
                    alt="{{ $user->name }}" class="rounded-circle mb-2"
                    style="width: 72px; height: 72px; object-fit: cover;">
                <p class="text-muted small mb-0">{{ $roleLabel }}</p>
                @if($isPatrolUser)
                    <p class="small mb-0 mt-2">{{ __('Total patrol visits') }}: <strong>{{ $totalVisits }}</strong></p>
                    <p class="small mb-0">{{ __('Last patrol check-in') }}: <strong>{{ $lastCheckIn }}</strong></p>
                @endif
                @if($isPatrolUser)
                <a href="{{ route('patrol-user-history.show', $user->id) }}" class="btn btn-outline-info btn-sm mt-2">
                    <i class="ti ti-map-pin me-1"></i>{{ __('Patrol visits') }}
                </a>
                @endif
                @if($historyDocumentUrl)
                    <a href="{{ $historyDocumentUrl }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm mt-2">
                        <i class="ti ti-file-text me-1"></i>{{ __('Security guard history document') }}
                    </a>
                @endif
            </div>
            <div class="col-md-8">
                @if($hasImportedData)
                    <div class="alert alert-info py-2 px-3 small mb-2">
                        {{ __('Empty fields were filled from existing guard/job application records. Click Update to save.') }}
                    </div>
                @endif
                <div class="row g-3">
                    <div class="col-md-12">
                        {{ Form::label('name', __('Name'), ['class' => 'form-label']) }}
                        {{ Form::text('name', old('name', $user->name), ['class' => 'form-control', 'required' => 'required']) }}
                    </div>
                    <div class="col-md-6">
                        {{ Form::label('date_of_birth', __('Date of Birth'), ['class' => 'form-label']) }}
                        {{ Form::date('date_of_birth', old('date_of_birth', optional($displayDob)->format('Y-m-d')), ['class' => 'form-control']) }}
                    </div>
                    <div class="col-md-6">
                        {{ Form::label('work_start_date', __('Join Date'), ['class' => 'form-label']) }}
                        {{ Form::date('work_start_date', old('work_start_date', optional($displayJoin)->format('Y-m-d')), ['class' => 'form-control']) }}
                    </div>
                    <div class="col-12">
                        {{ Form::label('address', __('Address'), ['class' => 'form-label']) }}
                        {{ Form::textarea('address', old('address', $displayAddress), ['class' => 'form-control', 'rows' => 2, 'placeholder' => __('Enter address')]) }}
                    </div>
                    <div class="col-12">
                        {{ Form::label('personal_history', __('Personal history'), ['class' => 'form-label']) }}
                        {{ Form::textarea('personal_history', old('personal_history', $displayHistory), ['class' => 'form-control', 'rows' => 8, 'placeholder' => __('Enter personal history e.g. house registration, education, work history')]) }}
                        <small class="text-muted">{{ __('You can enter free-form personal history content.') }}</small>
                    </div>
                    <div class="col-md-6">
                        {{ Form::label('document', __('Guard Document'), ['class' => 'form-label']) }}
                        {{ Form::file('document', ['class' => 'form-control', 'accept' => '.pdf,.jpg,.jpeg,.png']) }}
                        @if(count($primaryAttachments) > 0 || count($guardAttachments) > 0)
                            <div class="border rounded p-2 mt-2 bg-light">
                                @foreach($primaryAttachments as $item)
                                    @php
                                        $doc = $item['doc'];
                                        $file = $doc['file'] ?? '';
                                        $docUrl = $file !== '' ? $attachmentUrl($doc) : '';
                                        $docName = $attachmentLabel($doc);
                                    @endphp
                                    @if($file !== '' && $docUrl !== '')
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 {{ ! $loop->last ? 'mb-2 pb-2 border-bottom' : '' }}">
                                            <a href="{{ $docUrl }}" target="_blank" rel="noopener noreferrer" class="text-decoration-none text-truncate small">
                                                <i class="ti ti-file-text me-1"></i>{{ $docName }}
                                            </a>
                                            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                                <a href="{{ $docUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm py-0 px-2">
                                                    <i class="ti ti-eye me-1"></i>{{ __('View') }}
                                                </a>
                                                <div class="form-check mb-0">
                                                    {{ Form::checkbox('delete_other_documents[]', $item['index'], false, ['class' => 'form-check-input', 'id' => 'delete_patrol_doc_'.$user->id.'_'.$item['index']]) }}
                                                    {{ Form::label('delete_patrol_doc_'.$user->id.'_'.$item['index'], __('Delete'), ['class' => 'form-check-label small']) }}
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                                @foreach($guardAttachments as $item)
                                    @php
                                        $doc = $item['doc'];
                                        $file = $doc['file'] ?? '';
                                        $docUrl = $file !== '' ? $attachmentUrl($doc) : '';
                                        $docName = $attachmentLabel($doc);
                                    @endphp
                                    @if($file !== '' && $docUrl !== '' && ! empty($doc['is_primary']))
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 {{ ! $loop->last ? 'mb-2 pb-2 border-bottom' : '' }}">
                                            <a href="{{ $docUrl }}" target="_blank" rel="noopener noreferrer" class="text-decoration-none text-truncate small">
                                                <i class="ti ti-file-text me-1"></i>{{ $docName }}
                                            </a>
                                            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                                <a href="{{ $docUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm py-0 px-2">
                                                    <i class="ti ti-eye me-1"></i>{{ __('View') }}
                                                </a>
                                                <span class="text-muted small">({{ __('from guard profile') }})</span>
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <div class="col-md-6">
                        {{ Form::label('other_documents', __('Attach documents'), ['class' => 'form-label']) }}
                        {{ Form::file('other_documents[]', ['class' => 'form-control', 'multiple' => true, 'accept' => '.pdf,.jpg,.jpeg,.png']) }}
                        <small class="text-muted">{{ __('PDF, JPG, PNG — max 5MB each') }}</small>
                        @if(count($otherAttachments) > 0 || collect($guardAttachments)->contains(fn ($item) => empty($item['doc']['is_primary'])))
                            <div class="border rounded p-2 mt-2 bg-light">
                                @foreach($otherAttachments as $item)
                                    @php
                                        $doc = $item['doc'];
                                        $file = $doc['file'] ?? '';
                                        $docUrl = $file !== '' ? $attachmentUrl($doc) : '';
                                        $docName = $attachmentLabel($doc);
                                    @endphp
                                    @if($file !== '' && $docUrl !== '')
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 {{ ! $loop->last ? 'mb-2 pb-2 border-bottom' : '' }}">
                                            <a href="{{ $docUrl }}" target="_blank" rel="noopener noreferrer" class="text-decoration-none text-truncate small">
                                                <i class="ti ti-file-text me-1"></i>{{ $docName }}
                                            </a>
                                            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                                <a href="{{ $docUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm py-0 px-2">
                                                    <i class="ti ti-eye me-1"></i>{{ __('View') }}
                                                </a>
                                                <div class="form-check mb-0">
                                                    {{ Form::checkbox('delete_other_documents[]', $item['index'], false, ['class' => 'form-check-input', 'id' => 'delete_patrol_doc_'.$user->id.'_'.$item['index']]) }}
                                                    {{ Form::label('delete_patrol_doc_'.$user->id.'_'.$item['index'], __('Delete'), ['class' => 'form-check-label small']) }}
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                                @foreach($guardAttachments as $item)
                                    @php
                                        $doc = $item['doc'];
                                        $file = $doc['file'] ?? '';
                                        $docUrl = $file !== '' ? $attachmentUrl($doc) : '';
                                        $docName = $attachmentLabel($doc);
                                    @endphp
                                    @if(empty($doc['is_primary']) && $file !== '' && $docUrl !== '')
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2 pb-2 border-bottom">
                                            <a href="{{ $docUrl }}" target="_blank" rel="noopener noreferrer" class="text-decoration-none text-truncate small">
                                                <i class="ti ti-file-text me-1"></i>{{ $docName }}
                                            </a>
                                            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                                <a href="{{ $docUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm py-0 px-2">
                                                    <i class="ti ti-eye me-1"></i>{{ __('View') }}
                                                </a>
                                                <span class="text-muted small">({{ __('from guard profile') }})</span>
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        <div class="row g-3 border-top pt-2 mt-2">
            <div class="col-md-6">
                <label class="form-label text-muted">{{ __('Email') }}</label>
                <input type="text" class="form-control" value="{{ $user->email }}" readonly>
            </div>
            <div class="col-md-6">
                <label class="form-label text-muted">{{ __('Phone Number') }}</label>
                <input type="text" class="form-control" value="{{ $user->phone_number }}" readonly>
                <small class="text-muted">{{ __('Edit email/phone from user edit menu') }}</small>
            </div>
        </div>
    </div>
    <div class="modal-footer">
        {{ Form::submit(__('Update'), ['class' => 'btn btn-secondary btn-rounded']) }}
    </div>
    {{ Form::close() }}
@endif
