<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Services\GeoService;
use Illuminate\Http\Request;

/** Data lokasi untuk UI/API. Koordinat penjual yang dipublikasikan sengaja dibulatkan (~1 km). */
class GeoController extends Controller
{
    public function geocode(Request $request, GeoService $geo)
    {
        $data = $request->validate(['q' => ['required', 'string', 'min:3', 'max:200']]);

        if (!$geo->configured()) {
            return ApiResponse::error('Layanan peta belum diaktifkan.', 503);
        }

        $point = $geo->geocode($data['q']);

        return $point
            ? ApiResponse::success($point, 'Lokasi ditemukan.')
            : ApiResponse::error('Alamat tidak ditemukan.', 404);
    }

    public function distance(Request $request, GeoService $geo)
    {
        $d = $request->validate([
            'from_lat' => ['required', 'numeric', 'between:-90,90'], 'from_lng' => ['required', 'numeric', 'between:-180,180'],
            'to_lat' => ['required', 'numeric', 'between:-90,90'], 'to_lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        return ApiResponse::success(
            $geo->distance((float) $d['from_lat'], (float) $d['from_lng'], (float) $d['to_lat'], (float) $d['to_lng']),
            'Estimasi jarak.'
        );
    }

    /** Profil & lokasi publik penjual (+ jarak ke titik pembeli bila lat/lng dikirim). */
    public function seller(Request $request, int $id, GeoService $geo)
    {
        $seller = User::where('role', 'seller')->findOrFail($id);

        $data = [
            'id' => $seller->id,
            'nama' => $seller->nama_tampil,
            'lokasi' => $seller->lokasi,
            'latitude' => GeoService::publicCoordinate($seller->latitude !== null ? (float) $seller->latitude : null),
            'longitude' => GeoService::publicCoordinate($seller->longitude !== null ? (float) $seller->longitude : null),
        ];

        if ($seller->latitude !== null && $request->filled(['lat', 'lng'])) {
            $p = $request->validate(['lat' => ['numeric', 'between:-90,90'], 'lng' => ['numeric', 'between:-180,180']]);
            $data['jarak'] = $geo->distance((float) $seller->latitude, (float) $seller->longitude, (float) $p['lat'], (float) $p['lng']);
        }

        return ApiResponse::success($data, 'Profil penjual.');
    }
}
