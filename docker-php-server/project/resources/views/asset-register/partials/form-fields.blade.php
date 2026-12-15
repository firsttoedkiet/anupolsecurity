@php
    use Collective\Html\FormFacade as Form;
    $record = $record ?? new \App\Models\UnitAssetRegister();
    $lineRows = old('lines');
    if ($lineRows === null) {
        $lineRows = $defaultLines ?? [];
    }
    if (! is_array($lineRows) || $lineRows === []) {
        $lineRows = [['item_name' => '', 'quantity' => '1', 'qty_normal' => '0', 'qty_damaged' => '0', 'qty_lost' => '0', 'remarks' => '']];
    }
@endphp

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('unit asset register field company') }} <span class="text-danger">*</span></label>
        {{ Form::text('company_name', old('company_name', $record->company_name), ['class' => 'form-control', 'required' => true, 'maxlength' => 500]) }}
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('unit asset register field unit') }} <span class="text-danger">*</span></label>
        {{ Form::text('unit_name', old('unit_name', $record->unit_name), ['class' => 'form-control', 'required' => true, 'maxlength' => 500]) }}
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('unit asset register field check date') }} <span class="text-danger">*</span></label>
        {{ Form::date('check_date', old('check_date', $record->check_date ? $record->check_date->format('Y-m-d') : date('Y-m-d')), ['class' => 'form-control', 'required' => true]) }}
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">{{ __('unit asset register field inspector') }}</label>
        {{ Form::text('inspector_name', old('inspector_name', $record->inspector_name), ['class' => 'form-control', 'maxlength' => 255]) }}
    </div>
</div>

<div class="mb-3">
    <label class="form-label">{{ __('unit asset register field attachments') }}</label>
    <p class="small text-muted mb-1">{{ __('unit asset register attachments hint', ['max' => \App\Services\UnitAssetRegisterService::MAX_IMAGES_PER_REGISTER]) }}</p>
    <input type="file" name="attachments[]" class="form-control @error('attachments') is-invalid @enderror" accept="image/jpeg,image/png,image/webp,image/jpg" multiple>
    @error('attachments')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
    @if ($record->exists && is_array($record->images) && count($record->images) > 0)
        <div class="mt-3">
            <span class="form-label d-block small text-muted">{{ __('unit asset register current images') }}</span>
            <div class="row g-2">
                @foreach ($record->images as $path)
                    @if (is_string($path) && $path !== '')
                        @php $imgUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($path); @endphp
                        <div class="col-6 col-md-4 col-lg-3">
                                <div class="border rounded p-2 h-100">
                                    <div class="mb-2 bg-light rounded overflow-hidden text-center" style="min-height: 100px;">
                                        <img src="{{ $imgUrl }}" alt="" class="img-fluid" style="max-height: 140px; object-fit: contain;">
                                    </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="delete_images[]" value="{{ $path }}" id="uar-del-{{ $loop->index }}">
                                    <label class="form-check-label small text-danger" for="uar-del-{{ $loop->index }}">{{ __('unit asset register remove image') }}</label>
                                </div>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    @endif
</div>

