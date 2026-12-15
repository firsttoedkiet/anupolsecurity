{{ Form::open(['route' => 'patrol-work.assignments.store', 'method' => 'post']) }}
<div class="modal-body">
    @if ($locations->isEmpty())
        <div class="alert alert-warning mb-3">
            <p class="mb-0">{{ __('No client sites found. Add client locations first.') }}</p>
            <p class="mb-0 small mt-1">{{ __('Patrol assignment covers all client sites (no locations configured yet).') }}</p>
        </div>
    @endif
    @if ($staffUsers->isEmpty())
        <div class="alert alert-warning mb-0">
            <p class="mb-1">{{ __('No users with the patrol role for this tenant.') }}</p>
            <p class="mb-0 small">{{ __('Create a role named :role, assign patrol permissions, then assign that role to staff.', ['role' => $patrolRoleName]) }}</p>
        </div>
    @endif
    @if ($staffUsers->isNotEmpty())
        <p class="text-muted small mb-3">
            {{ __('Assign patrol staff (role :role) to one or more sites, or all sites, for a date range. No duty time is required.', ['role' => $patrolRoleName]) }}
        </p>
        @if ($locations->isEmpty())
            {{ Form::hidden('all_sites', '1') }}
        @else
            <div class="form-check mb-3">
                <input type="hidden" name="all_sites" value="0">
                <input class="form-check-input" type="checkbox" name="all_sites" id="patrol_assign_all_sites" value="1"
                    {{ old('all_sites', false) ? 'checked' : '' }}>
                <label class="form-check-label" for="patrol_assign_all_sites">{{ __('All sites') }}</label>
            </div>
        @endif
        <div class="row">
            <div class="form-group col-md-6 col-lg-6">
                <label for="user_ids" class="form-label">{{ __('User') }}</label>
                <select name="user_ids[]" id="user_ids" class="form-control basic-select" multiple required>
                    @foreach ($staffUsers as $u)
                        <option value="{{ $u->id }}" {{ in_array($u->id, array_map('intval', (array) old('user_ids', [])), true) ? 'selected' : '' }}>{{ $u->name }}</option>
                    @endforeach
                </select>
                <div class="form-text">{{ __('Hold Ctrl/Cmd to select multiple.') }}</div>
                @error('user_ids')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
                @error('user_ids.*')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
            <div class="form-group col-md-6 col-lg-6">
                {{ Form::label('start_date', __('start date'), ['class' => 'form-label']) }}
                {{ Form::date('start_date', old('start_date'), ['class' => 'form-control' . ($errors->has('start_date') ? ' is-invalid' : ''), 'required' => true]) }}
                @error('start_date')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
            <div class="form-group col-md-6 col-lg-6">
                {{ Form::label('end_date', __('end date'), ['class' => 'form-label']) }}
                {{ Form::date('end_date', old('end_date'), ['class' => 'form-control' . ($errors->has('end_date') ? ' is-invalid' : ''), 'required' => true]) }}
                @error('end_date')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
            @if ($locations->isNotEmpty())
                @php
                    $oldSiteIds = array_map('intval', (array) old('client_location_ids', []));
                @endphp
                <div class="form-group col-md-12">
                    <label for="patrol_assign_site_ids" class="form-label">{{ __('Sites (patrol assignment)') }}</label>
                    <select name="client_location_ids[]" id="patrol_assign_site_ids" class="form-control basic-select" multiple>
                        @foreach ($locations as $l)
                            <option value="{{ $l->id }}" {{ in_array((int) $l->id, $oldSiteIds, true) ? 'selected' : '' }}>
                                {{ $l->mainSiteOptionLabel() }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text">{{ __('Hold Ctrl/Cmd to select multiple.') }}</div>
                    @error('client_location_ids')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                    @error('client_location_ids.*')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
            @endif
            <div class="form-group col-md-12">
                {{ Form::label('notes', __('notes'), ['class' => 'form-label']) }}
                {{ Form::textarea('notes', old('notes'), ['class' => 'form-control', 'placeholder' => __('Enter Notes'), 'rows' => 2]) }}
                @error('notes')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
        </div>
    @endif
</div>
@if ($staffUsers->isNotEmpty())
    <div class="modal-footer">
        {{ Form::submit(__('Create'), ['class' => 'btn btn-secondary btn-rounded']) }}
    </div>
@endif
{{ Form::close() }}
@if ($staffUsers->isNotEmpty() && $locations->isNotEmpty())
    <script>
        (function () {
            function syncPatrolAssignSites() {
                var cb = document.getElementById('patrol_assign_all_sites');
                var sel = document.getElementById('patrol_assign_site_ids');
                if (!cb || !sel) {
                    return;
                }
                sel.disabled = cb.checked;
            }
            document.addEventListener('change', function (e) {
                if (e.target && e.target.id === 'patrol_assign_all_sites') {
                    syncPatrolAssignSites();
                }
            });
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', syncPatrolAssignSites);
            } else {
                syncPatrolAssignSites();
            }
        })();
    </script>
@endif
