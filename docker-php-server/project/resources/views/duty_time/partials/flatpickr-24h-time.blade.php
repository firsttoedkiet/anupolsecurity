@push('css-page')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
@endpush
@push('script-page')
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
    <script>
        (function() {
            function dutyTime24hOptions() {
                return {
                    enableTime: true,
                    noCalendar: true,
                    dateFormat: 'H:i',
                    time_24hr: true,
                    disableMobile: true,
                    minuteIncrement: 1,
                    allowInput: true
                };
            }

            function bindDutyTime24h($root) {
                $root.find('input.fp-duty-time').each(function() {
                    if (this._flatpickr) {
                        this._flatpickr.destroy();
                    }
                    flatpickr(this, dutyTime24hOptions());
                });
            }

            $(document).ready(function() {
                bindDutyTime24h($('.time_list_wrapper'));

                $('.time').on('click', '.time_clone', function() {
                    var $clone = $('.time_list_wrapper .time_list').first().clone();
                    $clone.find('input[type="hidden"]').remove();
                    $clone.find('select').val('');
                    $clone.find('input.fp-duty-time').val('');
                    $clone.find('input[type="text"]').not('.fp-duty-time').val('');

                    $('.time_list_wrapper').append($clone);
                    bindDutyTime24h($clone);
                });

                $('.time').on('click', '.time_list_remove', function() {
                    if ($('.time_list_wrapper .time_list').length > 1) {
                        var $row = $(this).closest('.time_list');
                        $row.find('input.fp-duty-time').each(function() {
                            if (this._flatpickr) {
                                this._flatpickr.destroy();
                            }
                        });
                        $row.remove();
                    }
                });
            });
        })();
    </script>
@endpush
