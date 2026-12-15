{{ Form::model($row, ['route' => ['patrol-work.assignments.update', $row->id], 'method' => 'PUT']) }}
<div class="modal-body">
    <p class="text-muted small mb-3">{{ __('Only users with role :role can be assigned.', ['role' => $patrolRoleName]) }}</p>
    @if ($locations->isEmpty())
        <div class="alert alert-warning mb-3">
            <p class="mb-0">{{ __('No client sites found. Add client locations first.') }}</p>
            <p class="mb-0 small mt-1">{{ __('Patrol assignment covers all client sites (no locations configured yet).') }}</p>
        </div>
        {{ Form::hidden('all_sites', '1') }}
    @else
        <div class="form-check mb-3">
            <input type="hidden" name="all_sites" value="0">
            <input class="form-check-input" type="checkbox" name="all_sites" id="patrol_edit_all_sites" value="1"
                {{ old('all_sites', $row->applies_to_all_sites) ? 'checked' : '' }}>
            <label class="form-check-label" for="patrol_edit_all_sites">{{ __('All sites') }}</label>
        </div>
    @endif
    <div class="row">
        <div class="form-group col-md-6 col-lg-6">
            {{ Form::label('user_id', __('User'), ['class' => 'form-label']) }}
            {!! Form::select(
                'user_id',
                $staffUsers->pluck('name', 'id'),
                old('user_id', $row->user_id),
                ['class' => 'form-control basic-select hidesearch' . ($errors->has('user_id') ? ' is-invalid' : ''), 'required' => true],
            ) !!}
            @error('user_id')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
        <div class="form-group col-md-6 col-lg-6">
            {{ Form::label('start_date', __('start date'), ['class' => 'form-label']) }}
            {{ Form::date('start_date', old('start_date', $row->start_date?->format('Y-m-d')), ['class' => 'form-control' . ($errors->has('start_date') ? ' is-invalid' : ''), 'required' => true]) }}
            @error('start_date')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
        <div class="form-group col-md-6 col-lg-6">
            {{ Form::label('end_date', __('end date'), ['class' => 'form-label']) }}
            {{ Form::date('end_date', old('end_date', $row->end_date?->format('Y-m-d')), ['class' => 'form-control' . ($errors->has('end_date') ? ' is-invalid' : ''), 'required' => true]) }}
            @error('end_date')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
        @if ($locations->isNotEmpty())
            @php
                $selectedSiteIds = array_map('intval', (array) old('client_location_ids', $row->sites->pluck('id')->all()));
            @endphp
            <div class="form-group col-md-12">
                <label for="patrol_edit_site_ids" class="form-label">{{ __('Sites (patrol assignment)') }}</label>
                <select name="client_location_ids[]" id="patrol_edit_site_ids" class="form-control basic-select" multiple>
                    @foreach ($locations as $l)
                        <option value="{{ $l->id }}" {{ in_array((int) $l->id, $selectedSiteIds, true) ? 'selected' : '' }}>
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
            {{ Form::textarea('notes', old('notes', $row->notes), ['class' => 'form-control', 'placeholder' => __('Enter Notes'), 'rows' => 2]) }}
            @error('notes')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
    </div>
</div>
<div class="modal-footer">
    {{ Form::submit(__('Update'), ['class' => 'btn btn-secondary btn-rounded']) }}
</div>
{{ Form::close() }}
@if ($locations->isNotEmpty())
    <script>
        (function () {
            function syncPatrolEditSites() {
                var cb = document.getElementById('patrol_edit_all_sites');
                var sel = document.getElementById('patrol_edit_site_ids');
                if (!cb || !sel) {
                    return;
                }
                sel.disabled = cb.checked;
            }
            document.addEventListener('change', function (e) {
                if (e.target && e.target.id === 'patrol_edit_all_sites') {
                    syncPatrolEditSites();
                }
            });
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', syncPatrolEditSites);
            } else {
                syncPatrolEditSites();
            }
        })();
    </script>
@endif
