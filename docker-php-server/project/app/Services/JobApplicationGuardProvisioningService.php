<?php

namespace App\Services;

use App\Models\Guard;
use App\Models\JobApplication;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Maps job application answers onto a new Guard profile when an application is approved.
 * Align field assignment with GuardController store() where the same concepts exist.
 */
class JobApplicationGuardProvisioningService
{
    public function applyAttributesFromApplication(Guard $guard, JobApplication $application): void
    {
        $no = self::sanitizeString($application->registered_house_number);
        $moo = self::sanitizeString($application->registered_moo);
        $roadCombined = self::sanitizeString($application->registered_road);
        $roadSoiParts = self::splitThaiSoiAndRoad($roadCombined);
        $soi = $roadSoiParts['soi'];
        $road = $roadSoiParts['road'];
        $subdistrict = self::sanitizeString($application->registered_subdistrict);
        $district = self::sanitizeString($application->registered_district);
        $province = self::sanitizeString($application->registered_province);
        $zip = self::sanitizeString($application->registered_zip_code);
        $country = self::sanitizeString($application->registered_country) ?: 'ไทย';

        $guard->first_name = self::sanitizeString($application->first_name) ?: null;
        $guard->middle_name = self::sanitizeString($application->nickname) ?: null;
        $guard->last_name = self::sanitizeString($application->last_name) ?: null;

        $guard->dob = $application->date_of_birth;
        $guard->gender = $this->normalizeGender($application->gender);

        $guard->address_no = $no;
        $guard->address_moo = $moo;
        $guard->address_soi = $soi !== '' ? $soi : null;
        $guard->address_road = $road !== '' ? $road : null;
        $guard->subdistrict = $subdistrict;
        $guard->district = $district;
        $guard->province = $province;
        $guard->zip_code = $zip;
        $guard->country = $country;

        $guard->city = $subdistrict !== '' ? $subdistrict : $province;
        $guard->state = $district;

        $built = buildGuardFullAddress($no, $moo, $soi, $road, $subdistrict, $district, $province, $zip);
        $guard->address = $built !== ''
            ? $built
            : self::sanitizeString($application->address);

        $guard->language = 'thai';

        $guard->join_date = $application->available_start_date ?? now();
        $guard->pay_per_hour = 0;
        $guard->ot_pay_per_day = 0;
        $guard->height = 0;
        $guard->weight = 0;

        $guard->tax_id = normalizeTaxId($application->id_card_number);
        $guard->deduct_social_security = $application->social_security === 'yes';
        $guard->deduct_withholding_tax = false;
    }

    /**
     * คัดลอกไฟล์แนบจากใบสมัครทั้งหมดไปยังโปรไฟล์รปภ. (document = ไฟล์แรก, other_documents = ทุกไฟล์)
     */
    public function copyDocumentsFromApplication(Guard $guard, JobApplication $application, int $userId): void
    {
        $sourceDocs = $application->other_documents ?? [];
        if (!is_array($sourceDocs) || $sourceDocs === []) {
            return;
        }

        $copied = [];
        $index = 0;

        foreach ($sourceDocs as $doc) {
            $path = $doc['path'] ?? null;
            if (!is_string($path) || $path === '' || !Storage::disk('public')->exists($path)) {
                continue;
            }

            try {
                $extension = pathinfo($path, PATHINFO_EXTENSION) ?: 'bin';
                $newDocName = 'doc_' . $userId . '_' . time() . '_' . $index . '.' . $extension;
                Storage::disk('public')->copy($path, 'upload/document/' . $newDocName);
                $copied[] = [
                    'name' => $doc['name'] ?? basename($path),
                    'file' => $newDocName,
                ];
                $index++;
            } catch (\Throwable $e) {
                Log::error('JobApplication: Failed to copy guard document: ' . $e->getMessage(), [
                    'user_id' => $userId,
                    'source_path' => $path,
                ]);
            }
        }

        if ($copied === []) {
            return;
        }

        $guard->document = $copied[0]['file'];
        $guard->other_documents = $copied;
    }

    /**
     * @param  mixed  $value  DB / request values may not always be typed string.
     */
    private static function sanitizeString(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_string($value) || is_int($value) || is_float($value)) {
            return trim(strip_tags((string) $value));
        }

        if ($value instanceof \Stringable) {
            return trim(strip_tags((string) $value));
        }

        return '';
    }

    /**
     * ฟอร์มใบสมัครเก็บ "ถนน/ซอย" ในฟิลด์เดียว — พยายามแยกไปที่ address_soi / address_road ให้ใกล้เคียงหน้า Guard
     * (ผู้ใส่ข้อความแบบ "ซอย 5 ถนนสุขุมวิท" / "ซอยประชาอุทิศ" / "ถนนรัชดา")
     *
     * @return array{soi: string, road: string}
     */
    private static function splitThaiSoiAndRoad(string $combined): array
    {
        if ($combined === '') {
            return ['soi' => '', 'road' => ''];
        }

        if (preg_match('/^ถนน/us', $combined) === 1) {
            return ['soi' => '', 'road' => $combined];
        }

        if (preg_match('/^(ซอย|ซ\.)/us', $combined) === 1) {
            if (preg_match('/^(.*?)(\s+ถนน.+)$/us', $combined, $m)) {
                return [
                    'soi' => trim($m[1]),
                    'road' => trim($m[2]),
                ];
            }

            return ['soi' => $combined, 'road' => ''];
        }

        return ['soi' => '', 'road' => $combined];
    }

    /**
     * @param  mixed  $gender  JobApplication uses male/female/other; older rows may vary.
     */
    private function normalizeGender(mixed $gender): string
    {
        if (is_string($gender)) {
            $g = strtolower(trim($gender));
            return match ($g) {
                'female', 'f' => 'Female',
                'other' => 'Other',
                'male', 'm', '' => 'Male',
                default => ucfirst(trim($gender)) ?: 'Male',
            };
        }

        $s = trim((string) $gender);

        return $s !== '' ? ucfirst(strtolower($s)) : 'Male';
    }
}
