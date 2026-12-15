<?php

namespace App\Services;

use App\Models\ClientLocation;
use App\Models\User;

class ClientMapPinsService
{
    /**
     * รวบรวมพิกัดที่ปักหมุดทั้งหมดของลูกค้า (ที่อยู่หลัก + ไซต์ + ไซต์ย่อย) สำหรับแสดงบนแผนที่
     *
     * @return array<int, array{lat: float, lng: float, label: string, title: string, detail_rows: array<int, array{label: string, value: string}>, radius: int|null, kind: string, marker_label?: string}>
     */
    public function pinsForUser(User $user): array
    {
        if ((int) $user->parent_id !== (int) parentId() || $user->type !== 'client') {
            return [];
        }

        $detail = $user->clients;
        if ($detail === null) {
            return [];
        }

        $pins = [];

        $mainLat = $this->parseCoordinate($detail->latitude);
        $mainLng = $this->parseCoordinate($detail->longitude);
        if ($mainLat !== null && $mainLng !== null) {
            $detailRows = [];
            $addr = trim((string) ($detail->address ?? ''));
            if ($addr !== '') {
                $detailRows[] = ['label' => __('Address'), 'value' => $addr];
            }
            $detailRows[] = ['label' => __('Latitude'), 'value' => $this->formatCoord($mainLat)];
            $detailRows[] = ['label' => __('Longitude'), 'value' => $this->formatCoord($mainLng)];

            $pins[] = [
                'lat' => $mainLat,
                'lng' => $mainLng,
                'label' => $user->name . ' — ' . __('Client primary location'),
                'title' => $user->name,
                'detail_rows' => $detailRows,
                'radius' => null,
                'kind' => 'client',
            ];
        }

        /** @var \Illuminate\Support\Collection<int, ClientLocation> $locations */
        $locations = $detail->relationLoaded('location')
            ? $detail->location
            : $detail->location()->orderBy('id')->get();

        foreach ($locations as $loc) {
            $siteLat = $this->parseCoordinate($loc->latitude);
            $siteLng = $this->parseCoordinate($loc->longitude);
            if ($siteLat !== null && $siteLng !== null) {
                $radius = $loc->radius !== null ? (int) $loc->radius : null;
                if ($radius !== null && $radius < 1) {
                    $radius = null;
                }
                $siteTitle = (string) ($loc->site_name ?: __('Site'));
                $siteDetailRows = [];
                $instr = trim((string) ($loc->site_instruction ?? ''));
                if ($instr !== '') {
                    $siteDetailRows[] = ['label' => __('Site Instruction'), 'value' => $instr];
                }
                if ($radius !== null) {
                    $siteDetailRows[] = ['label' => __('Radius (m)'), 'value' => (string) $radius];
                }
                $siteDetailRows[] = ['label' => __('Latitude'), 'value' => $this->formatCoord($siteLat)];
                $siteDetailRows[] = ['label' => __('Longitude'), 'value' => $this->formatCoord($siteLng)];

                $pins[] = [
                    'lat' => $siteLat,
                    'lng' => $siteLng,
                    'label' => $siteTitle,
                    'title' => $siteTitle,
                    'detail_rows' => $siteDetailRows,
                    'radius' => $radius,
                    'kind' => 'site',
                ];
            }

            $subSites = is_array($loc->sub_sites) ? $loc->sub_sites : [];
            $subPointNumber = 0;
            foreach ($subSites as $sub) {
                if (!is_array($sub)) {
                    continue;
                }
                $subLat = $this->parseCoordinate($sub['latitude'] ?? null);
                $subLng = $this->parseCoordinate($sub['longitude'] ?? null);
                if ($subLat === null || $subLng === null) {
                    continue;
                }
                $subPointNumber++;
                $subRadius = isset($sub['radius']) && $sub['radius'] !== '' && $sub['radius'] !== null
                    ? (int) $sub['radius']
                    : null;
                if ($subRadius !== null && $subRadius < 1) {
                    $subRadius = null;
                }
                $subName = trim((string) ($sub['sub_site_name'] ?? ''));
                $pointPrefix = __('Map point :num', ['num' => $subPointNumber]);
                $subTitle = $subName !== '' ? $pointPrefix . ' — ' . $subName : $pointPrefix;
                $subInstruction = trim((string) ($sub['site_instruction'] ?? ''));
                $subDetailRows = [];
                $parentSite = trim((string) ($loc->site_name ?? ''));
                if ($parentSite !== '') {
                    $subDetailRows[] = ['label' => __('Main site'), 'value' => $parentSite];
                }
                $subDetailRows[] = ['label' => __('Point number'), 'value' => (string) $subPointNumber];
                if ($subInstruction !== '') {
                    $subDetailRows[] = ['label' => __('Site Instruction'), 'value' => $subInstruction];
                }
                if ($subRadius !== null) {
                    $subDetailRows[] = ['label' => __('Radius (m)'), 'value' => (string) $subRadius];
                }
                $subDetailRows[] = ['label' => __('Latitude'), 'value' => $this->formatCoord($subLat)];
                $subDetailRows[] = ['label' => __('Longitude'), 'value' => $this->formatCoord($subLng)];

                $pins[] = [
                    'lat' => $subLat,
                    'lng' => $subLng,
                    'label' => '↳ ' . $subTitle,
                    'title' => $subTitle,
                    'detail_rows' => $subDetailRows,
                    'radius' => $subRadius,
                    'kind' => 'sub',
                    'marker_label' => (string) $subPointNumber,
                ];
            }
        }

        return $pins;
    }

