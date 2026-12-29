<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WebsiteQuoteRequest extends Model
{
    protected $table = 'website_quote_requests';

    public const STATUS_NEW = 'new';
    public const STATUS_CONTACTED = 'contacted';
    public const STATUS_QUOTED = 'quoted';
    public const STATUS_NEGOTIATING = 'negotiating';
    public const STATUS_WON = 'won';
    public const STATUS_LOST = 'lost';

    public const LEAD_CHANNELS = [
        'website' => 'Website',
        'phone' => 'Phone',
        'line' => 'LINE',
        'facebook' => 'Facebook',
        'referral' => 'Referral',
        'walk_in' => 'Walk-in',
        'email' => 'Email',
        'other' => 'Other',
    ];

    public const STATUSES = [
        self::STATUS_NEW => 'New',
        self::STATUS_CONTACTED => 'Contacted',
        self::STATUS_QUOTED => 'Quoted',
        self::STATUS_NEGOTIATING => 'Negotiating',
        self::STATUS_WON => 'Won',
        self::STATUS_LOST => 'Lost',
    ];

    public const DEAL_STAGES = [
        'lead' => 'Lead',
        'survey' => 'Site Survey',
        'quotation' => 'Quotation Sent',
        'negotiation' => 'Negotiation',
        'signed' => 'Signed / Closed Won',
        'lost' => 'Closed Lost',
    ];

    /**
     * @deprecated SYS-17.5 — ใช้ \App\Support\PlaceTypeCatalog::options() (รายการกลางที่ tenant แก้ได้)
     *             คงไว้เป็นค่าเริ่มต้นเดิมสำหรับโค้ดเก่าเท่านั้น
     */
    public const PLACE_TYPES = [
        'หมู่บ้าน' => 'หมู่บ้าน',
        'อาคารสูง' => 'อาคารสูง',
        'โรงงาน' => 'โรงงาน',
        'คอนโด,แมนชั่น' => 'คอนโด,แมนชั่น',
        'อื่นๆ' => 'อื่นๆ',
    ];

    protected $fillable = [
        'subject',
        'name',
        'company_name',
        'phone',
        'place_type',
        'message',
        'ip_address',
        'lead_channel',
        'status',
        'deal_stage',
        'assigned_to',
        'assigned_role_id',
        'follow_up_date',
        'last_contacted_at',
        'visit_date',
        'lost_reason',
        'converted_client_id',
        'converted_quotation_id',
        'response_note',
    ];

    protected $casts = [
        'follow_up_date' => 'date',
        'last_contacted_at' => 'datetime',
        'visit_date' => 'date',
        'assigned_to' => 'integer',
        'assigned_role_id' => 'integer',
        'converted_client_id' => 'integer',
        'converted_quotation_id' => 'integer',
    ];

    public function followUpLogs(): HasMany
    {
        return $this->hasMany(LeadFollowUpLog::class, 'website_quote_request_id')
            ->orderByDesc('contacted_at')
            ->orderByDesc('id');
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function convertedClient(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'converted_client_id');
    }

    public function convertedQuotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class, 'converted_quotation_id');
    }
}
