@once
@push('script-page')
<script>
(function () {
    function reserveRequesterDropdownParent($el) {
        var $p = $el.closest('form');
        if (!$p.length) {
            $p = $el.closest('.card-body');
        }
        return $p.length ? $p : $(document.body);
    }

    window.destroyReserveRequesterSelect2 = function (scope) {
        if (typeof jQuery === 'undefined' || !jQuery.fn.select2) {
            return;
        }
        var $scope = scope ? $(scope) : $(document);
        $scope.find('select.reserve-requester-select').each(function () {
            var $s = $(this);
            if ($s.hasClass('select2-hidden-accessible')) {
                try {
                    $s.select2('destroy');
                } catch (ignore) {}
            }
        });
    };

    window.initReserveRequesterSelect2 = function (opts) {
        if (typeof jQuery === 'undefined' || !jQuery.fn.select2) {
            return;
        }
        opts = opts || {};
        var $scope = opts.scope ? $(opts.scope) : $(document);
        var $dropdownParent = opts.dropdownParent ? $(opts.dropdownParent) : null;

        $scope.find('select.reserve-requester-select').each(function () {
            var $s = $(this);
            if ($s.prop('disabled') || $s.closest('.d-none').length) {
                return;
            }
            if ($s.hasClass('select2-hidden-accessible')) {
                try {
                    $s.select2('destroy');
                } catch (ignore) {}
            }
            var ph = $s.data('placeholder') || @json(__('เลือกพนักงาน'));
            $s.select2({
                width: '100%',
                placeholder: ph,
                allowClear: true,
                dropdownParent: $dropdownParent && $dropdownParent.length
                    ? $dropdownParent
                    : reserveRequesterDropdownParent($s),
            });
        });
    };

    $(function () {
        if (!$('select.reserve-requester-select').length) {
            return;
        }
        if ($('#withdraw-money-create-form').length) {
            return;
        }
        initReserveRequesterSelect2();
    });
})();
</script>
@endpush
@endonce
