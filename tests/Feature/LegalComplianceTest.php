<?php

namespace Tests\Feature;

use App\Actions\Privacy\DeleteAccount;
use App\Enums\TenancyStatus;
use App\Models\Invoice;
use App\Models\Property;
use App\Models\RentalApplication;
use App\Models\Tenancy;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/** Kepatuhan UU PDP & PP 80/2019: dokumen legal, bukti persetujuan, hak akses dan hapus data. */
class LegalComplianceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
    }

    public function test_legal_pages_are_public_and_versioned(): void
    {
        $this->get('/kebijakan-privasi')->assertOk()->assertInertia(fn (AssertableInertia $p) => $p
            ->component('public/privacy')->where('version', config('seatap.legal.privacy_version'))->where('reviewed', false)->where('seo.canonical', url('/kebijakan-privasi')));
        $this->get('/syarat-ketentuan')->assertOk()->assertInertia(fn (AssertableInertia $p) => $p->component('public/terms'));
        $this->assertStringContainsString(url('/kebijakan-privasi'), $this->get('/sitemap.xml')->getContent());
    }

    public function test_registration_requires_and_records_consent(): void
    {
        $input = ['account_type' => 'penyewa', 'name' => 'Sinta', 'contact' => 'sinta@contoh.test', 'password' => 'Rahasia#123', 'password_confirmation' => 'Rahasia#123'];

        $this->post('/register', $input)->assertSessionHasErrors(['terms' => 'Centang persetujuan Syarat & Ketentuan dan Kebijakan Privasi untuk melanjutkan.']);
        $this->assertGuest();

        $this->post('/register', [...$input, 'terms' => '1'])->assertRedirect('/verifikasi');
        $user = User::where('email', 'sinta@contoh.test')->firstOrFail();
        $this->assertNotNull($user->terms_accepted_at);
        $this->assertSame(config('seatap.legal.terms_version'), $user->terms_version);
        $this->assertSame(config('seatap.legal.privacy_version'), $user->privacy_version);
    }

    public function test_user_downloads_a_copy_of_their_own_data_only(): void
    {
        $dimas = User::where('email', 'dimas@seatap.test')->firstOrFail();
        $response = $this->actingAs($dimas)->get('/data-saya/unduh')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $data = json_decode($response->streamedContent(), true);

        $this->assertSame('dimas@seatap.test', $data['akun']['email']);
        $this->assertNotEmpty($data['penghunian']);
        $this->assertNotEmpty($data['tagihan']);
        $this->assertArrayHasKey('kontak_darurat', $data['profil_penyewa']);

        $sri = User::where('email', 'sri@seatap.test')->firstOrFail();
        $owner = json_decode($this->actingAs($sri)->get('/data-saya/unduh')->streamedContent(), true);
        $this->assertNotEmpty($owner['properti']);
        $this->assertArrayNotHasKey('penghunian', $owner, 'Data penghuni adalah data pribadi orang lain, tidak ikut diekspor.');
        $this->assertStringNotContainsString('dimas@seatap.test', json_encode($owner));
    }

    public function test_tenant_with_active_lease_cannot_delete_account(): void
    {
        $dimas = User::where('email', 'dimas@seatap.test')->firstOrFail();

        $this->actingAs($dimas)->get('/akun/profil')->assertInertia(fn (AssertableInertia $p) => $p->where('privacy.deleteBlockers.0', fn ($b) => str_contains($b, 'sewa yang berjalan')));
        $this->post('/data-saya/hapus', ['password' => 'password1', 'confirmation' => 'HAPUS'])->assertSessionHasErrors('confirmation');
        $this->assertSame('dimas@seatap.test', $dimas->fresh()->email);
    }

    public function test_tenant_without_obligations_deletes_account_and_records_are_anonymized(): void
    {
        $rina = User::where('email', 'rina@seatap.test')->firstOrFail();
        $application = RentalApplication::where('applicant_id', $rina->id)->where('status', 'diajukan')->firstOrFail();
        $this->assertSame([], app(DeleteAccount::class)->blockers($rina));

        $this->actingAs($rina)->post('/data-saya/hapus', ['password' => 'salah', 'confirmation' => 'HAPUS'])->assertSessionHasErrors('password');
        $this->post('/data-saya/hapus', ['password' => 'password1', 'confirmation' => 'hapus'])->assertSessionHasErrors('confirmation');

        $this->post('/data-saya/hapus', ['password' => 'password1', 'confirmation' => 'HAPUS'])->assertRedirect('/');
        $this->assertGuest();

        $rina->refresh();
        $this->assertSame('Pengguna terhapus', $rina->name);
        $this->assertNull($rina->email);
        $this->assertNull($rina->phone);
        $this->assertSame('dihapus', $rina->status);
        $this->assertNull($rina->tenantProfile->institution);
        $this->assertSame(0, $rina->favorites()->count());
        $this->assertSame('dibatalkan', $application->fresh()->status->value);

        $this->post('/login', ['login' => 'rina@seatap.test', 'password' => 'password1'])->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_owner_with_live_properties_cannot_delete_account(): void
    {
        $sri = User::where('email', 'sri@seatap.test')->firstOrFail();

        $this->actingAs($sri)->get('/pemilik/akun')->assertOk()->assertInertia(fn (AssertableInertia $p) => $p
            ->component('owner/account')->where('privacy.deleteBlockers', fn ($b) => count($b) >= 2));

        Property::where('owner_id', $sri->id)->update(['status' => 'nonaktif']);
        Tenancy::where('owner_id', $sri->id)->update(['status' => TenancyStatus::Berakhir]);
        Invoice::where('owner_id', $sri->id)->whereIn('status', ['belum_dibayar', 'pending'])->update(['status' => 'dibatalkan']);
        $this->assertSame([], app(DeleteAccount::class)->blockers($sri));
    }
}
