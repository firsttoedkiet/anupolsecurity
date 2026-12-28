@php
    $selectName = $name ?? 'user_id';
    $selectId = $id ?? ('employee-select-' . preg_replace('/[^a-zA-Z0-9_-]/', '-', $selectName));
    $selectPlaceholder = $placeholder ?? __('-- เลือกพนักงาน --');
    $selectSelected = isset($selected) ? (string) $selected : '';
    $selectRequired = !empty($required);
    $sortedUsers = is_array($users ?? null) ? $users : (isset($users) && method_exists($users, 'toArray') ? $users->toArray() : []);
    asort($sortedUsers, SORT_NATURAL | SORT_FLAG_CASE);
@endphp

<select
    name="{{ $selectName }}"
    id="{{ $selectId }}"
    class="form-control form-select basic-select"
    data-employee-select-input
    @if($selectRequired) required @endif
>
    <option value="">{{ $selectPlaceholder }}</option>
    @foreach($sortedUsers as $userId => $userName)
        <option
            value="{{ $userId }}"
            @if((string) $userId === $selectSelected) selected @endif
        >{{ $userName }}</option>
    @endforeach
</select>

@once
    <script>
        (function () {
            function initEmployeeSelect2() {
                if (typeof select2 === 'function') {
                    select2();
                }
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initEmployeeSelect2);
            } else {
                initEmployeeSelect2();
            }
        })();
    </script>
@endonce
