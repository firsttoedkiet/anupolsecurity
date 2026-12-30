@php
    use App\Services\ManagementPlanService;

    $markExec = static fn (?bool $on): string => ($on ?? false) ? 'X' : '';

    $monthUi = [
        'jul' => __('mp_m_jul'),
        'aug' => __('mp_m_aug'),
        'sep' => __('mp_m_sep'),
        'oct' => __('mp_m_oct'),
        'nov' => __('mp_m_nov'),
        'dec' => __('mp_m_dec'),
    ];

    /** @var \Illuminate\Support\Collection|null $mpTimelineTasks */
    $mpTimelineTasks = $mpTimelineTasks ?? collect();
    $matrixTableClass = $matrixTableClass ?? 'mp-matrix';
@endphp
<div class="table-responsive">
<table class="{{ $matrixTableClass }}" style="width: 100%; border-collapse: collapse; text-align: center; border: 1px solid #000;">
    <thead>
        <tr>
            <th style="border: 1px solid #000; width: 4%; padding: 4px;">{{ __('mp_col_no') }}</th>
            <th style="border: 1px solid #000; width: 28%; padding: 4px;">{{ __('mp_col_action') }}</th>
            <th style="border: 1px solid #000; width: 10%; padding: 4px;">{{ __('mp_col_responsible') }}</th>
            <th style="border: 1px solid #000; width: 8%; padding: 4px;">{{ __('mp_col_budget') }}</th>
            <th style="border: 1px solid #000; width: 6%; padding: 4px;"></th>
            @foreach (ManagementPlanService::MONTH_KEYS as $mk)
                <th colspan="2" style="border: 1px solid #000; width: 7.33%; padding: 4px;">{{ $monthUi[$mk] }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @if ($mpTimelineTasks->isEmpty())
            <tr>
                <td colspan="17" class="text-center" style="border: 1px solid #000; padding: 4px;">{{ $mpTimelineEmpty ?? __('ไม่พบข้อมูล') }}</td>
            </tr>
        @else
            @foreach ($mpTimelineTasks as $task)
                @php $tl = ManagementPlanService::ensureTimelineStructure($task->timeline ?? null); @endphp
                <tr>
                    <td rowspan="2" style="border: 1px solid #000; padding: 4px; vertical-align: middle;">{{ $loop->iteration }}</td>
                    <td rowspan="2" class="mp-left mp-left-h" style="font-size: var(--mp-task-size, 11px); border: 1px solid #000; padding: 4px; text-align: left !important; vertical-align: middle;">{!! nl2br(e($task->action_methods ?? '')) !!}</td>
                    <td rowspan="2" class="text-center" style="border: 1px solid #000; padding: 4px; vertical-align: middle;">{{ $task->responsible_person }}</td>
                    <td rowspan="2" class="text-center" style="border: 1px solid #000; padding: 4px; vertical-align: middle;">{{ $task->budget }}</td>

                    <td style="border: 1px solid #000; padding: 4px; font-size: var(--mp-label-size, 10px);">{{ __('mp_timeline_plan') }}</td>
                    @foreach (ManagementPlanService::MONTH_KEYS as $m)
                        @foreach ([0, 1] as $h)
                            @php $isPlan = $tl[$m]['p'][$h] ?? false; @endphp
                            <td style="border: 1px solid #000; background-color: {{ $isPlan ? '#ffff00' : 'transparent' }} !important; padding: 4px;"></td>
                        @endforeach
                    @endforeach
                </tr>
                <tr>
                    <td style="border: 1px solid #000; padding: 4px; font-size: var(--mp-label-size, 10px);">{{ __('mp_timeline_actual') }}</td>
                    @foreach (ManagementPlanService::MONTH_KEYS as $m)
                        @foreach ([0, 1] as $h)
                            <td style="border: 1px solid #000; font-weight: bold; padding: 4px;">{{ $markExec($tl[$m]['e'][$h]) }}</td>
                        @endforeach
                    @endforeach
                </tr>
            @endforeach
        @endif
    </tbody>
</table>
</div>
