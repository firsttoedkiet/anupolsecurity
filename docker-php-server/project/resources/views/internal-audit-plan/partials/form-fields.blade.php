@php
    /** @var array<int, array<string, mixed>> $formGroups */
    $formGroups = $formGroups ?? \App\Services\InternalAuditPlanService::defaultGroupsForForm();
@endphp

<h6 class="text-primary">{{ __('iap_section_header') }}</h6>
<div class="row mb-3">
    <div class="col-md-4 mb-2">
        <label class="form-label">{{ __('iap_field_year_be') }}</label>
        <input type="text" name="fiscal_year_be" class="form-control" value="{{ old('fiscal_year_be', optional($record ?? null)->fiscal_year_be) }}" maxlength="80" placeholder="{{ __('iap_placeholder_year') }}">
    </div>
    <div class="col-md-4 mb-2">
        <label class="form-label">{{ __('iap_field_prepared_date') }}</label>
        <input type="text" name="prepared_date_display" class="form-control" value="{{ old('prepared_date_display', optional($record ?? null)->prepared_date_display) }}" maxlength="160" placeholder="{{ __('iap_placeholder_date_line') }}">
    </div>
    <div class="col-md-4 mb-2">
        <label class="form-label">{{ __('iap_field_approved_date') }}</label>
        <input type="text" name="approved_date_display" class="form-control" value="{{ old('approved_date_display', optional($record ?? null)->approved_date_display) }}" maxlength="160" placeholder="{{ __('iap_placeholder_date_line') }}">
    </div>
</div>

<hr class="my-3">

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
    <h6 class="text-primary mb-0">{{ __('iap_section_groups') }}</h6>
    <button type="button" class="btn btn-sm btn-outline-secondary" id="iap-add-group"><i class="ti ti-plus"></i> {{ __('iap_add_group') }}</button>
</div>

<p class="small text-muted">{{ __('iap_form_hint') }}</p>

<div id="iap-groups-root">
    @foreach ($formGroups as $gi => $g)
        <div class="card border iap-group mb-3">
            <div class="card-header py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="fw-semibold">{{ __('iap_group_label') }} <span class="iap-group-no">{{ $loop->iteration }}</span></span>
                <div class="d-flex flex-wrap gap-1">
                    <button type="button" class="btn btn-sm btn-outline-primary iap-add-exec"><i class="ti ti-row-insert-bottom"></i> {{ __('iap_add_exec_row') }}</button>
                    <button type="button" class="btn btn-sm btn-outline-danger iap-remove-group" @if (count($formGroups) <= 1) style="display:none" @endif><i class="ti ti-trash"></i></button>
                </div>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label">{{ __('iap_col_remarks') }}</label>
                    <textarea name="iap_groups[{{ $gi }}][remarks]" class="form-control form-control-sm" rows="2">{{ $g['remarks'] ?? '' }}</textarea>
                </div>

                <div class="mb-2 fw-semibold small text-uppercase text-muted">{{ __('iap_row_plan') }} — {{ __('iap_col_department') }}</div>
                <div class="row g-2 mb-2">
                    <div class="col-lg-4">
                        <textarea name="iap_groups[{{ $gi }}][plan_department]" class="form-control form-control-sm" rows="2" placeholder="{{ __('iap_col_department') }}">{{ $g['plan_department'] ?? '' }}</textarea>
                    </div>
                    <div class="col-lg-8">
                        <div class="small text-muted mb-1">{{ __('iap_col_duration_months') }}</div>
                        <div class="d-flex flex-wrap gap-1">
                            @for ($m = 0; $m < 12; $m++)
                                <span class="d-inline-block text-center" style="width:42px">
                                    <small>{{ $m + 1 }}</small><br>
                                    <input type="checkbox" name="iap_groups[{{ $gi }}][plan_months][{{ $m }}]" value="1" class="form-check-input m-0" @checked(! empty(($g['plan_months'] ?? [])[$m]))>
                                </span>
                            @endfor
                        </div>
                    </div>
                </div>

                <div class="fw-semibold small text-uppercase text-muted mb-2">{{ __('iap_row_exec') }}</div>
                <div class="iap-exec-list">
                    @foreach (($g['exec_rows'] ?? []) as $ei => $ex)
                        <div class="border rounded p-2 mb-2 iap-exec-block">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <span class="small text-muted">{{ __('iap_exec_row_short') }}</span>
                                <button type="button" class="btn btn-sm btn-link text-danger p-0 iap-remove-exec" @if (count($g['exec_rows'] ?? []) <= 1) style="display:none" @endif>{{ __('Remove') }}</button>
                            </div>
                            <div class="row g-2">
                                <div class="col-lg-4">
                                    <textarea name="iap_groups[{{ $gi }}][exec_rows][{{ $ei }}][department_area]" class="form-control form-control-sm" rows="2" placeholder="{{ __('iap_col_department') }}">{{ $ex['department_area'] ?? '' }}</textarea>
                                </div>
                                <div class="col-lg-8">
                                    <div class="d-flex flex-wrap gap-1">
                                        @for ($m = 0; $m < 12; $m++)
                                            <span class="d-inline-block text-center" style="width:42px">
                                                <small>{{ $m + 1 }}</small><br>
                                                <input type="checkbox" name="iap_groups[{{ $gi }}][exec_rows][{{ $ei }}][months][{{ $m }}]" value="1" class="form-check-input m-0" @checked(! empty(($ex['months'] ?? [])[$m]))>
                                            </span>
                                        @endfor
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endforeach
</div>

