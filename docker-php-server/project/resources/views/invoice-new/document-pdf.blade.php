@extends('layouts.billing-pdf', [
    'document' => $invoice,
    'documentTitle' => 'ใบวางบิล / ใบแจ้งหนี้ / INVOICE',
    'documentNo' => $invoice->ref_no ?? invoiceNewPrefix() . $invoice->invoice_prefix_id,
    'documentDate' => $invoice->invoice_date,
])

@section('footer')
    <div><strong>กำหนดชำระเงินภายใน</strong> ............/............/............</div>
    <table>
        <tr>
            <td class="caption">ผู้รับนัดชำระเงิน</td>
            <td class="line">@include('partials.pdf-signature', ['path' => $invoice->sign_payment_appointment_receiver])</td>
        </tr>
    </table>
    <table style="margin-top: 6px;">
        <tr>
            <td class="caption">ผู้รับวางบิล</td>
            <td class="line">@include('partials.pdf-signature', ['path' => $invoice->sign_invoice_receiver])</td>
            <td class="caption" style="padding-left: 10px;">ผู้วางบิล</td>
            <td class="line">@include('partials.pdf-signature', ['path' => $invoice->sign_invoice_submitter])</td>
            <td class="caption" style="padding-left: 10px;">ผู้มีอำนาจลงนาม</td>
            <td class="line">@include('partials.pdf-signature', ['path' => $invoice->sign_authorized_signatory])</td>
        </tr>
        <tr>
            <td colspan="2"><strong>วันที่</strong> ........../........../..........</td>
            <td colspan="2" style="padding-left: 10px;"><strong>วันที่</strong> ........../........../..........</td>
            <td colspan="2"></td>
        </tr>
    </table>
@endsection
