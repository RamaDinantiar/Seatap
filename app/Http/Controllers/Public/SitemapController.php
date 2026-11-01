<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Property;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/** GET /sitemap.xml: halaman publik yang boleh diindeks (beranda, cari, halaman area, detail kos yang tayang). */
class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $xml = Cache::remember('sitemap.xml', now()->addHour(), function () {
            $urls = [
                ['loc' => url('/'), 'changefreq' => 'daily', 'priority' => '1.0'],
                ['loc' => url('/cari'), 'changefreq' => 'daily', 'priority' => '0.8'],
                ['loc' => url('/syarat-ketentuan'), 'changefreq' => 'yearly', 'priority' => '0.2'],
                ['loc' => url('/kebijakan-privasi'), 'changefreq' => 'yearly', 'priority' => '0.2'],
                ...Area::orderBy('sort_order')->get()->map(fn (Area $a) => ['loc' => route('area.show', $a), 'changefreq' => 'daily', 'priority' => '0.8']),
                ...Property::published()->latest('published_at')->get(['id', 'slug', 'updated_at'])->map(fn (Property $p) => [
                    'loc' => route('property.show', $p), 'lastmod' => $p->updated_at?->toAtomString(), 'changefreq' => 'weekly', 'priority' => '0.7',
                ]),
            ];

            $body = collect($urls)->map(fn ($u) => '  <url><loc>'.e($u['loc']).'</loc>'
                .(isset($u['lastmod']) ? '<lastmod>'.$u['lastmod'].'</lastmod>' : '')
                .'<changefreq>'.$u['changefreq'].'</changefreq><priority>'.$u['priority'].'</priority></url>')->implode("\n");

            return '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n{$body}\n</urlset>\n";
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
