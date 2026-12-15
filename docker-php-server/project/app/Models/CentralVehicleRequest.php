<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CentralVehicleRequest extends Model
{
    protected $fillable = [
        'document_no',
        'request_date',
        'address_to',
        'address_via',
        'requester_name',
        'requester_position',
        'destination',
        'trip_purpose',
        'passenger_count',
        'depart_date',
        'depart_time',
        'depart_odometer_km',
        'return_date',
        'return_time',
        'return_odometer_km',
        'signer_requester_name',
        'signer_requester_signature',
        'signer_requester_date',
        'signer_driver_name',
        'signer_driver_position',
        'signer_driver_signature',
        'signer_driver_date',
        'signer_supervisor_name',
        'signer_supervisor_position',
        'signer_supervisor_signature',
        'signer_supervisor_date',
        'signer_md_name',
        'signer_md_position',
        'signer_md_company_line',
        'signer_md_signature',
        'signer_md_date',
        'remarks',
        'parent_id',
        'created_by',
    ];

    protected $casts = [
        'request_date' => 'date',
        'depart_date' => 'date',
        'return_date' => 'date',
        'signer_requester_date' => 'date',
        'signer_driver_date' => 'date',
        'signer_supervisor_date' => 'date',
        'signer_md_date' => 'date',
        'passenger_count' => 'integer',
        'depart_odometer_km' => 'float',
        'return_odometer_km' => 'float',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function generateDocumentNo(int $parentId): string
    {
        $count = static::where('parent_id', $parentId)->count();
        $next = $count + 1;
        $year = (int) date('Y') + 543;

        return 'CVR-' . $year . '-' . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }

    public static function documentDateThaiLong(?Carbon $date): string
    {
        if ($date === null) {
            return '';
        }
        $months = [
            1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
            5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
            9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม',
        ];
        $m = $months[$date->month] ?? '';

        return $date->day . ' เดือน ' . $m . ' พ.ศ. ' . ($date->year + 543);
    }
}