<div class="mb-2">
    <h6 class="text-primary mb-2">{{ __('unit asset register section items') }}</h6>
    <p class="small text-muted mb-2">{{ __('unit asset register items hint') }}</p>
    <div class="table-responsive">
        <table class="table table-bordered align-middle">
            <thead class="table-light">
                <tr>
                    <th style="width:4%">{{ __('unit asset register col no') }}</th>
                    <th style="width:22%">{{ __('unit asset register col item') }}</th>
                    <th style="width:8%">{{ __('unit asset register col quantity') }}</th>
                    <th colspan="3" class="text-center">{{ __('unit asset register col condition group') }}</th>
                    <th style="width:18%">{{ __('unit asset register col remarks') }}</th>
                    <th style="width:5%"></th>
                </tr>
                <tr>
                    <th></th>
                    <th></th>
                    <th></th>
                    <th class="text-center small">{{ __('unit asset register col normal') }}</th>
                    <th class="text-center small">{{ __('unit asset register col damaged') }}</th>
                    <th class="text-center small">{{ __('unit asset register col lost') }}</th>
                    <th></th>
                    <th></th>
                </tr>
            </thead>
            <tbody id="js-uar-tbody">
                @foreach ($lineRows as $i => $lr)
                    @php
                        $lr = is_array($lr) ? $lr : [];
                        $item = old("lines.$i.item_name", $lr['item_name'] ?? '');
                        $qty = old("lines.$i.quantity", $lr['quantity'] ?? '1');
                        $qn = old("lines.$i.qty_normal", $lr['qty_normal'] ?? '0');
                        $qd = old("lines.$i.qty_damaged", $lr['qty_damaged'] ?? '0');
                        $ql = old("lines.$i.qty_lost", $lr['qty_lost'] ?? '0');
                        $rm = old("lines.$i.remarks", $lr['remarks'] ?? '');
                    @endphp
                    <tr class="js-uar-row">
                        <td class="text-muted text-center js-uar-line-no">{{ $loop->iteration }}</td>
                        <td>{{ Form::text("lines[$i][item_name]", $item, ['class' => 'form-control form-control-sm', 'maxlength' => 2000]) }}</td>
                        <td>{{ Form::number("lines[$i][quantity]", $qty, ['class' => 'form-control form-control-sm js-uar-qty', 'min' => 1, 'step' => 1]) }}</td>
                        <td>{{ Form::number("lines[$i][qty_normal]", $qn, ['class' => 'form-control form-control-sm js-uar-n', 'min' => 0, 'step' => 1]) }}</td>
                        <td>{{ Form::number("lines[$i][qty_damaged]", $qd, ['class' => 'form-control form-control-sm js-uar-d', 'min' => 0, 'step' => 1]) }}</td>
                        <td>{{ Form::number("lines[$i][qty_lost]", $ql, ['class' => 'form-control form-control-sm js-uar-l', 'min' => 0, 'step' => 1]) }}</td>
                        <td>{{ Form::text("lines[$i][remarks]", $rm, ['class' => 'form-control form-control-sm', 'maxlength' => 5000]) }}</td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-outline-danger js-uar-remove" title="{{ __('Delete') }}">&times;</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <button type="button" class="btn btn-sm btn-outline-secondary" id="js-uar-add-row">
        <i class="ti ti-row-insert-bottom"></i> {{ __('unit asset register add row') }}
    </button>
</div>

@push('script-page')
<script>
(function() {
    var tbody = document.getElementById('js-uar-tbody');
    var addBtn = document.getElementById('js-uar-add-row');
    if (!tbody || !addBtn) return;

    function nextIndex() {
        var max = -1;
        tbody.querySelectorAll('input[name^="lines["]').forEach(function(el) {
            var m = el.name.match(/^lines\[(\d+)\]/);
            if (m) max = Math.max(max, parseInt(m[1], 10));
        });
        return max + 1;
    }

    function renumber() {
        var rows = tbody.querySelectorAll('tr.js-uar-row');
        rows.forEach(function(tr, idx) {
            var no = tr.querySelector('.js-uar-line-no');
            if (no) no.textContent = String(idx + 1);
        });
    }

    tbody.addEventListener('click', function(e) {
        var btn = e.target.closest('.js-uar-remove');
        if (!btn) return;
        var tr = btn.closest('tr');
        if (tr && tbody.querySelectorAll('tr.js-uar-row').length > 1) {
            tr.remove();
            renumber();
        }
    });

    addBtn.addEventListener('click', function() {
        var idx = nextIndex();
        var tr = document.createElement('tr');
        tr.className = 'js-uar-row';
        tr.innerHTML =
            '<td class="text-muted text-center js-uar-line-no"></td>' +
            '<td><input type="text" class="form-control form-control-sm" name="lines[' + idx + '][item_name]" maxlength="2000"></td>' +
            '<td><input type="number" class="form-control form-control-sm js-uar-qty" name="lines[' + idx + '][quantity]" min="1" step="1" value="1"></td>' +
            '<td><input type="number" class="form-control form-control-sm js-uar-n" name="lines[' + idx + '][qty_normal]" min="0" step="1" value="0"></td>' +
            '<td><input type="number" class="form-control form-control-sm js-uar-d" name="lines[' + idx + '][qty_damaged]" min="0" step="1" value="0"></td>' +
            '<td><input type="number" class="form-control form-control-sm js-uar-l" name="lines[' + idx + '][qty_lost]" min="0" step="1" value="0"></td>' +
            '<td><input type="text" class="form-control form-control-sm" name="lines[' + idx + '][remarks]" maxlength="5000"></td>' +
            '<td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger js-uar-remove" title="{{ __('Delete') }}">&times;</button></td>';
        tbody.appendChild(tr);
        renumber();
    });
})();
</script>
@endpush
