<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_prefix_id',
        'client_id',
        'invoice_date',
        'due_date',
        'notes',
        'parent_id'
    ];


    public function clients()
    {
        return $this->hasOne(User::class, 'id', 'client_id');
    }


    public function InvoiceItems()
    {
        return $this->hasMany(InvoiceItem::class, 'invoice_id', 'id');
    }


    public function payments()
    {
        return $this->hasMany(InvoicePayment::class, 'invoice_id', 'id');
    }

    public function InvoicePaymentData()
    {
        $total_amount = InvoiceItem::whereIn('invoice_id', [$this->id])->sum('amount');
        $paid_amount = InvoicePayment::whereIn('invoice_id', [$this->id])->sum('amount');
        $due_amount = $total_amount - $paid_amount;
        $status = '<span class="badge text-bg-info">'.__('Partial Paid').'</span>';
        $statusText = 'Partial Paid';
        if ($due_amount == 0) {
            $status = '<span class="badge text-bg-success">'.__('Paid').'</span>';
            $statusText = 'Paid';
        }
        if ($due_amount == $total_amount) {
            $status = '<span class="badge text-bg-danger">'.__('UnPaid').'</span>';
            $statusText = 'UnPaid';
        }

        $return = [];
        $return['total_amount'] = priceFormat(number_format($total_amount, 2));
        $return['total_amount1'] = priceFormat(number_format($total_amount, 2));
        $return['paid_amount'] = priceFormat(number_format($paid_amount, 2));
        $return['paid_amount1'] = priceFormat(number_format($paid_amount, 2));
        $return['due_amount'] = priceFormat(number_format($due_amount, 2));
        $return['due_amount1'] = number_format($due_amount, 2);
        $return['status'] = $status;
        $return['statusText'] = $statusText;
        return $return;
    }


    public static $paymentMethod = [
        'bank' => 'Bank',
        'cash' => 'Cash',
        'upi' => 'UPI',
        'cheque' => 'Cheque',
    ];

    public static $paymentMethodnew = [
        'bank' => 'Bank',
        'cash' => 'Cash',
        'upi' => 'UPI',
        'cheque' => 'Cheque',
        'Bank Transfer' => 'Bank Transfer',
        'Stripe' => 'Stripe',
        'Paypal' => 'Paypal',
        'Flutterwave' => 'Flutterwave',
        'Paystack' => 'Paystack'
    ];

    public static function statusChange($invoice_id, $status)
    {
        $invoice = Invoice::find($invoice_id);
        $invoice->status = $status;
        $invoice->save();
        return $invoice;
    }
}
