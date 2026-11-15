<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\User;
use App\Support\AddressGeocoder;
use App\Support\GoogleMapsLink;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/** Alamat kos dari Google Maps: place ID atau tautan, pin dikonfirmasi pemilik, dan pembaca tautan yang aman. */
class GoogleAddressTest extends TestCase
{
    use RefreshDatabase;

    private const LONG_LINK = 'https://www.google.com/maps/place/Kos+Melati/@-6.3600000,106.8200000,17z/data=!3m1!4b1!4m6!3m5!1s0x2e69ec:0xabc!8m2!3d-6.3601234!4d106.8301234!16s';

    private User $sri;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        Cache::flush();
        $this->sri = User::where('email', 'sri@seatap.test')->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function payload(array $extra = []): array
    {
        return [
            'name' => 'Kos Uji Google', 'gender_type' => 'campur', 'description' => 'Kos dekat stasiun.',
            'address_line' => 'Jl. Uji No. 1', 'district' => 'Beji', 'city' => 'Depok', 'province' => 'Jawa Barat',
            'lat' => -6.3601, 'lng' => 106.8301, 'deposit_amount' => 0, 'allowed_billing_cycles' => ['1'], 'grace_days' => 0,
            'room_type' => ['name' => 'Standar', 'monthly_price' => 1_000_000], 'rooms' => ['start' => 1, 'count' => 2, 'floor' => 1],
            ...$extra,
        ];
    }

    public function test_coordinates_are_read_from_long_links_preferring_the_place_pin(): void
    {
        $this->assertSame(['lat' => -6.3601234, 'lng' => 106.8301234], GoogleMapsLink::coordinates(self::LONG_LINK));
        $this->assertSame(['lat' => -6.36, 'lng' => 106.82], GoogleMapsLink::coordinates('https://www.google.com/maps/@-6.36,106.82,15z'));
        $this->assertSame(['lat' => -6.5, 'lng' => 106.7], GoogleMapsLink::coordinates('https://www.google.com/maps?q=-6.5,106.7'));
        $this->assertNull(GoogleMapsLink::coordinates('https://www.google.com/maps/place/Kos'));
        $this->assertNull(GoogleMapsLink::coordinates('https://www.google.com/maps/@40.71,-74.00,15z'), 'di luar Indonesia');
    }

    public function test_only_google_maps_links_over_https_are_allowed(): void
    {
        foreach ([
            'https://maps.app.goo.gl/abc123', 'https://www.google.com/maps/place/Kos', 'https://google.com/maps?q=1,2',
            'https://maps.google.com/?q=1,2', 'https://goo.gl/maps/xyz',
        ] as $url) {
            $this->assertTrue(GoogleMapsLink::isAllowed($url), $url);
        }

        foreach ([
            'http://maps.app.goo.gl/abc', 'https://evil.example.com/maps', 'https://www.google.com/search?q=kos',
            'https://www.google.com.evil.com/maps', 'https://user@www.google.com/maps/x', 'https://www.google.com:8443/maps/x',
            'https://127.0.0.1/maps', 'file:///etc/passwd', 'javascript:alert(1)', 'bukan tautan',
        ] as $url) {
            $this->assertFalse(GoogleMapsLink::isAllowed($url), $url);
        }
    }

