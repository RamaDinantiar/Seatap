<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Property;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/** SEO halaman publik dan efisiensi query beranda. */
class SeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
    }

    public function test_property_page_has_canonical_description_and_structured_data(): void
    {
        $property = Property::where('status', 'aktif')->firstOrFail();

        $this->get("/kos/{$property->slug}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('seo.canonical', route('property.show', $property))
            ->where('seo.description', fn ($d) => str_contains($d, $property->name) && mb_strlen($d) <= 161)
            ->where('seo.image', fn ($u) => str_starts_with($u, 'http'))
            ->where('seo.json_ld.0.@type', 'LodgingBusiness')
            ->where('seo.json_ld.0.geo.latitude', $property->public_lat)
            ->where('seo.json_ld.1.@type', 'BreadcrumbList')
            ->where('seo.robots', null));
    }

    public function test_area_page_is_an_indexable_landing_page_and_filtered_search_is_not(): void
    {
        $area = Area::where('slug', 'sekitar-ui-depok')->firstOrFail();

        $this->get('/area/sekitar-ui-depok')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->component('public/search')
            ->where('seo.title', "Kos di sekitar {$area->name}")
            ->where('seo.canonical', route('area.show', $area))
            ->where('seo.robots', null));

        $this->get('/cari?area=sekitar-ui-depok&lokasi=UI&radius=3')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('seo.canonical', route('area.show', $area)));

        $this->get('/cari?harga_maks=1000000')->assertInertia(fn (AssertableInertia $page) => $page->where('seo.robots', 'noindex, follow'));
        $this->get('/cari?halaman=2')->assertInertia(fn (AssertableInertia $page) => $page->where('seo.robots', 'noindex, follow'));
        $this->get('/cari')->assertInertia(fn (AssertableInertia $page) => $page->where('seo.robots', null)->where('seo.canonical', url('/cari')));
    }

    public function test_sitemap_lists_public_pages_only(): void
    {
        $draft = Property::where('status', 'aktif')->firstOrFail();
        $draft->update(['status' => 'nonaktif']);

        $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();

        $this->assertStringContainsString('<loc>'.url('/area/sekitar-ui-depok').'</loc>', $xml);
        $this->assertSame(Property::where('status', 'aktif')->count(), substr_count($xml, url('/kos/')));
        $this->assertStringNotContainsString($draft->slug, $xml);
        $this->assertStringNotContainsString('/pemilik', $xml);
    }

    public function test_robots_blocks_everything_outside_production_and_private_areas_in_production(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee("Disallow: /\n", false);

        $this->app->detectEnvironment(fn () => 'production');
        $this->get('/robots.txt')->assertSee('Disallow: /pemilik')->assertSee('Sitemap: '.url('/sitemap.xml'))->assertDontSee("Disallow: /\n", false);
    }

    public function test_private_pages_send_noindex(): void
    {
        $this->get('/bayar/token-asal')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/')->assertHeaderMissing('X-Robots-Tag');
    }

    public function test_home_query_count_stays_flat_as_listings_grow(): void
    {
        DB::enableQueryLog();
        $this->get('/')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->where('seo.json_ld.0.@type', 'WebSite'));

        $this->assertLessThan(25, count(DB::getQueryLog()), 'Beranda tidak boleh menjalankan pencarian penuh per area.');
    }
}
