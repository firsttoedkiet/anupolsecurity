@extends('layouts.app')
@section('page-title')
    {{ __('Create') }} — {{ __('permanent employee register title') }}
@endsection
@section('breadcrumb')
    <ul class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('register-of-employee.index') }}">{{ __('permanent employee register title') }}</a></li>
        <li class="breadcrumb-item active">{{ __('Create') }}</li>
    </ul>
@endsection

@section('content')
    {{ Form::open(['route' => 'register-of-employee.store', 'method' => 'POST', 'id' => 'register-employee-form']) }}
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header">
                    <h5>{{ __('Create') }} — {{ __('permanent employee register title') }}</h5>
                </div>
                <div class="card-body">
                    @include('register-of-employee.partials.source-fields-create')

                    <div class="table-responsive mb-3">
                        <table class="table table-hover table-sm align-middle" id="rows-table" style="min-width: 1100px;">
                            <thead>
                                <tr>
                                    <th style="width:120px">{{ __('permanent employee register field date joined') }} <span class="text-danger">*</span></th>
                                    <th style="width:100px">{{ __('permanent employee register field employee code') }} <span class="text-danger">*</span></th>
                                    <th style="width:160px">{{ __('permanent employee register field full name') }} <span class="text-danger">*</span></th>
                                    <th style="width:200px">{{ __('permanent employee register field domicile') }}</th>
                                    <th style="width:100px">{{ __('permanent employee register field national id') }}</th>
                                    <th style="width:120px">{{ __('permanent employee register field position department') }}</th>
                                    <th style="width:120px">{{ __('permanent employee register field work unit') }}</th>
                                    <th style="width:100px">{{ __('permanent employee register field phone') }}</th>
                                    <th style="width:120px">{{ __('permanent employee register field date left') }}</th>
                                    <th style="width:48px"></th>
                                </tr>
                            </thead>
                            <tbody id="rows-tbody"></tbody>
                        </table>
                    </div>

                    <button type="button" class="btn btn-sm btn-secondary mb-3" id="btn-add-row">
                        <i class="ti ti-row-insert-bottom"></i> {{ __('permanent employee register add row') }}
                    </button>

                    @if ($errors->any() && is_array(old('rows')))
                        <div class="alert alert-danger small mb-0">{{ __('permanent employee register fix row errors') }}</div>
                    @endif
                </div>
                <div class="card-footer">
                    <a href="{{ route('register-of-employee.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
                    {{ Form::submit(__('Save'), ['class' => 'btn btn-secondary btn-rounded']) }}
                </div>
            </div>
        </div>
    </div>
    {{ Form::close() }}
@endsection

