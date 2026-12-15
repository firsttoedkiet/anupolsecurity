<div class="table-responsive">
    <table class="table table-hover table-bordered">
        <thead>
            <tr>
                <th>{{ __('วันที่') }}</th>
                <th>{{ __('กะ') }}</th>
                <th>{{ __('Guard Name') }}</th>
                <th>{{ __('Phone') }}</th>
                <th>{{ __('Client') }}</th>
                <th>{{ __('Location') }}</th>
                <th>{{ __('Duty / Shift') }}</th>
                <th>{{ __('เวลาเข้างาน') }}</th>
                <th>{{ __('เวลาเช็คอิน') }}</th>
                <th>{{ __('Check-out at') }}</th>
                <th>{{ __('Fine status') }}</th>
                <th>{{ __('Action') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td>{{ dateFormat($today) }}</td>
                    <td>
                        <span class="badge bg-secondary">{{ $row->shift_label ?? '-' }}</span>
                    </td>
                    <td>{{ $row->guard_name ?? '-' }}</td>
                    <td>
                        @if (!empty($row->guard_phone))
                            <a href="tel:{{ $row->guard_phone }}">{{ $row->guard_phone }}</a>
                        @else
                            -
                        @endif
                    </td>
                    <td>{{ $row->client_name ?? '-' }}</td>
                    <td>{{ $row->site_name ?? $row->location_name ?? '-' }}</td>
                    <td>{{ $row->duty_name ?? '-' }}</td>
                    <td>{{ $row->from_time ? \Carbon\Carbon::parse($row->from_time)->format('H:i') : '-' }}</td>
                    <td>{{ $row->start_time ? \Carbon\Carbon::parse($row->start_time)->format('H:i') : '-' }}</td>
                    <td>{{ $row->end_time ? \Carbon\Carbon::parse($row->end_time)->format('H:i') : '-' }}</td>
                    <td>
                        @php
                            $lateFine = (float) ($row->resolved_late_fine ?? 0);
                            $earlyFine = (float) ($row->resolved_early_checkout_fine ?? 0);
                        @endphp
                        @if ($lateFine > 0)
                            <span class="badge bg-danger" title="{{ __('Late fine deduction') }}">
                                {{ __('Late') }} ฿{{ number_format($lateFine, 0) }}
                            </span>
                        @endif
                        @if ($earlyFine > 0)
                            <span class="badge bg-warning text-dark {{ $lateFine > 0 ? 'ms-1' : '' }}" title="{{ __('Early checkout fine deduction') }}">
                                {{ __('Early checkout') }} ฿{{ number_format($earlyFine, 0) }}
                            </span>
                        @endif
                        @if ($lateFine <= 0 && $earlyFine <= 0)
                            <span class="text-muted">-</span>
                        @endif
                    </td>
                    <td>
                        @if (!empty($row->guard_phone))
                            <a class="btn btn-sm btn-outline-secondary" href="tel:{{ $row->guard_phone }}" title="{{ __('Call') }}">
                                <i class="ti ti-phone"></i>
                            </a>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>