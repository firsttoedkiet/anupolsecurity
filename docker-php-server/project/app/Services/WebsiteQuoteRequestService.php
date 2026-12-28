<?php

namespace App\Services;

use App\Models\User;
use App\Models\WebsiteQuoteRequest;
use App\Repositories\WebsiteQuoteRequestRepository;
use App\Services\Marketing\UserNotificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class WebsiteQuoteRequestService
{
    public function __construct(
        protected WebsiteQuoteRequestRepository $websiteQuoteRequestRepository,
        protected ?UserNotificationService $userNotificationService = null,
    ) {
        $this->userNotificationService = $this->userNotificationService ?? app(UserNotificationService::class);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function validateAndCreate(array $input): WebsiteQuoteRequest
    {
        $this->guardHoneypot($input);

        $data = $this->validated($input);

        if (Schema::hasColumn('website_quote_requests', 'lead_channel') && empty($data['lead_channel'])) {
            $data['lead_channel'] = 'website';
        }
        if (Schema::hasColumn('website_quote_requests', 'status') && empty($data['status'])) {
            $data['status'] = WebsiteQuoteRequest::STATUS_NEW;
        }
        if (Schema::hasColumn('website_quote_requests', 'deal_stage') && empty($data['deal_stage'])) {
            $data['deal_stage'] = 'lead';
        }

        $lead = $this->websiteQuoteRequestRepository->create($data);

        $this->dispatchNewLeadNotification($lead);

        return $lead;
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
     * Anti-spam honeypot check (MK-11 AC4): hidden field must remain empty.
     *
     * @param  array<string, mixed>  $input
     */
    protected function guardHoneypot(array $input): void
    {
        $field = (string) config('marketing.honeypot_field', 'website_url_hp');
        $value = $input[$field] ?? null;

        if ($value !== null && trim((string) $value) !== '') {
            $validator = Validator::make([], []);
            $validator->errors()->add($field, __('Spam submission detected.'));

            throw new ValidationException($validator);
        }
    }

    protected function dispatchNewLeadNotification(WebsiteQuoteRequest $lead): void
    {
        if (!Schema::hasTable('user_notifications')) {
            return;
        }

        $parentId = $this->resolveParentId();
        $actionUrl = $this->resolveLeadActionUrl((int) $lead->id);

        $title = __('New Website Lead') . ': ' . ($lead->company_name ?: $lead->name);
        $body = trim(($lead->subject ?? '') . ' | ' . ($lead->name ?? '') . ' (' . ($lead->phone ?? '') . ')');

        $this->userNotificationService->sendToRole(
            $parentId,
            'Marketing',
            'website_lead_created',
            $title,
            $body,
            $actionUrl,
            'website_quote_requests',
            (int) $lead->id
        );
    }

    protected function resolveParentId(): int
    {
        $user = Auth::user();
        if ($user instanceof User) {
            if (method_exists($user, 'parentId')) {
                return (int) $user->parentId();
            }

            return (int) ($user->parent_id ?: $user->id);
        }

        $ownerId = User::query()->where('type', 'owner')->value('id');

        return $ownerId ? (int) $ownerId : 2;
    }

    protected function resolveLeadActionUrl(int $leadId): string
    {
        if (\Illuminate\Support\Facades\Route::has('marketing.pipeline.show')) {
            return route('marketing.pipeline.show', $leadId);
        }

        return url('/marketing/pipeline/' . $leadId);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    protected function validated(array $input): array
    {
        $rules = [
            'subject' => 'required|string|max:255',
            'name' => 'required|string|max:200',
            'company_name' => 'required|string|max:200',
            'phone' => 'required|string|max:50',
            'place_type' => 'required|string|max:120',
            'place_type_other' => 'required_if:place_type,อื่นๆ|nullable|string|max:120',
            'message' => 'nullable|string|max:65535',
            'ip_address' => 'nullable|string|max:45',
        ];

        if (Schema::hasColumn('website_quote_requests', 'lead_channel')) {
            $rules['lead_channel'] = 'nullable|string|max:30';
        }
        if (Schema::hasColumn('website_quote_requests', 'status')) {
            $rules['status'] = 'nullable|string|max:30';
        }
        if (Schema::hasColumn('website_quote_requests', 'deal_stage')) {
            $rules['deal_stage'] = 'nullable|string|max:40';
        }

        $validator = Validator::make($input, $rules);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        /** @var array<string, mixed> $data */
        $data = $validator->validated();

        if (($data['place_type'] ?? null) === 'อื่นๆ' && isset($data['place_type_other']) && trim((string) $data['place_type_other']) !== '') {
            $data['place_type'] = trim((string) $data['place_type_other']);
        }
        unset($data['place_type_other']);

        foreach (['subject', 'name', 'company_name', 'phone', 'place_type', 'message', 'ip_address', 'lead_channel', 'status', 'deal_stage'] as $key) {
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
