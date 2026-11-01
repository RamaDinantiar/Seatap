<?php

namespace Tests\Feature;

use App\Enums\AccountType;
use App\Enums\PaymentStatus;
use App\Enums\PropertyStatus;
use App\Filament\Resources\Payments\Pages\ManagePayments;
use App\Filament\Resources\Properties\Pages\ViewProperty;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Property;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Admin Platform (PRD 7.14) dan alur verifikasi properti dari sisi pemilik (OWN-PROP-01). */
class AdminPlatformTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $sri;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        Storage::fake('public');
        $this->admin = User::where('account_type', AccountType::Admin)->firstOrFail();
        $this->sri = User::where('email', 'sri@seatap.test')->firstOrFail();
    }

    private function asAdmin(): static
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        return $this->actingAs($this->admin);
    }

    /** Properti draf baru milik Sri lewat form tambah properti. */
    private function draftProperty(): Property
    {
        $this->actingAs($this->sri)->post('/pemilik/properti', [
            'name' => 'Kos Uji Verifikasi', 'gender_type' => 'campur', 'description' => 'Kos dekat stasiun.',
            'address_line' => 'Jl. Uji No. 1', 'district' => 'Beji', 'city' => 'Depok', 'province' => 'Jawa Barat',
            'lat' => -6.36, 'lng' => 106.83, 'deposit_amount' => 0, 'allowed_billing_cycles' => ['1'], 'grace_days' => 0,
            'room_type' => ['name' => 'Standar', 'monthly_price' => 1_000_000], 'rooms' => ['start' => 1, 'count' => 2, 'floor' => 1],
        ])->assertSessionHasNoErrors();

        return Property::where('name', 'Kos Uji Verifikasi')->latest('id')->firstOrFail();
    }

    public function test_only_admins_reach_the_panel_and_admins_must_use_the_panel_login(): void
    {
        $this->actingAs($this->sri)->get('/admin')->assertForbidden();

        $this->post('/logout');
        $this->post('/login', ['login' => $this->admin->email, 'password' => 'password1'])->assertSessionHasErrors('login');
        $this->assertGuest();

        $this->get('/_demo/masuk/admin@seatap.test')->assertNotFound();
    }

    public function test_admin_without_two_factor_is_sent_to_set_it_up(): void
    {
        $this->assertNull($this->admin->two_factor_secret);
        $this->actingAs($this->admin)->get('/admin')->assertRedirectContains('multi-factor-authentication');
    }

    public function test_owner_uploads_photos_without_gps_metadata_and_with_webp_variants(): void
    {
        $property = $this->draftProperty();

        $this->post("/pemilik/properti/{$property->id}/foto", [
            'photos' => [UploadedFile::fake()->image('depan.jpg', 2400, 1600), UploadedFile::fake()->image('kamar.png', 800, 600)],
        ])->assertSessionHasNoErrors();

        $photos = $property->photos()->get();
        $this->assertCount(2, $photos);

        foreach ($photos as $photo) {
            Storage::disk('public')->assertExists($photo->path);
            foreach ([320, 768, 1280, 1920] as $w) {
                Storage::disk('public')->assertExists(str_replace('.jpg', "-{$w}.webp", $photo->path));
            }
        }

        $size = getimagesizefromstring(Storage::disk('public')->get($photos[0]->path));
        $this->assertSame(1920, $size[0], 'Foto lebar diperkecil ke 1920 px.');

        $this->post("/pemilik/properti/{$property->id}/foto", ['photos' => [UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf')]])
            ->assertSessionHasErrors('photos.0');

        $this->delete("/pemilik/properti/{$property->id}/foto/{$photos[1]->id}");
        $this->assertCount(1, $property->photos()->get());
        Storage::disk('public')->assertMissing($photos[1]->path);
    }

    public function test_draft_cannot_be_submitted_until_requirements_are_met(): void
    {
        $property = $this->draftProperty();

        $this->post("/pemilik/properti/{$property->id}/ajukan")->assertSessionHasErrors('status');
        $this->assertSame(PropertyStatus::Draf, $property->fresh()->status);

        $this->post("/pemilik/properti/{$property->id}/foto", ['photos' => [
            UploadedFile::fake()->image('1.jpg'), UploadedFile::fake()->image('2.jpg'), UploadedFile::fake()->image('3.jpg'),
        ]]);
        $this->post("/pemilik/properti/{$property->id}/ajukan")->assertSessionHasNoErrors();

        $property->refresh();
        $this->assertSame(PropertyStatus::MenungguVerifikasi, $property->status);
        $this->assertNotNull($property->submitted_at);
        $this->get("/kos/{$property->slug}")->assertNotFound();
    }

    public function test_admin_approves_or_rejects_a_submitted_property(): void
    {
        $property = $this->draftProperty();
        $property->update(['status' => PropertyStatus::MenungguVerifikasi, 'submitted_at' => now()]);
        $other = $this->draftProperty();
        $other->update(['name' => 'Kos Kedua', 'status' => PropertyStatus::MenungguVerifikasi, 'submitted_at' => now()]);

        $this->asAdmin();
        Livewire::test(ViewProperty::class, ['record' => $property->getRouteKey()])->callAction('approve')->assertHasNoActionErrors();
        Livewire::test(ViewProperty::class, ['record' => $other->getRouteKey()])->callAction('reject', ['reason' => 'Foto tidak sesuai alamat.'])->assertHasNoActionErrors();

        $property->refresh();
        $this->assertSame(PropertyStatus::Aktif, $property->status);
        $this->assertNotNull($property->verified_at);
        $this->get("/kos/{$property->slug}")->assertOk();

        $this->assertSame(PropertyStatus::Ditolak, $other->fresh()->status);
        $this->assertSame('Foto tidak sesuai alamat.', $other->fresh()->rejection_reason);
    }

    public function test_admin_suspends_an_active_property_and_it_leaves_search(): void
    {
        $property = Property::where('status', PropertyStatus::Aktif)->firstOrFail();

        $this->asAdmin();
        Livewire::test(ViewProperty::class, ['record' => $property->getRouteKey()])->callAction('suspend', ['reason' => 'Laporan iklan palsu.']);

        $this->assertSame(PropertyStatus::Nonaktif, $property->fresh()->status);
        $this->get("/kos/{$property->slug}")->assertNotFound();

        Livewire::test(ViewProperty::class, ['record' => $property->getRouteKey()])->callAction('reactivate');
        $this->assertSame(PropertyStatus::Aktif, $property->fresh()->status);
    }

    public function test_blocked_user_is_logged_out_and_cannot_log_in(): void
    {
        $dimas = User::where('email', 'dimas@seatap.test')->firstOrFail();

        $this->asAdmin();
        Livewire::test(ManageUsers::class)->callAction(TestAction::make('block')->table($dimas), ['reason' => 'Penipuan.']);
        $this->assertTrue($dimas->fresh()->isBlocked());

        // Sesi lama: pengguna dimuat ulang dari database di setiap request.
        $this->actingAs($dimas->fresh())->get('/akun')->assertRedirect('/masuk');
        $this->assertGuest();
        $this->post('/login', ['login' => 'dimas@seatap.test', 'password' => 'password1'])->assertSessionHasErrors();

        $this->asAdmin();
        Livewire::test(ManageUsers::class)->callAction(TestAction::make('unblock')->table($dimas));
        $this->assertSame('aktif', $dimas->fresh()->status);
    }

    public function test_admin_resolves_a_payment_that_needs_review(): void
    {
        $invoice = Invoice::where('owner_id', $this->sri->id)->where('status', 'belum_dibayar')->firstOrFail();
        $invoice->update(['status' => 'pending']);
        $payment = $invoice->payments()->create([
            'owner_id' => $invoice->owner_id, 'channel' => 'online', 'provider' => 'simulasi', 'amount' => $invoice->total_amount,
            'status' => PaymentStatus::PerluDitinjau, 'failure_reason' => 'Nominal diterima 1, seharusnya '.$invoice->total_amount,
        ]);

        $this->asAdmin();
        Livewire::test(ManagePayments::class)->callAction(TestAction::make('accept')->table($payment));

        $this->assertSame(PaymentStatus::Berhasil, $payment->fresh()->status);
        $this->assertSame('lunas', $invoice->fresh()->status->value);
        $this->assertSame(0, Payment::where('status', PaymentStatus::PerluDitinjau)->count());
    }
}
