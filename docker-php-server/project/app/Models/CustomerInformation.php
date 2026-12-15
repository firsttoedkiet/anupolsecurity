<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerInformation extends Model
{
    /** @inheritdoc */
    protected $table = 'customer_informations';

    /** @inheritdoc */
    protected $fillable = [
        'parent_id',
        'agency_name',
        'site_type_village',
        'site_type_highrise',
        'site_type_factory',
        'site_type_condo',
        'site_type_other',
        'site_type_other_text',
        'address',
        'employer_representative_name',
        'contact_number',
        'manpower_payload',
        'special_positions_payload',
        'equipment_payload',
        'agency_map_filename',
        'surveyed_by',
        'surveyed_date',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'site_type_village' => 'boolean',
        'site_type_highrise' => 'boolean',
        'site_type_factory' => 'boolean',
        'site_type_condo' => 'boolean',
        'site_type_other' => 'boolean',
        'manpower_payload' => 'array',
        'special_positions_payload' => 'array',
        'equipment_payload' => 'array',
        'surveyed_date' => 'date',
    ];
}
