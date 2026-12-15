@php use Collective\Html\FormFacade as Form;
    $lineRows = old('lines');
    if ($lineRows === null || ! is_array($lineRows)) {
        $lineRows = $defaultLines ?? [];
    }
    if (count($lineRows) === 0) {
        $lineRows = [['vendor_selection_id' => '', 'company_name' => '', 'products_services' => '', 'deliveries_count' => '', 'quality_pass_count' => '', 'delivery_ontime_count' => '', 'price_stable_count' => '', 'remarks' => '']];
    }
@endphp

<div class="row mb-3">
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('vendor_eval_period_from') }} <span class="text-danger">*</span></label>
        {{ Form::date('period_from', old('period_from', $record->period_from ? $record->period_from->format('Y-m-d') : ''), ['class' => 'form-control', 'required' => true]) }}
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('vendor_eval_period_to') }} <span class="text-danger">*</span></label>
        {{ Form::date('period_to', old('period_to', $record->period_to ? $record->period_to->format('Y-m-d') : ''), ['class' => 'form-control', 'required' => true]) }}
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">{{ __('vendor_eval_report_year') }}</label>
        {{ Form::text('report_year_label', old('report_year_label', $record->report_year_label), ['class' => 'form-control', 'maxlength' => 64, 'placeholder' => __('vendor_eval_report_year_placeholder')]) }}
    </div>
</div>

<p class="small text-muted mb-2">{{ __('vendor_eval_score_formula_hint', ['q' => \App\Services\VendorEvaluationRecordService::WEIGHT_QUALITY, 'd' => \App\Services\VendorEvaluationRecordService::WEIGHT_DELIVERY, 'p' => \App\Services\VendorEvaluationRecordService::WEIGHT_PRICE]) }}</p>

