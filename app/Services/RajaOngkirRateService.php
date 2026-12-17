<?php

namespace App\Services;

use App\Exceptions\ExternalServiceException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** RajaOngkir/Komerce V2: cek tarif saja; pembuatan pengiriman tetap manual. */
class RajaOngkirRateService
{
    public function configured(): bool
    {
        return filled(config('services.rajaongkir.api_key'));
    }

    private function http()
    {
        return Http::withHeaders(['key' => (string) config('services.rajaongkir.api_key')])
            ->acceptJson()->timeout(20);
    }

    private function base(): string
    {
        return rtrim((string) config('services.rajaongkir.base_url'), '/');
    }

    /**
     * @param array{postal_code?:?string,location?:?string,search?:?string} $origin
     * @param array{postal_code?:?string,location?:?string,search?:?string} $destination
     * @return list<array{courier_code:string,courier_name:string,service_code:string,service_name:string,label:string,price:int,estimate:string}>
     */
    public function rates(array $origin, array $destination, int $weightGram, int $itemValue = 0): array
    {
        if (!$this->configured()) {
            throw new ExternalServiceException('API ongkir RajaOngkir belum dikonfigurasi.', 503);
        }

        $originId = $this->destinationId($origin, 'asal toko');
        $destinationId = $this->destinationId($destination, 'tujuan pembeli');
        $payload = [
            'origin' => $originId,
            'destination' => $destinationId,
            'weight' => max(1, $weightGram),
            'courier' => (string) config('services.rajaongkir.couriers'),
            'price' => 'lowest',
        ];
        $cacheKey = 'rajaongkir:rates:'.md5(json_encode($payload));

        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($payload) {
            try {
                $response = $this->http()->asForm()->post($this->base().'/calculate/domestic-cost', $payload);
            } catch (\Throwable $e) {
                Log::error('RajaOngkir tidak dapat dihubungi.', ['error' => $e->getMessage()]);
                throw new ExternalServiceException('Layanan ongkir RajaOngkir sedang tidak dapat dihubungi. Coba lagi nanti.', 503);
            }

            if (!$response->successful() || !is_array($response->json('data'))) {
                $status = $response->status();
                $reason = (string) ($response->json('meta.message') ?? '');
                Log::warning('RajaOngkir menolak permintaan tarif.', ['status' => $status, 'reason' => $reason]);
                $message = in_array($status, [401, 403], true)
                    ? 'API key RajaOngkir tidak valid atau belum memiliki akses.'
                    : ($status === 400 || $status === 422
                        ? 'Ongkir tidak tersedia untuk rute atau kurir yang dipilih.'
                        : 'Tarif ongkir RajaOngkir gagal dihitung. Coba lagi nanti.');
                throw new ExternalServiceException($message, $status === 422 ? 422 : 502);
            }

            return collect($response->json('data', []))
                ->filter(fn ($row) => is_numeric($row['cost'] ?? null) && filled($row['code'] ?? null) && filled($row['service'] ?? null))
                ->map(function ($row) {
                    $courier = (string) $row['name'];
                    $service = (string) $row['service'];
                    $description = trim((string) ($row['description'] ?? ''));

                    return [
                        'courier_code' => (string) $row['code'],
                        'courier_name' => $courier,
                        'service_code' => $service,
                        'service_name' => $service,
                        'label' => trim($courier.' - '.($description !== '' ? $description : $service)),
                        'price' => (int) round((float) $row['cost']),
                        'estimate' => (string) ($row['etd'] ?? ''),
                    ];
                })
                ->sortBy('price')->values()->all();
        });
    }

    private function destinationId(array $place, string $description): int
    {
        $postalCode = trim((string) ($place['postal_code'] ?? ''));
        $location = trim((string) ($place['location'] ?? ''));
        $search = trim((string) ($place['search'] ?? $location));
        if ($search === '') {
            throw new ExternalServiceException('Pilih wilayah '.$description.' terlebih dahulu.', 422);
        }

        $village = mb_strtolower(trim((string) ($place['village'] ?? '')));
        $district = mb_strtolower(trim((string) ($place['district'] ?? '')));
        // v2: logika skor diperbaiki; kunci baru agar hasil cache lama yang salah tidak terpakai.
        $cacheKey = 'rajaongkir:destination:v2:'.md5(mb_strtolower($search.' '.$postalCode.' '.$location.' '.$village.' '.$district));

        return Cache::remember($cacheKey, now()->addDays(30), function () use ($postalCode, $location, $search, $description, $village, $district) {
            try {
                $response = $this->http()->get($this->base().'/destination/domestic-destination', [
                    'search' => $postalCode !== '' ? $postalCode : $search,
                    'limit' => 100,
                    'offset' => 0,
                ]);
            } catch (\Throwable $e) {
                Log::error('Pencarian wilayah RajaOngkir gagal.', ['error' => $e->getMessage()]);
                throw new ExternalServiceException('Layanan pencarian wilayah RajaOngkir sedang tidak dapat dihubungi.', 503);
            }

            $rows = $response->successful() ? collect($response->json('data', [])) : collect();
            $matches = $postalCode !== ''
                ? $rows->filter(fn ($row) => (string) ($row['zip_code'] ?? '') === $postalCode)->values()
                : $rows->values();

            if ($matches->isEmpty()) {
                Log::info('Wilayah RajaOngkir tidak ditemukan.', ['postal_code' => $postalCode, 'kind' => $description]);
                throw new ExternalServiceException('Wilayah '.$description.' tidak ditemukan. Periksa kecamatan dan kabupaten/kota yang dipilih.'.($postalCode !== '' ? ' Kode pos juga perlu diperiksa.' : ''), 422);
            }

            $terms = collect(preg_split('/[^\pL\pN]+/u', mb_strtolower($location)) ?: [])
                ->filter(fn ($term) => mb_strlen($term) >= 3)
                ->unique()->values();
            $ranked = $matches->map(function ($row) use ($terms, $village, $district) {
                $searchable = mb_strtolower(implode(' ', array_filter([
                    $row['label'] ?? '', $row['province_name'] ?? '', $row['city_name'] ?? '',
                    $row['district_name'] ?? '', $row['subdistrict_name'] ?? '', $row['zip_code'] ?? '',
                ])));
                $score = $terms->sum(fn ($term) => str_contains($searchable, $term) ? 1 : 0);

                // Nama desa & kecamatan sering sama (mis. Silaen/Silaen) sehingga hilang saat kata di-unique;
                // beri bobot khusus agar baris yang paling spesifik menang.
                if ($village !== '' && mb_strtolower(trim((string) ($row['subdistrict_name'] ?? ''))) === $village) {
                    $score += 5;
                }
                if ($district !== '' && mb_strtolower(trim((string) ($row['district_name'] ?? ''))) === $district) {
                    $score += 3;
                }

                return ['row' => $row, 'score' => $score];
            })->sortByDesc('score')->values();

            if ($terms->isNotEmpty() && $ranked[0]['score'] === 0) {
                throw new ExternalServiceException('Wilayah '.$description.' tidak cocok dengan pilihan wilayah. Periksa kecamatan dan kabupaten/kota.'.($postalCode !== '' ? ' Periksa juga kode pos.' : ''), 422);
            }

            if ($ranked->count() > 1 && $ranked[0]['score'] === $ranked[1]['score']) {
                // Seri di dalam kecamatan & kota yang sama tidak membahayakan (tarif per kecamatan hampir sama): ambil yang pertama.
                // Hanya tolak jika baris seri berasal dari kecamatan/kota berbeda.
                $top = $ranked[0]['score'];
                $areas = $ranked->filter(fn ($r) => $r['score'] === $top)
                    ->map(fn ($r) => mb_strtolower(($r['row']['city_name'] ?? '').'|'.($r['row']['district_name'] ?? '')))
                    ->unique();

                if ($areas->count() > 1) {
                    throw new ExternalServiceException('Lokasi '.$description.' masih ambigu. Periksa kembali kabupaten/kota, kecamatan, dan desa yang dipilih.', 422);
                }
            }

            $selected = $ranked->first()['row'];

            if (!is_numeric($selected['id'] ?? null)) {
                throw new ExternalServiceException('RajaOngkir tidak mengembalikan ID wilayah yang valid.', 502);
            }

            return (int) $selected['id'];
        });
    }

    /** Validasi ulang opsi yang dipilih agar harga dari browser tidak dipercaya. */
    public function pick(array $rates, string $courier, string $service): ?array
    {
        return collect($rates)->first(fn ($rate) => strcasecmp($rate['courier_code'], $courier) === 0
            && strcasecmp($rate['service_code'], $service) === 0);
    }
}
