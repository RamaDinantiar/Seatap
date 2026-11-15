<?php

namespace Tests\Feature;

use App\Actions\Privacy\DeleteAccount;
use App\Actions\Privacy\ExportPersonalData;
use App\Models\Facility;
use App\Models\Property;
use App\Models\User;
use App\Support\SearchPreferences;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\RegistersWithOtp;
use Tests\TestCase;

/** Pendaftaran multi-langkah: akun (langkah 1), kebutuhan kos dan profil (pencari), atau data usaha (pemilik). */
class OnboardingTest extends TestCase
{
    use RefreshDatabase, RegistersWithOtp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-10 09:00:00');
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
    }

    /** Daftar, verifikasi OTP, lalu masuk: masuk pertama setelah verifikasi mengarah ke /mulai. */
    private function register(string $type = 'penyewa', string $contact = 'calon@contoh.test'): User
    {
        $user = $this->registerAndVerify(['account_type' => $type, 'contact' => $contact]);

        $this->post('/login', ['login' => $contact, 'password' => 'Rahasia#123'])->assertRedirect('/mulai');

        return $user;
    }

    public function test_guest_cannot_open_onboarding(): void
    {
        $this->get('/mulai')->assertRedirect('/masuk');
        $this->post('/mulai/preferensi', [])->assertRedirect('/masuk');
    }

    public function test_tenant_registration_leads_to_onboarding_with_options(): void
    {
        $this->register();

        $this->get('/mulai')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('auth/onboarding')
            ->where('role', 'penyewa')
            ->where('preferences', null)
            ->has('areaOptions')->has('facilityOptions')->has('genders')->has('occupations'));
    }

    public function test_tenant_saves_preferences_and_profile_then_finishes_to_home(): void
    {
        $user = $this->register();
        $facility = Facility::where('is_filterable', true)->firstOrFail();

        $this->post('/mulai/preferensi', [
            'location' => 'Universitas Indonesia', 'budget_min' => 800_000, 'budget_max' => 1_500_000,
            'type' => 'putri', 'cycle' => 1, 'move_in' => '2026-12-01', 'facilities' => [$facility->id],
        ])->assertSessionHasNoErrors();

        $prefs = $user->fresh()->tenantProfile->preferences;
        $this->assertSame('Universitas Indonesia', $prefs['location']);
        $this->assertSame(1_500_000, $prefs['budget_max']);
        $this->assertSame('putri', $prefs['type']);
        $this->assertSame([$facility->id], $prefs['facilities']);
        $this->assertNotNull($prefs['area'] ?? null, 'lokasi yang dikenali dipetakan ke area');

        $this->post('/mulai/profil', [
            'gender' => 'perempuan', 'occupation' => 'mahasiswa', 'institution' => 'UI',
            'emergency_contact_name' => 'Ibu', 'emergency_contact_phone' => '081234567890',
        ])->assertSessionHasNoErrors();
        $this->assertTrue((bool) $user->fresh()->tenantProfile->isComplete());

        $this->post('/mulai/selesai')->assertRedirect('/akun');
        $this->assertNotNull($user->fresh()->tenantProfile->onboarding_completed_at);

        // Sudah selesai: membuka /mulai lagi mengarah ke beranda.
        $this->get('/mulai')->assertRedirect('/akun');
    }

    public function test_every_step_can_be_skipped(): void
    {
        $user = $this->register();

        $this->post('/mulai/selesai')->assertRedirect('/akun');
        $profile = $user->fresh()->tenantProfile;
        $this->assertNotNull($profile->onboarding_completed_at);
        $this->assertNull($profile->preferences);
    }

    public function test_finish_returns_to_the_intended_page(): void
    {
        $this->register();
        $this->withSession(['url.intended' => '/akun/favorit'])->post('/mulai/selesai')->assertRedirect('/akun/favorit');
    }

    public function test_preferences_are_validated(): void
    {
        $this->register();

        $this->post('/mulai/preferensi', ['budget_min' => 2_000_000, 'budget_max' => 1_000_000])->assertSessionHasErrors('budget_max');
        $this->post('/mulai/preferensi', ['type' => 'asing'])->assertSessionHasErrors('type');
        $this->post('/mulai/preferensi', ['cycle' => 5])->assertSessionHasErrors('cycle');
        $this->post('/mulai/preferensi', ['move_in' => '2026-11-10'])->assertSessionHasErrors('move_in');
        $this->post('/mulai/preferensi', ['move_in' => '2028-01-01'])->assertSessionHasErrors('move_in');
        $this->post('/mulai/preferensi', ['facilities' => [999999]])->assertSessionHasErrors('facilities.0');
        $this->post('/mulai/preferensi', ['facilities' => range(1, 9)])->assertSessionHasErrors('facilities');
        $this->post('/mulai/profil', ['gender' => 'robot'])->assertSessionHasErrors('gender');
    }

    public function test_empty_preferences_store_nothing(): void
    {
        $user = $this->register();
        $this->post('/mulai/preferensi', ['location' => '  ', 'budget_min' => 0, 'type' => '', 'cycle' => ''])->assertSessionHasNoErrors();
        $this->assertNull($user->fresh()->tenantProfile->preferences);
    }

    public function test_owner_onboarding_saves_business_and_cannot_use_tenant_steps(): void
    {
        $owner = $this->register('pemilik', 'juragan@contoh.test');

        $this->get('/mulai')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('role', 'pemilik')->has('propertyCounts')->where('business.business_name', null));

        $this->post('/mulai/usaha', ['business_name' => 'Kos Mawar', 'city' => 'Depok', 'expected_properties' => '2-3'])->assertSessionHasNoErrors();
        $profile = $owner->fresh()->ownerProfile;
        $this->assertSame('Kos Mawar', $profile->business_name);
        $this->assertSame('Depok', $profile->city);
        $this->assertSame('2-3', $profile->expected_properties);

        $this->post('/mulai/usaha', ['expected_properties' => '999'])->assertSessionHasErrors('expected_properties');
        $this->post('/mulai/preferensi', ['type' => 'putra'])->assertForbidden();

        $this->post('/mulai/selesai')->assertRedirect('/pemilik');
        $this->assertNotNull($owner->fresh()->ownerProfile->onboarding_completed_at);
    }

    public function test_tenant_cannot_use_owner_step(): void
    {
        $this->register();
        $this->post('/mulai/usaha', ['business_name' => 'X'])->assertForbidden();
    }

    public function test_preferences_can_be_edited_later_including_the_target_location(): void
    {
        $user = $this->register();
        $this->post('/mulai/preferensi', ['location' => 'Universitas Indonesia', 'type' => 'putri']);

        $this->get('/akun/profil')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('preferences.location', 'Universitas Indonesia')->has('areaOptions'));

        $this->put('/akun/profil/preferensi', ['location' => 'Kemang, Jakarta Selatan', 'budget_max' => 3_000_000])->assertSessionHasNoErrors();
        $prefs = $user->fresh()->tenantProfile->preferences;
        $this->assertSame('Kemang, Jakarta Selatan', $prefs['location']);
        $this->assertSame(3_000_000, $prefs['budget_max']);
        $this->assertArrayNotHasKey('type', $prefs, 'isian yang dikosongkan ikut terhapus');
    }

    public function test_seeker_home_recommends_properties_from_preferences_and_search_offers_to_apply_them(): void
    {
        $user = $this->register();

        // Tanpa preferensi: ajakan mengatur preferensi, tanpa rekomendasi.
        $this->get('/akun')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('tenant/seeker-home')->where('preferences', null)->where('recommended', []));

        $this->post('/mulai/preferensi', ['location' => 'Depok', 'budget_max' => 5_000_000]);

        // Di tes, instance pengguna yang sama dipakai antar-request dan relasinya di-cache; di produksi dimuat ulang.
        $this->actingAs($user->fresh());

        $this->get('/akun')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('preferences.summary.0', 'Depok')
            ->where('preferences.search_url', fn ($url) => str_starts_with($url, '/akun/cari?') && str_contains($url, 'harga_maks=5000000'))
            ->has('recommended'));

        // /akun/cari tanpa filter menawarkan preferensi; dengan filter tidak.
        $this->get('/akun/cari')->assertInertia(fn (AssertableInertia $page) => $page->where('preference.summary.0', 'Depok'));
        $this->get('/akun/cari?lokasi=Bogor')->assertInertia(fn (AssertableInertia $page) => $page->where('preference', null));
    }

    public function test_apply_form_defaults_come_from_preferences(): void
    {
        $this->register();
        $property = Property::where('status', 'aktif')->firstOrFail();
        $cycle = $property->allowed_billing_cycles[0];
        $this->post('/mulai/preferensi', ['move_in' => '2026-11-25', 'cycle' => $cycle]);

        $this->get("/kos/{$property->slug}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('applyDefaults.move_in', '2026-11-25')->where('applyDefaults.cycle', $cycle));
    }

    public function test_preference_summary_and_filters_mapping(): void
    {
        $prefs = ['location' => 'UI Depok', 'area' => 'sekitar-ui-depok', 'budget_min' => 800_000, 'budget_max' => 1_500_000, 'type' => 'putri', 'cycle' => 3];

        $filters = SearchPreferences::toFilters($prefs);
        $this->assertSame('sekitar-ui-depok', $filters['area']);
        $this->assertSame('putri', $filters['tipe']);
        $this->assertSame(800_000, $filters['harga_min']);
        $this->assertSame([], SearchPreferences::toFilters(null));

        $summary = SearchPreferences::summary($prefs);
        $this->assertContains('Rp800.000 – Rp1.500.000', $summary);
        $this->assertContains('Kos Putri', $summary);
        $this->assertContains('Bayar tiap 3 bulan', $summary);
    }

    public function test_deleting_account_clears_preferences_and_export_includes_them(): void
    {
        $user = $this->register();
        $this->post('/mulai/preferensi', ['location' => 'Universitas Indonesia']);

        $export = app(ExportPersonalData::class)->handle($user->fresh());
        $this->assertSame('Universitas Indonesia', $export['preferensi_pencarian']['location']);

        app(DeleteAccount::class)->handle($user->fresh());
        $this->assertNull($user->fresh()->tenantProfile->preferences);
    }
}
