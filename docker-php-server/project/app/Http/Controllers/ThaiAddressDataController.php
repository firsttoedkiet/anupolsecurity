<?php

namespace App\Http\Controllers;

use App\Support\ThaiAddressNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class ThaiAddressDataController extends Controller
{
    private const REMOTE_URL = 'https://raw.githubusercontent.com/kongvut/thai-province-data/refs/heads/master/api/latest/province_with_district_and_sub_district.json';

    private const STORAGE_PATH = 'geo/province_with_district_and_sub_district.json';

    private const NORMALIZED_STORAGE_PATH = 'geo/province_with_district_and_sub_district.normalized.json';

    public function __invoke(): JsonResponse
    {
        set_time_limit(300);

        $disk = Storage::disk('local');

        if ($disk->exists(self::NORMALIZED_STORAGE_PATH)) {
            $cached = json_decode($disk->get(self::NORMALIZED_STORAGE_PATH), true);
            if (is_array($cached) && count($cached) > 0) {
                return $this->jsonResponse($cached);
            }
        }

        $raw = $this->loadRaw($disk);
        $normalized = ThaiAddressNormalizer::normalize($raw);

        if (count($normalized) === 0) {
            abort(502, __('Unable to load Thai address data.'));
        }

        $disk->put(self::NORMALIZED_STORAGE_PATH, json_encode($normalized, JSON_UNESCAPED_UNICODE));

        return $this->jsonResponse($normalized);
    }

    /**
     * @return array<int, mixed>
     */
    private function loadRaw($disk): array
    {
        if (! $disk->exists(self::STORAGE_PATH)) {
            $disk->makeDirectory('geo');

            $response = Http::timeout(180)->get(self::REMOTE_URL);

            if (! $response->successful()) {
                abort(502, __('Unable to load Thai address data.'));
            }

            $body = $response->body();
            if ($body === '' || ! str_starts_with(ltrim($body), '[')) {
                abort(502, __('Unable to load Thai address data.'));
            }

            $disk->put(self::STORAGE_PATH, $body);
        }

        $decoded = json_decode($disk->get(self::STORAGE_PATH), true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param  array<int, array<string, mixed>>  $payload
     */
    private function jsonResponse(array $payload): JsonResponse
    {
        return response()->json($payload, 200, [
            'Cache-Control' => 'public, max-age=86400',
        ], JSON_UNESCAPED_UNICODE);
    }
}
