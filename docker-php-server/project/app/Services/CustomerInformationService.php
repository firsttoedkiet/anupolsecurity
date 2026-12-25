<?php

namespace App\Services;

use App\Models\CustomerInformation;
use App\Repositories\CustomerInformationRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class CustomerInformationService
{
    public const STORAGE_DIR = 'upload/customer-information';

    /** @var list<string> */
    public const EQUIPMENT_SLUGS = [
        'walkie_talkie',
        'bicycle',
        'guard_clock',
        'spotlight',
        'undercar_mirror',
        'traffic_vest',
        'raincoat',
        'boots',
        'light_baton',
        'report_book',
    ];

    /** @var list<string> */
    protected const SITE_TYPE_KEYS = [
        'site_type_village',
        'site_type_highrise',
        'site_type_factory',
        'site_type_condo',
        'site_type_other',
    ];

    public function __construct(
        protected CustomerInformationRepository $repository,
    ) {
    }

    public function createForParent(int $parentId, array $input, ?UploadedFile $agencyMapUpload = null): CustomerInformation
    {
        $attrs = $this->validateAndNormalize($input, $agencyMapUpload);

        return $this->repository->create(array_merge($attrs, [
            'parent_id' => $parentId,
            'agency_map_filename' => $this->storeMapFile($agencyMapUpload),
        ]));
    }

    public function updateForParent(CustomerInformation $model, array $input, ?UploadedFile $agencyMapUpload = null, bool $removeMap = false): CustomerInformation
    {
        $attrs = $this->validateAndNormalize($input, $agencyMapUpload);

        if ($removeMap) {
            $this->deleteMapFileIfExists($model->agency_map_filename);
            $attrs['agency_map_filename'] = null;
        } elseif ($agencyMapUpload !== null) {
            $this->deleteMapFileIfExists($model->agency_map_filename);
            $attrs['agency_map_filename'] = $this->storeMapFile($agencyMapUpload);
        } else {
            unset($attrs['agency_map_filename']);
        }

        $this->repository->update($model, $attrs);

        return $model->fresh();
    }

    public function deleteForParent(CustomerInformation $model): void
    {
        $this->deleteMapFileIfExists($model->agency_map_filename);
        $this->repository->delete($model);
    }

    protected function deleteMapFileIfExists(?string $filename): void
    {
        if ($filename === null || $filename === '') {
            return;
        }
        Storage::disk('public')->delete(self::STORAGE_DIR . '/' . $filename);
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateAndNormalize(array $input, ?UploadedFile $agencyMapUpload): array
    {
        if ($agencyMapUpload !== null) {
            Validator::validate(
                ['agency_map' => $agencyMapUpload],
                ['agency_map' => ['required', 'image', 'max:' . fileMaxKb('upload')]],
            );
        }

        $input = $this->stripNonDataKeys($input);
        foreach (self::SITE_TYPE_KEYS as $k) {
            $input[$k] = self::truthy($input[$k] ?? false);
        }
        if (($input['surveyed_date'] ?? '') === '') {
            $input['surveyed_date'] = null;
        }

        Validator::validate($input, [
            'agency_name' => ['nullable', 'string', 'max:500'],
            'site_type_other_text' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:65000'],
            'employer_representative_name' => ['nullable', 'string', 'max:255'],
            'contact_number' => ['nullable', 'string', 'max:100'],
            'surveyed_by' => ['nullable', 'string', 'max:500'],
            'surveyed_date' => ['nullable', 'date'],
        ]);

        return [
            'agency_name' => $this->nullableSanitizedString($input['agency_name'] ?? null, 500),
            'site_type_village' => (bool) $input['site_type_village'],
            'site_type_highrise' => (bool) $input['site_type_highrise'],
            'site_type_factory' => (bool) $input['site_type_factory'],
            'site_type_condo' => (bool) $input['site_type_condo'],
            'site_type_other' => (bool) $input['site_type_other'],
            'site_type_other_text' => $this->nullableSanitizedString($input['site_type_other_text'] ?? null, 255),
            'address' => $this->nullableSanitizedMultiline($input['address'] ?? null, 65000),
            'employer_representative_name' => $this->nullableSanitizedString($input['employer_representative_name'] ?? null, 255),
            'contact_number' => $this->nullableSanitizedString($input['contact_number'] ?? null, 100),
            'manpower_payload' => $this->normalizeManpower(isset($input['manpower']) && is_array($input['manpower']) ? $input['manpower'] : []),
            'special_positions_payload' => $this->normalizeSpecial(isset($input['special_positions']) && is_array($input['special_positions']) ? $input['special_positions'] : []),
            'equipment_payload' => $this->normalizeEquipment(isset($input['equipment']) && is_array($input['equipment']) ? $input['equipment'] : []),
            'surveyed_by' => $this->nullableSanitizedString($input['surveyed_by'] ?? null, 500),
            'surveyed_date' => $input['surveyed_date'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $m
     * @return array<string, mixed>
     */
    protected function normalizeManpower(array $m): array
    {
        $sup = $this->rowArray($m, 'supervisor');
        $guard = $this->rowArray($m, 'guard');
        $total = $this->rowArray($m, 'grand_total');

        Validator::validate(
            array_merge($sup, $guard, $total),
            [
                'sup_day_time' => ['nullable', 'string', 'max:120'],
                'sup_day_qty' => ['nullable', 'string', 'max:32'],
                'sup_night_time' => ['nullable', 'string', 'max:120'],
                'sup_night_qty' => ['nullable', 'string', 'max:32'],
                'sup_price' => ['nullable', 'string', 'max:200'],
                'guard_day_time' => ['nullable', 'string', 'max:120'],
                'guard_day_qty' => ['nullable', 'string', 'max:32'],
                'guard_night_time' => ['nullable', 'string', 'max:120'],
                'guard_night_qty' => ['nullable', 'string', 'max:32'],
                'guard_price' => ['nullable', 'string', 'max:200'],
            ],
        );

        $companyText = $this->nullableSanitizedMultiline(isset($m['current_security_company']) ? (string) $m['current_security_company'] : null, 65000);

        $supDayQty = $this->sanitizeDigitsShort($sup['sup_day_qty'] ?? null);
        $supNightQty = $this->sanitizeDigitsShort($sup['sup_night_qty'] ?? null);
        $guardDayQty = $this->sanitizeDigitsShort($guard['guard_day_qty'] ?? null);
        $guardNightQty = $this->sanitizeDigitsShort($guard['guard_night_qty'] ?? null);

        $supLine = $this->sumTwoStoredQuantities($supDayQty, $supNightQty);
        $guardLine = $this->sumTwoStoredQuantities($guardDayQty, $guardNightQty);

        $supPrice = $this->sanitizeText(($sup['sup_price'] ?? '') ?: '', 200);
        $guardPrice = $this->sanitizeText(($guard['guard_price'] ?? '') ?: '', 200);

        return [
            'supervisor' => [
                'included' => self::truthy($sup['_included'] ?? false),
                'day_time' => $this->sanitizeText(($sup['sup_day_time'] ?? '') ?: '', 120),
                'day_quantity' => $supDayQty,
                'night_time' => $this->sanitizeText(($sup['sup_night_time'] ?? '') ?: '', 120),
                'night_quantity' => $supNightQty,
                'line_total' => $supLine,
                'current_price' => $supPrice,
            ],
            'guard' => [
                'included' => self::truthy($guard['_included'] ?? false),
                'day_time' => $this->sanitizeText(($guard['guard_day_time'] ?? '') ?: '', 120),
                'day_quantity' => $guardDayQty,
                'night_time' => $this->sanitizeText(($guard['guard_night_time'] ?? '') ?: '', 120),
                'night_quantity' => $guardNightQty,
                'line_total' => $guardLine,
                'current_price' => $guardPrice,
            ],
            'grand_total' => [
                'day_quantity' => $this->sumTwoStoredQuantities($supDayQty, $guardDayQty),
                'night_quantity' => $this->sumTwoStoredQuantities($supNightQty, $guardNightQty),
                'line_total' => $this->sumFourStoredQuantities($supDayQty, $supNightQty, $guardDayQty, $guardNightQty),
                'current_price' => $this->sumTwoMoneyAmountsForDisplay($supPrice, $guardPrice),
            ],
            'current_security_company' => $companyText !== null && $companyText !== '' ? $companyText : '',
        ];
    }

    /**
     * @param  array<string, mixed>  $m
     * @return array<string, mixed>
     */
    protected function rowArray(array $m, string $key): array
    {
        $row = isset($m[$key]) && is_array($m[$key]) ? $m[$key] : [];

        if ($key === 'supervisor') {
            return [
                '_included' => $row['included'] ?? false,
                'sup_day_time' => $row['day_time'] ?? '',
                'sup_day_qty' => $row['day_quantity'] ?? '',
                'sup_night_time' => $row['night_time'] ?? '',
                'sup_night_qty' => $row['night_quantity'] ?? '',
                'sup_line_total' => $row['line_total'] ?? '',
                'sup_price' => $row['current_price'] ?? '',
            ];
        }

        if ($key === 'guard') {
            return [
                '_included' => $row['included'] ?? false,
                'guard_day_time' => $row['day_time'] ?? '',
                'guard_day_qty' => $row['day_quantity'] ?? '',
                'guard_night_time' => $row['night_time'] ?? '',
                'guard_night_qty' => $row['night_quantity'] ?? '',
                'guard_line_total' => $row['line_total'] ?? '',
                'guard_price' => $row['current_price'] ?? '',
            ];
        }

        return [
            'tot_day_qty' => $row['day_quantity'] ?? '',
            'tot_night_qty' => $row['night_quantity'] ?? '',
            'tot_line_total' => $row['line_total'] ?? '',
            'tot_price' => $row['current_price'] ?? '',
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    protected function normalizeSpecial(array $input): array
    {
        Validator::validate($input, [
            'unit_manager' => ['nullable', 'string', 'max:32'],
            'pr' => ['nullable', 'string', 'max:32'],
            'coreman' => ['nullable', 'string', 'max:32'],
            'traffic' => ['nullable', 'string', 'max:32'],
            'card_booth' => ['nullable', 'string', 'max:32'],
            'other_label' => ['nullable', 'string', 'max:255'],
            'other_quantity' => ['nullable', 'string', 'max:32'],
        ]);

        return [
            'unit_manager' => $this->sanitizeDigitsShort($input['unit_manager'] ?? null),
            'pr' => $this->sanitizeDigitsShort($input['pr'] ?? null),
            'coreman' => $this->sanitizeDigitsShort($input['coreman'] ?? null),
            'traffic' => $this->sanitizeDigitsShort($input['traffic'] ?? null),
            'card_booth' => $this->sanitizeDigitsShort($input['card_booth'] ?? null),
            'other_label' => $this->nullableSanitizedString($input['other_label'] ?? null, 255),
            'other_quantity' => $this->sanitizeDigitsShort($input['other_quantity'] ?? null),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    protected function normalizeEquipment(array $input): array
    {
        $presetsInput = isset($input['presets']) && is_array($input['presets']) ? $input['presets'] : [];
        $outPresets = [];
        foreach (self::EQUIPMENT_SLUGS as $slug) {
            $row = isset($presetsInput[$slug]) && is_array($presetsInput[$slug]) ? $presetsInput[$slug] : [];
            Validator::validate($row, [
                'included' => ['sometimes'],
                'quantity' => ['nullable', 'string', 'max:32'],
            ]);
            $outPresets[$slug] = [
                'included' => self::truthy($row['included'] ?? false),
                'quantity' => $this->sanitizeText(($row['quantity'] ?? '') ?: '', 32),
            ];
        }

        $extrasRaw = isset($input['extras']) && is_array($input['extras']) ? array_values($input['extras']) : [];
        while (count($extrasRaw) < 3) {
            $extrasRaw[] = [];
        }
        $extrasRaw = array_slice($extrasRaw, 0, 3);

        $extrasOut = [];
        foreach ($extrasRaw as $row) {
            Validator::validate($row, [
                'label' => ['nullable', 'string', 'max:255'],
                'included' => ['sometimes'],
                'quantity' => ['nullable', 'string', 'max:32'],
            ]);
            $extrasOut[] = [
                'label' => $this->nullableSanitizedString($row['label'] ?? null, 255),
                'included' => self::truthy($row['included'] ?? false),
                'quantity' => $this->sanitizeText(($row['quantity'] ?? '') ?: '', 32),
            ];
        }

        return [
            'presets' => $outPresets,
            'extras' => $extrasOut,
        ];
    }

    protected function storeMapFile(?UploadedFile $file): ?string
    {
        if ($file === null) {
            return null;
        }
        $ext = $file->getClientOriginalExtension();
        $name = \Illuminate\Support\Str::uuid()->toString() . ($ext !== '' ? '.' . $ext : '');
        $file->storeAs(self::STORAGE_DIR, $name, 'public');

        return $name;
    }

    /**
     * @return array<string, mixed>
     */
    protected function stripNonDataKeys(array $input): array
    {
        unset($input['_token'], $input['_method'], $input['_previous_url']);

        return $input;
    }

    protected static function truthy(mixed $v): bool
    {
        return in_array($v, [true, 1, '1', 'on', 'yes', 'true'], true);
    }

    protected function nullableSanitizedString(?string $value, int $max): ?string
    {
        if ($value === null) {
            return null;
        }
        $t = mb_substr(trim(strip_tags($value)), 0, $max);

        return $t === '' ? null : $t;
    }

    protected function nullableSanitizedMultiline(?string $value, int $max): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $t = trim(strip_tags($value));
        $t = preg_replace("/\r\n|\r|\n/", "\n", $t) ?? '';
        $t = mb_substr($t, 0, $max);

        return $t === '' ? null : $t;
    }

    protected function sanitizeText(string $value, int $max): string
    {
        return mb_substr(trim(strip_tags($value)), 0, $max);
    }

    protected function sanitizeDigitsShort(mixed $v): string
    {
        if ($v === null || $v === '') {
            return '';
        }

        return $this->sanitizeText((string) $v, 32);
    }

    /** Sums qty fields by extracting all digits (aligns with client-side manpower auto-total). */
    /** @param  float|int  $sum */
    protected function formatMoneySumForDisplay(float $sum, bool $allSourcesBlank): string
    {
        if ($allSourcesBlank && abs($sum) < 1e-9) {
            return '';
        }
        $rounded = round($sum, 2);
        if (abs($rounded - round($rounded)) < 1e-9) {
            return (string) (int) round($rounded);
        }

        return rtrim(rtrim(sprintf('%.2f', $rounded), '0'), '.');
    }

    protected function looseMoneySummand(string $sanitizedStored): float
    {
        if ($sanitizedStored === '') {
            return 0.0;
        }
        $t = str_replace(',', '', $sanitizedStored);
        $t = preg_replace('/\s+/', '', $t) ?? '';
        $t = preg_replace('/[^\d.-]/', '', $t) ?? '';
        if ($t === '' || $t === '-' || $t === '.') {
            return 0.0;
        }

        return is_numeric($t) ? (float) $t : 0.0;
    }

    protected function sumTwoMoneyAmountsForDisplay(string $a, string $b): string
    {
        $sum = $this->looseMoneySummand($a) + $this->looseMoneySummand($b);

        return $this->formatMoneySumForDisplay($sum, $a === '' && $b === '');
    }

    protected function sumTwoStoredQuantities(string $a, string $b): string
    {
        $sum = $this->digitsOnlyToInt($a) + $this->digitsOnlyToInt($b);

        return $sum === 0 && $a === '' && $b === '' ? '' : (string) $sum;
    }

    protected function sumFourStoredQuantities(string $a, string $b, string $c, string $d): string
    {
        $sum = $this->digitsOnlyToInt($a) + $this->digitsOnlyToInt($b) + $this->digitsOnlyToInt($c) + $this->digitsOnlyToInt($d);

        return $sum === 0 && $a === '' && $b === '' && $c === '' && $d === '' ? '' : (string) $sum;
    }

    protected function digitsOnlyToInt(string $s): int
    {
        if ($s === '') {
            return 0;
        }
        $digits = preg_replace('/\D+/', '', $s) ?? '';

        return $digits === '' ? 0 : (int) $digits;
    }
}