    /**
     * รวมพิกัดทุกจุดของลูกค้าทั้งหมดใน tenant (ที่อยู่หลัก + ไซต์ + ไซต์ย่อย) สำหรับแผนที่ภาพรวม
     *
     * @param  array{client_ids?: array<int>, parameter_zone_id?: int|null, kinds?: array<int, string>|null}  $filters  kinds=null = ไม่กรองประเภท, kinds=[] = ไม่มีจุดใดแสดง
     * @return array<int, array{lat: float, lng: float, label: string, title: string, detail_rows: array<int, array{label: string, value: string}>, radius: int|null, kind: string, marker_label?: string}>
     */
    public function pinsForAllClients(int $parentId, array $filters = []): array
    {
        $clientIds = isset($filters['client_ids']) && is_array($filters['client_ids'])
            ? array_values(array_unique(array_map('intval', $filters['client_ids'])))
            : [];
        $zoneId = isset($filters['parameter_zone_id']) ? $filters['parameter_zone_id'] : null;
        $zoneId = is_int($zoneId) && $zoneId > 0 ? $zoneId : null;
        $kindsParam = array_key_exists('kinds', $filters) ? $filters['kinds'] : null;
        if (is_array($kindsParam) && $kindsParam === []) {
            return [];
        }
        $kinds = is_array($kindsParam)
            ? array_values(array_intersect(['client', 'site', 'sub'], $kindsParam))
            : [];

        $query = User::where('parent_id', $parentId)
            ->where('type', 'client');

        if ($zoneId !== null) {
            $query->whereHas('clients', static function ($q) use ($zoneId): void {
                $q->where('parameter_zone_id', $zoneId);
            });
        }

        if ($clientIds !== []) {
            $query->whereIn('id', $clientIds);
        }

        $users = $query
            ->with([
                'clients' => static function ($q): void {
                    $q->with(['location' => static function ($q2): void {
                        $q2->orderBy('id');
                    }]);
                },
            ])
            ->orderBy('id')
            ->get();

        $all = [];
        foreach ($users as $user) {
            $all = array_merge($all, $this->pinsForUser($user));
        }

        if ($kindsParam !== null && $kinds !== []) {
            $all = array_values(array_filter($all, static function (array $p) use ($kinds): bool {
                return isset($p['kind']) && in_array($p['kind'], $kinds, true);
            }));
        }

        return $all;
    }

