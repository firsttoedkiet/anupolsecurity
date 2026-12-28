<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\AuditableChanges;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;

class Guard extends Model
{
    use HasFactory, AuditableChanges, Voidable;

    protected $fillable = [
        'user_id',
        'job_application_id',
        'guard_id',
        'guard_type',
        'language',
        'join_date',
        'gender',
        'dob',
        'height',
        'weight',
        'city',
        'state',
        'country',
        'zip_code',
        'address',
        'document',
        'other_documents',
        'availability',
        'notes',
        'parent_id',
        'pay_per_hour',
        'ot_pay_per_day',
        'bank_name',
        'bank_account_number',
        'bank_account_holder',
        'tax_id',
        'deduct_social_security',
        'deduct_withholding_tax',
        'name_prefix',
        'first_name',
        'middle_name',
        'last_name',
        'address_no',
        'address_moo',
        'address_soi',
        'address_road',
        'subdistrict',
        'district',
        'province',
    ];

    use \App\Models\Concerns\LenientEncryptedAttributes;

    protected array $lenientEncrypted = ['tax_id'];

    protected $casts = [
        'other_documents' => 'array',
        'tax_id' => 'encrypted',
    ];

    public static $gender = [
        'Male' => 'Male',
        'Female' => 'Female',
    ];

    public static $namePrefixes = [
        'นาย' => 'นาย',
        'นาง' => 'นาง',
        'นางสาว' => 'นางสาว',
        'ด.ช.' => 'ด.ช.',
        'ด.ญ.' => 'ด.ญ.',
        'Mr.' => 'Mr.',
        'Mrs.' => 'Mrs.',
        'Miss' => 'Miss',
    ];

    public static function getNamePrefixesForForm(): array
    {
        return ['' => '-- ' . __('Select') . ' --'] + self::$namePrefixes;
    }

    public static $trainingStatus = [
        'complete' => 'Complete',
        'incomplete' => 'Incomplete',
        'running' => 'Running',
    ];
   public static $days = [
       'Monday'=>'Monday',
       'Tuesday'=>'Tuesday',
       'Wednesday'=>'Wednesday',
       'Thursday'=>'Thursday',
       'Friday'=>'Friday',
       'Saturday'=>'Saturday',
       'Sunday'=>'Sunday',
   ];

    public function types()
    {
        return $this->hasOne('App\Models\GuardType','id','guard_type');
    }

    public function jobApplication()
    {
        return $this->belongsTo(JobApplication::class, 'job_application_id');
    }

    public function availabilities()
    {
        return !empty($this->availability)?json_decode($this->availability,true):[];
    }

    public function users()
    {
        return $this->hasOne('App\Models\User','id','user_id');
    }

    /**
     * Build full name from name parts or return empty
     */
    public function getFullNameAttribute(): string
    {
        $parts = array_filter([
            $this->name_prefix,
            $this->first_name,
            $this->middle_name,
            $this->last_name,
        ]);
        return implode(' ', $parts) ?: '';
    }

    /**
     * Build full address from Thai address parts
     */
    public function getFullAddressDetailAttribute(): string
    {
        $parts = array_filter([
            $this->address_no ? __('House No.') . ' ' . $this->address_no : null,
            $this->address_moo ? __('Moo') . ' ' . $this->address_moo : null,
            $this->address_soi,
            $this->address_road,
            $this->subdistrict,
            $this->district,
            $this->province,
            $this->zip_code,
        ]);
        return implode(' ', $parts) ?: '';
    }

    /**
     * Get display name: from name parts or fallback to User name
     */
    public function getDisplayNameAttribute(): string
    {
        $full = $this->full_name;
        if ($full !== '') {
            return $full;
        }
        return $this->users?->name ?? '';
    }

}
