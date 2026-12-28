<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PermanentEmployeeRegister extends Model
{
    public const SOURCE_ALL = 'all';

    public const SOURCE_ZONE = 'zone';

    public const SOURCE_CLIENT = 'client';

    /**
     * @return list<string>
     */
    public static function allowedSources(): array
    {
        return [
            self::SOURCE_ALL,
            self::SOURCE_ZONE,
            self::SOURCE_CLIENT,
        ];
    }

    protected $fillable = [
        'parent_id',
        'source_type',
        'parameter_zone_id',
        'client_user_id',
        'date_joined',
        'employee_code',
        'full_name',
        'domicile',
        'national_id',
        'position_department',
        'work_unit',
        'phone',
        'date_left',
    ];

    use \App\Models\Concerns\LenientEncryptedAttributes;

    protected array $lenientEncrypted = ['national_id'];

    protected $casts = [
        'date_joined' => 'date',
        'date_left' => 'date',
        'national_id' => 'encrypted',
    ];

    public function parameterZone(): BelongsTo
    {
        return $this->belongsTo(ParameterZone::class, 'parameter_zone_id');
    }

    public function clientUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_user_id');
    }

    public function displaySourceLabel(): string
    {
        if ($this->source_type === null || $this->source_type === '') {
            return '—';
        }

        return match ($this->source_type) {
            self::SOURCE_ZONE => $this->parameterZone
                ? __('permanent employee register short zone', ['name' => $this->parameterZone->name])
                : __('permanent employee register source zone'),
            self::SOURCE_CLIENT => $this->clientUser
                ? __('permanent employee register short client', ['name' => $this->clientUser->name])
                : __('permanent employee register source client'),
            default => __('permanent employee register short all'),
        };
    }

    public function resolvePrintHeadingForRecord(): string
    {
        $src = $this->source_type === null || $this->source_type === '' ? self::SOURCE_ALL : $this->source_type;

        if ($src === self::SOURCE_ZONE && $this->parameter_zone_id) {
            $this->loadMissing('parameterZone');
            $name = $this->parameterZone?->name ?? '';

            return __('permanent employee register print heading zone', ['name' => $name]);
        }

        if ($src === self::SOURCE_CLIENT && $this->client_user_id) {
            $this->loadMissing('clientUser');
            $name = $this->clientUser?->name ?? '';

            return __('permanent employee register print heading client', ['name' => $name]);
        }

        return __('permanent employee register print heading all');
    }
}
