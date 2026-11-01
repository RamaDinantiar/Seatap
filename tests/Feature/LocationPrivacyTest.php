<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\User;
use App\Support\GeoPrivacy;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/** Lokasi publik vs lokasi persis (TRD 6.2) dan data peta/rute. */
class LocationPrivacyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
    }

    public function test_public_point_is_always_100_to_300_meters_from_the_real_one(): void
    {
        foreach (range(1, 500) as $_) {
            [$lat, $lng] = GeoPrivacy::fuzz(-6.3602, 106.8328);
            $meters = GeoPrivacy::meters(-6.3602, 106.8328, $lat, $lng);
            $this->assertGreaterThanOrEqual(99, $meters);
            $this->assertLessThanOrEqual(301, $meters);
        }

        foreach (Property::all() as $p) {
            $m = GeoPrivacy::meters($p->lat, $p->lng, $p->public_lat, $p->public_lng);
            $this->assertTrue($m >= 99 && $m <= 301, "{$p->name} digeser {$m} m");
        }
    }

    public function test_public_page_never_exposes_the_exact_address_or_point(): void
    {
        $property = Property::where('status', 'aktif')->firstOrFail();

        $html = $this->get("/kos/{$property->slug}")->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('property.lat', $property->public_lat)
            ->where('property.lng', $property->public_lng)
            ->where('nearby.0.meters', fn ($m) => $m > 0 && $m <= 6000))->getContent();

        $this->assertStringNotContainsString($property->address_line, $html);
        $this->assertStringNotContainsString((string) $property->lat, $html);
        $this->assertDoesNotMatchRegularExpression('/No\.\s*\d+/', $property->publicArea());
    }

    public function test_tenant_sees_the_exact_location_of_their_own_room(): void
    {
        $dimas = User::where('email', 'dimas@seatap.test')->firstOrFail();
        $property = $dimas->tenancies()->where('status', 'aktif')->firstOrFail()->property;

        $this->actingAs($dimas)->get('/akun/kamar')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('property.lat', (float) $property->lat)
            ->where('property.address', $property->address_line)
            ->has('nearby'));
    }
}
