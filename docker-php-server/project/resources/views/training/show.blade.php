@extends('layouts.app')
@section('page-title')
    {{ $course->name }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('training.courses.index') }}">{{ __('Training') }}</a></li>
        <li class="breadcrumb-item active">{{ $course->name }}</li>
    </ul>
@endsection
@section('content')
    <div class="row">
        <div class="col-12 mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <a href="{{ route('training.courses.index') }}" class="btn btn-outline-secondary">
                    <i class="ti ti-arrow-left me-1"></i> {{ __('Back') }}
                </a>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                @can('show training')
                    <a href="{{ route('training.report.index', ['training_course_id' => $course->id]) }}" class="btn btn-outline-secondary">
                        <i class="ti ti-file-analytics align-text-bottom me-1"></i>{{ __('Report') }}
                    </a>
                @endcan
                @can('edit training')
                    <a href="{{ route('training.courses.edit', $course->id) }}" class="btn btn-primary">
                        <i class="ti ti-pencil align-text-bottom me-1"></i> {{ __('Edit') }}
                    </a>
                @endcan
                @can('create training')
                    <form method="post" action="{{ route('training.courses.duplicate', $course->id) }}" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-secondary">
                            <i class="ti ti-copy align-text-bottom me-1"></i> {{ __('Duplicate') }}
                        </button>
                    </form>
                @endcan
                @can('delete training')
                    <form method="post" action="{{ route('training.courses.destroy', $course->id) }}" class="d-inline" id="delete-course-{{ $course->id }}">
                        @csrf
                        @method('DELETE')
                        <button type="button" class="btn btn-danger" onclick="if(confirm('{{ __('Delete this course?') }}')) document.getElementById('delete-course-{{ $course->id }}').submit();">
                            <i class="ti ti-trash align-text-bottom me-1"></i> {{ __('Delete course') }}
                        </button>
                    </form>
                @endcan
            </div>
        </div>
        @can('edit training')
        <div class="col-lg-6">
            <div class="card h-100 shadow-sm border-0 mb-3">
                <div class="card-header d-flex align-items-center">
                    <i class="ph-duotone ph-user-circle-plus f-24 me-2 text-primary"></i>
                    <h5 class="mb-0">{{ __('Assignment') }}</h5>
                </div>
                <div class="card-body">
                    @php
                        $a = $course->assignment;
                        $typeNow = old('assignment_type', $a?->assignment_type ?? 'all');
                        $oldUserIds = old('user_ids', $a ? $a->users->pluck('user_id')->all() : []);
                        $oldRoleIds = old('role_ids', $a ? $a->roles->pluck('role_id')->all() : []);
                        $oldDeptKeys = old('department_keys', $a ? $a->departments->pluck('department_key')->all() : []);
                    @endphp
                    <form method="post" action="{{ route('training.courses.assignment', $course->id) }}" id="training-assignment-form">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label">{{ __('Type') }}</label>
                            <select name="assignment_type" id="training-assignment-type" class="form-select">
                                @foreach ([
                                    'all' => __('Training assignment type all'),
                                    'users' => __('Training assignment type users'),
                                    'roles' => __('Training assignment type roles'),
                                    'departments' => __('Training assignment type departments'),
                                ] as $k => $lab)
                                    <option value="{{ $k }}" @selected($typeNow === $k)>{{ $lab }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div id="training-assignment-panel-all" class="training-assignment-panel mb-2 @if ($typeNow !== 'all') d-none @endif">
                            <p class="small text-muted mb-0">{{ __('Training assignment all hint') }}</p>
                        </div>
                        <div id="training-assignment-panel-users" class="training-assignment-panel mb-2 @if ($typeNow !== 'users') d-none @endif">
                            <label class="form-label" for="training-assignment-user-ids">{{ __('Users') }}</label>
                            @if ($assignmentUsers->isEmpty())
                                <p class="small text-warning mb-0">{{ __('Training assignment no users') }}</p>
                            @else
                                <select name="user_ids[]" id="training-assignment-user-ids" class="form-select training-assignment-select2" multiple
                                    data-placeholder="{{ __('Training assignment select2 users') }}">
                                    @foreach ($assignmentUsers as $u)
                                        <option value="{{ $u->id }}" @selected(in_array((int) $u->id, array_map('intval', (array) $oldUserIds), true))>{{ $u->name }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </div>
                        <div id="training-assignment-panel-roles" class="training-assignment-panel mb-2 @if ($typeNow !== 'roles') d-none @endif">
                            <label class="form-label" for="training-assignment-role-ids">{{ __('Roles') }}</label>
                            @if ($assignmentRoles->isEmpty())
                                <p class="small text-warning mb-0">{{ __('Training assignment no roles') }}</p>
                            @else
                                <select name="role_ids[]" id="training-assignment-role-ids" class="form-select training-assignment-select2" multiple
                                    data-placeholder="{{ __('Training assignment select2 roles') }}">
                                    @foreach ($assignmentRoles as $r)
                                        <option value="{{ $r->id }}" @selected(in_array((int) $r->id, array_map('intval', (array) $oldRoleIds), true))>{{ $r->name }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </div>
                        <div id="training-assignment-panel-departments" class="training-assignment-panel mb-2 @if ($typeNow !== 'departments') d-none @endif">
                            <label class="form-label" for="training-assignment-department-keys">{{ __('Training assignment departments label') }}</label>
                            <p class="small text-muted">{{ __('Training assignment departments hint') }}</p>
                            @if (count($assignmentDepartmentKeys) === 0)
                                <p class="small text-warning mb-0">{{ __('Training assignment no contract units') }}</p>
                            @else
                                <select name="department_keys[]" id="training-assignment-department-keys" class="form-select training-assignment-select2" multiple
                                    data-placeholder="{{ __('Training assignment select2 departments') }}">
                                    @foreach ($assignmentDepartmentKeys as $dk)
                                        <option value="{{ $dk }}" @selected(in_array($dk, (array) $oldDeptKeys, true))>{{ $dk }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </div>
                        @if ($errors->any())
                            <div class="alert alert-danger small py-2">{{ $errors->first() }}</div>
                        @endif
                        <button type="submit" class="btn btn-sm btn-primary">{{ __('Save assignment') }}</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100 shadow-sm border-0 mb-3">
                <div class="card-header d-flex align-items-center">
                    <i class="ph-duotone ph-file-plus f-24 me-2 text-primary"></i>
                    <h5 class="mb-0">{{ __('Add content') }}</h5>
                </div>
                <div class="card-body">
                    <form method="post" action="{{ route('training.courses.contents.store', $course->id) }}" id="training-add-content-form" enctype="multipart/form-data">
                        @csrf
                        <label class="form-label small mb-1">{{ __('Title') }} <span class="text-muted">({{ __('Training content title optional') }})</span></label>
                        <input type="text" name="title" class="form-control form-control-sm mb-2" value="{{ old('title') }}" placeholder="{{ __('Title') }}">
                        <label class="form-label small mb-1">{{ __('Training content estimated minutes') }}</label>
                        <input type="number" name="estimated_minutes" class="form-control form-control-sm mb-2" min="1" max="1440"
                            value="{{ old('estimated_minutes') }}" placeholder="{{ __('Training content estimated minutes placeholder') }}">
                        <div class="btn-group w-100 mb-2" role="group">
                            <input type="radio" class="btn-check" name="content_kind" id="training-content-kind-link" value="link" @checked(old('content_kind', 'link') === 'link')>
                            <label class="btn btn-outline-primary btn-sm" for="training-content-kind-link">{{ __('Training content kind link') }}</label>
                            <input type="radio" class="btn-check" name="content_kind" id="training-content-kind-text" value="text" @checked(old('content_kind') === 'text')>
                            <label class="btn btn-outline-primary btn-sm" for="training-content-kind-text">{{ __('Training content kind text') }}</label>
                        </div>
                        <div id="training-content-link-panel" class="training-content-kind-panel">
                            <label class="form-label small mb-1">{{ __('Training content type hint') }}</label>
                            <select name="type_override" id="training-content-type-override" class="form-select form-select-sm mb-2">
                                <option value="video" @selected(old('type_override', 'video') === 'video')>{{ __('Training content type video url') }}</option>
                                <option value="pdf" @selected(old('type_override') === 'pdf')>{{ __('Training content type pdf file') }}</option>
                                <option value="image" @selected(old('type_override') === 'image')>{{ __('Training content type image file') }}</option>
                            </select>
                            <div id="training-content-video-fields">
                                <label class="form-label small mb-1">{{ __('Training content video url label') }}</label>
                                <input type="url" name="external_url" value="{{ old('external_url') }}" class="form-control form-control-sm mb-2"
                                    placeholder="{{ __('Training content url placeholder') }}" autocomplete="url">
                            </div>
                            <div id="training-content-file-fields" class="d-none">
                                <label class="form-label small mb-1">{{ __('Training content file label') }}</label>
                                <input type="file" name="media_file" id="training-content-media-file" class="form-control form-control-sm mb-2">
                                <p class="small text-muted mb-0">{{ __('Training content file max hint', ['max' => (int) config('training.content_max_kb', 10240)]) }}</p>
                            </div>
                            <label class="form-label small mb-1">{{ __('Training content link notes') }}</label>
                            <textarea name="link_body" class="form-control form-control-sm mb-2" rows="2" placeholder="{{ __('Training content link notes placeholder') }}">{{ old('link_body') }}</textarea>
                        </div>
                        <div id="training-content-text-panel" class="training-content-kind-panel d-none">
                            <label class="form-label small mb-1">{{ __('Training content text body') }}</label>
                            <textarea name="body" class="form-control form-control-sm mb-2" rows="6" placeholder="{{ __('Training content text placeholder') }}">{{ old('body') }}</textarea>
                        </div>
                        @foreach (['external_url', 'body', 'content_kind', 'type', 'link_body', 'media_file', 'type_override', 'estimated_minutes'] as $trainingContentErr)
                            @error($trainingContentErr)
                                <div class="text-danger small mb-1">{{ $message }}</div>
                            @enderror
                        @endforeach
                        <button type="submit" class="btn btn-sm btn-primary">{{ __('Add') }}</button>
                    </form>
                </div>
            </div>
        </div>
        @endcan
        <div class="col-12">
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-header d-flex align-items-center">
                    <i class="ph-duotone ph-files f-24 me-2 text-primary"></i>
                    <h5 class="mb-0">{{ __('Contents') }}</h5>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        @forelse ($course->contents as $content)
                            <li class="list-group-item d-flex justify-content-between align-items-start flex-wrap gap-2">
                                <div class="flex-grow-1">
                                    <strong>{{ $content->title ?: $content->type }}</strong>
                                    <div class="small text-muted">
                                        #{{ $content->id }} · {{ $content->type }}
                                        @if ($content->estimated_minutes)
                                            · {{ __('Training content estimated minutes short', ['min' => $content->estimated_minutes]) }}
                                        @endif
                                    </div>
                                </div>
                                @can('edit training')
                                <div class="d-flex flex-wrap gap-1 align-items-center">
                                    <form method="post" action="{{ route('training.courses.contents.move', [$course->id, $content->id]) }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="direction" value="up">
                                        <button type="submit" class="avtar avtar-xs btn-link-secondary text-secondary border-0 bg-transparent" {{ $loop->first ? 'disabled' : '' }} data-bs-toggle="tooltip" title="{{ __('Move up') }}"><i class="ti ti-arrow-up"></i></button>
                                    </form>
                                    <form method="post" action="{{ route('training.courses.contents.move', [$course->id, $content->id]) }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="direction" value="down">
                                        <button type="submit" class="avtar avtar-xs btn-link-secondary text-secondary border-0 bg-transparent" {{ $loop->last ? 'disabled' : '' }} data-bs-toggle="tooltip" title="{{ __('Move down') }}"><i class="ti ti-arrow-down"></i></button>
                                    </form>
                                    <a href="{{ route('training.courses.contents.preview', [$course->id, $content->id]) }}" class="avtar avtar-xs btn-link-info text-info border-0 bg-transparent" target="_blank" rel="noopener" data-bs-toggle="tooltip" title="{{ __('Preview') }}"><i data-feather="monitor"></i></a>
                                    <a href="{{ route('training.courses.contents.edit', [$course->id, $content->id]) }}" class="avtar avtar-xs btn-link-primary text-primary border-0 bg-transparent" data-bs-toggle="tooltip" title="{{ __('Edit') }}"><i data-feather="edit"></i></a>
                                    <form method="post" action="{{ route('training.courses.contents.destroy', [$course->id, $content->id]) }}" class="d-inline" onsubmit="return confirm('{{ __('Delete?') }}');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="avtar avtar-xs btn-link-danger text-danger border-0 bg-transparent" data-bs-toggle="tooltip" title="{{ __('Delete') }}"><i data-feather="trash-2"></i></button>
                                    </form>
                                </div>
                                @endcan
                            </li>
                        @empty
                            <li class="list-group-item text-muted">{{ __('No content.') }}</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-12">
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-header d-flex align-items-center">
                    <i class="ph-duotone ph-question f-24 me-2 text-primary"></i>
                    <h5 class="mb-0">{{ __('Questions') }}</h5>
                </div>
                <div class="card-body">
                    @can('edit training')
                    @include('training.partials.question-form', [
                        'isAdd' => true,
                        'question' => null,
                        'formAction' => route('training.courses.questions.store', $course->id),
                        'submitLabel' => __('Add question'),
                    ])
                    @endcan
                    <ul class="list-group">
                        @foreach ($course->questions as $q)
                            <li class="list-group-item">
                                <div class="d-flex flex-wrap gap-2 justify-content-between align-items-start">
                                    <div class="me-2">{{ $q->question_text }} <span class="badge bg-light text-dark">{{ __('Training question type '.$q->type) }}</span></div>
                                    @can('edit training')
                                    <div class="d-flex flex-wrap gap-1 align-items-center">
                                        <button class="avtar avtar-xs btn-link-primary text-primary border-0 bg-transparent" type="button" data-bs-toggle="collapse" data-bs-target="#edit-q-{{ $q->id }}" aria-expanded="false" aria-controls="edit-q-{{ $q->id }}" data-bs-toggle="tooltip" title="{{ __('Edit') }}"><i data-feather="edit"></i></button>
                                        <form method="post" action="{{ route('training.courses.questions.destroy', [$course->id, $q->id]) }}" class="d-inline" onsubmit="return confirm('{{ __('Delete?') }}');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="avtar avtar-xs btn-link-danger text-danger border-0 bg-transparent" data-bs-toggle="tooltip" title="{{ __('Delete') }}"><i data-feather="trash-2"></i></button>
                                        </form>
                                    </div>
                                    @endcan
                                </div>
                                @can('edit training')
                                <div class="collapse pt-3 mt-2 border-top {{ (string) old('form_question_id') === (string) $q->id ? 'show' : '' }}" id="edit-q-{{ $q->id }}">
                                    @include('training.partials.question-form', [
                                        'isAdd' => false,
                                        'question' => $q,
                                        'formAction' => route('training.courses.questions.update', [$course->id, $q->id]),
                                        'submitLabel' => __('Edit question'),
                                    ])
                                </div>
                                @endcan
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection

@can('edit training')
@push('script-page')
<script>
$(function () {
    var $form = $('#training-assignment-form');
    if (!$form.length || !$.fn.select2) {
        return;
    }
    var $type = $('#training-assignment-type');
    var $panels = {
        all: $('#training-assignment-panel-all'),
        users: $('#training-assignment-panel-users'),
        roles: $('#training-assignment-panel-roles'),
        departments: $('#training-assignment-panel-departments')
    };
    var $userSel = $('#training-assignment-user-ids');
    var $roleSel = $('#training-assignment-role-ids');
    var $deptSel = $('#training-assignment-department-keys');

    function destroyIfAny($el) {
        if ($el.length && $el.hasClass('select2-hidden-accessible')) {
            $el.select2('destroy');
        }
    }

    function initSelect2($el) {
        if (!$el.length) {
            return;
        }
        destroyIfAny($el);
        var ph = $el.attr('data-placeholder') || '';
        $el.select2({
            width: '100%',
            placeholder: ph,
            allowClear: true,
            closeOnSelect: false,
            dropdownParent: $form
        });
    }

    function syncPanels() {
        var v = $type.val();
        Object.keys($panels).forEach(function (k) {
            var $p = $panels[k];
            if ($p.length) {
                $p.toggleClass('d-none', k !== v);
            }
        });
        destroyIfAny($userSel);
        destroyIfAny($roleSel);
        destroyIfAny($deptSel);
        $userSel.prop('disabled', v !== 'users');
        $roleSel.prop('disabled', v !== 'roles');
        $deptSel.prop('disabled', v !== 'departments');
        if (v === 'users') {
            initSelect2($userSel);
        }
        if (v === 'roles') {
            initSelect2($roleSel);
        }
        if (v === 'departments') {
            initSelect2($deptSel);
        }
    }

    $type.on('change', syncPanels);
    syncPanels();
});

$(function () {
    var $addForm = $('#training-add-content-form');
    if (!$addForm.length) {
        return;
    }
    function syncTrainingContentMedia() {
        var t = $('#training-content-type-override').val();
        var video = t === 'video';
        $('#training-content-video-fields').toggleClass('d-none', !video);
        $('#training-content-file-fields').toggleClass('d-none', video);
        $('#training-content-video-fields').find('input[name=external_url]').prop('disabled', !video).prop('required', video);
        var $file = $('#training-content-media-file');
        $file.prop('disabled', video);
        if (!video) {
            $file.prop('required', true);
            if (t === 'pdf') {
                $file.attr('accept', '.pdf,application/pdf');
            } else if (t === 'image') {
                $file.attr('accept', 'image/*');
            }
        } else {
            $file.prop('required', false).val('');
        }
    }
    function syncContentKind() {
        var text = $('#training-content-kind-text').is(':checked');
        $('#training-content-link-panel').toggleClass('d-none', text);
        $('#training-content-text-panel').toggleClass('d-none', !text);
        $('#training-content-link-panel').find('input,select,textarea').prop('disabled', text);
        $('#training-content-text-panel').find('textarea[name=body]').prop('disabled', !text).prop('required', text);
        if (!text) {
            syncTrainingContentMedia();
        }
    }
    $('input[name=content_kind]').on('change', syncContentKind);
    $('#training-content-type-override').on('change', syncTrainingContentMedia);
    syncContentKind();
});

$(function () {
    function initTrainingQuestionForm($qForm) {
        var $qType = $qForm.find('.training-q-type');
        var $optPanel = $qForm.find('.training-q-panel-options');
        var $tfPanel = $qForm.find('.training-q-panel-tf');
        var $textPanel = $qForm.find('.training-q-panel-text');
        var $tbody = $qForm.find('.training-q-options-body');
        var nextIdx = $tbody.find('tr').length;
        var removeChoiceTitle = $qForm.data('removeChoiceTitle') || '';
        var fid = $qForm.find('input[name=form_question_id]').val() || '';
        var mcRadioName = 'mc_correct_index_' + fid;
        function syncRemoveChoiceButtons() {
            var n = $tbody.find('tr').length;
            $tbody.find('.training-q-remove-option').prop('disabled', n <= 2);
        }
        function syncMCMSControls() {
            var ms = $qType.val() === 'multiple_select';
            $tbody.find('.training-q-correct-ms').toggleClass('d-none', !ms);
            $tbody.find('.training-q-correct-mc').toggleClass('d-none', ms);
            $tbody.find('.training-q-correct-ms input').prop('disabled', !ms);
            $tbody.find('.training-q-correct-mc input').prop('disabled', ms);
            if (!ms && $tbody.find('.training-q-correct-mc input[type=radio]:checked').length === 0) {
                $tbody.find('.training-q-correct-mc input[type=radio]:first').prop('checked', true);
            }
        }
        function syncQuestionPanels() {
            var t = $qType.val();
            var showOpt = t === 'multiple_choice' || t === 'multiple_select';
            var showTf = t === 'true_false';
            var showText = t === 'text';
            $optPanel.toggleClass('d-none', !showOpt);
            $tfPanel.toggleClass('d-none', !showTf);
            $textPanel.toggleClass('d-none', !showText);
            $optPanel.find('input,textarea,button').prop('disabled', !showOpt);
            $tfPanel.find('input').prop('disabled', !showTf);
            $textPanel.find('input,select,textarea').prop('disabled', !showText);
            if (showOpt) {
                syncMCMSControls();
                syncRemoveChoiceButtons();
            }
            if (showText) {
                var auto = $textPanel.find('select[name=text_grading_mode]').val() === 'auto';
                $textPanel.find('input[name=correct_answer]').prop('required', auto);
            }
        }
        $qType.on('change', syncQuestionPanels);
        $textPanel.find('select[name=text_grading_mode]').on('change', syncQuestionPanels);

        function removeOptionRow($tr) {
            if ($tbody.find('tr').length <= 2) {
                return;
            }
            $tr.remove();
            syncRemoveChoiceButtons();
            syncMCMSControls();
        }

        $qForm.find('.training-q-add-option').on('click', function () {
            var i = nextIdx++;
            var $tdCorrect = $('<td class="text-center align-middle"></td>');
            $tdCorrect.append(
                $('<span class="training-q-correct-mc"></span>').append($('<input>', {
                    type: 'radio',
                    name: mcRadioName,
                    value: String(i),
                    class: 'form-check-input'
                })),
                $('<span class="training-q-correct-ms"></span>').append($('<input>', {
                    type: 'checkbox',
                    name: 'options[' + i + '][is_correct]',
                    value: '1',
                    class: 'form-check-input'
                }))
            );
            var $tr = $('<tr></tr>');
            $tr.append(
                $('<td></td>').append($('<input>', {
                    type: 'text',
                    name: 'options[' + i + '][label]',
                    class: 'form-control form-control-sm'
                })),
                $tdCorrect,
                $('<td class="text-center"></td>').append($('<button>', {
                    type: 'button',
                    class: 'btn btn-sm btn-outline-danger training-q-remove-option',
                    html: '&times;',
                    title: removeChoiceTitle,
                    'aria-label': removeChoiceTitle
                }))
            );
            $tbody.append($tr);
            syncMCMSControls();
            syncRemoveChoiceButtons();
        });
        $tbody.on('click', '.training-q-remove-option', function () {
            removeOptionRow($(this).closest('tr'));
        });
        syncQuestionPanels();
    }
    $('.training-question-form').each(function () {
        initTrainingQuestionForm($(this));
    });
});
</script>
@endpush
@endcan
