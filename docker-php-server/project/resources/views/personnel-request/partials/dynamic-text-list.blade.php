@php
    /** @var string $fieldName */
    /** @var array<int, string> $rows */
    $rows = array_values($rows ?? []);
@endphp
<div class="col-12 mb-3" data-dynamic-list="{{ $fieldName }}">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
        <button type="button" class="btn btn-sm btn-outline-primary" data-add-row>
            {{ __('personnel request dynamic add line') }}
        </button>
    </div>
    <div data-dynamic-rows>
        @foreach ($rows as $idx => $text)
            <div class="js-dynamic-list-row mb-2 d-flex gap-2 align-items-start">
                <textarea
                    name="{{ $fieldName }}[]"
                    class="form-control @error($fieldName . '.' . $idx) is-invalid @enderror"
                    rows="2"
                >{{ $text }}</textarea>
                <button
                    type="button"
                    class="btn btn-outline-danger btn-sm flex-shrink-0"
                    data-remove-row
                    title="{{ __('personnel request dynamic remove line') }}"
                >×</button>
            </div>
        @endforeach
    </div>
    @if ($errors->has($fieldName) || $errors->has($fieldName . '.*'))
        <span class="invalid-feedback d-block">{{ $errors->first($fieldName) ?: $errors->first($fieldName . '.*') }}</span>
    @endif
</div>

@once
    @push('script-page')
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                document.querySelectorAll('[data-dynamic-list]').forEach(function(container) {
                    var field = container.getAttribute('data-dynamic-list');
                    var list = container.querySelector('[data-dynamic-rows]');
                    var addBtn = container.querySelector('[data-add-row]');
                    if (!list || !addBtn) {
                        return;
                    }

                    function bindRow(row) {
                        var rm = row.querySelector('[data-remove-row]');
                        if (rm) {
                            rm.addEventListener('click', function() {
                                row.remove();
                            });
                        }
                    }

                    list.querySelectorAll('.js-dynamic-list-row').forEach(bindRow);

                    addBtn.addEventListener('click', function() {
                        var ta = document.createElement('textarea');
                        ta.name = field + '[]';
                        ta.rows = 2;
                        ta.className = 'form-control';
                        var rm = document.createElement('button');
                        rm.type = 'button';
                        rm.className = 'btn btn-outline-danger btn-sm flex-shrink-0';
                        rm.setAttribute('data-remove-row', '');
                        rm.setAttribute('title', @json(__('personnel request dynamic remove line')));
                        rm.textContent = '\u00d7';
                        var wrap = document.createElement('div');
                        wrap.className = 'js-dynamic-list-row mb-2 d-flex gap-2 align-items-start';
                        wrap.appendChild(ta);
                        wrap.appendChild(rm);
                        list.appendChild(wrap);
                        bindRow(wrap);
                    });
                });
            });
        </script>
    @endpush
@endonce
