<?php

namespace App\Services;

use App\Models\ClientLocation;
use App\Models\InvoiceNew;
use App\Models\Leave;
use App\Models\ParameterZone;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Quotation;
use App\Models\Receipt;
use App\Models\Scheduling;
use App\Models\SecurityEmploymentContract;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;

class GlobalSearchService
{
    private const MIN_LENGTH = 2;

  /**
   * @return array{query: string, total: int, groups: list<array{type: string, label: string, items: list<array<string, mixed>>}>}
   */
    public function search(User $user, string $rawQuery, int $limitPerGroup = 8): array
    {
        $query = trim($rawQuery);
        if (mb_strlen($query) < self::MIN_LENGTH) {
            return ['query' => $query, 'total' => 0, 'groups' => []];
        }

        $parentId = parentId();
        $like = '%' . addcslashes($query, '%_\\') . '%';
        $groups = [];
        $total = 0;

        if ($user->can('manage client') && $user->type !== 'client') {
            $items = $this->searchClients($user, $parentId, $like, $limitPerGroup);
            if ($items !== []) {
                $groups[] = [
                    'type' => 'client',
                    'label' => __('global_search.group_client'),
                    'items' => $items,
                ];
                $total += count($items);
            }
        }

        if ($user->type === 'client' && $user->can('show client')) {
            $self = $this->clientItemIfMatches($user, $like);
            if ($self !== null) {
                $groups[] = [
                    'type' => 'client',
                    'label' => __('global_search.group_client'),
                    'items' => [$self],
                ];
                $total++;
            }
        }

        if ($user->can('manage parameter zone') || $user->can('manage client')) {
            $siteItems = array_merge(
                $user->can('manage parameter zone') ? $this->searchParameterZones($parentId, $like, $limitPerGroup) : [],
                $this->searchClientLocations($user, $parentId, $like, $limitPerGroup)
            );
            $siteItems = array_slice($siteItems, 0, $limitPerGroup);
            if ($siteItems !== []) {
                $groups[] = [
                    'type' => 'site',
                    'label' => __('global_search.group_site'),
                    'items' => $siteItems,
                ];
                $total += count($siteItems);
            }
        }

        if ($user->can('manage guard')) {
            $items = $this->searchGuards($user, $parentId, $like, $limitPerGroup);
            if ($items !== []) {
                $groups[] = [
                    'type' => 'guard',
                    'label' => __('global_search.group_guard'),
                    'items' => $items,
                ];
                $total += count($items);
            }
        }

        if ($user->can('manage user') && $user->type !== 'client') {
            $items = $this->searchStaffUsers($user, $parentId, $like, $limitPerGroup);
            if ($items !== []) {
                $groups[] = [
                    'type' => 'staff',
                    'label' => __('global_search.group_staff'),
                    'items' => $items,
                ];
                $total += count($items);
            }
        }

        // TOR SYS-14: ขยายเอกสารที่ค้นหาได้ — quotation / PR / PO / ใบเสร็จ / ใบลา
        $perDoc = max(4, intdiv($limitPerGroup, 2));
        $documentItems = array_merge(
            $user->can('manage security employment contract') ? $this->searchEmploymentContracts($parentId, $like, $perDoc) : [],
            ($user->can('manage invoice-new') || $user->can('show invoice-new'))
                ? $this->searchInvoices($user, $parentId, $like, $perDoc)
                : [],
            ($user->can('manage quotation') || $user->can('show quotation'))
                ? $this->searchQuotations($parentId, $like, $perDoc)
                : [],
            $user->can('manage purchase request') ? $this->searchPurchaseRequests($parentId, $like, $perDoc) : [],
            $user->can('manage purchase order') ? $this->searchPurchaseOrders($parentId, $like, $perDoc) : [],
            ($user->can('manage receipt') || $user->can('show receipt'))
                ? $this->searchReceipts($user, $parentId, $like, $perDoc)
                : [],
            $user->can('manage leave') ? $this->searchLeaves($parentId, $like, $perDoc) : []
        );
        $documentItems = array_slice($documentItems, 0, $limitPerGroup * 2);
        if ($documentItems !== []) {
            $groups[] = [
                'type' => 'document',
                'label' => __('global_search.group_document'),
                'items' => $documentItems,
            ];
            $total += count($documentItems);
        }

        return ['query' => $query, 'total' => $total, 'groups' => $groups];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function searchClients(User $viewer, int $parentId, string $like, int $limit): array
    {
        $users = User::query()
            ->where('parent_id', $parentId)
            ->where('type', 'client')
            ->where(function ($q) use ($like): void {
                $q->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone_number', 'like', $like);
            })
            ->orderBy('name')
            ->limit($limit)
            ->get(['id', 'name', 'email', 'phone_number']);

        if (! $viewer->can('show client')) {
            return [];
        }

        $items = [];
        foreach ($users as $client) {
            $items[] = [
                'title' => $client->name,
                'subtitle' => trim(($client->email ?? '') . ($client->phone_number ? ' · ' . $client->phone_number : '')),
                'url' => route('client.show', Crypt::encrypt($client->id)),
                'icon' => 'ti-building',
            ];
        }

        return $items;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function clientItemIfMatches(User $user, string $like): ?array
    {
        $matched = User::query()
            ->where('id', $user->id)
            ->where(function ($q) use ($like): void {
                $q->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone_number', 'like', $like);
            })
            ->exists();

        if (! $matched) {
            return null;
        }

        return [
            'title' => $user->name,
            'subtitle' => (string) ($user->email ?? ''),
            'url' => route('client.show', Crypt::encrypt($user->id)),
            'icon' => 'ti-building',
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function searchParameterZones(int $parentId, string $like, int $limit): array
    {
        $zones = ParameterZone::query()
            ->where('parent_id', $parentId)
            ->where('name', 'like', $like)
            ->orderBy('name')
            ->limit($limit)
            ->get(['id', 'name']);

        $items = [];
        foreach ($zones as $zone) {
            $items[] = [
                'title' => $zone->name,
                'subtitle' => __('global_search.subtitle_parameter_zone'),
                'url' => route('parameter-zone.show', Crypt::encrypt($zone->id)),
                'icon' => 'ti-map-pin',
            ];
        }

        return $items;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function searchClientLocations(User $user, int $parentId, string $like, int $limit): array
    {
        $builder = ClientLocation::query()
            ->with(['client.users:id,name'])
            ->where(function ($q) use ($like): void {
                $q->where('site_name', 'like', $like)
                    ->orWhere('location', 'like', $like);
            })
            ->whereHas('client', function ($q) use ($parentId, $user): void {
                $q->where('parent_id', $parentId);
                if ($user->type === 'client') {
                    $q->where('user_id', $user->id);
                }
            })
            ->orderBy('site_name')
            ->limit($limit);

        $items = [];
        foreach ($builder->get() as $loc) {
            $clientName = trim((string) ($loc->client?->users?->name ?? ''));
            $siteLabel = trim((string) ($loc->site_name ?: $loc->location ?: ''));
            $subtitle = $clientName !== '' ? $clientName . ' — ' . $siteLabel : $siteLabel;

            if ($user->can('manage parameter zone')) {
                $url = route('parameter-zone.client-location.show', Crypt::encrypt($loc->id));
            } elseif ($user->can('show client') && $loc->client?->user_id) {
                $url = route('client.show', Crypt::encrypt((int) $loc->client->user_id));
            } else {
                continue;
            }

            $items[] = [
                'title' => $siteLabel !== '' ? $siteLabel : __('Site') . ' #' . $loc->id,
                'subtitle' => $subtitle,
                'url' => $url,
                'icon' => 'ti-map-2',
            ];
        }

        return $items;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function searchGuards(User $user, int $parentId, string $like, int $limit): array
    {
        $query = User::query()
            ->where('parent_id', $parentId)
            ->whereHas('guards')
            ->where(function ($q) use ($like): void {
                $q->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone_number', 'like', $like)
                    ->orWhereHas('guards', static function ($g) use ($like): void {
                        $g->where('guard_id', 'like', $like);
                    });
            });

        $restrict = $this->guardRestrictUserIds($user, $parentId);
        if ($restrict !== null) {
            $query->whereIn('id', $restrict);
        }

        $guards = $query->with('guards:guard_id,user_id')->orderBy('name')->limit($limit)->get(['id', 'name']);

        $items = [];
        foreach ($guards as $guardUser) {
            if (! $user->can('show guard')) {
                continue;
            }
            $code = $guardUser->guards?->first()?->guard_id;
            $items[] = [
                'title' => $guardUser->name,
                'subtitle' => $code ? ('#' . $code) : '',
                'url' => route('guard.show', Crypt::encrypt($guardUser->id)),
                'icon' => 'ti-shield',
            ];
        }

        return $items;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function searchStaffUsers(User $user, int $parentId, string $like, int $limit): array
    {
        $users = User::query()
            ->where('parent_id', $parentId)
            ->whereNotIn('type', ['client', 'super admin'])
            ->whereDoesntHave('guards')
            ->where(function ($q) use ($like): void {
                $q->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone_number', 'like', $like);
            })
            ->orderBy('name')
            ->limit($limit)
            ->get(['id', 'name', 'email', 'type']);

        if (! $user->can('show user') && ! $user->can('manage user')) {
            return [];
        }

        $items = [];
        foreach ($users as $staff) {
            $items[] = [
                'title' => $staff->name,
                'subtitle' => trim(($staff->email ?? '') . ' · ' . $staff->type),
                'url' => route('users.show', encrypt($staff->id)),
                'icon' => 'ti-user',
            ];
        }

        return $items;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function searchEmploymentContracts(int $parentId, string $like, int $limit): array
    {
        $rows = SecurityEmploymentContract::query()
            ->where('parent_id', $parentId)
            ->where(function ($q) use ($like): void {
                $q->where('contract_no', 'like', $like)
                    ->orWhere('employer_company_name', 'like', $like)
                    ->orWhere('contractor_company_name', 'like', $like);
            })
            ->orderByDesc('contract_date')
            ->limit($limit)
            ->get(['id', 'contract_no', 'employer_company_name', 'contract_date']);

        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'title' => $row->contract_no ?: __('global_search.employment_contract') . ' #' . $row->id,
                'subtitle' => trim((string) ($row->employer_company_name ?? '')),
                'url' => route('security-employment-contract.show', encrypt($row->id)),
                'icon' => 'ti-file-certificate',
            ];
        }

        return $items;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function searchInvoices(User $user, int $parentId, string $like, int $limit): array
    {
        $builder = InvoiceNew::query()
            ->where('parent_id', $parentId)
            ->where(function ($q) use ($like): void {
                $q->where('ref_no', 'like', $like)
                    ->orWhere('book_no', 'like', $like)
                    ->orWhere('customer_name', 'like', $like);
            });

        if ($user->type === 'client') {
            $builder->where('client_id', $user->id);
        }

        $rows = $builder->orderByDesc('invoice_date')->limit($limit)->get(['id', 'ref_no', 'book_no', 'customer_name', 'invoice_date']);

        $items = [];
        foreach ($rows as $row) {
            $label = trim((string) ($row->ref_no ?: $row->book_no ?: ''));
            if ($label === '') {
                $label = __('Invoice') . ' #' . $row->id;
            }
            $items[] = [
                'title' => $label,
                'subtitle' => trim((string) ($row->customer_name ?? '')),
                'url' => route('invoice-new.show', Crypt::encrypt($row->id)),
                'icon' => 'ti-file-invoice',
            ];
        }

        return $items;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function searchQuotations(int $parentId, string $like, int $limit): array
    {
        $rows = Quotation::query()
            ->where('parent_id', $parentId)
            ->where(function ($q) use ($like): void {
                $q->where('quotation_prefix_id', 'like', $like)
                    ->orWhere('customer_name', 'like', $like)
                    ->orWhere('work_location', 'like', $like);
            })
            ->orderByDesc('quotation_date')
            ->limit($limit)
            ->get(['id', 'quotation_prefix_id', 'customer_name', 'quotation_date']);

        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'title' => $row->quotation_prefix_id ?: __('Quotation') . ' #' . $row->id,
                'subtitle' => trim((string) ($row->customer_name ?? '')),
                'url' => route('quotation.show', Crypt::encrypt($row->id)),
                'icon' => 'ti-file-text',
            ];
        }

        return $items;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function searchPurchaseRequests(int $parentId, string $like, int $limit): array
    {
        $rows = PurchaseRequest::query()
            ->where('parent_id', $parentId)
            ->where(function ($q) use ($like): void {
                $q->where('document_no', 'like', $like)
                    ->orWhere('reference_no', 'like', $like)
                    ->orWhere('requester_name', 'like', $like)
                    ->orWhere('department', 'like', $like);
            })
            ->orderByDesc('request_date')
            ->limit($limit)
            ->get(['id', 'document_no', 'reference_no', 'requester_name', 'status']);

        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'title' => $row->document_no ?: $row->reference_no ?: ('PR #' . $row->id),
                'subtitle' => trim((string) ($row->requester_name ?? '')) . ($row->status ? ' · ' . $row->status : ''),
                'url' => route('purchase-request.show', encrypt($row->id)),
                'icon' => 'ti-clipboard-list',
            ];
        }

        return $items;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function searchPurchaseOrders(int $parentId, string $like, int $limit): array
    {
        $rows = PurchaseOrder::query()
            ->where('parent_id', $parentId)
            ->where(function ($q) use ($like): void {
                $q->where('document_no', 'like', $like)
                    ->orWhere('reference_no', 'like', $like)
                    ->orWhere('to', 'like', $like);
            })
            ->orderByDesc('order_date')
            ->limit($limit)
            ->get(['id', 'document_no', 'reference_no', 'to', 'status']);

        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'title' => $row->document_no ?: $row->reference_no ?: ('PO #' . $row->id),
                'subtitle' => trim((string) ($row->to ?? '')) . ($row->status ? ' · ' . $row->status : ''),
                'url' => route('purchase-order.show', encrypt($row->id)),
                'icon' => 'ti-truck',
            ];
        }

        return $items;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function searchReceipts(User $user, int $parentId, string $like, int $limit): array
    {
        $builder = Receipt::query()
            ->where('parent_id', $parentId)
            ->where(function ($q) use ($like): void {
                $q->where('ref_no', 'like', $like)
                    ->orWhere('book_no', 'like', $like)
                    ->orWhere('customer_name', 'like', $like);
            });

        if ($user->type === 'client') {
            $builder->where('client_id', $user->id);
        }

        $rows = $builder->orderByDesc('receipt_date')->limit($limit)->get(['id', 'ref_no', 'book_no', 'customer_name']);

        $items = [];
        foreach ($rows as $row) {
            $label = trim((string) ($row->ref_no ?: $row->book_no ?: ''));
            $items[] = [
                'title' => $label !== '' ? $label : (__('Receipt') . ' #' . $row->id),
                'subtitle' => trim((string) ($row->customer_name ?? '')),
                'url' => route('receipt.show', Crypt::encrypt($row->id)),
                'icon' => 'ti-receipt',
            ];
        }

        return $items;
    }

    /**
     * ใบลา — guard_id คือ users.id (ไม่ใช่ guards.id); เปิดเฉพาะผู้มีสิทธิ์ manage leave
     * @return list<array<string, mixed>>
     */
    private function searchLeaves(int $parentId, string $like, int $limit): array
    {
        $rows = Leave::query()
            ->where('parent_id', $parentId)
            ->where(function ($q) use ($like): void {
                $q->where('document_number', 'like', $like)
                    ->orWhere('reason', 'like', $like)
                    ->orWhere('employee_code', 'like', $like);
            })
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get(['id', 'document_number', 'reason', 'guard_id', 'status']);

        $names = User::query()
            ->whereIn('id', $rows->pluck('guard_id')->filter()->all())
            ->pluck('name', 'id');

        $items = [];
        foreach ($rows as $row) {
            $title = trim((string) ($row->document_number ?? ''));
            if ($title === '') {
                $title = 'ใบลา #' . $row->id;
            }
            $subtitle = trim((string) ($names[$row->guard_id] ?? ''));
            if ($subtitle === '') {
                $subtitle = mb_substr(trim((string) ($row->reason ?? '')), 0, 60);
            }
            $items[] = [
                'title' => $title,
                'subtitle' => $subtitle . ($row->status ? ' · ' . $row->status : ''),
                'url' => route('leave.print', encrypt($row->id)),
                'icon' => 'ti-calendar-off',
            ];
        }

        return $items;
    }

    /**
     * @return array<int>|null
     */
    private function guardRestrictUserIds(User $user, int $parentId): ?array
    {
        if ($user->type !== 'client') {
            return null;
        }

        return Scheduling::query()
            ->where('parent_id', $parentId)
            ->where('client', $user->id)
            ->whereDate('start_date', '<=', now())
            ->whereDate('end_date', '>=', now())
            ->pluck('guard_id')
            ->all();
    }
}