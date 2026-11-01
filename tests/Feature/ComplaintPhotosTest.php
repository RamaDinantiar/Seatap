<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\ComplaintPhoto;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/** Foto keluhan (PRD CMP-01 KP1, CMP-02 KP2) di penyimpanan privat dengan signed URL 10 menit (TRD 11). */
class ComplaintPhotosTest extends TestCase
{
    use RefreshDatabase;

    private User $dimas;

    private User $sri;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        Storage::fake('local');
        $this->dimas = User::where('email', 'dimas@seatap.test')->firstOrFail();
        $this->sri = User::where('email', 'sri@seatap.test')->firstOrFail();
    }

    private function createWithPhotos(int $count): Complaint
    {
        $this->actingAs($this->dimas)->post('/akun/keluhan', [
            'category' => 'listrik', 'title' => 'Lampu mati', 'description' => 'Lampu kamar mati sejak kemarin.',
            'photos' => array_map(fn ($i) => UploadedFile::fake()->image("lampu{$i}.jpg", 3000, 2000), range(1, $count)),
        ])->assertSessionHasNoErrors();

        return Complaint::where('tenant_id', $this->dimas->id)->where('title', 'Lampu mati')->latest('id')->firstOrFail();
    }

    public function test_tenant_attaches_up_to_three_private_photos(): void
    {
        $complaint = $this->createWithPhotos(2);
        $photos = $complaint->photos()->get();

        $this->assertCount(2, $photos);
        foreach ($photos as $photo) {
            Storage::disk('local')->assertExists($photo->path);
            $this->assertSame(1600, getimagesizefromstring(Storage::disk('local')->get($photo->path))[0], 'Diperkecil ke 1600 px.');
            $this->assertFileDoesNotExist(storage_path('app/public/'.$photo->path), 'Tidak pernah di disk publik.');
        }

        $this->post('/akun/keluhan', [
            'category' => 'air', 'title' => 'Kebanyakan', 'description' => 'x',
            'photos' => array_map(fn ($i) => UploadedFile::fake()->image("{$i}.jpg"), range(1, 4)),
        ])->assertSessionHasErrors(['photos' => 'Maksimal 3 foto.']);

        $this->post('/akun/keluhan', ['category' => 'air', 'title' => 'Besar', 'description' => 'x', 'photos' => [UploadedFile::fake()->image('a.jpg')->size(6000)]])
            ->assertSessionHasErrors('photos.0');
    }

    public function test_only_the_tenant_the_owner_and_admins_can_open_a_photo_via_a_signed_url(): void
    {
        $photo = $this->createWithPhotos(1)->photos()->firstOrFail();
        $url = $photo->signedUrl();

        $this->actingAs($this->dimas)->get($url)->assertOk()->assertHeader('content-type', 'image/jpeg');
        $this->actingAs($this->sri)->get($url)->assertOk();
        $this->actingAs(User::where('account_type', 'admin')->firstOrFail())->get($url)->assertOk();

        $this->actingAs(User::where('email', 'rina@seatap.test')->firstOrFail())->get($url)->assertNotFound();
        $this->actingAs(User::where('email', 'budi@seatap.test')->firstOrFail())->get($url)->assertNotFound();

        // Tanpa tanda tangan, atau setelah 10 menit, link tidak bisa dipakai.
        $this->actingAs($this->dimas)->get(route('complaint-photos.show', $photo))->assertForbidden();
        $this->travel(11)->minutes();
        $this->get($url)->assertForbidden();
    }

    public function test_owner_reply_can_include_photos_and_both_sides_see_them(): void
    {
        $complaint = $this->createWithPhotos(1);

        $this->actingAs($this->sri)->post("/pemilik/keluhan/{$complaint->id}/status", [
            'status' => 'selesai', 'photos' => [UploadedFile::fake()->image('sudah-diperbaiki.jpg')],
        ])->assertSessionHasNoErrors();

        $update = $complaint->updates()->where('to_status', 'selesai')->firstOrFail();
        $this->assertSame(1, ComplaintPhoto::where('complaint_update_id', $update->id)->count());

        $this->actingAs($this->dimas)->get("/akun/keluhan/{$complaint->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('complaint.photos', 1)
            ->where('complaint.photos.0.url', fn ($url) => str_contains($url, 'signature='))
            ->has('complaint.updates.1.photos', 1));

        $this->actingAs($this->sri)->get('/pemilik/keluhan')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('complaints', fn ($list) => count(collect($list)->firstWhere('id', $complaint->id)['photos']) === 1));
    }

    public function test_photo_alone_counts_as_an_owner_reply(): void
    {
        $complaint = $this->createWithPhotos(0);

        $this->actingAs($this->sri)->post("/pemilik/keluhan/{$complaint->id}/status", [])->assertSessionHasErrors('message');
        $this->post("/pemilik/keluhan/{$complaint->id}/status", ['photos' => [UploadedFile::fake()->image('cek.jpg')]])->assertSessionHasNoErrors();
    }
}
