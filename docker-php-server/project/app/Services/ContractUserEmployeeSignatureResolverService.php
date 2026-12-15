<?php

namespace App\Services;

use App\Models\ContractUser;
use App\Models\Guard;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * ลายเซ็นพนักงาน/ลูกจ้างในสัญญาจ้าง — ใช้จาก contract_users ก่อน แล้ว fallback จากใบสมัครงาน (sign_applicant)
 */
class ContractUserEmployeeSignatureResolverService
{
    private const DISK = 'public';

    public function resolveEmployeeSignaturePath(ContractUser $contractUser): ?string
    {
        $contractPath = $contractUser->employee_signature;
        if ($this->pathExistsOnDisk($contractPath)) {
            return $contractPath;
        }

        if (!$contractUser->user_id) {
            return null;
        }

        return $this->resolveJobApplicationApplicantSignaturePath(
            (int) $contractUser->user_id,
            (int) $contractUser->parent_id,
            $contractUser->relationLoaded('user') ? $contractUser->user : null,
        );
    }

    public function resolveForUserId(int $userId, int $parentId): ?string
    {
        return $this->resolveJobApplicationApplicantSignaturePath($userId, $parentId, null);
    }

    public function hasResolvableEmployeeSignature(ContractUser $contractUser): bool
    {
        return $this->resolveEmployeeSignaturePath($contractUser) !== null;
    }

    /**
     * @return array{signature_url: string|null, source: string|null, message: string|null}
     */
    public function previewForUserSelection(int $userId, int $parentId, ?ContractUser $contractUser = null): array
    {
        if ($contractUser !== null
            && (int) $contractUser->user_id === $userId
            && $this->pathExistsOnDisk($contractUser->employee_signature)) {
            return [
                'signature_url' => Storage::disk(self::DISK)->url($contractUser->employee_signature),
                'source' => 'contract',
                'message' => __('ลายเซ็นที่บันทึกในสัญญานี้ — ลงลายเซ็นใหม่ด้านล่างหากต้องการเปลี่ยน'),
            ];
        }

        $jobPath = $this->resolveJobApplicationApplicantSignaturePath($userId, $parentId, null);
        if ($jobPath !== null) {
            return [
                'signature_url' => Storage::disk(self::DISK)->url($jobPath),
                'source' => 'job_application',
                'message' => __('ลายเซ็นจากใบสมัครงาน — ลงลายเซ็นใหม่ด้านล่างหากต้องการเปลี่ยน'),
            ];
        }

        return [
            'signature_url' => null,
            'source' => null,
            'message' => null,
        ];
    }

    private function resolveJobApplicationApplicantSignaturePath(
        int $userId,
        int $parentId,
        ?User $user,
    ): ?string {
        $guard = Guard::query()
            ->where('user_id', $userId)
            ->where('parent_id', $parentId)
            ->orderByDesc('id')
            ->first();

        if ($guard?->job_application_id) {
            $path = JobApplication::query()
                ->where('id', $guard->job_application_id)
                ->value('sign_applicant');
            if ($this->pathExistsOnDisk($path)) {
                return $path;
            }
        }

        $user ??= User::query()->find($userId);
        $email = $user?->email;
        if ($email === null || trim($email) === '') {
            return null;
        }

        $path = JobApplication::query()
            ->where('parent_id', $parentId)
            ->where('email', $email)
            ->whereNotNull('sign_applicant')
            ->orderByDesc('id')
            ->value('sign_applicant');

        return $this->pathExistsOnDisk($path) ? $path : null;
    }

    private function pathExistsOnDisk(?string $path): bool
    {
        return $path !== null
            && $path !== ''
            && Storage::disk(self::DISK)->exists($path);
    }
}
