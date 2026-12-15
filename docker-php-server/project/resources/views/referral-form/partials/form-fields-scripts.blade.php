@once
@push('script-page')
<script>
$(function () {
    function referralFormSelect2DropdownParent($el) {
        var $p = $el.closest('form');
        if (!$p.length) {
            $p = $el.closest('.card-body');
        }
        return $p.length ? $p : $(document.body);
    }

    var $recipient = $('#referral_recipient_client_id');
    if ($.fn.select2 && $recipient.length) {
        if ($recipient.hasClass('select2-hidden-accessible')) {
            $recipient.select2('destroy');
        }
        var $parent = referralFormSelect2DropdownParent($recipient);
        $recipient.select2({
            width: '100%',
            placeholder: $recipient.data('placeholder') || @json(__('เลือก')),
            allowClear: false,
            dropdownParent: $parent,
        });
    }

    function stripReferralEmployeeSelect2FromClonedRow($row) {
        $row.find('select.js-referral-employee-user-select').each(function () {
            var $s = $(this);
            if ($s.hasClass('select2-hidden-accessible')) {
                try {
                    $s.select2('destroy');
                } catch (ignore) {}
            }
            $s.next('.select2-container').remove();
            $s.removeClass('select2-hidden-accessible');
            $s.removeAttr('data-select2-id');
        });
    }

    function destroyReferralEmployeeSelect2InRow($row) {
        $row.find('select.js-referral-employee-user-select').each(function () {
            var $s = $(this);
            if ($s.hasClass('select2-hidden-accessible')) {
                try {
                    $s.select2('destroy');
                } catch (ignore) {}
            }
        });
    }

    function initReferralEmployeeSelect2($root) {
        if (!$.fn.select2 || !$root || !$root.length) {
            return;
        }
        var $dp = referralFormSelect2DropdownParent($('#js-referral-employee-rows'));
        $root.find('select.js-referral-employee-user-select').each(function () {
            var $s = $(this);
            if ($s.hasClass('select2-hidden-accessible')) {
                $s.select2('destroy');
            }
            $s.select2({
                width: '100%',
                placeholder: @json(__('Select')),
                allowClear: true,
                dropdownParent: $dp,
            });
        });
    }

    var referralEmployeeLookupBase = @json(url('referral-form/lookup-employee'));

    function fillReferralEmployeeRow($row, data) {
        $row.find('input[name$="[full_name]"]').val(data.full_name || '');
        $row.find('input[name$="[position]"]').val(data.position || '');
        $row.find('input[name$="[phone]"]').val(data.phone || '');
    }

    function clearReferralEmployeeRowFromLookup($row) {
        $row.find('input[name$="[full_name]"]').val('');
        $row.find('input[name$="[position]"]').val('');
        $row.find('input[name$="[phone]"]').val('');
    }

    $(document).on('change', '.js-referral-employee-user-select', function () {
        var $row = $(this).closest('tr');
        var id = $(this).val();
        if (!id) {
            clearReferralEmployeeRowFromLookup($row);
            return;
        }
        $.ajax({
            url: referralEmployeeLookupBase + '/' + encodeURIComponent(id),
            method: 'GET',
            dataType: 'json'
        }).done(function (res) {
            fillReferralEmployeeRow($row, res);
        });
    });

    function stripReferralContactSelect2FromClonedRow($row) {
        $row.find('select.js-referral-contact-user-select').each(function () {
            var $s = $(this);
            if ($s.hasClass('select2-hidden-accessible')) {
                try {
                    $s.select2('destroy');
                } catch (ignore) {}
            }
            $s.next('.select2-container').remove();
            $s.removeClass('select2-hidden-accessible');
            $s.removeAttr('data-select2-id');
        });
    }

    function destroyReferralContactSelect2InRow($row) {
        $row.find('select.js-referral-contact-user-select').each(function () {
            var $s = $(this);
            if ($s.hasClass('select2-hidden-accessible')) {
                try {
                    $s.select2('destroy');
                } catch (ignore) {}
            }
        });
    }

    function initReferralContactSelect2($root) {
        if (!$.fn.select2 || !$root || !$root.length) {
            return;
        }
        var $dp = referralFormSelect2DropdownParent($('#js-referral-contact-rows'));
        $root.find('select.js-referral-contact-user-select').each(function () {
            var $s = $(this);
            if ($s.hasClass('select2-hidden-accessible')) {
                $s.select2('destroy');
            }
            $s.select2({
                width: '100%',
                placeholder: @json(__('Select')),
                allowClear: true,
                dropdownParent: $dp,
            });
        });
    }

    var referralContactLookupBase = @json(url('referral-form/lookup-contact-user'));

    function fillReferralContactRowFromLookup($row, data) {
        $row.find('input[name$="[contact_name]"]').val(data.contact_name || '');
        $row.find('input[name$="[contact_phone]"]').val(data.contact_phone || '');
    }

    function clearReferralContactRowFromLookup($row) {
        $row.find('input[name$="[contact_name]"]').val('');
        $row.find('input[name$="[contact_phone]"]').val('');
    }

    $(document).on('change', '.js-referral-contact-user-select', function () {
        var $row = $(this).closest('tr');
        var id = $(this).val();
        if (!id) {
            clearReferralContactRowFromLookup($row);
            return;
        }
        $.ajax({
            url: referralContactLookupBase + '/' + encodeURIComponent(id),
            method: 'GET',
            dataType: 'json'
        }).done(function (res) {
            fillReferralContactRowFromLookup($row, res);
        });
    });

    function reindexReferralRows() {
        $('#js-referral-employee-rows tr').each(function (i) {
            $(this).find('.js-referral-line-no').text(i + 1);
            $(this).find('[name^="employees["]').each(function () {
                var name = $(this).attr('name');
                if (name) {
                    $(this).attr('name', name.replace(/employees\[\d+]/, 'employees[' + i + ']'));
                }
            });
        });
        var n = $('#js-referral-employee-rows tr').length;
        $('#js-referral-employee-rows .js-referral-remove-row').css('visibility', n > 1 ? 'visible' : 'hidden');
    }

    function reindexReferralAttachmentRows() {
        $('#js-referral-attachment-rows tr').each(function (i) {
            $(this).find('.js-referral-attach-line-no').text(i + 1);
            $(this).find('[name^="attachments["]').each(function () {
                var name = $(this).attr('name');
                if (name) {
                    $(this).attr('name', name.replace(/attachments\[\d+]/, 'attachments[' + i + ']'));
                }
            });
        });
        var na = $('#js-referral-attachment-rows tr').length;
        $('#js-referral-attachment-rows .js-referral-remove-attachment-row').css('visibility', na > 1 ? 'visible' : 'hidden');
    }

    function reindexReferralContactRows() {
        $('#js-referral-contact-rows tr').each(function (i) {
            $(this).find('.js-referral-contact-line-no').text(i + 1);
            $(this).find('[name^="contacts["]').each(function () {
                var name = $(this).attr('name');
                if (name) {
                    $(this).attr('name', name.replace(/contacts\[\d+]/, 'contacts[' + i + ']'));
                }
            });
        });
        var nc = $('#js-referral-contact-rows tr').length;
        $('#js-referral-contact-rows .js-referral-remove-contact-row').css('visibility', nc > 1 ? 'visible' : 'hidden');
    }

    $('#js-referral-add-row').on('click', function () {
        var $tbody = $('#js-referral-employee-rows');
        var $first = $tbody.find('tr:first');
        var $clone = $first.clone();
        stripReferralEmployeeSelect2FromClonedRow($clone);
        $clone.find('input').val('');
        $clone.find('select').val('');
        $tbody.append($clone);
        reindexReferralRows();
        initReferralEmployeeSelect2($clone);
    });

    $(document).on('click', '.js-referral-remove-row', function () {
        var $tbody = $('#js-referral-employee-rows');
        if ($tbody.find('tr').length < 2) {
            return;
        }
        var $tr = $(this).closest('tr');
        destroyReferralEmployeeSelect2InRow($tr);
        $tr.remove();
        reindexReferralRows();
    });

    $('#js-referral-add-attachment-row').on('click', function () {
        var $tbody = $('#js-referral-attachment-rows');
        var $first = $tbody.find('tr:first');
        var $clone = $first.clone();
        $clone.find('input[type=text]').val('');
        $tbody.append($clone);
        reindexReferralAttachmentRows();
    });

    $(document).on('click', '.js-referral-remove-attachment-row', function () {
        var $tbody = $('#js-referral-attachment-rows');
        if ($tbody.find('tr').length < 2) {
            return;
        }
        $(this).closest('tr').remove();
        reindexReferralAttachmentRows();
    });

    $('#js-referral-add-contact-row').on('click', function () {
        var $tbody = $('#js-referral-contact-rows');
        var $first = $tbody.find('tr:first');
        var $clone = $first.clone();
        stripReferralContactSelect2FromClonedRow($clone);
        $clone.find('input[type=text]').val('');
        $clone.find('select').val('');
        $tbody.append($clone);
        reindexReferralContactRows();
        initReferralContactSelect2($clone);
    });

    $(document).on('click', '.js-referral-remove-contact-row', function () {
        var $tbody = $('#js-referral-contact-rows');
        if ($tbody.find('tr').length < 2) {
            return;
        }
        var $tr = $(this).closest('tr');
        destroyReferralContactSelect2InRow($tr);
        $tr.remove();
        reindexReferralContactRows();
    });

    reindexReferralRows();
    reindexReferralAttachmentRows();
    reindexReferralContactRows();
    initReferralEmployeeSelect2($('#js-referral-employee-rows'));
    initReferralContactSelect2($('#js-referral-contact-rows'));
});
</script>
@endpush
@endonce
