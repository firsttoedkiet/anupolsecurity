<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsiteQuoteRequest extends Model
{
    protected $table = 'website_quote_requests';

    protected $fillable = [
        'subject',
        'name',
        'company_name',
        'phone',
        'place_type',
        'message',
        'ip_address',
    ];
}