@push('script-page')
    <script>
        (function () {
            function getRoot() {
                return document.getElementById('iap-groups-root');
            }

            function directChildren(parent, className) {
                if (!parent || !parent.children) {
                    return [];
                }
                return Array.prototype.filter.call(parent.children, function (n) {
                    return n.nodeType === 1 && n.classList.contains(className);
                });
            }

            function clearClonedInputs(root) {
                Array.prototype.forEach.call(root.querySelectorAll('input[type="checkbox"]'), function (c) {
                    c.checked = false;
                });
                Array.prototype.forEach.call(root.querySelectorAll('textarea'), function (t) {
                    t.value = '';
                });
            }

            function maxIndex(scope, attrRegex) {
                var max = -1;
                Array.prototype.forEach.call(scope.querySelectorAll('[name]'), function (el) {
                    var m = el.name.match(attrRegex);
                    if (m) {
                        var v = parseInt(m[1], 10);
                        if (!isNaN(v) && v > max) {
                            max = v;
                        }
                    }
                });
                return max;
            }

            function updateGroupLabels() {
                directChildren(getRoot(), 'iap-group').forEach(function (card, i) {
                    var lbl = card.querySelector('.iap-group-no');
                    if (lbl) {
                        lbl.textContent = String(i + 1);
                    }
                });
            }

            function updateRemoveButtonsVisibility() {
                var cards = directChildren(getRoot(), 'iap-group');
                cards.forEach(function (card) {
                    var rg = card.querySelector('.iap-remove-group');
                    if (rg) {
                        rg.style.display = cards.length <= 1 ? 'none' : '';
                    }
                    var list = card.querySelector('.iap-exec-list');
                    var blocks = directChildren(list, 'iap-exec-block');
                    blocks.forEach(function (b) {
                        var rm = b.querySelector('.iap-remove-exec');
                        if (rm) {
                            rm.style.display = blocks.length <= 1 ? 'none' : '';
                        }
                    });
                });
            }

            function repaintAll() {
                updateGroupLabels();
                updateRemoveButtonsVisibility();
            }

            var addGroupBtn = document.getElementById('iap-add-group');
            if (addGroupBtn) {
                addGroupBtn.addEventListener('click', function () {
                    var root = getRoot();
                    var cards = directChildren(root, 'iap-group');
                    if (!root || !cards.length) {
                        return;
                    }
                    var nextGi = maxIndex(root, /iap_groups\[(\d+)\]/) + 1;
                    if (nextGi < 1) {
                        nextGi = cards.length;
                    }
                    var clone = cards[cards.length - 1].cloneNode(true);
                    clearClonedInputs(clone);

                    Array.prototype.forEach.call(clone.querySelectorAll('[name]'), function (el) {
                        el.name = el.name.replace(/iap_groups\[\d+\]/, 'iap_groups[' + nextGi + ']');
                    });
                    var execList = clone.querySelector('.iap-exec-list');
                    if (execList) {
                        directChildren(execList, 'iap-exec-block').forEach(function (b, i) {
                            Array.prototype.forEach.call(b.querySelectorAll('[name]'), function (el) {
                                el.name = el.name.replace(/\[exec_rows\]\[\d+\]/, '[exec_rows][' + i + ']');
                            });
                        });
                    }

                    root.appendChild(clone);
                    repaintAll();
                });
            }

            var rootEl = getRoot();
            if (rootEl) {
                rootEl.addEventListener('click', function (e) {
                    var rmG = e.target.closest('.iap-remove-group');
                    if (rmG) {
                        var card = rmG.closest('.iap-group');
                        if (card && directChildren(rootEl, 'iap-group').length > 1) {
                            card.remove();
                            repaintAll();
                        }
                        return;
                    }

                    var addE = e.target.closest('.iap-add-exec');
                    if (addE) {
                        var card = addE.closest('.iap-group');
                        if (!card) {
                            return;
                        }
                        var list = card.querySelector('.iap-exec-list');
                        if (!list) {
                            return;
                        }
                        var blocks = directChildren(list, 'iap-exec-block');
                        if (!blocks.length) {
                            return;
                        }
                        var nextEi = maxIndex(card, /\[exec_rows\]\[(\d+)\]/) + 1;
                        if (nextEi < 1) {
                            nextEi = blocks.length;
                        }
                        var clone = blocks[blocks.length - 1].cloneNode(true);
                        clearClonedInputs(clone);
                        Array.prototype.forEach.call(clone.querySelectorAll('[name]'), function (el) {
                            el.name = el.name.replace(/\[exec_rows\]\[\d+\]/, '[exec_rows][' + nextEi + ']');
                        });
                        list.appendChild(clone);
                        repaintAll();
                        return;
                    }

                    var rmE = e.target.closest('.iap-remove-exec');
                    if (rmE) {
                        var blk = rmE.closest('.iap-exec-block');
                        var list = blk && blk.closest('.iap-exec-list');
                        if (blk && list && directChildren(list, 'iap-exec-block').length > 1) {
                            blk.remove();
                            repaintAll();
                        }
                    }
                });
            }

            if (document.readyState !== 'loading') {
                repaintAll();
            } else {
                document.addEventListener('DOMContentLoaded', repaintAll);
            }
        })();
    </script>
@endpush