@push('script-page')
<script>
(function () {
    var form = document.getElementById('register-employee-form');
    var tbody = document.getElementById('rows-tbody');
    var rowIndex = 0;

    function esc(s) {
        if (s == null || s === '') return '';
        return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/"/g, '&quot;');
    }

    function addRow(data) {
        data = data || {};
        var i = rowIndex++;
        var d = data.date_joined || '';
        var dl = data.date_left || '';
        var tr = document.createElement('tr');
        tr.innerHTML =
            '<td><input type="date" class="form-control form-control-sm" name="rows[' + i + '][date_joined]" value="' + esc(d) + '" required></td>' +
            '<td><input type="text" class="form-control form-control-sm" name="rows[' + i + '][employee_code]" value="' + esc(data.employee_code) + '" maxlength="64" required></td>' +
            '<td><input type="text" class="form-control form-control-sm" name="rows[' + i + '][full_name]" value="' + esc(data.full_name) + '" maxlength="500" required></td>' +
            '<td><textarea class="form-control form-control-sm" name="rows[' + i + '][domicile]" rows="2" maxlength="5000">' + esc(data.domicile) + '</textarea></td>' +
            '<td><input type="text" class="form-control form-control-sm" name="rows[' + i + '][national_id]" value="' + esc(data.national_id) + '" maxlength="13" inputmode="numeric"></td>' +
            '<td><input type="text" class="form-control form-control-sm" name="rows[' + i + '][position_department]" value="' + esc(data.position_department) + '" maxlength="500"></td>' +
            '<td><input type="text" class="form-control form-control-sm" name="rows[' + i + '][work_unit]" value="' + esc(data.work_unit) + '" maxlength="500"></td>' +
            '<td><input type="text" class="form-control form-control-sm" name="rows[' + i + '][phone]" value="' + esc(data.phone) + '" maxlength="64"></td>' +
            '<td><input type="date" class="form-control form-control-sm" name="rows[' + i + '][date_left]" value="' + esc(dl) + '"></td>' +
            '<td class="text-center"><a href="#" class="avtar avtar-xs btn-link-danger btn-remove-row" title="{{ __('Delete') }}"><i class="ti ti-trash"></i></a></td>';
        tbody.appendChild(tr);
        tr.querySelector('.btn-remove-row').addEventListener('click', function (e) {
            e.preventDefault();
            tr.remove();
            if (!tbody.children.length) addRow({});
        });
    }

    function syncSourceUi() {
        var src = document.querySelector('input[name="source_type"]:checked');
        var v = src ? src.value : 'all';
        document.getElementById('wrap_zone').style.display = (v === 'zone') ? 'block' : 'none';
        document.getElementById('wrap_client').style.display = (v === 'client') ? 'block' : 'none';
        var hz = document.getElementById('heading-preview');
        if (v === 'zone') {
            var sel = document.getElementById('parameter_zone_id');
            var opt = sel && sel.options[sel.selectedIndex];
            var name = opt && opt.value ? String(opt.text || '') : '';
            var tplZ = @json(__('permanent employee register print heading zone'));
            hz.textContent = tplZ.replace(':name', name);
        } else if (v === 'client') {
            var selc = document.getElementById('client_user_id');
            var optc = selc && selc.options[selc.selectedIndex];
            var cname = optc && optc.value ? String(optc.text || '') : '';
            var tplC = @json(__('permanent employee register print heading client'));
            hz.textContent = tplC.replace(':name', cname);
        } else {
            hz.textContent = @json(__('permanent employee register print heading all'));
        }
    }

    document.querySelectorAll('input[name="source_type"]').forEach(function (el) {
        el.addEventListener('change', syncSourceUi);
    });
    document.getElementById('parameter_zone_id').addEventListener('change', syncSourceUi);
    document.getElementById('client_user_id').addEventListener('change', syncSourceUi);
    document.getElementById('btn-add-row').addEventListener('click', function () { addRow({}); });

    document.getElementById('btn-prefill').addEventListener('click', function () {
        var status = document.getElementById('prefill-status');
        status.textContent = '…';
        var tokenEl = form.querySelector('input[name="_token"]');
        var token = tokenEl ? tokenEl.value : '';
        var src = document.querySelector('input[name="source_type"]:checked');
        var payload = {
            source_type: src ? src.value : 'all',
            parameter_zone_id: document.getElementById('parameter_zone_id').value || null,
            client_user_id: document.getElementById('client_user_id').value || null
        };
        fetch(@json(route('register-of-employee.prefill')), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        }).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, body: j }; }); })
        .then(function (res) {
            if (!res.ok) {
                status.textContent = res.body && res.body.errors ? Object.values(res.body.errors).flat().join(' ') : '{{ __('Error') }}';
                return;
            }
            if (!res.body.ok) {
                status.textContent = '{{ __('Error') }}';
                return;
            }
            tbody.innerHTML = '';
            rowIndex = 0;
            if (!res.body.rows || !res.body.rows.length) {
                status.textContent = @json(__('permanent employee register prefill empty'));
                addRow({});
                return;
            }
            res.body.rows.forEach(function (row) { addRow(row); });
            if (res.body.heading) {
                document.getElementById('heading-preview').textContent = res.body.heading;
            }
            status.textContent = @json(__('permanent employee register prefill loaded')) + ' (' + res.body.count + ')';
        }).catch(function () {
            status.textContent = '{{ __('Error') }}';
        });
    });

    @if (is_array(old('rows')))
        @foreach (old('rows') as $idx => $r)
            addRow(@json($r));
        @endforeach
    @else
        addRow({});
    @endif

    syncSourceUi();
})();
</script>
@endpush
