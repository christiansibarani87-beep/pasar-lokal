<?php

namespace Tests\Feature;

use App\Exceptions\ExternalServiceException;
use App\Services\RajaOngkirRateService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Regresi: desa & kecamatan bernama sama (Silaen/Silaen) dengan kode pos yang dipakai banyak desa. */
class RajaOngkirDestinationTest extends TestCase
{
    private function row(int $id, string $village, string $district = 'SILAEN', string $zip = '22382', string $city = 'TOBA'): array
    {
        return ['id' => $id, 'label' => "$village, $district, $city, SUMATERA UTARA, $zip", 'province_name' => 'SUMATERA UTARA',
            'city_name' => $city, 'district_name' => $district, 'subdistrict_name' => $village, 'zip_code' => $zip];
    }

    private function fakeApi(array $destinationRows): void
    {
        config(['services.rajaongkir.api_key' => 'k', 'services.rajaongkir.base_url' => 'https://rajaongkir.test/api/v1', 'services.rajaongkir.couriers' => 'jne']);
        Http::fake(function ($request) use ($destinationRows) {
            if (str_contains($request->url(), 'domestic-destination')) {
                parse_str(parse_url($request->url(), PHP_URL_QUERY), $q);

                return Http::response(['data' => ($q['search'] ?? '') === '22312' ? [$this->row(7, 'BALIGE', 'BALIGE', '22312')] : $destinationRows]);
            }

            return Http::response(['data' => [['code' => 'jne', 'name' => 'JNE', 'service' => 'REG', 'description' => 'Layanan Reguler', 'cost' => 18000, 'etd' => '2-3 day']]]);
        });
    }

    private function quote(): array
    {
        return app(RajaOngkirRateService::class)->rates(
            ['postal_code' => '22312', 'search' => 'Balige', 'location' => 'Balige, Toba', 'village' => 'balige', 'district' => 'balige'],
            ['postal_code' => '22382', 'search' => 'Silaen', 'location' => 'Silaen, Silaen, Toba, Sumatera Utara', 'village' => 'Silaen', 'district' => 'Silaen'],
            500
        );
    }

    public function test_same_village_and_district_name_picks_the_exact_village_instead_of_failing(): void
    {
        $this->fakeApi([$this->row(101, 'LUMBAN SILINTONG'), $this->row(100, 'SILAEN'), $this->row(102, 'PARDOMUAN')]);

        $rates = $this->quote();

        $this->assertSame(18000, $rates[0]['price']);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'domestic-cost') && ($r['destination'] ?? null) == 100 && ($r['origin'] ?? null) == 7);
    }

    public function test_tie_inside_same_district_does_not_error(): void
    {
        // Tidak ada desa bernama "Silaen": semua baris seimbang tetapi satu kecamatan & kota -> ambil yang pertama.
        $this->fakeApi([$this->row(201, 'LUMBAN A'), $this->row(202, 'LUMBAN B')]);

        $this->assertNotEmpty($this->quote());
        Http::assertSent(fn ($r) => str_contains($r->url(), 'domestic-cost') && ($r['destination'] ?? null) == 201);
    }

    public function test_tie_across_different_districts_is_still_rejected_as_ambiguous(): void
    {
        $this->fakeApi([$this->row(301, 'X', 'KECAMATAN A', '22382', 'KOTA A'), $this->row(302, 'X', 'KECAMATAN B', '22382', 'KOTA B')]);

        $this->expectException(ExternalServiceException::class);
        $this->expectExceptionMessage('ambigu');
        app(RajaOngkirRateService::class)->rates(
            ['postal_code' => '22312', 'search' => 'Balige', 'location' => 'Balige', 'village' => 'balige', 'district' => 'balige'],
            ['postal_code' => '22382', 'search' => 'Xxx', 'location' => 'Sumatera Utara', 'village' => 'zzz', 'district' => 'zzz'],
            500
        );
    }
}