<div class="table-responsive">
    <table class="table table-bordered align-middle small" id="js-ver-eval-table">
        <thead class="table-light">
            <tr class="text-center">
                <th style="width:40px" rowspan="2">#</th>
                <th style="width:120px" rowspan="2">{{ __('vendor_eval_col_link_vs') }}</th>
                <th rowspan="2">{{ __('vendor_eval_col_vendor') }}</th>
                <th rowspan="2" style="width:18%">{{ __('vendor_eval_col_products') }}</th>
                <th rowspan="2" style="width:8%">{{ __('vendor_eval_col_base_count') }}</th>
                <th colspan="2">{{ __('vendor_eval_quality_group', ['pct' => \App\Services\VendorEvaluationRecordService::WEIGHT_QUALITY]) }}</th>
                <th colspan="2">{{ __('vendor_eval_delivery_group', ['pct' => \App\Services\VendorEvaluationRecordService::WEIGHT_DELIVERY]) }}</th>
                <th colspan="2">{{ __('vendor_eval_price_group', ['pct' => \App\Services\VendorEvaluationRecordService::WEIGHT_PRICE]) }}</th>
                <th style="width:6%" rowspan="2">{{ __('vendor_eval_col_total') }}</th>
                <th rowspan="2" style="width:12%">{{ __('vendor_eval_col_remarks') }}</th>
            </tr>
            <tr class="text-center">
                <th style="width:7%">{{ __('vendor_eval_col_pass_count') }}</th>
                <th style="width:6%">{{ __('vendor_eval_col_score') }}</th>
                <th style="width:7%">{{ __('vendor_eval_col_ontime_count') }}</th>
                <th style="width:6%">{{ __('vendor_eval_col_score') }}</th>
                <th style="width:7%">{{ __('vendor_eval_col_price_stable_count') }}</th>
                <th style="width:6%">{{ __('vendor_eval_col_score') }}</th>
            </tr>
        </thead>
        <tbody id="js-ver-eval-tbody">
            @foreach ($lineRows as $i => $lr)
                @php
                    $lr = is_array($lr) ? $lr : [];
                    $vs = old("lines.$i.vendor_selection_id", $lr['vendor_selection_id'] ?? '');
                    $cn = old("lines.$i.company_name", $lr['company_name'] ?? '');
                    $ps = old("lines.$i.products_services", $lr['products_services'] ?? '');
                    $dc = old("lines.$i.deliveries_count", $lr['deliveries_count'] ?? '');
                    $qp = old("lines.$i.quality_pass_count", $lr['quality_pass_count'] ?? '');
                    $on = old("lines.$i.delivery_ontime_count", $lr['delivery_ontime_count'] ?? '');
                    $pr = old("lines.$i.price_stable_count", $lr['price_stable_count'] ?? '');
                    $rm = old("lines.$i.remarks", $lr['remarks'] ?? '');
                @endphp
                <tr class="js-ver-eval-row">
                    <td class="text-muted text-center js-ver-line-no">{{ $loop->iteration }}</td>
                    <td>
                        <select name="lines[{{ $i }}][vendor_selection_id]" class="form-select form-select-sm js-ver-pick"
                            data-row-index="{{ $i }}">
                            <option value="">&mdash;</option>
                            @foreach ($vendorOptions as $opt)
                                <option value="{{ $opt->id }}" @selected((string) $vs === (string) $opt->id) data-company="{{ e($opt->company_name) }}" data-products="{{ e(\Illuminate\Support\Str::limit(strip_tags((string) ($opt->products_services ?? '')), 800)) }}">
                                    {{ $opt->document_no }}
                                </option>
                            @endforeach
                        </select>
                    </td>
                    <td>{{ Form::text("lines[$i][company_name]", $cn, ['class' => 'form-control form-control-sm', 'maxlength' => 500]) }}</td>
                    <td>{{ Form::textarea("lines[$i][products_services]", $ps, ['class' => 'form-control form-control-sm', 'rows' => 2, 'maxlength' => 8000]) }}</td>
                    <td>{{ Form::number("lines[$i][deliveries_count]", $dc, ['class' => 'form-control form-control-sm js-ver-d', 'min' => 0, 'step' => 1]) }}</td>
                    <td>{{ Form::number("lines[$i][quality_pass_count]", $qp, ['class' => 'form-control form-control-sm js-ver-q', 'min' => 0, 'step' => 1]) }}</td>
                    <td class="text-center text-muted small js-ver-qs">—</td>
                    <td>{{ Form::number("lines[$i][delivery_ontime_count]", $on, ['class' => 'form-control form-control-sm js-ver-on', 'min' => 0, 'step' => 1]) }}</td>
                    <td class="text-center text-muted small js-ver-ds">—</td>
                    <td>{{ Form::number("lines[$i][price_stable_count]", $pr, ['class' => 'form-control form-control-sm js-ver-ps', 'min' => 0, 'step' => 1]) }}</td>
                    <td class="text-center text-muted small js-ver-prs">—</td>
                    <td class="text-center fw-semibold small js-ver-total">—</td>
                    <td>{{ Form::text("lines[$i][remarks]", $rm, ['class' => 'form-control form-control-sm', 'maxlength' => 5000]) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<button type="button" class="btn btn-sm btn-outline-secondary mb-3" id="js-ver-add-row">
    <i class="ti ti-row-insert-bottom"></i> {{ __('vendor_eval_add_row') }}
</button>

@push('script-page')
<script>
(function () {
    var WQ = {{ \App\Services\VendorEvaluationRecordService::WEIGHT_QUALITY }};
    var WD = {{ \App\Services\VendorEvaluationRecordService::WEIGHT_DELIVERY }};
    var WP = {{ \App\Services\VendorEvaluationRecordService::WEIGHT_PRICE }};

    function moneyRound(n) {
        return Math.round(n * 100) / 100;
    }

    function recalcRow($tr) {
        var d = parseInt($tr.find('.js-ver-d').val(), 10) || 0;
        var q = parseInt($tr.find('.js-ver-q').val(), 10) || 0;
        var on = parseInt($tr.find('.js-ver-on').val(), 10) || 0;
        var ps = parseInt($tr.find('.js-ver-ps').val(), 10) || 0;
        if (d <= 0) {
            $tr.find('.js-ver-qs').text('—');
            $tr.find('.js-ver-ds').text('—');
            $tr.find('.js-ver-prs').text('—');
            $tr.find('.js-ver-total').text('—');
            return;
        }
        var qs = moneyRound((q / d) * WQ);
        var ds = moneyRound((on / d) * WD);
        var prs = moneyRound((ps / d) * WP);
        var tot = moneyRound(Math.min(100, qs + ds + prs));
        $tr.find('.js-ver-qs').text(qs.toFixed(2));
        $tr.find('.js-ver-ds').text(ds.toFixed(2));
        $tr.find('.js-ver-prs').text(prs.toFixed(2));
        $tr.find('.js-ver-total').text(tot.toFixed(2));
    }

    function reindexRows() {
        $('#js-ver-eval-tbody tr.js-ver-eval-row').each(function (idx) {
            var $tr = $(this);
            $tr.find('input, select, textarea').each(function () {
                var n = $(this).attr('name');
                if (n && n.indexOf('lines[') === 0) {
                    $(this).attr('name', n.replace(/lines\[\d+]/, 'lines[' + idx + ']'));
                }
            });
            $tr.find('.js-ver-line-no').text(idx + 1);
            $tr.find('.js-ver-pick').attr('data-row-index', idx);
        });
    }

    $(document).on('input', '#js-ver-eval-tbody .js-ver-d, #js-ver-eval-tbody .js-ver-q, #js-ver-eval-tbody .js-ver-on, #js-ver-eval-tbody .js-ver-ps', function () {
        recalcRow($(this).closest('tr'));
    });

    $(document).on('change', '#js-ver-eval-tbody .js-ver-pick', function () {
        var $op = $(this).find('option:selected');
        var $tr = $(this).closest('tr');
        if ($op.val()) {
            $tr.find('input[name$="[company_name]"]').val($op.data('company') || '');
            $tr.find('textarea[name$="[products_services]"]').val($op.data('products') || '');
        }
    });

    $('#js-ver-add-row').on('click', function () {
        var $tbody = $('#js-ver-eval-tbody');
        var $first = $tbody.find('tr.js-ver-eval-row').first();
        if (!$first.length) return;
        var $clone = $first.clone(false, false);
        $clone.find('input, textarea').val('');
        $clone.find('select').prop('selectedIndex', 0);
        $clone.find('.js-ver-qs, .js-ver-ds, .js-ver-prs, .js-ver-total').text('—');
        $tbody.append($clone);
        reindexRows();
    });

    $('#js-ver-eval-tbody tr.js-ver-eval-row').each(function () {
        recalcRow($(this));
    });
})();
</script>
@endpush
