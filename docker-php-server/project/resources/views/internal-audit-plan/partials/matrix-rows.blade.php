@foreach ($record->groups as $gi => $group)
    @php
        $rows = $group->rows;
        $rc = $rows->count();
        $first = true;
        $splitClass = $splitRowClass ?? 'iap-inner-split';
    @endphp
    <tbody class="iap-group-body">
        @foreach ($rows as $row)
            <tr class="{{ ! $loop->last ? $splitClass : '' }}">
                @if ($first)
                    <td rowspan="{{ $rc }}" class="text-center">{{ $gi + 1 }}</td>
                @endif
                <td class="{{ $deptCellClass ?? '' }}">{!! nl2br(e($row->department_area ?? '')) !!}</td>
                <td class="text-center">{{ $row->row_kind === \App\Models\InternalAuditPlanRow::KIND_PLAN ? __('iap_row_plan') : __('iap_row_exec') }}</td>
                @for ($m = 0; $m < 12; $m++)
                    @php
                        $on = ! empty(($row->months ?? [])[$m]);
                    @endphp
                    <td class="text-center">
                        @if ($row->row_kind === \App\Models\InternalAuditPlanRow::KIND_PLAN)
                            {!! $on ? '&#10003;' : '' !!}
                        @else
                            {{ $on ? 'x' : '' }}
                        @endif
                    </td>
                @endfor
                @if ($first)
                    <td rowspan="{{ $rc }}" class="{{ $remarkCellClass ?? '' }}">{!! nl2br(e($group->remarks ?? '')) !!}</td>
                @endif
            </tr>
            @php $first = false; @endphp
        @endforeach
    </tbody>
@endforeach
