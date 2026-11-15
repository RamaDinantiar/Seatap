<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Queries\PropertySearch;
use App\Support\PlaceSearch;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/** Pencarian lokasi umum di hero dan halaman cari: saran bergrup, lokasi bebas, perluasan radius, pencocokan area. */
class PlaceSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        Cache::flush();
        config(['services.place_search.enabled' => true]);
    }

    /** @return array<string, mixed> */
    private function feature(string $name, float $lat, float $lng, array $props = []): array
    {
        return ['type' => 'Feature', 'properties' => ['name' => $name, 'countrycode' => 'ID', 'osm_key' => 'place', 'osm_value' => 'suburb', 'district' => 'Kebayoran Lama', 'city' => 'Jakarta', 'state' => 'Jawa', ...$props], 'geometry' => ['type' => 'Point', 'coordinates' => [$lng, $lat]]];
    }

    private function fakePhoton(array $features): void
    {
        Http::fake(['photon.komoot.io/*' => Http::response(['type' => 'FeatureCollection', 'features' => $features])]);
    }

    public function test_place_search_maps_filters_and_caches_results(): void
    {
        $this->fakePhoton([
            $this->feature('Pondok Indah', -6.2756, 106.7828),
            $this->feature('Pondok Indah', -6.2756, 106.7828),
            $this->feature('Pondok Indah Mall', -6.2650, 106.7840, ['osm_key' => 'shop', 'osm_value' => 'mall']),
            $this->feature('Pondok Indah Matani', -10.15, 123.68, ['countrycode' => 'MY']),
            $this->feature('Halte Pondok Indah', -6.27, 106.78, ['osm_key' => 'highway', 'osm_value' => 'bus_stop']),
            $this->feature('Stasiun Tebet', -6.226, 106.858, ['osm_key' => 'railway', 'osm_value' => 'station']),
        ]);

        $hits = PlaceSearch::suggest('Pondok Indah');

        $this->assertSame(['Pondok Indah', 'Pondok Indah Mall', 'Stasiun Tebet'], array_column($hits, 'label'), 'duplikat, luar Indonesia, dan halte dibuang');
        $this->assertSame('mal', $hits[1]['kind']);
        $this->assertSame('stasiun', $hits[2]['kind']);
        $this->assertSame('Kebayoran Lama, Jakarta, Jawa', $hits[0]['sub']);

        PlaceSearch::suggest('Pondok Indah');
        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'bbox=95') && $r->hasHeader('User-Agent'));
    }

    public function test_place_search_is_safe_when_disabled_short_or_failing(): void
    {
        config(['services.place_search.enabled' => false]);
        Http::fake();
        $this->assertSame([], PlaceSearch::suggest('Pondok Indah'));
        Http::assertNothingSent();

        config(['services.place_search.enabled' => true]);
        $this->assertSame([], PlaceSearch::suggest('ab'));

        Http::fake(['photon.komoot.io/*' => Http::response('', 500)]);
        $this->assertSame([], PlaceSearch::suggest('Lapangan Banteng'));
        $this->assertNull(PlaceSearch::first('Lapangan Banteng'));
    }

    public function test_suggest_endpoint_groups_areas_places_and_properties(): void
    {
        $this->fakePhoton([$this->feature('Kemang', -6.2720, 106.8140)]);
        $property = Property::published()->firstOrFail();
        $word = explode(' ', $property->name)[0];

        $this->getJson('/lokasi/saran?q=Kemang')->assertOk()
            ->assertJsonPath('places.0.label', 'Kemang')
            ->assertJsonFragment(['slug' => 'sekitar-kemang-jakarta']);

        $this->getJson('/lokasi/saran?q='.urlencode($word))->assertOk()
            ->assertJsonFragment(['slug' => $property->slug]);

        $this->getJson('/lokasi/saran?q=k')->assertOk()->assertExactJson(['areas' => [], 'places' => [], 'properties' => []]);
    }

    public function test_area_matching_no_longer_confuses_partial_names(): void
    {
        $this->assertSame('sekitar-kemang-jakarta', PropertySearch::matchArea('Kemang')?->slug);
        $this->assertSame('sekitar-binus-kemanggisan', PropertySearch::matchArea('Kemanggisan')?->slug);
        $this->assertSame('sekitar-ui-depok', PropertySearch::matchArea('kos dekat UI')?->slug);
        $this->assertSame('sekitar-ui-depok', PropertySearch::matchArea('Universitas Indonesia')?->slug);
        $this->assertSame('sekitar-ui-depok', PropertySearch::matchArea('Universitas Indonesia, Depok')?->slug);
        $this->assertNull(PropertySearch::matchArea('Bandung'), 'kota dicari sebagai teks, bukan satu kampus');
        $this->assertNull(PropertySearch::matchArea('Depok'));
        $this->assertNull(PropertySearch::matchArea('   '));
    }

    public function test_free_text_that_is_not_an_area_or_a_property_is_located_via_openstreetmap(): void
    {
        $this->fakePhoton([$this->feature('Lapangan Banteng', -6.1700, 106.8340, ['district' => 'Sawah Besar'])]);

        $this->get('/cari?lokasi='.urlencode('Lapangan Banteng'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('center.label', fn ($l) => str_starts_with($l, 'Lapangan Banteng'))->has('items'));
    }

    public function test_text_that_matches_a_property_never_calls_the_geocoder(): void
    {
        Http::fake();

        $this->get('/cari?lokasi=Depok')->assertOk();
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'photon'));
    }

    public function test_picked_place_with_coordinates_searches_around_that_point(): void
    {
        Http::fake();
        $ui = PropertySearch::matchArea('UI');

        $this->get('/cari?lokasi=Margonda&lat='.$ui->lat.'&lng='.$ui->lng.'&radius=5')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('center.lat', fn ($v) => abs($v - $ui->lat) < 0.0001)->where('expanded', null)->where('total', fn ($n) => $n > 0));
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'photon'));
    }

    public function test_radius_expands_to_the_nearest_properties_with_a_notice(): void
    {
        // Bogor: tidak ada kos dalam 10 km, tetapi ada kos di Depok (puluhan km).
        $this->get('/cari?lokasi=Bogor&lat=-6.595&lng=106.800')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('expanded.radius_km', fn ($v) => (float) $v === 10.0)
            ->where('expanded.nearest_km', fn ($v) => $v > 10 && $v <= 100)
            ->where('total', fn ($n) => $n > 0));
    }

    public function test_an_explicit_radius_is_never_expanded_and_far_places_find_nothing(): void
    {
        $this->get('/cari?lokasi=Bogor&lat=-6.595&lng=106.800&radius=5')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('expanded', null)->where('total', 0));

        // Medan: lebih dari 100 km dari kos mana pun.
        $this->get('/cari?lokasi=Medan&lat=3.59&lng=98.67')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('expanded', null)->where('total', 0));
    }

    public function test_home_hero_search_understands_picked_places_and_expansion(): void
    {
        Http::fake();

        $this->get('/?cari=1&lokasi=Bogor&lat=-6.595&lng=106.800')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('nearby.center.label', 'Bogor')
            ->where('nearby.expanded.nearest_km', fn ($v) => $v > 10)
            ->where('nearby.filters.lat', '-6.595'));

        $this->get('/?cari=1&area=sekitar-ui-depok&lokasi=UI')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('nearby.center.label', 'Universitas Indonesia, Depok')->where('nearby.expanded', null));
    }
}