    public function test_short_links_are_followed_only_through_allowed_hosts(): void
    {
        Http::fake([
            'maps.app.goo.gl/ok' => Http::response('', 302, ['Location' => self::LONG_LINK]),
            'maps.app.goo.gl/jahat' => Http::response('', 302, ['Location' => 'https://evil.example.com/maps']),
            'maps.app.goo.gl/dalam' => Http::response('', 302, ['Location' => 'https://127.0.0.1/maps']),
            'maps.app.goo.gl/kosong' => Http::response('halaman biasa', 200),
        ]);

        $this->assertSame(-6.3601234, GoogleMapsLink::resolve('https://maps.app.goo.gl/ok')['lat']);
        $this->assertNull(GoogleMapsLink::resolve('https://maps.app.goo.gl/jahat'));
        $this->assertNull(GoogleMapsLink::resolve('https://maps.app.goo.gl/dalam'));
        $this->assertNull(GoogleMapsLink::resolve('https://maps.app.goo.gl/kosong'));
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'evil.example.com') || str_contains($request->url(), '127.0.0.1'));
    }

    public function test_link_endpoint_is_for_owners_and_validates(): void
    {
        $this->postJson('/pemilik/properti/tautan-maps', ['url' => self::LONG_LINK])->assertUnauthorized();

        $this->actingAs(User::where('email', 'rina@seatap.test')->firstOrFail())
            ->postJson('/pemilik/properti/tautan-maps', ['url' => self::LONG_LINK])->assertRedirect('/akun');

        $this->actingAs($this->sri)
            ->postJson('/pemilik/properti/tautan-maps', ['url' => self::LONG_LINK])
            ->assertOk()->assertJsonPath('lat', -6.3601234)->assertJsonPath('lng', 106.8301234);

        $this->postJson('/pemilik/properti/tautan-maps', ['url' => 'https://evil.example.com/maps'])->assertStatus(422)->assertJsonStructure(['message']);
        $this->postJson('/pemilik/properti/tautan-maps', ['url' => ''])->assertStatus(422);
    }

    public function test_address_is_located_via_openstreetmap_and_cached(): void
    {
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response([['lat' => '-6.3601', 'lon' => '106.8301']])]);

        $this->actingAs($this->sri)->getJson('/pemilik/properti/cari-titik?q='.urlencode('Jl. Margonda Raya, Depok'))
            ->assertOk()->assertJsonPath('lat', -6.3601)->assertJsonPath('lng', 106.8301);
        $this->getJson('/pemilik/properti/cari-titik?q='.urlencode('Jl. Margonda Raya, Depok'))->assertOk();

        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => $r->hasHeader('User-Agent') && str_contains($r->url(), 'countrycodes=id'));
        $this->getJson('/pemilik/properti/cari-titik?q=ab')->assertStatus(422);
    }

    public function test_locate_returns_null_when_nothing_is_found_or_the_service_fails(): void
    {
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response([], 200)]);
        $this->assertNull(AddressGeocoder::locate('Alamat yang tidak ada'));

        Http::fake(['nominatim.openstreetmap.org/*' => Http::response('', 500)]);
        $this->assertNull(AddressGeocoder::locate('Jl. Lain No. 5, Bogor'));
    }

    public function test_create_form_receives_key_and_requirement_flags(): void
    {
        $this->actingAs($this->sri)->get('/pemilik/properti/tambah')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('googleMapsKey', null)->where('googleAddressRequired', false));

        config(['services.google_maps.key' => 'KEY-UJI']);
        $this->get('/pemilik/properti/tambah')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('googleMapsKey', 'KEY-UJI')->where('googleAddressRequired', true));
    }

    public function test_without_a_key_the_address_can_still_be_typed_manually(): void
    {
        $this->actingAs($this->sri)->post('/pemilik/properti', $this->payload())->assertSessionHasNoErrors();

        $property = Property::where('name', 'Kos Uji Google')->firstOrFail();
        $this->assertNull($property->google_place_id);
        $this->assertNull($property->address_confirmed_at);
    }

    public function test_with_a_key_the_address_must_come_from_google_and_the_pin_must_be_confirmed(): void
    {
        config(['services.google_maps.key' => 'KEY-UJI']);
        $this->actingAs($this->sri);

        $this->post('/pemilik/properti', $this->payload())->assertSessionHasErrors('google_place_id');
        $this->post('/pemilik/properti', $this->payload(['google_place_id' => 'ChIJabc']))->assertSessionHasErrors('pin_confirmed');
        $this->post('/pemilik/properti', $this->payload(['google_maps_url' => 'https://evil.example.com/maps', 'pin_confirmed' => true]))->assertSessionHasErrors('google_maps_url');
        $this->assertSame(0, Property::where('name', 'Kos Uji Google')->count());

        $this->post('/pemilik/properti', $this->payload(['google_place_id' => 'ChIJabc', 'pin_confirmed' => true]))->assertSessionHasNoErrors();

        $property = Property::where('name', 'Kos Uji Google')->firstOrFail();
        $this->assertSame('ChIJabc', $property->google_place_id);
        $this->assertNotNull($property->address_confirmed_at);
        // Koordinat yang disimpan adalah titik yang dikonfirmasi pemilik.
        $this->assertEquals(-6.3601, $property->lat);
        $this->assertEquals(106.8301, $property->lng);
    }

    public function test_a_pasted_link_can_replace_the_place_id(): void
    {
        config(['services.google_maps.key' => 'KEY-UJI']);

        $this->actingAs($this->sri)->post('/pemilik/properti', $this->payload(['google_maps_url' => self::LONG_LINK, 'pin_confirmed' => true]))->assertSessionHasNoErrors();

        $property = Property::where('name', 'Kos Uji Google')->firstOrFail();
        $this->assertSame(self::LONG_LINK, $property->google_maps_url);
        $this->assertNull($property->google_place_id);
    }

    public function test_public_location_stays_approximate(): void
    {
        $this->actingAs($this->sri)->post('/pemilik/properti', $this->payload(['google_place_id' => 'ChIJabc', 'pin_confirmed' => true]));
        $property = Property::where('name', 'Kos Uji Google')->firstOrFail();

        $this->assertNotEquals((float) $property->lat, (float) $property->public_lat);
        $this->assertLessThan(0.0035, abs((float) $property->lat - (float) $property->public_lat));
    }
}
