@extends('layouts.billing-pdf', [
    'document' => $invoice,
    'documentTitle' => 'ใบวางบิล / ใบแจ้งหนี้ / INVOICE',
    'documentNo' => $invoice->ref_no ?? invoiceNewPrefix() . $invoice->invoice_prefix_id,
    'documentDate' => $invoice->invoice_date,
])

@section('footer')
    <div><strong>กำหนดชำระเงินภายใน</strong> ............/............/............</div>
@endsection
