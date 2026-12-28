<?php

namespace App\Services;

use App\Models\ClientLocation;
use App\Models\User;
use App\Models\UserTimeAttendance;
use App\Repositories\UserTimeAttendanceRepository;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UserTimeAttendanceService
{
    private const ASSIGNABLE_TYPES_EXCLUDED = ['client', 'tenant', 'maintainer'];

    private const UPLOAD_DIR = 'user-time-attendance';

    public function __construct(
        protected UserTimeAttendanceRepository $repository
    ) {
    }

    /**
     * @param  array{date_from?: string, date_to?: string, user_id?: int}  $filters
     */
    public function paginateIndex(int $parentId, array $filters = []): LengthAwarePaginator
    {
        return $this->repository->paginateForParent(
            $parentId,
            $filters,
            datatableListPerPage()
        );
    }

    public function findForParent(int $parentId, int $rowId): ?UserTimeAttendance
    {
        return $this->repository->findForParent($rowId, $parentId);
    }

    public function getAssignableUsersForSelect(int $parentId): \Illuminate\Support\Collection
    {
        return $this->assignableUsersQuery($parentId)
            ->pluck('name', 'id');
    }

    /**
     * ผู้ใช้ที่เลือกได้สำหรับการลงเวลา (ตรงกับคอลัมน์ User ในหน้า list / ฟอร์มสร้าง)
     */
    public function getAssignableUsersForFilter(int $parentId): \Illuminate\Support\Collection
    {
        return $this->assignableUsersQuery($parentId)->get(['id', 'name', 'type']);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<User>
     */
    private function assignableUsersQuery(int $parentId): \Illuminate\Database\Eloquent\Builder
    {
        return User::query()
            ->where('parent_id', $parentId)
            ->whereNotIn('type', self::ASSIGNABLE_TYPES_EXCLUDED)
            ->orderBy('name');
    }

    public function getClientsForSelect(int $parentId): \Illuminate\Support\Collection
    {
        return User::query()
            ->where('parent_id', $parentId)
            ->where('type', 'client')
            ->orderBy('name')
            ->pluck('name', 'id');
    }

    /**
     * @return array<int|string, string>
     */
    public function getLocationSelectForClient(int $parentId, ?int $clientUserId): array
    {
        if (!$clientUserId) {
            return [];
        }

        $user = User::query()
            ->where('id', $clientUserId)
            ->where('parent_id', $parentId)
            ->where('type', 'client')
            ->first();

        $out = [];
        if ($user && $user->clients && $user->clients->location) {
            foreach ($user->clients->location as $loc) {
                $out[$loc->id] = $loc->site_name ?: $loc->location;
            }
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, UploadedFile|null>  $files
     *
     * @throws ValidationException
     */
    public function createEntry(int $parentId, array $input, array $files = []): UserTimeAttendance
    {
        $this->validatePhotoUploads($files);
        $data = $this->validatedPayload($parentId, $input);

        foreach (['check_in_photo', 'check_out_photo'] as $key) {
            if (!empty($files[$key]) && $files[$key]->isValid()) {
                $data[$key] = $this->storePhoto($files[$key]);
            }
        }

        return $this->repository->create($data);
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, UploadedFile|null>  $files
     *
     * @throws ValidationException
     */
    public function updateEntry(int $parentId, int $rowId, array $input, array $files = []): void
    {
        $this->validatePhotoUploads($files);
        $data = $this->validatedPayload($parentId, $input);
        $row = $this->repository->findForParent($rowId, $parentId);
        if (!$row) {
            throw ValidationException::withMessages(['id' => [__('Record not found.')]]);
        }

        foreach (['check_in_photo', 'check_out_photo'] as $key) {
            if (!empty($files[$key]) && $files[$key]->isValid()) {
                $this->deleteStoredPhoto($row->{$key});
                $data[$key] = $this->storePhoto($files[$key]);
            }
        }

        $this->repository->updateRow($row, $data);
    }

    public function deleteRow(int $parentId, int $rowId): bool
    {
        $row = $this->repository->findForParent($rowId, $parentId);
        if (!$row) {
            return false;
        }
        $this->deleteStoredPhoto($row->check_in_photo);
        $this->deleteStoredPhoto($row->check_out_photo);

        return $this->repository->delete($row);
    }

    /**
     * @param  array<string, UploadedFile|null>  $files
     *
     * @throws ValidationException
     */
    private function validatePhotoUploads(array $files): void
    {
        foreach (['check_in_photo', 'check_out_photo'] as $key) {
            if (empty($files[$key])) {
                continue;
            }
            $f = $files[$key];
            if (!$f->isValid()) {
                throw ValidationException::withMessages([$key => [__('Invalid file upload.')]]);
            }
            Validator::make([$key => $f], [$key => ['image', 'max:' . fileMaxKb('upload')]])->validate();
        }
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function validatedPayload(int $parentId, array $input): array
    {
        foreach (['check_in_at', 'check_out_at'] as $dtKey) {
            if (array_key_exists($dtKey, $input) && $input[$dtKey] === '') {
                $input[$dtKey] = null;
            }
        }

        $validator = Validator::make($input, [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'attendance_date' => ['required', 'date'],
            'time_start' => ['required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'time_end' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'client' => ['required', 'integer', 'exists:users,id'],
            'location' => ['required', 'integer', 'exists:client_locations,id'],
            'notes' => ['nullable', 'string', 'max:65535'],
            'check_in_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'check_in_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'check_out_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'check_out_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'check_in_at' => ['nullable', 'date'],
            'check_out_at' => ['nullable', 'date'],
        ]);

        $validator->validate();

        $userId = (int) $input['user_id'];
        $clientUserId = (int) $input['client'];
        $locationId = (int) $input['location'];

        $this->assertAssignableUser($parentId, $userId);
        $this->assertClient($parentId, $clientUserId);
        $this->assertLocationBelongsToClientUser($parentId, $clientUserId, $locationId);

        $timeStart = $this->normalizeTime($input['time_start']);
        $timeEnd = isset($input['time_end']) && $input['time_end'] !== ''
            ? $this->normalizeTime($input['time_end'])
            : null;

        if ($timeEnd !== null && strcmp($timeEnd, $timeStart) <= 0) {
            throw ValidationException::withMessages([
                'time_end' => [__('End time must be after start time.')],
            ]);
        }

        return [
            'parent_id' => $parentId,
            'user_id' => $userId,
            'client_id' => $clientUserId,
            'location' => $locationId,
            'attendance_date' => $input['attendance_date'],
            'time_start' => $timeStart,
            'time_end' => $timeEnd,
            'notes' => isset($input['notes']) && is_string($input['notes']) ? trim($input['notes']) ?: null : null,
            'check_in_latitude' => $this->nullableCoordinate($input['check_in_latitude'] ?? null),
            'check_in_longitude' => $this->nullableCoordinate($input['check_in_longitude'] ?? null),
            'check_out_latitude' => $this->nullableCoordinate($input['check_out_latitude'] ?? null),
            'check_out_longitude' => $this->nullableCoordinate($input['check_out_longitude'] ?? null),
            'check_in_at' => $this->parseOptionalDateTime($input['check_in_at'] ?? null),
            'check_out_at' => $this->parseOptionalDateTime($input['check_out_at'] ?? null),
        ];
    }

    private function parseOptionalDateTime(mixed $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_string($value)) {
            return null;
        }
        try {
            return Carbon::parse($value, config('app.timezone'));
        } catch (\Throwable) {
            return null;
        }
    }

    private function nullableCoordinate(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_numeric($value)) {
            return null;
        }

        return (float) $value;
    }

    private function normalizeTime(string $value): string
    {
        $value = trim($value);
        if (preg_match('/^\d{2}:\d{2}$/', $value)) {
            return $value . ':00';
        }

        return $value;
    }

    private function assertAssignableUser(int $parentId, int $userId): void
    {
        $user = User::query()->where('id', $userId)->where('parent_id', $parentId)->first();
        if (!$user || in_array($user->type, self::ASSIGNABLE_TYPES_EXCLUDED, true)) {
            throw ValidationException::withMessages(['user_id' => [__('Invalid user selected.')]]);
        }
    }

    private function assertClient(int $parentId, int $clientId): void
    {
        $exists = User::query()
            ->where('id', $clientId)
            ->where('parent_id', $parentId)
            ->where('type', 'client')
            ->exists();

        if (!$exists) {
            throw ValidationException::withMessages(['client' => [__('Invalid client selected.')]]);
        }
    }

    private function assertLocationBelongsToClientUser(int $parentId, int $clientUserId, int $locationId): void
    {
        $ok = ClientLocation::query()
            ->where('client_locations.id', $locationId)
            ->join('clients', 'clients.id', '=', 'client_locations.client_id')
            ->where('clients.parent_id', $parentId)
            ->where('clients.user_id', $clientUserId)
            ->exists();

        if (!$ok) {
            throw ValidationException::withMessages(['location' => [__('Invalid location for this client.')]]);
        }
    }

    private function storePhoto(UploadedFile $file): string
    {
        $ext = $file->getClientOriginalExtension() ?: 'jpg';
        $name = Str::uuid()->toString() . '.' . $ext;
        $file->storeAs(self::UPLOAD_DIR, $name, 'public');

        return $name;
    }

    private function deleteStoredPhoto(?string $filename): void
    {
        if ($filename) {
            Storage::disk('public')->delete(self::UPLOAD_DIR . '/' . $filename);
        }
    }
}
