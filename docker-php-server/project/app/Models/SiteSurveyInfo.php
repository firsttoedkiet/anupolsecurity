<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSurveyInfo extends Model
{
    public const STATUS_REQUESTED = 'requested';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_RETURNED = 'returned';

    protected $fillable = [
        'survey_no',
        'parent_id',
        'client_id',
        'client_location_id',
        'website_quote_request_id',
        'quotation_id',
        'status',
        'requested_by',
        'assigned_to',
        'appointment_at',
        'guard_headcount',
        'shift_info',
        'equipment_notes',
        'survey_result_notes',
        'surveyed_at',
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
        'appointment_at' => 'datetime',
        'surveyed_at' => 'datetime',
        'guard_headcount' => 'integer',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function clientLocation()
    {
        return $this->belongsTo(ClientLocation::class, 'client_location_id');
    }

    public function quotation()
    {
        return $this->belongsTo(Quotation::class, 'quotation_id');
    }

    public function lead()
    {
        return $this->belongsTo(WebsiteQuoteRequest::class, 'website_quote_request_id');
    }
}
