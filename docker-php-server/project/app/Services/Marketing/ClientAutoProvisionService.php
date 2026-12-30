<?php

namespace App\Services\Marketing;

use App\Models\Client;
use App\Models\ClientLocation;
use App\Models\Contract;
use App\Models\Quotation;
use App\Models\SecurityEmploymentContract;
use App\Models\SiteSurveyInfo;
use App\Models\User;
use App\Models\WebsiteQuoteRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * MWF-01: ลูกค้าลงนามสัญญาแล้ว ให้มีข้อมูลลูกค้าปัจจุบันและหน้างานครบ และผูกกลับไปที่สัญญากับลูกค้าเป้าหมาย
 *
 * เรียกซ้ำได้: ถ้ามีลูกค้าหรือหน้างานเดิมจะใช้ของเดิม และเติมเฉพาะช่องที่ยังว่าง
 */
class ClientAutoProvisionService
{
    public function provision(SecurityEmploymentContract $contract): Client
    {
        return DB::transaction(function () use ($contract) {
            SecurityEmploymentContract::whereKey($contract->id)->lockForUpdate()->first();
            $contract->loadMissing('quotation.siteSurvey.lead');

            $quotation = $contract->quotation;
            $survey = $quotation?->siteSurvey;
            $lead = $survey?->lead ?? ($quotation
                ? WebsiteQuoteRequest::where('converted_quotation_id', $quotation->id)->first()
                : null);

            $client = $this->findExisting($contract, $quotation, $survey, $lead)
                ?? $this->create($contract, $quotation, $survey, $lead);
            $this->fillClient($client, $contract, $quotation, $survey, $lead);
            $location = $this->resolveLocation($client, $contract, $survey);

            $contract->client_id = $client->id;
            $contract->employer_client_location_id = $location->id;
            $contract->save();

            if ($lead) {
                $lead->status = WebsiteQuoteRequest::STATUS_WON;
                $lead->deal_stage = 'signed';
                $lead->converted_client_id = $client->id;
                $lead->converted_quotation_id ??= $quotation?->id;
                $lead->save();
            }

            return $client;
        }, 3);
    }

