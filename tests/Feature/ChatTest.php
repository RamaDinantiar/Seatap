<?php

namespace Tests\Feature;

use App\Actions\Privacy\DeleteAccount;
use App\Actions\Privacy\ExportPersonalData;
use App\Enums\PropertyStatus;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\NotificationLog;
use App\Models\Property;
use App\Models\RentalApplication;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/** Chat di Seatap: calon penghuni bertanya ke pemilik kos tanpa membuat pengajuan sewa. */
class ChatTest extends TestCase
{
    use RefreshDatabase;

    private User $sri;

    private User $rina;

    private Property $property;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-10 09:00:00');
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        $this->sri = User::where('email', 'sri@seatap.test')->firstOrFail();
        $this->rina = User::where('email', 'rina@seatap.test')->firstOrFail();
        $this->property = Property::where('owner_id', $this->sri->id)->where('status', PropertyStatus::Aktif)->firstOrFail();
        DB::table('notifications')->delete();
    }

    private function start(User $as, string $body = 'Apakah masih ada kamar kosong?')
    {
        return $this->actingAs($as)->post('/akun/pesan', ['property_id' => $this->property->id, 'body' => $body]);
    }

    public function test_guest_must_log_in_before_chatting(): void
    {
        $this->post('/akun/pesan', ['property_id' => $this->property->id, 'body' => 'Halo'])->assertRedirect();
        $this->assertSame(0, Conversation::count());
    }

    public function test_tenant_starts_a_conversation_without_creating_a_rental_application(): void
    {
        $applications = RentalApplication::where('applicant_id', $this->rina->id)->count();

        $response = $this->start($this->rina);

        $conversation = Conversation::firstOrFail();
        $response->assertRedirect(route('tenant.messages.show', $conversation));
        $this->assertSame($this->sri->id, $conversation->owner_id);
        $this->assertSame($this->rina->id, $conversation->tenant_id);
        $this->assertSame(1, $conversation->messages()->count());
        $this->assertSame($applications, RentalApplication::where('applicant_id', $this->rina->id)->count());
    }

    public function test_second_message_reuses_the_same_conversation(): void
    {
        $this->start($this->rina);
        $this->start($this->rina, 'Boleh survei hari Sabtu?');

        $this->assertSame(1, Conversation::count());
        $this->assertSame(2, Message::count());
    }

    public function test_owner_is_notified_once_per_unread_batch(): void
    {
        $this->start($this->rina);
        $this->start($this->rina, 'Halo? Ada yang bisa dibantu?');

        $this->assertSame(1, NotificationLog::where('user_id', $this->sri->id)->where('template', 'pesan_baru')->count());
        $this->assertSame(1, $this->sri->unreadNotifications()->count());

        // Pemilik membuka percakapan, lalu penyewa menulis lagi: gelombang baru, pemberitahuan baru.
        $conversation = Conversation::firstOrFail();
        $this->actingAs($this->sri)->get("/pemilik/pesan/{$conversation->id}")->assertOk();
        $this->travel(1)->minutes();
        $this->start($this->rina, 'Terima kasih, saya tunggu.');

        $this->assertSame(2, NotificationLog::where('user_id', $this->sri->id)->where('template', 'pesan_baru')->count());
    }

    public function test_owner_sees_unread_badge_then_reading_clears_it_and_reply_reaches_tenant(): void
    {
        $this->start($this->rina);
        $conversation = Conversation::firstOrFail();

        $this->actingAs($this->sri)->get('/pemilik/pesan')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('owner/messages')
            ->where('ownerBadges.messages', 1)
            ->where('conversations.0.unread', 1)
            ->where('conversations.0.with', $this->rina->name));

        $this->actingAs($this->sri)->get("/pemilik/pesan/{$conversation->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('active.messages.0.mine', false)
            ->where('active.messages.0.body', 'Apakah masih ada kamar kosong?'));
        $this->assertSame(0, $conversation->fresh()->unreadFor($this->sri));

        $this->travel(1)->minutes();
        $this->actingAs($this->sri)->post("/pemilik/pesan/{$conversation->id}", ['body' => 'Masih ada 2 kamar.'])->assertSessionHasNoErrors();

        $this->actingAs($this->rina)->get('/akun/pesan')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('unreadMessages', 1)
            ->where('conversations.0.unread', 1)
            ->where('conversations.0.with', 'Pemilik '.$this->sri->firstName()));
        // Penyewa tidak mendapat pemberitahuan lonceng/WhatsApp untuk balasan: hanya penanda belum dibaca.
        $this->assertSame(0, NotificationLog::where('user_id', $this->rina->id)->count());
    }

    public function test_conversations_are_private_to_their_participants(): void
    {
        $this->start($this->rina);
        $conversation = Conversation::firstOrFail();
        $dimas = User::where('email', 'dimas@seatap.test')->firstOrFail();
        $budi = User::where('email', 'budi@seatap.test')->firstOrFail();

        $this->actingAs($dimas)->get("/akun/pesan/{$conversation->id}")->assertNotFound();
        $this->actingAs($dimas)->post("/akun/pesan/{$conversation->id}", ['body' => 'Mengintip'])->assertNotFound();
        $this->actingAs($budi)->get("/pemilik/pesan/{$conversation->id}")->assertNotFound();
        $this->actingAs($budi)->post("/pemilik/pesan/{$conversation->id}", ['body' => 'Mengintip'])->assertNotFound();
        $this->assertSame(1, Message::count());
    }

    public function test_owner_account_cannot_start_a_conversation(): void
    {
        $this->start($this->sri);

        $this->assertSame(0, Conversation::count());
    }

    public function test_message_is_validated(): void
    {
        $this->start($this->rina, '   ')->assertSessionHasErrors('body');
        $this->start($this->rina, str_repeat('a', Message::MAX_LENGTH + 1))->assertSessionHasErrors('body');
        $this->assertSame(0, Message::count());
    }

    public function test_cannot_chat_with_an_inactive_property(): void
    {
        $this->property->update(['status' => PropertyStatus::Draf]);

        $this->start($this->rina)->assertNotFound();
        $this->assertSame(0, Conversation::count());
    }

    public function test_whatsapp_option_is_only_for_logged_in_users_and_only_when_enabled(): void
    {
        $this->sri->ownerProfile()->update(['whatsapp_contact_enabled' => true, 'whatsapp_contact_phone' => '+6281234567890']);

        $this->get("/kos/{$this->property->slug}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('property.whatsapp_url', null)->where('chat.can_chat', false)->where('isGuest', true));

        $this->actingAs($this->rina)->get("/kos/{$this->property->slug}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('chat.can_chat', true)->where('chat.existing_url', null)
            ->where('property.whatsapp_url', fn ($url) => str_starts_with($url, 'https://wa.me/6281234567890')));

        $this->sri->ownerProfile()->update(['whatsapp_contact_enabled' => false]);
        $this->actingAs($this->rina)->get("/kos/{$this->property->slug}")->assertInertia(fn (AssertableInertia $page) => $page->where('property.whatsapp_url', null));
    }

    public function test_property_page_links_to_existing_conversation(): void
    {
        $this->start($this->rina);
        $conversation = Conversation::firstOrFail();

        $this->actingAs($this->rina)->get("/kos/{$this->property->slug}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('chat.existing_url', route('tenant.messages.show', $conversation)));
    }

    public function test_owner_sets_whatsapp_contact(): void
    {
        $this->actingAs($this->sri)->patch('/pemilik/akun/kontak', ['whatsapp_enabled' => true, 'whatsapp_phone' => '0812 3456 7890'])->assertSessionHasNoErrors();
        $profile = $this->sri->ownerProfile()->first();
        $this->assertTrue($profile->whatsapp_contact_enabled);
        $this->assertSame('+6281234567890', $profile->whatsapp_contact_phone);

        $this->patch('/pemilik/akun/kontak', ['whatsapp_enabled' => true, 'whatsapp_phone' => 'abc'])->assertSessionHasErrors('whatsapp_phone');
        $this->patch('/pemilik/akun/kontak', ['whatsapp_enabled' => false, 'whatsapp_phone' => ''])->assertSessionHasNoErrors();
        $this->assertFalse($this->sri->ownerProfile()->first()->whatsapp_contact_enabled);
    }

    public function test_deleting_account_removes_chats_and_export_includes_own_messages(): void
    {
        $this->start($this->rina, 'Pesan saya sendiri');
        $conversation = Conversation::firstOrFail();
        $this->actingAs($this->sri)->post("/pemilik/pesan/{$conversation->id}", ['body' => 'Balasan pemilik']);

        $export = app(ExportPersonalData::class)->handle($this->rina);
        $this->assertSame(['Pesan saya sendiri'], array_column($export['pesan_chat'], 'isi'));

        app(DeleteAccount::class)->handle($this->rina);

        $this->assertSame(0, Conversation::count());
        $this->assertSame(0, Message::count());
    }
}
