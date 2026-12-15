<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSurveyInfo extends Model
{
    protected $fillable = [
        'parent_id',
        'establishment_name',
        'survey_date',
        'location',
        'employer_representative',
        'representative_phone',
        'contact_person',
        'contact_phone',
        'establishment_type',
        'area_size',
        'building_percentage_info',
        'entrance_exit_info',
        'restricted_areas',
        'fence_wall_details',
        'building_count',
        'energy_source',
        'resident_employee_count',
        'security_guard_count',
        'property_loss_history',
        'internal_construction_status',
        'external_connection_details',
        'local_influence_impact',
        'establishment_policy',
        'barrier_use',
        'lighting',
        'communication',
        'alarm_system',
        'training_focus',
        'person_vehicle_control',
        'inspection_measures',
        'record_keeping',
        'vulnerable_points',
        'location_map_path',
        'surveyor_name',
        'surveyor_signature_image',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'survey_date' => 'date',
    ];
}
