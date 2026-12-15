<?php

namespace App\Services;

use App\Models\Guard;
use App\Models\JobApplication;
use App\Models\PatrolUserProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class PatrolUserProfileService
{
    public function __construct(
        protected PublicDiskUploadService $publicDiskUpload,
        protected GuardHistoryDocumentService $guardHistoryDocumentService
    ) {
    }

    public function getOrCreate(int $userId, int $parentId): PatrolUserProfile
    {
        return PatrolUserProfile::query()->firstOrCreate(
            ['user_id' => $userId, 'parent_id' => $parentId],
            ['parent_id' => $parentId]
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $files
     */
    public function updateProfile(User $user, int $parentId, array $data, array $files = []): PatrolUserProfile
    {
        $profile = $this->getOrCreate((int) $user->id, $parentId);

        if (array_key_exists('name', $data) && trim((string) $data['name']) !== '') {
            $user->name = trim((string) $data['name']);
            $user->save();
        }

        $profile->date_of_birth = $data['date_of_birth'] ?? null;
        $profile->work_start_date = $data['work_start_date'] ?? null;
        $profile->address = $data['address'] ?? null;
        $profile->personal_history = $data['personal_history'] ?? null;

        if (! empty($files['document']) && $files['document'] instanceof UploadedFile && $files['document']->isValid()) {
            $this->deleteStoredFile('upload/document/'.$profile->document);
            $profile->document = $this->publicDiskUpload->store($files['document'], 'upload/document');
        }

        $otherDocuments = is_array($profile->other_documents) ? $profile->other_documents : [];

        if (! empty($data['delete_other_documents']) && is_array($data['delete_other_documents'])) {
            $listedDocs = $profile->attachmentList();
            foreach ($data['delete_other_documents'] as $index) {
                $index = (int) $index;
                if (! isset($listedDocs[$index]['file'])) {
                    continue;
                }
                $file = (string) $listedDocs[$index]['file'];
                if ($file !== '' && $file === (string) $profile->document) {
                    $this->deleteStoredFile('upload/document/'.$file);
                    $profile->document = null;
                    continue;
                }
                foreach ($otherDocuments as $key => $doc) {
                    if (($doc['file'] ?? '') === $file) {
                        $this->deleteStoredAttachmentFile($file);
                        unset($otherDocuments[$key]);
                    }
                }
            }
            $otherDocuments = array_values($otherDocuments);
        }

        if (! empty($files['other_documents']) && is_array($files['other_documents'])) {
            foreach ($files['other_documents'] as $file) {
                if (! $file instanceof UploadedFile || ! $file->isValid()) {
                    continue;
                }
                $stored = $this->publicDiskUpload->store($file, 'upload/document');
                $otherDocuments[] = [
                    'name' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) ?: __('Document'),
                    'file' => $stored,
                ];
            }
        }

        $profile->other_documents = $otherDocuments !== [] ? $otherDocuments : null;
        $profile->save();

        return $profile->fresh();
    }

    public function resolveStoredAttachmentPath(string $filename): ?string
    {
        $filename = basename($filename);
        if ($filename === '') {
            return null;
        }

        foreach (['upload/document/'.$filename, 'upload/patrol-user-profile/'.$filename] as $path) {
            if (Storage::disk('public')->exists($path)) {
                return $path;
            }
        }

        return null;
    }

    public function userCanAccessAttachment(User $user, int $parentId, string $filename): bool
    {
        $filename = basename($filename);
        if ($filename === '') {
            return false;
        }

        $profile = PatrolUserProfile::query()
            ->where('user_id', $user->id)
            ->where('parent_id', $parentId)
            ->first();

        if ($profile !== null) {
            if ((string) $profile->document === $filename) {
                return true;
            }
            foreach ($profile->attachmentList() as $doc) {
                if ((string) ($doc['file'] ?? '') === $filename) {
                    return true;
                }
            }
        }

        $guard = Guard::query()
            ->where('user_id', $user->id)
            ->where('parent_id', $parentId)
            ->first();

        if ($guard !== null) {
            if ((string) $guard->document === $filename) {
                return true;
            }
            $guardDocs = is_array($guard->other_documents) ? $guard->other_documents : [];
            foreach ($guardDocs as $doc) {
                if ((string) ($doc['file'] ?? '') === $filename) {
                    return true;
                }
            }
        }

        return false;
    }

    private function deleteStoredAttachmentFile(?string $filename): void
    {
        if ($filename === null || $filename === '') {
            return;
        }

        $path = $this->resolveStoredAttachmentPath($filename);
        if ($path !== null) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * @return array{
     *     date_of_birth: ?Carbon,
     *     work_start_date: ?Carbon,
     *     address: ?string,
     *     personal_history: ?string,
     *     attachments: array<int, array{name: string, file: string, source: string, is_primary: bool}>,
     *     guard: ?Guard,
     *     job_application: ?JobApplication,
     *     history_document_url: ?string,
     *     filled_from_guard: bool,
     *     filled_from_application: bool
     * }
     */
    public function resolveProfileDisplay(User $user, int $parentId, PatrolUserProfile $profile): array
    {
        $guard = Guard::query()
            ->where('user_id', $user->id)
            ->where('parent_id', $parentId)
            ->first();

        if ($guard === null) {
            $guard = Guard::query()->where('user_id', $user->id)->first();
        }

        $jobApplication = $this->guardHistoryDocumentService->findLinkedJobApplication($user);

        $dateOfBirth = $profile->date_of_birth;
        $workStartDate = $profile->work_start_date;
        $address = $this->normalizeText($profile->address);
        $personalHistory = $this->normalizeText($profile->personal_history);
        $filledFromGuard = false;
        $filledFromApplication = false;

        if ($dateOfBirth === null && $guard?->dob) {
            $dateOfBirth = $this->parseDate($guard->dob);
            $filledFromGuard = true;
        }
        if ($dateOfBirth === null && $jobApplication?->date_of_birth) {
            $dateOfBirth = $jobApplication->date_of_birth;
            $filledFromApplication = true;
        }

        if ($workStartDate === null && $guard?->join_date) {
            $workStartDate = $this->parseDate($guard->join_date);
            $filledFromGuard = true;
        }
        if ($workStartDate === null && $jobApplication?->available_start_date) {
            $workStartDate = $jobApplication->available_start_date;
            $filledFromApplication = true;
        }

        if ($address === null && $guard !== null) {
            $guardAddress = $this->normalizeText($guard->full_address_detail);
            if ($guardAddress === null) {
                $guardAddress = $this->normalizeText($guard->address);
            }
            if ($guardAddress !== null) {
                $address = $guardAddress;
                $filledFromGuard = true;
            }
        }
        if ($address === null && $jobApplication !== null) {
            $applicationAddress = $this->buildRegisteredAddressFromApplication($jobApplication);
            if ($applicationAddress !== null) {
                $address = $applicationAddress;
                $filledFromApplication = true;
            }
        }

        if ($personalHistory === null && $jobApplication !== null) {
            $personalHistory = $this->buildPersonalHistoryFromJobApplication($jobApplication);
            $filledFromApplication = true;
        }
        if ($personalHistory === null && $guard !== null) {
            $personalHistory = $this->normalizeText($guard->notes);
            if ($personalHistory !== null) {
                $filledFromGuard = true;
            }
        }
        if ($personalHistory === null && $guard !== null) {
            $fromGuard = $this->buildPersonalHistoryFromGuard($guard, $user);
            if ($fromGuard !== null) {
                $personalHistory = $fromGuard;
                $filledFromGuard = true;
            }
        }

        return [
            'date_of_birth' => $dateOfBirth,
            'work_start_date' => $workStartDate,
            'address' => $address,
            'personal_history' => $personalHistory,
            'attachments' => $this->resolveAttachments($profile, $guard),
            'guard' => $guard,
            'job_application' => $jobApplication,
            'history_document_url' => $guard !== null
                ? route('guard.history-document', $user->id)
                : null,
            'filled_from_guard' => $filledFromGuard,
            'filled_from_application' => $filledFromApplication,
        ];
    }

    /**
     * @return array<int, array{name: string, file: string, source: string, is_primary: bool}>
     */
    private function resolveAttachments(PatrolUserProfile $profile, ?Guard $guard): array
    {
        $attachments = [];
        foreach ($profile->attachmentList() as $doc) {
            $file = (string) ($doc['file'] ?? '');
            if ($file === '') {
                continue;
            }
            $isPrimary = ! empty($doc['is_primary']) || (! empty($profile->document) && $file === $profile->document);
            $attachments[] = [
                'name' => (string) ($doc['name'] ?? __('Document')),
                'file' => $file,
                'source' => 'profile',
                'is_primary' => $isPrimary,
            ];
        }

        if ($attachments !== [] || $guard === null) {
            return $attachments;
        }

        if (! empty($guard->document)) {
            $attachments[] = [
                'name' => __('Guard Document'),
                'file' => (string) $guard->document,
                'source' => 'guard',
                'is_primary' => true,
            ];
        }

        $guardDocs = is_array($guard->other_documents) ? $guard->other_documents : [];
        foreach ($guardDocs as $doc) {
            $file = (string) ($doc['file'] ?? '');
            if ($file === '') {
                continue;
            }
            $attachments[] = [
                'name' => (string) ($doc['name'] ?? __('Document')),
                'file' => $file,
                'source' => 'guard',
                'is_primary' => false,
            ];
        }

        return $attachments;
    }

    private function buildRegisteredAddressFromApplication(JobApplication $application): ?string
    {
        $parts = array_filter([
            $application->registered_house_number ? __('House No.').' '.$application->registered_house_number : null,
            $application->registered_moo ? __('Moo').' '.$application->registered_moo : null,
            $application->registered_road,
            $application->registered_subdistrict,
            $application->registered_district,
            $application->registered_province,
            $application->registered_zip_code,
        ]);

        if ($parts === []) {
            return $this->normalizeText($application->address);
        }

        return implode(' ', $parts);
    }

    public function buildPersonalHistoryFromJobApplication(JobApplication $application): string
    {
        $this->guardHistoryDocumentService->prepareApplicationForDocument($application);

        $lines = [];
        $append = static function (?string $label, $value) use (&$lines): void {
            $text = is_string($value) ? trim($value) : $value;
            if ($text === null || $text === '') {
                return;
            }
            $lines[] = ($label !== null && $label !== '') ? $label.': '.$text : (string) $text;
        };

        $append(__('Name'), trim(implode(' ', array_filter([$application->first_name, $application->last_name]))));
        $append(__('Age'), $application->age ? $application->age.' '.__('years') : null);
        $append(__('Date of Birth'), $this->formatDisplayDate($application->date_of_birth));
        $append(__('Nationality'), $application->nationality);
        $append(__('Religion'), $application->religion);
        $append(__('ID Card Number'), $application->id_card_number);
        $append(__('Issued at District'), $application->id_card_issued_place);
        $append(__('Province'), $application->registered_province);
        $append(__('Issue Date'), $this->formatDisplayDate($application->id_card_issued_date));
        $append(__('Expiry Date'), $this->formatDisplayDate($application->id_card_expiry_date));

        $registeredAddress = $this->buildRegisteredAddressFromApplication($application);
        if ($registeredAddress !== null) {
            $lines[] = '';
            $lines[] = __('Registered address').':';
            $lines[] = $registeredAddress;
        }
        $append(__('Phone Number'), $application->registered_phone ?: $application->phone_number);

        $fatherName = trim(implode(' ', array_filter([$application->father_first_name, $application->father_last_name])));
        if ($fatherName !== '') {
            $lines[] = '';
            $lines[] = __('Father').': '.$fatherName;
            $append(__('Address'), $application->father_address);
            $append(__('Phone Number'), $application->father_phone);
        }

        $motherName = trim(implode(' ', array_filter([$application->mother_first_name, $application->mother_last_name])));
        if ($motherName !== '') {
            $lines[] = '';
            $lines[] = __('Mother').': '.$motherName;
            $append(__('Address'), $application->mother_address);
            $append(__('Phone Number'), $application->mother_phone);
        }

        if ($application->education_level || $application->education_institution) {
            $lines[] = '';
            $lines[] = __('Education').':';
            $append(__('Education Level'), $application->education_level);
            $append(__('Institution'), $application->education_institution);
            $append(__('Graduation Year'), $application->education_graduation_year);
            $append(__('District'), $application->education_district);
            $append(__('Province'), $application->education_province);
        }

        $experiences = is_array($application->work_experiences) ? $application->work_experiences : [];
        if ($experiences !== []) {
            $lines[] = '';
            $lines[] = __('Work Experience').':';
            foreach ($experiences as $index => $exp) {
                if (! is_array($exp)) {
                    continue;
                }
                $company = trim((string) ($exp['company_name'] ?? ''));
                $position = trim((string) ($exp['position'] ?? ''));
                $duration = trim((string) ($exp['duration'] ?? ''));
                if ($company === '' && $position === '' && $duration === '') {
                    continue;
                }
                $entry = ($index + 1).'.';
                if ($company !== '') {
                    $entry .= ' '.$company;
                }
                if ($position !== '') {
                    $entry .= ' — '.$position;
                }
                if ($duration !== '') {
                    $entry .= ' ('.$duration.')';
                }
                $lines[] = $entry;
            }
        }

        return trim(implode("\n", $lines));
    }

    public function buildPersonalHistoryFromGuard(Guard $guard, User $user): ?string
    {
        $lines = [];
        $append = static function (?string $label, $value) use (&$lines): void {
            $text = is_string($value) ? trim($value) : $value;
            if ($text === null || $text === '') {
                return;
            }
            $lines[] = ($label !== null && $label !== '') ? $label.': '.$text : (string) $text;
        };

        $append(__('Name'), $guard->display_name ?: $user->name);
        $append(__('Date of Birth'), $this->formatDisplayDate($this->parseDate($guard->dob)));
        $append(__('Join Date'), $this->formatDisplayDate($this->parseDate($guard->join_date)));
        $append(__('Gender'), $guard->gender);
        $append(__('Height'), $guard->height);
        $append(__('Weight'), $guard->weight);
        $append(__('Address'), $guard->full_address_detail ?: $guard->address);
        $append(__('Phone Number'), $user->phone_number);

        return $lines === [] ? null : trim(implode("\n", $lines));
    }

    private function deleteStoredFile(?string $relativePath): void
    {
        if ($relativePath === null || $relativePath === '') {
            return;
        }

        if (Storage::disk('public')->exists($relativePath)) {
            Storage::disk('public')->delete($relativePath);
        }
    }

    private function normalizeText(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function parseDate(mixed $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }
        if ($value instanceof Carbon) {
            return $value;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    private function formatDisplayDate(mixed $value): ?string
    {
        return $this->parseDate($value)?->format('d/m/Y');
    }
}
