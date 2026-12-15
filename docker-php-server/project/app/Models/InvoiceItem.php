<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_id',
        'site_id',
        'description',
        'amount'
    ];


    public function SiteData()
    {
        return $this->hasOne(ClientLocation::class, 'id', 'site_id');
    }
}
