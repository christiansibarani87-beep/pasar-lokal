<?php

namespace App\Http\Controllers;

use App\Exceptions\ExternalServiceException;
use App\Http\Requests\ShippingRatesRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Order;
use App\Models\Product;
use App\Services\RajaOngkirRateService;
use App\Services\ShippingService;
use App\Services\WilayahService;
use Illuminate\Support\Facades\Gate;

/** Dipakai oleh halaman checkout (session) dan API (Sanctum); selalu membalas JSON seragam. */
class ShippingController extends Controller
{
    public function rates(ShippingRatesRequest $request, RajaOngkirRateService $shipping, WilayahService $wilayah)
    {
        if (!$shipping->configured()) {
            return ApiResponse::error('Perhitungan ongkir belum diaktifkan.', 503);
        }

        $product = Product::with(['seller', 'variants'])->where('is_active', true)->findOrFail($request->integer('product_id'));
        if (!$product->seller?->store_district_code) {
            return ApiResponse::error('Penjual belum melengkapi wilayah toko.', 422);
        }

        $variant = $product->variants->firstWhere('id', $request->integer('variant_id'));
        $unit = $variant ? (float) $variant->harga : (float) $product->harga;
        $qty = $request->integer('jumlah');

        try {
            $destination = $wilayah->resolve($request->only('province_code', 'regency_code', 'district_code', 'village_code'));
            $options = $shipping->rates(
                ['postal_code' => $product->seller->kode_pos, 'search' => $product->seller->store_district, 'location' => $this->sellerLocation($product->seller), 'village' => $product->seller->store_village, 'district' => $product->seller->store_district],
                ['postal_code' => $request->input('kode_pos'), 'search' => $destination['district_name'], 'location' => $destination['full_location'], 'village' => $destination['village_name'], 'district' => $destination['district_name']],
                (int) $product->berat_gram * $qty,
                (int) round($unit * $qty),
            );
        } catch (ExternalServiceException $e) {
            return ApiResponse::error($e->getMessage(), $e->httpStatus);
        }

        return ApiResponse::success(['options' => $options, 'weight_gram' => (int) $product->berat_gram * $qty], 'Opsi pengiriman tersedia.');
    }

    private function sellerLocation($seller): string
    {
        return implode(', ', array_filter([
            $seller->lokasi, $seller->store_village, $seller->store_district,
            $seller->store_regency, $seller->store_province,
        ]));
    }

    public function tracking(Order $order, ShippingService $shipping)
    {
        Gate::authorize('view', $order);

        return ApiResponse::success($shipping->track($order), 'Status pengiriman.');
    }
}
