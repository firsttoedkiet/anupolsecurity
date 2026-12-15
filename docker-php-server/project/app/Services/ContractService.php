<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\User;
use App\Repositories\ContractRepository;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ContractService
{
    public const PARTY_CLIENT = 'client';

    public const PARTY_STAFF = 'staff';

    public const MAX_CONTRACT_ATTACHMENTS = 10;

    public function __construct(
        private readonly ContractRepository $contractRepository
    ) {}

    public function normalizeParty(?string $party): string
    {
        $party = $party !== null ? strtolower(trim($party)) : '';

        if (! in_array($party, [self::PARTY_CLIENT, self::PARTY_STAFF], true)) {
            throw ValidationException::withMessages([
                'party' => [__('Invalid contract party.')],
            ]);
        }

        return $party;
    }

    /**
     * @return Collection<int, Contract>
     */
    public function listContractsForParty(int $parentId, string $party): Collection
    {
        return match ($party) {
            self::PARTY_CLIENT => $this->contractRepository->listClientContractsForParent($parentId),
            self::PARTY_STAFF => $this->contractRepository->listStaffContractsForParent($parentId),
            default => throw ValidationException::withMessages([
                'party' => [__('Invalid contract party.')],
            ]),
        };
    }

    public function paginateContractsForParty(int $parentId, string $party): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return match ($party) {
            self::PARTY_CLIENT => $this->contractRepository->paginateClientContractsForParent($parentId),
            self::PARTY_STAFF => $this->contractRepository->paginateStaffContractsForParent($parentId),
            default => throw ValidationException::withMessages([
                'party' => [__('Invalid contract party.')],
            ]),
        };
    }

    /**
     * @return \Illuminate\Support\Collection<string, string>
     */
    public function usersSelectForParty(int $parentId, string $party): Collection
    {
        $users = match ($party) {
            self::PARTY_CLIENT => $this->contractRepository->usersForClientContractSelect($parentId),
            self::PARTY_STAFF => $this->contractRepository->usersForStaffContractSelect($parentId),
            default => throw ValidationException::withMessages([
                'party' => [__('Invalid contract party.')],
            ]),
        };

        return $users->pluck('name', 'id')->prepend(__('Select User'), '');
    }

    /**
     * ผู้ใช้ปัจจุบันของสัญญา + รายการใน party เดียวกัน (ใช้ตอนแก้ไข)
     *
     * @return \Illuminate\Support\Collection<string, string>
     */
    public function usersSelectForEdit(Contract $contract, int $parentId, string $party): Collection
    {
        $users = match ($party) {
            self::PARTY_CLIENT => $this->contractRepository->usersForClientContractSelect($parentId),
            self::PARTY_STAFF => $this->contractRepository->usersForStaffContractSelect($parentId),
            default => throw ValidationException::withMessages([
                'party' => [__('Invalid contract party.')],
            ]),
        };
        $currentId = (int) $contract->user_id;
        $current = $this->contractRepository->findUserForParent($currentId, $parentId);
        if ($current && ! $users->contains('id', $currentId)) {
            $users = $users->prepend($current);
        }

        return $users->unique('id')->sortBy('name')->values()->pluck('name', 'id')->prepend(__('Select User'), '');
    }

    public function resolvePartyForContract(Contract $contract): string
    {
        $type = optional($contract->usedData)->type;

        return $type === 'client' ? self::PARTY_CLIENT : self::PARTY_STAFF;
    }

    public function assertUserBelongsToParty(User $user, string $party, bool $forUpdate = false): void
    {
        $field = $forUpdate ? 'user_id' : 'user';
        if ($party === self::PARTY_CLIENT) {
            if ($user->type !== 'client') {
                throw ValidationException::withMessages([
                    $field => [__('The selected user does not match this contract type.')],
                ]);
            }

            return;
        }
        if ($party === self::PARTY_STAFF) {
            $excluded = $this->contractRepository->staffContractExcludedUserTypes();
            if ($user->type === 'client' || in_array($user->type, $excluded, true)) {
                throw ValidationException::withMessages([
                    $field => [__('The selected user does not match this contract type.')],
                ]);
            }

            return;
        }

        throw ValidationException::withMessages([
            'party' => [__('Invalid contract party.')],
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function validateStorePayload(array $data): void
    {
        $maxKb = (int) config('contract.attachments_max_kb');
        $validator = Validator::make($data, [
            'user' => 'required|integer',
            'contract' => 'required|string',
            'party' => 'required|in:client,staff',
            'attachments' => 'nullable|array|max:' . self::MAX_CONTRACT_ATTACHMENTS,
            'attachments.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:' . $maxKb,
        ], $this->attachmentValidationMessages($maxKb));
        $validator->validate();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function validateUpdatePayload(array $data): void
    {
        $maxKb = (int) config('contract.attachments_max_kb');
        $validator = Validator::make($data, [
            'user_id' => 'required|integer',
            'contract' => 'required|string',
            'party' => 'required|in:client,staff',
            'attachments' => 'nullable|array',
            'attachments.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:' . $maxKb,
        ], $this->attachmentValidationMessages($maxKb));
        $validator->validate();
    }

    /**
     * @return array<string, string>
     */
    private function attachmentValidationMessages(int $maxKb): array
    {
        $mbLabel = $this->formatMegabytesLabel($maxKb);

        return [
            'attachments.*.max' => __('แต่ละไฟล์แนบต้องไม่เกิน :size เมกะไบต์', ['size' => $mbLabel]),
        ];
    }

    private function formatMegabytesLabel(int $maxKb): string
    {
        $mb = $maxKb / 1024;
        $formatted = number_format($mb, $mb >= 10 ? 0 : 1, '.', '');
        if (str_contains($formatted, '.')) {
            $formatted = rtrim(rtrim($formatted, '0'), '.');
        }

        return $formatted === '' ? '0' : $formatted;
    }

    public function createContract(Request $request, int $parentId): void
    {
        $party = $this->normalizeParty($request->input('party'));
        $this->validateStorePayload(array_merge($request->all(), ['party' => $party]));

        $user = $this->contractRepository->findUserForParent((int) $request->input('user'), $parentId);
        if (! $user instanceof User) {
            throw ValidationException::withMessages([
                'user' => [__('Invalid user.')],
            ]);
        }
        $this->assertUserBelongsToParty($user, $party, false);

        $contract = new Contract();
        $contract->user_id = $user->id;
        $contract->contract = $request->input('contract');
        $contract->parent_id = $parentId;

        $stored = $this->storeUploadedContractFiles($request);
        $contract->attachments = $stored === [] ? null : $stored;

        $contract->save();
    }

    public function updateContract(Request $request, int $contractId, int $parentId): void
    {
        $party = $this->normalizeParty($request->input('party'));
        $this->validateUpdatePayload(array_merge($request->all(), ['party' => $party]));

        $user = $this->contractRepository->findUserForParent((int) $request->input('user_id'), $parentId);
        if (! $user instanceof User) {
            throw ValidationException::withMessages([
                'user_id' => [__('Invalid user.')],
            ]);
        }
        $this->assertUserBelongsToParty($user, $party, true);

        $contract = $this->contractRepository->findContractForParentOrFail($contractId, $parentId);
        $contract->user_id = $user->id;
        $contract->contract = $request->input('contract');

        $existing = $contract->attachmentList();
        $newFiles = $this->storeUploadedContractFiles($request);
        $merged = array_values(array_merge($existing, $newFiles));
        if (count($merged) > self::MAX_CONTRACT_ATTACHMENTS) {
            foreach ($newFiles as $name) {
                $path = 'upload/contract/' . $name;
                if (Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            }
            throw ValidationException::withMessages([
                'attachments' => [__('Attachments may not have more than :max files.', ['max' => self::MAX_CONTRACT_ATTACHMENTS])],
            ]);
        }
        $contract->attachments = $merged === [] ? null : $merged;

        $contract->save();
    }

    public function deleteContract(int $contractId, int $parentId): void
    {
        $contract = $this->contractRepository->findContractForParentOrFail($contractId, $parentId);
        $this->deleteStoredContractAttachments($contract);
        $contract->delete();
    }

    /**
     * @return array<int, string> ชื่อไฟล์ที่บันทึกแล้ว
     */
    private function storeUploadedContractFiles(Request $request): array
    {
        $files = $request->file('attachments');
        if ($files === null) {
            return [];
        }
        if (! is_array($files)) {
            $files = [$files];
        }
        $names = [];
        foreach ($files as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }
            $extension = $file->getClientOriginalExtension();
            $name = Str::uuid() . '.' . $extension;
            $file->storeAs('upload/contract', $name, 'public');
            $names[] = $name;
        }

        return $names;
    }

    private function deleteStoredContractAttachments(Contract $contract): void
    {
        foreach ($contract->attachmentList() as $name) {
            $path = 'upload/contract/' . $name;
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }
    }

    public function findContractForParentOrFail(int $id, int $parentId): Contract
    {
        return $this->contractRepository->findContractForParentOrFail($id, $parentId);
    }

    public function findContractWithUsedDataForParentOrFail(int $id, int $parentId): Contract
    {
        return $this->contractRepository->findContractWithUsedDataForParentOrFail($id, $parentId);
    }
}
