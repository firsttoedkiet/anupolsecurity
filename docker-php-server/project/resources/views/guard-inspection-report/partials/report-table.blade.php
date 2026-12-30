@php
    $rows = $report->rows ?? collect();
    $minRows = 15;
    $pad = max(0, $minRows - $rows->count());
@endphp
<div class="gir-table-wrap">
    <div class="table-responsive">
    <table class="report-table">
        <colgroup>
            <col style="width:9%">
            <col style="width:5%">
            <col style="width:5%">
            <col style="width:14%">
            <col style="width:9%">
            <col style="width:9%">
            <col style="width:9%">
            <col style="width:9%">
            <col style="width:13%">
            <col style="width:8%">
        </colgroup>
        <thead>
            <tr>
                <th rowspan="2">{{ __('หน่วยงาน') }}</th>
                <th colspan="2">{{ __('การปฏิบัติ') }}</th>
                <th rowspan="2">{{ __('รายชื่อ รปภ') }}</th>
                <th colspan="4">{{ __('รายการตรวจ') }}</th>
                <th rowspan="2">{{ __('ลงชื่อ รปภ') }}</th>
                <th rowspan="2">{{ __('แนบไฟล์') }}</th>
            </tr>
            <tr>
                <th>{{ __('เวลาเข้า') }}</th>
                <th>{{ __('เวลาออก') }}</th>
                <th>{{ __('ทรงผม/หนวด') }}</th>
                <th>{{ __('เครื่องแบบ/อุปกรณ์') }}</th>
                <th>{{ __('อุปกรณ์ประจำหน่วย') }}</th>
                <th>{{ __('หน้าที่ปฏิบัติงาน') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td>{{ $row->unit_name ?? '' }}</td>
                    <td class="text-center">{{ $row->time_in ?? '' }}</td>
                    <td class="text-center">{{ $row->time_out ?? '' }}</td>
                    <td>{{ $row->guard_names ?? '' }}</td>
                    <td class="text-center">{{ $row->check_hair ?? '' }}</td>
                    <td class="text-center">{{ $row->check_uniform ?? '' }}</td>
                    <td class="text-center">{{ $row->check_unit_equipment ?? '' }}</td>
                    <td class="text-center">{{ $row->check_duties ?? '' }}</td>
                    <td>
                        @php
                            $sigNamesP = \App\Services\GuardInspectionReportSignatureService::splitGuardNames($row->guard_names ?? '');
                            $sigPathsP = is_array($row->guard_signature_paths) ? $row->guard_signature_paths : [];
                        @endphp
                        @forelse ($sigNamesP as $j => $gLabelP)
                            <div class="gir-signature-block">
                                <div>{{ $gLabelP }}</div>
                                @if (! empty($sigPathsP[$j]) && is_string($sigPathsP[$j]))
                                    <img src="{{ asset('storage/' . ltrim($sigPathsP[$j], '/')) }}" alt="">
                                @endif
                            </div>
                        @empty
                            {{ $row->guard_signature ?? '' }}
                        @endforelse
                    </td>
                    <td>
                        @if (! empty($row->attachment_path) && is_string($row->attachment_path))
                            <span class="gir-attach">{{ __('มีไฟล์') }}</span>
                        @endif
                    </td>
                </tr>
            @endforeach
            @for ($i = 0; $i < $pad; $i++)
                <tr class="empty-row">
                    @for ($c = 0; $c < 10; $c++)
                        <td>&nbsp;</td>
                    @endfor
                </tr>
            @endfor
        </tbody>
    </table>
    </div>
</div>
