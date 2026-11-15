<?php

namespace App\Actions\Chat;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Notifications\OwnerAlerts;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Kirim satu pesan chat. Pesan dari penyewa memberi tahu pemilik (di aplikasi + antrean WhatsApp). */
class SendMessage
{
    public function __construct(private OwnerAlerts $alerts) {}

    public function handle(Conversation $conversation, User $sender, string $body): Message
    {
        if ($conversation->isBlocked()) {
            throw ValidationException::withMessages(['body' => $sender->id === $conversation->owner_id
                ? 'Anda memblokir penyewa ini. Buka blokir untuk membalas.'
                : 'Percakapan ini tidak dapat menerima pesan baru.']);
        }

        $message = DB::transaction(function () use ($conversation, $sender, $body) {
            $message = $conversation->messages()->create(['sender_id' => $sender->id, 'body' => trim($body)]);
            $conversation->forceFill(['last_message_at' => $message->created_at])->saveQuietly();
            $conversation->markReadBy($sender);

            return $message;
        });

        if ($sender->id === $conversation->tenant_id) {
            $this->alerts->newMessage($conversation, $message);
        }

        return $message;
    }
}
