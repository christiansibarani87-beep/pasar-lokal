<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Str;

/** Jelajah karya berdasarkan daerah asal ("Dukung daerah"). */
class RegionController extends Controller
{
    /** @return \Illuminate\Support\Collection<string, array{slug:string,nama:string,produk:int,penjual:int}> */
    public static function regions()
    {
        return Product::where('is_active', true)
            ->selectRaw('asal_daerah, count(*) as produk, count(distinct seller_id) as penjual')
            ->groupBy('asal_daerah')->get()
            ->groupBy(fn ($r) => Str::slug($r->asal_daerah))
            ->reject(fn ($g, $slug) => $slug === '')
            ->map(fn ($g, $slug) => [
                'slug' => $slug,
                'nama' => trim($g->sortByDesc('produk')->first()->asal_daerah),
                'produk' => (int) $g->sum('produk'),
                'penjual' => (int) $g->sum('penjual'),
                'names' => $g->pluck('asal_daerah')->all(),
            ])
            ->sortBy('nama', SORT_NATURAL | SORT_FLAG_CASE);
    }

    public function index()
    {
        return view('regions.index', ['regions' => self::regions()]);
    }

    public function show(string $slug)
    {
        $region = self::regions()->get($slug);
        abort_unless($region, 404);

        $products = Product::with(['category', 'seller'])->withStats()
            ->where('is_active', true)->whereIn('asal_daerah', $region['names'])
            ->latest()->paginate(12);

        $sellers = User::where('role', 'seller')
            ->whereHas('products', fn ($q) => $q->where('is_active', true)->whereIn('asal_daerah', $region['names']))
            ->orderByRaw('verified_at is null')->limit(6)->get();

        return view('regions.show', compact('region', 'products', 'sellers'));
    }
}
