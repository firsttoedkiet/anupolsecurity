<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ __('Contract vs Billed vs Received Report') }}</title>
    @include('marketing.partials.print-style', ['landscape' => true])
    <style>.print-doc { font-size: 13pt; } .print-table { table-layout: fixed; } .print-table td, .print-table th { padding: 2px 5px 4px; }</style>
</head>
<body class="print-doc">
    <h2 style="text-align: center; margin: 0 0 8px;">{{ __('Contract vs Billed vs Received Report') }}</h2>
    <p style="text-align: center; margin: 0 0 12px; font-size: 13pt;">
        {{ __('Generated At') }}: {{ $generatedAt->format('Y-m-d H:i') }}
        @if (! empty($statusFilter))
            | {{ __('Contract Status') }}: {{ __(ucfirst($statusFilter)) }}
        @endif
    </p>

    <table class="print-table" style="margin-bottom: 12px;">
        <thead>
            <tr>
                <th>{{ __('Total Contract Value') }}</th>
                <th>{{ __('Total Billed') }}</th>
                <th>{{ __('Total Received') }}</th>
                <th>{{ __('Outstanding Balance') }}</th>
                <th>{{ __('Contracts') }}</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="num-right">{{ number_format((float) ($summary['contract_total'] ?? 0), 2) }}</td>
                <td class="num-right">{{ number_format((float) ($summary['billed_total'] ?? 0), 2) }}</td>
                <td class="num-right">{{ number_format((float) ($summary['received_total'] ?? 0), 2) }}</td>
                <td class="num-right">{{ number_format((float) ($summary['outstanding_total'] ?? 0), 2) }}</td>
                <td class="num-right">{{ (int) ($summary['contract_count'] ?? 0) }}</td>
            </tr>
        </tbody>
    </table>

    <table class="print-table">
        <thead>
            <tr>
                <th>{{ __('Contract No.') }}</th>
                <th style="width: 22%;">{{ __('Client') }}</th>
                <th style="width: 6%;">{{ __('Billing Day') }}</th>
                <th>{{ __('Contract Value') }}</th>
                <th>{{ __('Billed Amount') }}</th>
                <th>{{ __('Received Amount') }}</th>
                <th>{{ __('Outstanding') }}</th>
                <th style="width: 6%;">{{ __('Invoices') }}</th>
                <th style="width: 8%;">{{ __('Receipts') }}</th>
                <th>{{ __('Match Type') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td>{{ $row->contract_no ?? ('#' . $row->id) }}</td>
                    <td>{{ $row->employer_company_name ?? '-' }}</td>
                    <td style="text-align: center;">{{ $row->billing_day ?? '-' }}</td>
                    <td class="num-right">{{ number_format((float) $row->contract_total, 2) }}</td>
                    <td class="num-right">{{ number_format((float) $row->billed_total, 2) }}</td>
                    <td class="num-right">{{ number_format((float) $row->received_total, 2) }}</td>
                    <td class="num-right">{{ number_format((float) $row->outstanding_total, 2) }}</td>
                    <td class="num-right">{{ $row->invoice_count }}</td>
                    <td class="num-right">{{ $row->receipt_count }}</td>
                    <td>
                        @if ($row->invoice_count === 0)
                            {{ __('No Invoice') }}
                        @elseif ($row->used_fallback)
                            {{ __('Legacy Fallback') }}
                        @else
                            {{ __('Direct Link') }}
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
