<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Geocoding & jarak lewat OpenRouteService. Hasil di-cache (kuota gratis terbatas:
 * ~1.000 geocode & 2.000 rute per hari). Bila API tidak tersedia, jarak memakai
 * garis lurus (haversine) dan ditandai method = straight_line.
 */
class GeoService
{
    public function configured(): bool
    {
        return filled(config('services.openrouteservice.api_key'));
    }

    private function http()
    {
        return Http::withHeaders(['Authorization' => (string) config('services.openrouteservice.api_key')])
            ->acceptJson()->timeout(10);
    }

    private function base(): string
    {
        return rtrim((string) config('services.openrouteservice.base_url'), '/');
    }

    /** @return array{lat:float,lng:float,label:string}|null */
    public function geocode(string $query): ?array
    {
        $query = trim(preg_replace('/\s+/', ' ', $query));
        if ($query === '' || mb_strlen($query) > 200 || !$this->configured()) {
            return null;
        }

        $key = 'geo:geocode:'.sha1(mb_strtolower($query));
        $cached = Cache::get($key);
        if ($cached !== null) {
            return $cached === false ? null : $cached;
        }

        try {
            $res = $this->http()->get($this->base().'/geocode/search', [
                'text' => $query,
                'boundary.country' => config('services.openrouteservice.country', 'ID'),
                'size' => 1,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Geocoding gagal dihubungi.', ['error' => $e->getMessage()]);

            return null; // jangan cache kegagalan jaringan
        }

        if (!$res->successful()) {
            Log::warning('Geocoding ditolak.', ['status' => $res->status()]);

            return null;
        }

        $feature = $res->json('features.0');
        if (!$feature || count($coords = data_get($feature, 'geometry.coordinates', [])) < 2) {
            Cache::put($key, false, now()->addDay()); // alamat tak ditemukan: cache singkat agar tak membuang kuota

            return null;
        }

        $result = ['lat' => (float) $coords[1], 'lng' => (float) $coords[0], 'label' => (string) data_get($feature, 'properties.label', $query)];
        Cache::put($key, $result, now()->addDays(30));

        return $result;
    }

    /** @return array{km:float, minutes:?int, method:string} */
    public function distance(float $fromLat, float $fromLng, float $toLat, float $toLng): array
    {
        $straight = fn () => [
            'km' => round($this->haversineKm($fromLat, $fromLng, $toLat, $toLng), 2),
            'minutes' => null,
            'method' => 'straight_line',
        ];

        if (!$this->configured()) {
            return $straight();
        }

        $key = 'geo:route:'.md5(round($fromLat, 4).','.round($fromLng, 4).'>'.round($toLat, 4).','.round($toLng, 4));
        if ($cached = Cache::get($key)) {
            return $cached;
        }

        try {
            $res = $this->http()->asJson()->post($this->base().'/v2/directions/driving-car', [
                'coordinates' => [[$fromLng, $fromLat], [$toLng, $toLat]], // ORS: [lng, lat]
            ]);
            $summary = $res->successful() ? $res->json('routes.0.summary') : null;
        } catch (\Throwable $e) {
            Log::warning('Routing gagal dihubungi.', ['error' => $e->getMessage()]);
            $summary = null;
        }

        if (!$summary || !isset($summary['distance'])) {
            return $straight(); // mis. titik tidak dekat jalan, kuota habis, atau API down
        }

        $result = [
            'km' => round($summary['distance'] / 1000, 2),
            'minutes' => isset($summary['duration']) ? (int) round($summary['duration'] / 60) : null,
            'method' => 'route',
        ];
        Cache::put($key, $result, now()->addDays(7));

        return $result;
    }

    public function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371.0088;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($a)));
    }

    /** Koordinat untuk tampilan publik dibulatkan (~1 km) agar lokasi persis penjual tidak terbuka. */
    public static function publicCoordinate(?float $value): ?float
    {
        return $value === null ? null : round($value, 2);
    }
}