    private function findExisting(SecurityEmploymentContract $contract, ?Quotation $quotation, ?SiteSurveyInfo $survey, ?WebsiteQuoteRequest $lead): ?Client
    {
        $clients = fn () => Client::where('parent_id', $contract->parent_id);

        foreach ([$contract->client_id, $survey?->client_id, $lead?->converted_client_id] as $id) {
            if ($id && $found = $clients()->find($id)) {
                return $found;
            }
        }
        // ใบเสนอราคาเก็บรหัสผู้ใช้ของลูกค้า ใบเก่าบางใบเก็บรหัสข้อมูลลูกค้า
        if ($quotation?->client_id) {
            $found = $clients()->where('user_id', $quotation->client_id)->first() ?? $clients()->find($quotation->client_id);
            if ($found) {
                return $found;
            }
        }

        $email = $this->email($quotation);
        $name = $this->companyName($contract, $quotation, $survey, $lead);
        $users = fn () => User::where('parent_id', $contract->parent_id)->where('type', 'client');
        $user = ($email ? $users()->where('email', $email)->first() : null)
            ?? $users()->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])->first();

        return $user
            ? ($clients()->where('user_id', $user->id)->first() ?? $this->newClient($user, (int) $contract->parent_id))
            : null;
    }

    private function create(SecurityEmploymentContract $contract, ?Quotation $quotation, ?SiteSurveyInfo $survey, ?WebsiteQuoteRequest $lead): Client
    {
        $parentId = (int) $contract->parent_id;
        $email = $this->email($quotation);

        $user = new User();
        $user->name = $this->companyName($contract, $quotation, $survey, $lead);
        // อีเมลใช้ซ้ำกับบัญชีอื่นไม่ได้ ถ้าซ้ำให้เว้นไว้แล้วแก้ภายหลังได้
        $user->email = $email && !User::where('email', $email)->exists() ? $email : null;
        $user->phone_number = $this->phone($survey, $lead);
        $user->password = Hash::make(Str::random(32));
        $user->type = 'client';
        $user->profile = 'avatar.jpg';
        $user->lang = 'thai';
        $user->parent_id = $parentId;
        $user->email_verified_at = $user->email ? now() : null;
        $user->save();
        if ($role = Role::where('parent_id', $parentId)->where('name', 'client')->first()) {
            $user->assignRole($role);
        }

        $document = new Contract();
        $document->user_id = $user->id;
        $document->parent_id = $parentId;
        $document->save();

        return $this->newClient($user, $parentId);
    }

    private function newClient(User $user, int $parentId): Client
    {
        $client = new Client();
        $client->user_id = $user->id;
        $client->parent_id = $parentId;
        $client->client_id = ((int) Client::where('parent_id', $parentId)->lockForUpdate()->max('client_id')) + 1;
        $client->save();

        return $client;
    }

    private function fillClient(Client $client, SecurityEmploymentContract $contract, ?Quotation $quotation, ?SiteSurveyInfo $survey, ?WebsiteQuoteRequest $lead): void
    {
        $placeType = $survey?->establishment_type ?: ($quotation?->location_type ?: $lead?->place_type);
        $values = [
            'address' => $this->firstText($contract->employer_address, $quotation?->office_address, $contract->site_location_detail),
            'tax_id' => $this->firstText($quotation?->tax_id),
            'contact_person' => $this->firstText($quotation?->contact_person, $survey?->contact_person, $lead?->name, $contract->employer_rep_name),
            'contact_phone' => $this->phone($survey, $lead),
            'authorized_signatory_name' => $this->firstText($contract->employer_rep_name),
            'authorized_signatory_title' => $this->firstText($contract->employer_rep_title),
            'latitude' => $survey?->latitude,
            'longitude' => $survey?->longitude,
            'contract_start_date' => $contract->contract_start_date?->toDateString(),
            'contract_notes' => $placeType ? __('ประเภทสถานที่') . ': ' . $placeType : null,
        ];
        foreach ($values as $column => $value) {
            if ($value !== null && $this->firstText($client->{$column}) === null) {
                $client->{$column} = $value;
            }
        }

        $end = $contract->contract_end_date;
        if ($end && (!$client->contract_end_date || Carbon::parse($client->contract_end_date)->lt($end))) {
            $client->contract_end_date = $end->toDateString();
        }
        // เงื่อนไขวางบิลล่าสุดที่ตกลงในสัญญาแทนค่าเดิมของลูกค้า
        foreach (['billing_cycle', 'billing_day', 'billing_condition'] as $column) {
            $value = $contract->{$column} ?: $quotation?->{$column};
            if ($value) {
                $client->{$column} = $value;
            }
        }
        $client->contract_status = 'Runing';
        $client->save();
    }

    private function resolveLocation(Client $client, SecurityEmploymentContract $contract, ?SiteSurveyInfo $survey): ClientLocation
    {
        $locations = fn () => ClientLocation::where('parent_id', $contract->parent_id)->where('client_id', $client->id);
        foreach ([$contract->employer_client_location_id, $survey?->client_location_id] as $id) {
            if ($id && $found = $locations()->find($id)) {
                return $found;
            }
        }

        $address = $this->firstText($contract->site_location_detail, $survey?->location, $contract->employer_address) ?? '-';
        $siteName = Str::limit($this->firstText($survey?->establishment_name, $contract->site_location_detail, $contract->employer_company_name) ?? '-', 185);

        return $locations()->where('site_name', $siteName)->first()
            ?? ClientLocation::create([
                'parent_id' => $contract->parent_id,
                'client_id' => $client->id,
                'site_name' => $siteName,
                'location' => $address,
                'latitude' => $survey?->latitude,
                'longitude' => $survey?->longitude,
            ]);
    }

    private function companyName(SecurityEmploymentContract $contract, ?Quotation $quotation, ?SiteSurveyInfo $survey, ?WebsiteQuoteRequest $lead): string
    {
        return $this->firstText(
            $contract->employer_company_name,
            $quotation?->customer_name,
            $lead?->company_name,
            $survey?->establishment_name,
            $lead?->name
        ) ?? $contract->contract_no;
    }

    private function phone(?SiteSurveyInfo $survey, ?WebsiteQuoteRequest $lead): ?string
    {
        return $this->firstText($survey?->contact_phone, $survey?->representative_phone, $lead?->phone);
    }

    private function email(?Quotation $quotation): ?string
    {
        $email = $this->firstText($quotation?->email);

        return $email && filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    /** ข้อความแรกที่กรอกจริง ("-" ถือว่ายังไม่กรอก) */
    private function firstText(mixed ...$values): ?string
    {
        foreach ($values as $value) {
            $text = trim((string) $value);
            if ($text !== '' && $text !== '-') {
                return $text;
            }
        }

        return null;
    }
}
