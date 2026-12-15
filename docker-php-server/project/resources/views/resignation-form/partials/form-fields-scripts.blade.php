@once
@push('script-page')
<script>
$(function () {
    var $sel = $('#js-resignation-employee-user');
    if (!$sel.length) {
        return;
    }
    var baseUrl = @json(url('resignation-form/lookup-employee'));

    function applyPayload(data) {
        $('select[name="title_prefix"]').val(data.title_prefix);
        $('input[name="full_name"]').val(data.full_name);
        $('input[name="employee_code"]').val(data.employee_code);
        $('input[name="position"]').val(data.position);
        $('input[name="phone"]').val(data.phone);
        $('input[name="department"]').val(data.department);
    }

    function clearFields() {
        $('select[name="title_prefix"]').val('mr');
        $('input[name="full_name"]').val('');
        $('input[name="employee_code"]').val('');
        $('input[name="position"]').val('');
        $('input[name="phone"]').val('');
        $('input[name="department"]').val('');
    }

    $sel.on('change', function () {
        var id = $(this).val();
        if (!id) {
            clearFields();
            return;
        }
        $.ajax({
            url: baseUrl + '/' + encodeURIComponent(id),
            method: 'GET',
            dataType: 'json'
        }).done(function (res) {
            applyPayload(res);
        });
    });
});
</script>
@endpush
@endonce
