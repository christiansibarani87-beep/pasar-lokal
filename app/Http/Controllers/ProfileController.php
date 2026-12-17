<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Exceptions\ExternalServiceException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['whatsapp_opt_in'] = $request->boolean('whatsapp_opt_in');
        if ($request->user()->role === 'seller') {
            try {
                $region = app(\App\Services\WilayahService::class)->resolve([
                    'province_code' => $data['store_province_code'],
                    'regency_code' => $data['store_regency_code'],
                    'district_code' => $data['store_district_code'],
                    'village_code' => $data['store_village_code'],
                ]);
            } catch (ExternalServiceException $e) {
                return Redirect::route('profile.edit')->withInput()->withErrors(['store_village_code' => $e->getMessage()]);
            }
            foreach (['province', 'regency', 'district', 'village'] as $level) {
                $data['store_'.$level.'_code'] = $region[$level.'_code'];
                $data['store_'.$level] = $region[$level.'_name'];
            }
        }
        $request->user()->fill($data);

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        // Lokasi toko: koordinat dicari otomatis bila alamat/kode pos berubah.
        // Hapus titik lama lebih dulu agar lokasi publik tidak tertinggal saat geocoding gagal.
        $geocodeStatus = null;
        if ($request->user()->role === 'seller' && $request->user()->wasChanged([
            'lokasi', 'kode_pos', 'store_province_code', 'store_regency_code', 'store_district_code', 'store_village_code',
        ])) {
            $request->user()->forceFill(['latitude' => null, 'longitude' => null])->save();
            if (filled($request->user()->lokasi)) {
                try {
                    $storeAddress = implode(', ', array_filter([
                        $request->user()->lokasi,
                        $request->user()->store_village,
                        $request->user()->store_district,
                        $request->user()->store_regency,
                        $request->user()->store_province,
                        $request->user()->kode_pos,
                    ]));
                    if ($point = app(\App\Services\GeoService::class)->geocode($storeAddress)) {
                        $request->user()->forceFill(['latitude' => $point['lat'], 'longitude' => $point['lng']])->save();
                        $geocodeStatus = 'store-location-found';
                    } else {
                        $geocodeStatus = 'store-location-not-found';
                    }
                } catch (\Throwable $e) {
                    report($e);
                    $geocodeStatus = 'store-location-not-found';
                }
            }
        }

        // Nama toko/penjual pada produk ikut diperbarui.
        if ($request->user()->role === 'seller') {
            $request->user()->products()->update(['nama_penjual' => $request->user()->nama_tampil]);
        }

        return Redirect::route('profile.edit')->with('status', $geocodeStatus ?? 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
