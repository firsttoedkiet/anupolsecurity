<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PersonnelVerification extends Model
{
    protected $fillable = [
        'parent_id',
        'request_date',
        'full_name',
        'national_id',
        'date_of_birth',
        'age',
        'father_name',
        'mother_name',
        'current_address',
        'email',
        'phone',
        'purpose_objective',
        'requesting_agency',
        'criminal_record_status',
        'printed_name',
        'applicant_signature_image',
    ];

    /**
     * @var array<string, string>
     */
    use \App\Models\Concerns\LenientEncryptedAttributes;

    protected array $lenientEncrypted = ['national_id'];

    protected $casts = [
        'request_date' => 'date',
        'date_of_birth' => 'date',
        'national_id' => 'encrypted',
    ];
}
