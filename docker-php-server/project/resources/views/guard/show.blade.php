@extends('layouts.app')
@section('page-title')
    {{ guardPrefix() . (optional($guard->guards)->guard_id ?? $guard->id) }} {{ __('Detail') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('guard.index') }}">{{ __('Guard') }}</a></li>
        <li class="breadcrumb-item active">{{ guardPrefix() . (optional($guard->guards)->guard_id ?? $guard->id) }}</li>
    </ul>
@endsection

@section('content')
    @if (Gate::check('create guard training') || Gate::check('create guard arms') || Gate::check('create guard availability'))
        <div class="row mb-3">
            <div class="col-12">
                <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
                    <div class="d-flex gap-2">
                        @can('edit guard')
                            <a href="{{ route('guard.edit', encrypt($guard->id)) }}" class="btn btn-secondary">
                                <i class="ti ti-edit me-1"></i> {{ __('Edit') }}
                            </a>
                        @endcan
                        @can('show guard')
                            <a href="{{ route('guard.history-document', $guard->id) }}" target="_blank" rel="noopener noreferrer"
                                class="btn btn-outline-primary">
                                <i class="ti ti-file-text me-1"></i> {{ __('Employee History Document') }}
                            </a>
                        @endcan
                        <a href="{{ route('guard.index') }}" class="btn btn-outline-secondary">
                            <i class="ti ti-arrow-left me-1"></i> {{ __('Back') }}
                        </a>
                    </div>
                    <div class="d-flex gap-2">
                        @can('create guard training')
                            <a href="#" class="btn btn-success customModal" data-url="{{ route('guard.training.create', $guard->id) }}"
                                data-size="lg" data-title="{{ __('Add Training') }}">
                                <i class="ph-duotone ph-microsoft-teams-logo me-1"></i> {{ __('Add Training') }}
                            </a>
                        @endcan
                        @can('create guard arms')
                            <a href="#" class="btn btn-info customModal" data-url="{{ route('guard.arms.create', $guard->id) }}"
                                data-size="lg" data-title="{{ __('Add Guard Arms') }}">
                                <i class="ph-duotone ph-person-arms-spread me-1"></i> {{ __('Add Guard Arms') }}
                            </a>
                        @endcan
                        @can('create guard availability')
                            <a href="#" class="btn btn-warning customModal" data-url="{{ route('guard.availability.create', $guard->id) }}"
                                data-size="md" data-title="{{ __('Add Availability') }}">
                                <i class="ph-duotone ph-clock-countdown me-1"></i> {{ __('Add Availability') }}
                            </a>
                        @endcan
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="row mb-3">
            <div class="col-12">
                @can('edit guard')
                    <a href="{{ route('guard.edit', encrypt($guard->id)) }}" class="btn btn-secondary me-2">
                        <i class="ti ti-edit me-1"></i> {{ __('Edit') }}
                    </a>
                @endcan
                @can('show guard')
                    <a href="{{ route('guard.history-document', $guard->id) }}" target="_blank" rel="noopener noreferrer"
                        class="btn btn-outline-primary me-2">
                        <i class="ti ti-file-text me-1"></i> {{ __('Employee History Document') }}
                    </a>
                @endcan
                <a href="{{ route('guard.index') }}" class="btn btn-outline-secondary">
                    <i class="ti ti-arrow-left me-1"></i> {{ __('Back') }}
                </a>
            </div>
        </div>
    @endif

    <div class="row g-3">
        {{-- โปรไฟล์ & ข้อมูลติดต่อ --}}
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-body text-center p-4">
                    <div class="mb-3">
                        <img src="{{ !empty($guard->profile) ? asset(Storage::url('upload/profile/' . $guard->profile)) : asset(Storage::url('upload/profile/avatar.jpg')) }}"
                            alt="{{ $guard->name }}" class="rounded-circle" style="width: 100px; height: 100px; object-fit: cover;">
                    </div>
                    <h5 class="mb-1">{{ !empty($guard->guards) && $guard->guards->display_name ? $guard->guards->display_name : $guard->name }}</h5>
                    <p class="text-muted mb-3">{{ guardPrefix() }}{{ optional($guard->guards)->guard_id ?? $guard->id }}</p>
                    <hr>
                    <div class="text-start">
                        <div class="d-flex align-items-center mb-2">
                            <i class="ph-duotone ph-envelope-simple f-20 me-2 text-muted"></i>
                            <span>{{ $guard->email }}</span>
                        </div>
                        <div class="d-flex align-items-center mb-2">
                            <i class="ph-duotone ph-phone f-20 me-2 text-muted"></i>
                            <span>{{ $guard->phone_number ?? '-' }}</span>
                        </div>
                        <div class="d-flex align-items-center mb-2">
                            <i class="ph-duotone ph-gender-intersex f-20 me-2 text-muted"></i>
                            <span>{{ optional($guard->guards)->gender ?? '-' }}</span>
                        </div>
                        <div class="d-flex align-items-center mb-2">
                            <i class="ph-duotone ph-calendar-blank f-20 me-2 text-muted"></i>
                            <span>{{ !empty($guard->guards) ? dateFormat($guard->guards->dob) : '-' }}</span>
                        </div>
                        <div class="d-flex align-items-center mb-2">
                            <i class="ph-duotone ph-translate f-20 me-2 text-muted"></i>
                            <span>{{ !empty($guard->guards) ? $guard->guards->language : '-' }}</span>
                        </div>
                        @php
                            $guardAttachmentDocs = optional($guard->guards)->other_documents ?? [];
                            if (!is_array($guardAttachmentDocs)) {
                                $guardAttachmentDocs = [];
                            }
                            if ($guardAttachmentDocs === [] && !empty(optional($guard->guards)->document)) {
                                $guardAttachmentDocs = [['name' => __('Document'), 'file' => optional($guard->guards)->document]];
                            }
                        @endphp
                        @if(count($guardAttachmentDocs) > 0)
                            <div class="d-flex flex-column gap-1 mt-2">
                                @foreach ($guardAttachmentDocs as $attachmentDoc)
                                    @if (!empty($attachmentDoc['file']))
                                        <a href="{{ asset(Storage::url('upload/document/' . $attachmentDoc['file'])) }}" target="_blank" rel="noopener noreferrer"
                                            class="btn btn-sm btn-outline-secondary text-start">
                                            <i class="ph-duotone ph-download-simple me-1"></i>
                                            {{ $attachmentDoc['name'] ?? __('Document') }}
                                        </a>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="card overflow-hidden">
                <div class="card-header d-flex align-items-center justify-content-between py-2">
                    <div class="d-flex align-items-center">
                        <i class="ph-duotone ph-identification-badge f-22 me-2 text-primary"></i>
                        <h6 class="mb-0">{{ __('Security Guard ID Card') }}</h6>
                    </div>
                    <button class="btn btn-sm btn-outline-primary" id="downloadIdCardBtn" type="button">
                        <i class="ti ti-download me-1"></i> {{ __('Download') }}
                    </button>
                </div>
                <div class="card-body d-flex justify-content-center py-4 bg-light" style="background-image: radial-gradient(#e5e7eb 1px, transparent 1px); background-size: 20px 20px;">
                    @php
                        $__idPhoto = !empty($guard->profile)
                            ? asset(Storage::url('upload/profile/' . $guard->profile))
                            : asset(Storage::url('upload/profile/avatar.jpg'));
                        $__idName = !empty($guard->guards) && $guard->guards->display_name ? $guard->guards->display_name : $guard->name;
                        $__idEmpId = formatGuardNumber(optional($guard->guards)->guard_id ?? $guard->id);
                        $__idPosition = optional($guard->guards?->types)->name ?? __('Security Guard');
                    @endphp
                    <x-security-guard-id-card
                        id="securityGuardIdCard"
                        :photo-url="$__idPhoto"
                        :name="$__idName"
                        :position="$__idPosition"
                        :employee-id="$__idEmpId"
                    />
                </div>
            </div>
        </div>

        {{-- ข้อมูลส่วนตัว & ที่อยู่ --}}
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header d-flex align-items-center">
                    <i class="ph-duotone ph-identification-card f-24 me-2 text-primary"></i>
                    <h5 class="mb-0">{{ __('Personal Information') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label text-muted small">{{ __('Join Date') }}</label>
                            <p class="mb-0">{{ !empty($guard->guards) ? dateFormat($guard->guards->join_date) : '-' }}</p>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small">{{ __('Pay Per Day') }}</label>
                            <p class="mb-0">{{ !empty($guard->guards) ? number_format($guard->guards->pay_per_hour, 2) : '-' }}</p>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small">{{ __('OT Pay Per Day') }}</label>
                            <p class="mb-0">{{ !empty($guard->guards) ? number_format($guard->guards->ot_pay_per_day ?? 0, 2) : '-' }}</p>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small">{{ __('Height') }}</label>
                            <p class="mb-0">{{ !empty($guard->guards) ? $guard->guards->height : '-' }}</p>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small">{{ __('Weight') }}</label>
                            <p class="mb-0">{{ !empty($guard->guards) ? $guard->guards->weight : '-' }}</p>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small">{{ __('Guard Type') }}</label>
                            <p class="mb-0">{{ !empty($guard->guards) ? optional($guard->guards->types)->name ?? '-' : '-' }}</p>
                        </div>
                        @php $g = $guard->guards; @endphp
                        @if(!empty($g) && ($g->address_no || $g->address_moo || $g->address_soi || $g->address_road || $g->subdistrict || $g->district || $g->province))
                            <div class="col-12">
                                <label class="form-label text-muted small">{{ __('Address') }}</label>
                                <p class="mb-0">{{ $g->full_address_detail ?: $g->address }}</p>
                            </div>
                        @else
                            <div class="col-12">
                                <label class="form-label text-muted small">{{ __('Address') }}</label>
                                <p class="mb-0">{{ !empty($g) ? $g->address : '-' }}</p>
                            </div>
                        @endif
                        <div class="col-md-4">
                            <label class="form-label text-muted small">{{ __('Subdistrict') }}</label>
                            <p class="mb-0">{{ !empty($g) ? ($g->subdistrict ?? $g->city) : '-' }}</p>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small">{{ __('District') }}</label>
                            <p class="mb-0">{{ !empty($g) ? ($g->district ?? $g->state) : '-' }}</p>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small">{{ __('Province') }}</label>
                            <p class="mb-0">{{ !empty($g) ? ($g->province ?? $g->state) : '-' }}</p>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small">{{ __('Zip Code') }}</label>
                            <p class="mb-0">{{ !empty($g) ? $g->zip_code : '-' }}</p>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-muted small">{{ __('Country') }}</label>
                            <p class="mb-0">{{ !empty($g) ? $g->country : '-' }}</p>
                        </div>
                        @if(!empty($guard->guards) && $guard->guards->notes)
                            <div class="col-12">
                                <label class="form-label text-muted small">{{ __('Notes') }}</label>
                                <p class="mb-0">{{ $guard->guards->notes }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- ข้อมูลบัญชีธนาคาร --}}
            @if(!empty($guard->guards) && ($guard->guards->bank_name || $guard->guards->bank_account_number || $guard->guards->bank_account_holder || $guard->guards->tax_id || $guard->guards->deduct_social_security || $guard->guards->deduct_withholding_tax))
                <div class="card mt-3">
                    <div class="card-header d-flex align-items-center">
                        <i class="ph-duotone ph-bank f-24 me-2 text-primary"></i>
                        <h5 class="mb-0">{{ __('Bank Account') }}</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label text-muted small">{{ __('Bank Name') }}</label>
                                <p class="mb-0">{{ $guard->guards->bank_name ?? '-' }}</p>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label text-muted small">{{ __('Bank Account Number') }}</label>
                                <p class="mb-0">{{ formatBankAccountNumber($guard->guards->bank_account_number ?? '') }}</p>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label text-muted small">{{ __('Bank Holder Name') }}</label>
                                <p class="mb-0">{{ $guard->guards->bank_account_holder ?? '-' }}</p>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label text-muted small">{{ __('Tax ID') }}</label>
                                <p class="mb-0">{{ formatTaxId($guard->guards->tax_id ?? '') }}</p>
                            </div>
                            <div class="col-12">
                                <label class="form-label text-muted small">{{ __('Deductions') }}</label>
                                <p class="mb-0">
                                    <span class="badge bg-{{ optional($guard->guards)->deduct_social_security ? 'success' : 'secondary' }} me-1">{{ __('Deduct Social Security') }}: {{ optional($guard->guards)->deduct_social_security ? __('Yes') : __('No') }}</span>
                                    <span class="badge bg-{{ optional($guard->guards)->deduct_withholding_tax ? 'success' : 'secondary' }}">{{ __('Deduct Withholding Tax') }}: {{ optional($guard->guards)->deduct_withholding_tax ? __('Yes') : __('No') }}</span>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- ตารางเวลาทำงาน --}}
            @if(count(optional($guard->guards)->availabilities() ?? []) > 0)
                <div class="card mt-3">
                    <div class="card-header d-flex align-items-center">
                        <i class="ph-duotone ph-clock-countdown f-24 me-2 text-primary"></i>
                        <h5 class="mb-0">{{ __('Availability') }}</h5>
                    </div>
                    <div class="card-body pt-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>{{ __('Day') }}</th>
                                        <th>{{ __('Start Time') }}</th>
                                        <th>{{ __('End Time') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach (optional($guard->guards)->availabilities() ?? [] as $day => $availabilities)
                                        <tr>
                                            <td>{{ $day }}</td>
                                            <td>{{ !empty($availabilities['start_time']) ? $availabilities['start_time'] : '-' }}</td>
                                            <td>{{ !empty($availabilities['end_time']) ? $availabilities['end_time'] : '-' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Training & Arms --}}
    <div class="row g-3 mt-1">
        @if (count($guard->trainings) > 0)
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex align-items-center">
                        <i class="ph-duotone ph-microsoft-teams-logo f-24 me-2 text-primary"></i>
                        <h5 class="mb-0">{{ __('Guard Training') }}</h5>
                    </div>
                    <div class="card-body pt-0">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>{{ __('Title') }}</th>
                                        <th>{{ __('Start Date') }}</th>
                                        <th>{{ __('End Date') }}</th>
                                        <th>{{ __('Status') }}</th>
                                        <th class="text-end">{{ __('Action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($guard->trainings as $training)
                                        <tr>
                                            <td>{{ $training->title }}</td>
                                            <td>{{ dateFormat($training->start_date) }}</td>
                                            <td>{{ dateFormat($training->end_date) }}</td>
                                            <td><span class="badge bg-{{ $training->status === 'complete' ? 'success' : ($training->status === 'running' ? 'info' : 'secondary') }}">{{ \App\Models\Guard::$trainingStatus[$training->status] ?? $training->status }}</span></td>
                                            <td class="text-end">
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['guard.training.destroy', [$guard->id, $training->id]], 'class' => 'd-inline']) !!}
                                                <button type="submit" class="btn btn-sm btn-link text-danger p-0 confirm_dialog">
                                                    <i class="ph-duotone ph-trash f-18"></i>
                                                </button>
                                                {!! Form::close() !!}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if (count($guard->arms) > 0)
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex align-items-center">
                        <i class="ph-duotone ph-person-arms-spread f-24 me-2 text-primary"></i>
                        <h5 class="mb-0">{{ __('Guard Arms') }}</h5>
                    </div>
                    <div class="card-body pt-0">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>{{ __('Title') }}</th>
                                        <th>{{ __('Start Date') }}</th>
                                        <th>{{ __('End Date') }}</th>
                                        <th class="text-end">{{ __('Action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($guard->arms as $arms)
                                        <tr>
                                            <td>{{ $arms->title }}</td>
                                            <td>{{ dateFormat($arms->start_date) }}</td>
                                            <td>{{ dateFormat($arms->end_date) }}</td>
                                            <td class="text-end">
                                                {!! Form::open(['method' => 'DELETE', 'route' => ['guard.arms.destroy', [$guard->id, $arms->id]], 'class' => 'd-inline']) !!}
                                                <button type="submit" class="btn btn-sm btn-link text-danger p-0 confirm_dialog">
                                                    <i class="ph-duotone ph-trash f-18"></i>
                                                </button>
                                                {!! Form::close() !!}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if (!empty(optional($guard->UserContract())))
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex align-items-center">
                        <i class="ph-duotone ph-file-text f-24 me-2 text-primary"></i>
                        <h5 class="mb-0">{{ __('Contract') }}</h5>
                    </div>
                    <div class="card-body">
                        {!! optional($guard->UserContract())->contract !!}
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- Include html2canvas for ID card download -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const downloadBtn = document.getElementById('downloadIdCardBtn');
            const idCardElement = document.getElementById('securityGuardIdCard');
            
            if (downloadBtn && idCardElement) {
                downloadBtn.addEventListener('click', function() {
                    const originalText = downloadBtn.innerHTML;
                    downloadBtn.innerHTML = '<i class="ti ti-loader ti-spin me-1"></i> Processing...';
                    downloadBtn.disabled = true;

                    html2canvas(idCardElement, {
                        scale: 3, // High resolution
                        useCORS: true, // Allow cross-origin images
                        backgroundColor: null // Keeps transparency or existing background
                    }).then(canvas => {
                        const link = document.createElement('a');
                        link.download = 'ID_Card_<?= !empty($guard->guards) && $guard->guards->guard_id ? $guard->guards->guard_id : $guard->id ?>.png';
                        link.href = canvas.toDataURL('image/png');
                        link.click();
                        
                        downloadBtn.innerHTML = originalText;
                        downloadBtn.disabled = false;
                    }).catch(err => {
                        console.error('Error generating ID card image:', err);
                        alert('Something went wrong while generating the image.');
                        downloadBtn.innerHTML = originalText;
                        downloadBtn.disabled = false;
                    });
                });
            }
        });
    </script>
@endsection
