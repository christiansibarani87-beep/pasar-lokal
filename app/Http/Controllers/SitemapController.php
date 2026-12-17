<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Response;

/** sitemap.xml untuk mesin pencari: beranda, daerah, penjual, dan produk aktif. */
class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $urls = [['loc' => route('products.index'), 'lastmod' => null], ['loc' => route('regions.index'), 'lastmod' => null]];

        foreach (RegionController::regions() as $r) {
            $urls[] = ['loc' => route('regions.show', $r['slug']), 'lastmod' => null];
        }
        User::where('role', 'seller')->whereHas('products', fn ($q) => $q->where('is_active', true))
            ->select('id', 'updated_at')->limit(10000)->get()
            ->each(function ($u) use (&$urls) {
                $urls[] = ['loc' => route('sellers.show', $u->id), 'lastmod' => $u->updated_at];
            });
        Product::where('is_active', true)->select('id', 'updated_at')->orderByDesc('id')->limit(40000)->get()
            ->each(function ($p) use (&$urls) {
                $urls[] = ['loc' => route('products.show', $p->id), 'lastmod' => $p->updated_at];
            });

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $u) {
            $xml .= '  <url><loc>'.e($u['loc']).'</loc>'.($u['lastmod'] ? '<lastmod>'.$u['lastmod']->toAtomString().'</lastmod>' : '').'</url>'."\n";
        }
        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
