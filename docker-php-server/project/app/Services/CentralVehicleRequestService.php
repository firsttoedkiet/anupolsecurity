<?php

namespace App\Services;

use App\Models\CentralVehicleRequest;
use App\Repositories\CentralVehicleRequestRepository;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidatorInstance;

class CentralVehicleRequestService
{
    public static function defaultAddressTo(): string
    {
        $v = env('CENTRAL_VEHICLE_REQUEST_DEFAULT_ADDRESS_TO');

        return is_string($v) && $v !== '' ? $v : 'กรรมการผู้จัดการ';
    }

    public static function defaultDriverPosition(): string
    {
        $v = env('CENTRAL_VEHICLE_REQUEST_DEFAULT_DRIVER_POSITION');

        return is_string($v) && $v !== '' ? $v : 'พนักงานขับรถยนต์';
    }

    public static function defaultMdPrintedName(): string
    {
        $v = env('CENTRAL_VEHICLE_REQUEST_DEFAULT_MD_NAME');

        return is_string($v) && $v !== '' ? $v : '';
    }

    public function __construct(
        protected CentralVehicleRequestRepository $repository
    ) {
    }

    public function findForParent(int $id, int $parentId): ?CentralVehicleRequest
    {
        return $this->repository->findForParent($id, $parentId);
    }

    /**
     * @return LengthAwarePaginator<int, CentralVehicleRequest>
     */
    public function paginateForIndex(int $parentId): LengthAwarePaginator
    {
        return $this->repository->paginateForParent($parentId);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function validateStore(array $data): ValidatorInstance
    {
        return $this->makeValidator($this->preparePayload($data));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function validateUpdate(array $data): ValidatorInstance
    {
        return $this->makeValidator($this->preparePayload($data));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function preparePayload(array $data): array
    {
        $data['trip_purpose'] = isset($data['trip_purpose']) ? strip_tags((string) $data['trip_purpose']) : null;
        $data['remarks'] = isset($data['remarks']) ? strip_tags((string) $data['remarks']) : null;

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function makeValidator(array $data): ValidatorInstance
    {
        $dateOrNull = ['nullable', 'date'];
        $decimalKm = ['nullable', 'numeric', 'min:0', 'max:999999999'];

        return Validator::make($data, array_merge([
            'request_date' => 'required|date',
            'address_to' => 'nullable|string|max:255',
            'address_via' => 'nullable|string|max:255',
            'requester_name' => 'required|string|max:255',
            'requester_position' => 'nullable|string|max:255',
            'destination' => 'required|string|max:500',
            'trip_purpose' => 'nullable|string|max:5000',
            'passenger_count' => 'nullable|integer|min:1|max:65535',

            'depart_date' => $dateOrNull,
            'depart_time' => ['nullable', 'regex:/^\d{1,2}:\d{2}$/'],
            'depart_odometer_km' => $decimalKm,

            'return_date' => $dateOrNull,
            'return_time' => ['nullable', 'regex:/^\d{1,2}:\d{2}$/'],
            'return_odometer_km' => $decimalKm,

            'signer_requester_name' => 'nullable|string|max:255',
            'signer_requester_date' => $dateOrNull,
            'signer_driver_name' => 'nullable|string|max:255',
            'signer_driver_position' => 'nullable|string|max:255',
            'signer_driver_date' => $dateOrNull,
            'signer_supervisor_name' => 'nullable|string|max:255',
            'signer_supervisor_position' => 'nullable|string|max:255',
            'signer_supervisor_date' => $dateOrNull,
            'signer_md_name' => 'nullable|string|max:255',
            'signer_md_position' => 'nullable|string|max:255',
            'signer_md_company_line' => 'nullable|string|max:500',
            'signer_md_date' => $dateOrNull,
            'remarks' => 'nullable|string|max:10000',
        ], CentralVehicleRequestSignatureImageService::inlineSignatureRules()));
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function create(array $validated, int $parentId, int $userId): CentralVehicleRequest
    {
        $strip = CentralVehicleRequestSignatureImageService::signatureInputKeys();
        $header = Arr::except($validated, $strip);
        $header = $this->sanitizeStrings($header);

        $row = new CentralVehicleRequest();
        $row->fill($header);
        $row->document_no = CentralVehicleRequest::generateDocumentNo($parentId);
        $row->parent_id = $parentId;
        $row->created_by = $userId;
        $row->save();

        return $row->fresh();
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function update(CentralVehicleRequest $row, array $validated): CentralVehicleRequest
    {
        $strip = CentralVehicleRequestSignatureImageService::signatureInputKeys();
        $header = Arr::except($validated, $strip);
        $header = $this->sanitizeStrings($header);

        $row->fill($header);
        $row->save();

        return $row->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function sanitizeStrings(array $data): array
    {
        $keys = [
            'address_to', 'address_via', 'requester_name', 'requester_position',
            'destination', 'trip_purpose',
            'signer_requester_name', 'signer_driver_name', 'signer_driver_position',
            'signer_supervisor_name', 'signer_supervisor_position',
            'signer_md_name', 'signer_md_position', 'signer_md_company_line', 'remarks',
        ];
        foreach ($keys as $key) {
            if (! isset($data[$key]) || ! is_string($data[$key])) {
                continue;
            }
            $data[$key] = strip_tags(trim($data[$key]));
            if ($data[$key] === '') {
                $data[$key] = null;
            }
        }

        foreach (['depart_odometer_km', 'return_odometer_km'] as $km) {
            if (isset($data[$km]) && $data[$km] !== null && $data[$km] !== '') {
                $data[$km] = round((float) $data[$km], 1);
            } else {
                $data[$km] = null;
            }
        }

        foreach (['signer_requester_date', 'signer_driver_date', 'signer_supervisor_date', 'signer_md_date'] as $dKey) {
            if (isset($data[$dKey]) && ($data[$dKey] === '' || $data[$dKey] === null)) {
                $data[$dKey] = null;
            }
        }

        foreach (['depart_date', 'return_date'] as $dKey) {
            if (isset($data[$dKey]) && ($data[$dKey] === '' || $data[$dKey] === null)) {
                $data[$dKey] = null;
            }
        }

        foreach (['passenger_count'] as $nKey) {
            if (isset($data[$nKey]) && $data[$nKey] === '') {
                $data[$nKey] = null;
            }
        }

        foreach (['depart_time', 'return_time'] as $tKey) {
            if (isset($data[$tKey])) {
                if (! is_string($data[$tKey]) || trim($data[$tKey]) === '') {
                    $data[$tKey] = null;
                } else {
                    $data[$tKey] = Carbon::parse('2000-01-01 '.$data[$tKey])->format('H:i');
                }
            }
        }

        return $data;
    }
}
