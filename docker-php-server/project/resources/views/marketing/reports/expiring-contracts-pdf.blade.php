<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ __('Expiring Contracts Report') }}</title>
    @include('marketing.partials.print-style', ['landscape' => true])
    <style>.print-doc { font-size: 13pt; } .print-table { table-layout: fixed; } .print-table td, .print-table th { padding: 2px 5px 4px; }</style>
</head>
<body class="print-doc">
    <h2 style="text-align: center; margin: 0 0 8px;">{{ __('Expiring Contracts Report') }}</h2>
    <p style="text-align: center; margin: 0 0 12px; font-size: 13pt;">
        {{ __('Contracts Expiring Within') }} {{ $days }} {{ __('days') }}
        ({{ $today->format('Y-m-d') }} &ndash; {{ $until->format('Y-m-d') }})
        | {{ __('Generated At') }}: {{ $generatedAt->format('Y-m-d H:i') }}
    </p>

    <table class="print-table">
        <thead>
            <tr>
                <th>{{ __('Contract No.') }}</th>
                <th style="width: 24%;">{{ __('Client') }}</th>
                <th>{{ __('Contact Person') }}</th>
                <th>{{ __('Start Date') }}</th>
                <th>{{ __('End Date') }}</th>
                <th>{{ __('Days Remaining') }}</th>
                <th>{{ __('Contract Value') }}</th>
                <th>{{ __('Status') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($contracts as $contract)
                <tr>
                    <td>{{ $contract->contract_no ?? ('#' . $contract->id) }}</td>
                    <td>{{ $contract->employer_company_name ?? '-' }}</td>
                    <td>{{ $contract->contact_person ?? '-' }} {{ $contract->contact_phone ? '(' . $contract->contact_phone . ')' : '' }}</td>
                    <td>{{ $contract->contract_start_date ?? '-' }}</td>
                    <td>{{ $contract->contract_end_date ?? '-' }}</td>
                    <td class="num-right">{{ $contract->days_remaining }}</td>
                    <td class="num-right">{{ number_format((float) ($contract->total_amount ?? 0), 2) }}</td>
                    <td>{{ $contract->status ? __(ucfirst($contract->status)) : '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
