<?php

namespace App\Services;

use App\Models\Guard;
use App\Models\JobApplication;
use App\Models\User;
use App\Support\StructuredAddressParser;

class GuardHistoryDocumentService
{
    /**
     * ใบสมัครที่เชื่อมกับรปภ. (FK บน guards หรือคัดจากอีเมล/โทรศัพท์เมื่อรับเข้าเดิม)
     */
    public function findLinkedJobApplication(User $guardUser): ?JobApplication
    {
        $tenantId = (int) $guardUser->parent_id;
        $guardRow = Guard::where('user_id', $guardUser->id)
            ->where('parent_id', $tenantId)
            ->first();

        if ($guardRow === null) {
            $guardRow = Guard::where('user_id', $guardUser->id)->first();
        }

        if ($guardRow !== null && $guardRow->job_application_id) {
            $app = JobApplication::where('parent_id', $tenantId)->find($guardRow->job_application_id);
            if ($app !== null) {
                return $app;
            }
        }

        return $this->findAcceptedApplicationByContact($guardUser, $tenantId);
    }

    private function findAcceptedApplicationByContact(User $guardUser, int $tenantId): ?JobApplication
    {
        $email = strtolower(trim((string) $guardUser->email));
        if ($email === '') {
            return null;
        }

        $candidates = JobApplication::query()
            ->where('parent_id', $tenantId)
            ->where('status', 'accepted')
            ->whereRaw('LOWER(TRIM(email)) = ?', [$email])
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        if ($candidates->isEmpty()) {
            return null;
        }

        $userPhone = self::digitsOnly($guardUser->phone_number ?? '');
        if ($userPhone === '') {
            return $candidates->first();
        }

        foreach ($candidates as $app) {
            if (self::digitsOnly($app->phone_number ?? '') === $userPhone) {
                return $app;
            }
        }

        return $candidates->first();
    }

    private static function digitsOnly(?string $value): string
    {
        return preg_replace('/\D/', '', (string) $value) ?? '';
    }

    /**
     * เตรียมข้อมูลใบสมัครเหมือน JobApplicationController::document()
     */
    public function prepareApplicationForDocument(JobApplication $application): void
    {
        $raw = $application->work_experiences;
        if (is_array($raw)) {
            return;
        }
        if ($raw === null || $raw === '') {
            $application->work_experiences = [];

            return;
        }
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $application->work_experiences = (json_last_error() === JSON_ERROR_NONE && is_array($decoded))
                ? $decoded
                : [];

            return;
        }
        $application->work_experiences = [];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildApplicationPaperViewData(JobApplication $application): array
    {
        $this->prepareApplicationForDocument($application);

        $formatPhone = static function (?string $phone): string {
            if (! $phone) {
                return '-';
            }
            $phone = preg_replace('/\D/', '', $phone);
            if (strlen($phone) == 10) {
                return preg_replace('/(\d{3})(\d{3})(\d{4})/', '$1-$2-$3', $phone);
            }
            if (strlen($phone) == 9) {
                return preg_replace('/(\d{2})(\d{3})(\d{4})/', '$1-$2-$3', $phone);
            }

            return $phone;
        };

        return [
            'application' => $application,
            'guardTypes' => \App\Models\GuardType::where('parent_id', $application->parent_id)->pluck('name', 'id'),
            'formatPhone' => $formatPhone,
            'fatherAddr' => StructuredAddressParser::parseForDocument($application->father_address ?? null),
            'motherAddr' => StructuredAddressParser::parseForDocument($application->mother_address ?? null),
            'spouseAddr' => StructuredAddressParser::parseForDocument($application->spouse_address ?? null),
            'emergencyAddr' => StructuredAddressParser::parseForDocument($application->emergency_contact_address ?? null),
        ];
    }
}
