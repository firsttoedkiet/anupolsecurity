<?php

namespace App\Services;

use App\Models\WebsiteQuoteRequest;
use App\Repositories\WebsiteQuoteRequestRepository;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class WebsiteQuoteRequestService
{
    public function __construct(
        protected WebsiteQuoteRequestRepository $websiteQuoteRequestRepository,
    ) {
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function validateAndCreate(array $input): WebsiteQuoteRequest
    {
        $data = $this->validated($input);

        return $this->websiteQuoteRequestRepository->create($data);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function validateAndUpdate(WebsiteQuoteRequest $model, array $input): void
    {
        $data = $this->validated($input);
        $this->websiteQuoteRequestRepository->update($model, $data);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    protected function validated(array $input): array
    {
        $validator = Validator::make($input, [
            'subject' => 'required|string|max:255',
            'name' => 'required|string|max:200',
            'company_name' => 'required|string|max:200',
            'phone' => 'required|string|max:50',
            'place_type' => 'required|string|max:120',
            'message' => 'nullable|string|max:65535',
            'ip_address' => 'nullable|string|max:45',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        /** @var array<string, mixed> $data */
        $data = $validator->validated();

        foreach (['subject', 'name', 'company_name', 'phone', 'place_type', 'message', 'ip_address'] as $key) {
            if (array_key_exists($key, $data) && $data[$key] === '') {
                $data[$key] = null;
            }
        }

        return $data;
    }

    /**
     * @return array<int, array<int, string|int|null>>
     */
    public function buildExportRows(): array
    {
        return $this->websiteQuoteRequestRepository->listLatest()
            ->map(function (WebsiteQuoteRequest $row): array {
                return [
                    $row->id,
                    $row->name,
                    $row->company_name,
                    $row->phone,
                    $row->place_type,
                    $row->subject,
                    $row->message,
                    $row->ip_address,
                    $row->created_at?->format('d/m/Y H:i'),
                    $row->updated_at?->format('d/m/Y H:i'),
                ];
            })
            ->all();
    }
}