    /**
     * พิกัดสำหรับแผนที่เฉพาะไซต์หลักหนึ่งแห่งของลูกค้า (ที่อยู่หลัก + ไซต์นี้ + ไซต์ย่อยของไซต์นี้)
     *
     * @param  array<string>|null  $kinds  null = ทุกประเภท (client, site, sub), array ว่าง = ไม่แสดงจุดใด
     * @return array<int, array{lat: float, lng: float, label: string, title: string, detail_rows: array<int, array{label: string, value: string}>, radius: int|null, kind: string, marker_label?: string}>
     */
    public function pinsForClientLocationContext(ClientLocation $location, User $clientUser, ?array $kinds = null): array
    {
        $parentId = (int) parentId();
        if ((int) $clientUser->parent_id !== $parentId || $clientUser->type !== 'client') {
            return [];
        }

        $detail = $clientUser->clients;
        if ($detail === null || (int) $location->client_id !== (int) $detail->id) {
            return [];
        }

        if (is_array($kinds) && $kinds === []) {
            return [];
        }

        $allow = $kinds === null
            ? ['client', 'site', 'sub']
            : array_values(array_intersect(['client', 'site', 'sub'], $kinds));

        $pins = [];

        if (in_array('client', $allow, true)) {
            $mainLat = $this->parseCoordinate($detail->latitude);
            $mainLng = $this->parseCoordinate($detail->longitude);
            if ($mainLat !== null && $mainLng !== null) {
                $detailRows = [];
                $addr = trim((string) ($detail->address ?? ''));
                if ($addr !== '') {
                    $detailRows[] = ['label' => __('Address'), 'value' => $addr];
                }
                $detailRows[] = ['label' => __('Latitude'), 'value' => $this->formatCoord($mainLat)];
                $detailRows[] = ['label' => __('Longitude'), 'value' => $this->formatCoord($mainLng)];

                $pins[] = [
                    'lat' => $mainLat,
                    'lng' => $mainLng,
                    'label' => $clientUser->name.' — '.__('Client primary location'),
                    'title' => $clientUser->name,
                    'detail_rows' => $detailRows,
                    'radius' => null,
                    'kind' => 'client',
                ];
            }
        }

        if (in_array('site', $allow, true)) {
            $siteLat = $this->parseCoordinate($location->latitude);
            $siteLng = $this->parseCoordinate($location->longitude);
            if ($siteLat !== null && $siteLng !== null) {
                $radius = $location->radius !== null ? (int) $location->radius : null;
                if ($radius !== null && $radius < 1) {
                    $radius = null;
                }
                $siteTitle = (string) ($location->site_name ?: __('Site'));
                $siteDetailRows = [];
                $instr = trim((string) ($location->site_instruction ?? ''));
                if ($instr !== '') {
                    $siteDetailRows[] = ['label' => __('Site Instruction'), 'value' => $instr];
                }
                if ($radius !== null) {
                    $siteDetailRows[] = ['label' => __('Radius (m)'), 'value' => (string) $radius];
                }
                $siteDetailRows[] = ['label' => __('Latitude'), 'value' => $this->formatCoord($siteLat)];
                $siteDetailRows[] = ['label' => __('Longitude'), 'value' => $this->formatCoord($siteLng)];

                $pins[] = [
                    'lat' => $siteLat,
                    'lng' => $siteLng,
                    'label' => $siteTitle,
                    'title' => $siteTitle,
                    'detail_rows' => $siteDetailRows,
                    'radius' => $radius,
                    'kind' => 'site',
                ];
            }
        }

        if (in_array('sub', $allow, true)) {
            $subSites = is_array($location->sub_sites) ? $location->sub_sites : [];
            $subPointNumber = 0;
            foreach ($subSites as $sub) {
                if (! is_array($sub)) {
                    continue;
                }
                $subLat = $this->parseCoordinate($sub['latitude'] ?? null);
                $subLng = $this->parseCoordinate($sub['longitude'] ?? null);
                if ($subLat === null || $subLng === null) {
                    continue;
                }
                $subPointNumber++;
                $subRadius = isset($sub['radius']) && $sub['radius'] !== '' && $sub['radius'] !== null
                    ? (int) $sub['radius']
                    : null;
                if ($subRadius !== null && $subRadius < 1) {
                    $subRadius = null;
                }
                $subName = trim((string) ($sub['sub_site_name'] ?? ''));
                $pointPrefix = __('Map point :num', ['num' => $subPointNumber]);
                $subTitle = $subName !== '' ? $pointPrefix.' — '.$subName : $pointPrefix;
                $subInstruction = trim((string) ($sub['site_instruction'] ?? ''));
                $subDetailRows = [];
                $parentSite = trim((string) ($location->site_name ?? ''));
                if ($parentSite !== '') {
                    $subDetailRows[] = ['label' => __('Main site'), 'value' => $parentSite];
                }
                $subDetailRows[] = ['label' => __('Point number'), 'value' => (string) $subPointNumber];
                if ($subInstruction !== '') {
                    $subDetailRows[] = ['label' => __('Site Instruction'), 'value' => $subInstruction];
                }
                if ($subRadius !== null) {
                    $subDetailRows[] = ['label' => __('Radius (m)'), 'value' => (string) $subRadius];
                }
                $subDetailRows[] = ['label' => __('Latitude'), 'value' => $this->formatCoord($subLat)];
                $subDetailRows[] = ['label' => __('Longitude'), 'value' => $this->formatCoord($subLng)];

                $pins[] = [
                    'lat' => $subLat,
                    'lng' => $subLng,
                    'label' => '↳ '.$subTitle,
                    'title' => $subTitle,
                    'detail_rows' => $subDetailRows,
                    'radius' => $subRadius,
                    'kind' => 'sub',
                    'marker_label' => (string) $subPointNumber,
                ];
            }
        }

        return $pins;
    }

    private function formatCoord(float $v): string
    {
        return number_format($v, 8, '.', '');
    }

    private function parseCoordinate(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_array($value)) {
            return null;
        }
        $f = filter_var($value, FILTER_VALIDATE_FLOAT);
        if ($f === false) {
            return null;
        }
        if (!is_finite($f)) {
            return null;
        }
        return $f;
    }
}
