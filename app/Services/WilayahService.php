<?php

namespace App\Services;

use App\Exceptions\ExternalServiceException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** Cached client for the public Wilayah.id administrative-region dataset. */
class WilayahService
{
    private const LEVELS = ['provinces', 'regencies', 'districts', 'villages'];

    public function children(string $level, ?string $parent = null): array
    {
        if (!in_array($level, self::LEVELS, true)) {
            throw new ExternalServiceException('Tingkat wilayah tidak dikenal.', 422);
        }

        if ($level === 'provinces') {
            $parent = null;
        } elseif (!$this->validCode($parent)) {
            throw new ExternalServiceException('Kode wilayah induk tidak valid.', 422);
        }

        $key = 'wilayah-id:'.$level.':'.($parent ?? 'all');

        return Cache::remember($key, now()->addDays(30), function () use ($level, $parent) {
            $path = $level.($parent ? '/'.$parent : '').'.json';
            try {
                $response = Http::acceptJson()->timeout(12)->get(rtrim(config('services.wilayah.url'), '/').'/'.$path);
            } catch (\Throwable $e) {
                report($e);
                throw new ExternalServiceException('Data wilayah sedang tidak dapat dimuat. Coba lagi beberapa saat.', 503);
            }

            $rows = $response->successful() ? $response->json('data') : null;
            if (!is_array($rows)) {
                throw new ExternalServiceException('Data wilayah tidak tersedia dari Wilayah.id.', 502);
            }

            return collect($rows)->filter(fn ($row) => filled($row['code'] ?? null) && filled($row['name'] ?? null))
                ->map(fn ($row) => ['code' => (string) $row['code'], 'name' => (string) $row['name']])
                ->values()->all();
        });
    }

    /** Resolve all submitted codes against their parent-child relationship. */
    public function resolve(array $codes): array
    {
        $provinceCode = (string) ($codes['province_code'] ?? '');
        $regencyCode = (string) ($codes['regency_code'] ?? '');
        $districtCode = (string) ($codes['district_code'] ?? '');
        $villageCode = (string) ($codes['village_code'] ?? '');

        $province = $this->find($this->children('provinces'), $provinceCode);
        $regency = $this->find($this->children('regencies', $provinceCode), $regencyCode);
        $district = $this->find($this->children('districts', $regencyCode), $districtCode);
        $village = $this->find($this->children('villages', $districtCode), $villageCode);

        if (!$province || !$regency || !$district || !$village) {
            throw new ExternalServiceException('Pilihan wilayah tidak sesuai. Pilih ulang provinsi sampai desa/kelurahan.', 422);
        }

        return [
            'province_code' => $provinceCode, 'province_name' => $province['name'],
            'regency_code' => $regencyCode, 'regency_name' => $regency['name'],
            'district_code' => $districtCode, 'district_name' => $district['name'],
            'village_code' => $villageCode, 'village_name' => $village['name'],
            'full_location' => implode(', ', [$village['name'], $district['name'], $regency['name'], $province['name']]),
        ];
    }

    private function find(array $rows, string $code): ?array
    {
        return collect($rows)->first(fn ($row) => hash_equals((string) $row['code'], $code));
    }

    private function validCode(?string $code): bool
    {
        return is_string($code) && preg_match('/^\d{2}(?:\.\d{2}){0,2}(?:\.\d{4})?$/', $code) === 1;
    }
}
