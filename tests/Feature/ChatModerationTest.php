<?php

namespace Tests\Feature;

use App\Actions\Privacy\DeleteAccount;
use App\Enums\AccountType;
use App\Enums\PropertyStatus;
use App\Filament\Resources\MessageReports\Pages\ManageMessageReports;
use App\Models\ChatBlock;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageReport;
use App\Models\NotificationLog;
use App\Models\Property;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Livewire\Livewire;
use Tests\TestCase;

/** Blokir dan laporan pesan oleh pemilik kos. */
class ChatModerationTest extends TestCase
{
    use RefreshDatabase;

    private User $sri;

    private User $rina;

    private Property $property;

    private Conversation $conversation;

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

        $this->actingAs($this->rina)->post('/akun/pesan', ['property_id' => $this->property->id, 'body' => 'Halo kak'])->assertSessionHasNoErrors();
        $this->conversation = Conversation::firstOrFail();
    }

    private function say(string $body): Message
    {
        $this->travel(1)->minutes();
        $this->actingAs($this->rina)->post("/akun/pesan/{$this->conversation->id}", ['body' => $body])->assertSessionHasNoErrors();

        return Message::where('body', $body)->firstOrFail();
    }

    public function test_blocking_closes_the_conversation_both_ways_and_unblocking_reopens_it(): void
    {
        $this->actingAs($this->sri)->post("/pemilik/pesan/{$this->conversation->id}/blokir")->assertSessionHasNoErrors();
        $this->assertTrue(ChatBlock::between($this->sri->id, $this->rina->id));

        // Penyewa tidak bisa membalas maupun memulai percakapan baru.
        $this->actingAs($this->rina)->post("/akun/pesan/{$this->conversation->id}", ['body' => 'Kok tidak dibalas?'])->assertSessionHasErrors('body');
        $this->post('/akun/pesan', ['property_id' => $this->property->id, 'body' => 'Coba lagi'])->assertSessionHasErrors('body');
        $this->assertSame(1, Message::count());

        // Pemilik juga tidak bisa membalas sebelum membuka blokir.
        $this->actingAs($this->sri)->post("/pemilik/pesan/{$this->conversation->id}", ['body' => 'Halo'])->assertSessionHasErrors('body');

        $this->get('/pemilik/pesan')->assertInertia(fn (AssertableInertia $page) => $page->where('conversations.0.blocked', true));
        $this->get("/pemilik/pesan/{$this->conversation->id}")->assertInertia(fn (AssertableInertia $page) => $page->where('active.blocked', true));
        $this->actingAs($this->rina)->get("/akun/pesan/{$this->conversation->id}")->assertInertia(fn (AssertableInertia $page) => $page->where('active.blocked', true));

        $this->actingAs($this->sri)->delete("/pemilik/pesan/{$this->conversation->id}/blokir")->assertSessionHasNoErrors();
        $this->assertFalse(ChatBlock::between($this->sri->id, $this->rina->id));
        $this->actingAs($this->rina)->post("/akun/pesan/{$this->conversation->id}", ['body' => 'Terima kasih'])->assertSessionHasNoErrors();
        $this->assertSame(2, Message::count());
    }

    public function test_blocked_tenant_does_not_notify_the_owner_and_block_is_per_owner(): void
    {
        $this->actingAs($this->sri)->post("/pemilik/pesan/{$this->conversation->id}/blokir");
        $before = NotificationLog::where('template', 'pesan_baru')->count();
        $this->actingAs($this->rina)->post("/akun/pesan/{$this->conversation->id}", ['body' => 'Halo?']);
        $this->assertSame($before, NotificationLog::where('template', 'pesan_baru')->count());

        // Pemilik lain tetap bisa dihubungi.
        $budi = User::where('email', 'budi@seatap.test')->firstOrFail();
        $other = Property::where('owner_id', $budi->id)->where('status', PropertyStatus::Aktif)->firstOrFail();
        $this->actingAs($this->rina)->post('/akun/pesan', ['property_id' => $other->id, 'body' => 'Halo Pak Budi'])->assertSessionHasNoErrors();
        $this->assertSame(2, Conversation::count());
    }

    public function test_only_the_conversation_owner_can_moderate(): void
    {
        $budi = User::where('email', 'budi@seatap.test')->firstOrFail();
        $message = $this->conversation->messages()->firstOrFail();

        $this->actingAs($budi)->post("/pemilik/pesan/{$this->conversation->id}/blokir")->assertNotFound();
        $this->actingAs($budi)->post("/pemilik/pesan/{$this->conversation->id}/laporan", ['message_id' => $message->id, 'reason' => 'spam'])->assertNotFound();
        $this->actingAs($this->rina)->post("/pemilik/pesan/{$this->conversation->id}/blokir")->assertRedirect();
        $this->assertSame(0, ChatBlock::count());
        $this->assertSame(0, MessageReport::count());
    }

    public function test_owner_reports_a_message_with_conversation_context_and_can_block_at_once(): void
    {
        foreach (['Pesan 2', 'Pesan 3', 'Pesan 4', 'Pesan 5', 'Pesan 6', 'Transfer dulu ya 500rb'] as $body) {
            $this->say($body);
        }
        $this->say('Pesan setelah laporan');
        $bad = Message::where('body', 'Transfer dulu ya 500rb')->firstOrFail();

        $this->actingAs($this->sri)->post("/pemilik/pesan/{$this->conversation->id}/laporan", [
            'message_id' => $bad->id, 'reason' => 'penipuan', 'note' => 'Minta uang di muka.', 'block' => true,
        ])->assertSessionHasNoErrors();

        $report = MessageReport::firstOrFail();
        $this->assertSame($this->sri->id, $report->reporter_id);
        $this->assertSame($this->rina->id, $report->reported_user_id);
        $this->assertSame('baru', $report->status);
        // Cuplikan: pesan yang dilaporkan + 5 sebelumnya, tanpa pesan sesudahnya.
        $this->assertCount(6, $report->context);
        $this->assertSame('Transfer dulu ya 500rb', $report->context[5]['body']);
        $this->assertSame('penyewa', $report->context[5]['from']);
        $this->assertNotContains('Pesan setelah laporan', array_column($report->context, 'body'));
        $this->assertTrue(ChatBlock::between($this->sri->id, $this->rina->id));

        $this->actingAs($this->sri)->get("/pemilik/pesan/{$this->conversation->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('active.messages', fn ($messages) => collect($messages)->firstWhere('id', $bad->id)['reported'] === true));
    }

    public function test_report_is_validated_and_cannot_be_duplicated_or_target_own_messages(): void
    {
        $message = $this->conversation->messages()->firstOrFail();
        $url = "/pemilik/pesan/{$this->conversation->id}/laporan";

        $this->actingAs($this->sri)->post($url, ['message_id' => $message->id, 'reason' => 'bukan-alasan'])->assertSessionHasErrors('reason');
        $this->post($url, ['message_id' => $message->id])->assertSessionHasErrors('reason');
        $this->post($url, ['message_id' => $message->id, 'reason' => 'spam', 'note' => str_repeat('a', 501)])->assertSessionHasErrors('note');

        $this->post($url, ['message_id' => $message->id, 'reason' => 'spam'])->assertSessionHasNoErrors();
        $this->post($url, ['message_id' => $message->id, 'reason' => 'spam'])->assertSessionHasErrors('message_id');
        $this->assertSame(1, MessageReport::count());

        // Pesan milik pemilik sendiri tidak bisa dilaporkan.
        $this->post("/pemilik/pesan/{$this->conversation->id}", ['body' => 'Masih ada kak']);
        $own = Message::where('sender_id', $this->sri->id)->firstOrFail();
        $this->post($url, ['message_id' => $own->id, 'reason' => 'spam'])->assertNotFound();
    }

    public function test_admin_reviews_reports_and_blocks_the_reported_account(): void
    {
        $message = $this->conversation->messages()->firstOrFail();
        $this->actingAs($this->sri)->post("/pemilik/pesan/{$this->conversation->id}/laporan", ['message_id' => $message->id, 'reason' => 'kasar']);
        $report = MessageReport::firstOrFail();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::where('account_type', AccountType::Admin)->firstOrFail());

        Livewire::test(ManageMessageReports::class)->callAction(TestAction::make('review')->table($report));
        $this->assertSame('ditinjau', $report->fresh()->status);

        Livewire::test(ManageMessageReports::class)->removeTableFilter('status')->callAction(TestAction::make('block')->table($report), ['reason' => 'Kata kasar berulang.']);
        $this->assertTrue($this->rina->fresh()->isBlocked());
        $this->assertSame('selesai', $report->fresh()->status);
        $this->assertNotNull($report->fresh()->handled_at);
    }

    public function test_deleting_an_account_clears_report_contents_but_keeps_the_record(): void
    {
        $message = $this->conversation->messages()->firstOrFail();
        $this->actingAs($this->sri)->post("/pemilik/pesan/{$this->conversation->id}/laporan", ['message_id' => $message->id, 'reason' => 'spam', 'note' => 'Catatan']);
        $this->actingAs($this->sri)->post("/pemilik/pesan/{$this->conversation->id}/blokir");

        app(DeleteAccount::class)->handle($this->rina);

        $report = MessageReport::firstOrFail();
        $this->assertNull($report->context);
        $this->assertNull($report->note);
        $this->assertSame('spam', $report->reason);
        $this->assertSame(0, ChatBlock::count());
    }
}
